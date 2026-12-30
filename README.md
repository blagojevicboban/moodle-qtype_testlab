# TestLab question type (qtype_testlab)

**Website:** [TestLab on CodeLab Edu](https://codelabedu.com/software-testing-lab-moodle) · [playground](https://codelabedu.com/play-testlab) · [free question packs](https://codelabedu.com/packs)

Quiz questions about software testing, checked on the server by running the same engine as
[filter_testlab](https://github.com/blagojevicboban/moodle-filter_testlab) in PHP.

**Status: 1.1.0 stable.** Checks of JavaScript unit testing, web service, web application and server load testing, five
of test design and coverage (including MC/DC), and four of QA documents.

| Check | The student writes | The mark |
|---|---|---|
| `jest_suite` | tests | share of your mutants the tests kill; no mark unless they pass on the correct code and its equivalent variants and, with `task.minBranchCoverage`, cover so many percent of the branches |
| `api_test` | tests of a simulated web service | as `jest_suite`; the model of the service is `src/service.js` and the mutants change it |
| `web_test` | tests of a simulated web application | as `jest_suite`; the model of the application is `src/app.js` and the mutants change it |
| `load_find` | performance tests of a simulated server | as `jest_suite`; the model of the server is `src/system.js` and the mutants change it |
| `jest_impl` | code | share of your tests that pass; tests in `task.hidden` are not shown |

| Check | The student writes | The mark |
|---|---|---|
| `design_bva` | equivalence classes and test cases | share of class starts found and boundary values tested |
| `design_table` | a decision table or a cause-effect graph | share of combinations decided, or of effects, that are right |
| `design_pairwise` | combinations of values | share of pairs of values covered |
| `mutation_kill` | test cases (inputs and expected results) | share of the mutants of your program they kill |
| `coverage` | test cases (inputs) | share of what the criterion needs that they cover: statements, branches, conditions, paths or definition-use pairs |
| `test_plan` | test case / test plan form | share of fields that pass the format and content rules |
| `bug_report` | bug report form | share of required bug report fields that pass the rules |
| `pyramid` | testing pyramid numbers | share of numbers within the allowed tolerance |
| `cards` | term-to-definition matching | share of correctly matched cards |

Test design, coverage and document checks are graded in PHP and need no server.

## Grading server

Unit tests run on a [CodeLab runner](https://github.com/blagojevicboban/codelab-runner) (language `javascript`, no
network). Set its address and secret in *Site administration > Plugins > Question types > TestLab*; when `tiny_codelab`
is installed they are filled from it. Without a runner students can still run the tests in the browser, and the teacher
grades. When the runner does not answer, the response is left for manual grading.

The runner is optional, free and open source (GPLv3): you install it on a Linux server of your own, with no account or
subscription. For grading, the plugin sends it the files the student wrote, the exercise with its tests and a short
identifier of the site made from its address; the name and the account of the student are not sent. Without a runner
nothing leaves Moodle.

Needs `filter_testlab`. Moodle 4.5 to 5.3, 64-bit PHP 8.2 or later. Put the plugin in `question/type/testlab`.

License: GNU GPL v3 or later.

## Support the project

This plugin is free and open source, and every feature in it stays free. If it is useful in your teaching, you can support its development:

- [Sponsor on GitHub](https://github.com/sponsors/blagojevicboban)
- [Donate via PayPal](https://paypal.me/blagojevicboban)

A donation is voluntary. It does not unlock features or buy support. Bug reports and ideas are just as welcome in the issue tracker of this repository.
