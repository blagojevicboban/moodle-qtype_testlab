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
 * Tests of the TestLab question type.
 *
 * @package    qtype_testlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab;

/**
 * The question type is installed but offers no questions yet.
 *
 * @covers \qtype_testlab
 */
final class questiontype_test extends \advanced_testcase {
    /**
     * It is not offered when a question is added.
     */
    public function test_not_creatable(): void {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');
        $this->assertSame('testlab', \question_bank::get_qtype('testlab')->name());
        $this->assertArrayNotHasKey('testlab', \question_bank::get_creatable_qtypes());
    }
}
