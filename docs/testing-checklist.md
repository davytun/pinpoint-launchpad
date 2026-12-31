# Partner Law Firms: test checklist

Use two browser profiles: **A** = `admin@app.pinpointlaunchpad.com`, **B** = `admin2@app.pinpointlaunchpad.com` (both superadmin, password from `ADMIN_PASSWORD`).

## Setup
- [ ] `composer run dev` running
- [ ] `MAIL_MAILER=log` in `.env` (read invite links from `storage/logs/laravel.log`), server restarted
- [ ] Scoring weights saved (placeholders: replace at `/admin/scoring-weights`)

## Founder
- [ ] Complete the diagnostic, submit the PIA request
- [ ] A confirms payment offline, agreement and founder setup done

## Partner firm
- [ ] A creates a firm and a firm admin at `/admin/partner-firms`
- [ ] Invite link works, password set, authenticator set up
- [ ] `/partner/login` signs in with password then code

## Complete Submission and Work Order
- [ ] Founder not in the Work Order dropdown before confirming
- [ ] A clicks Confirm submission complete on `/admin/founder/founders/{id}/assessment`
- [ ] Founder now appears; scope under 30 characters is rejected
- [ ] Stage fills in from what the founder paid for, and lower stages are not offered
- [ ] PDF attached; warning shows when none attached
- [ ] Reopen submission blocks the next order
- [ ] Related firm: order goes straight to the firm, founder sees a short notice with nothing to approve

## Firm side
- [ ] Sees matters, document count and scope; no founder details
- [ ] Document opens watermarked, no download or print
- [ ] Clarification reply appears within about 3 s; clock pauses while open
- [ ] Rates every matter, findings up to 40 words, submits

## Scoring
- [ ] A accepts findings; ratings copy over
- [ ] Commercial ratings and up to 2 extra metrics saved
- [ ] Override: A proposes, B approves (A cannot approve own)
- [ ] Red flag: hold starts; A and B record the same decision to clear
- [ ] Founder answers the questions at `/founder/questions` (87 at Stage 1, 145 at Stages 2 and 3), leaves, comes back, submits; answers lock
- [ ] Superadmin reopens the questions and the founder can edit again
- [ ] Analyst reads the answers and rates each Agility and Network topic (also Alignment and Operations at Stage 1); a report cannot start until they are rated

## Report
- [ ] Draft blocked until findings, hold and weights are in place
- [ ] Summary and actions written, report sent, 5 business day window opens
- [ ] Founder raises a correction or confirms at `/founder/report`; report goes final
- [ ] Profile score appears on the founder profile
- [ ] Founder shares, investor (with interest) reads at `/investor/reports`

## Leak checks
- [ ] Founder and investor views show no red-flag detail
- [ ] No law firm name in the report, for the founder or the investor
- [ ] Partner session locks after 30 minutes idle
