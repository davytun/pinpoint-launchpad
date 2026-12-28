# Phase 3 plan: Report builder

Date: 2026-12-28. Builds on Phase 1 (firm findings) and Phase 2 (scores, hold, overrides). Rules come from brief sections 3, 7 and 8 and the client's "Assessment Report, Sample and Field Specification". **Needs the client's sample report open next to it before Step 2 starts.**

## Goal
Turn an assessment into a finished report: 11 sections plus Appendix A, drafted by Pinpoint, reviewed by the founder for 5 business days, then locked as Final. Decide Verified Profile eligibility. Share the report with investors only with the founder's consent, per report and per investor.

## The ten gates (brief section 7) and where each is built
| Gate | Step |
|---|---|
| Draft locked until every Work Order has findings accepted | 1 |
| Red-flag hold until two superadmins decide (Phase 2) | 1 |
| Restricted flags never shown to the founder | 2 |
| Summary must name every Material gap and Red flag | 2 |
| Override needs a second superadmin and a logged reason (Phase 2, done) | done |
| 5-business-day founder window | 3 |
| Final lock with versions | 3 |
| Verified Profile only when Eligible | 4 |
| Investors see the report only with founder consent per report and recipient | 5 |
| Full audit log | every step |

## What exists
- `assessments` with scores, band, hold state, weight version; `assessment_ratings` with source and override trail.
- `partner_findings` (finding text, evidence), `partner_work_orders` (documents reviewed list, firm never named unless related-party).
- `BusinessDays::add` (Phase 1), dompdf installed, founder dashboard, investor spotlight and data-room grants, `FounderProfile` / `VerificationBadge` (analyst-typed scores today).

## Steps (each small and tested, with a short summary after)

**Step 1: Report record and drafting gate**
- Tables: `reports` (assessment, version, report id `PP-YYYY-NNNN`, status draft / founder_review / final / superseded, founder window dates, weights version), `report_sections` (section key, content json, source), `report_events` (audit trail).
- Draft can only start when every Work Order for the founder has findings accepted, the hold is cleared or none, and weights are saved. Clear messages when blocked.
- Admin screen: create report from assessment, status list.

**Step 2: Section builder**
- Fixed rule per field (client's spec): Platform, Calculated, Firm form, Analyst, Fixed. Sections: Cover; Scope and limits; Readiness summary; PARAGON dimension scores; Legal findings; Commercial findings; Open matters ranked; Action plan; Verified Profile eligibility; Factual accuracy review; Important notices; Appendix A (documents reviewed).
- Auto-filled from the assessment; analyst writes summary, observations and action text.
- Checks before the draft is sent: summary names every Material gap and Red flag; restricted flags and firm identity removed from anything the founder sees; firm named only when related-party (one setting).
- Staff preview page.

**Step 3: Founder review and final lock**
- Founder sees one neutral "report in progress" until the draft is sent; then reads the draft and can raise factual corrections (not rating disputes) within 5 business days. Window closes automatically (scheduler, same pattern as the related-party release).
- Analyst answers corrections, new version if the content changes. Final locks content; every change after is a new version and the old stays.
- PDF export (dompdf) with the footer: report ID, status, version, page, "Confidential - prepared for [Company]".

**Step 4: Verified Profile eligibility and score push**
- Eligibility rule per the client (needs the exact rule from the sample report; default: Investment-worthy or better, no open red flag, report Final).
- On Final, write the computed scores to the founder profile once (the single path), lock the analyst-typed score fields, and set the badge. This is the step that changes what Spotlight shows.

**Step 5: Investor consent and sharing**
- Founder grants a report to a named investor, can revoke; investor sees the Final report only while consent stands. Every view logged.
- Founder consent screen, investor read-only report page, admin view of who has access.

**Step 6: Polish**
- Notifications, nav, `CLAUDE.md`, `ui-registry.md`, `docs/reviews/phase-3-report-builder.md`, commit.

## Decisions we make ourselves (flag to the client at the end)
1. Firm named in the report only when related to Pinpoint (one setting, easy to flip).
2. A report cannot be finalised until weights are saved.
3. Corrections window is 5 business days from sending the draft; corrections are factual only.
4. Final reports are never edited; changes make a new version and the investor sees the latest consented version.
5. Spotlight stays as it is until Step 4.

## Risks
- Biggest risk is wording: the report text and the "what it means" lines must be the client's exact words, so Step 2 stalls without the sample report.
- Leakage: the founder and investor views must be built from an allowlist, never from the raw assessment (restricted flags, firm identity, analyst-only notes).
- Step 4 changes what investors see. Test the existing Spotlight and investor pages before and after.
- MyISAM on production: no foreign keys or cascades.
- PDF memory on cPanel: a long report plus images may need more than the default memory.
- Two scoring systems stay separate (diagnostic vs assessment).

## Open questions (default beside each)
1. The exact Verified Profile eligibility rule. Default: Investment-worthy or better, no red flag, report Final.
2. Can a founder dispute a rating or only facts? Default: facts only.
3. Report numbering `PP-YYYY-NNNN`: one counter per year, starting at 0001.
4. Does a Stage 2 or 3 upgrade create a new report or a new version of the old one? Default: new report.
5. Who may see a Final report inside Pinpoint? Default: superadmin and the assigned analyst.
6. Should the founder be told a firm name only in related-party cases in the PDF too? Default: yes, same setting.

## Verify
`php artisan test`, `composer run pint`, ESLint, `tsc --noEmit`, `npm run build`. Tests for each gate, a leakage test per audience (founder, investor, analyst), the window closing over a weekend, and a PDF smoke test.
