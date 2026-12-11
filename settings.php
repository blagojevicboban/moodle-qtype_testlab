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
 * TestLab question type settings.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    // A site that already uses the CodeLab runner for tiny_codelab starts with the same address and secret.
    $runnerurl = new admin_setting_configtext(
        'qtype_testlab/runnerurl',
        get_string('runnerurl', 'qtype_testlab'),
        get_string('runnerurl_desc', 'qtype_testlab'),
        (string) get_config('tiny_codelab', 'runnerurl'),
        PARAM_RAW_TRIMMED
    );
    $settings->add($runnerurl);
    $settings->add(new admin_setting_configpasswordunmask(
        'qtype_testlab/runnersecret',
        get_string('runnersecret', 'qtype_testlab'),
        get_string('runnersecret_desc', 'qtype_testlab'),
        (string) get_config('tiny_codelab', 'runnersecret')
    ));
}
