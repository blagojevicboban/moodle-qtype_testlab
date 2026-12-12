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
 * The PHP engine of documents gives what the JavaScript engine gives.
 *
 * @package    qtype_testlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local\engine;

/**
 * Runs tests/fixtures/docs-vectors.json, written from filter_testlab.
 *
 * @covers \qtype_testlab\local\engine\docs
 */
final class docs_test extends \basic_testcase {
    /**
     * Every grade of the vectors: the same fields, reasons and mark.
     */
    public function test_grades(): void {
        $vectors = json_decode(file_get_contents(__DIR__ . '/../../fixtures/docs-vectors.json'))->grades;
        $this->assertNotEmpty($vectors);
        foreach ($vectors as $case) {
            $expected = json_decode(json_encode($case->result), true);
            $result = docs::grade($case->config, $case->response);
            $this->assertEqualsWithDelta($expected['fraction'], $result['fraction'], 1e-12, $case->name);
            unset($expected['fraction'], $result['fraction']);
            $this->assertSame($expected, json_decode(json_encode($result), true), $case->name);
        }
    }
}
