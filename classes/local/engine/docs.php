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
 * Grading of documents: a test case, a test plan, a bug report, the numbers of the testing pyramid and cards that match
 * terms with their meaning.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab\local\engine;

/**
 * Twin of filter_testlab/engine/docs. A task is a list of fields; each is right or not, and says why not with a code and
 * its parameters. The mark is the share of the right fields. Tested with the vectors of the filter.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class docs {
    /** The kinds of document task. */
    public const KINDS = ['test_plan', 'bug_report', 'pyramid', 'cards'];

    /** The types of field. */
    public const FIELD_TYPES = ['text', 'select', 'number', 'steps'];

    /** The keys each type of field may have, besides id, label, type and hint. */
    public const FIELD_KEYS = [
        'text' => ['min', 'any', 'forbid'],
        'select' => ['options', 'answer'],
        'number' => ['answer', 'tolerance'],
        'steps' => ['min', 'max', 'any', 'forbid', 'vague'],
    ];

    /** Words that say nothing as the expected result of a step. */
    public const VAGUE = ['etc', 'something', 'somehow', 'works', 'ok', 'fine', 'good', 'correct', 'correctly',
        'as expected', 'it works'];

    /** Fewest steps of a field of steps when the task does not say. */
    public const STEPS_MIN = 2;

    /** Most steps of a field of steps when the task does not say. */
    public const STEPS_MAX = 20;

    /** Shortest part of a step, in characters. */
    public const PART_MIN = 3;

    /**
     * The text of a response value, trimmed.
     *
     * @param mixed $value
     * @return string
     */
    protected static function text_of($value): string {
        return is_string($value) ? preg_replace('/^\s+|\s+\z/u', '', $value) : '';
    }

    /**
     * Whether a lower case text contains the keyword.
     *
     * @param string $lower
     * @param string $keyword
     * @return bool
     */
    protected static function contains(string $lower, string $keyword): bool {
        return str_contains($lower, \core_text::strtolower($keyword));
    }

    /**
     * The reasons a text misses its keywords and has forbidden ones.
     *
     * @param \stdClass $field
     * @param string $text
     * @return array[]
     */
    protected static function keyword_reasons(\stdClass $field, string $text): array {
        $lower = \core_text::strtolower($text);
        $reasons = [];
        foreach ($field->any ?? [] as $i => $group) {
            $found = false;
            foreach ($group as $keyword) {
                $found = $found || self::contains($lower, $keyword);
            }
            if (!$found) {
                $reasons[] = ['code' => 'missing', 'group' => $i + 1];
            }
        }
        foreach ($field->forbid ?? [] as $word) {
            if (self::contains($lower, $word)) {
                $reasons[] = ['code' => 'forbidden', 'word' => $word];
            }
        }
        return $reasons;
    }

    /**
     * The reasons the lines of a field of steps are not well formed: each is an action and an expected result written
     * "action | result", the result says something and no action is written twice.
     *
     * @param \stdClass $field
     * @param string $text
     * @return array[]
     */
    protected static function step_reasons(\stdClass $field, string $text): array {
        $lines = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            $line = self::text_of($line);
            if ($line !== '') {
                $lines[] = $line;
            }
        }
        $min = $field->min ?? self::STEPS_MIN;
        $max = $field->max ?? self::STEPS_MAX;
        $vague = array_map([\core_text::class, 'strtolower'], $field->vague ?? self::VAGUE);
        $reasons = [];
        if (count($lines) < $min || count($lines) > $max) {
            $reasons[] = ['code' => 'count', 'min' => $min, 'max' => $max];
        }
        $seen = [];
        foreach ($lines as $i => $line) {
            $bar = strpos($line, '|');
            $action = $bar === false ? '' : self::text_of(substr($line, 0, $bar));
            $expected = $bar === false ? '' : self::text_of(substr($line, $bar + 1));
            if (\core_text::strlen($action) < self::PART_MIN || \core_text::strlen($expected) < self::PART_MIN) {
                $reasons[] = ['code' => 'format', 'line' => $i + 1];
                continue;
            }
            if (in_array(preg_replace('/[.!\s]+\z/u', '', \core_text::strtolower($expected)), $vague, true)) {
                $reasons[] = ['code' => 'vague', 'line' => $i + 1];
            }
            $key = preg_replace('/\s+/u', ' ', \core_text::strtolower($action));
            if (isset($seen[$key])) {
                $reasons[] = ['code' => 'duplicate', 'line' => $i + 1];
            }
            $seen[$key] = true;
        }
        return $reasons;
    }

    /**
     * The reasons a response to one field is not right.
     *
     * @param \stdClass $field
     * @param mixed $value
     * @return array[]
     */
    protected static function field_reasons(\stdClass $field, $value): array {
        $text = self::text_of($value);
        if ($text === '') {
            return [['code' => 'empty']];
        }
        if ($field->type === 'select') {
            return preg_match('/^\d{1,3}\z/', $text) && (int) $text === $field->answer ? [] : [['code' => 'wrong']];
        }
        if ($field->type === 'number') {
            if (!preg_match('/^-?\d{1,10}\z/', $text)) {
                return [['code' => 'notnumber']];
            }
            return abs((int) $text - $field->answer) <= ($field->tolerance ?? 0) ? [] : [['code' => 'wrong']];
        }
        if ($field->type === 'steps') {
            return array_merge(self::step_reasons($field, $text), self::keyword_reasons($field, $text));
        }
        $reasons = [];
        if (!empty($field->min) && \core_text::strlen($text) < $field->min) {
            $reasons[] = ['code' => 'short', 'min' => $field->min];
        }
        return array_merge($reasons, self::keyword_reasons($field, $text));
    }

    /**
     * Grade the response to a document task.
     *
     * @param \stdClass $config a valid scenario of the module document
     * @param \stdClass|array|null $response field id => text
     * @return array kind, task, fields (id, ok, reasons), passed, total, fraction
     */
    public static function grade(\stdClass $config, $response): array {
        $answers = $response instanceof \stdClass ? (array) $response : (is_array($response) ? $response : []);
        $fields = [];
        foreach ($config->task->fields as $field) {
            $reasons = self::field_reasons($field, $answers[$field->id] ?? null);
            $fields[] = ['id' => $field->id, 'ok' => !$reasons, 'reasons' => $reasons];
        }
        $passed = count(array_filter($fields, fn($field) => $field['ok']));
        return ['kind' => 'document', 'task' => $config->task->kind, 'fields' => $fields, 'passed' => $passed,
            'total' => count($fields), 'fraction' => $passed / count($fields)];
    }
}
