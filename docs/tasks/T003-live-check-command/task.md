# T003 Live check and check command

| Field | Value |
| --- | --- |
| ID | T003 |
| Status | Done |
| Created | 2026-12-06 |
| Feature | [Laravel bridge](../roadmap-laravel-bridge.md) |
| Branch | feature/laravel-bridge |
| Depends on | T001 |
| PRDs | P002 (R2–R9), P001 (R8, R13) |
| TDRs | Core TDR-009 |
| Docs changed | — |

## What

An opt-in route that runs the core's quick check while the user types and answers with codes, params and translated messages, and the `password-policy:check` command that prints the policy's diagnostics, loads every blocklist and warns about composition rules. (P002-R2–R9)

- `POST /password-policy/check`, named `password-policy.check`, off by default, rate-limited per IP.
- `password-policy:check`.
- README: the live check, and the check command.

## Why

P002 asks for the live check and the check command (P002-R2–R9). The roadmap groups them in S3 (roadmap-laravel-bridge-Q9), and the install command (S4) runs the check command at its end (P002-R20).

## How

### Files

| Path | Change | Source |
| --- | --- | --- |
| `config/password-policy.php` | Group `live_check`: `enabled` `false`, `per_minute` `30` | (P002-R2, P002-R5, T003-Q1); follows the `breach_check` group (`config/password-policy.php:46-56`) |
| `src/PolicyFactory.php` | `live_check` left out of the keys passed to `fromArray()`; `liveCheckEnabled(): bool` read with `bool()`; `liveCheckPerMinute(): int` | (T003-Q5 item 3); `src/PolicyFactory.php:103-105` |
| `src/ViolationMessage.php` (new, `@internal`) | The sentence for a violation, moved from `PasswordPolicyRule::message()` unchanged | (P001-R13, T003-Q6) |
| `src/PasswordPolicyRule.php` | Uses `ViolationMessage` | (T003-Q6) |
| `src/LiveCheckController.php` (new, `@internal`) | The route's action | (P002-R2–R6, T003-Q6) |
| `routes/live-check.php` (new) | The route, registered only while `live_check.enabled` is true | (P002-R2, T003-Q1, T003-Q6) |
| `src/CheckCommand.php` (new) | `password-policy:check` | (P002-R8, P002-R9, T003-Q6) |
| `src/PasswordPolicyServiceProvider.php` | The rate limiter, `loadRoutesFrom()` for the route file, the command | (T003-Q1, T003-Q5 item 4) |
| `composer.json` | `illuminate/console` and `illuminate/routing` `^12.0\|^13.0` | follows T002 deviation 1 (`illuminate/database`) |
| `tests/Feature/LiveCheckTest.php`, `tests/Feature/CheckCommandTest.php` (new) | The tests in the Test plan | (roadmap-laravel-bridge-Q3) |
| `README.md` | Sections "Live check" and "Check command" | (P002-R7, P002-R8) |

### Data

None.

### Interfaces

**Route** `POST /password-policy/check`, name `password-policy.check`, middleware `web` and `throttle:password-policy` (T003-Q1, T003-Q5 item 4):

- Request: `password`, required to be present and a string; empty is checked as `''`. `words`, optional, an array of strings, no length or count limit of the bridge's own (T003-Q4, T003-Q5 item 1).
- `200`: `{"passed": bool, "violations": [{"code": string, "params": object, "message": string}]}`, the core's `Result::toArray()` with `message` added to each violation, whether the password passed or not (P002-R6, T003-Q5 item 2; core `src/Result.php:82-92`).
- `422`: Laravel's validation answer, when `password` is missing or not a string, or `words` isn't an array of strings (T003-Q5 item 1).
- `429`: Laravel's `ThrottleRequests` answer, with `Retry-After` (T003-Q2).
- `404`: while `live_check.enabled` is false (P002-R2, P001-Q24 item 4).

**Command** `password-policy:check` (P002-R8, P002-R9): exit `0`, or `1` when building or warming up the policy throws `InvalidConfiguration`. Output lines are in T003-Q6.

**Config** `live_check.enabled` (bool, read as the core reads booleans), `live_check.per_minute` (an integer of at least 1) (T003-Q1, T003-Q5 item 3).

### Steps and rules

1. **Registration.** The provider reads `liveCheckEnabled()` at boot; true loads `routes/live-check.php`, false registers nothing. A wrong type throws `InvalidConfiguration` naming `password-policy.live_check.enabled` (P002-R2, T003-Q5 item 3, T001 step 11).
2. **Rate limit.** A limiter named `password-policy` allows `liveCheckPerMinute()` requests a minute per `$request->ip()`. A `per_minute` that isn't an integer of at least 1 throws `InvalidConfiguration` naming `password-policy.live_check.per_minute` on the first request (P002-R5, T003-Q5 items 3 and 4).
3. **Check.** The controller validates the request, then runs `checkQuick()` on the policy from `PolicyFactory::policy()` with the request's `words`, plus `passwordPolicyWords()` of `$request->user()` (the default guard) when it implements `HasPasswordPolicyWords`; no hashes (P002-R4, T003-Q5 item 5; core `src/PasswordPolicy.php:841`).
4. **Answer.** Each violation's `message` comes from `ViolationMessage`, the same locale chain as the rule (P002-R6, P001-R13).
5. **Configuration errors** in the route are not caught (P001-R8).
6. **Command.** Builds the policy with `PolicyFactory::policy()` and runs `warmUp()`, which loads every blocklist; an `InvalidConfiguration` prints its message and exits `1`. Then prints each diagnostic, then the composition lines (step 7), and exits `0`, also with an Error diagnostic or a composition warning. It never calls the breach API (P002-R8, P002-R9, T003-Q5 items 7 and 8; core `src/PasswordPolicy.php:379-387`).
7. **Composition rules.** The command reads `Illuminate\Validation\Rules\Password`'s protected static `$defaultCallback` with reflection (T003-Q3):
   - none set: no line;
   - a callable that returns null in this environment: the production line;
   - a `Password` (returned by the callable, or set directly) whose `appliedRules()` has `mixedCase`, `letters`, `numbers` or `symbols` true: the composition warning, naming those found (T003-Q5 item 6);
   - a `Password` with none of them: no line;
   - any other rule: no line (T003-Q7 item 1).

### Out of scope

- The install command that runs this command at its end: S4 (P002-R20).
- Unchanged: the validation rule's behaviour and messages (`src/PasswordPolicyRule.php`), apart from where the message function lives.

## Acceptance criteria

- [x] **T003-AC1** Given the published config, when a client posts to `/password-policy/check`, then it gets 404. (P002-R2)
- [x] **T003-AC2** Given `live_check.enabled` true, when a guest posts `password` `short`, then it gets 200 with `passed` false and a `too_short` violation with params `{"min": 15}` and the English sentence; given the locale `ar`, the Arabic sentence. (P002-R2, P002-R3, P002-R6, P001-R13)
- [x] **T003-AC3** Given `live_check.enabled` true, when a guest posts a password that breaks no quick rule, then it gets 200 with `passed` true and no violations, even when the breach API reports it, and without hashes. (P002-R2, P002-R6)
- [x] **T003-AC4** Given `words` `["Mona"]`, when the password is built from it, then the answer has `context_word`. (P002-R4)
- [x] **T003-AC5** Given a logged-in user whose `passwordPolicyWords()` returns `["Mona"]`, when the request has no `words`, then the answer has `context_word`; with `words` `["Cairo"]` too, a password built from either word gets `context_word`. (P002-R4, T003-Q5 item 5)
- [x] **T003-AC6** Given `password` missing, `password` an array, or `words` holding a number, then the answer is 422; given `password` empty, the answer is 200 with `too_short`. (T003-Q5 item 1)
- [x] **T003-AC7** Given `per_minute` 2, when one IP sends a third request in a minute, then it gets 429 with `Retry-After`, and another IP gets 200; given the published config, the 31st request from one IP gets 429. (P002-R5, T003-Q2)
- [x] **T003-AC8** Given `live_check.enabled` `'yes'`, then the app's boot throws `InvalidConfiguration` naming `password-policy.live_check.enabled`; given `per_minute` `0` or `'many'`, then the first request throws `InvalidConfiguration` naming `password-policy.live_check.per_minute`. (T003-Q5 item 3)
- [x] **T003-AC9** Given the published config and `hashing.driver` `bcrypt`, when `password-policy:check` runs, then it prints the `byte_limit_below_nist_maximum` warning and "Every blocklist loaded.", and exits 0; given `max_length` 32, it also prints the `max_length_below_nist` error and still exits 0. (P002-R8, P002-R9, T003-Q5 item 7)
- [x] **T003-AC10** Given a blocklist file holding only blank lines, or an unknown config key, or an unknown hashing driver, when the command runs, then it prints the configuration error and exits 1. (P002-R8, P002-R9)
- [x] **T003-AC11** Given `Password::defaults()` returning a rule with `mixedCase()` and `symbols()`, when the command runs, then it prints the composition warning naming `mixedCase` and `symbols`, and exits 0. (P002-R8, T003-Q5 item 6)
- [x] **T003-AC12** Given `Password::defaults()` with a callback that returns null, then the command prints the production line; given no `Password::defaults()` call, or a rule with `min(12)` and `uncompromised()` only, then it prints neither line. (P002-R8, T003-Q3)
- [x] **T003-AC13** Given the README, then it says passing the live check is not final and the full check runs when the form is submitted, shows how to turn the route on and change the rate limit, and describes the check command. (P002-R7, P002-R8)
- [ ] **T003-AC14** Given CI, then the matrix, the MySQL job and PHPStan at level `max` pass. (roadmap-laravel-bridge-Q3)

## Test plan

| Criterion | Level | Test |
| --- | --- | --- |
| T003-AC1–AC8 | Feature (Testbench) | `LiveCheckTest`: `postJson()` with `live_check` set in `defineEnvironment()` before boot; AC5 with `actingAs()` a `HistoryUser` subclass returning `["Mona"]`; AC7 with `withServerVariables(['REMOTE_ADDR' => …])` and the cache-backed limiter; AC3 with `fakeRange()` reporting the password |
| T003-AC9–AC12 | Feature | `CheckCommandTest`: `artisan('password-policy:check')` with `expectsOutputToContain()` and `assertExitCode()`; `Password::defaults()` set in the test and reset afterwards |
| T003-AC13 | Manual check | The reviewer reads the README |
| T003-AC14 | CI | The matrix, the MySQL job and the PHPStan job |

## Open questions

### T003-Q1: What are the route's path, method, middleware and config keys?

- **A.** `POST /password-policy/check`, name `password-policy.check`, middleware `web` so the logged-in user's words are found (P002-R4); config `live_check.enabled` `false` and `live_check.per_minute` `30` **(Recommended)**
- **B.** The same on the `api` middleware group: no session, so the logged-in user is found only with Sanctum

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T003-Q2: What does a rate-limited request get?

- **A.** Laravel's default: 429 with `Retry-After` and `{"message": "Too Many Attempts."}`, from `ThrottleRequests` **(Recommended)**
- **B.** 429 with a translated body of the bridge's own

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T003-Q3: How does the command tell "Laravel's default rule is empty here" from "the app set no default rule"? Both give `Password::min(8)`.

- **A.** Read the registered callback with reflection: set and returning null here prints the production line; not set prints nothing **(Recommended)**
- **B.** From `appliedRules()` only: no composition outside production prints the production line, even when the app set no rule

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T003-Q4: Does the route cap the request's `words`?

- **A.** No cap of the bridge's own: an array of strings; the rate limit and PHP's request size limit it. A cap would be a product decision for a PRD **(Recommended)**
- **B.** A cap on count and length, through a PRD first

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T003-Q5: Eight more answers, proposed in a list

1. `password` must be present and a string; empty is checked as `''` and gets `too_short`. `words` is optional, an array of strings. A missing or non-string `password`, or a wrong `words`, gets Laravel's 422.
2. The answer is the core's JSON (`passed`, `violations` with `code` and `params`) with `message` in each violation, status 200 whether it passed or not.
3. `live_check.enabled` is read as the core reads booleans (T001-Q17) when the routes are registered; `live_check.per_minute` must be an integer of at least 1, else `InvalidConfiguration` naming the key on the first request.
4. A limiter named `password-policy`, keyed by `$request->ip()`; the route has `throttle:password-policy`.
5. The logged-in user's words come from `$request->user()` on the default guard, when it implements `HasPasswordPolicyWords`.
6. Composition means `mixedCase`, `letters`, `numbers` or `symbols` in `appliedRules()`; `min` and `uncompromised` don't count.
7. An Error diagnostic or a composition warning leaves the exit code 0: P002-R9 asks for non-zero on configuration errors only.
8. The command doesn't call the breach API (`warmUp()` doesn't).

**Answer:** All eight (agent's recommendation, accepted in a list), decided by CompertMe on 2026-12-06.

### T003-Q6: Chosen by the planner

- Classes `LiveCheckController`, `CheckCommand` and `ViolationMessage` (`@internal` for the first and last), and the route file `routes/live-check.php` loaded with `loadRoutesFrom()` (planner's choice, following T001's `LaravelHttpClient` and `PolicyFactory` names, and Laravel's package docs for `loadRoutesFrom()`).
- Command lines: each diagnostic as `[<code>] <message>`, warning style for Warning and error style for Error; "Every blocklist loaded." after `warmUp()`; a configuration error as its message in error style (planner's choice, following the core's `assertReady()` message form `[<code>] <message>`, core `src/PasswordPolicy.php:351`).
- Composition warning: "Laravel's default password rule (Password::defaults()) asks for composition rules: <names>. NIST SP 800-63B asks verifiers not to; use PasswordPolicyRule instead." (planner's choice, following P002-R8 and core `README.md:17`).
- Production line: "Laravel's default password rule is empty in this environment: composition rules are checked only where the app runs in production. Run this command there too." (planner's choice, following P002-R8).

All four confirmed by CompertMe on 2026-12-06.

### T003-Q7: Planner's assumptions

1. A `Password::defaults()` value that is another `Rule`, not `Password`, prints no composition line: its rules can't be read.

**Answer:** 1 (planner's assumption, confirmed), decided by CompertMe on 2026-12-06.

## Status log

| Date | Status | Note |
| --- | --- | --- |
| 2026-12-06 | Ready | Planned at 06039ba from roadmap sketch S3. Confirmed by CompertMe: 4 planner's choices and 1 planner's assumption shown, none changed. |
| 2026-12-06 | In Progress | Implementation started at base 06039ba on feature/laravel-bridge. Start gate passed: T001 Done; nothing changed since planning. |
| 2026-12-06 | In Review | Implemented; AC1–AC12 pass on SQLite, MySQL 8.0 and Laravel 13. AC13 is the reviewer's check, AC14 needs CI. Deviation 1 (no reflection) approved by CompertMe. |
| 2026-12-06 | Changes Requested | Review round 1: 0 Blocker, 3 Major, 2 Minor, 1 Nit |
| 2026-12-06 | In Review | Review round 1 fixed: 3 Major, 2 Minor, 1 Nit. 116 passed on Laravel 12 and 13. |
| 2026-12-06 | Done | Committed on feature/laravel-bridge, kept local (no remote). Review fixes round 1 not re-reviewed: CompertMe asked to commit without it. T003-AC13 passed the reviewer's check; T003-AC14 waits for CI. |
