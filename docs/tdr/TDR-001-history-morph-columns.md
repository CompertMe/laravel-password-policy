# TDR-001 History rows name the user by morph columns, with no foreign key

| Field | Value |
| --- | --- |
| ID | TDR-001 |
| Status | Accepted |
| Area | Data model |
| Created | 2026-12-07 |
| Related | P004 (R1 to R3). Amended by TDR-002 (what fills `user_type`) |
| Approved by | CompertMe, 2026-12-07 |

## Context

A history row belongs to a user by the user model's morph class and key (P004-R1). Deleting a user through its model deletes the rows, and a query delete leaves them (P004-R2, P004-R3). In 1.0.x the table had `user_id` with a foreign key on `users` and a cascade delete (S1). No app uses the package yet, so the migration is changed in place (P004-Q3).

## Decision

`password_history` gets a `user_type` string column and a `user_id` unsigned big integer column, with an index on `user_type`, `user_id` and `id`, and no foreign key. The `HasPasswordHistory` trait deletes the user's rows from the model's `deleted` event, unless the model is being soft-deleted (S2, TDR-001-Q1).

## Why

- A foreign key points at one table, and a row may belong to a user in any table (P004-R1).
- The trait is already required on the user model for `rememberPassword()`, so the delete runs wherever history is saved (S3).
- The index matches the newest-first read and trim of one user's rows (S2).

## Rules

- Every query on `password_history` filters on `user_type` (from `getMorphClass()`) and `user_id` together (P004-R1).
- The table has no foreign key (P004-R1).
- The rows are deleted from the `deleted` model event, and a soft delete keeps them (P004-R2).
- The migration's comment tells apps with UUID or ULID keys to change `user_id` to `uuid()` or `ulid()` (TDR-001-Q1).

## Alternatives considered

| Option | Why not |
| --- | --- |
| Laravel's `morphs('user')` | Adds its own index on `user_type` and `user_id` without `id`, and needs `uuidMorphs()` or `ulidMorphs()` for other key types (TDR-001-Q1). |
| `user_id` with a foreign key, as 1.0.x | Two user models with the same key share rows (P004-Q1). |

## Consequences

- Gain: two user models keep separate history (P004-R1).
- Cost: a query delete leaves rows behind; the README says so (P004-R3).
- Cost: the database no longer checks that a row's user exists (TDR-001-Q2).

## Revisit when

- None given (TDR-001-Q2).

## Open questions

### TDR-001-Q1: Which columns hold the user?

- **A.** `user_type` string and `user_id` unsigned big integer, indexed with `id`; UUID and ULID apps change one line **(Recommended)**
- **B.** Laravel's `morphs('user')`

**Recommendation:** A. The index serves the newest-first query, and one line changes for other key types.
**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-07.

### TDR-001-Q2: Which consequences hold, and what would reopen it?

- **A.** Gain: separate history per user model. Costs: query deletes leave rows; no database check that the user exists. Revisit: none **(Recommended)**

**Recommendation:** A.
**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-07.

## Sources

- S1: `database/migrations/create_password_history_table.php` at v1.0.3 (`27275c6`): `$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();`.
- S2: `database/migrations/create_password_history_table.php` and `src/HasPasswordHistory.php` in the working tree on `feature/laravel-bridge`, 2026-12-07.
- S3: `README.md`, Setup step 3: the user model uses `HasPasswordHistory` for `rememberPassword()`.
