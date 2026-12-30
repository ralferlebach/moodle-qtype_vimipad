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
 * Tests for the adapter between a question attempt and the editor.
 *
 * @module     qtype_vimipad/tests/attempt
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {init} from '../../amd/src/attempt.js';

describe('question attempt adapter', () => {
    let mountValue;
    let names;

    beforeEach(() => {
        mountValue = jest.fn();
        window.require = (modules, callback) => {
            names = modules;
            callback({mountValue});
        };
        window.M = {str: {'mod_vimipad': {known: 'Known'}}};
        document.body.innerHTML = '<input id="value" type="hidden" value=\'{"nodes":[]}\'><div id="editor"></div>';
    });

    test('hands the stored answer, profile and configuration to the editor', () => {
        init('editor', 'value', 'flow', false, '{"allowedshapes":["rect"]}');
        expect(names).toEqual(['mod_vimipad/editor_lazy']);
        const [element, config] = mountValue.mock.calls[0];
        expect(element.id).toBe('editor');
        expect(config).toMatchObject({
            value: '{"nodes":[]}', profile: 'flow', readonly: false, formconfigs: {allowedshapes: ['rect']},
            showViewToggle: true,
        });
        expect(config.getString('known')).toBe('Known');
        expect(config.getString('unknown')).toBeUndefined();
        delete window.M;
        expect(config.getString('known')).toBeUndefined();
    });

    test('every edit reaches the form field that is submitted', () => {
        init('editor', 'value', 'conceptmap', false, '');
        mountValue.mock.calls[0][1].onChange('{"nodes":[1]}');
        expect(document.getElementById('value').value).toBe('{"nodes":[1]}');
        mountValue.mock.calls[0][1].onChange('{"nodes":[1,2]}');
        expect(document.getElementById('value').value).toBe('{"nodes":[1,2]}');
    });

    test('a submitted attempt is shown read-only', () => {
        init('editor', 'value', 'conceptmap', true, undefined);
        expect(mountValue.mock.calls[0][1].readonly).toBe(true);
    });

    test('an empty answer and a broken configuration still give an editor', () => {
        document.getElementById('value').value = '';
        init('editor', 'value', 'conceptmap', false, '{broken');
        expect(mountValue.mock.calls[0][1]).toMatchObject({value: '', formconfigs: undefined});
    });

    test('nothing happens when the question is not on the page', () => {
        init('elsewhere', 'value', 'conceptmap', false, '');
        init('editor', 'elsewhere', 'conceptmap', false, '');
        expect(mountValue).not.toHaveBeenCalled();
    });
});
