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
        | Portal accounts issued at Officially Enrolled. Elementary is run
        | through the parent; JHS/SHS learners get their own login. Anything
        | listed here is created automatically — staff can add the optional
        | one afterwards from the Admin Portal.
        */
        'portal_accounts' => [
            'elem' => ['parent'],
            'jhs' => ['student'],
            'shs' => ['student'],
        ],

        // Domain for the generated student login when the admission account's
        // Google address belongs to the parent rather than the learner.
        'student_email_domain' => 'student.mmsc.edu.ph',
    ],

];
