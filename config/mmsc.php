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
    ],

];
