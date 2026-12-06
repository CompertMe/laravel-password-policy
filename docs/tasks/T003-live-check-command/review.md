# T003 Review

## Round 1 (2026-12-06)

Verdict: Changes Requested

Reviewed every file changed since 06039ba (uncommitted and untracked), the task, the implementation record, P002 R2 to R9 and P001 R8 and R13. The route and the command do what the task says, and every local check passes. Three Majors remain: the route refuses an empty word with 422, so a form that sends a field the user hasn't filled yet gets no live check, and two stated behaviours (configuration errors not caught in the route, no breach call from the command) have no test that fails when they break.

Reviewer: subagent with no access to the implementation conversation, chosen by CompertMe

### Checks run

| Check | Command | Result |
| --- | --- | --- |
| Tests, SQLite | `vendor/bin/pest` | Pass: 112 passed, 1 skipped (the MySQL lock test), 226 assertions |
| Static analysis | `vendor/bin/phpstan analyse` | Pass: no errors |
| Manifest | `composer validate --strict` | Pass |
| MySQL, Laravel 13 | not re-run | The task changes no schema or query; the implementation record reports both passing, and no file changed since |
| Probes and breaks in a throwaway copy (`~/.cache/agent-runs/`, deleted) | `vendor/bin/pest` with a probe test and three breaks | See E below; the record's AC3 row reproduces; two new breaks pass every test (findings 2 and 3) |
| CI (T003-AC14) | not run | The repository has no remote |

### Findings

| # | Severity | File:line | Rule | Finding | Fix |
| --- | --- | --- | --- | --- | --- |
| 1 | Major | `src/LiveCheckController.php:27` | B1, B5, task Interfaces ("`words`, optional, an array of strings"), README "Live check" | Laravel's global `ConvertEmptyStringsToNull` turns an empty word into null, which `'words.*' => ['string']` refuses. Probe: `{"password": "quiet-harbor-lantern-91", "words": ["", "mona@example.com"]}` gets 422 "The words.0 field must be a string." `[""]` is an array of strings, so the Interfaces say 200. A registration form that sends its name and email fields as `words`, as the README shows, gets 422 on every keystroke until both are filled. | Make the rule `'words.*' => ['nullable', 'string']`; the `is_string` filter at line 30 already drops the nulls. Add an AC6 case: `words` `[""]` gets 200. |
| 2 | Major | `tests/Feature/LiveCheckTest.php` (no test; code at `src/LiveCheckController.php:40`) | E2, task step 5 ("Configuration errors in the route are not caught"), P001-R8 | No test runs the route with a policy config that can't build. Break: wrap line 40 in `try { … } catch (InvalidConfiguration) { return new JsonResponse(['passed' => true, 'violations' => []]); }`; the whole suite still passes (112 passed). The AC8 `per_minute` test covers the limiter, not the controller. | Add a test with the live check on and an unknown config key (for example `password-policy.min_lenght`), `withoutExceptionHandling()`, expecting `InvalidConfiguration` naming the key. |
| 3 | Major | `tests/Feature/CheckCommandTest.php` (no test; code at `src/CheckCommand.php:24-25`) | E2, task step 6 ("It never calls the breach API"), T003-Q5 item 8 | The published config has `breach_check.enabled` true, yet no command test fakes or watches HTTP. Break: `$policy->warmUp(); $policy->check('probe-password-for-breach');` at line 25; `CheckCommandTest` still passes (10 passed). | Add a test with the published config, `fakeRange(…)` (it calls `Http::preventStrayRequests()`), then `Http::assertNothingSent()` after the command exits 0. |
| 4 | Minor | `src/LiveCheckController.php:25` | B5, task Interfaces ("`422` … when `password` is missing or not a string") | `nullable` accepts a JSON `null` password: `{"password": null}` gets 200 with `too_short`, where the Interfaces say 422. It's needed for the empty case under `ConvertEmptyStringsToNull` (null and `''` are the same after it), but the choice isn't recorded or asked. | Ask CompertMe whether null counts as empty, and record the answer in the task (Interfaces) and under "Choices the code makes"; or skip `ConvertEmptyStringsToNull` for this route and keep `string`. |
| 5 | Minor | `tests/Pest.php:89-95` | A3, task Test plan ("`live_check` set in `defineEnvironment()` before boot") | `enableLiveCheck()` sets the config after boot and calls the provider's `boot()` a second time, so AC8's "the app's boot throws" is tested on a second provider boot, not the app's. Same test level; the record lists the helper under Files changed but not as a deviation. Minor, not Major: the level and the assertions are the planned ones, only the setup hook differs. | Record it as a deviation with CompertMe's approval, or set `live_check` in `defineEnvironment()` (for example with a test attribute or a subclass) as planned. |
| 6 | Nit | `tests/Feature/CheckCommandTest.php:40` | E4 | `tempnam()` leaves a file in the system temp folder on every run. | Delete it in the test (`afterEach` or `try`/`finally`). |

### Outside this task

- None.

### Open points

- Findings 4 to 6 are Minor or Nit, and the index has no "Optional findings" convention row: they are listed as optional; CompertMe decides whether each is fixed or accepted.
- T003-AC13 (manual check by the reviewer): done, see B. T003-AC14 stays open until CI runs on a remote.

### Checked and fine

- A Task: every file in How is built as listed; `tests/TestCase.php` (`app.key` for the `web` group) and `tests/Pest.php` are test setup; deviation 1 (reading the public `Password::$defaultCallback` instead of reflection) is approved by CompertMe and the property is `public static` in the installed Laravel 12 (`Password.php:126`). The record's files, deviation and test counts (112 passed, 1 skipped, 226 assertions) match. No extra features.
- B Behaviour: steps 1 to 4 and 6 to 7 hold: route loaded only while `liveCheckEnabled()` (read with the core's boolean rules) is true; limiter `password-policy` per `$request->ip()`, `per_minute` checked as an integer of at least 1 on first use; `checkQuick()` with the request's words plus the default guard user's `passwordPolicyWords()`; `message` from `ViolationMessage`, moved from the rule unchanged; command exits 1 only on `InvalidConfiguration` from building or `warmUp()`, prints `[<code>] <message>` per diagnostic in warning or error style, and the composition and production lines as worded in T003-Q6, with no line for another `Rule` (T003-Q7). T003-AC13: the README says passing the live check is not final and the full check runs on submit, shows `live_check.enabled` and `per_minute`, and describes the command and its exit codes.
- C Project rules: core TDR-009 (`LiveCheckController` and `ViolationMessage` are `@internal`); `live_check` kept out of `fromArray()`; `composer.json` adds `illuminate/console` and `illuminate/routing` as the How table says; no schema change; no change to CI, merge or review rules. No project instruction file exists in the repository.
- D Code quality: names follow T003-Q6; no dead code or debug output; input validated at the boundary; no raw SQL; `ViolationMessage` removes the duplication the route would otherwise need.
- E Tests: AC1 to AC12 each have tagged tests at the planned level. Record row AC3 (`checkQuick()` to `check()`) reproduces: 1 failed. The 429 test drives the real `ThrottleRequests` middleware with two IPs; the command tests reset `Password::$defaultCallback` after each test. `failOnRisky` is on. No existing test changed.
- F Performance and data: no queries; the limiter uses the app's cache store.
- Laravel: L1 guests may call the route by design (P002-R2, T003-Q1); L4 only validated input is used; L5 the route keeps CSRF on the `web` group and the README says to send the token; L6 the route is rate-limited (T003-AC7).
