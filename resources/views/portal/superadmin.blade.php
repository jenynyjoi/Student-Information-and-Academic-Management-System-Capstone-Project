@php
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'overview', 'icon' => 'solar:widget-5-bold', 'label' => 'Overview', 'count' => null],
    ]],
    ['title' => 'Infrastructure', 'items' => [
        ['tab' => 'setup', 'icon' => 'solar:server-2-bold', 'label' => 'System Setup', 'count' => null],
        ['tab' => 'backups', 'icon' => 'solar:database-bold', 'label' => 'Database Backups', 'count' => null],
    ]],
    ['title' => 'Access & security', 'items' => [
        ['tab' => 'users', 'icon' => 'solar:shield-user-bold', 'label' => 'Admin Accounts', 'count' => null],
        ['tab' => 'logs', 'icon' => 'solar:document-text-bold', 'label' => 'Security Logs', 'count' => null],
    ]],
];
@endphp
<x-layout title="Super Admin — myMMSC" body-class="font-poppins">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
        <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    </x-slot:head>

    <script>
        function superadminPortalData() {
            const ACCOUNTS = [
                ['Fr. Ramon P. Dizon', 'director@mmsc.edu.ph', 'Admin', 'Active', 'Today, 7:42 AM'],
                ['Annalyn P. Reyes', 'cashier@mmsc.edu.ph', 'Cashier', 'Locked', 'Yesterday, 9:02 AM'],
                ['Ma. Rosario Cruz', 'registrar@mmsc.edu.ph', 'Registrar', 'Active', 'Today, 7:10 AM'],
            ];

            const ROLE_CHIP = { Admin: ['#ede9fe', '#6d28d9'], Cashier: ['#fef3c7', '#a16207'], Registrar: ['#dbeafe', '#1d4ed8'] };
            const SEV = { high: ['#fee2e2', '#b91c1c', 'CRITICAL'], med: ['#fef3c7', '#a16207', 'NOTICE'], low: ['#f1f5f9', '#475569', 'INFO'] };

            const LOGS = [
                ['high', '2026-07-28 11:52 PM', 'Account locked', 'system', '203.177.12.9', "auth_fail_count=10 user='cashier@mmsc.edu.ph' action=AUTO_LOCK"],
                ['med', '2026-07-28 11:00 PM', 'Backup completed', 'scheduler', 'internal', "job=nightly_backup snapshot='SNP-20260728-2300' size=214MB checksum=OK"],
                ['high', '2026-07-28 9:41 PM', 'Permission changed', 'Fr. Ramon P. Dizon', '192.168.1.10', "role='Guidance' capability='clearance.sign_off' old=view new=full"],
                ['med', '2026-07-28 7:10 AM', 'Admin account created', 'Jerome Dela Cruz', '192.168.1.24', "new_user='director@mmsc.edu.ph' role=Admin mfa_required=true"],
                ['low', '2026-07-28 6:58 AM', 'Sign-in success', 'Mark Anthony Sy', '112.204.8.77', "mfa=false ua='Chrome/124 Windows'"],
                ['high', '2026-07-26 4:47 PM', 'Export downloaded', 'Ma. Rosario Cruz', '192.168.1.33', "dataset=master_registry rows=441 reason='DepEd submission'"],
                ['low', '2026-07-25 6:15 PM', 'Config changed', 'Jerome Dela Cruz', '192.168.1.24', "setting=session_timeout old=60min new=30min"],
                ['high', '2026-07-24 1:14 PM', 'Restore rehearsal', 'Jerome Dela Cruz', '192.168.1.24', "snapshot='SNP-20260723-2300' target=sandbox production_impact=none"],
                ['med', '2026-07-23 8:02 AM', 'Server restart', 'Jerome Dela Cruz', '192.168.1.24', "reason='PHP version upgrade 8.1 to 8.3' downtime=4min"],
                ['low', '2026-07-22 5:30 PM', 'Failed sign-in', 'unknown', '77.91.4.201', "user='admin@mmsc.edu.ph' result=blocked_geo_mismatch"],
            ];

            return {
                screen: 'overview', collapsed: true, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
                userMenuOpen: false, toast: '', toastTimer: null, newAdminOpen: false,
                accountState: {}, sysPolicy: { mfaAdmin: true, geoBlock: true, autoLock: true, ipAllowlist: false },
                logFilter: 'All',
                forceRollbackOpen: false, forceRollbackText: '', rolloverBatchRolledBack: false,
                profile: { name: 'Jerome Dela Cruz', email: 'jdelacruz@mmsc.edu.ph', ini: 'JD' },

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
                    const map = { overview: 'Super Admin Overview', setup: 'System Setup', users: 'Admin Accounts & Unlocks', backups: 'Database Backups', logs: 'Security Logs' };
                    return map[this.screen] || map.overview;
                },
                get pageSubtitle() {
                    const map = {
                        overview: 'System health and the one thing that needs Super Admin attention',
                        setup: 'Server, database, and school-wide security policy',
                        users: 'Create Admin accounts and unlock any locked account',
                        backups: 'Snapshots, restore points, and manual backups',
                        logs: 'Raw, append-only server and account events',
                    };
                    return map[this.screen] || map.overview;
                },

                ini(name) { return name.split(' ').filter(w => /^[A-Za-z]/.test(w)).slice(0, 2).map(w => w[0]).join(''); },
                stFg(status) { return status === 'Active' ? '#16a34a' : '#dc2626'; },

                get accounts() {
                    return ACCOUNTS.map(a => ({ name: a[0], email: a[1], role: a[2], status: this.accountState[a[1]] || a[3], last: a[4] }));
                },
                get lockedCount() { return this.accounts.filter(a => a.status === 'Locked').length; },

                get navGroupsCounts() { return { users: this.lockedCount }; },

                get stats() {
                    return [
                        { label: 'System uptime (30d)', value: '99.94%', sub: 'no unplanned outages', icon: 'solar:server-square-bold', tileBg: '#eff6ff', tileFg: '#0d4c8f' },
                        { label: 'Database size', value: '214 MB', sub: '1,842 records', icon: 'solar:database-bold', tileBg: '#f0fdf4', tileFg: '#15803d' },
                        { label: 'Locked accounts', value: String(this.lockedCount), sub: 'awaiting Super Admin unlock', icon: 'solar:lock-keyhole-bold', tileBg: '#fef2f2', tileFg: '#b91c1c' },
                        { label: 'Admin accounts', value: String(this.accounts.filter(a => a.role === 'Admin').length), sub: 'granted School Director access', icon: 'solar:shield-user-bold', tileBg: '#f5f3ff', tileFg: '#6d28d9' },
                    ];
                },
                health: [
                    { label: 'Application server', detail: 'v2.4.1 · Manila DC', dot: '#22c55e', chip: 'HEALTHY', chipBg: '#dcfce7', chipFg: '#15803d' },
                    { label: 'Database (MySQL 8.0)', detail: '214 MB · 4 connections', dot: '#22c55e', chip: 'HEALTHY', chipBg: '#dcfce7', chipFg: '#15803d' },
                    { label: 'Document storage', detail: '4.2 GB of 10 GB', dot: '#22c55e', chip: '42%', chipBg: '#dcfce7', chipFg: '#15803d' },
                    { label: 'Nightly backup job', detail: 'last run 11:00 PM', dot: '#22c55e', chip: 'ON TIME', chipBg: '#dcfce7', chipFg: '#15803d' },
                    { label: 'Email delivery', detail: '3 bounced yesterday', dot: '#f29c35', chip: 'DEGRADED', chipBg: '#fef3c7', chipFg: '#a16207' },
                    { label: 'SSL certificate', detail: 'expires 14 Mar 2027', dot: '#22c55e', chip: 'VALID', chipBg: '#dcfce7', chipFg: '#15803d' },
                ],
                unlockCashier() {
                    this.accountState['cashier@mmsc.edu.ph'] = 'Active';
                    this.flash('cashier@mmsc.edu.ph unlocked and password reset');
                },

                serverFields: [
                    ['Environment', 'Production'], ['App version', 'v2.4.1'], ['PHP version', '8.3.6'],
                    ['Region', 'Manila, PH'], ['Domain', 'portal.mmsc.edu.ph'], ['TLS', 'Valid — expires 14 Mar 2027'],
                ].map(f => ({ label: f[0], value: f[1] })),
                dbFields: [
                    ['Engine', 'MySQL 8.0'], ['Host', 'db-prod-01.internal'], ['Size', '214 MB'],
                    ['Connections', '4 active / 50 max'], ['Last migration', '18 Jul 2026'],
                ].map(f => ({ label: f[0], value: f[1] })),
                testConnection() { this.flash('Database connection OK — 12ms round-trip'); },
                get sysPolicies() {
                    return [
                        { key: 'mfaAdmin', label: 'Require 2FA for Admin & Registrar roles', sub: 'Enforced school-wide' },
                        { key: 'geoBlock', label: 'Block sign-ins from outside the Philippines', sub: 'Flags and blocks anomalous IPs' },
                        { key: 'autoLock', label: 'Auto-lock after 10 failed attempts', sub: 'Only Super Admin can unlock' },
                        { key: 'ipAllowlist', label: 'Restrict Cashier login to office IPs', sub: 'Whitelist: 192.168.1.0/24' },
                    ].map(p => {
                        const on = !!this.sysPolicy[p.key];
                        return { key: p.key, label: p.label, sub: p.sub, track: on ? '#16a34a' : '#cbd5e1', justify: on ? 'flex-end' : 'flex-start' };
                    });
                },
                togglePolicy(key) { this.sysPolicy[key] = !this.sysPolicy[key]; },

                get accountRows() {
                    return this.accounts.map(a => {
                        const c = ROLE_CHIP[a.role] || ['#f1f5f9', '#475569'];
                        const locked = a.status === 'Locked';
                        return {
                            name: a.name, email: a.email, role: a.role, status: a.status, last: a.last,
                            ini: this.ini(a.name), avBg: c[0], avFg: c[1], roleBg: c[0], roleFg: c[1], stFg: this.stFg(a.status),
                            toggleLabel: locked ? 'Unlock account' : 'Lock account',
                            toggleFg: locked ? '#16a34a' : '#dc2626', toggleBorder: locked ? '#bbf7d0' : '#fecaca',
                        };
                    });
                },
                toggleAccountLock(email) {
                    const a = this.accounts.find(x => x.email === email);
                    const locked = a.status === 'Locked';
                    this.accountState[email] = locked ? 'Active' : 'Locked';
                    this.flash(locked ? a.name + ' unlocked' : a.name + ' locked out');
                },
                openNewAdmin() { this.newAdminOpen = true; },
                closeNewAdmin() { this.newAdminOpen = false; },

                backupStats: [
                    { label: 'Schedule', value: '11:00 PM', sub: 'nightly, automatic' },
                    { label: 'Retention', value: '30 days', sub: '30 snapshots kept' },
                    { label: 'Storage used', value: '4.2 GB', sub: 'of 10 GB allotted' },
                ],
                runBackup() { this.flash('Manual backup started — you will be notified when it verifies'); },

                get rolloverBatchActiveSA() { return !this.rolloverBatchRolledBack; },
                rolloverWindowLabel: 'Reversible by Registrar until 29 Jul 2026, 4:15 PM · zero payments received',
                openForceRollback() { this.forceRollbackOpen = true; this.forceRollbackText = ''; },
                closeForceRollback() { this.forceRollbackOpen = false; this.forceRollbackText = ''; },
                get forceRollbackCan() { return (this.forceRollbackText || '').trim().toUpperCase() === 'CONFIRM'; },
                confirmForceRollback() {
                    if (!this.forceRollbackCan) return;
                    this.forceRollbackOpen = false; this.forceRollbackText = ''; this.rolloverBatchRolledBack = true;
                    this.flash('Rollback forced — candidate records deleted, S.Y. 2026–2027 reopened');
                },
                restorePoints: [
                    ['28 Jul 2026, 11:00 PM', 'SNP-20260728-2300', 'Automatic', '214 MB', 'Verified'],
                    ['27 Jul 2026, 11:00 PM', 'SNP-20260727-2300', 'Automatic', '213 MB', 'Verified'],
                    ['26 Jul 2026, 4:15 PM', 'SNP-20260726-1615', 'Manual — pre-rollover', '212 MB', 'Verified'],
                    ['25 Jul 2026, 11:00 PM', 'SNP-20260725-2300', 'Automatic', '210 MB', 'Checksum warning'],
                ].map(r => ({
                    when: r[0], id: r[1], type: r[2], size: r[3], integrity: r[4],
                    fg: r[4] === 'Verified' ? '#16a34a' : '#a16207',
                    icon: r[4] === 'Verified' ? 'solar:check-circle-bold' : 'solar:danger-triangle-bold',
                })),
                restoreSnapshot(id) { this.flash(id + ' restore started'); },

                get logFilters() {
                    return ['All', 'Critical', 'Notice', 'Info'].map(label => {
                        const on = this.logFilter === label;
                        return { label, bg: on ? '#0b1224' : '#fff', fg: on ? '#fff' : '#64748b', border: on ? '#0b1224' : '#e2e8f0' };
                    });
                },
                get logCountLabel() { return LOGS.length + ' events in the last 7 days'; },
                get logRows() {
                    return LOGS.filter(l => this.logFilter === 'All' || SEV[l[0]][2] === this.logFilter.toUpperCase()).map(l => {
                        const sv = SEV[l[0]];
                        return { time: l[1], sev: sv[2], sevBg: sv[0], sevFg: sv[1], event: l[2], actor: l[3], ip: l[4], detail: l[5], rowBg: l[0] === 'high' ? '#fffbfb' : '#fff' };
                    });
                },
            };
        }
    </script>

    <div x-data="superadminPortalData()" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800">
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
                class="relative z-10 flex h-full flex-col bg-[#0b1224] transition-[width] duration-150 ease-out"
            >
                <div :class="!navExpanded ? 'lg:justify-center lg:px-2' : ''" class="flex h-17 flex-none items-center justify-start gap-2.5 bg-gradient-to-br from-[#0b1224] to-[#111827] px-4">
                    <x-mmsc-logo class="h-10 w-10 flex-none" />
                    <div :class="!navExpanded ? 'lg:hidden' : ''" class="flex min-w-0 flex-1 flex-col leading-tight">
                        <span class="text-[18px] font-bold tracking-tight text-white">MMSC</span>
                        <span class="text-[11px] font-semibold text-[#fde047]">Super Admin</span>
                    </div>
                    <button @click="mobileSidebarOpen = false" class="w-8 h-8 flex-none flex items-center justify-center rounded-lg border-none bg-transparent text-slate-400 cursor-pointer lg:hidden" aria-label="Close menu">
                        <iconify-icon icon="solar:close-circle-linear" width="20"></iconify-icon>
                    </button>
                </div>

                <nav class="nsb flex flex-1 flex-col gap-0.5 overflow-y-auto p-3">
                    @foreach ($navGroups as $g)
                        <div class="mb-1.5 flex flex-col gap-0.5">
                            <div x-show="navExpanded" x-cloak class="flex items-center gap-2 px-3 pb-1.5 pt-2.5">
                                <span class="whitespace-nowrap text-[10px] font-bold uppercase tracking-[.11em] text-slate-500">{{ $g['title'] }}</span>
                                <span class="h-px flex-1 bg-slate-800"></span>
                            </div>
                            <div x-show="!navExpanded" x-cloak class="mx-2 mb-1.5 mt-1 h-px bg-slate-800"></div>
                            @foreach ($g['items'] as $n)
                                <button
                                    @click="go('{{ $n['tab'] }}')"
                                    :class="[navExpanded ? 'justify-start' : 'justify-center', screen === '{{ $n['tab'] }}' ? 'bg-slate-800 text-white' : 'bg-transparent text-slate-400']"
                                    class="group relative flex h-10 w-full items-center gap-3 rounded-lg border-none px-3 text-left text-[13.5px] font-medium"
                                >
                                    <iconify-icon icon="{{ $n['icon'] }}" width="18" class="flex-none" :style="screen === '{{ $n['tab'] }}' ? 'color:#fde047' : 'color:#64748b'"></iconify-icon>
                                    <span x-show="navExpanded" x-cloak class="flex-1">{{ $n['label'] }}</span>
                                    <template x-if="navExpanded && navGroupsCounts['{{ $n['tab'] }}']">
                                        <span :class="screen === '{{ $n['tab'] }}' ? 'bg-[#fde047] text-[#0b1224]' : 'bg-slate-700 text-slate-300'" class="flex-none rounded-full px-1.5 py-0.5 text-[10.5px] font-bold" x-text="navGroupsCounts['{{ $n['tab'] }}']"></span>
                                    </template>
                                    <span
                                        x-show="collapsed && !sidebarHover"
                                        x-cloak
                                        class="pointer-events-none absolute left-full top-1/2 z-[70] ml-2 -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-800 px-2.5 py-1.5 text-[11.5px] font-semibold text-white opacity-0 shadow-lg transition-opacity duration-150 group-hover:opacity-100"
                                    >{{ $n['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                </nav>
                <div class="hidden border-t border-slate-800 p-3 lg:flex" :class="navExpanded ? 'justify-start' : 'justify-center'">
                    <button @click="collapsed = !collapsed" :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'" class="flex h-8 w-8 flex-none items-center justify-center rounded-[9px] border border-slate-800 bg-transparent text-slate-500 hover:border-slate-600 hover:text-white">
                        <iconify-icon :icon="collapsed ? 'solar:alt-arrow-right-linear' : 'solar:alt-arrow-left-linear'" width="16"></iconify-icon>
                    </button>
                </div>
            </div>
        </aside>

        {{-- MAIN COLUMN --}}
        <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
            {{-- HEADER --}}
            <header class="flex min-h-16 flex-none flex-wrap items-center justify-between gap-y-2.5 bg-gradient-to-br from-[#0b1224] to-[#111827] px-3 sm:px-6 py-3">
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
                    <div class="hidden h-9 items-center gap-2 rounded-lg border border-[#dcfce7] bg-[#f0fdf4] px-3 sm:inline-flex">
                        <span class="h-1.75 w-1.75 flex-none rounded-full bg-emerald-500"></span>
                        <span class="whitespace-nowrap text-xs font-semibold text-[#15803d]">All systems normal</span>
                    </div>
                    <span class="hidden w-px h-6 bg-white/15 sm:block flex-none"></span>
                    <div class="relative" @click.outside="userMenuOpen = false">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-full border border-white/20 bg-white/5 py-1 pl-1 pr-2 cursor-pointer">
                            <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-full bg-gradient-to-br from-[#0b1224] to-slate-600 text-[11.5px] font-bold text-white" x-text="profile.ini"></div>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-slate-400"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-60 w-58 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)]">
                            <div class="mb-1.25 border-b border-slate-100 px-2.5 pb-2.25 pt-2.5">
                                <div class="text-[12.5px] font-semibold text-slate-700" x-text="profile.name"></div>
                                <div class="text-[11px] text-slate-400" x-text="profile.email + ' · Super Admin (IT Owner)'"></div>
                            </div>
                            <button type="submit" form="logout-form" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-red-600">
                                <iconify-icon icon="solar:logout-3-linear" width="15" class="flex-none"></iconify-icon>Sign out
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="nsb flex-1 overflow-y-auto p-3 sm:p-6">

                {{-- OVERVIEW --}}
                <div x-show="screen === 'overview'" class="flex flex-col gap-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <template x-for="s in stats" :key="s.label">
                            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)]">
                                <div class="mb-3 flex items-center justify-between gap-2.5">
                                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg" :style="'background:' + s.tileBg">
                                        <iconify-icon :icon="s.icon" width="21" :style="'color:' + s.tileFg"></iconify-icon>
                                    </div>
                                    <h3 class="m-0 text-[26px] font-bold leading-none tracking-tight text-slate-900" x-text="s.value"></h3>
                                </div>
                                <p class="m-0 text-[13px] font-medium text-slate-700" x-text="s.label"></p>
                                <p class="m-0 mt-0.75 text-[11.5px] text-slate-400" x-text="s.sub"></p>
                            </div>
                        </template>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)]">
                        <div class="mb-3.75 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <iconify-icon icon="solar:server-square-bold" width="18" class="text-slate-700"></iconify-icon>
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900">System Health</h3>
                            </div>
                            <span class="text-[11px] text-slate-400">last checked 2 min ago</span>
                        </div>
                        <div class="grid grid-cols-1 gap-2.75 sm:grid-cols-2">
                            <template x-for="h in health" :key="h.label">
                                <div class="flex items-center gap-3 rounded-[10px] border border-slate-100 px-3.25 py-2.75">
                                    <span class="h-2 w-2 flex-none rounded-full" :style="'background:' + h.dot"></span>
                                    <span class="min-w-0 flex-1 truncate text-[12.5px] font-medium text-slate-700" x-text="h.label"></span>
                                    <span class="flex-none whitespace-nowrap text-[11.5px] text-slate-500" x-text="h.detail"></span>
                                    <span class="flex-none rounded-full px-2 py-0.75 text-[10px] font-bold tracking-[.04em]" :style="'background:' + h.chipBg + ';color:' + h.chipFg" x-text="h.chip"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="rounded-xl border border-dashed border-[#fde68a] bg-[#fffbeb] p-4.5">
                        <div class="mb-2.25 flex items-center gap-2.25">
                            <iconify-icon icon="solar:danger-triangle-bold" width="17" class="text-[#d97706]"></iconify-icon>
                            <div class="text-[12.5px] font-semibold text-slate-900">Locked account needs review</div>
                        </div>
                        <div class="text-[11.5px] leading-relaxed text-[#78350f]">11 failed sign-ins on <strong>cashier@mmsc.edu.ph</strong> auto-locked the account. Unlocking is a Super Admin action.</div>
                        <div class="mt-3.25 flex gap-2">
                            <button @click="go('users')" class="h-8 rounded-lg border border-[#d97706] bg-white px-3 text-[11.5px] font-semibold text-[#b45309] cursor-pointer">Review account</button>
                            <button @click="unlockCashier()" class="h-8 rounded-lg border-none bg-mmsc-blue px-3 text-[11.5px] font-semibold text-white cursor-pointer">Unlock &amp; reset</button>
                        </div>
                    </div>
                </div>

                {{-- SYSTEM SETUP --}}
                <div x-show="screen === 'setup'" x-cloak class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)]">
                        <div class="mb-4 flex items-center gap-2.5">
                            <iconify-icon icon="solar:server-2-bold" width="18" class="text-slate-700"></iconify-icon>
                            <h3 class="m-0 text-[13.5px] font-semibold text-slate-900">Server &amp; environment</h3>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <template x-for="f in serverFields" :key="f.label">
                                <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-2.75 last:border-0">
                                    <span class="text-xs text-slate-500" x-text="f.label"></span>
                                    <span class="text-right text-[12.5px] font-semibold text-slate-900" x-text="f.value"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)]">
                        <div class="mb-4 flex items-center gap-2.5">
                            <iconify-icon icon="solar:database-bold" width="18" class="text-slate-700"></iconify-icon>
                            <h3 class="m-0 text-[13.5px] font-semibold text-slate-900">Database configuration</h3>
                        </div>
                        <div class="flex flex-col gap-0.5">
                            <template x-for="f in dbFields" :key="f.label">
                                <div class="flex items-center justify-between gap-3 border-b border-slate-100 py-2.75 last:border-0">
                                    <span class="text-xs text-slate-500" x-text="f.label"></span>
                                    <span class="text-right text-[12.5px] font-semibold text-slate-900" x-text="f.value"></span>
                                </div>
                            </template>
                        </div>
                        <button @click="testConnection()" class="mt-3.75 h-8.5 w-full rounded-lg border border-mmsc-blue bg-white text-xs font-semibold text-mmsc-blue cursor-pointer">Test connection</button>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] lg:col-span-2">
                        <div class="mb-4 flex items-center gap-2.5">
                            <iconify-icon icon="solar:shield-keyhole-bold" width="18" class="text-slate-700"></iconify-icon>
                            <h3 class="m-0 text-[13.5px] font-semibold text-slate-900">System-wide security policy</h3>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <template x-for="p in sysPolicies" :key="p.key">
                                <div class="flex items-center gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-medium text-slate-700" x-text="p.label"></div>
                                        <div class="mt-0.5 text-[11px] text-slate-400" x-text="p.sub"></div>
                                    </div>
                                    <button @click="togglePolicy(p.key)" :style="'background:' + p.track + ';justify-content:' + p.justify" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition"><span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(0,0,0,.25)]"></span></button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- ADMIN ACCOUNTS --}}
                <div x-show="screen === 'users'" x-cloak class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)]">
                    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4">
                        <div class="min-w-50 flex-1">
                            <div class="text-[13.5px] font-semibold text-slate-900">Admin accounts &amp; account unlocks</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Super Admin creates Admin accounts and unlocks any account school-wide</div>
                        </div>
                        <button @click="openNewAdmin()" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg border-none bg-mmsc-blue px-3.25 text-xs font-semibold text-white cursor-pointer">
                            <iconify-icon icon="solar:user-plus-bold" width="14"></iconify-icon>New Admin account
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-165 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="bg-[#f8fafc]">
                                    <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">User</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Role</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Status</th>
                                    <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Last sign-in</th>
                                    <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="u in accountRows" :key="u.email">
                                    <tr class="border-t border-slate-100">
                                        <td class="px-5 py-3">
                                            <div class="flex items-center gap-2.75">
                                                <span class="flex h-8 w-8 flex-none items-center justify-center rounded-full text-[11px] font-bold" :style="'background:' + u.avBg + ';color:' + u.avFg" x-text="u.ini"></span>
                                                <span class="min-w-0">
                                                    <span class="block font-semibold text-slate-900" x-text="u.name"></span>
                                                    <span class="block text-[11px] text-slate-400" x-text="u.email"></span>
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-3">
                                            <span class="rounded-full px-2.5 py-0.75 text-[10.5px] font-bold" :style="'background:' + u.roleBg + ';color:' + u.roleFg" x-text="u.role"></span>
                                        </td>
                                        <td class="px-3 py-3">
                                            <span class="inline-flex items-center gap-1.5 text-[11.5px] font-semibold" :style="'color:' + u.stFg">
                                                <span class="h-1.75 w-1.75 rounded-full" :style="'background:' + u.stFg"></span><span x-text="u.status"></span>
                                            </span>
                                        </td>
                                        <td class="px-3 py-3 text-slate-500" x-text="u.last"></td>
                                        <td class="px-5 py-3 text-right">
                                            <button @click="toggleAccountLock(u.email)" class="h-7.5 rounded-lg border px-3 text-[11.5px] font-semibold cursor-pointer" :style="'border-color:' + u.toggleBorder + ';color:' + u.toggleFg" x-text="u.toggleLabel"></button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- DATABASE BACKUPS --}}
                <div x-show="screen === 'backups'" x-cloak class="flex flex-col gap-4">
                    <div class="rounded-xl border border-[#dbeafe] bg-[#eff6ff] p-5">
                        <div class="mb-2.5 flex items-center gap-2.5">
                            <iconify-icon icon="solar:restart-square-bold" width="18" class="text-mmsc-blue"></iconify-icon>
                            <h3 class="m-0 text-[13.5px] font-semibold text-slate-900">Year-End Rollover — backup authority</h3>
                        </div>
                        <div class="mb-3.5 text-[11.5px] leading-relaxed text-slate-600">Registrar cancels an unconfirmed candidate batch directly within the 72-hour, pre-payment window — that's their standard operation, not yours. Superadmin only force-rolls-back if that window has closed, or a hard database rollback is needed for a technical reason.</div>
                        <div x-show="rolloverBatchActiveSA" x-cloak class="flex items-center gap-3.5 rounded-[10px] border border-[#fed7aa] bg-[#fff7ed] px-4 py-3.5">
                            <div class="min-w-0 flex-1">
                                <div class="text-[12.5px] font-semibold text-slate-900">445 candidate records · S.Y. 2027–2028</div>
                                <div class="mt-0.75 text-[11px] text-[#9a6b3f]" x-text="rolloverWindowLabel"></div>
                            </div>
                            <button @click="openForceRollback()" class="h-8.5 flex-none rounded-lg border border-red-600 bg-white px-3.5 text-[11.5px] font-bold text-red-600 cursor-pointer">Force rollback</button>
                        </div>
                        <div x-show="!rolloverBatchActiveSA" x-cloak class="text-[11.5px] text-slate-400">No active candidate batch right now.</div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)]">
                        <div class="flex flex-wrap items-center gap-3.5">
                            <span class="flex h-11.5 w-11.5 flex-none items-center justify-center rounded-xl bg-[#dcfce7]">
                                <iconify-icon icon="solar:cloud-check-bold" width="24" class="text-[#15803d]"></iconify-icon>
                            </span>
                            <div class="min-w-45 flex-1">
                                <div class="text-sm font-bold text-slate-900">Last backup completed</div>
                                <div class="mt-0.75 text-xs text-slate-500">28 July 2026, 11:00 PM · 1,842 records · 214 MB · verified</div>
                            </div>
                            <button @click="runBackup()" class="flex h-9 flex-none items-center gap-1.75 rounded-lg border-none bg-mmsc-blue px-3.5 text-xs font-semibold text-white cursor-pointer">
                                <iconify-icon icon="solar:refresh-circle-bold" width="15"></iconify-icon>Back up now
                            </button>
                        </div>
                        <div class="my-4.5 h-px bg-slate-100"></div>
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
                            <template x-for="b in backupStats" :key="b.label">
                                <div class="rounded-[10px] border border-slate-100 p-3.5">
                                    <div class="text-[10px] font-bold uppercase tracking-[.06em] text-slate-400" x-text="b.label"></div>
                                    <div class="mt-1.75 text-lg font-bold text-slate-900" x-text="b.value"></div>
                                    <div class="mt-0.5 text-[11px] text-slate-400" x-text="b.sub"></div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)]">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                            <div>
                                <div class="text-[13.5px] font-semibold text-slate-900">Restore points</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Nightly snapshots kept for 30 days · restoring is logged</div>
                            </div>
                            <span class="text-[11px] text-slate-400">Retention: 30 days</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-150 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc]">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Snapshot</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Type</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Size</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Integrity</th>
                                        <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in restorePoints" :key="r.id">
                                        <tr class="border-t border-slate-100">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-900" x-text="r.when"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="r.id"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="r.type"></td>
                                            <td class="px-3 py-3 text-slate-500" x-text="r.size"></td>
                                            <td class="px-3 py-3">
                                                <span class="inline-flex items-center gap-1.5 text-[11.5px] font-semibold" :style="'color:' + r.fg">
                                                    <iconify-icon :icon="r.icon" width="14"></iconify-icon><span x-text="r.integrity"></span>
                                                </span>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <button @click="restoreSnapshot(r.id)" class="h-7.5 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-mmsc-blue cursor-pointer">Restore</button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- SECURITY LOGS --}}
                <div x-show="screen === 'logs'" x-cloak class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)]">
                    <div class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 px-5 py-4">
                        <div class="min-w-50 flex-1">
                            <div class="text-[13.5px] font-semibold text-slate-900">Raw security &amp; system log</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="'Append-only · ' + logCountLabel + ' · every account and server event'"></div>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="f in logFilters" :key="f.label">
                                <button @click="logFilter = f.label" class="h-8 rounded-lg border px-3 text-[11.5px] font-semibold cursor-pointer" :style="'border-color:' + f.border + ';background:' + f.bg + ';color:' + f.fg" x-text="f.label"></button>
                            </template>
                        </div>
                        <button class="flex h-8 flex-none items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-mmsc-blue cursor-pointer">
                            <iconify-icon icon="solar:download-minimalistic-linear" width="14"></iconify-icon>Export CSV
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-225 border-collapse text-xs">
                            <thead>
                                <tr class="bg-[#f8fafc]">
                                    <th class="px-5 py-2.5 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Timestamp</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Severity</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Event</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Actor</th>
                                    <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Source IP</th>
                                    <th class="px-5 py-2.5 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Raw detail</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(l, i) in logRows" :key="i">
                                    <tr class="border-t border-slate-100" :style="'background:' + l.rowBg">
                                        <td class="whitespace-nowrap px-5 py-2.5 text-slate-400" x-text="l.time"></td>
                                        <td class="px-3 py-2.5">
                                            <span class="rounded-[5px] px-2 py-0.5 text-[9.5px] font-bold tracking-[.05em]" :style="'background:' + l.sevBg + ';color:' + l.sevFg" x-text="l.sev"></span>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-2.5 font-semibold text-slate-900" x-text="l.event"></td>
                                        <td class="whitespace-nowrap px-3 py-2.5 text-slate-600" x-text="l.actor"></td>
                                        <td class="whitespace-nowrap px-3 py-2.5 text-slate-400" x-text="l.ip"></td>
                                        <td class="px-5 py-2.5 font-mono text-[11px] text-slate-500" x-text="l.detail"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <div x-show="!logRows.length" x-cloak class="px-5 py-9 text-center text-[12.5px] text-slate-400">No events match this filter</div>
                    </div>
                </div>

            </main>
        </div>

        {{-- NEW ADMIN MODAL --}}
        <div x-show="newAdminOpen" x-cloak @click="closeNewAdmin()" class="fixed inset-0 z-80 flex items-center justify-center bg-slate-900/50 p-6">
            <div @click.stop class="w-full max-w-120 overflow-hidden rounded-[14px] bg-white shadow-[0_24px_60px_-12px_rgba(0,0,0,.4)]">
                <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <div class="text-sm font-bold text-slate-900">Create an Admin / School Director account</div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400">Only the Super Admin can grant this level of access.</div>
                    </div>
                    <button @click="closeNewAdmin()" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 cursor-pointer">
                        <iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon>
                    </button>
                </div>
                <div class="flex flex-col gap-3.5 px-5 py-5">
                    <div>
                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Full name</label>
                        <input placeholder="Fr. Juan D. Santos" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] outline-none">
                    </div>
                    <div>
                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">School email</label>
                        <input placeholder="name@mmsc.edu.ph" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] outline-none">
                    </div>
                    <div class="flex gap-2.75 rounded-[10px] border border-[#dbeafe] bg-[#eff6ff] px-3.5 py-3.25">
                        <iconify-icon icon="solar:shield-check-bold" width="17" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="text-[11.5px] leading-relaxed text-[#1e3a5f]">Two-factor authentication is mandatory for this role and will be required on first sign-in.</div>
                    </div>
                </div>
                <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5 py-3.5">
                    <button @click="closeNewAdmin()" class="h-9 rounded-lg border border-slate-200 bg-white px-3.5 text-[12.5px] font-semibold text-slate-500 cursor-pointer">Cancel</button>
                    <button @click="closeNewAdmin()" class="flex h-9 items-center gap-1.75 rounded-lg border-none bg-mmsc-blue px-3.5 text-[12.5px] font-semibold text-white cursor-pointer">
                        <iconify-icon icon="solar:user-plus-bold" width="15"></iconify-icon>Create account
                    </button>
                </div>
            </div>
        </div>

        {{-- FORCE ROLLBACK MODAL --}}
        <div x-show="forceRollbackOpen" x-cloak @click="closeForceRollback()" class="fixed inset-0 z-80 flex items-center justify-center bg-slate-900/55 p-6">
            <div @click.stop class="w-full max-w-120 overflow-hidden rounded-[14px] bg-white shadow-[0_24px_60px_-12px_rgba(0,0,0,.45)]">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4">
                    <span class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-[10px] bg-red-100">
                        <iconify-icon icon="solar:danger-triangle-bold" width="19" class="text-red-600"></iconify-icon>
                    </span>
                    <div>
                        <div class="text-sm font-bold text-slate-900">Force rollback — Year-End Rollover</div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400">Hard database rollback · not the standard cancel</div>
                    </div>
                </div>
                <div class="flex flex-col gap-3 px-5 py-4.5">
                    <div class="text-[12.5px] leading-relaxed text-slate-600">This directly deletes the 445 candidate records for S.Y. 2027–2028 and restores S.Y. 2026–2027 to open status, bypassing the normal Registrar cancel. Use this only because the 72-hour window has closed or a technical rollback is required.</div>
                    <div>
                        <label class="mb-1.5 block text-[11px] font-semibold text-slate-500">Type CONFIRM to proceed</label>
                        <input x-model="forceRollbackText" placeholder="CONFIRM" class="h-9.5 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[12.5px] outline-none">
                    </div>
                </div>
                <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5 py-3.5">
                    <button @click="closeForceRollback()" class="h-9 rounded-lg border border-slate-200 bg-white px-3.5 text-[12.5px] font-semibold text-slate-500 cursor-pointer">Cancel</button>
                    <button @click="confirmForceRollback()" :disabled="!forceRollbackCan" :style="'opacity:' + (forceRollbackCan ? '1' : '.5') + ';cursor:' + (forceRollbackCan ? 'pointer' : 'not-allowed')" class="h-9 rounded-lg border-none bg-red-600 px-3.5 text-[12.5px] font-bold text-white">Force rollback</button>
                </div>
            </div>
        </div>

        {{-- TOAST --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 z-90 flex -translate-x-1/2 items-center gap-2.25 rounded-[10px] bg-slate-900 px-5 py-3 text-[12.5px] font-semibold text-white shadow-[0_18px_40px_-12px_rgba(0,0,0,.5)]">
            <iconify-icon icon="solar:check-circle-bold" width="16" class="text-emerald-400"></iconify-icon><span x-text="toast"></span>
        </div>
    </div>
</x-layout>
