# P004 Laravel bridge: history rows per user model

| Field | Value |
| --- | --- |
| ID | P004 |
| Status | Accepted |
| Area | Which user a history row belongs to, and when rows are deleted |
| Created | 2026-12-07 |
| Related | Amends P001 (R20) (P004-Q4). Amended by P005 (R1). Folds P001-A2 into P004-R1. Found by the package debate of 2026-12-06 (S1) |
| Approved by | CompertMe, 2026-12-07 |

## Context

The history table ties a row to a user by `user_id` alone, with a foreign key on `users` that deletes the rows with the user (S2). An app with two user models, such as `User` and `Admin` behind two guards, can have a user and an admin with the same key, and they then read and trim one shared set of rows (S1). P001-A2 decided that a row belongs to a user by the user model's morph class and key (P004-Q1). A row that names a model class can't have a foreign key to one table, so the database no longer deletes the rows, and P001-R20 has to say how they're deleted (P004-Q2).

## Decision

A history row names the user model's morph class and key, and the bridge deletes a user's rows when the model is deleted for good. A delete that skips model events leaves the rows, and the README says so (P004-Q1, P004-Q2).

## Rules

- **P004-R1** A history row belongs to a user by the user model's morph class and key, so two user models whose keys are equal keep separate rows (P001-A2, P004-Q1).
- **P004-R2** Deleting a user through its model deletes that user's rows; a soft-deleted user keeps them until the user is deleted for good (P001-R20, P004-Q2).
- **P004-R3** A delete that fires no model event, such as a query delete, leaves that user's rows, and the README says so beside the save examples (P004-Q2).

## Amends

| P001 rule or addition | Replaced by | Source |
| --- | --- | --- |
| P001-R20 | P004-R2, P004-R3 | (P004-Q2) |
| P001-A2 | P004-R1 (folded) | (P004-Q1) |
| P001 criterion "Deleting a user leaves no rows for that user" | Replaced by this PRD's second and third criteria | (P004-R2, P004-R3) |

## Examples

| Case | Result |
| --- | --- |
| `User` 7 and `Admin` 7 both change their password | Each has its own rows; neither sees the other's (P004-R1) |
| `$user->delete()` on a model without soft deletes | The user's rows are deleted (P004-R2) |
| `$user->delete()`, then `$user->forceDelete()`, on a soft-deleting model | Rows kept after the first, deleted after the second (P004-R2) |
| `User::where('id', 7)->delete()` | The rows stay (P004-R3) |

## Not doing

- An upgrade migration for tables created by 1.0.x: the migration is changed in place (P004-Q3).
- A command that deletes rows whose user is gone (P004-Q2).

## Acceptance criteria

- [ ] Two user models with the same key keep separate rows, and deleting one's rows leaves the other's (P004-R1).
- [ ] Deleting a user through its model leaves no rows for that user; a soft-deleted user keeps them, and a force delete removes them (P004-R2).
- [ ] The README says a query delete leaves the user's rows (P004-R3).

## TDRs

- TDR-001: the history table names the user by morph columns, with no foreign key (in force).

## Open questions

### P004-Q1: Which user does a history row belong to?

- **A.** The user model's morph class and key ("by morph" relation)
- **B.** The key alone, with a foreign key to one users table (as 1.0.x)

**Answer:** A (stated: "by morph" relation), decided by CompertMe on 2026-12-06. Recorded first as P001-A2.

### P004-Q2: With no foreign key, what happens to the rows when a user is deleted with a query (`User::where(...)->delete()`)?

- **A.** The rows stay, and the README says so **(Recommended)**
- **B.** A command deletes rows whose user is gone
- **C.** Keep the foreign key and drop the morph

**Recommendation:** A. Model deletes still remove the rows, and the README tells the app what a query delete leaves.
**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-07.

### P004-Q3: Do apps on 1.0.x get an upgrade migration?

- **A.** Yes, one that adds `user_type`, fills it, and drops the foreign key
- **B.** No: no app uses the package yet, so the migration is changed in place

**Answer:** B (stated: "هو لحد دلوقتي محدش استخدم الـ package، فاحنا مش محتاجين نعمل أي حاجة عشان الجزئية دي"), decided by CompertMe on 2026-12-06.

### P004-Q4: Does this change amend P001's rules or supersede P001?

- **A.** Amend P001-R20 and fold P001-A2; the rest of P001 stands **(Recommended)**
- **B.** Supersede P001

**Recommendation:** A. Only how rows are tied to a user and deleted changes.
**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-07.

## Sources

- S1: Debate round 1 of 2026-12-06 (`C2` and `F2`, scratchpad, not committed): two user models with the same key share one user's rows in `password_history`.
- S2: `database/migrations/create_password_history_table.php` at v1.0.3 (`27275c6`): `$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();`.
