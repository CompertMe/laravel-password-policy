# T004 Review

## Round 1 (2026-12-06)

Verdict: Changes Requested

Reviewed every file changed since abcb6d1 (uncommitted and untracked, including the T005 Draft), the task, the implementation record, P002 R1, R10 to R25 and P003 R4 and R5. The install command and the guidelines file do what the task says, and every local check passes. One Major remains: step 6 says the Boost line is printed last, and no test fails when it moves before the check command's output.

Reviewer: subagent with no access to the implementation conversation, chosen by CompertMe

### Checks run

| Check | Command | Result |
| --- | --- | --- |
| Tests, SQLite | `vendor/bin/pest` | Pass: 149 passed, 1 skipped (the MySQL lock test), 374 assertions |
| Static analysis | `vendor/bin/phpstan analyse` | Pass: no errors |
| Manifest | `composer validate --strict` | Pass |
| Testbench skeleton | `ls -la` of `config`, `database/migrations` and `lang` before and after the suite | Unchanged (only the folders' modification times) |
| MySQL, Laravel 13 | not re-run | The task adds no query or schema; the implementation record reports Laravel 13 passing |
| Breaks in a throwaway copy (`~/.cache/agent-runs/`, deleted) | `vendor/bin/pest` | Record row AC14 "written config not loaded" reproduces: 1 failed. Boost line moved before `password-policy:check`: 149 passed (finding 1) |
| CI (T004-AC19) | not run | The repository has no remote |

### Findings

| # | Severity | File:line | Rule | Finding | Fix |
| --- | --- | --- | --- | --- | --- |
| 1 | Major | `tests/Feature/InstallCommandTest.php:286-296` (code at `src/InstallCommand.php:106-110`) | E2, task step 6 ("print last"), P002-R23 | The AC15 test checks only that the Boost line is present or absent. Break: move the `isInstalled('laravel/boost')` block above `$this->call('password-policy:check')`; the whole suite still passes (149 passed). | In the "not installed" case, assert the Boost line comes after the check command's output, for example `strpos($output, BOOST_LINE)` greater than `strpos($output, 'Every blocklist loaded.')`, or that the trimmed output ends with the Boost line. |
| 2 | Nit | `tests/Feature/InstallCommandTest.php:214` | D4 | `$code` is destructured and never used. | Use `[, $output]`, or assert the exit code. |

### Outside this task

- None.

### Open points

- Finding 2 is a Nit, and the index has no "Optional findings" convention row: it is listed as optional; CompertMe decides whether it is fixed or accepted.
- T004-AC18 (manual check by the reviewer): done, see B. T004-AC19 stays open until CI runs on a remote.

### Checked and fine

- A Task: every file in How is built as listed; `InstallCommand` registered in `commands()`; `laravel/prompts` `^0.3` in `require` (T004-Q3 item 8). The roadmap rows and `docs/tasks/T005-extending-skill/task.md` are records of T004-Q6. No extra features. The record's files, test counts (149 passed, 1 skipped, 374 assertions) and "no deviations" match the code; its four "Choices the code makes" are within the steps (step 1 states the meaning of the no-overwrite line, not its words).
- B Behaviour: steps 1 to 6 hold. Questions and preselected answers follow P002-R11 to R18 as amended by P003-R4 (outage `allow`); `--no-interaction` takes each preselected answer and stops on a published config or a custom driver (P003-R5); nothing is written before the last answer (one `file_put_contents` at line 94); `strtr()` replaces each line once without rescanning, so the breach `enabled` value never touches the live check's line, and the T004-Q1 test checks each of the nine lines is in the package file once; the migration is skipped when one exists; the written file is loaded before the check runs; the exit code is the check command's. Step 7: Prompts exits on Ctrl+C (`vendor/laravel/prompts/src/Prompt.php:135-141`), and nothing is written before line 94. T004-AC18: the README's "Install command" lists every question, when it's asked and its preselected answer as the command does, and "AI agents" names the guidelines file; both match the code.
- C Project rules: core TDR-009 is not touched (no new public API beyond the command); P002-R1 and R22: only the config and the migration are written, the translations aren't (AC1 test). No schema change; no change to CI, merge or review rules. No project instruction file exists in the repository.
- D Code quality: names follow `CheckCommand`; `answer()` and `appWords()` each do one thing; no dead code or debug output; the written values come only from fixed choices or `var_export()` of the app's own config, so the generated PHP can't be injected into. PHPStan level max passes.
- E Tests: AC1 to AC16 each have tagged tests at the planned level; the `PendingCommand` tests name every question in order, so an unexpected question fails them (AC2, AC3, AC7, AC11, AC12). Record row AC14 reproduces. `fakeRange()` guards every run against real HTTP; `afterEach` removes the config and migrations and restores `InstalledVersions` and `Password::$defaultCallback`. AC16 reads the ten rules from the PRD and finds each, numbered, in the file. No existing test changed.
- F Performance and data: no queries.
- Laravel: L1 to L17 don't apply: no route, model, request, job, query, migration change or cache (a console command and a text file); L8 no secrets or personal data in the output. The guidelines file is at the path Boost reads for third-party packages (`resources/boost/guidelines/core.blade.php`) and holds no Blade directives.
