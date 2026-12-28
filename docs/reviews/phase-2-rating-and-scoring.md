# Phase 2 review notes: Rating and scoring

Keep notes here, not in code. Deep review still to do after Phase 3.

## Step 1 (2026-12-28): engine, tables, weights page
- `ScoringEngine` is pure and not wired to anything yet; Steps 2 to 4 feed and use it.
- `assessments.dimension_scores / overall_score / band` are a cache of the last calculation, not written by anything yet.
- Rounding: matter repeated across markets is averaged first, then the dimension; each dimension rounds once; overall rounds once. Check this matches the client's sample report numbers when we have them.
- Overall ignores dimensions with no score and divides by the weights of the scored ones only. Confirm with the client that is intended.
- Weights page is superadmin-only, append-only versions; nothing yet blocks finalising a report without weights (Phase 3).
- Open: the "what it means" lines in `config/assessment_scoring.php` are placeholders; replace with the client's exact wording.
