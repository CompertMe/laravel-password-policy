# T001 Review

## Round 1 (2026-12-06)

Verdict: Changes Requested

Reviewed every file the task added or changed since f073a30 (all uncommitted or untracked), against T001, P001 and P003, and core TDR-001 and TDR-009. The package works and every check passes on Laravel 12 and 13, but a `hash_algorithm` of the wrong type is silently read as bcrypt instead of failing, and four behaviours the task states have no test that fails when they break.

Reviewer: subagent, independent of the implementing session

### Checks run

| Check | Command | Result |
| --- | --- | --- |
| Tests | `vendor/bin/pest` | Pass: 53 passed, 80 assertions (Laravel 12.75.0, PHP 8.5) |
| Static analysis | `vendor/bin/phpstan analyse --memory-limit=1G` | Pass: no errors (level max, `src`, `config`) |
| Manifest | `composer validate --strict` | Pass: valid |
| Tests and static analysis, Laravel 13 | In the throwaway copy, with the implementation record's "Throwaway copy" step 3: `vendor/bin/pest`, `vendor/bin/phpstan analyse` | Pass: 53 passed, 80 assertions (Laravel 13.45.0); no errors |
| T001-AC16 | Manual check: read `README.md` | Pass: starter-kit step at `README.md:73-79`, 15 as the minimum and the 8-character line at `README.md:32-34` |
| T001-AC2, T001-AC18 | CI matrix and PHPStan job | Not run: the repository has no remote. The local runs above are the closest equivalent; the lowest-dependencies job wasn't reproduced |
| E3 re-run | Implementation record row T001-AC6: `timeout` option removed from `LaravelHttpClient::sendRequest()` in the copy | Reproduced: "Failed asserting that null is identical to 2." |

### Findings

| # | Severity | File:line | Rule | Finding | Fix |
| --- | --- | --- | --- | --- | --- |
| 1 | Major | `src/PolicyFactory.php:37` | B1, B5; P001-R3 ("the core's names, defaults and errors"), T001 step 5 | A `hash_algorithm` that isn't a string (for example `1`) is passed as `null`, so the core applies `PASSWORD_DEFAULT` (bcrypt) and the check runs with a 72-byte limit. The core's `fromArray()` throws "hash_algorithm must be a string such as 'bcrypt', int given." for the same value (core `src/PasswordPolicy.php:175-177`). Confirmed in the copy: with `hash_algorithm` 1 and driver `argon2id`, a 73-byte password gets `too_many_bytes`. Major, not Blocker: P001-R3 exempts how `hash_algorithm` is found, so whether its type error is in scope of the rule is open; the code still decides an input the task doesn't cover | Throw `InvalidConfiguration` naming `password-policy.hash_algorithm` for a non-string value, and add it to the T001-AC20 dataset in `tests/Feature/ConfigTest.php` |
| 2 | Major | `src/PasswordPolicyRule.php:70-77` | E2; T001-Q18 (answer A: the missing-hashes error comes before the config error) | No test covers the order. Moving `PolicyFactory::policy()` above the hashes guard in the copy leaves all 53 tests passing | Add a test with `history` true, `for(['Mona'])` without hashes and a broken config (for example `min_lenght`), expecting the missing-hashes message |
| 3 | Major | `src/PasswordPolicyRule.php:100` | E2; T001 step 9, P001-R13, T001-Q9 | The fallback-locale step of the locale chain has no test: removing line 100 in the copy leaves all 53 tests passing (the `fr`/`fr` test ends on `en` either way) | Add a test with app locale `de` and fallback locale `ar`, expecting the Arabic sentence |
| 4 | Major | `src/PolicyFactory.php:90` | E2; T001 step 2, P003-R3 | Only `on_unavailable` null is tested. Replacing the `allow`/`reject` check with `=== null` in the copy leaves all 53 tests passing, while a value such as `'maybe'` then throws `ValueError` instead of `InvalidConfiguration` naming the key | Add a dataset case `on_unavailable` `'maybe'` to the T001-AC5 test in `tests/Feature/BreachCheckTest.php` |
| 5 | Major | `src/PolicyFactory.php:123-125` | E2; T001 step 11, T001-Q17 | The integer booleans `1` and `0` have no test: replacing the condition with `false` in the copy leaves all 53 tests passing, and `0` then throws instead of turning the setting off | Add `0` (and `1`) cases to `reads booleans the way the core does` in `tests/Feature/ConfigTest.php` |
| 6 | Minor | `README.md:75-78` | D (docs match the rules); P001-R7, P001-R36, `README.md:57` | The starter-kit step says to use the rule for registration, password reset and password update, but its one snippet passes `[]` as hashes and reads `$request->name`: copied into a password update, it skips the history check while `history` is on, and a reset request has no `name` | Show the update form with `forUser($user, [$user->getAuthPassword()])` (or say the snippet is for registration only) |
| 7 | Minor | `phpunit.xml:2-6` | E6 | No `failOnRisky="true"`: a test with no assertions is reported as risky and the run still passes (seen with a probe test in the copy) | Add `failOnRisky="true"` to `<phpunit>` |
| 8 | Nit | `src/*.php:1` | D6; core convention | The core's source files start with `declare(strict_types=1);`; the bridge's don't | Add it to the five files in `src/` |

### Open points

- Findings 6 to 8 (Minor, Nit): nobody could be asked whether they're accepted; there is no "Optional findings" row in `docs/tasks/README.md`. CompertMe decides.
- Finding 1: whether P001-R3's exception for `hash_algorithm` also covers its type errors is CompertMe's call; the fix is the same either way.
- T001-AC2 and T001-AC18 stay unchecked until the repository has a remote and CI runs.

### Outside this task

- None.

### Checked and fine

- A Task: every file in the How table exists and does what it says; `tests/Unit/` and the `Unit` suite in `phpunit.xml` follow the Test plan's Unit level for T001-AC13; no extra features. The implementation record's counts (53 tests, 80 assertions), files and results match the runs above.
- B Behaviour: P001-R1 (provider registers nothing on hash, auth or the user model), P001-R3 (`fromArray()` gets every core key, unknown keys rejected), P003-R1 to R3 (published config: patterns on, breach check on, `allow`, timeout 2; missing outage choice named), P001-R6 (one `$fail()` per violation, in order), P001-R7, R8, R36 (private constructor, three factories, hashes guard), P001-R9 (`passwordPolicyWords()`), P001-R12 (both language files equal the core's, checked with `var_export` diff), P001-R31 and R32 (driver read per check, `hash_algorithm` and `max_bytes` precedence, unknown driver error text from T001-Q15). Non-string value gives `validation.string` without the policy. No shared state across requests beyond the per-process base policy T001-Q5 asks for.
- C Project rules: Conventions in `docs/tasks/README.md` (Pest with Testbench, PHPStan with Larastan, Actions matrix) hold; `@internal` on `PolicyFactory` and `LaravelHttpClient` follows core TDR-009; no `env()` in the config; CI workflow is new and named by the task (T001-Q11); no data changes. No project instruction file (CLAUDE.md, AGENTS.md) exists.
- D Code quality: names follow T001-Q12 and T001-Q13; `#[SensitiveParameter]` on the password and hashes; errors are thrown with the key named, none swallowed; no debug output or TODOs.
- E Tests: every criterion except T001-AC2, AC16 and AC18 has a feature or unit test at the planned level; the implementation record's T001-AC6 break reproduced; tests fake the API in `TestCase` and block stray requests, so no network; the base-policy cache is covered (removing it fails the T001-AC15 test).
- F Performance and data: no queries; blocklist files load once per process (T001-Q5).
- Laravel stack file (L1 to L17): no routes, models, queries, jobs or migrations in this task; no secrets in exception messages.
