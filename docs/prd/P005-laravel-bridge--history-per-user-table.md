# P005 Laravel bridge: history rows per user table

| Field | Value |
| --- | --- |
| ID | P005 |
| Status | Accepted |
| Area | Which user a history row belongs to |
| Created | 2026-12-07 |
| Related | Amends P004 (R1) (P005-Q2). Found by the Fable review of T007 before release (S1) |
| Approved by | CompertMe, 2026-12-07 |

## Context

P004-R1 ties a history row to the user model's morph class and key (P004-R1). Three cases break with the morph class (S1): a subclass on the same table, such as `Admin extends User`, has another morph class, so it sees none of the user's saved hashes and can reuse an old password; with `Relation::enforceMorphMap()` and the user model left out of the map, saving, checking and deleting throw; and adding the user model to a morph map later leaves the rows saved under the class name unread. Nothing with P004 is released yet (S2).

## Decision

A history row names the user's table and key, so models on two tables keep separate rows, and every model on one table shares that table's rows (P005-Q1).

## Rules

- **P005-R1** A history row belongs to a user by the user model's table and key, so two user models on different tables keep separate rows, and models on the same table, a subclass included, share them (P005-Q1).

## Amends

| P004 rule | Replaced by | Source |
| --- | --- | --- |
| P004-R1 | P005-R1 | (P005-Q1) |
| P004 example "`User` 7 and `Admin` 7 both change their password" | Holds when they're on different tables; on one table they're one user (P005-R1) | (P005-R1) |
| P004 criterion "Two user models with the same key keep separate rows" | Replaced by this PRD's two criteria | (P005-R1) |

## Examples

| Case | Result |
| --- | --- |
| `User` 7 on `users` and `Admin` 7 on `admins` | Separate rows (P005-R1) |
| `Admin extends User`, both on `users`, row 7 | One set of rows; a password `User` 7 used recently is refused for `Admin` 7 (P005-R1) |
| The app adds `User` to a morph map, or enforces it | No effect on history (P005-R1) |

## Not doing

- An upgrade note or migration for 1.0.x tables (P004-Q3, P005-Q3).
- Telling apart two connections that hold a table of the same name (P005-Q4).

## Acceptance criteria

- [ ] Two user models on different tables with the same key keep separate rows (P005-R1).
- [ ] A subclass on the same table reads the parent's saved hashes, and deleting it removes them (P005-R1).

## TDRs

- TDR-002: the history row's `user_type` holds the user's table name (in force).

## Open questions

### P005-Q1: What does a history row name to say which user it belongs to?

- **A.** The user's table and key **(Recommended)**
- **B.** The morph class and key, as P004-R1, with README notes for subclasses and morph maps

**Recommendation:** A. It removes all three cases in S1 without notes the app has to follow.
**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-07.

### P005-Q2: Does this amend P004-R1 or supersede P004?

- **A.** Amend P004-R1; P004-R2 and P004-R3 stand **(Recommended)**
- **B.** Supersede P004

**Recommendation:** A. Only what a row names changes.
**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-07.

### P005-Q3: Fable advised an upgrade note for apps on 1.0.x, or tagging 2.0.0. What happens?

- **A.** Add an upgrade note to the README, and keep v1.1.0
- **B.** Tag 2.0.0
- **C.** Nothing: P004-Q3 stands

**Recommendation:** A. The note is short, and Packagist shows 7 downloads (S3).
**Answer:** C (stated: "ولا حاجة"), decided by CompertMe on 2026-12-07.

### P005-Q4: Two connections can each have a `users` table. Does a row also name the connection?

- **A.** No: the table name only; the history table lives on the user model's connection already **(Recommended)**
- **B.** Yes: the connection and the table

**Recommendation:** A. `PasswordHistory` writes the rows on the user model's connection (S4), so each connection has its own history table.
**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-07.

## Sources

- S1: Fable review of the T007 working tree, 2026-12-07 (scratchpad, not committed): findings F3, F4 and F5, each run on SQLite.
- S2: Git tags on `CompertMe/laravel-password-policy`: v1.0.0 to v1.0.3; T007 is uncommitted.
- S3: `https://packagist.org/packages/compertme/laravel-password-policy/stats.json`, 2026-12-07: `{'total': 7, 'monthly': 7, 'daily': 5}`.
- S4: `src/PasswordHistory.php`: `rows()` starts from `$user->getConnection()->table(self::TABLE)`.
