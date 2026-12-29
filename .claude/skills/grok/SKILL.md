---
name: grok
description: Get fully briefed on the codebase BEFORE planning a new feature. Run with no arguments to absorb the whole project (docs, routes, models, controllers, services, pages, layouts, tests, git history) and report the current state; the user then describes the feature and plans. Run with a feature name to also map what exists vs what is needed and produce a build brief. Use when the user says "grok", "understand", "get up to speed", or is about to start a new section/feature. Read-only: writes no code.
---

# grok — get fully briefed before building

You are about to take on a new section or feature in the Pinpoint Launchpad app. Your only job right now is to **understand**: what exists, what is being asked, what is the gap. You do not write or edit application code in this skill. The output is a build brief so precise that the next step (building) is straightforward and correct.

There are two modes, chosen by the argument:

- **Mode A: no feature named** (just `/grok`). This is the normal start of a session. Do Phases 1 and 2 across the **whole app** (not one feature), then give the **Project Briefing** described below and ask the user what they want to work on. The user will describe the feature next and plan with you, so the point is that you already understand the codebase when they do.
- **Mode B: feature named** (for example `/grok investor messaging`). Do Phases 1-2 (skip what you already read earlier in this conversation, re-check only what changed), then continue through Phases 3-6 for that feature.

If the argument is vague (for example "the new section") treat it as Mode A, never as a blocker.

## Phase 1: Absorb the project (always)

Read, don't skim. Run independent reads in parallel.

1. **Rules and intent**: `CLAUDE.md`, `PRODUCT.md`, `ui-registry.md`, `docs/*.md` (especially anything whose name matches the feature), any `*.plan.md` in the repo root, and the memory index.
2. **Current state of work**: `git status`, `git log --oneline -25`, and `git log --stat -8` to see what was built recently and in what style. Note any uncommitted changes.
3. **Shape of the app**: `routes/web.php`, `routes/auth.php`, `app/Http/Middleware`, `config/` files relevant to the feature (`legal.php`, `services.php`, auth guards).

## Phase 2: Trace the feature's neighbourhood

Find everything that already touches the feature's domain. Use Grep and Glob with several keyword variants (singular, plural, synonyms, route names, model names). For each hit, **read the file**, not just the match line.

Cover every layer, in this order:

- **Routes**: named routes, middleware groups, which guard and desk (Platform, Founder, Investor, public).
- **Controllers** in `app/Http/Controllers/*`: what props they pass to Inertia, validation, authorization.
- **Models, migrations, factories, seeders**: columns, relations, casts, observers, and the **MySQL constraints** (cPanel, MyISAM, no cascades; see memory).
- **Services, Jobs, Mail, Notifications, Observers** in `app/`: existing workflows to reuse rather than duplicate.
- **Frontend pages** in `resources/js/pages/*`, **layouts** (`admin-layout`, `founder-layout`, `InvestorHeader`, `auth-layout`), shared **components** and `resources/js/types`.
- **Tests** in `tests/`: how similar features are tested, so new tests match.
- **Roles and access**: which of `superadmin | analyst | compliance | investor_relations`, founder, investor, or guest can see or do what.

Look for the **closest existing sibling feature** and study it end to end. New work should follow its conventions (naming, folder placement, prop shape, form handling, empty/error states, toasts, design tokens).

If the surface is large, delegate pure fan-out searching to an Explore subagent, but read the key files yourself. Never summarise a file you have not opened.

### Mode A output: Project Briefing

After the whole-app read, reply with a short briefing (under ~40 lines), then ask: "What do you want to work on?"

- **What this product is** and who the actors are (founder, investor, staff roles).
- **Main flows** that exist today (diagnostic, PIA request, agreement/BoldSign, founder setup, investor portal, blog, admin desks), each with the key files.
- **Map of the code**: where routes, controllers, models, services, pages, layouts and tests live, and the naming conventions.
- **Where we are**: recent commits, uncommitted changes, unfinished plans/specs in `docs/` and `*.plan.md`.
- **Conventions and constraints** you must respect (Artisan generators, MySQL/MyISAM on cPanel, guards and role middleware, design system, user's memory preferences).
- **Known gaps or loose ends** you noticed.

Stop there. Hold everything you learned so the next message (the feature description, then planning) is informed. Offer to save the briefing to `docs/briefs/project-state.md` only if useful.

---

The phases below apply to Mode B (and to Mode A once the user names a feature).

## Phase 3: Understand the ask

Restate the requested feature in your own words, then separate:

- **Goal**: the user/business outcome.
- **Actors**: who uses it, from which desk or portal.
- **Behaviour**: the flows, states and edge cases (empty, loading, error, permissions, double-submit, offline-confirm money paths).
- **Out of scope**: what it is not.

Do not invent requirements. Anything unclear and consequential goes to **Open questions**, with your recommended default beside it.

## Phase 4: Gap analysis

Produce a table mapping each requirement to reality:

| Requirement | Already exists (file) | Needs changing | Needs creating |
|---|---|---|---|

Also check:

- Config or env keys required (`.env.example`), queue or scheduler needs, third-party services (BoldSign, Chatling, mail).
- Whether Ziggy routes, Inertia shared props, or TypeScript types must change.
- Whether SEO, sitemap, or public-page performance work (recent commits) is affected.
- Deployment impact on cPanel (migration, cache clearing, build upload).

## Phase 5: The brief (your output)

Present this in chat, concise but complete. Use these headings:

1. **Where we are**: current state of the repo and recent work, 3-6 lines.
2. **What we're building**: goal, actors, behaviour.
3. **What already exists**: reusable pieces, each with `file:line` links.
4. **Conventions to follow**: the sibling feature and the patterns copied from it.
5. **Gaps / what must be built**: the gap table.
6. **Files to create or modify**: grouped by backend, frontend, database, tests, config. Artisan generator command beside every new Laravel class (`php artisan make:*`; never hand-write them).
7. **Ordered task list**: small steps, each independently verifiable (migration, model, controller, routes, page, tests, polish).
8. **Risks and gotchas**: auth/guard mix-ups, role middleware, MySQL/MyISAM limits, data migrations, money-path rules, SSR, existing tests likely to break.
9. **Open questions**: each with a recommended default.
10. **How we'll verify**: tests to add or run (`php artisan test --filter ...`, `npm run build`, `npm run lint`, `composer run pint`) and manual checks.

Be specific. "Update the controller" is useless; "add `store()` to `app/Http/Controllers/Founder/XController.php`, validate Y, redirect to `founder.x.index`" is the standard.

## Phase 6: Hand off

- Offer to save the brief to `docs/briefs/<feature-slug>.md` so any future session or agent can pick it up cold. Save only if the user says yes.
- Stop and wait for approval of the plan and answers to open questions. Do **not** start building in this skill. When the user approves, work through the task list in order, following CLAUDE.md and memory preferences (plan first, short summary after each feature, Artisan generators, natural human copy).

## Rules

- Read-only. No edits, no migrations run, no commits.
- Evidence over assumption: every claim about the code cites a file you opened.
- If docs and code disagree, say so and trust the code.
- Keep the final brief scannable; depth lives in the file links, not in prose.
