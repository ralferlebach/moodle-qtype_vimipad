<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace qtype_vimipad;

use question_state;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/vimipad/tests/helper.php');
require_once($CFG->dirroot . '/question/type/edit_question_form.php');
require_once($CFG->dirroot . '/question/type/vimipad/edit_vimipad_form.php');

/**
 * The question on the page, in an attempt and in the form that edits it.
 *
 * @package    qtype_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_vimipad_renderer
 * @covers     \qtype_vimipad_edit_form
 * @covers     \qtype_vimipad
 */
final class question_page_test extends \qbehaviour_walkthrough_test_base {
    /** @var \stdClass The category of the last form. */
    private \stdClass $category;

    /**
     * A map with some concepts in a row.
     *
     * @param int $concepts How many.
     * @param string $label How they are called.
     * @param string $profile The profile.
     * @return string
     */
    private function map(int $concepts, string $label = 'Rain', string $profile = 'conceptmap'): string {
        $nodes = [];
        $relations = [];
        for ($i = 0; $i < $concepts; $i++) {
            $nodes[] = ['stableid' => 'n' . $i, 'label' => $label . $i];
            if ($i > 0) {
                $relations[] = ['stableid' => 'r' . $i, 'sourceid' => 'n' . ($i - 1), 'targetid' => 'n' . $i, 'label' => 'to'];
            }
        }
        return json_encode(['profile' => $profile, 'nodes' => $nodes, 'relations' => $relations]);
    }

    /**
     * While the attempt runs the answer is a field of the form. Afterwards it is
     * only shown, and the page never gives away the reference.
     */
    public function test_attempt_and_review(): void {
        $question = \test_question_maker::make_question('vimipad');
        $question->allowedshapes = 'rect';
        $question->referencemap = $this->map(1, 'Solution');
        $this->start_attempt_at_question($question, 'deferredfeedback', 10);
        $name = $this->quba->get_question_attempt($this->slot)->get_qt_field_name('answer');

        $this->render();
        $this->assertStringContainsString('name="' . $name . '"', $this->currentoutput);
        $this->assertStringContainsString('id="' . $name . '_editor"', $this->currentoutput);
        $this->assertStringNotContainsString('Solution', $this->currentoutput);

        $answer = $this->map(2, '"><script>alert(1)</script>');
        $this->process_submission(['answer' => $answer]);
        $this->render();
        $this->assertStringNotContainsString('<script>alert(1)', $this->currentoutput);
        $this->assertStringContainsString(s($answer), $this->currentoutput);

        $this->finish();
        $this->render();
        $this->assertStringNotContainsString('name="' . $name . '"', $this->currentoutput);
        $this->assertStringContainsString(s($answer), $this->currentoutput);
        $this->assertStringNotContainsString('Solution', $this->currentoutput);
        $this->displayoptions->readonly = true;
        $this->render();
        $this->assertStringNotContainsString('name="' . $name . '"', $this->currentoutput);
    }

    /**
     * An answer that is not finished says why.
     */
    public function test_unfinished_answer(): void {
        $question = \test_question_maker::make_question('vimipad');
        $this->start_attempt_at_question($question, 'immediatefeedback', 10);
        $this->process_submission(['answer' => $this->map(1, 'Rain', 'mindmap'), '-submit' => 1]);
        $this->check_current_state(question_state::$invalid);
        $this->render();
        $this->assertStringContainsString(get_string('invalidmap', 'qtype_vimipad'), $this->currentoutput);
    }

    /**
     * The form for a question.
     *
     * @param object|null $question The question, or null for any.
     * @return \qtype_vimipad_edit_form
     */
    private function form(?object $question = null): \qtype_vimipad_edit_form {
        global $PAGE;
        $this->setAdminUser();
        $PAGE->set_url('/question/edit.php');
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $questions = $this->getDataGenerator()->get_plugin_generator('core_question');
        $this->category = $questions->create_question_category(['contextid' => $context->id]);
        if ($question === null) {
            $question = $questions->create_question('vimipad', null, ['category' => $this->category->id]);
            $question = \question_bank::load_question_data($question->id);
        }
        return \question_test_helper::get_question_editing_form($this->category, $question);
    }

    /**
     * A file in the draft area, as the file picker leaves it.
     *
     * @param string $content What it holds.
     * @return int The draft area.
     */
    private function draft(string $content): int {
        global $USER;
        $id = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \context_user::instance($USER->id)->id, 'component' => 'user', 'filearea' => 'draft',
            'itemid' => $id, 'filepath' => '/', 'filename' => 'map.json',
        ], $content);
        return $id;
    }

    /**
     * What a teacher sends is refused where the learners could never satisfy it.
     */
    public function test_form(): void {
        $form = $this->form();
        $html = $form->render();
        foreach (['profile', 'allowedshapes', 'referencemapfile', 'minnodes', 'minrelations'] as $field) {
            $this->assertStringContainsString($field, $html);
        }
        $this->assertSame('vimipad', $form->qtype());

        $base = ['id' => 0, 'category' => '1,1', 'name' => 'x', 'questiontext' => ['text' => 'x'], 'defaultmark' => 1,
            'generalfeedback' => ['text' => ''], 'profile' => 'conceptmap', 'allowedshapes' => []];
        $errors = fn(array $data): array => array_keys($form->validation($data + $base, []));
        $this->assertSame([], $errors([]));
        $this->assertSame([], $errors(['allowedshapes' => ['rect']]));
        $this->assertSame(['allowedshapes'], $errors(['allowedshapes' => ['rect', 'diamond']]));
        $this->assertSame([], $errors(['referencemapfile' => $this->draft($this->map(2))]));
        $this->assertSame(['referencemapfile'], $errors(['referencemapfile' => $this->draft($this->map(2, 'x', 'mindmap'))]));
        $this->assertSame(['referencemapfile'], $errors(['referencemapfile' => $this->draft('no map')]));
    }

    /**
     * Saving keeps a stored reference, a new file replaces it, and the profile
     * cannot be changed under it.
     */
    public function test_saving(): void {
        global $DB;
        $this->resetAfterTest();
        $form = $this->form();
        $category = $this->category;
        $stored = fn(int $id) => $DB->get_record('qtype_vimipad_options', ['questionid' => $id]);
        $question = $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question('vimipad', null, ['category' => $category->id]);
        $type = \question_bank::get_qtype('vimipad');
        $context = \context::instance_by_id($category->contextid);

        $type->save_question_options((object) [
            'id' => $question->id, 'context' => $context, 'profile' => '', 'allowedshapes' => ['rect', 'ellipse'],
            'referencemapfile' => $this->draft($this->map(2)), 'minnodes' => -5, 'minrelations' => '3',
        ]);
        $options = $stored($question->id);
        $this->assertSame(
            ['conceptmap', 'rect,ellipse', $this->map(2), 0, 3],
            [$options->profile, $options->allowedshapes, $options->referencemap, (int) $options->minnodes,
                (int) $options->minrelations]
        );

        // Without a new file, and with one that is too large, the reference stays.
        foreach ([null, $this->draft($this->map(3) . str_repeat(' ', \mod_vimipad\api\value::MAX_BYTES))] as $file) {
            $type->save_question_options((object) [
                'id' => $question->id, 'context' => $context, 'profile' => 'conceptmap', 'referencemapfile' => $file,
            ]);
            $this->assertSame($this->map(2), $stored($question->id)->referencemap);
            $this->assertSame('', (string) $stored($question->id)->allowedshapes);
        }

        $data = ['id' => $question->id, 'category' => '1,1', 'name' => 'x', 'questiontext' => ['text' => 'x'],
            'defaultmark' => 1, 'generalfeedback' => ['text' => ''], 'allowedshapes' => []];
        $this->assertSame([], $form->validation(['profile' => 'conceptmap'] + $data, []));
        $this->assertSame(['profile'], array_keys($form->validation(['profile' => 'mindmap'] + $data, [])));

        // The editing form shows what is stored.
        $DB->set_field('qtype_vimipad_options', 'allowedshapes', 'rect, ellipse', ['questionid' => $question->id]);
        \question_bank::notify_question_edited($question->id);
        $data = \question_bank::load_question_data($question->id);
        $form = $this->form($data);
        $form->set_data($data);
        $html = $form->render();
        $this->assertMatchesRegularExpression('~<option value="rect"\s+selected~', $html);
        $this->assertDoesNotMatchRegularExpression('~<option value="diamond"\s+selected~', $html);
    }

    /**
     * A stored question with a profile that no longer exists still opens.
     */
    public function test_unknown_profile(): void {
        global $DB;
        $this->form();
        $category = $this->category;
        $question = $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question('vimipad', null, ['category' => $category->id]);
        $DB->set_field('qtype_vimipad_options', 'profile', 'gone', ['questionid' => $question->id]);
        \question_bank::notify_question_edited($question->id);
        $this->assertSame('conceptmap', \question_bank::load_question($question->id)->profile);
        $type = \question_bank::get_qtype('vimipad');
        $this->assertSame([], $type->get_possible_responses(\question_bank::load_question_data($question->id)));
        $this->assertEquals(0, $type->get_random_guess_score(null));
        $this->assertNull(\qtype_vimipad::reference_from_draft(0));
        $this->assertNull(\qtype_vimipad::reference_from_draft(987654));
    }

    /**
     * Showing and scoring an answer costs next to no queries, however large the map.
     */
    public function test_cost_of_showing_and_scoring(): void {
        global $DB;
        $cost = [];
        foreach ([2, 2, 300] as $size) {
            $question = \test_question_maker::make_question('vimipad');
            $question->referencemap = $this->map($size);
            $this->start_attempt_at_question($question, 'deferredfeedback', 10);
            $before = $DB->perf_get_reads();
            $this->render();
            $this->process_submission(['answer' => $this->map($size)]);
            $this->render();
            $this->finish();
            $this->render();
            $cost[] = $DB->perf_get_reads() - $before;
            $this->check_current_mark(10);
        }
        // The first one fills the caches of Moodle.
        $this->assertSame($cost[1], $cost[2]);
        $this->assertLessThanOrEqual(5, $cost[2]);
    }
}
