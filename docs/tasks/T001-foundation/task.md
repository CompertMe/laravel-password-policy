# T001 Foundation: package, config, validation rule, translations

| Field | Value |
| --- | --- |
| ID | T001 |
| Status | Done |
| Created | 2026-12-06 |
| Feature | [Laravel bridge](../roadmap-laravel-bridge.md) |
| Branch | feature/laravel-bridge |
| Depends on | — |
| PRDs | P001 (R1–R3, R6–R8, R9 words part, R12, R13, R30–R33, R36), P003 (R1–R3) |
| TDRs | Core TDR-001, core TDR-009 |
| Docs changed | — |

## What

The package `compertme/laravel-password-policy` can be installed in a Laravel 12 or 13 app, and gives it a published config, a validation rule that runs the core's full check with the user's data, and English and Arabic messages. (P001-R2, P001-R3, P001-R6, P001-R12)

- Package skeleton: Composer manifest, service provider with package discovery, CI, PHPStan with Larastan.
- `config/password-policy.php`: the core's settings, blocklists and the breach check.
- `PasswordPolicyRule` with three ways to give it user data, and the `HasPasswordPolicyWords` interface for the user model.
- `lang/en/messages.php` and `lang/ar/messages.php`.
- README: install, config, the rule, the starter-kit step and the line on 8 characters.

## Why

P001 asks for the bridge's config, screening, hash-algorithm detection, rule and messages (P001-R1–R8, P001-R12, P001-R13, P001-R31, P001-R32, P001-R36). Every other task needs them: the history table (S2), the live check and check command (S3) and the install command (S4) build on this policy and config (roadmap-laravel-bridge, "Order and dependencies").

## How

### Files

| Path | Change | Source |
| --- | --- | --- |
| `composer.json` (new) | Name `compertme/laravel-password-policy`, MIT, PHP `^8.2`; requires `compertme/password-policy ^1.0.1`, `illuminate/support`, `illuminate/validation`, `illuminate/translation`, `illuminate/http` at `^12.0\|^13.0`, `guzzlehttp/guzzle ^7.8`; dev: `orchestra/testbench ^10.0\|^11.0`, `pestphp/pest ^3.0\|^4.0`, `pestphp/pest-plugin-laravel`, `larastan/larastan ^3.0`; PSR-4 `CompertMe\LaravelPasswordPolicy\` → `src/`; `extra.laravel.providers` lists the provider; `config.platform.php` 8.2.0 | follows core `composer.json`; (P001-R2, P001-Q33, roadmap-laravel-bridge-Q3, T001-Q1, T001-Q12, S1) |
| `src/PasswordPolicyServiceProvider.php` (new) | Merges and publishes the config, loads and publishes the translations, binds the policy factory as a singleton | (S1, T001-Q5) |
| `src/PolicyFactory.php` (new) | Builds the base policy once; returns it with the hash algorithm applied for each check | (P001-R3–R5, P001-R31, P001-R32, T001-Q5) |
| `src/LaravelHttpClient.php` (new) | A PSR-18 client that sends each request through a Guzzle client on Laravel's `Http` handler stack, with the configured timeout | (P003-R1, T001-Q3, S2) |
| `src/PasswordPolicyRule.php` (new) | The validation rule (`Illuminate\Contracts\Validation\ValidationRule`) | (P001-R6–R8, P001-R36, T001-Q1, S3) |
| `src/HasPasswordPolicyWords.php` (new) | Interface with `passwordPolicyWords(): array` | (P001-R9, T001-Q12) |
| `config/password-policy.php` (new) | The settings below | (P001-R3, P003-R1, T001-Q2) |
| `lang/en/messages.php`, `lang/ar/messages.php` (new) | The 11 codes and `*`, the same sentences as core `lang/en.php` and `lang/ar.php` | (P001-R12, T001-Q9, S4) |
| `tests/Pest.php`, `tests/TestCase.php` (new) | Pest with an Orchestra Testbench case that registers the provider | (roadmap-laravel-bridge-Q3) |
| `tests/Feature/*Test.php` (new) | The tests in the Test plan | (roadmap-laravel-bridge-Q3) |
| `phpunit.xml` (new) | Test suite `Feature` on `tests/Feature`, source `src` | follows core `phpunit.xml` |
| `phpstan.neon` (new) | Larastan, level `max`, paths `src` and `config` | (roadmap-laravel-bridge-Q3, T001-Q6) |
| `.github/workflows/tests.yml` (new) | The CI matrix below | follows core `.github/workflows/tests.yml`; (T001-Q11) |
| `.gitignore` | Add `/vendor/`, `composer.lock`, `.phpunit.cache/`, `.DS_Store` | follows core `.gitignore` |
| `.gitattributes` (new) | `export-ignore` for `/tests`, `/docs`, `phpunit.xml`, `phpstan.neon`, `.gitattributes`, `.gitignore`, `/.github`, `/.idea` | follows core `.gitattributes` |
| `LICENSE` (new) | MIT, as the core | follows core `LICENSE` |
| `README.md` (new) | Install, publishing the config and translations, the rule's three ways, the starter-kit step, the minimum of 15 and the line on 8 characters | (P001-R30, P001-R33) |

### Data

None.

### Interfaces

**Config `config/password-policy.php`** (published with tag `password-policy-config`; no `env()` calls) (T001-Q2, T001-Q10, T001-Q13):

- The core's keys at the top level with the core's names and `recommended()` values: `min_length` 15, `max_length` 128, `hash_algorithm` null, `max_bytes` null, `leet_speak` true, `history` true, `history_limit` 5, `hashed_form` `'unknown'`, `context_words` [], `context_min_word_length` 4, `context_substrings` false, `character_runs` null, `strict_nist` false, `legacy_login_max_length` null, `legacy_login_max_bytes` null (P001-R3, S5).
- `blocklists.files`: [] (paths to blocklist files); `blocklists.patterns`: true (P003-R1, P001-Q34).
- `breach_check.enabled`: true; `breach_check.on_unavailable`: `'allow'` (`'allow'` or `'reject'`); `breach_check.timeout`: 2 (seconds) (P003-R1, P003-R2, T001-Q16, T001-Q7).

**Rule `CompertMe\LaravelPasswordPolicy\PasswordPolicyRule`** (T001-Q1, T001-Q12):

- `PasswordPolicyRule::for(iterable $words, ?iterable $hashes = null)`: the user's words and hashes, current hash first; an empty list is allowed (P001-R7, P001-R36).
- `PasswordPolicyRule::forUser(HasPasswordPolicyWords $user, ?iterable $hashes = null)`: words from `$user->passwordPolicyWords()` (P001-R9).
- `PasswordPolicyRule::withoutUserData()`: runs with no words and no hashes (P001-R8).
- The constructor is private, so a rule can't be built without one of the three (P001-R8, T001-Q14).

**Interface `CompertMe\LaravelPasswordPolicy\HasPasswordPolicyWords`**: `passwordPolicyWords(): array` returns the user's words (P001-R9, T001-Q12).

**Translations:** namespace `password-policy`, keys `password-policy::messages.<code>` and `password-policy::messages.*`, published with tag `password-policy-translations` (P001-R12, T001-Q12, T001-Q13).

### Steps and rules

1. **Base policy, once per process.** `PolicyFactory` is a container singleton. On first use it builds the base policy: `PasswordPolicy::fromArray()` with every top-level core key except `hash_algorithm`, then `withBlocklist()` with a `FileBlocklist` per path in `blocklists.files` and a `PatternBlocklist` when `blocklists.patterns` is true, then, when `breach_check.enabled` is true, `withBreachCheck(new HaveIBeenPwned(new LaravelHttpClient($timeout), new HttpFactory()), OnUnavailable::from($onUnavailable))`. Built on first use, not at boot, so other Artisan commands run with a broken config. (P001-R3, P003-R1, T001-Q5, T001-Q8, S5, S6)
2. **Breach check without an outage choice.** `breach_check.enabled` true with `on_unavailable` null or any value other than `allow` and `reject` throws `InvalidConfiguration` naming `password-policy.breach_check.on_unavailable`. (P003-R3)
3. **No screening waiver.** The config has no key that calls `withoutScreening()`; with `blocklists.files` empty, `blocklists.patterns` false and the breach check off, the core's own `InvalidConfiguration` reaches the app. (T001-Q6, S6)
4. **HTTP client.** `LaravelHttpClient::sendRequest()` builds, for each request, a Guzzle client with `handler` set to `Http::buildHandlerStack()` and `timeout` set to `breach_check.timeout`, and returns its `sendRequest()`; a fresh stack per request keeps `Http::fake()` and `Http::preventStrayRequests()` in force for fakes registered after the policy was built. (T001-Q3, S2)
5. **Hash algorithm, on every check.** `PolicyFactory::policy()` reads the config and `hashing.driver` each time: with `hash_algorithm` set, returns the base policy with `withHashAlgorithm($hash_algorithm)`, after which a set `max_bytes` is applied again with `withMaxBytes()`; with `hash_algorithm` null and `max_bytes` set, returns the base policy as it is; with both null and the driver `bcrypt`, `argon` or `argon2id`, returns `withHashAlgorithm($driver)`; otherwise throws `InvalidConfiguration` with the message in T001-Q15. (P001-R31, P001-R32, S7)
6. **Rule.** `validate()` takes the policy from `PolicyFactory::policy()`. It builds the `UserContext` from the rule's words (and, for `forUser`, `passwordPolicyWords()`) and hashes (an empty list when none). When the rule was made with `for()` or `forUser()` without hashes and the config's `history` is true, it throws `InvalidConfiguration`: "PasswordPolicyRule needs the user's hashes while history is on. Pass them, or turn history off in config/password-policy.php." (P001-R7, P001-R36, T001-Q15)
7. **Non-string value.** A value that isn't a string fails with Laravel's `validation.string` message and the policy isn't called, as Laravel's `Password` rule runs `string` first. (T001-Q14, S8)
8. **Messages.** For each violation of `check()`, in the result's order, the rule calls `$fail()` once with the translated sentence; Laravel collects every message for the field. (P001-R6, S3)
9. **Locale.** The sentence comes from the first of these that has the key: the app locale (`ar_EG`), its language part (`ar`), Laravel's fallback locale, then `en`; a code with no key uses `*`. Laravel's translator alone tries only the locale and the fallback locale. Params replace `:name` placeholders. (P001-R13, T001-Q9, T001-Q14, S9)
10. **Configuration errors** from the core or the bridge are not caught by the rule. (P001-R8, T001-Q8)
11. **Config types.** `blocklists.patterns` and `breach_check.enabled` are read as the core's `fromArray()` reads booleans: `true`, `false`, `'true'`, `'false'`, `'1'`, `'0'`, `1`, `0`; any other value throws `InvalidConfiguration` naming the key. A `blocklists.files` entry that isn't a string, a `breach_check.timeout` that isn't a number greater than 0, and a `hash_algorithm` that isn't a string or null, throw `InvalidConfiguration` naming the key. (T001-Q17, T001-Q20, T001-Q22, core `src/PasswordPolicy.php:1064-1085`)

CI matrix (T001-Q11): PHP 8.2, 8.3, 8.4, 8.5 × intl on and off × Laravel 12 (Testbench 10) and 13 (Testbench 11), without PHP 8.2 on Laravel 13; one job with `--prefer-lowest --prefer-stable` on PHP 8.2 with Laravel 12; one job running PHPStan. (roadmap-laravel-bridge-Q3, S10)

### Out of scope

- The history table, the hashes helper, the verifier and `forUser` reading hashes from the user: S2. (roadmap-laravel-bridge, S2)
- The live check and the check command: S3. The install command and AI guidelines: S4. (P002)
- App words from the install command: S4; this task ships `context_words` as an empty list. (P002-R18)

Unchanged: the app's hashing, stored hashes and login; the provider registers nothing on `hash`, `auth` or the user model. (P001-R1)
Unchanged: an empty value is left to the app's `required` or `nullable` rules, as Laravel skips non-implicit rules for empty values. (S11)

## Acceptance criteria

- [x] **T001-AC1** Given an app with the package installed, when a user logs in and the rule is used on a form, then the hashing driver, the stored hash and the login result are the same as without the package. (P001-R1)
- [ ] **T001-AC2** Given CI, when the test suite runs on Laravel 12 and on Laravel 13, then it passes; and Composer refuses the package on PHP 8.1. (P001-R2)
- [x] **T001-AC3** Given `min_length` 20 in the config, when a 16-character password is checked, then it fails with `too_short`; given an unknown key `min_lenght`, then `InvalidConfiguration` names it. (P001-R3)
- [x] **T001-AC4** Given the published config unchanged and the faked API reporting no breach, when `aaaaaaaaaaaaaaaa` is checked, then it fails with `blocklisted`; given the faked API answering the range with the password's suffix, then a password fails with `breached`, over Laravel's HTTP client; given a blocklist file holding `correcthorsebattery`, then that password fails with `blocklisted`. (P003-R1, P001-Q34, T001-Q19)
- [x] **T001-AC5** Given `breach_check.enabled` true and `on_unavailable` null, when the rule runs, then `InvalidConfiguration` names `password-policy.breach_check.on_unavailable`; given `reject` and `Http::fake()` answering the range with the password's suffix, then it fails with `breached`; given the faked API answering 503, then it fails with `breach_check_unavailable`. (P003-R1, P003-R3)
- [x] **T001-AC6** Given `breach_check.timeout` 2, when the breach check sends its request, then the Guzzle request options hold `timeout` 2. (P003-R1, T001-Q7)
- [x] **T001-AC7** Given no `hash_algorithm` and `hashing.driver` `bcrypt`, when a 73-byte password is checked, then it fails with `too_many_bytes`; given `argon2id`, then it doesn't; given the driver changed between two checks, then the second check uses the new driver. (P001-R31)
- [x] **T001-AC8** Given a custom driver `legacy` and neither `hash_algorithm` nor `max_bytes`, when the rule runs, then `InvalidConfiguration` names `legacy`; given `hash_algorithm` `bcrypt`, then the 72-byte limit applies; given `max_bytes` 100 with any driver or `hash_algorithm`, then the limit is 100. (P001-R32)
- [x] **T001-AC9** Given the rule made with `for(['Mona Hassan'], [])`, when `mona` is submitted, then the field has two messages, `too_short` and `context_word`. (P001-R6)
- [x] **T001-AC10** Given `for(['Mona'])` without hashes and `history` true, when the rule runs, then `InvalidConfiguration` is thrown; given `history` false, then it runs; given `withoutUserData()`, then it runs with no words. (P001-R7, P001-R8, P001-R36)
- [x] **T001-AC11** Given a user model implementing `HasPasswordPolicyWords` that returns `['Mona Hassan']`, when the rule made with `forUser($user, [])` checks `MonaHassan`, then it fails with `context_word`. (P001-R9)
- [x] **T001-AC12** Given a value `['array']` in the field, when the rule runs, then the field has Laravel's `validation.string` message and the policy isn't called. (T001-Q14)
- [x] **T001-AC13** Given each of the 11 codes and `*`, when the bridge's `en` and `ar` files are compared with core `lang/en.php` and `lang/ar.php`, then the keys and sentences match; given a published override for `too_short`, then the override shows. (P001-R12)
- [x] **T001-AC14** Given the app locale `ar_EG`, when a short password is submitted, then the Arabic `too_short` sentence shows with 15 in it; given `en`, then the English one; given `fr` with fallback locale `fr`, then the English one. (P001-R13)
- [x] **T001-AC15** Given a code the bridge has no sentence for, when it is a violation, then the `*` sentence shows. (P001-R12)
- [ ] **T001-AC16** Given the README, when it is read, then it has the starter-kit step replacing Laravel's default password rule, states 15 as the minimum, and has the line that 8 is allowed only when every login with the password needs a second factor the user can't turn off. (P001-R30, P001-R33)
- [x] **T001-AC17** Given `vendor:publish --tag=password-policy-config` and `--tag=password-policy-translations`, when run in a Testbench app, then the config and the two language files are copied. (P001-R3, P001-R12)
- [ ] **T001-AC18** Given PHPStan with Larastan at level `max`, when CI runs it on `src` and `config`, then it reports no errors. (roadmap-laravel-bridge-Q3, T001-Q6)
- [x] **T001-AC19** Given the published config unchanged and the faked API unreachable, when a password that breaks no other rule is checked, then it passes. (P003-R2, T001-Q19)
- [x] **T001-AC20** Given `blocklists.patterns` `'false'`, then the pattern blocklist is off; given `breach_check.enabled` `'yes'`, a `blocklists.files` entry `123`, or `breach_check.timeout` `0`, then `InvalidConfiguration` names that key. (T001-Q17, T001-Q20)

## Test plan

| Criterion | Level | Test |
| --- | --- | --- |
| T001-AC1 | Feature (Testbench) | Bind a fake user, log in with `Auth::attempt()` before and after registering the provider and validating with the rule; assert the same `Hash` driver and stored hash, and a successful attempt |
| T001-AC2 | CI | The matrix jobs pass; `composer validate` and the PHP constraint `^8.2` |
| T001-AC3 | Feature | Config `min_length` 20, a 16-character password; config with `min_lenght` |
| T001-AC4 | Feature | Default config with `aaaaaaaaaaaaaaaa`; `Http::fake()` answering with the password's suffix; a temporary blocklist file |
| T001-AC5 | Feature | `Http::fake()` for `api.pwnedpasswords.com/range/*`: missing outage choice, a matching suffix, a 503 |
| T001-AC6 | Feature | `Http::fake()` with a callback reading the request's options, or `Http::assertSent` on the recorded request |
| T001-AC7 | Feature | `config(['hashing.driver' => …])` between two validations |
| T001-AC8 | Feature | `Hash::extend('legacy', …)` and the three config cases |
| T001-AC9 | Feature | `Validator::make()` with the rule; assert both messages on the field |
| T001-AC10 | Feature | The three cases |
| T001-AC11 | Feature | An Eloquent model in the test implementing the interface |
| T001-AC12 | Feature | `Validator::make()` with an array value |
| T001-AC13 | Unit | Require both bridge files and both core files; compare; publish an override and validate |
| T001-AC14 | Feature | `App::setLocale()` for the three cases |
| T001-AC15 | Feature | A policy with a custom rule returning code `company_name` bound in the test |
| T001-AC16 | Manual check | The reviewer reads the README lines |
| T001-AC17 | Feature | `artisan('vendor:publish', ['--tag' => …])` and file assertions |
| T001-AC18 | CI | The PHPStan job |
| T001-AC19 | Feature | Default config; `Http::fake()` with `Http::failedConnection()` for the range |
| T001-AC20 | Feature | Each value set with `config()` before validating |

Every feature test runs on the published config as it is; `tests/TestCase.php` calls `Http::preventStrayRequests()` and fakes `api.pwnedpasswords.com/range/*` with an answer that holds no match, and a test that needs another answer registers its own fake first. (T001-Q21)

## Open questions

### T001-Q1: How does the app give the rule the user's data?

- **A.** Three explicit ways: words and hashes directly; a user, whose words come from `passwordPolicyWords()`, with hashes; and an explicit "without user data" **(Recommended)**
- **B.** One method with parameters and a flag

**Recommendation:** A. Each way says what it's for, and the missing case can't be written by accident.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q2: How are the screening settings laid out in the config?

- **A.** The core's keys at the top level with the core's names, plus two groups: `blocklists` (files, patterns) and `breach_check` (enabled, on_unavailable, timeout) **(Recommended)**
- **B.** Everything at the top level

**Recommendation:** A. P001-R3 keeps the core's names, and the groups keep screening apart.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q3: Where does the breach check's HTTP client come from?

- **A.** A Guzzle client on Laravel's `Http` handler stack, so `Http::fake()` works, with the timeout from the config **(Recommended)**
- **B.** A plain Guzzle client, which `Http::fake()` can't reach

**Recommendation:** A. P001-R4 says Laravel's HTTP client; Laravel's stack holds the fake and recorder handlers (S2).

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q4: Is the breach check on or off in the published config?

- **A.** Off
- **B.** On, which fails until `on_unavailable` is chosen (P001-R5)

**Answer:** A (stated), decided by CompertMe on 2026-12-06. → T001-Q16

### T001-Q5: Eight answers proposed

1. The policy is built once per process in a container singleton, and each check applies the hash algorithm from `hashing.driver` to it, so blocklist files load once.
2. The config has no key that turns screening off; the core's `withoutScreening()` is meant for tests.
3. Larastan runs at level `max`.
4. Configuration errors are thrown when the rule first runs, not at boot, so other Artisan commands keep working.
5. The bridge ships a copy of the core's sentences (11 codes and `*`) as Laravel translations, with a test that its codes and sentences match the core's.
6. The locale order is the app locale, its language part, Laravel's fallback locale, then English, since Laravel doesn't map `ar_EG` to `ar`.
7. The config file reads no `env()` values.
8. CI is the core's matrix (PHP 8.2 to 8.5, intl on and off) times Laravel 12 and 13 (13 without PHP 8.2), plus a lowest-dependencies job and Larastan.

**Answer:** All eight (agent's recommendation, accepted in a list), decided by CompertMe on 2026-12-06. Recorded one per question in T001-Q5 to T001-Q11 and T001-Q13 below.

### T001-Q6: Does the config have a key to turn screening off?

**Answer:** No; Larastan at level `max` (T001-Q5 items 2 and 3, agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q7: What is the breach check's timeout?

- **A.** 2 seconds by default, changeable in the config **(Recommended)**
- **B.** 5 seconds by default, changeable in the config

**Recommendation:** A. The core's README example uses 2 (S6).

**Answer:** A (stated: a default the developer changes in the config; then 2 seconds, the agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q8: When are configuration errors thrown?

**Answer:** When the rule first runs, not at boot (T001-Q5 item 4, agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q9: How are the messages shipped, and in which locale order?

**Answer:** A copy of the core's sentences with a matching test; app locale, language part, Laravel's fallback locale, English (T001-Q5 items 5 and 6, agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q10: Does the config read `env()`?

**Answer:** No (T001-Q5 item 7, agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q11: What does CI run?

**Answer:** The core's matrix times Laravel 12 and 13, a lowest-dependencies job, and Larastan (T001-Q5 item 8, agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q12: Which names does the bridge use?

- **A.** Namespace `CompertMe\LaravelPasswordPolicy`; `PasswordPolicyRule` with `for(words, hashes)`, `forUser(user, hashes)` and `withoutUserData()`; `HasPasswordPolicyWords` with `passwordPolicyWords()`; `config/password-policy.php`; translations `password-policy::messages` **(Recommended)**

**Recommendation:** A. The namespace follows the core's `CompertMe\PasswordPolicy`, and `passwordPolicyWords()` is the name CompertMe gave earlier.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q13: Chosen by the planner

- Publish tags `password-policy-config` and `password-policy-translations` (planner's choice, following the `password-policy` prefix in T001-Q12).
- Class names `PolicyFactory` and `LaravelHttpClient` (planner's choice, no pattern; not part of the public API).
- Test folder `tests/Feature` and `tests/TestCase.php` (planner's choice, following Orchestra Testbench's documented layout).

### T001-Q14: Planner's assumptions

1. A value that isn't a string fails with Laravel's `validation.string` message, as Laravel's `Password` rule does (S8).
2. The locale chain ends with English when neither the app locale nor the fallback locale has a file.
3. The rule's constructor is private, so a rule without user data or the explicit statement can't be built at all, which P001-R8's configuration error then never needs to catch.

**Answer:** All three (planner's assumption, confirmed), decided by CompertMe on 2026-12-06.

### T001-Q15: Chosen by the planner: error messages

- Unknown driver: "Laravel's hashing driver 'legacy' isn't one the password policy knows. Set hash_algorithm or max_bytes in config/password-policy.php." (planner's choice, following core `src/PasswordPolicy.php:506-508`).
- Missing hashes: as in step 6 (planner's choice, following the same).

### T001-Q16: How does T001-AC4 pass when the core refuses the published config?

Found while implementing: the published config has only the pattern blocklist, and the core throws `InvalidConfiguration` for a policy with no blocklist file and no breach check, since "PatternBlocklist alone doesn't count" (core `src/PasswordPolicy.php:353-361`). With the config unchanged, `aaaaaaaaaaaaaaaa` is never checked, so T001-AC4 and P001's criterion "with the published config unchanged, `aaaaaaaaaaaaaaaa` fails with `blocklisted`" can't pass.

- **A.** Keep the config; the test adds a blocklist file, and the pattern blocklist on by default catches `aaaaaaaaaaaaaaaa`; record a deviation and correct P001's criterion **(Recommended)**
- **B.** Turn the breach check on in the published config with a default outage choice
- **C.** Ship a blocklist file with the package

**Recommendation:** A. The install command (S4) sets screening up.

**Answer:** B, stated by CompertMe on 2026-12-06, after being told that P001-R5 says the outage choice has no default. Needs PRD: an amendment of P001-R5 (and P001-R4's published defaults) giving the published config the breach check on and a default outage choice, with which choice. Owner: CompertMe. Settled by P003 (Accepted 2026-12-06): breach check on, outage choice `allow`.

### T001-Q17: How are config values of the wrong type read?

Found while implementing: `blocklists.patterns` and `breach_check.enabled` count as on only when exactly `true`; a `breach_check.timeout` that isn't a number falls back to 2; a `blocklists.files` entry that isn't a string throws.

- **A.** Like the core's `fromArray()`: booleans read the way it reads them, and a path or timeout of the wrong type throws `InvalidConfiguration` naming the key **(Recommended)**
- **B.** Keep the code as it is

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q18: Which error shows first when hashes are missing and the config is also wrong?

- **A.** The missing-hashes error: the rule checks it before building the policy **(Recommended)**
- **B.** The config error: the policy is built first

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q19: How do the criteria follow P003?

- **A.** T001-AC4 takes P003's first two criteria; T001-AC5 cites P003-R1 and P003-R3 with its text unchanged; a new T001-AC19 covers P003-R2 **(Recommended)**
- **B.** Other changes

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q20: Is a `breach_check.timeout` of 0 or less allowed?

Guzzle reads a timeout of 0 as no limit.

- **A.** Only a number greater than 0; anything else throws `InvalidConfiguration` naming `password-policy.breach_check.timeout` **(Recommended)**
- **B.** 0 is allowed (no limit); only a negative number throws

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q21: With the breach check on by default, how do the tests avoid calling the real API?

- **A.** `tests/TestCase.php` calls `Http::preventStrayRequests()` and fakes the range with an answer that holds no match; tests that need another answer register their own; the config stays as published **(Recommended)**
- **B.** `tests/TestCase.php` sets a blocklist file and turns the breach check off; only the breach tests turn it on

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T001-Q22: A `hash_algorithm` that isn't a string: error, or bcrypt?

Asked in review round 1, finding 1: the code read it as bcrypt, while the core's `fromArray()` throws for it (core `src/PasswordPolicy.php:175-177`).

- **A.** Throw `InvalidConfiguration` naming `password-policy.hash_algorithm`, like the other config keys **(Recommended)**
- **B.** Read it as bcrypt

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

## Sources

- S1: Laravel 12 docs, Package Development, https://laravel.com/docs/12.x/packages: package discovery through `extra.laravel.providers`, `mergeConfigFrom`, `publishes` with tags, `loadTranslationsFrom`.
- S2: Laravel framework 12.x `src/Illuminate/Http/Client/PendingRequest.php:1438-1460`: `buildHandlerStack()` pushes the recorder and stub handlers; `:1394-1431`: `buildClient()` makes a Client with no request options.
- S3: Laravel framework 12.x `src/Illuminate/Validation/InvokableValidationRule.php:85-107`: each `$fail()` call marks the rule failed and adds a message.
- S4: Core `lang/en.php`, `lang/ar.php` (commit be9af41): 11 codes and `*`.
- S5: Core `README.md:442-469` (commit be9af41): `fromArray()` keys and values.
- S6: Core `README.md:65, 196-206, 438-440` (commit be9af41): screening required; `new GuzzleHttp\Client(['timeout' => 2])`; `withoutScreening()` "Not NIST; meant for tests".
- S7: Core `src/PasswordPolicy.php:500-511` (commit be9af41): `withHashAlgorithm()` names.
- S8: Laravel framework 12.x `src/Illuminate/Validation/Rules/Password.php:336-356`: runs the base rules first; the checks skip non-strings.
- S9: Laravel framework 12.x `src/Illuminate/Translation/Translator.php:455-457`: `localeArray()` is the locale and the fallback.
- S10: Core `.github/workflows/tests.yml` (commit be9af41): the matrix.
- S11: Laravel 12 docs, Validation, Implicit Rules, https://laravel.com/docs/12.x/validation#implicit-rules: a custom rule isn't run when the attribute is empty, unless implicit.

## Status log

| Date | Status | Note |
| --- | --- | --- |
| 2026-12-06 | Ready | Planned at 15ebdbf from roadmap sketch S1. Confirmed by CompertMe: 5 planner's choices and 3 planner's assumptions shown, none changed. |
| 2026-12-06 | In Progress | Implementation started at base f073a30 on feature/laravel-bridge. |
| 2026-12-06 | Blocked | T001-Q16: T001-AC4 can't pass, as the core refuses the published config; the answer needs a PRD amending P001-R5. Code so far left in the working tree: 45 tests pass, PHPStan level max clean. T001-Q17 answered, not yet built. |
| 2026-12-06 | Ready | Groomed at f073a30 (P003 uncommitted in the working tree): P003 replaces P001-R4 and P001-R5; breach check on with `allow` in the config; T001-AC4, T001-AC5, T001-AC6 cite P003; T001-AC19 and T001-AC20 added; step 11 for config types (T001-Q17, T001-Q20); tests fake the API in TestCase (T001-Q21). |
| 2026-12-06 | In Progress | Implementation resumed at base f073a30. |
| 2026-12-06 | In Review | Implemented; local verification passes: 53 tests on Laravel 12 and 13, PHPStan level max clean. T001-AC2 and T001-AC18 wait for CI; T001-AC16 is the reviewer's manual check. |
| 2026-12-06 | Changes Requested | Review round 1: 0 Blocker, 5 Major, 2 Minor, 1 Nit |
| 2026-12-06 | In Review | Review fixes, round 1: findings 1 to 8 fixed (T001-Q22 for finding 1); 61 tests on Laravel 12 and 13, PHPStan level max clean. |
| 2026-12-06 | Done | Committed on feature/laravel-bridge, kept local (no remote). Review fixes round 1 not re-reviewed: CompertMe asked to commit without it. T001-AC2 and T001-AC18 wait for CI. |
