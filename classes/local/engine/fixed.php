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
 * Signed 32-bit integers, the only numbers of TL.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local\engine;

/**
 * Twin of filter_testlab/engine/fixed: arithmetic wraps around, division truncates towards zero and the remainder has the
 * sign of the dividend. Needs 64-bit PHP. Tested with the vectors of the filter.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fixed {
    /** Smallest value. */
    public const MIN = -2147483648;

    /** Largest value. */
    public const MAX = 2147483647;

    /**
     * Sum.
     *
     * @param int $a
     * @param int $b
     * @return int
     */
    public static function add(int $a, int $b): int {
        return self::wrap(self::check($a) + self::check($b));
    }

    /**
     * Difference.
     *
     * @param int $a
     * @param int $b
     * @return int
     */
    public static function sub(int $a, int $b): int {
        return self::wrap(self::check($a) - self::check($b));
    }

    /**
     * Product. Two 32-bit numbers always fit in 64 bits.
     *
     * @param int $a
     * @param int $b
     * @return int
     */
    public static function mul(int $a, int $b): int {
        return self::wrap(self::check($a) * self::check($b));
    }

    /**
     * Quotient, truncated towards zero.
     *
     * @param int $a
     * @param int $b
     * @return int
     */
    public static function div(int $a, int $b): int {
        return self::wrap(intdiv(self::check($a), self::divisor($b)));
    }

    /**
     * Remainder.
     *
     * @param int $a
     * @param int $b
     * @return int
     */
    public static function rem(int $a, int $b): int {
        return self::check($a) % self::divisor($b);
    }

    /**
     * Opposite number.
     *
     * @param int $a
     * @return int
     */
    public static function neg(int $a): int {
        return self::wrap(-self::check($a));
    }

    /**
     * The lowest 32 bits read as a signed number.
     *
     * @param int $value
     * @return int
     */
    private static function wrap(int $value): int {
        $value &= 0xFFFFFFFF;
        return $value > self::MAX ? $value - 0x100000000 : $value;
    }

    /**
     * An operand, checked.
     *
     * @param int $value
     * @return int
     * @throws \InvalidArgumentException not_int32
     */
    private static function check(int $value): int {
        if ($value < self::MIN || $value > self::MAX) {
            throw new \InvalidArgumentException('not_int32');
        }
        return $value;
    }

    /**
     * A divisor, checked.
     *
     * @param int $value
     * @return int
     * @throws \InvalidArgumentException not_int32 or division_by_zero
     */
    private static function divisor(int $value): int {
        if (self::check($value) === 0) {
            throw new \InvalidArgumentException('division_by_zero');
        }
        return $value;
    }
}
