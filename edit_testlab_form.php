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
 * TestLab question editing form.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_testlab\local\exercise;
use qtype_testlab\local\runner;
use qtype_testlab\local\schema;

/**
 * The kind of check, the testlab-v1 scenario and the model solution of a question.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_testlab_edit_form extends question_edit_form {
    /**
     * The scenario of a new question: the student tests a small function.
     *
     * @return string
     */
    public static function default_config(): string {
        return json_encode([
            'schema' => 'testlab-v1',
            'module' => 'jest',
            'files' => [
                'src/price.js' => "// Orders of 1000 and more get 100 off.\n"
                    . "export const discount = (sum) => (sum >= 1000 ? sum - 100 : sum);\n",
                'tests/price.test.js' => "import {discount} from '../src/price';\n\n"
                    . "test('a small order keeps its price', () => {\n    expect(discount(10)).toBe(10);\n});\n",
            ],
            'task' => [
                'mutants' => [
                    ['file' => 'src/price.js', 'find' => 'sum >= 1000', 'replace' => 'sum > 1000'],
                    ['file' => 'src/price.js', 'find' => 'sum - 100 : sum', 'replace' => 'sum - 10 : sum'],
                ],
                'equivalent' => [
                    ['file' => 'src/price.js', 'find' => 'sum >= 1000 ? sum - 100 : sum',
                        'replace' => 'sum < 1000 ? sum : sum - 100'],
                ],
            ],
            'constraints' => ['editable' => ['tests/price.test.js'], 'timeoutMs' => 2000],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Add the TestLab fields.
     *
     * @param MoodleQuickForm $mform
     */
    protected function definition_inner($mform) {
        global $PAGE;
        $mform->addElement('header', 'testlabheader', get_string('testlabheader', 'qtype_testlab'));
        $mform->setExpanded('testlabheader');
        if (!runner::is_configured()) {
            $mform->addElement('static', 'norunner', '', get_string('norunner', 'qtype_testlab'));
        }
        $loader = html_writer::start_div('d-flex flex-wrap align-items-center gap-2');
        $loader .= html_writer::tag(
            'select',
            html_writer::tag('option', get_string('presetload_choose', 'qtype_testlab'), ['value' => '']),
            ['id' => 'qtype-testlab-preset-select', 'class' => 'custom-select form-select w-auto']
        );
        $loader .= html_writer::tag(
            'button',
            get_string('presetload_btn', 'qtype_testlab'),
            ['type' => 'button', 'id' => 'qtype-testlab-preset-load', 'class' => 'btn btn-secondary btn-sm']
        );
        $loader .= html_writer::end_div();
        $mform->addElement('static', 'presetload', get_string('presetload', 'qtype_testlab'), $loader);
        $PAGE->requires->js_call_amd('qtype_testlab/editform', 'init');
        $checks = [];
        foreach (exercise::CHECKS as $check) {
            $checks[$check] = get_string('check_' . $check, 'qtype_testlab');
        }
        $mform->addElement('select', 'checktype', get_string('checktype', 'qtype_testlab'), $checks);
        $mform->addHelpButton('checktype', 'checktype', 'qtype_testlab');
        $options = ['rows' => 18, 'cols' => 80, 'class' => 'text-monospace'];
        $mform->addElement('textarea', 'config', get_string('config', 'qtype_testlab'), $options);
        $mform->setType('config', PARAM_RAW);
        $mform->setDefault('config', self::default_config());
        $mform->addHelpButton('config', 'config', 'qtype_testlab');
        $examples = '';
        foreach (exercise::examples() as $check => [$config, $solution]) {
            $examples .= html_writer::tag('details', html_writer::tag('summary', get_string('check_' . $check, 'qtype_testlab'))
                . html_writer::tag('pre', s($config . "\n\n" . $solution)));
        }
        $mform->addElement('static', 'examples', get_string('examples', 'qtype_testlab'), $examples);
        $options['rows'] = 8;
        $mform->addElement('textarea', 'solution', get_string('solution', 'qtype_testlab'), $options);
        $mform->setType('solution', PARAM_RAW);
        $mform->addHelpButton('solution', 'solution', 'qtype_testlab');

        $mform->addElement(
            'advcheckbox',
            'aihints',
            get_string('aihints', 'qtype_testlab'),
            get_string('aihints_desc', 'qtype_testlab')
        );
        $mform->addHelpButton('aihints', 'aihints', 'qtype_testlab');
        $mform->setDefault('aihints', 0);
    }

    /**
     * Validate the question; with a model solution and a runner, the solution must get the full mark.
     *
     * @param array $fromform
     * @param array $files
     * @return array errors by field
     */
    public function validation($fromform, $files) {
        $errors = parent::validation($fromform, $files);
        $check = (string) ($fromform['checktype'] ?? '');
        $raw = (string) ($fromform['config'] ?? '');
        $solution = (string) ($fromform['solution'] ?? '');
        $problems = exercise::errors($check, $raw, $solution);
        foreach ($problems as $field => [$key, $a]) {
            $errors[$field] = get_string($key, 'qtype_testlab', s($a));
        }
        // A design or document solution is graded by the checks above.
        if (!$problems && trim($solution) !== '' && !exercise::graded_here($check)) {
            $config = schema::parse($raw)['config'];
            // A runner that does not answer does not stop the teacher from saving.
            $result = runner::grade($check, $config, exercise::response_files($config, $solution));
            if ($result !== null && $result['fraction'] < 1) {
                $reason = $result['reason'] ?? '';
                $why = $reason === '' ? ($result['killed'] ?? 0) . '/' . ($result['needed'] ?? 0)
                    : get_string('reason_' . $reason, 'filter_testlab');
                $errors['solution'] = get_string('error_solutionfails', 'qtype_testlab', s($why));
            }
        }
        return $errors;
    }

    /**
     * Question type identifier.
     *
     * @return string
     */
    public function qtype(): string {
        return 'testlab';
    }
}
