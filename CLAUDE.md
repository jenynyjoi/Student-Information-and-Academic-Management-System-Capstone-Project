# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

SISAM — a Laravel 12 + Alpine.js school information/portal system for "My Messiah School of Cavite" (MMSC).

Two halves:

- **Public** — the marketing site (`school-landing`), the unified login page (`portal-login`), password reset, and the **Online Admission** application (`apply-now`, Google sign-in + real persistence). These are fully wired.
- **Role-gated portals** — Admin, Registrar, Student, Accounting, Parent, Class Adviser, Guidance, Library, Canteen, Super Admin. All built out behind the single login page, but only the Admin Portal is backed by real data; the rest are static mockups (see below).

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

Seeded users (see `database/seeders/DatabaseSeeder.php`) all use password `password`: `student@mmsc.edu.ph`, `parent@gmail.com`, `registrar@mmsc.edu.ph`, `admin@mmsc.edu.ph`, `superadmin@mmsc.edu.ph`, `adviser@mmsc.edu.ph`, `accounting@mmsc.edu.ph`, `canteen@mmsc.edu.ph`, `guidance@mmsc.edu.ph`, `library@mmsc.edu.ph`. A few more `User` rows (`principal@mmsc.edu.ph` and others) have `role => null` — no login, but they still appear in the Admin Portal's account roster via `staff_title`.

**DB connectivity**: `DB_CONNECTION=pgsql` against Supabase. This machine cannot reach IPv6-only direct hosts (`db.<ref>.supabase.co`) — `.env` must point at the Supabase **session pooler** host instead, or `migrate`/`serve` will fail with an "Unknown host" error that looks like a config problem but is a network-layer one.

Supabase is remote, so every query is a network round-trip — a single request can take a second or more. Don't mistake that latency for a hang when testing.

**Row Level Security**: Supabase auto-exposes every `public` table through its Data API, so its linter flags any table without RLS. `2026_08_08_103649_enable_row_level_security_on_public_tables` turns RLS on for all existing tables, and each new migration should do the same for the tables it creates (see the admission migrations for the pattern). There are deliberately **no policies** — the app connects as `postgres`, which owns the tables and bypasses RLS entirely, so this only closes off the public Data API. If the project ever starts using Supabase's client SDK directly, real policies become necessary.

**Env that must be set for full functionality** (beyond the Laravel defaults): `MAIL_*` for password-reset email, and `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` for Online Admission. Both degrade gracefully — mail falls back to the `log` driver, and the admission page renders a "not configured" notice instead of the sign-in button.

## Architecture

### Roles and routing (`config/mmsc.php`)

Every `User.role` value (`student`, `parent`, `registrar`, `admin`, `super_admin`, `adviser`, `accounting`, `canteen`, `guidance`, `library`) maps to a `tab` (which login tab it belongs under: student/parent/staff), a display `label`, and a `route` name. All ten roles currently have a `route` and a built portal; the `route => null` / "coming soon" fallback in `AuthController::login` only kicks in for a role with no portal, which doesn't happen today but is still the mechanism to know about before removing a portal or adding a new role.

`User.role` (auth/portal access) and `User.staff_title` (display label, e.g. "Teacher", "Principal") are independent — some staff (Principal, most Teachers, Property Custodian) have `role => null` and thus no login of their own, but still show up in the Admin Portal's account roster because they exist as `User` rows with a `staff_title`.

Route protection: `bootstrap/app.php` registers `role` as an alias for `EnsureUserHasRole` (`App\Http\Middleware`), used as `->middleware(['auth', 'role:admin'])` etc. in `routes/web.php`. Guests are redirected to `/portal-login`; authenticated users hitting `/` are redirected to their role's portal via `redirectUsersTo`.

`PreventBackForwardCache` middleware is applied globally to the `web` group — for any authenticated request it forces `Cache-Control: no-store`, so the browser's back/forward cache can't resurrect an authenticated page's DOM after logout (Laravel's default `no-cache, private` header is not sufficient to opt out of bfcache).

### Password reset

Real, working flow on Laravel's standard password broker (the `password_reset_tokens` table already existed in the base schema — no extra migration was needed).

`PasswordResetLinkController` (`GET/POST /forgot-password`) always reports success whether or not the address exists, so the form can't be used to enumerate accounts. `NewPasswordController` (`GET/POST /reset-password/{token}`) enforces min-8 + uppercase + digit, mirroring the live checklist in `reset-password.blade.php`. Both views share the login page's chrome, and `forgot-password.blade.php` doubles as the "Check Your Email" and "Password Updated" confirmation screens, switched on `session('status')`.

**Branded email.** `User::sendPasswordResetNotification()` is overridden to send `App\Notifications\ResetPasswordNotification` instead of Laravel's generic default, rendering `resources/views/emails/reset-password.blade.php` — table-based, inline-styled, MMSC blue. The logo is **inlined as a base64 data URI** (from `public/images/messiah-logo-email.png`, a downscaled copy) rather than linked: email clients fetch remote images from the recipient's side, so an `asset()` URL pointing at localhost renders broken for every real recipient.

### Mail

`MAIL_MAILER=smtp` through Gmail, authenticated with a Google **App Password** (not the account password; requires 2-Step Verification). Switch `MAIL_MAILER=log` to send mail to `storage/logs/laravel.log` instead — useful when you want the reset link without delivering anything. For production this should move to a transactional provider rather than a personal Gmail account.

### Portal pages: server-rendered Alpine "mega-components"

Each portal (`resources/views/portal/{admin,registrar,student,accounting,parent,adviser,guidance,library,canteen,superadmin}.blade.php`) is one large Blade view whose entire UI is a single Alpine component: a big `x-data` object holding all screen state, computed `get ...()` accessors, and action methods, driving `x-show`'d "screens" instead of separate routes/pages. These files are large (1000s of lines) by design — grep for the relevant `screen === '...'` block or Alpine method name rather than reading top-to-bottom.

**Admin Portal is wired to real data.** `AdminPortalController::index()` queries `User`/`Capability`/`RolePermission`/`AuditLog`/`AccessRequest` and passes them as PHP arrays (`$accountsRaw`, `$permsRaw`, etc. — see the comment at the top of `admin.blade.php` for the exact row-array shape of each) into the Alpine data via `@json(...)`. Mutations go through small JSON endpoints (`app/Http/Controllers/Admin/*Controller.php`, e.g. `UserAccountController`, `RolePermissionController`, `AccessRequestController`) hit with `fetch()` from Alpine methods, and every mutating action writes an `AuditLog::record(action, subject, kind, severity)` entry.

**Every other portal (Registrar, Student, Accounting, Parent, Adviser, Guidance, Library, Canteen, Super Admin) is currently a static mockup** — their routes (`routes/web.php`) return the view directly with no controller/data, and all state (rosters, ledgers, clearance, loans, transactions, backups, logs, etc.) is hardcoded inside each Alpine `x-data` block (or a `function xPortalData() {...}` factory — see the gotcha below). Treat that data as fixtures, not a real data flow, until each is wired up like the Admin Portal. The Parent Portal additionally simulates multiple linked children via a `KIDS` array and an `activeChild` getter keyed by `childIdx` — most of its screens (profile, clearance, documents, re-enrollment) read from `activeChild` rather than a single fixed student.

**Department clearance portals (Accounting, Guidance, Library, Canteen) share one clearance/sign-off pattern.** Each has: an `isCleared(r)` check that falls back to a computed "no outstanding balance/item" rule unless manually overridden; a `toggleClearance(r)` that blocks with a `flash()` toast if the record isn't eligible and strict mode is on; and a shared confirm-dialog Alpine block (`confirm`, `overrideReason`, `confirmNeedsReason`, `confirmReasonOptions`, `commitClearance()`) for the revert/clear/bulk-clear flows, plus a parallel "Withdrawal Clearance Tasks" queue (`wdTasks`/`wdCleared`) gated the same way — each of these four is one of the seven department sign-offs (Accounting, Registrar, Canteen, Guidance, Librarian, School Head, Class Adviser) the Registrar needs before releasing report cards each quarter. When adding a fifth, copy the confirm-modal markup and `toggleClearance`/`commitClearance` methods from `canteen.blade.php` or `guidance.blade.php` rather than reinventing it. Note the override-reason UI in the confirm modal is currently unreachable through the normal per-row toggle (it always blocks first with a toast when the record isn't eligible) — that's intentional fidelity to the source design-handoff mockups, which gate it behind a `clearanceRequiresX` prop that defaults to strict and isn't exposed in these static Blade ports.

**Super Admin Portal uses different chrome.** Its sidebar and header are permanently dark navy (`#0b1224` → `#111827` gradient, `#fde047` yellow accent) instead of the blue chrome every other portal uses — a deliberate visual signal that this is the IT-owner role sitting above Admin. The main content area (cards, tables) still uses the same light styling as other portals; only the sidebar/header shell differs. It also has no header search bar, no dark-mode toggle, and a simpler user menu (Sign out only) — don't copy those omissions into other portals, and don't add them to Super Admin without checking the design handoff first.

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

**Where the field logic lives.** `AdmissionApplication` holds the domain constants (`GRADE_LEVELS`, `SHS_STRANDS`, `DOCUMENT_DEFS`, `GRADE_DOCUMENTS`) and derives the per-applicant document checklist — grade level determines the base set, transferees additionally owe Form 137/SF10 and a good-moral certificate. `AdmissionApplicationController` enforces the conditional rules: strands are cleared when the program isn't SHS or the strand doesn't belong to the chosen track, vouchers only exist for JHS/SHS, transfer fields are transferee-only, mobiles are normalised to 11 digits.

**Two-tier validation, by design.** Per-step saves are *draft-tolerant* (enums and formats are enforced, presence is not) so a half-finished form can be saved and resumed. The full required-field ruleset only runs in `validateForSubmission()` at submit time. Anything that must be required needs adding there, not just to the step rules.

Reference codes (`MMSC-2026-00001`) are allocated at submit inside a locking transaction. Submitted applications are frozen — `guardEditable()` rejects further edits.

**Front-end contract.** `apply-now.blade.php` seeds Alpine from `window.__admission` (set in a `<script>` block, per the `@json()` gotcha above). All form state lives in a single `f` object whose keys are exactly the DB column names, so saving is `JSON.stringify(this.f)`. `present()` in the controller defines that shape — change both sides together. The view resumes the applicant to their saved step on load.

Still front-end-only within this page: the Balik-Aral / returning-student lookup, the E-Application PDF, and "Track My Application".

### Testing

`tests/Feature/AdmissionApplicationTest.php` covers the admission flow (18 tests: field logic, document checklist derivation, upload constraints, submission gating, reference-code allocation). Tests run against in-memory SQLite (see `phpunit.xml`) — isolated from the live Supabase database, so `RefreshDatabase` is safe. Migrations guard Postgres-only statements (e.g. `ENABLE ROW LEVEL SECURITY`) behind a `pgsql` driver check so they still run under SQLite.

The rest of `tests/Feature` and `tests/Unit` are still Laravel's default stubs — no coverage yet for the portal/auth/admin functionality.
