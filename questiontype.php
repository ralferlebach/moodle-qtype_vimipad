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
 * The ViMi Pad question type definition class.
 *
 * @package    qtype_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/questionlib.php');

/**
 * The ViMi Pad question type.
 *
 * A ViMi Pad question presents the learner with an embeddable visual-map editor
 * constrained to a chosen diagram profile. The learner's map is stored as the
 * attempt response and scored automatically against the question's reference map
 * through mod_vimipad's public scoring facade, mirroring the assessment model of
 * the mod_vimipad activity. Teachers can still override the grade.
 *
 * The interactive editor is embedded directly in the attempt: a ViMi Pad
 * transport bound to the question response carries the map, so what the learner
 * submits is exactly what the editor produced. Responses are validated against
 * the public map policy before they are accepted or graded.
 */
class qtype_vimipad extends question_type {
    /**
     * The extra options table and its per-question columns.
     *
     * Returning the table here lets the base class handle load, save and delete
     * of the option row automatically.
     *
     * @return array Table name followed by column names.
     */
    public function extra_question_fields() {
        return ['qtype_vimipad_options', 'profile', 'allowedshapes',
            'referencemap', 'minnodes', 'minrelations'];
    }

    /**
     * Copy the stored options onto the runtime question instance.
     *
     * The chosen profile is clamped through the public profile API so a stale or
     * unknown profile key can never reach the editor.
     *
     * @param question_definition $question Runtime question instance.
     * @param object $questiondata Loaded question data including ->options.
     * @return void
     */
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $profile = $questiondata->options->profile ?? 'conceptmap';
        if (class_exists('\mod_vimipad\profile\profiles')) {
            $profile = \mod_vimipad\profile\profiles::exists($profile) ? $profile : 'conceptmap';
        }
        $question->profile = $profile;
        $question->allowedshapes = $questiondata->options->allowedshapes ?? '';
        $question->referencemap = $questiondata->options->referencemap ?? null;
        $question->minnodes = (int)($questiondata->options->minnodes ?? 0);
        $question->minrelations = (int)($questiondata->options->minrelations ?? 0);
    }

    /**
     * There is no meaningful random-guess score for an open-ended map.
     *
     * @param object $questiondata Loaded question data.
     * @return float
     */
    public function get_random_guess_score($questiondata) {
        return 0;
    }

    /**
     * Manually graded questions expose no automatic response classes.
     *
     * @param object $questiondata Loaded question data.
     * @return array
     */
    public function get_possible_responses($questiondata) {
        return [];
    }

    /**
     * Save a question.
     *
     * Moodle makes a new question of every edit and of every copy. The form does not
     * send the stored reference map along, so it is taken from the question before the change.
     *
     * @param object $question The question before the change.
     * @param object $form The submitted form data.
     * @return object The saved question.
     */
    public function save_question($question, $form) {
        $form->referencemap ??= self::reference_to_keep((int) ($question->id ?? 0), (int) ($form->id ?? 0));
        return parent::save_question($question, $form);
    }

    /**
     * The reference map that a new version or a copy inherits.
     *
     * The solution is not for everybody. Moodle has loaded the question that is edited and
     * checked the rights on it, so this one counts, whatever the form says. For a copy Moodle
     * removes this connection, and only the form still says where it comes from. That is a
     * claim, so the same right is needed here that Moodle asks for to save a copy.
     *
     * @param int $edited The question that Moodle has loaded, or 0 for a copy or a new question.
     * @param int $claimed The question that the form names, or 0.
     * @return string The map, or '' for none.
     */
    private static function reference_to_keep(int $edited, int $claimed): string {
        if ($edited === 0 && $claimed !== 0 && !question_has_capability_on($claimed, 'edit')) {
            question_require_capability_on($claimed, 'view');
        }
        return self::stored_reference($edited ?: $claimed);
    }

    /**
     * Save the per-question options, if they fit together.
     *
     * The form has checked them, but it is not the only way here: an import comes as
     * well, and so does any other code. What does not fit is refused, never replaced by
     * something else in silence. Moodle then undoes everything about the question.
     *
     * @param object $formdata Submitted edit-form data, or an imported question.
     * @return object|null With the text of an error in "error" if nothing was saved.
     */
    public function save_question_options($formdata) {
        $formdata->profile = trim((string) ($formdata->profile ?? '')) ?: 'conceptmap';
        // The form posts a multiselect; the option column stores a plain list.
        $shapes = self::shape_list($formdata->allowedshapes ?? '');
        $reference = self::reference_to_store(
            (int) ($formdata->referencemapfile ?? 0),
            // An import and save_question() have put the map into the data. Otherwise the question keeps its own.
            (string) ($formdata->referencemap ?? self::stored_reference((int) ($formdata->id ?? 0)))
        );
        $problem = self::problem($formdata->profile, $shapes, $reference);
        if ($problem !== null) {
            return (object) ['error' => get_string($problem, 'qtype_vimipad')];
        }
        $formdata->allowedshapes = implode(',', $shapes);
        $formdata->referencemap = $reference;
        $formdata->minnodes = max(0, (int)($formdata->minnodes ?? 0));
        $formdata->minrelations = max(0, (int)($formdata->minrelations ?? 0));
        return parent::save_question_options($formdata);
    }

    /**
     * Read a question from Moodle XML.
     *
     * @param array $data The parsed element.
     * @param object|false $question Not used.
     * @param qformat_xml $format The format.
     * @param mixed $extra Not used.
     * @return object|false The question, or false if it is of another type.
     */
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        // Moodle expects answers in every question that has a table for its options.
        $data['#']['answer'] ??= [];
        return parent::import_from_xml($data, $question, $format, $extra);
    }

    /**
     * What is wrong with a combination of options.
     *
     * The reference map is what answers are scored against, so it has to satisfy the
     * same policy as they do.
     *
     * @param string $profile The diagram profile.
     * @param string[] $shapes The allowed shapes, or none for all of the profile.
     * @param string|null $reference The reference map, '' for none, or null if it cannot be used.
     * @return string|null The name of a string that says so, or null if they fit.
     */
    public static function problem(string $profile, array $shapes, ?string $reference): ?string {
        if (!\mod_vimipad\profile\profiles::exists($profile)) {
            return 'unknownprofile';
        }
        if (array_diff($shapes, self::profile_shapes($profile)) !== []) {
            return 'shapesnotinprofile';
        }
        if ($reference === '') {
            return null;
        }
        // Nothing can be compared with an empty map: every answer would get no points.
        if (
            $reference === null || !\mod_vimipad\api\value::is_valid($reference)
                || \qtype_vimipad\local\scorer::is_empty($reference)
        ) {
            return 'referencemapinvalid';
        }
        return \mod_vimipad\api\value::is_valid($reference, $profile, $shapes) ? null : 'referencemapincompatible';
    }

    /**
     * The shapes a profile supports, or those of all profiles together.
     *
     * @param string|null $profile The profile, or null for all.
     * @return string[] The shapes.
     */
    public static function profile_shapes(?string $profile): array {
        $shapes = [];
        foreach ($profile !== null ? [$profile] : \mod_vimipad\profile\profiles::all() as $key) {
            if (\mod_vimipad\profile\profiles::exists($key)) {
                $shapes += array_flip(\mod_vimipad\profile\profiles::form_config($key)['allowedshapes'] ?? []);
            }
        }
        return array_keys($shapes);
    }

    /**
     * A selection of shapes as a list without doubles.
     *
     * @param string|string[] $shapes What the form sends or the table stores.
     * @return string[] The shapes, whether they exist or not.
     */
    public static function shape_list($shapes): array {
        $shapes = array_map(
            static fn($shape): string => trim((string) $shape),
            is_array($shapes) ? $shapes : explode(',', (string) $shapes)
        );
        return array_values(array_unique(array_filter($shapes, static fn(string $shape): bool => $shape !== '')));
    }

    /**
     * The reference map that a form is about to store.
     *
     * @param int $draftitemid The draft area of the file picker, or 0.
     * @param string $stored The reference map so far.
     * @return string|null The map, '' for none, or null if there is a file that holds none.
     */
    public static function reference_to_store(int $draftitemid, string $stored): ?string {
        global $USER;

        $files = $draftitemid === 0 ? [] : get_file_storage()->get_area_files(
            context_user::instance($USER->id)->id,
            'user',
            'draft',
            $draftitemid,
            'id DESC',
            false
        );
        if ($files === []) {
            return trim($stored);
        }
        $file = reset($files);
        // Check the size before reading: a draft area can be manipulated
        // independently of the form, so the picker's limit is not sufficient on
        // its own and get_content() would pull the whole file into memory first.
        if ($file->get_filesize() > \mod_vimipad\api\value::MAX_BYTES) {
            return null;
        }
        return trim($file->get_content()) ?: null;
    }

    /**
     * The reference map stored for a question.
     *
     * @param int $questionid The question.
     * @return string The map, or '' for none.
     */
    public static function stored_reference(int $questionid): string {
        global $DB;

        return (string) $DB->get_field('qtype_vimipad_options', 'referencemap', ['questionid' => $questionid]);
    }
}
