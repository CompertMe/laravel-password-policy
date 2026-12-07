# T007 implementation record

| Field | Value |
| --- | --- |
| Base commit | `27275c6` |
| Branch | feature/laravel-bridge |
| Date | 2026-12-07 |

The code was written before the task was planned (T007 Status log); the task's How was written from it and checked against P004 and TDR-001 once both were Accepted. The README change for AC4 was made after.

## Criteria to tests

| Criterion | Test | Result |
| --- | --- | --- |
| AC1 | `HistoryTest` "keeps the rows of two user models with the same key apart (P004-R1)" | Pass |
| AC2 | `HistoryTest` "removes the rows when the user is deleted for good (T002-AC6)", "keeps the rows on a soft delete, and a force delete removes them (T002-AC6)" | Pass |
| AC3 | `HistoryTest` "publishes the migration, which creates the table (T002-AC14)" | Pass |
| AC4 | Reviewer's check: README Setup step 2 and Password history | Written |
| AC5 | The suite on SQLite, and the history tests on MySQL 8.0 | Pass |

## Breaks

| Break, in place and restored | Test that failed |
| --- | --- |
| `rows()` without the `user_type` filter | AC1 test |
| The `deleted` listener doesn't call `forget()` | Both AC2 tests |
| The soft-delete guard's early return disabled (`&& false`), so a soft delete removes the rows | AC2 soft-delete test |

## Verification

- `vendor/bin/pest`: 172 passed, 1 skipped (410 assertions).
- `vendor/bin/phpstan`: no errors.
- MySQL 8.0 on port 3307 (throwaway): `HistoryLockTest`, `HistoryTest`, `HistoryVerifierTest`: 28 passed, 1 skipped (the SQLite-only trigger test).

## Files changed

`database/migrations/create_password_history_table.php`, `src/PasswordHistory.php`, `src/HasPasswordHistory.php`, `README.md`, `tests/Pest.php`, `tests/Feature/HistoryTest.php`, `tests/Fixtures/AdminUser.php`.

## Deviations

None.

## Follow-ups

- A query delete leaves rows (P004-R3); a prune command was declined (P004-Q2).
- Known limits, not fixed (T007-Q3): on MySQL with case-sensitive table names, two user tables whose names differ only in case share rows, as `user_type` compares case-insensitively (Codex F03); two spellings of one table (`main.users`, `users`) keep separate rows (F03); `forget()` checks the table through the read connection and, on PostgreSQL, the current schema only (F04); a schema-qualified user table on a prefixed connection breaks the current-hash lookup (F05, before v1.1.0).

## Review fixes, round 1

| Finding | Fix | Proof |
| --- | --- | --- |
| 1 Major: no test with two users of one model | The delete test saves rows for a second `HistoryUser` and checks they survive | Removing the `user_id` filter from `rows()` now fails that test |
| 2 Major: P004-R3 note not beside the save examples | One paragraph in Setup step 5, after the examples | README |
| 3 Minor: `morphMap()` added later | One sentence in Setup step 2 | README |
| 4 Nit: comments cite P001-A2 and P001-R20 | Cite P004-R1 and P004-R2 | `src/PasswordHistory.php`, `src/HasPasswordHistory.php` |
| 5 Nit: misleading `AdminUser` assertion | One-line comment | `tests/Feature/HistoryTest.php` |

Verification: `vendor/bin/pest` 172 passed, 1 skipped (412 assertions); `vendor/bin/phpstan` no errors. MySQL not re-run: the round changed one test and no query.

## Review fixes, round 2

| Finding | Fix | Proof |
| --- | --- | --- |
| 6 Nit: the delete paragraph split the examples from "Both examples store the password as typed" | Moved after that paragraph, still in Setup step 5 | README |

README only; no test or code changed.

## Fable review fixes (T007-Q2)

| Finding | Fix | Proof |
| --- | --- | --- |
| F1 blocker: delete threw without a history table | `forget()` returns when the table is missing | "deletes a user when the app has no history table"; the guard broken, it fails with a QueryException |
| F3, F4, F5: morph class | `user_type` holds `getTable()` (P005-R1, TDR-002); README step 2 reworded, the morph-map sentence removed | "gives a subclass on the same table the parent's rows"; `getMorphClass()` put back, it fails |
| F6: tests missing | `AdminUser` on its own `admins` table; subclass and no-table tests added | Removing the `user_type` filter fails the two-tables test |

Verification: `vendor/bin/pest` 174 passed, 1 skipped (417 assertions); `vendor/bin/phpstan` no errors; history tests on MySQL 8.0: 30 passed, 1 skipped.

Files changed in this round: `src/PasswordHistory.php`, `database/migrations/create_password_history_table.php`, `README.md`, `tests/Pest.php`, `tests/Feature/HistoryTest.php`, `tests/Fixtures/AdminUser.php`, `tests/Fixtures/SubclassUser.php` (new).


## Review fixes, round 3

| Finding | Fix | Proof |
| --- | --- | --- |
| 7 Nit: the `admins` table stayed after the two-tables test | Dropped in a `finally` block | On MySQL 8.0, only `migrations` is left after the history tests |

Verification: `vendor/bin/pest` 174 passed, 1 skipped (417 assertions); history tests on MySQL 8.0: 30 passed, 1 skipped.

## Codex advice fixes (T007-Q3)

| Finding | Fix | Proof |
| --- | --- | --- |
| F02: a key changed in memory and not saved | `forget()` deletes by `getOriginal()` of the key, the key Laravel deleted the row by | "deletes the rows of the key the user was deleted by, not one changed in memory"; with `getKey()` put back, it fails |
| F06: two-tables test | It checks each account refuses only its own saved password, and a trim at `history_limit` 1 on `admins` leaves the `users` rows | `HistoryTest` two-tables test |
| F07, part: `deleteQuietly()` | README Setup step 5 names it beside the query delete | README |
| F08: record errors | T007 What, Why and Files; the roadmap's Updated line; the break row above; the skip notes here and in T006 | Records |

Verification: `vendor/bin/pest` 175 passed, 1 skipped (424 assertions); `vendor/bin/phpstan` no errors; history tests on MySQL 8.0: 31 passed, 1 skipped; only `migrations` left after.

Files changed in this round: `src/PasswordHistory.php`, `README.md`, `tests/Feature/HistoryTest.php`, the records.
