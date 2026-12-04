@php
/*
 | Class Adviser Portal.
 |
 | Wired to real data through App\Support\AdviserPortalPresenter — the whole
 | payload arrives as $portal and is seeded into the Alpine component below.
 |
 | Two things this screen is deliberately careful about:
 |
 |  - It never says a Temporarily Enrolled learner is "awaiting SF10". The
 |    actual outstanding requirement is named, because SF10 is only one of
 |    several possible causes and usually not the right one.
 |
 |  - There is no SF10 action anywhere. It moves school-to-school under DepEd
 |    Order No. 54 s. 2016 and belongs to the Registrar; the adviser sees its
 |    status read-only and nothing more.
 */
$navGroups = [
    ['title' => 'Advisory', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:chart-square-bold', 'label' => 'Dashboard'],
        // The screen. Two documents come off it — MMSC's own Class Master List
        // and DepEd's SF1 — so the nav names neither.
        ['tab' => 'roster', 'icon' => 'solar:users-group-rounded-bold', 'label' => 'Advisory Master List'],
    ]],
    ['title' => 'Academic records', 'items' => [
        ['tab' => 'grades', 'icon' => 'solar:notebook-bold', 'label' => 'Academic Results'],
        ['tab' => 'eosy', 'icon' => 'solar:diploma-verified-bold', 'label' => 'Promotion Review'],
    ]],
    ['title' => 'Sign-off', 'items' => [
        ['tab' => 'clearance', 'icon' => 'solar:clipboard-check-bold', 'label' => 'Clearance Tasks'],
        ['tab' => 'transferee', 'icon' => 'solar:document-add-bold', 'label' => 'Transferee Check'],
    ]],
    ['title' => 'Requests', 'items' => [
        ['tab' => 'document-requests', 'icon' => 'solar:document-text-bold', 'label' => 'Document Requests'],
    ]],
];
@endphp
<x-layout title="Class Adviser — myMMSC" body-class="font-poppins">
    <x-slot:head>
    </x-slot:head>

    <script>
        function adviserPortalData() {
            /*
             * The whole portal payload. Assigned to a reactive property below
             * rather than read from this const directly: a background sync has
             * to *reassign* it, and only a property Alpine tracks re-renders
             * when that happens — a closed-over variable does not.
             */
            const PORTAL = @json($portal);

            const ROUTES = {
                sync: '{{ route('adviser.sync') }}',
                sf1: (id) => '{{ url('adviser/sections') }}/' + id + '/roster/sf1',
                masterList: (id) => '{{ url('adviser/sections') }}/' + id + '/roster/master-list',
                sectionClearanceBatch: (id) => '{{ url('adviser/sections') }}/' + id + '/clearance/batch',
                learner: (id) => '{{ url('adviser/learners') }}/' + id,
                gradeTemplate: (id) => '{{ url('adviser/sections') }}/' + id + '/grades/template',
                gradePreview: (id) => '{{ url('adviser/sections') }}/' + id + '/grades/preview',
                gradeImport: (id) => '{{ url('adviser/sections') }}/' + id + '/grades/import',
            };

            return {
                _data: PORTAL,

                screen: 'dashboard',
                documentRequestsBadge: @json($documentRequestSummary['count']),
                collapsed: true,
                mobileSidebarOpen: false,
                sidebarHover: false,
                sidebarHoverTimer: null,
                userMenuOpen: false,
                secMenuOpen: false,

                // Which advisory class is being viewed. Null until the payload
                // is read, so an adviser with no finalized section does not
                // crash on `activeSection.name`.
                secId: PORTAL.sections.length ? PORTAL.sections[0].id : null,

                query: '',
                rosterFilter: 'Active',
                toast: '',
                toastError: false,
                toastTimer: null,
                busy: false,

                // Everything below is *what the user is typing*, kept separate
                // from `_data` on purpose: a background sync reassigns the
                // server data and never touches these, so a half-filled form
                // survives a refetch.
                drawerId: null,
                eosyOpen: false,
                eosyId: null,

                /*
                 * The promotion form. `general_average` is here because it is
                 * the figure of record now — MMSC's subject teachers compute
                 * their own ratings off-system and report a term result, so
                 * there is no learning-area layer to derive it from.
                 * `back_subjects` is likewise typed: the adviser names the
                 * areas needing intervention, and the card refuses a deficient
                 * result that names none.
                 */
                form: { general_average: '', eosy_result: '', back_subjects: '', honors: '', remarks: '' },
                formError: '',

                /* ---- term results ---- */

                // Which cycle is being worked. Null means "whichever the school
                // is in", which for Elementary and Junior High is the only one.
                gradeTerm: null,
                gradeOpen: false,
                gradeId: null,
                gradeForm: { general_average: '', remarks: '' },
                gradeError: '',
                gradeQuery: '',

                importOpen: false,
                importPreview: null,
                importError: '',
                importBusy: false,
                importName: '',
                verifyOpen: false,
                verifyId: null,
                verifyKind: 'original',
                verifyChecks: { original: false, signed: false, eligible: false },
                verifyNote: '',
                verifyError: '',
                revertOpen: false,
                revertId: null,
                revertReason: '',
                revertError: '',
                clearanceTab: 'year_end',

                // The adviser's class-wide attestation, and what the last sweep
                // held back. Form state, kept apart from `_data` so a refetch
                // cannot wipe a half-ticked checklist.
                sweepTicks: {},
                sweepRemarks: '',
                sweepSkipped: null,

                /* ---------------- sidebar shell ---------------- */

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
                        roster: this.activeRoster.length,
                        grades: this.gradeRows.filter(r => this.cardFor(r).general_average === null).length,
                        eosy: this.activeRoster.filter(r => !r.report_card.exists || r.report_card.status === 'draft').length,
                        clearance: this.openTaskCount,
                        transferee: this.transferees.filter(t => t.can_record && !t.sighting).length,
                        'document-requests': this.documentRequestsBadge,
                    };
                },

                /* ---------------- real-time sync ---------------- */

                init() {
                    window.addEventListener('document-request-badge-updated', event => { this.documentRequestsBadge = event.detail.count; });
                    if (!window.MMSCRealtime) return;
                    const sync = window.MMSCRealtime.sync;
                    window.MMSCRealtime.onSync('adviser.{{ auth()->id() }}');
                    // Three topics, one refetch: the presenter derives roster,
                    // clearance and academics from a single pass, so splitting
                    // the fetch would be three round-trips for one query.
                    ['adviser:roster', 'adviser:clearance', 'adviser:academics', 'adviser:document-requests']
                        .forEach(t => sync.register(t, () => this.syncPortal()));
                },
                async syncPortal() {
                    try {
                        const res = await fetch(ROUTES.sync, { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        this._data = data.portal;
                        if (this.secId === null && this._data.sections.length) {
                            this.secId = this._data.sections[0].id;
                        }
                    } catch (e) { /* a missed background refresh is not worth surfacing */ }
                },

                /* ---------------- derived reads ---------------- */

                get adviser() { return this._data.adviser; },
                get sections() { return this._data.sections; },
                get stats() { return this._data.stats; },
                get compliance() { return this._data.compliance; },
                get draftNotice() { return this._data.draft_notice; },
                get options() { return this._data.options; },
                get hasSections() { return this._data.sections.length > 0; },

                get activeSection() {
                    return this.sections.find(s => s.id === this.secId) || this.sections[0] || null;
                },
                get secRoster() {
                    return this._data.roster.filter(r => r.section_id === this.secId);
                },
                get activeRoster() { return this.secRoster.filter(r => !r.departed); },
                get openTaskCount() {
                    return this._data.clearance.exit.filter(t => !t.cleared).length;
                },
                get transferees() {
                    return this._data.transferees.filter(t => {
                        const r = this._data.roster.find(x => x.id === t.student_id);
                        return r && r.section_id === this.secId;
                    });
                },
                get exitTasks() { return this.scopeTasks(this._data.clearance.exit); },
                get yearEndTasks() { return this.scopeTasks(this._data.clearance.year_end); },
                scopeTasks(list) {
                    return list.filter(t => {
                        const r = this._data.roster.find(x => x.id === t.student_id);
                        return r && r.section_id === this.secId;
                    });
                },
                get checklistItems() { return this._data.clearance.checklist; },

                /* --- the year-end sweep ---
                 | Scoped to the section on screen, so the count on the button
                 | and the rows beneath it are the same learners. `sweepTicks`
                 | is the adviser's attestation for the whole class, held apart
                 | from server data so a background refetch never clears what
                 | they are part-way through ticking.
                 */
                get sweep() {
                    const s = this._data.clearance.sweep;
                    const inSection = (r) => {
                        const x = this._data.roster.find(y => y.id === r.student_id);
                        return x && x.section_id === this.secId;
                    };
                    return {
                        eligible: s.eligible.filter(inSection),
                        exceptions: s.exceptions.filter(inSection),
                        cleared: s.cleared.filter(inSection),
                        requires_result: s.requires_result,
                    };
                },
                get sweepComplete() {
                    return this.checklistItems.every(i => this.sweepTicks[i.key]);
                },

                find(id) { return this._data.roster.find(r => r.id === id) || null; },
                get drawer() { return this.drawerId ? this.find(this.drawerId) : null; },
                get eosyLearner() { return this.eosyId ? this.find(this.eosyId) : null; },
                get verifyLearner() {
                    return this.verifyId ? this.transferees.find(t => t.student_id === this.verifyId) : null;
                },

                get filteredRoster() {
                    const q = this.query.trim().toLowerCase();
                    return this.secRoster.filter(r => {
                        if (q && !(r.name.toLowerCase().includes(q) || (r.lrn || '').includes(q))) return false;
                        if (this.rosterFilter === 'All') return true;
                        if (this.rosterFilter === 'Departing') return r.departed || r.withdrawal;
                        if (this.rosterFilter === 'Active') return !r.departed;
                        return r.enrollment_status === this.rosterFilter;
                    });
                },
                get eosyRows() {
                    const q = this.query.trim().toLowerCase();
                    return this.activeRoster.filter(r => !q || r.name.toLowerCase().includes(q));
                },

                /* ---- final subject grades ---- */

                // Which cycle this class is being encoded for. The adviser may
                // legitimately be finishing Term 1 while the school has moved
                // into Term 2, so this is a choice rather than a fact.
                get cycle() {
                    const sec = this.activeSection;
                    if (!sec) return 'full_year';
                    if (this.gradeTerm && sec.terms.some(t => t.key === this.gradeTerm)) return this.gradeTerm;
                    return (sec.terms.find(t => t.current) || sec.terms[0]).key;
                },
                get cycleLabel() {
                    const sec = this.activeSection;
                    if (!sec) return 'School Year';
                    return (sec.terms.find(t => t.key === this.cycle) || sec.terms[0]).label;
                },
                get termBased() { return !!(this.activeSection && this.activeSection.term_based); },

                // The learner's card for the cycle on screen. Falls back to
                // their current one, which is all a single-cycle grade has.
                cardFor(row) {
                    return (row.report_cards && row.report_cards[this.cycle]) || row.report_card;
                },

                get gradeRows() {
                    const q = this.gradeQuery.trim().toLowerCase();
                    return this.activeRoster.filter(r => !q
                        || r.name.toLowerCase().includes(q)
                        || (r.lrn || '').includes(q));
                },
                get gradeLearner() { return this.gradeId ? this.find(this.gradeId) : null; },

                get gradeSummary() {
                    const cards = this.gradeRows.map(r => this.cardFor(r));
                    return {
                        total: cards.length,
                        ready: cards.filter(c => c.general_average !== null).length,
                        pending: cards.filter(c => c.general_average === null).length,
                    };
                },

                // Below the passing mark reads red. The bound is config, sent
                // down with the payload — the endpoint checks it again.
                averageTone(card) {
                    if (!card || card.general_average === null) return 'text-slate-300';
                    return card.general_average >= this.options.grading.passing_average
                        ? 'font-semibold text-slate-800 dark:text-slate-200'
                        : 'font-semibold text-[#b91c1c]';
                },

                get pageTitle() {
                    return {
                        dashboard: 'Advisory Dashboard', roster: 'Advisory Master List',
                        grades: 'Academic Results', eosy: 'Promotion Review',
                        clearance: 'Clearance Sign-Off',
                        transferee: 'Transferee Verification', settings: 'My Profile',
                    }[this.screen] || 'Advisory Dashboard';
                },
                get pageSubtitle() {
                    return {
                        dashboard: (this.activeSection ? this.activeSection.name + ' · ' : '') + this.adviser.name,
                        roster: 'Your live section list — exports as MMSC\'s Class Master List or DepEd\'s SF1',
                        grades: 'Final rating per learning area for ' + this.cycleLabel.toLowerCase()
                            + ' — the general average is computed from these',
                        eosy: 'Review what the encoded grades indicate, then record the action taken',
                        clearance: 'Your office is one of ' + this._data.clearance.offices.length + ' required before a learner is cleared',
                        transferee: 'Record the prior report card presented at class orientation',
                        settings: 'Adviser account details',
                    }[this.screen] || '';
                },

                /* ---------------- ui helpers ---------------- */

                go(screen) { this.screen = screen; this.userMenuOpen = false; this.mobileSidebarOpen = false; },
                pickSection(id) { this.secId = id; this.secMenuOpen = false; },
                flash(msg, isError = false) {
                    this.toast = msg;
                    this.toastError = isError;
                    clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => { this.toast = ''; }, 3600);
                },
                avg(v) { return v === null || v === undefined ? '—' : Number(v).toFixed(2); },
                exportSf1() {
                    if (!this.activeSection) return;
                    window.location = ROUTES.sf1(this.activeSection.id);
                },
                // A download, not a new tab: this is an .xlsx the adviser saves
                // and signs, not a page to read.
                exportRoster() {
                    if (!this.activeSection) return;
                    window.location = ROUTES.masterList(this.activeSection.id);
                },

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
                        // Every mutation answers with the whole re-derived
                        // payload, so the roster, the counters and the queues
                        // can never disagree after one of them changes.
                        if (data.portal) this._data = data.portal;
                        return data;
                    } catch (e) {
                        return { error: 'Could not reach the server. Please try again.' };
                    } finally {
                        this.busy = false;
                    }
                },

                /* --- clearance --- */

                async toggleCheck(studentId, key, value) {
                    const res = await this.post(ROUTES.learner(studentId) + '/clearance/checklist', { key, value });
                    if (res && res.error) this.flash(res.error, true);
                },
                async clearLearner(studentId) {
                    const res = await this.post(ROUTES.learner(studentId) + '/clearance/clear');
                    if (!res) return;
                    res.error ? this.flash(res.error, true) : this.flash(res.message);
                },
                /*
                 * "Clear eligible", never "clear all". The server re-derives
                 * eligibility per learner as it writes, so the count this
                 * button shows is a courtesy — anything that changed while the
                 * page sat open is caught there and comes back in `skipped`.
                 */
                async runSweep() {
                    if (!this.sweepComplete || !this.secId || this.busy) return;
                    const res = await this.post(ROUTES.sectionClearanceBatch(this.secId), {
                        checklist: this.sweepTicks,
                        remarks: this.sweepRemarks || null,
                    });
                    if (!res) return;
                    if (res.error) { this.flash(res.error, true); return; }
                    this.sweepSkipped = res.skipped || [];
                    this.sweepTicks = {};
                    this.sweepRemarks = '';
                    this.flash(res.message);
                },

                openRevert(studentId) {
                    this.revertId = studentId; this.revertReason = ''; this.revertError = ''; this.revertOpen = true;
                },
                async submitRevert() {
                    if (this.revertReason.trim().length < 5) {
                        this.revertError = 'Give a reason of at least 5 characters.';
                        return;
                    }
                    const res = await this.post(ROUTES.learner(this.revertId) + '/clearance/revert', { reason: this.revertReason });
                    if (!res) return;
                    if (res.error) { this.revertError = res.error; return; }
                    this.revertOpen = false;
                    this.flash(res.message);
                },

                /* --- term results --- */

                openGrades(id) {
                    const r = this.find(id);
                    if (!r) return;
                    const card = this.cardFor(r);
                    this.gradeId = id;
                    this.gradeError = '';
                    this.gradeForm = {
                        general_average: card.general_average === null ? '' : String(card.general_average),
                        remarks: card.remarks || '',
                    };
                    this.gradeOpen = true;
                },

                // Client-side only, and only a courtesy — the endpoint checks
                // the same range and is what actually decides.
                get gradeFormInvalid() {
                    const raw = String(this.gradeForm.general_average ?? '').trim();
                    if (raw === '') return false;
                    const n = Number(raw);
                    const g = this.options.grading;
                    return !Number.isFinite(n) || n < g.min_average || n > g.max_average;
                },

                // What the figure on screen indicates, so the adviser sees the
                // consequence before saving. Advice only — the action taken is
                // recorded on the Promotion Review screen.
                get gradePreviewIndicates() {
                    const raw = String(this.gradeForm.general_average ?? '').trim();
                    if (raw === '' || this.gradeFormInvalid) return null;
                    return Number(raw) >= this.options.grading.passing_average ? 'passing' : 'below passing';
                },

                async saveGrades() {
                    if (this.gradeFormInvalid) return;
                    const raw = String(this.gradeForm.general_average ?? '').trim();
                    const res = await this.post(ROUTES.learner(this.gradeId) + '/grades', {
                        term: this.cycle,
                        general_average: raw === '' ? null : Number(raw),
                        remarks: this.gradeForm.remarks || null,
                    });
                    if (!res) return;
                    if (res.error) { this.gradeError = res.error; return; }
                    this.gradeOpen = false;
                    this.flash(res.message);
                },

                /* --- term result import --- */

                openImport() {
                    this.importPreview = null;
                    this.importError = '';
                    this.importName = '';
                    this.importOpen = true;
                },
                downloadTemplate(format) {
                    if (!this.activeSection) return;
                    window.location = ROUTES.gradeTemplate(this.activeSection.id)
                        + '?term=' + encodeURIComponent(this.cycle)
                        + (format === 'csv' ? '&format=csv' : '');
                },

                async sendSheet(path, file) {
                    const body = new FormData();
                    body.append('file', file);
                    body.append('term', this.cycle);

                    this.importBusy = true;
                    try {
                        const res = await fetch(path, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Accept': 'application/json',
                            },
                            body,
                        });
                        const data = await res.json().catch(() => ({}));
                        if (!res.ok) {
                            return { error: Object.values(data.errors || {}).flat()[0] || data.message || 'That file could not be read.' };
                        }
                        if (data.portal) this._data = data.portal;
                        return data;
                    } catch (e) {
                        return { error: 'Could not reach the server. Please try again.' };
                    } finally {
                        this.importBusy = false;
                    }
                },

                async chooseSheet(event) {
                    const file = event.target.files[0];
                    if (!file || !this.activeSection) return;
                    this.importName = file.name;
                    this.importError = '';
                    this.importPreview = null;

                    const res = await this.sendSheet(ROUTES.gradePreview(this.activeSection.id), file);
                    event.target.value = '';
                    if (!res) return;
                    if (res.error) { this.importError = res.error; return; }
                    this.importPreview = res.preview;
                    // Kept so the commit can re-send the same file — every step
                    // re-reads it rather than trusting what the preview found.
                    this._sheet = file;
                },

                async commitImport() {
                    if (!this._sheet || !this.activeSection) return;
                    const res = await this.sendSheet(ROUTES.gradeImport(this.activeSection.id), this._sheet);
                    if (!res) return;
                    if (res.error) { this.importError = res.error; return; }
                    this.importOpen = false;
                    this._sheet = null;
                    this.flash(res.message);
                },

                /* --- end-of-year promotion review --- */

                openEosy(id) {
                    const r = this.find(id);
                    if (!r) return;
                    const c = this.cardFor(r);
                    this.eosyId = id;
                    this.formError = '';
                    this.form = {
                        general_average: c.general_average === null ? '' : String(c.general_average),
                        // Pre-filled with what the average indicates when
                        // nothing has been recorded yet. A suggestion the
                        // adviser can change, never a decision made for them.
                        eosy_result: c.eosy_result || c.suggested_result || '',
                        back_subjects: c.back_subjects || '',
                        honors: c.honors || '',
                        remarks: c.remarks || '',
                    };
                    this.eosyOpen = true;
                },
                get resultOptions() {
                    const learner = this.eosyLearner;
                    if (!learner) return [];
                    const sec = this.sections.find(s => s.id === learner.section_id);
                    return sec ? sec.result_options : [];
                },
                // Honors are closed to a learner carrying a deficiency. Mirrors
                // the server's own rule; the server still re-checks.
                get honorsOpen() { return this.form.eosy_result === 'promoted'; },
                get needsBackSubjects() {
                    return ['conditionally_promoted', 'retained'].includes(this.form.eosy_result);
                },
                get eosyCard() { return this.eosyLearner ? this.cardFor(this.eosyLearner) : null; },

                // What the average on the form indicates right now, recomputed
                // live so changing the figure moves the recommendation with it.
                get eosySuggested() {
                    const raw = String(this.form.general_average ?? '').trim();
                    if (raw === '') return null;
                    const n = Number(raw);
                    if (!Number.isFinite(n)) return null;
                    if (n >= this.options.grading.passing_average) {
                        const sec = this.eosyLearner
                            ? this.sections.find(s => s.id === this.eosyLearner.section_id)
                            : null;
                        return sec && sec.completer_grade ? 'completer' : 'promoted';
                    }
                    return 'conditionally_promoted';
                },
                get eosySuggestedLabel() {
                    const key = this.eosySuggested;
                    if (!key) return null;
                    const opt = this.resultOptions.find(o => o.key === key);
                    return opt ? opt.label : null;
                },

                // Both say the learner passed, or both say they did not.
                // Anything else contradicts the average and has to be explained
                // — mirrors StudentReportCard::departsFromAverage().
                get eosyDeparts() {
                    const suggested = this.eosySuggested;
                    if (!suggested || !this.form.eosy_result) return false;
                    const deficient = r => ['conditionally_promoted', 'retained'].includes(r);
                    return deficient(suggested) !== deficient(this.form.eosy_result);
                },

                get eosyAverageInvalid() {
                    const raw = String(this.form.general_average ?? '').trim();
                    if (raw === '') return false;
                    const n = Number(raw);
                    const g = this.options.grading;
                    return !Number.isFinite(n) || n < g.min_average || n > g.max_average;
                },

                get eosyPayload() {
                    const raw = String(this.form.general_average ?? '').trim();
                    return {
                        term: this.cycle,
                        general_average: raw === '' ? null : Number(raw),
                        eosy_result: this.form.eosy_result || null,
                        back_subjects: this.needsBackSubjects ? (this.form.back_subjects || null) : null,
                        honors: this.honorsOpen ? (this.form.honors || null) : null,
                        remarks: this.form.remarks || null,
                    };
                },
                async saveEosy(submit = false) {
                    const path = ROUTES.learner(this.eosyId) + (submit ? '/academics/submit' : '/academics/draft');
                    const res = await this.post(path, this.eosyPayload);
                    if (!res) return;
                    if (res.error) { this.formError = res.error; return; }
                    this.eosyOpen = false;
                    this.flash(res.message);
                },

                /* --- transferee sighting --- */

                openVerify(studentId) {
                    this.verifyId = studentId;
                    this.verifyKind = 'original';
                    this.verifyChecks = { original: false, signed: false, eligible: false };
                    this.verifyNote = '';
                    this.verifyError = '';
                    this.verifyOpen = true;
                },
                get verifyReady() {
                    if (this.verifyKind !== 'original') return true;
                    return this.verifyChecks.original && this.verifyChecks.signed && this.verifyChecks.eligible;
                },
                async submitVerify() {
                    const res = await this.post(ROUTES.learner(this.verifyId) + '/sighting', {
                        kind: this.verifyKind,
                        note: this.verifyNote || null,
                        is_original: this.verifyChecks.original,
                        is_signed: this.verifyChecks.signed,
                        is_eligible: this.verifyChecks.eligible,
                    });
                    if (!res) return;
                    if (res.error) { this.verifyError = res.error; return; }
                    this.verifyOpen = false;
                    this.flash(res.message);
                },
                async undoVerify(studentId) {
                    const res = await this.post(ROUTES.learner(studentId) + '/sighting', {}, 'DELETE');
                    if (!res) return;
                    res.error ? this.flash(res.error, true) : this.flash(res.message);
                },
            };
        }
    </script>

    <div data-portal-theme x-data="adviserPortalData()" @portal-learner-search="drawerId = $event.detail.id" class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-200">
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
                    <x-portal-learner-search :rows="$portal['roster']" />
                    <template x-if="hasSections">
                        <div class="relative hidden sm:block" @click.outside="secMenuOpen = false">
                            <button @click="secMenuOpen = !secMenuOpen" title="Switch advisory class" class="flex h-9.5 items-center gap-2.25 rounded-lg border border-white/22 bg-white/10 px-2.75 cursor-pointer">
                                <iconify-icon icon="solar:users-group-rounded-bold" width="15" class="flex-none text-white"></iconify-icon>
                                <span class="flex flex-col items-start leading-tight">
                                    <span class="whitespace-nowrap text-[12px] font-medium text-white" x-text="activeSection ? activeSection.name : ''"></span>
                                    <span class="whitespace-nowrap text-[9.5px] font-semibold text-blue-200" x-text="activeSection ? activeSection.count + ' learners' : ''"></span>
                                </span>
                                <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-blue-200"></iconify-icon>
                            </button>
                            <div x-show="secMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-70 w-67.5 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                                <div class="px-2.5 pb-1.75 pt-2 text-[10px] font-bold uppercase tracking-[.08em] text-slate-400">My advisory classes</div>
                                <template x-for="o in sections" :key="o.id">
                                    <button @click="pickSection(o.id)" :class="o.id === secId ? 'bg-[#eff6ff]' : 'bg-transparent'" class="flex w-full items-center gap-2.5 rounded-lg border-none px-2.5 py-2.25 text-left cursor-pointer">
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-[12.5px] font-semibold" :class="o.id === secId ? 'text-mmsc-blue' : 'text-slate-700 dark:text-slate-200'" x-text="o.name"></span>
                                            <span class="mt-0.25 block text-[10.5px] text-slate-400" x-text="o.count + ' of ' + o.capacity + ' learners'"></span>
                                        </span>
                                        <iconify-icon icon="solar:check-circle-bold" width="15" class="flex-none" :class="o.id === secId ? 'text-mmsc-blue' : 'text-transparent'"></iconify-icon>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>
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
                    <span class="w-px h-6 bg-white/22 flex-none"></span>
                    <div class="relative" @click.outside="userMenuOpen = false">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-full border border-white/22 bg-white/10 py-1 pl-1 pr-2 cursor-pointer">
                            <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-full bg-gradient-to-br from-mmsc-blue to-[#1a73e8] text-[11.5px] font-bold text-white" x-text="adviser.name.split(' ').map(p => p[0]).slice(0, 2).join('').toUpperCase()"></div>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak x-transition class="absolute right-0 top-11.5 z-60 w-60 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-1.25 border-b border-slate-100 px-2.5 pb-2.25 pt-2.5 dark:border-slate-700">
                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="adviser.name"></div>
                                <div class="text-[11px] text-slate-400" x-text="adviser.email"></div>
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
                    <x-document-office-inbox :url="route('adviser.document-requests')" topic="adviser:document-requests" department="adviser" />
                </div>

                {{-- No finalized section yet. An empty portal with no explanation
                     reads as a fault rather than a stage in the Registrar's work. --}}
                <template x-if="!hasSections">
                    <div class="mx-auto mt-10 max-w-140 rounded-xl border border-slate-200 bg-white p-8 text-center dark:border-slate-800 dark:bg-slate-900">
                        <iconify-icon icon="solar:users-group-rounded-linear" width="42" class="text-slate-300"></iconify-icon>
                        <h2 class="mt-3 text-[15px] font-semibold text-slate-800 dark:text-slate-100">No advisory class yet</h2>
                        <p class="mx-auto mt-2 max-w-100 text-[12.5px] leading-relaxed text-slate-500">
                            <template x-if="draftNotice"><span x-text="draftNotice.message"></span></template>
                            <template x-if="!draftNotice"><span>You are not currently assigned as adviser to a finalized section for this school year. The Registrar assigns advisers during Sectioning.</span></template>
                        </p>
                    </div>
                </template>

                <template x-if="hasSections">
                <div>
                {{-- ================= DASHBOARD ================= --}}
                <div x-show="screen === 'dashboard'" class="flex flex-col gap-4">
                    {{-- Recent staff-visible notices and this office's own
                         scoped slice of the school calendar — one shared
                         component, fetched on its own rather than blocking
                         this dashboard's own load. --}}
                    <x-staff-announcements-widget />

                    <template x-if="draftNotice">
                        <div class="flex items-start gap-2.5 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4 py-3">
                            <iconify-icon icon="solar:info-circle-bold" width="16" class="mt-0.5 flex-none text-[#1d4ed8]"></iconify-icon>
                            <span class="text-[12px] leading-relaxed text-[#1e40af]" x-text="draftNotice.message"></span>
                        </div>
                    </template>

                    {{-- Configurable internal deadline. Hidden entirely when the
                         school has not set one — a countdown to a date nobody
                         chose is worse than no countdown. --}}
                    <template x-if="compliance">
                        <div class="flex flex-wrap items-center gap-3 rounded-[10px] border px-4 py-3"
                             :class="compliance.overdue ? 'border-[#fecaca] bg-[#fef2f2]' : 'border-[#fde68a] bg-[#fffbeb]'">
                            <iconify-icon :icon="compliance.overdue ? 'solar:danger-triangle-bold' : 'solar:clock-circle-bold'" width="17" class="flex-none" :style="'color:' + (compliance.overdue ? '#dc2626' : '#d97706')"></iconify-icon>
                            <div class="min-w-0 flex-1">
                                <div class="text-[12.5px] font-semibold" :class="compliance.overdue ? 'text-[#b91c1c]' : 'text-[#92400e]'" x-text="compliance.label + ' — ' + compliance.deadline"></div>
                                <div class="mt-0.5 text-[11.5px]" :class="compliance.overdue ? 'text-[#b91c1c]' : 'text-[#a16207]'">
                                    <span x-text="compliance.message"></span>
                                    <span x-show="compliance.affected" x-text="' ' + compliance.affected + ' learner(s) affected.'"></span>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- My classes --}}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <template x-for="c in sections" :key="c.id">
                            <button @click="pickSection(c.id)" class="flex flex-col gap-3.5 rounded-xl border-[1.5px] p-4.5 text-left cursor-pointer"
                                    :class="c.id === secId ? 'border-[#0d4c8f] bg-[#eff6ff]' : 'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900'">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-sm font-bold text-slate-900 dark:text-slate-100" x-text="c.name"></div>
                                        <div class="mt-0.75 text-[11px] text-slate-400" x-text="(c.strand || 'Core curriculum') + ' · ' + c.count + ' of ' + c.capacity"></div>
                                    </div>
                                    <span class="flex-none rounded-full px-2.25 py-0.75 text-[9.5px] font-bold"
                                          :class="c.id === secId ? 'bg-[#0d4c8f] text-white' : 'bg-slate-100 text-slate-500'"
                                          x-text="c.id === secId ? 'VIEWING' : 'SWITCH'"></span>
                                </div>
                            </button>
                        </template>
                    </div>

                    {{-- KPI tiles --}}
                    <div class="order-first grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <template x-for="s in [
                            { label: 'Advisory learners', value: stats.learners, sub: stats.sections + ' advisory ' + (stats.sections === 1 ? 'class' : 'classes'), icon: 'solar:users-group-rounded-bold', bg: '#eff6ff', fg: '#0d4c8f' },
                            { label: 'Temporarily Enrolled', value: stats.temporary, sub: 'with an outstanding requirement', icon: 'solar:clock-circle-bold', bg: '#fffbeb', fg: '#d97706' },
                            { label: 'Open clearance tasks', value: stats.open_tasks, sub: 'awaiting your sign-off', icon: 'solar:clipboard-check-bold', bg: '#fff7ed', fg: '#c2410c' },
                            { label: 'Academic encoding', value: stats.encoding_percent + '%', sub: stats.encoded + ' of ' + stats.encoding_total + ' submitted', icon: 'solar:diploma-verified-bold', bg: '#f0fdf4', fg: '#16a34a' },
                        ]" :key="s.label">
                            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-800 dark:bg-slate-900">
                                <div class="mb-3 flex items-center justify-between gap-2.5">
                                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg" :style="'background:' + s.bg">
                                        <iconify-icon :icon="s.icon" width="21" :style="'color:' + s.fg"></iconify-icon>
                                    </div>
                                    <h3 class="m-0 text-[27px] font-bold leading-none tracking-tight text-slate-900 dark:text-slate-100" x-text="s.value"></h3>
                                </div>
                                <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-300" x-text="s.label"></p>
                                <p class="mt-0.5 text-[11.5px] text-slate-400" x-text="s.sub"></p>
                            </div>
                        </template>
                    </div>

                    {{-- Priority alerts. Only non-zero ones exist in the payload:
                         a list padded with zeroes trains people to skim past it. --}}
                    <template x-if="stats.alerts.length">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                            <h3 class="mb-3.5 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Needs your attention</h3>
                            <div class="flex flex-col gap-2">
                                <template x-for="a in stats.alerts" :key="a.screen">
                                    <button @click="go(a.screen)" class="flex items-center gap-3 rounded-[9px] border border-slate-200 bg-[#f8fafc] px-3.5 py-2.75 text-left cursor-pointer hover:border-[#0d4c8f] dark:border-slate-700 dark:bg-slate-800">
                                        <span class="flex h-6.5 min-w-6.5 flex-none items-center justify-center rounded-full bg-[#0d4c8f] px-1.5 text-[11px] font-bold text-white" x-text="a.count"></span>
                                        <span class="min-w-0 flex-1 text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="a.label"></span>
                                        <iconify-icon icon="solar:alt-arrow-right-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-[1.4fr_1fr]">
                        {{-- Clearance preview --}}
                        <div class="overflow-hidden rounded-xl border border-[#fed7aa] bg-[#fff7ed]">
                            <div class="flex items-center gap-2.75 border-b border-[#fed7aa] px-5 py-4">
                                <iconify-icon icon="solar:clipboard-check-bold" width="18" class="flex-none text-[#c2410c]"></iconify-icon>
                                <div class="min-w-0 flex-1">
                                    <div class="text-[13.5px] font-semibold text-[#9a3412]">Clearance task cards</div>
                                    <div class="mt-0.5 text-[11.5px] text-[#a16207]" x-text="openTaskCount + ' awaiting your sign-off'"></div>
                                </div>
                                <button @click="go('clearance')" class="h-8 flex-none rounded-lg border border-[#fdba74] bg-white px-3 text-[11.5px] font-semibold text-[#c2410c] cursor-pointer">Open</button>
                            </div>
                            <div class="flex flex-col px-5 pb-4 pt-2">
                                <template x-for="t in exitTasks.slice(0, 4)" :key="t.student_id">
                                    <div class="flex items-center gap-3 border-b border-[#fef3c7] py-2.75">
                                        <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-[#ffedd5] text-[11px] font-bold text-[#c2410c]" x-text="t.initials"></div>
                                        <div class="min-w-0 flex-1">
                                            <div class="truncate text-[12.5px] font-semibold text-slate-900" x-text="t.name"></div>
                                            <div class="mt-0.25 truncate text-[11px] text-slate-400" x-text="(t.reason || 'Exit clearance') + (t.effective_date ? ' · effective ' + t.effective_date : '')"></div>
                                        </div>
                                        <span class="flex-none rounded-full px-2.25 py-0.75 text-[10px] font-bold" :class="t.cleared ? 'bg-[#dcfce7] text-[#15803d]' : 'bg-[#fef3c7] text-[#a16207]'" x-text="t.cleared ? 'CLEARED' : 'PENDING'"></span>
                                    </div>
                                </template>
                                <template x-if="!exitTasks.length">
                                    <div class="py-5 text-center text-[12px] text-[#a16207]">No exit clearance tasks routed to you.</div>
                                </template>
                            </div>
                        </div>

                        {{-- Encoding progress --}}
                        <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex items-baseline justify-between gap-2.5">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">End-of-year logging</div>
                                <div class="text-xs font-bold text-[#0d4c8f]" x-text="stats.encoding_percent + '%'"></div>
                            </div>
                            <div class="mb-3 mt-0.75 text-[11.5px] text-slate-400" x-text="stats.encoded + ' of ' + stats.encoding_total + ' learners submitted'"></div>
                            <div class="h-2 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-full rounded-full bg-[#0d4c8f] transition-[width] duration-300" :style="'width:' + stats.encoding_percent + '%'"></div>
                            </div>
                            <div class="mt-4 flex flex-col gap-2">
                                <template x-for="b in stats.result_breakdown" :key="b.key">
                                    <div class="flex items-center justify-between gap-2.5">
                                        <span class="inline-flex items-center gap-1.75 text-xs text-slate-600 dark:text-slate-300">
                                            <span class="h-2 w-2 flex-none rounded-[2px]" :style="'background:' + b.color"></span><span x-text="b.label"></span>
                                        </span>
                                        <span class="text-[12.5px] font-bold text-slate-900 dark:text-slate-100" x-text="b.count"></span>
                                    </div>
                                </template>
                            </div>
                            <button @click="go('eosy')" class="mt-4 flex h-9 w-full items-center justify-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] text-xs font-semibold text-white cursor-pointer">
                                <iconify-icon icon="solar:diploma-verified-bold" width="15"></iconify-icon>Log promotion status
                            </button>
                        </div>
                    </div>

                    {{-- No announcements module exists anywhere in the system yet,
                         so this is an honest empty state rather than fixtures
                         dressed up as real posts. --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="mb-3 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Announcements</h3>
                        <div class="rounded-[9px] border border-dashed border-slate-200 py-6 text-center dark:border-slate-700">
                            <iconify-icon icon="solar:bell-off-linear" width="22" class="text-slate-300"></iconify-icon>
                            <p class="mt-1.5 text-[12px] text-slate-400">No announcements have been posted.</p>
                        </div>
                    </div>
                </div>

                {{-- ================= MASTER LIST / SF1 ================= --}}
                <div x-show="screen === 'roster'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-start gap-3 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4 py-3.5">
                        <iconify-icon icon="solar:info-circle-bold" width="17" class="mt-0.25 flex-none text-[#1d4ed8]"></iconify-icon>
                        <p class="min-w-50 flex-1 text-[12px] leading-relaxed text-[#1e40af]">
                            Your advisory list, in DepEd's order — males alphabetically, then females. It exports two ways: MMSC's own <strong>Class Master List</strong> on the school letterhead, and DepEd's <strong>School Form 1</strong> register. Learners appear here automatically once the Registrar finalizes sectioning, and drop off the active list when a withdrawal is filed — their historical record stays intact.
                        </p>
                        <div class="flex flex-none gap-2">
                            <button @click="exportRoster()" class="flex h-9 items-center gap-1.75 rounded-lg border border-[#bfdbfe] bg-white px-3 text-[11.5px] font-semibold text-[#1d4ed8] cursor-pointer">
                                <iconify-icon icon="solar:file-download-bold" width="14"></iconify-icon>Class Master List
                            </button>
                            <button @click="exportSf1()" class="flex h-9 items-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] px-3.5 text-[11.5px] font-semibold text-white cursor-pointer">
                                <iconify-icon icon="solar:file-download-bold" width="14"></iconify-icon>Export SF1
                            </button>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-3.5 dark:border-slate-800">
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="f in options.roster_filters" :key="f">
                                    <button @click="rosterFilter = f" :class="rosterFilter === f ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white' : 'border-slate-200 bg-white text-slate-500 dark:bg-slate-900'" class="rounded-full border px-3 py-1.5 text-[11.5px] font-semibold cursor-pointer" x-text="f"></button>
                                </template>
                            </div>
                            <span class="text-[11.5px] text-slate-400" x-text="filteredRoster.length + ' shown · ' + activeRoster.length + ' on the active roster'"></span>
                        </div>
                        <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-200 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">LRN</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Sex</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Guardian contact</th>
                                        <th class="px-5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in filteredRoster" :key="r.id">
                                        <tr class="border-b border-slate-100 dark:border-slate-800" :class="r.departed ? 'bg-[#f8fafc] dark:bg-slate-800/40' : ''">
                                            <td class="px-5 py-3">
                                                <div class="flex items-center gap-2.5">
                                                    <div class="flex h-8 w-8 flex-none items-center justify-center rounded-full bg-[#eff6ff] text-[11px] font-bold text-[#0d4c8f]" x-text="r.initials"></div>
                                                    <div class="min-w-0">
                                                        <div class="truncate font-medium" :class="r.departed ? 'text-slate-400' : 'text-slate-700 dark:text-slate-300'" x-text="r.name"></div>
                                                        <div class="text-[11px] text-slate-400">
                                                            <span x-text="r.enrollment_type || r.student_no"></span>
                                                            <span x-show="r.departed"> · off the active roster</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-3 py-3 tabular-nums text-slate-500" x-text="r.lrn || '—'"></td>
                                            <td class="px-3 py-3 text-slate-500" x-text="r.sex"></td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + r.enrollment_bg + ';color:' + r.enrollment_fg" x-text="r.enrollment_status"></span>
                                                <template x-if="r.withdrawal">
                                                    <span class="ml-1 rounded-full bg-[#ffedd5] px-2.25 py-0.75 text-[10px] font-bold text-[#c2410c]">CLEARANCE PENDING</span>
                                                </template>
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="truncate text-slate-600 dark:text-slate-300" x-text="r.guardian || '—'"></div>
                                                <div class="text-[11px] text-slate-400" x-text="r.contact || ''"></div>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <button @click="drawerId = r.id" class="rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11.5px] font-semibold text-[#0d4c8f] cursor-pointer dark:bg-slate-800">Details</button>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="!filteredRoster.length">
                                        <tr><td colspan="6" class="px-5 py-10 text-center text-[12px] text-slate-400">No learners match this view.</td></tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ================= ACADEMIC RESULTS ================= --}}
                {{-- One general average per learner per cycle, as the subject
                     teachers reported it. Not a gradebook and no learning-area
                     layer: MMSC has no Subject Teacher role, so the adviser
                     records the term result rather than reconstructing the
                     breakdown behind it. --}}
                <div x-show="screen === 'grades'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-start gap-3 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4 py-3.5">
                        <iconify-icon icon="solar:info-circle-bold" width="17" class="mt-0.25 flex-none text-[#1d4ed8]"></iconify-icon>
                        <p class="min-w-50 flex-1 text-[12px] leading-relaxed text-[#1e40af]">
                            Record the <strong>general average</strong> each learner earned for this cycle, as your subject teachers reported it. One figure per learner per term — the per-subject ratings behind it stay in each teacher's own class record, and are not re-keyed here.
                        </p>
                        <span class="flex-none rounded-full bg-white px-3 py-1.5 text-[11.5px] font-semibold text-[#1d4ed8]"
                              x-text="gradeSummary.ready + ' of ' + gradeSummary.total + ' recorded'"></span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        {{-- Senior High finalizes per term, so which cycle is
                             being encoded is a choice. Everything else has one. --}}
                        <template x-if="termBased">
                            <div class="flex items-center gap-1 rounded-lg border border-slate-200 bg-white p-1 dark:border-slate-800 dark:bg-slate-900">
                                <template x-for="t in (activeSection ? activeSection.terms : [])" :key="t.key">
                                    <button @click="gradeTerm = t.key"
                                            class="rounded-[6px] border-none px-3 py-1.5 text-[11.5px] font-semibold cursor-pointer"
                                            :class="cycle === t.key ? 'bg-[#0d4c8f] text-white' : 'bg-transparent text-slate-500'"
                                            x-text="t.label"></button>
                                </template>
                            </div>
                        </template>

                        <div class="relative min-w-50 flex-1">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                            <input x-model="gradeQuery" placeholder="Search learner or LRN"
                                   class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 pl-9 pr-3 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        </div>

                        <button @click="openImport()"
                                class="flex h-9.5 flex-none items-center gap-2 rounded-lg border-none bg-[#0d4c8f] px-3.5 text-[12.5px] font-semibold text-white cursor-pointer">
                            <iconify-icon icon="solar:import-bold" width="15"></iconify-icon>
                            Import Results
                        </button>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-190 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">General average</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Indicates</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Entry</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Remarks</th>
                                        <th class="px-5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in gradeRows" :key="r.id">
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5 py-3">
                                                <div class="font-medium text-slate-700 dark:text-slate-300" x-text="r.name"></div>
                                                <div class="text-[11px] text-slate-400" x-text="r.lrn ? 'LRN ' + r.lrn : r.student_no"></div>
                                            </td>
                                            {{-- Blank, never zero. A cycle with no result is not
                                                 a learner who scored nothing. --}}
                                            <td class="px-3 py-3 tabular-nums text-[14px]"
                                                :class="averageTone(cardFor(r))"
                                                x-text="cardFor(r).general_average === null ? '—' : avg(cardFor(r).general_average)"></td>
                                            <td class="px-3 py-3">
                                                <span x-show="cardFor(r).suggested_label" class="text-slate-600 dark:text-slate-300" x-text="cardFor(r).suggested_label"></span>
                                                <span x-show="!cardFor(r).suggested_label" class="text-[11.5px] text-slate-400">Awaiting result</span>
                                            </td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold"
                                                      :style="'background:' + cardFor(r).status_bg + ';color:' + cardFor(r).status_fg"
                                                      x-text="cardFor(r).status_label"></span>
                                            </td>
                                            <td class="max-w-60 px-3 py-3">
                                                <div class="truncate text-[11.5px] text-slate-500" x-text="cardFor(r).remarks || '—'"></div>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <button @click="openGrades(r.id)" :disabled="!cardFor(r).editable"
                                                        class="rounded-[7px] border px-2.5 py-1.5 text-[11.5px] font-semibold"
                                                        :class="cardFor(r).editable
                                                            ? (cardFor(r).general_average !== null ? 'border-slate-200 bg-white text-[#0d4c8f] dark:bg-slate-800' : 'border-[#0d4c8f] bg-[#0d4c8f] text-white')
                                                            : 'border-slate-200 bg-slate-50 text-slate-300'"
                                                        :title="cardFor(r).editable ? '' : 'The entry has been submitted — the result can only change if it is returned'"
                                                        x-text="!cardFor(r).editable ? 'Locked' : (cardFor(r).general_average !== null ? 'Edit result' : 'Record result')"></button>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="!gradeRows.length">
                                        <tr><td colspan="6" class="px-5 py-10 text-center text-[12px] text-slate-400">No active learners in this class.</td></tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ================= PROMOTION REVIEW ================= --}}
                <div x-show="screen === 'eosy'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex flex-wrap items-start gap-3 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4 py-3.5">
                        <iconify-icon icon="solar:info-circle-bold" width="17" class="mt-0.25 flex-none text-[#1d4ed8]"></iconify-icon>
                        <p class="min-w-50 flex-1 text-[12px] leading-relaxed text-[#1e40af]">
                            Review what the encoded final grades indicate, then record the <strong>action taken</strong> and any academic honor. The general average and the deficient subjects are computed from the grades and cannot be typed here — if one is wrong, correct the subject grade behind it under <strong>Academic Results</strong>. Submitting sends the result to the Registrar; the family sees nothing until it is approved and published.
                        </p>
                        <span class="flex-none rounded-full bg-white px-3 py-1.5 text-[11.5px] font-semibold text-[#1d4ed8]" x-text="stats.encoded + ' of ' + stats.encoding_total + ' submitted'"></span>
                    </div>

                    {{-- Promotion readiness. A learner with a learning area
                         still outstanding has no general average, so there is
                         nothing here to review yet — said plainly rather than
                         left as a greyed-out button. --}}
                    <template x-if="stats.grades_pending">
                        <div class="flex flex-wrap items-center gap-3 rounded-[10px] border border-[#fde68a] bg-[#fffbeb] px-4 py-3">
                            <iconify-icon icon="solar:hourglass-line-bold" width="16" class="flex-none text-[#d97706]"></iconify-icon>
                            <span class="min-w-50 flex-1 text-[11.5px] leading-relaxed text-[#92400e]">
                                <strong x-text="stats.grades_pending"></strong> learner(s) still have a learning area with no final rating, so no general average can be computed for them yet.
                            </span>
                            <button @click="go('grades')" class="flex-none rounded-[7px] border border-[#d97706] bg-white px-3 py-1.5 text-[11.5px] font-semibold text-[#b45309] cursor-pointer">Go to Academic Results</button>
                        </div>
                    </template>

                    {{-- Temporary enrollment is an administrative gap, never an
                         academic lock. Stated plainly so an adviser does not
                         assume they should wait. --}}
                    <template x-if="stats.temporary">
                        <div class="flex items-start gap-2.5 rounded-[10px] border border-[#fde68a] bg-[#fffbeb] px-4 py-3">
                            <iconify-icon icon="solar:shield-warning-bold" width="16" class="mt-0.25 flex-none text-[#d97706]"></iconify-icon>
                            <span class="text-[11.5px] leading-relaxed text-[#92400e]">
                                <strong x-text="stats.temporary"></strong> learner(s) in your classes have an outstanding enrollment requirement.
                                <strong>Academic processing continues as normal</strong> — encode their results the same way. The Registrar follows up the missing document separately.
                            </span>
                        </div>
                    </template>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-215 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">General average</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Action taken</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Academic honor</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Entry status</th>
                                        <th class="px-5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in eosyRows" :key="r.id">
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5 py-3">
                                                <div class="font-medium text-slate-700 dark:text-slate-300" x-text="r.name"></div>
                                                {{-- Named by the adviser on a deficient result. --}}
                                                <div class="text-[11px] text-slate-400" x-text="cardFor(r).back_subjects
                                                    ? 'Needs intervention: ' + cardFor(r).back_subjects
                                                    : (cardFor(r).general_average === null ? 'Awaiting term result' : 'No deficiencies named')"></div>
                                                <template x-if="r.report_card.returned_reason">
                                                    <div class="mt-1 rounded-[6px] bg-[#fef2f2] px-2 py-1 text-[10.5px] text-[#b91c1c]">Returned: <span x-text="r.report_card.returned_reason"></span></div>
                                                </template>
                                            </td>
                                            <td class="px-3 py-3 tabular-nums" :class="r.report_card.general_average === null ? 'text-slate-300' : 'font-semibold text-slate-800 dark:text-slate-200'">
                                                <span x-text="avg(r.report_card.general_average)"></span>
                                                <div x-show="r.report_card.general_average === null" class="text-[10.5px] font-normal text-slate-400">Awaiting result</div>
                                            </td>
                                            <td class="px-3 py-3">
                                                <span x-show="r.report_card.result_label" class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + r.report_card.result_bg + ';color:' + r.report_card.result_fg" x-text="r.report_card.result_label"></span>
                                                <span x-show="!r.report_card.result_label" class="rounded-full bg-slate-100 px-2.25 py-0.75 text-[10px] font-bold text-slate-500">Not logged</span>
                                            </td>
                                            <td class="px-3 py-3">
                                                <div x-show="r.report_card.honors_label" class="text-slate-700 dark:text-slate-300" x-text="r.report_card.honors_label"></div>
                                                <div x-show="r.report_card.honors_eligibility_label" class="mt-0.5 text-[10.5px] font-semibold"
                                                     :class="r.report_card.honors_eligibility === 'qualified' ? 'text-[#15803d]' : (r.report_card.honors_eligibility === 'for_review' ? 'text-[#a16207]' : 'text-slate-400')"
                                                     x-text="r.report_card.honors_eligibility_label"></div>
                                                <span x-show="!r.report_card.honors_label" class="text-slate-300">—</span>
                                            </td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + r.report_card.status_bg + ';color:' + r.report_card.status_fg" x-text="r.report_card.status_label"></span>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <button @click="openEosy(r.id)" :disabled="!r.report_card.editable"
                                                        :class="r.report_card.editable ? (r.report_card.exists ? 'border-slate-200 bg-white text-[#0d4c8f] dark:bg-slate-800' : 'border-[#0d4c8f] bg-[#0d4c8f] text-white') : 'border-slate-200 bg-slate-50 text-slate-300'"
                                                        class="rounded-[7px] border px-2.5 py-1.5 text-[11.5px] font-semibold"
                                                        :title="r.report_card.editable ? '' : 'Submitted entries can only be changed if the Registrar returns them'"
                                                        x-text="r.report_card.editable ? (r.report_card.exists && r.report_card.general_average !== null ? 'Edit entry' : 'Log entry') : 'Locked'"></button>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="!eosyRows.length">
                                        <tr><td colspan="6" class="px-5 py-10 text-center text-[12px] text-slate-400">No active learners in this class.</td></tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ================= CLEARANCE ================= --}}
                <div x-show="screen === 'clearance'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex items-start gap-3 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4 py-3.5">
                        <iconify-icon icon="solar:info-circle-bold" width="17" class="mt-0.25 flex-none text-[#1d4ed8]"></iconify-icon>
                        <p class="min-w-50 flex-1 text-[12px] leading-relaxed text-[#1e40af]">
                            <strong>Year-end</strong> is a class-wide sweep: attest the checklist once, then clear everyone eligible — anything needing individual attention is held back and named. <strong>Exit</strong> is one learner at a time, because a withdrawal is its own case.
                            Your office is <strong>one of <span x-text="_data.clearance.offices.length"></span></strong>
                            (<span x-text="_data.clearance.offices.map(o => o.label).join(', ')"></span>) — clearing your part does not clear the learner overall, and it is unrelated to whether they were promoted.
                        </p>
                    </div>

                    <div class="flex gap-1.5">
                        <button @click="clearanceTab = 'year_end'" :class="clearanceTab === 'year_end' ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white' : 'border-slate-200 bg-white text-slate-500 dark:bg-slate-900'" class="rounded-full border px-3.5 py-1.75 text-[11.5px] font-semibold cursor-pointer">
                            Year-end (<span x-text="sweep.eligible.length"></span> eligible)
                        </button>
                        <button @click="clearanceTab = 'exit'" :class="clearanceTab === 'exit' ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white' : 'border-slate-200 bg-white text-slate-500 dark:bg-slate-900'" class="rounded-full border px-3.5 py-1.75 text-[11.5px] font-semibold cursor-pointer">
                            Exit clearance (<span x-text="exitTasks.length"></span>)
                        </button>
                    </div>

                    {{-- ---------- YEAR-END: one attestation, many learners ----------
                         The adviser's clearance rests on a checklist of their own
                         class-wide responsibilities, which they genuinely perform
                         once. Re-ticking the same three boxes forty-two times
                         produces forty-two clicks and one act of judgement, and
                         teaches them to stop reading. So the attestation is entered
                         once and stored on every learner's row — and it clears
                         ELIGIBLE learners only, never all of them. --}}
                    <template x-if="clearanceTab === 'year_end'">
                        <div class="flex flex-col gap-3.5">
                            <div class="grid grid-cols-3 gap-2.5">
                                <div class="rounded-xl border border-[#bbf7d0] bg-[#f0fdf4] px-4 py-3">
                                    <div class="text-[19px] font-bold text-[#15803d]" x-text="sweep.eligible.length"></div>
                                    <div class="mt-0.25 text-[11px] font-medium text-[#166534]">Ready to sign off</div>
                                </div>
                                <div class="rounded-xl border border-[#fde68a] bg-[#fffbeb] px-4 py-3">
                                    <div class="text-[19px] font-bold text-[#a16207]" x-text="sweep.exceptions.length"></div>
                                    <div class="mt-0.25 text-[11px] font-medium text-[#92400e]">Need your attention</div>
                                </div>
                                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="text-[19px] font-bold text-slate-500" x-text="sweep.cleared.length"></div>
                                    <div class="mt-0.25 text-[11px] font-medium text-slate-400">Already cleared</div>
                                </div>
                            </div>

                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Adviser attestation for this class</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Ticked once for the whole section, and recorded against every learner you clear.</div>
                                </div>

                                <div class="flex flex-col gap-2 px-5 py-4">
                                    <template x-for="item in checklistItems" :key="item.key">
                                        <button @click="sweepTicks[item.key] = !sweepTicks[item.key]"
                                                class="flex cursor-pointer items-start gap-3 rounded-[9px] border px-3.5 py-3 text-left"
                                                :class="sweepTicks[item.key] ? 'border-[#bbf7d0] bg-[#f0fdf4]' : 'border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800'">
                                            <iconify-icon :icon="sweepTicks[item.key] ? 'solar:check-circle-bold' : 'solar:record-linear'" width="17" class="mt-0.25 flex-none" :style="'color:' + (sweepTicks[item.key] ? '#16a34a' : '#cbd5e1')"></iconify-icon>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="item.label"></span>
                                                <span class="mt-0.25 block text-[11px] text-slate-400" x-text="item.note"></span>
                                            </span>
                                        </button>
                                    </template>

                                    <input x-model="sweepRemarks" placeholder="Remarks for the receiving offices (optional)"
                                           class="mt-1 h-9 w-full rounded-lg border border-slate-200 px-3 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                                    <span class="text-[11.5px] text-slate-400"
                                          x-text="!sweepComplete
                                            ? 'Tick every item to enable the sweep.'
                                            : (sweep.eligible.length
                                                ? sweep.eligible.length + ' learner(s) will be signed off. The ' + sweep.exceptions.length + ' below stay pending.'
                                                : 'Nobody is currently eligible — resolve the exceptions below first.')"></span>
                                    <button @click="runSweep()" :disabled="!sweepComplete || !sweep.eligible.length || busy"
                                            :class="sweepComplete && sweep.eligible.length ? 'bg-[#0d4c8f] text-white cursor-pointer' : 'bg-slate-100 text-slate-300 cursor-not-allowed dark:bg-slate-800'"
                                            class="flex h-9.5 items-center gap-1.75 rounded-lg border-none px-4 text-[12px] font-bold">
                                        <iconify-icon icon="solar:check-read-bold" width="15"></iconify-icon>
                                        Clear Eligible Learners (<span x-text="sweep.eligible.length"></span>)
                                    </button>
                                </div>
                            </div>

                            {{-- What the last sweep held back, straight from the
                                 server's own re-derivation rather than the count
                                 the screen was showing. --}}
                            <template x-if="sweepSkipped && sweepSkipped.length">
                                <div class="rounded-xl border border-[#fde68a] bg-[#fffbeb] px-5 py-4">
                                    <div class="text-[12.5px] font-semibold text-[#92400e]"><span x-text="sweepSkipped.length"></span> learner(s) were held back</div>
                                    <div class="mt-2 flex flex-col gap-1.25">
                                        <template x-for="s in sweepSkipped" :key="s.name">
                                            <div class="text-[11.5px] text-[#a16207]"><strong x-text="s.name"></strong> — <span x-text="s.reason"></span></div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            {{-- The exceptions are the point of the screen: these
                                 few are what the adviser actually handles by hand. --}}
                            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Needs your attention</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Held back from the sweep. Each one names why.</div>
                                </div>
                                <template x-for="e in sweep.exceptions" :key="e.student_id">
                                    <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-3 last:border-b-0 dark:border-slate-800">
                                        <div class="min-w-40 flex-1">
                                            <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="e.name"></div>
                                            <div class="mt-0.25 text-[11px] text-[#a16207]" x-text="e.reason"></div>
                                        </div>
                                        <button x-show="e.held === 'no_result'" @click="go('grades')" class="flex-none rounded-[7px] border border-slate-200 bg-white px-2.75 py-1.5 text-[11px] font-semibold text-[#0d4c8f] cursor-pointer dark:bg-slate-800">Go to Academic Results</button>
                                        <button x-show="e.held === 'exit_case'" @click="clearanceTab = 'exit'" class="flex-none rounded-[7px] border border-slate-200 bg-white px-2.75 py-1.5 text-[11px] font-semibold text-[#0d4c8f] cursor-pointer dark:bg-slate-800">Open Exit tab</button>
                                    </div>
                                </template>
                                <template x-if="!sweep.exceptions.length">
                                    <div class="py-8 text-center text-[12px] text-slate-400">Nothing held back — every learner in this section is either cleared or ready.</div>
                                </template>
                            </div>

                            {{-- Already signed off, collapsed to a line each. --}}
                            <template x-if="sweep.cleared.length">
                                <div class="rounded-xl border border-slate-200 bg-[#fafbfc] px-5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                    <div class="text-[11.5px] font-semibold text-slate-500"><span x-text="sweep.cleared.length"></span> already signed off</div>
                                    <div class="mt-1.5 flex flex-wrap gap-1.5">
                                        <template x-for="c in sweep.cleared" :key="c.student_id">
                                            <span class="inline-flex items-center gap-1.25 rounded-full border border-[#bbf7d0] bg-[#f0fdf4] px-2.25 py-0.75 text-[10.5px] text-[#15803d]">
                                                <iconify-icon icon="solar:check-circle-bold" width="12"></iconify-icon><span x-text="c.name"></span>
                                            </span>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- ---------- EXIT: one learner at a time ----------
                         A withdrawal is an individual case with its own reason and
                         effective date in front of the adviser. It is never swept. --}}
                    <template x-for="t in (clearanceTab === 'exit' ? exitTasks : [])" :key="t.student_id">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                <div class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-[#eff6ff] text-[11.5px] font-bold text-[#0d4c8f]" x-text="t.initials"></div>
                                <div class="min-w-40 flex-1">
                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100" x-text="t.name"></div>
                                    <div class="mt-0.25 text-[11px] text-slate-400">
                                        <span x-text="'LRN ' + (t.lrn || '—') + ' · ' + t.section"></span>
                                        <span x-show="t.reason" x-text="' · ' + t.reason"></span>
                                        <span x-show="t.effective_date" x-text="' · effective ' + t.effective_date"></span>
                                    </div>
                                </div>
                                <span class="flex-none rounded-full px-2.5 py-1 text-[10px] font-bold" :class="t.cleared ? 'bg-[#dcfce7] text-[#15803d]' : 'bg-[#fef3c7] text-[#a16207]'" x-text="t.cleared ? 'CLEARED' : 'AWAITING SIGN-OFF'"></span>
                            </div>

                            <div class="flex flex-col gap-2 px-5 py-4">
                                <template x-for="item in checklistItems" :key="item.key">
                                    <button @click="toggleCheck(t.student_id, item.key, !t.checklist[item.key])" :disabled="t.cleared"
                                            class="flex items-start gap-3 rounded-[9px] border px-3.5 py-3 text-left"
                                            :class="[t.checklist[item.key] ? 'border-[#bbf7d0] bg-[#f0fdf4]' : 'border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800', t.cleared ? 'cursor-not-allowed opacity-70' : 'cursor-pointer']">
                                        <iconify-icon :icon="t.checklist[item.key] ? 'solar:check-circle-bold' : 'solar:record-linear'" width="17" class="mt-0.25 flex-none" :style="'color:' + (t.checklist[item.key] ? '#16a34a' : '#cbd5e1')"></iconify-icon>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-[12.5px] font-medium text-slate-700 dark:text-slate-200" x-text="item.label"></span>
                                            <span class="mt-0.25 block text-[11px] text-slate-400" x-text="item.note"></span>
                                        </span>
                                    </button>
                                </template>
                            </div>

                            {{-- Every office's position. The adviser sees their
                                 sign-off is one of several rather than the whole
                                 clearance. --}}
                            <div class="flex flex-wrap gap-1.5 border-t border-slate-100 bg-[#fafbfc] px-5 py-3 dark:border-slate-800 dark:bg-slate-800/40">
                                <template x-for="o in t.offices" :key="o.key">
                                    <span class="inline-flex items-center gap-1.25 rounded-full border border-slate-200 bg-white px-2.25 py-0.75 text-[10.5px] dark:border-slate-700 dark:bg-slate-900">
                                        <span class="h-1.75 w-1.75 rounded-full" :style="'background:' + (o.status === 'cleared' ? '#16a34a' : (o.status === 'uncleared' ? '#dc2626' : '#cbd5e1'))"></span>
                                        <span class="text-slate-500" x-text="o.label"></span>
                                    </span>
                                </template>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                                <span class="text-[11.5px]" :class="t.cleared ? 'text-[#15803d]' : 'text-slate-400'" x-text="t.cleared ? 'Signed off — the other offices complete the rest.' : 'Tick every item to enable sign-off.'"></span>
                                <div class="flex gap-2">
                                    <button x-show="!t.cleared" @click="clearLearner(t.student_id)" :disabled="!t.complete || busy"
                                            :class="t.complete ? 'bg-[#0d4c8f] text-white' : 'bg-slate-100 text-slate-300'"
                                            class="flex h-9 items-center gap-1.75 rounded-lg border-none px-3.5 text-[12px] font-semibold" :class="t.complete ? 'cursor-pointer' : 'cursor-not-allowed'">
                                        <iconify-icon icon="solar:check-circle-bold" width="15"></iconify-icon>Clear learner
                                    </button>
                                    <button x-show="t.cleared" @click="openRevert(t.student_id)" class="flex h-9 items-center gap-1.75 rounded-lg border border-[#fecaca] bg-white px-3.5 text-[12px] font-semibold text-[#b91c1c] cursor-pointer">
                                        <iconify-icon icon="solar:undo-left-round-linear" width="15"></iconify-icon>Revert sign-off
                                    </button>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template x-if="clearanceTab === 'exit' && !exitTasks.length">
                        <div class="rounded-xl border border-slate-200 bg-white py-12 text-center dark:border-slate-800 dark:bg-slate-900">
                            <iconify-icon icon="solar:clipboard-check-linear" width="32" class="text-slate-300"></iconify-icon>
                            <p class="mt-2 text-[12.5px] text-slate-400">No exit clearance tasks routed to you right now.</p>
                        </div>
                    </template>
                </div>

                {{-- ================= TRANSFEREE CHECK ================= --}}
                <div x-show="screen === 'transferee'" x-cloak class="flex flex-col gap-3.5">
                    <div class="flex items-start gap-3 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4 py-3.5">
                        <iconify-icon icon="solar:info-circle-bold" width="17" class="mt-0.25 flex-none text-[#1d4ed8]"></iconify-icon>
                        <p class="min-w-50 flex-1 text-[12px] leading-relaxed text-[#1e40af]">
                            Record whether each learner physically presented their prior <strong>Form 138 / SF9</strong> at class orientation.
                            This is a <strong>sighting for the Registrar to act on</strong> — it does not verify the document or change the enrollment status, both of which stay with the Registrar.
                            <strong>SF10 is never collected from a learner</strong>: it moves school-to-school under DepEd Order No. 54 s. 2016.
                        </p>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                        <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-230 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Previous school</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Enrollment status</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">My sighting</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Registrar</th>
                                        <th class="px-5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="t in transferees" :key="t.student_id">
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5 py-3">
                                                <div class="font-medium text-slate-700 dark:text-slate-300" x-text="t.name"></div>
                                                <div class="text-[11px] text-slate-400" x-text="'LRN ' + (t.lrn || '—') + (t.enrollment_type ? ' · ' + t.enrollment_type : '')"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="t.previous_school || '—'"></td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + t.enrollment_bg + ';color:' + t.enrollment_fg" x-text="t.enrollment_status"></span>
                                            </td>
                                            <td class="px-3 py-3">
                                                <template x-if="t.sighting">
                                                    <div>
                                                        <span class="inline-flex items-center gap-1.25 rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + t.sighting.colors.bg + ';color:' + t.sighting.colors.fg">
                                                            <iconify-icon :icon="t.sighting.colors.icon" width="12"></iconify-icon><span x-text="t.sighting.label"></span>
                                                        </span>
                                                        <div class="mt-1 text-[10.5px] text-slate-400">
                                                            <span x-text="t.sighting.at"></span><span x-show="t.sighting.by" x-text="' · ' + t.sighting.by"></span>
                                                            <span x-show="t.sighting.note" x-text="' — ' + t.sighting.note"></span>
                                                        </div>
                                                    </div>
                                                </template>
                                                <span x-show="!t.sighting" class="text-slate-300">Not recorded</span>
                                            </td>
                                            <td class="px-3 py-3">
                                                <span class="text-[11.5px]" :class="t.verified ? 'font-semibold text-[#15803d]' : 'text-slate-400'" x-text="t.registrar_label || '—'"></span>
                                            </td>
                                            <td class="px-5 py-3 text-right">
                                                <div class="inline-flex gap-1.5">
                                                    <button x-show="t.can_record" @click="openVerify(t.student_id)" class="rounded-[7px] border px-2.5 py-1.5 text-[11.5px] font-semibold cursor-pointer"
                                                            :class="t.sighting ? 'border-slate-200 bg-white text-[#0d4c8f] dark:bg-slate-800' : 'border-[#0d4c8f] bg-[#0d4c8f] text-white'"
                                                            x-text="t.sighting ? 'Edit' : 'Mark presented'"></button>
                                                    <button x-show="t.sighting && t.can_record" @click="undoVerify(t.student_id)" title="Withdraw this sighting" class="rounded-[7px] border border-slate-200 bg-white px-2 py-1.5 text-slate-400 cursor-pointer dark:bg-slate-800">
                                                        <iconify-icon icon="solar:undo-left-round-linear" width="14"></iconify-icon>
                                                    </button>
                                                    <span x-show="!t.can_record" class="text-[11px] text-slate-400">Verified by the Registrar</span>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="!transferees.length">
                                        <tr><td colspan="6" class="px-5 py-10 text-center text-[12px] text-slate-400">No learners in this class need a report card sighting.</td></tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ================= SETTINGS ================= --}}
                <div x-show="screen === 'settings'" x-cloak class="grid max-w-260 grid-cols-1 gap-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                        <h3 class="mb-4 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Adviser profile</h3>
                        <div class="flex flex-col gap-3">
                            <template x-for="f in [
                                { label: 'Full name', value: adviser.name },
                                { label: 'Role', value: adviser.title },
                                { label: 'Advisory sections', value: adviser.sections.length ? adviser.sections.join(' · ') : 'None assigned' },
                                { label: 'School email', value: adviser.email },
                                { label: 'School year', value: _data.academic_year },
                            ]" :key="f.label">
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5 dark:border-slate-800">
                                    <span class="text-[11.5px] font-medium text-slate-400" x-text="f.label"></span>
                                    <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="f.value"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                    </div>
                    <div x-show="screen === 'settings'" x-cloak class="mt-5 max-w-260">
                        <x-account-security heading="My Account" />
                    </div>
                </div>
                </template>
            </main>
        </div>

        {{-- ================= LEARNER DRAWER ================= --}}
        <template x-if="drawer">
            <div class="fixed inset-0 z-80 flex justify-end">
                <div @click="drawerId = null" class="absolute inset-0 bg-slate-900/40"></div>
                <div class="nsb relative flex h-full w-full max-w-105 flex-col overflow-y-auto bg-white shadow-2xl dark:bg-slate-900">
                    <div class="flex items-start gap-3 bg-[#0D4C8F] px-5 py-4">
                        <div class="min-w-0 flex-1">
                            <div class="text-[15px] font-bold text-white" x-text="drawer.name"></div>
                            <div class="mt-0.5 text-[11px] text-blue-200" x-text="'Student No. ' + drawer.student_no + ' · LRN ' + (drawer.lrn || '—') + ' · ' + drawer.sex"></div>
                        </div>
                        <button @click="drawerId = null" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-white/10 text-white cursor-pointer">
                            <iconify-icon icon="solar:close-circle-linear" width="18"></iconify-icon>
                        </button>
                    </div>
                    <div class="flex flex-col gap-5 p-5">
                        <template x-if="drawer.outstanding.length">
                            <div class="rounded-[9px] border border-[#fde68a] bg-[#fffbeb] px-3.5 py-3">
                                <div class="text-[11.5px] font-semibold text-[#92400e]">Outstanding enrollment requirement</div>
                                <div class="mt-1 text-[11.5px] text-[#a16207]" x-text="drawer.outstanding_summary"></div>
                                <div class="mt-1.5 text-[10.5px] text-[#a16207]">Academic processing continues — the Registrar follows this up.</div>
                            </div>
                        </template>

                        <template x-for="grp in [
                            { title: 'Learner details', rows: [
                                ['Date of birth', drawer.birth_date], ['Learner type', drawer.enrollment_type],
                                ['Grade level', drawer.grade_level], ['Section', drawer.section],
                                ['Student status', drawer.student_status],
                            ]},
                            { title: 'Guardian', rows: [
                                ['Guardian', drawer.guardian], ['Relationship', drawer.guardian_relation],
                                ['Contact number', drawer.contact], ['Email', drawer.guardian_email],
                                ['Home address', drawer.address],
                            ]},
                            { title: 'End-of-year record', rows: [
                                ['General average', avg(drawer.report_card.general_average)],
                                ['Action taken', drawer.report_card.result_label],
                                ['Academic honor', drawer.report_card.honors_label],
                                ['Promotion entry', drawer.report_card.status_label],
                            ]},
                        ]" :key="grp.title">
                            <div>
                                <div class="mb-2 text-[10px] font-bold uppercase tracking-[.08em] text-slate-400" x-text="grp.title"></div>
                                <div class="flex flex-col gap-2">
                                    <template x-for="row in grp.rows" :key="row[0]">
                                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-2 dark:border-slate-800">
                                            <span class="flex-none text-[11.5px] text-slate-400" x-text="row[0]"></span>
                                            <span class="text-right text-[12px] font-medium text-slate-700 dark:text-slate-200" x-text="row[1] || '—'"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Read-only. SF10 is the Registrar's workflow: there is
                             deliberately no action against it anywhere here. --}}
                        <div class="rounded-[9px] border border-slate-200 bg-[#f8fafc] px-3.5 py-3 dark:border-slate-700 dark:bg-slate-800">
                            <div class="flex items-center gap-2">
                                <iconify-icon :icon="drawer.sf10_icon" width="15" :style="'color:' + drawer.sf10_fg"></iconify-icon>
                                <span class="text-[12px] font-semibold" :style="'color:' + drawer.sf10_fg" x-text="drawer.sf10_status"></span>
                            </div>
                            <p class="mt-1.5 text-[10.5px] leading-relaxed text-slate-500">
                                SF10 transfers school-to-school under DepEd Order No. 54 s. 2016 and is handled by the Registrar. Shown here for reference only.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- ================= TERM RESULT ENTRY ================= --}}
        <template x-if="gradeOpen && gradeLearner">
            <div class="fixed inset-0 z-80 flex items-center justify-center p-4">
                <div @click="gradeOpen = false" class="absolute inset-0 bg-slate-900/45"></div>
                <div class="nsb relative max-h-[90vh] w-full max-w-115 overflow-y-auto rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <iconify-icon icon="solar:notebook-bold" width="19" class="flex-none text-[#0d4c8f]"></iconify-icon>
                        <div class="min-w-0 flex-1">
                            <div class="text-[14px] font-semibold text-slate-900 dark:text-slate-100" x-text="gradeLearner.name"></div>
                            <div class="text-[11px] text-slate-400">
                                Term result · <span x-text="cycleLabel"></span>
                            </div>
                        </div>
                        <button @click="gradeOpen = false" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-transparent text-slate-400 cursor-pointer">
                            <iconify-icon icon="solar:close-circle-linear" width="18"></iconify-icon>
                        </button>
                    </div>

                    <div class="flex flex-col gap-3.5 p-5">
                        <p class="rounded-[9px] bg-[#f8fafc] px-3.5 py-2.5 text-[10.5px] leading-relaxed text-slate-500 dark:bg-slate-800">
                            Enter the <strong>general average</strong> your subject teachers computed for this cycle. Leave it blank if the result is not yet available — a blank is kept as <em>not yet recorded</em> and is never read as a zero.
                        </p>

                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold text-slate-500">General average</label>
                            <input x-model="gradeForm.general_average" type="number" step="0.01"
                                   :min="options.grading.min_average" :max="options.grading.max_average"
                                   placeholder="—"
                                   class="h-11 w-full rounded-lg border px-3 text-center text-[18px] font-bold tabular-nums outline-none dark:bg-slate-800 dark:text-slate-200"
                                   :class="gradeFormInvalid
                                        ? 'border-[#fca5a5] text-[#b91c1c]'
                                        : (String(gradeForm.general_average ?? '').trim() !== '' && Number(gradeForm.general_average) < options.grading.passing_average
                                            ? 'border-[#fecaca] text-[#b91c1c]'
                                            : 'border-slate-200 text-slate-700 dark:border-slate-700')">
                            <div class="mt-1.5 flex items-center justify-between text-[10.5px]">
                                <span class="text-slate-400"
                                      x-text="'Between ' + options.grading.min_average + ' and ' + options.grading.max_average
                                        + ' · passing is ' + options.grading.passing_average"></span>
                                <span x-show="gradePreviewIndicates" class="font-semibold"
                                      :class="gradePreviewIndicates === 'passing' ? 'text-[#15803d]' : 'text-[#b91c1c]'"
                                      x-text="gradePreviewIndicates === 'passing' ? 'Passing' : 'Below passing'"></span>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-[11px] font-semibold text-slate-500">Remarks <span class="font-normal text-slate-400">(optional)</span></label>
                            <textarea x-model="gradeForm.remarks" rows="2"
                                      placeholder="Anything the Registrar should know about this result"
                                      class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                        </div>

                        <p class="rounded-[9px] bg-[#f8fafc] px-3.5 py-2.5 text-[10px] leading-relaxed text-slate-400 dark:bg-slate-800">
                            The <strong>action taken</strong> — promoted, conditional or retained — is recorded on the Promotion Review screen, where this figure is shown as the basis for it.
                        </p>

                        <template x-if="gradeError">
                            <div class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="gradeError"></div>
                        </template>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="gradeOpen = false" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="saveGrades()" :disabled="busy || gradeFormInvalid"
                                class="h-9.5 rounded-lg border-none px-4 text-[12.5px] font-semibold text-white cursor-pointer"
                                :class="gradeFormInvalid ? 'bg-slate-200 text-slate-400' : 'bg-[#0d4c8f]'">Save result</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- ================= GRADE IMPORT ================= --}}
        <template x-if="importOpen">
            <div class="fixed inset-0 z-80 flex items-center justify-center p-4">
                <div @click="importOpen = false" class="absolute inset-0 bg-slate-900/45"></div>
                <div class="nsb relative max-h-[90vh] w-full max-w-150 overflow-y-auto rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <iconify-icon icon="solar:import-bold" width="19" class="flex-none text-[#0d4c8f]"></iconify-icon>
                        <div class="min-w-0 flex-1">
                            <div class="text-[14px] font-semibold text-slate-900 dark:text-slate-100">Import term results</div>
                            <div class="text-[11px] text-slate-400">
                                <span x-text="activeSection ? activeSection.name : ''"></span> · <span x-text="cycleLabel"></span>
                            </div>
                        </div>
                        <button @click="importOpen = false" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-transparent text-slate-400 cursor-pointer">
                            <iconify-icon icon="solar:close-circle-linear" width="18"></iconify-icon>
                        </button>
                    </div>

                    <div class="flex flex-col gap-4 p-5">
                        {{-- Step 1 — the sheet, already carrying this class. --}}
                        <div class="rounded-[10px] border border-slate-200 px-4 py-3.5 dark:border-slate-800">
                            <div class="mb-1 text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">1 · Download the sheet</div>
                            <p class="mb-3 text-[11.5px] leading-relaxed text-slate-500">
                                It comes pre-filled with this class's learners and the term for <span x-text="cycleLabel.toLowerCase()"></span> — fill in the <strong>General Average</strong> and any remarks, and nothing else. Do not change the LRN column; it is what each row is matched on.
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <button @click="downloadTemplate('xlsx')" class="flex items-center gap-2 rounded-lg border border-[#0d4c8f] bg-white px-3 py-1.75 text-[12px] font-semibold text-[#0d4c8f] cursor-pointer dark:bg-slate-800">
                                    <iconify-icon icon="solar:file-download-bold" width="14"></iconify-icon> Excel (.xlsx)
                                </button>
                                <button @click="downloadTemplate('csv')" class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.75 text-[12px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">
                                    <iconify-icon icon="solar:file-text-bold" width="14"></iconify-icon> CSV
                                </button>
                            </div>
                        </div>

                        {{-- Step 2 — upload. Reading it writes nothing. --}}
                        <div class="rounded-[10px] border border-slate-200 px-4 py-3.5 dark:border-slate-800">
                            <div class="mb-1 text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">2 · Upload the filled-in sheet</div>
                            <p class="mb-3 text-[11.5px] leading-relaxed text-slate-500">Nothing is saved yet — this only reads the file and reports what would happen.</p>

                            <label class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed border-slate-300 bg-[#f8fafc] px-4 py-4 text-[12px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-800">
                                <iconify-icon icon="solar:cloud-upload-bold" width="16"></iconify-icon>
                                <span x-text="importBusy ? 'Reading…' : (importName || 'Choose an .xlsx or .csv file')"></span>
                                <input type="file" accept=".xlsx,.xls,.csv" class="hidden" @change="chooseSheet($event)">
                            </label>
                        </div>

                        <template x-if="importError">
                            <div class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] leading-relaxed text-[#b91c1c]" x-text="importError"></div>
                        </template>

                        {{-- Step 3 — what the file says. --}}
                        <template x-if="importPreview">
                            <div class="rounded-[10px] border border-slate-200 dark:border-slate-800">
                                <div class="border-b border-slate-100 px-4 py-2.5 text-[12.5px] font-semibold text-slate-700 dark:border-slate-800 dark:text-slate-300">3 · Review</div>

                                <div class="grid grid-cols-2 gap-px bg-slate-100 dark:bg-slate-800">
                                    <div class="bg-white px-4 py-3 dark:bg-slate-900">
                                        <div class="text-[18px] font-bold text-[#15803d] tabular-nums" x-text="importPreview.valid"></div>
                                        <div class="text-[10.5px] uppercase tracking-wide text-slate-400">Ready to import</div>
                                    </div>
                                    <div class="bg-white px-4 py-3 dark:bg-slate-900">
                                        <div class="text-[18px] font-bold tabular-nums" :class="importPreview.invalid ? 'text-[#b91c1c]' : 'text-slate-300'" x-text="importPreview.invalid"></div>
                                        <div class="text-[10.5px] uppercase tracking-wide text-slate-400">Need correction</div>
                                    </div>
                                </div>

                                {{-- A row whose Term column names another cycle
                                     is very likely the wrong download. Reported
                                     rather than obeyed — the import files the
                                     cycle chosen on screen. --}}
                                <template x-if="importPreview.rows.some(r => r.notes && r.notes.length)">
                                    <div class="border-t border-slate-100 px-4 py-2.5 text-[11.5px] leading-relaxed text-[#b45309] dark:border-slate-800">
                                        <strong>Check the term:</strong>
                                        <span x-text="importPreview.rows.filter(r => r.notes && r.notes.length)[0].notes[0]"></span>
                                    </div>
                                </template>

                                <template x-if="importPreview.invalid">
                                    <div class="nsb max-h-45 overflow-y-auto border-t border-slate-100 dark:border-slate-800">
                                        <template x-for="row in importPreview.rows.filter(r => !r.valid)" :key="row.line">
                                            <div class="border-b border-slate-50 px-4 py-2 last:border-b-0 dark:border-slate-800">
                                                <div class="text-[11.5px] font-medium text-slate-700 dark:text-slate-300">
                                                    Row <span x-text="row.line"></span><span x-show="row.name" x-text="' · ' + row.name"></span>
                                                </div>
                                                <template x-for="issue in row.issues" :key="issue">
                                                    <div class="text-[10.5px] text-[#b91c1c]" x-text="issue"></div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <span class="text-[10.5px] text-slate-400">The file is read again when you import, so nothing that changed in the meantime is missed.</span>
                        <div class="flex gap-2">
                            <button @click="importOpen = false" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                            <button @click="commitImport()" :disabled="importBusy || !importPreview || !importPreview.valid"
                                    class="h-9.5 rounded-lg border-none px-4 text-[12.5px] font-semibold text-white cursor-pointer"
                                    :class="!importPreview || !importPreview.valid ? 'bg-slate-200 text-slate-400' : 'bg-[#0d4c8f]'"
                                    x-text="importPreview && importPreview.valid ? 'Import ' + importPreview.valid + ' result(s)' : 'Import'"></button>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        {{-- ================= PROMOTION REVIEW MODAL ================= --}}
        <template x-if="eosyOpen && eosyLearner">
            <div class="fixed inset-0 z-80 flex items-center justify-center p-4">
                <div @click="eosyOpen = false" class="absolute inset-0 bg-slate-900/45"></div>
                <div class="nsb relative max-h-[90vh] w-full max-w-145 overflow-y-auto rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <iconify-icon icon="solar:diploma-verified-bold" width="19" class="flex-none text-[#0d4c8f]"></iconify-icon>
                        <div class="min-w-0 flex-1">
                            <div class="text-[14px] font-semibold text-slate-900 dark:text-slate-100" x-text="eosyLearner.name"></div>
                            <div class="text-[11px] text-slate-400">
                                Promotion review · <span x-text="cycleLabel"></span>
                            </div>
                        </div>
                        <button @click="eosyOpen = false" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-transparent text-slate-400 cursor-pointer">
                            <iconify-icon icon="solar:close-circle-linear" width="18"></iconify-icon>
                        </button>
                    </div>

                    <div class="flex flex-col gap-4 p-5">
                        <template x-if="eosyLearner.temporary">
                            <div class="rounded-[9px] border border-[#fde68a] bg-[#fffbeb] px-3.5 py-2.75 text-[11.5px] leading-relaxed text-[#92400e]">
                                This learner has an outstanding enrollment requirement. <strong>Encode their result as normal</strong> — this is a document matter for the Registrar and does not affect their academic record.
                            </div>
                        </template>

                        {{-- The basis for the decision, shown alongside it. The
                             average is editable here as well as on Academic
                             Results — both write the same column, and an adviser
                             correcting a figure mid-review should not have to
                             leave the screen to do it. --}}
                        <div class="rounded-[10px] border border-slate-200 dark:border-slate-800">
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-4 py-2.5 dark:border-slate-800">
                                <span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Academic basis</span>
                                <span class="text-[11px] text-slate-400" x-text="cycleLabel"></span>
                            </div>
                            <div class="flex flex-wrap items-end gap-4 px-4 py-3.5">
                                <div class="min-w-32">
                                    <label class="mb-1 block text-[10.5px] uppercase tracking-wide text-slate-400">General average</label>
                                    <input x-model="form.general_average" type="number" step="0.01"
                                           :min="options.grading.min_average" :max="options.grading.max_average"
                                           placeholder="—"
                                           class="h-10 w-28 rounded-lg border px-2.5 text-center text-[16px] font-bold tabular-nums outline-none dark:bg-slate-800 dark:text-slate-200"
                                           :class="eosyAverageInvalid ? 'border-[#fca5a5] text-[#b91c1c]' : 'border-slate-200 text-slate-800 dark:border-slate-700'">
                                </div>
                                <div class="min-w-40 flex-1">
                                    <div class="text-[10.5px] uppercase tracking-wide text-slate-400">Recommendation</div>
                                    <div class="mt-1 text-[13px] font-semibold"
                                         :class="eosySuggested === 'conditionally_promoted' ? 'text-[#b45309]' : 'text-[#15803d]'"
                                         x-text="eosySuggestedLabel || 'Enter the average to see a recommendation'"></div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Action taken</label>
                            <select x-model="form.eosy_result" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <option value="">Select…</option>
                                <template x-for="o in resultOptions" :key="o.key">
                                    <option :value="o.key" x-text="o.label"></option>
                                </template>
                            </select>
                            <p class="mt-1 text-[10.5px] text-slate-400">Pre-filled with what the average indicates. You may record a different outcome — remediation and attendance are yours to weigh, not the system's.</p>
                        </div>

                        {{-- The learning areas needing intervention. Typed, not
                             derived: with no per-subject layer the system cannot
                             read these off failing marks, and a deficient result
                             that names nothing tells the next school nothing. --}}
                        <template x-if="needsBackSubjects">
                            <div>
                                <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Learning area(s) needing intervention (required)</label>
                                <input x-model="form.back_subjects" placeholder="e.g. Mathematics, Science"
                                       class="h-10 w-full min-w-0 rounded-lg border px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                       :class="!form.back_subjects.trim() ? 'border-[#fca5a5]' : 'border-slate-200'">
                                <p class="mt-1 text-[10.5px] text-slate-400">Names what the learner has to make up. Carried onto the permanent record and read by the receiving school.</p>
                            </div>
                        </template>

                        {{-- A departure is allowed and has to be said out loud.
                             Only fires when the choice contradicts whether the
                             learner passed — Completer and Promoted at an exit
                             grade are both true and neither is questioned. --}}
                        <template x-if="eosyDeparts">
                            <div class="flex items-start gap-2.5 rounded-[9px] border border-[#fde68a] bg-[#fffbeb] px-3.5 py-2.75">
                                <iconify-icon icon="solar:shield-warning-bold" width="15" class="mt-0.25 flex-none text-[#d97706]"></iconify-icon>
                                <span class="text-[11.5px] leading-relaxed text-[#92400e]">
                                    This differs from what the average indicates. Explain it in the remarks below — the record must not contradict the figure silently.
                                </span>
                            </div>
                        </template>

                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Academic honor (recommendation)</label>
                            <select x-model="form.honors" :disabled="!honorsOpen" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] outline-none disabled:bg-slate-50 disabled:text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <option value="">None</option>
                                <template x-for="h in options.honors" :key="h.key">
                                    <option :value="h.key" x-text="h.label + ' (' + h.min.toFixed(2) + '+)'"></option>
                                </template>
                            </select>
                            <p class="mt-1 text-[10.5px] text-slate-400" x-text="honorsOpen
                                ? 'Checked against the school\'s criteria when you submit. A near miss is referred for review rather than refused — the Registrar confirms the final award.'
                                : 'Honors are only open to a promoted learner under the school\'s criteria.'"></p>
                        </div>

                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300"
                                   x-text="eosyDeparts ? 'Adviser remarks (required)' : 'Adviser remarks (optional)'"></label>
                            <textarea x-model="form.remarks" rows="2" placeholder="Conduct, attendance or endorsement notes" class="w-full min-w-0 rounded-lg border px-3 py-2 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"
                                      :class="eosyDeparts && !form.remarks.trim() ? 'border-[#fca5a5]' : 'border-slate-200'"></textarea>
                        </div>

                        <p class="rounded-[9px] bg-[#f8fafc] px-3.5 py-2.75 text-[10.5px] leading-relaxed text-slate-500 dark:bg-slate-800">
                            The general average is the figure your subject teachers reported for this cycle; it can also be recorded under <strong>Academic Results</strong>. Submitting sends this to the Registrar; the family sees nothing until it is approved and published.
                        </p>

                        <template x-if="formError">
                            <div class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="formError"></div>
                        </template>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="eosyOpen = false" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="saveEosy(false)" :disabled="busy" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-[#0d4c8f] cursor-pointer dark:bg-slate-800">Save draft</button>
                        <button @click="saveEosy(true)" :disabled="busy" class="h-9.5 rounded-lg border-none bg-[#0d4c8f] px-4 text-[12.5px] font-semibold text-white cursor-pointer">Submit for review</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- ================= SIGHTING MODAL ================= --}}
        <template x-if="verifyOpen && verifyLearner">
            <div class="fixed inset-0 z-80 flex items-center justify-center p-4">
                <div @click="verifyOpen = false" class="absolute inset-0 bg-slate-900/45"></div>
                <div class="nsb relative max-h-[90vh] w-full max-w-125 overflow-y-auto rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <iconify-icon icon="solar:document-add-bold" width="19" class="flex-none text-[#0d4c8f]"></iconify-icon>
                        <div class="min-w-0 flex-1">
                            <div class="text-[14px] font-semibold text-slate-900 dark:text-slate-100">Record Form 138 / SF9 sighting</div>
                            <div class="text-[11px] text-slate-400" x-text="verifyLearner.name"></div>
                        </div>
                        <button @click="verifyOpen = false" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-transparent text-slate-400 cursor-pointer">
                            <iconify-icon icon="solar:close-circle-linear" width="18"></iconify-icon>
                        </button>
                    </div>

                    <div class="flex flex-col gap-4 p-5">
                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">What was presented</label>
                            <select x-model="verifyKind" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <template x-for="k in options.presented_kinds" :key="k.key">
                                    <option :value="k.key" x-text="k.label"></option>
                                </template>
                            </select>
                        </div>

                        <template x-if="verifyKind === 'original'">
                            <div class="flex flex-col gap-2">
                                <p class="text-[11.5px] text-slate-500">Confirm the following on the physical document.</p>
                                <template x-for="c in [
                                    ['original', 'Document is an ORIGINAL copy'],
                                    ['signed', 'Signed by the previous Principal or Registrar'],
                                    ['eligible', 'Carries the \'Eligible for Transfer\' sign-off at the back'],
                                ]" :key="c[0]">
                                    <button @click="verifyChecks[c[0]] = !verifyChecks[c[0]]" class="flex items-center gap-2.5 rounded-[9px] border px-3.5 py-2.75 text-left cursor-pointer"
                                            :class="verifyChecks[c[0]] ? 'border-[#bbf7d0] bg-[#f0fdf4]' : 'border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800'">
                                        <iconify-icon :icon="verifyChecks[c[0]] ? 'solar:check-circle-bold' : 'solar:record-linear'" width="16" class="flex-none" :style="'color:' + (verifyChecks[c[0]] ? '#16a34a' : '#cbd5e1')"></iconify-icon>
                                        <span class="text-[12px] text-slate-700 dark:text-slate-200" x-text="c[1]"></span>
                                    </button>
                                </template>
                            </div>
                        </template>

                        <div>
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Note (optional)</label>
                            <input x-model="verifyNote" placeholder="e.g. Missing 4th quarter signature" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        </div>

                        <p class="rounded-[9px] bg-[#f8fafc] px-3.5 py-2.75 text-[10.5px] leading-relaxed text-slate-500 dark:bg-slate-800">
                            This records what you saw. The Registrar verifies the document and decides the enrollment status — recording a sighting does not change it.
                        </p>

                        <template x-if="verifyError">
                            <div class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="verifyError"></div>
                        </template>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="verifyOpen = false" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="submitVerify()" :disabled="!verifyReady || busy" :class="verifyReady ? 'bg-[#0d4c8f] text-white cursor-pointer' : 'bg-slate-100 text-slate-300 cursor-not-allowed'" class="h-9.5 rounded-lg border-none px-4 text-[12.5px] font-semibold">Record sighting</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- ================= REVERT SIGN-OFF MODAL ================= --}}
        <template x-if="revertOpen">
            <div class="fixed inset-0 z-80 flex items-center justify-center p-4">
                <div @click="revertOpen = false" class="absolute inset-0 bg-slate-900/45"></div>
                <div class="relative w-full max-w-115 rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <iconify-icon icon="solar:danger-triangle-bold" width="19" class="flex-none text-[#dc2626]"></iconify-icon>
                        <div class="text-[14px] font-semibold text-slate-900 dark:text-slate-100">Revert your sign-off</div>
                    </div>
                    <div class="flex flex-col gap-3 p-5">
                        <p class="text-[11.5px] leading-relaxed text-slate-500">
                            Something may already have relied on this clearance — a document released, a withdrawal advanced. Say why you are withdrawing it.
                        </p>
                        <textarea x-model="revertReason" rows="3" placeholder="Reason for reverting the sign-off" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                        <template x-if="revertError">
                            <div class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="revertError"></div>
                        </template>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="revertOpen = false" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 cursor-pointer dark:bg-slate-800 dark:text-slate-300">Cancel</button>
                        <button @click="submitRevert()" :disabled="busy" class="h-9.5 rounded-lg border-none bg-[#dc2626] px-4 text-[12.5px] font-semibold text-white cursor-pointer">Revert sign-off</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- TOAST --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 z-[500] -translate-x-1/2 rounded-[10px] px-4.5 py-3 text-[12.5px] font-medium text-white shadow-lg"
             :class="toastError ? 'bg-[#b91c1c]' : 'bg-slate-800'" x-text="toast"></div>
    </div>
</x-layout>
