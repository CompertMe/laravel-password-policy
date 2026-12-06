# T003 Implementation

| Field | Value |
| --- | --- |
| Date | 2026-12-06 |
| Branch | feature/laravel-bridge |
| Base commit | 06039ba |
| Group | none |
| Result | All local verification steps pass, MySQL and Laravel 13 included; the CI jobs (T003-AC14) have not run, since the repository has no remote |

## Summary

- `src/LiveCheckController.php`: validates `password` and `words`, adds the logged-in user's `passwordPolicyWords()`, runs `checkQuick()`, and answers `passed` and `violations` (code, params, message).
- `routes/live-check.php`: `POST password-policy/check` (`password-policy.check`) on `web` and `throttle:password-policy`, loaded only while `live_check.enabled` is true.
- `src/PasswordPolicyServiceProvider.php`: the `password-policy` rate limiter (`per_minute` per IP), the route file, and the command.
- `src/CheckCommand.php`: `password-policy:check` builds the policy, runs `warmUp()`, prints the diagnostics, then checks Laravel's default password rule for composition rules.
- `src/ViolationMessage.php`: the locale chain moved from `PasswordPolicyRule::message()` unchanged, shared by the rule and the route.
- `config/password-policy.php` group `live_check`; README sections "Live check" and "Check command".

## Files changed

| Path | Change |
| --- | --- |
| `src/LiveCheckController.php`, `src/CheckCommand.php`, `src/ViolationMessage.php`, `routes/live-check.php` | added |
| `src/PasswordPolicyRule.php` | changed: `message()` calls `ViolationMessage::for()` |
| `src/PolicyFactory.php` | changed: `live_check` kept out of `fromArray()`; `liveCheckEnabled()`, `liveCheckPerMinute()` |
| `src/PasswordPolicyServiceProvider.php` | changed: rate limiter, `loadRoutesFrom()`, `commands()`; while the route is on, `ConvertEmptyStringsToNull` skips it (review round 1) |
| `config/password-policy.php` | changed: `live_check` group (`enabled` false, `per_minute` 30) |
| `composer.json` | changed: `illuminate/console` and `illuminate/routing` `^12.0\|^13.0` |
| `tests/TestCase.php` | changed: `app.key` set, which the `web` middleware group needs (test setup) |
| `tests/Pest.php` | changed: helper `enableLiveCheck()` (sets the config and boots the provider again; deviation 2) |
| `tests/Feature/LiveCheckTest.php`, `tests/Feature/CheckCommandTest.php` | added |
| `README.md` | changed: sections "Live check" and "Check command" |

## Acceptance criteria and stated behaviour → tests

| Criterion | Tests | Result |
| --- | --- | --- |
| T003-AC1 | `has no route with the published config` (LiveCheckTest) | Pass |
| T003-AC2 | `answers a guest with codes, params and the sentence` (`en`, `ar`) | Pass |
| T003-AC3 | `runs the quick check only: no breach check, no hashes` | Pass |
| T003-AC4 | `checks against the request's words` | Pass |
| T003-AC5 | `adds the logged-in user's words to the request's` (user's word, request's word) | Pass |
| T003-AC6 | `refuses a request it can't check` (no password, password null, password an array, words holding a number, words not a list), `checks an empty password`, `checks a request with an empty word` | Pass |
| Step 5: configuration errors not caught | `lets a configuration error reach the app` | Pass |
| Step 6, T003-Q5 item 8: no breach call from the command | `never calls the breach API` (CheckCommandTest) | Pass |
| T003-AC7 | `limits each IP to per_minute requests a minute` (429, `Retry-After`, another IP 200), `allows 30 requests a minute with the published limit` | Pass |
| T003-AC8 | `names a live_check.enabled of the wrong type at boot`, `names a wrong per_minute on the first request` (`0`, `'many'`) | Pass |
| T003-AC9 | `prints the diagnostics and loads the blocklists`, `exits 0 with an Error diagnostic` (CheckCommandTest) | Pass |
| T003-AC10 | `exits 1 on a configuration error` (blank-line blocklist, unknown key, unknown driver) | Pass |
| T003-AC11 | `warns about composition rules in Laravel's default rule` | Pass |
| T003-AC12 | `says composition rules are checked only in production when the default rule is empty here`, `prints no composition line without one` (no callback, `min(12)->uncompromised()`) | Pass |
| T003-AC13 | Manual check by the reviewer: `README.md` "Live check", "Check command" | Not run (reviewer's check) |
| T003-AC14 | CI | Not run: no remote |

## Verification

| Step | Check | Command | Result | Time |
| --- | --- | --- | --- | --- |
| 6–7 | Tests, SQLite | `vendor/bin/pest` | Pass: 116 passed, 1 skipped (the MySQL lock test), 233 assertions (Laravel 12.75.0, PHP 8.5), review round 1 | 1.7 s |
| 6–7 | Whole suite, MySQL 8.0 (throwaway server, port 3307) | `DB_CONNECTION=mysql DB_PORT=3307 … vendor/bin/pest`, run three times on one database | Pass every run: 112 passed, 1 skipped (the SQLite trigger test). Not re-run in review round 1: the round changes no query or schema | 8 s each |
| 6–7 | Laravel 13 (throwaway copy, step 3 of T001's "Throwaway copy") | `vendor/bin/pest`; `vendor/bin/phpstan analyse` | Pass: 116 passed, 1 skipped, 217 assertions (13.45.0); no errors, review round 1. `Password::$defaultCallback` is `public static` in 12.75.0 and 13.45.0 | — |
| 5 | Static analysis | `vendor/bin/phpstan analyse` | Pass: no errors (level max), review round 1 | — |
| 2 | Manifest | `composer validate --strict` | Pass. The workflow file is unchanged, so `yaml-lint` was not run | — |

## Tests fail without the code

All in throwaway copies at `~/.cache/agent-runs/t003-breaks` and, for review round 1, `~/.cache/agent-runs/t003-r1` (both deleted). Each break ran only the tests tagged with its criterion.

| Rule or outcome | Break | Tests run | Failure |
| --- | --- | --- | --- |
| T003-AC1 route off by default | route file loaded whatever `enabled` says | `T003-AC1` | 1 failed |
| T003-AC2 passed | `passed` always true | `T003-AC2` | 2 failed (`en`, `ar`) |
| T003-AC2 params | `params` empty | `T003-AC2` | 2 failed |
| T003-AC2 sentence | `message` is the code | `T003-AC2` | 2 failed |
| T003-AC3 quick check | `checkQuick()` → `check()` | `T003-AC3` | 1 failed |
| T003-AC4 request's words | request's words dropped | `T003-AC4` | 1 failed |
| T003-AC5 user's words | user's words not added | `T003-AC5` | 2 failed |
| T003-AC5 both lists | request's words replaced by the user's | `T003-AC5` | 1 failed (request's word) |
| T003-AC6 password present | `present` removed | `T003-AC6` | 1 failed (no password) |
| T003-AC6 password a string | `string` removed | `T003-AC6` | 1 failed (password an array) |
| T003-AC6 words strings | `words.*` rule removed | `T003-AC6` | 1 failed (words holding a number) |
| T003-AC6 empty password | `nullable` → `required` | `T003-AC6` | 1 failed (`checks an empty password`) |
| T003-AC7 throttle | `throttle:password-policy` removed from the route | `T003-AC7` | 2 failed |
| T003-AC7 per IP | limiter keyed by a constant | `T003-AC7` | 1 failed (another IP) |
| T003-AC7 `per_minute` | `Limit::perMinute(30)` | `T003-AC7` | 1 failed |
| T003-AC8 `enabled` type | `(bool)` cast instead of `bool()` | `T003-AC8` | 1 failed |
| T003-AC8 `per_minute` type | `is_int` check dropped | `T003-AC8` | 1 failed (`'many'`) |
| T003-AC8 `per_minute` at least 1 | `< 1` check dropped | `T003-AC8` | 1 failed (`0`) |
| T003-AC9 blocklist line | "Every blocklist loaded." not printed | `T003-AC9` | 1 failed |
| T003-AC9 warning printed | Warning diagnostics not printed | `T003-AC9` | 1 failed |
| T003-AC9 error printed | Error diagnostics not printed | `T003-AC9` | 1 failed |
| T003-AC9 exit 0 with an Error diagnostic | exit 1 when any diagnostic is an Error | `T003-AC9` | 1 failed: 1 does not match 0. The first version of this break checked only the first diagnostic (a Warning) and passed; it was redone |
| T003-AC10 blocklists loaded | `warmUp()` removed | `T003-AC10` | 1 failed (blank-line blocklist) |
| T003-AC10 exit 1 | `FAILURE` → `SUCCESS` in the catch | `T003-AC10` | 3 failed |
| T003-AC10 error printed | error line removed from the catch | `T003-AC10` | 3 failed |
| T003-AC11 `symbols` | `symbols` left out of the composition names | `T003-AC11` | 1 failed |
| T003-AC11 warning | composition warning never printed | `T003-AC11` | 1 failed |
| T003-AC12 production line | production line not printed | `T003-AC12` | 1 failed |
| T003-AC12 no line without composition | composition line printed with no names found | `T003-AC12` | 1 failed (`min(12)->uncompromised()`) |
| Round 1, finding 1: empty strings kept | `ConvertEmptyStringsToNull::skipWhen()` removed | `T003-AC6` | 2 failed: `checks an empty password`, `checks a request with an empty word` (422) |
| Round 1, finding 4: null password refused | `nullable` added back to `password` | `T003-AC6` | 1 failed: dataset `password null` |
| Round 1, finding 2: configuration errors reach the app | `checkQuick()` wrapped in a catch that answers 200 | `T003 step 5` | 1 failed: exception not thrown |
| Round 1, finding 3: no breach call | `$policy->check(...)` after `warmUp()` | `T003-Q5 item 8` | 1 failed (fake range, stray requests prevented) |

## Exercising the change

Not applicable: a library with no runnable app. The feature tests send real HTTP requests through Laravel's kernel (`web` middleware, CSRF exempt in tests, `ThrottleRequests`) and run the command through Artisan.

## Commands stopped at their limit

- None.

## Provisional picks

- None.

## Deviations from the plan

1. How step 7 says the command reads `Password`'s protected static `$defaultCallback` with reflection. The property is `public static` in Laravel 12.75.0 and 13.45.0 (`vendor/laravel/framework/src/Illuminate/Validation/Rules/Password.php:126`), so the command reads `Password::$defaultCallback` directly. Same behaviour (T003-Q3 answer A). Approved by CompertMe on 2026-12-06: "Approve, run the review".
2. Test plan says the live check tests set `live_check` in `defineEnvironment()` before boot. The tests call `enableLiveCheck()`, which sets the config and boots the provider again: a Pest test can't pass its own settings to `defineEnvironment()`, and AC7 and AC8 need different settings per test. Review round 1, finding 5 offered recording it or moving the config. CompertMe answered "Fix all of them" on 2026-12-06; the config can't move without one TestCase class per setting, so it is recorded here.

## Choices the code makes

- A `words` entry that isn't a string is refused by validation (422), so the `is_string` filter in the controller only narrows the type for PHPStan.
- On the route, `ConvertEmptyStringsToNull` is skipped, so `""` stays a string: an empty password is checked (`too_short`), an empty word is kept, and only a `null` password gets 422, as the Interfaces say. `TrimStrings` still runs, as on the form's submit. The skip is registered only while `live_check.enabled` is true.
- A `$defaultCallback` that is not a closure (a rule object passed to `Password::defaults()`) is read as the rule itself, as `Password::default()` does (`Password.php:168-170`).
- The rate limiter is registered whatever `enabled` says; `liveCheckPerMinute()` runs only when the limiter is used, so a wrong `per_minute` throws on the first request (T003-AC8).

## Throwaway copy

As T001's "Throwaway copy", plus a MySQL 8.0 server started from Homebrew's `mysqld` with `--initialize-insecure` and a data folder in the session scratchpad, port 3307, stopped and deleted afterwards.

## Review fixes, round 1

| # | Finding | What was done |
| --- | --- | --- |
| 1 | Major: an empty word gets 422 | `ConvertEmptyStringsToNull` skips the route, so `""` reaches validation as a string; test `checks a request with an empty word` |
| 2 | Major: no test for configuration errors in the route | Test `lets a configuration error reach the app` (unknown key, `withoutExceptionHandling()`) |
| 3 | Major: no test for no breach call from the command | Test `never calls the breach API` (`fakeRange()`, then `Http::assertNothingSent()`) |
| 4 | Minor: a null password gets 200 | `nullable` removed from `password`; with finding 1's skip, `""` still gets 200 with `too_short` and `null` gets 422; dataset `password null` |
| 5 | Minor: `enableLiveCheck()` not recorded | Recorded as deviation 2 |
| 6 | Nit: temp blocklist file left behind | The dataset returns the file and the test deletes it in `finally`; 19 files left by earlier runs deleted |
