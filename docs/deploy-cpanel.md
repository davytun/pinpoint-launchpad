# cPanel redeploy checklist

Code to deploy: `pinpoint-launchpad` `main` at `528a428` or later.

## Before you upload
- [ ] `docs/testing-checklist.md` run end to end locally
- [ ] `npm run build` done locally (`public/build` is gitignored, it must be in the zip)
- [ ] Zip includes `vendor/` (needs `setasign/fpdi` and `dompdf`); build it from `composer install --no-dev`, not your dev vendor
- [ ] Zip excludes `.env`, `node_modules`, `storage/logs`, `storage/app/private`, `.git`
- [ ] Prod `.env` says `APP_ENV=production` and `APP_DEBUG=false` (the "Simulate signed" test button depends on this)
- [ ] Prod `QUEUE_CONNECTION=sync` unless a worker runs (stuck mail otherwise)
- [ ] Database backup taken (cPanel, phpMyAdmin export)
- [ ] Previous zip kept for rollback

## Upload
1. File Manager: upload and extract over the app folder.
2. Clear caches: `php artisan route:clear config:clear view:clear cache:clear` (or delete `bootstrap/cache/routes-*.php` and `config.php`).
3. Run `php artisan migrate --force`. All changes are additive (new Partner, Assessment, Report tables and two columns on `founders`).
4. No SSH? Run it from a temporary route or the cPanel terminal, and remove the route afterwards.

## One-time setup after the first deploy of this release
- [ ] cPanel cron, every minute: `php /home/USER/path/artisan schedule:run >> /dev/null 2>&1` (runs `partner:release-due-orders` and `reports:close-review-windows`)
- [ ] At least two superadmin accounts (red-flag holds and overrides need two different people)
- [ ] Real scoring weights saved at `/admin/scoring-weights` (no weights, no overall score)
- [ ] Do NOT run `DemoDataSeeder`

## Smoke test (use a throwaway account)
- [ ] `/admin` and `/founder/login` sign in
- [ ] `/partner/login` shows the new sign-in; a test firm logs in with the authenticator
- [ ] Founder Documents page: upload, Submit, locked state
- [ ] Assessment page: Confirm submission complete / Reopen
- [ ] No "Simulate signed" button on `/admin/founder/pia-requests`
- [ ] Check `storage/logs/laravel.log` for errors

## Rollback
Restore the previous zip and the database backup. The migrations only add things, so the old code still runs against the new tables.

## Still placeholders (client to confirm)
Scoring weights, report wording in `config/report.php`, verified-profile eligibility rule.
