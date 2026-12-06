# T005 Custom rules hook and extending skill

| Field | Value |
| --- | --- |
| ID | T005 |
| Status | Blocked |
| Created | 2026-12-06 |
| Feature | [Laravel bridge](../roadmap-laravel-bridge.md) |
| Branch | feature/laravel-bridge |
| Depends on | T004 |
| PRDs | P002 (R25). Needs PRD: whether and how an app adds custom rules and blocklists to the bridge's policy without `@internal` classes. Owner: CompertMe. |
| TDRs | Core TDR-009 |
| Docs changed | — |

## What

The `password-policy-extending` skill for Laravel Boost (`resources/boost/skills/password-policy-extending/SKILL.md`), and the public way it needs to add a custom rule or blocklist to the policy the bridge builds. (P002-R25)

## Why

P002-R25 asks for the skill, and its points tell agents to add rules with `withRule()` or `withSlowRule()` and to use no class marked `@internal`. The bridge builds its policy in `PolicyFactory`, which is `final` and `@internal` (`src/PolicyFactory.php:21`), so an agent can't follow both today (T004-Q6).

## Open questions

### T005-Q1: The request

Moved from T004: the skill of P002-R25 can't be followed without a public hook for custom rules and blocklists.

**Answer:** Held as its own task, decided by CompertMe on 2026-12-06 (T004-Q6).

## Status log

| Date | Status | Note |
| --- | --- | --- |
| 2026-12-06 | Draft | New: moved from T004 by T004-Q6. Waits on a PRD decision for the hook. |
| 2026-12-06 | Blocked | On hold: CompertMe dropped the skill and the hook PRD for now ("هنلغي فكرة الـ skill ديت دلوقتي"). P002-R25 stays in force and unbuilt until this task is picked up again. |
