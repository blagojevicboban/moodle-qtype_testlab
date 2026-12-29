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
 * The mark of a test design.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local\engine;

/**
 * Twin of filter_testlab/engine/design. Scenarios and responses are decoded with objects as stdClass.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class design {
    /** Most test cases, rules or rows of a response that are read. */
    public const MAX_ROWS = 200;

    /**
     * The kind of a scenario of the modules design and coverage.
     *
     * @param \stdClass $config
     * @return string mutation_kill, bva, table, pairwise or coverage
     */
    public static function kind(\stdClass $config): string {
        if (($config->module ?? '') === 'coverage') {
            return 'coverage';
        }
        return $config->task->kind ?? 'mutation_kill';
    }

    /**
     * Grade a response to a valid scenario of the module design or coverage.
     *
     * @param \stdClass $config
     * @param mixed $response decoded JSON
     * @return array with fraction from 0 to 1, the kind and what the report needs
     */
    public static function grade(\stdClass $config, $response): array {
        $response = $response instanceof \stdClass ? (array) $response : [];
        $kind = self::kind($config);
        $result = match ($kind) {
            'mutation_kill' => self::mutation($config, $response),
            'bva' => self::bva($config, $response),
            'table' => self::table($config->task, $response),
            'pairwise' => self::pairwise($config->task, $response),
            'coverage' => self::coverage($config, $response),
        };
        return ['kind' => $kind] + $result;
    }

    /**
     * The first rows of a list.
     *
     * @param mixed $value
     * @return array
     */
    private static function rows($value): array {
        return is_array($value) ? array_slice($value, 0, self::MAX_ROWS) : [];
    }

    /**
     * A whole number in a range; as in JavaScript, 7.0 is the whole number 7.
     *
     * @param mixed $value
     * @param int $min
     * @param int $max
     * @return int|null
     */
    private static function int($value, int $min = fixed::MIN, int $max = fixed::MAX): ?int {
        if (!is_int($value) && !(is_float($value) && floor($value) === $value)) {
            return null;
        }
        return $value >= $min && $value <= $max ? (int) $value : null;
    }

    /**
     * Whether an expected value written by the student is the outcome of the program.
     *
     * @param mixed $expect an integer, a list of integers or 'error'
     * @param string $outcome of tl::run()
     * @return bool
     */
    private static function is_expected($expect, string $outcome): bool {
        if (str_starts_with($outcome, 'error:')) {
            return $expect === 'error';
        }
        $items = array_map(fn($item) => self::int($item), is_array($expect) ? $expect : [$expect]);
        if (in_array(null, $items, true)) {
            return false;
        }
        return json_encode(is_array($expect) ? $items : $items[0]) === $outcome;
    }

    /**
     * Check every test case of a response.
     *
     * @param \stdClass $config
     * @param array|null $program
     * @param mixed $tests list of {in, expect}
     * @param int $max tests that count
     * @return array[] with args, status (ok, wrong, invalid or extra) and actual
     */
    public static function check_tests(\stdClass $config, ?array $program, $tests, int $max): array {
        $counted = 0;
        $list = [];
        foreach (self::rows($tests) as $test) {
            $test = $test instanceof \stdClass ? (array) $test : [];
            $args = is_array($test['in'] ?? null) ? $test['in'] : [];
            $values = [];
            foreach ($config->inputs as $i => $input) {
                $values[] = self::int($args[$i] ?? null, (int) $input->min, (int) $input->max);
            }
            if (count($args) !== count($config->inputs) || in_array(null, $values, true)) {
                $list[] = ['args' => $args, 'status' => 'invalid', 'actual' => null];
                continue;
            }
            if ($counted >= $max) {
                $list[] = ['args' => $values, 'status' => 'extra', 'actual' => null];
                continue;
            }
            $counted++;
            $actual = $program === null ? null : tl::run($program, $values);
            // For coverage only the inputs matter.
            $ok = $actual === null || ($config->module ?? '') === 'coverage'
                || self::is_expected($test['expect'] ?? null, $actual);
            $list[] = ['args' => $values, 'status' => $ok ? 'ok' : 'wrong', 'actual' => $actual];
        }
        return $list;
    }

    /**
     * Tests that must kill mutants of the program.
     *
     * @param \stdClass $config
     * @param array $response
     * @return array
     */
    private static function mutation(\stdClass $config, array $response): array {
        $program = tl::parse($config->program)['program'];
        $task = $config->task ?? new \stdClass();
        $tests = self::check_tests($config, $program, $response['tests'] ?? null, (int) ($task->maxTests ?? self::MAX_ROWS));
        $good = array_filter($tests, fn($test) => $test['status'] === 'ok');
        $seed = (int) ($config->meta->seed ?? 0);
        $found = mutate::analyse($program, $config->inputs, (int) ($task->mutants ?? 10), $seed);
        $made = $found['mutants'];
        $describe = fn($m) => ['line' => $m['line'], 'kind' => $m['kind'], 'from' => $m['from'], 'to' => $m['to']];
        $killedlist = [];
        foreach ($made as $mutant) {
            $killed = false;
            foreach ($good as $test) {
                if (tl::run($mutant['program'], $test['args']) !== $test['actual']) {
                    $killed = true;
                    break;
                }
            }
            $killedlist[] = $killed;
        }
        $killed = count(array_filter($killedlist));
        $needed = min((int) ($task->killAtLeast ?? count($made)), count($made));
        return [
            'fraction' => $needed ? min($killed, $needed) / $needed : 0,
            'tests' => $tests,
            'killed' => $killed,
            'needed' => $needed,
            'killedlist' => $killedlist,
            'mutants' => array_map($describe, $made),
            'equivalent' => array_map($describe, $found['equivalent']),
        ];
    }

    /**
     * Test cases that must cover the program.
     *
     * @param \stdClass $config
     * @param array $response
     * @return array
     */
    private static function coverage(\stdClass $config, array $response): array {
        $task = $config->task;
        $analysis = coverage::analyse(tl::parse($config->program)['program']);
        $items = $analysis['items'];
        $max = (int) ($task->maxTests ?? self::MAX_ROWS);
        $tests = self::check_tests($config, null, $response['tests'] ?? null, $max);
        $hits = [];
        $evals = [];
        foreach ($tests as &$test) {
            if ($test['status'] === 'ok') {
                $test['actual'] = tl::run($analysis['program'], $test['args'], $hits, $evals);
            }
        }
        unset($test);
        foreach (coverage::mcdc_hits($items['mcdc'], $evals) as $key) {
            $hits[$key] = true;
        }
        $count = fn($name) => count(array_filter($items[$name], fn($item) => isset($hits[$item['key']])));
        $criterion = $task->criterion;
        $total = count($items[$criterion]);
        $covered = $count($criterion);
        $needed = intdiv($total * (int) ($task->target ?? 100) + 99, 100);
        $summary = [];
        foreach (coverage::CRITERIA as $name) {
            if (!empty($items[$name])) {
                $summary[] = ['criterion' => $name, 'covered' => $count($name), 'total' => count($items[$name])];
            }
        }
        $keys = array_map('strval', array_keys($hits));
        sort($keys, SORT_STRING);
        return [
            'fraction' => $needed ? min($covered, $needed) / $needed : 0,
            'tests' => $tests,
            'criterion' => $criterion,
            'covered' => $covered,
            'total' => $total,
            'needed' => $needed,
            'summary' => $summary,
            'missing' => array_values(array_filter($items[$criterion], fn($item) => !isset($hits[$item['key']]))),
            'hits' => $keys,
        ];
    }

    /**
     * The boundary values of an input: the first and the last number of every class.
     *
     * @param \stdClass $input
     * @param int[] $starts the first numbers of the classes after the first one
     * @return int[]
     */
    public static function boundaries(\stdClass $input, array $starts): array {
        $points = [(int) $input->min];
        foreach ($starts as $start) {
            array_push($points, $start - 1, $start);
        }
        $points[] = (int) $input->max;
        return array_values(array_unique($points));
    }

    /**
     * Equivalence classes the student found and the boundary values the tests use.
     *
     * @param \stdClass $config
     * @param array $response
     * @return array
     */
    private static function bva(\stdClass $config, array $response): array {
        $program = isset($config->program) ? tl::parse($config->program)['program'] : null;
        $max = (int) ($config->task->maxTests ?? self::MAX_ROWS);
        $tests = self::check_tests($config, $program, $response['tests'] ?? null, $max);
        $starts = ($response['starts'] ?? null) instanceof \stdClass ? (array) $response['starts'] : [];
        $partitions = (array) $config->task->partitions;
        $got = 0;
        $all = 0;
        $inputs = [];
        foreach ($config->inputs as $i => $input) {
            if (!isset($partitions[$input->name])) {
                continue;
            }
            $expected = array_map('intval', $partitions[$input->name]);
            $given = array_map(fn($v) => self::int($v), self::rows($starts[$input->name] ?? null));
            $given = array_unique(array_filter($given, fn($v) => $v !== null));
            $found = count(array_intersect($expected, $given));
            $points = self::boundaries($input, $expected);
            $used = 0;
            foreach ($points as $point) {
                foreach ($tests as $test) {
                    if ($test['status'] === 'ok' && $test['args'][$i] === $point) {
                        $used++;
                        break;
                    }
                }
            }
            $got += $found + $used;
            // A class start that is not one counts against the mark.
            $all += max(count($expected), count($given)) + count($points);
            $inputs[] = ['name' => $input->name, 'found' => $found, 'classes' => count($expected),
                'extra' => count($given) - $found, 'used' => $used, 'points' => count($points)];
        }
        return ['fraction' => $all ? $got / $all : 0, 'tests' => $tests, 'inputs' => $inputs];
    }

    /**
     * Every combination of the conditions that can happen, the first one all true.
     *
     * @param int $count
     * @param array|null $impossible expression
     * @return bool[][]
     */
    public static function combinations(int $count, ?array $impossible): array {
        $rows = [];
        for ($n = 0; $n < (1 << $count); $n++) {
            $row = [];
            for ($i = 0; $i < $count; $i++) {
                $row[] = (($n >> ($count - 1 - $i)) & 1) === 0;
            }
            if ($impossible === null || !boolexpr::evaluate($impossible, $row)) {
                $rows[] = $row;
            }
        }
        return $rows;
    }

    /**
     * A decision table (rules) or a cause-effect graph (an expression for every effect).
     *
     * @param \stdClass $task
     * @param array $response
     * @return array
     */
    private static function table(\stdClass $task, array $response): array {
        $count = count($task->conditions);
        $impossible = isset($task->impossible) ? boolexpr::parse($task->impossible, $count) : null;
        $rows = self::combinations($count, $impossible);
        $expected = array_map(fn($action) => boolexpr::parse($action->when, $count), $task->actions);
        if (($task->form ?? 'table') === 'graph') {
            $effects = self::rows($response['effects'] ?? null);
            $right = [];
            foreach ($expected as $i => $tree) {
                $own = boolexpr::parse($effects[$i] ?? null, $count);
                $same = $own !== null;
                foreach ($same ? $rows : [] as $row) {
                    $same = $same && boolexpr::evaluate($own, $row) === boolexpr::evaluate($tree, $row);
                }
                $right[] = $same;
            }
            return ['fraction' => count(array_filter($right)) / count($expected), 'effects' => $right];
        }
        $rules = [];
        foreach (array_slice(self::rows($response['rules'] ?? null), 0, (int) ($task->maxRules ?? 1 << $count)) as $rule) {
            $when = $rule->when ?? null;
            if (
                is_string($when) && strlen($when) === $count && preg_match('/^[YN-]*\z/', $when)
                && is_array($rule->then ?? null)
            ) {
                $then = array_map(fn($v) => self::int($v), $rule->then);
                $rules[] = ['when' => $when, 'then' => $then];
            }
        }
        $right = 0;
        $wrong = [];
        foreach ($rows as $row) {
            $matching = array_filter($rules, function ($rule) use ($row) {
                foreach ($row as $i => $value) {
                    if ($rule['when'][$i] !== '-' && ($rule['when'][$i] === 'Y') !== $value) {
                        return false;
                    }
                }
                return true;
            });
            $correct = count($matching) > 0;
            foreach ($matching as $rule) {
                foreach ($expected as $i => $tree) {
                    $correct = $correct && boolexpr::evaluate($tree, $row) === in_array($i, $rule['then'], true);
                }
            }
            if ($correct) {
                $right++;
            } else {
                $wrong[] = ['row' => implode('', array_map(fn($v) => $v ? 'Y' : 'N', $row)), 'missing' => !$matching];
            }
        }
        return ['fraction' => $rows ? $right / count($rows) : 0, 'right' => $right, 'total' => count($rows), 'wrong' => $wrong];
    }

    /**
     * Rows that together use every pair of values of every two parameters.
     *
     * @param \stdClass $task
     * @param array $response
     * @return array
     */
    private static function pairwise(\stdClass $task, array $response): array {
        $parameters = $task->parameters;
        $valid = [];
        foreach (self::rows($response['rows'] ?? null) as $row) {
            if (!is_array($row) || count($row) !== count($parameters)) {
                continue;
            }
            $values = [];
            foreach ($parameters as $i => $parameter) {
                $values[] = self::int($row[$i], 0, count($parameter->values) - 1);
            }
            if (!in_array(null, $values, true)) {
                $valid[] = $values;
            }
        }
        $rows = array_slice($valid, 0, (int) $task->maxCases);
        $covered = 0;
        $total = 0;
        $missing = [];
        foreach ($parameters as $a => $first) {
            for ($b = $a + 1; $b < count($parameters); $b++) {
                foreach (array_keys($first->values) as $x) {
                    foreach (array_keys($parameters[$b]->values) as $y) {
                        $total++;
                        if (array_filter($rows, fn($row) => $row[$a] === $x && $row[$b] === $y)) {
                            $covered++;
                        } else {
                            $missing[] = [$a, $x, $b, $y];
                        }
                    }
                }
            }
        }
        return ['fraction' => $total ? $covered / $total : 0, 'covered' => $covered, 'total' => $total,
            'missing' => $missing, 'extra' => count($valid) - count($rows)];
    }
}
