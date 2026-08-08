# Handoff: MMSC School Portal System

## Overview
A full front-end prototype of the **myMMSC Portal** — the online admissions, enrollment, and back-office system for My Messiah School of Cavite (MMSC). It covers the public website, the online application wizard, application status tracking, and 10 role-specific back-office/portal dashboards (Student, Parent, Registrar, Admin, Super Admin, Adviser, Accounting, Canteen, Guidance, Library).

The prototype demonstrates the **full operational flow of a Philippine private-school SIS** (Student Information System): online admission → document verification → payment → enrollment → clearance → re-enrollment, plus the back-office tools (records, sectioning, finance, roles/permissions, audits) that support it.

## About the Design Files
The files in this bundle are **design references built in HTML** — high-fidelity prototypes of look, content, and interaction, not production code to copy directly. All data (students, applicants, ledgers, cases, etc.) is **hardcoded mock data** held in component state/JS arrays, and the few pieces of "shared" data between pages are faked with `localStorage` (see **Cross-Portal Data Flow** below) — there is no real backend, database, or auth.

The task is to **recreate these HTML designs in the target codebase's environment** (e.g., a real web framework with a real backend/database) using that codebase's established patterns — or, if no environment exists yet, choose the most appropriate stack (this kind of multi-role SIS is commonly built as a server-rendered app or SPA + REST/GraphQL API + relational database) and implement the designs there.

## Fidelity
**High-fidelity.** Layouts, copy, colors, typography, icons, states (empty/loading-equivalent, hover, active, disabled, badges) and micro-interactions (dark mode, sidebar collapse, dropdowns, tabs, modals) are all intentionally designed and should be recreated pixel-for-pixel where feasible. Treat all copy text (labels, notices, help text, legal/consent text) as final unless the school states otherwise.

---

## 1. System Map — Roles & Entry Points

| Role | Entry file | Notes |
|---|---|---|
| Public visitor | `School-Landing.dc.html` | Marketing site, no auth |
| Applicant / Parent (applying) | `Apply-Now.dc.html` | Google-sign-in-gated multi-step wizard |
| Applicant / Parent (post-submit) | `Admission-Portal.dc.html` | Status tracker, same Google identity |
| Student | `Student-Portal.dc.html` | Issued only after enrollment, Grades 7–12 by default |
| Parent/Guardian | `Parent-Portal.dc.html` | Primary account; supports multiple children |
| Registrar | `Registrar-Portal.dc.html` | Admissions, records, sectioning, clearance hub |
| Admin / School Director | `Admin-Portal.dc.html` | Accounts, roles & permissions, finance oversight, audit |
| Super Admin | `Super-Admin-Portal.dc.html` | Infra/system-level: server, DB, backups, security logs, account unlocks |
| Class Adviser | `Adviser-Portal.dc.html` | Section roster, grading/promotion, adviser clearance |
| Accounting / Cashier | `Accounting-Portal.dc.html` | Ledgers, payments, vouchers, financial clearance |
| Canteen staff | `Canteen-Portal.dc.html` | Charge accounts, canteen clearance |
| Guidance counselor | `Guidance-Portal.dc.html` | Case records, counseling log, guidance clearance |
| Librarian | `Library-Portal.dc.html` | Circulation, fines, library clearance |

`Portal-Login.dc.html` is the single sign-in gate for all of the above except the public site and applicants (who use Google sign-in inside Apply-Now/Admission-Portal). `Brand-Palette.dc.html` is an internal style reference, not a product screen.

## 2. Primary User Flows

**A. Public visitor → Applicant**
`School-Landing.dc.html` → "Apply Now" → `Apply-Now.dc.html`
1. Sign in with Google (mocked)
2. Intake gate: "Who is filling this out?" (Parent/Guardian vs. Student) + "Have you enrolled at MMSC before?" (New/Transferee vs. Returning/Balik-Aral)
3. If returning → Balik-Aral lookup by LRN/Old Student ID + birthdate → verify record → sent to `Portal-Login.dc.html`
4. If new/transferee → 4-step form: **(1) Program Selection & Education Background → (2) Personal & Family Information → (3) Document Upload → (4) Review & Submit**
5. On submit: reference code issued, record saved (mock) to `localStorage.mmsc_application`
6. Applicant returns anytime via `Admission-Portal.dc.html` (same Google identity) to track status, resubmit flagged documents, manage Student-Portal access, download the E-Application form, or reactivate an expired/waitlisted slot.

**B. Registrar admission pipeline** (in `Registrar-Portal.dc.html`)
Admission Review (verify scans → approve / flag for resubmission / reject) → Enrollment Status (Officially vs. Temporarily Enrolled, pending SF10) → Sectioning (assign approved/paid students to sections) → ongoing Records/Clearance/Requests management → Year-End & Rollover (promote sections, open next S.Y.).

**C. Staff login → role portal**
`Portal-Login.dc.html` → pick Student / Parent / Staff tab → (Staff) choose department → routes to that role's portal file. All authenticated portals share the same shell pattern: collapsible left sidebar with grouped nav, top header (school-year chip, dark-mode toggle, notifications, user menu with **Logout → back to `Portal-Login.dc.html`**), and a main content area driven by an internal `screen` state (client-side view switch, not real routing).

**D. Student/Parent self-service loop**
Dashboard (status summary + "what I need to do") → Clearance Monitor (7 offices) → Document Requests (request → track → history) → Re-enrollment (blocked until clearance = 7/7) → Announcements/Settings. Parent Portal adds a child switcher and "Request correction" / "Request section transfer" modals (Registrar approves these).

## 3. Screen Inventory Per Portal

Each portal below is one `<x-dc>` file with a `screen` state variable that swaps the visible section; sidebar nav items set `screen`.

**Student-Portal.dc.html** — Dashboard · My Information (read-only, registrar-owned) · Clearance Monitor · Documents (Request / My Requests / History tabs) · Re-enrollment · Announcements · Settings. Has an "Archive mode" (tweakable prop) for alumni/transferred-out/withdrawn students: read-only view of past records, active features disabled.

**Parent-Portal.dc.html** — same screen set as Student Portal, plus a child switcher (parents with multiple enrolled children) and two request modals: **Record correction** and **Section transfer** (both routed to the Registrar for approval).

**Registrar-Portal.dc.html** — Dashboard · Admission Review · Enrollment Status · Sectioning · Student Records (master registry — Student No. is the school key, LRN is the DepEd key) · Clearance Sign-Off (consolidated view across 6 departments) · Document Requests (outgoing requests to other schools + incoming from other schools) · Year-End & Rollover · Announcements & School Calendar · Audit Log · Settings.

**Admin-Portal.dc.html** — Dashboard · User Accounts (staff + parent sign-ins) · Roles & Permissions (permission matrix, 4-level access per resource) · Access Requests (new accounts, resets, role changes) · School Configuration · Finance & Fees (oversight, not data entry) · Approvals & Overrides (grade changes, special enrollment, clearance overrides) · Audit Log.

**Super-Admin-Portal.dc.html** — Overview (system health) · System Setup (server/DB/security policy) · Admin Accounts & Unlocks (can unlock ANY locked account, incl. Admin) · Database Backups · Security Logs. This is the infra/top-tier role, distinct from the school-operations "Admin".

**Adviser-Portal.dc.html** — Dashboard · Advisory Class Roster (DepEd School Form 1) · End-of-Year Promotion (School Form 5 — general average, action taken, honors, SF9 attach) · Clearance Sign-Off (adviser + classroom property) · Transferee Verification · Settings.

**Accounting-Portal.dc.html** — Dashboard · Student Ledgers · Record Payment (encode OTC collections, issue receipts) · Admission Payments (down payments for applicants awaiting clearing) · Vouchers & Subsidies (ESC/QVR filing → submitted → credited) · Financial Clearance (toggle per student) · Fee Certifications · Daily Collection Report ("drawer" close/submit) · Settings.

**Canteen-Portal.dc.html** — Dashboard · Charge Accounts · Post Transaction (top-up/payment/meal charge) · Canteen Clearance · Canteen Certifications · Settings.

**Guidance-Portal.dc.html** — Dashboard · Case Records (discipline referrals, status Open/Resolved) · Counseling Log (session notes: routine/discipline/parent/exit) · Guidance Clearance · Settings.

**Library-Portal.dc.html** — Dashboard · Circulation Records (loans/returns/fines) · Circulation Desk (issue book, blocked if overdue/fines outstanding) · Library Clearance · Settings.

## 4. Core Business Logic & State Machines

**4.1 Admission application status** (`Apply-Now.dc.html` writes it, `Admission-Portal.dc.html` and `Registrar-Portal.dc.html` read/advance it)
`pending_review` → `for_resubmission` (registrar flags a document; loops back to `pending_review` on re-upload) → `approved_onsite` (cleared digitally, needs on-site original-document check + payment) → `enrolled` / `temp_enrolled` (enrolled but SF10/Form 137 from previous school still pending). Side states: `expired` (slot forfeited — no physical follow-through) and `waitlisted` (grade level full; both reachable via a "Reactivate/Re-apply" action). `temp_enrolled` vs `enrolled` matters because DepEd rules (Order No. 54 s.2016 & No. 11 s.2018) require permanent records to transfer school-to-school only, so it gates full status until that arrives.

**4.2 Seven-office clearance** (used identically across Student, Parent, Registrar, Adviser, Accounting, Canteen, Guidance, Library portals)
Offices: **Accounting/Cashier, Registrar, Canteen, Guidance, Librarian, School Head, Class Adviser.** Each has a per-student state: `ok` (cleared), `pend` (awaiting sign-off / no action needed from student), or `hold` (blocking, with a reason + how-to-resolve note). A student's clearance is "complete" only when all 7 are `ok`. Clearance completeness gates: releasing clearance-gated documents, and unlocking **re-enrollment** for the next school year.

**4.3 Document requests** (Student/Parent-filed, Registrar-fulfilled)
Catalog entries are one of: normal (processed on the stated turnaround), **clearance-gated** (logged immediately but held at "On hold — clearance pending" until all office holds clear), or **restricted** (SF10/Form 137 — cannot be requested by the student at all; must be a school-to-school transmittal). Request lifecycle: Submitted → Clearance check (skipped/passed/blocked) → Processing → Ready for release (claim in person with school ID).

**4.4 Financial**
Per-student ledger = assessed fees − payments = balance. Admission payments have their own small state machine: `Awaiting Payment` → `Payment Cleared` → `Temporarily Enrolled`. Vouchers/subsidies (ESC / QVR): `For filing` → `Submitted` → `Credited`.

**4.5 Sectioning & Year-End Rollover** (Registrar)
Unsectioned approved/paid students are assigned to a section (with capacity and an adviser). At year end, each Adviser logs a General Average, an Action Taken (Promoted / Conditionally Promoted — requires listing subjects to complete / Retained), and academic honors per student (SF9); the Registrar then rolls the school year over (closes current S.Y., opens the next), which is what unlocks re-enrollment for continuing students.

**4.6 Roles & permissions** (Admin Portal)
Roles observed: **Admin/School Director, Super Admin (separate top tier), Registrar, Principal, Teacher (incl. Class Adviser), Cashier/Finance, Guidance, Librarian, Property Custodian, Canteen.** Permissions are modeled as a matrix (capability × role) with 4 access levels per cell: **Full access / Own records only / View only / No access.** Security policy marks Admin, Registrar, and Cashier roles as requiring mandatory two-factor authentication; Principal is recommended; others optional.

## 5. Suggested Data Model
Inferred entities a real backend needs (fields are the illustrative set seen in the mock data, not exhaustive):

- **Applicant** — refCode, name, email (Google identity), gradeLevel, applicantType (New/Transferee/Balik-Aral), track/strand (SHS), voucherStatus, documents[], status (see 4.1), flaggedNote, submittedAt, portalChoice (student-login granted y/n).
- **Student/Learner** — studentNo (school key), LRN (DepEd key), name, DOB, sex, grade & section, adviser, guardian(s), address, enrollmentRemark (e.g. "Awaiting SF10"), archiveStatus (Transferred Out / Withdrawn / Graduated) for alumni.
- **Guardian/Parent account** — one account can link multiple Students (siblings).
- **ClearanceRecord** — studentId × office (7 fixed offices) → state (ok/pend/hold) + reason + updated date.
- **DocumentRequest** — studentId, docType, purpose, copies, note, status, activity log, blockers[].
- **LedgerEntry / Transaction** — studentId, type (assessment/payment/charge), amount, mode, date, OR/receipt number.
- **Voucher** — studentId, type (ESC/QVR), status (For filing/Submitted/Credited).
- **Section** — level, strand, capacity, adviser, roster.
- **Case (Guidance)** — studentId, status (Open/Resolved), referral details.
- **CounselingSession** — studentId, type, date, notes.
- **Loan (Library)** — studentId, title/accession no., dueDate, returned bool, fine.
- **CanteenAccount** — studentId, balance, transaction log.
- **Account/User** — name, email, role, assignment/department, status (Active/Locked), MFA bool, lastLogin.
- **Permission** — role × capability → access level.
- **AuditLogEntry** — timestamp, actor, role, action, object, severity — append-only.
- **Announcement** — tag, title, body, date, author, pinned bool.

## 6. Cross-Portal Data Flow (mocked — replace with real API/DB)
Two `localStorage` keys stand in for what should be real backend records shared across users/sessions:
- `mmsc_application` — written by `Apply-Now.dc.html` on submit; read and updated by `Admission-Portal.dc.html` (resubmission, reactivation, portal-access choice).
- `mmsc_admission_clearance` — written by `Accounting-Portal.dc.html` when an admission down-payment is cleared; read by `Registrar-Portal.dc.html` to pull financial clearance into enrollment finalization.

In production these become real writes/reads against the Applicant and ClearanceRecord tables (or equivalent API calls), visible across actual user sessions and devices — not a single browser's local storage. Every other "shared" number seen in the prototype (dashboard counts, clearance status, ledger balances, etc.) is currently hardcoded per-file and needs to come from the same backing store instead.

## 7. Design Tokens

**Color palette** (from `Brand-Palette.dc.html`):
- Deep Navy `#0D4C8F` — primary brand color, headers, primary buttons
- Sky Blue `#55AFE1` — accents on dark backgrounds (eyebrow labels)
- Primary Blue `#2081C5`
- Gold/Orange `#F29C35` — secondary accent (CTAs like "Apply Now", progress highlights)
- Pale Tint `#E1EFF3` — light backgrounds

Status colors used consistently across all back-office portals: green `#16a34a`/`#22c55e` (cleared/ok/active), amber `#d97706`/`#f59e0b`/`#a16207` (pending/warning), red `#dc2626`/`#b91c1c` (hold/error/locked).

**Typography:**
- Public/marketing & applicant-facing pages (`School-Landing`, `Portal-Login`, `Apply-Now`, `Admission-Portal`, `Brand-Palette`): headings in **Source Serif Pro** (600/700/800/900), body in **Source Sans 3** (400–700).
- Authenticated back-office/portal dashboards (`Student`, `Parent`, `Registrar`, `Admin`, `Super-Admin`, `Adviser`, `Accounting`, `Canteen`, `Guidance`, `Library`): **Poppins** (400–700) throughout, with the **Solar** icon set (via Iconify) for all UI icons.

**Other patterns:** cards use `border-radius: 8–16px` with a `1px` neutral border rather than heavy shadows; dashboards use a fixed 68–72px header height and a sidebar that collapses to 72px icon-only with hover-expand and delayed icon tooltips; a dark-mode toggle exists on the public site and on Student/Parent/others via CSS filter-invert rather than a real dark palette (fine for the prototype; a real dark theme should use dedicated dark tokens).

## 8. Assets
- `messiah-logo.png` — school logo/seal, used throughout.
- `hero-photo.jpg`, `img6-ms0h608q-ummb.jpg`, `img8-ms0j5mv7-iyk9.jpg`, `img8-ms14hje6-qbwc.jpg` — placeholder photography (campus/students) used on the landing page hero, about section, gallery, and login background. These are stand-ins; replace with real school photography.
- Several `<image-slot>` placeholders throughout the landing page (facilities, leadership headshots) have no image yet — a drop target only.

## 9. Files In This Bundle
- `Portal-Login.dc.html`, `School-Landing.dc.html`, `Apply-Now.dc.html`, `Admission-Portal.dc.html` — public/applicant flow
- `Student-Portal.dc.html`, `Parent-Portal.dc.html` — learner/guardian self-service
- `Registrar-Portal.dc.html`, `Admin-Portal.dc.html`, `Super-Admin-Portal.dc.html`, `Adviser-Portal.dc.html`, `Accounting-Portal.dc.html`, `Canteen-Portal.dc.html`, `Guidance-Portal.dc.html`, `Library-Portal.dc.html` — staff back-office
- `Brand-Palette.dc.html` — internal color/type reference
- Image assets: `messiah-logo.png`, `hero-photo.jpg`, `img6-ms0h608q-ummb.jpg`, `img8-ms0j5mv7-iyk9.jpg`, `img8-ms14hje6-qbwc.jpg`

`support.js` and `image-slot.js` are internal to the prototyping tool that built these files (component runtime + drag-drop image placeholder) — they are **not** meant to be ported into the real codebase; the developer should open each `.dc.html` file directly in a browser to see it render, then rebuild the markup/logic natively in the target stack.
