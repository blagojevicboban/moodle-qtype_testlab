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
        $this->assertSame('error_checktype', $errors($suite, 'design_bva')['checktype'][0]);
        $bad = exercise::errors('jest_suite', json_encode($suite), '{"src/max.js": "x"}');
        $this->assertSame('error_solution', $bad['solution'][0]);
    }
}
