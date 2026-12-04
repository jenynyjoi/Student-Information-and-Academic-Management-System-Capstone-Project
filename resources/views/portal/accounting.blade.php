@php
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:widget-5-bold', 'label' => 'Dashboard', 'count' => null],
    ]],
    ['title' => 'Collections', 'items' => [
        ['tab' => 'admission', 'icon' => 'solar:user-plus-bold', 'label' => 'Admission Payments', 'count' => null],
        // Non-tuition charges other offices raise — the Library's lost and
        // damaged materials, and the Canteen's escalated balances.
        ['tab' => 'charges', 'icon' => 'solar:clipboard-list-bold', 'label' => 'Other Charges', 'count' => null],
        ['tab' => 'ledgers', 'icon' => 'solar:bill-list-bold', 'label' => 'Student Ledgers', 'count' => null],
        ['tab' => 'payments', 'icon' => 'solar:card-recive-bold', 'label' => 'Record Payment', 'count' => null],
        ['tab' => 'drawer', 'icon' => 'solar:safe-2-bold', 'label' => 'Daily Collection', 'count' => null],
    ]],
    ['title' => 'Sign-off', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:verified-check-bold', 'label' => 'Financial Clearance', 'count' => null],
    ]],
    ['title' => 'Requests', 'items' => [
        ['tab' => 'document-requests', 'icon' => 'solar:document-text-bold', 'label' => 'Document Requests', 'count' => null],
    ]],
];
@endphp
<x-layout title="Accounting Portal — myMMSC" body-class="font-poppins">
    <x-slot:head>
    </x-slot:head>

    <script>
        function accountingPortalData() {
            /*
             * Every screen in this portal reads real data. Three payloads, kept
             * apart because they answer three different questions about money:
             *
             *   ADMISSION  an *applicant's* enrollment payment, which gates
             *              `payment_cleared` and has no students row behind it.
             *   CHARGES    non-tuition assessments another office raised,
             *              ordered by money rather than by learner.
             *   ACCOUNTING an *enrolled learner's* annual bill, receipts,
             *              balance and financial clearance — plus the drawer.
             *
             * Note: no `?? [...]` default inside any of the json directives
             * below. Blade's argument matcher breaks on a nested bracket in the
             * expression and emits PHP that only fails when the view is
             * *executed* — `view:cache` compiles it happily and the error
             * surfaces as a 500 on the live page. The controller always
             * supplies these keys. (And the directive is deliberately not
             * spelled out in this comment: a Blade comment is compiled too, so
             * writing it here would trip the very bug it describes.)
             */
            const ADMISSION = @json($admissionRowsRaw);
            const ADMISSION_STATS = @json($admissionStatsRaw);
            const PAY_METHODS = @json($paymentMethodsRaw);
            const ADM_URLS = {
                base: @json(url('accounting/admissions')),
                csrf: @json(csrf_token()),
            };

            const CHARGES = @json($chargeLedgerRaw);
            const CANTEEN_REQUESTS = @json($canteenRequestsRaw);
            const CHARGE_URLS = {
                base: @json(url('accounting/charges')),
                sync: @json(url('accounting/charges/sync')),
                canteenAdjustments: @json(url('accounting/canteen-adjustments')),
            };

            const ACCOUNTING = @json($accountingRaw);
            const ACCT_URLS = {
                assessments: @json(url('accounting/assessments')),
                ledger: @json(url('accounting/ledger/students')),
                clearance: @json(url('accounting/clearance/students')),
                drawer: @json(url('accounting/drawer')),
                sync: @json(url('accounting/sync/portal')),
            };

            const peso = (n) => '₱' + Math.round(n || 0).toLocaleString('en-US');

            const TITLES = {
                dashboard: ['Finance Dashboard', 'Collections, receivables, and financial clearance standing'],
                ledgers: ['Student Ledgers', 'Assessed fees, payments received, and running balances'],
                payments: ['Record Payment', 'Encode over-the-counter collections against a named liability'],
                admission: ['Admission Payments', 'Down payments and fee agreements for applicants awaiting payment clearing'],
                charges: ['Other Charges', 'Non-tuition assessments raised by other offices — only Accounting settles them'],
                clearance: ['Financial Clearance', "Accounting's own sign-off — one of seven offices, and only ever its own"],
                drawer: ['Daily Collection Report', 'Open the drawer, count it, and submit the day summary'],
                settings: ['Profile & Settings', 'Your account details, window preferences, and receipt series'],
            };

            return {
                screen: 'dashboard', collapsed: true, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
                documentRequestsBadge: @json($documentRequestSummary['count']),
                userMenuOpen: false, notificationOpen: false,
                toast: '', toastTimer: null,
                profile: { name: @json(auth()->user()?->name ?? 'Accounting'), email: @json(auth()->user()?->email ?? ''), ini: 'AC' },

                /*
                 * Reactive properties, not the closed-over consts. A closure
                 * variable reassignment is invisible to Alpine — only a
                 * property its proxy tracks re-renders when a background sync
                 * replaces it wholesale.
                 */
                _acct: ACCOUNTING,
                _ledger: CHARGES,
                _canteenRequests: CANTEEN_REQUESTS,

                /* Form state lives apart from server data on purpose: a
                 * background refetch reassigns the latter and never touches
                 * what the Cashier is mid-way through typing. */
                query: '', ledgerFilter: 'All', clearanceFilter: 'All',
                gradeFilter: 'All grade levels', sectionFilter: 'All sections',
                clearancePage: 1, clearancePerPage: 25,
                busy: false, error: '',

                openSid: null, ledgerOpen: false,
                assessOpen: false,
                assessForm: { payment_plan: 'quarterly', subsidy_type: '', subsidy_amount: '', subsidy_reference: '', notes: '' },
                itemForm: { category: 'other', label: '', amount: '', note: '' },
                editingItemId: null,
                voidForm: { reason: '' }, voidTarget: null,

                paySid: null, payQuery: '', payDropdownOpen: false,
                payMethod: 'cash', payReference: '', payRemarks: '', payAlloc: {},

                clearTarget: null, clearOverride: '', clearNote: '',
                holdTarget: null, holdReason: '',
                revertTarget: null, revertReason: '',

                drawerFloat: '', drawerCount: '', drawerNotes: '',

                // Cosmetic window preferences on the Settings screen. Not
                // persisted anywhere yet — that screen is unchanged from the
                // original and is the one part of this portal still to wire.
                prefs: { confirmVoid: true, autoPrint: true, notifyParent: true, notifyRegistrar: false },

                chargeQuery: '', chargeFilter: 'Open', chargeId: null, chargeAction: null,
                chargeBusy: false, chargeError: '',
                chargeForm: { amount: '', method: 'cash', reference_no: '', remarks: '', reason: '', authority: '' },
                adjId: null, adjAction: null, adjForm: { authority: '', authority_reference: '', note: '' },

                init() {
                    window.addEventListener('document-request-badge-updated', event => { this.documentRequestsBadge = event.detail.count; });
                    ['query', 'gradeFilter', 'sectionFilter', 'clearanceFilter'].forEach(key => {
                        this.$watch(key, () => { this.clearancePage = 1; });
                    });
                    if (!window.MMSCRealtime) return;
                    window.MMSCRealtime.onSync('accounting.workspace');
                    window.MMSCRealtime.sync.register('accounting:charges', () => this.syncLedger());
                    window.MMSCRealtime.sync.register('accounting:adjustments', () => this.syncLedger());
                    window.MMSCRealtime.sync.register('accounting:ledger', () => this.syncAccounting());
                    window.MMSCRealtime.sync.register('accounting:clearance', () => this.syncAccounting());
                    window.MMSCRealtime.sync.register('accounting:drawer', () => this.syncAccounting());
                },

                async syncAccounting() {
                    try {
                        const res = await fetch(ACCT_URLS.sync, { headers: { 'Accept': 'application/json' } });
                        if (res.ok) this._acct = (await res.json()).accounting;
                    } catch (e) { /* the screen keeps showing what it had */ }
                },

                /* ============ Shared helpers ============ */

                peso(n) { return peso(n); },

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
                get navGroupsCounts() {
                    return {
                        admission: this.admWaiting.length,
                        charges: this.chargeQueueCount,
                        clearance: this.clearancePending,
                        'document-requests': this.documentRequestsBadge,
                    };
                },

                go(screen, extra) { this.screen = screen; this.userMenuOpen = false; this.notificationOpen = false; this.mobileSidebarOpen = false; if (extra) Object.assign(this, extra); },
                flash(msg) { this.toast = msg; clearTimeout(this.toastTimer); this.toastTimer = setTimeout(() => { this.toast = ''; }, 2600); },

                get pageTitle() { return (TITLES[this.screen] || TITLES.dashboard)[0]; },
                get pageSubtitle() { return (TITLES[this.screen] || TITLES.dashboard)[1]; },

                /* Applicants the Registrar has released to this window but
                 * whose enrollment payment has not cleared. Distinct from an
                 * enrolled learner's balance: they hold no `students` row yet,
                 * which is why admission has a queue of its own. */
                get admWaiting() { return this.admissionQueue.filter(a => !a.cleared); },
                get admBannerText() {
                    const n = this.admWaiting.length;
                    return n === 1
                        ? '1 applicant has been verified onsite and is waiting at the cashier.'
                        : n + ' applicants have been verified onsite and are waiting at the cashier.';
                },
                get chargeQueueCount() { return this.openCharges.length + this.canteenQueue.length; },
                get notifications() {
                    return [
                        { key: 'admission', label: 'Applicants awaiting payment', count: this.admWaiting.length, screen: 'admission' },
                        { key: 'charges', label: 'Open charges', count: this.openCharges.length, screen: 'charges' },
                        { key: 'adjustments', label: 'Canteen adjustments to review', count: this.canteenQueue.length, screen: 'charges' },
                        { key: 'clearance', label: 'Learners needing clearance review', count: this.clearancePending, screen: 'clearance' },
                    ].filter(item => item.count > 0);
                },
                get notificationCount() {
                    return this.notifications.reduce((total, item) => total + item.count, 0);
                },

                /* ============ The enrolled-learner ledger ============ */

                get learners() { return this._acct.learners || []; },
                get stats() { return this._acct.stats || {}; },
                get receivables() { return this._acct.receivables || []; },
                get drawer() { return this._acct.drawer || null; },
                get categories() { return this._acct.categories || {}; },
                get plans() { return this._acct.plans || {}; },
                get methods() { return this._acct.methods || {}; },
                get overrideReasons() { return this._acct.override_reasons || []; },
                get gradeOptions() { return this._acct.grades || []; },
                get sectionOptions() { return this._acct.sections || []; },

                get filteredLearners() {
                    const q = this.query.trim().toLowerCase();
                    return this.learners.filter(l => {
                        if (this.gradeFilter !== 'All grade levels' && l.grade_level !== this.gradeFilter) return false;
                        if (this.sectionFilter !== 'All sections' && l.section !== this.sectionFilter) return false;
                        if (this.ledgerFilter === 'Outstanding' && l.totals.balance <= 0) return false;
                        if (this.ledgerFilter === 'Fully paid' && (l.totals.balance > 0 || l.financial_state !== 'assessed')) return false;
                        if (this.ledgerFilter === 'Not yet assessed' && l.financial_state !== 'not_assessed') return false;
                        if (!q) return true;
                        return [l.name, l.student_no, l.level_label].filter(Boolean).some(v => String(v).toLowerCase().includes(q));
                    });
                },

                get openStudent() { return this.learners.find(l => l.id === this.openSid) || null; },

                openLedger(id) { this.openSid = id; this.ledgerOpen = true; this.error = ''; },
                closeLedger() { this.ledgerOpen = false; this.assessOpen = false; this.editingItemId = null; },

                /* ---- Assessment ---- */

                openAssess() {
                    const s = this.openStudent;
                    if (!s) return;
                    this.assessForm = {
                        payment_plan: (s.assessment && s.assessment.payment_plan) || 'quarterly',
                        subsidy_type: (s.assessment && s.assessment.subsidy_type) || '',
                        subsidy_amount: (s.assessment && s.assessment.subsidy_amount) || '',
                        subsidy_reference: (s.assessment && s.assessment.subsidy_reference) || '',
                        notes: (s.assessment && s.assessment.notes) || '',
                    };
                    this.assessOpen = true;
                    this.error = '';
                },

                async createAssessment() {
                    const s = this.openStudent;
                    if (!s) return;
                    const body = Object.assign({}, this.assessForm);
                    if (!body.subsidy_amount) { delete body.subsidy_amount; delete body.subsidy_type; delete body.subsidy_reference; }
                    const res = await this.post(`${ACCT_URLS.assessments}/students/${s.id}`, body);
                    if (res && !res.error) { this.assessOpen = false; this.flash(res.message); }
                },

                async addItem() {
                    const s = this.openStudent;
                    if (!s || !s.assessment) return;
                    const res = await this.post(`${ACCT_URLS.assessments}/${s.assessment.id}/items`, {
                        category: this.itemForm.category,
                        label: this.itemForm.label,
                        note: this.itemForm.note || null,
                        amount: Number(this.itemForm.amount),
                    });
                    if (res && !res.error) {
                        this.itemForm = { category: 'other', label: '', amount: '', note: '' };
                        this.flash(res.message);
                    }
                },

                async removeItem(itemId) {
                    const s = this.openStudent;
                    if (!s || !s.assessment) return;
                    const res = await this.post(`${ACCT_URLS.assessments}/${s.assessment.id}/items/${itemId}`, {}, 'DELETE');
                    if (res && !res.error) this.flash(res.message);
                },

                async finalizeAssessment() {
                    const s = this.openStudent;
                    if (!s || !s.assessment) return;
                    const res = await this.post(`${ACCT_URLS.assessments}/${s.assessment.id}/finalize`, {});
                    if (res && !res.error) this.flash(res.message);
                },

                async voidAssessment() {
                    const s = this.openStudent;
                    if (!s || !s.assessment) return;
                    const res = await this.post(`${ACCT_URLS.assessments}/${s.assessment.id}/void`, { reason: this.voidForm.reason });
                    if (res && !res.error) { this.voidTarget = null; this.voidForm.reason = ''; this.flash(res.message); }
                },

                /* ---- Record payment ----
                 | A payment is always allocated to the liability it settles.
                 | `payAlloc` is keyed by line id so the form can carry a split
                 | across several lines, which is the ordinary case when a
                 | family pays "everything outstanding" in one go.
                 */

                get payStudent() { return this.learners.find(l => l.id === this.paySid) || null; },

                get payCandidates() {
                    const q = this.payQuery.trim().toLowerCase();
                    if (!q) return this.learners.slice(0, 8);
                    return this.learners
                        .filter(l => [l.name, l.student_no].filter(Boolean).some(v => String(v).toLowerCase().includes(q)))
                        .slice(0, 8);
                },

                /* Only what a receipt can actually be taken against right now.
                 * A discount is not a liability and a draft is not a bill. */
                get payableLines() {
                    const s = this.payStudent;
                    if (!s) return [];
                    return s.lines.filter(l => l.receiptable);
                },

                selectPayStudent(id) {
                    this.paySid = id;
                    this.payQuery = '';
                    this.payDropdownOpen = false;
                    this.payAlloc = {};
                    this.error = '';
                },

                allocFor(line) { return this.payAlloc[line.kind + ':' + line.id] || ''; },
                setAlloc(line, value) { this.payAlloc[line.kind + ':' + line.id] = value; },
                payAll(line) { this.setAlloc(line, line.balance); },

                get payTotal() {
                    return Object.values(this.payAlloc).reduce((a, b) => a + (Number(b) || 0), 0);
                },

                /* Assessment lines and charge lines are settled through
                 * different endpoints, because each liability has exactly one
                 * settlement path. The screen offers both; this splits them. */
                get payAssessmentAllocations() {
                    return this.payableLines
                        .filter(l => l.settle_via === 'assessment')
                        .map(l => ({ item_id: l.id, amount: Number(this.allocFor(l)) || 0 }))
                        .filter(a => a.amount > 0);
                },
                get payChargeAllocations() {
                    return this.payableLines
                        .filter(l => l.settle_via === 'charge')
                        .map(l => ({ charge_id: l.id, amount: Number(this.allocFor(l)) || 0 }))
                        .filter(a => a.amount > 0);
                },
                get payValid() {
                    return this.paySid && this.payTotal > 0
                        && (this.payAssessmentAllocations.length > 0 || this.payChargeAllocations.length > 0);
                },

                /* Named apart from the admission window's own `recordPayment()`
                 * deliberately — both live on this one Alpine object, and a
                 * duplicate key silently keeps whichever is declared last. The
                 * two take money at different windows against different
                 * things. */
                async recordLedgerPayment() {
                    if (!this.payValid || this.busy) return;
                    const s = this.payStudent;
                    let ok = true;
                    let messages = [];

                    /* Charges first, each through the endpoint that owns it.
                     * Sequential rather than parallel: each answers with the
                     * whole re-derived screen, and two in flight would race to
                     * overwrite `_acct` with each other's snapshot. */
                    for (const alloc of this.payChargeAllocations) {
                        const res = await this.post(`${CHARGE_URLS.base}/${alloc.charge_id}/payments`, {
                            amount: alloc.amount,
                            method: this.payMethod,
                            reference_no: this.payReference || null,
                            remarks: this.payRemarks || null,
                        });
                        if (!res || res.error) { ok = false; break; }
                        messages.push(res.message);
                    }

                    if (ok && this.payAssessmentAllocations.length) {
                        const res = await this.post(`${ACCT_URLS.ledger}/${s.id}/payments`, {
                            method: this.payMethod,
                            reference_no: this.payReference || null,
                            remarks: this.payRemarks || null,
                            allocations: this.payAssessmentAllocations,
                        });
                        if (!res || res.error) ok = false;
                        else messages.push(res.message);
                    }

                    if (ok) {
                        this.payAlloc = {};
                        this.payReference = '';
                        this.payRemarks = '';
                        this.flash(messages[messages.length - 1] || 'Payment recorded');
                    }
                },

                async voidReceipt(paymentId, kind, chargeId) {
                    const reason = this.voidForm.reason;
                    if (!reason || reason.trim().length < 5) { this.error = 'Give a reason for voiding this receipt.'; return; }
                    const s = this.openStudent;
                    const url = kind === 'charge'
                        ? `${CHARGE_URLS.base}/${chargeId}/payments/${paymentId}`
                        : `${ACCT_URLS.ledger}/${s.id}/payments/${paymentId}`;
                    const res = await this.post(url, { reason }, 'DELETE');
                    if (res && !res.error) { this.voidTarget = null; this.voidForm.reason = ''; this.flash(res.message); }
                },

                /* ---- Financial clearance ----
                 | Accounting publishes only its OWN status. There is no bulk
                 | clear anywhere on this screen and no endpoint behind one —
                 | the mockup's "clear all eligible" was driven by a computed
                 | no-balance default, which meant most of a roster read cleared
                 | with nobody having looked at it.
                 */

                get clearanceRows() {
                    const q = this.query.trim().toLowerCase();
                    return this.learners.filter(l => {
                        if (this.gradeFilter !== 'All grade levels' && l.grade_level !== this.gradeFilter) return false;
                        if (this.sectionFilter !== 'All sections' && l.section !== this.sectionFilter) return false;
                        if (this.clearanceFilter === 'Cleared' && l.clearance.state !== 'cleared') return false;
                        if (this.clearanceFilter === 'Balance due' && l.clearance.state !== 'balance_due') return false;
                        if (this.clearanceFilter === 'On hold' && l.clearance.state !== 'accounting_hold') return false;
                        if (this.clearanceFilter === 'Pending review' && l.clearance.state !== 'pending_review') return false;
                        if (!q) return true;
                        return [l.name, l.student_no].filter(Boolean).some(v => String(v).toLowerCase().includes(q));
                    });
                },

                get clearancePending() {
                    return this.learners.filter(l => l.clearance.state !== 'cleared').length;
                },

                get clearancePageCount() {
                    return Math.max(1, Math.ceil(this.clearanceRows.length / this.clearancePerPage));
                },
                get clearancePageSafe() {
                    return Math.min(Math.max(1, this.clearancePage), this.clearancePageCount);
                },
                get clearancePaged() {
                    const start = (this.clearancePageSafe - 1) * this.clearancePerPage;
                    return this.clearanceRows.slice(start, start + this.clearancePerPage);
                },
                get clearanceShowingFrom() {
                    return this.clearanceRows.length ? (this.clearancePageSafe - 1) * this.clearancePerPage + 1 : 0;
                },
                get clearanceShowingTo() {
                    return Math.min(this.clearancePageSafe * this.clearancePerPage, this.clearanceRows.length);
                },
                get clearancePageWindow() {
                    const total = this.clearancePageCount, current = this.clearancePageSafe;
                    let from = Math.max(1, current - 2), to = Math.min(total, from + 4);
                    from = Math.max(1, to - 4);
                    const pages = [];
                    for (let page = from; page <= to; page++) pages.push(page);
                    return pages;
                },
                clearanceGoPage(page) {
                    this.clearancePage = Math.min(Math.max(1, page), this.clearancePageCount);
                },
                setClearancePerPage(value) {
                    this.clearancePerPage = Number(value) || 25;
                    this.clearancePage = 1;
                },

                openClear(l) { this.clearTarget = l; this.clearOverride = ''; this.clearNote = ''; this.error = ''; },
                openHold(l) { this.holdTarget = l; this.holdReason = ''; this.error = ''; },
                openRevert(l) { this.revertTarget = l; this.revertReason = ''; this.error = ''; },

                async doClear() {
                    const l = this.clearTarget;
                    if (!l) return;
                    const body = { note: this.clearNote || null };
                    if (l.clearance.needs_override) body.override_reason = this.clearOverride;
                    const res = await this.post(`${ACCT_URLS.clearance}/${l.id}/clear`, body);
                    if (res && !res.error) { this.clearTarget = null; this.flash(res.message); }
                },
                async doHold() {
                    const l = this.holdTarget;
                    if (!l) return;
                    const res = await this.post(`${ACCT_URLS.clearance}/${l.id}/hold`, { reason: this.holdReason });
                    if (res && !res.error) { this.holdTarget = null; this.flash(res.message); }
                },
                async doRevert() {
                    const l = this.revertTarget;
                    if (!l) return;
                    const res = await this.post(`${ACCT_URLS.clearance}/${l.id}/revert`, { reason: this.revertReason });
                    if (res && !res.error) { this.revertTarget = null; this.flash(res.message); }
                },

                /* ---- The drawer ---- */

                async openDrawer() {
                    const res = await this.post(`${ACCT_URLS.drawer}/open`, {
                        opening_float: Number(this.drawerFloat) || 0,
                    });
                    if (res && !res.error) { this.drawerFloat = ''; this.flash(res.message); }
                },
                async closeDrawer() {
                    const d = this.drawer && this.drawer.session;
                    if (!d) return;
                    const res = await this.post(`${ACCT_URLS.drawer}/${d.id}/close`, {
                        counted_cash: Number(this.drawerCount) || 0,
                        closing_notes: this.drawerNotes || null,
                    });
                    if (res && !res.error) { this.drawerCount = ''; this.drawerNotes = ''; this.flash(res.message); }
                },
                async submitDrawer() {
                    const d = this.drawer && this.drawer.session;
                    if (!d) return;
                    const res = await this.post(`${ACCT_URLS.drawer}/${d.id}/submit`, {});
                    if (res && !res.error) this.flash(res.message);
                },

                /* ---- One request helper for every ledger action ---- */

                async post(url, body, method = 'POST') {
                    if (this.busy) return null;
                    this.busy = true;
                    this.error = '';
                    try {
                        const res = await fetch(url, {
                            method,
                            headers: {
                                'X-CSRF-TOKEN': ADM_URLS.csrf,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify(body || {}),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            const msg = Object.values(data.errors || {}).flat()[0] || data.message || 'That action could not be completed.';
                            this.error = msg;
                            this.flash(msg);
                            return { error: msg };
                        }
                        if (data.accounting) this._acct = data.accounting;
                        if (data.ledger) this._ledger = data.ledger;
                        return data;
                    } catch (e) {
                        this.error = 'Could not reach the server. Please try again.';
                        this.flash(this.error);
                        return { error: this.error };
                    } finally { this.busy = false; }
                },

                /* ============ Canteen corrections and waivers ============ */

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
            };
        }
    </script>

    <div data-portal-theme x-data="accountingPortalData()" @portal-learner-search="openLedger($event.detail.id)" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>

        {{-- SIDEBAR BACKDROP (mobile only) --}}
        <div x-show="mobileSidebarOpen" x-cloak x-transition.opacity @click="mobileSidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

        {{-- SIDEBAR --}}
        <aside
            :class="[collapsed ? 'lg:w-20' : 'lg:w-64', mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
            @mouseenter="sidebarMouseEnter()"
            @mouseleave="sidebarMouseLeave()"
            class="fixed inset-y-0 left-0 z-50 w-64 flex-none transition-[width,transform] duration-200 ease-out lg:relative lg:inset-auto lg:z-50 lg:overflow-visible"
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
                    <x-portal-learner-search :rows="$accountingRaw['learners']" />
                    {{-- The dot is the cashier's own drawer, read live: green
                         while it is open, grey once counted and closed. --}}
                    <div class="relative hidden sm:block" x-data="{ schoolYearOpen: false }">
                        <button @click="schoolYearOpen = !schoolYearOpen" class="inline-flex h-9.5 items-center gap-2 rounded-lg border border-white/25 bg-white/12 px-3">
                            <iconify-icon icon="solar:calendar-bold" width="15" class="text-white"></iconify-icon>
                            <span class="whitespace-nowrap text-xs font-semibold text-white">S.Y. <span x-text="_acct.academic_year"></span></span>
                            <span class="rounded-full bg-white/20 px-1.5 py-px text-[9.5px] font-bold text-blue-100">ACTIVE</span>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="12" class="text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="schoolYearOpen" x-cloak @click.outside="schoolYearOpen = false" class="absolute right-0 top-11.5 z-60 w-64 rounded-lg border border-slate-200 bg-white p-1.5 shadow-lg dark:border-slate-700 dark:bg-slate-800">
                            <div class="px-2.5 py-2 text-[11.5px] text-slate-500 dark:text-slate-300">S.Y. <span x-text="_acct.academic_year"></span> is active.</div>
                            <div class="border-t border-slate-100 px-2.5 py-2 text-[10.5px] text-slate-400 dark:border-slate-700">Managed by the Registrar.</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-0.5">
                        <button @click="dark = !dark" class="flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
                            <iconify-icon :icon="dark ? 'solar:sun-2-linear' : 'solar:moon-linear'" width="18"></iconify-icon>
                        </button>
                        <div class="relative" @click.outside="notificationOpen = false">
                        <button @click="notificationOpen = !notificationOpen" :aria-expanded="notificationOpen" :aria-label="notificationCount ? `Notifications, ${notificationCount} items need attention` : 'Notifications'" class="relative flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
                            <iconify-icon icon="solar:bell-linear" width="18"></iconify-icon>
                            <span x-show="notificationCount" x-cloak class="absolute right-1.25 top-1.25 flex h-4 min-w-4 items-center justify-center rounded-full border border-[#0D4C8F] bg-red-500 px-0.75 text-[9px] font-bold leading-none text-white" x-text="notificationCount > 99 ? '99+' : notificationCount"></span>
                        </button>
                        <div x-show="notificationOpen" x-cloak x-transition @click.outside="notificationOpen = false" class="absolute right-0 top-11.5 z-[80] w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_12px_35px_-8px_rgba(15,23,42,.25)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-slate-700">
                                <span class="text-[13px] font-semibold text-slate-800 dark:text-slate-100">Notifications</span>
                                <span class="text-[10.5px] text-slate-400" x-text="notificationCount ? `${notificationCount} item${notificationCount === 1 ? '' : 's'} need attention` : 'All caught up'"></span>
                            </div>
                            <div x-show="!notifications.length" class="px-4 py-6 text-center text-[12px] text-slate-500 dark:text-slate-300">
                                No outstanding accounting actions.
                            </div>
                            <template x-for="item in notifications" :key="item.key">
                                <button @click="go(item.screen)" class="flex w-full items-center gap-3 border-0 border-b border-slate-100 bg-white px-4 py-3 text-left last:border-b-0 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700">
                                    <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-blue-50 text-mmsc-blue dark:bg-blue-950 dark:text-blue-200">
                                        <iconify-icon :icon="item.key === 'admission' ? 'solar:users-group-rounded-linear' : item.key === 'clearance' ? 'solar:shield-warning-linear' : 'solar:bill-list-linear'" width="16"></iconify-icon>
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[11.5px] font-semibold text-slate-700 dark:text-slate-100" x-text="item.label"></span>
                                        <span class="mt-0.5 block text-[10.5px] text-slate-400">Open the relevant queue</span>
                                    </span>
                                    <span class="rounded-full bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-950 dark:text-blue-200" x-text="item.count"></span>
                                </button>
                            </template>
                        </div>
                        </div>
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
                            <x-two-factor-menu-item />
                            <div class="my-1.25 h-px bg-slate-100 dark:bg-slate-700"></div>
                            <button type="submit" form="logout-form" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-red-600">
                                <iconify-icon icon="solar:logout-3-linear" width="15" class="flex-none"></iconify-icon>Sign out
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="nsb flex-1 overflow-y-auto bg-gray-50 p-3 sm:p-6 dark:bg-slate-900">
                <button x-show="screen === 'dashboard'" @click="go('document-requests')" class="mb-4 flex w-full items-center justify-between rounded-xl border border-blue-200 bg-blue-50 p-4 text-left dark:border-blue-900 dark:bg-blue-950/30">
                    <span><strong>Document Requests</strong><span class="ml-2 text-sm text-slate-600 dark:text-slate-300">{{ $documentRequestSummary['waiting'] }} waiting · {{ $documentRequestSummary['due_soon'] }} due soon · {{ $documentRequestSummary['overdue'] }} overdue</span></span>
                    <span class="rounded-full bg-white px-2 py-1 text-sm font-bold">{{ $documentRequestSummary['count'] }}</span>
                </button>
                <div x-show="screen === 'document-requests'" x-cloak class="mb-6">
                    <h2 class="mb-4 text-xl font-bold">Document Requests</h2>
                    <x-document-office-inbox :url="route('accounting.document-requests')" topic="accounting:document-requests" department="accounting" />
                </div>

                {{-- ================= DASHBOARD ================= --}}
                <div x-show="screen === 'dashboard'" class="flex flex-col gap-4">
                    {{-- Shared staff bulletin and school calendar widget. --}}
                    <x-staff-announcements-widget />

                    <div class="order-first grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-3 flex items-center justify-between gap-2.5">
                                <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-[#f0fdf4]">
                                    <iconify-icon icon="solar:card-recive-bold" width="21" style="color:#15803d"></iconify-icon>
                                </div>
                                <h3 class="m-0 text-[27px] font-bold leading-none tracking-tight text-slate-900 dark:text-white" x-text="stats.collected_today_label"></h3>
                            </div>
                            <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-200">Collected today</p>
                            <p class="m-0 mt-0.5 text-[11.5px] text-slate-400"><span x-text="stats.transactions_today"></span> counter transactions</p>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-3 flex items-center justify-between gap-2.5">
                                <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-[#fef2f2]">
                                    <iconify-icon icon="solar:wallet-money-bold" width="21" style="color:#b91c1c"></iconify-icon>
                                </div>
                                <h3 class="m-0 text-[27px] font-bold leading-none tracking-tight text-slate-900 dark:text-white" x-text="stats.outstanding_label"></h3>
                            </div>
                            <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-200">Outstanding receivables</p>
                            <p class="m-0 mt-0.5 text-[11.5px] text-slate-400"><span x-text="stats.with_balance"></span> learners with a balance</p>
                        </div>

                        {{-- Counts sign-offs, never "learners with no balance". A
                             learner nobody has looked at has not been cleared —
                             the mockup's computed default is what this replaces. --}}
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-3 flex items-center justify-between gap-2.5">
                                <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-[#eff6ff]">
                                    <iconify-icon icon="solar:verified-check-bold" width="21" style="color:#0d4c8f"></iconify-icon>
                                </div>
                                <h3 class="m-0 text-[27px] font-bold leading-none tracking-tight text-slate-900 dark:text-white" x-text="stats.cleared"></h3>
                            </div>
                            <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-200">Financially cleared learners</p>
                            <p class="m-0 mt-0.5 text-[11.5px] text-slate-400">Signed off by this office</p>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-3 flex items-center justify-between gap-2.5">
                                <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-[#fffbeb]">
                                    <iconify-icon icon="solar:clock-circle-bold" width="21" style="color:#a16207"></iconify-icon>
                                </div>
                                <h3 class="m-0 text-[27px] font-bold leading-none tracking-tight text-slate-900 dark:text-white" x-text="stats.balance_due + stats.hold + stats.pending_review"></h3>
                            </div>
                            <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-200">Awaiting financial clearance</p>
                            <p class="m-0 mt-0.5 text-[11.5px] text-slate-400"><span x-text="stats.balance_due"></span> with a balance · <span x-text="stats.hold"></span> on hold · <span x-text="stats.pending_review"></span> unreviewed</p>
                        </div>
                    </div>

                    {{-- The batch-import connection, made visible. An imported
                         learner appears here because they exist for the school
                         year — nothing created a bill on their behalf. --}}
                    <div x-show="stats.awaiting_assessment > 0" x-cloak class="flex flex-wrap items-center gap-3.5 rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-[9px] bg-[#f8fafc] dark:bg-slate-900">
                            <iconify-icon icon="solar:bill-list-bold" width="18" class="text-slate-500"></iconify-icon>
                        </div>
                        <div class="min-w-60 flex-1">
                            <div class="text-[12.5px] font-bold text-slate-900 dark:text-white"><span x-text="stats.awaiting_assessment"></span> enrolled learner(s) not yet assessed</div>
                            <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-500 dark:text-slate-400">
                                Newly enrolled and batch-imported learners carry no financial assessment until this office draws one up. They read <strong>Not Yet Assessed</strong> — which is not the same as owing nothing.
                            </div>
                        </div>
                        <button @click="go('ledgers', { ledgerFilter: 'Not yet assessed' })" class="h-8.5 flex-none rounded-lg border-none bg-mmsc-blue px-3.5 text-xs font-semibold text-white cursor-pointer">Open assessment queue</button>
                    </div>

                    <div x-show="admWaiting.length" x-cloak class="flex flex-wrap items-center gap-3.5 rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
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
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Every receipt issued today, from all three books</div>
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
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Payer</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Particular</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Mode</th>
                                        <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="t in (drawer ? drawer.transactions : [])" :key="t.or_number">
                                        <tr class="border-t border-slate-100 dark:border-slate-700" :class="t.voided ? 'opacity-45 line-through' : ''">
                                            <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white" x-text="t.or_number"></td>
                                            <td class="px-3 py-3 text-slate-700 dark:text-slate-300" x-text="t.payer || '—'"></td>
                                            <td class="px-3 py-3 text-slate-400" x-text="t.particular"></td>
                                            <td class="px-3 py-3 text-slate-400" x-text="t.method_label"></td>
                                            <td class="px-5 py-3 text-right font-bold text-[#15803d]" x-text="t.amount_label"></td>
                                        </tr>
                                    </template>
                                    <tr x-show="!drawer || !drawer.transactions.length">
                                        <td colspan="5" class="px-5 py-9 text-center text-xs text-slate-400">No payments recorded today yet.</td>
                                    </tr>
                                </tbody>
                            </table>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4">
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Largest outstanding balances</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Assessed fees and other offices' charges together</div>
                                </div>
                                <div class="flex flex-col px-5 pb-4 pt-2">
                                    <template x-for="b in receivables" :key="b.id">
                                        <button @click="go('ledgers'); openLedger(b.id)" class="flex items-center gap-3 border-0 border-b border-b-[#f8fafc] py-2.75 text-left cursor-pointer bg-transparent dark:border-b-slate-700">
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="b.name"></div>
                                                <div class="text-[11px] text-slate-400">
                                                    <span x-text="b.level_label"></span>
                                                    <span x-show="b.charge_balance > 0" class="text-[#c2410c]"> · <span x-text="peso(b.charge_balance)"></span> other offices</span>
                                                </div>
                                            </div>
                                            <div class="flex-none text-[13px] font-bold text-[#b91c1c]" x-text="b.balance_label"></div>
                                        </button>
                                    </template>
                                    <div x-show="!receivables.length" class="py-5 text-center text-xs text-slate-400">Nothing outstanding.</div>
                                </div>
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="flex items-baseline justify-between gap-2.5">
                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-white">Financial Clearance Completion</div>
                                    <div class="text-xs font-bold text-[#0d4c8f]"><span x-text="stats.completion_percent"></span>%</div>
                                </div>
                                <div class="mb-3 mt-0.75 text-[11.5px] text-slate-400">
                                    <span x-text="stats.cleared"></span> of <span x-text="stats.total_learners"></span> learners signed off by <strong>this office only</strong> — one of seven. The Registrar consolidates the rest.
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700">
                                    <div class="h-full rounded-full bg-[#0d4c8f] transition-[width] duration-300" :style="'width:' + stats.completion_percent + '%'"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ================= STUDENT LEDGERS ================= --}}
                <div x-show="screen === 'ledgers'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative h-8.5 w-60 max-w-full flex-none">
                            <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search name or Student no." class="h-full w-full rounded-full border border-slate-200 bg-white px-3 pl-8 text-xs text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                        </div>
                        <template x-for="f in ['All', 'Outstanding', 'Fully paid', 'Not yet assessed']" :key="f">
                            <button @click="ledgerFilter = f" :class="ledgerFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <select x-model="gradeFilter" class="h-8.5 rounded-full border border-slate-200 bg-white px-3 text-xs text-slate-600 outline-none dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <template x-for="g in gradeOptions" :key="g"><option x-text="g" :value="g"></option></template>
                        </select>
                        <select x-model="sectionFilter" class="h-8.5 rounded-full border border-slate-200 bg-white px-3 text-xs text-slate-600 outline-none dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <template x-for="s in sectionOptions" :key="s"><option x-text="s" :value="s"></option></template>
                        </select>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                        <table class="w-full min-w-205 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="bg-[#f8fafc] dark:bg-slate-900/40">
                                    <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Level / Section</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Assessment</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Plan</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Total due</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Paid</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Balance</th>
                                    <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Clearance</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="l in filteredLearners" :key="l.id">
                                    <tr @click="openLedger(l.id)" class="cursor-pointer border-t border-slate-100 hover:bg-[#f8fafc] dark:border-slate-700 dark:hover:bg-slate-900/40">
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-slate-900 dark:text-white" x-text="l.name"></div>
                                            <div class="text-[11px] text-slate-400" x-text="l.student_no"></div>
                                        </td>
                                        <td class="px-3 py-3 text-slate-500" x-text="l.level_label"></td>
                                        <td class="px-3 py-3">
                                            <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="{ background: l.financial_state_bg, color: l.financial_state_fg }" x-text="l.financial_state_label"></span>
                                        </td>
                                        <td class="px-3 py-3 text-slate-400" x-text="l.assessment ? l.assessment.plan_label : '—'"></td>
                                        <td class="px-3 py-3 text-right font-semibold text-slate-700 dark:text-slate-200" x-text="l.totals.total_due_label"></td>
                                        <td class="px-3 py-3 text-right text-[#15803d]" x-text="l.totals.paid_label"></td>
                                        <td class="px-3 py-3 text-right font-bold" :class="l.totals.balance > 0 ? 'text-[#b91c1c]' : 'text-slate-300'" x-text="l.totals.balance_label"></td>
                                        <td class="px-5 py-3">
                                            <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="{ background: l.clearance.bg, color: l.clearance.fg }" x-text="l.clearance.label"></span>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="!filteredLearners.length">
                                    <td colspan="8" class="px-5 py-9 text-center text-xs text-slate-400">No learners match this view.</td>
                                </tr>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>

                {{-- ================= RECORD PAYMENT ================= --}}
                <div x-show="screen === 'payments'" x-cloak class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[400px_1fr]">
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Record a payment</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Choose the learner, then allocate the amount against what they actually owe</div>
                        </div>
                        <div class="flex flex-col gap-3.5 px-5 py-4.5">
                          <div
                            class="relative"
                            @click.outside="payDropdownOpen = false"
                        >
                            <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">
                                Learner
                            </label>

                            <input
                                type="text"
                                x-model="payQuery"
                                @focus="payDropdownOpen = true"
                                placeholder="Search name or Student no."
                                autocomplete="off"
                                class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"
                            >

                            <div
                                x-show="payDropdownOpen"
                                x-cloak
                                x-transition
                                class="absolute left-0 right-0 z-30 mt-1 max-h-60 overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-lg dark:border-slate-600 dark:bg-slate-900"
                            >
                                <template x-if="payCandidates.length > 0">
                                    <div>
                                        <template x-for="c in payCandidates" :key="c.id">
                                            <button
                                                type="button"
                                                @click="selectPayStudent(c.id)"
                                                class="flex w-full cursor-pointer items-center justify-between gap-2 border-0 border-b border-slate-100 bg-transparent px-3 py-2 text-left text-[12px] hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"
                                            >
                                                <span class="min-w-0">
                                                    <span
                                                        class="block truncate font-semibold text-slate-800 dark:text-slate-200"
                                                        x-text="c.name"
                                                    ></span>

                                                    <span
                                                        class="block text-[10.5px] text-slate-400"
                                                        x-text="c.student_no + ' · ' + c.level_label"
                                                    ></span>
                                                </span>

                                                <span
                                                    class="flex-none text-[11px] font-bold"
                                                    :class="c.totals?.balance > 0
                                                        ? 'text-[#b91c1c]'
                                                        : 'text-slate-300'"
                                                    x-text="c.totals?.balance_label ?? '₱0.00'"
                                                ></span>
                                            </button>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="payCandidates.length === 0">
                                    <div class="px-3 py-3 text-center text-[11.5px] text-slate-400">
                                        No learners found.
                                    </div>
                                </template>
                            </div>
                        </div>

                            <div>
                                <label class="mnpb-1.25 block text-[11px] font-semibold text-slate-500">Payment mode</label>
                                <select x-model="payMethod" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                    <template x-for="(label, key) in methods" :key="key"><option :value="key" x-text="label"></option></template>
                                </select>
                            </div>

                            <div x-show="payMethod !== 'cash'" x-cloak>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Reference no.</label>
                                <input x-model="payReference" placeholder="Deposit slip / transaction reference" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            </div>

                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Remarks</label>
                                <input x-model="payRemarks" placeholder="Optional" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            </div>

                            {{-- The O.R. number is allocated by the system inside
                                 a locking transaction, never typed: a receipt book
                                 with a duplicate or a gap is an audit problem. --}}
                            <div class="rounded-lg border border-dashed border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-[11px] leading-relaxed text-slate-500 dark:border-slate-600 dark:bg-slate-900">
                                The official receipt number is allocated by the system when the payment is posted, from the school's single <strong>OR-</strong> series.
                            </div>

                            <div class="flex items-center justify-between rounded-lg bg-[#eff6ff] px-3.5 py-3 dark:bg-slate-900">
                                <span class="text-[12px] font-semibold text-slate-600 dark:text-slate-300">Total to receipt</span>
                                <span class="text-[16px] font-bold text-[#0d4c8f]" x-text="peso(payTotal)"></span>
                            </div>

                            <div x-show="error" x-cloak class="rounded-lg bg-[#fef2f2] px-3 py-2.5 text-[11.5px] font-medium text-[#b91c1c]" x-text="error"></div>

                            <button @click="recordLedgerPayment()" :disabled="!payValid || busy" :class="payValid && !busy ? 'bg-mmsc-blue text-white cursor-pointer' : 'bg-slate-100 text-slate-300 cursor-not-allowed dark:bg-slate-700'" class="flex h-10 items-center justify-center gap-2 rounded-lg border-none text-[13px] font-bold">
                                <iconify-icon icon="solar:card-recive-bold" width="16"></iconify-icon>Post payment &amp; issue receipt
                            </button>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Outstanding liabilities</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">A payment is always allocated to what it settles — that is what makes the ledger auditable afterwards</div>
                        </div>

                        <div x-show="!payStudent" x-cloak class="px-5 py-14 text-center">
                            <iconify-icon icon="solar:user-hand-up-linear" width="34" class="text-slate-200"></iconify-icon>
                            <div class="mt-2 text-[12.5px] text-slate-400">Choose a learner to see what they owe.</div>
                        </div>

                        <template x-if="payStudent">
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-[#f8fafc] px-5 py-3.5 dark:border-slate-700 dark:bg-slate-900/40">
                                    <div>
                                        <div class="text-[13px] font-bold text-slate-900 dark:text-white" x-text="payStudent.name"></div>
                                        <div class="text-[11px] text-slate-400" x-text="payStudent.student_no + ' · ' + payStudent.level_label"></div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-[10.5px] uppercase tracking-wide text-slate-400">Balance</div>
                                        <div class="text-[15px] font-bold text-[#b91c1c]" x-text="payStudent.totals.balance_label"></div>
                                    </div>
                                </div>

                                <div x-show="!payableLines.length" x-cloak class="px-5 py-12 text-center">
                                    <template x-if="payStudent.financial_state === 'not_assessed'">
                                        <div>
                                            <iconify-icon icon="solar:bill-list-linear" width="34" class="text-slate-200"></iconify-icon>
                                            <div class="mt-2 text-[12.5px] font-medium text-slate-500">Not yet assessed</div>
                                            <div class="mt-1 text-[11.5px] text-slate-400">This learner has no assessment for the year, so there is nothing to take a payment against. Draw one up from Student Ledgers first.</div>
                                        </div>
                                    </template>
                                    <template x-if="payStudent.financial_state === 'draft'">
                                        <div>
                                            <iconify-icon icon="solar:document-add-linear" width="34" class="text-slate-200"></iconify-icon>
                                            <div class="mt-2 text-[12.5px] font-medium text-slate-500">Assessment is still a draft</div>
                                            <div class="mt-1 text-[11.5px] text-slate-400">Issue it before taking a payment against it — a draft is not yet the learner's bill.</div>
                                        </div>
                                    </template>
                                    <template x-if="payStudent.financial_state === 'assessed'">
                                        <div>
                                            <iconify-icon icon="solar:check-circle-bold" width="34" class="text-[#bbf7d0]"></iconify-icon>
                                            <div class="mt-2 text-[12.5px] font-medium text-slate-500">Nothing outstanding.</div>
                                        </div>
                                    </template>
                                </div>

                                <div class="overflow-x-auto">
                                <table class="w-full min-w-155 border-collapse text-[12.5px]">
                                    <thead x-show="payableLines.length">
                                        <tr class="bg-[#f8fafc] dark:bg-slate-900/40">
                                            <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Liability</th>
                                            <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Assessed</th>
                                            <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Balance</th>
                                            <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Pay now</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="line in payableLines" :key="line.kind + ':' + line.id">
                                            <tr class="border-t border-slate-100 dark:border-slate-700">
                                                <td class="px-5 py-3">
                                                    <div class="font-medium text-slate-800 dark:text-slate-200" x-text="line.label"></div>
                                                    <div class="text-[10.5px]" :class="line.kind === 'charge' ? 'text-[#c2410c]' : 'text-slate-400'" x-text="line.kind === 'charge' ? line.note : line.category_label"></div>
                                                </td>
                                                <td class="px-3 py-3 text-right text-slate-400" x-text="line.amount_label"></td>
                                                <td class="px-3 py-3 text-right font-semibold text-[#b91c1c]" x-text="line.balance_label"></td>
                                                <td class="px-5 py-3">
                                                    <div class="flex items-center justify-end gap-1.5">
                                                        <input type="number" min="0" :max="line.balance" :value="allocFor(line)" @input="setAlloc(line, $event.target.value)" placeholder="0" class="h-8 w-24 rounded-lg border border-slate-200 bg-[#f8fafc] px-2 text-right text-[12px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                                        <button @click="payAll(line)" class="h-8 flex-none rounded-lg border border-slate-200 bg-white px-2 text-[10.5px] font-semibold text-[#0d4c8f] cursor-pointer dark:bg-slate-800 dark:border-slate-600">All</button>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                                </div>

                                <div x-show="payChargeAllocations.length" x-cloak class="border-t border-slate-100 bg-[#fff7ed] px-5 py-3 text-[11px] leading-relaxed text-[#9a3412] dark:border-slate-700">
                                    <strong>Note:</strong> charges raised by another office are receipted on the school's separate <strong>MR-</strong> series and settled against that office's own record. Posting here issues both receipts.
                                </div>
                            </div>
                        </template>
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
                                            <span x-show="a.is_returning" class="mt-1 inline-flex rounded-full bg-violet-50 px-2 py-0.5 text-[10px] font-bold text-violet-700">Returning</span>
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

                {{-- ================= FINANCIAL CLEARANCE ================= --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-3.5">
                    {{-- Accounting publishes only its own status. There is no bulk
                         clear here and no endpoint behind one — the mockup's
                         "clear all eligible" was a computed no-balance default,
                         which meant most of a roster read cleared with nobody
                         having looked at it. --}}
                    <div class="flex flex-wrap items-start gap-3 rounded-xl border border-slate-200 bg-gradient-to-b from-[#EDF5FF] to-white p-4.5 dark:border-slate-700 dark:from-slate-800 dark:to-slate-900">
                        <iconify-icon icon="solar:info-circle-bold" width="18" class="mt-0.25 flex-none text-[#0d4c8f]"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-400">
                            This screen records <strong>Accounting's own sign-off</strong> and nothing else — one of the school's seven clearance offices. It does not know whether Guidance, the Library, the Canteen, the Class Adviser or the School Head have signed, and it cannot clear them. The Registrar consolidates all six, and the School Head signs last.
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <div class="text-[19px] font-bold text-[#15803d]" x-text="stats.cleared"></div>
                            <div class="mt-0.5 text-[11px] font-medium text-slate-500">Financially cleared</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <div class="text-[19px] font-bold text-[#a16207]" x-text="stats.balance_due"></div>
                            <div class="mt-0.5 text-[11px] font-medium text-slate-500">Balance due</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <div class="text-[19px] font-bold text-[#b91c1c]" x-text="stats.hold"></div>
                            <div class="mt-0.5 text-[11px] font-medium text-slate-500">Accounting hold</div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <div class="text-[19px] font-bold text-slate-500" x-text="stats.pending_review"></div>
                            <div class="mt-0.5 text-[11px] font-medium text-slate-500">Pending review</div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <div class="relative h-8.5 w-60 max-w-full flex-none">
                            <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search name or Student no." class="h-full w-full rounded-full border border-slate-200 bg-white px-3 pl-8 text-xs text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                        </div>
                        <template x-for="f in ['All', 'Cleared', 'Balance due', 'On hold', 'Pending review']" :key="f">
                            <button @click="clearanceFilter = f" :class="clearanceFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <select x-model="gradeFilter" class="h-8.5 rounded-full border border-slate-200 bg-white px-3 text-xs text-slate-600 outline-none dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <template x-for="g in gradeOptions" :key="g"><option x-text="g" :value="g"></option></template>
                        </select>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                        <table class="w-full min-w-195 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="bg-[#f8fafc] dark:bg-slate-900/40">
                                    <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Level</th>
                                    <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Outstanding</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Accounting status</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Reason / signatory</th>
                                    <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="l in clearancePaged" :key="l.id">
                                    <tr class="border-t border-slate-100 dark:border-slate-700">
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-slate-900 dark:text-white" x-text="l.name"></div>
                                            <div class="text-[11px] text-slate-400" x-text="l.student_no"></div>
                                        </td>
                                        <td class="px-3 py-3 text-slate-500" x-text="l.level_label"></td>
                                        <td class="px-3 py-3 text-right font-bold" :class="l.totals.balance > 0 ? 'text-[#b91c1c]' : 'text-slate-300'" x-text="l.totals.balance_label"></td>
                                        <td class="px-3 py-3">
                                            <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="{ background: l.clearance.bg, color: l.clearance.fg }" x-text="l.clearance.label"></span>
                                        </td>
                                        <td class="px-3 py-3 max-w-70">
                                            <div class="text-[11.5px] leading-relaxed text-slate-500" x-text="l.clearance.reason || '—'"></div>
                                            <div x-show="l.clearance.cleared_by" class="mt-0.5 text-[10.5px] text-slate-400">
                                                Signed by <span x-text="l.clearance.cleared_by"></span><span x-show="l.clearance.cleared_at"> · <span x-text="l.clearance.cleared_at"></span></span>
                                            </div>
                                            <div x-show="l.clearance.override_reason" class="mt-0.5 text-[10.5px] font-semibold text-[#c2410c]">
                                                Cleared over <span x-text="peso(l.clearance.override_amount)"></span> — <span x-text="l.clearance.override_reason"></span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-3">
                                            <div class="flex items-center justify-end gap-1.5">
                                                <button x-show="l.clearance.state !== 'cleared'" @click="openClear(l)" class="h-8 rounded-lg border-none bg-[#0d4c8f] px-2.75 text-[11px] font-semibold text-white cursor-pointer">Sign off</button>
                                                <button x-show="l.clearance.state !== 'cleared' && l.clearance.state !== 'accounting_hold'" @click="openHold(l)" class="h-8 rounded-lg border border-slate-200 bg-white px-2.75 text-[11px] font-semibold text-slate-500 cursor-pointer dark:bg-slate-800 dark:border-slate-600">Hold</button>
                                                <button x-show="l.clearance.state === 'cleared' || l.clearance.state === 'accounting_hold'" @click="openRevert(l)" class="h-8 rounded-lg border border-slate-200 bg-white px-2.75 text-[11px] font-semibold text-[#b91c1c] cursor-pointer dark:bg-slate-800 dark:border-slate-600">Withdraw</button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="!clearanceRows.length">
                                    <td colspan="6" class="px-5 py-9 text-center text-xs text-slate-400">No learners match this view.</td>
                                </tr>
                            </tbody>
                        </table>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 dark:border-slate-700">
                            <div class="flex flex-wrap items-center gap-2 text-[11.5px] text-slate-500 dark:text-slate-400">
                                <select @change="setClearancePerPage($event.target.value)" class="rounded-md border border-slate-200 bg-white px-2 py-1.5 text-[11.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                    <option value="10">10</option>
                                    <option value="25" selected>25</option>
                                    <option value="50">50</option>
                                </select>
                                <span>per page · showing <span x-text="clearanceShowingFrom"></span>–<span x-text="clearanceShowingTo"></span> of <span x-text="clearanceRows.length"></span></span>
                            </div>
                            <div class="flex items-center gap-1">
                                <button @click="clearanceGoPage(clearancePageSafe - 1)" :disabled="clearancePageSafe <= 1" :class="clearancePageSafe <= 1 ? 'cursor-not-allowed text-slate-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700'" class="rounded-md px-2.5 py-1.5 text-[11.5px] font-semibold">Previous</button>
                                <template x-for="page in clearancePageWindow" :key="page">
                                    <button @click="clearanceGoPage(page)" :class="page === clearancePageSafe ? 'bg-mmsc-blue text-white' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700'" class="min-w-7 rounded-md px-2 py-1.5 text-[11.5px] font-semibold" x-text="page"></button>
                                </template>
                                <button @click="clearanceGoPage(clearancePageSafe + 1)" :disabled="clearancePageSafe >= clearancePageCount" :class="clearancePageSafe >= clearancePageCount ? 'cursor-not-allowed text-slate-300' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700'" class="rounded-md px-2.5 py-1.5 text-[11.5px] font-semibold">Next</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ================= DAILY COLLECTION ================= --}}
                <div x-show="screen === 'drawer'" x-cloak class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[380px_1fr]">
                    <div class="flex flex-col gap-4">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Your drawer</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="drawer ? drawer.business_date_label : ''"></div>
                            </div>

                            <template x-if="!drawer || !drawer.session">
                                <div class="flex flex-col gap-3.5 px-5 py-4.5">
                                    <div class="rounded-lg border border-dashed border-slate-200 bg-[#f8fafc] px-3.5 py-3 text-[11.5px] leading-relaxed text-slate-500 dark:border-slate-600 dark:bg-slate-900">
                                        No drawer open. Payments can still be taken — reconciliation is a control over the day's cash, never a gate on collection.
                                    </div>
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Opening float</label>
                                        <input x-model="drawerFloat" type="number" min="0" placeholder="0" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                    </div>
                                    <button @click="openDrawer()" :disabled="busy" class="flex h-9.5 items-center justify-center gap-2 rounded-lg border-none bg-mmsc-blue text-[12.5px] font-bold text-white cursor-pointer">
                                        <iconify-icon icon="solar:safe-2-bold" width="15"></iconify-icon>Open drawer
                                    </button>
                                </div>
                            </template>

                            <template x-if="drawer && drawer.session">
                                <div class="flex flex-col gap-3 px-5 py-4.5">
                                    <div class="flex items-center justify-between">
                                        <span class="rounded-full px-2.5 py-0.75 text-[10px] font-bold" :style="{ background: drawer.session.status_bg, color: drawer.session.status_fg }" x-text="drawer.session.status_label"></span>
                                        <span class="text-[11px] text-slate-400">Opened <span x-text="drawer.session.opened_at"></span></span>
                                    </div>

                                    <div class="flex flex-col gap-1.5 rounded-lg bg-[#f8fafc] px-3.5 py-3 dark:bg-slate-900">
                                        <div class="flex items-center justify-between text-[12px]">
                                            <span class="text-slate-500">Opening float</span>
                                            <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="drawer.session.opening_float_label"></span>
                                        </div>
                                        <div class="flex items-center justify-between text-[12px]">
                                            <span class="text-slate-500">Collected (all modes)</span>
                                            <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="drawer.session.collected_label"></span>
                                        </div>
                                        <div class="flex items-center justify-between border-t border-slate-200 pt-1.5 text-[12px] dark:border-slate-700">
                                            <span class="font-semibold text-slate-600 dark:text-slate-300">Expected in drawer</span>
                                            <span class="font-bold text-[#0d4c8f]" x-text="drawer.session.expected_cash_label"></span>
                                        </div>
                                        <div class="text-[10.5px] leading-relaxed text-slate-400">Cash receipts only — a GCash or bank transfer is money the school received and no money in the till.</div>
                                    </div>

                                    <template x-if="drawer.session.is_open">
                                        <div class="flex flex-col gap-3">
                                            <div>
                                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Cash counted</label>
                                                <input x-model="drawerCount" type="number" min="0" placeholder="0" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                            </div>
                                            <div>
                                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Notes <span class="font-normal text-slate-400">(required if the count differs)</span></label>
                                                <textarea x-model="drawerNotes" rows="2" placeholder="Explain any difference from the expected figure" class="w-full resize-y rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 py-2 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                                            </div>
                                            <div x-show="error" x-cloak class="rounded-lg bg-[#fef2f2] px-3 py-2.5 text-[11.5px] font-medium text-[#b91c1c]" x-text="error"></div>
                                            <button @click="closeDrawer()" :disabled="busy" class="flex h-9.5 items-center justify-center gap-2 rounded-lg border-none bg-[#0d4c8f] text-[12.5px] font-bold text-white cursor-pointer">
                                                <iconify-icon icon="solar:lock-keyhole-minimalistic-bold" width="15"></iconify-icon>Close &amp; count
                                            </button>
                                        </div>
                                    </template>

                                    <template x-if="!drawer.session.is_open">
                                        <div class="flex flex-col gap-3">
                                            <div class="flex items-center justify-between rounded-lg px-3.5 py-3" :class="drawer.session.variance === 0 ? 'bg-[#f0fdf4]' : 'bg-[#fffbeb]'">
                                                <span class="text-[12px] font-semibold" :class="drawer.session.variance === 0 ? 'text-[#15803d]' : 'text-[#a16207]'">Variance</span>
                                                <span class="text-[15px] font-bold" :class="drawer.session.variance === 0 ? 'text-[#15803d]' : 'text-[#a16207]'" x-text="drawer.session.variance_label"></span>
                                            </div>
                                            <div x-show="drawer.session.closing_notes" class="text-[11.5px] leading-relaxed text-slate-500" x-text="drawer.session.closing_notes"></div>
                                            <button x-show="drawer.session.status === 'closed'" @click="submitDrawer()" :disabled="busy" class="flex h-9.5 items-center justify-center gap-2 rounded-lg border-none bg-[#16a34a] text-[12.5px] font-bold text-white cursor-pointer">
                                                <iconify-icon icon="solar:file-send-bold" width="15"></iconify-icon>Submit collection report
                                            </button>
                                            <div x-show="drawer.session.submitted_at" class="rounded-lg bg-[#f8fafc] px-3.5 py-2.5 text-[11.5px] text-slate-500 dark:bg-slate-900">
                                                Submitted <span x-text="drawer.session.submitted_at"></span>.
                                                <span x-show="drawer.session.reviewed_by">Reviewed by <span x-text="drawer.session.reviewed_by"></span>.</span>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <div x-show="drawer" x-cloak class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Today by payment mode</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">What a reconciliation is actually done against</div>
                            </div>
                            <div class="flex flex-col px-5 pb-4 pt-2">
                                <template x-for="m in (drawer ? drawer.totals.by_method : [])" :key="m.key">
                                    <div class="flex items-center justify-between border-b border-b-[#f8fafc] py-2.5 text-[12px] dark:border-b-slate-700">
                                        <span class="text-slate-600 dark:text-slate-300" x-text="m.label"></span>
                                        <span>
                                            <span class="text-[10.5px] text-slate-400" x-text="m.count + ' ×'"></span>
                                            <span class="ml-2 font-bold text-slate-800 dark:text-slate-100" x-text="m.amount_label"></span>
                                        </span>
                                    </div>
                                </template>
                                <div class="flex items-center justify-between pt-3 text-[13px]">
                                    <span class="font-bold text-slate-900 dark:text-white">Total</span>
                                    <span class="font-bold text-[#15803d]" x-text="drawer ? drawer.totals.total_label : ''"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Receipts issued today</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Every book — enrolled-learner fees, admission payments, and other offices' charges</div>
                        </div>
                        <div class="overflow-x-auto">
                        <table class="w-full min-w-180 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="bg-[#f8fafc] dark:bg-slate-900/40">
                                    <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">O.R. no.</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Payer</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Particular</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Mode</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Time</th>
                                    <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="t in (drawer ? drawer.transactions : [])" :key="t.or_number">
                                    <tr class="border-t border-slate-100 dark:border-slate-700" :class="t.voided ? 'opacity-45 line-through' : ''">
                                        <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white" x-text="t.or_number"></td>
                                        <td class="px-3 py-3 text-slate-700 dark:text-slate-300" x-text="t.payer || '—'"></td>
                                        <td class="px-3 py-3 text-slate-400" x-text="t.particular"></td>
                                        <td class="px-3 py-3 text-slate-400" x-text="t.method_label"></td>
                                        <td class="px-3 py-3 text-slate-400" x-text="t.paid_at"></td>
                                        <td class="px-5 py-3 text-right font-bold text-[#15803d]" x-text="t.amount_label"></td>
                                    </tr>
                                </template>
                                <tr x-show="!drawer || !drawer.transactions.length">
                                    <td colspan="6" class="px-5 py-9 text-center text-xs text-slate-400">No receipts issued today yet.</td>
                                </tr>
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
                            {{-- No "next number" here, deliberately. The O.R. is
                                 allocated server-side inside a locking
                                 transaction at the moment a payment is posted,
                                 shared across the admission and enrolled-learner
                                 windows — so a number predicted on this page
                                 would be wrong as soon as a second cashier
                                 receipted anything, which is precisely the
                                 duplicate the lock exists to prevent. --}}
                            <div class="grid grid-cols-1 gap-3.5 px-5 py-4.5 sm:grid-cols-2">
                                <div class="rounded-[10px] border border-[#eef2f7] bg-[#f8fafc] p-3.5 dark:border-slate-700 dark:bg-slate-900">
                                    <div class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">School fees &amp; admission</div>
                                    <div class="mt-1.25 text-[15px] font-bold text-slate-900 dark:text-white">OR-<span x-text="String(new Date().getFullYear()).slice(2)"></span>-#####</div>
                                    <div class="mt-1 text-[10.5px] leading-relaxed text-slate-400">One series, shared by both windows.</div>
                                </div>
                                <div class="rounded-[10px] border border-[#eef2f7] bg-[#f8fafc] p-3.5 dark:border-slate-700 dark:bg-slate-900">
                                    <div class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Other offices' charges</div>
                                    <div class="mt-1.25 text-[15px] font-bold text-slate-900 dark:text-white">MR-<span x-text="String(new Date().getFullYear()).slice(2)"></span>-#####</div>
                                    <div class="mt-1 text-[10.5px] leading-relaxed text-slate-400">A separate book — a library or canteen charge receipt is a different document.</div>
                                </div>
                            </div>
                            <div class="border-t border-slate-100 px-5 py-3.5 text-[11px] leading-relaxed text-slate-400 dark:border-slate-700">
                                Numbers are allocated by the system when a payment is posted, never typed. A receipt book with a duplicate or a gap in it is an audit problem.
                            </div>
                        </div>

                    </div>
                </div>
                <div x-show="screen === 'settings'" x-cloak class="mt-5 max-w-260">
                    <x-account-security heading="My Account" />
                </div>

            </main>
        </div>

        {{-- ================= STUDENT LEDGER MODAL ================= --}}
        <div x-show="ledgerOpen" x-cloak @click="closeLedger()" class="fixed inset-0 z-80 flex items-start justify-center overflow-y-auto bg-slate-900/45 p-4 sm:p-8">
            <div @click.stop class="w-full max-w-190 overflow-hidden rounded-2xl bg-white shadow-[0_24px_60px_rgba(0,0,0,.3)] dark:bg-slate-900" x-show="openStudent">
                <template x-if="openStudent">
                    <div>
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-6 py-4.5 dark:border-slate-700">
                            <div>
                                <div class="text-[15px] font-bold text-slate-900 dark:text-white" x-text="openStudent.name"></div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">
                                    <span x-text="openStudent.student_no"></span> · <span x-text="openStudent.level_label"></span> · S.Y. <span x-text="openStudent.academic_year"></span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full px-2.5 py-0.75 text-[10px] font-bold" :style="{ background: openStudent.clearance.bg, color: openStudent.clearance.fg }" x-text="openStudent.clearance.label"></span>
                                <button @click="closeLedger()" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-slate-100 cursor-pointer dark:bg-slate-800">
                                    <iconify-icon icon="solar:close-circle-linear" width="17" class="text-slate-500"></iconify-icon>
                                </button>
                            </div>
                        </div>

                        <div class="max-h-[70vh] overflow-y-auto px-6 py-5">
                            {{-- Not Yet Assessed: the state a batch-imported learner
                                 lands in. Not "₱0 owed" — the school has not billed
                                 them, and the two must never render alike. --}}
                            <template x-if="!openStudent.assessment">
                                <div class="rounded-xl border border-dashed border-slate-200 bg-[#f8fafc] px-5 py-8 text-center dark:border-slate-700 dark:bg-slate-800/40">
                                    <iconify-icon icon="solar:bill-list-linear" width="38" class="text-slate-200"></iconify-icon>
                                    <div class="mt-2 text-[13px] font-semibold text-slate-700 dark:text-slate-200">Not Yet Assessed</div>
                                    <div class="mx-auto mt-1 max-w-100 text-[11.5px] leading-relaxed text-slate-400">
                                        This learner is enrolled for the school year but carries no financial assessment. Nothing has been billed and nothing is owed — an assessment is drawn up here, by this office, never generated automatically.
                                    </div>
                                    <div x-show="!openStudent.plan_configured" x-cloak class="mx-auto mt-3 max-w-110 rounded-lg bg-[#fffbeb] px-3.5 py-2.5 text-[11px] leading-relaxed text-[#a16207]">
                                        No tuition rate is configured for <strong x-text="openStudent.grade_level"></strong>. The proposal will be empty — add the fee lines by hand, or set <code>mmsc.fees.tuition</code>.
                                    </div>
                                    <button @click="openAssess()" class="mt-4 h-9 rounded-lg border-none bg-mmsc-blue px-4 text-[12.5px] font-bold text-white cursor-pointer">Draw up an assessment</button>
                                </div>
                            </template>

                            <template x-if="openStudent.assessment">
                                <div class="flex flex-col gap-4">
                                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-[#f8fafc] px-4 py-3 dark:bg-slate-800/60">
                                        <div class="flex items-center gap-2.5">
                                            <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="{ background: openStudent.assessment.status_bg, color: openStudent.assessment.status_fg }" x-text="openStudent.assessment.status_label"></span>
                                            <span class="text-[11.5px] text-slate-500" x-text="openStudent.assessment.plan_label"></span>
                                            <span x-show="openStudent.assessment.installments" class="text-[11px] text-slate-400">· <span x-text="openStudent.assessment.installments"></span> instalment(s)</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <button x-show="openStudent.assessment.is_draft" @click="finalizeAssessment()" :disabled="busy" class="h-8 rounded-lg border-none bg-[#16a34a] px-3 text-[11.5px] font-bold text-white cursor-pointer">Issue assessment</button>
                                            <button @click="voidTarget = openStudent.assessment" class="h-8 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-[#b91c1c] cursor-pointer dark:bg-slate-800 dark:border-slate-600">Void</button>
                                        </div>
                                    </div>

                                    <div x-show="openStudent.assessment.is_draft" x-cloak class="rounded-lg border border-[#fde68a] bg-[#fffbeb] px-4 py-2.75 text-[11.5px] leading-relaxed text-[#a16207]">
                                        This is a <strong>draft</strong>. It moves no balance, blocks no clearance and is visible to nobody outside this office until it is issued.
                                    </div>

                                    {{-- The line-item ledger. A single "total assessed"
                                         figure cannot say which liability a payment
                                         settled. --}}
                                    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                                        <table class="w-full border-collapse text-[12.5px]">
                                            <thead>
                                                <tr class="bg-[#f8fafc] dark:bg-slate-800">
                                                    <th class="px-4 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">Particular</th>
                                                    <th class="px-3 py-2.5 text-right text-[10px] font-bold uppercase tracking-wide text-slate-400">Amount</th>
                                                    <th class="px-3 py-2.5 text-right text-[10px] font-bold uppercase tracking-wide text-slate-400">Paid</th>
                                                    <th class="px-4 py-2.5 text-right text-[10px] font-bold uppercase tracking-wide text-slate-400">Balance</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template x-for="line in openStudent.lines" :key="line.kind + ':' + line.id">
                                                    <tr class="border-t border-slate-100 dark:border-slate-700">
                                                        <td class="px-4 py-2.75">
                                                            <div class="flex items-center gap-2">
                                                                <span :class="line.sign < 0 ? 'text-[#15803d]' : 'text-slate-800 dark:text-slate-200'" x-text="line.label"></span>
                                                                <span x-show="line.kind === 'charge'" class="rounded px-1.5 py-0.25 text-[9.5px] font-bold uppercase" :class="'bg-[#fff7ed] text-[#c2410c]'" x-text="line.category_label"></span>
                                                                <button x-show="openStudent.assessment.is_draft && line.kind === 'assessment'" @click="removeItem(line.id)" class="text-[10px] font-semibold text-[#b91c1c] cursor-pointer">remove</button>
                                                            </div>
                                                            <div x-show="line.note" class="mt-0.25 text-[10.5px] text-slate-400" x-text="line.note"></div>
                                                        </td>
                                                        <td class="px-3 py-2.75 text-right" :class="line.sign < 0 ? 'text-[#15803d]' : 'text-slate-600 dark:text-slate-300'" x-text="line.amount_label"></td>
                                                        <td class="px-3 py-2.75 text-right text-slate-400" x-text="line.payable ? line.paid_label : '—'"></td>
                                                        <td class="px-4 py-2.75 text-right font-semibold" :class="line.payable && line.balance > 0 ? 'text-[#b91c1c]' : 'text-slate-300'" x-text="line.payable ? line.balance_label : '—'"></td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                            <tfoot>
                                                <tr class="border-t-2 border-slate-200 bg-[#f8fafc] dark:border-slate-600 dark:bg-slate-800">
                                                    <td class="px-4 py-3 text-[12px] font-bold text-slate-900 dark:text-white">Total</td>
                                                    <td class="px-3 py-3 text-right text-[12px] font-bold text-slate-900 dark:text-white" x-text="openStudent.totals.total_due_label"></td>
                                                    <td class="px-3 py-3 text-right text-[12px] font-bold text-[#15803d]" x-text="openStudent.totals.paid_label"></td>
                                                    <td class="px-4 py-3 text-right text-[13px] font-bold" :class="openStudent.totals.balance > 0 ? 'text-[#b91c1c]' : 'text-[#15803d]'" x-text="openStudent.totals.balance_label"></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>

                                    {{-- Adding a line, while it is still a draft --}}
                                    <div x-show="openStudent.assessment.is_draft" x-cloak class="rounded-xl border border-dashed border-slate-200 px-4 py-3.5 dark:border-slate-700">
                                        <div class="mb-2.5 text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Add a line item</div>
                                        <div class="flex flex-wrap items-end gap-2">
                                            <label class="flex min-w-35 flex-1 flex-col gap-1">
                                                <span class="text-[10.5px] font-semibold text-slate-400">Category</span>
                                                <select x-model="itemForm.category" class="h-8.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2 text-[12px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                                    <template x-for="(label, key) in categories" :key="key"><option :value="key" x-text="label"></option></template>
                                                </select>
                                            </label>
                                            <label class="flex min-w-45 flex-[2] flex-col gap-1">
                                                <span class="text-[10.5px] font-semibold text-slate-400">Description</span>
                                                <input x-model="itemForm.label" placeholder="e.g. Laboratory Fee" class="h-8.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                            </label>
                                            <label class="flex w-28 flex-none flex-col gap-1">
                                                <span class="text-[10.5px] font-semibold text-slate-400">Amount</span>
                                                <input x-model="itemForm.amount" type="number" min="1" placeholder="0" class="h-8.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-right text-[12px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                            </label>
                                            <button @click="addItem()" :disabled="busy || !itemForm.label || !itemForm.amount" class="h-8.5 flex-none rounded-lg border-none bg-mmsc-blue px-3.5 text-[11.5px] font-bold text-white cursor-pointer disabled:bg-slate-200 disabled:text-slate-400">Add</button>
                                        </div>
                                    </div>

                                    {{-- Receipt history --}}
                                    <div>
                                        <div class="mb-2 text-[12px] font-semibold text-slate-700 dark:text-slate-200">Payment history</div>
                                        <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                                            <template x-for="p in openStudent.payments" :key="p.kind + ':' + p.id">
                                                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-2.75 last:border-b-0 dark:border-slate-700" :class="p.voided ? 'opacity-50' : ''">
                                                    <div class="min-w-0">
                                                        <div class="flex items-center gap-2 text-[12px]">
                                                            <span class="font-semibold text-slate-900 dark:text-white" :class="p.voided ? 'line-through' : ''" x-text="p.or_number"></span>
                                                            <span class="text-[10.5px] text-slate-400" x-text="p.method_label"></span>
                                                            <span x-show="p.voided" class="rounded bg-slate-100 px-1.5 py-0.25 text-[9.5px] font-bold uppercase text-slate-500 dark:bg-slate-700">Voided</span>
                                                        </div>
                                                        <div class="mt-0.25 text-[10.5px] text-slate-400" x-text="p.particulars.join(' · ')"></div>
                                                        <div class="text-[10.5px] text-slate-400"><span x-text="p.paid_at"></span><span x-show="p.received_by"> · <span x-text="p.received_by"></span></span></div>
                                                        <div x-show="p.void_reason" class="mt-0.25 text-[10.5px] italic text-[#b91c1c]" x-text="p.void_reason"></div>
                                                    </div>
                                                    <div class="flex flex-none items-center gap-2">
                                                        <span class="text-[13px] font-bold text-[#15803d]" :class="p.voided ? 'line-through' : ''" x-text="p.amount_label"></span>
                                                        <button x-show="p.voidable" @click="voidTarget = p" class="text-[10.5px] font-semibold text-[#dc2626] cursor-pointer">Void</button>
                                                    </div>
                                                </div>
                                            </template>
                                            <div x-show="!openStudent.payments.length" class="py-6 text-center text-[11.5px] text-slate-400">No payments recorded yet.</div>
                                        </div>
                                    </div>

                                    <div class="rounded-lg bg-[#f8fafc] px-4 py-3 text-[11px] leading-relaxed text-slate-500 dark:bg-slate-800/60">
                                        <strong>Financial clearance:</strong> <span x-text="openStudent.clearance.label"></span><span x-show="openStudent.clearance.reason"> — <span x-text="openStudent.clearance.reason"></span></span>.
                                        This is Accounting's own sign-off, one of seven offices; the Registrar consolidates the rest.
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- ---- Draw up an assessment ---- --}}
        <div x-show="assessOpen" x-cloak @click="assessOpen = false" class="fixed inset-0 z-90 flex items-center justify-center bg-slate-900/55 p-4 sm:p-8">
            <div @click.stop class="w-full max-w-115 overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                    <div class="text-sm font-semibold text-slate-900 dark:text-white">Draw up an assessment</div>
                    <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="openStudent ? openStudent.name + ' · ' + openStudent.level_label : ''"></div>
                </div>
                <div class="flex flex-col gap-3.5 px-5 py-4.5">
                    <div class="rounded-lg bg-[#eff6ff] px-3.5 py-2.75 text-[11.5px] leading-relaxed text-slate-600 dark:bg-slate-800">
                        The fee table proposes the lines; every one of them is editable before you issue it. It opens as a <strong>draft</strong> and owes nothing until issued.
                    </div>
                    <label class="flex flex-col gap-1.25">
                        <span class="text-[11px] font-semibold text-slate-500">Payment plan</span>
                        <select x-model="assessForm.payment_plan" class="h-9 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            <template x-for="(label, key) in plans" :key="key"><option :value="key" x-text="label"></option></template>
                        </select>
                    </label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="flex min-w-0 flex-col gap-1.25">
                            <span class="text-[11px] font-semibold text-slate-500">Subsidy / discount</span>
                            <input x-model="assessForm.subsidy_type" placeholder="e.g. ESC" class="h-9 w-full min-w-0 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                        </label>
                        <label class="flex min-w-0 flex-col gap-1.25">
                            <span class="text-[11px] font-semibold text-slate-500">Amount</span>
                            <input x-model="assessForm.subsidy_amount" type="number" min="0" placeholder="0" class="h-9 w-full min-w-0 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-right text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                        </label>
                    </div>
                    <label class="flex flex-col gap-1.25">
                        <span class="text-[11px] font-semibold text-slate-500">Certificate / reference no.</span>
                        <input x-model="assessForm.subsidy_reference" placeholder="Optional" class="h-9 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                    </label>
                    <div x-show="error" x-cloak class="rounded-lg bg-[#fef2f2] px-3 py-2.5 text-[11.5px] font-medium text-[#b91c1c]" x-text="error"></div>
                </div>
                <div class="flex justify-end gap-2 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                    <button @click="assessOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.25 text-[12.5px] font-semibold text-slate-500 cursor-pointer dark:bg-slate-900 dark:border-slate-600">Cancel</button>
                    <button @click="createAssessment()" :disabled="busy" class="rounded-lg border-none bg-mmsc-blue px-4 py-2.25 text-[12.5px] font-bold text-white cursor-pointer">Open draft</button>
                </div>
            </div>
        </div>

        {{-- ---- Void (an assessment, or a receipt) ---- --}}
        <div x-show="voidTarget" x-cloak @click="voidTarget = null" class="fixed inset-0 z-95 flex items-center justify-center bg-slate-900/55 p-4 sm:p-8">
            <div @click.stop class="w-full max-w-105 overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                    <div class="text-sm font-semibold text-slate-900 dark:text-white" x-text="voidTarget && voidTarget.or_number ? 'Void receipt ' + voidTarget.or_number : 'Void this assessment'"></div>
                </div>
                <div class="flex flex-col gap-3 px-5 py-4.5">
                    <p class="m-0 text-[11.5px] leading-relaxed text-slate-500">
                        The row is kept either way — a cancelled document is evidence one was issued, and deleting it would leave an unexplained gap in a numbered series.
                    </p>
                    <textarea x-model="voidForm.reason" rows="3" placeholder="Why is this being voided?" class="w-full resize-y rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 py-2 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                    <div x-show="error" x-cloak class="rounded-lg bg-[#fef2f2] px-3 py-2.5 text-[11.5px] font-medium text-[#b91c1c]" x-text="error"></div>
                </div>
                <div class="flex justify-end gap-2 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                    <button @click="voidTarget = null" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.25 text-[12.5px] font-semibold text-slate-500 cursor-pointer dark:bg-slate-900 dark:border-slate-600">Cancel</button>
                    <button @click="voidTarget.or_number ? voidReceipt(voidTarget.id, voidTarget.kind, voidTarget.charge_id) : voidAssessment()" :disabled="busy" class="rounded-lg border-none bg-[#dc2626] px-4 py-2.25 text-[12.5px] font-bold text-white cursor-pointer">Void</button>
                </div>
            </div>
        </div>

        {{-- ---- Financial clearance sign-off ---- --}}
        <div x-show="clearTarget" x-cloak @click="clearTarget = null" class="fixed inset-0 z-95 flex items-center justify-center bg-slate-900/55 p-4 sm:p-8">
            <div @click.stop class="w-full max-w-115 overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <template x-if="clearTarget">
                    <div>
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-700">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dcfce7]"><iconify-icon icon="solar:verified-check-bold" width="18" class="text-[#16a34a]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-white">Financial clearance sign-off</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="clearTarget.name + ' · ' + clearTarget.level_label"></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3.5 px-5 py-4.5">
                            <div class="rounded-lg px-3.5 py-2.75 text-[11.5px] leading-relaxed" :class="clearTarget.clearance.needs_override ? 'bg-[#fffbeb] text-[#a16207]' : 'bg-[#f0fdf4] text-[#15803d]'">
                                <template x-if="clearTarget.clearance.needs_override">
                                    <span>This learner still owes <strong x-text="clearTarget.clearance.amount_outstanding_label"></strong>. Clearing them anyway is an authorised exception and is recorded as one.</span>
                                </template>
                                <template x-if="!clearTarget.clearance.needs_override">
                                    <span>Nothing is outstanding. This records <strong>Accounting's</strong> sign-off — one of seven offices.</span>
                                </template>
                            </div>

                            <div x-show="clearTarget.clearance.obligations.length" x-cloak class="flex flex-col gap-1.5 rounded-lg border border-slate-200 px-3.5 py-3 dark:border-slate-700">
                                <template x-for="o in clearTarget.clearance.obligations" :key="o.type + ':' + o.id">
                                    <div class="flex items-start justify-between gap-3 text-[11.5px]">
                                        <span class="text-slate-600 dark:text-slate-300" x-text="o.label"></span>
                                        <span class="flex-none font-bold text-[#b91c1c]" x-text="peso(o.balance)"></span>
                                    </div>
                                </template>
                            </div>

                            <label x-show="clearTarget.clearance.needs_override" x-cloak class="flex flex-col gap-1.25">
                                <span class="text-[11px] font-semibold text-slate-500">Authority for clearing over a balance <span class="text-[#b91c1c]">*</span></span>
                                <select x-model="clearOverride" class="h-9 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                    <option value="">Choose a reason…</option>
                                    <template x-for="r in overrideReasons" :key="r"><option :value="r" x-text="r"></option></template>
                                </select>
                            </label>

                            <label class="flex flex-col gap-1.25">
                                <span class="text-[11px] font-semibold text-slate-500">Note <span class="font-normal text-slate-400">(optional)</span></span>
                                <input x-model="clearNote" class="h-9 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            </label>

                            <div x-show="error" x-cloak class="rounded-lg bg-[#fef2f2] px-3 py-2.5 text-[11.5px] font-medium text-[#b91c1c]" x-text="error"></div>
                        </div>
                        <div class="flex justify-end gap-2 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="clearTarget = null" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.25 text-[12.5px] font-semibold text-slate-500 cursor-pointer dark:bg-slate-900 dark:border-slate-600">Cancel</button>
                            <button @click="doClear()" :disabled="busy || (clearTarget.clearance.needs_override && !clearOverride)" class="rounded-lg border-none bg-[#16a34a] px-4 py-2.25 text-[12.5px] font-bold text-white cursor-pointer disabled:bg-slate-200 disabled:text-slate-400">Sign off</button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- ---- Place a hold ---- --}}
        <div x-show="holdTarget" x-cloak @click="holdTarget = null" class="fixed inset-0 z-95 flex items-center justify-center bg-slate-900/55 p-4 sm:p-8">
            <div @click.stop class="w-full max-w-105 overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                    <div class="text-sm font-semibold text-slate-900 dark:text-white">Place an Accounting hold</div>
                    <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="holdTarget ? holdTarget.name : ''"></div>
                </div>
                <div class="flex flex-col gap-3 px-5 py-4.5">
                    <p class="m-0 text-[11.5px] leading-relaxed text-slate-500">
                        A deliberate hold, distinct from an outstanding balance. Another office reads this line and acts on it, so name the actual issue — it does not lift itself when money settles.
                    </p>
                    <textarea x-model="holdReason" rows="3" placeholder="e.g. Cheque returned unpaid by the bank — awaiting replacement" class="w-full resize-y rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 py-2 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                    <div x-show="error" x-cloak class="rounded-lg bg-[#fef2f2] px-3 py-2.5 text-[11.5px] font-medium text-[#b91c1c]" x-text="error"></div>
                </div>
                <div class="flex justify-end gap-2 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                    <button @click="holdTarget = null" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.25 text-[12.5px] font-semibold text-slate-500 cursor-pointer dark:bg-slate-900 dark:border-slate-600">Cancel</button>
                    <button @click="doHold()" :disabled="busy" class="rounded-lg border-none bg-[#dc2626] px-4 py-2.25 text-[12.5px] font-bold text-white cursor-pointer">Place hold</button>
                </div>
            </div>
        </div>

        {{-- ---- Withdraw a decision ---- --}}
        <div x-show="revertTarget" x-cloak @click="revertTarget = null" class="fixed inset-0 z-95 flex items-center justify-center bg-slate-900/55 p-4 sm:p-8">
            <div @click.stop class="w-full max-w-105 overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                    <div class="text-sm font-semibold text-slate-900 dark:text-white">Withdraw this decision</div>
                    <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="revertTarget ? revertTarget.name : ''"></div>
                </div>
                <div class="flex flex-col gap-3 px-5 py-4.5">
                    <p class="m-0 text-[11.5px] leading-relaxed text-slate-500">
                        Something downstream may already have relied on this — a document released, or a withdrawal chain advanced. The reason is recorded at warning level.
                    </p>
                    <textarea x-model="revertReason" rows="3" placeholder="Why is this decision being withdrawn?" class="w-full resize-y rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 py-2 text-[12.5px] text-slate-800 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                    <div x-show="error" x-cloak class="rounded-lg bg-[#fef2f2] px-3 py-2.5 text-[11.5px] font-medium text-[#b91c1c]" x-text="error"></div>
                </div>
                <div class="flex justify-end gap-2 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                    <button @click="revertTarget = null" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.25 text-[12.5px] font-semibold text-slate-500 cursor-pointer dark:bg-slate-900 dark:border-slate-600">Cancel</button>
                    <button @click="doRevert()" :disabled="busy" class="rounded-lg border-none bg-[#dc2626] px-4 py-2.25 text-[12.5px] font-bold text-white cursor-pointer">Withdraw</button>
                </div>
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
                                    <select x-model="admPlan" @change="admDown = admTarget.plan_options.find(p => p.value === admPlan)?.required_at_enrollment ?? ''" class="h-9 w-full min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 text-[12.5px] text-slate-800 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">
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
                                <input type="number" min="0" x-model="admDown" :disabled="admPlan === 'annual'" class="h-9 rounded-lg border border-slate-200 px-2.75 text-[12.5px] font-semibold text-slate-800 disabled:bg-slate-100 disabled:text-slate-500 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">
                                <span class="text-[10.5px] leading-relaxed text-slate-400" x-text="admPlan === 'annual' ? 'Annual one-time payment: the full net assessment is required and will be expected at enrollment.' : 'Default required payment for this plan. Adjustable at the parent\'s request.'"></span>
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

        {{-- TOAST --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 z-[500] flex -translate-x-1/2 items-center gap-2.25 rounded-[10px] bg-slate-900 px-5 py-3 text-[12.5px] font-semibold text-white shadow-[0_12px_32px_rgba(15,23,42,.3)]">
            <iconify-icon icon="solar:check-circle-bold" width="16" class="text-emerald-400"></iconify-icon><span x-text="toast"></span>
        </div>
    </div>
</x-layout>
