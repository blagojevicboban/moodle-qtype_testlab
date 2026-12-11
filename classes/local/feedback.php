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
 * The feedback of a graded response.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local;

/**
 * The template context of filter_testlab/results, as filter_testlab/jest/results builds it in the browser.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class feedback {
    /** Most missing rows or pairs that are named. */
    protected const MAX_NAMED = 10;

    /** Why a response gets no mark, as the endings of the reason_ strings of filter_testlab. */
    protected const REASONS = ['timeout', 'error', 'only', 'skip', 'notests', 'failing', 'noassert', 'equivalent', 'setup'];

    /**
     * Build the context.
     *
     * @param array $result of runner::grade()
     * @param string[] $hidden test files whose messages the student does not see
     * @return array
     */
    public static function context(array $result, array $hidden): array {
        $report = $result['report'];
        $passed = (int) ($report['passed'] ?? 0);
        $failed = (int) ($report['failed'] ?? 0);
        $timeout = !empty($report['timeout']);
        $status = ['pass' => 'result_passed', 'fail' => 'result_failed', 'skip' => 'result_skipped'];
        $tests = [];
        foreach ($report['tests'] ?? [] as $test) {
            $state = isset($status[$test['status'] ?? '']) ? $test['status'] : 'fail';
            $show = !in_array($test['file'] ?? '', $hidden, true);
            $tests[] = [
                'name' => (string) ($test['name'] ?? ''),
                'status' => self::text($status[$state]),
                'state' => $state,
                'message' => $show ? (string) ($test['message'] ?? '') : '',
                'note' => $state === 'pass' && empty($test['assertions']) ? self::text('result_noassertion') : '',
                'hasdiff' => $show && isset($test['expected']),
                'expected' => $show ? (string) ($test['expected'] ?? '') : '',
                'received' => $show ? (string) ($test['received'] ?? '') : '',
            ];
        }
        // An error of a hidden file would quote it.
        $errors = array_values(array_filter($report['errors'] ?? [], fn($e) => !in_array($e['file'] ?? '', $hidden, true)));
        $logs = $hidden ? [] : ($report['logs'] ?? []);
        return [
            'ok' => !$timeout && !$errors && !$failed && $passed > 0,
            'summary' => $timeout ? self::text('result_timeout') : self::text('result_summary', [
                'passed' => $passed,
                'failed' => $failed,
                'skipped' => (int) ($report['skipped'] ?? 0),
            ]),
            'tests' => $tests,
            'haserrors' => (bool) $errors,
            'errors' => $errors,
            'haslogs' => (bool) $logs,
            'logs' => implode("\n", $logs),
            'grade' => self::grade($result),
        ];
    }

    /**
     * The template context of filter_testlab/designresults, as filter_testlab/design/results builds it in the browser.
     *
     * @param \stdClass $config
     * @param array $grade of engine\design::grade()
     * @return array
     */
    public static function design_context(\stdClass $config, array $grade): array {
        $task = $config->task ?? new \stdClass();
        $lines = [];
        $add = function (bool $ok, string $key, array $values = []) use (&$lines) {
            $lines[] = ['ok' => $ok, 'text' => self::text($key, $values)];
        };
        $tests = $grade['tests'] ?? [];
        $wrong = count(array_filter($tests, fn($test) => $test['status'] !== 'ok'));
        if ($wrong) {
            $add(false, 'design_wrongtests', ['count' => $wrong]);
            foreach ($tests as $i => $test) {
                if ($test['status'] === 'wrong') {
                    $add(false, 'design_wrongcase', ['n' => $i + 1, 'actual' => $test['actual']]);
                }
            }
        }
        if ($grade['kind'] === 'mutation_kill') {
            $add($grade['killed'] >= $grade['needed'], 'design_killed', ['killed' => $grade['killed'],
                'mutants' => count($grade['killedlist']), 'needed' => $grade['needed']]);
            foreach ($grade['killedlist'] as $i => $killed) {
                $text = self::text($killed ? 'design_mutant_killed' : 'design_mutant_survived', ['n' => $i + 1]);
                // The change would give a hidden program away.
                if (empty($task->hidden)) {
                    $mutant = $grade['mutants'][$i];
                    $text .= ' (' . self::text('design_mutant_' . $mutant['kind'], $mutant) . ')';
                }
                $lines[] = ['ok' => $killed, 'text' => $text];
            }
        } else if ($grade['kind'] === 'bva') {
            foreach ($grade['inputs'] as $input) {
                $full = $input['found'] === $input['classes'] && !$input['extra'] && $input['used'] === $input['points'];
                $add($full, 'design_bva_input', $input);
                if ($input['extra']) {
                    $add(false, 'design_bva_extra', $input);
                }
            }
        } else if (isset($grade['effects'])) {
            foreach ($grade['effects'] as $i => $right) {
                $add($right, $right ? 'design_effect_right' : 'design_effect_wrong', ['name' => $task->actions[$i]->name]);
            }
        } else if ($grade['kind'] === 'table') {
            $add(
                $grade['right'] === $grade['total'],
                'design_table_right',
                ['right' => $grade['right'], 'total' => $grade['total']]
            );
            foreach (array_slice($grade['wrong'], 0, self::MAX_NAMED) as $one) {
                $add(false, $one['missing'] ? 'design_table_missing' : 'design_table_wrong', ['row' => $one['row']]);
            }
        } else {
            $add(
                $grade['covered'] === $grade['total'],
                'design_pairs',
                ['covered' => $grade['covered'], 'total' => $grade['total']]
            );
            foreach (array_slice($grade['missing'], 0, self::MAX_NAMED) as [$a, $x, $b, $y]) {
                $first = $task->parameters[$a];
                $second = $task->parameters[$b];
                $add(
                    false,
                    'design_missingpair',
                    ['a' => $first->name, 'x' => $first->values[$x], 'b' => $second->name, 'y' => $second->values[$y]]
                );
            }
            if (count($grade['missing']) > self::MAX_NAMED) {
                $add(false, 'design_morepairs', ['count' => count($grade['missing']) - self::MAX_NAMED]);
            }
            if ($grade['extra']) {
                $add(false, 'design_morerows', ['max' => $task->maxCases]);
            }
        }
        return [
            'full' => $grade['fraction'] == 1,
            'score' => self::text('design_score', ['score' => (int) floor($grade['fraction'] * 100 + 1e-9)]),
            'lines' => $lines,
        ];
    }

    /**
     * The part about the mark of a test suite.
     *
     * @param array $result
     * @return array|null
     */
    protected static function grade(array $result): ?array {
        $reason = $result['reason'] ?? '';
        if ($result['check'] !== 'jest_suite') {
            return null;
        }
        $mutants = [];
        if ($reason === '') {
            foreach (array_values($result['killedlist'] ?? []) as $i => $killed) {
                $key = $killed ? 'result_mutant_killed' : 'result_mutant_survived';
                $mutants[] = ['killed' => (bool) $killed, 'text' => self::text($key, ['n' => $i + 1])];
            }
        }
        $text = in_array($reason, self::REASONS, true) ? self::text('reason_' . $reason) : self::text('result_killed', [
            'killed' => (int) ($result['killed'] ?? 0),
            'mutants' => (int) ($result['mutants'] ?? 0),
            'needed' => (int) ($result['needed'] ?? 0),
        ]);
        return ['full' => $result['fraction'] == 1, 'text' => $text, 'mutants' => $mutants];
    }

    /**
     * A string of filter_testlab with its {name} placeholders filled in.
     *
     * @param string $key
     * @param array $values
     * @return string
     */
    protected static function text(string $key, array $values = []): string {
        $replace = [];
        foreach ($values as $name => $value) {
            $replace['{' . $name . '}'] = (string) $value;
        }
        return strtr(get_string($key, 'filter_testlab'), $replace);
    }
}
