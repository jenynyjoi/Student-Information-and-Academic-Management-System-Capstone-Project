@php
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:widget-5-bold', 'label' => 'Dashboard', 'count' => null],
    ]],
    ['title' => 'Charge Accounts', 'items' => [
        ['tab' => 'accounts', 'icon' => 'solar:bill-list-bold', 'label' => 'Charge Accounts', 'count' => null],
        ['tab' => 'post', 'icon' => 'solar:card-recive-bold', 'label' => 'Post Transaction', 'count' => null],
    ]],
    ['title' => 'Sign-off', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:verified-check-bold', 'label' => 'Canteen Clearance', 'count' => null],
        ['tab' => 'documents', 'icon' => 'solar:document-text-bold', 'label' => 'Certifications', 'count' => null],
    ]],
];
@endphp
<x-layout title="Canteen — myMMSC" body-class="font-poppins">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
        <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    </x-slot:head>

    <script>
        function canteenPortalData() {
            const ROSTER = [
                { sid: '2024-0148', name: 'Rafael M. Aguilar', level: 'Grade 7 — St. Francis', plan: 'Charge Tab', t: 1850, tp: 1850, remark: 'Settled Jul 15' },
                { sid: '2023-0091', name: 'Hannah Mae B. Solis', level: 'Grade 11 — STEM B', plan: 'Charge Tab', t: 2600, tp: 1950, remark: 'Outstanding canteen account' },
                { sid: '2025-0512', name: 'Precious Anne R. Lim', level: 'Grade 11 — Aquinas', plan: 'Prepaid Card', t: 2100, tp: 2100, remark: '' },
                { sid: '2024-0338', name: 'Kyla Marie D. Santos', level: 'Grade 8 — St. Agnes', plan: 'Charge Tab', t: 1400, tp: 1400, remark: 'Settled Jul 22' },
                { sid: '2023-0271', name: 'Ezekiel J. Domingo', level: 'Grade 10 — St. Dominic', plan: 'Prepaid Card', t: 1980, tp: 1980, remark: '' },
                { sid: '2025-0119', name: 'Lorenzo B. Macaraeg', level: 'Grade 11 — STEM A', plan: 'Charge Tab', t: 3100, tp: 2300, remark: 'Outstanding canteen account' },
                { sid: '2022-0407', name: 'Miguel Antonio F. Cruz', level: 'Grade 6 — Sto. Niño', plan: 'Prepaid Card', t: 1250, tp: 1250, remark: '' },
                { sid: '2025-0388', name: 'Danica Rose L. Mendoza', level: 'Grade 4 — San Lorenzo', plan: 'Prepaid Card', t: 980, tp: 980, remark: '' },
            ];

            const SEED_TX = [
                { ref: 'CT-26-2117', sid: '2025-0512', particular: 'Top-up', mode: 'GCash', amount: 500, date: 'Aug 07, 2026' },
                { ref: 'CT-26-2116', sid: '2022-0407', particular: 'Top-up', mode: 'Cash', amount: 300, date: 'Aug 07, 2026' },
                { ref: 'CT-26-2115', sid: '2025-0119', particular: 'Payment', mode: 'Cash', amount: 200, date: 'Aug 07, 2026' },
                { ref: 'CT-26-2114', sid: '2023-0271', particular: 'Top-up', mode: 'Parent portal top-up', amount: 400, date: 'Aug 05, 2026' },
                { ref: 'CT-26-2113', sid: '2024-0338', particular: 'Top-up', mode: 'Cash', amount: 350, date: 'Aug 05, 2026' },
                { ref: 'CT-26-2112', sid: '2023-0091', particular: 'Payment', mode: 'Cash', amount: 150, date: 'Aug 04, 2026' },
            ];

            const SEED_DOCS = [
                { type: 'Canteen Account Statement', student: 'Miguel Antonio F. Cruz', date: 'Aug 04, 2026', no: 'CAS-0081' },
                { type: 'Certificate of No Outstanding Balance', student: 'Precious Anne R. Lim', date: 'Aug 03, 2026', no: 'CNB-0044' },
                { type: 'Canteen Account Statement', student: 'Danica Rose L. Mendoza', date: 'Jul 30, 2026', no: 'CAS-0080' },
            ];

            const TODAY = 'Aug 07, 2026';
            const peso = (n) => '₱' + Math.round(n).toLocaleString('en-US');

            const TX_ICON = {
                'Top-up': ['solar:card-recive-bold', '#f0fdf4', '#15803d'],
                'Payment': ['solar:hand-money-bold', '#f0fdf4', '#15803d'],
                'Meal charge': ['solar:chef-hat-bold', '#fef2f2', '#b91c1c'],
            };

            return {
                screen: 'dashboard', collapsed: true, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
                userMenuOpen: false, query: '',
                acctFilter: 'All', clearanceFilter: 'All',
                tx: SEED_TX.slice(), ticketSeq: 2118,
                clearance: {}, wdCleared: {}, confirm: null, overrideReason: '',
                paySid: ROSTER[0].sid, payQuery: '', payDropdownOpen: false, payParticular: 'Top-up', payAmount: '', payMode: 'Cash', payRemark: '',
                docSid: ROSTER[0].sid, docQuery: '', docDropdownOpen: false, docType: 'Canteen Account Statement', docs: SEED_DOCS.slice(), docSeq: 82,
                toast: '', toastTimer: null,
                prefs: { confirmVoid: true, autoPrint: true, notifyParent: true, notifyRegistrar: false },
                profile: { name: 'Teresita M. Gomez', email: 'canteen@mmsc.edu.ph', ini: 'TG' },
                wdTasks: [
                    { sid: '2024-0148', date: '2026-08-11', reason: 'Transfer to another school', dest: 'ABC Academy, Dasmariñas City' },
                    { sid: '2023-0091', date: '2026-08-06', reason: 'Family relocation', dest: '' },
                ],
                confirmReasonOptions: ['Parent Promised Settlement', 'Management Approved Waiver', 'Special Registrar Exemption'],
                seriesCards: [
                    { label: 'Current series', value: 'CT-26' },
                    { label: 'Next number', value: 'CT-26-2118' },
                    { label: 'Booklet ends at', value: 'CT-26-3000' },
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
                    const map = { dashboard: 'Canteen Dashboard', accounts: 'Charge Accounts', post: 'Post Transaction', clearance: 'Canteen Clearance', documents: 'Canteen Certifications', settings: 'Profile & Settings' };
                    return map[this.screen] || map.dashboard;
                },
                get pageSubtitle() {
                    const map = {
                        dashboard: 'Charge accounts, counter transactions, and clearance standing for S.Y. 2026–2027',
                        accounts: 'Meal charges, top-ups, and running balances per student',
                        post: 'Encode counter top-ups, payments, and meal charges',
                        clearance: 'Toggle each student Cleared or Pending for the canteen sign-off',
                        documents: 'Account statements and no-outstanding-balance certificates',
                        settings: 'Your account details and canteen office preferences',
                    };
                    return map[this.screen] || map.dashboard;
                },

                find(sid) { return ROSTER.find(r => r.sid === sid); },
                extra(sid, particular) { return this.tx.filter(t => t.sid === sid && t.particular === particular).reduce((a, b) => a + b.amount, 0); },
                calc(r) {
                    const paid = r.tp + this.extra(r.sid, 'Top-up') + this.extra(r.sid, 'Payment');
                    const charged = r.t + this.extra(r.sid, 'Meal charge');
                    return { charged, paid, balance: Math.max(0, charged - paid) };
                },
                isCleared(r) {
                    const manual = this.clearance[r.sid];
                    if (manual) return manual === 'Cleared';
                    return this.calc(r).balance === 0;
                },

                toggleClearance(r) {
                    const cleared = this.isCleared(r);
                    if (!cleared && this.calc(r).balance > 0) {
                        this.flash('Cannot clear ' + r.name.split(' ')[0] + ' — balance still outstanding');
                        return;
                    }
                    this.confirm = { kind: cleared ? 'revert' : 'clear', sid: r.sid };
                    this.overrideReason = '';
                },
                commitClearance() {
                    if (!this.confirm) return;
                    if (this.confirm.kind === 'bulk') {
                        const targets = ROSTER.filter(r => !this.isCleared(r) && this.calc(r).balance === 0);
                        targets.forEach(r => { this.clearance[r.sid] = 'Cleared'; });
                        this.confirm = null;
                        this.flash(targets.length + ' accounts cleared — Registrar notified');
                        return;
                    }
                    const r = ROSTER.find(x => x.sid === this.confirm.sid);
                    const to = this.confirm.kind === 'revert' ? 'Pending' : 'Cleared';
                    if (to === 'Cleared' && this.calc(r).balance > 0 && !this.overrideReason) return;
                    this.clearance[r.sid] = to;
                    this.flash(r.name + ' marked ' + to + (this.overrideReason ? ' (override: ' + this.overrideReason + ')' : '') + ' — Registrar notified');
                    this.confirm = null; this.overrideReason = '';
                },

                get enriched() { return ROSTER.map(r => ({ r, c: this.calc(r), cleared: this.isCleared(r) })); },
                get pendingCount() { return this.enriched.filter(e => !e.cleared).length; },
                get clearedCount() { return this.enriched.length - this.pendingCount; },

                matches(e) {
                    const q = this.query.trim().toLowerCase();
                    return !q || e.r.name.toLowerCase().includes(q) || e.r.sid.toLowerCase().includes(q) || e.r.level.toLowerCase().includes(q);
                },

                get todayTxAll() { return this.tx.filter(x => x.date === TODAY); },
                get collectedToday() { return this.todayTxAll.filter(x => x.particular !== 'Meal charge').reduce((a, b) => a + b.amount, 0); },
                get heldCount() { return this.enriched.filter(e => e.c.balance > 0).length; },
                get outstanding() { return this.enriched.reduce((a, e) => a + e.c.balance, 0); },

                get navGroupsCounts() {
                    return { accounts: ROSTER.length, clearance: this.pendingCount };
                },

                get stats() {
                    return [
                        { label: "Today's collections", value: peso(this.collectedToday), sub: this.todayTxAll.length + ' tickets posted', icon: 'solar:wallet-money-bold', tileBg: '#eff6ff', tileFg: '#0d4c8f' },
                        { label: 'Outstanding balance', value: peso(this.outstanding), sub: 'Across all charge accounts', icon: 'solar:danger-triangle-bold', tileBg: '#fef2f2', tileFg: '#b91c1c' },
                        { label: 'Accounts on hold', value: String(this.heldCount), sub: 'Balance greater than zero', icon: 'solar:lock-keyhole-minimalistic-bold', tileBg: '#fff7ed', tileFg: '#c2410c' },
                        { label: 'Pending clearance', value: String(this.pendingCount), sub: 'Awaiting canteen sign-off', icon: 'solar:hourglass-line-bold', tileBg: '#fffbeb', tileFg: '#a16207' },
                    ];
                },

                get todayTxRows() {
                    return this.todayTxAll.map(x => ({
                        ref: x.ref, student: (this.find(x.sid) || {}).name || x.sid, particular: x.particular, mode: x.mode,
                        amount: (x.particular === 'Meal charge' ? '+' : '−') + peso(x.amount),
                        amtColor: x.particular === 'Meal charge' ? '#b91c1c' : '#15803d',
                    }));
                },
                get topBalances() {
                    return this.enriched.filter(e => e.c.balance > 0).sort((a, b) => b.c.balance - a.c.balance).slice(0, 5).map(e => ({
                        ini: e.r.name.split(' ').map(w => w[0]).slice(0, 2).join(''), name: e.r.name, level: e.r.level,
                        balance: peso(e.c.balance), sid: e.r.sid,
                    }));
                },
                openBalanceRow(sid) { this.screen = 'accounts'; this.query = this.find(sid).name; },

                get progressCards() {
                    return [
                        { label: 'Quarterly Clearance', sub: this.clearedCount + ' cleared · ' + this.pendingCount + ' pending', pct: Math.round(this.clearedCount / this.enriched.length * 100), color: '#0d4c8f' },
                        { label: 'Withdrawal Sign-offs', sub: this.wdTasks.filter(w => this.wdCleared[w.sid]).length + ' of ' + this.wdTasks.length + ' signed off', pct: this.wdTasks.length ? Math.round(this.wdTasks.filter(w => this.wdCleared[w.sid]).length / this.wdTasks.length * 100) : 0, color: '#c2410c' },
                    ];
                },

                get acctVisible() {
                    return this.enriched.filter(e => {
                        if (!this.matches(e)) return false;
                        if (this.acctFilter === 'On hold') return e.c.balance > 0;
                        if (this.acctFilter === 'Cleared') return e.c.balance === 0;
                        return true;
                    });
                },
                get acctCountLabel() { return this.acctVisible.length + ' of ' + this.enriched.length + ' accounts'; },
                get acctRows() {
                    return this.acctVisible.map(e => {
                        const cleared = e.cleared;
                        return {
                            sid: e.r.sid, name: e.r.name, level: e.r.level, plan: e.r.plan,
                            charged: peso(e.c.charged), paid: peso(e.c.paid),
                            balance: peso(e.c.balance), balColor: e.c.balance > 0 ? '#b91c1c' : '#15803d',
                            clearance: cleared ? 'Cleared' : 'Pending', clrBg: cleared ? '#f0fdf4' : '#fffbeb', clrFg: cleared ? '#15803d' : '#a16207',
                        };
                    });
                },
                postFor(sid) { this.screen = 'post'; this.paySid = sid; },

                get payTarget() { return this.find(this.paySid) || ROSTER[0]; },
                get payTargetCalc() { return this.calc(this.payTarget); },
                get payInputValue() { return this.payDropdownOpen ? this.payQuery : (this.payTarget.name + ' · ' + this.payTarget.level); },
                get payStudentOptions() {
                    const pq = (this.payQuery || '').trim().toLowerCase();
                    return ROSTER.filter(r => !pq || r.name.toLowerCase().includes(pq) || r.sid.toLowerCase().includes(pq)).map(r => ({ sid: r.sid, label: r.name + ' · ' + r.level }));
                },
                get payNoMatch() { return !this.payStudentOptions.length; },
                pickPayStudent(sid) { this.paySid = sid; this.payQuery = ''; this.payDropdownOpen = false; },
                get payTargetBreakdown() {
                    const c = this.payTargetCalc;
                    return [
                        { label: 'Charged this quarter', value: peso(c.charged), color: '#334155' },
                        { label: 'Paid / topped up', value: peso(c.paid), color: '#15803d' },
                        { label: 'Current balance', value: peso(c.balance), color: c.balance > 0 ? '#b91c1c' : '#15803d' },
                    ];
                },
                get postBtnBg() { return (parseFloat(this.payAmount) > 0) ? '#0d4c8f' : '#94a3b8'; },
                get postBtnCursor() { return (parseFloat(this.payAmount) > 0) ? 'pointer' : 'not-allowed'; },
                postTransaction() {
                    const amt = parseFloat(this.payAmount);
                    if (!(amt > 0)) return;
                    const t = this.payTarget;
                    const ref = 'CT-26-' + this.ticketSeq;
                    this.tx.unshift({ ref, sid: t.sid, particular: this.payParticular, mode: this.payMode, amount: amt, date: TODAY, remark: this.payRemark });
                    this.ticketSeq += 1;
                    this.flash(t.name.split(' ')[0] + ' · ' + this.payParticular.toLowerCase() + ' of ' + peso(amt) + ' posted');
                    this.payAmount = ''; this.payRemark = '';
                },
                get payTargetName() { return this.payTarget.name; },
                get payTargetLevel() { return this.payTarget.level + ' · ' + this.payTarget.sid; },
                get payTargetHistory() {
                    return this.tx.filter(x => x.sid === this.payTarget.sid).map(x => {
                        const ic = TX_ICON[x.particular] || TX_ICON['Top-up'];
                        return { particular: x.particular, date: x.date, mode: x.mode, ref: x.ref, icon: ic[0], iconBg: ic[1], iconFg: ic[2], amount: (x.particular === 'Meal charge' ? '−' : '+') + peso(x.amount), amtColor: x.particular === 'Meal charge' ? '#b91c1c' : '#15803d' };
                    });
                },
                get noPayHistory() { return !this.tx.some(x => x.sid === this.payTarget.sid); },

                get wdQueueLabel() { return this.wdTasks.filter(w => !this.wdCleared[w.sid]).length + ' awaiting canteen sign-off'; },
                get wdQueueEmpty() { return !this.wdTasks.length; },
                get wdQueue() {
                    return this.wdTasks.map(w => {
                        const r = this.find(w.sid);
                        if (!r) return null;
                        const c = this.calc(r);
                        const on = !!this.wdCleared[w.sid];
                        const blocked = !on && c.balance > 0;
                        return {
                            sid: r.sid, name: r.name, level: r.level,
                            date: new Date(w.date).toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }),
                            reason: w.reason, destSuffix: w.dest ? ' → ' + w.dest : '',
                            balance: peso(c.balance), balColor: c.balance > 0 ? '#b91c1c' : '#15803d',
                            on, blocked,
                            btnLabel: on ? 'Cleared' : (blocked ? 'Balance due' : 'Sign off'),
                            btnIcon: on ? 'solar:check-read-bold' : (blocked ? 'solar:lock-keyhole-minimalistic-bold' : 'solar:verified-check-bold'),
                            btnBg: on ? '#f0fdf4' : (blocked ? '#f1f5f9' : '#0d4c8f'),
                            btnFg: on ? '#15803d' : (blocked ? '#94a3b8' : '#fff'),
                            btnBorder: on ? '#bbf7d0' : (blocked ? '#e2e8f0' : '#0d4c8f'),
                            btnCursor: blocked ? 'not-allowed' : 'pointer',
                            btnTitle: blocked ? 'Settle the outstanding canteen balance first' : (on ? 'Revert canteen sign-off' : 'Sign off canteen clearance for this withdrawal'),
                            dashTag: on ? 'CLEARED' : (blocked ? 'BALANCE DUE' : 'AWAITING SIGN-OFF'),
                            tagFg: on ? '#15803d' : (blocked ? '#b91c1c' : '#a16207'),
                        };
                    }).filter(Boolean);
                },
                toggleWithdrawal(w) {
                    if (w.blocked) { this.flash('Balance outstanding — settle the canteen tab first'); return; }
                    this.wdCleared[w.sid] = !this.wdCleared[w.sid];
                    const r = this.find(w.sid);
                    this.flash(r.name + (w.on ? ' withdrawal clearance reverted' : ' cleared for withdrawal — Registrar notified'));
                },

                get eligibleCount() { return this.enriched.filter(e => !e.cleared && e.c.balance === 0).length; },
                clearAllEligible() {
                    if (!this.eligibleCount) { this.flash('No zero-balance accounts left to clear'); return; }
                    this.confirm = { kind: 'bulk' };
                },

                get clearanceVisible() {
                    return this.enriched.filter(e => {
                        if (!this.matches(e)) return false;
                        if (this.clearanceFilter === 'Pending') return !e.cleared;
                        if (this.clearanceFilter === 'Cleared') return e.cleared;
                        return true;
                    });
                },
                get clearanceRows() {
                    return this.clearanceVisible.map(e => {
                        const cleared = e.cleared;
                        const blocked = !cleared && e.c.balance > 0;
                        return {
                            sid: e.r.sid, name: e.r.name, level: e.r.level,
                            charged: peso(e.c.charged), paid: peso(e.c.paid),
                            balance: peso(e.c.balance), balColor: e.c.balance > 0 ? '#b91c1c' : '#15803d',
                            remark: e.r.remark || (e.c.balance > 0 ? 'Outstanding canteen balance' : ''),
                            tgLabel: cleared ? 'Cleared' : (blocked ? 'Balance due' : 'Sign off'),
                            tgIcon: cleared ? 'solar:check-read-bold' : (blocked ? 'solar:lock-keyhole-minimalistic-bold' : 'solar:verified-check-bold'),
                            tgBg: cleared ? '#f0fdf4' : (blocked ? '#f1f5f9' : '#0d4c8f'),
                            tgFg: cleared ? '#15803d' : (blocked ? '#94a3b8' : '#fff'),
                            tgBorder: cleared ? '#bbf7d0' : (blocked ? '#e2e8f0' : '#0d4c8f'),
                            toggleTitle: cleared ? 'Revert canteen sign-off' : (blocked ? 'Balance outstanding — override available' : 'Sign off canteen clearance'),
                        };
                    });
                },

                get confirmOpen() { return !!this.confirm; },
                closeConfirm() { this.confirm = null; },
                get confirmSubjectRow() { return this.confirm && this.confirm.sid ? ROSTER.find(x => x.sid === this.confirm.sid) : null; },
                get confirmTitle() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') return 'Clear all zero-balance accounts?';
                    return this.confirm.kind === 'revert' ? 'Revert this clearance to Pending?' : 'Issue canteen clearance?';
                },
                get confirmBody() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') {
                        return this.eligibleCount + ' accounts with a zero balance will be signed off at once. Each sign-off is logged and released to the Registrar immediately.';
                    }
                    const r = this.confirmSubjectRow || {};
                    if (this.confirm.kind === 'revert') return 'Reverting ' + r.name + ' to Pending will block document release until the canteen sign-off is issued again. The reversal is logged.';
                    return 'This confirms ' + r.name + "'s canteen account carries no outstanding balance. The Registrar and the parent portal see the cleared status right away.";
                },
                get confirmSubject() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') return 'Bulk canteen sign-off';
                    const r = this.confirmSubjectRow || {};
                    return r.name + ' · ' + r.sid;
                },
                get confirmMeta() {
                    if (!this.confirm || this.confirm.kind === 'bulk') return 'Teresita M. Gomez · Canteen Office';
                    const r = this.confirmSubjectRow || {};
                    return r.level + ' · outstanding ' + peso(this.calc(r).balance);
                },
                get confirmIcon() { return this.confirm && this.confirm.kind === 'revert' ? 'solar:undo-left-round-bold' : 'solar:verified-check-bold'; },
                get confirmIconBg() { return this.confirm && this.confirm.kind === 'revert' ? '#fffbeb' : '#f0fdf4'; },
                get confirmIconFg() { return this.confirm && this.confirm.kind === 'revert' ? '#a16207' : '#15803d'; },
                get confirmBtnLabel() { return this.confirm && this.confirm.kind === 'revert' ? 'Revert to Pending' : 'Confirm clearance'; },
                get confirmBtnBg() { return this.confirm && this.confirm.kind === 'revert' ? '#a16207' : '#15803d'; },
                get confirmNeedsReason() {
                    if (!this.confirm || this.confirm.kind !== 'clear') return false;
                    const r = this.confirmSubjectRow;
                    return !!(r && this.calc(r).balance > 0);
                },
                get confirmBtnDisabled() { return this.confirmNeedsReason && !this.overrideReason; },

                get docTarget() { return this.find(this.docSid) || ROSTER[0]; },
                get docCalc() { return this.calc(this.docTarget); },
                get docInputValue() { return this.docDropdownOpen ? this.docQuery : (this.docTarget.name + ' · ' + this.docTarget.level); },
                get docStudentOptions() {
                    const dq = (this.docQuery || '').trim().toLowerCase();
                    return ROSTER.filter(r => !dq || r.name.toLowerCase().includes(dq) || r.sid.toLowerCase().includes(dq)).map(r => ({ sid: r.sid, label: r.name + ' · ' + r.level }));
                },
                get docNoMatch() { return !this.docStudentOptions.length; },
                pickDocStudent(sid) { this.docSid = sid; this.docQuery = ''; this.docDropdownOpen = false; },
                get docStudentLine() { const t = this.docTarget; return t.name + ' · ' + t.level + ' · ' + t.sid; },
                get docLines() {
                    const c = this.docCalc;
                    return [
                        { label: 'Charged this quarter', value: peso(c.charged), color: '#334155' },
                        { label: 'Paid / topped up', value: peso(c.paid), color: '#15803d' },
                        { label: 'Outstanding balance', value: peso(c.balance), color: c.balance > 0 ? '#b91c1c' : '#15803d' },
                        { label: 'Canteen clearance', value: this.isCleared(this.docTarget) ? 'Cleared' : 'Pending', color: this.isCleared(this.docTarget) ? '#15803d' : '#a16207' },
                    ];
                },
                issueDoc() {
                    const no = (this.docType === 'Canteen Account Statement' ? 'CAS-' : 'CNB-') + String(this.docSeq).padStart(4, '0');
                    this.docs.unshift({ type: this.docType, student: this.docTarget.name, date: TODAY, no });
                    this.docSeq += 1;
                    this.flash(this.docType + ' issued for ' + this.docTarget.name.split(' ')[0]);
                },

                togglePref(key) { this.prefs[key] = !this.prefs[key]; },
            };
        }
    </script>

    <div x-data="canteenPortalData()" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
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
                        <span class="text-[11px] font-semibold text-[#2080C2] dark:text-mmsc-sky">Canteen</span>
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
                                <div class="text-[11px] text-slate-400" x-text="profile.email + ' · Canteen Office'"></div>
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
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Counter transactions today</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Top-ups and meal charges recorded at the canteen window</div>
                                </div>
                                <button @click="go('post')" class="flex h-8.25 flex-none items-center gap-1.5 rounded-lg border-none bg-mmsc-blue px-3.25 text-xs font-semibold text-white cursor-pointer">
                                    <iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>Post transaction
                                </button>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-190 border-collapse text-[12.5px]">
                                    <thead>
                                        <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                            <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Ticket no.</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Student</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Particular</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Mode</th>
                                            <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="t in todayTxRows" :key="t.ref">
                                            <tr class="border-t border-slate-100 dark:border-slate-700">
                                                <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white" x-text="t.ref"></td>
                                                <td class="px-3 py-3 text-slate-700 dark:text-slate-200" x-text="t.student"></td>
                                                <td class="px-3 py-3 text-slate-500" x-text="t.particular"></td>
                                                <td class="px-3 py-3 text-slate-500" x-text="t.mode"></td>
                                                <td class="px-5 py-3 text-right font-bold" :style="'color:' + t.amtColor" x-text="t.amount"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                                <div x-show="!todayTxRows.length" x-cloak class="px-5 py-6.5 text-center text-xs text-slate-400">No transactions posted yet today</div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4">
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Largest outstanding balances</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Canteen sign-off stays on hold until settled</div>
                                </div>
                                <div class="flex flex-col px-5 pb-4 pt-1">
                                    <template x-for="b in topBalances" :key="b.sid">
                                        <button @click="openBalanceRow(b.sid)" class="flex w-full items-center gap-3 border-b border-[#f8fafc] py-2.75 text-left last:border-0 dark:border-slate-700" style="background:transparent;border-left:none;border-right:none;border-top:none;cursor:pointer">
                                            <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-[#fef2f2] text-[11px] font-bold text-[#b91c1c]" x-text="b.ini"></div>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="b.name"></div>
                                                <div class="text-[11px] text-slate-400" x-text="b.level"></div>
                                            </div>
                                            <div class="flex-none text-[13px] font-bold text-[#b91c1c]" x-text="b.balance"></div>
                                        </button>
                                    </template>
                                    <div x-show="!topBalances.length" x-cloak class="py-4 text-center text-xs text-slate-400">Every account is settled</div>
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
                                                <div class="text-[12.5px] font-bold text-[#9a3412] [font-variant-numeric:tabular-nums]" x-text="w.balance"></div>
                                                <div class="mt-0.25 text-[10.5px] font-bold" :style="'color:' + w.tagFg" x-text="w.dashTag"></div>
                                            </div>
                                        </div>
                                    </template>
                                    <div x-show="wdQueueEmpty" x-cloak class="py-4.5 text-center text-xs text-[#a16207]">No withdrawal tasks routed to the Canteen.</div>
                                    <button @click="go('clearance')" class="mt-3 flex h-8.5 items-center justify-center gap-1.75 rounded-lg border border-[#fdba74] bg-white text-xs font-semibold text-[#c2410c] cursor-pointer">
                                        <iconify-icon icon="solar:arrow-right-linear" width="14"></iconify-icon>Open Canteen Clearance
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

                {{-- CHARGE ACCOUNTS --}}
                <div x-show="screen === 'accounts'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex h-8.5 min-w-60 max-w-85 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search name or student no.." class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-200">
                        </div>
                        <template x-for="f in ['All', 'On hold', 'Cleared']" :key="f">
                            <button @click="acctFilter = f" :class="acctFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400" x-text="acctCountLabel"></span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-205 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Student</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Account type</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Charged</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Paid / topped up</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Balance</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Clearance</th>
                                        <th class="px-5 py-2.75"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in acctRows" :key="r.sid">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white" x-text="r.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="r.sid + ' · ' + r.level"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="r.plan"></td>
                                            <td class="px-3 py-3 text-right text-slate-500" x-text="r.charged"></td>
                                            <td class="px-3 py-3 text-right font-semibold text-[#15803d]" x-text="r.paid"></td>
                                            <td class="px-3 py-3 text-right font-bold" :style="'color:' + r.balColor" x-text="r.balance"></td>
                                            <td class="px-3 py-3">
                                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11.5px] font-bold" :style="'background:' + r.clrBg + ';color:' + r.clrFg">
                                                    <span class="h-1.5 w-1.5 rounded-full" :style="'background:' + r.clrFg"></span><span x-text="r.clearance"></span>
                                                </span>
                                            </td>
                                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                                <button @click="postFor(r.sid)" class="h-7.5 rounded-lg border-none bg-mmsc-blue px-2.75 text-[11.5px] font-semibold text-white cursor-pointer">Post entry</button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div x-show="!acctRows.length" x-cloak class="px-5 py-9 text-center text-[12.5px] text-slate-400">No students match this filter</div>
                    </div>
                </div>

                {{-- POST TRANSACTION --}}
                <div x-show="screen === 'post'" x-cloak class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[400px_1fr]">
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Post a canteen transaction</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Top-ups, over-the-counter payments, or meal charges applied to an account</div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4.5">
                            <div class="relative flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Student</span>
                                <div class="relative">
                                    <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                    <input
                                        x-model="payQuery"
                                        @focus="payDropdownOpen = true"
                                        @blur="setTimeout(() => payDropdownOpen = false, 150)"
                                        :placeholder="payTarget.name + ' · ' + payTarget.level"
                                        class="h-9.5 w-full rounded-lg border border-slate-200 bg-[#f8fafc] pl-8 pr-7.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"
                                    >
                                    <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="pointer-events-none absolute right-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                </div>
                                <div x-show="payDropdownOpen" x-cloak class="absolute top-full z-20 mt-1 max-h-50 w-full overflow-y-auto rounded-[9px] border border-slate-200 bg-white p-1.25 shadow-[0_12px_28px_-6px_rgba(15,23,42,.18)] dark:border-slate-600 dark:bg-slate-800">
                                    <template x-for="o in payStudentOptions" :key="o.sid">
                                        <button @mousedown.prevent="pickPayStudent(o.sid)" class="block w-full rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] text-slate-800 cursor-pointer hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-700" x-text="o.label"></button>
                                    </template>
                                    <div x-show="payNoMatch" class="px-2.5 py-2.25 text-[11.5px] text-slate-400">No student matches that search</div>
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5 rounded-[9px] border border-[#eef2f7] bg-[#f8fafc] px-3.5 py-3 dark:border-slate-700 dark:bg-slate-900">
                                <template x-for="b in payTargetBreakdown" :key="b.label">
                                    <div class="flex items-center justify-between text-[11.5px]">
                                        <span class="text-slate-500 dark:text-slate-400" x-text="b.label"></span>
                                        <span class="font-bold" :style="'color:' + b.color" x-text="b.value"></span>
                                    </div>
                                </template>
                            </div>
                            <label class="flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Particular</span>
                                <select x-model="payParticular" class="h-9.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                    <option value="Top-up">Top-up (adds to balance available)</option>
                                    <option value="Payment">Payment (settles outstanding tab)</option>
                                    <option value="Meal charge">Meal charge (adds to outstanding tab)</option>
                                </select>
                            </label>
                            <div class="grid grid-cols-2 gap-2.5">
                                <label class="flex flex-col gap-1.5">
                                    <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Amount (₱)</span>
                                    <input x-model="payAmount" placeholder="0.00" inputmode="numeric" class="h-9.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                </label>
                                <label class="flex flex-col gap-1.5">
                                    <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Mode</span>
                                    <select x-model="payMode" class="h-9.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                        <option value="Cash">Cash</option>
                                        <option value="GCash">GCash</option>
                                        <option value="Parent portal top-up">Parent portal top-up</option>
                                    </select>
                                </label>
                            </div>
                            <label class="flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Remark (optional)</span>
                                <input x-model="payRemark" placeholder="e.g. Weekly allowance top-up" class="h-9.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            </label>
                            <button @click="postTransaction()" :style="'background:' + postBtnBg + ';cursor:' + postBtnCursor" class="flex h-10 items-center justify-center gap-2 rounded-[9px] border-none text-[12.5px] font-bold text-white">
                                <iconify-icon icon="solar:check-circle-bold" width="15"></iconify-icon>Post &amp; issue ticket
                            </button>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white" x-text="payTargetName"></div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="payTargetLevel"></div>
                        </div>
                        <div class="flex flex-col px-5 pb-4 pt-1">
                            <template x-for="(h, i) in payTargetHistory" :key="i">
                                <div class="flex items-center gap-3 border-b border-[#f8fafc] py-2.5 last:border-0 dark:border-slate-700">
                                    <div class="flex h-7 w-7 flex-none items-center justify-center rounded-lg" :style="'background:' + h.iconBg">
                                        <iconify-icon :icon="h.icon" width="14" :style="'color:' + h.iconFg"></iconify-icon>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs font-semibold text-slate-900 dark:text-white" x-text="h.particular"></div>
                                        <div class="mt-0.25 text-[11px] text-slate-400" x-text="h.date + ' · ' + h.mode + ' · ' + h.ref"></div>
                                    </div>
                                    <span class="flex-none text-[12.5px] font-bold" :style="'color:' + h.amtColor" x-text="h.amount"></span>
                                </div>
                            </template>
                            <div x-show="noPayHistory" x-cloak class="py-5 text-center text-xs text-slate-400">No transactions recorded yet</div>
                        </div>
                    </div>
                </div>

                {{-- CANTEEN CLEARANCE --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:verified-check-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">Canteen sign-off is one of seven department clearances — Accounting, Registrar, Canteen, Guidance, Librarian, School Head and the Class Adviser — the Registrar needs before releasing report cards or a Certificate of Enrolment each quarter. Toggle a student to <strong>Cleared</strong> once the canteen account carries no outstanding balance.</div>
                        <button @click="clearAllEligible()" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg border-none bg-mmsc-blue px-3.5 text-xs font-semibold text-white cursor-pointer">
                            <iconify-icon icon="solar:check-read-bold" width="15"></iconify-icon>Clear all zero-balance (<span x-text="eligibleCount"></span>)
                        </button>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-[#fff7ed]">
                        <div class="flex flex-wrap items-center gap-3 border-b border-[#fed7aa] px-5 py-3.75">
                            <iconify-icon icon="solar:forbidden-circle-bold" width="19" class="flex-none text-[#c2410c]"></iconify-icon>
                            <div class="min-w-60 flex-1">
                                <div class="text-[13px] font-bold text-[#9a3412]">Withdrawal Clearance Tasks</div>
                                <div class="mt-0.5 text-[11.5px] leading-relaxed text-[#a16207]">Routed by the Registrar when a learner withdraws. The Canteen is one of five offices — Librarian, Canteen, Guidance, Accounting, School Head — that must sign off before the withdrawal finalizes. Once all five sign off, the record moves to Withdrawn / Transferred Out.</div>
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
                                        <div class="text-[10px] font-bold uppercase tracking-[.05em] text-slate-400">Outstanding balance</div>
                                        <div class="mt-0.5 text-sm font-bold [font-variant-numeric:tabular-nums]" :style="'color:' + w.balColor" x-text="w.balance"></div>
                                    </div>
                                    <button @click="toggleWithdrawal(w)" :title="w.btnTitle" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg px-3.5 text-xs font-semibold" :style="'border:1px solid ' + w.btnBorder + ';background:' + w.btnBg + ';color:' + w.btnFg + ';cursor:' + w.btnCursor">
                                        <iconify-icon :icon="w.btnIcon" width="14"></iconify-icon><span x-text="w.btnLabel"></span>
                                    </button>
                                </div>
                            </template>
                            <div x-show="wdQueueEmpty" x-cloak class="bg-white px-5 py-6.5 text-center text-[12.5px] text-slate-400">No withdrawal clearance tasks routed to the Canteen.</div>
                        </div>
                        <div class="flex items-start gap-2.25 bg-[#fffbeb] px-5 py-2.75">
                            <iconify-icon icon="solar:info-circle-linear" width="14" class="mt-0.5 flex-none text-[#a16207]"></iconify-icon>
                            <div class="text-[10.5px] leading-relaxed text-[#a16207]">The canteen tab must read zero before sign-off. The Canteen may override for a documented reason; overrides are logged and visible to the Registrar and Accounting.</div>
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
                            <table class="w-full min-w-190 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Student</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Charged</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Paid</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Balance</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Remarks</th>
                                        <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Canteen sign-off</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="c in clearanceRows" :key="c.sid">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white" x-text="c.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="c.sid + ' · ' + c.level"></div>
                                            </td>
                                            <td class="px-3 py-3 text-right text-slate-500" x-text="c.charged"></td>
                                            <td class="px-3 py-3 text-right font-semibold text-[#15803d]" x-text="c.paid"></td>
                                            <td class="px-3 py-3 text-right font-bold" :style="'color:' + c.balColor" x-text="c.balance"></td>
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
                        <div x-show="!clearanceRows.length" x-cloak class="px-5 py-9 text-center text-[12.5px] text-slate-400">No students match this filter</div>
                    </div>
                </div>

                {{-- CERTIFICATIONS --}}
                <div x-show="screen === 'documents'" x-cloak class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Issue a canteen certification</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Prints from the encoded charge account — no figures are typed by hand</div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4.5">
                            <div class="relative flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Student</span>
                                <div class="relative">
                                    <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                    <input
                                        x-model="docQuery"
                                        @focus="docDropdownOpen = true"
                                        @blur="setTimeout(() => docDropdownOpen = false, 150)"
                                        :placeholder="docTarget.name + ' · ' + docTarget.level"
                                        class="h-9.5 w-full rounded-lg border border-slate-200 bg-[#f8fafc] pl-8 pr-7.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"
                                    >
                                    <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="pointer-events-none absolute right-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                </div>
                                <div x-show="docDropdownOpen" x-cloak class="absolute top-full z-20 mt-1 max-h-50 w-full overflow-y-auto rounded-[9px] border border-slate-200 bg-white p-1.25 shadow-[0_12px_28px_-6px_rgba(15,23,42,.18)] dark:border-slate-600 dark:bg-slate-800">
                                    <template x-for="o in docStudentOptions" :key="o.sid">
                                        <button @mousedown.prevent="pickDocStudent(o.sid)" class="block w-full rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] text-slate-800 cursor-pointer hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-700" x-text="o.label"></button>
                                    </template>
                                    <div x-show="docNoMatch" class="px-2.5 py-2.25 text-[11.5px] text-slate-400">No student matches that search</div>
                                </div>
                            </div>
                            <label class="flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Document</span>
                                <select x-model="docType" class="h-9.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                    <option value="Canteen Account Statement">Canteen Account Statement</option>
                                    <option value="Certificate of No Outstanding Balance">Certificate of No Outstanding Balance</option>
                                </select>
                            </label>
                            <div class="rounded-[11px] border border-dashed border-slate-200 bg-[#fcfdff] p-4.5 dark:border-slate-600 dark:bg-slate-900">
                                <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3 dark:border-slate-700">
                                    <x-mmsc-logo class="h-7.5 w-7.5 flex-none" />
                                    <div>
                                        <div class="text-xs font-bold text-mmsc-blue">Messiah Montessori School of Cavite</div>
                                        <div class="text-[10px] text-slate-400">Canteen Office · S.Y. 2026–2027</div>
                                    </div>
                                </div>
                                <div class="mb-0.75 mt-3.25 text-[13px] font-bold text-slate-900 dark:text-white" x-text="docType"></div>
                                <div class="mb-3 text-[11.5px] text-slate-500 dark:text-slate-400" x-text="docStudentLine"></div>
                                <div class="flex flex-col gap-1.75">
                                    <template x-for="l in docLines" :key="l.label">
                                        <div class="flex items-center justify-between text-[11.5px]">
                                            <span class="text-slate-500 dark:text-slate-400" x-text="l.label"></span>
                                            <span class="font-bold [font-variant-numeric:tabular-nums]" :style="'color:' + l.color" x-text="l.value"></span>
                                        </div>
                                    </template>
                                </div>
                                <div class="mt-3.5 border-t border-slate-100 pt-2.75 text-[10.5px] leading-relaxed text-slate-400 dark:border-slate-700">Issued by <span x-text="profile.name"></span>, Canteen Officer. Valid only as a statement of recorded status.</div>
                            </div>
                            <button @click="issueDoc()" class="flex h-10 items-center justify-center gap-2 rounded-[9px] border-none bg-mmsc-blue text-[12.5px] font-bold text-white cursor-pointer">
                                <iconify-icon icon="solar:printer-bold" width="15"></iconify-icon>Generate &amp; log issuance
                            </button>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Recently issued</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Logged automatically for audit</div>
                        </div>
                        <div class="flex flex-col px-5 pb-4 pt-2">
                            <template x-for="d in docs.slice(0, 6)" :key="d.no">
                                <div class="flex items-center gap-3 border-b border-[#f8fafc] py-3 last:border-0 dark:border-slate-700">
                                    <div class="flex h-8 w-8 flex-none items-center justify-center rounded-lg bg-[#eff6ff] dark:bg-slate-900">
                                        <iconify-icon icon="solar:document-text-bold" width="16" class="text-mmsc-blue"></iconify-icon>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="d.type"></div>
                                        <div class="text-[11px] text-slate-400" x-text="d.student + ' · ' + d.date"></div>
                                    </div>
                                    <span class="flex-none text-[11px] font-bold text-slate-400" x-text="d.no"></span>
                                </div>
                            </template>
                        </div>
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
                                <span class="rounded-full bg-[#fef3c7] px-2.75 py-1 text-[11px] font-bold text-[#a16207]">Canteen Officer</span>
                                <span class="rounded-full bg-[#f0fdf4] px-2.75 py-1 text-[11px] font-bold text-[#15803d]">Active</span>
                            </div>
                        </div>
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-3.75 text-[13px] font-semibold text-slate-900 dark:border-slate-700 dark:text-white">Account details</div>
                            <div class="px-5 pb-4 pt-2">
                                <template x-for="f in [
                                    { label: 'Employee no.', value: 'MMSC-EMP-0139' },
                                    { label: 'Office', value: 'Canteen / Food Service Office' },
                                    { label: 'Role', value: 'Canteen Officer' },
                                    { label: 'Reports to', value: 'Fr. Ramon P. Dizon' },
                                    { label: 'Contact', value: '0917 662 4410' },
                                    { label: 'Last sign-in', value: 'Today, 6:48 AM' },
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
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Confirm before voiding an entry</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Voids still require Admin authorisation to take effect</div>
                                    </div>
                                    <button @click="togglePref('confirmVoid')" :class="prefs.confirmVoid ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                                <div class="flex items-center gap-3.5 border-b border-[#f8fafc] py-3.25 dark:border-slate-700">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Auto-print ticket after posting</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Sends the transaction ticket straight to the counter printer</div>
                                    </div>
                                    <button @click="togglePref('autoPrint')" :class="prefs.autoPrint ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                                <div class="flex items-center gap-3.5 border-b border-[#f8fafc] py-3.25 dark:border-slate-700">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Notify parent on balance change</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Pushes the new balance to the Parent Portal immediately</div>
                                    </div>
                                    <button @click="togglePref('notifyParent')" :class="prefs.notifyParent ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                                <div class="flex items-center gap-3.5 py-3.25">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Notify Registrar on clearance change</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Alerts records when an account is cleared or reverted</div>
                                    </div>
                                    <button @click="togglePref('notifyRegistrar')" :class="prefs.notifyRegistrar ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Transaction ticket series</div>
                            </div>
                            <div class="grid grid-cols-3 gap-3.5 px-5 py-4.5">
                                <template x-for="s in seriesCards" :key="s.label">
                                    <div>
                                        <div class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400" x-text="s.label"></div>
                                        <div class="mt-0.75 text-sm font-bold text-slate-900 dark:text-white" x-text="s.value"></div>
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
                    <div class="mb-2 text-[11.5px] font-bold text-[#b91c1c]">Outstanding balance override — select a reason:</div>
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
