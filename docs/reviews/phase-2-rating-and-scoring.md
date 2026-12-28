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

## Step 4 (2026-12-28): red-flag hold and decision
- Hold comes from two places: a red-flag **rating** and an open red flag raised by the firm (button or finding). Both are tracked as keys (`r:<rating id>`, `f:<flag id>`); a key not in `cleared_keys` holds the assessment.
- States: none, on_hold, awaiting_founder, cleared, closed. `AssessmentHoldService::sync` runs on every recalculation; the scoring engine no longer sets `on_hold` (its own `on_hold` result is unused now).
- Decision: each superadmin records one decision per round (unique index). A round resolves when **two different superadmins record the same decision**. Disagreement leaves it held; a third superadmin can break it. "Ask the founder" keeps the hold and opens a new round; "proceed" and "close" clear the keys and resolve open flags.
- A new red flag after a decided hold starts a new round (round + 1).
- Restricted flags: superadmins see everything; other staff see only "On hold", no scores and no flag detail. The founder side shows nothing at all yet (no report exists until Phase 3: add the neutral "report in progress" line there).
- `PartnerRedFlagService::raise` now recalculates the assessment after the alert is sent (failure is reported, never blocks the alert).
- Open: "close the engagement" only marks the hold `closed`; it does not cancel open Work Orders or stop analysts editing. Decide what closing should do. `forFounder` would open a new draft after a close.
- Open: the COO/CCO split is not enforced (both are superadmins), so two superadmin accounts must exist; with one account a hold can never clear. Check production has two.
- Open: the founder is told nothing automatically on "ask the founder"; Pinpoint relays by hand (as the brief says).

## Step 5 (2026-12-28): polish
- `CLAUDE.md` and `ui-registry.md` updated. Notifications for override requests and hold decisions were built in Steps 3 and 4.
- Not done on purpose: the founder profile / Spotlight still uses analyst-typed scores until Phase 3.
- For the deep review: self-scan sync does not rerun when the founder retakes the diagnostic; `forFounder` after a final or closed assessment opens a new draft version; the band "what it means" lines are placeholders.
