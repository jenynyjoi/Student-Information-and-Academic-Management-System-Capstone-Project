@php
$navGroups = [
    ['title' => 'Overview', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:home-smile-bold', 'label' => 'Dashboard', 'count' => null],
        ['tab' => 'profile', 'icon' => 'solar:user-id-bold', 'label' => 'My Information', 'count' => null],
    ]],
    ['title' => 'My Transactions', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:clipboard-check-bold', 'label' => 'Clearance', 'count' => 2],
        ['tab' => 'documents', 'icon' => 'solar:printer-bold', 'label' => 'Documents', 'count' => 1],
        ['tab' => 'reenroll', 'icon' => 'solar:restart-square-bold', 'label' => 'Re-enrollment', 'count' => null],
    ]],
    ['title' => 'Information', 'items' => [
        ['tab' => 'announcements', 'icon' => 'solar:notification-unread-lines-bold', 'label' => 'Announcements', 'count' => 2],
        ['tab' => 'settings', 'icon' => 'solar:settings-bold', 'label' => 'Settings', 'count' => null],
    ]],
];
@endphp
<x-layout title="Parent Portal — myMMSC" body-class="font-poppins">
    <x-slot:head>
    </x-slot:head>

    <script>
        function parentPortalData() {
            const PARENT = {
                name: @json(auth()->user()->name),
                first: @json(explode(' ', trim(auth()->user()->name))[0]),
                email: @json(auth()->user()->email),
                mobile: '',
                ini: @json(auth()->user()->initials),
            };

            /* Every child linked to this guardian's account, and each one's
               full record keyed by id. One parent keeps one login however many
               children they have at MMSC — the enroller reuses the existing
               account rather than issuing a second — so the switcher is the
               portal's central control, and every screen reads the active
               child's record rather than a fixed one. */
            const CHILDREN = @json($children);
            const RECORDS = @json($records);
            const NOTIFICATIONS = @json($notifications);

            const KIDS = CHILDREN.map(c => {
                const rec = RECORDS[c.id];
                return {
                    id: c.id,
                    name: rec.identity.name, first: rec.identity.first_name, ini: rec.identity.initials,
                    sno: rec.identity.student_no, lrn: rec.identity.lrn,
                    grade: rec.identity.section_label,
                    adviser: rec.identity.adviser,
                    remarkLong: rec.profile_cards[2].rows.find(r => r.label === 'Records remark')?.value || '',
                    dob: rec.identity.date_of_birth, sex: rec.identity.sex, level: rec.identity.band_label,
                    nextGrade: rec.identity.grade_level,
                    portal: rec.portal_choice.parent_enabled,
                };
            });

            const DEPTS = [
                { key: 'cashier', label: 'Accounting', icon: 'solar:wallet-bold', officer: 'Arnel P. Batac', state: 'hold', updated: 'Updated 27 Jul 2026',
                    detail: [
                        { label: 'Reason', value: 'Unsettled tuition balance' },
                        { label: 'Amount', value: '₱2,400.00 — 2nd quarter' },
                        { label: 'Due', value: '15 August 2026' },
                    ],
                    how: 'Settle over the counter at the Accounting window (Ground Floor, 8:00 AM–4:00 PM). The hold lifts once Accounting posts your payment.' },
                { key: 'registrar', label: 'Registrar', icon: 'solar:folder-bold', officer: 'Ma. Rosario Cruz', state: 'pend', updated: 'Awaiting sign-off',
                    detail: [
                        { label: 'Reason', value: 'Permanent record still being validated' },
                        { label: 'Document', value: 'Form 137 / SF10 from previous school' },
                        { label: 'Status', value: 'Follow-up letter sent 22 Jul 2026' },
                    ],
                    how: 'No action needed from you — the Registrar is chasing the record from your previous school and will sign off once it arrives.' },
                { key: 'canteen', label: 'Canteen', icon: 'solar:chef-hat-bold', officer: 'Teresita M. Gomez', state: 'ok', updated: 'Cleared 22 Jul 2026',
                    detail: [
                        { label: 'Checked', value: 'Canteen charge account balance' },
                        { label: 'Result', value: 'No outstanding balance' },
                        { label: 'Signed by', value: 'Teresita M. Gomez' },
                    ] },
                { key: 'guidance', label: 'Guidance', icon: 'solar:user-heart-bold', officer: 'Ms. Cherry Ilagan', state: 'ok', updated: 'Cleared 21 Jul 2026',
                    detail: [
                        { label: 'Checked', value: 'Discipline record, community service' },
                        { label: 'Result', value: 'No pending case' },
                        { label: 'Signed by', value: 'Ms. Cherry Ilagan' },
                    ] },
                { key: 'library', label: 'Librarian', icon: 'solar:book-bold', officer: 'Marilou Salas', state: 'hold', updated: 'Updated 27 Jul 2026',
                    detail: [
                        { label: 'Reason', value: '1 unreturned book' },
                        { label: 'Title', value: 'Science Encyclopedia, Vol. 3' },
                        { label: 'Due', value: '15 July 2026 — 15 days overdue' },
                    ],
                    how: 'Return the book at the Library counter. Overdue fine of ₱5.00 per school day applies and is collected by Accounting.' },
                { key: 'schoolhead', label: 'School Head', icon: 'solar:medal-star-bold', officer: 'Dr. Ramon B. Aquino', state: 'ok', updated: 'Cleared 26 Jul 2026',
                    detail: [
                        { label: 'Checked', value: 'Final administrative sign-off' },
                        { label: 'Result', value: 'All other offices cleared' },
                        { label: 'Signed by', value: 'Dr. Ramon B. Aquino' },
                    ] },
                { key: 'adviser', label: 'Class Adviser', icon: 'solar:user-id-bold', officer: '', state: 'ok', updated: 'Cleared 25 Jul 2026',
                    detail: [
                        { label: 'Checked', value: 'Projects and performance tasks per subject' },
                        { label: 'Result', value: 'All subject teachers signed' },
                        { label: 'Signed by', value: '' },
                    ] },
            ];

            /*
             * Announcements and the calendar strip are real now, read from
             * `rec.announcements` / `rec.calendar` for the currently selected
             * child — six hardcoded notices with fabricated authors used to sit
             * here. Built by App\Support\AnnouncementFeed from the same tables
             * the Registrar composes into.
             */
            const TONE = {
                ok: { status: 'CLEARED', chipBg: '#dcfce7', chipFg: '#16a34a', tileBg: '#f0fdf4', tileFg: '#16a34a', bar: '#16a34a', detailBg: '#f8fafc', detailBorder: '#f1f5f9' },
                pend: { status: 'WAITING', chipBg: '#fef9c3', chipFg: '#a16207', tileBg: '#fffbeb', tileFg: '#d97706', bar: '#f59e0b', detailBg: '#fffbeb', detailBorder: '#fde68a' },
                hold: { status: 'ON HOLD', chipBg: '#fee2e2', chipFg: '#dc2626', tileBg: '#fef2f2', tileFg: '#dc2626', bar: '#dc2626', detailBg: '#fef2f2', detailBorder: '#fecaca' },
            };

            // UI-only catalog for the Document Requests screen — matches the
            // design handoff. Filing/tracking is not wired to a real backend
            // yet, so the request queue below is a client-side fixture.

            const TITLES = {
                dashboard: ['My Dashboard', 'Enrollment, clearance and request status at a glance'],
                profile: ['My Information', "Personal and academic record on file with the Registrar"],
                clearance: ['Clearance Monitor', 'Seven offices · real-time sign-off status'],
                documents: ['Document Requests', 'File a request and track it to release'],
                reenroll: ['Re-enrollment', 'S.Y. 2027–2028 · continuing learner'],
                announcements: ['Announcements', "Notices from the Registrar's Office"],
                settings: ['Settings', 'Contact details, password and notifications'],
            };

            return {
                screen: 'dashboard', collapsed: true, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
                userMenuOpen: false, childMenuOpen: false, childIdx: 0, searchQuery: '',
                openDept: 'cashier', annFilter: 'All',

                // Set true (e.g. per-child, once a real backend feeds this) to show the read-only
                // archive banner and disable active features for alumni/withdrawn/transferred learners.
                archiveMode: false, archiveStatus: 'TRANSFERRED OUT', archiveDate: 'August 15, 2026',

                parent: PARENT,
                kids: KIDS,
                get activeChild() { return this.kids[this.childIdx] || {}; },

                // Reactive, unlike the closed-over RECORDS it's seeded from —
                // a background refetch reassigns this whole map, and every
                // getter below reads it live rather than a snapshot.
                _records: RECORDS,
                _portalNotifications: NOTIFICATIONS,
                _portalNotificationCount: @json($notification_count),

                // The active child's real record — the single thing every
                // screen below reads. Switching child switches this, so no
                // screen can be showing one child's data under another's name.
                get rec() { return this.activeChild.id ? this._records[this.activeChild.id] : null; },
                get hasRecord() { return this.rec !== null; },
                get hasChildren() { return this.kids.length > 0; },

                /* ---- Re-enrollment ----
                 | Scoped to the child on screen, and every request carries
                 | their id — ParentPortalController::childFor() 404s on a
                 | learner that is not this guardian's.
                 |
                 | Clearance is shown here and gates NOTHING on this screen: a
                 | family confirming they are returning is most useful to the
                 | school before the account is settled. The design handoff
                 | disabled the whole screen until "clearance 7 of 7" — see the
                 | note in the markup for why that is inverted here.
                 */
                get reenroll() { return this.rec ? this.rec.reenrollment : null; },
                reStrand: '',
                reDeclineOpen: false,
                reDeclineReason: '',
                reBusy: false,
                reError: '',

                get reNeedsStrand() { return !!(this.reenroll && this.reenroll.needs_strand_choice); },
                get reCanConfirm() {
                    if (!this.reenroll || !this.reenroll.can_confirm || this.reBusy) return false;
                    return this.reNeedsStrand ? !!this.reStrand : true;
                },

                async reSend(path, body) {
                    if (this.reBusy || !this.activeChild.id) return;
                    this.reBusy = true;
                    this.reError = '';
                    try {
                        const res = await fetch(path, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ student_id: this.activeChild.id, ...(body || {}) }),
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            this.reError = Object.values(data.errors || {}).flat()[0]
                                || data.message || 'That could not be saved.';
                            this.reBusy = false;
                            return;
                        }
                        window.location.reload();
                    } catch (e) {
                        this.reError = 'Could not reach the server. Please try again.';
                        this.reBusy = false;
                    }
                },

                confirmReenroll() {
                    this.reSend('{{ route('portal.reenrollment.confirm') }}',
                        this.reNeedsStrand ? { strand: this.reStrand } : {});
                },
                declineReenroll() {
                    if (this.reDeclineReason.trim().length < 5) {
                        this.reError = 'Please tell us briefly why.';
                        return;
                    }
                    this.reSend('{{ route('portal.reenrollment.decline') }}', { reason: this.reDeclineReason.trim() });
                },

                // ============ REAL-TIME SYNC ============
                // Reverb -> Echo -> here. The broadcast carries only a topic
                // name (App\Support\RealtimeSync); this always re-fetches
                // every linked child's record and swaps the whole map in, the
                // same "every child at once" shape the page loads with.
                init() {
                    if (!window.MMSCRealtime) return;
                    window.MMSCRealtime.onSync('parent.{{ auth()->id() }}');
                    window.MMSCRealtime.sync.register('family:record', () => this.syncRecords());
                },
                async syncRecords() {
                    try {
                        const res = await fetch('{{ route('portal.sync.record') }}', { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        this._records = data.records;
                        this._portalNotifications = data.notifications || [];
                        this._portalNotificationCount = data.notification_count ?? this._portalNotifications.length;
                    } catch (e) {
                        // A missed background refresh is not worth surfacing —
                        // the next successful one, or the next page load,
                        // still shows the true server state.
                    }
                },
                get portalNotifications() { return this._portalNotifications; },
                get portalNotificationCount() { return this._portalNotificationCount; },
                async openPortalNotification(item) {
                    try {
                        const url = @json(route('portal.notifications.read', ['notification' => '__notification__']));
                        const res = await fetch(url.replace('__notification__', encodeURIComponent(item.key)), {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                            },
                        });
                        if (res.ok) {
                            const data = await res.json();
                            this._portalNotifications = data.notifications || [];
                            this._portalNotificationCount = data.notification_count || 0;
                        }
                    } finally {
                        this.go(item.screen || 'documents');
                    }
                },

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

                go(screen, extra) { this.screen = screen; this.mobileSidebarOpen = false; Object.assign(this, extra || {}); },

                get pageTitle() { return (TITLES[this.screen] || TITLES.dashboard)[0]; },
                get pageSubtitle() { return (TITLES[this.screen] || TITLES.dashboard)[1]; },

                toggleChildMenu() { this.childMenuOpen = !this.childMenuOpen; },
                selectChild(i) { this.childIdx = i; this.childMenuOpen = false; },
                get childList() {
                    return this.kids.map((k, i) => ({
                        ...k,
                        active: i === this.childIdx,
                        avBg: i === this.childIdx ? '#0d4c8f' : '#e2e8f0',
                        avFg: i === this.childIdx ? '#fff' : '#475569',
                        tag: k.portal ? 'STUDENT LOGIN' : 'PARENT ONLY',
                        tagBg: k.portal ? '#dcfce7' : '#f1f5f9',
                        tagFg: k.portal ? '#15803d' : '#64748b',
                        tagHint: k.portal ? 'Has an active Student Portal account' : 'No Student Portal account yet — parent access only',
                    }));
                },

                /* Clearance, read live off the active child's seven sign-off
                   rows. The dashboard tile links straight here, so both read
                   one source — a tile disagreeing with the screen behind it is
                   worse than either being absent. A missing row reads as
                   Pending, never Cleared. */
                get clearanceDepts() { return this.rec ? this.rec.clearance.departments : []; },
                get depts() {
                    return this.clearanceDepts.map(d => {
                        const state = d.status === 'cleared' ? 'ok' : (d.status === 'uncleared' ? 'hold' : 'pend');
                        const tn = TONE[state];
                        // Icons stay with the mockup's per-office mapping —
                        // decoration, not data.
                        const meta = DEPTS.find(x => x.key === d.key) || {};
                        return {
                            key: d.key, label: d.label, icon: meta.icon || 'solar:clipboard-check-bold',
                            officer: d.key === 'adviser' ? (this.activeChild.adviser || '') : '',
                            updated: d.updated ? ('Updated ' + d.updated) : 'Awaiting sign-off',
                            status: d.status_label, chipBg: d.chipBg, chipFg: d.chipFg,
                            tileBg: tn.tileBg, tileFg: tn.tileFg,
                            open: this.openDept === d.key,
                            detailBg: tn.detailBg, detailBorder: tn.detailBorder,
                            detail: [
                                { label: 'Status', value: d.status_label },
                                { label: 'Reason', value: d.reason || (d.status === 'cleared' ? 'No outstanding item' : 'Not yet signed off') },
                            ],
                            how: d.status === 'uncleared'
                                ? 'Settle this with the office concerned. The hold lifts as soon as they mark it cleared.'
                                : '',
                        };
                    });
                },
                get clearanceBar() { return this.clearanceDepts.map(d => d.bar); },
                get clearedCount() { return this.rec ? this.rec.clearance.cleared : 0; },
                get clearanceTotal() { return this.rec ? this.rec.clearance.total : 7; },
                get holdCount() { return this.clearanceDepts.filter(d => d.status === 'uncleared').length; },
                get pendCount() { return this.clearanceDepts.filter(d => d.status === 'pending').length; },
                toggleDept(key) { this.openDept = this.openDept === key ? null : key; },

                /* ----------------------------------------------------------
                 | Document Requests
                 |
                 | Real, read off the active child's record payload. Which offices
                 | gate which document is server-side config
                 | (mmsc.documents.catalog), resolved by DocumentClearance —
                 | never decided here, so this screen cannot disagree with the
                 | Registrar's about what a document actually needs.
                 --------------------------------------------------------- */
                docTab: 'request',
                docHelpPinned: false, docHelpHover: false,
                selectedDoc: '', docPurpose: '', docCopies: 1, docNote: '',
                docBusy: false, docError: '', docJustSubmitted: '',

                // SF10 is not an over-the-counter document — it moves school to
                // school, so selecting it swaps the form for these fields
                // instead of asking how many copies the family would like.
                s2sSchool: '', s2sContact: '', s2sEmail: '', s2sReason: '', s2sMethod: 'email',
                s2sMethods: @js(config('mmsc.documents.transfer_methods')),

                get docs() {
                    return this.rec ? this.rec.documents
                        : { catalog: [], purposes: [], active: [], history: [], max_copies: 10 };
                },
                get catalog() { return this.docs.catalog.map(c => ({ ...c, selected: this.selectedDoc === c.key })); },
                get docRequests() { return this.docs.active; },
                get docHistory() { return this.docs.history; },
                get docPurposes() { return this.docs.purposes; },
                get selectedEntry() { return this.docs.catalog.find(c => c.key === this.selectedDoc) || null; },
                get selectedLabel() { return this.selectedEntry ? this.selectedEntry.label : ''; },
                get isSchoolToSchool() { return !!(this.selectedEntry && this.selectedEntry.school_to_school); },

                // The offices gating *this* document, not all seven.
                get selectedHolds() { return this.selectedEntry ? (this.selectedEntry.holds || []) : []; },
                get selectedGates() { return this.selectedEntry ? (this.selectedEntry.clearance || []) : []; },

                get docTabs() {
                    return [
                        { key: 'request', label: 'Request a document', icon: 'solar:file-send-bold', count: 0 },
                        { key: 'active', label: 'My requests', icon: 'solar:clipboard-list-bold', count: this.docRequests.length },
                        { key: 'history', label: 'History', icon: 'solar:history-bold', count: 0 },
                    ];
                },
                goDocTab(key) { this.docTab = key; if (key !== 'active') this.docJustSubmitted = ''; },
                get docHelpOpen() { return this.docHelpPinned || this.docHelpHover; },
                toggleDocHelp() { this.docHelpPinned = !this.docHelpPinned; },

                selectDoc(entry) {
                    this.selectedDoc = entry.key;
                    this.docError = '';
                    if (!this.docPurpose) this.docPurpose = this.docPurposes[0] || '';
                },

                get docCanSubmit() {
                    if (this.docBusy || !this.selectedDoc) return false;
                    if (this.isSchoolToSchool) return this.s2sSchool.trim().length > 0 && this.s2sReason.trim().length > 0;
                    return !!this.docPurpose && Number(this.docCopies) >= 1;
                },

                docStepMeta(state) {
                    const done = state === 'done', block = state === 'block', now = state === 'now';
                    return {
                        icon: done ? 'solar:check-circle-bold' : (block ? 'solar:lock-keyhole-minimalistic-bold' : (now ? 'solar:clock-circle-bold' : 'solar:minus-circle-linear')),
                        dotBg: done ? '#0d4c8f' : (block ? '#fee2e2' : (now ? '#fef9c3' : '#ffffff')),
                        iconFg: done ? '#ffffff' : (block ? '#dc2626' : (now ? '#a16207' : '#cbd5e1')),
                        ring: done ? '#bfdbfe' : (block ? '#fecaca' : (now ? '#fde68a' : '#e2e8f0')),
                        line: done ? '#0d4c8f' : '#e2e8f0',
                        fg: done ? '#334155' : (block ? '#dc2626' : (now ? '#a16207' : '#94a3b8')),
                    };
                },

                async submitDocRequest() {
                    if (!this.docCanSubmit) return;
                    this.docBusy = true;
                    this.docError = '';

                    const url = this.isSchoolToSchool
                        ? '{{ route('portal.document-requests.school-to-school') }}'
                        : '{{ route('portal.document-requests.store') }}';

                    const child = this.activeChild.id;
                    const body = this.isSchoolToSchool
                        ? {
                            student_id: child,
                            receiving_school: this.s2sSchool.trim(),
                            receiving_contact: this.s2sContact.trim() || null,
                            receiving_email: this.s2sEmail.trim() || null,
                            transfer_reason: this.s2sReason.trim(),
                            preferred_method: this.s2sMethod,
                            note: this.docNote.trim() || null,
                        }
                        : {
                            student_id: child,
                            document_key: this.selectedDoc,
                            purpose: this.docPurpose,
                            copies: Number(this.docCopies),
                            note: this.docNote.trim() || null,
                        };

                    try {
                        const res = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify(body),
                        });
                        const data = await res.json();

                        if (!res.ok) {
                            this.docError = Object.values(data.errors || {}).flat()[0]
                                || data.message || 'That request could not be filed.';
                            return;
                        }

                        // Re-rendered from the server rather than spliced in
                        // locally: filing changes the catalog's own gate state,
                        // the active list and the history all at once.
                        this._records = { ...this._records, [child]: { ...this._records[child], documents: data.documents } };
                        this.docJustSubmitted = data.reference;
                        this.selectedDoc = ''; this.docCopies = 1; this.docNote = '';
                        this.s2sSchool = ''; this.s2sContact = ''; this.s2sEmail = ''; this.s2sReason = '';
                        this.docTab = 'active';
                    } catch (e) {
                        this.docError = 'Could not reach the server. Please try again.';
                    } finally { this.docBusy = false; }
                },

                async cancelDocRequest(id) {
                    if (this.docBusy) return;
                    this.docBusy = true;
                    const child = this.activeChild.id;
                    try {
                        const res = await fetch('{{ url('my/document-requests') }}/' + id + '/cancel', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({}),
                        });
                        const data = await res.json();
                        if (res.ok) this._records = { ...this._records, [child]: { ...this._records[child], documents: data.documents } };
                    } catch (e) {
                        // A failed cancel leaves the request exactly as it was.
                    } finally { this.docBusy = false; }
                },

                get announcements() { return (this.rec && this.rec.announcements) || []; },
                get calendarStrip() { return (this.rec && this.rec.calendar) || []; },
                get filteredNotices() {
                    return this.announcements
                        .filter(n => this.annFilter === 'All' || n.category === this.annFilter)
                        .map(n => ({
                            tag: n.category_label, title: n.headline, body: n.excerpt, date: n.posted_label,
                            pin: !!n.pinned, cardBorder: n.pinned ? '#fde68a' : '#e2e8f0',
                            tagBg: n.category_color + '1a', tagFg: n.category_color,
                        }));
                },
                get latestNotices() {
                    return this.announcements.slice(0, 3).map(n => ({
                        tag: n.category_label, date: n.posted_label, title: n.headline,
                        tagBg: n.category_color + '1a', tagFg: n.category_color,
                    }));
                },
                annFilters: ['All', 'enrollment', 'deadline', 'school_event', 'holiday', 'general'],
                annFilterLabel(key) {
                    return { All: 'All', enrollment: 'Enrollment', deadline: 'Deadline', school_event: 'School Event', holiday: 'Holiday', general: 'General' }[key] || key;
                },

                get stats() { return this.rec ? this.rec.stats : []; },
                get todo() { return this.rec ? this.rec.todo : []; },
                quickActions: [
                    { label: 'Request a document', icon: 'solar:printer-bold', border: '#bfdbfe', fg: '#2563eb', screen: 'documents' },
                    { label: 'View clearance', icon: 'solar:clipboard-check-bold', border: '#fdba74', fg: '#ea580c', screen: 'clearance' },
                    { label: 'Re-enroll for 2027–2028', icon: 'solar:restart-square-bold', border: '#d8b4fe', fg: '#9333ea', screen: 'reenroll' },
                    { label: 'Update my contact details', icon: 'solar:phone-bold', border: '#86efac', fg: '#16a34a', screen: 'settings' },
                ],

                get profileCards() { return this.rec ? this.rec.profile_cards : []; },

                get recordStrip() {
                    const kid = this.activeChild;
                    return [
                        { label: 'School year', value: this.rec ? ('S.Y. ' + this.rec.identity.academic_year) : '—' },
                        { label: 'Grade & section', value: kid.grade || '—' },
                        { label: 'Class adviser', value: kid.adviser || '—' },
                        { label: 'Records remark', value: kid.remarkLong || '—' },
                    ];
                },

                /* ----------------------------------------------------------
                 | Request a record correction — identical ticket, identical
                 | rules as the Student Portal, sharing <x-correction-modal />.
                 | The only difference is that a parent has to say *which*
                 | child, and the server re-checks that against their own
                 | linkage rather than trusting the id in the body.
                 --------------------------------------------------------- */
                corrOpen: false, corrField: '', corrValue: '', corrReason: '',
                corrFile: null, corrFileName: '', corrBusy: false, corrError: '', corrDragging: false,

                get corrFields() { return this.rec ? this.rec.correction.fields : []; },
                get corrRequests() { return this.rec ? this.rec.correction.requests : []; },
                get corrMaxKb() { return this.rec ? this.rec.correction.max_upload_kb : 5120; },
                get corrSelected() { return this.corrFields.find(f => f.key === this.corrField) || null; },
                get corrCurrent() { return this.corrSelected ? (this.corrSelected.current || '—') : ''; },
                get corrInputType() { return this.corrSelected ? this.corrSelected.input : 'text'; },
                get corrSubjectLine() { return this.rec ? (this.rec.identity.name + ' · ' + this.rec.identity.student_no) : ''; },

                get corrCanSubmit() {
                    return !!this.corrField
                        && !!this.corrSelected && !this.corrSelected.open
                        && this.corrValue.trim().length > 0
                        && this.corrReason.trim().length >= 10
                        && this.corrFile !== null
                        && !this.corrBusy;
                },

                openCorrection(field) {
                    if (!this.rec) return;
                    this.corrError = ''; this.corrField = field || ''; this.corrValue = '';
                    this.corrReason = ''; this.corrFile = null; this.corrFileName = '';
                    this.corrOpen = true;
                },
                closeCorrection() { this.corrOpen = false; this.corrBusy = false; },
                onCorrFieldChange() {
                    this.corrValue = this.corrSelected ? (this.corrSelected.current || '') : '';
                    this.corrError = '';
                },
                pickCorrFile(fileList) {
                    const file = fileList && fileList[0];
                    if (!file) return;
                    if (file.size > this.corrMaxKb * 1024) {
                        this.corrError = 'That file is larger than ' + Math.round(this.corrMaxKb / 1024) + 'MB.';
                        return;
                    }
                    this.corrError = ''; this.corrFile = file; this.corrFileName = file.name;
                },
                onCorrDrop(e) { this.corrDragging = false; this.pickCorrFile(e.dataTransfer.files); },
                clearCorrFile() { this.corrFile = null; this.corrFileName = ''; },

                async submitCorrection() {
                    if (!this.corrCanSubmit) return;
                    this.corrBusy = true; this.corrError = '';

                    const body = new FormData();
                    body.append('student_id', this.activeChild.id);
                    body.append('field_key', this.corrField);
                    body.append('requested_value', this.corrValue.trim());
                    body.append('reason', this.corrReason.trim());
                    body.append('document', this.corrFile);

                    try {
                        const res = await fetch('{{ route('portal.corrections.store') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Accept': 'application/json',
                            },
                            body,
                        });
                        const data = await res.json();
                        if (!res.ok) { this.corrError = data.message || 'That request could not be submitted.'; this.corrBusy = false; return; }
                        window.location.reload();
                    } catch (e) {
                        this.corrError = 'Could not reach the server. Please try again.';
                        this.corrBusy = false;
                    }
                },

                /* ----------------------------------------------------------
                 | Request a section transfer.
                 |
                 | Only reachable once the child's sectioning is finalized —
                 | while it is a draft there is no published placement to move
                 | from, and `transfer.allowed` says exactly why when it is
                 | blocked rather than the button simply vanishing.
                 --------------------------------------------------------- */
                transferModalOpen: false, transferTarget: '', transferReason: '',
                transferBusy: false, transferError: '',

                get transfer() { return this.rec ? this.rec.transfer : null; },
                get transferOptions() { return this.transfer ? this.transfer.targets : []; },
                get hasPendingTransfer() { return !!(this.transfer && this.transfer.open); },
                get transferAllowed() { return !!(this.transfer && this.transfer.allowed); },
                get transferBlockedReason() { return this.transfer ? this.transfer.blocked_reason : null; },
                get transferMinReason() { return this.transfer ? this.transfer.min_reason_length : 10; },

                openTransferModal() {
                    if (!this.transferAllowed) return;
                    this.transferModalOpen = true; this.transferTarget = '';
                    this.transferReason = ''; this.transferError = '';
                },
                closeTransferModal() { this.transferModalOpen = false; this.transferBusy = false; },
                get transferSubmitDisabled() {
                    return !(this.transferTarget && this.transferReason.trim().length >= this.transferMinReason) || this.transferBusy;
                },

                async submitTransfer() {
                    if (this.transferSubmitDisabled) return;
                    this.transferBusy = true; this.transferError = '';
                    try {
                        const res = await fetch('{{ route('portal.transfers.store') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                student_id: this.activeChild.id,
                                to_section_id: this.transferTarget,
                                reason: this.transferReason.trim(),
                            }),
                        });
                        const data = await res.json();
                        if (!res.ok) { this.transferError = data.message || 'That request could not be submitted.'; this.transferBusy = false; return; }
                        window.location.reload();
                    } catch (e) {
                        this.transferError = 'Could not reach the server. Please try again.';
                        this.transferBusy = false;
                    }
                },

                /* Parent Portal account: compulsory through Elementary, the
                   family's choice from Junior High up, and only once enrolled. */
                get portalChoice() { return this.rec ? this.rec.portal_choice : null; },
                async setParentAccess(enabled) {
                    if (!this.rec || this.portalChoice.parent_required) return;
                    try {
                        const res = await fetch('{{ route('portal.parent-access') }}', {
                            method: 'PATCH',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({ student_id: this.activeChild.id, enabled }),
                        });
                        if (res.ok) window.location.reload();
                    } catch (e) { /* leave the toggle where it was */ }
                },

                goClearance() { this.go('clearance'); },
                goCashier() { this.go('clearance', { openDept: 'cashier' }); },
                goLibrary() { this.go('clearance', { openDept: 'library' }); },
                goAnnouncements() { this.go('announcements'); },
            };
        }
    </script>

    <div x-data="parentPortalData()" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>

        {{-- SIDEBAR BACKDROP (mobile only) --}}
        <div x-show="mobileSidebarOpen" x-cloak x-transition.opacity @click="mobileSidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

        {{-- SIDEBAR --}}
        {{-- Outer box: the ONLY element whose width drives the flex layout (and therefore the header/content position). Hover-expansion never touches this. --}}
        <aside
            :class="[collapsed ? 'lg:w-20' : 'lg:w-64', mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
            @mouseenter="sidebarMouseEnter()"
            @mouseleave="sidebarMouseLeave()"
            class="fixed inset-y-0 left-0 z-50 w-64 flex-none transition-[width,transform] duration-200 ease-out lg:relative lg:inset-auto lg:z-auto lg:overflow-visible"
        >
            {{-- Inner panel: normally fills the outer box exactly. While collapsed+hovered, it detaches into an absolutely-positioned overlay wider than the icon rail, so content underneath never shifts. --}}
            <div
                :class="(collapsed && sidebarHover) ? 'lg:absolute lg:inset-y-0 lg:left-0 lg:w-64 lg:shadow-2xl' : 'w-full'"
                class="relative z-10 flex h-full flex-col border-r border-slate-100 bg-white transition-[width] duration-150 ease-out dark:border-slate-800 dark:bg-slate-950"
            >
                <div :class="!navExpanded ? 'lg:justify-center lg:px-2' : ''" class="flex h-17 flex-none items-center justify-start px-4 gap-2.5">
                    <x-mmsc-logo class="h-10 w-10 flex-none" />
                    <div :class="!navExpanded ? 'lg:hidden' : ''" class="flex min-w-0 flex-1 flex-col leading-tight">
                        <span class="text-[18px] font-bold tracking-tight text-[#0A3E76] dark:text-white">MMSC</span>
                        <span class="text-[11px] font-semibold text-[#2080C2] dark:text-mmsc-sky">Parent Portal</span>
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
                                    @if ($n['count'])
                                        <span x-show="navExpanded" x-cloak class="flex-none rounded-full bg-[#eff6ff] px-1.5 py-0.5 text-[10.5px] font-bold text-[#0d4c8f] dark:bg-slate-700">{{ $n['count'] }}</span>
                                    @endif
                                    {{-- Floating tooltip: only relevant in the true icon-only state, before hover-expansion kicks in --}}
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
                    {{-- Child switcher --}}
                    <div class="relative hidden sm:block" @click.outside="childMenuOpen = false">
                        <button @click="childMenuOpen = !childMenuOpen" title="Switch child" class="flex h-9.5 items-center gap-2.25 rounded-lg border border-white/22 bg-white/10 px-2.75 cursor-pointer">
                            <span class="flex h-5.5 w-5.5 flex-none items-center justify-center rounded-full bg-[#fde047] text-[9.5px] font-bold text-[#0c4583]" x-text="activeChild.ini"></span>
                            <span class="flex flex-col items-start leading-tight">
                                <span class="whitespace-nowrap text-[11.5px] font-semibold text-white" x-text="activeChild.first"></span>
                                <span class="whitespace-nowrap text-[9.5px] text-blue-200" x-text="activeChild.grade"></span>
                            </span>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="12" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="childMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-70 w-65.5 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_12px_32px_-8px_rgba(15,23,42,.22)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-1.25 border-b border-slate-100 px-2.5 pb-2 pt-2.25 dark:border-slate-700">
                                <div class="text-[11px] font-bold uppercase tracking-[.06em] text-slate-400">Parent account · <span x-text="parent.name"></span></div>
                                <div class="mt-0.75 text-[11px] text-slate-400">Switch between your enrolled children</div>
                            </div>
                            <template x-for="(c, i) in childList" :key="c.name">
                                <button @click="selectChild(i)" :class="c.active ? 'bg-[#eff6ff]' : 'bg-transparent'" class="flex w-full items-center gap-2.5 rounded-lg border-none px-2.5 py-2.25 text-left cursor-pointer">
                                    <span class="flex h-7 w-7 flex-none items-center justify-center rounded-full text-[10.5px] font-bold" :style="'background:' + c.avBg + ';color:' + c.avFg" x-text="c.ini"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="c.name"></span>
                                        <span class="mt-0.25 block text-[10.5px] text-slate-400" x-text="c.sno + ' · ' + c.grade"></span>
                                    </span>
                                    <span :title="c.tagHint" class="flex-none rounded-full px-1.75 py-0.5 text-[9.5px] font-bold" :style="'background:' + c.tagBg + ';color:' + c.tagFg" x-text="c.tag"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="hidden h-9.5 items-center gap-2 rounded-lg border border-white/22 bg-white/10 px-3 sm:inline-flex">
                        <iconify-icon icon="solar:calendar-bold" width="15" class="flex-none text-blue-200"></iconify-icon>
                        <span class="whitespace-nowrap text-xs font-semibold text-white">S.Y. 2026–2027</span>
                        <span class="rounded-full bg-[#dcfce7] px-1.75 py-px text-[9.5px] font-bold tracking-wide text-[#16a34a]">ENROLLED</span>
                    </div>
                    <div class="flex items-center gap-0.5">
                        <button @click="dark = !dark" class="flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 cursor-pointer">
                            <iconify-icon :icon="dark ? 'solar:sun-2-bold' : 'solar:moon-stars-bold'" width="18"></iconify-icon>
                        </button>
                        <x-portal-notification-menu items="portalNotifications" count="portalNotificationCount" />
                    </div>
                    <span class="w-px h-6 bg-white/22 flex-none"></span>
                    <div class="relative" @click.outside="userMenuOpen = false">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-full border border-white/22 bg-white/10 py-1 pl-1 pr-2 cursor-pointer">
                            <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-[11.5px] font-bold text-white" x-text="parent.ini"></div>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-60 w-56.5 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-1.25 border-b border-slate-100 px-2.5 pb-2.25 pt-2.5 dark:border-slate-700">
                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="parent.name"></div>
                                <div class="text-[11px] text-slate-400" x-text="'Parent account · ' + kids.length + ' children linked'"></div>
                            </div>
                            <button @click="go('profile'); userMenuOpen = false" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-slate-600 dark:text-slate-300">
                                <iconify-icon icon="solar:user-circle-linear" width="15" class="flex-none"></iconify-icon>My Information
                            </button>
                            <button @click="go('settings'); userMenuOpen = false" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-slate-600 dark:text-slate-300">
                                <iconify-icon icon="solar:settings-linear" width="15" class="flex-none"></iconify-icon>Settings
                            </button>
                            <x-two-factor-menu-item />
                            <button type="submit" form="logout-form" class="flex w-full items-center gap-2.25 rounded-[7px] border-none bg-transparent px-2.5 py-2 text-left text-[12.5px] font-medium text-red-600">
                                <iconify-icon icon="solar:logout-2-linear" width="15" class="flex-none"></iconify-icon>Sign out
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="nsb flex-1 overflow-y-auto p-3 sm:p-6">

                {{-- ARCHIVE MODE BANNER --}}
                <div x-show="archiveMode" x-cloak class="mb-5 flex items-start gap-3 rounded-xl border border-slate-300 bg-slate-100 p-4 dark:border-slate-700 dark:bg-slate-800">
                    <iconify-icon icon="solar:archive-minimalistic-bold" width="19" class="mt-0.5 flex-none text-slate-600 dark:text-slate-300"></iconify-icon>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2.25">
                            <span class="text-[13.5px] font-bold text-slate-700 dark:text-slate-200">Read-Only Archive Access</span>
                            <span class="rounded-full bg-slate-200 px-2.25 py-0.5 text-[9.5px] font-bold text-slate-600 dark:bg-slate-700 dark:text-slate-300" x-text="archiveStatus"></span>
                        </div>
                        <div class="mt-1.25 max-w-180 text-[11.5px] leading-relaxed text-slate-500 dark:text-slate-400">
                            <span x-text="activeChild.first"></span>'s enrollment ended on <span x-text="archiveDate"></span>. You can still view and download past report cards, billing receipts, and certificates. Class schedules, LMS features, and active grading panels are disabled. Form 137 / SF10 is transmitted school-to-school on official request from the receiving school.
                        </div>
                    </div>
                </div>

                  {{-- DASHBOARD --}}
                <div x-show="screen === 'dashboard'" class="flex flex-col gap-5">

                    {{-- ============ HERO: who we are looking at + clearance ring ============ --}}
                    <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-7">

                        <div class="flex flex-wrap items-center gap-6 sm:gap-8">
                            <div class="min-w-0 flex-1 basis-60 py-1">
                                <p class="m-0 text-[11px] font-bold uppercase tracking-[.14em] text-mmsc-blue dark:text-mmsc-sky"
                                x-text="(new Date().getHours() < 12 ? 'Good morning' : (new Date().getHours() < 18 ? 'Good afternoon' : 'Good evening')) + ', ' + parent.first"></p>
                                <h2 class="m-0 mt-1 text-[22px] font-bold leading-tight tracking-tight text-slate-900 dark:text-white sm:text-[28px]" x-text="activeChild.name || 'No learner linked'"></h2>
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300" x-text="activeChild.level"></span>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300" x-text="'S.Y. ' + (rec ? rec.identity.academic_year : '')"></span>
                                    <span x-show="hasPendingTransfer" x-cloak class="rounded-full bg-blue-50 px-2.5 py-0.5 text-[10.5px] font-semibold text-mmsc-blue dark:bg-slate-800 dark:text-mmsc-sky">Transfer pending</span>
                                </div>
                            </div>

                            {{-- Clearance ring --}}
                            <button type="button" @click="goClearance()" class="group flex flex-none items-center gap-4 rounded-xl border border-slate-200 bg-white py-3 pl-3 pr-5 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800" aria-label="Open clearance monitor">
                                <span class="relative flex h-[72px] w-[72px] items-center justify-center">
                                    <svg viewBox="0 0 64 64" class="h-[72px] w-[72px] -rotate-90">
                                        <circle cx="32" cy="32" r="27" fill="none" stroke="#e2e8f0" stroke-width="6"/>
                                        <circle cx="32" cy="32" r="27" fill="none" stroke="#0d4c8f" stroke-width="6" stroke-linecap="round"
                                                stroke-dasharray="169.65" :stroke-dashoffset="169.65 - (169.65 * (clearanceTotal ? clearedCount / clearanceTotal : 0))"
                                                style="transition: stroke-dashoffset .6s ease"/>
                                    </svg>
                                    <span class="absolute text-[15px] font-bold text-slate-900 dark:text-white" x-text="clearedCount + '/' + clearanceTotal"></span>
                                </span>
                                <span class="text-left leading-tight">
                                    <span class="block text-[10px] font-bold uppercase tracking-[.1em] text-slate-400">Clearance</span>
                                    <span class="mt-0.5 block text-[13px] font-semibold text-slate-900 dark:text-white" x-text="holdCount ? (holdCount + ' on hold') : (pendCount ? (pendCount + ' pending') : 'All cleared')"></span>
                                    <span class="mt-0.5 flex items-center gap-1 text-[10.5px] text-mmsc-blue group-hover:underline dark:text-mmsc-sky">View details <iconify-icon icon="solar:arrow-right-linear" width="11"></iconify-icon></span>
                                </span>
                            </button>
                        </div>

                        {{-- Record strip --}}
                        <dl class="m-0 mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <template x-for="r in recordStrip" :key="r.label">
                                <div class="min-w-0 rounded-lg bg-slate-50 px-4 py-3 dark:bg-slate-800">
                                    <dt class="text-[9px] font-bold uppercase tracking-[.09em] text-slate-400" x-text="r.label"></dt>
                                    <dd class="m-0 mt-0.5 line-clamp-2 text-[12px] font-semibold leading-snug text-slate-800 dark:text-slate-100" :title="r.value" x-text="r.value"></dd>
                                </div>
                            </template>
                        </dl>
                    </section>

                    {{-- ============ KPI STRIP ============ --}}
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <template x-for="s in stats" :key="s.label">
                            <button type="button" @click="go(s.screen, s.extra)"
                                    class="group flex min-h-28 items-center gap-4 rounded-xl border border-slate-200 bg-white p-5 text-left shadow-sm transition hover:border-blue-200 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700">
                                <span class="flex h-12 w-12 flex-none items-center justify-center rounded-xl" :style="'background:' + s.tileBg">
                                    <iconify-icon :icon="s.icon" width="24" :style="'color:' + s.tileFg"></iconify-icon>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-bold leading-none tracking-tight text-slate-900 dark:text-white" :class="s.size" x-text="s.value"></span>
                                    <span class="mt-1.5 block truncate text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="s.label"></span>
                                    <span class="block truncate text-[11px]" :style="'color:' + s.tileFg" x-text="s.sub"></span>
                                </span>
                                <iconify-icon icon="solar:alt-arrow-right-linear" width="15" class="flex-none text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-mmsc-blue"></iconify-icon>
                            </button>
                        </template>
                    </div>

                    {{-- ============ MAIN GRID ============ --}}
                    <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-12">

                        {{-- LEFT: actions + clearance --}}
                        <div class="flex flex-col gap-5 xl:col-span-8">

                            {{-- What I need to do --}}
                            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                                <header class="flex items-center justify-between gap-3 px-5 pb-3 pt-5">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#eff6ff] dark:bg-slate-700"><iconify-icon icon="solar:checklist-minimalistic-bold" width="16" class="text-mmsc-blue dark:text-mmsc-sky"></iconify-icon></span>
                                        <h3 class="m-0 text-[14px] font-bold text-slate-900 dark:text-white">What I need to do</h3>
                                    </div>
                                    <span x-show="todo.length" x-cloak class="rounded-full bg-blue-50 px-2.5 py-0.5 text-[10.5px] font-semibold text-mmsc-blue dark:bg-slate-800 dark:text-mmsc-sky" x-text="todo.length + (todo.length === 1 ? ' task' : ' tasks')"></span>
                                </header>

                                <div class="flex flex-col gap-3 px-5 pb-5">
                                    <template x-for="(a, i) in todo" :key="i">
                                        <div class="flex items-center gap-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-4 dark:border-slate-700 dark:bg-slate-800">
                                            <iconify-icon :icon="a.icon" width="20" class="flex-none text-mmsc-blue dark:text-mmsc-sky"></iconify-icon>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold leading-snug text-slate-800" x-text="a.text"></div>
                                                <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400" x-text="a.meta"></div>
                                            </div>
                                            <button type="button" @click="go(a.screen, a.extra)" class="flex h-9 flex-none items-center gap-1.5 rounded-lg bg-white px-4 text-[12px] font-bold text-mmsc-blue shadow-sm ring-1 ring-slate-200 transition hover:bg-mmsc-blue hover:text-white hover:ring-mmsc-blue dark:bg-slate-900">
                                                <span x-text="a.action"></span><iconify-icon icon="solar:arrow-right-linear" width="12"></iconify-icon>
                                            </button>
                                        </div>
                                    </template>

                                    <template x-if="!todo.length">
                                        <div class="flex items-center gap-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-4 dark:border-slate-700 dark:bg-slate-800">
                                            <iconify-icon icon="solar:check-circle-bold" width="22" class="flex-none text-mmsc-blue dark:text-mmsc-sky"></iconify-icon>
                                            <div>
                                                <div class="text-[12.5px] font-bold text-slate-800 dark:text-slate-100">You're all caught up</div>
                                                <div class="text-[11.5px] text-slate-500 dark:text-slate-400">Nothing needs your attention right now.</div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </section>

                            {{-- Clearance at a glance --}}
                            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
                                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-blue-50 dark:bg-slate-800"><iconify-icon icon="solar:clipboard-check-bold" width="16" class="text-mmsc-blue dark:text-mmsc-sky"></iconify-icon></span>
                                        <div>
                                            <h3 class="m-0 text-[14px] font-bold leading-tight text-slate-900 dark:text-white">Clearance at a glance</h3>
                                            <p class="m-0 text-[11px] text-slate-400" x-text="clearedCount + ' of ' + clearanceTotal + ' offices cleared · ' + holdCount + ' on hold · ' + pendCount + ' awaiting sign-off'"></p>
                                        </div>
                                    </div>
                                    <button type="button" @click="goClearance()" class="flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-4 text-[12px] font-bold text-mmsc-blue transition hover:bg-[#eff6ff] dark:border-slate-600 dark:bg-slate-900 dark:text-mmsc-sky">
                                        Open monitor <iconify-icon icon="solar:arrow-right-linear" width="12"></iconify-icon>
                                    </button>
                                </header>

                                <div class="px-5 pt-4">
                                    <div class="flex gap-1">
                                        <template x-for="(c, i) in clearanceBar" :key="i"><span class="h-2 flex-1 rounded-full" :class="i < clearedCount ? 'bg-mmsc-blue' : 'bg-slate-200 dark:bg-slate-700'"></span></template>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
                                    <template x-for="d in depts" :key="d.key">
                                        <button type="button" @click="go('clearance', { openDept: d.key })"
                                                class="group flex min-h-[72px] items-center gap-3 rounded-lg border border-slate-200 bg-white px-3.5 py-3 text-left transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800">
                                            <span class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-blue-50 dark:bg-slate-800">
                                                <iconify-icon :icon="d.icon" width="20" class="text-mmsc-blue dark:text-mmsc-sky"></iconify-icon>
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-[12.5px] font-semibold text-slate-800 dark:text-slate-100" x-text="d.label"></span>
                                                <span class="mt-0.5 inline-block rounded-full bg-slate-100 px-2 py-px text-[9.5px] font-semibold tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300" x-text="d.status"></span>
                                            </span>
                                            <iconify-icon icon="solar:alt-arrow-right-linear" width="14" class="flex-none text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-mmsc-blue"></iconify-icon>
                                        </button>
                                    </template>
                                    <template x-if="!depts.length">
                                        <p class="m-0 text-[12px] text-slate-400 sm:col-span-2 lg:col-span-3">Clearance has not started for this learner yet.</p>
                                    </template>
                                </div>
                            </section>
                        </div>

                        {{-- RIGHT: quick actions + announcements + calendar --}}
                        <div class="flex flex-col gap-5 xl:col-span-4">

                            {{-- Quick actions --}}
                            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                                <div class="mb-4 flex items-center gap-2.5">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-700">
                                        <iconify-icon icon="solar:bolt-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    </div>
                                    <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Quick actions</h3>
                                </div>
                                <div class="flex flex-col gap-2.5">
                                    <template x-for="q in quickActions" :key="q.label">
                                        <button type="button" @click="go(q.screen, q.extra)"
                                                class="flex w-full items-center justify-center gap-2 rounded-lg border bg-white px-3 py-3 text-[13px] font-medium transition hover:bg-slate-50 dark:bg-slate-900"
                                                :style="'border-color:' + q.border + ';color:' + q.fg">
                                            <iconify-icon :icon="q.icon" width="16"></iconify-icon>
                                            <span x-text="q.label"></span>
                                        </button>
                                    </template>
                                </div>
                            </section>

                            {{-- Latest announcements --}}
                            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
                                <header class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-3 dark:border-slate-700">
                                    <div class="flex items-center gap-2">
                                        <iconify-icon icon="solar:notification-unread-lines-bold" width="17" class="text-mmsc-blue dark:text-mmsc-sky"></iconify-icon>
                                        <h3 class="m-0 text-[14px] font-bold text-slate-900 dark:text-white">Latest announcements</h3>
                                    </div>
                                    <button type="button" @click="goAnnouncements()" class="text-[11.5px] font-bold text-mmsc-blue hover:underline dark:text-mmsc-sky">View all</button>
                                </header>
                                <ul class="m-0 list-none p-0">
                                    <template x-for="(n, i) in latestNotices" :key="i">
                                        <li>
                                            <button type="button" @click="goAnnouncements()" class="flex w-full flex-col gap-1 border-b border-slate-100 px-4 py-2.5 text-left transition last:border-0 hover:bg-[#f8fafc] dark:border-slate-700 dark:hover:bg-slate-700/40">
                                                <span class="flex items-center justify-between gap-2">
                                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold uppercase tracking-wide" :style="'background:' + n.tagBg + ';color:' + n.tagFg" x-text="n.tag"></span>
                                                    <span class="text-[10.5px] text-slate-400" x-text="n.date"></span>
                                                </span>
                                                <span class="line-clamp-2 text-[12.5px] font-semibold leading-snug text-slate-700 dark:text-slate-200" x-text="n.title"></span>
                                            </button>
                                        </li>
                                    </template>
                                    <template x-if="!latestNotices.length">
                                        <li class="px-4 py-5 text-center text-[12px] text-slate-400">No announcements yet.</li>
                                    </template>
                                </ul>
                            </section>

                            {{-- Upcoming on the calendar --}}
                            <section class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                                <div class="mb-3 flex items-center gap-2">
                                    <iconify-icon icon="solar:calendar-bold" width="17" class="text-mmsc-blue dark:text-mmsc-sky"></iconify-icon>
                                    <h3 class="m-0 text-[14px] font-bold text-slate-900 dark:text-white">Upcoming on the calendar</h3>
                                </div>
                                <ol class="relative m-0 flex list-none flex-col gap-3 p-0 before:absolute before:bottom-1 before:left-[5px] before:top-1 before:w-px before:bg-slate-200 dark:before:bg-slate-600">
                                    <template x-for="d in calendarStrip.slice(0, 5)" :key="d.id">
                                        <li class="relative flex items-start gap-3 pl-0">
                                            <span class="relative z-10 mt-1 h-[11px] w-[11px] flex-none rounded-full ring-2 ring-white dark:ring-slate-800" :style="'background:#' + d.fill"></span>
                                            <span class="min-w-0">
                                                <span class="block text-[12.5px] font-semibold leading-snug text-slate-700 dark:text-slate-200" x-text="d.label"></span>
                                                <span class="block text-[11px] text-slate-400" x-text="d.range_label"></span>
                                            </span>
                                        </li>
                                    </template>
                                    <template x-if="!calendarStrip.length">
                                        <li class="pl-5 text-[12px] text-slate-400">Nothing coming up.</li>
                                    </template>
                                </ol>
                            </section>
                        </div>
                    </div>

                    {{-- Prefer your original combined widget? Uncomment it and delete the two cards above:
                    <x-family-updates-widget announcements="announcements" calendar="calendarStrip" /> --}}
                </div>

                {{-- MY INFORMATION --}}
                <div x-show="screen === 'profile'" x-cloak class="flex flex-col gap-5">
                    <div class="flex flex-wrap items-center gap-5 rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex h-19 w-19 flex-none items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-[26px] font-bold text-white" x-text="activeChild.ini"></div>
                        <div class="min-w-40 flex-1 overflow-hidden">
                            <h2 class="m-0 text-[19px] font-bold tracking-tight text-slate-900 dark:text-white" x-text="activeChild.name"></h2>
                            <p class="m-0 mt-1 text-[12.5px] text-slate-500 dark:text-slate-400" x-text="'Student No. ' + activeChild.sno + ' · LRN ' + activeChild.lrn + ' · ' + activeChild.grade"></p>
                            <div class="mt-2.75 flex flex-wrap gap-2">
                                <span class="rounded-full bg-[#dcfce7] px-2.5 py-0.75 text-[10.5px] font-semibold text-[#16a34a]">Officially Enrolled</span>
                                <span class="rounded-full bg-[#eff6ff] px-2.5 py-0.75 text-[10.5px] font-semibold text-[#2563eb]" x-text="activeChild.level"></span>
                                <span x-show="hasPendingTransfer" x-cloak class="rounded-full bg-[#fef3c7] px-2.5 py-0.75 text-[10.5px] font-semibold text-[#b45309]">Transfer Pending</span>
                            </div>
                        </div>
                        <button @click="openCorrection('')" :disabled="!hasRecord" class="flex h-9 flex-none items-center gap-1.75 rounded-[9px] border border-slate-200 bg-white px-3.5 text-xs font-medium text-slate-500 cursor-pointer disabled:cursor-not-allowed disabled:opacity-50 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-300">
                            <iconify-icon icon="solar:pen-linear" width="15"></iconify-icon>Request a correction
                        </button>
                        <button @click="openTransferModal()" :title="transferAllowed ? 'Request a move to another section' : (transferBlockedReason || '')" :class="transferAllowed ? 'bg-mmsc-blue cursor-pointer' : 'bg-slate-300 cursor-not-allowed dark:bg-slate-600'" class="flex h-9 flex-none items-center gap-1.75 rounded-[9px] border-none px-3.5 text-xs font-semibold text-white">
                            <iconify-icon icon="solar:transfer-horizontal-linear" width="15"></iconify-icon>
                            <span x-text="hasPendingTransfer ? 'Transfer requested' : 'Request Section Transfer'"></span>
                        </button>
                    </div>

                    <div class="flex items-start gap-2.75 rounded-[10px] border border-[#dbeafe] bg-[#eff6ff] px-4 py-3.25 dark:border-slate-700 dark:bg-slate-800">
                        <iconify-icon icon="solar:shield-check-bold" width="17" class="mt-0.5 flex-none text-mmsc-blue"></iconify-icon>
                        <p class="m-0 text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-300">This record is maintained by the Registrar's Office and is read-only here. Corrections to your child's name, birth date or LRN require a supporting document — file a correction request and the registrar will review it.</p>
                    </div>

                    <div class="grid grid-cols-1 items-start gap-5 md:grid-cols-2 xl:grid-cols-3">
                        <template x-for="p in profileCards" :key="p.title">
                            <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="mb-3.5 flex items-center gap-2.25">
                                    <iconify-icon :icon="p.icon" width="17" class="text-mmsc-blue"></iconify-icon>
                                    <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-white" x-text="p.title"></h3>
                                </div>
                                <div class="flex flex-col gap-2.75">
                                    <template x-for="r in p.rows" :key="r.label">
                                        <div class="flex flex-col gap-0.5 border-b border-slate-100 pb-2.25 last:border-0 last:pb-0 dark:border-slate-700">
                                            <span class="text-[10.5px] font-semibold uppercase tracking-[.05em] text-slate-400" x-text="r.label"></span>
                                            <span class="text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="r.value"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- CLEARANCE --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-5">
                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex flex-wrap items-center justify-between gap-5">
                            <div>
                                <div class="text-[11px] font-semibold uppercase tracking-[.06em] text-slate-400">Clearance progress · S.Y. 2026–2027</div>
                                <div class="mt-1.75 flex items-baseline gap-2.25">
                                    <span class="text-[32px] font-bold leading-none tracking-tight text-slate-900 dark:text-white" x-text="clearedCount + ' of ' + clearanceTotal"></span>
                                    <span class="text-[12.5px] font-semibold text-slate-500 dark:text-slate-400">offices cleared</span>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-5.5">
                                <div class="flex items-center gap-2"><span class="h-2.25 w-2.25 rounded-full bg-[#16a34a]"></span><span class="text-[11.5px] text-slate-500 dark:text-slate-400" x-text="clearedCount + ' cleared'"></span></div>
                                <div class="flex items-center gap-2"><span class="h-2.25 w-2.25 rounded-full bg-[#f59e0b]"></span><span class="text-[11.5px] text-slate-500 dark:text-slate-400" x-text="pendCount + ' awaiting sign-off'"></span></div>
                                <div class="flex items-center gap-2"><span class="h-2.25 w-2.25 rounded-full bg-[#dc2626]"></span><span class="text-[11.5px] text-slate-500 dark:text-slate-400" x-text="holdCount + ' on hold'"></span></div>
                            </div>
                        </div>
                        <div class="mt-4.5 flex gap-1.25">
                            <template x-for="(c, i) in clearanceBar" :key="i">
                                <span class="h-2 flex-1 rounded-full" :style="'background:' + c"></span>
                            </template>
                        </div>
                        <p class="m-0 mt-3.5 text-[11.5px] leading-relaxed text-slate-400">Each office signs off in the Registrar system — this page reflects that change immediately. Documents that require clearance are released only once every gating office is green.</p>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-700">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-white">Department clearance</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Tap a row to see the exact reason and how to settle it</div>
                        </div>
                        <template x-for="d in depts" :key="d.key">
                            <div class="border-b border-slate-100 last:border-0 dark:border-slate-700">
                                <button @click="toggleDept(d.key)" class="flex w-full items-center gap-3.5 border-none px-5 py-3.75 text-left cursor-pointer bg-white dark:bg-slate-800">
                                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-[9px]" :style="'background:' + d.tileBg">
                                        <iconify-icon :icon="d.icon" width="18" :style="'color:' + d.tileFg"></iconify-icon>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[13px] font-semibold text-slate-700 dark:text-slate-200" x-text="d.label"></div>
                                        <div class="text-[11px] text-slate-400" x-text="d.officer"></div>
                                    </div>
                                    <div class="hidden min-w-32.5 flex-none text-right text-[11px] text-slate-400 sm:block" x-text="d.updated"></div>
                                    <span class="flex-none rounded-full px-2.75 py-1 text-[10.5px] font-bold tracking-[.03em]" :style="'background:' + d.chipBg + ';color:' + d.chipFg" x-text="d.status"></span>
                                    <iconify-icon :icon="d.open ? 'solar:alt-arrow-up-linear' : 'solar:alt-arrow-down-linear'" width="15" class="flex-none text-slate-300"></iconify-icon>
                                </button>
                                <div x-show="d.open" x-cloak class="px-5 pb-4.5 sm:pl-17.5" :style="'background:#ffffff'">
                                    <div class="grid grid-cols-1 gap-4 rounded-[10px] border p-4 sm:grid-cols-3" :style="'border-color:' + d.detailBorder + ';background:' + d.detailBg">
                                        <template x-for="x in d.detail" :key="x.label">
                                            <div>
                                                <div class="text-[10px] font-bold uppercase tracking-[.07em] text-slate-400" x-text="x.label"></div>
                                                <div class="mt-1 text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="x.value"></div>
                                            </div>
                                        </template>
                                    </div>
                                    <div x-show="d.how" class="mt-2.75 flex items-center gap-2.25">
                                        <iconify-icon icon="solar:info-circle-bold" width="14" class="flex-none text-slate-400"></iconify-icon>
                                        <span class="text-[11.5px] text-slate-500 dark:text-slate-400" x-text="d.how"></span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- DOCUMENTS — real. Backed by DocumentRequestPresenter::family();
                     each document's gate comes from mmsc.documents.catalog, so
                     this screen shows exactly the offices that document needs
                     and never all seven. --}}
                <div x-show="screen === 'documents'" x-cloak class="flex flex-col gap-5">
                    <div class="flex w-fit gap-1.5 rounded-[10px] bg-slate-100 p-1 dark:bg-slate-800">
                        <template x-for="t in docTabs" :key="t.key">
                            <button @click="goDocTab(t.key)" :class="docTab === t.key ? 'bg-white text-mmsc-blue dark:bg-slate-700' : 'bg-transparent text-slate-500 dark:text-slate-400'" class="flex cursor-pointer items-center gap-1.75 rounded-lg border-none px-4 py-2 text-[12.5px] font-semibold">
                                <iconify-icon :icon="t.icon" width="15"></iconify-icon><span x-text="t.label"></span>
                                <span x-show="t.count" class="rounded-full px-1.75 py-0.25 text-[10px] font-bold" :class="docTab === t.key ? 'bg-mmsc-blue text-white' : 'bg-slate-200 text-slate-500 dark:bg-slate-600'" x-text="t.count"></span>
                            </button>
                        </template>
                    </div>

                    {{-- Request a document --}}
                    <div x-show="docTab === 'request'" x-cloak class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[1.5fr_1fr]">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                            <div class="relative mb-4 flex items-center gap-2">
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-white">Choose a document</h3>
                                <button @click="toggleDocHelp()" @mouseenter="docHelpHover = true" @mouseleave="docHelpHover = false" title="Which documents can be requested here?" class="flex h-6 w-6 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-mmsc-blue dark:bg-slate-900">
                                    <iconify-icon icon="solar:question-circle-bold" width="14"></iconify-icon>
                                </button>
                                <div x-show="docHelpOpen" x-cloak @mouseenter="docHelpHover = true" @mouseleave="docHelpHover = false" class="absolute left-0 top-[calc(100%+8px)] z-20 w-90 max-w-[calc(100vw-60px)] rounded-[10px] border border-slate-200 bg-white p-3.5 shadow-[0_18px_40px_-12px_rgba(15,23,42,.3)] dark:border-slate-700 dark:bg-slate-800">
                                    <p class="m-0 text-[11.5px] leading-relaxed text-slate-500 dark:text-slate-400">Only documents the Registrar's Office issues to enrolled learners are listed. Items marked <strong class="text-[#d97706]">clearance-gated</strong> are logged straight away and released once the offices listed on them sign off — each document has its own, not all seven. <strong class="text-[#b91c1c]">SF10 / Form 137</strong> is the permanent academic record and is transferred school-to-school under DepEd Order No. 54 s. 2016.</p>
                                </div>
                            </div>
                            <div class="flex flex-col gap-2.25">
                                <template x-for="c in catalog" :key="c.key">
                                    <button @click="selectDoc(c)" class="flex w-full cursor-pointer items-start gap-3 rounded-[10px] border-[1.5px] px-3.75 py-3.5 text-left" :style="{ borderColor: c.school_to_school ? (c.selected ? '#b91c1c' : '#fecaca') : (c.selected ? '#0d4c8f' : '#f1f5f9'), background: c.school_to_school ? '#fef2f2' : (c.selected ? '#eff6ff' : '#ffffff') }">
                                        <span class="mt-0.25 flex h-4.25 w-4.25 flex-none items-center justify-center rounded-full border-2" :style="{ borderColor: c.school_to_school ? '#fca5a5' : (c.selected ? '#0d4c8f' : '#cbd5e1') }">
                                            <span class="h-1.75 w-1.75 rounded-full" :style="{ background: c.selected ? (c.school_to_school ? '#b91c1c' : '#0d4c8f') : 'transparent' }"></span>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2.25">
                                                <span class="text-[13px] font-semibold text-slate-700 dark:text-slate-200" x-text="c.label"></span>
                                                <span x-show="c.gated" class="rounded-full bg-[#fef9c3] px-2 py-0.5 text-[9.5px] font-bold uppercase tracking-[.04em] text-[#a16207]">Clearance-gated</span>
                                                <span x-show="c.school_to_school" class="rounded-full bg-[#fee2e2] px-2 py-0.5 text-[9.5px] font-bold uppercase tracking-[.04em] text-[#b91c1c]">School-to-school only</span>
                                            </div>
                                            <div class="mt-0.75 text-[11.5px] text-slate-400" x-text="c.note"></div>
                                            {{-- The offices this particular document waits on. --}}
                                            <div x-show="c.gated" class="mt-1.5 flex flex-wrap items-center gap-1.25">
                                                <span class="text-[10px] font-semibold uppercase tracking-[.05em] text-slate-400">Needs</span>
                                                <template x-for="o in c.clearance" :key="o">
                                                    <span class="rounded bg-slate-100 px-1.5 py-0.25 text-[10px] font-medium text-slate-500 dark:bg-slate-700 dark:text-slate-300" x-text="o"></span>
                                                </template>
                                            </div>
                                            <div x-show="c.holds && c.holds.length" x-cloak class="mt-1.5 flex items-center gap-1.5 text-[10.5px] font-semibold text-[#b91c1c]">
                                                <iconify-icon icon="solar:danger-triangle-bold" width="12"></iconify-icon>
                                                <span x-text="'On hold at ' + (c.holds || []).join(', ')"></span>
                                            </div>
                                        </div>
                                        <span class="flex-none text-[11.5px] font-semibold" :style="{ color: c.school_to_school ? '#b91c1c' : '#64748b' }" x-text="c.turnaround"></span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                            <h3 class="m-0 mb-4 text-[13.5px] font-semibold text-slate-900 dark:text-white">Request details</h3>
                            <div class="flex flex-col gap-3.5">
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Selected document</label>
                                    <div class="flex min-h-10 items-center rounded-[9px] border border-slate-200 bg-slate-50 px-2.75 py-2.25 text-[12.5px] font-medium text-slate-700 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200" x-text="selectedLabel || 'Choose a document from the left'"></div>
                                </div>

                                {{-- SF10: a record transfer, so the form asks for the
                                     receiving school rather than a copy count. --}}
                                <template x-if="isSchoolToSchool">
                                    <div class="flex flex-col gap-3.5">
                                        <div class="flex items-start gap-2.5 rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.25 py-3">
                                            <iconify-icon icon="solar:shield-warning-bold" width="16" class="mt-0.25 flex-none text-[#b91c1c]"></iconify-icon>
                                            <span class="text-[11.5px] leading-relaxed text-[#991b1b]">This is the <strong>permanent academic record</strong>. It is transmitted school-to-school, not handed over the counter — tell us where it should go and the Registrar will coordinate the transfer.</span>
                                        </div>
                                        <div class="flex flex-col gap-1.5">
                                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Receiving school <span class="text-[#dc2626]">*</span></label>
                                            <input x-model="s2sSchool" placeholder="e.g. Dasmariñas East Integrated HS" class="h-10 rounded-[9px] border border-slate-200 bg-slate-50 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                        </div>
                                        <div class="flex flex-col gap-1.5">
                                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Their registrar / contact person</label>
                                            <input x-model="s2sContact" placeholder="Optional" class="h-10 rounded-[9px] border border-slate-200 bg-slate-50 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                        </div>
                                        <div class="flex flex-col gap-1.5">
                                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Their official email</label>
                                            <input type="email" x-model="s2sEmail" placeholder="Optional" class="h-10 rounded-[9px] border border-slate-200 bg-slate-50 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                        </div>
                                        <div class="flex flex-col gap-1.5">
                                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Reason for transfer <span class="text-[#dc2626]">*</span></label>
                                            <input x-model="s2sReason" placeholder="e.g. Family relocating" class="h-10 rounded-[9px] border border-slate-200 bg-slate-50 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                        </div>
                                        <div class="flex flex-col gap-1.5">
                                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Preferred transmittal</label>
                                            <select x-model="s2sMethod" class="h-10 rounded-[9px] border border-slate-200 bg-slate-50 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                                <template x-for="(label, key) in s2sMethods" :key="key">
                                                    <option :value="key" x-text="label"></option>
                                                </template>
                                            </select>
                                        </div>
                                    </div>
                                </template>

                                {{-- Everything else: an ordinary counter document. --}}
                                <template x-if="!isSchoolToSchool">
                                    <div class="flex flex-col gap-3.5">
                                        <div class="flex flex-col gap-1.5">
                                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Purpose</label>
                                            <select x-model="docPurpose" class="h-10 rounded-[9px] border border-slate-200 bg-slate-50 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                                <template x-for="p in docPurposes" :key="p">
                                                    <option :value="p" x-text="p"></option>
                                                </template>
                                            </select>
                                        </div>
                                        <div class="flex flex-col gap-1.5">
                                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Number of copies</label>
                                            <input type="number" min="1" :max="docs.max_copies" x-model="docCopies" class="h-10 rounded-[9px] border border-slate-200 bg-slate-50 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                                        </div>
                                    </div>
                                </template>

                                <div class="flex flex-col gap-1.5">
                                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Note to the registrar</label>
                                    <textarea x-model="docNote" rows="3" placeholder="Optional" class="resize-y rounded-[9px] border border-slate-200 bg-slate-50 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                                </div>

                                {{-- Only the offices that gate *this* document, and only
                                     when they are genuinely holding the learner. --}}
                                <div x-show="selectedHolds.length" x-cloak class="flex items-start gap-2.5 rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.25 py-3">
                                    <iconify-icon icon="solar:danger-triangle-bold" width="16" class="mt-0.25 flex-none text-[#dc2626]"></iconify-icon>
                                    <span class="text-[11.5px] leading-relaxed text-[#991b1b]">This document is gated by <strong x-text="selectedHolds.join(', ')"></strong>, which currently <span x-text="selectedHolds.length === 1 ? 'has' : 'have'"></span> a hold on this record. Your request will still be logged and tagged <strong>On Hold — Clearance Pending</strong> until it is settled.</span>
                                </div>
                                {{-- Waiting, not held: the offices simply have not signed
                                     yet. Warned about before filing so the family is not
                                     surprised, but explicitly told nothing is owed. --}}
                                <div x-show="!selectedHolds.length && selectedEntry && selectedEntry.outcome === 'waiting'" x-cloak class="flex items-start gap-2.5 rounded-[9px] border border-[#fde68a] bg-[#fffbeb] px-3.25 py-3">
                                    <iconify-icon icon="solar:clock-circle-bold" width="16" class="mt-0.25 flex-none text-[#d97706]"></iconify-icon>
                                    <span class="text-[11.5px] leading-relaxed text-[#92400e]">This document needs sign-off from <strong x-text="selectedGates.join(', ')"></strong> before it can be released. Your request will be logged now and released once the clearance round completes — <strong>nothing is owed and no payment is needed</strong>.</span>
                                </div>

                                <div x-show="docError" x-cloak class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.25 py-2.5 text-[11.5px] text-[#991b1b]" x-text="docError"></div>

                                <button @click="submitDocRequest()" :disabled="!docCanSubmit" :class="docCanSubmit ? 'cursor-pointer bg-mmsc-blue' : 'cursor-not-allowed bg-slate-300 dark:bg-slate-600'" class="flex h-10 items-center justify-center gap-1.75 rounded-[9px] border-none text-[12.5px] font-semibold text-white">
                                    <iconify-icon icon="solar:file-send-bold" width="16"></iconify-icon>
                                    <span x-text="docBusy ? 'Submitting…' : (isSchoolToSchool ? 'Start school-to-school request' : 'Submit request')"></span>
                                </button>
                                <p class="m-0 text-center text-[11px] text-slate-400">Appears in the registrar's <em>Learner requests</em> queue straight away</p>
                            </div>
                        </div>
                    </div>

                    {{-- My requests --}}
                    <div x-show="docTab === 'active'" x-cloak class="flex flex-col gap-3.5">
                        <div x-show="docJustSubmitted" x-cloak class="flex items-center gap-2.5 rounded-[10px] border border-[#bbf7d0] bg-[#f0fdf4] px-4 py-3 text-[12px] font-semibold text-[#166534]">
                            <iconify-icon icon="solar:check-circle-bold" width="16"></iconify-icon>
                            <span>Request logged — <span x-text="docJustSubmitted"></span></span>
                        </div>

                        <template x-if="!docRequests.length">
                            <div class="rounded-xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center dark:border-slate-600 dark:bg-slate-800">
                                <iconify-icon icon="solar:clipboard-list-bold" width="28" class="text-slate-300"></iconify-icon>
                                <div class="mt-2 text-[13px] font-semibold text-slate-500 dark:text-slate-300">No open requests</div>
                                <p class="m-0 mt-1 text-[11.5px] text-slate-400">Anything you file will appear here with its progress.</p>
                            </div>
                        </template>

                        <template x-for="r in docRequests" :key="r.id">
                            <div class="rounded-xl border border-slate-200 bg-white px-5.5 py-5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-[14px] font-semibold text-slate-900 dark:text-white" x-text="r.doc"></span>
                                            <span x-show="r.school_to_school" class="rounded-full bg-[#fee2e2] px-2 py-0.5 text-[9.5px] font-bold uppercase tracking-[.04em] text-[#b91c1c]">School-to-school</span>
                                        </div>
                                        <div class="mt-0.75 text-[11.5px] text-slate-400" x-text="r.reference + ' · ' + r.copies + ' · ' + r.purpose + ' · Filed ' + r.filed"></div>
                                        <div x-show="r.receiving_school" x-cloak class="mt-0.5 text-[11.5px] text-slate-400" x-text="'To: ' + r.receiving_school"></div>
                                    </div>
                                    <span class="flex-none rounded-full px-2.75 py-1 text-[10.5px] font-bold" :style="{ background: r.chipBg, color: r.chipFg }" x-text="r.status_label"></span>
                                </div>

                                <div class="mt-4.5 flex items-start">
                                    <template x-for="(t, i) in r.track" :key="i">
                                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                                            <div class="flex items-center">
                                                <span class="flex h-6.5 w-6.5 flex-none items-center justify-center rounded-full border-2" :style="{ background: docStepMeta(t.state).dotBg, borderColor: docStepMeta(t.state).ring }">
                                                    <iconify-icon :icon="docStepMeta(t.state).icon" width="13" :style="{ color: docStepMeta(t.state).iconFg }"></iconify-icon>
                                                </span>
                                                <span x-show="i < r.track.length - 1" class="h-0.5 flex-1" :style="{ background: docStepMeta(t.state).line }"></span>
                                            </div>
                                            <div class="pr-3.5">
                                                <div class="text-[11.5px] font-semibold" :style="{ color: docStepMeta(t.state).fg }" x-text="t.label"></div>
                                                <div class="mt-0.25 text-[10.5px] text-slate-400" x-text="t.when"></div>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="mt-4 grid grid-cols-1 gap-4.5 border-t border-slate-100 pt-3.75 dark:border-slate-700 lg:grid-cols-[1.3fr_1fr]">
                                    <div>
                                        <div class="mb-2 text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">Activity</div>
                                        <div class="flex flex-col gap-1.75">
                                            <template x-for="(l, i) in r.log" :key="i">
                                                <div class="flex items-baseline gap-2.5">
                                                    <span class="w-14.5 flex-none text-[10.5px] text-slate-400" x-text="l.date"></span>
                                                    <span class="text-[11.5px] text-slate-600 dark:text-slate-300" x-text="l.text"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- Blocked: named offices, with what each one is owed. --}}
                                    <div x-show="r.blockers.length" x-cloak class="flex flex-col gap-2 rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-3.75 py-3.25">
                                        <div class="text-[11px] font-bold uppercase tracking-[.05em] text-[#991b1b]">Blocked by clearance</div>
                                        <template x-for="(b, i) in r.blockers" :key="i">
                                            <div class="flex items-start gap-2 text-[11.5px] text-[#991b1b]">
                                                <iconify-icon icon="solar:danger-triangle-bold" width="14" class="mt-0.5 flex-none"></iconify-icon><span x-text="b.text"></span>
                                            </div>
                                        </template>
                                        <button @click="go('clearance')" class="mt-1 flex h-7.5 items-center justify-center gap-1.5 rounded-lg border border-[#fecaca] bg-white text-[11px] font-semibold text-[#991b1b] dark:bg-slate-800">
                                            Open clearance <iconify-icon icon="solar:arrow-right-linear" width="11"></iconify-icon>
                                        </button>
                                    </div>

                                    {{-- Waiting on an office that simply has not answered.
                                         Deliberately not dressed up as a hold — nobody has
                                         refused anything, and telling a family otherwise
                                         sends them to settle a debt they do not have. --}}
                                    <div x-show="!r.blockers.length && !r.ready && r.explanation" x-cloak class="flex flex-col gap-2 rounded-[10px] border border-[#fde68a] bg-[#fffbeb] px-3.75 py-3.25">
                                        <div class="text-[11px] font-bold uppercase tracking-[.05em] text-[#a16207]">Cannot be released yet</div>
                                        <div class="text-[11.5px] leading-relaxed text-[#a16207]" x-text="r.explanation"></div>
                                    </div>

                                    <div x-show="r.ready" x-cloak class="flex flex-col gap-2 rounded-[10px] border border-[#bbf7d0] bg-[#f0fdf4] px-3.75 py-3.25">
                                        <div class="text-[11px] font-bold uppercase tracking-[.05em] text-[#166534]">Ready for release</div>
                                        <div class="text-[11.5px] leading-relaxed text-[#15803d]">Claim at the Registrar's Office, Ground Floor — Mon to Fri, 8:00 AM to 4:00 PM. Bring a valid ID.</div>
                                    </div>
                                </div>

                                <div x-show="r.status === 'submitted' || r.status === 'on_hold' || r.status === 'processing'" x-cloak class="mt-3 flex justify-end">
                                    <button @click="cancelDocRequest(r.id)" :disabled="docBusy" class="text-[11px] font-semibold text-slate-400 underline underline-offset-2 hover:text-[#dc2626]">Cancel this request</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- History --}}
                    <div x-show="docTab === 'history'" x-cloak class="overflow-hidden rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                        <h3 class="m-0 mb-3.5 text-[13.5px] font-semibold text-slate-900 dark:text-white">All registrar transactions</h3>
                        <template x-if="!docHistory.length">
                            <p class="m-0 py-6 text-center text-[12px] text-slate-400">Nothing filed yet.</p>
                        </template>
                        <div x-show="docHistory.length" class="nsb overflow-x-auto">
                        <table class="w-full min-w-150 border-collapse text-left text-[12.5px]">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-700">
                                    <th class="pb-2.5 text-[11px] font-semibold uppercase tracking-[.04em] text-slate-400">Reference</th>
                                    <th class="pb-2.5 text-[11px] font-semibold uppercase tracking-[.04em] text-slate-400">Transaction</th>
                                    <th class="pb-2.5 text-[11px] font-semibold uppercase tracking-[.04em] text-slate-400">Filed</th>
                                    <th class="pb-2.5 text-[11px] font-semibold uppercase tracking-[.04em] text-slate-400">Closed</th>
                                    <th class="pb-2.5 text-right text-[11px] font-semibold uppercase tracking-[.04em] text-slate-400">Outcome</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="h in docHistory" :key="h.reference">
                                    <tr class="border-b border-slate-100 dark:border-slate-700">
                                        <td class="py-2.75 pr-2 font-semibold text-slate-700 dark:text-slate-200" x-text="h.reference"></td>
                                        <td class="py-2.75 pr-2 text-slate-600 dark:text-slate-300" x-text="h.item"></td>
                                        <td class="py-2.75 pr-2 text-slate-500" x-text="h.filed"></td>
                                        <td class="py-2.75 pr-2 text-slate-500" x-text="h.closed"></td>
                                        <td class="py-2.75 text-right">
                                            <span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" :style="{ background: h.chipBg, color: h.chipFg }" x-text="h.outcome"></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        </div>
                    </div>
                </div>

                {{-- RE-ENROLLMENT — not yet wired to real data; see DOCUMENTS above. --}}
                {{-- ================= RE-ENROLLMENT =================
                     Layout follows the design handoff; the LOGIC deliberately does
                     not, in two places the handoff got backwards:

                     1. It gated the whole screen on "clearance 7 of 7" with the
                        proceed button dead. Confirming you are returning is the
                        one thing a family can always do, and it is most useful to
                        the school *before* the account is settled — refusing the
                        answer would tell a family their child cannot come back
                        when the truth is that an invoice is open. Clearance is
                        shown here and gates the Registrar's finalization instead.
                     2. Its five-step stepper (Reservation → Clearance →
                        Requirements → Assessment → Enrolled) hard-coded a
                        sequence that is not universal. The single "what's next"
                        line is derived from the candidacy's real state.        --}}
                <div x-show="screen === 'reenroll'" x-cloak class="flex flex-col gap-5">

                    {{-- Nothing to show until the year-end rollover reaches them.
                         An invented "opens April 1" would be a date nobody set. --}}
                    <template x-if="!reenroll">
                        <x-coming-soon
                            icon="solar:restart-square-bold"
                            title="Re-enrollment isn't open yet"
                            note="Once this learner's end-of-year result is approved, their place for next school year will appear here for you to confirm."
                        />
                    </template>

                    <template x-if="reenroll">
                        <div class="flex flex-col gap-5">
                            {{-- Header: the incoming year and where they're going --}}
                            <div class="flex flex-wrap items-center justify-between gap-5.5 rounded-xl border border-slate-200 bg-white p-6 dark:border-slate-700 dark:bg-slate-800">
                                <div class="min-w-70">
                                    <div class="text-[11px] font-semibold uppercase tracking-[.06em] text-slate-400">Incoming school year</div>
                                    <h2 class="mt-1.75 text-[26px] font-bold tracking-[-.02em] text-slate-900 dark:text-white" x-text="'S.Y. ' + reenroll.to_academic_year"></h2>
                                    <p class="mt-1.75 text-[12.5px] text-slate-500" x-text="reenroll.destination + ' · Continuing learner'"></p>
                                    <p class="mt-2 text-[11px] text-slate-400">
                                        End-of-year result: <strong class="text-slate-600 dark:text-slate-300" x-text="reenroll.outcome"></strong>
                                    </p>
                                </div>
                                <div class="flex flex-col items-end gap-2.5">
                                    <span class="rounded-full px-3.25 py-1.25 text-[11px] font-bold uppercase tracking-[.04em]"
                                          :style="{ background: reenroll.status_bg, color: reenroll.status_fg }"
                                          x-text="reenroll.status_label"></span>
                                    <span class="max-w-60 text-right text-[11px] text-slate-400" x-text="reenroll.next_step.label"></span>
                                </div>
                            </div>

                            {{-- Step 1 — confirm intent. Available regardless of
                                 clearance, which is the correction to the handoff. --}}
                            <template x-if="reenroll.can_confirm">
                                <div class="rounded-xl border border-[#bfdbfe] bg-[#eff6ff] p-5.5">
                                    <div class="mb-3 flex items-center gap-2.5">
                                        <iconify-icon icon="solar:hand-shake-bold" width="19" class="text-[#1d4ed8]"></iconify-icon>
                                        <h3 class="m-0 text-sm font-bold text-[#1e40af]">Is your child returning next school year?</h3>
                                    </div>
                                    <p class="m-0 max-w-160 text-[12.5px] leading-relaxed text-[#1e40af]">
                                        Telling us early helps the school plan sections and prepare the assessment. You can confirm now even if something is still outstanding below — settling that comes later, and the Registrar completes the enrollment once it is done.
                                    </p>

                                    {{-- Senior High streams by strand and only the
                                         family chooses. Offered only where the
                                         rollover flagged it. --}}
                                    <template x-if="reNeedsStrand">
                                        <div class="mt-4 max-w-110">
                                            <label class="mb-1.5 block text-[11px] font-semibold text-[#1e40af]">
                                                Choose a Senior High track and strand <span class="text-[#b91c1c]">*</span>
                                            </label>
                                            <select x-model="reStrand" class="h-9.5 w-full rounded-lg border border-[#bfdbfe] bg-white px-2.75 text-[12.5px] text-slate-800 outline-none dark:bg-slate-900 dark:text-slate-200">
                                                <option value="">Select a strand…</option>
                                                <template x-for="o in reenroll.strand_options" :key="o.value">
                                                    <option :value="o.value" x-text="o.label"></option>
                                                </template>
                                            </select>
                                            <p class="mt-1.5 text-[11px] text-[#1d4ed8]">Your child finishes Junior High this year, so this is a new choice — it decides the subjects they take in Grades 11 and 12.</p>
                                        </div>
                                    </template>

                                    <div x-show="reError" x-cloak class="mt-3 rounded-lg bg-[#fef2f2] px-3 py-2.5 text-[11.5px] font-medium text-[#b91c1c]" x-text="reError"></div>

                                    <div class="mt-4 flex flex-wrap gap-2.5">
                                        <button @click="confirmReenroll()" :disabled="!reCanConfirm"
                                                :class="reCanConfirm ? 'bg-[#0d4c8f] text-white cursor-pointer' : 'bg-slate-200 text-slate-400 cursor-not-allowed'"
                                                class="flex h-9.5 items-center gap-2 rounded-lg border-none px-4.5 text-[12.5px] font-bold">
                                            <iconify-icon icon="solar:check-circle-bold" width="16"></iconify-icon>Yes, we are returning
                                        </button>
                                        <button @click="reDeclineOpen = !reDeclineOpen" class="flex h-9.5 items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-900">
                                            Not returning
                                        </button>
                                    </div>

                                    <div x-show="reDeclineOpen" x-cloak class="mt-3.5 max-w-140 rounded-lg border border-slate-200 bg-white p-3.5 dark:border-slate-700 dark:bg-slate-900">
                                        <label class="mb-1.5 block text-[11px] font-semibold text-slate-500">Please tell us briefly why, so the Registrar can help if this was a mistake.</label>
                                        <textarea x-model="reDeclineReason" rows="2" placeholder="e.g. Moving to another city in June"
                                                  class="w-full resize-y rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 py-2 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                                        <button @click="declineReenroll()" :disabled="reBusy" class="mt-2.5 h-9 rounded-lg border-none bg-[#dc2626] px-3.5 text-[12px] font-bold text-white cursor-pointer">
                                            Confirm — not returning
                                        </button>
                                    </div>
                                </div>
                            </template>

                            {{-- Answered already --}}
                            <template x-if="reenroll.status === 'intent_confirmed'">
                                <div class="flex items-start gap-3 rounded-xl border border-[#bbf7d0] bg-[#f0fdf4] p-5">
                                    <iconify-icon icon="solar:check-circle-bold" width="19" class="mt-0.25 flex-none text-[#16a34a]"></iconify-icon>
                                    <div>
                                        <div class="text-[13px] font-bold text-[#15803d]">Thank you — we have your confirmation</div>
                                        <p class="m-0 mt-1 text-[12px] leading-relaxed text-[#166534]">
                                            Recorded <span x-text="reenroll.confirmed_at"></span>. The Registrar completes the enrollment for <span x-text="reenroll.to_academic_year"></span> once anything outstanding below is settled.
                                        </p>
                                    </div>
                                </div>
                            </template>

                            <template x-if="reenroll.status === 'declined'">
                                <div class="flex items-start gap-3 rounded-xl border border-slate-200 bg-[#f8fafc] p-5 dark:border-slate-700 dark:bg-slate-800">
                                    <iconify-icon icon="solar:info-circle-bold" width="19" class="mt-0.25 flex-none text-slate-400"></iconify-icon>
                                    <div>
                                        <div class="text-[13px] font-bold text-slate-700 dark:text-slate-200">You told us this learner is not returning</div>
                                        <p class="m-0 mt-1 text-[12px] text-slate-500" x-text="reenroll.decline_reason"></p>
                                        <p class="m-0 mt-1.5 text-[11px] text-slate-400">If this was a mistake, contact the Registrar's Office and they can reopen it.</p>
                                    </div>
                                </div>
                            </template>

                            <template x-if="reenroll.status === 'enrolled'">
                                <div class="flex items-start gap-3 rounded-xl border border-[#bbf7d0] bg-[#f0fdf4] p-5">
                                    <iconify-icon icon="solar:verified-check-bold" width="19" class="mt-0.25 flex-none text-[#16a34a]"></iconify-icon>
                                    <div class="text-[13px] font-bold text-[#15803d]">
                                        Enrolled for <span x-text="reenroll.to_academic_year"></span> — <span x-text="reenroll.destination"></span>
                                    </div>
                                </div>
                            </template>

                            {{-- What is outstanding. Shown as a result, never as
                                 the department's own records — Guidance in
                                 particular carries no reason here. --}}
                            <template x-if="reenroll.clearance.has_holds">
                                <div class="rounded-xl border border-[#fecaca] bg-[#fef2f2] px-5.5 py-5">
                                    <div class="mb-3.5 flex items-center gap-2.5">
                                        <iconify-icon icon="solar:shield-cross-bold" width="19" class="text-[#dc2626]"></iconify-icon>
                                        <h3 class="m-0 text-sm font-bold text-[#991b1b]">Outstanding before enrollment can be completed</h3>
                                    </div>
                                    <p class="m-0 mb-3.5 max-w-160 text-[12.5px] leading-relaxed text-[#991b1b]">
                                        These do not affect the academic result, and they do not stop you confirming above. Settle them and this updates automatically — there is no need to ask the Registrar to lift anything.
                                    </p>
                                    <div class="grid max-w-190 grid-cols-1 gap-2.75 sm:grid-cols-2">
                                        <template x-for="o in reenroll.clearance.held" :key="o.key">
                                            <div class="flex items-start gap-2.75 rounded-[10px] border border-[#fecaca] bg-white px-3.75 py-3.25">
                                                <iconify-icon icon="solar:close-circle-bold" width="17" class="mt-0.25 flex-none text-[#dc2626]"></iconify-icon>
                                                <div class="min-w-0 flex-1">
                                                    <div class="text-[12.5px] font-semibold text-slate-700" x-text="o.label"></div>
                                                    <div class="mt-0.5 text-[11.5px] text-slate-500" x-text="o.detail || 'Awaiting this office'"></div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                    <button @click="screen = 'clearance'" class="mt-3.75 flex h-8.5 items-center gap-1.75 rounded-lg border border-[#fecaca] bg-white px-3.5 text-xs font-semibold text-[#991b1b] cursor-pointer">
                                        Open clearance monitor <iconify-icon icon="solar:arrow-right-linear" width="12"></iconify-icon>
                                    </button>
                                </div>
                            </template>

                            {{-- All seven offices, at a glance --}}
                            <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="mb-4 flex items-center justify-between gap-3">
                                    <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-white">Clearance</h3>
                                    <span class="text-[11.5px] font-semibold text-slate-400">
                                        <span x-text="reenroll.clearance.cleared_count"></span> of <span x-text="reenroll.clearance.total"></span> cleared
                                    </span>
                                </div>
                                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    <template x-for="o in reenroll.clearance.offices" :key="o.key">
                                        <div class="flex items-center gap-2.75 rounded-[10px] border border-slate-100 px-3.25 py-2.75 dark:border-slate-700">
                                            <span class="h-2 w-2 flex-none rounded-full" :style="{ background: o.fg }"></span>
                                            <span class="min-w-0 flex-1 text-[12.5px] text-slate-600 dark:text-slate-300" x-text="o.label"></span>
                                            <span class="flex-none rounded-full px-2.25 py-0.5 text-[10px] font-bold" :style="{ background: o.bg, color: o.fg }" x-text="o.status_label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>


                {{-- ANNOUNCEMENTS --}}
                <div x-show="screen === 'announcements'" x-cloak class="grid grid-cols-1 items-start gap-4 lg:grid-cols-[1fr_280px]">
                    <div class="flex flex-col gap-4">
                        <div class="flex flex-wrap gap-2">
                            <template x-for="f in annFilters" :key="f">
                                <button @click="annFilter = f" :class="annFilter === f ? 'bg-mmsc-blue text-white border-mmsc-blue' : 'bg-white text-slate-600 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-600'" class="rounded-full border px-3.75 py-2 text-xs font-semibold cursor-pointer" x-text="annFilterLabel(f)"></button>
                            </template>
                        </div>
                        <div class="flex flex-col gap-3">
                            <template x-for="a in filteredNotices" :key="a.title">
                                <div class="rounded-xl border bg-white px-5 py-4.5 dark:border-slate-700 dark:bg-slate-800" :style="'border-color:' + a.cardBorder">
                                    <div class="flex flex-wrap items-center justify-between gap-2.5">
                                        <div class="flex items-center gap-2.25">
                                            <span class="rounded-full px-2.5 py-0.75 text-[10px] font-bold uppercase tracking-[.05em]" :style="'background:' + a.tagBg + ';color:' + a.tagFg" x-text="a.tag"></span>
                                            <span x-show="a.pin" class="flex items-center gap-1 text-[10px] font-bold uppercase tracking-[.05em] text-[#a16207]">
                                                <iconify-icon icon="solar:pin-bold" width="12"></iconify-icon>Pinned
                                            </span>
                                            <span class="text-[11px] text-slate-400" x-text="a.date"></span>
                                        </div>
                                    </div>
                                    <h3 class="m-0 mb-1.25 mt-2.75 text-[14.5px] font-semibold text-slate-900 dark:text-white" x-text="a.title"></h3>
                                    <p class="m-0 text-[12.5px] leading-relaxed text-slate-500 dark:text-slate-400" x-text="a.body"></p>
                                </div>
                            </template>
                            {{-- An empty list is a real and common answer, and says
                                 so rather than leaving a blank screen. --}}
                            <template x-if="!filteredNotices.length">
                                <div class="rounded-xl border border-dashed border-slate-200 bg-white px-5 py-8 text-center dark:border-slate-700 dark:bg-slate-800">
                                    <iconify-icon icon="solar:notification-unread-lines-linear" width="26" class="text-slate-300"></iconify-icon>
                                    <p class="m-0 mt-2 text-[12.5px] text-slate-400">No notices in this category right now.</p>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-700 dark:bg-slate-800">
                        <h3 class="m-0 mb-3 text-[12.5px] font-semibold text-slate-900 dark:text-white">Upcoming on the school calendar</h3>
                        <p class="m-0 mb-3 text-[10.5px] text-slate-400">For <span x-text="activeChild.name || 'this child'"></span>'s grade level</p>
                        <div class="flex flex-col gap-2.5">
                            <template x-for="d in calendarStrip" :key="d.id">
                                <div class="flex items-start gap-2.25">
                                    <span class="mt-0.5 h-2 w-2 flex-none rounded-full" :style="'background:#' + d.fill"></span>
                                    <div class="min-w-0">
                                        <div class="text-[11.5px] font-medium text-slate-700 dark:text-slate-200" x-text="d.label"></div>
                                        <div class="text-[10.5px] text-slate-400" x-text="d.range_label"></div>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!calendarStrip.length">
                                <p class="m-0 text-[11.5px] text-slate-400">Nothing coming up.</p>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- SETTINGS --}}
                <div x-show="screen === 'settings'" x-cloak class="grid max-w-260 grid-cols-1 items-start gap-5 lg:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                        <h3 class="m-0 mb-1 text-[13.5px] font-semibold text-slate-900 dark:text-white">Contact details</h3>
                        <p class="m-0 mb-4 text-[11.5px] text-slate-400">Where the school sends release notices and reminders.</p>

                        <div class="flex flex-col gap-2.5">
                            <div class="rounded-[10px] border border-slate-100 px-3.75 py-3 dark:border-slate-700">
                                <div class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Email address</div>
                                <div class="mt-0.5 break-all text-[12.5px] text-slate-700 dark:text-slate-200">{{ auth()->user()->email }}</div>
                            </div>
                        </div>

                        {{-- Read-only on purpose, same as the Student Portal. A
                             child's guardian mobile is part of that child's own
                             record and is corrected the same way any other
                             DepEd-matched field is: a request the Registrar
                             reviews against a document, not a form here that
                             writes straight to the record. --}}
                        <p class="m-0 mt-3.5 rounded-[9px] bg-[#f8fafc] px-3.5 py-3 text-[11.5px] leading-relaxed text-slate-500 dark:bg-slate-900">
                            To change a child's guardian contact number, open <strong>My Information</strong> for that
                            child and request a correction — the Registrar reviews it with the document you attach.
                        </p>

                        <button @click="go('profile')" class="mt-3 flex h-9.5 items-center gap-1.75 self-start rounded-[9px] border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-[#0d4c8f] cursor-pointer dark:border-slate-600 dark:bg-slate-900">
                            <iconify-icon icon="solar:pen-new-square-linear" width="15"></iconify-icon>Go to My Information
                        </button>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800">
                        <h3 class="m-0 mb-1 text-[13.5px] font-semibold text-slate-900 dark:text-white">Notices from the school</h3>
                        <p class="m-0 mb-4 text-[11.5px] text-slate-400">Which emails the school sends, and who decides</p>

                        <div class="flex flex-col gap-2.5">
                            <div class="flex items-start gap-2.5 rounded-[10px] border border-slate-100 px-3.75 py-3 dark:border-slate-700">
                                <iconify-icon icon="solar:letter-linear" width="15" class="mt-0.5 flex-none text-slate-400"></iconify-icon>
                                <div class="min-w-0 flex-1 text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-300">
                                    The school emails you about document requests, clearance decisions, enrollment and
                                    reminders for anything still owed. These go to <strong>{{ auth()->user()->email }}</strong>.
                                </div>
                            </div>
                            <div class="flex items-start gap-2.5 rounded-[10px] border border-slate-100 px-3.75 py-3 dark:border-slate-700">
                                <iconify-icon icon="solar:info-circle-linear" width="15" class="mt-0.5 flex-none text-slate-400"></iconify-icon>
                                <div class="min-w-0 flex-1 text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-300">
                                    Which notices are switched on is set by the school for everybody, not per family — the
                                    Registrar's Office can tell you what is currently sending. One never switches off: the
                                    email carrying your portal credentials.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-[#fecaca] bg-[#fef2f2] p-5 dark:border-red-900/40 dark:bg-red-950/20 lg:col-span-2 flex flex-wrap items-center justify-between gap-3.5">
                        <div>
                            <h3 class="m-0 mb-0.75 text-[13.5px] font-semibold text-[#991b1b]">Log out</h3>
                            <p class="m-0 text-[11.5px] text-[#b91c1c]">Sign out of the Parent Portal on this device.</p>
                        </div>
                        <button type="submit" form="logout-form" class="flex h-9.5 flex-none items-center gap-1.75 rounded-[9px] border-none bg-red-600 px-4 text-[12.5px] font-semibold text-white cursor-pointer">
                            <iconify-icon icon="solar:logout-2-bold" width="15"></iconify-icon>Log out
                        </button>
                    </div>
                </div>
                <div x-show="screen === 'settings'" x-cloak class="mt-5 max-w-260">
                    <x-account-security heading="My Account" />
                </div>

            </main>
        </div>

    {{-- TRANSFER REQUEST MODAL --}}
    <div x-show="transferModalOpen" x-cloak @click="closeTransferModal()" class="fixed inset-0 z-200 flex items-center justify-center bg-slate-900/50 p-5">
        <div @click.stop class="w-full max-w-115 overflow-hidden rounded-[14px] bg-white shadow-[0_24px_60px_-12px_rgba(15,23,42,.4)] dark:bg-slate-800">
            <div class="flex items-center gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-700">
                <div class="flex h-9 w-9 flex-none items-center justify-center rounded-[9px] bg-[#eff6ff] dark:bg-slate-700">
                    <iconify-icon icon="solar:transfer-horizontal-bold" width="18" class="text-mmsc-blue"></iconify-icon>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-bold text-slate-900 dark:text-white">Request section transfer</div>
                    <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="activeChild.name + ' · currently ' + activeChild.grade"></div>
                </div>
                <button @click="closeTransferModal()" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 cursor-pointer dark:border-slate-600 dark:bg-slate-900">
                    <iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon>
                </button>
            </div>
            <div class="flex flex-col gap-4 px-5.5 py-5">
                <template x-if="transferError">
                    <div class="rounded-[9px] border border-red-200 bg-red-50 px-3.5 py-2.75 text-[12px] font-medium text-red-700" x-text="transferError"></div>
                </template>

                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Target section</label>
                    {{-- Only published sections of this learner's own grade and
                         strand — a Grade 3 pupil can never be offered a Grade 4
                         room, and the server refuses one anyway. A full section
                         is still offered: it is a legitimate ask, and refusing
                         it is the Registrar's call with a reason on the record
                         rather than the portal's to make silently. --}}
                    <select x-model="transferTarget" class="h-9.5 rounded-lg border border-slate-200 bg-white px-2.75 text-[12.5px] text-slate-700 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                        <option value="">Choose a section…</option>
                        <template x-for="o in transferOptions" :key="o.id">
                            <option :value="o.id" x-text="o.label + ' (' + o.capacity_label + (o.full ? ' · full' : '') + ')'"></option>
                        </template>
                    </select>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Reason for the transfer</label>
                    <textarea x-model="transferReason" rows="3" placeholder="e.g. Transportation conflict, sibling in target section, medical requirement…" class="resize-y rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-[12.5px] text-slate-700 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200"></textarea>
                    <span class="text-[10.5px]" :class="transferReason.trim().length >= transferMinReason ? 'text-slate-400' : 'text-amber-600'"
                          x-text="transferReason.trim().length >= transferMinReason ? 'Thank you — that is enough detail.' : ('At least ' + transferMinReason + ' characters, please.')"></span>
                </div>
                <div class="flex gap-2.75 rounded-[10px] border border-[#dbeafe] bg-[#eff6ff] px-3.5 py-3">
                    <iconify-icon icon="solar:info-circle-bold" width="16" class="mt-0.5 flex-none text-mmsc-blue"></iconify-icon>
                    <p class="m-0 text-[11px] leading-relaxed text-slate-600">The Registrar reviews every transfer request. You'll be notified once it's approved or if it needs a different section.</p>
                </div>
            </div>
            <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-700">
                <button @click="closeTransferModal()" class="h-9 rounded-lg border border-slate-200 bg-white px-3.5 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">Cancel</button>
                <button @click="submitTransfer()" :disabled="transferSubmitDisabled" :class="transferSubmitDisabled ? 'bg-slate-300 cursor-not-allowed dark:bg-slate-600' : 'bg-mmsc-blue cursor-pointer'" class="flex h-9 items-center gap-1.75 rounded-lg border-none px-3.5 text-[12.5px] font-semibold text-white">
                    <iconify-icon icon="solar:paper-plane-bold" width="14"></iconify-icon>Submit request
                </button>
            </div>
        </div>
    </div>

    {{-- Request a record correction. Shared with the Student Portal: a
         student and a parent file the identical ticket against the identical
         rules, so one component serves both rather than two copies drifting. --}}
    <x-correction-modal />

    </div>
</x-layout>
