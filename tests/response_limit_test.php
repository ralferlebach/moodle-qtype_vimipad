<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace qtype_vimipad;

use mod_vimipad\api\value;
use question_state;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');

/**
 * What becomes of an answer that is too large or no map, in a real attempt that is stored and read again.
 *
 * The question engine of Moodle stores whatever is sent, before and regardless of what the question
 * thinks of it. So nothing that is in an attempt can be relied upon.
 *
 * @package    qtype_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_vimipad_question
 * @covers     \qtype_vimipad_renderer
 */
final class response_limit_test extends \qbehaviour_walkthrough_test_base {
    /**
     * An answer that earns full marks, of exactly this size.
     *
     * @param int $bytes The size, or 0 for as small as it is.
     * @param string $label The label of the first concept.
     * @return string The map.
     */
    private function answer(int $bytes = 0, string $label = 'First'): string {
        $map = [
            'profile' => 'conceptmap',
            'nodes' => [['stableid' => 'a', 'label' => $label], ['stableid' => 'b', 'label' => 'B']],
            'relations' => [['stableid' => 'r', 'sourceid' => 'a', 'targetid' => 'b', 'label' => 'to']],
            'layoutjson' => '',
        ];
        $size = strlen(json_encode($map));
        $map['layoutjson'] = str_repeat('x', max(0, $bytes - $size));
        return json_encode($map);
    }

    /**
     * Start an attempt.
     */
    private function begin(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $question = $generator->create_question('vimipad', 'stub', ['category' => $generator->create_question_category()->id]);
        $DB->set_field('qtype_vimipad_options', 'referencemap', null, ['questionid' => $question->id]);
        $DB->set_field('qtype_vimipad_options', 'minnodes', 2, ['questionid' => $question->id]);
        \question_bank::notify_question_edited($question->id);
        $this->start_attempt_at_question(\question_bank::load_question($question->id), 'deferredfeedback', 1);
    }

    /**
     * Store the attempt and read it again, as happens between two pages.
     *
     * @return string[] The answers in the database, oldest first.
     */
    private function reopen(): array {
        global $DB;
        $this->save_quba();
        $this->load_quba();
        return array_values($DB->get_records_menu('question_attempt_step_data', ['name' => 'answer'], 'id', 'id, value'));
    }

    /**
     * The page of the question, as text a reader gets.
     *
     * @param bool $readonly Whether this is the review.
     * @return array [string $page, string $value] The page, and the map that the editor gets.
     */
    private function show(bool $readonly): array {
        $this->displayoptions->readonly = $readonly;
        $this->render();
        $this->assertSame(1, preg_match('/<input[^>]* id="[^"]*answer_value"[^>]*>/', $this->currentoutput, $input));
        $this->assertSame(1, preg_match('/ value="([^"]*)"/', $input[0], $value));
        return [$this->currentoutput, html_entity_decode($value[1], ENT_QUOTES)];
    }

    /**
     * Sizes that are permitted.
     *
     * @return array
     */
    public static function size_provider(): array {
        return ['a byte less' => [value::MAX_BYTES - 1], 'as large as possible' => [value::MAX_BYTES]];
    }

    /**
     * An answer of exactly the permitted size is stored, shown and marked like any other.
     *
     * @dataProvider size_provider
     * @param int $bytes The size.
     */
    public function test_largest_answer(int $bytes): void {
        $this->begin();
        $answer = $this->answer($bytes);
        $this->assertSame($bytes, strlen($answer));
        $this->process_submission(['answer' => $answer]);
        // Compared like this, a failure does not print the answers.
        $this->assertTrue([$answer] === $this->reopen());
        $this->check_current_state(question_state::$complete);
        $this->assertTrue($answer === $this->show(false)[1]);
        $this->process_submission(['-finish' => 1]);
        $this->reopen();
        $this->check_current_state(question_state::$gradedright);
        $this->check_current_mark(1);
        $this->assertTrue($answer === $this->show(true)[1]);
    }

    /**
     * Answers that cannot be shown.
     *
     * @return array
     */
    public static function unreadable_provider(): array {
        return ['too large' => [null], 'no JSON' => ['nonsense <b>'], 'damaged' => ['{"profile":"conceptmap","nodes":[}'],
            'other structure' => ['{"profile":"conceptmap","nodes":"x"}']];
    }

    /**
     * One of them is stored by Moodle, but gets no points, and does not reach the page. The page has the last map
     * that can be shown instead, so that work can go on from there.
     *
     * @dataProvider unreadable_provider
     * @param string|null $bad The answer, or null for one that is a byte too large.
     */
    public function test_unreadable_answer(?string $bad): void {
        $this->begin();
        $bad ??= $this->answer(value::MAX_BYTES + 1);
        $good = $this->answer();
        $message = get_string('invalidmap', 'qtype_vimipad');

        // At the very beginning there is no other to go back to.
        $this->process_submission(['answer' => $bad]);
        $this->assertTrue([$bad] === $this->reopen());
        $this->check_current_state(question_state::$todo);
        [$page, $value] = $this->show(false);
        $this->assertSame('', $value);
        $this->assertStringContainsString($message, $page);
        $this->assertLessThan(100000, strlen($page));

        $this->process_submission(['answer' => $good]);
        $this->process_submission(['answer' => $bad]);
        $this->assertTrue([$bad, $good, $bad] === $this->reopen());
        $this->check_current_state(question_state::$todo);
        [$page, $value] = $this->show(false);
        $this->assertSame($good, $value);
        $this->assertStringContainsString($message, $page);

        // Sent as it is on the page, that one counts.
        $this->process_submission(['answer' => $value]);
        $this->reopen();
        $this->check_current_state(question_state::$complete);
        $this->assertStringNotContainsString($message, $this->show(false)[0]);

        // Handed in with the bad one, there are no points, and the review does not pretend that there was another answer.
        $this->process_submission(['answer' => $bad]);
        $this->process_submission(['-finish' => 1]);
        $this->reopen();
        $this->check_current_state(question_state::$gaveup);
        $this->check_current_mark(null);
        [$page, $value] = $this->show(true);
        $this->assertSame('', $value);
        $this->assertStringContainsString($message, $page);
        $this->assertLessThan(100000, strlen($page));
    }

    /**
     * What Moodle saves by itself in between is treated the same, and does not replace the last answer.
     */
    public function test_unreadable_draft(): void {
        $this->begin();
        $good = $this->answer();
        $draft = $this->answer(0, 'Draft');
        $message = get_string('invalidmap', 'qtype_vimipad');
        $this->process_submission(['answer' => $good]);
        foreach ([$this->answer(value::MAX_BYTES + 1), '{"profile":"conceptmap","nodes":[}'] as $bad) {
            $this->process_autosave(['answer' => $bad]);
            $stored = $this->reopen();
            $this->assertTrue($bad === end($stored));
            [$page, $value] = $this->show(false);
            $this->assertSame($good, $value);
            $this->assertStringContainsString($message, $page);
            $this->assertLessThan(100000, strlen($page));
        }

        // One that can be shown is what work goes on with.
        $this->process_autosave(['answer' => $draft]);
        $this->reopen();
        $this->assertSame($draft, $this->show(false)[1]);

        // What is sent in the end counts.
        $this->process_submission(['answer' => $good]);
        $this->process_submission(['-finish' => 1]);
        $this->reopen();
        $this->check_current_state(question_state::$gradedright);
        $this->check_current_mark(1);
        $this->assertSame($good, $this->show(true)[1]);
    }

    /**
     * A map that breaks a rule of the question can be shown, and stays so that it can be corrected.
     */
    public function test_answer_against_the_rules(): void {
        $this->begin();
        $other = str_replace('conceptmap', 'mindmap', $this->answer());
        $this->process_submission(['answer' => $this->answer()]);
        $this->process_submission(['answer' => $other]);
        $this->reopen();
        $this->check_current_state(question_state::$todo);
        $this->assertSame($other, $this->show(false)[1]);
        $this->process_submission(['-finish' => 1]);
        $this->check_current_state(question_state::$gaveup);
        $this->assertSame($other, $this->show(true)[1]);
    }
}
