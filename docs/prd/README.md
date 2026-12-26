# Laravel Password Policy PRD index

## Product in one paragraph

`compertme/laravel-password-policy` wires the framework-free `compertme/password-policy` into Laravel: a validation rule, a config file, translations, a history table, a live-check route and a check command. It only validates passwords; it never changes how an app hashes, stores or checks passwords at login (P001).

## Numbering

- One decision per PRD; the bridge is split in two by choice: P001 validation and history, P002 developer tools. IDs are `P###`; rules are `P###-R#`; file names are `P###-short-kebab-title.md`, or `P###-feature--decision.md` when a feature is split into several PRDs.
- Numbers are never reused or renumbered.
- To change an accepted decision, write a new PRD that supersedes it ("Superseded by P0xx"), amends named rules ("Amended by P0yy (R1, R4)"), or makes an exception to one ("Exception in P0yy-R3 (to R13)"). The old file's text is never edited, apart from the allowed edits listed in the prd skill.

## Statuses

| Status | Meaning |
| --- | --- |
| Draft | Being written or reopened for review; not in force. |
| Proposed | Written, waiting for approval. Stays here while any question is Open. |
| Accepted | No question is Open, and the person who makes product decisions approved this written version. Engineers can build it. |
| Rejected | Considered and not adopted. Kept for history. |
| Superseded | Replaced by a newer PRD, linked as "Superseded by P0xx". |

## Conventions

| Convention | Value | Decided by |
| --- | --- | --- |
| Product decisions are made by | CompertMe (maintainer) | CompertMe, 2026-12-03, from the core's docs/prd/README.md |
| Decision records are committed on | `feature/laravel-bridge`, with the code, and pushed; `main` follows it | CompertMe, 2026-12-07 (was: `main`, committed only, no remote; CompertMe, 2026-12-05) |
| PRD language | English | CompertMe, 2026-12-03, from the core's docs/prd/README.md |
| Default owner of "Needs TDR" items | CompertMe | CompertMe, 2026-12-03, from the core's docs/prd/README.md |

## Index

| ID | Title | Area | Status |
| --- | --- | --- | --- |
| [P001](P001-laravel-bridge--validation-and-history.md) | Laravel bridge: validation and history | The validation rule, config, screening, messages and the history table | Accepted, amended by P003 and P004 |
| [P002](P002-laravel-bridge--developer-tools.md) | Laravel bridge: developer tools | The live check, the check and install commands, and the AI-agent guidelines | Accepted, amended by P003 and P006 |
| [P003](P003-laravel-bridge--breach-check-by-default.md) | Laravel bridge: breach check on by default | The published config's screening and the install command's breach-check defaults | Accepted |
| [P004](P004-laravel-bridge--history-per-user-model.md) | Laravel bridge: history rows per user model | Which user a history row belongs to, and when rows are deleted | Accepted, amended by P005 |
| [P005](P005-laravel-bridge--history-per-user-table.md) | Laravel bridge: history rows per user table | Which user a history row belongs to | Accepted |
| [P006](P006-laravel-bridge--hash-as-password-and-word-cap.md) | Laravel bridge: a hash as a password, and a cap on live-check words | The validation rule and the live check | Accepted |

## Glossary

| Term | Meaning |
| --- | --- |
| Core | The framework-free package `compertme/password-policy` the bridge requires (P001) |
| History table | The bridge's table of each user's previous password hashes; the current hash is read from the user (P001-R14) |
| Live check | The route that runs the core's quick check while the user types; not final (P001-R22, P001-R27) |

## Change log

| Date | Change |
| --- | --- |
| 2026-12-05 | Split confirmed as two PRDs (the bridge, and pre-hashing before bcrypt), then reduced to one when CompertMe decided the bridge does no hashing (P001-Q14) |
| 2026-12-05 | P001 added and accepted: the whole bridge, validation only (no hashing, pre-hashing, storage or login changes) |
| 2026-12-06 | P001 reopened as Draft by CompertMe to review it from the start and restructure the bridge into two PRDs: P001 validation and history (renamed to `P001-laravel-bridge--validation-and-history.md`), P002 developer tools (live check, check and install commands, AI-agent guidelines). Edited in place by CompertMe's choice, instead of a superseding PRD; nothing was built on it and it was never pushed |
| 2026-12-06 | P001 reviewed from the start and accepted again: manual history saving only, the hash algorithm from `hashing.driver`, the history verifier following the driver, and the live check and commands moved to P002 |
| 2026-12-06 | P002 added and accepted: the live check and check command (from P001), the install command with choices only, and the AI-agent guidelines and skill for Laravel Boost |
| 2026-12-06 | P001 corrected, no change in meaning: its Decision names P002 as written instead of "not written yet"; approved again by CompertMe |
| 2026-12-06 | P003 added and accepted: the published config turns the breach check on with `allow` as its outage choice; amends P001 (R4, R5) and P002 (R12, R21). Found while building T001 (T001-Q16) |
| 2026-12-06 | P001-A1 and P001-A2 added (rule additions to P001) |
| 2026-12-07 | P004 added as Proposed: history rows per user model; amends P001 (R20) and folds P001-A2 once Accepted. Decision records now go on `feature/laravel-bridge` and are pushed |
| 2026-12-07 | P004 accepted by CompertMe; P001-R20 amended and P001-A2 folded into P004-R1 |
| 2026-12-07 | P005 added and accepted: a history row names the user's table instead of the morph class; amends P004 (R1). Found by the Fable review of T007 |
| 2026-12-26 | P006 added and accepted: the rule refuses a password that is itself a hash, and the live check takes at most 20 words. Amends P002 (R4) |
