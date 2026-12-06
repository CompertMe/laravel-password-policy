# T004 Install command and AI-agent guidelines

| Field | Value |
| --- | --- |
| ID | T004 |
| Status | Done |
| Created | 2026-12-06 |
| Feature | [Laravel bridge](../roadmap-laravel-bridge.md) |
| Branch | feature/laravel-bridge |
| Depends on | T002, T003 |
| PRDs | P002 (R1, R10, R11, R13–R20, R22–R24), P003 (R4, R5) |
| TDRs | Core TDR-009 |
| Docs changed | — |

## What

`password-policy:install`, which asks the setup questions with choices only and writes the config and the history migration at the end, then runs `password-policy:check`; and the Laravel Boost guidelines file with the ten rules. (P002-R1, P002-R10–R24, P003-R4, P003-R5) The `password-policy-extending` skill moved to T005 (T004-Q6).

- `php artisan password-policy:install`.
- `resources/boost/guidelines/core.blade.php`.
- README: the install command, and AI agents.

## Why

P002 asks for an install command that asks the setup questions with choices only, and for AI-agent guidelines with one skill for Laravel Boost (P002-R10, P002-R24, P002-R25); P003 changes the breach-check defaults it offers (P003-R4, P003-R5). The roadmap groups them in S4, after the history migration (T002) and the check command it runs at its end (T003) (roadmap-laravel-bridge-Q9).

## How

### Files

| Path | Change | Source |
| --- | --- | --- |
| `src/InstallCommand.php` (new) | `password-policy:install` | (P002-R10–R23, P003-R4, P003-R5, T004-Q5) |
| `src/PasswordPolicyServiceProvider.php` | `InstallCommand` added to `commands()` | (`src/PasswordPolicyServiceProvider.php:39`) |
| `resources/boost/guidelines/core.blade.php` (new) | The ten rules of P002-R24, in English, word for word | (P002-R24, P002-Q7) |
| `composer.json` | `laravel/prompts` `^0.3` in `require` | (T004-Q3 item 8) |
| `tests/Feature/InstallCommandTest.php`, `tests/Feature/BoostFilesTest.php` (new) | The tests in the Test plan | (roadmap-laravel-bridge-Q3) |
| `README.md` | Sections "Install command" (after "Install") and "AI agents" | (T004-Q3 item 9) |

### Data

None. The command writes `config/password-policy.php` and, when chosen, publishes the history migration of T002 (`database/migrations/create_password_history_table.php`).

### Interfaces

**Command** `password-policy:install` (P002-Q13 item 1). Exit `0`, or `1` when stopped before the end, or the exit code of `password-policy:check` after the files are written (P002-R10, T004-Q3 items 1 and 4).

### Steps and rules

1. **Config already published.** When `config_path('password-policy.php')` exists, ask "Overwrite config/password-policy.php? Your changes in it are lost." (yes/no, No preselected). No: print that nothing changed and exit `1`. With `--no-interaction`: the same, without asking (P002-R11, P003-R5, T004-Q2, T004-Q3 item 1).
2. **Questions**, in this order, each with Laravel Prompts `select` or `confirm`, never `text`; nothing is written while they run (P002-R10, P002-R19):
   1. "Turn on the breach check (Have I Been Pwned)?", Yes preselected (P003-R4).
   2. On yes: "When the breach service can't answer:" `allow` or `reject`, `allow` preselected (P003-R4).
   3. Only when `hashing.driver` isn't `bcrypt`, `argon` or `argon2id`: "Which algorithm does your '<driver>' hashing driver use?" `bcrypt`, `argon2id`, `argon`, "I don't know", "I don't know" preselected. "I don't know" prints "Set hash_algorithm in config/password-policy.php, then run password-policy:install again." and exits `1` with nothing written. With `--no-interaction` the command stops the same way (P002-R13, P003-R5, T004-Q2; `src/PolicyFactory.php:25`).
   4. "How does your app hash passwords for history?" `typed` (as the user typed them, Laravel's way), `nfc`, `unknown` (both forms), `typed` preselected (P002-R14).
   5. "Use the password history table?", Yes preselected (P002-R15).
   6. On yes: "How many passwords are checked, the current one included?" `3`, `5`, `10`, `5` preselected (P002-R16).
   7. "Turn on the live check route?", No preselected (P002-R17).
   8. On yes: "Live-check requests a minute per IP address:" `15`, `30`, `60`, `30` preselected (P002-R17).
   9. App words, built from `app.name` and the host of `app.url` without a leading `www.`; a blank name or a missing host is left out, and two equal words are kept once; with neither, the question isn't asked. "Refuse passwords built from '<words>'?", Yes preselected (P002-R18, T004-Q3 item 5).
3. **`--no-interaction`.** Every question takes its preselected answer, so the breach check is on with `allow`; steps 1 and 2.3 stop the command as stated there (P003-R5).
4. **Write, at the end only.** Copy the package's `config/password-policy.php` to `config_path('password-policy.php')`, replacing only these lines of the package file, each found exactly once (T004-Q1):
   - `'hash_algorithm' => null,` → the chosen algorithm, only when step 2.3 asked;
   - `'history' => true,` → `false` on no to step 2.5; `'history_limit' => 5,` → the count;
   - `'hashed_form' => 'unknown',` → the answer to step 2.4;
   - `'context_words' => [],` → the app words on yes to step 2.9;
   - in `breach_check`, `'enabled' => true,` → `false` on no, and `'on_unavailable' => 'allow',` → the answer;
   - in `live_check`, `'enabled' => false,` → `true` on yes, and `'per_minute' => 30,` → the answer.

   Then, on yes to step 2.5, publish the history migration with the tag `password-policy-migrations`, unless `database/migrations` already holds a `*_create_password_history_table.php` (T004-Q3 item 3; `src/PasswordPolicyServiceProvider.php:49-51`). Nothing else in the app is written; the translations aren't published (P002-R1, P002-R22).
5. **Load and check.** Load the written file into the running config (`password-policy`), then print, on yes to step 2.5, "Call $user->rememberPassword() before you store a new password hash: see Password history in the package's README." Then run `password-policy:check` and show its output; the install command prints no composition warning of its own, and exits with the check command's exit code (P002-R20, T004-Q3 items 4 and 6; `README.md:111`).
6. **Laravel Boost.** When `Composer\InstalledVersions::isInstalled('laravel/boost')` is false, print last: "Install Laravel Boost (composer require laravel/boost --dev, then php artisan boost:install) to give AI agents this package's guidelines." (P002-R23, T004-Q3 item 2).
7. **Stopped by the user** (Ctrl+C) before step 4: nothing is written, exit non-zero (P002-R10).
8. **Boost guidelines.** `core.blade.php` holds the ten rules of P002-R24 as a numbered list under a heading, word for word (P002-R24).

### Out of scope

- Asking about blocklist files, settings stricter than NIST, the minimum length or a second factor (P002-R19).
- Moved to T005: the `password-policy-extending` skill (P002-R25), with a public way to add custom rules and blocklists (T004-Q6).
- Unchanged: `password-policy:check` (`src/CheckCommand.php`) and the published config's defaults (`config/password-policy.php`).

## Acceptance criteria

- [x] **T004-AC1** Given no published config and `--no-interaction`, when the command runs, then `config/password-policy.php` equals the package's file except `hashed_form` `typed` and `context_words` holding the app's name and domain, the breach check is on with `allow`, the migration is published, the translations aren't, and the command exits with the check command's code. (P002-R1, P002-R14, P002-R18, P002-R22, P003-R5)
- [x] **T004-AC2** Given every question answered through `expectsChoice()` and `expectsConfirmation()`, then each answer reaches its key: breach check on with `reject`, `hashed_form` `nfc`, `history_limit` `10`, live check on with `per_minute` `60`. (P002-R10, P002-R14, P002-R16, P002-R17, P003-R4)
- [x] **T004-AC3** Given no to the breach check, then the outage question isn't asked and `breach_check.enabled` is false. (P003-R4)
- [x] **T004-AC4** Given `hashing.driver` `bcrypt`, then no algorithm question is asked; given a custom driver, then it is, with "I don't know" preselected, and `argon2id` reaches `hash_algorithm`. (P002-R13, T004-Q2)
- [x] **T004-AC5** Given a custom driver and "I don't know", or a custom driver and `--no-interaction`, then the command prints the `hash_algorithm` line, exits 1 and writes nothing. (P002-R10, P002-R13, P003-R5)
- [x] **T004-AC6** Given a published config, then the command asks before overwriting with No preselected; no, or `--no-interaction`, exits 1 and leaves the file unchanged; yes writes it. (P002-R11, P003-R5, T004-Q2)
- [x] **T004-AC7** Given no to the history table, then the count isn't asked, `history` is false, the migration isn't published and the save line isn't printed. (P002-R15, P002-R16, P002-R20)
- [x] **T004-AC8** Given yes to the history table and a `*_create_password_history_table.php` already in `database/migrations`, then no second migration is published. (T004-Q3 item 3)
- [x] **T004-AC9** Given no to the live check, then the rate-limit question isn't asked and `live_check` stays `enabled` false, `per_minute` 30. (P002-R17)
- [x] **T004-AC10** Given `app.name` `Acme Widgets` and `app.url` `https://www.acme.test`, then `context_words` is `['Acme Widgets', 'acme.test']`, and a password equal to `Acme Widgets` fails with `context_word` in the rule and the live check; given no to app words, `context_words` stays `[]`. (P002-R18)
- [x] **T004-AC11** Given a blank `app.name` and no `app.url`, then the app-words question isn't asked. (T004-Q3 item 5)
- [x] **T004-AC12** Given the whole run, then no question takes typed text, and none asks about blocklist files, stricter settings, the minimum or a second factor; `min_length` stays 15. (P002-R10, P002-R19)
- [x] **T004-AC13** Given the history table on, then the output ends with the save line, the check command's output, and the composition warning at most once when `Password::defaults()` asks for `mixedCase()`. (P002-R20)
- [x] **T004-AC14** Given no to the breach check and no blocklist file, then the check command's configuration error is printed and the install command exits 1, with the files written. (P002-R20, T004-Q3 item 4)
- [x] **T004-AC15** Given `laravel/boost` not installed, then the Boost line is printed; given it installed, it isn't. (P002-R23, T004-Q3 item 2)
- [x] **T004-AC16** Given the package, then `resources/boost/guidelines/core.blade.php` holds each of P002-R24's ten rules word for word. (P002-R24)
- [x] **T004-AC18** Given the README, then it describes the install command and the AI-agent guidelines. (T004-Q3 item 9)
- [ ] **T004-AC19** Given CI, then the matrix, the MySQL job and PHPStan at level `max` pass. (roadmap-laravel-bridge-Q3)

## Test plan

| Criterion | Level | Test |
| --- | --- | --- |
| T004-AC1–AC15 | Feature (Testbench) | `InstallCommandTest`: `artisan('password-policy:install')` with `expectsChoice()`, `expectsConfirmation()`, `expectsOutputToContain()` and `assertExitCode()` (Prompts fall back to Symfony questions in unit tests, `vendor/laravel/framework/src/Illuminate/Console/Concerns/ConfiguresPrompts.php:36`); the written file read with `require`; the config and migrations the test writes deleted afterwards, as T002's AC14 test does (`tests/Feature/HistoryTest.php:177-181`); Boost with `InstalledVersions::reload()`, restored afterwards; `fakeRange()` for the check command's breach check; AC10's password through `PasswordPolicyRule` and `postJson()` with the written config loaded (T004-Q3 item 7) |
| T004-AC16 | Feature | `BoostFilesTest`: each rule's text taken from P002-R24, read from the file |
| T004-AC18 | Manual check | The reviewer reads the README |
| T004-AC19 | CI | The matrix, the MySQL job and the PHPStan job |

## Open questions

### T004-Q1: How does the command write the answers into the config?

- **A.** Copy the package's `config/password-policy.php` and replace only each answered line, so its comments stay; a test checks each replaced line is in the package file exactly once **(Recommended)**
- **B.** Write a new file from the answers with `var_export()`; the comments are lost

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T004-Q2: P002's example table gives "Overwrite the config?" and "Hash algorithm?" no default, but a Prompts question always highlights one answer. Which?

- **A.** The safe answer: No for overwrite, "I don't know" for the algorithm; the same as `--no-interaction`, which stops **(Recommended)**
- **B.** The first answer: Yes and `bcrypt`

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T004-Q3: Ten answers, proposed in a list

1. The command exits 1 on no to overwriting, and with `--no-interaction` when the config is already published or the driver is custom.
2. Laravel Boost is found with `Composer\InstalledVersions::isInstalled('laravel/boost')`.
3. The migration isn't published when `database/migrations` already holds a `*_create_password_history_table.php`: a second one would break `migrate`.
4. The command's exit code at the end is `password-policy:check`'s.
5. The domain is the host of `app.url` without a leading `www.`; a blank name or a missing host is left out, with neither the question isn't asked, and two equal words are kept once.
6. After writing, the new config is loaded into the running app before the check runs, so the check reads what was written.
7. Tests use `expectsChoice()` and `expectsConfirmation()` (Prompts fall back to Symfony questions in tests), and both Boost cases use `InstalledVersions::reload()`, restored afterwards.
8. `composer.json` requires `laravel/prompts` `^0.3` directly.
9. The README gets two sections: "Install command" and "AI agents".
10. A test reads the guidelines file and `SKILL.md` and checks the ten rules, the name and description, and the five points. (`SKILL.md` part moved to T005 by T004-Q6.)

**Answer:** All ten (agent's recommendation, accepted in a list), decided by CompertMe on 2026-12-06.

### T004-Q4: Planner's assumptions

None.

### T004-Q5: Chosen by the planner

- Class `InstallCommand`, following `CheckCommand` (`src/CheckCommand.php:13`).
- The question words and order in step 2, following P002's example table and P003-R4.
- The overwrite, "I don't know", save and Boost lines in steps 1, 2.3, 5 and 6 (following P002-R11, P002-R13, P002-R20, P002-R23 and `README.md:111`).
- The guidelines file's heading "compertme/laravel-password-policy" (the skill's words moved to T005 by T004-Q6).

All four confirmed by CompertMe on 2026-12-06.

### T004-Q6: The skill tells agents to add a rule with `withRule()` or `withSlowRule()`, but the bridge has no public way to reach the policy: it's built inside `PolicyFactory`, which is `final` and `@internal` (`src/PolicyFactory.php:21`). The same holds for a custom blocklist. What happens to the skill?

- **A.** Move the skill to a new task, after a PRD decision on a public hook for custom rules and blocklists; T004 keeps the install command and the guidelines file, and T004-AC17 leaves T004 **(Recommended)**
- **B.** Add a small hook in T004, after a PRD decision
- **C.** Write the skill as P002-R25 says

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06. Raised during implementation; recorded in T005.

## Status log

| Date | Status | Note |
| --- | --- | --- |
| 2026-12-06 | Ready | Planned at abcb6d1 from roadmap sketch S4. Confirmed by CompertMe: 4 planner's choices and 0 planner's assumptions shown, none changed. |
| 2026-12-06 | In Progress | Implementation started at base abcb6d1 on feature/laravel-bridge. Start gate passed: T002 and T003 Done; nothing changed since planning. |
| 2026-12-06 | In Review | Implemented; AC1–AC16 pass on Laravel 12 and 13. AC17 moved to T005 (T004-Q6); AC18 is the reviewer's check, AC19 needs CI. |
| 2026-12-06 | Changes Requested | Review round 1: 0 Blocker, 1 Major, 0 Minor, 1 Nit |
| 2026-12-06 | In Review | Review fixes, round 1: findings 1 and 2 fixed; 149 tests pass, PHPStan level max clean. |
| 2026-12-06 | Done | Committed on feature/laravel-bridge, kept local (no remote). Review fixes round 1 not re-reviewed: CompertMe asked to commit without it. T004-AC18 passed the reviewer's check; T004-AC19 waits for CI. |
