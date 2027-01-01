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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/edit_question_form.php');
require_once($CFG->dirroot . '/question/type/vimipad/edit_vimipad_form.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

/**
 * A reference map is the solution. Nobody gets that of a question they may not see.
 *
 * Two courses have a question bank and a teacher each. The teacher of the first one tries
 * to get at the solution in the second one, through Moodle's own page for questions and
 * past it, straight at the question type.
 *
 * @package    qtype_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_vimipad
 * @covers     \qtype_vimipad_edit_form
 */
final class reference_access_test extends \advanced_testcase {
    /** @var string The solution of the second course. */
    private const SECRET = '{"profile":"conceptmap","nodes":[{"stableid":"n1","label":"SECRET"}],"relations":[]}';

    /** @var string The solution of the first course. */
    private const OWN = '{"profile":"conceptmap","nodes":[{"stableid":"n1","label":"Own"}],"relations":[]}';

    /** @var \stdClass[] For each course: course, cmid, category, teacher and question. */
    private array $sides = [];

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $gen = $this->getDataGenerator();
        foreach (['own' => self::OWN, 'other' => self::SECRET] as $name => $map) {
            $course = $gen->create_course();
            $quiz = $gen->create_module('quiz', ['course' => $course->id]);
            $category = $gen->get_plugin_generator('core_question')->create_question_category([
                'contextid' => \context_module::instance($quiz->cmid)->id,
            ]);
            $this->sides[$name] = (object) [
                'course' => $course, 'cmid' => (int) $quiz->cmid, 'category' => $category,
                'teacher' => $gen->create_and_enrol($course, 'editingteacher'),
                'question' => $this->question($category, $map),
            ];
        }
        $this->setUser($this->sides['own']->teacher);
    }

    /**
     * A question with a solution.
     *
     * @param \stdClass $category Where.
     * @param string $map The solution.
     * @param string $profile The profile.
     * @return int
     */
    private function question(\stdClass $category, string $map, string $profile = 'conceptmap'): int {
        global $DB;
        $id = (int) $this->getDataGenerator()->get_plugin_generator('core_question')
            ->create_question('vimipad', 'stub', ['category' => $category->id])->id;
        $DB->update_record('qtype_vimipad_options', (object) [
            'id' => $DB->get_field('qtype_vimipad_options', 'id', ['questionid' => $id]),
            'referencemap' => $map,
            'profile' => $profile,
        ]);
        \question_bank::notify_question_edited($id);
        return $id;
    }

    /**
     * Open Moodle's page for a question, as a browser does it.
     *
     * @param array $get What is in the address.
     * @param array $post What the form sends, or [] to open the page.
     * @return string What it prints, or '' if it saves the question and leads on to another page.
     */
    private function page(array $get, array $post = []): string {
        global $CFG, $OUTPUT, $PAGE;
        [$_GET, $_POST] = [$get, $post];
        $PAGE = new \moodle_page();
        $OUTPUT = new \core\output\bootstrap_renderer();
        ob_start();
        try {
            // Outside of this class, as a web server does it.
            \Closure::bind(static function (string $vimipage): void {
                global $CFG, $COURSE, $DB, $OUTPUT, $PAGE, $SESSION, $SITE, $USER;
                include($vimipage);
            }, null, null)($CFG->dirroot . '/question/bank/editquestion/question.php');
            return ob_get_contents();
        } catch (\moodle_exception $e) {
            if ($e->errorcode === 'redirecterrordetected') {
                return '';
            }
            throw $e;
        } finally {
            ob_end_clean();
            [$_GET, $_POST] = [[], []];
        }
    }

    /**
     * What a browser would send if nobody touched the form.
     *
     * @param array $get What is in the address of the page.
     * @return array
     */
    private function fields(array $get): array {
        $document = new \DOMDocument();
        @$document->loadHTML('<?xml encoding="UTF-8">' . $this->page($get));
        $query = [];
        foreach ((new \DOMXPath($document))->query('//form[contains(@class, "mform")]//*[@name and not(@disabled)]') as $field) {
            $name = $field->getAttribute('name');
            $type = $field->getAttribute('type');
            if (in_array($type, ['submit', 'button', 'file']) || ($type === 'checkbox' && !$field->hasAttribute('checked'))) {
                continue;
            }
            if ($field->nodeName === 'select') {
                foreach ($field->getElementsByTagName('option') as $option) {
                    if ($option->hasAttribute('selected')) {
                        $query[] = urlencode($name) . '=' . urlencode($option->getAttribute('value'));
                    }
                }
                continue;
            }
            $value = $field->nodeName === 'textarea' ? $field->textContent : $field->getAttribute('value');
            $query[] = urlencode($name) . '=' . urlencode($value);
        }
        parse_str(implode('&', $query), $fields);
        $this->assertArrayHasKey('id', $fields);
        return $fields + ['submitbutton' => 'Save'];
    }

    /**
     * The ways to the form of the first teacher: a new question, an edit and a copy.
     *
     * @return array[] The address of each.
     */
    private function ways(): array {
        $own = $this->sides['own'];
        return [
            'new' => ['cmid' => $own->cmid, 'category' => $own->category->id, 'qtype' => 'vimipad'],
            'edit' => ['cmid' => $own->cmid, 'id' => $own->question],
            'copy' => ['cmid' => $own->cmid, 'id' => $own->question, 'makecopy' => 1],
        ];
    }

    /**
     * Everything stored about questions.
     *
     * @return array
     */
    private function stored(): array {
        global $DB;
        return array_map(
            static fn(string $table): array => $DB->get_records($table),
            ['question', 'question_versions', 'question_bank_entries', 'qtype_vimipad_options']
        );
    }

    /**
     * The options of the newest question.
     *
     * @return \stdClass
     */
    private function newest(): \stdClass {
        global $DB;
        $all = $DB->get_records('qtype_vimipad_options', null, 'id DESC', '*', 0, 1);
        return reset($all);
    }

    /**
     * Questions that the first teacher must not get anything from.
     *
     * @return int[]
     */
    private function forbidden(): array {
        $other = $this->sides['other'];
        return [
            'same profile' => $other->question,
            'other profile' => $this->question($other->category, self::SECRET, 'mindmap'),
            'other type' => (int) $this->getDataGenerator()->get_plugin_generator('core_question')
                ->create_question('truefalse', null, ['category' => $other->category->id])->id,
            'none' => 987654321,
        ];
    }

    /**
     * On Moodle's page the forms work for what is one's own. A form that names a question of
     * the other course is refused, and nothing is stored.
     */
    public function test_page(): void {
        global $DB;
        foreach ($this->ways() as $way => $address) {
            $fields = $this->fields($address);
            $text = ['text' => 'x', 'format' => FORMAT_HTML, 'itemid' => 0];
            $this->assertSame('', $this->page([], ['name' => "By $way", 'questiontext' => $text] + $fields), $way);
            $saved = $this->newest();
            $this->assertSame("By $way", $DB->get_field('question', 'name', ['id' => $saved->questionid]));
            $this->assertSame($way === 'new' ? '' : self::OWN, (string) $saved->referencemap, $way);
            $entry = fn(int $id): string => $DB->get_field('question_versions', 'questionbankentryid', ['questionid' => $id]);
            $this->assertSame($way === 'edit', $entry($saved->questionid) === $entry($this->sides['own']->question), $way);
        }

        $this->preventResetByRollback();
        $forbidden = $this->forbidden();
        $before = $this->stored();
        foreach ($this->ways() as $way => $address) {
            $fields = $this->fields($address);
            foreach ($forbidden as $name => $id) {
                foreach ([[], $address] as $get) {
                    foreach ([['id' => $id], ['id' => $id, 'profile' => 'mindmap']] as $change) {
                        try {
                            $page = $this->page($get, $change + $fields);
                            $this->fail("$way, $name: $page");
                        } catch (\moodle_exception $e) {
                            $this->assertStringNotContainsString('SECRET', $e->getMessage() . $e->debuginfo);
                            abort_all_db_transactions();
                        }
                        $this->assertEquals($before, $this->stored(), "$way, $name");
                    }
                }
            }
        }
    }

    /**
     * The form for a question as Moodle's page makes it.
     *
     * @param int $id The question.
     * @return \qtype_vimipad_edit_form
     */
    private function form(int $id): \qtype_vimipad_edit_form {
        global $PAGE;
        $PAGE->set_url('/question/bank/editquestion/question.php');
        $question = \question_bank::load_question_data($id);
        $question->formoptions = (object) [
            'canedit' => true, 'canmove' => true, 'cansaveasnew' => true, 'repeatelements' => true, 'mustbeusable' => false,
        ];
        $question->beingcopied = false;
        $category = $this->sides['own']->category;
        $contexts = new \core_question\local\bank\question_edit_contexts(\context::instance_by_id($category->contextid));
        return \question_bank::get_qtype('vimipad')->create_editing_form('question.php', $question, $category, $contexts, true);
    }

    /**
     * What the form sends, without the page around it.
     *
     * @param int $id The question that the form names.
     * @param array $changes Other fields.
     * @return \stdClass
     */
    private function sent(int $id, array $changes = []): \stdClass {
        $category = $this->sides['own']->category;
        return (object) ($changes + [
            'id' => $id, 'category' => "{$category->id},{$category->contextid}", 'name' => 'Attempt',
            'questiontext' => ['text' => 'x', 'format' => FORMAT_HTML],
            'generalfeedback' => ['text' => '', 'format' => FORMAT_HTML], 'defaultmark' => 1,
            'profile' => 'conceptmap', 'allowedshapes' => [], 'referencemapfile' => 0,
        ]);
    }

    /**
     * Save something with the question type itself.
     *
     * @param int $edited The question that Moodle has loaded, or 0.
     * @param \stdClass $sent What the form sends.
     * @return \stdClass The options of the new question.
     */
    private function save(int $edited, \stdClass $sent): \stdClass {
        $question = $edited !== 0 ? \question_bank::load_question_data($edited) : (object) ['id' => 0, 'qtype' => 'vimipad'];
        \question_bank::get_qtype('vimipad')->save_question($question, $sent);
        return $this->newest();
    }

    /**
     * The question type does not rely on the page. An edit keeps the map of the question that is
     * edited, whatever the form names, and a copy takes the right to see its origin.
     */
    public function test_question_type(): void {
        $own = $this->sides['own'];
        $this->preventResetByRollback();
        $forbidden = $this->forbidden();
        foreach ($forbidden as $name => $id) {
            $saved = $this->save($own->question, $this->sent($id));
            $this->assertSame(self::OWN, $saved->referencemap, $name);

            $before = $this->stored();
            foreach ([[], ['profile' => 'mindmap'], ['referencemapfile' => file_get_unused_draft_itemid()]] as $changes) {
                try {
                    $this->save(0, $this->sent($id, $changes));
                    $this->fail($name);
                } catch (\moodle_exception $e) {
                    $this->assertContains($e->errorcode, ['nopermissions', 'invalidrecordunknown'], $name);
                }
                $this->assertEquals($before, $this->stored(), $name);
            }
            if ($name === 'none') {
                // Moodle notes for developers that there is no such question.
                $this->assertDebuggingCalledCount(3);
            }
        }

        // Neither what is on the page for an attempt nor an export has anything from the other course.
        $export = (new \qformat_xml())->writequestion(\question_bank::load_question_data($this->newest()->questionid));
        $this->assertStringContainsString('Own', $export);
        $this->assertStringNotContainsString('SECRET', $export);
    }

    /**
     * The errors in the form say nothing about a question that the form only names.
     */
    public function test_errors_give_nothing_away(): void {
        $own = $this->sides['own'];
        $form = $this->form($own->question);
        $forbidden = $this->forbidden();
        $errors = fn(int $id, string $profile): array => $form->validation(
            ['profile' => $profile, 'questiontext' => ['text' => 'x']] + (array) $this->sent($id),
            []
        );
        foreach (['conceptmap', 'mindmap'] as $profile) {
            $expected = $errors($own->question, $profile);
            foreach ($forbidden as $name => $id) {
                $this->assertSame($expected, $errors($id, $profile), "$name $profile");
            }
        }
    }

    /**
     * Whoever may see a question can copy it, also into another course. This ends with the right.
     */
    public function test_copy_into_another_course(): void {
        global $DB;
        ['own' => $own, 'other' => $other] = $this->sides;
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/question:viewall', CAP_ALLOW, $roleid, \context_system::instance());
        $context = \context_module::instance($other->cmid);
        role_assign($roleid, $own->teacher->id, $context->id);
        $this->assertSame(self::SECRET, $this->save(0, $this->sent($other->question))->referencemap);

        role_unassign($roleid, $own->teacher->id, $context->id);
        $count = $DB->count_records('question');
        try {
            $this->save(0, $this->sent($other->question));
            $this->fail('The right is gone.');
        } catch (\moodle_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        $this->assertSame($count, $DB->count_records('question'));

        // Rights to one's own questions are enough, and only for these.
        assign_capability('moodle/question:viewmine', CAP_ALLOW, $roleid, \context_system::instance());
        assign_capability('moodle/question:viewall', CAP_PREVENT, $roleid, \context_system::instance(), true);
        role_assign($roleid, $own->teacher->id, $context->id);
        try {
            $this->save(0, $this->sent($other->question));
            $this->fail('This question is not their own.');
        } catch (\moodle_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }
        $DB->set_field('question', 'createdby', $own->teacher->id, ['id' => $other->question]);
        \question_bank::notify_question_edited($other->question);
        $this->assertSame(self::SECRET, $this->save(0, $this->sent($other->question))->referencemap);
    }
}
