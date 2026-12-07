# Laravel Password Policy TDR index

The core package's TDRs are in its own repository (`compertme/password-policy`, `docs/tdr/`); this index holds the bridge's.

## Numbering

- One technical decision per TDR. IDs are `TDR-###`; file names are `TDR-###-short-kebab-title.md`.
- Numbers are never reused or renumbered. The core's TDRs are cited as "core TDR-0xx".
- To change an accepted decision, write a new TDR that supersedes or amends it. The old file's text is never edited, apart from its Status and Related lines and approved corrections that change no meaning.

## Statuses

| Status | Meaning |
| --- | --- |
| Proposed | Written, waiting for approval. Stays here while any question is Open. |
| Accepted | No question is Open, and the person who approves technical decisions approved this written version. The code must follow it. |
| Rejected | Considered and not adopted. Kept for history. |
| Deprecated | No longer applies, and nothing replaced it. |
| Superseded | Replaced by a newer TDR, linked as "Superseded by TDR-0xx". |

## Conventions

| Convention | Value | Decided by |
| --- | --- | --- |
| Technical decisions are approved by | CompertMe (maintainer) | CompertMe, 2026-12-03, from the core's docs/tdr/README.md |
| Decision records are committed on | `feature/laravel-bridge`, with the code, and pushed; `main` follows it | CompertMe, 2026-12-07 |
| TDR language | English | CompertMe, 2026-12-03, from docs/prd/README.md |

## Index

| ID | Title | Area | Status |
| --- | --- | --- | --- |
| [TDR-001](TDR-001-history-morph-columns.md) | History rows name the user by morph columns, with no foreign key | Data model | Accepted, amended by TDR-002 |
| [TDR-002](TDR-002-history-user-table-column.md) | The history row's `user_type` holds the user's table name | Data model | Accepted |

## Stack at a glance

| Part | Choice | Source |
| --- | --- | --- |
| History table | `user_type` (the user's table) and `user_id`, no foreign key | TDR-001, TDR-002 |

## Change log

| Date | Change |
| --- | --- |
| 2026-12-07 | Index created; TDR-001 added as Proposed |
| 2026-12-07 | TDR-001 accepted by CompertMe |
| 2026-12-07 | TDR-002 added and accepted: `user_type` holds the user's table; amends TDR-001 |
