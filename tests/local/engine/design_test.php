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
 * The PHP engine of test design gives what the JavaScript engine gives.
 *
 * @package    qtype_testlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local\engine;

/**
 * Runs tests/fixtures/design-vectors.json, written from filter_testlab.
 *
 * @covers \qtype_testlab\local\engine\tl
 * @covers \qtype_testlab\local\engine\mutate
 * @covers \qtype_testlab\local\engine\coverage
 * @covers \qtype_testlab\local\engine\boolexpr
 * @covers \qtype_testlab\local\engine\design
 */
final class design_test extends \basic_testcase {
    /**
     * One list of the vectors.
     *
     * @param string $key
     * @return array of stdClass
     */
    private static function vectors(string $key): array {
        return json_decode(file_get_contents(__DIR__ . '/../../fixtures/design-vectors.json'))->$key;
    }

    /**
     * Objects as arrays, for comparison.
     *
     * @param mixed $value
     * @return mixed
     */
    private static function plain($value) {
        return json_decode(json_encode($value), true);
    }

    /**
     * Outcomes and errors of programs.
     */
    public function test_programs(): void {
        foreach (self::vectors('programs') as $case) {
            $parsed = tl::parse($case->source);
            $this->assertEquals(self::plain($case->error), $parsed['error'], $case->name);
            foreach ($case->runs as $run) {
                $this->assertSame($run->outcome, tl::run($parsed['program'], $run->args), $case->name);
            }
        }
    }

    /**
     * The same items to cover, and the same of them covered by the same runs.
     */
    public function test_coverage(): void {
        foreach (self::vectors('coverage') as $case) {
            $analysis = coverage::analyse(tl::parse($case->source)['program']);
            $this->assertEquals(self::plain($case->items), $analysis['items'], $case->name);
            foreach ($case->runs as $run) {
                $hits = [];
                $this->assertSame($run->outcome, tl::run($analysis['program'], $run->args, $hits), $case->name);
                $keys = array_keys($hits);
                sort($keys, SORT_STRING);
                $this->assertSame($run->hits, $keys, $case->name);
            }
        }
    }

    /**
     * Boolean expressions.
     */
    public function test_bool(): void {
        foreach (self::vectors('bools') as $case) {
            $this->assertEquals($case->tree, boolexpr::parse($case->text, $case->count), $case->text);
        }
    }

    /**
     * The same mutants in the same order.
     */
    public function test_mutants(): void {
        foreach (self::vectors('mutations') as $case) {
            $made = mutate::mutants(tl::parse($case->source)['program'], $case->inputs, $case->count, $case->seed);
            $made = array_map(fn($m) => array_diff_key($m, ['program' => null]), $made);
            $this->assertEquals(self::plain($case->mutants), $made, $case->name);
        }
    }

    /**
     * The same marks and reports.
     */
    public function test_grades(): void {
        foreach (self::vectors('grades') as $case) {
            $result = self::plain(design::grade($case->config, $case->response));
            $expected = self::plain($case->result);
            $this->assertEqualsWithDelta($expected['fraction'], $result['fraction'], 1e-9, $case->name);
            unset($expected['fraction'], $result['fraction']);
            // The arguments of invalid tests are only echoed back.
            foreach (['tests'] as $key) {
                foreach ($expected[$key] ?? [] as $i => $test) {
                    if ($test['status'] === 'invalid') {
                        unset($expected[$key][$i]['args'], $result[$key][$i]['args']);
                    }
                }
            }
            $this->assertEquals($expected, $result, $case->name);
        }
    }

    /**
     * Every different evaluation of a decision is kept once, however long a loop runs.
     */
    public function test_evaluations_are_kept_once(): void {
        $source = "fn f(n) {\n    let i = 0;\n    while (i < n) {\n        i = i + 1;\n        if (i < 0) {\n"
            . "            return 1;\n        }\n    }\n    return i;\n}";
        $analysis = coverage::analyse(tl::parse($source)['program']);
        $hits = [];
        $evals = [];
        $this->assertSame('1000', tl::run($analysis['program'], [1000], $hits, $evals));
        $this->assertCount(3, $evals);
        $this->assertSame(['m0'], coverage::mcdc_hits($analysis['items']['mcdc'], $evals));
    }
}
