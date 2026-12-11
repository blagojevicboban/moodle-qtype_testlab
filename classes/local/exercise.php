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
 * The rules of a unit testing question beyond the format of its scenario.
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
    /** The kinds of check: the student writes the tests, or the implementation. */
    public const CHECKS = ['jest_suite', 'jest_impl'];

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
        if ($config->module !== 'jest') {
            return ['config' => ['error_module', $config->module]];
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
     * What is wrong with a well formed scenario of a kind of check.
     *
     * @param string $check
     * @param \stdClass $config
     * @return array|null [string identifier, parameter]
     */
    protected static function config_error(string $check, \stdClass $config): ?array {
        $editable = self::editable($config);
        $folder = $check === 'jest_suite' ? 'tests/' : 'src/';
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
     * The files the student writes.
     *
     * @param \stdClass $config
     * @return string[]
     */
    public static function editable(\stdClass $config): array {
        return array_values($config->constraints->editable ?? []);
    }

    /**
     * The scenario the browser of the student gets: no mutants, no equivalent variants and no hidden tests.
     *
     * @param \stdClass $config
     * @return \stdClass
     */
    public static function client_config(\stdClass $config): \stdClass {
        $client = clone $config;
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
