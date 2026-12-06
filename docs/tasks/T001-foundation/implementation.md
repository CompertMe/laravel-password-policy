# T001 Implementation

| Field | Value |
| --- | --- |
| Date | 2026-12-06 |
| Branch | feature/laravel-bridge |
| Base commit | f073a308ed97e1d3f412d1fcf93bf6137b3a0dbf |
| Group | none |
| Result | All local verification steps pass; the CI matrix (T001-AC2, T001-AC18) has not run, since the repository has no remote |

## Summary

- Package: `composer.json` (PHP ^8.2, Laravel 12 and 13, provider discovery), `LICENSE`, `README.md`, `.gitignore`, `.gitattributes`, `phpstan.neon`, `.github/workflows/tests.yml`.
- Config: `config/password-policy.php` with the core's keys, `blocklists` and `breach_check` (on, `allow`, timeout 2), no `env()`.
- Code: `src/PolicyFactory.php` (base policy once, hash algorithm per check, config types read like the core), `src/LaravelHttpClient.php` (PSR-18 over Laravel's handler stack), `src/PasswordPolicyRule.php` (three constructors, messages with the locale chain), `src/HasPasswordPolicyWords.php`, `src/PasswordPolicyServiceProvider.php`.
- Translations: `lang/en/messages.php`, `lang/ar/messages.php`, copies of the core's files.

## Files changed

| Path | Change |
| --- | --- |
| `composer.json`, `phpunit.xml`, `phpstan.neon`, `LICENSE`, `README.md`, `.gitattributes` | added |
| `.gitignore` | changed: `/vendor/`, `composer.lock`, `.phpunit.cache/`, `.DS_Store`, `.idea/` |
| `.github/workflows/tests.yml` | added: the matrix, the lowest-deps job, the PHPStan job |
| `config/password-policy.php` | added |
| `lang/en/messages.php`, `lang/ar/messages.php` | added |
| `src/*.php` (5 files) | added |
| `tests/TestCase.php`, `tests/Pest.php` | added: Testbench case faking the range API (T001-Q21); helpers `messagesFor`, `sentence`, `rangeAnswer`, `fakeRange` |
| `tests/Feature/{Rule,Config,BreachCheck,HashAlgorithm,Messages}Test.php`, `tests/Unit/TranslationFilesTest.php` | added |

## Acceptance criteria and stated behaviour → tests

| Criterion or behaviour | Tests | Result |
| --- | --- | --- |
| T001-AC1 | `login and hashing stay as they were (T001-AC1)` (RuleTest) | Pass |
| T001-AC2 | Local: the suite on Laravel 12.75.0 and, in a copy, 13.45.0; Composer refuses `platform.php` 8.1. CI not run | Local pass; CI pending |
| T001-AC3 | `passes each core key…`, `names an unknown key` (ConfigTest) | Pass |
| T001-AC4 | `refuses repeated passwords…`, `refuses a breached password…`, `refuses a password in a blocklist file` (ConfigTest) | Pass |
| T001-AC5 | `needs an outage choice…` (datasets missing, unknown `'maybe'`), `fails a breached password over Laravel's HTTP client`, `passes a password the range answer counts 0 times`, `…answers 503 and the choice is reject`, `…can't be reached and the choice is reject` (BreachCheckTest) | Pass |
| T001-AC6 | `sends the request with the configured timeout` (BreachCheckTest) | Pass |
| T001-AC7 | `applies bcrypt's 72-byte limit…`, `has no byte limit with argon2id`, `reads the driver again on each check` (HashAlgorithmTest) | Pass |
| T001-AC8 | `names a driver it doesn't know`, `uses hash_algorithm over the driver`, `uses max_bytes with any driver`, `uses max_bytes over hash_algorithm` (HashAlgorithmTest) | Pass |
| T001-AC9 | `gives one message per problem, all at once` (RuleTest) | Pass |
| T001-AC10 | the four AC10 tests (RuleTest) | Pass |
| T001-AC11 | `reads the words from passwordPolicyWords()` (RuleTest) | Pass |
| T001-AC12 | `fails a value that is not a string…` (RuleTest) | Pass |
| T001-AC13 | `holds the core's keys and sentences in each language` (en, ar), `has 11 codes and *` (TranslationFilesTest); `shows a published override` (MessagesTest) | Pass |
| T001-Q18 error order | `gives the missing-hashes error before a config error` (RuleTest) | Pass |
| T001-AC14 | the four AC14 tests, `uses the fallback locale before English` included (MessagesTest) | Pass |
| T001-AC15 | `shows the * sentence for a code it has no sentence for` (MessagesTest) | Pass |
| T001-AC16 | Manual check by the reviewer: `README.md` sections "Starter kits" and "Minimum length" | Waiting for review |
| T001-AC17 | `publishes the config and the translations` (ConfigTest) | Pass |
| T001-AC18 | Local `vendor/bin/phpstan analyse` on Laravel 12 and 13: no errors. CI not run | Local pass; CI pending |
| T001-AC19 | `passes a password when the API can't be reached, with the published config unchanged` (ConfigTest) | Pass |
| T001-AC20 | `reads booleans the way the core does` (5 datasets: `'false'`, `'0'`, `0`, `'true'`, `1`), `names a config value of the wrong type` (6 datasets, `hash_algorithm` included) (ConfigTest) | Pass |
| Step 3: no screening waiver | `has no key that turns screening off` (ConfigTest) | Pass |
| Step 4: fakes registered after the policy was built; `preventStrayRequests()` in force | two step 4 tests (BreachCheckTest) | Pass |
| P001-R5 outage `allow` with 503 | `passes when the API answers 503 and the choice is allow` (BreachCheckTest) | Pass |
| P001-R7 history hash match | `fails a password matching a given hash with recently_used` (RuleTest) | Pass |
| P001-R36 empty hash list; S11 empty value | RuleTest | Pass |
| T001-Q5 singleton; T001-Q14 private constructor; T001-Q10 no `env()` | RuleTest, ConfigTest | Pass |

## Verification

| # | Step | Command | Result | Time |
| --- | --- | --- | --- | --- |
| 1 | Dependencies | `composer validate --strict` | Pass: valid | 0.2 s |
| 2 | Format | none: the project has no formatter | Not applicable | — |
| 3 | Static analysis | `vendor/bin/phpstan analyse` (level max, `src`, `config`) | Pass: no errors | not captured |
| 4 | Generated code | none | Not applicable | — |
| 5 | Build | none: a library | Not applicable | — |
| 6–7 | Tests | `vendor/bin/pest` | Pass: 61 passed, 91 assertions (Laravel 12.75.0, PHP 8.5.13), review round 1 | 0.91 s |
| 6–7 | Tests, Laravel 13 (in the throwaway copy) | `vendor/bin/pest`, `vendor/bin/phpstan analyse` | Pass: 61 passed, 91 assertions (Laravel 13.45.0); no errors, review round 1 | — |
| 9 | Exercised | a library with no runnable surface: the Testbench feature tests are the check | Not applicable | — |

## Tests fail without the code

All in the throwaway copy, each change undone before the next.

| Criterion, rule, condition or outcome | Code broken (in a throwaway copy) | Tests run | Failure output |
| --- | --- | --- | --- |
| T001-AC1 | `PasswordPolicyServiceProvider::boot()`: sets `hashing.driver` to argon2id | AC1 | Failed asserting that two strings are identical. |
| T001-AC3 keys reach the policy | `PolicyFactory::build()`: `fromArray([])` | `passes each core key` | Failed asserting that two arrays are identical. |
| T001-AC3 unknown key | `PolicyFactory::build()`: drops `min_lenght` before `fromArray` | `names an unknown key` | Failed asserting that exception of type "…InvalidConfiguration" is thrown. |
| T001-AC4 pattern blocklist | `PolicyFactory::build()`: patterns read as false | `refuses repeated passwords` | Failed asserting that two arrays are identical. |
| T001-AC4 blocklist files | `PolicyFactory::build()`: files loop adds nothing | `password in a blocklist file` | Failed asserting that two arrays are identical. |
| T001-AC4, T001-AC5 breach check runs | `PolicyFactory::build()`: `enabled` read as false | `breached password` (2 tests) | InvalidConfiguration (no screening) in both |
| P003-R2 (T001-AC19) | config `on_unavailable` set to `reject` | AC19 | Failed asserting that two arrays are identical. |
| T001-AC5 outage choice required | `PolicyFactory::build()`: guard removed | `needs an outage choice` | Failed asserting that exception of type "ValueError" matches expected exception "…InvalidConfiguration" |
| T001-AC6 | `LaravelHttpClient::sendRequest()`: no `timeout` option | `configured timeout` | Failed asserting that null is identical to 2. |
| Step 4 | `LaravelHttpClient::sendRequest()`: Guzzle's own handler stack | the two step 4 tests | Failed asserting that two arrays are identical. (both) |
| T001-AC7 | `PolicyFactory::policy()`: always argon2id | bcrypt limit, driver read again | Failed asserting that false is true. (both) |
| T001-AC8 unknown driver | `PolicyFactory::policy()`: known-driver guard removed | `doesn't know` | exception message 'Unknown hash algorithm 'legacy'…' doesn't contain "Laravel's hashing driver 'legacy'" |
| T001-AC8 hash_algorithm wins | `PolicyFactory::policy()`: `hash_algorithm` branch skipped | `hash_algorithm over the driver` | InvalidConfiguration |
| T001-AC8 max_bytes wins | `PolicyFactory::policy()`: `withMaxBytes()` not reapplied | `max_bytes over hash_algorithm` | Failed asserting that true is false. |
| T001-AC9 | `PasswordPolicyRule::validate()`: stops after the first message | AC9 | Failed asserting that two arrays are identical. |
| T001-AC10 missing hashes | `validate()`: guard removed | the two throw tests | Failed asserting that exception of type "…InvalidConfiguration" is thrown. (both) |
| T001-AC10 history off | `validate()`: `historyIsOn()` condition removed | `history is off` | InvalidConfiguration |
| T001-AC10 withoutUserData | `validate()`: `withoutUserData` condition replaced | `without user data when told` | InvalidConfiguration |
| T001-AC11 | `validate()`: model words ignored | `passwordPolicyWords` | Failed asserting that an array contains 'The password is too close to your name…'. |
| T001-AC12 | `validate()`: non-string guard removed | AC12 | TypeError |
| T001-AC13 | `lang/ar/messages.php`: `*` sentence changed | AC13 | Failed asserting that two arrays are identical. |
| T001-AC14 language part | `message()`: language part dropped from the chain | `ar_EG` | Failed asserting that two arrays are identical. |
| T001-AC14 English last | `message()`: `en` dropped from the chain | `falls back to English` | Failed asserting that two arrays are identical. |
| T001-AC15 | `message()`: `*` key not tried | AC15 | Failed asserting that two arrays are identical. |
| T001-AC17 | provider: translations tag renamed | AC17 | Failed asserting that false is true. |
| T001-AC20 string booleans | `PolicyFactory::bool()`: `'false'`/`'0'` arm removed | `reads booleans` | InvalidConfiguration |
| T001-AC20 wrong boolean | `bool()`: default arm returns true | `wrong type` | 2 failed: datasets "enabled", "patterns" |
| T001-AC20 files entry | `build()`: a non-string path becomes a missing file | `wrong type` | 1 failed: dataset "files" (core's file error doesn't name the key) |
| T001-AC20 timeout > 0 | `build()`: `<= 0` check removed | `wrong type` | 1 failed: dataset "timeout 0" |
| T001-AC20 timeout number | `build()`: type check removed | `wrong type` | 1 failed: dataset "timeout text" |
| Round 1, finding 1: `hash_algorithm` type | `policy()`: the `is_string` guard made `if (false)` | `wrong type` | 1 failed: dataset "hash_algorithm" (TypeError instead of InvalidConfiguration) |
| Round 1, finding 2: T001-Q18 order | `validate()`: `policy()` called before the hashes guard | `gives the missing-hashes error…` | Failed asserting that exception message 'Unknown password policy setting(s): min_lenght…' contains 'PasswordPolicyRule needs the user's hashes…' |
| Round 1, finding 3: fallback locale | `message()`: fallback locale dropped from the chain | `uses the fallback locale before English` | Failed asserting that two arrays are identical. |
| Round 1, finding 4: unknown outage choice | `build()`: `allow`/`reject` check replaced with `=== null` | `needs an outage choice` | 1 failed: dataset "unknown" (ValueError instead of InvalidConfiguration) |
| Round 1, finding 5: integer booleans | `bool()`: the `1`/`0` arm made `if (false)` | `reads booleans` | 2 failed: datasets "0", "1" (InvalidConfiguration) |

Not broken: the published override in T001-AC13 is Laravel's translator reading `lang/vendor/password-policy`, not code of this task.

## Exercising the change

Not applicable: a library with no runnable surface; the Testbench feature tests run the rule through Laravel's validator, translator, config and HTTP client.

## Commands stopped at their limit

- None.

## Provisional picks

- None.

## Deviations from the plan

- None. T001-AC4 and the config defaults changed through P003 and grooming (T001-Q16, T001-Q19), not as deviations.

Implementation details the task leaves open, for the reviewer:
- `LaravelHttpClient` passes `laravel_data` and `on_stats` to the Guzzle client: the middleware and fakes on Laravel's handler stack read both, which `PendingRequest` normally adds (step 4).
- `fakeRange()` swaps in a fresh `Http` factory before faking, since Laravel answers with the first fake that matches; this is how a test registers its own answer over the one in `TestCase` (T001-Q21).
- The CI step "Resolve dependencies for this job's PHP" sets `platform.php` to the job's PHP: `composer.json` pins `platform.php` 8.2.0, and Testbench 11 needs PHP 8.3 (found in the copy).
- Error messages: "password-policy.blocklists.files must hold file paths.", "password-policy.breach_check.timeout must be a number of seconds greater than 0.", "<key> must be true or false (or 'true', 'false', '1', '0', 1, 0)." (the last follows core `src/PasswordPolicy.php:1081-1083`).

## Throwaway copy

1. `rsync -a --exclude .git --exclude '.env*' --exclude .phpunit.cache <repo>/ <copy>/` (vendor copied, not linked).
2. Copy back `vendor/orchestra/testbench-core/src/Bootstrap/stubs/.env.testbench`, which the `.env*` exclude drops.
3. Laravel 13: `composer config platform.php 8.5`, `composer require --no-update --dev orchestra/testbench:^11.0`, `composer require --no-update illuminate/support:^13.0`, `composer update --with-all-dependencies`.

## Review fixes, round 1

| # | Finding | What was done |
| --- | --- | --- |
| 1 | `hash_algorithm` not a string read as bcrypt | `PolicyFactory::policy()` throws `InvalidConfiguration` naming `password-policy.hash_algorithm` (T001-Q22); dataset added to `names a config value of the wrong type` |
| 2 | T001-Q18 order untested | Test `gives the missing-hashes error before a config error` (RuleTest) |
| 3 | Fallback locale untested | Test `uses the fallback locale before English`: locale `de`, fallback `ar` (MessagesTest) |
| 4 | Only null `on_unavailable` tested | Dataset `'maybe'` added to `needs an outage choice` (BreachCheckTest) |
| 5 | Integer booleans untested | `reads booleans the way the core does` became a dataset: `'false'`, `'0'`, `0`, `'true'`, `1` (ConfigTest) |
| 6 | README starter-kit snippet passes `[]` | Two snippets: registration with `for([...], [])`, reset and update with `forUser($user, [$user->getAuthPassword()])` (`README.md`) |
| 7 | No `failOnRisky` | `failOnRisky="true"` in `phpunit.xml`; a probe test with no assertions in the copy now exits 1 |
| 8 | No `declare(strict_types=1)` | Added to the five files in `src/` |

Fixed findings 6 to 8 on CompertMe's answer "fix them all" (2026-12-06). Verification after the round: 61 tests, 91 assertions on Laravel 12.75.0 and 13.45.0; PHPStan level max clean on both; `composer validate --strict` valid.

## Follow-ups

- `history` is read with PHP's `FILTER_VALIDATE_BOOL` in `PasswordPolicyRule::historyIsOn()`, while the core reads it with its own boolean rules; a value like `'yes'` is false there and an error in the core. Belongs with T001-Q17 if CompertMe wants it aligned.
- Push the repository and run the CI matrix to close T001-AC2 and T001-AC18.
