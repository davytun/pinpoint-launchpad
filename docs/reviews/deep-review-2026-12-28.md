# Deep Review — Phases 1, 2, and 3

**Scope:** Commits `a0fc9b6^..HEAD` (`a0fc9b6` through `d3a4e5a`) on `main`, covering:
- Phase 1: Partner law firm portal
- Phase 2: Rating, scoring, overrides, and red-flag holds
- Phase 3: Report builder, founder review, score publishing, and investor sharing

**Date:** 2026-12-28  
**Method:** Read-only code review against `CLAUDE.md`, `docs/briefs/*.md`, `docs/reviews/*.md`, and `ui-registry.md`, plus test, lint, typecheck, and build verification. Known open items already recorded in `docs/reviews/*.md` are not re-reported unless worse than noted.

---

## Summary of Findings

- **Critical:** 0
- **Important:** 2
- **Minor:** 5

---

## 1. Authorization and Isolation

No gaps found. Every partner route sits behind `partner.session` and `auth.partner`, and all partner Work Order, document, finding, clarification, and red-flag lookups start from `$user->firm` via `PartnerWorkOrder::visibleToFirm` (404 otherwise). Platform admin routes are `require.role:superadmin` + `admin.side:central`; founder-desk routes check `canAccessFounder`; superadmin-only actions (override approve/reject, hold decisions, scoring weights, share revoke) are enforced in controllers; founder and investor report lookups start from the owner ID or an active share.

---

## 2. Data Leaks

### [Important] `ReportBuilder::founderView()` includes `red_flags` count in dimension scores
- **Location:** [app/Services/ReportBuilder.php](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/app/Services/ReportBuilder.php#L201) (built from [app/Services/ScoringEngine.php](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/app/Services/ScoringEngine.php#L48-L53))
- **Status:** Confirmed bug
- **Introduced in:** `d810f9e` (*feat: report section builder with founder-safe view and checks (phase 3, step 2)*)
- **Failure scenario:** `ScoringEngine::dimensionScores()` stores `['score', 'matters', 'not_verified', 'red_flags']` per dimension in `assessments.dimension_scores`. `ReportBuilder::autoContent()` copies each dimension array verbatim into the `dimensions` section, and `founderView()` returns `auto` without stripping `red_flags`. Although `ReportSectionBody` only renders `dimension` and `score`, the Inertia page props sent to `Founder/Report/Show` and `Investor/Reports/Show` expose `red_flags: <count>` in JSON — including for restricted red flags.
- **Reproduce:**
  1. Raise a restricted red flag on a legal matter and sync/calculate the assessment.
  2. Create, send, and open the report as the founder (`/founder/report`) or an invited investor (`/investor/reports/{number}`).
  3. Inspect the Inertia `props.sections` payload for `key === 'dimensions'`: `auto[].red_flags` is `1`.
- **Suggested fix:** In `ReportBuilder::autoContent()` (or `founderView()`), whitelist only `['dimension', 'score', 'matters']` for the `dimensions` section.

### [Important] Restricted red-flag details become visible to analysts after a hold is cleared
- **Location:** [app/Http/Controllers/Admin/AssessmentRatingController.php](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/app/Http/Controllers/Admin/AssessmentRatingController.php#L95-L98)
- **Status:** Confirmed bug
- **Introduced in:** `ac0b134` (*feat: red-flag report hold with two-person decision (phase 2, step 4)*)
- **Failure scenario:** `concealed()` returns `$assessment->on_hold && $request->user()->role !== 'superadmin' && $assessment->hasRestrictedFlag()`. Once two superadmins resolve a restricted red-flag hold with `proceed`, `on_hold` becomes `false`. When an assigned analyst subsequently opens `/admin/founder/founders/{founder}/assessment`, `concealed()` evaluates to `false` and `rows()` renders the restricted matter's name, `Red flag` label, and `0` points instead of `"On hold"`.
- **Reproduce:**
  1. Partner raises a restricted red flag on a legal matter (`on_hold = true`).
  2. Two superadmins both record `proceed` on the hold; `on_hold` becomes `false`.
  3. Assigned analyst opens `/admin/founder/founders/{founder}/assessment`.
  4. The restricted red-flag row is no longer concealed as `"On hold"`.
- **Suggested fix:** Always conceal restricted red-flag rows from non-superadmins in `rows()` regardless of `$assessment->on_hold` (keeping `summary()` score concealment tied to `on_hold` if desired).

---

## 3. Money, Concurrency, and State

### [Minor] `ReportService::nextNumber()` retries on `exists()`, not on `Report::create()` unique violation
- **Location:** [app/Services/ReportService.php](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/app/Services/ReportService.php#L258-L270)
- **Status:** Suspicion (theoretical concurrency race; `docs/reviews/README.md` notes a retry against the unique index, which is slightly overstated)
- **Introduced in:** `2cf6cfe` (*feat: report record, numbering and drafting gates (phase 3, step 1)*)
- **Failure scenario:** `nextNumber()` checks `! Report::where('report_number', $number)->exists()` and returns the candidate number before `Report::create()` runs. If two requests create a report for different founders in the same millisecond, both can receive the same `PP-YYYY-NNNN` and the second `Report::create()` will throw a `QueryException` rather than retrying.
- **Suggested fix:** Wrap `Report::create()` in a short retry loop catching unique-key `QueryException` (SQLSTATE `23000`).

### [Minor] Concurrent `AssessmentHoldService::record()` resolution can fire duplicate notifications
- **Location:** [app/Services/AssessmentHoldService.php](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/app/Services/AssessmentHoldService.php#L78-L96)
- **Status:** Suspicion (low-probability race)
- **Introduced in:** `ac0b134` (*feat: red-flag report hold with two-person decision (phase 2, step 4)*)
- **Failure scenario:** If two superadmins record the agreeing decision at the exact same moment (after a third or second decision), both requests can observe `count() >= 2` and both send `AssessmentHoldResolvedNotification`.
- **Suggested fix:** Gate the resolution transition on an atomic `Assessment::whereKey(...)->where('hold_round', $round)->whereIn('hold_state', self::ACTIVE_STATES)->update(...)` check before dispatching the notification.

*MyISAM & Scheduler notes:* All `2026_12_28_*` migrations omit foreign keys and define appropriate indexes. `RelatedPartyDisclosure::release()` uses an atomic `held -> issued` update and `releaseDue()` skips suspended firms. `BusinessDays::add()` skips weekends. `ReportService::finalise()` uses an atomic `founder_review -> final` update.

---

## 4. Scoring Correctness

### [Minor] `VerifiedProfileGate::blockReason()` orders reports by `version` only, not `created_at`
- **Location:** [app/Support/VerifiedProfileGate.php](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/app/Support/VerifiedProfileGate.php#L15-L21)
- **Status:** Suspicion (edge case when a founder has multiple report numbers across stages)
- **Introduced in:** `6a3bcee` (*feat: publish final report scores to the profile and gate Verified Profile (phase 3, step 4)*)
- **Failure scenario:** If a founder has an older `FINAL` Stage 1 report (`PP-2026-0001`, `version = 1`) and a newer `DRAFT` Stage 2 report (`PP-2026-0002`, `version = 1`), `orderByDesc('version')` followed by `firstWhere('status', Report::FINAL)` will still return the Stage 1 `FINAL` report instead of blocking on the newer in-progress Stage 2 report.
- **Suggested fix:** Order by `orderByDesc('created_at')->orderByDesc('version')` and inspect the latest report's status directly.

*Other scoring checks:* `ScoringEngine` points, rounding, weightless `null` overall, stage-limited Self-Scan dimensions, override survival on sync, non-overridable red flags, and `ProfileScorePublisher` as the sole computed-score writer all match the specification.

---

## 5. Security of Documents

No issues found. Uploads and attachments are PDF-only and capped at 25 MB; `PartnerDocumentStamper` watermarks every page per view and logs to `partner_document_views` (deleting the view record and aborting `503` if stamping fails, never falling back to the unstamped file); 30-day access expiry is computed at read time; `Partner/Documents/Show.tsx` renders via `pdfjs-dist` to `<canvas>` with print/download/copy controls disabled.

---

## 6. Test Quality & Verification Results

### Verification Runs (2026-12-28)
- `php artisan test`: **PASS** — 434 passed (3,684 assertions), 0 failures (162.67s).
- `./vendor/bin/pint --test`: **FAIL** (exit code 1) — 42 files failed style checks (line endings, import ordering, spacing, braces). Note: `composer run pint` (listed in `CLAUDE.md`) is not defined in `composer.json`.
- `npx eslint .` (run without `--fix` for read-only review): **PASS** (exit code 0).
- `npx tsc --noEmit`: **PASS** (exit code 0).
- `npm run build`: **PASS** (exit code 0).

### Test Observations
- `docs/reviews/README.md` notes that `assertSessionHasNoErrors()` without `assertRedirect()`/`assertStatus()` was fixed in `ScoringWeightsTest`, `VerifiedProfileScoresTest`, and `PartnerTeamTest`. Several other Phase 1–3 test files (`AdminPartnerFirmTest`, `PartnerAuthTest`, `PartnerClarificationClockTest`, `PartnerDocumentAccessTest`, `PartnerFindingsTest`, `ReportReviewTest`, `ReportSharingTest`) still have `->assertSessionHasNoErrors()` calls without an explicit redirect/status assertion (though most are followed by DB assertions).
- Global Pest helper names in `tests/Feature/*.php` are cleanly prefixed per file; no collisions exist.

---

## 7. Frontend

### [Minor] `Admin/Assessments/Show.tsx` types `founder.id` as `number` instead of `string`
- **Location:** [resources/js/pages/Admin/Assessments/Show.tsx](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/resources/js/pages/Admin/Assessments/Show.tsx#L64)
- **Status:** Confirmed bug
- **Introduced in:** `2ffa255` (*feat: feed legal, commercial and self-scan ratings into assessments (phase 2, step 2)*)
- **Failure scenario:** `Founder` IDs are string ULIDs, not numbers. Typing `founder: { id: number; company: string }` misrepresents the runtime prop type.
- **Suggested fix:** Change `id: number` to `id: string`.

### [Minor] `Founder/Report/Show.tsx` deduplicates share candidates by `name` and `firm` instead of `id`
- **Location:** [resources/js/pages/Founder/Report/Show.tsx](file:///c:/Users/Davytun/Desktop/agency/ClientWorks/app-pinpoint-launchpad/resources/js/pages/Founder/Report/Show.tsx#L76-L88)
- **Status:** Confirmed bug
- **Introduced in:** `ceee1f3` (*feat: founder consent and investor access to final reports (phase 3, step 5)*)
- **Failure scenario:** `sharing.candidates.filter((c) => !sharing.shares.some((s) => s.name === c.name && s.firm === c.firm))` matches by display name and firm. Two investors with identical names (or missing profiles defaulting to `'Investor'` and `null` firm) will collide, hiding the unshared candidate from the select dropdown.
- **Suggested fix:** Include `investor_id` on each share item in `Founder/ReportController::sharingPayload()` and filter by `c.id !== s.investor_id`.

*UI consistency:* All reviewed Phase 1–3 pages and `ReportSection` align with `ui-registry.md` and handle empty, loading, and error states appropriately.

---

## Follow-up (same day)

- **Fixed:** the `red_flags` / `not_verified` counts leaked in `dimensions` of the founder and investor view. `ReportBuilder::founderView()` now allowlists `dimension`, `score`, `matters` (covers reports already saved). Test added in `ReportSectionsTest`.
- **Fixed:** `founder.id` typed `string` in `Admin/Assessments/Show.tsx`.
- **Not changed, needs a decision:** analysts see restricted red-flag rows after the hold is cleared. Concealing them permanently would stop the analyst from naming the matter in the report summary, which the summary check requires. Decide whether the analyst may see cleared restricted flags.
- **Not changed:** report-number retry, hold-resolution double notification, `VerifiedProfileGate` ordering across stages, and the share candidate dedupe by name (all low risk or edge cases).

**Decision:** analysts may see restricted red flags and scores once the hold is cleared. Behaviour unchanged; pinned by a test in `AssessmentHoldTest` and noted in CLAUDE.md.
