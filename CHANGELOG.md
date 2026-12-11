# Changelog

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
