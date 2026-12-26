# T008 Breach check outage event (v1.2.0)

| Field | Value |
| --- | --- |
| ID | T008 |
| Status | Done |
| Created | 2026-12-26 |
| Feature | [Laravel bridge](../roadmap-laravel-bridge.md) |
| Branch | feature/laravel-bridge |
| Depends on | T007 |
| PRDs | None |
| TDRs | None |
| Docs changed | README.md |

## What

`PasswordPolicyRule` dispatches `Events\BreachCheckUnavailable`, holding the core's `UnavailableReason` only, when the breach check was asked and gave no usable result, with `on_unavailable` at `allow` or `reject`. No log line or setting is added. The live check never asks the breach service, so it dispatches nothing.

## Why

The core reports an outage in `Result::breachCheck()` and the bridge dropped it, so an app couldn't know. An outage event was left waiting for a product decision in T006-Q1.

## Open questions

### T008-Q1: The request

**Answer:** Approved for any Laravel application (stated: "إحنا ممكن نعمل مثلًا تعديل generic يبقى valid لأي حد."), decided by Hesham Ghoniem on 2026-12-26.

## Status log

| Date | Status | Note |
| --- | --- | --- |
| 2026-12-26 | In Review | Built without planning first; tests and PHPStan run, not reviewed, not committed. |
| 2026-12-26 | Done | Reviewed by Codex Sol and Fable with the rest of v1.2.0; commit c24b2bd. |
