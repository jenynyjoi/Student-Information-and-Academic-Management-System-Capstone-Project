@php
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'solar:widget-5-bold', 'badge' => null],
    ]],
    ['title' => 'Access control', 'items' => [
        ['key' => 'users', 'label' => 'User Accounts', 'icon' => 'solar:users-group-two-rounded-bold', 'badge' => 10],
        ['key' => 'roles', 'label' => 'Roles & Permissions', 'icon' => 'solar:shield-user-bold', 'badge' => null],
        ['key' => 'requests', 'label' => 'Access Requests', 'icon' => 'solar:inbox-in-bold', 'badge' => 'pending'],
        ['key' => 'audit', 'label' => 'Audit Log', 'icon' => 'solar:document-text-bold', 'badge' => null],
    ]],
    ['title' => 'Finance', 'items' => [
        ['key' => 'finance', 'label' => 'Finance & Fees', 'icon' => 'solar:wallet-money-bold', 'badge' => null],
    ]],
    ['title' => 'Approvals', 'items' => [
        ['key' => 'approvals', 'label' => 'Approvals & Overrides', 'icon' => 'solar:shield-star-bold', 'badge' => 4],
    ]],
    ['title' => 'System', 'items' => [
        ['key' => 'config', 'label' => 'School Configuration', 'icon' => 'solar:settings-bold', 'badge' => null],
    ]],
];

$userMenuItems = [
    ['label' => 'My profile', 'icon' => 'solar:user-linear', 'fg' => '#475569'],
    ['label' => 'Two-factor setup', 'icon' => 'solar:shield-check-linear', 'fg' => '#475569'],
    ['label' => 'Switch to Registrar view', 'icon' => 'solar:transfer-horizontal-linear', 'fg' => '#475569'],
    ['label' => 'Sign out', 'icon' => 'solar:logout-3-linear', 'fg' => '#dc2626'],
];

$roleChip = [
    'Admin' => ['#ede9fe', '#6d28d9'],
    'Super Admin' => ['#f3e8ff', '#7e22ce'],
    'Registrar' => ['#dbeafe', '#1d4ed8'],
    'Teacher' => ['#dcfce7', '#15803d'],
    'Cashier' => ['#fef3c7', '#a16207'],
    'Librarian' => ['#e0f2fe', '#0369a1'],
    'Guidance' => ['#fce7f3', '#be185d'],
    'Canteen' => ['#ffedd5', '#c2410c'],
    'Principal' => ['#e2e8f0', '#334155'],
    'Property Custodian' => ['#ffedd5', '#c2410c'],
    'Student' => ['#e0f2fe', '#075985'],
    'Parent' => ['#f1f5f9', '#475569'],
];

$assignmentOptions = [
    'Teacher' => ['Kinder – Joy', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5 – Mabini', 'Grade 6', 'Grade 7', 'Grade 8 – St. Agnes', 'Grade 9 – Rizal', 'Grade 10', 'Grade 11 – STEM A', 'Grade 11 – TVL', 'Grade 12'],
    'Registrar' => ['Registrar Office'],
    'Cashier' => ['Finance Office'],
    'Librarian' => ['Learning Resource Ctr.'],
    'Guidance' => ['Guidance & Prefect'],
    'Principal' => ['Basic Education Office'],
    'Property Custodian' => ['Property & Facilities'],
];

// $parentsRaw, $accountsRaw, $permRoles, $permsRaw, $roleCardsMeta, $auditLog, $requests
// are supplied by AdminPortalController from the database.

$policiesMeta = [
    ['key' => 'mfa', 'label' => 'Require two-factor for Admin & Registrar', 'sub' => 'Enforced on the next sign-in'],
    ['key' => 'lockout', 'label' => 'Lock account after 10 failed attempts', 'sub' => 'Unlock needs an admin'],
    ['key' => 'timeout', 'label' => 'Sign out idle sessions after 30 minutes', 'sub' => 'Applies to shared office computers'],
    ['key' => 'selfReset', 'label' => 'Let parents reset their own password', 'sub' => 'Uses the email on the enrollment form'],
];

$roleSecurity = [
    ['role' => 'Admin / School Director', 'level' => 'REQUIRED', 'bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ['role' => 'Registrar', 'level' => 'REQUIRED', 'bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ['role' => 'Cashier', 'level' => 'REQUIRED', 'bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ['role' => 'Principal', 'level' => 'RECOMMENDED', 'bg' => '#fef3c7', 'fg' => '#a16207'],
    ['role' => 'Teacher, Guidance, Librarian', 'level' => 'OPTIONAL', 'bg' => '#f1f5f9', 'fg' => '#64748b'],
];

$auditFilterOptions = ['All', 'Accounts', 'Roles', 'Permissions', 'Overrides', 'System'];

$profileFields = [
    ['label' => 'School name', 'value' => 'My Messiah School of Cavite', 'span' => 'full'],
    ['label' => 'DepEd school ID', 'value' => '408921', 'span' => 'auto'],
    ['label' => 'Division', 'value' => 'Cavite Province', 'span' => 'auto'],
    ['label' => 'Address', 'value' => 'Brgy. Salitran IV, Dasmariñas, Cavite', 'span' => 'full'],
    ['label' => 'Contact number', 'value' => '(046) 850-1234', 'span' => 'auto'],
    ['label' => 'Official email', 'value' => 'info@mmsc.edu.ph', 'span' => 'auto'],
];

$levelLabels = ['Nursery', 'Kinder', 'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6', 'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10', 'Grade 11', 'Grade 12'];

$strandRows = [
    ['level' => 'Kinder – Grade 6', 'track' => 'Elementary', 'strands' => 'K to 12 Core Curriculum', 'cap' => '40 / section'],
    ['level' => 'Grade 7 – Grade 10', 'track' => 'Junior High School', 'strands' => 'K to 12 Core Curriculum', 'cap' => '45 / section'],
    ['level' => 'Grade 11 – Grade 12', 'track' => 'Academic', 'strands' => 'STEM · ABM · HUMSS · GAS', 'cap' => '40 / section'],
    ['level' => 'Grade 11 – Grade 12', 'track' => 'TVL', 'strands' => 'Home Economics · ICT', 'cap' => '35 / section'],
];

$departmentsBase = [
    ['label' => 'Cashier / Finance', 'owner' => 'Annalyn P. Reyes', 'icon' => 'solar:wallet-money-bold'],
    ['label' => 'Library', 'owner' => 'Paolo M. Bautista', 'icon' => 'solar:book-bold'],
    ['label' => 'Property & Facilities', 'owner' => 'Ernesto D. Lim', 'icon' => 'solar:box-bold'],
    ['label' => 'Registrar / Records', 'owner' => 'Ma. Rosario Cruz', 'icon' => 'solar:notebook-bold'],
    ['label' => 'Guidance & Prefect', 'owner' => 'Grace L. Mendoza', 'icon' => 'solar:user-heart-bold'],
    ['label' => 'Class Adviser', 'owner' => 'per section', 'icon' => 'solar:user-speak-bold'],
];

$rolloverPoliciesMeta = [
    ['key' => 'blockOldDocs', 'label' => 'Block rollover for missing documents older than 1 year', 'sub' => 'Applies during the promotion gate check'],
    ['key' => 'blockUnpaid', 'label' => 'Block rollover for students with an unpaid balance', 'sub' => 'Overridable per student by the Registrar'],
];

$collections = [
    ['date' => '28 Jul 2026', 'cashier' => 'Annalyn P. Reyes', 'opening' => '₱5,000', 'collected' => '₱182,400', 'closing' => '₱187,400', 'status' => 'Verified'],
    ['date' => '27 Jul 2026', 'cashier' => 'Annalyn P. Reyes', 'opening' => '₱5,000', 'collected' => '₱164,900', 'closing' => '₱169,900', 'status' => 'Verified'],
    ['date' => '26 Jul 2026', 'cashier' => 'Annalyn P. Reyes', 'opening' => '₱5,000', 'collected' => '₱201,150', 'closing' => '₱206,150', 'status' => 'Verified'],
    ['date' => '25 Jul 2026', 'cashier' => 'Annalyn P. Reyes', 'opening' => '₱5,000', 'collected' => '₱97,300', 'closing' => '₱102,300', 'status' => 'Flagged — ₱1,200 short'],
    ['date' => '24 Jul 2026', 'cashier' => 'Annalyn P. Reyes', 'opening' => '₱5,000', 'collected' => '₱176,800', 'closing' => '₱181,800', 'status' => 'Verified'],
];

$fees = [
    ['label' => 'Tuition — Grade School', 'amount' => '₱38,500 / year', 'kind' => 'Standard'],
    ['label' => 'Tuition — Junior High', 'amount' => '₱42,000 / year', 'kind' => 'Standard'],
    ['label' => 'Tuition — Senior High', 'amount' => '₱45,500 / year', 'kind' => 'Standard'],
    ['label' => 'Miscellaneous fee', 'amount' => '₱6,200 / year', 'kind' => 'Standard'],
    ['label' => 'ESC subsidy (JHS)', 'amount' => '−₱8,750 / year', 'kind' => 'Discount'],
    ['label' => 'DepEd Voucher Program (SHS)', 'amount' => '−₱14,000 / year', 'kind' => 'Discount'],
    ['label' => 'Academic scholarship', 'amount' => '−15% of tuition', 'kind' => 'Discount'],
    ['label' => 'Sibling discount', 'amount' => '−5% of tuition', 'kind' => 'Discount'],
];

$refunds = [
    ['id' => 'f1', 'student' => 'Kyle J. Fernandez', 'kind' => 'REFUND', 'amount' => '₱3,500', 'reason' => 'Withdrew before classes started — full tuition down payment refund', 'by' => 'Annalyn P. Reyes (Cashier)', 'when' => 'Today, 9:20 AM'],
    ['id' => 'f2', 'student' => 'Bea Marie Santiago', 'kind' => 'VOID RECEIPT', 'amount' => '₱2,000', 'reason' => 'Duplicate OR issued for the same payment — void OR #10432', 'by' => 'Annalyn P. Reyes (Cashier)', 'when' => 'Yesterday, 2:40 PM'],
    ['id' => 'f3', 'student' => 'Diego R. Palma', 'kind' => 'ADJUSTMENT', 'amount' => '−₱1,200', 'reason' => 'Sibling discount applied late, credit to next billing', 'by' => 'Ma. Rosario Cruz (Registrar)', 'when' => '2 days ago'],
];

$overrides = [
    ['id' => 'o1', 'student' => 'Angelica M. Torres', 'from' => '72', 'to' => '75', 'teacher' => 'Jenny R. Alcantara', 'reason' => 'Recomputation error in Q4 — corrected raw scores, grading window already closed', 'when' => 'Today, 10:05 AM'],
    ['id' => 'o2', 'student' => 'Miguel A. Reyes', 'from' => '74', 'to' => '78', 'teacher' => 'Mark Anthony Sy', 'reason' => 'Missed submitting a performance task, later accepted with Principal approval', 'when' => 'Yesterday, 3:15 PM'],
];

$enrollApprovals = [
    ['id' => 'e1', 'student' => 'Josh Emmanuel Cruz', 'hold' => 'Unpaid balance ₱4,200', 'by' => 'Ma. Rosario Cruz (Registrar)', 'reason' => 'Promissory note signed by parent, endorsed by the Director — allow enrollment while balance is collected', 'when' => 'Today, 8:40 AM'],
    ['id' => 'e2', 'student' => 'Samantha L. Ong', 'hold' => 'Missing Form 137 from previous school', 'by' => 'Ma. Rosario Cruz (Registrar)', 'reason' => 'Transferee — requesting school confirmed delay in releasing records', 'when' => 'Yesterday, 11:02 AM'],
];

$deptHolds = [
    ['student' => 'Carlo B. Ramirez', 'dept' => 'Library', 'note' => '2 overdue books, ₱350 in fines'],
    ['student' => 'Nicole A. Villareal', 'dept' => 'Cashier', 'note' => '₱2,800 balance for Q3 tuition'],
    ['student' => 'Rafael S. Domingo', 'dept' => 'Property & Facilities', 'note' => 'Unreturned P.E. locker key'],
];

$titles = [
    'dashboard' => ['Admin Dashboard', 'Accounts, access, and system status at a glance'],
    'users' => ['User Accounts', 'Staff and parent sign-ins — one account per person'],
    'roles' => ['Roles & Permissions', 'What each role can see and do inside the portal'],
    'requests' => ['Access Requests', 'Approve new accounts, resets, and role changes'],
    'config' => ['School Configuration', 'School profile, levels offered, and department owners'],
    'finance' => ['Finance & Fees', 'Cashier collections, fee structure, and billing adjustments'],
    'approvals' => ['Approvals & Overrides', 'Grade changes, special enrollment, and clearance overrides'],
    'audit' => ['Audit Log', 'Every account, role, and permission change — append-only'],
];

$newRoleOptions = ['Teacher', 'Registrar', 'Cashier', 'Librarian', 'Guidance', 'Principal', 'Property Custodian'];
$roleFilterOptions = ['All roles', 'Admin', 'Registrar', 'Principal', 'Cashier', 'Teacher', 'Librarian', 'Guidance', 'Parent'];
$userStateFilterOptions = ['All', 'Active', 'Locked', 'Suspended'];

$health = [
    ['label' => 'Portal application', 'detail' => 'uptime 99.94% (30d)', 'dot' => '#22c55e', 'chip' => 'HEALTHY', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d'],
    ['label' => 'Database', 'detail' => '1,842 records · 214 MB', 'dot' => '#22c55e', 'chip' => 'HEALTHY', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d'],
    ['label' => 'Document storage', 'detail' => '4.2 GB of 10 GB used', 'dot' => '#22c55e', 'chip' => '42%', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d'],
    ['label' => 'Email delivery (SMS/e-mail notices)', 'detail' => '3 bounced reminders yesterday', 'dot' => '#f29c35', 'chip' => 'DEGRADED', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207'],
    ['label' => 'Nightly backup job', 'detail' => 'last run 11:00 PM · verified', 'dot' => '#22c55e', 'chip' => 'ON TIME', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d'],
];

$attentionItems = [
    ['title' => '1 account locked out', 'sub' => 'Annalyn P. Reyes · Cashier — 10 failed attempts', 'icon' => 'solar:lock-keyhole-bold', 'fg' => '#b91c1c', 'bg' => '#fef2f2', 'border' => '#fecaca', 'target' => 'requests'],
    ['title' => '4 accounts without two-factor', 'sub' => 'Three teachers and the librarian', 'icon' => 'solar:shield-cross-bold', 'fg' => '#a16207', 'bg' => '#fffbeb', 'border' => '#fde68a', 'target' => 'users'],
    ['title' => 'Registry export not reviewed', 'sub' => '441 rows downloaded 26 Jul — confirm the reason', 'icon' => 'solar:file-download-bold', 'fg' => '#0d4c8f', 'bg' => '#eff6ff', 'border' => '#dbeafe', 'target' => 'requests'],
    ['title' => '1 resignation pending revoke', 'sub' => 'Ronel T. Aquino still holds a suspended account', 'icon' => 'solar:user-block-bold', 'fg' => '#475569', 'bg' => '#f8fafc', 'border' => '#e2e8f0', 'target' => 'requests'],
];
@endphp
<x-layout title="myMMSC Admin Portal" body-class="font-poppins">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
        <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    </x-slot:head>

    <script>
        function adminPortalData() {
            return {
            screen: 'dashboard', collapsed: false, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null, userMenuOpen: false,
            userQuery: '', userRoleFilter: 'All roles', userState: 'All',
            accountState: {}, newUserOpen: false, toast: '', manageRole: null,
            deptModalOpen: false, deptName: '', deptOwner: '', addedDepts: [],
            newAccounts: [], newName: '', newEmail: '', newRole: 'Teacher', newAssignment: '',
            newSuccess: false, newTempPass: '', newError: '',
            csrfToken: document.querySelector('meta[name="csrf-token"]').content,
            policy: { mfa: true, lockout: true, timeout: true, selfReset: false },
            levelsOff: [], perms: {}, denied: [],
            refundDecided: [], overrideDecided: [], enrollDecided: [], deptHoldCleared: [],
            rolloverPolicy: { blockOldDocs: true, blockUnpaid: false },
            rolloverBatchCancelled: false, adminCancelBatchOpen: false, auditFilter: 'All',
            syMenuOpen: false, activeSy: 'S.Y. 2026–2027',
            syYears: ['S.Y. 2026–2027', 'S.Y. 2025–2026', 'S.Y. 2024–2025', 'S.Y. 2023–2024'],
            get syBadge() { return this.activeSy === 'S.Y. 2026–2027' ? 'ACTIVE' : 'ARCHIVE'; },
            get syBadgeBg() { return this.activeSy === 'S.Y. 2026–2027' ? '#dcfce7' : '#f1f5f9'; },
            get syBadgeFg() { return this.activeSy === 'S.Y. 2026–2027' ? '#15803d' : '#64748b'; },
            get syOptions() {
                return this.syYears.map((label, i) => {
                    const on = this.activeSy === label;
                    return {
                        label, tag: i === 0 ? 'ACTIVE' : 'ARCHIVE',
                        tagFg: i === 0 ? '#15803d' : '#cbd5e1',
                        bg: on ? '#eff6ff' : 'transparent',
                        fg: on ? '#0d4c8f' : '#475569',
                    };
                });
            },

            roleChip: @json($roleChip),
            assignmentOptions: @json($assignmentOptions),
            accountsRaw: @json($accountsRaw),
            parentsRaw: @json($parentsRaw),
            permRoles: @json($permRoles),
            permsRaw: @json($permsRaw),
            auditLog: @json($auditLog),
            requests: @json($requests),
            refunds: @json($refunds),
            overrides: @json($overrides),
            enrollApprovals: @json($enrollApprovals),
            deptHolds: @json($deptHolds),
            departmentsBase: @json($departmentsBase),
            titles: @json($titles),

            go(screen) { this.screen = screen; this.userMenuOpen = false; this.mobileSidebarOpen = false; },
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
            flash(msg) { this.toast = msg; clearTimeout(this._t); this._t = setTimeout(() => { this.toast = ''; }, 2600); },
            initials(n) { return n.split(' ').filter(w => /^[A-Za-z]/.test(w)).slice(0, 2).map(w => w[0]).join(''); },
            jsonHeaders() { return { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken }; },

            get pageTitle() { return (this.titles[this.screen] || this.titles.dashboard)[0]; },
            get pageSubtitle() { return (this.titles[this.screen] || this.titles.dashboard)[1]; },

            get accounts() {
                return this.accountsRaw.concat(this.newAccounts).map(a => ({
                    name: a[0], email: a[1], role: a[2], assignment: a[3],
                    status: this.accountState[a[1]] || a[4], mfa: a[5], last: a[6], id: a[7]
                }));
            },
            get parents() {
                return this.parentsRaw.map(a => ({
                    name: a[0], email: a[1], role: a[2], assignment: a[3],
                    status: this.accountState[a[1]] || a[4], mfa: a[5], last: a[6], id: a[7]
                }));
            },
            get allAccounts() { return this.accounts.concat(this.parents); },
            get visibleAccounts() {
                const q = this.userQuery.trim().toLowerCase();
                return this.allAccounts.filter(a => {
                    if (q && !(a.name.toLowerCase().includes(q) || a.email.toLowerCase().includes(q))) return false;
                    if (this.userRoleFilter !== 'All roles' && a.role !== this.userRoleFilter) return false;
                    if (this.userState !== 'All' && a.status !== this.userState) return false;
                    return true;
                });
            },
            get pendingCount() { return this.requests.filter(r => !this.denied.includes(r.id)).length; },
            get accessRequestsVisible() { return this.requests.filter(r => !this.denied.includes(r.id)); },
            get refundsVisible() { return this.refunds.filter(r => !this.refundDecided.includes(r.id)); },
            get overridesVisible() { return this.overrides.filter(o => !this.overrideDecided.includes(o.id)); },
            get enrollApprovalsVisible() { return this.enrollApprovals.filter(e => !this.enrollDecided.includes(e.id)); },
            get deptHoldsVisible() { return this.deptHolds.filter(d => !this.deptHoldCleared.includes(d.student)); },
            get departments() { return this.departmentsBase.concat(this.addedDepts); },

            get roleBars() {
                const counts = {};
                this.accounts.forEach(a => { counts[a.role] = (counts[a.role] || 0) + 1; });
                const keys = Object.keys(counts);
                const max = Math.max(...Object.values(counts));
                const colors = ['#0d4c8f', '#1a73e8', '#f29c35', '#22c55e', '#8b5cf6', '#0ea5e9', '#64748b'];
                return keys.map((r, i) => ({ label: r, value: counts[r], pct: Math.round((counts[r] / max) * 100), color: colors[i % 7] }));
            },
            get accountTotal() { return this.accounts.length + 418; },
            get stats() {
                return [
                    { label: 'Active accounts', value: this.accounts.filter(a => a.status === 'Active').length, sub: 'across 7 roles', icon: 'solar:users-group-rounded-bold', tileBg: '#eff6ff', tileFg: '#0d4c8f', delta: 'Stable this week', deltaIcon: 'solar:minus-linear', deltaColor: '#94a3b8' },
                    { label: 'Signed in today', value: 38, sub: '6 staff · 32 parents', icon: 'solar:login-3-bold', tileBg: '#f0fdf4', tileFg: '#15803d', delta: '+12% vs. yesterday', deltaIcon: 'solar:arrow-up-linear', deltaColor: '#16a34a' },
                    { label: 'Pending requests', value: this.pendingCount, sub: 'accounts, resets, role changes', icon: 'solar:inbox-in-bold', tileBg: '#fffbeb', tileFg: '#a16207', delta: 'Needs action', deltaIcon: 'solar:danger-triangle-linear', deltaColor: '#a16207' },
                    { label: 'Security alerts', value: 2, sub: '1 lockout · 1 export flagged', icon: 'solar:shield-warning-bold', tileBg: '#fef2f2', tileFg: '#b91c1c', delta: 'Review needed', deltaIcon: 'solar:danger-triangle-linear', deltaColor: '#b91c1c' }
                ];
            },
            get signins() {
                return this.accounts.slice(0, 5).map(a => {
                    const c = this.roleChip[a.role] || this.roleChip.Parent;
                    return { ini: this.initials(a.name), name: a.name, meta: a.role + ' · ' + a.last, avBg: c[0], avFg: c[1], chip: a.mfa ? '2FA' : 'NO 2FA', chipBg: a.mfa ? '#dcfce7' : '#fef3c7', chipFg: a.mfa ? '#15803d' : '#a16207' };
                });
            },

            get userSummary() {
                return [
                    { label: 'Staff accounts', value: this.accounts.length, fg: '#0d4c8f' },
                    { label: 'Parent accounts', value: 418, fg: '#334155' },
                    { label: 'Active', value: this.accounts.filter(a => a.status === 'Active').length, fg: '#16a34a' },
                    { label: 'Locked', value: this.accounts.filter(a => a.status === 'Locked').length, fg: '#dc2626' },
                    { label: 'Suspended', value: this.accounts.filter(a => a.status === 'Suspended').length, fg: '#a16207' },
                    { label: 'Pending activation', value: this.accounts.filter(a => a.status === 'Pending Activation').length, fg: '#a16207' }
                ];
            },
            get userFooter() { return 'Showing ' + this.visibleAccounts.length + ' of ' + this.allAccounts.length + ' accounts loaded (418 parent accounts total)'; },
            get userRows() {
                return this.visibleAccounts.map(a => {
                    const c = this.roleChip[a.role] || this.roleChip.Parent;
                    const active = a.status === 'Active';
                    const stFg = a.status === 'Active' ? '#16a34a' : (a.status === 'Locked' ? '#dc2626' : '#a16207');
                    return {
                        name: a.name, email: a.email, role: a.role, assignment: a.assignment, status: a.status, last: a.last,
                        ini: this.initials(a.name), avBg: c[0], avFg: c[1], roleBg: c[0], roleFg: c[1],
                        stFg, rowBg: active ? '#ffffff' : '#fffbfb',
                        mfaIcon: a.mfa ? 'solar:shield-check-bold' : 'solar:shield-cross-linear',
                        mfaFg: a.mfa ? '#16a34a' : '#cbd5e1',
                        toggleIcon: active ? 'solar:lock-keyhole-linear' : 'solar:lock-keyhole-unlocked-linear',
                        toggleTitle: active ? 'Lock this account' : 'Restore access',
                        toggleFg: active ? '#dc2626' : '#16a34a',
                        toggleBorder: active ? '#fecaca' : '#bbf7d0'
                    };
                });
            },
            toggleLock(a) {
                const active = a.status === 'Active';
                const nextStatus = active ? 'Locked' : 'Active';
                const prevStatus = a.status;
                this.accountState = { ...this.accountState, [a.email]: nextStatus };
                this.flash(active ? a.name + ' locked out of the portal' : a.name + ' can sign in again');
                fetch(`/admin/accounts/${a.id}/status`, {
                    method: 'PATCH', headers: this.jsonHeaders(), body: JSON.stringify({ status: nextStatus })
                }).then(r => { if (!r.ok) throw new Error(); }).catch(() => {
                    this.accountState = { ...this.accountState, [a.email]: prevStatus };
                    this.flash('Could not update ' + a.name + ' — try again');
                });
            },
            resetPassword(a) {
                fetch(`/admin/accounts/${a.id}/reset-password`, { method: 'POST', headers: this.jsonHeaders() })
                    .then(r => r.json())
                    .then(data => this.flash('New temporary password for ' + a.name + ': ' + data.tempPassword));
            },
            editAccount(a) { this.flash('Editing ' + a.name + ' — role and assignment'); },

            openNewUser() { this.newUserOpen = true; },
            closeNewUser() { this.newUserOpen = false; this.newSuccess = false; this.newName = ''; this.newEmail = ''; this.newRole = 'Teacher'; this.newAssignment = ''; this.newTempPass = ''; this.newError = ''; },
            get newAssignmentOptions() { return this.assignmentOptions[this.newRole] || [this.newRole]; },
            onNewRoleChange() { this.newAssignment = (this.assignmentOptions[this.newRole] || [this.newRole])[0]; },
            get newCanCreate() { return !!(this.newName.trim() && this.newEmail.trim()); },
            createAccount() {
                if (!this.newCanCreate) return;
                const assignment = this.newAssignment || (this.assignmentOptions[this.newRole] || [this.newRole])[0];
                fetch('/admin/accounts', {
                    method: 'POST', headers: this.jsonHeaders(),
                    body: JSON.stringify({ name: this.newName.trim(), email: this.newEmail.trim(), role: this.newRole, assignment })
                }).then(async r => {
                    const data = await r.json();
                    if (!r.ok) {
                        this.newError = data.message || (data.errors && Object.values(data.errors)[0][0]) || 'Could not create the account';
                        return;
                    }
                    this.newAccounts.push(data.account);
                    this.newSuccess = true; this.newTempPass = data.tempPassword; this.newError = '';
                });
            },
            copyTempPass() { if (navigator.clipboard) navigator.clipboard.writeText(this.newTempPass); this.flash('Temporary password copied'); },
            sendInvitation() { this.flash('Invitation emailed to ' + this.newEmail); this.closeNewUser(); },

            permCell(ri, ci) {
                const val = this.perms[ri + '-' + ci] || this.permsRaw[ri][2][ci];
                const marks = { full: ['●', '#16a34a', '#f0fdf4', '#bbf7d0'], own: ['◐', '#a16207', '#fffbeb', '#fde68a'], view: ['◔', '#0369a1', '#f0f9ff', '#bae6fd'], none: ['○', '#cbd5e1', '#ffffff', '#e2e8f0'] };
                const labels = { full: 'Full access', own: 'Own records only', view: 'View only', none: 'No access' };
                const m = marks[val];
                return { mark: m[0], fg: m[1], bg: m[2], border: m[3], tip: this.permRoles[ci] + ' — ' + labels[val] + ' (click to change)' };
            },
            cyclePerm(ri, ci) {
                const key = ri + '-' + ci;
                const cur = this.perms[key] || this.permsRaw[ri][2][ci];
                const next = { none: 'view', view: 'own', own: 'full', full: 'none' }[cur];
                this.perms = { ...this.perms, [key]: next };
            },
            resetPerms() { this.perms = {}; this.flash('Permissions reset to the school defaults'); },
            savePerms() {
                const changes = Object.keys(this.perms).map(key => {
                    const [ri, ci] = key.split('-').map(Number);
                    return { role: this.permRoles[ci], capability_key: this.permsRaw[ri][3], level: this.perms[key] };
                });
                if (!changes.length) { this.flash('No permission changes to save'); return; }
                fetch('/admin/permissions', {
                    method: 'PATCH', headers: this.jsonHeaders(), body: JSON.stringify({ changes })
                }).then(r => { if (!r.ok) throw new Error(); this.flash('Permission changes saved and written to the audit log'); })
                  .catch(() => this.flash('Could not save permission changes — try again'));
            },

            manageMembers(role) {
                return this.accounts.filter(a => a.role === role).map(a => ({
                    name: a.name, email: a.email, assignment: a.assignment, status: a.status,
                    badgeBg: a.status === 'Active' ? '#dcfce7' : a.status === 'Locked' ? '#fee2e2' : '#fef3c7',
                    badgeFg: a.status === 'Active' ? '#15803d' : a.status === 'Locked' ? '#b91c1c' : '#a16207'
                }));
            },
            manageTitleFor(role) { return role ? (role === 'Admin' ? 'Admin / School Director' : role === 'Cashier' ? 'Cashier / Finance' : role) + ' — members' : ''; },

            requestChip(kind) {
                return { 'NEW ACCOUNT': ['#dcfce7', '#15803d', '#16a34a'], 'PASSWORD RESET': ['#fef3c7', '#a16207', '#d97706'], 'ROLE CHANGE': ['#dbeafe', '#1d4ed8', '#0d4c8f'], 'DEACTIVATION': ['#fee2e2', '#b91c1c', '#dc2626'] }[kind] || ['#f1f5f9', '#475569', '#64748b'];
            },
            approveRequest(r) {
                fetch(`/admin/access-requests/${r.id}/approve`, { method: 'POST', headers: this.jsonHeaders() })
                    .then(res => res.json())
                    .then(data => {
                        this.denied.push(r.id);
                        this.flash(r.kind.toLowerCase() + ' approved for ' + r.name + (data.tempPassword ? ' — temp password: ' + data.tempPassword : ''));
                    });
            },
            denyRequest(r) {
                fetch(`/admin/access-requests/${r.id}/deny`, { method: 'POST', headers: this.jsonHeaders() })
                    .then(() => {
                        this.denied.push(r.id);
                        this.flash(r.name + ' — request denied, requester notified');
                    });
            },

            togglePolicy(key) { this.policy[key] = !this.policy[key]; },
            toggleRolloverPolicy(key) { this.rolloverPolicy[key] = !this.rolloverPolicy[key]; },

            toggleLevel(l) { const i = this.levelsOff.indexOf(l); if (i > -1) this.levelsOff.splice(i, 1); else this.levelsOff.push(l); },
            get levelsOnLabel() { return (14 - this.levelsOff.length) + ' of 14 enabled'; },

            openDeptModal() { this.deptModalOpen = true; },
            closeDeptModal() { this.deptModalOpen = false; this.deptName = ''; this.deptOwner = ''; },
            get deptCanAdd() { return !!(this.deptName.trim() && this.deptOwner.trim()); },
            addDept() {
                if (!this.deptCanAdd) return;
                this.addedDepts.push({ label: this.deptName.trim(), owner: this.deptOwner.trim(), icon: 'solar:home-2-bold' });
                this.flash('Department added: ' + this.deptName.trim());
                this.deptModalOpen = false; this.deptName = ''; this.deptOwner = '';
            },

            launchRollover() { this.flash('Year-End Rollover launch is confirmed by the Registrar — Admin authorizes the window'); },
            openAdminCancelBatch() { this.adminCancelBatchOpen = true; },
            closeAdminCancelBatch() { this.adminCancelBatchOpen = false; },
            confirmAdminCancelBatch() { this.adminCancelBatchOpen = false; this.rolloverBatchCancelled = true; this.flash('Candidate batch cancelled — S.Y. 2026–2027 reopened for edits'); },
            get rolloverBatchActive() { return !this.rolloverBatchCancelled; },

            get filteredAudit() {
                const map = { Accounts: ['account'], Roles: ['role'], Permissions: ['permission'], Overrides: ['override'], System: ['system', 'security'] };
                const iconMap = { account: 'solar:user-id-bold', role: 'solar:shield-user-bold', permission: 'solar:lock-keyhole-minimalistic-bold', override: 'solar:shield-star-bold', system: 'solar:settings-bold', security: 'solar:shield-warning-bold' };
                const sevColor = { success: ['#dcfce7', '#15803d'], info: ['#dbeafe', '#1d4ed8'], warning: ['#fef3c7', '#a16207'], critical: ['#fee2e2', '#b91c1c'] };
                const filt = this.auditFilter;
                return this.auditLog.filter(a => filt === 'All' || (map[filt] || []).includes(a.kind)).map(a => {
                    const c = sevColor[a.severity] || sevColor.info;
                    return { t: a.t, who: a.who, role: a.role, act: a.act, obj: a.obj, tint: c[0], fg: c[1], icon: iconMap[a.kind] || 'solar:document-text-bold' };
                });
            },

            approveRefund(r) { this.refundDecided.push(r.id); this.flash(r.kind.toLowerCase() + ' approved for ' + r.student); },
            denyRefund(r) { this.refundDecided.push(r.id); this.flash(r.kind.toLowerCase() + ' denied for ' + r.student); },
            approveOverride(o) { this.overrideDecided.push(o.id); this.flash('Grade override approved for ' + o.student); },
            denyOverride(o) { this.overrideDecided.push(o.id); this.flash('Grade override denied for ' + o.student); },
            approveEnroll(e) { this.enrollDecided.push(e.id); this.flash('Enrollment override approved for ' + e.student); },
            denyEnroll(e) { this.enrollDecided.push(e.id); this.flash('Enrollment override denied for ' + e.student); },
            clearDeptHold(d) { this.deptHoldCleared.push(d.student); this.flash(d.student + ' force-cleared for ' + d.dept); }
            };
        }
    </script>
    <div
        x-data="adminPortalData()"
        class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200 font-poppins"
    >
        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>

        {{-- SIDEBAR BACKDROP (mobile only) --}}
        <div x-show="mobileSidebarOpen" x-cloak x-transition.opacity @click="mobileSidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

        {{-- SIDEBAR --}}
        {{-- Outer box: the ONLY element whose width drives the flex layout (and therefore the header/content position). Hover-expansion never touches this. --}}
        <aside
            :class="[collapsed ? 'lg:w-[76px]' : 'lg:w-[250px]', mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
            @mouseenter="sidebarMouseEnter()"
            @mouseleave="sidebarMouseLeave()"
            class="fixed inset-y-0 left-0 z-50 w-[250px] flex-none transition-[width,transform] duration-200 ease-out lg:relative lg:inset-auto lg:z-auto lg:overflow-visible"
        >
            {{-- Inner panel: normally fills the outer box exactly. While collapsed+hovered, it detaches into an absolutely-positioned overlay wider than the icon rail, so content underneath never shifts. --}}
            <div
                :class="(collapsed && sidebarHover) ? 'lg:absolute lg:inset-y-0 lg:left-0 lg:w-[250px] lg:shadow-2xl' : 'w-full'"
                class="relative z-10 flex h-full flex-col bg-white dark:bg-slate-800 border-r border-slate-100 dark:border-slate-700 transition-[width] duration-150 ease-out"
            >
                <div :class="!navExpanded ? 'lg:justify-center lg:px-0' : ''" class="h-17 flex-none flex items-center justify-start px-4 gap-2.5">
                    <x-mmsc-logo class="w-10 h-10 flex-none" />
                    <div :class="!navExpanded ? 'lg:hidden' : ''" class="flex flex-col leading-[1.15] flex-1 min-w-0">
                        <span class="text-lg font-bold text-[#0B4079] dark:text-white tracking-tight">MMSC</span>
                        <span class="text-[11px] font-semibold text-[#2080C2] dark:text-mmsc-sky">Admin</span>
                    </div>
                    <button @click="mobileSidebarOpen = false" class="w-8 h-8 flex-none flex items-center justify-center rounded-lg border-none bg-transparent text-slate-400 cursor-pointer lg:hidden" aria-label="Close menu">
                        <iconify-icon icon="solar:close-circle-linear" width="20"></iconify-icon>
                    </button>
                </div>

                <nav class="nsb flex-1 overflow-y-auto p-3 flex flex-col gap-0.5">
                    @foreach ($navGroups as $group)
                        <div class="flex flex-col gap-0.5 mb-1.5">
                            <div x-show="navExpanded" x-cloak class="flex items-center gap-2 px-3 pt-2.5 pb-1.5">
                                <span class="text-[10px] font-bold tracking-[.11em] text-slate-400 uppercase whitespace-nowrap">{{ $group['title'] }}</span>
                                <span class="flex-1 h-px bg-slate-100 dark:bg-slate-700"></span>
                            </div>
                            <div x-show="!navExpanded" x-cloak class="h-px bg-slate-100 dark:bg-slate-700 mx-2 my-1.5"></div>
                            @foreach ($group['items'] as $item)
                                <button
                                    @click="go('{{ $item['key'] }}')"
                                    :class="[screen === '{{ $item['key'] }}' ? 'bg-blue-50 dark:bg-slate-700 text-mmsc-blue dark:text-white' : 'bg-transparent text-slate-600 dark:text-slate-300', navExpanded ? 'justify-start px-3' : 'justify-center px-0']"
                                    class="group relative flex items-center gap-3 w-full h-10 rounded-lg border-none cursor-pointer text-[13.5px] font-medium text-left"
                                >
                                    <iconify-icon icon="{{ $item['icon'] }}" width="18" :class="screen === '{{ $item['key'] }}' ? 'text-mmsc-blue dark:text-white' : 'text-slate-400'" class="flex-none"></iconify-icon>
                                    <span x-show="navExpanded" x-cloak class="flex-1 truncate">{{ $item['label'] }}</span>
                                    @if ($item['badge'] === 'pending')
                                        <span x-show="navExpanded && pendingCount > 0" x-cloak x-text="pendingCount" :class="screen === '{{ $item['key'] }}' ? 'bg-mmsc-blue text-white' : 'bg-slate-100 text-slate-600'" class="text-[10.5px] font-bold px-1.75 py-0.5 rounded-full flex-none"></span>
                                    @elseif ($item['badge'])
                                        <span x-show="navExpanded" x-cloak :class="screen === '{{ $item['key'] }}' ? 'bg-mmsc-blue text-white' : 'bg-slate-100 text-slate-600'" class="text-[10.5px] font-bold px-1.75 py-0.5 rounded-full flex-none">{{ $item['badge'] }}</span>
                                    @endif
                                    {{-- Floating tooltip: only relevant in the true icon-only state, before hover-expansion kicks in --}}
                                    <span
                                        x-show="collapsed && !sidebarHover"
                                        x-cloak
                                        class="pointer-events-none absolute left-full top-1/2 z-[70] ml-2 -translate-y-1/2 whitespace-nowrap rounded-md bg-slate-800 dark:bg-slate-700 px-2.5 py-1.5 text-[11.5px] font-semibold text-white opacity-0 shadow-lg transition-opacity duration-150 group-hover:opacity-100"
                                    >{{ $item['label'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                </nav>

                <div class="p-3 border-t border-slate-100 dark:border-slate-700 hidden lg:flex" :class="navExpanded ? 'justify-start' : 'justify-center'">
                    <button @click="collapsed = !collapsed" :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'" class="w-8 h-8 flex-none flex items-center justify-center rounded-[9px] border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-400 cursor-pointer transition hover:bg-mmsc-blue hover:border-mmsc-blue hover:text-white hover:scale-105">
                        <iconify-icon :icon="collapsed ? 'solar:sidebar-minimalistic-linear' : 'solar:sidebar-code-linear'" width="16"></iconify-icon>
                    </button>
                </div>
            </div>
        </aside>

        {{-- MAIN COLUMN --}}
        <div class="flex flex-col flex-1 overflow-hidden min-w-0">
            <header class="min-h-16 flex-none flex flex-wrap items-center justify-between gap-y-2.5 px-3 sm:px-6 py-3 bg-gradient-to-br from-[#0a3a6e] to-mmsc-blue border-b border-[#0a3a6e]">
                <div class="flex items-center gap-2.5 flex-1 min-w-[150px] sm:min-w-[220px]">
                    <button @click="mobileSidebarOpen = true" class="w-9 h-9 flex-none flex items-center justify-center rounded-lg border-none bg-white/10 text-white cursor-pointer lg:hidden" aria-label="Open menu">
                        <iconify-icon icon="solar:hamburger-menu-linear" width="20"></iconify-icon>
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-base font-bold text-white m-0 truncate" x-text="pageTitle"></h1>
                        <p class="text-xs text-blue-200 mt-0.5 mb-0 truncate" x-text="pageSubtitle"></p>
                    </div>
                </div>
                <div class="flex items-center gap-3 flex-wrap justify-end">
                    <div class="relative w-[250px] max-w-full h-9.5 flex-none hidden sm:block">
                        <iconify-icon icon="solar:magnifer-linear" width="15" class="text-blue-200 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></iconify-icon>
                        <input placeholder="Search users, roles, events.." class="w-full h-9.5 border border-white/22 rounded-lg pl-8.5 pr-3 text-[12.5px] text-white placeholder:text-blue-200 bg-white/10 outline-none">
                    </div>
                    <div class="relative flex-none" @click.outside="syMenuOpen = false">
                        <button @click="syMenuOpen = !syMenuOpen" class="h-9 inline-flex items-center gap-2 rounded-lg border border-white/25 bg-white/12 px-3 cursor-pointer w-auto sm:w-52.5">
                            <iconify-icon icon="solar:calendar-bold" width="15" class="text-white flex-none"></iconify-icon>
                            <span class="text-xs font-semibold text-white whitespace-nowrap" x-text="activeSy"></span>
                            <span class="rounded-full px-1.75 py-0.25 text-[9.5px] font-bold tracking-wide" :style="'background:' + syBadgeBg + ';color:' + syBadgeFg" x-text="syBadge"></span>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="12" class="text-blue-200 flex-none"></iconify-icon>
                        </button>
                        <div x-show="syMenuOpen" x-cloak x-transition class="absolute top-[46px] right-0 w-53.5 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-[10px] shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] p-1.5 z-[60]">
                            <div class="text-[10px] font-bold tracking-wide text-slate-400 uppercase px-2.5 pt-1.75 pb-1.25">School year</div>
                            <template x-for="y in syOptions" :key="y.label">
                                <button @click="activeSy = y.label; syMenuOpen = false" class="w-full flex items-center justify-between gap-2 px-2.5 py-2 rounded-[7px] text-[12.5px] font-medium text-left" :style="'background:' + y.bg + ';color:' + y.fg">
                                    <span x-text="y.label"></span>
                                    <span class="text-[9.5px] font-bold tracking-wide" :style="'color:' + y.tagFg" x-text="y.tag"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="flex items-center gap-0.5">
                        <button @click="dark = !dark" class="w-9 h-9 flex items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
                            <iconify-icon :icon="dark ? 'solar:sun-2-linear' : 'solar:moon-linear'" width="18"></iconify-icon>
                        </button>
                        <button class="relative w-9 h-9 flex items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
                            <iconify-icon icon="solar:bell-linear" width="18"></iconify-icon>
                            <span class="absolute top-1.75 right-1.75 w-1.75 h-1.75 rounded-full bg-red-500 border-[1.5px] border-white"></span>
                        </button>
                    </div>
                    <span class="w-px h-6 bg-white/22 flex-none"></span>
                    <div class="relative" @click.outside="userMenuOpen = false">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 pl-1 pr-2 py-1 rounded-full border border-white/22 bg-white/10 cursor-pointer">
                            <div class="w-7.5 h-7.5 rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-white text-[11.5px] font-bold flex items-center justify-center flex-none">{{ auth()->user()->initials }}</div>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="text-blue-200 flex-none"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak x-transition class="absolute top-[46px] right-0 w-55 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-600 rounded-[10px] shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] p-1.5 z-[60]">
                            <div class="px-2.5 pt-2.5 pb-2.25 border-b border-slate-100 dark:border-slate-700 mb-1.25">
                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200">{{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-slate-400">{{ auth()->user()->email }} · {{ auth()->user()->staff_title }}</div>
                            </div>
                            @foreach ($userMenuItems as $m)
                                <button
                                    type="{{ $m['label'] === 'Sign out' ? 'submit' : 'button' }}"
                                    @if ($m['label'] === 'Sign out') form="logout-form" @endif
                                    class="w-full flex items-center gap-2.25 px-2.5 py-2 border-none bg-transparent rounded-[7px] cursor-pointer text-[12.5px] font-medium text-left" style="color:{{ $m['fg'] }}"
                                >
                                    <iconify-icon icon="{{ $m['icon'] }}" width="15" class="flex-none" style="color:{{ $m['fg'] }}"></iconify-icon>{{ $m['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </header>

            <main class="nsb flex-1 overflow-y-auto p-3 sm:p-6">

                {{-- DASHBOARD --}}
                <div x-show="screen === 'dashboard'" class="flex flex-col gap-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                        <template x-for="s in stats" :key="s.label">
                            <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)]">
                                <div class="flex items-center justify-between gap-2.5 mb-3">
                                    <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-none" :style="'background:' + s.tileBg">
                                        <iconify-icon :icon="s.icon" width="21" :style="'color:' + s.tileFg"></iconify-icon>
                                    </div>
                                    <h3 class="text-3xl font-bold text-slate-900 dark:text-white m-0 tracking-tight leading-none" x-text="s.value"></h3>
                                </div>
                                <p class="text-[13.5px] font-medium text-slate-700 dark:text-slate-200 m-0" x-text="s.label"></p>
                                <p class="text-[11.5px] text-slate-400 mt-0.5 mb-0" x-text="s.sub"></p>
                                <p class="mt-2.5 mb-0 text-[11px] flex items-center gap-1" :style="'color:' + s.deltaColor">
                                    <iconify-icon :icon="s.deltaIcon" width="12"></iconify-icon><span x-text="s.delta"></span>
                                </p>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center gap-2.5 mb-3.5">
                                <iconify-icon icon="solar:users-group-rounded-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Enrollment Snapshot</h3>
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <span class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight">441</span>
                                <span class="text-[13px] text-slate-400">/ 500 target</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-slate-100 dark:bg-slate-700 overflow-hidden mt-3">
                                <div class="h-full rounded-full bg-mmsc-blue" style="width: 88%"></div>
                            </div>
                            <div class="text-[11.5px] text-slate-400 mt-2">88% of target enrolled, S.Y. 2026–2027</div>
                        </div>
                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center gap-2.5 mb-3.5">
                                <iconify-icon icon="solar:wallet-money-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Revenue Quick Stats</h3>
                            </div>
                            <div class="flex justify-between mb-2.25">
                                <span class="text-xs text-slate-500 dark:text-slate-400">Collected today</span>
                                <span class="text-[13px] font-bold text-slate-900 dark:text-white">₱187,400</span>
                            </div>
                            <div class="flex justify-between mb-2.25">
                                <span class="text-xs text-slate-500 dark:text-slate-400">Collected this month</span>
                                <span class="text-[13px] font-bold text-slate-900 dark:text-white">₱4.86M</span>
                            </div>
                            <div class="h-px bg-slate-100 dark:bg-slate-700 my-1"></div>
                            <div class="flex justify-between mt-2.25">
                                <span class="text-xs text-slate-500 dark:text-slate-400">Outstanding receivables</span>
                                <span class="text-[13px] font-bold text-red-700">₱612,000</span>
                            </div>
                        </div>
                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center gap-2.5 mb-3.5">
                                <iconify-icon icon="solar:clipboard-check-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Compliance Overview</h3>
                            </div>
                            <div class="flex items-center gap-3 py-2.5">
                                <iconify-icon icon="solar:document-text-linear" width="16" class="text-amber-600 flex-none"></iconify-icon>
                                <span class="flex-1 text-[12.5px] text-slate-700 dark:text-slate-300">Blocked by missing documents</span>
                                <span class="text-[13px] font-bold text-slate-900 dark:text-white">9</span>
                            </div>
                            <div class="h-px bg-slate-100 dark:bg-slate-700"></div>
                            <div class="flex items-center gap-3 py-2.5">
                                <iconify-icon icon="solar:wallet-linear" width="16" class="text-red-700 flex-none"></iconify-icon>
                                <span class="flex-1 text-[12.5px] text-slate-700 dark:text-slate-300">Blocked by unpaid clearance</span>
                                <span class="text-[13px] font-bold text-slate-900 dark:text-white">14</span>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 xl:grid-cols-[1.35fr_1fr] gap-4">
                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center justify-between gap-3 mb-4">
                                <div class="flex items-center gap-2.5">
                                    <iconify-icon icon="solar:users-group-two-rounded-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Accounts by Role</h3>
                                </div>
                                <span class="text-[11px] text-slate-400" x-text="accountTotal + ' accounts'"></span>
                            </div>
                            <div class="flex flex-col gap-3.25">
                                <template x-for="b in roleBars" :key="b.label">
                                    <div>
                                        <div class="flex justify-between mb-1.5">
                                            <span class="text-xs text-slate-500 dark:text-slate-400" x-text="b.label"></span>
                                            <span class="text-xs font-bold text-slate-900 dark:text-white" x-text="b.value"></span>
                                        </div>
                                        <div class="h-2 w-full rounded-full bg-slate-100 dark:bg-slate-700 overflow-hidden">
                                            <div class="h-full rounded-full" :style="'width:' + b.pct + '%;background:' + b.color"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center gap-2.5 mb-3.5">
                                <iconify-icon icon="solar:shield-warning-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Needs Your Attention</h3>
                            </div>
                            <div class="flex flex-col gap-2.5">
                                @foreach ($attentionItems as $a)
                                    <button @click="go('{{ $a['target'] }}')" class="flex items-center gap-3 p-3.25 rounded-[10px] border cursor-pointer text-left w-full" style="border-color:{{ $a['border'] }};background:{{ $a['bg'] }}">
                                        <iconify-icon icon="{{ $a['icon'] }}" width="17" class="flex-none" style="color:{{ $a['fg'] }}"></iconify-icon>
                                        <span class="flex-1 min-w-0">
                                            <span class="block text-[12.5px] font-semibold text-slate-900 dark:text-slate-900">{{ $a['title'] }}</span>
                                            <span class="block text-[11px] text-slate-600 mt-0.5">{{ $a['sub'] }}</span>
                                        </span>
                                        <iconify-icon icon="solar:alt-arrow-right-linear" width="14" class="text-slate-400 flex-none"></iconify-icon>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center justify-between gap-3 mb-3.75">
                                <div class="flex items-center gap-2.5">
                                    <iconify-icon icon="solar:server-square-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">System Health</h3>
                                </div>
                                <span class="text-[11px] text-slate-400">last checked 2 min ago</span>
                            </div>
                            <div class="flex flex-col gap-2.75">
                                @foreach ($health as $h)
                                    <div class="flex items-center gap-3 py-2.75 px-3.25 border border-slate-100 dark:border-slate-700 rounded-[10px]">
                                        <span class="w-2 h-2 rounded-full flex-none" style="background:{{ $h['dot'] }}"></span>
                                        <span class="flex-1 min-w-0 text-[12.5px] font-medium text-slate-700 dark:text-slate-300">{{ $h['label'] }}</span>
                                        <span class="text-[11.5px] text-slate-500 dark:text-slate-400 whitespace-nowrap">{{ $h['detail'] }}</span>
                                        <span class="text-[10px] font-bold px-2 py-0.75 rounded-full tracking-wide" style="background:{{ $h['chipBg'] }};color:{{ $h['chipFg'] }}">{{ $h['chip'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center justify-between gap-3 mb-3.75">
                                <div class="flex items-center gap-2.5">
                                    <iconify-icon icon="solar:clock-circle-linear" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Recent Sign-In Activity</h3>
                                </div>
                                <button @click="go('requests')" class="h-7 flex items-center gap-1.25 px-2.75 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[11px] font-semibold text-mmsc-blue dark:text-sky-300 cursor-pointer">View all<iconify-icon icon="solar:alt-arrow-right-linear" width="12"></iconify-icon></button>
                            </div>
                            <div class="flex flex-col gap-2.25">
                                <template x-for="v in signins" :key="v.name">
                                    <div class="flex items-center gap-2.75">
                                        <span class="w-7 h-7 rounded-full text-[10.5px] font-bold flex items-center justify-center flex-none" :style="'background:' + v.avBg + ';color:' + v.avFg" x-text="v.ini"></span>
                                        <span class="flex-1 min-w-0">
                                            <span class="block text-[12.5px] font-medium text-slate-700 dark:text-slate-300 whitespace-nowrap overflow-hidden text-ellipsis" x-text="v.name"></span>
                                            <span class="block text-[10.5px] text-slate-400" x-text="v.meta"></span>
                                        </span>
                                        <span class="text-[10px] font-bold px-2 py-0.75 rounded-full flex-none" :style="'background:' + v.chipBg + ';color:' + v.chipFg" x-text="v.chip"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- USER ACCOUNTS --}}
                <div x-show="screen === 'users'" x-cloak class="flex flex-col gap-4">
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                        <template x-for="u in userSummary" :key="u.label">
                            <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-[10px] p-3.5">
                                <div class="text-xl font-bold tracking-tight" :style="'color:' + u.fg" x-text="u.value"></div>
                                <div class="text-[10.5px] text-slate-400 mt-0.75 font-semibold" x-text="u.label"></div>
                            </div>
                        </template>
                    </div>

                    <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl shadow-sm overflow-hidden">
                        <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700 flex items-center gap-3 flex-wrap">
                            <div class="flex-1 min-w-[200px]">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">User accounts</div>
                                <div class="text-[11.5px] text-slate-400 mt-0.5">Staff accounts are created here; parent accounts are generated on enrollment</div>
                            </div>
                            <div class="relative w-55 h-8.5 flex-none">
                                <iconify-icon icon="solar:magnifer-linear" width="14" class="text-slate-400 absolute left-2.75 top-1/2 -translate-y-1/2 pointer-events-none"></iconify-icon>
                                <input x-model="userQuery" placeholder="Search name or email" class="w-full h-8.5 border border-slate-200 dark:border-slate-600 rounded-lg pl-8 pr-2.75 text-xs text-slate-800 dark:text-slate-100 bg-slate-50 dark:bg-slate-900 outline-none">
                            </div>
                            <select x-model="userRoleFilter" class="h-8.5 border border-slate-200 dark:border-slate-600 rounded-lg bg-white dark:bg-slate-900 dark:text-slate-200 px-2.5 text-xs text-slate-700 cursor-pointer flex-none">
                                @foreach ($roleFilterOptions as $o)
                                    <option value="{{ $o }}">{{ $o }}</option>
                                @endforeach
                            </select>
                            <div class="flex gap-1.5 flex-none">
                                @foreach ($userStateFilterOptions as $f)
                                    <button
                                        @click="userState = '{{ $f }}'"
                                        :class="userState === '{{ $f }}' ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white dark:bg-slate-800 text-slate-500 dark:text-slate-300 border-slate-200 dark:border-slate-600'"
                                        class="h-8.5 px-3 rounded-lg border text-[11.5px] font-semibold cursor-pointer"
                                    >{{ $f }}</button>
                                @endforeach
                            </div>
                            <button @click="openNewUser()" class="h-8.5 px-3.25 rounded-lg border border-mmsc-blue bg-mmsc-blue text-white text-xs font-semibold cursor-pointer flex items-center gap-1.5 flex-none">
                                <iconify-icon icon="solar:user-plus-bold" width="14"></iconify-icon>New account
                            </button>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-900/40">
                                        <th class="text-left px-5 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">User</th>
                                        <th class="text-left px-3 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">Role</th>
                                        <th class="text-left px-3 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">Assignment</th>
                                        <th class="text-left px-3 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">Status</th>
                                        <th class="text-left px-3 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">2FA</th>
                                        <th class="text-left px-3 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">Last sign-in</th>
                                        <th class="text-right px-5 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="u in userRows" :key="u.email">
                                        <tr class="border-t border-slate-100 dark:border-slate-700" :style="'background:' + (dark ? '' : u.rowBg)">
                                            <td class="px-5 py-3">
                                                <div class="flex items-center gap-2.5">
                                                    <span class="w-8 h-8 rounded-full text-[11px] font-bold flex items-center justify-center flex-none" :style="'background:' + u.avBg + ';color:' + u.avFg" x-text="u.ini"></span>
                                                    <span class="min-w-0">
                                                        <span class="block font-semibold text-slate-900 dark:text-white" x-text="u.name"></span>
                                                        <span class="block text-[11px] text-slate-400" x-text="u.email"></span>
                                                    </span>
                                                </div>
                                            </td>
                                            <td class="px-3 py-3">
                                                <span class="px-2.5 py-0.75 rounded-full text-[10.5px] font-bold" :style="'background:' + u.roleBg + ';color:' + u.roleFg" x-text="u.role"></span>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500 dark:text-slate-400" x-text="u.assignment"></td>
                                            <td class="px-3 py-3">
                                                <span class="inline-flex items-center gap-1.5 text-[11.5px] font-semibold" :style="'color:' + u.stFg">
                                                    <span class="w-1.75 h-1.75 rounded-full" :style="'background:' + u.stFg"></span><span x-text="u.status"></span>
                                                </span>
                                            </td>
                                            <td class="px-3 py-3"><iconify-icon :icon="u.mfaIcon" width="16" :style="'color:' + u.mfaFg"></iconify-icon></td>
                                            <td class="px-3 py-3 text-slate-500 dark:text-slate-400" x-text="u.last"></td>
                                            <td class="px-5 py-3">
                                                <div class="flex gap-1.5 justify-end">
                                                    <button @click="resetPassword(u)" title="Send password reset" class="w-7.5 h-7.5 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-mmsc-blue cursor-pointer flex items-center justify-center">
                                                        <iconify-icon icon="solar:key-minimalistic-square-linear" width="15"></iconify-icon>
                                                    </button>
                                                    <button @click="toggleLock(u)" :title="u.toggleTitle" class="w-7.5 h-7.5 rounded-lg border bg-white dark:bg-slate-700 cursor-pointer flex items-center justify-center" :style="'border-color:' + u.toggleBorder + ';color:' + u.toggleFg">
                                                        <iconify-icon :icon="u.toggleIcon" width="15"></iconify-icon>
                                                    </button>
                                                    <button @click="editAccount(u)" title="Edit account" class="w-7.5 h-7.5 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-500 cursor-pointer flex items-center justify-center">
                                                        <iconify-icon icon="solar:settings-linear" width="15"></iconify-icon>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div class="p-3.25 px-5 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                            <span class="text-[11.5px] text-slate-400" x-text="userFooter"></span>
                            <div class="flex gap-1.5">
                                <button class="h-7.5 px-2.75 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[11.5px] font-semibold text-slate-500 cursor-pointer">Previous</button>
                                <button class="h-7.5 px-2.75 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[11.5px] font-semibold text-slate-500 cursor-pointer">Next</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ROLES & PERMISSIONS --}}
                <div x-show="screen === 'roles'" x-cloak class="flex flex-col gap-4">
                    <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl shadow-sm overflow-hidden">
                        <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between gap-3 flex-wrap">
                            <div class="min-w-[220px]">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Permission matrix</div>
                                <div class="text-[11.5px] text-slate-400 mt-0.5">Click a cell to grant or revoke. ● full · ◐ own records only · ○ no access</div>
                            </div>
                            <div class="flex gap-2">
                                <button @click="resetPerms()" class="h-8.5 px-3.25 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-xs font-semibold text-slate-500 cursor-pointer">Reset to defaults</button>
                                <button @click="savePerms()" class="h-8.5 px-3.25 rounded-lg border border-mmsc-blue bg-mmsc-blue text-white text-xs font-semibold cursor-pointer flex items-center gap-1.5">
                                    <iconify-icon icon="solar:diskette-bold" width="14"></iconify-icon>Save changes
                                </button>
                            </div>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-900/40">
                                        <th class="text-left px-5 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase min-w-[260px]">Capability</th>
                                        @foreach ($permRoles as $r)
                                            <th class="px-2 py-2.75 text-[10px] font-bold tracking-[.05em] text-slate-400 uppercase text-center">{{ $r }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($permsRaw as $ri => $p)
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white">{{ $p[0] }}</div>
                                                <div class="text-[11px] text-slate-400 mt-0.5">{{ $p[1] }}</div>
                                            </td>
                                            @foreach ($p[2] as $ci => $default)
                                                <td class="px-2 py-3 text-center">
                                                    <button
                                                        @click="cyclePerm({{ $ri }}, {{ $ci }})"
                                                        :style="'background:' + permCell({{ $ri }}, {{ $ci }}).bg + ';color:' + permCell({{ $ri }}, {{ $ci }}).fg + ';border-color:' + permCell({{ $ri }}, {{ $ci }}).border"
                                                        :title="permCell({{ $ri }}, {{ $ci }}).tip"
                                                        x-text="permCell({{ $ri }}, {{ $ci }}).mark"
                                                        class="w-7.5 h-7.5 rounded-lg border text-sm font-bold cursor-pointer leading-none"
                                                    ></button>
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($roleCardsMeta as $r)
                            <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-4.5 shadow-sm">
                                <div class="flex items-center gap-2.75 mb-3">
                                    <span class="w-8.5 h-8.5 rounded-[9px] flex items-center justify-center flex-none" style="background:{{ $r['tileBg'] }}">
                                        <iconify-icon icon="{{ $r['icon'] }}" width="18" style="color:{{ $r['tileFg'] }}"></iconify-icon>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-[13px] font-semibold text-slate-900 dark:text-white">{{ $r['role'] }}</div>
                                        <div class="text-[11px] text-slate-400 mt-0.25">{{ $r['count'] }}</div>
                                    </div>
                                </div>
                                <div class="text-[11.5px] text-slate-500 dark:text-slate-400 leading-relaxed">{{ $r['scope'] }}</div>
                                <button @click="manageRole = '{{ $r['key'] }}'" class="mt-3.25 h-8 w-full rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[11.5px] font-semibold text-mmsc-blue cursor-pointer">Manage members</button>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- ACCESS REQUESTS --}}
                <div x-show="screen === 'requests'" x-cloak class="grid grid-cols-1 xl:grid-cols-[1.5fr_1fr] gap-4 items-start">
                    <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl shadow-sm overflow-hidden">
                        <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Pending access requests</div>
                            <div class="text-[11.5px] text-slate-400 mt-0.5">New accounts, password resets, and role changes awaiting an admin decision</div>
                        </div>
                        <div class="p-4 px-5 flex flex-col gap-2.75">
                            <template x-for="q in accessRequestsVisible" :key="q.id">
                                <div class="border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 rounded-[11px] p-4 flex items-center gap-3.5">
                                    <span class="w-8.5 h-8.5 rounded-[9px] bg-white dark:bg-slate-700 border border-slate-200 dark:border-slate-600 flex items-center justify-center flex-none">
                                        <iconify-icon :icon="q.icon" width="17" :style="'color:' + requestChip(q.kind)[2]"></iconify-icon>
                                    </span>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="text-[13px] font-semibold text-slate-900 dark:text-white" x-text="q.name"></span>
                                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold tracking-[.04em]" :style="'background:' + requestChip(q.kind)[0] + ';color:' + requestChip(q.kind)[1]" x-text="q.kind"></span>
                                        </div>
                                        <div class="text-[11.5px] text-slate-500 dark:text-slate-400 mt-1" x-text="q.detail"></div>
                                        <div class="text-[11px] text-slate-400 mt-1"><span>Requested by </span><span x-text="q.by"></span><span> · </span><span x-text="q.when"></span></div>
                                    </div>
                                    <div class="flex gap-1.75 flex-none">
                                        <button @click="denyRequest(q)" class="h-8 px-3 rounded-lg border border-red-200 bg-white text-red-600 text-[11.5px] font-semibold cursor-pointer">Deny</button>
                                        <button @click="approveRequest(q)" class="h-8 px-3 rounded-lg border border-emerald-600 bg-emerald-600 text-white text-[11.5px] font-semibold cursor-pointer flex items-center gap-1.5">
                                            <iconify-icon icon="solar:check-circle-bold" width="14"></iconify-icon><span x-text="q.approveLabel"></span>
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <div x-show="accessRequestsVisible.length === 0" class="border border-dashed border-slate-200 dark:border-slate-600 rounded-[11px] p-9 text-center">
                                <iconify-icon icon="solar:check-circle-bold" width="26" class="text-emerald-500"></iconify-icon>
                                <div class="text-[13px] font-semibold text-slate-900 dark:text-white mt-2.25">Queue is clear</div>
                                <div class="text-[11.5px] text-slate-400 mt-0.75">Every request has been actioned.</div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-4">
                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center gap-2.5 mb-3.5">
                                <iconify-icon icon="solar:lock-password-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Sign-in policy</h3>
                            </div>
                            <div class="flex flex-col gap-3">
                                @foreach ($policiesMeta as $p)
                                    <div class="flex items-center gap-3">
                                        <div class="flex-1 min-w-0">
                                            <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-300">{{ $p['label'] }}</div>
                                            <div class="text-[11px] text-slate-400 mt-0.5">{{ $p['sub'] }}</div>
                                        </div>
                                        <button @click="togglePolicy('{{ $p['key'] }}')" class="w-10.5 h-6 rounded-full border-none cursor-pointer p-0.75 flex-none flex" :class="policy.{{ $p['key'] }} ? 'justify-end bg-emerald-600' : 'justify-start bg-slate-300'">
                                            <span class="w-4.5 h-4.5 rounded-full bg-white block"></span>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center gap-2.5 mb-3.5">
                                <iconify-icon icon="solar:shield-keyhole-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Two-factor requirement by role</h3>
                            </div>
                            <div class="flex flex-col gap-2.5">
                                @foreach ($roleSecurity as $r)
                                    <div class="flex items-center justify-between gap-2.5">
                                        <span class="text-[12.5px] font-medium text-slate-700 dark:text-slate-300">{{ $r['role'] }}</span>
                                        <span class="px-2.5 py-0.75 rounded-full text-[10.5px] font-bold" style="background:{{ $r['bg'] }};color:{{ $r['fg'] }}">{{ $r['level'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="border border-amber-200 bg-amber-50 dark:bg-amber-900/20 dark:border-amber-800 rounded-xl p-4.5">
                            <div class="flex items-center gap-2.25 mb-2.25">
                                <iconify-icon icon="solar:danger-triangle-bold" width="17" class="text-amber-600"></iconify-icon>
                                <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white">Failed sign-in spike</div>
                            </div>
                            <div class="text-[11.5px] text-amber-900 dark:text-amber-200 leading-relaxed">11 failed attempts on <strong>cashier@mmsc.edu.ph</strong> from one device in the last hour. The account auto-locked at attempt 10.</div>
                            <div class="flex gap-2 mt-3.25">
                                <button class="h-7.75 px-3 rounded-lg border border-amber-600 bg-white text-amber-700 text-[11.5px] font-semibold cursor-pointer">Keep locked</button>
                                <button class="h-7.75 px-3 rounded-lg border border-mmsc-blue bg-mmsc-blue text-white text-[11.5px] font-semibold cursor-pointer">Unlock &amp; reset</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- AUDIT LOG --}}
                <div x-show="screen === 'audit'" x-cloak class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
                    <div class="p-4 px-5.5 border-b border-slate-100 dark:border-slate-700 flex gap-1.75 flex-wrap">
                        @foreach ($auditFilterOptions as $f)
                            <button
                                @click="auditFilter = '{{ $f }}'"
                                :class="auditFilter === '{{ $f }}' ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white dark:bg-slate-800 text-slate-500 dark:text-slate-300 border-slate-200 dark:border-slate-600'"
                                class="px-3.25 py-1.75 rounded-full text-[11.5px] font-semibold cursor-pointer border"
                            >{{ $f }}</button>
                        @endforeach
                    </div>
                    <div class="nsb overflow-x-auto">
                        <table class="w-full border-collapse text-[12.5px] min-w-[760px]">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-900/40 border-b border-slate-100 dark:border-slate-700">
                                    <th class="text-left px-5.5 py-2 text-[10.5px] font-semibold text-slate-400 uppercase tracking-[.04em]">Action</th>
                                    <th class="text-left px-3 py-2 text-[10.5px] font-semibold text-slate-400 uppercase tracking-[.04em]">Details</th>
                                    <th class="text-left px-3 py-2 text-[10.5px] font-semibold text-slate-400 uppercase tracking-[.04em]">Actor</th>
                                    <th class="text-right px-5.5 py-2 text-[10.5px] font-semibold text-slate-400 uppercase tracking-[.04em]">Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="a in filteredAudit" :key="a.t + a.obj">
                                    <tr class="border-b border-slate-100 dark:border-slate-700">
                                        <td class="px-5.5 py-2.5">
                                            <div class="flex items-center gap-2.25">
                                                <span class="w-6 h-6 rounded-[7px] flex items-center justify-center flex-none" :style="'background:' + a.tint">
                                                    <iconify-icon :icon="a.icon" width="12" :style="'color:' + a.fg"></iconify-icon>
                                                </span>
                                                <span class="font-semibold text-slate-900 dark:text-white" x-text="a.act"></span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2.5 text-slate-600 dark:text-slate-300" x-text="a.obj"></td>
                                        <td class="px-3 py-2.5">
                                            <div class="text-slate-700 dark:text-slate-200 font-medium" x-text="a.who"></div>
                                            <span class="text-[10.5px] text-slate-400" x-text="a.role"></span>
                                        </td>
                                        <td class="px-5.5 py-2.5 text-right text-slate-400 whitespace-nowrap" x-text="a.t"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- SCHOOL CONFIGURATION --}}
                <div x-show="screen === 'config'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                    <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                        <div class="flex items-center gap-2.5 mb-4">
                            <iconify-icon icon="solar:buildings-2-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                            <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">School profile</h3>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            @foreach ($profileFields as $f)
                                <div class="{{ $f['span'] === 'full' ? 'col-span-2' : 'col-span-1' }}">
                                    <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.25">{{ $f['label'] }}</label>
                                    <input value="{{ $f['value'] }}" class="w-full h-9 border border-slate-200 dark:border-slate-600 rounded-lg px-2.75 text-[12.5px] text-slate-800 dark:text-slate-100 bg-slate-50 dark:bg-slate-900 outline-none">
                                </div>
                            @endforeach
                        </div>
                        <div class="flex justify-end gap-2 mt-4">
                            <button class="h-8.5 px-3.25 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-xs font-semibold text-slate-500 cursor-pointer">Discard</button>
                            <button class="h-8.5 px-3.25 rounded-lg border border-mmsc-blue bg-mmsc-blue text-white text-xs font-semibold cursor-pointer">Save profile</button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-4">
                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center justify-between gap-3 mb-3.5">
                                <div class="flex items-center gap-2.5">
                                    <iconify-icon icon="solar:layers-minimalistic-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Levels offered</h3>
                                </div>
                                <span class="text-[11px] text-slate-400" x-text="levelsOnLabel"></span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($levelLabels as $l)
                                    <button
                                        @click="toggleLevel('{{ $l }}')"
                                        :class="levelsOff.includes('{{ $l }}') ? 'border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-400' : 'border-blue-200 dark:border-sky-700 bg-blue-50 dark:bg-sky-900/30 text-mmsc-blue dark:text-sky-300'"
                                        class="h-8 px-3.25 rounded-full border text-[11.5px] font-semibold cursor-pointer flex items-center gap-1.5"
                                    >
                                        <iconify-icon :icon="levelsOff.includes('{{ $l }}') ? 'solar:close-circle-linear' : 'solar:check-circle-bold'" width="13"></iconify-icon>{{ $l }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center justify-between gap-3 mb-3.5">
                                <div class="flex items-center gap-2.5">
                                    <iconify-icon icon="solar:widget-4-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Tracks &amp; strands offered</h3>
                                </div>
                                <button class="h-7.5 px-2.75 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[11.5px] font-semibold text-mmsc-blue cursor-pointer">Add track</button>
                            </div>
                            <div class="text-[11.5px] text-slate-400 leading-relaxed mb-3">Opening or retiring a track is a school policy decision — the Registrar can view it but cannot change it.</div>
                            <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-xs">
                                <thead>
                                    <tr class="bg-slate-50 dark:bg-slate-900/40">
                                        <th class="text-left px-3 py-2.25 text-[10px] font-bold tracking-[.06em] text-slate-400 uppercase">Levels</th>
                                        <th class="text-left px-2.5 py-2.25 text-[10px] font-bold tracking-[.06em] text-slate-400 uppercase">Track</th>
                                        <th class="text-left px-2.5 py-2.25 text-[10px] font-bold tracking-[.06em] text-slate-400 uppercase">Strands</th>
                                        <th class="text-right px-3 py-2.25 text-[10px] font-bold tracking-[.06em] text-slate-400 uppercase">Default cap</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($strandRows as $r)
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-3 py-2.75 font-semibold text-slate-900 dark:text-white">{{ $r['level'] }}</td>
                                            <td class="px-2.5 py-2.75 text-slate-500 dark:text-slate-400">{{ $r['track'] }}</td>
                                            <td class="px-2.5 py-2.75 text-slate-500 dark:text-slate-400">{{ $r['strands'] }}</td>
                                            <td class="px-3 py-2.75 text-right font-semibold text-slate-900 dark:text-white">{{ $r['cap'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            </div>
                        </div>

                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center justify-between gap-3 mb-3.5">
                                <div class="flex items-center gap-2.5">
                                    <iconify-icon icon="solar:home-2-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Departments &amp; sign-off owners</h3>
                                </div>
                                <button @click="openDeptModal()" class="h-7.5 px-2.75 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[11.5px] font-semibold text-mmsc-blue cursor-pointer">Add</button>
                            </div>
                            <div class="flex flex-col gap-2">
                                <template x-for="d in departments" :key="d.label">
                                    <div class="flex items-center gap-2.75 py-2.5 px-3 border border-slate-100 dark:border-slate-700 rounded-[10px]">
                                        <iconify-icon :icon="d.icon" width="16" class="text-mmsc-blue flex-none"></iconify-icon>
                                        <span class="flex-1 min-w-0 text-[12.5px] font-medium text-slate-700 dark:text-slate-300" x-text="d.label"></span>
                                        <span class="text-[11.5px] text-slate-500 dark:text-slate-400" x-text="d.owner"></span>
                                        <iconify-icon icon="solar:pen-linear" width="14" class="text-slate-400 flex-none"></iconify-icon>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="border border-blue-100 dark:border-sky-800 bg-blue-50 dark:bg-sky-900/20 rounded-xl p-5">
                            <div class="flex items-center gap-2.5 mb-3.5">
                                <iconify-icon icon="solar:refresh-square-bold" width="18" class="text-mmsc-blue"></iconify-icon>
                                <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Rollover Governance</h3>
                            </div>
                            <div class="text-[11.5px] text-[#1e3a5f] dark:text-sky-200 leading-relaxed mb-3.5">Admin authorizes the year-end transition window; the Registrar runs the step-by-step rollover itself.</div>
                            <div class="flex flex-col gap-3">
                                @foreach ($rolloverPoliciesMeta as $p)
                                    <div class="flex items-center gap-3">
                                        <div class="flex-1 min-w-0">
                                            <div class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ $p['label'] }}</div>
                                            <div class="text-[10.5px] text-[#5b7ba3] dark:text-sky-300/80 mt-0.5">{{ $p['sub'] }}</div>
                                        </div>
                                        <button @click="toggleRolloverPolicy('{{ $p['key'] }}')" class="w-10.5 h-6 rounded-full border-none cursor-pointer p-0.75 flex-none flex" :class="rolloverPolicy.{{ $p['key'] }} ? 'justify-end bg-emerald-600' : 'justify-start bg-slate-300'">
                                            <span class="w-4.5 h-4.5 rounded-full bg-white block"></span>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                            <button @click="launchRollover()" class="mt-3.75 h-9 w-full rounded-lg border border-mmsc-blue bg-mmsc-blue text-white text-xs font-semibold cursor-pointer flex items-center justify-center gap-1.75">
                                <iconify-icon icon="solar:lock-keyhole-unlocked-bold" width="15"></iconify-icon>Authorize S.Y. 2027–2028 rollover window
                            </button>

                            <div x-show="rolloverBatchActive" x-cloak class="mt-3.5 border border-orange-200 bg-orange-50 dark:bg-orange-900/20 dark:border-orange-800 rounded-[10px] p-3.5">
                                <div class="text-xs font-semibold text-slate-900 dark:text-white">445 candidate records awaiting confirmation</div>
                                <div class="text-[10.5px] text-[#9a6b3f] dark:text-orange-200 mt-1 leading-relaxed">Registrar can cancel this batch directly within the 72-hour window, pre-payment. Admin steps in only if that window has closed or the Registrar is unavailable.</div>
                                <button @click="openAdminCancelBatch()" class="mt-2.75 h-8 w-full rounded-lg border border-red-600 bg-white text-red-600 text-[11.5px] font-bold cursor-pointer">Cancel candidate batch</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- FINANCE & FEES --}}
                <div x-show="screen === 'finance'" x-cloak class="flex flex-col gap-4">
                    <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl shadow-sm overflow-hidden">
                        <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Cashier collection reports</div>
                            <div class="text-[11.5px] text-slate-400 mt-0.5">Daily cash drawer closings submitted by the Cashier</div>
                        </div>
                        <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-[12.5px]">
                            <thead>
                                <tr class="bg-slate-50 dark:bg-slate-900/40">
                                    <th class="text-left px-5 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">Date</th>
                                    <th class="text-left px-3 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">Cashier</th>
                                    <th class="text-left px-3 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">Opening float</th>
                                    <th class="text-left px-3 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">Collected</th>
                                    <th class="text-left px-3 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">Closing total</th>
                                    <th class="text-right px-5 py-2.75 text-[10px] font-bold tracking-[.07em] text-slate-400 uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($collections as $c)
                                    <tr class="border-t border-slate-100 dark:border-slate-700">
                                        <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white">{{ $c['date'] }}</td>
                                        <td class="px-3 py-3 text-slate-500 dark:text-slate-400">{{ $c['cashier'] }}</td>
                                        <td class="px-3 py-3 text-slate-500 dark:text-slate-400">{{ $c['opening'] }}</td>
                                        <td class="px-3 py-3 text-slate-500 dark:text-slate-400">{{ $c['collected'] }}</td>
                                        <td class="px-3 py-3 font-semibold text-slate-900 dark:text-white">{{ $c['closing'] }}</td>
                                        <td class="px-5 py-3 text-right">
                                            <span class="px-2.25 py-0.75 rounded-full text-[10.5px] font-bold {{ $c['status'] === 'Verified' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700' }}">{{ $c['status'] }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl p-5 shadow-sm">
                            <div class="flex items-center justify-between gap-3 mb-3.5">
                                <div class="flex items-center gap-2.5">
                                    <iconify-icon icon="solar:tag-price-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <h3 class="text-[13.5px] font-semibold text-slate-900 dark:text-white m-0">Fee structure</h3>
                                </div>
                                <button class="h-7.5 px-2.75 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[11.5px] font-semibold text-mmsc-blue cursor-pointer">Add fee</button>
                            </div>
                            <div class="flex flex-col gap-2">
                                @foreach ($fees as $f)
                                    <div class="flex items-center gap-2.75 py-2.5 px-3 border border-slate-100 dark:border-slate-700 rounded-[10px]">
                                        <span class="flex-1 min-w-0 text-[12.5px] font-medium text-slate-700 dark:text-slate-300">{{ $f['label'] }}</span>
                                        <span class="text-xs font-bold text-slate-900 dark:text-white">{{ $f['amount'] }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold {{ $f['kind'] === 'Discount' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-mmsc-blue' }}">{{ $f['kind'] }}</span>
                                        <iconify-icon icon="solar:pen-linear" width="14" class="text-slate-400 flex-none"></iconify-icon>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl shadow-sm overflow-hidden">
                            <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Refunds &amp; billing adjustments</div>
                                <div class="text-[11.5px] text-slate-400 mt-0.5">Voids, refunds, and late adjustments awaiting sign-off</div>
                            </div>
                            <div class="p-4 px-5 flex flex-col gap-2.75">
                                <template x-for="r in refundsVisible" :key="r.id">
                                    <div class="border border-slate-200 dark:border-slate-600 rounded-[11px] p-3.5 px-4">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="text-[13px] font-semibold text-slate-900 dark:text-white" x-text="r.student"></span>
                                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-amber-100 text-amber-700" x-text="r.kind"></span>
                                            <span class="text-[12.5px] font-bold text-slate-900 dark:text-white ml-auto" x-text="r.amount"></span>
                                        </div>
                                        <div class="text-[11.5px] text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed" x-text="r.reason"></div>
                                        <div class="text-[11px] text-slate-400 mt-1.25"><span x-text="r.by"></span><span> · </span><span x-text="r.when"></span></div>
                                        <div class="flex gap-1.75 mt-2.75">
                                            <button @click="denyRefund(r)" class="h-7.5 px-2.75 rounded-lg border border-red-200 bg-white text-red-600 text-[11px] font-semibold cursor-pointer">Deny</button>
                                            <button @click="approveRefund(r)" class="h-7.5 px-2.75 rounded-lg border border-emerald-600 bg-emerald-600 text-white text-[11px] font-semibold cursor-pointer">Approve</button>
                                        </div>
                                    </div>
                                </template>
                                <div x-show="refundsVisible.length === 0" class="border border-dashed border-slate-200 dark:border-slate-600 rounded-[11px] p-7 text-center">
                                    <div class="text-[12.5px] text-slate-400">No pending billing adjustments</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- APPROVALS & OVERRIDES --}}
                <div x-show="screen === 'approvals'" x-cloak class="flex flex-col gap-4">
                    <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl shadow-sm overflow-hidden">
                        <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Grade change / Form 137 overrides</div>
                            <div class="text-[11.5px] text-slate-400 mt-0.5">Teachers cannot edit grades after the window closes — only Admin can authorize a correction</div>
                        </div>
                        <div class="p-4 px-5 flex flex-col gap-2.75">
                            <template x-for="o in overridesVisible" :key="o.id">
                                <div class="border border-slate-200 dark:border-slate-600 rounded-[11px] p-3.5 px-4 flex items-center gap-4">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2.25 flex-wrap">
                                            <span class="text-[13px] font-semibold text-slate-900 dark:text-white" x-text="o.student"></span>
                                            <span class="text-xs text-slate-400"><span>by </span><span x-text="o.teacher"></span></span>
                                        </div>
                                        <div class="text-[11.5px] text-slate-500 dark:text-slate-400 mt-1.25 leading-relaxed" x-text="o.reason"></div>
                                        <div class="text-[11px] text-slate-400 mt-1.25" x-text="o.when"></div>
                                    </div>
                                    <div class="flex items-center gap-2 flex-none">
                                        <span class="text-sm font-bold text-red-700" x-text="o.from"></span>
                                        <iconify-icon icon="solar:arrow-right-linear" width="14" class="text-slate-400"></iconify-icon>
                                        <span class="text-sm font-bold text-emerald-700" x-text="o.to"></span>
                                    </div>
                                    <div class="flex gap-1.75 flex-none">
                                        <button @click="denyOverride(o)" class="h-8 px-3 rounded-lg border border-red-200 bg-white text-red-600 text-[11.5px] font-semibold cursor-pointer">Deny</button>
                                        <button @click="approveOverride(o)" class="h-8 px-3 rounded-lg border border-emerald-600 bg-emerald-600 text-white text-[11.5px] font-semibold cursor-pointer">Approve</button>
                                    </div>
                                </div>
                            </template>
                            <div x-show="overridesVisible.length === 0" class="border border-dashed border-slate-200 dark:border-slate-600 rounded-[11px] p-7 text-center">
                                <div class="text-[12.5px] text-slate-400">No grade override requests</div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl shadow-sm overflow-hidden">
                            <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Special enrollment approvals</div>
                                <div class="text-[11.5px] text-slate-400 mt-0.5">Manually clear a document or payment hold for a special case</div>
                            </div>
                            <div class="p-4 px-5 flex flex-col gap-2.75">
                                <template x-for="e in enrollApprovalsVisible" :key="e.id">
                                    <div class="border border-slate-200 dark:border-slate-600 rounded-[11px] p-3.5 px-4">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="text-[13px] font-semibold text-slate-900 dark:text-white" x-text="e.student"></span>
                                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-red-100 text-red-700" x-text="e.hold"></span>
                                        </div>
                                        <div class="text-[11.5px] text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed" x-text="e.reason"></div>
                                        <div class="text-[11px] text-slate-400 mt-1.25"><span x-text="e.by"></span><span> · </span><span x-text="e.when"></span></div>
                                        <div class="flex gap-1.75 mt-2.75">
                                            <button @click="denyEnroll(e)" class="h-7.5 px-2.75 rounded-lg border border-red-200 bg-white text-red-600 text-[11px] font-semibold cursor-pointer">Deny</button>
                                            <button @click="approveEnroll(e)" class="h-7.5 px-2.75 rounded-lg border border-emerald-600 bg-emerald-600 text-white text-[11px] font-semibold cursor-pointer">Approve override</button>
                                        </div>
                                    </div>
                                </template>
                                <div x-show="enrollApprovalsVisible.length === 0" class="border border-dashed border-slate-200 dark:border-slate-600 rounded-[11px] p-7 text-center">
                                    <div class="text-[12.5px] text-slate-400">No pending enrollment approvals</div>
                                </div>
                            </div>
                        </div>

                        <div class="border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 rounded-xl shadow-sm overflow-hidden">
                            <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Clearance override</div>
                                <div class="text-[11.5px] text-slate-400 mt-0.5">Force-clear a student holding an unresolved department sign-off</div>
                            </div>
                            <div class="p-4 px-5 flex flex-col gap-2.75">
                                <template x-for="d in deptHoldsVisible" :key="d.student">
                                    <div class="flex items-center gap-3 py-3 px-3.25 border border-slate-200 dark:border-slate-600 rounded-[10px]">
                                        <div class="flex-1 min-w-0">
                                            <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="d.student"></div>
                                            <div class="text-[11px] text-slate-400 mt-0.5"><span x-text="d.dept"></span><span> — </span><span x-text="d.note"></span></div>
                                        </div>
                                        <button @click="clearDeptHold(d)" class="h-7.75 px-2.75 rounded-lg border border-mmsc-blue bg-white text-mmsc-blue text-[11.5px] font-semibold cursor-pointer flex-none">Force clear</button>
                                    </div>
                                </template>
                                <div x-show="deptHoldsVisible.length === 0" class="border border-dashed border-slate-200 dark:border-slate-600 rounded-[11px] p-7 text-center">
                                    <div class="text-[12.5px] text-slate-400">No unresolved clearance holds</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>

        {{-- NEW ACCOUNT MODAL --}}
        <div x-show="newUserOpen" x-cloak @click="closeNewUser()" class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-[80] p-6">
            <div @click.stop class="bg-white dark:bg-slate-800 rounded-2xl w-[560px] max-w-full overflow-hidden shadow-[0_24px_60px_-12px_rgba(0,0,0,.4)]">

                <div x-show="newSuccess" x-cloak>
                    <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-full bg-emerald-100 flex items-center justify-center flex-none">
                                <iconify-icon icon="solar:check-circle-bold" width="18" class="text-emerald-600"></iconify-icon>
                            </span>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">Account created</div>
                        </div>
                        <button @click="closeNewUser()" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-500 cursor-pointer flex items-center justify-center flex-none">
                            <iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon>
                        </button>
                    </div>
                    <div class="p-5.5 px-6 flex flex-col gap-4">
                        <div class="text-[12.5px] text-slate-600 dark:text-slate-300 leading-relaxed"><span x-text="newName"></span><span>'s account is set to </span><b>Pending Activation</b><span> until they sign in with the temporary password below.</span></div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.5">Temporary password</label>
                            <div class="flex gap-2">
                                <div class="flex-1 h-10 border border-slate-200 dark:border-slate-600 rounded-lg bg-slate-50 dark:bg-slate-900 flex items-center px-3 text-sm font-bold tracking-wide text-slate-900 dark:text-white font-mono" x-text="newTempPass"></div>
                                <button @click="copyTempPass()" class="h-10 px-3.5 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[12.5px] font-semibold text-mmsc-blue cursor-pointer flex items-center gap-1.5 flex-none">
                                    <iconify-icon icon="solar:copy-linear" width="15"></iconify-icon>Copy
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="p-3.5 px-5 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.25">
                        <button @click="closeNewUser()" class="h-9 px-3.5 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[12.5px] font-semibold text-slate-500 cursor-pointer">Close</button>
                        <button @click="sendInvitation()" class="h-9 px-3.5 rounded-lg border border-mmsc-blue bg-mmsc-blue text-white text-[12.5px] font-semibold cursor-pointer flex items-center gap-1.75">
                            <iconify-icon icon="solar:letter-bold" width="15"></iconify-icon>Send invitation
                        </button>
                    </div>
                </div>

                <div x-show="!newSuccess">
                    <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                        <div>
                            <div class="text-sm font-bold text-slate-900 dark:text-white">Create a staff account</div>
                            <div class="text-[11.5px] text-slate-400 mt-0.5">A temporary password is issued; the user sets their own on first sign-in. Parent accounts are created automatically once a student is successfully enrolled.</div>
                        </div>
                        <button @click="closeNewUser()" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-500 cursor-pointer flex items-center justify-center flex-none">
                            <iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon>
                        </button>
                    </div>
                    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.25">Full name</label>
                            <input x-model="newName" placeholder="Juan M. Santos" class="w-full h-9 border border-slate-200 dark:border-slate-600 rounded-lg px-2.75 text-[12.5px] bg-slate-50 dark:bg-slate-900 dark:text-slate-100 outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.25">Login email</label>
                            <input x-model="newEmail" placeholder="name@mmsc.edu.ph or personal email" class="w-full h-9 border border-slate-200 dark:border-slate-600 rounded-lg px-2.75 text-[12.5px] bg-slate-50 dark:bg-slate-900 dark:text-slate-100 outline-none">
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.25">Role</label>
                            <select x-model="newRole" @change="onNewRoleChange()" class="w-full h-9 border border-slate-200 dark:border-slate-600 rounded-lg px-2.25 text-[12.5px] bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-200 cursor-pointer">
                                @foreach ($newRoleOptions as $o)
                                    <option value="{{ $o }}">{{ $o }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.25">Assignment</label>
                            <select x-model="newAssignment" class="w-full h-9 border border-slate-200 dark:border-slate-600 rounded-lg px-2.25 text-[12.5px] bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-200 cursor-pointer">
                                <template x-for="opt in newAssignmentOptions" :key="opt">
                                    <option :value="opt" x-text="opt"></option>
                                </template>
                            </select>
                        </div>
                        <div x-show="newError" x-cloak class="col-span-2 border border-red-200 bg-red-50 rounded-[10px] p-3 px-3.5 text-[12px] font-medium text-red-700" x-text="newError"></div>
                        <div class="col-span-2 border border-blue-100 dark:border-sky-800 bg-blue-50 dark:bg-sky-900/20 rounded-[10px] p-3.25 px-3.5 flex gap-2.75">
                            <iconify-icon icon="solar:info-circle-bold" width="17" class="text-mmsc-blue flex-none"></iconify-icon>
                            <div class="text-[11.5px] text-[#1e3a5f] dark:text-sky-200 leading-relaxed">The role decides what this account can reach. Registrar and Admin roles require two-factor authentication before their first sign-in is allowed.</div>
                        </div>
                    </div>
                    <div class="p-3.5 px-5 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.25">
                        <button @click="closeNewUser()" class="h-9 px-3.5 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[12.5px] font-semibold text-slate-500 cursor-pointer">Cancel</button>
                        <button @click="createAccount()" :disabled="!newCanCreate" :class="newCanCreate ? 'opacity-100' : 'opacity-50'" class="h-9 px-3.5 rounded-lg border border-mmsc-blue bg-mmsc-blue text-white text-[12.5px] font-semibold cursor-pointer flex items-center gap-1.75">
                            <iconify-icon icon="solar:user-plus-bold" width="15"></iconify-icon>Create account
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- MANAGE MEMBERS MODAL --}}
        <div x-show="manageRole !== null" x-cloak @click="manageRole = null" class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-[80] p-6">
            <div @click.stop class="bg-white dark:bg-slate-800 rounded-2xl w-[520px] max-w-full max-h-[80vh] flex flex-col overflow-hidden shadow-[0_24px_60px_-12px_rgba(0,0,0,.4)]">
                <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div class="text-sm font-bold text-slate-900 dark:text-white" x-text="manageTitleFor(manageRole)"></div>
                    <button @click="manageRole = null" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-500 cursor-pointer flex items-center justify-center flex-none">
                        <iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon>
                    </button>
                </div>
                <div class="p-2 px-3 overflow-y-auto">
                    <template x-if="manageRole && manageMembers(manageRole).length === 0">
                        <div class="p-6 text-center text-[12.5px] text-slate-400">No accounts assigned to this role yet.</div>
                    </template>
                    <template x-for="m in (manageRole ? manageMembers(manageRole) : [])" :key="m.email">
                        <div class="flex items-center justify-between gap-3 py-2.75 px-2 border-b border-slate-100 dark:border-slate-700">
                            <div class="min-w-0">
                                <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="m.name"></div>
                                <div class="text-[11px] text-slate-400 mt-0.5"><span x-text="m.email"></span><span> · </span><span x-text="m.assignment"></span></div>
                            </div>
                            <span class="text-[10.5px] font-bold px-2.25 py-0.75 rounded-full flex-none" :style="'background:' + m.badgeBg + ';color:' + m.badgeFg" x-text="m.status"></span>
                        </div>
                    </template>
                </div>
                <div class="p-3.5 px-5 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.25">
                    <button @click="manageRole = null" class="h-9 px-3.5 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[12.5px] font-semibold text-slate-500 cursor-pointer">Close</button>
                    <button @click="openNewUser()" class="h-9 px-3.5 rounded-lg border border-mmsc-blue bg-mmsc-blue text-white text-[12.5px] font-semibold cursor-pointer flex items-center gap-1.75">
                        <iconify-icon icon="solar:user-plus-bold" width="15"></iconify-icon>Add member
                    </button>
                </div>
            </div>
        </div>

        {{-- ADMIN CANCEL BATCH MODAL --}}
        <div x-show="adminCancelBatchOpen" x-cloak @click="closeAdminCancelBatch()" class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-[80] p-6">
            <div @click.stop class="bg-white dark:bg-slate-800 rounded-2xl w-[460px] max-w-full overflow-hidden shadow-[0_24px_60px_-12px_rgba(0,0,0,.4)]">
                <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700">
                    <div class="text-sm font-bold text-slate-900 dark:text-white">Cancel candidate batch?</div>
                    <div class="text-[11.5px] text-slate-400 mt-0.5">S.Y. 2027–2028 · 445 candidate records</div>
                </div>
                <div class="p-4.5 px-5 text-[12.5px] text-slate-600 dark:text-slate-300 leading-relaxed">This deletes all candidate records from the rollover and reopens S.Y. 2026–2027 for edits. This is the same standard cancel the Registrar can run; use it only if they are unavailable and the 72-hour, pre-payment window is still open.</div>
                <div class="p-3.5 px-5 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.25">
                    <button @click="closeAdminCancelBatch()" class="h-9 px-3.5 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[12.5px] font-semibold text-slate-500 cursor-pointer">Keep batch</button>
                    <button @click="confirmAdminCancelBatch()" class="h-9 px-3.5 rounded-lg border-none bg-red-600 text-white text-[12.5px] font-bold cursor-pointer">Cancel batch</button>
                </div>
            </div>
        </div>

        {{-- ADD DEPARTMENT MODAL --}}
        <div x-show="deptModalOpen" x-cloak @click="closeDeptModal()" class="fixed inset-0 bg-slate-900/50 flex items-center justify-center z-[80] p-6">
            <div @click.stop class="bg-white dark:bg-slate-800 rounded-2xl w-[440px] max-w-full overflow-hidden shadow-[0_24px_60px_-12px_rgba(0,0,0,.4)]">
                <div class="p-4 px-5 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                    <div>
                        <div class="text-sm font-bold text-slate-900 dark:text-white">Add department</div>
                        <div class="text-[11.5px] text-slate-400 mt-0.5">Adds a new clearance sign-off owner</div>
                    </div>
                    <button @click="closeDeptModal()" class="w-7 h-7 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-500 cursor-pointer flex items-center justify-center flex-none">
                        <iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon>
                    </button>
                </div>
                <div class="p-5 flex flex-col gap-3.5">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.25">Department name</label>
                        <input x-model="deptName" placeholder="e.g. Clinic / School Nurse" class="w-full h-9 border border-slate-200 dark:border-slate-600 rounded-lg px-2.75 text-[12.5px] bg-slate-50 dark:bg-slate-900 dark:text-slate-100 outline-none">
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 dark:text-slate-400 mb-1.25">Sign-off owner</label>
                        <input x-model="deptOwner" placeholder="Staff name" class="w-full h-9 border border-slate-200 dark:border-slate-600 rounded-lg px-2.75 text-[12.5px] bg-slate-50 dark:bg-slate-900 dark:text-slate-100 outline-none">
                    </div>
                </div>
                <div class="p-3.5 px-5 border-t border-slate-100 dark:border-slate-700 flex justify-end gap-2.25">
                    <button @click="closeDeptModal()" class="h-9 px-3.5 rounded-lg border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-700 text-[12.5px] font-semibold text-slate-500 cursor-pointer">Cancel</button>
                    <button @click="addDept()" :disabled="!deptCanAdd" :class="deptCanAdd ? 'opacity-100' : 'opacity-50'" class="h-9 px-3.5 rounded-lg border border-mmsc-blue bg-mmsc-blue text-white text-[12.5px] font-semibold cursor-pointer flex items-center gap-1.75">
                        <iconify-icon icon="solar:add-circle-bold" width="15"></iconify-icon>Add department
                    </button>
                </div>
            </div>
        </div>

        {{-- TOAST --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 -translate-x-1/2 bg-slate-900 text-white px-4.5 py-3 rounded-[10px] text-[12.5px] font-medium flex items-center gap-2.25 shadow-[0_18px_40px_-12px_rgba(0,0,0,.5)] z-[90]">
            <iconify-icon icon="solar:check-circle-bold" width="16" class="text-emerald-400"></iconify-icon><span x-text="toast"></span>
        </div>

    </div>
</x-layout>
