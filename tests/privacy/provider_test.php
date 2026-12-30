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
 * Tests of the privacy provider of the TestLab question type.
 *
 * @package    qtype_testlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\metadata\types\external_location;

/**
 * Tests of the privacy provider.
 *
 * @package    qtype_testlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_testlab\privacy\provider
 */
final class provider_test extends \advanced_testcase {
    /**
     * The runner is declared as an external location, and every text of it exists.
     */
    public function test_get_metadata(): void {
        $items = provider::get_metadata(new collection('qtype_testlab'))->get_collection();
        $this->assertCount(1, $items);
        $this->assertInstanceOf(external_location::class, $items[0]);
        $this->assertSame(['files', 'site'], array_keys($items[0]->get_privacy_fields()));
        $strings = array_values($items[0]->get_privacy_fields());
        $strings[] = $items[0]->get_summary();
        foreach ($strings as $key) {
            $this->assertTrue(get_string_manager()->string_exists($key, 'qtype_testlab'), $key);
        }
    }
}
