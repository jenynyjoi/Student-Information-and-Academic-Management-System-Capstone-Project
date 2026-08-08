@php
$navGroups = [
    ['title' => 'Advisory', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:chart-square-bold', 'label' => 'Dashboard', 'count' => null],
        ['tab' => 'roster', 'icon' => 'solar:users-group-rounded-bold', 'label' => 'Master List (SF1)', 'count' => null],
    ]],
    ['title' => 'End of year', 'items' => [
        ['tab' => 'eosy', 'icon' => 'solar:diploma-verified-bold', 'label' => 'Promotion (SF5)', 'count' => null],
    ]],
    ['title' => 'Sign-off', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:clipboard-check-bold', 'label' => 'Clearance Tasks', 'count' => null],
        ['tab' => 'transferee', 'icon' => 'solar:document-add-bold', 'label' => 'Transferee Check', 'count' => null],
    ]],
];
@endphp
<x-layout title="Class Adviser — myMMSC" body-class="font-poppins">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
        <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
    </x-slot:head>

    <script>
        function adviserPortalData() {
            const SECTIONS = [
                { id: 'stemA', name: 'Grade 11 – STEM A', level: 'Grade 11', strand: 'STEM', room: 'Rm 304', schedule: 'M–F · 7:30 AM homeroom' },
                { id: 'stemB', name: 'Grade 12 – STEM B', level: 'Grade 12', strand: 'STEM', room: 'Rm 401', schedule: 'M–F · 7:30 AM homeroom' },
            ];

            const ROSTER = [
                { sec: 'stemA', lrn: '107338291044', sno: '21-04458', name: 'Precious Anne R. Lim', sex: 'Female', type: 'Continuing', status: 'Enrolled', guardian: 'Cecilia Ramos Lim (Mother)', contact: '0918 442 3390', prev: 'MMSC Junior High', birth: 'Mar 14, 2009', address: 'Brgy. San Gabriel, GMA, Cavite', emergency: 'Roberto R. Lim · 0917 220 5561' },
                { sec: 'stemA', lrn: '136271090845', sno: '22-01193', name: 'Kyla Marie D. Santos', sex: 'Female', type: 'Transferee', status: 'Temporarily Enrolled', guardian: 'Marilou D. Santos (Mother)', contact: '0927 118 7742', prev: 'St. Jude Academy, Imus', birth: 'Jul 02, 2009', address: 'Brgy. Poblacion, Dasmariñas', emergency: 'Ariel S. Santos · 0916 330 1178' },
                { sec: 'stemA', lrn: '118402337761', sno: '21-03007', name: 'Andrei Luis M. Bautista', sex: 'Male', type: 'Continuing', status: 'Enrolled', guardian: 'Grace M. Bautista (Mother)', contact: '0995 774 2201', prev: 'MMSC Junior High', birth: 'Nov 21, 2008', address: 'Brgy. Langkaan II, Dasmariñas', emergency: 'Noel P. Bautista · 0917 884 2210' },
                { sec: 'stemA', lrn: '129553108874', sno: '21-02214', name: 'Joaquin R. Villamor', sex: 'Male', type: 'Continuing', status: 'Withdrawal Pending Clearance', guardian: 'Teresa R. Villamor (Mother)', contact: '0917 663 5540', prev: 'MMSC Junior High', birth: 'Feb 08, 2009', address: 'Brgy. Salawag, Dasmariñas', emergency: 'Rey L. Villamor · 0918 220 7761' },
                { sec: 'stemA', lrn: '144098220317', sno: '22-00871', name: 'Miguel Antonio C. Perez', sex: 'Male', type: 'Transferee', status: 'Temporarily Enrolled', guardian: 'Lorna C. Perez (Mother)', contact: '0908 551 2093', prev: 'Divine Word College, Bacoor', birth: 'Sep 30, 2008', address: 'Brgy. Burol Main, Dasmariñas', emergency: 'Alfredo D. Perez · 0927 442 9910' },
                { sec: 'stemB', lrn: '151220884430', sno: '21-01650', name: 'Bianca Therese L. Gonzales', sex: 'Female', type: 'Continuing', status: 'Enrolled', guardian: 'Marissa L. Gonzales (Mother)', contact: '0939 220 4471', prev: 'MMSC Junior High', birth: 'Apr 17, 2009', address: 'Brgy. Paliparan III, Dasmariñas', emergency: 'Edwin T. Gonzales · 0917 553 8802' },
                { sec: 'stemB', lrn: '163377220145', sno: '21-02998', name: 'Daniel Josef P. Cruz', sex: 'Male', type: 'Continuing', status: 'Withdrawal Pending Clearance', guardian: 'Anna P. Cruz (Mother)', contact: '0926 771 3308', prev: 'MMSC Junior High', birth: 'Jun 05, 2009', address: 'Brgy. Sabang, Dasmariñas', emergency: 'Jose M. Cruz · 0918 664 2237' },
                { sec: 'stemB', lrn: '175002991183', sno: '21-01402', name: 'Althea Marie R. Domingo', sex: 'Female', type: 'Continuing', status: 'Enrolled', guardian: 'Rosalie R. Domingo (Mother)', contact: '0947 118 2260', prev: 'MMSC Junior High', birth: 'Dec 12, 2008', address: 'Brgy. Zone IV, GMA, Cavite', emergency: 'Manuel A. Domingo · 0908 337 5519' },
                { sec: 'stemB', lrn: '188443027790', sno: '21-00775', name: 'Gabriel Luis A. Reyes', sex: 'Male', type: 'Continuing', status: 'Transferred Out', guardian: 'Elena A. Reyes (Mother)', contact: '0917 002 4418', prev: 'MMSC Junior High', birth: 'Jan 29, 2009', address: 'Brgy. Fatima III, Dasmariñas', emergency: 'Ramon B. Reyes · 0926 118 7730' },
                { sec: 'stemB', lrn: '190228114466', sno: '22-01340', name: 'Sofia Elena V. Marquez', sex: 'Female', type: 'Transferee', status: 'Temporarily Enrolled', guardian: 'Karla V. Marquez (Mother)', contact: '0916 774 3302', prev: 'Sacred Heart Academy, Silang', birth: 'Aug 23, 2009', address: 'Brgy. San Agustin, Dasmariñas', emergency: 'Dennis O. Marquez · 0939 220 8814' },
            ];

            const CHIP = {
                'Enrolled': ['#dcfce7', '#15803d'],
                'Temporarily Enrolled': ['#fef3c7', '#a16207'],
                'Withdrawal Pending Clearance': ['#ffedd5', '#c2410c'],
                'Withdrawn': ['#e2e8f0', '#475569'],
                'Transferred Out': ['#e2e8f0', '#475569'],
            };

            const ACTIONS = ['Promoted', 'Conditionally Promoted', 'Retained'];
            const HONORS = ['None', 'With Honors (90–94)', 'With High Honors (95–97)', 'With Highest Honors (98–100)'];

            const CLR_ITEMS = [
                { key: 'property', label: 'Class Adviser / Classroom Clearance', sub: 'Textbooks, class property, and adviser requirements surrendered' },
                { key: 'sf9', label: 'Hard-copy Form 138 (SF9) verified', sub: 'Report card up to the last quarter attended sighted and endorsed' },
            ];

            const TASKS = [
                { lrn: '163377220145', reason: 'Family relocation', date: 'Aug 11, 2026' },
                { lrn: '188443027790', reason: 'Transfer to another school', date: 'Aug 06, 2026' },
                { lrn: '129553108874', reason: 'Transfer to another school', date: 'Aug 14, 2026' },
            ];

            return {
                screen: 'dashboard', collapsed: true, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
                userMenuOpen: false, query: '', rosterFilter: 'Active', detailLrn: null, toast: '', toastTimer: null,
                secId: 'stemA', secMenuOpen: false,
                eosy: {}, eosyLrn: null,
                formAvg: '', formAction: 'Promoted', formHonor: 'None', formBack: '', formFile: '',
                clr: {}, cleared: {},
                sf9Status: {
                    '136271090845': { status: 'Absent / Not Presented' },
                    '144098220317': { status: 'Presented Original', date: 'Aug 7, 2026', by: 'Adviser L. Ramos' },
                    '190228114466': { status: 'Absent / Not Presented' },
                },
                orientDay: 'Day 1', orientDate: 'Aug 7, 2026',
                verifyOpen: false, verifyLrn: null, verifyChecks: { original: false, signed: false, eligible: false }, verifyNote: '',
                editReqOpen: false, editReqLrn: null, editReqField: 'Name', editReqValue: '', editReqNote: '',
                editReqFieldOptions: ['Name', 'Birth date', 'LRN', 'Sex', 'Guardian', 'Contact number', 'Address', 'Other'],
                prefs: { clearanceTask: true, newLearner: true, eosyReminder: false },
                rosterFilters: ['Active', 'Enrolled', 'Temporarily Enrolled', 'Departing', 'All'],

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

                find(lrn) { return ROSTER.find(r => r.lrn === lrn); },
                isGone(status) { return status === 'Withdrawn' || status === 'Transferred Out'; },
                ini(name) { const p = name.replace(/\./g, '').split(' ').filter(Boolean); return (p[0][0] + p[p.length - 1][0]).toUpperCase(); },
                chip(status) { const c = CHIP[status] || ['#f1f5f9', '#475569']; return { chipBg: c[0], chipFg: c[1] }; },

                get activeSection() { return SECTIONS.find(x => x.id === this.secId) || SECTIONS[0]; },
                get secRoster() { return ROSTER.filter(r => r.sec === this.secId); },
                get secTasks() { return TASKS.filter(k => { const r = this.find(k.lrn); return r && r.sec === this.secId; }); },
                get activeRoster() { return this.secRoster.filter(r => !this.isGone(r.status)); },
                get tempCount() { return this.secRoster.filter(r => r.status === 'Temporarily Enrolled').length; },
                get openTasks() { return this.secTasks.filter(k => !this.cleared[k.lrn]); },
                get loggedCount() { return this.activeRoster.filter(r => this.eosy[r.lrn]).length; },
                get eosyPct() { return this.activeRoster.length ? Math.round(this.loggedCount / this.activeRoster.length * 100) : 0; },

                get pageTitle() {
                    const map = { dashboard: 'Advisory Dashboard', roster: 'Advisory Master List', eosy: 'End-of-Year Promotion', clearance: 'Clearance Sign-Off', transferee: 'Transferee Verification', settings: 'My Profile' };
                    return map[this.screen] || map.dashboard;
                },
                get pageSubtitle() {
                    const map = {
                        dashboard: this.activeSection.name + ' · Ma. Lourdes T. Ramos',
                        roster: 'School Form 1 — live section list with learner status',
                        eosy: 'School Form 5 — general average, action taken, honors, and SF9',
                        clearance: 'Adviser and classroom property clearance for departing learners',
                        transferee: 'Confirm prior Form 138 / SF9 presented at class orientation',
                        settings: 'Adviser account details and notification preferences',
                    };
                    return map[this.screen] || map.dashboard;
                },

                toggleSecMenu() { this.secMenuOpen = !this.secMenuOpen; },
                get secOptions() {
                    return SECTIONS.map(x => {
                        const on = x.id === this.secId;
                        const rosterN = ROSTER.filter(r => r.sec === x.id && !this.isGone(r.status)).length;
                        return { id: x.id, name: x.name, meta: x.strand + ' · ' + x.room + ' · ' + rosterN + ' learners', on };
                    });
                },
                selectSection(id) { this.secId = id; this.secMenuOpen = false; this.detailLrn = null; this.eosyLrn = null; this.rosterFilter = 'Active'; },

                get myClasses() {
                    return SECTIONS.map(x => {
                        const rows = ROSTER.filter(r => r.sec === x.id);
                        const act = rows.filter(r => !this.isGone(r.status));
                        const logged = act.filter(r => this.eosy[r.lrn]).length;
                        const tasks = TASKS.filter(k => { const r = this.find(k.lrn); return r && r.sec === x.id && !this.cleared[k.lrn]; }).length;
                        const on = x.id === this.secId;
                        return {
                            id: x.id, name: x.name, meta: x.room + ' · ' + x.schedule,
                            learners: String(act.length), logged: logged + ' / ' + act.length,
                            tasks: String(tasks), taskFg: tasks ? '#c2410c' : '#94a3b8',
                            border: on ? '#0d4c8f' : '#e2e8f0', bg: on ? '#f8fbff' : '#fff',
                            tag: on ? 'VIEWING' : 'SWITCH', tagBg: on ? '#eff6ff' : '#f1f5f9', tagFg: on ? '#0d4c8f' : '#64748b',
                        };
                    });
                },
                pickClass(id) { this.secId = id; this.detailLrn = null; this.eosyLrn = null; this.rosterFilter = 'Active'; },

                get navGroupsCounts() {
                    return { roster: this.activeRoster.length, eosy: this.activeRoster.length - this.loggedCount, clearance: this.openTasks.length, transferee: this.tempCount };
                },

                get stats() {
                    return [
                        { label: 'Advisory learners', value: String(this.activeRoster.length), sub: this.activeSection.name, icon: 'solar:users-group-rounded-bold', tileBg: '#eff6ff', tileFg: '#0d4c8f' },
                        { label: 'Temporarily Enrolled', value: String(this.tempCount), sub: 'awaiting SF10 from prior school', icon: 'solar:lock-keyhole-minimalistic-bold', tileBg: '#fffbeb', tileFg: '#a16207' },
                        { label: 'Clearance tasks', value: String(this.openTasks.length), sub: 'routed by the Registrar', icon: 'solar:clipboard-check-bold', tileBg: '#fff7ed', tileFg: '#c2410c' },
                        { label: 'SF5 entries logged', value: this.loggedCount + ' / ' + this.activeRoster.length, sub: 'promotion status recorded', icon: 'solar:diploma-verified-bold', tileBg: '#f0fdf4', tileFg: '#15803d' },
                    ];
                },

                get clrQueueLabel() { return this.openTasks.length + ' awaiting your sign-off'; },
                get clrPreview() {
                    return this.secTasks.map(k => {
                        const r = this.find(k.lrn);
                        const done = !!this.cleared[k.lrn];
                        return { name: r.name, ini: this.ini(r.name), reason: k.reason, date: k.date, tag: done ? 'CLEARED' : 'PENDING', tagBg: done ? '#dcfce7' : '#fef3c7', tagFg: done ? '#15803d' : '#a16207' };
                    });
                },

                latestNotices: [
                    { tag: 'Clearance', tagBg: '#fff7ed', tagFg: '#c2410c', date: 'Aug 5, 2026', title: 'End-of-quarter clearance runs 03–07 August across seven offices.' },
                    { tag: 'Enrollment', tagBg: '#eff6ff', tagFg: '#0d4c8f', date: 'Aug 1, 2026', title: 'Re-enrollment for S.Y. 2027–2028 opens April 1 — advisers confirm sectioning by then.' },
                    { tag: 'Records', tagBg: '#f0fdf4', tagFg: '#15803d', date: 'Jul 28, 2026', title: 'SF5 promotion status for grading period 1 is due Aug 15.' },
                ],

                get eosySub() { return this.loggedCount + ' of ' + this.activeRoster.length + ' learners logged for S.Y. 2026–2027'; },
                get eosyDoneLabel() { return this.loggedCount + ' of ' + this.activeRoster.length + ' logged'; },
                get eosyBreakdown() {
                    const count = (a) => this.activeRoster.filter(r => this.eosy[r.lrn] && this.eosy[r.lrn].action === a).length;
                    return [
                        { label: 'Promoted', value: String(count('Promoted')), color: '#15803d' },
                        { label: 'Conditionally Promoted', value: String(count('Conditionally Promoted')), color: '#a16207' },
                        { label: 'Retained', value: String(count('Retained')), color: '#b91c1c' },
                        { label: 'Not yet logged', value: String(this.activeRoster.length - this.loggedCount), color: '#cbd5e1' },
                    ];
                },

                get rosterVisible() {
                    const q = (this.query || '').trim().toLowerCase();
                    const matches = (r) => !q || r.name.toLowerCase().includes(q) || r.lrn.includes(q);
                    return this.secRoster.filter(r => {
                        if (!matches(r)) return false;
                        const f = this.rosterFilter;
                        if (f === 'All') return true;
                        if (f === 'Active') return !this.isGone(r.status);
                        if (f === 'Departing') return r.status === 'Withdrawal Pending Clearance' || this.isGone(r.status);
                        return r.status === f;
                    });
                },
                get rosterCountLabel() { return this.rosterVisible.length + ' shown · ' + this.activeRoster.length + ' on the active roster'; },
                get rosterRows() {
                    return this.rosterVisible.map(r => ({
                        name: r.name, ini: this.ini(r.name), lrn: r.lrn, sex: r.sex,
                        type: this.isGone(r.status) ? r.type + ' · off the active roster' : r.type, status: r.status,
                        guardian: r.guardian, contact: r.contact, ...this.chip(r.status),
                        rowBg: this.isGone(r.status) ? '#f8fafc' : '#fff', nameFg: this.isGone(r.status) ? '#94a3b8' : '#0f172a',
                    }));
                },
                exportSf1() { this.flash('SF1 export queued — sent to your school email'); },

                openDetail(lrn) { this.detailLrn = lrn; },
                closeDetail() { this.detailLrn = null; },
                get detailOpen() { return !!this.detailLrn; },

                openEditReq(lrn) { this.editReqOpen = true; this.editReqLrn = lrn; this.editReqField = 'Name'; this.editReqValue = ''; this.editReqNote = ''; },
                closeEditReq() { this.editReqOpen = false; },
                get editReqModalOpen() { return this.editReqOpen; },
                get editReqLearnerName() { return (this.find(this.editReqLrn) || {}).name || ''; },
                get submitEditReqDisabled() { return !this.editReqValue.trim(); },
                submitEditReq() {
                    if (this.submitEditReqDisabled) return;
                    const name = (this.find(this.editReqLrn) || {}).name || 'Learner';
                    this.flash('Correction request for ' + name + ' sent to the Registrar');
                    this.editReqOpen = false;
                },
                get det() {
                    const r = this.find(this.detailLrn);
                    if (!r) return { name: '', lrn: '', sno: '', sex: '', status: '', chipBg: '#f1f5f9', chipFg: '#475569', groups: [] };
                    const e = this.eosy[r.lrn];
                    return {
                        name: r.name, lrn: r.lrn, sno: r.sno, sex: r.sex, status: r.status, ...this.chip(r.status),
                        groups: [
                            { title: 'Learner details', fields: [
                                { label: 'Date of birth', value: r.birth },
                                { label: 'Learner type', value: r.type },
                                { label: 'Section', value: this.activeSection.name },
                                { label: 'Previous school', value: r.prev },
                            ] },
                            { title: 'Guardian & emergency', fields: [
                                { label: 'Guardian', value: r.guardian },
                                { label: 'Contact number', value: r.contact },
                                { label: 'Emergency contact', value: r.emergency },
                                { label: 'Home address', value: r.address },
                            ] },
                            { title: 'End-of-year record', fields: [
                                { label: 'General average', value: e ? e.avg : 'Not yet logged' },
                                { label: 'Action taken', value: e ? e.action : '—' },
                                { label: 'Academic honor', value: e ? e.honor : '—' },
                                { label: 'SF9 attached', value: e && e.file ? e.file : 'Not attached' },
                            ] },
                        ],
                    };
                },

                get eosyRows() {
                    const q = (this.query || '').trim().toLowerCase();
                    const matches = (r) => !q || r.name.toLowerCase().includes(q) || r.lrn.includes(q);
                    return this.secRoster.filter(r => !this.isGone(r.status) && matches(r)).map(r => {
                        const e = this.eosy[r.lrn];
                        const act = e ? e.action : 'Not logged';
                        const tone = act === 'Promoted' ? ['#dcfce7', '#15803d'] : (act === 'Conditionally Promoted' ? ['#fef3c7', '#a16207'] : (act === 'Retained' ? ['#fee2e2', '#b91c1c'] : ['#f1f5f9', '#64748b']));
                        return {
                            lrn: r.lrn, name: r.name,
                            backLine: e && e.back ? 'Back subjects: ' + e.back : (e ? 'No deficiencies' : 'Awaiting end-of-year entry'),
                            avg: e ? e.avg : '—', avgColor: e ? '#0f172a' : '#cbd5e1',
                            action: act, actBg: tone[0], actFg: tone[1],
                            honor: e ? e.honor : '—',
                            sfLabel: e && e.file ? 'Attached' : 'Not attached',
                            sfIcon: e && e.file ? 'solar:check-circle-bold' : 'solar:paperclip-linear',
                            sfFg: e && e.file ? '#15803d' : '#94a3b8',
                            btnLabel: e ? 'Edit entry' : 'Log entry', btnBg: e ? '#fff' : '#0d4c8f', btnFg: e ? '#0d4c8f' : '#fff',
                        };
                    });
                },
                openEosy(lrn) {
                    const e = this.eosy[lrn];
                    this.eosyLrn = lrn;
                    this.formAvg = e ? e.avg : '';
                    this.formAction = e ? e.action : 'Promoted';
                    this.formHonor = e ? e.honor : 'None';
                    this.formBack = e ? e.back : '';
                    this.formFile = e ? e.file : '';
                },
                get eosyModalOpen() { return !!this.eosyLrn; },
                get eosyModalName() { return (this.find(this.eosyLrn) || {}).name || ''; },
                closeEosyModal() { this.eosyLrn = null; },
                actionOptions: ACTIONS,
                honorOptions: HONORS,
                onFormActionChange() { if (this.formAction !== 'Promoted') this.formHonor = 'None'; },
                get honorLocked() { return this.formAction !== 'Promoted'; },
                get showBackSubjects() { return this.formAction === 'Conditionally Promoted' || this.formAction === 'Retained'; },
                get backSubjectsLabel() { return this.formAction === 'Retained' ? 'Failed subjects list' : 'Back subjects / deficiencies'; },
                get backSubjectsPlaceholder() { return this.formAction === 'Retained' ? 'e.g. General Mathematics, General Chemistry 1, Oral Communication' : 'e.g. General Mathematics, Earth and Life Science'; },
                get backSubjectsHint() { return this.formAction === 'Retained' ? "Required — every failed subject, for the DepEd SF5 report and next year's repeat enrollment." : 'Required for conditional promotion — list each deficient subject.'; },
                get actionHint() { return this.formAction === 'Promoted' ? 'Passed all subjects.' : (this.formAction === 'Conditionally Promoted' ? 'Passed with 1–2 deficient back subjects — academic honor is disabled.' : 'Failed 3+ subjects. Must repeat grade level — academic honor is disabled.'); },
                get honorHint() { return this.formAction !== 'Promoted' ? 'Locked to None — DepEd Order 36 s. 2016 bars honors for retained or conditionally promoted learners.' : 'Honors follow DepEd Order 36 s. 2016 general-average bands.'; },
                get formFileLabel() { return this.formFile || 'No file attached'; },
                attachFile() { this.formFile = 'SF9_ReportCard_Signed.pdf (860 KB)'; },
                removeFile() { this.formFile = ''; },
                get canSaveEosy() {
                    const avgNum = parseFloat(this.formAvg);
                    return !isNaN(avgNum) && avgNum >= 60 && avgNum <= 100 && (!this.showBackSubjects || !!this.formBack.trim());
                },
                saveEosy() {
                    if (!this.canSaveEosy) { this.flash('Enter a valid general average — and list subjects for conditional promotion or retention'); return; }
                    const lrn = this.eosyLrn, r = this.find(lrn), hadFile = !!this.formFile;
                    this.eosy = { ...this.eosy, [lrn]: { avg: parseFloat(this.formAvg).toFixed(2), action: this.formAction, honor: this.formHonor, back: this.formBack.trim(), file: this.formFile } };
                    this.eosyLrn = null;
                    this.flash(r.name + ' — SF5 entry saved' + (hadFile ? ' and SF9 released to the Parent Portal' : ''));
                },

                get clrEmpty() { return !this.secTasks.length; },
                clrTicked(lrn, key) { return !!((this.clr[lrn] || {})[key]); },
                clrComplete(lrn) { return CLR_ITEMS.every(i => this.clrTicked(lrn, i.key)); },
                toggleClrItem(lrn, key) { const cur = { ...(this.clr[lrn] || {}) }; cur[key] = !cur[key]; this.clr = { ...this.clr, [lrn]: cur }; },
                get clrCards() {
                    return this.secTasks.map(k => {
                        const r = this.find(k.lrn);
                        const done = !!this.cleared[k.lrn];
                        const ready = this.clrComplete(k.lrn);
                        return {
                            lrn: k.lrn, name: r.name, lrnLabel: 'LRN ' + r.lrn, reason: k.reason, date: k.date,
                            cardBorder: done ? '#bbf7d0' : '#e2e8f0', icon: done ? 'solar:verified-check-bold' : 'solar:clipboard-check-bold',
                            iconBg: done ? '#f0fdf4' : '#fff7ed', iconFg: done ? '#15803d' : '#c2410c',
                            tag: done ? 'CLEARED' : 'AWAITING SIGN-OFF', tagBg: done ? '#dcfce7' : '#fef3c7', tagFg: done ? '#15803d' : '#a16207',
                            items: CLR_ITEMS.map(i => {
                                const on = this.clrTicked(k.lrn, i.key);
                                return { key: i.key, label: i.label, sub: i.sub, boxBg: on ? '#0d4c8f' : '#fff', boxBorder: on ? '#0d4c8f' : '#cbd5e1', checkFg: on ? '#fff' : 'transparent' };
                            }),
                            footNote: done ? 'Registrar notified — your office is signed off.' : 'Tick both items to enable sign-off.',
                            btnLabel: done ? 'Revert sign-off' : 'Clear Learner', btnIcon: done ? 'solar:undo-left-linear' : 'solar:check-read-bold',
                            btnBg: done ? '#fff' : (ready ? '#0d4c8f' : '#f1f5f9'), btnFg: done ? '#64748b' : (ready ? '#fff' : '#cbd5e1'),
                            btnBorder: done ? '#e2e8f0' : (ready ? '#0d4c8f' : '#e2e8f0'),
                            canClear: done || ready,
                            btnTitle: done ? 'Revert your clearance sign-off' : (ready ? 'Sign off adviser clearance' : 'Tick both checklist items first'),
                        };
                    });
                },
                toggleClear(lrn) {
                    const done = !!this.cleared[lrn];
                    const ready = this.clrComplete(lrn);
                    if (!done && !ready) { this.flash('Tick both checklist items before signing off'); return; }
                    this.cleared = { ...this.cleared, [lrn]: !done };
                    const r = this.find(lrn);
                    this.flash(r.name + (done ? ' sign-off reverted' : ' cleared — Registrar notified'));
                },

                get transfereeRows() {
                    const TONE = {
                        'Absent / Not Presented': ['solar:clock-circle-linear', '#b91c1c'],
                        'Presented Original': ['solar:check-circle-bold', '#15803d'],
                        'Presented Photocopy': ['solar:check-circle-linear', '#a16207'],
                        'Promissory Note Signed': ['solar:document-text-linear', '#0d4c8f'],
                    };
                    return this.secRoster.filter(r => r.type === 'Transferee').map(r => {
                        const rec = this.sf9Status[r.lrn] || { status: 'Absent / Not Presented' };
                        const tone = TONE[rec.status];
                        const verified = rec.status !== 'Absent / Not Presented';
                        return {
                            lrn: r.lrn, name: r.name, prev: r.prev, status: r.status, ...this.chip(r.status),
                            flagLabel: rec.status, flagIcon: tone[0], flagFg: tone[1],
                            showAudit: verified,
                            auditLine: verified ? rec.date + ' (Class Orientation) · Verified by ' + rec.by + (rec.note ? ' — ' + rec.note : '') : '',
                            showUndo: verified,
                            btnLabel: rec.status === 'Absent / Not Presented' ? 'Mark Presented' : 'Edit status',
                            btnBg: '#0d4c8f', btnFg: '#fff', btnBorder: '#0d4c8f',
                        };
                    });
                },
                undoSf9(lrn) {
                    this.sf9Status = { ...this.sf9Status, [lrn]: { status: 'Absent / Not Presented' } };
                    const r = this.find(lrn);
                    this.flash(r.name + ' — Form 138 status reset');
                },

                openVerify(lrn) { this.verifyOpen = true; this.verifyLrn = lrn; this.verifyChecks = { original: false, signed: false, eligible: false }; this.verifyNote = ''; },
                closeVerify() { this.verifyOpen = false; },
                get verifyModalOpen() { return this.verifyOpen; },
                get verifyLearnerName() { return (this.find(this.verifyLrn) || {}).name || ''; },
                toggleVerifyCheck(key) { this.verifyChecks[key] = !this.verifyChecks[key]; },
                get canConfirmVerify() { return this.verifyChecks.original && this.verifyChecks.signed && this.verifyChecks.eligible; },
                confirmVerify() {
                    if (!this.canConfirmVerify) return;
                    const lrn = this.verifyLrn, name = (this.find(lrn) || {}).name || 'Learner';
                    this.sf9Status = { ...this.sf9Status, [lrn]: { status: 'Presented Original', date: 'Aug 7, 2026', by: 'Adviser L. Ramos', note: this.verifyNote } };
                    this.verifyOpen = false;
                    this.flash(name + ' — original Form 138 verified, Registrar notified (Pending SF10 Transmittal)');
                },

                profileFields: [
                    { label: 'Full name', value: 'Ma. Lourdes T. Ramos' },
                    { label: 'Role', value: 'Class Adviser' },
                    { label: 'Advisory sections', value: SECTIONS.map(x => x.name).join(' · ') },
                    { label: 'School email', value: 'adviser@mmsc.edu.ph' },
                    { label: 'Employee no.', value: 'EMP-2019-0114' },
                    { label: 'School year', value: 'S.Y. 2026–2027' },
                ],
                get prefRows() {
                    return [
                        { key: 'clearanceTask', label: 'New clearance task routed', note: 'Alerts you when the Registrar sends a withdrawal task card' },
                        { key: 'newLearner', label: 'Learner added to my section', note: 'Notifies you when Sectioning assigns a new learner' },
                        { key: 'eosyReminder', label: 'End-of-year logging reminder', note: 'Weekly nudge until every SF5 entry is complete' },
                    ].map(p => ({ ...p, on: !!this.prefs[p.key] }));
                },
                togglePref(key) { this.prefs[key] = !this.prefs[key]; },
            };
        }
    </script>

    <div x-data="adviserPortalData()" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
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
                        <span class="text-[11px] font-semibold text-[#2080C2] dark:text-mmsc-sky">Class Adviser</span>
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
                        <input x-model="query" placeholder="Search learner or LRN" class="h-full w-full rounded-lg border border-white/22 bg-white/10 pl-8.5 pr-3 text-[12.5px] text-white placeholder:text-blue-200 outline-none">
                    </div>
                    <div class="relative hidden sm:block" @click.outside="secMenuOpen = false">
                        <button @click="toggleSecMenu()" title="Switch advisory class" class="flex h-9.5 items-center gap-2.25 rounded-lg border border-white/22 bg-white/10 px-2.75 cursor-pointer">
                            <iconify-icon icon="solar:users-group-rounded-bold" width="15" class="flex-none text-white"></iconify-icon>
                            <span class="flex flex-col items-start leading-tight">
                                <span class="whitespace-nowrap text-[12px] font-medium text-white" x-text="activeSection.name"></span>
                                <span class="whitespace-nowrap text-[9.5px] font-semibold text-blue-200" x-text="activeSection.strand + ' · ' + activeSection.room"></span>
                            </span>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="secMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-70 w-67.5 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="px-2.5 pb-1.75 pt-2 text-[10px] font-bold uppercase tracking-[.08em] text-slate-400">My advisory classes</div>
                            <template x-for="o in secOptions" :key="o.id">
                                <button @click="selectSection(o.id)" :class="o.on ? 'bg-[#eff6ff]' : 'bg-transparent'" class="flex w-full items-center gap-2.5 rounded-lg border-none px-2.5 py-2.25 text-left cursor-pointer">
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[12.5px] font-semibold" :class="o.on ? 'text-mmsc-blue' : 'text-slate-700 dark:text-slate-200'" x-text="o.name"></span>
                                        <span class="mt-0.25 block text-[10.5px] text-slate-400" x-text="o.meta"></span>
                                    </span>
                                    <iconify-icon icon="solar:check-circle-bold" width="15" class="flex-none" :class="o.on ? 'text-mmsc-blue' : 'text-transparent'"></iconify-icon>
                                </button>
                            </template>
                        </div>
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
                            <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-[11.5px] font-bold text-white">LR</div>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-60 w-60 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-1.25 border-b border-slate-100 px-2.5 pb-2.25 pt-2.5 dark:border-slate-700">
                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200">Ma. Lourdes T. Ramos</div>
                                <div class="text-[11px] text-slate-400">adviser@mmsc.edu.ph · <span x-text="activeSection.name"></span></div>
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
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <template x-for="c in myClasses" :key="c.id">
                            <button @click="pickClass(c.id)" class="flex flex-col gap-3.5 rounded-xl border-[1.5px] p-4.5 text-left cursor-pointer" :style="'border-color:' + c.border + ';background:' + c.bg">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold text-slate-900 dark:text-white" x-text="c.name"></div>
                                        <div class="mt-0.75 text-[11px] text-slate-400" x-text="c.meta"></div>
                                    </div>
                                    <span class="flex-none rounded-full px-2.25 py-0.75 text-[9.5px] font-bold" :style="'background:' + c.tagBg + ';color:' + c.tagFg" x-text="c.tag"></span>
                                </div>
                                <div class="flex gap-5.5">
                                    <div>
                                        <div class="text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400">Learners</div>
                                        <div class="mt-0.5 text-[17px] font-bold text-slate-900 dark:text-white" x-text="c.learners"></div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400">SF5 logged</div>
                                        <div class="mt-0.5 text-[17px] font-bold text-slate-900 dark:text-white" x-text="c.logged"></div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400">Open tasks</div>
                                        <div class="mt-0.5 text-[17px] font-bold" :style="'color:' + c.taskFg" x-text="c.tasks"></div>
                                    </div>
                                </div>
                            </button>
                        </template>
                    </div>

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

                    <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                        <h3 class="m-0 mb-3.5 text-[13.5px] font-semibold text-slate-900 dark:text-white">Latest announcements</h3>
                        <div class="flex flex-col gap-2.75">
                            <template x-for="n in latestNotices" :key="n.title">
                                <div class="flex flex-col gap-1 border-b border-slate-100 pb-2.75 last:border-0 last:pb-0 dark:border-slate-700">
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold uppercase tracking-[.05em]" :style="'background:' + n.tagBg + ';color:' + n.tagFg" x-text="n.tag"></span>
                                        <span class="text-[10.5px] text-slate-400" x-text="n.date"></span>
                                    </div>
                                    <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="n.title"></div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.4fr_1fr]">
                        <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-[#fff7ed]">
                            <div class="flex items-center gap-2.75 border-b border-[#fed7aa] px-5 py-4">
                                <iconify-icon icon="solar:clipboard-check-bold" width="18" class="flex-none text-[#c2410c]"></iconify-icon>
                                <div class="min-w-0 flex-1">
                                    <div class="text-[13.5px] font-semibold text-[#9a3412]">Clearance task cards</div>
                                    <div class="mt-0.5 text-[11.5px] text-[#a16207]" x-text="clrQueueLabel"></div>
                                </div>
                                <button @click="go('clearance')" class="h-8 flex-none rounded-lg border border-[#fdba74] bg-white px-3 text-[11.5px] font-semibold text-[#c2410c] cursor-pointer">Open</button>
                            </div>
                            <div class="flex flex-col px-5 pb-4 pt-2">
                                <template x-for="c in clrPreview" :key="c.name">
                                    <div class="flex items-center gap-3 border-b border-[#fef3c7] py-2.75 last:border-0">
                                        <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-[#ffedd5] text-[11px] font-bold text-[#c2410c]" x-text="c.ini"></div>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-900" x-text="c.name"></div>
                                            <div class="mt-0.25 text-[11px] text-slate-400" x-text="c.reason + ' · effective ' + c.date"></div>
                                        </div>
                                        <span class="flex-none rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + c.tagBg + ';color:' + c.tagFg" x-text="c.tag"></span>
                                    </div>
                                </template>
                                <div x-show="!clrPreview.length" x-cloak class="py-5 text-center text-xs text-[#a16207]">No clearance tasks routed to you.</div>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex items-baseline justify-between gap-2.5">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">End-of-year logging</div>
                                <div class="text-xs font-bold text-mmsc-blue" x-text="eosyPct + '%'"></div>
                            </div>
                            <div class="mb-3 mt-0.75 text-[11.5px] text-slate-400" x-text="eosySub"></div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700">
                                <div class="h-full rounded-full bg-mmsc-blue transition-[width]" :style="'width:' + eosyPct + '%'"></div>
                            </div>
                            <div class="mt-4 flex flex-col gap-2">
                                <template x-for="b in eosyBreakdown" :key="b.label">
                                    <div class="flex items-center justify-between gap-2.5">
                                        <span class="inline-flex items-center gap-1.75 text-xs text-slate-600 dark:text-slate-300">
                                            <span class="h-2 w-2 flex-none rounded-[2px]" :style="'background:' + b.color"></span><span x-text="b.label"></span>
                                        </span>
                                        <span class="text-[12.5px] font-bold text-slate-900 dark:text-white" x-text="b.value"></span>
                                    </div>
                                </template>
                            </div>
                            <button @click="go('eosy')" class="mt-4 flex h-9 w-full items-center justify-center gap-1.75 rounded-lg border-none bg-mmsc-blue text-xs font-semibold text-white cursor-pointer">
                                <iconify-icon icon="solar:diploma-verified-bold" width="15"></iconify-icon>Log promotion status
                            </button>
                        </div>
                    </div>
                </div>

                {{-- CLASS ROSTER / SF1 --}}
                <div x-show="screen === 'roster'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:users-group-rounded-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">Your advisory roster mirrors DepEd <strong>School Form 1</strong>. Learners appear here automatically once the Registrar sections them, and drop off the active list the moment a withdrawal is finalised — their historical record stays intact.</div>
                        <button @click="exportSf1()" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg border-none bg-mmsc-blue px-3.5 text-xs font-semibold text-white cursor-pointer">
                            <iconify-icon icon="solar:document-text-bold" width="15"></iconify-icon>Export SF1
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="f in rosterFilters" :key="f">
                            <button @click="rosterFilter = f" :class="rosterFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <div class="flex h-8.5 min-w-60 max-w-85 flex-1 items-center gap-2 rounded-full border border-slate-200 bg-white px-3.5 dark:border-slate-700 dark:bg-slate-800">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="query" placeholder="Search learner or LRN" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-200">
                        </div>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400" x-text="rosterCountLabel"></span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-225 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">LRN</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Sex</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Status</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Guardian contact</th>
                                        <th class="px-5 py-2.75"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in rosterRows" :key="r.lrn">
                                        <tr class="border-t border-slate-100 dark:border-slate-700" :style="'background:' + r.rowBg">
                                            <td class="px-5 py-3">
                                                <div class="flex items-center gap-2.75">
                                                    <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-[#eff6ff] text-[11px] font-bold text-mmsc-blue" x-text="r.ini"></div>
                                                    <div class="min-w-0">
                                                        <div class="text-[12.5px] font-semibold" :style="'color:' + r.nameFg" x-text="r.name"></div>
                                                        <div class="mt-0.25 text-[11px] text-slate-400" x-text="r.type"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500 [font-variant-numeric:tabular-nums]" x-text="r.lrn"></td>
                                            <td class="px-3 py-3 text-slate-500" x-text="r.sex"></td>
                                            <td class="px-3 py-3">
                                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + r.chipBg + ';color:' + r.chipFg">
                                                    <span class="h-1.5 w-1.5 rounded-full" :style="'background:' + r.chipFg"></span><span x-text="r.status"></span>
                                                </span>
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="text-slate-700 dark:text-slate-200" x-text="r.guardian"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400 [font-variant-numeric:tabular-nums]" x-text="r.contact"></div>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <button @click="openDetail(r.lrn)" class="h-7.5 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-mmsc-blue cursor-pointer dark:border-slate-600 dark:bg-slate-900">Details</button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div x-show="!rosterRows.length" x-cloak class="px-5 py-9 text-center">
                            <iconify-icon icon="solar:users-group-rounded-bold" width="32" class="text-slate-200"></iconify-icon>
                            <div class="mt-2.25 text-[12.5px] text-slate-400">No learners match this view.</div>
                        </div>
                    </div>
                </div>

                {{-- EOSY PROMOTION / SF5 --}}
                <div x-show="screen === 'eosy'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:diploma-verified-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">Log the end-of-school-year summary per DepEd <strong>School Form 5</strong>: general average, action taken, academic honor, and — for conditional promotion — the back subjects. Attaching the finalised SF9 unlocks it for download in the Parent and Student Portals.</div>
                        <span class="flex-none text-xs font-bold text-mmsc-blue" x-text="eosyDoneLabel"></span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-240 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">General average</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Action taken</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Academic honor</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">SF9 report card</th>
                                        <th class="px-5 py-2.75"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="e in eosyRows" :key="e.lrn">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="e.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="e.backLine"></div>
                                            </td>
                                            <td class="px-3 py-3 text-right text-[13px] font-bold [font-variant-numeric:tabular-nums]" :style="'color:' + e.avgColor" x-text="e.avg"></td>
                                            <td class="px-3 py-3">
                                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + e.actBg + ';color:' + e.actFg" x-text="e.action"></span>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="e.honor"></td>
                                            <td class="px-3 py-3">
                                                <span class="inline-flex items-center gap-1.5 text-[11.5px] font-semibold" :style="'color:' + e.sfFg">
                                                    <iconify-icon :icon="e.sfIcon" width="14"></iconify-icon><span x-text="e.sfLabel"></span>
                                                </span>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <button @click="openEosy(e.lrn)" class="h-7.5 rounded-lg border px-3 text-[11.5px] font-semibold cursor-pointer" :style="'border-color:' + e.btnBorder + ';background:' + e.btnBg + ';color:' + e.btnFg" x-text="e.btnLabel"></button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- CLEARANCE SIGN-OFF --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#fed7aa] bg-[#fff7ed] px-5 py-4">
                        <iconify-icon icon="solar:clipboard-check-bold" width="20" class="flex-none text-[#c2410c]"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#9a3412]">The Registrar routes a task card here whenever a learner withdraws or leaves at year-end. Tick both items, then <strong>Clear Learner</strong> — you are one of four offices (Library, Adviser / Property, Guidance, Finance) required before the record moves to Withdrawn or Transferred Out.</div>
                    </div>

                    <template x-for="c in clrCards" :key="c.lrn">
                        <div class="overflow-hidden rounded-xl border bg-white dark:bg-slate-800" :style="'border-color:' + c.cardBorder">
                            <div class="flex flex-wrap items-start gap-3.25 border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div class="flex h-9.5 w-9.5 flex-none items-center justify-center rounded-[9px]" :style="'background:' + c.iconBg">
                                    <iconify-icon :icon="c.icon" width="19" :style="'color:' + c.iconFg"></iconify-icon>
                                </div>
                                <div class="min-w-50 flex-1">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white" x-text="c.name"></div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="c.lrnLabel + ' · ' + c.reason + ' · effective ' + c.date"></div>
                                </div>
                                <span class="flex-none rounded-full px-2.75 py-1 text-[10px] font-bold" :style="'background:' + c.tagBg + ';color:' + c.tagFg" x-text="c.tag"></span>
                            </div>
                            <div class="flex flex-col gap-2.5 px-5 py-4">
                                <template x-for="i in c.items" :key="i.key">
                                    <button @click="toggleClrItem(c.lrn, i.key)" class="flex w-full items-center gap-3 rounded-[10px] border border-slate-200 bg-white px-3.5 py-3 text-left cursor-pointer hover:border-mmsc-blue dark:border-slate-600 dark:bg-slate-900">
                                        <div class="flex h-4.5 w-4.5 flex-none items-center justify-center rounded-[5px] border-[1.5px]" :style="'border-color:' + i.boxBorder + ';background:' + i.boxBg">
                                            <iconify-icon icon="solar:check-read-linear" width="12" :style="'color:' + i.checkFg"></iconify-icon>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="i.label"></div>
                                            <div class="mt-0.5 text-[11px] text-slate-400" x-text="i.sub"></div>
                                        </div>
                                    </button>
                                </template>
                            </div>
                            <div class="flex flex-wrap items-center gap-3 border-t border-slate-100 bg-[#f8fafc] px-5 py-3.25 dark:border-slate-700 dark:bg-slate-900">
                                <span class="min-w-45 flex-1 text-[11px] text-slate-400" x-text="c.footNote"></span>
                                <button @click="toggleClear(c.lrn)" :title="c.btnTitle" :class="c.canClear ? 'cursor-pointer' : 'cursor-not-allowed'" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg border px-3.75 text-xs font-semibold" :style="'border-color:' + c.btnBorder + ';background:' + c.btnBg + ';color:' + c.btnFg">
                                    <iconify-icon :icon="c.btnIcon" width="14"></iconify-icon><span x-text="c.btnLabel"></span>
                                </button>
                            </div>
                        </div>
                    </template>

                    <div x-show="clrEmpty" x-cloak class="rounded-xl border border-dashed border-slate-200 bg-white px-5 py-11 text-center dark:border-slate-700 dark:bg-slate-800">
                        <iconify-icon icon="solar:clipboard-check-bold" width="32" class="text-slate-200"></iconify-icon>
                        <div class="mt-2.25 text-[12.5px] text-slate-400">No clearance tasks routed to you right now.</div>
                    </div>
                </div>

                {{-- TRANSFEREE VERIFICATION --}}
                <div x-show="screen === 'transferee'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-2 rounded-full bg-slate-100 px-3.25 py-1.5 text-[11.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <iconify-icon icon="solar:calendar-bold" width="14" class="text-mmsc-blue"></iconify-icon>
                            Orientation Event: <span x-text="orientDay"></span> · <span x-text="orientDate"></span> · <span x-text="activeSection.name"></span>
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#fde68a] bg-[#fffbeb] px-5 py-4">
                        <iconify-icon icon="solar:document-add-bold" width="20" class="flex-none text-[#a16207]"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#78350f]">Confirm whether each new transferee physically presented their prior <strong>Form 138 / SF9</strong> during class orientation. Confirming an original alerts the Registrar to move the learner from Temporarily Enrolled to Officially Enrolled — SF10 stays a school-to-school transmittal and is never collected from the learner.</div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-215 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Transferee</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Previous school</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Enrollment status</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Form 138 status</th>
                                        <th class="min-w-42.5 px-5 py-2.75"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="t in transfereeRows" :key="t.lrn">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="t.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400 [font-variant-numeric:tabular-nums]" x-text="'LRN ' + t.lrn"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="t.prev"></td>
                                            <td class="px-3 py-3">
                                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + t.chipBg + ';color:' + t.chipFg" x-text="t.status"></span>
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="inline-flex items-center gap-1.5 text-[11.5px] font-semibold" :style="'color:' + t.flagFg">
                                                    <iconify-icon :icon="t.flagIcon" width="14"></iconify-icon><span x-text="t.flagLabel"></span>
                                                </div>
                                                <div x-show="t.showAudit" x-cloak class="mt-0.5 text-[10px] text-slate-400" x-text="t.auditLine"></div>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <div class="inline-flex gap-1.75">
                                                    <button @click="openVerify(t.lrn)" class="h-7.5 whitespace-nowrap rounded-lg border px-3 text-[11.5px] font-semibold cursor-pointer" :style="'border-color:' + t.btnBorder + ';background:' + t.btnBg + ';color:' + t.btnFg" x-text="t.btnLabel"></button>
                                                    <button x-show="t.showUndo" x-cloak @click="undoSf9(t.lrn)" class="h-7.5 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-slate-400 cursor-pointer dark:border-slate-600 dark:bg-slate-900">Undo</button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- SETTINGS --}}
                <div x-show="screen === 'settings'" x-cloak class="grid max-w-260 grid-cols-1 gap-4 lg:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-700 dark:bg-slate-800">
                        <div class="mb-4 text-[13px] font-semibold text-slate-900 dark:text-white">Adviser profile</div>
                        <div class="grid grid-cols-2 gap-x-5 gap-y-4">
                            <template x-for="f in profileFields" :key="f.label">
                                <div>
                                    <div class="text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400" x-text="f.label"></div>
                                    <div class="mt-0.75 text-[13px] font-medium text-slate-700 dark:text-slate-200" x-text="f.value"></div>
                                </div>
                            </template>
                        </div>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-700 dark:bg-slate-800">
                        <div class="mb-4 text-[13px] font-semibold text-slate-900 dark:text-white">Notifications</div>
                        <div class="flex flex-col gap-3.5">
                            <template x-for="p in prefRows" :key="p.key">
                                <div class="flex items-center gap-3.5">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="p.label"></div>
                                        <div class="mt-0.5 text-[11px] text-slate-400" x-text="p.note"></div>
                                    </div>
                                    <button @click="togglePref(p.key)" :class="p.on ? 'bg-mmsc-blue justify-end' : 'bg-slate-200 justify-start'" class="flex h-6 w-10.5 flex-none items-center rounded-full border-none p-0.75 cursor-pointer transition">
                                        <span class="h-4.5 w-4.5 rounded-full bg-white shadow-[0_1px_3px_rgba(15,23,42,.25)]"></span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

            </main>
        </div>

        {{-- EOSY LOGGING MODAL --}}
        <div x-show="eosyModalOpen" x-cloak @click="closeEosyModal()" class="fixed inset-0 z-200 flex items-center justify-center bg-slate-900/60 p-6">
            <div @click.stop class="flex max-h-full w-150 max-w-full flex-col overflow-hidden rounded-[14px] bg-white shadow-[0_24px_60px_-12px_rgba(0,0,0,.45)] dark:bg-slate-800">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-700">
                    <div class="flex h-9.5 w-9.5 flex-none items-center justify-center rounded-[9px] bg-[#eff6ff] dark:bg-slate-700">
                        <iconify-icon icon="solar:diploma-verified-bold" width="19" class="text-mmsc-blue"></iconify-icon>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-[14.5px] font-bold text-slate-900 dark:text-white" x-text="eosyModalName"></div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400">End-of-school-year summary · DepEd School Form 5</div>
                    </div>
                    <button @click="closeEosyModal()" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-400 cursor-pointer dark:border-slate-600 dark:bg-slate-900">
                        <iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon>
                    </button>
                </div>

                <div class="nsb flex flex-col gap-4 overflow-y-auto px-5.5 py-4.5">
                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <div>
                            <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400">General average</div>
                            <input x-model="formAvg" placeholder="88.50" class="h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[13px] text-slate-700 outline-none [font-variant-numeric:tabular-nums] dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            <div class="mt-1.25 text-[10.5px] text-slate-400">Two decimal places, as printed on the SF9.</div>
                        </div>
                        <div>
                            <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400">Action taken</div>
                            <select x-model="formAction" @change="onFormActionChange()" class="h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                <template x-for="a in actionOptions" :key="a">
                                    <option :value="a" x-text="a"></option>
                                </template>
                            </select>
                            <div class="mt-1.25 text-[10.5px] text-slate-400" x-text="actionHint"></div>
                        </div>
                    </div>

                    <div>
                        <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400">Academic honor (optional)</div>
                        <select x-model="formHonor" :disabled="honorLocked" :class="honorLocked ? 'bg-slate-100 cursor-not-allowed dark:bg-slate-900' : 'bg-white cursor-pointer dark:bg-slate-900'" class="h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:text-slate-200">
                            <template x-for="h in honorOptions" :key="h">
                                <option :value="h" x-text="h"></option>
                            </template>
                        </select>
                        <div class="mt-1.25 text-[10.5px] text-slate-400" x-text="honorHint"></div>
                    </div>

                    <div x-show="showBackSubjects" x-cloak>
                        <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400" x-text="backSubjectsLabel"></div>
                        <input x-model="formBack" :placeholder="backSubjectsPlaceholder" class="h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                        <div class="mt-1.25 text-[10.5px] text-slate-400" x-text="backSubjectsHint"></div>
                    </div>

                    <div>
                        <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400">Final report card (SF9)</div>
                        <div class="flex items-center gap-2.5 rounded-[9px] border border-dashed border-slate-300 bg-[#f8fafc] px-3.25 py-2.75 dark:border-slate-600 dark:bg-slate-900">
                            <iconify-icon icon="solar:paperclip-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <span class="min-w-0 flex-1 text-xs text-slate-500 dark:text-slate-400" x-text="formFileLabel"></span>
                            <button @click="attachFile()" class="flex-none rounded-lg border border-slate-200 bg-white px-2.75 py-1.5 text-[11.5px] font-semibold text-mmsc-blue cursor-pointer dark:border-slate-600 dark:bg-slate-800">Upload PDF / scan</button>
                            <button x-show="formFile" x-cloak @click="removeFile()" class="flex-none rounded-lg border border-slate-200 bg-white px-2.25 py-1.5 text-[11.5px] font-semibold text-slate-400 cursor-pointer dark:border-slate-600 dark:bg-slate-800">Remove</button>
                        </div>
                        <div class="mt-1.25 text-[10.5px] text-slate-400">Once attached, parents and learners can download it from their portals.</div>
                    </div>

                    <div class="flex gap-2.5 rounded-[10px] border border-slate-200 bg-[#f8fafc] px-3.75 py-3.25 dark:border-slate-700 dark:bg-slate-900">
                        <iconify-icon icon="solar:info-circle-linear" width="14" class="mt-0.5 flex-none text-slate-500"></iconify-icon>
                        <div class="text-[10.5px] leading-relaxed text-slate-500 dark:text-slate-400">The adviser logs the summary outcome only — subject-level grades stay in each teacher's class record. This entry feeds the learner's SF9 and SF10 summary held by the Registrar.</div>
                    </div>
                </div>

                <div class="flex flex-none justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-700 dark:bg-slate-900">
                    <button @click="closeEosyModal()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 cursor-pointer dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                    <button @click="saveEosy()" :title="canSaveEosy ? 'Save the SF5 summary entry' : 'Enter a general average between 60 and 100, and list subjects for conditional promotion or retention'" :class="canSaveEosy ? 'bg-mmsc-blue text-white cursor-pointer' : 'bg-slate-100 text-slate-300 cursor-not-allowed dark:bg-slate-700'" class="flex items-center gap-1.75 rounded-lg border-none px-4 py-2.5 text-[12.5px] font-semibold">
                        <iconify-icon icon="solar:diskette-bold" width="14"></iconify-icon>Save SF5 entry
                    </button>
                </div>
            </div>
        </div>

        {{-- REQUEST EDIT MODAL --}}
        <div x-show="editReqModalOpen" x-cloak @click="closeEditReq()" class="fixed inset-0 z-300 flex items-center justify-center bg-slate-900/62 p-10">
            <div @click.stop class="flex max-h-full w-120 max-w-full flex-col overflow-hidden rounded-[14px] bg-white shadow-[0_24px_60px_-12px_rgba(0,0,0,.45)] dark:bg-slate-800">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-700">
                    <div class="flex h-9.5 w-9.5 flex-none items-center justify-center rounded-[9px] bg-[#eff6ff] dark:bg-slate-700">
                        <iconify-icon icon="solar:pen-bold" width="18" class="text-mmsc-blue"></iconify-icon>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-[14.5px] font-bold text-slate-900 dark:text-white">Request a correction</div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="editReqLearnerName + ' · routed to the Registrar for review'"></div>
                    </div>
                    <button @click="closeEditReq()" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-400 cursor-pointer dark:border-slate-600 dark:bg-slate-900">
                        <iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon>
                    </button>
                </div>

                <div class="nsb flex flex-col gap-3.75 overflow-y-auto px-5.5 py-4.5">
                    <div>
                        <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400">Field to correct</div>
                        <select x-model="editReqField" class="h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                            <template x-for="fo in editReqFieldOptions" :key="fo">
                                <option :value="fo" x-text="fo"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400">Requested value</div>
                        <input x-model="editReqValue" placeholder="Corrected value" class="h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                    </div>

                    <div>
                        <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400">Reason / supporting note</div>
                        <textarea x-model="editReqNote" placeholder="Explain the discrepancy, e.g. misspelled on PSA birth certificate" class="min-h-20 w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                    </div>

                    <div class="flex gap-2.5 rounded-[10px] border border-slate-200 bg-[#f8fafc] px-3.75 py-3.25 dark:border-slate-700 dark:bg-slate-900">
                        <iconify-icon icon="solar:info-circle-linear" width="14" class="mt-0.5 flex-none text-slate-500"></iconify-icon>
                        <div class="text-[10.5px] leading-relaxed text-slate-500 dark:text-slate-400">The Registrar reviews the request against supporting documents (PSA birth certificate, valid ID) before the record is updated.</div>
                    </div>
                </div>

                <div class="flex flex-none justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-700 dark:bg-slate-900">
                    <button @click="closeEditReq()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 cursor-pointer dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                    <button @click="submitEditReq()" :title="submitEditReqDisabled ? 'Enter the requested value' : ''" :class="submitEditReqDisabled ? 'bg-slate-100 text-slate-300 cursor-not-allowed dark:bg-slate-700' : 'bg-mmsc-blue text-white cursor-pointer'" class="flex items-center gap-1.75 rounded-lg border-none px-4 py-2.5 text-[12.5px] font-semibold">
                        <iconify-icon icon="solar:send-bold" width="14"></iconify-icon>Submit request
                    </button>
                </div>
            </div>
        </div>

        {{-- FORM 138 / SF9 VERIFICATION MODAL --}}
        <div x-show="verifyModalOpen" x-cloak @click="closeVerify()" class="fixed inset-0 z-300 flex items-center justify-center bg-slate-900/62 p-10">
            <div @click.stop class="flex max-h-full w-115 max-w-full flex-col overflow-hidden rounded-[14px] bg-white shadow-[0_24px_60px_-12px_rgba(0,0,0,.45)] dark:bg-slate-800">
                <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-700">
                    <div class="flex h-9.5 w-9.5 flex-none items-center justify-center rounded-[9px] bg-[#eff6ff] dark:bg-slate-700">
                        <iconify-icon icon="solar:document-text-bold" width="18" class="text-mmsc-blue"></iconify-icon>
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="text-[14.5px] font-bold text-slate-900 dark:text-white">Form 138 / SF9 Verification</div>
                        <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="verifyLearnerName"></div>
                    </div>
                    <button @click="closeVerify()" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-400 cursor-pointer dark:border-slate-600 dark:bg-slate-900">
                        <iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon>
                    </button>
                </div>

                <div class="nsb flex flex-col gap-3.5 overflow-y-auto px-5.5 py-4.5">
                    <div class="text-[11.5px] leading-relaxed text-slate-500 dark:text-slate-400">Confirm the following details on the physical document before marking it verified.</div>
                    <div class="flex flex-col gap-2.75">
                        <label class="flex cursor-pointer items-center gap-2.5 text-[12.5px] text-slate-700 dark:text-slate-200">
                            <input type="checkbox" :checked="verifyChecks.original" @change="toggleVerifyCheck('original')" class="h-4 w-4 accent-mmsc-blue">Document is an ORIGINAL copy
                        </label>
                        <label class="flex cursor-pointer items-center gap-2.5 text-[12.5px] text-slate-700 dark:text-slate-200">
                            <input type="checkbox" :checked="verifyChecks.signed" @change="toggleVerifyCheck('signed')" class="h-4 w-4 accent-mmsc-blue">Signed by previous Principal / Registrar
                        </label>
                        <label class="flex cursor-pointer items-center gap-2.5 text-[12.5px] text-slate-700 dark:text-slate-200">
                            <input type="checkbox" :checked="verifyChecks.eligible" @change="toggleVerifyCheck('eligible')" class="h-4 w-4 accent-mmsc-blue">Has "Eligible for Transfer &amp; Admission" sign-off at back
                        </label>
                    </div>
                    <div>
                        <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400">Verification note (optional)</div>
                        <input x-model="verifyNote" placeholder="e.g. Missing 4th Qtr signature, promised by Friday" class="h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                    </div>
                </div>

                <div class="flex flex-none justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-700 dark:bg-slate-900">
                    <button @click="closeVerify()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 cursor-pointer dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                    <button @click="confirmVerify()" :title="canConfirmVerify ? 'Confirm and sync with the Registrar' : 'Confirm all three checks first'" :class="canConfirmVerify ? 'bg-mmsc-blue text-white cursor-pointer' : 'bg-slate-100 text-slate-300 cursor-not-allowed dark:bg-slate-700'" class="flex items-center gap-1.75 rounded-lg border-none px-4 py-2.5 text-[12.5px] font-semibold">
                        <iconify-icon icon="solar:diskette-bold" width="14"></iconify-icon>Confirm &amp; Sync
                    </button>
                </div>
            </div>
        </div>

        {{-- LEARNER DETAILS DRAWER --}}
        <div x-show="detailOpen" x-cloak @click="closeDetail()" class="fixed inset-0 z-190 flex justify-end bg-slate-900/55">
            <div @click.stop class="flex h-full w-130 max-w-full flex-col bg-[#f8fafc] shadow-[-16px_0_48px_-12px_rgba(15,23,42,.35)] dark:bg-slate-900">
                <div class="flex flex-none items-start justify-between gap-3.5 bg-gradient-to-br from-[#0a3a6e] to-[#0a2540] px-6 py-5.5">
                    <div class="min-w-0">
                        <div class="text-[18px] font-bold uppercase leading-snug tracking-[.01em] text-white" x-text="det.name"></div>
                        <div class="mt-1.25 text-xs text-[#8fb3d9] [font-variant-numeric:tabular-nums]" x-text="'Student No. ' + det.sno + ' · LRN ' + det.lrn + ' · ' + det.sex"></div>
                        <span class="mt-2.5 inline-block rounded-full px-2.5 py-0.75 text-[10.5px] font-bold" :style="'background:' + det.chipBg + ';color:' + det.chipFg" x-text="det.status"></span>
                    </div>
                    <div class="flex flex-none items-center gap-2">
                        <button @click="openEditReq(detailLrn)" class="flex h-7.5 items-center gap-1.5 rounded-lg border border-white/25 bg-white/10 px-3 text-[11.5px] font-semibold text-white hover:bg-white/20">
                            <iconify-icon icon="solar:pen-linear" width="14"></iconify-icon>Request edit
                        </button>
                        <button @click="closeDetail()" title="Close" class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-white/25 bg-white/10 text-white hover:border-yellow-300 hover:bg-yellow-300/20 hover:text-yellow-300">
                            <iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon>
                        </button>
                    </div>
                </div>
                <div class="nsb flex flex-1 flex-col gap-3.5 overflow-y-auto px-6 py-5">
                    <template x-for="g in det.groups" :key="g.title">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-3.25 text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="g.title"></div>
                            <div class="grid grid-cols-2 gap-x-4.5 gap-y-3.25">
                                <template x-for="f in g.fields" :key="f.label">
                                    <div>
                                        <div class="text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400" x-text="f.label"></div>
                                        <div class="mt-0.75 text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="f.value"></div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        {{-- TOAST --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 z-90 flex -translate-x-1/2 items-center gap-2.25 rounded-[10px] bg-slate-900 px-5 py-3 text-[12.5px] font-semibold text-white shadow-[0_12px_32px_rgba(15,23,42,.3)]">
            <span x-text="toast"></span>
        </div>
    </div>
</x-layout>
