# T002 Review

## Round 1 (2026-12-06)

Verdict: Changes Requested

Reviewed every file changed since 6029d7b (uncommitted and untracked), the task, the implementation record, P001 and the core's verifier. The code does what the task says, and all checks pass on SQLite and on MySQL 8.0; one Major remains: the test for T002-AC9's "through the core's verifier" passes when the core's verifier is replaced.

Reviewer: subagent (independent of the implementation)

### Checks run

| Check | Command | Result |
| --- | --- | --- |
| Tests, SQLite | `vendor/bin/pest` | Pass: 83 passed, 1 skipped (lock test), 138 assertions |
| History tests, MySQL 8.0 (throwaway server, port 3307) | `DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3307 DB_DATABASE=testing DB_USERNAME=root DB_PASSWORD= vendor/bin/pest tests/Feature/HistoryLockTest.php tests/Feature/HistoryTest.php tests/Feature/HistoryVerifierTest.php` | Pass: 22 passed, 1 skipped (SQLite trigger test), 47 assertions; only `migrations` left in the database |
| Static analysis | `vendor/bin/phpstan analyse --memory-limit=1G` | Pass: no errors |
| Manifest | `composer validate --strict` | Pass |
| Breaks in a throwaway copy | see E below | 3 of the record's rows reproduce; 1 new break passes the tests (finding 1) |
| CI (T002-AC16) | not run | The repository has no remote |

### Findings

| # | Severity | File:line | Rule | Finding | Fix |
| --- | --- | --- | --- | --- | --- |
| 1 | Major | `tests/Feature/HistoryVerifierTest.php:46` | E3, T002-AC9 ("through the core's verifier"), task step 5 | Under `bcrypt` the test uses bcrypt hashes, which Laravel's `Hash::check()` also matches. Break: `src/PolicyFactory.php:42` changed to `return $policy->withHashVerifier(new LaravelHashVerifier);` (Laravel verifier for every driver); `HistoryVerifierTest` and `HistoryTest` still pass (22 passed). The difference is real: with `hashing.bcrypt.verify` true (Laravel's default), `BcryptHasher::check()` throws `RuntimeException` on an Argon2id row, which `LaravelHashVerifier` turns into no match, while the core's `NativeHashVerifier` matches it. | Add a case under `hashing.driver` `bcrypt` whose matching row is `password_hash(REUSED, PASSWORD_ARGON2ID)` and assert `recently_used`; it fails if the Laravel verifier is applied to known drivers. |
| 2 | Minor | `src/PasswordHistory.php:46` | B6, D2 | The lock query uses `$user->newQuery()`, which applies the model's global scopes. For a soft-deleted user (`SoftDeletes`) or a user a tenant scope hides, the `select … for update` finds no row and locks nothing, so two saves at once are no longer serialised, with no error. | Lock with `$user->newQueryWithoutScopes()->whereKey($user->getKey())->lockForUpdate()->first()`. |
| 3 | Minor | `README.md:60`, `README.md:84-85` | A1 (README part), P001-R21 | The starter-kit snippet now uses `forUser($user)`, which reads `password_history` while `history` is on, and line 60 still says the hashes are needed. An app that follows "The rule" and "Starter kits" without the "Password history" section gets a `QueryException` (missing table) on every reset and update. | Say at the snippet (and at line 60) that `forUser($user)` without hashes needs the migration from "Password history", or keep `forUser($user, [$user->getAuthPassword()])` for apps that haven't published it. |
| 4 | Minor | `tests/Feature/HistoryTest.php:168` | E2, task Data ("Index on `user_id`, `id`") | The AC14 test checks the columns and the FK but not the `user_id, id` index the Data section names; removing `$table->index(['user_id', 'id'])` passes every test. Minor, not Major: the index is a schema property, not a stated behaviour, and AC14 names only the columns and the FK. | Assert `Schema::getIndexes('password_history')` holds an index on `['user_id', 'id']`. |
| 5 | Nit | `src/PasswordPolicyRule.php:80-83` | D6, PSR-12 §2.4 (indentation) | The arguments of `throw new InvalidConfiguration(` sit at the indentation of the ternary, and the closing `);` is deeper than its opening line. | Indent the two message lines one level deeper than `: throw new …(` and align `)` with it. |

### Outside this task

- None.

### Open points

- Findings 2 to 5 are Minor or Nit, and the project has no "Optional findings" convention row: CompertMe decides whether each is fixed or accepted.
- T002-AC15 (manual check by the reviewer): done, see B. T002-AC16 stays open until CI runs on a remote.

### Checked and fine

- A Task: every file in How is built; the two out-of-list files (`composer.json`, `phpstan.neon`) are deviations 1 and 2, approved by CompertMe on 2026-12-06; `tests/Pest.php` helpers and `tests/Fixtures/*` serve the Test plan; the record's files, test counts (83 passed, 1 skipped, 138 assertions) and deviations match the code. No extra features.
- B Behaviour: steps 1 to 7 hold: history off and blank hash skip the save; repeated newest hash skipped; insert then trim to `history_limit − 1` by `id`, in one transaction on the user's connection; trim only on save; `hashesFor()` current first, rows newest first; verifier for drivers other than bcrypt and Argon whatever `hash_algorithm` and `max_bytes` say; `RuntimeException` counts as no match and other exceptions pass; `forUser()` reads `hashesFor()` only for an `Authenticatable` model. The `LogicException` message matches Interfaces. B6: the two `remember()` calls for one user serialise on the user's row lock (finding 2 aside); the duplicate check after the lock is a plain read, which on InnoDB takes its snapshot after the wait, so the second call sees the first's row. T002-AC15: the README says only the current password is known after install, shows `rememberPassword()` before the store in `UpdateUserPassword`, `ResetUserPassword::reset()` and `SecurityController::update()`, each in one `DB::transaction()`, and says how to switch to `foreignUuid`/`foreignUlid`.
- C Project rules: core TDR-001 and TDR-009 (`LaravelHashVerifier` and `PolicyFactory` are `@internal`, `PasswordHistory` and the trait are public); the migration is published only (T002-Q4) and is reversible (`dropIfExists`); the CI change adds only the `mysql` job the task names; no change to merge or review rules. No project instruction file exists in the repository.
- D Code quality: names follow the task and T001's style; no dead code or debug output; `#[SensitiveParameter]` on the verifier's password; no raw SQL.
- E Tests: every criterion AC1 to AC14 has a test at the planned level, each tagged with its criterion. Breaks in a throwaway copy: `historyRowsToKeep()` without `- 1` fails both AC5 tests; `remember()` without the transaction fails AC13; on MySQL, `lockForUpdate()` removed fails AC12 on the `for update` assertion. The lock test forces the order with a second connection holding the lock, with no sleep. No existing test changed.
- F Performance and data: the history queries use the `user_id, id` index; the insert and the trim share one transaction; `hash` as `string(255)` fits bcrypt and Argon2 hashes.
- Laravel (L1 to L17): no routes, no request input, no raw SQL, no caches; L13 index present; L15 transaction present.
