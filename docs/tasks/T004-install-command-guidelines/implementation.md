# T004 Implementation

| Field | Value |
| --- | --- |
| Date | 2026-12-06 |
| Branch | feature/laravel-bridge |
| Base commit | abcb6d1 |
| Group | none |
| Result | All local verification steps pass on Laravel 12 and 13; the CI jobs (T004-AC19) have not run, since the repository has no remote |

## Summary

- `src/InstallCommand.php`: `password-policy:install` asks the questions of step 2 with Prompts `confirm()` and `select()`, then copies the package's config with each answered line replaced, publishes the history migration unless one is already there, loads the written config, prints the save line, runs `password-policy:check` and exits with its code, and prints the Boost line when `laravel/boost` isn't installed.
- `resources/boost/guidelines/core.blade.php`: P002-R24's ten rules, word for word.
- The `password-policy-extending` skill (P002-R25) moved to T005 (T004-Q6), recorded there as a Draft.
- README sections "Install command" and "AI agents".

## Files changed

| Path | Change |
| --- | --- |
| `src/InstallCommand.php`, `resources/boost/guidelines/core.blade.php` | added |
| `src/PasswordPolicyServiceProvider.php` | changed: `InstallCommand` in `commands()` |
| `composer.json` | changed: `laravel/prompts` `^0.3` |
| `tests/Feature/InstallCommandTest.php`, `tests/Feature/BoostFilesTest.php` | added |
| `README.md` | changed: sections "Install command" and "AI agents" |
| `docs/tasks/T005-extending-skill/task.md` | added: the skill held as its own task (T004-Q6) |

## Acceptance criteria and stated behaviour → tests

| Criterion | Tests | Result |
| --- | --- | --- |
| T004-AC1 | `writes the preselected answers with --no-interaction`, `preselects the same answers when the user presses Enter` | Pass |
| T004-Q1 (each replaced line once) | `finds each replaced line once in the package config` (9 lines) | Pass |
| T004-AC2, T004-AC12 | `writes every answer, asking only choices`: every question named, any other question fails the test | Pass |
| T004-AC3 | `skips the outage question when the breach check is off` | Pass |
| T004-AC4 | `asks for the algorithm only with a custom driver`; the bcrypt case in `writes every answer, asking only choices`; "I don't know" preselected in `stops on "I don't know"…` (preselected answer) | Pass |
| T004-AC5 | `stops on "I don't know", or with a custom driver and --no-interaction` | Pass |
| T004-AC6 | `preselects the same answers when the user presses Enter` (second run), `asks before overwriting a published config` (no, yes), `stops with --no-interaction when the config is published` | Pass |
| T004-AC7 | `turns history off, skips the count, the migration and the save line` | Pass |
| T004-AC8 | `publishes no second migration` | Pass |
| T004-AC9 | `leaves the live check off by default` | Pass |
| T004-AC10 | `refuses the app words in the rule and the live check`, `keeps context_words empty on no`, `builds the app words from the name and the URL's host` | Pass |
| T004-AC11 | `builds the app words…` (neither: not asked) | Pass |
| T004-AC13 | `ends with the save line, then the check command's output with one composition warning` | Pass |
| T004-AC14 | `exits with the check command's code` | Pass |
| T004-AC15 | `prints the Boost line only without Laravel Boost` (not installed, installed); printed last, after the check command's output (review round 1) | Pass |
| T004-AC16 | `holds the ten rules of P002-R24 word for word` (BoostFilesTest; the rules read from the PRD) | Pass |
| T004-AC17 | Moved to T005 (T004-Q6) | — |
| T004-AC18 | Manual check by the reviewer: `README.md` "Install command", "AI agents" | Not run (reviewer's check) |
| T004-AC19 | CI | Not run: no remote |

## Verification

| Step | Check | Command | Result | Time |
| --- | --- | --- | --- | --- |
| 6–7 | Tests, SQLite | `vendor/bin/pest`, run twice | Pass both: 149 passed, 1 skipped (the MySQL lock test), 374 assertions (Laravel 12.75.0, PHP 8.5). Review round 1: 149 passed, 1 skipped, 376 assertions | 2 s |
| 6–7 | Laravel 13 (throwaway copy, step 3 of T001's "Throwaway copy") | `vendor/bin/pest`; `vendor/bin/phpstan analyse` | Pass: 149 passed, 1 skipped, 325 assertions (13.45.0); no errors. The first run failed one test: Laravel 13 compares a keyed select's options with integer keys, so the test helper `choices()` keeps the keys as they are | — |
| 6–7 | MySQL | — | Not run: the task adds no query or schema | — |
| 5 | Static analysis | `vendor/bin/phpstan analyse` | Pass: no errors (level max) | — |
| 2 | Manifest | `composer validate --strict` | Pass. The workflow file is unchanged | — |
| — | Files left behind | `ls` of Testbench's `config` and `database/migrations` after the suite | None | — |

## Tests fail without the code

All in a throwaway copy at `~/.cache/agent-runs/t004-breaks` (deleted). Each break ran only the tests tagged with its criterion.

| Rule or outcome | Break | Tests run | Failure |
| --- | --- | --- | --- |
| T004-AC1 `typed` preselected | `--no-interaction` answer `unknown` | `T004-AC1` | 1 failed |
| T004-AC1 migration | publish removed | `T004-AC1` | 1 failed |
| T004-AC1 no translations | translations published too | `T004-AC1` | 1 failed |
| T004-AC2 outage | answer not written | `T004-AC2` | 1 failed |
| T004-AC2 `hashed_form` | `typed` always written | `T004-AC2` | 1 failed |
| T004-AC2 `history_limit` | answer not written | `T004-AC2` | 1 failed |
| T004-AC2 live check | `enabled` not written | `T004-AC2` | 1 failed |
| T004-AC2 `per_minute` | answer not written | `T004-AC2` | 1 failed |
| T004-AC3 outage skipped | outage asked with the breach check off | `T004-AC3` | 1 failed. The first version of the test answered through console input, took the extra question's preselected answer and passed; it now names every question |
| T004-AC3 breach off written | `enabled` not written | `T004-AC3` | 1 failed |
| T004-AC4 bcrypt not asked | algorithm asked for every driver | `T004-AC2`, `T004-AC4` | 1 failed |
| T004-AC4 algorithm written | answer not written | `T004-AC4` | 1 failed |
| T004-AC4 "I don't know" preselected | `bcrypt` preselected | `T004-AC4` | 1 failed |
| T004-AC5 "I don't know" stops | stop removed | `T004-AC5` | 2 failed |
| T004-AC5 `--no-interaction` stops | `--no-interaction` answers `bcrypt` | `T004-AC5` | 1 failed |
| T004-AC6 asked | overwrite question skipped | `T004-AC6` | 2 failed |
| T004-AC6 No preselected | Yes preselected | `T004-AC6` | 1 failed |
| T004-AC6 `--no-interaction` stops | `--no-interaction` overwrites | `T004-AC6` | 1 failed |
| T004-AC7 count skipped | count asked with history off | `T004-AC7` | 1 failed. Same first-version fix as AC3 |
| T004-AC7 `history` written | answer not written | `T004-AC7` | 1 failed |
| T004-AC7 no migration | published on no | `T004-AC7` | 1 failed |
| T004-AC7 no save line | save line always printed | `T004-AC7` | 1 failed |
| T004-AC8 one migration | existing-migration check removed | `T004-AC8` | 1 failed. It passed once in a batch run; the test now also checks the run reached the save line |
| T004-AC9 live check off | `--no-interaction` answers yes | `T004-AC9` | 1 failed |
| T004-AC10 `www.` removed | host kept as is | `T004-AC10` | 2 failed |
| T004-AC10 words written | `context_words` not written | `T004-AC10` | 2 failed |
| T004-AC10 equal words once | `array_unique` removed | `T004-AC10` | 1 failed |
| T004-AC11 not asked | asked with no words | `T004-AC11` | 1 failed |
| T004-AC12 no typed text | a `text()` question added | `T004-AC12` | 1 failed |
| T004-AC13 save line first | check command not run | `T004-AC13` | 1 failed |
| T004-AC14 check's code | exit 0 always | `T004-AC14` | 1 failed |
| T004-AC14 written config checked | written config not loaded before the check | `T004-AC14` | 1 failed |
| T004-AC15 line without Boost | line always printed | `T004-AC15` | 1 failed (installed) |
| T004-AC15 no line with Boost | line never printed | `T004-AC15` | 1 failed (not installed) |
| T004-AC16 word for word | rule 7 reworded | `T004-AC16` | 1 failed |
| Round 1, finding 1: Boost line last | Boost block moved before `password-policy:check` | `T004-AC15` | 1 failed (not installed) |

After `choices()` changed for Laravel 13, the rows whose tests use it (AC2, AC3, AC4, AC7, AC10 equal words, AC11, AC12) ran again: all failed as before.

## Exercising the change

The tests run the command through the console kernel with real input (each line answers the next question, an empty line takes the preselected answer), and through `PendingCommand` with every question named.

## Commands stopped at their limit

- None.

## Provisional picks

- None.

## Deviations from the plan

- None. T004-Q6 (answered during implementation) moved the skill and T004-AC17 to T005.

## Choices the code makes

- Under `--no-interaction` the command takes each preselected answer itself instead of calling Prompts: in tests, Prompts stays interactive whatever the input says (`vendor/laravel/framework/src/Illuminate/Console/Concerns/ConfiguresPrompts.php:32`).
- On no to overwriting, the command prints "Nothing changed." (step 1 states the meaning, not the words).
- The hashed-form choices read "typed: as the user typed them, as Laravel does", "nfc", "unknown: both forms" (step 2.4).
- `Composer\InstalledVersions` comes with Composer's runtime, which `laravel/framework` requires (`composer-runtime-api`); `composer.json` doesn't list it.

## Throwaway copy

As T001's "Throwaway copy".

## Review fixes, round 1

| # | Finding | What was done |
| --- | --- | --- |
| 1 | Major: no test that the Boost line is printed last | The AC15 test's "not installed" case checks the output ends with the Boost line, after "Every blocklist loaded."; a break moving the line before the check fails it |
| 2 | Nit: unused `$code` in the AC8 test | Removed |

Laravel 13 and MySQL not re-run: the round changes two tests only.
