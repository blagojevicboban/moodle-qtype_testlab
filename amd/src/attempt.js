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
 * The unit testing workspace of a quiz attempt: the files of the student are kept in a hidden input of the question.
 *
 * @module     qtype_testlab/attempt
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {mount} from 'filter_testlab/jest/widget';

/**
 * The files an input holds.
 *
 * @param {HTMLInputElement} input
 * @returns {Object<string, string>}
 */
const saved = (input) => {
    try {
        return JSON.parse(input.value) || {};
    } catch (e) {
        return {};
    }
};

/**
 * Show the workspace of one question.
 *
 * @param {Object} data
 * @param {string} data.containerId
 * @param {Object} data.config the scenario without what decides the mark
 * @param {boolean} data.readOnly
 */
export const init = ({containerId, config, readOnly}) => {
    const container = document.getElementById(containerId);
    const input = document.getElementById(`${containerId}-files`);
    if (!container || !input) {
        return;
    }
    mount(container, config, {
        files: saved(input),
        readOnly,
        // The autosave of the quiz watches hidden inputs itself.
        onChange: (files) => {
            input.value = JSON.stringify(files);
        },
    }).catch(Notification.exception);
};
