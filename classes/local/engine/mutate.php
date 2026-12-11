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
 * Mutants of a TL program.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local\engine;

/**
 * Twin of filter_testlab/engine/mutate: the same mutants in the same order for the same seed.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mutate {
    /** Most mutants made of one program, before the equivalent ones are dropped. */
    public const MAX_VARIANTS = 200;

    /** Most combinations of the values near the edges. */
    private const MAX_PRODUCT = 500;

    /** Random probes. */
    private const RANDOM_PROBES = 200;

    /** What an operator is replaced with. */
    private const OPERATORS = [
        '<' => ['<=', '>='], '<=' => ['<', '>'], '>' => ['>=', '<='], '>=' => ['>', '<'], '==' => ['!='], '!=' => ['=='],
        '+' => ['-'], '-' => ['+'], '*' => ['/'], '/' => ['*'], '%' => ['*'], '&&' => ['||'], '||' => ['&&'],
    ];

    /** The parts of a node that hold expressions or statements, in the order they are mutated. */
    private const CHILDREN = [
        'arr' => ['items'], 'idx' => ['of', 'at'], 'len' => ['of'], 'neg' => ['of'], 'not' => ['of'], 'call' => ['args'],
        'bin' => ['left', 'right'], 'ret' => ['value'], 'let' => ['value'], 'set' => ['value'], 'seti' => ['at', 'value'],
        'if' => ['cond', 'then', 'other'], 'while' => ['cond', 'body'],
    ];

    /** Statements that can be removed. */
    private const DELETABLE = ['set', 'seti', 'if', 'while'];

    /**
     * The mutants of an exercise: those that differ from the program on some probe, at most so many.
     *
     * @param array $program from tl::parse()
     * @param array $inputs of objects with min and max
     * @param int $count
     * @param int $seed
     * @return array[] with the keys program, line, kind, from and to
     */
    public static function mutants(array $program, array $inputs, int $count, int $seed): array {
        return self::analyse($program, $inputs, $count, $seed)['mutants'];
    }

    /**
     * The mutants of mutants() and the variants that differ from the program on no probe.
     *
     * @param array $program from tl::parse()
     * @param array $inputs of objects with min and max
     * @param int $count
     * @param int $seed
     * @return array with the keys mutants and equivalent, items as variants()
     */
    public static function analyse(array $program, array $inputs, int $count, int $seed): array {
        $tries = self::probes($program, $inputs, $seed);
        $expected = array_map(fn($args) => tl::run($program, $args), $tries);
        $alive = [];
        $equivalent = [];
        foreach (self::variants($program) as $mutant) {
            foreach ($tries as $i => $args) {
                if (tl::run($mutant['program'], $args) !== $expected[$i]) {
                    $alive[] = $mutant;
                    continue 2;
                }
            }
            $equivalent[] = $mutant;
        }
        $order = array_keys($alive);
        $prng = new prng($seed);
        for ($i = count($order) - 1; $i > 0; $i--) {
            $j = $prng->between(0, $i);
            [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
        }
        $chosen = array_slice($order, 0, $count);
        sort($chosen);
        return ['mutants' => array_map(fn($i) => $alive[$i], $chosen), 'equivalent' => $equivalent];
    }

    /**
     * Every mutant of a program, equivalent ones included.
     *
     * @param array $program
     * @return array[]
     */
    public static function variants(array $program): array {
        $list = [];
        foreach ($program as $i => $function) {
            foreach (self::list_variants($function['body']) as $variant) {
                $copy = $program;
                $copy[$i]['body'] = $variant['node'];
                $list[] = ['program' => $copy, 'line' => $variant['line'], 'kind' => $variant['kind'],
                    'from' => $variant['from'], 'to' => $variant['to']];
            }
        }
        return array_slice($list, 0, self::MAX_VARIANTS);
    }

    /**
     * The inputs on which a mutant is compared with the program.
     *
     * @param array $program
     * @param array $inputs
     * @param int $seed
     * @return int[][]
     */
    public static function probes(array $program, array $inputs, int $seed): array {
        $known = [];
        self::constants($program, $known);
        $values = [];
        $product = 1;
        foreach ($inputs as $input) {
            $min = (int) $input->min;
            $max = (int) $input->max;
            $near = [$min, $min + 1, $max - 1, $max, 0];
            foreach ($known as $constant) {
                array_push($near, $constant - 1, $constant, $constant + 1);
            }
            $near = array_values(array_unique(array_filter($near, fn($v) => $v >= $min && $v <= $max)));
            sort($near);
            $values[] = $near;
            // Capped, so that the product of many inputs does not overflow.
            $product = min($product * count($near), self::MAX_PRODUCT + 1);
        }
        $prng = new prng($seed);
        $list = [];
        if ($product <= self::MAX_PRODUCT) {
            $list = [[]];
            foreach ($values as $options) {
                $rows = [];
                foreach ($list as $row) {
                    foreach ($options as $value) {
                        $rows[] = array_merge($row, [$value]);
                    }
                }
                $list = $rows;
            }
        } else {
            for ($i = 0; $i < self::MAX_PRODUCT; $i++) {
                $list[] = array_map(fn($v) => $v[$prng->between(0, count($v) - 1)], $values);
            }
        }
        for ($i = 0; $i < self::RANDOM_PROBES; $i++) {
            $list[] = array_map(fn($input) => $prng->between((int) $input->min, (int) $input->max), $inputs);
        }
        return $list;
    }

    /**
     * The numbers written in a program.
     *
     * @param mixed $node any part of the tree
     * @param int[] $found
     */
    private static function constants($node, array &$found): void {
        if (!is_array($node)) {
            return;
        }
        if (($node['t'] ?? null) === 'num') {
            $found[] = $node['value'];
        }
        foreach ($node as $value) {
            self::constants($value, $found);
        }
    }

    /**
     * One variant.
     *
     * @param array $node
     * @param int $line
     * @param string $kind
     * @param string $from
     * @param string $to
     * @return array
     */
    private static function change(array $node, int $line, string $kind, string $from = '', string $to = ''): array {
        return ['node' => $node, 'line' => $line, 'kind' => $kind, 'from' => $from, 'to' => $to];
    }

    /**
     * All the ways to change one node.
     *
     * @param array $node
     * @return array[]
     */
    private static function node_variants(array $node): array {
        $list = [];
        $type = $node['t'];
        $line = $node['line'];
        if ($type === 'bin') {
            foreach (self::OPERATORS[$node['op']] as $op) {
                $list[] = self::change(array_merge($node, ['op' => $op]), $line, 'operator', $node['op'], $op);
            }
        }
        if ($type === 'num') {
            foreach ([$node['value'] + 1, $node['value'] - 1] as $value) {
                if ($value >= 0 && $value <= fixed::MAX) {
                    $changed = array_merge($node, ['value' => $value]);
                    $list[] = self::change($changed, $line, 'constant', (string) $node['value'], (string) $value);
                }
            }
        }
        if ($type === 'if' || $type === 'while') {
            $cond = ['t' => 'not', 'of' => $node['cond'], 'line' => $line];
            $list[] = self::change(array_merge($node, ['cond' => $cond]), $line, 'negate');
        }
        foreach (self::CHILDREN[$type] ?? [] as $key) {
            $child = $node[$key];
            if (!$child) {
                continue;
            }
            $found = isset($child['t']) ? self::node_variants($child) : self::list_variants($child);
            foreach ($found as $variant) {
                $variant['node'] = array_merge($node, [$key => $variant['node']]);
                $list[] = $variant;
            }
        }
        return $list;
    }

    /**
     * All the ways to change one node of a list, among them removing a statement.
     *
     * @param array $nodes
     * @return array[] as node_variants(), where node is the changed list
     */
    private static function list_variants(array $nodes): array {
        $list = [];
        foreach ($nodes as $i => $node) {
            if (in_array($node['t'], self::DELETABLE, true)) {
                $rest = $nodes;
                array_splice($rest, $i, 1);
                $list[] = self::change($rest, $node['line'], 'delete');
            }
            foreach (self::node_variants($node) as $variant) {
                $changed = $nodes;
                $changed[$i] = $variant['node'];
                $variant['node'] = $changed;
                $list[] = $variant;
            }
        }
        return $list;
    }
}
