<?php

return [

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
        | Documents whose "To Follow" approval defaults to also requiring a
        | signed Affidavit of Undertaking. The Registrar can still tick or
        | untick the box per applicant — this only sets its initial state, so
        | the affidavit is never silently demanded for every deferral.
        */
        'affidavit_default_for' => ['sf9'],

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
