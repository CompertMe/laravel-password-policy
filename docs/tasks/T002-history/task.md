# T002 History table and hash verifier

| Field | Value |
| --- | --- |
| ID | T002 |
| Status | Done |
| Created | 2026-12-06 |
| Feature | [Laravel bridge](../roadmap-laravel-bridge.md) |
| Branch | feature/laravel-bridge |
| Depends on | T001 |
| PRDs | P001 (R9 hashes part, R10, R11, R14, R15, R17, R19–R21, R34, R35, R37, R38) |
| TDRs | Core TDR-001, core TDR-009 |
| Docs changed | — |

## What

The app keeps each user's previous password hashes in a table and the rule checks a new password against them, with the hasher the app's `hashing.driver` uses. (P001-R9, P001-R10, P001-R14)

- `PasswordHistory`: `remember($user)` saves the hash being replaced; `hashesFor($user)` gives the current hash, then the saved ones, newest first.
- `HasPasswordHistory`: a trait for the user model that calls the two methods.
- The `password_history` table as a publishable migration.
- A history verifier over Laravel's `Hash` for drivers other than bcrypt and Argon.
- `PasswordPolicyRule::forUser($user)` reads the user's hashes when none are passed.
- README: history after install, where to call the save, UUID keys.

## Why

P001 asks for the history table, manual saving and the verifier that follows the driver (P001-R9–R11, P001-R14–R21, P001-R34, P001-R35, P001-R37, P001-R38). T001 left them to this task: "The history table, the hashes helper, the verifier and `forUser` reading hashes from the user: S2" (T001, Out of scope). The install command (S4) publishes this task's migration (P002-R15).

## How

### Files

| Path | Change | Source |
| --- | --- | --- |
| `src/PasswordHistory.php` (new) | `remember()` and `hashesFor()` | (P001-R9, P001-R15, P001-R17, P001-R19, P001-R34, P001-R37, P001-R38, T002-Q1, T002-Q3) |
| `src/HasPasswordHistory.php` (new) | Trait: `rememberPassword()` and `passwordHistoryHashes()` | (T002-Q1, T002-Q5) |
| `src/LaravelHashVerifier.php` (new, `@internal`) | The core's `HashVerifier` over Laravel's `Hash::check()` | (P001-R10, P001-R11) |
| `src/PolicyFactory.php` | Adds the verifier for drivers other than `bcrypt`, `argon`, `argon2id` | (P001-R10, T001 step 5) |
| `src/PasswordPolicyRule.php` | `forUser()` without hashes reads `hashesFor()` | (T002-Q6) |
| `src/PasswordPolicyServiceProvider.php` | Binds `PasswordHistory` as a singleton; publishes the migration | (T002-Q4) |
| `database/migrations/create_password_history_table.php` (new) | The table below | (P001-R14, T002-Q2) |
| `tests/Feature/HistoryTest.php`, `tests/Feature/HistoryVerifierTest.php`, `tests/Feature/HistoryLockTest.php` (new) | The tests in the Test plan | (roadmap-laravel-bridge-Q3) |
| `tests/TestCase.php` | Runs Laravel's and the package's migrations for the history tests | (roadmap-laravel-bridge-Q3) |
| `.github/workflows/tests.yml` | A job with a MySQL service that runs `HistoryLockTest` | (T002-Q9) |
| `README.md` | The history section below | (P001-R21, P001-R35, T002-Q2, T002-Q3) |

### Data

Table `password_history` (T002-Q2):

| Column | Type |
| --- | --- |
| `id` | `id()` |
| `user_id` | `foreignId()`, constrained to `users`, `cascadeOnDelete()` |
| `hash` | `string` |
| `created_at` | `timestamp` |

Index on `user_id`, `id`. The FK removes the rows when a user is deleted for good; a soft delete doesn't touch them (P001-R20, T002-Q2). An app with UUID or ULID keys changes `foreignId` to `foreignUuid` or `foreignUlid` in the published migration (T002-Q2).

### Interfaces

**`CompertMe\LaravelPasswordPolicy\PasswordHistory`** (container singleton) (T002-Q1):

- `remember(Authenticatable&Model $user): void`: saves `$user->getAuthPassword()` as a row; call it before the new hash is stored (P001-R17, P001-R37).
- `hashesFor(Authenticatable&Model $user): list<string>`: `getAuthPassword()` first, then the user's rows, newest first (P001-R9).

**Trait `CompertMe\LaravelPasswordPolicy\HasPasswordHistory`** (T002-Q1, T002-Q5): `rememberPassword(): void` calls `remember($this)`; `passwordHistoryHashes(): array` returns `hashesFor($this)`.

**Publish tag** `password-policy-migrations` (T002-Q4, T002-Q10).

**Errors:** `remember()` with a user that has no key throws `LogicException`: "PasswordHistory::remember() needs a saved user: call it before the new password is stored, not before the user is created." (T002-Q8, T002-Q10)

### Steps and rules

1. **Save.** `remember($user)` does nothing while `history` is off (P001-R38) and when `getAuthPassword()` is null or blank (T002-Q7). Otherwise, in one `DB::transaction()`: lock the user's row with `lockForUpdate()`; read the user's newest row; if its hash equals the current hash, stop (P001-R34); else insert the current hash, then delete the user's rows beyond `history_limit − 1`, oldest first, by `id` (P001-R17, P001-R19, T002-Q3).
2. **Failures** reach the app: the transaction rolls back the insert and the trim together (T002-Q3).
3. **Hashes.** `hashesFor($user)` returns `getAuthPassword()` (left out when null or blank) and the user's rows ordered by `id` descending (P001-R9, T002-Q7).
4. **Trim only on save:** lowering `history_limit` deletes nothing until the next `remember()` (P001-R19).
5. **Verifier.** `PolicyFactory::policy()` reads `hashing.driver` on every check; for any driver other than `bcrypt`, `argon` and `argon2id` it applies `withHashVerifier(new LaravelHashVerifier)`, whatever `hash_algorithm` and `max_bytes` say; otherwise the core's own verifier stays (P001-R10, P001 Examples).
6. **Refused hashes.** `LaravelHashVerifier::verify()` returns `Hash::check($password, $hash)`; a `false` or a `RuntimeException` counts as no match; any other exception is not caught (P001-R11).
7. **Rule.** `forUser($user)` without hashes: when `$user` is an `Authenticatable` model, the rule uses `hashesFor($user)`; otherwise T001's missing-hashes error stays while `history` is on (T002-Q6, T001 step 6).
8. **Lock test.** `HistoryLockTest` runs only when `DB_CONNECTION` is `mysql`: a second connection holds `lockForUpdate()` on the user, and `remember()` with `innodb_lock_wait_timeout` 1 fails with a lock-wait error (T002-Q9).

### Out of scope

- Publishing the migration from the install command: S4 (P002-R15).
- A model observer or any automatic saving (P001-R15, P001-Q26).
- Rehashing on login, and any change to how the app hashes or stores passwords (P001-R1).

Unchanged: T001's rule, config and messages, apart from step 5 and step 7.

## Acceptance criteria

- [x] **T002-AC1** Given a user with password A, when the app calls `remember($user)` and then stores password B, then the table holds one row with A's hash and none with B's. (P001-R14, P001-R15, P001-R17, P001-R37)
- [x] **T002-AC2** Given a password change without `remember()`, then no row is added. (P001-R15)
- [x] **T002-AC3** Given `remember()` called twice with the same current hash, then the user has one row. (P001-R34)
- [x] **T002-AC4** Given `history` false, when `remember()` runs, then no row is added. (P001-R38)
- [x] **T002-AC5** Given `history_limit` 5, when a sixth password change is saved, then the user has 4 rows and the oldest is gone; given the limit lowered to 2, then no row is deleted until the next `remember()`, which leaves 1; given `history_limit` 1, then `remember()` leaves 0 rows. (P001-R19)
- [x] **T002-AC6** Given a user with rows, when the user is deleted for good, then the rows are gone; when a soft-deleting user is soft-deleted, then the rows stay, and a force delete removes them. (P001-R20)
- [x] **T002-AC7** Given a user with three saved rows, when `hashesFor($user)` runs, then it returns `getAuthPassword()` first, then the rows newest first; the trait's methods give the same results. (P001-R9, T002-Q1)
- [x] **T002-AC8** Given `forUser($user)` without hashes and `history` true, when the password matches a saved row, then it fails with `recently_used`; given a user that isn't an `Authenticatable` model, then T001's missing-hashes error is thrown. (P001-R9, T002-Q6)
- [x] **T002-AC9** Given `hashing.driver` `bcrypt`, when the password matches the current hash or a row, then it fails with `recently_used` through the core's verifier; given a custom driver with `hash_algorithm` set, then it fails through the Laravel hasher. (P001-R10)
- [x] **T002-AC10** Given a custom driver whose hasher returns false for one row and throws `RuntimeException` for another, when a later row matches, then the password fails with `recently_used` and no error is raised; given the hasher throwing another exception, then it reaches the app. (P001-R11)
- [x] **T002-AC11** Given a user whose `getAuthPassword()` is null or blank, when `remember()` runs, then no row is added and `hashesFor()` leaves it out; given an unsaved user, then `LogicException` is thrown. (T002-Q7, T002-Q8)
- [x] **T002-AC12** Given MySQL and a second connection holding a lock on the user's row, when `remember()` runs, then it waits and fails with a lock-wait error, and no row is added. (T002-Q3, T002-Q9)
- [x] **T002-AC13** Given the trim failing after the insert, when `remember()` runs, then the exception reaches the app and the insert is rolled back. (T002-Q3)
- [x] **T002-AC14** Given `vendor:publish --tag=password-policy-migrations`, then the migration is copied, and after `migrate` the table has the columns and the FK in Data. (P001-R14, T002-Q2, T002-Q4)
- [ ] **T002-AC15** Given the README, then it says only the current password is known after install, shows `rememberPassword()` before the password is stored in Fortify's `UpdateUserPassword` and `ResetUserPassword` actions and the starter kit's `SecurityController::update()`, inside one `DB::transaction()`, and says how to change the migration for UUID or ULID keys. (P001-R21, P001-R35, T002-Q2, T002-Q3, S1, S3)
- [ ] **T002-AC16** Given CI, then the suite, the MySQL job and PHPStan at level `max` pass. (roadmap-laravel-bridge-Q3, T002-Q9)

## Test plan

| Criterion | Level | Test |
| --- | --- | --- |
| T002-AC1–AC7, AC11, AC13 | Feature (Testbench, SQLite in memory) | `loadLaravelMigrations()` and the package migration; a `User` model with the trait; AC6 with a soft-deleting user model; AC13 with a trigger or a dropped column that makes the delete fail |
| T002-AC8–AC10 | Feature | `Hash::extend('legacy', …)` with a hasher that returns false, throws `RuntimeException`, or throws `LogicException` per hash |
| T002-AC12 | Feature, MySQL job only | Two connections; `innodb_lock_wait_timeout` 1 on the second |
| T002-AC14 | Feature | `artisan('vendor:publish', …)`, then `Schema::getColumns()` and `Schema::getForeignKeys()` |
| T002-AC15 | Manual check | The reviewer reads the README |
| T002-AC16 | CI | The matrix, the MySQL job and the PHPStan job |

## Open questions

### T002-Q1: How does the app save and read history?

- **A.** One class, `PasswordHistory`, with `remember($user)` and `hashesFor($user)`; `forUser($user)` without hashes reads `hashesFor()` **(Recommended)**
- **B.** A trait on the user model with `rememberPassword()` and `passwordHashes()`
- **C.** Both: the class, and the trait as a shortcut to it

**Recommendation:** A. P001-R9 asks for "a way to get a user's hashes", and P001-R37 says the save takes the user.

**Answer:** C (stated), decided by CompertMe on 2026-12-06.

### T002-Q2: What is the table, and how do UUID or ULID user keys work?

- **A.** `password_history` (id, user_id `foreignId` constrained to `users` with `cascadeOnDelete`, hash, created_at); a hard delete removes the rows and a soft delete doesn't, with no observer (P001-R20); apps with UUID or ULID keys edit the published migration, and the README says so **(Recommended)**
- **B.** Morph columns without a FK
- **C.** A string `user_id` without a FK

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T002-Q3: What happens when two saves for one user arrive at once, or a save fails?

- **A.** Insert and trim in one transaction after `lockForUpdate()` on the user's row, so the second doesn't add the same hash (P001-R34); exceptions reach the app; the README shows the save and the password change in one `DB::transaction()` **(Recommended)**
- **B.** A transaction without the lock

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T002-Q4: How does the migration reach the app?

- **A.** Published only, with the tag `password-policy-migrations`; the install command publishes it (P002-R15) **(Recommended)**
- **B.** Loaded automatically with `loadMigrationsFrom()`

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T002-Q5: What are the trait and its methods called?

- **A.** `HasPasswordHistory`, with `rememberPassword()` and `passwordHistoryHashes()`, following `HasPasswordPolicyWords` (T001-Q12) **(Recommended)**
- **B.** `RemembersPasswords`, with `rememberCurrentPassword()` and `previousPasswordHashes()`

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T002-Q6: Where do `forUser($user)`'s hashes come from when none are passed?

- **A.** From `hashesFor($user)` when the user is an `Authenticatable` model; otherwise T001's error while `history` is on **(Recommended)**
- **B.** As T001: the developer always passes them

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T002-Q7: What does `remember()` do for a user with no current hash (null or blank)?

- **A.** Adds no row and raises no error, as the core skips null and blank hashes (S2) **(Recommended)**
- **B.** Throws

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T002-Q8: What does `remember()` do for a user not saved yet?

- **A.** Throws `LogicException`: the save comes before an existing user's password changes (P001-R37) **(Recommended)**
- **B.** Adds no row

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T002-Q9: How is the lock tested, when SQLite ignores `lockForUpdate()`?

- **A.** One CI job with a MySQL service; a test holds the lock from a second connection and shows `remember()` waits and fails with a lock-wait timeout after 1 second; the other tests stay on SQLite **(Recommended)**
- **B.** A test that watches for `select … for update` inside a transaction
- **C.** Code review only

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### T002-Q10: Chosen by the planner

- Publish tag `password-policy-migrations` (planner's choice, following T001's `password-policy-config` and `password-policy-translations`).
- Migration file `database/migrations/create_password_history_table.php` and class `LaravelHashVerifier` (planner's choice, following Laravel's `create_*_table` stubs and T001's `LaravelHttpClient`).
- The `LogicException` message in Interfaces (planner's choice, following T001-Q15's messages).
- Test files `HistoryTest.php`, `HistoryVerifierTest.php`, `HistoryLockTest.php` (planner's choice, following T001's `tests/Feature/*Test.php`).

## Sources

- S1: Laravel React starter kit docs (context7 `/laravel/react-starter-kit`, `_autodocs/api-reference/php-actions.md` and `php-controllers.md`): `app/Actions/Fortify/ResetUserPassword.php` `reset()` force-fills the password; `App\Http\Controllers\Settings\SecurityController::update()` runs `$request->user()->update(['password' => …])`.
- S3: Laravel Fortify stubs (context7 `/laravel/fortify`, `stubs/UpdateUserPassword.php`): `update()` validates, then `$user->forceFill(['password' => Hash::make(...)])->save()`.
- S2: Core `README.md:542` (1.0.1): "only null and blank hashes are skipped".

## Status log

| Date | Status | Note |
| --- | --- | --- |
| 2026-12-06 | Ready | Planned at f073a30 from roadmap sketch S2, while T001 is Changes Requested (implementation waits for it). Confirmed by CompertMe: 4 planner's choices shown, none changed; no planner's assumptions. |
| 2026-12-06 | In Progress | Implementation started at base 6029d7b on feature/laravel-bridge. Start gate passed: T001 Done; since f073a30 only T001's code and P003 (amends P001-R4, R5, not cited here) changed. |
| 2026-12-06 | In Review | Implemented; 83 tests on SQLite and the history tests on MySQL 8.0 pass on Laravel 12 and 13, PHPStan level max clean. T002-AC15 is the reviewer's manual check; T002-AC16 waits for CI. Deviations 1 and 2 (composer.json, phpstan.neon) approved by CompertMe the same day. |
| 2026-12-06 | Changes Requested | Review round 1: 0 Blocker, 1 Major, 3 Minor, 1 Nit |
| 2026-12-06 | In Review | Review fixes, round 1: findings 1 to 5 fixed; 84 tests on SQLite and 23 history tests on MySQL 8.0 pass on Laravel 12 and 13, PHPStan level max clean. Finding 2 has no failing test on MySQL (implementation record). |
| 2026-12-06 | Done | Committed on feature/laravel-bridge, kept local (no remote). Review fixes round 1 not re-reviewed: CompertMe asked to commit without it. T002-AC15 passed the reviewer's check; T002-AC16 waits for CI. |
