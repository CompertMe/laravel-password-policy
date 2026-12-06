# Laravel Password Policy tasks

## Numbering

- One commit per task; one branch and one pull request per feature (a roadmap). IDs are `T###`; each task is a folder `T###-slug/` with `task.md`.
- Numbers are never reused, and change only before a task's first push, when another branch already took the number.

## Statuses

| Status | Set by | Meaning |
| --- | --- | --- |
| Sketch | plan-task (Breakdown) | Listed in a roadmap, not planned yet. |
| Draft | plan-task | Being planned: a question is Open, or a PRD or TDR it needs isn't Accepted. |
| Ready | plan-task | The Ready gate passed. Can be implemented. |
| Blocked | any skill | Can't continue; the reason is in the Status log. |
| In Progress | implementation, or plan-task (Add, to a started task) | Being built. |
| In Review | implementation | Built and verified, waiting for code review. |
| Changes Requested | code review | Review found problems to fix. |
| Approved | code review | Review passed. |
| Awaiting checkpoint | finalizing | Finalized, and its UI breaks wait for a browser checkpoint. Counts as Done for the tasks after it. |
| Done | finalizing | Its commit is on the feature's branch (pushed, or kept local when the user says so). |

## Conventions

| Convention | Value | Decided by |
| --- | --- | --- |
| Where tasks live | docs/tasks/ | CompertMe, 2026-12-05 |
| Branches | One per feature: feature/<roadmap-name>; no pull request until the repository has a remote | CompertMe, 2026-12-05 |
| Task language | English | CompertMe, 2026-12-03, from the core's docs/prd/README.md |
| Test and analysis tools | Pest with Orchestra Testbench, PHPStan with Larastan, GitHub Actions matrix over PHP and Laravel 12 and 13 | CompertMe, 2026-12-05 |
