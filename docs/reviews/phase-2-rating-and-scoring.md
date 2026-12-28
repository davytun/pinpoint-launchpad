# Phase 2 review notes: Rating and scoring

Keep notes here, not in code. Deep review still to do after Phase 3.

## Step 1 (2026-12-28): engine, tables, weights page
- `ScoringEngine` is pure and not wired to anything yet; Steps 2 to 4 feed and use it.
- `assessments.dimension_scores / overall_score / band` are a cache of the last calculation, not written by anything yet.
- Rounding: matter repeated across markets is averaged first, then the dimension; each dimension rounds once; overall rounds once. Check this matches the client's sample report numbers when we have them.
- Overall ignores dimensions with no score and divides by the weights of the scored ones only. Confirm with the client that is intended.
- Weights page is superadmin-only, append-only versions; nothing yet blocks finalising a report without weights (Phase 3).
- Open: the "what it means" lines in `config/assessment_scoring.php` are placeholders; replace with the client's exact wording.

## Step 2 (2026-12-28): feeding ratings in
- `AssessmentService` collects the three sources onto one draft assessment per founder and stage; `stageFor` = higher of the paid tier's stage and the highest Work Order stage.
- Legal: copied when a superadmin accepts findings (`PartnerFindingReviewController::accept`). A returned-then-resubmitted set simply overwrites (updateOrCreate). Stage 3 market = the Work Order's jurisdictions.
- Self-Scan: rank rule per question (best 100, next 65, rest 25), stage-limited dimensions (Stage 1: Agility, Network, Alignment, Operations; Stage 2: Agility, Network; Stage 3: none). **Not built: admin editing of the mapping** (brief decision 3 said "editable"). Decide whether it is needed.
- Self-Scan ratings are stored as verified/minor_gap/material_gap so the engine can reuse them; `source = self_scan` tells them apart. Check wording in any screen that says "Verified".
- Analyst: commercial matters plus up to 2 extras (feed Alignment); analysts cannot give a red flag (our decision; only the firm's findings raise one). Agility and Network analyst matters added at Stage 3.
- `on_hold` is recalculated from the ratings on every calculation; Step 4 must keep a decided hold from flipping back.
- Self-Scan sync happens on opening the page if none exists and on every save; it does not re-run if the founder retakes the diagnostic later.
- Analyst page is a minimal input screen; the full staff score view is Step 3.

## Step 3 (2026-12-28): staff score view and override rule
- The assessment page (founder desk) now lists every rating with its source (Law firm / Analyst / Founder Self-Scan, or "Pinpoint assessment" once overridden), "Not verified" for not-verifiable, and the points.
- Override: only law-firm ratings, never a red flag (either way; that is Step 4's decision flow). One pending request per rating. Needs a reason of at least 10 characters. A **different superadmin** approves or rejects; rejecting needs a note. The original rating is kept; the score only moves on approval. Decisions are claimed atomically so two approvals cannot both apply. An approved override is never overwritten by a later sync of the firm's findings.
- Audit log: requested, approved, rejected. Other superadmins get an in-app and email notice (no rating detail in it).
- **Deviation from the plan:** the old typed radar entry on `AdminProfileController` is NOT replaced yet and nothing writes the computed scores to the founder profile. Reason: profiles feed Spotlight; pushing half-finished scores (legal in, commercial still missing) would show investors incomplete numbers. Do it in Phase 3 when a report is finalised, as the single path, then lock the manual fields. Until then the analyst-typed scores still drive Spotlight.
- Real bug found while testing: the override notification took `int $founderId` but founder ids are strings, so requesting a change returned a 500. Fixed. Lesson: in tests, `assertSessionHasNoErrors()` alone passes on a 500; also assert `assertRedirect()`.
- Other earlier tests that only use `assertSessionHasNoErrors()` could hide a 500. Check in the deep review.
- `phpunit.xml` memory limit raised to 512M: the whole suite had grown past PHP's 128M default (a dompdf test tipped it over).
