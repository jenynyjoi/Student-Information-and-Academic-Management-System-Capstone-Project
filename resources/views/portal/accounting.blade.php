@php
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:widget-5-bold', 'label' => 'Dashboard', 'count' => null],
    ]],
    ['title' => 'Collections', 'items' => [
        ['tab' => 'admission', 'icon' => 'solar:user-plus-bold', 'label' => 'Admission Payments', 'count' => null],
        // Non-tuition charges other offices raise. Real data — today the
        // Library's lost and damaged materials.
        ['tab' => 'charges', 'icon' => 'solar:clipboard-list-bold', 'label' => 'Other Charges', 'count' => null],
        ['tab' => 'ledgers', 'icon' => 'solar:bill-list-bold', 'label' => 'Student Ledgers', 'count' => null],
        ['tab' => 'payments', 'icon' => 'solar:card-recive-bold', 'label' => 'Record Payment', 'count' => null],
        ['tab' => 'drawer', 'icon' => 'solar:safe-2-bold', 'label' => 'Daily Collection', 'count' => null],
    ]],
    ['title' => 'Sign-off', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:verified-check-bold', 'label' => 'Financial Clearance', 'count' => null],
    ]],
];
@endphp
<x-layout title="Accounting Portal — myMMSC" body-class="font-poppins">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
        <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    </x-slot:head>

    <script>
        function accountingPortalData() {
            const ROSTER = [
                { sid: '2024-0148', name: 'Rafael M. Aguilar', level: 'Grade 10 – Rizal', plan: 'Quarterly', t: 48500, tp: 24000, m: 8200, mp: 8200, p: 500, pp: 0, voucher: 'ESC', vAmt: 9000, cert: 'ESC-26-004812', vStatus: 'Submitted', remark: '3rd & 4th quarter instalments unpaid' },
                { sid: '2023-0091', name: 'Hannah Mae B. Solis', level: 'Grade 9 – Del Pilar', plan: 'Annual', t: 46800, tp: 46800, m: 7900, mp: 7900, p: 500, pp: 500, voucher: 'None', vAmt: 0, cert: '—', vStatus: '—', remark: 'Fully settled Jun 14' },
                { sid: '2022-0233', name: 'Joaquin R. Villamor', level: 'Grade 12 – STEM A', plan: 'Semestral', t: 62000, tp: 31000, m: 11400, mp: 11400, p: 500, pp: 500, voucher: 'SHS', vAmt: 17500, cert: 'SHS-26-11930', vStatus: 'Credited', remark: '2nd semester due Nov 15' },
                { sid: '2025-0402', name: 'Andrea Nicole T. Lim', level: 'Grade 7 – St. Agnes', plan: 'Monthly', t: 44200, tp: 44200, m: 7400, mp: 7400, p: 500, pp: 500, voucher: 'None', vAmt: 0, cert: '—', vStatus: '—', remark: '' },
                { sid: '2024-0317', name: 'Miguel Antonio C. Perez', level: 'Grade 11 – ABM B', plan: 'Quarterly', t: 59500, tp: 42000, m: 10800, mp: 10800, p: 500, pp: 500, voucher: 'SHS', vAmt: 17500, cert: 'SHS-26-11884', vStatus: 'For filing', remark: 'Voucher certificate not yet submitted' },
                { sid: '2023-0176', name: 'Krizzia Mae D. Ocampo', level: 'Grade 8 – Bonifacio', plan: 'Monthly', t: 45500, tp: 41000, m: 7600, mp: 7600, p: 500, pp: 500, voucher: 'ESC', vAmt: 9000, cert: 'ESC-26-004901', vStatus: 'Credited', remark: 'One monthly instalment behind' },
                { sid: '2021-0058', name: 'Paulo Enrique S. Bautista', level: 'Grade 12 – HUMSS', plan: 'Annual', t: 61200, tp: 61200, m: 11100, mp: 11100, p: 500, pp: 500, voucher: 'SHS', vAmt: 17500, cert: 'SHS-26-11702', vStatus: 'Credited', remark: 'Cleared for graduation requirements' },
                { sid: '2025-0455', name: 'Sofia Elena V. Marquez', level: 'Grade 7 – St. Clare', plan: 'Quarterly', t: 44200, tp: 22100, m: 7400, mp: 3700, p: 500, pp: 0, voucher: 'None', vAmt: 0, cert: '—', vStatus: '—', remark: 'Promissory note filed, due Aug 15' },
                { sid: '2024-0201', name: 'Gabriel Luis A. Reyes', level: 'Grade 10 – Mabini', plan: 'Monthly', t: 48500, tp: 48500, m: 8200, mp: 8200, p: 500, pp: 500, voucher: 'ESC', vAmt: 9000, cert: 'ESC-26-004776', vStatus: 'Credited', remark: '' },
                { sid: '2023-0288', name: 'Bianca Therese L. Gonzales', level: 'Grade 9 – Rizal', plan: 'Quarterly', t: 46800, tp: 35100, m: 7900, mp: 7900, p: 500, pp: 500, voucher: 'None', vAmt: 0, cert: '—', vStatus: '—', remark: '4th quarter instalment outstanding' },
                { sid: '2022-0119', name: 'Daniel Josef P. Cruz', level: 'Grade 11 – STEM B', plan: 'Semestral', t: 59500, tp: 59500, m: 10800, mp: 10800, p: 500, pp: 500, voucher: 'SHS', vAmt: 17500, cert: 'SHS-26-11815', vStatus: 'Credited', remark: '' },
                { sid: '2025-0488', name: 'Althea Marie R. Domingo', level: 'Grade 8 – St. Agnes', plan: 'Monthly', t: 45500, tp: 45500, m: 7600, mp: 7600, p: 500, pp: 0, voucher: 'None', vAmt: 0, cert: '—', vStatus: '—', remark: 'PTA dues unpaid' },
            ];

            const SEED_TX = [
                { ref: 'OR-26-04918', sid: '2024-0201', particular: 'Tuition', mode: 'Cash', amount: 12125, date: 'Jul 30, 2026' },
                { ref: 'OR-26-04917', sid: '2023-0176', particular: 'Tuition', mode: 'Deposit slip', amount: 4550, date: 'Jul 30, 2026' },
                { ref: 'OR-26-04916', sid: '2025-0488', particular: 'Miscellaneous', mode: 'Cash', amount: 7600, date: 'Jul 30, 2026' },
                { ref: 'OR-26-04915', sid: '2022-0119', particular: 'Tuition', mode: 'Cheque', amount: 29750, date: 'Jul 30, 2026' },
                { ref: 'OR-26-04914', sid: '2021-0058', particular: 'PTA dues', mode: 'Cash', amount: 500, date: 'Jul 30, 2026' },
                { ref: 'OR-26-04902', sid: '2023-0091', particular: 'Tuition', mode: 'Deposit slip', amount: 23400, date: 'Jul 29, 2026' },
                { ref: 'OR-26-04898', sid: '2025-0402', particular: 'Miscellaneous', mode: 'Cash', amount: 7400, date: 'Jul 29, 2026' },
                { ref: 'OR-26-04780', sid: '2024-0148', particular: 'Tuition', mode: 'Cash', amount: 24000, date: 'Jun 5, 2026' },
                { ref: 'OR-26-04781', sid: '2024-0148', particular: 'Miscellaneous', mode: 'Deposit slip', amount: 8200, date: 'Jun 12, 2026' },
                { ref: 'OR-26-04782', sid: '2023-0091', particular: 'Tuition', mode: 'Deposit slip', amount: 23400, date: 'Jun 5, 2026' },
                { ref: 'OR-26-04783', sid: '2023-0091', particular: 'Miscellaneous', mode: 'Cheque', amount: 7900, date: 'Jun 12, 2026' },
                { ref: 'OR-26-04784', sid: '2023-0091', particular: 'PTA dues', mode: 'Cash', amount: 500, date: 'Jun 19, 2026' },
                { ref: 'OR-26-04785', sid: '2022-0233', particular: 'Tuition', mode: 'Cheque', amount: 31000, date: 'Jun 5, 2026' },
                { ref: 'OR-26-04786', sid: '2022-0233', particular: 'Miscellaneous', mode: 'Cash', amount: 11400, date: 'Jun 12, 2026' },
                { ref: 'OR-26-04787', sid: '2022-0233', particular: 'PTA dues', mode: 'Deposit slip', amount: 500, date: 'Jun 19, 2026' },
                { ref: 'OR-26-04788', sid: '2025-0402', particular: 'Tuition', mode: 'Cash', amount: 44200, date: 'Jun 5, 2026' },
                { ref: 'OR-26-04789', sid: '2025-0402', particular: 'PTA dues', mode: 'Cheque', amount: 500, date: 'Jun 12, 2026' },
                { ref: 'OR-26-04790', sid: '2024-0317', particular: 'Tuition', mode: 'Deposit slip', amount: 42000, date: 'Jun 5, 2026' },
                { ref: 'OR-26-04791', sid: '2024-0317', particular: 'Miscellaneous', mode: 'Cheque', amount: 10800, date: 'Jun 12, 2026' },
                { ref: 'OR-26-04792', sid: '2024-0317', particular: 'PTA dues', mode: 'Cash', amount: 500, date: 'Jun 19, 2026' },
                { ref: 'OR-26-04793', sid: '2023-0176', particular: 'Tuition', mode: 'Cheque', amount: 36450, date: 'Jun 5, 2026' },
                { ref: 'OR-26-04794', sid: '2023-0176', particular: 'Miscellaneous', mode: 'Cash', amount: 7600, date: 'Jun 12, 2026' },
                { ref: 'OR-26-04795', sid: '2023-0176', particular: 'PTA dues', mode: 'Deposit slip', amount: 500, date: 'Jun 19, 2026' },
                { ref: 'OR-26-04796', sid: '2021-0058', particular: 'Tuition', mode: 'Cash', amount: 61200, date: 'Jun 5, 2026' },
                { ref: 'OR-26-04797', sid: '2021-0058', particular: 'Miscellaneous', mode: 'Deposit slip', amount: 11100, date: 'Jun 12, 2026' },
                { ref: 'OR-26-04798', sid: '2025-0455', particular: 'Tuition', mode: 'Deposit slip', amount: 22100, date: 'Jun 5, 2026' },
                { ref: 'OR-26-04799', sid: '2025-0455', particular: 'Miscellaneous', mode: 'Cheque', amount: 3700, date: 'Jun 12, 2026' },
                { ref: 'OR-26-04800', sid: '2024-0201', particular: 'Tuition', mode: 'Cheque', amount: 36375, date: 'Jun 5, 2026' },
                { ref: 'OR-26-04801', sid: '2024-0201', particular: 'Miscellaneous', mode: 'Cash', amount: 8200, date: 'Jun 12, 2026' },
                { ref: 'OR-26-04802', sid: '2024-0201', particular: 'PTA dues', mode: 'Deposit slip', amount: 500, date: 'Jun 19, 2026' },
                { ref: 'OR-26-04803', sid: '2023-0288', particular: 'Tuition', mode: 'Cash', amount: 35100, date: 'Jun 5, 2026' },
                { ref: 'OR-26-04804', sid: '2023-0288', particular: 'Miscellaneous', mode: 'Deposit slip', amount: 7900, date: 'Jun 12, 2026' },
                { ref: 'OR-26-04805', sid: '2023-0288', particular: 'PTA dues', mode: 'Cheque', amount: 500, date: 'Jun 19, 2026' },
                { ref: 'OR-26-04806', sid: '2022-0119', particular: 'Tuition', mode: 'Deposit slip', amount: 29750, date: 'Jun 5, 2026' },
                { ref: 'OR-26-04807', sid: '2022-0119', particular: 'Miscellaneous', mode: 'Cheque', amount: 10800, date: 'Jun 12, 2026' },
                { ref: 'OR-26-04808', sid: '2022-0119', particular: 'PTA dues', mode: 'Cash', amount: 500, date: 'Jun 19, 2026' },
                { ref: 'OR-26-04809', sid: '2025-0488', particular: 'Tuition', mode: 'Cheque', amount: 45500, date: 'Jun 5, 2026' },
            ];

            const DRAWER_HISTORY = [
                { date: 'Jul 29, 2026', opening: '₱5,000', collected: '₱138,600', count: '22', status: 'Reviewed' },
                { date: 'Jul 28, 2026', opening: '₱5,000', collected: '₱96,150', count: '17', status: 'Reviewed' },
                { date: 'Jul 27, 2026', opening: '₱5,000', collected: '₱204,300', count: '31', status: 'Reviewed' },
                { date: 'Jul 24, 2026', opening: '₱5,000', collected: '₱171,880', count: '28', status: 'Reviewed' },
                { date: 'Jul 23, 2026', opening: '₱5,000', collected: '₱88,400', count: '14', status: 'Reviewed' },
            ];

            // Real admission queue from AccountingPortalController. Everything
            // else on this portal is still the original static mockup.
            const ADMISSION = @json($admissionRowsRaw ?? []);
            const ADMISSION_STATS = @json($admissionStatsRaw ?? []);
            const PAY_METHODS = @json($paymentMethodsRaw ?? []);
            const ADM_URLS = {
                base: @json(url('accounting/admissions')),
                csrf: @json(csrf_token()),
            };

            /*
             * The non-tuition charge ledger — also real. Other offices post
             * assessments into it and only this screen settles them, which is
             * what keeps the Library from keeping a second record of who paid.
             *
             * Reassigned wholesale by `syncLedger()`, so it is seeded from this
             * const into a tracked property below rather than read from here.
             */
            // Note: no `?? [...]` default inside the directive below. Blade's
            // argument matcher breaks on a nested bracket in the expression and
            // emits PHP that only fails when the view is *executed* —
            // `view:cache` compiles it happily and the error surfaces as a 500
            // on the live page. The controller always supplies this key.
            const CHARGES = @json($chargeLedgerRaw);
            const CANTEEN_REQUESTS = @json($canteenRequestsRaw);
            const CHARGE_URLS = {
                base: @json(url('accounting/charges')),
                sync: @json(url('accounting/charges/sync')),
                canteenAdjustments: @json(url('accounting/canteen-adjustments')),
            };

            const SEED_DOCS = [
                { type: 'Confirmation of Fees', student: 'Joaquin R. Villamor', date: 'Jul 30, 2026', no: 'CF-0412' },
                { type: 'Statement of Account', student: 'Sofia Elena V. Marquez', date: 'Jul 29, 2026', no: 'SA-0388' },
                { type: 'Certificate of Full Payment', student: 'Hannah Mae B. Solis', date: 'Jul 29, 2026', no: 'FP-0177' },
                { type: 'Confirmation of Fees', student: 'Gabriel Luis A. Reyes', date: 'Jul 28, 2026', no: 'CF-0411' },
            ];

            const TODAY = 'Jul 30, 2026';
            const peso = (n) => '₱' + Math.round(n).toLocaleString('en-US');
            const V_STYLE = { 'For filing': ['#fef2f2', '#b91c1c'], 'Submitted': ['#fffbeb', '#a16207'], 'Credited': ['#f0fdf4', '#15803d'] };
            const NEXT_V = { 'For filing': 'Submitted', 'Submitted': 'Credited' };
            const TITLES = {
                dashboard: ['Finance Dashboard', 'Collections, receivables, and clearance standing for S.Y. 2026–2027'],
                ledgers: ['Student Ledgers', 'Assessed fees, payments received, and running balances'],
                payments: ['Record Payment', 'Encode over-the-counter collections and issue official receipts'],
                admission: ['Admission Payments', 'Down payments and fee agreements for applicants awaiting payment clearing'],
                charges: ['Other Charges', 'Non-tuition assessments raised by other offices — only Accounting settles them'],
                vouchers: ['Vouchers & Subsidies', 'ESC and SHS voucher filing, submission, and crediting'],
                clearance: ['Financial Clearance', 'Toggle each student Cleared or Pending for the finance sign-off'],
                documents: ['Fee Certifications', 'Confirmation of fees, statements of account, and full-payment certificates'],
                drawer: ['Daily Collection Report', 'Close the drawer and submit the day summary to Admin'],
                settings: ['Profile & Settings', 'Your account details, window preferences, and receipt series'],
            };

            return {
                screen: 'dashboard', collapsed: true, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
                userMenuOpen: false,
                query: '', ledgerFilter: 'All', clearanceFilter: 'All',
                tx: SEED_TX.slice(), orSeq: 4919,
                vouchers: {}, clearance: {}, openSid: '', admission: {}, confirm: null, overrideReason: '',
                paySid: '2024-0148', payQuery: '', payDropdownOpen: false, payParticular: 'Tuition', payAmount: '', payMode: 'Cash', payRemark: '',
                docSid: '2024-0148', docQuery: '', docDropdownOpen: false, docType: 'Confirmation of Fees', docs: SEED_DOCS.slice(), docSeq: 413,
                drawerClosed: false, toast: '', toastTimer: null,
                wdCleared: {},
                wdTasks: [
                    { sid: '2024-0148', date: '2026-08-11', reason: 'Transfer to another school', dest: 'ABC Academy, Dasmariñas City' },
                    { sid: '2023-0091', date: '2026-08-06', reason: 'Family relocation', dest: '' },
                ],
                prefs: { confirmVoid: true, autoPrint: true, notifyParent: true, notifyRegistrar: false },
                profile: { name: 'Annalyn P. Reyes', email: 'cashier@mmsc.edu.ph', ini: 'AR' },

                /*
                 * Other Charges — real data. A tracked property, not the closed
                 * -over const: a background sync reassigns it, and only a
                 * property Alpine's proxy watches re-renders when it does.
                 */
                _ledger: CHARGES,
                _canteenRequests: CANTEEN_REQUESTS,
                chargeQuery: '', chargeFilter: 'Open', chargeId: null, chargeAction: null,
                chargeBusy: false, chargeError: '',
                chargeForm: { amount: '', method: 'cash', reference_no: '', remarks: '', reason: '', authority: '' },
                adjId: null, adjAction: null, adjForm: { authority: '', authority_reference: '', note: '' },

                init() {
                    if (!window.MMSCRealtime) return;
                    window.MMSCRealtime.onSync('accounting.workspace');
                    window.MMSCRealtime.sync.register('accounting:charges', () => this.syncLedger());
                    window.MMSCRealtime.sync.register('accounting:adjustments', () => this.syncLedger());
                },

                /* --- Canteen corrections and waivers --- */

                get canteenQueue() { return this._canteenRequests.filter(r => r.pending); },
                get openAdj() { return this._canteenRequests.find(r => r.id === this.adjId) || null; },
                openAdjPanel(r) {
                    this.adjId = r.id;
                    this.adjAction = null;
                    this.adjForm = { authority: '', authority_reference: '', note: '' };
                    this.chargeError = '';
                },
                get adjNeedsAuthority() { return !!(this.openAdj && this.openAdj.kind === 'waiver'); },
                async decideAdjustment(decision) {
                    const r = this.openAdj;
                    if (!r) return;
                    const body = decision === 'approve'
                        ? { authority: this.adjForm.authority || null, authority_reference: this.adjForm.authority_reference || null, note: this.adjForm.note || null }
                        : { note: this.adjForm.note };
                    const res = await this.chargePost(`${CHARGE_URLS.canteenAdjustments}/${r.id}/${decision}`, body);
                    if (res && !res.error) {
                        if (res.canteen) this._canteenRequests = res.canteen.requests;
                        this.adjId = null;
                        this.adjAction = null;
                        this.flash(res.message);
                        return;
                    }
                    if (res) { this.chargeError = res.error; this.flash(res.error); }
                },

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

                go(screen, extra) { this.screen = screen; this.userMenuOpen = false; this.mobileSidebarOpen = false; if (extra) Object.assign(this, extra); },
                flash(msg) { this.toast = msg; clearTimeout(this.toastTimer); this.toastTimer = setTimeout(() => { this.toast = ''; }, 2600); },

                get pageTitle() { return (TITLES[this.screen] || TITLES.dashboard)[0]; },
                get pageSubtitle() { return (TITLES[this.screen] || TITLES.dashboard)[1]; },

                paidExtra(sid, particular) {
                    return this.tx.filter(t => t.sid === sid && t.particular === particular).reduce((a, b) => a + b.amount, 0);
                },
                voucherStatus(r) { return this.vouchers[r.sid] || r.vStatus; },
                calc(r) {
                    const credited = r.voucher !== 'None' && this.voucherStatus(r) === 'Credited' ? r.vAmt : 0;
                    const tuitionPaid = r.tp + this.paidExtra(r.sid, 'Tuition') + credited;
                    const miscPaid = r.mp + this.paidExtra(r.sid, 'Miscellaneous');
                    const ptaPaid = r.pp + this.paidExtra(r.sid, 'PTA dues');
                    const tDue = Math.max(0, r.t - tuitionPaid);
                    const mDue = Math.max(0, r.m - miscPaid);
                    const pDue = Math.max(0, r.p - ptaPaid);
                    const assessed = r.t + r.m + r.p;
                    const paid = Math.min(assessed, tuitionPaid + miscPaid + ptaPaid);
                    return { tDue, mDue, pDue, balance: tDue + mDue + pDue, assessed, paid, credited, tuitionPaid, miscPaid, ptaPaid };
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
                        this.flash(targets.length + ' students cleared — Registrar notified');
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
                get outstanding() { return this.enriched.reduce((a, e) => a + e.c.balance, 0); },
                get todayTx() { return this.tx.filter(x => x.date === TODAY); },
                get collectedToday() { return this.todayTx.reduce((a, b) => a + b.amount, 0); },
                nameOf(sid) { return (ROSTER.find(r => r.sid === sid) || {}).name || sid; },
                rosterBySid(sid) { return ROSTER.find(r => r.sid === sid); },
                get admWaiting() { return this.admissionQueue.filter(a => !a.cleared); },
                get voucherAll() { return ROSTER.filter(r => r.voucher !== 'None'); },
                get voucherCredited() { return this.enriched.filter(e => e.r.voucher !== 'None' && this.voucherStatus(e.r) === 'Credited'); },

                matches(e) {
                    const q = this.query.trim().toLowerCase();
                    return !q || e.r.name.toLowerCase().includes(q) || e.r.sid.toLowerCase().includes(q);
                },

                get ledgerVisible() {
                    return this.enriched.filter(e => {
                        if (!this.matches(e)) return false;
                        if (this.ledgerFilter === 'Outstanding') return e.c.balance > 0;
                        if (this.ledgerFilter === 'Fully paid') return e.c.balance === 0;
                        if (this.ledgerFilter === 'With subsidy') return e.r.voucher !== 'None';
                        return true;
                    });
                },
                get clearanceVisible() {
                    return this.enriched.filter(e => {
                        if (!this.matches(e)) return false;
                        if (this.clearanceFilter === 'Pending') return !e.cleared;
                        if (this.clearanceFilter === 'Cleared') return e.cleared;
                        return true;
                    });
                },

                get payTarget() { return ROSTER.find(r => r.sid === this.paySid) || ROSTER[0]; },
                get payTargetCalc() { return this.calc(this.payTarget); },
                get docTarget() { return ROSTER.find(r => r.sid === this.docSid) || ROSTER[0]; },
                get docCalc() { return this.calc(this.docTarget); },
                get openStudent() { return ROSTER.find(r => r.sid === this.openSid); },
                get openCalc() { return this.openStudent ? this.calc(this.openStudent) : null; },
                get openHistory() { return this.openStudent ? this.tx.filter(x => x.sid === this.openStudent.sid) : []; },

                byMode(m) { return this.todayTx.filter(x => x.mode === m).reduce((a, b) => a + b.amount, 0); },

                get navGroupsCounts() {
                    return {
                        ledgers: ROSTER.length,
                        admission: this.admWaiting.length,
                        charges: this.openCharges.length + this.canteenQueue.length,
                        vouchers: this.voucherAll.length,
                        clearance: this.pendingCount,
                    };
                },

                /* ---------------- Other Charges (real data) ---------------- */

                get chargeRows() {
                    const q = (this.chargeQuery || '').trim().toLowerCase();
                    return this._ledger.charges.filter(c => {
                        if (q && !(
                            (c.student_name || '').toLowerCase().includes(q)
                            || (c.student_no || '').toLowerCase().includes(q)
                            || (c.reference || '').toLowerCase().includes(q)
                            || (c.description || '').toLowerCase().includes(q)
                        )) return false;
                        if (this.chargeFilter === 'All') return true;
                        if (this.chargeFilter === 'Open') return !c.settled;
                        if (this.chargeFilter === 'Paid') return c.status === 'paid';
                        if (this.chargeFilter === 'Waived') return c.status === 'waived';
                        return c.status === 'partially_paid';
                    });
                },
                get openCharges() { return this._ledger.charges.filter(c => !c.settled); },
                get chargeStats() { return this._ledger.stats; },
                get chargeMethods() { return this._ledger.methods; },
                get waiverAuthorities() { return this._ledger.waiver_authorities; },
                get openCharge() { return this._ledger.charges.find(c => c.id === this.chargeId) || null; },

                openChargePanel(c) {
                    this.chargeId = c.id;
                    this.chargeAction = null;
                    this.chargeForm = { amount: c.balance, method: Object.keys(this._ledger.methods)[0] || 'cash', reference_no: '', remarks: '', reason: '', authority: '' };
                    this.chargeError = '';
                },
                async syncLedger() {
                    try {
                        const res = await fetch(CHARGE_URLS.sync, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        this._ledger = (await res.json()).ledger;
                    } catch (e) { /* a missed background refresh is not worth surfacing */ }
                },
                async chargePost(path, body = {}, method = 'POST') {
                    if (this.chargeBusy) return null;
                    this.chargeBusy = true;
                    try {
                        const res = await fetch(path, {
                            method,
                            headers: {
                                'X-CSRF-TOKEN': ADM_URLS.csrf,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify(body),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            return { error: Object.values(data.errors || {}).flat()[0] || data.message || 'That action could not be completed.' };
                        }
                        if (data.ledger) this._ledger = data.ledger;
                        return data;
                    } catch (e) {
                        return { error: 'Could not reach the server. Please try again.' };
                    } finally {
                        this.chargeBusy = false;
                    }
                },
                chargeHandle(res) {
                    if (!res) return false;
                    if (res.error) { this.chargeError = res.error; this.flash(res.error); return false; }
                    this.chargeError = '';
                    this.chargeAction = null;
                    this.flash(res.message);
                    return true;
                },
                async receiptCharge() {
                    const c = this.openCharge;
                    if (!c) return;
                    const res = await this.chargePost(CHARGE_URLS.base + '/' + c.id + '/payments', {
                        amount: parseInt(this.chargeForm.amount, 10),
                        method: this.chargeForm.method,
                        reference_no: this.chargeForm.reference_no || null,
                        remarks: this.chargeForm.remarks || null,
                    });
                    this.chargeHandle(res);
                },
                async waiveCharge() {
                    const c = this.openCharge;
                    if (!c) return;
                    const res = await this.chargePost(CHARGE_URLS.base + '/' + c.id + '/waive', {
                        reason: this.chargeForm.reason,
                        authority: this.chargeForm.authority,
                    });
                    this.chargeHandle(res);
                },
                async voidCharge() {
                    const c = this.openCharge;
                    if (!c) return;
                    const res = await this.chargePost(CHARGE_URLS.base + '/' + c.id + '/void', { reason: this.chargeForm.reason });
                    this.chargeHandle(res);
                },
                async voidChargeReceipt(paymentId) {
                    const c = this.openCharge;
                    if (!c) return;
                    const res = await this.chargePost(
                        CHARGE_URLS.base + '/' + c.id + '/payments/' + paymentId,
                        { reason: this.chargeForm.reason },
                        'DELETE',
                    );
                    this.chargeHandle(res);
                },

                get stats() {
                    return [
                        { label: 'Collected today', value: peso(this.collectedToday), sub: this.todayTx.length + ' counter transactions', icon: 'solar:card-recive-bold', tileBg: '#f0fdf4', tileFg: '#15803d' },
                        { label: 'Outstanding receivables', value: peso(this.outstanding), sub: this.enriched.filter(e => e.c.balance > 0).length + ' students with a balance', icon: 'solar:wallet-money-bold', tileBg: '#fef2f2', tileFg: '#b91c1c' },
                        { label: 'Financially cleared', value: String(this.clearedCount), sub: 'signed off for the Registrar', icon: 'solar:verified-check-bold', tileBg: '#eff6ff', tileFg: '#0d4c8f' },
                        { label: 'Pending clearance', value: String(this.pendingCount), sub: 'blocked from document release', icon: 'solar:clock-circle-bold', tileBg: '#fffbeb', tileFg: '#a16207' },
                    ];
                },
                get admBannerText() {
                    const n = this.admWaiting.length;
                    return n === 1
                        ? '1 applicant has passed Registrar hard-copy verification and is waiting for payment clearing.'
                        : n + ' applicants have passed Registrar hard-copy verification and are waiting for payment clearing.';
                },
                get todayTxRows() {
                    return this.todayTx.slice(0, 6).map(x => ({ ref: x.ref, student: x.who || this.nameOf(x.sid), particular: x.particular, mode: x.mode, amount: peso(x.amount) }));
                },
                get topBalances() {
                    return this.enriched.filter(e => e.c.balance > 0).sort((a, b) => b.c.balance - a.c.balance).slice(0, 5).map(e => ({
                        name: e.r.name, level: e.r.level, balance: peso(e.c.balance),
                        ini: e.r.name.split(' ').filter(w => /^[A-Za-z]/.test(w)).slice(0, 2).map(w => w[0]).join(''),
                        sid: e.r.sid,
                    }));
                },
                get progressCards() {
                    const paidSum = this.enriched.reduce((a, e) => a + e.c.paid, 0);
                    const assessedSum = this.enriched.reduce((a, e) => a + e.c.assessed, 0);
                    return [
                        { label: 'Collection rate', sub: peso(paidSum) + ' of ' + peso(assessedSum) + ' assessed', pct: Math.round(paidSum / assessedSum * 100), color: '#15803d' },
                        { label: 'Clearance completion', sub: this.clearedCount + ' of ' + this.enriched.length + ' students signed off', pct: Math.round(this.clearedCount / this.enriched.length * 100), color: '#0d4c8f' },
                        { label: 'Vouchers credited', sub: this.voucherCredited.length + ' of ' + this.voucherAll.length + ' beneficiaries applied', pct: Math.round(this.voucherCredited.length / this.voucherAll.length * 100), color: '#f29c35' },
                    ];
                },

                get ledgerRows() {
                    return this.ledgerVisible.map(e => ({
                        name: e.r.name, sid: e.r.sid, level: e.r.level, plan: e.r.plan,
                        subsidy: e.r.voucher === 'None' ? 'None' : e.r.voucher,
                        subBg: e.r.voucher === 'None' ? '#f1f5f9' : '#fff7ed',
                        subFg: e.r.voucher === 'None' ? '#94a3b8' : '#c2410c',
                        assessed: peso(e.c.assessed), paid: peso(e.c.paid), balance: peso(e.c.balance),
                        balColor: e.c.balance > 0 ? '#b91c1c' : '#15803d',
                        clearance: e.cleared ? 'Cleared' : 'Pending',
                        clrBg: e.cleared ? '#f0fdf4' : '#fffbeb', clrFg: e.cleared ? '#15803d' : '#a16207',
                    }));
                },
                openLedger(sid) { this.openSid = sid; },
                payFor(sid) { this.screen = 'payments'; this.paySid = sid; },

                get payStudentOptions() {
                    const pq = this.payQuery.trim().toLowerCase();
                    return ROSTER.filter(r => !pq || r.name.toLowerCase().includes(pq) || r.sid.toLowerCase().includes(pq) || r.level.toLowerCase().includes(pq))
                        .map(r => ({ sid: r.sid, label: r.name + ' · ' + r.level }));
                },
                get payNoMatch() {
                    const pq = this.payQuery.trim().toLowerCase();
                    return !!pq && !ROSTER.some(r => r.name.toLowerCase().includes(pq) || r.sid.toLowerCase().includes(pq) || r.level.toLowerCase().includes(pq));
                },
                pickPayStudent(sid) { this.paySid = sid; this.payQuery = ''; this.payDropdownOpen = false; },
                get payTargetBreakdown() {
                    const c = this.payTargetCalc;
                    return [
                        { label: 'Tuition due', value: peso(c.tDue), color: c.tDue ? '#b91c1c' : '#15803d' },
                        { label: 'Miscellaneous due', value: peso(c.mDue), color: c.mDue ? '#b91c1c' : '#15803d' },
                        { label: 'PTA dues', value: peso(c.pDue), color: c.pDue ? '#b91c1c' : '#15803d' },
                        { label: 'Total balance', value: peso(c.balance), color: c.balance ? '#b91c1c' : '#15803d' },
                    ];
                },
                get nextOr() { return 'OR-26-0' + this.orSeq; },
                postPayment() {
                    const amt = parseFloat(this.payAmount);
                    if (!amt || amt <= 0) { this.flash('Enter the amount received'); return; }
                    const entry = { ref: this.nextOr, sid: this.paySid, particular: this.payParticular, mode: this.payMode, amount: amt, date: TODAY, fresh: true };
                    this.tx.unshift(entry);
                    this.orSeq += 1;
                    const name = this.nameOf(this.paySid);
                    this.payAmount = ''; this.payRemark = '';
                    this.flash('O.R. ' + entry.ref + ' issued · ' + peso(amt) + ' posted to ' + name);
                },
                get registerTotal() { return peso(this.collectedToday); },
                get register() {
                    return this.tx.slice(0, 12).map(x => ({
                        ref: x.ref, date: x.date, student: x.who || this.nameOf(x.sid), particular: x.particular, mode: x.mode,
                        amount: peso(x.amount), rowBg: x.fresh ? '#f0fdf4' : 'transparent',
                    }));
                },

                // ============ ADMISSION PAYMENTS (real data) ============
                admissionQueue: ADMISSION,
                admissionStats: ADMISSION_STATS,
                payMethods: PAY_METHODS,
                admBusy: false,

                get admissionRows() {
                    return this.admissionQueue.map(a => {
                        const cleared = a.cleared;
                        const assessed = !!a.assessment;
                        const due = assessed ? a.assessment.shortfall_label : '—';
                        return {
                            ...a,
                            assessedLabel: assessed ? a.assessment.net_total_label : 'Not assessed',
                            dueLabel: cleared ? 'Settled' : due,
                            voucher: assessed ? (a.assessment.subsidy_label || 'No subsidy') : (a.declared_subsidy || 'No subsidy'),
                            rowBg: cleared ? '#fcfefc' : '#fff',
                            actionLabel: cleared ? 'Cleared' : (assessed ? 'Open window' : 'Assess'),
                            actionBg: cleared ? '#f8fafc' : '#0d4c8f',
                            actionFg: cleared ? '#94a3b8' : '#fff',
                            actionBorder: cleared ? '#e2e8f0' : '#0d4c8f',
                        };
                    });
                },

                // ---- the cashier window ----
                admOpenId: null,
                get admTarget() { return this.admissionQueue.find(a => a.id === this.admOpenId) || null; },
                // Assessment form
                admGrade: '', admPlan: '', admCategory: '', admDown: '', admRemarks: '',
                // Payment form
                admAmount: '', admMethod: 'Cash', admRef: '', admPayRemarks: '',

                openAdmission(id) {
                    const a = this.admissionQueue.find(x => x.id === id);
                    if (!a) return;
                    this.admOpenId = id;
                    const source = a.assessment || a.proposed || {};

                    // The grade and plan <select>s get their <option>s from an
                    // x-for that only renders once admOpenId is set. Assigning
                    // x-model before those options exist leaves the control
                    // displaying its first entry while state says otherwise —
                    // a plan reading "Annual" next to a quarterly down payment.
                    // $nextTick puts the assignment after the options exist.
                    this.$nextTick(() => {
                        this.admGrade = source.grade_label || '';
                        this.admPlan = source.payment_plan || '';
                        this.admCategory = source.shs_voucher_category || '';
                    });

                    this.admDown = source.downpayment_required ?? '';
                    this.admRemarks = (a.assessment && a.assessment.remarks) || '';
                    // Pre-fill the amount with what is actually still due, which
                    // is what the parent is at the window to pay.
                    this.admAmount = a.assessment ? a.assessment.shortfall : '';
                    this.admMethod = 'Cash'; this.admRef = ''; this.admPayRemarks = '';
                },
                closeAdmission() { this.admOpenId = null; },

                async admPost(path, body, method = 'POST') {
                    if (this.admBusy) return null;
                    this.admBusy = true;
                    try {
                        const res = await fetch(ADM_URLS.base + '/' + this.admOpenId + path, {
                            method,
                            headers: {
                                'X-CSRF-TOKEN': ADM_URLS.csrf,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify(body || {}),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (res.status === 422) {
                            this.flash(Object.values(data.errors || {}).flat()[0] || 'That could not be saved.');
                            return null;
                        }
                        if (!res.ok) { this.flash(data.message || 'Something went wrong.'); return null; }

                        const i = this.admissionQueue.findIndex(x => x.id === data.application.id);
                        if (i !== -1) this.admissionQueue.splice(i, 1, data.application);
                        if (data.message) this.flash(data.message);
                        return data;
                    } catch (e) {
                        this.flash('Network error — check your connection and try again.');
                        return null;
                    } finally { this.admBusy = false; }
                },

                async saveAssessment() {
                    const done = await this.admPost('/assess', {
                        grade_label: this.admGrade || null,
                        payment_plan: this.admPlan || null,
                        shs_voucher_category: this.admCategory || null,
                        downpayment_required: this.admDown === '' ? null : Number(this.admDown),
                        remarks: this.admRemarks || null,
                    });
                    if (done) {
                        const a = done.application.assessment;
                        this.admDown = a.downpayment_required;
                        this.admAmount = a.shortfall;
                    }
                },
                get admPaymentValid() { return Number(this.admAmount) > 0 && !!this.admMethod; },
                async recordPayment() {
                    if (!this.admPaymentValid) return;
                    const done = await this.admPost('/payments', {
                        amount: Number(this.admAmount),
                        method: this.admMethod,
                        reference: this.admRef || null,
                        remarks: this.admPayRemarks || null,
                    });
                    if (done) {
                        this.admAmount = done.application.assessment ? done.application.assessment.shortfall : '';
                        this.admRef = ''; this.admPayRemarks = '';
                    }
                },
                async voidPayment(orNumber) {
                    const p = (this.admTarget?.payments || []).find(x => x.or_number === orNumber);
                    if (!p) return;
                    await this.admPost('/payments/' + p.id, {}, 'DELETE');
                },
                async clearPayment() {
                    const done = await this.admPost('/clear', {});
                    if (done) this.admOpenId = null;
                },

                get voucherStats() {
                    return [
                        { label: 'Beneficiaries', value: String(this.voucherAll.length), sub: this.voucherAll.filter(r => r.voucher === 'ESC').length + ' ESC · ' + this.voucherAll.filter(r => r.voucher === 'SHS').length + ' SHS' },
                        { label: 'Credited to tuition', value: peso(this.voucherCredited.reduce((a, e) => a + e.r.vAmt, 0)), sub: this.voucherCredited.length + ' certificates applied' },
                        { label: 'Awaiting action', value: String(this.voucherAll.length - this.voucherCredited.length), sub: 'filing or DepEd confirmation pending' },
                    ];
                },
                get voucherRows() {
                    return this.voucherAll.map(r => {
                        const st = this.voucherStatus(r);
                        const style = V_STYLE[st] || V_STYLE['For filing'];
                        const done = st === 'Credited';
                        return {
                            sid: r.sid, name: r.name, level: r.level, type: r.voucher === 'ESC' ? 'ESC (JHS)' : 'SHS Voucher', cert: r.cert,
                            amount: peso(r.vAmt), status: st, stBg: style[0], stFg: style[1], done,
                            btnLabel: done ? 'Applied' : (st === 'For filing' ? 'Mark submitted' : 'Credit to tuition'),
                            btnBg: done ? '#f8fafc' : '#0d4c8f', btnFg: done ? '#94a3b8' : '#fff',
                            btnBorder: done ? '#e2e8f0' : '#0d4c8f', btnCursor: done ? 'default' : 'pointer',
                        };
                    });
                },
                advanceVoucher(row) {
                    if (row.done) return;
                    const r = ROSTER.find(x => x.sid === row.sid);
                    const st = this.voucherStatus(r);
                    const next = NEXT_V[st];
                    this.vouchers[r.sid] = next;
                    this.flash(r.name + ' · voucher ' + next.toLowerCase() + (next === 'Credited' ? ' — ' + peso(r.vAmt) + ' deducted from tuition' : ''));
                },

                get wdQueueLabel() { return this.wdTasks.filter(w => !this.wdCleared[w.sid]).length + ' awaiting accounting sign-off'; },
                get wdQueueEmpty() { return !this.wdTasks.length; },
                get wdQueue() {
                    return this.wdTasks.map(w => {
                        const r = ROSTER.find(x => x.sid === w.sid);
                        if (!r) return null;
                        const c = this.calc(r);
                        const start = new Date('2026-08-03'), d = new Date(w.date);
                        const days = Math.round((d - start) / 86400000);
                        const pct = days <= 7 ? 10 : (days <= 14 ? 20 : 100);
                        const band = days <= 7 ? 'Within week 1 · 10%' : (days <= 14 ? 'Within week 2 · 20%' : 'After week 2 · 100%');
                        const on = !!this.wdCleared[w.sid];
                        const blocked = !on && c.balance > 0;
                        return {
                            sid: r.sid, name: r.name, level: r.level,
                            date: d.toLocaleDateString('en-US', { month: 'short', day: '2-digit', year: 'numeric' }),
                            reason: w.reason, destSuffix: w.dest ? ' → ' + w.dest : '',
                            charge: peso(r.t * pct / 100), band,
                            balance: peso(c.balance), balColor: c.balance > 0 ? '#b91c1c' : '#15803d',
                            on, blocked,
                            btnLabel: on ? 'Cleared' : (blocked ? 'Balance due' : 'Sign off'),
                            btnIcon: on ? 'solar:check-read-bold' : (blocked ? 'solar:lock-keyhole-minimalistic-bold' : 'solar:verified-check-bold'),
                            btnBg: on ? '#f0fdf4' : (blocked ? '#f1f5f9' : '#0d4c8f'),
                            btnFg: on ? '#15803d' : (blocked ? '#94a3b8' : '#fff'),
                            btnBorder: on ? '#bbf7d0' : (blocked ? '#e2e8f0' : '#0d4c8f'),
                            btnCursor: blocked ? 'not-allowed' : 'pointer',
                            btnTitle: blocked ? 'Settle the outstanding balance first — Sec. 128 permits holding SF10 and Transfer Clearance' : (on ? 'Revert finance sign-off' : 'Sign off finance clearance for this withdrawal'),
                            dashTag: on ? 'CLEARED' : (blocked ? 'BALANCE DUE' : 'AWAITING SIGN-OFF'),
                            btnFg2: on ? '#15803d' : (blocked ? '#b91c1c' : '#a16207'),
                        };
                    }).filter(Boolean);
                },
                toggleWithdrawal(w) {
                    if (w.blocked) { this.flash('Balance outstanding — SF10 and Transfer Clearance stay on hold'); return; }
                    this.wdCleared[w.sid] = !this.wdCleared[w.sid];
                    const r = ROSTER.find(x => x.sid === w.sid);
                    this.flash(r.name + (w.on ? ' withdrawal clearance reverted' : ' cleared for withdrawal — Registrar notified'));
                },

                get eligibleCount() { return this.enriched.filter(e => !e.cleared && e.c.balance === 0).length; },
                clearAllEligible() {
                    if (!this.eligibleCount) { this.flash('No zero-balance students left to clear'); return; }
                    this.confirm = { kind: 'bulk' };
                },

                get confirmOpen() { return !!this.confirm; },
                closeConfirm() { this.confirm = null; },
                get confirmSubjectRow() { return this.confirm && this.confirm.sid ? ROSTER.find(x => x.sid === this.confirm.sid) : null; },
                get confirmTitle() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') return 'Clear all zero-balance students?';
                    return this.confirm.kind === 'revert' ? 'Revert this clearance to Pending?' : 'Issue financial clearance?';
                },
                get confirmBody() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') {
                        return this.eligibleCount + ' students with a zero balance will be signed off at once. Each sign-off is logged under your account and released to the Registrar immediately.';
                    }
                    const r = this.confirmSubjectRow || {};
                    if (this.confirm.kind === 'revert') {
                        return 'Reverting ' + r.name + ' to Pending will block document release and re-enrolment until the finance sign-off is issued again. The reversal is logged under your account.';
                    }
                    return 'This confirms ' + r.name + ' has fully settled tuition, miscellaneous fees, and PTA dues. The Registrar and the parent portal see the cleared status right away.';
                },
                get confirmSubject() {
                    if (!this.confirm) return '';
                    if (this.confirm.kind === 'bulk') return 'Bulk financial sign-off';
                    const r = this.confirmSubjectRow || {};
                    return r.name + ' · ' + r.sid;
                },
                get confirmMeta() {
                    if (!this.confirm || this.confirm.kind === 'bulk') return this.profile.name + ' · Finance Office';
                    const r = this.confirmSubjectRow || {};
                    const c = this.calc(r);
                    return r.level + ' · outstanding ' + peso(c.balance);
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
                confirmReasonOptions: ['Promissory Note Signed', 'Management Approved Discount', 'Special Registrar Exemption'],
                get confirmBtnDisabled() { return this.confirmNeedsReason && !this.overrideReason; },

                get clearanceRows() {
                    return this.clearanceVisible.map(e => ({
                        sid: e.r.sid, name: e.r.name, level: e.r.level,
                        tuition: peso(e.c.tDue), misc: peso(e.c.mDue), pta: peso(e.c.pDue), total: peso(e.c.balance),
                        tColor: e.c.tDue ? '#b91c1c' : '#94a3b8',
                        mColor: e.c.mDue ? '#b91c1c' : '#94a3b8',
                        pColor: e.c.pDue ? '#b91c1c' : '#94a3b8',
                        balColor: e.c.balance ? '#b91c1c' : '#15803d',
                        remark: e.c.balance ? (e.r.remark || 'Balance outstanding') : (e.r.remark || 'No outstanding obligation'),
                        tgLabel: e.cleared ? 'Cleared' : 'Pending',
                        tgIcon: e.cleared ? 'solar:check-circle-bold' : 'solar:clock-circle-bold',
                        tgBg: e.cleared ? '#f0fdf4' : '#fffbeb',
                        tgFg: e.cleared ? '#15803d' : '#a16207',
                        tgBorder: e.cleared ? '#bbf7d0' : '#fde68a',
                        tgCursor: (!e.cleared && e.c.balance > 0) ? 'not-allowed' : 'pointer',
                        toggleTitle: (!e.cleared && e.c.balance > 0) ? 'Settle the balance first' : 'Toggle financial sign-off',
                    }));
                },

                get docStudentOptions() {
                    const dq = this.docQuery.trim().toLowerCase();
                    return ROSTER.filter(r => !dq || r.name.toLowerCase().includes(dq) || r.sid.toLowerCase().includes(dq) || r.level.toLowerCase().includes(dq))
                        .map(r => ({ sid: r.sid, label: r.name + ' · ' + r.level }));
                },
                get docNoMatch() {
                    const dq = this.docQuery.trim().toLowerCase();
                    return !!dq && !ROSTER.some(r => r.name.toLowerCase().includes(dq) || r.sid.toLowerCase().includes(dq) || r.level.toLowerCase().includes(dq));
                },
                pickDocStudent(sid) { this.docSid = sid; this.docQuery = ''; this.docDropdownOpen = false; },
                get docStudentLine() { const t = this.docTarget; return t.name + ' · ' + t.sid + ' · ' + t.level; },
                get docLines() {
                    const c = this.docCalc;
                    return [
                        { label: 'Total assessed', value: peso(c.assessed), color: '#334155' },
                        { label: 'Subsidy credited', value: c.credited ? '−' + peso(c.credited) : '₱0', color: '#c2410c' },
                        { label: 'Payments received', value: peso(c.paid - c.credited), color: '#15803d' },
                        { label: 'Outstanding balance', value: peso(c.balance), color: c.balance ? '#b91c1c' : '#15803d' },
                        { label: 'Financial clearance', value: this.isCleared(this.docTarget) ? 'Cleared' : 'Pending', color: this.isCleared(this.docTarget) ? '#15803d' : '#a16207' },
                    ];
                },
                issueDoc() {
                    const rec = { type: this.docType, student: this.docTarget.name, date: TODAY, no: 'CF-0' + this.docSeq };
                    this.docs.unshift(rec);
                    this.docSeq += 1;
                    this.flash(this.docType + ' issued for ' + this.docTarget.name);
                },

                get drawerLines() {
                    return [
                        { label: 'Opening float', value: '₱5,000', color: '#334155' },
                        { label: 'Cash', value: peso(this.byMode('Cash')), color: '#334155' },
                        { label: 'Cheque', value: peso(this.byMode('Cheque')), color: '#334155' },
                        { label: 'Deposit slips', value: peso(this.byMode('Deposit slip')), color: '#334155' },
                        { label: 'Transactions', value: String(this.todayTx.length), color: '#334155' },
                        { label: 'Total collected', value: peso(this.collectedToday), color: '#15803d' },
                    ];
                },
                get closeBtnLabel() { return this.drawerClosed ? 'Submitted to Admin' : 'Close drawer & submit'; },
                get closeBtnIcon() { return this.drawerClosed ? 'solar:check-circle-bold' : 'solar:safe-2-bold'; },
                get closeBtnBg() { return this.drawerClosed ? '#f0fdf4' : '#0d4c8f'; },
                get closeBtnFg() { return this.drawerClosed ? '#15803d' : '#fff'; },
                closeDrawer() {
                    if (this.drawerClosed) return;
                    this.drawerClosed = true;
                    this.flash('Collection report for Jul 30 submitted to Admin');
                },
                drawerHistory: DRAWER_HISTORY.map(h => ({ ...h, stBg: '#f0fdf4', stFg: '#15803d' })),

                get ledgerOpen() { return !!this.openStudent; },
                closeLedger() { this.openSid = ''; },
                get ledgerSummary() {
                    if (!this.openStudent) return [];
                    const c = this.openCalc;
                    return [
                        { label: 'Assessed', value: peso(c.assessed), color: '#334155' },
                        { label: 'Paid', value: peso(c.paid), color: '#15803d' },
                        { label: 'Balance', value: peso(c.balance), color: c.balance ? '#b91c1c' : '#15803d' },
                    ];
                },
                get ledgerBreakdown() {
                    if (!this.openStudent) return [];
                    const o = this.openStudent, c = this.openCalc;
                    return [
                        { label: 'Tuition', assessed: peso(o.t), paid: peso(Math.min(o.t, c.tuitionPaid)), due: peso(c.tDue), color: c.tDue ? '#b91c1c' : '#15803d' },
                        { label: 'Miscellaneous fees', assessed: peso(o.m), paid: peso(Math.min(o.m, c.miscPaid)), due: peso(c.mDue), color: c.mDue ? '#b91c1c' : '#15803d' },
                        { label: 'PTA dues', assessed: peso(o.p), paid: peso(Math.min(o.p, c.ptaPaid)), due: peso(c.pDue), color: c.pDue ? '#b91c1c' : '#15803d' },
                    ];
                },
                get ledgerHistoryRows() {
                    return this.openHistory.map(x => ({ particular: x.particular, date: x.date, mode: x.mode, ref: x.ref, amount: peso(x.amount) }));
                },
                get ledgerClrCleared() { return this.openStudent ? this.isCleared(this.openStudent) : false; },
                get ledgerVoucherLine() {
                    if (!this.openStudent || this.openStudent.voucher === 'None') return null;
                    return { label: 'Less: ' + this.openStudent.voucher + ' Voucher Grant', amount: '-' + peso(this.openStudent.vAmt) };
                },
                ledgerTogglePay() { if (this.openStudent) this.toggleClearance(this.openStudent); },

                toggleAndClose(w) { this.toggleWithdrawal(w); },
            };
        }
    </script>

    <div x-data="accountingPortalData()" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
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
                        <span class="text-[18px] font-bold tracking-tight text-[#0B417A] dark:text-white">MMSC</span>
                        <span class="text-[11px] font-semibold text-[#509ACB] dark:text-mmsc-sky">Accounting</span>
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
                        <input x-model="query" placeholder="Search name, Student no.." class="h-full w-full rounded-lg border border-white/22 bg-white/10 pl-8.5 pr-3 text-[12.5px] text-white placeholder:text-blue-200 outline-none">
                    </div>
                    <div class="hidden h-9 items-center gap-2 rounded-lg border border-white/22 bg-white/10 px-3 sm:inline-flex">
                        <span :class="drawerClosed ? 'bg-slate-400' : 'bg-emerald-400'" class="h-1.75 w-1.75 flex-none rounded-full"></span>
                        <span class="whitespace-nowrap text-xs font-semibold text-white">S.Y. 2026–2027</span>
                    </div>
                    <div class="flex items-center gap-0.5">
                        <button @click="dark = !dark" class="flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
                            <iconify-icon :icon="dark ? 'solar:sun-2-linear' : 'solar:moon-linear'" width="18"></iconify-icon>
                        </button>
                        <button @click="go('drawer')" class="relative flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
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
                        <div x-show="userMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-60 w-56.5 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-1.25 border-b border-slate-100 px-2.5 pb-2.25 pt-2.5 dark:border-slate-700">
                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="profile.name"></div>
                                <div class="text-[11px] text-slate-400" x-text="profile.email + ' · Finance Office'"></div>
                            </div>
                            <button @click="go('settings')" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-slate-600 dark:text-slate-300">
                                <iconify-icon icon="solar:user-linear" width="15" class="flex-none"></iconify-icon>My profile
                            </button>
                            <button @click="go('settings')" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-slate-600 dark:text-slate-300">
                                <iconify-icon icon="solar:settings-linear" width="15" class="flex-none"></iconify-icon>Settings
                            </button>
                            <div class="my-1.25 h-px bg-slate-100 dark:bg-slate-700"></div>
                            <button type="submit" form="logout-form" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-red-600">
                                <iconify-icon icon="solar:logout-3-linear" width="15" class="flex-none"></iconify-icon>Sign out
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="nsb flex-1 overflow-y-auto p-3 sm:p-6" style="background:#F9FAFB">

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

                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-slate-200 bg-gradient-to-b from-[#EDF5FF] to-white p-4.5 dark:border-slate-700 dark:from-slate-800 dark:to-slate-900">
                        <div class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-[9px] bg-[#f8fafc] dark:bg-slate-900">
                            <iconify-icon icon="solar:user-plus-bold" width="18" class="text-slate-500"></iconify-icon>
                        </div>
                        <div class="min-w-60 flex-1">
                            <div class="text-[12.5px] font-bold text-slate-900 dark:text-white">Applicants awaiting payment clearing</div>
                            <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-500 dark:text-slate-400"><span x-text="admBannerText"></span> They stay <strong>Awaiting Payment</strong> in the Registrar's admission review until you clear them.</div>
                        </div>
                        <button @click="go('admission')" class="h-8.5 flex-none rounded-lg border-none bg-mmsc-blue px-3.5 text-xs font-semibold text-white cursor-pointer">Open queue (<span x-text="admWaiting.length"></span>)</button>
                    </div>

                    <div class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[1.35fr_1fr]">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div>
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Counter transactions today</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Every payment is received at the Finance window and encoded here</div>
                                </div>
                                <button @click="go('payments')" class="flex h-8.25 flex-none items-center gap-1.5 rounded-lg border-none bg-mmsc-blue px-3.25 text-xs font-semibold text-white cursor-pointer">
                                    <iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>Record payment
                                </button>
                            </div>
                            <div class="overflow-x-auto">
                            <table class="w-full min-w-170 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900/40">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">O.R. no.</th>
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
                                            <td class="px-3 py-3 text-slate-700 dark:text-slate-300" x-text="t.student"></td>
                                            <td class="px-3 py-3 text-slate-400" x-text="t.particular"></td>
                                            <td class="px-3 py-3 text-slate-400" x-text="t.mode"></td>
                                            <td class="px-5 py-3 text-right font-bold text-[#15803d]" x-text="t.amount"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4">
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Largest outstanding balances</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Financial clearance stays on hold until settled</div>
                                </div>
                                <div class="flex flex-col px-5 pb-4 pt-2">
                                    <template x-for="b in topBalances" :key="b.sid">
                                        <button @click="openLedger(b.sid)" class="flex items-center gap-3 border-0 border-b border-b-[#f8fafc] py-2.75 text-left cursor-pointer bg-transparent dark:border-b-slate-700">
                                            <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-[#fef2f2] text-[11px] font-bold text-[#b91c1c]" x-text="b.ini"></div>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="b.name"></div>
                                                <div class="text-[11px] text-slate-400" x-text="b.level"></div>
                                            </div>
                                            <div class="flex-none text-[13px] font-bold text-[#b91c1c]" x-text="b.balance"></div>
                                        </button>
                                    </template>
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
                                <div class="flex flex-col px-5 pb-3.5 pt-2">
                                    <template x-for="w in wdQueue" :key="w.sid">
                                        <div class="flex items-center gap-3 border-b border-[#fef3c7] py-2.75">
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold text-slate-900" x-text="w.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="'Effective ' + w.date + ' · ' + w.band"></div>
                                            </div>
                                            <div class="flex-none text-right">
                                                <div class="font-variant-numeric-tabular text-[12.5px] font-bold text-[#9a3412]" x-text="w.charge"></div>
                                                <div class="mt-0.25 text-[10.5px] font-bold" :style="'color:' + w.btnFg2" x-text="w.dashTag"></div>
                                            </div>
                                        </div>
                                    </template>
                                    <div x-show="wdQueueEmpty" class="py-4.5 text-center text-xs text-[#a16207]">No withdrawal tasks routed to Finance.</div>
                                    <button @click="go('clearance')" class="mt-3 flex h-8.5 items-center justify-center gap-1.75 rounded-lg border border-[#fdba74] bg-white text-xs font-semibold text-[#c2410c] cursor-pointer">
                                        <iconify-icon icon="solar:arrow-right-linear" width="14"></iconify-icon>Open Financial Clearance
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <template x-for="p in progressCards" :key="p.label">
                            <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="flex items-baseline justify-between gap-2.5">
                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-white" x-text="p.label"></div>
                                    <div class="text-xs font-bold" :style="'color:' + p.color" x-text="p.pct + '%'"></div>
                                </div>
                                <div class="mb-3 mt-0.75 text-[11.5px] text-slate-400" x-text="p.sub"></div>
                                <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700">
                                    <div class="h-full rounded-full transition-[width] duration-300" :style="'width:' + p.pct + '%;background:' + p.color"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- STUDENT LEDGERS --}}
                <div x-show="screen === 'ledgers'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative h-8.5 w-60 max-w-full flex-none">
                            <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search name or Student no.." class="h-full w-full rounded-full border border-slate-200 bg-white px-3 pl-8 text-xs text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                        </div>
                        <template x-for="f in ['All', 'Outstanding', 'Fully paid', 'With subsidy']" :key="f">
                            <button @click="ledgerFilter = f" :class="ledgerFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400" x-text="ledgerVisible.length + ' of ' + enriched.length + ' students'"></span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                        <table class="w-full min-w-205 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="bg-[#f8fafc] dark:bg-slate-900/40">
                                    <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Student</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Level / Section</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Plan</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Subsidy</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Assessed</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Paid</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Balance</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Clearance</th>
                                    <th class="px-5 py-2.75"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="r in ledgerRows" :key="r.sid">
                                    <tr class="border-t border-slate-100 dark:border-slate-700">
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-slate-900 dark:text-white" x-text="r.name"></div>
                                            <div class="text-[11px] text-slate-400" x-text="r.sid"></div>
                                        </td>
                                        <td class="px-3 py-3 text-slate-500 dark:text-slate-400" x-text="r.level"></td>
                                        <td class="px-3 py-3 text-slate-500 dark:text-slate-400" x-text="r.plan"></td>
                                        <td class="px-3 py-3"><span class="rounded-full px-2.25 py-0.75 text-[11px] font-bold" :style="'background:' + r.subBg + ';color:' + r.subFg" x-text="r.subsidy"></span></td>
                                        <td class="px-3 py-3 text-right text-slate-500 dark:text-slate-400" x-text="r.assessed"></td>
                                        <td class="px-3 py-3 text-right font-semibold text-[#15803d]" x-text="r.paid"></td>
                                        <td class="px-3 py-3 text-right font-bold" :style="'color:' + r.balColor" x-text="r.balance"></td>
                                        <td class="px-3 py-3">
                                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11.5px] font-bold" :style="'background:' + r.clrBg + ';color:' + r.clrFg">
                                                <span class="h-1.5 w-1.5 rounded-full" :style="'background:' + r.clrFg"></span><span x-text="r.clearance"></span>
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right">
                                            <button @click="openLedger(r.sid)" class="h-7.5 rounded-lg border border-slate-200 bg-white px-2.75 text-[11.5px] font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">Ledger</button>
                                            <button @click="payFor(r.sid)" class="ml-1.5 h-7.5 rounded-lg border-none bg-mmsc-blue px-2.75 text-[11.5px] font-semibold text-white cursor-pointer">Post payment</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        </div>
                        <div x-show="ledgerVisible.length === 0" class="p-10 text-center text-[12.5px] text-slate-400">No students match this filter</div>
                    </div>
                </div>

                {{-- RECORD PAYMENT --}}
                <div x-show="screen === 'payments'" x-cloak class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[400px_1fr]">
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Record a counter payment</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Cash, cheque, or a validated bank deposit slip presented at the window</div>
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
                                    <option value="Tuition">Tuition</option>
                                    <option value="Miscellaneous">Other Fees</option>
                                </select>
                            </label>
                            <div class="grid grid-cols-2 gap-2.5">
                                <label class="flex flex-col gap-1.5">
                                    <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Amount received</span>
                                    <input x-model="payAmount" placeholder="0.00" inputmode="numeric" class="h-9.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                </label>
                                <label class="flex flex-col gap-1.5">
                                    <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Mode</span>
                                    <select x-model="payMode" class="h-9.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                        <option value="Cash">Cash</option>
                                        <option value="Cheque">Cheque</option>
                                        <option value="Deposit slip">Deposit slip</option>
                                    </select>
                                </label>
                            </div>
                            <label class="flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Remarks (optional)</span>
                                <input x-model="payRemark" placeholder="e.g. 2nd quarterly instalment" class="h-9.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            </label>
                            <div class="flex items-center justify-between rounded-[9px] border border-[#dbeafe] bg-[#eff6ff] px-3.25 py-2.75">
                                <span class="text-[11.5px] font-semibold text-mmsc-blue">Next O.R. number</span>
                                <span class="text-[12.5px] font-bold text-mmsc-blue" x-text="nextOr"></span>
                            </div>
                            <button @click="postPayment()" class="flex h-10.5 items-center justify-center gap-2 rounded-[9px] border-none bg-mmsc-blue text-[13px] font-bold text-white cursor-pointer">
                                <iconify-icon icon="solar:card-recive-bold" width="16"></iconify-icon>Post payment &amp; issue O.R.
                            </button>
                            <div class="text-center text-[11px] leading-relaxed text-slate-400">Posting updates the student's balance and the parent's portal view immediately.</div>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div>
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Transaction register</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Newest first — voiding requires Admin authorisation</div>
                            </div>
                            <span class="text-xs font-bold text-[#15803d]"><span x-text="registerTotal"></span> collected today</span>
                        </div>
                        <div class="overflow-x-auto">
                        <table class="w-full min-w-170 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="bg-[#f8fafc] dark:bg-slate-900/40">
                                    <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">O.R.</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Date</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Student</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Particular</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Mode</th>
                                    <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="t in register" :key="t.ref">
                                    <tr class="border-t border-slate-100 dark:border-slate-700" :style="'background:' + t.rowBg">
                                        <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white" x-text="t.ref"></td>
                                        <td class="px-3 py-3 text-slate-500 dark:text-slate-400" x-text="t.date"></td>
                                        <td class="px-3 py-3 text-slate-700 dark:text-slate-300" x-text="t.student"></td>
                                        <td class="px-3 py-3 text-slate-500 dark:text-slate-400" x-text="t.particular"></td>
                                        <td class="px-3 py-3 text-slate-500 dark:text-slate-400" x-text="t.mode"></td>
                                        <td class="px-5 py-3 text-right font-bold text-[#15803d]" x-text="t.amount"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>

                {{-- ADMISSION PAYMENTS --}}
                <div x-show="screen === 'admission'" x-cloak class="flex flex-col gap-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <template x-for="a in admissionStats" :key="a.label">
                            <div class="rounded-xl border border-slate-200 bg-white px-5 py-4.5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="text-[11.5px] font-semibold uppercase tracking-[.06em] text-slate-400" x-text="a.label"></div>
                                <div class="mt-1.5 text-[25px] font-bold tracking-tight text-slate-900 dark:text-white" x-text="a.value"></div>
                                <div class="mt-1 text-[11.5px] text-slate-500 dark:text-slate-400" x-text="a.sub"></div>
                            </div>
                        </template>
                    </div>

                    <div class="rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-3.75 text-[11.5px] leading-relaxed text-[#1e3a5f]">
                        <strong>The Finance window.</strong> The Registrar has already verified these applicants' original documents on site. Assess the fees, receipt the enrollment payment, then <strong>Clear payment</strong> — that returns the applicant to the Registrar as <strong>Payment Cleared</strong>, which is the only thing that lets them confirm enrollment.
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Payment clearing queue</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Applicants whose hard copies the Registrar has already verified</div>
                        </div>
                        <div class="overflow-x-auto">
                        <table class="w-full min-w-205 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="bg-[#f8fafc] dark:bg-slate-900/40">
                                    <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Applicant</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Level / Type</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Subsidy</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Net assessment</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Due now</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Status</th>
                                    <th class="px-5 py-2.75"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="a in admissionRows" :key="a.id">
                                    <tr class="border-t border-slate-100 dark:border-slate-700" :style="'background:' + a.rowBg">
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-slate-900 dark:text-white" x-text="a.name"></div>
                                            <div class="text-[11px] text-slate-400">
                                                <span x-text="a.reference_code"></span><span x-show="a.onsite_verified"> · verified <span x-text="a.onsite_verified"></span></span>
                                            </div>
                                            <div x-show="a.guardian" class="mt-0.75 text-[11px] text-slate-400">Guardian: <span x-text="a.guardian"></span></div>
                                        </td>
                                        <td class="px-3 py-3 text-slate-500 dark:text-slate-400">
                                            <div x-text="a.assessment ? a.assessment.grade_label : a.level"></div>
                                            <div class="text-[11px] text-slate-400" x-text="a.type"></div>
                                        </td>
                                        <td class="px-3 py-3 text-slate-500 dark:text-slate-400" x-text="a.voucher"></td>
                                        <td class="px-3 py-3 text-right text-slate-500 dark:text-slate-400" x-text="a.assessedLabel"></td>
                                        <td class="px-3 py-3 text-right font-bold text-slate-900 dark:text-white" x-text="a.dueLabel"></td>
                                        <td class="px-3 py-3"><span class="whitespace-nowrap rounded-full px-2.5 py-1 text-[11.5px] font-bold" :style="'background:' + a.chip_bg + ';color:' + a.chip_fg" x-text="a.status_label"></span></td>
                                        <td class="whitespace-nowrap px-5 py-3 text-right">
                                            <button @click="openAdmission(a.id)" :disabled="a.cleared"
                                                class="h-7.5 rounded-lg px-3 text-[11.5px] font-semibold"
                                                :style="'border:1px solid ' + a.actionBorder + ';background:' + a.actionBg + ';color:' + a.actionFg + ';cursor:' + (a.cleared ? 'default' : 'pointer')"
                                                x-text="a.actionLabel"></button>
                                        </td>
                                    </tr>
                                </template>
                                <template x-if="!admissionRows.length">
                                    <tr>
                                        <td colspan="7" class="px-5 py-12 text-center text-[12px] text-slate-400">
                                            Nobody is waiting at the Finance window. Applicants appear here once the Registrar confirms their onsite verification.
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>


                {{-- ============ OTHER CHARGES (real data) ============
                     Non-tuition assessments other offices raise. This screen is
                     the ONLY place any of them is settled — a librarian who
                     could record a payment would be keeping a second financial
                     record of the same debt. Settling one here re-syncs the
                     raising office's clearance automatically. --}}
                <div x-show="screen === 'charges'" x-cloak class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[1fr_420px]">
                    <div class="flex flex-col gap-3.5">
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                            <template x-for="s in chargeStats" :key="s.label">
                                <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800">
                                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400" x-text="s.label"></div>
                                    <div class="mt-1 text-[22px] font-bold text-slate-900 dark:text-white" x-text="s.value"></div>
                                    <div class="mt-0.5 text-[11px] text-slate-400" x-text="s.sub"></div>
                                </div>
                            </template>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <div class="flex h-8.5 min-w-55 max-w-80 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-700 dark:bg-slate-800">
                                <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                                <input x-model="chargeQuery" placeholder="Search learner, reference, description.." class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-200">
                            </div>
                            <template x-for="f in ['Open', 'Partial', 'Paid', 'Waived', 'All']" :key="f">
                                <button @click="chargeFilter = f" :class="chargeFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                            </template>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-190 border-collapse text-[12.5px]">
                                    <thead>
                                        <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                            <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Reference</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Raised by</th>
                                            <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Amount</th>
                                            <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Balance</th>
                                            <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="c in chargeRows" :key="c.id">
                                            <tr class="cursor-pointer border-t border-slate-100 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-700/40"
                                                :class="chargeId === c.id ? 'bg-[#eff6ff] dark:bg-slate-700/60' : ''"
                                                @click="openChargePanel(c)">
                                                <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white" x-text="c.reference"></td>
                                                <td class="px-3 py-3">
                                                    <div class="text-slate-700 dark:text-slate-200" x-text="c.student_name"></div>
                                                    <div class="text-[11px] text-slate-400" x-text="c.description"></div>
                                                </td>
                                                <td class="px-3 py-3 text-slate-500" x-text="c.origin_label"></td>
                                                <td class="px-3 py-3 text-right font-semibold text-slate-700 dark:text-slate-200" x-text="c.amount_label"></td>
                                                <td class="px-3 py-3 text-right font-bold" :style="c.balance > 0 ? 'color:#b91c1c' : 'color:#15803d'" x-text="c.balance_label"></td>
                                                <td class="px-5 py-3">
                                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + c.status_bg + ';color:' + c.status_fg" x-text="c.status_label"></span>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                                <div x-show="!chargeRows.length" x-cloak class="px-5 py-12 text-center text-xs text-slate-400">No charges match this view.</div>
                            </div>
                        </div>

                        {{-- Canteen corrections and waivers. They live on this
                             screen because this is where the authority to
                             decide them sits — a canteen cashier who could
                             approve their own write-off is not a control. --}}
                        <div x-show="canteenQueue.length" x-cloak class="overflow-hidden rounded-xl border border-[#fde68a] bg-[#fffbeb]">
                            <div class="border-b border-[#fde68a] px-5 py-4">
                                <div class="text-[13.5px] font-semibold text-[#92400e]">Canteen corrections &amp; waivers</div>
                                <div class="mt-0.5 text-[11.5px] text-[#a16207]">The Canteen may ask. Only Accounting decides.</div>
                            </div>
                            <div class="flex flex-col px-5 pb-4 pt-1">
                                <template x-for="r in canteenQueue" :key="r.id">
                                    <div class="flex items-start gap-3 border-b border-[#fef3c7] py-3 last:border-0">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-900"><span x-text="r.reference"></span> · <span x-text="r.kind_label"></span> <span x-text="r.amount_label"></span></div>
                                            <div class="text-[11px] text-slate-600" x-text="r.student_name + ' · ' + r.level_label"></div>
                                            <div class="mt-0.5 text-[11px] text-slate-500" x-text="r.reason"></div>
                                            <div class="mt-0.5 text-[10.5px] text-slate-400" x-text="'Raised by ' + (r.requested_by || 'Canteen') + ' on ' + r.requested_on"></div>
                                        </div>
                                        <button @click="openAdjPanel(r)" :class="adjId === r.id ? 'bg-[#c2410c] text-white border-[#c2410c]' : 'bg-white text-[#c2410c] border-[#fdba74]'" class="h-8 flex-none rounded-lg border px-3 text-[11.5px] font-semibold cursor-pointer">Decide</button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Detail / action panel --}}
                    <div class="flex flex-col gap-4">
                        {{-- Canteen request decision --}}
                        <template x-if="openAdj">
                            <div class="overflow-hidden rounded-xl border border-[#fdba74] bg-white dark:bg-slate-800">
                                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                    <div class="text-[14px] font-bold text-slate-900 dark:text-white"><span x-text="openAdj.reference"></span> · <span x-text="openAdj.kind_label"></span></div>
                                    <div class="text-[11.5px] text-slate-400" x-text="openAdj.student_name + ' · ' + openAdj.amount_label"></div>
                                </div>
                                <div class="flex flex-col gap-3 p-5">
                                    <div class="rounded-[9px] bg-[#f8fafc] px-3.5 py-3 text-[11.5px] text-slate-600 dark:bg-slate-900 dark:text-slate-300" x-text="openAdj.reason"></div>

                                    <p class="text-[11px] leading-relaxed text-slate-500"
                                       x-text="openAdj.kind === 'waiver'
                                           ? 'Approving writes off this amount on the canteen tape. Name who authorised it — writing off school money is above the Cashier\'s own authority.'
                                           : 'Approving posts a single correcting adjustment onto the canteen tape, so the fix appears where the mistake did.'"></p>

                                    <template x-if="adjNeedsAuthority">
                                        <div class="flex flex-col gap-2.5">
                                            <div>
                                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Authorised by</label>
                                                <select x-model="adjForm.authority" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                    <option value="">Select…</option>
                                                    <template x-for="a in waiverAuthorities" :key="a">
                                                        <option :value="a" x-text="a"></option>
                                                    </template>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Approval reference (optional)</label>
                                                <input x-model="adjForm.authority_reference" maxlength="80" placeholder="e.g. SH-2026-021" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                            </div>
                                        </div>
                                    </template>

                                    <div>
                                        <label class="mb-1 block text-[11px] font-semibold text-slate-500">Note <span class="text-slate-400">(required to decline)</span></label>
                                        <textarea x-model="adjForm.note" rows="2" maxlength="300" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                                    </div>

                                    <div x-show="chargeError" x-cloak class="rounded-[8px] border border-[#fecaca] bg-[#fef2f2] px-3 py-2 text-[11px] text-[#b91c1c]" x-text="chargeError"></div>

                                    <div class="flex gap-2">
                                        <button @click="decideAdjustment('decline')" :disabled="chargeBusy || adjForm.note.trim().length < 10" class="h-9 flex-1 rounded-lg border border-[#fecaca] bg-white text-[12px] font-semibold text-[#b91c1c] disabled:opacity-50 dark:bg-slate-800">Decline</button>
                                        <button @click="decideAdjustment('approve')" :disabled="chargeBusy || (adjNeedsAuthority && !adjForm.authority)" class="h-9 flex-1 rounded-lg border-none bg-[#16a34a] text-[12px] font-semibold text-white disabled:opacity-50">Approve</button>
                                    </div>
                                </div>
                            </div>
                        </template>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <template x-if="!openCharge">
                            <div class="px-5 py-16 text-center text-xs text-slate-400">Select a charge to receipt, waive or void it.</div>
                        </template>
                        <template x-if="openCharge">
                            <div>
                                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="text-[14px] font-bold text-slate-900 dark:text-white" x-text="openCharge.reference"></div>
                                            <div class="text-[11.5px] text-slate-400" x-text="openCharge.student_name + ' · ' + (openCharge.level_label || '')"></div>
                                        </div>
                                        <span class="flex-none rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + openCharge.status_bg + ';color:' + openCharge.status_fg" x-text="openCharge.status_label"></span>
                                    </div>
                                </div>

                                <div class="flex flex-col gap-3.5 p-5">
                                    <div class="rounded-[9px] bg-[#f8fafc] px-3.5 py-3 text-[11.5px] dark:bg-slate-900">
                                        <div class="text-slate-600 dark:text-slate-300" x-text="openCharge.description"></div>
                                        <div class="mt-1 text-slate-400">Raised by <span x-text="openCharge.origin_label"></span> on <span x-text="openCharge.posted_on"></span></div>
                                    </div>

                                    <div class="grid grid-cols-3 gap-2.5 text-center">
                                        <div class="rounded-[9px] border border-slate-200 px-2 py-2.5 dark:border-slate-700">
                                            <div class="text-[10px] font-bold uppercase text-slate-400">Assessed</div>
                                            <div class="mt-0.5 text-[14px] font-bold text-slate-900 dark:text-white" x-text="openCharge.amount_label"></div>
                                        </div>
                                        <div class="rounded-[9px] border border-slate-200 px-2 py-2.5 dark:border-slate-700">
                                            <div class="text-[10px] font-bold uppercase text-slate-400">Paid</div>
                                            <div class="mt-0.5 text-[14px] font-bold text-[#15803d]" x-text="openCharge.paid_label"></div>
                                        </div>
                                        <div class="rounded-[9px] border border-slate-200 px-2 py-2.5 dark:border-slate-700">
                                            <div class="text-[10px] font-bold uppercase text-slate-400">Balance</div>
                                            <div class="mt-0.5 text-[14px] font-bold" :style="openCharge.balance > 0 ? 'color:#b91c1c' : 'color:#15803d'" x-text="openCharge.balance_label"></div>
                                        </div>
                                    </div>

                                    {{-- Receipts on file. A voided one stays —
                                         it is still evidence a receipt was
                                         issued and cancelled. --}}
                                    <div x-show="openCharge.payments.length" x-cloak>
                                        <div class="mb-1.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Receipts</div>
                                        <template x-for="p in openCharge.payments" :key="p.id">
                                            <div class="flex items-center gap-2.5 border-b border-slate-50 py-2 last:border-0 dark:border-slate-700">
                                                <div class="min-w-0 flex-1">
                                                    <div class="text-[12px] font-semibold" :class="p.voided ? 'text-slate-400 line-through' : 'text-slate-700 dark:text-slate-200'" x-text="p.or_number"></div>
                                                    <div class="text-[10.5px] text-slate-400" x-text="p.paid_at + ' · ' + p.method_label"></div>
                                                </div>
                                                <div class="flex-none text-right">
                                                    <div class="text-[12px] font-bold" :class="p.voided ? 'text-slate-300 line-through' : 'text-slate-700 dark:text-slate-200'" x-text="p.amount_label"></div>
                                                    <template x-if="p.voidable">
                                                        <button @click="chargeAction = 'void-receipt-' + p.id; chargeForm.reason = ''" class="text-[10.5px] font-semibold text-[#b91c1c]">Void</button>
                                                    </template>
                                                    <template x-if="p.voided">
                                                        <span class="text-[10px] font-bold uppercase text-slate-400">Voided</span>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Actions --}}
                                    <template x-if="!chargeAction">
                                        <div class="flex flex-wrap gap-2">
                                            <template x-if="openCharge.can_receipt">
                                                <button @click="chargeAction = 'receipt'; chargeForm.amount = openCharge.balance" class="h-9.5 flex-1 rounded-lg border-none bg-[#16a34a] px-4 text-[12.5px] font-semibold text-white cursor-pointer">Record payment</button>
                                            </template>
                                            <template x-if="openCharge.can_waive">
                                                <button @click="chargeAction = 'waive'; chargeForm.reason = ''; chargeForm.authority = ''" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Waive</button>
                                            </template>
                                            <template x-if="openCharge.can_void">
                                                <button @click="chargeAction = 'void'; chargeForm.reason = ''" class="h-9.5 rounded-lg border border-[#fecaca] bg-white px-4 text-[12.5px] font-semibold text-[#b91c1c] cursor-pointer dark:bg-slate-800">Void charge</button>
                                            </template>
                                            <template x-if="openCharge.settled">
                                                <div class="w-full rounded-[9px] border border-[#bbf7d0] bg-[#f0fdf4] px-3.5 py-3 text-[11.5px] text-[#15803d]">
                                                    Settled. The office that raised this has already been told — their clearance updated automatically.
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    {{-- Record payment --}}
                                    <template x-if="chargeAction === 'receipt'">
                                        <div class="flex flex-col gap-3 rounded-[10px] border border-slate-200 p-3.5 dark:border-slate-700">
                                            <div class="text-[12px] font-semibold text-slate-700 dark:text-slate-200">Record payment</div>
                                            <div>
                                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Amount (₱)</label>
                                                <input x-model="chargeForm.amount" type="number" min="1" :max="openCharge.balance" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                <p class="mt-1 text-[10.5px] text-slate-400">A part payment is receipted and leaves the balance standing.</p>
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Method</label>
                                                <select x-model="chargeForm.method" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                    <template x-for="(label, key) in chargeMethods" :key="key">
                                                        <option :value="key" x-text="label"></option>
                                                    </template>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Reference no. (optional)</label>
                                                <input x-model="chargeForm.reference_no" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                            </div>
                                            <div x-show="chargeError" x-cloak class="rounded-[8px] border border-[#fecaca] bg-[#fef2f2] px-3 py-2 text-[11px] text-[#b91c1c]" x-text="chargeError"></div>
                                            <div class="flex gap-2">
                                                <button @click="chargeAction = null" class="h-9 flex-1 rounded-lg border border-slate-200 bg-white text-[12px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                                                <button @click="receiptCharge()" :disabled="chargeBusy || !chargeForm.amount" class="h-9 flex-1 rounded-lg border-none bg-[#16a34a] text-[12px] font-semibold text-white disabled:opacity-50">Issue receipt</button>
                                            </div>
                                        </div>
                                    </template>

                                    {{-- Waive --}}
                                    <template x-if="chargeAction === 'waive'">
                                        <div class="flex flex-col gap-3 rounded-[10px] border border-slate-200 p-3.5 dark:border-slate-700">
                                            <div class="text-[12px] font-semibold text-slate-700 dark:text-slate-200">Waive this charge</div>
                                            <div>
                                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Authorised by</label>
                                                <select x-model="chargeForm.authority" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                                    <option value="">Select…</option>
                                                    <template x-for="a in waiverAuthorities" :key="a">
                                                        <option :value="a" x-text="a"></option>
                                                    </template>
                                                </select>
                                                <p class="mt-1 text-[10.5px] text-slate-400">A waiver is above the Cashier's own authority — the record names who approved it.</p>
                                            </div>
                                            <div>
                                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Reason (at least 10 characters)</label>
                                                <textarea x-model="chargeForm.reason" rows="3" maxlength="200" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                                            </div>
                                            <div x-show="chargeError" x-cloak class="rounded-[8px] border border-[#fecaca] bg-[#fef2f2] px-3 py-2 text-[11px] text-[#b91c1c]" x-text="chargeError"></div>
                                            <div class="flex gap-2">
                                                <button @click="chargeAction = null" class="h-9 flex-1 rounded-lg border border-slate-200 bg-white text-[12px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                                                <button @click="waiveCharge()" :disabled="chargeBusy || !chargeForm.authority || chargeForm.reason.trim().length < 10" class="h-9 flex-1 rounded-lg border-none bg-[#0d4c8f] text-[12px] font-semibold text-white disabled:opacity-50">Waive</button>
                                            </div>
                                        </div>
                                    </template>

                                    {{-- Void the charge --}}
                                    <template x-if="chargeAction === 'void'">
                                        <div class="flex flex-col gap-3 rounded-[10px] border border-[#fecaca] p-3.5">
                                            <div class="text-[12px] font-semibold text-[#b91c1c]">Void this charge</div>
                                            <p class="text-[11px] text-slate-500">A void says the assessment was wrong. A waiver says it was owed and the school chose not to collect — they are different facts on the record.</p>
                                            <textarea x-model="chargeForm.reason" rows="3" maxlength="200" placeholder="Why should this never have been assessed?" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                                            <div x-show="chargeError" x-cloak class="rounded-[8px] border border-[#fecaca] bg-[#fef2f2] px-3 py-2 text-[11px] text-[#b91c1c]" x-text="chargeError"></div>
                                            <div class="flex gap-2">
                                                <button @click="chargeAction = null" class="h-9 flex-1 rounded-lg border border-slate-200 bg-white text-[12px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                                                <button @click="voidCharge()" :disabled="chargeBusy || chargeForm.reason.trim().length < 10" class="h-9 flex-1 rounded-lg border-none bg-[#b91c1c] text-[12px] font-semibold text-white disabled:opacity-50">Void charge</button>
                                            </div>
                                        </div>
                                    </template>

                                    {{-- Void a receipt --}}
                                    <template x-for="p in openCharge.payments" :key="'v' + p.id">
                                        <template x-if="chargeAction === 'void-receipt-' + p.id">
                                            <div class="flex flex-col gap-3 rounded-[10px] border border-[#fecaca] p-3.5">
                                                <div class="text-[12px] font-semibold text-[#b91c1c]">Void receipt <span x-text="p.or_number"></span></div>
                                                <p class="text-[11px] text-slate-500">The receipt row is kept — a cancelled receipt is still evidence one was issued.</p>
                                                <textarea x-model="chargeForm.reason" rows="2" maxlength="180" placeholder="Reason" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                                                <div x-show="chargeError" x-cloak class="rounded-[8px] border border-[#fecaca] bg-[#fef2f2] px-3 py-2 text-[11px] text-[#b91c1c]" x-text="chargeError"></div>
                                                <div class="flex gap-2">
                                                    <button @click="chargeAction = null" class="h-9 flex-1 rounded-lg border border-slate-200 bg-white text-[12px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                                                    <button @click="voidChargeReceipt(p.id)" :disabled="chargeBusy || chargeForm.reason.trim().length < 5" class="h-9 flex-1 rounded-lg border-none bg-[#b91c1c] text-[12px] font-semibold text-white disabled:opacity-50">Void receipt</button>
                                                </div>
                                            </div>
                                        </template>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                    </div>
                </div>

                {{-- FINANCIAL CLEARANCE --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:verified-check-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">Financial sign-off is one of the department clearances the Registrar needs before releasing Form 137, a Certificate of Enrolment, or the next school year's slot. Toggle a student to <strong>Cleared</strong> once tuition, and , Other fees are fully settled.</div>
                        <button @click="clearAllEligible()" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg border-none bg-mmsc-blue px-3.5 text-xs font-semibold text-white cursor-pointer">
                            <iconify-icon icon="solar:check-read-bold" width="15"></iconify-icon>Clear all zero-balance (<span x-text="eligibleCount"></span>)
                        </button>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-[#fff7ed]">
                        <div class="flex flex-wrap items-center gap-3 border-b border-[#fed7aa] px-5 py-3.75">
                            <iconify-icon icon="solar:forbidden-circle-bold" width="19" class="flex-none text-[#c2410c]"></iconify-icon>
                            <div class="min-w-60 flex-1">
                                <div class="text-[13px] font-bold text-[#9a3412]">Withdrawal Clearance Tasks</div>
                                <div class="mt-0.5 text-[11.5px] leading-relaxed text-[#a16207]">Routed by the Registrar when a learner withdraws. Accounting is one of five offices — Librarian, Canteen, Guidance, Accounting, School Head — that must sign off before the withdrawal finalizes. Once all five sign off, the record moves to Withdrawn / Transferred Out.</div>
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
                                        <div class="text-[10px] font-bold uppercase tracking-[.05em] text-slate-400">Computed charge</div>
                                        <div class="mt-0.5 text-sm font-bold text-[#9a3412]" x-text="w.charge"></div>
                                        <div class="mt-0.25 text-[10.5px] text-slate-400" x-text="w.band"></div>
                                    </div>
                                    <div class="min-w-30 flex-none text-right">
                                        <div class="text-[10px] font-bold uppercase tracking-[.05em] text-slate-400">Outstanding</div>
                                        <div class="mt-0.5 text-sm font-bold" :style="'color:' + w.balColor" x-text="w.balance"></div>
                                    </div>
                                    <button @click="toggleWithdrawal(w)" :title="w.btnTitle" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg px-3.5 text-xs font-semibold" :style="'border:1px solid ' + w.btnBorder + ';background:' + w.btnBg + ';color:' + w.btnFg + ';cursor:' + w.btnCursor">
                                        <iconify-icon :icon="w.btnIcon" width="14"></iconify-icon><span x-text="w.btnLabel"></span>
                                    </button>
                                </div>
                            </template>
                            <div x-show="wdQueueEmpty" class="bg-white py-6.5 text-center text-[12.5px] text-slate-400">No withdrawal clearance tasks routed to Finance.</div>
                        </div>
                        <div class="flex items-start gap-2.25 bg-[#fffbeb] px-5 py-2.75">
                            <iconify-icon icon="solar:info-circle-linear" width="14" class="mt-0.5 flex-none text-[#a16207]"></iconify-icon>
                            <div class="text-[10.5px] leading-relaxed text-[#a16207]">Charge computed per Art. XIII Sec. 66, Manual of Regulations for Private Schools (10% within week 1, 20% within week 2, 100% thereafter). Finance may override for approved discounts. Sec. 128 permits holding SF10 and Transfer Clearance until the balance is settled.</div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="f in ['All', 'Pending', 'Cleared']" :key="f">
                            <button @click="clearanceFilter = f" :class="clearanceFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <div class="flex h-8.5 min-w-65 max-w-90 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-600 dark:bg-slate-800">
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
                                <tr class="bg-[#f8fafc] dark:bg-slate-900/40">
                                    <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Student</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Tuition</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Other Fees</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Total due</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Remarks</th>
                                    <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Financial sign-off</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="c in clearanceRows" :key="c.sid">
                                    <tr class="border-t border-slate-100 dark:border-slate-700">
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-slate-900 dark:text-white" x-text="c.name"></div>
                                            <div class="text-[11px] text-slate-400" x-text="c.sid + ' · ' + c.level"></div>
                                        </td>
                                        <td class="px-3 py-3 text-right font-semibold" :style="'color:' + c.tColor" x-text="c.tuition"></td>
                                        <td class="px-3 py-3 text-right font-semibold" :style="'color:' + c.mColor" x-text="c.misc"></td>
                                        <td class="px-3 py-3 text-right font-bold" :style="'color:' + c.balColor" x-text="c.total"></td>
                                        <td class="max-w-57.5 px-3 py-3 text-[11.5px] text-slate-400" x-text="c.remark"></td>
                                        <td class="px-5 py-3 text-right">
                                            <button
                                                @click="toggleClearance(rosterBySid(c.sid))"
                                                :title="c.toggleTitle"
                                                class="inline-flex h-8 min-w-32.5 items-center justify-center gap-1.75 rounded-full px-3.25 text-[11.5px] font-bold"
                                                :style="'border:1px solid ' + c.tgBorder + ';background:' + c.tgBg + ';color:' + c.tgFg + ';cursor:' + c.tgCursor"
                                            >
                                                <iconify-icon :icon="c.tgIcon" width="14"></iconify-icon><span x-text="c.tgLabel"></span>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>


                {{-- DAILY COLLECTION REPORT --}}
                <div x-show="screen === 'drawer'" x-cloak class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[380px_1fr]">
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Today's drawer</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">July 30, 2026 · Window 1</div>
                        </div>
                        <div class="flex flex-col gap-2.5 px-5 py-4.5">
                            <template x-for="l in drawerLines" :key="l.label">
                                <div class="flex items-center justify-between border-b border-[#f8fafc] py-2.25 dark:border-slate-700">
                                    <span class="text-xs text-slate-500 dark:text-slate-400" x-text="l.label"></span>
                                    <span class="text-[13px] font-bold" :style="'color:' + l.color" x-text="l.value"></span>
                                </div>
                            </template>
                            <button @click="closeDrawer()" :disabled="drawerClosed" class="mt-1.5 flex h-10.5 items-center justify-center gap-2 rounded-[9px] border-none text-[12.5px] font-bold" :style="'background:' + closeBtnBg + ';color:' + closeBtnFg + ';cursor:' + (drawerClosed ? 'default' : 'pointer')">
                                <iconify-icon :icon="closeBtnIcon" width="15"></iconify-icon><span x-text="closeBtnLabel"></span>
                            </button>
                            <div class="text-center text-[11px] leading-relaxed text-slate-400">Closing submits the day's collection summary to the Admin Portal for review.</div>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Submitted collection reports</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Mirrors what Admin sees under Finance &amp; Fees</div>
                        </div>
                        <div class="overflow-x-auto">
                        <table class="w-full min-w-170 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="bg-[#f8fafc] dark:bg-slate-900/40">
                                    <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Date</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Opening float</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Collected</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Transactions</th>
                                    <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="h in drawerHistory" :key="h.date">
                                    <tr class="border-t border-slate-100 dark:border-slate-700">
                                        <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white" x-text="h.date"></td>
                                        <td class="px-3 py-3 text-right text-slate-500 dark:text-slate-400" x-text="h.opening"></td>
                                        <td class="px-3 py-3 text-right font-bold text-[#15803d]" x-text="h.collected"></td>
                                        <td class="px-3 py-3 text-right text-slate-500 dark:text-slate-400" x-text="h.count"></td>
                                        <td class="px-5 py-3"><span class="rounded-full px-2.5 py-1 text-[11.5px] font-bold" :style="'background:' + h.stBg + ';color:' + h.stFg" x-text="h.status"></span></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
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
                                <span class="rounded-full bg-[#fef3c7] px-2.75 py-1 text-[11px] font-bold text-[#a16207]">Cashier / Finance</span>
                                <span class="rounded-full bg-[#f0fdf4] px-2.75 py-1 text-[11px] font-bold text-[#15803d]">Active</span>
                            </div>
                        </div>
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-3.75 text-[13px] font-semibold text-slate-900 dark:border-slate-700 dark:text-white">Account details</div>
                            <div class="px-5 pb-4 pt-2">
                                <template x-for="f in [
                                    { label: 'Employee no.', value: 'MMSC-EMP-0114' },
                                    { label: 'Office', value: 'Finance Office · Window 1' },
                                    { label: 'Role', value: 'Cashier / Finance Officer' },
                                    { label: 'Reports to', value: 'Fr. Ramon P. Dizon' },
                                    { label: 'Contact', value: '0917 553 2018' },
                                    { label: 'Last sign-in', value: 'Today, 7:02 AM' },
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
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Preferences</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Applies to this account only — role permissions are set by Admin</div>
                            </div>
                            <div class="px-5 pb-4 pt-2">
                                <div class="flex items-center gap-3.5 border-b border-[#f8fafc] py-3.25 dark:border-slate-700">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Confirm before voiding a receipt</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Voids still require Admin authorisation to take effect</div>
                                    </div>
                                    <button @click="prefs.confirmVoid = !prefs.confirmVoid" :class="prefs.confirmVoid ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                                <div class="flex items-center gap-3.5 border-b border-[#f8fafc] py-3.25 dark:border-slate-700">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Auto-print O.R. after posting</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Sends the receipt straight to the counter printer</div>
                                    </div>
                                    <button @click="prefs.autoPrint = !prefs.autoPrint" :class="prefs.autoPrint ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                                <div class="flex items-center gap-3.5 border-b border-[#f8fafc] py-3.25 dark:border-slate-700">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Notify parent on payment posted</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Pushes the new balance to the Parent Portal immediately</div>
                                    </div>
                                    <button @click="prefs.notifyParent = !prefs.notifyParent" :class="prefs.notifyParent ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                                <div class="flex items-center gap-3.5 py-3.25">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Notify Registrar on clearance change</div>
                                        <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">Alerts records when a student is cleared or reverted</div>
                                    </div>
                                    <button @click="prefs.notifyRegistrar = !prefs.notifyRegistrar" :class="prefs.notifyRegistrar ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Receipt series</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Official receipt numbering for this window</div>
                            </div>
                            <div class="grid grid-cols-1 gap-3.5 px-5 py-4.5 sm:grid-cols-3">
                                <div class="rounded-[10px] border border-[#eef2f7] bg-[#f8fafc] p-3.5 dark:border-slate-700 dark:bg-slate-900">
                                    <div class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Current series</div>
                                    <div class="mt-1.25 text-[15px] font-bold text-slate-900 dark:text-white">OR-26</div>
                                </div>
                                <div class="rounded-[10px] border border-[#eef2f7] bg-[#f8fafc] p-3.5 dark:border-slate-700 dark:bg-slate-900">
                                    <div class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Next number</div>
                                    <div class="mt-1.25 text-[15px] font-bold text-slate-900 dark:text-white" x-text="nextOr"></div>
                                </div>
                                <div class="rounded-[10px] border border-[#eef2f7] bg-[#f8fafc] p-3.5 dark:border-slate-700 dark:bg-slate-900">
                                    <div class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Booklet ends at</div>
                                    <div class="mt-1.25 text-[15px] font-bold text-slate-900 dark:text-white">OR-26-05000</div>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Security</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Account recovery and lockouts are handled by the Admin Portal</div>
                            </div>
                            <div class="flex flex-wrap gap-2.5 px-5 py-4.5">
                                <button @click="flash('Password change link sent to ' + profile.email)" class="h-9 rounded-lg border border-slate-200 bg-white px-3.75 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">Change password</button>
                                <button @click="flash('Two-factor re-enrolment requested — Admin will approve')" class="h-9 rounded-lg border border-slate-200 bg-white px-3.75 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">Re-enrol two-factor device</button>
                                <button type="submit" form="logout-form" class="inline-flex h-9 items-center rounded-lg border border-[#fecaca] bg-white px-3.75 text-xs font-semibold text-[#b91c1c] cursor-pointer">Sign out of all devices</button>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>

        {{-- LEDGER MODAL --}}
        <div x-show="ledgerOpen" x-cloak @click="closeLedger()" class="fixed inset-0 z-80 flex items-center justify-center bg-slate-900/45 p-8">
            <div @click.stop class="max-h-full w-full max-w-165 overflow-y-auto rounded-2xl bg-white shadow-[0_24px_60px_rgba(0,0,0,.3)] dark:bg-slate-900" x-show="openStudent">
                <template x-if="openStudent">
                    <div>
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-700">
                            <div>
                                <div class="text-[15px] font-bold text-slate-900 dark:text-white" x-text="openStudent.name"></div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="openStudent.sid + ' · ' + openStudent.level + ' · ' + openStudent.plan + ' plan'"></div>
                            </div>
                            <button @click="closeLedger()" class="flex h-7 w-7 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 cursor-pointer dark:border-slate-600 dark:bg-slate-800">
                                <iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon>
                            </button>
                        </div>
                        <div class="flex flex-col gap-4 px-5.5 py-5">
                            <div class="flex items-center gap-2 rounded-[9px] px-3.25 py-2.25 text-[11.5px] font-bold tracking-[.02em]" :class="ledgerClrCleared ? 'text-[#15803d]' : 'text-[#a16207]'" :style="ledgerClrCleared ? 'background:#f0fdf4;border:1px solid #bbf7d0' : 'background:#fffbeb;border:1px solid #fde68a'">
                                <iconify-icon :icon="ledgerClrCleared ? 'solar:check-circle-bold' : 'solar:hourglass-bold'" width="15"></iconify-icon>ACCOUNT STATUS: <span x-text="ledgerClrCleared ? 'CLEARED' : 'PENDING'"></span>
                            </div>
                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                                <template x-for="s in ledgerSummary" :key="s.label">
                                    <div class="rounded-[10px] border border-[#eef2f7] bg-[#f8fafc] p-3.5 dark:border-slate-700 dark:bg-slate-800">
                                        <div class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400" x-text="s.label"></div>
                                        <div class="mt-1 text-[17px] font-bold" :style="'color:' + s.color" x-text="s.value"></div>
                                    </div>
                                </template>
                            </div>
                            <div>
                                <div class="mb-2 text-xs font-bold text-slate-900 dark:text-white">Assessment breakdown</div>
                                <div class="overflow-hidden rounded-[10px] border border-[#eef2f7] dark:border-slate-700">
                                    <div class="grid grid-cols-[1.4fr_1fr_1fr_1fr] gap-2 bg-[#f8fafc] px-3.5 py-2 text-[10px] font-bold uppercase tracking-[.04em] text-slate-400 dark:bg-slate-800">
                                        <span>Particulars</span><span class="text-right">Assessed</span><span class="text-right">Paid</span><span class="text-right">Balance</span>
                                    </div>
                                    <template x-for="b in ledgerBreakdown" :key="b.label">
                                        <div class="grid grid-cols-[1.4fr_1fr_1fr_1fr] gap-2 border-t border-[#f8fafc] px-3.5 py-2.75 text-xs dark:border-slate-700">
                                            <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="b.label"></span>
                                            <span class="text-right text-slate-400" x-text="b.assessed"></span>
                                            <span class="text-right font-semibold text-[#15803d]" x-text="b.paid"></span>
                                            <span class="text-right font-bold" :style="'color:' + b.color" x-text="b.due"></span>
                                        </div>
                                    </template>
                                    <div x-show="ledgerVoucherLine" class="grid grid-cols-[1.4fr_1fr_1fr_1fr] gap-2 border-t border-[#f8fafc] bg-[#eff6ff] px-3.5 py-2.75 text-xs dark:border-slate-700">
                                        <span class="font-semibold text-[#1d4ed8]" x-text="ledgerVoucherLine?.label"></span>
                                        <span class="text-right text-[#1d4ed8]" x-text="ledgerVoucherLine?.amount"></span>
                                        <span class="text-right text-[#1d4ed8]">Credited</span>
                                        <span class="text-right text-[#1d4ed8]">—</span>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="mb-2 text-xs font-bold text-slate-900 dark:text-white">Payment history</div>
                                <div class="flex flex-col">
                                    <template x-for="h in ledgerHistoryRows" :key="h.ref">
                                        <div class="flex items-center gap-3 border-b border-[#f8fafc] py-2.5 dark:border-slate-700">
                                            <div class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] bg-[#f0fdf4]">
                                                <iconify-icon icon="solar:card-recive-bold" width="14" class="text-[#15803d]"></iconify-icon>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-xs font-semibold text-slate-900 dark:text-white" x-text="h.particular"></div>
                                                <div class="text-[11px] text-slate-400" x-text="h.date + ' · ' + h.mode + ' · O.R. ' + h.ref"></div>
                                            </div>
                                            <span class="flex-none text-[12.5px] font-bold text-[#15803d]" x-text="h.amount"></span>
                                        </div>
                                    </template>
                                    <div x-show="ledgerHistoryRows.length === 0" class="py-5 text-center text-xs text-slate-400">No payments recorded yet</div>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-[11px] px-4 py-3.5" :class="ledgerClrCleared ? 'text-[#15803d]' : 'text-[#a16207]'" :style="ledgerClrCleared ? 'background:#f0fdf4;border:1px solid #bbf7d0' : 'background:#fffbeb;border:1px solid #fde68a'">
                                <div>
                                    <div class="text-xs font-bold" x-text="'Financial clearance · ' + (ledgerClrCleared ? 'Cleared' : 'Pending')"></div>
                                    <div class="mt-0.5 text-[11px] text-slate-500" x-text="ledgerClrCleared ? 'Visible to the Registrar and to the parent portal' : 'Document release stays blocked until settled'"></div>
                                </div>
                                <button @click="ledgerTogglePay()" class="h-8.5 flex-none rounded-lg px-3.5 text-xs font-bold" :class="ledgerClrCleared ? 'bg-white text-[#a16207] border border-[#fde68a]' : 'bg-mmsc-blue text-white border-none'" x-text="ledgerClrCleared ? 'Revert to Pending' : 'Mark Cleared'"></button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- THE CASHIER'S ADMISSION WINDOW --}}
        <div x-show="admOpenId !== null" x-cloak @click="closeAdmission()" class="fixed inset-0 z-[260] flex items-start justify-center overflow-y-auto bg-slate-900/60 p-4 sm:p-8">
            <template x-if="admTarget">
                <div @click.stop class="my-auto w-full max-w-[900px] overflow-hidden rounded-2xl bg-white shadow-[0_24px_60px_-12px_rgba(0,0,0,.45)] dark:bg-slate-900">

                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-6 py-4.5 dark:border-slate-700">
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-slate-900 dark:text-white" x-text="admTarget.name"></div>
                            <div class="mt-0.75 text-[11.5px] text-slate-400">
                                <span x-text="admTarget.reference_code"></span> · <span x-text="admTarget.type"></span>
                                <span x-show="admTarget.guardian"> · guardian <span x-text="admTarget.guardian"></span></span>
                            </div>
                        </div>
                        <button @click="closeAdmission()" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:border-slate-600 dark:bg-slate-800">
                            <iconify-icon icon="solar:close-circle-linear" width="16"></iconify-icon>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 gap-0 lg:grid-cols-[1fr_1fr]">

                        {{-- ---------- Assessment ---------- --}}
                        <div class="flex flex-col gap-3.5 border-b border-slate-100 px-6 py-5 dark:border-slate-700 lg:border-b-0 lg:border-r">
                            <div class="text-[10.5px] font-bold uppercase tracking-[.07em] text-slate-400">Assessment</div>

                            <div class="grid grid-cols-2 gap-3">
                                <label class="flex min-w-0 flex-col gap-1.25">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Entering grade</span>
                                    <select x-model="admGrade" class="h-9 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 text-[12.5px] text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">
                                        <template x-for="g in admTarget.grade_options" :key="g">
                                            <option :value="g" x-text="g"></option>
                                        </template>
                                    </select>
                                </label>
                                <label class="flex min-w-0 flex-col gap-1.25">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Payment plan</span>
                                    <select x-model="admPlan" class="h-9 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 text-[12.5px] text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">
                                        <template x-for="p in admTarget.plan_options" :key="p.value">
                                            <option :value="p.value" x-text="p.label"></option>
                                        </template>
                                    </select>
                                </label>
                            </div>

                            {{-- Only meaningful for an SHS voucher holder; the cap
                                 depends on MMSC's DepEd location category. --}}
                            <label x-show="admTarget.grade_band === 'shs' && admTarget.declared_subsidy" x-cloak class="flex max-w-45 flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Voucher category</span>
                                <select x-model="admCategory" class="h-9 rounded-lg border border-slate-200 bg-white px-2.5 text-[12.5px] text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">
                                    <template x-for="c in admTarget.voucher_categories" :key="c">
                                        <option :value="c" x-text="'Categories ' + c.split('').join(', ')"></option>
                                    </template>
                                </select>
                            </label>

                            <div class="flex flex-col gap-1.5 rounded-lg border border-slate-100 bg-[#f8fafc] px-3.5 py-3 text-[12px] dark:border-slate-700 dark:bg-slate-800">
                                <template x-if="admTarget.assessment || admTarget.proposed">
                                    <div class="flex flex-col gap-1.5">
                                        <div class="flex justify-between text-slate-500 dark:text-slate-400"><span>Tuition</span><span x-text="(admTarget.assessment || admTarget.proposed).tuition_label"></span></div>
                                        <div class="flex justify-between text-slate-500 dark:text-slate-400"><span>Other fees</span><span x-text="(admTarget.assessment || admTarget.proposed).other_fees_label"></span></div>
                                        <template x-if="(admTarget.assessment || admTarget.proposed).subsidy_amount > 0">
                                            <div class="flex justify-between font-semibold text-[#15803d]">
                                                <span x-text="(admTarget.assessment || admTarget.proposed).subsidy_label || 'Subsidy'"></span>
                                                <span>−<span x-text="(admTarget.assessment || admTarget.proposed).subsidy_amount_label"></span></span>
                                            </div>
                                        </template>
                                        <div class="mt-1 flex justify-between border-t border-slate-200 pt-2 text-[13px] font-bold text-slate-900 dark:border-slate-600 dark:text-white">
                                            <span>Net assessment</span><span x-text="(admTarget.assessment || admTarget.proposed).net_total_label"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Required at enrollment</span>
                                <input type="number" min="0" x-model="admDown" class="h-9 rounded-lg border border-slate-200 px-2.75 text-[12.5px] font-semibold text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">
                                <span class="text-[10.5px] leading-relaxed text-slate-400">Other fees in full plus the tuition down payment. Adjustable at the parent's request.</span>
                            </label>

                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Remarks</span>
                                <textarea x-model="admRemarks" rows="2" placeholder="e.g. plan switched to Monthly on the guardian's request" class="resize-y rounded-lg border border-slate-200 px-2.75 py-2 text-[12px] text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200"></textarea>
                            </label>

                            <button @click="saveAssessment()" :disabled="admBusy" class="h-9 rounded-lg border border-[#0d4c8f] bg-white px-4 text-[12.5px] font-bold text-[#0d4c8f] disabled:opacity-50 dark:bg-slate-800">
                                <span x-text="admTarget.assessment ? 'Update assessment' : 'Save assessment'"></span>
                            </button>

                            <template x-if="admTarget.assessment && admTarget.assessment.installment_summary">
                                <div class="rounded-lg border border-[#dbeafe] bg-[#eff6ff] px-3 py-2.5 text-[11px] leading-relaxed text-[#1e3a5f]">
                                    After enrollment: <strong x-text="admTarget.assessment.installment_summary"></strong>
                                    on the <span x-text="admTarget.assessment.plan_label"></span>.
                                </div>
                            </template>
                        </div>

                        {{-- ---------- Payment ---------- --}}
                        <div class="flex flex-col gap-3.5 px-6 py-5">
                            <div class="text-[10.5px] font-bold uppercase tracking-[.07em] text-slate-400">Payment</div>

                            <template x-if="!admTarget.assessment">
                                <div class="rounded-lg border border-[#fde68a] bg-[#fffbeb] px-3.5 py-3 text-[11.5px] leading-relaxed text-[#78350f]">
                                    Save the assessment first — a receipt has to be issued against a figure the parent has agreed to.
                                </div>
                            </template>

                            <template x-if="admTarget.assessment">
                                <div class="flex flex-col gap-3.5">
                                    <div class="flex items-baseline justify-between rounded-lg border border-slate-100 bg-[#f8fafc] px-3.5 py-3 dark:border-slate-700 dark:bg-slate-800">
                                        <span class="text-[11.5px] font-semibold text-slate-500 dark:text-slate-400">Still due now</span>
                                        <span class="text-[19px] font-bold" :class="admTarget.assessment.settled ? 'text-[#15803d]' : 'text-slate-900 dark:text-white'" x-text="admTarget.assessment.settled ? 'Settled' : admTarget.assessment.shortfall_label"></span>
                                    </div>

                                    <div class="grid grid-cols-2 gap-3">
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Amount received</span>
                                            <input type="number" min="1" x-model="admAmount" class="h-9 w-full min-w-0 rounded-lg border border-slate-200 px-2.75 text-[12.5px] font-semibold text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Method</span>
                                            <select x-model="admMethod" class="h-9 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 text-[12.5px] text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">
                                                <template x-for="m in payMethods" :key="m"><option :value="m" x-text="m"></option></template>
                                            </select>
                                        </label>
                                    </div>

                                    <label x-show="admMethod !== 'Cash'" x-cloak class="flex flex-col gap-1.25">
                                        <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Cheque / transfer reference</span>
                                        <input x-model="admRef" placeholder="e.g. BPI 0098412" class="h-9 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">
                                    </label>

                                    {{-- The O.R. number is allocated by the system, never
                                         typed, so the receipt book cannot gain a duplicate
                                         or a gap. --}}
                                    <div class="rounded-lg border border-slate-100 bg-[#f8fafc] px-3 py-2.5 text-[11px] leading-relaxed text-slate-500 dark:border-slate-700 dark:bg-slate-800">
                                        The Official Receipt number is generated automatically when you log the payment.
                                    </div>

                                    <button @click="recordPayment()" :disabled="!admPaymentValid || admBusy"
                                        :class="admPaymentValid && !admBusy ? 'bg-[#16a34a]' : 'bg-slate-300 cursor-not-allowed'"
                                        class="h-9.5 rounded-lg border-none px-4 text-[12.5px] font-bold text-white">Verify &amp; Log Payment</button>

                                    <template x-if="admTarget.payments.length">
                                        <div class="flex flex-col gap-2">
                                            <div class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Receipts issued</div>
                                            <template x-for="p in admTarget.payments" :key="p.or_number">
                                                <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 px-3 py-2 text-[11.5px] dark:border-slate-700">
                                                    <div class="min-w-0">
                                                        <div class="font-semibold text-slate-800 dark:text-slate-200" x-text="p.or_number"></div>
                                                        <div class="text-[10.5px] text-slate-400"><span x-text="p.method"></span> · <span x-text="p.paid_at"></span></div>
                                                    </div>
                                                    <div class="flex flex-none items-center gap-2">
                                                        <span class="font-bold text-slate-900 dark:text-white" x-text="p.amount_label"></span>
                                                        <button x-show="p.voidable" @click="voidPayment(p.or_number)" class="text-[10.5px] font-semibold text-[#dc2626]">Void</button>
                                                    </div>
                                                </div>
                                            </template>
                                            <div class="flex justify-between border-t border-slate-100 pt-2 text-[12px] font-bold text-slate-900 dark:border-slate-700 dark:text-white">
                                                <span>Total received</span><span x-text="admTarget.total_paid_label"></span>
                                            </div>
                                        </div>
                                    </template>

                                    <div class="mt-1 border-t border-slate-100 pt-3.5 dark:border-slate-700">
                                        <button @click="clearPayment()" :disabled="!admTarget.can.clear || admBusy"
                                            :class="admTarget.can.clear && !admBusy ? 'bg-[#0d4c8f]' : 'bg-slate-200 text-slate-400 cursor-not-allowed dark:bg-slate-700'"
                                            class="h-10 w-full rounded-lg border-none px-4 text-[13px] font-bold text-white">Clear payment &amp; return to Registrar</button>
                                        <div class="mt-2 text-[11px] leading-relaxed text-slate-400">
                                            <span x-show="admTarget.can.clear">This marks the applicant <strong>Payment Cleared</strong> and hands them back for sectioning and final enrollment.</span>
                                            <span x-show="!admTarget.can.clear" x-text="'Receive ' + admTarget.assessment.shortfall_label + ' more before this applicant can be cleared.'"></span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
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
