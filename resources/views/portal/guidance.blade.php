@php
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:widget-5-bold', 'label' => 'Dashboard', 'count' => null],
    ]],
    ['title' => 'Casework', 'items' => [
        ['tab' => 'cases', 'icon' => 'solar:folder-with-files-bold', 'label' => 'Case Records', 'count' => null],
        ['tab' => 'sessions', 'icon' => 'solar:chat-round-line-bold', 'label' => 'Counseling Log', 'count' => null],
    ]],
    ['title' => 'Sign-off', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:verified-check-bold', 'label' => 'Guidance Clearance', 'count' => null],
    ]],
];
@endphp
<x-layout title="Guidance — myMMSC" body-class="font-poppins">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
        <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    </x-slot:head>

    <script>
        function guidancePortalData() {
            const ROSTER = [
                { sid: '2024-0148', name: 'Rafael M. Aguilar', level: 'Grade 7 — St. Francis', svcReq: 8, svcDone: 4, remark: 'Community service in progress' },
                { sid: '2023-0091', name: 'Hannah Mae B. Solis', level: 'Grade 11 — STEM B', svcReq: 0, svcDone: 0, remark: '' },
                { sid: '2025-0512', name: 'Precious Anne R. Lim', level: 'Grade 11 — Aquinas', svcReq: 0, svcDone: 0, remark: '' },
                { sid: '2024-0338', name: 'Kyla Marie D. Santos', level: 'Grade 8 — St. Agnes', svcReq: 4, svcDone: 4, remark: 'Service completed Jul 24' },
                { sid: '2023-0271', name: 'Ezekiel J. Domingo', level: 'Grade 10 — St. Dominic', svcReq: 0, svcDone: 0, remark: 'Awaiting records review sign-off' },
                { sid: '2025-0119', name: 'Lorenzo B. Macaraeg', level: 'Grade 11 — STEM A', svcReq: 0, svcDone: 0, remark: '' },
                { sid: '2022-0407', name: 'Miguel Antonio F. Cruz', level: 'Grade 6 — Sto. Niño', svcReq: 0, svcDone: 0, remark: '' },
                { sid: '2025-0388', name: 'Danica Rose L. Mendoza', level: 'Grade 4 — San Lorenzo', svcReq: 0, svcDone: 0, remark: '' },
            ];

            const SEED_CASES = [
                { no: 'GC-26-0118', sid: '2024-0148', category: 'Attendance', incident: 'Three unexcused absences in the second week of classes', referredBy: 'Mrs. Liwayway Pascual', filed: 'Aug 03, 2026', status: 'Open' },
                { no: 'GC-26-0117', sid: '2023-0271', category: 'Records review', incident: 'Pending records review before guidance sign-off', referredBy: 'Ma. Rosario Cruz', filed: 'Aug 02, 2026', status: 'Open' },
                { no: 'GC-26-0114', sid: '2024-0338', category: 'Conduct', incident: 'Classroom disruption — resolved with parent conference', referredBy: 'Ms. Grace Tolentino', filed: 'Jul 21, 2026', status: 'Resolved' },
                { no: 'GC-26-0111', sid: '2025-0119', category: 'Academic concern', incident: 'Referred for study-habit counseling after Q4 remedial', referredBy: 'Mr. Joel Ramirez', filed: 'Jul 15, 2026', status: 'Resolved' },
                { no: 'GC-26-0109', sid: '2023-0091', category: 'Conduct', incident: 'Tardiness pattern — counselling completed', referredBy: 'Mr. Paolo Diaz', filed: 'Jul 10, 2026', status: 'Resolved' },
            ];

            const SEED_SESSIONS = [
                { sid: '2024-0148', type: 'Discipline conference', date: 'Aug 04, 2026', counselor: 'Ms. Cherry Ilagan', notes: 'Attendance contract signed with guardian; 8 hours of community service assigned.' },
                { sid: '2023-0271', type: 'Routine counseling', date: 'Aug 03, 2026', counselor: 'Ms. Cherry Ilagan', notes: 'Discussed transfer records; awaiting Registrar confirmation before clearance.' },
                { sid: '2024-0338', type: 'Parent conference', date: 'Jul 22, 2026', counselor: 'Ms. Cherry Ilagan', notes: 'Guardian briefed on classroom conduct; service hours completed.' },
                { sid: '2025-0119', type: 'Routine counseling', date: 'Jul 16, 2026', counselor: 'Ms. Cherry Ilagan', notes: 'Study plan agreed for General Mathematics remedial.' },
            ];

            const SES_ICON = {
                'Routine counseling': ['solar:chat-round-line-bold', '#eff6ff', '#0d4c8f'],
                'Discipline conference': ['solar:danger-triangle-bold', '#fff7ed', '#c2410c'],
                'Parent conference': ['solar:users-group-rounded-bold', '#f0fdf4', '#15803d'],
                'Exit interview': ['solar:exit-bold', '#fef3c7', '#a16207'],
            };

            const ST = { Open: ['#fff7ed', '#c2410c'], Resolved: ['#f0fdf4', '#15803d'] };

            const TODAY = 'Aug 07, 2026';

            return {
                screen: 'dashboard', collapsed: true, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
                userMenuOpen: false, query: '',
                caseFilter: 'All', clearanceFilter: 'All',
                cases: SEED_CASES.slice(), sessions: SEED_SESSIONS.slice(),
                clearance: {}, wdCleared: {}, wdInterview: {}, confirm: null, overrideReason: '',
                sesSid: ROSTER[0].sid, sesQuery: '', sesDropdownOpen: false, sesType: 'Routine counseling', sesNotes: '',
                toast: '', toastTimer: null,
                prefs: { notifyAdviser: true, notifyRegistrar: true, notifyParent: false, confidentialMode: true },
                profile: { name: 'Ms. Cherry Ilagan', email: 'guidance@mmsc.edu.ph', ini: 'CI' },
                wdTasks: [
                    { sid: '2024-0148', date: '2026-08-11', reason: 'Transfer to another school', dest: 'ABC Academy, Dasmariñas City' },
                    { sid: '2023-0091', date: '2026-08-06', reason: 'Family relocation', dest: '' },
                ],
                confirmReasonOptions: ['Case Deferred to Next Quarter', 'Service Hours Waived by School Head', 'Special Registrar Exemption'],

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
                    const map = { dashboard: 'Guidance Dashboard', cases: 'Case Records', sessions: 'Counseling Log', clearance: 'Guidance Clearance', settings: 'Profile & Settings' };
                    return map[this.screen] || map.dashboard;
                },
                get pageSubtitle() {
                    const map = {
                        dashboard: 'Case records, counseling sessions, and clearance standing for S.Y. 2026–2027',
                        cases: 'Discipline referrals, records reviews, and their resolution status',
                        sessions: "Session notes filed under each learner's guidance record",
                        clearance: 'Toggle each learner Cleared or Pending for the guidance sign-off',
                        settings: 'Your account details and guidance office preferences',
                    };
                    return map[this.screen] || map.dashboard;
                },

                find(sid) { return ROSTER.find(r => r.sid === sid); },
                nameOf(sid) { return (this.find(sid) || {}).name || sid; },
                levelOf(sid) { return (this.find(sid) || {}).level || ''; },
                lastSession(sid) { const x = this.sessions.filter(y => y.sid === sid)[0]; return x ? x.date : '—'; },
                ini(name) { return name.split(' ').map(w => w[0]).slice(0, 2).join(''); },

                openCasesFor(sid) { return this.cases.filter(c => c.sid === sid && c.status === 'Open').length; },
                serviceOwed(r) { return Math.max(0, r.svcReq - r.svcDone); },
                blockers(r) { return this.openCasesFor(r.sid) + (this.serviceOwed(r) > 0 ? 1 : 0); },
                isCleared(r) {
                    const manual = this.clearance[r.sid];
                    if (manual) return manual === 'Cleared';
                    return this.blockers(r) === 0;
                },

                toggleClearance(r) {
                    const cleared = this.isCleared(r);
                    if (!cleared && this.blockers(r) > 0) {
                        this.flash('Cannot clear ' + r.name.split(' ')[0] + ' — open guidance requirement');
                        return;
                    }
                    this.confirm = { kind: cleared ? 'revert' : 'clear', sid: r.sid };
                    this.overrideReason = '';
                },
                commitClearance() {
                    if (!this.confirm) return;
                    if (this.confirm.kind === 'bulk') {
                        const targets = ROSTER.filter(r => !this.isCleared(r) && this.blockers(r) === 0);
                        targets.forEach(r => { this.clearance[r.sid] = 'Cleared'; });
                        this.confirm = null;
                        this.flash(targets.length + ' learners cleared — Registrar notified');
                        return;
                    }
                    const r = ROSTER.find(x => x.sid === this.confirm.sid);
                    const to = this.confirm.kind === 'revert' ? 'Pending' : 'Cleared';
                    if (to === 'Cleared' && this.blockers(r) > 0 && !this.overrideReason) return;
                    this.clearance[r.sid] = to;
                    this.flash(r.name + ' marked ' + to + (this.overrideReason ? ' (override: ' + this.overrideReason + ')' : '') + ' — Registrar notified');
                    this.confirm = null; this.overrideReason = '';
                },

                get enriched() { return ROSTER.map(r => ({ r, open: this.openCasesFor(r.sid), owed: this.serviceOwed(r), cleared: this.isCleared(r) })); },
                get pendingCount() { return this.enriched.filter(e => !e.cleared).length; },
                get clearedCount() { return this.enriched.length - this.pendingCount; },
                get openCases() { return this.cases.filter(c => c.status === 'Open'); },

                matches(sid) {
                    const q = this.query.trim().toLowerCase();
                    return !q || this.nameOf(sid).toLowerCase().includes(q) || sid.toLowerCase().includes(q) || this.levelOf(sid).toLowerCase().includes(q);
                },

                get navGroupsCounts() {
                    return { cases: this.openCases.length, clearance: this.pendingCount };
                },

                get stats() {
                    return [
                        { label: 'Open cases', value: String(this.openCases.length), sub: 'Awaiting resolution', icon: 'solar:folder-with-files-bold', tileBg: '#fff7ed', tileFg: '#c2410c' },
                        { label: 'Sessions logged', value: String(this.sessions.length), sub: 'This quarter', icon: 'solar:chat-round-line-bold', tileBg: '#eff6ff', tileFg: '#0d4c8f' },
                        { label: 'Pending clearance', value: String(this.pendingCount), sub: 'Awaiting guidance sign-off', icon: 'solar:hourglass-line-bold', tileBg: '#fffbeb', tileFg: '#a16207' },
                        { label: 'Exit interviews due', value: String(this.wdTasks.filter(w => !this.wdInterview[w.sid]).length), sub: 'Routed by the Registrar', icon: 'solar:exit-bold', tileBg: '#fef2f2', tileFg: '#b91c1c' },
                    ];
                },

                get openCaseRows() {
                    return this.openCases.map(c => ({ no: c.no, student: this.nameOf(c.sid), category: c.category, filed: c.filed, status: c.status, stBg: ST[c.status][0], stFg: ST[c.status][1] }));
                },
                get serviceRows() {
                    return this.enriched.filter(e => e.owed > 0).map(e => ({ ini: this.ini(e.r.name), name: e.r.name, level: e.r.level, hours: e.owed + ' hrs left', sid: e.r.sid }));
                },
                openServiceRow(sid) { this.screen = 'clearance'; this.query = this.nameOf(sid); },

                get progressCards() {
                    return [
                        { label: 'Quarterly Clearance', sub: this.clearedCount + ' cleared · ' + this.pendingCount + ' pending', pct: Math.round(this.clearedCount / this.enriched.length * 100), color: '#0d4c8f' },
                        { label: 'Withdrawal Sign-offs', sub: this.wdTasks.filter(w => this.wdCleared[w.sid]).length + ' of ' + this.wdTasks.length + ' signed off', pct: this.wdTasks.length ? Math.round(this.wdTasks.filter(w => this.wdCleared[w.sid]).length / this.wdTasks.length * 100) : 0, color: '#c2410c' },
                    ];
                },

                get caseVisible() {
                    return this.cases.filter(c => {
                        if (!this.matches(c.sid)) return false;
                        if (this.caseFilter === 'Open') return c.status === 'Open';
                        if (this.caseFilter === 'Resolved') return c.status === 'Resolved';
                        return true;
                    });
                },
                get caseCountLabel() { return this.caseVisible.length + ' of ' + this.cases.length + ' cases'; },
                get caseRows() {
                    return this.caseVisible.map(c => {
                        const open = c.status === 'Open';
                        return {
                            no: c.no, filed: c.filed, student: this.nameOf(c.sid), level: this.levelOf(c.sid),
                            category: c.category, incident: c.incident, referredBy: c.referredBy,
                            status: c.status, stBg: ST[c.status][0], stFg: ST[c.status][1],
                            btnLabel: open ? 'Resolve' : 'Reopen',
                            btnBg: open ? '#0d4c8f' : '#fff', btnFg: open ? '#fff' : '#475569', btnBorder: open ? '#0d4c8f' : '#e2e8f0',
                        };
                    });
                },
                toggleCase(no) {
                    const c = this.cases.find(x => x.no === no);
                    const open = c.status === 'Open';
                    c.status = open ? 'Resolved' : 'Open';
                    this.flash(no + (open ? ' resolved' : ' reopened') + ' — ' + this.nameOf(c.sid).split(' ')[0]);
                },

                get sesTarget() { return this.find(this.sesSid) || ROSTER[0]; },
                get sesInputValue() { return this.sesDropdownOpen ? this.sesQuery : (this.sesTarget.name + ' · ' + this.sesTarget.level); },
                get sesStudentOptions() {
                    const sq = (this.sesQuery || '').trim().toLowerCase();
                    return ROSTER.filter(r => !sq || r.name.toLowerCase().includes(sq) || r.sid.toLowerCase().includes(sq)).map(r => ({ sid: r.sid, label: r.name + ' · ' + r.level }));
                },
                get sesNoMatch() { return !this.sesStudentOptions.length; },
                pickSesStudent(sid) { this.sesSid = sid; this.sesQuery = ''; this.sesDropdownOpen = false; },
                get sesTargetBreakdown() {
                    const t = this.sesTarget;
                    return [
                        { label: 'Open cases', value: String(this.openCasesFor(t.sid)), color: this.openCasesFor(t.sid) > 0 ? '#b91c1c' : '#15803d' },
                        { label: 'Community service', value: t.svcReq ? t.svcDone + ' / ' + t.svcReq + ' hrs' : 'Not required', color: this.serviceOwed(t) > 0 ? '#c2410c' : '#15803d' },
                        { label: 'Guidance clearance', value: this.isCleared(t) ? 'Cleared' : 'Pending', color: this.isCleared(t) ? '#15803d' : '#a16207' },
                    ];
                },
                get logBtnBg() { return this.sesNotes.trim() ? '#0d4c8f' : '#94a3b8'; },
                get logBtnCursor() { return this.sesNotes.trim() ? 'pointer' : 'not-allowed'; },
                logSession() {
                    if (!this.sesNotes.trim()) return;
                    const t = this.sesTarget;
                    const entry = { sid: t.sid, type: this.sesType, date: TODAY, counselor: 'Ms. Cherry Ilagan', notes: this.sesNotes.trim() };
                    this.sessions.unshift(entry);
                    if (this.sesType === 'Exit interview') this.wdInterview[t.sid] = true;
                    this.sesNotes = '';
                    this.flash(this.sesType + ' logged for ' + t.name.split(' ')[0]);
                },
                get sesHistory() {
                    return this.sessions.filter(x => x.sid === this.sesTarget.sid).map(x => {
                        const ic = SES_ICON[x.type] || SES_ICON['Routine counseling'];
                        return { type: x.type, date: x.date, counselor: x.counselor, notes: x.notes, icon: ic[0], iconBg: ic[1], iconFg: ic[2] };
                    });
                },
                get noSesHistory() { return !this.sesHistory.length; },

                get wdQueueLabel() { return this.wdTasks.filter(w => !this.wdCleared[w.sid]).length + ' awaiting guidance sign-off'; },
                get wdQueueEmpty() { return !this.wdTasks.length; },
                get wdQueue() {
                    return this.wdTasks.map(w => {
                        const r = this.find(w.sid);
                        if (!r) return null;
                        const done = !!this.wdInterview[w.sid];
                        const on = !!this.wdCleared[w.sid];
                        const blocked = !on && !done;
                        return {
                            sid: r.sid, name: r.name, level: r.level,
                            date: new Date(w.date).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }),
                            reason: w.reason, destSuffix: w.dest ? ' → ' + w.dest : '',
                            interviewDone: done,
                            interviewLabel: done ? 'Conducted & logged' : 'Not yet conducted',
                            interviewFg: done ? '#15803d' : '#b91c1c',
                            on, blocked,
                            btnLabel: on ? 'Cleared' : (blocked ? 'Interview due' : 'Sign off'),
                            btnIcon: on ? 'solar:check-read-bold' : (blocked ? 'solar:lock-keyhole-minimalistic-bold' : 'solar:verified-check-bold'),
                            btnBg: on ? '#f0fdf4' : (blocked ? '#f1f5f9' : '#0d4c8f'),
                            btnFg: on ? '#15803d' : (blocked ? '#94a3b8' : '#fff'),
                            btnBorder: on ? '#bbf7d0' : (blocked ? '#e2e8f0' : '#0d4c8f'),
                            btnCursor: blocked ? 'not-allowed' : 'pointer',
                            btnTitle: blocked ? 'Conduct and log the exit interview first' : (on ? 'Revert guidance sign-off' : 'Sign off guidance clearance for this withdrawal'),
                            dashTag: on ? 'CLEARED' : (blocked ? 'INTERVIEW DUE' : 'AWAITING SIGN-OFF'),
                            tagFg: on ? '#15803d' : (blocked ? '#b91c1c' : '#a16207'),
                        };
                    }).filter(Boolean);
                },
                logInterview(sid) {
                    const r = this.find(sid);
                    this.wdInterview[sid] = true;
                    this.sessions.unshift({ sid, type: 'Exit interview', date: TODAY, counselor: 'Ms. Cherry Ilagan', notes: 'Exit interview conducted for withdrawal.' });
                    this.flash('Exit interview logged for ' + r.name.split(' ')[0]);
                },
                toggleWithdrawal(w) {
                    if (w.blocked) { this.flash('Exit interview must be conducted and logged first'); return; }
                    this.wdCleared[w.sid] = !this.wdCleared[w.sid];
                    const r = this.find(w.sid);
                    this.flash(r.name + (w.on ? ' withdrawal clearance reverted' : ' cleared for withdrawal — Registrar notified'));
                },

                get eligibleCount() { return this.enriched.filter(e => !e.cleared && this.blockers(e.r) === 0).length; },
                clearAllEligible() {
                    if (!this.eligibleCount) { this.flash('No eligible learners left to clear'); return; }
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
                        const cleared = e.cleared;
                        const blocked = !cleared && this.blockers(e.r) > 0;
                        return {
                            sid: e.r.sid, name: e.r.name, level: e.r.level,
                            openCases: e.open, caseColor: e.open > 0 ? '#b91c1c' : '#15803d',
                            hours: e.r.svcReq ? e.r.svcDone + ' / ' + e.r.svcReq : '—',
                            hoursColor: e.owed > 0 ? '#c2410c' : '#64748b',
                            lastSession: this.lastSession(e.r.sid),
                            remark: e.r.remark || (e.open > 0 ? 'Open case pending resolution' : ''),
                            tgLabel: cleared ? 'Cleared' : (blocked ? 'Requirement due' : 'Sign off'),
                            tgIcon: cleared ? 'solar:check-read-bold' : (blocked ? 'solar:lock-keyhole-minimalistic-bold' : 'solar:verified-check-bold'),
                            tgBg: cleared ? '#f0fdf4' : (blocked ? '#f1f5f9' : '#0d4c8f'),
                            tgFg: cleared ? '#15803d' : (blocked ? '#94a3b8' : '#fff'),
                            tgBorder: cleared ? '#bbf7d0' : (blocked ? '#e2e8f0' : '#0d4c8f'),
                            toggleTitle: cleared ? 'Revert guidance sign-off' : (blocked ? 'Open requirement — override available' : 'Sign off guidance clearance'),
                        };
                    });
                },

                get confirmOpen() { return !!this.confirm; },
                closeConfirm() { this.confirm = null; },
                get confirmSubjectRow() { return this.confirm && this.confirm.sid ? ROSTER.find(x => x.sid === this.confirm.sid) : null; },
                get confirmTitle() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') return 'Clear all eligible learners?';
                    return this.confirm.kind === 'revert' ? 'Revert this clearance to Pending?' : 'Issue guidance clearance?';
                },
                get confirmBody() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') {
                        return this.eligibleCount + ' learners with no open case and no outstanding service hours will be signed off at once. Each sign-off is logged and released to the Registrar immediately.';
                    }
                    const r = this.confirmSubjectRow || {};
                    if (this.confirm.kind === 'revert') return 'Reverting ' + r.name + ' to Pending will block document release until the guidance sign-off is issued again. The reversal is logged.';
                    return 'This confirms ' + r.name + ' has no open discipline case and has completed any required community service. The Registrar and the parent portal see the cleared status right away.';
                },
                get confirmSubject() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') return 'Bulk guidance sign-off';
                    const r = this.confirmSubjectRow || {};
                    return r.name + ' · ' + r.sid;
                },
                get confirmMeta() {
                    if (!this.confirm || this.confirm.kind === 'bulk') return 'Ms. Cherry Ilagan · Guidance Office';
                    const r = this.confirmSubjectRow || {};
                    return r.level + ' · ' + this.openCasesFor(r.sid) + ' open case(s) · ' + this.serviceOwed(r) + ' hrs owed';
                },
                get confirmIcon() { return this.confirm && this.confirm.kind === 'revert' ? 'solar:undo-left-round-bold' : 'solar:verified-check-bold'; },
                get confirmIconBg() { return this.confirm && this.confirm.kind === 'revert' ? '#fffbeb' : '#f0fdf4'; },
                get confirmIconFg() { return this.confirm && this.confirm.kind === 'revert' ? '#a16207' : '#15803d'; },
                get confirmBtnLabel() { return this.confirm && this.confirm.kind === 'revert' ? 'Revert to Pending' : 'Confirm clearance'; },
                get confirmBtnBg() { return this.confirm && this.confirm.kind === 'revert' ? '#a16207' : '#15803d'; },
                get confirmNeedsReason() {
                    if (!this.confirm || this.confirm.kind !== 'clear') return false;
                    const r = this.confirmSubjectRow;
                    return !!(r && this.blockers(r) > 0);
                },
                get confirmBtnDisabled() { return this.confirmNeedsReason && !this.overrideReason; },

                togglePref(key) { this.prefs[key] = !this.prefs[key]; },
            };
        }
    </script>

    <div x-data="guidancePortalData()" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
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
                        <span class="text-[11px] font-semibold text-[#2080C2] dark:text-mmsc-sky">Guidance</span>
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
                        <input x-model="query" placeholder="Search name, student no.." class="h-full w-full rounded-lg border border-white/22 bg-white/10 pl-8.5 pr-3 text-[12.5px] text-white placeholder:text-blue-200 outline-none">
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
                                <div class="text-[11px] text-slate-400" x-text="profile.email + ' · Guidance Office'"></div>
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
                        <template x-for="s in stats" :key="s.label">
                            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-700 dark:bg-slate-800">
                                <div class="mb-3 flex items-center justify-between gap-2.5">
                                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg" :style="'background:' + s.tileBg">
                                        <iconify-icon :icon="s.icon" width="21" :style="'color:' + s.tileFg"></iconify-icon>
                                    </div>
                                    <h3 class="m-0 text-[27px] font-bold leading-none tracking-tight text-slate-900 dark:text-white" x-text="s.value"></h3>
                                </div>
                                <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-200" x-text="s.label"></p>
                                <p class="m-0 mt-0.5 text-[11.5px] text-slate-400" x-text="s.sub"></p>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.35fr_1fr]">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div>
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Open case records</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Discipline referrals and pending records reviews</div>
                                </div>
                                <button @click="go('cases')" class="flex h-8.25 flex-none items-center gap-1.5 rounded-lg border-none bg-mmsc-blue px-3.25 text-xs font-semibold text-white cursor-pointer">
                                    <iconify-icon icon="solar:folder-with-files-bold" width="14"></iconify-icon>Open case records
                                </button>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-190 border-collapse text-[12.5px]">
                                    <thead>
                                        <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                            <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Case no.</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Student</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Category</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Filed</th>
                                            <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="c in openCaseRows" :key="c.no">
                                            <tr class="border-t border-slate-100 dark:border-slate-700">
                                                <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white" x-text="c.no"></td>
                                                <td class="px-3 py-3 text-slate-700 dark:text-slate-200" x-text="c.student"></td>
                                                <td class="px-3 py-3 text-slate-500" x-text="c.category"></td>
                                                <td class="px-3 py-3 text-slate-500" x-text="c.filed"></td>
                                                <td class="px-5 py-3">
                                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + c.stBg + ';color:' + c.stFg" x-text="c.status"></span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                                <div x-show="!openCaseRows.length" x-cloak class="px-5 py-6.5 text-center text-xs text-slate-400">No open cases</div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4">
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Community service outstanding</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Guidance sign-off stays on hold until hours are completed</div>
                                </div>
                                <div class="flex flex-col px-5 pb-4 pt-1">
                                    <template x-for="b in serviceRows" :key="b.sid">
                                        <button @click="openServiceRow(b.sid)" class="flex w-full items-center gap-3 border-b border-[#f8fafc] py-2.75 text-left last:border-0 dark:border-slate-700" style="background:transparent;border-left:none;border-right:none;border-top:none;cursor:pointer">
                                            <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-[#fff7ed] text-[11px] font-bold text-[#c2410c]" x-text="b.ini"></div>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="b.name"></div>
                                                <div class="text-[11px] text-slate-400" x-text="b.level"></div>
                                            </div>
                                            <div class="flex-none text-[12.5px] font-bold text-[#c2410c]" x-text="b.hours"></div>
                                        </button>
                                    </template>
                                    <div x-show="!serviceRows.length" x-cloak class="py-4 text-center text-xs text-slate-400">All required hours completed</div>
                                </div>
                            </div>

                            <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-[#fff7ed]">
                                <div class="flex items-center gap-2.5 border-b border-[#fed7aa] px-5 py-4">
                                    <iconify-icon icon="solar:forbidden-circle-bold" width="17" class="flex-none text-[#c2410c]"></iconify-icon>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[13.5px] font-semibold text-[#9a3412]">Exit Interview Tasks</div>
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
                                            <div class="flex-none text-[10.5px] font-bold" :style="'color:' + w.tagFg" x-text="w.dashTag"></div>
                                        </div>
                                    </template>
                                    <div x-show="wdQueueEmpty" x-cloak class="py-4.5 text-center text-xs text-[#a16207]">No withdrawal tasks routed to Guidance.</div>
                                    <button @click="go('clearance')" class="mt-3 flex h-8.5 items-center justify-center gap-1.75 rounded-lg border border-[#fdba74] bg-white text-xs font-semibold text-[#c2410c] cursor-pointer">
                                        <iconify-icon icon="solar:arrow-right-linear" width="14"></iconify-icon>Open Guidance Clearance
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <template x-for="p in progressCards" :key="p.label">
                            <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="flex items-baseline justify-between gap-2.5">
                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-white" x-text="p.label"></div>
                                    <div class="text-xs font-bold" :style="'color:' + p.color" x-text="p.pct + '%'"></div>
                                </div>
                                <div class="mb-3 mt-0.75 text-[11.5px] text-slate-400" x-text="p.sub"></div>
                                <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700">
                                    <div class="h-full rounded-full transition-[width]" :style="'width:' + p.pct + '%;background:' + p.color"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- CASE RECORDS --}}
                <div x-show="screen === 'cases'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex h-8.5 min-w-60 max-w-85 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search name or student no.." class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-200">
                        </div>
                        <template x-for="f in ['All', 'Open', 'Resolved']" :key="f">
                            <button @click="caseFilter = f" :class="caseFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400" x-text="caseCountLabel"></span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-225 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Case no.</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Student</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Category</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Incident</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Referred by</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Status</th>
                                        <th class="px-5 py-2.75"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="c in caseRows" :key="c.no">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white" x-text="c.no"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="c.filed"></div>
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white" x-text="c.student"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="c.level"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="c.category"></td>
                                            <td class="max-w-65 px-3 py-3 text-slate-500" x-text="c.incident"></td>
                                            <td class="px-3 py-3 text-slate-500" x-text="c.referredBy"></td>
                                            <td class="px-3 py-3">
                                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11.5px] font-bold" :style="'background:' + c.stBg + ';color:' + c.stFg">
                                                    <span class="h-1.5 w-1.5 rounded-full" :style="'background:' + c.stFg"></span><span x-text="c.status"></span>
                                                </span>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <button @click="toggleCase(c.no)" class="h-7.5 rounded-lg border px-3 text-[11.5px] font-semibold cursor-pointer" :style="'border-color:' + c.btnBorder + ';background:' + c.btnBg + ';color:' + c.btnFg" x-text="c.btnLabel"></button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div x-show="!caseRows.length" x-cloak class="px-5 py-9 text-center text-[12.5px] text-slate-400">No cases match this filter</div>
                    </div>
                </div>

                {{-- COUNSELING LOG --}}
                <div x-show="screen === 'sessions'" x-cloak class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[400px_1fr]">
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Log a counseling session</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Routine, referral, or exit interview — filed under the learner's record</div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4.5">
                            <div class="relative flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Student</span>
                                <div class="relative">
                                    <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                    <input
                                        x-model="sesQuery"
                                        @focus="sesDropdownOpen = true"
                                        @blur="setTimeout(() => sesDropdownOpen = false, 150)"
                                        :placeholder="sesTarget.name + ' · ' + sesTarget.level"
                                        class="h-9.5 w-full rounded-lg border border-slate-200 bg-[#f8fafc] pl-8 pr-7.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"
                                    >
                                    <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="pointer-events-none absolute right-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                </div>
                                <div x-show="sesDropdownOpen" x-cloak class="absolute top-full z-20 mt-1 max-h-50 w-full overflow-y-auto rounded-[9px] border border-slate-200 bg-white p-1.25 shadow-[0_12px_28px_-6px_rgba(15,23,42,.18)] dark:border-slate-600 dark:bg-slate-800">
                                    <template x-for="o in sesStudentOptions" :key="o.sid">
                                        <button @mousedown.prevent="pickSesStudent(o.sid)" class="block w-full rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] text-slate-800 cursor-pointer hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-700" x-text="o.label"></button>
                                    </template>
                                    <div x-show="sesNoMatch" class="px-2.5 py-2.25 text-[11.5px] text-slate-400">No student matches that search</div>
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5 rounded-[9px] border border-[#eef2f7] bg-[#f8fafc] px-3.5 py-3 dark:border-slate-700 dark:bg-slate-900">
                                <template x-for="b in sesTargetBreakdown" :key="b.label">
                                    <div class="flex items-center justify-between text-[11.5px]">
                                        <span class="text-slate-500 dark:text-slate-400" x-text="b.label"></span>
                                        <span class="font-bold" :style="'color:' + b.color" x-text="b.value"></span>
                                    </div>
                                </template>
                            </div>
                            <label class="flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Session type</span>
                                <select x-model="sesType" class="h-9.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                    <option value="Routine counseling">Routine counseling</option>
                                    <option value="Discipline conference">Discipline conference</option>
                                    <option value="Parent conference">Parent conference</option>
                                    <option value="Exit interview">Exit interview</option>
                                </select>
                            </label>
                            <label class="flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Notes</span>
                                <textarea x-model="sesNotes" rows="4" placeholder="Summary of the session and agreed next steps" class="w-full resize-y rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 py-2.25 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                            </label>
                            <button @click="logSession()" :style="'background:' + logBtnBg + ';cursor:' + logBtnCursor" class="flex h-10 items-center justify-center gap-2 rounded-[9px] border-none text-[12.5px] font-bold text-white">
                                <iconify-icon icon="solar:check-circle-bold" width="15"></iconify-icon>Log session
                            </button>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white" x-text="sesTarget.name"></div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="sesTarget.level"></div>
                        </div>
                        <div class="flex flex-col px-5 pb-4 pt-1">
                            <template x-for="(h, i) in sesHistory" :key="i">
                                <div class="flex items-start gap-3 border-b border-[#f8fafc] py-3 last:border-0 dark:border-slate-700">
                                    <div class="flex h-7 w-7 flex-none items-center justify-center rounded-lg" :style="'background:' + h.iconBg">
                                        <iconify-icon :icon="h.icon" width="14" :style="'color:' + h.iconFg"></iconify-icon>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-semibold text-slate-900 dark:text-white" x-text="h.type"></div>
                                        <div class="mt-0.25 text-[11px] text-slate-400" x-text="h.date + ' · ' + h.counselor"></div>
                                        <div class="mt-1 text-[11.5px] leading-relaxed text-slate-500 dark:text-slate-400" x-text="h.notes"></div>
                                    </div>
                                </div>
                            </template>
                            <div x-show="noSesHistory" x-cloak class="py-5 text-center text-xs text-slate-400">No sessions logged yet</div>
                        </div>
                    </div>
                </div>

                {{-- GUIDANCE CLEARANCE --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:verified-check-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">Guidance sign-off is one of seven department clearances — Accounting, Registrar, Canteen, Guidance, Librarian, School Head and the Class Adviser — the Registrar needs before releasing report cards or a Certificate of Enrolment each quarter. Toggle a student to <strong>Cleared</strong> once every discipline case is closed and required community service hours are completed.</div>
                        <button @click="clearAllEligible()" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg border-none bg-mmsc-blue px-3.5 text-xs font-semibold text-white cursor-pointer">
                            <iconify-icon icon="solar:check-read-bold" width="15"></iconify-icon>Clear all eligible (<span x-text="eligibleCount"></span>)
                        </button>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-[#fff7ed]">
                        <div class="flex flex-wrap items-center gap-3 border-b border-[#fed7aa] px-5 py-3.75">
                            <iconify-icon icon="solar:forbidden-circle-bold" width="19" class="flex-none text-[#c2410c]"></iconify-icon>
                            <div class="min-w-60 flex-1">
                                <div class="text-[13px] font-bold text-[#9a3412]">Withdrawal Clearance Tasks — Exit Interview</div>
                                <div class="mt-0.5 text-[11.5px] leading-relaxed text-[#a16207]">Routed by the Registrar when a learner withdraws. Guidance is one of five offices — Librarian, Canteen, Guidance, Accounting, School Head — that must sign off before the withdrawal finalizes. The exit interview must be conducted and logged before Guidance can sign off.</div>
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
                                    <div class="min-w-42.5 flex-none text-right">
                                        <div class="text-[10px] font-bold uppercase tracking-[.05em] text-slate-400">Exit interview</div>
                                        <div class="mt-0.5 text-[12.5px] font-bold" :style="'color:' + w.interviewFg" x-text="w.interviewLabel"></div>
                                    </div>
                                    <button x-show="!w.interviewDone" x-cloak @click="logInterview(w.sid)" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg border border-slate-200 bg-white px-3.25 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                        <iconify-icon icon="solar:chat-round-line-linear" width="14"></iconify-icon>Log interview
                                    </button>
                                    <button @click="toggleWithdrawal(w)" :title="w.btnTitle" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg px-3.5 text-xs font-semibold" :style="'border:1px solid ' + w.btnBorder + ';background:' + w.btnBg + ';color:' + w.btnFg + ';cursor:' + w.btnCursor">
                                        <iconify-icon :icon="w.btnIcon" width="14"></iconify-icon><span x-text="w.btnLabel"></span>
                                    </button>
                                </div>
                            </template>
                            <div x-show="wdQueueEmpty" x-cloak class="bg-white px-5 py-6.5 text-center text-[12.5px] text-slate-400">No withdrawal clearance tasks routed to Guidance.</div>
                        </div>
                        <div class="flex items-start gap-2.25 bg-[#fffbeb] px-5 py-2.75">
                            <iconify-icon icon="solar:info-circle-linear" width="14" class="mt-0.5 flex-none text-[#a16207]"></iconify-icon>
                            <div class="text-[10.5px] leading-relaxed text-[#a16207]">Exit interviews are filed under the learner's guidance record and released to the Registrar with the sign-off. Overrides require a documented reason and are visible to the School Head.</div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="f in ['All', 'Pending', 'Cleared']" :key="f">
                            <button @click="clearanceFilter = f" :class="clearanceFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <div class="flex h-8.5 min-w-65 max-w-90 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search name, student no., or level" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-200">
                        </div>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400" x-text="clearedCount + ' cleared · ' + pendingCount + ' pending'"></span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-205 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Student</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Open cases</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Service hours</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Last session</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Remarks</th>
                                        <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Guidance sign-off</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="c in clearanceRows" :key="c.sid">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white" x-text="c.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="c.sid + ' · ' + c.level"></div>
                                            </td>
                                            <td class="px-3 py-3 text-right font-bold" :style="'color:' + c.caseColor" x-text="c.openCases"></td>
                                            <td class="px-3 py-3 text-right font-semibold" :style="'color:' + c.hoursColor" x-text="c.hours"></td>
                                            <td class="px-3 py-3 text-slate-500" x-text="c.lastSession"></td>
                                            <td class="max-w-57.5 px-3 py-3 text-[11.5px] text-slate-400" x-text="c.remark"></td>
                                            <td class="px-5 py-3 text-right">
                                                <button @click="toggleClearance(clearanceVisible.find(e => e.r.sid === c.sid).r)" :title="c.toggleTitle" class="inline-flex h-8 min-w-33 items-center justify-center gap-1.75 rounded-full px-3.25 text-[11.5px] font-bold cursor-pointer" :style="'border:1px solid ' + c.tgBorder + ';background:' + c.tgBg + ';color:' + c.tgFg">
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

                {{-- SETTINGS --}}
                <div x-show="screen === 'settings'" x-cloak class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[340px_1fr]">
                    <div class="flex flex-col gap-4">
                        <div class="flex flex-col items-center rounded-xl border border-slate-200 bg-white p-5.5 text-center dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex h-18 w-18 items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-2xl font-bold text-white" x-text="profile.ini"></div>
                            <div class="mt-3.25 text-[15px] font-bold text-slate-900 dark:text-white" x-text="profile.name"></div>
                            <div class="mt-0.5 text-xs text-slate-400" x-text="profile.email"></div>
                            <div class="mt-2.75 flex flex-wrap justify-center gap-1.75">
                                <span class="rounded-full bg-[#fef3c7] px-2.75 py-1 text-[11px] font-bold text-[#a16207]">Guidance Counselor</span>
                                <span class="rounded-full bg-[#f0fdf4] px-2.75 py-1 text-[11px] font-bold text-[#15803d]">Active</span>
                            </div>
                        </div>
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-3.75 text-[13px] font-semibold text-slate-900 dark:border-slate-700 dark:text-white">Account details</div>
                            <div class="px-5 pb-4 pt-2">
                                <template x-for="f in [
                                    { label: 'Employee no.', value: 'MMSC-EMP-0122' },
                                    { label: 'Office', value: 'Guidance Office' },
                                    { label: 'Role', value: 'Guidance Counselor' },
                                    { label: 'Reports to', value: 'Dr. Ramon B. Aquino' },
                                    { label: 'Contact', value: '0917 448 2290' },
                                    { label: 'Last sign-in', value: 'Today, 7:15 AM' },
                                ]" :key="f.label">
                                    <div class="flex items-center justify-between gap-3 border-b border-[#f8fafc] py-2.5 dark:border-slate-700">
                                        <span class="text-[11.5px] text-slate-400" x-text="f.label"></span>
                                        <span class="text-right text-xs font-semibold text-slate-700 dark:text-slate-300" x-text="f.value"></span>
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
                                <div class="flex items-center gap-3.5 border-b border-[#f8fafc] py-3.25 dark:border-slate-700">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Notify class adviser on case updates</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Sends a summary when a case is opened or resolved</div>
                                    </div>
                                    <button @click="togglePref('notifyAdviser')" :class="prefs.notifyAdviser ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                                <div class="flex items-center gap-3.5 border-b border-[#f8fafc] py-3.25 dark:border-slate-700">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Notify Registrar on clearance change</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Alerts records when a learner is cleared or reverted</div>
                                    </div>
                                    <button @click="togglePref('notifyRegistrar')" :class="prefs.notifyRegistrar ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                                <div class="flex items-center gap-3.5 border-b border-[#f8fafc] py-3.25 dark:border-slate-700">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Notify parent on session logged</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Pushes a short notice to the Parent Portal</div>
                                    </div>
                                    <button @click="togglePref('notifyParent')" :class="prefs.notifyParent ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                                <div class="flex items-center gap-3.5 py-3.25">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Confidential notes by default</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Session notes stay visible to Guidance and the School Head only</div>
                                    </div>
                                    <button @click="togglePref('confidentialMode')" :class="prefs.confidentialMode ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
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
                    <div class="mb-2 text-[11.5px] font-bold text-[#b91c1c]">Open requirement override — select a reason:</div>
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
