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
 * ViMi Pad question definition (the runtime, per-attempt object).
 *
 * @package    qtype_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Represents a ViMi Pad question at attempt time.
 *
 * The response is the serialised map (a frozen ViMi Pad snapshot in JSON), which
 * maps onto the snapshot-based assessment model of the activity. The question is
 * graded automatically: the learner's map is scored against the author's
 * reference map, or — when none is set — against configured structural minimums.
 */
class qtype_vimipad_question extends question_graded_automatically {
    /** @var string The diagram profile key this question is constrained to. */
    public $profile;

    /** @var string Comma-separated list of allowed node shapes (empty = profile default). */
    public $allowedshapes;

    /** @var string|null The author's reference map (serialised), or null. */
    public $referencemap;

    /** @var int Minimum number of nodes expected (structural grading). */
    public $minnodes = 0;

    /** @var int Minimum number of relations expected (structural grading). */
    public $minrelations = 0;

    /**
     * The single expected response field: the serialised map.
     *
     * @return array Field name => PARAM type.
     */
    public function get_expected_data() {
        return ['answer' => PARAM_RAW];
    }

    /**
     * The correct response, when a reference map is available.
     *
     * @return array|null
     */
    public function get_correct_response() {
        if ($this->referencemap !== null && trim((string)$this->referencemap) !== '') {
            return ['answer' => (string)$this->referencemap];
        }
        return null;
    }

    /**
     * The answer as Moodle has stored it, byte for byte. Everything here looks at this one: what it is worth,
     * what is shown and what is said about it. Spaces around a map count towards its size.
     *
     * @param array $response The response.
     * @return string '' if there is none, or nothing but spaces.
     */
    private static function answer_of(array $response): string {
        $answer = (string) ($response['answer'] ?? '');
        return trim($answer) === '' ? '' : $answer;
    }

    /**
     * Whether a response has nothing in it: no map, or one from which everything was deleted.
     *
     * @param array $response The response.
     * @return bool
     */
    private static function is_blank(array $response): bool {
        $answer = self::answer_of($response);
        // One that is too large is not decoded.
        return $answer === '' || (strlen($answer) <= \mod_vimipad\api\value::MAX_BYTES
            && \qtype_vimipad\local\scorer::is_empty($answer));
    }

    /**
     * A response is complete once a non-empty map has been provided.
     *
     * @param array $response The response to check.
     * @return bool
     */
    public function is_complete_response(array $response) {
        if (self::is_blank($response)) {
            return false;
        }
        // The attempt POST is forgeable, so a response only counts once it
        // satisfies the public ViMi Pad map policy: within size and element
        // limits, structurally sound, in this question's profile, and using only
        // the shapes the question permits. Anything else is not a map this
        // question can store or grade.
        return \mod_vimipad\api\value::is_valid(self::answer_of($response), $this->profile ?: null, $this->allowed_shapes());
    }

    /**
     * Whether an answer can be shown as a map, even if it breaks a rule of this question.
     *
     * @param string $answer The answer.
     * @return bool False if it is too large, no JSON or has another structure.
     */
    public function is_readable(string $answer): bool {
        return !array_intersect(['toolarge', 'notjson', 'badstructure'], \mod_vimipad\api\value::validate($answer));
    }

    /**
     * The node shapes this question permits, as a list.
     *
     * @return array The allowed shapes; empty means the profile's own set applies.
     */
    public function allowed_shapes(): array {
        $raw = isset($this->allowedshapes) ? trim((string) $this->allowedshapes) : '';
        if ($raw === '') {
            return [];
        }
        $shapes = array_filter(array_map('trim', explode(',', $raw)), fn($s) => $s !== '');
        return array_values($shapes);
    }

    /**
     * A response is gradable under the same condition it is complete.
     *
     * @param array $response The response to check.
     * @return bool
     */
    public function is_gradable_response(array $response) {
        return $this->is_complete_response($response);
    }

    /**
     * Validation message shown when an empty map is submitted.
     *
     * @param array $response The response to check.
     * @return string
     */
    public function get_validation_error(array $response) {
        if ($this->is_complete_response($response)) {
            return '';
        }
        if (!self::is_blank($response)) {
            // Present but rejected by the map policy.
            return get_string('invalidmap', 'qtype_vimipad');
        }
        return get_string('pleasedrawmap', 'qtype_vimipad');
    }

    /**
     * Two responses are the same when their serialised maps match.
     *
     * @param array $prevresponse Earlier response.
     * @param array $newresponse Later response.
     * @return bool
     */
    public function is_same_response(array $prevresponse, array $newresponse) {
        return question_utils::arrays_same_at_key_missing_is_blank(
            $prevresponse,
            $newresponse,
            'answer'
        );
    }

    /**
     * A short, plain-text summary of the submitted map for reports and grading lists.
     *
     * @param array $response The response to summarise.
     * @return string|null
     */
    public function summarise_response(array $response) {
        if (!isset($response['answer'])) {
            return null;
        }
        // What cannot be shown has no concepts here either.
        $answer = self::answer_of($response);
        $counts = \qtype_vimipad\local\scorer::counts($this->is_readable($answer) ? $answer : '');
        return get_string('responsesummary', 'qtype_vimipad', (object)[
            'nodes' => $counts['nodes'],
            'relations' => $counts['relations'],
        ]);
    }

    /**
     * Grade the response automatically.
     *
     * Moodle asks for a grade only if the answer can be graded. Whoever asks without
     * that gets no score, instead of one that looks like the result of a comparison. If
     * it is the reference map that cannot be used, a teacher has to grade.
     *
     * @param array $response The response to grade.
     * @return array Fraction, or null for no score, and resulting state.
     */
    public function grade_response(array $response) {
        if (!$this->is_gradable_response($response)) {
            return [null, question_state::$gaveup];
        }
        $fraction = \qtype_vimipad\local\scorer::score(
            (string) $response['answer'],
            $this->referencemap,
            (int)$this->minnodes,
            (int)$this->minrelations
        );
        if ($fraction === null) {
            return [null, question_state::$needsgrading];
        }
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}
