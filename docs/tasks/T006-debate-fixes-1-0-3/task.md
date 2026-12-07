# T006 Fixes from the package debate (v1.0.3)

| Field | Value |
| --- | --- |
| ID | T006 |
| Status | Done |
| Created | 2026-12-07, recorded after the work |
| Feature | [Laravel bridge](../roadmap-laravel-bridge.md) |
| Branch | feature/laravel-bridge |
| Depends on | T001, T002, T003, T004 |
| PRDs | P001 (R17, R19, R34, R37), P003 (R1, R3) |
| TDRs | — |
| Docs changed | README.md |

> [!NOTE]
> Recorded after the work: the fixes were built, reviewed by Codex and released as v1.0.3 before this task existed (T006-Q1). This file records what was done; it wasn't planned from it.

## What

The confirmed findings of the two-round package debate of 2026-12-06 that change no table, released as v1.0.3 (T006-Q1):

1. `rememberPassword()` reads the hash from the locked user row; history reads use the write connection and locking reads.
2. The policy is rebuilt when the `password-policy` settings change, and config is read through the facade (Octane, queue workers).
3. Publishing the migration again reuses the existing file instead of adding a second one.
4. A `breach_check` group without `enabled` keeps the breach check on; `per_minute` and `timeout` accept numeric strings from `env()`; `timeout` must be at least 1 ms.
5. `password-policy:check` validates `per_minute` while the live check is on.
6. The rule ignores words that aren't strings; the live check requires `words` to be a list.
7. The breach check uses the app's global proxy and TLS options, never its headers or credentials.
8. `composer.json` requires `laravel/framework ^12.6|^13.0`; CI runs every history test on MySQL.
9. The README's transaction examples run on the user model's connection and throw when a model event cancels the save.

## Why

The debate found each one in the code (T006-Q1). Two of them break a rule in force: a stale model saved the wrong hash (P001-R17, P001-R37), and a partial `breach_check` group turned the breach check off (P003-R1).

## Out of scope

- The morph columns for history: they change the table, so they wait for v1.1.0 (T007, T006-Q1).
- Debate findings that need a product decision first: the boot-time configuration error, a rate limit per user, a cap on words, an outage event, `hashing.bcrypt.limit`, and a custom hasher outage (T006-Q1).
- Codex review findings F04, F05, F08 and F09 (T006-Q2).

## Verification

- 171 tests pass, 1 skipped (the MySQL-only lock test); PHPStan level max clean.
- History tests pass on MySQL 8.0 (27 tests, throwaway server on port 3307).
- Every fix was broken in place once, and its test failed on its own assertion.
- Lowest dependencies pass; Laravel 12.6.0 itself can't be installed with Testbench 10, so Laravel 12.74 was the lowest tested.
- CI run 47675593503 on `27275c6`: 17 jobs green.

## Open questions

### T006-Q1: The request

After the debate, CompertMe proposed morph columns for history, and the agent proposed fixing the confirmed findings without database changes first as v1.0.3, then the morph as v1.1.0.

**Answer:** Accepted (stated: "أيوه، نمشي بالترتيب ده"), decided by CompertMe on 2026-12-06. No task was planned before the work; CompertMe asked on 2026-12-07 to record it ("Record it properly").

### T006-Q2: Codex review of the v1.0.3 changes

CompertMe asked for a Codex review before release ("codex sol ask to review first"). Codex (`gpt-6.2-sol`) reported F01–F10. Fixed: F01 (global headers and credentials reached Have I Been Pwned), F02, F03, F06, F07, F10. Not fixed, with the agent's reason given to CompertMe: F04 (per-request `hashing.driver` under Octane, which Laravel's own hasher doesn't follow either), F05 (two concurrent changes to the same password), F08 (JSON objects with numeric keys decode to lists), F09 (global `on_stats`).

**Answer:** Release approved after the report (stated: "Yes, release v1.0.3"), decided by CompertMe on 2026-12-07.

## Status log

| Date | Status | Note |
| --- | --- | --- |
| 2026-12-07 | Done | Recorded after the work. Committed as `27275c6` on feature/laravel-bridge, `main` fast-forwarded, tagged v1.0.3 and pushed; Packagist shows v1.0.3. |
