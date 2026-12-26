# Laravel bridge roadmap

| Field | Value |
| --- | --- |
| Status | Accepted |
| Created | 2026-12-05 |
| Updated | 2026-12-06: rebuilt from P001 (validation and history) and P002 (developer tools); 2026-12-07: T006 (v1.0.3 fixes, recorded after the work) and T007 (history per user model, P004) added, then amended by P005 and TDR-002 (history per user table) |
| Sources | P001 (R1–R15, R17, R19–R21, R30–R38); P002 (R1–R25); core `compertme/password-policy` 1.0.1: TDR-001, TDR-003, TDR-009 |
| Branch | feature/laravel-bridge |
| Pull request | None: `main` is fast-forwarded to this branch and both are pushed to CompertMe/laravel-password-policy (CompertMe, 2026-12-07) |

The task files are the spec; where a task file and its sketch differ, the task file wins.

## Order and dependencies

- S1 → S2
- S1 → S3
- S2, S3 → S4

Build order on the branch: S1, S2, S3, S4 (Q8).

## Planned tasks

| ID | Title | Status | Depends on | Group |
| --- | --- | --- | --- | --- |
| [T001](T001-foundation/task.md) | Foundation: package, config, validation rule, translations | Done | — | — |
| [T002](T002-history/task.md) | History table and hash verifier | Done | T001 | — |
| [T003](T003-live-check-command/task.md) | Live check and check command | Done | T001 | — |
| [T004](T004-install-command-guidelines/task.md) | Install command and AI-agent guidelines | Done | T002, T003 | — |
| [T005](T005-extending-skill/task.md) | Custom rules hook and extending skill | Blocked (on hold) | T004 | — |
| [T006](T006-debate-fixes-1-0-3/task.md) | Fixes from the package debate (v1.0.3) | Done | T001–T004 | — |
| [T007](T007-history-per-user-model/task.md) | History rows per user model (v1.1.0) | Done | T006 | — |
| [T008](T008-breach-check-event/task.md) | Breach check outage event (v1.2.0) | In Review | T007 | — |

## Tasks

### S1 → T001 Foundation: package, config, validation rule, translations · depends on —

The package skeleton with its service provider, CI on Laravel 12 and 13 with PHP 8.2 or later (Q3), the published config built into the core's policy with screening (the pattern blocklist on) and the hash algorithm read from `hashing.driver`, the validation rule with required user data and the user-model words method, the English and Arabic translations, and the README lines on starter kits and on 8 characters with a second factor. (P001-R1–R8, P001-R9 words part, P001-R12, P001-R13, P001-R30–R33, P001-R36)

Decide when planning:
- How the app passes words and hashes to the rule, and how it says it runs without user data (P001-R7, P001-R8, P001-R36).
- The config keys for screening, how the breach check gets an HTTP client from Laravel (P003-R1), and whether the config can waive screening as the core's `withoutScreening()` does.
- Whether the rule, and later the route and the commands, share one policy built once per process.
- Larastan's level.

### S2 → T002 History table and hash verifier · depends on S1

The history table, saving only when the app calls the bridge (before the new hash is stored, the replaced hash as the row, no duplicate of the newest row, nothing while `history` is off), the kept-row limit trimmed on save, deletion with the user (soft-deleted users keep rows), the hashes method reading `getAuthPassword()`, the verifier that follows `hashing.driver`, and the README notes on history after install and on where to call the save in Fortify and the starter kits. (P001-R9 hashes part, P001-R10, P001-R11, P001-R14, P001-R15, P001-R17, P001-R19–R21, P001-R34, P001-R35, P001-R37, P001-R38)

Decide when planning:
- The table's name and columns, user keys that aren't integers, and the migration as a publishable file (P002-R15 publishes it).
- What happens when saving a row fails, whether the save and the password change share a transaction, and when two password changes for one user arrive at the same moment.

### S3 → T003 Live check and check command · depends on S1

The opt-in, rate-limited live-check route that answers with codes, params and translated messages, and `password-policy:check`, which prints diagnostics, loads the blocklists and warns about composition rules (or says they are checked only in production), with the README step on the live check. (P002-R2–R9)

Decide when planning:
- The route's path, method and name, the request fields for the password and the user's words, and the answer to a refused (rate-limited) request.
- How the command reads Laravel's default password rule to find composition rules (P002-R8).

### S4 → T004 Install command and AI-agent guidelines · depends on S2, S3

`password-policy:install`, which asks the setup questions with choices only and writes the config and the migration at the end, plus the Laravel Boost guidelines file with the ten rules and the `password-policy-extending` skill. (P002-R1, P002-R10–R25, P003-R4, P003-R5)

Decide when planning:
- How the command writes the answers into the published config.
- How it tells whether Laravel Boost is installed (P002-R23), and how the Prompts questions are tested.

## Feature check

None: the bridge has no pages; the live check answers JSON (P002-R6), and each flow sits inside one sketch.

## Open questions

### Q1: Where do tasks live?

- **A.** A `docs/tasks/` folder, one `T###-slug/task.md` per task, in English like the PRDs **(Recommended)**
- **B.** A tracker

**Recommendation:** A. The PRDs already live in the repository.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05.

### Q2: How is P001 split? (S1, S2, S3)

- **A.** Three: foundation; history and verifier; live check with the check command, since the command alone holds about five criteria **(Recommended)**
- **B.** Four, with the check command alone

**Recommendation:** A. A sketch of about five criteria joins another.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05. Replaced by Q9 on 2026-12-06.

### Q3: Which test and analysis tools? (S1, S2, S3)

- **A.** Like the core: Pest with Orchestra Testbench (10 for Laravel 12, 11 for Laravel 13), and a GitHub Actions matrix over PHP and Laravel 12 and 13 **(Recommended)**
- **B.** As A, plus PHPStan with Larastan in CI

**Recommendation:** A. The core runs Pest on a GitHub Actions matrix (core `composer.json` require-dev; core `.github/workflows/tests.yml`).

**Answer:** B (stated), decided by CompertMe on 2026-12-05.

### Q4: P001-R18 (a rehash adds no history row) has "Needs TDR" in P001. How is the history sketch planned? (S3)

- **A.** Decided inside the task when it is planned
- **B.** A TDR first; the task stays Draft until it is Accepted

**Answer:** B (stated), decided by CompertMe on 2026-12-05. Needs TDR: how automatic history saving tells a real password change from a rehash of the same password. Owner: CompertMe. Replaced by Q7 on 2026-12-06: no TDR is needed.

### Q5: One branch for the feature?

- **A.** `feature/laravel-bridge`, one commit per task; no pull request until the repository has a remote **(Recommended)**
- **B.** Straight on `main`

**Recommendation:** A. The skill's default for a feature.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05.

### Q6: Build order on the branch?

- **A.** Foundation, then live check and command, then history **(Recommended)**
- **B.** Foundation, then history, then live check and command

**Recommendation:** A. The live check and the command need nothing from the history, so they don't wait on the TDR in Q4.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-05. Replaced by Q8 on 2026-12-06.

### Q7: Does the history sketch still wait on a TDR? (S2)

- **A.** No: saving is manual only (P001-R15), so no rehash has to be told apart from a change

**Answer:** A (stated), decided by CompertMe on 2026-12-06 (P001-Q26).

### Q8: Build order on the branch?

- **A.** Foundation, history, live check and check command, install command **(Recommended)**
- **B.** Foundation, live check and check command, history, install command

**Recommendation:** A. History no longer waits on a TDR, and it sits closest to the rule.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06. Replaces Q6.

### Q9: How are P001 and P002 split? (S1–S4)

- **A.** Four: foundation; history; live check with the check command; install command with the AI-agent guidelines **(Recommended)**
- **B.** Five, with the AI-agent guidelines alone

**Recommendation:** A. The guidelines alone hold two criteria, and the install command already prints the Boost line.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06. Replaces Q2.
