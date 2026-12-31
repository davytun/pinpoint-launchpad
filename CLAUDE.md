# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Commands

### Development

```bash
composer run dev        # starts artisan serve + queue:listen + npm run dev concurrently
```

Or individually:
```bash
php artisan serve
npm run dev
php artisan queue:listen
```

### Frontend

```bash
npm run build           # production Vite build
npm run build:ssr       # SSR build (client + server)
npm run lint            # ESLint with auto-fix
npm run format          # Prettier on resources/
npm run format:check    # check formatting without writing
```

### Backend

```bash
php artisan migrate
php artisan migrate:fresh --seed
php artisan db:seed --class=AdminSeeder
php artisan db:seed --class=DemoDataSeeder   # local/staging only — sample investors, spotlight, blog posts
php artisan tinker
```

### Testing

```bash
php artisan test                                    # run all tests
php artisan test --filter TestName                  # single test
php artisan test tests/Feature/ExampleTest.php      # single file
composer run pint                                   # PHP code style (Laravel Pint)
```

Tests run on SQLite in-memory (`DB_CONNECTION=sqlite`, `:memory:`). No database setup needed.

## Scaffolding — Always Use Artisan

Never write Laravel class files manually. Always generate then customise:

```bash
php artisan make:controller Name
php artisan make:model Name -m        # model + migration together
php artisan make:middleware Name
php artisan make:job Name
php artisan make:seeder Name
php artisan make:request Name
php artisan make:mail Name --markdown
php artisan make:policy Name
php artisan make:event Name
php artisan make:listener Name
```

## Architecture

### Stack

- **Laravel 12** — PHP backend, API + routing
- **Inertia.js v2** — bridge between Laravel controllers and React; no separate API layer
- **React 19 + TypeScript** — all frontend pages
- **Tailwind CSS v4** — configured via `@tailwindcss/vite` plugin (no `tailwind.config.js`)
- **shadcn/ui** — component library via `components.json`; Radix UI primitives + Lucide icons
- **Ziggy** — exposes Laravel named routes to JS via `route()` helper

### Request Lifecycle

Controllers return `Inertia::render('PageName', $props)`. The Blade root template (`resources/views/app.blade.php`) is rendered once; Inertia handles subsequent navigation client-side. Page components live in `resources/js/pages/` and are resolved by name in `app.tsx`.

### Shared Inertia Props

`HandleInertiaRequests` middleware shares these props to every page:
- `auth.user` — authenticated user or null
- `name` — app name
- `quote` — object with `message` and `author`

### Authentication

Staff use the web guard (`routes/auth.php`, `resources/js/pages/auth/`). Founders and investors have separate guards and login surfaces:

- Founder: `/founder/login` (`auth.founder`)
- Investor: `/investor/login` (`auth.investor`)
- Partner law firm: `/partner/login` (`auth.partner`, guard `partner`, model `PartnerUser`). Password, then mandatory authenticator MFA. 30 minute idle timeout (`partner.session`). Invite links use the `partners` password broker; no temporary passwords are emailed.

### Role System (staff)

`users.role` is one of `superadmin | analyst | compliance | investor_relations`. The retired `support` value is no longer operable.

Desk access helpers on `User`: `canAccessPlatformAdmin()`, `canAccessFounderAdmin()`, `canAccessInvestorAdmin()`, `defaultAdminHomeRoute()`. Protect admin routes with:

```php
Route::middleware(['require.role:superadmin', 'admin.side:central'])->group(...);   // Platform
Route::middleware(['admin.side:founder', 'require.role:superadmin,analyst'])->...; // Founder desk
Route::middleware(['admin.side:investors', ...])->...;                               // Investor desk
```

Middleware: `RequireRole` (`require.role`), `EnsureAdminSide` (`admin.side:central|founder|investors`).

### Admin desks

| Desk | URL prefix | Roles |
|---|---|---|
| Platform | `/admin` | superadmin |
| Founder | `/admin/founder/*` | superadmin, analyst |
| Investor | `/admin/investors/*` | superadmin, compliance, investor_relations |

### Partner law firms

Independent law firms review the legal parts of each paid assessment through a restricted portal (`resources/js/pages/Partner/`, layout `partner-layout.tsx`). Admin screens are superadmin-only on the Platform desk (`/admin/partner-firms`, `partner-work-orders`, `partner-clocks`, `partner-document-views`). No new staff role exists: the COO and CCO are superadmins, and red-flag alerts go to all superadmins.

- **Isolation:** every partner lookup starts from the user's firm via `PartnerWorkOrder::visibleToFirm($firm)` and returns 404 otherwise. Firm payloads are allowlists (`toFirmArray`); never add founder contact details, scores or report data.
- **Documents:** PDF only, 25 MB cap, watermarked per view by `PartnerDocumentStamper` (setasign/fpdi), shown with pdfjs-dist on canvas, no download or print. Every delivery is logged in `partner_document_views`. Access ends 30 days after `findings_accepted_at` or on cancel (computed at read time). The watermark deters and traces; it cannot stop screenshots.
- **Findings and red flag:** matters live in `config/legal_matters.php`. Red-flag alerts use `Notification::sendNow` after the flag is saved.
- **Clock:** `App\Support\TurnaroundClock`, calendar days, paused while an information request is open.
- **Related-party firms:** orders go straight to the firm like any other. `App\Services\RelatedPartyDisclosure` sends the founder one information-only notice per related firm (clause 7.3 of the agreement), also shown on the dashboard until the findings are accepted. There is no founder approval, hold or wait. This is the only place a firm is named to a founder.
- **MyISAM:** no foreign keys or cascades; indexed columns only.
- Phase 2 (scoring, red-flag decisions, report hold) and Phase 3 (report builder) are not built.

### Assessment scoring (Phase 2)

Rules live in `config/assessment_scoring.php`; the pure calculator is `App\Services\ScoringEngine`; `App\Services\AssessmentService` collects ratings onto one draft `assessments` row per founder and stage. This is separate from the diagnostic's `ScoringService` (low/mid/high): never mix the two.

- **Sources:** law firm findings (copied when a superadmin accepts findings), and the analyst's ratings: commercial matters, up to 2 extra metrics, and the areas with no document-based matter (`App\Support\AnalystMatters`: Agility and Network at every stage, plus Alignment and Operations at Stage 1). Self-Scan answers never count. Unrated areas block a report from starting; below Stage 3 they are founder-reported and never listed as findings. Page: `/admin/founder/founders/{founder}/assessment` (founder desk, superadmin and assigned analyst).
- **Assessment questionnaire:** founders answer the client's own questions at `/founder/questions` (`config/assessment_questionnaire.php`, copied word for word from his PARAGON Assessment Instrument PIA-01; never reword or add). Stage 1 asks 22 topics, Stages 2 and 3 all 37. `App\Support\AssessmentQuestionnaire` saves, submits and locks; a superadmin reopens. The analyst rates one rating per topic only in the areas in `assessment_scoring.rated_from_answers`; other answers are reference. `config/assessment_reviewer_notes.php` (verify, score, red flags) is staff only.
- **Complete Submission:** a superadmin confirms a founder's document submission on the Assessment ratings page (`founders.submission_completed_at`, reopenable, both audited). Work Orders can only be issued for confirmed founders.
- **Points:** Verified 100, Minor gap 65, Material gap 25, Not verifiable 25 ("not verified"), Red flag 0. Dimension = rounded average of its matters; overall = weighted average using the active `scoring_weight_sets` row (append-only, superadmin page `/admin/scoring-weights`). No weights saved means no overall score.
- **Override:** changing a firm's rating needs a reason and approval by a **different** superadmin (`assessment_overrides`); never for red flags; approved rows read "Pinpoint assessment" and survive later syncs.
- **Red-flag hold:** `AssessmentHoldService`. Hold states none, on_hold, awaiting_founder, cleared, closed. Two different superadmins must record the same decision per round (proceed, ask the founder, close). Restricted flags: only superadmins see detail while the hold is active; other staff see "On hold". Once the hold is cleared, assigned analysts see the flag and scores (decided). Needs at least two superadmin accounts.
- Computed scores reach the founder profile only through `ProfileScorePublisher`, when a report becomes Final (see Assessment reports).

### Assessment reports (Phase 3)

`reports` are numbered `PP-YYYY-NNNN`, one row per version (`superseded` once revised). Staff: `/admin/founder/reports` (superadmin and assigned analyst). Founder: `/founder/report`. Investor: `/investor/reports`.

- **Flow:** draft (gates in `ReportService::blockers`: findings accepted for every live Work Order, no red-flag hold, weights saved) -> analyst writes summary and actions -> `send` freezes it and opens a 5 business day founder window -> founder raises factual corrections or confirms -> final (by the founder, or by `php artisan reports:close-review-windows` hourly once the window passes and no correction is open). A change after sending is a new version (`revise`).
- **One allowlist:** everything a founder or investor reads comes from `ReportBuilder::founderView()`. Never build founder or investor output from the raw assessment. Rules: restricted-flag matters removed, the law firm is never named, overridden ratings read "Pinpoint assessment", eligibility reasons about red flags or holds are replaced by a neutral line. Add a leak test when adding anything to it.
- **Profile scores:** `ProfileScorePublisher` is the only writer of computed scores to `founder_profiles` (sets `score_report_id`, which locks the typed score fields). `VerifiedProfileGate` blocks verifying a badge unless the latest report is Final and eligible (`VerifiedProfileEligibility`, default rule still to be confirmed by the client).
- **Sharing:** `ReportSharing`. Founder consent per report number and investor (only investors who showed interest); investors read the latest final version, read-only, every open logged in `report_views`; no investor PDF.
- **Placeholder wording** lives in `config/report.php` and the band lines in `config/assessment_scoring.php`; replace with the client's text. PDF: `resources/views/pdfs/assessment-report.blade.php` (dompdf).
- **Scheduler:** the cPanel `schedule:run` cron must run for `reports:close-review-windows`.

### Money path

Primary: diagnostic → PIA request (`/checkout/request`) → offline admin confirm → BoldSign → founder setup. Paystack initiate is removed; webhook/success remain only for historical references (`paystack_reference` may store offline IDs like `offline-pia-{id}`).

### Founder Services Agreement

The agreement text lives in one place: `resources/legal/founder-services-agreement.md`. After editing it, bump `legal.founder_agreement_version` in `config/legal.php`, run `php artisan agreement:generate-template`, upload `storage/app/founder-services-agreement-template.pdf` to BoldSign, place the signature/date fields, and update `BOLDSIGN_TEMPLATE_ID`. Field ids sent by `BoldSignService` must match `GenerateAgreementTemplate::FIELDS` (covered by a test). The public copy is at `/founder-services-agreement`.

### Layouts

Admin uses `resources/js/layouts/admin-layout.tsx` (three desk shells). Founder uses `founder-layout.tsx`. Investor pages use `InvestorHeader`. Auth pages use `auth-layout.tsx`.

### Database

Target is **MySQL** (cPanel shared hosting). Config: `strict: false`, `utf8mb4`/`utf8mb4_unicode_ci`. Credentials come from `.env` — see `.env.example` for expected keys (`DB_DATABASE=pinpoint_db`, `DB_USERNAME=pinpoint_user`).

### Key Pending Work

- `ADMIN_PASSWORD` must be set in `.env` before running `AdminSeeder`
- `TESTER_GUIDE_TOKEN` must be set in `.env` for `/tester-guide` (no default token)
