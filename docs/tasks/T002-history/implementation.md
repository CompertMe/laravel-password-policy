# T002 Implementation

| Field | Value |
| --- | --- |
| Date | 2026-12-06 |
| Branch | feature/laravel-bridge |
| Base commit | 6029d7b |
| Group | none |
| Result | All local verification steps pass, MySQL included; the CI jobs (T002-AC16) have not run, since the repository has no remote |

## Summary

- `src/PasswordHistory.php`: `remember()` (lock the user's row, skip a repeated hash, insert, trim to `history_limit − 1`, in one transaction on the user's connection) and `hashesFor()` (current hash, then rows newest first).
- `src/HasPasswordHistory.php`: `rememberPassword()` and `passwordHistoryHashes()`.
- `src/LaravelHashVerifier.php`: `Hash::check()`, a `RuntimeException` counts as no match.
- `src/PolicyFactory.php`: the verifier for any driver other than `bcrypt`, `argon`, `argon2id`, whatever `hash_algorithm` and `max_bytes` say; `historyRowsToKeep()` reads `history` and `history_limit` after the core has checked them.
- `src/PasswordPolicyRule.php`: `forUser($user)` without hashes reads `hashesFor()` for an `Authenticatable` model.
- `database/migrations/create_password_history_table.php`, published with the tag `password-policy-migrations`; README section "Password history"; a MySQL CI job.

## Files changed

| Path | Change |
| --- | --- |
| `src/PasswordHistory.php`, `src/HasPasswordHistory.php`, `src/LaravelHashVerifier.php` | added |
| `src/PolicyFactory.php` | changed: `policy()` split into the verifier choice and `withByteLimit()`; `historyRowsToKeep()` added |
| `src/PasswordPolicyRule.php` | changed: step 7 |
| `src/PasswordPolicyServiceProvider.php` | changed: `PasswordHistory` singleton; `publishesMigrations()` under `password-policy-migrations`, file named `<date>_create_password_history_table.php` |
| `database/migrations/create_password_history_table.php` | added |
| `tests/TestCase.php` | changed: SQLite in memory with foreign keys on unless `DB_CONNECTION=mysql`; bcrypt rounds 4; Laravel's and the package's migrations |
| `tests/Pest.php` | changed: helpers `historyUser`, `changePassword`, `savedHashes` |
| `tests/Fixtures/HistoryUser.php`, `tests/Fixtures/SoftDeletingHistoryUser.php` | added |
| `tests/Feature/HistoryTest.php`, `HistoryVerifierTest.php`, `HistoryLockTest.php` | added |
| `.github/workflows/tests.yml` | changed: job `mysql` (MySQL 8.0 service, runs `HistoryLockTest.php`) |
| `README.md` | changed: "Password history" section; `forUser($user)` in the rule and starter-kit snippets |
| `composer.json` | changed: `illuminate/database` `^12.0\|^13.0` (deviation 1) |
| `phpstan.neon` | changed: path `tests/Fixtures` (deviation 2) |

## Acceptance criteria and stated behaviour → tests

| Criterion | Tests | Result |
| --- | --- | --- |
| T002-AC1 | `saves the replaced hash and not the new one` (HistoryTest) | Pass |
| T002-AC2 | `saves nothing when the app changes the password without remember()` | Pass |
| T002-AC3 | `saves the same current hash once` | Pass |
| T002-AC4 | `saves nothing while history is off` | Pass |
| T002-AC5 | `keeps the history limit minus one rows, trimming only on save`, `keeps no rows with a history limit of 1` | Pass |
| T002-AC6 | `removes the rows when the user is deleted for good`, `keeps the rows on a soft delete, and a force delete removes them` | Pass |
| T002-AC7 | `gives the current hash, then the saved ones newest first` (class and trait) | Pass |
| T002-AC8 | `checks forUser() against the saved hashes when none are passed`, `still needs hashes for a user that is not a model` | Pass |
| T002-AC9 | `finds a reused password with the core's verifier under bcrypt` (current hash, saved row), `keeps the core's verifier under bcrypt, which matches an Argon2id row`, `finds a reused password with the Laravel hasher for a custom driver` (`hash_algorithm`, `max_bytes`) (HistoryVerifierTest) | Pass |
| T002-AC10 | `counts a hash the hasher refuses as no match`, `lets any other hasher exception reach the app` | Pass |
| T002-AC11 | `skips a null or blank current hash` (null, blank), `refuses a user that is not saved yet` | Pass |
| T002-AC12 | `waits for a lock held on the user and adds no row` (HistoryLockTest, MySQL only): the timeout must come from the `for update` query | Pass on MySQL 8.0; skipped on SQLite |
| T002-AC13 | `rolls the insert back when the trim fails` (SQLite trigger) | Pass on SQLite; skipped on MySQL |
| T002-AC14 | `publishes the migration, which creates the table` (columns, FK, and the `user_id, id` index) | Pass on SQLite and MySQL |
| T002-AC15 | Manual check by the reviewer: `README.md` "Password history" | Not run (reviewer's check) |
| T002-AC16 | CI | Not run: no remote |

## Verification

| Step | Check | Command | Result | Time |
| --- | --- | --- | --- | --- |
| 6–7 | Tests, SQLite | `vendor/bin/pest` | Pass: 84 passed, 1 skipped (the MySQL lock test), 140 assertions (Laravel 12.75.0, PHP 8.5), review round 1 | — |
| 6–7 | History tests, MySQL 8.0 (throwaway server, port 3307) | `DB_CONNECTION=mysql … vendor/bin/pest tests/Feature/HistoryLockTest.php tests/Feature/HistoryTest.php tests/Feature/HistoryVerifierTest.php`, run twice on one database | Pass both runs: 23 passed, 1 skipped (the SQLite trigger test), review round 1 | — |
| 6–7 | Laravel 13 (throwaway copy, step 3 of T001's "Throwaway copy") | `vendor/bin/pest`; the lock test on MySQL; `vendor/bin/phpstan analyse` | Pass: 84 passed, 1 skipped (13.45.0); lock test passed; no errors, review round 1 | — |
| 5 | Static analysis | `vendor/bin/phpstan analyse --memory-limit=1G` | Pass: no errors (level max, `src`, `config`, `tests/Fixtures`) | — |
| 2 | Manifest, workflow | `composer validate --strict`; `vendor/bin/yaml-lint .github/workflows/tests.yml` | Pass | — |

## Tests fail without the code

All in a throwaway copy at `~/.cache/agent-runs/laravel-password-policy-T002/T002` (deleted).

| Rule or outcome | Break | Tests run | Failure |
| --- | --- | --- | --- |
| T002-AC1 insert | `remember()`: insert skipped | `T002-AC1` | Failed asserting that two arrays are identical. |
| T002-AC3 repeated hash | newest-row check made `if (false)` | `T002-AC3` | Failed asserting that two arrays are identical. |
| T002-AC4 history off | `$keep === null` check removed (`$keep ??= 4`) | `T002-AC4` | Failed asserting that two arrays are identical. |
| T002-AC5 trim | delete of stale rows removed | `T002-AC5` | 2 failed: two arrays not identical |
| T002-AC5 limit minus one | `historyRowsToKeep()`: `- 1` removed | `T002-AC5` | 2 failed |
| T002-AC5 oldest first | stale rows ordered by `id` ascending | `T002-AC5` | 1 failed |
| T002-AC6 cascade | `cascadeOnDelete()` removed from the migration | `T002-AC6` | 2 failed: QueryException (foreign key) |
| T002-AC7 newest first | `hashesFor()` ordered ascending | `T002-AC7` | Failed asserting that two arrays are identical. |
| T002-AC7 current first | current hash left out of `hashesFor()` | `T002-AC7` | Failed asserting that two arrays are identical. |
| T002-AC8 forUser reads history | `forUser` branch always throws | `T002-AC8` | 1 failed: InvalidConfiguration |
| T002-AC9 verifier for a custom driver | verifier never applied | `T002-AC9` | 2 failed: datasets `hash_algorithm`, `max_bytes` |
| T002-AC9 whatever `max_bytes` says | verifier skipped when `max_bytes` is set | `T002-AC9` | 1 failed: dataset `max_bytes` |
| T002-AC10 refused hash | `catch (RuntimeException)` → `catch (\DomainException)` | `T002-AC10` | 1 failed: RuntimeException |
| T002-AC10 other exceptions | `catch (RuntimeException)` → `catch (\Throwable)` | `T002-AC10` | Failed asserting that exception of type "LogicException" is thrown. |
| T002-AC11 blank on save | `trim($hash) === ''` check removed | `T002-AC11` | 2 failed: datasets null, blank |
| T002-AC11 blank in `hashesFor()` | current hash always included | `T002-AC11` | 2 failed |
| T002-AC11 unsaved user | key check made `if (false)` | `T002-AC11` | QueryException (NOT NULL `user_id`) instead of LogicException |
| T002-AC12 lock | `lockForUpdate()` line removed (MySQL) | `T002-AC12` | 1 failed: the timeout came from the insert's foreign key check, not a `for update` query. The first version of the test passed this break; it now asserts the query |
| T002-AC13 transaction | `$db->transaction()` removed | `T002-AC13` | 1 failed |
| Round 1, finding 1: core verifier under bcrypt | `policy()` applies `LaravelHashVerifier` for every driver | `T002-AC9` | 1 failed: `keeps the core's verifier under bcrypt…`, arrays not identical |
| Round 1, finding 4: index | `$table->index(['user_id', 'id'])` removed | `T002-AC14` | Failed asserting that an array contains `['user_id', 'id']` |
| T002-AC14 publish tag | tag renamed | `T002-AC14` | Failed asserting that actual size 0 matches expected size 1. |

Round 1, finding 2 (`newQueryWithoutScopes()` for the lock) has no test that fails without it. On MySQL 8.0 the break (`newQuery()`) passed both a soft-deleted user and a user hidden by a global scope on the unique `email` column, under REPEATABLE READ and READ COMMITTED: `whereKey()` makes InnoDB look the row up by primary key and lock it before the scope's condition is checked. Those two test cases were removed, as they can't fail. The fix matters on databases that filter before locking (PostgreSQL), which CI doesn't run.

## Exercising the change

Not applicable: a library with no runnable surface. The feature tests save and read history through Eloquent on SQLite and MySQL, and run the rule through Laravel's validator.

## Commands stopped at their limit

- None.

## Provisional picks

- None.

## Deviations from the plan

1. `composer.json` gets `illuminate/database` `^12.0|^13.0`: `PasswordHistory` uses Eloquent and the query builder, and the package required only `illuminate/support`, `http`, `translation`, `validation`. Not in the task's Files. Approved by CompertMe on 2026-12-06: "موافق على الاتنين".
2. `phpstan.neon` adds `tests/Fixtures` to its paths: PHPStan skips a trait no analysed class uses (`trait.unused`), and the fixture user is the only class using `HasPasswordHistory`. Not in the task's Files. Approved by CompertMe on 2026-12-06: "موافق على الاتنين".

## Choices the code makes

- `remember()` checks for a saved user before it checks `history`, so an unsaved user throws even with history off (Interfaces states the error without a condition).
- The transaction and the lock run on the user's connection (`$user->getConnection()`), which is `DB::transaction()` for an app with one connection.
- `HistoryTest`'s AC14 test rolls back the migration it runs, so a persistent MySQL database is left as found.

## Throwaway copy

As T001's "Throwaway copy", plus a MySQL 8.0 server started from Homebrew's `mysqld` with `--initialize-insecure` and a data folder in the session scratchpad, port 3307, stopped and deleted afterwards.

## Review fixes, round 1

| # | Finding | What was done |
| --- | --- | --- |
| 1 | Major: no test that the core's verifier stays under bcrypt | Test `keeps the core's verifier under bcrypt, which matches an Argon2id row` (HistoryVerifierTest), with `hashing.bcrypt.verify` true |
| 2 | Minor: the lock query applies global scopes | `newQueryWithoutScopes()` in `PasswordHistory::remember()`; no failing test possible on MySQL (see "Tests fail without the code") |
| 3 | Minor: README `forUser($user)` needs the history table | `README.md`: the rule list, the hashes sentence and the starter-kit snippet say it needs the migration, and what to pass without it |
| 4 | Minor: index untested | AC14 test asserts `Schema::getIndexes()` holds `['user_id', 'id']` |
| 5 | Nit: `throw` indentation | `src/PasswordPolicyRule.php`: message lines one level deeper, `)` aligned |

Fixed on CompertMe's answer "صلّحهم كلهم" (2026-12-06).

## Follow-ups

- `PasswordPolicyRule::historyIsOn()` still reads `history` with `FILTER_VALIDATE_BOOL` (T001 follow-up), while `remember()` reads it the core's way through `PolicyFactory::historyRowsToKeep()`.
- Push the repository and run CI to close T002-AC16.
