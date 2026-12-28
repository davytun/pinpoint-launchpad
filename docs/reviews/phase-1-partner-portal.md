# Phase 1 review notes: Partner portal

Status: built. Light review done 2026-12-28. **Deep line-by-line review still to do after Phase 3.**
Keep notes here, not as comments inside code. Add new findings at the bottom with a date.

## Checked so far (light pass)
- Every brief item in section 4 and 5 has code and a test.
- Isolation: partner lookups all start from the firm via `visibleToFirm`; no bare route-model binding; admin and founder routes return 403 for a partner; founder card exposes no order details.
- Full suite passed (348 tests) before the final fixes; the 22 tests on the changed code pass after them. Not opened in a real browser.

## Found and fixed
- Double release race on held orders: release is now one atomic update; only the winner notifies the firm.
- Release to a suspended firm: blocked in the auto release and in the admin release.
- `ui-registry.md`: partner portal patterns recorded.
- Step 5: admin Work Order page was missing the `FounderDocument` import (would 500).

## Open / to look at in the deep review
- Founder card and partner pages use raw colour classes, not tokens (matches the founder dashboard, not tokenised).
- `releaseDue()` also runs inside three GET requests (fallback if cron is off). Decide whether to keep.
- Cancelling a held order after the founder asked for a different firm does not tell the founder (brief says Pinpoint relays by hand).
- Founder notice and admin alert emails are untested beyond a manual render (tests fake notifications).
- Window for related-party disclosure is 3 business days with no holiday calendar (our default, client not told).

## Needs doing outside the code
- Run migrations on the main and production databases; `composer install` for new packages.
- Check the cPanel `schedule:run` cron is active (release command depends on it).
- Try a real contract PDF on cPanel (PDF stamper needs about 3.5x file size in memory).
- Tell the client: the watermark deters and traces but cannot stop screenshots; firms can only be shown PDFs.
