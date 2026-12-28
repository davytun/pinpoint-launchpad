# Phase 3 review notes: Report builder

Keep notes here, not in code. Deep review still to do after Phase 3.

## Step 1 (2026-12-28): report record and drafting gate
- `reports` (one row per version, numbered `PP-YYYY-NNNN`), `report_sections` (empty until Step 2), `report_events` (append-only trail).
- Gates in `ReportService::blockers`: something rated, at least one Work Order, every live Work Order's findings accepted, no hold (closed also blocks), weights saved, no other open report. Messages are plain and shown on the assessment page.
- Number allocation reads the highest number and checks the unique index; two requests at once could collide (it retries, the unique index is the backstop). Fine for this volume.
- A new draft after a Final report (version 2 or an upgrade to a higher stage) is not built yet: the open-report check only counts draft and founder_review, so a founder with a Final report can start a second report. Decide in Step 3 whether that makes version 2 of the same number or a new report (plan default: new report for a new stage).
- Analysts see only their assigned founders' reports; other staff roles are redirected.

## Step 2 (2026-12-28): section builder
- `ReportBuilder` stores per section `auto` (rebuilt from the assessment on create and on "Refresh from assessment", draft only) and `text` (analyst writing, never overwritten by a rebuild). 12 sections as in `config/report.php`.
- `founderView()` is the allowlist for anything a founder or investor reads. Rules tested: restricted-flag matters removed everywhere; firm named only when related-party (setting `report.name_firm`: related_party_only / always / never); an overridden rating reads "Pinpoint assessment" and drops the firm's finding text; analyst-only notes are not in it.
- `issues()` = checks before sending: summary written, summary names every Material gap and Red flag (plain substring match on the matter name, so a paraphrase fails), at least one action. Note: the match is crude; the analyst may need to use the exact matter name.
- **PLACEHOLDER WORDING to replace with the client's text** (`config/report.php`): scope statement, accuracy-review statement, notices, footer, and the band "what it means" lines (`config/assessment_scoring.php`). Also check the section order and field sources against the client's field specification.
- `VerifiedProfileEligibility` holds the default rule (overall at least 60, no red-flag rating, no hold, report Final); the real rule must be confirmed with the client. Used for display only so far; Step 4 acts on it.
- Open: the Cover shows "Overall" and band only when weights exist, otherwise null. The founder-visible PDF layout is Step 3.
- Open: the summary check does not look at Self-Scan items (founder-answered), by design.
- Open: the commercial observations per matter are keyed by matter name; if an analyst renames a matter in config the saved note is orphaned.
