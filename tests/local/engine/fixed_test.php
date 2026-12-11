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
 * Tests of the integer arithmetic and of the generator.
 *
 * @package    qtype_testlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local\engine;

/**
 * The PHP engine gives the same numbers as the JavaScript one.
 *
 * @covers \qtype_testlab\local\engine\fixed
 * @covers \qtype_testlab\local\engine\prng
 */
final class fixed_test extends \basic_testcase {
    /**
     * The vectors of filter_testlab.
     *
     * @return array
     */
    private static function vectors(): array {
        return json_decode(file_get_contents(__DIR__ . '/../../fixtures/fixed-vectors.json'), true);
    }

    /**
     * Every operation.
     */
    public function test_operations(): void {
        $ops = self::vectors()['ops'];
        $this->assertGreaterThan(1000, count($ops));
        foreach ($ops as ['op' => $op, 'args' => $args, 'expect' => $expect]) {
            $this->assertSame($expect, fixed::{$op}(...$args), $op . '(' . implode(', ', $args) . ')');
        }
    }

    /**
     * Every seed.
     */
    public function test_generator(): void {
        foreach (self::vectors()['prng'] as ['seed' => $seed, 'next' => $next, 'between' => $ranges]) {
            $generator = new prng($seed);
            foreach ($next as $expect) {
                $this->assertSame($expect, $generator->next(), "seed $seed");
            }
            foreach ($ranges as ['min' => $min, 'max' => $max, 'values' => $values]) {
                $generator = new prng($seed);
                foreach ($values as $expect) {
                    $this->assertSame($expect, $generator->between($min, $max), "seed $seed, $min to $max");
                }
            }
        }
    }

    /**
     * Division by zero is refused.
     */
    public function test_division_by_zero(): void {
        $this->expectExceptionMessage('division_by_zero');
        fixed::rem(1, 0);
    }
}
