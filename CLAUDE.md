# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

SISAM — a Laravel 12 + Alpine.js Student information and academic management/portal system for "My Messiah School of Cavite" (MMSC).

Two halves:

- **Public** — the marketing site (`school-landing`), the unified login page (`portal-login`), password reset, and the **Online Admission** application (`apply-now`, Google sign-in + real persistence). These are fully wired.
- **Role-gated portals** — Admin, Registrar, Student, Accounting, Parent, Class Adviser, Guidance, Library, Canteen, School Head, Super Admin. All built out behind the single login page. The **Admin Portal** is fully backed by real data; the **Registrar Portal** is real for the admission pipeline only (dashboard statistics + Admission Review); the **Accounting Portal** is real for the admission payment window only; both are mockups everywhere else, as are the remaining portals (see below).

## Commands

```bash
# Install + first-time setup (installs PHP & JS deps, creates .env, migrates)
composer run setup

# Dev servers (Laravel serve + queue listener + log tail + Vite, all at once)
composer run dev

# Just the pieces, if you need them separately
php artisan serve
npm run dev              # Vite dev server (HMR)
npm run build             # production asset bundle -> public/build

# Tests (PHPUnit via Artisan)
composer run test
php artisan test
php artisan test --filter=test_method_name
php artisan test tests/Feature/SomeTest.php

# Lint / format (Laravel Pint, PSR-12-based)
vendor/bin/pint
vendor/bin/pint --test    # check only, no write

# DB
php artisan migrate
php artisan db:seed       # runs DatabaseSeeder -> AdminPortalSeeder
php artisan migrate:fresh --seed
```

Seeded users (see `database/seeders/DatabaseSeeder.php`) all use password `password`: `student@mmsc.edu.ph`, `parent@gmail.com`, `registrar@mmsc.edu.ph`, `admin@mmsc.edu.ph`, `superadmin@mmsc.edu.ph`, `adviser@mmsc.edu.ph`, `accounting@mmsc.edu.ph`, `canteen@mmsc.edu.ph`, `guidance@mmsc.edu.ph`, `library@mmsc.edu.ph`, `principal@mmsc.edu.ph` (School Head). A few more `User` rows (`msy@mmsc.edu.ph` and others) have `role => null` — no login, but they still appear in the Admin Portal's account roster via `staff_title`.

**DB connectivity**: `DB_CONNECTION=pgsql` against Supabase. This machine cannot reach IPv6-only direct hosts (`db.<ref>.supabase.co`) — `.env` must point at the Supabase **session pooler** host instead, or `migrate`/`serve` will fail with an "Unknown host" error that looks like a config problem but is a network-layer one.

Supabase is remote, so every query is a network round-trip — a single request can take a second or more. Don't mistake that latency for a hang when testing.

**Row Level Security**: Supabase auto-exposes every `public` table through its Data API, so its linter flags any table without RLS. `2026_08_08_103649_enable_row_level_security_on_public_tables` turns RLS on for all existing tables, and each new migration should do the same for the tables it creates (see the admission migrations for the pattern). There are deliberately **no policies** — the app connects as `postgres`, which owns the tables and bypasses RLS entirely, so this only closes off the public Data API. If the project ever starts using Supabase's client SDK directly, real policies become necessary.

**Env that must be set for full functionality** (beyond the Laravel defaults): `MAIL_*` for password-reset email, and `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` for Online Admission. Both degrade gracefully — mail falls back to the `log` driver, and the admission page renders a "not configured" notice instead of the sign-in button.

## Architecture

### Roles and routing (`config/mmsc.php`)

Every `User.role` value (`student`, `parent`, `registrar`, `admin`, `super_admin`, `adviser`, `accounting`, `canteen`, `guidance`, `library`, `school_head`) maps to a `tab` (which login tab it belongs under: student/parent/staff), a display `label`, and a `route` name. All eleven roles currently have a `route` and a built portal; the `route => null` / "coming soon" fallback in `AuthController::login` only kicks in for a role with no portal, which doesn't happen today but is still the mechanism to know about before removing a portal or adding a new role.

`User.role` (auth/portal access) and `User.staff_title` (display label, e.g. "Teacher", "Principal") are independent — some staff (most Teachers, Property Custodian) have `role => null` and thus no login of their own, but still show up in the Admin Portal's account roster because they exist as `User` rows with a `staff_title`. The Principal is the one exception now wired to a login: her `staff_title` stays "Principal" but `role => 'school_head'` so she can sign in to the School Head Portal.

Route protection: `bootstrap/app.php` registers `role` as an alias for `EnsureUserHasRole` (`App\Http\Middleware`), used as `->middleware(['auth', 'role:admin'])` etc. in `routes/web.php`. Guests are redirected to `/portal-login`; authenticated users hitting `/` are redirected to their role's portal via `redirectUsersTo`.

`PreventBackForwardCache` middleware is applied globally to the `web` group — for any authenticated request it forces `Cache-Control: no-store`, so the browser's back/forward cache can't resurrect an authenticated page's DOM after logout (Laravel's default `no-cache, private` header is not sufficient to opt out of bfcache).

### Password reset

Real, working flow on Laravel's standard password broker (the `password_reset_tokens` table already existed in the base schema — no extra migration was needed).

`PasswordResetLinkController` (`GET/POST /forgot-password`) always reports success whether or not the address exists, so the form can't be used to enumerate accounts. `NewPasswordController` (`GET/POST /reset-password/{token}`) enforces min-8 + uppercase + digit, mirroring the live checklist in `reset-password.blade.php`. Both views share the login page's chrome, and `forgot-password.blade.php` doubles as the "Check Your Email" and "Password Updated" confirmation screens, switched on `session('status')`.

**Branded email.** `User::sendPasswordResetNotification()` is overridden to send `App\Notifications\ResetPasswordNotification` instead of Laravel's generic default, rendering `resources/views/emails/reset-password.blade.php` — table-based, inline-styled, MMSC blue. The logo is **inlined as a base64 data URI** (from `public/images/messiah-logo-email.png`, a downscaled copy) rather than linked: email clients fetch remote images from the recipient's side, so an `asset()` URL pointing at localhost renders broken for every real recipient.

### Mail

`MAIL_MAILER=smtp` through Gmail, authenticated with a Google **App Password** (not the account password; requires 2-Step Verification). Switch `MAIL_MAILER=log` to send mail to `storage/logs/laravel.log` instead — useful when you want the reset link without delivering anything. For production this should move to a transactional provider rather than a personal Gmail account.

### Portal pages: server-rendered Alpine "mega-components"

Each portal (`resources/views/portal/{admin,registrar,student,accounting,parent,adviser,guidance,library,canteen,school-head,superadmin}.blade.php`) is one large Blade view whose entire UI is a single Alpine component: a big `x-data` object holding all screen state, computed `get ...()` accessors, and action methods, driving `x-show`'d "screens" instead of separate routes/pages. These files are large (1000s of lines) by design — grep for the relevant `screen === '...'` block or Alpine method name rather than reading top-to-bottom.

**Admin Portal is wired to real data.** `AdminPortalController::index()` queries `User`/`Capability`/`RolePermission`/`AuditLog`/`AccessRequest` and passes them as PHP arrays (`$accountsRaw`, `$permsRaw`, etc. — see the comment at the top of `admin.blade.php` for the exact row-array shape of each) into the Alpine data via `@json(...)`. Mutations go through small JSON endpoints (`app/Http/Controllers/Admin/*Controller.php`, e.g. `UserAccountController`, `RolePermissionController`, `AccessRequestController`) hit with `fetch()` from Alpine methods, and every mutating action writes an `AuditLog::record(action, subject, kind, severity)` entry.

**Registrar Portal is wired for admission only.** `RegistrarPortalController::index()` feeds the dashboard's five statistic cards, "Oldest Items in Review Queue", "Needs Attention", "Student Status Overview", "Enrollment Status Breakdown" and the entire **Admission Review** tab from the real admission pipeline (see "Admission review workflow" below). Its other tabs — Sectioning, Student Records, Document Requests, Clearance Sign-Off, Year-End & Rollover, Enrollment Status, Announcements — are still the original static mockups, as is the "New Walk-In Applicant" modal. Note `registrar.blade.php` keeps the **inline `x-data` attribute** style and passes controller data through `Illuminate\Support\Js::from()` (which *is* attribute-safe, unlike `@json()`); see the gotcha below before editing that attribute.

**Every other portal (Student, Parent, Adviser, Guidance, Library, Canteen, School Head, Super Admin) is currently a static mockup** — their routes (`routes/web.php`) return the view directly with no controller/data, and all state (rosters, ledgers, clearance, loans, transactions, backups, logs, etc.) is hardcoded inside each Alpine `x-data` block (or a `function xPortalData() {...}` factory — see the gotcha below). Treat that data as fixtures, not a real data flow, until each is wired up like the Admin Portal. The Parent Portal additionally simulates multiple linked children via a `KIDS` array and an `activeChild` getter keyed by `childIdx` — most of its screens (profile, clearance, documents, re-enrollment) read from `activeChild` rather than a single fixed student.

**Department clearance portals (Accounting, Guidance, Library, Canteen) share one clearance/sign-off pattern.** Each has: an `isCleared(r)` check that falls back to a computed "no outstanding balance/item" rule unless manually overridden; a `toggleClearance(r)` that blocks with a `flash()` toast if the record isn't eligible and strict mode is on; and a shared confirm-dialog Alpine block (`confirm`, `overrideReason`, `confirmNeedsReason`, `confirmReasonOptions`, `commitClearance()`) for the revert/clear/bulk-clear flows, plus a parallel "Withdrawal Clearance Tasks" queue (`wdTasks`/`wdCleared`) gated the same way — each of these four is one of the seven department sign-offs (Accounting, Registrar, Canteen, Guidance, Librarian, School Head, Class Adviser) the Registrar needs before releasing report cards each quarter. When adding a fifth, copy the confirm-modal markup and `toggleClearance`/`commitClearance` methods from `canteen.blade.php` or `guidance.blade.php` rather than reinventing it. Note the override-reason UI in the confirm modal is currently unreachable through the normal per-row toggle (it always blocks first with a toast when the record isn't eligible) — that's intentional fidelity to the source design-handoff mockups, which gate it behind a `clearanceRequiresX` prop that defaults to strict and isn't exposed in these static Blade ports.

**`school-head.blade.php` is the seventh and final signatory, not a fifth peer of the clearance-pattern group above.** It reuses the same `toggleHead`/`commitClearance`/confirm-dialog shape, but `pendingDepts(sid)` is gated on the other **six** office keys (`accounting`, `registrar`, `canteen`, `guidance`, `library`, `adviser`) rather than a single department's own eligibility rule, and its "Withdrawal Clearance Tasks" queue is likewise gated on all four preceding withdrawal offices (`WD_OFFICES`) instead of one. It also carries two screens none of the department portals have: **Clearance Monitoring** (a read-only per-office breakdown across all six departments for every learner, so the School Head can see where someone is held up before it ever reaches their own queue) and **Approvals & Escalations** (`escalations` array, `decideEscalation()`/`approveEscalation()`/`declineEscalation()`/`reopenEscalation()`) for waiver/override requests departments raise directly to School Head authority — unrelated to the seven-office clearance chain. The Principal is the account behind this portal (`role => 'school_head'` on the `principal@mmsc.edu.ph` seed row), though the portal's own fixture data uses an invented display identity ("Dr. Ramon B. Aquino") like every other static-mockup portal's `profile` object.

**Super Admin Portal uses different chrome.** Its sidebar and header are permanently dark navy (`#0b1224` → `#111827` gradient, `#fde047` yellow accent) instead of the blue chrome every other portal uses — a deliberate visual signal that this is the IT-owner role sitting above Admin. The main content area (cards, tables) still uses the same light styling as other portals; only the sidebar/header shell differs. It also has no header search bar, no dark-mode toggle, and a simpler user menu (Sign out only) — don't copy those omissions into other portals, and don't add them to Super Admin without checking the design handoff first.

**Important gotcha — a bare `"` anywhere inside an inline `x-data` attribute silently kills the whole component.** `registrar.blade.php`'s `x-data` is a ~900-line JS object living in a double-quoted HTML attribute, so a double quote *even inside a `//` or `/* */` comment* (e.g. writing `typing "j" into the search box`) ends the attribute early: Alpine then sees a truncated expression, throws `Invalid or unexpected token`, and every binding on the page fails with `X is not defined` — the portal renders as an empty shell with no error pointing at the real cause. Use single quotes, or none, in that attribute. `Js::from()` is safe there because it emits `&quot;` entities.

**Important gotcha — never put `@json(...)` inside a double-quoted HTML attribute.** Blade's `@json()` escapes quote characters *inside* string content but not JSON's own structural `"` delimiters, so `x-data="{ foo: @json($x) }"` will always break the attribute early (everything after the first embedded `"` leaks out as literal page text, and Alpine's whole component silently fails to init). The fix/convention used everywhere except `registrar.blade.php` is to move the data into a `<script>function xPortalData() { return {...}; }</script>` block, referenced via `x-data="xPortalData()"` — follow that pattern for any new controller-fed Alpine component. `registrar.blade.php` still uses the old inline-attribute style, but has no `@json()` calls (yet) so it isn't currently exposed to this bug.

### Portal sidebar shell (shared pattern across all portals)

Every portal's `<aside>` uses the same two-layer structure (originally built for Admin, now copied identically into every other portal): an outer box that drives real flex-layout width — 80px collapsed / 256px expanded, so the header/content next to it never leaves a gap — and an inner panel (the actual visual content). Hovering a *collapsed* sidebar sets a separate `sidebarHover` flag (after a ~150ms delay via `sidebarMouseEnter()`/`sidebarMouseLeave()`) that makes the inner panel pop into a `position: absolute` overlay at full width on top of the content, without changing the outer box — so hover never shifts the layout, only click-toggling `collapsed` does. A `navExpanded` getter (`!collapsed || sidebarHover`) drives label/tooltip visibility; per-icon floating tooltips only show when `collapsed && !sidebarHover` (the true icon-only state, before hover-expansion kicks in). Nav groups with a badge count use a `navGroupsCounts` getter (object keyed by tab name) plus `<template x-if="navExpanded && navGroupsCounts['tab']">` in the loop, established in `accounting.blade.php`. When adding a new portal, copy this structure from an existing one (e.g. `guidance.blade.php` or `canteen.blade.php`) rather than reinventing it.

### Design handoff mockups (`design_handoff_mmsc_portal_system/`)

Each portal was built from a corresponding `*-Portal.dc.html` mockup in this directory — a proprietary template format (`{{ }}` placeholders, `<sc-for>`/`<sc-if>` pseudo-components, a `class Component extends DCLogic { state = {...}; renderVals() {...} }` script block) that maps closely onto the Alpine `x-data` shape used in the real Blade ports. Most are small enough to `Read` directly. **If a mockup file is instead a large single-line bundled export** (JSON-string-escaped template+script inside `<script type="__bundler/template">"...."</script>`, too big for `Read`), decode it first: use Node to read the file, isolate that line, and `JSON.parse()` it to get back plain readable HTML — don't try to `Read`/`Grep` the raw bundled file directly, both will fail or truncate on the single giant line.

### Blade components (`resources/views/components/`)

- `layout.blade.php` — root HTML shell; dark mode is `x-data="{ dark: $persist(false).as('mmsc-dark') }"` on `<html>`, toggled via a `dark` class, driven by Tailwind's `@custom-variant dark` in `app.css` (not `prefers-color-scheme`).
- `image-slot.blade.php` — reusable photo/background slot. Its default classes must **not** include a `position` utility (e.g. `relative`) — callers commonly override with `class="absolute inset-0 h-full w-full"` for full-bleed backgrounds, and since Tailwind's generated stylesheet order (not the HTML class-attribute order) decides which same-property utility wins, a default `relative` would silently beat a caller's `absolute`.
- `mmsc-logo.blade.php` — sized via a `class` prop merged onto the `<img>`.

### Frontend build

Tailwind v4, CSS-first config (no `tailwind.config.js` — theme tokens like `--color-mmsc-blue`, custom fonts, and the `dark` variant are all defined in `resources/css/app.css`'s `@theme` block). Alpine.js (+ `@alpinejs/persist`, `@alpinejs/collapse`) is the only JS framework; no Vue/React, no frontend test runner. `.nsb` is a project utility class for hiding scrollbars while staying scrollable.

**Production asset fallback**: if no Vite dev server is running, Laravel serves the last `npm run build` output from `public/build/`. That bundle is a snapshot — new Tailwind classes added to any Blade file won't render (they silently no-op, e.g. an oversized/unstyled element) until you rebuild. Run `npm run build` after Blade/CSS changes if you're testing against `php artisan serve` alone rather than the Vite dev server.

**Responsive conventions.** `school-landing` and `apply-now` are mobile-first down to 320px; the portals are not (they assume desktop). Two patterns to follow when touching them:

- The landing header collapses to a hamburger below `lg:` (`mobileNavOpen` in its Alpine data), and the blue secondary utility bar is hidden below `lg:` entirely.
- Multi-column form grids stack to one column and restore at `sm:` (e.g. `grid-cols-1 gap-4 sm:grid-cols-2`). Grid items carry `min-w-0` and their inputs/selects carry `w-full min-w-0` — grid items default to `min-width: auto` and refuse to shrink below their content, and a native `<select>` sizes to its widest option, so without this a tight column silently overflows its card (this is what broke the "Suffix / Ext." field).

### Online Admission (`/apply-now`) — the one fully wired public flow

Unlike the static portal mockups, the admission flow is backed by real persistence.

**Applicants are not `users` rows.** They sign in with Google (`laravel/socialite`) into their own session bag — `App\Support\AdmissionSession`, keyed `admission_applicant` — deliberately kept out of Laravel's `auth` guard so an applicant can never satisfy the role-gated portal middleware. A portal account is only issued once the Registrar approves and enrolls them. The `admission` middleware alias (`EnsureAdmissionApplicant`) guards the endpoints.

**Google Cloud setup** — `GOOGLE_REDIRECT_URI` derives from `APP_URL`, so `APP_URL` **must include the port** (`http://localhost:8000`); a bare `http://localhost` produces a URI Google will reject as a mismatch. Traps worth knowing, all of which surface as opaque Google errors:

- The callback URL goes in **Authorized redirect URIs**, not *Authorized JavaScript origins* — the origins box rejects any path (`Invalid Origin: URIs must not contain a path`). Socialite is a server-side flow and needs no JS origin at all.
- `Error 401: invalid_client` / "OAuth client was not found" usually means the **client ID and secret were swapped or duplicated**. Anything starting with `GOCSPX-` is the *secret*; the client ID ends in `.apps.googleusercontent.com`.
- Use `localhost`, not `127.0.0.1` — Google treats them as different origins.
- While the consent screen is in *Testing*, only Gmail accounts listed under **Test users** can sign in; others get "Access blocked".

Without credentials the page renders a "not configured" notice instead of the sign-in button, so the rest of the site still works.

**Data model.** `admission_applications` (one draft row per `google_id`, all form fields as real columns, `siblings` as JSON) + `admission_documents` (one row per checklist item, with `to_follow`, plus `status`/`remarks` reserved for the Registrar's review). Uploads go to the **private** `local` disk (`storage/app/private/admission-documents/{id}/`) — never public storage; they contain PSA birth certificates.

**Where the field logic lives.** `AdmissionApplication` holds the domain constants (`GRADE_LEVELS`, `SHS_STRANDS`, `VOUCHER_TYPES`, `DOCUMENT_DEFS`, `PROVISIONAL_DOCUMENTS`) and derives the per-applicant document checklist in `documentChecklist()`.

**Only three documents are asked of everyone**: `psa`, `photo`, `sf9`. Everything else is conditional and stays hidden unless it genuinely applies — the design rule is that no applicant should ever be prompted for paperwork DepEd doesn't ask them for.

- `sf9` is one checklist entry whose *name and note* vary by the grade being entered (`REPORT_CARD_LABELS` + `reportCardLabel()`): Kindergarten completion record for Grade 1, Grade 6 SF9 for Grade 7, Grade 10 SF9 for Grade 11, Grade 11 SF9 for Grade 12, and generic "latest report card, or a certification of the last grade completed" for transferees entering mid-band. It is always `required` — it's the academic record, not an optional extra.
- `moral` and `completion` are **school policy**, driven by `config/mmsc.php` → `mmsc.admission.documents.{good_moral_for,completion_for}`. Each is a list of context tokens matched against the applicant type (`new`/`transferee`), the grade level (`elem`/`jhs`/`shs`), or the pair (`shs:new`). Defaults: good moral for transferees only; completion **off entirely** (an ordinary Grade 7 / Grade 11 entrant must not be made to upload one — the SF9 already proves completion). When a policy does apply, the document is `required`, not optional. Change the config, not the model, to adjust these.
- `esc` and `voucher` key off what the applicant declared in the Step 1 subsidy section (`voucher_status` / `voucher_type`), never off grade level alone. `VOUCHER_TYPES` maps each route to the document it owes; match it **by exact key, never `str_contains`** — "Private JHS Non-ESC Graduate (QVA Applicant)" contains the substring "ESC" and a naive check misfiles it as an ESC grant. Both are `required => false`: the Registrar verifies them against PEAC/DepEd records. Don't write subsidy peso amounts into these notes — E-GASTPE figures follow DepEd's current guidelines and go stale.

Note `grade_level` is the *entry* grade a new student applies to (Grade 1/7/11); a transferee at the same level is entering somewhere inside that band (Grades 2–6, 8–10, 12). Also, the flow only ever serves learners new to MMSC, which is why PSA is unconditional here — a continuing student's copy is already on file, and DepEd treats it as a once-per-K-12 submission.

`allow_to_follow` marks the documents an applicant may defer past submission — only `sf9` and `moral`. The PSA birth certificate and the 2x2 photo are deliberately **not** deferrable: both are required from every applicant at online submission. Deferring anything in `PROVISIONAL_DOCUMENTS` (currently just `sf9`) makes `isProvisional()` true — surfaced to the front end as `provisional` in `present()` — meaning the applicant enrolls as *temporarily enrolled* until a Class Adviser sights the original on Orientation Day. Acting on that flag downstream (Accounting, sectioning, the adviser's flip to officially enrolled) is not built yet.

`AdmissionApplicationController` enforces the conditional rules: strands are cleared when the program isn't SHS or the strand doesn't belong to the chosen track, vouchers only exist for JHS/SHS, transfer fields are transferee-only, mobiles are normalised to 11 digits.

**Validation is tiered by what the applicant is trying to do**, and the distinction matters when adding a field:

- *Saving in place, or going back* — draft-tolerant. Enums and formats are enforced (`validateProgramStep`/`validatePersonalStep`), presence is not, so a half-finished form can always be saved and resumed.
- *Moving forward* — every step between where they are and where they're heading must be complete. `saveStep` reads a `target_step` from the request and runs `validateStepsForAdvance()`; a jump straight to Review from the progress bar therefore still validates the steps it skipped over. This is what stops an applicant reaching Review without uploading their required documents.
- *Submitting* — `validateForSubmission()` re-runs all three step rulesets together.

The per-step required-field rules live in one place each (`programStepErrors`, `personalStepErrors`, `documentStepErrors`), and both the forward gate and the submit check compose them — so a newly required field only needs adding to its step's method, never to two lists.

Ordering inside `saveStep` is deliberate: fill and save *first*, then gate, then bump `current_step`. A rejected step keeps whatever was typed, but must not advance the furthest-reached step, or a reload would resume the applicant onto a step they were never allowed to reach.

Reference codes (`MMSC-2026-00001`) are allocated at submit inside a locking transaction. Submitted applications are frozen — `guardEditable()` rejects further edits.

**Front-end contract.** `apply-now.blade.php` seeds Alpine from `window.__admission` (set in a `<script>` block, per the `@json()` gotcha above). All form state lives in a single `f` object whose keys are exactly the DB column names, so saving is `JSON.stringify(this.f)`. `present()` in the controller defines that shape — change both sides together. The view resumes the applicant to their saved step on load.

**Gotcha — the `gate === 'form'` progress header is a separate `x-show` block from its own step content, not one wrapper.** Every other gate (`login`/`intake`/`ba`) sits inside a shared centered wrapper (`class="flex justify-center px-6 py-14"`) that gutters and top-pads whatever it holds. The blue progress card is deliberately outside that wrapper — as its own full-width sibling (`w-full max-w-none mx-0 px-0 mt-0`) directly under `<header>` — so it spans edge-to-edge flush below the navbar instead of inheriting those gutters. The shared wrapper itself carries `x-show="gate !== 'form'"` so it contributes no space (not even its own padding) once the form gate is active. A step-content wrapper, `<div x-show="gate === 'form'" ...><div class="mx-auto max-w-[760px] ...">`, is a **separate, later** top-level block that holds the actual step fields, centered independently of the header. If you touch this region, keep those two `x-show="gate === 'form'"` blocks as siblings — merging them back into one wrapper reintroduces the white gutters around the header that this split exists to avoid. The 4-step stepper inside the header also hides itself once `submitted` is true (`x-show="!submitted"` on the stepper row), leaving just the title above the confirmation card.

**Gotcha — the document cards' `<label>` must wrap the file input and nothing else clickable.** A `<label>` forwards its clicks to the *first labelable element in tree order* inside it, and `<button>` is labelable. The upload cards on step 3 previously wrapped both a "Mark as To Follow" `<button>` and the hidden `<input type="file">` in one label, so every click anywhere on a card — including "Choose file" — was routed to the button instead, firing `toggleToFollow()` and failing with a 422 "This document cannot be deferred" for the documents that aren't deferrable. `@click.stop` on the button does not help: the label re-dispatches a *fresh* click, so there is nothing left to stop. Keep the to-follow and remove buttons as siblings **outside** the label.

### Admission review workflow (Registrar) — the second fully wired flow

Once an applicant submits, the application belongs to the Registrar. This is real end to end: `app/Http/Controllers/Registrar/{RegistrarPortalController,AdmissionReviewController,ApplicationFormController}.php`, presented by `App\Support\AdmissionReviewPresenter` and rendered in `portal/registrar.blade.php`.

**`status` and `review_status` are different columns on purpose.** `status` stays the applicant-facing fact (`draft` → `submitted`); `review_status` carries the Registrar pipeline. Keeping them apart means a review action never rewrites the applicant's contract with `apply-now`, and a resubmission can re-open review without pretending the form was un-submitted.

The pipeline (`AdmissionApplication::REVIEW_STATUSES`): `pending_review` → `approved_awaiting_onsite` → `awaiting_payment` → `payment_cleared` → `temporarily_enrolled` / `officially_enrolled`, with `for_resubmission`, `rejected` and `expired` off to the side. **"Pending Review — Resubmission" is not a state** — it is `pending_review` plus the `resubmission` boolean, so the queue can tell a fresh submission from one that has been round the loop without a parallel workflow branch.

**Per-document state lives in one column** (`AdmissionDocument::STATUS_LABELS`): `pending`, `verified_digital`, `verified_original`, `for_resubmission`, `to_follow_pending`, `to_follow_approved`, `to_follow_declined`, with the Affidavit of Undertaking tracked separately in `affidavit_status`. Verification is split by *what was actually sighted* — the uploaded scan or the hard copy at the counter — because only the second satisfies onsite verification. `isCleared()` is the gate: an approved deferral clears a document only once any demanded affidavit is verified.

**The UI rule that drives the whole screen: the primary button always names the current stage** — "Verify All Digital Documents" → "Approve & Schedule Onsite" → "Confirm Onsite Verification" → "Confirm Enrollment". `AdmissionReviewPresenter::primaryAction()` decides which one is offered; `AdmissionReviewController` re-checks the stage server-side on every transition, so replaying a request the UI would never have shown still fails. Never reintroduce a generic "Confirm Enrollment" button during screening — that is exactly how an applicant gets enrolled before being verified onsite.

**"To Follow" is a request, not a shortcut.** The applicant must give a reason and an expected date (modal on `apply-now`), which lands the document as `to_follow_pending`. The Registrar approves with an **official deadline** — deliberately distinct from the applicant's estimate — and optionally ticks "Requires Affidavit of Undertaking". That checkbox is pre-ticked only for documents in `mmsc.admission.affidavit_default_for` (currently `sf9`); it must never be forced on every deferral. `verifyAll` skips deferrals on purpose, so a bulk action can't approve a request nobody read.

**Enrollment outcome is derived, not chosen.** `confirmEnrollment()` lands on `temporarily_enrolled` whenever an approved deferral is still outstanding, and on `officially_enrolled` otherwise — whichever button was pressed.

**`guardResubmittable()` is what re-opens a frozen application.** Only documents in `for_resubmission`, `to_follow_approved` or `to_follow_declined` may be uploaded again, plus the affidavit endpoint. Replacing a flagged document flips the application back to `pending_review` with `resubmission = true`.

**"For Resubmission" is a hold, not a destination**, and every path out of it clears it. The applicant replacing the last flagged document does (`returnToReview()`), and so does the Registrar accepting the original after all (`clearResubmissionHold()`, called from both verify actions and from `approveOnsite`). Without that second path an application sits in `for_resubmission` with nothing flagged, telling the family to replace a document that no longer needs replacing.

**Only documents still on the applicant's checklist gate anything** — `AdmissionApplication::relevantDocuments()`. The checklist is derived from the applicant's own answers, so editing the form can strand a row for a requirement they no longer have. The Registrar's screen iterates the *checklist*, so an orphaned row renders nowhere; if it still counted, a stale `to_follow_pending` on one would block "Approve & Schedule Onsite" with no card anywhere able to release it. `hasPendingToFollow()`, `outstandingToFollow()` and `flaggedDocuments()` all filter through it.

### Admission payments (Accounting) — the Cashier's window

`Awaiting Payment` belongs to Accounting, not the Registrar. `Accounting\AdmissionPaymentController` is the only thing that can set `payment_cleared`, and `confirmEnrollment` accepts only that status — so a learner cannot be enrolled without the office that takes the money saying it arrived.

The flow is assess → receipt → clear, all in `portal/accounting.blade.php`'s **Admission Payments** screen (the rest of that portal is still mockup).

**`App\Support\AdmissionAssessor` knows the arithmetic, never the rates.** Every peso figure comes from `config('mmsc.fees')` — tuition per grade, other fees per band, ESC and SHS-voucher amounts, plans, and the down-payment share. Rates change every school year; the code shouldn't.

- **The entry grade is derived, not stored.** The application form only captures a band (`elem`/`jhs`/`shs`); a new applicant enters at the foot of their band, a transferee the year after `last_grade_completed`. The Cashier can correct it, limited to grades inside the applicant's own band.
- **Subsidies match by exact voucher key**, same trap as the document checklist: "Private JHS Non-ESC Graduate (QVA Applicant)" contains "ESC". The SHS voucher is capped at the tuition it discounts, so it can zero a bill but never produce change.
- **The down payment is 100% of other fees plus a share of net tuition**, except on the Annual plan (which settles the year) and for subsidies in `downpayment_waived_for` — which is why an ESC grantee pays only their ₱1,500 other fees and instals the whole net tuition.
- **`tuition_downpayment_percent` (20%) is a placeholder MMSC has not confirmed.** It is the one number in the fee config not taken from the spec.
- **Instalments sum back to the balance.** `installment_amount` is the standard term and `AdmissionAssessment::finalInstallment()` carries the remainder — ₱17,600 over three terms is ₱5,866 with ₱2 left over, and that ₱2 is billed on the last term rather than quietly lost.

**Assessments are snapshots.** The figures are copied onto `admission_assessments` when drawn up, never re-derived from config, or a signed fee agreement would restate itself the next time rates change. Re-assessing is allowed until payment is cleared (a parent may switch plans at the counter) and refused after.

**O.R. numbers are generated, not typed** — `AdmissionPayment::generateOrNumber()` allocates `OR-26-00001` inside a locking transaction, for the same reason reference codes are locked: a receipt book with a duplicate or a gap is an audit problem. Payments can be voided same-day only, and never after clearing.

**Clearing requires the enrollment payment actually satisfied** (`isSettledForEnrollment()`), not merely an assessment. A part payment is receipted and emailed but leaves the applicant in the queue.

### Admission Tracking Portal (`/apply-now/track`)

The applicant's own view of their application, built from `design_handoff_mmsc_portal_system/Admission Portal.html`. Reached from "Track My Application" on the submission confirmation, or by signing in again with the same Google account — there is no separate password, because an applicant holds no portal account until the Registrar enrolls them.

`TrackingController` sits **outside** the `admission` middleware on purpose: the page renders its own signed-out state, so a parent following a link from an email meets a Google button rather than a 401. It branches four ways — signed out, signed in with nothing on file, signed in with an unsubmitted draft (nothing to track; send them back to the form), and tracking.

`App\Support\AdmissionTracker` is deliberately a separate presenter from `AdmissionReviewPresenter`: the Registrar's screen answers "what do I do next?", this one answers "what is happening, and what do I have to do?" — the same status needs different words on each side. It collapses the eight `review_status` values into the four stages a family recognises (Submitted / Digital Review / Onsite Visit / Payment & Enrollment).

**The action panel lives here, not on the confirmation screen.** Flagged documents, deferred documents now in hand, and Affidavits of Undertaking are all uploaded from this page; the confirmation screen keeps only a status chip and a link across. One upload surface, so the two can't drift. Uploads post to the same `admission.documents.*` endpoints the form uses and then reload — a replacement can change status, action list, and progress bar at once, and re-rendering from the server is the only way all three stay honest.

Two things in the mockup that were deliberately **not** built: its self-service "Reactivate / Re-apply" button (reactivation is the Registrar's call — a released slot may already be taken, so the archived card points the family at the Admissions Office instead), and its `waitlisted` state (MMSC has no waitlist model, and the workflow's eight statuses don't include one).

**Portal accounts are issued at Officially Enrolled**, by `App\Support\AdmissionEnroller`, per `mmsc.admission.portal_accounts`. The parent account is on every grade band — the guardian is the billing and clearance contact and the application was filed under their address; only the learner's own login varies, standard from JHS up and declinable by the family from the tracking portal (`student_portal_opt_in`, nullable so "not asked yet" stays distinct from "declined"). The learner gets a generated `@student.mmsc.edu.ph` address because the Google account usually belongs to the parent; a guardian who already has a login keeps it.

**`mmsc.admission.portal_access_enabled` is off, and should stay off until the Student and Parent portals read real data.** Accounts are still created and linked at enrollment, but as `Pending Activation` — `AuthController` rejects that status — and no credentials are emailed. Issuing a working login into a portal showing another child's fixture data is worse than issuing none. The enrollment email says the account is reserved; the Registrar's Portal Access panel says `RESERVED` rather than `ISSUED`. Flip the flag once those portals are wired.

**All applicant email goes through one mailable.** `App\Mail\AdmissionNotice` + `emails/admission-notice.blade.php`, composed by `App\Support\AdmissionNotifier` — one method per workflow event. Delivery is **best-effort by design**: the decision is already in the database and the audit log by then, so a dead SMTP host is logged, not thrown. Every mutating action also writes an `AuditLog::record(..., 'admission', severity)` entry.

**Expiry is an MMSC house rule, not DepEd's.** `mmsc.admission.validity_days` (60) and `reminder_days` (`[3, 7, 14, 30, 60]`) drive `admission:lifecycle`, scheduled daily in `routes/console.php`. It sends the *furthest-along* due reminder rather than all of them, so a scheduler outage doesn't fire four emails at once. Set `validity_days` to `null` to switch expiration off entirely.

**The registrar sees the applicant's own E-Application sheet, not a paraphrase.** The field mapping lives in `App\Support\EApplicationSheet`, shared by `Admission\EApplicationController` (applicant) and `Registrar\ApplicationFormController`. The review modal loads it in an `<iframe>` with `?embedded=1`, which suppresses the sheet's own toolbar — the modal supplies Print (through the frame, so A4 landscape survives) and Download PDF.

**E-Application form.** `EApplicationController` renders the applicant's answers into MMSC's official paper Application Form — the landscape layout in `design_handoff_mmsc_portal_system/`, reproduced in `resources/views/admission/e-application.blade.php`. Two routes share that one template:

- `GET /apply-now/e-application/download` — the confirmation screen's button. Prints the sheet to a real PDF named after the reference code (`MMSC-2026-00042.pdf`) via `App\Support\PdfRenderer` → `scripts/render-pdf.cjs` → **headless Chromium** (Playwright).
- `GET /apply-now/e-application` — the same sheet as a printable web page, with its own on-page "Print / Save as PDF" button. This is also where the download route redirects when Chromium isn't available. It does **not** auto-open the print dialog: a native print dialog already renders its own preview of the page, so firing `window.print()` on load produced two stacked previews (the page, then the dialog's own) — confusing rather than convenient. The applicant reviews the page first and prints on their own initiative.

**Why a browser and not a PHP PDF library**: the sheet is built on flexbox and CSS custom properties, and dompdf/mPDF support neither — a PHP renderer would mean maintaining a second, visually degraded copy of the template. The cost is a runtime dependency on Node + Chromium (`npm install` then `npx playwright install chromium`; set `NODE_BINARY` if `node` isn't on the web server's PATH). `PdfRenderer::render()` returns **null** whenever that stack is missing or errors, and the download route then redirects to the printable page — so the feature degrades instead of failing, and any new caller must handle the null.

Verify changes to this template by eye, not just by test: `MediaBox` should stay A4 landscape (841.9 × 595.0 pt) on a single page.

Three things to keep in mind when editing that view: it is deliberately standalone (no `<x-layout>`, no Vite/Tailwind — the site stylesheet's reset and dark mode fight a mm-sized print layout); its cell borders rely on **direct-child** selectors (`.stub > div + div`), since a descendant selector there also matches the nested label/value divs and rules a stray line through every box; and the logo is passed in as `$logo` — a base64 data URI for the PDF, because Chromium loads the sheet from a temp file where an `asset()` URL points outside its `file://` context.

Boxes MMSC fills in by hand — mode of payment, ESC ID no., the signature — are drawn empty on purpose, as is any field the applicant left blank. The transferee and new-student blocks are mutually exclusive, and Senior High additionally prints its track and strand under the grade level (short code only — the full strand title wraps the box).

Still front-end-only within this page: the Balik-Aral / returning-student lookup. The old "Track My Application" button (which pointed at `/portal-login`, useless to an applicant with no portal account) is gone — tracking now lives on the confirmation screen itself, driven by `review_status`.

### Testing

`tests/Feature/AdmissionApplicationTest.php` covers the applicant flow (36 tests: field logic, document checklist derivation, per-step forward-navigation gating, upload constraints, "To Follow" reason/date requirements, submission gating, reference-code allocation, the E-Application PDF/print fallback). `tests/Feature/AdmissionReviewTest.php` covers the Registrar side (17 tests: queue entry, role gating, document verification, flag → resubmit → re-queue, lifting a stale resubmission hold, orphaned checklist rows not gating approval, the affidavit gate, the full screening → onsite → payment → enrolled path, portal-account issuance per grade band, rejection logging, and the expiry/reactivation cycle). `tests/Feature/AdmissionPaymentTest.php` covers the Cashier (18 tests: the assessment arithmetic for every subsidy and plan, transferee grade derivation, instalments summing back to the balance, role gating, O.R. sequencing, overpayment and part-payment refusals, the clearance gate, same-day-only voids, and the figure reaching the applicant). `tests/Feature/AdmissionTrackingTest.php` covers the applicant's tracking portal (11 tests: the four gates, replacing a flagged document from the tracker, the student-portal opt-in and where it isn't offered, and the credential hold-back including the login rejection). Tests run against in-memory SQLite (see `phpunit.xml`) — isolated from the live Supabase database, so `RefreshDatabase` is safe. Migrations guard Postgres-only statements (e.g. `ENABLE ROW LEVEL SECURITY`) behind a `pgsql` driver check so they still run under SQLite.

Layout/visual changes to `apply-now.blade.php` or `e-application.blade.php` aren't caught by these tests — verify them by rendering the real page (production Vite build, not `file://`, since Alpine won't hydrate across origins) and screenshotting with Playwright, or by eye against `php artisan serve`.

The rest of `tests/Feature` and `tests/Unit` are still Laravel's default stubs — no coverage yet for the portal/auth/admin functionality.
