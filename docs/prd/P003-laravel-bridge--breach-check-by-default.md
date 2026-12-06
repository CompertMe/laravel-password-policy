# P003 Laravel bridge: breach check on by default

| Field | Value |
| --- | --- |
| ID | P003 |
| Status | Accepted |
| Area | The published config's screening and the install command's breach-check defaults |
| Created | 2026-12-06 |
| Related | Amends P001 (R4, R5) and P002 (R12, R21) (P003-Q3, P003-Q5). Found while building T001 (S2) |
| Approved by | CompertMe, 2026-12-06 |

## Context

The core refuses to check a password until the policy has a blocklist or a breach check (S3), and the pattern blocklist alone doesn't count (S1). The published config has only the pattern blocklist (P001-R4), so with the config unchanged no password is checked, and P001's criterion that `aaaaaaaaaaaaaaaa` fails with `blocklisted` can't pass (S2). P001-R5 gives the breach check's outage choice no default, so turning the breach check on in the published config alone would still be a configuration error (P001-R5).

## Decision

The published config turns the breach check on, with `allow` as its outage choice, so the bridge checks passwords right after install (P003-Q1, P003-Q2). The install command offers the same default, and takes it with `--no-interaction` (P003-Q5).

## Rules

**Config**

- **P003-R1** The config file also holds screening: blocklist files, the pattern blocklist on or off, and the breach check on or off, which uses Laravel's HTTP client; the published config has the pattern blocklist on and the breach check on (P001-Q11, P001-Q34, P003-Q1).
- **P003-R2** The published config's outage choice for the breach check is `allow` (P003-Q2).
- **P003-R3** The breach check turned on without an outage choice in the config is a configuration error; the bridge never fills one in (P003-Q4, P001-Q24).

**Install command**

- **P003-R4** It asks whether to turn on the breach check, default yes; on yes, it asks allow or reject for an outage, default allow (P002-Q14, P003-Q5).
- **P003-R5** With `--no-interaction`, every question takes its default, so the breach check is on with `allow`; with a custom hash driver it stops as "I don't know" does, and with the config already published it stops and changes nothing (P002-Q13, P002-Q18, P003-Q5).

## Amends

| Rule or text | Becomes | Source |
| --- | --- | --- |
| P001-R4 | P003-R1 | (P003-Q1) |
| P001-R5 | P003-R2, P003-R3 | (P003-Q2, P003-Q4) |
| P001 criterion "With a blocklist file set in the config" | Replaced by this PRD's first two criteria | (P003-R1) |
| P001 criterion "The breach check turned on without an outage choice" | Replaced by this PRD's first, third and fourth criteria | (P003-R1, P003-R2, P003-R3) |
| P002-R12 | P003-R4 | (P003-Q5) |
| P002-R21 | P003-R5 | (P003-Q5) |
| P002 example row "Turn on the breach check?" | Unchanged, citing P003-R4 | (P003-R4) |
| P002 example row "Outage: allow or reject?" | Default allow (P003-R4) | (P003-R4) |
| P002 criterion "Turning the breach check on asks allow or reject" | Replaced by this PRD's fifth criterion | (P003-R4) |
| P002 criterion "With `--no-interaction`" | Replaced by this PRD's sixth criterion | (P003-R5) |

## Not doing

- Filling in an outage choice when the config has none (P003-Q4).
- Changing the AI-agent guideline that the agent never chooses the outage choice itself (P003-Q6).

## Acceptance criteria

- [ ] With the published config unchanged, `aaaaaaaaaaaaaaaa` fails with `blocklisted`, and a password the breach service reports fails with `breached`, over Laravel's HTTP client (P003-R1).
- [ ] With a blocklist file set in the config, a password on it fails with `blocklisted` (P003-R1).
- [ ] With the published config unchanged and the breach service unreachable, a password that breaks no other rule passes (P003-R2).
- [ ] With the breach check on and the outage choice removed from the config, the check is a configuration error (P003-R3).
- [ ] The install command's breach-check question has yes preselected; turning the breach check on asks allow or reject with allow preselected, and the answer reaches the config (P003-R4).
- [ ] With `--no-interaction`, the config holds every default, the breach check on with `allow`; with a custom driver, or with the config already published, it stops and writes nothing (P003-R5).

## Open questions

### P003-Q1: How does the published config check passwords when the core refuses the pattern blocklist alone?

- **A.** Keep the config; the test adds a blocklist file, and the pattern blocklist on by default catches `aaaaaaaaaaaaaaaa`; record a deviation and correct P001's criterion
- **B.** Turn the breach check on in the published config with a default outage choice
- **C.** Ship a blocklist file with the bridge

**Recommendation:** A, given as the recommendation when asked as T001-Q16 (S2).

**Answer:** B (stated), decided by CompertMe on 2026-12-06, asked as T001-Q16 (S2).

### P003-Q2: Which outage choice does the published config hold?

- **A.** `allow`: the password passes without the breach check while the service can't be reached
- **B.** `reject`: the password fails with `breach_check_unavailable`, so sign-up and password changes stop while the service is down

**Answer:** A (stated), decided by CompertMe on 2026-12-06.

### P003-Q3: Does this change amend P001's rules or supersede P001?

- **A.** Amend P001-R4 and P001-R5; the rest of P001 stands **(Recommended)**
- **B.** Supersede P001 and carry all its rules over

**Recommendation:** A. Only the screening defaults change.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### P003-Q4: With the breach check on and the outage choice removed from the config, what happens?

- **A.** A configuration error: only the published config holds the default, and the bridge never chooses one **(Recommended)**
- **B.** The bridge uses `allow`

**Recommendation:** A. It keeps P001's criterion that turning the breach check on without an outage choice is a configuration error.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### P003-Q5: P002-R12 and P002-R21 also give the outage choice no default. What happens to them?

- **A.** Amend them in this PRD: the install command preselects the new default, and with `--no-interaction` the breach check stays on with it **(Recommended)**
- **B.** Keep them: the install command asks with nothing preselected, and `--no-interaction` turns the breach check off

**Recommendation:** A. The whole decision stays in one PRD.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

### P003-Q6: P002-R24's guideline 8 says "Never choose `allow` or `reject` for a breach-service outage yourself; ask." Does it change now that the published config holds `allow`?

- **A.** Keep it: the default comes from the package, not the agent, and P002-R24 is unchanged **(Recommended)**
- **B.** Amend it in this PRD

**Recommendation:** A. The guideline is about the agent choosing, which still holds.

**Answer:** A (agent's recommendation, accepted), decided by CompertMe on 2026-12-06.

## Sources

- S1: Core `src/PasswordPolicy.php:353-361` (1.0.1, as installed in the bridge's `vendor/`): "The pattern blocklist catches only "aaaa"-like passwords, so it doesn't count as a screen."
- S2: `docs/tasks/T001-foundation/task.md`, T001-Q16 (uncommitted, on `feature/laravel-bridge`): with the config unchanged, "`aaaaaaaaaaaaaaaa` is never checked, so T001-AC4 and P001's criterion ... can't pass"; options A keep the config (recommended), B breach check on with a default outage choice, C ship a blocklist file; answer B, stated by CompertMe on 2026-12-06.
- S3: Core `README.md:64` (1.0.1, as installed in the bridge's `vendor/`): "Until the policy has a [blocklist](#blocklists) or a [breach check](#breach-check-have-i-been-pwned), `check()` throws `InvalidConfiguration`."
