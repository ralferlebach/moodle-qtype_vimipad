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

/**
 * Tests for the choices the question form offers.
 *
 * @package    qtype_vimipad
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_vimipad_edit_form
 */
final class edit_form_test extends \advanced_testcase {
    /**
     * Call one of the form's static helpers.
     *
     * @param string $method The method.
     * @param array $args The arguments.
     * @return mixed
     */
    private function call(string $method, array $args = []) {
        global $CFG;
        require_once($CFG->dirroot . '/question/type/edit_question_form.php');
        require_once($CFG->dirroot . '/question/type/vimipad/edit_vimipad_form.php');
        $reflection = new \ReflectionMethod('qtype_vimipad_edit_form', $method);
        $reflection->setAccessible(true);
        return $reflection->invokeArgs(null, $args);
    }

    /**
     * Every shape of every profile can be chosen, with a name. The list was once
     * empty, because the profile keys were read from the wrong side of an array.
     */
    public function test_every_shape_is_offered_with_a_name(): void {
        $options = $this->call('shape_options');
        foreach (\mod_vimipad\profile\profiles::all() as $profile) {
            foreach (\mod_vimipad\profile\profiles::form_config($profile)['allowedshapes'] as $shape) {
                $this->assertArrayHasKey($shape, $options, $profile);
                $this->assertStringNotContainsString('[[', $options[$shape]);
            }
        }
        $this->assertContains('ellipse', array_keys($options));
    }

    /**
     * A selection survives as it is, and shapes foreign to the profile drop out.
     */
    public function test_selection_is_limited_to_the_profile(): void {
        $this->assertSame(['rect', 'diamond'], $this->call('normalise_shapes', [['rect', 'diamond', 'rect', 'made-up'], null]));
        $this->assertSame(['rect'], $this->call('normalise_shapes', [['rect', 'diamond'], 'conceptmap']));
        $this->assertSame(['rect', 'diamond'], $this->call('normalise_shapes', [['rect', 'diamond'], 'flow']));
    }

    /**
     * A selection stored as text, one that is no selection and a profile that is not
     * there are all read without an error.
     */
    public function test_selections_of_any_kind(): void {
        $this->assertSame(['rect', 'ellipse'], $this->call('normalise_shapes', [' rect, ellipse ,,made-up', null]));
        $this->assertSame([], $this->call('normalise_shapes', [null, null]));
        $this->assertSame([], $this->call('normalise_shapes', [['rect'], 'no such profile']));
        $this->assertSame([], $this->call('profile_shapes', ['no such profile']));
        $this->resetAfterTest();
        $this->assertNull($this->call('stored_reference', [999999]));
        $this->assertNull($this->call('reference_error', [['id' => 999999], 'conceptmap', []]));
    }
}
