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
 * TestLab question renderer class.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_testlab\local\engine\design;
use qtype_testlab\local\engine\docs;
use qtype_testlab\local\exercise;
use qtype_testlab\local\feedback;
use qtype_testlab\local\runner;

/**
 * Renders the workspace of filter_testlab in a quiz attempt, and the result of the grading.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_testlab_renderer extends qtype_renderer {
    /**
     * The question text, the hidden input that holds the files, and the workspace.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @return string
     */
    public function formulation_and_controls(question_attempt $qa, question_display_options $options): string {
        if (class_exists('\\local_labtutor\\local\\question')) {
            \local_labtutor\local\question::mount($this->page, $qa, $options, 'testlab');
        }
        $question = $qa->get_question();
        $containerid = 'qtype-testlab-' . $qa->get_outer_question_div_unique_id();
        $output = html_writer::tag('div', $question->format_questiontext($qa), ['class' => 'qtext']);
        $output .= html_writer::empty_tag('input', [
            'type' => 'hidden',
            'name' => $qa->get_qt_field_name('files'),
            'id' => $containerid . '-files',
            'value' => (string) $qa->get_last_qt_var('files'),
        ]);
        // The scenario is too large for the arguments of js_call_amd.
        $output .= html_writer::tag('div', '', [
            'id' => $containerid,
            'data-config' => json_encode(exercise::client_config($question->get_scenario())),
        ]);
        $this->page->requires->js_call_amd('qtype_testlab/attempt', 'init', [$containerid, !empty($options->readonly)]);
        if (!$question->is_design() && !runner::is_configured()) {
            $output .= html_writer::div(get_string('practiceonly', 'qtype_testlab'), 'text-muted');
        }
        if ($qa->get_state() == question_state::$invalid) {
            $output .= html_writer::div($question->get_validation_error($qa->get_last_qt_data()), 'validationerror');
        }
        return $output;
    }

    /**
     * The result of the grading of the last response.
     *
     * @param question_attempt $qa
     * @return string
     */
    public function specific_feedback(question_attempt $qa): string {
        $question = $qa->get_question();
        $step = $qa->get_last_step_with_qt_var('files');
        $config = $question->get_scenario();
        if ($question->is_document()) {
            $answer = exercise::response_document((string) ($step->get_qt_data()['files'] ?? ''));
            if ($answer === null) {
                return '';
            }
            $context = feedback::document_context($config, docs::grade($config, $answer));
            return $this->render_from_template('filter_testlab/designresults', $context);
        }
        if ($question->is_design()) {
            $answer = exercise::response_design((string) ($step->get_qt_data()['files'] ?? ''));
            if ($answer === null) {
                return '';
            }
            $context = feedback::design_context($config, design::grade($config, $answer));
            return $this->render_from_template('filter_testlab/designresults', $context);
        }
        $files = $question->get_response_files($step->get_qt_data());
        if ($files === null) {
            return '';
        }
        // The same response was graded before, so this comes from the cache.
        $result = runner::grade($question->checktype, $config, $files);
        if ($result === null) {
            return html_writer::div(get_string('notgraded', 'qtype_testlab'), 'text-muted');
        }
        $context = feedback::context($result, $config->task->hidden ?? []);
        return $this->render_from_template('filter_testlab/results', $context);
    }
}
