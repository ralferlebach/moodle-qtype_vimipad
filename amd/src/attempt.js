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
 * Mount the ViMi Pad editor onto a question attempt's answer field.
 *
 * The question response is a single self-contained map value. This module reads
 * the current value from a hidden input, mounts the embeddable editor bound to
 * an in-memory value transport (mod_vimipad/editor_lazy mountValue), and mirrors
 * every edit back into the hidden input so it is submitted with the quiz form.
 *
 * @module     qtype_vimipad/attempt
 * @copyright  2026 Ralf Erlebach
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Initialise the editor for one question attempt.
 *
 * @param {string} containerId The id of the element to mount the editor into.
 * @param {string} inputId The id of the hidden input carrying the map value.
 * @param {string} profile The diagram profile to constrain the map to.
 * @param {boolean} readonly Whether the attempt is view-only (already submitted).
 * @param {string} formconfigsJson The form configs (JSON) from mod_vimipad, by profile.
 */
export const init = (containerId, inputId, profile, readonly, formconfigsJson) => {
    const container = document.getElementById(containerId);
    const input = document.getElementById(inputId);
    if (!container || !input) {
        return;
    }

    let formconfigs;
    try {
        formconfigs = formconfigsJson ? JSON.parse(formconfigsJson) : undefined;
    } catch (e) {
        formconfigs = undefined;
    }

    require(['mod_vimipad/editor_lazy'], (editor) => {
        editor.mountValue(container, {
            value: input.value || '',
            onChange: (valuejson) => {
                input.value = valuejson;
            },
            profile: profile,
            readonly: readonly,
            formconfigs: formconfigs,
            // Without the list the map could not be read by a screen reader.
            showViewToggle: true,
            getString: (key) => {
                const store = window.M && window.M.str && window.M.str.mod_vimipad;
                return store && store[key] !== undefined ? store[key] : undefined;
            },
        });
    });
};
