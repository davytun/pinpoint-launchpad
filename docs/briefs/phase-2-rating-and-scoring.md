# Phase 2 plan: Rating and scoring

Date: 2026-12-28. Builds on Phase 1 (findings already store a rating per legal matter and the matter's dimension in `config/legal_matters.php`). Rules come from brief section 6 and 8.

## Goal
Turn ratings into scores: matter rating -> dimension score -> overall score and band. Handle red flags with a report hold and a two-person decision. Replace the analyst's hand-typed radar scores.

## What exists
- `partner_findings` (rating per matter per Work Order), accepted by Pinpoint via `findings_accepted_at`.
- `config/legal_matters.php`: 23 matters with stage and dimension.
- `partner_red_flags` and the red-flag alert (Phase 1). No decision flow yet.
- Old system: `AdminProfileController::update` takes a typed `overall_score` and radar data; `ScoringService` scores the diagnostic (separate, stays untouched).

## Steps (each small, tested, with a short summary after)

**Step 1: Scoring engine and settings (no screens)**
- `config/assessment_scoring.php`: rating points (Verified 100, Minor gap 65, Material gap 25, Not verifiable 25, Red flag 0), bands and their "what it means" lines, commercial matters with stage and dimension.
- Tables: `assessments` (one per founder and stage run, status, hold state, weights version), `assessment_ratings` (assessment, matter key, source legal|commercial|self_scan, market, rating, points, not_applicable), `scoring_weights` (versioned, seven dimensions).
- `App\Services\ScoringEngine` (pure): average per dimension, rounded; not-applicable left out; Stage 3 per-market matters averaged; weighted overall; band. Heavy unit tests with the client's examples.
- Admin setting page for weights (superadmin). Empty until the client decides; reports cannot be finalised without saved weights.

**Step 2: Feed ratings in**
- On "accept findings" (Phase 1 action), copy the firm's ratings into `assessment_ratings`.
- Analyst form (Founder desk) for the 6 commercial matters plus up to 2 extra headline metrics (default Alignment). Agility and Network analyst-scored at Stage 3.
- Self-Scan answers mapped to 100 / 65 / 25 (pre-filled, admin editable) for the self-reported dimensions.

**Step 3: Staff score view and override rule**
- Founder desk shows dimension scores, overall, band, and "not verified" labels, built from ratings. Replaces the typed radar entry on `AdminProfileController`.
- Override: a changed rating needs a logged reason and COO approval (a superadmin other than the requester); the row is relabelled "Pinpoint assessment". Full audit log.

**Step 4: Red-flag hold and decision**
- A red-flag rating scores 0 and puts the assessment on hold automatically.
- Decision screen for superadmins: proceed, ask the founder, or close the engagement. Needs two different superadmin accounts to each record it; reasons logged.
- Restricted flags: analyst sees only "on hold"; founder sees one neutral "report in progress" for every case, never the flag. Visible to all superadmins (no new roles).

**Step 5: Polish**
- Notifications for hold, decision and approvals; admin nav; `CLAUDE.md` and `ui-registry.md`; notes in `docs/reviews/phase-2-rating-and-scoring.md`; commit.

## Decisions we make ourselves (flag to the client at the end)
- Weights empty until the client gives them; drafts allowed, finalising blocked.
- Agility and Network analyst-scored at Stage 3; Self-Scan at Stages 1 and 2.
- "Not applicable" is set by the system from the stage, never by the firm.
- Red flag stays 0 until both superadmins decide, and after if it stands.

## Risks
- Two scoring systems must stay separate: diagnostic (`low`/`mid_low`/`high`) vs assessment (four bands). Do not touch `ScoringService`.
- MyISAM on prod: no foreign keys or cascades; indexed columns only.
- Existing profile score fields are read by the founder dashboard, Spotlight and investors. Keep them working; the new engine writes to them only through one clear path.
- Two-person rule needs two distinct superadmin accounts. If only one exists the hold cannot clear: check how many superadmins exist.

## Open questions (default beside each)
1. Dimension weights: client still to decide. Default: leave empty, block finalising.
2. If only one superadmin exists, allow a single-person decision with a warning? Default: no, require two.
3. Does a Stage 2 or 3 re-run replace the earlier ratings or add a new version? Default: new version, old kept.

## Verify
`php artisan test`, `composer run pint`, ESLint, `tsc --noEmit`, `npm run build`. Engine tests use the client's sample numbers.
