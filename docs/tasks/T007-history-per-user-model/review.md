# T007 Review

## Round 3 (2026-12-07)

Verdict: Approved

Re-reviewed T007 against the new yardstick, P005-R1 and TDR-002, plus P004-R2, P004-R3 and the rest of TDR-001. I read `src/PasswordHistory.php`, `src/HasPasswordHistory.php`, the migration, `tests/Pest.php`, `tests/Feature/HistoryTest.php`, both fixtures and README Setup steps 2 and 5 in full, and went through the full checklist. `user_type` holds `getTable()` in the insert and in `rows()`, and nothing calls `getMorphClass()`. `forget()` skips a missing table. AC1, AC6 and AC7 each have a test that fails when its code is broken. One new Nit.

Reviewer: subagent with no access to the implementation conversation (fresh, has not seen the implementation)

### Checks run

| Check | Command | Result |
| --- | --- | --- |
| Tests, SQLite | `vendor/bin/pest` | Not re-run: the orchestrator's run on this tree, 174 passed, 1 skipped (417 assertions) |
| Static analysis | `vendor/bin/phpstan` | Not re-run: the orchestrator's run, no errors |
| MySQL 8.0, history tests | not re-run | The orchestrator's run: 30 passed, 1 skipped; no MySQL server started here |
| Breaks in a throwaway copy (scratchpad, deleted) | `vendor/bin/pest tests/Feature/HistoryTest.php` | `getMorphClass()` back in the insert and `rows()`: 9 failed, the subclass test (AC6) among them. `hasTable` guard removed: 1 failed, "deletes a user when the app has no history table" (AC7). Fix record rows reproduce |

### Earlier findings

| # | Severity | Status | Evidence |
| --- | --- | --- | --- |
| 3 | Minor | Fixed (superseded) | P005 removes the morph class; `README.md:64` now describes the table column, and morph maps no longer matter (TDR-002) |
| 6 | Nit | Fixed | `README.md:146`: the delete paragraph now follows "Both examples store the password as typed", still in step 5 |

Findings 1, 2, 4 and 5 stay Fixed (round 2); the code they cover still holds: the delete test at `tests/Feature/HistoryTest.php:132-143`, the README paragraph at line 146, the P004-R2 citation at `src/HasPasswordHistory.php:16` (the `rows()` comment now cites P005-R1), and the two-tables test replaces the `AdminUser` assertion of finding 5.

### New findings

| # | Severity | File:line | Rule | Finding | Fix |
| --- | --- | --- | --- | --- | --- |
| 7 | Nit | `tests/Feature/HistoryTest.php:83-90` | E4, the project's convention at `tests/Feature/HistoryTest.php:289` (migration test: "Leaves the database as the test found it, for the MySQL job") | The two-tables test creates an `admins` table and never drops it. On SQLite in memory that's harmless, but on MySQL the DDL commits and the table stays after the suite. The `dropIfExists` at the start only covers a rerun. | Drop `admins` at the end in a `try`/`finally`, as the migration test does. |

### Open points

- Finding 7 is a Nit and there is no "Optional findings" Conventions row: it is optional; CompertMe decides whether it is fixed or accepted.
- T007-AC4 still says "the morph columns", while P005 and TDR-002 make `user_type` hold the table name. The README follows P005; the criterion's wording is a planning record to correct, not a code finding.

### Checked and fine

- A Task: every file in the fix record changed as listed and no other code file. `SubclassUser` is new, as the record says. AC1, AC6 and AC7 tests are named as in the Test plan. No extra feature.
- B Behaviour: P005-R1, the insert (`src/PasswordHistory.php:62`), `rows()` (`:115`) and `savedHashes()` use `getTable()`, and a subclass with no `$table` of its own gets its own derived table name, which is consistent with "by table". P004-R2 and R3 unchanged. T007-Q2/AC7: `forget()` checks `hasTable` on the user's connection (prefix applied by the schema builder) and returns, so a delete works with history off or not migrated. P005-Q4: the rows stay on the user model's connection.
- C Project rules: TDR-002 (`user_type` kept, filled from `getTable()`, index unchanged, no `getMorphClass()` anywhere in `src/`), TDR-001 (no foreign key, `deleted` event, UUID/ULID comment) hold. The migration comment matches P005. No CI, merge or review rule touched.
- D Code quality: comments state the why; no dead code; values bound, none interpolated.
- E Tests: AC1 creates real rows for two models with equal keys on two tables and deletes one; AC6 drives the rule through `forUser()` and checks the delete; AC7 asserts the user is gone. Breaks above show each can fail. No test weakened.
- F Performance and data: `hasTable` adds one schema query per model delete; deletes are one row at a time through model events, so no list-page impact. Every history query uses the (`user_type`, `user_id`, `id`) index.
- Laravel: L1 to L11 don't apply. L13 index present. L15: the user delete and `forget()` stay two writes, as TDR-001 decides.

## Round 2 (2026-12-07)

Verdict: Approved

Reviewed the round 1 fixes: `tests/Feature/HistoryTest.php`, the comments in `src/PasswordHistory.php` and `src/HasPasswordHistory.php`, and README Setup steps 2 and 5, each file in full. All five findings are fixed; both round 1 breaks now fail the delete test. One new Nit on the README paragraph's position.

Reviewer: subagent with no access to the implementation conversation (fresh, has not seen the implementation)

### Checks run

| Check | Command | Result |
| --- | --- | --- |
| Tests, SQLite | `vendor/bin/pest` | Not re-run: the orchestrator's run on this tree, 172 passed, 1 skipped (412 assertions) |
| Static analysis | `vendor/bin/phpstan` | Not re-run: the orchestrator's run, no errors |
| Breaks in a throwaway copy (scratchpad, deleted) | `vendor/bin/pest` | `forget()` filtering on `user_type` only: 1 failed ("removes the rows ... and only that user's"). `rows()` without the `user_id` filter: 1 failed (same test) |

### Earlier findings

| # | Severity | Status | Evidence |
| --- | --- | --- | --- |
| 1 | Major | Fixed | "removes the rows when the user is deleted for good, and only that user's" (`tests/Feature/HistoryTest.php:98-110`) saves rows for a second `HistoryUser` and asserts they stay; both breaks above fail it |
| 2 | Major | Fixed | `README.md:144`, Setup step 5, right after the save examples (P004-R3) |
| 3 | Minor | Fixed | `README.md:64`: `user_type` holds `getMorphClass()`, and a later `morphMap()` entry leaves earlier rows unread |
| 4 | Nit | Fixed | `src/PasswordHistory.php:106` cites P004-R1; `src/HasPasswordHistory.php:16` cites P004-R2 |
| 5 | Nit | Fixed | Comment at `tests/Feature/HistoryTest.php:89` |

### New findings

| # | Severity | File:line | Rule | Finding | Fix |
| --- | --- | --- | --- | --- | --- |
| 6 | Nit | `README.md:144` | D1 | The new paragraph sits between two paragraphs about the examples, so "Both examples store the password as typed" (line 146) now follows the delete note rather than the examples. | Move the delete paragraph after the "Both examples" paragraph (still in step 5, beside the examples). |

### Open points

- Finding 6 is a Nit and there is no "Optional findings" Conventions row: it is optional; CompertMe decides whether it is fixed or accepted.

### Checked and fine

- A Task: the round changed only the files the fix record lists; no code behaviour changed (comments only in `src/`). The fix record's proof row reproduces.
- B Behaviour: unchanged since round 1; the README text in steps 2 and 5 matches the trait (model delete, soft delete, query delete).
- C Project rules: P004-R3 now met; TDR-001 untouched.
- D Code quality: comments cite the rules in force.
- E Tests: the delete test asserts both users' rows by value and count; the soft-delete test unchanged; no test weakened.
- F Performance and data: no query changed.

## Round 1 (2026-12-07)

Verdict: Changes Requested

Reviewed every code file changed since 27275c6 (uncommitted and untracked), the task, the implementation record, P004 R1 to R3 and TDR-001. The migration, `rows()`, `forget()` and the trait's `deleted` listener match TDR-001, and the record's breaks reproduce. Two Majors: no test fails when the `user_id` filter is dropped from `rows()`, so `forget()` deleting every user's rows of a model goes unnoticed, and the README's query-delete note isn't beside the save examples as P004-R3 says.

Reviewer: subagent with no access to the implementation conversation (fresh, has not seen the implementation)

### Checks run

| Check | Command | Result |
| --- | --- | --- |
| Tests, SQLite | `vendor/bin/pest` | Not re-run: the orchestrator's run on this working tree, 172 passed, 1 skipped |
| Static analysis | `vendor/bin/phpstan` | Not re-run: the orchestrator's run, no errors |
| MySQL 8.0, history tests | not re-run | The orchestrator's run passed; no MySQL server started here |
| Breaks in a throwaway copy (scratchpad, deleted) | `vendor/bin/pest` | Record row "`rows()` without the `user_type` filter" reproduces: AC1 test fails (1 failed, 20 passed in `HistoryTest`). `forget()` filtering on `user_type` only: 172 passed (finding 1). `rows()` without the `user_id` filter: 172 passed (finding 1) |

### Findings

| # | Severity | File:line | Rule | Finding | Fix |
| --- | --- | --- | --- | --- | --- |
| 1 | Major | `tests/Feature/HistoryTest.php:97-116` (code at `src/PasswordHistory.php:101-112`) | E2, E3, P004-R2 ("that user's rows"), TDR-001 rule "filters on `user_type` and `user_id` together", task How | No test has two users of the same model with saved rows. Break: delete `->where('user_id', $user->getKey())` from `rows()`, or make `forget()` filter on `user_type` only; the whole suite still passes (172 passed). Since T007 removed the cascade foreign key, `forget()` is the only delete path, so this break deletes every user's history when one user is deleted. | In the delete test, create a second `HistoryUser` with saved rows, delete the first, and assert `savedHashes($second)` is unchanged (and that `hashesFor($second)` doesn't hold the first user's hashes). |
| 2 | Major | `README.md:109-144` (note placed at `README.md:232`) | B1, P004-R3 ("the README says so beside the save examples") | The query-delete note is in Reference, Password history, about 90 lines after Setup step 5, which holds the save examples. The task's How put it there, which doesn't follow the rule's wording; T007-AC4 and P004's criterion are met. Rated Major rather than Minor because it is a PRD rule not met as written. | Add one sentence (or a link to Password history) in Setup step 5 saying a query delete such as `User::where(...)->delete()` leaves the rows, or have CompertMe amend P004-R3. |
| 3 | Minor | `README.md:64` | B5 | `user_type` stores `getMorphClass()`, so an app that adds the user model to `Relation::morphMap()` later reads none of the rows saved under the class name, and an app with `Relation::requireMorphMap()` and no entry gets an exception on save. Neither P004 nor the README covers this. | One README line in step 2: the column holds the morph class, so changing the morph map later loses the saved history. |
| 4 | Nit | `src/PasswordHistory.php:106`, `src/HasPasswordHistory.php:16` | D1, P004 Amends | The comments cite P001-A2 and P001-R20, which P004 folds and replaces. | Cite P004-R1 and P004-R2. |
| 5 | Nit | `tests/Feature/HistoryTest.php:84-90` | D1 | `AdminUser` shares the `users` table and is never saved, so the one hash `hashesFor($admin)` returns is `$user`'s current hash read by key, not an admin hash. The assertion is correct but reads as if it were the admin's. | Assert the admin's saved rows directly (for example the count of `password_history` rows with `user_type` `AdminUser`'s morph class is 0), or add a one-line comment. |

### Outside this task

- None.

### Open points

- Findings 3 to 5 are Minor and Nit, and there is no "Optional findings" Conventions row: they are listed as optional; CompertMe decides whether each is fixed or accepted.
- T007-AC4 (reviewer's check): README step 2 and Password history describe the morph columns, the UUID or ULID one-line change and the query delete; see finding 2 for where P004-R3 puts the last one.

### Checked and fine

- A Task: every file in How changed as listed and no other code file; `forget(Model $user)` public on the non-`@internal` `PasswordHistory`; no prune command or upgrade migration (out of scope, P004-Q2, P004-Q3). The record's files, test counts and "no deviations" match the code; its first break row reproduces.
- B Behaviour: P004-R1, every query (`remember()` read, insert, trim; `hashesFor()`; `forget()`) goes through `rows()` and the insert writes `user_type`. P004-R2, `deleted` fires inside `forceDelete()` while `isForceDeleting()` is true, and the guard skips only a soft delete. P004-R3 fires no model event, so rows stay. The trim's delete by `id` stays inside the locked transaction, unchanged from 1.0.3.
- C Project rules: TDR-001 columns, index (`user_type`, `user_id`, `id`), no foreign key, and the UUID or ULID comment on `user_id` are as decided. The migration is changed in place (P004-Q3). No CI, merge or review rule touched. No project instruction file in the repository.
- D Code quality: `rows()` removes the two duplicated query builders; no dead code or debug output; no input reaches SQL except bound values.
- E Tests: AC1, AC2 and AC3 have the planned tests and each can fail (AC1 by the record's break, AC2 per the record's two breaks, AC3 asserts columns, no foreign key and the index). `savedHashes()` filters on both columns. `failOnRisky` is on. No test weakened: the migration test's foreign-key assertions were replaced because TDR-001 removes the key.
- F Performance and data: every history query is served by the (`user_type`, `user_id`, `id`) index; no loop queries; the user delete and `forget()` are two writes outside one transaction, as TDR-001 decides (model event).
- Laravel: L1 to L11 don't apply (no route, request, upload or log). L13 index present. L15 as F. L16: new table definition, no upgrade (P004-Q3).
