# Phase 3 review notes: Report builder

Keep notes here, not in code. Deep review still to do after Phase 3.

## Step 1 (2026-12-28): report record and drafting gate
- `reports` (one row per version, numbered `PP-YYYY-NNNN`), `report_sections` (empty until Step 2), `report_events` (append-only trail).
- Gates in `ReportService::blockers`: something rated, at least one Work Order, every live Work Order's findings accepted, no hold (closed also blocks), weights saved, no other open report. Messages are plain and shown on the assessment page.
- Number allocation reads the highest number and checks the unique index; two requests at once could collide (it retries, the unique index is the backstop). Fine for this volume.
- A new draft after a Final report (version 2 or an upgrade to a higher stage) is not built yet: the open-report check only counts draft and founder_review, so a founder with a Final report can start a second report. Decide in Step 3 whether that makes version 2 of the same number or a new report (plan default: new report for a new stage).
- Analysts see only their assigned founders' reports; other staff roles are redirected.
