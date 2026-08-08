# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

SISAM — a Laravel 12 + Alpine.js school information/portal system for "My Messiah School of Cavite" (MMSC). A public marketing site (`school-landing`) plus role-gated portals — Admin, Registrar, Student, Accounting, Parent, Class Adviser, Guidance, Library, Canteen, and Super Admin — all built out, behind a single unified login page.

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

## Architecture

### Roles and routing (`config/mmsc.php`)

Every `User.role` value (`student`, `parent`, `registrar`, `admin`, `super_admin`, `adviser`, `accounting`, `canteen`, `guidance`, `library`) maps to a `tab` (which login tab it belongs under: student/parent/staff), a display `label`, and a `route` name. All ten roles currently have a `route` and a built portal; the `route => null` / "coming soon" fallback in `AuthController::login` only kicks in for a role with no portal, which doesn't happen today but is still the mechanism to know about before removing a portal or adding a new role.

`User.role` (auth/portal access) and `User.staff_title` (display label, e.g. "Teacher", "Principal") are independent — some staff (Principal, most Teachers, Property Custodian) have `role => null` and thus no login of their own, but still show up in the Admin Portal's account roster because they exist as `User` rows with a `staff_title`.

Route protection: `bootstrap/app.php` registers `role` as an alias for `EnsureUserHasRole` (`App\Http\Middleware`), used as `->middleware(['auth', 'role:admin'])` etc. in `routes/web.php`. Guests are redirected to `/portal-login`; authenticated users hitting `/` are redirected to their role's portal via `redirectUsersTo`.

`PreventBackForwardCache` middleware is applied globally to the `web` group — for any authenticated request it forces `Cache-Control: no-store`, so the browser's back/forward cache can't resurrect an authenticated page's DOM after logout (Laravel's default `no-cache, private` header is not sufficient to opt out of bfcache).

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

### Testing

`tests/Feature` and `tests/Unit` currently only contain Laravel's default example stubs — there is no real test coverage yet for the portal/auth/admin functionality.
