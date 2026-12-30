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

    /** @var string What the last import has printed. */
    private string $output = '';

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
        foreach (['no map', '', '  ', str_pad($this->map(2), \mod_vimipad\api\value::MAX_BYTES + 1)] as $content) {
            $this->assertSame(['referencemapfile'], $errors(['referencemapfile' => $this->draft($content)]));
        }
        $this->assertSame([], $errors(['referencemapfile' => file_get_unused_draft_itemid()]));
        $this->assertSame(['profile'], $errors(['profile' => 'gone']));
        $this->assertSame(['allowedshapes'], $errors(['allowedshapes' => ['made-up']]));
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

        // Without a new file the reference stays.
        foreach ([null, 0, file_get_unused_draft_itemid()] as $file) {
            $type->save_question_options((object) [
                'id' => $question->id, 'context' => $context, 'profile' => 'conceptmap', 'referencemapfile' => $file,
            ]);
            $this->assertSame($this->map(2), $stored($question->id)->referencemap);
            $this->assertSame('', (string) $stored($question->id)->allowedshapes);
        }

        // What does not fit is refused as a whole.
        $good = ['id' => $question->id, 'context' => $context, 'profile' => 'conceptmap', 'minnodes' => 9];
        foreach (
            [
                'unknownprofile' => ['profile' => 'gone'],
                'shapesnotinprofile' => ['allowedshapes' => ['rect', 'made-up']],
                'referencemapincompatible' => ['profile' => 'mindmap'],
                'referencemapinvalid' => ['referencemapfile' => $this->draft(
                    str_pad($this->map(3), \mod_vimipad\api\value::MAX_BYTES + 1)
                )],
            ] as $error => $change
        ) {
            $before = $DB->get_records('qtype_vimipad_options');
            $result = $type->save_question_options((object) ($change + $good));
            $this->assertSame(get_string($error, 'qtype_vimipad'), $result->error);
            $this->assertEquals($before, $DB->get_records('qtype_vimipad_options'), $error);
        }

        // The form for this question, as Moodle's page makes it.
        $edited = \question_bank::load_question_data($question->id);
        $edited->formoptions = (object) ['canedit' => true, 'canmove' => true, 'cansaveasnew' => true, 'repeatelements' => true];
        $edited->beingcopied = false;
        $contexts = new \core_question\local\bank\question_edit_contexts($context);
        $form = $type->create_editing_form('question.php', $edited, $category, $contexts, true);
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
        $this->assertSame('', \qtype_vimipad::reference_to_store(987654, ''));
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

    /**
     * Save a question as the page does: as it was, but for some fields.
     *
     * @param int $id The question to change.
     * @param array $changes The fields that differ.
     * @param bool $copy Whether to save it as another question.
     * @return \stdClass The options of the new question.
     */
    private function save(int $id, array $changes = [], bool $copy = false): \stdClass {
        global $DB;
        $question = \question_bank::load_question_data($id);
        $sent = (object) ($changes + [
            'id' => $id, 'category' => $question->category . ',' . $question->contextid, 'name' => 'Changed',
            'questiontext' => ['text' => 'x', 'format' => FORMAT_HTML],
            'generalfeedback' => ['text' => '', 'format' => FORMAT_HTML], 'defaultmark' => 1,
            'profile' => $question->options->profile, 'allowedshapes' => explode(',', (string) $question->options->allowedshapes),
            'referencemapfile' => file_get_unused_draft_itemid(), 'minnodes' => 1, 'minrelations' => 0,
        ]);
        if ($copy) {
            $question->id = 0;
        }
        $saved = \question_bank::get_qtype('vimipad')->save_question($question, $sent);
        return $DB->get_record('qtype_vimipad_options', ['questionid' => $saved->id], '*', MUST_EXIST);
    }

    /**
     * Every edit makes a new version. It keeps the reference map of the one it was made
     * from, and so does a copy. The older versions stay as they are.
     */
    public function test_a_new_version_keeps_the_reference(): void {
        global $DB;
        $this->form();
        $first = (int) $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question('vimipad', null, ['category' => $this->category->id])->id;
        $second = $this->save($first, ['referencemapfile' => $this->draft($this->map(2))]);
        $this->assertSame($this->map(2), $second->referencemap);
        $third = $this->save((int) $second->questionid);
        $this->assertNotEquals($second->questionid, $third->questionid);
        $this->assertSame($this->map(2), $third->referencemap);
        $copy = $this->save((int) $third->questionid, [], true);
        $this->assertSame($this->map(2), $copy->referencemap);
        $fourth = $this->save((int) $third->questionid, ['referencemapfile' => $this->draft($this->map(3))]);
        $this->assertSame($this->map(3), $fourth->referencemap);
        $this->assertSame('', $this->save($first)->referencemap);
        foreach ([[$first, ''], [$second->questionid, $this->map(2)], [$third->questionid, $this->map(2)]] as [$id, $map]) {
            $this->assertSame($map, (string) $DB->get_field('qtype_vimipad_options', 'referencemap', ['questionid' => $id]));
        }
        $this->assertSame(4, (int) $DB->get_field('question_versions', 'version', ['questionid' => $fourth->questionid]));
    }

    /**
     * A question that does not fit together is not saved, not even in part.
     */
    public function test_a_refused_question_leaves_nothing(): void {
        global $DB;
        $this->form();
        $this->preventResetByRollback();
        $id = (int) $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question('vimipad', null, ['category' => $this->category->id])->id;
        $id = (int) $this->save($id, ['referencemapfile' => $this->draft($this->map(2))])->questionid;
        $stored = function () use ($DB): array {
            $state = [];
            foreach (['question', 'question_versions', 'question_bank_entries', 'qtype_vimipad_options'] as $table) {
                $state[$table] = $DB->get_records($table);
            }
            return $state;
        };
        $before = $stored();
        foreach (
            [
                'unknownprofile' => ['profile' => 'gone'],
                'shapesnotinprofile' => ['allowedshapes' => ['diamond']],
                'referencemapincompatible' => ['profile' => 'mindmap'],
                'referencemapinvalid' => ['referencemapfile' => $this->draft('{"nodes":[{}]}')],
            ] as $error => $changes
        ) {
            foreach ([false, true] as $copy) {
                try {
                    $this->save($id, $changes, $copy);
                    $this->fail($error);
                } catch (\moodle_exception $e) {
                    $this->assertStringContainsString(get_string($error, 'qtype_vimipad'), $e->getMessage());
                    // The page ends here, and Moodle undoes what was going on.
                    abort_all_db_transactions();
                }
                $this->assertEquals($before, $stored(), $error);
            }
        }
    }

    /**
     * Moodle XML brings a question back complete. One that does not fit together is
     * refused with a message, and nothing of it is stored.
     */
    public function test_import(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/question/format/xml/format.php');
        $this->form();
        $this->preventResetByRollback();
        $id = (int) $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question('vimipad', null, ['category' => $this->category->id])->id;
        $saved = $this->save($id, ['referencemapfile' => $this->draft($this->map(2, 'Rain & <b>'))]);
        $export = new \qformat_xml();
        $xml = '<?xml version="1.0" encoding="UTF-8"?><quiz>'
            . $export->writequestion(\question_bank::load_question_data($saved->questionid)) . '</quiz>';
        $this->assertStringContainsString('<referencemap>', $xml);

        $import = function (string $xml): bool {
            $file = make_request_directory() . '/questions.xml';
            file_put_contents($file, $xml);
            $format = new \qformat_xml();
            $format->setCategory($this->category);
            $format->setContexts([\context::instance_by_id($this->category->contextid)]);
            $format->setCourse(get_course($this->category_course()));
            $format->setFilename($file);
            $format->setRealfilename('questions.xml');
            $format->setMatchgrades('error');
            $format->setCatfromfile(false);
            $format->setContextfromfile(false);
            $format->setStoponerror(true);
            ob_start();
            $done = $format->importpreprocess() && $format->importprocess() && $format->importpostprocess();
            $this->output = ob_get_clean();
            return $done;
        };
        $this->assertTrue($import($xml));
        $all = $DB->get_records('qtype_vimipad_options', null, 'id DESC', '*', 0, 1);
        $new = reset($all);
        $this->assertNotEquals($saved->questionid, $new->questionid);
        unset($new->id, $new->questionid, $saved->id, $saved->questionid);
        $this->assertEquals($saved, $new);

        $count = fn(): array => [$DB->count_records('question'), $DB->count_records('qtype_vimipad_options')];
        $before = $count();
        foreach (
            [
                'unknownprofile' => ['<profile>conceptmap', '<profile>gone'],
                'referencemapincompatible' => ['<profile>conceptmap', '<profile>mindmap'],
                'referencemapinvalid' => ['"nodes"', '"knots"'],
                'shapesnotinprofile' => ['<allowedshapes>', '<allowedshapes>made-up'],
            ] as $error => [$from, $to]
        ) {
            $this->assertStringContainsString($from, htmlspecialchars_decode($xml), $error);
            $broken = str_replace([$from, htmlspecialchars($from)], [$to, htmlspecialchars($to)], $xml);
            $this->assertFalse($import($broken), $error);
            $this->assertStringContainsString(get_string($error, 'qtype_vimipad'), $this->output);
            $this->assertSame($before, $count(), $error);
        }
    }

    /**
     * The course of the category in use.
     *
     * @return int
     */
    private function category_course(): int {
        return (int) \context::instance_by_id($this->category->contextid)->get_course_context()->instanceid;
    }

    /**
     * The reference maps of ViMi Pad, one for every form and some special ones.
     *
     * @return array[] The stored maps as JSON.
     */
    public static function reference_maps(): array {
        global $CFG;
        $maps = json_decode(file_get_contents($CFG->dirroot . '/mod/vimipad/tests/fixtures/representation/maps.json'));
        return array_column(array_map(static fn(\stdClass $map): array => [$map->id, [json_encode($map->stored)]], $maps), 1, 0);
    }

    /**
     * An answer goes through the attempt as it is, up to the review, and is drawn by the rules of its own form.
     *
     * @dataProvider reference_maps
     * @param string $map The map as JSON.
     */
    public function test_an_answer_stays_what_it_is(string $map): void {
        global $PAGE;
        $this->resetAfterTest();
        $question = \test_question_maker::make_question('vimipad');
        $question->allowedshapes = 'rect';
        $this->start_attempt_at_question($question, 'deferredfeedback', 10);
        $this->process_submission(['answer' => $map]);
        $shown = function () use ($map): void {
            $this->render();
            $page = new \DOMDocument();
            $page->loadHTML('<?xml encoding="utf-8"?>' . $this->currentoutput, LIBXML_NOERROR);
            $values = [];
            foreach ($page->getElementsByTagName('input') as $input) {
                $values[] = $input->getAttribute('value');
            }
            $this->assertContains($map, $values);
        };
        $shown();
        $this->finish();
        $shown();
        $this->assertSame($map, $this->quba->get_question_attempt($this->slot)->get_last_qt_var('answer'));
        $profile = json_decode($map)->profile;
        $calls = new \ReflectionProperty(\page_requirements_manager::class, 'amdjscode');
        $calls = array_values(array_filter(
            $calls->getValue($PAGE->requires),
            static fn(string $js): bool => str_contains($js, 'qtype_vimipad/attempt')
        ));
        $this->assertCount(2, $calls);
        foreach ($calls as $call) {
            $this->assertSame(1, preg_match('/init\((.*?)\);/s', $call, $found));
            $configs = json_decode(json_decode("[$found[1]]")[4], true);
            $this->assertSame($profile, $configs[$profile]['profile']);
            // The question restricts the shapes of its own form.
            $this->assertSame(['rect'], $configs[$question->profile]['allowedshapes']);
        }
    }
}
