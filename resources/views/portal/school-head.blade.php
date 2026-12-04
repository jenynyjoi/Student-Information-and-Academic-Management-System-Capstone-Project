@php
/*
 | School Head Portal.
 |
 | Wired to real data through App\Support\SchoolHeadPortalPresenter.
 |
 | Five rules this screen holds to, all from the module spec:
 |
 |  - **Six preceding offices, always.** Every counter reads "n / 6", derived
 |    from the real department list. The mockup this replaced said "4 of 4".
 |  - **The School Head clears nobody else's office.** Monitoring is read-only;
 |    the only action against another department is "Remind".
 |  - **No bulk sign-off and no force clear.** The mockup's "Clear all eligible"
 |    is gone. The road past a stuck office is an approved exception.
 |  - **No quarters anywhere.** The school encodes final grades per cycle —
 |    school year, or one of three terms for Senior High.
 |  - **The dashboard and the clearance screen cannot disagree**, because both
 |    read the one `learners` array out of the one payload.
 |
 | Per the @-json gotcha, the payload is seeded in a <script> factory rather
 | than an inline x-data attribute.
 */
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:widget-5-bold', 'label' => 'Dashboard'],
    ]],
    ['title' => 'Monitoring', 'items' => [
        ['tab' => 'monitoring', 'icon' => 'solar:eye-scan-bold', 'label' => 'Clearance Monitoring'],
        ['tab' => 'academics', 'icon' => 'solar:diploma-verified-bold', 'label' => 'Academic Completion'],
    ]],
    ['title' => 'Sign-off', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:verified-check-bold', 'label' => 'School Head Clearance'],
        ['tab' => 'escalations', 'icon' => 'solar:shield-user-bold', 'label' => 'Approvals'],
    ]],
    ['title' => 'Insights', 'items' => [
        ['tab' => 'reports', 'icon' => 'solar:chart-square-bold', 'label' => 'Reports'],
    ]],
    ['title' => 'Requests', 'items' => [
        ['tab' => 'document-requests', 'icon' => 'solar:document-text-bold', 'label' => 'Document Requests'],
    ]],
];
@endphp
<x-layout title="School Head — myMMSC" body-class="font-poppins">
    <x-slot:head>
    </x-slot:head>

    <script>
        function schoolHeadPortalData() {
            // Reactive property below, not read from this const directly — a
            // background sync reassigns it, and only a tracked property
            // re-renders when that happens.
            const PORTAL = @json($portal);

            const R = {
                sync: '{{ route('schoolhead.sync') }}',
                learner: (id) => '{{ url('school-head/learners') }}/' + id,
                escalation: (id) => '{{ url('school-head/escalations') }}/' + id,
                report: (key) => '{{ url('school-head/reports') }}/' + key,
                reportMetadata: '{{ route('schoolhead.reports.metadata') }}',
            };

            const peso = (n) => '₱' + Math.round(n || 0).toLocaleString('en-US');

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

                monitorFilter: 'All',
                clearanceFilter: 'All',
                escFilter: 'Pending',
                academicFilter: 'All',
                levelFilter: 'All',

                // What the School Head is typing. Kept apart from `_data` so a
                // background refetch never wipes a half-written decision.
                drawerId: null,
                escOpenId: null,
                decisionKind: null,
                decisionReason: '',
                confirm: null,
                signNote: '',
                revertReason: '',
                formError: '',
                reportState: {},
                reportMeta: { academic_year: '', scope_label: '', groups: [], grade_levels: [], strands: [], sections: [], status_options: {}, pdf_available: false },
                reportMetaBusy: false,
                reportMetaFailed: false,
                reportMetaLoaded: false,
                reportChoice: '',
                reportPreview: null,
                reportPreviewBusy: false,
                reportPreviewFailed: false,
                reportFilterTimer: null,
                reportPreviewRequest: 0,
                reportGradeFilter: 'All',
                reportSectionFilter: 'All',
                reportStrandFilter: 'All',
                reportStatusFilter: 'All',
                reportHideEmpty: true,
                reportOnlyHolds: false,
                reportShowAll: false,
                reportDrawerOpen: false,
                reportDrawerBusy: false,
                reportDrawerFailed: false,
                reportDrawerCount: 0,
                reportDrawerRows: [],
                reportDrawerFilter: {},
                reportDrawerLabel: '',

                get profile() { return this._data.head; },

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
                        monitoring: this.stats.held,
                        clearance: this.stats.ready,
                        escalations: this.stats.pending_approvals,
                        'document-requests': this.documentRequestsBadge,
                    };
                },

                init() {
                    window.addEventListener('document-request-badge-updated', event => { this.documentRequestsBadge = event.detail.count; });
                    if (!window.MMSCRealtime) return;
                    const sync = window.MMSCRealtime.sync;
                    window.MMSCRealtime.onSync('school-head.workspace');
                    ['school-head:clearance', 'school-head:escalations', 'school-head:document-requests']
                        .forEach(t => sync.register(t, () => this.syncPortal()));
                },
                async syncPortal() {
                    try {
                        const res = await fetch(R.sync, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        this._data = (await res.json()).portal;
                    } catch (e) { /* a missed background refresh is not worth surfacing */ }
                },

                go(screen) {
                    this.screen = screen; this.userMenuOpen = false; this.mobileSidebarOpen = false;
                    if (screen === 'reports') this.ensureReportMetadata();
                },
                flash(msg, error = false) {
                    this.toast = msg; this.toastError = error;
                    clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => { this.toast = ''; }, 3600);
                },

                /* ---------------- reads ---------------- */

                get learners() { return this._data.learners; },
                get stats() { return this._data.stats; },
                get offices() { return this._data.offices; },
                get officeKeys() { return Object.keys(this._data.offices); },
                get precedingCount() { return this._data.preceding_count; },
                get deptProgress() { return this._data.department_progress; },
                get escalations() { return this._data.escalations; },
                get withdrawals() { return this._data.withdrawals; },
                get academics() { return this._data.academics; },
                get options() { return this._data.options; },
                get calendarNotice() { return this._data.calendar_notice; },
                get portalNotifications() {
                    return [
                        { key: 'ready', title: 'Clearances ready for sign-off', detail: 'All preceding offices have cleared these learners.', count: this.stats.ready, screen: 'clearance', icon: 'solar:shield-check-linear' },
                        { key: 'held', title: 'Learners held by other offices', detail: 'Review the outstanding office holds.', count: this.stats.held, screen: 'monitoring', icon: 'solar:shield-warning-linear' },
                        { key: 'approvals', title: 'Exceptions awaiting decision', detail: 'Review pending approval requests.', count: this.stats.pending_approvals, screen: 'escalations', icon: 'solar:clipboard-list-linear' },
                    ].filter(item => item.count > 0);
                },
                get portalNotificationCount() { return this.portalNotifications.reduce((sum, item) => sum + item.count, 0); },

                find(id) { return this.learners.find(l => l.id === id) || null; },
                get drawer() { return this.drawerId ? this.find(this.drawerId) : null; },
                findEsc(id) { return this.escalations.find(e => e.id === id) || null; },
                get escOpen() { return this.escOpenId ? this.findEsc(this.escOpenId) : null; },
                initials(name) { return (name || '').split(' ').map(w => w[0]).slice(0, 2).join(''); },
                peso,

                matches(l) {
                    const q = this.query.trim().toLowerCase();
                    if (this.levelFilter !== 'All' && l.grade_level !== this.levelFilter) return false;
                    if (!q) return true;
                    return (l.name || '').toLowerCase().includes(q)
                        || (l.student_no || '').toLowerCase().includes(q)
                        || (l.level_label || '').toLowerCase().includes(q);
                },

                get pageTitle() {
                    return {
                        dashboard: 'School Head Dashboard', monitoring: 'Clearance Monitoring',
                        academics: 'Academic Completion', clearance: 'School Head Clearance',
                        escalations: 'Approvals & Escalations', reports: 'Reports',
                        settings: 'Profile & Responsibility',
                    }[this.screen] || 'School Head Dashboard';
                },
                get pageSubtitle() {
                    return {
                        dashboard: 'School-wide clearance standing and approvals for S.Y. ' + this._data.academic_year,
                        monitoring: 'Where every learner stands across the ' + this.precedingCount + ' preceding offices — read-only',
                        academics: 'Final grades submitted and records finalized, by cycle',
                        clearance: 'Issue the final sign-off once all ' + this.precedingCount + ' preceding offices have cleared',
                        escalations: 'Waivers, arrangements and exceptions raised for your decision',
                        reports: 'Four enrollment reports and four School Head reports for the active year',
                        settings: 'Your account and the grade levels you are responsible for',
                    }[this.screen] || '';
                },

                /* ---------------- dashboard ---------------- */

                get statCards() {
                    const s = this.stats;
                    return [
                        { label: 'Enrolled learners', value: String(s.enrolled), sub: this.profile.scope_label, icon: 'solar:users-group-rounded-bold', tint: '#eff6ff', fg: '#0d4c8f' },
                        { label: 'Ready for sign-off', value: String(s.ready), sub: 'All ' + this.precedingCount + ' offices cleared', icon: 'solar:verified-check-bold', tint: '#f0fdf4', fg: '#15803d' },
                        { label: 'Held up at an office', value: String(s.held), sub: 'At least one clearance pending', icon: 'solar:danger-triangle-bold', tint: '#fef2f2', fg: '#b91c1c' },
                        { label: 'Pending approvals', value: String(s.pending_approvals), sub: 'Exceptions awaiting your decision', icon: 'solar:shield-user-bold', tint: '#fffbeb', fg: '#a16207' },
                    ];
                },

                get readyList() {
                    return this.learners.filter(l => !l.departed
                        && (l.clearance.state === 'ready' || l.clearance.state === 'pending_review'));
                },
                get heldList() {
                    return this.learners.filter(l => !l.departed && l.clearance.state === 'offices_pending');
                },
                get pendingEsc() { return this.escalations.filter(e => e.pending); },
                get awaitingDept() { return this.escalations.filter(e => e.awaiting_department); },

                /* ---------------- monitoring ---------------- */

                get monitorFilters() { return ['All', 'Held up', 'Ready for sign-off', 'Signed off']; },
                get monitorRows() {
                    return this.learners.filter(l => {
                        if (!this.matches(l)) return false;
                        if (this.monitorFilter === 'Held up') return l.clearance.state === 'offices_pending';
                        if (this.monitorFilter === 'Ready for sign-off') return l.clearance.state === 'ready' || l.clearance.state === 'pending_review';
                        if (this.monitorFilter === 'Signed off') return l.clearance.state === 'cleared';
                        return true;
                    });
                },
                get monitorCountLabel() {
                    return this.monitorRows.length + ' of ' + this.learners.length + ' learners';
                },

                /* ---------------- clearance ---------------- */

                get clearanceFilters() { return ['All', 'Ready', 'Offices pending', 'Signed off']; },
                get clearanceRows() {
                    return this.learners.filter(l => {
                        if (!this.matches(l)) return false;
                        if (this.clearanceFilter === 'Ready') return l.clearance.can_sign && l.clearance.state !== 'cleared';
                        if (this.clearanceFilter === 'Offices pending') return l.clearance.state === 'offices_pending';
                        if (this.clearanceFilter === 'Signed off') return l.clearance.state === 'cleared';
                        return true;
                    });
                },
                get clearanceProgressLabel() {
                    const signed = this.learners.filter(l => l.clearance.state === 'cleared').length;
                    return signed + ' signed off · ' + (this.learners.length - signed) + ' outstanding';
                },

                /* ---------------- academics ---------------- */

                get academicFilters() { return ['All', 'Incomplete', 'Adviser pending', 'Complete']; },
                get academicRows() {
                    return this.academics.rows.filter(r => {
                        const q = this.query.trim().toLowerCase();
                        if (this.levelFilter !== 'All' && r.grade_level !== this.levelFilter) return false;
                        if (q && !(r.name || '').toLowerCase().includes(q)
                            && !(r.student_no || '').toLowerCase().includes(q)) return false;
                        if (this.academicFilter === 'Incomplete') return r.submitted < r.expected;
                        if (this.academicFilter === 'Adviser pending') return !r.adviser_signed;
                        if (this.academicFilter === 'Complete') return r.complete;
                        return true;
                    });
                },

                /* ---------------- escalations ---------------- */

                get escFilters() { return ['Pending', 'Approved', 'Declined', 'All']; },
                get escRows() {
                    return this.escalations.filter(e =>
                        this.escFilter === 'All' || e.status_label === this.escFilter);
                },
                escAttachment(e) { return R.escalation(e.id) + '/attachment'; },

                openDecision(e, kind) {
                    this.escOpenId = e.id;
                    this.decisionKind = kind;
                    this.decisionReason = '';
                    this.formError = '';
                },
                closeDecision() { this.escOpenId = null; this.decisionKind = null; this.decisionReason = ''; },
                get decisionTitle() {
                    return { approve: 'Approve this exception?', decline: 'Decline this exception?', reopen: 'Reopen for review?' }[this.decisionKind] || '';
                },
                get decisionValid() { return this.decisionReason.trim().length >= 10; },

                async commitDecision() {
                    if (!this.decisionValid || !this.escOpen) return;
                    const url = R.escalation(this.escOpen.id) + '/' + this.decisionKind;
                    const ok = await this.send(url, { reason: this.decisionReason });
                    if (ok) this.closeDecision();
                },

                /* ---------------- sign-off ---------------- */

                openSign(l) {
                    if (!l.clearance.can_sign) {
                        this.flash(l.clearance.reason, true);
                        return;
                    }
                    this.confirm = { kind: 'sign', id: l.id };
                    this.signNote = '';
                    this.revertReason = '';
                    this.formError = '';
                },
                openRevert(l) {
                    this.confirm = { kind: 'revert', id: l.id };
                    this.signNote = '';
                    this.revertReason = '';
                    this.formError = '';
                },
                closeConfirm() { this.confirm = null; this.formError = ''; },
                get confirmLearner() { return this.confirm ? this.find(this.confirm.id) : null; },
                get confirmValid() {
                    if (!this.confirm) return false;
                    return this.confirm.kind === 'sign' || this.revertReason.trim().length >= 10;
                },
                async commitConfirm() {
                    if (!this.confirmValid) return;
                    const l = this.confirmLearner;
                    const url = R.learner(l.id) + '/clearance/' + (this.confirm.kind === 'sign' ? 'sign' : 'revert');
                    const body = this.confirm.kind === 'sign'
                        ? { note: this.signNote }
                        : { reason: this.revertReason };
                    const ok = await this.send(url, body);
                    if (ok) this.closeConfirm();
                },

                async remind(l) {
                    await this.send(R.learner(l.id) + '/clearance/remind', {});
                },

                /* ---------------- reports ---------------- */

                get selectedReport() {
                    return this.reportMeta.groups.flatMap(group => group.reports).find(report => report.key === this.reportChoice) || null;
                },
                get reportNeedsTermCalendar() {
                    return this.reportChoice === 'academic'
                        && (this.reportGradeFilter === 'All' || ['Grade 11', 'Grade 12'].includes(this.reportGradeFilter));
                },
                get canOpenPrintable() {
                    return Boolean(this.selectedReport && this.reportPreview && !this.reportPreview.empty && !this.reportPreviewBusy);
                },
                get canDownloadExcel() {
                    return Boolean(this.canOpenPrintable);
                },
                reportSupports(filter) {
                    return Boolean(this.selectedReport && (this.selectedReport.filters || []).includes(filter));
                },
                get reportStatusOptions() {
                    const group = this.selectedReport?.status_options_key
                        || (this.reportChoice === 'admission-pipeline' ? 'application' : (this.reportChoice === 'section-occupancy' ? 'section' : (this.reportChoice === 'clearance' ? 'clearance' : (this.reportChoice === 'withdrawal' ? 'withdrawal' : 'enrollment'))));
                    return this.reportMeta.status_options[group] || [];
                },
                get reportFilterChips() {
                    const chips = [];
                    if (this.reportSupports('grade_level') && this.reportGradeFilter !== 'All') chips.push('Grade: ' + this.reportGradeFilter);
                    if (this.reportSupports('strand') && this.reportStrandFilter !== 'All') chips.push('Strand: ' + this.reportStrandFilter);
                    if (this.reportSupports('section') && this.reportSectionFilter !== 'All') {
                        const selected = this.reportMeta.sections.find(row => String(row.id) === String(this.reportSectionFilter));
                        chips.push('Section: ' + (selected?.label || this.reportSectionFilter));
                    }
                    if (this.reportSupports('status') && this.reportStatusFilter !== 'All') {
                        const selected = this.reportStatusOptions.find(row => row.key === this.reportStatusFilter);
                        chips.push('Status: ' + (selected?.label || this.reportStatusFilter));
                    }
                    if (this.reportOnlyHolds && this.reportSupports('only_holds')) chips.push('Only learners with a hold');
                    if (this.reportShowAll && this.reportSupports('show_all')) chips.push('Show all learners');
                    if (this.reportHideEmpty && this.reportSupports('hide_empty_grades')) chips.push('Hide empty grades');
                    return chips;
                },
                clearReportNotices() {
                    this.reportState = {};
                    this.reportPreviewFailed = false;
                },
                resetReportFilters() {
                    clearTimeout(this.reportFilterTimer);
                    this.reportGradeFilter = 'All';
                    this.reportSectionFilter = 'All';
                    this.reportStrandFilter = 'All';
                    this.reportStatusFilter = 'All';
                    this.reportHideEmpty = true;
                    this.reportOnlyHolds = false;
                    this.reportShowAll = false;
                    this.clearReportNotices();
                },
                reportSelectionChanged() {
                    this.resetReportFilters();
                    this.reportPreview = null;
                    this.reportPreviewFailed = false;
                    this.reportPreviewBusy = false;
                    this.reportPreviewRequest++;
                    this.$nextTick(() => this.previewSelectedReport());
                },
                reportFilterChanged(resetStrand = false) {
                    if (resetStrand) this.reportStrandFilter = 'All';
                    this.clearReportNotices();
                    clearTimeout(this.reportFilterTimer);
                    if (!this.reportPreview) return;
                    this.reportFilterTimer = setTimeout(() => this.previewSelectedReport(), 250);
                },
                async ensureReportMetadata(force = false) {
                    if (this.reportMetaBusy || (this.reportMetaLoaded && !force)) return;
                    this.reportMetaBusy = true;
                    this.reportMetaFailed = false;
                    try {
                        const res = await fetch(R.reportMetadata, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) throw new Error('Report metadata request failed.');
                        this.reportMeta = await res.json();
                        this.reportMetaLoaded = true;
                        if (!this.reportChoice && this.reportMeta.groups.length && this.reportMeta.groups[0].reports.length) {
                            this.reportChoice = this.reportMeta.groups[0].reports[0].key;
                        }
                    } catch (e) {
                        this.reportMetaFailed = true;
                    } finally {
                        this.reportMetaBusy = false;
                    }
                },
                reportStatus(key) { return this.reportState[key] || null; },
                reportQuery() {
                    const params = new URLSearchParams();
                    if (this.reportSupports('grade_level') && this.reportGradeFilter !== 'All') params.set('grade_level', this.reportGradeFilter);
                    if (this.reportSupports('section') && this.reportSectionFilter !== 'All') params.set('section', this.reportSectionFilter);
                    if (this.reportSupports('strand') && this.reportStrandFilter !== 'All') params.set('strand', this.reportStrandFilter);
                    if (this.reportSupports('status') && this.reportStatusFilter !== 'All') params.set('status', this.reportStatusFilter);
                    if (this.reportSupports('hide_empty_grades')) params.set('hide_empty_grades', this.reportHideEmpty ? '1' : '0');
                    if (this.reportSupports('only_holds') && this.reportOnlyHolds) params.set('only_holds', '1');
                    if (this.reportSupports('show_all') && this.reportShowAll) params.set('show_all', '1');
                    return params.toString() ? '?' + params.toString() : '';
                },
                reportCellFilter(row, key, value) {
                    return { ...(row.filter || {}), [key]: value };
                },
                reportGradeMax() {
                    return Math.max(0, ...(this.reportPreview?.charts?.grades || []).map(row => Number(row.count) || 0));
                },
                reportRatio(part, whole) {
                    const denominator = Number(whole) || 0;
                    return denominator === 0 ? 0 : (Number(part) || 0) / denominator;
                },
                reportReadinessText() {
                    const readiness = this.reportPreview?.readiness;
                    if (!readiness) return '';
                    if (readiness.ready) return 'Ready to finalize';
                    const blockers = readiness.blockers || {};
                    const details = (blockers.undersized || []).map(item => item.name + ': needs ' + item.needed + ' more');
                    if (blockers.unassigned_count) details.push(blockers.unassigned_count + ' unassigned');
                    if (blockers.no_sections) details.push('No sections exist');
                    return 'Blockers: ' + details.join('; ');
                },
                reportFlagClass(flag) {
                    const value = String(flag || '');
                    if (value === 'Ready') return 'rpt-pill rpt-pill-green';
                    if (value.includes('Empty')) return 'rpt-pill rpt-pill-slate';
                    if (value.includes('Below finalize minimum') || value.includes('No adviser')) return 'rpt-pill rpt-pill-amber';
                    return 'rpt-pill rpt-pill-blue';
                },
                reportStateClass(status) {
                    const value = String(status || '').toLowerCase();
                    if (value.includes('hold')) return 'rpt-pill rpt-pill-red';
                    if (value.includes('ready')) return 'rpt-pill rpt-pill-blue';
                    if (value.includes('clear')) return 'rpt-pill rpt-pill-green';
                    return 'rpt-pill rpt-pill-amber';
                },
                reportExtraPanels() {
                    const panels = this.reportPreview?.panels || [];
                    if (panels.some(panel => Object.prototype.hasOwnProperty.call(panel, 'preview_hidden'))) {
                        return panels.filter(panel => !panel.preview_hidden);
                    }
                    return this.reportPreview?.key === 'enrollment-summary' ? panels.slice(2) : panels;
                },
                reportColumnIsNumeric(index) {
                    return (this.reportPreview?.rows || []).some(row => row[index] !== '' && Number.isFinite(Number(row[index])));
                },
                reportExcelUrl(report) {
                    return R.report(report.key) + '/excel' + this.reportQuery();
                },
                async openReportLearners(cellFilter) {
                    this.reportDrawerOpen = true;
                    this.reportDrawerBusy = true;
                    this.reportDrawerFailed = false;
                    this.reportDrawerCount = 0;
                    this.reportDrawerRows = [];
                    this.reportDrawerFilter = cellFilter || {};
                    const params = new URLSearchParams(this.reportQuery().replace(/^\?/, ''));
                    Object.entries(this.reportDrawerFilter).forEach(([key, value]) => params.set(key, value));
                    try {
                        const res = await fetch(R.report('enrollment-summary') + '/learners?' + params.toString(), {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) throw new Error('Learner list request failed.');
                        const data = await res.json();
                        this.reportDrawerCount = data.count;
                        this.reportDrawerRows = data.learners;
                    } catch (e) {
                        this.reportDrawerFailed = true;
                    } finally {
                        this.reportDrawerBusy = false;
                    }
                },
                openReportCell(filter, label) {
                    this.reportDrawerLabel = label || 'Learners in this count';
                    this.openReportLearners(filter);
                    this.$nextTick(() => this.$refs.reportDrawerClose?.focus());
                },
                closeReportDrawer() {
                    this.reportDrawerOpen = false;
                },
                async retryReportLearners() {
                    this.reportDrawerBusy = true;
                    this.reportDrawerFailed = false;
                    this.reportDrawerCount = 0;
                    const params = new URLSearchParams(this.reportQuery().replace(/^\?/, ''));
                    Object.entries(this.reportDrawerFilter).forEach(([key, value]) => params.set(key, value));
                    try {
                        const res = await fetch(R.report('enrollment-summary') + '/learners?' + params.toString(), {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!res.ok) throw new Error('Learner list request failed.');
                        const data = await res.json();
                        this.reportDrawerCount = data.count;
                        this.reportDrawerRows = data.learners;
                    } catch (e) {
                        this.reportDrawerFailed = true;
                    } finally {
                        this.reportDrawerBusy = false;
                    }
                },
                async previewSelectedReport() {
                    if (!this.selectedReport) return;
                    clearTimeout(this.reportFilterTimer);
                    this.clearReportNotices();
                    const request = ++this.reportPreviewRequest;
                    this.reportPreviewBusy = true;
                    this.reportPreviewFailed = false;
                    try {
                        const res = await fetch(R.report(this.selectedReport.key) + '/data' + this.reportQuery(), {
                            headers: { 'Accept': 'application/json' },
                        });
                        const data = await res.json();
                        if (!res.ok && res.status !== 422) throw new Error('Report preview request failed.');
                        if (request === this.reportPreviewRequest) this.reportPreview = data.report || data;
                    } catch (e) {
                        if (request === this.reportPreviewRequest) this.reportPreviewFailed = true;
                    } finally {
                        if (request === this.reportPreviewRequest) this.reportPreviewBusy = false;
                    }
                },
                async generate(report) {
                    if (typeof report === 'string') report = this.selectedReport;
                    if (!report) return;
                    this.clearReportNotices();
                    if (!this.reportMeta.pdf_available) {
                        window.open(this.printUrl(report), '_blank');
                        return;
                    }
                    this.busy = true;
                    this.reportState = { ...this.reportState, [report.key]: { state: 'working', message: 'Preparing…' } };
                    try {
                        const res = await fetch(R.report(report.key) + '/pdf' + this.reportQuery(), {
                            headers: { 'Accept': 'application/pdf, application/json' },
                        });

                        if (res.ok) {
                            const blob = await res.blob();
                            const url = URL.createObjectURL(blob);
                            // Opened rather than auto-downloaded: the viewer's
                            // own toolbar offers Save, and a silent download is
                            // easy to miss.
                            window.open(url, '_blank');
                            setTimeout(() => URL.revokeObjectURL(url), 60000);
                            this.reportState = { ...this.reportState, [report.key]: { state: 'ok', message: 'Generated.' } };
                            this.flash(report.label + ' generated.');
                            return;
                        }

                        const data = await res.json();

                        if (data.fallback) {
                            window.open(data.fallback, '_blank');
                            this.reportState = { ...this.reportState, [report.key]: { state: 'ok', message: 'Opened the printable version.' } };
                            this.flash(data.message);
                            return;
                        }

                        // Nothing to report yet. Said plainly rather than
                        // exported as an empty document.
                        this.reportState = { ...this.reportState, [report.key]: { state: 'empty', message: data.message } };
                    } catch (e) {
                        this.reportState = { ...this.reportState, [report.key]: { state: 'error', message: 'Could not reach the server.' } };
                    } finally {
                        this.busy = false;
                    }
                },
                printUrl(report) {
                    return R.report(report.key) + '/print' + this.reportQuery();
                },

                /* ---------------- transport ---------------- */

                async send(url, body) {
                    this.busy = true;
                    this.formError = '';
                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            },
                            body: JSON.stringify(body || {}),
                        });
                        const data = await res.json();

                        if (!res.ok) {
                            const msg = data.message
                                || Object.values(data.errors || {}).flat()[0]
                                || 'That could not be completed.';
                            this.formError = msg;
                            this.flash(msg, true);
                            return false;
                        }

                        if (data.portal) this._data = data.portal;
                        if (data.message) this.flash(data.message);
                        return true;
                    } catch (e) {
                        this.formError = 'Could not reach the server.';
                        this.flash('Could not reach the server.', true);
                        return false;
                    } finally {
                        this.busy = false;
                    }
                },
            };
        }
    </script>

    <div data-portal-theme x-data="schoolHeadPortalData()" @portal-learner-search="drawerId = $event.detail.id" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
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
                        <span class="text-[11px] font-semibold text-[#2080C2] dark:text-mmsc-sky">School Head</span>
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
                    <div class="flex items-center gap-0.5">
                        <button @click="dark = !dark" class="flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
                            <iconify-icon :icon="dark ? 'solar:sun-2-linear' : 'solar:moon-linear'" width="18"></iconify-icon>
                        </button>
                        <x-portal-notification-menu items="portalNotifications" count="portalNotificationCount" />
                    </div>
                    <span class="w-px h-6 bg-white/22 flex-none"></span>
                    <div class="relative" @click.outside="userMenuOpen = false">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-full border border-white/22 bg-white/10 py-1 pl-1 pr-2 cursor-pointer">
                            <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-[11.5px] font-bold text-white" x-text="initials(profile.name)"></div>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-60 w-60 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-1.25 border-b border-slate-100 px-2.5 pb-2.25 pt-2.5 dark:border-slate-700">
                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="profile.name"></div>
                                <div class="text-[11px] text-slate-400" x-text="profile.email + ' · ' + profile.title"></div>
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
                    <x-document-office-inbox :url="route('schoolhead.document-requests')" topic="school-head:document-requests" department="school_head" />
                </div>

                {{-- The school calendar has not been configured; Senior High
                     cycles are assumed. Said once, at the top, rather than
                     silently guessing on every SHS row. --}}
                <template x-if="calendarNotice && screen === 'reports' && reportNeedsTermCalendar">
                    <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-[#fed7aa] bg-[#fff7ed] px-4 py-3">
                        <iconify-icon icon="solar:calendar-mark-bold" width="17" class="mt-0.5 flex-none text-[#c2410c]"></iconify-icon>
                        <div class="text-[11.5px] leading-relaxed text-[#9a3412]" x-text="calendarNotice"></div>
                    </div>
                </template>

                {{-- ============ DASHBOARD ============ --}}
                <div x-show="screen === 'dashboard'" class="flex flex-col gap-4">
                    {{-- Recent staff-visible notices and this office's own
                         scoped slice of the school calendar — one shared
                         component, fetched on its own rather than blocking
                         this dashboard's own load. --}}
                    <x-staff-announcements-widget />

                    <div class="order-first grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <template x-for="st in statCards" :key="st.label">
                            <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-[9px]" :style="'background:' + st.tint">
                                        <iconify-icon :icon="st.icon" width="17" :style="'color:' + st.fg"></iconify-icon>
                                    </div>
                                    <div class="text-[11.5px] font-semibold text-slate-500 dark:text-slate-400" x-text="st.label"></div>
                                </div>
                                <div class="mt-3 text-[22px] font-bold text-slate-900 dark:text-white" x-text="st.value"></div>
                                <div class="mt-0.5 text-[11px] text-slate-400" x-text="st.sub"></div>
                            </div>
                        </template>
                    </div>

                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1.35fr_1fr]">
                        {{-- Department clearance progress --}}
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div>
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Department clearance progress</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">The <span x-text="precedingCount"></span> offices that must clear before your signature</div>
                                </div>
                                <button @click="go('monitoring')" class="flex h-8.25 flex-none items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.25 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                    <iconify-icon icon="solar:eye-linear" width="14"></iconify-icon>Open monitoring
                                </button>
                            </div>
                            <div class="flex flex-col gap-3.5 px-5 py-4">
                                <template x-for="d in deptProgress" :key="d.key">
                                    <div>
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="d.label"></span>
                                            <span class="text-[11.5px] font-bold" :style="'color:' + d.color" x-text="d.summary"></span>
                                        </div>
                                        <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700">
                                            <div class="h-full rounded-full transition-[width]" :style="'width:' + d.percent + '%;background:' + d.color"></div>
                                        </div>
                                    </div>
                                </template>
                                <div x-show="!deptProgress.length || !stats.enrolled" x-cloak class="py-6 text-center text-[12.5px] text-slate-400">
                                    No learners are enrolled for this school year within your responsibility yet.
                                </div>
                            </div>
                        </div>

                        {{-- Ready for sign-off --}}
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div>
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Ready for sign-off</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Every preceding office has cleared</div>
                                </div>
                                <span class="rounded-full bg-[#f0fdf4] px-2.5 py-1 text-[11px] font-bold text-[#15803d]" x-text="readyList.length"></span>
                            </div>
                            <div class="flex flex-col px-5 pb-4 pt-1">
                                <template x-for="l in readyList.slice(0, 6)" :key="l.id">
                                    <div class="flex items-center gap-3 border-b border-[#f8fafc] py-2.75 last:border-0 dark:border-slate-700">
                                        <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-full bg-[#eff6ff] text-[10.5px] font-bold text-[#0d4c8f]" x-text="l.initials"></div>
                                        <div class="min-w-0 flex-1">
                                            <div class="truncate text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="l.name"></div>
                                            <div class="text-[11px] text-slate-400" x-text="l.level_label"></div>
                                        </div>
                                        <button @click="go('clearance'); openSign(l)" class="flex-none rounded-lg border border-[#0d4c8f] bg-[#0d4c8f] px-2.75 py-1.5 text-[11px] font-bold text-white cursor-pointer">Sign off</button>
                                    </div>
                                </template>
                                <div x-show="!readyList.length" x-cloak class="py-7 text-center text-[12.5px] text-slate-400">
                                    Nobody is waiting on your signature. Learners appear here once all
                                    <span x-text="precedingCount"></span> preceding offices have cleared them.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                        {{-- Pending approvals --}}
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                <div>
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Pending approvals</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Exceptions raised to School Head authority</div>
                                </div>
                                <button @click="go('escalations')" class="flex h-8.25 flex-none items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.25 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                    Open queue
                                </button>
                            </div>
                            <div class="flex flex-col px-5 pb-4 pt-1">
                                <template x-for="e in pendingEsc.slice(0, 4)" :key="e.id">
                                    <div class="flex items-start gap-3 border-b border-[#f8fafc] py-3 last:border-0 dark:border-slate-700">
                                        <div class="flex h-7 w-7 flex-none items-center justify-center rounded-lg bg-[#fffbeb]">
                                            <iconify-icon icon="solar:shield-user-bold" width="14" style="color:#a16207"></iconify-icon>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="e.kind_label"></div>
                                            <div class="mt-0.25 text-[11px] text-slate-400" x-text="e.name + ' · ' + e.department_label + ' · ' + e.reference"></div>
                                        </div>
                                        <span class="flex-none text-[11.5px] font-bold text-slate-600 dark:text-slate-300" x-text="e.amount_label"></span>
                                    </div>
                                </template>
                                <div x-show="!pendingEsc.length" x-cloak class="py-7 text-center text-[12.5px] text-slate-400">
                                    No department has raised an exception for your decision.
                                </div>
                            </div>
                        </div>

                        {{-- Withdrawal clearance --}}
                        <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-white dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex items-center justify-between gap-3 border-b border-[#fed7aa] bg-[#fff7ed] px-5 py-4">
                                <div>
                                    <div class="text-[13.5px] font-semibold text-[#9a3412]">Withdrawal clearance</div>
                                    <div class="mt-0.5 text-[11.5px] text-[#a16207]">Your signature is the last before the Registrar finalizes</div>
                                </div>
                                <span class="rounded-full bg-white px-2.5 py-1 text-[11px] font-bold text-[#c2410c]" x-text="withdrawals.length"></span>
                            </div>
                            <div class="flex flex-col px-5 pb-4 pt-1">
                                <template x-for="w in withdrawals" :key="w.id">
                                    <div class="flex flex-wrap items-center gap-3 border-b border-[#f8fafc] py-3 last:border-0 dark:border-slate-700">
                                        <div class="min-w-40 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-900 dark:text-white" x-text="w.name"></div>
                                            <div class="mt-0.25 text-[11px] text-slate-400" x-text="w.level_label + ' · ' + w.reason"></div>
                                            <div class="mt-0.5 text-[11px]" :style="'color:' + (w.ready ? '#15803d' : '#b91c1c')" x-text="w.ready ? 'All preceding offices cleared' : 'Held at: ' + w.held_up_at"></div>
                                        </div>
                                        <div class="flex-none text-right">
                                            <div class="text-[10px] font-bold uppercase tracking-[.05em] text-slate-400">Offices</div>
                                            <div class="text-[12.5px] font-bold text-slate-700 dark:text-slate-200" x-text="w.progress_label"></div>
                                        </div>
                                        <button
                                            @click="w.signed ? null : (find(w.student_id) ? openSign(find(w.student_id)) : null)"
                                            :disabled="w.signed || !w.ready"
                                            :class="w.signed ? 'border-[#bbf7d0] bg-[#f0fdf4] text-[#15803d]' : (w.ready ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white cursor-pointer' : 'border-slate-200 bg-slate-50 text-slate-400 cursor-not-allowed')"
                                            class="flex h-8.5 flex-none items-center gap-1.5 rounded-lg border px-3.25 text-[11.5px] font-bold"
                                        >
                                            <iconify-icon :icon="w.signed ? 'solar:check-read-bold' : (w.ready ? 'solar:verified-check-bold' : 'solar:lock-keyhole-minimalistic-bold')" width="14"></iconify-icon>
                                            <span x-text="w.signed ? 'Signed' : (w.ready ? 'Sign off' : 'Offices pending')"></span>
                                        </button>
                                    </div>
                                </template>
                                <div x-show="!withdrawals.length" x-cloak class="py-7 text-center text-[12.5px] text-slate-400">
                                    No withdrawal or transfer is awaiting a School Head signature.
                                </div>
                            </div>
                            <div class="flex items-start gap-2.25 bg-[#fffbeb] px-5 py-2.75">
                                <iconify-icon icon="solar:info-circle-linear" width="14" class="mt-0.5 flex-none text-[#a16207]"></iconify-icon>
                                <div class="text-[10.5px] leading-relaxed text-[#a16207]">Your signature clears the School Head office only. The Registrar completes the withdrawal and handles the school-to-school records transfer.</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ============ CLEARANCE MONITORING (read-only) ============ --}}
                <div x-show="screen === 'monitoring'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4 dark:border-slate-700 dark:bg-slate-900">
                        <iconify-icon icon="solar:eye-scan-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">
                            <strong>This page is read-only.</strong> The School Head does not clear another department here —
                            the responsible office clears its own requirement. Use <em>Remind</em> to surface a pending item on
                            that office's queue, or approve an exception if the case warrants one.
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="f in monitorFilters" :key="f">
                            <button @click="monitorFilter = f" :class="monitorFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <select x-model="levelFilter" class="h-8.5 rounded-full border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-600 outline-none dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <option value="All">All grade levels</option>
                            <template x-for="g in options.grade_levels" :key="g">
                                <option :value="g" x-text="g"></option>
                            </template>
                        </select>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400" x-text="monitorCountLabel"></span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-235 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                        <template x-for="(label, key) in offices" :key="key">
                                            <th class="px-2 py-2.75 text-center text-[10px] font-bold uppercase tracking-[.05em] text-slate-400" x-text="label"></th>
                                        </template>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Held up at</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Overall</th>
                                        <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="l in monitorRows" :key="l.id">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white" x-text="l.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="l.student_no + ' · ' + l.level_label"></div>
                                            </td>
                                            <template x-for="o in l.clearance.offices" :key="o.key">
                                                <td class="px-2 py-3 text-center">
                                                    <span :title="o.label + ' — ' + o.status_label + (o.reason ? ': ' + o.reason : '')" class="inline-flex h-6 w-6 items-center justify-center rounded-full" :style="'background:' + o.bg">
                                                        <iconify-icon :icon="o.cleared ? 'solar:check-circle-bold' : 'solar:clock-circle-bold'" width="13" :style="'color:' + o.fg"></iconify-icon>
                                                    </span>
                                                </td>
                                            </template>
                                            <td class="max-w-50 px-3 py-3 text-[11.5px]" :style="'color:' + (l.clearance.pending.length ? '#b91c1c' : '#15803d')" x-text="l.clearance.held_up_at"></td>
                                            <td class="px-3 py-3 text-right">
                                                <span class="rounded-full px-2.75 py-1 text-[11px] font-bold" :style="'background:' + l.clearance.bg + ';color:' + l.clearance.fg" x-text="l.clearance.label"></span>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <button
                                                    x-show="l.clearance.pending.length"
                                                    @click="remind(l)"
                                                    :disabled="busy"
                                                    class="inline-flex h-7.5 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.75 text-[11px] font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300"
                                                    title="Surface this on the pending office's own queue. It changes no clearance."
                                                >
                                                    <iconify-icon icon="solar:bell-bing-bold" width="13"></iconify-icon>Remind
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div x-show="!monitorRows.length" x-cloak class="px-5 py-9 text-center text-[12.5px] text-slate-400">
                            <template x-if="!learners.length">
                                <div>No learners are enrolled for this school year within your grade-level responsibility. They appear here once the Registrar enrolls and sections them.</div>
                            </template>
                            <template x-if="learners.length">
                                <div>No learners match this filter.</div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- ============ ACADEMIC COMPLETION ============ --}}
                <div x-show="screen === 'academics'" x-cloak class="flex flex-col gap-3.5">
                    <div class="rpt-card flex flex-wrap items-center gap-3.5 bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:diploma-verified-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">
                            Completion status only — the School Head does not encode or edit grades. Class Advisers encode
                            <strong>final grades</strong>, finalized at the end of the school year, or at the end of each
                            <strong>term</strong> for Senior High — three terms a school year. There is no quarterly or semestral encoding.
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <template x-for="c in [
                            { label: 'Learners', value: academics.total, color: '#0d4c8f' },
                            { label: 'All records submitted', value: academics.submitted, color: '#15803d' },
                            { label: 'Records incomplete', value: academics.incomplete, color: '#c2410c' },
                            { label: 'Adviser sign-off pending', value: academics.adviser_pending, color: '#b91c1c' },
                        ]" :key="c.label">
                            <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400" x-text="c.label"></div>
                                <div class="mt-1.75 text-xl font-bold" :style="'color:' + c.color" x-text="c.value"></div>
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="f in academicFilters" :key="f">
                            <button @click="academicFilter = f" :class="academicFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <select x-model="levelFilter" class="h-8.5 rounded-full border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-600 outline-none dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <option value="All">All grade levels</option>
                            <template x-for="g in options.grade_levels" :key="g">
                                <option :value="g" x-text="g"></option>
                            </template>
                        </select>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-215 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Cycle</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Final grades</th>
                                        <th class="px-3 py-2.75 text-center text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Adviser</th>
                                        <th class="px-5 py-2.75 text-center text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Clearance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in academicRows" :key="r.student_id">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white" x-text="r.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="r.student_no + ' · ' + r.level_label"></div>
                                            </td>
                                            <td class="px-3 py-3 text-[11.5px] text-slate-500 dark:text-slate-400" x-text="r.term_based ? 'Term' : 'School Year'"></td>
                                            <td class="px-3 py-3">
                                                <div class="flex flex-wrap gap-1.5">
                                                    <template x-for="t in r.terms" :key="t.term">
                                                        <span class="rounded-full px-2 py-0.5 text-[10.5px] font-bold" :style="'background:' + t.status_bg + ';color:' + t.status_fg" x-text="(r.term_based ? t.short + ': ' : '') + t.status_label"></span>
                                                    </template>
                                                </div>
                                            </td>
                                            <td class="px-3 py-3 text-center">
                                                <iconify-icon :icon="r.adviser_signed ? 'solar:check-circle-bold' : 'solar:clock-circle-bold'" width="16" :style="'color:' + (r.adviser_signed ? '#15803d' : '#b91c1c')"></iconify-icon>
                                            </td>
                                            <td class="px-5 py-3 text-center">
                                                <iconify-icon :icon="r.clearance_complete ? 'solar:check-circle-bold' : 'solar:clock-circle-bold'" width="16" :style="'color:' + (r.clearance_complete ? '#15803d' : '#b91c1c')"></iconify-icon>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div x-show="!academicRows.length" x-cloak class="px-5 py-9 text-center text-[12.5px] text-slate-400">
                            <template x-if="!academics.total">
                                <div>No learners are enrolled for this school year within your responsibility. Academic completion appears once Class Advisers begin encoding final grades.</div>
                            </template>
                            <template x-if="academics.total">
                                <div>No learners match this filter.</div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- ============ SCHOOL HEAD CLEARANCE ============ --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:verified-check-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">
                            Yours is the <strong>7th and final</strong> sign-off. A learner becomes signable only when all
                            <strong><span x-text="precedingCount"></span> preceding offices</strong> have cleared —
                            <span x-text="Object.values(offices).join(', ')"></span>.
                            There is no override here: where an office is genuinely stuck, approve its exception on the
                            Approvals screen so that office can clear its own requirement.
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="f in clearanceFilters" :key="f">
                            <button @click="clearanceFilter = f" :class="clearanceFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <select x-model="levelFilter" class="h-8.5 rounded-full border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-600 outline-none dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">
                            <option value="All">All grade levels</option>
                            <template x-for="g in options.grade_levels" :key="g">
                                <option :value="g" x-text="g"></option>
                            </template>
                        </select>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400" x-text="clearanceProgressLabel"></span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-215 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="bg-[#f8fafc] dark:bg-slate-900">
                                        <th class="px-5 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Learner</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Clearance cycle</th>
                                        <th class="px-3 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Preceding offices</th>
                                        <th class="px-3 py-2.75 text-left text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Status / reason</th>
                                        <th class="px-5 py-2.75 text-right text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Sign-off</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="l in clearanceRows" :key="l.id">
                                        <tr class="border-t border-slate-100 dark:border-slate-700">
                                            <td class="px-5 py-3">
                                                <div class="font-semibold text-slate-900 dark:text-white" x-text="l.name"></div>
                                                <div class="mt-0.25 text-[11px] text-slate-400" x-text="l.student_no + ' · ' + l.level_label"></div>
                                                <template x-if="l.open_escalations.length">
                                                    <div class="mt-0.75 text-[10.5px] font-semibold text-[#a16207]" x-text="'Exception awaiting your decision: ' + l.open_escalations.join(', ')"></div>
                                                </template>
                                            </td>
                                            <td class="px-3 py-3 text-[11.5px] text-slate-500 dark:text-slate-400" x-text="l.clearance.cycle.cycle_label"></td>
                                            <td class="px-3 py-3 text-right text-[13px] font-bold" :style="'color:' + (l.clearance.can_sign ? '#15803d' : '#c2410c')" x-text="l.clearance.progress_label"></td>
                                            <td class="max-w-70 px-3 py-3">
                                                <span class="rounded-full px-2.5 py-0.5 text-[10.5px] font-bold" :style="'background:' + l.clearance.bg + ';color:' + l.clearance.fg" x-text="l.clearance.label"></span>
                                                <div class="mt-1 text-[11px] leading-relaxed text-slate-400" x-text="l.clearance.reason || (l.clearance.signed_at ? 'Signed ' + l.clearance.signed_at + (l.clearance.signed_by ? ' by ' + l.clearance.signed_by : '') : '')"></div>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <template x-if="l.clearance.state === 'cleared'">
                                                    <button @click="openRevert(l)" class="inline-flex h-8 min-w-30 items-center justify-center gap-1.5 rounded-full border border-[#bbf7d0] bg-[#f0fdf4] px-3.25 text-[11.5px] font-bold text-[#15803d] cursor-pointer" title="Withdraw the School Head sign-off">
                                                        <iconify-icon icon="solar:check-read-bold" width="14"></iconify-icon>Signed
                                                    </button>
                                                </template>
                                                <template x-if="l.clearance.state !== 'cleared'">
                                                    <button
                                                        @click="openSign(l)"
                                                        :disabled="busy"
                                                        :class="l.clearance.can_sign ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white cursor-pointer' : 'border-slate-200 bg-slate-50 text-slate-400 cursor-not-allowed dark:border-slate-600 dark:bg-slate-900'"
                                                        class="inline-flex h-8 min-w-30 items-center justify-center gap-1.5 rounded-full border px-3.25 text-[11.5px] font-bold"
                                                        :title="l.clearance.can_sign ? 'Issue the School Head sign-off' : l.clearance.reason"
                                                    >
                                                        <iconify-icon :icon="l.clearance.can_sign ? 'solar:verified-check-bold' : 'solar:lock-keyhole-minimalistic-bold'" width="14"></iconify-icon>
                                                        <span x-text="l.clearance.can_sign ? 'Sign off' : 'Offices pending'"></span>
                                                    </button>
                                                </template>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div x-show="!clearanceRows.length" x-cloak class="px-5 py-9 text-center text-[12.5px] text-slate-400">
                            <template x-if="!learners.length">
                                <div>No learners are enrolled for this school year within your grade-level responsibility.</div>
                            </template>
                            <template x-if="learners.length">
                                <div>No learners match this filter.</div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- ============ APPROVALS & ESCALATIONS ============ --}}
                <div x-show="screen === 'escalations'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:shield-user-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f]">
                            <strong>Approval authorises; it does not execute.</strong> Approving a fine waiver does not waive the
                            charge — Accounting still records that. What your decision does is put the authorisation, with your
                            reason, permanently on the record so the responsible office can clear its own requirement.
                            Every decision is logged with your name, the time, the learner and the amount involved.
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="f in escFilters" :key="f">
                            <button @click="escFilter = f" :class="escFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="h-8.5 rounded-full border px-3.5 text-xs font-semibold cursor-pointer" x-text="f"></button>
                        </template>
                        <span class="flex-1"></span>
                        <span class="text-xs text-slate-400" x-text="escRows.length + ' of ' + escalations.length + ' requests'"></span>
                    </div>

                    <div class="flex flex-col gap-3">
                        <template x-for="e in escRows" :key="e.id">
                            <div class="overflow-hidden rounded-xl border bg-white dark:bg-slate-800" :style="'border-color:' + (e.pending ? '#dbeafe' : '#e2e8f0')">
                                <div class="flex flex-wrap items-start gap-4 px-5 py-4">
                                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-[10px]" :style="'background:' + (e.pending ? '#eff6ff' : '#f8fafc')">
                                        <iconify-icon icon="solar:shield-user-bold" width="17" :style="'color:' + (e.pending ? '#0d4c8f' : '#94a3b8')"></iconify-icon>
                                    </div>
                                    <div class="min-w-60 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-[13.5px] font-bold text-slate-900 dark:text-white" x-text="e.kind_label"></span>
                                            <span class="rounded-full px-2 py-0.5 text-[10.5px] font-bold" :style="'background:' + e.status_bg + ';color:' + e.status_fg" x-text="e.status_label"></span>
                                            <template x-if="e.awaiting_department">
                                                <span class="rounded-full bg-[#fffbeb] px-2 py-0.5 text-[10.5px] font-bold text-[#a16207]">Awaiting the office to apply it</span>
                                            </template>
                                        </div>
                                        <div class="mt-1 text-[11.5px] text-slate-400">
                                            <span x-text="e.reference"></span> ·
                                            <span x-text="e.name"></span> ·
                                            <span x-text="e.level_label"></span> ·
                                            raised by <span x-text="e.requested_by || e.department_label"></span>
                                            (<span x-text="e.department_label"></span>)
                                            <span x-show="e.requested_at"> · <span x-text="e.requested_at"></span></span>
                                        </div>
                                        <div class="mt-2 rounded-lg bg-[#f8fafc] px-3 py-2.5 text-[12px] leading-relaxed text-slate-600 dark:bg-slate-900 dark:text-slate-300" x-text="e.reason"></div>

                                        <template x-if="e.decision_reason">
                                            <div class="mt-2 border-l-2 border-slate-200 pl-3 text-[11.5px] leading-relaxed text-slate-500 dark:text-slate-400">
                                                <strong x-text="e.status_label"></strong>
                                                <span x-show="e.decided_by"> by <span x-text="e.decided_by"></span></span>
                                                <span x-show="e.decided_at"> · <span x-text="e.decided_at"></span></span>
                                                <div class="mt-0.5" x-text="e.decision_reason"></div>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="min-w-32 flex-none text-right">
                                        <div class="text-[10px] font-bold uppercase tracking-[.05em] text-slate-400">Amount</div>
                                        <div class="mt-0.5 text-[15px] font-bold text-slate-900 dark:text-white" x-text="e.amount_label"></div>
                                        <a x-show="e.has_attachment" :href="escAttachment(e)" target="_blank" class="mt-2 inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 no-underline dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                            <iconify-icon icon="solar:paperclip-linear" width="13"></iconify-icon>View attachment
                                        </a>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-[#f8fafc] px-5 py-3 dark:border-slate-700 dark:bg-slate-900">
                                    <div class="text-[10.5px] text-slate-400" x-text="e.pending ? 'Your decision is recorded against ' + e.reference + ' and returned to ' + e.department_label + '.' : e.reference + ' · decided under School Head authority'"></div>
                                    <div class="flex flex-none gap-2">
                                        <template x-if="e.pending">
                                            <div class="flex gap-2">
                                                <button @click="openDecision(e, 'decline')" class="flex h-8.5 items-center gap-1.5 rounded-lg border border-[#fecaca] bg-white px-3.25 text-xs font-semibold text-[#b91c1c] cursor-pointer">
                                                    <iconify-icon icon="solar:close-circle-bold" width="14"></iconify-icon>Decline
                                                </button>
                                                <button @click="openDecision(e, 'approve')" class="flex h-8.5 items-center gap-1.5 rounded-lg border-none bg-[#15803d] px-3.5 text-xs font-semibold text-white cursor-pointer">
                                                    <iconify-icon icon="solar:check-read-bold" width="14"></iconify-icon>Approve
                                                </button>
                                            </div>
                                        </template>
                                        <template x-if="!e.pending && !e.acted">
                                            <button @click="openDecision(e, 'reopen')" class="flex h-8.5 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.25 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                                <iconify-icon icon="solar:undo-left-round-bold" width="14"></iconify-icon>Reopen
                                            </button>
                                        </template>
                                        <template x-if="e.acted">
                                            <span class="flex h-8.5 items-center gap-1.5 rounded-lg bg-[#f0fdf4] px-3.25 text-xs font-semibold text-[#15803d]">
                                                <iconify-icon icon="solar:check-read-bold" width="14"></iconify-icon>Applied by the office
                                            </span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div x-show="!escRows.length" x-cloak class="rounded-xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center dark:border-slate-600 dark:bg-slate-800">
                            <iconify-icon icon="solar:shield-check-linear" width="30" class="text-slate-300"></iconify-icon>
                            <div class="mt-2 text-[13px] font-semibold text-slate-500 dark:text-slate-400">Nothing needs your authority</div>
                            <div class="mx-auto mt-1 max-w-140 text-[11.5px] leading-relaxed text-slate-400">
                                Departments raise a request here when something is above their own authority — a library fine
                                waiver, an approved payment extension, a sanction lift. None has been raised
                                <span x-show="escFilter !== 'All'">under this filter</span> for this school year.
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ============ REPORTS ============ --}}
                <div x-show="screen === 'reports'" x-cloak class="flex flex-col gap-3.5">
                    <x-panel-loader
                        when="screen === 'reports' && reportMetaBusy && !reportMetaLoaded"
                        failed="screen === 'reports' && reportMetaFailed"
                        retry="ensureReportMetadata(true)"
                        label="Loading report options…"
                        note="Report choices and filters are read live when this screen opens."
                        :rows="4"
                    />
                    <div x-show="screen === 'reports' && reportMetaLoaded" class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-center gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] px-5 py-4">
                        <iconify-icon icon="solar:chart-square-bold" width="20" class="flex-none text-mmsc-blue"></iconify-icon>
                        <div class="min-w-60 flex-1 text-[11.5px] leading-relaxed text-[#1e3a5f] dark:text-slate-200">
                            Eight live reports for S.Y. <span x-text="reportMeta.academic_year"></span> ·
                            <span x-text="reportMeta.scope_label || 'Whole school'"></span>. Enrollment reports count registered learners;
                            the admission pipeline counts applications separately. Empty datasets are explained rather than exported.
                        </div>
                        <select x-show="reportSupports('grade_level')" x-model="reportGradeFilter" @change="reportFilterChanged(true)" aria-label="Filter by grade level" class="rpt-select max-w-48 flex-none">
                            <option value="All">All grade levels</option>
                            <template x-for="g in reportMeta.grade_levels" :key="g">
                                <option :value="g" x-text="g"></option>
                            </template>
                        </select>
                        <select x-show="reportSupports('section')" x-model="reportSectionFilter" @change="reportFilterChanged()" aria-label="Filter by section" class="rpt-select max-w-52 flex-none">
                            <option value="All">All sections</option>
                            <template x-for="section in reportMeta.sections" :key="section.id"><option :value="section.id" x-text="section.label"></option></template>
                        </select>
                        <select x-show="reportSupports('strand') && (reportGradeFilter === 'All' || ['Grade 11', 'Grade 12'].includes(reportGradeFilter))" x-model="reportStrandFilter" @change="reportFilterChanged()" aria-label="Filter by strand" class="rpt-select max-w-48 flex-none">
                            <option value="All">All strands</option>
                            <template x-for="strand in reportMeta.strands" :key="strand">
                                <option :value="strand" x-text="strand"></option>
                            </template>
                        </select>
                        <select x-show="reportSupports('status')" x-model="reportStatusFilter" @change="reportFilterChanged()" aria-label="Filter by status" class="rpt-select max-w-60 flex-none">
                            <option value="All" x-text="selectedReport?.status_label || 'All statuses'"></option>
                            <template x-for="status in reportStatusOptions" :key="status.key"><option :value="status.key" x-text="status.label"></option></template>
                        </select>
                        <label x-show="reportSupports('only_holds')" class="rpt-check"><input type="checkbox" x-model="reportOnlyHolds" @change="reportFilterChanged()" class="accent-mmsc-blue focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">Only learners with a hold</label>
                        <label x-show="reportSupports('show_all')" class="rpt-check"><input type="checkbox" x-model="reportShowAll" @change="reportFilterChanged()" class="accent-mmsc-blue focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">Show all learners</label>
                        <label x-show="reportSupports('hide_empty_grades')" class="rpt-check"><input type="checkbox" x-model="reportHideEmpty" @change="reportFilterChanged()" class="accent-mmsc-blue focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">Hide empty grades</label>
                        <template x-if="reportFilterChips.length">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <template x-for="chip in reportFilterChips" :key="chip"><span class="rpt-chip" x-text="chip"></span></template>
                                <button type="button" @click="resetReportFilters(); reportFilterChanged()" class="rpt-link-btn">Reset filters</button>
                            </div>
                        </template>
                    </div>

                    <div class="rpt-card p-4">
                        <label class="flex max-w-3xl flex-col gap-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Choose a report</span>
                            <select x-model="reportChoice" @change="reportSelectionChanged()" aria-label="Choose a report" class="rpt-select h-10 max-w-3xl text-sm">
                                <template x-for="group in reportMeta.groups" :key="group.label">
                                    <optgroup :label="group.label">
                                        <template x-for="rep in group.reports" :key="rep.key">
                                            <option :value="rep.key" x-text="rep.label"></option>
                                        </template>
                                    </optgroup>
                                </template>
                            </select>
                        </label>
                        <div x-show="selectedReport" class="mt-2 text-[11.5px] text-slate-400" x-text="selectedReport ? selectedReport.note : ''"></div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <button type="button" @click="previewSelectedReport()" :disabled="reportPreviewBusy || !selectedReport" class="rpt-btn">
                                <iconify-icon icon="solar:eye-bold" width="15"></iconify-icon>Preview
                            </button>
                            <button type="button" @click="generate(selectedReport)" :disabled="busy || !selectedReport" class="rpt-btn rpt-btn-primary">
                                <iconify-icon icon="solar:file-text-bold" width="15"></iconify-icon><span x-text="reportMeta.pdf_available ? 'Download PDF' : 'Open printable'"></span>
                            </button>
                            <a x-show="reportMeta.pdf_available && selectedReport" :href="canOpenPrintable ? printUrl(selectedReport) : '#'" :aria-disabled="!canOpenPrintable" :tabindex="canOpenPrintable ? 0 : -1" @click="if (!canOpenPrintable) $event.preventDefault(); clearReportNotices()" :class="{ 'pointer-events-none cursor-not-allowed opacity-50': !canOpenPrintable }" target="_blank" class="rpt-btn no-underline">
                                <iconify-icon icon="solar:printer-minimalistic-bold" width="15"></iconify-icon>Open printable
                            </a>
                            <a x-show="selectedReport" :href="canDownloadExcel ? reportExcelUrl(selectedReport) : '#'" :aria-disabled="!canDownloadExcel" :tabindex="canDownloadExcel ? 0 : -1" @click="if (!canDownloadExcel) $event.preventDefault(); clearReportNotices()" :class="{ 'pointer-events-none cursor-not-allowed opacity-50': !canDownloadExcel }" class="rpt-btn no-underline">
                                <iconify-icon icon="solar:table-bold" width="15"></iconify-icon>Download Excel
                            </a>
                        </div>
                        <div x-show="selectedReport && !reportMeta.pdf_available" class="mt-2 text-[10.5px] text-slate-500">Chromium is unavailable on this server; open the printable version and use Print / Save as PDF.</div>
                        <div x-show="reportPreviewBusy && !reportPreview" class="mt-4 animate-pulse space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-900" role="status" aria-label="Loading report preview"><div class="h-3 w-1/3 rounded bg-slate-200 dark:bg-slate-700"></div><div class="h-3 w-full rounded bg-slate-200 dark:bg-slate-700"></div><div class="h-3 w-4/5 rounded bg-slate-200 dark:bg-slate-700"></div></div>
                        <div x-show="reportPreviewFailed" role="alert" class="rpt-alert rpt-alert-red mt-4">Could not load the preview. Try again.</div>
                        <template x-if="reportPreview">
                            <div class="rpt-card mt-4" :class="reportPreviewBusy ? 'opacity-60' : 'opacity-100'">
                                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-3 py-2.5 dark:border-slate-700 dark:bg-slate-900">
                                    <div>
                                        <div class="text-xs font-bold text-slate-800 dark:text-slate-100"><span x-text="reportPreview.title"></span> · S.Y. <span x-text="reportPreview.academic_year"></span></div>
                                        <div x-show="reportPreview.counted_at" class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">Counted live at <span x-text="reportPreview.counted_at"></span></div>
                                    </div>
                                    <button type="button" @click="previewSelectedReport()" class="rpt-link-btn">Refresh</button>
                                </div>
                                <div class="p-3">
                                    <div x-show="reportPreview.scope_label || reportPreview.filters" class="mb-3 text-[10.5px] text-slate-600 dark:text-slate-300">
                                        <span x-text="reportPreview.scope_label || reportMeta.scope_label || 'Whole school'"></span>
                                        <span x-show="reportPreview.filters"> · <span x-text="reportPreview.filters"></span></span>
                                    </div>
                                    <div x-show="reportPreview.reconciliation" class="rpt-alert mb-3" :class="reportPreview.reconciliation?.ok ? 'rpt-alert-green' : 'rpt-alert-red'">
                                        <span x-show="reportPreview.reconciliation?.ok" aria-hidden="true">✓ </span>
                                        <span x-show="!reportPreview.reconciliation?.ok">Reconciliation warning: </span>
                                        <span x-text="reportPreview.reconciliation?.ok ? reportPreview.reconciliation.message : (reportPreview.reconciliation?.errors || []).join(' ')"></span>
                                    </div>
                                    <div x-show="reportPreview.term_warning" class="rpt-alert rpt-alert-amber mb-3" x-text="reportPreview.term_warning"></div>
                                    <template x-if="reportPreview.empty">
                                        <div class="flex min-h-44 flex-col items-center justify-center gap-2 px-4 py-8 text-center">
                                            <iconify-icon icon="solar:document-text-linear" width="30" class="text-slate-400 dark:text-slate-500"></iconify-icon>
                                            <p class="m-0 max-w-2xl text-sm text-slate-600 dark:text-slate-300" x-text="reportPreview.empty_message"></p>
                                        </div>
                                    </template>
                                <template x-if="!reportPreview.empty">
                                    <div class="p-3">
                                        <div class="mb-3 flex flex-wrap gap-2">
                                            <template x-for="(stat, index) in reportPreview.summary" :key="index">
                                                <div class="rpt-chip"><span x-text="stat.label + ': '"></span><strong x-text="stat.value"></strong></div>
                                            </template>
                                        </div>
                                        <template x-if="reportPreview.key === 'enrollment-summary'">
                                            <div>
                                                <div class="mb-3 grid gap-2 lg:grid-cols-3">
                                                    <div class="rpt-tile"><div class="mb-1 text-[10px] font-bold text-slate-700 dark:text-slate-200">Officially vs temporarily enrolled</div><svg viewBox="0 0 220 34" class="h-10 w-full"><rect x="0" y="3" :width="220 * reportRatio(reportPreview.totals.official, reportPreview.totals.enrolled)" height="13" fill="#0d4c8f"></rect><rect :x="220 * reportRatio(reportPreview.totals.official, reportPreview.totals.enrolled)" y="3" :width="220 * reportRatio(reportPreview.totals.temporary, reportPreview.totals.enrolled)" height="13" fill="#f59e0b"></rect><text x="0" y="31" class="fill-slate-700 dark:fill-slate-200" font-size="9" x-text="'Official: ' + reportPreview.totals.official + ' · Temporary: ' + reportPreview.totals.temporary"></text></svg></div>
                                                    <div class="rpt-tile"><div class="mb-1 text-[10px] font-bold text-slate-700 dark:text-slate-200">Enrollment by sex</div><svg viewBox="0 0 220 40" class="h-10 w-full"><text x="0" y="13" class="fill-slate-700 dark:fill-slate-200" font-size="9">Male</text><rect x="48" y="4" :width="150 * reportRatio(reportPreview.totals.male, reportPreview.totals.enrolled)" height="11" fill="#2563eb"></rect><text x="202" y="13" class="fill-slate-700 dark:fill-slate-200" font-size="9" text-anchor="end" x-text="reportPreview.totals.male"></text><text x="0" y="33" class="fill-slate-700 dark:fill-slate-200" font-size="9">Female</text><rect x="48" y="24" :width="150 * reportRatio(reportPreview.totals.female, reportPreview.totals.enrolled)" height="11" fill="#14b8a6"></rect><text x="202" y="33" class="fill-slate-700 dark:fill-slate-200" font-size="9" text-anchor="end" x-text="reportPreview.totals.female"></text></svg></div>
                                                    <div class="rpt-tile"><div class="mb-1 text-[10px] font-bold text-slate-700 dark:text-slate-200">Enrollment by grade</div><div class="max-h-40 overflow-y-auto"><template x-for="grade in reportPreview.charts.grades" :key="grade.label"><div class="grid grid-cols-[52px_1fr_24px] items-center gap-1 text-[9px] text-slate-600 dark:text-slate-300"><span x-text="grade.label.replace('Grade ', 'G')"></span><svg viewBox="0 0 150 10" class="h-2.5 w-full"><rect x="0" y="1" :width="150 * reportRatio(grade.count, reportGradeMax())" height="8" fill="#0d4c8f"></rect></svg><strong class="text-right tabular-nums" x-text="grade.count"></strong></div></template></div></div>
                                                </div>
                                                <template x-if="reportPreview.sex_recorded"><div class="mb-2 text-[10px] text-slate-500 dark:text-slate-400">Sex recorded for all learners.</div></template>
                                                <div class="rpt-scroll">
                                                    <table class="rpt-table">
                                                        <thead><tr><template x-for="column in reportPreview.columns" :key="column"><th class="whitespace-nowrap" :class="column === 'Grade / strand' ? 'w-[28%]' : 'num w-[10%]'" x-text="column"></th></template></tr></thead>
                                                        <tbody><template x-for="(row, rowIndex) in reportPreview.summary_rows" :key="rowIndex"><tr :class="row.kind === 'band_header' ? 'rpt-band' : (row.kind === 'grand_total' ? 'rpt-grand' : (row.kind === 'band_total' ? 'rpt-total' : ''))">
                                                            <td x-show="row.kind === 'band_header'" :colspan="reportPreview.columns.length" x-text="row.label"></td>
                                                            <td x-show="row.kind !== 'band_header'" class="whitespace-nowrap" :class="row.kind === 'strand' ? 'pl-7 text-slate-500 dark:text-slate-400' : ''" x-text="row.kind === 'strand' ? '↳ ' + row.label : row.label"></td>
                                                            <td x-show="row.kind !== 'band_header'" class="num"><button type="button" @click="openReportCell(reportCellFilter(row, 'enrollment_status', 'officially_enrolled'), row.label + ' · Officially enrolled')" :disabled="!(Number(row.official) > 0)" class="rpt-cell" x-text="Number(row.official) > 0 ? row.official : '—'"></button></td>
                                                            <td x-show="row.kind !== 'band_header'" class="num"><button type="button" @click="openReportCell(reportCellFilter(row, 'enrollment_status', 'temporarily_enrolled'), row.label + ' · Temporarily enrolled')" :disabled="!(Number(row.temporary) > 0)" class="rpt-cell-amber" x-text="Number(row.temporary) > 0 ? row.temporary : '—'"></button></td>
                                                            <td x-show="row.kind !== 'band_header'" class="num"><button type="button" @click="openReportCell(row.filter || {}, row.label + ' · Total enrolled')" :disabled="!(Number(row.enrolled) > 0)" class="rpt-cell-plain" x-text="Number(row.enrolled) > 0 ? row.enrolled : '—'"></button></td>
                                                            <td x-show="row.kind !== 'band_header'" class="num"><button type="button" @click="openReportCell(reportCellFilter(row, 'gender', 'male'), row.label + ' · Male')" :disabled="!(Number(row.male) > 0)" class="rpt-cell-plain" x-text="Number(row.male) > 0 ? row.male : '—'"></button></td>
                                                            <td x-show="row.kind !== 'band_header'" class="num"><button type="button" @click="openReportCell(reportCellFilter(row, 'gender', 'female'), row.label + ' · Female')" :disabled="!(Number(row.female) > 0)" class="rpt-cell-plain" x-text="Number(row.female) > 0 ? row.female : '—'"></button></td>
                                                            <td x-show="row.kind !== 'band_header' && !reportPreview.sex_recorded" class="num"><button type="button" @click="openReportCell(reportCellFilter(row, 'gender', 'unrecorded'), row.label + ' · Sex not recorded')" :disabled="!(Number(row.unrecorded) > 0)" class="rpt-cell-plain" x-text="Number(row.unrecorded) > 0 ? row.unrecorded : '—'"></button></td>
                                                            <td x-show="row.kind !== 'band_header'" class="num" x-text="Number(row.enrolled) > 0 ? Number(row.percent).toFixed(1) + '%' : '—'"></td>
                                                        </tr></template></tbody>
                                                    </table>
                                                </div>
                                                <div class="mt-3 grid gap-3 md:grid-cols-2"><template x-for="panel in reportPreview.summary_panels" :key="panel.key"><div class="rpt-card"><div class="rpt-card-title" x-text="panel.title"></div><table class="rpt-table"><thead><tr><th>Category</th><th class="num">Count</th><th class="num" x-text="panel.share_label"></th></tr></thead><tbody><template x-for="item in panel.rows" :key="item.key"><tr :class="item.total ? 'rpt-total' : ''"><td x-text="item.label"></td><td class="num"><button type="button" @click="openReportCell(item.filter || {}, item.label)" :disabled="!(Number(item.count) > 0)" class="rpt-cell" x-text="Number(item.count) > 0 ? item.count : '—'"></button></td><td class="num" x-text="Number(item.count) > 0 ? Number(item.percent).toFixed(1) + '%' : '—'"></td></tr></template></tbody></table></div></template></div>
                                            </div>
                                        </template>
                                        <template x-if="reportPreview.key === 'section-occupancy'">
                                            <div>
                                                <div x-show="reportPreview.readiness" class="rpt-alert mb-3" :class="reportPreview.readiness?.ready ? 'rpt-alert-green' : 'rpt-alert-amber'">
                                                    <span x-text="reportReadinessText()"></span>
                                                </div>
                                                <div class="mb-3 grid grid-cols-2 gap-2 lg:grid-cols-4">
                                                    <div class="rpt-tile"><div class="rpt-tile-label">Unassigned</div><div class="rpt-tile-value" x-text="reportPreview.totals.unassigned"></div></div>
                                                    <div class="rpt-tile"><div class="rpt-tile-label">In draft sections</div><div class="rpt-tile-value" x-text="reportPreview.totals.in_draft"></div></div>
                                                    <div class="rpt-tile"><div class="rpt-tile-label">In finalized sections</div><div class="rpt-tile-value" x-text="reportPreview.totals.in_finalized"></div></div>
                                                    <div class="rpt-tile"><div class="rpt-tile-label">Total enrolled</div><div class="rpt-tile-value" x-text="reportPreview.totals.enrolled"></div></div>
                                                </div>
                                                <div class="rpt-scroll"><table class="rpt-table">
                                                    <thead><tr><template x-for="column in reportPreview.columns" :key="column"><th class="whitespace-nowrap" :class="['Capacity','Assigned','Open seats','Male','Female'].includes(column) ? 'num' : ''" x-text="column"></th></template></tr></thead>
                                                    <tbody><template x-for="section in reportPreview.section_rows" :key="section.section_id"><tr>
                                                        <td x-text="section.grade"></td><td x-text="section.strand || '—'"></td><td x-text="section.section"></td><td x-text="section.adviser"></td>
                                                        <td class="num" x-text="section.capacity"></td><td class="num" x-text="section.assigned"></td><td class="num" x-text="section.open_seats"></td>
                                                        <td><span class="mr-1 inline-block h-1.5 w-16 overflow-hidden rounded bg-slate-200 align-middle dark:bg-slate-700"><span class="block h-full bg-blue-700" :style="'width:' + Math.min(100, section.occupancy) + '%'"></span></span><span x-text="Number(section.occupancy).toFixed(1) + '%'"></span></td>
                                                        <td class="num" x-text="section.male"></td><td class="num" x-text="section.female"></td>
                                                        <td><span :class="section.state === 'Draft' ? 'rpt-pill rpt-pill-amber' : 'rpt-pill rpt-pill-green'" x-text="section.state"></span></td>
                                                        <td><div class="flex flex-wrap gap-1"><template x-for="flag in section.flags" :key="flag"><span :class="reportFlagClass(flag)" x-text="flag"></span></template></div></td>
                                                    </tr></template>
                                                    <tr class="rpt-grand"><td colspan="4">Total</td><td class="num" x-text="reportPreview.totals.capacity"></td><td class="num" x-text="reportPreview.totals.assigned"></td><td class="num" x-text="reportPreview.totals.open_seats"></td><td>—</td><td class="num" x-text="reportPreview.totals.male"></td><td class="num" x-text="reportPreview.totals.female"></td><td colspan="2"></td></tr>
                                                    </tbody>
                                                </table></div>
                                                <div class="rpt-card mt-3"><div class="rpt-card-title">Subtotals by grade and strand</div><table class="rpt-table"><thead><tr><th>Grade / strand</th><th class="num">Capacity</th><th class="num">Assigned</th><th class="num">Open seats</th><th class="num">Male</th><th class="num">Female</th></tr></thead><tbody>
                                                    <template x-for="rollup in reportPreview.rollups" :key="rollup.grade + rollup.strand"><tr><td x-text="rollup.grade + (rollup.strand ? ' · ' + rollup.strand : '')"></td><td class="num" x-text="rollup.capacity"></td><td class="num" x-text="rollup.assigned"></td><td class="num" x-text="rollup.open_seats"></td><td class="num" x-text="rollup.male"></td><td class="num" x-text="rollup.female"></td></tr></template>
                                                    <template x-for="rollup in reportPreview.grade_rollups" :key="rollup.grade"><tr class="rpt-total"><td x-text="rollup.section"></td><td class="num" x-text="rollup.capacity"></td><td class="num" x-text="rollup.assigned"></td><td class="num" x-text="rollup.open_seats"></td><td class="num" x-text="rollup.male"></td><td class="num" x-text="rollup.female"></td></tr></template>
                                                </tbody></table></div>
                                                <div x-show="reportPreview.unassigned_learners?.length" class="rpt-scroll mt-3"><div class="rpt-card-title">Unassigned learners and placement reason</div><table class="rpt-table"><thead><tr><th>Learner</th><th>Student No.</th><th>Grade</th><th>Strand</th><th>Placement reason</th></tr></thead><tbody><template x-for="learner in reportPreview.unassigned_learners" :key="learner.student_no"><tr><td x-text="learner.name"></td><td x-text="learner.student_no"></td><td x-text="learner.grade"></td><td x-text="learner.strand || '—'"></td><td x-text="learner.reason"></td></tr></template></tbody></table></div>
                                            </div>
                                        </template>
                                        <template x-if="reportPreview.key === 'clearance'">
                                            <div>
                                                <div class="rpt-card mb-3"><div class="rpt-card-title">By office</div>
                                                    <table class="rpt-table"><thead><tr><th>Office</th><th class="num">Cleared</th><th class="num">On hold</th><th class="num">Pending</th><th class="num">Total learners</th></tr></thead><tbody>
                                                        <template x-for="office in reportPreview.by_office.preceding" :key="office.key"><tr><td x-text="office.label"></td><td class="num" x-text="office.cleared || '—'"></td><td class="num" x-text="office.on_hold || '—'"></td><td class="num" x-text="office.pending || '—'"></td><td class="num" x-text="reportPreview.totals.learners"></td></tr></template>
                                                        <tr class="rpt-band"><td colspan="5">Final signatory (signs after the six offices above)</td></tr>
                                                        <tr><td x-text="reportPreview.by_office.final.label"></td><td class="num" x-text="reportPreview.by_office.final.cleared || '—'"></td><td class="num" x-text="reportPreview.by_office.final.on_hold || '—'"></td><td class="num" x-text="reportPreview.by_office.final.pending || '—'"></td><td class="num" x-text="reportPreview.totals.learners"></td></tr>
                                                    </tbody></table>
                                                </div>
                                                <div class="rpt-scroll"><table class="rpt-table"><thead><tr><th>Learner</th><th>Student No.</th><th>Cycle</th><th>State</th><th>Outstanding at</th></tr></thead>
                                                    <template x-for="group in reportPreview.section_groups" :key="group.grade + group.strand + group.section">
                                                        <tbody>
                                                            <tr class="rpt-band"><td colspan="5" x-text="group.grade + (group.strand ? ' · ' + group.strand : '') + ' · ' + group.section"></td></tr>
                                                            <template x-for="learner in group.learners" :key="learner.student_no"><tr><td x-text="learner.name"></td><td x-text="learner.student_no"></td><td x-text="learner.cycle"></td><td><span :class="reportStateClass(learner.status)" x-text="learner.status"></span></td><td x-text="learner.outstanding || '—'"></td></tr></template>
                                                            <tr class="rpt-total"><td>Section subtotal</td><td x-text="group.count + ' learners'"></td><td colspan="3" x-text="'On hold ' + group.on_hold + ' · Ready ' + group.ready + ' · Awaiting ' + group.awaiting + ' · Cleared ' + group.cleared"></td></tr>
                                                        </tbody>
                                                    </template>
                                                </table></div>
                                            </div>
                                        </template>
                                        <template x-if="reportPreview.key === 'academic'">
                                            <div>
                                                <div class="mb-2 text-[10.5px] font-bold">Completion by section</div>
                                                <div class="rpt-scroll"><table class="rpt-table"><thead><tr><template x-for="(column, index) in reportPreview.rollup_columns" :key="column"><th class="whitespace-nowrap" :class="index < 2 ? '' : 'num'" x-text="column"></th></template></tr></thead>
                                                    <tbody><template x-for="row in reportPreview.section_rollup" :key="row.grade + row.section"><tr><td x-text="row.grade + ' — ' + row.section"></td><td x-text="row.adviser || '—'"></td><td class="num" x-text="row.learners ?? '—'"></td><td class="num" x-text="row.records_started ?? '—'"></td><td class="num" x-text="row.for_review ?? '—'"></td><td class="num" x-text="row.accepted ?? '—'"></td><td class="num" x-text="row.published ?? '—'"></td><td class="num" x-text="row.adviser_signoff || '—'"></td><td class="num" x-text="row.promoted ?? '—'"></td><td class="num" x-text="row.conditionally_promoted ?? '—'"></td><td class="num" x-text="row.retained ?? '—'"></td><td class="num" x-text="row.completer ?? '—'"></td></tr></template></tbody>
                                                </table></div>
                                                <div class="mt-3 text-[10.5px] font-bold">Learners not yet complete</div>
                                                <div class="rpt-scroll mt-1"><table class="rpt-table"><thead><tr><template x-for="(column, index) in reportPreview.columns" :key="column"><th :class="reportColumnIsNumeric(index) ? 'num' : ''" x-text="column"></th></template></tr></thead><tbody><template x-for="(row, rowIndex) in reportPreview.rows" :key="rowIndex"><tr><template x-for="(cell, cellIndex) in row" :key="cellIndex"><td :class="reportColumnIsNumeric(cellIndex) ? 'num' : ''" x-text="cell === '' || cell === null || cell === undefined ? '—' : cell"></td></template></tr></template></tbody></table></div>
                                            </div>
                                        </template>
                                        <template x-if="!['enrollment-summary','section-occupancy','clearance','academic'].includes(reportPreview.key)">
                                        <div class="rpt-scroll"><table class="rpt-table">
                                            <thead><tr><template x-for="(column, index) in reportPreview.columns" :key="index"><th :class="reportColumnIsNumeric(index) ? 'num' : ''" x-text="column"></th></template></tr></thead>
                                            <tbody><template x-for="(row, rowIndex) in reportPreview.rows" :key="rowIndex"><tr><template x-for="(cell, cellIndex) in row" :key="cellIndex"><td :class="reportColumnIsNumeric(cellIndex) ? 'num' : ''" x-text="cell === 0 || cell === '0' ? '—' : cell"></td></template></tr></template></tbody>
                                        </table></div>
                                        </template>
                                        <template x-for="(panel, panelIndex) in reportExtraPanels()" :key="panelIndex">
                                            <div class="rpt-card mt-3"><div class="rpt-card-title" x-text="panel.title"></div><table class="rpt-table"><thead><tr><template x-for="(column, index) in panel.columns" :key="index"><th :class="index ? 'num' : ''" x-text="column"></th></template></tr></thead><tbody><template x-for="(row, rowIndex) in panel.rows" :key="rowIndex"><tr><template x-for="(cell, cellIndex) in row" :key="cellIndex"><td :class="cellIndex ? 'num' : ''" x-text="cell"></td></template></tr></template></tbody></table></div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>
                        <template x-if="selectedReport && reportStatus(selectedReport.key)">
                            <div class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600" x-text="reportStatus(selectedReport.key).message"></div>
                        </template>
                    </div>
                    </div>
                </div>

                <div x-show="reportDrawerOpen" x-cloak class="fixed inset-0 z-[260] flex justify-end bg-slate-950/40" @click.self="closeReportDrawer()" @keydown.escape.window="if (reportDrawerOpen) closeReportDrawer()">
                    <section class="flex h-full w-full max-w-3xl flex-col bg-white shadow-2xl dark:bg-slate-900" role="dialog" aria-modal="true" :aria-label="(reportDrawerLabel || 'Learners in this count') + ' learner list'">
                        <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-700">
                            <div><div class="text-sm font-bold text-slate-900 dark:text-white" x-text="reportDrawerLabel || 'Learners in this count'"></div><div class="mt-1 text-[11px] text-slate-500 dark:text-slate-400"><strong x-text="reportDrawerCount"></strong> record(s) · Read-only · Counted live</div></div>
                            <button type="button" x-ref="reportDrawerClose" @click="closeReportDrawer()" class="rpt-btn">Close</button>
                        </div>
                        <div class="nsb flex-1 overflow-auto p-4">
                            <x-panel-loader when="reportDrawerBusy" failed="reportDrawerFailed" retry="retryReportLearners()" label="Loading the counted learners…" note="Names and enrollment states are re-read live for this exact cell." :rows="5" />
                            <table x-show="!reportDrawerBusy && !reportDrawerFailed && reportDrawerRows.length" class="rpt-table">
                                <thead><tr><th>Learner</th><th>Student No.</th><th>Grade</th><th>Section</th><th>Enrollment</th><th>Student status</th><th>Source</th></tr></thead>
                                <tbody><template x-for="learner in reportDrawerRows" :key="learner.student_no"><tr><td class="font-semibold" x-text="learner.name"></td><td class="font-mono" x-text="learner.student_no"></td><td x-text="learner.grade_level"></td><td x-text="learner.section || '—'"></td><td x-text="learner.enrollment_status"></td><td x-text="learner.student_status"></td><td x-text="learner.source"></td></tr></template></tbody>
                            </table>
                            <div x-show="!reportDrawerBusy && !reportDrawerFailed && reportDrawerRows.length === 0" class="rpt-note mt-3 border-dashed p-6 text-center">No learners match this cell.</div>
                        </div>
                    </section>
                </div>

                {{-- ============ SETTINGS ============ --}}
                <div x-show="screen === 'settings'" x-cloak class="flex flex-col gap-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex items-center gap-3.5">
                            <div class="flex h-12 w-12 flex-none items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-[15px] font-bold text-white" x-text="initials(profile.name)"></div>
                            <div class="min-w-0">
                                <div class="text-[15px] font-bold text-slate-900 dark:text-white" x-text="profile.name"></div>
                                <div class="text-[12px] text-slate-400" x-text="profile.email + ' · ' + profile.title"></div>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Grade-level responsibility</div>
                            <div class="mt-0.5 text-[11.5px] leading-relaxed text-slate-400">
                                A school may run separate School Heads for Elementary, Junior High and Senior High. You only see
                                and act on learners in the bands assigned to you. Assignments are set by an administrator; with
                                none set, one School Head covers the whole school.
                            </div>
                        </div>
                        <div class="flex flex-col">
                            <template x-for="a in profile.assignments" :key="a.key">
                                <div class="flex flex-wrap items-center gap-4 border-b border-slate-100 px-5 py-3.5 last:border-0 dark:border-slate-700">
                                    <iconify-icon :icon="a.held ? 'solar:check-circle-bold' : 'solar:close-circle-linear'" width="18" class="flex-none" :style="'color:' + (a.held ? '#15803d' : '#cbd5e1')"></iconify-icon>
                                    <div class="min-w-40 flex-1">
                                        <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="a.label"></div>
                                        <div class="mt-0.25 text-[11px] text-slate-400" x-text="a.level_summary"></div>
                                    </div>
                                    <span class="flex-none rounded-full px-2.5 py-1 text-[10.5px] font-bold"
                                          :style="a.explicit ? 'background:#dcfce7;color:#15803d' : (a.held ? 'background:#eff6ff;color:#0d4c8f' : 'background:#f1f5f9;color:#94a3b8')"
                                          x-text="a.explicit ? 'Assigned to you' : (a.held ? 'Covered by default' : 'Another School Head')"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                        <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">What this office can and cannot do</div>
                        <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                            <template x-for="line in [
                                { can: true, text: 'Issue the final, 7th sign-off once all ' + precedingCount + ' preceding offices have cleared' },
                                { can: true, text: 'Approve or decline exceptions departments raise to school-level authority' },
                                { can: true, text: 'Remind an office holding a learner, and read every office\'s reason' },
                                { can: true, text: 'Accept, publish or return a Class Adviser\'s submitted final grades' },
                                { can: false, text: 'Clear another department\'s requirement — each office clears its own' },
                                { can: false, text: 'Sign off over a pending clearance; there is no override on this signature' },
                                { can: false, text: 'Encode or edit a grade, record a payment, or issue a book' },
                                { can: false, text: 'Complete a withdrawal — the Registrar closes the case it opened' },
                            ]" :key="line.text">
                                <div class="flex items-start gap-2.25 rounded-lg px-3 py-2.5" :style="'background:' + (line.can ? '#f0fdf4' : '#fef2f2')">
                                    <iconify-icon :icon="line.can ? 'solar:check-circle-bold' : 'solar:close-circle-bold'" width="15" class="mt-0.25 flex-none" :style="'color:' + (line.can ? '#15803d' : '#b91c1c')"></iconify-icon>
                                    <div class="text-[11.5px] leading-relaxed" :style="'color:' + (line.can ? '#166534' : '#991b1b')" x-text="line.text"></div>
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

        {{-- ============ SIGN-OFF / REVERT CONFIRM ============ --}}
        <div x-show="confirm" x-cloak class="fixed inset-0 z-70 flex items-center justify-center bg-slate-900/45 p-4" @click.self="closeConfirm()">
            <div class="w-full max-w-125 overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-800">
                <template x-if="confirmLearner">
                    <div>
                        <div class="flex items-start gap-3.5 border-b border-slate-100 px-6 py-5 dark:border-slate-700">
                            <div class="flex h-10 w-10 flex-none items-center justify-center rounded-full" :style="'background:' + (confirm.kind === 'sign' ? '#f0fdf4' : '#fffbeb')">
                                <iconify-icon :icon="confirm.kind === 'sign' ? 'solar:verified-check-bold' : 'solar:undo-left-round-bold'" width="19" :style="'color:' + (confirm.kind === 'sign' ? '#15803d' : '#a16207')"></iconify-icon>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[15px] font-bold text-slate-900 dark:text-white" x-text="confirm.kind === 'sign' ? 'Issue School Head clearance?' : 'Withdraw the School Head sign-off?'"></div>
                                <div class="mt-0.5 text-[12px] text-slate-400" x-text="confirmLearner.name + ' · ' + confirmLearner.student_no + ' · ' + confirmLearner.level_label"></div>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3.5 px-6 py-5">
                            <div class="rounded-lg bg-[#f8fafc] px-3.5 py-3 text-[12px] leading-relaxed text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                                <template x-if="confirm.kind === 'sign'">
                                    <div>
                                        All <span x-text="confirmLearner.clearance.preceding_count"></span> preceding offices have
                                        cleared this learner for the <strong x-text="confirmLearner.clearance.cycle.label"></strong>.
                                        Your signature completes the clearance and lets the Registrar proceed with the applicable
                                        document, academic or withdrawal process.
                                    </div>
                                </template>
                                <template x-if="confirm.kind === 'revert'">
                                    <div>
                                        A document release or a withdrawal finalization may already have moved on the strength of
                                        this signature. Withdrawing it is logged against your account at warning level.
                                    </div>
                                </template>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <template x-for="o in confirmLearner.clearance.offices" :key="o.key">
                                    <div class="flex items-center gap-2 rounded-lg px-2.5 py-2" :style="'background:' + o.bg">
                                        <iconify-icon :icon="o.cleared ? 'solar:check-circle-bold' : 'solar:clock-circle-bold'" width="14" class="flex-none" :style="'color:' + o.fg"></iconify-icon>
                                        <span class="truncate text-[11.5px] font-semibold" :style="'color:' + o.fg" x-text="o.label"></span>
                                    </div>
                                </template>
                            </div>

                            <template x-if="confirm.kind === 'sign'">
                                <label class="flex flex-col gap-1.5">
                                    <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Note (optional)</span>
                                    <input x-model="signNote" maxlength="500" placeholder="Anything the Registrar should know" class="h-10 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                </label>
                            </template>

                            <template x-if="confirm.kind === 'revert'">
                                <label class="flex flex-col gap-1.5">
                                    <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Reason for withdrawing (required)</span>
                                    <textarea x-model="revertReason" rows="3" maxlength="500" placeholder="At least 10 characters — this goes on the audit record" class="rounded-lg border border-slate-200 px-3 py-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                                </label>
                            </template>

                            <div x-show="formError" x-cloak class="rounded-lg bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] leading-relaxed text-[#b91c1c]" x-text="formError"></div>
                        </div>

                        <div class="flex justify-end gap-2 border-t border-slate-100 bg-[#f8fafc] px-6 py-4 dark:border-slate-700 dark:bg-slate-900">
                            <button @click="closeConfirm()" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                            <button @click="commitConfirm()" :disabled="!confirmValid || busy" class="h-9.5 rounded-lg border-none px-4 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50" :style="'background:' + (confirm.kind === 'sign' ? '#15803d' : '#a16207') + ';cursor:pointer'" x-text="confirm.kind === 'sign' ? 'Confirm sign-off' : 'Withdraw sign-off'"></button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- ============ ESCALATION DECISION ============ --}}
        <div x-show="escOpenId && decisionKind" x-cloak class="fixed inset-0 z-70 flex items-center justify-center bg-slate-900/45 p-4" @click.self="closeDecision()">
            <div class="w-full max-w-130 overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-800">
                <template x-if="escOpen">
                    <div>
                        <div class="border-b border-slate-100 px-6 py-5 dark:border-slate-700">
                            <div class="text-[15px] font-bold text-slate-900 dark:text-white" x-text="decisionTitle"></div>
                            <div class="mt-0.5 text-[12px] text-slate-400">
                                <span x-text="escOpen.reference"></span> ·
                                <span x-text="escOpen.kind_label"></span> ·
                                <span x-text="escOpen.name"></span> ·
                                <span x-text="escOpen.amount_label"></span>
                            </div>
                        </div>

                        <div class="flex flex-col gap-3.5 px-6 py-5">
                            <div class="rounded-lg bg-[#f8fafc] px-3.5 py-3 text-[12px] leading-relaxed text-slate-600 dark:bg-slate-900 dark:text-slate-300" x-text="escOpen.reason"></div>

                            <a x-show="escOpen.has_attachment" :href="escAttachment(escOpen)" target="_blank" class="flex items-center gap-2 rounded-lg border border-[#bfdbfe] bg-[#eff6ff] px-3.5 py-2.5 text-[12px] font-semibold text-[#0d4c8f] no-underline">
                                <iconify-icon icon="solar:paperclip-linear" width="15"></iconify-icon>
                                <span x-text="'Read the supporting document' + (escOpen.attachment_name ? ' (' + escOpen.attachment_name + ')' : '')"></span>
                            </a>

                            <template x-if="decisionKind === 'approve'">
                                <div class="rounded-lg bg-[#fffbeb] px-3.5 py-3 text-[11.5px] leading-relaxed text-[#a16207]">
                                    Approving records your authorisation — it does not itself waive, settle or clear anything.
                                    <span x-text="escOpen.department_label"></span> completes its own clearance citing
                                    <span x-text="escOpen.reference"></span>.
                                </div>
                            </template>

                            <label class="flex flex-col gap-1.5">
                                <span class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Reason (required)</span>
                                <textarea x-model="decisionReason" rows="3" maxlength="1000" placeholder="At least 10 characters — recorded permanently against this request" class="rounded-lg border border-slate-200 px-3 py-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="q in options.decision_reasons" :key="q">
                                        <button @click="decisionReason = q" class="rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[10.5px] font-semibold text-slate-500 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-400" x-text="q"></button>
                                    </template>
                                </div>
                            </label>

                            <div x-show="formError" x-cloak class="rounded-lg bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] leading-relaxed text-[#b91c1c]" x-text="formError"></div>
                        </div>

                        <div class="flex justify-end gap-2 border-t border-slate-100 bg-[#f8fafc] px-6 py-4 dark:border-slate-700 dark:bg-slate-900">
                            <button @click="closeDecision()" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                            <button @click="commitDecision()" :disabled="!decisionValid || busy" class="h-9.5 rounded-lg border-none px-4 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50"
                                    :style="'cursor:pointer;background:' + (decisionKind === 'approve' ? '#15803d' : (decisionKind === 'decline' ? '#b91c1c' : '#0d4c8f'))"
                                    x-text="decisionKind === 'approve' ? 'Approve' : (decisionKind === 'decline' ? 'Decline' : 'Reopen')"></button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- TOAST --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 z-[500] -translate-x-1/2 rounded-xl px-4.5 py-3 text-[12.5px] font-semibold text-white shadow-2xl" :style="'background:' + (toastError ? '#b91c1c' : '#0f172a')" x-text="toast"></div>
    </div>
</x-layout>
