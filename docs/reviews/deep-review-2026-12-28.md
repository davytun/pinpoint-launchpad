# Deep Review — Phases 1, 2, and 3

**Scope:** Commits `a0fc9b6^..HEAD` (`a0fc9b6` through `29e1431`) on `main`, covering:
- Phase 1: Partner law firm portal
- Phase 2: Rating, scoring, overrides, and red-flag holds
- Phase 3: Report builder, founder review, score publishing, and investor sharing

**Date:** 2026-12-28  
**Method:** Read-only code review against `CLAUDE.md`, `docs/briefs/*.md`, `docs/reviews/*.md`, and `ui-registry.md`, plus test, lint, typecheck, and build verification. Known open items already recorded in `docs/reviews/*.md` are not re-reported unless worse than noted. Items already fixed or decided in `4067832`, `5960ab7`, and `29e1431` are marked accordingly rather than re-raised as open bugs.

---

## Summary of Open Findings

- **Critical:** 0
- **Important:** 0
- **Minor:** 7 (3 newly noted in this pass; 4 carried forward from the earlier same-day pass)

---

## 1. Authorization and Isolation

No gaps found. Every partner route sits behind `partner.session` and `auth.partner`, and all partner Work Order, document, finding, clarification, and red-flag lookups start from `$user->firm` via `PartnerWorkOrder::visibleToFirm` (404 otherwise). Platform admin routes are `require.role:superadmin` + `admin.side:central`; founder-desk routes enforce `admin.side:founder`, `require.role:superadmin,analyst`, and `canAccessFounder`; superadmin-only actions (override approve/reject, hold decisions, scoring weights, share revoke) are enforced in controllers; founder and investor report lookups start from the owner ID or an active share.

---

## 2. Data Leaks

No open leaks found. `toFirmArray()` allowlists firm-safe fields only (no founder contact details, scores, or report data). `ReportBuilder::founderView()` is the single allowlist for founder and investor output and PDFs, strips restricted-flag matters, names firms only per `config('report.name_firm')`, replaces overridden ratings with `"Pinpoint assessment"`, and replaces red-flag/hold eligibility reasons with `"Other requirements are not met."`. All reviewed notifications (`ReportNotification`, `ReportSharedNotification`, `FounderRelatedPartyNotice`, `AssessmentOverrideRequestedNotification`, `AssessmentHoldResolvedNotification`) omit restricted details.

*(Previously reported & resolved on 2026-12-28: `red_flags` / `not_verified` counts stripped from `dimensions` in `ReportBuilder::founderView()` in commit `4067832`; analysts seeing cleared restricted flags after a hold resolves was confirmed as intended and pinned by a test in commit `29e1431`.)*

---

## 3. Money, Concurrency, and State

### [Minor] `ReportService::nextNumber()` retries on `exists()`, not on `Report::create()` unique violation
- **Location:** [app/Services/ReportService.php](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/app/Services/ReportService.php#L258-L271)
- **Status:** Suspicion (theoretical concurrency race; `docs/reviews/README.md` overstates this as a retry against the unique index)
- **Introduced in:** `2cf6cfe` (*feat: report record, numbering and drafting gates (phase 3, step 1)*)
- **Failure scenario:** `nextNumber()` checks `! Report::where('report_number', $number)->exists()` and returns the candidate before `Report::create()` runs. Two simultaneous `create()` calls for different founders can receive the same `PP-YYYY-NNNN` and the second will throw a `QueryException` rather than retrying.
- **Suggested fix:** Wrap `Report::create()` in a short retry loop catching unique-key `QueryException` (SQLSTATE `23000`).

### [Minor] `ReportService::revise()` has a narrow race between creating the next version and superseding the old one
- **Location:** [app/Services/ReportService.php](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/app/Services/ReportService.php#L206-L232)
- **Status:** Suspicion (low-probability race on MyISAM without transactions)
- **Introduced in:** `1ebbf0c` (*feat: founder report review, corrections, versions, final lock and PDF (phase 3, step 3)*)
- **Failure scenario:** Two simultaneous `revise()` calls can both pass the `DRAFT` check and collide on the unique `(report_number, version)` index (throwing a `QueryException`). A concurrent `finalise()` can also slip between `Report::create()` and `$report->update(['status' => Report::SUPERSEDED])`.
- **Suggested fix:** Atomically claim the source report status transition (`whereKey(...)->where('status', $report->status)->update(...)`) or catch unique-key violations on `(report_number, version)` and return a clean domain error.

### [Minor] Concurrent `AssessmentHoldService::record()` resolution can fire duplicate notifications
- **Location:** [app/Services/AssessmentHoldService.php](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/app/Services/AssessmentHoldService.php#L78-L96)
- **Status:** Suspicion (low-probability race)
- **Introduced in:** `ac0b134` (*feat: red-flag report hold with two-person decision (phase 2, step 4)*)
- **Failure scenario:** If two superadmins record the agreeing decision at the exact same moment, both requests can observe `count() >= 2` and both send `AssessmentHoldResolvedNotification`.
- **Suggested fix:** Gate the resolution transition on an atomic `Assessment::whereKey(...)->where('hold_round', $round)->whereIn('hold_state', self::ACTIVE_STATES)->update(...)` check before dispatching the notification.

*MyISAM & Scheduler notes:* All `2026_12_28_*` migrations omit foreign keys and index lookup columns appropriately. `RelatedPartyDisclosure::release()` uses an atomic `held -> issued` update and `releaseDue()` skips suspended firms. `BusinessDays::add()` skips weekends. `ReportService::finalise()` uses an atomic `founder_review -> final` update.

---

## 4. Scoring Correctness

### [Minor] `VerifiedProfileGate::blockReason()` orders reports by `version` only, not `created_at`
- **Location:** [app/Support/VerifiedProfileGate.php](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/app/Support/VerifiedProfileGate.php#L15-L21)
- **Status:** Suspicion (edge case when a founder has multiple report numbers across stages)
- **Introduced in:** `6a3bcee` (*feat: publish final report scores to the profile and gate Verified Profile (phase 3, step 4)*)
- **Failure scenario:** With an older `FINAL` Stage 1 report (`PP-2026-0001`, `version = 1`) and a newer `DRAFT` Stage 2 report (`PP-2026-0002`, `version = 1`), `orderByDesc('version')` followed by `firstWhere('status', Report::FINAL)` still returns the Stage 1 `FINAL` report instead of blocking on the newer in-progress Stage 2 report.
- **Suggested fix:** Order by `orderByDesc('created_at')->orderByDesc('version')` and inspect the latest report's status directly.

### [Minor] `Founder/ReportController::current()` orders by `version` DESC before `created_at` DESC
- **Location:** [app/Http/Controllers/Founder/ReportController.php](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/app/Http/Controllers/Founder/ReportController.php#L32-L35)
- **Status:** Confirmed bug (when a founder has multiple report numbers with higher version on the older report)
- **Introduced in:** `1ebbf0c` (*feat: founder report review, corrections, versions, final lock and PDF (phase 3, step 3)*)
- **Failure scenario:** If a founder has a Stage 1 report `PP-2026-0001` at `version = 2` (`FINAL`) and a newer Stage 2 report `PP-2026-0002` at `version = 1` (`FOUNDER_REVIEW` or `FINAL`), `current()` orders by `version` first and keeps displaying the older Stage 1 `v2` report instead of the newer Stage 2 `v1` report.
- **Reproduce:**
  1. Create and finalise `PP-2026-0001` v1, revise it, and finalise v2.
  2. Create and send a newer report `PP-2026-0002` v1 for the same founder.
  3. Open `/founder/report` as the founder: `PP-2026-0001` v2 is returned instead of `PP-2026-0002` v1.
- **Suggested fix:** Change `orderByDesc('version')->orderByDesc('created_at')` to `orderByDesc('created_at')->orderByDesc('version')`.

*Other scoring checks:* `ScoringEngine` points, rounding, weightless `null` overall, stage-limited Self-Scan dimensions, override survival on sync, non-overridable red flags, and `ProfileScorePublisher` as the sole computed-score writer all match the specification.

---

## 5. Security of Documents

No issues found. Uploads and attachments are PDF-only and capped at 25 MB; `PartnerDocumentStamper` watermarks every page per view and logs to `partner_document_views` (deleting the view record and aborting `503` if stamping fails, never falling back to the unstamped file); 30-day access expiry is computed at read time; `Partner/Documents/Show.tsx` renders via `pdfjs-dist` to `<canvas>` with print/download/copy controls disabled.

---

## 6. Test Quality & Verification Results

### Verification Runs (2026-12-28)
- `php artisan test`: **PASS** — 436 passed (3,703 assertions), 0 failures (150.80s).
- `composer run pint`: **FAIL** — `Script "pint" is not defined in this package` (`composer.json` has no `pint` script, though `CLAUDE.md` instructs `composer run pint`).
- `./vendor/bin/pint --test`: **FAIL** (exit code 1) — style issues (line endings, import ordering, spacing, braces) across Phase 1–3 controllers, models, services, config, and `2026_12_28_*` migrations.
- `npm run lint`: **PASS** (exit code 0; no files modified in `git status`).
- `npx tsc --noEmit`: **PASS** (exit code 0).
- `npm run build`: **PASS** (exit code 0).

### Test Observations
- Several Phase 1–3 feature tests still call `->assertSessionHasNoErrors()` without an accompanying `->assertRedirect()` or `->assertStatus()` assertion: `AdminPartnerFirmTest`, `PartnerDocumentAccessTest`, `PartnerFindingsTest`, `PartnerWorkOrderTest`, `AssessmentHoldTest` (lines 83, 137), `AssessmentOverridesTest` (lines 61, 79, 113), `AssessmentRatingsTest` (lines 44, 136), `ReportReviewTest` (lines 94, 105, 121, 136), and `ReportSharingTest` (lines 53, 80, 140).
- Global Pest helper names in `tests/Feature/*.php` are prefixed per file; no collisions exist.

---

## 7. Frontend & PDF View

### [Minor] `Founder/Report/Show.tsx` deduplicates share candidates by `name` and `firm` instead of `id`
- **Location:** [resources/js/pages/Founder/Report/Show.tsx](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/resources/js/pages/Founder/Report/Show.tsx#L76-L88)
- **Status:** Confirmed bug
- **Introduced in:** `ceee1f3` (*feat: founder consent and investor access to final reports (phase 3, step 5)*)
- **Failure scenario:** `sharing.candidates.filter((c) => !sharing.shares.some((s) => s.name === c.name && s.firm === c.firm))` matches by display name and firm. Two investors with identical names (or missing profiles defaulting to `'Investor'` and `null` firm) will collide, hiding the unshared candidate from the select dropdown.
- **Suggested fix:** Include `investor_id` on each share item in `Founder/ReportController::sharingPayload()` and filter by `c.id !== s.investor_id`.

### [Minor] PDF footer runs `addslashes()` inside Blade `{{ ... }}` escaping
- **Location:** [resources/views/pdfs/assessment-report.blade.php](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/resources/views/pdfs/assessment-report.blade.php#L80)
- **Status:** Confirmed bug (formatting defect for company names containing quotes or apostrophes)
- **Introduced in:** `1ebbf0c` (*feat: founder report review, corrections, versions, final lock and PDF (phase 3, step 3)*)
- **Failure scenario:** `{{ addslashes($cover['footer']) }}` applies `addslashes()` first and then HTML-escapes the result via Blade's `e()`, turning `O'Brien` into `O\&#039;Brien` inside the dompdf `<script type="text/php">` block, which renders literally in the PDF footer.
- **Suggested fix:** Pass the footer text via `@js(...)` or `var_export($footer, true)` (un-escaped PHP string literal) inside the `text/php` script block.

*(Previously reported & resolved on 2026-12-28: `founder.id` in `Admin/Assessments/Show.tsx` is now typed `string`, fixed in commit `5960ab7`.)*

*UI consistency:* All reviewed Phase 1–3 pages and `ReportSection` align with `ui-registry.md` and handle empty, loading, and error states appropriately.

---

## Earlier Same-Day Follow-up Status

- **Fixed (`4067832`):** `red_flags` / `not_verified` counts stripped from `dimensions` in `ReportBuilder::founderView()`, covered by `ReportSectionsTest`.
- **Fixed (`5960ab7`):** `founder.id` typed `string` in `Admin/Assessments/Show.tsx`.
- **Decided (`29e1431`):** Analysts may see restricted red flags and scores once the hold is cleared (required so analysts can name the matter in the report summary); pinned by a test in `AssessmentHoldTest` and documented in `CLAUDE.md`.

## Second follow-up

- **Fixed:** `Founder/ReportController::current()` now orders by `created_at` then `version` (newest report number wins).
- **Fixed:** `VerifiedProfileGate` now looks at the newest report number; a newer stage in progress blocks verifying. Test added.
- **Fixed:** PDF footer is written as a single-quoted PHP literal (`var_export`), so apostrophes show correctly and a company name cannot inject code into the dompdf script block. Test added.
- **Fixed:** the share dropdown filters by `investor_id` instead of name and firm.
- **Still open (low risk races):** report number retry, `revise()` race, double hold notification.

## Third follow-up: races closed

- **Report numbers:** the report is now inserted and the unique `(report_number, version)` index decides; a collision tries the next number (up to 5 times).
- **`revise()`:** claims the source report with one conditional update (`status` unchanged since read) before creating the new version; a second revise or a finalise at the same moment gets a clean error, and a failed create restores the status.
- **Hold resolution:** one conditional update (`hold_round` and active state unchanged) claims the resolution; only the winner resolves the flags and sends the notification.
- Tests simulate each loser with a stale model or a number taken just before insert.
