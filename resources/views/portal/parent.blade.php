@php
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:home-smile-bold', 'label' => 'Dashboard', 'count' => null],
        ['tab' => 'profile', 'icon' => 'solar:user-id-bold', 'label' => 'My Information', 'count' => null],
    ]],
    ['title' => 'My Transactions', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:clipboard-check-bold', 'label' => 'Clearance', 'count' => 2],
        ['tab' => 'documents', 'icon' => 'solar:printer-bold', 'label' => 'Documents', 'count' => 1],
        ['tab' => 'reenroll', 'icon' => 'solar:restart-square-bold', 'label' => 'Re-enrollment', 'count' => null],
    ]],
    ['title' => 'Information', 'items' => [
        ['tab' => 'announcements', 'icon' => 'solar:notification-unread-lines-bold', 'label' => 'Announcements', 'count' => 2],
        ['tab' => 'settings', 'icon' => 'solar:settings-bold', 'label' => 'Settings', 'count' => null],
    ]],
];
@endphp
<x-layout title="Parent Portal — myMMSC" body-class="font-poppins">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
        <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    </x-slot:head>

    <script>
        function parentPortalData() {
            const PARENT = {
                name: @json(auth()->user()->name),
                first: @json(explode(' ', trim(auth()->user()->name))[0]),
                email: @json(auth()->user()->email),
                mobile: '',
                ini: @json(auth()->user()->initials),
            };

            /* Every child linked to this guardian's account, and each one's
               full record keyed by id. One parent keeps one login however many
               children they have at MMSC — the enroller reuses the existing
               account rather than issuing a second — so the switcher is the
               portal's central control, and every screen reads the active
               child's record rather than a fixed one. */
            const CHILDREN = @json($children);
            const RECORDS = @json($records);

            const KIDS = CHILDREN.map(c => {
                const rec = RECORDS[c.id];
                return {
                    id: c.id,
                    name: rec.identity.name, first: rec.identity.first_name, ini: rec.identity.initials,
                    sno: rec.identity.student_no, lrn: rec.identity.lrn,
                    grade: rec.identity.section_label,
                    adviser: rec.identity.adviser,
                    remarkLong: rec.profile_cards[2].rows.find(r => r.label === 'Records remark')?.value || '',
                    dob: rec.identity.date_of_birth, sex: rec.identity.sex, level: rec.identity.band_label,
                    nextGrade: rec.identity.grade_level,
                    portal: rec.portal_choice.parent_enabled,
                };
            });

            const DEPTS = [
                { key: 'cashier', label: 'Accounting', icon: 'solar:wallet-bold', officer: 'Arnel P. Batac', state: 'hold', updated: 'Updated 27 Jul 2026',
                    detail: [
                        { label: 'Reason', value: 'Unsettled tuition balance' },
                        { label: 'Amount', value: '₱2,400.00 — 2nd quarter' },
                        { label: 'Due', value: '15 August 2026' },
                    ],
                    how: 'Settle over the counter at the Accounting window (Ground Floor, 8:00 AM–4:00 PM). The hold lifts once Accounting posts your payment.' },
                { key: 'registrar', label: 'Registrar', icon: 'solar:folder-bold', officer: 'Ma. Rosario Cruz', state: 'pend', updated: 'Awaiting sign-off',
                    detail: [
                        { label: 'Reason', value: 'Permanent record still being validated' },
                        { label: 'Document', value: 'Form 137 / SF10 from previous school' },
                        { label: 'Status', value: 'Follow-up letter sent 22 Jul 2026' },
                    ],
                    how: 'No action needed from you — the Registrar is chasing the record from your previous school and will sign off once it arrives.' },
                { key: 'canteen', label: 'Canteen', icon: 'solar:chef-hat-bold', officer: 'Teresita M. Gomez', state: 'ok', updated: 'Cleared 22 Jul 2026',
                    detail: [
                        { label: 'Checked', value: 'Canteen charge account balance' },
                        { label: 'Result', value: 'No outstanding balance' },
                        { label: 'Signed by', value: 'Teresita M. Gomez' },
                    ] },
                { key: 'guidance', label: 'Guidance', icon: 'solar:user-heart-bold', officer: 'Ms. Cherry Ilagan', state: 'ok', updated: 'Cleared 21 Jul 2026',
                    detail: [
                        { label: 'Checked', value: 'Discipline record, community service' },
                        { label: 'Result', value: 'No pending case' },
                        { label: 'Signed by', value: 'Ms. Cherry Ilagan' },
                    ] },
                { key: 'library', label: 'Librarian', icon: 'solar:book-bold', officer: 'Marilou Salas', state: 'hold', updated: 'Updated 27 Jul 2026',
                    detail: [
                        { label: 'Reason', value: '1 unreturned book' },
                        { label: 'Title', value: 'Science Encyclopedia, Vol. 3' },
                        { label: 'Due', value: '15 July 2026 — 15 days overdue' },
                    ],
                    how: 'Return the book at the Library counter. Overdue fine of ₱5.00 per school day applies and is collected by Accounting.' },
                { key: 'schoolhead', label: 'School Head', icon: 'solar:medal-star-bold', officer: 'Dr. Ramon B. Aquino', state: 'ok', updated: 'Cleared 26 Jul 2026',
                    detail: [
                        { label: 'Checked', value: 'Final administrative sign-off' },
                        { label: 'Result', value: 'All other offices cleared' },
                        { label: 'Signed by', value: 'Dr. Ramon B. Aquino' },
                    ] },
                { key: 'adviser', label: 'Class Adviser', icon: 'solar:user-id-bold', officer: '', state: 'ok', updated: 'Cleared 25 Jul 2026',
                    detail: [
                        { label: 'Checked', value: 'Projects and performance tasks per subject' },
                        { label: 'Result', value: 'All subject teachers signed' },
                        { label: 'Signed by', value: '' },
                    ] },
            ];

            const CATALOG = [
                { label: 'Certificate of Enrollment', note: 'Proof that you are currently enrolled this school year', days: '2–3 days', gated: false },
                { label: 'Certificate of Good Moral Character', note: 'Signed by Guidance and the Principal', days: '3–5 days', gated: true },
                { label: 'Certified Copy of SF9 (Report Card)', note: 'Certified true copy of your latest report card', days: '3–5 days', gated: true },
                { label: 'Certified Copy of SF10 / Form 137', note: 'Permanent record — DepEd Order No. 54 s. 2016 & No. 11 s. 2018 require this to transmit school-to-school only. Ask your child\'s receiving school to send an official request.', days: '—', gated: false, restricted: true },
                { label: 'Certificate of Good Standing', note: 'States you have no outstanding obligation', days: '3–5 days', gated: true },
                { label: 'Certification of Grade Level Completion', note: 'For learners who finished the previous grade level', days: '3–5 days', gated: false },
            ];

            const NOTICES = [
                { tag: 'Enrollment', title: 'Re-enrollment for S.Y. 2027–2028 opens April 1', body: "Reservation slips may be filed at the Registrar's Office starting January 15. Continuing learners keep their slots until March 31 — after that, slots are released to new applicants.", date: '28 Jul 2026', author: "Registrar's Office", pin: true },
                { tag: 'Clearance', title: 'End-of-quarter clearance runs 03–07 August', body: 'Seven offices sign off: Accounting, Registrar, Canteen, Guidance, Librarian, School Head and your child\'s Class Adviser. Watch the Clearance page — statuses update the moment an office signs.', date: '27 Jul 2026', author: "Registrar's Office", pin: false },
                { tag: 'Registrar', title: 'Reminder on incomplete permanent records', body: 'Learners temporarily enrolled pending an SF10 must have the record on file before the end of the first quarter. The Registrar is following up directly with the previous school.', date: '24 Jul 2026', author: 'Ma. Rosario Cruz', pin: false },
                { tag: 'Deadline', title: 'Document requests for August release close 07 August', body: 'Requests filed after this date are processed in the next release batch. Clearance-gated documents are only counted once clearance is complete.', date: '22 Jul 2026', author: "Registrar's Office", pin: false },
                { tag: 'Graduation', title: 'Grade 10 completers: SF10 endorsement schedule', body: 'Completers moving to Senior High School may claim their endorsed permanent record starting 10 August, provided all six clearance offices have signed.', date: '18 Jul 2026', author: "Registrar's Office", pin: false },
                { tag: 'Registrar', title: 'Office hours during the enrollment period', body: "The Registrar's Office is open 7:30 AM to 5:00 PM on weekdays and 8:00 AM to 12:00 NN on Saturdays until 31 August 2026.", date: '15 Jul 2026', author: "Registrar's Office", pin: false },
            ];

            const TAG_TONE = {
                Enrollment: { tagBg: '#eff6ff', tagFg: '#2563eb' },
                Clearance: { tagBg: '#fffbeb', tagFg: '#d97706' },
                Registrar: { tagBg: '#f0fdf4', tagFg: '#16a34a' },
                Deadline: { tagBg: '#fef2f2', tagFg: '#dc2626' },
                Graduation: { tagBg: '#faf5ff', tagFg: '#9333ea' },
            };

            const TONE = {
                ok: { status: 'CLEARED', chipBg: '#dcfce7', chipFg: '#16a34a', tileBg: '#f0fdf4', tileFg: '#16a34a', bar: '#16a34a', detailBg: '#f8fafc', detailBorder: '#f1f5f9' },
                pend: { status: 'WAITING', chipBg: '#fef9c3', chipFg: '#a16207', tileBg: '#fffbeb', tileFg: '#d97706', bar: '#f59e0b', detailBg: '#fffbeb', detailBorder: '#fde68a' },
                hold: { status: 'ON HOLD', chipBg: '#fee2e2', chipFg: '#dc2626', tileBg: '#fef2f2', tileFg: '#dc2626', bar: '#dc2626', detailBg: '#fef2f2', detailBorder: '#fecaca' },
            };

            const trackStep = (label, when, state, last) => {
                const done = state === 'done';
                const now = state === 'now';
                const block = state === 'block';
                return {
                    label, when,
                    icon: done ? 'solar:check-circle-bold' : (block ? 'solar:lock-keyhole-minimalistic-bold' : (now ? 'solar:clock-circle-bold' : 'solar:minus-circle-linear')),
                    dotBg: done ? '#0d4c8f' : (block ? '#fee2e2' : (now ? '#fef9c3' : '#ffffff')),
                    iconFg: done ? '#ffffff' : (block ? '#dc2626' : (now ? '#a16207' : '#cbd5e1')),
                    ring: done ? '#bfdbfe' : (block ? '#fecaca' : (now ? '#fde68a' : '#e2e8f0')),
                    line: done ? '#0d4c8f' : '#e2e8f0',
                    lineLast: !!last,
                    fg: done ? '#334155' : (block ? '#dc2626' : (now ? '#a16207' : '#94a3b8')),
                };
            };

            const ACTIVE_REQUESTS = [
                {
                    doc: 'Certificate of Good Moral Character', ref: 'REQ-26-0188', copies: '1 copy',
                    purpose: 'Transferring to another school', date: '28 Jul 2026',
                    status: 'On hold — clearance pending', chipBg: '#fee2e2', chipFg: '#dc2626',
                    track: [
                        trackStep('Submitted', 'Jul 28', 'done'),
                        trackStep('Clearance check', 'Blocked', 'block'),
                        trackStep('Processing', 'Waiting', 'todo'),
                        trackStep('Ready to claim', '—', 'todo', true),
                    ],
                    log: [
                        { date: 'Jul 28', text: "Request received by the Registrar's Office — logged as REQ-26-0188." },
                        { date: 'Jul 28', text: 'Automatic clearance check found 2 holds; request tagged On hold.' },
                        { date: 'Jul 27', text: 'Library hold placed — 1 unreturned book (Marilou Salas).' },
                    ],
                    hasBlockers: true,
                    blockers: [
                        { icon: 'solar:wallet-bold', text: 'Accounting — ₱2,400 balance' },
                        { icon: 'solar:book-bold', text: 'Library — 1 unreturned book' },
                    ],
                },
                {
                    doc: 'Certificate of Enrollment', ref: 'REQ-26-0171', copies: '2 copies',
                    purpose: 'Scholarship application', date: '18 Jul 2026',
                    status: 'Ready to claim', chipBg: '#dcfce7', chipFg: '#16a34a',
                    track: [
                        trackStep('Submitted', 'Jul 18', 'done'),
                        trackStep('Clearance check', 'Not required', 'done'),
                        trackStep('Processing', 'Jul 21', 'done'),
                        trackStep('Ready to claim', 'Jul 22', 'done', true),
                    ],
                    log: [
                        { date: 'Jul 22', text: 'Printed and signed by the Registrar — ready for release.' },
                        { date: 'Jul 21', text: 'Enrollment verified against the current school year record.' },
                        { date: 'Jul 18', text: 'Request received — no clearance gate for this document.' },
                    ],
                    hasBlockers: false, blockers: [],
                },
            ];

            const HISTORY = [
                { ref: 'REQ-26-0188', item: 'Certificate of Good Moral Character', filed: '28 Jul 2026', closed: '—', outcome: 'On hold', chipBg: '#fee2e2', chipFg: '#dc2626' },
                { ref: 'REQ-26-0171', item: 'Certificate of Enrollment', filed: '18 Jul 2026', closed: '22 Jul 2026', outcome: 'Ready to claim', chipBg: '#dcfce7', chipFg: '#16a34a' },
                { ref: 'REN-26-0044', item: 'Reservation for S.Y. 2027–2028', filed: '12 Jul 2026', closed: '12 Jul 2026', outcome: 'Reserved', chipBg: '#eff6ff', chipFg: '#2563eb' },
                { ref: 'REQ-26-0118', item: 'Certified Copy of SF9 (Report Card)', filed: '20 Jun 2026', closed: '26 Jun 2026', outcome: 'Claimed', chipBg: '#f1f5f9', chipFg: '#64748b' },
                { ref: 'CLR-26-0009', item: 'Year-end clearance S.Y. 2025–2026', filed: '30 Mar 2026', closed: '08 Apr 2026', outcome: 'Completed', chipBg: '#f1f5f9', chipFg: '#64748b' },
                { ref: 'ENR-26-0311', item: 'Enrollment confirmation S.Y. 2026–2027', filed: '01 Jun 2026', closed: '03 Jun 2026', outcome: 'Confirmed', chipBg: '#f1f5f9', chipFg: '#64748b' },
            ];

            const STEP_DEF = [
                ['Start Re-enrollment', 'Reservation filed 12 Jul 2026', 'done'],
                ['Review Student Information', '2 offices still holding clearance', 'block'],
                ['Confirm Grade Level', 'Registrar confirms next grade & section', 'todo'],
                ['Review Assessment of Fees', 'Accounting issues after clearance', 'todo'],
                ['Select Payment Plan', 'Full Payment or Installment', 'todo'],
                ['Proceed to Payment', 'Pay at School or Online Payment', 'todo'],
                ['Accounting Confirms Payment', 'O.R. verified against assessment', 'todo'],
                ['Registrar Finalizes Enrollment', 'Section and schedule assigned', 'todo'],
                ['Officially Enrolled', 'S.Y. 2027–2028', 'todo'],
            ];

            const TITLES = {
                dashboard: ['My Dashboard', 'Enrollment, clearance and request status at a glance'],
                profile: ['My Information', "Personal and academic record on file with the Registrar"],
                clearance: ['Clearance Monitor', 'Seven offices · real-time sign-off status'],
                documents: ['Document Requests', 'File a request and track it to release'],
                reenroll: ['Re-enrollment', 'S.Y. 2027–2028 · continuing learner'],
                announcements: ['Announcements', "Notices from the Registrar's Office"],
                settings: ['Settings', 'Contact details, password and notifications'],
            };

            return {
                screen: 'dashboard', collapsed: true, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
                userMenuOpen: false, childMenuOpen: false, childIdx: 0, searchQuery: '',
                openDept: 'cashier', docTab: 'request', selectedDoc: 'Certificate of Good Moral Character',
                docHelpPinned: false, docHelpHover: false, annFilter: 'All',

                // Set true (e.g. per-child, once a real backend feeds this) to show the read-only
                // archive banner and disable active features for alumni/withdrawn/transferred learners.
                archiveMode: false, archiveStatus: 'TRANSFERRED OUT', archiveDate: 'August 15, 2026',

                parent: PARENT,
                kids: KIDS,
                get activeChild() { return this.kids[this.childIdx] || {}; },

                // The active child's real record — the single thing every
                // screen below reads. Switching child switches this, so no
                // screen can be showing one child's data under another's name.
                get rec() { return this.activeChild.id ? RECORDS[this.activeChild.id] : null; },
                get hasRecord() { return this.rec !== null; },
                get hasChildren() { return this.kids.length > 0; },

                get navExpanded() { return !this.collapsed || this.sidebarHover; },
                sidebarMouseEnter() {
                    if (!this.collapsed) return;
                    clearTimeout(this.sidebarHoverTimer);
                    this.sidebarHoverTimer = setTimeout(() => { this.sidebarHover = true; }, 150);
                },
                sidebarMouseLeave() {
                    clearTimeout(this.sidebarHoverTimer);
                    this.sidebarHover = false;
                },

                go(screen, extra) { this.screen = screen; this.mobileSidebarOpen = false; Object.assign(this, extra || {}); },

                get pageTitle() { return (TITLES[this.screen] || TITLES.dashboard)[0]; },
                get pageSubtitle() { return (TITLES[this.screen] || TITLES.dashboard)[1]; },

                toggleChildMenu() { this.childMenuOpen = !this.childMenuOpen; },
                selectChild(i) { this.childIdx = i; this.childMenuOpen = false; },
                get childList() {
                    return this.kids.map((k, i) => ({
                        ...k,
                        active: i === this.childIdx,
                        avBg: i === this.childIdx ? '#0d4c8f' : '#e2e8f0',
                        avFg: i === this.childIdx ? '#fff' : '#475569',
                        tag: k.portal ? 'STUDENT LOGIN' : 'PARENT ONLY',
                        tagBg: k.portal ? '#dcfce7' : '#f1f5f9',
                        tagFg: k.portal ? '#15803d' : '#64748b',
                        tagHint: k.portal ? 'Has an active Student Portal account' : 'No Student Portal account yet — parent access only',
                    }));
                },

                /* Clearance, read live off the active child's seven sign-off
                   rows. The dashboard tile links straight here, so both read
                   one source — a tile disagreeing with the screen behind it is
                   worse than either being absent. A missing row reads as
                   Pending, never Cleared. */
                get clearanceDepts() { return this.rec ? this.rec.clearance.departments : []; },
                get depts() {
                    return this.clearanceDepts.map(d => {
                        const state = d.status === 'cleared' ? 'ok' : (d.status === 'uncleared' ? 'hold' : 'pend');
                        const tn = TONE[state];
                        // Icons stay with the mockup's per-office mapping —
                        // decoration, not data.
                        const meta = DEPTS.find(x => x.key === d.key) || {};
                        return {
                            key: d.key, label: d.label, icon: meta.icon || 'solar:clipboard-check-bold',
                            officer: d.key === 'adviser' ? (this.activeChild.adviser || '') : '',
                            updated: d.updated ? ('Updated ' + d.updated) : 'Awaiting sign-off',
                            status: d.status_label, chipBg: d.chipBg, chipFg: d.chipFg,
                            tileBg: tn.tileBg, tileFg: tn.tileFg,
                            open: this.openDept === d.key,
                            detailBg: tn.detailBg, detailBorder: tn.detailBorder,
                            detail: [
                                { label: 'Status', value: d.status_label },
                                { label: 'Reason', value: d.reason || (d.status === 'cleared' ? 'No outstanding item' : 'Not yet signed off') },
                            ],
                            how: d.status === 'uncleared'
                                ? 'Settle this with the office concerned. The hold lifts as soon as they mark it cleared.'
                                : '',
                        };
                    });
                },
                get clearanceBar() { return this.clearanceDepts.map(d => d.bar); },
                get clearedCount() { return this.rec ? this.rec.clearance.cleared : 0; },
                get clearanceTotal() { return this.rec ? this.rec.clearance.total : 7; },
                get holdCount() { return this.clearanceDepts.filter(d => d.status === 'uncleared').length; },
                get pendCount() { return this.clearanceDepts.filter(d => d.status === 'pending').length; },
                toggleDept(key) { this.openDept = this.openDept === key ? null : key; },

                get catalog() {
                    return CATALOG.map(c => {
                        const on = this.selectedDoc === c.label;
                        return {
                            label: c.label, note: c.note, days: c.restricted ? 'Restricted' : c.days,
                            gated: !!c.gated, restricted: !!c.restricted,
                            border: c.restricted ? '#fecaca' : (on ? '#0d4c8f' : '#f1f5f9'),
                            bg: c.restricted ? '#fef2f2' : (on ? '#eff6ff' : '#ffffff'),
                            dotRing: c.restricted ? '#fca5a5' : (on ? '#0d4c8f' : '#cbd5e1'),
                            dotInner: on && !c.restricted ? '#0d4c8f' : 'transparent',
                            daysColor: c.restricted ? '#b91c1c' : '#64748b',
                            selectable: !c.restricted,
                        };
                    });
                },
                selectDoc(c) { if (c.selectable) this.selectedDoc = c.label; },

                get activeRequests() { return ACTIVE_REQUESTS; },
                get history() { return HISTORY; },

                get steps() {
                    return STEP_DEF.map((st, i) => {
                        const done = st[2] === 'done';
                        const block = st[2] === 'block';
                        return {
                            title: st[0], note: st[1],
                            icon: done ? 'solar:check-circle-bold' : (block ? 'solar:lock-keyhole-minimalistic-bold' : 'solar:minus-circle-linear'),
                            dotBg: done ? '#0d4c8f' : (block ? '#fee2e2' : '#ffffff'),
                            dotFg: done ? '#ffffff' : (block ? '#dc2626' : '#cbd5e1'),
                            ring: done ? '#bfdbfe' : (block ? '#fecaca' : '#e2e8f0'),
                            lineBg: done ? '#0d4c8f' : '#e2e8f0',
                            last: i === STEP_DEF.length - 1,
                            titleFg: done ? '#334155' : (block ? '#dc2626' : '#94a3b8'),
                        };
                    });
                },

                get filteredNotices() {
                    return NOTICES.filter(n => this.annFilter === 'All' || n.tag === this.annFilter).map(n => ({
                        tag: n.tag, title: n.title, body: n.body, date: n.date, author: n.author,
                        pin: !!n.pin, cardBorder: n.pin ? '#fde68a' : '#e2e8f0',
                        ...TAG_TONE[n.tag],
                    }));
                },
                get latestNotices() { return NOTICES.slice(0, 3).map(n => ({ tag: n.tag, date: n.date, title: n.title, ...TAG_TONE[n.tag] })); },
                annFilters: ['All', 'Registrar', 'Enrollment', 'Clearance', 'Deadline', 'Graduation'],

                get stats() { return this.rec ? this.rec.stats : []; },
                get todo() { return this.rec ? this.rec.todo : []; },

                quickActions: [
                    { label: 'Request a document', icon: 'solar:printer-bold', border: '#bfdbfe', fg: '#2563eb', screen: 'documents', extra: { docTab: 'request' } },
                    { label: 'View clearance', icon: 'solar:clipboard-check-bold', border: '#fdba74', fg: '#ea580c', screen: 'clearance' },
                    { label: 'Re-enroll for 2027–2028', icon: 'solar:restart-square-bold', border: '#d8b4fe', fg: '#9333ea', screen: 'reenroll' },
                    { label: 'Update my contact details', icon: 'solar:phone-bold', border: '#86efac', fg: '#16a34a', screen: 'settings' },
                ],

                get profileCards() { return this.rec ? this.rec.profile_cards : []; },

                get recordStrip() {
                    const kid = this.activeChild;
                    return [
                        { label: 'School year', value: this.rec ? ('S.Y. ' + this.rec.identity.academic_year) : '—' },
                        { label: 'Grade & section', value: kid.grade || '—' },
                        { label: 'Class adviser', value: kid.adviser || '—' },
                        { label: 'Records remark', value: kid.remarkLong || '—' },
                    ];
                },

                /* ----------------------------------------------------------
                 | Request a record correction — identical ticket, identical
                 | rules as the Student Portal, sharing <x-correction-modal />.
                 | The only difference is that a parent has to say *which*
                 | child, and the server re-checks that against their own
                 | linkage rather than trusting the id in the body.
                 --------------------------------------------------------- */
                corrOpen: false, corrField: '', corrValue: '', corrReason: '',
                corrFile: null, corrFileName: '', corrBusy: false, corrError: '', corrDragging: false,

                get corrFields() { return this.rec ? this.rec.correction.fields : []; },
                get corrRequests() { return this.rec ? this.rec.correction.requests : []; },
                get corrMaxKb() { return this.rec ? this.rec.correction.max_upload_kb : 5120; },
                get corrSelected() { return this.corrFields.find(f => f.key === this.corrField) || null; },
                get corrCurrent() { return this.corrSelected ? (this.corrSelected.current || '—') : ''; },
                get corrInputType() { return this.corrSelected ? this.corrSelected.input : 'text'; },
                get corrSubjectLine() { return this.rec ? (this.rec.identity.name + ' · ' + this.rec.identity.student_no) : ''; },

                get corrCanSubmit() {
                    return !!this.corrField
                        && !!this.corrSelected && !this.corrSelected.open
                        && this.corrValue.trim().length > 0
                        && this.corrReason.trim().length >= 10
                        && this.corrFile !== null
                        && !this.corrBusy;
                },

                openCorrection(field) {
                    if (!this.rec) return;
                    this.corrError = ''; this.corrField = field || ''; this.corrValue = '';
                    this.corrReason = ''; this.corrFile = null; this.corrFileName = '';
                    this.corrOpen = true;
                },
                closeCorrection() { this.corrOpen = false; this.corrBusy = false; },
                onCorrFieldChange() {
                    this.corrValue = this.corrSelected ? (this.corrSelected.current || '') : '';
                    this.corrError = '';
                },
                pickCorrFile(fileList) {
                    const file = fileList && fileList[0];
                    if (!file) return;
                    if (file.size > this.corrMaxKb * 1024) {
                        this.corrError = 'That file is larger than ' + Math.round(this.corrMaxKb / 1024) + 'MB.';
                        return;
                    }
                    this.corrError = ''; this.corrFile = file; this.corrFileName = file.name;
                },
                onCorrDrop(e) { this.corrDragging = false; this.pickCorrFile(e.dataTransfer.files); },
                clearCorrFile() { this.corrFile = null; this.corrFileName = ''; },

                async submitCorrection() {
                    if (!this.corrCanSubmit) return;
                    this.corrBusy = true; this.corrError = '';

                    const body = new FormData();
                    body.append('student_id', this.activeChild.id);
                    body.append('field_key', this.corrField);
                    body.append('requested_value', this.corrValue.trim());
                    body.append('reason', this.corrReason.trim());
                    body.append('document', this.corrFile);

                    try {
                        const res = await fetch('{{ route('portal.corrections.store') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Accept': 'application/json',
                            },
                            body,
                        });
                        const data = await res.json();
                        if (!res.ok) { this.corrError = data.message || 'That request could not be submitted.'; this.corrBusy = false; return; }
                        window.location.reload();
                    } catch (e) {
                        this.corrError = 'Could not reach the server. Please try again.';
                        this.corrBusy = false;
                    }
                },

                /* ----------------------------------------------------------
                 | Request a section transfer.
                 |
                 | Only reachable once the child's sectioning is finalized —
                 | while it is a draft there is no published placement to move
                 | from, and `transfer.allowed` says exactly why when it is
                 | blocked rather than the button simply vanishing.
                 --------------------------------------------------------- */
                transferModalOpen: false, transferTarget: '', transferReason: '',
                transferBusy: false, transferError: '',

                get transfer() { return this.rec ? this.rec.transfer : null; },
                get transferOptions() { return this.transfer ? this.transfer.targets : []; },
                get hasPendingTransfer() { return !!(this.transfer && this.transfer.open); },
                get transferAllowed() { return !!(this.transfer && this.transfer.allowed); },
                get transferBlockedReason() { return this.transfer ? this.transfer.blocked_reason : null; },
                get transferMinReason() { return this.transfer ? this.transfer.min_reason_length : 10; },

                openTransferModal() {
                    if (!this.transferAllowed) return;
                    this.transferModalOpen = true; this.transferTarget = '';
                    this.transferReason = ''; this.transferError = '';
                },
                closeTransferModal() { this.transferModalOpen = false; this.transferBusy = false; },
                get transferSubmitDisabled() {
                    return !(this.transferTarget && this.transferReason.trim().length >= this.transferMinReason) || this.transferBusy;
                },

                async submitTransfer() {
                    if (this.transferSubmitDisabled) return;
                    this.transferBusy = true; this.transferError = '';
                    try {
                        const res = await fetch('{{ route('portal.transfers.store') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                student_id: this.activeChild.id,
                                to_section_id: this.transferTarget,
                                reason: this.transferReason.trim(),
                            }),
                        });
                        const data = await res.json();
                        if (!res.ok) { this.transferError = data.message || 'That request could not be submitted.'; this.transferBusy = false; return; }
                        window.location.reload();
                    } catch (e) {
                        this.transferError = 'Could not reach the server. Please try again.';
                        this.transferBusy = false;
                    }
                },

                /* Parent Portal account: compulsory through Elementary, the
                   family's choice from Junior High up, and only once enrolled. */
                get portalChoice() { return this.rec ? this.rec.portal_choice : null; },
                async setParentAccess(enabled) {
                    if (!this.rec || this.portalChoice.parent_required) return;
                    try {
                        const res = await fetch('{{ route('portal.parent-access') }}', {
                            method: 'PATCH',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ student_id: this.activeChild.id, enabled }),
                        });
                        if (res.ok) window.location.reload();
                    } catch (e) { /* leave the toggle where it was */ }
                },

                goClearance() { this.go('clearance'); },
                goCashier() { this.go('clearance', { openDept: 'cashier' }); },
                goLibrary() { this.go('clearance', { openDept: 'library' }); },
                goDocuments() { this.go('documents', { docTab: 'active' }); },
                goAnnouncements() { this.go('announcements'); },
                goReenroll() { this.go('reenroll'); },

                blockers: [
                    { office: 'Accounting', text: '₱2,400 balance — 2nd quarter tuition, due 15 August 2026', icon: 'solar:wallet-bold' },
                    { office: 'Library', text: '1 unreturned book — Science Encyclopedia, Vol. 3', icon: 'solar:book-bold' },
                ],

                get confirmItems() {
                    const kid = this.activeChild;
                    return [
                        { label: 'Grade level for next year', value: kid.nextGrade, icon: 'solar:notebook-bold', fg: '#2563eb', status: 'Set by registrar', chipBg: '#eff6ff', chipFg: '#2563eb' },
                        { label: 'Home address', value: 'Blk 7 Lot 12, Sampaguita St., Cabuyao', icon: 'solar:home-2-bold', fg: '#64748b', status: 'Confirm', chipBg: '#fef9c3', chipFg: '#a16207' },
                        { label: 'Guardian and contact number', value: PARENT.name + ' · ' + PARENT.mobile, icon: 'solar:users-group-rounded-bold', fg: '#64748b', status: 'Confirm', chipBg: '#fef9c3', chipFg: '#a16207' },
                        { label: 'Permanent record (SF10)', value: 'Awaiting copy from previous school', icon: 'solar:folder-bold', fg: '#d97706', status: 'Pending', chipBg: '#fee2e2', chipFg: '#dc2626' },
                    ];
                },

                keyDates: [
                    { mon: 'Aug', day: '15', title: 'Deadline to settle 2nd quarter balance', meta: 'Accounting · until 4:00 PM', bg: '#fef2f2', fg: '#dc2626' },
                    { mon: 'Jan', day: '15', title: 'Reservation filing opens', meta: "Registrar's Office", bg: '#eff6ff', fg: '#2563eb' },
                    { mon: 'Mar', day: '31', title: 'Last day to keep your slot', meta: 'Unreserved slots are released', bg: '#fffbeb', fg: '#d97706' },
                    { mon: 'Apr', day: '01', title: 'Re-enrollment for S.Y. 2027–2028 opens', meta: 'Online through this portal', bg: '#f0fdf4', fg: '#16a34a' },
                ],
            };
        }
    </script>

    <div x-data="parentPortalData()" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>

        {{-- SIDEBAR BACKDROP (mobile only) --}}
        <div x-show="mobileSidebarOpen" x-cloak x-transition.opacity @click="mobileSidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

        {{-- SIDEBAR --}}
        {{-- Outer box: the ONLY element whose width drives the flex layout (and therefore the header/content position). Hover-expansion never touches this. --}}
        <aside
            :class="[collapsed ? 'lg:w-20' : 'lg:w-64', mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
            @mouseenter="sidebarMouseEnter()"
            @mouseleave="sidebarMouseLeave()"
            class="fixed inset-y-0 left-0 z-50 w-64 flex-none transition-[width,transform] duration-200 ease-out lg:relative lg:inset-auto lg:z-auto lg:overflow-visible"
        >
            {{-- Inner panel: normally fills the outer box exactly. While collapsed+hovered, it detaches into an absolutely-positioned overlay wider than the icon rail, so content underneath never shifts. --}}
            <div
                :class="(collapsed && sidebarHover) ? 'lg:absolute lg:inset-y-0 lg:left-0 lg:w-64 lg:shadow-2xl' : 'w-full'"
                class="relative z-10 flex h-full flex-col border-r border-slate-100 bg-white transition-[width] duration-150 ease-out dark:border-slate-800 dark:bg-slate-950"
            >
                <div :class="!navExpanded ? 'lg:justify-center lg:px-2' : ''" class="flex h-17 flex-none items-center justify-start px-4 gap-2.5">
                    <x-mmsc-logo class="h-10 w-10 flex-none" />
                    <div :class="!navExpanded ? 'lg:hidden' : ''" class="flex min-w-0 flex-1 flex-col leading-tight">
                        <span class="text-[18px] font-bold tracking-tight text-[#0A3E76] dark:text-white">MMSC</span>
                        <span class="text-[11px] font-semibold text-[#2080C2] dark:text-mmsc-sky">Parent Portal</span>
                    </div>
                    <button @click="mobileSidebarOpen = false" class="w-8 h-8 flex-none flex items-center justify-center rounded-lg border-none bg-transparent text-slate-400 cursor-pointer lg:hidden" aria-label="Close menu">
                        <iconify-icon icon="solar:close-circle-linear" width="20"></iconify-icon>
                    </button>
                </div>

                <nav class="nsb flex flex-1 flex-col gap-0.5 overflow-y-auto p-3">
                    @foreach ($navGroups as $g)
                        <div class="mb-1.5 flex flex-col gap-0.5">
                            <div x-show="navExpanded" x-cloak class="flex items-center gap-2 px-3 pb-1.5 pt-2.5">
                                <span class="whitespace-nowrap text-[10px] font-bold uppercase tracking-[.11em] text-slate-400">{{ $g['title'] }}</span>
                                <span class="h-px flex-1 bg-slate-100 dark:bg-slate-800"></span>
                            </div>
                            <div x-show="!navExpanded" x-cloak class="mx-2 mb-1.5 mt-1 h-px bg-slate-100 dark:bg-slate-800"></div>
                            @foreach ($g['items'] as $n)
                                <button
                                    @click="go('{{ $n['tab'] }}')"
                                    :class="[navExpanded ? 'justify-start' : 'justify-center', screen === '{{ $n['tab'] }}' ? 'bg-[#eff6ff] text-[#0d4c8f] dark:bg-slate-800' : 'bg-transparent text-slate-500 dark:text-slate-400']"
                                    class="group relative flex h-10 w-full items-center gap-3 rounded-lg border-none px-3 text-left text-[13.5px] font-medium"
                                >
                                    <iconify-icon icon="{{ $n['icon'] }}" width="18" class="flex-none" :style="screen === '{{ $n['tab'] }}' ? 'color:#0d4c8f' : 'color:#94a3b8'"></iconify-icon>
                                    <span x-show="navExpanded" x-cloak class="flex-1">{{ $n['label'] }}</span>
                                    @if ($n['count'])
                                        <span x-show="navExpanded" x-cloak class="flex-none rounded-full bg-[#eff6ff] px-1.5 py-0.5 text-[10.5px] font-bold text-[#0d4c8f] dark:bg-slate-700">{{ $n['count'] }}</span>
                                    @endif
                                    {{-- Floating tooltip: only relevant in the true icon-only state, before hover-expansion kicks in --}}
                                    <span
                                        x-show="collapsed && !sidebarHover"
                                        x-cloak
                                        class="pointer-events-none absolute left-full top-1/2 z-[70] ml-2 -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-800 dark:bg-slate-700 px-2.5 py-1.5 text-[11.5px] font-semibold text-white opacity-0 shadow-lg transition-opacity duration-150 group-hover:opacity-100"
                                    >{{ $n['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                </nav>
                <div class="hidden border-t border-slate-100 p-3 dark:border-slate-800 lg:flex" :class="navExpanded ? 'justify-start' : 'justify-center'">
                    <button @click="collapsed = !collapsed" :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'" class="flex h-8 w-8 flex-none items-center justify-center rounded-[9px] border border-slate-200 bg-white text-slate-400 hover:border-[#0d4c8f] hover:bg-[#0d4c8f] hover:text-white dark:border-slate-700 dark:bg-slate-900">
                        <iconify-icon :icon="collapsed ? 'solar:alt-arrow-right-linear' : 'solar:alt-arrow-left-linear'" width="16"></iconify-icon>
                    </button>
                </div>
            </div>
        </aside>

        {{-- MAIN COLUMN --}}
        <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
            {{-- HEADER --}}
            <header class="flex min-h-16 flex-none flex-wrap items-center justify-between gap-y-2.5 border-b border-[#0a3a6e] bg-[#0D4C8F] px-3 sm:px-6 py-3">
                <div class="flex items-center gap-2.5 flex-1 min-w-[150px] sm:min-w-55">
                    <button @click="mobileSidebarOpen = true" class="w-9 h-9 flex-none flex items-center justify-center rounded-lg border-none bg-white/10 text-white cursor-pointer lg:hidden" aria-label="Open menu">
                        <iconify-icon icon="solar:hamburger-menu-linear" width="20"></iconify-icon>
                    </button>
                    <div class="min-w-0">
                        <h1 class="whitespace-nowrap text-base font-bold text-white truncate" x-text="pageTitle"></h1>
                        <p class="mt-0.5 text-xs text-blue-200 truncate" x-text="pageSubtitle"></p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-3">
                    {{-- Child switcher --}}
                    <div class="relative hidden sm:block" @click.outside="childMenuOpen = false">
                        <button @click="childMenuOpen = !childMenuOpen" title="Switch child" class="flex h-9.5 items-center gap-2.25 rounded-lg border border-white/22 bg-white/10 px-2.75 cursor-pointer">
                            <span class="flex h-5.5 w-5.5 flex-none items-center justify-center rounded-full bg-[#fde047] text-[9.5px] font-bold text-[#0c4583]" x-text="activeChild.ini"></span>
                            <span class="flex flex-col items-start leading-tight">
                                <span class="whitespace-nowrap text-[11.5px] font-semibold text-white" x-text="activeChild.first"></span>
                                <span class="whitespace-nowrap text-[9.5px] text-blue-200" x-text="activeChild.grade"></span>
                            </span>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="12" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="childMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-70 w-65.5 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_12px_32px_-8px_rgba(15,23,42,.22)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-1.25 border-b border-slate-100 px-2.5 pb-2 pt-2.25 dark:border-slate-700">
                                <div class="text-[11px] font-bold uppercase tracking-[.06em] text-slate-400">Parent account · <span x-text="parent.name"></span></div>
                                <div class="mt-0.75 text-[11px] text-slate-400">Switch between your enrolled children</div>
                            </div>
                            <template x-for="(c, i) in childList" :key="c.name">
                                <button @click="selectChild(i)" :class="c.active ? 'bg-[#eff6ff]' : 'bg-transparent'" class="flex w-full items-center gap-2.5 rounded-lg border-none px-2.5 py-2.25 text-left cursor-pointer">
                                    <span class="flex h-7 w-7 flex-none items-center justify-center rounded-full text-[10.5px] font-bold" :style="'background:' + c.avBg + ';color:' + c.avFg" x-text="c.ini"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="c.name"></span>
                                        <span class="mt-0.25 block text-[10.5px] text-slate-400" x-text="c.sno + ' · ' + c.grade"></span>
                                    </span>
                                    <span :title="c.tagHint" class="flex-none rounded-full px-1.75 py-0.5 text-[9.5px] font-bold" :style="'background:' + c.tagBg + ';color:' + c.tagFg" x-text="c.tag"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="hidden h-9.5 items-center gap-2 rounded-lg border border-white/22 bg-white/10 px-3 sm:inline-flex">
                        <iconify-icon icon="solar:calendar-bold" width="15" class="flex-none text-blue-200"></iconify-icon>
                        <span class="whitespace-nowrap text-xs font-semibold text-white">S.Y. 2026–2027</span>
                        <span class="rounded-full bg-[#dcfce7] px-1.75 py-px text-[9.5px] font-bold tracking-wide text-[#16a34a]">ENROLLED</span>
                    </div>
                    <div class="flex items-center gap-0.5">
                        <button @click="dark = !dark" class="flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
                            <iconify-icon :icon="dark ? 'solar:sun-2-bold' : 'solar:moon-stars-bold'" width="18"></iconify-icon>
                        </button>
                        <button @click="go('announcements')" class="relative flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
                            <iconify-icon icon="solar:bell-linear" width="18"></iconify-icon>
                            <span class="absolute right-1.75 top-1.75 h-1.75 w-1.75 rounded-full border-[1.5px] border-white bg-red-500"></span>
                        </button>
                    </div>
                    <span class="w-px h-6 bg-white/22 flex-none"></span>
                    <div class="relative" @click.outside="userMenuOpen = false">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-full border border-white/22 bg-white/10 py-1 pl-1 pr-2 cursor-pointer">
                            <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-[11.5px] font-bold text-white" x-text="parent.ini"></div>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-60 w-56.5 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-1.25 border-b border-slate-100 px-2.5 pb-2.25 pt-2.5 dark:border-slate-700">
                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="parent.name"></div>
                                <div class="text-[11px] text-slate-400" x-text="'Parent account · ' + kids.length + ' children linked'"></div>
                            </div>
                            <button @click="go('profile'); userMenuOpen = false" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-slate-600 dark:text-slate-300">
                                <iconify-icon icon="solar:user-circle-linear" width="15" class="flex-none"></iconify-icon>My Information
                            </button>
                            <button @click="go('settings'); userMenuOpen = false" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-slate-600 dark:text-slate-300">
                                <iconify-icon icon="solar:settings-linear" width="15" class="flex-none"></iconify-icon>Settings
                            </button>
                            <button type="submit" form="logout-form" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-red-600">
                                <iconify-icon icon="solar:logout-2-linear" width="15" class="flex-none"></iconify-icon>Logout
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="nsb flex-1 overflow-y-auto p-3 sm:p-6">

                {{-- ARCHIVE MODE BANNER --}}
                <div x-show="archiveMode" x-cloak class="mb-5 flex items-start gap-3 rounded-xl border border-slate-300 bg-slate-100 p-4 dark:border-slate-700 dark:bg-slate-800">
                    <iconify-icon icon="solar:archive-minimalistic-bold" width="19" class="mt-0.5 flex-none text-slate-600 dark:text-slate-300"></iconify-icon>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2.25">
                            <span class="text-[13.5px] font-bold text-slate-700 dark:text-slate-200">Read-Only Archive Access</span>
                            <span class="rounded-full bg-slate-200 px-2.25 py-0.5 text-[9.5px] font-bold text-slate-600 dark:bg-slate-700 dark:text-slate-300" x-text="archiveStatus"></span>
                        </div>
                        <div class="mt-1.25 max-w-180 text-[11.5px] leading-relaxed text-slate-500 dark:text-slate-400">
                            <span x-text="activeChild.first"></span>'s enrollment ended on <span x-text="archiveDate"></span>. You can still view and download past report cards, billing receipts, and certificates. Class schedules, LMS features, and active grading panels are disabled. Form 137 / SF10 is transmitted school-to-school on official request from the receiving school.
                        </div>
                    </div>
                </div>

                {{-- DASHBOARD --}}
                <div x-show="screen === 'dashboard'" class="flex flex-col gap-5">
                    <div class="grid grid-cols-1 gap-5 xl:grid-cols-[1.55fr_1fr]">
                        <div class="flex flex-col justify-between gap-5 rounded-[14px] border border-slate-200 bg-gradient-to-b from-[#E1EEFF] to-white p-6.5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-700 dark:from-slate-800 dark:to-slate-900">
                            <div class="flex flex-col gap-2.5">
                                <h2 class="m-0 text-[26px] font-semibold leading-tight tracking-tight text-slate-900 dark:text-white sm:text-[32px]">Good morning, <span x-text="parent.first"></span>! Here's <span class="font-bold text-mmsc-blue dark:text-mmsc-sky" x-text="activeChild.first"></span>'s status.</h2>
                                <p class="m-0 max-w-110 text-[13px] leading-relaxed text-slate-500 dark:text-slate-400">Your enrollment for S.Y. 2026–2027 is confirmed.</p>
                            </div>
                            <div class="grid grid-cols-2 gap-x-5 gap-y-3.5 border-t border-slate-100 pt-4.5 dark:border-slate-700">
                                <template x-for="r in recordStrip" :key="r.label">
                                    <div class="min-w-0">
                                        <div class="text-[9.5px] font-bold uppercase tracking-[.07em] text-slate-400" x-text="r.label"></div>
                                        <div class="mt-1.25 text-[13px] font-semibold text-slate-700 dark:text-slate-200" x-text="r.value"></div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4 rounded-[14px] border border-slate-200 bg-white p-6 dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex items-start justify-between gap-3.5">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.75">
                                        <iconify-icon icon="solar:danger-triangle-bold" width="14" class="flex-none text-red-600"></iconify-icon>
                                        <span class="text-[10.5px] font-bold uppercase tracking-[.12em] text-red-600">Needs your action</span>
                                    </div>
                                    <h3 class="m-0 mt-2.25 text-[17px] font-semibold tracking-tight text-slate-900 dark:text-white">Clearance incomplete</h3>
                                    <p class="m-0 mt-0.75 text-[11.5px] text-slate-500 dark:text-slate-400">Blocking 1 request and re-enrollment</p>
                                </div>
                                <div class="flex-none text-right">
                                    <div class="text-[22px] font-bold leading-none tracking-tight text-slate-900 dark:text-white" x-text="clearedCount + '/7'"></div>
                                    <div class="mt-0.5 text-[9.5px] font-bold uppercase tracking-[.07em] text-slate-400">cleared</div>
                                    <div class="mt-1.75 flex justify-end gap-0.75">
                                        <template x-for="(c, i) in clearanceBar" :key="i">
                                            <span class="h-1.25 w-2.5 rounded-full" :style="'background:' + c"></span>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col gap-1.75">
                                <button @click="goCashier()" class="flex items-center gap-2.75 rounded-[9px] border border-slate-200 bg-[#f8fafc] px-3 py-2.75 text-left cursor-pointer hover:border-[#bfdbfe] dark:border-slate-700 dark:bg-slate-900">
                                    <span class="flex h-7 w-7 flex-none items-center justify-center rounded-lg bg-[#fef2f2]">
                                        <iconify-icon icon="solar:wallet-bold" width="15" class="text-red-600"></iconify-icon>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-xs font-semibold text-slate-900 dark:text-white">Accounting</span>
                                        <span class="block text-[11px] text-slate-500 dark:text-slate-400">₱2,400 balance · due 15 Aug</span>
                                    </span>
                                    <iconify-icon icon="solar:arrow-right-linear" width="13" class="flex-none text-mmsc-blue"></iconify-icon>
                                </button>
                                <button @click="goLibrary()" class="flex items-center gap-2.75 rounded-[9px] border border-slate-200 bg-[#f8fafc] px-3 py-2.75 text-left cursor-pointer hover:border-[#bfdbfe] dark:border-slate-700 dark:bg-slate-900">
                                    <span class="flex h-7 w-7 flex-none items-center justify-center rounded-lg bg-[#fef2f2]">
                                        <iconify-icon icon="solar:book-bold" width="15" class="text-red-600"></iconify-icon>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-xs font-semibold text-slate-900 dark:text-white">Library</span>
                                        <span class="block text-[11px] text-slate-500 dark:text-slate-400">1 unreturned book · 15 days overdue</span>
                                    </span>
                                    <iconify-icon icon="solar:arrow-right-linear" width="13" class="flex-none text-mmsc-blue"></iconify-icon>
                                </button>
                            </div>

                            <button @click="goClearance()" class="mt-auto flex h-9 items-center justify-center gap-1.75 rounded-[9px] border border-slate-200 bg-[#f8fafc] text-xs font-semibold text-mmsc-blue cursor-pointer hover:bg-[#eff6ff] dark:border-slate-700 dark:bg-slate-900">
                                Open clearance monitor <iconify-icon icon="solar:arrow-right-linear" width="13"></iconify-icon>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <template x-for="s in stats" :key="s.label">
                            <button @click="go(s.screen, s.extra)" class="rounded-xl border border-slate-200 bg-white p-5 text-left shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] cursor-pointer hover:border-[#bfdbfe] hover:-translate-y-px transition dark:border-slate-700 dark:bg-slate-800">
                                <div class="mb-3 flex items-center justify-between gap-2.5">
                                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg" :style="'background:' + s.tileBg">
                                        <iconify-icon :icon="s.icon" width="21" :style="'color:' + s.tileFg"></iconify-icon>
                                    </div>
                                    <h3 class="m-0 font-bold leading-none tracking-tight text-slate-900 dark:text-white" :class="s.size" x-text="s.value"></h3>
                                </div>
                                <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-200" x-text="s.label"></p>
                                <p class="m-0 mt-0.5 text-[11.5px] text-slate-400" x-text="s.sub"></p>
                            </button>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[1.6fr_1fr]">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-3.5 flex items-center gap-2.5">
                                <iconify-icon icon="solar:checklist-minimalistic-linear" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-white">What I need to do</h3>
                            </div>
                            <div class="flex flex-col gap-2.25">
                                <template x-for="a in todo" :key="a.text">
                                    <div class="flex items-start gap-2.75 rounded-[10px] border p-3.5" :style="'border-color:' + a.border + ';background:' + a.bg">
                                        <iconify-icon :icon="a.icon" width="17" class="mt-0.5 flex-none" :style="'color:' + a.fg"></iconify-icon>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="a.text"></div>
                                            <div class="mt-0.5 text-[11px]" :style="'color:' + a.fg" x-text="a.meta"></div>
                                        </div>
                                        <button @click="go(a.screen, a.extra)" class="flex h-7 flex-none items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.75 text-[11px] font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-700 dark:text-slate-200">
                                            <span x-text="a.action"></span> <iconify-icon icon="solar:arrow-right-linear" width="11"></iconify-icon>
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="flex flex-col gap-5">
                            <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                                <h3 class="m-0 mb-3.5 text-[13.5px] font-semibold text-slate-900 dark:text-white">Quick actions</h3>
                                <div class="flex flex-col gap-2">
                                    <template x-for="q in quickActions" :key="q.label">
                                        <button @click="go(q.screen, q.extra)" class="flex w-full items-center gap-2.5 rounded-[9px] border bg-white px-3.25 py-2.75 text-left text-[12.5px] font-medium text-slate-700 cursor-pointer hover:bg-[#f8fafc] dark:bg-slate-900 dark:text-slate-200" :style="'border-color:' + q.border">
                                            <iconify-icon :icon="q.icon" width="17" class="flex-none" :style="'color:' + q.fg"></iconify-icon>
                                            <span class="flex-1" x-text="q.label"></span>
                                            <iconify-icon icon="solar:arrow-right-linear" width="13" class="flex-none text-slate-300"></iconify-icon>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="mb-3.5 flex items-center justify-between">
                                    <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-white">Latest announcements</h3>
                                    <button @click="go('announcements')" class="border-none bg-transparent p-0 text-[11px] font-semibold text-mmsc-blue cursor-pointer">See all</button>
                                </div>
                                <div class="flex flex-col gap-2.75">
                                    <template x-for="(n, i) in latestNotices" :key="n.title">
                                        <div class="flex flex-col gap-1 border-b border-slate-100 pb-2.75 last:border-0 last:pb-0 dark:border-slate-700">
                                            <div class="flex items-center gap-2">
                                                <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold uppercase tracking-[.05em]" :style="'background:' + n.tagBg + ';color:' + n.tagFg" x-text="n.tag"></span>
                                                <span class="text-[10.5px] text-slate-400" x-text="n.date"></span>
                                            </div>
                                            <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="n.title"></div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- MY INFORMATION --}}
                <div x-show="screen === 'profile'" x-cloak class="flex flex-col gap-5">
                    <div class="flex flex-wrap items-center gap-5 rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex h-19 w-19 flex-none items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-[26px] font-bold text-white" x-text="activeChild.ini"></div>
                        <div class="min-w-40 flex-1 overflow-hidden">
                            <h2 class="m-0 text-[19px] font-bold tracking-tight text-slate-900 dark:text-white" x-text="activeChild.name"></h2>
                            <p class="m-0 mt-1 text-[12.5px] text-slate-500 dark:text-slate-400" x-text="'Student No. ' + activeChild.sno + ' · LRN ' + activeChild.lrn + ' · ' + activeChild.grade"></p>
                            <div class="mt-2.75 flex flex-wrap gap-2">
                                <span class="rounded-full bg-[#dcfce7] px-2.5 py-0.75 text-[10.5px] font-semibold text-[#16a34a]">Officially Enrolled</span>
                                <span class="rounded-full bg-[#eff6ff] px-2.5 py-0.75 text-[10.5px] font-semibold text-[#2563eb]" x-text="activeChild.level"></span>
                                <span x-show="hasPendingTransfer" x-cloak class="rounded-full bg-[#fef3c7] px-2.5 py-0.75 text-[10.5px] font-semibold text-[#b45309]">Transfer Pending</span>
                            </div>
                        </div>
                        <button @click="openCorrection('')" :disabled="!hasRecord" class="flex h-9 flex-none items-center gap-1.75 rounded-[9px] border border-slate-200 bg-white px-3.5 text-xs font-medium text-slate-500 cursor-pointer disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">
                            <iconify-icon icon="solar:pen-linear" width="15"></iconify-icon>Request a correction
                        </button>
                        <button @click="openTransferModal()" :title="transferAllowed ? 'Request a move to another section' : (transferBlockedReason || '')" :class="transferAllowed ? 'bg-mmsc-blue cursor-pointer' : 'bg-slate-300 cursor-not-allowed dark:bg-slate-600'" class="flex h-9 flex-none items-center gap-1.75 rounded-[9px] border-none px-3.5 text-xs font-semibold text-white">
                            <iconify-icon icon="solar:transfer-horizontal-linear" width="15"></iconify-icon>
                            <span x-text="hasPendingTransfer ? 'Transfer requested' : 'Request Section Transfer'"></span>
                        </button>
                    </div>

                    <div class="flex items-start gap-2.75 rounded-[10px] border border-[#dbeafe] bg-[#eff6ff] px-4 py-3.25 dark:border-slate-700 dark:bg-slate-800">
                        <iconify-icon icon="solar:shield-check-bold" width="17" class="mt-0.5 flex-none text-mmsc-blue"></iconify-icon>
                        <p class="m-0 text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-300">This record is maintained by the Registrar's Office and is read-only here. Corrections to your child's name, birth date or LRN require a supporting document — file a correction request and the registrar will review it.</p>
                    </div>

                    <div class="grid grid-cols-1 items-start gap-5 md:grid-cols-2 xl:grid-cols-3">
                        <template x-for="p in profileCards" :key="p.title">
                            <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="mb-3.5 flex items-center gap-2.25">
                                    <iconify-icon :icon="p.icon" width="17" class="text-mmsc-blue"></iconify-icon>
                                    <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-white" x-text="p.title"></h3>
                                </div>
                                <div class="flex flex-col gap-2.75">
                                    <template x-for="r in p.rows" :key="r.label">
                                        <div class="flex flex-col gap-0.5 border-b border-slate-100 pb-2.25 last:border-0 last:pb-0 dark:border-slate-700">
                                            <span class="text-[10.5px] font-semibold uppercase tracking-[.05em] text-slate-400" x-text="r.label"></span>
                                            <span class="text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="r.value"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- CLEARANCE --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-5">
                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex flex-wrap items-center justify-between gap-5">
                            <div>
                                <div class="text-[11px] font-semibold uppercase tracking-[.06em] text-slate-400">Clearance progress · S.Y. 2026–2027</div>
                                <div class="mt-1.75 flex items-baseline gap-2.25">
                                    <span class="text-[32px] font-bold leading-none tracking-tight text-slate-900 dark:text-white" x-text="clearedCount + ' of ' + clearanceTotal"></span>
                                    <span class="text-[12.5px] font-semibold text-slate-500 dark:text-slate-400">offices cleared</span>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-5.5">
                                <div class="flex items-center gap-2"><span class="h-2.25 w-2.25 rounded-full bg-[#16a34a]"></span><span class="text-[11.5px] text-slate-500 dark:text-slate-400" x-text="clearedCount + ' cleared'"></span></div>
                                <div class="flex items-center gap-2"><span class="h-2.25 w-2.25 rounded-full bg-[#f59e0b]"></span><span class="text-[11.5px] text-slate-500 dark:text-slate-400" x-text="pendCount + ' awaiting sign-off'"></span></div>
                                <div class="flex items-center gap-2"><span class="h-2.25 w-2.25 rounded-full bg-[#dc2626]"></span><span class="text-[11.5px] text-slate-500 dark:text-slate-400" x-text="holdCount + ' on hold'"></span></div>
                            </div>
                        </div>
                        <div class="mt-4.5 flex gap-1.25">
                            <template x-for="(c, i) in clearanceBar" :key="i">
                                <span class="h-2 flex-1 rounded-full" :style="'background:' + c"></span>
                            </template>
                        </div>
                        <p class="m-0 mt-3.5 text-[11.5px] leading-relaxed text-slate-400">Each office signs off in the Registrar system — this page reflects that change immediately. Documents that require clearance are released only once every gating office is green.</p>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Department clearance</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Tap a row to see the exact reason and how to settle it</div>
                        </div>
                        <template x-for="d in depts" :key="d.key">
                            <div class="border-b border-slate-100 last:border-0 dark:border-slate-700">
                                <button @click="toggleDept(d.key)" class="flex w-full items-center gap-3.5 border-none px-5 py-3.75 text-left cursor-pointer bg-white dark:bg-slate-800">
                                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-[9px]" :style="'background:' + d.tileBg">
                                        <iconify-icon :icon="d.icon" width="18" :style="'color:' + d.tileFg"></iconify-icon>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[13px] font-semibold text-slate-700 dark:text-slate-200" x-text="d.label"></div>
                                        <div class="text-[11px] text-slate-400" x-text="d.officer"></div>
                                    </div>
                                    <div class="hidden min-w-32.5 flex-none text-right text-[11px] text-slate-400 sm:block" x-text="d.updated"></div>
                                    <span class="flex-none rounded-full px-2.75 py-1 text-[10.5px] font-bold tracking-[.03em]" :style="'background:' + d.chipBg + ';color:' + d.chipFg" x-text="d.status"></span>
                                    <iconify-icon :icon="d.open ? 'solar:alt-arrow-up-linear' : 'solar:alt-arrow-down-linear'" width="15" class="flex-none text-slate-300"></iconify-icon>
                                </button>
                                <div x-show="d.open" x-cloak class="px-5 pb-4.5 sm:pl-17.5" :style="'background:#ffffff'">
                                    <div class="grid grid-cols-1 gap-4 rounded-[10px] border p-4 sm:grid-cols-3" :style="'border-color:' + d.detailBorder + ';background:' + d.detailBg">
                                        <template x-for="x in d.detail" :key="x.label">
                                            <div>
                                                <div class="text-[10px] font-bold uppercase tracking-[.07em] text-slate-400" x-text="x.label"></div>
                                                <div class="mt-1 text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="x.value"></div>
                                            </div>
                                        </template>
                                    </div>
                                    <div x-show="d.how" class="mt-2.75 flex items-center gap-2.25">
                                        <iconify-icon icon="solar:info-circle-bold" width="14" class="flex-none text-slate-400"></iconify-icon>
                                        <span class="text-[11.5px] text-slate-500 dark:text-slate-400" x-text="d.how"></span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- DOCUMENTS --}}
                <div x-show="screen === 'documents'" x-cloak class="flex flex-col gap-5">
                    <div class="flex w-fit gap-1.5 rounded-[10px] bg-slate-100 p-1 dark:bg-slate-800">
                        <button @click="docTab = 'request'" :class="docTab === 'request' ? 'bg-white text-mmsc-blue shadow-sm dark:bg-slate-700' : 'bg-transparent text-slate-500'" class="flex items-center gap-1.75 rounded-lg border-none px-4 py-2 text-[12.5px] font-semibold cursor-pointer">
                            <iconify-icon icon="solar:file-send-bold" width="15"></iconify-icon>Request a document
                        </button>
                        <button @click="docTab = 'active'" :class="docTab === 'active' ? 'bg-white text-mmsc-blue shadow-sm dark:bg-slate-700' : 'bg-transparent text-slate-500'" class="flex items-center gap-1.75 rounded-lg border-none px-4 py-2 text-[12.5px] font-semibold cursor-pointer">
                            <iconify-icon icon="solar:clipboard-list-bold" width="15"></iconify-icon>My requests
                            <span class="rounded-full px-1.75 py-px text-[10px] font-bold" :class="docTab === 'active' ? 'bg-mmsc-blue text-white' : 'bg-slate-200 text-slate-500'" x-text="activeRequests.length"></span>
                        </button>
                        <button @click="docTab = 'history'" :class="docTab === 'history' ? 'bg-white text-mmsc-blue shadow-sm dark:bg-slate-700' : 'bg-transparent text-slate-500'" class="flex items-center gap-1.75 rounded-lg border-none px-4 py-2 text-[12.5px] font-semibold cursor-pointer">
                            <iconify-icon icon="solar:history-bold" width="15"></iconify-icon>History
                        </button>
                    </div>

                    {{-- Request a document --}}
                    <div x-show="docTab === 'request'" x-cloak class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[1.5fr_1fr]">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                            <div class="relative mb-4 flex items-center gap-2">
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-white">Choose a document</h3>
                                <button @click="docHelpPinned = !docHelpPinned" @mouseenter="docHelpHover = true" @mouseleave="docHelpHover = false" title="Which documents can be requested here?" class="flex h-6 w-6 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-mmsc-blue cursor-pointer dark:border-slate-600 dark:bg-slate-900">
                                    <iconify-icon icon="solar:question-circle-bold" width="14"></iconify-icon>
                                </button>
                                <div x-show="docHelpPinned || docHelpHover" x-cloak @mouseenter="docHelpHover = true" @mouseleave="docHelpHover = false" class="absolute left-0 top-[calc(100%+8px)] z-20 w-90 max-w-[calc(100vw-60px)] rounded-[10px] border border-slate-200 bg-white p-3.5 shadow-[0_18px_40px_-12px_rgba(15,23,42,.3)] dark:border-slate-700 dark:bg-slate-800">
                                    <p class="m-0 text-[11.5px] leading-relaxed text-slate-500 dark:text-slate-400">Only documents the Registrar's Office issues to enrolled learners are listed. Items marked <strong class="text-[#d97706]">clearance-gated</strong> will be logged but released only after the listed offices clear you. Items marked <strong class="text-[#b91c1c]">restricted</strong> cannot be requested here — DepEd rules require those to transmit school-to-school only.</p>
                                </div>
                            </div>
                            <div class="flex flex-col gap-2.25">
                                <template x-for="c in catalog" :key="c.label">
                                    <button @click="selectDoc(c)" :style="'border-color:' + c.border + ';background:' + c.bg" :class="c.selectable ? 'cursor-pointer' : 'cursor-default'" class="flex w-full items-start gap-3 rounded-[10px] border-[1.5px] px-3.75 py-3.5 text-left">
                                        <span class="mt-0.5 flex h-4.25 w-4.25 flex-none items-center justify-center rounded-full border-2" :style="'border-color:' + c.dotRing">
                                            <span class="h-1.75 w-1.75 rounded-full" :style="'background:' + c.dotInner"></span>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2.25">
                                                <span class="text-[13px] font-semibold text-slate-700 dark:text-slate-200" x-text="c.label"></span>
                                                <span x-show="c.gated" class="rounded-full bg-[#fef9c3] px-2 py-0.5 text-[9.5px] font-bold uppercase tracking-[.04em] text-[#a16207]">Clearance-gated</span>
                                                <span x-show="c.restricted" class="rounded-full bg-[#fee2e2] px-2 py-0.5 text-[9.5px] font-bold uppercase tracking-[.04em] text-[#b91c1c]">School-to-school only</span>
                                            </div>
                                            <div class="mt-0.75 text-[11.5px] text-slate-400" x-text="c.note"></div>
                                        </div>
                                        <span class="flex-none text-[11.5px] font-semibold" :style="'color:' + c.daysColor" x-text="c.days"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                            <h3 class="m-0 mb-4 text-[13.5px] font-semibold text-slate-900 dark:text-white">Request details</h3>
                            <div class="flex flex-col gap-3.5">
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Selected document</label>
                                    <div class="flex min-h-10 items-center rounded-[9px] border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] font-medium text-slate-700 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200" x-text="selectedDoc"></div>
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Purpose</label>
                                    <select class="h-10 rounded-[9px] border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                        <option>Transferring to another school</option>
                                        <option>Scholarship application</option>
                                        <option>Personal file / requirement</option>
                                        <option>Employment of parent or guardian</option>
                                    </select>
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Number of copies</label>
                                    <input value="1" class="h-10 rounded-[9px] border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Note to the registrar</label>
                                    <textarea rows="3" placeholder="Optional" class="resize-y rounded-[9px] border border-slate-200 bg-[#f8fafc] px-2.75 py-2.5 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                                </div>
                                <div class="flex items-start gap-2.5 rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.25 py-3">
                                    <iconify-icon icon="solar:danger-triangle-bold" width="16" class="mt-0.5 flex-none text-red-600"></iconify-icon>
                                    <span class="text-[11.5px] leading-relaxed text-[#991b1b]">You have holds at the <strong>Accounting</strong> and <strong>Library</strong>. This request will be logged and tagged <strong>On hold — clearance pending</strong> until both offices clear you.</span>
                                </div>
                                <button class="flex h-10 items-center justify-center gap-1.75 rounded-[9px] border-none bg-mmsc-blue text-[12.5px] font-semibold text-white cursor-pointer">
                                    <iconify-icon icon="solar:file-send-bold" width="16"></iconify-icon>Submit request
                                </button>
                                <p class="m-0 text-center text-[11px] text-slate-400">Appears instantly in the registrar's <em>Learner requests</em> queue</p>
                            </div>
                        </div>
                    </div>

                    {{-- My requests --}}
                    <div x-show="docTab === 'active'" x-cloak class="flex flex-col gap-3.5">
                        <template x-for="r in activeRequests" :key="r.ref">
                            <div class="rounded-xl border border-slate-200 bg-white px-5.5 py-5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-[14px] font-semibold text-slate-900 dark:text-white" x-text="r.doc"></div>
                                        <div class="mt-0.75 text-[11.5px] text-slate-400" x-text="r.ref + ' · ' + r.copies + ' · ' + r.purpose + ' · Filed ' + r.date"></div>
                                    </div>
                                    <span class="rounded-full px-2.75 py-1 text-[10.5px] font-bold" :style="'background:' + r.chipBg + ';color:' + r.chipFg" x-text="r.status"></span>
                                </div>

                                <div class="mt-4.5 flex items-start overflow-x-auto">
                                    <template x-for="t in r.track" :key="t.label">
                                        <div class="flex min-w-30 flex-1 flex-col gap-2">
                                            <div class="flex items-center">
                                                <span class="flex h-6.5 w-6.5 flex-none items-center justify-center rounded-full border-2" :style="'background:' + t.dotBg + ';border-color:' + t.ring">
                                                    <iconify-icon :icon="t.icon" width="13" :style="'color:' + t.iconFg"></iconify-icon>
                                                </span>
                                                <span x-show="!t.lineLast" class="h-0.5 flex-1" :style="'background:' + t.line"></span>
                                            </div>
                                            <div class="pr-3.5">
                                                <div class="text-[11.5px] font-semibold" :style="'color:' + t.fg" x-text="t.label"></div>
                                                <div class="mt-0.25 text-[10.5px] text-slate-400" x-text="t.when"></div>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="mt-4 grid grid-cols-1 gap-4.5 border-t border-slate-100 pt-3.75 dark:border-slate-700 sm:grid-cols-[1.3fr_1fr]">
                                    <div>
                                        <div class="mb-2 text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Activity</div>
                                        <div class="flex flex-col gap-1.75">
                                            <template x-for="l in r.log" :key="l.text">
                                                <div class="flex gap-2.5">
                                                    <span class="w-14.5 flex-none text-[10.5px] text-slate-400" x-text="l.date"></span>
                                                    <span class="text-[11.5px] text-slate-600 dark:text-slate-300" x-text="l.text"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                    <div x-show="r.hasBlockers" class="flex flex-col gap-2 rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-3.75 py-3.25">
                                        <div class="text-[11px] font-bold uppercase tracking-[.05em] text-[#991b1b]">Blocked by clearance</div>
                                        <template x-for="b in r.blockers" :key="b.text">
                                            <div class="flex items-center gap-2 text-[11.5px] text-[#991b1b]">
                                                <iconify-icon :icon="b.icon" width="14" class="flex-none"></iconify-icon><span x-text="b.text"></span>
                                            </div>
                                        </template>
                                        <button @click="go('clearance')" class="mt-1 flex h-7.5 items-center justify-center gap-1.5 rounded-lg border border-[#fecaca] bg-white text-[11px] font-semibold text-[#991b1b] cursor-pointer">
                                            Open clearance <iconify-icon icon="solar:arrow-right-linear" width="11"></iconify-icon>
                                        </button>
                                    </div>
                                    <div x-show="!r.hasBlockers" class="flex flex-col gap-2 rounded-[10px] border border-[#bbf7d0] bg-[#f0fdf4] px-3.75 py-3.25">
                                        <div class="text-[11px] font-bold uppercase tracking-[.05em] text-[#166534]">Ready for release</div>
                                        <div class="text-[11.5px] leading-relaxed text-[#15803d]">Claim at the Registrar's Office, Ground Floor — Mon to Fri, 8:00 AM to 4:00 PM. Bring your school ID.</div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- History --}}
                    <div x-show="docTab === 'history'" x-cloak class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                        <h3 class="m-0 mb-3.5 text-[13.5px] font-semibold text-slate-900 dark:text-white">All registrar transactions</h3>
                        <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-[12.5px]">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-700">
                                    <th class="pb-2.5 text-[11px] font-semibold uppercase tracking-[.04em] text-slate-400">Reference</th>
                                    <th class="pb-2.5 text-[11px] font-semibold uppercase tracking-[.04em] text-slate-400">Transaction</th>
                                    <th class="pb-2.5 text-[11px] font-semibold uppercase tracking-[.04em] text-slate-400">Filed</th>
                                    <th class="pb-2.5 text-[11px] font-semibold uppercase tracking-[.04em] text-slate-400">Closed</th>
                                    <th class="pb-2.5 text-right text-[11px] font-semibold uppercase tracking-[.04em] text-slate-400">Outcome</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="h in history" :key="h.ref">
                                    <tr class="border-b border-slate-100 last:border-0 dark:border-slate-700">
                                        <td class="py-2.75 pr-2 font-semibold text-slate-700 dark:text-slate-200" x-text="h.ref"></td>
                                        <td class="py-2.75 pr-2 text-slate-600 dark:text-slate-300" x-text="h.item"></td>
                                        <td class="py-2.75 pr-2 text-slate-500 dark:text-slate-400" x-text="h.filed"></td>
                                        <td class="py-2.75 pr-2 text-slate-500 dark:text-slate-400" x-text="h.closed"></td>
                                        <td class="py-2.75 text-right">
                                            <span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" :style="'background:' + h.chipBg + ';color:' + h.chipFg" x-text="h.outcome"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>

                {{-- RE-ENROLLMENT --}}
                <div x-show="screen === 'reenroll'" x-cloak class="flex flex-col gap-5">
                    <div class="flex flex-wrap items-center justify-between gap-5.5 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-700 dark:bg-slate-800">
                        <div class="min-w-70">
                            <div class="text-[11px] font-semibold uppercase tracking-[.06em] text-slate-400">Incoming school year</div>
                            <h2 class="m-0 mt-1.75 text-[26px] font-bold tracking-tight text-slate-900 dark:text-white">S.Y. 2027–2028</h2>
                            <p class="m-0 mt-1.75 text-[12.5px] text-slate-500 dark:text-slate-400" x-text="activeChild.nextGrade + ' · Continuing learner'"></p>
                            <p class="m-0 mt-2 text-[11px] text-slate-400">Same re-enrollment process for Junior High School (JHS) and Senior High School (SHS) learners</p>
                        </div>
                        <div class="flex flex-col items-end gap-2.5">
                            <span class="rounded-full bg-[#fef9c3] px-3.25 py-1.25 text-[11px] font-bold uppercase tracking-[.04em] text-[#a16207]">Reservation open · blocked</span>
                            <button disabled class="flex h-9.5 cursor-not-allowed items-center gap-2 rounded-[9px] border-none bg-slate-200 px-4.5 text-[12.5px] font-semibold text-slate-400 dark:bg-slate-700">
                                <iconify-icon icon="solar:lock-keyhole-minimalistic-bold" width="16"></iconify-icon>Proceed to re-enroll
                            </button>
                            <span class="text-[11px] text-slate-400">Unlocks when clearance reaches 7 of 7</span>
                        </div>
                    </div>

                    <div class="rounded-xl border border-[#fecaca] bg-[#fef2f2] px-5.5 py-5">
                        <div class="mb-3.5 flex items-center gap-2.5">
                            <iconify-icon icon="solar:shield-cross-bold" width="19" class="text-red-600"></iconify-icon>
                            <h3 class="m-0 text-[14px] font-bold text-[#991b1b]">You cannot continue yet</h3>
                        </div>
                        <p class="m-0 mb-3.5 max-w-160 text-[12.5px] leading-relaxed text-[#991b1b]">Re-enrollment requires a complete clearance. Settle the following, then this page unlocks automatically — no need to visit the Registrar to have it lifted.</p>
                        <div class="grid max-w-190 grid-cols-1 gap-2.75 sm:grid-cols-2">
                            <template x-for="b in blockers" :key="b.office">
                                <div class="flex items-start gap-2.75 rounded-[10px] border border-[#fecaca] bg-white px-3.75 py-3.25">
                                    <iconify-icon :icon="b.icon" width="17" class="mt-0.5 flex-none text-red-600"></iconify-icon>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-900" x-text="b.office"></div>
                                        <div class="mt-0.5 text-[11.5px] text-slate-500" x-text="b.text"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <button @click="goClearance()" class="mt-3.75 flex h-8.5 items-center gap-1.75 rounded-lg border border-[#fecaca] bg-white px-3.5 text-xs font-semibold text-[#991b1b] cursor-pointer">
                            Open clearance monitor <iconify-icon icon="solar:arrow-right-linear" width="12"></iconify-icon>
                        </button>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-700 dark:bg-slate-800">
                        <h3 class="m-0 mb-5 text-[13.5px] font-semibold text-slate-900 dark:text-white">Re-enrollment progress</h3>
                        <div class="flex items-start overflow-x-auto">
                            <template x-for="st in steps" :key="st.title">
                                <div class="flex min-w-36 flex-1 flex-col gap-2.5">
                                    <div class="flex items-center">
                                        <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full border-2" :style="'background:' + st.dotBg + ';border-color:' + st.ring">
                                            <iconify-icon :icon="st.icon" width="16" :style="'color:' + st.dotFg"></iconify-icon>
                                        </div>
                                        <span x-show="!st.last" class="h-0.5 flex-1" :style="'background:' + st.lineBg"></span>
                                    </div>
                                    <div class="pr-4">
                                        <div class="text-[12.5px] font-semibold" :style="'color:' + st.titleFg" x-text="st.title"></div>
                                        <div class="mt-0.75 text-[11px] text-slate-400" x-text="st.note"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                            <h3 class="m-0 mb-3.5 text-[13.5px] font-semibold text-slate-900 dark:text-white">Confirm before you proceed</h3>
                            <div class="flex flex-col gap-2.5">
                                <template x-for="c in confirmItems" :key="c.label">
                                    <div class="flex items-center gap-3 rounded-[10px] border border-slate-100 px-3.25 py-3 dark:border-slate-700">
                                        <iconify-icon :icon="c.icon" width="17" class="flex-none" :style="'color:' + c.fg"></iconify-icon>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="c.label"></div>
                                            <div class="text-[11px] text-slate-400" x-text="c.value"></div>
                                        </div>
                                        <span class="flex-none rounded-full px-2.25 py-0.5 text-[10px] font-semibold" :style="'background:' + c.chipBg + ';color:' + c.chipFg" x-text="c.status"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                            <h3 class="m-0 mb-3.5 text-[13.5px] font-semibold text-slate-900 dark:text-white">Key dates</h3>
                            <div class="flex flex-col gap-2.5">
                                <template x-for="k in keyDates" :key="k.title">
                                    <div class="flex items-center gap-3 rounded-[10px] border border-slate-100 px-3 py-2.75 dark:border-slate-700">
                                        <div class="w-11.5 flex-none rounded-lg py-1.5 text-center" :style="'background:' + k.bg">
                                            <div class="text-[9.5px] font-bold uppercase tracking-[.06em]" :style="'color:' + k.fg" x-text="k.mon"></div>
                                            <div class="text-base font-bold leading-tight" :style="'color:' + k.fg" x-text="k.day"></div>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="k.title"></div>
                                            <div class="text-[11px] text-slate-400" x-text="k.meta"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ANNOUNCEMENTS --}}
                <div x-show="screen === 'announcements'" x-cloak class="flex flex-col gap-4">
                    <div class="flex flex-wrap gap-2">
                        <template x-for="f in annFilters" :key="f">
                            <button @click="annFilter = f" :class="annFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="rounded-full border px-3.75 py-2 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                    </div>
                    <div class="flex flex-col gap-3">
                        <template x-for="a in filteredNotices" :key="a.title">
                            <div class="rounded-xl border bg-white px-5 py-4.5 dark:border-slate-700 dark:bg-slate-800" :style="'border-color:' + a.cardBorder">
                                <div class="flex flex-wrap items-center justify-between gap-2.5">
                                    <div class="flex items-center gap-2.25">
                                        <span class="rounded-full px-2.5 py-0.75 text-[10px] font-bold uppercase tracking-[.05em]" :style="'background:' + a.tagBg + ';color:' + a.tagFg" x-text="a.tag"></span>
                                        <span x-show="a.pin" class="flex items-center gap-1 text-[10px] font-bold uppercase tracking-[.05em] text-[#a16207]">
                                            <iconify-icon icon="solar:pin-bold" width="12"></iconify-icon>Pinned
                                        </span>
                                        <span class="text-[11px] text-slate-400" x-text="a.date"></span>
                                    </div>
                                    <span class="text-[11px] text-slate-400" x-text="a.author"></span>
                                </div>
                                <h3 class="m-0 mb-1.25 mt-2.75 text-[14.5px] font-semibold text-slate-900 dark:text-white" x-text="a.title"></h3>
                                <p class="m-0 text-[12.5px] leading-relaxed text-slate-500 dark:text-slate-400" x-text="a.body"></p>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- SETTINGS --}}
                <div x-show="screen === 'settings'" x-cloak class="grid max-w-260 grid-cols-1 items-start gap-5 lg:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                        <h3 class="m-0 mb-1 text-[13.5px] font-semibold text-slate-900 dark:text-white">Contact details</h3>
                        <p class="m-0 mb-4 text-[11.5px] text-slate-400">Used for release notices and enrollment reminders. Changes take effect immediately.</p>
                        <div class="flex flex-col gap-3.5">
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Email address</label>
                                <input :value="parent.email" class="h-10 rounded-[9px] border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Mobile number</label>
                                <input :value="parent.mobile" class="h-10 rounded-[9px] border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            </div>
                            <button class="flex h-9.5 items-center gap-1.75 self-start rounded-[9px] border-none bg-mmsc-blue px-4 text-[12.5px] font-semibold text-white cursor-pointer">
                                <iconify-icon icon="solar:check-circle-bold" width="15"></iconify-icon>Save contact details
                            </button>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                        <h3 class="m-0 mb-4 text-[13.5px] font-semibold text-slate-900 dark:text-white">Change password</h3>
                        <div class="flex flex-col gap-3.5">
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Current password</label>
                                <input type="password" value="........" class="h-10 rounded-[9px] border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">New password</label>
                                <input type="password" placeholder="At least 8 characters" class="h-10 rounded-[9px] border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Confirm new password</label>
                                <input type="password" class="h-10 rounded-[9px] border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            </div>
                            <button class="flex h-9.5 items-center gap-1.75 self-start rounded-[9px] border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                <iconify-icon icon="solar:lock-keyhole-minimalistic-bold" width="15"></iconify-icon>Update password
                            </button>
                        </div>
                    </div>

                    <div class="rounded-xl border border-[#fecaca] bg-[#fef2f2] p-5 dark:border-red-900/40 dark:bg-red-950/20 lg:col-span-2 flex flex-wrap items-center justify-between gap-3.5">
                        <div>
                            <h3 class="m-0 mb-0.75 text-[13.5px] font-semibold text-[#991b1b]">Log out</h3>
                            <p class="m-0 text-[11.5px] text-[#b91c1c]">Sign out of the Parent Portal on this device.</p>
                        </div>
                        <button type="submit" form="logout-form" class="flex h-9.5 flex-none items-center gap-1.75 rounded-[9px] border-none bg-red-600 px-4 text-[12.5px] font-semibold text-white cursor-pointer">
                            <iconify-icon icon="solar:logout-2-bold" width="15"></iconify-icon>Log out
                        </button>
                    </div>
                </div>

            </main>
        </div>

    {{-- TRANSFER REQUEST MODAL --}}
    <div x-show="transferModalOpen" x-cloak @click="closeTransferModal()" class="fixed inset-0 z-200 flex items-center justify-center bg-slate-900/50 p-5">
        <div @click.stop class="w-full max-w-115 overflow-hidden rounded-[14px] bg-white shadow-[0_24px_60px_-12px_rgba(15,23,42,.4)] dark:bg-slate-800">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-700">
                <div class="flex h-9 w-9 flex-none items-center justify-center rounded-[9px] bg-[#eff6ff] dark:bg-slate-700">
                    <iconify-icon icon="solar:transfer-horizontal-bold" width="18" class="text-mmsc-blue"></iconify-icon>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-bold text-slate-900 dark:text-white">Request section transfer</div>
                    <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="activeChild.name + ' · currently ' + activeChild.grade"></div>
                </div>
                <button @click="closeTransferModal()" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 cursor-pointer dark:border-slate-600 dark:bg-slate-900">
                    <iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon>
                </button>
            </div>
            <div class="flex flex-col gap-4 px-5.5 py-5">
                <template x-if="transferError">
                    <div class="rounded-[9px] border border-red-200 bg-red-50 px-3.5 py-2.75 text-[12px] font-medium text-red-700" x-text="transferError"></div>
                </template>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Target section</label>
                    {{-- Only published sections of this learner's own grade and
                         strand — a Grade 3 pupil can never be offered a Grade 4
                         room, and the server refuses one anyway. A full section
                         is still offered: it is a legitimate ask, and refusing
                         it is the Registrar's call with a reason on the record
                         rather than the portal's to make silently. --}}
                    <select x-model="transferTarget" class="h-9.5 rounded-lg border border-slate-200 bg-white px-2.75 text-[12.5px] text-slate-700 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                        <option value="">Choose a section…</option>
                        <template x-for="o in transferOptions" :key="o.id">
                            <option :value="o.id" x-text="o.label + ' (' + o.capacity_label + (o.full ? ' · full' : '') + ')'"></option>
                        </template>
                    </select>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Reason for the transfer</label>
                    <textarea x-model="transferReason" rows="3" placeholder="e.g. Transportation conflict, sibling in target section, medical requirement…" class="resize-y rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-[12.5px] text-slate-700 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                    <span class="text-[10.5px]" :class="transferReason.trim().length >= transferMinReason ? 'text-slate-400' : 'text-amber-600'"
                          x-text="transferReason.trim().length >= transferMinReason ? 'Thank you — that is enough detail.' : ('At least ' + transferMinReason + ' characters, please.')"></span>
                </div>
                <div class="flex gap-2.75 rounded-[10px] border border-[#dbeafe] bg-[#eff6ff] px-3.5 py-3">
                    <iconify-icon icon="solar:info-circle-bold" width="16" class="mt-0.5 flex-none text-mmsc-blue"></iconify-icon>
                    <p class="m-0 text-[11px] leading-relaxed text-slate-600">The Registrar reviews every transfer request. You'll be notified once it's approved or if it needs a different section.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-700">
                <button @click="closeTransferModal()" class="h-9 rounded-lg border border-slate-200 bg-white px-3.5 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">Cancel</button>
                <button @click="submitTransfer()" :disabled="transferSubmitDisabled" :class="transferSubmitDisabled ? 'bg-slate-300 cursor-not-allowed dark:bg-slate-600' : 'bg-mmsc-blue cursor-pointer'" class="flex h-9 items-center gap-1.75 rounded-lg border-none px-3.5 text-[12.5px] font-semibold text-white">
                    <iconify-icon icon="solar:paper-plane-bold" width="14"></iconify-icon>Submit request
                </button>
            </div>
        </div>
    </div>

    {{-- Request a record correction. Shared with the Student Portal: a
         student and a parent file the identical ticket against the identical
         rules, so one component serves both rather than two copies drifting. --}}
    <x-correction-modal />

    </div>
</x-layout>
