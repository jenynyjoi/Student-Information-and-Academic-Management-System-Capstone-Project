<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Active School Year
    |--------------------------------------------------------------------------
    |
    | The year new admissions, students and sections are created under. It must
    | match the default on `admission_applications.academic_year`; roll both at
    | the same time when the school year turns over.
    |
    */

    'academic_year' => env('MMSC_ACADEMIC_YEAR', '2026-2027'),

    /*
    |--------------------------------------------------------------------------
    | School identity
    |--------------------------------------------------------------------------
    |
    | What MMSC is called on official DepEd forms. The SF1 School Register
    | header is filled from here, so these must match the school's registration
    | exactly — a School ID typed differently on each export is an audit finding.
    |
    */

    'school' => [
        'name' => env('MMSC_SCHOOL_NAME', 'My Messiah School of Cavite'),
        'deped_id' => env('MMSC_DEPED_SCHOOL_ID', ''),
        'division' => env('MMSC_DIVISION', ''),
        'district' => env('MMSC_DISTRICT', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Portal Roles
    |--------------------------------------------------------------------------
    |
    | Maps each account role to its login-tab grouping, portal route name,
    | and display label. Roles without a "route" yet don't have a portal
    | view built out; login succeeds but redirects to a "coming soon" page.
    |
    */

    'roles' => [
        'student' => ['tab' => 'student', 'label' => 'Student', 'route' => 'student.portal'],
        'parent' => ['tab' => 'parent', 'label' => 'Parent', 'route' => 'parent.portal'],
        'registrar' => ['tab' => 'staff', 'label' => 'Registrar', 'route' => 'registrar.portal'],
        'admin' => ['tab' => 'staff', 'label' => 'Admin', 'route' => 'admin.portal'],
        'super_admin' => ['tab' => 'staff', 'label' => 'Super Admin', 'route' => 'superadmin.portal'],
        'adviser' => ['tab' => 'staff', 'label' => 'Class Adviser', 'route' => 'adviser.portal'],
        'accounting' => ['tab' => 'staff', 'label' => 'Accounting', 'route' => 'accounting.portal'],
        'canteen' => ['tab' => 'staff', 'label' => 'Canteen', 'route' => 'canteen.portal'],
        'guidance' => ['tab' => 'staff', 'label' => 'Guidance', 'route' => 'guidance.portal'],
        'library' => ['tab' => 'staff', 'label' => 'Library', 'route' => 'library.portal'],
        'school_head' => ['tab' => 'staff', 'label' => 'School Head', 'route' => 'schoolhead.portal'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Admission Document Policy
    |--------------------------------------------------------------------------
    |
    | Conditional documents are hidden unless MMSC actually requires them for a
    | given applicant, so nobody is asked to upload paperwork DepEd doesn't ask
    | for. Each entry is a list of context tokens; a token matches when it
    | equals the applicant type ("new", "transferee"), the entry grade level
    | ("elem", "jhs", "shs"), or the pair ("shs:new").
    |
    | Leave a list empty to switch that document off entirely.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | PDF Rendering
    |--------------------------------------------------------------------------
    |
    | The E-Application form is printed by headless Chromium via
    | scripts/render-pdf.cjs, so the PDF matches the on-screen sheet exactly.
    | Set NODE_BINARY when `node` isn't on the web server's PATH. If Node or
    | Chromium is unavailable the download falls back to the printable page.
    |
    */

    'pdf' => [
        'node_binary' => env('NODE_BINARY', 'node'),
    ],

    'admission' => [
        'documents' => [
            // Collected from transferees. Add e.g. 'shs:new' only if MMSC
            // decides to ask incoming Grade 11 learners for it too.
            'good_moral_for' => ['transferee'],

            // Off by default: DepEd does not require a completion certificate
            // for ordinary Grade 7 / Grade 11 entry — the SF9 already proves it.
            'completion_for' => [],
        ],

        /*
        | Application validity. This is an MMSC house rule, NOT a DepEd one:
        | a submitted application that never reaches enrollment goes
        | "Expired / Forfeited" this many days after submission, freeing the
        | slot. Set to null to switch expiration off entirely.
        */
        'validity_days' => 60,

        /*
        | Days after submission on which the applicant is reminded that their
        | application is still open. Driven by admission:lifecycle; each day
        | fires at most once (see `last_reminder_day`).
        */
        'reminder_days' => [3, 7, 14, 30, 60],

        /*
        | Outstanding-document reminders, for a learner who is already
        | Temporarily Enrolled and still owes MMSC a deferred document.
        |
        | Each entry is a number of days relative to the Registrar's submission
        | deadline: positive is before it, 0 is deadline day, negative is
        | overdue. Driven by admission:lifecycle, at most one per run per
        | document (see `admission_documents.last_reminder_day`). The Registrar
        | can always fire an immediate one from "Send Reminder to All".
        |
        | Set to an empty list to switch automatic reminders off; the manual
        | button keeps working.
        */
        'document_reminder_days' => [14, 7, 3, 1, 0, -3, -7],

        /*
        | How close to the submission deadline an outstanding document starts
        | reading as "Due Soon" rather than "Pending" on the Enrollment Status
        | screen.
        */
        'document_due_soon_days' => 7,

        /*
        | Documents whose "To Follow" approval defaults to also requiring a
        | signed Affidavit of Undertaking. The Registrar can still tick or
        | untick the box per applicant — this only sets its initial state, so
        | the affidavit is never silently demanded for every deferral.
        */
        'affidavit_default_for' => ['sf9'],

        /*
        | The MMSC-wide, non-editable deadline for every "To Follow" document
        | this school year — replaces the Registrar's former per-applicant
        | date picker, so every family is held to the same cutoff. Must be
        | rolled forward each year, same as `withdrawal.classes_open_at`.
        */
        'to_follow_deadline' => env('MMSC_TO_FOLLOW_DEADLINE', '2026-08-31'),

        /*
        | Onsite verification scheduling. A submitted application is offered
        | a submission window that opens `buffer_days` calendar days after
        | approval — families need lead time to prepare originals — and
        | spans `window_operational_days` operational days from there. Each
        | day is capped so the Registrar's desk is never overbooked.
        | `operating_days` uses ISO weekday numbers (1 = Monday … 5 = Friday).
        | Blackout dates (holidays, Registrar closures) live in the
        | `school_calendar_dates` table, managed by the Registrar.
        |
        | The window opens exactly on the `buffer_days` mark — that day is
        | rolled forward only if it itself falls on a weekend/holiday, never
        | pushed out further. Example: approved Friday Aug 14, 2026 — 7 days
        | out is Friday Aug 21, already an operational day, so the window
        | opens there. With `window_operational_days` = 3, the window then
        | spans Aug 21 (day 1), Aug 24 (day 2, skipping the weekend), and
        | Aug 25 (day 3) — three operational days the family may come in on.
        */
        'onsite_scheduling' => [
            'operating_days' => [1, 2, 3, 4, 5],
            'operating_hours' => ['start' => '07:00', 'end' => '17:00'],
            'max_per_day' => env('MMSC_ONSITE_MAX_PER_DAY', 50),
            'buffer_days' => env('MMSC_ONSITE_BUFFER_DAYS', 7),
            'window_operational_days' => env('MMSC_ONSITE_WINDOW_OPERATIONAL_DAYS', 3),

            // Prefilled into the "Instructions to the applicant" field when
            // scheduling; the Registrar may edit it per applicant, or restore
            // it with "Reset to Default".
            'default_instructions' => 'Please arrive within the scheduled day\'s operating hours (7:00 AM–5:00 PM) at the Office of the Registrar. Bring the original copies of every document you uploaded, plus your printed Application Form.',
        ],

        /*
        | Portal accounts issued at Officially Enrolled.
        |
        | The parent account is on every row on purpose: the guardian is the
        | billing and clearance contact at every level, and the admission
        | application was filed under their Google address. Only the learner's
        | own login varies — standard from Junior High up, and declinable by
        | the family from the Admission Tracking Portal.
        */
        'portal_accounts' => [
            'elem' => ['parent'],
            'jhs' => ['parent', 'student'],
            'shs' => ['parent', 'student'],
        ],

        /*
        | Bands where the Parent Portal account is compulsory.
        |
        | Through Elementary the guardian is the only party the school can
        | transact with, so the account is not theirs to decline. From Junior
        | High up the learner has a login of their own and a guardian who wants
        | no second account is not being cut off — so it becomes a choice, and
        | one only offered after enrollment (there is no portal to opt out of
        | before then). See `Student::parentPortalRequired()`.
        */
        'parent_portal_required_bands' => ['elem'],

        /*
        | Temporary credentials issued at enrollment.
        |
        | These are delivery mechanisms, not passwords: they travel through an
        | inbox in plain text and the Registrar who issues them can read them.
        | Every account created here is flagged `must_change_password`, and
        | `EnsurePasswordChanged` spends the session they buy on the change
        | screen and nothing else.
        |
        | The patterns are the school's, kept here rather than in code so a
        | change of house style is a config edit:
        |   student — MMSC-2018-X9k2   (school, birth year, 4 random)
        |   parent  — MMSC-P-72a91b    (school, P, 6 random)
        */
        'portal_credentials' => [
            'school_abbr' => env('MMSC_SCHOOL_ABBR', 'MMSC'),
            'student_random_length' => 4,
            'parent_random_length' => 6,
        ],

        // Domain for the generated student login when the admission account's
        // Google address belongs to the parent rather than the learner.
        'student_email_domain' => 'student.mmsc.edu.ph',

        /*
        | Whether an enrolled family's portal accounts go live immediately.
        |
        | OFF until the Student and Parent portals read real data. The accounts
        | are still created and linked to the application at Officially
        | Enrolled — only activation and the credentials email wait. Sending a
        | working login into a portal full of another child's fixture data is
        | worse than sending nothing. Flip to true once those portals are wired,
        | and the Admin Portal can activate the queued accounts.
        */
        'portal_access_enabled' => env('MMSC_PORTAL_ACCESS_ENABLED', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Sectioning
    |--------------------------------------------------------------------------
    |
    | Sectioning is a DRAFT until the Registrar finalizes it, and finalizing is
    | what publishes a section to the Teacher, Student and Parent portals. A
    | section carrying fewer than `min_students` blocks finalization outright —
    | an under-filled class is a staffing decision the school has to make
    | deliberately, not something to discover after the roster has gone out.
    |
    | A single section may override the floor via `sections.min_students`.
    |
    */

    'sectioning' => [
        'min_students' => env('MMSC_SECTION_MIN_STUDENTS', 20),

        // The DepEd School Register template populated by "Download DepEd SF1".
        // Replace the file to update the form; the exporter writes into it
        // rather than drawing its own spreadsheet.
        'sf1_template' => resource_path('deped/SF1-Register.xls'),
        'sf1_first_data_row' => 10,
        'sf1_last_data_row' => 58,
    ],

    /*
    |--------------------------------------------------------------------------
    | Withdrawal
    |--------------------------------------------------------------------------
    |
    | What a family may be charged when a learner withdraws, under Art. XIII
    | Sec. 66 of the Manual of Regulations for Private Schools: a written
    | withdrawal in the first week of classes may be charged 10% of the term's
    | fees, in the second week 20%, and after the second week the school may
    | charge the fees in full. Before classes open, nothing is due.
    |
    | This is what the school *may* charge, not what it must — Finance can
    | still waive or discount it, which is why the figure is presented to the
    | Registrar rather than posted anywhere on its own.
    |
    | `classes_open_at` anchors the whole calculation and must be set each year.
    |
    */

    'withdrawal' => [
        'classes_open_at' => env('MMSC_CLASSES_OPEN_AT', '2026-08-03'),

        // Bands are matched in order; `within_days` counts from the first day
        // of classes. A null `within_days` is the catch-all after them all.
        'bands' => [
            ['within_days' => 0, 'percent' => 0, 'label' => 'Before classes opened'],
            ['within_days' => 7, 'percent' => 10, 'label' => 'Within 1st week of classes'],
            ['within_days' => 14, 'percent' => 20, 'label' => 'Within 2nd week of classes'],
            ['within_days' => null, 'percent' => 100, 'label' => 'After the 2nd week of classes'],
        ],

        'basis' => 'Art. XIII Sec. 66, Manual of Regulations for Private Schools',

        'reasons' => [
            'Transfer to another school',
            'Family relocation',
            'Financial difficulty',
            'Medical reason',
            'Other',
        ],

        // Reasons that make the learner Transferred Out rather than Withdrawn
        // once clearance completes — the two are different DepEd outcomes.
        'transfer_reasons' => ['Transfer to another school'],

        // The offices that must sign off before a withdrawal completes. A
        // subset of the seven end-of-year offices: leaving mid-year does not
        // need a School Head sign-off, but it does need the property, conduct
        // and money offices.
        'clearance_offices' => ['accounting', 'library', 'guidance', 'adviser', 'registrar'],
    ],

    /*
    |--------------------------------------------------------------------------
    | End-of-year clearance
    |--------------------------------------------------------------------------
    |
    | The seven offices a learner must be signed off by. A clearance hold is a
    | fact about paperwork and money — it never changes the learner's Student
    | Status, and it never withholds SF10 on its own.
    |
    */

    'clearance' => [
        'departments' => [
            'accounting' => 'Accounting',
            'registrar' => 'Registrar',
            'canteen' => 'Canteen',
            'guidance' => 'Guidance',
            'library' => 'Librarian',
            'adviser' => 'Class Adviser',
            'school_head' => 'School Head',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | SF10 release
    |--------------------------------------------------------------------------
    |
    | Two different questions live on the record, and this config answers only
    | the second one:
    |
    |   - Does MMSC hold the learner's permanent academic record at all?
    |     That is `students.sf10_status` — the Registrar's own record-keeping,
    |     set from the SF10 workflow, never touched by clearance. The Registrar
    |     can always open and read it regardless of anything below.
    |
    |   - May the school *release* — hand a copy to another school or the
    |     family — that record right now? A private school may place release
    |     on hold for an unpaid financial or property obligation (Art. XIII,
    |     Manual of Regulations for Private Schools). That is what these
    |     departments compute: release is on hold whenever any one of them is
    |     Uncleared for the learner, and lifts the moment it clears — no extra
    |     status or flag to keep in sync.
    |

    */

    'sf10' => [
        'release_hold_departments' => ['accounting', 'library'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Fees and assessment
    |--------------------------------------------------------------------------
    |
    | Everything the Cashier's admission assessment is computed from. All of it
    | is school policy that changes every school year, so it lives here rather
    | than in code — App\Support\AdmissionAssessor only knows how to arithmetic
    | it, never what the numbers are.
    |
    | Amounts are whole pesos per school year.
    */
    'fees' => [
        // Tuition by the grade the learner is entering.
        'tuition' => [
            'Grade 1' => 22000, 'Grade 2' => 23500, 'Grade 3' => 25000,
            'Grade 4' => 26500, 'Grade 5' => 28000, 'Grade 6' => 29500,
            'Grade 7' => 31000, 'Grade 8' => 32500, 'Grade 9' => 34000, 'Grade 10' => 35500,
            'Grade 11' => 17500, 'Grade 12' => 17500,
        ],

        // Miscellaneous/other fees, charged per grade band.
        'other_fees' => [
            'elem' => 2500,
            'jhs' => 1500,
            'shs' => 2000,
        ],

        'subsidies' => [
            // DepEd ESC grant for Junior High, per year.
            'esc' => 9000,

            /*
            | SHS Voucher Program. The cap depends on the school's location
            | category, which is a property of MMSC, not of the applicant —
            | so it is set once here. The Cashier can still override the
            | category on an individual assessment where DepEd says otherwise.
            */
            'shs_voucher' => [
                'ABC' => 17500,
                'DE' => 14000,
            ],
            'shs_voucher_category' => 'ABC',
        ],

        /*
        | Payment plans. `installments` is how many payments follow the one
        | made at enrollment, so Annual settles the year outright and Monthly
        | spreads what is left over nine further billings.
        */
        'plans' => [
            'annual' => ['label' => 'Annual (full payment)', 'installments' => 0],
            'semestral' => ['label' => 'Semestral', 'installments' => 1],
            'quarterly' => ['label' => 'Quarterly', 'installments' => 3],
            'monthly' => ['label' => 'Monthly', 'installments' => 9],
        ],
        'default_plan' => 'quarterly',

        /*
        | What the Cashier collects at enrollment on an instalment plan:
        | 100% of the other fees, plus this share of the net tuition.
        |
        | NOTE: MMSC has not stated this percentage — 20% is a placeholder.
        | Set it to the real figure before this goes anywhere near a parent.
        | The Cashier can adjust the amount per assessment regardless.
        */
        'tuition_downpayment_percent' => 0.20,

        /*
        | Subsidies that waive the tuition down payment entirely, so the whole
        | net tuition is spread across the instalments. ESC grantees pay only
        | their other fees at the counter.
        */
        'downpayment_waived_for' => ['esc'],

        // Prefix for generated Official Receipt references: OR-26-00001.
        'or_prefix' => 'OR',
    ],

];
