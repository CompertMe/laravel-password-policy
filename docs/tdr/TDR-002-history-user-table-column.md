# TDR-002 The history row's `user_type` holds the user's table name

| Field | Value |
| --- | --- |
| ID | TDR-002 |
| Status | Accepted |
| Area | Data model |
| Created | 2026-12-07 |
| Related | Amends TDR-001 (what fills `user_type`). P005 (R1) |
| Approved by | CompertMe, 2026-12-07 |

## Context

A history row belongs to a user by the user model's table and key (P005-R1). TDR-001 gave the table a `user_type` column filled from `getMorphClass()` (TDR-001). The rest of TDR-001 stands: no foreign key, the rows deleted from the `deleted` model event, the index with `id` (TDR-001).

## Decision

The `user_type` column stays, and holds `$user->getTable()` instead of `getMorphClass()`; the index on `user_type`, `user_id` and `id` stays (TDR-002-Q1).

## Why

- `getTable()` needs no morph map and gives a subclass on the same table the same value (P005-R1).

## Rules

- Every query on `password_history` filters on `user_type` (from `getTable()`) and `user_id` together (P005-R1).
- Nothing in the bridge calls `getMorphClass()` for history (P005-R1).

## Alternatives considered

| Option | Why not |
| --- | --- |
| Rename the column to `user_table` | CompertMe kept `user_type` (TDR-002-Q1). |

## Consequences

- Gain: subclasses on one table share history; morph maps have no effect (P005-R1).
- Cost: renaming a user table leaves its rows under the old name (TDR-002-Q2).

## Revisit when

- None given (TDR-002-Q2).

## Open questions

### TDR-002-Q1: What is the column called?

- **A.** `user_table` **(Recommended)**
- **B.** `user_type`, as TDR-001

**Recommendation:** A. The name matches the value.
**Answer:** B (stated), decided by CompertMe on 2026-12-07.

### TDR-002-Q2: Which consequences hold, and what would reopen it?

- **A.** Gain: subclasses share history; morph maps have no effect. Cost: renaming a user table leaves its rows under the old name. Revisit: none **(Recommended)**

**Recommendation:** A.
**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-07.
