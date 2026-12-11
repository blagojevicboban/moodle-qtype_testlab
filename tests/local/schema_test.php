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
 * Tests of the testlab-v1 format.
 *
 * @package    qtype_testlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local;

/**
 * The PHP validation reports the same errors as the JavaScript one.
 *
 * @covers \qtype_testlab\local\schema
 */
final class schema_test extends \basic_testcase {
    /**
     * Every vector of filter_testlab.
     */
    public function test_vectors(): void {
        $vectors = json_decode(file_get_contents(__DIR__ . '/../fixtures/schema-vectors.json'), true);
        $this->assertNotEmpty($vectors);
        foreach ($vectors as $case) {
            $result = schema::parse($case['raw']);
            $this->assertSame($case['errors'], $result['errors'], $case['name']);
            $this->assertSame((bool) $case['errors'], $result['config'] === null, $case['name']);
        }
    }
}
