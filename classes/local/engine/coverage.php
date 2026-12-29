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
 * What of a TL program a set of test cases covers.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local\engine;

/**
 * Twin of filter_testlab/engine/coverage: the same items in the same order, with the same keys.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class coverage {
    /** The criteria, from the weakest. */
    public const CRITERIA = ['statements', 'branches', 'conditions', 'mcdc', 'paths', 'defuse'];

    /** Most paths of a program for which path coverage can be measured. */
    public const MAX_PATHS = 64;

    /** How strongly each operator binds. */
    private const LEVEL = ['||' => 1, '&&' => 2, '==' => 3, '!=' => 3, '<' => 4, '<=' => 4, '>' => 4, '>=' => 4,
        '+' => 5, '-' => 5, '*' => 6, '/' => 6, '%' => 6];

    /** Binding of the unary operators. */
    private const UNARY = 7;

    /** @var array[] Statements of the program. */
    private array $statements = [];

    /** @var array[] Statements that decide: if and while. */
    private array $decisions = [];

    /** @var array[] Conditions of the decisions. */
    private array $conditions = [];

    /** @var array[] Paths that end with a return. */
    private array $paths = [];

    /** @var bool Whether there are more paths than MAX_PATHS. */
    private bool $many = false;

    /** @var array[] Definition-use pairs by key. */
    private array $pairs = [];

    /**
     * An expression as source text.
     *
     * @param array $node
     * @param int $outer binding of what surrounds it
     * @return string
     */
    public static function unparse(array $node, int $outer = 0): string {
        $items = fn($list) => implode(', ', array_map(fn($item) => self::unparse($item), $list));
        switch ($node['t']) {
            case 'num':
                return (string) $node['value'];
            case 'var':
                return $node['name'];
            case 'call':
                return $node['name'] . '(' . $items($node['args']) . ')';
            case 'len':
                return 'len(' . self::unparse($node['of']) . ')';
            case 'arr':
                return '[' . $items($node['items']) . ']';
            case 'idx':
                return self::unparse($node['of'], self::UNARY) . '[' . self::unparse($node['at']) . ']';
            case 'neg':
                return '-' . self::unparse($node['of'], self::UNARY);
            case 'not':
                return '!' . self::unparse($node['of'], self::UNARY);
            default:
                $level = self::LEVEL[$node['op']];
                $text = self::unparse($node['left'], $level) . ' ' . $node['op'] . ' '
                    . self::unparse($node['right'], $level + 1);
                return $level < $outer ? "($text)" : $text;
        }
    }

    /**
     * Everything of a program that each criterion asks to cover.
     *
     * @param array $program from tl::parse()
     * @return array with the keys program (the one to run) and items (criterion => list; null for paths when too many)
     */
    public static function analyse(array $program): array {
        $found = new self();
        $marked = [];
        foreach ($program as $function) {
            $function['body'] = $found->block($function['body']);
            $marked[] = $function;
        }
        $found->walk($marked[0]['body'], [[]]);
        foreach ($program as $function) {
            $defs = [];
            foreach ($function['params'] as $param) {
                $defs[$param] = [$function['line'] => true];
            }
            $found->flow_block($function['body'], $defs);
        }
        $pairs = array_values($found->pairs);
        usort($pairs, fn($a, $b) => ($a['def'] <=> $b['def']) ?: ($a['use'] <=> $b['use']) ?: strcmp($a['name'], $b['name']));
        $both = function (array $list, string $id, string $letter): array {
            $items = [];
            foreach ($list as $item) {
                foreach ([true, false] as $value) {
                    $one = ['key' => $letter . $item[$id] . ($value ? 'T' : 'F'), 'line' => $item['line'], 'value' => $value];
                    $items[] = isset($item['text']) ? $one + ['text' => $item['text']] : $one;
                }
            }
            return $items;
        };
        return ['program' => $marked, 'items' => [
            'statements' => array_map(fn($s) => ['key' => 's' . $s['s'], 'line' => $s['line']], $found->statements),
            'branches' => $both($found->decisions, 's', 'b'),
            'conditions' => $both($found->conditions, 'c', 'k'),
            'mcdc' => array_map(fn($c) => [
                'key' => 'm' . $c['c'],
                'c' => $c['c'],
                's' => $c['s'],
                'line' => $c['line'],
                'text' => $c['text'],
            ], $found->conditions),
            'paths' => $found->many ? null : array_map(fn($path) => [
                'key' => 'p' . self::path_key($path),
                'steps' => array_map(fn($step) => ['line' => $step['line'], 'value' => $step['value']], $path),
            ], $found->paths),
            'defuse' => array_map(fn($p) => ['key' => "d{$p['name']}:{$p['def']}:{$p['use']}"] + $p, $pairs),
        ]];
    }

    /**
     * Whether two evaluations of the same decision form a short-circuit MC/DC independence pair for condition c.
     *
     * @param array $a
     * @param array $b
     * @param int $c
     * @return bool
     */
    private static function is_mcdc_pair(array $a, array $b, int $c): bool {
        if (
            $a['out'] === $b['out'] || !array_key_exists($c, $a['conds']) || !array_key_exists($c, $b['conds'])
            || $a['conds'][$c] === $b['conds'][$c]
        ) {
            return false;
        }
        foreach ($a['conds'] as $k => $val) {
            if ((int) $k !== $c && array_key_exists($k, $b['conds']) && $b['conds'][$k] !== $val) {
                return false;
            }
        }
        return true;
    }

    /**
     * Keys of MC/DC items satisfied by the recorded decision evaluations.
     *
     * @param array[] $items from analyse()['items']['mcdc']
     * @param array[] $evals recorded by tl::run()
     * @return string[]
     */
    public static function mcdc_hits(array $items, array $evals): array {
        $bydecision = [];
        foreach ($evals as $ev) {
            $bydecision[$ev['s']][] = $ev;
        }
        $covered = [];
        foreach ($items as $item) {
            $list = $bydecision[$item['s']] ?? [];
            $n = count($list);
            $matched = false;
            for ($i = 0; $i < $n && !$matched; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    if (self::is_mcdc_pair($list[$i], $list[$j], $item['c'])) {
                        $covered[] = $item['key'];
                        $matched = true;
                        break;
                    }
                }
            }
        }
        return $covered;
    }

    /**
     * The name of a path.
     *
     * @param array[] $path steps of s and value
     * @return string
     */
    public static function path_key(array $path): string {
        return implode('', array_map(fn($step) => $step['s'] . ($step['value'] ? 'T' : 'F'), $path));
    }

    /**
     * Number the conditions of a decision: the operands of and, or and not are conditions of their own.
     *
     * @param array $node
     * @param int $s decision statement id
     * @return array
     */
    private function mark(array $node, int $s): array {
        if ($node['t'] === 'bin' && ($node['op'] === '&&' || $node['op'] === '||')) {
            $node['left'] = $this->mark($node['left'], $s);
            $node['right'] = $this->mark($node['right'], $s);
        } else if ($node['t'] === 'not') {
            $node['of'] = $this->mark($node['of'], $s);
        } else if ($node['t'] !== 'num') {
            $c = count($this->conditions);
            $this->conditions[] = ['c' => $c, 's' => $s, 'line' => $node['line'], 'text' => self::unparse($node)];
            $node['c'] = $c;
        }
        return $node;
    }

    /**
     * Number the statements.
     *
     * @param array $list statements
     * @return array
     */
    private function block(array $list): array {
        $result = [];
        foreach ($list as $node) {
            $s = count($this->statements);
            $this->statements[] = ['s' => $s, 'line' => $node['line']];
            $node['s'] = $s;
            if ($node['t'] === 'if' || $node['t'] === 'while') {
                $this->decisions[] = ['s' => $s, 'line' => $node['line']];
                $node['cond'] = $this->mark($node['cond'], $s);
                if ($node['t'] === 'while') {
                    $node['body'] = $this->block($node['body']);
                } else {
                    $node['then'] = $this->block($node['then']);
                    $node['other'] = $node['other'] ? $this->block($node['other']) : null;
                }
            }
            $result[] = $node;
        }
        return $result;
    }

    /**
     * Follow the paths of the function under test, every loop run at most once.
     *
     * @param array $statements
     * @param array $open paths that arrive here
     * @return array paths that run past the statements
     */
    private function walk(array $statements, array $open): array {
        $step = fn($node, $value) => fn($path) => array_merge($path, [['s' => $node['s'], 'line' => $node['line'],
            'value' => $value]]);
        foreach ($statements as $node) {
            if ($this->many || !$open) {
                return [];
            }
            if ($node['t'] === 'ret') {
                array_push($this->paths, ...$open);
                $open = [];
            } else if ($node['t'] === 'if') {
                $yes = $this->walk($node['then'], array_map($step($node, true), $open));
                $no = array_map($step($node, false), $open);
                $open = array_merge($yes, $node['other'] ? $this->walk($node['other'], $no) : $no);
            } else if ($node['t'] === 'while') {
                $none = array_map($step($node, false), $open);
                $open = array_merge($none, $this->walk($node['body'], array_map($step($node, true), $open)));
            }
            $this->many = $this->many || count($this->paths) + count($open) > self::MAX_PATHS;
        }
        return $open;
    }

    /**
     * Note the pairs of the variables an expression reads.
     *
     * @param mixed $node any part of the tree
     * @param array $defs variable => [line => true]
     */
    private function reads($node, array $defs): void {
        if (!is_array($node)) {
            return;
        }
        if (($node['t'] ?? null) === 'var') {
            $this->pair($node['name'], $defs, $node['line']);
        }
        foreach ($node as $value) {
            $this->reads($value, $defs);
        }
    }

    /**
     * Note that every definition of a variable that arrives here reaches a use.
     *
     * @param string $name
     * @param array $defs
     * @param int $use line
     */
    private function pair(string $name, array $defs, int $use): void {
        foreach (array_keys($defs[$name] ?? []) as $def) {
            $this->pairs["$name:$def:$use"] = ['name' => $name, 'def' => $def, 'use' => $use];
        }
    }

    /**
     * The definitions that reach the point after either way.
     *
     * @param array|null $a null when no way gets there
     * @param array|null $b
     * @return array|null
     */
    private static function join(?array $a, ?array $b): ?array {
        if ($a === null || $b === null) {
            return $a ?? $b;
        }
        foreach ($b as $name => $lines) {
            $a[$name] = ($a[$name] ?? []) + $lines;
        }
        return $a;
    }

    /**
     * The definitions that reach the end of statements.
     *
     * @param array $statements
     * @param array $defs
     * @return array|null null when every way returns
     */
    private function flow_block(array $statements, array $defs): ?array {
        foreach ($statements as $node) {
            $defs = $this->flow($node, $defs);
            if ($defs === null) {
                break;
            }
        }
        return $defs;
    }

    /**
     * The definitions that reach the point after one statement.
     *
     * @param array $node
     * @param array $defs
     * @return array|null
     */
    private function flow(array $node, array $defs): ?array {
        if ($node['t'] === 'ret') {
            $this->reads($node['value'], $defs);
            return null;
        }
        if ($node['t'] === 'if') {
            $this->reads($node['cond'], $defs);
            $other = $node['other'] ? $this->flow_block($node['other'], $defs) : $defs;
            return self::join($this->flow_block($node['then'], $defs), $other);
        }
        if ($node['t'] === 'while') {
            $head = $defs;
            while (true) {
                $this->reads($node['cond'], $head);
                $next = self::join($head, $this->flow_block($node['body'], $head));
                if (array_sum(array_map('count', $next)) === array_sum(array_map('count', $head))) {
                    return $head;
                }
                $head = $next;
            }
        }
        if ($node['t'] === 'seti') {
            $this->pair($node['name'], $defs, $node['line']);
            $this->reads($node['at'], $defs);
        }
        $this->reads($node['value'], $defs);
        $defs[$node['name']] = [$node['line'] => true];
        return $defs;
    }
}
