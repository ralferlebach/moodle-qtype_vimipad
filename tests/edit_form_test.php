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
     * A selection stays as it is, whatever way it comes, and shapes foreign to the profile
     * are named instead of dropped.
     */
    public function test_selections_of_any_kind(): void {
        $list = \qtype_vimipad::shape_list(...);
        $this->assertSame(['rect', 'diamond', 'made-up'], $list(['rect', 'diamond', 'rect', 'made-up']));
        $this->assertSame(['rect', 'ellipse', 'made-up'], $list(' rect, ellipse ,,made-up'));
        $this->assertSame([], $list(null));
        $this->assertSame([], \qtype_vimipad::profile_shapes('no such profile'));

        $problem = \qtype_vimipad::problem(...);
        $this->assertNull($problem('conceptmap', [], ''));
        $this->assertNull($problem('conceptmap', ['rect'], ''));
        $this->assertNull($problem('flow', ['rect', 'diamond'], ''));
        $this->assertSame('shapesnotinprofile', $problem('conceptmap', ['rect', 'diamond'], ''));
        $this->assertSame('shapesnotinprofile', $problem('flow', ['made-up'], ''));
        $this->assertSame('unknownprofile', $problem('no such profile', [], ''));
        $this->resetAfterTest();
        $this->assertSame('', \qtype_vimipad::stored_reference(999999));
        $this->assertSame('', \qtype_vimipad::reference_to_store(0, ''));
        $this->assertSame('x', \qtype_vimipad::reference_to_store(0, ' x '));
    }
}
