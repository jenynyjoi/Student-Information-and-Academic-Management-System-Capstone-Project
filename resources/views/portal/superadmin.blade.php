@php
/*
|--------------------------------------------------------------------------
| SUPER ADMINISTRATOR PORTAL — the IT owner's ground
|--------------------------------------------------------------------------
|
| Four things live here and nowhere else in the system:
|
|   Database Backups     the database's own safety net. Admin's health check
|                        can say whether a backup exists; it cannot take one,
|                        and it certainly cannot put one back.
|   Security Policy      the school's sign-in rules. Admin has always REPORTED
|                        who is out of compliance with a 2FA rule; nothing
|                        anywhere SET the rule. This is that missing half.
|   Security Incidents   the DPA record. Its own lifecycle — containment,
|                        investigation, a notifiability decision — which a
|                        filtered view of an append-only log cannot carry.
|   Rollover Recovery    reversing a corrupted year-end run as DATA. Never a
|                        re-decision of who was promoted.
|
| WHAT IT LINKS TO RATHER THAN REBUILDS, because one implementation with two
| entrances is the rule this codebase follows everywhere:
|
|   Creating an Administrator  -> admin.accounts.super, already built, already
|                                 audited at warning with a written reason.
|   Creating ordinary staff    -> the Admin flow, with its temporary password,
|                                 must_change_password and activation email.
|   The permission matrix      -> one grid, in Admin. A Super Administrator's
|                                 privilege is seeing the Administrator column
|                                 UNLOCKED within it, not a second matrix.
|   The audit trail            -> one append-only log. The Security Log screen
|                                 here is a FILTER over it, the same move the
|                                 Admin Security panel makes for account hygiene.
|
| The chrome is deliberately dark navy with a yellow accent — the visual signal
| that this is the role sitting above Admin. That was true of the mockup and is
| kept.
|
| Only the Overview is seeded; every other screen is fetched on first open.
*/

$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['key' => 'overview', 'label' => 'Overview', 'icon' => 'solar:widget-5-bold'],
    ]],
    ['title' => 'System', 'items' => [
        ['key' => 'system', 'label' => 'System Information', 'icon' => 'solar:server-square-bold'],
        ['key' => 'policy', 'label' => 'Security Policy', 'icon' => 'solar:shield-keyhole-bold'],
        ['key' => 'health', 'label' => 'System Health', 'icon' => 'solar:pulse-bold'],
    ]],
    ['title' => 'Recovery', 'items' => [
        ['key' => 'backups', 'label' => 'Database Backups', 'icon' => 'solar:cloud-upload-bold'],
        ['key' => 'rollover', 'label' => 'Rollover Recovery', 'icon' => 'solar:restart-square-bold'],
    ]],
    ['title' => 'Security', 'items' => [
        ['key' => 'incidents', 'label' => 'Security Incidents', 'icon' => 'solar:danger-triangle-bold'],
        ['key' => 'log', 'label' => 'Security Log', 'icon' => 'solar:document-text-bold'],
        ['key' => 'accounts', 'label' => 'Accounts & Access', 'icon' => 'solar:users-group-two-rounded-bold'],
    ]],
];

$titles = [
    'overview' => ['System Overview', 'What is running, what is not, and what needs a decision'],
    'system' => ['System Information', 'The infrastructure this school runs on'],
    'policy' => ['Security Policy', 'The sign-in rules — and which of them actually enforce'],
    'health' => ['System Health', 'Every dependency, checked rather than asserted'],
    'backups' => ['Database Backups', 'The safety net, and putting it back'],
    'rollover' => ['Rollover Recovery', 'Reversing a corrupted year-end run as data — never a promotion'],
    'incidents' => ['Security Incidents', 'The record. A security alert is not automatically a breach'],
    'log' => ['Security Log', 'The one audit trail, filtered to infrastructure events'],
    'accounts' => ['Accounts & Access', 'Unlock somebody. Accounts and roles are managed in the Admin portal'],
];
@endphp
<x-layout title="myMMSC Super Admin" body-class="font-poppins">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
        <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    </x-slot:head>

    <script>
        function superAdminData() {
            return {
                screen: 'overview',
                collapsed: false, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
                userMenuOpen: false,
                csrfToken: document.querySelector('meta[name="csrf-token"]').content,
                toast: '', toastTimer: null,

                overview: @json($overviewRaw),
                system: @json($systemRaw),
                policy: @json($policyRaw),
                backups: @json($backupsRaw),
                rollover: @json($rolloverRaw),
                accounts: @json($accountsRaw),
                log: @json($logRaw),
                incidents: @json($incidentsRaw),
                health: @json($healthRaw),

                titles: @json($titles),

                /* ---- lazy screens, per source ---- */
                sources: {
                    overview: ['syncOverview'],
                    system: ['syncSystem'],
                    policy: ['syncPolicy'],
                    health: ['syncHealth'],
                    backups: ['syncBackups'],
                    rollover: ['syncRollover'],
                    incidents: ['syncIncidents'],
                    log: ['syncLog'],
                    accounts: ['syncAccounts'],
                },
                srcLoaded: {}, srcBusy: {}, srcFailed: {},

                async ensure(screen, force = false) {
                    const jobs = (this.sources[screen] || []).filter(j =>
                        !this.srcBusy[j] && (force || (!this.srcLoaded[j] && !this.srcFailed[j]))
                    );
                    if (!jobs.length) return;
                    await Promise.all(jobs.map(async job => {
                        this.srcBusy[job] = true; this.srcFailed[job] = false;
                        try {
                            const ok = await this[job]();
                            if (ok === false) { this.srcFailed[job] = true; } else { this.srcLoaded[job] = true; }
                        } catch (e) { this.srcFailed[job] = true; }
                        finally { this.srcBusy[job] = false; }
                    }));
                },
                retry(s) { this.ensure(s, true); },
                loadingSrc(j) { return !!this.srcBusy[j] && !this.srcLoaded[j]; },
                loading(s) { return (this.sources[s] || []).some(j => this.loadingSrc(j)); },
                failed(s) { return (this.sources[s] || []).some(j => this.srcFailed[j] && !this.srcBusy[j]); },

                async getJson(url) {
                    try { const r = await fetch(url, { headers: { 'Accept': 'application/json' } }); return r.ok ? await r.json() : null; }
                    catch (e) { return null; }
                },

                async syncOverview() { const d = await this.getJson('{{ route('superadmin.sync.overview') }}'); if (!d) return false; this.overview = d; return true; },
                async syncSystem() { const d = await this.getJson('{{ route('superadmin.sync.system') }}'); if (!d) return false; this.system = d; return true; },
                async syncPolicy() {
                    const d = await this.getJson('{{ route('superadmin.sync.policy') }}');
                    if (!d) return false;
                    this.policy = d; this.loadPolicyDraft();
                    return true;
                },
                async syncHealth() { const d = await this.getJson('{{ route('superadmin.sync.health') }}'); if (!d) return false; this.health = d; return true; },
                async syncBackups() { const d = await this.getJson('{{ route('superadmin.sync.backups') }}'); if (!d) return false; this.backups = d; return true; },
                async syncRollover() { const d = await this.getJson('{{ route('superadmin.sync.rollover') }}'); if (!d) return false; this.rollover = d; return true; },
                async syncIncidents() { const d = await this.getJson('{{ route('superadmin.sync.incidents') }}'); if (!d) return false; this.incidents = d; return true; },
                async syncAccounts() { const d = await this.getJson('{{ route('superadmin.sync.accounts') }}'); if (!d) return false; this.accounts = d; return true; },
                async syncLog() {
                    const p = new URLSearchParams();
                    if (this.logKind && this.logKind !== 'All') p.set('kind', this.logKind);
                    if (this.logQuery.trim()) p.set('q', this.logQuery.trim());
                    const d = await this.getJson('{{ route('superadmin.sync.log') }}' + (p.toString() ? '?' + p : ''));
                    if (!d) return false;
                    this.log = d;
                    return true;
                },

                init() {
                    this.ensure(this.screen);
                    this.$watch('screen', s => this.ensure(s));
                },

                go(s) { this.screen = s; this.userMenuOpen = false; this.mobileSidebarOpen = false; },
                get navExpanded() { return !this.collapsed || this.sidebarHover; },
                sidebarMouseEnter() {
                    if (!this.collapsed) return;
                    clearTimeout(this.sidebarHoverTimer);
                    this.sidebarHoverTimer = setTimeout(() => { this.sidebarHover = true; }, 150);
                },
                sidebarMouseLeave() { clearTimeout(this.sidebarHoverTimer); this.sidebarHover = false; },
                get pageTitle() { return (this.titles[this.screen] || ['Super Admin'])[0]; },
                get pageSubtitle() { return (this.titles[this.screen] || ['', ''])[1]; },
                flash(m) { this.toast = m; clearTimeout(this.toastTimer); this.toastTimer = setTimeout(() => { this.toast = ''; }, 3600); },

                busy: false, errors: {},
                err(f) { return (this.errors[f] || [])[0] || ''; },
                async post(url, body, method = 'POST') {
                    if (this.busy) return null;
                    this.busy = true; this.errors = {};
                    try {
                        const res = await fetch(url, {
                            method,
                            headers: { 'X-CSRF-TOKEN': this.csrfToken, 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify(body || {}),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.errors = data.errors || {};
                            this.flash(Object.values(data.errors || {}).flat()[0] || data.message || 'That could not be done.');
                            return null;
                        }
                        if (data.backups) this.backups = data.backups;
                        if (data.rollover) this.rollover = data.rollover;
                        if (data.incidents) this.incidents = data.incidents;
                        if (data.policy) { this.policy = data.policy; this.loadPolicyDraft(); }
                        if (data.message) this.flash(data.message);
                        return data;
                    } catch (e) { this.flash('Could not reach the server.'); return null; }
                    finally { this.busy = false; }
                },

                tone(t) {
                    return { ok: '#16a34a', warn: '#f29c35', fail: '#ef4444', unknown: '#94a3b8' }[t] || '#94a3b8';
                },
                severityColor(s) {
                    return { warning: '#a16207', critical: '#b91c1c', danger: '#b91c1c', success: '#15803d' }[s] || '#475569';
                },

                /* ================= SECURITY POLICY ================= */
                policyDraft: {},
                acknowledgeRollout: false,
                loadPolicyDraft() { this.policyDraft = Object.assign({}, this.policy.values || {}); this.acknowledgeRollout = false; },
                async savePolicy() {
                    await this.post('{{ route('superadmin.policy.update') }}', {
                        require_2fa_for_privileged: !!this.policyDraft.require_2fa_for_privileged,
                        acknowledge_rollout: !!this.acknowledgeRollout,
                        failed_login_threshold: this.policyDraft.failed_login_threshold === '' ? null : this.policyDraft.failed_login_threshold,
                        session_timeout_minutes: this.policyDraft.session_timeout_minutes === '' ? null : this.policyDraft.session_timeout_minutes,
                        password_min_length: Number(this.policyDraft.password_min_length || 8),
                        password_requires_upper: !!this.policyDraft.password_requires_upper,
                        password_requires_number: !!this.policyDraft.password_requires_number,
                    }, 'PATCH');
                },

                /* ================= BACKUPS ================= */
                async takeBackup() { await this.post('{{ route('superadmin.backups.store') }}', {}); },
                async verifyBackup(b) { await this.post('{{ url('superadmin/backups') }}/' + b.id + '/verify', {}); },

                restoreOf: null, restoreForm: { reason: '', acknowledged: false },
                openRestore(b) { this.restoreOf = b; this.restoreForm = { reason: '', acknowledged: false }; this.errors = {}; },
                async confirmRestore() {
                    if (!this.restoreOf) return;
                    const data = await this.post('{{ url('superadmin/backups') }}/' + this.restoreOf.id + '/restore', this.restoreForm);
                    if (data) this.restoreOf = null;
                },

                /* ================= ROLLOVER RECOVERY ================= */
                reverseOf: null, reverseReason: '',
                openReverse(r) { this.reverseOf = r; this.reverseReason = ''; this.errors = {}; },
                async confirmReverse() {
                    if (!this.reverseOf) return;
                    const data = await this.post('{{ url('superadmin/rollover') }}/' + this.reverseOf.id + '/reverse', { reason: this.reverseReason });
                    if (data) this.reverseOf = null;
                },

                /* ================= INCIDENTS ================= */
                incOpen: false,
                incForm: { type: '', severity: 'warning', discovered_at: '', description: '', affected_scope: '' },
                openIncident() {
                    const now = new Date();
                    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
                    this.incForm = { type: '', severity: 'warning', discovered_at: now.toISOString().slice(0, 16), description: '', affected_scope: '' };
                    this.errors = {};
                    this.incOpen = true;
                },
                async createIncident() {
                    const data = await this.post('{{ route('superadmin.incidents.store') }}', this.incForm);
                    if (data) this.incOpen = false;
                },

                incDrawerId: null,
                get incDrawer() { return (this.incidents.rows || []).find(i => i.id === this.incDrawerId) || null; },
                openDrawer(i) { this.incDrawerId = i.id; this.errors = {}; this.incStatus = i.status; this.incNote = ''; this.notifReason = ''; },

                incStatus: '', incNote: '',
                async saveIncidentStatus() {
                    if (!this.incDrawer) return;
                    await this.post('{{ url('superadmin/incidents') }}/' + this.incDrawer.id + '/status', { status: this.incStatus, note: this.incNote }, 'PATCH');
                    this.incNote = '';
                },

                incContainment: '', incResolution: '',
                async saveIncidentAction() {
                    if (!this.incDrawer) return;
                    await this.post('{{ url('superadmin/incidents') }}/' + this.incDrawer.id + '/action', {
                        containment_action: this.incContainment || null,
                        resolution: this.incResolution || null,
                    }, 'PATCH');
                    this.incContainment = ''; this.incResolution = '';
                },

                notifReason: '',
                async decideNotifiability(notifiable) {
                    if (!this.incDrawer) return;
                    await this.post('{{ url('superadmin/incidents') }}/' + this.incDrawer.id + '/notifiability', {
                        notifiable, reason: this.notifReason,
                    }, 'PATCH');
                },

                notifStatus: '', notifNote: '',
                async saveNotification() {
                    if (!this.incDrawer) return;
                    await this.post('{{ url('superadmin/incidents') }}/' + this.incDrawer.id + '/notification', {
                        notification_status: this.notifStatus, notification_note: this.notifNote || null,
                    }, 'PATCH');
                },

                /* ================= LOG ================= */
                logKind: 'All', logQuery: '', logTimer: null,
                onLogFilter() {
                    clearTimeout(this.logTimer);
                    this.logTimer = setTimeout(() => { this.srcLoaded['syncLog'] = false; this.ensure('log', true); }, 300);
                },

                /* ================= ACCOUNTS ================= */
                accQuery: '',
                get accountRows() {
                    const q = this.accQuery.trim().toLowerCase();
                    const all = (this.accounts.staff || []).concat(this.accounts.family || []);
                    return q ? all.filter(a => (a.name + ' ' + a.email + ' ' + a.role_label).toLowerCase().includes(q)) : all;
                },
                async unlock(a) {
                    const data = await this.post('{{ url('admin/accounts') }}/' + a.id + '/status', { status: 'Active' }, 'PATCH');
                    if (data) { this.srcLoaded['syncAccounts'] = false; await this.ensure('accounts', true); this.flash(a.name + ' unlocked.'); }
                },
                async resetPassword(a) {
                    const data = await this.post('{{ url('admin/accounts') }}/' + a.id + '/reset-password', {});
                    if (data) this.credential = { name: a.name, password: data.temporary_password };
                },
                credential: null,

                async recheckHealth() {
                    this.srcLoaded['syncHealth'] = false;
                    await this.ensure('health', true);
                    this.srcLoaded['syncOverview'] = false;
                    await this.ensure('overview', true);
                    this.flash('Checks re-run.');
                },
            };
        }
    </script>
    <div x-data="superAdminData()" class="flex h-screen overflow-hidden bg-[#f7f9fc] dark:bg-slate-900 text-slate-800 dark:text-slate-100">

        <div x-show="mobileSidebarOpen" x-cloak x-transition.opacity @click="mobileSidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

        {{-- SIDEBAR — permanently dark navy with a yellow accent, the visual
             signal that this is the role sitting above Admin. Same two-layer
             hover shell every other portal uses. --}}
        <aside
            :class="[collapsed ? 'lg:w-[76px]' : 'lg:w-[250px]', mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
            @mouseenter="sidebarMouseEnter()" @mouseleave="sidebarMouseLeave()"
            class="fixed inset-y-0 left-0 z-50 w-[250px] flex-none transition-[width,transform] duration-200 ease-out lg:relative lg:inset-auto lg:z-auto lg:overflow-visible"
        >
            <div
                :class="(collapsed && sidebarHover) ? 'lg:absolute lg:inset-y-0 lg:left-0 lg:w-[250px] lg:shadow-2xl' : 'w-full'"
                class="relative z-10 flex h-full flex-col border-r border-slate-800 bg-gradient-to-b from-[#0b1224] to-[#111827] transition-[width] duration-150 ease-out"
            >
                <div :class="!navExpanded ? 'lg:justify-center lg:px-0' : ''" class="h-17 flex flex-none items-center gap-2.5 px-4">
                    <x-mmsc-logo class="h-10 w-10 flex-none" />
                    <div :class="!navExpanded ? 'lg:hidden' : ''" class="flex min-w-0 flex-1 flex-col leading-[1.15]">
                        <span class="text-lg font-bold tracking-tight text-white">MMSC</span>
                        <span class="text-[11px] font-semibold text-[#fde047]">Super Admin</span>
                    </div>
                    <button @click="mobileSidebarOpen = false" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-transparent text-slate-400 lg:hidden">
                        <iconify-icon icon="solar:close-circle-linear" width="20"></iconify-icon>
                    </button>
                </div>

                <nav class="nsb flex flex-1 flex-col gap-0.5 overflow-y-auto p-3">
                    @foreach ($navGroups as $group)
                        <div class="mb-1.5 flex flex-col gap-0.5">
                            <div x-show="navExpanded" x-cloak class="flex items-center gap-2 px-3 pb-1.5 pt-2.5">
                                <span class="whitespace-nowrap text-[10px] font-bold uppercase tracking-[.11em] text-slate-500">{{ $group['title'] }}</span>
                                <span class="h-px flex-1 bg-slate-700/60"></span>
                            </div>
                            <div x-show="!navExpanded" x-cloak class="mx-2 my-1.5 h-px bg-slate-700/60"></div>
                            @foreach ($group['items'] as $item)
                                <button
                                    @click="go('{{ $item['key'] }}')"
                                    :class="[screen === '{{ $item['key'] }}' ? 'bg-white/10 text-white' : 'bg-transparent text-slate-400', navExpanded ? 'justify-start px-3' : 'justify-center px-0']"
                                    class="group relative flex h-10 w-full items-center gap-3 rounded-lg border-none text-left text-[13.5px] font-medium"
                                >
                                    <iconify-icon icon="{{ $item['icon'] }}" width="18" class="flex-none" :style="screen === '{{ $item['key'] }}' ? 'color:#fde047' : 'color:#64748b'"></iconify-icon>
                                    <span x-show="navExpanded" x-cloak class="flex-1 truncate">{{ $item['label'] }}</span>
                                    <span x-show="collapsed && !sidebarHover" x-cloak class="pointer-events-none absolute left-full top-1/2 z-[70] ml-2 -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-800 px-2.5 py-1.5 text-[11.5px] font-semibold text-white opacity-0 shadow-lg transition-opacity duration-150 group-hover:opacity-100">{{ $item['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endforeach

                    {{-- What this portal is for, and what it hands back to Admin. --}}
                    <div x-show="navExpanded" x-cloak class="mt-auto rounded-[10px] border border-slate-700/60 bg-white/5 p-3">
                        <div class="text-[10px] font-bold uppercase tracking-wide text-[#fde047]">Scope of this portal</div>
                        <p class="m-0 mt-1.5 text-[10.5px] leading-relaxed text-slate-400">
                            Infrastructure — backups, sign-in rules, incidents, recovery.
                            Accounts, roles and school configuration are managed in the Administrator portal, which you already see in full.
                        </p>
                        <a href="{{ route('admin.portal') }}" class="mt-2.5 flex items-center gap-1.5 text-[11px] font-semibold text-[#fde047] no-underline">
                            <iconify-icon icon="solar:arrow-right-up-linear" width="13"></iconify-icon>Open the Administrator portal
                        </a>
                    </div>
                </nav>

                <div class="hidden border-t border-slate-700/60 p-3 lg:flex" :class="navExpanded ? 'justify-start' : 'justify-center'">
                    <button @click="collapsed = !collapsed" class="flex h-8 w-8 flex-none items-center justify-center rounded-[9px] border border-slate-700 bg-white/5 text-slate-400">
                        <iconify-icon :icon="collapsed ? 'solar:sidebar-minimalistic-linear' : 'solar:sidebar-code-linear'" width="16"></iconify-icon>
                    </button>
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
            <header class="min-h-16 flex flex-none flex-wrap items-center justify-between gap-y-2.5 border-b border-slate-800 bg-gradient-to-br from-[#0b1224] to-[#111827] px-3 py-3 sm:px-6">
                <div class="flex min-w-[150px] flex-1 items-center gap-2.5 sm:min-w-[220px]">
                    <button @click="mobileSidebarOpen = true" class="flex h-9 w-9 flex-none items-center justify-center rounded-lg border-none bg-white/10 text-white lg:hidden">
                        <iconify-icon icon="solar:hamburger-menu-linear" width="20"></iconify-icon>
                    </button>
                    <div class="min-w-0">
                        <h1 class="m-0 truncate text-base font-bold text-white" x-text="pageTitle"></h1>
                        <p class="mb-0 mt-0.5 truncate text-xs text-slate-400" x-text="pageSubtitle"></p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-3">
                    <a href="{{ route('admin.portal') }}" class="hidden items-center gap-1.5 rounded-lg border border-white/20 bg-white/10 px-3 py-1.75 text-[11.5px] font-semibold text-white no-underline sm:flex">
                        <iconify-icon icon="solar:shield-user-bold" width="14" style="color:#fde047"></iconify-icon>Administrator portal
                    </a>
                    <div class="relative">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-lg border-none bg-white/10 px-2.5 py-1.5">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#fde047] text-[11px] font-bold text-[#0b1224]">{{ collect(explode(' ', auth()->user()->name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}</span>
                            <span class="hidden text-[12.5px] font-semibold text-white sm:inline">{{ auth()->user()->name }}</span>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="12" class="text-slate-400"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak @click.outside="userMenuOpen = false" x-transition class="absolute right-0 top-11 z-60 w-52 rounded-[10px] border border-slate-700 bg-slate-800 p-1.5 shadow-lg">
                            <div class="px-2.5 pb-1.5 pt-1.5 text-[10px] font-bold uppercase tracking-wide text-slate-500">Signed in as Super Administrator</div>
                            

                            <x-two-factor-menu-item :dark="true" />

                            <button type="submit" form="logout-form" class="flex w-full items-center gap-2.25 rounded-[7px] px-2.5 py-2 text-left text-[12.5px] font-medium text-[#f87171]">
                                <iconify-icon icon="solar:logout-3-linear" width="15"></iconify-icon>Sign out
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>

            <main class="nsb flex-1 overflow-y-auto p-3 sm:p-4 lg:p-6">
                {{-- Shared loader / failed state --}}
                <template x-for="s in ['overview','system','policy','health','backups','rollover','incidents','log','accounts']" :key="'ld-'+s">
                    <div x-show="screen === s && loading(s)" x-cloak class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <div class="mb-4 flex items-center gap-2.5">
                            <svg class="h-4 w-4 flex-none animate-spin text-[#0d4c8f]" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-20"></circle>
                                <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                            </svg>
                            <p class="m-0 text-[13px] font-semibold text-slate-700 dark:text-slate-200">Loading…</p>
                        </div>
                        <div class="space-y-2.5" aria-hidden="true">
                            <template x-for="w in [72,58,65,48,68]" :key="w">
                                <div class="h-3 animate-pulse rounded bg-slate-100 dark:bg-slate-800" :style="'width:'+w+'%'"></div>
                            </template>
                        </div>
                    </div>
                </template>

                <template x-for="s in ['overview','system','policy','health','backups','rollover','incidents','log','accounts']" :key="'fl-'+s">
                    <div x-show="screen === s && failed(s)" x-cloak class="rounded-xl border border-[#fecaca] bg-[#fef2f2] p-5">
                        <div class="flex flex-wrap items-center gap-3">
                            <iconify-icon icon="solar:danger-triangle-bold" width="18" class="flex-none text-[#dc2626]"></iconify-icon>
                            <p class="m-0 min-w-0 flex-1 text-[12.5px] text-[#991b1b]">This did not load — the request to the server did not come back.</p>
                            <button @click="retry(s)" class="flex h-8 flex-none items-center gap-1.5 rounded-lg border border-[#dc2626] bg-white px-3 text-[12px] font-semibold text-[#dc2626]">
                                <iconify-icon icon="solar:refresh-linear" width="14"></iconify-icon>Try again
                            </button>
                        </div>
                    </div>
                </template>

                {{-- ==================== OVERVIEW ==================== --}}
                <div x-show="screen === 'overview' && !loading('overview') && !failed('overview')">
                    {{-- THE BANNER IS DERIVED, never a hardcoded "All systems
                         normal". The mockup this replaces said exactly that
                         while the panel below it showed Email as Degraded — a
                         header lying about a state the same page displays. It
                         is now the worst of everything monitored, so it cannot
                         disagree with the tiles beneath it. --}}
                    <div class="mb-5 flex flex-wrap items-center gap-4 rounded-xl border p-5"
                         :style="{ borderColor: overview.banner.fg + '33', background: overview.banner.bg }">
                        <span class="h-3.5 w-3.5 flex-none rounded-full" :style="{ background: overview.banner.dot }"></span>
                        <div class="min-w-0 flex-1" style="min-width:220px">
                            <div class="text-[15px] font-bold" :style="{ color: overview.banner.fg }" x-text="overview.banner.label"></div>
                            <p class="m-0 mt-0.5 text-[12px] leading-relaxed text-slate-600" x-text="overview.banner.detail"></p>
                        </div>
                        <div class="flex flex-none items-center gap-2.5">
                            <span class="text-[11px] text-slate-500" x-text="'Checked ' + overview.banner.checked_at"></span>
                            <button @click="recheckHealth()" :disabled="busy" class="rounded-lg border border-slate-300 bg-white px-3 py-1.75 text-[11.5px] font-semibold text-slate-600">Re-check</button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <template x-for="s in overview.stats" :key="s.key">
                            <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                                <div class="mb-3 flex items-center justify-between gap-2.5">
                                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg" :style="{ background: tone(s.tone) + '1a' }">
                                        <iconify-icon :icon="s.icon" width="21" :style="{ color: tone(s.tone) }"></iconify-icon>
                                    </div>
                                    <h3 class="m-0 truncate font-bold leading-none tracking-tight text-slate-900 dark:text-slate-100" :class="s.is_text ? 'text-[15px]' : 'text-[30px]'" x-text="s.value"></h3>
                                </div>
                                <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-300" x-text="s.label"></p>
                                <p class="m-0 mt-0.5 text-[11.5px] text-slate-400" x-text="s.sub"></p>
                                <button x-show="s.tab" @click="go(s.tab)" class="mt-2.5 flex items-center gap-1 border-none bg-transparent p-0 text-[11px] font-semibold text-[#0d4c8f]">
                                    Open<iconify-icon icon="solar:alt-arrow-right-linear" width="12"></iconify-icon>
                                </button>
                            </div>
                        </template>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">System health</h3>
                                <button @click="go('health')" class="border-none bg-transparent p-0 text-[11px] font-semibold text-[#0d4c8f]">Details</button>
                            </div>
                            <div class="flex flex-col gap-2 p-4">
                                <template x-for="c in overview.health.checks" :key="c.label">
                                    <div class="flex items-center gap-2.5 rounded-lg border border-slate-200 px-3 py-2.5 dark:border-slate-800">
                                        <span class="h-2 w-2 flex-none rounded-full" :style="{ background: c.dot }"></span>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12px] font-semibold text-slate-700 dark:text-slate-300" x-text="c.label"></div>
                                            <div class="truncate text-[10.5px] text-slate-400" x-text="c.detail"></div>
                                        </div>
                                        <span class="flex-none rounded-full px-1.75 py-0.5 text-[9px] font-bold" :style="{ background: c.chip_bg, color: c.chip_fg }" x-text="c.chip"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Discrete named events, not the account-hygiene rollup
                             the Admin Security panel shows. Two different
                             questions, two different panels. --}}
                        <div class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Open security incidents</h3>
                                <button @click="go('incidents')" class="border-none bg-transparent p-0 text-[11px] font-semibold text-[#0d4c8f]">All incidents</button>
                            </div>
                            <div class="p-4">
                                <template x-if="!overview.incidents.length">
                                    <div class="rounded-lg border border-[#bbf7d0] bg-[#f0fdf4] px-4 py-6 text-center">
                                        <iconify-icon icon="solar:check-circle-bold" width="22" style="color:#16a34a"></iconify-icon>
                                        <p class="m-0 mt-1.5 text-[12.5px] font-semibold text-[#15803d]">Nothing under investigation</p>
                                    </div>
                                </template>
                                <div class="flex flex-col gap-2.5">
                                    <template x-for="i in overview.incidents" :key="i.id">
                                        <button @click="go('incidents')" class="flex w-full items-center gap-3 rounded-lg border border-slate-200 px-3.5 py-3 text-left dark:border-slate-800">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-[12.5px] font-semibold text-slate-800 dark:text-slate-200" x-text="i.type_label"></span>
                                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold" :style="{ background: i.status_bg, color: i.status_fg }" x-text="i.status_label.toUpperCase()"></span>
                                                </div>
                                                <div class="mt-0.5 text-[11px] text-slate-400">
                                                    <span x-text="i.reference"></span> · discovered <span x-text="i.discovered_at"></span>
                                                    · <span x-text="i.notifiability_label"></span>
                                                </div>
                                            </div>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ==================== SYSTEM INFORMATION ==================== --}}
                <div x-show="screen === 'system' && !loading('system') && !failed('system')">
                    <p class="mb-4 text-[11.5px] leading-relaxed text-slate-500">
                        Read-only. The Administrator portal shows the governance summary of these same facts; this is the raw infrastructure grain.
                    </p>
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                        <template x-for="group in [
                            { key: 'application', title: 'Application', icon: 'solar:code-square-bold', rows: system.application },
                            { key: 'database', title: 'Database', icon: 'solar:database-bold', rows: system.database },
                            { key: 'services', title: 'Services', icon: 'solar:server-square-bold', rows: system.services }
                        ]" :key="group.key">
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex items-center gap-2.5 border-b border-slate-100 px-4 py-3 dark:border-slate-800">
                                    <iconify-icon :icon="group.icon" width="17" class="text-slate-400"></iconify-icon>
                                    <div class="text-[12.5px] font-semibold text-slate-800 dark:text-slate-200" x-text="group.title"></div>
                                </div>
                                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                    <template x-for="r in group.rows" :key="group.key + r.label">
                                        <div class="flex items-start gap-3 px-4 py-2.5">
                                            <div class="w-32 flex-none text-[11px] font-semibold uppercase tracking-wide text-slate-400" x-text="r.label"></div>
                                            <div class="min-w-0 flex-1 break-all text-[12px] text-slate-700 dark:text-slate-300" x-text="r.value"></div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- ==================== SECURITY POLICY ==================== --}}
                <div x-show="screen === 'policy' && !loading('policy') && !failed('policy')">
                    <div class="mb-4 flex items-start gap-3 rounded-xl border border-[#dbeafe] bg-[#eff6ff] p-4">
                        <iconify-icon icon="solar:info-circle-bold" width="18" class="mt-0.5 flex-none text-[#0d4c8f]"></iconify-icon>
                        <div>
                            {{-- This banner read "Three of these enforce. One only reports."
                                 for as long as that was true, and said in as many words that
                                 there was no second-factor challenge behind the toggle. There
                                 is one now, so the banner changed with it — a screen still
                                 describing a control as doing nothing, once it does something,
                                 is the same class of lie the honesty note existed to prevent. --}}
                            <div class="text-[12.5px] font-semibold text-slate-800">All four of these enforce.</div>
                            <p class="m-0 mt-0.5 text-[11.5px] leading-relaxed text-slate-600">
                                Lockout bites at sign-in, session timeout at boot, password rules wherever a password is set, and
                                two-factor is a <strong>real challenge</strong> for privileged roles. Two-factor ships <strong>off</strong>:
                                switching it on confines every privileged account without one until they enrol, so it follows a rollout
                                rather than a bare flip.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[1.1fr_1fr]">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-4 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Sign-in rules</div>

                            <label class="mb-2 flex items-start gap-3 rounded-lg border border-slate-200 px-3.5 py-3 dark:border-slate-700">
                                <input type="checkbox" x-model="policyDraft.require_2fa_for_privileged" class="mt-0.5 h-4 w-4 flex-none">
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">Require two-factor for privileged roles</span>
                                    <span class="mt-0.5 block text-[11px] leading-relaxed text-slate-400">
                                        Enforced at sign-in. From the moment this is on, a privileged account without a second factor
                                        is confined to the enrollment screen — including one in the middle of something else.
                                    </span>
                                </span>
                            </label>

                            {{-- The rollout order, beside the switch rather than only in a
                                 runbook. A runbook is read by whoever wrote it, and the
                                 readiness here is derived live so it cannot go stale. --}}
                            <div x-show="policyDraft.require_2fa_for_privileged && !policy.two_factor_rollout.enforced" x-cloak
                                 class="mb-3.5 rounded-lg border border-[#fed7aa] bg-[#fff7ed] px-3.5 py-3">
                                <div class="text-[11.5px] font-semibold text-[#9a3412]">Before you switch this on</div>

                                <div class="mt-2 flex flex-col gap-2">
                                    <template x-for="s in policy.two_factor_rollout.steps" :key="s.key">
                                        <div class="flex items-start gap-2">
                                            <iconify-icon class="mt-0.5 flex-none"
                                                :icon="s.done === true ? 'solar:check-circle-bold' : (s.done === false ? 'solar:close-circle-bold' : 'solar:info-circle-linear')"
                                                :style="s.done === true ? 'color:#15803d' : (s.done === false ? 'color:#b91c1c' : 'color:#c2410c')"
                                                width="15"></iconify-icon>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[11.5px] font-semibold text-slate-700" x-text="s.label"></div>
                                                <div class="text-[11px] leading-relaxed text-slate-500" x-text="s.detail"></div>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="mt-2.5 flex flex-wrap items-center gap-2 border-t border-[#fed7aa] pt-2.5">
                                    <span class="text-[11px] text-slate-600">
                                        <strong x-text="policy.two_factor_rollout.enrolled_count"></strong> of
                                        <strong x-text="policy.two_factor_rollout.privileged_total"></strong> privileged accounts enrolled
                                    </span>
                                    <a href="{{ route('two-factor.setup') }}"
                                       class="ml-auto rounded-lg border border-[#fdba74] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#9a3412] no-underline">
                                        Set up two-factor on my account
                                    </a>
                                </div>

                                <label x-show="policy.two_factor_rollout.unenrolled_count > 0" x-cloak
                                       class="mt-2.5 flex items-start gap-2 border-t border-[#fed7aa] pt-2.5">
                                    <input type="checkbox" x-model="acknowledgeRollout" class="mt-0.5 h-3.5 w-3.5 flex-none">
                                    <span class="text-[11px] leading-relaxed text-slate-600">
                                        The staff have been told, and this is not enrollment week.
                                    </span>
                                </label>

                                <span x-show="err('require_2fa_for_privileged')" x-cloak
                                      class="mt-2 block text-[11px] leading-relaxed text-[#b91c1c]"
                                      x-text="err('require_2fa_for_privileged')"></span>
                            </div>

                            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                <label class="min-w-0">
                                    <span class="mb-1 block text-[11px] font-semibold text-slate-500">Lock after N failed sign-ins <span class="font-normal text-slate-400">· blank = never</span></span>
                                    <input type="number" min="3" max="20" x-model="policyDraft.failed_login_threshold" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <span x-show="err('failed_login_threshold')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('failed_login_threshold')"></span>
                                </label>
                                <label class="min-w-0">
                                    <span class="mb-1 block text-[11px] font-semibold text-slate-500">Session timeout (minutes) <span class="font-normal text-slate-400">· blank = default</span></span>
                                    <input type="number" min="5" max="1440" x-model="policyDraft.session_timeout_minutes" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </label>
                                <label class="min-w-0">
                                    <span class="mb-1 block text-[11px] font-semibold text-slate-500">Minimum password length</span>
                                    <input type="number" min="8" max="64" x-model="policyDraft.password_min_length" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <span x-show="err('password_min_length')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('password_min_length')"></span>
                                </label>
                                <div class="flex min-w-0 flex-col justify-end gap-2">
                                    <label class="flex items-center gap-2 text-[11.5px] text-slate-600 dark:text-slate-300">
                                        <input type="checkbox" x-model="policyDraft.password_requires_upper" class="h-4 w-4 flex-none">Require a capital letter
                                    </label>
                                    <label class="flex items-center gap-2 text-[11.5px] text-slate-600 dark:text-slate-300">
                                        <input type="checkbox" x-model="policyDraft.password_requires_number" class="h-4 w-4 flex-none">Require a number
                                    </label>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center gap-2.5">
                                <button @click="savePolicy()" :disabled="busy" :class="busy ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Save policy</button>
                                <span class="text-[11px] text-slate-400" x-text="policy.password_hint"></span>
                            </div>
                        </div>

                        <div class="flex flex-col gap-4">
                            <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-800 dark:bg-slate-900">
                                <div class="mb-2.5 text-[12.5px] font-semibold text-slate-800 dark:text-slate-200">Where each rule bites</div>
                                <div class="flex flex-col gap-2">
                                    <template x-for="e in policy.enforcement" :key="e.key">
                                        <div class="flex items-start gap-2.5 rounded-lg border px-3 py-2.5" :class="e.enforced ? 'border-[#bbf7d0] bg-[#f0fdf4]' : 'border-[#fed7aa] bg-[#fff7ed]'">
                                            <iconify-icon :icon="e.enforced ? 'solar:shield-check-bold' : 'solar:eye-bold'" width="15" class="mt-0.5 flex-none" :style="{ color: e.enforced ? '#15803d' : '#c2410c' }"></iconify-icon>
                                            <div class="min-w-0">
                                                <div class="text-[11.5px] font-semibold" :style="{ color: e.enforced ? '#15803d' : '#9a3412' }">
                                                    <span x-text="e.label"></span> — <span x-text="e.enforced ? 'enforced' : 'reported only'"></span>
                                                </div>
                                                <p class="m-0 mt-0.5 text-[10.5px] leading-relaxed text-slate-500" x-text="e.note"></p>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                <div class="border-b border-slate-100 px-4 py-3 dark:border-slate-800">
                                    <div class="text-[12.5px] font-semibold text-slate-800 dark:text-slate-200">Privileged accounts without two-factor</div>
                                    <div class="mt-0.5 text-[11px] text-slate-400">Reported against the rule on the left</div>
                                </div>
                                <div class="nsb max-h-64 overflow-y-auto">
                                    <template x-if="!policy.privileged_without_2fa.length">
                                        <p class="m-0 py-6 text-center text-[12px] text-[#15803d]">Every privileged account has it.</p>
                                    </template>
                                    <template x-for="u in policy.privileged_without_2fa" :key="u.email">
                                        <div class="flex items-center gap-3 border-b border-slate-100 px-4 py-2.5 last:border-0 dark:border-slate-800">
                                            <div class="min-w-0 flex-1">
                                                <div class="truncate text-[12px] font-medium text-slate-700 dark:text-slate-300" x-text="u.name"></div>
                                                <div class="truncate text-[10.5px] text-slate-400" x-text="u.email"></div>
                                            </div>
                                            <span class="flex-none rounded-full bg-slate-100 px-2 py-0.5 text-[9.5px] font-bold text-slate-500 dark:bg-slate-700" x-text="u.role"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ==================== SYSTEM HEALTH ==================== --}}
                <div x-show="screen === 'health' && !loading('health') && !failed('health')">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center gap-3">
                            <span class="h-3 w-3 flex-none rounded-full" :style="{ background: { ok: '#22c55e', warn: '#f29c35', fail: '#ef4444', unknown: '#94a3b8' }[health.overall] }"></span>
                            <div>
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100" x-text="health.overall_label"></div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="health.checked_at ? 'Checked ' + health.checked_at : ''"></div>
                            </div>
                        </div>
                        <button @click="recheckHealth()" :disabled="busy" class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] font-semibold text-[#0d4c8f] dark:bg-slate-800">
                            <iconify-icon icon="solar:refresh-linear" width="14"></iconify-icon>Run the checks again
                        </button>
                    </div>
                    <p class="mb-4 text-[11.5px] leading-relaxed text-slate-500">
                        The same checks the Administrator portal runs — one implementation. Each opens a connection, writes and reads a file, or reads a configuration; nothing here is asserted.
                        Anything that cannot honestly be verified reads <strong>UNKNOWN</strong> rather than green.
                    </p>
                    <div class="flex flex-col gap-2.5">
                        <template x-for="c in health.checks" :key="c.label">
                            <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg" :style="{ background: c.chip_bg }">
                                    <iconify-icon :icon="c.icon" width="19" :style="{ color: c.chip_fg }"></iconify-icon>
                                </div>
                                <div class="min-w-0 flex-1" style="min-width:200px">
                                    <div class="text-[12.5px] font-semibold text-slate-800 dark:text-slate-200" x-text="c.label"></div>
                                    <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-500" x-text="c.detail"></div>
                                </div>
                                <span class="flex-none rounded-full px-2.25 py-1 text-[9.5px] font-bold" :style="{ background: c.chip_bg, color: c.chip_fg }" x-text="c.chip"></span>
                            </div>
                        </template>
                    </div>
                </div>
                {{-- ==================== DATABASE BACKUPS ==================== --}}
                <div x-show="screen === 'backups' && !loading('backups') && !failed('backups')">
                    {{-- The host either can take a backup or it cannot, and this
                         says which. An empty list with no explanation leaves an
                         owner unable to tell "nobody has run one" from "this
                         machine can't". --}}
                    <div x-show="!backups.capability.supported" x-cloak class="mb-4 flex items-start gap-3 rounded-xl border border-[#fed7aa] bg-[#fff7ed] p-4">
                        <iconify-icon icon="solar:danger-triangle-bold" width="18" class="mt-0.5 flex-none text-[#c2410c]"></iconify-icon>
                        <div>
                            <div class="text-[12.5px] font-semibold text-[#9a3412]">This host cannot take a backup</div>
                            <p class="m-0 mt-0.5 text-[11.5px] leading-relaxed text-[#c2410c]" x-text="backups.capability.reason"></p>
                        </div>
                    </div>

                    <div class="mb-4 grid grid-cols-1 gap-4 lg:grid-cols-[1.2fr_1fr]">
                        <div class="rounded-xl border p-4.5" :class="backups.last ? 'border-[#bbf7d0] bg-[#f0fdf4]' : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900'">
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Last successful backup</div>
                            <template x-if="backups.last">
                                <div>
                                    <div class="mt-1.75 flex flex-wrap items-center gap-2.25">
                                        <span class="text-lg font-bold text-slate-900" x-text="backups.last.reference"></span>
                                        <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold" :style="{ background: backups.last.status_bg, color: backups.last.status_fg }" x-text="backups.last.status_label.toUpperCase()"></span>
                                    </div>
                                    <div class="mt-1.5 text-[11.5px] text-slate-600">
                                        <span x-text="backups.last.taken_at"></span> · <span x-text="backups.last.size"></span> · by <span x-text="backups.last.created_by"></span>
                                    </div>
                                    <div class="mt-1 text-[11px]" :class="backups.last.file_present ? 'text-slate-500' : 'text-[#b91c1c]'"
                                         x-text="backups.last.file_present ? 'The file is present and can be restored from.' : 'The file is MISSING from storage — this cannot be restored from.'"></div>
                                </div>
                            </template>
                            <template x-if="!backups.last">
                                <div>
                                    <div class="mt-1.75 text-lg font-bold text-slate-400">Never</div>
                                    <p class="m-0 mt-1.5 text-[11.5px] leading-relaxed text-slate-500">
                                        No backup has ever completed. Nothing in this system can confirm the database is being backed up — which is exactly why the health check reads UNKNOWN rather than green.
                                    </p>
                                </div>
                            </template>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Take one now</div>
                            <p class="m-0 mt-1.75 text-[11.5px] leading-relaxed text-slate-500">
                                Writes a dump to the private disk. It contains every learner's record in the school, so it is stored where nothing serves it publicly.
                            </p>
                            <button @click="takeBackup()" :disabled="busy || !backups.capability.supported"
                                    :class="(busy || !backups.capability.supported) ? 'opacity-50' : ''"
                                    class="mt-3 flex items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">
                                <iconify-icon icon="solar:cloud-upload-bold" width="14"></iconify-icon>Back up now
                            </button>
                        </div>
                    </div>

                    <div class="mb-2.5 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Restore points</div>

                    <template x-if="!backups.rows.length">
                        <div class="rounded-xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
                            <p class="m-0 text-[12.5px] font-semibold text-slate-700 dark:text-slate-200">No backups recorded</p>
                            <p class="m-0 mt-1 text-[11.5px] text-slate-400">A run is recorded here whether it succeeds or fails — a backup that did not happen is a fact worth keeping.</p>
                        </div>
                    </template>

                    <div class="nsb overflow-x-auto rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900" x-show="backups.rows.length">
                        <table class="w-full min-w-190 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                    <th class="px-5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Snapshot</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Taken</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Size</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Integrity</th>
                                    <th class="px-5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="b in backups.rows" :key="b.id">
                                    <tr class="border-b border-slate-100 dark:border-slate-800">
                                        <td class="px-5 py-3">
                                            <div class="font-medium text-slate-700 dark:text-slate-300" x-text="b.reference"></div>
                                            <div class="text-[11px] text-slate-400"><span x-text="b.kind"></span> · <span x-text="b.created_by"></span></div>
                                            <div x-show="b.error" x-cloak class="mt-0.5 text-[11px] text-[#b91c1c]" x-text="b.error"></div>
                                        </td>
                                        <td class="px-3 py-3 text-slate-500">
                                            <div x-text="b.taken_at"></div>
                                            <div class="text-[11px] text-slate-400" x-text="b.taken_ago"></div>
                                        </td>
                                        <td class="px-3 py-3 text-slate-500" x-text="b.size"></td>
                                        <td class="px-3 py-3">
                                            <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold" :style="{ background: b.status_bg, color: b.status_fg }" x-text="b.status_label.toUpperCase()"></span>
                                            <div x-show="!b.file_present && b.status !== 'failed'" x-cloak class="mt-1 text-[10.5px] text-[#b91c1c]">File missing</div>
                                            <div x-show="b.verified_by" x-cloak class="mt-1 text-[10.5px] text-slate-400">by <span x-text="b.verified_by"></span></div>
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                <button x-show="b.file_present && b.status !== 'verified'" @click="verifyBackup(b)" :disabled="busy"
                                                        class="rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:bg-slate-800">Mark verified</button>
                                                <button x-show="b.restorable" @click="openRestore(b)"
                                                        class="rounded-md border border-[#dc2626] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#b91c1c] dark:bg-slate-800">Restore</button>
                                                <span x-show="!b.restorable" class="text-[11px] text-slate-400">Not restorable</span>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ==================== ROLLOVER RECOVERY ==================== --}}
                <div x-show="screen === 'rollover' && !loading('rollover') && !failed('rollover')">
                    {{-- The boundary, stated where somebody about to press the
                         button will read it. --}}
                    <div class="mb-4 flex items-start gap-3 rounded-xl border border-[#fed7aa] bg-[#fff7ed] p-4">
                        <iconify-icon icon="solar:shield-warning-bold" width="18" class="mt-0.5 flex-none text-[#c2410c]"></iconify-icon>
                        <div>
                            <div class="text-[12.5px] font-semibold text-[#9a3412]">This undoes data. It never re-decides a promotion.</div>
                            <p class="m-0 mt-0.5 text-[11.5px] leading-relaxed text-[#c2410c]">
                                Reversing removes next-year candidacies a run created <strong>and that nobody has acted on</strong>. A family that has confirmed or declined, and a learner already enrolled, are left exactly where they are — those are decisions, not artefacts of a bad run.
                                No learner record, report card or promotion result is touched.
                            </p>
                            <p class="m-0 mt-1.5 text-[11px] leading-relaxed text-[#c2410c]">
                                The Registrar cancels an unconfirmed candidacy inside the normal window on their own screen — that is their ordinary operation. This is for the case theirs cannot serve: the window has closed, or a run went wrong technically.
                            </p>
                        </div>
                    </div>

                    <template x-if="!rollover.rows.length">
                        <div class="rounded-xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
                            <p class="m-0 text-[12.5px] font-semibold text-slate-700 dark:text-slate-200">No rollover has been run</p>
                            <p class="m-0 mt-1 text-[11.5px] text-slate-400">Runs appear here once the Registrar has run one from Year-End &amp; Rollover.</p>
                        </div>
                    </template>

                    <div class="flex flex-col gap-3">
                        <template x-for="r in rollover.rows" :key="r.id">
                            <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-[13px] font-semibold text-slate-900 dark:text-slate-100" x-text="r.reference"></span>
                                            <span class="text-[12px] text-slate-500"><span x-text="r.from"></span> → <span x-text="r.to"></span></span>
                                            <span x-show="r.reversed" x-cloak class="rounded-full bg-slate-100 px-2 py-0.5 text-[9.5px] font-bold text-slate-500 dark:bg-slate-700">REVERSED</span>
                                        </div>
                                        <div class="mt-1 text-[11.5px] text-slate-400">
                                            Run <span x-text="r.run_at"></span> by <span x-text="r.run_by"></span> ·
                                            <span x-text="r.created_count"></span> created, <span x-text="r.skipped_count"></span> skipped
                                        </div>
                                    </div>
                                    <button x-show="!r.reversed && r.reversible_count" @click="openReverse(r)"
                                            class="flex-none rounded-lg border border-[#dc2626] bg-white px-3 py-2 text-[11.5px] font-semibold text-[#b91c1c] dark:bg-slate-800">
                                        Reverse this run
                                    </button>
                                </div>

                                <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                    <div class="rounded-lg border border-slate-200 px-3.5 py-2.5 dark:border-slate-800">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Still reversible</div>
                                        <div class="mt-0.5 text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">
                                            <span x-text="r.reversible_count"></span> untouched candidac<span x-text="r.reversible_count === 1 ? 'y' : 'ies'"></span>
                                        </div>
                                    </div>
                                    <div class="rounded-lg border border-slate-200 px-3.5 py-2.5 dark:border-slate-800">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Left alone</div>
                                        <div class="mt-0.5 text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">
                                            <span x-text="r.acted_on_count"></span> already acted on
                                        </div>
                                        <div class="mt-0.5 text-[10.5px] text-slate-400">Confirmed, declined or enrolled — decisions, not artefacts</div>
                                    </div>
                                </div>

                                <div x-show="r.reversed" x-cloak class="mt-3 rounded-lg border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 dark:border-slate-700 dark:bg-slate-800">
                                    <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                                        Reversed <span x-text="r.reversed_at"></span> by <span x-text="r.reversed_by"></span> — <span x-text="r.reversed_count"></span> removed
                                    </div>
                                    <p class="m-0 mt-0.5 text-[11px] leading-relaxed text-slate-500" x-text="r.reverse_reason"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- ==================== SECURITY INCIDENTS ==================== --}}
                <div x-show="screen === 'incidents' && !loading('incidents') && !failed('incidents')">
                    <div class="mb-4 flex items-start gap-3 rounded-xl border border-[#dbeafe] bg-[#eff6ff] p-4">
                        <iconify-icon icon="solar:info-circle-bold" width="18" class="mt-0.5 flex-none text-[#0d4c8f]"></iconify-icon>
                        <div class="min-w-0 flex-1">
                            <div class="text-[12.5px] font-semibold text-slate-800">A security alert is not automatically a breach</div>
                            <p class="m-0 mt-0.5 text-[11.5px] leading-relaxed text-slate-600">
                                Most of what is logged here — failed sign-ins, a failed backup, an unexpected export — will never meet the threshold for notifying anybody.
                                Whether an incident is <strong>notifiable</strong> is a reasoned human decision recorded with its reasoning, never a severity firing by itself.
                                <strong class="text-slate-700">This system documents and supports; it never files a report with anybody.</strong>
                            </p>
                        </div>
                        <button @click="openIncident()" class="flex flex-none items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.25 py-2 text-xs font-semibold text-white">
                            <iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>Log an incident
                        </button>
                    </div>

                    <template x-if="!incidents.rows.length">
                        <div class="rounded-xl border border-dashed border-slate-300 p-10 text-center dark:border-slate-700">
                            <p class="m-0 text-[12.5px] font-semibold text-slate-700 dark:text-slate-200">No incidents recorded</p>
                            <p class="m-0 mt-1 text-[11.5px] text-slate-400">An empty record is a real answer, not a missing feature.</p>
                        </div>
                    </template>

                    <div class="flex flex-col gap-3">
                        <template x-for="i in incidents.rows" :key="i.id">
                            <button @click="openDrawer(i)" class="w-full rounded-xl border border-slate-200 bg-white p-4.5 text-left dark:border-slate-800 dark:bg-slate-900">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1" style="min-width:220px">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-[13px] font-semibold text-slate-900 dark:text-slate-100" x-text="i.type_label"></span>
                                            <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold" :style="{ background: i.status_bg, color: i.status_fg }" x-text="i.status_label.toUpperCase()"></span>
                                            <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold" :style="{ background: severityColor(i.severity) + '1a', color: severityColor(i.severity) }" x-text="i.severity_label.toUpperCase()"></span>
                                        </div>
                                        <div class="mt-1 text-[11.5px] text-slate-400">
                                            <span x-text="i.reference"></span> · discovered <span x-text="i.discovered_at"></span>
                                            · <span x-text="i.hours_since"></span>h ago · reported by <span x-text="i.reporter"></span>
                                        </div>
                                        <p class="m-0 mt-1.5 line-clamp-2 text-[12px] leading-relaxed text-slate-600 dark:text-slate-300" x-text="i.description"></p>
                                    </div>
                                    <span class="flex-none rounded-full px-2.25 py-1 text-[10px] font-bold"
                                          :style="i.notifiable === null
                                            ? 'background:#f1f5f9;color:#64748b'
                                            : (i.notifiable ? 'background:#fee2e2;color:#b91c1c' : 'background:#dcfce7;color:#15803d')"
                                          x-text="i.notifiability_label.toUpperCase()"></span>
                                </div>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- ==================== SECURITY LOG ==================== --}}
                <div x-show="screen === 'log' && !loading('log') && !failed('log')">
                    <p class="mb-4 text-[11.5px] leading-relaxed text-slate-500">
                        A <strong>filter</strong> over the one append-only audit trail — never a second store, and nothing here can delete a row.
                        Scoped to infrastructure and access events so a restore or a permission change is not buried under two hundred document requests.
                        The Administrator sees the same trail unfiltered, including your own actions.
                    </p>

                    <div class="mb-4 flex flex-wrap items-center gap-2.5">
                        <div class="flex flex-1 items-center gap-2.25 rounded-lg border border-slate-200 bg-white px-2.75 py-1.75 dark:border-slate-700 dark:bg-slate-900" style="min-width:220px">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="logQuery" @input="onLogFilter()" placeholder="Search an action, a record, or who did it" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-300">
                        </div>
                        <select x-model="logKind" @change="onLogFilter()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <template x-for="k in log.kinds" :key="k"><option :value="k" x-text="k"></option></template>
                        </select>
                    </div>

                    <div class="nsb overflow-x-auto rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <table class="w-full min-w-190 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                    <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">When</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Who</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Action</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Record</th>
                                    <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Kind</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-if="!log.rows.length">
                                    <tr><td colspan="5" class="px-4 py-10 text-center text-[12px] text-slate-400">Nothing matches that.</td></tr>
                                </template>
                                <template x-for="(l, i) in log.rows" :key="i">
                                    <tr class="border-b border-slate-100 dark:border-slate-800">
                                        <td class="whitespace-nowrap px-4 py-3 text-slate-500" x-text="l.when"></td>
                                        <td class="px-3 py-3">
                                            <div class="font-medium text-slate-700 dark:text-slate-300" x-text="l.who"></div>
                                            <div class="text-[11px] text-slate-400" x-text="l.role"></div>
                                        </td>
                                        <td class="px-3 py-3"><span class="font-medium" :style="{ color: severityColor(l.severity) }" x-text="l.action"></span></td>
                                        <td class="px-3 py-3 text-slate-500" x-text="l.subject"></td>
                                        <td class="px-4 py-3"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9.5px] font-bold uppercase text-slate-500 dark:bg-slate-700" x-text="l.kind"></span></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ==================== ACCOUNTS & ACCESS ==================== --}}
                {{-- The reader own credentials, before the roster of everybody else. --}}
                <div x-show="screen === 'accounts'" x-cloak class="mb-5 max-w-260">
                    <x-account-security heading="My Account" />
                </div>

                <div x-show="screen === 'accounts' && !loading('accounts') && !failed('accounts')">
                    <div class="mb-4 flex flex-wrap items-start gap-3 rounded-xl border border-slate-200 bg-[#f8fafc] p-4 dark:border-slate-700 dark:bg-slate-800">
                        <iconify-icon icon="solar:users-group-two-rounded-bold" width="18" class="mt-0.5 flex-none text-slate-400"></iconify-icon>
                        <div class="min-w-0 flex-1">
                            <div class="text-[12.5px] font-semibold text-slate-800 dark:text-slate-200">Unlock somebody who is locked out</div>
                            <p class="m-0 mt-0.5 text-[11.5px] leading-relaxed text-slate-500">
                                That is the workflow this screen exists for. <strong>Creating accounts, changing roles and the permission matrix all live in the Administrator portal</strong> — one implementation, and you already see all of it including the Super Administrator column.
                            </p>
                        </div>
                        <a href="{{ route('admin.portal') }}" class="flex-none rounded-lg border border-slate-300 bg-white px-3 py-2 text-[11.5px] font-semibold text-[#0d4c8f] no-underline dark:bg-slate-900">Manage accounts &amp; roles</a>
                    </div>

                    <div class="mb-4 flex items-center gap-2.25 rounded-lg border border-slate-200 bg-white px-2.75 py-1.75 dark:border-slate-700 dark:bg-slate-900">
                        <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                        <input x-model="accQuery" placeholder="Search a name, email or role" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-300">
                    </div>

                    <div class="nsb overflow-x-auto rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <table class="w-full min-w-175 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                    <th class="px-5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Name</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Role</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Last sign-in</th>
                                    <th class="px-5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-if="!accountRows.length">
                                    <tr><td colspan="5" class="px-4 py-10 text-center text-[12px] text-slate-400">No accounts match that.</td></tr>
                                </template>
                                <template x-for="a in accountRows" :key="a.id">
                                    <tr class="border-b border-slate-100 dark:border-slate-800">
                                        <td class="px-5 py-3">
                                            <div class="font-medium text-slate-700 dark:text-slate-300" x-text="a.name"></div>
                                            <div class="text-[11px] text-slate-400" x-text="a.email"></div>
                                        </td>
                                        <td class="px-3 py-3 text-slate-500" x-text="a.role_label"></td>
                                        <td class="px-3 py-3">
                                            <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold"
                                                  :style="a.status === 'Active' ? 'background:#dcfce7;color:#15803d' : (a.status === 'Locked' ? 'background:#fee2e2;color:#b91c1c' : 'background:#f1f5f9;color:#64748b')"
                                                  x-text="a.status.toUpperCase()"></span>
                                        </td>
                                        <td class="px-3 py-3 text-slate-500" x-text="a.last_login"></td>
                                        <td class="px-5 py-3 text-right">
                                            <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                <button x-show="a.status === 'Locked' && a.manageable" @click="unlock(a)" :disabled="busy"
                                                        class="rounded-md border border-[#bbf7d0] bg-[#f0fdf4] px-2.5 py-1.5 text-[11px] font-semibold text-[#15803d]">Unlock</button>
                                                <button x-show="a.manageable" @click="resetPassword(a)" :disabled="busy"
                                                        class="rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:bg-slate-800">Reset password</button>
                                                <span x-show="!a.manageable" class="text-[11px] text-slate-400">Your own account</span>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>

        {{-- ==================== MODALS ==================== --}}

        {{-- RESTORE. The most consequential act in the system: it can undo work
             across every department at once. Reason of real length, the
             consequence named, and an explicit acknowledgement — the same shape
             as Force Clear and a School Head escalation, one notch harder. --}}
        <div x-show="restoreOf" x-cloak @click="restoreOf = null" class="fixed inset-0 z-[250] flex items-center justify-center bg-slate-900/70 p-3 sm:p-10">
            <div @click.stop class="w-[32rem] max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fee2e2]"><iconify-icon icon="solar:danger-triangle-bold" width="18" style="color:#b91c1c"></iconify-icon></div>
                    <div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Restore the database</div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="restoreOf ? restoreOf.reference + ' · ' + restoreOf.taken_at : ''"></div>
                    </div>
                </div>
                <template x-if="restoreOf">
                    <div class="px-5 py-4">
                        <div class="mb-3.5 rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3.5 py-3">
                            <p class="m-0 text-[11.5px] leading-relaxed text-[#991b1b]">
                                This restores the database to <strong x-text="restoreOf.taken_at"></strong>.
                                <strong>Everything recorded since then will be lost</strong> — grades encoded, receipts issued, clearances signed, learners enrolled.
                                It affects every department at once, not one account.
                            </p>
                        </div>

                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">Why is this being restored?</span>
                            <textarea x-model="restoreForm.reason" rows="3" placeholder="Recorded in the audit log against your name, before the restore runs."
                                      class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            <span x-show="err('reason')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('reason')"></span>
                        </label>

                        <label class="mt-3 flex items-start gap-2.5">
                            <input type="checkbox" x-model="restoreForm.acknowledged" class="mt-0.5 h-4 w-4 flex-none">
                            <span class="text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-300">I understand that changes made since this snapshot will be lost, and that this cannot be undone.</span>
                        </label>
                        <span x-show="err('acknowledged')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('acknowledged')"></span>

                        <p class="m-0 mt-3 text-[11px] leading-relaxed text-slate-400">
                            The audit entry is written <em>before</em> the restore runs — a successful restore takes the database back past its own record, so writing it afterwards would erase the evidence of the act.
                        </p>
                    </div>
                </template>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    <button @click="restoreOf = null" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-500 dark:bg-slate-800">Cancel</button>
                    <button @click="confirmRestore()" :disabled="busy || !restoreForm.acknowledged" :class="(busy || !restoreForm.acknowledged) ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#b91c1c] px-3.5 py-2 text-[12px] font-semibold text-white">Restore the database</button>
                </div>
            </div>
        </div>

        {{-- REVERSE A ROLLOVER RUN --}}
        <div x-show="reverseOf" x-cloak @click="reverseOf = null" class="fixed inset-0 z-[250] flex items-center justify-center bg-slate-900/70 p-3 sm:p-10">
            <div @click.stop class="w-[32rem] max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fff7ed]"><iconify-icon icon="solar:restart-square-bold" width="18" style="color:#c2410c"></iconify-icon></div>
                    <div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Reverse this rollover run</div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="reverseOf ? reverseOf.reference + ' · ' + reverseOf.from + ' → ' + reverseOf.to : ''"></div>
                    </div>
                </div>
                <template x-if="reverseOf">
                    <div class="px-5 py-4">
                        <div class="mb-3.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-3.5 py-3 dark:border-slate-700 dark:bg-slate-800">
                            <p class="m-0 text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-300">
                                <strong x-text="reverseOf.reversible_count"></strong> untouched candidac<span x-text="reverseOf.reversible_count === 1 ? 'y' : 'ies'"></span> will be removed.
                                <strong x-text="reverseOf.acted_on_count"></strong> will be <strong>left alone</strong> — somebody has already confirmed, declined or enrolled them, and those are decisions rather than artefacts of the run.
                            </p>
                            <p class="m-0 mt-1.5 text-[11px] leading-relaxed text-slate-500">
                                No learner record, report card or promotion result is touched. This removes rows; it does not re-decide who was promoted.
                            </p>
                        </div>

                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">Why is this run being reversed?</span>
                            <textarea x-model="reverseReason" rows="3" placeholder="A technical reason — a duplicated run, corrupted rows, a run against the wrong year."
                                      class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            <span x-show="err('reason')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('reason')"></span>
                        </label>
                    </div>
                </template>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    <button @click="reverseOf = null" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-500 dark:bg-slate-800">Cancel</button>
                    <button @click="confirmReverse()" :disabled="busy" :class="busy ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#c2410c] px-3.5 py-2 text-[12px] font-semibold text-white">Reverse the run</button>
                </div>
            </div>
        </div>

        {{-- LOG AN INCIDENT --}}
        <div x-show="incOpen" x-cloak @click="incOpen = false" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
            <div @click.stop class="w-[32rem] max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fef3c7]"><iconify-icon icon="solar:danger-triangle-bold" width="18" style="color:#a16207"></iconify-icon></div>
                    <div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Log a security incident</div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400">Whether it is notifiable is decided separately, later</div>
                    </div>
                </div>
                <div class="px-5 py-4">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="min-w-0">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">What kind</span>
                            <select x-model="incForm.type" class="w-full min-w-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <option value="">Choose…</option>
                                <template x-for="t in incidents.types" :key="t.key"><option :value="t.key" x-text="t.label"></option></template>
                            </select>
                            <span x-show="err('type')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('type')"></span>
                        </label>
                        <label class="min-w-0">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">Severity</span>
                            <select x-model="incForm.severity" class="w-full min-w-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <template x-for="s in incidents.severities" :key="s.key"><option :value="s.key" x-text="s.label"></option></template>
                            </select>
                        </label>
                        <label class="min-w-0 sm:col-span-2">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">When the school discovered it <span class="font-normal text-slate-400">· not when you are typing this</span></span>
                            <input type="datetime-local" x-model="incForm.discovered_at" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <span x-show="err('discovered_at')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('discovered_at')"></span>
                        </label>
                        <label class="min-w-0 sm:col-span-2">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">What happened</span>
                            <textarea x-model="incForm.description" rows="3" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            <span x-show="err('description')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('description')"></span>
                        </label>
                        <label class="min-w-0 sm:col-span-2">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">What data or whose <span class="font-normal text-slate-400">· optional</span></span>
                            <textarea x-model="incForm.affected_scope" rows="2" placeholder="e.g. the Grade 7 register, or one staff mailbox" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                        </label>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    <button @click="incOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-500 dark:bg-slate-800">Cancel</button>
                    <button @click="createIncident()" :disabled="busy" :class="busy ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Log incident</button>
                </div>
            </div>
        </div>

        {{-- INCIDENT DRAWER — status, containment, the notifiability decision,
             and the append-only history. --}}
        <div x-show="incDrawerId" x-cloak class="fixed inset-0 z-[245] flex justify-end bg-slate-900/60" @click="incDrawerId = null">
            <div @click.stop class="nsb h-full w-[40rem] max-w-full overflow-y-auto bg-white shadow-2xl dark:bg-slate-900">
                <template x-if="incDrawer">
                    <div>
                        <div class="sticky top-0 z-10 flex items-start gap-3 border-b border-slate-100 bg-white px-5 py-4.5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-slate-900 dark:text-slate-100" x-text="incDrawer.type_label"></span>
                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold" :style="{ background: incDrawer.status_bg, color: incDrawer.status_fg }" x-text="incDrawer.status_label.toUpperCase()"></span>
                                </div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">
                                    <span x-text="incDrawer.reference"></span> · discovered <span x-text="incDrawer.discovered_at"></span> (<span x-text="incDrawer.hours_since"></span>h ago)
                                </div>
                            </div>
                            <button @click="incDrawerId = null" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-transparent text-slate-400">
                                <iconify-icon icon="solar:close-circle-linear" width="20"></iconify-icon>
                            </button>
                        </div>

                        <div class="p-5">
                            <p class="m-0 mb-4 text-[12px] leading-relaxed text-slate-600 dark:text-slate-300" x-text="incDrawer.description"></p>
                            <div x-show="incDrawer.affected_scope" x-cloak class="mb-4 rounded-lg border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Affected</div>
                                <p class="m-0 mt-0.5 text-[11.5px] text-slate-600 dark:text-slate-300" x-text="incDrawer.affected_scope"></p>
                            </div>

                            {{-- NOTIFIABILITY. Both answers demand reasoning: "we
                                 looked and concluded it is not notifiable" is a
                                 position the school may have to defend. --}}
                            <div class="mb-4 rounded-xl border p-4"
                                 :class="incDrawer.notifiable === null ? 'border-[#fed7aa] bg-[#fff7ed]' : (incDrawer.notifiable ? 'border-[#fecaca] bg-[#fef2f2]' : 'border-[#bbf7d0] bg-[#f0fdf4]')">
                                <div class="text-[12.5px] font-semibold text-slate-800">
                                    Breach assessment — <span x-text="incDrawer.notifiability_label"></span>
                                </div>

                                <template x-if="incDrawer.notifiability_reason">
                                    <div class="mt-1.5">
                                        <p class="m-0 text-[11.5px] leading-relaxed text-slate-600" x-text="incDrawer.notifiability_reason"></p>
                                        <p class="m-0 mt-1 text-[10.5px] text-slate-400" x-text="'Decided ' + incDrawer.notifiability_decided_at"></p>
                                    </div>
                                </template>

                                <p class="m-0 mt-2 text-[11px] leading-relaxed text-slate-500">
                                    A security alert is not automatically a personal-data breach. Record the reasoning either way —
                                    <strong>this system never files a report with anybody</strong>; your Data Protection Officer does that through the regulator's own channel.
                                </p>

                                <textarea x-model="notifReason" rows="2" placeholder="The reasoning behind this decision."
                                          class="mt-2.5 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                                <span x-show="err('reason')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('reason')"></span>

                                <div class="mt-2.5 flex flex-wrap gap-2">
                                    <button @click="decideNotifiability(false)" :disabled="busy" class="rounded-lg border border-[#bbf7d0] bg-white px-3 py-2 text-[11.5px] font-semibold text-[#15803d]">Not notifiable</button>
                                    <button @click="decideNotifiability(true)" :disabled="busy" class="rounded-lg border border-[#fecaca] bg-white px-3 py-2 text-[11.5px] font-semibold text-[#b91c1c]">Notifiable</button>
                                </div>

                                <div x-show="incDrawer.notifiable !== null" x-cloak class="mt-3 border-t border-slate-200 pt-3">
                                    <div class="text-[11px] font-semibold text-slate-600">Reporting status <span class="font-normal text-slate-400">· recorded by you, never sent by the system</span></div>
                                    <div class="mt-1.5 flex flex-wrap gap-2">
                                        <select x-model="notifStatus" class="min-w-40 flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800">
                                            <option value="">Choose…</option>
                                            <template x-for="n in incidents.notification_states" :key="n.key"><option :value="n.key" x-text="n.label"></option></template>
                                        </select>
                                        <button @click="saveNotification()" :disabled="busy || !notifStatus" class="rounded-lg border-none bg-[#0d4c8f] px-3 py-2 text-[11.5px] font-semibold text-white">Record</button>
                                    </div>
                                    <div x-show="incDrawer.notification_status_label" x-cloak class="mt-1.5 text-[11px] text-slate-500" x-text="'Currently: ' + incDrawer.notification_status_label"></div>
                                </div>
                            </div>

                            {{-- Status --}}
                            <div class="mb-4 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                                <div class="mb-2 text-[12.5px] font-semibold text-slate-800 dark:text-slate-200">Move it along</div>
                                <div class="flex flex-wrap gap-2">
                                    <select x-model="incStatus" class="min-w-36 flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800">
                                        <template x-for="s in incidents.statuses" :key="s.key"><option :value="s.key" x-text="s.label"></option></template>
                                    </select>
                                    <input x-model="incNote" placeholder="What changed" class="min-w-40 flex-[2] rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <button @click="saveIncidentStatus()" :disabled="busy" class="rounded-lg border-none bg-[#0d4c8f] px-3 py-2 text-[11.5px] font-semibold text-white">Save</button>
                                </div>
                                <span x-show="err('note')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('note')"></span>
                            </div>

                            {{-- Containment / resolution --}}
                            <div class="mb-4 rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                                <div class="mb-2 text-[12.5px] font-semibold text-slate-800 dark:text-slate-200">Containment &amp; resolution</div>
                                <div x-show="incDrawer.containment_action" x-cloak class="mb-2 rounded-lg bg-[#f8fafc] px-3 py-2 text-[11.5px] text-slate-600 dark:bg-slate-800 dark:text-slate-300" x-text="incDrawer.containment_action"></div>
                                <div x-show="incDrawer.resolution" x-cloak class="mb-2 rounded-lg bg-[#f0fdf4] px-3 py-2 text-[11.5px] text-[#15803d]" x-text="incDrawer.resolution"></div>
                                <textarea x-model="incContainment" rows="2" placeholder="What was done to contain it" class="mb-2 w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                                <textarea x-model="incResolution" rows="2" placeholder="How it was resolved" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                                <button @click="saveIncidentAction()" :disabled="busy" class="mt-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">Record</button>
                            </div>

                            {{-- Append-only history --}}
                            <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-800">
                                <div class="mb-1 text-[12.5px] font-semibold text-slate-800 dark:text-slate-200">History</div>
                                <p class="m-0 mb-3 text-[11px] text-slate-400">Append-only. Nothing here is overwritten — when each thing was known is the evidence.</p>
                                <div class="flex flex-col gap-2.5">
                                    <template x-for="(e, i) in incDrawer.history" :key="i">
                                        <div class="border-l-2 border-slate-200 pl-3 dark:border-slate-700">
                                            <div class="text-[11.5px] text-slate-700 dark:text-slate-300" x-text="e.summary"></div>
                                            <div class="mt-0.5 text-[10.5px] text-slate-400"><span x-text="e.actor"></span> · <span x-text="e.when"></span></div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- Temporary password after a reset --}}
        <div x-show="credential" x-cloak @click="credential = null" class="fixed inset-0 z-[250] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
            <div @click.stop class="w-[24rem] max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                    <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Temporary password</div>
                    <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="credential ? credential.name : ''"></div>
                </div>
                <template x-if="credential">
                    <div class="px-5 py-4">
                        <div class="rounded-lg border border-slate-200 bg-[#f8fafc] px-4 py-3 text-center dark:border-slate-700 dark:bg-slate-800">
                            <div class="font-mono text-lg font-bold tracking-wide text-slate-900 dark:text-slate-100" x-text="credential.password"></div>
                        </div>
                        <p class="m-0 mt-3 text-[11.5px] leading-relaxed text-slate-500">Hand this over directly. They will be asked to set their own on the next sign-in.</p>
                    </div>
                </template>
                <div class="flex justify-end border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    <button @click="credential = null" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Done</button>
                </div>
            </div>
        </div>

        <div x-show="toast" x-cloak x-transition class="fixed bottom-5 left-1/2 z-[300] -translate-x-1/2 rounded-lg bg-slate-900 px-4 py-2.5 text-[12.5px] font-medium text-white shadow-xl">
            <span x-text="toast"></span>
        </div>
    </div>
</x-layout>
