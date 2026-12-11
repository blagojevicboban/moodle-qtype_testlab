# TestLab question type (qtype_testlab)

Quiz questions about software testing, checked on the server by running the same engine as
[filter_testlab](https://github.com/blagojevicboban/moodle-filter_testlab) in PHP.

**Status: 0.2.0 alpha.** Two checks of JavaScript unit testing:

| Check | The student writes | The mark |
|---|---|---|
| `jest_suite` | tests | share of your mutants the tests kill; no mark unless they pass on the correct code and its equivalent variants |
| `jest_impl` | code | share of your tests that pass; tests in `task.hidden` are not shown |

## Grading server

The tests run on a [CodeLab runner](https://github.com/blagojevicboban/codelab-runner) (language `javascript`, no
network). Set its address and secret in *Site administration > Plugins > Question types > TestLab*; when `tiny_codelab`
is installed they are filled from it. Without a runner students can still run the tests in the browser, and the teacher
grades. When the runner does not answer, the response is left for manual grading.

Needs `filter_testlab`. Moodle 4.5 to 5.3, 64-bit PHP 8.2 or later. Put the plugin in `question/type/testlab`.

License: GNU GPL v3 or later.
