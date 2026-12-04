@php
/*
 | Guidance Portal.
 |
 | Wired to real data through App\Support\GuidancePortalPresenter.
 |
 | Two rules this screen holds to, both from the module spec:
 |
 |  - A learner having a guidance record is not a learner with a problem. The
 |    clearance table counts only cases that actually bear on clearance, and
 |    routine counseling appears nowhere near a blocker.
 |
 |  - Confidential notes appear on the Counseling Log and nowhere else. They
 |    are not in the clearance table, not in the learner drawer, and not in any
 |    payload another office can reach.
 |
 | There is deliberately no "clear all eligible" control.
 */
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:widget-5-bold', 'label' => 'Dashboard'],
    ]],
    ['title' => 'Casework', 'items' => [
        ['tab' => 'cases', 'icon' => 'solar:folder-with-files-bold', 'label' => 'Case Records'],
        ['tab' => 'sessions', 'icon' => 'solar:chat-round-line-bold', 'label' => 'Counseling Log'],
    ]],
    ['title' => 'Sign-off', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:verified-check-bold', 'label' => 'Guidance Clearance'],
        ['tab' => 'moral', 'icon' => 'solar:medal-star-bold', 'label' => 'Good Moral Review'],
    ]],
    ['title' => 'Requests', 'items' => [
        ['tab' => 'document-requests', 'icon' => 'solar:document-text-bold', 'label' => 'Document Requests'],
    ]],
];
@endphp
<x-layout title="Guidance — myMMSC" body-class="font-poppins">
    <x-slot:head>
    </x-slot:head>

    <script>
        function guidancePortalData() {
            // Reactive property below, not read from this const directly — a
            // background sync reassigns it, and only a tracked property
            // re-renders when that happens.
            const PORTAL = @json($portal);

            const R = {
                sync: '{{ route('guidance.sync') }}',
                learner: (id) => '{{ url('guidance/learners') }}/' + id,
                case: (id) => '{{ url('guidance/cases') }}/' + id,
                requirement: (id) => '{{ url('guidance/requirements') }}/' + id,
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

                caseFilter: 'All',
                clearanceFilter: 'All',
                sessionSid: null,

                // What the counselor is typing. Kept apart from `_data` so a
                // background refetch never wipes a half-written note.
                drawerId: null,
                caseOpen: false,
                caseForm: { category: '', incident: '', referred_by: '', clearance_impact: 'none', hold_reason: '' },
                sesOpen: false,
                sesForm: { session_type: '', service_classification: '', confidential_notes: '', follow_up_required: false },
                reqOpen: false,
                reqForm: { kind: 'intervention', title: '', assigned_hours: '', due_at: '', remarks: '' },
                hoursOpen: false,
                hoursId: null,
                hoursValue: 0,
                confirm: null,
                confirmReason: '',
                formError: '',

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
                        cases: this.openCases.length,
                        clearance: this.stats.pending_clearance,
                        moral: this.goodMoral.length,
                        'document-requests': this.documentRequestsBadge,
                    };
                },

                init() {
                    window.addEventListener('document-request-badge-updated', event => { this.documentRequestsBadge = event.detail.count; });
                    if (!window.MMSCRealtime) return;
                    const sync = window.MMSCRealtime.sync;
                    window.MMSCRealtime.onSync('guidance.{{ auth()->id() }}');
                    ['guidance:cases', 'guidance:clearance', 'guidance:document-requests']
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
                get goodMoral() { return this._data.good_moral; },
                get exitQueue() { return this._data.exit_queue; },
                get openCases() { return this._data.cases.filter(c => c.outstanding); },
                get portalNotifications() {
                    return [
                        { key: 'cases', title: 'Open guidance cases', detail: 'Review outstanding casework and requirements.', count: this.openCases.length, screen: 'cases', icon: 'solar:case-round-linear' },
                        { key: 'clearance', title: 'Clearance reviews pending', detail: 'Learners still awaiting a guidance sign-off.', count: this.stats.pending_clearance, screen: 'clearance', icon: 'solar:shield-warning-linear' },
                        { key: 'moral', title: 'Good Moral reviews', detail: 'Review documents awaiting Guidance endorsement.', count: this.goodMoral.length, screen: 'moral', icon: 'solar:document-text-linear' },
                    ].filter(item => item.count > 0);
                },
                get portalNotificationCount() { return this.portalNotifications.reduce((sum, item) => sum + item.count, 0); },

                find(id) { return this.learners.find(l => l.id === id) || null; },
                get drawer() { return this.drawerId ? this.find(this.drawerId) : null; },

                matches(l) {
                    const q = this.query.trim().toLowerCase();
                    if (!q) return true;
                    return l.name.toLowerCase().includes(q)
                        || (l.student_no || '').toLowerCase().includes(q)
                        || (l.level || '').toLowerCase().includes(q);
                },

                get clearanceRows() {
                    return this.learners.filter(l => {
                        if (!this.matches(l)) return false;
                        if (this.clearanceFilter === 'All') return true;
                        if (this.clearanceFilter === 'Cleared') return l.clearance.state === 'cleared';
                        if (this.clearanceFilter === 'Requirement Due') return l.clearance.state === 'requirement_due';
                        if (this.clearanceFilter === 'On Hold') return l.clearance.state === 'guidance_hold';
                        return l.clearance.state === 'pending_review';
                    });
                },
                get caseRows() {
                    return this._data.cases.filter(c => {
                        const q = this.query.trim().toLowerCase();
                        if (q && !(c.student.toLowerCase().includes(q) || c.case_no.toLowerCase().includes(q))) return false;
                        if (this.caseFilter === 'All') return true;
                        if (this.caseFilter === 'Open') return c.outstanding;
                        if (this.caseFilter === 'Blocking') return c.blocks;
                        return !c.outstanding;
                    });
                },
                get sessionLearner() {
                    return this.sessionSid ? this.find(this.sessionSid) : (this.learners[0] || null);
                },
                get sessionRows() {
                    const id = this.sessionLearner ? this.sessionLearner.id : null;
                    return this._data.sessions.filter(s => s.student_id === id);
                },

                get pageTitle() {
                    return {
                        dashboard: 'Guidance Dashboard', cases: 'Case Records',
                        sessions: 'Counseling Log', clearance: 'Guidance Clearance',
                        moral: 'Good Moral Review', settings: 'Profile',
                    }[this.screen] || 'Guidance Dashboard';
                },
                get pageSubtitle() {
                    return {
                        dashboard: 'Casework, counseling and clearance standing for S.Y. ' + this._data.academic_year,
                        cases: 'A case bears on clearance only when it is marked to',
                        sessions: 'Confidential — visible to the Guidance Office only',
                        clearance: 'Your office is one of ' + this.offices.length + ' required before a learner is cleared',
                        moral: 'Certificate of Good Moral Character requests waiting on Guidance',
                        settings: 'Guidance account details',
                    }[this.screen] || '';
                },

                /* ---------------- ui ---------------- */

                go(s) { this.screen = s; this.userMenuOpen = false; this.mobileSidebarOpen = false; },
                flash(msg, err = false) {
                    this.toast = msg; this.toastError = err;
                    clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => { this.toast = ''; }, 3600);
                },
                openLearner(id) { this.drawerId = id; },
                jumpToClearance(id) { this.screen = 'clearance'; this.query = this.find(id) ? this.find(id).name : ''; },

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

                /* --- cases --- */

                openCaseForm(id) {
                    this.drawerId = id;
                    this.caseForm = { category: this.options.case_categories[0] || '', incident: '', referred_by: '', clearance_impact: 'none', hold_reason: '' };
                    this.formError = '';
                    this.caseOpen = true;
                },
                async submitCase() {
                    const res = await this.post(R.learner(this.drawerId) + '/cases', this.caseForm);
                    this.handle(res, 'caseOpen');
                },
                async setCaseStatus(id, status) {
                    this.handle(await this.post(R.case(id) + '/status', { status }, 'PATCH'));
                },
                async setCaseImpact(id, impact, reason) {
                    this.handle(await this.post(R.case(id) + '/impact', { clearance_impact: impact, hold_reason: reason || null }, 'PATCH'));
                },

                /* --- sessions --- */

                openSessionForm(id) {
                    this.sessionSid = id;
                    this.sesForm = { session_type: this.options.session_types[0] || '', service_classification: '', confidential_notes: '', follow_up_required: false };
                    this.formError = '';
                    this.sesOpen = true;
                },
                async submitSession() {
                    const res = await this.post(R.learner(this.sessionSid) + '/sessions', this.sesForm);
                    this.handle(res, 'sesOpen');
                },

                /* --- requirements --- */

                openReqForm(id) {
                    this.drawerId = id;
                    this.reqForm = { kind: 'intervention', title: '', assigned_hours: '', due_at: '', remarks: '' };
                    this.formError = '';
                    this.reqOpen = true;
                },
                get reqHasHours() { return this.reqForm.kind === 'community_service'; },
                async submitReq() {
                    const body = { ...this.reqForm };
                    body.assigned_hours = this.reqHasHours && body.assigned_hours ? Number(body.assigned_hours) : null;
                    if (!body.due_at) body.due_at = null;
                    const res = await this.post(R.learner(this.drawerId) + '/requirements', body);
                    this.handle(res, 'reqOpen');
                },
                async completeReq(id) { this.handle(await this.post(R.requirement(id) + '/complete')); },
                openHours(r) { this.hoursId = r.id; this.hoursValue = r.rendered_hours || 0; this.formError = ''; this.hoursOpen = true; },
                async submitHours() {
                    const res = await this.post(R.requirement(this.hoursId) + '/hours', { hours: Number(this.hoursValue) });
                    this.handle(res, 'hoursOpen');
                },

                /* --- clearance --- */

                askClear(l) {
                    this.confirm = { kind: 'clear', id: l.id, learner: l };
                    this.confirmReason = '';
                    this.formError = '';
                },
                askHold(l) { this.confirm = { kind: 'hold', id: l.id, learner: l }; this.confirmReason = ''; this.formError = ''; },
                askRevert(l) { this.confirm = { kind: 'revert', id: l.id, learner: l }; this.confirmReason = ''; this.formError = ''; },

                // The override branch is reachable now: it is gated on school
                // policy rather than on a client condition that could never be
                // true, which is what made it dead in the mockup.
                get confirmNeedsReason() {
                    if (!this.confirm) return false;
                    if (this.confirm.kind !== 'clear') return true;
                    return !this.confirm.learner.clearance.can_clear && this.policy.require_override_reason;
                },
                get confirmReady() {
                    if (!this.confirm) return false;
                    if (!this.confirmNeedsReason) return true;
                    return this.confirmReason.trim().length >= (this.confirm.kind === 'clear' ? 1 : 5);
                },
                async commitConfirm() {
                    if (!this.confirm) return;
                    const { kind, id } = this.confirm;
                    const body = kind === 'clear'
                        ? (this.confirmReason ? { override_reason: this.confirmReason } : {})
                        : { reason: this.confirmReason };
                    const res = await this.post(R.learner(id) + '/clearance/' + kind, body);
                    if (this.handle(res)) this.confirm = null;
                },
            };
        }
    </script>

    <div data-portal-theme x-data="guidancePortalData()" @portal-learner-search="openLearner($event.detail.id)" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>

        <div x-show="mobileSidebarOpen" x-cloak x-transition.opacity @click="mobileSidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

        {{-- SIDEBAR --}}
        <aside
            :class="[collapsed ? 'lg:w-20' : 'lg:w-64', mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
            @mouseenter="sidebarMouseEnter()" @mouseleave="sidebarMouseLeave()"
            class="fixed inset-y-0 left-0 z-50 w-64 flex-none transition-[width,transform] duration-200 ease-out lg:relative lg:inset-auto lg:z-auto lg:overflow-visible"
        >
            <div :class="(collapsed && sidebarHover) ? 'lg:absolute lg:inset-y-0 lg:left-0 lg:w-64 lg:shadow-2xl' : 'w-full'"
                 class="relative z-10 flex h-full flex-col border-r border-slate-100 bg-white transition-[width] duration-150 ease-out dark:border-slate-800 dark:bg-slate-950">
                <div :class="!navExpanded ? 'lg:justify-center lg:px-2' : ''" class="flex h-17 flex-none items-center justify-start px-4 gap-2.5">
                    <x-mmsc-logo class="h-10 w-10 flex-none" />
                    <div :class="!navExpanded ? 'lg:hidden' : ''" class="flex min-w-0 flex-1 flex-col leading-tight">
                        <span class="text-[18px] font-bold tracking-tight text-[#0A3E76] dark:text-white">MMSC</span>
                        <span class="text-[11px] font-semibold text-[#2080C2] dark:text-mmsc-sky">Guidance Office</span>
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
                                <button @click="go('{{ $n['tab'] }}')"
                                    :class="[navExpanded ? 'justify-start' : 'justify-center', screen === '{{ $n['tab'] }}' ? 'bg-[#eff6ff] text-[#0d4c8f] dark:bg-slate-800' : 'bg-transparent text-slate-500 dark:text-slate-400']"
                                    class="group relative flex h-10 w-full items-center gap-3 rounded-lg border-none px-3 text-left text-[13.5px] font-medium">
                                    <iconify-icon icon="{{ $n['icon'] }}" width="18" class="flex-none" :style="screen === '{{ $n['tab'] }}' ? 'color:#0d4c8f' : 'color:#94a3b8'"></iconify-icon>
                                    <span x-show="navExpanded" x-cloak class="flex-1">{{ $n['label'] }}</span>
                                    <template x-if="navExpanded && navGroupsCounts['{{ $n['tab'] }}']">
                                        <span :class="screen === '{{ $n['tab'] }}' ? 'bg-mmsc-blue text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300'" class="flex-none rounded-full px-1.5 py-0.5 text-[10.5px] font-bold" x-text="navGroupsCounts['{{ $n['tab'] }}']"></span>
                                    </template>
                                    <span x-show="collapsed && !sidebarHover" x-cloak class="pointer-events-none absolute left-full top-1/2 z-[70] ml-2 -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-800 dark:bg-slate-700 px-2.5 py-1.5 text-[11.5px] font-semibold text-white opacity-0 shadow-lg transition-opacity duration-150 group-hover:opacity-100">{{ $n['label'] }}</span>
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
                    <button @click="dark = !dark" class="flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer" aria-label="Toggle dark mode">
                        <iconify-icon :icon="dark ? 'solar:sun-2-linear' : 'solar:moon-linear'" width="18"></iconify-icon>
                    </button>
                    <x-portal-notification-menu items="portalNotifications" count="portalNotificationCount" />
                    <span class="w-px h-6 bg-white/22 flex-none"></span>
                    <div class="relative" @click.outside="userMenuOpen = false">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-full border border-white/22 bg-white/10 py-1 pl-1 pr-2 cursor-pointer">
                            <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-[11.5px] font-bold text-white">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-60 w-60 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-1.25 border-b border-slate-100 px-2.5 pb-2.25 pt-2.5 dark:border-slate-700">
                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200">{{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-slate-400">{{ auth()->user()->email }}</div>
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
                    <x-document-office-inbox :url="route('guidance.document-requests')" topic="guidance:document-requests" department="guidance" />
                </div>

                {{-- ================= DASHBOARD ================= --}}
                <div x-show="screen === 'dashboard'" class="flex flex-col gap-4">
                    {{-- Recent staff-visible notices and this office's own
                         scoped slice of the school calendar — one shared
                         component, fetched on its own rather than blocking
                         this dashboard's own load. --}}
                    <x-staff-announcements-widget />

                 <div class="order-first grid grid-cols-5 gap-4">
                    <template x-for="s in [
                        { label: 'Open cases', value: stats.open_cases, sub: 'Awaiting resolution', icon: 'solar:folder-with-files-bold', bg: '#fff7ed', fg: '#c2410c' },
                        { label: 'Pending year clearance', value: stats.pending_clearance, sub: 'Year-end sign-off, separate from document requests', icon: 'solar:verified-check-bold', bg: '#eff6ff', fg: '#0d4c8f' },
                        { label: 'Exit interviews due', value: stats.exit_interviews_due, sub: 'Routed by the Registrar', icon: 'solar:import-bold', bg: '#fffbeb', fg: '#d97706' },
                        { label: 'Active interventions', value: stats.active_interventions, sub: 'Assigned and outstanding', icon: 'solar:hand-heart-bold', bg: '#faf5ff', fg: '#7e22ce' },
                        { label: 'On Guidance hold', value: stats.on_hold, sub: 'Placed by this office', icon: 'solar:lock-keyhole-minimalistic-bold', bg: '#fef2f2', fg: '#b91c1c' },
                    ]" :key="s.label">

                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-3 flex items-center justify-between gap-2.5">
                                <div
                                    class="flex h-10 w-10 flex-none items-center justify-center rounded-lg"
                                    :style="'background:' + s.bg"
                                >
                                    <iconify-icon
                                        :icon="s.icon"
                                        width="20"
                                        :style="'color:' + s.fg"
                                    ></iconify-icon>
                                </div>

                                <h3
                                    class="m-0 text-[26px] font-bold leading-none tracking-tight text-slate-900 dark:text-slate-100"
                                    x-text="s.value"
                                ></h3>
                            </div>

                            <p
                                class="m-0 text-[13px] font-medium text-slate-700 dark:text-slate-300"
                                x-text="s.label"
                            ></p>

                            <p
                                class="mt-0.5 text-[11.5px] text-slate-400"
                                x-text="s.sub"
                            ></p>
                        </div>
                    </template>
                </div>

                    {{-- The rule stated on the screen itself, so nobody has to
                         infer it from the numbers above. --}}
                    <div class="flex items-start gap-2.5 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4 py-3">
                        <iconify-icon icon="solar:shield-check-bold" width="17" class="mt-0.25 flex-none text-[#1d4ed8]"></iconify-icon>
                        <p class="text-[12px] leading-relaxed text-[#1e40af]">
                            A learner having a guidance record does not hold their clearance. Only an <strong>outstanding requirement</strong> or a case explicitly marked as bearing on clearance does — routine counseling never appears here as a blocker.
                            Counseling notes stay inside this office and are never shown to another department.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex items-center gap-2.75 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                <iconify-icon icon="solar:folder-with-files-bold" width="17" class="flex-none text-[#c2410c]"></iconify-icon>
                                <div class="min-w-0 flex-1">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Open case records</div>
                                    <div class="mt-0.25 text-[11.5px] text-slate-400">Only those marked as bearing on clearance hold a sign-off</div>
                                </div>
                                <button @click="go('cases')" class="h-8 flex-none rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">Open</button>
                            </div>
                            <div class="flex flex-col px-5 pb-4 pt-1">
                                <template x-for="c in openCases.slice(0, 5)" :key="c.id">
                                    <div class="flex items-center gap-3 border-b border-slate-100 py-2.75 dark:border-slate-800">
                                        <div class="min-w-0 flex-1">
                                            <div class="truncate text-[12.5px] font-semibold text-slate-800 dark:text-slate-200" x-text="c.student"></div>
                                            <div class="mt-0.25 truncate text-[11px] text-slate-400"><span x-text="c.case_no"></span> · <span x-text="c.category"></span></div>
                                        </div>
                                        <span class="flex-none rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + c.impact_bg + ';color:' + c.impact_fg" x-text="c.blocks ? 'BLOCKS' : 'NO IMPACT'"></span>
                                    </div>
                                </template>
                                <template x-if="!openCases.length">
                                    <div class="py-6 text-center text-[12px] text-slate-400">No open cases.</div>
                                </template>
                            </div>
                        </div>

                        <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-[#fff7ed]">
                            <div class="flex items-center gap-2.75 border-b border-[#fed7aa] px-5 py-4">
                                <iconify-icon icon="solar:import-bold" width="17" class="flex-none text-[#c2410c]"></iconify-icon>
                                <div class="min-w-0 flex-1">
                                    <div class="text-[13.5px] font-semibold text-[#9a3412]">Exit interview tasks</div>
                                    <div class="mt-0.25 text-[11.5px] text-[#a16207]">Raised when a learner files to leave — a task, not a finding</div>
                                </div>
                            </div>
                            <div class="flex flex-col px-5 pb-4 pt-1">
                                <template x-for="e in exitQueue" :key="e.student_id">
                                    <div class="flex items-center gap-3 border-b border-[#fef3c7] py-2.75">
                                        <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-[#ffedd5] text-[11px] font-bold text-[#c2410c]" x-text="e.initials"></div>
                                        <div class="min-w-0 flex-1">
                                            <div class="truncate text-[12.5px] font-semibold text-slate-900" x-text="e.name"></div>
                                            <div class="mt-0.25 truncate text-[11px] text-slate-500"><span x-text="e.reason || 'Withdrawal'"></span><span x-show="e.effective_date" x-text="' · effective ' + e.effective_date"></span></div>
                                        </div>
                                        <button x-show="!e.interview_done" @click="openSessionForm(e.student_id)" class="flex-none rounded-[7px] border border-[#fdba74] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#c2410c]">Log interview</button>
                                        <span x-show="e.interview_done" class="flex-none rounded-full bg-[#dcfce7] px-2.25 py-0.75 text-[10px] font-bold text-[#15803d]">DONE</span>
                                    </div>
                                </template>
                                <template x-if="!exitQueue.length">
                                    <div class="py-6 text-center text-[12px] text-[#a16207]">No exit interview tasks.</div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ================= CASE RECORDS ================= --}}
                <div x-show="screen === 'cases'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex items-start gap-3 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4 py-3.5">
                        <iconify-icon icon="solar:info-circle-bold" width="17" class="mt-0.25 flex-none text-[#1d4ed8]"></iconify-icon>
                        <p class="min-w-50 flex-1 text-[12px] leading-relaxed text-[#1e40af]">
                            <strong>Clearance impact is a separate decision from case status.</strong> A case is a record; it holds a learner's clearance only when it is marked to.
                            Keep the incident line administrative — other offices read it. Anything discussed in session belongs in the Counseling Log, which never leaves Guidance.
                        </p>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="f in ['All', 'Open', 'Blocking', 'Resolved']" :key="f">
                                    <button @click="caseFilter = f" :class="caseFilter === f ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white' : 'border-slate-200 bg-white text-slate-500 dark:bg-slate-900'" class="rounded-full border px-3 py-1.5 text-[11.5px] font-semibold" x-text="f"></button>
                                </template>
                            </div>
                            <span class="text-[11.5px] text-slate-400" x-text="caseRows.length + ' of ' + _data.cases.length + ' cases'"></span>
                        </div>
                        <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-230 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Case no.</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Student</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Category</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Incident</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Clearance impact</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                                        <th class="px-5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="c in caseRows" :key="c.id">
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-700 dark:text-slate-300" x-text="c.case_no"></div>
                                                <div class="text-[11px] text-slate-400" x-text="c.filed"></div>
                                            </td>
                                            <td class="px-3 py-3">
                                                <button @click="openLearner(c.student_id)" class="text-left font-medium text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300" x-text="c.student"></button>
                                                <div class="text-[11px] text-slate-400" x-text="c.level"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-600 dark:text-slate-300" x-text="c.category"></td>
                                            <td class="px-3 py-3 text-slate-500" x-text="c.incident"></td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + c.impact_bg + ';color:' + c.impact_fg" x-text="c.impact_label"></span>
                                                <div x-show="c.hold_reason" class="mt-1 text-[10.5px] text-slate-400" x-text="c.hold_reason"></div>
                                            </td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + c.status_bg + ';color:' + c.status_fg" x-text="c.status_label"></span>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <button x-show="c.outstanding" @click="setCaseStatus(c.id, 'resolved')" class="rounded-[7px] border-none bg-[#0d4c8f] px-2.5 py-1.5 text-[11.5px] font-semibold text-white">Resolve</button>
                                                <button x-show="!c.outstanding" @click="setCaseStatus(c.id, 'open')" class="rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11.5px] font-semibold text-slate-500 dark:bg-slate-800">Reopen</button>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="!caseRows.length">
                                        <tr><td colspan="7" class="px-5 py-10 text-center text-[12px] text-slate-400">No cases match this filter.</td></tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ================= COUNSELING LOG ================= --}}
                <div x-show="screen === 'sessions'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex items-start gap-3 rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-4 py-3.5">
                        <iconify-icon icon="solar:lock-keyhole-minimalistic-bold" width="17" class="mt-0.25 flex-none text-[#b91c1c]"></iconify-icon>
                        <p class="min-w-50 flex-1 text-[12px] leading-relaxed text-[#991b1b]">
                            <strong>Confidential.</strong> Session notes are visible to the Guidance Office only — they are not shown to the Registrar, Class Adviser, Accounting, Library, Canteen, the School Head, or the family, and never appear in a clearance reason.
                            Logging a session <strong>never</strong> affects a learner's clearance.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-[320px_1fr]">
                        <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-2.5 text-[12.5px] font-semibold text-slate-900 dark:text-slate-100">Learner</div>
                            <select x-model.number="sessionSid" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <template x-for="l in learners" :key="l.id">
                                    <option :value="l.id" x-text="l.name + ' · ' + l.level"></option>
                                </template>
                            </select>
                            <template x-if="sessionLearner">
                                <div class="mt-4 flex flex-col gap-2">
                                    <div class="flex items-center justify-between text-[11.5px]">
                                        <span class="text-slate-400">Guidance clearance</span>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" :style="'background:' + sessionLearner.clearance.bg + ';color:' + sessionLearner.clearance.fg" x-text="sessionLearner.clearance.label"></span>
                                    </div>
                                    <div class="flex items-center justify-between text-[11.5px]">
                                        <span class="text-slate-400">Sessions logged</span>
                                        <span class="font-semibold text-slate-700 dark:text-slate-200" x-text="sessionLearner.session_count"></span>
                                    </div>
                                    <button @click="openSessionForm(sessionLearner.id)" class="mt-2 flex h-9 w-full items-center justify-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] text-[12px] font-semibold text-white">
                                        <iconify-icon icon="solar:pen-new-square-bold" width="14"></iconify-icon>Log a session
                                    </button>
                                </div>
                            </template>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-3.5 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100" x-text="sessionLearner ? sessionLearner.name : 'Counseling history'"></div>
                            <div class="flex flex-col gap-3">
                                <template x-for="s in sessionRows" :key="s.id">
                                    <div class="rounded-[10px] border border-slate-200 p-3.5 dark:border-slate-700">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-full bg-[#eff6ff] px-2.25 py-0.75 text-[10px] font-bold text-[#0d4c8f]" x-text="s.type"></span>
                                            <span class="text-[11px] text-slate-400"><span x-text="s.date"></span><span x-show="s.counselor" x-text="' · ' + s.counselor"></span></span>
                                            <span x-show="s.case_no" class="text-[11px] text-slate-400" x-text="'· ' + s.case_no"></span>
                                        </div>
                                        <p x-show="s.confidential_notes" class="mt-2 text-[12px] leading-relaxed text-slate-600 dark:text-slate-300" x-text="s.confidential_notes"></p>
                                        <p x-show="!s.confidential_notes" class="mt-2 text-[11.5px] italic text-slate-400">No notes recorded.</p>
                                        <div x-show="s.follow_up_required" class="mt-2 text-[10.5px] font-semibold text-[#a16207]">Follow-up required<span x-show="s.next_action_at" x-text="' · ' + s.next_action_at"></span></div>
                                    </div>
                                </template>
                                <template x-if="!sessionRows.length">
                                    <div class="py-8 text-center text-[12px] text-slate-400">No sessions logged for this learner.</div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ================= CLEARANCE ================= --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex items-start gap-3 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4 py-3.5">
                        <iconify-icon icon="solar:info-circle-bold" width="17" class="mt-0.25 flex-none text-[#1d4ed8]"></iconify-icon>
                        <p class="min-w-50 flex-1 text-[12px] leading-relaxed text-[#1e40af]">
                            Guidance is <strong>one of <span x-text="offices.length"></span></strong> (<span x-text="offices.map(o => o.label).join(', ')"></span>) — clearing your part does not clear the learner overall.
                            Each sign-off is an individual, recorded decision; there is no bulk clear.
                        </p>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="f in ['All', 'Pending Review', 'Requirement Due', 'On Hold', 'Cleared']" :key="f">
                                    <button @click="clearanceFilter = f" :class="clearanceFilter === f ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white' : 'border-slate-200 bg-white text-slate-500 dark:bg-slate-900'" class="rounded-full border px-3 py-1.5 text-[11.5px] font-semibold" x-text="f"></button>
                                </template>
                            </div>
                            <span class="text-[11.5px] text-slate-400" x-text="stats.cleared + ' cleared · ' + stats.pending_clearance + ' outstanding'"></span>
                        </div>
                        <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-230 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Student</th>
                                        <th class="px-3 py-2.5 text-center text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Blocking cases</th>
                                        <th class="px-3 py-2.5 text-center text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Service hours</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Outstanding</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Guidance clearance</th>
                                        <th class="px-5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="l in clearanceRows" :key="l.id">
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5 py-3">
                                                <button @click="openLearner(l.id)" class="text-left font-medium text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300" x-text="l.name"></button>
                                                <div class="text-[11px] text-slate-400"><span x-text="l.student_no"></span> · <span x-text="l.level"></span></div>
                                            </td>
                                            <td class="px-3 py-3 text-center">
                                                <span :class="l.blocking_cases ? 'font-bold text-[#b91c1c]' : 'text-slate-300'" x-text="l.blocking_cases || '—'"></span>
                                            </td>
                                            <td class="px-3 py-3 text-center">
                                                <span x-show="l.service" :class="l.service && l.service.owed ? 'font-semibold text-[#c2410c]' : 'text-slate-500'" x-text="l.service ? (l.service.rendered + ' / ' + l.service.assigned) : ''"></span>
                                                <span x-show="!l.service" class="text-slate-300">—</span>
                                            </td>
                                            <td class="px-3 py-3">
                                                <span class="text-[11.5px] text-slate-500" x-text="l.clearance.reason || '—'"></span>
                                            </td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + l.clearance.bg + ';color:' + l.clearance.fg" x-text="l.clearance.label"></span>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <div class="inline-flex gap-1.5">
                                                    <button x-show="l.clearance.state !== 'cleared'" @click="askClear(l)"
                                                            :class="l.clearance.can_clear ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white' : 'border-[#fde68a] bg-[#fffbeb] text-[#a16207]'"
                                                            class="rounded-[7px] border px-2.5 py-1.5 text-[11.5px] font-semibold"
                                                            x-text="l.clearance.can_clear ? 'Sign off' : 'Override…'"></button>
                                                    <button x-show="l.clearance.state === 'pending_review' || l.clearance.state === 'requirement_due'" @click="askHold(l)" title="Place a Guidance hold" class="rounded-[7px] border border-slate-200 bg-white px-2 py-1.5 text-slate-400 dark:bg-slate-800">
                                                        <iconify-icon icon="solar:lock-keyhole-minimalistic-linear" width="14"></iconify-icon>
                                                    </button>
                                                    <button x-show="l.clearance.state === 'cleared' || l.clearance.state === 'guidance_hold'" @click="askRevert(l)" class="rounded-[7px] border border-[#fecaca] bg-white px-2.5 py-1.5 text-[11.5px] font-semibold text-[#b91c1c]">Withdraw</button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="!clearanceRows.length">
                                        <tr><td colspan="6" class="px-5 py-10 text-center text-[12px] text-slate-400">No learners match this filter.</td></tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ================= GOOD MORAL ================= --}}
                <div x-show="screen === 'moral'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex items-start gap-3 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4 py-3.5">
                        <iconify-icon icon="solar:info-circle-bold" width="17" class="mt-0.25 flex-none text-[#1d4ed8]"></iconify-icon>
                        <p class="min-w-50 flex-1 text-[12px] leading-relaxed text-[#1e40af]">
                            <strong>MMSC policy</strong>, not a DepEd requirement: the Registrar issues a Certificate of Good Moral Character only once Guidance has completed its review.
                            Endorsing <em>is</em> your clearance sign-off — there is no separate endorsement to keep in step with it.
                        </p>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-200 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Reference</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Student</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Purpose</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Guidance position</th>
                                        <th class="px-5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="g in goodMoral" :key="g.id">
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-700 dark:text-slate-300" x-text="g.reference"></div>
                                                <div class="text-[11px] text-slate-400" x-text="g.filed"></div>
                                            </td>
                                            <td class="px-3 py-3">
                                                <button @click="openLearner(g.student_id)" class="text-left font-medium text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300" x-text="g.name"></button>
                                                <div class="text-[11px] text-slate-400" x-text="g.level"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="g.purpose"></td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + g.clearance.bg + ';color:' + g.clearance.fg" x-text="g.clearance.label"></span>
                                                <div x-show="g.clearance.reason" class="mt-1 text-[10.5px] text-slate-400" x-text="g.clearance.reason"></div>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <button x-show="g.clearance.state !== 'cleared'" @click="askClear(find(g.student_id))" class="rounded-[7px] border-none bg-[#0d4c8f] px-2.5 py-1.5 text-[11.5px] font-semibold text-white">Endorse</button>
                                                <span x-show="g.clearance.state === 'cleared'" class="text-[11.5px] font-semibold text-[#15803d]">Endorsed</span>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="!goodMoral.length">
                                        <tr><td colspan="5" class="px-5 py-10 text-center text-[12px] text-slate-400">No Good Moral requests are waiting on Guidance.</td></tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ================= SETTINGS ================= --}}
                <div x-show="screen === 'settings'" x-cloak class="grid max-w-200 grid-cols-1 gap-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="mb-4 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Guidance profile</h3>
                        <div class="flex flex-col gap-3">
                            @foreach ([
                                ['Full name', auth()->user()->name],
                                ['Role', auth()->user()->staff_title ?: 'Guidance Counselor'],
                                ['School email', auth()->user()->email],
                            ] as $f)
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5 dark:border-slate-800">
                                    <span class="text-[11.5px] font-medium text-slate-400">{{ $f[0] }}</span>
                                    <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200">{{ $f[1] }}</span>
                                </div>
                            @endforeach
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-1">
                                <span class="text-[11.5px] font-medium text-slate-400">School year</span>
                                <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="_data.academic_year"></span>
                            </div>
                        </div>
                    </div>

                    {{-- The three policy switches, shown rather than hidden: a
                         counselor should know which rules their school has on. --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="mb-1 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Clearance policy</h3>
                        <p class="mb-4 text-[11.5px] text-slate-400">Set by the school in configuration, not from this screen.</p>
                        <div class="flex flex-col gap-3">
                            <template x-for="p in [
                                { on: policy.require_no_open_case, label: 'Outstanding requirements block sign-off', note: 'When off, they are shown as advice and the counselor decides' },
                                { on: policy.require_exit_interview, label: 'Departing learners owe an exit interview', note: 'Raises a task when a withdrawal is filed' },
                                { on: policy.require_override_reason, label: 'Overriding a requirement needs a reason', note: 'The reason is recorded in the audit log' },
                            ]" :key="p.label">
                                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2.5 dark:border-slate-800">
                                    <div class="min-w-0">
                                        <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="p.label"></div>
                                        <div class="mt-0.25 text-[11px] text-slate-400" x-text="p.note"></div>
                                    </div>
                                    <span class="flex-none rounded-full px-2.25 py-0.75 text-[10px] font-bold" :class="p.on ? 'bg-[#dcfce7] text-[#15803d]' : 'bg-slate-100 text-slate-500'" x-text="p.on ? 'ON' : 'OFF'"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
                <div x-show="screen === 'settings'" x-cloak class="mt-5 max-w-260">
                    <x-account-security heading="My Account" />
                </div>
            </main>
        </div>

        {{-- ================= LEARNER DRAWER ================= --}}
        <template x-if="drawer">
            <div class="fixed inset-0 z-80 flex justify-end">
                <div @click="drawerId = null" class="absolute inset-0 bg-slate-900/40"></div>
                <div class="nsb relative flex h-full w-full max-w-110 flex-col overflow-y-auto bg-white shadow-2xl dark:bg-slate-900">
                    <div class="flex items-start gap-3 bg-[#0D4C8F] px-5 py-4">
                        <div class="min-w-0 flex-1">
                            <div class="text-[15px] font-bold text-white" x-text="drawer.name"></div>
                            <div class="mt-0.5 text-[11px] text-blue-200"><span x-text="drawer.student_no"></span> · <span x-text="drawer.level"></span></div>
                        </div>
                        <button @click="drawerId = null" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-white/10 text-white">
                            <iconify-icon icon="solar:close-circle-linear" width="18"></iconify-icon>
                        </button>
                    </div>

                    <div class="flex flex-col gap-5 p-5">
                        {{-- Administrative clearance summary. No counseling
                             content appears in this drawer at all. --}}
                        <div class="rounded-[10px] border border-slate-200 p-4 dark:border-slate-700">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-[.08em] text-slate-400">Guidance clearance</span>
                                <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + drawer.clearance.bg + ';color:' + drawer.clearance.fg" x-text="drawer.clearance.label"></span>
                            </div>
                            <p class="text-[11.5px] text-slate-500" x-text="drawer.clearance.reason || 'No outstanding Guidance requirement.'"></p>
                            <div x-show="drawer.clearance.cleared_at" class="mt-1.5 text-[10.5px] text-slate-400">
                                Cleared <span x-text="drawer.clearance.cleared_at"></span><span x-show="drawer.clearance.cleared_by" x-text="' by ' + drawer.clearance.cleared_by"></span>
                            </div>
                        </div>

                        <div>
                            <div class="mb-2 flex items-center justify-between">
                                <span class="text-[10px] font-bold uppercase tracking-[.08em] text-slate-400">Requirements</span>
                                <button @click="openReqForm(drawer.id)" class="rounded-[7px] border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-[#0d4c8f] dark:bg-slate-800">Assign</button>
                            </div>
                            <div class="flex flex-col gap-2">
                                <template x-for="r in drawer.requirements" :key="r.id">
                                    <div class="rounded-[9px] border border-slate-200 p-3 dark:border-slate-700">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-[12px] font-semibold text-slate-700 dark:text-slate-200" x-text="r.kind_label"></span>
                                            <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold" :style="'background:' + r.status_bg + ';color:' + r.status_fg" x-text="r.status_label"></span>
                                        </div>
                                        <div class="mt-1 text-[11.5px] text-slate-500" x-text="r.title"></div>
                                        <div x-show="r.has_hours" class="mt-1 text-[11px] font-semibold" :class="r.hours_owed ? 'text-[#c2410c]' : 'text-[#15803d]'">
                                            <span x-text="r.rendered_hours + ' of ' + r.assigned_hours + ' hours'"></span>
                                        </div>
                                        <div x-show="r.outstanding" class="mt-2 flex gap-1.5">
                                            <button x-show="r.has_hours" @click="openHours(r)" class="rounded-[6px] border border-slate-200 bg-white px-2 py-1 text-[10.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">Record hours</button>
                                            <button x-show="!r.has_hours" @click="completeReq(r.id)" class="rounded-[6px] border border-slate-200 bg-white px-2 py-1 text-[10.5px] font-semibold text-[#15803d] dark:bg-slate-800">Mark complete</button>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!drawer.requirements.length">
                                    <div class="rounded-[9px] border border-dashed border-slate-200 py-4 text-center text-[11.5px] text-slate-400 dark:border-slate-700">Nothing outstanding.</div>
                                </template>
                            </div>
                        </div>

                        <div class="flex gap-2">
                            <button @click="openCaseForm(drawer.id)" class="flex h-9 flex-1 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white text-[12px] font-semibold text-[#0d4c8f] dark:bg-slate-800">
                                <iconify-icon icon="solar:folder-with-files-bold" width="14"></iconify-icon>Open a case
                            </button>
                            <button @click="drawerId = null; openSessionForm(drawer.id)" class="flex h-9 flex-1 items-center justify-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] text-[12px] font-semibold text-white">
                                <iconify-icon icon="solar:chat-round-line-bold" width="14"></iconify-icon>Log a session
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- ================= MODALS ================= --}}

        {{-- Open a case --}}
        <template x-if="caseOpen && drawer">
            <div class="fixed inset-0 z-90 flex items-center justify-center p-4">
                <div @click="caseOpen = false" class="absolute inset-0 bg-slate-900/45"></div>
                <div class="nsb relative max-h-[90vh] w-full max-w-125 overflow-y-auto rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <div class="text-[14px] font-semibold text-slate-900 dark:text-slate-100">Open a guidance case</div>
                        <div class="text-[11px] text-slate-400" x-text="drawer.name"></div>
                    </div>
                    <div class="flex flex-col gap-3.5 p-5">
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Category</label>
                            <select x-model="caseForm.category" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <template x-for="c in options.case_categories" :key="c"><option :value="c" x-text="c"></option></template>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Incident summary</label>
                            <input x-model="caseForm.incident" maxlength="180" placeholder="One administrative line" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <p class="mt-1 text-[10.5px] text-slate-400">Other offices read this line. Keep counseling detail out of it — that belongs in a session note.</p>
                        </div>
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Referred by</label>
                            <input x-model="caseForm.referred_by" placeholder="Adviser, parent, self-referral…" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        </div>
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Clearance impact</label>
                            <select x-model="caseForm.clearance_impact" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <template x-for="i in options.impacts" :key="i.key"><option :value="i.key" x-text="i.label"></option></template>
                            </select>
                            <p class="mt-1 text-[10.5px] text-slate-400">Defaults to none. A case is a record; it holds a clearance only if you say it does.</p>
                        </div>
                        <div x-show="caseForm.clearance_impact === 'hold'">
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Hold reason</label>
                            <input x-model="caseForm.hold_reason" maxlength="180" placeholder="What another office should tell the family" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        </div>
                        <div x-show="formError" class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="caseOpen = false" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="submitCase()" :disabled="busy || !caseForm.incident" class="h-9.5 rounded-lg border-none bg-[#0d4c8f] px-4 text-[12.5px] font-semibold text-white disabled:bg-slate-200 disabled:text-slate-400">Open case</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Log a session --}}
        <template x-if="sesOpen">
            <div class="fixed inset-0 z-90 flex items-center justify-center p-4">
                <div @click="sesOpen = false" class="absolute inset-0 bg-slate-900/45"></div>
                <div class="nsb relative max-h-[90vh] w-full max-w-125 overflow-y-auto rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <div class="text-[14px] font-semibold text-slate-900 dark:text-slate-100">Log a counseling session</div>
                        <div class="text-[11px] text-slate-400" x-text="sessionLearner ? sessionLearner.name : ''"></div>
                    </div>
                    <div class="flex flex-col gap-3.5 p-5">
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Session type</label>
                            <select x-model="sesForm.session_type" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <template x-for="t in options.session_types" :key="t"><option :value="t" x-text="t"></option></template>
                            </select>
                            <p x-show="sesForm.session_type === 'Exit interview'" class="mt-1 text-[10.5px] text-[#15803d]">This closes the learner's exit interview task.</p>
                        </div>
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Service classification (optional)</label>
                            <input x-model="sesForm.service_classification" placeholder="How this session is classified for reporting" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        </div>
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Confidential notes</label>
                            <textarea x-model="sesForm.confidential_notes" rows="5" placeholder="Visible to the Guidance Office only" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                            <p class="mt-1 text-[10.5px] text-[#b91c1c]">Never shown to another office, to the family, or in a clearance reason.</p>
                        </div>
                        <label class="flex items-center gap-2 text-[12px] text-slate-600 dark:text-slate-300">
                            <input type="checkbox" x-model="sesForm.follow_up_required" class="h-4 w-4"> Follow-up required
                        </label>
                        <div x-show="formError" class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="sesOpen = false" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="submitSession()" :disabled="busy" class="h-9.5 rounded-lg border-none bg-[#0d4c8f] px-4 text-[12.5px] font-semibold text-white">Log session</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Assign a requirement --}}
        <template x-if="reqOpen && drawer">
            <div class="fixed inset-0 z-90 flex items-center justify-center p-4">
                <div @click="reqOpen = false" class="absolute inset-0 bg-slate-900/45"></div>
                <div class="relative w-full max-w-115 rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <div class="text-[14px] font-semibold text-slate-900 dark:text-slate-100">Assign a requirement</div>
                        <div class="text-[11px] text-slate-400" x-text="drawer.name"></div>
                    </div>
                    <div class="flex flex-col gap-3.5 p-5">
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Kind</label>
                            <select x-model="reqForm.kind" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <template x-for="k in options.requirement_kinds" :key="k.key"><option :value="k.key" x-text="k.label"></option></template>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Title</label>
                            <input x-model="reqForm.title" maxlength="180" placeholder="What the learner has to do" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        </div>
                        <div x-show="reqHasHours">
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Assigned hours</label>
                            <input x-model="reqForm.assigned_hours" type="number" min="1" max="500" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            <p class="mt-1 text-[10.5px] text-slate-400">Only community service carries hours, and only where a school intervention actually assigned them.</p>
                        </div>
                        <div x-show="formError" class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="reqOpen = false" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="submitReq()" :disabled="busy || !reqForm.title" class="h-9.5 rounded-lg border-none bg-[#0d4c8f] px-4 text-[12.5px] font-semibold text-white disabled:bg-slate-200 disabled:text-slate-400">Assign</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Record hours --}}
        <template x-if="hoursOpen">
            <div class="fixed inset-0 z-90 flex items-center justify-center p-4">
                <div @click="hoursOpen = false" class="absolute inset-0 bg-slate-900/45"></div>
                <div class="relative w-full max-w-100 rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="border-b border-slate-100 px-5 py-4 text-[14px] font-semibold text-slate-900 dark:border-slate-800 dark:text-slate-100">Record service hours</div>
                    <div class="flex flex-col gap-3 p-5">
                        <input x-model="hoursValue" type="number" min="0" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        <p class="text-[10.5px] text-slate-400">Total hours rendered so far. Reaching the assigned total settles the requirement.</p>
                        <div x-show="formError" class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="hoursOpen = false" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="submitHours()" :disabled="busy" class="h-9.5 rounded-lg border-none bg-[#0d4c8f] px-4 text-[12.5px] font-semibold text-white">Save</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- Clearance confirm --}}
        <template x-if="confirm">
            <div class="fixed inset-0 z-90 flex items-center justify-center p-4">
                <div @click="confirm = null" class="absolute inset-0 bg-slate-900/45"></div>
                <div class="nsb relative max-h-[90vh] w-full max-w-120 overflow-y-auto rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <iconify-icon :icon="confirm.kind === 'clear' ? 'solar:verified-check-bold' : (confirm.kind === 'hold' ? 'solar:lock-keyhole-minimalistic-bold' : 'solar:undo-left-round-bold')"
                                      width="19" class="flex-none" :style="'color:' + (confirm.kind === 'clear' ? '#15803d' : '#b91c1c')"></iconify-icon>
                        <div class="min-w-0 flex-1">
                            <div class="text-[14px] font-semibold text-slate-900 dark:text-slate-100"
                                 x-text="confirm.kind === 'clear' ? 'Issue Guidance clearance?' : (confirm.kind === 'hold' ? 'Place a Guidance hold?' : 'Withdraw this Guidance decision?')"></div>
                            <div class="text-[11px] text-slate-400"><span x-text="confirm.learner.name"></span> · <span x-text="confirm.learner.student_no"></span></div>
                        </div>
                    </div>
                    <div class="flex flex-col gap-3.5 p-5">
                        <p class="text-[12px] leading-relaxed text-slate-500"
                           x-text="confirm.kind === 'clear'
                               ? 'This records the Guidance Office\'s sign-off. It is one of the offices required — the learner is not cleared overall until the rest have signed.'
                               : (confirm.kind === 'hold'
                                   ? 'The reason is shown to other offices and to the family. Keep it administrative — no counseling detail.'
                                   : 'Something may already have relied on this decision. Say why you are withdrawing it.')"></p>

                        {{-- Outstanding obligations, named. Reachable now — in
                             the mockup this branch could never render. --}}
                        <template x-if="confirm.kind === 'clear' && confirm.learner.clearance.obligations.length">
                            <div class="rounded-[9px] border border-[#fde68a] bg-[#fffbeb] px-3.5 py-3">
                                <div class="text-[11.5px] font-semibold text-[#92400e]">Still outstanding</div>
                                <ul class="mt-1 list-inside list-disc text-[11.5px] text-[#a16207]">
                                    <template x-for="o in confirm.learner.clearance.obligations" :key="o.type + o.id">
                                        <li x-text="o.reason"></li>
                                    </template>
                                </ul>
                            </div>
                        </template>

                        <template x-if="confirm.kind === 'clear' && confirmNeedsReason">
                            <div>
                                <label class="mb-1.5 block text-[11.5px] font-semibold text-[#b91c1c]">Override reason — required</label>
                                <div class="flex flex-col gap-1.5">
                                    <template x-for="r in options.override_reasons" :key="r">
                                        <button @click="confirmReason = r" :class="confirmReason === r ? 'border-[#0d4c8f] bg-[#eff6ff] text-[#0d4c8f]' : 'border-slate-200 bg-white text-slate-600 dark:bg-slate-800'" class="rounded-[8px] border px-3 py-2 text-left text-[12px] font-medium" x-text="r"></button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <template x-if="confirm.kind !== 'clear'">
                            <div>
                                <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Reason</label>
                                <textarea x-model="confirmReason" rows="3" maxlength="180" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                            </div>
                        </template>

                        <div x-show="formError" class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="confirm = null" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="commitConfirm()" :disabled="!confirmReady || busy"
                                :class="confirmReady ? (confirm.kind === 'clear' ? 'bg-[#15803d]' : 'bg-[#b91c1c]') + ' text-white' : 'bg-slate-100 text-slate-300 cursor-not-allowed'"
                                class="h-9.5 rounded-lg border-none px-4 text-[12.5px] font-semibold"
                                x-text="confirm.kind === 'clear' ? 'Confirm clearance' : (confirm.kind === 'hold' ? 'Place hold' : 'Withdraw')"></button>
                    </div>
                </div>
            </div>
        </template>

        {{-- TOAST --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 z-[500] -translate-x-1/2 rounded-[10px] px-4.5 py-3 text-[12.5px] font-medium text-white shadow-lg"
             :class="toastError ? 'bg-[#b91c1c]' : 'bg-slate-800'" x-text="toast"></div>
    </div>
</x-layout>
