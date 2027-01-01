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
 * Language strings for qtype_testlab, language 'en'.
 *
 * @package    qtype_testlab
 * @copyright  2026 Boban Blagojević
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['aihints'] = 'Lab Tutor hints';
$string['aihints_desc'] = 'Allow students to ask Lab Tutor for progressive hints on this question';
$string['aihints_help'] = 'When enabled and the optional Lab Tutor plugin (local_labtutor) is active on the site, students may ask for progressive hints without seeing the solution.';
$string['cachedef_results'] = 'Results of graded responses';
$string['check_api_test'] = 'Web service: the student writes API tests, mutated services grade them';
$string['check_bug_report'] = 'Document: a bug report with required parts and the right kind and severity';
$string['check_cards'] = 'Document: cards that match terms with their meaning';
$string['check_coverage'] = 'Coverage: test cases that cover a program';
$string['check_design_bva'] = 'Test design: equivalence classes and boundary values';
$string['check_design_pairwise'] = 'Test design: pairs of values';
$string['check_design_table'] = 'Test design: decision table or cause-effect graph';
$string['check_jest_impl'] = 'The student writes the code, your tests grade it';
$string['check_jest_suite'] = 'The student writes the tests, mutants grade them';
$string['check_load_find'] = 'Server load: the student writes performance tests, mutated servers grade them';
$string['check_mutation_kill'] = 'Test design: test cases that kill mutants';
$string['check_pyramid'] = 'Document: calculation on the testing pyramid';
$string['check_test_plan'] = 'Document: a test case or test plan with well formed steps';
$string['check_web_test'] = 'Web application: the student writes page tests, mutated applications grade them';
$string['checktype'] = 'What is graded';
$string['checktype_help'] = 'Tests: the tests of the student must pass on your code and on its equivalent variants, and fail on your mutants.

Code: the share of your tests that pass on the code of the student. Tests listed in task.hidden are not shown.

Web service: graded like tests, but the model of the service is the file src/service.js and the mutants change it.

Server load: graded like tests, but the model of the server is the file src/system.js (workers, queue, cache, database) and the mutants change it.

Documents: the student fills in a form (a bug report, a test case, numbers, cards); every field is right or wrong and the mark is the share of the right fields. The fields are in task.fields.';
$string['config'] = 'Exercise (testlab-v1 JSON)';
$string['config_help'] = 'files: the files under src/ and tests/ (test files end in .test.js or .spec.js).

constraints.editable: the files the student writes (under tests/ when the tests are graded, under src/ when the code is).

task.mutants: broken versions, each {"file", "find", "replace"} or {"file", "content"}; find must occur exactly once.

task.equivalent: correct code written another way, on which the tests must pass too.

task.killAtLeast: mutants needed for the full mark (all of them when left out).

task.minBranchCoverage: percent of the branches of src/ the tests must cover.

task.fields (documents): each has id, label and a type. text: min, any (groups of words, one of each group must appear), forbid. steps: lines written as action | expected result, with min, max, any, forbid, vague. number: answer, tolerance. select: options, answer (the number of the option, from 0).';
$string['error_change'] = 'This change does not fit its file (find must occur exactly once): {$a}.';
$string['error_checktype'] = 'Choose what is graded.';
$string['error_config'] = 'The exercise is not valid: {$a}.';
$string['error_editable'] = 'constraints.editable must list files of the student, all of them under {$a}.';
$string['error_empty'] = 'This exercise has nothing to find: no mutant differs from the program, or no combination is possible.';
$string['error_hidden'] = 'task.hidden is only for questions in which the student writes the code.';
$string['error_kind'] = 'This check needs task.kind "{$a}".';
$string['error_module'] = 'This check needs a scenario of the module {$a}.';
$string['error_nomutants'] = 'Add at least one mutant to task.mutants: without one every test would get the full mark.';
$string['error_solution'] = 'The solution must be a JSON object with the content of these files: {$a}.';
$string['error_solutiondesign'] = 'The solution must be a JSON object such as {"tests": [{"in": [7], "expect": 0}]}.';
$string['error_solutiondocument'] = 'The solution must be a JSON object that gives a text for each field, such as {"title": "Shipping is charged", "severity": "1"}.';
$string['error_solutionfails'] = 'The solution does not get the full mark: {$a}';
$string['examples'] = 'Examples of test design';
$string['noresponse'] = 'No response';
$string['norunner'] = 'No CodeLab runner is set up (Site administration, Plugins, Question types, TestLab). Students can run the tests in their browser, but you grade this question by hand.';
$string['notgraded'] = 'The tests could not be run on the server. Your teacher grades this response.';
$string['pleasewrite'] = 'Write your answer before you submit.';
$string['pluginname'] = 'TestLab';
$string['pluginname_help'] = 'The student writes JavaScript unit tests or the code that must pass them, or designs test cases: equivalence classes, decision tables, pairs of values, tests that kill mutants and tests that cover a program.';
$string['pluginnameadding'] = 'Adding a TestLab question';
$string['pluginnameediting'] = 'Editing a TestLab question';
$string['pluginnamesummary'] = 'Software testing: test design graded on the server, and unit testing in JavaScript.';
$string['practiceonly'] = 'You can run the tests here. Your teacher grades this question.';
$string['presetload'] = 'Load from preset';
$string['presetload_btn'] = 'Load preset';
$string['presetload_choose'] = 'Choose a ready TestLab exercise...';
$string['privacy:metadata:runner'] = 'When the administrator has set up a CodeLab runner, the answers to questions with unit, web service, web application and load tests are sent to it for grading. The name and the account of the student are not sent.';
$string['privacy:metadata:runner:files'] = 'The files the student wrote in the answer (program code and tests).';
$string['privacy:metadata:runner:site'] = 'A short identifier of the Moodle site, made from its address.';
$string['runnersecret'] = 'CodeLab runner secret';
$string['runnersecret_desc'] = 'The same secret as CODELAB_SECRET of the runner.';
$string['runnerurl'] = 'CodeLab runner address';
$string['runnerurl_desc'] = 'For example https://runner.example.com. Unencrypted addresses work only on this computer or in a private network.';
$string['solution'] = 'Model solution (JSON, optional)';
$string['solution_help'] = 'The content of the files the student writes, as {"tests/price.test.js": "..."}. With a runner set up, the question is saved only when the solution gets the full mark.';
$string['testlabheader'] = 'Software testing exercise';
