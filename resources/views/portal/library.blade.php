@php
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:widget-5-bold', 'label' => 'Dashboard', 'count' => null],
    ]],
    ['title' => 'Circulation', 'items' => [
        ['tab' => 'loans', 'icon' => 'solar:book-2-bold', 'label' => 'Circulation Records', 'count' => null],
        ['tab' => 'desk', 'icon' => 'solar:card-recive-bold', 'label' => 'Circulation Desk', 'count' => null],
    ]],
    ['title' => 'Sign-off', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:verified-check-bold', 'label' => 'Library Clearance', 'count' => null],
    ]],
];
@endphp
<x-layout title="Library — myMMSC" body-class="font-poppins">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
        <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    </x-slot:head>

    <script>
        function libraryPortalData() {
            const ROSTER = [
                { sid: '2024-0148', name: 'Rafael M. Aguilar', level: 'Grade 7 — St. Francis', remark: '' },
                { sid: '2023-0091', name: 'Hannah Mae B. Solis', level: 'Grade 11 — STEM B', remark: 'Fine unsettled from Q4 loan' },
                { sid: '2025-0512', name: 'Precious Anne R. Lim', level: 'Grade 11 — Aquinas', remark: '' },
                { sid: '2024-0338', name: 'Kyla Marie D. Santos', level: 'Grade 8 — St. Agnes', remark: '1 unreturned book' },
                { sid: '2023-0271', name: 'Ezekiel J. Domingo', level: 'Grade 10 — St. Dominic', remark: '' },
                { sid: '2025-0119', name: 'Lorenzo B. Macaraeg', level: 'Grade 11 — STEM A', remark: '' },
                { sid: '2022-0407', name: 'Miguel Antonio F. Cruz', level: 'Grade 6 — Sto. Niño', remark: '' },
                { sid: '2025-0388', name: 'Danica Rose L. Mendoza', level: 'Grade 4 — San Lorenzo', remark: '' },
            ];

            const CATALOG = [
                { acc: 'MMSC-04412', title: 'Noli Me Tangere — José Rizal' },
                { acc: 'MMSC-04518', title: 'El Filibusterismo — José Rizal' },
                { acc: 'MMSC-05120', title: 'General Mathematics (Grade 11)' },
                { acc: 'MMSC-05233', title: 'Earth and Life Science' },
                { acc: 'MMSC-06011', title: 'Philippine History and Government' },
                { acc: 'MMSC-06344', title: 'Florante at Laura — Francisco Balagtas' },
            ];

            const SEED_LOANS = [
                { id: 'L-1188', sid: '2024-0338', acc: 'MMSC-04412', title: 'Noli Me Tangere — José Rizal', borrowed: '2026-07-14', due: '2026-07-21', returned: false, finePaid: false },
                { id: 'L-1191', sid: '2023-0091', acc: 'MMSC-05233', title: 'Earth and Life Science', borrowed: '2026-07-16', due: '2026-07-23', returned: true, finePaid: false, fineFixed: 30 },
                { id: 'L-1204', sid: '2025-0119', acc: 'MMSC-05120', title: 'General Mathematics (Grade 11)', borrowed: '2026-08-03', due: '2026-08-10', returned: false, finePaid: true },
                { id: 'L-1206', sid: '2023-0271', acc: 'MMSC-06011', title: 'Philippine History and Government', borrowed: '2026-08-04', due: '2026-08-11', returned: false, finePaid: true },
                { id: 'L-1179', sid: '2025-0512', acc: 'MMSC-04518', title: 'El Filibusterismo — José Rizal', borrowed: '2026-07-06', due: '2026-07-13', returned: true, finePaid: true },
                { id: 'L-1172', sid: '2022-0407', acc: 'MMSC-06344', title: 'Florante at Laura — Francisco Balagtas', borrowed: '2026-06-29', due: '2026-07-06', returned: true, finePaid: true },
            ];

            const TODAY = '2026-08-07';
            const FINE_PER_DAY = 5;
            const peso = (n) => '₱' + Math.round(n).toLocaleString('en-US');
            const fmt = (iso) => new Date(iso).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' });
            const daysLate = (due, from) => Math.max(0, Math.round((new Date(from) - new Date(due)) / 86400000));

            const ST = {
                'On loan': ['#eff6ff', '#0d4c8f'],
                'Overdue': ['#fef2f2', '#b91c1c'],
                'Fine due': ['#fff7ed', '#c2410c'],
                'Returned': ['#f0fdf4', '#15803d'],
            };

            return {
                screen: 'dashboard', collapsed: true, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
                userMenuOpen: false, query: '',
                loanFilter: 'All', clearanceFilter: 'All',
                loans: SEED_LOANS.slice(), loanSeq: 1207,
                clearance: {}, wdCleared: {}, confirm: null, overrideReason: '',
                deskSid: ROSTER[0].sid, deskQuery: '', deskDropdownOpen: false, deskAcc: CATALOG[0].acc, deskDays: '7',
                toast: '', toastTimer: null,
                prefs: { notifyOverdue: true, notifyRegistrar: true, notifyParent: true, autoFine: true },
                profile: { name: 'Marilou Salas', email: 'library@mmsc.edu.ph', ini: 'MS' },
                wdTasks: [
                    { sid: '2024-0148', date: '2026-08-11', reason: 'Transfer to another school', dest: 'ABC Academy, Dasmariñas City' },
                    { sid: '2023-0091', date: '2026-08-06', reason: 'Family relocation', dest: '' },
                ],
                confirmReasonOptions: ['Replacement Copy Accepted', 'Fine Waived by School Head', 'Special Registrar Exemption'],
                ruleCards: [
                    { label: 'Loan period', value: '7 days' },
                    { label: 'Fine per day', value: peso(FINE_PER_DAY) },
                    { label: 'Max books out', value: '2 titles' },
                ],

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
                    const map = { dashboard: 'Library Dashboard', loans: 'Circulation Records', desk: 'Circulation Desk', clearance: 'Library Clearance', settings: 'Profile & Settings' };
                    return map[this.screen] || map.dashboard;
                },
                get pageSubtitle() {
                    const map = {
                        dashboard: 'Circulation, overdue loans, and clearance standing for S.Y. 2026–2027',
                        loans: 'Every loan, return, and fine on file',
                        desk: "Issue a book and review a learner's borrowing record",
                        clearance: 'Toggle each learner Cleared or Pending for the library sign-off',
                        settings: 'Your account details and circulation preferences',
                    };
                    return map[this.screen] || map.dashboard;
                },

                find(sid) { return ROSTER.find(r => r.sid === sid); },
                nameOf(sid) { return (this.find(sid) || {}).name || sid; },
                levelOf(sid) { return (this.find(sid) || {}).level || ''; },
                ini(name) { return name.split(' ').map(w => w[0]).slice(0, 2).join(''); },

                fineOf(l) {
                    if (l.finePaid) return 0;
                    if (l.fineFixed != null) return l.fineFixed;
                    return daysLate(l.due, TODAY) * FINE_PER_DAY;
                },
                statusOf(l) {
                    if (l.returned) return this.fineOf(l) > 0 ? 'Fine due' : 'Returned';
                    return daysLate(l.due, TODAY) > 0 ? 'Overdue' : 'On loan';
                },
                loansOf(sid) { return this.loans.filter(l => l.sid === sid); },
                booksOut(sid) { return this.loansOf(sid).filter(l => !l.returned).length; },
                overdueOf(sid) { return this.loansOf(sid).filter(l => !l.returned && daysLate(l.due, TODAY) > 0).length; },
                fineTotal(sid) { return this.loansOf(sid).reduce((a, l) => a + this.fineOf(l), 0); },
                blockers(r) { return this.booksOut(r.sid) + (this.fineTotal(r.sid) > 0 ? 1 : 0); },
                isCleared(r) {
                    const manual = this.clearance[r.sid];
                    if (manual) return manual === 'Cleared';
                    return this.blockers(r) === 0;
                },

                toggleClearance(r) {
                    const cleared = this.isCleared(r);
                    if (!cleared && this.blockers(r) > 0) {
                        this.flash('Cannot clear ' + r.name.split(' ')[0] + ' — unreturned book or unpaid fine');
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

                get enriched() { return ROSTER.map(r => ({ r, out: this.booksOut(r.sid), od: this.overdueOf(r.sid), fine: this.fineTotal(r.sid), cleared: this.isCleared(r) })); },
                get pendingCount() { return this.enriched.filter(e => !e.cleared).length; },
                get clearedCount() { return this.enriched.length - this.pendingCount; },
                get outLoans() { return this.loans.filter(l => !l.returned); },
                get overdueLoans() { return this.outLoans.filter(l => daysLate(l.due, TODAY) > 0); },
                get totalFines() { return ROSTER.reduce((a, r) => a + this.fineTotal(r.sid), 0); },

                matchStudent(sid) {
                    const q = this.query.trim().toLowerCase();
                    return !q || this.nameOf(sid).toLowerCase().includes(q) || sid.toLowerCase().includes(q) || this.levelOf(sid).toLowerCase().includes(q);
                },
                matchLoan(l) {
                    const q = this.query.trim().toLowerCase();
                    return !q || this.matchStudent(l.sid) || l.title.toLowerCase().includes(q) || l.acc.toLowerCase().includes(q);
                },

                get navGroupsCounts() {
                    return { loans: this.outLoans.length, clearance: this.pendingCount };
                },

                get stats() {
                    return [
                        { label: 'Books out', value: String(this.outLoans.length), sub: 'Currently borrowed', icon: 'solar:book-2-bold', tileBg: '#eff6ff', tileFg: '#0d4c8f' },
                        { label: 'Overdue', value: String(this.overdueLoans.length), sub: 'Past the due date', icon: 'solar:danger-triangle-bold', tileBg: '#fef2f2', tileFg: '#b91c1c' },
                        { label: 'Unpaid fines', value: peso(this.totalFines), sub: peso(FINE_PER_DAY) + ' per day overdue', icon: 'solar:wallet-money-bold', tileBg: '#fff7ed', tileFg: '#c2410c' },
                        { label: 'Pending clearance', value: String(this.pendingCount), sub: 'Awaiting library sign-off', icon: 'solar:hourglass-line-bold', tileBg: '#fffbeb', tileFg: '#a16207' },
                    ];
                },

                get outRows() {
                    return this.outLoans.map(l => {
                        const st = this.statusOf(l);
                        return { acc: l.acc, title: l.title, student: this.nameOf(l.sid), due: fmt(l.due), status: st, stBg: ST[st][0], stFg: ST[st][1] };
                    });
                },
                get fineRows() {
                    return this.enriched.filter(e => e.fine > 0).map(e => ({ ini: this.ini(e.r.name), name: e.r.name, level: e.r.level, fine: peso(e.fine), sid: e.r.sid }));
                },
                openFineRow(sid) { this.screen = 'loans'; this.loanFilter = 'Fines'; this.query = this.nameOf(sid); },

                get progressCards() {
                    return [
                        { label: 'Quarterly Clearance', sub: this.clearedCount + ' cleared · ' + this.pendingCount + ' pending', pct: Math.round(this.clearedCount / this.enriched.length * 100), color: '#0d4c8f' },
                        { label: 'Withdrawal Sign-offs', sub: this.wdTasks.filter(w => this.wdCleared[w.sid]).length + ' of ' + this.wdTasks.length + ' signed off', pct: this.wdTasks.length ? Math.round(this.wdTasks.filter(w => this.wdCleared[w.sid]).length / this.wdTasks.length * 100) : 0, color: '#c2410c' },
                    ];
                },

                get loanVisible() {
                    return this.loans.filter(l => {
                        if (!this.matchLoan(l)) return false;
                        const st = this.statusOf(l);
                        if (this.loanFilter === 'On loan') return st === 'On loan';
                        if (this.loanFilter === 'Overdue') return st === 'Overdue';
                        if (this.loanFilter === 'Fines') return this.fineOf(l) > 0;
                        return true;
                    });
                },
                get loanCountLabel() { return this.loanVisible.length + ' of ' + this.loans.length + ' records'; },
                get loanRows() {
                    return this.loanVisible.map(l => {
                        const st = this.statusOf(l);
                        const fine = this.fineOf(l);
                        const late = !l.returned && daysLate(l.due, TODAY) > 0;
                        return {
                            id: l.id, acc: l.acc, title: l.title, student: this.nameOf(l.sid), level: this.levelOf(l.sid),
                            borrowed: fmt(l.borrowed), due: fmt(l.due), dueColor: late ? '#b91c1c' : '#64748b',
                            fine: fine > 0 ? peso(fine) : '—', fineColor: fine > 0 ? '#b91c1c' : '#94a3b8',
                            status: st, stBg: ST[st][0], stFg: ST[st][1],
                            returned: l.returned,
                            retLabel: l.returned ? 'Returned' : 'Mark returned',
                            retBg: l.returned ? '#f8fafc' : '#fff', retFg: l.returned ? '#94a3b8' : '#475569',
                            showFineBtn: fine > 0,
                        };
                    });
                },
                markReturned(id) {
                    const l = this.loans.find(x => x.id === id);
                    if (l.returned) { this.flash('Already returned on file'); return; }
                    const owed = daysLate(l.due, TODAY) * FINE_PER_DAY;
                    l.returned = true; l.fineFixed = owed; l.finePaid = owed === 0;
                    this.flash(l.title.split(' —')[0] + ' returned' + (owed > 0 ? ' — ' + peso(owed) + ' fine posted' : ''));
                },
                payFine(id) {
                    const l = this.loans.find(x => x.id === id);
                    const fine = this.fineOf(l);
                    l.finePaid = true;
                    this.flash(peso(fine) + ' fine settled for ' + this.nameOf(l.sid).split(' ')[0]);
                },

                get deskTarget() { return this.find(this.deskSid) || ROSTER[0]; },
                get deskInputValue() { return this.deskDropdownOpen ? this.deskQuery : (this.deskTarget.name + ' · ' + this.deskTarget.level); },
                get deskStudentOptions() {
                    const dq = (this.deskQuery || '').trim().toLowerCase();
                    return ROSTER.filter(r => !dq || r.name.toLowerCase().includes(dq) || r.sid.toLowerCase().includes(dq)).map(r => ({ sid: r.sid, label: r.name + ' · ' + r.level }));
                },
                get deskNoMatch() { return !this.deskStudentOptions.length; },
                pickDeskStudent(sid) { this.deskSid = sid; this.deskQuery = ''; this.deskDropdownOpen = false; },
                get deskBreakdown() {
                    const t = this.deskTarget;
                    return [
                        { label: 'Books out', value: String(this.booksOut(t.sid)), color: this.booksOut(t.sid) > 0 ? '#0d4c8f' : '#15803d' },
                        { label: 'Overdue', value: String(this.overdueOf(t.sid)), color: this.overdueOf(t.sid) > 0 ? '#b91c1c' : '#15803d' },
                        { label: 'Unpaid fines', value: peso(this.fineTotal(t.sid)), color: this.fineTotal(t.sid) > 0 ? '#b91c1c' : '#15803d' },
                    ];
                },
                get catalogOptions() { return CATALOG.map(c => ({ value: c.acc, label: c.title + ' · ' + c.acc })); },
                get deskBlocked() { return this.overdueOf(this.deskTarget.sid) > 0 || this.fineTotal(this.deskTarget.sid) > 0; },
                get issueBtnBg() { return this.deskBlocked ? '#94a3b8' : '#0d4c8f'; },
                get issueBtnCursor() { return this.deskBlocked ? 'not-allowed' : 'pointer'; },
                get issueNote() { return this.deskBlocked ? 'Borrowing is suspended while this learner has an overdue book or unpaid fine.' : "Due date is computed from the loan period and posted to the learner's record."; },
                issueLoan() {
                    if (this.deskBlocked) { this.flash('Borrowing suspended — settle the overdue item first'); return; }
                    const book = CATALOG.find(c => c.acc === this.deskAcc) || CATALOG[0];
                    const due = new Date(new Date(TODAY).getTime() + parseInt(this.deskDays, 10) * 86400000).toISOString().slice(0, 10);
                    const t = this.deskTarget;
                    this.loans.unshift({ id: 'L-' + this.loanSeq, sid: t.sid, acc: book.acc, title: book.title, borrowed: TODAY, due, returned: false, finePaid: true });
                    this.loanSeq += 1;
                    this.flash(book.title.split(' —')[0] + ' issued to ' + t.name.split(' ')[0] + ' — due ' + fmt(due));
                },
                get deskTargetName() { return this.deskTarget.name; },
                get deskTargetLevel() { return this.deskTarget.level + ' · ' + this.deskTarget.sid; },
                get deskHistory() {
                    return this.loansOf(this.deskTarget.sid).map(l => {
                        const st = this.statusOf(l);
                        return { title: l.title, acc: l.acc, borrowed: fmt(l.borrowed), due: fmt(l.due), status: st, stFg: ST[st][1], icon: l.returned ? 'solar:check-circle-bold' : 'solar:book-2-bold', iconBg: ST[st][0], iconFg: ST[st][1] };
                    });
                },
                get noDeskHistory() { return !this.loansOf(this.deskTarget.sid).length; },

                get wdQueueLabel() { return this.wdTasks.filter(w => !this.wdCleared[w.sid]).length + ' awaiting library sign-off'; },
                get wdQueueEmpty() { return !this.wdTasks.length; },
                get wdQueue() {
                    return this.wdTasks.map(w => {
                        const r = this.find(w.sid);
                        if (!r) return null;
                        const out = this.booksOut(r.sid);
                        const fine = this.fineTotal(r.sid);
                        const on = !!this.wdCleared[w.sid];
                        const blocked = !on && (out > 0 || fine > 0);
                        return {
                            sid: r.sid, name: r.name, level: r.level, date: fmt(w.date),
                            reason: w.reason, destSuffix: w.dest ? ' → ' + w.dest : '',
                            outstanding: out + ' out · ' + peso(fine),
                            balColor: (out > 0 || fine > 0) ? '#b91c1c' : '#15803d',
                            on, blocked,
                            btnLabel: on ? 'Cleared' : (blocked ? 'Items due' : 'Sign off'),
                            btnIcon: on ? 'solar:check-read-bold' : (blocked ? 'solar:lock-keyhole-minimalistic-bold' : 'solar:verified-check-bold'),
                            btnBg: on ? '#f0fdf4' : (blocked ? '#f1f5f9' : '#0d4c8f'),
                            btnFg: on ? '#15803d' : (blocked ? '#94a3b8' : '#fff'),
                            btnBorder: on ? '#bbf7d0' : (blocked ? '#e2e8f0' : '#0d4c8f'),
                            btnCursor: blocked ? 'not-allowed' : 'pointer',
                            btnTitle: blocked ? 'All borrowed books must be returned and fines settled first' : (on ? 'Revert library sign-off' : 'Sign off library clearance for this withdrawal'),
                            dashTag: on ? 'CLEARED' : (blocked ? 'ITEMS DUE' : 'AWAITING SIGN-OFF'),
                            tagFg: on ? '#15803d' : (blocked ? '#b91c1c' : '#a16207'),
                        };
                    }).filter(Boolean);
                },
                toggleWithdrawal(w) {
                    if (w.blocked) { this.flash('Books still out — return them before sign-off'); return; }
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
                        if (!this.matchStudent(e.r.sid)) return false;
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
                            booksOut: e.out, outColor: e.out > 0 ? '#b91c1c' : '#15803d',
                            overdue: e.od, odColor: e.od > 0 ? '#b91c1c' : '#94a3b8',
                            fine: e.fine > 0 ? peso(e.fine) : '—', fineColor: e.fine > 0 ? '#b91c1c' : '#94a3b8',
                            remark: e.r.remark || (e.out > 0 ? 'Book still on loan' : ''),
                            tgLabel: cleared ? 'Cleared' : (blocked ? 'Items due' : 'Sign off'),
                            tgIcon: cleared ? 'solar:check-read-bold' : (blocked ? 'solar:lock-keyhole-minimalistic-bold' : 'solar:verified-check-bold'),
                            tgBg: cleared ? '#f0fdf4' : (blocked ? '#f1f5f9' : '#0d4c8f'),
                            tgFg: cleared ? '#15803d' : (blocked ? '#94a3b8' : '#fff'),
                            tgBorder: cleared ? '#bbf7d0' : (blocked ? '#e2e8f0' : '#0d4c8f'),
                            toggleTitle: cleared ? 'Revert library sign-off' : (blocked ? 'Unreturned item or unpaid fine — override available' : 'Sign off library clearance'),
                        };
                    });
                },

                get confirmOpen() { return !!this.confirm; },
                closeConfirm() { this.confirm = null; },
                get confirmSubjectRow() { return this.confirm && this.confirm.sid ? ROSTER.find(x => x.sid === this.confirm.sid) : null; },
                get confirmTitle() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') return 'Clear all eligible learners?';
                    return this.confirm.kind === 'revert' ? 'Revert this clearance to Pending?' : 'Issue library clearance?';
                },
                get confirmBody() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') {
                        return this.eligibleCount + ' learners with no book out and no unpaid fine will be signed off at once. Each sign-off is logged and released to the Registrar immediately.';
                    }
                    const r = this.confirmSubjectRow || {};
                    if (this.confirm.kind === 'revert') return 'Reverting ' + r.name + ' to Pending will block document release until the library sign-off is issued again. The reversal is logged.';
                    return 'This confirms ' + r.name + ' has returned every borrowed book and settled any fine. The Registrar and the parent portal see the cleared status right away.';
                },
                get confirmSubject() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') return 'Bulk library sign-off';
                    const r = this.confirmSubjectRow || {};
                    return r.name + ' · ' + r.sid;
                },
                get confirmMeta() {
                    if (!this.confirm || this.confirm.kind === 'bulk') return 'Marilou Salas · Library';
                    const r = this.confirmSubjectRow || {};
                    return r.level + ' · ' + this.booksOut(r.sid) + ' book(s) out · fines ' + peso(this.fineTotal(r.sid));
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

    <div x-data="libraryPortalData()" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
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
                        <span class="text-[11px] font-semibold text-[#2080C2] dark:text-mmsc-sky">Library</span>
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
                        <input x-model="query" placeholder="Search name, title, accession.." class="h-full w-full rounded-lg border border-white/22 bg-white/10 pl-8.5 pr-3 text-[12.5px] text-white placeholder:text-blue-200 outline-none">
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
                                <div class="text-[11px] text-slate-400" x-text="profile.email + ' · Library'"></div>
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
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Books currently out</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Overdue loans block the library clearance</div>
                                </div>
                                <button @click="go('desk')" class="flex h-8.25 flex-none items-center gap-1.5 rounded-lg border-none bg-mmsc-blue px-3.25 text-xs font-semibold text-white cursor-pointer">
                                    <iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>Issue a book
                                </button>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-190 border-collapse text-[12.5px]">
                                    <thead>
                                        <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                            <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Accession</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Title</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Borrower</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Due</th>
                                            <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="l in outRows" :key="l.acc + l.due">
                                            <tr class="border-t border-slate-100 dark:border-slate-700">
                                                <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white" x-text="l.acc"></td>
                                                <td class="px-3 py-3 text-slate-700 dark:text-slate-200" x-text="l.title"></td>
                                                <td class="px-3 py-3 text-slate-500" x-text="l.student"></td>
                                                <td class="px-3 py-3 text-slate-500" x-text="l.due"></td>
                                                <td class="px-5 py-3">
                                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + l.stBg + ';color:' + l.stFg" x-text="l.status"></span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                                <div x-show="!outRows.length" x-cloak class="px-5 py-6.5 text-center text-xs text-slate-400">Every book has been returned</div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4">
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Unpaid fines</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Library sign-off stays on hold until settled</div>
                                </div>
                                <div class="flex flex-col px-5 pb-4 pt-1">
                                    <template x-for="b in fineRows" :key="b.sid">
                                        <button @click="openFineRow(b.sid)" class="flex w-full items-center gap-3 border-b border-[#f8fafc] py-2.75 text-left last:border-0 dark:border-slate-700" style="background:transparent;border-left:none;border-right:none;border-top:none;cursor:pointer">
                                            <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-[#fef2f2] text-[11px] font-bold text-[#b91c1c]" x-text="b.ini"></div>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="b.name"></div>
                                                <div class="text-[11px] text-slate-400" x-text="b.level"></div>
                                            </div>
                                            <div class="flex-none text-[13px] font-bold text-[#b91c1c]" x-text="b.fine"></div>
                                        </button>
                                    </template>
                                    <div x-show="!fineRows.length" x-cloak class="py-4 text-center text-xs text-slate-400">No unpaid fines</div>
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
                                                <div class="text-[12.5px] font-bold text-[#9a3412]" x-text="w.outstanding"></div>
                                                <div class="mt-0.25 text-[10.5px] font-bold" :style="'color:' + w.tagFg" x-text="w.dashTag"></div>
                                            </div>
                                        </div>
                                    </template>
                                    <div x-show="wdQueueEmpty" x-cloak class="py-4.5 text-center text-xs text-[#a16207]">No withdrawal tasks routed to the Library.</div>
                                    <button @click="go('clearance')" class="mt-3 flex h-8.5 items-center justify-center gap-1.75 rounded-lg border border-[#fdba74] bg-white text-xs font-semibold text-[#c2410c] cursor-pointer">
                                        <iconify-icon icon="solar:arrow-right-linear" width="14"></iconify-icon>Open Library Clearance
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

                {{-- CIRCULATION RECORDS --}}
                <div x-show="screen === 'loans'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex h-8.5 min-w-60 max-w-85 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search name, title, accession.." class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-200">
                        </div>
                        <template x-for="f in ['All', 'On loan', 'Overdue', 'Fines']" :key="f">
                            <button @click="loanFilter = f" :class="loanFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400" x-text="loanCountLabel"></span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-235 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Accession</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Title</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Borrower</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Borrowed</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Due</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Fine</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Status</th>
                                        <th class="px-5 py-2.75"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="l in loanRows" :key="l.id">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white" x-text="l.acc"></td>
                                            <td class="max-w-60 px-3 py-3 text-slate-500" x-text="l.title"></td>
                                            <td class="px-3 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white" x-text="l.student"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="l.level"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="l.borrowed"></td>
                                            <td class="px-3 py-3" :style="'color:' + l.dueColor" x-text="l.due"></td>
                                            <td class="px-3 py-3 text-right font-bold" :style="'color:' + l.fineColor" x-text="l.fine"></td>
                                            <td class="px-3 py-3">
                                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11.5px] font-bold" :style="'background:' + l.stBg + ';color:' + l.stFg">
                                                    <span class="h-1.5 w-1.5 rounded-full" :style="'background:' + l.stFg"></span><span x-text="l.status"></span>
                                                </span>
                                            </td>
                                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                                <button @click="markReturned(l.id)" class="h-7.5 rounded-lg border border-slate-200 px-2.75 text-[11.5px] font-semibold cursor-pointer" :style="'background:' + l.retBg + ';color:' + l.retFg" x-text="l.retLabel"></button>
                                                <button x-show="l.showFineBtn" x-cloak @click="payFine(l.id)" class="ml-1.5 h-7.5 rounded-lg border-none bg-mmsc-blue px-2.75 text-[11.5px] font-semibold text-white cursor-pointer">Settle fine</button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div x-show="!loanRows.length" x-cloak class="px-5 py-9 text-center text-[12.5px] text-slate-400">No loans match this filter</div>
                    </div>
                </div>

                {{-- CIRCULATION DESK --}}
                <div x-show="screen === 'desk'" x-cloak class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[400px_1fr]">
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Issue a book</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Standard loan period is 7 days for circulating titles</div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4.5">
                            <div class="relative flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Borrower</span>
                                <div class="relative">
                                    <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                    <input
                                        x-model="deskQuery"
                                        @focus="deskDropdownOpen = true"
                                        @blur="setTimeout(() => deskDropdownOpen = false, 150)"
                                        :placeholder="deskTarget.name + ' · ' + deskTarget.level"
                                        class="h-9.5 w-full rounded-lg border border-slate-200 bg-[#f8fafc] pl-8 pr-7.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"
                                    >
                                    <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="pointer-events-none absolute right-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                </div>
                                <div x-show="deskDropdownOpen" x-cloak class="absolute top-full z-20 mt-1 max-h-50 w-full overflow-y-auto rounded-[9px] border border-slate-200 bg-white p-1.25 shadow-[0_12px_28px_-6px_rgba(15,23,42,.18)] dark:border-slate-600 dark:bg-slate-800">
                                    <template x-for="o in deskStudentOptions" :key="o.sid">
                                        <button @mousedown.prevent="pickDeskStudent(o.sid)" class="block w-full rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] text-slate-800 cursor-pointer hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-700" x-text="o.label"></button>
                                    </template>
                                    <div x-show="deskNoMatch" class="px-2.5 py-2.25 text-[11.5px] text-slate-400">No student matches that search</div>
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5 rounded-[9px] border border-[#eef2f7] bg-[#f8fafc] px-3.5 py-3 dark:border-slate-700 dark:bg-slate-900">
                                <template x-for="b in deskBreakdown" :key="b.label">
                                    <div class="flex items-center justify-between text-[11.5px]">
                                        <span class="text-slate-500 dark:text-slate-400" x-text="b.label"></span>
                                        <span class="font-bold" :style="'color:' + b.color" x-text="b.value"></span>
                                    </div>
                                </template>
                            </div>
                            <label class="flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Title</span>
                                <select x-model="deskAcc" class="h-9.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                    <template x-for="c in catalogOptions" :key="c.value">
                                        <option :value="c.value" x-text="c.label"></option>
                                    </template>
                                </select>
                            </label>
                            <label class="flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Loan period</span>
                                <select x-model="deskDays" class="h-9.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                    <option value="7">7 days — circulating</option>
                                    <option value="3">3 days — reserve section</option>
                                    <option value="1">Overnight — reference</option>
                                </select>
                            </label>
                            <button @click="issueLoan()" :style="'background:' + issueBtnBg + ';cursor:' + issueBtnCursor" class="flex h-10 items-center justify-center gap-2 rounded-[9px] border-none text-[12.5px] font-bold text-white">
                                <iconify-icon icon="solar:check-circle-bold" width="15"></iconify-icon>Issue loan
                            </button>
                            <div class="text-[10.5px] leading-relaxed text-slate-400" x-text="issueNote"></div>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white" x-text="deskTargetName"></div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="deskTargetLevel"></div>
                        </div>
                        <div class="flex flex-col px-5 pb-4 pt-1">
                            <template x-for="(h, i) in deskHistory" :key="i">
                                <div class="flex items-center gap-3 border-b border-[#f8fafc] py-2.75 last:border-0 dark:border-slate-700">
                                    <div class="flex h-7 w-7 flex-none items-center justify-center rounded-lg" :style="'background:' + h.iconBg">
                                        <iconify-icon :icon="h.icon" width="14" :style="'color:' + h.iconFg"></iconify-icon>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-semibold text-slate-900 dark:text-white" x-text="h.title"></div>
                                        <div class="mt-0.25 text-[11px] text-slate-400" x-text="h.acc + ' · borrowed ' + h.borrowed + ' · due ' + h.due"></div>
                                    </div>
                                    <span class="flex-none text-[11px] font-bold" :style="'color:' + h.stFg" x-text="h.status"></span>
                                </div>
                            </template>
                            <div x-show="noDeskHistory" x-cloak class="py-5 text-center text-xs text-slate-400">No borrowing record yet</div>
                        </div>
                    </div>
                </div>

                {{-- LIBRARY CLEARANCE --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:verified-check-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">Library sign-off is one of seven department clearances — Accounting, Registrar, Canteen, Guidance, Librarian, School Head and the Class Adviser — the Registrar needs before releasing report cards or a Certificate of Enrolment each quarter. Toggle a learner to <strong>Cleared</strong> once every borrowed book is returned and any fine is settled.</div>
                        <button @click="clearAllEligible()" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg border-none bg-mmsc-blue px-3.5 text-xs font-semibold text-white cursor-pointer">
                            <iconify-icon icon="solar:check-read-bold" width="15"></iconify-icon>Clear all eligible (<span x-text="eligibleCount"></span>)
                        </button>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-[#fff7ed]">
                        <div class="flex flex-wrap items-center gap-3 border-b border-[#fed7aa] px-5 py-3.75">
                            <iconify-icon icon="solar:forbidden-circle-bold" width="19" class="flex-none text-[#c2410c]"></iconify-icon>
                            <div class="min-w-60 flex-1">
                                <div class="text-[13px] font-bold text-[#9a3412]">Withdrawal Clearance Tasks</div>
                                <div class="mt-0.5 text-[11.5px] leading-relaxed text-[#a16207]">Routed by the Registrar when a learner withdraws. The Library is one of five offices — Librarian, Canteen, Guidance, Accounting, School Head — that must sign off before the withdrawal finalizes. All borrowed books and periodicals must be returned first.</div>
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
                                        <div class="text-[10px] font-bold uppercase tracking-[.05em] text-slate-400">Books out · fines</div>
                                        <div class="mt-0.5 text-sm font-bold" :style="'color:' + w.balColor" x-text="w.outstanding"></div>
                                    </div>
                                    <button @click="toggleWithdrawal(w)" :title="w.btnTitle" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg px-3.5 text-xs font-semibold" :style="'border:1px solid ' + w.btnBorder + ';background:' + w.btnBg + ';color:' + w.btnFg + ';cursor:' + w.btnCursor">
                                        <iconify-icon :icon="w.btnIcon" width="14"></iconify-icon><span x-text="w.btnLabel"></span>
                                    </button>
                                </div>
                            </template>
                            <div x-show="wdQueueEmpty" x-cloak class="bg-white px-5 py-6.5 text-center text-[12.5px] text-slate-400">No withdrawal clearance tasks routed to the Library.</div>
                        </div>
                        <div class="flex items-start gap-2.25 bg-[#fffbeb] px-5 py-2.75">
                            <iconify-icon icon="solar:info-circle-linear" width="14" class="mt-0.5 flex-none text-[#a16207]"></iconify-icon>
                            <div class="text-[10.5px] leading-relaxed text-[#a16207]">Lost titles are charged at replacement cost plus processing. Overrides require a documented reason and are visible to the Registrar and the School Head.</div>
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
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Books out</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Overdue</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Unpaid fines</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Remarks</th>
                                        <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Library sign-off</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="c in clearanceRows" :key="c.sid">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white" x-text="c.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="c.sid + ' · ' + c.level"></div>
                                            </td>
                                            <td class="px-3 py-3 text-right font-bold" :style="'color:' + c.outColor" x-text="c.booksOut"></td>
                                            <td class="px-3 py-3 text-right font-bold" :style="'color:' + c.odColor" x-text="c.overdue"></td>
                                            <td class="px-3 py-3 text-right font-bold" :style="'color:' + c.fineColor" x-text="c.fine"></td>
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
                                <span class="rounded-full bg-[#fef3c7] px-2.75 py-1 text-[11px] font-bold text-[#a16207]">Librarian</span>
                                <span class="rounded-full bg-[#f0fdf4] px-2.75 py-1 text-[11px] font-bold text-[#15803d]">Active</span>
                            </div>
                        </div>
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-3.75 text-[13px] font-semibold text-slate-900 dark:border-slate-700 dark:text-white">Account details</div>
                            <div class="px-5 pb-4 pt-2">
                                <template x-for="f in [
                                    { label: 'Employee no.', value: 'MMSC-EMP-0107' },
                                    { label: 'Office', value: 'Library · Main Reading Room' },
                                    { label: 'Role', value: 'Librarian' },
                                    { label: 'Reports to', value: 'Dr. Ramon B. Aquino' },
                                    { label: 'Contact', value: '0917 220 7741' },
                                    { label: 'Last sign-in', value: 'Today, 7:05 AM' },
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
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Daily overdue reminder</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Sends the overdue list to advisers each morning</div>
                                    </div>
                                    <button @click="togglePref('notifyOverdue')" :class="prefs.notifyOverdue ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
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
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Notify parent on new fine</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Pushes the fine to the Parent Portal immediately</div>
                                    </div>
                                    <button @click="togglePref('notifyParent')" :class="prefs.notifyParent ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                                <div class="flex items-center gap-3.5 py-3.25">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Auto-compute fines on return</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">₱5 per day past the due date</div>
                                    </div>
                                    <button @click="togglePref('autoFine')" :class="prefs.autoFine ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Circulation rules</div>
                            </div>
                            <div class="grid grid-cols-3 gap-3.5 px-5 py-4.5">
                                <template x-for="r in ruleCards" :key="r.label">
                                    <div>
                                        <div class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400" x-text="r.label"></div>
                                        <div class="mt-0.75 text-sm font-bold text-slate-900 dark:text-white" x-text="r.value"></div>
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
                    <div class="mb-2 text-[11.5px] font-bold text-[#b91c1c]">Outstanding item override — select a reason:</div>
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
