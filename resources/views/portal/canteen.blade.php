@php
/*
 | Canteen Portal.
 |
 | Wired to real data through App\Support\CanteenPortalPresenter.
 |
 | Three rules this screen holds to, all from the module spec:
 |
 |  - **A prepaid credit is never shown as a balance.** A family holding unused
 |    credit is owed money by the school, and the two are reported separately
 |    everywhere on this page.
 |  - **A charge is a meal served, not a negative collection.** Payments and
 |    top-ups read `+₱500`; charges read as charges.
 |  - **The counter cannot write off a balance.** There is no adjustment kind in
 |    the Post Transaction form and no Force Clear on the sign-off. Both roads
 |    past a balance are a request Accounting decides.
 |
 | The dashboard's Pending count and the clearance table are derived from one
 | array in one payload, so the two cannot disagree.
 */
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:widget-5-bold', 'label' => 'Dashboard'],
    ]],
    ['title' => 'Accounts', 'items' => [
        ['tab' => 'accounts', 'icon' => 'solar:bill-list-bold', 'label' => 'Charge Accounts'],
        ['tab' => 'post', 'icon' => 'solar:card-recive-bold', 'label' => 'Post Transaction'],
    ]],
    ['title' => 'Sign-off', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:verified-check-bold', 'label' => 'Canteen Clearance'],
    ]],
    ['title' => 'Requests', 'items' => [
        ['tab' => 'document-requests', 'icon' => 'solar:document-text-bold', 'label' => 'Document Requests'],
    ]],
];
@endphp
<x-layout title="Canteen — myMMSC" body-class="font-poppins">
    <x-slot:head>
    </x-slot:head>

    <script>
        function canteenPortalData() {
            // Reactive property below, not read from this const directly — a
            // background sync reassigns it, and only a tracked property
            // re-renders when that happens.
            const PORTAL = @json($portal);

            const R = {
                sync: '{{ route('canteen.sync') }}',
                transactions: '{{ route('canteen.transactions.store') }}',
                transaction: (id) => '{{ url('canteen/transactions') }}/' + id,
                adjustments: '{{ route('canteen.adjustments.request') }}',
                account: '{{ route('canteen.accounts.upsert') }}',
                escalate: '{{ route('canteen.accounts.escalate') }}',
                learner: (id) => '{{ url('canteen/learners') }}/' + id,
            };

            return {
                _data: PORTAL,
                documentRequestsBadge: @json($documentRequestSummary['count']),

                screen: 'dashboard',
                collapsed: true,
                mobileSidebarOpen: false,
                sidebarHover: false,
                sidebarHoverTimer: null,
                userMenuOpen: false,
                query: '',
                toast: '',
                toastError: false,
                toastTimer: null,
                busy: false,

                accountFilter: 'All',
                clearanceFilter: 'All',

                // What the cashier is typing. Kept apart from `_data` so a
                // background refetch never wipes a half-written form.
                drawerId: null,
                postSid: null,
                postQuery: '',
                postDropdownOpen: false,
                postForm: { kind: 'charge', particular: '', amount: '', payment_mode: 'cash' },
                adjOpen: false,
                adjForm: { kind: 'correction', amount: '', reason: '', canteen_transaction_id: null },
                acctOpen: false,
                acctForm: { type: 'charge', credit_limit: '', notes: '' },
                confirm: null,
                confirmReason: '',
                formError: '',
                profile: { name: @js(auth()->user()->name), email: @js(auth()->user()->email) },

                /* ---------------- shell ---------------- */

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
                        accounts: this.stats.accounts_with_balance,
                        clearance: this.stats.pending_clearance,
                        'document-requests': this.documentRequestsBadge,
                    };
                },

                init() {
                    window.addEventListener('document-request-badge-updated', event => { this.documentRequestsBadge = event.detail.count; });
                    if (this.learners.length) this.postSid = this.learners[0].id;
                    if (!window.MMSCRealtime) return;
                    const sync = window.MMSCRealtime.sync;
                    window.MMSCRealtime.onSync('canteen.workspace');
                    ['canteen:accounts', 'canteen:clearance', 'canteen:document-requests']
                        .forEach(t => sync.register(t, () => this.syncPortal()));
                },
                async syncPortal() {
                    try {
                        const res = await fetch(R.sync, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        this._data = (await res.json()).portal;
                    } catch (e) { /* a missed background refresh is not worth surfacing */ }
                },

                /* ---------------- reads ---------------- */

                get learners() { return this._data.learners; },
                get stats() { return this._data.stats; },
                get options() { return this._data.options; },
                get policy() { return this._data.policy; },
                get offices() { return this._data.offices; },
                get exitQueue() { return this._data.exit_queue; },
                get allRequests() { return this._data.requests; },
                get pendingRequests() { return this._data.requests.filter(r => r.pending); },
                get portalNotifications() {
                    return [
                        { key: 'balances', title: 'Outstanding account balances', detail: 'Review learner accounts with a balance.', count: this.stats.accounts_with_balance, screen: 'accounts', icon: 'solar:wallet-bold' },
                        { key: 'clearance', title: 'Clearance reviews pending', detail: 'Learners still awaiting a canteen sign-off.', count: this.stats.pending_clearance, screen: 'clearance', icon: 'solar:shield-warning-linear' },
                        { key: 'requests', title: 'Requests awaiting Accounting', detail: 'Correction or waiver requests are still under review.', count: this.pendingRequests.length, screen: 'accounts', icon: 'solar:chat-round-dots-linear' },
                    ].filter(item => item.count > 0);
                },
                get portalNotificationCount() { return this.portalNotifications.reduce((sum, item) => sum + item.count, 0); },

                find(id) { return this.learners.find(l => l.id === id) || null; },
                get drawer() { return this.drawerId ? this.find(this.drawerId) : null; },
                initials(name) { return (name || '').split(' ').map(w => w[0]).slice(0, 2).join(''); },

                matches(l) {
                    const q = this.query.trim().toLowerCase();
                    if (!q) return true;
                    return l.name.toLowerCase().includes(q)
                        || (l.student_no || '').toLowerCase().includes(q)
                        || (l.level_label || '').toLowerCase().includes(q);
                },

                get statCards() {
                    const s = this.stats;
                    return [
                        { label: "Today's collections", value: s.collections_today_label, sub: 'Payments and top-ups taken today', icon: 'solar:card-recive-bold', bg: '#f0fdf4', fg: '#15803d' },
                        { label: 'Outstanding balance', value: s.outstanding_label, sub: 'Across all charge accounts', icon: 'solar:wallet-money-bold', bg: '#fef2f2', fg: '#b91c1c' },
                        { label: 'Accounts with balance', value: String(s.accounts_with_balance), sub: s.awaiting_accounting + ' escalated to Accounting', icon: 'solar:bill-list-bold', bg: '#fff7ed', fg: '#c2410c' },
                        { label: 'Pending year clearance', value: String(s.pending_clearance), sub: 'Year-end sign-off, separate from document requests', icon: 'solar:hourglass-line-bold', bg: '#fffbeb', fg: '#a16207' },
                    ];
                },

                get recentTransactions() {
                    const q = this.query.trim().toLowerCase();
                    return this._data.transactions.filter(t => !q
                        || (t.student_name || '').toLowerCase().includes(q)
                        || (t.ticket_no || '').toLowerCase().includes(q)
                        || (t.particular || '').toLowerCase().includes(q));
                },

                get accountRows() {
                    return this.learners.filter(l => {
                        if (!l.has_account) return false;
                        if (!this.matches(l)) return false;
                        if (this.accountFilter === 'All') return true;
                        if (this.accountFilter === 'Balance Due') return l.outstanding > 0;
                        if (this.accountFilter === 'In Credit') return l.credit > 0;
                        return l.outstanding === 0 && l.credit === 0;
                    });
                },

                get clearanceRows() {
                    return this.learners.filter(l => {
                        if (!this.matches(l)) return false;
                        if (this.clearanceFilter === 'All') return true;
                        if (this.clearanceFilter === 'Cleared') return l.clearance.state === 'cleared';
                        if (this.clearanceFilter === 'Balance Due') return l.clearance.state === 'balance_due';
                        if (this.clearanceFilter === 'On Hold') return l.clearance.state === 'canteen_hold';
                        return l.clearance.state === 'pending_review';
                    });
                },

                get pageTitle() {
                    return {
                        dashboard: 'Canteen Dashboard', accounts: 'Charge Accounts',
                        post: 'Post Transaction', clearance: 'Canteen Clearance',
                        settings: 'Profile',
                    }[this.screen] || 'Canteen Dashboard';
                },
                get pageSubtitle() {
                    return {
                        dashboard: 'Accounts, collections and clearance for S.Y. ' + this._data.academic_year,
                        accounts: 'Every canteen account and where its balance stands',
                        post: 'Record a charge, payment, top-up or refund at the counter',
                        clearance: 'Your office is one of ' + Object.keys(this.offices).length + ' required before a learner is cleared',
                        settings: 'Canteen account details',
                    }[this.screen] || '';
                },

                /* ---------------- post transaction ---------------- */

                get postTarget() { return this.postSid ? this.find(this.postSid) : null; },
                get postStudentOptions() {
                    const q = (this.postQuery || '').trim().toLowerCase();
                    return this.learners
                        .filter(l => !q || l.name.toLowerCase().includes(q) || (l.student_no || '').toLowerCase().includes(q))
                        .slice(0, 30);
                },
                pickPostStudent(id) { this.postSid = id; this.postQuery = ''; this.postDropdownOpen = false; },
                get postNeedsMode() { return ['payment', 'topup'].includes(this.postForm.kind); },
                get postReady() {
                    return !!(this.postTarget
                        && this.postForm.particular.trim()
                        && parseInt(this.postForm.amount, 10) > 0
                        && (!this.postNeedsMode || this.postForm.payment_mode)
                        && !(this.postTarget.pending_requests > 0));
                },

                /* ---------------- writes ---------------- */

                async send(path, body = {}, method = 'POST') {
                    if (this.busy) return null;
                    this.busy = true;
                    try {
                        const res = await fetch(path, {
                            method,
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify(body),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            return { error: Object.values(data.errors || {}).flat()[0] || data.message || 'That action could not be completed.' };
                        }
                        if (data.portal) this._data = data.portal;
                        return data;
                    } catch (e) {
                        return { error: 'Could not reach the server. Please try again.' };
                    } finally {
                        this.busy = false;
                    }
                },
                handle(res, closeKey) {
                    if (!res) return false;
                    if (res.error) { this.formError = res.error; this.flash(res.error, true); return false; }
                    if (closeKey) this[closeKey] = false;
                    this.formError = '';
                    this.flash(res.message);
                    return true;
                },
                flash(msg, err = false) {
                    this.toast = msg; this.toastError = err;
                    clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => { this.toast = ''; }, 3800);
                },
                go(s) { this.screen = s; this.userMenuOpen = false; this.mobileSidebarOpen = false; },

                async postTransaction() {
                    if (!this.postReady) return;
                    const res = await this.send(R.transactions, {
                        student_id: this.postTarget.id,
                        kind: this.postForm.kind,
                        particular: this.postForm.particular,
                        amount: parseInt(this.postForm.amount, 10),
                        payment_mode: this.postNeedsMode ? this.postForm.payment_mode : null,
                    });
                    if (this.handle(res)) {
                        this.postForm.particular = '';
                        this.postForm.amount = '';
                    }
                },
                async voidTransaction(id) {
                    const reason = this.confirmReason.trim();
                    const res = await this.send(R.transaction(id) + '/void', { reason });
                    if (this.handle(res)) this.confirm = null;
                },

                openAdjustment(learner, kind, transactionId = null) {
                    this.drawerId = learner.id;
                    this.adjOpen = true;
                    this.adjForm = {
                        kind,
                        amount: kind === 'waiver' ? String(learner.outstanding) : '',
                        reason: '',
                        canteen_transaction_id: transactionId,
                    };
                    this.formError = '';
                },
                get adjReady() {
                    return parseInt(this.adjForm.amount, 10) > 0 && this.adjForm.reason.trim().length >= 10;
                },
                async submitAdjustment() {
                    if (!this.adjReady) return;
                    const res = await this.send(R.adjustments, {
                        student_id: this.drawerId,
                        kind: this.adjForm.kind,
                        amount: parseInt(this.adjForm.amount, 10),
                        reason: this.adjForm.reason,
                        canteen_transaction_id: this.adjForm.canteen_transaction_id,
                    });
                    this.handle(res, 'adjOpen');
                },

                openAccountForm(learner) {
                    this.drawerId = learner.id;
                    this.acctOpen = true;
                    this.acctForm = {
                        type: learner.account_type || this.policy.default_account_type,
                        credit_limit: learner.credit_limit != null ? String(learner.credit_limit) : '',
                        notes: '',
                    };
                    this.formError = '';
                },
                async saveAccount() {
                    const raw = String(this.acctForm.credit_limit).trim();
                    const res = await this.send(R.account, {
                        student_id: this.drawerId,
                        type: this.acctForm.type,
                        credit_limit: raw === '' ? null : parseInt(raw, 10),
                        notes: this.acctForm.notes || null,
                    });
                    this.handle(res, 'acctOpen');
                },
                async escalate(learner) {
                    this.handle(await this.send(R.escalate, { student_id: learner.id }));
                },

                /* --- clearance --- */

                openConfirm(kind, learner, extra = {}) {
                    this.confirm = { kind, learner, ...extra };
                    this.confirmReason = '';
                    this.formError = '';
                },
                get confirmReady() {
                    if (!this.confirm) return false;
                    if (this.confirm.kind === 'clear') return true;
                    return this.confirmReason.trim().length >= 5;
                },
                async commitConfirm() {
                    if (!this.confirm || !this.confirmReady) return;
                    if (this.confirm.kind === 'void') { await this.voidTransaction(this.confirm.transactionId); return; }
                    const id = this.confirm.learner.id;
                    const paths = { clear: '/clearance/clear', hold: '/clearance/hold', revert: '/clearance/revert' };
                    const bodies = {
                        clear: {},
                        hold: { reason: this.confirmReason },
                        revert: { reason: this.confirmReason },
                    };
                    const res = await this.send(R.learner(id) + paths[this.confirm.kind], bodies[this.confirm.kind]);
                    if (this.handle(res)) this.confirm = null;
                },
            };
        }
    </script>

    <div data-portal-theme x-data="canteenPortalData()" @portal-learner-search="drawerId = $event.detail.id" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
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
                    <x-portal-learner-search :rows="$portal['learners']" />
                    <div class="relative hidden sm:block" x-data="{ schoolYearOpen: false }">
                        <button @click="schoolYearOpen = !schoolYearOpen" class="inline-flex h-9.5 items-center gap-2 rounded-lg border border-white/25 bg-white/12 px-3">
                            <iconify-icon icon="solar:calendar-bold" width="15" class="text-white"></iconify-icon>
                            <span class="whitespace-nowrap text-xs font-semibold text-white">S.Y. <span x-text="_data.academic_year"></span></span>
                            <span class="rounded-full bg-white/20 px-1.5 py-px text-[9.5px] font-bold text-blue-100">ACTIVE</span>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="12" class="text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="schoolYearOpen" x-cloak @click.outside="schoolYearOpen = false" class="absolute right-0 top-11.5 z-60 w-64 rounded-lg border border-slate-200 bg-white p-1.5 shadow-lg dark:border-slate-700 dark:bg-slate-800">
                            <div class="px-2.5 py-2 text-[11.5px] text-slate-500 dark:text-slate-300">S.Y. <span x-text="_data.academic_year"></span> is active.</div>
                            <div class="border-t border-slate-100 px-2.5 py-2 text-[10.5px] text-slate-400 dark:border-slate-700">Managed by the Registrar.</div>
                        </div>
                    </div>
                    <button @click="dark = !dark" class="flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
                        <iconify-icon :icon="dark ? 'solar:sun-2-linear' : 'solar:moon-linear'" width="18"></iconify-icon>
                    </button>
                    <x-portal-notification-menu items="portalNotifications" count="portalNotificationCount" />
                    <span class="w-px h-6 bg-white/22 flex-none"></span>
                    <div class="relative" @click.outside="userMenuOpen = false">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-full border border-white/22 bg-white/10 py-1 pl-1 pr-2 cursor-pointer">
                            <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-[11.5px] font-bold text-white" x-text="initials(profile.name)"></div>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-60 w-60 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-1.25 border-b border-slate-100 px-2.5 pb-2.25 pt-2.5 dark:border-slate-700">
                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="profile.name"></div>
                                <div class="text-[11px] text-slate-400" x-text="profile.email + ' · Canteen'"></div>
                            </div>
                            <button @click="go('settings')" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-slate-600 dark:text-slate-300">
                                <iconify-icon icon="solar:user-linear" width="15" class="flex-none"></iconify-icon>My profile
                            </button>
                            <div class="my-1.25 h-px bg-slate-100 dark:bg-slate-700"></div>
                            <x-two-factor-menu-item />
                            <button type="submit" form="logout-form" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-red-600">
                                <iconify-icon icon="solar:logout-3-linear" width="15" class="flex-none"></iconify-icon>Sign out
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="nsb flex-1 overflow-y-auto p-3 sm:p-6">
                <button x-show="screen === 'dashboard'" @click="go('document-requests')" class="mb-4 flex w-full items-center justify-between rounded-xl border border-blue-200 bg-blue-50 p-4 text-left dark:border-blue-900 dark:bg-blue-950/30">
                    <span><strong>Document Requests</strong><span class="ml-2 text-sm text-slate-600 dark:text-slate-300">{{ $documentRequestSummary['waiting'] }} waiting · {{ $documentRequestSummary['due_soon'] }} due soon · {{ $documentRequestSummary['overdue'] }} overdue</span></span>
                    <span class="rounded-full bg-white px-2 py-1 text-sm font-bold">{{ $documentRequestSummary['count'] }}</span>
                </button>
                <div x-show="screen === 'document-requests'" x-cloak class="mb-6">
                    <h2 class="mb-4 text-xl font-bold">Document Requests</h2>
                    <x-document-office-inbox :url="route('canteen.document-requests')" topic="canteen:document-requests" department="canteen" />
                </div>

                {{-- ============ DASHBOARD ============ --}}
                <div x-show="screen === 'dashboard'" class="flex flex-col gap-4">
                    {{-- Recent staff-visible notices and this office's own
                         scoped slice of the school calendar — one shared
                         component, fetched on its own rather than blocking
                         this dashboard's own load. --}}
                    <x-staff-announcements-widget />

                    <div class="order-first grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <template x-for="s in statCards" :key="s.label">
                            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-700 dark:bg-slate-800">
                                <div class="mb-3 flex items-center justify-between gap-2.5">
                                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg" :style="'background:' + s.bg">
                                        <iconify-icon :icon="s.icon" width="21" :style="'color:' + s.fg"></iconify-icon>
                                    </div>
                                    <h3 class="m-0 text-[24px] font-bold leading-none tracking-tight text-slate-900 dark:text-white" x-text="s.value"></h3>
                                </div>
                                <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-200" x-text="s.label"></p>
                                <p class="m-0 mt-0.5 text-[11.5px] text-slate-400" x-text="s.sub"></p>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.35fr_1fr]">
                        {{-- Counter transactions --}}
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div>
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Counter transactions</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Payments and top-ups show as money in; a charge is a meal served</div>
                                </div>
                                <button @click="go('post')" class="flex h-8.25 flex-none items-center gap-1.5 rounded-lg border-none bg-mmsc-blue px-3.25 text-xs font-semibold text-white cursor-pointer">
                                    <iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>Post transaction
                                </button>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full min-w-190 border-collapse text-[12.5px]">
                                    <thead>
                                        <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                            <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Ticket</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Particular</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Type</th>
                                            <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Mode</th>
                                            <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Amount</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="t in recentTransactions.slice(0, 12)" :key="t.id">
                                            <tr class="border-t border-slate-100 dark:border-slate-700" :class="t.voided ? 'opacity-50' : ''">
                                                <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white" :class="t.voided ? 'line-through' : ''" x-text="t.ticket_no"></td>
                                                <td class="px-3 py-3 text-slate-700 dark:text-slate-200" x-text="t.student_name"></td>
                                                <td class="px-3 py-3 text-slate-500" x-text="t.particular"></td>
                                                <td class="px-3 py-3">
                                                    <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + t.kind_bg + ';color:' + t.kind_fg" x-text="t.kind_label"></span>
                                                </td>
                                                <td class="px-3 py-3 text-slate-500" x-text="t.payment_mode_label || '—'"></td>
                                                <td class="px-5 py-3 text-right font-bold" :style="'color:' + t.kind_fg" x-text="t.display_amount"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                                <div x-show="!recentTransactions.length" x-cloak class="px-5 py-10 text-center text-xs text-slate-400">No transactions on file yet.</div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4">
                            {{-- Outstanding accounts --}}
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Outstanding accounts</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Canteen clearance stays on hold until settled</div>
                                </div>
                                <div class="nsb max-h-72 overflow-y-auto px-5 pb-4 pt-1">
                                    <template x-for="l in learners.filter(x => x.outstanding > 0)" :key="l.id">
                                        <button @click="drawerId = l.id" class="flex w-full items-center gap-3 border-b border-slate-50 py-2.75 text-left last:border-0 dark:border-slate-700" style="background:transparent;border-left:none;border-right:none;border-top:none;cursor:pointer">
                                            <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-[#fef2f2] text-[11px] font-bold text-[#b91c1c]" x-text="l.initials"></div>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="l.name"></div>
                                                <div class="text-[11px] text-slate-400" x-text="l.level_label + ' · ' + l.account_type_label"></div>
                                            </div>
                                            <div class="flex-none text-right">
                                                <div class="text-[13px] font-bold text-[#b91c1c]" x-text="l.outstanding_label"></div>
                                                <div class="text-[10px] font-bold uppercase" :style="'color:' + l.clearance.fg" x-text="l.clearance.label"></div>
                                            </div>
                                        </button>
                                    </template>
                                    <div x-show="!learners.filter(x => x.outstanding > 0).length" x-cloak class="py-8 text-center text-xs text-slate-400">No account carries a balance.</div>
                                </div>
                            </div>

                            {{-- Awaiting Accounting --}}
                            <div x-show="pendingRequests.length" x-cloak class="overflow-hidden rounded-xl border border-[#fde68a] bg-[#fffbeb]">
                                <div class="border-b border-[#fde68a] px-5 py-4">
                                    <div class="text-[13.5px] font-semibold text-[#92400e]">Awaiting Accounting</div>
                                    <div class="mt-0.5 text-[11.5px] text-[#a16207]">Corrections and waivers the Canteen cannot decide itself</div>
                                </div>
                                <div class="flex flex-col px-5 pb-4 pt-1">
                                    <template x-for="r in pendingRequests" :key="r.id">
                                        <div class="flex items-center gap-3 border-b border-[#fef3c7] py-2.75 last:border-0">
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold text-slate-900"><span x-text="r.reference"></span> · <span x-text="r.kind_label"></span></div>
                                                <div class="text-[11px] text-slate-500" x-text="r.student_name + ' · ' + r.amount_label"></div>
                                            </div>
                                            <span class="flex-none rounded-full px-2.5 py-1 text-[10.5px] font-bold" :style="'background:' + r.status_bg + ';color:' + r.status_fg" x-text="r.status_label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            {{-- Exit clearance tasks --}}
                            <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-[#fff7ed]">
                                <div class="flex items-center gap-2.5 border-b border-[#fed7aa] px-5 py-4">
                                    <iconify-icon icon="solar:forbidden-circle-bold" width="17" class="flex-none text-[#c2410c]"></iconify-icon>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[13.5px] font-semibold text-[#9a3412]">Withdrawal &amp; Transfer-Out Tasks</div>
                                        <div class="mt-0.5 text-[11.5px] text-[#a16207]"><span x-text="exitQueue.filter(w => !w.signed).length"></span> awaiting the Canteen sign-off</div>
                                    </div>
                                </div>
                                <div class="flex flex-col px-5 pb-4 pt-1">
                                    <template x-for="w in exitQueue" :key="w.student_id">
                                        <div class="flex items-center gap-3 border-b border-[#fef3c7] py-3 last:border-0">
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold text-slate-900" x-text="w.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-500" x-text="w.level_label + ' · ' + w.exit_type + ' · ' + (w.effective || '')"></div>
                                            </div>
                                            <div class="flex flex-none items-center gap-2">
                                                <div class="text-right">
                                                    <div class="text-[12.5px] font-bold" :style="w.outstanding > 0 ? 'color:#b91c1c' : 'color:#15803d'" x-text="w.balance_label"></div>
                                                    <div class="text-[10px] font-bold uppercase" :style="'color:' + w.state_fg" x-text="w.state_label"></div>
                                                </div>
                                                <button @click="screen = 'clearance'; drawerId = w.student_id" class="h-8 rounded-lg border border-[#fdba74] bg-white px-3 text-[11.5px] font-semibold text-[#c2410c] cursor-pointer">Review</button>
                                            </div>
                                        </div>
                                    </template>
                                    <div x-show="!exitQueue.length" x-cloak class="py-8 text-center text-xs text-[#a16207]">No withdrawal tasks routed to the Canteen.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 rounded-xl border border-slate-200 bg-white px-5 py-4 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex items-center gap-2">
                            <iconify-icon icon="solar:info-circle-bold" width="16" class="text-slate-400"></iconify-icon>
                            <span class="text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Counter policy</span>
                        </div>
                        <span class="text-[12.5px] text-slate-600 dark:text-slate-300">Credit limit <b x-text="policy.credit_limit_label"></b></span>
                        <span class="text-[12.5px] text-slate-600 dark:text-slate-300">Sign-off requires zero balance <b x-text="policy.require_zero_balance ? 'Yes' : 'No — advisory'"></b></span>
                        <span class="flex-1"></span>
                        {{-- Says out loud that this is the school's own rule. --}}
                        <span class="rounded-full bg-[#eff6ff] px-3 py-1 text-[11px] font-semibold text-[#0d4c8f]">MMSC institutional clearance</span>
                    </div>
                </div>

                {{-- ============ CHARGE ACCOUNTS ============ --}}
                <div x-show="screen === 'accounts'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex h-8.5 min-w-60 max-w-85 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search learner or student number.." class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-200">
                        </div>
                        <template x-for="f in ['All', 'Balance Due', 'In Credit', 'Settled']" :key="f">
                            <button @click="accountFilter = f" :class="accountFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400"><span x-text="accountRows.length"></span> accounts</span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-235 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Level</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Account</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Charges</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Paid / Loaded</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Balance</th>
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Standing</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="l in accountRows" :key="l.id">
                                        <tr class="cursor-pointer border-t border-slate-100 hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-700/40" @click="drawerId = l.id">
                                            <td class="px-5 py-3">
                                                <div class="text-[12.5px] font-semibold text-[#0d4c8f]" x-text="l.name"></div>
                                                <div class="text-[11px] text-slate-400" x-text="l.student_no"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="l.level_label"></td>
                                            <td class="px-3 py-3 text-slate-500" x-text="l.account_type_label"></td>
                                            <td class="px-3 py-3 text-right text-slate-700 dark:text-slate-200" x-text="l.total_charges_label"></td>
                                            <td class="px-3 py-3 text-right text-slate-700 dark:text-slate-200" x-text="l.total_settled_label"></td>
                                            <td class="px-3 py-3 text-right font-bold">
                                                {{-- Owed and credit are never the same figure in the
                                                     same colour. Credit is money the school holds. --}}
                                                <template x-if="l.outstanding > 0">
                                                    <span style="color:#b91c1c" x-text="l.outstanding_label"></span>
                                                </template>
                                                <template x-if="l.outstanding === 0 && l.credit > 0">
                                                    <span style="color:#0d4c8f" x-text="l.credit_label + ' credit'"></span>
                                                </template>
                                                <template x-if="l.outstanding === 0 && l.credit === 0">
                                                    <span style="color:#15803d">₱0</span>
                                                </template>
                                            </td>
                                            <td class="px-5 py-3">
                                                <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + l.clearance.bg + ';color:' + l.clearance.fg" x-text="l.clearance.label"></span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <div x-show="!accountRows.length" x-cloak class="px-5 py-12 text-center text-xs text-slate-400">
                                No canteen accounts match this view. An account is opened the first time a learner buys something.
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ============ POST TRANSACTION ============ --}}
                <div x-show="screen === 'post'" x-cloak class="grid grid-cols-1 items-start gap-4 xl:grid-cols-[420px_1fr]">
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Post a transaction</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Charges, payments, top-ups and refunds</div>
                        </div>
                        <div class="flex flex-col gap-3.5 p-5">
                            <div class="relative" @click.outside="postDropdownOpen = false">
                                <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Learner</label>
                                <input
                                    :value="postDropdownOpen ? postQuery : (postTarget ? postTarget.name + ' · ' + postTarget.level_label : '')"
                                    @input="postQuery = $event.target.value"
                                    @focus="postDropdownOpen = true; postQuery = ''"
                                    placeholder="Search name or student number.."
                                    class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <div x-show="postDropdownOpen" x-cloak class="absolute left-0 right-0 top-[68px] z-40 max-h-60 overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-800">
                                    <template x-for="o in postStudentOptions" :key="o.id">
                                        <button @click="pickPostStudent(o.id)" class="flex w-full flex-col border-none bg-transparent px-3 py-2 text-left hover:bg-slate-50 dark:hover:bg-slate-700">
                                            <span class="text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="o.name"></span>
                                            <span class="text-[11px] text-slate-400" x-text="o.student_no + ' · ' + o.level_label"></span>
                                        </button>
                                    </template>
                                    <div x-show="!postStudentOptions.length" x-cloak class="px-3 py-3 text-center text-[11.5px] text-slate-400">No learner matches.</div>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Transaction type</label>
                                <div class="flex flex-wrap gap-1.5">
                                    {{-- `adjustment` is deliberately not offered. It is
                                         written only when Accounting approves a request. --}}
                                    <template x-for="(label, key) in options.kinds" :key="key">
                                        <button @click="postForm.kind = key" :class="postForm.kind === key ? 'border-[#0d4c8f] bg-[#eff6ff] text-[#0d4c8f]' : 'border-slate-200 bg-white text-slate-600 dark:bg-slate-800 dark:text-slate-300'" class="rounded-full border px-3 py-1.5 text-[11.5px] font-semibold" x-text="label"></button>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Particular</label>
                                <input x-model="postForm.particular" maxlength="180" placeholder="e.g. Meal Set A + drink"
                                       class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="min-w-0">
                                    <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Amount (₱)</label>
                                    <input x-model="postForm.amount" type="number" min="1"
                                           class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                </div>
                                <div class="min-w-0" x-show="postNeedsMode" x-cloak>
                                    <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Payment mode</label>
                                    <select x-model="postForm.payment_mode" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        <template x-for="(label, key) in options.payment_modes" :key="key">
                                            <option :value="key" x-text="label"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>

                            <template x-if="postTarget && postTarget.pending_requests > 0">
                                <div class="rounded-[9px] border border-[#fde68a] bg-[#fffbeb] px-3.5 py-3 text-[11.5px] text-[#a16207]">
                                    This account has a correction or waiver awaiting Accounting. Nothing further can be posted
                                    against it until that is decided — otherwise the balance under dispute moves before anybody rules on it.
                                </div>
                            </template>

                            <button @click="postTransaction()" :disabled="!postReady || busy"
                                    :class="postReady ? 'bg-[#0d4c8f] text-white' : 'bg-slate-100 text-slate-300 cursor-not-allowed'"
                                    class="flex h-10 items-center justify-center gap-2 rounded-lg border-none text-[13px] font-semibold">
                                <iconify-icon icon="solar:add-circle-bold" width="16"></iconify-icon>Post transaction
                            </button>
                        </div>
                    </div>

                    {{-- Selected learner's account --}}
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Current canteen account</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="postTarget ? postTarget.name + ' · ' + postTarget.student_no : 'Select a learner'"></div>
                        </div>
                        <template x-if="postTarget">
                            <div class="flex flex-col gap-4 p-5">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="rounded-full px-3 py-1.5 text-[11.5px] font-bold" :style="'background:' + postTarget.clearance.bg + ';color:' + postTarget.clearance.fg" x-text="postTarget.clearance.label"></span>
                                    <span class="rounded-full bg-slate-100 px-3 py-1.5 text-[11.5px] font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-300" x-text="postTarget.account_type_label"></span>
                                    <span class="flex-1"></span>
                                    <button @click="openAccountForm(postTarget)" class="h-8 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Account settings</button>
                                </div>

                                <div class="grid grid-cols-3 gap-3">
                                    <div class="rounded-[9px] border border-slate-200 px-3 py-2.5 dark:border-slate-700">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Total charges</div>
                                        <div class="mt-0.5 text-[16px] font-bold text-slate-900 dark:text-white" x-text="postTarget.total_charges_label"></div>
                                    </div>
                                    <div class="rounded-[9px] border border-slate-200 px-3 py-2.5 dark:border-slate-700">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Paid / loaded</div>
                                        <div class="mt-0.5 text-[16px] font-bold text-[#15803d]" x-text="postTarget.total_settled_label"></div>
                                    </div>
                                    <div class="rounded-[9px] border border-slate-200 px-3 py-2.5 dark:border-slate-700">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400" x-text="postTarget.credit > 0 ? 'In credit' : 'Balance'"></div>
                                        <div class="mt-0.5 text-[16px] font-bold"
                                             :style="postTarget.outstanding > 0 ? 'color:#b91c1c' : (postTarget.credit > 0 ? 'color:#0d4c8f' : 'color:#15803d')"
                                             x-text="postTarget.outstanding > 0 ? postTarget.outstanding_label : (postTarget.credit > 0 ? postTarget.credit_label : '₱0')"></div>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-2 text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Recent transactions</div>
                                    <div class="nsb max-h-96 overflow-y-auto">
                                        <template x-for="t in postTarget.transactions.slice(0, 25)" :key="t.id">
                                            <div class="flex items-center gap-3 border-b border-slate-50 py-2.5 last:border-0 dark:border-slate-700" :class="t.voided ? 'opacity-50' : ''">
                                                <div class="min-w-0 flex-1">
                                                    <div class="truncate text-[12.5px] font-medium text-slate-700 dark:text-slate-200" :class="t.voided ? 'line-through' : ''" x-text="t.particular"></div>
                                                    <div class="text-[11px] text-slate-400"><span x-text="t.ticket_no"></span> · <span x-text="t.transacted_at"></span></div>
                                                    <div x-show="t.accounting_reference" x-cloak class="text-[10.5px] text-[#0d4c8f]" x-text="'Accounting ref ' + t.accounting_reference"></div>
                                                </div>
                                                <div class="flex flex-none items-center gap-2">
                                                    <span class="text-[12.5px] font-bold" :style="'color:' + t.kind_fg" x-text="t.display_amount"></span>
                                                    <template x-if="t.voidable">
                                                        <button @click="openConfirm('void', postTarget, { transactionId: t.id, ticket: t.ticket_no })" class="h-7 rounded-lg border border-[#fecaca] bg-white px-2 text-[10.5px] font-semibold text-[#b91c1c] cursor-pointer">Void</button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                        <div x-show="!postTarget.transactions.length" x-cloak class="py-8 text-center text-xs text-slate-400">Nothing posted against this learner yet.</div>
                                    </div>
                                </div>
                            </div>
                        </template>
                        <div x-show="!postTarget" x-cloak class="px-5 py-16 text-center text-xs text-slate-400">Search for a learner to see their account.</div>
                    </div>
                </div>

                {{-- ============ CANTEEN CLEARANCE ============ --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex h-8.5 min-w-60 max-w-85 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search name or student number.." class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-200">
                        </div>
                        <template x-for="f in ['All', 'Pending', 'Balance Due', 'On Hold', 'Cleared']" :key="f">
                            <button @click="clearanceFilter = f" :class="clearanceFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400"><span x-text="clearanceRows.length"></span> learners</span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-225 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Level</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Balance</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Canteen standing</th>
                                        <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="l in clearanceRows" :key="l.id">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <button @click="drawerId = l.id" class="border-none bg-transparent p-0 text-left cursor-pointer">
                                                    <div class="text-[12.5px] font-semibold text-[#0d4c8f]" x-text="l.name"></div>
                                                    <div class="text-[11px] text-slate-400" x-text="l.student_no"></div>
                                                </button>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="l.level_label"></td>
                                            <td class="px-3 py-3 text-right font-bold" :style="l.outstanding > 0 ? 'color:#b91c1c' : 'color:#94a3b8'" x-text="l.outstanding > 0 ? l.outstanding_label : '₱0'"></td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + l.clearance.bg + ';color:' + l.clearance.fg" x-text="l.clearance.label"></span>
                                                <div x-show="l.clearance.reason" x-cloak class="mt-1 max-w-80 truncate text-[11px] text-slate-400" :title="l.clearance.reason" x-text="l.clearance.reason"></div>
                                            </td>
                                            <td class="px-5 py-3">
                                                <div class="flex justify-end gap-1.5">
                                                    <template x-if="l.clearance.state !== 'cleared' && l.clearance.can_clear">
                                                        <button @click="openConfirm('clear', l)" class="h-8 rounded-lg border-none bg-[#15803d] px-3 text-[11.5px] font-semibold text-white cursor-pointer">Sign off</button>
                                                    </template>
                                                    {{-- No Force Clear. The road past a balance is a
                                                         waiver Accounting decides. --}}
                                                    <template x-if="l.clearance.state !== 'cleared' && !l.clearance.can_clear && l.outstanding > 0">
                                                        <button @click="openAdjustment(l, 'waiver')" class="h-8 rounded-lg border border-[#fed7aa] bg-[#fff7ed] px-3 text-[11.5px] font-semibold text-[#c2410c] cursor-pointer">Request waiver</button>
                                                    </template>
                                                    <template x-if="l.clearance.state === 'cleared'">
                                                        <button @click="openConfirm('revert', l)" class="h-8 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-slate-500 cursor-pointer dark:bg-slate-800">Withdraw</button>
                                                    </template>
                                                    <button @click="drawerId = l.id" class="h-8 rounded-lg border border-slate-200 bg-white px-2.5 text-[11.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Open</button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <div x-show="!clearanceRows.length" x-cloak class="px-5 py-12 text-center text-xs text-slate-400">No learners match this view.</div>
                        </div>
                    </div>
                </div>

                {{-- ============ SETTINGS ============ --}}
                <div x-show="screen === 'settings'" x-cloak class="max-w-2xl">
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Canteen account</div>
                        </div>
                        <div class="flex flex-col gap-3 p-5 text-[12.5px]">
                            <div class="flex justify-between"><span class="text-slate-400">Name</span><span class="font-medium text-slate-700 dark:text-slate-200" x-text="profile.name"></span></div>
                            <div class="flex justify-between"><span class="text-slate-400">Email</span><span class="font-medium text-slate-700 dark:text-slate-200" x-text="profile.email"></span></div>
                            <div class="flex justify-between"><span class="text-slate-400">School year</span><span class="font-medium text-slate-700 dark:text-slate-200" x-text="_data.academic_year"></span></div>
                            <div class="mt-2 rounded-[9px] border border-slate-200 bg-[#f8fafc] px-3.5 py-3 text-[11.5px] leading-relaxed text-slate-500 dark:border-slate-700 dark:bg-slate-900">
                                Counter rules and the clearance strictness switch are school policy and live in the system
                                configuration rather than on this screen. Canteen Clearance is an MMSC institutional
                                requirement — DepEd's canteen orders govern canteen operations and financial
                                accountability, not exit clearance.
                            </div>
                        </div>
                    </div>
                </div>
                <div x-show="screen === 'settings'" x-cloak class="mt-5 max-w-260">
                    <x-account-security heading="My Account" />
                </div>
            </main>
        </div>

        {{-- ============ LEARNER DRAWER ============ --}}
        <template x-if="drawer">
            <div class="fixed inset-0 z-80 flex justify-end bg-slate-900/40" @click.self="drawerId = null">
                <div class="nsb flex h-full w-full max-w-2xl flex-col overflow-y-auto bg-white dark:bg-slate-900">
                    <div class="flex flex-none items-start gap-3 border-b border-slate-100 px-6 py-5 dark:border-slate-800">
                        <div class="flex h-11 w-11 flex-none items-center justify-center rounded-full bg-[#eff6ff] text-[13px] font-bold text-[#0d4c8f]" x-text="drawer.initials"></div>
                        <div class="min-w-0 flex-1">
                            <div class="text-[15px] font-bold text-slate-900 dark:text-white" x-text="drawer.name"></div>
                            <div class="text-[11.5px] text-slate-400" x-text="drawer.student_no + ' · ' + drawer.level_label + ' · ' + drawer.account_type_label"></div>
                        </div>
                        <button @click="drawerId = null" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-slate-100 text-slate-500 cursor-pointer dark:bg-slate-800">
                            <iconify-icon icon="solar:close-circle-linear" width="18"></iconify-icon>
                        </button>
                    </div>

                    <div class="flex flex-col gap-5 p-6">
                        <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                            <div class="mb-3 flex items-center justify-between">
                                <span class="text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Canteen standing</span>
                                <span class="rounded-full px-3 py-1 text-[11.5px] font-bold" :style="'background:' + drawer.clearance.bg + ';color:' + drawer.clearance.fg" x-text="drawer.clearance.label"></span>
                            </div>
                            <div x-show="drawer.clearance.reason" x-cloak class="text-[12px] text-slate-500" x-text="drawer.clearance.reason"></div>
                            <div x-show="drawer.clearance.cleared_by" x-cloak class="mt-1 text-[11.5px] text-slate-400">
                                Cleared by <span x-text="drawer.clearance.cleared_by"></span> on <span x-text="drawer.clearance.cleared_at"></span>
                                · ref <span x-text="drawer.clearance.reference"></span>
                            </div>

                            <div class="mt-3 grid grid-cols-3 gap-3">
                                <div class="rounded-[9px] bg-[#f8fafc] px-3 py-2.5 dark:bg-slate-800">
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Charges</div>
                                    <div class="mt-0.5 text-[15px] font-bold text-slate-900 dark:text-white" x-text="drawer.total_charges_label"></div>
                                </div>
                                <div class="rounded-[9px] bg-[#f8fafc] px-3 py-2.5 dark:bg-slate-800">
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Paid / loaded</div>
                                    <div class="mt-0.5 text-[15px] font-bold text-[#15803d]" x-text="drawer.total_settled_label"></div>
                                </div>
                                <div class="rounded-[9px] bg-[#f8fafc] px-3 py-2.5 dark:bg-slate-800">
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400" x-text="drawer.credit > 0 ? 'In credit' : 'Outstanding'"></div>
                                    <div class="mt-0.5 text-[15px] font-bold"
                                         :style="drawer.outstanding > 0 ? 'color:#b91c1c' : (drawer.credit > 0 ? 'color:#0d4c8f' : 'color:#15803d')"
                                         x-text="drawer.outstanding > 0 ? drawer.outstanding_label : (drawer.credit > 0 ? drawer.credit_label : '₱0')"></div>
                                </div>
                            </div>

                            {{-- Prepaid credit stated in words, so nobody reads it
                                 as something the family owes. --}}
                            <div x-show="drawer.credit > 0" x-cloak class="mt-3 rounded-[9px] border border-[#bfdbfe] bg-[#eff6ff] px-3.5 py-2.5 text-[11.5px] text-[#0d4c8f]">
                                This account is in credit. The school is holding <b x-text="drawer.credit_label"></b> for the
                                family — it is not a balance owed, and it does not hold the clearance.
                            </div>
                        </div>

                        {{-- Outstanding items --}}
                        <div x-show="drawer.clearance.obligations.length" x-cloak>
                            <div class="mb-2 text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Why this learner is held</div>
                            <div class="flex flex-col gap-2">
                                <template x-for="o in drawer.clearance.obligations" :key="o.type + '-' + o.id">
                                    <div class="rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-3">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="text-[12.5px] font-semibold text-[#b91c1c]" x-text="o.label"></div>
                                                <div class="mt-0.5 text-[11.5px] text-slate-600" x-text="o.reason"></div>
                                            </div>
                                            <div class="flex-none text-right text-[13px] font-bold text-[#b91c1c]" x-text="'₱' + Number(o.amount).toLocaleString()"></div>
                                        </div>
                                        <template x-if="o.escalated">
                                            <div class="mt-2 flex items-center gap-1.5 rounded-[7px] bg-white px-2.5 py-1.5 text-[11px] text-slate-500">
                                                <iconify-icon icon="solar:wallet-money-bold" width="13" class="flex-none text-slate-400"></iconify-icon>
                                                With Accounting as <b class="mx-1" x-text="o.charge_reference"></b> — clears itself once the payment is recorded.
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Adjustment requests --}}
                        <div x-show="allRequests.filter(r => r.student_id === drawer.id).length" x-cloak>
                            <div class="mb-2 text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Requests to Accounting</div>
                            <div class="flex flex-col gap-2">
                                <template x-for="r in allRequests.filter(r => r.student_id === drawer.id)" :key="r.id">
                                    <div class="rounded-[10px] border border-slate-200 px-3.5 py-3 dark:border-slate-700">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200"><span x-text="r.reference"></span> · <span x-text="r.kind_label"></span> <span x-text="r.amount_label"></span></div>
                                                <div class="mt-0.5 text-[11.5px] text-slate-500" x-text="r.reason"></div>
                                                <div x-show="r.decision_note" x-cloak class="mt-1 text-[11px] text-slate-400" x-text="'Accounting: ' + r.decision_note"></div>
                                                <div x-show="r.authority" x-cloak class="mt-0.5 text-[11px] text-slate-400" x-text="'Authorised by ' + r.authority"></div>
                                            </div>
                                            <span class="flex-none rounded-full px-2.5 py-1 text-[10.5px] font-bold" :style="'background:' + r.status_bg + ';color:' + r.status_fg" x-text="r.status_label"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- All seven offices --}}
                        <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                            <div class="mb-1 text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">The seven clearance offices</div>
                            <div class="mb-3 text-[11px] text-slate-400">Yours is one of them. Signing off says only that there is no unresolved canteen liability.</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="(label, key) in offices" :key="key">
                                    <span class="rounded-full border px-2.5 py-1 text-[11px] font-semibold"
                                          :class="key === 'canteen' ? 'border-[#0d4c8f] bg-[#eff6ff] text-[#0d4c8f]' : 'border-slate-200 text-slate-400'"
                                          x-text="label"></span>
                                </template>
                            </div>
                        </div>

                        {{-- Actions --}}
                        <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                            <template x-if="drawer.clearance.state !== 'cleared' && drawer.clearance.can_clear">
                                <button @click="openConfirm('clear', drawer)" class="h-9.5 rounded-lg border-none bg-[#15803d] px-4 text-[12.5px] font-semibold text-white cursor-pointer">Sign Off Canteen Clearance</button>
                            </template>
                            <template x-if="drawer.outstanding > 0 && !drawer.clearance.awaiting_accounting">
                                <button @click="escalate(drawer)" :disabled="busy" class="h-9.5 rounded-lg border border-[#bfdbfe] bg-[#eff6ff] px-4 text-[12.5px] font-semibold text-[#0d4c8f] cursor-pointer">Escalate to Accounting</button>
                            </template>
                            <template x-if="drawer.outstanding > 0">
                                <button @click="openAdjustment(drawer, 'waiver')" class="h-9.5 rounded-lg border border-[#fed7aa] bg-[#fff7ed] px-4 text-[12.5px] font-semibold text-[#c2410c] cursor-pointer">Request waiver</button>
                            </template>
                            <button @click="openAdjustment(drawer, 'correction')" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Request correction</button>
                            <template x-if="drawer.clearance.state === 'cleared'">
                                <button @click="openConfirm('revert', drawer)" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Withdraw sign-off</button>
                            </template>
                            <template x-if="drawer.clearance.state !== 'canteen_hold'">
                                <button @click="openConfirm('hold', drawer)" class="h-9.5 rounded-lg border border-[#fecaca] bg-white px-4 text-[12.5px] font-semibold text-[#b91c1c] cursor-pointer dark:bg-slate-800">Place hold</button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- ============ ADJUSTMENT / WAIVER REQUEST ============ --}}
        <template x-if="adjOpen">
            <div class="fixed inset-0 z-90 flex items-center justify-center bg-slate-900/45 p-4" @click.self="adjOpen = false">
                <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <div class="text-[14px] font-bold text-slate-900 dark:text-white" x-text="adjForm.kind === 'waiver' ? 'Request a waiver' : 'Request a correction'"></div>
                        <div class="text-[11.5px] text-slate-400">Accounting decides — the Canteen cannot adjust its own tape</div>
                    </div>
                    <div class="flex flex-col gap-3.5 p-5">
                        <div class="rounded-[9px] border border-[#bfdbfe] bg-[#eff6ff] px-3.5 py-3 text-[11.5px] leading-relaxed text-[#1e3a5f]"
                             x-text="adjForm.kind === 'waiver'
                                 ? 'A waiver writes off money the school has decided not to collect. Accounting records who authorised it, because that is above the Cashier\'s own authority.'
                                 : 'A correction fixes a transaction posted wrongly. Approving it writes a single adjustment onto the canteen tape, so the fix is visible where the mistake is.'"></div>

                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Amount (₱)</label>
                            <input x-model="adjForm.amount" type="number" min="1"
                                   class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        </div>

                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Reason (at least 10 characters)</label>
                            <div class="mb-2 flex flex-wrap gap-1.5">
                                <template x-for="r in (adjForm.kind === 'waiver' ? options.waiver_reasons : options.adjustment_reasons)" :key="r">
                                    <button @click="adjForm.reason = r" :class="adjForm.reason === r ? 'border-[#0d4c8f] bg-[#eff6ff] text-[#0d4c8f]' : 'border-slate-200 text-slate-500'" class="rounded-full border bg-white px-2.5 py-1 text-[11px] font-medium dark:bg-slate-800" x-text="r"></button>
                                </template>
                            </div>
                            <textarea x-model="adjForm.reason" rows="3" maxlength="400" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                        </div>

                        <div x-show="formError" x-cloak class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="adjOpen = false" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="submitAdjustment()" :disabled="!adjReady || busy"
                                :class="adjReady ? 'bg-[#0d4c8f] text-white' : 'bg-slate-100 text-slate-300 cursor-not-allowed'"
                                class="h-9.5 rounded-lg border-none px-4 text-[12.5px] font-semibold">Send to Accounting</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- ============ ACCOUNT SETTINGS ============ --}}
        <template x-if="acctOpen">
            <div class="fixed inset-0 z-90 flex items-center justify-center bg-slate-900/45 p-4" @click.self="acctOpen = false">
                <div class="w-full max-w-md overflow-hidden rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <div class="text-[14px] font-bold text-slate-900 dark:text-white">Canteen account settings</div>
                    </div>
                    <div class="flex flex-col gap-3.5 p-5">
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Account type</label>
                            <div class="flex flex-col gap-1.5">
                                <template x-for="(label, key) in options.account_types" :key="key">
                                    <button @click="acctForm.type = key" :class="acctForm.type === key ? 'border-[#0d4c8f] bg-[#eff6ff] text-[#0d4c8f]' : 'border-slate-200 bg-white text-slate-600 dark:bg-slate-800'" class="rounded-[8px] border px-3 py-2 text-left text-[12px] font-medium" x-text="label"></button>
                                </template>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Credit limit (₱)</label>
                            <input x-model="acctForm.credit_limit" type="number" min="0" :placeholder="policy.credit_limit_label"
                                   class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <p class="mt-1.5 text-[11px] text-slate-400">Blank falls back to the school default. This is a counter rule — it does not affect clearance.</p>
                        </div>
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Notes</label>
                            <input x-model="acctForm.notes" maxlength="180" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        </div>
                        <div x-show="formError" x-cloak class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="acctOpen = false" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="saveAccount()" :disabled="busy" class="h-9.5 rounded-lg border-none bg-[#0d4c8f] px-4 text-[12.5px] font-semibold text-white">Save</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- ============ CONFIRM ============ --}}
        <template x-if="confirm">
            <div class="fixed inset-0 z-90 flex items-center justify-center bg-slate-900/45 p-4" @click.self="confirm = null">
                <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <div class="flex h-10 w-10 flex-none items-center justify-center rounded-full"
                             :style="'background:' + (confirm.kind === 'clear' ? '#f0fdf4' : '#fef2f2')">
                            <iconify-icon :icon="confirm.kind === 'clear' ? 'solar:verified-check-bold' : 'solar:undo-left-round-bold'" width="19"
                                          :style="'color:' + (confirm.kind === 'clear' ? '#15803d' : '#b91c1c')"></iconify-icon>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-[14px] font-bold text-slate-900 dark:text-white"
                                 x-text="{ clear: 'Confirm Canteen Clearance', hold: 'Place a Canteen hold', revert: 'Withdraw the Canteen decision', void: 'Void this ticket' }[confirm.kind]"></div>
                            <div class="text-[11px] text-slate-400"><span x-text="confirm.learner.name"></span> · <span x-text="confirm.learner.student_no"></span></div>
                        </div>
                    </div>
                    <div class="flex flex-col gap-3.5 p-5">
                        <template x-if="confirm.kind === 'clear'">
                            <div class="rounded-[9px] bg-[#f8fafc] px-3.5 py-3 dark:bg-slate-800">
                                <div class="flex justify-between text-[12.5px]">
                                    <span class="text-slate-500">Current balance</span>
                                    <b class="text-slate-900 dark:text-white" x-text="confirm.learner.outstanding > 0 ? confirm.learner.outstanding_label : '₱0.00'"></b>
                                </div>
                                <p class="mt-2.5 text-[12px] leading-relaxed text-slate-500">
                                    I confirm this learner's canteen account has no outstanding balance or unresolved canteen
                                    liability. This is one of the offices required — the learner is not cleared overall until
                                    the rest have signed.
                                </p>
                            </div>
                        </template>

                        <template x-if="confirm.kind !== 'clear'">
                            <div>
                                <p class="mb-2.5 text-[12px] leading-relaxed text-slate-500"
                                   x-text="{
                                       hold: 'The reason is shown to other offices and to the family, so name something they can act on.',
                                       revert: 'An exit clearance may already have moved on the strength of this. Say why you are withdrawing it.',
                                       void: 'The ticket row is kept — a cancelled ticket is still evidence one was issued.'
                                   }[confirm.kind]"></p>
                                <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Reason</label>
                                <textarea x-model="confirmReason" rows="3" maxlength="200" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                            </div>
                        </template>

                        <div x-show="formError" x-cloak class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="confirm = null" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="commitConfirm()" :disabled="!confirmReady || busy"
                                :class="confirmReady ? (confirm.kind === 'clear' ? 'bg-[#15803d] text-white' : 'bg-[#b91c1c] text-white') : 'bg-slate-100 text-slate-300 cursor-not-allowed'"
                                class="h-9.5 rounded-lg border-none px-4 text-[12.5px] font-semibold"
                                x-text="{ clear: 'Confirm clearance', hold: 'Place hold', revert: 'Withdraw', void: 'Void ticket' }[confirm.kind]"></button>
                    </div>
                </div>
            </div>
        </template>

        {{-- TOAST --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 z-[500] -translate-x-1/2 rounded-[10px] px-4.5 py-3 text-[12.5px] font-medium text-white shadow-lg"
             :class="toastError ? 'bg-[#b91c1c]' : 'bg-slate-800'" x-text="toast"></div>
    </div>
</x-layout>
