# T007 History rows per user model (v1.1.0)

| Field | Value |
| --- | --- |
| ID | T007 |
| Status | Done |
| Created | 2026-12-07 |
| Feature | [Laravel bridge](../roadmap-laravel-bridge.md) |
| Branch | feature/laravel-bridge |
| Depends on | T006 |
| PRDs | P004 (R2, R3), P005 (R1) |
| TDRs | TDR-001, TDR-002 |
| Docs changed | README.md |

## What

The history table names the user by the model's table and key instead of a foreign key on `users`, and the `HasPasswordHistory` trait deletes a user's rows with the user. Released as v1.1.0. (P005-R1, P004-R2)

Groomed on 2026-12-07 after the Fable review: P005 and TDR-002 replace the morph class with the table (T007-Q2).

## Why

Two user models with the same key share one set of history rows today (P004 Context). P005 ties a row to the user's table and key (P005-R1); TDR-001 decides the columns and the delete through the model event, and TDR-002 fills `user_type` from the table.

## How

### Files

| File | Change |
| --- | --- |
| `database/migrations/create_password_history_table.php` | `user_type` string and `user_id` unsigned big integer, index on `user_type`, `user_id`, `id`, no foreign key; comment for UUID and ULID keys (TDR-001) |
| `src/PasswordHistory.php` | Every query through one private `rows($user)` filtering on `user_type` and `user_id`; the insert writes `user_type`; new public `forget(Model $user)` (TDR-001) |
| `src/HasPasswordHistory.php` | `bootHasPasswordHistory()` registers a `deleted` listener that calls `forget()`, skipped while a soft-deleting model isn't force-deleting (P004-R2) |
| `README.md` | Setup step 2: the `user_type` (the user's table) and `user_id` columns and the one-line change for UUID or ULID keys, replacing the `foreignId` text; Password history: a query delete leaves the rows (P004-R3) |
| `tests/Pest.php`, `tests/Feature/HistoryTest.php`, `tests/Fixtures/AdminUser.php` | `savedHashes()` filters on `user_type`; the migration test checks the new columns and index and no foreign key; a second user model with the same key |

### Data

`password_history`: `id`, `user_type`, `user_id`, `hash`, `created_at`; index (`user_type`, `user_id`, `id`). Changed in place, no upgrade migration (P004-Q3).

### Interfaces

- `PasswordHistory::forget(Model $user): void`, public, on a class that isn't `@internal` (T002).

### Out of scope

- A command that deletes rows whose user is gone (P004-Q2).
- An upgrade migration for 1.0.x tables (P004-Q3).

## Acceptance criteria

- [x] **T007-AC1** Two user models on different tables with the same key keep separate rows, and deleting one leaves the other's (P005-R1).
- [x] **T007-AC2** Deleting a user through its model leaves no rows; a soft-deleted user keeps them, and a force delete removes them (P004-R2).
- [x] **T007-AC3** The published migration creates `id`, `user_type`, `user_id`, `hash`, `created_at`, the index on `user_type`, `user_id`, `id`, and no foreign key (TDR-001).
- [x] **T007-AC4** The README describes the `user_type` (the user's table) and `user_id` columns, the UUID or ULID change, and that a query delete leaves the rows (P004-R3, TDR-001).
- [x] **T007-AC5** Every existing history test passes on SQLite and on MySQL (T002).
- [x] **T007-AC6** A subclass on the same table reads the parent's saved hashes, and deleting it removes them (P005-R1).
- [x] **T007-AC7** Deleting a user works when the app has no history table (history off, or not migrated) (T007-Q2).

## Test plan

| Criterion | Level | Test |
| --- | --- | --- |
| AC1 | Feature | `HistoryTest`: "keeps the rows of two user models on different tables with the same key apart (P005-R1)" |
| AC2 | Feature | `HistoryTest`: "removes the rows when the user is deleted for good", "keeps the rows on a soft delete, and a force delete removes them" |
| AC3 | Feature | `HistoryTest`: "publishes the migration, which creates the table" |
| AC4 | Reviewer's check | README Setup step 2 and Password history |
| AC5 | Feature, CI | The suite, and the CI MySQL job |
| AC6 | Feature | `HistoryTest`: "gives a subclass on the same table the parent's rows (P005-R1)" |
| AC7 | Feature | `HistoryTest`: "deletes a user when the app has no history table" |

## Open questions

### T007-Q1: The request

CompertMe proposed morph columns for history after the debate, to ship after v1.0.3 as v1.1.0 (T006-Q1).

**Answer:** Accepted (stated: "Start v1.1.0"), decided by CompertMe on 2026-12-07.

### T007-Q2: Fable's advice before release

CompertMe asked Fable for advice before release ("Get advised by Fable."). Fable found: F1, deleting a user threw without a history table (blocker); F2, no upgrade note for 1.0.x; F3–F5, the morph class broke with `enforceMorphMap()`, a subclass on the same table, and a morph map added later; F6, tests missing for these; F7, the README nit already fixed.

**Answer:** Key by table (P005-Q1, TDR-002-Q1); no upgrade note (P005-Q3); F1 and F6 fixed in this task. Decided by CompertMe on 2026-12-07.

### T007-Q3: Codex's advice before release

CompertMe asked Codex (`gpt-6.2-sol`) for advice before release ("Get advised by Codex."). Codex found: F01, no upgrade migration for 1.0.x (blocker, against P004-Q3 and P005-Q3); F02, a key changed in memory and not saved deletes another user's rows; F03, two spellings of one table (`main.users`, or `Users` on case-sensitive MySQL) split or merge rows; F04, `hasTable()` reads through the read connection and Postgres `current_schema()`; F05, a schema-qualified user table on a prefixed connection breaks `whereKey()` (before v1.1.0); F06, the two-tables test didn't check the rule or the trim; F07, README gaps (`deleteQuietly()`, mixed key types, more than one connection, `deleteOrFail()`); F08, record errors.

**Answer:** F02, F06 and F08 fixed, and `deleteQuietly()` added to the README (F07), in this task; F01 stands as P004-Q3 and P005-Q3 decided; F03, F04, F05 and the rest of F07 not fixed: CompertMe judged them rare setups that don't affect apps now (stated: "أعتقد إن المشاكل دي نادرة الحدوث، ومش هتأثر علينا دلوقتي"), recorded as known limits. Decided by CompertMe on 2026-12-07.

## Status log

| Date | Status | Note |
| --- | --- | --- |
| 2026-12-07 | Draft | Planned at `27275c6`, after the code was built: the migration, `PasswordHistory`, the trait and the tests are in the working tree, unreviewed (172 tests pass, PHPStan clean, each rule broken once and its test failed). Waits on P004 and TDR-001 being Accepted; README changes for AC4 not made yet. |
| 2026-12-07 | Ready | P004 and TDR-001 accepted by CompertMe. |
| 2026-12-07 | In Progress | Base `27275c6`. The code built before planning is kept; the README changes for AC4 are left. |
| 2026-12-07 | In Review | README changed for AC4; 172 tests pass, PHPStan clean, history tests pass on MySQL; 3 breaks each failed their test. |
| 2026-12-07 | Changes Requested | Review round 1: 0 Blocker, 2 Major, 1 Minor, 2 Nit |
| 2026-12-07 | In Review | Review fixes, round 1: findings 1–5 fixed; 172 tests pass, PHPStan clean. |
| 2026-12-07 | Approved | Review round 2: approved |
| 2026-12-07 | Approved | Review fixes, round 2: Nit 6 fixed (README paragraph moved), at CompertMe's request; README only, not re-reviewed. |
| 2026-12-07 | In Progress | Groomed after the Fable review (T007-Q2): P005 and TDR-002 accepted; AC1 reworded, AC6 and AC7 added. |
| 2026-12-07 | In Review | Table key and the no-table delete built; 174 tests pass, PHPStan clean, history tests pass on MySQL (30); 3 breaks each failed their test. Not re-reviewed. |
| 2026-12-07 | Approved | Review round 3: approved |
| 2026-12-07 | Approved | T007-AC4 reworded to the table column (P005-R1, TDR-002), as review round 3 noted; no meaning change to what was checked. |
| 2026-12-07 | Approved | Review fixes, round 3: Nit 7 fixed (the test drops `admins`), at CompertMe's request; test only, not re-reviewed. |
| 2026-12-07 | Approved | Codex advice (T007-Q3): F02, F06, F08 fixed; 175 tests pass, PHPStan clean, history tests pass on MySQL (31); not re-reviewed. |
| 2026-12-07 | Approved | F03, F04, F05 kept as known limits by CompertMe (T007-Q3); release v1.1.0 approved ("Yes, release"). |
| 2026-12-07 | Done | Commits `d82081b` and `88aafcd` (README) pushed to `main` and `feature/laravel-bridge`; CI runs 47807273100 and 47807334971 green (17 jobs); tag v1.1.0 on `88aafcd`, on Packagist. |
