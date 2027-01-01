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
 * TestLab question type upgrade steps.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade qtype_testlab.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_qtype_testlab_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    if ($oldversion < 2026121101) {
        // Version 0.1 had no questions and no table.
        $table = new xmldb_table('qtype_testlab_options');
        if (!$dbman->table_exists($table)) {
            $dbman->install_one_table_from_xmldb_file(__DIR__ . '/install.xml', 'qtype_testlab_options');
        }
        upgrade_plugin_savepoint(true, 2026121101, 'qtype', 'testlab');
    }

    if ($oldversion < 2027010101) {
        $table = new xmldb_table('qtype_testlab_options');
        $field = new xmldb_field('aihints', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0', 'solution');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        upgrade_plugin_savepoint(true, 2027010101, 'qtype', 'testlab');
    }

    return true;
}
