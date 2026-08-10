@php
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:widget-5-bold', 'label' => 'Dashboard', 'count' => null],
    ]],
    ['title' => 'Monitoring', 'items' => [
        ['tab' => 'monitoring', 'icon' => 'solar:eye-scan-bold', 'label' => 'Clearance Monitoring', 'count' => null],
    ]],
    ['title' => 'Sign-off', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:verified-check-bold', 'label' => 'School Head Clearance', 'count' => null],
        ['tab' => 'escalations', 'icon' => 'solar:shield-user-bold', 'label' => 'Approvals', 'count' => null],
    ]],
    ['title' => 'Insights', 'items' => [
        ['tab' => 'reports', 'icon' => 'solar:chart-square-bold', 'label' => 'Reports & Analytics', 'count' => null],
    ]],
];
@endphp
<x-layout title="School Head — myMMSC" body-class="font-poppins">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
        <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    </x-slot:head>

    <script>
        function schoolHeadPortalData() {
            const ROSTER = [
                { sid: '2024-0148', name: 'Rafael M. Aguilar', level: 'Grade 7 — St. Francis', remark: '' },
                { sid: '2023-0091', name: 'Hannah Mae B. Solis', level: 'Grade 11 — STEM B', remark: 'Library fine unsettled from Q4' },
                { sid: '2025-0512', name: 'Precious Anne R. Lim', level: 'Grade 11 — Aquinas', remark: '' },
                { sid: '2024-0338', name: 'Kyla Marie D. Santos', level: 'Grade 8 — St. Agnes', remark: '1 unreturned book' },
                { sid: '2023-0271', name: 'Ezekiel J. Domingo', level: 'Grade 10 — St. Dominic', remark: '' },
                { sid: '2025-0119', name: 'Lorenzo B. Macaraeg', level: 'Grade 11 — STEM A', remark: '' },
                { sid: '2022-0407', name: 'Miguel Antonio F. Cruz', level: 'Grade 6 — Sto. Niño', remark: '' },
                { sid: '2025-0388', name: 'Danica Rose L. Mendoza', level: 'Grade 4 — San Lorenzo', remark: 'Balance on Q1 tuition' },
            ];

            const DEPTS = [
                { key: 'accounting', label: 'Accounting', short: 'Acct', icon: 'solar:wallet-money-bold' },
                { key: 'registrar', label: 'Registrar', short: 'Reg', icon: 'solar:notebook-bold' },
                { key: 'canteen', label: 'Canteen', short: 'Cant', icon: 'solar:cup-hot-bold' },
                { key: 'guidance', label: 'Guidance', short: 'Guid', icon: 'solar:heart-pulse-bold' },
                { key: 'library', label: 'Library', short: 'Lib', icon: 'solar:book-2-bold' },
                { key: 'adviser', label: 'Class Adviser', short: 'Adv', icon: 'solar:user-id-bold' },
            ];

            // Which offices have signed off per learner
            const SEED_DEPT = {
                '2024-0148': ['accounting', 'registrar', 'canteen', 'guidance', 'library', 'adviser'],
                '2023-0091': ['registrar', 'canteen', 'guidance', 'adviser'],
                '2025-0512': ['accounting', 'registrar', 'canteen', 'guidance', 'library', 'adviser'],
                '2024-0338': ['accounting', 'registrar', 'canteen', 'guidance', 'adviser'],
                '2023-0271': ['accounting', 'registrar', 'canteen', 'guidance', 'library', 'adviser'],
                '2025-0119': ['accounting', 'registrar', 'canteen', 'library', 'adviser'],
                '2022-0407': ['accounting', 'registrar', 'canteen', 'guidance', 'library', 'adviser'],
                '2025-0388': ['registrar', 'canteen', 'guidance', 'library'],
            };

            const WD_OFFICES = ['library', 'canteen', 'guidance', 'accounting'];

            const SEED_ESCALATIONS = [
                { id: 'E-2041', kind: 'Fine Waiver Request', dept: 'Library', requestedBy: 'Marilou Salas', sid: '2023-0091', amount: 30, when: 'Aug 05, 2026 · 9:12 AM', reason: 'Learner returned Earth and Life Science eight days late. Guardian is a solo parent with a documented hardship request already on file with Guidance. Library asks that the ₱30 fine be waived so the quarterly clearance can be issued.', status: 'Pending' },
                { id: 'E-2039', kind: 'Replacement Copy Accepted', dept: 'Library', requestedBy: 'Marilou Salas', sid: '2024-0338', amount: 480, when: 'Aug 04, 2026 · 2:40 PM', reason: 'Noli Me Tangere reported lost. Family submitted a new hardbound copy of the same edition. Replacement cost plus processing would have been ₱480 — Library recommends accepting the copy in lieu of payment.', status: 'Pending' },
                { id: 'E-2036', kind: 'Promissory Note — Tuition', dept: 'Accounting', requestedBy: 'Estrella Vidal', sid: '2025-0388', amount: 4250, when: 'Aug 03, 2026 · 11:05 AM', reason: 'Guardian requests a two-week extension on the Q1 balance of ₱4,250 with a signed promissory note. Accounting cannot release the clearance without School Head authority.', status: 'Pending' },
                { id: 'E-2030', kind: 'Guidance Sanction Lift', dept: 'Guidance', requestedBy: 'Cecilia Rondina', sid: '2025-0119', amount: 0, when: 'Jul 30, 2026 · 8:20 AM', reason: 'Behavioural sanction served in full and both parent conferences completed. Guidance requests the hold be lifted so the learner can join the STEM immersion programme.', status: 'Approved' },
            ];

            const ENROLMENT = [
                { label: 'G4', value: 96 }, { label: 'G5', value: 104 }, { label: 'G6', value: 112 },
                { label: 'G7', value: 138 }, { label: 'G8', value: 129 }, { label: 'G9', value: 121 },
                { label: 'G10', value: 118 }, { label: 'G11', value: 144 }, { label: 'G12', value: 131 },
            ];

            const TURNAROUND = [
                { label: 'Registrar', days: 1.2 }, { label: 'Class Adviser', days: 1.8 },
                { label: 'Canteen', days: 2.1 }, { label: 'Library', days: 2.6 },
                { label: 'Guidance', days: 3.4 }, { label: 'Accounting', days: 4.9 },
            ];

            const WD_REASONS = [
                { label: 'Transfer to another school', count: 14, color: '#0d4c8f' },
                { label: 'Family relocation', count: 9, color: '#1a73e8' },
                { label: 'Financial reasons', count: 6, color: '#f29c35' },
                { label: 'Health / medical', count: 3, color: '#94a3b8' },
            ];

            const peso = (n) => '₱' + Math.round(n).toLocaleString('en-US');
            const fmt = (iso) => new Date(iso).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });

            return {
                screen: 'dashboard', collapsed: true, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
                userMenuOpen: false, query: '',
                monitorFilter: 'All', clearanceFilter: 'All', escFilter: 'Pending', period: 'Quarter 1',
                dept: SEED_DEPT, headClearance: {}, wdCleared: {}, escalations: SEED_ESCALATIONS.slice(),
                confirm: null, overrideReason: '',
                toast: '', toastTimer: null,
                prefs: { notifyEscalation: true, notifyStalled: true, weeklyDigest: true, notifyWithdrawal: false },
                profile: { name: 'Dr. Ramon B. Aquino', email: 'schoolhead@mmsc.edu.ph', ini: 'RA' },
                wdTasks: [
                    { sid: '2024-0148', date: '2026-08-11', reason: 'Transfer to another school', dest: 'ABC Academy, Dasmariñas City', signed: ['library', 'canteen', 'guidance', 'accounting'] },
                    { sid: '2023-0091', date: '2026-08-06', reason: 'Family relocation', dest: '', signed: ['canteen', 'guidance'] },
                ],
                confirmReasonOptions: ['Waived under School Head authority', 'Documented hardship on file', 'Special Registrar exemption'],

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

                go(screen) { this.screen = screen; this.userMenuOpen = false; this.mobileSidebarOpen = false; },
                flash(msg) { this.toast = msg; clearTimeout(this.toastTimer); this.toastTimer = setTimeout(() => { this.toast = ''; }, 2600); },

                get pageTitle() {
                    const map = {
                        dashboard: 'School Head Dashboard', monitoring: 'Clearance Monitoring', clearance: 'School Head Clearance',
                        escalations: 'Approvals & Escalations', reports: 'Reports & Analytics', settings: 'Profile & Settings',
                    };
                    return map[this.screen] || map.dashboard;
                },
                get pageSubtitle() {
                    const map = {
                        dashboard: 'School-wide clearance standing, approvals, and activity for S.Y. 2026–2027',
                        monitoring: 'Where every learner stands across the six department clearances',
                        clearance: 'Issue the final sign-off once all preceding offices have cleared',
                        escalations: 'Waivers, promissory notes, and overrides raised for your decision',
                        reports: 'Enrolment, clearance turnaround, and withdrawal trends',
                        settings: 'Your account details and school-level authority',
                    };
                    return map[this.screen] || map.dashboard;
                },

                find(sid) { return ROSTER.find(r => r.sid === sid); },
                nameOf(sid) { return (this.find(sid) || {}).name || sid; },
                signedOf(sid) { return this.dept[sid] || []; },
                pendingDepts(sid) { const s = this.signedOf(sid); return DEPTS.filter(d => !s.includes(d.key)); },
                isHeadCleared(r) {
                    const manual = this.headClearance[r.sid];
                    if (manual) return manual === 'Cleared';
                    return false;
                },

                toggleHead(r) {
                    const cleared = this.isHeadCleared(r);
                    if (!cleared && this.pendingDepts(r.sid).length > 0) {
                        this.flash('Cannot clear ' + r.name.split(' ')[0] + ' — ' + this.pendingDepts(r.sid).length + ' office(s) still pending');
                        return;
                    }
                    this.confirm = { kind: cleared ? 'revert' : 'clear', sid: r.sid };
                    this.overrideReason = '';
                },
                commitClearance() {
                    if (!this.confirm) return;
                    if (this.confirm.kind === 'bulk') {
                        const targets = ROSTER.filter(r => !this.isHeadCleared(r) && this.pendingDepts(r.sid).length === 0);
                        targets.forEach(r => { this.headClearance[r.sid] = 'Cleared'; });
                        this.confirm = null;
                        this.flash(targets.length + ' learners signed off — Registrar notified');
                        return;
                    }
                    const r = ROSTER.find(x => x.sid === this.confirm.sid);
                    const to = this.confirm.kind === 'revert' ? 'Pending' : 'Cleared';
                    if (to === 'Cleared' && this.pendingDepts(r.sid).length > 0 && !this.overrideReason) return;
                    const reason = this.overrideReason;
                    this.headClearance[r.sid] = to;
                    this.flash(r.name + ' marked ' + to + (reason ? ' (override: ' + reason + ')' : '') + ' — Registrar notified');
                    this.confirm = null; this.overrideReason = '';
                },

                get enriched() {
                    return ROSTER.map(r => {
                        const pending = this.pendingDepts(r.sid);
                        return { r, pending, done: DEPTS.length - pending.length, ready: pending.length === 0, cleared: this.isHeadCleared(r) };
                    });
                },
                get readyCount() { return this.enriched.filter(e => e.ready && !e.cleared).length; },
                get headClearedCount() { return this.enriched.filter(e => e.cleared).length; },
                get headPendingCount() { return this.enriched.length - this.headClearedCount; },
                get blockedCount() { return this.enriched.filter(e => !e.ready).length; },
                get pendingEsc() { return this.escalations.filter(e => e.status === 'Pending'); },

                matches(sid) {
                    const q = this.query.trim().toLowerCase();
                    const r = this.find(sid) || {};
                    return !q || (r.name || '').toLowerCase().includes(q) || sid.toLowerCase().includes(q) || (r.level || '').toLowerCase().includes(q);
                },

                get navGroupsCounts() {
                    return { monitoring: this.blockedCount, clearance: this.headPendingCount, escalations: this.pendingEsc.length };
                },

                get statCards() {
                    return [
                        { label: 'Enrolled learners', value: this.enrolTotal.toLocaleString('en-US'), sub: 'Across Grades 4–12', icon: 'solar:users-group-rounded-bold', tint: '#eff6ff', fg: '#0d4c8f' },
                        { label: 'Ready for sign-off', value: String(this.readyCount), sub: 'All six offices cleared', icon: 'solar:verified-check-bold', tint: '#f0fdf4', fg: '#15803d' },
                        { label: 'Held up at an office', value: String(this.blockedCount), sub: 'At least one clearance pending', icon: 'solar:danger-triangle-bold', tint: '#fef2f2', fg: '#b91c1c' },
                        { label: 'Pending approvals', value: String(this.pendingEsc.length), sub: 'Waivers and overrides', icon: 'solar:shield-user-bold', tint: '#fffbeb', fg: '#a16207' },
                    ];
                },

                get deptProgress() {
                    return DEPTS.map(d => {
                        const n = ROSTER.filter(r => this.signedOf(r.sid).includes(d.key)).length;
                        const pct = Math.round(n / ROSTER.length * 100);
                        return { label: d.label, icon: d.icon, sub: n + ' of ' + ROSTER.length, pct, color: pct === 100 ? '#15803d' : (pct >= 75 ? '#0d4c8f' : '#c2410c') };
                    });
                },

                get escalationQueueLabel() { return this.pendingEsc.length + ' request(s) awaiting School Head action'; },
                get escalationPreviewEmpty() { return !this.pendingEsc.length; },
                get escalationPreview() {
                    return this.pendingEsc.slice(0, 3).map(e => ({
                        kind: e.kind, name: this.nameOf(e.sid), dept: e.dept,
                        amountLabel: e.amount > 0 ? peso(e.amount) : '—',
                        icon: e.dept === 'Accounting' ? 'solar:wallet-money-bold' : (e.dept === 'Library' ? 'solar:book-2-bold' : 'solar:heart-pulse-bold'),
                    }));
                },
                openEscalations() { this.screen = 'escalations'; this.escFilter = 'Pending'; },

                activityFeed: [
                    { text: 'Accounting cleared 12 learners for Quarter 1 report card release.', meta: 'Estrella Vidal · Accounting', when: '35m ago', icon: 'solar:check-read-bold', tint: '#f0fdf4', fg: '#15803d' },
                    { text: 'Library escalated a ₱30 fine waiver for Hannah Mae B. Solis.', meta: 'Marilou Salas · Library', when: '2h ago', icon: 'solar:shield-user-bold', tint: '#eff6ff', fg: '#0d4c8f' },
                    { text: 'Registrar routed a withdrawal for Rafael M. Aguilar to five offices.', meta: 'Ligaya Fernandez · Registrar', when: '5h ago', icon: 'solar:forbidden-circle-bold', tint: '#fff7ed', fg: '#c2410c' },
                    { text: 'Guidance lifted the behavioural hold on Lorenzo B. Macaraeg.', meta: 'Cecilia Rondina · Guidance', when: 'Yesterday', icon: 'solar:heart-pulse-bold', tint: '#f5f3ff', fg: '#6d28d9' },
                    { text: 'Canteen closed all outstanding meal-card balances for Grade 6.', meta: 'Nora Bautista · Canteen', when: 'Yesterday', icon: 'solar:cup-hot-bold', tint: '#fffbeb', fg: '#a16207' },
                ],

                nudgeDepartments() {
                    const offices = new Set();
                    this.enriched.forEach(e => e.pending.forEach(d => offices.add(d.label)));
                    if (!offices.size) { this.flash('Every office has signed off — nothing to remind'); return; }
                    this.flash('Reminder sent to ' + offices.size + ' office(s): ' + Array.from(offices).join(', '));
                },

                get monitorCards() {
                    return [
                        { label: 'Fully cleared', value: String(this.headClearedCount), sub: 'School Head signed off', color: '#15803d' },
                        { label: 'Ready for you', value: String(this.readyCount), sub: 'Six offices complete', color: '#0d4c8f' },
                        { label: 'Held up', value: String(this.blockedCount), sub: 'One or more offices pending', color: '#b91c1c' },
                        { label: 'Slowest office', value: 'Accounting', sub: '4.9 days average turnaround', color: '#c2410c' },
                    ];
                },
                get monitorFilters() { return ['All', 'Held up', 'Ready for sign-off', 'Fully cleared']; },
                get monitorVisible() {
                    return this.enriched.filter(e => {
                        if (!this.matches(e.r.sid)) return false;
                        if (this.monitorFilter === 'Held up') return !e.ready;
                        if (this.monitorFilter === 'Ready for sign-off') return e.ready && !e.cleared;
                        if (this.monitorFilter === 'Fully cleared') return e.cleared;
                        return true;
                    });
                },
                get monitorCountLabel() { return this.monitorVisible.length + ' of ' + ROSTER.length + ' learners'; },
                deptColumns: DEPTS.map(d => ({ short: d.short, label: d.label })),
                get monitorRows() {
                    return this.monitorVisible.map(e => ({
                        name: e.r.name, sid: e.r.sid, level: e.r.level,
                        cells: DEPTS.map(d => {
                            const on = this.signedOf(e.r.sid).includes(d.key);
                            return { icon: on ? 'solar:check-circle-bold' : 'solar:clock-circle-bold', bg: on ? '#f0fdf4' : '#fef2f2', fg: on ? '#15803d' : '#b91c1c', title: d.label + ' — ' + (on ? 'Cleared' : 'Pending') };
                        }),
                        blockLabel: e.pending.length ? e.pending.map(d => d.label).join(', ') : 'No holds',
                        blockColor: e.pending.length ? '#b91c1c' : '#15803d',
                        shLabel: e.cleared ? 'Cleared' : (e.ready ? 'Ready' : 'Waiting'),
                        shBg: e.cleared ? '#f0fdf4' : (e.ready ? '#eff6ff' : '#f1f5f9'),
                        shFg: e.cleared ? '#15803d' : (e.ready ? '#0d4c8f' : '#94a3b8'),
                    }));
                },

                wdReady(w) { return WD_OFFICES.every(o => (w.signed || []).includes(o)); },
                get wdQueueLabel() { return this.wdTasks.filter(w => !this.wdCleared[w.sid]).length + ' awaiting School Head sign-off'; },
                get wdQueueEmpty() { return !this.wdTasks.length; },
                get wdQueue() {
                    return this.wdTasks.map(w => {
                        const r = this.find(w.sid);
                        if (!r) return null;
                        const ready = this.wdReady(w);
                        const on = !!this.wdCleared[w.sid];
                        const blocked = !on && !ready;
                        const signedCount = (w.signed || []).length;
                        return {
                            sid: w.sid, name: r.name, level: r.level, date: fmt(w.date),
                            reason: w.reason, destSuffix: w.dest ? ' → ' + w.dest : '',
                            officeLabel: signedCount + ' of ' + WD_OFFICES.length + ' cleared',
                            balColor: ready ? '#15803d' : '#b91c1c',
                            on, blocked,
                            btnLabel: on ? 'Finalized' : (blocked ? 'Offices pending' : 'Finalize withdrawal'),
                            btnIcon: on ? 'solar:check-read-bold' : (blocked ? 'solar:lock-keyhole-minimalistic-bold' : 'solar:verified-check-bold'),
                            btnBg: on ? '#f0fdf4' : (blocked ? '#f1f5f9' : '#0d4c8f'),
                            btnFg: on ? '#15803d' : (blocked ? '#94a3b8' : '#fff'),
                            btnBorder: on ? '#bbf7d0' : (blocked ? '#e2e8f0' : '#0d4c8f'),
                            btnCursor: blocked ? 'not-allowed' : 'pointer',
                            btnTitle: blocked ? 'The four preceding offices must sign off first' : (on ? 'Revert the School Head signature' : 'Finalize this withdrawal and release Form 137'),
                            dashTag: on ? 'FINALIZED' : (blocked ? 'OFFICES PENDING' : 'AWAITING SIGN-OFF'),
                            tagFg: on ? '#15803d' : (blocked ? '#b91c1c' : '#a16207'),
                        };
                    }).filter(Boolean);
                },
                toggleWithdrawal(w) {
                    if (w.blocked) { this.flash('Preceding offices still pending — cannot finalize yet'); return; }
                    this.wdCleared[w.sid] = !this.wdCleared[w.sid];
                    const r = this.find(w.sid);
                    this.flash(r.name + (w.on ? ' withdrawal signature reverted' : ' withdrawal finalized — Form 137 released'));
                },

                get clearanceFilters() { return ['All', 'Pending', 'Cleared']; },
                get clearanceProgressLabel() { return this.headClearedCount + ' cleared · ' + this.headPendingCount + ' pending'; },
                get eligibleCount() { return this.readyCount; },
                clearAllEligible() {
                    if (!this.readyCount) { this.flash('No learners are ready for sign-off yet'); return; }
                    this.confirm = { kind: 'bulk' };
                },
                get clearanceVisible() {
                    return this.enriched.filter(e => {
                        if (!this.matches(e.r.sid)) return false;
                        if (this.clearanceFilter === 'Pending') return !e.cleared;
                        if (this.clearanceFilter === 'Cleared') return e.cleared;
                        return true;
                    });
                },
                get clearanceRows() {
                    return this.clearanceVisible.map(e => {
                        const blocked = !e.cleared && !e.ready;
                        return {
                            sid: e.r.sid, name: e.r.name, level: e.r.level,
                            doneLabel: e.done + ' / ' + DEPTS.length, doneColor: e.ready ? '#15803d' : '#c2410c',
                            outLabel: e.pending.length ? e.pending.length + ' pending' : '—',
                            outColor: e.pending.length ? '#b91c1c' : '#94a3b8',
                            remark: e.r.remark || (e.pending.length ? 'Awaiting ' + e.pending.map(d => d.label).join(', ') : ''),
                            tgLabel: e.cleared ? 'Cleared' : (blocked ? 'Offices pending' : 'Sign off'),
                            tgIcon: e.cleared ? 'solar:check-read-bold' : (blocked ? 'solar:lock-keyhole-minimalistic-bold' : 'solar:verified-check-bold'),
                            tgBg: e.cleared ? '#f0fdf4' : (blocked ? '#f1f5f9' : '#0d4c8f'),
                            tgFg: e.cleared ? '#15803d' : (blocked ? '#94a3b8' : '#fff'),
                            tgBorder: e.cleared ? '#bbf7d0' : (blocked ? '#e2e8f0' : '#0d4c8f'),
                            toggleTitle: e.cleared ? 'Revert the School Head sign-off' : (blocked ? 'An office is still pending — override available' : 'Issue the School Head sign-off'),
                        };
                    });
                },

                get escFilters() { return ['Pending', 'Approved', 'Declined', 'All']; },
                get escVisible() { return this.escalations.filter(e => this.escFilter === 'All' || e.status === this.escFilter); },
                get escCountLabel() { return this.escVisible.length + ' of ' + this.escalations.length + ' requests'; },
                get noEscRows() { return !this.escVisible.length; },
                get escRows() {
                    const ST = { Pending: ['#fffbeb', '#a16207'], Approved: ['#f0fdf4', '#15803d'], Declined: ['#fef2f2', '#b91c1c'] };
                    return this.escVisible.map(e => {
                        const r = this.find(e.sid) || {};
                        const open = e.status === 'Pending';
                        return {
                            id: e.id, kind: e.kind, name: r.name || e.sid, sid: e.sid, level: r.level || '',
                            reason: e.reason, dept: e.dept, requestedBy: e.requestedBy, when: e.when,
                            amountLabel: e.amount > 0 ? peso(e.amount) : 'No charge',
                            status: e.status, stBg: ST[e.status][0], stFg: ST[e.status][1],
                            cardBorder: open ? '#dbeafe' : '#e2e8f0',
                            tint: open ? '#eff6ff' : '#f8fafc', fg: open ? '#0d4c8f' : '#94a3b8',
                            icon: e.dept === 'Accounting' ? 'solar:wallet-money-bold' : (e.dept === 'Library' ? 'solar:book-2-bold' : 'solar:heart-pulse-bold'),
                            footnote: open ? 'Your decision is logged against ' + e.id + ' and returned to ' + e.dept + '.' : e.id + ' · decided by Dr. Ramon B. Aquino',
                            open,
                        };
                    });
                },
                decideEscalation(id, status, msg) {
                    const e = this.escalations.find(x => x.id === id);
                    if (!e) return;
                    e.status = status;
                    this.flash(msg);
                },
                approveEscalation(row) { this.decideEscalation(row.id, 'Approved', row.kind + ' approved for ' + row.name.split(' ')[0] + ' — ' + row.dept + ' notified'); },
                declineEscalation(row) { this.decideEscalation(row.id, 'Declined', row.kind + ' declined — ' + row.dept + ' notified'); },
                reopenEscalation(row) { this.decideEscalation(row.id, 'Pending', row.id + ' reopened for review'); },

                get periodFilters() { return ['Quarter 1', 'Quarter 2', 'Quarter 3', 'Quarter 4']; },
                get periodLabel() { return this.period; },
                exportReport() { this.flash(this.period + ' summary exported as PDF'); },

                get enrolTotal() { return ENROLMENT.reduce((a, b) => a + b.value, 0); },
                get enrolMax() { return Math.max(...ENROLMENT.map(b => b.value)); },
                get taMax() { return Math.max(...TURNAROUND.map(r => r.days)); },
                get wdTotal() { return WD_REASONS.reduce((a, b) => a + b.count, 0); },

                get kpiCards() {
                    const completion = Math.round(DEPTS.reduce((a, d) => a + ROSTER.filter(r => this.signedOf(r.sid).includes(d.key)).length, 0) / (DEPTS.length * ROSTER.length) * 100);
                    return [
                        { label: 'Total enrolment', value: this.enrolTotal.toLocaleString('en-US'), delta: '+3.4%', sub: 'vs last school year', trendIcon: 'solar:arrow-up-bold', trendColor: '#15803d' },
                        { label: 'Clearance completion', value: completion + '%', delta: 'on track', sub: this.period, trendIcon: 'solar:check-circle-bold', trendColor: '#0d4c8f' },
                        { label: 'Withdrawals', value: String(this.wdTotal), sub: 'this school year', delta: '-2', trendIcon: 'solar:arrow-down-bold', trendColor: '#15803d' },
                        { label: 'Waivers approved', value: String(this.escalations.filter(e => e.status === 'Approved').length), sub: 'School Head authority', delta: peso(this.escalations.filter(e => e.status === 'Approved').reduce((a, e) => a + e.amount, 0)), trendIcon: 'solar:shield-check-bold', trendColor: '#a16207' },
                    ];
                },
                get enrolBars() {
                    return ENROLMENT.map(b => ({ label: b.label, value: b.value, h: Math.round(b.value / this.enrolMax * 100), color: b.value === this.enrolMax ? '#0d4c8f' : '#93c5fd' }));
                },
                get turnaroundRows() {
                    return TURNAROUND.map(r => ({ label: r.label, days: r.days.toFixed(1) + ' days', w: Math.round(r.days / this.taMax * 100), color: r.days > 4 ? '#b91c1c' : (r.days > 2.5 ? '#c2410c' : '#0d4c8f') }));
                },
                get withdrawalReasons() {
                    return WD_REASONS.map(w => ({ label: w.label, count: w.count, color: w.color, pct: Math.round(w.count / this.wdTotal * 100) + '%' }));
                },
                get reportList() {
                    return [
                        { label: 'Quarterly clearance report', sub: 'Per learner, per office — ' + this.period, icon: 'solar:document-text-bold' },
                        { label: 'Enrolment and retention summary', sub: 'Grades 4–12 with movement in and out', icon: 'solar:users-group-rounded-bold' },
                        { label: 'Withdrawal register', sub: 'Reasons, destinations, and finalization dates', icon: 'solar:forbidden-circle-bold' },
                        { label: 'Fee waiver and override log', sub: 'Every decision made under School Head authority', icon: 'solar:shield-user-bold' },
                        { label: 'Department turnaround report', sub: 'Average days to sign-off by office', icon: 'solar:chart-square-bold' },
                    ];
                },
                generateReport(r) { this.flash(r.label + ' generated for ' + this.period); },

                get confirmOpen() { return !!this.confirm; },
                closeConfirm() { this.confirm = null; },
                get confirmSubjectRow() { return this.confirm && this.confirm.sid ? ROSTER.find(x => x.sid === this.confirm.sid) : null; },
                get confirmTitle() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') return 'Sign off all eligible learners?';
                    return this.confirm.kind === 'revert' ? 'Revert this sign-off to Pending?' : 'Issue School Head clearance?';
                },
                get confirmBody() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') return this.readyCount + ' learners whose six department clearances are complete will be signed off at once. Each signature is logged and released to the Registrar immediately.';
                    const e = this.enriched.find(x => x.r.sid === this.confirm.sid);
                    if (!e) return '';
                    if (this.confirm.kind === 'revert') return 'Reverting ' + e.r.name + ' to Pending will block document release until the School Head signature is issued again. The reversal is logged against your account.';
                    return 'This confirms ' + e.r.name + ' has satisfied every department requirement. The Registrar releases the report card or Certificate of Enrolment as soon as the signature posts.';
                },
                get confirmSubject() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') return 'Bulk School Head sign-off';
                    const r = this.confirmSubjectRow || {};
                    return r.name + ' · ' + r.sid;
                },
                get confirmMeta() {
                    if (!this.confirm || this.confirm.kind === 'bulk') return this.profile.name + ' · School Head';
                    const e = this.enriched.find(x => x.r.sid === this.confirm.sid);
                    if (!e) return this.profile.name + ' · School Head';
                    return e.r.level + ' · ' + e.done + ' of ' + DEPTS.length + ' offices cleared';
                },
                get confirmIcon() { return this.confirm && this.confirm.kind === 'revert' ? 'solar:undo-left-round-bold' : 'solar:verified-check-bold'; },
                get confirmIconBg() { return this.confirm && this.confirm.kind === 'revert' ? '#fffbeb' : '#f0fdf4'; },
                get confirmIconFg() { return this.confirm && this.confirm.kind === 'revert' ? '#a16207' : '#15803d'; },
                get confirmBtnLabel() { return this.confirm && this.confirm.kind === 'revert' ? 'Revert to Pending' : 'Confirm sign-off'; },
                get confirmBtnBg() { return this.confirm && this.confirm.kind === 'revert' ? '#a16207' : '#15803d'; },
                get confirmNeedsReason() {
                    if (!this.confirm || this.confirm.kind !== 'clear') return false;
                    return this.pendingDepts(this.confirm.sid).length > 0;
                },
                get confirmBtnDisabled() { return this.confirmNeedsReason && !this.overrideReason; },

                get profileFields() {
                    return [
                        { label: 'Employee no.', value: 'MMSC-EMP-0001' },
                        { label: 'Office', value: 'Office of the School Head' },
                        { label: 'Role', value: 'School Head / Principal' },
                        { label: 'Reports to', value: 'Board of Trustees' },
                        { label: 'Contact', value: '0917 118 4402' },
                        { label: 'Last sign-in', value: 'Today, 6:42 AM' },
                    ];
                },
                get prefList() {
                    return [
                        { key: 'notifyEscalation', label: 'Alert on new escalation', sub: 'Any office raising a waiver or override request' },
                        { key: 'notifyStalled', label: 'Alert on stalled clearance', sub: 'An office sitting on a clearance beyond 5 days' },
                        { key: 'weeklyDigest', label: 'Weekly analytics digest', sub: 'Enrolment, clearance, and withdrawal trends every Monday' },
                        { key: 'notifyWithdrawal', label: 'Notify on every withdrawal routing', sub: 'Not only when the task reaches your desk' },
                    ];
                },
                togglePref(key) { this.prefs[key] = !this.prefs[key]; },
                ruleCards: [
                    { label: 'Final signatory', value: '7 of 7 offices' },
                    { label: 'Waiver ceiling', value: '₱10,000' },
                    { label: 'Override log', value: 'Visible to Board' },
                ],
            };
        }
    </script>

    <div x-data="schoolHeadPortalData()" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>

        {{-- SIDEBAR BACKDROP (mobile only) --}}
        <div x-show="mobileSidebarOpen" x-cloak x-transition.opacity @click="mobileSidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

        {{-- SIDEBAR --}}
        <aside
            :class="[collapsed ? 'lg:w-20' : 'lg:w-64', mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
            @mouseenter="sidebarMouseEnter()"
            @mouseleave="sidebarMouseLeave()"
            class="fixed inset-y-0 left-0 z-50 w-64 flex-none transition-[width,transform] duration-200 ease-out lg:relative lg:inset-auto lg:z-auto lg:overflow-visible"
        >
            <div
                :class="(collapsed && sidebarHover) ? 'lg:absolute lg:inset-y-0 lg:left-0 lg:w-64 lg:shadow-2xl' : 'w-full'"
                class="relative z-10 flex h-full flex-col border-r border-slate-100 bg-white transition-[width] duration-150 ease-out dark:border-slate-800 dark:bg-slate-950"
            >
                <div :class="!navExpanded ? 'lg:justify-center lg:px-2' : ''" class="flex h-17 flex-none items-center justify-start px-4 gap-2.5">
                    <x-mmsc-logo class="h-10 w-10 flex-none" />
                    <div :class="!navExpanded ? 'lg:hidden' : ''" class="flex min-w-0 flex-1 flex-col leading-tight">
                        <span class="text-[18px] font-bold tracking-tight text-[#0A3E76] dark:text-white">MMSC</span>
                        <span class="text-[11px] font-semibold text-[#2080C2] dark:text-mmsc-sky">School Head</span>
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
                                    <template x-if="navExpanded && navGroupsCounts['{{ $n['tab'] }}']">
                                        <span :class="screen === '{{ $n['tab'] }}' ? 'bg-mmsc-blue text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300'" class="flex-none rounded-full px-1.5 py-0.5 text-[10.5px] font-bold" x-text="navGroupsCounts['{{ $n['tab'] }}']"></span>
                                    </template>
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
                    <div class="relative hidden h-9.5 w-55 max-w-full flex-none sm:block">
                        <iconify-icon icon="solar:magnifer-linear" width="15" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-blue-200"></iconify-icon>
                        <input x-model="query" placeholder="Search learner, no., level.." class="h-full w-full rounded-lg border border-white/22 bg-white/10 pl-8.5 pr-3 text-[12.5px] text-white placeholder:text-blue-200 outline-none">
                    </div>
                    <div class="hidden h-9.5 items-center gap-1.75 rounded-lg border border-white/22 bg-white/10 px-3 sm:inline-flex">
                        <span class="h-1.75 w-1.75 flex-none rounded-full bg-emerald-400"></span>
                        <span class="whitespace-nowrap text-xs font-semibold text-white">S.Y. 2026–2027</span>
                    </div>
                    <div class="flex items-center gap-0.5">
                        <button @click="dark = !dark" class="flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
                            <iconify-icon :icon="dark ? 'solar:sun-2-linear' : 'solar:moon-linear'" width="18"></iconify-icon>
                        </button>
                        <button class="relative flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
                            <iconify-icon icon="solar:bell-linear" width="18"></iconify-icon>
                            <span class="absolute right-1.75 top-1.75 h-1.75 w-1.75 rounded-full border-[1.5px] border-white bg-red-500"></span>
                        </button>
                    </div>
                    <span class="w-px h-6 bg-white/22 flex-none"></span>
                    <div class="relative" @click.outside="userMenuOpen = false">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-full border border-white/22 bg-white/10 py-1 pl-1 pr-2 cursor-pointer">
                            <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-[11.5px] font-bold text-white" x-text="profile.ini"></div>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-60 w-60 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-1.25 border-b border-slate-100 px-2.5 pb-2.25 pt-2.5 dark:border-slate-700">
                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="profile.name"></div>
                                <div class="text-[11px] text-slate-400" x-text="profile.email + ' · School Head'"></div>
                            </div>
                            <button @click="go('settings')" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-slate-600 dark:text-slate-300">
                                <iconify-icon icon="solar:user-linear" width="15" class="flex-none"></iconify-icon>My profile
                            </button>
                            <div class="my-1.25 h-px bg-slate-100 dark:bg-slate-700"></div>
                            <button type="submit" form="logout-form" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-red-600">
                                <iconify-icon icon="solar:logout-3-linear" width="15" class="flex-none"></iconify-icon>Sign out
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="nsb flex-1 overflow-y-auto p-3 sm:p-6">

                {{-- DASHBOARD --}}
                <div x-show="screen === 'dashboard'" class="flex flex-col gap-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <template x-for="st in statCards" :key="st.label">
                            <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-[9px]" :style="'background:' + st.tint">
                                        <iconify-icon :icon="st.icon" width="17" :style="'color:' + st.fg"></iconify-icon>
                                    </div>
                                    <div class="text-[11.5px] font-semibold text-slate-500 dark:text-slate-400" x-text="st.label"></div>
                                </div>
                                <div class="mt-3 text-[22px] font-bold text-slate-900 dark:text-white" x-text="st.value"></div>
                                <div class="mt-0.5 text-[11px] text-slate-400" x-text="st.sub"></div>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.35fr_1fr]">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div>
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Department clearance progress</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Share of learners signed off by each office this quarter</div>
                                </div>
                                <button @click="go('monitoring')" class="flex h-8.25 flex-none items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.25 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                    <iconify-icon icon="solar:eye-linear" width="14"></iconify-icon>Open monitoring
                                </button>
                            </div>
                            <div class="flex flex-col gap-3.5 px-5 py-4.5">
                                <template x-for="d in deptProgress" :key="d.label">
                                    <div>
                                        <div class="flex items-center gap-2.25">
                                            <iconify-icon :icon="d.icon" width="15" class="flex-none" :style="'color:' + d.color"></iconify-icon>
                                            <div class="min-w-0 flex-1 text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="d.label"></div>
                                            <div class="flex-none text-[11.5px] text-slate-400" x-text="d.sub"></div>
                                            <div class="min-w-10.5 flex-none text-right text-xs font-bold" :style="'color:' + d.color" x-text="d.pct + '%'"></div>
                                        </div>
                                        <div class="mt-1.75 h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700">
                                            <div class="h-full rounded-full transition-[width]" :style="'width:' + d.pct + '%;background:' + d.color"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4">
                            <div class="overflow-hidden rounded-xl border border-[#dbeafe] bg-[#eff6ff]">
                                <div class="flex items-center gap-2.5 border-b border-[#dbeafe] px-5 py-4">
                                    <iconify-icon icon="solar:shield-user-bold" width="17" class="flex-none text-mmsc-blue"></iconify-icon>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[13.5px] font-semibold text-[#0a3a6e]">Awaiting your decision</div>
                                        <div class="mt-0.5 text-[11.5px] text-[#1e3a5f]" x-text="escalationQueueLabel"></div>
                                    </div>
                                </div>
                                <div class="flex flex-col px-5 pb-3.5 pt-1">
                                    <template x-for="e in escalationPreview" :key="e.kind + e.name">
                                        <button @click="openEscalations()" class="flex w-full items-center gap-3 border-b border-[#dbeafe] py-2.75 text-left last:border-0" style="background:transparent;border-left:none;border-right:none;border-top:none;cursor:pointer">
                                            <div class="flex h-8 w-8 flex-none items-center justify-center rounded-lg bg-white text-mmsc-blue">
                                                <iconify-icon :icon="e.icon" width="15"></iconify-icon>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold text-slate-900" x-text="e.kind"></div>
                                                <div class="text-[11px] text-slate-500" x-text="e.name + ' · ' + e.dept"></div>
                                            </div>
                                            <div class="flex-none text-[12.5px] font-bold text-mmsc-blue" x-text="e.amountLabel"></div>
                                        </button>
                                    </template>
                                    <div x-show="escalationPreviewEmpty" x-cloak class="py-4.5 text-center text-xs text-[#1e3a5f]">No pending escalations.</div>
                                    <button @click="go('escalations')" class="mt-3 flex h-8.5 items-center justify-center gap-1.75 rounded-lg border border-[#93c5fd] bg-white text-xs font-semibold text-mmsc-blue cursor-pointer">
                                        <iconify-icon icon="solar:arrow-right-linear" width="14"></iconify-icon>Open Approvals
                                    </button>
                                </div>
                            </div>

                            <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-[#fff7ed]">
                                <div class="flex items-center gap-2.5 border-b border-[#fed7aa] px-5 py-4">
                                    <iconify-icon icon="solar:forbidden-circle-bold" width="17" class="flex-none text-[#c2410c]"></iconify-icon>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[13.5px] font-semibold text-[#9a3412]">Withdrawal Clearance Tasks</div>
                                        <div class="mt-0.5 text-[11.5px] text-[#a16207]" x-text="wdQueueLabel"></div>
                                    </div>
                                </div>
                                <div class="flex flex-col px-5 pb-3.5 pt-1">
                                    <template x-for="w in wdQueue" :key="w.sid">
                                        <div class="flex items-center gap-3 border-b border-[#fef3c7] py-2.75 last:border-0">
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold text-slate-900" x-text="w.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="'Effective ' + w.date"></div>
                                            </div>
                                            <div class="flex-none text-right">
                                                <div class="text-[12.5px] font-bold text-[#9a3412]" x-text="w.officeLabel"></div>
                                                <div class="mt-0.25 text-[10.5px] font-bold" :style="'color:' + w.tagFg" x-text="w.dashTag"></div>
                                            </div>
                                        </div>
                                    </template>
                                    <div x-show="wdQueueEmpty" x-cloak class="py-4.5 text-center text-xs text-[#a16207]">No withdrawal tasks routed to the School Head.</div>
                                    <button @click="go('clearance')" class="mt-3 flex h-8.5 items-center justify-center gap-1.75 rounded-lg border border-[#fdba74] bg-white text-xs font-semibold text-[#c2410c] cursor-pointer">
                                        <iconify-icon icon="solar:arrow-right-linear" width="14"></iconify-icon>Open School Head Clearance
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Recent activity across offices</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Sign-offs, overrides, and withdrawal actions visible to school-level authority</div>
                        </div>
                        <div class="flex flex-col px-5 pb-4 pt-1">
                            <template x-for="(a, i) in activityFeed" :key="i">
                                <div class="flex items-start gap-3 border-b border-[#f8fafc] py-3 last:border-0 dark:border-slate-700">
                                    <div class="flex h-7 w-7 flex-none items-center justify-center rounded-lg" :style="'background:' + a.tint">
                                        <iconify-icon :icon="a.icon" width="14" :style="'color:' + a.fg"></iconify-icon>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] leading-relaxed text-slate-900 dark:text-white" x-text="a.text"></div>
                                        <div class="mt-0.25 text-[11px] text-slate-400" x-text="a.meta"></div>
                                    </div>
                                    <span class="flex-none text-[11px] text-slate-400" x-text="a.when"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- MONITORING --}}
                <div x-show="screen === 'monitoring'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:eye-scan-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">School-level monitoring is read-only across the six department clearances — Accounting, Registrar, Canteen, Guidance, Library and the Class Adviser. A learner reaches the School Head only once every office has signed off. Use this view to see where each learner is held up before issuing your own sign-off.</div>
                        <button @click="nudgeDepartments()" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg border-none bg-mmsc-blue px-3.5 text-xs font-semibold text-white cursor-pointer">
                            <iconify-icon icon="solar:bell-bing-bold" width="15"></iconify-icon>Remind pending offices
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <template x-for="m in monitorCards" :key="m.label">
                            <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400" x-text="m.label"></div>
                                <div class="mt-1.75 text-xl font-bold" :style="'color:' + m.color" x-text="m.value"></div>
                                <div class="mt-0.5 text-[11px] text-slate-400" x-text="m.sub"></div>
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="f in monitorFilters" :key="f">
                            <button @click="monitorFilter = f" :class="monitorFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <div class="flex h-8.5 min-w-65 max-w-90 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search name, student no., or level" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-200">
                        </div>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400" x-text="monitorCountLabel"></span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-235 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                        <template x-for="dc in deptColumns" :key="dc.short">
                                            <th class="px-2 py-2.75 text-center text-[10px] font-bold uppercase tracking-[.05em] text-slate-400" x-text="dc.short"></th>
                                        </template>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Held up at</th>
                                        <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">School Head</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in monitorRows" :key="r.sid">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white" x-text="r.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="r.sid + ' · ' + r.level"></div>
                                            </td>
                                            <template x-for="(c, i) in r.cells" :key="i">
                                                <td class="px-2 py-3 text-center">
                                                    <span :title="c.title" class="inline-flex h-6 w-6 items-center justify-center rounded-full" :style="'background:' + c.bg">
                                                        <iconify-icon :icon="c.icon" width="13" :style="'color:' + c.fg"></iconify-icon>
                                                    </span>
                                                </td>
                                            </template>
                                            <td class="max-w-50 px-3 py-3 text-[11.5px]" :style="'color:' + r.blockColor" x-text="r.blockLabel"></td>
                                            <td class="px-5 py-3 text-right">
                                                <span class="rounded-full px-2.75 py-1 text-[11px] font-bold" :style="'background:' + r.shBg + ';color:' + r.shFg" x-text="r.shLabel"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div x-show="!monitorRows.length" x-cloak class="px-5 py-9 text-center text-[12.5px] text-slate-400">No learners match this filter</div>
                    </div>
                </div>

                {{-- SCHOOL HEAD CLEARANCE --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-3.5">
                    <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-[#fff7ed]">
                        <div class="flex flex-wrap items-center gap-3 border-b border-[#fed7aa] px-5 py-3.75">
                            <iconify-icon icon="solar:forbidden-circle-bold" width="19" class="flex-none text-[#c2410c]"></iconify-icon>
                            <div class="min-w-60 flex-1">
                                <div class="text-[13px] font-bold text-[#9a3412]">Withdrawal Clearance Tasks</div>
                                <div class="mt-0.5 text-[11.5px] leading-relaxed text-[#a16207]">Routed by the Registrar when a learner withdraws. The School Head is the last of five offices — Librarian, Canteen, Guidance, Accounting, School Head — and signs off only after the other four have cleared.</div>
                            </div>
                            <span class="flex-none text-[11.5px] font-bold text-[#c2410c]" x-text="wdQueueLabel"></span>
                        </div>
                        <div class="flex flex-col">
                            <template x-for="w in wdQueue" :key="w.sid">
                                <div class="flex flex-wrap items-center gap-4 border-b border-[#fed7aa] bg-white px-5 py-3.5">
                                    <div class="min-w-50 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-900" x-text="w.name"></div>
                                        <div class="mt-0.5 text-[11px] text-slate-400" x-text="w.level + ' · ' + w.sid + ' · Effective ' + w.date"></div>
                                        <div class="mt-0.75 text-[11px] text-[#a16207]" x-text="w.reason + w.destSuffix"></div>
                                    </div>
                                    <div class="min-w-37.5 flex-none text-right">
                                        <div class="text-[10px] font-bold uppercase tracking-[.05em] text-slate-400">Preceding offices</div>
                                        <div class="mt-0.5 text-[13px] font-bold" :style="'color:' + w.balColor" x-text="w.officeLabel"></div>
                                    </div>
                                    <button @click="toggleWithdrawal(w)" :title="w.btnTitle" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg px-3.5 text-xs font-semibold" :style="'border:1px solid ' + w.btnBorder + ';background:' + w.btnBg + ';color:' + w.btnFg + ';cursor:' + w.btnCursor">
                                        <iconify-icon :icon="w.btnIcon" width="14"></iconify-icon><span x-text="w.btnLabel"></span>
                                    </button>
                                </div>
                            </template>
                            <div x-show="wdQueueEmpty" x-cloak class="bg-white px-5 py-6.5 text-center text-[12.5px] text-slate-400">No withdrawal clearance tasks routed to the School Head.</div>
                        </div>
                        <div class="flex items-start gap-2.25 bg-[#fffbeb] px-5 py-2.75">
                            <iconify-icon icon="solar:info-circle-linear" width="14" class="mt-0.5 flex-none text-[#a16207]"></iconify-icon>
                            <div class="text-[10.5px] leading-relaxed text-[#a16207]">The School Head signature finalizes the withdrawal and releases the learner's Form 137. Overrides require a documented reason and are logged against your account.</div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:verified-check-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">School Head sign-off is the final of seven department clearances — Accounting, Registrar, Canteen, Guidance, Librarian, School Head and the Class Adviser — the Registrar needs before releasing report cards or a Certificate of Enrolment each quarter. Toggle a learner to <strong>Cleared</strong> once the six preceding offices have signed off.</div>
                        <button @click="clearAllEligible()" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg border-none bg-mmsc-blue px-3.5 text-xs font-semibold text-white cursor-pointer">
                            <iconify-icon icon="solar:check-read-bold" width="15"></iconify-icon>Clear all eligible (<span x-text="eligibleCount"></span>)
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="f in clearanceFilters" :key="f">
                            <button @click="clearanceFilter = f" :class="clearanceFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <div class="flex h-8.5 min-w-65 max-w-90 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search name, student no., or level" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-200">
                        </div>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400" x-text="clearanceProgressLabel"></span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-205 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Offices cleared</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Outstanding</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Remarks</th>
                                        <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">School Head sign-off</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="c in clearanceRows" :key="c.sid">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white" x-text="c.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="c.sid + ' · ' + c.level"></div>
                                            </td>
                                            <td class="px-3 py-3 text-right font-bold" :style="'color:' + c.doneColor" x-text="c.doneLabel"></td>
                                            <td class="px-3 py-3 text-right font-bold" :style="'color:' + c.outColor" x-text="c.outLabel"></td>
                                            <td class="max-w-57.5 px-3 py-3 text-[11.5px] text-slate-400" x-text="c.remark"></td>
                                            <td class="px-5 py-3 text-right">
                                                <button @click="toggleHead(clearanceVisible.find(e => e.r.sid === c.sid).r)" :title="c.toggleTitle" class="inline-flex h-8 min-w-33 items-center justify-center gap-1.75 rounded-full px-3.25 text-[11.5px] font-bold cursor-pointer" :style="'border:1px solid ' + c.tgBorder + ';background:' + c.tgBg + ';color:' + c.tgFg">
                                                    <iconify-icon :icon="c.tgIcon" width="14"></iconify-icon><span x-text="c.tgLabel"></span>
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div x-show="!clearanceRows.length" x-cloak class="px-5 py-9 text-center text-[12.5px] text-slate-400">No learners match this filter</div>
                    </div>
                </div>

                {{-- APPROVALS / ESCALATIONS --}}
                <div x-show="screen === 'escalations'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:shield-user-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">Departments escalate here when a clearance cannot be issued under normal rules — a waived fine, an accepted replacement copy, a promissory arrangement. Your decision is binding and is written back to the requesting office and the Registrar.</div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="f in escFilters" :key="f">
                            <button @click="escFilter = f" :class="escFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400" x-text="escCountLabel"></span>
                    </div>

                    <div class="flex flex-col gap-3">
                        <template x-for="e in escRows" :key="e.id">
                            <div class="overflow-hidden rounded-xl bg-white dark:bg-slate-800" :style="'border:1px solid ' + e.cardBorder">
                                <div class="flex flex-wrap items-start gap-3.5 px-5 py-3.75">
                                    <div class="flex h-9.5 w-9.5 flex-none items-center justify-center rounded-[10px]" :style="'background:' + e.tint">
                                        <iconify-icon :icon="e.icon" width="18" :style="'color:' + e.fg"></iconify-icon>
                                    </div>
                                    <div class="min-w-55 flex-1">
                                        <div class="flex flex-wrap items-center gap-2.25">
                                            <span class="text-[13px] font-bold text-slate-900 dark:text-white" x-text="e.kind"></span>
                                            <span class="rounded-full px-2.25 py-0.75 text-[10.5px] font-bold" :style="'background:' + e.stBg + ';color:' + e.stFg" x-text="e.status"></span>
                                        </div>
                                        <div class="mt-0.75 text-[11.5px] text-slate-500 dark:text-slate-400" x-text="e.name + ' · ' + e.sid + ' · ' + e.level"></div>
                                        <div class="mt-1.75 max-w-160 text-xs leading-relaxed text-slate-700 dark:text-slate-300" x-text="e.reason"></div>
                                        <div class="mt-1.5 text-[11px] text-slate-400" x-text="'Raised by ' + e.dept + ' · ' + e.requestedBy + ' · ' + e.when"></div>
                                    </div>
                                    <div class="min-w-30 flex-none text-right">
                                        <div class="text-[10px] font-bold uppercase tracking-[.05em] text-slate-400">Amount at stake</div>
                                        <div class="mt-0.75 text-base font-bold text-slate-900 dark:text-white" x-text="e.amountLabel"></div>
                                    </div>
                                </div>
                                <div class="flex flex-wrap justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5 py-3 dark:border-slate-700 dark:bg-slate-900/40">
                                    <span class="min-w-40 flex-1 self-center text-[11px] text-slate-400" x-text="e.footnote"></span>
                                    <button x-show="e.open" x-cloak @click="declineEscalation(e)" class="h-8.5 rounded-lg border border-[#fecaca] bg-white px-3.75 text-xs font-semibold text-[#b91c1c] cursor-pointer">Decline</button>
                                    <button x-show="e.open" x-cloak @click="approveEscalation(e)" class="flex h-8.5 items-center gap-1.75 rounded-lg border-none bg-mmsc-blue px-3.75 text-xs font-bold text-white cursor-pointer">
                                        <iconify-icon icon="solar:check-circle-bold" width="14"></iconify-icon>Approve
                                    </button>
                                    <button x-show="!e.open" x-cloak @click="reopenEscalation(e)" class="h-8.5 rounded-lg border border-slate-200 bg-white px-3.75 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">Reopen request</button>
                                </div>
                            </div>
                        </template>
                        <div x-show="noEscRows" x-cloak class="rounded-xl border border-slate-200 bg-white p-11 text-center text-[12.5px] text-slate-400 dark:border-slate-700 dark:bg-slate-800">No requests in this filter</div>
                    </div>
                </div>

                {{-- REPORTS & ANALYTICS --}}
                <div x-show="screen === 'reports'" x-cloak class="flex flex-col gap-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="f in periodFilters" :key="f">
                            <button @click="period = f" :class="period === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <span class="flex-1"></span>
                        <button @click="exportReport()" class="flex h-8.5 items-center gap-1.75 rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">
                            <iconify-icon icon="solar:file-download-linear" width="15"></iconify-icon>Export <span x-text="periodLabel"></span> summary
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <template x-for="k in kpiCards" :key="k.label">
                            <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="text-[11.5px] font-semibold text-slate-500 dark:text-slate-400" x-text="k.label"></div>
                                <div class="mt-2.25 text-2xl font-bold text-slate-900 dark:text-white" x-text="k.value"></div>
                                <div class="mt-1.25 flex items-center gap-1.5">
                                    <iconify-icon :icon="k.trendIcon" width="13" class="flex-none" :style="'color:' + k.trendColor"></iconify-icon>
                                    <span class="text-[11px] font-semibold" :style="'color:' + k.trendColor" x-text="k.delta"></span>
                                    <span class="text-[11px] text-slate-400" x-text="k.sub"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.2fr_1fr]">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Enrolment by grade level</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="'Officially enrolled learners, ' + periodLabel"></div>
                            </div>
                            <div class="flex h-55 items-end gap-3.5 px-5 py-5">
                                <template x-for="b in enrolBars" :key="b.label">
                                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                                        <span class="text-[11px] font-bold text-slate-900 dark:text-white" x-text="b.value"></span>
                                        <div class="w-full max-w-11 rounded-t-[7px] transition-[height]" :style="'height:' + b.h + '%;background:' + b.color"></div>
                                        <span class="whitespace-nowrap text-[10.5px] font-semibold text-slate-500 dark:text-slate-400" x-text="b.label"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Clearance turnaround by office</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Average days from routing to sign-off</div>
                            </div>
                            <div class="flex flex-col gap-3.25 px-5 py-4.5">
                                <template x-for="t in turnaroundRows" :key="t.label">
                                    <div>
                                        <div class="flex items-baseline justify-between gap-2.5">
                                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-300" x-text="t.label"></span>
                                            <span class="text-[11.5px] font-bold" :style="'color:' + t.color" x-text="t.days"></span>
                                        </div>
                                        <div class="mt-1.5 h-1.75 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700">
                                            <div class="h-full rounded-full" :style="'width:' + t.w + '%;background:' + t.color"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1fr_1.2fr]">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Withdrawal reasons</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Learners who left this school year</div>
                            </div>
                            <div class="flex flex-col gap-3 px-5 py-4.5">
                                <template x-for="w in withdrawalReasons" :key="w.label">
                                    <div class="flex items-center gap-3">
                                        <span class="h-2.5 w-2.5 flex-none rounded-full" :style="'background:' + w.color"></span>
                                        <span class="min-w-0 flex-1 text-xs text-slate-700 dark:text-slate-300" x-text="w.label"></span>
                                        <span class="flex-none text-xs font-bold text-slate-900 dark:text-white" x-text="w.count"></span>
                                        <span class="min-w-9.5 flex-none text-right text-[11px] text-slate-400" x-text="w.pct"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Standard reports</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Generated for DepEd submission and board review</div>
                            </div>
                            <div class="flex flex-col px-5 pb-4 pt-1">
                                <template x-for="r in reportList" :key="r.label">
                                    <div class="flex items-center gap-3 border-b border-[#f8fafc] py-3 last:border-0 dark:border-slate-700">
                                        <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg bg-[#eff6ff]">
                                            <iconify-icon :icon="r.icon" width="15" class="text-mmsc-blue"></iconify-icon>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="r.label"></div>
                                            <div class="text-[11px] text-slate-400" x-text="r.sub"></div>
                                        </div>
                                        <button @click="generateReport(r)" class="h-7.5 flex-none rounded-[7px] border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-mmsc-blue cursor-pointer dark:border-slate-600 dark:bg-slate-900">Generate</button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- PROFILE & SETTINGS --}}
                <div x-show="screen === 'settings'" x-cloak class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[340px_1fr]">
                    <div class="flex flex-col gap-4">
                        <div class="flex flex-col items-center rounded-xl border border-slate-200 bg-white p-5.5 text-center dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex h-18 w-18 items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-2xl font-bold text-white" x-text="profile.ini"></div>
                            <div class="mt-3.25 text-[15px] font-bold text-slate-900 dark:text-white" x-text="profile.name"></div>
                            <div class="mt-0.5 text-xs text-slate-400" x-text="profile.email"></div>
                            <div class="mt-2.75 flex flex-wrap justify-center gap-1.75">
                                <span class="rounded-full bg-[#eff6ff] px-2.75 py-1 text-[11px] font-bold text-mmsc-blue">School Head</span>
                                <span class="rounded-full bg-[#f0fdf4] px-2.75 py-1 text-[11px] font-bold text-[#15803d]">Active</span>
                            </div>
                        </div>
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-3.75 text-[13px] font-semibold text-slate-900 dark:border-slate-700 dark:text-white">Account details</div>
                            <div class="px-5 pb-4 pt-2">
                                <template x-for="f in profileFields" :key="f.label">
                                    <div class="flex items-center justify-between gap-3 border-b border-[#f8fafc] py-2.5 dark:border-slate-700">
                                        <span class="text-[11.5px] text-slate-400" x-text="f.label"></span>
                                        <span class="text-right text-xs font-semibold text-slate-700 dark:text-slate-300" x-text="f.value"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-3.75 text-[13px] font-semibold text-slate-900 dark:border-slate-700 dark:text-white">School-level authority</div>
                            <div class="grid grid-cols-3 gap-3.5 px-5 py-4">
                                <template x-for="r in ruleCards" :key="r.label">
                                    <div>
                                        <div class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400" x-text="r.label"></div>
                                        <div class="mt-0.75 text-sm font-bold text-slate-900 dark:text-white" x-text="r.value"></div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-4">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Notification preferences</div>
                            </div>
                            <div class="px-5 pb-4 pt-2">
                                <template x-for="p in prefList" :key="p.key">
                                    <div class="flex items-center gap-3.5 border-b border-[#f8fafc] py-3.25 last:border-0 dark:border-slate-700">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="p.label"></div>
                                            <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400" x-text="p.sub"></div>
                                        </div>
                                        <button @click="togglePref(p.key)" :class="prefs[p.key] ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Account security</div>
                            </div>
                            <div class="flex flex-wrap gap-2.5 px-5 py-4.5">
                                <button @click="flash('Password change link sent to ' + profile.email)" class="h-9 rounded-lg border border-slate-200 bg-white px-3.75 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">Change password</button>
                                <button @click="flash('Two-factor re-enrolment requested — Admin will approve')" class="h-9 rounded-lg border border-slate-200 bg-white px-3.75 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">Reset two-factor enrolment</button>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>

        {{-- CONFIRM DIALOG --}}
        <div x-show="confirmOpen" x-cloak @click="closeConfirm()" class="fixed inset-0 z-95 flex items-center justify-center bg-slate-900/50 p-8">
            <div @click.stop class="w-full max-w-110 overflow-hidden rounded-2xl bg-white shadow-[0_24px_60px_rgba(0,0,0,.32)] dark:bg-slate-900">
                <div class="flex items-start gap-3.5 px-6 pb-4.5 pt-5.5">
                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-[10px]" :style="'background:' + confirmIconBg">
                        <iconify-icon :icon="confirmIcon" width="20" :style="'color:' + confirmIconFg"></iconify-icon>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-[14.5px] font-bold text-slate-900 dark:text-white" x-text="confirmTitle"></div>
                        <div class="mt-0.75 text-xs font-semibold text-slate-700 dark:text-slate-300" x-text="confirmSubject"></div>
                        <div class="mt-0.25 text-[11.5px] text-slate-400" x-text="confirmMeta"></div>
                    </div>
                </div>
                <div class="px-6 pb-4.5 text-xs leading-relaxed text-slate-600 dark:text-slate-300" x-text="confirmBody"></div>
                <div x-show="confirmNeedsReason" class="px-6 pb-4.5">
                    <div class="mb-2 text-[11.5px] font-bold text-[#b91c1c]">Pending office override — select a reason:</div>
                    <div class="flex flex-col gap-1.5">
                        <template x-for="ro in confirmReasonOptions" :key="ro">
                            <button @click="overrideReason = ro" :class="overrideReason === ro ? 'bg-[#f0fdf4] text-[#15803d] border-[#bbf7d0]' : 'bg-white text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="flex h-9 items-center gap-2 rounded-lg border px-3 text-left text-xs font-semibold cursor-pointer">
                                <iconify-icon :icon="overrideReason === ro ? 'solar:check-circle-bold' : 'solar:record-circle-linear'" width="14" class="flex-none"></iconify-icon><span x-text="ro"></span>
                            </button>
                        </template>
                    </div>
                </div>
                <div class="flex justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-6 py-3.5 dark:border-slate-700 dark:bg-slate-800/40">
                    <button @click="closeConfirm()" class="h-9 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900">Cancel</button>
                    <button @click="commitClearance()" :disabled="confirmBtnDisabled" :style="'background:' + confirmBtnBg + ';opacity:' + (confirmBtnDisabled ? '.5' : '1') + ';cursor:' + (confirmBtnDisabled ? 'not-allowed' : 'pointer')" class="h-9 rounded-lg border-none px-4 text-[12.5px] font-bold text-white" x-text="confirmBtnLabel"></button>
                </div>
            </div>
        </div>

        {{-- TOAST --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 z-90 flex -translate-x-1/2 items-center gap-2.25 rounded-[10px] bg-slate-900 px-5 py-3 text-[12.5px] font-semibold text-white shadow-[0_12px_32px_rgba(15,23,42,.3)]">
            <iconify-icon icon="solar:check-circle-bold" width="16" class="text-emerald-400"></iconify-icon><span x-text="toast"></span>
        </div>
    </div>
</x-layout>
