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
 * Helper for the TestLab question editing form: load any built-in preset into checktype and config JSON.
 *
 * @module     qtype_testlab/editform
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString, getStrings} from 'core/str';
import Notification from 'core/notification';
import {PRESETS, presetById, presetStringKey} from 'filter_testlab/presets';

/**
 * Determine the qtype_testlab checktype that matches a preset scenario.
 *
 * @param {Object} cfg
 * @returns {string}
 */
const checkTypeFor = (cfg) => {
    const kind = (cfg.task || {}).kind || '';
    if (cfg.module === 'coverage') {
        return 'coverage';
    }
    if (cfg.module === 'design') {
        if (kind === 'bva') {
            return 'design_bva';
        }
        if (kind === 'table') {
            return 'design_table';
        }
        if (kind === 'pairwise') {
            return 'design_pairwise';
        }
        return 'mutation_kill';
    }
    if (cfg.module === 'document') {
        return kind || 'test_plan';
    }
    if (cfg.module === 'api') {
        return 'api_test';
    }
    if (cfg.module === 'web') {
        return 'web_test';
    }
    if (cfg.module === 'load') {
        return 'load_find';
    }
    return 'jest_suite';
};

/**
 * The scenario of a ready exercise with the text of its task, which is a string of the filter: without it the question
 * would not say what the student has to do.
 *
 * @param {Object} cfg
 * @returns {Promise<Object>}
 */
const withTask = async(cfg) => {
    if (!['design', 'coverage', 'document'].includes(cfg.module) || cfg.task.spec) {
        return cfg;
    }
    const spec = await getString(`${presetStringKey(cfg.preset)}_spec`, 'filter_testlab');
    return {...cfg, task: {...cfg.task, spec}};
};

/**
 * Populate the preset selector and wire the Load button on the question edit form.
 */
export const init = async() => {
    const select = document.getElementById('qtype-testlab-preset-select');
    const button = document.getElementById('qtype-testlab-preset-load');
    const checkField = document.getElementById('id_checktype');
    const configField = document.getElementById('id_config');
    if (!select || !button || !checkField || !configField) {
        return;
    }
    try {
        const names = await getStrings(PRESETS.map((p) => ({
            key: presetStringKey(p.preset),
            component: 'filter_testlab',
        })));
        PRESETS.forEach((p, i) => {
            const option = document.createElement('option');
            option.value = p.preset;
            option.textContent = `${names[i]} (${p.preset})`;
            select.appendChild(option);
        });
    } catch (error) {
        Notification.exception(error);
        return;
    }
    const load = async() => {
        const id = select.value;
        if (!id) {
            return;
        }
        const cfg = presetById(id);
        if (!cfg) {
            return;
        }
        checkField.value = checkTypeFor(cfg);
        configField.value = JSON.stringify(await withTask(cfg), null, 4);
        [checkField, configField].forEach((field) => field.dispatchEvent(new Event('change', {bubbles: true})));
    };
    button.addEventListener('click', () => {
        load().catch(Notification.exception);
    });
};
