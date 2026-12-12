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
 * The workspace of a quiz attempt: what the student writes is kept in a hidden input of the question.
 *
 * @module     qtype_testlab/attempt
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Notification from 'core/notification';
import {mount} from 'filter_testlab/jest/widget';
import {mount as mountDesign} from 'filter_testlab/design/widget';
import {mount as mountDocument} from 'filter_testlab/doc/widget';

/**
 * What an input holds.
 *
 * @param {HTMLInputElement} input
 * @returns {Object}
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
 * @param {string} containerId its data-config is the scenario without what decides the mark
 * @param {boolean} readOnly
 */
export const init = (containerId, readOnly) => {
    const container = document.getElementById(containerId);
    const input = document.getElementById(`${containerId}-files`);
    if (!container || !input) {
        return;
    }
    const config = JSON.parse(container.getAttribute('data-config'));
    // The autosave of the quiz watches hidden inputs itself.
    const onChange = (value) => {
        input.value = JSON.stringify(value);
    };
    const own = {spec: (config.task || {}).spec, answer: saved(input), readOnly, onChange};
    let shown;
    if (config.module === 'document') {
        shown = mountDocument(container, config, own);
    } else if (config.module === 'design' || config.module === 'coverage') {
        shown = mountDesign(container, config, own);
    } else {
        shown = mount(container, config, {files: saved(input), readOnly, onChange});
    }
    shown.catch(Notification.exception);
};
