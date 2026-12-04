@php
/*
 | Library Portal.
 |
 | Wired to real data through App\Support\LibraryPortalPresenter.
 |
 | The rule this screen holds to, everywhere: **the Library manages materials,
 | Accounting manages money.** There is no "Settle fine" button anywhere in
 | here. A monetary accountability shows its Accounting status read-only and
 | says who the librarian is waiting on; the clearance clears itself the moment
 | the Cashier records the payment.
 |
 | There is deliberately no "clear all eligible" control, following the
 | precedent the Guidance Portal set.
 */
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:widget-5-bold', 'label' => 'Dashboard'],
    ]],
    ['title' => 'Circulation', 'items' => [
        ['tab' => 'loans', 'icon' => 'solar:book-2-bold', 'label' => 'Circulation Records'],
        ['tab' => 'desk', 'icon' => 'solar:card-recive-bold', 'label' => 'Circulation Desk'],
    ]],
    ['title' => 'Sign-off', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:verified-check-bold', 'label' => 'Library Clearance'],
    ]],
    ['title' => 'Requests', 'items' => [
        ['tab' => 'document-requests', 'icon' => 'solar:document-text-bold', 'label' => 'Document Requests'],
    ]],
];
@endphp
<x-layout title="Library — myMMSC" body-class="font-poppins">
    <x-slot:head>
    </x-slot:head>

    <script>
        function libraryPortalData() {
            // Reactive property below, not read from this const directly — a
            // background sync reassigns it, and only a tracked property
            // re-renders when that happens.
            const PORTAL = @json($portal);

            const R = {
                sync: '{{ route('library.sync') }}',
                loans: '{{ route('library.loans.issue') }}',
                loan: (id) => '{{ url('library/loans') }}/' + id,
                materials: '{{ route('library.materials.store') }}',
                accountability: (id) => '{{ url('library/accountabilities') }}/' + id,
                learner: (id) => '{{ url('library/learners') }}/' + id,
            };

            const TONES = {
                danger: { bg: '#fef2f2', border: '#fecaca', fg: '#b91c1c', icon: 'solar:danger-triangle-bold' },
                warn: { bg: '#fffbeb', border: '#fde68a', fg: '#a16207', icon: 'solar:hourglass-line-bold' },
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

                loanFilter: 'All',
                clearanceFilter: 'All',

                // What the librarian is typing. Kept apart from `_data` so a
                // background refetch never wipes a half-written form.
                drawerId: null,
                deskSid: null,
                deskQuery: '',
                deskDropdownOpen: false,
                deskMaterialId: null,
                deskMaterialQuery: '',
                deskMaterialOpen: false,
                declare: null,
                declareForm: { details: '', assessed_amount: '' },
                resolveId: null,
                resolveForm: { reason: '', restore_material: false },
                matOpen: false,
                matForm: { accession_no: '', title: '', author: '', category: '', replacement_value: '' },
                confirm: null,
                confirmReason: '',
                confirmOverride: '',
                confirmRef: '',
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
                        loans: this.stats.overdue,
                        clearance: this.stats.pending_clearance,
                        'document-requests': this.documentRequestsBadge,
                    };
                },

                init() {
                    window.addEventListener('document-request-badge-updated', event => { this.documentRequestsBadge = event.detail.count; });
                    if (this.learners.length) this.deskSid = this.learners[0].id;
                    if (!window.MMSCRealtime) return;
                    const sync = window.MMSCRealtime.sync;
                    window.MMSCRealtime.onSync('library.workspace');
                    ['library:circulation', 'library:clearance', 'library:document-requests']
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
                get materials() { return this._data.materials; },
                get exitQueue() { return this._data.exit_queue; },
                get priority() { return this._data.priority.map(p => ({ ...p, ...TONES[p.tone] })); },
                get portalNotifications() {
                    return [
                        { key: 'overdue', title: 'Overdue library loans', detail: 'Follow up on materials past their due date.', count: this.stats.overdue, screen: 'loans', icon: 'solar:book-bookmark-linear' },
                        { key: 'clearance', title: 'Clearance reviews pending', detail: 'Learners still awaiting a library sign-off.', count: this.stats.pending_clearance, screen: 'clearance', icon: 'solar:shield-warning-linear' },
                        { key: 'exit', title: 'Learner exit tasks', detail: 'Review library items for departing learners.', count: this.exitQueue.length, screen: 'clearance', icon: 'solar:logout-2-linear' },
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
                        || (l.lrn || '').toLowerCase().includes(q)
                        || (l.level_label || '').toLowerCase().includes(q);
                },

                get statCards() {
                    const s = this.stats;
                    return [
                        { label: 'Currently borrowed', value: s.currently_borrowed, sub: 'Out with learners', icon: 'solar:book-2-bold', bg: '#eff6ff', fg: '#0d4c8f' },
                        { label: 'Overdue', value: s.overdue, sub: 'Past the due date', icon: 'solar:danger-triangle-bold', bg: '#fef2f2', fg: '#b91c1c' },
                        { label: 'Lost / damaged', value: s.lost_damaged, sub: 'Unresolved materials', icon: 'solar:bookmark-square-minimalistic-bold', bg: '#fff7ed', fg: '#c2410c' },
                        { label: 'Open accountabilities', value: s.outstanding_accountabilities, sub: s.awaiting_accounting + ' awaiting Accounting', icon: 'solar:clipboard-list-bold', bg: '#fdf4ff', fg: '#a21caf' },
                        { label: 'Pending year clearance', value: s.pending_clearance, sub: 'Year-end sign-off, separate from document requests', icon: 'solar:hourglass-line-bold', bg: '#fffbeb', fg: '#a16207' },
                        { label: 'Cleared', value: s.cleared, sub: 'Signed off this school year', icon: 'solar:verified-check-bold', bg: '#f0fdf4', fg: '#15803d' },
                    ];
                },

                get loanRows() {
                    const q = this.query.trim().toLowerCase();
                    return this._data.loans.filter(l => {
                        if (q && !(
                            (l.student_name || '').toLowerCase().includes(q)
                            || (l.student_no || '').toLowerCase().includes(q)
                            || (l.title || '').toLowerCase().includes(q)
                            || (l.accession_no || '').toLowerCase().includes(q)
                        )) return false;
                        if (this.loanFilter === 'All') return true;
                        if (this.loanFilter === 'Borrowed') return l.state === 'borrowed';
                        if (this.loanFilter === 'Overdue') return l.state === 'overdue';
                        if (this.loanFilter === 'Returned') return l.state === 'returned';
                        return l.state === 'lost' || l.state === 'damaged';
                    });
                },
                get loanCountLabel() { return this.loanRows.length + ' of ' + this._data.loans.length + ' records'; },

                get clearanceRows() {
                    return this.learners.filter(l => {
                        if (!this.matches(l)) return false;
                        if (this.clearanceFilter === 'All') return true;
                        if (this.clearanceFilter === 'Cleared') return l.clearance.state === 'cleared';
                        if (this.clearanceFilter === 'Requirement Due') return l.clearance.state === 'requirement_due';
                        if (this.clearanceFilter === 'On Hold') return l.clearance.state === 'library_hold';
                        return l.clearance.state === 'pending_review';
                    });
                },

                get pageTitle() {
                    return {
                        dashboard: 'Library Dashboard', loans: 'Circulation Records',
                        desk: 'Circulation Desk', clearance: 'Library Clearance',
                        settings: 'Profile',
                    }[this.screen] || 'Library Dashboard';
                },
                get pageSubtitle() {
                    return {
                        dashboard: 'Circulation, accountabilities and clearance for S.Y. ' + this._data.academic_year,
                        loans: 'Every loan, return and declaration on file',
                        desk: 'Issue a copy and review a learner\'s library standing',
                        clearance: 'Your office is one of ' + Object.keys(this.offices).length + ' required before a learner is cleared',
                        settings: 'Library account details',
                    }[this.screen] || '';
                },

                /* ---------------- desk ---------------- */

                get deskTarget() { return this.deskSid ? this.find(this.deskSid) : null; },
                get deskStudentOptions() {
                    const q = (this.deskQuery || '').trim().toLowerCase();
                    return this.learners
                        .filter(l => !q || l.name.toLowerCase().includes(q) || (l.student_no || '').toLowerCase().includes(q))
                        .slice(0, 30);
                },
                pickDeskStudent(id) { this.deskSid = id; this.deskQuery = ''; this.deskDropdownOpen = false; },
                get deskMaterialOptions() {
                    const q = (this.deskMaterialQuery || '').trim().toLowerCase();
                    return this.materials
                        .filter(m => m.lendable)
                        .filter(m => !q || m.title.toLowerCase().includes(q) || m.accession_no.toLowerCase().includes(q))
                        .slice(0, 30);
                },
                get deskMaterial() { return this.materials.find(m => m.id === this.deskMaterialId) || null; },
                pickDeskMaterial(id) { this.deskMaterialId = id; this.deskMaterialQuery = ''; this.deskMaterialOpen = false; },
                get deskCanIssue() { return !!(this.deskTarget && this.deskMaterialId && this.deskTarget.can_borrow); },

                /* ---------------- writes ---------------- */

                async post(path, body = {}, method = 'POST') {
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
                openPriority(p) {
                    this.screen = p.screen;
                    if (p.screen === 'loans') this.loanFilter = p.filter; else this.clearanceFilter = p.filter;
                },

                /* --- circulation --- */

                async issueLoan() {
                    if (!this.deskCanIssue) return;
                    const res = await this.post(R.loans, {
                        student_id: this.deskTarget.id,
                        library_material_id: this.deskMaterialId,
                    });
                    if (this.handle(res)) this.deskMaterialId = null;
                },
                async returnLoan(id) { this.handle(await this.post(R.loan(id) + '/return')); },

                openDeclare(loan, kind) {
                    const m = this.materials.find(x => x.accession_no === loan.accession_no);
                    this.declare = { loan, kind };
                    this.declareForm = {
                        details: '',
                        // Seeded from the catalog value. The server recomputes
                        // its own default and only trusts an explicit figure.
                        assessed_amount: (kind === 'lost' && m && m.replacement_value != null) ? String(m.replacement_value) : '',
                    };
                    this.formError = '';
                },
                get declareReady() {
                    if (!this.declare) return false;
                    return this.declare.kind === 'lost' || this.declareForm.details.trim().length > 0;
                },
                async commitDeclare() {
                    if (!this.declare || !this.declareReady) return;
                    const raw = String(this.declareForm.assessed_amount).trim();
                    const res = await this.post(R.loan(this.declare.loan.id) + '/' + this.declare.kind, {
                        details: this.declareForm.details || null,
                        assessed_amount: raw === '' ? null : parseInt(raw, 10),
                    });
                    if (this.handle(res)) this.declare = null;
                },

                /* --- accountabilities --- */

                openResolve(item) {
                    this.resolveId = item.id;
                    this.resolveForm = { reason: '', restore_material: false };
                    this.formError = '';
                },
                async commitResolve() {
                    const res = await this.post(R.accountability(this.resolveId) + '/resolve', this.resolveForm);
                    if (this.handle(res)) this.resolveId = null;
                },

                /* --- catalog --- */

                async saveMaterial() {
                    const raw = String(this.matForm.replacement_value).trim();
                    const res = await this.post(R.materials, {
                        ...this.matForm,
                        replacement_value: raw === '' ? null : parseInt(raw, 10),
                    });
                    if (this.handle(res, 'matOpen')) {
                        this.matForm = { accession_no: '', title: '', author: '', category: '', replacement_value: '' };
                    }
                },

                /* --- clearance --- */

                openConfirm(kind, learner) {
                    this.confirm = { kind, learner };
                    this.confirmReason = '';
                    this.confirmOverride = '';
                    this.confirmRef = '';
                    this.formError = '';
                },
                get confirmNeedsOverride() {
                    return !!(this.confirm && this.confirm.kind === 'force' && this.policy.require_override_reason);
                },
                get confirmReady() {
                    if (!this.confirm) return false;
                    if (this.confirm.kind === 'clear') return true;
                    if (this.confirm.kind === 'force') {
                        return this.confirmReason.trim().length >= 10
                            && (!this.confirmNeedsOverride || !!this.confirmOverride);
                    }
                    return this.confirmReason.trim().length >= 5;
                },
                async commitConfirm() {
                    if (!this.confirm || !this.confirmReady) return;
                    const id = this.confirm.learner.id;
                    const paths = { clear: '/clearance/clear', force: '/clearance/force', hold: '/clearance/hold', revert: '/clearance/revert' };
                    const bodies = {
                        clear: {},
                        force: { reason: this.confirmReason, override_reason: this.confirmOverride || null, authority_reference: this.confirmRef || null },
                        hold: { reason: this.confirmReason },
                        revert: { reason: this.confirmReason },
                    };
                    const res = await this.post(R.learner(id) + paths[this.confirm.kind], bodies[this.confirm.kind]);
                    if (this.handle(res)) this.confirm = null;
                },
            };
        }
    </script>

    <div data-portal-theme x-data="libraryPortalData()" @portal-learner-search="drawerId = $event.detail.id" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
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
                                <div class="text-[11px] text-slate-400" x-text="profile.email + ' · Library'"></div>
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
                    <x-document-office-inbox :url="route('library.document-requests')" topic="library:document-requests" department="library" />
                </div>

                {{-- ============ DASHBOARD ============ --}}
                <div x-show="screen === 'dashboard'" class="flex flex-col gap-4">
                    {{-- Recent staff-visible notices and this office's own
                         scoped slice of the school calendar — one shared
                         component, fetched on its own rather than blocking
                         this dashboard's own load. --}}
                    <x-staff-announcements-widget />

                    <div class="order-first grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        <template x-for="s in statCards" :key="s.label">
                            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-700 dark:bg-slate-800">
                                <div class="mb-3 flex items-center justify-between gap-2.5">
                                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg" :style="'background:' + s.bg">
                                        <iconify-icon :icon="s.icon" width="21" :style="'color:' + s.fg"></iconify-icon>
                                    </div>
                                    <h3 class="m-0 text-[27px] font-bold leading-none tracking-tight text-slate-900 dark:text-white" x-text="s.value"></h3>
                                </div>
                                <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-200" x-text="s.label"></p>
                                <p class="m-0 mt-0.5 text-[11.5px] text-slate-400" x-text="s.sub"></p>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                        {{-- Priority actions. Only real items — an empty list is
                             a legitimate answer, and the card says so. --}}
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Priority actions</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">What the Library needs to look at</div>
                            </div>
                            <div class="flex flex-col gap-2 p-4">
                                <template x-for="p in priority" :key="p.key">
                                    <div class="flex items-center gap-3 rounded-[10px] border px-3.5 py-3" :style="'background:' + p.bg + ';border-color:' + p.border">
                                        <iconify-icon :icon="p.icon" width="18" class="flex-none" :style="'color:' + p.fg"></iconify-icon>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold" :style="'color:' + p.fg" x-text="p.label"></div>
                                            <div class="text-[11px] text-slate-500" x-text="p.note"></div>
                                        </div>
                                        <button @click="openPriority(p)" class="h-8 flex-none rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-slate-600 cursor-pointer">Review</button>
                                    </div>
                                </template>
                                <div x-show="!priority.length" x-cloak class="flex flex-col items-center gap-1.5 py-8 text-center">
                                    <iconify-icon icon="solar:check-circle-bold" width="26" class="text-emerald-500"></iconify-icon>
                                    <div class="text-[12.5px] font-semibold text-slate-600 dark:text-slate-300">Nothing outstanding</div>
                                    <div class="text-[11.5px] text-slate-400">No overdue items, no open accountabilities.</div>
                                </div>
                            </div>
                        </div>

                        {{-- Exit clearance tasks --}}
                        <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-[#fff7ed]">
                            <div class="flex items-center gap-2.5 border-b border-[#fed7aa] px-5 py-4">
                                <iconify-icon icon="solar:forbidden-circle-bold" width="17" class="flex-none text-[#c2410c]"></iconify-icon>
                                <div class="min-w-0 flex-1">
                                    <div class="text-[13.5px] font-semibold text-[#9a3412]">Withdrawal &amp; Transfer-Out Tasks</div>
                                    <div class="mt-0.5 text-[11.5px] text-[#a16207]"><span x-text="exitQueue.filter(w => !w.signed).length"></span> awaiting the Library sign-off</div>
                                </div>
                            </div>
                            <div class="flex flex-col px-5 pb-4 pt-1">
                                <template x-for="w in exitQueue" :key="w.student_id">
                                    <div class="flex items-center gap-3 border-b border-[#fef3c7] py-3 last:border-0">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-900" x-text="w.name"></div>
                                            <div class="mt-0.25 text-[11px] text-slate-500" x-text="w.level_label + ' · ' + w.reason"></div>
                                            <div x-show="w.reason_line" x-cloak class="mt-0.5 text-[11px] text-[#b91c1c]" x-text="w.reason_line"></div>
                                        </div>
                                        <div class="flex flex-none items-center gap-2">
                                            <span class="rounded-full px-2.5 py-1 text-[10.5px] font-bold" :style="'background:' + w.state_bg + ';color:' + w.state_fg" x-text="w.state_label"></span>
                                            <button @click="screen = 'clearance'; drawerId = w.student_id" class="h-8 rounded-lg border border-[#fdba74] bg-white px-3 text-[11.5px] font-semibold text-[#c2410c] cursor-pointer">Review</button>
                                        </div>
                                    </div>
                                </template>
                                <div x-show="!exitQueue.length" x-cloak class="py-8 text-center text-xs text-[#a16207]">No withdrawal tasks routed to the Library.</div>
                            </div>
                        </div>
                    </div>

                    {{-- Circulation policy. Says out loud when no fine has been
                         adopted, rather than leaving a librarian to wonder why
                         a late return produced no charge. --}}
                    <div class="flex flex-wrap items-center gap-4 rounded-xl border border-slate-200 bg-white px-5 py-4 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex items-center gap-2">
                            <iconify-icon icon="solar:info-circle-bold" width="16" class="text-slate-400"></iconify-icon>
                            <span class="text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Circulation policy</span>
                        </div>
                        <span class="text-[12.5px] text-slate-600 dark:text-slate-300">Loan period <b x-text="policy.loan_period_days + ' days'"></b></span>
                        <span class="text-[12.5px] text-slate-600 dark:text-slate-300">Max titles <b x-text="policy.max_loans_per_learner ?? 'no limit'"></b></span>
                        <span class="text-[12.5px] text-slate-600 dark:text-slate-300">Overdue <b x-text="policy.overdue_fine_label"></b></span>
                        <span class="flex-1"></span>
                        <span class="rounded-full bg-[#eff6ff] px-3 py-1 text-[11px] font-semibold text-[#0d4c8f]">Assessments are settled at Accounting</span>
                    </div>
                </div>

                {{-- ============ CIRCULATION RECORDS ============ --}}
                <div x-show="screen === 'loans'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex h-8.5 min-w-60 max-w-85 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search learner, title, accession.." class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-200">
                        </div>
                        <template x-for="f in ['All', 'Borrowed', 'Overdue', 'Returned', 'Lost / Damaged']" :key="f">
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
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Status</th>
                                        <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="l in loanRows" :key="l.id">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white" x-text="l.accession_no"></td>
                                            <td class="px-3 py-3 text-slate-700 dark:text-slate-200" x-text="l.title"></td>
                                            <td class="px-3 py-3">
                                                <div class="text-slate-700 dark:text-slate-200" x-text="l.student_name"></div>
                                                <div class="text-[11px] text-slate-400" x-text="l.level_label"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="l.borrowed_at"></td>
                                            <td class="px-3 py-3" :style="l.state === 'overdue' ? 'color:#b91c1c;font-weight:600' : 'color:#64748b'">
                                                <span x-text="l.due_at"></span>
                                                <span x-show="l.state === 'overdue'" x-cloak class="text-[11px]" x-text="' · ' + l.days_late + 'd late'"></span>
                                            </td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + l.state_bg + ';color:' + l.state_fg" x-text="l.state_label"></span>
                                            </td>
                                            <td class="px-5 py-3">
                                                <div class="flex justify-end gap-1.5">
                                                    <template x-if="l.can_return">
                                                        <button @click="returnLoan(l.id)" :disabled="busy" class="h-8 rounded-lg border border-slate-200 bg-white px-2.5 text-[11.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Mark returned</button>
                                                    </template>
                                                    <template x-if="l.can_declare">
                                                        <button @click="openDeclare(l, 'lost')" class="h-8 rounded-lg border border-[#fecaca] bg-[#fef2f2] px-2.5 text-[11.5px] font-semibold text-[#b91c1c] cursor-pointer">Lost</button>
                                                    </template>
                                                    <template x-if="l.can_declare">
                                                        <button @click="openDeclare(l, 'damaged')" class="h-8 rounded-lg border border-[#fed7aa] bg-[#fff7ed] px-2.5 text-[11.5px] font-semibold text-[#c2410c] cursor-pointer">Damaged</button>
                                                    </template>
                                                    <template x-if="!l.can_return && !l.can_declare">
                                                        <span class="text-[11.5px] text-slate-300">—</span>
                                                    </template>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <div x-show="!loanRows.length" x-cloak class="px-5 py-10 text-center text-xs text-slate-400">No circulation records match this view.</div>
                        </div>
                    </div>
                </div>

                {{-- ============ CIRCULATION DESK ============ --}}
                <div x-show="screen === 'desk'" x-cloak class="grid grid-cols-1 gap-4 xl:grid-cols-[1fr_1.1fr]">
                    <div class="flex flex-col gap-4">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Issue a copy</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Due date is computed from the configured loan period</div>
                            </div>
                            <div class="flex flex-col gap-3.5 p-5">
                                <div class="relative" @click.outside="deskDropdownOpen = false">
                                    <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Learner</label>
                                    <input
                                        :value="deskDropdownOpen ? deskQuery : (deskTarget ? deskTarget.name + ' · ' + deskTarget.level_label : '')"
                                        @input="deskQuery = $event.target.value"
                                        @focus="deskDropdownOpen = true; deskQuery = ''"
                                        placeholder="Search name or student number.."
                                        class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                    <div x-show="deskDropdownOpen" x-cloak class="absolute left-0 right-0 top-[68px] z-40 max-h-60 overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-800">
                                        <template x-for="o in deskStudentOptions" :key="o.id">
                                            <button @click="pickDeskStudent(o.id)" class="flex w-full flex-col border-none bg-transparent px-3 py-2 text-left hover:bg-slate-50 dark:hover:bg-slate-700">
                                                <span class="text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="o.name"></span>
                                                <span class="text-[11px] text-slate-400" x-text="o.student_no + ' · ' + o.level_label"></span>
                                            </button>
                                        </template>
                                        <div x-show="!deskStudentOptions.length" x-cloak class="px-3 py-3 text-center text-[11.5px] text-slate-400">No learner matches.</div>
                                    </div>
                                </div>

                                <div class="relative" @click.outside="deskMaterialOpen = false">
                                    <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Material</label>
                                    <input
                                        :value="deskMaterialOpen ? deskMaterialQuery : (deskMaterial ? deskMaterial.title + ' · ' + deskMaterial.accession_no : '')"
                                        @input="deskMaterialQuery = $event.target.value"
                                        @focus="deskMaterialOpen = true; deskMaterialQuery = ''"
                                        placeholder="Search title or accession number.."
                                        class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                    <div x-show="deskMaterialOpen" x-cloak class="absolute left-0 right-0 top-[68px] z-40 max-h-60 overflow-y-auto rounded-lg border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-800">
                                        <template x-for="m in deskMaterialOptions" :key="m.id">
                                            <button @click="pickDeskMaterial(m.id)" class="flex w-full flex-col border-none bg-transparent px-3 py-2 text-left hover:bg-slate-50 dark:hover:bg-slate-700">
                                                <span class="text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="m.title"></span>
                                                <span class="text-[11px] text-slate-400" x-text="m.accession_no + ' · replacement ' + m.replacement_label"></span>
                                            </button>
                                        </template>
                                        <div x-show="!deskMaterialOptions.length" x-cloak class="px-3 py-3 text-center text-[11.5px] text-slate-400">No copy available to lend.</div>
                                    </div>
                                </div>

                                <template x-if="deskTarget && !deskTarget.can_borrow">
                                    <div class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-3 text-[11.5px] text-[#b91c1c]" x-text="deskTarget.borrow_block_reason"></div>
                                </template>

                                <button @click="issueLoan()" :disabled="!deskCanIssue || busy"
                                        :class="deskCanIssue ? 'bg-[#0d4c8f] text-white' : 'bg-slate-100 text-slate-300 cursor-not-allowed'"
                                        class="flex h-10 items-center justify-center gap-2 rounded-lg border-none text-[13px] font-semibold">
                                    <iconify-icon icon="solar:add-circle-bold" width="16"></iconify-icon>Issue copy
                                </button>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div>
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Catalog</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400"><span x-text="materials.length"></span> copies accessioned</div>
                                </div>
                                <button @click="matOpen = true" class="h-8.5 flex-none rounded-lg border-none bg-mmsc-blue px-3.25 text-xs font-semibold text-white cursor-pointer">Accession a copy</button>
                            </div>
                            <div class="nsb max-h-72 overflow-y-auto">
                                <template x-for="m in materials" :key="m.id">
                                    <div class="flex items-center gap-3 border-b border-slate-50 px-5 py-2.5 last:border-0 dark:border-slate-700">
                                        <div class="min-w-0 flex-1">
                                            <div class="truncate text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="m.title"></div>
                                            <div class="text-[11px] text-slate-400" x-text="m.accession_no + ' · ' + m.replacement_label"></div>
                                        </div>
                                        <span class="flex-none rounded-full px-2.5 py-1 text-[10.5px] font-bold" :style="'background:' + m.status_bg + ';color:' + m.status_fg" x-text="m.status_label"></span>
                                    </div>
                                </template>
                                <div x-show="!materials.length" x-cloak class="px-5 py-10 text-center text-xs text-slate-400">The catalog is empty. Accession a copy to start lending.</div>
                            </div>
                        </div>
                    </div>

                    {{-- Current library standing for the selected learner --}}
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Current library standing</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="deskTarget ? deskTarget.name + ' · ' + deskTarget.student_no : 'Select a learner'"></div>
                        </div>
                        <template x-if="deskTarget">
                            <div class="flex flex-col gap-4 p-5">
                                <div class="flex items-center gap-3">
                                    <span class="rounded-full px-3 py-1.5 text-[11.5px] font-bold" :style="'background:' + deskTarget.clearance.bg + ';color:' + deskTarget.clearance.fg" x-text="deskTarget.clearance.label"></span>
                                    <span x-show="deskTarget.amount_outstanding > 0" x-cloak class="text-[12px] font-semibold text-[#b91c1c]" x-text="deskTarget.amount_label + ' with Accounting'"></span>
                                </div>

                                <div class="grid grid-cols-3 gap-3">
                                    <div class="rounded-[9px] border border-slate-200 px-3 py-2.5 dark:border-slate-700">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Books out</div>
                                        <div class="mt-0.5 text-[18px] font-bold text-slate-900 dark:text-white" x-text="deskTarget.books_out"></div>
                                    </div>
                                    <div class="rounded-[9px] border border-slate-200 px-3 py-2.5 dark:border-slate-700">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Overdue</div>
                                        <div class="mt-0.5 text-[18px] font-bold" :style="deskTarget.overdue ? 'color:#b91c1c' : ''" x-text="deskTarget.overdue"></div>
                                    </div>
                                    <div class="rounded-[9px] border border-slate-200 px-3 py-2.5 dark:border-slate-700">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Open items</div>
                                        <div class="mt-0.5 text-[18px] font-bold" :style="deskTarget.open_items ? 'color:#c2410c' : ''" x-text="deskTarget.open_items"></div>
                                    </div>
                                </div>

                                <div>
                                    <div class="mb-2 text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Borrowing history</div>
                                    <div class="nsb max-h-80 overflow-y-auto">
                                        <template x-for="l in deskTarget.loans" :key="l.id">
                                            <div class="flex items-center gap-3 border-b border-slate-50 py-2.5 last:border-0 dark:border-slate-700">
                                                <div class="min-w-0 flex-1">
                                                    <div class="truncate text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="l.title"></div>
                                                    <div class="text-[11px] text-slate-400" x-text="l.borrowed_at + ' → due ' + l.due_at"></div>
                                                </div>
                                                <span class="flex-none rounded-full px-2.5 py-1 text-[10.5px] font-bold" :style="'background:' + l.state_bg + ';color:' + l.state_fg" x-text="l.state_label"></span>
                                            </div>
                                        </template>
                                        <div x-show="!deskTarget.loans.length" x-cloak class="py-8 text-center text-xs text-slate-400">This learner has never borrowed.</div>
                                    </div>
                                </div>
                            </div>
                        </template>
                        <div x-show="!deskTarget" x-cloak class="px-5 py-16 text-center text-xs text-slate-400">Search for a learner above to see their standing.</div>
                    </div>
                </div>

                {{-- ============ LIBRARY CLEARANCE ============ --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="flex h-8.5 min-w-60 max-w-85 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search name or LRN.." class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-200">
                        </div>
                        <template x-for="f in ['All', 'Pending', 'Requirement Due', 'On Hold', 'Cleared']" :key="f">
                            <button @click="clearanceFilter = f" :class="clearanceFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400"><span x-text="clearanceRows.length"></span> learners</span>
                    </div>

                    {{-- No "clear all eligible" here on purpose. Every sign-off
                         is one learner a person actually looked at. --}}
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-225 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Level</th>
                                        <th class="px-3 py-2.75 text-center text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Out</th>
                                        <th class="px-3 py-2.75 text-center text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Overdue</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">With Accounting</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Library standing</th>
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
                                            <td class="px-3 py-3 text-center font-semibold" :style="l.books_out ? 'color:#b91c1c' : 'color:#94a3b8'" x-text="l.books_out"></td>
                                            <td class="px-3 py-3 text-center font-semibold" :style="l.overdue ? 'color:#b91c1c' : 'color:#94a3b8'" x-text="l.overdue"></td>
                                            <td class="px-3 py-3 text-right font-semibold" :style="l.amount_outstanding ? 'color:#b91c1c' : 'color:#94a3b8'" x-text="l.amount_label"></td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + l.clearance.bg + ';color:' + l.clearance.fg" x-text="l.clearance.label"></span>
                                                <div x-show="l.clearance.reason" x-cloak class="mt-1 max-w-70 truncate text-[11px] text-slate-400" :title="l.clearance.reason" x-text="l.clearance.reason"></div>
                                            </td>
                                            <td class="px-5 py-3">
                                                <div class="flex justify-end gap-1.5">
                                                    <template x-if="l.clearance.state !== 'cleared' && l.clearance.can_clear">
                                                        <button @click="openConfirm('clear', l)" class="h-8 rounded-lg border-none bg-[#15803d] px-3 text-[11.5px] font-semibold text-white cursor-pointer">Complete clearance</button>
                                                    </template>
                                                    <template x-if="l.clearance.state !== 'cleared' && !l.clearance.can_clear">
                                                        <button @click="openConfirm('force', l)" class="h-8 rounded-lg border border-[#fed7aa] bg-[#fff7ed] px-3 text-[11.5px] font-semibold text-[#c2410c] cursor-pointer">Force clear</button>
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
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Library account</div>
                        </div>
                        <div class="flex flex-col gap-3 p-5 text-[12.5px]">
                            <div class="flex justify-between"><span class="text-slate-400">Name</span><span class="font-medium text-slate-700 dark:text-slate-200" x-text="profile.name"></span></div>
                            <div class="flex justify-between"><span class="text-slate-400">Email</span><span class="font-medium text-slate-700 dark:text-slate-200" x-text="profile.email"></span></div>
                            <div class="flex justify-between"><span class="text-slate-400">School year</span><span class="font-medium text-slate-700 dark:text-slate-200" x-text="_data.academic_year"></span></div>
                            <div class="mt-2 rounded-[9px] border border-slate-200 bg-[#f8fafc] px-3.5 py-3 text-[11.5px] leading-relaxed text-slate-500 dark:border-slate-700 dark:bg-slate-900">
                                Circulation rules and the clearance strictness switch are school policy and live in the
                                system configuration rather than on this screen — they apply to every librarian and are
                                changed by the administrator.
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
                            <div class="text-[11.5px] text-slate-400" x-text="drawer.student_no + ' · LRN ' + drawer.lrn + ' · ' + drawer.level_label"></div>
                        </div>
                        <button @click="drawerId = null" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-slate-100 text-slate-500 cursor-pointer dark:bg-slate-800">
                            <iconify-icon icon="solar:close-circle-linear" width="18"></iconify-icon>
                        </button>
                    </div>

                    <div class="flex flex-col gap-5 p-6">
                        <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                            <div class="mb-3 flex items-center justify-between">
                                <span class="text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Library standing</span>
                                <span class="rounded-full px-3 py-1 text-[11.5px] font-bold" :style="'background:' + drawer.clearance.bg + ';color:' + drawer.clearance.fg" x-text="drawer.clearance.label"></span>
                            </div>
                            <div x-show="drawer.clearance.reason" x-cloak class="text-[12px] text-slate-500" x-text="drawer.clearance.reason"></div>
                            <div x-show="drawer.clearance.cleared_by" x-cloak class="mt-1 text-[11.5px] text-slate-400">
                                Cleared by <span x-text="drawer.clearance.cleared_by"></span> on <span x-text="drawer.clearance.cleared_at"></span>
                            </div>
                        </div>

                        <div>
                            <div class="mb-2 text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Outstanding library items</div>
                            <div class="flex flex-col gap-2">
                                <template x-for="o in drawer.clearance.obligations" :key="o.type + '-' + o.id">
                                    <div class="rounded-[10px] border border-[#fde68a] bg-[#fffbeb] px-3.5 py-3">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="text-[12.5px] font-semibold text-[#92400e]" x-text="o.label"></div>
                                                <div class="mt-0.5 text-[11.5px] text-[#a16207]" x-text="o.reason"></div>
                                                <div x-show="o.due_at" x-cloak class="mt-0.5 text-[11px] text-slate-500" x-text="'Due ' + o.due_at"></div>
                                            </div>
                                            <template x-if="o.monetary">
                                                <div class="flex-none text-right">
                                                    <div class="text-[13px] font-bold text-[#b91c1c]" x-text="'₱' + Number(o.balance).toLocaleString()"></div>
                                                    <div class="text-[10.5px] font-bold uppercase text-slate-400" x-text="o.payment_label"></div>
                                                </div>
                                            </template>
                                        </div>
                                        {{-- The one line that keeps the two
                                             offices apart on screen. --}}
                                        <template x-if="o.monetary">
                                            <div class="mt-2 flex items-center gap-1.5 rounded-[7px] bg-white px-2.5 py-1.5 text-[11px] text-slate-500">
                                                <iconify-icon icon="solar:wallet-money-bold" width="13" class="flex-none text-slate-400"></iconify-icon>
                                                Settled at Accounting — this clears itself once the payment is recorded.
                                            </div>
                                        </template>
                                    </div>
                                </template>
                                <div x-show="!drawer.clearance.obligations.length" x-cloak class="rounded-[10px] border border-[#bbf7d0] bg-[#f0fdf4] px-3.5 py-3 text-[12px] text-[#15803d]">
                                    Nothing outstanding. Every material is accounted for.
                                </div>
                            </div>
                        </div>

                        <div x-show="drawer.accountabilities.length" x-cloak>
                            <div class="mb-2 text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Accountabilities on file</div>
                            <div class="flex flex-col gap-2">
                                <template x-for="a in drawer.accountabilities" :key="a.id">
                                    <div class="rounded-[10px] border border-slate-200 px-3.5 py-3 dark:border-slate-700">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200"><span x-text="a.reference"></span> · <span x-text="a.kind_label"></span></div>
                                                <div class="mt-0.5 text-[11.5px] text-slate-500" x-text="a.description"></div>
                                                <div x-show="a.details" x-cloak class="mt-0.5 text-[11px] text-slate-400" x-text="a.details"></div>
                                            </div>
                                            <div class="flex-none text-right">
                                                <template x-if="a.monetary">
                                                    <div>
                                                        <div class="text-[12.5px] font-bold text-slate-700 dark:text-slate-200" x-text="a.amount_label"></div>
                                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" :style="'background:' + a.payment_bg + ';color:' + a.payment_fg" x-text="a.payment_label"></span>
                                                    </div>
                                                </template>
                                                <template x-if="!a.monetary">
                                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-500" x-text="a.outstanding ? 'Outstanding' : 'Resolved'"></span>
                                                </template>
                                            </div>
                                        </div>
                                        <div class="mt-2 flex justify-end">
                                            <template x-if="a.library_may_resolve">
                                                <button @click="openResolve(a)" class="h-8 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Mark resolved</button>
                                            </template>
                                            <template x-if="a.outstanding && a.monetary">
                                                <span class="text-[11px] italic text-slate-400">Awaiting Accounting — not the Library's to close</span>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                            <div class="mb-3 text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Clearance checklist</div>
                            <div class="flex flex-col gap-2">
                                <template x-for="c in drawer.clearance.checklist" :key="c.key">
                                    <div class="flex items-center gap-2.5">
                                        <iconify-icon :icon="c.done ? 'solar:check-circle-bold' : 'solar:close-circle-bold'" width="17" class="flex-none" :style="'color:' + (c.done ? '#15803d' : '#cbd5e1')"></iconify-icon>
                                        <span class="flex-1 text-[12.5px]" :class="c.done ? 'text-slate-600 dark:text-slate-300' : 'text-slate-400'" x-text="c.label"></span>
                                        <template x-if="!c.done && c.owner === 'accounting'">
                                            <span class="rounded-full bg-[#fffbeb] px-2 py-0.5 text-[10px] font-bold text-[#a16207]">Accounting</span>
                                        </template>
                                    </div>
                                </template>
                            </div>
                            {{-- Not editable, unlike the adviser's. Every line
                                 here is a fact the system checks itself. --}}
                            <div class="mt-3 text-[11px] text-slate-400">Each line is checked automatically against the record — there is nothing to tick.</div>
                        </div>

                        <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                            <div class="mb-1 text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">The seven clearance offices</div>
                            <div class="mb-3 text-[11px] text-slate-400">Yours is one of them. A learner is not cleared overall until every office signs.</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="(label, key) in offices" :key="key">
                                    <span class="rounded-full border px-2.5 py-1 text-[11px] font-semibold"
                                          :class="key === 'library' ? 'border-[#0d4c8f] bg-[#eff6ff] text-[#0d4c8f]' : 'border-slate-200 text-slate-400'"
                                          x-text="label"></span>
                                </template>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                            <template x-if="drawer.clearance.state !== 'cleared' && drawer.clearance.can_clear">
                                <button @click="openConfirm('clear', drawer)" class="h-9.5 rounded-lg border-none bg-[#15803d] px-4 text-[12.5px] font-semibold text-white cursor-pointer">Complete Library Clearance</button>
                            </template>
                            <template x-if="drawer.clearance.state !== 'cleared' && !drawer.clearance.can_clear">
                                <button @click="openConfirm('force', drawer)" class="h-9.5 rounded-lg border border-[#fed7aa] bg-[#fff7ed] px-4 text-[12.5px] font-semibold text-[#c2410c] cursor-pointer">Force Clear</button>
                            </template>
                            <template x-if="drawer.clearance.state === 'cleared'">
                                <button @click="openConfirm('revert', drawer)" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Withdraw sign-off</button>
                            </template>
                            <template x-if="drawer.clearance.state !== 'library_hold'">
                                <button @click="openConfirm('hold', drawer)" class="h-9.5 rounded-lg border border-[#fecaca] bg-white px-4 text-[12.5px] font-semibold text-[#b91c1c] cursor-pointer dark:bg-slate-800">Place hold</button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- ============ DECLARE LOST / DAMAGED ============ --}}
        <template x-if="declare">
            <div class="fixed inset-0 z-90 flex items-center justify-center bg-slate-900/45 p-4" @click.self="declare = null">
                <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <div class="text-[14px] font-bold text-slate-900 dark:text-white" x-text="declare.kind === 'lost' ? 'Declare this copy lost' : 'Declare this copy damaged'"></div>
                        <div class="text-[11.5px] text-slate-400"><span x-text="declare.loan.title"></span> · <span x-text="declare.loan.accession_no"></span></div>
                    </div>
                    <div class="flex flex-col gap-3.5 p-5">
                        <div class="rounded-[9px] bg-[#f8fafc] px-3.5 py-3 text-[11.5px] text-slate-500 dark:bg-slate-800">
                            <div><b x-text="declare.loan.student_name"></b> · <span x-text="declare.loan.level_label"></span></div>
                            <div class="mt-0.5">Borrowed <span x-text="declare.loan.borrowed_at"></span> · due <span x-text="declare.loan.due_at"></span></div>
                        </div>

                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300"
                                   x-text="declare.kind === 'lost' ? 'Notes (optional)' : 'Describe the damage'"></label>
                            <template x-if="declare.kind === 'damaged'">
                                <div class="mb-2 flex flex-wrap gap-1.5">
                                    <template x-for="d in options.damage_levels" :key="d">
                                        <button @click="declareForm.details = d" :class="declareForm.details === d ? 'border-[#0d4c8f] bg-[#eff6ff] text-[#0d4c8f]' : 'border-slate-200 text-slate-500'" class="rounded-full border bg-white px-2.5 py-1 text-[11px] font-medium dark:bg-slate-800" x-text="d"></button>
                                    </template>
                                </div>
                            </template>
                            <textarea x-model="declareForm.details" rows="3" maxlength="400" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                        </div>

                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Assessment (₱)</label>
                            <input x-model="declareForm.assessed_amount" type="number" min="0" placeholder="Leave blank for no monetary assessment"
                                   class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <p class="mt-1.5 text-[11px] leading-relaxed text-slate-400">
                                Posted to Accounting as a charge. Leaving it blank still raises the accountability — the
                                learner owes the material and no amount is claimed. The Library never records the payment.
                            </p>
                        </div>

                        <div x-show="formError" x-cloak class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="declare = null" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="commitDeclare()" :disabled="!declareReady || busy"
                                :class="declareReady ? 'bg-[#b91c1c] text-white' : 'bg-slate-100 text-slate-300 cursor-not-allowed'"
                                class="h-9.5 rounded-lg border-none px-4 text-[12.5px] font-semibold"
                                x-text="declare.kind === 'lost' ? 'Confirm lost item' : 'Confirm damaged item'"></button>
                    </div>
                </div>
            </div>
        </template>

        {{-- ============ RESOLVE ACCOUNTABILITY ============ --}}
        <template x-if="resolveId">
            <div class="fixed inset-0 z-90 flex items-center justify-center bg-slate-900/45 p-4" @click.self="resolveId = null">
                <div class="w-full max-w-md overflow-hidden rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <div class="text-[14px] font-bold text-slate-900 dark:text-white">Resolve this accountability</div>
                        <div class="text-[11.5px] text-slate-400">The material question is settled</div>
                    </div>
                    <div class="flex flex-col gap-3.5 p-5">
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">How was it settled?</label>
                            <textarea x-model="resolveForm.reason" rows="3" maxlength="180" placeholder="e.g. Replacement copy accepted in kind at the desk"
                                      class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                        </div>
                        <label class="flex items-center gap-2.5 text-[12.5px] text-slate-600 dark:text-slate-300">
                            <input type="checkbox" x-model="resolveForm.restore_material" class="h-4 w-4">
                            The original copy turned up — return it to the shelf
                        </label>
                        <div x-show="formError" x-cloak class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="resolveId = null" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="commitResolve()" :disabled="resolveForm.reason.trim().length < 5 || busy"
                                :class="resolveForm.reason.trim().length >= 5 ? 'bg-[#15803d] text-white' : 'bg-slate-100 text-slate-300 cursor-not-allowed'"
                                class="h-9.5 rounded-lg border-none px-4 text-[12.5px] font-semibold">Mark resolved</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- ============ ACCESSION A COPY ============ --}}
        <template x-if="matOpen">
            <div class="fixed inset-0 z-90 flex items-center justify-center bg-slate-900/45 p-4" @click.self="matOpen = false">
                <div class="w-full max-w-md overflow-hidden rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <div class="text-[14px] font-bold text-slate-900 dark:text-white">Accession a copy</div>
                        <div class="text-[11.5px] text-slate-400">One row per physical copy</div>
                    </div>
                    <div class="flex flex-col gap-3 p-5">
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Accession number</label>
                            <input x-model="matForm.accession_no" placeholder="MMSC-05233" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        </div>
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Title</label>
                            <input x-model="matForm.title" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        </div>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="min-w-0">
                                <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Author</label>
                                <input x-model="matForm.author" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            </div>
                            <div class="min-w-0">
                                <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Category</label>
                                <select x-model="matForm.category" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                    <option value="">—</option>
                                    <template x-for="c in options.categories" :key="c">
                                        <option :value="c" x-text="c"></option>
                                    </template>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Replacement value (₱)</label>
                            <input x-model="matForm.replacement_value" type="number" min="0" placeholder="Leave blank if the school has not set one"
                                   class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <p class="mt-1.5 text-[11px] text-slate-400">Used as the default assessment if this copy is ever declared lost.</p>
                        </div>
                        <div x-show="formError" x-cloak class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="matOpen = false" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="saveMaterial()" :disabled="!matForm.accession_no.trim() || !matForm.title.trim() || busy"
                                :class="(matForm.accession_no.trim() && matForm.title.trim()) ? 'bg-[#0d4c8f] text-white' : 'bg-slate-100 text-slate-300 cursor-not-allowed'"
                                class="h-9.5 rounded-lg border-none px-4 text-[12.5px] font-semibold">Accession</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- ============ CLEARANCE CONFIRM ============ --}}
        <template x-if="confirm">
            <div class="fixed inset-0 z-90 flex items-center justify-center bg-slate-900/45 p-4" @click.self="confirm = null">
                <div class="w-full max-w-lg overflow-hidden rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <div class="flex h-10 w-10 flex-none items-center justify-center rounded-full"
                             :style="'background:' + (confirm.kind === 'clear' ? '#f0fdf4' : (confirm.kind === 'force' ? '#fff7ed' : '#fef2f2'))">
                            <iconify-icon :icon="confirm.kind === 'clear' ? 'solar:verified-check-bold' : (confirm.kind === 'force' ? 'solar:shield-warning-bold' : 'solar:undo-left-round-bold')" width="19"
                                          :style="'color:' + (confirm.kind === 'clear' ? '#15803d' : (confirm.kind === 'force' ? '#c2410c' : '#b91c1c'))"></iconify-icon>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-[14px] font-bold text-slate-900 dark:text-white"
                                 x-text="{ clear: 'Complete Library Clearance', force: 'Force Clear — authorised exception', hold: 'Place a Library hold', revert: 'Withdraw the Library decision' }[confirm.kind]"></div>
                            <div class="text-[11px] text-slate-400"><span x-text="confirm.learner.name"></span> · <span x-text="confirm.learner.student_no"></span></div>
                        </div>
                    </div>
                    <div class="flex flex-col gap-3.5 p-5">
                        <p class="text-[12px] leading-relaxed text-slate-500"
                           x-text="{
                               clear: 'This records the Library\'s sign-off. It is one of the offices required — the learner is not cleared overall until the rest have signed.',
                               force: 'The items below stay on the record. Nothing is deleted and the Accounting charge is untouched. This is logged as an exception.',
                               hold: 'The reason is shown to other offices and to the family, so keep it something they can act on.',
                               revert: 'Something may already have relied on this decision. Say why you are withdrawing it.'
                           }[confirm.kind]"></p>

                        <template x-if="confirm.kind === 'force' && confirm.learner.clearance.obligations.length">
                            <div class="rounded-[9px] border border-[#fde68a] bg-[#fffbeb] px-3.5 py-3">
                                <div class="text-[11.5px] font-semibold text-[#92400e]">Being bypassed</div>
                                <ul class="mt-1 list-inside list-disc text-[11.5px] text-[#a16207]">
                                    <template x-for="o in confirm.learner.clearance.obligations" :key="o.type + '-' + o.id">
                                        <li x-text="o.reason"></li>
                                    </template>
                                </ul>
                                <div x-show="confirm.learner.amount_outstanding > 0" x-cloak class="mt-2 text-[11.5px] font-semibold text-[#b91c1c]">
                                    <span x-text="confirm.learner.amount_label"></span> remains unsettled with Accounting.
                                </div>
                            </div>
                        </template>

                        <template x-if="confirmNeedsOverride">
                            <div>
                                <label class="mb-1.5 block text-[11.5px] font-semibold text-[#b91c1c]">Authorised reason — required</label>
                                <div class="flex flex-col gap-1.5">
                                    <template x-for="r in options.force_clear_reasons" :key="r">
                                        <button @click="confirmOverride = r" :class="confirmOverride === r ? 'border-[#0d4c8f] bg-[#eff6ff] text-[#0d4c8f]' : 'border-slate-200 bg-white text-slate-600 dark:bg-slate-800'" class="rounded-[8px] border px-3 py-2 text-left text-[12px] font-medium" x-text="r"></button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="confirm.kind !== 'clear'">
                            <div>
                                <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300"
                                       x-text="confirm.kind === 'force' ? 'Justification (at least 10 characters)' : 'Reason'"></label>
                                <textarea x-model="confirmReason" rows="3" maxlength="200" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                            </div>
                        </template>

                        <template x-if="confirm.kind === 'force'">
                            <div>
                                <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Approval reference (optional)</label>
                                <input x-model="confirmRef" maxlength="80" placeholder="e.g. SH-2026-014" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            </div>
                        </template>

                        <div x-show="formError" x-cloak class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="confirm = null" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="commitConfirm()" :disabled="!confirmReady || busy"
                                :class="confirmReady ? (confirm.kind === 'clear' ? 'bg-[#15803d] text-white' : (confirm.kind === 'force' ? 'bg-[#c2410c] text-white' : 'bg-[#b91c1c] text-white')) : 'bg-slate-100 text-slate-300 cursor-not-allowed'"
                                class="h-9.5 rounded-lg border-none px-4 text-[12.5px] font-semibold"
                                x-text="{ clear: 'Complete clearance', force: 'Force clear and log', hold: 'Place hold', revert: 'Withdraw' }[confirm.kind]"></button>
                    </div>
                </div>
            </div>
        </template>

        {{-- TOAST --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 z-[500] -translate-x-1/2 rounded-[10px] px-4.5 py-3 text-[12.5px] font-medium text-white shadow-lg"
             :class="toastError ? 'bg-[#b91c1c]' : 'bg-slate-800'" x-text="toast"></div>
    </div>
</x-layout>
