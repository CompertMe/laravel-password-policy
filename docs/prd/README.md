# Laravel Password Policy PRD index

## Product in one paragraph

`compertme/laravel-password-policy` wires the framework-free `compertme/password-policy` into Laravel: a validation rule, a config file, translations, a history table, a live-check route and a check command. It only validates passwords; it never changes how an app hashes, stores or checks passwords at login (P001).

## Numbering

- One decision per PRD; P001 covers the whole bridge by choice. IDs are `P###`; rules are `P###-R#`; file names are `P###-short-kebab-title.md`, or `P###-feature--decision.md` when a feature is split into several PRDs.
- Numbers are never reused or renumbered.
- To change an accepted decision, write a new PRD that supersedes it ("Superseded by P0xx"), amends named rules ("Amended by P0yy (R1, R4)"), or makes an exception to one ("Exception in P0yy-R3 (to R13)"). The old file's text is never edited, apart from the allowed edits listed in the prd skill.

## Statuses

| Status | Meaning |
| --- | --- |
| Proposed | Written, waiting for approval. Stays here while any question is Open. |
| Accepted | No question is Open, and the person who makes product decisions approved this written version. Engineers can build it. |
| Rejected | Considered and not adopted. Kept for history. |
| Superseded | Replaced by a newer PRD, linked as "Superseded by P0xx". |

## Conventions

| Convention | Value | Decided by |
| --- | --- | --- |
| Product decisions are made by | CompertMe (maintainer) | CompertMe, 2026-12-03, from the core's docs/prd/README.md |
| Decision records are committed on | `main` directly; committed only, not pushed (no remote yet) | CompertMe, 2026-12-05 |
| PRD language | English | CompertMe, 2026-12-03, from the core's docs/prd/README.md |
| Default owner of "Needs TDR" items | CompertMe | CompertMe, 2026-12-03, from the core's docs/prd/README.md |

## Index

| ID | Title | Area | Status |
| --- | --- | --- | --- |
| [P001](P001-laravel-bridge.md) | Laravel bridge | The whole bridge package | Accepted |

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
