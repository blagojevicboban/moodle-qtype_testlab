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
 * TestLab question definition class.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/type/questionbase.php');

use qtype_testlab\local\engine\design;
use qtype_testlab\local\engine\docs;
use qtype_testlab\local\exercise;
use qtype_testlab\local\runner;
use qtype_testlab\local\schema;

/**
 * A question about unit tests (jest_suite, jest_impl) or about test design (design_bva, design_table, design_pairwise,
 * mutation_kill).
 *
 * The response is one variable, files: a JSON object of the editable files, or of the design. Unit tests are graded on the
 * CodeLab runner, without one the teacher grades them; a design is graded here.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_testlab_question extends question_graded_automatically {
    /** @var string jest_suite, jest_impl, api_test, web_test or load_find. */
    public $checktype = 'jest_suite';

    /** @var string testlab-v1 JSON of the module jest. */
    public $config = '';

    /** @var string JSON of the files of the model solution, may be empty. */
    public $solution = '';

    /** @var int|bool May students ask the Lab Tutor for hints on this question. */
    public $aihints = 0;

    /**
     * The scenario, or an empty one when the stored text is not valid.
     *
     * @return \stdClass
     */
    public function get_scenario(): \stdClass {
        return schema::parse((string) $this->config)['config']
            ?? (object) ['schema' => schema::SCHEMA, 'module' => 'jest', 'files' => new \stdClass()];
    }

    /**
     * The files of a response.
     *
     * @param array $response
     * @return array|null path => content
     */
    public function get_response_files(array $response): ?array {
        return exercise::response_files($this->get_scenario(), (string) ($response['files'] ?? ''));
    }

    /**
     * Whether this plugin grades the response itself, without a runner: test design and documents.
     *
     * @return bool
     */
    public function is_design(): bool {
        return exercise::graded_here($this->checktype);
    }

    /**
     * Whether the response is a document, a form filled in.
     *
     * @return bool
     */
    public function is_document(): bool {
        return in_array($this->checktype, exercise::DOC_CHECKS, true);
    }

    /**
     * The response of a document question.
     *
     * @param array $response
     * @return \stdClass|null
     */
    protected function get_response_document(array $response): ?\stdClass {
        return exercise::response_document((string) ($response['files'] ?? ''));
    }

    /**
     * Without a runner the teacher grades unit tests.
     *
     * @param question_attempt $qa
     * @param string $preferredbehaviour
     * @return question_behaviour
     */
    public function make_behaviour(question_attempt $qa, $preferredbehaviour) {
        if (!$this->is_design() && !runner::is_configured()) {
            return question_engine::make_behaviour('manualgraded', $qa, $preferredbehaviour);
        }
        return parent::make_behaviour($qa, $preferredbehaviour);
    }

    /**
     * Expected response variables.
     *
     * @return array
     */
    public function get_expected_data(): array {
        return ['files' => PARAM_RAW];
    }

    /**
     * A response is complete when it has files within the limits.
     *
     * @param array $response
     * @return bool
     */
    public function is_complete_response(array $response): bool {
        if ($this->is_document()) {
            return $this->get_response_document($response) !== null;
        }
        if ($this->is_design()) {
            return exercise::response_design((string) ($response['files'] ?? '')) !== null;
        }
        return trim(implode('', $this->get_response_files($response) ?? [])) !== '';
    }

    /**
     * Same as complete.
     *
     * @param array $response
     * @return bool
     */
    public function is_gradable_response(array $response): bool {
        return $this->is_complete_response($response);
    }

    /**
     * Validation message for an incomplete response.
     *
     * @param array $response
     * @return string
     */
    public function get_validation_error(array $response): string {
        return $this->is_complete_response($response) ? '' : get_string('pleasewrite', 'qtype_testlab');
    }

    /**
     * Whether two responses are the same.
     *
     * @param array $prevresponse
     * @param array $newresponse
     * @return bool
     */
    public function is_same_response(array $prevresponse, array $newresponse): bool {
        return ($prevresponse['files'] ?? '') === ($newresponse['files'] ?? '');
    }

    /**
     * The files of the response as text, which the teacher reads when grading by hand.
     *
     * @param array $response
     * @return string
     */
    public function summarise_response(array $response): string {
        if ($this->is_design()) {
            $answer = $this->is_document() ? $this->get_response_document($response)
                : exercise::response_design((string) ($response['files'] ?? ''));
            return $answer === null ? get_string('noresponse', 'qtype_testlab') : json_encode($answer);
        }
        $text = '';
        foreach ($this->get_response_files($response) ?? [] as $path => $content) {
            $text .= "--- {$path} ---\n{$content}\n";
        }
        return $text === '' ? get_string('noresponse', 'qtype_testlab') : $text;
    }

    /**
     * The model solution, when the teacher gave one.
     *
     * @return array|null
     */
    public function get_correct_response(): ?array {
        $response = ['files' => (string) $this->solution];
        return $this->is_complete_response($response) ? $response : null;
    }

    /**
     * Grade a response on the runner. When the runner cannot, the response waits for the teacher.
     *
     * @param array $response
     * @return array [fraction, question_state]
     */
    public function grade_response(array $response): array {
        if ($this->is_document()) {
            $fraction = (float) docs::grade($this->get_scenario(), $this->get_response_document($response))['fraction'];
            return [$fraction, question_state::graded_state_for_fraction($fraction)];
        }
        if ($this->is_design()) {
            $answer = exercise::response_design((string) ($response['files'] ?? ''));
            $fraction = (float) design::grade($this->get_scenario(), $answer)['fraction'];
            return [$fraction, question_state::graded_state_for_fraction($fraction)];
        }
        $files = $this->get_response_files($response) ?? [];
        $result = runner::grade($this->checktype, $this->get_scenario(), $files);
        if ($result === null) {
            return [null, question_state::$needsgrading];
        }
        $fraction = (float) $result['fraction'];
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }
}
