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
 * Test helper for qtype_testlab.
 *
 * @package    qtype_testlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Sample TestLab questions: suite (the student writes tests) and impl (the student writes the code).
 *
 * @package    qtype_testlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_testlab_test_helper extends question_test_helper {
    /**
     * The sample questions.
     *
     * @return string[]
     */
    public function get_test_questions(): array {
        return ['suite', 'impl'];
    }

    /**
     * The scenario of a question in which the student writes tests.
     *
     * @return array
     */
    public static function suite_config(): array {
        return [
            'schema' => 'testlab-v1',
            'module' => 'jest',
            'files' => [
                'src/max.js' => 'export const max = (a, b) => (a > b ? a : b);',
                'tests/max.test.js' => "import {max} from '../src/max';",
            ],
            'task' => ['mutants' => [['file' => 'src/max.js', 'find' => 'a > b', 'replace' => 'a < b']]],
            'constraints' => ['editable' => ['tests/max.test.js']],
        ];
    }

    /**
     * The scenario of a question in which the student writes the code; one of the tests is hidden.
     *
     * @return array
     */
    public static function impl_config(): array {
        return [
            'schema' => 'testlab-v1',
            'module' => 'jest',
            'files' => [
                'src/max.js' => 'export const max = () => 0;',
                'tests/max.test.js' => "import {max} from '../src/max';\ntest('a', () => expect(max(2, 1)).toBe(2));",
                'tests/secret.test.js' => "import {max} from '../src/max';\ntest('b', () => expect(max(7, 9)).toBe(9));",
            ],
            'task' => ['hidden' => ['tests/secret.test.js']],
            'constraints' => ['editable' => ['src/max.js']],
        ];
    }

    /**
     * Question definition.
     *
     * @param string $check
     * @param array $config
     * @param array $solution
     * @return qtype_testlab_question
     */
    private static function question(string $check, array $config, array $solution): qtype_testlab_question {
        question_bank::load_question_definition_classes('testlab');
        $question = new qtype_testlab_question();
        test_question_maker::initialise_a_question($question);
        $question->name = 'TestLab';
        $question->questiontext = 'Test the function.';
        $question->generalfeedback = '';
        $question->qtype = question_bank::get_qtype('testlab');
        $question->checktype = $check;
        $question->config = json_encode($config);
        $question->solution = json_encode($solution);
        return $question;
    }

    /**
     * The student writes tests.
     *
     * @return qtype_testlab_question
     */
    public function make_testlab_question_suite(): qtype_testlab_question {
        return self::question('jest_suite', self::suite_config(), ['tests/max.test.js' => 'test code']);
    }

    /**
     * The student writes the code.
     *
     * @return qtype_testlab_question
     */
    public function make_testlab_question_impl(): qtype_testlab_question {
        return self::question('jest_impl', self::impl_config(), ['src/max.js' => 'export const max = Math.max;']);
    }
}
