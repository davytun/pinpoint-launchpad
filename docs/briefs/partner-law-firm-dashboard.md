# Partner Law Firm Review — Project Brief

Status: scoped with the client (Senator), not built. Date: 2026-12-28.
Phase 1 execution plan is agreed separately; this file is the design brief a fresh session can pick up cold.

## 1. What this is

Every paid assessment gets a legal review by an independent partner law firm, done **inside the platform** (partner agreements and data-protection obligations forbid moving documents by email). The firm's ratings set the scores. The platform builds the assessment report, holds it on red flags, and gates the Verified Profile.

The firm is a restricted workspace. It is not a copy of the founder or investor dashboards.

## 2. Actors

| Actor | Role |
|---|---|
| Founder | Uploads documents as today. Later reviews the draft report. Never sees or contacts the firm. |
| Analyst | Owns the audit. Rates commercial matters, writes summary, observations, action text. |
| Superadmin (the COO and CCO) | No new roles. The COO and CCO use superadmin accounts. Superadmins create firms, issue and cancel Work Orders, confirm submission complete, accept or return findings, approve rating changes, receive red-flag alerts and review them, and see the document view log with export. |
| Partner firm admin | Accepts/declines Work Orders, adds and removes the firm's own lawyers. |
| Partner lawyer | Reviews documents, fills in findings; a supervising lawyer signs off. |

## 3. Journey

```
Founder uploads documents
  -> COO confirms submission complete (sets "Complete Submission" date)
  -> Work Order(s) issued to partner firm(s) (one per market at Stage 3)
       [related-party firm: founder told first, can ask for another firm]
  -> Firm accepts (conflict tick) -> views documents on screen -> findings -> supervisor signs
     Analyst rates commercial matters; Self-Scan covers self-reported dimensions
  -> Pinpoint accepts findings (starts 30-day access window)
  -> ratings -> scores -> dimension scores -> overall score and band
  -> Red flag? report ON HOLD -> COO + CCO decide (proceed / ask founder / close engagement)
  -> Draft report -> founder review (5 business days) -> Final
  -> Verified Profile if eligible -> shared with investors only with founder consent
```

The analyst does not wait for the firm: the audit continues and findings can be added later. The report cannot move to draft until every Work Order has findings accepted.

## 4. Phases

1. **Partner firm portal** (client's original ask): firm accounts + MFA, Work Orders, scoped watermarked document viewer + view log, findings form with sign-off, clarification thread, red-flag alert, turnaround clock, admin side (firms, assignment, clocks, findings review, CCO log).
2. **Rating and scoring:** rated matters for the analyst, computed dimension scores, override rule with COO approval, red-flag hold and restricted flags, weights admin setting.
3. **Report builder:** 11-section report, versions, founder draft review, final lock, Verified Profile eligibility, per-recipient investor consent.

Each phase is usable on its own. Re-verification is out of scope.

## 5. Firm-side requirements (from the client)

- Work Order: client, tier, scope, jurisdictions, fee, target turnaround. Accept/decline; accept requires a conflict-check tick; record who and when.
- Documents: only those attached to Work Orders the firm accepted. View-only, watermarked with firm and user name, no download or print. Access ends 30 days after Pinpoint accepts the findings, or immediately on cancellation.
- Findings: per matter, rating (Verified, Minor gap, Material gap, Red flag, Not verifiable), finding (max 40 words, written for Pinpoint), evidence relied on, supervising lawyer sign-off.
- Red-flag button: timestamp, immediate email + in-app alert to COO and CCO.
- Clarification thread: firm to Pinpoint only. Pinpoint relays to founders by hand.
- Clock: days remaining, paused while a request for information is open. Show memo acceptance and invoice status.
- Individual logins with MFA. Firm admins manage their own lawyers. Every view of a client document is logged (user, document, time); CCO view with export.
- Firms must never: see any client, investor or sponsor outside their accepted Work Orders; see or edit Pinpoint's report, scores or Verified Profiles; browse any startup directory.
- Admin side: create firms and users, assign Work Orders, see turnaround clocks across all firms, review submitted findings.
- Hours guide per stage: Stage 1 about 3h, Stage 2 about 5h, Stage 3 about 8h per market.
- Related-party flag on each firm: if the firm is related to Pinpoint the founder is told its name and the relationship before the review starts and can ask for a different firm. Otherwise the firm is never named on the founder side, in the Order Form or in the report.

## 6. Scoring rules (client document "Assessment Scoring Rules", 28 Dec 2026)

| Rating | Score |
|---|---|
| Verified | 100 |
| Minor gap | 65 |
| Material gap | 25 |
| Not verifiable | 25, labelled "not verified" |
| Red flag | 0, report goes on hold |
| Not applicable at stage | left out of the average |

Dimension score = simple average of its matters, rounded. Each matter feeds exactly one PARAGON dimension. Overall score = weighted average of seven dimensions (weights an admin setting, versioned per report, still to be decided by the client).

Bands: 80-100 Investment-ready; 60-79 Investment-worthy; 40-59 Building foundations; below 40 Early stage. Each has a fixed "what it means" line (see client screenshots / sample report).

### Legal matters (firm) -> dimension

| Matter | Stage | Dimension |
|---|---|---|
| Incorporation and good standing | 1 | Governance |
| Share register and cap table | 1 | Governance |
| Founder IP assignments | 1 | Potential |
| Contractor and builder IP assignments | 1 | Potential |
| Trademark search and registration | 1 | Potential |
| Annual returns and statutory filings | 1 | Risk |
| Primary operating licence | 1 | Risk |
| Data protection basics | 1 | Risk |
| SAFEs, convertibles, option pool and vesting | 2 | Governance |
| Board and shareholder records | 2 | Governance |
| Shareholders' agreement terms | 2 | Governance |
| Key commercial contracts (top five) | 2 | Operations |
| Key-personnel contracts (IP and confidentiality) | 2 | Potential |
| Regulatory check for primary activity | 2 | Risk |
| Litigation and registry searches | 2 | Risk |
| Group structure and intercompany agreements | 3 | Governance |
| Investor rights from earlier rounds | 3 | Governance |
| Material contracts (over 10% of revenue) | 3 | Operations |
| IP registrations in each market | 3 | Potential |
| Key IP licences in and out | 3 | Potential |
| Regulatory deep-dive | 3 | Risk |
| Foreign-investment filings | 3 | Risk |
| Open-source compliance | 3 | Risk |

Stages are cumulative (Stage 2 includes Stage 1, Stage 3 includes both). Stage 3 per-market matters repeat per market and are averaged.

### Commercial matters (analyst) -> dimension

Revenue tie-out (2, Alignment); Unit economics LTV:CAC (2, Alignment); Burn and runway (2, Risk); Active customers (2, Potential); Key supplier contracts (2, Operations); Data-room completeness (3, Operations). Analyst may add up to two more headline metrics (default dimension: Alignment).

Agility and Network have no matter: Self-Scan at Stages 1 and 2, analyst at Stage 3. At Stage 1 Alignment and Operations are also self-reported.

## 7. Report (client document "Assessment Report, Sample and Field Specification")

Eleven sections: Cover; Scope and limits; Readiness summary; PARAGON dimension scores; Legal findings; Commercial findings; Open matters ranked; Action plan; Verified Profile eligibility; Factual accuracy review; Important notices; plus Appendix A (documents reviewed). Each field has a source: Platform, Calculated, Firm form, Analyst, Fixed. Footer: report ID (PP-YYYY-NNNN), status, version, page, "Confidential - prepared for [Company]".

Ten gates (developer appendix): draft locked until all Work Orders accepted; red-flag hold until COO and CCO decide; restricted flags never shown to the founder; summary must name every Material gap and Red flag; override needs COO approval and a logged reason (row relabelled "Pinpoint assessment"); 5-business-day founder window; final lock with versions; Verified Profile only when Eligible; investors see the report only with founder consent per report and recipient; full audit log.

## 8. Decisions made by us (not yet confirmed with the client)

1. Firm named in the report only when related to Pinpoint (follows his stated rule; his sample cover names the firm, which contradicts it). One setting, easy to flip.
2. Weights: admin setting, empty. Drafts allowed; reports cannot be finalised until weights are saved.
3. Self-Scan answer options pre-filled 100 / 65 / 25 by rule (best / next / rest), editable by admin.
4. Agility and Network analyst-scored at Stage 3.
5. Extra analyst headline metrics feed Alignment by default.
6. "Sponsors" treated as investors; no separate user type.
7. No new staff roles (confirmed by the developer): the COO and CCO are superadmin accounts. Red-flag alerts go to all superadmins. The senior reviewer is any superadmin chosen per report. All partner admin screens are superadmin-only on the Platform desk.
8. Not applicable is set by the system by stage, never by the firm.
9. Red flag: rating raises the alert automatically; stays 0 until COO and CCO decide (and after, if shown); analyst sees only "on hold" for restricted cases; founder sees one neutral "report in progress" for every case.
10. LTV:CAC from a short structured form on the founder side.
11. Legal checklist built from the full matter list (the sample shows only 12 of 15 Stage 1+2 rows).
12. Investor consent and visibility change left to Phase 3; Spotlight unchanged until then.
13. Related-party firm: founder told first; order held until founder responds or a short window passes (suggested 3 business days, a guess).
14. Firm documents are PDF only (shared cPanel host cannot convert Word/Excel).

## 9. Risks

- Scope is much larger than the original ask; phasing protects launch.
- View-only plus watermark deters leaks but cannot stop screenshots. The client must be told plainly.
- Isolation is the main correctness risk: never resolve partner resources by bare route-model binding; return allowlisted fields only; never touch profile, score or badge columns in partner payloads.
- Production DB is MyISAM: no foreign keys, no cascades; delete child rows explicitly; compute expiry from timestamps, not a scheduler.
- Queue: red-flag mail must not sit in `jobs` without a worker; send sync or directly.
- Two scoring systems must stay separate: the diagnostic (`low`/`mid_low`/`high`) vs the assessment (four bands).
- Analyst score entry (profile radar data) is replaced by matter ratings in Phase 2.
- Existing admin and desk middleware must treat a signed-in partner as a hard 403, and partner sessions must not bleed across guards.
- Because the COO and CCO are both superadmins, "restricted" (CCO-only) red flags are visible to every superadmin, and the COO plus CCO two-person review (Phase 2) means two different superadmin accounts must each record it.

## 10. Out of scope

Re-verification; a separate sponsor user type; firm invoice uploads or payments; any firm-to-founder contact; a report generator (until Phase 3).

## 11. Open items still needing the client eventually

Overall score weights; the Self-Scan answer to score mapping content; confirmation of decisions 1, 3 and 13 above.

## 12. Phase 1 spike result: PDF watermark stamping (2026-12-28)

Tested in a scratch folder outside the project: setasign/fpdi (free) + setasign/fpdf for stamping, pdf.js 6.5 to check the output, 10 test PDFs, PHP 8.4 with a 128 MB memory cap to mimic shared hosting.

- **Works:** classic-format PDFs (both real project PDFs, 25 pages / 1.2 MB included), mixed page sizes, landscape and rotated pages, a 250-page file (0.7 s, 8 MB), a 27 MB scan (needs about 92 MB). Output renders correctly, the tiled firm + lawyer name + time + Work Order reference watermark is readable over the content, and a per-view trace id is embedded in the PDF keywords.
- **Fails (free FPDI limitation):** PDFs that use compressed cross-reference / object streams (PDF 1.5+, common from Word and Acrobat) and encrypted PDFs, including owner-password-only ones. These throw a `CrossReferenceException`.
- **Fix confirmed:** re-saving the same files in classic format (and removing encryption) makes every one of them stamp fine. We tested the re-save with pikepdf, which is not available on shared hosting. Staff can get the same result by re-printing to PDF.
- **Memory:** peak is about 3.5x the file size. A 27 MB scan crashed at a 64 MB limit and passed at 128 MB.
- **Watermark strength:** it is vector text in the page content, so a determined person with PDF editing tools could strip it from a saved copy. It deters casual leaks and traces a leak to a view; it does not make leaks impossible.

Decisions this drives for Phase 1:
1. Attaching a document to a Work Order runs a dry-run stamp ("preflight"). If it fails, staff see why and upload a re-saved "firm copy" for that Work Order. The founder's original is never changed.
2. Firm-visible documents are capped in size (proposed 25 MB) and the stamper checks available memory first.
3. Optional later upgrade: the paid FPDI PDF-Parser add-on, or server-side normalization if the host has qpdf or Ghostscript. Need to check the real cPanel host (memory_limit, exec, Imagick, Ghostscript).
