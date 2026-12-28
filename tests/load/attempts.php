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

/**
 * Prepares a quiz with ViMi Pad questions for qtype_vimipad-attempts.k6.js.
 *
 *     php question/type/vimipad/tests/load/attempts.php [people] [questions] [concepts] > fixture.json
 *
 * Intended for a disposable site. Never point it at production.
 *
 * @package    qtype_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.MoodleInternal.MoodleInternalGlobalState

// A tool for the command line only. This stands before everything else, so a copy
// in a site installed from a Git checkout neither runs nor says anything on the web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

$peoplecount = max(2, (int) ($argv[1] ?? 10));
$questions = max(1, (int) ($argv[2] ?? 2));
$concepts = max(2, (int) ($argv[3] ?? 60));

$now = time();
$password = 'Vimi!load_1';
\core\session\manager::set_user(get_admin());
$course = create_course((object) ['fullname' => 'Load ' . $now, 'shortname' => 'qtattempts' . $now, 'category' => 1]);
$manual = enrol_get_plugin('manual');
$enrol = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
$person = function (string $role) use ($DB, $CFG, $manual, $enrol, $password, $now): stdClass {
    static $count = 0;
    $name = 'qtvp_' . $now . '_' . $count++;
    $user = (object) [
        'username' => $name, 'firstname' => 'Load', 'lastname' => 'Tester ' . $count, 'email' => $name . '@example.invalid',
        'confirmed' => 1, 'mnethostid' => $CFG->mnet_localhost_id, 'auth' => 'manual', 'password' => $password,
    ];
    $user->id = user_create_user($user, true, false);
    $manual->enrol_user($enrol, $user->id, $DB->get_field('role', 'id', ['shortname' => $role], MUST_EXIST));
    return $user;
};
$activity = function (string $name, array $settings) use ($DB, $course): stdClass {
    return add_moduleinfo((object) ($settings + [
        'modulename' => $name, 'module' => $DB->get_field('modules', 'id', ['name' => $name], MUST_EXIST),
        'course' => $course->id, 'section' => 1, 'visible' => 1, 'name' => 'Load ' . $name, 'intro' => '',
        'introformat' => FORMAT_HTML, 'cmidnumber' => '', 'groupmode' => NOGROUPS, 'groupingid' => 0,
    ]), $course);
};
$map = function (int $concepts, string $label): string {
    $nodes = [];
    $relations = [];
    for ($i = 0; $i < $concepts; $i++) {
        $nodes[] = ['stableid' => 'n' . $i, 'label' => $label . ' ' . $i];
        if ($i > 0) {
            $relations[] = ['stableid' => 'r' . $i, 'sourceid' => 'n' . ($i - 1), 'targetid' => 'n' . $i, 'label' => 'leads to'];
        }
    }
    return json_encode(['profile' => 'conceptmap', 'nodes' => $nodes, 'relations' => $relations]);
};

$reference = $map($concepts, 'Reference');
$quiz = $activity('quiz', [
    'preferredbehaviour' => 'deferredfeedback', 'attempts' => 0, 'grade' => 100, 'quizpassword' => '', 'questionsperpage' => 0,
    'attemptimmediately' => 1, 'correctnessimmediately' => 1, 'maxmarksimmediately' => 1, 'marksimmediately' => 1,
]);
$context = context_module::instance($quiz->coursemodule);
$category = $DB->insert_record('question_categories', (object) [
    'name' => 'Load', 'contextid' => context_course::instance($course->id)->id, 'info' => '', 'infoformat' => FORMAT_HTML,
    'stamp' => make_unique_id_code(), 'parent' => 0, 'sortorder' => 999,
]);
$settings = $DB->get_record('quiz', ['id' => $quiz->instance], '*', MUST_EXIST);
for ($i = 0; $i < $questions; $i++) {
    $entryid = $DB->insert_record('question_bank_entries', (object) [
        'questioncategoryid' => $category, 'idnumber' => null, 'ownerid' => 2,
    ]);
    $questionid = $DB->insert_record('question', (object) [
        'parent' => 0, 'name' => 'Map ' . $i, 'questiontext' => 'Draw it.', 'questiontextformat' => FORMAT_HTML,
        'generalfeedback' => '', 'generalfeedbackformat' => FORMAT_HTML, 'defaultmark' => 1, 'penalty' => 0,
        'qtype' => 'vimipad', 'length' => 1, 'stamp' => make_unique_id_code(), 'timecreated' => $now, 'timemodified' => $now,
        'createdby' => 2, 'modifiedby' => 2,
    ]);
    $DB->insert_record('question_versions', (object) [
        'questionbankentryid' => $entryid, 'version' => 1, 'questionid' => $questionid, 'status' => 'ready',
    ]);
    $DB->insert_record('qtype_vimipad_options', (object) [
        'questionid' => $questionid, 'profile' => 'conceptmap', 'allowedshapes' => '', 'referencemap' => $reference,
        'minnodes' => 0, 'minrelations' => 0,
    ]);
    quiz_add_quiz_question($questionid, $settings);
}
\mod_quiz\quiz_settings::create($quiz->instance)->get_grade_calculator()->recompute_quiz_sumgrades();

// The attempt of somebody who does not take part in the run, with a word to look for.
$other = $person('student');
$secret = 'secret' . $now;
$quizobj = \mod_quiz\quiz_settings::create($quiz->instance, $other->id);
$quba = question_engine::make_questions_usage_by_activity('mod_quiz', $context);
$quba->set_preferred_behaviour('deferredfeedback');
$attempt = quiz_create_attempt($quizobj, 1, false, $now, false, $other->id);
quiz_start_new_attempt($quizobj, $quba, $attempt, 1, $now);
quiz_attempt_save_started($quizobj, $quba, $attempt);
$attemptobj = \mod_quiz\quiz_attempt::create($attempt->id);
$attemptobj->process_submitted_actions($now, false, [1 => ['answer' => $map(2, $secret)]]);

$people = [];
for ($i = 0; $i < $peoplecount; $i++) {
    $people[] = ['username' => $person('student')->username];
}
echo json_encode([
    'baseurl' => $CFG->wwwroot, 'password' => $password, 'people' => $people, 'cmid' => (int) $quiz->coursemodule,
    'questions' => $questions, 'grade' => 100, 'reference' => $reference, 'other' => $map($concepts, 'Zzz'),
    'foreignattempt' => (int) $attempt->id, 'secret' => $secret,
]) . "\n";
