@php
/*
|--------------------------------------------------------------------------
| ADMINISTRATOR PORTAL
|--------------------------------------------------------------------------
|
| ADMIN GOVERNS THE SYSTEM; IT IS NOT ANOTHER OPERATIONAL DEPARTMENT.
|
| Six screens: Dashboard, User Management, School Configuration, System
| Configuration, Security & Audit, System Health. Admin owns accounts, roles,
| the school's configuration, security and the audit trail — and *monitors* the
| departments without doing their work.
|
| What the earlier version of this portal had and this deliberately does not,
| each because it belonged to somebody else:
|
|   Finance & Fees (collections, refunds, void receipts)
|       -> Accounting's ledger owns money end to end. Admin configures the
|          RATES; it never sees a day's till.
|   Approvals & Overrides (grade changes)
|       -> A correction is the Adviser's to request and the Registrar's to
|          authorise, audited there. An Admin who could edit a mark could
|          change a child's record with no academic review at all.
|   Enrollment / clearance overrides
|       -> The School Head's exception queue already does this properly: an
|          approval that authorises rather than executes, reason on the record.
|   Year-end rollover policies
|       -> EOSY runs Adviser -> Registrar. It is the Registrar's screen.
|   New Student Account
|       -> A family account follows a LEARNER RECORD. The Registrar enrols or
|          imports the child and provisioning issues the invitation; Admin
|          handles the exception (resend, unlock, suspend), never the creation.
|   Section management
|       -> Admin sets the structure (which grades exist, how large a section
|          may be). The Registrar creates sections and places children.
|
| Every payload comes from App\Support\AdminPortalPresenter. Only the Dashboard
| is seeded into the page; every other screen is fetched on first open, the
| same treatment the Registrar portal uses and for the same reason — the
| database is remote, so a page costs what it costs in round trips.
|
| This file uses the SAFE Alpine pattern: a `<script>function adminPortalData()`
| factory referenced by `x-data="adminPortalData()"`, so @json() is used inside
| a script block rather than an HTML attribute. See the gotcha in CLAUDE.md.
*/

$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'solar:widget-5-bold'],
    ]],
    ['title' => 'User management', 'items' => [
        ['key' => 'staff', 'label' => 'Staff Accounts', 'icon' => 'solar:users-group-two-rounded-bold'],
        ['key' => 'family', 'label' => 'Student & Parent Accounts', 'icon' => 'solar:user-hand-up-bold'],
        ['key' => 'roles', 'label' => 'Roles & Permissions', 'icon' => 'solar:shield-user-bold'],
    ]],
    ['title' => 'Configuration', 'items' => [
        ['key' => 'school', 'label' => 'School Information', 'icon' => 'solar:buildings-2-bold'],
        ['key' => 'academic', 'label' => 'Academic Structure', 'icon' => 'solar:diploma-bold'],
        ['key' => 'fees', 'label' => 'Fee Configuration', 'icon' => 'solar:wallet-money-bold'],
    ]],
    ['title' => 'Security & audit', 'items' => [
        ['key' => 'security', 'label' => 'Security', 'icon' => 'solar:shield-keyhole-bold'],
        ['key' => 'audit', 'label' => 'Audit Log', 'icon' => 'solar:document-text-bold'],
    ]],
    ['title' => 'System', 'items' => [
        ['key' => 'health', 'label' => 'System Health', 'icon' => 'solar:pulse-bold'],
    ]],
];

$titles = [
    'dashboard' => ['Admin Dashboard', 'Accounts, security and system state — the departments run their own work'],
    'staff' => ['Staff Accounts', 'Who can sign in, in what role, and in what state'],
    'family' => ['Student & Parent Accounts', 'Accounts that follow a learner record — invite, unlock, suspend'],
    'roles' => ['Roles & Permissions', 'What each portal role may do'],
    'school' => ['School Information', 'The identity printed on every DepEd form the school exports'],
    'academic' => ['Academic Structure', 'Which grades the school offers, and how large a section may be'],
    'fees' => ['Fee Configuration', 'What a year costs. Accounting draws the assessments from these rates'],
    'security' => ['Security', 'Account state, two-factor coverage, and recent access changes'],
    'audit' => ['Audit Log', 'Every recorded action — append-only'],
    'health' => ['System Health', 'Database, storage, email, background jobs and backup'],
];

$roleChip = [
    'admin' => ['#ede9fe', '#6d28d9'],
    'super_admin' => ['#f3e8ff', '#7e22ce'],
    'registrar' => ['#dbeafe', '#1d4ed8'],
    'adviser' => ['#dcfce7', '#15803d'],
    'accounting' => ['#fef3c7', '#a16207'],
    'library' => ['#e0f2fe', '#0369a1'],
    'guidance' => ['#fce7f3', '#be185d'],
    'canteen' => ['#ffedd5', '#c2410c'],
    'school_head' => ['#e2e8f0', '#334155'],
    'student' => ['#e0f2fe', '#075985'],
    'parent' => ['#f1f5f9', '#475569'],
];

$statusChip = [
    'Active' => ['#dcfce7', '#15803d'],
    'Locked' => ['#fee2e2', '#b91c1c'],
    'Suspended' => ['#f1f5f9', '#64748b'],
    'Pending Activation' => ['#fef3c7', '#a16207'],
];
@endphp
<x-layout title="myMMSC Admin Portal" body-class="font-poppins">
    <x-slot:head>
    </x-slot:head>

    <script>
        function adminPortalData() {
            return {
                screen: 'dashboard',
                collapsed: false, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
                userMenuOpen: false,
                csrfToken: document.querySelector('meta[name="csrf-token"]').content,
                toast: '', toastTimer: null,

                /* ---- seeded by AdminPortalController; the rest arrives on first open ---- */
                dash: @json($dashboardRaw),
                accounts: @json($accountsRaw),
                permissions: @json($permissionsRaw),
                config: @json($configurationRaw),
                fees: @json($feesRaw),
                audit: @json($auditRaw),
                security: @json($securityRaw),
                health: @json($healthRaw),

                roleChip: @json($roleChip),
                statusChip: @json($statusChip),
                titles: @json($titles),

                /* ================= LAZY SCREENS =================
                 * Only the Dashboard is seeded. Every other screen asks for its
                 * own data the first time it is opened, because the database is
                 * remote and each query is a fixed round trip whatever it
                 * returns. Tracked per SOURCE rather than per screen: Staff and
                 * Student/Parent accounts are one payload, and opening the
                 * second must not refetch what the first already has.
                 */
                sources: {
                    dashboard: ['syncDashboard'],
                    staff: ['syncAccounts'],
                    family: ['syncAccounts'],
                    roles: ['syncPermissions'],
                    school: ['syncConfiguration'],
                    academic: ['syncConfiguration'],
                    fees: ['syncConfiguration'],
                    security: ['syncSecurity'],
                    audit: ['syncAudit'],
                    health: ['syncHealth'],
                },
                srcLoaded: {}, srcBusy: {}, srcFailed: {},

                /* Driven from init() and a $watch, deliberately not x-effect: an
                 * effect tracks every reactive read in its own body, and this
                 * both reads and writes srcBusy, so it would re-run itself and
                 * retry a failed fetch forever. */
                async ensure(screen, force = false) {
                    const jobs = (this.sources[screen] || []).filter(j =>
                        !this.srcBusy[j] && (force || (!this.srcLoaded[j] && !this.srcFailed[j]))
                    );
                    if (!jobs.length) return;

                    await Promise.all(jobs.map(async job => {
                        this.srcBusy[job] = true;
                        this.srcFailed[job] = false;
                        try {
                            const ok = await this[job]();
                            if (ok === false) { this.srcFailed[job] = true; } else { this.srcLoaded[job] = true; }
                        } catch (e) { this.srcFailed[job] = true; }
                        finally { this.srcBusy[job] = false; }
                    }));
                },
                retry(screen) { this.ensure(screen, true); },
                loadingSrc(job) { return !!this.srcBusy[job] && !this.srcLoaded[job]; },
                loading(screen) { return (this.sources[screen] || []).some(j => this.loadingSrc(j)); },
                failed(screen) { return (this.sources[screen] || []).some(j => this.srcFailed[j] && !this.srcBusy[j]); },

                async getJson(url) {
                    try {
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        return res.ok ? await res.json() : null;
                    } catch (e) { return null; }
                },

                async syncDashboard() { const d = await this.getJson('{{ route('admin.sync.dashboard') }}'); if (!d) return false; this.dash = d; return true; },
                async syncAccounts() { const d = await this.getJson('{{ route('admin.sync.accounts') }}'); if (!d) return false; this.accounts = d; return true; },
                async syncPermissions() { const d = await this.getJson('{{ route('admin.sync.permissions') }}'); if (!d) return false; this.permissions = d; return true; },
                async syncConfiguration() {
                    const d = await this.getJson('{{ route('admin.sync.configuration') }}');
                    if (!d) return false;
                    this.config = d.configuration; this.fees = d.fees; this.loadProfileDraft();
                    return true;
                },
                async syncSecurity() {
                    const d = await this.getJson('{{ route('admin.sync.security') }}');
                    if (!d) return false;
                    this.security = d.security;
                    return true;
                },
                async syncAudit() {
                    const params = new URLSearchParams();
                    if (this.auditKind && this.auditKind !== 'All') params.set('kind', this.auditKind);
                    if (this.auditQuery.trim()) params.set('q', this.auditQuery.trim());
                    const d = await this.getJson('{{ route('admin.sync.audit') }}' + (params.toString() ? '?' + params : ''));
                    if (!d) return false;
                    this.audit = d;
                    return true;
                },
                async syncHealth() { const d = await this.getJson('{{ route('admin.sync.health') }}'); if (!d) return false; this.health = d; return true; },

                init() {
                    this.ensure(this.screen);
                    this.$watch('screen', s => this.ensure(s));
                },

                /* ---- chrome ---- */
                go(screen) { this.screen = screen; this.userMenuOpen = false; this.mobileSidebarOpen = false; },
                get navExpanded() { return !this.collapsed || this.sidebarHover; },
                sidebarMouseEnter() {
                    if (!this.collapsed) return;
                    clearTimeout(this.sidebarHoverTimer);
                    this.sidebarHoverTimer = setTimeout(() => { this.sidebarHover = true; }, 150);
                },
                sidebarMouseLeave() { clearTimeout(this.sidebarHoverTimer); this.sidebarHover = false; },
                get pageTitle() { return (this.titles[this.screen] || ['Admin'])[0]; },
                get pageSubtitle() { return (this.titles[this.screen] || ['', ''])[1]; },
                flash(msg) { this.toast = msg; clearTimeout(this.toastTimer); this.toastTimer = setTimeout(() => { this.toast = ''; }, 3200); },

                chipFor(map, key) { return (map[key] || ['#f1f5f9', '#64748b']); },

                /* ---- shared POST ---- */
                busy: false, errors: {},
                err(field) { return (this.errors[field] || [])[0] || ''; },
                async post(url, body, method = 'POST') {
                    if (this.busy) return null;
                    this.busy = true; this.errors = {};
                    try {
                        const res = await fetch(url, {
                            method,
                            headers: {
                                'X-CSRF-TOKEN': this.csrfToken,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify(body || {}),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.errors = data.errors || {};
                            this.flash(Object.values(data.errors || {}).flat()[0] || data.message || 'That could not be saved.');
                            return null;
                        }
                        if (data.accounts) this.accounts = data.accounts;
                        if (data.security) this.security = data.security;
                        if (data.permissions) this.permissions = data.permissions;
                        if (data.configuration) this.config = data.configuration;
                        if (data.fees) this.fees = data.fees;
                        if (data.message) this.flash(data.message);
                        return data;
                    } catch (e) {
                        this.flash('Could not reach the server.');
                        return null;
                    } finally { this.busy = false; }
                },

                /* ================= ACCOUNTS ================= */
                accQuery: '', accRole: 'All roles', accStatus: 'All',
                newOpen: false,
                newForm: { name: '', email: '', role: '', staff_title: '', department: '', department_other: '', teaching_grade_levels: [] },
                // Only a teacher is asked which grades they take — it exists to
                // help the Registrar's adviser picker, and means nothing for a
                // Cashier or a Librarian.
                get newIsTeacher() { return this.newForm.role === 'adviser'; },
                allGrades: @json(\App\Models\GradeLevelSetting::allGrades()),
                toggleTeachingGrade(g) {
                    const i = this.newForm.teaching_grade_levels.indexOf(g);
                    if (i === -1) { this.newForm.teaching_grade_levels.push(g); } else { this.newForm.teaching_grade_levels.splice(i, 1); }
                },
                credential: null,   // { name, password, delivered }

                filtered(list) {
                    const q = this.accQuery.trim().toLowerCase();
                    return (list || []).filter(a => {
                        if (this.accStatus !== 'All' && a.status !== this.accStatus) return false;
                        if (this.accRole !== 'All roles' && a.role_label !== this.accRole) return false;
                        if (!q) return true;
                        return (a.name + ' ' + a.email + ' ' + a.title + ' ' + a.department).toLowerCase().includes(q);
                    });
                },
                get staffList() { return this.filtered(this.accounts.staff); },
                get familyList() { return this.filtered(this.accounts.family); },

                /* Creating a Super Administrator is its own act, not a role in
                 * the staff dropdown — see the modal. Super Administrator only. */
                superOpen: false,
                superForm: { name: '', email: '', reason: '', acknowledged: false },
                async createSuper() {
                    const data = await this.post('{{ route('admin.accounts.super') }}', this.superForm);
                    if (!data) return;
                    this.superOpen = false;
                    const name = this.superForm.name;
                    this.superForm = { name: '', email: '', reason: '', acknowledged: false };
                    this.credential = { name, password: data.temporary_password, delivered: !!data.delivered };
                },

                async createStaff() {
                    if (this.newForm.department === 'Other' && !this.newForm.department_other.trim()) {
                        this.flash('Enter the office or department name.');
                        return;
                    }
                    const form = {
                        ...this.newForm,
                        department: this.newForm.department === 'Other'
                            ? this.newForm.department_other.trim()
                            : this.newForm.department,
                    };
                    const data = await this.post('{{ route('admin.accounts.store') }}', form);
                    if (!data) return;
                    this.newOpen = false;
                    this.newForm = { name: '', email: '', role: '', staff_title: '', department: '', department_other: '', teaching_grade_levels: [] };
                    this.credential = { name: data.account.name, password: data.temporary_password, delivered: !!data.delivered };
                },
                async setStatus(account, status) {
                    await this.post('{{ url('admin/accounts') }}/' + account.id + '/status', { status }, 'PATCH');
                },
                async invite(account) {
                    const data = await this.post('{{ url('admin/accounts') }}/' + account.id + '/invite', {});
                    if (data) this.credential = { name: account.name, password: data.temporary_password, delivered: !!data.delivered };
                },
                async resetPassword(account) {
                    const data = await this.post('{{ url('admin/accounts') }}/' + account.id + '/reset-password', {});
                    if (data) this.credential = { name: account.name, password: data.temporary_password, delivered: !!data.delivered };
                },
                copyCredential() {
                    if (!this.credential) return;
                    navigator.clipboard?.writeText(this.credential.password);
                    this.flash('Temporary password copied.');
                },

                /* ================= PERMISSIONS ================= */
                permDirty: {},
                setLevel(row, roleKey, level) {
                    row.levels[roleKey] = level;
                    this.permDirty[row.key + '|' + roleKey] = { capability_key: row.key, role: roleKey, level };
                },
                get permChangeCount() { return Object.keys(this.permDirty).length; },
                async savePermissions() {
                    const changes = Object.values(this.permDirty);
                    if (!changes.length) return;
                    const data = await this.post('{{ route('admin.permissions.update') }}', { changes }, 'PATCH');
                    if (data) this.permDirty = {};
                },
                discardPermissions() { this.permDirty = {}; this.syncPermissions(); },

                /* ================= SCHOOL CONFIGURATION ================= */
                profileDraft: {},
                loadProfileDraft() { this.profileDraft = Object.assign({}, this.config.profile || {}); },
                async saveProfile() { await this.post('{{ route('admin.configuration.profile') }}', this.profileDraft, 'PATCH'); },

                gradeEditOf: null, gradeForm: { is_offered: true, max_section_size: '' },
                openGrade(g) {
                    this.gradeEditOf = g;
                    this.gradeForm = { is_offered: g.is_offered, max_section_size: g.max_section_size ?? '' };
                },
                async saveGrade() {
                    if (!this.gradeEditOf) return;
                    const data = await this.post('{{ route('admin.configuration.grade-levels') }}', {
                        grade_level: this.gradeEditOf.grade_level,
                        is_offered: this.gradeForm.is_offered,
                        max_section_size: this.gradeForm.max_section_size === '' ? null : Number(this.gradeForm.max_section_size),
                    }, 'PATCH');
                    if (data) this.gradeEditOf = null;
                },

                /* ================= FEES ================= */
                feeEditOf: null, feeAmount: '',
                openFee(row) { this.feeEditOf = row; this.feeAmount = row.amount ?? ''; },
                async saveFee() {
                    if (!this.feeEditOf) return;
                    const data = await this.post('{{ route('admin.configuration.fees') }}', {
                        category: this.feeEditOf.category,
                        scope_key: this.feeEditOf.scope_key,
                        amount: this.feeAmount === '' ? null : Number(this.feeAmount),
                    }, 'PATCH');
                    if (data) this.feeEditOf = null;
                },
                peso(v) {
                    if (v === null || v === undefined || v === '') return null;
                    return '₱' + Number(v).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                },

                /* ================= AUDIT ================= */
                auditKind: 'All', auditQuery: '', auditTimer: null,
                onAuditFilter() {
                    clearTimeout(this.auditTimer);
                    this.auditTimer = setTimeout(() => { this.srcLoaded['syncAudit'] = false; this.ensure('audit', true); }, 300);
                },
                severityColor(s) {
                    return { warning: '#a16207', danger: '#b91c1c', success: '#15803d' }[s] || '#475569';
                },


                /* ================= HEALTH ================= */
                async recheckHealth() {
                    this.srcLoaded['syncHealth'] = false;
                    await this.ensure('health', true);
                    this.flash('Checks re-run.');
                },
            };
        }
    </script>
    <div x-data="adminPortalData()" class="flex h-screen overflow-hidden bg-[#f7f9fc] dark:bg-slate-900 text-slate-800 dark:text-slate-100">

        <div x-show="mobileSidebarOpen" x-cloak x-transition.opacity @click="mobileSidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

        {{-- SIDEBAR — the shared two-layer shell: an outer box that drives flex
             width, and an inner panel that pops into an overlay on hover while
             collapsed, so hovering never shifts the layout. --}}
        <aside
            :class="[collapsed ? 'lg:w-[76px]' : 'lg:w-[250px]', mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
            @mouseenter="sidebarMouseEnter()"
            @mouseleave="sidebarMouseLeave()"
            class="fixed inset-y-0 left-0 z-50 w-[250px] flex-none transition-[width,transform] duration-200 ease-out lg:relative lg:inset-auto lg:z-auto lg:overflow-visible"
        >
            <div
                :class="(collapsed && sidebarHover) ? 'lg:absolute lg:inset-y-0 lg:left-0 lg:w-[250px] lg:shadow-2xl' : 'w-full'"
                class="relative z-10 flex h-full flex-col border-r border-slate-100 bg-white transition-[width] duration-150 ease-out dark:border-slate-700 dark:bg-slate-800"
            >
                <div :class="!navExpanded ? 'lg:justify-center lg:px-0' : ''" class="h-17 flex flex-none items-center justify-start gap-2.5 px-4">
                    <x-mmsc-logo class="h-10 w-10 flex-none" />
                    <div :class="!navExpanded ? 'lg:hidden' : ''" class="flex min-w-0 flex-1 flex-col leading-[1.15]">
                        <span class="text-lg font-bold tracking-tight text-[#0B4079] dark:text-white">MMSC</span>
                        <span class="text-[11px] font-semibold text-[#2080C2] dark:text-mmsc-sky">Administrator</span>
                    </div>
                    <button @click="mobileSidebarOpen = false" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-transparent text-slate-400 lg:hidden" aria-label="Close menu">
                        <iconify-icon icon="solar:close-circle-linear" width="20"></iconify-icon>
                    </button>
                </div>

                <nav class="nsb flex flex-1 flex-col gap-0.5 overflow-y-auto p-3">
                    @foreach ($navGroups as $group)
                        <div class="mb-1.5 flex flex-col gap-0.5">
                            <div x-show="navExpanded" x-cloak class="flex items-center gap-2 px-3 pb-1.5 pt-2.5">
                                <span class="whitespace-nowrap text-[10px] font-bold uppercase tracking-[.11em] text-slate-400">{{ $group['title'] }}</span>
                                <span class="h-px flex-1 bg-slate-100 dark:bg-slate-700"></span>
                            </div>
                            <div x-show="!navExpanded" x-cloak class="mx-2 my-1.5 h-px bg-slate-100 dark:bg-slate-700"></div>
                            @foreach ($group['items'] as $item)
                                <button
                                    @click="go('{{ $item['key'] }}')"
                                    :class="[screen === '{{ $item['key'] }}' ? 'bg-blue-50 dark:bg-slate-700 text-mmsc-blue dark:text-white' : 'bg-transparent text-slate-600 dark:text-slate-300', navExpanded ? 'justify-start px-3' : 'justify-center px-0']"
                                    class="group relative flex h-10 w-full items-center gap-3 rounded-lg border-none text-left text-[13.5px] font-medium"
                                >
                                    <iconify-icon icon="{{ $item['icon'] }}" width="18" :class="screen === '{{ $item['key'] }}' ? 'text-mmsc-blue dark:text-white' : 'text-slate-400'" class="flex-none"></iconify-icon>
                                    <span x-show="navExpanded" x-cloak class="flex-1 truncate">{{ $item['label'] }}</span>
                                    <span x-show="collapsed && !sidebarHover" x-cloak class="pointer-events-none absolute left-full top-1/2 z-[70] ml-2 -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-800 px-2.5 py-1.5 text-[11.5px] font-semibold text-white opacity-0 shadow-lg transition-opacity duration-150 group-hover:opacity-100 dark:bg-slate-700">{{ $item['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endforeach

                    {{-- What this portal is for, and what it is not. Stated in the
                         interface rather than only in the code, because the whole
                         point of the split is that people can see it. --}}
                    <div x-show="navExpanded" x-cloak class="mt-auto rounded-[10px] border border-slate-200 bg-[#f8fafc] p-3 dark:border-slate-700 dark:bg-slate-900">
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Scope of this portal</div>
                        <p class="m-0 mt-1.5 text-[10.5px] leading-relaxed text-slate-500">
                            Admin governs the system — accounts, roles, configuration, security and the audit trail.
                            Records and year-end belong to the Registrar, grades to the Adviser, money to Accounting.
                        </p>
                    </div>
                </nav>

                <div class="hidden border-t border-slate-100 p-3 dark:border-slate-700 lg:flex" :class="navExpanded ? 'justify-start' : 'justify-center'">
                    <button @click="collapsed = !collapsed" :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'" class="flex h-8 w-8 flex-none items-center justify-center rounded-[9px] border border-slate-200 bg-white text-slate-400 transition hover:border-mmsc-blue hover:bg-mmsc-blue hover:text-white dark:border-slate-600 dark:bg-slate-800">
                        <iconify-icon :icon="collapsed ? 'solar:sidebar-minimalistic-linear' : 'solar:sidebar-code-linear'" width="16"></iconify-icon>
                    </button>
                </div>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col overflow-hidden">
            <header class="min-h-16 flex flex-none flex-wrap items-center justify-between gap-y-2.5 border-b border-[#0a3a6e] bg-gradient-to-br from-[#0a3a6e] to-mmsc-blue px-3 py-3 sm:px-6">
                <div class="flex min-w-[150px] flex-1 items-center gap-2.5 sm:min-w-[220px]">
                    <button @click="mobileSidebarOpen = true" class="flex h-9 w-9 flex-none items-center justify-center rounded-lg border-none bg-white/10 text-white lg:hidden" aria-label="Open menu">
                        <iconify-icon icon="solar:hamburger-menu-linear" width="20"></iconify-icon>
                    </button>
                    <div class="min-w-0">
                        <h1 class="m-0 truncate text-base font-bold text-white" x-text="pageTitle"></h1>
                        <p class="mb-0 mt-0.5 truncate text-xs text-blue-200" x-text="pageSubtitle"></p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-3">
                    {{-- The active school year, read-only. It is set in Registrar →
                         Settings; a second editor for one rule is two answers. --}}
                    <div class="hidden items-center gap-2 rounded-lg border border-white/25 bg-white/12 px-3 py-1.75 sm:flex">
                        <iconify-icon icon="solar:calendar-bold" width="15" class="flex-none text-white"></iconify-icon>
                        <span class="whitespace-nowrap text-xs font-semibold text-white" x-text="'S.Y. ' + (dash.academic_year || 'not set').replace('-', '–')"></span>
                    </div>

                    <button @click="dark = !dark" class="flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200">
                        <iconify-icon :icon="dark ? 'solar:sun-2-bold' : 'solar:moon-stars-bold'" width="18"></iconify-icon>
                    </button>

                    <div class="relative">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-lg border-none bg-white/10 px-2.5 py-1.5">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-white text-[11px] font-bold text-[#0d4c8f]">{{ collect(explode(' ', auth()->user()->name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}</span>
                            <span class="hidden text-[12.5px] font-semibold text-white sm:inline">{{ auth()->user()->name }}</span>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="12" class="text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak @click.outside="userMenuOpen = false" x-transition class="absolute right-0 top-11 z-60 w-52 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-lg dark:border-slate-700 dark:bg-slate-800">
                            <div class="px-2.5 pb-1.5 pt-1.5 text-[10px] font-bold uppercase tracking-wide text-slate-400">Signed in as Administrator</div>

                            <x-two-factor-menu-item />

                            <button type="submit" form="logout-form" class="flex w-full items-center gap-2.25 rounded-[7px] px-2.5 py-2 text-left text-[12.5px] font-medium text-[#dc2626]">
                                <iconify-icon icon="solar:logout-3-linear" width="15"></iconify-icon>Sign out
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>

            <main class="nsb flex-1 overflow-y-auto p-3 sm:p-4 lg:p-6">
                {{-- Shared loader / failed state for every lazily-fetched screen. --}}
                <template x-for="s in ['dashboard','staff','family','roles','school','academic','fees','security','audit','health']" :key="'ld-' + s">
                    <div x-show="screen === s && loading(s)" x-cloak class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <div class="mb-4 flex items-center gap-2.5">
                            <svg class="h-4 w-4 flex-none animate-spin text-[#0d4c8f]" viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-20"></circle>
                                <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                            </svg>
                            <p class="m-0 text-[13px] font-semibold text-slate-700 dark:text-slate-200">Loading…</p>
                        </div>
                        <div class="space-y-2.5" aria-hidden="true">
                            <template x-for="w in [72, 58, 65, 48, 68, 54]" :key="w">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 flex-none animate-pulse rounded-lg bg-slate-100 dark:bg-slate-800"></div>
                                    <div class="h-3 animate-pulse rounded bg-slate-100 dark:bg-slate-800" :style="'width:' + w + '%'"></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <template x-for="s in ['dashboard','staff','family','roles','school','academic','fees','security','audit','health']" :key="'fl-' + s">
                    <div x-show="screen === s && failed(s)" x-cloak class="rounded-xl border border-[#fecaca] bg-[#fef2f2] p-5 dark:border-red-900/50 dark:bg-red-950/20">
                        <div class="flex flex-wrap items-center gap-3">
                            <iconify-icon icon="solar:danger-triangle-bold" width="18" class="flex-none text-[#dc2626]"></iconify-icon>
                            <p class="m-0 min-w-0 flex-1 text-[12.5px] text-[#991b1b] dark:text-red-300">This did not load. Nothing is wrong with the records — the request to the server did not come back.</p>
                            <button @click="retry(s)" class="flex h-8 flex-none items-center gap-1.5 rounded-lg border border-[#dc2626] bg-white px-3 text-[12px] font-semibold text-[#dc2626] dark:bg-transparent">
                                <iconify-icon icon="solar:refresh-linear" width="14"></iconify-icon>Try again
                            </button>
                        </div>
                    </div>
                </template>

                {{-- ==================== DASHBOARD ====================
                     System state only. Where a department's figure genuinely
                     helps Admin — how many learners are enrolled — it is a
                     read-only count that names whose number it is. --}}
                <div x-show="screen === 'dashboard' && !loading('dashboard') && !failed('dashboard')">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                         :class="dash.stats.length >= 4 ? 'lg:grid-cols-4' : (dash.stats.length === 3 ? 'lg:grid-cols-3' : (dash.stats.length === 2 ? 'lg:grid-cols-2' : 'lg:grid-cols-1'))">
                        <template x-for="s in dash.stats" :key="s.key">
                            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-800 dark:bg-slate-900">
                                <div class="mb-3 flex items-center justify-between gap-2.5">
                                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg" :style="{ background: s.tileBg }">
                                        <iconify-icon :icon="s.icon" width="21" :style="{ color: s.tileFg }"></iconify-icon>
                                    </div>
                                    <h3 class="m-0 truncate font-bold leading-none tracking-tight text-slate-900 dark:text-slate-100" :class="s.is_text ? 'text-[19px]' : 'text-[30px]'" x-text="s.value"></h3>
                                </div>
                                <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-300" x-text="s.label"></p>
                                <p class="m-0 mt-0.5 text-[11.5px] text-slate-400" x-text="s.sub"></p>
                                <button x-show="s.tab" @click="go(s.tab)" class="mt-2.5 flex items-center gap-1 border-none bg-transparent p-0 text-[11px] font-semibold text-[#0d4c8f]">
                                    Open<iconify-icon icon="solar:alt-arrow-right-linear" width="12"></iconify-icon>
                                </button>
                            </div>
                        </template>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-[1.4fr_1fr]">
                        {{-- Needs attention: every item derived from real account state. --}}
                        <div class="rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5.5 py-4 dark:border-slate-800">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#fef3c7]"><iconify-icon icon="solar:shield-warning-bold" width="18" style="color:#a16207"></iconify-icon></div>
                                    <div>
                                        <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Needs your attention</h3>
                                        <p class="m-0 mt-0.5 text-[11.5px] text-slate-400">Account state only — nothing here is another office's queue</p>
                                    </div>
                                </div>
                            </div>
                            <div class="p-4">
                                <template x-if="!dash.security.items.length">
                                    <div class="rounded-lg border border-[#bbf7d0] bg-[#f0fdf4] px-4 py-6 text-center">
                                        <iconify-icon icon="solar:check-circle-bold" width="22" style="color:#16a34a"></iconify-icon>
                                        <p class="m-0 mt-1.5 text-[12.5px] font-semibold text-[#15803d]">Nothing needs attention</p>
                                        <p class="m-0 mt-0.5 text-[11.5px] text-[#16a34a]">No locked accounts, no unaccepted invitations, and every sensitive account has two-factor.</p>
                                    </div>
                                </template>
                                <div class="flex flex-col gap-2.5">
                                    <template x-for="a in dash.security.items" :key="a.title">
                                        <button @click="go(a.tab)" class="flex w-full items-center gap-3 rounded-lg border px-3.5 py-3 text-left" :style="{ borderColor: a.border, background: a.bg }">
                                            <iconify-icon :icon="a.icon" width="18" class="flex-none" :style="{ color: a.fg }"></iconify-icon>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold" :style="{ color: a.fg }" x-text="a.title"></div>
                                                <div class="truncate text-[11px] text-slate-500" x-text="a.sub"></div>
                                            </div>
                                            <iconify-icon icon="solar:alt-arrow-right-linear" width="14" class="flex-none text-slate-400"></iconify-icon>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>

                        {{-- System health, summarised. Every line is a real check. --}}
                        <div class="rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5.5 py-4 dark:border-slate-800">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#eff6ff]"><iconify-icon icon="solar:pulse-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                                    <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">System health</h3>
                                </div>
                                <button @click="go('health')" class="border-none bg-transparent p-0 text-[11px] font-semibold text-[#0d4c8f]">Details</button>
                            </div>
                            <div class="flex flex-col gap-2 p-4">
                                <template x-for="c in dash.health.checks" :key="c.label">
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
                    </div>
                </div>

                {{-- ==================== STAFF ACCOUNTS ==================== --}}
                <div x-show="screen === 'staff' && !loading('staff') && !failed('staff')">
                    {{-- The hierarchy, stated. An Administrator manages school
                         personnel; Administrators themselves are the Super
                         Administrator's to create and re-permission, and the
                         Super Administrator account is not in this list at all. --}}
                    <div class="mb-4 flex items-start gap-3 rounded-xl border p-4"
                         :class="accounts.is_super ? 'border-[#e9d5ff] bg-[#faf5ff]' : 'border-slate-200 bg-[#f8fafc] dark:border-slate-700 dark:bg-slate-800'">
                        <iconify-icon :icon="accounts.is_super ? 'solar:crown-star-bold' : 'solar:shield-user-bold'" width="18" class="mt-0.5 flex-none" :style="{ color: accounts.is_super ? '#7e22ce' : '#64748b' }"></iconify-icon>
                        <div class="min-w-0 flex-1">
                            <div class="text-[12.5px] font-semibold text-slate-800 dark:text-slate-200" x-text="accounts.scope_note"></div>
                            <p class="m-0 mt-0.5 text-[11.5px] leading-relaxed text-slate-500" x-show="!accounts.is_super">
                                Access is granted by area of responsibility, so the account that holds the line cannot be changed by the accounts it holds the line against.
                            </p>
                        </div>
                        <button x-show="accounts.is_super" x-cloak @click="superOpen = true" class="flex-none rounded-lg border border-[#7e22ce] bg-white px-3 py-2 text-[11.5px] font-semibold text-[#7e22ce]">
                            New Super Administrator
                        </button>
                    </div>

                    @include('portal.partials.admin-account-filters', ['showCreate' => true])

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        @include('portal.partials.admin-account-table', ['listExpr' => 'staffList', 'family' => false])
                    </div>
                </div>

                {{-- ==================== STUDENT & PARENT ACCOUNTS ====================
                     No create button anywhere on this screen, by design. --}}
                <div x-show="screen === 'family' && !loading('family') && !failed('family')">
                    <div class="mb-4 flex items-start gap-3 rounded-xl border border-[#dbeafe] bg-[#eff6ff] p-4">
                        <iconify-icon icon="solar:info-circle-bold" width="18" class="mt-0.5 flex-none text-[#0d4c8f]"></iconify-icon>
                        <div>
                            <div class="text-[12.5px] font-semibold text-slate-800">These accounts are not created here</div>
                            <p class="m-0 mt-0.5 text-[11.5px] leading-relaxed text-slate-600">
                                A family account exists because a <strong>learner record</strong> does. The Registrar enrols or imports the child, the system creates and links the account, and the invitation carries the credentials.
                                What Admin handles is the exception — an invitation nobody accepted, an account that locked itself out, or one that should be switched off.
                            </p>
                        </div>
                    </div>

                    @include('portal.partials.admin-account-filters', ['showCreate' => false])

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        @include('portal.partials.admin-account-table', ['listExpr' => 'familyList', 'family' => true])
                    </div>
                </div>

                {{-- ==================== ROLES & PERMISSIONS ==================== --}}
                <div x-show="screen === 'roles' && !loading('roles') && !failed('roles')">
                    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                        <p class="m-0 max-w-3xl text-[11.5px] leading-relaxed text-slate-500">
                            What each portal role may do. Deliberately a grid small enough to read rather than a flag per button — a matrix nobody can take in is a matrix nobody checks.
                            <strong class="text-slate-600 dark:text-slate-300">Own only</strong> is the level that does the real work: it is how an adviser holds their own section and their own clearance without holding anybody else's.
                        </p>
                        <div class="flex flex-none items-center gap-2">
                            <span x-show="permChangeCount" x-cloak class="text-[11.5px] font-semibold text-[#a16207]" x-text="permChangeCount + ' unsaved'"></span>
                            <button x-show="permChangeCount" x-cloak @click="discardPermissions()" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] font-semibold text-slate-500 dark:bg-slate-800">Discard</button>
                            <button @click="savePermissions()" :disabled="busy || !permChangeCount" :class="(busy || !permChangeCount) ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Save changes</button>
                        </div>
                    </div>

                    <div class="mb-4 flex items-start gap-2.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 dark:border-slate-700 dark:bg-slate-800">
                        <iconify-icon icon="solar:lock-keyhole-minimalistic-linear" width="15" class="mt-0.5 flex-none text-slate-400"></iconify-icon>
                        <p class="m-0 text-[11px] leading-relaxed text-slate-500">
                            The Administrator cannot be granted <strong>grades</strong>, <strong>promotion</strong> or <strong>year-end rollover</strong>, and the endpoint refuses it however this grid is edited. Those are academic decisions: a correction goes from the Adviser to the Registrar and is audited there.
                        </p>
                    </div>

                    <div class="nsb overflow-x-auto rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <table class="w-full min-w-200 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                    <th class="sticky left-0 bg-[#f8fafc] px-4 py-3 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400 dark:bg-slate-800">Capability</th>
                                    <template x-for="r in permissions.roles" :key="r.key">
                                        <th class="px-2 py-3 text-center text-[10.5px] font-semibold uppercase tracking-wide text-slate-400" x-text="r.label"></th>
                                    </template>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="row in permissions.rows" :key="row.key">
                                    <tr class="border-b border-slate-100 dark:border-slate-800">
                                        <td class="sticky left-0 max-w-72 bg-white px-4 py-3 dark:bg-slate-900">
                                            <div class="font-medium text-slate-700 dark:text-slate-300" x-text="row.label"></div>
                                            <div class="mt-0.5 text-[11px] leading-relaxed text-slate-400" x-text="row.description"></div>
                                        </td>
                                        <template x-for="r in permissions.roles" :key="row.key + '-' + r.key">
                                            <td class="px-2 py-3 text-center">
                                                {{-- A column this viewer may read but not change renders as a
                                                     chip. An editable-looking control that refuses on save is
                                                     worse than one that never offered. --}}
                                                <span x-show="!r.editable"
                                                      class="inline-block rounded-full bg-slate-100 px-2 py-1 text-[10px] font-bold dark:bg-slate-700"
                                                      :style="{ color: { full: '#15803d', own: '#1d4ed8', view: '#475569', none: '#94a3b8' }[row.levels[r.key]] }"
                                                      x-text="permissions.levels[row.levels[r.key]]"></span>
                                                <select
                                                    x-show="r.editable"
                                                    :value="row.levels[r.key]"
                                                    @change="setLevel(row, r.key, $event.target.value)"
                                                    class="w-full min-w-22 rounded-md border border-slate-200 bg-white px-1.5 py-1.5 text-[11px] font-semibold outline-none dark:border-slate-700 dark:bg-slate-800"
                                                    :style="{ color: { full: '#15803d', own: '#1d4ed8', view: '#475569', none: '#94a3b8' }[row.levels[r.key]] }"
                                                >
                                                    <template x-for="(label, key) in permissions.levels" :key="key">
                                                        <option :value="key" x-text="label"></option>
                                                    </template>
                                                </select>
                                            </td>
                                        </template>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ==================== SCHOOL INFORMATION ==================== --}}
                <div x-show="screen === 'school' && !loading('school') && !failed('school')">
                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <div class="mb-1 text-[13px] font-semibold text-slate-900 dark:text-slate-100">School information</div>
                        <p class="m-0 mb-4 text-[11.5px] leading-relaxed text-slate-500">
                            This is the identity printed in the header of every DepEd form the school exports — SF1, SF5 and the Class Master List all read it.
                            Left blank, a field exports blank: a Division that receives the wrong region on a promotion report is a worse outcome than one that receives a gap.
                        </p>

                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <template x-for="f in config.profile_fields" :key="f.key">
                                <label class="min-w-0" :class="f.span === 'full' ? 'sm:col-span-2' : ''">
                                    <span class="mb-1 block text-[11px] font-semibold text-slate-500" x-text="f.label"></span>
                                    <input x-model="profileDraft[f.key]" :type="f.key === 'email' ? 'email' : 'text'" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <span x-show="err(f.key)" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err(f.key)"></span>
                                </label>
                            </template>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center gap-2.5">
                            <button @click="saveProfile()" :disabled="busy" :class="busy ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Save school information</button>
                            <span class="text-[11px] text-slate-400">The two signatory names appear on the school's own printed forms. Left blank, the template's placeholder is kept rather than a name nobody gave.</span>
                        </div>
                    </div>
                </div>

                {{-- ==================== ACADEMIC STRUCTURE ==================== --}}
                <div x-show="screen === 'academic' && !loading('academic') && !failed('academic')">
                    <div class="mb-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Operating calendar</div>
                            <div class="mt-1.75 flex flex-wrap items-center gap-2.25">
                                <span class="text-lg font-bold text-slate-900 dark:text-slate-100" x-text="'S.Y. ' + (config.calendar.academic_year || 'not set').replace('-', '–')"></span>
                            </div>
                            <p class="m-0 mt-1.5 text-[11.5px] leading-relaxed text-slate-500">
                                Set in <strong>Registrar → Settings</strong>, and shown here read-only. One rule, one editor — two would be two answers.
                                Senior High (<span x-text="config.calendar.term_based_grades.join(' and ')"></span>) runs three terms; every other grade finalizes once a year.
                            </p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">What Admin sets here</div>
                            <p class="m-0 mt-1.75 text-[11.5px] leading-relaxed text-slate-500">
                                Which grades the school offers, and the largest a section of each may be. <strong class="text-slate-700 dark:text-slate-300">The Registrar creates the sections</strong>, names them, attaches the adviser and places the learners — Admin setting the structure and the Registrar filling it is the separation this split exists to keep.
                            </p>
                            <p class="m-0 mt-2 text-[11px] text-slate-400">
                                A section still cannot be finalized below <span x-text="config.capacity_bounds.min"></span> learners, so a ceiling under that would make every section of that grade impossible to finalize.
                            </p>
                        </div>
                    </div>

                    <div class="nsb overflow-x-auto rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <table class="w-full min-w-140 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                    <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Grade level</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Band</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Offered</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Max section size</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Sections this year</th>
                                    <th class="px-4 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="g in config.grades" :key="g.grade_level">
                                    <tr class="border-b border-slate-100 dark:border-slate-800" :class="!g.is_offered ? 'opacity-55' : ''">
                                        <td class="px-4 py-3 font-medium text-slate-700 dark:text-slate-300" x-text="g.grade_level"></td>
                                        <td class="px-3 py-3 text-slate-500" x-text="g.band_label"></td>
                                        <td class="px-3 py-3">
                                            <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold" :style="g.is_offered ? 'background:#dcfce7;color:#15803d' : 'background:#f1f5f9;color:#64748b'" x-text="g.is_offered ? 'OFFERED' : 'NOT OFFERED'"></span>
                                        </td>
                                        <td class="px-3 py-3 text-slate-600 dark:text-slate-300">
                                            <span x-show="g.max_section_size" x-text="g.max_section_size + ' learners'"></span>
                                            <span x-show="!g.max_section_size" class="text-slate-400" x-text="'System default (' + config.capacity_bounds.max + ')'"></span>
                                        </td>
                                        {{-- Read-only: the Registrar creates these. --}}
                                        <td class="px-3 py-3 text-slate-500">
                                            <span x-text="g.sections"></span>
                                            <span class="text-[10.5px] text-slate-400"> · Registrar</span>
                                        </td>
                                        <td class="px-4 py-3 text-right">
                                            <button @click="openGrade(g)" class="rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] dark:bg-slate-800">Edit</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- ==================== FEE CONFIGURATION ==================== --}}
                <div x-show="screen === 'fees' && !loading('fees') && !failed('fees')">
                    <div class="mb-4 flex items-start gap-3 rounded-xl border border-[#fed7aa] bg-[#fff7ed] p-4">
                        <iconify-icon icon="solar:wallet-money-bold" width="18" class="mt-0.5 flex-none text-[#c2410c]"></iconify-icon>
                        <div>
                            <div class="text-[12.5px] font-semibold text-[#9a3412]">Rates only — this bills nobody</div>
                            <p class="m-0 mt-0.5 text-[11.5px] leading-relaxed text-[#c2410c]">
                                Admin sets what a year costs. <strong>Accounting</strong> draws each learner's assessment, applies it, and takes the money.
                                A rate saved here has quoted nobody anything until a Cashier issues an assessment against it — and an assessment already drawn keeps the figures it was drawn with.
                            </p>
                        </div>
                    </div>

                    <div class="mb-3.5 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">
                            Rates for <span x-text="'S.Y. ' + (fees.academic_year || 'not set').replace('-', '–')"></span>
                        </div>
                        <span class="text-[11.5px] text-slate-400" x-text="fees.configured_count + ' rate(s) set by the school · the rest use the system default'"></span>
                    </div>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                        <template x-for="group in [
                            { key: 'tuition', title: 'Tuition', rows: fees.tuition },
                            { key: 'other_fees', title: 'Other school fees', rows: fees.other_fees },
                            { key: 'subsidy', title: 'Subsidies', rows: fees.subsidies }
                        ]" :key="group.key">
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                <div class="border-b border-slate-100 px-4 py-3 dark:border-slate-800">
                                    <div class="text-[12.5px] font-semibold text-slate-800 dark:text-slate-200" x-text="group.title"></div>
                                    <div class="mt-0.5 text-[10.5px] leading-relaxed text-slate-400" x-text="(fees.categories.find(c => c.key === group.key) || {}).note"></div>
                                </div>
                                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                                    <template x-for="row in group.rows" :key="group.key + '-' + row.scope_key">
                                        <button @click="openFee(row)" class="flex w-full items-center gap-3 border-none bg-transparent px-4 py-3 text-left hover:bg-[#f8fafc] dark:hover:bg-slate-800">
                                            <div class="min-w-0 flex-1">
                                                <div class="truncate text-[12.5px] font-medium text-slate-700 dark:text-slate-300" x-text="row.label"></div>
                                                <div class="text-[10.5px] text-slate-400" x-show="!row.is_configured" x-text="row.config_amount !== null ? 'System default — ' + peso(row.config_amount) : 'No rate set'"></div>
                                                <div class="text-[10.5px] text-[#15803d]" x-show="row.is_configured">Set by the school</div>
                                            </div>
                                            <span class="flex-none text-[12.5px] font-semibold" :class="row.is_configured ? 'text-slate-900 dark:text-slate-100' : 'text-slate-400'" x-text="peso(row.amount ?? row.config_amount) || '—'"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- ==================== SECURITY ==================== --}}
                <div x-show="screen === 'security' && !loading('security') && !failed('security')">
                    <div class="mb-4 grid grid-cols-2 gap-4 lg:grid-cols-4">
                        <template x-for="c in [
                            { label: 'Locked', value: security.counts.locked, fg: '#b91c1c', bg: '#fef2f2' },
                            { label: 'Suspended', value: security.counts.suspended, fg: '#475569', bg: '#f8fafc' },
                            { label: 'Invitations unaccepted', value: security.counts.pending, fg: '#a16207', bg: '#fffbeb' },
                            { label: 'Sensitive without 2FA', value: security.counts.no_mfa, fg: '#0d4c8f', bg: '#eff6ff' }
                        ]" :key="c.label">
                            <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-800" :style="{ background: c.bg }">
                                <div class="text-[26px] font-bold leading-none" :style="{ color: c.fg }" x-text="c.value"></div>
                                <div class="mt-1.5 text-[11.5px] font-medium text-slate-600" x-text="c.label"></div>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Security events</h3>
                                <p class="m-0 mt-0.5 text-[11.5px] text-slate-400">Derived from account state — every item is checked, not listed</p>
                            </div>
                            <div class="flex flex-col gap-2.5 p-4">
                                <template x-if="!security.items.length">
                                    <p class="m-0 py-6 text-center text-[12px] text-slate-400">Nothing to act on.</p>
                                </template>
                                <template x-for="a in security.items" :key="a.title">
                                    <button @click="go(a.tab)" class="flex w-full items-center gap-3 rounded-lg border px-3.5 py-3 text-left" :style="{ borderColor: a.border, background: a.bg }">
                                        <iconify-icon :icon="a.icon" width="18" class="flex-none" :style="{ color: a.fg }"></iconify-icon>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold" :style="{ color: a.fg }" x-text="a.title"></div>
                                            <div class="truncate text-[11px] text-slate-500" x-text="a.sub"></div>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                            <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Recent access changes</h3>
                                <p class="m-0 mt-0.5 text-[11.5px] text-slate-400">Account, permission and configuration entries from the audit trail</p>
                            </div>
                            <div class="nsb max-h-96 overflow-y-auto">
                                <template x-if="!security.recent.length">
                                    <p class="m-0 py-8 text-center text-[12px] text-slate-400">Nothing recorded yet.</p>
                                </template>
                                <template x-for="(e, i) in security.recent" :key="i">
                                    <div class="border-b border-slate-100 px-5 py-3 last:border-0 dark:border-slate-800">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0">
                                                <div class="text-[12px] font-medium text-slate-700 dark:text-slate-300" x-text="e.action"></div>
                                                <div class="mt-0.5 text-[11px] text-slate-400"><span x-text="e.who"></span> · <span x-text="e.subject"></span></div>
                                            </div>
                                            <span class="flex-none whitespace-nowrap text-[10.5px]" :style="{ color: severityColor(e.severity) }" x-text="e.when"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                    </div>
                    <div class="mt-5 max-w-260">
                        <x-account-security heading="My Account" />
                    </div>
                </div>

                {{-- ==================== AUDIT LOG ==================== --}}
                <div x-show="screen === 'audit' && !loading('audit') && !failed('audit')">
                    <div class="mb-4 flex flex-wrap items-center gap-2.5">
                        <div class="flex flex-1 items-center gap-2.25 rounded-lg border border-slate-200 bg-white px-2.75 py-1.75 dark:border-slate-700 dark:bg-slate-900" style="min-width:220px">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="auditQuery" @input="onAuditFilter()" placeholder="Search an action, a record, or who did it" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-300">
                        </div>
                        <select x-model="auditKind" @change="onAuditFilter()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <template x-for="k in audit.kinds" :key="k"><option :value="k" x-text="k"></option></template>
                        </select>
                        <span class="text-[11.5px] text-slate-400">Append-only · newest first</span>
                    </div>

                    <div class="nsb overflow-x-auto rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <table class="w-full min-w-190 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                    <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">When</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Who</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Action</th>
                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Record</th>
                                    <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Module</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-if="!audit.rows.length">
                                    <tr><td colspan="5" class="px-4 py-10 text-center text-[12px] text-slate-400">Nothing matches that.</td></tr>
                                </template>
                                <template x-for="(l, i) in audit.rows" :key="i">
                                    <tr class="border-b border-slate-100 dark:border-slate-800">
                                        <td class="whitespace-nowrap px-4 py-3 text-slate-500" x-text="l.when"></td>
                                        <td class="px-3 py-3">
                                            <div class="font-medium text-slate-700 dark:text-slate-300" x-text="l.who"></div>
                                            <div class="text-[11px] text-slate-400" x-text="l.role"></div>
                                        </td>
                                        <td class="px-3 py-3">
                                            <span class="font-medium" :style="{ color: severityColor(l.severity) }" x-text="l.action"></span>
                                        </td>
                                        <td class="px-3 py-3 text-slate-500" x-text="l.subject"></td>
                                        <td class="px-4 py-3">
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[9.5px] font-bold uppercase text-slate-500 dark:bg-slate-700 dark:text-slate-300" x-text="l.kind"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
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
                        <button @click="recheckHealth()" :disabled="busy || loading('health')" class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] font-semibold text-[#0d4c8f] dark:bg-slate-800">
                            <iconify-icon icon="solar:refresh-linear" width="14"></iconify-icon>Run the checks again
                        </button>
                    </div>

                    <p class="mb-4 text-[11.5px] leading-relaxed text-slate-500">
                        Every line is checked when this page loads, not asserted — the database connection is opened, a file is written and read back, the mail configuration is read.
                        Anything that cannot honestly be verified reads <strong>UNKNOWN</strong> rather than green: a health page that cannot go red is worse than none, because it is trusted.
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
            </main>
        </div>

        {{-- ==================== MODALS ==================== --}}

        {{-- New STAFF account. There is deliberately no student or parent
             equivalent: a family account follows a learner record. --}}
        <div x-show="newOpen" x-cloak @click="newOpen = false" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
            <div @click.stop class="w-[30rem] max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#ede9fe]"><iconify-icon icon="solar:user-plus-bold" width="18" style="color:#6d28d9"></iconify-icon></div>
                    <div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">New staff account</div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400">Created pending activation, with a temporary password</div>
                    </div>
                </div>
                <div class="px-5 py-4">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="min-w-0 sm:col-span-2">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">Full name</span>
                            <input x-model="newForm.name" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <span x-show="err('name')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('name')"></span>
                        </label>
                        <label class="min-w-0 sm:col-span-2">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">Email</span>
                            <input x-model="newForm.email" type="email" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <span x-show="err('email')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('email')"></span>
                        </label>
                        <label class="min-w-0">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">Portal role</span>
                            <select x-model="newForm.role" class="w-full min-w-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <option value="">Choose a role…</option>
                                <template x-for="r in accounts.staff_roles" :key="r.key"><option :value="r.key" x-text="r.label"></option></template>
                            </select>
                            <span x-show="err('role')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('role')"></span>
                        </label>
                        <label class="min-w-0">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">Staff title</span>
                            <input x-model="newForm.staff_title" placeholder="Teacher, Registrar…" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <span x-show="err('staff_title')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('staff_title')"></span>
                        </label>
                        {{-- Only for a Class Adviser. Multiple grades because that is
                             the truth: a Senior High teacher commonly holds Grade 11
                             and 12, and an elementary teacher may cover a band.

                             It feeds the Registrar's adviser picker in Sectioning,
                             which puts the appropriate teachers first — nobody is
                             ever filtered out by it. --}}
                        <div x-show="newIsTeacher" x-cloak class="sm:col-span-2">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">
                                Grade levels they teach <span class="font-normal text-slate-400">· optional, pick any number</span>
                            </span>
                            <div class="flex flex-wrap gap-1.5 rounded-lg border border-slate-200 p-2.5 dark:border-slate-700">
                                <template x-for="g in allGrades" :key="g">
                                    <button type="button" @click="toggleTeachingGrade(g)"
                                            :class="newForm.teaching_grade_levels.includes(g)
                                                ? 'border-[#0d4c8f] bg-[#eff6ff] text-[#0d4c8f]'
                                                : 'border-slate-200 bg-white text-slate-500 dark:bg-slate-800'"
                                            class="rounded-full border px-2.5 py-1 text-[11px] font-semibold"
                                            x-text="g"></button>
                                </template>
                            </div>
                            <p class="m-0 mt-1.5 text-[11px] leading-relaxed text-slate-400">
                                Left empty, they stay eligible for every grade in the Sectioning picker — the field sorts the list, it does not restrict it.
                            </p>
                        </div>

                        <div class="min-w-0 sm:col-span-2">
                            <label class="block min-w-0">
                                <span class="mb-1 block text-[11px] font-semibold text-slate-500">Office <span class="font-normal text-slate-400">· optional</span></span>
                                <select x-model="newForm.department" class="w-full min-w-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <option value="">Choose an office or department…</option>
                                    <option value="Administration">Administration</option>
                                    <option value="Registrar's Office">Registrar's Office</option>
                                    <option value="Accounting / Finance">Accounting / Finance</option>
                                    <option value="Academic / Teaching">Academic / Teaching</option>
                                    <option value="Guidance Office">Guidance Office</option>
                                    <option value="Library / Learning Resource Center">Library / Learning Resource Center</option>
                                    <option value="Canteen">Canteen</option>
                                    <option value="School Head / Principal's Office">School Head / Principal's Office</option>
                                    <option value="IT / Infrastructure">IT / Infrastructure</option>
                                    <option value="Property &amp; Facilities">Property &amp; Facilities</option>
                                    <option value="Other">Other</option>
                                </select>
                            </label>
                            <label x-show="newForm.department === 'Other'" x-cloak class="mt-2 block min-w-0">
                                <span class="mb-1 block text-[11px] font-semibold text-slate-500">Office or department name</span>
                                <input x-model="newForm.department_other" placeholder="Enter office or department" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </label>
                        </div>
                    </div>
                    <p class="m-0 mt-3 text-[11px] leading-relaxed text-slate-400">
                        The temporary password is a delivery mechanism, not a password — it travels in plain text and you can read it, so the account is confined to the set-password screen until the holder chooses their own.
                    </p>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    <button @click="newOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-500 dark:bg-slate-800">Cancel</button>
                    <button @click="createStaff()" :disabled="busy" :class="busy ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Create account</button>
                </div>
            </div>
        </div>

        {{-- The credential to hand over. Shown once, on screen, because the
             administrator has to be able to give it to the person. --}}
        <div x-show="credential" x-cloak @click="credential = null" class="fixed inset-0 z-[250] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
            <div @click.stop class="w-[26rem] max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dcfce7]"><iconify-icon icon="solar:key-minimalistic-square-bold" width="18" style="color:#15803d"></iconify-icon></div>
                    <div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Temporary password</div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="credential ? credential.name : ''"></div>
                    </div>
                </div>
                <template x-if="credential">
                    <div class="px-5 py-4">
                        <div class="rounded-lg border border-slate-200 bg-[#f8fafc] px-4 py-3 text-center dark:border-slate-700 dark:bg-slate-800">
                            <div class="font-mono text-lg font-bold tracking-wide text-slate-900 dark:text-slate-100" x-text="credential.password"></div>
                        </div>
                        <p class="m-0 mt-3 text-[11.5px] leading-relaxed text-slate-500" x-show="credential.delivered">
                            Emailed to the account holder. This copy is here in case it does not arrive.
                        </p>
                        <p class="m-0 mt-3 text-[11.5px] leading-relaxed text-slate-500" x-show="!credential.delivered">
                            Hand this to them directly — it was not emailed. They will be asked to set their own password on the first sign-in.
                        </p>
                        <p class="m-0 mt-2 text-[11px] text-slate-400">It is not shown again once this closes.</p>
                    </div>
                </template>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    <button @click="copyCredential()" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-[#0d4c8f] dark:bg-slate-800">Copy</button>
                    <button @click="credential = null" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Done</button>
                </div>
            </div>
        </div>

        {{-- Grade level structure --}}
        <div x-show="gradeEditOf" x-cloak @click="gradeEditOf = null" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
            <div @click.stop class="w-[26rem] max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#eff6ff]"><iconify-icon icon="solar:diploma-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                    <div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100" x-text="gradeEditOf ? gradeEditOf.grade_level : ''"></div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="gradeEditOf ? gradeEditOf.band_label : ''"></div>
                    </div>
                </div>
                <div class="px-5 py-4">
                    <label class="mb-3 flex items-center gap-3 rounded-lg border border-slate-200 px-3.5 py-3 dark:border-slate-700">
                        <input type="checkbox" x-model="gradeForm.is_offered" class="h-4 w-4 flex-none">
                        <span class="min-w-0 flex-1">
                            <span class="block text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">The school offers this grade</span>
                            <span class="mt-0.5 block text-[11px] leading-relaxed text-slate-400">Switching it off is refused while learners are still enrolled in it — Settings must not contradict the register.</span>
                        </span>
                    </label>
                    <span x-show="err('is_offered')" x-cloak class="mb-3 block text-[11px] text-[#dc2626]" x-text="err('is_offered')"></span>

                    <label class="block">
                        <span class="mb-1 block text-[11px] font-semibold text-slate-500">Maximum section size <span class="font-normal text-slate-400">· blank uses the system default</span></span>
                        <input type="number" x-model="gradeForm.max_section_size" :min="config.capacity_bounds.min" max="100" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                        <span x-show="err('max_section_size')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('max_section_size')"></span>
                    </label>

                    <p class="m-0 mt-3 text-[11px] leading-relaxed text-slate-400">
                        This is the ceiling. The Registrar creates each section, names it, attaches the adviser and places the learners.
                    </p>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    <button @click="gradeEditOf = null" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-500 dark:bg-slate-800">Cancel</button>
                    <button @click="saveGrade()" :disabled="busy" :class="busy ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Save</button>
                </div>
            </div>
        </div>

        {{-- Fee rate --}}
        <div x-show="feeEditOf" x-cloak @click="feeEditOf = null" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
            <div @click.stop class="w-[26rem] max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fff7ed]"><iconify-icon icon="solar:wallet-money-bold" width="18" style="color:#c2410c"></iconify-icon></div>
                    <div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100" x-text="feeEditOf ? feeEditOf.label : ''"></div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="'S.Y. ' + (fees.academic_year || '').replace('-', '–')"></div>
                    </div>
                </div>
                <template x-if="feeEditOf">
                    <div class="px-5 py-4">
                        <label class="block">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">Amount for the school year</span>
                            <input type="number" step="0.01" min="0" x-model="feeAmount" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <span x-show="err('amount')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('amount')"></span>
                        </label>

                        <p class="m-0 mt-3 text-[11px] leading-relaxed text-slate-400" x-show="feeEditOf.config_amount !== null">
                            Leave it empty to clear the school's rate and fall back to the system default of <span class="font-semibold" x-text="peso(feeEditOf.config_amount)"></span>.
                        </p>
                        <p class="m-0 mt-3 text-[11px] leading-relaxed text-slate-400" x-show="feeEditOf.config_amount === null">
                            Leave it empty to set no rate at all. Accounting then proposes nothing for this line rather than a ₱0 that looks deliberate.
                        </p>

                        <div class="mt-3 rounded-lg border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 dark:border-slate-700 dark:bg-slate-800">
                            <p class="m-0 text-[11px] leading-relaxed text-slate-500">
                                Saving this quotes nobody. Accounting reads it the next time a Cashier draws an assessment; assessments already issued keep the figures they were issued with.
                            </p>
                        </div>
                    </div>
                </template>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    <button @click="feeEditOf = null" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-500 dark:bg-slate-800">Cancel</button>
                    <button @click="saveFee()" :disabled="busy" :class="busy ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Save rate</button>
                </div>
            </div>
        </div>



        {{-- Creating a Super Administrator is its own deliberate act.
             The highest privilege in the system is never one more option in a
             dropdown — that is how it gets handed out by accident. Only a Super
             Administrator sees this, and it asks for the intent in words. --}}
        <div x-show="superOpen" x-cloak @click="superOpen = false" class="fixed inset-0 z-[250] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
            <div @click.stop class="w-[30rem] max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#f3e8ff]"><iconify-icon icon="solar:crown-star-bold" width="18" style="color:#7e22ce"></iconify-icon></div>
                    <div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">New Super Administrator</div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400">The highest privilege in the system</div>
                    </div>
                </div>
                <div class="px-5 py-4">
                    <div class="mb-3.5 rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3.5 py-3">
                        <p class="m-0 text-[11.5px] leading-relaxed text-[#991b1b]">
                            A Super Administrator can create and disable Administrators, change what every role may do, and reach every account in the system — including yours.
                            There is no account above this one to undo it.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-3">
                        <label class="min-w-0">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">Full name</span>
                            <input x-model="superForm.name" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <span x-show="err('name')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('name')"></span>
                        </label>
                        <label class="min-w-0">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">Email</span>
                            <input x-model="superForm.email" type="email" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <span x-show="err('email')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('email')"></span>
                        </label>
                        <label class="min-w-0">
                            <span class="mb-1 block text-[11px] font-semibold text-slate-500">Why this account is needed</span>
                            <textarea x-model="superForm.reason" rows="2" placeholder="Recorded in the audit log against your name." class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            <span x-show="err('reason')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="err('reason')"></span>
                        </label>
                        <label class="flex items-start gap-2.5">
                            <input type="checkbox" x-model="superForm.acknowledged" class="mt-0.5 h-4 w-4 flex-none">
                            <span class="text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-300">I understand this account will have full control of the system, and that I am creating it deliberately.</span>
                        </label>
                        <span x-show="err('acknowledged')" x-cloak class="block text-[11px] text-[#dc2626]" x-text="err('acknowledged')"></span>
                    </div>
                </div>
                <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                    <button @click="superOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-500 dark:bg-slate-800">Cancel</button>
                    <button @click="createSuper()" :disabled="busy || !superForm.acknowledged" :class="(busy || !superForm.acknowledged) ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#7e22ce] px-3.5 py-2 text-[12px] font-semibold text-white">Create Super Administrator</button>
                </div>
            </div>
        </div>

        {{-- Toast --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-5 left-1/2 z-[300] -translate-x-1/2 rounded-lg bg-slate-900 px-4 py-2.5 text-[12.5px] font-medium text-white shadow-xl">
            <span x-text="toast"></span>
        </div>
    </div>
</x-layout>
