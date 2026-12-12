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
 * The rules of a question beyond the format of its scenario.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local;

/**
 * Checks a question, hides from the student what decides the mark, and reads responses.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class exercise {
    /** The kinds of check. */
    public const CHECKS = ['jest_suite', 'jest_impl', 'design_bva', 'design_table', 'design_pairwise', 'mutation_kill',
        'coverage', 'api_test', 'web_test', 'load_find', 'bug_report', 'test_plan', 'pyramid', 'cards'];

    /** The checks of documents: graded here, and the kind of document task each one needs. */
    public const DOC_CHECKS = ['bug_report', 'test_plan', 'pyramid', 'cards'];

    /** The checks graded here, without a runner, and the kind of task each one needs. */
    public const DESIGN_CHECKS = [
        'design_bva' => 'bva', 'design_table' => 'table', 'design_pairwise' => 'pairwise', 'mutation_kill' => 'mutation_kill',
        'coverage' => 'coverage',
    ];

    /** The module of the checks that grade the tests of a suite (the other checks of the module jest are not listed). */
    public const JEST_MODULES = ['api_test' => 'api', 'web_test' => 'web', 'load_find' => 'load'];

    /** Largest file of a response in characters. */
    public const MAX_FILE = 50000;

    /** Largest response (all its files) in bytes. */
    public const MAX_RESPONSE = 131072;

    /**
     * What is wrong with a question.
     *
     * @param string $check
     * @param string $raw the scenario in JSON
     * @param string $solution the files of the model solution in JSON, or ''
     * @return array field => [string identifier of qtype_testlab, parameter]
     */
    public static function errors(string $check, string $raw, string $solution): array {
        if (!in_array($check, self::CHECKS, true)) {
            return ['checktype' => ['error_checktype', '']];
        }
        $parsed = schema::parse($raw);
        $config = $parsed['config'];
        if ($config === null) {
            return ['config' => ['error_config', implode(', ', $parsed['errors'])]];
        }
        $design = $check === 'coverage' ? 'coverage' : 'design';
        $module = isset(self::DESIGN_CHECKS[$check]) ? $design : self::JEST_MODULES[$check] ?? 'jest';
        $module = in_array($check, self::DOC_CHECKS, true) ? 'document' : $module;
        if ($config->module !== $module) {
            return ['config' => ['error_module', $module]];
        }
        if ($module === 'document') {
            return self::document_errors($check, $config, $solution);
        }
        if (isset(self::DESIGN_CHECKS[$check])) {
            return self::design_errors($check, $config, $solution);
        }
        $error = self::config_error($check, $config);
        if ($error !== null) {
            return ['config' => $error];
        }
        if (trim($solution) !== '' && self::response_files($config, $solution) === null) {
            return ['solution' => ['error_solution', implode(', ', self::editable($config))]];
        }
        return [];
    }

    /**
     * Whether a check is graded here, by the engines of this plugin, and not by the runner.
     *
     * @param string $check
     * @return bool
     */
    public static function graded_here(string $check): bool {
        return isset(self::DESIGN_CHECKS[$check]) || in_array($check, self::DOC_CHECKS, true);
    }

    /**
     * What is wrong with a document question.
     *
     * @param string $check
     * @param \stdClass $config a well formed scenario of the module document
     * @param string $solution
     * @return array field => [string identifier of qtype_testlab, parameter]
     */
    protected static function document_errors(string $check, \stdClass $config, string $solution): array {
        if ($config->task->kind !== $check) {
            return ['config' => ['error_kind', $check]];
        }
        if (trim($solution) === '') {
            return [];
        }
        $answer = self::response_document($solution);
        if ($answer === null) {
            return ['solution' => ['error_solutiondocument', '']];
        }
        $fraction = engine\docs::grade($config, $answer)['fraction'];
        if ($fraction < 1) {
            return ['solution' => ['error_solutionfails', floor($fraction * 100 + 1e-9) . '%']];
        }
        return [];
    }

    /**
     * What is wrong with a design question.
     *
     * @param string $check
     * @param \stdClass $config a well formed scenario of the module design or coverage
     * @param string $solution
     * @return array field => [string identifier of qtype_testlab, parameter]
     */
    protected static function design_errors(string $check, \stdClass $config, string $solution): array {
        $kind = self::DESIGN_CHECKS[$check];
        if ($check !== 'coverage' && ($config->task->kind ?? null) !== $kind) {
            return ['config' => ['error_kind', $kind]];
        }
        // With nothing to find, no response could get a mark.
        $result = engine\design::grade($config, new \stdClass());
        $nothing = $kind === 'table' && isset($result['total']) && !$result['total'];
        if (($kind === 'mutation_kill' && !$result['mutants']) || $nothing) {
            return ['config' => ['error_empty', '']];
        }
        if (trim($solution) === '') {
            return [];
        }
        $answer = self::response_design($solution);
        if ($answer === null) {
            return ['solution' => ['error_solutiondesign', '']];
        }
        $fraction = engine\design::grade($config, $answer)['fraction'];
        if ($fraction < 1) {
            return ['solution' => ['error_solutionfails', floor($fraction * 100 + 1e-9) . '%']];
        }
        return [];
    }

    /**
     * The response of a design question.
     *
     * @param string $raw JSON object
     * @return \stdClass|null null when it is not one, is too large or says nothing
     */
    public static function response_design(string $raw): ?\stdClass {
        if ($raw === '' || strlen($raw) > self::MAX_RESPONSE) {
            return null;
        }
        $data = json_decode($raw);
        if (!($data instanceof \stdClass)) {
            return null;
        }
        foreach (['tests', 'rows', 'rules'] as $key) {
            if (!empty($data->$key) && is_array($data->$key)) {
                return $data;
            }
        }
        // Class starts and effects are fields that are there also while empty.
        foreach (['starts', 'effects'] as $key) {
            foreach ((array) ($data->$key ?? []) as $value) {
                if (!empty($value)) {
                    return $data;
                }
            }
        }
        return null;
    }

    /**
     * The response of a document question.
     *
     * @param string $raw JSON object, field id => text
     * @return \stdClass|null null when it is not one, is too large or every field is empty
     */
    public static function response_document(string $raw): ?\stdClass {
        if ($raw === '' || strlen($raw) > self::MAX_RESPONSE) {
            return null;
        }
        $data = json_decode($raw);
        if (!($data instanceof \stdClass)) {
            return null;
        }
        $some = false;
        foreach ((array) $data as $value) {
            if (!is_string($value) || \core_text::strlen($value) > self::MAX_FILE) {
                return null;
            }
            $some = $some || trim($value) !== '';
        }
        return $some ? $data : null;
    }

    /**
     * What is wrong with a well formed scenario of a kind of check.
     *
     * @param string $check
     * @param \stdClass $config
     * @return array|null [string identifier, parameter]
     */
    protected static function config_error(string $check, \stdClass $config): ?array {
        $editable = self::editable($config);
        // The student writes the tests of a suite, of a service and of an application, and the code of an implementation.
        $folder = $check === 'jest_impl' ? 'src/' : 'tests/';
        $others = array_filter($editable, fn($path) => !str_starts_with($path, $folder));
        if (!$editable || $others) {
            return ['error_editable', $folder];
        }
        $task = $config->task ?? new \stdClass();
        if ($check === 'jest_impl') {
            return null;
        }
        // Without a mutant every test would get the full mark, also expect(1).toBe(1).
        if (empty($task->mutants)) {
            return ['error_nomutants', ''];
        }
        if (!empty($task->hidden)) {
            return ['error_hidden', ''];
        }
        $files = (array) $config->files;
        foreach (['equivalent', 'mutants'] as $list) {
            foreach ($task->$list ?? [] as $i => $change) {
                if (isset($change->find) && substr_count($files[$change->file], $change->find) !== 1) {
                    return ['error_change', $list . ' ' . ($i + 1) . ' (' . $change->file . ')'];
                }
            }
        }
        return null;
    }

    /**
     * A small question of every check of test design, with its model solution.
     *
     * @return array check => [scenario in JSON, solution in JSON]
     */
    public static function examples(): array {
        $design = fn(array $more) => json_encode(
            ['schema' => 'testlab-v1', 'module' => 'design'] + $more,
            JSON_UNESCAPED_SLASHES
        );
        $program = 'fn price(age) { if (age < 7) { return 0; } return 300; }';
        $age = [['name' => 'age', 'type' => 'int', 'min' => 0, 'max' => 120]];
        $spec = 'Children under 7 travel free, others pay 300.';
        $coverage = ['program' => $program, 'inputs' => $age, 'task' => ['criterion' => 'branches', 'maxTests' => 2]];
        $document = fn(array $task) => json_encode(
            ['schema' => 'testlab-v1', 'module' => 'document', 'task' => $task],
            JSON_UNESCAPED_SLASHES
        );
        $steps = ['id' => 'steps', 'label' => 'Steps', 'type' => 'steps', 'min' => 2, 'any' => [['password']]];
        return [
            'bug_report' => [
                $document(['kind' => 'bug_report', 'fields' => [
                    ['id' => 'title', 'label' => 'Title', 'type' => 'text', 'min' => 10, 'any' => [['shipping']]],
                    ['id' => 'severity', 'label' => 'Severity', 'type' => 'select', 'options' => ['Blocker', 'Major', 'Minor'],
                        'answer' => 1],
                ]]),
                json_encode(['title' => 'Shipping is charged at exactly 5000', 'severity' => '1']),
            ],
            'test_plan' => [
                $document(['kind' => 'test_plan', 'fields' => [$steps]]),
                json_encode(['steps' => "Open the login page | The form is shown\nType a wrong password | The field is filled"]),
            ],
            'pyramid' => [
                $document(['kind' => 'pyramid', 'fields' => [
                    ['id' => 'unit', 'label' => 'Seconds of 600 unit tests of 5 ms', 'type' => 'number', 'answer' => 3],
                ]]),
                json_encode(['unit' => '3']),
            ],
            'cards' => [
                $document(['kind' => 'cards', 'fields' => [
                    ['id' => 'c1', 'label' => 'A person mixes up < and <=', 'type' => 'select',
                        'options' => ['Error', 'Defect', 'Failure'], 'answer' => 0],
                    ['id' => 'c2', 'label' => 'A user sees a wrong total', 'type' => 'select',
                        'options' => ['Error', 'Defect', 'Failure'], 'answer' => 2],
                ]]),
                json_encode(['c1' => '0', 'c2' => '2']),
            ],
            'coverage' => [
                json_encode(['schema' => 'testlab-v1', 'module' => 'coverage'] + $coverage, JSON_UNESCAPED_SLASHES),
                json_encode(['tests' => [['in' => [6]], ['in' => [7]]]]),
            ],
            'design_bva' => [
                $design(['program' => $program, 'inputs' => $age,
                    'task' => ['kind' => 'bva', 'partitions' => ['age' => [7]], 'maxTests' => 6, 'hidden' => true,
                        'spec' => $spec]]),
                json_encode(['starts' => ['age' => [7]], 'tests' => [['in' => [0], 'expect' => 0],
                    ['in' => [6], 'expect' => 0], ['in' => [7], 'expect' => 300], ['in' => [120], 'expect' => 300]]]),
            ],
            'design_table' => [
                $design(['task' => ['kind' => 'table', 'conditions' => ['Member', 'Coupon'],
                    'actions' => [['name' => 'Discount', 'when' => 'c1 or c2']], 'form' => 'table', 'maxRules' => 3]]),
                json_encode(['rules' => [['when' => 'Y-', 'then' => [0]], ['when' => 'NY', 'then' => [0]],
                    ['when' => 'NN', 'then' => []]]]),
            ],
            'design_pairwise' => [
                $design(['task' => ['kind' => 'pairwise', 'parameters' => [
                    ['name' => 'Device', 'values' => ['phone', 'computer']],
                    ['name' => 'Language', 'values' => ['sr', 'en']],
                ], 'maxCases' => 4]]),
                json_encode(['rows' => [[0, 0], [0, 1], [1, 0], [1, 1]]]),
            ],
            'mutation_kill' => [
                $design(['meta' => ['seed' => 1], 'program' => $program, 'inputs' => $age,
                    'task' => ['kind' => 'mutation_kill', 'mutants' => 4, 'maxTests' => 6, 'killAtLeast' => 4]]),
                json_encode(['tests' => [['in' => [0], 'expect' => 0], ['in' => [6], 'expect' => 0],
                    ['in' => [7], 'expect' => 300], ['in' => [8], 'expect' => 300]]]),
            ],
        ];
    }

    /**
     * The files the student writes.
     *
     * @param \stdClass $config
     * @return string[]
     */
    public static function editable(\stdClass $config): array {
        return array_values($config->constraints->editable ?? []);
    }

    /**
     * The scenario the browser of the student gets: nothing that holds the answer.
     *
     * @param \stdClass $config
     * @return \stdClass
     */
    public static function client_config(\stdClass $config): \stdClass {
        $client = clone $config;
        // The program of a coverage exercise and what it asks for are there to be read.
        if ($config->module === 'coverage') {
            return $client;
        }
        if ($config->module === 'document') {
            $task = clone $config->task;
            // What decides the mark stays on the server.
            $task->fields = array_map(function ($field) {
                $field = clone $field;
                unset($field->answer, $field->tolerance, $field->any, $field->forbid, $field->vague);
                return $field;
            }, $config->task->fields);
            $client->task = $task;
            return $client;
        }
        if ($config->module === 'design') {
            $task = clone ($config->task ?? new \stdClass());
            if (!empty($task->hidden)) {
                unset($client->program);
            }
            if (isset($task->partitions)) {
                $task->partitions = (object) array_map(fn($starts) => [], (array) $task->partitions);
            }
            if (isset($task->actions)) {
                $task->actions = array_map(fn($action) => (object) ['name' => $action->name], $task->actions);
                unset($task->impossible);
            }
            $client->task = $task;
            return $client;
        }
        $files = (array) $config->files;
        foreach ($config->task->hidden ?? [] as $path) {
            unset($files[$path]);
        }
        $client->files = (object) $files;
        unset($client->task);
        return $client;
    }

    /**
     * The files of a response.
     *
     * @param \stdClass $config
     * @param string $raw JSON object, editable path => content
     * @return array|null null when it is not such an object or too large
     */
    public static function response_files(\stdClass $config, string $raw): ?array {
        if ($raw === '' || strlen($raw) > 2 * self::MAX_RESPONSE) {
            return null;
        }
        $data = json_decode($raw);
        if (!($data instanceof \stdClass)) {
            return null;
        }
        $editable = self::editable($config);
        $files = [];
        $size = 0;
        foreach ((array) $data as $path => $content) {
            if (!in_array($path, $editable, true) || !is_string($content) || \core_text::strlen($content) > self::MAX_FILE) {
                return null;
            }
            $size += strlen($content);
            $files[$path] = $content;
        }
        return $files && $size <= self::MAX_RESPONSE ? $files : null;
    }
}
