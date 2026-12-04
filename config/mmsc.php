<?php

return [

    'balik_aral' => [
        'require_prior_balance_settled' => (bool) env('MMSC_BALIK_ARAL_REQUIRE_PRIOR_BALANCE_SETTLED', false),
    ],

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

        // SF5 asks for these two where SF1 does not. Blank by default and
        // exported blank — a Division that receives the wrong region on a
        // promotion report is a worse outcome than one that receives a gap.
        'region' => env('MMSC_REGION', ''),
        'curriculum' => env('MMSC_CURRICULUM', 'K to 12'),

        // The footer every outgoing email closes with — who a family actually
        // calls when a login or a credential doesn't work. Kept here rather
        // than hardcoded in the email template so a change of office hours or
        // number is a config edit, not a template edit.
        'address' => env('MMSC_SCHOOL_ADDRESS', ''),
        'timezone' => env('MMSC_TIMEZONE', 'Asia/Manila'),
        /*
        | Who signs the school's own printed forms — the Prepared by / Noted by
        | block on the Class Master List. Left blank by default: a name invented
        | on a signature line is worse than the template's own placeholder, so
        | the exporter leaves the blank alone until the school sets these.
        */
        'registrar_name' => env('MMSC_REGISTRAR_NAME', ''),
        'principal_name' => env('MMSC_PRINCIPAL_NAME', ''),

        'registrar_email' => env('MMSC_REGISTRAR_EMAIL', 'registrar@mmsc.edu.ph'),
        'registrar_phone' => env('MMSC_REGISTRAR_PHONE', ''),
        'it_support_email' => env('MMSC_IT_SUPPORT_EMAIL', 'itsupport@mmsc.edu.ph'),
        'office_hours' => env('MMSC_OFFICE_HOURS', 'Monday to Friday, 7:00 AM – 5:00 PM'),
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
        /*
         * The Super Administrator lands on the Administrator portal, not on
         * `superadmin.portal`.
         *
         * That is where their actual job lives: managing Administrators,
         * assigning system-wide permissions, and the school configuration —
         * all of which the Admin portal does for real and shows them more of
         * than it shows an Administrator. The `/superadmin` screen is still
         * reachable, but it is a mockup of backups and integrations, and
         * landing the highest-privilege account on fixture data would be the
         * worst place in the system to do it.
         */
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
        'email_dns_validation' => (bool) env(
            'MMSC_EMAIL_DNS_VALIDATION',
            ! in_array(env('APP_ENV', 'production'), ['local', 'testing'], true),
        ),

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
        | an automatic appointment at the earliest configured date at least
        | `buffer_days` calendar days away. Only explicitly configured dates
        | are eligible. `operating_days` uses ISO weekday numbers
        | (1 = Monday … 4 = Thursday) unless a Registrar overrides a date.
        | Blackout dates (holidays, Registrar closures) live in the
        | `school_calendar_dates` table, managed by the Registrar.
        |
        | The buffer is a fixed earliest-allowed date, not a bookable date.
        | The system selects the first configured operational date on or after
        | that floor. Families receive one assigned date and may request one
        | of the next `applicant_date_choices` configured dates if they cannot
        | attend.
        */
        'onsite_scheduling' => [
            'operating_days' => [1, 2, 3, 4],
            'operating_hours' => ['start' => '07:00', 'end' => '17:00'],
            'max_per_day' => env('MMSC_ONSITE_MAX_PER_DAY', 20),
            'buffer_days' => env('MMSC_ONSITE_BUFFER_DAYS', 7),
            'applicant_date_choices' => 3,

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
        'student_email_domain' => env('MMSC_STUDENT_EMAIL_DOMAIN', 'mmsc.edu.ph'),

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

        // MMSC's own Class Master List — the school's letterhead form, not a
        // DepEd one. Filled by MasterListExporter rather than redrawn, so
        // replacing the file updates the document.
        'master_list_template' => resource_path('report/MasterList.xlsx'),

        /*
         * DepEd School Form 5 — Report on Promotion and Learning Progress &
         * Achievement. Generated from approved report cards at the end of the
         * Registrar's Promotion review; the Registrar never retypes it.
         *
         * The form has two fixed learner blocks (male rows 13–32, female 34–59)
         * rather than one list, so a section larger than either block is
         * refused outright rather than truncated — Sf5Exporter says so and
         * names the split.
         */
        'sf5_template' => resource_path('deped/SF5-K12.xlsx'),

        // The SHS register. A different DepEd form with its own layout — two
        // 40-row blocks (male, then female) rather than one — so it carries its
        // own coordinates rather than sharing the K-10 ones above.
        'sf1_shs_template' => resource_path('deped/SF1-SHS.xlsx'),
        'sf1_shs_male_rows' => [11, 50],
        'sf1_shs_female_rows' => [52, 91],

        /*
         * MMSC class sizes: 20 to 30 learners.
         *
         * `min_students` above is the floor a section must *reach* before
         * sectioning can be finalized. This pair is the capacity limit the
         * Registrar is allowed to set — and the floor is deliberately the same
         * number, because a section whose ceiling is below the finalize floor
         * could never be finalized at all. `SectioningController::store()`
         * enforces that relationship rather than trusting these two to be kept
         * in step by hand.
         */
        'capacity_min' => 20,
        'capacity_max' => 30,
        'capacity_default' => 30,

        /*
         * The Senior High strands MMSC offers.
         *
         * **THE CODE IS WHAT THE SYSTEM STORES AND SHOWS.** A learner record, a
         * section name and a class list all read STEM, ABM, HUMSS, ICT — the
         * acronym is what a school actually says out loud, and "Grade 11 —
         * SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS A" is not a section
         * name anybody would write.
         *
         * `full` exists for one reason: DepEd's SF1-SHS register is filled in
         * longhand, so it is what the import reads and what the export writes.
         * Everywhere else, the code.
         *
         * `aliases` are the spellings a real spreadsheet arrives with —
         * including the lowercase slugs this system used before codes existed,
         * so old rows keep resolving.
         */
        'strands' => [
            [
                'code' => 'STEM',
                'full' => 'SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS',
                'track' => 'ACADEMIC TRACK',
                'aliases' => ['stem', 'science technology engineering mathematics'],
            ],
            [
                'code' => 'ABM',
                'full' => 'ACCOUNTANCY BUSINESS AND MANAGEMENT',
                'track' => 'ACADEMIC TRACK',
                'aliases' => ['abm', 'accountancy business management'],
            ],
            [
                'code' => 'HUMSS',
                'full' => 'HUMANITIES AND SOCIAL SCIENCES',
                'track' => 'ACADEMIC TRACK',
                'aliases' => ['humss', 'humanities social sciences'],
            ],
            [
                'code' => 'GAS',
                'full' => 'GENERAL ACADEMIC STRAND',
                'track' => 'ACADEMIC TRACK',
                'aliases' => ['gas', 'general academic'],
            ],
            [
                'code' => 'ICT',
                'full' => 'INFORMATION AND COMMUNICATIONS TECHNOLOGY',
                'track' => 'TVL TRACK',
                'aliases' => ['ict', 'information communications technology'],
            ],
            [
                'code' => 'HE',
                'full' => 'HOME ECONOMICS',
                'track' => 'TVL TRACK',
                'aliases' => ['he', 'home economics', 'cookery', 'bread-pastry', 'bread and pastry production'],
            ],
            [
                'code' => 'IA',
                'full' => 'INDUSTRIAL ARTS',
                'track' => 'TVL TRACK',
                'aliases' => ['ia', 'industrial-arts', 'industrial arts'],
            ],
            [
                'code' => 'TOURISM',
                'full' => 'TOURISM',
                'track' => 'TVL TRACK',
                'aliases' => ['tourism'],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Learner Batch Import
    |--------------------------------------------------------------------------
    |
    | The Registrar's SF1 / SF1-SHS batch import. Its job is narrow and stated
    | here so it stays that way: import → validate → create/update the learner
    | and their enrollment → establish relationships → let each module
    | initialise its own records.
    |
    | It never marks a document submitted, never invents a fee, never encodes a
    | grade and never clears an office. Those belong to the modules that own
    | them, and an import that did any of them would be putting fabricated
    | transactions into a school's records.
    |
    */

    'import' => [
        // A batch bigger than this is almost certainly a whole-school dump that
        // wants splitting per section — and 5,000 rows of PhpSpreadsheet is
        // already a slow request.
        'max_rows' => 5000,

        'accepted_extensions' => ['xlsx', 'xls', 'csv'],
        'max_upload_kb' => 10240,

        /*
         * Enrollment statuses a batch may be committed under. Deliberately a
         * choice the Registrar makes rather than a default the import assumes:
         * an SF1 register of an already-enrolled class is not the same job as a
         * feeder school's incoming list, and landing every import on
         * "Temporarily Enrolled" would misdescribe most of them.
         */
        /*
         * A learner named in an SF1 register is already attending — there is
         * no third "pending" state between not-yet-a-student and enrolled.
         * Only two real choices, and the Registrar makes one per batch rather
         * than every import landing on Temporarily Enrolled by default: an
         * already-enrolled class's own register is not the same job as a
         * feeder school's incoming list.
         */
        'enrollment_statuses' => [
            'temporarily_enrolled' => 'Temporarily Enrolled',
            'officially_enrolled' => 'Officially Enrolled',
        ],

        // Values SF1 accepts in the Sex column, normalised to the system's own.
        'sex_values' => [
            'm' => 'Male', 'male' => 'Male', 'l' => 'Male',
            'f' => 'Female', 'female' => 'Female', 'b' => 'Female',
        ],

        /*
         * Whether an import may create a section that does not exist yet.
         * Off by default: sectioning is the Registrar's own workflow with its
         * own capacity and minimum rules, and a spreadsheet typo would
         * otherwise quietly create "Grade 8 — Rizall".
         */
        'create_missing_sections' => false,

        // Earliest plausible birth date, to catch a mis-keyed year rather than
        // filing a learner born in 1902.
        'earliest_birth_year' => 1990,

        /*
         * The checklist a new-intake import raises against an imported learner,
         * every item Pending. Only the universally required ones: an import
         * does not know whether a learner is a transferee, and the conditional
         * documents are derived from answers a spreadsheet does not carry.
         *
         * Legacy migration raises nothing — those learners submitted their
         * paperwork years before this system existed.
         */
        'new_intake_documents' => ['psa', 'photo', 'sf9'],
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

        /*
         * The offices that must sign off before a withdrawal completes, in the
         * order the School Head module spec routes them:
         *
         *   Registrar files → Accounting → Canteen → Guidance → Library →
         *   Class Adviser → School Head → Registrar finalizes.
         *
         * The School Head is the last signature here for the same reason they
         * are the last of the seven at year end: releasing a learner's
         * credentials to another school is a school-level act, not a
         * departmental one. `registrar` is in the list because the Registrar
         * signs their own office off before finalizing the case.
         */
        'clearance_offices' => [
            'accounting', 'canteen', 'guidance', 'library', 'adviser', 'registrar', 'school_head',
        ],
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
            'library' => 'Library',
            'adviser' => 'Class Adviser',
            'school_head' => 'School Head',
        ],

        /*
         * The six offices that must sign before the seventh — the School Head —
         * may. Derived from `departments` by removing the final signatory
         * rather than listed a second time, so the two can never disagree about
         * how many offices there are. The School Head module spec is explicit
         * that every screen must read "6 / 6 Preceding Offices Cleared" and
         * never an older count left over from a smaller list.
         */
        'final_signatory' => 'school_head',
    ],

    /*
    |--------------------------------------------------------------------------
    | Academic terms — school year and semester
    |--------------------------------------------------------------------------
    |
    | MMSC does NOT encode grades by quarter. A Class Adviser encodes the
    | learner's *final* grades, and the academic record is finalized at the end
    | of the applicable cycle. For most of the school that cycle is the school
    | year; for Senior High it is the semester, which is why "Grade 11 — 1st
    | Semester" has to be a real, distinguishable record rather than a label.
    |
    | Nothing here is a quarter, and no screen may introduce one: a "Quarter 3
    | clearance" would be describing a process this system does not run.
    |
    */

    'academic_terms' => [
        /*
         * Grades that run on TERMS — three per school year, each with its own
         * final grades and its own clearance round. Senior High only.
         * Everything else finalizes once, at the end of the school year.
         *
         * MMSC keeps neither quarters nor semesters, so neither word appears in
         * this system.
         */
        'term_based_grades' => ['Grade 11', 'Grade 12'],

        'terms' => [
            'full_year' => ['key' => 'full_year', 'label' => 'School Year', 'short' => 'SY'],
            'term1' => ['key' => 'term1', 'label' => 'Term 1', 'short' => 'T1'],
            'term2' => ['key' => 'term2', 'label' => 'Term 2', 'short' => 'T2'],
            'term3' => ['key' => 'term3', 'label' => 'Term 3', 'short' => 'T3'],
        ],

        /*
         * Which term the school is currently in, for the grades that have them.
         * Null means "read it from the calendar dates below". Set it explicitly
         * to override mid-year.
         */
        'current_term' => env('MMSC_CURRENT_TERM'),

        /*
         * The calendar the current term is derived from when it is not pinned
         * above. Both are needed: with either unset the system says the term is
         * unconfirmed rather than guessing which third of the year it is in.
         */
        'term_1_ends_at' => env('MMSC_TERM_1_ENDS_AT'),
        'term_2_ends_at' => env('MMSC_TERM_2_ENDS_AT'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Term results
    |--------------------------------------------------------------------------
    |
    | THE GENERAL AVERAGE IS THE FIGURE OF RECORD, AND IT IS NOT DERIVED. MMSC
    | has no Subject Teacher role: each subject teacher computes their own final
    | rating off-system and reports a *term result* to the Class Adviser, who
    | records (or imports) that one figure. There is deliberately no
    | learning-area layer underneath it — asking the adviser to re-key every
    | subject was reconstructing by hand a breakdown the school had already
    | reduced to an average.
    |
    | What this costs is stated plainly in the migration that dropped that layer
    | (`drop_student_subject_grades`): nothing checks the arithmetic of the
    | average, `back_subjects` is typed rather than read off failing marks, and
    | a per-subject SF9 cannot be generated — the adviser uploads the SF9 as a
    | file instead.
    |
    | The bounds below are the only validation left, so they matter more than
    | they did: they are what stops a mistyped 9 or 910 reaching a permanent
    | record.
    |
    */

    'term_results' => [
        /*
         * The lowest general average that passes a cycle. DepEd's long-standing
         * passing mark; confirm it against the school's current grading policy
         * rather than assuming this figure is permanent.
         *
         * Used for the suggested action taken, and to flag a contradiction —
         * an average above this recorded as Retained, or below it recorded as
         * Promoted, asks the adviser for a written reason rather than refusing.
         */
        'passing_average' => 75,

        // The lowest and highest general average that may be recorded at all.
        // A figure outside this is a typo, not a result.
        'min_average' => 60,
        'max_average' => 100,

        // Decimal places the general average is stored and displayed to. MMSC
        // reports two; a school reporting whole numbers sets this to 0.
        'decimals' => 2,

        /*
         * Bulk entry of a whole class's term results.
         *
         * The template is pre-filled with the section's learners — LRN, name
         * and term already down the page — so the adviser fills in the average
         * and remarks and nothing else. A roster retyped by hand is the single
         * largest source of import error, and this removes it.
         */
        'import' => [
            'max_upload_kb' => 5120,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | School Head
    |--------------------------------------------------------------------------
    |
    | The School Head supervises, approves exceptions, and performs the final
    | sign-off. This module is deliberately NOT a grading system and NOT a
    | department console — it never encodes a grade, never records a payment,
    | and never clears another office's row.
    |
    | Grade-level responsibility is configurable because a school may run
    | separate principals for Elementary, Junior High and Senior High. The
    | default below is "everything", which is MMSC today: one Principal.
    |
    */

    'school_head' => [
        /*
         * The scopes an administrator may assign. A School Head user with no
         * `school_head_assignments` rows sees every level — the single-principal
         * case — rather than an empty portal that reads as a fault.
         */
        'scopes' => [
            'elementary' => ['label' => 'Elementary', 'levels' => ['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6']],
            'jhs' => ['label' => 'Junior High School', 'levels' => ['Grade 7', 'Grade 8', 'Grade 9', 'Grade 10']],
            'shs' => ['label' => 'Senior High School', 'levels' => ['Grade 11', 'Grade 12']],
        ],

        /*
         * Exception types a department may raise to School Head authority.
         * `money` marks the ones that carry a peso figure — the amount field is
         * required for those and hidden for the rest, so a conduct exception is
         * never made to invent a number.
         *
         * Each names the office that may raise it. A department cannot raise a
         * kind belonging to another office, which is what stops the escalation
         * channel becoming a way around the departmental boundaries the rest of
         * the system enforces.
         */
        'escalation_kinds' => [
            'library_fine_waiver' => ['label' => 'Library fine waiver', 'department' => 'library', 'money' => true],
            'library_replacement' => ['label' => 'Replacement copy accepted', 'department' => 'library', 'money' => true],
            'library_settlement' => ['label' => 'Lost-book settlement exception', 'department' => 'library', 'money' => true],
            'accounting_promissory' => ['label' => 'Promissory arrangement', 'department' => 'accounting', 'money' => true],
            'accounting_extension' => ['label' => 'Approved payment extension', 'department' => 'accounting', 'money' => true],
            'accounting_exception' => ['label' => 'Financial clearance exception', 'department' => 'accounting', 'money' => true],
            'canteen_waiver' => ['label' => 'Canteen balance exception', 'department' => 'canteen', 'money' => true],
            'guidance_sanction' => ['label' => 'Guidance sanction lift', 'department' => 'guidance', 'money' => false],
        ],

        /*
         * A decision is never recorded without a reason. These are offered as
         * quick picks; a School Head may always type their own, and the endpoint
         * requires real length either way.
         */
        'decision_reasons' => [
            'Approved under School Head authority',
            'Documented hardship on file',
            'Replacement in kind accepted in lieu of payment',
            'Sanction served in full and verified',
            'Special exemption endorsed by the Registrar',
        ],

        // Uploads a department may attach to a request, on the private disk.
        'attachment_max_kb' => 5120,

        /*
         * The four reports the School Head actually needs. Anything longer is a
         * list nobody reads. Each renders through headless Chromium and falls
         * back to a printable page — and says plainly when there is nothing to
         * report yet rather than producing an empty PDF.
         */
        'reports' => [
            'clearance' => ['label' => 'Clearance Summary', 'note' => 'Cleared, pending, and the office causing each hold'],
            'withdrawal' => ['label' => 'Withdrawal / Transfer Report', 'note' => 'Reason, clearance standing and finalization date'],
            'exception' => ['label' => 'Exception / Approval Report', 'note' => 'Every waiver and override decided under School Head authority'],
            'academic' => ['label' => 'Academic Completion Summary', 'note' => 'Final grades submitted, records finalized, sign-offs outstanding'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Class Adviser portal
    |--------------------------------------------------------------------------
    |
    | Everything policy-shaped about what an adviser may record, kept out of the
    | code for the same reason fee rates and withdrawal bands are: honors
    | criteria and school deadlines change, and DepEd's own guidance is revised.
    | Hard-coding "90.00 qualifies" or a fixed August date would make each of
    | those a code change, and would quietly outlive the rule it encoded.
    |
    */

    'adviser' => [
        /*
         * An internal MMSC deadline for outstanding learner requirements, shown
         * on the adviser's dashboard as a countdown.
         *
         * Null by default, and the card is hidden entirely when unset — a
         * countdown to a date nobody chose is worse than no countdown. Note the
         * overdue state says the Registrar needs to act; it must never announce
         * a "DepEd violation", which is not something this system is in a
         * position to determine.
         */
        'compliance_deadline' => env('MMSC_ADVISER_COMPLIANCE_DEADLINE'),
        'compliance_label' => 'Outstanding learner requirements',

        /*
         * Academic honors bands, highest first. `min` is the general average at
         * or above which the band applies.
         *
         * MMSC-approved criteria — review these against the school's current
         * honors policy and DepEd's prevailing guidance each year rather than
         * assuming the figures below are permanent.
         */
        'honors' => [
            ['key' => 'with_highest_honors', 'label' => 'With Highest Honors', 'min' => 98],
            ['key' => 'with_high_honors', 'label' => 'With High Honors', 'min' => 95],
            ['key' => 'with_honors', 'label' => 'With Honors', 'min' => 90],
        ],

        // Honors are only open to these promotion results. A learner carrying a
        // deficiency has not completed the year's work, whatever their average.
        'honors_requires_result' => ['promoted'],

        // How far below a band's floor still reads as "For Review" rather than a
        // flat refusal. A school's honors policy weighs conduct and attendance
        // too, so an average just short of the line is a decision for a person,
        // not an arithmetic refusal by the system.
        'honors_review_margin' => 0.5,

        /*
         * Grades where a learner finishes a level rather than moving up one, so
         * "Completer / Graduated" is a real outcome. Everywhere else the choice
         * is Promoted / Conditionally Promoted / Retained — the spec is explicit
         * that one identical status set must not be forced onto Elementary, JHS
         * and SHS alike.
         */
        'completer_grades' => ['Grade 6', 'Grade 10', 'Grade 12'],

        /*
         * What the adviser confirms before their clearance sign-off unlocks.
         * Every key here is re-checked server-side; the disabled button is a
         * convenience, the endpoint is the boundary.
         */
        'clearance_checklist' => [
            [
                'key' => 'property',
                'label' => 'Classroom property and accountability checked',
                'note' => 'Textbooks, borrowed materials and class property surrendered',
            ],
            [
                'key' => 'records',
                'label' => 'Adviser academic records updated',
                'note' => 'Marks and attendance recorded up to the last day attended',
            ],
            [
                'key' => 'remarks',
                'label' => 'Adviser remarks completed',
                'note' => 'Conduct and endorsement notes entered for the receiving office',
            ],
        ],

        /*
         * Whether the year-end sweep holds back a learner whose result the
         * adviser has not submitted yet.
         *
         * On by default, and note which direction this runs: the clearance
         * depends on the ADVISER having finished their own job, not on the
         * learner's academic outcome. A Retained learner clears exactly as
         * readily as a Promoted one — promotion and clearance answer two
         * different questions and neither gates the other.
         */
        'year_end_requires_result' => true,

        /*
         * Roles allowed to accept and publish a report card. The Class Adviser
         * is deliberately absent — the whole point of the review stage is that
         * the person who encoded the result is not the person who releases it.
         *
         * `school_head` is listed and will start working the moment that portal
         * is wired; today only the Registrar has a screen for it.
         */
        'report_card_approvers' => ['registrar', 'school_head'],

        'sf9_max_upload_kb' => 5120,
    ],

    /*
    |--------------------------------------------------------------------------
    | Guidance Office
    |--------------------------------------------------------------------------
    |
    | The three switches at the top were design-time props in the original
    | handoff that the first Blade port hardcoded to "always on". They are
    | school policy, not facts about the world, so they belong here — a school
    | that does not exit-interview every leaver should be able to say so
    | without a code change.
    |
    */

    'guidance' => [
        /*
         * Whether an unresolved clearance-impacting case hard-blocks the
         * sign-off, or merely flags it for the counselor's judgement.
         *
         * Note what this does *not* control: a case with `clearance_impact`
         * of `none` is never an obligation either way. Routine counseling
         * does not become a hold because a switch is on.
         */
        'require_no_open_case' => true,

        // Whether a learner on the way out owes Guidance an exit interview.
        'require_exit_interview' => true,

        // Whether overriding an outstanding obligation demands a named reason.
        'require_override_reason' => true,

        /*
         * Which exit routes raise an exit-interview task. Matched against
         * `student_withdrawals.reason`; an empty list means every withdrawal
         * raises one. A task is a task — raising it says nothing about the
         * learner's conduct and must not be presented as though it did.
         */
        'exit_interview_required_for' => [],

        // Offered when a counselor overrides an outstanding obligation. Free
        // text would make the audit log unsortable; this keeps it countable.
        'override_reasons' => [
            'Case deferred to next quarter',
            'Service hours waived by the School Head',
            'Special Registrar exemption',
        ],

        'case_categories' => [
            'Counseling',
            'Conduct / Discipline',
            'Attendance concern',
            'Academic concern',
            'Peer / Conflict concern',
            'Child protection concern',
            'Other school-defined intervention',
        ],

        'session_types' => [
            'Routine counseling',
            'Individual counseling',
            'Parent / Guardian conference',
            'Discipline conference',
            'Intervention session',
            'Exit interview',
            'Career guidance',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Library
    |--------------------------------------------------------------------------
    |
    | Circulation rules and the Library's clearance strictness. Every peso
    | figure here is deliberately **null by default**. DepEd's private-school
    | fee framework treats library access as a miscellaneous/non-tuition
    | service, and what a school may charge for a lost book is that school's own
    | approved policy — inventing a ₱5-a-day fine in code would be asserting a
    | rule MMSC never adopted, and it would be assessed against real families.
    |
    | With the fine unset, an overdue book is a **non-monetary** accountability:
    | the learner owes the book, and no money is claimed. Set a rate and the
    | same event posts a charge to Accounting instead.
    |
    */

    'library' => [
        'loan_period_days' => 7,

        // How many titles a learner may hold at once. Null for no limit.
        'max_loans_per_learner' => 2,

        /*
         * Pesos per day past the due date, or null for no overdue fine.
         *
         * MMSC has not confirmed a fine schedule, so this ships unset — the
         * same honesty as `fees.tuition_downpayment_percent` carrying a note
         * that its 20% is a placeholder. Do not fill this in from a guess.
         */
        'overdue_fine_per_day' => null,

        // Capped so a book forgotten over the summer cannot accrue a charge
        // larger than replacing it. Null for no cap.
        'max_overdue_fine' => null,

        /*
         * Charged on top of the replacement value when a copy is declared
         * lost — processing, re-accessioning. Null means the learner owes the
         * replacement value and nothing more.
         */
        'lost_processing_fee' => null,

        /*
         * Whether an overdue item or unpaid accountability suspends further
         * borrowing. A circulation rule, not a clearance one.
         */
        'block_borrowing_when_outstanding' => true,

        /*
         * Whether outstanding library items hard-block the sign-off, or merely
         * advise the librarian. Same switch shape as `guidance.require_no_open_case`
         * — it was a design-time prop in the handoff that the first Blade port
         * hardcoded to always-on.
         */
        'require_no_outstanding_items' => true,

        // Whether Force Clear demands a named reason. It always demands *a*
        // reason; this decides whether it must come from the list below.
        'require_override_reason' => true,

        /*
         * Force Clear is an exception, and it is only acceptable because of
         * what it records. Free text would make the audit log unsortable.
         */
        'force_clear_reasons' => [
            'Replacement copy accepted in kind',
            'Assessment waived on School Head approval',
            'Material located and returned to shelf',
            'Special Registrar exemption',
        ],

        'categories' => [
            'Textbook',
            'Reference',
            'Filipiniana',
            'Fiction',
            'Periodical',
            'Audio-visual',
        ],

        'damage_levels' => [
            'Minor — repairable',
            'Major — rebinding required',
            'Beyond repair — replacement needed',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Canteen
    |--------------------------------------------------------------------------
    |
    | Counter rules and the Canteen's clearance strictness.
    |
    | Note this is an **MMSC institutional clearance**, not a DepEd-mandated
    | one. DepEd's canteen orders govern canteen operations, food safety and
    | financial accountability; whether an unpaid canteen tab holds a learner's
    | exit clearance is the school's own policy, and the wording everywhere in
    | this module says so rather than dressing it up as a national requirement.
    |
    */

    'canteen' => [
        /*
         * What a balance means on each kind of account.
         *
         *   charge   eat now, settle later — a positive balance is owed
         *   prepaid  load credit first — unused credit is the school holding
         *            the family's money, and is never a debt
         */
        'account_types' => [
            'charge' => 'Charge account',
            'prepaid' => 'Prepaid credit',
        ],

        'default_account_type' => 'charge',

        /*
         * How far a charge account may run before the counter refuses another
         * meal. Null for no limit — MMSC has not set one, and a figure invented
         * here would start turning learners away at lunch.
         *
         * An operating rule, deliberately separate from `require_zero_balance`
         * below, so relaxing the clearance policy never silently relaxes the
         * counter's own limit.
         */
        'credit_limit' => null,

        // Whether an outstanding balance hard-blocks the sign-off, or merely
        // advises. Same switch shape as the Library and Guidance offices.
        'require_zero_balance' => true,

        'payment_modes' => [
            'cash' => 'Cash',
            'gcash' => 'GCash',
            'bank' => 'Bank transfer',
        ],

        'ticket_prefix' => 'CT',

        // Offered on a correction or waiver request. Free text would make the
        // audit log unsortable; this keeps it countable.
        'adjustment_reasons' => [
            'Transaction posted against the wrong learner',
            'Incorrect amount encoded',
            'Duplicate ticket',
            'Meal not served / order cancelled',
        ],

        'waiver_reasons' => [
            'Approved administrative waiver',
            'Feeding-programme beneficiary',
            'Balance written off on School Head approval',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Accounting — the shared charge ledger
    |--------------------------------------------------------------------------
    |
    | Non-tuition charges raised by other offices (a lost library book today,
    | a canteen account tomorrow) land in one ledger owned by Accounting.
    | The raising office may assess; only Accounting may receipt.
    |
    */

    'accounting' => [
        'charges' => [
            // Receipt series for these charges, kept apart from admission's
            // `OR-` book so two tables never allocate the same number.
            'receipt_prefix' => 'MR',

            'reference_prefix' => 'CHG',

            'methods' => [
                'cash' => 'Cash',
                'gcash' => 'GCash',
                'bank' => 'Bank deposit / transfer',
                'cheque' => 'Cheque',
            ],

            /*
             * Which offices may post a charge. An office not listed here is
             * refused at the endpoint — an unrecognised `origin` would
             * otherwise become a charge nobody's screen can display or settle.
             */
            'origins' => [
                'library' => 'Library',
                'canteen' => 'Canteen',
            ],

            // A waiver is a decision above the Cashier's pay grade, so it
            // records who authorised it rather than merely who typed it.
            'waiver_authorities' => [
                'School Head',
                'Principal',
                'Finance Committee',
            ],
        ],

        /*
        | The enrolled-learner ledger.
        |
        | Every peso figure the school sets lives in `mmsc.fees` — this block is
        | about how the ledger BEHAVES, never what anything costs, the same
        | split `AdmissionAssessor` and `WithdrawalCharge` already follow.
        */
        'ledger' => [
            /*
            | The line-item categories an assessment is built from, and which
            | way each moves the total. DepEd's private-school reporting
            | distinguishes tuition from miscellaneous fees, so the two are
            | separate categories rather than one "fees" bucket.
            |
            | `sign` is how the category moves the total. Amounts are always
            | stored positive; this is the only thing that decides direction.
            */
            'categories' => [
                'tuition' => ['label' => 'Tuition Fee', 'sign' => 1, 'order' => 10],
                'miscellaneous' => ['label' => 'Miscellaneous Fee', 'sign' => 1, 'order' => 20],
                'other' => ['label' => 'Other School Fee', 'sign' => 1, 'order' => 30],
                'discount' => ['label' => 'Discount / Subsidy', 'sign' => -1, 'order' => 40],
            ],

            /*
            | Optional extra line items the Cashier may add to an assessment
            | with one click, rather than retyping a label the school uses every
            | year. NOT automatically applied to anybody — a fee nobody quoted
            | must never appear on a family's bill because a config file listed
            | it.
            |
            | Ships EMPTY. MMSC has confirmed no list of authorised other
            | school fees, and inventing "PTA dues ₱500" here would put a charge
            | on every learner that the school never approved. The Cashier can
            | still add any line by hand.
            */
            'common_items' => [],

            // Receipt series. Shares the admission `OR-` book deliberately —
            // one school, one series of official receipts.
            'or_prefix' => 'OR',
        ],

        /*
        | Financial clearance.
        |
        | THE RULE: Accounting publishes only its OWN status. It never decides
        | whether a learner is cleared by the school — that consolidation is the
        | Registrar's, and the final signature is the School Head's.
        */
        'clearance' => [
            /*
            | Whether an outstanding balance actually blocks the Accounting
            | sign-off, or is merely shown as advice. On by default; a school
            | that clears learners on an agreed instalment plan turns it off,
            | and the Cashier still sees every figure.
            */
            'require_zero_balance' => true,

            /*
            | A learner on a live instalment plan who is not behind is
            | financially compliant even with a balance outstanding — the
            | balance is not yet DUE. With this on, only an *overdue* obligation
            | blocks; with it off, any balance at all does.
            |
            | Off by default: MMSC has not defined instalment due dates, and
            | treating an unscheduled balance as not-yet-due would clear
            | learners the school is actually still owed by.
            */
            'installment_plans_count_as_compliant' => false,

            // A sign-off over an outstanding balance has to say why, and pick
            // from reasons the school recognises.
            'require_override_reason' => true,
            'override_reasons' => [
                'Approved payment arrangement on file',
                'Scholarship / subsidy pending credit',
                'Balance waived by school authority',
                'Administrative correction',
            ],
        ],

        /*
        | The cashier's drawer. Reconciliation is a control over the day's cash,
        | never over whether a family may pay — nothing here can refuse a
        | payment.
        */
        'drawer' => [
            'default_opening_float' => 0,

            /*
            | How far a counted drawer may differ from the expected figure
            | before the close has to carry an explanation. Zero means any
            | variance at all must be explained, which is the safe default for
            | a school counting a few dozen receipts a day.
            */
            'variance_tolerance' => 0,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Document requests
    |--------------------------------------------------------------------------
    |
    | What a family may ask the Registrar for, and — per document — which of
    | the seven clearance offices must sign off before it can be released.
    |
    | The per-document `clearance` list is the whole point of this table. It
    | would be far easier to check all seven offices for everything, and it
    | would be wrong: a Certificate of Enrollment answers "is this learner
    | enrolled?", and an unreturned library book is no reason to refuse to
    | answer it. Each list here is MMSC institutional policy — not a DepEd
    | rule — so it is config a school can change, never logic in a class.
    |
    | `gate` is what the request *is*, and decides which workflow it enters:
    |
    |   none              Registrar verifies and releases. No clearance.
    |   clearance         Released once every office in `clearance` is signed.
    |   school_to_school  Not an over-the-counter document at all. SF10 is the
    |                     learner's permanent academic record and moves school
    |                     to school (DepEd Order No. 54 s. 2016), so the portal
    |                     collects the receiving school instead of a copy count
    |                     and the Registrar runs it through Inbound.
    |
    */

    'documents' => [
        'catalog' => [
            'enrollment_cert' => [
                'label' => 'Certificate of Enrollment',
                'note' => 'Proof that the learner is currently enrolled this school year',
                'office_target_working_days' => 2,
                'prepare_target_working_days' => 2,
                'final_signatory_last' => false,
                'gate' => 'none',
                'clearance' => [],
                'copies' => true,
            ],

            'good_moral' => [
                'label' => 'Certificate of Good Moral Character',
                'note' => 'Signed by Guidance and the Principal',
                'office_target_working_days' => 2,
                'prepare_target_working_days' => 3,
                'final_signatory_last' => true,
                'gate' => 'clearance',
                // Conduct and class record, certified by the Registrar and
                // signed by the School Head. Money and property offices are
                // deliberately absent — an unpaid canteen tab says nothing
                // about a learner's conduct.
                'clearance' => ['guidance', 'adviser', 'registrar', 'school_head'],
                'copies' => true,
            ],

            'sf9_ctc' => [
                'label' => 'Certified Copy of SF9 (Report Card)',
                'note' => 'Certified true copy of the learner\'s latest report card',
                'office_target_working_days' => 2,
                'prepare_target_working_days' => 3,
                'final_signatory_last' => false,
                'gate' => 'clearance',
                // An academic record: the adviser confirms the marks, the
                // Registrar certifies the copy. Nothing else gates it.
                'clearance' => ['adviser', 'registrar'],
                'copies' => true,
            ],

            'good_standing' => [
                'label' => 'Certificate of Good Standing',
                'note' => 'States the learner has no outstanding obligation',
                'office_target_working_days' => 2,
                'prepare_target_working_days' => 3,
                'final_signatory_last' => true,
                'gate' => 'clearance',
                // The one document whose entire meaning *is* the clearance
                // sweep, so here the long list is the point rather than an
                // over-reach. School Head signs at the end of it.
                'clearance' => ['adviser', 'accounting', 'canteen', 'guidance', 'library', 'registrar', 'school_head'],
                'copies' => true,
            ],

            'completion_cert' => [
                'label' => 'Certification of Grade Level Completion',
                'note' => 'For learners who finished the previous grade level',
                'office_target_working_days' => 2,
                'prepare_target_working_days' => 3,
                'final_signatory_last' => true,
                'gate' => 'clearance',
                'clearance' => ['adviser', 'registrar', 'school_head'],
                'copies' => true,
            ],

            'sf10' => [
                'label' => 'SF10 / Form 137 (Permanent Record)',
                'note' => 'The learner\'s permanent academic record. Transferred school-to-school under DepEd Order No. 54 s. 2016 — the receiving school requests it officially.',
                'office_target_working_days' => 2,
                'prepare_target_working_days' => 3,
                'final_signatory_last' => false,
                'gate' => 'school_to_school',
                // Release is still subject to MMSC's own hold policy — see
                // `mmsc.sf10.release_hold_departments`, which is a separate
                // question from the DepEd transfer procedure and must not be
                // presented to a family as though DepEd imposed it.
                'clearance' => [],
                'copies' => false,
            ],
        ],

        // Offered in the portal's "Purpose" dropdown. Free text would make
        // the Registrar's queue unsortable; this keeps it countable.
        'purposes' => [
            'Transferring to another school',
            'Scholarship application',
            'Personal file / requirement',
            'Employment of parent or guardian',
        ],

        'max_copies' => 10,

        'default_office_target_working_days' => 2,
        'default_prepare_target_working_days' => 3,
        'office_clearance' => [
            'accounting' => ['force_clear_reasons' => ['approved_arrangement', 'authorised_exception']],
            'adviser' => ['force_clear_reasons' => ['verified_record', 'authorised_exception']],
            'canteen' => ['force_clear_reasons' => []],
            'guidance' => ['force_clear_reasons' => ['approved_arrangement', 'authorised_exception']],
            'library' => ['force_clear_reasons' => ['approved_arrangement', 'authorised_exception']],
            'registrar' => ['force_clear_reasons' => ['verified_record', 'authorised_exception']],
            'school_head' => ['force_clear_reasons' => []],
        ],

        // What MMSC may ask another school for, and what another school may
        // ask MMSC for. Same list both directions — a record transfer is the
        // same set of paperwork whichever end of it you are standing on.
        'transfer_documents' => [
            'sf10' => 'SF10 / Form 137',
            'sf9' => 'SF9 / Report Card',
            'good_moral' => 'Good Moral Certificate',
            'other' => 'Other supporting school records',
        ],

        'transfer_methods' => [
            'email' => 'Official school email',
            'lis' => 'DepEd LIS record-transfer facility',
            'sealed' => 'Sealed physical document',
            'courier' => 'Courier',
            'hand_carry' => 'Hand-carried (signed and sealed envelope)',
        ],

        'outbound_reasons' => [
            'Transfer in',
            'New enrollment',
            'Continuing record completion',
            'Temporarily enrolled — follow-up',
            'Other',
        ],

        // Days after a request is sent before the Registrar is prompted to
        // chase it, and the point at which an unanswered one is called
        // overdue. Chasing a previous school is what keeps a transferee on
        // Temporarily Enrolled, so the follow-up clock is the whole workflow.
        'followup_days' => 7,

        'escalate_after_days' => 30,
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
    | Security
    |--------------------------------------------------------------------------
    |
    | The parts of the school's security posture that are POLICY rather than
    | mechanism. The Super Administrator's Security Policy screen overrides the
    | numbers it owns (lockout threshold, session timeout, password rules) in
    | `security_policies`; what lives here is the shape those rules apply to —
    | which roles count as privileged, and how hard the login route is throttled.
    |
    | Rate limiting and account lockout answer two different questions and are
    | configured apart on purpose. Lockout protects ONE account against repeated
    | guesses. It does nothing against one password tried across two hundred
    | accounts — every account sees a single failure and none of them ever
    | reaches its threshold. `login_rate_limit.per_ip` is the one that catches
    | that, and it is why relaxing one must never quietly relax the other.
    |
    */

    'security' => [
        /*
        | THREE TIERS, AND THE THIRD IS A RULE RATHER THAN A DEFAULT.
        |
        | The Super Administrator's policy switch decides whether a second
        | factor is ENFORCED at all; these lists decide who it applies to when
        | it is. Enrolling is open to every account regardless of tier —
        | /setup-2fa is reachable by anybody signed in, and every portal offers
        | it from the account menu. What differs is who is *made* to.
        |
        |   required       — confined to the enrollment screen once enforcement
        |                    is on. Every office that can move a learner's
        |                    record, take money, decide a clearance, or write a
        |                    grade.
        |
        |   optional       — may enrol, never compelled. The Canteen and the
        |                    Library run counters: a lost phone at the lunch
        |                    queue stops the queue, and neither holds academic
        |                    or financial records that the offices above do not
        |                    already hold. A school that decides otherwise moves
        |                    the role up a list; nothing in code assumes it.
        |
        |   never_required — CANNOT be compelled, whatever any list says. See
        |                    below.
        |
        | A second factor imposed on somebody with nothing sensitive to protect
        | is the control everybody learns to work around, which is why this is
        | three lists and not one flag.
        */
        'two_factor_roles' => [
            'required' => [
                'super_admin',
                'admin',
                'registrar',
                'accounting',
                'school_head',
                'guidance',
                'adviser',
            ],

            'optional' => ['canteen', 'library'],

            /*
            | FAMILY ACCOUNTS ARE NEVER COMPELLED, AND THIS IS ENFORCED IN CODE
            | RATHER THAN LEFT TO THIS LIST BEING CORRECT.
            |
            | A learner is a child, and a guardian is a parent who may share one
            | phone between them, may not own a smartphone at all, and has no
            | office to walk into when they are locked out at 9pm the night a
            | report card is published. Compelling a second factor there does not
            | protect the school's records — those live behind staff accounts —
            | it just locks families out of their own child's information.
            |
            | `TwoFactor::required()` refuses these roles whatever the required
            | list holds, so widening that list by accident cannot lock a family
            | out. Same shape as the rule that the Administrator can never be
            | granted grades, promotion or rollover: a statement about the nature
            | of the thing, not a default somebody can edit their way past.
            |
            | They may still enrol voluntarily, and the family portals offer it.
            */
            'never_required' => ['student', 'parent'],
        ],

        'two_factor' => [
            // What an authenticator app shows above the code.
            'issuer' => env('MMSC_2FA_ISSUER', 'MMSC Portal'),

            /*
            | How many 30-second steps either side of now are accepted. One
            | covers an ordinary clock drift between a phone and the server;
            | widening it widens the window a stolen code stays usable in.
            */
            'window' => 1,

            // Single-use codes issued at enrollment, for a lost phone.
            'recovery_code_count' => 8,
        ],

        /*
        | Login throttling. Both limits count FAILURES only — a computer lab of
        | forty learners signing in at once is not an attack, and a limiter that
        | counted successful sign-ins would lock out the whole room every
        | morning. A success clears the per-account counter.
        */
        'login_rate_limit' => [
            // One account from one address.
            'per_account_attempts' => 5,
            'per_account_decay_minutes' => 1,

            /*
            | One address across ALL accounts — the password-spraying case.
            | Set high enough that a shared school NAT does not trip on ordinary
            | use, low enough that walking a password down a staff list does.
            | Null switches this limiter off entirely.
            */
            'per_ip_attempts' => 30,
            'per_ip_decay_minutes' => 5,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Database backups
    |--------------------------------------------------------------------------
    |
    | A backup file is the single largest concentration of personal data this
    | school holds — every learner's birth record, every guardian's number,
    | every peso. Encrypting it is on by default for that reason, and the cost
    | is stated rather than hidden: the key is derived from APP_KEY, so a
    | school that loses APP_KEY loses its backups with it.
    |
    | Turn `encrypt` off only where the destination itself is encrypted (an
    | encrypted volume or bucket) and the school has decided that is enough.
    |
    */

    'backup' => [
        'encrypt' => env('MMSC_BACKUP_ENCRYPT', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | System administrator notifications
    |--------------------------------------------------------------------------
    |
    | Operational alerts go to the system administrator, separately from the
    | public contact inbox and the mail account used to send application mail.
    |
    */

    'system' => [
        'admin_email' => env('MMSC_SYSTEM_ADMIN_EMAIL', 'mmsc.isdev@gmail.com'),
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
