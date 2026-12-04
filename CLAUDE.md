# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

SISAM — a Laravel 12 + Alpine.js Student information and academic management/portal system for "My Messiah School of Cavite" (MMSC).

Two halves:

- **Public** — the marketing site (`school-landing`), the unified login page (`portal-login`), password reset, and the **Online Admission** application (`apply-now`, Google sign-in + real persistence). These are fully wired.
- **Role-gated portals** — Admin, Registrar, Student, Accounting, Parent, Class Adviser, Guidance, Library, Canteen, School Head, Super Admin. All built out behind the single login page. The **Admin**, **Class Adviser**, **Guidance**, **Library**, **Canteen**, **School Head**, **Student** and **Parent** portals are backed by real data; the **Registrar Portal** is real for the admission pipeline, sectioning, student records, document requests and report-card review; the **Accounting Portal** is real on every screen — the admission payment window, the non-tuition charge ledger, the canteen adjustment queue, and now the enrolled-learner ledger, record payment, daily collection and financial clearance. The **Super Admin Portal** is real too — infrastructure rather than a twelfth department (see "The Super Administrator" below). No portal is a mockup any more, though individual screens within Registrar, Student and Parent still are.

Operational procedures that depend on a person choosing a moment — turning two-factor
enforcement on, taking and restoring backups, what is human judgement in an incident —
live in **`docs/RUNBOOK.md`**. Anything the code can enforce is enforced in the code and
is deliberately not repeated there.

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

# The pre-deploy gate: composer audit + pint --test + php artisan test.
# Also runs in CI (.github/workflows/ci.yml) on every push and pull request,
# and weekly — an advisory can be published against a dependency that has
# not changed, which a push-triggered run alone would miss.
composer check

# Just the advisory check
composer audit

# DB
php artisan migrate
php artisan db:seed       # runs DatabaseSeeder -> AdminPortalSeeder
php artisan migrate:fresh --seed
```
# Supabase local CLI
  http://127.0.0.1:54323/project/default/editor/18855?schema=public

Seeded users (see `database/seeders/DatabaseSeeder.php`) all use password `password`: `student@mmsc.edu.ph`, `
`, `registrar@mmsc.edu.ph`, `admin@mmsc.edu.ph`, `superadmin@mmsc.edu.ph`, `adviser@mmsc.edu.ph`, `accounting@mmsc.edu.ph`, `canteen@mmsc.edu.ph`, `guidance@mmsc.edu.ph`, `library@mmsc.edu.ph`, `principal@mmsc.edu.ph` (School Head). A few more `User` rows (`msy@mmsc.edu.ph` and others) have `role => null` — no login, but they still appear in the Admin Portal's account roster via `staff_title`.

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

**Branded email.** `User::sendPasswordResetNotification()` is overridden to send `App\Notifications\ResetPasswordNotification` instead of Laravel's generic default, rendering `resources/views/emails/reset-password.blade.php` — table-based, inline-styled, MMSC blue. The logo is **embedded as a CID inline image** from `public/images/messiah-logo-email.png` (a downscaled copy), rather than linked or supplied as a data URI: email clients fetch remote images from the recipient's side, so an `asset()` URL pointing at localhost renders broken for every real recipient. Laravel's browser-oriented `Mailable::render()` may convert that CID to a data URI for previews; the sent MIME message carries it as an inline attachment.

### Mail

`MAIL_MAILER=smtp` through Gmail, authenticated with a Google **App Password** (not the account password; requires 2-Step Verification). Switch `MAIL_MAILER=log` to send mail to `storage/logs/laravel.log` instead — useful when you want the reset link without delivering anything. For production this should move to a transactional provider rather than a personal Gmail account.

### Portal pages: server-rendered Alpine "mega-components"

Each portal (`resources/views/portal/{admin,registrar,student,accounting,parent,adviser,guidance,library,canteen,school-head,superadmin}.blade.php`) is one large Blade view whose entire UI is a single Alpine component: a big `x-data` object holding all screen state, computed `get ...()` accessors, and action methods, driving `x-show`'d "screens" instead of separate routes/pages. These files are large (1000s of lines) by design — grep for the relevant `screen === '...'` block or Alpine method name rather than reading top-to-bottom.

**Admin Portal is wired to real data, and is deliberately narrow.** Accounts, roles, school configuration, security, the audit trail and system health — governance, not a second Registrar. See "The Administrator — governance, and deliberately not a second Registrar" below for the six things it used to do that now belong to the offices that own them, and for the tests that hold that boundary. Everything is built by `App\Support\AdminPortalPresenter`; only the Dashboard is seeded and every other screen is fetched on first open. Mutations go through small JSON endpoints (`app/Http/Controllers/Admin/*Controller.php`) hit with `fetch()`, and every mutating action writes an `AuditLog::record(action, subject, kind, severity)` entry.

**Registrar Portal is wired for admission, learner records, year-end and reports.** `RegistrarPortalController::index()` feeds the dashboard's five statistic cards, "Oldest Items in Review Queue", "Needs Attention", "Enrollment Status Breakdown", the entire **Admission Review** tab from the real admission pipeline (see "Admission review workflow" below), plus **Sectioning**, **Enrollment Status**, **Student Records** (master list, record drawer and class roster) and the whole **Document Requests** tab (Learner Requests, Outbound, Inbound — see "Document requests and records transfer" below), plus the **Promotion & SF9 Review** card on the dashboard (end-of-year results submitted by Class Advisers — see "The Class Adviser" below), the **Clearance Sign-Off** tab (see "The Registrar's clearance matrix" below), the **Import Batch** wizard (see "Learner Batch Import" below), **Year-End & Rollover** (see "The EOSY pipeline" below), **Settings** and the header **global search**. The **Reports** screen is real and lazy-loaded: it offers four shared enrollment reports plus Clearance Summary, Withdrawal / Transfer and Academic Completion (seven total), with live filters, preview, PDF/print fallback and generated Excel for Enrollment Summary and Outstanding Requirements. Exception / Approval remains School Head-only. See "Enrollment reports — one reporter, two entrances" below. Only the admission queue is directly seeded into the page; the Dashboard fetches its own second wave after paint and every other tab is fetched the first time it is opened, behind a loader; see "Page load — the remote database is the whole cost model" before adding anything to `index()`. Only **Announcements** is still a static mockup; it carries fixture learner names with no record behind them, which is why its name links call `openProfile()` (a toast pointing at Student Records) rather than opening the real drawer. Note `registrar.blade.php` keeps the **inline `x-data` attribute** style and passes controller data through `Illuminate\Support\Js::from()` (which *is* attribute-safe, unlike `@json()`); see the gotcha below before editing that attribute.

**"New Walk-In Applicant" is real, and shares the online form's fields rather than duplicating them.** `Registrar\WalkInApplicationController` covers a family with no Google account — the Registrar fills in the application at the counter. Its `store()`/`saveStep()`/`submit()` call `Admission\AdmissionApplicationController`'s validation and presentation methods **statically** (`validateProgramStep()`, `validatePersonalStep()`, `programStepErrors()`, `personalStepErrors()`, `documentStepErrors()`, `validateForSubmission()`, `validateStepsForAdvance()`, `present()` are all `public static` for exactly this reason) — one set of rules and one data shape, called from two entry points, so the walk-in form can never drift from the online one. `AdmissionApplication::formOptions()` is the matching single source for the dropdown lists (`GRADE_LEVELS`/`SHS_TRACKS`/`SHS_STRANDS`/`APPLICANT_TYPES`/`VOUCHER_TYPES`/school years), consumed by both `AdmissionPageController` and the walk-in modal.

Deliberately its **own** controller rather than reusing `apply-now`'s session-based identity (`AdmissionSession`/`admission_applicant`): that session key is ambient, not scoped to a request, so a Registrar handling two walk-ins in two browser tabs would silently cross-write between applications the moment the second tab's session write landed. Every walk-in mutation is instead bound to `{application}` in the URL, and every method starts with `abort_unless($application->is_walk_in, 404)` so these endpoints can never be pointed at a real online application. `google_id`/`google_email` stay `NOT NULL` exactly as they are for the online flow — a walk-in row just gets a synthetic, unique value (`'walkin-'.Str::uuid()` / `'walkin+'.Str::uuid().'@mmsc.local'`) so nothing elsewhere that assumes they're set ever breaks.

A walk-in has no scanned documents — the family is at the counter with the originals, so each required document is a single "presented in person" checkbox (`WalkInApplicationController::toggleDocument()`), landing as `AdmissionDocument::VERIFIED_ORIGINAL` with no `path` — the same "hard copy sighted" meaning that status already carries everywhere else (`AdmissionReviewController::verifyDocument()`'s `kind=original` path has never required one either). `AdmissionApplication::missingRequiredDocuments()` was extended to treat that status as satisfied regardless of `path`, closing the one place that didn't already follow that rule. Because the Registrar is physically sighting every original during intake, **submission skips onsite verification entirely** — `review_status` goes straight to `awaiting_payment` with `onsite_verified_at` set, never passing through `pending_review` or `approved_awaiting_onsite`, and the confirmation email reuses `AdmissionNotifier::onsiteVerified()` (the "documents verified — proceed to the cashier" copy already fits). `is_walk_in` is a visible flag/badge in the queue and detail panel, purely for reporting — it changes no downstream behavior beyond that.

**Student and Parent Portals are real for the family's own record** — dashboard, My Information, clearance, the correction-request flow, Document Requests and (Parent) section transfers. Their other screens (re-enrollment, announcements, settings) are still the original mockups. See "The family portals" below.

**Class Adviser Portal is wired to real data** — roster/SF1, transferee sighting, clearance sign-off, term results and the promotion decision resting on them. See "The Class Adviser" and "Term results" below.

**Guidance Portal is wired to real data** — casework, the confidential counseling log, requirements/service hours, exit interviews, its clearance sign-off and Good Moral review. See "The Guidance Office" below.

**Library Portal is wired to real data** — circulation, accountabilities, its clearance sign-off, and the Accounting charge ledger it posts into. See "The Library" below.

**Canteen Portal is wired to real data** — its counter till, accounts, clearance sign-off, and the corrections and waivers only Accounting can decide. See "The Canteen" below.

**School Head Portal is wired to real data** — the seventh and final sign-off, clearance monitoring across all six preceding offices, the exception/approval queue, academic completion, and four real PDF reports. See "The School Head" below.

**Super Admin Portal is wired to real data** — the derived status banner, system information, the security policy, database backups, rollover recovery, security incidents and the filtered security log. See "The Super Administrator" below. Its old hardcoded `x-data` fixtures (backups, logs, integrations) are gone, along with the integrations screen they described: this system integrates with nothing, and a screen listing connections it does not have is the same lie as a green backup light on a school with no backup.

**Implemented strict global LRN enforcement**
LRNs are normalized to digits only before validation and persistence. Online applications, walk-in applications, Registrar edits, correction approvals, and batch imports now require a valid 12-digit LRN. Duplicate LRNs return:  LRN [LRN_NUMBER] is already registered in the system  Batch imports reject missing, malformed, existing, and same-file duplicate LRNs while continuing with valid rows. Duplicate reports include row number, LRN, learner name, reason, and correction guidance. students.lrn  now has a global  NOT NULL  constraint and unique index admission_applications.lrn  remains nullable and unconstrained as requested. Removed the obsolete  confirm_updates  requirement for the legacy duplicate-update option; duplicates remain rejected and cannot overwrite existing learners.  The complete  LearnerImportTest  suite now passes: 49 tests.

**The original shared clearance mockup pattern is now gone from the codebase entirely.** It survived longest on Accounting's own sign-off screen — an `isCleared(r)` check falling back to a computed "no outstanding balance" rule, a `toggleClearance(r)`, a shared confirm-dialog Alpine block (`confirm`/`overrideReason`/`commitClearance()`), and a parallel `wdTasks`/`wdCleared` queue — and was replaced when the enrolled-learner ledger was built. All six preceding offices now share one shape: a `{Office}Clearance` support class deriving four displayed states from the shared `student_clearances` tri-state read together with live obligations, a sign-off that is an explicit recorded act rather than a computed default, and no bulk clear. Copy `LibraryClearance`, `CanteenClearance` or `AccountingClearance` for an office that reads its own records; copy `SchoolHeadClearance` if you ever need one whose readiness is derived from other offices instead.

**Super Admin Portal uses different chrome.** Its sidebar and header are permanently dark navy (`#0b1224` → `#111827` gradient, `#fde047` yellow accent) instead of the blue chrome every other portal uses — a deliberate visual signal that this is the IT-owner role sitting above Admin. The main content area (cards, tables) still uses the same light styling as other portals; only the sidebar/header shell differs. It also has no header search bar, no dark-mode toggle, and a simpler user menu (Sign out only) — don't copy those omissions into other portals, and don't add them to Super Admin without checking the design handoff first.

**Important gotcha — a bare `"` anywhere inside an inline `x-data` attribute silently kills the whole component.** `registrar.blade.php`'s `x-data` is a ~900-line JS object living in a double-quoted HTML attribute, so a double quote *even inside a `//` or `/* */` comment* (e.g. writing `typing "j" into the search box`) ends the attribute early: Alpine then sees a truncated expression, throws `Invalid or unexpected token`, and every binding on the page fails with `X is not defined` — the portal renders as an empty shell with no error pointing at the real cause. Use single quotes, or none, in that attribute. `Js::from()` is safe there because it emits `&quot;` entities.

It is easy to reintroduce and the symptom never points at the cause, so **check for it after any edit to that attribute** — a one-liner that finds the first bare quote after `x-data="{` and reports its line:

```bash
php -r '$s=file_get_contents("resources/views/portal/registrar.blade.php"); $i=strpos($s,"x-data=\"{")+9; $e=strpos($s,chr(34),$i); echo "closes at line ", substr_count(substr($s,0,$e),chr(10))+1, ": ", trim(substr($s,$e-30,31)), PHP_EOL;'
```

It should report the line of the object's own closing `}"`. Anything earlier is the truncation point.

**Important gotcha — never put `@json(...)` inside a double-quoted HTML attribute.** Blade's `@json()` escapes quote characters *inside* string content but not JSON's own structural `"` delimiters, so `x-data="{ foo: @json($x) }"` will always break the attribute early (everything after the first embedded `"` leaks out as literal page text, and Alpine's whole component silently fails to init). The fix/convention used everywhere except `registrar.blade.php` is to move the data into a `<script>function xPortalData() { return {...}; }</script>` block, referenced via `x-data="xPortalData()"` — follow that pattern for any new controller-fed Alpine component. `registrar.blade.php` still uses the old inline-attribute style, but has no `@json()` calls (yet) so it isn't currently exposed to this bug.

### Portal sidebar shell (shared pattern across all portals)

Every portal's `<aside>` uses the same two-layer structure (originally built for Admin, now copied identically into every other portal): an outer box that drives real flex-layout width — 80px collapsed / 256px expanded, so the header/content next to it never leaves a gap — and an inner panel (the actual visual content). Hovering a *collapsed* sidebar sets a separate `sidebarHover` flag (after a ~150ms delay via `sidebarMouseEnter()`/`sidebarMouseLeave()`) that makes the inner panel pop into a `position: absolute` overlay at full width on top of the content, without changing the outer box — so hover never shifts the layout, only click-toggling `collapsed` does. A `navExpanded` getter (`!collapsed || sidebarHover`) drives label/tooltip visibility; per-icon floating tooltips only show when `collapsed && !sidebarHover` (the true icon-only state, before hover-expansion kicks in). Nav groups with a badge count use a `navGroupsCounts` getter (object keyed by tab name) plus `<template x-if="navExpanded && navGroupsCounts['tab']">` in the loop, established in `accounting.blade.php`. When adding a new portal, copy this structure from an existing one (e.g. `guidance.blade.php` or `canteen.blade.php`) rather than reinventing it.


### Blade components (`resources/views/components/`)

- `layout.blade.php` — root HTML shell; dark mode is `x-data="{ dark: $persist(false).as('mmsc-dark') }"` on `<html>`, toggled via a `dark` class, driven by Tailwind's `@custom-variant dark` in `app.css` (not `prefers-color-scheme`).
- `image-slot.blade.php` — reusable photo/background slot. Its default classes must **not** include a `position` utility (e.g. `relative`) — callers commonly override with `class="absolute inset-0 h-full w-full"` for full-bleed backgrounds, and since Tailwind's generated stylesheet order (not the HTML class-attribute order) decides which same-property utility wins, a default `relative` would silently beat a caller's `absolute`.
- `mmsc-logo.blade.php` — sized via a `class` prop merged onto the `<img>`.
- `correction-modal.blade.php` — the "Request a correction" dialog, shared by the Student and Parent portals so the two can't drift on which fields are locked. Expects the `corr*` Alpine state (`corrOpen`, `corrFields`, `corrCanSubmit`, `submitCorrection()`, …) to already exist on the host component.
- `panel-loader.blade.php` — `<x-panel-loader when="loadingTab('sectioning')" label="..." failed="..." retry="..." />`, the loader a lazily-fetched portal tab shows on first open. Skeleton rows rather than a spinner, so the panel holds its height and the page does not jump; `when`/`failed`/`retry` are Alpine expressions evaluated against the host component. See "Page load — the remote database is the whole cost model" for why tabs are fetched rather than seeded, and why the failed state offers **Try again** instead of retrying itself.
- `coming-soon.blade.php` — `<x-coming-soon icon="..." title="..." note="..." />`, an honest placeholder for a screen that isn't wired to real data yet. Now used only by the Student and Parent portals' Re-enrollment screen (Document Requests was swapped back to real markup once it was built) — do the same for the caller once Re-enrollment is actually wired.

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
- `esc` and `voucher` key off what the applicant declared in the Step 1 subsidy section (`voucher_status` / `voucher_type`), never off grade level alone. `VOUCHER_TYPES` maps each route to the document it owes; match it **by exact key, never `str_contains`** — "Private JHS Non-ESC Graduate (QVA Applicant)" contains the substring "ESC" and a naive check misfiles it as an ESC grant. Both are `required` once declared — a declared subsidy is a real claim the Registrar must verify before it can carry the applicant to enrollment, not an optional extra the pipeline lets slide unverified. Don't write subsidy peso amounts into these notes — E-GASTPE figures follow DepEd's current guidelines and go stale.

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

**Gotcha — a purely reactive Alpine getter must not drive a validation banner with no "the applicant actually tried" gate.** `missingDocs` (the "Still required: ..." banner on step 3) used to be `x-show="missingDocs.length"` alone, which is true the instant the applicant *arrives* at Document Upload — before touching anything, since nothing is uploaded yet on a fresh application. The fix is `docsAttempted`, a flag set only when `saveAndGo()` is asked to leave step 2 *forward* (and cleared when it leaves step 2 *backward*, so returning to the step later doesn't show stale state) — mirroring how `errorBanner` is only ever populated by an actual failed request, never shown on first render. Any new step-level validation banner should follow the same "attempted, not just true" gate rather than showing a computed getter unconditionally.

### Admission review workflow (Registrar) — the second fully wired flow

Once an applicant submits, the application belongs to the Registrar. This is real end to end: `app/Http/Controllers/Registrar/{RegistrarPortalController,AdmissionReviewController,ApplicationFormController}.php`, presented by `App\Support\AdmissionReviewPresenter` and rendered in `portal/registrar.blade.php`.

**`status` and `review_status` are different columns on purpose.** `status` stays the applicant-facing fact (`draft` → `submitted`); `review_status` carries the Registrar pipeline. Keeping them apart means a review action never rewrites the applicant's contract with `apply-now`, and a resubmission can re-open review without pretending the form was un-submitted.

The pipeline (`AdmissionApplication::REVIEW_STATUSES`): `pending_review` → `approved_awaiting_onsite` → `awaiting_payment` → `payment_cleared` → `temporarily_enrolled` / `officially_enrolled`, with `for_resubmission`, `rejected` and `expired` off to the side. **"Pending Review — Resubmission" is not a state** — it is `pending_review` plus the `resubmission` boolean, so the queue can tell a fresh submission from one that has been round the loop without a parallel workflow branch.

**Per-document state lives in one column** (`AdmissionDocument::STATUS_LABELS`): `pending`, `verified_digital`, `verified_original`, `for_resubmission`, `to_follow_pending`, `to_follow_approved`, `to_follow_declined`, with the Affidavit of Undertaking tracked separately in `affidavit_status`. Verification is split by *what was actually sighted* — the uploaded scan or the hard copy at the counter — because only the second satisfies onsite verification. `isCleared()` is the gate: an approved deferral clears a document only once any demanded affidavit is verified.

**The UI rule that drives the whole screen: the primary button always names the current stage** — "Verify All Digital Documents" → "Approve & Schedule Onsite" → "Confirm Onsite Verification" → "Confirm Enrollment". `AdmissionReviewPresenter::primaryAction()` decides which one is offered; `AdmissionReviewController` re-checks the stage server-side on every transition, so replaying a request the UI would never have shown still fails. Never reintroduce a generic "Confirm Enrollment" button during screening — that is exactly how an applicant gets enrolled before being verified onsite.

**Onsite verification scheduling is a real capacity-and-calendar system, not a free datetime field.** `App\Support\OnsiteScheduler` knows the rules and never the numbers — everything policy-shaped comes from `config('mmsc.admission.onsite_scheduling')` (`operating_days` Mon–Fri, `operating_hours`, `max_per_day` default 50, `buffer_days` default 7), following the same "arithmetic in Support, rates in config" split as `AdmissionAssessor`/`WithdrawalCharge`. Three rules compose:

- **A `buffer_days`-day preparation floor the Registrar cannot override manually** — `validateSelection()` checks the *fixed* `now() + buffer_days` cutoff, not `earliestAvailableDate()`'s walked result, because the Registrar is free to pick a *later* open day than the very first one, just never an earlier one than the buffer allows.
- **Blackout dates live in `school_calendar_dates`** (`App\Models\SchoolCalendarDate`, type `holiday`/`registrar_closure`), a real Registrar-maintained table (`Registrar\SchoolCalendarController`, a "Manage school calendar" panel inside the onsite modal) — not the decorative, non-persisted `$calEvents` array the Announcements tab's calendar widget uses, which is a different, unrelated fixture.
- **Daily capacity is counted live, never cached** — same "counted, never stored" rule as the Enrollment Status screen — by counting `admission_applications` with `onsite_scheduled_at` on that date, excluding only `rejected`/`expired` ones (an application at any other stage, even past onsite, still occupied that day historically). `approveOnsite()` re-validates the whole thing — buffer, operating day, calendar, capacity — a second time **inside a `DB::transaction()` with `lockForUpdate()`** on the day's occupancy count, the same locking pattern as reference-code and O.R.-number allocation, so two Registrars racing the last slot on a day can never both push it over `max_per_day`.

The modal (`registrar.blade.php`) is seeded with a precomputed recommendation (`onsite_recommendation` on the application payload — `RegistrarPortalController` computes `OnsiteScheduler::earliestAvailableDate()` **once per page load**, not per queue row, to avoid an N+1 across the whole review queue) and a live capacity check on date-change via `GET .../onsite-capacity`. `onsite_scheduled_at` is still stored as a full timestamp (date + the configured operating-hours start), but the modal no longer books a specific time slot — every applicant on a day is told the same operating-hours window, not a personal appointment time. The "Instructions to the applicant" field reuses the existing `registrar_remarks` column (it already carried this meaning via `AdmissionNotifier::onsiteScheduled()`'s callout) rather than adding a parallel one; it defaults to `onsite_scheduling.default_instructions` with a "Reset to Default" button.

**"To Follow" is a request, not a shortcut.** The applicant must give a reason (modal on `apply-now`), which lands the document as `to_follow_pending`. The Registrar approves it, and optionally ticks "Requires Affidavit of Undertaking". That checkbox is pre-ticked only for documents in `mmsc.admission.affidavit_default_for` (currently `sf9`); it must never be forced on every deferral. `verifyAll` skips deferrals on purpose, so a bulk action can't approve a request nobody read.

**The submission deadline is one fixed date for the whole school year, not a per-applicant choice.** `mmsc.admission.to_follow_deadline` (`MMSC_TO_FOLLOW_DEADLINE`, default the school's August 31 cutoff) is what `approveToFollow()` always writes to `to_follow_deadline` — the Registrar's former free date-picker is gone, along with the applicant's own "expected submission date" estimate on `apply-now` (it never influenced anything once the deadline stopped being per-document, so both were removed together rather than leaving a dead input). Roll the config value forward each year, same as `withdrawal.classes_open_at`. When the affidavit is required, `AdmissionNotifier::toFollowApproved()` attaches the blank `resources/deped/Affidavit of Undertaking.docx` template to the email (via `AdmissionNotice::$attachmentPaths` → `attachments()`) and links a backstop download (`GET /apply-now/affidavit-template`, outside the `admission` middleware since it's a blank form) in case the attachment gets stripped in transit — and instructs the family to date their signature **on or before** the day they come in for onsite submission, never after.

**A declared subsidy can be revoked, and the Registrar can see what was declared.** `AdmissionReviewController::revokeVoucher()` clears `voucher_status`/`voucher_type` (with a required, audited reason) when the applicant can't substantiate an ESC/voucher claim — `esc`/`voucher` then disappear from `documentChecklist()` the same live way any other no-longer-relevant requirement does, no `admission_documents` row cleanup needed. It's blocked once `review_status` reaches Accounting (`awaiting_payment` or later) — a fee assessment may already be drawn against the declaration, and re-assessing it is the Cashier's workflow, not this one. The registrar.blade.php document card exposes this via an "ESC/Voucher Details" button (only on `esc`/`voucher` cards) opening a small modal that shows the declared route (`AdmissionReviewPresenter::voucherLabel()` — one of the three `VOUCHER_TYPES` labels, since that's all MMSC's data model actually captures; there is no separate PEAC income-tier field) and steps into the revoke-reason form.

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

### The enrolled-learner ledger — the other half of Accounting

`Accounting\{StudentAssessmentController,StudentPaymentController,AccountingClearanceController,CashierDrawerController,AccountingSyncController}`, with `App\Support\{StudentAssessor,StudentLedger,AccountingClearance,CashierDrawer,AccountingPortalPresenter}` and five tables.

Until this existed, the only real money in the system hung off an *application* (`admission_assessments`) or off a charge another office raised (`accounting_charges`). Neither can answer *"what does this enrolled learner owe the school this year?"* — so Student Ledgers, Record Payment, Daily Collection and Financial Clearance were the last static mockups, and `Student::financialClearanceStatus()` read a `student_clearances` row that **no code anywhere wrote**. Accounting is the sixth and final clearance office to become real.

**BATCH IMPORT IS CONNECTED TO ACCOUNTING AND WRITES NOTHING TO IT.** This is the rule the whole module turns on. An SF1 register carries no financial assessment, so a system that generated a ₱50,000 statement of account because a learner's name appeared on a class list would be quoting a family a figure nobody at the school agreed — and they would receive it. What import does instead is make the learner *visible*: they appear in the Cashier's queue as **Not Yet Assessed**, which is true and actionable. Nothing but a Cashier pressing a button in `StudentAssessmentController::store()` creates an assessment, and a test asserts the absence of any assessment, payment or balance after an import.

**THERE IS NO `student_financial_profiles` TABLE, DELIBERATELY.** A learner enrolled in a school year *is* their own financial profile; a row asserting "this learner exists for this year" would be a second copy of `students` kept in step by hand. "Assessment Pending" is therefore the **absence** of a `student_assessments` row — exactly as a missing `student_clearances` row already reads as Pending for all seven offices, and for the same reason. Note the presenter keeps `not_assessed` apart from a ₱0 balance: one is the school not having billed anybody yet, the other is a settled account, and rendering them alike is how a learner slips through unbilled.

**A DRAFT IS NOT A BILL.** `draft` → `finalized` → `voided`. Only `finalized` moves a balance, blocks a clearance or reaches the Registrar's matrix; a draft is the Cashier's working copy, saveable and resumable, visible to nobody outside the office. It is the same discipline a draft section follows before finalizing. Voiding is not editing: once issued, the way to change an assessment is to void it — with a reason, audited — and draw a replacement, and voiding is refused outright once anything has been receipted against it (the instrument for money already taken is a void on the *receipt*).

**THE LEDGER IS LINE-ITEM BASED AND A PAYMENT IS ALWAYS ALLOCATED.** `student_assessment_items` carries tuition, miscellaneous, other fees and discounts as separate rows — DepEd's private-school reporting distinguishes tuition from miscellaneous fees anyway — and the **line item, not the category, is the unit of liability**: two "Other School Fee" lines are two things a family owes. `student_payment_allocations` records how much of each receipt went against which line, which is what makes assessment → payment → receipt → remaining balance a chain somebody can follow backwards. Over-allocating against a line is **refused rather than absorbed**, and the balance is re-derived *inside the transaction* rather than trusted from what the screen showed, so a receipt taken by another cashier while the form sat open is caught.

**A LEARNER'S BALANCE HAS TWO SOURCES, UNIONED FOR DISPLAY AND NEVER MERGED IN STORAGE.** `StudentLedger` reads the assessment lines *and* the `accounting_charges` another office raised, and writes neither. Each liability keeps exactly one settlement path — assessment lines through `student_payments`, charges through the existing `accounting_charge_payments` on the `MR-` series that the Library and Canteen already read back live. Letting one payments table pay down both would be precisely the duplicate ledger that whole arrangement exists to prevent. The Record Payment screen offers both kinds and routes each to the endpoint that owns it; a test asserts no `accounting.ledger.*` route mentions charges, and that settling a whole assessment leaves a library charge standing.

**THE `OR-` SERIES IS SHARED WITH ADMISSION, AND THE ALLOCATOR READS BOTH TABLES.** A school issues one book of official receipts. Letting `admission_payments` and `student_payments` each allocate from `OR-` independently would hand out the same number twice the first day both windows took money. `AccountingChargePayment` sidesteps the problem differently, with a series of its own (`MR-`), because a non-tuition charge receipt is genuinely a different document.

**NOTHING ABOUT A BALANCE IS STORED ANYWHERE** — totals derive from line items, paid amounts from live (non-voided) allocations, the balance from the difference. Same rule `AccountingCharge` and the canteen tape follow, and the same reason: void one receipt and a stored running total disagrees with the paper, with nothing to say which is right. Amounts are always stored **positive** and the category's configured `sign` decides direction, so a minus that slipped into an amount cannot silently invert a line.

**Four displayed clearance states, no extra column** — same shape as Guidance, Library and Canteen, and `BALANCE DUE` likewise stores `uncleared` rather than `pending` so `DocumentClearance` reads "something is owed" instead of "nobody has answered":

| Displayed | Resolves from |
|---|---|
| `CLEARED` | the row says cleared |
| `BALANCE DUE` | money outstanding on a *finalized* assessment or an unsettled charge |
| `ACCOUNTING HOLD` | row is `uncleared` with nothing outstanding — a deliberate hold |
| `PENDING REVIEW` | no row at all |

**"FINANCIALLY CLEARED" IS NOT "HAS PAID EVERYTHING", and the dashboard tile counts sign-offs rather than learners without a balance.** The mockup's version implied everybody without a debt had been cleared by somebody — the same silence-is-consent mistake `student_clearances` exists to avoid. A learner on an approved arrangement is financially compliant while still carrying a balance, so **signing over a balance is allowed and recorded**: a reason from the school's own list, the amount snapshotted as it stood (a balance read back months later has moved), and a warning-level audit entry. Such a sign-off is **not** silently reversed by the balance it covered — that was an authorised decision — though a *new* charge afterwards does move the learner back.

**Accounting publishes only its own status.** Nothing here writes a department other than `accounting`; there is no bulk clear and the route does not exist (a test walks the route list). Consolidating the six is the Registrar's screen and the seventh signature is the School Head's. This is also the office that finally makes the *other* half of `mmsc.sf10.release_hold_departments` fire — an unpaid balance now genuinely puts SF10 release on hold under Art. XIII.

**The drawer never refuses a payment.** `student_payments.cashier_drawer_session_id` is nullable precisely so a receipt is never blocked for want of an opened drawer — reconciliation is a control over the day's cash, not over whether a parent may pay. **Expected cash counts cash receipts only**: a GCash or bank transfer is money the school received and no money in the till, and folding it in would report a shortage every day the school took a transfer, teaching cashiers to ignore the one number the exercise exists to surface. Closing over a variance beyond `mmsc.accounting.drawer.variance_tolerance` (default zero) demands an explanation. The day's collection report reads **all three receipt books**, because three tables legitimately own them and a report showing one would tell the school it collected less than it did.

**Rates stay in `mmsc.fees`; `mmsc.accounting.ledger` governs only behaviour** — the same split `AdmissionAssessor`, `WithdrawalCharge` and `LibraryCirculation` follow. `common_items` ships **empty**: MMSC has approved no list of other school fees, and one named here would appear on every learner's bill because a config file mentioned it. A grade with no configured tuition proposes nothing rather than a ₱0 line that looks deliberate — `StudentAssessor::isConfigured()` exists so the screen can say so, because "the school has not set a rate" and "the rate is zero" are different facts.

**Gotcha found building this — two methods of the same name on one Alpine object, and the later one wins silently.** `accounting.blade.php` now hosts both the admission window and the enrolled-learner ledger in a single `x-data`, and both wanted `recordPayment()`. The ledger's was declared first, so the admission window's overwrote it: the button fired, no error appeared in the console, and nothing happened. The ledger's is now `recordLedgerPayment()`. Worth scanning for duplicate keys (`awk` over the object range, `sort | uniq -d`) whenever two real modules are merged into one portal component.

**Real-time**: `accounting:ledger`, `accounting:clearance` and `accounting:drawer` join the existing `accounting:charges` / `accounting:adjustments` on the shared `accounting.workspace` channel. Separate topics on purpose — a library assessment landing in the charge queue should not refetch every learner's tuition ledger. `ChargeController::fresh()` now also re-syncs `AccountingClearance`, so a library or canteen charge settled at the window lifts a BALANCE DUE hold with nobody ticking anything.

### Student registry and sectioning — where enrollment lands

`students` is the master learner record, and the row every future academic module hangs off. `AdmissionEnroller::enroll()` creates or updates it the moment an application reaches Temporarily or Officially Enrolled, alongside the portal accounts — that is what "enrolled" actually means, rather than a status flip with no artifact.

- **Both enrollment outcomes create the record.** A temporarily enrolled learner is on the class roster and attending; the outstanding document changes their `enrollment_status`, not whether they exist. Re-running the enroller when temporary becomes official updates the same row — `student_no` is stable and never reissued.
- **`admission_application_id` is nullable.** Today admission is the only way in, but nothing may assume a student has an application behind them — a manual-enrollment or data-migration path would not.
- **The grade comes from the assessment.** `AdmissionAssessor` derives an entry grade from the band, but the Cashier confirms or corrects it at the counter with the family present, so `assessment->grade_label` wins; deriving it again is only the fallback when no assessment exists.
- **Strand is null outside Senior High.** Only SHS streams by strand, and sections for the other bands match on a null strand rather than an invented "JHS Core" value.

**Sectioning** (`Registrar\SectioningController`, presented by `App\Support\SectioningPresenter`) has two rules running through it:

- **A learner may only join a section of their own grade *and* strand.** `Section::accepts()` is the check; the UI won't offer a mismatch and the server refuses one anyway. A wrong grade is an error rather than a silent skip, because skipping would leave the Registrar believing a learner moved when they hadn't. Over-capacity assignment is refused outright, never partially applied.
- **A published section is closed.** Publishing is what tells advisers and families which class a child is in, so further moves become a Section Transfer request. It is gated on nobody being left unassigned and no section being empty — a learner with no section would simply be missing from that announcement. `is_published` lives per section so a late addition can start unpublished; `secLocked` in the view mirrors the server flag and is not a client-side toggle.

**A refusal always says why.** `Section::rejectionReason($student)` returns one of four sentences — the section is finalized, the grades differ, the strands differ, or the room is full *with the numbers* — or null when the placement is legal, and `assign()` reports it per learner rather than answering "some students could not be assigned". A batch that would overfill says how many places are left. The unassigned pool carries the same courtesy from the other direction: `SectioningPresenter`'s `placement` key distinguishes *no section for this grade exists yet*, *every matching section is finalized*, and *every matching section is full* (naming them and their counts), because "cannot be placed" with no reason sends the Registrar hunting through the board.

**Strand is stored as its acronym everywhere except the DepEd register.** `App\Support\Strand` is the one place that knows the mapping: `normalise()` reduces a code, DepEd's longhand, a legacy lowercase slug or a combined `ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS` down to `STEM`; `fullName()` expands it again for the SF1 export; `matches()` compares two values normalised, which is what keeps rows written before codes existed placeable. `Section::accepts()` goes through `matches()` rather than comparing the columns, or a learner carrying `stem` would be refused from a `STEM` section.

`rebalance` evens learners across sections sharing a grade and strand — the remedy the finalize modal offers — and only ever shuffles within a matching group. Dissolving a section returns its learners to the unassigned pool rather than deleting them.

**Sectioning is a DRAFT until the Registrar finalizes it, and finalizing is what publishes.** `sections.is_finalized` (renamed from `is_published` — publishing is what finalizing *causes*). While a section is a draft it belongs to the Registrar alone: a placement that may still change must not reach a teacher's class list or a family's portal, because they will act on it. Two enforcement points, and downstream code must use one of them — `Section::scopeFinalized()` for queries and `Student::officialSection()` per learner (null while draft). The Registrar's own screens deliberately *do* show draft placements, labelled `(Draft)`.

**Finalizing is gated on the school's capacity rules**, re-derived server-side in `SectioningController::finalize()` from `SectioningPresenter::blockers()` — so a replayed call cannot finalize a board the screen had blocked. Three blockers: a section below `Section::minimumStudents()` (`sections.min_students`, falling back to `mmsc.sectioning.min_students`, default 20), any enrolled learner still unassigned, or no sections at all. There is no override; the remedies are Auto-Balance, **Dissolve & Merge** (`dissolveAndMerge` moves the learners into a compatible section rather than dropping them back in the pool), or fixing by hand. `Section::finalizationIssue()` returns the whole picture (`1 / 40, needs 19 more, minimum 20`) rather than a boolean, because that is what makes the choice between those three a decision instead of a guess.

**Reopening is not an undo.** `reopen` requires a reason, withdraws every section from the downstream portals, and writes a warning-level audit entry. Editing a finalized section is refused outright (`assertDraft`).

**MMSC class sizes are 20 to 30, and the create floor is the finalize floor.** `mmsc.sectioning.min_students` (20) is the roster a section must *reach* before sectioning can be finalized; `capacity_min`/`capacity_max`/`capacity_default` (20 / 30 / 30) are what the Registrar may set. The two used to be configured independently, which allowed a section to be created at a capacity it could never be finalized at — a dead end only discovered at the end of the exercise. Both `SectioningController::store()` and `SectioningPresenter`'s `form` payload now derive the floor as `max(capacity_min, min_students)`, so the form cannot offer a capacity the endpoint refuses and neither can offer an unfinalizable one. The refusal names the rule (`must be at least 20 — a section cannot be finalized until it reaches 20 learners`) rather than the bare number. On **edit**, the floor comes from *that section's* own `minimumStudents()`, so a section carrying a deliberate `sections.min_students` override for a small strand cohort may legitimately be sized to match it.

**Create Section asks in one fixed order** — Grade Level → Strand → Section Name → Class Adviser → Capacity Limit — with a live preview (`Grade 8 — St. Matthew`, `S.Y. 2026-2027 · 0 / 30 learners · No adviser yet`) and every message landing beside its own input rather than in a toast. **The school year is not a field**: it comes from `mmsc.academic_year` and is shown in the drawer header, so a section cannot be filed under a year somebody mistyped. Strand is asked for **only** at Grades 11–12 (driven by `mmsc.academic_terms.term_based_grades`, the same list `AcademicTerm` reads) and is dropped rather than stored below that — a strand on a Grade 8 section would create a room no Grade 8 learner could ever join. The adviser is optional and can be attached later. Client-side validation is a courtesy only; `store()` re-checks all of it, and a 422 comes back field-keyed so `secServerErrors` can place it.

**Section names are unique per (year, grade, strand)** — not per (year, grade). "Grade 11 — A" is a legitimate STEM section *and* a legitimate HUMSS section, and refusing the second would force the school to invent a name to work around the system. The check runs in PHP rather than SQL on both create and rename, because both sides need normalising: a row written before strand codes existed holds `stem` where the new one holds `STEM`, and a column comparison would call them different and let a real duplicate through.

**Grade level is not editable from Edit Section** — it decides which learners the section can hold, so changing it from a dialog would silently invalidate placements already made. Name, capacity and adviser are; capacity cannot go below the learners already assigned, and an adviser change gets its own audit entry naming both people. **A capacity the Registrar did not touch is not re-validated** — the client omits it from the PATCH when unchanged, so a section created under older bounds can still have its adviser or name edited without being forced to resize first. The 20–30 rule is a rule about values somebody sets, not a lock on every edit to an existing row.

**Delete Section lives in Edit Section, behind a confirmation that says what happens to the learners.** It is the same `destroy` endpoint the finalize modal's "Dissolve only" calls — one implementation, so the two can never differ on what deleting means. The learners are **never** deleted with the section: they return to the unassigned pool, and both the confirmation panel and the response message name how many ("3 learner(s) returned to the unassigned pool"; an empty section says only "deleted", rather than claiming a move nobody made). `assertDraft` refuses it on a finalized section — a finalized roster is an official document, and removing one silently is what finalizing exists to prevent — and the act is audited at warning level.

Still mockup on that screen: **Section Transfer requests**, which need their own table before they can be acted on.

### Student Records — four status questions, four columns

`Student` carries four independent axes, and collapsing any pair loses a fact the Registrar needs:

- **`enrollment_status`** — is this school year's enrollment complete? Only `temporarily_enrolled` / `officially_enrolled`. Withdrawn and Transferred Out used to live here and were moved out: they answer a different question.
- **`student_status`** — where the learner stands now: `active`, `suspended`, `transferred_out`, `withdrawn`, `dropped` (Dropped / NLPA). A learner can be Temporarily Enrolled *and* Active.
- **`enrollment_type`** — Continuing / New / Transferee / Balik-Aral. A classification, never a status, and coloured blue/purple so it doesn't read as another green/amber/red judgement.
- **`eosy_status`** — Promoted / **Conditionally Promoted** (never shortened to "Conditional" — the short form reads as the opposite) / Retained / Completer–Graduated. Null until the year actually reaches EOSY.

**Alumni is `post_school_status`, not an EOSY value** — a learner is a Completer *and then* an alumnus, and folding the second into the first loses when they stopped being current. Only a Completer can be marked Alumni.

**SF10 has two separate questions, and only one of them is about clearance.** Whether MMSC *holds* the record is `sf10_status` (`on_file`/`requested`/`not_on_file`) — set from the SF10 workflow alone, never derived from clearance, and the Registrar can always open and read the internal academic record regardless of anything below. Whether MMSC may *release* it — hand a copy to another school or the family — is a different, legitimate hold: Art. XIII of the Manual of Regulations for Private Schools lets a private school withhold release of transfer credentials for an unpaid **financial or property** obligation. `Student::sf10ReleaseOnHold()` computes this live off `mmsc.sf10.release_hold_departments` (Accounting + Library by default) — true whenever either is Uncleared, false the instant it clears, with no stored flag to keep in sync. The UI calls this **"SF10 Release: On Hold"**, never "SF10 Locked" — the record itself is never locked.

`Student::clearanceComplete()` (all seven offices Cleared) and `financialClearanceStatus()` (Accounting specifically) are the other two indicators shown alongside it — "Clearance: Pending", "Financial Clearance: Outstanding", "SF10 Release: On Hold" — three separate facts in the record header and the Clearance & Audit tab's "Release Status" panel, all computed live from `StudentClearance` and none of them stored.

**A clearance row absent means Pending, not Cleared** — silence is not consent on a sign-off, and pre-creating seven rows per learner would only move that assumption into the database.

**Editing a learner's details is audited field by field.** `updateInfo` requires a reason, refuses a no-op change, and logs `First name: Precious Anne → Precious Ann` for every field that moved. Name, sex and date of birth are what DepEd matches a learner on in the LIS, so a typo follows the child through every form for the rest of their schooling. `student_no` is not editable — it is the key the rest of the SIS refers to them by. The Edit Info form stores names as **parts** (first/middle/last/suffix) rather than the mockup's single "full name" line, because SF1 needs `Last, First, Middle` and parsing a typed full name back apart gets Filipino compound names wrong far too often to risk on a PSA-exact field. A blank middle name **clears** it — a learner may genuinely have none.

**Filing a withdrawal changes `student_status` immediately** — to Transferred Out (for reasons in `mmsc.withdrawal.transfer_reasons`) or Withdrawn otherwise — because "Withdrawal Pending Clearance" is not one of the five values in `STUDENT_STATUS_LABELS`, and inventing a sixth to describe a clearance state would conflate two things this schema otherwise keeps apart. `student_withdrawals.status` (`pending_clearance`/`completed`/`cancelled`) is the *case's* own workflow state, never the learner's — it tracks the seven-office sign-off still owed, and the record drawer shows that as a banner and the three hold indicators above, never as a second status next to the real one. `initiateWithdrawal` snapshots the status the learner held the moment before filing onto `previous_student_status`, so cancelling restores exactly that — a Suspended learner who files stays reversible back to Suspended, not reset to Active.

`completeWithdrawal` is refused until every office has signed, but by the time it runs the status is already what it's going to be — completing only closes the clearance case for the record (audit entry, `completed_by`/`completed_at`) and frees the learner from a **draft** section. A **finalized** section is left alone: a finalized roster is an official document, and removing a name from one silently is exactly what finalizing exists to prevent. A withdrawal can be cancelled with a reason at any point before completion. The learner record is never deleted either way.

**`App\Support\WithdrawalCharge` knows the arithmetic, never the rates.** Art. XIII Sec. 66 of the Manual of Regulations for Private Schools: a written withdrawal in the first week of classes may be charged 10% of the term's fees, in the second week 20%, and after that the school may charge in full. The clock runs from `mmsc.withdrawal.classes_open_at` — **which must be set each school year**; with it unset nothing is quoted rather than a figure derived from a date the school never set. The percentage applies to the **assessment's net total** when one exists (so an ESC grantee is charged a share of what they actually owe, not of list tuition) and falls back to the fee table. The figure is snapshotted onto the withdrawal as quoted, and posted nowhere — it is what the school *may* charge, and Finance can still waive it.

**Academic History is read-only from this screen**, and carries no SF10 request log — an SF10 request is a document-request workflow, not an academic result. `student_academic_records` holds one row per school year; prior-school years are seeded from admission by `AdmissionEnroller` with `average` and `eosy_result` left **null**, because the application never captured them and inferring "Promoted" from the fact that somebody changed schools would be inventing a result.

### The class master list — one implementation, two entrances, two documents

`App\Support\ClassRosterPresenter`, served by `GET /registrar/sectioning/sections/{section}/roster`. Student Records opens it from a learner's section link and Sectioning from the section card; both hit the same endpoint, so the two screens cannot show a different list for the same class. It carries the DRAFT/FINALIZED badge and the draft notice.

Learners are ordered **males alphabetically, then females** — DepEd's required sequence — and the on-screen list and both exports use that one ordering, so a learner's position means the same thing everywhere.

**Gotcha — `sortBy([$closure, $closure])` is not a multi-key sort.** Laravel's `sortByMany` calls each closure as a *comparator* `($a, $b)`, so key-extracting closures there silently leave the collection in insertion order. Use one closure returning a composite key. This bit the roster ordering and the Enrollment Status queue; both now build a single composite key.

**Two documents come off this one screen, and they are different forms for different readers.** Naming them apart matters: the nav says *Advisory Master List* (the screen), the buttons say *Class Master List* and *DepEd SF1* (the documents).

- **DepEd SF1 is written into DepEd's own workbook.** `App\Support\Sf1Exporter` loads `resources/deped/SF1-Register.xls` and fills the blanks — a generated lookalike is a different document, and a school finds that out at the worst possible moment. Cell coordinates live in `Sf1Exporter::HEADER` / `COLUMNS` / `TALLY` and the data-row range in `mmsc.sectioning.*`, so an updated template release is a file swap plus a few coordinates. LRNs and mobile numbers are written `TYPE_STRING` or Excel eats the leading zero. Requires `MMSC_DEPED_SCHOOL_ID`, `MMSC_DIVISION` and `MMSC_DISTRICT` in `.env` — without them those header cells export blank.
- **The Class Master List is written into MMSC's own workbook**, `resources/report/MasterList.xlsx` (`mmsc.sectioning.master_list_template`), by `App\Support\MasterListExporter` — same discipline, different form: the school's letterhead, logo, and Prepared-by / Noted-by block are what make it the school's document. It replaced a PDF this system used to draw from scratch, so there is no Chromium dependency on this path and no printable-HTML fallback to maintain.

**The two exports number learners differently, and that is not a bug.** SF1 runs 1..n straight through both sexes because DepEd's register does. The Class Master List restarts at 1 down each column, because its form counts boys and girls separately and totals them at the foot. `MasterListExporter` therefore ignores the `no` the presenter supplies and numbers each column itself; quietly reusing SF1's numbering here is how "number 7" would stop meaning the same thing on two forms the same school hands out.

**Layout facts worth knowing before touching that exporter.** Columns B and F are the wide, left-aligned list columns and the learner's name goes *in the number's own cell* (`7. DELA CRUZ, JUAN P.`) — C–E and G–H are the narrow gutter the letterhead overflows across, not name columns. The tally values go in column C beside their labels in B.

**A class larger than the form grows the form.** The blank carries fifteen lines a side; a section with sixteen boys gets rows inserted rather than a learner dropped, and the tally, adviser line and signature block shift down with them — which is why nothing below the list may be addressed by a fixed coordinate. `render()` computes the shift once and passes it down. A line the class does not reach keeps its bare number, so a late enrollee can be written onto the printed page.

**Signature names come from `mmsc.school.registrar_name` / `principal_name`, and ship blank.** With nothing configured the template's own `REGISTRAR NAME` / `PRINCIPAL NAME` placeholders are left alone — a made-up name on a signature line is worse than a blank one. The form also asks for a room number, which MMSC does not record against a section, so that blank stays as the template draws it.

### Enrollment Status — Temporarily Enrolled through to Officially Enrolled

The Registrar's monitoring screen for learners already on the roster who still owe MMSC a document (`Registrar\EnrollmentStatusController`, presented by `App\Support\EnrollmentStatusPresenter`). **The counters are counted, never stored** — a cached tally is a second copy of a fact that can be wrong, and here being wrong means telling the school it has 418 official enrollees when the roster disagrees.

**A learner never becomes Officially Enrolled because a document was uploaded.** Receiving it, verifying it and converting the learner are three separate endpoints, each re-checking the state it is leaving:

- **Receiving is optional-scan, required-tick.** The Registrar may hold the original with no scanner to hand, so `file` is nullable; the "document matches the requirement on file" checkbox is not. A receipt with no scan sets `received_without_copy` so the record can't imply a digital copy exists. The document lands on `verified_original` — the same "hard copy sighted" meaning it carries everywhere else.
- **`Student::canBeMadeOfficial()` is the gate**, re-derived server-side on every call. An applicant's own upload through the tracking portal drops the document to `pending` with a file, which reads as *Received — For Verification* and still counts as outstanding.
- The affidavit stops mattering once the document itself arrives. It was an undertaking to produce that document later; holding a learner on the unread promise while the delivered record sits verified would have it backwards.

**`AdmissionDocument::isFulfillmentItem()` keys off `to_follow_deadline`, not the `to_follow` flag.** The applicant's upload clears that flag, and a row that disappeared at that moment would strand the learner at Temporarily Enrolled with nothing on screen able to release them. The five-way display state (`fulfillmentState()`: Pending / Due Soon / Overdue / Received / Verified) is derived from status + deadline, never stored.

**A submission deadline is never changed silently** — old date, new date and a required reason all go to the audit log, and `last_reminder_day` resets so the family is reminded about the date they are actually held to. It carries an author from the moment `approveToFollow` sets it.

**Reminders are recorded, not just sent.** `document_reminders` denormalises the learner name, document, deadline and status at send time: a reminder is evidence of what was said on a date, and a deadline moved afterwards must not rewrite it. Delivery status comes from `AdmissionNotifier::send()`, which now reports `{delivered, recipient, error}` back — every other caller ignores it, this one records `sent` vs `failed`. Recipients are recomputed server-side, so a document verified since the page loaded is not reminded about. The automatic cadence is `mmsc.admission.document_reminder_days` (positive = days before the deadline, 0 = deadline day, negative = overdue), run by the existing `admission:lifecycle`; days count *down*, so the "closest not-yet-sent point" is the **smallest** entry ≥ days-left. Set the list to `[]` to switch automatic reminders off — the Registrar's manual button keeps working.

Note the screen renders one row per outstanding requirement but gates **Make Official per learner**: two documents mean two deadlines and two states, and collapsing them would hide the more urgent one.

### Admission Tracking Portal (`/apply-now/track`)

The applicant's own view of their application, built from `design_handoff_mmsc_portal_system/Admission Portal.html`. Reached from "Track My Application" on the submission confirmation, or by signing in again with the same Google account — there is no separate password, because an applicant holds no portal account until the Registrar enrolls them.

`TrackingController` sits **outside** the `admission` middleware on purpose: the page renders its own signed-out state, so a parent following a link from an email meets a Google button rather than a 401. It branches four ways — signed out, signed in with nothing on file, signed in with an unsubmitted draft (nothing to track; send them back to the form), and tracking.

`App\Support\AdmissionTracker` is deliberately a separate presenter from `AdmissionReviewPresenter`: the Registrar's screen answers "what do I do next?", this one answers "what is happening, and what do I have to do?" — the same status needs different words on each side. It collapses the eight `review_status` values into the four stages a family recognises (Submitted / Digital Review / Onsite Visit / Payment & Enrollment).

**The action panel lives here, not on the confirmation screen.** Flagged documents, deferred documents now in hand, and Affidavits of Undertaking are all uploaded from this page; the confirmation screen keeps only a status chip and a link across. One upload surface, so the two can't drift. Uploads post to the same `admission.documents.*` endpoints the form uses and then reload — a replacement can change status, action list, and progress bar at once, and re-rendering from the server is the only way all three stay honest.

Two things in the mockup that were deliberately **not** built: its self-service "Reactivate / Re-apply" button (reactivation is the Registrar's call — a released slot may already be taken, so the archived card points the family at the Admissions Office instead), and its `waitlisted` state (MMSC has no waitlist model, and the workflow's eight statuses don't include one).

**Portal accounts are issued at enrollment** — both outcomes, not just Officially Enrolled — by `App\Support\AdmissionEnroller`, per `mmsc.admission.portal_accounts`. A temporarily enrolled learner is on the roster and attending, so they need their portal on the same day; the outstanding document changes their status, not their access.

Two independent choices sit on top of the band default. The **learner's** own login is standard from JHS up and declinable from the tracking portal (`student_portal_opt_in`, nullable so "not asked yet" stays distinct from "declined"). The **parent** account is compulsory through Elementary (`mmsc.admission.parent_portal_required_bands`) — the guardian is the only party the school transacts with at that level — and becomes declinable from Junior High up, where the learner has an account of their own. That second choice lives on `students.parent_portal_opt_in` rather than the application because it is only offered *after* enrollment: before then there is no portal to opt out of, and the tracking portal is itself reached through the guardian's Google account. `Student::parentPortalRequired()` / `parentPortalEnabled()` are the accessors; `AdmissionEnroller::accountTypesFor()` composes both choices over the band default. The learner gets a generated `lastname` + `firstname` address on `mmsc.admission.student_email_domain` (default `mmsc.edu.ph`, e.g. `orquiolajenny@mmsc.edu.ph`) as both institutional email and issued username because the Google account usually belongs to the parent; a guardian who already has a login keeps it, and every child links to it through `students.parent_user_id` — which is exactly what the Parent Portal's child switcher reads.

**Temporary credentials follow the school's published pattern and are spent on their first use.** `mmsc.admission.portal_credentials` holds it — student `MMSC-2018-X9k2` (school, birth year, 4 random), parent `MMSC-P-72a91b` (school, `P`, 6 random) — with the random part drawn from an alphabet minus `O/0/I/l/1`, the characters a family reliably mistypes reading one off a screen. These are delivery mechanisms, not passwords: they travel through an inbox in plain text and the Registrar who issues them can read them, so every account created here carries `must_change_password` and `App\Http\Middleware\EnsurePasswordChanged` confines the session it buys to `/set-password`. That middleware is on the whole `web` group rather than per-portal, because the restriction has to cover the JSON endpoints the portals call as well as the pages, and a new portal must not be able to forget it; JSON callers get a **423** with a `redirect` target rather than an HTML response they cannot use. Logging out always works — a screen you cannot leave is not a security control — and the new password may not equal the temporary one.

**A learner signs in with their student number or their institutional address.** `AuthController` resolves a login with no `@` through `students.student_no`, falling back to the input untouched so an unknown number fails with the same generic message a bad password gets. Staff and parents only ever have an address and take the email path unchanged.

**`mmsc.admission.portal_access_enabled` is now on** (`MMSC_PORTAL_ACCESS_ENABLED`), since the Student and Parent portals read real data for the screens that matter (dashboard, My Information, clearance, corrections, transfers, document requests). Re-enrollment is real on both portals too — see "The EOSY pipeline" below; `<x-coming-soon>` survives there only as the honest empty state shown before the year-end rollover has reached a learner. While the flag was off, `AdmissionEnroller` still created and linked accounts at enrollment, just as `Pending Activation` with no credentials emailed (`AuthController` rejects that status); **`php artisan admission:activate-portals`** (`--dry-run` to preview) is the one-time backfill for any accounts still sitting in that hold — it issues each a fresh credential (the original was never sent to anyone, so it can't be reused), activates the account, and mails it via `PortalNotifier::accountsActivated()`. A parent shared across several children is activated and mailed exactly once per run even if multiple of their kids are backfilled together.

**All applicant email goes through one mailable.** `App\Mail\AdmissionNotice` + `emails/admission-notice.blade.php`, composed by `App\Support\AdmissionNotifier` — one method per workflow event. Delivery is **best-effort by design**: the decision is already in the database and the audit log by then, so a dead SMTP host is logged, not thrown. Every mutating action also writes an `AuditLog::record(..., 'admission', severity)` entry. Every email closes with a "Need assistance?" footer sourced from `mmsc.school.{registrar_email,registrar_phone,it_support_email,office_hours}` — a config edit, not a template edit, when the office's contact details change; the block only renders when at least one address is set.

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

### The EOSY pipeline — promotion, rollover, and coming back next year

`App\Support\PromotionRollover`, `App\Models\EnrollmentCandidate`, `App\Support\{ReenrollmentPresenter,YearEndPresenter}`, `Registrar\YearEndController` and `Portal\ReenrollmentController`, with the `enrollment_candidates` table.

**THE THREE SIDES ARE SEPARATE AND RESOLVE IN ORDER: academic → family intent → administrative.** Nothing in the rollover reads a clearance row, a balance or a library book. A learner who owes ₱2,400 is Promoted, is told so, and sees it in their portal; what the balance holds up is the *enrollment*, and the family is told which. Wiring money into a promotion would turn a financial matter into an academic judgement about a child, and a test pins the separation from both ends.

**A CANDIDACY IS NOT AN ENROLLMENT.** The year-end pass creates `enrollment_candidates`; it does not touch next year's register. Approving a promotion says what a learner achieved — not that they are returning, what they will study, what it costs, or which section they will sit in. Rolling `students` rows straight forward would assert all four on the strength of a grade, and the school would find out in June that its register lists children who never came back. A test asserts no second `students` row appears and the learner stays in the year that just ended.

**What each outcome produces** — `PromotionRollover::evaluate()`:

| Outcome | Result |
|---|---|
| Promoted | candidacy at the next grade |
| Retained | candidacy at the **same** grade — they return, to repeat |
| Completer, Grade 12 | none. They graduate; the lifecycle fact is `post_school_status` |
| Completer, Grade 6 / 10 | candidacy at the next grade; Grade 10 additionally needs a strand |
| **Conditionally Promoted** | **none.** Their next grade is genuinely unknown until remediation resolves, and inventing one would be guessing at a child's placement. Reported as an exception — this is what a remedial branch is for |

**GRADE 10 IS THE CASE THE SHAPE BENDS AROUND.** "Grade 10 — St. Dominic" must never roll into "Grade 11 — St. Dominic": Senior High streams by track and strand, the family chooses, and until they do there is no section to name. The candidacy is created with `needs_strand_choice` and no strand, and `EnrollmentCandidate::isReady()` refuses finalization until it is filled. Everything already in Senior High carries its strand forward untouched.

**Nothing in the rollover creates a section.** Next year has not been sectioned when it runs, so a candidacy carries a grade and (for SHS) a strand, and the existing Sectioning screen places them once next year's board exists. The rollover is also **idempotent** — a Registrar rerunning it after fixing three results gets three candidacies, not thirty-seven duplicates.

**CLEARANCE IS READ EXACTLY ONCE, LIVE, AT `YearEndController::finalize()`** — never stored on the candidacy, because a snapshot goes stale the moment the Cashier receipts a payment. Finalizing is refused while any office holds the learner, unless the Registrar overrides with a reason of real length, which is audited at warning level. `finalize()` is also the only thing that moves the learner's own record into the new year, per learner, after the family confirmed — and it clears `eosy_status`, because last year's result belongs to last year and carrying it forward would have every learner start the new year already promoted (the permanent copy is safe in `student_academic_records`).

**The family answers two things and nothing else**: whether they are returning, and — entering Senior High only — which strand. **Confirming intent is deliberately NOT gated on clearance.** Telling the school you are coming back is most useful *before* the account is settled, because it is what sizes next year's sections and tells the Cashier whom to assess; refusing the answer would tell a family their child cannot return when the truth is an invoice is open.

**The family gets a result, not the department's records.** `ReenrollmentPresenter` is deliberately narrower than `FamilyPortalPresenter::clearance()`: only Accounting, Library and Canteen may describe their hold, in fixed sanitised words, because that is money the family owes. **Guidance carries no reason at all** to this screen — a family does not need a case reference to understand that Guidance has not signed. A test seeds a hold containing a case number and asserts neither it nor the word "intervention" reaches the payload.


**SF5 is generated, never retyped, and lives inside Promotion rather than in a module of its own.** `App\Support\Sf5Exporter` fills DepEd's own `resources/deped/SF5-K12.xlsx` (`GET /registrar/year-end/sections/{section}/sf5`) from the report cards the adviser submitted and the Registrar approved — the form's own guideline says the adviser supplies the general average from the learner's Form 138, which is exactly `student_report_cards`. Giving SF5 a screen of its own would invite it to be produced from results nobody approved.

Three things about that form worth knowing before touching the exporter. Its learners sit in **two fixed blocks** — male rows 13–32, female 34–59, with TOTAL MALE on 33 and TOTAL FEMALE / COMBINED on 60/61 — so a section with more than twenty of one sex is **refused outright, naming the numbers**, rather than truncated: a promotion report that looks complete and is missing a child is the worse failure. `A9`/`B9`/`F9` are column *headers* merged three rows deep and the data starts at 13, which is the same anchor trap SF1-SHS sprang. And it prints its own vocabulary: `conditionally_promoted` renders as **CONDITIONAL**, because that is the word on the form. Both summary tables — promotion status, and Learning Progress by general-average band — are counted from the same cards written into the rows above, so the tables and the rows cannot disagree. Transferred-out and dropped learners are excluded inside the exporter per guideline 1 (D.O. 4, s. 2014), not left to the caller to remember. A learner with no recorded result leaves the cell **blank rather than zero** — "not assessed" and "scored nothing" are different facts, and a 0 on a promotion report is a claim about a child.

**A ROLLOVER RUN IS RECORDED, AND REVERSING ONE IS A DATA REPAIR — NEVER A
RE-DECISION ABOUT A CHILD.** `YearEndController::rollover()` now writes a
`RolloverRun` (reference, both school years, the counts, and the ids of the
candidacies it created), which is what makes the Super Administrator's Rollover
Recovery screen possible at all: without the run's own list, "undo that rollover"
could only mean "delete candidacies that look like they came from it", and
looking like is not knowing.

The boundary is enforced rather than merely worded, and it is why this sits under
IT rather than under the Registrar:

- It removes candidacies **one recorded run created**, by id — never a row from
  another run, and never anything in `enrollment_candidates` at large.
- It skips any candidacy somebody has acted on. A family that confirmed they are
  returning, one that declined, and a learner already enrolled into next year are
  **decisions**, not artefacts of a bad run. A run whose every candidacy has been
  answered is refused outright rather than reported as reversed. Everything is
  re-derived inside the transaction, so a family confirming while the page sat
  open is caught — the same rule the adviser's batch clearance follows.
- It touches no `students` row, no report card, no `eosy_status`. Whether a child
  was promoted is the Adviser's judgement and the Registrar's to accept; a test
  seeds a promoted learner, reverses the run, and asserts their grade, promotion
  result and status are exactly as they were.

**The Registrar still owns the rollover.** Cancelling an unconfirmed candidacy
inside the normal window is their ordinary operation on their own screen. This
exists only for what theirs cannot serve: a run executed twice, or against the
wrong year, leaving rows nobody intended. It is the same rule the permission
matrix already enforces from the other direction — *not even a Super
Administrator can be granted grades, promotion or rollover*, because that rule is
about the nature of the work rather than who is asking. Removing rows a recorded
run created is not that work.

Reversal demands a written reason of real length and is audited at **warning**
level, and the audit line states in as many words that no learner record or
promotion result was changed — that trail is read by people who will reasonably
fear otherwise.

**The Registrar's Year-End & Rollover screen is real**, four steps in the order the year resolves: Promotion (per-section result progress + the SF5 download + the remedial queue), Clearance (read-only, linking to the Clearance Sign-Off tab), Rollover (preview and run), Confirmation (candidacies, with Enrol). The mockup's **Close-Out step is gone and is not coming back** — it gated the whole year-end on subject clearance reaching 100%, which measured something MMSC has no Subject Teacher role to produce and let an unreturned library book stall a grade's academic close-out. Its twelve fixtures went with it.

**The board is fetched when the tab is first opened, never seeded into the page load.** `YearEndPresenter::payload()` walks the roster, reads every clearance row and runs a full rollover preview — about three seconds against Supabase, on every Registrar page load, for a tab most loads never open. The batch-import wizard is lazy for the same reason. Seeding it eagerly pushed the Registrar page past PHP's 60-second limit and took the whole portal down, which is how this was found.

**Two performance notes from that.** `PromotionRollover::run()` used to query for an existing candidacy *per learner* — a network round trip each against a remote database; it now loads them once and keys by student id. And profiling this is what turned up the Registrar page taking **~30 seconds** even without year-end (`StudentRecordsPresenter` 14s, `EnrollmentStatusPresenter` 7.5s, `queuePayload` 4.7s). That has since been fixed — see "Page load — the remote database is the whole cost model" below — and the lazy year-end tab is now the pattern every other tab follows rather than the exception. A browser test against this portal still wants its Playwright timeout raised above the 30-second default: `php artisan serve` is single-threaded on Windows, so a navigation can queue behind an in-flight background fetch.

### The family portals — one record, two audiences

`App\Support\FamilyPortalPresenter` serves both the Student and Parent portals, because they are looking at the same child's record and the moment each screen assembles its own version they start disagreeing about what the school holds. What differs is *who is asking* (carried as `viewer`) and what that viewer may do, never what the record says. It is read-only; the only mutable things it describes are requests.

- **Student Portal** (`Portal\StudentPortalController`) resolves to exactly one learner via `students.user_id` and never accepts a student id from the request — there is nothing to authorise because there is no way to ask for anyone else's record. A `student` account with no linked record renders an explanatory empty state rather than a 500; that happens when the Admin Portal creates an account by hand before the Registrar links it.
- **Parent Portal** (`Portal\ParentPortalController`) reads `students.parent_user_id`, ships every child's full payload at once (a guardian has a handful of children, and the switcher has to feel instant), and re-checks any child id arriving in a request through `childFor()`, which 404s on a mismatch.
- Both dashboards and clearance screens are **counted at request time**, same rule as the Registrar's screens. A missing `student_clearances` row reads as Pending, never Cleared. The dashboard's clearance tile and the clearance screen behind it read one source — a tile disagreeing with the screen it links to is worse than either being absent.
- The "what needs doing" list contains only real items; an empty list is a common and legitimate answer, and the card says so rather than inventing chores.

**Families never write to the learner record.** The two things they can do are both *requests* the Registrar decides:

- **`DataCorrectionRequest`** — the fields DepEd matches a learner on (name, LRN, birth date) plus the parent/guardian names beside them. A ticket carries a **snapshot** of what the record said when it was raised (not read live at review time — if the value moved in the meantime, the reviewer has to see that), the requested value, a reason, and a **mandatory** supporting document on the private disk. One open ticket per field per learner: without that a family files the same correction five times while waiting and the Registrar reads the same PSA certificate five times. The submit button disables without a file and the endpoint refuses one regardless — the modal is a convenience, the endpoint is the boundary. `resources/views/components/correction-modal.blade.php` is shared by both portals so the two can't drift on which fields are locked.
- **`SectionTransferRequest`** — only once sectioning is **finalized**. While the board is a draft the Registrar moves learners directly and the family has not been shown a placement to object to; publishing is what makes a placement something they can act on. `Section::accepts()` governs the target exactly as it governs a Registrar's own assignment, so a Grade 3 learner can never be transferred into a Grade 4 room by this route either. A full section is still *offered* — it is a legitimate ask, and refusing it is the Registrar's call with a reason on the record rather than the portal's to make silently.

**On the Registrar's side**, `Registrar\CorrectionReviewController` and `Registrar\TransferReviewController` decide them. Both refuse a ticket that already carries a decision: the ticket, its document and its outcome are the evidence that a change was authorised, so it is append-only once decided. Rejection requires a reason of real length, because "rejected" with no explanation leaves the family to guess and they will simply file it again.

- Approving a correction is the **only** route by which portal input reaches a DepEd-matched column, and it still writes the same per-field audit entry the Registrar's own Edit Info form does. `full_name` is the one field with no column: names are stored as parts, so the approval form asks the Registrar to split them rather than guessing where a compound Filipino name divides — a bare string is refused.
- Approving a transfer mutates a *finalized* roster, which is legitimate but means capacity has to hold at the moment of approval, not when the queue was rendered. It runs inside `DB::transaction()` with the target section `lockForUpdate()`, the same pattern as reference-code and O.R. allocation.
- The **Data Correction Queue** sits on the Registrar dashboard (hidden entirely when empty) with a two-pane review modal: values side by side on the left, the family's evidence in an embedded viewer on the right — deciding without reading the document is the one thing the screen must not make easy. A `correction_pending` badge also rides on the Student Records master list, because a request nobody notices is a request nobody answers.
- The **Section Transfer Queue** sits inside Sectioning below the unassigned pool, wrapped in `x-if="secLocked"`, carrying each target's live occupancy badge.

`App\Support\PortalNotifier` mails the decisions. Kept apart from `AdmissionNotifier` because the audience differs — by then the family has a student number and a portal account and no live application, so there is no reference code to sign off with. It writes to the guardian always and the learner too when they have their own account, de-duplicated, and is best-effort like all the admission mail: the decision is already in the database and the audit log, so a dead SMTP host is logged rather than thrown back at the Registrar who already made the call.

### The Class Adviser — the first office that can actually sign anything

`Adviser\{AdviserPortalController,AdviserClearanceController,AdviserAcademicController,AdviserVerificationController,AdviserSyncController}`, presented by `App\Support\AdviserPortalPresenter`, rendered in `portal/adviser.blade.php`.

**This portal is the first thing anywhere in the app that writes `student_clearances`.** Eleven files read that table and nothing filled it, so every question resting on it answered "not yet" permanently: `completeWithdrawal()` could never complete, `Student::sf10ReleaseOnHold()` never fired, and every clearance-gated document request sat at *Awaiting Clearance* forever. The adviser's sign-off is one of the seven offices, so those questions are still mostly unanswered — but they are now answerable, and the wiring is proven end to end.

**A sighting is not a verification, and the distinction is why there are four new columns rather than one new status.** A transferee turns up at orientation holding their prior Form 138/SF9 and the adviser is the person standing there. That is worth recording — it is the prompt telling the Registrar there is a hard copy to collect. So `admission_documents.adviser_presented_{at,by,kind,note}` sit *alongside* `status`, which stays the Registrar's. Writing `verified_original` from here would have been one line shorter and would have let a classroom observation satisfy `Student::canBeMadeOfficial()`, carrying a learner to Officially Enrolled without the office responsible for their permanent record ever handling the document. It would also have meant an eighth status for `AdmissionDocument::fulfillmentState()`'s five-way display to absorb.

**SF10 has no action anywhere in this portal, deliberately.** It moves school-to-school under DepEd Order No. 54 s. 2016, is never collected from a learner, and belongs to the Registrar start to finish. The adviser sees its status read-only in the learner drawer and nothing more.

**Temporary Enrollment never blocks academic encoding.** A learner whose guardian owes the Registrar a document is still in class sitting the same tests. Freezing their academics would punish the child for the paperwork and leave the adviser unable to complete a form the school needs regardless. The screen says so explicitly rather than leaving the adviser to guess whether to wait. Relatedly, the Temporarily Enrolled tile names the learner's **actual** outstanding requirement (via `Student::outstandingDocuments()`, labelled through `EnrollmentStatusPresenter::documentName()` so the Registrar's screen and this one call the same document the same thing) — never "awaiting SF10", which is one possible cause among several and usually not the right one.

**Draft sections are invisible to the adviser.** Every roster read goes through `Section::scopeFinalized()`; a placement the Registrar is still moving must not reach a teacher, because a teacher who sees a name acts on it. The adviser *is* told a draft section exists (`draft_notice`) so an empty portal reads as a stage in someone else's work rather than a fault. `AdviserPortalPresenter::owns()` is the single authorisation point every endpoint runs through, 404ing rather than 403ing so an adviser cannot discover whether a learner they don't hold exists.

**Clearance: the checklist is the boundary, not the button.** `mmsc.adviser.clearance_checklist` drives the items, they persist to `student_clearances.checklist` (evidence stored with the sign-off it justifies, because it means nothing detached from it), and `clear()` re-derives completeness server-side — a replayed request that skipped the disabled button is refused. Editing the checklist after signing off is refused too: it would leave the row saying Cleared with the reasoning changed underneath. Reverting requires a reason and logs at warning level, because something downstream may already have relied on the clearance. The card shows all seven offices' positions so the adviser can see their tick is one of seven, not the whole clearance.

**THIS IS THE ONE OFFICE WITH A BATCH SIGN-OFF, AND THE REASON IS NOT CONVENIENCE.** Guidance, the Library, the Canteen, Accounting and the School Head all deliberately have no bulk clear, and a test in each asserts the route does not exist. That rule is right *there* because those clearances rest on **per-learner obligations that differ** — this learner's unreturned book, that learner's ₱250 balance — so "clear everyone eligible" would mean "clear everyone the system found nothing against", which is the silence-is-consent mistake with nobody having looked.

The adviser's clearance is a different kind of thing: a checklist of **their own class-wide responsibilities** (property collected, records updated, remarks written), which an adviser genuinely performs once at year end. Re-ticking the same three boxes forty-two times produces forty-two clicks and one act of judgement, and the clicking is what teaches them to stop reading. So `App\Support\AdviserClearance` + `AdviserClearanceController::batchClear()` keep the judgement and drop the repetition:

- the adviser still attests **every** configured item, re-checked against config server-side, and the attestation is written onto **each** learner's row in the same shape the individual sign-off writes — the evidence is entered once, not weakened;
- it is **"Clear Eligible Learners", never "Clear All"** — the count is on the button and the exceptions are the substance of the screen;
- **eligibility is re-derived per learner inside the transaction**, so a result submitted or a withdrawal filed while the page sat open is caught rather than swept over. A test races exactly that; and
- a skipped learner gets **no row at all**. Reading before creating matters here: a `firstOrCreate` at the top of the loop would leave "we have not decided" in the database for everyone held back, which is precisely what nothing pre-creating the seven office rows at enrollment exists to avoid. A test caught this in the first cut.

**What holds a learner back is only ever something the adviser owns or must see** — `exit_case` (a withdrawal, which belongs to the individually-handled Exit tab), `left`, `on_hold` (a deliberate hold, which no sweep lifts), or `no_result` (`mmsc.adviser.year_end_requires_result`, on by default). Never "another office has not cleared them": the adviser signs one row of seven and waiting on Accounting is not their business. And never the learner's promotion outcome — **a Retained learner clears exactly as readily as a Promoted one.** Promotion answers whether they qualified academically; clearance answers whether they owe the school anything; neither gates the other, and a test pins it. Note the direction the result requirement *does* run: it holds back a learner whose result the **adviser** has not submitted, which is the adviser's own job, not a judgement about the learner.

The sweep deliberately does **not** fan a family broadcast out per learner — `SyncBroadcast` is `ShouldBroadcastNow`, so a forty-two learner sweep would fire forty-two synchronous channel calls inside one request, the same reason Sectioning's bulk actions do not either. Each learner still gets their own audit line (Student Records reads that trail by student number) plus one batch entry naming the section and the counts.

**FINAL GRADES, ONCE PER CYCLE — MMSC RUNS NO QUARTERS.** This is the rule the academic half of the portal turns on, and nothing anywhere may introduce a quarterly screen: the school does not encode grades by quarter, so a "Quarter 3 clearance" or a quarterly grade dashboard would be describing a process that does not exist. The adviser encodes the learner's *final* grades, and the record is finalized at the end of the applicable **cycle**:

- **Elementary and Junior High** finalize once, at the end of the school year (`full_year`).
- **Senior High** finalizes per **term** (`term1`, `term2`, `term3`) — MMSC runs three terms a school year, so a Grade 11 learner completes three separate sets of subjects, each with its own final grades and its own end-of-term clearance round. **MMSC keeps neither quarters nor semesters**, and neither word belongs anywhere in this system.

`App\Support\AcademicTerm` owns all of it. Which cycles a learner has is **derived from their grade level** (`mmsc.academic_terms.term_based_grades`), never stored on them — a learner moving Grade 10 → Grade 11 changes cycle by moving grade, and a stored flag would be one more thing to remember to update. Which term the school is *currently* in comes from `mmsc.academic_terms.term_1_ends_at` and `term_2_ends_at` (or a pinned `current_term`); with those unset, `currentTerm()` returns **null** and every screen says Term 1 is assumed rather than asserting a term it invented — the same discipline `WithdrawalCharge` follows in quoting nothing without a first day of classes.

`student_report_cards.term` carries the cycle and the unique key is `(student_id, academic_year, term)`. `Student::reportCardFor($year, $term)` defaults to the learner's live cycle; `Student::reportCardsForYear()` returns all of them in order. The adviser's encoding endpoints take an optional `term`, validated against that learner's real cycles — posting `term1` for a Grade 4 learner is **refused rather than silently filed as `full_year`**, because a client with the wrong idea about the school should not have it hidden until somebody wonders why a Grade 4 card carries a term.

**Report cards: four states, and `finalized` is not `published`.** `student_report_cards`, one row per learner per **cycle**.

- `draft` → `for_review` belongs to the adviser; the last two to an approver in `mmsc.adviser.report_card_approvers` (`adviser` deliberately absent — a teacher cannot approve their own marks). Both the Registrar and the **School Head** now have live routes onto the same `ReportCardReviewController` — deliberately one controller, because two implementations of "accept a result and write the permanent record" would eventually disagree about what accepting means.
- **Approving writes the permanent record — but only from the cycle that ends the year.** `students.eosy_status` plus the `student_academic_records` row are written by the `full_year` card, or by a Senior High learner's **Term 3** card. Accepting a Grade 11 Term 1 result is a real, final decision about that term's grades, and it says nothing yet about whether the learner is promoted at year's end — writing `eosy_status` from it would declare the school year over with two terms left in it. **Publishing only changes visibility.** Schools settle a result days before handing cards out, and collapsing the two would make releasing to parents an unavoidable side effect of agreeing a grade, with no window to catch a mistake first. `FamilyPortalPresenter` reads `Student::publishedReportCard()` and nothing else.
- Returning a card is not a rejection: reason required, status back to `draft`, editable again.
- **The card carries the general average itself — there is nothing beneath it.** MMSC has no Subject Teacher role, so the average is the figure of record: typed or imported by the adviser from what their subject teachers reported, never derived. `back_subjects` is likewise named by the adviser and required for a deficient result. See "Term results" below. There is no gradebook, and per-lesson work stays in each teacher's own class record.

**Policy is config, never code** — `mmsc.adviser`. Honors bands are `{key,label,min}` and eligibility is *recomputed* at submit from `StudentReportCard::evaluateHonors()`, never taken from the form: the adviser recommends, the criteria decide, the approver confirms. An average within `honors_review_margin` of a band is **For Review**, not refused — a school's honors policy weighs conduct and attendance the system does not hold. `completer_grades` means "Completer / Graduated" is only offered where a learner finishes a level, so one status set is not forced onto Elementary, JHS and SHS alike. `compliance_deadline` is nullable and its card is hidden entirely when unset; overdue says the Registrar must follow up and **never** announces a "DepEd violation", which this system is in no position to determine.

**Announcements are real now, via the shared dashboard widget** — see "The school calendar and announcements" below. The Adviser portal has no compose screen of its own (only the Registrar authors), but its dashboard carries `<x-staff-announcements-widget>`, band-scoped to the grades this adviser actually teaches. It replaced what used to be an honest empty state built on the correct observation that no announcements table existed anywhere at the time; one does now.

**Real-time**: a per-adviser `adviser.{id}` channel with three topics (`adviser:roster`/`:clearance`/`:academics`), plus `registrar:report-cards`. Registrar sectioning mutations fan out to advisers **per section, never per learner** — `SyncBroadcast` is `ShouldBroadcastNow`, so per-learner would fire hundreds of synchronous calls inside one request.



### Term results — the figure under the promotion decision

`Adviser\AdviserGradeController`, with `App\Support\{GradeImportTemplate,GradeImportParser}` and the **Academic Results** screen plus **Promotion Review** in `portal/adviser.blade.php`.

**MMSC HAS NO SUBJECT TEACHER ROLE, AND THAT IS WHY THIS LAYER IS ONE FIGURE.** Each subject teacher computes their own final ratings in their own class record, off-system, and reports a *term result* to the Class Adviser. An earlier build had the adviser re-key every learning area so the general average could be derived from them; that was reconstructing by hand a breakdown the school had already reduced to a number, and `student_subject_grades` was dropped (`drop_student_subject_grades`) along with `GradeSheet` and `Curriculum`. The adviser now records — or imports — the general average directly, one per learner per cycle, onto the `student_report_cards` row that was always there.

**WHAT THAT TRADE COSTS, STATED PLAINLY**, because it was a decision rather than an oversight and the next person to read this should not have to rediscover it:

- **Nothing checks the arithmetic of the average.** It is typed or imported, so the only validation left is the range — which is why `mmsc.term_results.min_average` / `max_average` matter more than they look: they are what stops a mistyped `9` or `910` reaching a permanent record.
- **`back_subjects` is typed, not read off failing marks.** The adviser names the learning areas needing intervention, and `submissionIssues()` **requires** them for a Conditionally Promoted or Retained learner — a deficient result naming nothing tells the receiving school and the family nothing they can act on. The system can no longer verify the claim, only insist one is made.
- **A per-subject SF9 cannot be generated from this data.** The adviser uploads the SF9 as a file instead, which `student_report_cards.sf9_path` already carried.

**THE TERM STRUCTURE IS UNTOUCHED.** `student_report_cards` is still one row per learner per cycle keyed `(student_id, academic_year, term)`, so Senior High keeps its three terms and everything below keeps its single full-year record. `AcademicTerm` still owns which cycles a learner has, still derived from their grade level. **No quarters and no semesters** — neither word belongs anywhere in this system, and a test walks the adviser route names and the report-card columns asserting neither reappears alongside `subject`, `quiz`, `activity`, `attendance`, `component` or `weight`.

**THE ACTION TAKEN IS SUGGESTED, NEVER DECIDED.** `StudentReportCard::suggestedResult()` reads the average against `mmsc.term_results.passing_average` — at or above it gives Promoted, or **Completer / Graduated** at a `completer_grades` level where "Promoted" is the wrong word for what happened; below it gives Conditionally Promoted. The adviser confirms or departs from it, and Promotion Review shows the average as the visible basis rather than asking for a decision with nothing beside it.

**A DEPARTURE IS COMPARED BY WHETHER THE LEARNER PASSED, NOT BY THE EXACT WORD.** `departsFromAverage()` fires only when the pass/fail *class* differs — a passing average recorded as Retained, or a failing one recorded as Promoted — and then submission demands a remark, because a school legitimately promotes a learner who made up a deficiency in remediation this system never saw. It deliberately does **not** fire on Promoted-versus-Completer at an exit grade: both are true there, and demanding a written justification would train advisers to type anything into the remarks box to clear a dialog, which is how the box stops meaning anything by the time a real contradiction turns up.

**BOTH SCREENS WRITE THE SAME COLUMN, AND NEITHER MAY BLANK IT BY OMISSION.** Academic Results records the average; Promotion Review shows it and lets the adviser correct it in place rather than making them leave mid-review. `AdviserAcademicController::validated()` therefore only changes `general_average` when the request actually carries it (`$request->exists()`), or a promotion save that never touched the field would silently erase a figure the other screen had put there.

**Import — one sheet per class per cycle, pre-filled with the class.** Five columns: LRN, Learner, Term, General Average, Remarks. The learners are already down the page with their LRNs and the term already stated, so the adviser fills in the average and nothing else — the same reasoning behind `LearnerImportTemplate` shipping DepEd's own register with the school header filled in. Learners are written in DepEd's sequence (males alphabetically, then females), and the LRN is written `TYPE_STRING` or Excel eats the leading zero. A flat CSV is offered alongside, and the parser finds the column row by scanning for `LRN` rather than assuming a coordinate.

- **Two verdicts, not three.** No `duplicate` tier, unlike the learner batch import: importing a learner twice creates a second child in the register, which somebody must decide about, whereas re-importing a term result simply corrects it.
- **The Term column is checked but never obeyed.** The cycle written to is the one selected on screen; a sheet naming another term is reported as a likely wrong download rather than silently filing Term 1 marks under Term 2.
- **A blank average is not a zero** — the row is reported as having nothing to import, and the learner keeps whatever they had.
- **A blank Remarks column leaves an existing note alone.** An import supplies figures; erasing a note nobody re-entered would be a surprise.
- **Every step re-reads the file and re-validates against the live database.** The preview writes nothing; the commit re-parses rather than trusting it, so a learner whose card was submitted while the preview sat on screen is caught. A test races exactly that.

**THE CARD'S LOCK IS THE RESULT'S LOCK.** A cycle whose report card has left the adviser's hands is closed to edits — an average that can still move after the card was submitted is not a submission. Senior High's three cycles lock independently, so Term 2 stays open while Term 1 is in review.

**Rates and bounds live in `mmsc.term_results`**, never in code — the same "policy in config, arithmetic in Support" split `AdmissionAssessor` and `WithdrawalCharge` follow.

### The Guidance Office — casework, and the confidentiality boundary

`Guidance\{GuidancePortalController,GuidanceCaseController,GuidanceSessionController,GuidanceRequirementController,GuidanceClearanceController,GuidanceSyncController}`, with `App\Support\{GuidanceClearance,GuidancePortalPresenter}` and three tables (`guidance_cases`, `guidance_sessions`, `guidance_requirements`).

**Second of the seven clearance offices to become real**, after the Class Adviser. That matters concretely: `good_moral` is gated on Guidance in `mmsc.documents.catalog`, so a Guidance sign-off moves real Certificate of Good Moral Character requests.

**A learner having a guidance record is not a learner with a problem.** This is the rule the whole module turns on and the one the mockup got wrong. `guidance_cases.clearance_impact` defaults to `none`, and `GuidanceCase::blocksClearance()` requires the case to be *both* outstanding *and* explicitly marked as bearing on clearance. Routine counseling — however many sessions — is never an obligation. Getting this backwards would mean a child who asked for help quietly failing to get a certificate because they asked for help.

**Administrative and confidential data are separate columns, not separate care.** `guidance_sessions.confidential_notes` is read by `GuidancePortalPresenter` and by nothing else in the application. When another office needs a reason it gets `guidance_cases.hold_reason` or `GuidanceRequirement::administrativeReason()` — fields written deliberately to be shared. Audit entries record *what was decided*, never what was discussed, because the audit log is read outside this office. Four tests assert the notes' absence from the Registrar's record payload, the family payload, the document-request queue and the audit log, and a fifth asserts they *are* readable inside Guidance — so the boundary is pinned in both directions.

**Four displayed states, no extra column.** The shared `student_clearances` row carries the coarse tri-state; the finer distinction is derived by reading it together with the live obligations:

| Displayed | Resolves from |
|---|---|
| `CLEARED` | the row says cleared |
| `REQUIREMENT DUE` | obligations outstanding (row synced to `uncleared`) |
| `GUIDANCE HOLD` | row is `uncleared` with **no** obligation behind it — a counselor's deliberate hold, flagged via `checklist.manual_hold` |
| `PENDING REVIEW` | no row at all |

**`REQUIREMENT DUE` is stored as `uncleared`, not `pending`.** `DocumentClearance` reads `uncleared` as "this office has an unresolved obligation" and `pending` as "has not answered yet". An unfinished exit interview is the first; recording it as the second would tell a family nothing is owed when something is. This is why `StudentWithdrawalTest::test_filing_opens_clearance_for_every_withdrawal_office` now expects Guidance on `uncleared` while the other four offices sit at `pending` — filing raises the exit-interview task in the same breath.

**Obligations are derived; the sign-off is an act.** `GuidanceClearance::sync()` places and lifts *requirement-driven* holds by itself — resolving the last case or rendering the last service hour opens the way with nothing else to update — but it never grants clearance. A **manual** hold does not lift itself either; that one is the counselor's to withdraw, on the record. The mockup treated "no blockers" as already Cleared, so most of its roster read cleared with nobody having looked; here silence is Pending Review, matching what `StudentClearance` already says for every office.

**There is no bulk clear — the route does not exist**, and a test asserts that. For an office holding sensitive cases, "clear everyone eligible" is the button that gets pressed without anything being read.

**Exit interview is a `guidance_requirements` row, not its own table** — it shares the "does this learner owe Guidance anything?" query, and *Not Required* is simply the absence of a row rather than a row asserting a negative. `GuidanceClearance::raiseExitInterview()` is called from `StudentRecordController::initiateWithdrawal`. Logging an `Exit interview` session closes the task, since the two are one event recorded from two angles.

**Good Moral endorsement reuses the document module rather than growing a parallel one.** `good_moral` is already clearance-gated on Guidance, so being endorsed *is* the Guidance row being Cleared. A second status alongside it would be two answers to one question with no rule for which wins.

**Policy lives in `mmsc.guidance`, restoring three design-time props the first Blade port hardcoded to "always on":** `require_no_open_case` (obligations gate the sign-off, or are merely advice), `require_exit_interview`, `require_override_reason`, plus `exit_interview_required_for`, `override_reasons`, `case_categories` and `session_types`. The override branch in the confirm dialog is **reachable** now — it is gated on config rather than on a client condition that could never be true, which is what made it dead in the mockup.

Community service appears only where a school intervention actually assigned it; hours are nullable rather than zero-defaulted, so "no hours involved" stays distinct from "none rendered yet", and a requirement cannot be marked complete while hours are owed.

### The Library, and the Accounting ledger it posts into

`Library\{LibraryPortalController,LibraryCirculationController,LibraryAccountabilityController,LibraryMaterialController,LibraryClearanceController,LibrarySyncController}` and `Accounting\ChargeController`, with `App\Support\{LibraryClearance,LibraryCirculation,LibraryPortalPresenter,ChargeLedgerPresenter}` and five tables.

**Third of the seven clearance offices to become real**, after the Class Adviser and Guidance — and the one that finally makes `Student::sf10ReleaseOnHold()` fire. `mmsc.sf10.release_hold_departments` is Accounting plus Library, and until now neither had a writer, so a private school's Art. XIII right to withhold transfer credentials over an unreturned book existed in the code and could never actually trigger. Library also gates **Good Standing**, the one document whose entire meaning is the seven-office sweep.

**THE RULE THE WHOLE MODULE TURNS ON: the Library manages materials, Accounting manages money.** A lost book is two separate facts — the learner owes the school a book (Library) and a peso amount was assessed and may or may not have been paid (Accounting). Collapsing them gives the school a second financial ledger maintained by somebody who does not take payments, and the two disagree within a term. The separation is structural, not a UI convention:

- `library_accountabilities` carries the obligation; `accounting_charges` carries the money, linked one-to-one via `origin`/`origin_id` and no more.
- `LibraryAccountability::isOutstanding()` branches on it. A **non-monetary** item (an unreturned book, an overdue item where the school has adopted no fine) is the Library's to close, because the librarian can see the book back on the shelf. A **monetary** one reads its charge live and is settled only when Accounting receipts or waives it.
- `LibraryAccountabilityController::resolve()` refuses outright once a charge stands, server-side whatever the screen showed. There is **no route anywhere under `role:library`** that reaches `accounting_charge_payments`, and a test asserts it — including that the librarian gets a 403 pointing the ledger's own endpoint at themselves.
- The Library screen has no "Settle fine" button. A monetary item shows Accounting's status read-only, says *"Awaiting Accounting — not the Library's to close"*, and the clearance clears itself the moment the Cashier records the payment. `ChargeController::fresh()` re-syncs `LibraryClearance` on every action, which is the whole "payment recorded → clearance updates" loop in one call rather than a synchronisation job that can fall behind.

**`accounting_charges` is deliberately general-purpose and owned by Accounting**, not a library table with extra steps. It carries an `origin` discriminator so the Canteen — the next office that will need to post a charge — lands in the same ledger. It is the first real piece of an enrolled-student ledger, which the school does not otherwise have (admission payments hang off an *application*, not a `students` row). **Nothing about the balance is stored**: `status()`, `amountPaid()` and `balance()` all derive from the payment rows, because a stored running total is the classic ledger bug — void one receipt and the total disagrees with the paper with nothing to say which is right. Receipts allocate `MR-26-00001` from a series kept apart from admission's `OR-` book, locked the same way, since two tables drawing from one series eventually collide.

**A waiver and a void are different facts.** A waiver says the learner owed it and the school chose not to collect — it names the *authority*, not merely the Cashier who typed it, because it is above the Cashier's own. A void says the assessment was wrong, and is refused once any money has been receipted (the instrument there is a refund, not an erasure). Both settle the charge and so lift the Library's obligation; neither touches the accountability, because the book was still lost and that is not what was waived.

**Every rate in `mmsc.library` ships `null`.** DepEd's private-school fee framework treats library access as a miscellaneous/non-tuition service, and what a school may charge for a lost book is that school's approved policy. MMSC has confirmed no fine schedule, so `overdue_fine_per_day` is unset and a late return raises **nothing** — the book is back and no money is claimed. Set it and the identical event posts a charge instead, with nothing else to change. Same for `lost_processing_fee` and a material with no `replacement_value` on file: declaring it lost still raises the accountability, and no peso figure is invented. `LibraryCirculation` holds the arithmetic and none of the rates, the same split as `AdmissionAssessor` and `WithdrawalCharge`.

**Overdue is not a stored status.** It is `borrowed` plus a due date already past, derived on every read — a stored flag goes wrong at midnight and needs a job to stay true. `LibraryLoan::state()` returns the five-way display state (Borrowed / Overdue / Returned / Lost / Damaged) from four stored values plus that derivation.

**Four displayed clearance states, no extra column** — same shape as Guidance, and `REQUIREMENT DUE` likewise stores `uncleared` rather than `pending` so `DocumentClearance` reads "something is owed" instead of "nobody has answered":

| Displayed | Resolves from |
|---|---|
| `CLEARED` | the row says cleared |
| `REQUIREMENT DUE` | obligations outstanding (row synced to `uncleared`) |
| `LIBRARY HOLD` | row is `uncleared` with **no** obligation behind it — a librarian's deliberate hold, flagged via `checklist.manual_hold` |
| `PENDING REVIEW` | no row at all |

**A borrowing rule is not a clearance rule**, and the two are configured separately (`block_borrowing_when_outstanding` / `max_loans_per_learner` versus `require_no_outstanding_items`) so relaxing one never silently relaxes the other. Note that **issuing a book to a cleared learner legitimately moves them back to Requirement Due** — "no unreturned materials" is the first line of the clearance rule, so that is the policy working, not the sync misfiring.

**The clearance checklist here is derived and not editable**, unlike the Class Adviser's. Each of its three lines is a fact the system checks for itself, and letting a librarian tick "all materials returned" over an outstanding loan would be recording something untrue. The third line is labelled as Accounting's, so the screen says who the librarian is waiting on rather than leaving them hunting for a button that should not exist.

**There is no bulk clear** — the route does not exist, following the precedent Guidance set, and a test asserts it. **Force Clear** is the authorised exception and is only acceptable because of what it records: a reason of real length, an approved reason from `force_clear_reasons`, the bypassed obligations snapshotted onto the clearance row, a warning-level audit entry naming any amount still unsettled, and the accountabilities and their charges **left standing** rather than silently deleted.

The family sees their own library standing through `FamilyPortalPresenter`'s `library` key — what they hold, what is assessed, and Accounting's status — read-only, with a line saying assessments are settled at the Accounting window. Offering a payment button in a portal that cannot take money would be worse than offering none.

**Real-time**: a shared `library.workspace` channel (`library:circulation` / `library:clearance`) rather than a per-librarian one — nothing behind these topics is confidential, unlike Guidance, and a school with two people on the desk wants one current queue between them — plus `accounting.workspace` (`accounting:charges`), which is how the Cashier's queue grows when the Library posts an assessment without anybody walking a slip over.

**Gotcha found building this — `@json()` breaks on a nested bracket in its argument, and `view:cache` will not catch it.** `@json($x ?? ['a' => []])` compiles to `json_encode(, 15, 512)`; the view caches "successfully" and throws a `ParseError` 500 only when actually rendered. Keep the expression a bare variable and put the default in the controller. (Writing `@json()` inside a Blade *comment* compiles too — same trap, one line further along.) This is distinct from, and additional to, the "never put `@json()` in an HTML attribute" rule above.

### The Canteen — a real till, and where its boundary with Accounting actually sits

`Canteen\{CanteenPortalController,CanteenTransactionController,CanteenAccountController,CanteenClearanceController,CanteenSyncController}` and `Accounting\CanteenAdjustmentController`, with `App\Support\{CanteenClearance,CanteenPortalPresenter}` and three tables.

**Fourth of the seven clearance offices to become real**, after the Class Adviser, Guidance and the Library.

**This is an MMSC institutional clearance, not a DepEd one.** DepEd's canteen orders govern canteen operations, food safety and financial accountability; whether an unpaid tab holds a learner's exit clearance is the school's own policy, and every user-facing string says so — the same care the SF10 release hold takes about Art. XIII.

**THE CANTEEN'S BOUNDARY WITH ACCOUNTING IS NOT THE LIBRARY'S, and the difference is deliberate.** A librarian may never record a payment: the Library assesses a lost book once and Accounting collects. The Canteen genuinely operates a counter — it rings up meals and takes cash for them all day — so payments and top-ups *are* canteen transactions, and a till that could not record them would not be a till. What is still withheld is exactly what the Library withholds, relocated:

- **`adjustment` is not a kind the counter may post.** `CanteenTransaction::COUNTER_KINDS` excludes it and the validator enforces the list. It is written only when Accounting approves a request, so a cashier cannot write down the balance they are responsible for collecting.
- **A ticket is voidable on its own day only.** Anything older becomes a correction request Accounting decides — a canteen that can rewrite last week's tape has a tape that proves nothing.
- **Nothing under `role:canteen` settles an escalated charge**, and a test walks the route list asserting no canteen route name contains `approve`, `waive` or `force`, then 403s a canteen user against Accounting's decision endpoint.
- **There is no Force Clear on the sign-off**, unlike the Library. The module spec is explicit that ordinary canteen personnel must not bypass an outstanding balance, so the only road past one is a waiver request — which removes the obligation honestly rather than stepping over it.

**The two offices meet at exactly two points.** `canteen_adjustment_requests` (a `correction` fixing a mis-posted transaction, or a `waiver` writing a balance off) is decided by `Accounting\CanteenAdjustmentController` and lands as a single `adjustment` on the canteen tape, so the correction is visible where the mistake is. And an unpaid balance **escalates** into the shared `accounting_charges` ledger as `origin = 'canteen'` — the second origin that table was built to carry. `ChargeController::reconcileCanteen()` then writes the settlement back as a canteen payment carrying the Accounting reference, idempotent in **both** directions: settled posts the write-back, and a voided receipt voids it again so the balance returns rather than staying quietly closed against money the school no longer has. Neither office can rewrite the other's rows.

**A PREPAID CREDIT IS NOT A DEBT.** `CanteenAccount::outstanding()` floors at zero and `credit()` reports the other side separately, so a family holding ₱300 of unused credit — money the school owes *them* — can never appear on a clearance screen as though they owed something. The Charge Accounts table and the family portal both render credit in a different colour with the word "credit", never as a balance.

**No balance is stored anywhere in this module.** It is summed from the transactions on every read, the same rule the Accounting charge ledger follows: void one mis-rung meal and a stored running total disagrees with the tape. Amounts are always stored **positive** and `CanteenTransaction::direction()` decides which way each kind moves the balance, so a sign slipped into an amount cannot invert a transaction. Note a *refund* increases the balance — the school is holding less of the family's money — which is the one direction people get backwards.

**A charge is a meal served, not a negative collection.** `isCollection()` counts only payments and top-ups toward "Today's Collections"; folding charges in would report the canteen as having collected what it has only lent.

**Four displayed states, no extra column**, same shape as the other three offices, and `BALANCE DUE` likewise stores `uncleared` rather than `pending`:

| Displayed | Resolves from |
|---|---|
| `CANTEEN CLEARED` | the row says cleared |
| `BALANCE DUE` | money outstanding, **or** a request awaiting Accounting |
| `CANTEEN HOLD` | row is `uncleared` with nothing outstanding — a deliberate hold |
| `PENDING REVIEW` | no row at all |

**A pending request is itself a hold**, and it stands even at a zero balance — a correction may be about to *raise* one, and clearing over it would sign off a figure nobody has agreed. For the same reason the counter refuses to post anything further against an account under dispute: the balance the request was raised against would no longer exist by the time Accounting looked at it.

**The hold reason is always specific** — an outstanding balance quotes the peso figure, an unresolved transaction names the request. The spec is explicit that a vague "Canteen problem" is not acceptable, and a test asserts the reason contains the amount and never the word "problem".

**Counter rules and clearance rules are configured separately** (`credit_limit` / `block_borrowing`-style limits versus `require_zero_balance`), so relaxing the school's clearance policy never silently relaxes what the counter will let a learner run up. `credit_limit` ships `null` — MMSC has set none, and a figure invented here would start turning learners away at lunch.

**The dashboard and the clearance screen cannot disagree** — the spec's synchronisation rule, made structural rather than remembered: the Pending count is derived from the same `learners` array the clearance table renders, out of one payload. A test asserts the two agree.

An unpaid tab blocks **Good Standing** (all seven offices) but not Good Moral — the catalog deliberately leaves Canteen out of a conduct certificate — and does **not** put SF10 release on hold, since `mmsc.sf10.release_hold_departments` is Accounting plus Library and a canteen tab is neither a property nor a tuition obligation.

**Real-time**: a shared `canteen.workspace` channel (`canteen:accounts` / `canteen:clearance`), plus `accounting:adjustments` as its own topic alongside `accounting:charges` — a request is not a charge, and a Cashier working the receipt queue should not have it refetched every time a canteen ticket is questioned.

### Enrollment reports — one reporter, two entrances

`App\Support\EnrollmentReporter` builds the four live enrollment datasets for both the Registrar and the School Head; the School Head's existing clearance, withdrawal and academic datasets remain in `SchoolHeadReporter`, shared with the Registrar through a whole-school scope. The Registrar passes `null` for whole-school scope; the School Head passes its `SchoolHeadScope` band, and an unassigned School Head sees the whole school. Both portals fetch report choices and data on demand rather than adding reports to `index()`. The four reports are Enrollment Summary, Section Occupancy, Outstanding Requirements and Admission Pipeline. PDF/print uses the one shared `resources/views/reports/school-head/report.blade.php` template and falls back to its printable page if Chromium is unavailable; Enrollment Summary and Outstanding Requirements also generate Excel workbooks from the same live dataset. Each report preview/generation is audited with its actor and filters.

**Report timestamps use display-time conversion, not the application timezone.** `mmsc.school.timezone` (`MMSC_TIMEZONE`, default `Asia/Manila`) is applied when a report is built, including its on-screen timestamp, PDF/print header and footer, Excel header/footer and workbook properties, audit description, and filename date. `app.timezone` remains UTC: changing it would reinterpret existing stored timestamps rather than merely changing how reports display them. The shared PDF/print template aims to keep a typical Enrollment Summary on one A4 page, with page breaks only between sections and repeated table headers if it grows.

**Every report uses natural grade order and declares its own filters.** `ReportOrdering` orders learners by grade number, then strand, section name and learner last name; use it for each dataset, drill-down and workbook rather than relying on lexicographic grade labels or incidental query order. `EnrollmentReporter` and `SchoolHeadReporter` metadata declare supported filters, and the shared page shell shows only those controls, labels status options for the report, and prints active filters in PDF and Excel. Strand is available only for All grades, Grade 11 or Grade 12. Counted-live timestamps are displayed in PHT; a report's zero values render as dashes in human-facing tables while Excel retains real numeric zeros.

**The Enrollment Summary workbook is the auditable copy.** It always includes all twelve grades regardless of the screen/PDF "Hide empty grades" filter, lists only counted learners (and no LRN or contact details), and uses real numeric cells, cached formulas, and a Checks sheet to reconcile workbook totals against the live report. Keep it generated by `EnrollmentReportExcelExporter` from the shared reporter data; do not make a separate School Head workbook implementation.

**Enrolled means one thing everywhere:** an active-year `students` row whose enrollment status is Temporarily Enrolled or Officially Enrolled and whose student status is Active or Suspended. `Student::scopeCountsAsEnrolled()` is the single definition used by the Registrar dashboard, Enrollment Summary and report drill-downs. Transferred Out, Withdrawn and Dropped / NLPA are not enrolled; they appear separately under **Left this year**, so Enrolled + Left reconciles to every active-year learner row. Applicants are not learners yet, and an `enrollment_candidate` is family intent for next year rather than an enrollment; neither enters the enrolled total. Batch-imported, admission-sourced and legacy learner rows do count.

The Summary breaks the roster into Elementary, Junior High and Senior High using the same band keys as `SchoolHeadScope`, with grade/strand subtotals and a school-wide reconciliation check. Each side of the Enrolled + Left = Registered check comes from independent grouped queries; other checks reconcile the grade table, sex columns, type panel and subtotals. A mismatch is shown inline and in the PDF footer and writes a warning-level audit entry. **Not classified** is a real enrollment-type bucket: `AdmissionEnroller` derives New or Transferee when an application supplies that fact, but imports, legacy rows and manually created learners may have no type. Do not guess or backfill Continuing/Balik-Aral or any other classification from absence.

Every clickable Summary count opens a read-only list fetched from the same scoped query and filters as the cell. The list is deliberately limited to name, student number, grade, section, enrollment status, student status and source; no LRN or contact, clearance or Guidance data. Keep the count and its drill-down as one filter contract. Section Occupancy includes drafts for the Registrar and finalized sections only for the School Head, with the latter's unassigned/draft count called out. Outstanding Requirements lists one row per unverified requirement, including directly attached imported checklists, and never shows money or clearance reasons. Admission Pipeline counts submitted applications—not learners—and is not added to Enrollment Summary.

**Section Occupancy reconciles placements, not just seats.** Its order is grade, strand, section; the section state appears once, separately from the section name. Grade/strand subtotals and totals reconcile capacity, assigned learners, open seats and sex counts. Enrolled learners split into Unassigned, In draft sections and In finalized sections; those three buckets must sum to enrolled learners and assigned + unassigned must match Enrollment Summary. An empty section is flagged Empty rather than merely below the finalize minimum. The unassigned drill-down uses Sectioning's placement reason, and the Registrar's report-only readiness banner names blockers without offering a finalize action.

**Clearance Summary has four mutually exclusive buckets:** Fully cleared; Ready for School Head sign-off (the six preceding offices cleared, final signature absent); On hold (an office explicitly says `uncleared`); and Awaiting offices (no holds, but at least one office has not answered). These reconcile to enrolled learners. Pending is not a hold: a missing/`pending` clearance row means an office has not answered, while `uncleared` is the recorded unresolved obligation. The By Office table lists the six configured preceding offices in configured order and the School Head separately as final signatory; each office's Cleared / On hold / Pending counts reconcile to the same learner total. Reasons are the shareable strings already exposed by the Registrar clearance matrix; counseling notes are never included.

**Academic Completion leads with a section rollup** (adviser, roster, report-card states and adviser sign-off progress), followed by incomplete learners by default. Report-card state is cycle-aware: Not started, Draft, For review, Accepted or Published; a Senior High term later than the real current term is Not yet open. When term dates are unset, the report labels Term 1 as assumed and shows that warning only on Academic Completion. The rollup adds EOSY outcome counts after acceptance; learner rows do not repeat clearance counts or expose marks/averages.

Only the active school year is reported. `students` holds the current-year learner row; reporting a past year requires a different report built from `student_academic_records`, not a selector that would relabel today's roster. No report caches counts or stores a tally. The four Enrollment reports are distinct from the three reports shared with the Registrar; **Exception / Approval remains School Head-only** because it records School Head decisions, not Registrar reporting.

### The School Head — the seventh signature, and the only office that sees across all six

`SchoolHead\{SchoolHeadPortalController,SchoolHeadClearanceController,SchoolHeadEscalationController,SchoolHeadReportController,SchoolHeadSyncController}` plus `Escalations\EscalationRequestController`, with `App\Support\{SchoolHeadClearance,SchoolHeadScope,SchoolHeadPortalPresenter,SchoolHeadReporter,AcademicTerm}` and two tables.

**Fifth and last of the seven clearance offices to become real**, and structurally unlike the other four. Every other office answers *"does this learner owe **us** anything?"* — the Library reads its loans, the Canteen its balance, Guidance its cases. The School Head asks a different question entirely: **have the other six answered yes?** So `SchoolHeadClearance` holds no obligations of its own and derives the whole of its readiness from the six preceding rows.

**THE MODULE ANSWERS FIVE QUESTIONS AND NOTHING ELSE**: who is under my responsibility, who is ready for my signature, who is held and by whom, which exceptions need me, which reports do I need. It never encodes a grade, never records a payment, never issues a book. A School Head console that reproduced every office's workspace is exactly what the spec says not to build, and the "What this office can and cannot do" panel on the Settings screen states the boundary in the UI rather than only in code.

**SIX PRECEDING OFFICES, ALWAYS — AND THE COUNT IS DERIVED.** `SchoolHeadClearance::precedingOffices()` is `mmsc.clearance.departments` minus `mmsc.clearance.final_signatory`, never a second hardcoded list. The mockup this replaced said "4 of 4 cleared" on a screen gated on six, and §13 of the spec is entirely about that class of disagreement; deriving the number is the only way the three screens cannot drift. Every counter reads `n / 6 Cleared`.

**THERE IS NO FORCE CLEAR AND NO BULK SIGN-OFF, AND THE ROUTES DO NOT EXIST** — a test walks the route list asserting no `schoolhead.*` name contains `force`, `bulk`, `clear-all` or `override`. `sign()` re-derives the six offices server-side and refuses regardless of what the body carries. The mockup's "Clear all eligible (N)" button is gone. The authorised road past a stuck office is an **approved exception**, which unblocks *that office* so it can clear its own requirement — the School Head signature itself is never overridden.

**THE SCHOOL HEAD CANNOT CLEAR ANOTHER OFFICE.** No method anywhere writes a department other than `school_head`. Clearance Monitoring is read-only, and the single action it offers against another department is **Remind** — which fires that office's own real-time topic and writes an audit line, and changes no clearance row at all. A School Head who could clear the office instead would never need to send one.

**Four displayed states, no extra column**, the same shape the other offices use:

| Displayed | Resolves from |
|---|---|
| `CLEARED` | the row says cleared, for the cycle currently applicable |
| `READY FOR SIGN-OFF` | all six cleared; nobody has signed yet |
| `OFFICES PENDING` | at least one of the six is not cleared |
| `PENDING REVIEW` | six clear, but the existing signature belongs to a cycle that has passed |

A missing row from any of the six is Pending, never Cleared — which is what makes the counter trustworthy. Each office's own **reason string is carried through verbatim** ("Outstanding canteen balance: ₱250"), because a School Head reading the figure can act on it where "Canteen pending" only tells them to go and ask.

**Term clearance without a term column on `student_clearances`.** Senior High goes through clearance **three times a school year** — one round per term (spec §5). Adding a term dimension to `student_clearances` would have made every existing sign-off from six other offices ambiguous and forced Elementary and JHS — which run one cycle a year — to carry a discriminator for nothing. Instead the cycle rides in the generic `checklist` JSON on the School Head's own row (`checklist.cycle`), the same slot the Class Adviser's tickboxes, Guidance's manual-hold flag and the Library's bypass snapshot use. `state()` compares it to the learner's live cycle: a Grade 11 learner cleared for Term 1 reads `PENDING REVIEW` once the school moves into Term 2, and a Grade 8 learner is untouched by the term turning over. **Known limit:** the other six offices remain per-year, so an SHS term clearance is only genuinely per-term at the seventh signature. If the school later wants all seven per-term, that is a real schema change, not a config flip.

**Grade-level responsibility is assigned, not assumed.** `school_head_assignments` (a scope key from `mmsc.school_head.scopes` — `elementary`/`jhs`/`shs`) lets a school run separate principals per level, and `SchoolHeadScope` is the single authorisation point every endpoint goes through, 404ing rather than 403ing so an SHS principal cannot discover whether a Grade 3 learner exists. **Absence means everything, not nothing** — the one place in this codebase where an empty set reads permissively, and deliberately the opposite of the `student_clearances` rule. The two are different questions: silence on a *sign-off* is somebody not having looked and must never read as approval; silence on a *scope assignment* is a school with one Principal that has never configured anything, and locking them out of their own portal over it would be a fault, not a safeguard. Nothing is granted by the permissive default that the role does not already carry. Scopes are stored as the band key, not expanded into grade rows, so adding a grade to a band is a config change rather than a data migration.

**`clearance_escalations` is a request channel, and AN APPROVAL AUTHORISES RATHER THAN EXECUTES.** Approving a library fine waiver does **not** waive the charge — Accounting still does that, because Accounting handles money. Approving a sanction lift does not clear Guidance. What approval does is put the authorisation, with a reason of real length, permanently on the record so the responsible department can complete its own clearance and cite the reference. The alternative — a School Head button reaching into the Library's accountabilities and Accounting's ledger — would undo every departmental boundary the rest of this system enforces, and would put the school's most senior signature on figures nobody in that office had checked. A test asserts the Library's row is untouched by an approval.

- **An office may only raise its own kinds.** `mmsc.school_head.escalation_kinds` names the department behind every kind and the endpoint refuses anything else, so the Library cannot ask for a tuition arrangement — a decision about money it does not handle, dressed up as a request.
- **One open request per learner per kind**, or a department that hears nothing back files the same waiver four times and the School Head reads the same hardship letter four times, which is how a real one stops being read.
- **`approved` and `applied` are different states.** `acted_at` is set explicitly by the raising office (`POST /escalations/{escalation}/applied`), never inferred, because the gap between them is a learner still held by a decision that would have released them — the queue shows it as *Awaiting the office to apply it*. Reopening is refused once an authorisation has been used: that is a fresh request, not an undo.
- **The override rule is fully recorded** — user, School Head, timestamp, learner, department, amount, decision, reason and reference, plus a `decision_snapshot` of the obligation as it stood, because a balance read back months later will have moved. Every decision writes a warning-level `AuditLog` under `clearance` (not a `school_head` subject of its own — the Registrar and the Board read that log, and filing it under a subject only this office uses would hide it from exactly the people the rule exists to inform).
- Attachments land on the **private** disk and are readable by the School Head and by the raising office only. The spec requires the evidence be readable before approving, and these carry a family's circumstances.

**Withdrawals now route through the School Head.** `mmsc.withdrawal.clearance_offices` gained `school_head` as the last entry, matching the spec's chain (Registrar files → Accounting → Canteen → Guidance → Library → Class Adviser → School Head → Registrar finalizes). The School Head's signature clears the School Head office and nothing else; **the Registrar still completes the case it opened**, which is what `StudentRecordController::completeWithdrawal` has always done.

**Eight reports, as real PDFs: four clearance / School Head reports plus four enrollment reports.** The clearance reports are Clearance Summary, Withdrawal / Transfer, Exception / Approval and Academic Completion; the enrollment reports are Enrollment Summary, Section Occupancy, Outstanding Requirements and Admission Pipeline. The mockup's five-item overlapping menu is gone; the grouped picker keeps the eight reports readable. Rendered through headless Chromium via `PdfRenderer` (the same stack as the admission E-Application sheet, for the same reason: the layout is CSS that dompdf and mPDF do not support), with `resources/views/reports/school-head/report.blade.php` as one standalone shared template — no `<x-layout>`, no Vite, no Tailwind, since the site stylesheet's reset and dark mode fight a millimetre-sized print layout. A4 portrait, landscape for the wide reports. When Chromium is unavailable the download route returns the **printable page** URL instead of failing, and that page does not auto-open the print dialog (a native dialog renders its own preview; firing `window.print()` on load stacks two). The Registrar reuses the same template and three of the clearance datasets; Exception / Approval remains School Head-only. **Render deployment requirement:** this repository's Dockerfile builds assets in Node but its final PHP/Apache image does not include Node, Playwright or Chromium. To enable PDF download on Render, add a compatible Node runtime, the Playwright package and its Chromium browser plus Linux shared libraries to the final runtime image (or provide a separate PDF-rendering service); no deployment change is made by this report work. The printable route remains the fallback.

**A REPORT WITH NOTHING IN IT IS SAID, NOT DRAWN.** Every dataset carries `empty` and an `empty_message` naming what is missing and which office produces it, and the PDF endpoint returns a 422 with that message rather than a document of headers over an empty table — which looks like a broken export and would reasonably be filed as a bug. The Academic Completion report carries **completion status only, never a mark and never a quarter**; a test asserts the general average appears nowhere in it.

**Real-time**: a shared `school-head.workspace` channel (`school-head:clearance` / `school-head:escalations`) — shared rather than per-holder because three principals each filter the *payload* by grade level and the signal itself carries nothing to scope. Every other office's clearance `fresh()` now also fires `SCHOOL_HEAD_CLEARANCE`, which is what makes the spec's "if Library clears a learner, the School Head Dashboard reflects it immediately" real rather than something a maintainer remembers. The dashboard, Clearance Monitoring and School Head Clearance are one payload out of one presenter, so they cannot disagree; a test asserts the counters and the rows agree.

### The Super Administrator — infrastructure, not a twelfth department

`SuperAdmin\{SuperAdminPortalController,SuperAdminSyncController,BackupController,RolloverRecoveryController,SecurityPolicyController,SecurityIncidentController}`,
with `App\Support\{SuperAdminPresenter,BackupService,SecurityPolicy}`, five tables
(`system_backups`, `rollover_runs`, `security_policies`, `security_incidents`,
`security_incident_events`) and two columns on `users` (`failed_login_attempts`,
`last_failed_login_at`).

**THIS PORTAL OWNS THE SYSTEM; THE ADMINISTRATOR PORTAL OWNS THE SCHOOL.** Admin
is already governance rather than a department — accounts, roles, school
configuration, security reporting, the audit trail. What had no home was the
layer beneath it: is the database backed up, can it be restored, what are the
sign-in rules, and what happens when something goes wrong. Seven screens, every
one of them infrastructure. It creates no account, edits no permission and
configures no school — it **links across** to the Administrator portal for all
three, from the sidebar and the header, because one matrix with two editors is
one matrix with two answers.

A test walks the `superadmin.*` route names and URIs asserting none carries a
department operation — no grade, promotion, enrollment, clearance, assessment,
payment, section or report card.

**THE STATUS BANNER IS DERIVED, WHICH IS THE WHOLE REASON IT REPLACED THE
MOCKUP'S.** The old screen said *"All systems normal"* as a static string; it
would have said it during an outage. `SuperAdminPresenter::overview()` takes the
**worst** of every component the page shows — each `SystemHealth` check plus the
count of unresolved incidents — so the headline and the detail below it are one
fact at two grains and cannot disagree. A test asserts the banner is never better
than the worst check beneath it, and that an open incident alone pulls it off
healthy.

**Database backups are the core reason this portal exists, and the module's first
duty is to never claim one happened.** `BackupService::capability()` checks for
`pg_dump` on the host's PATH and reports honestly when it is absent — the same
shape as `PdfRenderer` returning null without Chromium — so the screen says
*"pg_dump is not on this host's PATH … and this screen starts working with no
other change"* rather than offering a button that fails. Three rules follow:

- **A failed attempt is still recorded.** `run()` always writes a row, including
  on failure with its error. A run that leaves no trace is how a broken schedule
  goes unnoticed for a term.
- **The row is not the evidence — the file is.** `SystemBackup::fileExists()` is
  read live on every render, so a snapshot whose file has been deleted reads FAIL
  and is not offered as restorable however the status column reads.
- **No backup at all reads UNKNOWN, never green.** A green "backed up" on a
  school with no backup is the most dangerous line this page could print.
  `SystemHealth::backup()` was rewritten to read `system_backups` for exactly
  that; before it, the check asserted a fact nobody had measured.

**A restore is the most consequential act in the application, and its audit entry
is written *before* it runs.** A successful restore takes the database back past
its own record, so writing the entry afterwards would erase the evidence of the
act. It demands a written reason of real length plus an explicit acknowledgement,
and the dialog names the consequence in the school's own terms — grades encoded,
receipts issued, clearances signed, learners enrolled — rather than "recent
changes may be lost", which reads as though it might be nothing.

**Security policy — three settings enforce, one only reports, and the screen says
which.** `App\Support\SecurityPolicy` is a cached reader over `security_policies`
with `config` as the fallback, the same split `SchoolCalendar` and
`SchoolGovernance` follow: a school that has configured nothing behaves exactly
as it did before the table existed. Where each one actually bites:

| Setting | Enforced by |
|---|---|
| Failed sign-in lockout | `AuthController::recordFailedAttempt()` — counts on `users.failed_login_attempts` and flips `status` to `Locked` on reaching the threshold; an Administrator unlocks it from the Admin portal. Cleared on any successful sign-in |
| Session timeout | `SchoolSettingsServiceProvider` folds it into `config('session.lifetime')` at boot — the same trick that made the active school year Settings-driven without touching a hundred call sites |
| Password rules | `SecurityPolicy::passwordRules()` / `passwordHint()`, read wherever a password is set or changed |
| Two-factor for privileged roles | `App\Support\TwoFactor` + `EnsureTwoFactorSatisfied` — a real TOTP challenge; see "Two-factor authentication" below |

**A blank lockout threshold means no lockout, not zero**, and it ships blank —
inventing a number would start locking staff out under a policy nobody chose.
The two-factor row read `enforced => false` for the whole life of this portal,
with the screen saying in as many words that there was no challenge behind it;
that was the honest thing to print while it was true, because a control that is
trusted and does nothing is worse than no control at all. A real challenge now
stands behind it and the row reads enforced. **Enforcement still ships off** —
see below for why that default is load-bearing. The Administrator portal's
Security screen counts who is out of compliance; this portal sets the intent and
shows the same list beside it.

**Security incidents get their own store, and that is a stated exception to the
one-audit-trail rule.** Every other module writes to `AuditLog` and reads it back
filtered — Security Logs here is exactly that, a filter over the one append-only
trail scoped to infrastructure and access events, with nothing anywhere able to
delete a row. An incident is different in kind, and three properties none of
which `audit_logs` can carry are why:

- **It has a lifecycle.** Open → Investigating → Contained → Resolved → Closed,
  each move carrying a note. An audit entry is a fact at an instant and is never
  revisited.
- **It carries a decision with consequences outside this system.** The
  Philippines' Data Privacy Act obliges a personal-data controller to assess a
  breach and, where notifiable, report it to the National Privacy Commission and
  to the people affected — on a clock measured from *discovery*. That needs
  `discovered_at` as a field distinct from when somebody typed it in, a
  `notifiable` decision with its reasoning, and a reporting status.
- **Its history is evidence.** `security_incident_events` is append-only and
  nothing overwrites it, because when each thing was known is precisely what a
  school would have to show.

Folding this into `audit_logs` would mean either a mutable audit entry or five
tacked-on nullable columns nothing else uses. The two stay linked in the other
direction: every incident decision **also** writes an `AuditLog` entry, so the
one trail still records that the decision happened, and the Administrator — who
reads that trail unfiltered — still sees it.

**A SECURITY ALERT IS NOT AUTOMATICALLY A BREACH, AND NOTHING HERE REPORTS
ANYTHING TO ANYBODY.** `notifiable` is **nullable** — *Not yet assessed* is a real
state and the default, distinct from a "no". Both answers demand written
reasoning of real length, because *"we looked and concluded it is not
notifiable"* is a position the school may have to defend, and an unreasoned no is
indistinguishable from nobody having looked. Concluding it **is** notifiable is
audited at warning and tells the Super Administrator, in as many words, that the
Data Protection Officer files it through the regulator's own channel — this
system does not. Reporting status is recorded by a person afterwards, and cannot
be set before the assessment it follows from.

**Severity reuses the existing INFO / WARNING / CRITICAL scale**, never a new one,
so an incident and an audit entry mean the same thing by the same word. And
**CRITICAL escalates nothing by itself** — no auto-notification, no automatic
status change, no report filed. A test logs a critical incident and asserts it
sits at Open, unassessed and unreported.

**Two things from the brief were deliberately not built.** Geo-blocking and
IP-restricting the Cashier are controls this application cannot enforce — it has
no request-level network policy layer — and shipping either as a toggle would put
a switch on a screen that changes nothing, which is the same failure as the
mockup's uptime figure. The Integrations screen went with the fixtures for the
same reason: this system integrates with nothing.

**Page load follows the established rule** — `index()` seeds the Overview only,
every other screen is fetched on first open behind `<x-panel-loader>`, tracked
per source, driven from `init()` and a `$watch` rather than `x-effect`. The view
uses the safe `x-data="superAdminData()"` factory form rather than the
inline-attribute style, so neither the `@json()` nor the bare-quote gotcha
applies to it.

### Two-factor authentication — the one control that was reported and not enforced

`App\Support\TwoFactor`, `App\Http\Middleware\EnsureTwoFactorSatisfied`,
`Auth\TwoFactorController`, and three columns on `users`
(`two_factor_secret`, `two_factor_confirmed_at`, `two_factor_recovery_codes`).

**`users.mfa_enabled` IS GONE, AND THAT IS THE POINT.** It was a boolean somebody
set. Nothing anywhere challenged for a second factor, so an account marked `true`
was exactly as reachable with a password alone as one marked `false` — while the
Administrator's Security panel and the Super Administrator's policy screen both
counted it as though it meant something. The Super Admin portal was at least
honest about it (`enforced => false`, with a note saying there was no mechanism);
the Admin panel was not. There is a real TOTP challenge behind it now, and
whether an account holds a second factor is `two_factor_confirmed_at !== null`
and nothing else — a stored boolean beside that timestamp would be two answers to
one question with no rule for which wins, which is the same reason no balance,
clearance state or overdue flag is stored anywhere in this system either.

**TWO POLICY QUESTIONS, DELIBERATELY KEPT APART.** Whether the school enforces a
second factor at all is the Super Administrator's switch
(`SecurityPolicy::requiresTwoFactorForPrivileged()`); *who* it applies to is
`mmsc.security.two_factor_roles`. The Administrator's attention panel reads that
same list rather than keeping a second copy, so the panel and the middleware
cannot disagree about who is covered.

**THREE TIERS, AND THE THIRD IS A RULE RATHER THAN A DEFAULT.** Enrolling is open
to *every* account — `/setup-2fa` is reachable by anybody signed in, and all
eleven portals offer it from the account menu. What differs is who is **made** to:

| Tier | Roles | Meaning |
|---|---|---|
| `required` | Super Admin, Admin, Registrar, Accounting, School Head, Guidance, Class Adviser | Confined to enrollment once enforcement is on |
| `optional` | Canteen, Library | May enrol, never compelled |
| `never_required` | Student, Parent | **Cannot** be compelled, whatever any list says |

The required tier is every office that can move a learner's record, take money,
decide a clearance or write a grade. The Canteen and the Library run *counters*:
a lost phone at the lunch queue stops the queue, and neither holds academic or
financial records the offices above do not already hold. A school that decides
otherwise moves the role up a list and nothing in code assumes it — but a second
factor imposed on somebody with nothing sensitive to protect is the control
everybody learns to work around, which is why this is three lists rather than one
flag.

**FAMILY ACCOUNTS ARE NEVER COMPELLED, AND THAT IS ENFORCED IN CODE RATHER THAN
LEFT TO THE LISTS BEING DISJOINT.** `TwoFactor::required()` refuses a
`never_required` role whatever the required list holds, so widening that list by
hand — or a future migration seeding it — cannot lock a family out. A learner is
a child; a guardian may share one phone between several of them, may not own a
smartphone, and has no office to walk into when they are locked out at 9pm on the
night a report card is published. Compelling a second factor there protects
nothing the school holds — its records live behind staff accounts — it only locks
families out of their own child's information. Same shape as the Administrator
never being grantable grades, promotion or rollover: a statement about the nature
of the thing, not a default somebody can edit past. A test widens the required
list to include both family roles and asserts neither is compelled.

**Every portal offers it, and that is what makes "available" true.** Before the
shared `<x-two-factor-menu-item>` only two portals linked to enrollment at all —
everybody else would have had to know the URL, which is not availability. One
component in eleven user menus rather than eleven copies, the same reasoning
behind `correction-modal` being shared: the moment each screen writes its own
version they start disagreeing about what the policy is. It says one thing at a
time — *On for your account*, *Required for your role*, or *Add an extra sign-in
step* — and never tells a family account it is required, because it never is.

**An already-enrolled account visiting voluntarily is not dead-ended.** `setup()`
distinguishes the two ways in: an account the gate is actually holding
(enforcement on, session unverified) goes to the challenge, which deliberately
has no way out but signing in or signing out. Somebody who simply clicked
"Two-factor" in their own menu is not being challenged at all, and bouncing them
to a screen demanding a code punishes them for checking — they get a status
screen with their recovery-code count and a way back to their portal.


**ENFORCEMENT SHIPS OFF, AND THAT DEFAULT IS LOAD-BEARING.** `require_2fa_for_privileged`
defaulted to `true` for as long as the setting only reported, where it cost
nothing. Left that way once a real challenge stood behind it, a school that had
never opened the Security Policy screen would find every privileged account
confined to an enrollment screen nobody warned them about — quite possibly on the
morning of enrollment week. That is exactly the failure the "config is the
default, a row is an override" rule exists to prevent everywhere else here, so
the default is now `false` and a test pins it. Turning it on is one deliberate
switch, made by somebody who can then tell the staff it is coming. **The test
suite caught this**: every privileged-role test in the codebase started failing
the moment the middleware went in.

**SWITCHING IT ON IS GATED ON A ROLLOUT ORDER, NOT A BARE TOGGLE — because the
flip is the dangerous moment, not the setting.** From the instant enforcement is
on, every privileged account without a second factor is confined to the
enrollment screen on its next request: the Cashier with a parent at the window,
the Registrar part-way through an enrollment batch. Done with no warning, that is
a control the school switches back off by lunchtime, and rightly.

So `SecurityPolicyController::assertTwoFactorRolloutReady()` asks the one
question a runbook cannot — is anybody actually enrolled yet?

- **Refused outright** while the Super Administrator and Administrator accounts
  are not themselves enrolled. They are the only accounts that can turn it back
  off and the ones who would have to fix a botched rollout; an Administrator
  locked out of the Administrator portal by a control nobody has walked through
  has nobody left to ask. This one is not advice.
- **Named and acknowledged** for anybody else still unenrolled. The refusal
  lists them by name rather than counting them — "1 account affected" is not
  something anybody can act on — says they will be sent to the enrollment
  screen, and asks for an explicit confirmation. Refusing outright here would
  make a legitimate rollout impossible, since some staff genuinely do enroll on
  the day, so it is a recorded decision instead, audited at warning.
- **Switching it back off is never gated.** Backing out of a bad rollout must
  not itself require a rollout.

The same checklist is rendered beside the toggle, with the enrolled count
**derived live** from who actually holds a second factor — so it cannot go stale
the way a written checklist does, and step one is checked rather than trusted.
The two steps only a person can know (the staff have been told; it is not
enrollment week) report as *unknown* rather than as a tick nobody earned. The
panel also carries the self-enrollment link, because "enroll first" would
otherwise mean "type a URL": `/setup-2fa` is reachable voluntarily by any
account, whether or not enforcement is on.

The full procedure, including how to back out when nobody can sign in at all,
is in **`docs/RUNBOOK.md`** — the durable copy, since none of it should depend on
being remembered from the conversation that built it.

**A screen that describes a control as doing nothing has to change when it starts
doing something.** The Security Policy banner read *"Three of these enforce. One
only reports"* and the enforcement row said in as many words that there was no
challenge behind the toggle. Both were the honest thing to print while true, and
both were still on screen after the presenter had been updated — caught by eye in
a browser, not by the tests. A test now asserts those exact phrases are gone from
the rendered page, so the honesty is pinned in *both* directions rather than only
against overclaiming.
**THE GATE RUNS BEFORE ANY ROLE OR SCOPE DECISION IS REACHED.** It sits on the
whole `web` group, exactly like `EnsurePasswordChanged`, so it runs ahead of the
`role:` middleware and therefore ahead of every `AdminScope` check inside a
controller. The whole premise of a second factor is that the first is no longer
sufficient; a gate that ran *after* the authorization it protects would be
decoration. Being on the group also means it covers the JSON endpoints the
portals call, not just pages somebody can click to — a JSON caller gets a **423**
with a redirect target, the same shape the first-login gate uses — and a portal
added next year inherits it rather than having to remember it.

**ONE GATE AT A TIME, IN THE ORDER THE ACCOUNT WAS CREATED.** `EnsurePasswordChanged`
runs first and this one stands down while its flag is set. A staff member holding
an emailed temporary password has not chosen their *first* factor yet, and asking
them to set a second one on top of a credential that travelled through an inbox
in plain text gets the sequence backwards.

**Enrolling is not the same as being challenged**, and both states confine the
session: an account that has never enrolled goes to `/setup-2fa`, one that has
goes to `/verify-2fa`. Signing out works from behind either, because a screen
somebody cannot leave is not a security control. Turning somebody *else's* second
factor off is an account action and belongs in the Administrator portal beside
unlocking and re-inviting — putting it here would be a self-service path around
the control.

**Recovery codes are shown exactly once, and getting that right needed two
fixes.** Eight single-use codes are issued at enrollment; spending one is audited
at **warning**, because somebody using one has either lost their phone or is
working from a printed sheet they should not have. Both bugs were found in a
browser rather than by the tests, and both would have shipped silently:

- The codes were generated, flashed, and then **never displayed** — `setup()`
  redirected an already-enrolled account to the challenge before it could render
  them. The person ends up enrolled, believing they hold a way back in from a
  lost phone, and holding nothing. So the flashed codes are pulled *before* the
  enrolled check.
- Fixing that exposed the next one: the stale-secret regeneration then ran for a
  just-enrolled account and **rotated the secret out from under the authenticator
  it had been paired with seconds earlier**, locking the person out on the very
  next screen. It is now skipped entirely for an enrolled account.

Both have regression tests. An *unconfirmed* secret is still replaced on every
visit — that is an abandoned setup screen rather than a second factor, and one
glimpsed over a shoulder must not still be good a fortnight later.

**The secret and the recovery codes are `encrypted` casts and are in `$hidden`.**
A database dump carrying second-factor secrets in the clear hands over the second
factor along with the first, which would leave the control looking enforced while
being worth nothing.

`pragmarx/google2fa` for the codes and `bacon/bacon-qr-code` for the QR, which is
inlined as SVG rather than served from a URL — for the same reason the
password-reset email inlines its logo, and because a QR fetched over the network
is one more place the secret can be cached or logged. No SMS (a school cannot
carry the cost, and SIM-swap makes it the weakest option) and no third-party
verification service, the same reasoning that kept geo-blocking and Cashier
IP-restriction out of the Super Admin portal.

### Login throttling — the case account lockout cannot see

**LOCKOUT AND RATE LIMITING ANSWER TWO DIFFERENT QUESTIONS, WHICH IS WHY BOTH
EXIST.** The lockout in `AuthController::recordFailedAttempt()` protects **one
account** against repeated guesses. It does nothing whatever against **one
password tried across two hundred accounts**: every account sees a single
failure, not one of them ever approaches its threshold, and the whole attempt is
invisible to that control. A test seeds thirty accounts, sprays one password
across them, asserts that **not a single account is locked**, and then asserts
the address is stopped anyway.

Two limiters, configured together in `mmsc.security.login_rate_limit` and
enforced in `AuthController::login()` before the credentials are even read:

| Limiter | Key | Catches |
|---|---|---|
| Per account | `login:{email}|{ip}` | repeated guesses at one person's password |
| Per address | `login-source:{ip}` | one password walked down a staff list |

**BOTH COUNT FAILURES ONLY.** Laravel's stock `throttle` middleware counts every
request to the route, which would lock out a computer lab of forty learners
signing in at once, every morning — and a security control that punishes ordinary
use is one a school switches off within a week. A test signs forty accounts in
successfully in a row and asserts nothing trips.

**A success clears the per-account limiter and deliberately not the per-address
one.** One success is not evidence that the address is not also spraying, and
clearing both would let an attacker who happens to hold a single valid account
reset the spray limiter at will.

**A null limit switches that limiter off rather than refusing everybody** — the
same "blank means no rule" convention the lockout threshold already follows, and
the opposite of a zero.

The failure message never changes with the count. Telling somebody "3 of 5" hands
an attacker a progress bar, which is the same reasoning that keeps the attempt
count off the lockout message and the code count off the two-factor challenge.
A wrong password and an unknown account fail **identically**, and a test asserts
the two strings are the same one — the reset flow has always been careful about
this, and login is now held to it explicitly.

`session()->regenerate()` on a successful sign-in was already there and is now
pinned by a test: Laravel does not do it inside `Auth::attempt()`, it is on the
application, and a hand-rolled login flow — this one resolves a student number to
an address before authenticating — is exactly where that default gets silently
skipped.

### Backups at rest — one file that holds everything

`App\Support\BackupCipher`, read by `BackupService`.

**A BACKUP FILE IS THE SINGLE LARGEST CONCENTRATION OF PERSONAL DATA THE SCHOOL
HOLDS.** Every other sensitive artifact here is one thing about one person — a
PSA birth certificate, a guardian's mobile number, a counseling note — and each
sits on the private disk readable by the one office with a reason to read it. A
dump is all of them at once with none of that separation left, which makes it the
one artifact where the storage location alone is not a good enough answer.

**The decision, and its cost stated rather than buried.** The dump is encrypted
by this application before it lands, with a key derived from `APP_KEY` via HKDF
under its own purpose label (so the backup key and the key Laravel encrypts
sessions and cookies with are different keys — one being compromised does not
hand over the other). The alternative — relying on an encrypted volume or bucket
— is perfectly defensible where such a destination exists, and MMSC has none:
backups land on the same local private disk as everything else, so "the
destination is encrypted" would have meant "nothing is". The cost is real:
**a school that loses `APP_KEY` loses its backups with it.**
`mmsc.backup.encrypt` turns it off for a deployment that has genuinely solved
this at the storage layer.

**Streamed, not read-then-encrypted.** `Crypt::encryptString(file_get_contents(...))`
is shorter and holds the whole database in memory twice. A school's dump is small
today and will not stay that way, and a backup that starts failing on a memory
limit fails exactly when the database has grown enough for it to matter most.

**AES-256-GCM over 1 MiB chunks — the standard STREAM shape, not an invention.**
Three properties, each bought by something specific in the frame: a modified
chunk fails (GCM authenticates it), a reordered chunk fails (the counter is bound
in as additional authenticated data), and — the one that matters most here —
**a truncated file fails**, because the last chunk is flagged as final in its own
AAD. A dump cut short is the classic way a half-written backup looks complete, and
restoring one leaves the school with part of its database and nothing to say which
part. That is the single failure in this module that would look like success, and
it has its own test.

**A restore is atomic or it does not happen.** `psql` gained
`--single-transaction` **and** `--variable=ON_ERROR_STOP=1`. The second is the
half people leave off, and it is what makes the first work at all: without it
psql continues past errors and the transaction always reaches a successful
COMMIT no matter what failed inside it, leaving a database that is neither what
it was before nor what the snapshot held. This is the other half of the
discipline that writes the restore's audit entry *before* the restore runs — the
record survives a bad outcome, and there is now no ambiguous middle state left
for it to describe. `BackupService::restoreCommand()` is public and pure so the
flags can be asserted directly; a test that grepped the file for a string would
pass just as happily against a comment mentioning one.

The plaintext dump exists on the private disk only for the length of the
encryption pass and is deleted the moment the ciphertext lands, including when
the encryption pass is what failed — an unencrypted dump left behind because
encryption errored is the one outcome worse than no backup at all. A restore
decrypts to a temp file that never outlives the restore, and **reads the file's
own header** rather than a column to decide whether to decrypt, so a snapshot
taken while encryption was on still restores after somebody switches it off.

### Forced HTTPS

`AppServiceProvider::boot()` calls `URL::forceScheme('https')` in production, or
whenever `app.force_https` is set for a staging deployment that does not report
itself as production. The Super Administrator's System Information screen already
reported the TLS certificate and its expiry, but that describes the connection a
browser happened to make — not whether this application insists on one. The gap
it closes is specific: behind a reverse proxy that terminates TLS, the
application sees a plain HTTP request and will happily write `http://` into every
link, form action and password-reset email it generates. One misconfigured proxy
header is then the difference between a portal that is encrypted and one that
merely looks it. Left off locally on purpose — `php artisan serve` has no
certificate, and forcing the scheme there breaks every asset on the page.
### The school calendar and announcements — one table each, not seven

`App\Models\{SchoolCalendarDate,Announcement}`, `App\Support\SchoolCalendarExporter`,
and the expansion of the table that was already there.

**THERE WERE THREE CALENDARS AND FOUR ANNOUNCEMENT SCREENS, AND ONLY ONE OF THE
SEVEN WAS REAL.** `school_calendar_dates` existed and was load-bearing — the
Registrar maintains it from a panel inside the admission onsite modal, and
`OnsiteScheduler` reads it to skip blackout days. Beside it sat `$calEvents`, a
decorative array in the Announcements tab that was never persisted, and the
public site's hardcoded Key Dates table. Announcements were fixtures four times
over: the Registrar's tab carried invented learner names, the Adviser's rendered
an honest empty state because there was nothing to read, and the Student and
Parent portals each hardcoded six notices with fabricated authors and dates — a
family could read a notice nobody wrote.

So this **expands the one real table and adds one announcements table**. Building
a second calendar would have been the `$calEvents` bug a second time. Every
consuming surface — the Registrar's own compose/manage screen, the six other
staff portals' dashboards, the Student and Parent portals, and the public
website — reads from these same two tables through one shared support class
rather than assembling its own view of them; see "Distribution" below.

**THE REGRESSION THIS ALMOST CAUSED, AND THE RULE THAT PREVENTS IT.**
`OnsiteScheduler::blackouts()` read the whole table with `->pluck('date')`,
which was correct while it held nothing but holidays and Registrar closures.
Expanding it to the school's real calendar — examinations, graduation, the first
day of term, enrollment periods — would have made an admission appointment
unschedulable on every one of those days, with nothing on any screen saying why.
`SchoolCalendarDate::BLOCKING_TYPES` is what the scheduler reads now: **the
office is shut on a holiday and open on an exam day**, and enrollment periods are
when it is busiest. A test pins each direction.

**Three schema changes, each forced by something the old shape could not say:**

- **`date` lost its unique index.** A school genuinely has two things on one day
  — a holiday for everybody and an examination for Senior High. The constraint
  made the second unsavable.
- **`ends_on`**, so a range is one row. An enrollment period is a single fact
  with two ends, and the exporter has to shade every day in it rather than only
  the first.
- **`grade_band`**, `null` meaning every band — the same most-specific-wins
  shape `DocumentRequirement` uses, and the same nullable-means-universal
  default. A national holiday should not need three rows because nobody thought
  to mark it as applying to all.

**THE TAXONOMY CAME OUT OF THE SCHOOL'S OWN TEMPLATE, NOT OUT OF THE UI.** Three
different category lists existed across the compose screen, the dashboard widget
and `resources/report/School Calendar.docx`. The document won, because it is the
deliverable: Holiday, School Holiday, Examination Day, Enrollment Period,
Graduation, First Day of Term. `SchoolCalendarDate::TYPE_FILLS` carries the six
hex fills **read out of that file's colour key** rather than picked here, so the
portal legend, the exported document and the school's existing printed calendars
cannot drift into three different greens. `registrar_closure` is a seventh,
deliberately internal type: it exists to block an appointment slot, and is
excluded from the handed-out document because a family reading a school calendar
has no use for it.

**ANNOUNCEMENTS DELIBERATELY KEEP THEIR OWN SMALL VOCABULARY — A DECISION
REVERSED MID-BUILD.** An earlier pass shared one enum between the calendar's six
categories and the compose screen, on the reasoning that "Deadline" should mean
the same thing on both. Seeing the actual compose UI next to the resolved
calendar taxonomy overturned that: the calendar's six are a **day-shading**
vocabulary, sized so a school year's grid has a distinct colour per kind of day.
The compose screen's five (`Announcement::categories()`: Enrollment, Deadline,
School Event, Holiday, General) are a **notice-browsing** vocabulary, and
`General` is the case that cannot cross over — a topic-less reminder with no
date has no cell to shade. Forcing the two together means either the calendar
gets a meaningless "General" colour, or announcements lose "General" and have
nowhere to put something like "Reminder on incomplete records."

The two stay connected the way the spec always intended, just not by sharing an
enum: composing a notice **never** writes a calendar entry — a test asserts the
calendar stays empty after one is filed — but an announcement *may* optionally
point at one (`school_calendar_date_id`), because "Deadline: PEAC voucher list
submission" genuinely wants to be both. Deleting the linked calendar entry
detaches the notice rather than deleting it (`nullOnDelete`) — the two are
linked, never one derived from the other.

**Announcement status is derived, never stored** — Draft / Scheduled / Published
/ Expired computed from `publish_on` and `show_until` against today, the same
rule `EnrollmentPeriod` follows for its windows and the same reason: a stored
status is wrong the morning a window turns over and needs a job whose only
purpose is to fix a fact the dates already carry. A test asserts no `status`
column exists to drift. **A draft reaches nobody whatever its visibility says**,
which is what makes saving without publishing safe.

**Visibility is a set, not a place** — `website`, `family`, `staff`, any
combination on one row. Storing three copies is precisely how the four fixtures
came to disagree. The message is markdown through `Str::markdown()` with
`html_input: escape`: `league/commonmark` was already a dependency, so the
bold/italic/bullet subset the compose screen offers needed nothing new, and a
notice typed by a person and rendered to everybody is not somewhere to trust raw
HTML. Attachments go to the **public** disk, deliberately unlike admission
documents — an announcement attachment is meant to be read by whoever it is
published to, and does not belong on the same storage as a PSA birth certificate.

**THE WORD CALENDAR IS GENERATED, NOT FILLED — AND THAT IS A DEVIATION WORTH
STATING.** `Sf1Exporter`, `Sf5Exporter` and `MasterListExporter` all load a real
workbook and write into its cells, because there the form's exact layout *is* the
document. `resources/report/School Calendar.docx` is a different kind of
artifact: it ships with **no fill points at all** — no placeholders, no named
slots — and carries two sample month grids as an illustration of the intended
shape rather than the shape itself. A school year spans eleven or twelve months,
and a day-of-week grid's cell count and starting weekday change every month, so
those grids cannot be filled; they have to be built. What the shipped file is
authoritative about is its wording and its colour key, and both are taken from
it directly.

Two genuinely different jobs inside the one export: the month/date/description
text table is a straight row-per-entry fill, while each mini month grid is built
fresh — leading blanks from the month's first weekday (`dayOfWeekIso`, Monday
first, matching the template's own `M T W T F S S`), a cell per day, and every
day of a multi-day entry shaded rather than just its first. Where two entries
land on one day the earlier-ordered one wins the cell, because a document can
shade it only once; that is a limit of the format rather than a decision, and the
text table above still lists both.

**DISTRIBUTION — ONE SUPPORT CLASS, READ BY EVERY SURFACE, NOTHING RE-DERIVED
PER PORTAL.** `App\Support\AnnouncementFeed` is the single place that knows who
sees what, and every consuming screen calls one of its two static methods
rather than reimplementing the scoping rules locally:

- **`AnnouncementFeed::staffBand($user)`** — the grade band a staff member's
  dashboard calendar strip is narrowed to, or `null` for every band. An Adviser
  teaching a single band (`users.teaching_grade_levels`, already the source
  `SectioningPresenter::advisers()` reads) is scoped to it; one teaching across
  two bands is scoped to **neither** — hiding half of what they actually teach
  would be worse than showing both. A School Head reads `SchoolHeadScope`, the
  exact mechanism their whole portal already scopes learner visibility through,
  and an unassigned Principal sees every band — the same permissive-by-default
  rule that scope already follows elsewhere in their portal. Registrar,
  Accounting, Guidance, Library and Canteen are never narrowed: their job
  genuinely spans the whole school.
- **`AnnouncementFeed::calendarForStudent($student)`** — a single learner's own
  grade, read directly by the Student portal and once per selected child by the
  Parent portal, never merged across every child on one account — the same
  per-child independence the existing child switcher already follows for
  everything else on that portal.

**ANNOUNCEMENTS THEMSELVES ARE NOT BAND-SCOPED — ONLY THE CALENDAR STRIP IS.** A
notice is scoped by *audience* (`Announcement::scopeLiveFor()`: website / family
/ staff), which every consuming screen already reads correctly. Grade-band
scoping only applies to `school_calendar_dates`, because that is the table that
actually carries a `grade_band` column; inventing one on `announcements` to
mirror the calendar would have been scope nobody asked for.

**THE REGISTRAR'S SCREEN IS THE SECOND ENTRANCE TO THE CALENDAR TABLE, NOT A
NEW ONE.** `Registrar\SchoolCalendarController` is the same controller the
admission onsite-scheduling modal's "Manage school calendar" panel already
posted to — the "one implementation, two entrances" shape already used for the
walk-in/E-Application form and both "Confirm Official Enrollment" buttons. The
onsite modal's panel still only ever offers `holiday` / `registrar_closure` and
posts `{date, type, label}` with nothing else; nothing about that entrance
changed. The Registrar's own Announcements & School Calendar screen is what
gained the other four categories, a date range (`ends_on`), a grade-band
selector, and the `is_public` flag — and a Registrar closure is forced
non-public server-side even if the request asks otherwise, because it is an
internal scheduling fact about one office, not something a family reads a
calendar for.

**"DOWNLOAD OFFICIAL CALENDAR" IS DELIBERATELY NOT "PUBLISH TO PORTALS."** There
is no "select which entries sync online" step, and none was built. Visibility
is a property of the row — an announcement's own visibility set, a calendar
entry's own `is_public` flag — checked live by whoever reads it, the same way
every other visibility rule in this system works. `CalendarDownloadController`
does exactly one thing: hand back the comprehensive, already-tested
`SchoolCalendarExporter` document for a chosen band and year. A year's official
calendar is comprehensive by nature — nobody hands out half a school year's
dates — so there is nothing to select, only a band to confirm. It follows the
same `ValidationException`-on-failure convention `SectioningController::exportSf1()`
already uses, so a missing year fails the same way an SF1 export with no data
would.

**THE PUBLIC WEBSITE'S TWO SURFACES ARE BOTH REAL, AND CONNECTED TO EACH OTHER
ON PURPOSE.** `SchoolLandingController` replaced a bare route closure, and both
the floating "ANNOUNCEMENT" card and the "Key Dates and Deadlines" table now
read `Announcement::AUDIENCE_WEBSITE`, live — closing the exact inconsistency
this build exists to prevent: the hero card used to say "First Day of School
Monday, August 29th" while the Key Dates table said "First Day of Classes — Jun
1, 2026," two invented dates typed by hand in two places with nobody deciding
they should agree.

The two surfaces are told apart from the *same* query result, not two separate
ones: the **card** is the ordinary case — any live website-visible notice,
newest and pinned first, in a carousel sized to exactly how many exist rather
than a fixed five stops that never actually changed slide. The **table** is
deliberately narrower — only a notice the Registrar has *linked* to a real
calendar entry, because a "key date" needs an actual date to sit next to, and a
notice's own `publish_on` is when it went live, not the milestone it describes.
An unlinked general notice appears on the card and never in the table; "Key
Dates" is not merely a subset of "all website notices" table-formatted, it is
specifically the ones with a date attached. Both surfaces show an honest empty
state — no notices, no fabricated placeholder — for a school year that has not
had anything published yet.

**PUBLIC VISIBILITY IS DELIBERATELY IGNORED, NOT CHECKED, ON THE PUBLIC SITE'S
OWN CALENDAR SURFACES.** Every other reader of `school_calendar_dates` filters
by `grade_band`; the public website does not, because a visitor has no known
band to filter against — a prospective family is not yet a Grade 7 family or an
SHS family. This is a stated exception, not an oversight: it would be easy for
a later reader to assume every surface respects the scope column uniformly.

**ONE SHARED WIDGET IN SIX STAFF PORTALS, NOT SIX BESPOKE ONES.**
`<x-staff-announcements-widget>` — recent staff-visible notices plus the
office's own band-scoped calendar strip — sits at the top of the dashboard in
Accounting, Adviser, Guidance, Library, Canteen and School Head. It is
self-fetching against one endpoint (`GET /staff/announcements-widget`,
`Portal\StaffAnnouncementsController`) rather than seeded into any of those six
portals' own `index()` payloads — the same "a payload belongs in `index()` only
if the dashboard's first screen renders it" rule the Registrar page's
performance work established, applied here at the level of one card rather than
one whole tab. The Registrar is deliberately excluded: it composes into these
two tables directly and already has its own richer, full-month-grid calendar
screen. Admin and Super Admin are excluded for the existing reason — neither is
a twelfth operational department.
**It degrades by refusing.** A year with nothing on its calendar produces
**nothing**, and says so — the same rule as `PdfRenderer` without Chromium and
`BackupService` without `pg_dump`. Twelve empty month grids look like a finished
document somebody forgot to fill in, which is worse than no document.

**`is_public` IS READ BY THE PUBLIC SITE, WHICH IS WHAT MAKES THE CHECKBOX TRUE.**
The Add-entry modal promises *"Show on the public website's calendar"*.
`SchoolLandingController` builds *Key Dates and Deadlines* from the two things
that genuinely carry a date, keyed by the calendar entry so neither lists the
same one twice: a **public calendar entry**, and a **notice the Registrar linked
to one** (`school_calendar_date_id`), whose text then describes the row. An
announcement's own `publish_on` is when the notice went live, not the milestone
it is about, so a general notice with no link stays on the floating card and out
of the table. Registrar closures are excluded here as well as forced private on
write — a family reading a school calendar has no use for the office's own
shutters. Before this the checkbox set a column nothing anywhere read, which is
the same failure as a green backup light on a school with no backup.

**`blocks_onsite` on the type payload is the `BLOCKING_TYPES` distinction made
visible, and it was shipped inverted.** The Add-entry modal now says, per
selected type, whether the Registrar window closes on that kind of day. It was
first written as `blackout_only` with the membership test negated, so an
Examination Day — the exact case `BLOCKING_TYPES` exists to keep schedulable —
reported as a closure. It rendered nowhere at the time, which is how it survived;
a flag nothing reads is a flag nothing checks. Surfacing it in the modal is what
makes it stay right.

**Gotcha — a Blade component tag inside a `{{-- --}}` comment is still compiled.**
`ComponentTagCompiler` runs *before* comments are stripped, so writing
`<x-staff-announcements-widget>` inside a comment opens a component that never
closes. Blade then reports `syntax error, unexpected end of file, expecting
"elseif" or "else" or "endif"` pointing at the **last line of the file**, because
the unclosed component's generated `if ($component->shouldRender()):` is what is
left hanging — nothing in the message points at the comment, and directive counts
all balance. This is a third, separate trap from the two `@json()` rules above.
Name a component in prose, never in tag form. To find one:

```bash
php -r '$s=file_get_contents("resources/views/portal/registrar.blade.php");
preg_match_all("/<x-[a-z][a-z0-9.-]*/", $s, $m); print_r(array_count_values($m[0]));'
```

Any tag whose count is odd and has no matching `</x-…>` is the culprit.

### Learner Batch Import — SF1 / SF1-SHS

`Registrar\LearnerImportController`, with `App\Support\{LearnerImportSchema,LearnerImportParser,LearnerImportValidator,LearnerImporter,LearnerImportTemplate,LearnerImportPresenter}`, the `learner_imports` table and the Import Batch wizard in `registrar.blade.php`.

**THE MODULE'S JOB IS NARROW AND STAYS THAT WAY:** import → validate → create/update the learner → create/update their enrollment → establish the relationships → let each module initialise its own records. It never marks a document submitted, never assesses a peso, never encodes a grade and never clears an office. An import that did any of those would be writing transactions into a school's records that nobody performed, and a test asserts the absence of each.

**The template handed out is DepEd's own register**, not a generated lookalike — `resources/deped/SF1-Register.xls` for **Elementary – JHS** (Grades 1–10; MMSC has no Kinder) and `resources/deped/SF1-SHS.xlsx` for Grades 11–12, pre-filled with the school header and blank below it. Same discipline `Sf1Exporter` follows on the way out, and it pays twice: a school encoding into the form it already knows will not mis-key a column, and the file that comes back is read by cell coordinate rather than by guessing at header names. A flat CSV is offered alongside, because a `.csv` cannot carry the register's merged headers and a school exporting from old software will have something flat.

**The register is detected, never declared.** `LearnerImportParser` reads the form's own title in A1 — a Registrar who picks "SHS" and uploads the K-10 file has made a mistake worth catching, and a file that is neither is refused outright. Half-reading it would write birthplaces into the religion column for forty rows and look like it worked.

**Every SF1-SHS header coordinate must be the ANCHOR of the input’s merged range**, never a cell inside it and never the label beside it. The form pairs a label merge with an input merge — “Track and Strand” occupies `Z5:AB5` and the blank the encoder fills is `AC5:AF5` — and writing to a non-anchor cell round-trips perfectly through PhpSpreadsheet while being invisible in Excel. That is how `track_strand` came to point at `AB5`: the generator wrote there, the parser read it back, the round-trip test passed, and a Registrar who filled the real form had their track and strand silently ignored, then met *“Senior High needs both a track and a strand”* no matter what they typed. Six of the ten SHS coordinates were wrong the same way. `test_every_header_coordinate_is_the_anchor_of_an_input_cell` now checks the whole map against both workbooks structurally — a round-trip test cannot catch this class of bug, because both halves of the round trip share the mistake.

**Track and strand are one field, written `Track - Strand`.** MMSC writes `ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS`, matching the single "Track and Strand" cell on the SF1-SHS header, so the wizard offers one input and the validator splits it. Separate `Track` and `Strand` columns on a flat export are still accepted — `LearnerImportValidator::trackAndStrand()` reconciles whichever shape arrives. The failure message quotes the exact example rather than saying "a track is required" about a field the Registrar never saw as two.

**The Sex column wins; the block is only a fallback.** SF1-SHS prints learners in a male block and a female block, and the parser used to treat block position as a second opinion — producing *"this learner is in the male block but the Sex column says Female"* against a register whose Sex column is one column throughout. The Registrar had no useful way to act on that. What the encoder typed is now what the learner is, and the block is consulted only when the cell was left blank because the block already said it.

**Two gotchas the SF1-SHS file itself created**, both worth knowing before touching the parser:

- Its learner rows run in **two blocks** — male 11–50, then female 52–91 — so the block asserts a sex the Sex column can contradict. That is reported (`This learner is in the female block but the Sex column says Male`) rather than resolved: only the encoder knows which is right.
- The blank file **ships with 1…40 already typed down the LRN column**. A plain emptiness check reads that as eighty learners carrying nothing but a number. `isFurniture()` skips a row only when it has no name *and* nothing but a bare short integer where the LRN belongs — a row with a real twelve-digit LRN and no name is a half-typed learner and is passed through so the validator can say so. The template generator also clears those cells before handing the file over.

**Three verdicts, and the middle one is the point.** `valid` / `duplicate` / `invalid`. A duplicate LRN is **not an error** — it is the ordinary case when re-importing a corrected sheet, and Step 7's whole purpose is that the Registrar chooses between skipping it and updating the record. Filing it as invalid would push them to "fix" a row that is perfectly correct. Updating requires an explicit `confirm_updates`, is audited per learner at warning level, and **a blank cell never clears what is on file** — blank means "not supplied", and emptying a field is what Edit Info is for.

**Every step re-parses the file.** Preview, error export and commit each read the upload again and re-run the validator against the live database rather than trusting a snapshot. It costs a second parse and buys the thing that matters: an LRN that became a duplicate while the preview sat on screen is caught at commit. `learner_imports` therefore stores counters and the file, never the parsed rows — the same re-derive-server-side rule the clearance and sectioning screens follow. A test races exactly that case.

**Enrollment status is chosen, never assumed.** `mmsc.import.enrollment_statuses` offers Temporarily Enrolled / Officially Enrolled and the Registrar picks per batch. An SF1 register of an already-enrolled class is not the same job as a feeder school's incoming list, and landing every import on Temporarily Enrolled would misdescribe most of them. There is no third "Pending Enrollment" choice — a learner named in a register is already attending, and the option used to exist only to collapse into Temporarily Enrolled anyway, which made it a distinct-looking choice that changed nothing.

**New intake and legacy migration are genuinely different jobs.** Legacy matches on LRN, never duplicates a learner across school years, raises **no** document checklist (those learners submitted their paperwork before this system existed), and **never overwrites the current enrollment** — a historical sheet may correct a religion, but it must not move a currently-enrolled Grade 10 learner back to Grade 8 because somebody imported an old register.

**What each module receives, and why that is all** — `LearnerImporter::initialiseModules()`:

| Module | What the import does | What it deliberately does not |
|---|---|---|
| Documents | Raises the checklist at Pending (`mmsc.import.new_intake_documents`) | Mark anything submitted or verified |
| Accounting | Fires the enrollment event onto the Cashier's queue | Create an assessment, fee or balance — a figure invented here is a fee nobody quoted, so the learner reads *Not Yet Assessed*, which is true |
| Section / Adviser | Sets `section_id`, which *is* the mechanism — the learner appears on the adviser's roster with nothing to add by hand | Anything else |
| Academic records | Creates the year's `student_academic_records` row with `average` and `eosy_result` null | Write a result; grades are encoded by the adviser per cycle and accepted at its end |
| Clearance | **Nothing at all** | Pre-create seven rows. Every office already reads a missing row as Pending, and materialising them would move that assumption out of the code and into the database where it needs keeping in step |

**`admission_documents` gained `student_id`, and `admission_application_id` became nullable.** A document requirement belongs to a *learner*; admission has simply been the only route by which one was ever raised. The alternative — fabricating an admission application per imported row — would have dropped a whole feeder-school intake into the Registrar's Admission Review queue, a workflow they never entered. `Student::checklistDocuments()` unions both routes.

**`outstandingDocuments()` was deliberately *not* changed to include the new checklist**, and the distinction is easy to get wrong: an outstanding document is one the Registrar agreed could follow later, which is what gates Officially Enrolled. A checklist item an import raised is paperwork nobody has handed in yet. Folding them together would hold every imported learner temporary over documents nobody deferred. A test pins both halves.

**Broadcast per batch, never per learner.** `SyncBroadcast` is `ShouldBroadcastNow`, so a five-hundred-row import firing one event per learner would be five hundred synchronous HTTP calls inside one request — the same reason Sectioning's bulk actions do not fan out per student.

**The SF1 fields the system did not previously capture** are now collected everywhere a learner can enter: `students.ip_ethnic_group` (DepEd's IP / Ethnic Group, asked of every learner on SF1) plus `track`, `shs_course` and `term` for the SHS register, and `admission_applications.ip_ethnic_group` so the online form and the Registrar's walk-in modal both ask for it. It is optional and free text on purpose — the recognised groups are long, regional, and not ours to shorten into a dropdown that would make a family pick "Other" for their own name. `Sf1Exporter` now writes it back out to column M instead of leaving the cell blank.

**Grade 1 to Grade 12, and no Kinder.** The grade dropdown, the validator's grade parser and the School Head's Elementary scope all stop at Grade 1. The two template buttons read **Elementary – JHS** and **Grades 11 – 12**, and the *Recommended* badge appears only once a grade level has actually been picked — before that it would be sitting on whichever template happens to be the default, recommending nothing.

Batch limit `mmsc.import.max_rows` (5,000); a longer file is read to the limit and the preview says so rather than failing. Uploaded registers live on the **private** disk — a register names every child in a section with their birth date, address and guardian's mobile number — and are deleted when a batch is discarded.

### The Registrar's clearance matrix — consolidation, not control

`App\Support\RegistrarClearancePresenter`, fed into `registrar.blade.php`'s Clearance Sign-Off tab and re-fetchable at `GET /registrar/sync/clearance`.

**THE REGISTRAR CONSOLIDATES; EACH DEPARTMENT SIGNS ITS OWN ROW.** The mockup this replaced said *"hover a mark for detail, click to toggle"* over clickable `<button>` marks — which would have let one office quietly clear the other six. The marks are now `<span>`s, the hint is gone, and there is **no mutating `registrar.*` route whose name contains `clearance`** — a test walks the route list asserting it. The Registrar's own sign-off is one of the six and belongs to whatever screen eventually writes it; this page reads.

**SIX PRECEDING OFFICES PLUS ONE FINAL SIGNATORY — NEVER "SEVEN DEPARTMENTS".** Both numbers come from `SchoolHeadClearance::precedingOffices()`, so this screen and the School Head's own cannot disagree about how many offices there are. The payload keeps them in **separate keys** (`preceding` / `final`) rather than one list, so no view can accidentally render the School Head as a seventh peer: its tally card sits outside the grid with a *Final Sign-Off* badge and the line about eligibility, and its matrix column is set off by a left border. A completed learner reads **`7 / 7 Complete — CLEARED`** — the six, plus the signature they are a precondition for.

**`ready_for_head` is reported separately from `state`.** Six cleared is *eligibility* for the seventh signature, not clearance: such a learner reads `6 / 7 Complete · PENDING` with a "Ready for School Head sign-off" line, and the School Head's tally card counts them. Collapsing the two would tell the Registrar the job was done when the last signature is exactly what is missing.

**A hold names the office and its reason, on the row.** `Kyla Marie D. Santos → Held by: Accounting — Outstanding balance; Librarian — Unreturned book`. Each department's own reason string is passed through untouched, because the whole value of this screen is knowing who to chase without opening every learner. A hold with no recorded reason says *"On hold — no reason recorded"* rather than rendering an empty line. `uncleared` (an obligation) and `pending` (nobody has answered) stay apart, as everywhere else — an unanswered office is never reported as a hold.

**"Signed by" appears only against an actual sign-off.** `student_clearances.updated_by` is written by *any* change to the row — a hold, or an office reverting itself — so surfacing it as a signature put a name against a clearance nobody had given (the drawer showed *"Canteen — Awaiting sign-off / Signed by Carlos Mendoza"* before this was fixed). A still-open row reports **"Last updated by"** with its timestamp instead, which is a different and weaker fact.

The learner drawer is read-only and shows, per office: status, the office's reason or remarks, the sign-off date and the responsible user; then the School Head block, which either quotes its remarks or names the offices still to clear. Filters are **section, grade level, and — Senior High only — strand**, plus the existing All/Cleared/Pending/On Hold chips and search; the strand dropdown is hidden entirely rather than offered empty against an Elementary roster. Rows carry the learner's applicable **cycle** (one of three terms for Senior High, the school year otherwise) and never a quarter or a semester.

**The refetch rides `registrar:student-records`** rather than a topic of its own: every office that signs a clearance row already fires that topic, so an office wired up next year inherits this refresh instead of having to remember a second constant. The cost — a student-record change also refreshing the matrix — is the correct direction to err, since the two are the same fact seen from two angles.

### Documents & Compliance — one panel, whichever route raised the checklist

`StudentRecordsPresenter::documents()`/`sf10Record()`, in the Student Records drawer's Documents & Compliance tab.

**A document requirement is raised two ways, and the panel reads both.** An admission-sourced learner's checklist comes from `$application->documentChecklist()`, as before. A batch-imported learner has no application — `LearnerImporter::createDocumentChecklist()` raises `mmsc.import.new_intake_documents` (PSA, photo, SF9) directly against the student row — and until this, that checklist existed in the database and was **shown nowhere**: `documents()` returned `[]` whenever `$student->application` was null, unconditionally. A learner is only ever one or the other (the importer refuses to raise a checklist against a student who already has an application), so the presenter branches rather than merges.

**`source` is a stored column, not an inference.** Both `students` and `admission_documents` gained one (`admission` / `import` / `manual`), because the alternative — reading `admission_application_id === null` as "must be import" — only holds up while exactly two creation paths exist, and stops being true the moment a third one (manual entry) does. `AdmissionEnroller` and `LearnerImporter` each write their own value at create; nothing infers it after the fact. The Student Records header shows it as **"Source: Batch Import"**, a small provenance badge rather than another status — and only when it isn't the common case (admission), the same "flag the exception" convention `is_walk_in` and `correction_pending` already follow, so the majority of records aren't annotated with the obvious.

**SF10 is never a row in this checklist.** It is DepEd Order 54 s. 2016 — a permanent record that moves school-to-school, not a file an applicant uploads — and forcing it into `AdmissionDocument` would give it a `doc_key` the rest of the system's document catalog (`AdmissionApplication::DOCUMENT_DEFS`) doesn't recognise. The panel's SF10 card instead reads `students.sf10_status` and `Student::latestOutboundSf10Request()` — the same outbound record-transfer workflow described below — with a **"Create SF10 Request"** button that opens the existing "New outbound request" modal pre-filled for that learner (`documents: ['sf10']`) rather than a second way to create one.

**The manual SF10 dropdown and the outbound workflow write the same field, and now actually agree.** Before this, `RecordTransferController::storeOutbound()`/`verify()` never touched `sf10_status` at all — only `StudentRecordController::updateSf10()`'s dropdown did, so a Registrar chasing a transferee's record through the whole outbound lifecycle still had to remember to flip the Basic Information field by hand at the end, or the two would quietly disagree. `storeOutbound()` now advances `not_on_file → requested` when `sf10` is among the documents asked for (never downgrading a record already `on_file`), and `verify()` advances `→ on_file` the moment the record is read against the learner's file. The manual dropdown is left in place as the escape hatch for a record that arrived outside a tracked request.

**The drawer refreshes itself in place after creating a request**, rather than requiring the Registrar to close and reopen the record: `createNewOutbound()` calls a new `refreshRecord()` (a re-fetch that preserves the current tab, unlike `openRecord()` which resets to Basic Information) when the request it just created was for the learner currently open.

**Gotcha this surfaced — the "New outbound request" modal now opens from inside the record drawer, and needed a taller stacking tier.** Every ordinary modal in this file sits at `z-[200]`; the record drawer sits at `z-[220]`, above them all, because none of the rest are meant to be triggered from within it. Once "Create SF10 Request" could open the outbound modal from inside the drawer, it needed to render above the drawer rather than silently behind it — moved to `z-[240]`, the tier Edit Info and Withdrawal already use for exactly this reason.

**Making the checklist visible was not the same as making it matter, and for one release cycle it didn't.** `Student::canBeMadeOfficial()` gates the Registrar's "Make Official" conversion on `outstandingDocuments()` — but that method reads `fulfillmentDocuments()`, which is unconditionally empty with no `application`, because it's built from the applicant's own *deferred* ("To Follow") items and an import never raises one of those. The net effect: a batch-imported learner's PSA/photo/SF9 checklist could sit at Pending forever and the conversion gate would report *unlocked* regardless — it was checking a list that could never contain anything for that learner. Worse, they never appeared as a row on the Enrollment Status screen either (that screen is also built from `fulfillmentDocuments()`), so there was no UI path to the "Make Official" action for an imported learner at all. `canBeMadeOfficial()` now branches: with no application, a `SOURCE_IMPORT` learner is gated on every one of their own `directDocuments()` being verified instead. Verifying one is `StudentRecordController::toggleDirectDocument()` (`POST .../students/{student}/documents/verify`) — the same "hard copy sighted" act the walk-in intake already records, since an imported checklist item has no scan to verify against, only a physical document at the counter. It toggles rather than only setting, so a mis-click is reversible before it feeds the gate.

**The "Confirm Official Enrollment" button lives in this panel, not on the Enrollment Status screen, for a batch-imported learner specifically** — because that screen still cannot build a row for them (nothing there changed; it remains correctly scoped to admission-sourced deferrals). `StudentRecordsPresenter::conversion()` is `null` for an admission-sourced learner, so the button is never offered twice for the same underlying act — that learner keeps using Enrollment Status as before. Where it *is* offered, it calls the exact same `EnrollmentStatusController::makeOfficial()` endpoint the other screen already used (reusing the confirm modal too, bumped to `z-[240]` to render above the drawer, same reason as the SF10 modal above) — one implementation of "convert to Officially Enrolled," two entrances, matching the walk-in/E-Application pattern elsewhere in this codebase.

### Document requests and records transfer — three workflows, not one

`Registrar Portal → Document Requests` carries three things that wear similar words and are not variations of each other. **Direction is always read from MMSC's own position**:

- **Learner Requests** — a family asks MMSC for a document about their own child (`Portal\DocumentRequestController` → `Registrar\DocumentRequestReviewController`).
- **Outbound** — MMSC asks another school for a record, because a learner is *joining* us. An outgoing **request**; the records travel back the other way. Naming these after which way the paper moves instead makes every screen ambiguous about who is waiting on whom.
- **Inbound** — another school asks MMSC for a record, because a learner is *leaving*.

Both school-to-school directions share `school_record_requests` with a `direction` column and one `school_record_events` timeline, served by `Registrar\RecordTransferController` and `App\Support\RecordTransferPresenter`. One column carries two status vocabularies on purpose: a status only means something inside its own direction, and flattening them into one list would invent states that cannot occur (an inbound request is never `awaiting_response`).

**Each document is checked against its own offices, never all seven.** This is the rule the whole module turns on, and `mmsc.documents.catalog.*.clearance` is where it lives — config, because these are MMSC institutional policy and not DepEd rules. Checking all seven for everything is one line shorter and quietly wrong: it would make a Certificate of Enrollment — which answers nothing more than "is this child enrolled?" — refusable over an unreturned library book. Current lists: Good Moral = Guidance + Adviser + Registrar + School Head (deliberately no money offices); SF9 CTC = Adviser + Registrar; Grade Level Completion = Adviser + Registrar + School Head; Certificate of Enrollment = none; **Good Standing = all seven**, which is the one document whose entire meaning *is* the clearance sweep.

**`App\Support\DocumentClearance` has four office states, and the difference between two pairs of them is the point.** `not_required` is not `cleared` — an office that was never asked has approved nothing, and a screen rendering the two alike tells the Registrar that seven offices signed a certificate four of them never saw. And `waiting` (nobody has answered) is not `blocked` (somebody is owed something): a request sitting on unanswered offices has not been refused, and telling a family "On Hold" when nothing is wrong sends them to settle a debt they do not have. Those compose into three outcomes — `clear` → Processing, `waiting` → stays Submitted, `blocked` → On Hold. **With no clearance module built, every office reads Pending and `waiting` is where nearly every gated request legitimately rests.**

**A request is logged first and gated second.** A hold means the document cannot be *released*, not that the family failed to ask — refusing submission outright would leave the Registrar with no record that anybody wanted the certificate. `DocumentRequest::refreshClearance()` re-derives the resting place and never downgrades a request already pushed past clearance.

**SF10 is not an over-the-counter document.** It is the learner's permanent academic record and moves school-to-school under DepEd Order No. 54 s. 2016, so selecting it in the family portal swaps the copy-count form for a receiving-school form, and `store()` refuses it outright regardless of what the browser posted. The Registrar's `startTransfer()` turns that request into a real Inbound transfer with its own reference, and the two rows stay linked so neither screen loses sight of the other.

**Override & Issue is an exception, and only acceptable because of what it records** — a reason of real length, the holds being bypassed snapshotted alongside it, a warning-level audit entry, and a Registrar-only log line so the authorisation wording is never narrated to the family verbatim.

**A hold on an *inbound* transfer is MMSC policy, not DepEd's.** Art. XIII of the Manual of Regulations for Private Schools lets a private school withhold transfer credentials for an unsettled financial or property obligation; DepEd's transfer procedure imposes no such condition, and the UI says exactly that rather than dressing the hold up as a national rule. It is computed live off `Student::sf10ReleaseOnHold()` and re-checked at the moment of release, not merely when Prepare was pressed — the two can be days apart.

Receiving a record and verifying it are two endpoints, for the same reason they are elsewhere in this system: an envelope turning up is not the academic history being confirmed. The follow-up clock starts at despatch, so a letter still in Drafts never has the system chasing a school nobody wrote to, and every chase is logged with its channel and outcome — that log is the only evidence the work happened, and what a Registrar shows a parent asking why their child is still Temporarily Enrolled.

Sync topics `registrar:document-requests` and `registrar:record-transfers` follow the established pattern (every mutation answers with the whole re-derived queue; the two GET endpoints reuse the same presenters `index()` seeds from).

### Document clearance - per request, not per year

Document-request clearance is intentionally separate from the year/term `student_clearances` model. It is a request-scoped workflow: one row per `document_request_id` × `department`, with `status` derived live from the row plus current obligations, not stored as a second copy of the year-clearance state. The request itself keeps `clearance_complete_at`, `prepare_due_at`, `ready_at`, and `ready_by` only as timestamps for the lifecycle; there is no persisted `status` column on the request, no fixed due-text text, and no bulk-clear route.

Rules and the tests that pin them:

- Separate request clearance from year/term clearance: `document_request_clearances` is the only table read by this feature; the existing year-clearance tests and `DocumentRequestTest` assert nothing in `student_clearances` is written or read by the request workflow. It remains the School Head / year-end clearance model, not the same thing.
- Missing row means not required or pending, never a stored negative: `DocumentRequestTest` asserts a certificate-of-enrollment request goes straight to the Registrar clock and a not-required office never gets a row, while `GuidancePortalTest` / `LibraryPortalTest` / `CanteenPortalTest` pin the absence semantics for the office rows and the no-auto-clear rule.
- Live re-derivation inside `DB::transaction()` on every sign/hold/withdraw action: `DocumentRequestTest` includes sign-side refusal when a live obligation exists without a reason, ready refusal until every require row is cleared, and cancel/override paths re-deriving server-side rather than trusting the UI.
- Due state is computed, never stored: `DocumentRequestTest` covers on-track / due-soon / overdue timing across a weekend and a school-calendar holiday, and the route payloads/exposed inbox values are derived from `DocumentTimeline` instead of a stored status column. The same rule is reflected in the no-`status`-column reminder in the docs and tests.
- Guidance confidentiality remains separate from the request inbox: `GuidancePortalTest` asserts counseling notes are absent from the inbox payload and family-facing state, while the administrative reason remains shareable.
- Library / Canteen can block a request but cannot settle money: `LibraryPortalTest` and `CanteenPortalTest` assert no library/canteen route contains `payment`, `waive`, or `force`, and the office inbox reads money-related holds as `Awaiting Accounting` rather than a non-existent button.
- School Head is the last signature: `SchoolHeadPortalTest` and `RegistrarClearanceTest` pin the rule that the School Head row is actionable only after the other required offices sign, and that the Registrar matrix and School Head board both read the same six-preceding-offices shape rather than treating the final signatory as a department peer.
- Ready and notify happens once, at the end of the workflow: `DocumentRequestTest` asserts ready is refused until every row is cleared and that readiness notifies the family once; `PortalNotifier` and the family sync are the delivery points, not a stored status on the row.
- Office-specific inboxes and triggers: `DocumentRequestTest` verifies sync payload vs page payload; the office-specific inbox tests and the route-list checks in `DocumentRequestTest`, `LibraryPortalTest`, `CanteenPortalTest`, and `SchoolHeadPortalTest` pin the per-office scope and the no-bulk-clear boundary.

This is the request-level equivalent of the same project rule used elsewhere: no derived state stored when a value can be computed live, no auto-clear, no bulk clear, and one office acts only on the part of the request its own catalog entry lists.

### The Administrator — governance, and deliberately not a second Registrar

`Admin\{AdminPortalController,AdminSyncController,SchoolConfigController,UserAccountController,RolePermissionController,AccessRequestController}`,
with `App\Support\{AdminPortalPresenter,SchoolGovernance,SystemHealth}` and
three tables (`school_profiles`, `grade_level_settings`, `fee_settings`).

**ADMIN GOVERNS THE SYSTEM; IT IS NOT ANOTHER OPERATIONAL DEPARTMENT.** This is
the rule the whole module turns on and the one the earlier build got wrong. Six
screens — Dashboard, Staff Accounts, Student & Parent Accounts, Roles &
Permissions, School Information, Academic Structure, Fee Configuration,
Security, Access Requests, Audit Log, System Health — and every one of them is
accounts, configuration, security or monitoring. The Registrar operates records
and year-end, the Adviser operates grades, Accounting operates money.

**Six things the previous Admin portal did and this one refuses**, each because
it belonged to somebody else:

| Removed | Why, and where it actually lives |
|---|---|
| Finance & Fees — collections, refunds, void receipts | Accounting's ledger owns money end to end. Admin configures the **rates** and never sees a day's till. |
| Grade overrides | A correction is the Adviser's to request and the Registrar's to authorise, audited there. An Admin who could edit a mark could change a child's record with no academic review at all. |
| Enrollment and clearance overrides | The School Head's exception queue already does this properly — an approval that *authorises* rather than executes, with the reason on the record. |
| Year-end rollover policies | EOSY runs Adviser → Registrar. It is the Registrar's screen. |
| "New Student Account" | A family account follows a **learner record**. Creating one here would make a login attached to no learner — a person no register, roster or clearance matrix knows about. |
| Section management | Admin sets the structure (which grades exist, how large a section may be); the Registrar creates sections and places children. |
| Access Requests | Nothing in the application ever created one — the queue could only show rows a seeder planted. Removed outright rather than left as a mockup with a table behind it. |

Four tests hold that boundary rather than trusting the comment: **no
`admin.*` route name contains a department operation** (matched on whole
name segments, because `configuration.grade-levels` is legitimately about grade
*structure*), **no admin route URI mentions a section**, **creating a `student`
or `parent` account is refused**, and **the Administrator cannot be granted
grades, promotion or rollover** — the endpoint refuses it whatever the request
body carries, so widening the matrix cannot quietly widen Admin's own reach.

**The permission matrix was describing a staffing model the application no
longer had.** It was keyed by display labels from an earlier design — `Cashier`,
`Teacher`, `Principal` — none of which is a role in `mmsc.roles`, so nothing it
said could be checked against anything. `realign_permission_matrix` rewrites it
keyed by the **portal role key**, the value `User.role` holds and the `role`
middleware gates on. Eleven capabilities, four levels, and a test asserts every
stored row names a role that exists and that the grid stays under fifteen rows —
a matrix nobody can take in is a matrix nobody checks. `own` is the level doing
the real work: it is how an adviser holds their own section and their own
clearance without holding anybody else's.

**The Super Administrator sits above the Administrator, and the Administrator
cannot reach it.** `App\Support\AdminScope` is the single authority: every list
is filtered through it, every targeted action is checked through it, and a
refusal on something an Administrator cannot see is a **404 rather than a 403**
— "you may not modify that account" confirms the account exists and names a
target worth attacking. As far as an Administrator's portal is concerned, the
Super Administrator is not there.

An Administrator does not receive the Super Administrator's account row, its
permission column, or the endpoint that creates one. Attempting any of it
returns 404, and eight tests pin each path.

Two levels, not one blanket rule:

- **`super_admin` is invisible** to an Administrator — filtered out of the
  account list, absent from the matrix, and 404 on every targeted endpoint.
- **`admin` is visible but read-only** to another Administrator. Omitting the
  Administrator column would make the matrix lie about what the system
  enforces, so it renders as a chip rather than a dropdown, and the endpoint
  answers a **422 naming who can change it** — there is nothing to conceal, and
  the useful answer is "the Super Administrator". Only a Super Administrator
  creates, disables or re-permissions an Administrator.

**The Super Administrator is never a choice in the staff create form — not even
for another Super Administrator.** Making the highest privilege in the system
one more option in a dropdown is how it gets handed out by accident, by somebody
picking the wrong line while creating a librarian. It has its own endpoint
(`POST /admin/accounts/super`), its own screen, a written reason of real length
and an explicit acknowledgement, and the whole act is audited at warning level
with the reason attached — because there is no account above this one to undo
it.

**Not even a Super Administrator can give the Administrator grades, promotion or
rollover.** That rule is about the work rather than about who is asking: a mark
is an academic judgement, and a correction goes Adviser → Registrar.

**The audit trail is deliberately NOT filtered.** An Administrator still sees
every entry, including the Super Administrator's. Hiding an actor would defeat
the one record that exists to be read after the fact, and accountability that
only runs downwards is not accountability. The concealment here is about
*management*, not about the history of what was done — and a test pins it.

**The Super Administrator's landing page is `superadmin.portal` again**
(`mmsc.roles.super_admin.route`). It was pointed at `admin.portal` for exactly as
long as `/superadmin` was a mockup — landing the highest-privilege account on
fixture data is the worst place in the system to do it — and moved back the day
that portal became real. Both stay fully open to them: the Super Admin portal
links across to the Administrator portal from its sidebar and its header, because
accounts, roles and school configuration genuinely live there and duplicating
them would be two screens disagreeing about one matrix.

**Access Requests was removed rather than left running on fixtures.** The
`access_requests` table and its approve/deny controller existed and worked, but
**nothing in the application ever created a request** — the only producer was
the seeder, so the queue could only ever show four rows somebody had planted.
A queue with no producer is a mockup with a table behind it. The screen, the nav
item, the dashboard tile, the controller, the routes and the fixtures are all
gone, and a test asserts no `access-request` route survives. Bringing it back
means giving it a real producer first: a "request an account" or "request a role
change" action in the portals that would raise one. The table is left in place
so that work does not need a migration to start.

**Advisers carry the grade levels they teach** (`users.teaching_grade_levels`,
JSON), set on the account in Admin and read by `SectioningPresenter::advisers()`.
Before this, choosing a class adviser meant reading a dozen names in
alphabetical order with nothing to tell a Grade 1 teacher from a Senior High
one. The picker now sorts the teachers recorded for that grade to the top and
labels the rest.

**It sorts the list; it never restricts it.** Nobody is filtered out — schools
reassign teachers mid-year, cover absences, and run small cohorts where one
adviser holds two levels. Refusing those would make the unusual case impossible
rather than making the usual one obvious, the same reasoning behind Sectioning
offering a full section to a transfer request and letting the Registrar decide.
And **a teacher with nothing recorded counts as eligible for every grade**: the
column was added after the staff were, and dropping every existing teacher to
the bottom of the picker would be worse than not being able to sort them yet.

**`SchoolGovernance` is the governance half of what `SchoolCalendar` does for
the operating calendar**: Admin writes rules, other modules read them through
one class, and `config/mmsc.php` answers whenever the school has configured
nothing. Cached and invalidated by the models on write, because the exporters
and the fee assessors read it on per-request paths.

Three things it feeds, and all three are real connections rather than a screen
that stores its own numbers:

- **School identity → the DepEd exporters.** `Sf1Exporter`, `Sf5Exporter` and
  `MasterListExporter` read `SchoolGovernance::school()` instead of
  `config('mmsc.school.*')`. Those values lived in `.env`, which meant a school
  could not correct its own division code without a deploy. Blank still exports
  blank — a Division that receives the wrong region on a promotion report is a
  worse outcome than one that receives a gap.
- **Grade structure → Sectioning.** Which grades the school offers and the
  largest a section of each may be. **Switching a grade off is refused while
  learners are enrolled in it** — Settings must not contradict the register —
  and a ceiling below `mmsc.sectioning.min_students` is refused because it would
  make every section of that grade impossible to finalize.
- **Fee rates → the assessors.** `AdmissionAssessor` and `StudentAssessor` take
  their numbers from `fee_settings` and fall back to `mmsc.fees`, which is the
  same "rates in config, arithmetic in Support" split they already followed —
  with the rates now editable by the school. **Setting a rate bills nobody**: a
  test asserts no assessment, payment or charge appears, and an assessment
  already issued keeps the figures it was issued with. Clearing a rate deletes
  the row rather than storing a zero, because "the school has not set a rate"
  and "the rate is zero" are different facts the assessors already distinguish.

**A new staff account is emailed its activation details.**
`PortalNotifier::staffAccountCreated()` is its own method rather than a reuse of
the family one, because a staff account has **no learner behind it** — a
Registrar is not somebody's guardian, so there is no `Student` to resolve
recipients from and no child to name. It addresses the person directly at the
address the account was created with, and carries the portal, staff title,
office, username and temporary password in the shared branded shell.

Delivery is **best-effort**, the same rule every other notice follows: the
account is already in the database by the time the mail is attempted, so an
unreachable host must not roll that back. It reports the failure instead — the
credential stays on screen, the message says "could not be sent, hand them the
password", and the audit entry records which of the two happened. Re-inviting
takes the same path, and the same `account_invitation` switch governs both a
staff and a family invitation: an account created with nobody told how to reach
it is the failure mode either way, so the school gets one control over both.

**Accounts split into staff and family because they are managed differently.** A
staff account is created here — a Registrar has no learner record to follow
from. A family account is **invited, unlocked and suspended**, never created:
the Registrar enrols or imports the child, `AdmissionEnroller` or the importer
creates and links the account, and the invitation carries the credentials. The
family screen has no create button and the endpoint refuses a family role twice
over. Re-inviting issues a *fresh* credential — the previous one was never used
and must not be reusable — and carries it through the same `PortalNotifier` the
enroller uses.

**`SystemHealth` checks rather than asserts.** The mockup's panel read "uptime
99.94%", "4.2 GB of 10 GB", "last backup verified" — figures nobody measured, on
a screen whose entire job is to say whether something is wrong. **A health page
that cannot go red is worse than none, because it is trusted.** So each check
does the smallest real thing that proves the dependency: opens a connection and
times it, writes a file and reads it back, reads the mail configuration. It
deliberately does not *send* a test message — an administrator opening a
dashboard should not cause email to leave the school. Two states matter more
than they look: a `log` or `array` mailer reads **ATTENTION** rather than
healthy, because a school running on it thinks it is sending mail and is not;
and an unconfigured backup reads **UNKNOWN**, never green, because a green
"backed up" on a school with no backup is the most dangerous line the page could
print.

**Security is a filter over the audit trail, not a second store.** Every item on
the attention panel is derived from real account state — locked accounts,
unaccepted invitations, sensitive roles without two-factor, active accounts
nobody has ever signed in to. An empty list is a real and common answer and the
panel says so.

**Where Admin and Registrar Settings meet, and why neither duplicates the
other.** The school year, its terms, the enrollment windows and the document
requirements are edited in **Registrar → Settings** and shown **read-only** in
Admin's Academic Structure with a pointer at where they live. One rule with two
editors is one rule with two answers. Admin owns what is genuinely school-wide
governance — identity, academic structure, fee rates, accounts, roles, security —
and reads the operating calendar like any other module.

**No DepEd order number is hard-coded in this portal either**, for the same
reason it is absent from Settings: the enrollment policy is reissued
periodically, and a number printed in the interface goes stale without anyone
noticing.

### Settings — the school's rules, and nothing else

`Registrar\SettingsController`, presented by `App\Support\SettingsPresenter`,
read by everything through `App\Support\SchoolCalendar`, with `SchoolYear`,
`EnrollmentPeriod`, `DocumentRequirement` and `NotificationSetting`.

**SETTINGS DEFINES RULES; IT DOES NOT PERFORM OPERATIONS.** This is the whole
shape of the module. It records when the school year runs, when each enrollment
window is open, which documents a grade level owes, and which notices go out —
and the Registrar, Adviser, Accounting and family modules read those answers and
do their own work. A Settings screen that started deciding outcomes would become
the "control everything" module the design is kept narrow to avoid. A test walks
the `registrar.settings.*` route names asserting none of them reads as an
operation (`enrol`, `assess`, `payment`, `charge`, `clear`, `promote`).

Five sections: **School Year & Terms**, **Enrollment Periods**, **Requirements**,
**Notifications**, **My Profile**.

**Three things are deliberately absent and are not coming back.** The mockup had
all three:

- **No fee, discount or surcharge rules.** It tied a discount to Early
  Registration and a surcharge to Late Enrollment. Accounting owns assessments,
  discounts, payment plans and balances; it reads these dates like any other
  module. A fee configured here would be a peso figure the office that collects
  it never agreed. A test walks `enrollment_periods`' columns asserting none of
  them is an amount.
- **No financial tolerance.** "Allow re-enrollment if the balance is under ₱500"
  is a real policy a school can have, and MMSC has approved none. Accounting
  answers Cleared or Balance Due and the re-enrollment workflow consumes that.
- **No global SF10 hard stop.** Whether MMSC holds a learner's SF10 is
  `students.sf10_status`; whether it may be *released* is computed live off
  `mmsc.sf10.release_hold_departments`. A school-wide switch blocking enrollment
  on a missing SF10 would apply a policy nobody decided to every learner at once.

**`config/mmsc.php` stays the default; a row is an override — and that is
load-bearing.** Every value here already had a config home, and with the tables
empty the system behaves exactly as it did. A school that has not opened
Settings must not find its academic year unset, and the test suite must not need
seeding before admission works. Four tests pin it from the outside: no school
year configured falls back to config, an empty requirements table leaves the
derived checklist untouched, an unset window is open, and a notice with no row
sends.

**The active school year moves the whole application, and does it without a
hundred edits.** `config('mmsc.academic_year')` is read from over a hundred call
sites and `mmsc.academic_terms.term_*_ends_at` from `AcademicTerm`.
`App\Providers\SchoolSettingsServiceProvider` folds the active year and its term
dates back into those config keys at boot, so every existing call site became
Settings-driven untouched. Rewriting them one by one would have been a wide
mechanical change where a missed site is a screen quietly filed under the wrong
year — the kind of bug nobody notices until a learner is on the wrong register.
It costs no query: `SchoolCalendar` caches the whole settings picture and each
model invalidates it on write (`booted()`), the same discipline
`OnsiteScheduler`'s calendar cache follows.

Activating a year is therefore a deliberate act — confirmed on screen, audited at
**warning** level, and it closes the outgoing year **inside the same
transaction**, because two active rows would leave the system reading whichever
the database returned first. The page reloads afterwards so every screen
re-derives against the new year rather than showing the old year's data under the
new label.

**Three school-year statuses, not four.** `planning` / `active` / `closed`. An
`EOSY_CLOSING` state was considered and dropped: end-of-year already has a
workflow of its own in `enrollment_candidates` and the Year-End & Rollover
screen, and a second school-wide mode is one more thing every screen has to
understand to render correctly. The EOSY *dates* say when that work happens;
they lock nothing.

**Term 3 is not stored.** It ends when the school year does, and two copies of
one boundary eventually disagree. Only `term_1_ends_on` and `term_2_ends_on` are
asked for, and `SettingsController::assertChronology()` checks the whole set as
relationships rather than field by field — "Term 2 has to end after Term 1" is
more use than six independent date validations.

**An enrollment window's state is derived on every read.** `OPEN` / `SCHEDULED` /
`CLOSED` / `NOT SET`, computed from the dates — a stored flag is wrong the
morning a window turns over and would need a job whose only purpose is to fix a
fact the dates already carry. **A window with no dates is open**, because a
school that has set no dates has closed nothing, and refusing a family because an
administrator never opened Settings would be the system inventing a policy.
Clearing both dates deletes the row rather than storing a blank one — an unset
window and a window with no dates are the same fact.

The one gate this puts on a family action is `ReenrollmentController::confirm()`,
and it is deliberately the only one: **confirming intent is still not gated on
clearance**, because telling the school you are coming back is most useful before
the account is settled. What a date can legitimately say is "not yet" or "you
have missed it", and `SchoolCalendar::periodClosedMessage()` names the dates —
"enrollment is closed" with no date is the message that generates a phone call.

**Requirements are one list, read by four modules.** `DocumentRequirement`
resolves by grade level and applicant type with **the most specific scope
winning** — a rule written against "Grade 11, transferee" is a deliberate
exception to the broad one, and reading them in any other order would make the
exception unwritable. `AdmissionApplication::documentChecklist()` still owns
*applicability* (it knows this applicant declared a voucher); a configured row
adds a document the school also wants or marks a derived one optional.
`LearnerImporter` reads the same list, so a learner arriving on an SF1 register
and one arriving through the online form are asked for the same paperwork.

**SF10 is refused as a requirement, and the screen says why.** It moves
registrar-to-registrar on an official request and is never collected from a
family, so a checklist row for it would describe a submission that cannot happen.
`DocumentRequirement::CONFIGURABLE` excludes it, the endpoint refuses it with the
reason, and the Requirements panel renders a note pointing at Student Records and
Document Requests where it actually lives.

**A notification with no row is ON**, the opposite of the `student_clearances`
rule and for the opposite reason: silence on a *sign-off* is nobody having looked
and must never read as approval, while silence here is nobody having changed
anything — and if it meant OFF, deploying the table would silently stop the
school's mail. Switching one off is audited at **warning** level, because
families stop hearing something they used to. One notice cannot be switched off
by this list at all: an email carrying portal credentials always sends
(`$credentials === [] ? 'enrollment_confirmation' : null`), because an account
created with nobody told how to reach it is worse than an extra email.

**My Profile is the viewer's own account and a password change.** Name, email and
role are the Administrator's to change. Audit logging happens automatically
everywhere in the system and is not something this page configures.

**No DepEd order number is stored or hard-coded anywhere in this module.** The
Basic Education Enrollment Policy is reissued periodically — DepEd Order No. 017,
s. 2025 replaced the 2018 issuance two screens used to cite — so a system built
around a specific order goes quietly stale. The tables record the school's own
dates and requirements, which is what actually drives behaviour, and the citation
is left to whoever writes the memo. The two stale references in
`registrar.blade.php` were removed with this work.

### The header search — one box, five record types

`App\Support\GlobalSearch`, served by `Registrar\GlobalSearchController` at
`GET /registrar/search`.

Learners, admission applications, sections, document requests and record
transfers. **It finds things and never changes them**: a hit carries which tab it
lives on and what to open, and the portal navigates to the real screen — the one
that knows how to render and act on that record. The route is GET-only and a test
asserts it.

**Five queries, capped, and only on a real search.** One per record type rather
than a clever union, refusing anything under two characters, six rows per group
plus one extra purely to know whether there are more. The client debounces at
300ms and stamps each request with a sequence number so a slow early response
cannot repaint the panel over a later one — against a remote database at ~270ms a
round trip, a search firing per keystroke would be the slowest thing in the
portal.

**Matching is `lower(column) LIKE lower(term)` on both sides**, because SQLite's
`LIKE` folds ASCII case and Postgres's does not, and the app runs on one in tests
and the other in production. Wildcards in the term are escaped — a search for
`%` is a search for a percent sign, not for the whole register.

Learners are scoped to the active school year; a hit opens the Student Records
drawer, an application opens the Admission Review panel, a section opens its
roster. The two document queues have no per-row drawer, so those land on the
right sub-tab and name the reference rather than dropping the Registrar into a
list of forty rows with no idea which one they searched for.

### Page load — the remote database is the whole cost model

Every page in this app is priced by **how many queries it makes**, not by how
much data they return. The database is Supabase in `ap-southeast-1` and the
measured floor from this machine is:

```
~870ms   to open a connection (TCP + TLS + auth), once per request
~270ms   per query, whatever it returns
```

`select 1` costs 267ms. `select * from students` (49 rows) costs 270ms. So a
missing eager load does not look like a slow query in a profiler — it looks
like forty perfectly ordinary ones, and the page takes thirty seconds.

**The Registrar page was ~30 seconds and is now ~2.4 seconds of server time.**
Four things got it there, in descending order of what they were worth:

1. **Nothing but the first screen is seeded into the page.** `index()` used to
   build all eleven payloads — 47 queries — to render one tab out of ten. It
   now seeds the admission queue only (6 queries); the Dashboard's own second
   wave arrives just after paint, and every other tab is fetched the first time
   it is opened. This is the rule to keep: **a payload belongs in `index()`
   only if the Dashboard's first screen renders it.**
2. **The session and the cache came off the database.** `SESSION_DRIVER=file`
   and `CACHE_STORE=file`: `database` cost a read and a write — ~550ms — on
   *every request in the whole app*, including every background sync fetch.
3. **Three N+1s, all of the same shape** — a per-learner predicate on a list
   screen: `Student::hasOpenCorrectionRequest()` (49 round trips, 14s),
   `Student::canBeMadeOfficial()` reading `directDocuments` (24 round trips,
   6s), and `OnsiteScheduler` counting a day's occupancy one day at a time.
   Each is fixed by eager-loading the relation and having the method prefer the
   loaded copy (`relationLoaded()`), never by caching a result.
4. **`DB_PERSISTENT=true`** reuses the pooled connection between requests, which
   is the ~870ms handshake. Safe only because `.env` points at Supabase's
   **session** pooler (5432), which holds one backend per client connection;
   against the transaction pooler (6543) a reused handle can land on a different
   backend between statements. Revisit it if the host or port changes.

**A `blank()` skeleton is required, not optional.** Every deferred payload has
one — `SectioningPresenter::blank()`, `EnrollmentStatusPresenter::blank()`,
`StudentRecordsPresenter::blank()`, `DocumentRequestPresenter::blank()`,
`RecordTransferPresenter::blank()`, `RegistrarClearancePresenter::blank()`,
`LearnerImportPresenter::blank()`, `ReportCardReviewController::blankPayload()`
— returning the identical key set with the data emptied. An absent key is a
runtime error in Alpine and takes the whole portal down with it; an empty one
is an empty screen. The config-shaped parts (status vocabularies, the Create
Section form's bounds, the transfer method list) are the **real** ones in the
blank, because they cost no query and half the screen's dropdowns are built
from them.

**Every deferred tab shows a loader, and a fetch that fails says so.**
`<x-panel-loader>` is skeleton rows rather than a bare spinner, so the panel
holds its height and the page does not jump. It matters more than it looks: an
empty table and a table that has not arrived are indistinguishable, and a
Registrar reading the first would conclude the school has no sections. Nothing
retries by itself — a request that failed once against a remote database
usually fails again — so the failed state carries a **Try again** button.

**The lazy loading is driven from `init()` and a `$watch` on `activeTab`,
deliberately not from `x-effect`.** An effect tracks every reactive read in its
own body, and `ensureTab()` both reads and writes `srcBusy`/`srcLoaded`, so it
would re-run itself; a failed fetch would then be retried the instant it
finished failing, forever. Loading is tracked **per source** rather than per
tab, because `syncRecords` feeds both the Dashboard's donuts and the Student
Records tab and opening the second must not refetch what the first already has.

**The Dashboard's second wave is one request, not three.** `GET
/registrar/sync/dashboard` returns the roster, the correction queue and the
report cards together. Three would be the tidier shape; each carries its own
framework boot and its own auth query, and **`php artisan serve` on Windows
answers requests strictly one at a time** (`PHP_CLI_SERVER_WORKERS` is
POSIX-only), so parallel calls queue behind each other in development anyway.

**Two things about this machine that are not the app's fault**, worth knowing
before chasing a number that will not move: `artisan serve` is single-threaded
as above, so a page navigation can queue behind the previous page's still
in-flight sync fetch and report a TTFB two or three times the real one — trust
`storage/logs/queries.log` over the browser here. And **OPcache is not loaded
at all** (`extension=opcache` in `php.ini`), so every request recompiles all of
PHP including the ~890KB compiled Registrar view.

**`App\Providers\QueryProfilerServiceProvider`** is how any of this gets
verified: set `DB_PROFILE=true` and every request appends its query count, its
total SQL time and each statement to `storage/logs/queries.log`. Off by
default. Use it before optimising anything — a repeated query shape is an N+1
and wants an eager load; a merely high count wants deferral.

Two tests pin the shape: `the page seeds only the dashboard and leaves the rest
to be fetched` (each deferred key empty on the page and each sync endpoint
answering) and `the master list does not query per learner` (a query-count
ceiling on `StudentRecordsPresenter::payload()`). The second is a guard against
regression, not a budget to tune.

### Real-time sync — Registrar and family portals

Laravel Reverb (a local WebSocket server, `php artisan reverb:start` — bundled into `composer run dev` alongside `serve`/`queue:listen`/`vite`) plus Laravel Echo on the client, scoped deliberately to the flows that are wired to real data today: Admission Review, Sectioning, Enrollment Status, the correction/transfer queues, Document Requests, the Class Adviser's workspace and report-card review, the Guidance Office, the Library, the Canteen, the whole Accounting portal (charges, adjustments, the enrolled-learner ledger, financial clearance and the cashier's drawer), the School Head's clearance board and approvals queue, and the Student/Parent portals that feed them. The Super Admin portal deliberately broadcasts nothing either — a backup, a restore and an incident decision are one person's deliberate acts at a console rather than a queue two people work at once, and its screens refetch on open like every other deferred tab. The remaining fixture screens within Registrar/Student/Parent broadcast nothing — there is no authoritative state behind them yet for an event to point back to.

**Reverb is not started by default in a bare `php artisan serve`**, so a browser console showing repeated `ws://localhost:8080 … ERR_CONNECTION_REFUSED` is Echo retrying a server that isn't running — expected, harmless, and not a symptom of anything in the app. Run `composer run dev` (or `php artisan reverb:start`) to silence it.

**A broadcast is a trigger, never the payload.** `App\Events\SyncBroadcast` (`ShouldBroadcastNow`, event name `sync`) carries only a channel and a list of topic strings — e.g. `registrar:admission-queue`, `family:record` — and nothing about what changed. `App\Support\RealtimeSync` is the one place that fires it: `RealtimeSync::registrar($topics)` on the shared `registrar.workspace` private channel (authorized for `role === 'registrar'` in `routes/channels.php`), `RealtimeSync::student($user, $topics)` / `::parent($user, $topics)` on that account's own `student.{id}` / `parent.{id}` channel, and `::family($studentUser, $parentUser, $topics)` for the common case of firing both at once. Every topic constant is documented on the class itself.

**The receiving side is an Alpine-native stand-in for TanStack Query's invalidate-then-refetch loop** — there is no React/Vue here to hang a real query-cache library off, so `resources/js/sync.js` reimplements the one piece of it this app needs: `sync.register(topic, refetchFn)` and `sync.invalidate(topics)`, which runs every refetch registered for those topics, coalescing a burst of events for the same refetch into one in-flight call. `resources/js/realtime.js` binds a private channel (`onSync(channelName)`), turns its `sync` events into `sync.invalidate(event.topics)` calls, and is the one place connection resilience lives: Echo/Pusher already retries a dropped socket with backoff on its own, but Reverb does not replay events broadcast while offline, so the moment the connection is restored *after actually having dropped*, this fires `sync.invalidateAll()` — every registered refetch, regardless of topic — to catch up on whatever was missed. Both are exposed as `window.MMSCRealtime` (imported once from `resources/js/app.js`) so the portal Blade files' own inline `x-data`/`function xPortalData()` scripts can reach them without a bundler import of their own.

**Every mutating action a topic covers funnels through one `fresh()`-style response helper per controller** (`AdmissionReviewController`, `SectioningController`, `EnrollmentStatusController` all already had one before this existed, for the same "every mutation answers with the whole re-derived screen" reason) — so the broadcast call sits in exactly one place per controller rather than at the end of every action individually, and a newly added action inherits it automatically. `CorrectionReviewController`/`TransferReviewController`/`CorrectionRequestController`/`TransferRequestController`/`PortalPreferenceController` fire `RealtimeSync::family()` alongside the registrar-side topic, since exactly one student is affected and that family is the most likely audience actually watching. Bulk actions that touch many learners at once (Sectioning's `finalize`/`reopen`) deliberately do **not** fan out a family broadcast per affected student — doing that synchronously inside the request would mean one HTTP call firing dozens of individual channel events — so a family only learns of a bulk placement change on their next page load or their own next targeted sync (e.g. filing a transfer request, which does broadcast).

**The client never trusts the socket payload for anything beyond "go refetch."** Each portal exposes one or a few GET JSON endpoints that return exactly what a fresh page load would have seeded — `Registrar\RegistrarSyncController` (`/registrar/sync/{admission-queue,sectioning,enrollment-status,student-records,corrections,transfers}`) and `Portal\FamilySyncController` (`/my/sync/record`) — every one of them built from the same static presenter/payload method the page's own controller `index()` already calls, so a background refetch can never disagree with what a real page load would show. `RegistrarPortalController::queuePayload()` and `ParentPortalController::payload()` were both extracted from their `index()` methods specifically so the sync controllers could reuse them rather than re-deriving the same data a second way.

**Merging a refetch into Alpine state without a real query-cache library needed one structural fix**, not just new methods: `student.blade.php`/`parent.blade.php` originally seeded a plain `const REC` / `const RECORDS` closure variable from `@json(...)`, with getters (`hasRecord`, `stats`, `todo`, `profileCards`, `clearanceDepts`, `record`, …) reading it directly. A closure variable reassignment is invisible to Alpine's reactivity — only a property Alpine's own proxy tracks triggers a re-render — so those getters now read `this._rec` / `this._records`, genuine reactive properties seeded from the same `const` and reassigned wholesale by `syncRecord()`/`syncRecords()` on a `family:record` event. `registrar.blade.php` needed no equivalent fix: its admission-queue/sectioning/enrollment/records/correction/transfer state was already assigned directly onto the Alpine data object (`apps`, `sectionsData`, `enrRows`, `recordsRows`, `corrQueue`, `transferQueue`, …), including an existing `applySectioning(payload)` merge method the sectioning sync handler reuses as-is.

**Form-input protection is structural, not a special guard.** Every portal already kept "data read from the server" (`corrQueue`, `_rec`, `sectionsData`, …) and "what the user is actively typing" (`corrNote`, `trNote`, modal open/selection state, correction-form draft fields) as separate top-level Alpine properties — a refetch handler only ever reassigns the former. A Registrar mid-note on an open correction review, or a family mid-draft on the correction modal, never has that input touched by a background sync, because the sync handlers were written to know nothing about those keys at all rather than to carefully avoid them.

**Known gap:** the Registrar dashboard's "Needs Attention" list, "Oldest Items in Review Queue", "Enrollment Status Breakdown" bars and grade-filter dropdown are still rendered server-side with plain Blade `@foreach`/`@forelse` (not Alpine `x-for`), predating this work — converting them to reactive markup was out of scope here. `registrar:admission-queue` still refreshes the two pieces of that screen that *are* Alpine state (`apps`, `queueFilters`) live; those four widgets only update on the next full navigation.

Two of the five stat cards — **Total Enrolled** and **Temporarily Enrolled** — and the donut that used to be labelled "Student Status Overview" are the exception, and deliberately so. That donut was never actually student status: it was built from `AdmissionApplication::REVIEW_*` (the admission pipeline's own vocabulary), mislabelled, and both it and the two stat cards only counted applications — a batch-imported learner, who never has one, was invisible to all three. They're now Alpine getters (`totalEnrolledCount`, `temporarilyEnrolledCount`, `enrollmentStatusChart`, `studentStatusChart`) reading `recordsRows` — the exact dataset Student Records itself uses and keeps live via `registrar:student-records` — so the Dashboard and Student Records can no longer disagree, and both update the moment either fires that topic. The donut is now genuinely two: **Enrollment Status** and **Student Status** are independent axes (see "Student Records — four status questions, four columns" below) and were never safe to conflate into one chart, so they're two stacked cards in the same dashboard column rather than one list mixing two vocabularies. "Enrollment Status Breakdown" (the bar list, further up the dashboard) is a different, legitimately admission-pipeline-scoped widget and was left untouched.

Verified end to end with a live Reverb server + `php artisan serve` + a real authenticated Playwright session: the private-channel subscription succeeds (`pusher_internal:subscription_succeeded` on `private-registrar.workspace`), and a real mutation through the actual HTTP endpoint (`POST /registrar/sectioning/rebalance`) is delivered back over the socket as `{"event":"sync","data":"{\"topics\":[\"registrar:sectioning\"]...}"}` with zero console errors — the same path a browser tab left open during a shift takes. No automated test coverage yet (`BROADCAST_CONNECTION=null` in `phpunit.xml`, so broadcasting is inert during the test suite by design — the same isolation `MAIL_MAILER=array` gives the email side).

### Testing

`tests/Feature/AdmissionApplicationTest.php` covers the applicant flow (37 tests: field logic, document checklist derivation — including that a declared ESC/voucher document is actually `required` — per-step forward-navigation gating, upload constraints, "To Follow" reason requirements, submission gating, reference-code allocation, the E-Application PDF/print fallback). `tests/Feature/AdmissionReviewTest.php` covers the Registrar side (22 tests: queue entry, role gating, document verification, flag → resubmit → re-queue, lifting a stale resubmission hold, orphaned checklist rows not gating approval, a declared ESC document blocking approval until verified, revoking a subsidy declaration — and that revoking is refused once Accounting has it, the affidavit gate, the full screening → onsite → payment → enrolled path, portal-account issuance per grade band, rejection logging, the expiry/reactivation cycle, and that approving a "To Follow" request always lands on the fixed config deadline regardless of what the request body sends). `tests/Feature/OnsiteSchedulingTest.php` covers `App\Support\OnsiteScheduler` and the onsite-scheduling endpoints (9 tests: the buffer floor, weekends and school-calendar blackout dates being non-operational, `earliestAvailableDate()` skipping both, capacity blocking a day at its configured maximum, rejected/expired applications not occupying a slot, `approve-onsite` rejecting a too-soon date and a full day, a second Registrar unable to exceed capacity on an already-full day, and the capacity-lookup endpoint's response shape). `tests/Feature/SectioningTest.php` covers the student registry, section creation and sectioning (41 tests: the record created at enrollment and its stable student number, grade/strand matching, capacity refusal, assign/unassign, the publish gates, the published lock, dissolve returning learners, auto-balance staying within a matching group; then Create Section — the school year taken from config rather than the request, Grade 1–12 with no Kinder, a strand required at Senior High and dropped below it, a strand stored as its acronym whatever longhand arrived, the same name allowed under two strands but refused case-insensitively within one, **capacity held to 20–30 with 19 and 31 the cases that matter**, **a below-floor refusal naming the finalize rule behind the number**, **the create floor and the finalize floor being the same number derived from one place**, an optional adviser, and the form payload offering exactly what the endpoint accepts; then the refusals — a wrong grade naming both grades, a wrong strand naming both strands, a full section naming the numbers, a finalized one saying so, a legacy lowercase slug still matching a coded section, the assign endpoint reporting the reason rather than a bare failure, a batch saying how many places are left, the unassigned pool distinguishing *no section exists* from *all full* with the counts, and the pool reporting strands as acronyms; then deletion — the message naming how many learners went back to the pool, an empty section not claiming a move nobody made, and a finalized section undeletable without reopening). `tests/Feature/AdmissionPaymentTest.php` covers the Cashier (18 tests: the assessment arithmetic for every subsidy and plan, transferee grade derivation, instalments summing back to the balance, role gating, O.R. sequencing, overpayment and part-payment refusals, the clearance gate, same-day-only voids, and the figure reaching the applicant). `tests/Feature/AdmissionTrackingTest.php` covers the applicant's tracking portal (11 tests: the four gates, replacing a flagged document from the tracker, the student-portal opt-in and where it isn't offered, and the credential hold-back including the login rejection). `tests/Feature/StudentWithdrawalTest.php` covers record corrections and learners leaving (28 tests: the reason requirement and per-field audit, the no-op refusal, LRN format, clearing a middle name, the four MORPS charge bands measured from the first day of classes, no quote without a start of classes, filing setting the status immediately and snapshotting what it replaced, clearance routing that preserves existing sign-offs, completion blocked until every office signs and no longer touching the status, a finalized roster left alone, cancellation restoring the pre-filing status, and the three release-hold indicators — SF10 release computed live off Accounting/Library, financial clearance read off Accounting specifically, and overall clearance requiring every office rather than the absence of a problem). `tests/Feature/StudentRecordsTest.php` covers the record, its sectioning and the class master list (32 tests: the four status axes staying separate, Alumni gated behind Completer, Promoted refused as a current status, SF10 surviving a clearance hold, the seven offices defaulting to Pending, academic history seeded without inventing a result, draft sections invisible downstream, the finalize gate and per-section minimum, dissolve-and-merge, capacity and adviser edits, the shared list, the SF1 export filling DepEd's own workbook, and — the Class Master List — **MMSC's own letterhead template filled rather than redrawn** with its logo intact, **each column restarting its own numbering** where SF1 runs straight through, the tally counting each sex and the total, an unused line keeping its bare number for a late enrollee, **a class larger than the form growing it rather than dropping a learner** with the tally and signature block moving down intact, a signature line left as a placeholder until the school configures a name, and the download arriving as a real .xlsx; plus the two page-load guards — **the page seeding only the Dashboard and every other payload arriving from its own sync endpoint**, and **the master list not querying per learner**). `tests/Feature/StudentDocumentPanelTest.php` covers Documents & Compliance, the SF10 requirement it carries, and the "Confirm Official Enrollment" gate for a batch-imported learner (20 tests: an admission enrollment sourced as Admission with no header badge, an imported learner sourced as Batch Import with the badge shown, an imported learner's checklist visible in the panel with every item required and none of it a stray AdmissionDocument for SF10, a verified imported document reading Verified rather than Missing, an empty panel for a learner with neither route's checklist, SF10 never appearing as a checklist row, the SF10 card defaulting to Not On File with the action offered, creating an outbound SF10 request advancing the requirement to Requested, a request naming other records leaving SF10 untouched, verifying the outbound record marking SF10 On File, verifying a non-SF10 request never fabricating one on file, a fresh request never downgrading a record already on file, **an imported learner unable to be made official while the checklist is unverified**, **one with no checklist raised at all — legacy migration — never held back by nothing to verify**, **verifying every checklist item unlocking the conversion and the endpoint actually converting**, **the endpoint refusing the conversion while a requirement is still unverified**, the toggle endpoint verifying then undoing the same requirement, an unknown `doc_key` refused, an admission-sourced learner carrying no conversion block at all — that act stays on the Enrollment Status screen — and the panel reporting the most recent of several outbound SF10 requests). `tests/Feature/EnrollmentStatusTest.php` covers Temporarily → Officially Enrolled (21 tests: counters read off the roster, the five-way fulfillment state, orphaned checklist rows not holding a learner, receiving with and without a scan, the required verification tick, an upload alone never converting anybody, another flagged document still blocking, the deadline change requiring a reason and restarting the cadence, reminders reaching only families who still owe something and recording what was said at the time, and the automatic schedule firing once per configured point). `tests/Feature/WalkInApplicationTest.php` covers the Registrar's walk-in intake (9 tests: role gating, a fresh draft getting a synthetic walk-in identity, a document presented in person satisfying the requirement with no file, toggling a document back off, submission blocked until every required document is presented, the consent gate, a fully-prepared walk-in landing straight on `awaiting_payment` with `onsite_verified_at` set, cancelling an unsubmitted draft versus a submitted one, and the endpoints 404ing against a non-walk-in application id). `tests/Feature/FamilyPortalTest.php` covers the Student and Parent portals (33 tests: each portal resolving to its own learner and a parent unable to reach another family's child, an unlinked student account still rendering, a correction refused without a document and refused when it matches the record, one open ticket per field, approval writing the column while rejection requires a reason and leaves it alone, a name correction demanding the parts rather than a typed line, a decided ticket never decided twice, a family unable to reach the Registrar's decision endpoints, transfers needing a published section to move from and never crossing grade levels, one open transfer at a time, approval moving the learner and refusing a full section, the parent portal compulsory through Elementary and optional from JHS up and frozen once a learner leaves, grade-band derivation, and the first-login gate — its redirect, its 423 for JSON callers, sign-out always working, the new password never equalling the temporary one, and signing in by student number). `tests/Feature/DocumentRequestTest.php` covers the document request module (33 tests: that a Certificate of Enrollment is gated by nothing and an unpaid balance plus an unreturned book still cannot block it, that Good Moral is not gated by the money offices while Good Standing sweeps all seven, an office that is Not Required never reported as Cleared, an unanswered office reading as Waiting rather than a hold, a hold on a *required* office blocking where an unrelated one does not, a request logged before it is gated, a parent unable to file against another family's child, SF10 refused as a counter request and taking the school-to-school form instead, cancellation allowed before release and refused after, role gating, release refused while an office holds *or* has simply not answered, a fully cleared document releasing and emailing the family, override demanding a reason and recording the holds it bypassed without narrating them to the family, claim closing the request, a hold lifting moving the request on by itself, the outbound follow-up clock starting only at despatch, every follow-up logged with its channel and outcome, receiving and verifying as two separate acts, an inbound request requiring the official request letter, release held by MMSC policy and lifting when it clears, a hold raised between Prepare and Release still stopping the record, acknowledgment after transmittal, each direction's endpoints 404ing against the other, a family's SF10 request becoming a tracked Inbound transfer exactly once, and the queue separating Ready from On Hold from Awaiting Clearance). `tests/Feature/AdviserPortalTest.php` covers the Class Adviser (55 tests, including the year-end sweep — **the attestation entered once and recorded against every learner cleared**, the sweep refused until every item is attested and unable to be short-circuited by a shorter list from the client, **a learner with no submitted result held back and named** where a draft does not count as submitted, a learner mid-withdrawal left to the Exit tab, **a deliberate hold surviving the sweep**, **a Retained learner as clearable as a Promoted one**, the sweep writing only the adviser row and not completing the learner overall, **eligibility re-derived at the moment of writing so a withdrawal filed after the page loaded is caught**, **a held-back learner left with no clearance row at all**, another adviser section unsweepable, the empty case reported rather than claimed as done, the result requirement switchable off, and every learner keeping their own audit entry alongside the batch one; then: role gating, a roster that excludes both draft sections and other advisers' learners while still explaining why the portal is empty, a draft-section learner unreachable by every endpoint, the SF1 export producing DepEd's real workbook rather than a lookalike, clearance refused until every configured checklist key is ticked *server-side* even when the client posts otherwise, a partial checklist still refused, the sign-off writing `student_clearances` and thereby taking the Class Adviser off a gated document's waiting list, one office not clearing the learner overall, reverting requiring a reason, the checklist frozen once signed, a pending withdrawal appearing as an exit task and not double-counted into the year-end sweep, Temporary Enrollment *not* blocking encoding, a draft saving incomplete while submission refuses, a deficient result refused over a sheet with nothing below the passing mark, Completer refused outside an exit grade and offered at one, honors recomputed from config rather than trusted from the form, honors closed to a retained learner, a near miss referred For Review rather than refused, a submitted card locked to the adviser, an adviser unable to approve their own submission, approving writing the permanent record, publishing being a separate act that a family's view depends on, returning needing a reason and reopening the card, an accepted card not accepted twice, a sighting that never verifies or enrolls anybody, an original needing all three physical checks where a photocopy does not, a sighting unwithdrawable once the Registrar has verified, the temporary tile naming the real requirement instead of "SF10", the compliance card hidden when unconfigured and never claiming a DepEd violation when overdue, and encoding progress counting submissions rather than drafts). `tests/Feature/AdviserGradeTest.php` covers term results and the promotion decision they carry (38 tests: role gating and another adviser's learner unreachable, recording an average creating the cycle's card, **an out-of-range average refused at both ends**, **a blank average clearing rather than scoring zero**, re-recording correcting rather than duplicating, a term the learner does not have refused, Senior High recording each of its three terms separately, a passing average suggesting Promoted and a below-passing one Conditionally Promoted, **a passing average at an exit grade suggesting Completer**, **no average producing no suggestion**, **a result contradicting the average needing a written reason**, **Promoted at an exit grade not treated as a contradiction**, submission refused with no average and refused with no action taken, **a deficient result required to name the learning areas needing intervention**, promoting outright clearing a previously named deficiency, a submitted card locking the result with one term's lock leaving the others open, **no adviser route or report-card column collecting a subject, quiz, activity, attendance, component weight, quarter or semester — and the `student_subject_grades` table gone**, the template pre-filled with the class in DepEd's sequence carrying LRN/Learner/Term/General Average/Remarks with the average cell blank, a preview reporting what would happen and writing nothing, a commit writing the results, an unknown LRN and a non-numeric average and an out-of-range average and a repeated LRN each reported against their own row, a blank average leaving the row with nothing to import, a file with no LRN column and one with no General Average column each refused outright, **a mismatched Term column reported but never obeyed**, **a card submitted after the preview still caught at commit**, an import of nothing usable refused rather than reported as done, **an import leaving an existing remark alone when the column is blank**, and the portal reporting readiness and each learner's suggestion off the recorded results). `tests/Feature/GuidancePortalTest.php` covers the Guidance Office (35 tests: role gating on both the portal and the counseling log, **no bulk-clear route existing at all**, routine counseling with several sessions never blocking a clearance, a case defaulting to no clearance impact, a case marked review-required blocking and one marked hold demanding an administrative reason, resolving the last blocking case opening clearance by itself, service hours outstanding until rendered and settling the requirement on the last hour, completion refused while hours are owed, waiving needing a reason, hours refused on anything but community service, a filed withdrawal raising an exit-interview **task** with no case opened and no hold implied, no task at all when the school does not require one, an exit-interview session closing the task, one open exit interview per learner, an unexamined learner reading Pending Review rather than Cleared, a manual hold needing a reason and not lifting itself, withdrawing a decision needing a reason, clearing over an obligation demanding an override reason, the strictness switch turning the gate into advice, a sign-off moving a Good Moral request off its Guidance gate while an outstanding requirement blocks it outright, sequential case numbers, only clearance-impacting cases counted as blocking, and — the confidentiality tests — **counseling notes absent from the Registrar's record payload, the family payload, the document-request queue and the audit log, while the administrative reason is present, and readable inside the Guidance portal itself**). `tests/Feature/LibraryPortalTest.php` covers the Library and its Accounting connection (54 tests: role gating, the loan period read from config, a copy already out refused, borrowing suspended by an overdue item and by the configured loan limit, overdue derived from the due date and never stored, **a late return raising no charge at all where the school has adopted no fine** and posting one once a rate is configured, the fine cap, declaring lost assessing the replacement value plus any processing fee, **a copy with no replacement value declared lost with no money asserted**, damage having to be described, **the Library refused outright when it tries to close a monetary accountability** while closing a non-monetary one itself, **no library route containing `payment` or `waive` and the ledger endpoint 403ing for a librarian**, **no bulk-clear route**, a library assessment reaching the Cashier queue on screen, the payment settling the accountability and opening the clearance with nothing ticked in the Library, a part payment leaving it outstanding, a payment refused above the balance, receipt numbers sequential and kept apart from the admission series, voiding a receipt reopening the accountability while keeping the row, a receipt unvoidable after its own day, a waiver settling the charge and naming its authority while leaving the accountability standing, a waiver refused without an authority, a charge with payments against it unvoidable, the four displayed states, a manual hold not lifting itself, clearing refused while a book is out and re-derived server-side whatever the client posts, issuing a book to a cleared learner moving them back to Requirement Due, the strictness switch turning the gate into advice, reverting re-asserting what is still owed, Force Clear demanding an approved reason and recording the bypassed obligations without deleting them, **an unreturned book blocking Good Standing but not a Certificate of Enrollment and not Good Moral**, **an unreturned book putting SF10 release on hold**, the family seeing their standing and where to settle it, the Registrar seeing the result and reason rather than the circulation history, counters read off the roster, the priority panel naming what waits on Accounting and staying empty when there is nothing to do, the screen saying plainly that no overdue fine has been adopted, a leaver appearing in the exit queue, and a receipt audited under Accounting rather than the Library). `tests/Feature/CanteenPortalTest.php` covers the Canteen and its Accounting connection (53 tests: role gating, an account opened on first use rather than seeded, charges and payments moving the balance in opposite directions, **amounts stored positive with direction taken from the kind**, sequential ticket numbers, money taken having to say how it arrived, the credit limit enforced at the counter, a refund refused above the credit held, a ticket voidable on its own day with the row surviving and unvoidable the day after, **unused prepaid credit never a clearance hold and reported separately from the balance**, **the counter unable to post an adjustment**, **no canteen route containing approve/waive/force and Accounting’s decision endpoint 403ing for canteen staff**, **no Force Clear on the sign-off**, the gate re-derived server-side, posting blocked while a request awaits Accounting, one open request at a time, a waiver capped at the outstanding balance, a request reaching the Cashier screen, Accounting approving a waiver writing exactly one adjustment onto the canteen tape, a waiver approval demanding a named authority where a correction does not, declining needing a reason and leaving the balance standing, a request undecidable twice, a waiver re-checked against the balance at the moment of approval, escalation posting into the shared ledger and refused twice over or with nothing owed, **Accounting receipting the escalated balance closing the canteen account with nothing ticked at the counter**, **voiding that receipt reopening the balance**, the write-back not duplicated by a second payment, the four displayed states, the hold reason naming the figure and never reading "problem", a manual hold not lifting itself, a settled account reading Ready for Sign-Off rather than Cleared, the sign-off recording who and what the balance was, the strictness switch, reverting re-asserting what is owed, a charge after a sign-off moving the learner back, the Canteen clearing only its own office, an unpaid tab blocking Good Standing but not Good Moral and **not** putting SF10 release on hold, the family seeing credit as credit, **the dashboard and clearance screen unable to disagree**, today’s collections counting money taken rather than meals served, and a waiver approval audited under Accounting naming the authority). `tests/Feature/SchoolHeadPortalTest.php` covers the School Head (63 tests: role gating, a School Head with no assignment covering every grade while an assigned one sees only their own band and 404s outside it, **exactly six preceding offices with the School Head not among them** and every counter reading out of six, an unanswered office counting as outstanding, "No holds" said rather than left blank, each office's own reason carried through verbatim, the four displayed states, six-clear reading Ready for Sign-Off rather than Cleared, **signing refused while any office is pending and re-derived server-side whatever the client posts**, **no force/bulk/override route existing at all**, a sign-off writing exactly one department row, withdrawing one needing a reason and logging at warning, a reminder naming the pending offices and changing no clearance, a department unable to raise another department's exception, one open request per kind, a conduct exception carrying no peso figure, **approving authorising without touching the raising office's row**, the full override audit trail including the amount and the snapshot, declining needing a reason, a request undecidable twice, an applied authorisation unreopenable, only the raising office marking one applied, an attachment on the private disk, escalations scoped to the holder's band, **Elementary and JHS finalizing once a year while Senior High finalizes per term, three terms a year**, the cycle named from the grade level and **never as a quarter or a semester**, an unset term calendar reported rather than guessed, the current term read from the calendar, a Senior High learner carrying three separate records in one year, **a Term 1 acceptance not declaring the school year over** while the last cycle writes the permanent record, the School Head accepting and publishing where the adviser may not, **no grade-encoding route in this module**, a sign-off recording the term it covers and a Term 1 one not covering Term 2 while a school-year one never expires mid-year, the School Head last on the withdrawal chain and their signature not closing the case, the dashboard and clearance rows unable to disagree, department progress counted off the real roster, and — the reports — **an empty report saying so rather than producing a hollow PDF**, each empty message naming what is missing and who produces it, the clearance report naming the office holding each learner, the exception report recording every decision made under School Head authority, the academic report carrying completion status and **no grades and no quarter**, the printable fallback rendering without Chromium, an unknown report 404ing, and grade-level filtering). `tests/Feature/AccountingLedgerTest.php` covers the enrolled-learner ledger and Accounting's own sign-off (60 tests: role gating; then the batch-import boundary — **an unassessed learner reading Not Yet Assessed rather than ₱0 owed**, appearing in the Cashier's assessment queue by existing, **an import creating no assessment, payment, balance or clearance row**, and an unassessed learner never counted as financially cleared; then assessment — the proposal read from the fee table, **a draft owing nothing and blocking no clearance**, finalizing being what turns it into money owed and places the hold by itself, an empty assessment unissuable, a grade with no configured rate reported as unconfigured rather than free, a second assessment refused while one stands, an issued one uneditable in place, voiding needing a reason and being audited, and **an assessment with money against it unvoidable**; then payment — **a receipt refused with nothing allocated**, an allocation settling the line it named and leaving the others, **an allocation larger than the liability refused**, a discount line unpayable, a discount reducing the total without being payable, payment refused against a draft or missing assessment, **receipt numbers sequential and shared with the admission book without colliding**, voiding reopening the balance and keeping the row, and a receipt unvoidable after its own day; then the two-source ledger — assessment lines and other offices' charges shown together, **no ledger route settling another office's charge**, **settling a whole assessment leaving a library charge standing**, a charge line naming its owning office, and another learner's liability unreachable; then clearance — an unexamined learner reading Pending Review, a settled one reading Ready rather than Cleared, the four states, **the hold reason naming the figure and never reading "problem"**, clearing over a balance demanding an approved reason and snapshotting the amount, **an authorised sign-off not silently reversed by the balance it covered** while a new charge does move the learner back, a manual hold not lifting itself, a hold needing a reason of real length, withdrawing a decision re-asserting what is owed, the strictness switch, **the sign-off writing only the accounting department**, and **no bulk-clear route existing at all**; then the loop — receipting a library charge lifting the Accounting hold too, and an unpaid charge alone holding it; then the drawer — **a payment never refused for want of an open drawer**, a receipt bound to an open session, **expected cash counting cash receipts only**, closing over an unexplained variance refused, a balanced drawer closing freely, a second drawer refused, submission requiring a close, another cashier's drawer unreachable, **the day's collection reading all three receipt books**, and a voided receipt leaving the day's total; and finally the dashboard — **financially cleared counting sign-offs rather than learners without a balance**, the dashboard and clearance screen unable to disagree, receivables ordered by size and split by source, the completion figure named for financial clearance only, the Registrar seeing the row this office wrote, **an unpaid balance putting SF10 release on hold**, and the sync endpoint matching the page and closed to other roles). `tests/Feature/PromotionRolloverTest.php` covers the year-end rollover (13 tests: the next school year derived rather than configured, a promoted learner becoming a candidate at the next grade, **a retained learner at the same grade**, **a Grade 10 completer needing a strand the family has not chosen and unable to be finalized without it**, a Senior High learner carrying their strand forward, a Grade 12 completer graduating rather than becoming a candidate, **a Conditionally Promoted learner held for remediation rather than guessed at**, a learner with no result reported, a leaver producing nothing, the rollover idempotent, a preview writing nothing while reporting the same verdict, **an outstanding balance not affecting promotion at all**, and **the rollover creating no student record for next year**). `tests/Feature/ReenrollmentTest.php` covers the family confirmation and the Registrar's finalization (18 tests: re-enrollment absent until the rollover reaches the learner, the family seeing their next grade and academic outcome, **Guidance carrying no reason to the family while the money offices get sanitised lines**, a guardian confirming, **an outstanding balance not blocking that confirmation**, a Grade 10 completer required to choose a strand, declining needing a reason, a guardian unable to answer for another family's child, an answered candidacy unanswerable twice, finalizing refused until the family confirms, **finalizing refused while an office holds the learner**, a cleared and confirmed learner enrolled into next year with last year's result cleared off, **finalizing over a hold demanding a reason and audited at warning**, a section from the wrong year or grade refused, a declined candidacy unfinalizable, role gating, and **no family route able to reach the finalization**). `tests/Feature/Sf5ExportTest.php` covers DepEd School Form 5 (15 tests: DepEd's own workbook filled rather than a lookalike with its guidelines intact, the header from the section and config, **the learner row generated from the approved report card rather than retyped**, the LRN keeping its leading zero, **a conditional learner printing the form's own word CONDITIONAL and naming their failed learning areas**, **a learner with no result left blank rather than zeroed**, learners split into the form's two fixed male/female blocks with all three totals, **a transferred-out learner excluded per D.O. 4 s. 2014**, the promotion summary tallying the rows, the achievement table banding by general average, **the band boundaries at 90 / 89 / 75 / 74 falling on the right side**, the adviser signing with an unnamed School Head left blank, **Senior High reading its Term 3 card rather than the current term**, **a section too large for the form refused with the numbers rather than truncated**, and role gating on the download). `tests/Feature/RegistrarClearanceTest.php` covers the Registrar's consolidated matrix (22 tests: the payload separating six preceding offices from the final signatory and the School Head appearing in neither the six nor as a seventh peer, the six in their routed order, a fully cleared learner reading **7 / 7 Complete**, an unanswered office reading Pending rather than On Hold, readiness for the School Head reported apart from being cleared, a hold naming its office and carrying the department's reason verbatim, a hold with no reason saying so, the drawer carrying status/reason/signatory/date per office and **never showing "signed by" against a row nobody signed**, **no mutating registrar route touching clearance**, the sync endpoint matching the page exactly and closed to other roles, only section/grade/strand filters with strand withheld below Senior High, a Senior High row naming its term and no row naming a quarter or a semester, the tally counting holds apart from pending, the School Head card reporting how many await it, an empty roster not dividing by zero, and the page no longer inviting the Registrar to toggle another office). `tests/Feature/AdminPortalTest.php` covers the Administrator (36 tests: role gating; then the boundary — **no `admin.*` route name carrying a department operation** and **no admin route URI mentioning a section**, **a student or parent account refused outright**, **the Administrator unable to be granted grades, promotion or rollover** whatever the request body carries, the default matrix keeping all three at none while the Adviser holds grades `own` and the Registrar holds rollover `full`, and **every stored permission row naming a role the system actually has**; then accounts — a staff account created Pending Activation with a temporary password and `must_change_password`, an administrator unable to change their own status, status changes audited at warning, **re-inviting issuing a fresh credential** because the previous one must not be reusable, a suspended account restored before it can be invited back, and the staff/family split with no family role offered on the create form; then configuration — the school identity falling back to config when nothing is set and **reaching the DepEd exporters** once it is, a profile change audited at warning because it prints on submitted forms, **a grade with learners in it unable to be switched off**, a section ceiling below the finalize floor refused, a ceiling saved and read back with an unconfigured grade still using the system bound, an unoffered grade dropping out of the offered list, Grade 1–12 with no Kinder by default, and sections counted read-only; then fees — an unconfigured rate leaving the assessor on the config table, **a configured rate being what the assessor quotes** while an unconfigured grade still falls back, **clearing a rate removing the row rather than storing a zero**, a rate change audited at warning, and **setting a rate creating no assessment, payment or charge**; then security and audit — attention items derived from real account state with an empty list a real answer, a sensitive role without two-factor reported, and the log filterable by kind and searchable; then health — **every check run rather than asserted**, **an unconfigured backup reading UNKNOWN rather than healthy**, and a mailer that does not deliver not reported as healthy; and finally the page seeding only the Dashboard, the Dashboard carrying no department ledger, and the matrix staying small enough to read). `tests/Feature/SettingsTest.php` covers school-wide settings and the header search (37 tests: role gating on both; **no settings route name reading as an operation** — no enrol, assess, payment, charge, clear or promote; **an unconfigured Settings leaving the system exactly as it was** for the academic year, the document checklist, the enrollment windows and the notifications alike; the active year being what the system files under; a school year having to span two consecutive years; a new year starting in Planning and moving nothing; **activating closing the previous year in the same transaction and audited at warning level**; a closed year unreactivatable; a calendar that runs backwards refused and a term boundary outside the year refused; **Term 3 ending with the school year rather than being stored twice**; the term calendar the Registrar sets driving the current term and an unset one reported rather than guessed; **three school-year statuses and no EOSY mode**; **an unset window being open because nobody has closed it**; the four window states derived from dates; a window needing both ends or neither; clearing both dates removing the row; a closed window naming its dates; **a window carrying no money at all**; an empty requirements table leaving the derived checklist untouched; a rule adding a document and a rule marking one optional; **the most specific scope winning**; **SF10 refused as a requirement and absent from the catalog**; a rule saved with an omitted scope meaning everyone, and removable; **a notice with no row being on**; turning one off audited at warning; an unknown notification key refused; a password change needing the current one, refusing a repeat and a weak one, and audited; and — the search — a too-short query refused, a learner found by name, student number and LRN, results scoped to the active school year, **a wildcard escaped rather than matching the register**, and the route being GET-only). `tests/Feature/LearnerImportTest.php` covers the batch import (46 tests: role gating, the two templates being DepEd's own registers with the school header filled in and the SHS one carrying the term and the combined track-and-strand, **the blank SF1-SHS reading as no learners despite the 1…40 pre-printed down its LRN column**, the register detected rather than declared, a file that is no register refused outright, the single NAME cell split into parts, a flat CSV read by column name despite differing header spelling, **every header coordinate being the anchor of a blank input cell rather than a label**, a register that carries its own track and strand needing nothing typed in the wizard, an LRN of the wrong length refused, **a name-less row reported rather than silently dropped**, a future birth date refused, a grade from the wrong register refused, Senior High demanding a term and a combined "Track - Strand" whose error quotes the exact format, **the Sex column winning over the block it sits in and a blank one falling back to that block**, a section that does not exist refused, an LRN repeated inside the file caught, **uploading creating no learner at all**, the four counters adding up, discarding removing the file, committing creating the learner and their enrollment with the SF1 fields, student numbers allocated and never reissued, the enrollment status being the one the Registrar chose, Senior High carrying its term and both halves of its track/strand, invalid rows left out, a batch uncommittable twice, **a duplicate skipped by default and never creating a second learner**, a duplicate reported as a decision rather than an error, updating requiring explicit confirmation and being audited, **a blank cell never clearing what is on file**, legacy migration raising no checklist and never rewriting a current enrollment or duplicating across years, a new intake's checklist created entirely Pending, **a pending checklist item not being the same thing as a deferred document, and gating the conversion through its own rule instead**, **no assessment, payment or charge created**, the academic-record context created with no result, **nobody cleared**, the learner landing on the adviser's roster and the Registrar's clearance matrix, the audit record carrying everything Step 17 asks for, the error report naming the field and the correction for both invalid rows and duplicates, **a duplicate created after the preview still caught at commit**, and the duplicate-policy switch re-validating on the server). `tests/Feature/SuperAdminPortalTest.php` covers the Super Administrator (41 tests: role gating with an Administrator refused on every endpoint, the Super Administrator landing on their own portal now that it is real, **no `superadmin.*` route carrying a department operation** — no grade, promotion, enrollment, clearance, assessment, payment, section or report card — and the page seeding only the Overview with every other screen answering from its own endpoint; then the banner — **derived rather than asserting all systems normal**, an open incident alone pulling it off healthy, and the headline never better than the worst check below it; then policy — an unconfigured school behaving exactly as before the table existed, saving being what makes a rule bite, **a blank threshold meaning no lockout rather than zero**, **the lockout actually locking an account over real HTTP after the configured failures** and a successful sign-in clearing the count, **two-factor reported against and never claimed as enforced**, and the change audited on the existing severity scale; then backups — **a school with no backup reading UNKNOWN rather than healthy**, the screen saying plainly when this host cannot take one and refusing the button rather than failing at it, a completed backup being what turns the check green, **a backup whose file has gone reported rather than trusted and not offered as restorable**, a failed attempt still recorded, a restore demanding a written reason of real length, and a backup with no file unrestorable however the row reads; then rollover recovery — **only the candidacies one recorded run created removed**, **a candidacy somebody has acted on left exactly where it is**, **no learner record, grade or promotion result touched**, a reason of real length demanded, a run whose candidacies have all been answered refused rather than reported as done, a run unreversable twice, and the reversal audited at warning naming what was not changed; then incidents — a real description and a discovery time in the past required, **a new incident not yet assessed rather than assumed notifiable**, **a critical incident escalating nothing by itself**, both notifiability answers demanding written reasoning, a not-notifiable conclusion recorded as a reasoned position, **a notifiable one audited at warning and still filing nothing**, reporting status unrecordable before the assessment it follows from, the history append-only, a status move needing a note, and **the existing three-level severity scale and never a new one**; and finally the log — a filter over the one append-only trail scoped to infrastructure with the endpoint GET-only, and **the Super Administrator's own actions appearing in it**). `tests/Feature/SecurityTest.php` covers the controls between a stolen password and the school's records (34 tests: the policy screen no longer reporting two-factor as unenforced; **a privileged role without a second factor confined to enrollment** while a role the policy does not cover is untouched; **an unconfigured school behaving exactly as it did before** — enforcement ships off; **the first-login gate running before the second-factor gate**, because a temporary password that travelled through an inbox is not a chosen first factor; enrollment refusing a code that does not match and a matching one issuing recovery codes; **the recovery codes actually reaching the screen** and **showing them not rotating the secret they were just paired with** — two bugs found in a browser, not by the tests; an enrolled account challenged on a new session, a wrong code refused, **a recovery code working once and being spent** and refused the second time, audited at warning; **the gate running ahead of every role and scope decision** — a privileged JSON endpoint answering 423 mid-challenge rather than with the data it guards; signing out working from behind the gate; the secret never serialized and **encrypted at rest**; **holding a second factor derived rather than stored, with `mfa_enabled` gone**; then throttling — repeated guesses at one account stopped, **one password sprayed across thirty accounts caught with not one of them locked**, **only failures counted** so a lab of forty learners signing in is not an attack, a success clearing the per-account limiter and deliberately not the per-address one, a null limit switching a limiter off rather than refusing everybody; then login hygiene — **an unknown account and a wrong password failing with the identical string**, and the session id changing on a successful sign-in; then backups — a dump encrypted and round-tripping exactly with no plaintext in the file, **a truncated backup refused rather than restored** (the one failure here that would look like success), an altered one refused, an empty dump still producing a verifiable file, the capability report saying whether backups are encrypted, and **a restore wrapped in one transaction that aborts on the first error** — both flags, since the second is what makes the first work; then the tiers — **every office that moves a record or takes money required**, the counter roles able to enrol and never compelled, **a family account uncompellable even when the required list is widened to name it** while still able to enrol voluntarily, the three offices added to the required tier confined once enforcement is on, **every portal offering its own account a way to enrol** — availability that depends on knowing a URL is not availability — and the menu never telling a family account it is required; **an already-enrolled account visiting voluntarily given a status screen with a way back** while one the gate is actually holding still goes to the challenge; then the rollout — **enforcement refused outright until the Super Administrator and Administrator have enrolled themselves**, the refusal **naming who is about to be confined** rather than counting them, an acknowledged rollout going through and audited at warning, **switching it back off never gated** because backing out of a bad rollout must not itself require one, and the checklist reporting real enrollment with the two steps only a person can know left as unknown rather than ticked; **no screen still claiming the second factor cannot be enforced** — pinned in both directions, after the stale banner was caught by eye rather than by a test; and finally transport — HTTPS forced when the deployment says so and left alone in local development). `tests/Feature/SchoolCalendarTest.php` covers the school calendar, its announcements and the Word export (18 tests: **two entries allowed on one date** now that the unique index is gone, a multi-day entry covering every day it spans, **an entry with no band applying to every band**; then the regression this expansion could have caused — **an examination day, a graduation and an enrollment period NOT closing onsite scheduling**, a holiday and a Registrar closure still closing it, and a multi-day closure blocking every day of itself; then the document — **an empty year refusing rather than producing twelve blank month grids**, **every day of a five-day entry shaded rather than only its first**, the colour key matching the six fills read out of the school's own template, **a Registrar closure never reaching the handed-out calendar**, and the band named on the document generated for it; and finally announcements — **status derived from the dates with no status column to drift**, a draft reaching nobody whatever its visibility says, a notice with no end date staying live, **one notice serving website, family and staff from one row**, markdown rendered while raw HTML is escaped, the shared vocabulary with the calendar, and **composing a notice never writing a calendar entry**). `tests/Feature/AnnouncementManagementTest.php` covers the Registrar's authoring screen and where what it writes ends up (20 tests: composing a notice, role gating on both screens, publish/unpublish moving dates rather than a flag, deleting a notice removing its public attachments, the screen offering all six calendar categories, an entry accepting a date range and a band, **a Registrar closure never public even when the request asks for it**, the onsite modal's own entrance into the same controller still working unchanged, the shared staff widget reachable by the six offices it serves and withheld from the Registrar and the governance roles, band scoping per adviser — one band, two bands, none recorded — and for the offices that work across the whole school; then the public site — **a public calendar entry reaching Key Dates with no announcement behind it**, a private one never reaching it, **a Registrar closure never a public key date**, a linked notice describing its own row, and **a public entry listed once even when a notice links to it**). Tests run against in-memory SQLite (see `phpunit.xml`) — isolated from the live Supabase database, so `RefreshDatabase` is safe. Migrations guard Postgres-only statements (e.g. `ENABLE ROW LEVEL SECURITY`) behind a `pgsql` driver check so they still run under SQLite.

Layout/visual changes to `apply-now.blade.php` or `e-application.blade.php` aren't caught by these tests — verify them by rendering the real page (production Vite build, not `file://`, since Alpine won't hydrate across origins) and screenshotting with Playwright, or by eye against `php artisan serve`.

The rest of `tests/Feature` and `tests/Unit` are still Laravel's default stubs — no coverage yet for the portal/auth/admin functionality.
