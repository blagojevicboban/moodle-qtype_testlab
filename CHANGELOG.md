# Changelog

## 1.2.0 (2027-01-01)

- New option *Lab Tutor hints* of a question: with the plugin `local_labtutor` 0.8.0 or later installed and switched on, students can ask for hints on that question, also in a quiz. Off by default. The option is kept in Moodle XML and in backups.

## 1.1.1 (2026-12-30)

- Privacy: the plugin now declares in the Moodle privacy registry that the files of an answer and a short identifier of the site are sent to the CodeLab runner, when the administrator has set one up.
- README and description: how to get a runner, what it costs and what is sent to it.

## 1.1.0 (2026-12-30)

- MC/DC coverage criterion (`mcdc`) in the PHP twin engine (`tl`, `coverage`, `design`, `feedback`), verified against the shared golden vectors.
- One-click preset loader in the question editing form (`Load from preset`) covering all 39 built-in TestLab exercises.
- Requires `filter_testlab` 1.1.0 (`2026123001`).

## 1.0.1 (2026-12-25)

- Import of Moodle XML: white space between two characters that need escaping (for example a space between `&` and `<`, or a line break between two HTML tags) was lost. The export now writes every field in a `<text>` element. Files of earlier versions can still be imported, without PHP warnings.

## 1.0.0 (2026-12-12)

First stable release. No change of the checks; needs `filter_testlab` 1.0.0.

## 0.8.0 (2026-12-12)

- New checks `bug_report`, `test_plan`, `pyramid` and `cards`: the student fills in a form, graded on the server without a
  runner; the mark is the share of the right fields, and the answers stay on the server.
- The report of a document says what is wrong with every field.
- Needs `filter_testlab` 0.8.0.

## 0.7.0 (2026-12-12)

- New check `load_find`: the student writes performance tests of a simulated server; graded on the CodeLab runner as
  `jest_suite`, with the model of the server in `src/system.js` and its mutants.
- Needs `filter_testlab` 0.7.0.

## 0.6.0 (2026-12-12)

- New check `web_test`: the student writes tests of a simulated web application; graded on the CodeLab runner as `jest_suite`,
  with the model of the application in `src/app.js` and its mutants.
- Needs `filter_testlab` 0.6.0.

## 0.5.0 (2026-12-11)

- New check `api_test`: the student writes tests of a simulated web service; graded on the CodeLab runner as `jest_suite`,
  with the model of the service in `src/service.js` and its mutants.
- Needs `filter_testlab` 0.5.0.

## 0.4.0 (2026-12-11)

- New check `coverage`: test cases that cover a TL program, graded in PHP without a runner.
- `jest_suite` can ask for a share of the branches to be covered (`task.minBranchCoverage`); the report shows the
  coverage of the files under `src/`.
- The report of `mutation_kill` shows the mutation score and the equivalent mutants.
- Needs `filter_testlab` 0.4.0.

## 0.3.0 (2026-12-11)

- Four checks of test design: `design_bva`, `design_table`, `design_pairwise` and `mutation_kill`. They are graded in
  PHP, without a runner.
- The PHP twin of TL, of the mutant generator and of the grading, tested with the vectors of `filter_testlab`.

## 0.2.0 (2026-12-11)

The first checks.

- `jest_suite`: the student writes the tests; they must pass on the correct code and its equivalent variants and fail
  on the mutants.
- `jest_impl`: the student writes the code; the tests of the teacher, some of them hidden, give the mark.
- Grading on a CodeLab runner (settings of its own, filled from tiny_codelab when it is there). Without a runner the
  teacher grades.

## 0.1.0 (2026-12-11)

First version, the skeleton of the plugin: the PHP twins of the format and of the integer arithmetic and random generator. No check yet, so the type is not offered when a question is added.
