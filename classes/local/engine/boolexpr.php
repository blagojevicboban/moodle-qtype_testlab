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
 * Boolean expressions over the conditions of a decision table.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local\engine;

/**
 * Twin of filter_testlab/engine/bool: or, and, not, parentheses and c1 to cN.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class boolexpr {
    /** Longest expression. */
    public const MAX_LENGTH = 200;

    /** One token. */
    private const TOKEN = '~[ \t\r\n]*(?:(c[1-6])|(and|&&)|(or|\|\|)|(not|!)|([()])|([^ \t\r\n]))~i';

    /** @var array Tokens being parsed. */
    private array $tokens = [];

    /** @var int Next token. */
    private int $position = 0;

    /** @var bool Whether nothing was wrong so far. */
    private bool $valid = true;

    /**
     * Parse an expression.
     *
     * @param mixed $text
     * @param int $count number of conditions
     * @return array|null the tree, or null when it is not valid
     */
    public static function parse($text, int $count): ?array {
        if (!is_string($text) || strlen($text) > self::MAX_LENGTH) {
            return null;
        }
        $parser = new self();
        preg_match_all(self::TOKEN, $text, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            if (($match[6] ?? '') !== '') {
                return null;
            }
            if (($match[1] ?? '') !== '') {
                $number = (int) substr($match[1], 1);
                if ($number > $count) {
                    return null;
                }
                $parser->tokens[] = $number - 1;
            } else if (($match[5] ?? '') !== '') {
                $parser->tokens[] = $match[5];
            } else {
                $parser->tokens[] = ($match[2] ?? '') !== '' ? 'and' : (($match[3] ?? '') !== '' ? 'or' : 'not');
            }
        }
        $tree = $parser->either();
        return $parser->valid && $parser->position === count($parser->tokens) ? $tree : null;
    }

    /**
     * The value of an expression.
     *
     * @param array $node from parse()
     * @param bool[] $values of the conditions
     * @return bool
     */
    public static function evaluate(array $node, array $values): bool {
        return match ($node[0]) {
            'c' => $values[$node[1]],
            'not' => !self::evaluate($node[1], $values),
            'and' => self::evaluate($node[1], $values) && self::evaluate($node[2], $values),
            default => self::evaluate($node[1], $values) || self::evaluate($node[2], $values),
        };
    }

    /**
     * Take the next token when it is the expected one.
     *
     * @param string $token
     * @return bool
     */
    private function accept(string $token): bool {
        if (($this->tokens[$this->position] ?? null) !== $token) {
            return false;
        }
        $this->position++;
        return true;
    }

    /**
     * A condition, a negation or a parenthesised expression.
     *
     * @return array|null
     */
    private function atom(): ?array {
        if ($this->accept('not')) {
            return ['not', $this->atom()];
        }
        if ($this->accept('(')) {
            $inner = $this->either();
            $this->valid = $this->accept(')') && $this->valid;
            return $inner;
        }
        $token = $this->tokens[$this->position] ?? null;
        $this->position++;
        if (is_int($token)) {
            return ['c', $token];
        }
        $this->valid = false;
        return null;
    }

    /**
     * A conjunction.
     *
     * @return array|null
     */
    private function both(): ?array {
        $node = $this->atom();
        while ($this->accept('and')) {
            $node = ['and', $node, $this->atom()];
        }
        return $node;
    }

    /**
     * A disjunction.
     *
     * @return array|null
     */
    private function either(): ?array {
        $node = $this->both();
        while ($this->accept('or')) {
            $node = ['or', $node, $this->both()];
        }
        return $node;
    }
}
