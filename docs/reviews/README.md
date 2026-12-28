# Review notes index

One file per phase. Each lists what was checked, what was found and fixed, and what is still open. Add new findings at the bottom of the right file with a date; do not put review comments in code.

| File | Covers |
|---|---|
| `phase-1-partner-portal.md` | Law firm portal: login, Work Orders, documents, findings, red flag, clock, related-party disclosure, notification inbox |
| `phase-2-rating-and-scoring.md` | Scoring engine and weights, feeding ratings, overrides, red-flag hold |
| `phase-3-report-builder.md` | Report record and gates, sections, founder review and versions, score push and Verified Profile gate, investor consent |

## Deep review still to do (all phases)
Do after the client's wording is in. Suggested order: isolation and leakage first (partner, founder and investor views), then money and access rules, then the open items in each file.

## Things to do outside the code before going live
- Run all migrations on the production database; `composer install`; `npm run build`; clear caches.
- Check the cPanel `schedule:run` cron (release due orders, close report windows).
- Make sure at least two superadmin accounts exist (red-flag holds and overrides need two people).
- Save the dimension weights (Admin, Scoring weights) once the client decides them.
- Replace placeholder wording: `config/report.php`, band lines in `config/assessment_scoring.php`.
- Confirm with the client: Verified Profile rule, whether low-score profiles should be unpublished, investor PDF, consent per version.
- Try a real contract PDF and a real report PDF on cPanel (memory).
- Tell the client plainly: the watermark deters and traces but cannot stop screenshots; firms see PDFs only.

## Deep review pass (all phases)

- **Route authorization:** all 104 partner, assessment, scoring and report routes audited. Partner routes sit behind `partner.session` and `auth.partner` (login, reset and MFA challenge routes are intentionally open and throttled). Platform screens are `require.role:superadmin`. Founder-desk routes are superadmin plus analyst, and each controller then checks `canAccessFounder`. Override approval, hold decisions and share revoke are superadmin only in the controller. No gaps found.
- **Founder and investor scoping:** every report lookup starts from the founder id or the investor's active share. No gaps found.
- **Hidden-500 tests:** 46 tests used `assertSessionHasNoErrors()`; the ones in ScoringWeights, VerifiedProfileScores and PartnerTeam tests now also assert a redirect.
- **Report numbers:** allocated with a retry against the unique index (works on MyISAM). Left as is.
- No code bugs found in this pass. Open client decisions are unchanged (see the phase notes).
