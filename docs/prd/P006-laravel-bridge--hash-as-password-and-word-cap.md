# P006 Laravel bridge: a hash as a password, and a cap on live-check words

| Field | Value |
| --- | --- |
| ID | P006 |
| Status | Accepted |
| Area | The validation rule and the live check |
| Created | 2026-12-26 |
| Related | Adds to P001 (R6); amends P002 (R4). Settles the cap on words left open by T003-Q4 and T006-Q1 |
| Approved by | CompertMe, 2026-12-26 |

## Context

The audit of 2026-12-26 found two inputs the bridge should refuse (S1). A user can send a bcrypt hash of `short` as the new password: the rule passes it, Laravel's `hashed` cast stores it unchanged, and `short` then signs in. The live check takes any number of words: 4,000 long ones used 156 MB, over PHP's default limit of 128 MB.

## Decision

The rule refuses a password that is itself a hash, and the live check takes at most 20 words (P006-Q1, P006-Q2).

## Rules

- **P006-R1** The validation rule refuses a value PHP recognizes as a password hash, with the general message and before any other check (P006-Q1).
- **P006-R2** The live check takes the user's words from the request, 20 at most; a request with more is refused as invalid. For a logged-in user, the words from the user model method are added and don't count toward the 20 (P002-R4, P006-Q2).

## Amends

| Rule | Replaced by | Source |
| --- | --- | --- |
| P002-R4 | P006-R2 | (P006-Q2) |

## Examples

| Case | Result |
| --- | --- |
| A bcrypt or Argon2 hash as the new password | Refused, with no history or breach check (P006-R1) |
| `$2y$04$my-own-long-password` | Judged like any password: PHP doesn't recognize it as a hash (P006-R1) |
| `$argon2id$my-long-password-here` | Refused: PHP recognizes an Argon2 hash by its start, and so does Laravel's cast (P006-R1) |
| 20 words, 21 words | `200`, `422` (P006-R2) |

## Not doing

- The live check doesn't refuse a hash; the rule does, on submit.
- Hashes in the format of a custom hashing driver: only PHP's own formats are recognized.

## Acceptance criteria

- [ ] A bcrypt hash and an Argon2id hash are refused with the general message, and no breach request is sent (P006-R1).
- [ ] 20 words are checked; 21 get a `422` that names `words` only (P006-R2).

## Open questions

### P006-Q1: May the rule refuse a password that is itself a complete hash?

**Answer:** Yes (agent's recommendation, accepted), decided by CompertMe on 2026-12-26.

### P006-Q2: How many words may the live check take?

- **A.** 20 **(Recommended)**
- **B.** 32

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-26.

## Sources

- S1: Audit release list, 2026-12-26, items S2 and B4 (not committed here).
