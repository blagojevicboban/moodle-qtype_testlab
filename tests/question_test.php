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
 * Tests of the TestLab question.
 *
 * @package    qtype_testlab
 * @category   test
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_testlab;

use qtype_testlab\local\exercise;
use qtype_testlab\local\feedback;
use qtype_testlab\local\runner;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');

/**
 * Grading, responses and what the browser gets. The runner is replaced; the program it runs is tested in filter_testlab.
 *
 * @covers \qtype_testlab_question
 * @covers \qtype_testlab\local\exercise
 * @covers \qtype_testlab\local\feedback
 * @covers \qtype_testlab\local\runner
 */
final class question_test extends \advanced_testcase {
    /**
     * Forget the replaced runner.
     */
    protected function tearDown(): void {
        runner::$fake = null;
        parent::tearDown();
    }

    /**
     * A result as the grading program prints it.
     *
     * @param float $fraction
     * @return array
     */
    private static function graded(float $fraction): array {
        return ['check' => 'jest_suite', 'fraction' => $fraction, 'reason' => '', 'killed' => 1, 'mutants' => 2,
            'needed' => 2, 'killedlist' => [true, false], 'report' => ['passed' => 1, 'failed' => 1, 'skipped' => 0,
            'errors' => [['file' => 'tests/secret.test.js', 'message' => 'hidden words']], 'logs' => ['hidden words'],
            'tests' => [
                ['file' => 'tests/max.test.js', 'name' => 'a', 'status' => 'pass', 'assertions' => 0],
                ['file' => 'tests/secret.test.js', 'name' => 'b', 'status' => 'fail', 'message' => 'hidden words',
                    'expected' => 'hidden words', 'received' => '1', 'assertions' => 1],
            ]]];
    }

    /**
     * The browser gets no mutants and no hidden tests.
     */
    public function test_client_config(): void {
        $suite = \test_question_maker::make_question('testlab', 'suite');
        $client = json_encode(exercise::client_config($suite->get_scenario()));
        $this->assertStringNotContainsString('mutants', $client);
        $this->assertStringNotContainsString('a < b', $client);
        $impl = \test_question_maker::make_question('testlab', 'impl');
        $client = json_encode(exercise::client_config($impl->get_scenario()));
        $this->assertStringNotContainsString('secret', $client);
        $this->assertStringContainsString('max.test.js', $client);
    }

    /**
     * Only the editable files can be answered.
     */
    public function test_responses(): void {
        $q = \test_question_maker::make_question('testlab', 'suite');
        $good = ['files' => json_encode(['tests/max.test.js' => 'x'])];
        $this->assertTrue($q->is_complete_response($good));
        $this->assertFalse($q->is_complete_response([]));
        $this->assertFalse($q->is_complete_response(['files' => json_encode(['tests/max.test.js' => ' '])]));
        $this->assertFalse($q->is_complete_response(['files' => json_encode(['src/max.js' => 'x'])]));
        $this->assertFalse($q->is_complete_response(['files' => json_encode(['tests/max.test.js' => 5])]));
        $this->assertFalse($q->is_complete_response(['files' => '[1]']));
        $long = str_repeat('x', exercise::MAX_FILE + 1);
        $this->assertFalse($q->is_complete_response(['files' => json_encode(['tests/max.test.js' => $long])]));
        $this->assertStringContainsString('--- tests/max.test.js ---', $q->summarise_response($good));
        $this->assertSame(['files' => $q->solution], $q->get_correct_response());
    }

    /**
     * Attempt a question.
     *
     * @return array [question_usage_by_activity, slot]
     */
    private function attempt(): array {
        $q = \test_question_maker::make_question('testlab', 'suite');
        $quba = \question_engine::make_questions_usage_by_activity('qtype_testlab', \context_system::instance());
        $quba->set_preferred_behaviour('deferredfeedback');
        $slot = $quba->add_question($q, 2.0);
        $quba->start_question($slot);
        return [$quba, $slot];
    }

    /**
     * The runner gives the mark.
     */
    public function test_grading(): void {
        $this->resetAfterTest();
        runner::$fake = fn() => self::graded(0.5);
        [$quba, $slot] = $this->attempt();
        $this->assertSame('deferredfeedback', $quba->get_question_attempt($slot)->get_behaviour_name());
        $quba->process_action($slot, ['files' => json_encode(['tests/max.test.js' => 'x'])]);
        $quba->finish_all_questions();
        $this->assertEquals(1.0, $quba->get_question_mark($slot));
    }

    /**
     * When the runner does not answer, the teacher grades.
     */
    public function test_runner_down(): void {
        $this->resetAfterTest();
        runner::$fake = fn() => null;
        [$quba, $slot] = $this->attempt();
        $quba->process_action($slot, ['files' => json_encode(['tests/max.test.js' => 'x'])]);
        $quba->finish_all_questions();
        $this->assertSame(\question_state::$needsgrading, $quba->get_question_state($slot));
        $this->assertNull($quba->get_question_mark($slot));
    }

    /**
     * Without a runner the question is practice.
     */
    public function test_no_runner(): void {
        $this->resetAfterTest();
        set_config('runnerurl', '', 'qtype_testlab');
        $this->assertFalse(runner::is_configured());
        [$quba, $slot] = $this->attempt();
        $this->assertSame('manualgraded', $quba->get_question_attempt($slot)->get_behaviour_name());
    }

    /**
     * The feedback says nothing about the content of hidden tests.
     */
    public function test_feedback_hides_hidden_tests(): void {
        $context = feedback::context(self::graded(0.5), ['tests/secret.test.js']);
        $this->assertStringNotContainsString('hidden words', json_encode($context));
        $this->assertSame(['a', 'b'], array_column($context['tests'], 'name'));
        $this->assertNotEmpty($context['tests'][0]['note']);
        $this->assertFalse($context['grade']['full']);
        $this->assertStringContainsString('1', $context['grade']['text']);
        $this->assertCount(2, $context['grade']['mutants']);
        $shown = feedback::context(self::graded(1.0), []);
        $this->assertStringContainsString('hidden words', json_encode($shown));
    }

    /**
     * Only a complete result with a fraction from 0 to 1 is accepted.
     */
    public function test_parse(): void {
        $good = json_encode(['check' => 'jest_suite', 'fraction' => 1, 'report' => []]);
        $this->assertNotNull(runner::parse(['status' => 'runtime', 'stdout' => "warning\n" . $good . "\n"]));
        $this->assertNull(runner::parse(['status' => 'time', 'stdout' => '']));
        $this->assertNull(runner::parse(null));
        $bad = json_encode(['check' => 'jest_suite', 'fraction' => 2, 'report' => []]);
        $this->assertNull(runner::parse(['stdout' => $bad]));
    }

    /**
     * Unencrypted addresses only in private networks.
     */
    public function test_safe_url(): void {
        foreach (['https://a.example.com', 'wss://a.example.com', 'http://localhost:8090', 'ws://192.168.1.2'] as $url) {
            $this->assertTrue(runner::is_safe_url($url), $url);
        }
        foreach (['http://a.example.com', 'ftp://localhost', '', 'localhost:8090', 'http://8.8.8.8'] as $url) {
            $this->assertFalse(runner::is_safe_url($url), $url);
        }
    }

    /**
     * What a teacher cannot save.
     */
    public function test_question_errors(): void {
        $suite = \qtype_testlab_test_helper::suite_config();
        $errors = fn($config, $check = 'jest_suite') => exercise::errors($check, json_encode($config), '');
        $this->assertSame([], $errors($suite));
        $this->assertSame([], $errors(\qtype_testlab_test_helper::impl_config(), 'jest_impl'));
        $this->assertSame('error_nomutants', $errors(['task' => ['mutants' => []]] + $suite)['config'][0]);
        $this->assertSame('error_editable', $errors($suite, 'jest_impl')['config'][0]);
        $wrong = $suite;
        $wrong['task']['mutants'][0]['find'] = 'nothing';
        $this->assertSame('error_change', $errors($wrong)['config'][0]);
        $this->assertSame('error_config', $errors(['schema' => 'x'] + $suite)['config'][0]);
        $this->assertSame('error_checktype', $errors($suite, 'nothing')['checktype'][0]);
        $this->assertSame('error_module', $errors($suite, 'design_bva')['config'][0]);
        $bad = exercise::errors('jest_suite', json_encode($suite), '{"src/max.js": "x"}');
        $this->assertSame('error_solution', $bad['solution'][0]);
    }

    /**
     * A question about a web service: the tests are the answer, the model of the service must be one of the files.
     */
    public function test_api_question_errors(): void {
        $api = [
            'schema' => 'testlab-v1',
            'module' => 'api',
            'files' => [
                'src/service.js' => "module.exports = {resources: {a: {path: '/a'}}, created: 201};",
                'tests/a.test.js' => '',
            ],
            'task' => ['mutants' => [['file' => 'src/service.js', 'find' => 'created: 201', 'replace' => 'created: 200']]],
            'constraints' => ['editable' => ['tests/a.test.js']],
        ];
        $errors = fn($config, $check = 'api_test') => exercise::errors($check, json_encode($config), '');
        $this->assertSame([], $errors($api));
        $this->assertSame('error_module', $errors($api, 'jest_suite')['config'][0]);
        $this->assertSame('error_module', $errors(['module' => 'jest'] + $api)['config'][0]);
        $this->assertSame('error_config', $errors(['files' => ['src/a.js' => '', 'tests/a.test.js' => '']] + $api)['config'][0]);
        $this->assertSame('error_nomutants', $errors(['task' => ['mutants' => []]] + $api)['config'][0]);
        $this->assertSame('error_editable', $errors(['constraints' => ['editable' => ['src/service.js']]] + $api)['config'][0]);
    }

    /**
     * A question about a web application: the model of the application is src/app.js.
     */
    public function test_web_question_errors(): void {
        $web = [
            'schema' => 'testlab-v1',
            'module' => 'web',
            'files' => [
                'src/app.js' => "module.exports = {routes: {'/': () => null}, start: '/'};",
                'tests/a.test.js' => '',
            ],
            'task' => ['mutants' => [['file' => 'src/app.js', 'find' => "start: '/'", 'replace' => "start: '/x'"]]],
            'constraints' => ['editable' => ['tests/a.test.js']],
        ];
        $errors = fn($config, $check = 'web_test') => exercise::errors($check, json_encode($config), '');
        $this->assertSame([], $errors($web));
        $this->assertSame('error_module', $errors($web, 'api_test')['config'][0]);
        $this->assertSame('error_module', $errors(['module' => 'jest'] + $web)['config'][0]);
        $others = ['files' => ['src/service.js' => '', 'tests/a.test.js' => '']];
        $this->assertSame('error_config', $errors($others + $web)['config'][0]);
        $this->assertSame('error_nomutants', $errors(['task' => ['mutants' => []]] + $web)['config'][0]);
        $this->assertSame('error_editable', $errors(['constraints' => ['editable' => ['src/app.js']]] + $web)['config'][0]);
    }

    /**
     * A question about the load of a server: the model of the server is src/system.js.
     */
    public function test_load_question_errors(): void {
        $load = [
            'schema' => 'testlab-v1',
            'module' => 'load',
            'files' => [
                'src/system.js' => "module.exports = {workers: 4, endpoints: {'/a': {ms: 10}}};",
                'tests/a.test.js' => '',
            ],
            'task' => ['mutants' => [['file' => 'src/system.js', 'find' => 'workers: 4', 'replace' => 'workers: 1']]],
            'constraints' => ['editable' => ['tests/a.test.js']],
        ];
        $errors = fn($config, $check = 'load_find') => exercise::errors($check, json_encode($config), '');
        $this->assertSame([], $errors($load));
        $this->assertSame('error_module', $errors($load, 'web_test')['config'][0]);
        $this->assertSame('error_module', $errors(['module' => 'jest'] + $load)['config'][0]);
        $others = ['files' => ['src/app.js' => '', 'tests/a.test.js' => '']];
        $this->assertSame('error_config', $errors($others + $load)['config'][0]);
        $this->assertSame('error_nomutants', $errors(['task' => ['mutants' => []]] + $load)['config'][0]);
        $this->assertSame('error_editable', $errors(['constraints' => ['editable' => ['src/system.js']]] + $load)['config'][0]);
    }

    /**
     * The result of a load test is shown like that of a test suite, with its mutants.
     */
    public function test_load_feedback(): void {
        $result = self::graded(0.5);
        $result['check'] = 'load_find';
        $context = feedback::context($result, []);
        $this->assertCount(2, $context['grade']['mutants']);
    }

    /**
     * The result of a web test is shown like that of a test suite, with its mutants.
     */
    public function test_web_feedback(): void {
        $result = self::graded(0.5);
        $result['check'] = 'web_test';
        $context = feedback::context($result, []);
        $this->assertCount(2, $context['grade']['mutants']);
    }

    /**
     * The result of an API test is shown like that of a test suite, with its mutants.
     */
    public function test_api_feedback(): void {
        $result = self::graded(0.5);
        $result['check'] = 'api_test';
        $context = feedback::context($result, []);
        $this->assertCount(2, $context['grade']['mutants']);
    }

    /**
     * A design question of an example.
     *
     * @param string $check
     * @return \qtype_testlab_question
     */
    private static function design_question(string $check): \qtype_testlab_question {
        $question = \test_question_maker::make_question('testlab', 'suite');
        $question->checktype = $check;
        [$question->config, $question->solution] = exercise::examples()[$check];
        return $question;
    }

    /**
     * A design is graded here, without a runner.
     */
    public function test_design_grading(): void {
        $this->resetAfterTest();
        foreach (array_keys(exercise::DESIGN_CHECKS) as $check) {
            $question = self::design_question($check);
            $this->assertSame([], exercise::errors($check, $question->config, $question->solution), $check);
            $quba = \question_engine::make_questions_usage_by_activity('qtype_testlab', \context_system::instance());
            $quba->set_preferred_behaviour('deferredfeedback');
            $slot = $quba->add_question($question, 2.0);
            $quba->start_question($slot);
            $this->assertSame('deferredfeedback', $quba->get_question_attempt($slot)->get_behaviour_name(), $check);
            $quba->process_action($slot, $question->get_correct_response());
            $quba->finish_question($slot);
            $this->assertEquals(2.0, $quba->get_question_mark($slot), $check);
        }
    }

    /**
     * The browser gets nothing that holds the answer of a design.
     */
    public function test_design_client_config(): void {
        $client = exercise::client_config(self::design_question('design_bva')->get_scenario());
        $this->assertObjectNotHasProperty('program', $client);
        $this->assertSame([], $client->task->partitions->age);
        $client = exercise::client_config(self::design_question('design_table')->get_scenario());
        $this->assertStringNotContainsString('c1 or c2', json_encode($client));
        $client = exercise::client_config(self::design_question('mutation_kill')->get_scenario());
        $this->assertObjectHasProperty('program', $client);
    }

    /**
     * Empty and foreign responses and questions that do not fit their check.
     */
    public function test_design_errors(): void {
        $question = self::design_question('design_pairwise');
        $this->assertFalse($question->is_complete_response([]));
        $this->assertFalse($question->is_complete_response(['files' => '{"rows":[]}']));
        $this->assertFalse($question->is_complete_response(['files' => '[1]']));
        $this->assertFalse($question->is_complete_response(['files' => '{"starts":{"age":[]},"tests":[]}']));
        $examples = exercise::examples();
        $errors = exercise::errors('design_bva', $examples['design_table'][0], '');
        $this->assertSame('error_kind', $errors['config'][0]);
        $errors = exercise::errors('jest_suite', $examples['design_table'][0], '');
        $this->assertSame('error_module', $errors['config'][0]);
        $errors = exercise::errors('design_pairwise', $examples['design_pairwise'][0], '{"rows":[[0,0]]}');
        $this->assertSame('error_solutionfails', $errors['solution'][0]);
    }

    /**
     * The feedback of a design names what is missing, and does not quote a hidden program.
     */
    public function test_design_feedback(): void {
        $this->resetAfterTest();
        $question = self::design_question('mutation_kill');
        $config = $question->get_scenario();
        $answer = json_decode('{"tests":[{"in":[0],"expect":5}]}');
        $context = feedback::design_context($config, \qtype_testlab\local\engine\design::grade($config, $answer));
        $this->assertFalse($context['full']);
        $this->assertSame('Score: 0%', $context['score']);
        $text = implode(' ', array_column($context['lines'], 'text'));
        $this->assertStringContainsString('the result of the program is 0', $text);
        $this->assertStringContainsString('line 1', $text);
        $config->task->hidden = true;
        $context = feedback::design_context($config, \qtype_testlab\local\engine\design::grade($config, $answer));
        $this->assertStringNotContainsString('line 1', implode(' ', array_column($context['lines'], 'text')));
        foreach (['design_bva', 'design_table', 'design_pairwise'] as $check) {
            $config = self::design_question($check)->get_scenario();
            $grade = \qtype_testlab\local\engine\design::grade($config, new \stdClass());
            $this->assertNotEmpty(feedback::design_context($config, $grade)['lines'], $check);
        }
    }

    /**
     * The feedback of coverage names what no test case covers.
     */
    public function test_coverage_feedback(): void {
        $this->resetAfterTest();
        $config = self::design_question('coverage')->get_scenario();
        $this->assertSame($config->program, exercise::client_config($config)->program);
        $answer = json_decode('{"tests":[{"in":[3]}]}');
        $context = feedback::design_context($config, \qtype_testlab\local\engine\design::grade($config, $answer));
        $this->assertSame('Score: 50%', $context['score']);
        $text = implode(' ', array_column($context['lines'], 'text'));
        $this->assertStringContainsString('Branch coverage: 1 of 2 (50%)', $text);
        $this->assertStringContainsString('Line 1: the decision is never false.', $text);
        $this->assertSame([], exercise::errors('coverage', json_encode($config), ''));
        $errors = exercise::errors('mutation_kill', json_encode($config), '');
        $this->assertSame('error_module', $errors['config'][0]);
    }

    /**
     * A document is graded here, without a runner, and the model solution gets the full mark.
     */
    public function test_document_grading(): void {
        $this->resetAfterTest();
        foreach (exercise::DOC_CHECKS as $check) {
            $question = self::design_question($check);
            $this->assertTrue($question->is_document(), $check);
            $this->assertSame([], exercise::errors($check, $question->config, $question->solution), $check);
            $quba = \question_engine::make_questions_usage_by_activity('qtype_testlab', \context_system::instance());
            $quba->set_preferred_behaviour('deferredfeedback');
            $slot = $quba->add_question($question, 2.0);
            $quba->start_question($slot);
            $this->assertSame('deferredfeedback', $quba->get_question_attempt($slot)->get_behaviour_name(), $check);
            $quba->process_action($slot, $question->get_correct_response());
            $quba->finish_question($slot);
            $this->assertEquals(2.0, $quba->get_question_mark($slot), $check);
        }
        $question = self::design_question('bug_report');
        $response = ['files' => '{"title": "Shipping is charged at exactly 5000", "severity": "2"}'];
        $this->assertSame([0.5, \question_state::$gradedpartial], $question->grade_response($response));
    }

    /**
     * The browser gets nothing that holds the answer of a document.
     */
    public function test_document_client_config(): void {
        foreach (exercise::DOC_CHECKS as $check) {
            $config = self::design_question($check)->get_scenario();
            $client = json_encode(exercise::client_config($config));
            $this->assertStringNotContainsString('answer', $client, $check);
            $this->assertStringNotContainsString('password', $client, $check);
            $this->assertStringContainsString('label', $client, $check);
        }
        // The server copy is the one that still has the answers.
        $this->assertStringContainsString('answer', json_encode(self::design_question('cards')->get_scenario()));
    }

    /**
     * Empty and foreign responses and questions that do not fit their check.
     */
    public function test_document_errors(): void {
        $question = self::design_question('test_plan');
        $this->assertFalse($question->is_complete_response([]));
        $this->assertFalse($question->is_complete_response(['files' => '{"steps": ""}']));
        $this->assertFalse($question->is_complete_response(['files' => '{"steps": 5}']));
        $this->assertFalse($question->is_complete_response(['files' => '["x"]']));
        $this->assertTrue($question->is_complete_response(['files' => '{"steps": "Open | Shown"}']));
        $examples = exercise::examples();
        $errors = exercise::errors('bug_report', $examples['test_plan'][0], '');
        $this->assertSame('error_kind', $errors['config'][0]);
        $errors = exercise::errors('test_plan', $examples['design_table'][0], '');
        $this->assertSame('error_module', $errors['config'][0]);
        $errors = exercise::errors('jest_suite', $examples['cards'][0], '');
        $this->assertSame('error_module', $errors['config'][0]);
        $errors = exercise::errors('pyramid', $examples['pyramid'][0], '{"unit": "4"}');
        $this->assertSame('error_solutionfails', $errors['solution'][0]);
        $errors = exercise::errors('pyramid', $examples['pyramid'][0], '[1]');
        $this->assertSame('error_solutiondocument', $errors['solution'][0]);
    }

    /**
     * The feedback of a document says what is wrong with every field.
     */
    public function test_document_feedback(): void {
        $this->resetAfterTest();
        $config = self::design_question('test_plan')->get_scenario();
        $answer = json_decode('{"steps": "Open the login page\nType | works"}');
        $context = feedback::document_context($config, \qtype_testlab\local\engine\docs::grade($config, $answer));
        $this->assertFalse($context['full']);
        $this->assertSame('Score: 0%', $context['score']);
        $text = implode(' ', array_column($context['lines'], 'text'));
        $this->assertStringContainsString('Steps: line 1 must be an action', $text);
        $this->assertStringContainsString('Steps: line 2 has an expected result that cannot be checked', $text);
        $config = self::design_question('cards')->get_scenario();
        $graded = \qtype_testlab\local\engine\docs::grade($config, json_decode('{"c1": "0"}'));
        $context = feedback::document_context($config, $graded);
        $this->assertSame('Score: 50%', $context['score']);
        $this->assertSame([true, false], array_column($context['lines'], 'ok'));
    }
}
