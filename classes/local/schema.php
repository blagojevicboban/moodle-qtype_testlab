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
 * The testlab-v1 scenario format.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local;

/**
 * Twin of filter_testlab/schema: the same checks and error codes, tested with the same vectors.
 *
 * Objects are decoded as stdClass and lists as arrays, so that the two are told apart as in JavaScript.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class schema {
    /** Name of the format. */
    public const SCHEMA = 'testlab-v1';

    /** Modules a scenario can use. */
    public const MODULES = ['design', 'coverage', 'jest', 'web', 'api', 'load', 'document'];

    /** Largest serialized scenario in bytes. */
    public const MAX_BYTES = 262144;

    /** Deepest allowed nesting of objects and arrays. */
    public const MAX_DEPTH = 32;

    /**
     * Decode and validate a serialized scenario.
     *
     * @param string $raw JSON
     * @return array with the keys config (stdClass or null) and errors (string[])
     */
    public static function parse(string $raw): array {
        if (strlen($raw) > self::MAX_BYTES) {
            return ['config' => null, 'errors' => ['too_large']];
        }
        $config = json_decode($raw);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $code = json_last_error() === JSON_ERROR_DEPTH ? 'too_deep' : 'json';
            return ['config' => null, 'errors' => [$code]];
        }
        $errors = self::validate($config);
        return ['config' => $errors ? null : $config, 'errors' => $errors];
    }

    /**
     * Validate a decoded scenario.
     *
     * @param mixed $config
     * @return string[] error codes, empty when valid
     */
    public static function validate($config): array {
        if (!($config instanceof \stdClass)) {
            return ['not_object'];
        }
        if (self::too_deep($config, self::MAX_DEPTH)) {
            return ['too_deep'];
        }
        $data = (array) $config;
        $errors = [];
        if (($data['schema'] ?? null) !== self::SCHEMA) {
            $errors[] = 'schema';
        }
        if (!in_array($data['module'] ?? null, self::MODULES, true)) {
            $errors[] = 'module';
        }
        if (!self::only_keys($data, ['schema', 'module', 'preset', 'meta', 'program', 'inputs', 'files', 'task', 'constraints'])) {
            $errors[] = 'unknown_key';
        }
        self::optional($data, 'preset', fn($v) => is_string($v) && preg_match('/^[a-z0-9-]{1,64}\z/', $v), 'preset', $errors);
        if (array_key_exists('meta', $data)) {
            $meta = $data['meta'];
            if (!($meta instanceof \stdClass) || !self::only_keys((array) $meta, ['title', 'seed'])) {
                $errors[] = 'meta';
            }
            if ($meta instanceof \stdClass) {
                self::optional((array) $meta, 'title', fn($v) => self::is_text($v, 0, 200), 'title', $errors);
                self::optional((array) $meta, 'seed', fn($v) => self::is_in_range($v, 0, 4294967295), 'seed', $errors);
            }
        }
        self::validate_content($data, $errors);
        return $errors;
    }

    /**
     * The fields whose content depends on the module, each reported at most once.
     *
     * @param array $data
     * @param string[] $errors
     */
    private static function validate_content(array $data, array &$errors): void {
        $design = ($data['module'] ?? null) === 'design';
        // The modules api, web and load are unit testing of a service, of an application and of a server: the model is the
        // file src/service.js, src/app.js or src/system.js.
        $model = ['api' => 'src/service.js', 'web' => 'src/app.js', 'load' => 'src/system.js'][$data['module'] ?? null] ?? null;
        $jest = ($data['module'] ?? null) === 'jest' || $model !== null;
        $coverage = ($data['module'] ?? null) === 'coverage';
        $isobject = fn($v) => $v instanceof \stdClass;
        $inputs = $data['inputs'] ?? null;
        // Without a task the design is about mutants.
        $kind = ($data['task'] ?? null) instanceof \stdClass ? ($data['task']->kind ?? null) : 'mutation_kill';
        $hasinputs = $coverage || $design && $kind !== 'table' && $kind !== 'pairwise';
        $tasktest = match (true) {
            $design => fn($v) => self::is_design_task($v, $inputs),
            $coverage => fn($v) => self::is_coverage_task($v, $data['program'] ?? null),
            $jest => fn($v) => self::is_jest_task($v, $data['files'] ?? null),
            ($data['module'] ?? null) === 'document' => fn($v) => self::is_document_task($v),
            default => $isobject,
        };
        $fields = [
            'program' => [$coverage || $hasinputs && $kind !== 'bva', fn($v) => $design || $coverage
                ? self::is_program($v, $inputs) : self::is_text($v, 1, 20000)],
            'inputs' => [$hasinputs, fn($v) => self::is_inputs($v)],
            'files' => [$jest, fn($v) => self::is_files($v)
                && ($model === null || array_key_exists($model, (array) $v))],
            'task' => [$coverage || ($data['module'] ?? null) === 'document', $tasktest],
            'constraints' => [false, $jest ? fn($v) => self::is_jest_constraints($v, $data['files'] ?? null) : $isobject],
        ];
        foreach ($fields as $key => [$required, $test]) {
            if (array_key_exists($key, $data) ? !$test($data[$key]) : $required) {
                $errors[] = $key;
            }
        }
    }

    /**
     * The inputs of a program: 1 to 8 integer ranges with different names.
     *
     * @param mixed $inputs
     * @return bool
     */
    private static function is_inputs($inputs): bool {
        if (!is_array($inputs) || count($inputs) < 1 || count($inputs) > 8) {
            return false;
        }
        $names = [];
        foreach ($inputs as $input) {
            if (!($input instanceof \stdClass)) {
                return false;
            }
            $input = (array) $input;
            $name = $input['name'] ?? null;
            $min = $input['min'] ?? null;
            $max = $input['max'] ?? null;
            if (
                !self::only_keys($input, ['name', 'type', 'min', 'max'])
                || !is_string($name) || !preg_match('/^[a-z][a-z0-9_]{0,31}\z/', $name)
                || ($input['type'] ?? null) !== 'int'
                || !self::is_in_range($min, engine\fixed::MIN, engine\fixed::MAX)
                || !self::is_in_range($max, $min, engine\fixed::MAX)
            ) {
                return false;
            }
            $names[$name] = true;
        }
        return count($names) === count($inputs);
    }

    /**
     * The files of a unit testing exercise: at most 16, at least one under src/ and one test file (tests/*.test.js or
     * *.spec.js).
     *
     * @param mixed $files
     * @return bool
     */
    private static function is_files($files): bool {
        if (!($files instanceof \stdClass)) {
            return false;
        }
        $files = (array) $files;
        if (count($files) > 16) {
            return false;
        }
        $folders = [];
        $tests = false;
        foreach ($files as $path => $content) {
            if (!preg_match('~^(src|tests)/[a-z0-9_][a-z0-9_.-]{0,59}\.js\z~', (string) $path, $match)) {
                return false;
            }
            if (!self::is_text($content, 0, 50000)) {
                return false;
            }
            $folders[$match[1]] = true;
            $tests = $tests || preg_match('~^tests/.*\.(test|spec)\.js\z~', (string) $path);
        }
        return count($folders) === 2 && $tests;
    }

    /**
     * One mutant or equivalent variant: a file under src/ with either its whole new content or one replacement.
     *
     * @param mixed $change
     * @param array $files
     * @return bool
     */
    private static function is_change($change, array $files): bool {
        if (!($change instanceof \stdClass)) {
            return false;
        }
        $change = (array) $change;
        $file = $change['file'] ?? null;
        if (!is_string($file) || !str_starts_with($file, 'src/') || !array_key_exists($file, $files)) {
            return false;
        }
        if (array_key_exists('content', $change)) {
            return self::only_keys($change, ['file', 'content']) && self::is_text($change['content'], 0, 50000);
        }
        return self::only_keys($change, ['file', 'find', 'replace'])
            && self::is_text($change['find'] ?? null, 1, 5000) && self::is_text($change['replace'] ?? null, 0, 5000);
    }

    /**
     * A list of at most so many items that all pass.
     *
     * @param mixed $list
     * @param int $max
     * @param callable $test
     * @return bool
     */
    private static function is_list($list, int $max, callable $test): bool {
        if (!is_array($list) || count($list) > $max) {
            return false;
        }
        foreach ($list as $item) {
            if (!$test($item)) {
                return false;
            }
        }
        return true;
    }

    /**
     * The task of the unit testing module: all of it optional.
     *
     * @param mixed $task
     * @param mixed $files the files of the same scenario
     * @return bool
     */
    private static function is_jest_task($task, $files): bool {
        if (!($task instanceof \stdClass)) {
            return false;
        }
        $task = (array) $task;
        $keys = ['mutants', 'equivalent', 'killAtLeast', 'minBranchCoverage', 'forbid', 'hidden'];
        if (!self::only_keys($task, $keys)) {
            return false;
        }
        $known = $files instanceof \stdClass ? (array) $files : [];
        $change = fn($item) => self::is_change($item, $known);
        $word = fn($item) => $item === 'only' || $item === 'skip';
        $hidden = fn($path) => is_string($path) && str_starts_with($path, 'tests/') && array_key_exists($path, $known);
        $mutants = $task['mutants'] ?? null;
        return (!array_key_exists('mutants', $task) || self::is_list($mutants, 20, $change))
            && (!array_key_exists('equivalent', $task) || self::is_list($task['equivalent'], 10, $change))
            && (!array_key_exists('killAtLeast', $task)
                || (is_array($mutants) && self::is_in_range($task['killAtLeast'], 1, count($mutants))))
            && (!array_key_exists('minBranchCoverage', $task)
                || self::is_in_range($task['minBranchCoverage'], 1, 100))
            && (!array_key_exists('forbid', $task) || self::is_list($task['forbid'], 2, $word))
            && (!array_key_exists('hidden', $task) || self::is_list($task['hidden'], 16, $hidden));
    }

    /**
     * A list of so many items that all pass.
     *
     * @param mixed $list
     * @param int $min
     * @param int $max
     * @param callable $test
     * @return bool
     */
    private static function is_list_of($list, int $min, int $max, callable $test): bool {
        return self::is_list($list, $max, $test) && count($list) >= $min;
    }

    /**
     * A list of 1 to max words.
     *
     * @param mixed $list
     * @param int $max
     * @return bool
     */
    private static function is_words($list, int $max): bool {
        return self::is_list_of($list, 1, $max, fn($word) => self::is_text($word, 1, 50));
    }

    /**
     * The parts of a field of a document that depend on its type.
     *
     * @param array $field
     * @return bool
     */
    private static function is_field_content(array $field): bool {
        $common = (!array_key_exists('any', $field)
                || self::is_list_of($field['any'], 1, 6, fn($group) => self::is_words($group, 8)))
            && (!array_key_exists('forbid', $field) || self::is_words($field['forbid'], 8));
        if ($field['type'] === 'text') {
            return $common && (!array_key_exists('min', $field) || self::is_in_range($field['min'], 1, 2000));
        }
        if ($field['type'] === 'select') {
            return self::is_list_of($field['options'] ?? null, 2, 8, fn($option) => self::is_text($option, 1, 200))
                && self::is_in_range($field['answer'] ?? null, 0, count($field['options']) - 1);
        }
        if ($field['type'] === 'number') {
            return self::is_in_range($field['answer'] ?? null, -1000000000, 1000000000)
                && (!array_key_exists('tolerance', $field) || self::is_in_range($field['tolerance'], 0, 1000000));
        }
        $min = array_key_exists('min', $field) ? $field['min'] : 2;
        return $common && self::is_in_range($min, 1, 20)
            && (!array_key_exists('max', $field) || self::is_in_range($field['max'], $min, 30))
            && (!array_key_exists('vague', $field) || self::is_words($field['vague'], 20));
    }

    /**
     * One field of a document task.
     *
     * @param mixed $field
     * @return bool
     */
    private static function is_doc_field($field): bool {
        if (!($field instanceof \stdClass)) {
            return false;
        }
        $field = (array) $field;
        $type = $field['type'] ?? null;
        if (!is_string($type) || !in_array($type, engine\docs::FIELD_TYPES, true)) {
            return false;
        }
        $keys = ['id', 'label', 'type', 'hint', ...engine\docs::FIELD_KEYS[$type]];
        $id = $field['id'] ?? null;
        return self::only_keys($field, $keys) && is_string($id) && preg_match('/^[a-z][a-z0-9_]{0,31}\z/', $id)
            && self::is_text($field['label'] ?? null, 1, 200)
            && (!array_key_exists('hint', $field) || self::is_text($field['hint'], 0, 300))
            && self::is_field_content($field);
    }

    /**
     * The task of the document module: a kind and fields with different ids.
     *
     * @param mixed $task
     * @return bool
     */
    private static function is_document_task($task): bool {
        if (!($task instanceof \stdClass)) {
            return false;
        }
        $task = (array) $task;
        $kind = $task['kind'] ?? null;
        if (
            !self::only_keys($task, ['kind', 'spec', 'fields']) || !is_string($kind)
            || !in_array($kind, engine\docs::KINDS, true)
            || (array_key_exists('spec', $task) && !self::is_text($task['spec'], 0, 2000))
            || !self::is_list_of($task['fields'] ?? null, 1, 16, fn($field) => self::is_doc_field($field))
        ) {
            return false;
        }
        $types = array_map(fn($field) => $field->type, $task['fields']);
        if (count(array_unique(array_map(fn($field) => $field->id, $task['fields']))) !== count($types)) {
            return false;
        }
        return match ($kind) {
            'test_plan' => in_array('steps', $types, true),
            'bug_report' => in_array('text', $types, true),
            'pyramid' => in_array('number', $types, true),
            'cards' => count($types) >= 2 && count(array_unique($types)) === 1 && $types[0] === 'select',
        };
    }

    /**
     * A program under test: TL whose first function takes the inputs in their order.
     *
     * @param mixed $program
     * @param mixed $inputs the inputs of the same scenario
     * @return bool
     */
    private static function is_program($program, $inputs): bool {
        if (!self::is_text($program, 1, 20000)) {
            return false;
        }
        $functions = engine\tl::parse($program)['program'];
        if ($functions === null) {
            return false;
        }
        return !self::is_inputs($inputs) || array_column($inputs, 'name') === $functions[0]['params'];
    }

    /**
     * The classes of a boundary value task: for some inputs, the first numbers of the classes after the first one.
     *
     * @param mixed $partitions
     * @param mixed $inputs the inputs of the same scenario
     * @return bool
     */
    private static function is_partitions($partitions, $inputs): bool {
        if (!($partitions instanceof \stdClass) || !(array) $partitions) {
            return false;
        }
        $known = self::is_inputs($inputs) ? array_column($inputs, null, 'name') : [];
        foreach ((array) $partitions as $name => $starts) {
            $input = $known[$name] ?? null;
            if (
                $input === null
                || !self::is_list_of($starts, 1, 10, fn($start) => self::is_in_range($start, $input->min + 1, $input->max))
            ) {
                return false;
            }
            for ($i = 1; $i < count($starts); $i++) {
                if ($starts[$i] <= $starts[$i - 1]) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * One action of a decision table.
     *
     * @param mixed $action
     * @param int $count number of conditions
     * @return bool
     */
    private static function is_action($action, int $count): bool {
        return $action instanceof \stdClass && self::only_keys((array) $action, ['name', 'when'])
            && self::is_text($action->name ?? null, 1, 100)
            && engine\boolexpr::parse($action->when ?? null, $count) !== null;
    }

    /**
     * One parameter of pairwise testing.
     *
     * @param mixed $parameter
     * @return bool
     */
    private static function is_parameter($parameter): bool {
        return $parameter instanceof \stdClass && self::only_keys((array) $parameter, ['name', 'values'])
            && self::is_text($parameter->name ?? null, 1, 50)
            && self::is_list_of($parameter->values ?? null, 2, 6, fn($value) => self::is_text($value, 1, 50));
    }

    /**
     * The task of the design module.
     *
     * @param mixed $task
     * @param mixed $inputs the inputs of the same scenario
     * @return bool
     */
    private static function is_design_task($task, $inputs): bool {
        if (!($task instanceof \stdClass)) {
            return false;
        }
        $task = (array) $task;
        $kinds = [
            'mutation_kill' => ['mutants', 'maxTests', 'killAtLeast', 'hidden'],
            'bva' => ['partitions', 'maxTests', 'hidden'],
            'table' => ['conditions', 'actions', 'impossible', 'form', 'maxRules'],
            'pairwise' => ['parameters', 'maxCases'],
        ];
        $kind = $task['kind'] ?? null;
        if (
            !is_string($kind) || !isset($kinds[$kind])
            || !self::only_keys($task, array_merge(['kind', 'spec'], $kinds[$kind]))
            || (array_key_exists('spec', $task) && !self::is_text($task['spec'], 0, 2000))
            || (array_key_exists('hidden', $task) && !is_bool($task['hidden']))
        ) {
            return false;
        }
        switch ($kind) {
            case 'mutation_kill':
                return self::is_in_range($task['mutants'] ?? null, 1, 64)
                    && self::is_in_range($task['maxTests'] ?? null, 1, 200)
                    && self::is_in_range($task['killAtLeast'] ?? null, 1, $task['mutants']);
            case 'bva':
                return self::is_in_range($task['maxTests'] ?? null, 1, 200)
                    && self::is_partitions($task['partitions'] ?? null, $inputs);
            case 'table':
                $conditions = $task['conditions'] ?? null;
                if (!self::is_list_of($conditions, 1, 6, fn($name) => self::is_text($name, 1, 100))) {
                    return false;
                }
                $count = count($conditions);
                return self::is_list_of($task['actions'] ?? null, 1, 6, fn($action) => self::is_action($action, $count))
                    && (!array_key_exists('impossible', $task)
                        || engine\boolexpr::parse($task['impossible'], $count) !== null)
                    && (!array_key_exists('form', $task) || $task['form'] === 'table' || $task['form'] === 'graph')
                    && (!array_key_exists('maxRules', $task) || self::is_in_range($task['maxRules'], 1, 64));
            default:
                return self::is_list_of($task['parameters'] ?? null, 2, 8, fn($p) => self::is_parameter($p))
                    && self::is_in_range($task['maxCases'] ?? null, 1, 200);
        }
    }

    /**
     * The task of the coverage module: the program must have something of the criterion to cover.
     *
     * @param mixed $task
     * @param mixed $program the program of the same scenario
     * @return bool
     */
    private static function is_coverage_task($task, $program): bool {
        if (!($task instanceof \stdClass)) {
            return false;
        }
        $task = (array) $task;
        if (
            !self::only_keys($task, ['criterion', 'target', 'maxTests', 'spec'])
            || !in_array($task['criterion'] ?? null, engine\coverage::CRITERIA, true)
            || !self::is_in_range($task['maxTests'] ?? null, 1, 200)
            || (array_key_exists('target', $task) && !self::is_in_range($task['target'], 1, 100))
            || (array_key_exists('spec', $task) && !self::is_text($task['spec'], 0, 2000))
        ) {
            return false;
        }
        $functions = self::is_text($program, 1, 20000) ? engine\tl::parse($program)['program'] : null;
        return $functions === null || !empty(engine\coverage::analyse($functions)['items'][$task['criterion']]);
    }

    /**
     * The constraints of the unit testing module.
     *
     * @param mixed $constraints
     * @param mixed $files the files of the same scenario
     * @return bool
     */
    private static function is_jest_constraints($constraints, $files): bool {
        if (!($constraints instanceof \stdClass)) {
            return false;
        }
        $constraints = (array) $constraints;
        if (!self::only_keys($constraints, ['editable', 'timeoutMs'])) {
            return false;
        }
        if (array_key_exists('editable', $constraints)) {
            if (!is_array($constraints['editable'])) {
                return false;
            }
            foreach ($constraints['editable'] as $path) {
                if (!is_string($path) || !($files instanceof \stdClass) || !array_key_exists($path, (array) $files)) {
                    return false;
                }
            }
        }
        return !array_key_exists('timeoutMs', $constraints) || self::is_in_range($constraints['timeoutMs'], 100, 10000);
    }

    /**
     * Whether a value nests deeper than the limit.
     *
     * @param mixed $value
     * @param int $left levels still allowed
     * @return bool
     */
    private static function too_deep($value, int $left): bool {
        if (!is_array($value) && !($value instanceof \stdClass)) {
            return false;
        }
        if ($left === 0) {
            return true;
        }
        foreach ((array) $value as $child) {
            if (self::too_deep($child, $left - 1)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check one optional field.
     *
     * @param array $data
     * @param string $key
     * @param callable $test
     * @param string $code
     * @param string[] $errors
     */
    private static function optional(array $data, string $key, callable $test, string $code, array &$errors): void {
        if (array_key_exists($key, $data) && !$test($data[$key])) {
            $errors[] = $code;
        }
    }

    /**
     * Whether an object has no other keys than the allowed ones.
     *
     * @param array $data
     * @param string[] $keys
     * @return bool
     */
    private static function only_keys(array $data, array $keys): bool {
        foreach (array_keys($data) as $key) {
            if (!in_array((string) $key, $keys, true)) {
                return false;
            }
        }
        return true;
    }

    /**
     * A whole number in a range; as in JavaScript, 7.0 is the whole number 7.
     *
     * @param mixed $value
     * @param int|float $min
     * @param int|float $max
     * @return bool
     */
    private static function is_in_range($value, $min, $max): bool {
        if (!is_int($value) && !(is_float($value) && floor($value) === $value)) {
            return false;
        }
        return $value >= $min && $value <= $max;
    }

    /**
     * A text of a length in code points.
     *
     * @param mixed $value
     * @param int $min
     * @param int $max
     * @return bool
     */
    private static function is_text($value, int $min, int $max): bool {
        return is_string($value) && self::is_in_range(\core_text::strlen($value), $min, $max);
    }
}
