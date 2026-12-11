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
 * The pseudo-random generator xorshift32, the only source of randomness.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local\engine;

/**
 * Twin of filter_testlab/engine/prng, tested with the same vectors. Needs 64-bit PHP.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class prng {
    /** The state used for seed 0, which xorshift32 could never leave. */
    private const ZERO_SEED = 0x9E3779B9;

    /** @var int current state, 1 to 2^32 - 1 */
    private int $state;

    /**
     * A generator with its own state.
     *
     * @param int $seed 0 to 2^32 - 1
     * @throws \InvalidArgumentException seed
     */
    public function __construct(int $seed) {
        if ($seed < 0 || $seed > 0xFFFFFFFF) {
            throw new \InvalidArgumentException('seed');
        }
        $this->state = $seed === 0 ? self::ZERO_SEED : $seed;
    }

    /**
     * The next number from 1 to 2^32 - 1.
     *
     * @return int
     */
    public function next(): int {
        $x = $this->state;
        $x ^= ($x << 13) & 0xFFFFFFFF;
        $x ^= $x >> 17;
        $x ^= ($x << 5) & 0xFFFFFFFF;
        $this->state = $x;
        return $x;
    }

    /**
     * A number from min to max, both included.
     *
     * @param int $min signed 32-bit integer
     * @param int $max signed 32-bit integer, not below min
     * @return int
     * @throws \InvalidArgumentException range
     */
    public function between(int $min, int $max): int {
        if ($min < fixed::MIN || $max > fixed::MAX || $min > $max) {
            throw new \InvalidArgumentException('range');
        }
        return $min + $this->next() % ($max - $min + 1);
    }
}
