@php
// Applications still on the Registrar's desk — drives the sidebar badge and
// the dashboard's "needs attention" framing.
$openApplications = collect($applicationsRaw)
    ->whereIn('review_status', ['pending_review', 'for_resubmission'])
    ->count();

/*
 * Sidebar badges.
 *
 * `count` is a number the controller already had at page load. `expr` is an
 * Alpine expression, for the tabs whose data is fetched on first open (see the
 * note on RegistrarPortalController) — those badges are absent until the tab
 * has been visited, which is honest: the page genuinely does not know the
 * figure yet, and printing a 0 would claim it does.
 */
$navGroups = [
    ['title' => 'Main Operations', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:chart-square-bold', 'label' => 'Dashboard', 'count' => count($alertsRaw) ?: null],
        ['tab' => 'review', 'icon' => 'solar:document-add-bold', 'label' => 'Admission Review', 'count' => $openApplications ?: null],
        ['tab' => 'enrollment', 'icon' => 'solar:transfer-horizontal-bold', 'label' => 'Enrollment Status', 'expr' => 'enrRows.length'],
        ['tab' => 'sectioning', 'icon' => 'solar:widget-4-bold', 'label' => 'Sectioning', 'expr' => 'unassignedData.length'],
        ['tab' => 'records', 'icon' => 'solar:folder-with-files-bold', 'label' => 'Student Records', 'count' => $recordsRaw['total'] ?: null],
    ]],
    ['title' => 'Records & Periodic', 'items' => [
        ['tab' => 'requests', 'icon' => 'solar:printer-bold', 'label' => 'Document Requests', 'expr' => 'docQueue.count'],
        ['tab' => 'clearance', 'icon' => 'solar:clipboard-check-bold', 'label' => 'Clearance Sign-Off', 'expr' => 'clearanceData.stats.on_hold'],
        ['tab' => 'eosy', 'icon' => 'solar:restart-square-bold', 'label' => 'Year-End & Rollover', 'expr' => 'ye.stats.ready_to_enrol'],
    ]],
    ['title' => 'System', 'items' => [
        ['tab' => 'announcements', 'icon' => 'solar:notification-unread-lines-bold', 'label' => 'Announcements', 'count' => 2],
        ['tab' => 'settings', 'icon' => 'solar:settings-bold', 'label' => 'Settings', 'count' => null],
    ]],
];

// The header's school-year menu reads $settingsRaw now — the fixture list of
// four hardcoded years is gone with it.

/*
 | The account menu. `go` is the Alpine expression each item runs — the first
 | two used to carry none at all and rendered as buttons that did nothing when
 | clicked, which is worse than not offering them: a menu item is a promise
 | that something is there. Settings tab 4 is Notifications and tab 5 is My
 | Profile, which is where each of these actually lives.
*/
$userMenu = [
    ['icon' => 'solar:user-circle-linear', 'label' => 'My Account', 'fg' => '#334155', 'go' => "activeTab = 'settings'; setTab = 5; userMenuOpen = false"],
    ['icon' => 'solar:bell-linear', 'label' => 'Notification Settings', 'fg' => '#334155', 'go' => "activeTab = 'settings'; setTab = 4; userMenuOpen = false"],
    ['icon' => 'solar:logout-2-linear', 'label' => 'Sign out', 'fg' => '#dc2626', 'go' => null],
];

// DASHBOARD — live, from RegistrarPortalController. The statistic cards, the
// review queue, "Needs Attention" and the two status breakdowns all read the
// same admission pipeline, so no two of them can disagree.
$stats = $statsRaw;
$alerts = $alertsRaw;

// The five oldest items still waiting on the Registrar.
$dashQueue = collect($applicationsRaw)
    ->whereIn('review_status', ['pending_review', 'for_resubmission'])
    ->sortByDesc('age_days')
    ->take(5)
    ->values()
    ->all();

$quickActions = [
    ['icon' => 'solar:printer-bold', 'label' => 'Print SF1 (School Register)', 'fg' => '#16a34a', 'border' => '#86efac'],
    ['icon' => 'solar:user-check-bold', 'label' => 'Balik-Aral Lookup', 'fg' => '#9333ea', 'border' => '#d8b4fe'],
    ['icon' => 'solar:documents-bold', 'label' => 'SF10 Request Tracker', 'fg' => '#ea580c', 'border' => '#fdba74'],
];

$statusOverview = $statusOverviewRaw;
$statusSlices = $statusOverview['slices'];

// The bar chart is the same pipeline as the donut beside it, drawn the other
// way round — deriving it from one source keeps the two cards from contradicting
// each other on the same screen.
$bars = collect($statusSlices)->map(fn ($slice) => [
    'label' => $slice['label'],
    'value' => $slice['value'],
    'pct' => rtrim($slice['pct'], '%'),
    'color' => $slice['color'],
])->all();

$genderByLevel = $genderByLevelRaw ?? [];
$genderTotals = collect($genderByLevel)->reduce(function (array $carry, array $row): array {
    $carry['male'] += (int) ($row['male'] ?? 0);
    $carry['female'] += (int) ($row['female'] ?? 0);

    return $carry;
}, ['male' => 0, 'female' => 0]);
$genderTotal = $genderTotals['male'] + $genderTotals['female'];
$genderMalePct = $genderTotal > 0 ? round(($genderTotals['male'] / $genderTotal) * 100) : 0;
$genderFemalePct = $genderTotal > 0 ? round(($genderTotals['female'] / $genderTotal) * 100) : 0;
$genderRingCircumference = 2 * pi() * 46;
$genderRingMaleDash = $genderTotal > 0 ? ($genderRingCircumference * ($genderMalePct / 100)) : 0;
$genderRingFemaleDash = $genderTotal > 0 ? ($genderRingCircumference * ($genderFemalePct / 100)) : 0;

$weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
// The Registrar's own full month-grid calendar widget on the Dashboard reads
// its legend from the real six-category taxonomy (App\Models\SchoolCalendarDate::TYPE_FILLS)
// rather than a fixture — see "syncCalendar" and the dashCal* getters below.

// ADMISSION REVIEW — live queue from RegistrarPortalController.
$reviewFilters = $queueFiltersRaw;
$gradeOptions = $gradeFiltersRaw;
$applicants = $applicationsRaw;

// Only shortcuts that are actually bound — a cheat sheet that lists keys which
// do nothing is worse than a short one.
$cheatRows = [
    ['what' => 'Next / previous application', 'key' => 'J  /  K'],
    ['what' => 'Verify all digital documents', 'key' => 'A'],
    ['what' => 'Close the open panel or modal', 'key' => 'Esc'],
    ['what' => 'Show this cheat sheet', 'key' => '?'],
];


// SECTIONING
// Sectioning fixtures now come from SectioningPresenter via $sectioningRaw.
// Section Transfer Requests are real too — $transfersRaw from
// TransferReviewController::queuePayload(), tracked client-side as
// `transferQueue`/`trCount`. There is no separate fixture here any more; the
// mockup array this file used to seed a second, non-persisting "Transfer
// Requests" tab from was removed once that tab was rewired to the real queue.

// The class roster now comes from ClassRosterPresenter through the shared
// /registrar/sectioning/sections/{section}/roster endpoint.

// student profile (rec) — representative record: Kyla Marie D. Santos, LRN 136271090845
// The student record drawer is fed by StudentRecordsPresenter::record()
// through /registrar/records/students/{student}.

$impSteps = ['Mode & template', 'Upload', 'Preview & validate', 'Committed'];
// Everything else the import wizard needs is real, and comes from
// LearnerImportPresenter via $importOptionsRaw — the modes, the two DepEd
// templates, the sections a learner can be placed into, and the validated
// result of whatever file was uploaded.
// Withdrawal is now a real Student Status the Registrar sets on the record
// drawer, so the mockup withdrawal wizard and its fixtures are gone.

// ENROLLMENT STATUS — counters and the Pending Document Fulfillment queue now
// come from EnrollmentStatusPresenter via $enrollmentRaw.

// CLEARANCE SIGN-OFF is real now — its department tally, matrix and filters all
// come from RegistrarClearancePresenter via $clearanceRaw. Only the state-filter
// chip labels stay here, because they are chrome rather than data.
//
// Fixtures for the screens this task did not touch — Year-End & Rollover and
// Settings are still mockups.
$clearanceStateFilters = ['All', 'Cleared', 'Pending', 'On Hold'];
$reqTabs = ['Learner requests', 'Outbound — we are requesting', 'Inbound — requested from us'];
// Document Requests is real now — its three queues come from the
// controller ($docRequestsRaw / $recordTransfersRaw), not from fixtures.
// SETTINGS is real — SettingsPresenter via $settingsRaw, fetched when the tab
// is first opened. The old fixtures ($periods, $requirements, $notifSettings,
// $account, $accountFields) are gone with the mockup they fed.
//
// Note what is NOT coming back, and why: fee and surcharge rules tied to the
// enrollment windows (Accounting owns money and reads the dates like anyone
// else), a financial tolerance for re-enrollment (MMSC has approved no such
// policy), and a global "block enrollment on a missing SF10" switch (that is a
// per-learner record question, not a school-wide mode). Settings defines rules;
// the modules that own each consequence decide what to do about them.
$setTabs = ['School Year & Terms', 'Onsite Scheduling', 'Enrollment Periods', 'Requirements', 'Notifications', 'My Profile'];
// YEAR-END & ROLLOVER is real — YearEndPresenter via $yearEndRaw. The old
// fixtures ($gates, $eosyTabs, $eosySections, $blockers, $approvalQueue,
// $strategyOptions, $sectionMapping, $rolloverRows, $remedialRows, $tracker,
// $followup, $reviewRows) are gone with the mockup they fed. Note what is NOT
// coming back: the Close-Out subject-clearance gate measured something MMSC
// has no Subject Teacher role to produce.

// ANNOUNCEMENTS & SCHOOL CALENDAR are real now — Registrar\{AnnouncementController,
// SchoolCalendarController} via the lazily-fetched 'announcements' tab source.
// The fixtures that used to live here ($annCats, $annChannels, $annFilters,
// $annRows, $calMonths, $calEvents) are gone with the mockup they fed; the
// category, audience and calendar-type option lists now come from the server
// payload itself (Announcement::categories()/AUDIENCES,
// SchoolCalendarDate::TYPE_LABELS/BANDS), the same "the config-shaped parts of
// a blank() skeleton cost no query" rule every other lazily-fetched tab follows.
@endphp

<x-layout title="Registrar Portal — myMMSC" body-class="font-poppins">
    <x-slot:head>
        <style>
            .dark #registrar-portal {
                color-scheme: dark;
            }

            .dark #registrar-portal [class~="bg-white"] {
                background-color: #0f172a !important;
            }

            .dark #registrar-portal [class~="bg-[#f8fafc]"],
            .dark #registrar-portal [class~="bg-[#f8fbff]"],
            .dark #registrar-portal [class~="bg-[#f7f9fb]"],
            .dark #registrar-portal [class~="bg-[#eaf3fb]"],
            .dark #registrar-portal [class~="bg-slate-50"],
            .dark #registrar-portal [class~="bg-slate-100"] {
                background-color: #1e293b !important;
            }

            .dark #registrar-portal [class~="bg-[#eff6ff]"],
            .dark #registrar-portal [class~="bg-[#dbeafe]"],
            .dark #registrar-portal [class~="bg-slate-200"] {
                background-color: #1e293b !important;
            }

            .dark #registrar-portal [class~="bg-[#f0fdf4]"] {
                background-color: #052e2b !important;
            }

            .dark #registrar-portal [class~="bg-[#fffbeb]"] {
                background-color: #422006 !important;
            }

            .dark #registrar-portal [class~="text-[#0d4c8f]"],
            .dark #registrar-portal [class~="text-[#0D4C8F]"],
            .dark #registrar-portal [class~="text-[#1e3a5f]"],
            .dark #registrar-portal [class~="text-[#0c4683]"],
            .dark #registrar-portal [class~="text-[#0d4a8c]"],
            .dark #registrar-portal [class~="text-[#1d4b7a]"],
            .dark #registrar-portal [class~="text-[#1d4ed8]"],
            .dark #registrar-portal [class~="text-[#1e40af]"],
            .dark #registrar-portal [class~="text-[#2563eb]"],
            .dark #registrar-portal [class~="text-blue-600"],
            .dark #registrar-portal [class~="text-blue-700"],
            .dark #registrar-portal [class~="text-blue-800"],
            .dark #registrar-portal [class~="text-blue-900"],
            .dark #registrar-portal [style*="color:#0d4c8f"],
            .dark #registrar-portal [style*="color: #0d4c8f"],
            .dark #registrar-portal [style*="color:#1d4ed8"],
            .dark #registrar-portal [style*="color: #1d4ed8"],
            .dark #registrar-portal [style*="color:#2563eb"],
            .dark #registrar-portal [style*="color: #2563eb"],
            .dark #registrar-portal [style*="color: rgb(13, 76, 143)"],
            .dark #registrar-portal [style*="color: rgb(29, 78, 216)"],
            .dark #registrar-portal [style*="color: rgb(37, 99, 235)"] {
                color: #55afe1 !important;
            }

            .dark #registrar-portal [class~="text-slate-900"] {
                color: #f1f5f9 !important;
            }

            .dark #registrar-portal [class~="text-slate-800"],
            .dark #registrar-portal [class~="text-slate-700"],
            .dark #registrar-portal [class~="text-slate-600"] {
                color: #cbd5e1 !important;
            }

            .dark #registrar-portal [class~="text-slate-500"] {
                color: #94a3b8 !important;
            }

            .dark #registrar-portal [class~="border-slate-100"],
            .dark #registrar-portal [class~="border-slate-200"],
            .dark #registrar-portal [class~="border-slate-300"] {
                border-color: #334155 !important;
            }

            .dark #registrar-portal [class~="border-[#dbeafe]"],
            .dark #registrar-portal [class~="border-[#bfdbfe]"],
            .dark #registrar-portal [class~="border-[#0d4a8c]"] {
                border-color: #334155 !important;
            }

            .dark #registrar-portal [class~="border-[#bbf7d0]"] {
                border-color: #166534 !important;
            }

            .dark #registrar-portal [class~="border-[#fde68a]"] {
                border-color: #92400e !important;
            }

            .dark #registrar-portal [class~="bg-[#f0fdf4]"] [class~="text-[#16a34a]"],
            .dark #registrar-portal [class~="bg-[#f0fdf4]"] [class~="text-[#15803d]"],
            .dark #registrar-portal [class~="bg-[#f0fdf4]"][class~="text-[#16a34a]"],
            .dark #registrar-portal [class~="bg-[#f0fdf4]"][class~="text-[#15803d]"] {
                color: #86efac !important;
            }

            .dark #registrar-portal [class~="bg-[#fffbeb]"] [class~="text-[#78350f]"],
            .dark #registrar-portal [class~="bg-[#fffbeb]"] [class~="text-[#92400e]"],
            .dark #registrar-portal [class~="bg-[#fffbeb]"] [class~="text-[#a16207]"],
            .dark #registrar-portal [class~="bg-[#fffbeb]"][class~="text-[#78350f]"],
            .dark #registrar-portal [class~="bg-[#fffbeb]"][class~="text-[#92400e]"],
            .dark #registrar-portal [class~="bg-[#fffbeb]"][class~="text-[#a16207]"] {
                color: #fcd34d !important;
            }

            #registrar-portal .queue-filter-scroll {
                scrollbar-width: none;
                -ms-overflow-style: none;
                scroll-snap-type: x mandatory;
            }

            #registrar-portal .queue-filter-scroll::-webkit-scrollbar {
                display: none;
            }

            .dark #registrar-portal .queue-filter-fade-left {
                background: linear-gradient(to right, #0f172a, transparent);
            }

            .dark #registrar-portal .queue-filter-fade-right {
                background: linear-gradient(to left, #0f172a, transparent);
            }

            #registrar-portal .registrar-review-main {
                min-height: 0;
                padding: 0 !important;
                overflow: hidden !important;
            }

            #registrar-portal .admission-review-grid {
                display: grid;
                grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
                gap: 24px;
                align-items: stretch;
                padding: 24px;
                height: calc(100vh - 64px);
                box-sizing: border-box;
            }

            #registrar-portal .admission-review-card {
                display: flex;
                flex-direction: column;
                min-width: 0;
                min-height: 0;
                height: 100%;
                overflow: hidden;
                border-radius: 16px;
                border: 1px solid #e5e9f0;
                background: #fff;
                box-shadow: 0 1px 2px rgba(0, 0, 0, .04);
            }

            #registrar-portal .admission-review-detail-header {
                height: 200px;
                min-height: 200px;
                box-sizing: border-box;
                overflow-y: auto;
            }

            #registrar-portal .admission-review-detail-scroll {
                min-width: 0;
                min-height: 0;
                flex: 1 1 auto;
                overflow-y: auto;
            }

            .dark #registrar-portal .admission-review-card {
                border-color: #1e293b;
                background: #0f172a;
            }

            @media (max-width: 1023px) {
                #registrar-portal .admission-review-grid {
                    grid-template-columns: minmax(0, 1fr) !important;
                    height: auto;
                    min-height: calc(100vh - 64px);
                }

                #registrar-portal .admission-review-card {
                    height: calc(100vh - 64px - 48px);
                }

                #registrar-portal .registrar-review-main {
                    overflow-y: auto !important;
                }
            }
        </style>
    </x-slot:head>

    <div
        data-portal-theme
        id="registrar-portal"
        x-data="{
            collapsed: true, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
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
            activeTab: 'dashboard',
            syMenuOpen: false,
            notifMenuOpen: false,
            notifItems: [],
            notificationLoading: false,
            notificationRefreshPending: false,
            notificationBusy: false,
            notificationError: false,
            notificationRefreshTimer: null,
            notificationVisibilityHandler: null,
            get unreadNotifCount() { return this.notifItems.filter(n => n.unread).length; },
            applyNotificationPayload(data) {
                this.notifItems = Array.isArray(data.notifications) ? data.notifications : [];
                this.notificationError = false;
            },
            async syncNotifications() {
                if (this.notificationLoading) {
                    this.notificationRefreshPending = true;
                    return false;
                }
                this.notificationLoading = true;
                try {
                    const res = await fetch('{{ route('registrar.notifications.index') }}', {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) throw new Error('Notification feed request failed.');
                    this.applyNotificationPayload(await res.json());
                    return true;
                } catch (e) {
                    this.notificationError = true;
                    return false;
                } finally {
                    this.notificationLoading = false;
                    if (this.notificationRefreshPending && !document.hidden) {
                        this.notificationRefreshPending = false;
                        queueMicrotask(() => this.syncNotifications());
                    }
                }
            },
            async markNotifRead(item) {
                if (!item || !item.unread) return true;
                if (this.notificationBusy) return false;
                this.notificationBusy = true;
                try {
                    const res = await fetch('{{ route('registrar.notifications.read') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ notification_key: item.id }),
                    });
                    if (!res.ok) throw new Error('Could not save notification read state.');
                    this.applyNotificationPayload(await res.json());
                    return true;
                } catch (e) {
                    this.flash('Could not save that notification as read.');
                    return false;
                } finally {
                    this.notificationBusy = false;
                }
            },
            async markAllNotifsRead() {
                if (!this.unreadNotifCount || this.notificationBusy) return;
                this.notificationBusy = true;
                try {
                    const res = await fetch('{{ route('registrar.notifications.read-all') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json',
                        },
                    });
                    if (!res.ok) throw new Error('Could not save notification read state.');
                    this.applyNotificationPayload(await res.json());
                } catch (e) {
                    this.flash('Could not mark notifications as read.');
                } finally {
                    this.notificationBusy = false;
                }
            },
            async openNotification(item) {
                if (item.unread && !(await this.markNotifRead(item))) return;
                this.notifMenuOpen = false;
                this.activeTab = item.target || 'dashboard';
                await this.ensureTab(this.activeTab);
                if (item.target === 'requests' && item.subtab !== null) this.reqTab = item.subtab;
                if (item.target === 'records' && item.record_id) this.openRecord(item.record_id);
            },
            destroy() {
                if (this.notificationRefreshTimer) clearInterval(this.notificationRefreshTimer);
                if (this.notificationVisibilityHandler) document.removeEventListener('visibilitychange', this.notificationVisibilityHandler);
            },
            userMenuOpen: false,
            /* ============ GLOBAL SEARCH ============
             * The header box, across every record the portal holds. It finds
             * things and never changes them: a result carries which tab it
             * lives on and what to open, and picking one navigates to the real
             * screen -- the one that knows how to render and act on it.
             *
             * Debounced rather than fired per keystroke: the database is remote
             * at roughly 270ms a round trip and this asks five tables, so a
             * search on every letter would be the slowest thing in the portal.
             * The server refuses anything under two characters as well, so the
             * ceiling holds whatever the client does.
             */
            searchQuery: '',
            searchOpen: false,
            searchBusy: false,
            searchResult: null,
            searchError: false,
            searchTimer: null,
            searchSeq: 0,
            mobileSearchOpen: false,

            onSearchInput() {
                clearTimeout(this.searchTimer);
                const q = this.searchQuery.trim();
                this.searchSeq++;
                this.searchResult = null;
                this.searchError = false;

                if (q.length < 2) { this.searchOpen = false; this.searchBusy = false; return; }

                this.searchOpen = true;
                this.searchBusy = true;
                this.searchTimer = setTimeout(() => this.runSearch(), 300);
            },

            async runSearch() {
                const q = this.searchQuery.trim();
                if (q.length < 2) { this.searchResult = null; this.searchError = false; this.searchBusy = false; return; }

                // Every request carries a sequence number and only the newest
                // one is allowed to write. Without it a slow early request can
                // land after a fast later one and repaint the panel with
                // results for a query the Registrar has already typed past.
                const seq = ++this.searchSeq;
                this.searchError = false;

                try {
                    const res = await fetch('{{ route('registrar.search') }}?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) throw new Error('Search request failed.');
                    const data = await res.json();
                    if (seq !== this.searchSeq) return;
                    this.searchResult = data;
                } catch {
                    if (seq === this.searchSeq) {
                        this.searchResult = null;
                        this.searchError = true;
                    }
                } finally {
                    if (seq === this.searchSeq) this.searchBusy = false;
                }
            },

            closeSearch() { this.searchOpen = false; this.mobileSearchOpen = false; },
            clearSearch() { clearTimeout(this.searchTimer); this.searchSeq++; this.searchQuery = ''; this.searchResult = null; this.searchError = false; this.searchBusy = false; this.searchOpen = false; this.mobileSearchOpen = false; },

            /* Go to the record. The tab's own data may not have been fetched
             * yet -- ensureTab is awaited so the screen has its rows before we
             * ask it to open one. */
            async gotoResult(group, row) {
                this.closeSearch();
                const destinationTab = row.tab || group.tab;
                this.activeTab = destinationTab;
                await this.ensureTab(destinationTab);

                if (row.action === 'openRecord') { this.openRecord(row.id); return; }
                if (row.action === 'openApplicant') { this.openApplicant(row.id); return; }
                if (row.action === 'openRoster') { this.openRoster(row.id); return; }

                /* The three document queues are worked as lists and have no
                 * per-row drawer to open, so a hit lands on the right one of
                 * the three sub-tabs and names the reference. Better than
                 * silently dropping the Registrar on a list of forty rows with
                 * no idea which one they searched for. */
                if (row.action === 'openDocRequest') {
                    this.reqTab = 0;
                    this.reqQFilter = 'All';
                    this.flash('Showing Learner Requests — look for ' + row.subtitle.split(' · ')[0] + '.');
                    return;
                }

                if (row.action === 'openTransfer') {
                    const outbound = row.subtitle.includes('Outbound');
                    this.reqTab = outbound ? 1 : 2;
                    this.flash('Showing ' + (outbound ? 'Outbound' : 'Inbound') + ' — look for ' + row.subtitle.split(' · ')[0] + '.');
                }
            },


            // ============ REAL-TIME SYNC ============
            // Reverb -> Echo -> here. A broadcast never carries data, only a
            // topic name (App\Support\RealtimeSync) -- every handler below
            // re-asks the server for that slice and re-renders from the
            // response, never from the socket payload itself.
            init() {
                this.setLoadOnsite();
                this.syncNotifications();
                this.notificationRefreshTimer = setInterval(() => {
                    if (!document.hidden) this.syncNotifications();
                }, 30000);
                this.notificationVisibilityHandler = () => {
                    if (!document.hidden) this.syncNotifications();
                };
                document.addEventListener('visibilitychange', this.notificationVisibilityHandler);
                /* Only the Dashboard's own admission data is seeded into the
                 * page. Everything else is asked for here -- the Dashboard's
                 * second wave right away, each other tab the first time it is
                 * opened. See tabSources below. */
                this.ensureTab(this.activeTab);
                this.$watch('activeTab', tab => this.ensureTab(tab));

                if (!window.MMSCRealtime) return;
                const sync = window.MMSCRealtime.sync;
                window.MMSCRealtime.onSync('registrar.workspace');
                ['registrar:student-records', 'registrar:document-requests', 'registrar:record-transfers', 'registrar:sectioning']
                    .forEach(topic => sync.register(topic, () => this.syncNotifications()));
                sync.register('registrar:admission-queue', () => this.syncAdmissionQueue());
                sync.register('registrar:reactivations', () => this.syncReactivations());
                sync.register('registrar:sectioning', () => this.syncSectioning());
                sync.register('registrar:enrollment-status', () => this.syncEnrollment());
                sync.register('registrar:student-records', () => this.syncRecords());
                // The clearance matrix rides the same topic: every office that
                // signs a row already fires it, so a new office wired up later
                // refreshes this screen without remembering a second constant.
                sync.register('registrar:student-records', () => this.syncClearance());
                sync.register('registrar:corrections', () => this.syncCorrections());
                sync.register('registrar:transfers', () => this.syncTransfers());
                sync.register('registrar:report-cards', () => this.syncReportCards());
                sync.register('registrar:document-requests', () => this.syncDocRequests());
                sync.register('registrar:record-transfers', () => this.syncRecordTransfers());
            },
            async syncGet(path) {
                try {
                    const res = await fetch(path, { headers: { 'Accept': 'application/json' } });
                    return res.ok ? await res.json() : null;
                } catch (e) {
                    return null;
                }
            },
            /* Each returns true when the data actually arrived and false when
             * it did not. A background socket refresh ignores the answer; a
             * first, lazy load reads it, because an empty panel and a panel
             * that never loaded must not look the same on screen. */
            async syncAdmissionQueue() {
                const data = await this.syncGet('{{ route('registrar.sync.admission-queue') }}');
                if (!data) return false;
                this.apps = data.applicationsRaw;
                this.queueFilters = data.queueFiltersRaw;
                return true;
            },
            async syncSectioning() {
                const data = await this.syncGet('{{ route('registrar.sync.sectioning') }}');
                if (!data) return false;
                this.applySectioning(data);
                return true;
            },
            async syncEnrollment() {
                const data = await this.syncGet('{{ route('registrar.sync.enrollment-status') }}');
                if (!data) return false;
                this.enrCounts = data.counts;
                this.enrRows = data.rows;
                this.enrFilters = data.filters;
                this.enrGrades = data.grades;
                this.enrAutoDays = data.auto_reminder_days;
                return true;
            },
            async syncRecords() {
                const data = await this.syncGet('{{ route('registrar.sync.student-records') }}');
                if (!data) return false;
                this.applyRecords(data);
                return true;
            },
            async syncAnnouncements() {
                const data = await this.syncGet('{{ route('registrar.announcements.index') }}');
                if (!data) return false;
                this.annRows = data.announcements;
                this.annCatOptions = data.categories;
                this.annAudienceOptions = data.audiences;
                return true;
            },
            async syncCalendar() {
                const data = await this.syncGet('{{ route('registrar.school-calendar.index') }}');
                if (!data) return false;
                this.calRows = data.dates;
                this.calTypeOptions = data.types;
                this.calBandOptions = data.bands;
                return true;
            },
            applyRecords(data) {
                this.recordsRows = data.rows;
                this.recordsGrades = data.grades;
                this.recordsSections = data.sections;
                this.recordsEnrollmentStatuses = data.enrollment_statuses;
                this.recordsStudentStatuses = data.student_statuses;
                this.recordsEosyStatuses = data.eosy_statuses;
                this.recordsSf10Statuses = data.sf10_statuses;
            },

            /* The Dashboard's second wave in one request rather than three.
             * Same payloads the topic-scoped endpoints return -- see the note
             * on RegistrarSyncController::dashboard() for why they travel
             * together. */
            async syncDashboard() {
                const data = await this.syncGet('{{ route('registrar.sync.dashboard') }}');
                if (!data) return false;
                this.applyRecords(data.records);
                this.corrQueue = data.corrections.rows;
                this.reportCards = data.report_cards;
                this.reactivationRows = data.reactivations.rows || [];
                this.reactivationCount = data.reactivations.count || 0;
                // The roster is now on screen, so the Student Records tab has
                // nothing left to fetch when it is opened.
                this.srcLoaded['syncRecords'] = true;
                return true;
            },

            reactivationRows: [], reactivationCount: 0, reactivationQuery: '', reactivationResults: [], reactivationOpen: false, reactivationDetail: null, reactivationGrade: '', reactivationStrand: '', reactivationVoucher: '', reactivationNote: '', reactivationEmail: '', reactivationError: '',
            async syncReactivations() {
                const data = await this.syncGet('{{ route('registrar.sync.reactivations') }}');
                if (!data) return false;
                this.reactivationRows = data.rows || []; this.reactivationCount = data.count || 0; return true;
            },
            async searchReactivations() {
                const data = await this.syncGet('{{ route('registrar.reactivations.search') }}?q=' + encodeURIComponent(this.reactivationQuery));
                this.reactivationResults = data?.rows || [];
            },
            async openReactivation(id) {
                const data = await this.syncGet('{{ url('registrar/reactivations') }}/' + id);
                if (data) { this.reactivationDetail = data; this.reactivationGrade = data.request.confirmed_grade || data.request.proposed_grade || ''; this.reactivationOpen = true; this.reactivationError = ''; }
            },
            async reactivateFromRecord(id) {
                const res = await fetch('{{ url('registrar/records/students') }}/' + id + '/reactivate', {method:'POST',headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content || ''}});
                if (res.ok) { const d=await res.json(); await this.openReactivation(d.request.id); }
            },
            async decideReactivation(action) {
                if (!this.reactivationDetail) return;
                const id=this.reactivationDetail.request.id;
                const payload=action==='approve'?{confirmed_grade:this.reactivationGrade,strand:this.reactivationStrand||null,voucher_type:this.reactivationVoucher||null,grade_note:this.reactivationNote||null}:{reason:this.reactivationNote};
                const res=await fetch('{{ url('registrar/reactivations') }}/'+id+'/'+action,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content || ''},body:JSON.stringify(payload)});
                const data=await res.json(); if(!res.ok){this.reactivationError=Object.values(data.errors||{}).flat().join(' ');return;} this.reactivationError=''; await this.syncReactivations(); await this.openReactivation(id);
            },
            async confirmReactivationEnrollment() {
                const id=this.reactivationDetail.request.id;
                const res=await fetch('{{ url('registrar/reactivations') }}/'+id+'/confirm-enrollment',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content || ''},body:JSON.stringify({confirmed_email:this.reactivationEmail})});
                const data=await res.json(); if(!res.ok){this.reactivationError=Object.values(data.errors||{}).flat().join(' ');return;} this.reactivationOpen=false; await this.syncReactivations();
            },

            async syncCorrections() {
                const data = await this.syncGet('{{ route('registrar.sync.corrections') }}');
                if (!data) return false;
                this.corrQueue = data.rows;
                return true;
            },
            async syncTransfers() {
                const data = await this.syncGet('{{ route('registrar.sync.transfers') }}');
                if (!data) return false;
                this.transferQueue = data.rows;
                return true;
            },
            // Reassigned wholesale rather than merged: both endpoints return
            // exactly what index() seeds, so replacing the object is the only
            // way a background refetch and a fresh page load stay identical.
            // Note neither touches the modal/draft state beside them
            // (lrqOverrideReason, fuNote, the New-outbound fields) — those are
            // what the Registrar is actively typing.
            async syncDocRequests() {
                const data = await this.syncGet('{{ route('registrar.sync.document-requests') }}');
                if (!data) return false;
                this.docQueue = data;
                return true;
            },
            async syncReportCards() {
                const data = await this.syncGet('{{ route('registrar.sync.report-cards') }}');
                if (!data) return false;
                this.reportCards = data;
                return true;
            },
            async syncRecordTransfers() {
                const data = await this.syncGet('{{ route('registrar.sync.record-transfers') }}');
                if (!data) return false;
                this.transfers = data;
                return true;
            },

            /* ============ LAZY TABS ============
             * Only the Dashboard is seeded into the page. Every tab below is
             * fetched the first time it is opened, because the database is
             * remote and each query is a fixed ~270ms round trip whatever it
             * returns -- seeding all of them was 47 queries and about thirty
             * seconds before the Registrar saw anything at all.
             *
             * The refetch methods are the SAME ones real-time sync uses, so a
             * first open and a background refresh cannot disagree, and a tab
             * opened after a socket event does not fetch twice.
             *
             * To add a tab: give its payload a blank() skeleton in the
             * controller, a sync endpoint, one line here, and a loader in its
             * panel keyed on tabBusy.
             */
            tabSources: {
                // The Dashboard's second wave: the two status donuts, the Data
                // Correction Queue and Promotion & SF9 Review. Below the fold,
                // and ten round trips between them -- so the statistic cards
                // and the review queue paint first and these arrive behind
                // their own loaders a moment later.
                // syncCalendar also appears under 'announcements' below --
                // tracked per SOURCE rather than per tab, so whichever screen
                // is opened first loads it and the other one does not refetch
                // what is already there.
                dashboard: ['syncDashboard', 'syncCalendar'],
                records: ['syncRecords'],
                sectioning: ['syncSectioning', 'syncTransfers'],
                enrollment: ['syncEnrollment'],
                requests: ['syncDocRequests', 'syncRecordTransfers'],
                clearance: ['syncClearance'],
                settings: ['syncSettings'],
                announcements: ['syncAnnouncements', 'syncCalendar'],
            },

            // Tracked per SOURCE rather than per tab: syncRecords feeds both
            // the Dashboard's donuts and the Student Records tab, and opening
            // the second must not refetch what the first already has.
            srcLoaded: {},
            srcBusy: {},
            srcFailed: {},

            /*
             * Driven from init() and a $watch on activeTab -- deliberately not
             * from x-effect. An effect tracks every reactive read in its own
             * body, and this one both reads and writes srcBusy/srcLoaded, so it
             * would re-run itself; a fetch that failed would then be retried
             * the instant it finished failing, forever. A watcher fires on the
             * one thing that should actually trigger a load: the tab changing.
             */
            async ensureTab(tab, force = false) {
                const jobs = (this.tabSources[tab] || []).filter(job =>
                    !this.srcBusy[job] && (force || (!this.srcLoaded[job] && !this.srcFailed[job]))
                );
                if (!jobs.length) return;

                await Promise.all(jobs.map(async job => {
                    this.srcBusy[job] = true;
                    this.srcFailed[job] = false;
                    try {
                        const ok = await this[job]();
                        // The sync methods answer false when the request did
                        // not come back. Recording that is what lets the panel
                        // offer Retry instead of sitting on a spinner.
                        if (ok === false) { this.srcFailed[job] = true; } else { this.srcLoaded[job] = true; }
                    } catch (e) {
                        this.srcFailed[job] = true;
                    } finally {
                        this.srcBusy[job] = false;
                    }
                }));
            },

            retryTab(tab) { this.ensureTab(tab, true); },

            // Whether something should be showing its loader: fetching, with
            // nothing on screen yet. A background refresh of a panel already
            // filled in leaves the data visible rather than blanking it.
            loadingSrc(job) { return !!this.srcBusy[job] && !this.srcLoaded[job]; },

            // The roster reaches the screen by either route -- inside the
            // Dashboard's combined second wave, or on its own when the Student
            // Records tab is opened first. Everything that renders learners
            // asks this rather than naming one of the two.
            loadingRoster() { return this.loadingSrc('syncDashboard') || this.loadingSrc('syncRecords'); },
            loadingTab(tab) {
                return (this.tabSources[tab] || []).some(job => this.loadingSrc(job));
            },
            failedTab(tab) {
                return (this.tabSources[tab] || []).some(job => this.srcFailed[job] && !this.srcBusy[job]);
            },

            /* The Import Batch wizard's section list and recent-batch log, on
             * the same terms -- the modal is one most page loads never open. */
            impOptionsLoaded: false,
            impOptionsBusy: false,
            async ensureImportOptions() {
                if (this.impOptionsLoaded || this.impOptionsBusy) return;
                this.impOptionsBusy = true;
                try {
                    const data = await this.syncGet('{{ route('registrar.sync.import-options') }}');
                    if (data) { this.impOptions = data; this.impOptionsLoaded = true; }
                } finally {
                    this.impOptionsBusy = false;
                }
            },

            /*
             | The Registrar's own full month-grid calendar widget, on the
             | Dashboard -- deliberately kept richer than the compact
             | shared staff announcements widget the other six staff portals
             | carry, since the Registrar is the office that composes into
             | these entries. Reads `calRows` (real `school_calendar_dates`
             | rows, via syncCalendar) rather than fixture $calEvents.
            */
            dashCalMonth: new Date().getMonth(), dashCalYear: new Date().getFullYear(), dashSelDay: new Date().getDate(),
            get dashCalLabel() { return new Date(this.dashCalYear, this.dashCalMonth, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' }); },
            dashCalPrev() { this.dashCalMonth--; if (this.dashCalMonth < 0) { this.dashCalMonth = 11; this.dashCalYear--; } this.dashSelDay = 1; },
            dashCalNext() { this.dashCalMonth++; if (this.dashCalMonth > 11) { this.dashCalMonth = 0; this.dashCalYear++; } this.dashSelDay = 1; },
            dashCalToday() { const today = new Date(); this.dashCalMonth = today.getMonth(); this.dashCalYear = today.getFullYear(); this.dashSelDay = today.getDate(); },
            dashIsToday(d) { const today = new Date(); return d === today.getDate() && this.dashCalMonth === today.getMonth() && this.dashCalYear === today.getFullYear(); },
            get dashCalDaysInMonth() { return new Date(this.dashCalYear, this.dashCalMonth + 1, 0).getDate(); },
            get dashCalFirstWeekday() { return new Date(this.dashCalYear, this.dashCalMonth, 1).getDay(); },
            /* One row per DAY a multi-day entry covers, not just its start --
               a five-day enrollment period shows a dot on all five days. */
            dashDayEvents(d) {
                const iso = this.dashCalYear + '-' + String(this.dashCalMonth + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
                return (this.calRows || []).filter(e => iso >= e.date && iso <= (e.ends_on || e.date));
            },
            get dashUpcomingEvents() {
                const monthStart = this.dashCalYear + '-' + String(this.dashCalMonth + 1).padStart(2, '0') + '-01';
                const monthEnd = this.dashCalYear + '-' + String(this.dashCalMonth + 1).padStart(2, '0') + '-' + String(this.dashCalDaysInMonth).padStart(2, '0');

                return (this.calRows || [])
                    .map(e => {
                        const end = e.ends_on || e.date;
                        const visibleDate = e.date < monthStart ? monthStart : e.date;
                        const displayStart = new Date(
                            Number(visibleDate.slice(0, 4)),
                            Number(visibleDate.slice(5, 7)) - 1,
                            Number(visibleDate.slice(8, 10))
                        );
                        const displayEndDate = end > monthEnd ? monthEnd : end;
                        const displayEnd = new Date(
                            Number(displayEndDate.slice(0, 4)),
                            Number(displayEndDate.slice(5, 7)) - 1,
                            Number(displayEndDate.slice(8, 10))
                        );
                        const startLabel = displayStart.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
                        const endLabel = displayEnd.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });

                        return {
                            ...e,
                            visible_date: visibleDate,
                            upcoming_label: visibleDate === displayEndDate ? startLabel : startLabel + ' – ' + endLabel,
                        };
                    })
                    .filter(e => e.date <= monthEnd && (e.ends_on || e.date) >= monthStart)
                    .sort((a, b) => a.visible_date.localeCompare(b.visible_date) || a.label.localeCompare(b.label));
            },
            get dashCalLegend() {
                // Only the categories that actually appear this month, so the
                // legend does not list six colours for one entry.
                const seen = new Set();
                for (let d = 1; d <= this.dashCalDaysInMonth; d++) this.dashDayEvents(d).forEach(e => seen.add(e.type));
                return (this.calTypeOptions || []).filter(t => seen.has(t.key));
            },

            // ============ ADMISSION REVIEW ============
            // Backed by the real admission pipeline. Every mutation posts to a
            // registrar endpoint and swaps in the row the server sends back, so
            // the panel can never drift from what was actually recorded.
            apps: {{ Illuminate\Support\Js::from($applicants) }},
            queueFilters: {{ Illuminate\Support\Js::from($reviewFilters) }},
            reviewQuery: '',
            reviewGrade: 'All grade levels',
            reviewFilterIdx: 0,
            queueMoreOpen: false,
            queueMoreMenuStyle: {},
            queueFilterOverflow: false,
            queueFilterResizeObserver: null,
            queueFilterMutationObserver: null,
            selectedId: null,
            busy: false,
            expandDetail: false,
            cheatsOpen: false,
            appFormOpen: false,

            get selected() { return this.apps.find(a => a.id === this.selectedId) || null; },
            get activeFilter() { return this.queueFilters[this.reviewFilterIdx] || this.queueFilters[0]; },
            get queueMainFilters() {
                const popular = this.queueFilters.slice(1)
                    .filter(f => f.count > 0)
                    .slice()
                    .sort((a, b) => b.count - a.count)
                    .slice(0, 3);
                const visible = new Set(popular);
                const active = this.activeFilter;
                if (active && active.status !== null && !visible.has(active)) visible.add(active);
                return this.queueFilters.slice(1)
                    .filter(f => visible.has(f))
                    .sort((a, b) => {
                        if ((a.count > 0) !== (b.count > 0)) return a.count > 0 ? -1 : 1;
                        return this.queueFilters.indexOf(a) - this.queueFilters.indexOf(b);
                    });
            },
            get queueFilterGroups() {
                const groups = [
                    { label: 'Review', filters: [] },
                    { label: 'Onsite/Payment', filters: [] },
                    { label: 'Enrolled', filters: [] },
                    { label: 'Closed', filters: [] },
                ];
                const visible = new Set(this.queueMainFilters);
                this.queueFilters.slice(1).forEach(f => {
                    if (visible.has(f)) return;
                    const group = groups.find(g => g.label === this.queueFilterStage(f.label));
                    if (group) group.filters.push(f);
                });
                groups.forEach(g => g.filters.sort((a, b) => {
                    if ((a.count > 0) !== (b.count > 0)) return a.count > 0 ? -1 : 1;
                    return this.queueFilters.indexOf(a) - this.queueFilters.indexOf(b);
                }));
                return groups.filter(g => g.filters.length);
            },
            get queueHiddenCount() {
                const visible = new Set(this.queueMainFilters);
                return this.queueFilters.slice(1)
                    .filter(f => !visible.has(f))
                    .reduce((total, f) => total + f.count, 0);
            },
            toggleQueueMore() {
                this.queueMoreOpen = !this.queueMoreOpen;
                if (this.queueMoreOpen) this.$nextTick(() => this.positionQueueMoreMenu());
            },
            positionQueueMoreMenu() {
                const button = this.$refs.queueMoreButton;
                const menu = this.$refs.queueMoreMenu;
                if (!button || !menu) return;

                const rect = button.getBoundingClientRect();
                const viewportPadding = 12;
                const menuWidth = Math.min(320, window.innerWidth - viewportPadding * 2);
                const maxHeight = Math.min(360, window.innerHeight - viewportPadding * 2);
                const menuHeight = Math.min(menu.scrollHeight, maxHeight);
                const left = Math.max(viewportPadding, Math.min(rect.left, window.innerWidth - menuWidth - viewportPadding));
                let top = rect.bottom + 8;
                if (top + menuHeight > window.innerHeight - viewportPadding) {
                    top = rect.top - menuHeight - 8 >= viewportPadding
                        ? rect.top - menuHeight - 8
                        : Math.max(viewportPadding, window.innerHeight - menuHeight - viewportPadding);
                }

                this.queueMoreMenuStyle = {
                    position: 'fixed',
                    left: `${left}px`,
                    top: `${top}px`,
                    width: `${menuWidth}px`,
                    minWidth: `${Math.min(280, menuWidth)}px`,
                    maxHeight: `${maxHeight}px`,
                    zIndex: 1000,
                };
            },
            queueFilterStage(label) {
                if (['Pending Review', 'Pending Review — Resubmission', 'For Resubmission'].includes(label)) return 'Review';
                if (['Approved – Awaiting Onsite', 'Awaiting Payment', 'Payment Cleared'].includes(label)) return 'Onsite/Payment';
                if (['Temporarily Enrolled', 'Officially Enrolled'].includes(label)) return 'Enrolled';
                return 'Closed';
            },
            queueFilterDivider(filter, index) {
                return index > 0 && this.queueFilterStage(this.queueMainFilters[index - 1].label) !== this.queueFilterStage(filter.label);
            },
            setReviewFilter(index) {
                this.reviewFilterIdx = index;
                this.queueMoreOpen = false;
                this.$nextTick(() => {
                    const scroller = this.$refs.queueFilterScroller;
                    const active = scroller && scroller.querySelector('.queue-filter-active');
                    if (active) active.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
                });
            },
            measureQueueFilterOverflow() {
                const scroller = this.$refs.queueFilterScroller;
                this.queueFilterOverflow = !!scroller && scroller.scrollWidth > scroller.clientWidth;
            },
            initQueueFilterScroller() {
                this.$nextTick(() => {
                    const scroller = this.$refs.queueFilterScroller;
                    if (!scroller) return;

                    this.measureQueueFilterOverflow();
                    if (typeof ResizeObserver !== 'undefined') {
                        this.queueFilterResizeObserver = new ResizeObserver(() => this.measureQueueFilterOverflow());
                        this.queueFilterResizeObserver.observe(scroller);
                        Array.from(scroller.children).forEach(child => this.queueFilterResizeObserver.observe(child));
                    }
                    if (typeof MutationObserver !== 'undefined') {
                        this.queueFilterMutationObserver = new MutationObserver(() => {
                            if (this.queueFilterResizeObserver) {
                                Array.from(scroller.children).forEach(child => this.queueFilterResizeObserver.observe(child));
                            }
                            this.measureQueueFilterOverflow();
                        });
                        this.queueFilterMutationObserver.observe(scroller, { childList: true, subtree: true, characterData: true });
                    }
                });
            },
            scrollQueueFilters(direction) {
                const scroller = this.$refs.queueFilterScroller;
                if (scroller) scroller.scrollBy({ left: direction * 180, behavior: 'smooth' });
            },

            get filteredApps() {
                const q = this.reviewQuery.trim().toLowerCase();
                const f = this.activeFilter || {};
                return this.apps.filter(a => {
                    if (f.status && a.review_status !== f.status) return false;
                    if (f.resubmission && !a.resubmission) return false;
                    if (this.reviewGrade !== 'All grade levels' && a.grade_filter !== this.reviewGrade) return false;
                    if (!q) return true;
                    return (a.name || '').toLowerCase().includes(q)
                        || (a.reference_code || '').toLowerCase().includes(q);
                });
            },

            openApplicant(id) { this.selectedId = id; },
            closeDetail() { this.selectedId = null; this.expandDetail = false; },
            toggleExpandDetail() { this.expandDetail = !this.expandDetail; },

            // Move through the queue with J / K without leaving the keyboard.
            stepApplicant(delta) {
                const list = this.filteredApps;
                if (!list.length) return;
                const at = list.findIndex(a => a.id === this.selectedId);
                const next = at === -1 ? 0 : Math.min(list.length - 1, Math.max(0, at + delta));
                this.selectedId = list[next].id;
            },

            // Manual encoding for applicants who walk in without applying
            // online. Still a front-end mockup — it has no backend yet.
            walkInOpen: false, wiStep: 0, wiBusy: false, wiId: null,
            wiForm: {}, wiDocs: [], wiOptions: {}, wiConsent: false,
            wiNationalityChoice: 'Filipino', wiReligionChoice: '', wiMotherTongueChoice: '',
            wiCustomReligion: '', wiCustomMotherTongue: '',
            wiErrors: {},
            wiLrnFormatError: false, wiValidationAttempted: false,
            async openWalkIn() {
                this.wiBusy = true;
                try {
                    const res = await fetch('{{ url('registrar/applications/walk-in') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: '{}',
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) { this.flash(data.message || 'Could not start a walk-in application.', 'error'); return; }
                    this.wiId = data.id;
                    this.wiOptions = data.options;
                    this.wiSetFormFields(data.application.fields);
                    this.wiErrors = {};
                    this.wiLrnFormatError = false;
                    this.wiValidationAttempted = false;
                    this.wiDocs = data.application.documents;
                    this.wiConsent = false;
                    this.wiStep = 0;
                    this.walkInOpen = true;
                } catch (e) {
                    this.flash('Network error — check your connection and try again.', 'error');
                } finally {
                    this.wiBusy = false;
                }
            },
            wiSetFormFields(fields) {
                this.wiForm = fields;
                const nationalities = this.wiOptions.nationalities || [];
                const religions = this.wiOptions.religions || [];
                const motherTongues = this.wiOptions.motherTongues || [];
                this.wiNationalityChoice = nationalities.includes(fields.nationality) ? fields.nationality : (fields.nationality ? 'Other' : 'Filipino');
                this.wiReligionChoice = religions.includes(fields.religion) ? fields.religion : (fields.religion ? 'other' : '');
                this.wiCustomReligion = religions.includes(fields.religion) ? '' : (fields.religion || '');
                this.wiMotherTongueChoice = motherTongues.includes(fields.mother_tongue) ? fields.mother_tongue : (fields.mother_tongue ? 'Other' : '');
                this.wiCustomMotherTongue = motherTongues.includes(fields.mother_tongue) ? '' : (fields.mother_tongue || '');
            },
            wiNationalityChanged() {
                this.wiForm.nationality = this.wiNationalityChoice === 'Other' ? '' : this.wiNationalityChoice;
            },
            wiReligionChanged() {
                this.wiForm.religion = this.wiReligionChoice === 'other' ? this.wiCustomReligion.trim() : this.wiReligionChoice;
            },
            wiMotherTongueChanged() {
                this.wiForm.mother_tongue = this.wiMotherTongueChoice === 'Other' ? this.wiCustomMotherTongue.trim() : this.wiMotherTongueChoice;
            },
            get wiIsSHS() { return this.wiForm.grade_level === 'shs'; },
            get wiIsTransferee() { return this.wiForm.applicant_type === 'transferee'; },
            get wiLrnError() {
                const lrn = String(this.wiForm.lrn || '');
                if (this.wiLrnFormatError) return 'LRN can contain digits only.';
                if (lrn.length > 12) return 'LRN must be exactly 12 digits. You entered ' + lrn.length + ' digits.';
                if (lrn.length > 0 && lrn.length < 12) return 'Enter a valid 12-digit LRN (' + lrn.length + ' of 12 digits).';
                if (!lrn) return this.wiErrors.lrn?.[0] || 'LRN is required.';
                return this.wiErrors.lrn?.[0] || '';
            },
            get wiCurrentStepErrors() {
                const errors = [];
                if (this.wiStep === 0) {
                    if (!this.wiForm.grade_level) errors.push('Select a program level.');
                    if (!this.wiForm.applicant_type) errors.push('Select an applicant type.');
                    if (this.wiForm.applicant_type && !String(this.wiForm.prev_school_name || '').trim()) {
                        errors.push(this.wiIsTransferee ? 'Enter the school last attended.' : 'Enter the school graduated from.');
                    }
                    if (this.wiForm.applicant_type && !this.wiForm.school_year_completed) errors.push('Select the last school year.');
                    if (this.wiForm.school_year_completed === 'Other' && this.wiSchoolYearOtherInvalid) {
                        errors.push(this.wiSchoolYearOtherError);
                    }
                    if (this.wiForm.applicant_type && !this.wiForm.prev_school_type) errors.push('Select the school type.');
                    if (this.wiIsTransferee && !this.wiForm.last_grade_completed) errors.push('Select the last grade/level completed.');
                    if (this.wiIsSHS && !this.wiForm.shs_track) errors.push('Select an SHS track.');
                    if (this.wiIsSHS && !this.wiForm.shs_strand) errors.push('Select an SHS strand.');
                    if (this.wiShowVoucherSection && this.wiForm.voucher_status === 'yes' && !this.wiForm.voucher_type) {
                        errors.push('Select a voucher type.');
                    }
                    if (this.wiLrnError) errors.push(this.wiLrnError);
                } else if (this.wiStep === 1) {
                    const required = [
                        ['first_name', 'Enter the first name.'],
                        ['last_name', 'Enter the last name.'],
                        ['date_of_birth', 'Enter the date of birth.'],
                        ['gender', 'Select the gender at birth.'],
                        ['place_of_birth', 'Enter the place of birth.'],
                        ['nationality', 'Select a nationality.'],
                        ['address_street', 'Enter the house no. / street / subdivision.'],
                        ['address_barangay', 'Enter the barangay.'],
                        ['address_city', 'Enter the city / municipality.'],
                        ['address_province', 'Enter the province.'],
                        ['guardian_name', 'Enter the guardian full name.'],
                        ['guardian_relation', 'Select the guardian relationship to the student.'],
                        ['guardian_email', 'Enter the guardian email address.'],
                    ];
                    for (const [field, message] of required) {
                        if (!String(this.wiForm[field] || '').trim()) errors.push(message);
                    }
                    if (this.wiForm.date_of_birth && this.wiForm.date_of_birth >= new Date().toISOString().slice(0, 10)) {
                        errors.push('Date of birth must be before today.');
                    }
                    if (!this.wiForm.no_middle_name && !String(this.wiForm.middle_name || '').trim()) {
                        errors.push('Enter a middle name, or select No middle name.');
                    }
                    if (this.wiForm.guardian_email && (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.wiForm.guardian_email) || /@mmsc\.local$/i.test(this.wiForm.guardian_email))) {
                        errors.push('Enter a valid guardian email address.');
                    }
                    const mobile = String(this.wiForm.guardian_mobile || '').replace(/\D/g, '');
                    if (!mobile) errors.push('Enter the guardian contact number.');
                    else if (mobile.length !== 11) errors.push('Enter a valid 11-digit mobile number.');
                    if (this.wiForm.has_sibling && !(this.wiForm.siblings || []).some(s => String(s.name || '').trim() || String(s.grade || '').trim())) {
                        errors.push('Add at least one sibling, or select No.');
                    }
                } else if (this.wiStep === 2) {
                    const missing = this.wiDocs.filter(doc => doc.required && doc.review_status !== 'verified_original');
                    if (missing.length) errors.push('Present the remaining required documents: ' + missing.map(doc => doc.name).join(', ') + '.');
                    if (!this.wiConsent) errors.push('Confirm the applicant or guardian reviewed these details.');
                }
                errors.push(...Object.values(this.wiErrors).flat());
                return [...new Set(errors)];
            },
            get wiCanAdvance() { return this.wiCurrentStepErrors.length === 0; },
            wiFieldInvalid(field) {
                if (!this.wiValidationAttempted && !this.wiErrors[field]?.length) return false;
                if (this.wiErrors[field]?.length) return true;
                const value = String(this.wiForm[field] || '').trim();
                if (field === 'lrn') return !!this.wiLrnError;
                if (field === 'school_year_completed_other') {
                    return this.wiForm.school_year_completed === 'Other' && this.wiSchoolYearOtherInvalid;
                }
                if (this.wiStep === 0) {
                    const invalid = {
                        grade_level: !this.wiForm.grade_level,
                        applicant_type: !this.wiForm.applicant_type,
                        prev_school_name: !!this.wiForm.applicant_type && !value,
                        school_year_completed: !!this.wiForm.applicant_type && !this.wiForm.school_year_completed,
                        prev_school_type: !!this.wiForm.applicant_type && !this.wiForm.prev_school_type,
                        last_grade_completed: this.wiIsTransferee && !this.wiForm.last_grade_completed,
                        shs_track: this.wiIsSHS && !this.wiForm.shs_track,
                        shs_strand: this.wiIsSHS && !this.wiForm.shs_strand,
                        voucher_type: this.wiShowVoucherSection && this.wiForm.voucher_status === 'yes' && !this.wiForm.voucher_type,
                    };
                    return !!invalid[field];
                }
                if (this.wiStep === 1) {
                    const invalid = {
                        first_name: !value,
                        middle_name: !this.wiForm.no_middle_name && !value,
                        last_name: !value,
                        date_of_birth: !value || value >= new Date().toISOString().slice(0, 10),
                        gender: !this.wiForm.gender,
                        place_of_birth: !String(this.wiForm.place_of_birth || '').trim(),
                        nationality: !String(this.wiForm.nationality || '').trim(),
                        address_street: !String(this.wiForm.address_street || '').trim(),
                        address_barangay: !String(this.wiForm.address_barangay || '').trim(),
                        address_city: !String(this.wiForm.address_city || '').trim(),
                        address_province: !String(this.wiForm.address_province || '').trim(),
                        guardian_name: !String(this.wiForm.guardian_name || '').trim(),
                        guardian_relation: !this.wiForm.guardian_relation,
                        guardian_email: !this.wiForm.guardian_email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.wiForm.guardian_email) || /@mmsc\.local$/i.test(this.wiForm.guardian_email),
                        guardian_mobile: String(this.wiForm.guardian_mobile || '').replace(/\D/g, '').length !== 11,
                    };
                    return !!invalid[field];
                }
                return false;
            },
            get wiSchoolYearOtherInvalid() {
                const value = String(this.wiForm.school_year_completed_other || '').trim().replace(/[–—]/g, '-');
                const match = value.match(/^SY (\d{4})-(\d{4})$/);
                return !match || Number(match[2]) !== Number(match[1]) + 1;
            },
            get wiSchoolYearOtherError() {
                return this.wiErrors.school_year_completed_other?.[0]
                    || (this.wiSchoolYearOtherInvalid
                        ? 'Use the format SY 0000-0000, for example SY 2025-2026.'
                        : '');
            },
            get wiLastGradeOptions() { return this.wiOptions.lastGradesByLevel?.[this.wiForm.grade_level] || []; },
            get wiStrandOptions() { return this.wiOptions.shsStrands?.[this.wiForm.shs_track] || []; },
            get wiShowVoucherSection() { return ['jhs', 'shs'].includes(this.wiForm.grade_level); },
            addWiSibling() { this.wiForm.siblings.push({ name: '', grade: '' }); },
            removeWiSibling(i) { this.wiForm.siblings.splice(i, 1); },
            async wiRequest(path, body) {
                this.wiBusy = true;
                try {
                    const url = '{{ url('registrar/applications') }}/' + this.wiId + '/walk-in' + (path ? '/' + path : '');
                    const res = await fetch(url, {
                        method: path === '' ? 'DELETE' : 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: body ? JSON.stringify(body) : undefined,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.status === 422) {
                        this.wiErrors = data.errors || {};
                        return null;
                    }
                    if (!res.ok) {
                        this.flash(data.message || 'Something went wrong. Please try again.', 'error');
                        return null;
                    }
                    this.wiErrors = {};
                    if (data.application) {
                        this.wiSetFormFields(data.application.fields);
                        this.wiDocs = data.application.documents;
                    }
                    return data;
                } catch (e) {
                    this.flash('Network error — check your connection and try again.', 'error');
                    return null;
                } finally {
                    this.wiBusy = false;
                }
            },
            async wiGoTo(target) {
                if (target > this.wiStep) {
                    this.wiValidationAttempted = true;
                    if (!this.wiCanAdvance) return;
                }
                const done = await this.wiRequest('step', { step: this.wiStep, target_step: target, ...this.wiForm });
                if (done) {
                    this.wiStep = target;
                    this.wiValidationAttempted = false;
                }
            },
            wiLrnInput(event) {
                const value = event.target.value;
                this.wiLrnFormatError = /[^0-9]/.test(value);
                this.wiForm.lrn = value.replace(/[^0-9]/g, '');
                this.wiErrors.lrn = null;
            },
            clearWiValidation() { this.wiErrors = {}; },
            async wiToggleDoc(doc) {
                await this.wiRequest('documents', { doc_key: doc.key });
            },
            async wiSubmit() {
                this.wiValidationAttempted = true;
                if (!this.wiCanAdvance) return;
                const done = await this.wiRequest('submit', { consent: true });
                if (!done) return;
                this.apps.unshift(done.review_row);
                this.flash('Walk-in application submitted — reference ' + done.application.reference_code, 'success');
                this.walkInOpen = false;
                this.wiId = null;
            },
            async closeWalkIn() {
                if (this.wiId && !this.wiBusy) {
                    await this.wiRequest('', null);
                }
                this.walkInOpen = false;
                this.wiId = null;
            },

            // ---- modals ----
            previewDoc: null,
            openPreview(doc, affidavit = false) { this.previewDoc = { doc, affidavit }; },
            closePreview() { this.previewDoc = null; },
            flagModal: null, flagReason: '', flagMessage: '',
            tfApproveModal: null, tfRequiresAffidavit: false, tfRemarks: '',
            toFollowDeadlineLabel: {{ Illuminate\Support\Js::from(\Illuminate\Support\Carbon::parse(config('mmsc.admission.to_follow_deadline'))->format('F j, Y')) }},
            tfDeclineModal: null, tfDeclineReason: '',
            affidavitModal: null, affidavitReason: '',
            voucherModal: false, voucherRevokeStep: false, voucherRevokeReason: '',
            onsiteModal: false, onsiteAt: '', onsiteInstructions: '',
            onsiteCapacity: null, onsiteCapacityLoading: false,
            onsiteDefaultInstructions: {{ Illuminate\Support\Js::from(config('mmsc.admission.onsite_scheduling.default_instructions')) }},
            calendarModal: false, calendarDates: [], calendarLoading: false,
            calDate: '', calType: 'holiday', calLabel: '',
            rejectModal: false, rejectReason: '',
            enrollModal: false,
            verifyAllConfirm: false,

            flagPresets: ['Blurry / unreadable scan', 'Cropped margins', 'Incorrect file uploaded', 'Details do not match', 'Expired / outdated document'],
            rejectPresets: ['No slots available', 'Requirements not met', 'No response to follow-ups', 'Duplicate application', 'Withdrawn by parent'],
            declinePresets: ['Document is available and can be uploaded now', 'Reason given is not supported by MMSC policy', 'Expected date is beyond the enrollment period'],

            docUrl(doc, affidavit) {
                if (!this.selected) return '#';
                const base = '{{ url('registrar/applications') }}/' + this.selected.id + '/documents/' + doc.key;
                return affidavit ? base + '?affidavit=1' : base;
            },
            formUrl(mode) {
                if (!this.selected) return '#';
                const base = '{{ url('registrar/applications') }}/' + this.selected.id + '/form';
                if (mode === 'download') return base + '/download';
                // Embedded drops the sheet's own toolbar; the modal has its own.
                return mode === 'embed' ? base + '?embedded=1' : base;
            },
            printApplicationForm() {
                const frame = this.$refs.appFormFrame;
                if (frame && frame.contentWindow) frame.contentWindow.print();
            },

            /**
             * Post a review action and merge the server's version of the row
             * back in. Validation errors surface as a toast rather than a
             * silent no-op — a blocked transition is information, not a bug.
             */
            async act(path, body = {}) {
                if (!this.selected || this.busy) return null;
                this.busy = true;
                try {
                    const res = await fetch('{{ url('registrar/applications') }}/' + this.selected.id + '/' + path, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(body),
                    });
                    const data = await res.json().catch(() => ({}));

                    if (res.status === 422) {
                        this.flash(Object.values(data.errors || {}).flat()[0] || 'That action could not be completed.');
                        return null;
                    }
                    if (!res.ok) {
                        this.flash(data.message || 'Something went wrong. Please try again.');
                        return null;
                    }

                    const idx = this.apps.findIndex(a => a.id === data.application.id);
                    if (idx !== -1) this.apps.splice(idx, 1, data.application);
                    if (data.message) this.flash(data.message);
                    return data;
                } catch (e) {
                    this.flash('Network error — check your connection and try again.');
                    return null;
                } finally {
                    this.busy = false;
                }
            },

            // ---- document actions ----
            verifyDoc(doc, kind) { this.act('documents/verify', { doc_key: doc.key, kind }); },
            async runVerifyAll() {
                if (!this.selected?.can.verify_all || this.busy) return;
                this.verifyAllConfirm = false;
                await this.act('documents/verify-all');
            },
            openFlag(doc) { this.flagModal = doc; this.flagReason = ''; this.flagMessage = ''; },
            async submitFlag() {
                if (!this.flagReason) return;
                const done = await this.act('documents/flag', {
                    doc_key: this.flagModal.key, reason: this.flagReason, message: this.flagMessage,
                });
                if (done) this.flagModal = null;
            },
            openVoucherDetails() { this.voucherModal = true; this.voucherRevokeStep = false; this.voucherRevokeReason = ''; },
            async submitVoucherRevoke() {
                if (!this.voucherRevokeReason.trim()) return;
                const done = await this.act('revoke-voucher', { reason: this.voucherRevokeReason });
                if (done) { this.voucherModal = false; this.voucherRevokeStep = false; }
            },

            // ---- to follow ----
            openTfApprove(doc) {
                this.tfApproveModal = doc;
                // Only pre-ticked where MMSC configured it — an affidavit is
                // never demanded for every deferral by default.
                this.tfRequiresAffidavit = !!doc.affidavit_default;
                this.tfRemarks = '';
            },
            async submitTfApprove() {
                const done = await this.act('to-follow/approve', {
                    doc_key: this.tfApproveModal.key,
                    requires_affidavit: this.tfRequiresAffidavit,
                    remarks: this.tfRemarks,
                });
                if (done) this.tfApproveModal = null;
            },
            openTfDecline(doc) { this.tfDeclineModal = doc; this.tfDeclineReason = ''; },
            async submitTfDecline() {
                if (!this.tfDeclineReason.trim()) return;
                const done = await this.act('to-follow/decline', {
                    doc_key: this.tfDeclineModal.key, reason: this.tfDeclineReason,
                });
                if (done) this.tfDeclineModal = null;
            },

            // ---- affidavit ----
            verifyAffidavit(doc) { this.act('affidavit/verify', { doc_key: doc.key }); },
            openAffidavitReplace(doc) { this.affidavitModal = doc; this.affidavitReason = ''; },
            async submitAffidavitReplace() {
                if (!this.affidavitReason.trim()) return;
                const done = await this.act('affidavit/replace', {
                    doc_key: this.affidavitModal.key, reason: this.affidavitReason,
                });
                if (done) this.affidavitModal = null;
            },

            // ---- application transitions ----
            openOnsite() {
                this.onsiteModal = true;
                const rec = this.selected?.onsite_recommendation;
                this.onsiteAt = rec?.earliest_date || '';
                // Empty by default — the placeholder shows the default
                // wording, and the server falls back to it unless the
                // Registrar actually types something. Reopening an existing
                // schedule still shows whatever was really sent, though.
                this.onsiteInstructions = this.selected?.registrar_remarks || '';
                this.refreshOnsiteCapacity();
            },
            async refreshOnsiteCapacity() {
                if (!this.selected || !this.onsiteAt) { this.onsiteCapacity = null; return; }
                this.onsiteCapacityLoading = true;
                try {
                    const res = await fetch('{{ url('registrar/applications') }}/' + this.selected.id + '/onsite-capacity?date=' + this.onsiteAt);
                    this.onsiteCapacity = await res.json();
                } catch (e) {
                    this.onsiteCapacity = null;
                } finally {
                    this.onsiteCapacityLoading = false;
                }
            },
            resetOnsiteInstructions() { this.onsiteInstructions = ''; },
            get onsiteConfirmBlocked() {
                return !this.onsiteAt || this.busy || this.onsiteCapacityLoading
                    || !this.onsiteCapacity || !this.onsiteCapacity.is_eligible;
            },
            async submitOnsite() {
                if (this.onsiteConfirmBlocked) return;
                const done = await this.act('approve-onsite', { instructions: this.onsiteInstructions });
                if (done) this.onsiteModal = false;
            },

            // ---- school calendar (blackout dates for onsite scheduling) ----
            async openCalendar() {
                this.calendarModal = true;
                this.calDate = ''; this.calType = 'holiday'; this.calLabel = '';
                await this.loadCalendar();
            },
            async loadCalendar() {
                this.calendarLoading = true;
                try {
                    const res = await fetch('{{ url('registrar/school-calendar') }}');
                    const data = await res.json();
                    this.calendarDates = data.dates || [];
                } catch (e) {
                    this.calendarDates = [];
                } finally {
                    this.calendarLoading = false;
                }
            },
            async addCalendarDate() {
                if (!this.calDate || !this.calLabel.trim()) return;
                this.calendarLoading = true;
                try {
                    const res = await fetch('{{ url('registrar/school-calendar') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ date: this.calDate, type: this.calType, label: this.calLabel }),
                    });
                    if (res.ok) {
                        this.calDate = ''; this.calLabel = '';
                        await this.loadCalendar();
                        if (this.onsiteModal) await this.refreshOnsiteCapacity();
                    } else {
                        const data = await res.json().catch(() => ({}));
                        this.flash(Object.values(data.errors || {}).flat()[0] || 'Could not add that date.');
                    }
                } finally {
                    this.calendarLoading = false;
                }
            },
            async removeCalendarDate(id) {
                this.calendarLoading = true;
                try {
                    await fetch('{{ url('registrar/school-calendar') }}/' + id, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').content,
                            'Accept': 'application/json',
                        },
                    });
                    await this.loadCalendar();
                    if (this.onsiteModal) await this.refreshOnsiteCapacity();
                } finally {
                    this.calendarLoading = false;
                }
            },
            confirmOnsite() { this.act('confirm-onsite'); },
            async confirmEnrollment() {
                this.enrollModal = false;
                await this.act('confirm-enrollment');
            },
            openReject() { this.rejectModal = true; this.rejectReason = ''; },
            async submitReject() {
                if (!this.rejectReason.trim()) return;
                const done = await this.act('reject', { reason: this.rejectReason });
                if (done) this.rejectModal = false;
            },
            reactivate() { this.act('reactivate'); },

            /** The one button that names the current stage. */
            runPrimaryAction() {
                const action = this.selected?.primary_action;
                if (!action || !action.enabled) return;
                if (action.key === 'verify_all') { this.verifyAllConfirm = true; return; }
                if (action.key === 'approve_onsite') { this.openOnsite(); return; }
                if (action.key === 'confirm_onsite') { this.confirmOnsite(); return; }
                if (action.key === 'confirm_enrollment') { this.enrollModal = true; return; }
                if (action.key === 'reactivate') { this.reactivate(); return; }
            },

            /** Five-stage progress bar across the top of the detail panel. */
            timeline(app) {
                const steps = ['Submitted', 'Digital Screening', 'Onsite Verification', 'Payment', 'Enrolled'];
                const idx = app.timeline_index;
                return steps.map((label, i) => {
                    const done = !app.terminal && i < idx;
                    const current = !app.terminal && i === idx;
                    return {
                        label, done,
                        dotBg: done ? '#16a34a' : (current ? '#0d4c8f' : '#fff'),
                        dotBorder: done ? '#16a34a' : (current ? '#0d4c8f' : '#cbd5e1'),
                        textColor: (done || current) ? '#334155' : '#94a3b8',
                    };
                });
            },

            // sectioning
            secLevelFilter: 'All',
            secPicked: [],
            secNewOpen: false,
            rosterPickerOpen: false,
            rosterOpen: false,
            rosterQuery: '',
            /**
             * Fill every section evenly in one pass: assign the unassigned pool
             * into matching sections, then even out what is already placed.
             */
            async onAutoSection() {
                if (this.secLocked) return;
                for (const sec of this.sectionsData) {
                    const matching = this.unassignedData
                        .filter(u => this.studentMatchesSection(u, sec))
                        .slice(0, sec.cap - sec.roster.length)
                        .map(u => u.id);
                    if (matching.length) {
                        await this.secPost('/sections/' + sec.id + '/assign', { student_ids: matching });
                    }
                }
                await this.secPost('/rebalance', {});
            },

            secTab: 'sections',
            secTabSetting: 'sections',
            unassignedSearch: '',
            dragStudentId: null,
            dragOverSectionId: null,
            secFinalizeIssues: null,
            secBusy: false,

            // Real sectioning data. `secLocked` mirrors the published flag on
            // the server — it is not a client-side toggle.
            sectionsData: {{ Illuminate\Support\Js::from($sectioningRaw['sections']) }},
            unassignedData: {{ Illuminate\Support\Js::from($sectioningRaw['unassigned']) }},
            adviserOptions: {{ Illuminate\Support\Js::from($sectioningRaw['advisers']) }},
            secLevels: {{ Illuminate\Support\Js::from($sectioningRaw['levels']) }},
            // Finalized is the published state — mirrors the server flag, and is
            // never a client-side toggle.
            secLocked: {{ Illuminate\Support\Js::from($sectioningRaw['finalized']) }},
            secStatusLabel: {{ Illuminate\Support\Js::from($sectioningRaw['status_label']) }},
            secBlockers: {{ Illuminate\Support\Js::from($sectioningRaw['blockers']) }},
            secMinStudents: {{ Illuminate\Support\Js::from($sectioningRaw['min_students']) }},

            // Grade list, strands and capacity bounds — served by
            // SectioningPresenter so the Create Section form offers exactly what
            // SectioningController::store() will accept.
            sectioningForm: {{ Illuminate\Support\Js::from($sectioningRaw['form']) }},

            // Section Transfer requests are still a mockup — they need their own
            // table before they can be acted on for real.
            /* Requests raised by families from their own portals. Both are
               queues of asks, never of changes already made — nothing in
               either has touched a learner record until it is decided here. */
            corrQueue: {{ Illuminate\Support\Js::from($correctionsRaw['rows']) }},
            corrBusy: false,
            corrOpenId: null,
            corrNote: '',
            corrApplied: '',
            corrParts: { first_name: '', middle_name: '', last_name: '', suffix: '' },
            corrMode: 'review',

            /* End-of-year results submitted by Class Advisers. Accepting a
               result and releasing it to the family are two separate acts —
               see ReportCardReviewController. */
            reportCards: {{ Illuminate\Support\Js::from($reportCardsRaw) }},
            cardOpenId: null,
            cardMode: 'review',
            cardHonors: '',
            cardNote: '',
            cardReason: '',
            cardBusy: false,
            cardError: '',

            get cardCount() { return this.reportCards.rows.length; },
            get cardCurrent() { return this.reportCards.rows.find(c => c.id === this.cardOpenId) || null; },

            openCard(id) {
                const c = this.reportCards.rows.find(x => x.id === id);
                if (!c) return;
                this.cardOpenId = id;
                this.cardMode = 'review';
                this.cardHonors = c.honors || '';
                this.cardNote = '';
                this.cardReason = '';
                this.cardError = '';
            },
            async cardPost(action, body) {
                if (this.cardBusy) return;
                this.cardBusy = true;
                this.cardError = '';
                try {
                    const res = await fetch('{{ url('registrar/report-cards') }}/' + this.cardOpenId + '/' + action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(body || {}),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        this.cardError = Object.values(data.errors || {}).flat()[0] || data.message || 'That action could not be completed.';
                        return;
                    }
                    this.reportCards = data.reportCards;
                    this.cardOpenId = null;
                    this.flash(data.message || 'Done.');
                } catch (e) {
                    this.cardError = 'Could not reach the server. Please try again.';
                } finally {
                    this.cardBusy = false;
                }
            },
            approveCard() { this.cardPost('approve', { honors: this.cardHonors || null, note: this.cardNote || null }); },
            publishCard() { this.cardPost('publish', {}); },
            returnCard() {
                if (this.cardReason.trim().length < 10) {
                    this.cardError = 'Give the adviser a reason of at least 10 characters.';
                    return;
                }
                this.cardPost('return', { reason: this.cardReason });
            },

            get corrCount() { return this.corrQueue.length; },
            get corrCurrent() { return this.corrQueue.find(r => r.id === this.corrOpenId) || null; },

            openCorrection(id) {
                const r = this.corrQueue.find(x => x.id === id);
                if (!r) return;
                this.corrOpenId = id;
                this.corrMode = 'review';
                this.corrNote = '';
                this.corrApplied = r.requested_value;
                // A full name is stored as parts, so approving one asks for the
                // parts rather than guessing where a Filipino compound name
                // splits. Pre-filled from the request as a starting point only.
                const bits = (r.requested_value || '').trim().split(/\s+/);
                this.corrParts = {
                    first_name: bits[0] || '',
                    middle_name: bits.length > 2 ? bits.slice(1, -1).join(' ') : '',
                    last_name: bits.length > 1 ? bits[bits.length - 1] : '',
                    suffix: '',
                };
            },
            closeCorrection() { this.corrOpenId = null; this.corrBusy = false; this.corrMode = 'review'; },

            async decideCorrection(action) {
                if (this.corrBusy || !this.corrCurrent) return;
                if (action === 'reject' && this.corrNote.trim().length < 10) {
                    this.flash('Give the family a reason of at least 10 characters.');
                    return;
                }
                this.corrBusy = true;

                const body = { note: this.corrNote.trim() };
                if (action === 'approve') {
                    body.applied_value = this.corrApplied.trim();
                    if (this.corrCurrent.field_key === 'full_name') Object.assign(body, this.corrParts);
                }

                const url = '{{ url('registrar/corrections') }}/' + this.corrCurrent.id + '/' + action;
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
                    if (!res.ok) { this.flash(data.message || 'That could not be completed.'); this.corrBusy = false; return; }
                    this.corrQueue = data.queue.rows;
                    this.closeCorrection();
                    this.flash(data.message);
                } catch (e) {
                    this.flash('Could not reach the server.');
                    this.corrBusy = false;
                }
            },

            /* Section Transfer Queue. Only meaningful once sectioning is
               finalized: while it is a draft the Registrar moves learners
               directly from the board and no family can raise one. */
            transferQueue: {{ Illuminate\Support\Js::from($transfersRaw['rows']) }},
            trBusy: false,
            trOpenId: null,
            trNote: '',

            get trCount() { return this.transferQueue.length; },
            get trCurrent() { return this.transferQueue.find(r => r.id === this.trOpenId) || null; },

            openTransferReview(id) { this.trOpenId = id; this.trNote = ''; },
            closeTransferReview() { this.trOpenId = null; this.trBusy = false; },

            async decideTransfer(action) {
                if (this.trBusy || !this.trCurrent) return;
                if (action === 'reject' && this.trNote.trim().length < 10) {
                    this.flash('Give the family a reason of at least 10 characters.');
                    return;
                }
                this.trBusy = true;
                const url = '{{ url('registrar/transfers') }}/' + this.trCurrent.id + '/' + action;
                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ note: this.trNote.trim() }),
                    });
                    const data = await res.json();
                    if (!res.ok) { this.flash(data.message || 'That could not be completed.'); this.trBusy = false; return; }
                    this.transferQueue = this.transferQueue.filter(r => r.id !== this.trOpenId);
                    if (data.sectioning) this.applySectioning(data.sectioning);
                    this.closeTransferReview();
                    this.flash(data.message);
                } catch (e) {
                    this.flash('Could not reach the server.');
                    this.trBusy = false;
                }
            },

            /**
             * Every sectioning mutation goes through here and swaps in the
             * server's version of the whole board. Assignment changes counts,
             * capacity badges, the unassigned pool and the publish gate at
             * once — re-rendering from the response is the only way they stay
             * consistent with each other.
             */
            // `quiet` suppresses the toast and stashes the field-keyed errors
            // instead, so a form can put each message beside its own input.
            secLastErrors: null,
            async secPost(path, body, method = 'POST', quiet = false) {
                if (this.secBusy) return null;
                this.secBusy = true;
                this.secLastErrors = null;
                try {
                    const res = await fetch('{{ url('registrar/sectioning') }}' + path, {
                        method,
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(body || {}),
                    });
                    const data = await res.json().catch(() => ({}));

                    if (res.status === 422) {
                        this.secLastErrors = data.errors || {};
                        if (!quiet) this.flash(Object.values(data.errors || {}).flat()[0] || 'That could not be saved.');
                        return null;
                    }
                    if (!res.ok) { this.flash(data.message || 'Something went wrong.'); return null; }

                    this.applySectioning(data.sectioning);
                    this.secPicked = [];
                    if (data.message) this.flash(data.message);
                    return data;
                } catch (e) {
                    this.flash('Network error — check your connection and try again.');
                    return null;
                } finally { this.secBusy = false; }
            },
            /* One place the sectioning board is refreshed from a server
               payload. Both the board's own actions and an approved transfer
               land here, so the two can never leave the screen half-updated. */
            applySectioning(payload) {
                if (!payload) return;
                this.sectionsData = payload.sections;
                this.unassignedData = payload.unassigned;
                this.adviserOptions = payload.advisers;
                this.secLevels = payload.levels;
                this.secLocked = payload.finalized;
                this.secStatusLabel = payload.status_label;
                this.secBlockers = payload.blockers;
                if (payload.form) this.sectioningForm = payload.form;
            },

            get secStats() {
                const sections = this.sectionsData;
                const totalCap = sections.reduce((n, s) => n + s.cap, 0);
                const assigned = sections.reduce((n, s) => n + s.roster.length, 0);
                return {
                    sections: sections.length,
                    assignedLabel: this.secLocked ? 'Total Enrolled' : 'Students Assigned',
                    assigned,
                    awaitingLabel: this.secLocked ? 'Capacity Left' : 'Awaiting Assignment',
                    awaiting: this.secLocked ? (totalCap - assigned) : this.unassignedData.length,
                    stat4Label: this.secLocked ? 'Pending Transfers' : 'Total Capacity',
                    stat4Value: this.secLocked ? this.trCount : totalCap,
                };
            },
            get filteredUnassigned() {
                const q = this.unassignedSearch.trim().toLowerCase();
                return this.unassignedData.filter(u => !q || u.name.toLowerCase().includes(q));
            },
            studentMatchesSection(u, sec) { return u.level === sec.level && u.strand === sec.strand; },
            get sectionCards() {
                const dragged = this.dragStudentId ? this.unassignedData.find(u => u.id === this.dragStudentId) : null;
                return this.sectionsData
                    .filter(sec => this.secLevelFilter === 'All' || sec.level === this.secLevelFilter || (this.secLevelFilter === 'Grade 11–12' && ['Grade 11', 'Grade 12'].includes(sec.level)))
                    .map(sec => {
                        const count = sec.roster.length;
                        const pct = Math.min(100, Math.round((count / sec.cap) * 100));
                        const full = count >= sec.cap;
                        const near = !full && pct >= 80;
                        const min = Math.ceil(sec.cap * 0.5);
                        const male = sec.roster.filter(x => x === 'M').length;
                        const female = sec.roster.filter(x => x === 'F').length;
                        const eligiblePicked = this.secPicked.filter(id => { const u = this.unassignedData.find(x => x.id === id); return u && this.studentMatchesSection(u, sec); }).length;
                        const dragMatches = dragged ? this.studentMatchesSection(dragged, sec) : false;
                        return {
                            ...sec, count, pct, full, near,
                            capBadge: full ? 'FULL' : (count === 0 ? 'EMPTY' : (near ? 'NEARLY FULL' : 'OPEN')),
                            capBg: full ? '#7f1d1d' : (count === 0 ? '#f1f5f9' : (near ? '#fef3c7' : '#dcfce7')),
                            capFg: full ? '#fecaca' : (count === 0 ? '#64748b' : (near ? '#a16207' : '#15803d')),
                            barColor: full ? '#7f1d1d' : (near ? '#f29c35' : '#22c55e'),
                            healthLabel: count === 0 ? '' : (count < min ? 'Under Min' : (count > sec.cap ? 'Over Max' : 'Optimal')),
                            healthBg: count < min ? '#fee2e2' : (count > sec.cap ? '#fef9c3' : '#dcfce7'),
                            healthFg: count < min ? '#b91c1c' : (count > sec.cap ? '#a16207' : '#15803d'),
                            healthDot: count < min ? '#dc2626' : (count > sec.cap ? '#d97706' : '#16a34a'),
                            male, female, hasRoster: count > 0,
                            eligiblePicked, canDrop: eligiblePicked > 0 && !full && !this.secLocked,
                            dragMatches, isDragTarget: this.dragOverSectionId === sec.id && dragMatches && !full,
                            dropLabel: full ? 'Section full' : (eligiblePicked ? 'Assign ' + eligiblePicked + ' selected' : 'Select matching students'),
                        };
                    });
            },
            onUnassignedDragStart(id) { if (!this.secLocked) this.dragStudentId = id; },
            onUnassignedDragEnd() { this.dragStudentId = null; this.dragOverSectionId = null; },
            onSectionDragOver(sec, e) {
                const dragged = this.dragStudentId ? this.unassignedData.find(u => u.id === this.dragStudentId) : null;
                if (dragged && this.studentMatchesSection(dragged, sec) && sec.roster.length < sec.cap && !this.secLocked) {
                    e.preventDefault();
                    this.dragOverSectionId = sec.id;
                }
            },
            onSectionDragLeave(sec) { if (this.dragOverSectionId === sec.id) this.dragOverSectionId = null; },
            onSectionDrop(sec, e) {
                e.preventDefault();
                this.dragOverSectionId = null;
                if (this.secLocked) { this.dragStudentId = null; return; }
                const dragged = this.unassignedData.find(u => u.id === this.dragStudentId);
                this.dragStudentId = null;
                if (!dragged || !this.studentMatchesSection(dragged, sec) || sec.roster.length >= sec.cap) return;
                this.assignStudentsToSection([dragged.id], sec.id);
            },
            assignStudentsToSection(ids, sectionId) {
                const sec = this.sectionsData.find(s => s.id === sectionId);
                if (!sec) return;
                const eligible = this.unassignedData
                    .filter(u => ids.includes(u.id) && this.studentMatchesSection(u, sec))
                    .map(u => u.id);
                if (!eligible.length) return;
                this.secPost('/sections/' + sectionId + '/assign', { student_ids: eligible });
            },
            unassignStudent(studentId) {
                return this.secPost('/students/' + studentId + '/unassign', {});
            },
            onAssignPicked(sec) {
                if (this.secLocked) return;
                const eligible = this.secPicked.filter(id => { const u = this.unassignedData.find(x => x.id === id); return u && this.studentMatchesSection(u, sec); });
                if (!eligible.length) return;
                this.assignStudentsToSection(eligible, sec.id);
            },
            /**
             * DRAFT -> FINALIZED.
             *
             * The blocking warnings come from the server, so what the button
             * offers and what the server will accept are the same thing. There
             * is no override: an undersized section has to be resolved by
             * auto-balancing, merging or moving learners by hand.
             */
            get secCanFinalize() { return !this.secLocked && this.secBlockers && !this.secBlockers.blocked; },
            onFinalizeSectioning() {
                if (this.secLocked) return;
                if (this.secBlockers && this.secBlockers.blocked) { this.secFinalizeIssues = this.secBlockers; return; }
                this.secConfirmFinalize = true;
            },
            secConfirmFinalize: false,
            async doFinalizeSectioning() {
                const done = await this.secPost('/finalize', {});
                this.secConfirmFinalize = false;
                if (done) { this.secFinalizeIssues = null; this.secTab = 'sections'; }
            },
            closeFinalizeModal() { this.secFinalizeIssues = null; },
            secFinalizeIssueDetail(iss) {
                return iss.count + ' / ' + iss.capacity + ' students — need ' + iss.needed + ' more, minimum ' + iss.minimum;
            },
            async onAutoBalance() {
                const done = await this.secPost('/rebalance', {});
                // Re-check rather than assume: auto-balance can leave a group of
                // one section still short, and closing the dialog then would
                // claim a fix that did not happen.
                if (done && this.secBlockers && !this.secBlockers.blocked) this.secFinalizeIssues = null;
                else if (done) this.secFinalizeIssues = this.secBlockers;
            },

            // ---- Dissolve & merge
            secMergeOf: null,
            secMergeTargets: [],
            secMergeInto: '',
            async openMerge(sectionId) {
                const res = await this.secRosterFetch(sectionId);
                if (!res) return;
                this.secMergeOf = res.roster;
                this.secMergeTargets = res.merge_targets || [];
                this.secMergeInto = (this.secMergeTargets.find(t => t.fits) || {}).id || '';
            },
            closeMerge() { this.secMergeOf = null; this.secMergeTargets = []; this.secMergeInto = ''; },
            async doMerge() {
                if (!this.secMergeOf || !this.secMergeInto) return;
                const done = await this.secPost('/sections/' + this.secMergeOf.id + '/merge', { into_section_id: Number(this.secMergeInto) });
                if (done) {
                    this.closeMerge();
                    this.secFinalizeIssues = this.secBlockers && this.secBlockers.blocked ? this.secBlockers : null;
                }
            },
            async onDissolveOnly(sectionId) {
                const done = await this.secPost('/sections/' + sectionId, {}, 'DELETE');
                if (done) this.secFinalizeIssues = this.secBlockers && this.secBlockers.blocked ? this.secBlockers : null;
            },

            // ---- Reopen a finalized sectioning
            secReopenOpen: false,
            secReopenReason: '',
            openReopen() { this.secReopenReason = ''; this.secReopenOpen = true; },
            async doReopen() {
                if (!this.secReopenReason.trim()) return;
                const done = await this.secPost('/reopen', { reason: this.secReopenReason.trim() });
                if (done) { this.secReopenOpen = false; if (this.rosterData) this.openRoster(this.rosterData.id); }
            },

            /* ---- Create Section -------------------------------------------
             | Grade Level → Strand (Senior High only) → Section Name →
             | Class Adviser (optional) → Capacity Limit, then a live preview.
             |
             | The school year is not a field. It comes from the active year and
             | is shown in the header, so a section cannot be filed under a year
             | somebody mistyped into a form.
             |
             | Everything checked here is checked again by the server. This is
             | the courtesy that tells the Registrar which input is wrong before
             | they press the button; SectioningController::store() is what
             | actually decides.
             */
            secNew: { grade_level: '', strand: '', name: '', adviser_id: '', capacity: '' },
            secAdviserOpen: false,
            secAdviserQuery: '',
            secServerErrors: {},

            get secForm() { return this.sectioningForm; },

            openNewSection() {
                if (this.secLocked) { this.flash('Sectioning is finalized — reopen it to add a section.'); return; }
                this.secNew = {
                    grade_level: '', strand: '', name: '', adviser_id: '',
                    capacity: String(this.secForm.capacity_default),
                };
                this.secAdviserOpen = false;
                this.secAdviserQuery = '';
                this.secServerErrors = {};
                this.secNewOpen = true;
            },

            toggleSecAdviserDropdown() {
                this.secAdviserOpen = !this.secAdviserOpen;
                this.secAdviserQuery = '';
                if (this.secAdviserOpen) {
                    this.$nextTick(() => {
                        if (this.$refs.secAdviserSearch) this.$refs.secAdviserSearch.focus();
                    });
                }
            },

            selectSecAdviser(id) {
                this.secNew.adviser_id = id;
                this.secAdviserOpen = false;
                this.secAdviserQuery = '';
            },

            get secAdviserSelectedLabel() {
                const adviser = (this.adviserOptions || []).find(a => String(a.id) === String(this.secNew.adviser_id));
                return adviser ? adviser.label : 'Unassigned';
            },

            // Senior High streams by strand; nothing else does. Driven by the
            // same config list AcademicTerm reads, so the form and the endpoint
            // cannot disagree about which grades stream.
            get secNeedsStrand() {
                return this.secForm.strand_grades.includes(this.secNew.grade_level);
            },

            secBandSuffix(grade) {
                const n = parseInt(String(grade).replace(/\D+/g, ''), 10);
                if (n >= 11) return '  ·  Senior High';
                if (n >= 7) return '  ·  Junior High';
                return '  ·  Elementary';
            },

            /* Advisers, with the ones who actually take this grade first.
             *
             * Nobody is filtered out. Schools reassign teachers mid-year, cover
             * absences, and run small cohorts where one adviser holds two
             * levels — refusing those would make the unusual case impossible
             * rather than making the usual one obvious. A teacher outside the
             * grade is sorted below and marked, and the Registrar still
             * decides.
             *
             * A teacher with no grades recorded counts as appropriate: the
             * field was added after the staff were, and dropping every existing
             * teacher to the bottom would be worse than not sorting them yet.
             */
            secAdviserSuits(adviser, grade) {
                if (!grade) return true;
                const teaches = adviser.teaches || [];
                return teaches.length === 0 || teaches.includes(grade);
            },

            get secAdviserMatches() {
                const q = this.secAdviserQuery.trim().toLowerCase();
                const grade = this.secNew.grade_level;
                const all = (this.adviserOptions || []).map(a => ({ ...a, suits: this.secAdviserSuits(a, grade) }));
                const matched = q ? all.filter(a => (a.label || '').toLowerCase().includes(q)) : all;

                return grade ? [...matched].sort((a, b) => (b.suits === true) - (a.suits === true)) : matched;
            },

            get secAdviserOffGradeCount() {
                return this.secNew.grade_level ? this.secAdviserMatches.filter(a => !a.suits).length : 0;
            },

            /* ---- Live preview ---- */

            // Matches Section::displayName() exactly, so the preview never
            // promises a name the created section won't actually carry.
            get secPreviewName() {
                if (!this.secNew.grade_level) return 'Choose a grade level to preview';
                const name = this.secNew.name.trim();
                const base = this.secNew.grade_level + ' — ' + (name || '…');
                return (this.secNeedsStrand && this.secNew.strand) ? base + ' ' + this.secNew.strand : base;
            },
            get secPreviewMeta() {
                const bits = ['S.Y. ' + this.secForm.academic_year];
                const cap = parseInt(this.secNew.capacity, 10);
                if (Number.isInteger(cap) && cap > 0) bits.push('0 / ' + cap + ' learners');
                const adviser = (this.adviserOptions || []).find(a => String(a.id) === String(this.secNew.adviser_id));
                bits.push(adviser ? adviser.label : 'No adviser yet');
                return bits.join('  ·  ');
            },

            /* ---- Validation, reported beside the field it belongs to ---- */

            get secErrors() {
                const e = { ...this.secServerErrors };
                const n = this.secNew;

                if (this.secTouched.grade_level && !n.grade_level) e.grade_level = 'Choose a grade level.';
                if (this.secTouched.strand && this.secNeedsStrand && !n.strand) e.strand = 'Senior High sections are created per strand — choose one.';
                if (this.secTouched.name && !n.name.trim()) e.name = 'Give the section a name.';

                if (this.secTouched.capacity) {
                    // Number() rather than a digits-only pattern: a number input
                    // hands back -3 and 30.5 as strings the pattern rejects
                    // wholesale, and the Registrar is then told a negative
                    // number is not a whole number, which is not the problem
                    // they have.
                    const raw = String(n.capacity).trim();
                    const cap = Number(raw);
                    if (raw === '') e.capacity = 'Set a capacity limit.';
                    else if (!Number.isInteger(cap)) e.capacity = 'The capacity limit must be a whole number.';
                    else if (cap < this.secForm.capacity_min) e.capacity = 'The capacity limit must be at least ' + this.secForm.capacity_min + ' — a section cannot be finalized until it reaches ' + this.secForm.min_students + ' learners.';
                    else if (cap > this.secForm.capacity_max) e.capacity = 'The capacity limit cannot exceed ' + this.secForm.capacity_max + '.';
                }

                return e;
            },

            // A field only reports a problem once the Registrar has touched it
            // or tried to submit — the same gate the admission form uses, so an
            // untouched form is not a wall of red.
            get secTouched() {
                return {
                    grade_level: this.secAttempted || !!this.secNew.grade_level,
                    strand: this.secAttempted || !!this.secNew.strand,
                    name: this.secAttempted || !!this.secNew.name,
                    capacity: this.secAttempted || String(this.secNew.capacity).trim() !== '',
                };
            },
            secAttempted: false,

            get secNewValid() {
                const n = this.secNew;
                const cap = Number(String(n.capacity).trim());
                if (!n.grade_level || !n.name.trim() || !Number.isInteger(cap)) return false;
                if (cap < this.secForm.capacity_min || cap > this.secForm.capacity_max) return false;
                return !this.secNeedsStrand || !!n.strand;
            },

            async submitNewSection() {
                this.secAttempted = true;
                this.secServerErrors = {};
                if (!this.secNewValid) return;

                const done = await this.secPost('/sections', {
                    grade_level: this.secNew.grade_level,
                    // Never sent for a grade that does not stream — the server
                    // refuses one there, and so should the form.
                    strand: this.secNeedsStrand ? this.secNew.strand : null,
                    name: this.secNew.name.trim(),
                    adviser_id: this.secNew.adviser_id || null,
                    capacity: Number(this.secNew.capacity),
                }, 'POST', true);

                if (done) {
                    this.secNewOpen = false;
                    this.secAttempted = false;
                } else if (this.secLastErrors) {
                    // Field-keyed, so each message lands beside its own input
                    // rather than in a toast the Registrar has to map back.
                    this.secServerErrors = Object.fromEntries(
                        Object.entries(this.secLastErrors).map(([k, v]) => [k, Array.isArray(v) ? v[0] : v])
                    );
                }
            },

            createSection(payload) { return this.secPost('/sections', payload); },

            // ---- Edit section (name / capacity / adviser)
            secEditOf: null,
            secEditName: '',
            secEditCap: '',
            secEditAdviser: '',
            openEditSection(sec) {
                if (this.secLocked) { this.flash('Sectioning is finalized — reopen it to edit sections.'); return; }
                this.secEditOf = sec;
                this.secEditName = sec.short_name || sec.name;
                this.secEditCap = String(sec.capacity != null ? sec.capacity : sec.cap);
                this.secEditCapWas = this.secEditCap;
                this.$nextTick(() => { this.secEditAdviser = sec.adviser_id ? String(sec.adviser_id) : ''; });
            },
            closeEditSection() { this.secEditOf = null; this.secEditConfirmDelete = false; },

            get secEditAssigned() {
                if (!this.secEditOf) return 0;
                return this.secEditOf.counts ? this.secEditOf.counts.enrolled : (this.secEditOf.roster || []).length;
            },
            get secEditCapTooLow() {
                if (!this.secEditOf) return false;
                return this.secEditCap !== '' && Number(this.secEditCap) < this.secEditAssigned;
            },

            /* The floor here is this section's own finalize minimum, not the
             * school-wide one, mirroring SectioningController::update() — a
             * section carrying a deliberate min_students override for a small
             * strand cohort may legitimately be sized to match it. */
            get secEditCapMin() {
                const own = this.secEditOf && this.secEditOf.min_students ? Number(this.secEditOf.min_students) : this.secForm.min_students;
                return Math.max(this.secForm.capacity_min, own || 0);
            },
            get secEditCapMax() { return this.secForm.capacity_max; },
            secEditCapWas: '',
            get secEditCapChanged() { return String(this.secEditCap).trim() !== String(this.secEditCapWas).trim(); },

            /* Only a capacity the Registrar actually typed is held to the
             * 20-30 policy. A section created under older bounds must not
             * block a rename or an adviser change over a figure nobody
             * touched — the bound is a rule about new values, not a lock on
             * every edit to an existing row. */
            get secEditCapOutOfBounds() {
                if (!this.secEditOf || this.secEditCap === '' || !this.secEditCapChanged) return false;
                const cap = Number(this.secEditCap);
                return !Number.isInteger(cap) || cap < this.secEditCapMin || cap > this.secEditCapMax;
            },

            /* ---- Delete Section -------------------------------------------
             | The same endpoint the finalize modal Dissolve only uses. The
             | learners are never deleted with it: they go back to the
             | unassigned pool, which is what the confirmation says in as many
             | words, with the count, before the Registrar commits.
             */
            secEditConfirmDelete: false,
            secEditDeleting: false,
            async deleteSection() {
                if (!this.secEditOf) return;
                this.secEditDeleting = true;
                const id = this.secEditOf.id;
                const done = await this.secPost('/sections/' + id, {}, 'DELETE');
                this.secEditDeleting = false;
                if (done) {
                    this.closeEditSection();
                    if (this.rosterData && this.rosterData.id === id) this.rosterData = null;
                    this.secFinalizeIssues = this.secBlockers && this.secBlockers.blocked ? this.secBlockers : null;
                }
            },
            async doEditSection() {
                if (!this.secEditOf || this.secEditCapTooLow || this.secEditCapOutOfBounds) return;
                const payload = {
                    name: this.secEditName.trim(),
                    adviser_id: this.secEditAdviser ? Number(this.secEditAdviser) : null,
                };
                // Omitted when untouched, so the server never re-validates a
                // legacy figure the Registrar did not set.
                if (this.secEditCapChanged) payload.capacity = Number(this.secEditCap);

                const done = await this.secPost('/sections/' + this.secEditOf.id, payload, 'PATCH');
                if (done) {
                    const id = this.secEditOf.id;
                    this.closeEditSection();
                    if (this.rosterData && this.rosterData.id === id) await this.openRoster(id);
                }
            },
            // student profile drawer (shared across tabs)
            recOpen: false,
            recTab: 1,
            recMoreOpen: false,
            get recInitials() {
                return String(this.recData?.header?.name || '').trim().split(/[\s,]+/)
                    .filter(Boolean).slice(0, 2).map(part => part.charAt(0)).join('');
            },
            get recDocsAlert() {
                return (this.recData?.documents || []).some(document => document.hard_copy?.label !== 'Received');
            },
            get recClearanceAlert() {
                return (this.recData?.clearance || []).some(item => item.status !== 'cleared');
            },
            nameClean(value) {
                return String(value || '').split(',').map(part => part.trim()).filter(Boolean).join(', ');
            },
            titleCase(value) {
                const acronyms = new Set(['STEM', 'ABM', 'HUMSS', 'ICT', 'TVL', 'SHS', 'JHS', 'LRN', 'SF10', 'PSA', 'ESC', 'QVA']);
                return String(value || '').toLocaleLowerCase().replace(/\b[\p{L}\p{N}]+\b/gu, word => {
                    const upper = word.toLocaleUpperCase();
                    if (acronyms.has(upper) || /^[ivx]+$/i.test(word) || /^[a-z]$/i.test(word)) return upper;
                    return word.charAt(0).toLocaleUpperCase() + word.slice(1);
                });
            },
            async copyRecordValue(value) {
                await navigator.clipboard.writeText(String(value || ''));
                this.flash('Copied');
            },

            /*
             | CLEARANCE SIGN-OFF — monitoring and consolidation only.
             |
             | Six preceding offices (Accounting, Registrar, Canteen, Guidance,
             | Library, Class Adviser) sign in any order; the School Head signs
             | last and only once all six have. Each department moves its own
             | row from its own portal, and this screen reflects that — there is
             | no toggle here and no endpoint behind one.
             */
            clearanceData: {{ Illuminate\Support\Js::from($clearanceRaw) }},
            clearanceQuery: '',
            clearanceSection: 'All sections',
            clearanceGrade: 'All grades',
            clearanceStrand: 'All strands',
            clearanceStateFilter: 'All',
            clearanceOpenId: null,

            get clearancePreceding() { return this.clearanceData.preceding; },
            get clearanceFinal() { return this.clearanceData.final; },
            get clearanceTally() { return this.clearanceData.tally; },
            get clearanceStats() { return this.clearanceData.stats; },
            get clearanceFilters() { return this.clearanceData.filters; },
            get clearancePrecedingCount() { return this.clearanceData.preceding_count; },
            get clearanceTotalCount() { return this.clearanceData.total_count; },

            // The strand filter is Senior High only, so it is hidden entirely
            // unless the grade filter is on an SHS grade (or still on All and
            // the roster actually has strands in it).
            get clearanceShowStrand() {
                if (!this.clearanceFilters.strands.length) return false;
                if (this.clearanceGrade === 'All grades') return true;
                return this.clearanceFilters.shs_levels.includes(this.clearanceGrade);
            },

            get clearanceVisible() {
                const q = this.clearanceQuery.trim().toLowerCase();
                return this.clearanceData.rows.filter(r => {
                    if (this.clearanceSection !== 'All sections' && r.section !== this.clearanceSection) return false;
                    if (this.clearanceGrade !== 'All grades' && r.grade_level !== this.clearanceGrade) return false;
                    if (this.clearanceShowStrand && this.clearanceStrand !== 'All strands' && r.strand !== this.clearanceStrand) return false;
                    if (this.clearanceStateFilter !== 'All' && r.state !== this.clearanceStateFilter.toUpperCase()) return false;
                    if (!q) return true;
                    return r.name.toLowerCase().includes(q)
                        || (r.student_no || '').toLowerCase().includes(q)
                        || (r.level_label || '').toLowerCase().includes(q);
                });
            },
            get clearanceCountLabel() {
                return this.clearanceVisible.length + ' of ' + this.clearanceData.rows.length + ' learners';
            },

            findClearance(id) { return this.clearanceData.rows.find(r => r.id === id) || null; },
            get clearanceDrawer() { return this.clearanceOpenId ? this.findClearance(this.clearanceOpenId) : null; },
            openClearance(r) { this.clearanceOpenId = r.id; },
            closeClearance() { this.clearanceOpenId = null; },

            async syncClearance() {
                const data = await this.syncGet('{{ route('registrar.sync.clearance') }}');
                if (!data) return false;
                this.clearanceData = data;
                return true;
            },

            async syncSettings() {
                const data = await this.syncGet('{{ route('registrar.settings.index') }}');
                if (!data || !data.settings) return false;
                this.setData = data.settings;
                this.setLoadCalendar();
                this.setLoadOnsite();
                return true;
            },

            // document requests
            reqTab: 0,
            reqQFilter: 'All',
            docMatrixPinned: false,
            docMatrixHover: false,
            get docMatrixOpen() { return this.docMatrixPinned || this.docMatrixHover; },
            toggleDocMatrix() { this.docMatrixPinned = !this.docMatrixPinned; },
            reqModalOpen: false,
            reqModalReq: true,
            toast: '',
            toastTimer: null,
            toastKind: 'success',
            flash(msg, kind = 'success') {
                this.toast = msg;
                this.toastKind = kind;
                clearTimeout(this.toastTimer);
                this.toastTimer = setTimeout(() => { this.toast = ''; }, 2600);
            },

            /* ================== DOCUMENT REQUESTS ======================
             | Three workflows, and they are not variations of each other:
             |
             |   Learner Requests  a family asks MMSC for a document
             |   Outbound          MMSC asks another school for a record
             |   Inbound           another school asks MMSC for a record
             |
             | Direction is read from MMSC's own position throughout, so
             | Outbound is an outgoing *request* — the records travel back the
             | other way. All three are real; every mutation answers with the
             | whole re-derived queue, so nothing here guesses at new state.
             */
            docQueue: {{ Illuminate\Support\Js::from($docRequestsRaw) }},
            transfers: {{ Illuminate\Support\Js::from($recordTransfersRaw) }},
            docBusy: false,

            get lrqFilters() { return this.docQueue.filters; },
            get lrqRows() {
                const f = this.reqQFilter;
                return this.docQueue.rows.filter(r => {
                    if (f === 'Issued') return r.closed;
                    if (r.closed) return false;
                    if (f === 'Ready') return r.releasable;
                    if (f === 'OnHold') return r.blocked;
                    if (f === 'Waiting') return r.waiting;
                    return true;
                });
            },
            lrqFind(id) { return this.docQueue.rows.find(r => r.id === id); },

            /* The status cell. Four outcomes, and the difference between the
             | middle two matters: an office that has not answered yet has not
             | refused anything, and calling that 'on hold' sends a family to
             | settle a debt they do not have. */
            lrqStatus(r) {
                if (r.closed) {
                    return { dot: '#94a3b8', fg: '#64748b', label: r.status_label,
                        sub: r.released_to ? ('Released to ' + r.released_to.toLowerCase() + ' · ' + (r.released_on || '')) : '' };
                }
                if (r.blocked) {
                    return { dot: '#dc2626', fg: '#b91c1c',
                        label: r.holds.length + (r.holds.length === 1 ? ' Pending Hold' : ' Pending Holds'),
                        sub: 'Missing ' + r.holds[0].label + (r.holds.length > 1 ? ' +' + (r.holds.length - 1) + ' more' : '') };
                }
                if (r.waiting) {
                    return { dot: '#f59e0b', fg: '#a16207', label: 'Awaiting Clearance', sub: r.clearance_note };
                }
                return { dot: '#16a34a', fg: '#15803d', label: 'All Cleared',
                    sub: r.overridden ? 'Cleared by override' : r.clearance_note };
            },

            async docPost(path, payload) {
                if (this.docBusy) return null;
                this.docBusy = true;
                try {
                    const res = await fetch('{{ url('registrar/document-requests') }}' + path, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(payload || {}),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.status === 422) {
                        this.flash(Object.values(data.errors || {}).flat()[0] || 'That could not be saved.');
                        return null;
                    }
                    if (!res.ok) { this.flash(data.message || 'Something went wrong.'); return null; }
                    this.docQueue = data.queue;
                    if (data.message) this.flash(data.message);
                    return data;
                } catch (e) {
                    this.flash('Network error — check your connection and try again.');
                    return null;
                } finally { this.docBusy = false; }
            },

            lrqHoldsOpen: null,
            lrqOverrideOpen: null,
            lrqOverrideReason: '',
            lrqNotifyOpen: null,
            lrqNotifyMessage: '',
            lrqReleaseOpen: null,
            lrqReleaseTo: 'Student',
            get lrqReleaseTargets() { return this.docQueue.release_targets; },

            openLrqHolds(id) { this.lrqHoldsOpen = id; },
            openLrqOverrideFromHolds() { this.lrqOverrideOpen = this.lrqHoldsOpen; this.lrqHoldsOpen = null; this.lrqOverrideReason = ''; },
            openLrqOverride(id) { this.lrqOverrideOpen = id; this.lrqOverrideReason = ''; },
            openLrqNotify(id) {
                this.lrqNotifyOpen = id;
                const r = this.lrqFind(id);
                this.lrqNotifyMessage = r
                    ? ('Hi, this is the Registrar\'s Office. Your requested ' + r.doc + ' for ' + r.learner + ' is being processed. We will let you know once it is ready for release.')
                    : '';
            },
            openLrqRelease(id) { this.lrqReleaseOpen = id; this.lrqReleaseTo = 'Student'; },

            get lrqHoldsReq() { return this.lrqFind(this.lrqHoldsOpen) || {}; },
            get lrqOverrideReq() { return this.lrqFind(this.lrqOverrideOpen) || {}; },
            get lrqNotifyReq() { return this.lrqFind(this.lrqNotifyOpen) || {}; },
            get lrqReleaseReq() { return this.lrqFind(this.lrqReleaseOpen) || {}; },
            get lrqOverrideValid() { return (this.lrqOverrideReason || '').trim().length >= 10; },

            async confirmLrqOverride() {
                if (!this.lrqOverrideOpen || !this.lrqOverrideValid) return;
                const done = await this.docPost('/' + this.lrqOverrideOpen + '/override', { reason: this.lrqOverrideReason.trim() });
                if (done) { this.lrqOverrideOpen = null; this.lrqOverrideReason = ''; }
            },
            async confirmLrqNotify() {
                if (!this.lrqNotifyOpen) return;
                const done = await this.docPost('/' + this.lrqNotifyOpen + '/notify', { message: this.lrqNotifyMessage.trim() || null });
                if (done) this.lrqNotifyOpen = null;
            },
            async confirmLrqRelease() {
                if (!this.lrqReleaseOpen) return;
                const done = await this.docPost('/' + this.lrqReleaseOpen + '/release', { released_to: this.lrqReleaseTo });
                if (done) this.lrqReleaseOpen = null;
            },
            async markLrqClaimed(id) { await this.docPost('/' + id + '/claim', {}); },
            async startLrqTransfer(id) { await this.docPost('/' + id + '/start-transfer', {}); },

            /* ---------------- OUTBOUND — we are requesting --------------- */
            get outboundRows() { return this.transfers.outbound.rows; },
            get outboundOverdue() { return this.transfers.outbound.overdue; },
            get transferDocOptions() { return this.transfers.documents; },
            get transferMethods() { return this.transfers.methods; },
            get outboundReasons() { return this.transfers.reasons; },
            get transferLearners() { return this.transfers.learners; },

            async transferPost(path, payload, asForm = false) {
                if (this.docBusy) return null;
                this.docBusy = true;
                try {
                    const opts = {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json',
                        },
                    };
                    if (asForm) {
                        opts.body = payload;
                    } else {
                        opts.headers['Content-Type'] = 'application/json';
                        opts.body = JSON.stringify(payload || {});
                    }
                    const res = await fetch('{{ url('registrar/record-transfers') }}' + path, opts);
                    const data = await res.json().catch(() => ({}));
                    if (res.status === 422) {
                        this.flash(Object.values(data.errors || {}).flat()[0] || 'That could not be saved.');
                        return null;
                    }
                    if (!res.ok) { this.flash(data.message || 'Something went wrong.'); return null; }
                    this.transfers = data.transfers;
                    if (data.message) this.flash(data.message);
                    return data;
                } catch (e) {
                    this.flash('Network error — check your connection and try again.');
                    return null;
                } finally { this.docBusy = false; }
            },

            newOutboundOpen: false,
            noLearner: '', noSchool: '', noAddress: '', noContact: '', noEmail: '', noPhone: '',
            noReason: 'Transfer in', noMethod: 'email', noNote: '', noDocs: {}, noSendNow: true,
            openNewOutbound() {
                this.newOutboundOpen = true;
                this.noLearner = this.transferLearners.length ? String(this.transferLearners[0].id) : '';
                this.noSchool = ''; this.noAddress = ''; this.noContact = ''; this.noEmail = ''; this.noPhone = '';
                this.noReason = this.outboundReasons[0] || 'Transfer in';
                this.noMethod = 'email'; this.noNote = ''; this.noDocs = { sf10: true }; this.noSendNow = true;
            },
            closeNewOutbound() { this.newOutboundOpen = false; },
            toggleNoDoc(key) { this.noDocs[key] = !this.noDocs[key]; },
            get noSelectedDocs() { return Object.keys(this.noDocs).filter(k => this.noDocs[k]); },
            get noValid() { return !!(this.noLearner && (this.noSchool || '').trim() && this.noSelectedDocs.length); },
            get noSubmitLabel() { return this.noSendNow ? 'Create & send request' : 'Save as draft'; },
            async createNewOutbound() {
                if (!this.noValid) return;
                const targetId = Number(this.noLearner);
                const done = await this.transferPost('/outbound', {
                    student_id: targetId,
                    reason: this.noReason,
                    school_name: this.noSchool.trim(),
                    school_address: this.noAddress.trim() || null,
                    contact_person: this.noContact.trim() || null,
                    contact_email: this.noEmail.trim() || null,
                    contact_phone: this.noPhone.trim() || null,
                    documents: this.noSelectedDocs,
                    method: this.noMethod,
                    notes: this.noNote.trim() || null,
                    send_now: this.noSendNow,
                });
                if (!done) return;
                this.newOutboundOpen = false;
                // The Student Records drawer that opened this modal (the
                // Create SF10 Request button) is showing sf10_status as it
                // stood before the request existed — refresh it in place
                // rather than leave it stale until the Registrar closes and
                // reopens the record.
                if (this.recData && this.recData.header.id === targetId) await this.refreshRecord();
            },
            async sendOutbound(id) { await this.transferPost('/' + id + '/send', {}); },
            async verifyOutbound(id) { await this.transferPost('/' + id + '/verify', {}); },
            async closeTransfer(id) { await this.transferPost('/' + id + '/close', {}); },

            // Opens the same New outbound request modal every other request
            // goes through — this is a shortcut that pre-fills it, not a
            // second way to create one.
            createSf10Request(id) {
                this.openNewOutbound();
                this.noLearner = String(id);
                this.noDocs = { sf10: true };
                this.noReason = 'Transfer in';
            },
            viewSf10Request() {
                this.closeRecord();
                this.activeTab = 'requests';
                this.reqTab = 1;
            },

            // Follow-up drawer. Every chase is logged with its channel and what
            // came of it — that log is the only evidence the work happened.
            followupOf: null,
            fuChannel: 'Email', fuOutcome: '', fuNote: '',
            openFollowup(id) { this.followupOf = id; this.fuChannel = 'Email'; this.fuOutcome = ''; this.fuNote = ''; },
            closeFollowup() { this.followupOf = null; },
            get followupRow() { return this.outboundRows.find(o => o.id === this.followupOf) || {}; },
            get fuValid() { return (this.fuNote || '').trim().length >= 3; },
            async logFollowup() {
                if (!this.followupOf || !this.fuValid) return;
                const done = await this.transferPost('/' + this.followupOf + '/follow-up', {
                    channel: this.fuChannel, outcome: this.fuOutcome.trim() || null, note: this.fuNote.trim(),
                });
                if (done) { this.fuNote = ''; this.fuOutcome = ''; }
            },

            // Receiving a record and verifying it are two acts: an envelope
            // turning up is not the same as the history being confirmed.
            confirmReceiveOf: null,
            recvFile: null,
            recvDragOver: false,
            openConfirmReceive(id) { this.confirmReceiveOf = id; this.recvFile = null; this.recvDragOver = false; },
            closeConfirmReceive() { this.confirmReceiveOf = null; this.recvFile = null; },
            onRecvDrop(e) { e.preventDefault(); this.recvDragOver = false; const f = e.dataTransfer?.files?.[0]; if (f) this.recvFile = f; },
            onRecvFile(e) { const f = e.target.files?.[0]; if (f) this.recvFile = f; },
            clearRecvFile(e) { e.preventDefault(); e.stopPropagation(); this.recvFile = null; },
            get confirmReceiveRow() { return this.outboundRows.find(o => o.id === this.confirmReceiveOf) || {}; },
            async doConfirmReceive() {
                if (!this.confirmReceiveOf) return;
                const body = new FormData();
                if (this.recvFile) body.append('attachment', this.recvFile);
                const done = await this.transferPost('/' + this.confirmReceiveOf + '/received', body, true);
                if (done) { this.confirmReceiveOf = null; this.recvFile = null; }
            },

            /* ---------------- INBOUND — requested from us ---------------- */
            inboundFilter: 'All',
            get inboundRows() {
                const f = this.inboundFilter;
                return this.transfers.inbound.rows.filter(i => {
                    if (f === 'Closed') return i.closed;
                    if (i.closed) return false;
                    if (f === 'Blocked') return i.blocked;
                    if (f === 'Clear') return !i.blocked;
                    return true;
                });
            },
            get inboundFilters() { return this.transfers.inbound.filters; },
            get inboundEmpty() { return this.inboundRows.length === 0; },

            logInboundOpen: false,
            liLearner: '', liSchool: '', liContact: '', liEmail: '', liPhone: '',
            liDocs: {}, liDate: '', liNote: '', liFile: null,
            openLogInbound() {
                this.logInboundOpen = true;
                this.liLearner = this.transferLearners.length ? String(this.transferLearners[0].id) : '';
                this.liSchool = ''; this.liContact = ''; this.liEmail = ''; this.liPhone = '';
                this.liDocs = { sf10: true };
                this.liDate = new Date().toISOString().slice(0, 10);
                this.liNote = ''; this.liFile = null;
            },
            closeLogInbound() { this.logInboundOpen = false; },
            toggleLiDoc(key) { this.liDocs[key] = !this.liDocs[key]; },
            get liSelectedDocs() { return Object.keys(this.liDocs).filter(k => this.liDocs[k]); },
            onLiDrop(e) { e.preventDefault(); const f = e.dataTransfer?.files?.[0]; if (f) this.liFile = f; },
            onLiFile(e) { const f = e.target.files?.[0]; if (f) this.liFile = f; },
            clearLiFile(e) { e.preventDefault(); e.stopPropagation(); this.liFile = null; },
            // The receiving school's official request is what authorises the
            // transfer, so it is required rather than optional.
            get liValid() { return !!(this.liLearner && (this.liSchool || '').trim() && this.liSelectedDocs.length && this.liFile); },
            async createLogInbound() {
                if (!this.liValid) return;
                const body = new FormData();
                body.append('student_id', this.liLearner);
                body.append('school_name', this.liSchool.trim());
                if (this.liContact.trim()) body.append('contact_person', this.liContact.trim());
                if (this.liEmail.trim()) body.append('contact_email', this.liEmail.trim());
                if (this.liPhone.trim()) body.append('contact_phone', this.liPhone.trim());
                this.liSelectedDocs.forEach(d => body.append('documents[]', d));
                body.append('received_at', this.liDate);
                if (this.liNote.trim()) body.append('notes', this.liNote.trim());
                body.append('attachment', this.liFile);
                const done = await this.transferPost('/inbound', body, true);
                if (done) this.logInboundOpen = false;
            },

            async prepareInbound(id) { await this.transferPost('/' + id + '/prepare', {}); },
            async acknowledgeInbound(id) { await this.transferPost('/' + id + '/acknowledge', {}); },

            clearHoldOpen: null,
            get clearHoldInfo() {
                const r = this.transfers.inbound.rows.find(i => i.id === this.clearHoldOpen);
                return r ? { learner: r.learner, note: r.hold_note, offices: r.hold_offices || [] } : { learner: '', note: '', offices: [] };
            },

            sf10ReleaseOpen: null,
            srMethod: '', srReleasedTo: '', srNote: '',
            openSf10Release(id) { this.sf10ReleaseOpen = id; this.srMethod = 'sealed'; this.srReleasedTo = ''; this.srNote = ''; },
            closeSf10Release() { this.sf10ReleaseOpen = null; },
            get sf10ReleaseRow() { return this.transfers.inbound.rows.find(i => i.id === this.sf10ReleaseOpen) || {}; },
            get srValid() { return !!((this.srMethod || '').trim() && (this.srReleasedTo || '').trim()); },
            async confirmSf10Release() {
                if (!this.sf10ReleaseOpen || !this.srValid) return;
                const done = await this.transferPost('/' + this.sf10ReleaseOpen + '/release', {
                    release_method: this.srMethod, released_to: this.srReleasedTo.trim(), release_note: this.srNote.trim() || null,
                });
                if (done) this.sf10ReleaseOpen = null;
            },
            onInboundAction(row) {
                if (row.closed) return;
                if (row.blocked) { this.clearHoldOpen = row.id; return; }
                if (row.status === 'logged') { this.prepareInbound(row.id); return; }
                if (row.status === 'transmitted') { this.acknowledgeInbound(row.id); return; }
                if (row.status === 'acknowledged') { this.closeTransfer(row.id); return; }
                this.openSf10Release(row.id);
            },
            inboundActionLabel(row) {
                if (row.closed) return 'Closed';
                if (row.blocked) return 'Blocked by clearance';
                if (row.status === 'logged') return 'Verify & prepare';
                if (row.status === 'transmitted') return 'Record acknowledgment';
                if (row.status === 'acknowledged') return 'Close request';
                return 'Log Release';
            },

            // settings
            setTab: 1,

            /* ====================== STUDENT RECORDS ======================
             | Real data. Every status axis is its own column and its own
             | filter — Enrollment Status, Current Student Status, Enrollment
             | Type and EOSY Status answer four different questions, and a
             | single combined chip could only ever be right about one.
             */
            recordsRows: {{ Illuminate\Support\Js::from($recordsRaw['rows']) }},
            recordsGrades: {{ Illuminate\Support\Js::from($recordsRaw['grades']) }},
            recordsSections: {{ Illuminate\Support\Js::from($recordsRaw['sections']) }},
            recordsEnrollmentStatuses: {{ Illuminate\Support\Js::from($recordsRaw['enrollment_statuses']) }},
            recordsStudentStatuses: {{ Illuminate\Support\Js::from($recordsRaw['student_statuses']) }},
            recordsEosyStatuses: {{ Illuminate\Support\Js::from($recordsRaw['eosy_statuses']) }},
            recordsSf10Statuses: {{ Illuminate\Support\Js::from($recordsRaw['sf10_statuses']) }},

            recordsQuery: '',
            recordsGrade: 'All grade levels',
            recordsSection: 'All sections',
            recordsEnrollment: 'All',
            recordsStudentStatus: 'All',
            recordsBusy: false,

            /*
             * The Dashboard's own figures, read live off Student Records'
             * `recordsRows` — the same dataset, the same field, so the two
             * screens can never disagree and both update the moment
             * `registrar:student-records` fires. Every row's enrollment_status
             * is one of exactly two values, so enrolled is just the row
             * count; the old server-rendered stat only counted admission
             * applications and silently missed every batch-imported learner.
             */
            get totalEnrolledCount() { return this.recordsRows.length; },
            get temporarilyEnrolledCount() {
                return this.recordsRows.filter(r => r.enrollment_status === 'Temporarily Enrolled').length;
            },

            /**
             * A conic-gradient donut's cumulative percentage stops, computed
             * the same way the (now removed) server-side version was — kept
             * here rather than per-caller so Enrollment Status and Student
             * Status can't drift onto two different rounding rules.
             */
            statusChart(rows, palette, keyOf) {
                const total = rows.length;
                let cursor = 0;
                const slices = [];
                const stops = [];
                palette.forEach(p => {
                    const count = rows.filter(r => keyOf(r) === p.key).length;
                    if (!count) return;
                    const pct = total ? Math.round((count / total) * 1000) / 10 : 0;
                    slices.push({ color: p.color, label: p.label, value: count, pct: pct + '%' });
                    stops.push(p.color + ' ' + cursor + '% ' + (cursor + pct) + '%');
                    cursor += pct;
                });
                return { total, slices, gradient: stops.length ? stops.join(', ') : '#e2e8f0 0% 100%' };
            },
            // Enrollment Status and Student Status are independent axes — see
            // the four-status-axes rule everywhere else in this portal — so
            // each gets its own chart rather than one list conflating them,
            // which is what this replaced.
            get enrollmentStatusChart() {
                return this.statusChart(this.recordsRows, [
                    { key: 'Officially Enrolled', label: 'Officially Enrolled', color: '#22c55e' },
                    { key: 'Temporarily Enrolled', label: 'Temporarily Enrolled', color: '#f29c35' },
                ], r => r.enrollment_status);
            },
            get studentStatusChart() {
                return this.statusChart(this.recordsRows, [
                    { key: 'Active', label: 'Active', color: '#22c55e' },
                    { key: 'Suspended', label: 'Suspended', color: '#eab308' },
                    { key: 'Transferred Out', label: 'Transferred Out', color: '#a855f7' },
                    { key: 'Withdrawn', label: 'Withdrawn', color: '#dc2626' },
                    { key: 'Dropped / NLPA', label: 'Dropped / NLPA', color: '#94a3b8' },
                ], r => r.student_status);
            },

            get recordsFiltered() {
                const q = this.recordsQuery.trim().toLowerCase();
                return this.recordsRows.filter(r => {
                    if (this.recordsGrade !== 'All grade levels' && r.grade_level !== this.recordsGrade) return false;
                    if (this.recordsSection !== 'All sections' && r.section !== this.recordsSection) return false;
                    if (this.recordsEnrollment !== 'All' && r.enrollment_status !== this.recordsEnrollment) return false;
                    if (this.recordsStudentStatus !== 'All' && r.student_status !== this.recordsStudentStatus) return false;
                    if (!q) return true;
                    return [r.student_no, r.lrn, r.name, r.section, r.grade_level]
                        .filter(Boolean).some(v => String(v).toLowerCase().includes(q));
                });
            },

            /*
             | Pagination for the master list.
             |
             | The controls were drawn and wired to nothing: a per-page select
             | that changed no state, and Prev / 1 / 2 / Next as decoration over
             | a table that rendered every filtered row. On a roster of forty
             | that reads as a short list; on a real one it reads as a Registrar
             | pressing Next and watching nothing happen.
             |
             | The page is CLAMPED rather than stored blindly — a filter that
             | narrows the list while the Registrar sits on page 4 must not
             | leave them staring at an empty table with no way back.
            */
            recordsPage: 1,
            recordsPerPage: 25,

            get recordsPageCount() {
                return Math.max(1, Math.ceil(this.recordsFiltered.length / this.recordsPerPage));
            },
            get recordsPageSafe() {
                return Math.min(Math.max(1, this.recordsPage), this.recordsPageCount);
            },
            get recordsPaged() {
                const start = (this.recordsPageSafe - 1) * this.recordsPerPage;
                return this.recordsFiltered.slice(start, start + this.recordsPerPage);
            },
            get recordsShowingFrom() {
                return this.recordsFiltered.length ? (this.recordsPageSafe - 1) * this.recordsPerPage + 1 : 0;
            },
            get recordsShowingTo() {
                return Math.min(this.recordsPageSafe * this.recordsPerPage, this.recordsFiltered.length);
            },
            /* At most five numbered buttons, centred on where you are. */
            get recordsPageWindow() {
                const total = this.recordsPageCount, cur = this.recordsPageSafe;
                let from = Math.max(1, cur - 2), to = Math.min(total, from + 4);
                from = Math.max(1, to - 4);
                const out = [];
                for (let p = from; p <= to; p++) out.push(p);
                return out;
            },
            recordsGoPage(p) {
                this.recordsPage = Math.min(Math.max(1, p), this.recordsPageCount);
            },
            setRecordsPerPage(n) {
                this.recordsPerPage = Number(n) || 25;
                this.recordsPage = 1;
            },

            // ---- One learner's record
            recData: null,
            async openRecord(studentId) {
                if (!studentId) return;
                this.recordsBusy = true;
                try {
                    const res = await fetch('{{ url('registrar/records/students') }}/' + studentId, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) { this.flash('That record could not be loaded.'); return; }
                    const data = await res.json();
                    this.recData = data.record;
                    this.recTab = 1;
                    this.recOpen = true;
                } catch (e) {
                    this.flash('Network error — check your connection and try again.');
                } finally { this.recordsBusy = false; }
            },
            // Re-fetches the currently open record in place, without the tab
            // reset openRecord() does — for a mutation raised from elsewhere
            // (an outbound SF10 request) that should update the drawer the
            // Registrar never left.
            async refreshRecord() {
                if (!this.recData) return;
                try {
                    const res = await fetch('{{ url('registrar/records/students') }}/' + this.recData.header.id, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (res.ok) this.recData = (await res.json()).record;
                } catch (e) { /* the drawer just keeps showing what it had */ }
            },
            /**
             * The mockup screens (Clearance, Year-End, Document Requests) still
             * carry fixture names with no learner behind them, so there is
             * nothing real to open from there.
             */
            openProfile() { this.flash('Open this learner from Student Records.'); },

            async recPost(path, payload, method = 'PATCH') {
                if (this.recordsBusy) return null;
                this.recordsBusy = true;
                try {
                    const res = await fetch('{{ url('registrar/records/students') }}/' + this.recData.header.id + path, {
                        method,
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(payload || {}),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.status === 422) {
                        this.flash(Object.values(data.errors || {}).flat()[0] || 'That could not be saved.');
                        return null;
                    }
                    if (!res.ok) { this.flash(data.message || 'Something went wrong.'); return null; }
                    this.recData = data.record;
                    this.recordsRows = data.records.rows;
                    this.recordsSections = data.records.sections;
                    if (data.message) this.flash(data.message);
                    return data;
                } catch (e) {
                    this.flash('Network error — check your connection and try again.');
                    return null;
                } finally { this.recordsBusy = false; }
            },
            /**
             * Multipart variant — the withdrawal's parent letter of intent is
             * a file, and a JSON body cannot carry one.
             */
            async recUpload(path, formData) {
                if (this.recordsBusy) return null;
                this.recordsBusy = true;
                try {
                    const res = await fetch('{{ url('registrar/records/students') }}/' + this.recData.header.id + path, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Accept': 'application/json',
                        },
                        body: formData,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (res.status === 422) {
                        this.flash(Object.values(data.errors || {}).flat()[0] || 'That could not be saved.');
                        return null;
                    }
                    if (!res.ok) { this.flash(data.message || 'Something went wrong.'); return null; }
                    this.recData = data.record;
                    this.recordsRows = data.records.rows;
                    if (data.message) this.flash(data.message);
                    return data;
                } catch (e) {
                    this.flash('Network error — check your connection and try again.');
                    return null;
                } finally { this.recordsBusy = false; }
            },

            // Sighting one of a batch-imported learner's own requirements —
            // the admission-sourced checklist is verified from Admission
            // Review instead, where its scan lives.
            toggleDirectDocument(docKey) { return this.recPost('/documents/verify', { doc_key: docKey }, 'POST'); },

            setStudentStatus(value) { return this.recPost('/student-status', { student_status: value }); },
            setEosyStatus(value) { return this.recPost('/eosy-status', { eosy_status: value }); },
            setPostSchoolStatus(value) { return this.recPost('/post-school-status', { post_school_status: value || null }); },
            setSf10Status(value) { return this.recPost('/sf10', { sf10_status: value }); },

            /* ---- Edit learner information ----
             | Name, sex and date of birth are what DepEd matches a learner on,
             | so a correction here is audited field by field with the value it
             | replaced and the Registrar's reason.
             */
            editOpen: false,
            editForm: {},
            editReasonChips: ['PSA name correction', 'LRN correction', 'Contact update', 'Address update'],
            editReasonChip: '',
            editReasonDetail: '',
            openEditInfo() {
                if (!this.recData) return;
                this.editForm = Object.assign({}, this.recData.editable);
                this.editReasonChip = '';
                this.editReasonDetail = '';
                this.editOpen = true;
            },
            closeEditInfo() { this.editOpen = false; },
            get editReason() {
                return [this.editReasonChip, this.editReasonDetail.trim()].filter(Boolean).join(' — ');
            },
            // Nothing to save until something actually differs and a reason is given.
            get editDirty() {
                if (!this.recData) return false;
                return Object.keys(this.editForm).some(k => (this.editForm[k] || '') !== (this.recData.editable[k] || ''));
            },
            get editCanSave() { return this.editDirty && this.editReason.length > 0 && !this.recordsBusy; },
            async saveEditInfo() {
                if (!this.editCanSave) return;
                const done = await this.recPost('/info', Object.assign({}, this.editForm, { reason: this.editReason }));
                if (done) this.closeEditInfo();
            },

            /* ---- Withdrawal ---- */
            wdOpen: false,
            wdDate: '',
            wdReason: '',
            wdDestination: '',
            wdLetter: null,
            openWithdrawal() {
                if (!this.recData) return;
                this.wdDate = this.recData.withdrawal.today;
                this.wdDestination = '';
                this.wdLetter = null;
                this.$nextTick(() => { this.wdReason = this.recData.withdrawal.reasons[0] || ''; });
                this.wdOpen = true;
            },
            closeWithdrawal() { this.wdOpen = false; this.wdLetter = null; },
            onWdLetter(e) { const f = e.target.files && e.target.files[0]; if (f) this.wdLetter = f; },
            get wdIsTransfer() {
                return this.recData && this.recData.withdrawal.transfer_reasons.includes(this.wdReason);
            },
            async submitWithdrawal() {
                if (!this.wdDate || !this.wdReason) return;
                const body = new FormData();
                body.append('effective_date', this.wdDate);
                body.append('reason', this.wdReason);
                if (this.wdDestination.trim()) body.append('destination_school', this.wdDestination.trim());
                if (this.wdLetter) body.append('letter', this.wdLetter);
                const done = await this.recUpload('/withdrawal', body);
                if (done) this.closeWithdrawal();
            },
            completeWithdrawal() { return this.recPost('/withdrawal/complete', {}, 'POST'); },
            wdCancelOpen: false,
            wdCancelReason: '',
            async doCancelWithdrawal() {
                if (!this.wdCancelReason.trim()) return;
                const done = await this.recPost('/withdrawal/cancel', { reason: this.wdCancelReason.trim() }, 'POST');
                if (done) { this.wdCancelOpen = false; this.wdCancelReason = ''; }
            },
            /* ===================== LEARNER BATCH IMPORT =====================
             | Real, and wired to Registrar\LearnerImportController.
             |
             | Every step round-trips to the server. The browser holds what the
             | Registrar is typing (mode, context, file) and the last result the
             | server returned; it never decides whether a row is valid, whether
             | a duplicate exists, or what the counters say. That is the whole
             | reason the preview can be trusted: it is the same validation the
             | commit re-runs against the live database.
             */
            impOpen: false,
            impStep: 1,
            impFile: '',
            impFileObject: null,
            impMode: 'new_intake',
            impDuplicatePolicy: 'skip',
            impEnrollmentStatus: 'temporarily_enrolled',
            impConfirmUpdates: false,
            impRowFilter: 'All',
            impBusy: false,
            impError: '',
            impResult: null,
            impBatchId: null,
            impBatchRef: '',
            impCommitted: '',
            impOptions: {{ Illuminate\Support\Js::from($importOptionsRaw) }},

            /* ==================== SETTINGS ====================
             | Five sections: School Year & Terms, Enrollment Periods,
             | Requirements, Notifications, My Profile.
             |
             | SETTINGS DEFINES RULES AND PERFORMS NO OPERATION. Nothing here
             | enrols a learner, assesses a peso or clears an office — it says
             | when the year runs, when each window is open, what documents are
             | asked for and which notices go out, and the other modules read
             | those answers to do their own work.
             |
             | Three things the old mockup carried are gone on purpose: fee and
             | surcharge rules (Accounting owns money), a financial tolerance
             | for re-enrollment (MMSC has approved no such policy), and a
             | global SF10 hard stop (that is a per-learner record question).
             */
            setData: {{ Illuminate\Support\Js::from($settingsRaw) }},
            setBusy: false,
            setErrors: {},
            setYearId: null,

            get setYear() {
                const years = this.setData.years || [];
                return years.find(y => y.id === this.setYearId) || years.find(y => y.id === this.setData.active_year_id) || years[0] || null;
            },

            // Draft copies of the two forms. Kept apart from setData so a
            // background refresh never overwrites what is being typed.
            setCal: { starts_on: '', ends_on: '', term_1_ends_on: '', term_2_ends_on: '', eosy_starts_on: '', eosy_ends_on: '' },
            setNewYear: '',
            setPeriodOf: null,
            setPeriodForm: { opens_on: '', closes_on: '', note: '' },
            setReqOpen: false,
            setReqForm: { doc_key: '', grade_level: '', applicant_type: '', is_required: true },
            setPwd: { current_password: '', password: '', password_confirmation: '' },
            onsiteForm: { period_start: '', period_end: '', daily_capacity: 20, working_days: [1, 2, 3, 4], lead_days: 7, date_choices: 3, reason: '' },
            onsiteWorkingDayOptions: [
                { value: 1, label: 'Monday' }, { value: 2, label: 'Tuesday' },
                { value: 3, label: 'Wednesday' }, { value: 4, label: 'Thursday' },
                { value: 5, label: 'Friday' }, { value: 6, label: 'Saturday' },
                { value: 7, label: 'Sunday' },
            ],
            onsiteDateOpen: false,
            onsiteDateEditing: null,
            onsiteDateForm: { date: '', max_capacity: '', use_default_capacity: true, status: 'available', working_day_override: false, note: '', reason: '' },
            onsiteDateDeleteOpen: false,
            onsiteDateDeleteTarget: null,

            setSelectYear(id) {
                this.setYearId = id;
                this.setLoadCalendar();
            },

            setLoadCalendar() {
                const y = this.setYear;
                if (!y) return;
                this.setCal = {
                    starts_on: y.starts_on || '', ends_on: y.ends_on || '',
                    term_1_ends_on: y.term_1_ends_on || '', term_2_ends_on: y.term_2_ends_on || '',
                    eosy_starts_on: y.eosy_starts_on || '', eosy_ends_on: y.eosy_ends_on || '',
                };
            },

            setLoadOnsite() {
                const o = this.setData.onsite || {};
                this.onsiteForm = {
                    period_start: o.period_start || '',
                    period_end: o.period_end || '',
                    daily_capacity: o.daily_capacity || 20,
                    working_days: o.working_days || [1, 2, 3, 4],
                    lead_days: o.lead_days ?? 7,
                    date_choices: o.date_choices || 3,
                    reason: '',
                };
            },

            async setPost(path, body, method = 'POST') {
                if (this.setBusy) return null;
                this.setBusy = true;
                this.setErrors = {};
                try {
                    const res = await fetch('{{ url('registrar/settings') }}' + path, {
                        method,
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: method === 'DELETE' ? null : JSON.stringify(body || {}),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        this.setErrors = data.errors || {};
                        this.flash(Object.values(data.errors || {}).flat()[0] || data.message || 'That could not be saved.');
                        return null;
                    }
                    if (data.settings) {
                        this.setData = data.settings;
                        this.setLoadOnsite();
                    }
                    if (data.message) this.flash(data.message);
                    return data;
                } catch (e) {
                    this.flash('Could not reach the server.');
                    return null;
                } finally {
                    this.setBusy = false;
                }
            },

            setErr(field) { return (this.setErrors[field] || [])[0] || ''; },

            async setAddYear() {
                const data = await this.setPost('/years', { academic_year: this.setNewYear.trim() });
                if (data) { this.setNewYear = ''; }
            },

            async setSaveCalendar() {
                if (!this.setYear) return;
                await this.setPost('/years/' + this.setYear.id, this.setCal, 'PATCH');
                this.setLoadCalendar();
            },

            async setSaveOnsite() {
                const o = this.setData.onsite || {};
                const data = await this.setPost('/onsite', {
                    academic_year: o.academic_year,
                    period_start: this.onsiteForm.period_start || null,
                    period_end: this.onsiteForm.period_end || null,
                    daily_capacity: this.onsiteForm.daily_capacity,
                    working_days: this.onsiteForm.working_days,
                    lead_days: this.onsiteForm.lead_days,
                    date_choices: this.onsiteForm.date_choices,
                    reason: this.onsiteForm.reason.trim(),
                });
                if (data) this.setLoadOnsite();
            },
            setOpenOnsiteDate(row = null) {
                this.onsiteDateEditing = row;
                this.onsiteDateForm = {
                    date: row ? row.date : '',
                    max_capacity: row && row.capacity_override ? row.max_capacity : '',
                    use_default_capacity: !row || !row.capacity_override,
                    status: row ? row.status : 'available',
                    working_day_override: row ? !!row.working_day_override : false,
                    note: row ? (row.note || '') : '',
                    reason: '',
                };
                this.onsiteDateOpen = true;
            },
            async setSaveOnsiteDate() {
                const o = this.setData.onsite || {};
                const path = this.onsiteDateEditing
                    ? '/onsite/dates/' + this.onsiteDateEditing.id
                    : '/onsite/dates';
                const data = await this.setPost(path, {
                    ...this.onsiteDateForm,
                    academic_year: o.academic_year,
                    max_capacity: this.onsiteDateForm.use_default_capacity ? null : (this.onsiteDateForm.max_capacity || null),
                }, this.onsiteDateEditing ? 'PATCH' : 'POST');
                if (data) { this.onsiteDateOpen = false; this.onsiteDateEditing = null; }
            },
            async setDeleteOnsiteDate(row) {
                this.onsiteDateDeleteTarget = row;
                this.onsiteDateDeleteOpen = true;
            },
            async setConfirmDeleteOnsiteDate() {
                const row = this.onsiteDateDeleteTarget;
                if (!row || this.setBusy) return;
                const data = await this.setPost('/onsite/dates/' + row.id, {}, 'DELETE');
                if (data) {
                    this.onsiteDateDeleteOpen = false;
                    this.onsiteDateDeleteTarget = null;
                }
            },

            setActivateOf: null,
            async setActivate() {
                const y = this.setActivateOf;
                this.setActivateOf = null;
                if (!y) return;
                const data = await this.setPost('/years/' + y.id + '/activate', {});
                // The whole application now files under the new year, so the
                // screens already on this page are showing the old one. A
                // reload is the honest way to re-derive all of them at once.
                if (data) setTimeout(() => window.location.reload(), 900);
            },

            async setYearStatus(y, status) { await this.setPost('/years/' + y.id + '/status', { status }, 'PATCH'); },

            setOpenPeriod(p) {
                this.setPeriodOf = p;
                this.setPeriodForm = { opens_on: p.opens_on || '', closes_on: p.closes_on || '', note: p.custom_note || '' };
            },

            async setSavePeriod() {
                if (!this.setYear || !this.setPeriodOf) return;
                const data = await this.setPost('/years/' + this.setYear.id + '/periods', {
                    period_key: this.setPeriodOf.key, ...this.setPeriodForm,
                });
                if (data) this.setPeriodOf = null;
            },

            async setSaveRequirement() {
                const data = await this.setPost('/requirements', {
                    doc_key: this.setReqForm.doc_key,
                    grade_level: this.setReqForm.grade_level || null,
                    applicant_type: this.setReqForm.applicant_type || null,
                    is_required: this.setReqForm.is_required,
                });
                if (data) { this.setReqOpen = false; this.setReqForm = { doc_key: '', grade_level: '', applicant_type: '', is_required: true }; }
            },

            async setDeleteRequirement(r) { await this.setPost('/requirements/' + r.id, null, 'DELETE'); },

            async setToggleNotification(n) {
                const data = await this.setPost('/notifications', { setting_key: n.key, enabled: !n.enabled });
                if (data) await this.syncNotifications();
            },

            async setChangePassword() {
                const data = await this.setPost('/password', this.setPwd);
                if (data) this.setPwd = { current_password: '', password: '', password_confirmation: '' };
            },

            impCtx: {
                academic_year: {{ Illuminate\Support\Js::from(config('mmsc.academic_year')) }},
                grade_level: '', section: '', term: '', track_strand: '',
            },

            impStart() {
                this.impOpen = true;
                this.ensureImportOptions();
                this.impStep = 1;
                this.impFile = '';
                this.impFileObject = null;
                this.impResult = null;
                this.impBatchId = null;
                this.impBatchRef = '';
                this.impError = '';
                this.impConfirmUpdates = false;
                this.impRowFilter = 'All';
            },
            impClose() { this.impOpen = false; },

            // Senior High is decided by the grade level, never chosen — the same
            // rule AcademicTerm applies everywhere else in the system.
            get impIsShs() {
                return this.impOptions.shs_grades.includes(this.impCtx.grade_level);
            },
            get impRecommended() { return this.impIsShs ? 'shs' : 'k10'; },

            // Only a real recommendation once a grade level has been picked.
            // Before that the badge would just be sitting on whichever template
            // happens to be the default, which recommends nothing.
            get impHasRecommendation() { return !!this.impCtx.grade_level; },

            // ACADEMIC TRACK - SCIENCE TECHNOLOGY ENGINEERING AND MATHEMATICS
            // — one field, two halves, exactly as the shape the register's own
            // Track and Strand cell wants. (No double quotes in this attribute:
            // one anywhere inside it, comments included, truncates the whole
            // x-data expression and every binding on the page dies.)
            get impTrackStrandValid() {
                const parts = (this.impCtx.track_strand || '').split(/\s*[-–—/|]\s*/);
                return parts.length >= 2 && parts[0].trim() !== '' && parts.slice(1).join(' ').trim() !== '';
            },

            // Every grade the school runs, not only the ones that already have a
            // section: a feeder-school list is often imported before the
            // Registrar has sectioned that year, and the learners land
            // unassigned until they do.
            get impGradeOptions() {
                // Grade 1 to Grade 12. MMSC has no Kinder.
                const all = [];
                for (let i = 1; i <= 12; i++) all.push('Grade ' + i);
                return all;
            },
            get impSectionOptions() {
                return (this.impOptions.sections || []).filter(s =>
                    !this.impCtx.grade_level || s.grade_level === this.impCtx.grade_level);
            },

            // The batch's context rides along so the downloaded register comes
            // back with its school year, grade and section already filled in.
            get impTemplateQuery() {
                const q = new URLSearchParams(Object.entries(this.impCtx).filter(([, v]) => v));
                return q.toString() ? '?' + q : '';
            },
            impTemplateUrl(key) {
                return '{{ url('registrar/import/template') }}/' + key + this.impTemplateQuery;
            },
            // Built separately rather than by appending to the URL above — the
            // query string has to stay last, and '?a=b/csv' is not a path.
            impCsvUrl(key) {
                return '{{ url('registrar/import/template') }}/' + key + '/csv';
            },
            get impErrorsUrl() {
                return '{{ url('registrar/import') }}/' + this.impBatchId + '/errors';
            },

            impPick(event) {
                const file = event.target.files[0];
                if (!file) return;
                this.impFileObject = file;
                this.impFile = file.name;
                this.impError = '';
            },

            get impVisibleRows() {
                if (!this.impResult) return [];
                const map = { Valid: 'valid', Duplicate: 'duplicate', Invalid: 'invalid' };
                if (this.impRowFilter === 'All') return this.impResult.rows;
                return this.impResult.rows.filter(r => r.status === map[this.impRowFilter]);
            },

            // Existing versus imported, for the fields a re-import usually
            // differs on. Only the ones that actually differ are listed — a
            // wall of identical values teaches the Registrar nothing.
            impDiff(row) {
                if (!row.existing) return [];
                const labels = {
                    guardian_name: 'Guardian', guardian_mobile: 'Guardian contact',
                    guardian_email: 'Guardian email', address_street: 'Street',
                    address_barangay: 'Barangay', address_city: 'City',
                    religion: 'Religion', mother_tongue: 'Mother tongue',
                    ip_ethnic_group: 'IP / Ethnic group',
                };
                return Object.entries(row.existing.fields)
                    .filter(([field, existing]) => (row[field] || '') !== (existing || '') && (row[field] || ''))
                    .map(([field, existing]) => ({
                        field, label: labels[field] || field,
                        existing, imported: row[field],
                    }));
            },

            get impCanAdvance() {
                if (this.impStep === 1) {
                    if (!this.impCtx.academic_year) return false;
                    // Senior High needs the term and both halves of the
                    // track/strand before a register can even be downloaded.
                    if (this.impIsShs && (!this.impCtx.term || !this.impTrackStrandValid)) return false;
                    return true;
                }
                if (this.impStep === 2) return !!this.impFileObject;
                if (this.impStep === 3) {
                    if (!this.impResult || !this.impResult.can_commit) return false;
                    return true;
                }
                return false;
            },

            async impBack() {
                if (this.impStep > 1) this.impStep = this.impStep - 1;
            },

            async impNext() {
                if (!this.impCanAdvance || this.impBusy) return;
                if (this.impStep === 1) { this.impStep = 2; return; }
                if (this.impStep === 2) { await this.impUpload(); return; }
                if (this.impStep === 3) { await this.impCommit(); }
            },

            async impUpload() {
                this.impBusy = true;
                this.impError = '';
                const body = new FormData();
                body.append('file', this.impFileObject);
                body.append('mode', this.impMode);
                body.append('duplicate_policy', this.impDuplicatePolicy);
                body.append('enrollment_status', this.impEnrollmentStatus);
                Object.entries(this.impCtx).forEach(([k, v]) => { if (v) body.append(k, v); });

                try {
                    const res = await fetch('{{ route('registrar.import.upload') }}', {
                        method: 'POST',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body,
                    });
                    const data = await res.json();
                    if (!res.ok) { this.impError = data.message || Object.values(data.errors || {}).flat()[0] || 'That file could not be read.'; return; }
                    this.impResult = data.result;
                    this.impBatchId = data.result.batch.id;
                    this.impBatchRef = data.result.batch.reference;
                    this.impStep = 3;
                } catch (e) {
                    this.impError = 'Could not reach the server.';
                } finally { this.impBusy = false; }
            },

            async impCommit() {
                this.impBusy = true;
                this.impError = '';
                try {
                    const res = await fetch('{{ url('registrar/import') }}/' + this.impBatchId + '/commit', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json', 'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({ confirm_updates: this.impConfirmUpdates }),
                    });
                    const data = await res.json();
                    if (!res.ok) { this.impError = data.message || Object.values(data.errors || {}).flat()[0] || 'The import could not be committed.'; return; }
                    this.impResult = data.result;
                    this.impOptions = data.options;
                    this.impCommitted = data.message;
                    this.impStep = 4;
                    // The registry, the sectioning board and the enrollment
                    // queue all just changed; pull them rather than leaving the
                    // Registrar looking at a stale roster.
                    this.syncRecords(); this.syncSectioning(); this.syncEnrollment(); this.syncClearance();
                } catch (e) {
                    this.impError = 'Could not reach the server.';
                } finally { this.impBusy = false; }
            },

            get impAudit() {
                if (!this.impResult) return [];
                const b = this.impResult.batch;
                return [
                    { label: 'Import ID', value: b.reference },
                    { label: 'User', value: b.user || '—' },
                    { label: 'Timestamp', value: b.committed_at || b.created_at },
                    { label: 'Import type', value: b.mode_label },
                    { label: 'File', value: b.file_name },
                    { label: 'School year', value: b.academic_year },
                    { label: 'Grade level', value: b.grade_level || 'From the sheet' },
                    { label: 'Rows uploaded', value: b.counts.uploaded },
                    { label: 'Rows imported', value: b.counts.imported },
                    { label: 'Rows updated', value: b.counts.updated },
                    { label: 'Rows skipped', value: b.counts.skipped },
                    { label: 'Rows invalid', value: b.counts.invalid },
                ];
            },

            /*
             | What the import actually did to each module — and, just as
             | importantly, what it did not. Every line here is a claim the
             | commit can stand behind: a checklist raised, never a document
             | received; an enrollment event, never a fee.
             */
            get impModuleEffects() {
                const legacy = this.impMode === 'legacy';
                return [
                    {
                        title: 'Documents', icon: 'solar:folder-with-files-bold',
                        tag: legacy ? 'NOT STARTED' : 'PENDING SUBMISSION',
                        bg: legacy ? '#f1f5f9' : '#fef3c7', fg: legacy ? '#64748b' : '#a16207',
                        line: legacy
                            ? 'No checklist raised — these learners submitted their paperwork before this system existed.'
                            : 'A blank checklist per learner. Nothing is marked submitted; the Document workflow records what actually arrives.',
                    },
                    {
                        title: 'Accounting', icon: 'solar:wallet-money-bold',
                        tag: 'NOT YET ASSESSED', bg: '#f1f5f9', fg: '#64748b',
                        line: 'The Cashier sees the enrollment. No assessment, fee or balance was created — an imported figure would be a fee nobody quoted.',
                    },
                    {
                        title: 'Section & Adviser', icon: 'solar:user-id-bold',
                        tag: 'CONNECTED', bg: '#dcfce7', fg: '#15803d',
                        line: 'Learners placed in the chosen section appear on that adviser\'s roster automatically — nothing to add by hand.',
                    },
                    {
                        title: 'Academic records', icon: 'solar:diploma-verified-bold',
                        tag: 'CONTEXT ONLY', bg: '#eff6ff', fg: '#0d4c8f',
                        line: 'The school year\'s record exists with no result in it. Final grades are encoded by the adviser and accepted at the end of the cycle.',
                    },
                    {
                        title: 'Clearance', icon: 'solar:clipboard-check-bold',
                        tag: 'ALL PENDING', bg: '#fef3c7', fg: '#a16207',
                        line: 'Every office reads as Pending until it signs its own row. The import cleared nobody, and cannot.',
                    },
                    {
                        title: 'School Head', icon: 'solar:shield-user-bold',
                        tag: 'AWAITING OFFICES', bg: '#f1f5f9', fg: '#64748b',
                        line: 'The final signature becomes available per learner once all six preceding offices have cleared them.',
                    },
                ];
            },

            /* ===================== ENROLLMENT STATUS =====================
             | Real data. The counters are counts of the students table, and
             | every row below is one outstanding requirement on a learner who
             | is already on the roster as Temporarily Enrolled.
             |
             | Nothing here is decided client-side: each action posts to the
             | server, which re-checks the state it is leaving and answers with
             | the whole screen. Counters, rows and filter counts all move
             | together, so they cannot disagree with one another.
             */
            enrCounts: {{ Illuminate\Support\Js::from($enrollmentRaw['counts']) }},
            enrRows: {{ Illuminate\Support\Js::from($enrollmentRaw['rows']) }},
            enrFilters: {{ Illuminate\Support\Js::from($enrollmentRaw['filters']) }},
            enrGrades: {{ Illuminate\Support\Js::from($enrollmentRaw['grades']) }},
            enrAutoDays: {{ Illuminate\Support\Js::from($enrollmentRaw['auto_reminder_days']) }},

            enrQuery: '',
            enrFilter: null,
            enrGrade: 'All grade levels',
            enrSort: 'deadline',
            enrPicked: [],
            enrBusy: false,

            get enrFilteredRows() {
                const q = this.enrQuery.trim().toLowerCase();
                const rows = this.enrRows.filter(r => {
                    if (this.enrFilter && r.state !== this.enrFilter) return false;
                    if (this.enrGrade !== 'All grade levels' && r.grade_level !== this.enrGrade) return false;
                    if (!q) return true;
                    return [r.name, r.student_no, r.lrn, r.grade_level, r.section, r.document, r.reference_code]
                        .filter(Boolean).some(v => String(v).toLowerCase().includes(q));
                });
                const dir = { name: (a, b) => a.name.localeCompare(b.name),
                    grade: (a, b) => String(a.grade_level).localeCompare(String(b.grade_level)) || a.name.localeCompare(b.name),
                    status: (a, b) => a.state_label.localeCompare(b.state_label) || a.name.localeCompare(b.name),
                    deadline: (a, b) => (a.days_left ?? 1e9) - (b.days_left ?? 1e9) };
                return [...rows].sort(dir[this.enrSort] || dir.deadline);
            },
            // Only rows still owed anything can be reminded about — a verified
            // one has nothing left to chase.
            get enrRemindable() { return this.enrFilteredRows.filter(r => r.state !== 'verified'); },
            get enrAllPicked() { return this.enrRemindable.length > 0 && this.enrPicked.length === this.enrRemindable.length; },
            toggleAllEnr() { this.enrPicked = this.enrAllPicked ? [] : this.enrRemindable.map(r => r.document_id); },
            toggleEnrPick(id) { this.enrPicked = this.enrPicked.includes(id) ? this.enrPicked.filter(x => x !== id) : [...this.enrPicked, id]; },
            get enrPickedRows() { return this.enrRemindable.filter(r => this.enrPicked.includes(r.document_id)); },
            // No selection means everybody who is owed something.
            get enrReminderTargets() { return this.enrPicked.length ? this.enrPickedRows : this.enrRows.filter(r => r.state !== 'verified'); },

            /** Every enrollment mutation swaps in the server's whole screen. */
            async enrSend(path, payload, method = 'POST') {
                if (this.enrBusy) return null;
                this.enrBusy = true;
                try {
                    const isForm = payload instanceof FormData;
                    const res = await fetch('{{ url('registrar/enrollment') }}' + path, {
                        method,
                        headers: Object.assign(
                            { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' },
                            isForm ? {} : { 'Content-Type': 'application/json' },
                        ),
                        body: isForm ? payload : JSON.stringify(payload || {}),
                    });
                    const data = await res.json().catch(() => ({}));

                    if (res.status === 422) {
                        this.flash(Object.values(data.errors || {}).flat()[0] || 'That could not be saved.');
                        return null;
                    }
                    if (!res.ok) { this.flash(data.message || 'Something went wrong.'); return null; }

                    this.enrCounts = data.enrollment.counts;
                    this.enrRows = data.enrollment.rows;
                    this.enrFilters = data.enrollment.filters;
                    this.enrGrades = data.enrollment.grades;
                    this.enrPicked = [];
                    if (data.message) this.flash(data.message);
                    return data;
                } catch (e) {
                    this.flash('Network error — check your connection and try again.');
                    return null;
                } finally { this.enrBusy = false; }
            },

            // ---- Receive missing document
            enrReceiveOf: null,
            enrRecvFile: null,
            enrRecvDragOver: false,
            enrVerified: false,
            enrRecvRemarks: '',
            openEnrReceive(row) { this.enrReceiveOf = row; this.enrRecvFile = null; this.enrRecvDragOver = false; this.enrVerified = false; this.enrRecvRemarks = ''; },
            closeEnrReceive() { this.enrReceiveOf = null; this.enrRecvFile = null; this.enrRecvDragOver = false; this.enrVerified = false; this.enrRecvRemarks = ''; },
            onEnrRecvDrop(e) { e.preventDefault(); this.enrRecvDragOver = false; const f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]; if (f) this.enrRecvFile = f; },
            onEnrRecvFile(e) { const f = e.target.files && e.target.files[0]; if (f) this.enrRecvFile = f; },
            clearEnrRecvFile(e) { e.preventDefault(); e.stopPropagation(); this.enrRecvFile = null; },
            async doEnrReceive() {
                // The scan is optional, the verification tick is not: the
                // Registrar may hold the original with no scanner to hand.
                if (!this.enrReceiveOf || !this.enrVerified) return;
                const row = this.enrReceiveOf;
                const body = new FormData();
                body.append('verified', '1');
                if (this.enrRecvFile) body.append('file', this.enrRecvFile);
                if (this.enrRecvRemarks.trim()) body.append('remarks', this.enrRecvRemarks.trim());
                const done = await this.enrSend('/students/' + row.student_id + '/documents/' + row.document_id + '/receive', body);
                if (done) this.closeEnrReceive();
            },

            // ---- Make official
            enrOfficialOf: null,
            openEnrOfficial(row) { if (row.can_make_official) this.enrOfficialOf = row; },
            closeEnrOfficial() { this.enrOfficialOf = null; },
            async doEnrOfficial() {
                if (!this.enrOfficialOf) return;
                const targetId = this.enrOfficialOf.student_id;
                const done = await this.enrSend('/students/' + targetId + '/make-official', {});
                if (done) {
                    this.closeEnrOfficial();
                    // Reachable from Student Records (a batch-imported
                    // learner's own checklist) as well as the Enrollment
                    // Status screen — if the drawer that opened this is still
                    // showing the learner just converted, refresh it in
                    // place rather than leave it stale.
                    if (this.recData && this.recData.header.id === targetId) await this.refreshRecord();
                }
            },

            // ---- Move a submission deadline
            enrDeadlineOf: null,
            enrDeadlineDate: '',
            enrDeadlineReason: '',
            openEnrDeadline(row) { this.enrDeadlineOf = row; this.enrDeadlineDate = row.deadline_iso || ''; this.enrDeadlineReason = ''; },
            closeEnrDeadline() { this.enrDeadlineOf = null; this.enrDeadlineDate = ''; this.enrDeadlineReason = ''; },
            async doEnrDeadline() {
                if (!this.enrDeadlineOf || !this.enrDeadlineDate || !this.enrDeadlineReason.trim()) return;
                const row = this.enrDeadlineOf;
                const done = await this.enrSend(
                    '/students/' + row.student_id + '/documents/' + row.document_id + '/deadline',
                    { deadline: this.enrDeadlineDate, reason: this.enrDeadlineReason.trim() },
                    'PATCH',
                );
                if (done) this.closeEnrDeadline();
            },

            // ---- Reminders
            reminderConfirmOpen: false,
            reminderNote: '',
            openReminders() { this.reminderNote = ''; this.reminderConfirmOpen = true; },
            async doSendReminders() {
                const ids = this.enrPicked.length ? this.enrPicked : null;
                const done = await this.enrSend('/reminders', {
                    document_ids: ids,
                    general_note: this.reminderNote.trim() || null,
                });
                if (done) this.reminderConfirmOpen = false;
            },

            /*
             | ANNOUNCEMENTS & SCHOOL CALENDAR — real, from `announcements` and
             | the expanded `school_calendar_dates`. See
             | Registrar\{AnnouncementController,SchoolCalendarController} and
             | the school calendar and announcements section of CLAUDE.md.
             |
             | Server data (`annRows`, `calRows`, and the option lists) is
             | reassigned wholesale on every fetch or mutation; the compose
             | form's own fields are kept apart from it in `annForm`/`calForm`
             | so a background refresh never overwrites what the Registrar is
             | mid-way through typing.
            */
            annRows: [], annCatOptions: [], annAudienceOptions: [],
            annFilter: 'All',
            annBusy: false, annFlash: '',
            annEditingId: null,
            annForm: { headline: '', message: '', category: 'general', visibility: [], publish_on: '', show_until: '', pinned: false },

            resetAnnForm() {
                this.annEditingId = null;
                this.annForm = { headline: '', message: '', category: 'general', visibility: [], publish_on: '', show_until: '', pinned: false };
            },
            editAnnouncement(a) {
                this.annEditingId = a.id;
                this.annForm = {
                    headline: a.headline, message: a.message, category: a.category,
                    visibility: [...a.visibility], publish_on: a.publish_on || '',
                    show_until: a.show_until || '', pinned: a.pinned,
                };
            },
            toggleAnnVisibility(key) {
                this.annForm.visibility = this.annForm.visibility.includes(key)
                    ? this.annForm.visibility.filter(x => x !== key)
                    : [...this.annForm.visibility, key];
            },
            insertAnnMarkup(before, after) {
                const el = this.$refs.annMessage;
                if (!el) return;
                const [start, end] = [el.selectionStart, el.selectionEnd];
                const selected = this.annForm.message.slice(start, end) || 'text';
                this.annForm.message = this.annForm.message.slice(0, start) + before + selected + after + this.annForm.message.slice(end);
                this.$nextTick(() => { el.focus(); el.setSelectionRange(start + before.length, start + before.length + selected.length); });
            },
            get annFiltered() {
                return this.annFilter === 'All' ? this.annRows : this.annRows.filter(a => a.status_label === this.annFilter);
            },
            get annCounts() {
                const c = { Published: 0, Scheduled: 0, Draft: 0, Expired: 0 };
                this.annRows.forEach(a => { c[a.status_label] = (c[a.status_label] || 0) + 1; });
                return c;
            },
            annChannelLabels(row) {
                return (row.visibility || [])
                    .map(key => (this.annAudienceOptions.find(a => a.key === key) || {}).label || key)
                    .join(' · ');
            },
            async saveAnnouncement(publishNow) {
                if (!this.annForm.headline.trim() || !this.annForm.message.trim() || !this.annForm.visibility.length) return;
                this.annBusy = true;
                const body = { ...this.annForm };
                if (publishNow && !body.publish_on) body.publish_on = new Date().toISOString().slice(0, 10);
                try {
                    const url = this.annEditingId
                        ? '{{ url('registrar/announcements') }}/' + this.annEditingId
                        : '{{ route('registrar.announcements.store') }}';
                    const res = await fetch(url, {
                        method: this.annEditingId ? 'PATCH' : 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').content,
                            'Content-Type': 'application/json', 'Accept': 'application/json',
                        },
                        body: JSON.stringify(body),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) { this.flash(Object.values(data.errors || {}).flat()[0] || 'Could not be saved.'); return; }
                    this.annRows = data.announcements;
                    this.annFlash = data.message;
                    setTimeout(() => { this.annFlash = ''; }, 2500);
                    this.resetAnnForm();
                } finally { this.annBusy = false; }
            },
            async setAnnPublished(row, publish) {
                const res = await fetch('{{ url('registrar/announcements') }}/' + row.id + '/' + (publish ? 'publish' : 'unpublish'), {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').content, 'Accept': 'application/json' },
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) this.annRows = data.announcements;
            },
            async deleteAnnouncement(row) {
                const res = await fetch('{{ url('registrar/announcements') }}/' + row.id, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').content, 'Accept': 'application/json' },
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) { this.annRows = data.announcements; if (this.annEditingId === row.id) this.resetAnnForm(); }
            },

            /* ---------------- school calendar ---------------- */
            calRows: [], calTypeOptions: [], calBandOptions: [],
            calEntryOpen: false, calBusy: false, calErrors: {},
            calForm: { date: '', ends_on: '', type: 'holiday', label: '', note: '', grade_band: '', is_public: true },
            openCalEntry() {
                this.calEntryOpen = true; this.calErrors = {};
                this.calForm = { date: '', ends_on: '', type: 'holiday', label: '', note: '', grade_band: '', is_public: true };
            },
            closeCalEntry() { this.calEntryOpen = false; },
            calErr(f) { return (this.calErrors[f] || [])[0] || ''; },
            get calEntryValid() { return !!(this.calForm.date && this.calForm.type && this.calForm.label.trim()); },
            get calTypeBlocksOnsite() {
                const t = (this.calTypeOptions || []).find(t => t.key === this.calForm.type);
                return !!(t && t.blocks_onsite);
            },
            async addCalEntry() {
                if (!this.calEntryValid || this.calBusy) return;
                this.calBusy = true; this.calErrors = {};
                try {
                    const res = await fetch('{{ route('registrar.school-calendar.store') }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').content,
                            'Content-Type': 'application/json', 'Accept': 'application/json',
                        },
                        body: JSON.stringify({ ...this.calForm, ends_on: this.calForm.ends_on || null, grade_band: this.calForm.grade_band || null }),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) { this.calErrors = data.errors || {}; return; }
                    this.calRows = data.dates;
                    this.calEntryOpen = false;
                } finally { this.calBusy = false; }
            },
            async removeCalEntry(id) {
                const res = await fetch('{{ url('registrar/school-calendar') }}/' + id, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=\'csrf-token\']').content, 'Accept': 'application/json' },
                });
                const data = await res.json().catch(() => ({}));
                if (res.ok) this.calRows = data.dates;
            },
            get calGroupedByMonth() {
                const groups = {};
                this.calRows.forEach(d => {
                    const key = new Date(d.date + 'T00:00:00').toLocaleString('en-US', { month: 'long', year: 'numeric' });
                    (groups[key] = groups[key] || []).push(d);
                });
                return Object.keys(groups).map(label => ({
                    label, items: groups[label],
                    count: groups[label].length + (groups[label].length === 1 ? ' entry' : ' entries'),
                }));
            },

            /* ---------------- download the official calendar ---------------- */
            genCalOpen: false,
            genBand: '',
            get genDownloadUrl() {
                const params = new URLSearchParams({ academic_year: '{{ config('mmsc.academic_year') }}' });
                if (this.genBand) params.set('band', this.genBand);
                return '{{ route('registrar.calendar.download') }}?' + params.toString();
            },

            /* ---- Year-End & Rollover ----
             | Four steps in the order the year resolves. There is deliberately
             | no Close-Out step and no subject clearance: MMSC has no Subject
             | Teacher role, so the mockup's gate measured something the system
             | cannot produce — and it let an unreturned library book stall a
             | whole grade's academic close-out.
             |
             | `ye` is server data, reassigned wholesale by every action; the
             | form fields below are kept apart from it so a refetch never wipes
             | what the Registrar is mid-way through typing.
             */
            /*
             * Fetched on first open rather than seeded — see the route comment.
             * The skeleton keeps every binding on the screen valid while the
             * real payload is in flight, so the tab renders zeros for a moment
             * instead of throwing on `ye.results.percent` of undefined.
             */
            ye: {
                academic_year: '{{ config('mmsc.academic_year', '2026-2027') }}', to_academic_year: '',
                results: { total: 0, recorded: 0, pending: 0, percent: 0, awaiting: [] },
                sections: [], remedial: [], candidates: [],
                clearance: { total: 0, complete: 0, held: 0, percent: 0, by_office: [], exceptions: [] },
                preview: { created: [], created_count: 0, skipped: [], skipped_count: 0 },
                stats: { candidates: 0, awaiting_family: 0, confirmed: 0, declined: 0, enrolled: 0, ready_to_enrol: 0 },
            },
            yeAwaitQuery: '',
            yeAwaitOpen: {},
            get yeAwaitingGroups() {
                const groups = [];
                const query = this.yeAwaitQuery.trim().toLocaleLowerCase();
                (this.ye.results.awaiting || []).forEach(a => {
                    const section = a.section || 'No section';
                    let group = groups.find(g => g.section === section);
                    if (!group) {
                        const sectionRow = this.ye.sections.find(s => s.name === section);
                        group = {
                            section,
                            adviser: sectionRow && sectionRow.adviser && sectionRow.adviser !== 'No adviser' ? sectionRow.adviser : 'No adviser',
                            learners: [],
                            recorded: sectionRow ? sectionRow.recorded : 0,
                            total: sectionRow ? sectionRow.learners : 0,
                            missing: sectionRow ? sectionRow.pending : 0,
                            percent: sectionRow ? sectionRow.percent : 0,
                        };
                        groups.push(group);
                    }
                    const displayName = String(a.name || '').toLocaleLowerCase()
                        .replace(/(^|[\s'-])(\p{L})/gu, (_, prefix, letter) => prefix + letter.toLocaleUpperCase());
                    group.learners.push({ ...a, displayName });
                });
                groups.forEach(group => {
                    group.learners.sort((a, b) => a.displayName.localeCompare(b.displayName));
                    if (!group.total) group.total = group.learners.length;
                    if (!group.missing) group.missing = group.learners.length;
                });
                return groups
                    .map(group => ({
                        ...group,
                        learners: group.learners.filter(a => !query || a.displayName.toLocaleLowerCase().includes(query)),
                    }))
                    .filter(group => group.learners.length)
                    .sort((a, b) => a.section.localeCompare(b.section));
            },
            yeLoaded: false,
            yeTabs: ['Promotion', 'Clearance', 'Rollover', 'Confirmation'],
            yeTab: 1,
            yeBusy: false,
            yeError: '',

            async loadYearEnd(force = false) {
                if (this.yeLoaded && !force) return;
                this.yeBusy = true;
                try {
                    const res = await fetch('{{ url('registrar/year-end') }}', { headers: { 'Accept': 'application/json' } });
                    if (res.ok) { this.ye = (await res.json()).yearend; this.yeLoaded = true; }
                } catch (e) { this.flash('Could not load the year-end board.'); }
                finally { this.yeBusy = false; }
            },
            yeFinalizeOf: null,
            yeOverride: false,
            yeOverrideReason: '',
            yeSectionId: '',

            async yePost(path, body) {
                if (this.yeBusy) return null;
                this.yeBusy = true;
                this.yeError = '';
                try {
                    const res = await fetch('{{ url('registrar/year-end') }}' + path, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(body || {}),
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) {
                        this.yeError = Object.values(data.errors || {}).flat()[0]
                            || data.message || 'That could not be completed.';
                        this.flash(this.yeError);
                        return null;
                    }
                    if (data.yearend) { this.ye = data.yearend; this.yeLoaded = true; }
                    if (data.message) this.flash(data.message);
                    return data;
                } catch (e) {
                    this.yeError = 'Could not reach the server.';
                    this.flash(this.yeError);
                    return null;
                } finally { this.yeBusy = false; }
            },

            // Creates candidacies, never enrollments. Idempotent server-side,
            // so a rerun after fixing three results adds three.
            async runRollover() {
                const done = await this.yePost('/rollover', {});
                if (done) this.yeTab = 4;
            },

            openFinalize(c) {
                this.yeFinalizeOf = c;
                this.yeOverride = false;
                this.yeOverrideReason = '';
                this.yeSectionId = '';
                this.yeError = '';
            },
            async doFinalize() {
                const c = this.yeFinalizeOf;
                if (!c) return;
                const done = await this.yePost('/candidates/' + c.id + '/finalize', {
                    override: this.yeOverride,
                    override_reason: this.yeOverrideReason || null,
                    section_id: this.yeSectionId ? Number(this.yeSectionId) : null,
                });
                if (done) this.yeFinalizeOf = null;
            },

            /**
             * Review-queue shortcuts. Ignored while a field has focus, so
             * typing j into the search box doesn't jump rows.
             */
            onReviewKey(e) {
                if (this.activeTab !== 'review') return;
                const tag = (e.target.tagName || '').toLowerCase();
                if (['input', 'textarea', 'select'].includes(tag) || e.target.isContentEditable) return;

                const key = e.key.toLowerCase();
                if (key === 'j') { this.stepApplicant(1); return; }
                if (key === 'k') { this.stepApplicant(-1); return; }
                if (key === '?') { this.cheatsOpen = true; return; }
                if (key === 'a' && this.selected?.can.verify_all) { this.verifyAllConfirm = true; return; }
                if (e.key === 'Escape') {
                    if (this.previewDoc) { this.closePreview(); return; }
                    if (this.flagModal || this.tfApproveModal || this.tfDeclineModal || this.affidavitModal) {
                        this.flagModal = this.tfApproveModal = this.tfDeclineModal = this.affidavitModal = null;
                        return;
                    }
                    if (this.walkInOpen) { this.closeWalkIn(); return; }
                    if (this.appFormOpen || this.onsiteModal || this.rejectModal || this.enrollModal || this.cheatsOpen || this.voucherModal || this.calendarModal) {
                        this.appFormOpen = this.onsiteModal = this.rejectModal = this.enrollModal = this.cheatsOpen = this.voucherModal = this.calendarModal = false;
                        return;
                    }
                    if (this.expandDetail) { this.expandDetail = false; return; }
                    this.closeDetail();
                }
            },

            closeRecord() { this.recOpen = false; },

            /**
             * The class roster — one implementation, two entrances.
             *
             * Student Records opens it from a learner's section link and
             * Sectioning from the section card, but both land on the same
             * endpoint, so the two screens cannot show a different roster for
             * the same section.
             */
            rosterData: null,
            rosterBusy: false,
            async secRosterFetch(sectionId) {
                try {
                    const res = await fetch('{{ url('registrar/sectioning/sections') }}/' + sectionId + '/roster', {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) { this.flash('That roster could not be loaded.'); return null; }
                    return await res.json();
                } catch (e) {
                    this.flash('Network error — check your connection and try again.');
                    return null;
                }
            },
            async openRoster(sectionId) {
                if (!sectionId) { this.flash('This learner has not been placed in a section yet.'); return; }
                this.rosterBusy = true;
                const res = await this.secRosterFetch(sectionId);
                this.rosterBusy = false;
                if (!res) return;
                this.rosterData = res.roster;
                this.rosterPickerOpen = false;
                this.rosterOpen = true;
            },
            closeRoster() { this.rosterOpen = false; this.rosterData = null; },
            get rosterRowsFiltered() {
                if (!this.rosterData) return { male: [], female: [] };
                const q = this.rosterQuery.trim().toLowerCase();
                const match = r => !q || [r.name, r.student_no, r.lrn].filter(Boolean)
                    .some(v => String(v).toLowerCase().includes(q));
                return { male: this.rosterData.male.filter(match), female: this.rosterData.female.filter(match) };
            },
            rosterExport(kind) {
                if (!this.rosterData) return;
                window.location.href = '{{ url('registrar/sectioning/sections') }}/' + this.rosterData.id + '/roster/' + kind;
            },
        }"
        @keydown.window="onReviewKey($event)"
        class="flex h-screen overflow-hidden bg-[#f8fafc] text-slate-800 dark:bg-slate-900 dark:text-slate-100"
    >
        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>

        {{-- SIDEBAR BACKDROP (mobile only) --}}
        <div x-show="mobileSidebarOpen" x-cloak x-transition.opacity @click="mobileSidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

        {{-- SIDEBAR --}}
        {{-- Outer box: the ONLY element whose width drives the flex layout (and therefore the header/content position). Hover-expansion never touches this. --}}
        <aside
            :class="[collapsed ? 'lg:w-20' : 'lg:w-64', mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0']"
            @mouseenter="sidebarMouseEnter()"
            @mouseleave="sidebarMouseLeave()"
            class="fixed inset-y-0 left-0 z-50 w-64 flex-none transition-[width,transform] duration-200 ease-out lg:relative lg:inset-auto lg:overflow-visible"
        >
            {{-- Inner panel: normally fills the outer box exactly. While collapsed+hovered, it detaches into an absolutely-positioned overlay wider than the icon rail, so content underneath never shifts. --}}
            <div
                :class="(collapsed && sidebarHover) ? 'lg:absolute lg:inset-y-0 lg:left-0 lg:w-64 lg:shadow-2xl' : 'w-full'"
                class="relative z-10 flex h-full flex-col border-r border-slate-100 bg-white transition-[width] duration-150 ease-out dark:border-slate-800 dark:bg-slate-950"
            >
                <div :class="!navExpanded ? 'lg:justify-center lg:px-2' : ''" class="flex h-17 flex-none items-center justify-start px-4 gap-2.5">
                    <x-mmsc-logo class="h-10 w-10 flex-none" />
                    <div :class="!navExpanded ? 'lg:hidden' : ''" class="flex min-w-0 flex-1 flex-col leading-tight">
                        <span class="text-[18px] font-bold tracking-tight text-[#0D4C8F] dark:text-white">MMSC</span>
                        <span class="text-[11px] font-semibold text-[#2080C2] dark:text-mmsc-sky">Registrar</span>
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
                                    @click="activeTab = '{{ $n['tab'] }}'; mobileSidebarOpen = false"
                                    :class="[navExpanded ? 'justify-start' : 'justify-center', activeTab === '{{ $n['tab'] }}' ? 'bg-[#eff6ff] text-[#0d4c8f] dark:bg-slate-800 dark:text-sky-300' : 'bg-transparent text-slate-500 dark:text-slate-400']"
                                    class="group relative flex h-10 w-full items-center gap-3 rounded-lg border-none px-3 text-left text-[13.5px] font-medium"
                                >
                                    <iconify-icon icon="{{ $n['icon'] }}" width="18" class="flex-none" :class="activeTab === '{{ $n['tab'] }}' ? 'text-[#0d4c8f] dark:text-sky-300' : 'text-slate-400'"></iconify-icon>
                                    <span x-show="navExpanded" x-cloak class="flex-1">{{ $n['label'] }}</span>
                                    @if (! empty($n['expr']))
                                        {{-- Live: this tab's data arrives on first open, so the badge does too. --}}
                                        <span x-show="navExpanded && {{ $n['expr'] }}" x-cloak x-text="{{ $n['expr'] }}" :class="activeTab === '{{ $n['tab'] }}' ? 'bg-[#0d4c8f] text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300'" class="flex-none rounded-full px-1.5 py-0.5 text-[10.5px] font-bold"></span>
                                    @elseif (! empty($n['count']))
                                        <span x-show="navExpanded" x-cloak :class="activeTab === '{{ $n['tab'] }}' ? 'bg-[#0d4c8f] text-white' : 'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300'" class="flex-none rounded-full px-1.5 py-0.5 text-[10.5px] font-bold">{{ $n['count'] }}</span>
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
            <header class="relative z-30 flex min-h-16 flex-none flex-wrap items-center justify-between gap-y-3 overflow-visible border-b border-[#0a3a6e] bg-[#0D4C8F] px-3 py-3 sm:px-6">
                <div class="flex min-w-0 flex-1 items-center gap-2.5">
                    <button @click="mobileSidebarOpen = true" class="w-9 h-9 flex-none flex items-center justify-center rounded-lg border-none bg-white/10 text-white cursor-pointer lg:hidden" aria-label="Open menu">
                        <iconify-icon icon="solar:hamburger-menu-linear" width="20"></iconify-icon>
                    </button>
                <div class="min-w-0">
                    <h1 class="whitespace-nowrap text-base font-bold text-white truncate" x-text="{
                        dashboard: 'Registrar Dashboard', review: 'Admission Review', enrollment: 'Enrollment Status',
                        sectioning: 'Sectioning', records: 'Student Records', clearance: 'Clearance Sign-Off',
                        requests: 'Document Requests', eosy: 'Year-End & Rollover', announcements: 'Announcements & School Calendar',
                        settings: 'Settings'
                    }[activeTab]"></h1>
                    <p class="mt-0.5 text-xs text-blue-200" x-text="{
                        dashboard: 'Admissions and records overview', review: 'Verify scans, then approve, flag, or reject',
                        enrollment: 'Officially vs. Temporarily Enrolled', sectioning: 'Create sections, set capacity, assign advisers and students',
                        records: 'Master registry — Student No. is the school key, LRN is the DepEd key', clearance: 'Six preceding offices · consolidated by the Registrar',
                        requests: 'Records we are chasing, and records other schools want from us', eosy: 'Close S.Y. 2026–2027 and open S.Y. 2027–2028',
                        announcements: 'Write notices, curate the calendar, publish to the online portals',
                        settings: 'School year, enrollment periods, requirements, notifications, and your profile'
                    }[activeTab]"></p>
                </div>
                </div>
                <div class="flex flex-none flex-nowrap items-center justify-end gap-2 overflow-x-auto sm:gap-3 lg:flex-1 lg:overflow-visible">
                    {{-- GLOBAL SEARCH — learners, applications, sections and both
                         document queues, in one box. Read-only: a result is a
                         pointer, and picking one navigates to the real screen. --}}
                    <button
                        @click="mobileSearchOpen = true; $nextTick(() => { if ($refs.mobileSearchInput) $refs.mobileSearchInput.focus(); })"
                        class="order-1 flex h-9 w-9 flex-none items-center justify-center rounded-lg border border-white/25 bg-white/10 text-blue-100 lg:hidden"
                        aria-label="Search"
                    >
                        <iconify-icon icon="solar:magnifer-linear" width="17"></iconify-icon>
                    </button>
                    <div class="relative hidden h-9.5 w-67.5 max-w-full flex-none lg:block" @click.outside="closeSearch()" @keydown.escape.window="closeSearch()">
                        <iconify-icon icon="solar:magnifer-linear" width="15" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-blue-200"></iconify-icon>
                        <input
                            x-ref="desktopSearchInput"
                            x-model="searchQuery"
                            @input="onSearchInput()"
                            @focus="if (searchResult || searchError) searchOpen = true"
                            @keydown.enter.prevent="clearTimeout(searchTimer); runSearch()"
                            placeholder="Search learners, applications…"
                            class="h-full w-full rounded-lg border border-white/22 bg-white/10 pl-8.5 pr-8 text-[12.5px] text-white placeholder:text-blue-200 outline-none"
                        >
                        <button x-show="searchQuery" x-cloak @click="clearSearch()" class="absolute right-2 top-1/2 flex h-5 w-5 -translate-y-1/2 items-center justify-center rounded-full bg-white/15 text-blue-100" title="Clear">
                            <iconify-icon icon="solar:close-circle-bold" width="14"></iconify-icon>
                        </button>

                        <div x-show="searchOpen" x-cloak x-transition class="nsb absolute left-0 right-0 top-11.5 z-70 max-h-[70vh] overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-[0_18px_44px_-10px_rgba(15,23,42,.28)] dark:border-slate-700 dark:bg-slate-800" style="width:26rem;max-width:min(26rem,calc(100vw - 2rem))">
                            <div x-show="searchBusy" class="flex items-center gap-2.5 px-3 py-3.5 text-[12px] text-slate-500">
                                <svg class="h-3.5 w-3.5 flex-none animate-spin text-[#0d4c8f]" viewBox="0 0 24 24" fill="none">
                                    <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-20"></circle>
                                    <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                                </svg>
                                Searching…
                            </div>

                            <div x-show="searchError" role="status" class="flex items-center justify-between gap-3 px-3 py-3 text-[12px] text-slate-500 dark:text-slate-300">
                                <span>Search is unavailable right now.</span>
                                <button @click="runSearch()" class="flex-none rounded-md px-2 py-1 font-semibold text-[#0d4c8f] hover:bg-blue-50 dark:text-blue-300 dark:hover:bg-slate-700">Try again</button>
                            </div>

                            <template x-if="!searchBusy && searchResult && !searchResult.total">
                                <div class="px-3 py-4 text-center">
                                    <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200">Nothing found</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">
                                        Nothing matches “<span x-text="searchResult.query"></span>” in this school year's learners, applications, sections or document queues.
                                    </div>
                                </div>
                            </template>

                            <template x-if="!searchBusy && searchResult && searchResult.total">
                                <div>
                                    <template x-for="group in searchResult.groups" :key="group.label">
                                        <div class="mb-1">
                                            <div class="flex items-center gap-1.5 px-2.5 pb-1 pt-2">
                                                <iconify-icon :icon="group.icon" width="12" class="text-slate-400"></iconify-icon>
                                                <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400" x-text="group.label"></span>
                                                <span x-show="group.more" class="text-[10px] text-slate-300" x-text="'· first ' + group.count"></span>
                                            </div>
                                            <template x-for="row in group.rows" :key="group.label + '-' + row.id">
                                                <button @click="gotoResult(group, row)" class="flex w-full items-start gap-2.5 rounded-lg border-none bg-transparent px-2.5 py-2 text-left hover:bg-[#eff6ff] dark:hover:bg-slate-700">
                                                    <div class="min-w-0 flex-1">
                                                        <div class="truncate text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="row.title"></div>
                                                        <div class="truncate text-[11px] text-slate-400" x-text="row.subtitle"></div>
                                                    </div>
                                                    <span class="mt-0.5 flex-none whitespace-nowrap rounded-full bg-slate-100 px-1.75 py-0.5 text-[9.5px] font-bold text-slate-500 dark:bg-slate-700 dark:text-slate-300" x-text="row.meta"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                    <div
                        x-show="mobileSearchOpen"
                        x-cloak
                        x-transition
                        @click.outside="closeSearch()"
                        class="fixed left-3 right-3 top-20 z-[80] lg:hidden"
                    >
                        <div class="relative h-11 rounded-xl border border-white/25 bg-[#0D4C8F] p-1.5 shadow-[0_18px_44px_-10px_rgba(15,23,42,.45)]">
                            <iconify-icon icon="solar:magnifer-linear" width="16" class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-blue-200"></iconify-icon>
                            <input
                                x-ref="mobileSearchInput"
                                x-model="searchQuery"
                                @input="onSearchInput()"
                                @keydown.enter.prevent="clearTimeout(searchTimer); runSearch()"
                                placeholder="Search learners, applications…"
                                class="h-full w-full rounded-lg border border-white/20 bg-white/10 pl-10 pr-9 text-[12.5px] text-white placeholder:text-blue-200 outline-none"
                            >
                            <button @click="clearSearch()" class="absolute right-3 top-1/2 flex h-6 w-6 -translate-y-1/2 items-center justify-center rounded-full bg-white/15 text-blue-100" aria-label="Close search">
                                <iconify-icon icon="solar:close-circle-bold" width="15"></iconify-icon>
                            </button>
                        </div>
                        <div x-show="searchResult || searchBusy || searchError" x-cloak class="mt-1.5 max-h-[65vh] overflow-y-auto rounded-xl border border-slate-200 bg-white p-1.5 shadow-[0_18px_44px_-10px_rgba(15,23,42,.28)] dark:border-slate-700 dark:bg-slate-800">
                            <div x-show="searchBusy" class="px-3 py-3 text-[12px] text-slate-500">Searching…</div>
                            <div x-show="searchError" role="status" class="flex items-center justify-between gap-3 px-3 py-3 text-[12px] text-slate-500 dark:text-slate-300">
                                <span>Search is unavailable right now.</span>
                                <button @click="runSearch()" class="flex-none rounded-md px-2 py-1 font-semibold text-[#0d4c8f] hover:bg-blue-50 dark:text-blue-300 dark:hover:bg-slate-700">Try again</button>
                            </div>
                            <template x-if="!searchBusy && searchResult && !searchResult.total">
                                <div class="px-3 py-4 text-center text-[12.5px] text-slate-500 dark:text-slate-300">Nothing found</div>
                            </template>
                            <template x-if="!searchBusy && searchResult && searchResult.total">
                                <template x-for="group in searchResult.groups" :key="'mobile-' + group.label">
                                    <div class="mb-1">
                                        <div class="px-2.5 pb-1 pt-2 text-[10px] font-bold uppercase tracking-wide text-slate-400" x-text="group.label"></div>
                                        <template x-for="row in group.rows" :key="'mobile-' + group.label + '-' + row.id">
                                            <button @click="gotoResult(group, row)" class="flex w-full items-start rounded-lg border-none bg-transparent px-2.5 py-2 text-left hover:bg-[#eff6ff] dark:hover:bg-slate-700">
                                                <span class="min-w-0 flex-1">
                                                    <span class="block truncate text-[12.5px] font-semibold text-slate-700 dark:text-slate-200" x-text="row.title"></span>
                                                    <span class="block truncate text-[11px] text-slate-400" x-text="row.subtitle"></span>
                                                </span>
                                            </button>
                                        </template>
                                    </div>
                                </template>
                            </template>
                        </div>
                    </div>
                    {{-- The active school year, from Settings. Read-only here:
                         changing it moves the whole application, so it is done
                         deliberately in Settings behind a confirmation, not from
                         a header dropdown. This menu lists the years and says
                         which is which. --}}
                    <div class="relative order-2 w-auto flex-none lg:order-none">
                        <button @click="syMenuOpen = !syMenuOpen; if (syMenuOpen) ensureTab('settings')" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-white/25 bg-white/12 px-0 sm:w-52.5 sm:justify-between sm:px-3">
                            <iconify-icon icon="solar:calendar-bold" width="15" class="flex-none text-white"></iconify-icon>
                            <span class="hidden whitespace-nowrap text-xs font-semibold text-white sm:inline">{{ 'S.Y. '.str_replace('-', '–', config('mmsc.academic_year', '2026-2027')) }}</span>
                            <span class="hidden rounded-full bg-[#dcfce7] px-1.5 py-px text-[9.5px] font-bold tracking-wide text-[#15803d] sm:inline">ACTIVE</span>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="12" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="syMenuOpen" x-cloak @click.outside="syMenuOpen = false" x-transition class="nsb fixed right-3 top-20 z-[80] max-h-[calc(100vh-5rem)] w-64 overflow-y-auto rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800 sm:absolute sm:right-0 sm:top-11.5 sm:z-60" style="scrollbar-width:none;-ms-overflow-style:none">
                            <div class="px-2.5 pb-1.5 pt-1.5 text-[10px] font-bold uppercase tracking-wide text-slate-400">School year</div>

                            <div x-show="loadingTab('settings')" class="px-2.5 py-2 text-[11.5px] text-slate-400">Loading…</div>

                            <template x-for="y in setData.years" :key="y.id">
                                <div class="flex w-full items-center justify-between gap-2 rounded-[7px] px-2.5 py-2 text-[12.5px] font-medium" :class="y.id === setData.active_year_id ? 'bg-[#eff6ff] text-[#0d4c8f]' : 'text-slate-600 dark:text-slate-300'">
                                    <span x-text="y.label"></span>
                                    <span class="text-[9.5px] font-bold tracking-wide" :class="y.id === setData.active_year_id ? 'text-[#16a34a]' : 'text-slate-400'" x-text="y.status_label.toUpperCase()"></span>
                                </div>
                            </template>

                            <template x-if="!loadingTab('settings') && !setData.years.length">
                                <div class="px-2.5 py-2 text-[11.5px] leading-relaxed text-slate-400">No school year configured — the system is running on the default.</div>
                            </template>

                            <button @click="syMenuOpen = false; activeTab = 'settings'; setTab = 1" class="mt-1 flex w-full items-center gap-1.5 rounded-[7px] border-t border-slate-100 bg-transparent px-2.5 pb-1.5 pt-2 text-left text-[11.5px] font-semibold text-[#0d4c8f] dark:border-slate-700">
                                <iconify-icon icon="solar:settings-linear" width="13"></iconify-icon>Manage in Settings
                            </button>
                        </div>
                    </div>
                    <div class="order-3 flex items-center gap-0.5 lg:order-none">
                        <button @click="dark = !dark" class="flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                            <iconify-icon :icon="dark ? 'solar:sun-2-bold' : 'solar:moon-stars-bold'" width="18"></iconify-icon>
                        </button>
                        <div class="relative">
                            <button @click="notifMenuOpen = !notifMenuOpen; if (notifMenuOpen) syncNotifications()" class="relative flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/60">
                                <iconify-icon icon="solar:bell-linear" width="18"></iconify-icon>
                                <span x-show="unreadNotifCount > 0" x-cloak class="absolute right-1.5 top-1.5 h-1.75 w-1.75 rounded-full border-[1.5px] border-white bg-red-500"></span>
                            </button>
                            <div x-show="notifMenuOpen" x-cloak @click.outside="notifMenuOpen = false" x-transition class="absolute right-0 top-11.5 z-60 w-85 max-w-[calc(100vw-32px)] overflow-hidden rounded-[10px] border border-slate-200 bg-white shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                                <div class="flex items-center justify-between border-b border-slate-100 px-3.5 py-3 dark:border-slate-700">
                                    <div class="text-[12.5px] font-bold text-slate-900 dark:text-slate-100">Notifications</div>
                                    <button @click="markAllNotifsRead()" x-show="unreadNotifCount > 0" :disabled="notificationBusy" class="border-none bg-transparent p-0 text-[11px] font-semibold text-[#0d4c8f] disabled:opacity-50">Mark all read</button>
                                </div>
                                <div class="nsb max-h-90 overflow-y-auto" style="scrollbar-width:none;-ms-overflow-style:none">
                                    <div x-show="notificationError" class="flex items-center justify-between gap-3 border-b border-amber-100 bg-amber-50 px-3.5 py-2.5 text-[11px] text-amber-800 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-200">
                                        <span>Notifications could not be refreshed.</span>
                                        <button @click="syncNotifications()" class="flex-none font-semibold underline focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500">Try again</button>
                                    </div>
                                    <div x-show="notificationLoading && !notifItems.length" class="px-3.5 py-6 text-center text-[12px] text-slate-400">Loading notifications…</div>
                                    <template x-for="nf in notifItems" :key="nf.id">
                                        <button @click="openNotification(nf)" :disabled="notificationBusy" class="flex w-full gap-2.5 border-b border-slate-100 px-3.5 py-3 text-left disabled:opacity-60 dark:border-slate-700" :class="nf.unread ? 'bg-[#f8fafc] dark:bg-slate-800' : 'bg-white dark:bg-slate-800'">
                                            <span class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg" :style="{ background: nf.tint }">
                                                <iconify-icon :icon="nf.icon" width="15" :style="{ color: nf.fg }"></iconify-icon>
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="flex items-center gap-1.5">
                                                    <span class="text-xs font-semibold text-slate-800 dark:text-slate-100" x-text="nf.title"></span>
                                                    <span x-show="nf.unread" class="h-1.5 w-1.5 flex-none rounded-full bg-[#0d4c8f]"></span>
                                                </span>
                                                <span class="mt-0.5 block text-[11.5px] leading-snug text-slate-500" x-text="nf.detail"></span>
                                                <span class="mt-1 block text-[10.5px] text-slate-400" x-text="nf.time"></span>
                                            </span>
                                        </button>
                                    </template>
                                    <div x-show="!notificationLoading && !notificationError && notifItems.length === 0" class="px-3.5 py-6 text-center text-[12px] text-slate-400">No notifications</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <span class="order-4 h-6 w-px flex-none bg-white/22 lg:order-none"></span>
                    <div class="relative order-5 flex-none lg:order-none">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-full border border-white/22 bg-white/10 py-1 pl-1 pr-2">
                            <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-full bg-gradient-to-br from-[#0d4c8f] to-[#1a73e8] text-[11.5px] font-bold text-white">{{ auth()->user()->initials }}</div>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak @click.outside="userMenuOpen = false" x-transition class="nsb fixed right-3 top-20 z-[80] max-h-[calc(100vh-5rem)] w-[calc(100vw-1.5rem)] max-w-53.5 overflow-y-auto rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-10px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800 sm:absolute sm:right-0 sm:top-11.5 sm:z-60 sm:w-53.5" style="scrollbar-width:none;-ms-overflow-style:none">
                            <div class="mb-1.5 border-b border-slate-100 px-2.5 pb-2.5 pt-2.5 dark:border-slate-700">
                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200">{{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-slate-400">{{ auth()->user()->email }}</div>
                            </div>
                            <x-two-factor-menu-item />

                            @foreach ($userMenu as $m)
                                <button
                                    type="{{ $m['label'] === 'Sign out' ? 'submit' : 'button' }}"
                                    @if ($m['label'] === 'Sign out') form="logout-form" @endif
                                    @if ($m['go']) @click="{{ $m['go'] }}" @endif
                                    class="flex w-full items-center gap-2.25 rounded-[7px] px-2.5 py-2 text-left text-[12.5px] font-medium" style="color:{{ $m['fg'] }}"
                                >
                                    <iconify-icon icon="{{ $m['icon'] }}" width="15" class="flex-none" style="color:{{ $m['fg'] }}"></iconify-icon>{{ $m['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </header>

            <main :class="activeTab === 'review' ? 'registrar-review-main' : ''" class="nsb flex-1 overflow-y-auto p-3 sm:p-4 lg:p-6">

                {{-- ================= DASHBOARD ================= --}}
                <div x-show="activeTab === 'dashboard'">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-5">
                        @foreach ($stats as $s)
                            @php $syncedLabel = in_array($s['label'], ['Total Enrolled', 'Temporarily Enrolled'], true) ? $s['label'] : null; @endphp
                            @php
                                $statClick = match ($s['label']) {
                                    'Total Enrolled' => "activeTab = 'records'",
                                    'Temporarily Enrolled' => "activeTab = 'enrollment'",
                                    'Pending Review' => "activeTab = 'review'; reviewFilterIdx = queueFilters.findIndex(f => f.label === 'Pending Review')",
                                    'For Resubmission' => "activeTab = 'review'; reviewFilterIdx = queueFilters.findIndex(f => f.label === 'For Resubmission')",
                                    'Hard Copy Pending' => "activeTab = 'review'; reviewFilterIdx = queueFilters.findIndex(f => f.label === 'Approved – Awaiting Onsite')",
                                    default => '',
                                };
                            @endphp
                            <button type="button" @click="{{ $statClick }}"
                                class="w-full rounded-xl border border-slate-200 bg-white p-5 text-left shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] transition hover:border-[#0d4c8f] hover:shadow-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0d4c8f] focus-visible:ring-offset-2 dark:border-slate-800 dark:bg-slate-900">
                                <div class="mb-3 flex items-center justify-between gap-2.5">
                                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg" style="background:{{ $s['tileBg'] }}">
                                        <iconify-icon icon="{{ $s['icon'] }}" width="21" style="color:{{ $s['tileFg'] }}"></iconify-icon>
                                    </div>
                                    {{-- Total Enrolled / Temporarily Enrolled read live off
                                         Student Records (recordsRows) instead of the
                                         server-rendered figure, which only counted
                                         admission applications and missed every
                                         batch-imported learner. --}}
                                    @if ($syncedLabel === 'Total Enrolled' || $syncedLabel === 'Temporarily Enrolled')
                                        {{-- The roster arrives just after the page paints, so
                                             hold the space rather than printing a 0 the figure
                                             is about to contradict. --}}
                                        <div x-show="loadingRoster()" x-cloak class="h-[30px] w-14 animate-pulse rounded bg-slate-100 dark:bg-slate-800"></div>
                                        <h3 x-show="!loadingRoster()" class="m-0 text-[30px] font-bold leading-none tracking-tight" :class="{{ $syncedLabel === 'Temporarily Enrolled' ? 'temporarilyEnrolledCount === 0' : 'false' }} ? 'text-slate-300 dark:text-slate-600' : 'text-slate-900 dark:text-slate-100'" x-text="{{ $syncedLabel === 'Total Enrolled' ? 'totalEnrolledCount' : 'temporarilyEnrolledCount' }}">{{ $s['value'] }}</h3>
                                    @else
                                        <h3 class="m-0 text-[30px] font-bold leading-none tracking-tight {{ (int) $s['value'] === 0 && $s['label'] !== 'Total Enrolled' ? 'text-slate-300 dark:text-slate-600' : 'text-slate-900 dark:text-slate-100' }}">{{ $s['value'] }}</h3>
                                    @endif
                                </div>
                                <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-300">{{ $s['label'] }}</p>
                                <p class="m-0 mt-0.5 text-[11.5px] text-slate-400">{{ $s['sub'] }}</p>
                                @if ($syncedLabel === 'Total Enrolled')
                                    <p class="mt-2.5 flex items-center gap-1 text-[11px]" :style="{ color: temporarilyEnrolledCount ? '#f29c35' : '#22c55e' }">
                                        <iconify-icon :icon="temporarilyEnrolledCount ? 'solar:lock-keyhole-minimalistic-linear' : 'solar:check-circle-linear'" width="12"></iconify-icon>
                                        <span x-text="temporarilyEnrolledCount + ' still temporary'"></span>
                                    </p>
                                @else
                                    <p class="mt-2.5 flex items-center gap-1 text-[11px]" style="color:{{ $s['deltaColor'] }}">
                                        <iconify-icon icon="{{ $s['deltaIcon'] }}" width="12"></iconify-icon>{{ $s['delta'] }}
                                    </p>
                                @endif
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @foreach ($quickActions as $i => $q)
                            @php
                                $quickClick = match ($i) {
                                    0 => "activeTab = 'records'; rosterPickerOpen = true",
                                    1 => "activeTab = 'records'; reactivationDetail = null; reactivationResults = []; reactivationOpen = true",
                                    2 => "activeTab = 'requests'; reqTab = 1",
                                    default => '',
                                };
                            @endphp
                            <button type="button" @click="{{ $quickClick }}" class="flex h-11 w-full items-center gap-3 rounded-xl border border-slate-200 bg-white px-4 text-left text-[12.5px] font-medium text-slate-700 transition hover:border-[#0d4c8f] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0d4c8f] dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200">
                                <iconify-icon icon="{{ $q['icon'] }}" width="17" style="color:{{ $q['fg'] }}"></iconify-icon>
                                <span class="min-w-0 flex-1 truncate">{{ $q['label'] }}</span>
                                <iconify-icon icon="solar:arrow-right-linear" width="14" class="text-slate-400"></iconify-icon>
                            </button>
                        @endforeach
                    </div>

                    <div class="mt-5 grid grid-cols-1 items-start gap-5 lg:grid-cols-[2fr_1fr]">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-4 flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <iconify-icon icon="solar:clock-circle-linear" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Oldest Items in Review Queue</h3>
                                </div>
                                <button @click="activeTab = 'review'" class="flex h-7 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.75 text-[11px] font-medium text-slate-500 dark:border-slate-700 dark:bg-slate-900">
                                    Open queue <iconify-icon icon="solar:arrow-right-linear" width="11"></iconify-icon>
                                </button>
                            </div>
                            @if (count($dashQueue))
                            <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-125 border-collapse text-left text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 dark:border-slate-800">
                                        <th class="pb-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Applicant</th>
                                        <th class="pb-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Level</th>
                                        <th class="pb-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Type</th>
                                        <th class="pb-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Waiting</th>
                                        <th class="pb-2.5 text-right text-[11px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($dashQueue as $q)
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="py-2.75">
                                                <div class="font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300">{{ $q['name'] }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $q['reference_code'] }}</div>
                                            </td>
                                            <td class="py-2.75 pr-2 text-slate-500">{{ $q['level'] }}</td>
                                            <td class="py-2.75 pr-2 text-slate-500">{{ $q['type'] }}</td>
                                            <td class="py-2.75 pr-2 font-semibold" style="color:{{ $q['age_color'] }}">{{ $q['age_label'] }}</td>
                                            <td class="py-2.75">
                                                <div class="flex items-center justify-end gap-2">
                                                    <span class="whitespace-nowrap rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $q['chip_bg'] }};color:{{ $q['chip_fg'] }}">{{ $q['status_label'] }}</span>
                                                    {{-- Straight into the queue with this applicant already open. --}}
                                                    <button @click="activeTab = 'review'; reviewFilterIdx = 0; openApplicant({{ $q['id'] }})" class="inline-flex flex-none items-center gap-1 whitespace-nowrap rounded-md px-2 py-1 text-[11px] font-semibold text-slate-400 hover:bg-[#eff6ff] hover:text-[#0d4c8f]">
                                                        Review <iconify-icon icon="solar:arrow-right-linear" width="11"></iconify-icon>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            </div>
                            @else
                                <div class="flex items-center justify-center gap-2 py-6 text-center">
                                    <iconify-icon icon="solar:check-circle-bold" width="17" class="flex-none text-emerald-600"></iconify-icon>
                                    <p class="m-0 text-[12px] text-slate-500 dark:text-slate-400">Nothing is waiting for review — the queue is clear.</p>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-col gap-5">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-4 flex items-center gap-2.5">
                                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800">
                                    <iconify-icon icon="solar:danger-triangle-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                </div>
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Needs Attention</h3>
                            </div>
                            {{-- Only live counts appear: an empty desk should read as
                                 empty, not as a column of zeroes. --}}
                            <div class="flex flex-col gap-2.5">
                                @forelse ($alerts as $a)
                                    <button @click="activeTab = 'review'; reviewFilterIdx = queueFilters.findIndex(f => f.label === {{ Illuminate\Support\Js::from($a['filter']) }})" class="flex w-full items-center justify-between rounded-lg border px-3 py-2.5 text-left" style="border-color:{{ $a['border'] }};background:{{ $a['bg'] }}">
                                        <div class="flex min-w-0 items-center gap-2.25">
                                            <iconify-icon icon="{{ $a['icon'] }}" width="15" class="flex-none" style="color:{{ $a['fg'] }}"></iconify-icon>
                                            <span class="text-[11.5px] leading-snug text-slate-700">{{ $a['text'] }}</span>
                                        </div>
                                        <span class="ml-2 flex-none text-xs font-bold" style="color:{{ $a['fg'] }}">{{ $a['count'] }}</span>
                                    </button>
                                @empty
                                    <div class="flex items-center gap-2.25 rounded-lg border border-[#bbf7d0] bg-[#f0fdf4] px-3 py-3">
                                        <iconify-icon icon="solar:check-circle-bold" width="15" class="flex-none text-[#16a34a]"></iconify-icon>
                                        <span class="text-[11.5px] leading-snug text-slate-700">Nothing needs your attention right now.</span>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-3 flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <iconify-icon icon="solar:chart-square-bold" width="17" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Enrollment Status Breakdown</h3>
                                </div>
                                <span class="text-[10.5px] text-slate-400">{{ $statusOverview['total'] }} {{ Str::plural('application', $statusOverview['total']) }}</span>
                            </div>
                            <div class="flex flex-col gap-2.5">
                                @forelse ($bars as $b)
                                    <div>
                                        <div class="mb-1 flex justify-between gap-3">
                                            <span class="min-w-0 truncate text-[11px] text-slate-500">{{ $b['label'] }}</span>
                                            <span class="flex-none text-[11px] font-bold text-slate-900 dark:text-slate-100">{{ $b['value'] }}</span>
                                        </div>
                                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                            <div class="h-1.5 rounded-full" style="width:{{ $b['pct'] }}%;background:{{ $b['color'] }}"></div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="py-3 text-center text-[11px] text-slate-400">No submitted applications yet this school year.</div>
                                @endforelse
                            </div>
                        </div>
                        </div>
                    </div>

                    {{-- Both queues below are hidden when empty, and until their
                         fetch lands "empty" and "not known yet" look the same.
                         This says which, so an absent queue can be trusted as
                         absent rather than as a card that never arrived. --}}
                    <div x-show="loadingSrc('syncDashboard')" x-cloak class="mt-5 flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-5.5 py-4 text-[12.5px] text-slate-500 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <svg class="h-4 w-4 flex-none animate-spin text-[#0d4c8f]" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" class="opacity-20"></circle>
                            <path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                        </svg>
                        <span role="status">Checking the correction and promotion queues…</span>
                    </div>

                    <template x-if="reactivationCount">
                        <section class="mt-5 rounded-xl border border-violet-200 bg-white p-5 shadow-sm dark:border-violet-900 dark:bg-slate-900">
                            <div class="flex items-center justify-between gap-3">
                                <div><h3 class="m-0 text-sm font-bold text-slate-900 dark:text-white">Balik-Aral / Reactivations</h3><p class="m-0 mt-1 text-xs text-slate-500">Requests waiting for review</p></div>
                                <span class="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-bold text-violet-700" x-text="reactivationCount + ' open'"></span>
                            </div>
                            <div class="mt-4 flex gap-2"><input x-model="reactivationQuery" @keydown.enter="searchReactivations()" placeholder="Find a former learner by name, Student No. or LRN" class="min-w-0 flex-1 rounded-lg border border-slate-200 px-3 py-2 text-xs dark:border-slate-700 dark:bg-slate-800 dark:text-white"><button @click="searchReactivations()" class="rounded-lg bg-[#0d4c8f] px-3 py-2 text-xs font-semibold text-white">Search</button></div>
                            <div class="mt-2 divide-y divide-slate-100 dark:divide-slate-800"><template x-for="r in reactivationResults" :key="r.id"><button @click="reactivateFromRecord(r.id)" class="flex w-full justify-between py-2 text-left text-xs"><span><strong x-text="r.name"></strong><span class="ml-2 text-slate-500" x-text="r.student_no + ' · ' + r.grade"></span></span><span class="font-semibold text-violet-700">Reactivate</span></button></template></div>
                            <div class="mt-3 divide-y divide-slate-100 dark:divide-slate-800"><template x-for="r in reactivationRows" :key="'req-' + r.id"><button @click="openReactivation(r.id)" class="flex w-full justify-between py-2 text-left text-xs"><span><strong x-text="r.name"></strong><span class="ml-2 text-slate-500" x-text="r.reference_code"></span></span><span class="font-semibold text-slate-500" x-text="r.status"></span></button></template></div>
                        </section>
                    </template>
                    <template x-teleport="body">
                    <div x-show="reactivationOpen" x-cloak class="fixed inset-0 z-[120] flex justify-end bg-slate-950/40" @click.self="reactivationOpen=false">
                        <aside class="h-full w-full max-w-xl overflow-y-auto bg-white p-6 shadow-2xl dark:bg-slate-900">
                            <div class="flex items-center justify-between"><h2 class="m-0 text-lg font-bold">Returning learner review</h2><button @click="reactivationOpen=false" class="text-slate-500">Close</button></div>
                            <div x-show="!reactivationDetail" class="mt-5"><p class="text-xs text-slate-500">Search eligible archived records by name, Student No. or LRN.</p><div class="flex gap-2"><input x-model="reactivationQuery" @keydown.enter="searchReactivations()" class="min-w-0 flex-1 rounded border p-2 text-xs" placeholder="Find a former learner"><button @click="searchReactivations()" class="rounded bg-[#0d4c8f] px-3 text-xs font-bold text-white">Search</button></div><template x-for="r in reactivationResults" :key="'arch-' + r.id"><button @click="reactivateFromRecord(r.id)" class="mt-2 flex w-full justify-between rounded border p-3 text-left text-xs"><span><strong x-text="r.name"></strong><span class="ml-2 text-slate-500" x-text="r.student_no + ' · ' + r.grade"></span></span><span class="font-semibold text-violet-700">Reactivate</span></button></template></div>
                            <template x-if="reactivationDetail"><div class="mt-5 space-y-4 text-sm">
                                <div class="rounded-lg bg-slate-50 p-4 dark:bg-slate-800"><div class="font-bold" x-text="reactivationDetail.record.name"></div><div class="mt-1 text-xs text-slate-500" x-text="reactivationDetail.record.student_no + ' · ' + reactivationDetail.record.academic_year + ' · ' + reactivationDetail.record.grade"></div><div class="mt-3 text-xs">Prior year obligations: <strong x-text="'₱' + Number(reactivationDetail.record.prior_balance || 0).toLocaleString()"></strong><span class="ml-1 text-slate-500">(read only)</span></div><template x-for="(ob,i) in reactivationDetail.record.prior_obligations" :key="i"><div class="mt-1 flex justify-between text-[11px] text-slate-500"><span x-text="ob.label"></span><span x-text="'₱' + Number(ob.balance || 0).toLocaleString()"></span></div></template><div x-show="reactivationDetail.record.balance_blocking" class="mt-2 text-[11px] font-semibold text-red-600">Prior balance settlement is required by school configuration.</div></div>
                                <div class="text-xs text-slate-500">Latest result history</div><template x-for="a in reactivationDetail.record.records" :key="a.school_year"><div class="text-xs" x-text="a.school_year + ' · ' + a.grade_level + ' · ' + (a.eosy_result || 'No result')"></div></template>
                                <div x-show="reactivationDetail.request.status === 'pending'" class="space-y-3"><div class="text-xs text-slate-600">Academic proposal: <strong x-text="reactivationDetail.record.proposed_grade || 'No proposal — select a grade and explain the decision below.'"></strong></div><label class="block text-xs font-semibold">Confirmed entry grade<select x-model="reactivationGrade" class="mt-1 w-full rounded border p-2"><template x-for="n in 12" :key="n"><option :value="'Grade ' + n" x-text="'Grade ' + n"></option></template></select></label><label class="block text-xs font-semibold">SHS strand when required<select x-model="reactivationStrand" class="mt-1 w-full rounded border p-2"><option value="">Choose strand</option><option value="stem">STEM</option><option value="abm">ABM</option><option value="humss">HUMSS</option><option value="ict">ICT</option><option value="tourism">Tourism</option><option value="cookery">Cookery</option><option value="industrial-arts">Industrial Arts</option><option value="bread-pastry">Bread &amp; Pastry Production</option></select></label><label class="block text-xs font-semibold">Decision note / decline reason<textarea x-model="reactivationNote" class="mt-1 w-full rounded border p-2" rows="3"></textarea></label><label class="block text-xs font-semibold">Fresh subsidy declaration<select x-model="reactivationVoucher" class="mt-1 w-full rounded border p-2"><option value="">No subsidy declaration</option><option value="PEAC ESC Grantee">PEAC ESC Grantee</option><option value="Public JHS Graduate">Public JHS Graduate</option><option value="Private JHS Non-ESC Graduate (QVA Applicant)">Private JHS Non-ESC Graduate (QVA Applicant)</option></select></label><div x-show="reactivationError" class="text-xs text-red-600" x-text="reactivationError"></div><div class="flex gap-2"><button @click="decideReactivation('approve')" class="rounded bg-emerald-700 px-3 py-2 text-xs font-bold text-white">Approve for payment</button><button @click="decideReactivation('decline')" class="rounded bg-red-700 px-3 py-2 text-xs font-bold text-white">Decline</button></div></div>
                                <div x-show="reactivationDetail.request.review_status === 'payment_cleared'" class="space-y-3"><p class="text-xs text-slate-600">Approval authorizes the return. Enrollment remains gated on Accounting clearing payment.</p><label class="block text-xs font-semibold">Confirmed contact email for temporary credential<input type="email" x-model="reactivationEmail" class="mt-1 w-full rounded border p-2"></label><button @click="confirmReactivationEnrollment()" class="rounded bg-[#0d4c8f] px-3 py-2 text-xs font-bold text-white">Confirm enrollment</button></div>
                            </div></template>
                        </aside>
                    </div>
                    </template>

                    {{-- DATA CORRECTION QUEUE — families asking the Registrar to
                         change a locked field. Hidden entirely when empty: an
                         absent queue should read as absent, not as a zero. --}}
                    <template x-if="corrCount">
                        <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5.5 py-4 dark:border-slate-800">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#faf5ff]">
                                        <iconify-icon icon="solar:pen-new-square-bold" width="18" class="text-[#a855f7]"></iconify-icon>
                                    </div>
                                    <div>
                                        <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Data Correction Queue</h3>
                                        <p class="m-0 mt-0.5 text-[11.5px] text-slate-400">Requests from student and parent portals — each needs a document checked before it changes the record</p>
                                    </div>
                                </div>
                                <span class="rounded-full bg-[#faf5ff] px-2.5 py-1 text-[11px] font-bold text-[#a855f7]" x-text="corrCount + ' pending'"></span>
                            </div>
                            <div class="nsb overflow-x-auto">
                                <table class="w-full min-w-170 border-collapse text-[12.5px]">
                                    <thead>
                                        <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                            <th class="px-5.5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Field</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Current → Requested</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Filed by</th>
                                            <th class="px-5.5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="r in corrQueue" :key="r.id">
                                            <tr class="border-b border-slate-100 dark:border-slate-800">
                                                <td class="px-5.5 py-3">
                                                    <div class="font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300" x-text="r.learner"></div>
                                                    <div class="text-[11px] text-slate-400"><span x-text="r.student_no"></span> · <span x-text="r.grade"></span></div>
                                                </td>
                                                <td class="px-3 py-3 text-slate-600 dark:text-slate-300" x-text="r.field"></td>
                                                <td class="px-3 py-3">
                                                    <div class="text-[11.5px] text-slate-400" x-text="r.current_value"></div>
                                                    <div class="text-[12px] font-semibold text-slate-700 dark:text-slate-200" x-text="'→ ' + r.requested_value"></div>
                                                </td>
                                                <td class="px-3 py-3">
                                                    <div class="text-[12px] text-slate-600 dark:text-slate-300" x-text="r.requester"></div>
                                                    <div class="text-[11px] text-slate-400"><span x-text="r.requester_role"></span> · <span x-text="r.filed_on"></span></div>
                                                </td>
                                                <td class="px-5.5 py-3 text-right">
                                                    <button @click="openCorrection(r.id)" class="rounded-[7px] border-none bg-[#0d4c8f] px-3 py-1.75 text-[11.5px] font-semibold text-white">Review</button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>

                    {{-- PROMOTION AND SF9 REVIEW — end-of-year results submitted
                         by Class Advisers. Accepting one writes the permanent
                         record; publishing it to the family is a separate act,
                         so a result can be corrected after it is agreed but
                         before anybody outside the school has seen it. Hidden
                         entirely when empty, same rule as the queue above. --}}
                    <template x-if="cardCount">
                        <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5.5 py-4 dark:border-slate-800">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#eff6ff]">
                                        <iconify-icon icon="solar:diploma-verified-bold" width="18" class="text-[#0d4c8f]"></iconify-icon>
                                    </div>
                                    <div>
                                        <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Promotion &amp; SF9 Review</h3>
                                        <p class="m-0 mt-0.5 text-[11.5px] text-slate-400">End-of-year results from Class Advisers — accepting writes the permanent record, publishing releases it to the family</p>
                                    </div>
                                </div>
                                <div class="flex gap-1.5">
                                    <span x-show="reportCards.counts.for_review" class="rounded-full bg-[#fef3c7] px-2.5 py-1 text-[11px] font-bold text-[#a16207]" x-text="reportCards.counts.for_review + ' for review'"></span>
                                    <span x-show="reportCards.counts.finalized" class="rounded-full bg-[#dbeafe] px-2.5 py-1 text-[11px] font-bold text-[#1d4ed8]" x-text="reportCards.counts.finalized + ' to publish'"></span>
                                </div>
                            </div>
                            <div class="nsb overflow-x-auto">
                                <table class="w-full min-w-190 border-collapse text-[12.5px]">
                                    <thead>
                                        <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                            <th class="px-5.5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Average</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Action taken</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Honors</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                                            <th class="px-5.5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <template x-for="c in reportCards.rows" :key="c.id">
                                            <tr class="border-b border-slate-100 dark:border-slate-800">
                                                <td class="px-5.5 py-3">
                                                    <div class="font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300" x-text="c.name"></div>
                                                    <div class="text-[11px] text-slate-400"><span x-text="c.section"></span> · <span x-text="c.adviser"></span></div>
                                                </td>
                                                <td class="px-3 py-3 tabular-nums font-semibold text-slate-700 dark:text-slate-200" x-text="c.general_average === null ? '—' : Number(c.general_average).toFixed(2)"></td>
                                                <td class="px-3 py-3">
                                                    <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + c.result_bg + ';color:' + c.result_fg" x-text="c.result_label"></span>
                                                    <div x-show="c.back_subjects" class="mt-1 text-[10.5px] text-slate-400" x-text="c.back_subjects"></div>
                                                </td>
                                                <td class="px-3 py-3">
                                                    <div class="text-slate-600 dark:text-slate-300" x-text="c.honors_label || '—'"></div>
                                                    <div x-show="c.honors_eligibility_label" class="text-[10.5px] font-semibold"
                                                         :class="c.honors_eligibility === 'qualified' ? 'text-[#15803d]' : (c.honors_eligibility === 'for_review' ? 'text-[#a16207]' : 'text-slate-400')"
                                                         x-text="c.honors_eligibility_label"></div>
                                                </td>
                                                <td class="px-3 py-3">
                                                    <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="'background:' + c.status_bg + ';color:' + c.status_fg" x-text="c.status_label"></span>
                                                </td>
                                                <td class="px-5.5 py-3 text-right">
                                                    <button @click="openCard(c.id)" class="rounded-[7px] border-none bg-[#0d4c8f] px-3 py-1.75 text-[11.5px] font-semibold text-white" x-text="c.can_approve ? 'Review' : 'Publish'"></button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>

                    <div class="mt-5 grid grid-cols-1 items-start gap-5 lg:grid-cols-3">
                        {{-- Enrollment Status and Student Status are two
                             independent axes — see the four-status-axes rule
                             everywhere else in this portal — and must not
                             share one chart the way the old "Student Status
                             Overview" donut did (it was actually admission
                             review-status, mislabeled). Two charts, stacked in
                             separate, equal dashboard cards, each reactive
                             off Student Records' own live data. --}}
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                                <div class="mb-4 flex items-center justify-between">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800">
                                            <iconify-icon icon="solar:pie-chart-2-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                        </div>
                                        <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Enrollment Status</h3>
                                    </div>
                                    <span class="text-[11px] text-slate-400">All levels</span>
                                </div>
                                {{-- The roster arrives just after paint; show the shape of
                                     the chart rather than an empty ring reading 0. --}}
                                <div x-show="loadingRoster()" x-cloak class="flex flex-col items-center gap-4">
                                    <div class="h-30 w-30 animate-pulse rounded-full bg-slate-100 dark:bg-slate-800"></div>
                                    <div class="flex w-full flex-col gap-2.5">
                                        <div class="h-3 w-2/3 animate-pulse rounded bg-slate-100 dark:bg-slate-800"></div>
                                        <div class="h-3 w-1/2 animate-pulse rounded bg-slate-100 dark:bg-slate-800"></div>
                                        <div class="h-3 w-3/5 animate-pulse rounded bg-slate-100 dark:bg-slate-800"></div>
                                    </div>
                                </div>
                                <div x-show="!loadingRoster()" class="flex flex-col items-center gap-4">
                                    <div class="relative h-30 w-30 rounded-full" :style="{ background: 'conic-gradient(' + enrollmentStatusChart.gradient + ')' }">
                                        <div class="absolute inset-5.5 flex flex-col items-center justify-center rounded-full bg-white dark:bg-slate-900">
                                            <span class="text-xl font-bold leading-none text-slate-900 dark:text-slate-100" x-text="enrollmentStatusChart.total"></span>
                                            <span class="mt-0.5 text-[9.5px] text-slate-400">learners</span>
                                        </div>
                                    </div>
                                    <div class="flex w-full flex-col gap-2.5">
                                        <template x-for="x in enrollmentStatusChart.slices" :key="x.label">
                                            <div class="flex items-center gap-2.25">
                                                <span class="h-2.25 w-2.25 flex-none rounded-[3px]" :style="{ background: x.color }"></span>
                                                <span class="min-w-0 flex-1 text-xs text-slate-600 dark:text-slate-400" x-text="x.label"></span>
                                                <span class="flex-none text-xs font-bold text-slate-900 dark:text-slate-100" x-text="x.value"></span>
                                                <span class="w-9.5 flex-none text-right text-[10.5px] text-slate-400" x-text="x.pct"></span>
                                            </div>
                                        </template>
                                        <div x-show="!enrollmentStatusChart.slices.length" class="text-[11.5px] text-slate-400">No learners on the roster yet this school year.</div>
                                    </div>
                                </div>
                            </div>

                            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                                <div class="mb-4 flex items-center justify-between">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800">
                                            <iconify-icon icon="solar:user-check-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                        </div>
                                        <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Student Status</h3>
                                    </div>
                                    <span class="text-[11px] text-slate-400">All levels</span>
                                </div>
                                {{-- The roster arrives just after paint; show the shape of
                                     the chart rather than an empty ring reading 0. --}}
                                <div x-show="loadingRoster()" x-cloak class="flex flex-col items-center gap-4">
                                    <div class="h-30 w-30 animate-pulse rounded-full bg-slate-100 dark:bg-slate-800"></div>
                                    <div class="flex w-full flex-col gap-2.5">
                                        <div class="h-3 w-2/3 animate-pulse rounded bg-slate-100 dark:bg-slate-800"></div>
                                        <div class="h-3 w-1/2 animate-pulse rounded bg-slate-100 dark:bg-slate-800"></div>
                                        <div class="h-3 w-3/5 animate-pulse rounded bg-slate-100 dark:bg-slate-800"></div>
                                    </div>
                                </div>
                                <div x-show="!loadingRoster()" class="flex flex-col items-center gap-4">
                                    <template x-if="studentStatusChart.slices.length === 1">
                                        <div class="flex flex-col items-center gap-3">
                                            <div class="relative h-30 w-30 rounded-full" :style="{ background: 'conic-gradient(' + studentStatusChart.gradient + ')' }">
                                                <div class="absolute inset-5.5 flex flex-col items-center justify-center rounded-full bg-white dark:bg-slate-900">
                                                    <span class="text-xl font-bold leading-none text-slate-900 dark:text-slate-100" x-text="studentStatusChart.total"></span>
                                                    <span class="mt-0.5 text-[9.5px] text-slate-400">learners</span>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1.5 text-[12px] font-semibold text-slate-700 dark:text-slate-200">
                                                <iconify-icon icon="solar:check-circle-bold" width="16" class="flex-none text-emerald-600"></iconify-icon>
                                                <span x-text="'All ' + studentStatusChart.total + ' learners are ' + studentStatusChart.slices[0].label"></span>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="studentStatusChart.slices.length !== 1">
                                        <div class="flex flex-col items-center gap-4">
                                            <div class="relative h-30 w-30 rounded-full" :style="{ background: 'conic-gradient(' + studentStatusChart.gradient + ')' }">
                                                <div class="absolute inset-5.5 flex flex-col items-center justify-center rounded-full bg-white dark:bg-slate-900">
                                                    <span class="text-xl font-bold leading-none text-slate-900 dark:text-slate-100" x-text="studentStatusChart.total"></span>
                                                    <span class="mt-0.5 text-[9.5px] text-slate-400">learners</span>
                                                </div>
                                            </div>
                                            <div class="flex w-full flex-col gap-2.5">
                                                <template x-for="x in studentStatusChart.slices" :key="x.label">
                                                    <div class="flex items-center gap-2.25">
                                                        <span class="h-2.25 w-2.25 flex-none rounded-[3px]" :style="{ background: x.color }"></span>
                                                        <span class="min-w-0 flex-1 text-xs text-slate-600 dark:text-slate-400" x-text="x.label"></span>
                                                        <span class="flex-none text-xs font-bold text-slate-900 dark:text-slate-100" x-text="x.value"></span>
                                                        <span class="w-9.5 flex-none text-right text-[10.5px] text-slate-400" x-text="x.pct"></span>
                                                    </div>
                                                </template>
                                                <div x-show="!studentStatusChart.slices.length" class="text-[11.5px] text-slate-400">No learners on the roster yet this school year.</div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-4.5 flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800">
                                        <iconify-icon icon="solar:users-group-rounded-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    </div>
                                    <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Gender Distribution</h3>
                                </div>
                                <span class="text-[11px] text-slate-400">{{ $genderTotal }} enrolled</span>
                            </div>
                            <div class="mb-5 flex flex-col items-center gap-4 sm:flex-row">
                                <div class="relative h-24 w-24 flex-none">
                                    <svg width="96" height="96" viewBox="0 0 112 112" style="transform:rotate(-90deg)">
                                        <circle cx="56" cy="56" r="46" fill="none" stroke="#f1f5f9" stroke-width="14"></circle>
                                        <circle cx="56" cy="56" r="46" fill="none" stroke="#ec4899" stroke-width="14" stroke-dasharray="{{ $genderRingCircumference }}" stroke-dashoffset="0" stroke-linecap="round"></circle>
                                        <circle cx="56" cy="56" r="46" fill="none" stroke="#2563eb" stroke-width="14" stroke-dasharray="{{ $genderRingCircumference }}" stroke-dashoffset="{{ $genderRingCircumference - $genderRingMaleDash }}" stroke-linecap="round"></circle>
                                    </svg>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                                        <span class="text-xl font-bold leading-none text-slate-900 dark:text-slate-100">{{ $genderTotal }}</span>
                                        <span class="mt-0.5 text-[9px] text-slate-400">enrolled</span>
                                    </div>
                                </div>
                                <div class="flex w-full flex-col gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-[9px] bg-[#eff6ff]">
                                            <iconify-icon icon="solar:men-bold" width="18" class="text-[#2563eb]"></iconify-icon>
                                        </div>
                                        <div>
                                            <div class="flex items-baseline justify-between">
                                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Male</span>
                                                <span class="text-[15px] font-bold text-[#2563eb]">{{ $genderTotals['male'] }}</span>
                                            </div>
                                            <span class="text-[10.5px] text-slate-400">{{ $genderTotal > 0 ? $genderMalePct.'% of enrollees' : '0% of enrollees' }}</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-[9px] bg-[#fdf2f8]">
                                            <iconify-icon icon="solar:women-bold" width="18" class="text-[#db2777]"></iconify-icon>
                                        </div>
                                        <div>
                                            <div class="flex items-baseline justify-between">
                                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Female</span>
                                                <span class="text-[15px] font-bold text-[#db2777]">{{ $genderTotals['female'] }}</span>
                                            </div>
                                            <span class="text-[10.5px] text-slate-400">{{ $genderTotal > 0 ? $genderFemalePct.'% of enrollees' : '0% of enrollees' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-col gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                                <div class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">By level</div>
                                @foreach ($genderByLevel as $g)
                                    @php
                                        $levelMale = (int) ($g['male'] ?? explode(' / ', $g['counts'])[0] ?? 0);
                                        $levelFemale = (int) ($g['female'] ?? explode(' / ', $g['counts'])[1] ?? 0);
                                        $levelTotal = $levelMale + $levelFemale;
                                    @endphp
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-20 flex-none text-[11.5px] text-slate-500">{{ $g['level'] }}</span>
                                        <span class="flex h-1.5 flex-1 gap-0.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                        @if ($levelTotal > 0)
                                            <span class="rounded-full bg-[#2563eb]" style="width:{{ $g['malePct'] }}"></span>
                                            <span class="rounded-full bg-[#db2777]" style="width:{{ $g['femalePct'] }}"></span>
                                        @endif
                                        </span>
                                        <span class="flex w-20 flex-none justify-end gap-2 text-right text-[10.5px] font-semibold">
                                            @if ($levelTotal > 0)
                                                <span class="text-[#2563eb]">M {{ $levelMale }}</span>
                                                <span class="text-[#db2777]">F {{ $levelFemale }}</span>
                                            @else
                                                <span class="text-slate-400">No learners</span>
                                            @endif
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-[2fr_1fr]">
                    <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <div class="mb-4 flex items-center justify-between">
                            <div class="flex items-center gap-2.5">
                                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800">
                                    <iconify-icon icon="solar:calendar-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                </div>
                                <div>
                                    <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Registrar Calendar</h3>
                                    <p class="m-0 mt-0.5 text-[11px] text-slate-400">Enrollment periods, deadlines, and school events</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button @click="dashCalPrev()" class="flex h-7.5 w-7.5 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:border-slate-700 dark:bg-slate-900">
                                    <iconify-icon icon="solar:alt-arrow-left-bold" width="14"></iconify-icon>
                                </button>
                                <span class="min-w-32 text-center text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="dashCalLabel"></span>
                                <button @click="dashCalNext()" class="flex h-7.5 w-7.5 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:border-slate-700 dark:bg-slate-900">
                                    <iconify-icon icon="solar:alt-arrow-right-bold" width="14"></iconify-icon>
                                </button>
                                <button @click="dashCalToday()" class="ml-1 h-7.5 rounded-[7px] border border-slate-200 bg-white px-2.5 text-[11px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Today</button>
                            </div>
                        </div>
                        <div class="mb-1 grid grid-cols-7 gap-1">
                            @foreach ($weekdays as $w)
                                <div class="p-1 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $w }}</div>
                            @endforeach
                        </div>
                        <div class="grid grid-cols-7 gap-1">
                            <template x-for="n in dashCalFirstWeekday" :key="'pad-' + n">
                                <div></div>
                            </template>
                            <template x-for="d in dashCalDaysInMonth" :key="d">
                                <button
                                    @click="dashSelDay = d"
                                    :class="dashIsToday(d) ? 'border-[#0d4c8f] bg-[#eff6ff] ring-2 ring-[#0d4c8f]' : (dashSelDay === d ? 'border-[#0d4c8f] bg-[#eff6ff]' : 'border-slate-200 bg-white dark:bg-slate-900')"
                                    :style="dashDayEvents(d).length ? (dark ? 'background-color:#12324a' : 'background-color:#eff6ff') : ''"
                                    class="relative flex h-9 flex-col items-start justify-between rounded-lg border p-1 dark:border-slate-800 sm:h-10 sm:p-1.5"
                                >
                                    <span class="flex w-full items-center justify-between text-xs font-medium text-slate-700 dark:text-slate-300" x-text="d"></span>
                                    <span x-show="dashIsToday(d)" class="absolute right-1.5 top-1.5 h-1.5 w-1.5 rounded-full bg-[#0d4c8f]"></span>
                                    <span x-show="dashDayEvents(d).length" class="hidden max-w-full items-center truncate rounded-md bg-[#0d4c8f] px-1.5 py-0.5 text-[9px] font-semibold leading-tight text-white dark:bg-mmsc-sky dark:text-slate-950 sm:inline-flex" x-text="dashDayEvents(d)[0].label + (dashDayEvents(d).length > 1 ? ' +' + (dashDayEvents(d).length - 1) : '')"></span>
                                    <span class="flex gap-0.75 sm:hidden">
                                        <template x-for="ev in dashDayEvents(d)" :key="ev.id">
                                            <span class="h-1.25 w-1.25 rounded-full" :style="'background:#' + ev.fill"></span>
                                        </template>
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div class="flex flex-col gap-5">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <h3 class="m-0 mb-3 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Calendar legend</h3>
                            <div class="flex flex-wrap gap-x-4 gap-y-2">
                                <template x-for="l in dashCalLegend" :key="l.key">
                                    <div class="flex items-center gap-1.5">
                                        <span class="h-2 w-2 rounded-full" :style="'background:#' + l.fill"></span>
                                        <span class="text-[11px] text-slate-500 dark:text-slate-400" x-text="l.label"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="flex min-h-0 flex-1 flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-2.5 flex items-baseline justify-between gap-2.5">
                                <span class="text-[12.5px] font-semibold text-slate-900 dark:text-slate-100">Incoming events this month</span>
                                <span class="text-[11px] text-slate-400" x-text="dashUpcomingEvents.length + (dashUpcomingEvents.length === 1 ? ' event' : ' events')"></span>
                            </div>
                            <div class="nsb flex max-h-72 flex-col gap-1.5 overflow-y-auto">
                                <template x-for="e in dashUpcomingEvents" :key="'upcoming-' + e.id">
                                    <button @click="dashSelDay = Number(e.visible_date.slice(8, 10))" class="flex w-full items-center gap-2.25 rounded-lg border border-slate-200 bg-white px-2.75 py-2.25 text-left hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:hover:bg-slate-800">
                                        <span class="h-2 w-2 flex-none rounded-full" :style="'background:#' + e.fill"></span>
                                        <span class="min-w-0 flex-1 truncate text-[12px] font-medium text-slate-700 dark:text-slate-300" x-text="e.label"></span>
                                        <span class="flex-none text-[10.5px] text-slate-500 dark:text-slate-400" x-text="e.upcoming_label"></span>
                                    </button>
                                </template>
                                <div x-show="!dashUpcomingEvents.length" class="py-8 text-center text-[11.5px] text-slate-400">No events this month</div>
                            </div>
                            <button @click="activeTab = 'announcements'" class="mt-4 flex h-9 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-[#0d4c8f] dark:border-slate-700 dark:bg-slate-900">
                                <iconify-icon icon="solar:settings-linear" width="14"></iconify-icon>Manage announcements &amp; calendar
                            </button>
                        </div>
                    </div>
                    </div>
                </div>

                {{-- ================= ADMISSION REVIEW ================= --}}
                <div x-show="activeTab === 'review'" class="admission-review-grid"
                    :style="selected === null ? 'grid-template-columns:minmax(0,1fr)' : ''">

                    <div class="admission-review-card">
                        <div class="h-[200px] flex-none overflow-y-auto border-b border-slate-100 dark:border-slate-800">
                        <div class="admission-review-card-header flex flex-wrap flex-none items-center justify-between gap-2.5 px-6 py-4">
                            <div class="flex items-center gap-2.5">
                                <iconify-icon icon="solar:document-add-linear" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Application Queue</h3>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="text-[11px] text-slate-400">Click a row, or use J / K</span>
                                <button @click="openWalkIn()" class="flex h-7.5 items-center gap-1.5 rounded-[7px] border border-[#0c4683] bg-transparent px-3 text-xs font-semibold text-[#0c4683]">
                                    <iconify-icon icon="solar:user-plus-bold" width="14"></iconify-icon>New Walk-In Applicant
                                </button>
                                <button @click="cheatsOpen = true" title="Keyboard shortcuts" class="flex h-6 w-6 items-center justify-center rounded-md border border-slate-200 bg-white text-xs font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-900">?</button>
                            </div>
                        </div>
                        <div class="flex-none px-6 pt-3 pb-3">
                            <div class="flex flex-nowrap items-center gap-2.5">
                                <div class="flex h-9 min-w-0 flex-1 items-center gap-1.75 rounded-lg border border-slate-200 px-2.75 dark:border-slate-700">
                                    <iconify-icon icon="solar:magnifer-linear" width="14" class="flex-none text-slate-400"></iconify-icon>
                                    <input x-model="reviewQuery" placeholder="Search name or reference code" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-300">
                                </div>
                                <select x-model="reviewGrade" class="h-9 max-w-[45%] flex-none rounded-lg border border-slate-200 bg-white px-2.5 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                    @foreach ($gradeOptions as $g)
                                        <option value="{{ $g }}">{{ $g }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="relative z-10 mt-4 flex min-w-0 items-center gap-2 overflow-visible">
                                <div class="relative min-w-0 flex-none" style="width:max-content;max-width:calc(100% - 11rem)">
                                    <div x-ref="queueFilterScroller" x-init="initQueueFilterScroller()" @resize.window="measureQueueFilterOverflow()"
                                        :class="queueFilterOverflow ? 'px-8' : 'px-0'"
                                        class="queue-filter-scroll nsb flex items-center gap-2 overflow-x-auto py-1">
                                        <button @click="setReviewFilter(0)"
                                            :class="[reviewFilterIdx === 0 ? 'queue-filter-active border-[#0B4A8F] bg-[#0B4A8F] text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300', queueFilters[0].count === 0 ? 'opacity-50' : '']"
                                            class="h-8 flex-none snap-start whitespace-nowrap rounded-full border px-3 text-[13px] font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4A8F] focus-visible:ring-offset-2"
                                            :aria-pressed="reviewFilterIdx === 0">
                                            <span>All</span>
                                            <span :class="reviewFilterIdx === 0 ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'"
                                                class="ml-1.5 inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] leading-none"
                                                x-text="queueFilters[0].count"></span>
                                        </button>
                                        <span class="h-5 w-px flex-none bg-slate-200 dark:bg-slate-700"></span>
                                        <template x-for="(f, fi) in queueMainFilters" :key="f.label">
                                            <div class="flex h-8 flex-none items-center gap-2">
                                                <span x-show="queueFilterDivider(f, fi)" class="mx-0.5 h-5 w-px flex-none bg-slate-200 dark:bg-slate-700"></span>
                                                <button @click="setReviewFilter(queueFilters.indexOf(f))"
                                                    :class="[reviewFilterIdx === queueFilters.indexOf(f) ? 'queue-filter-active border-[#0B4A8F] bg-[#0B4A8F] text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300', f.count === 0 ? 'opacity-50' : '']"
                                                    class="h-8 flex-none snap-start whitespace-nowrap rounded-full border px-3 text-[13px] font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4A8F] focus-visible:ring-offset-2"
                                                    :aria-pressed="reviewFilterIdx === queueFilters.indexOf(f)">
                                                    <span x-text="f.label"></span>
                                                    <span :class="reviewFilterIdx === queueFilters.indexOf(f) ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400'"
                                                        class="ml-1.5 inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[10px] leading-none"
                                                        x-text="f.count"></span>
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                    <span x-show="queueFilterOverflow" x-cloak class="queue-filter-fade-left pointer-events-none absolute inset-y-0 left-7 z-[1] w-5 bg-gradient-to-r from-white to-transparent dark:from-slate-900"></span>
                                    <span x-show="queueFilterOverflow" x-cloak class="queue-filter-fade-right pointer-events-none absolute inset-y-0 right-7 z-[1] w-5 bg-gradient-to-l from-white to-transparent dark:from-slate-900"></span>
                                    <template x-if="queueFilterOverflow">
                                        <button type="button" @click="scrollQueueFilters(-1)" aria-label="Scroll status filters left"
                                            class="absolute left-0 top-1/2 z-[2] flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full border border-slate-200 bg-white text-base leading-none text-slate-500 shadow-sm transition-colors hover:text-[#0B4A8F] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4A8F] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">‹</button>
                                    </template>
                                    <template x-if="queueFilterOverflow">
                                        <button type="button" @click="scrollQueueFilters(1)" aria-label="Scroll status filters right"
                                            class="absolute right-0 top-1/2 z-[2] flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full border border-slate-200 bg-white text-base leading-none text-slate-500 shadow-sm transition-colors hover:text-[#0B4A8F] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4A8F] dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">›</button>
                                    </template>
                                </div>
                                <div class="relative z-[50] flex-none"
                                    @click.window="if (queueMoreOpen && (!$refs.queueMoreButton || !$refs.queueMoreButton.contains($event.target)) && (!$refs.queueMoreMenu || !$refs.queueMoreMenu.contains($event.target))) queueMoreOpen = false"
                                    @keydown.escape.window="queueMoreOpen = false">
                                    <button x-ref="queueMoreButton" type="button" @click="toggleQueueMore()" :aria-expanded="queueMoreOpen"
                                        class="h-8 whitespace-nowrap rounded-full border border-slate-200 bg-white px-3 text-[13px] font-medium text-slate-600 transition-colors duration-150 hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0B4A8F] focus-visible:ring-offset-2 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                        More statuses
                                        <span x-show="queueHiddenCount > 0" x-cloak x-text="queueHiddenCount"
                                            class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-slate-100 px-1.5 py-0.5 text-[10px] leading-none text-slate-500 dark:bg-slate-800 dark:text-slate-400"></span>
                                        <span aria-hidden="true">▾</span>
                                    </button>
                                    <template x-teleport="body">
                                    <div x-ref="queueMoreMenu" x-show="queueMoreOpen" x-cloak x-transition
                                        :style="queueMoreMenuStyle"
                                        class="nsb fixed max-h-[360px] min-w-[280px] max-w-[calc(100vw-1.5rem)] overflow-y-auto rounded-lg border border-slate-200 bg-white p-2 shadow-[0_8px_24px_rgba(15,23,42,0.16)] dark:border-slate-700 dark:bg-slate-900">
                                        <template x-for="group in queueFilterGroups" :key="group.label">
                                            <section class="border-t border-slate-100 pt-2 first:border-t-0 first:pt-0 dark:border-slate-800">
                                                <h4 class="m-0 px-2 pb-1 pt-1 text-[10px] font-semibold uppercase tracking-wide text-slate-400" x-text="group.label"></h4>
                                                <template x-for="f in group.filters" :key="f.label">
                                                    <button type="button" @click="setReviewFilter(queueFilters.indexOf(f))"
                                                        :class="[reviewFilterIdx === queueFilters.indexOf(f) ? 'bg-[#eff6ff] text-[#0B4A8F] dark:bg-slate-800 dark:text-blue-300' : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800', f.count === 0 ? 'opacity-50' : '']"
                                                        class="flex min-h-9 w-full items-center justify-between gap-3 rounded-lg px-2 text-left text-[12px] font-medium transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#0B4A8F]">
                                                        <span class="whitespace-nowrap" x-text="f.label"></span>
                                                        <span class="inline-flex min-w-6 flex-none items-center justify-center rounded-full bg-slate-100 px-1.5 py-1 text-[10px] leading-none text-slate-500 dark:bg-slate-800 dark:text-slate-400" x-text="f.count"></span>
                                                    </button>
                                                </template>
                                            </section>
                                        </template>
                                    </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                        </div>
                        <div class="nsb min-h-0 flex-1 overflow-auto">
                            <table class="w-full min-w-165 border-collapse text-left text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 dark:border-slate-800">
                                        <th class="px-5 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Applicant</th>
                                        <th class="px-2 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Type</th>
                                        <th class="px-2 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Submitted</th>
                                        <th class="px-2 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Verified</th>
                                        <th class="px-5 py-2.5 text-right text-[11px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="a in filteredApps" :key="a.id">
                                        <tr @click="openApplicant(a.id)"
                                            :class="selectedId === a.id ? 'bg-[#eff6ff]' : 'bg-white dark:bg-slate-900'"
                                            :style="selectedId === a.id ? 'box-shadow: inset 4px 0 0 #0d4c8f, 0 2px 10px -2px rgba(13,76,143,.28)' : ''"
                                            class="cursor-pointer border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5 py-2.75">
                                                <div class="font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300" x-text="a.name"></div>
                                                <div class="text-[11px] text-slate-400"><span x-text="a.reference_code"></span> &middot; <span x-text="a.level"></span></div>
                                            </td>
                                            <td class="px-2 py-2.75 text-slate-500" x-text="a.type"></td>
                                            <td class="px-2 py-2.75">
                                                <div class="text-slate-600 dark:text-slate-400" x-text="a.submitted"></div>
                                                <div class="text-[11px]" :style="{ color: a.age_color }" x-text="a.age_label + ' ago'"></div>
                                                <div x-show="a.shows_lifecycle" class="mt-0.75 inline-flex items-center gap-0.75 rounded-full px-1.5 py-0.5 text-[9.5px] font-bold"
                                                    :style="{ background: a.lifecycle_bg, color: a.lifecycle_fg }">
                                                    <iconify-icon icon="solar:clock-circle-linear" width="10"></iconify-icon><span x-text="a.lifecycle_label"></span>
                                                </div>
                                            </td>
                                            <td class="px-2 py-2.75 font-semibold" :style="{ color: a.docs_color }" x-text="a.docs_label"></td>
                                            <td class="px-5 py-2.75 text-right">
                                                <div class="flex flex-wrap items-center justify-end gap-1">
                                                    <span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" :style="{ background: a.chip_bg, color: a.chip_fg }" x-text="a.status_label"></span>
                                                    <span x-show="a.resubmission && a.review_status === 'pending_review'" class="rounded-full bg-[#ffedd5] px-2 py-0.5 text-[9px] font-bold text-[#c2410c]">RESUBMITTED</span>
                                                    <span x-show="a.is_walk_in" class="rounded-full bg-[#ede9fe] px-2 py-0.5 text-[9px] font-bold text-[#6d28d9]">WALK-IN</span>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="!filteredApps.length">
                                        <tr>
                                            <td colspan="5" class="px-5 py-12 text-center text-[12px] text-slate-400">
                                                <span x-show="apps.length">No applications match this filter.</span>
                                                <span x-show="!apps.length">No applications have been submitted yet. Submissions from Online Admission land here automatically as <strong>Pending Review</strong>.</span>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- ---------- Detail panel ---------- --}}
                    <template x-if="selected">
                        <div :class="expandDetail ? 'fixed inset-3 sm:inset-6 z-[250] shadow-2xl' : ''" class="admission-review-card">
                            <div class="admission-review-detail-scroll nsb">
                                <div class="admission-review-detail-header relative flex flex-none items-start gap-3.5 border-b border-slate-100 p-5 dark:border-slate-800">
                                    <div class="absolute right-3.5 top-3.5 flex gap-1.5">
                                        <button @click="toggleExpandDetail()" :title="expandDetail ? 'Exit full screen' : 'View full screen'" class="flex h-6.5 w-6.5 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                                            <iconify-icon :icon="expandDetail ? 'solar:quit-full-screen-linear' : 'solar:full-screen-linear'" width="14"></iconify-icon>
                                        </button>
                                        <button @click="closeDetail()" title="Close" class="flex h-6.5 w-6.5 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                                            <iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon>
                                        </button>
                                    </div>
                                    <div class="flex h-16.5 w-13.5 flex-none flex-col items-center justify-center gap-0.5 rounded-lg border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-800">
                                        <iconify-icon icon="solar:user-linear" width="20" class="text-slate-400"></iconify-icon>
                                        <span class="text-[9px] text-slate-400">2x2</span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-base font-bold uppercase leading-snug tracking-wide text-slate-900 dark:text-slate-100" x-text="selected.name"></div>
                                        <div class="mt-0.5 text-xs text-slate-400"><span x-text="selected.reference_code"></span> &middot; <span x-text="selected.level"></span></div>
                                        <div class="mt-0.75 text-[11.5px] font-semibold text-slate-600 dark:text-slate-400">Applicant Type: <span class="text-[#0d4c8f]" x-text="selected.type"></span></div>
                                        <div class="mt-2.25 flex flex-wrap gap-1.5">
                                            <span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" :style="{ background: selected.chip_bg, color: selected.chip_fg }" x-text="selected.status_label"></span>
                                            <span class="rounded-full bg-[#fef9c3] px-2.25 py-0.5 text-[10px] font-semibold text-[#a16207]" x-text="selected.voucher_label"></span>
                                            <span x-show="selected.resubmission && selected.review_status === 'pending_review'" class="rounded-full bg-[#ffedd5] px-2.25 py-0.5 text-[10px] font-semibold text-[#c2410c]">Resubmission</span>
                                            <span x-show="selected.is_walk_in" class="rounded-full bg-[#ede9fe] px-2.25 py-0.5 text-[10px] font-semibold text-[#6d28d9]">Walk-in</span>
                                        </div>
                                        <div x-show="selected.shows_lifecycle && selected.days_left !== null" class="mt-2.5 flex items-center gap-2 rounded-lg p-2.25" :style="{ background: selected.lifecycle_bg }">
                                            <iconify-icon icon="solar:bell-bing-linear" width="14" class="flex-none" :style="{ color: selected.lifecycle_fg }"></iconify-icon>
                                            <span class="text-[11.5px] leading-relaxed" :style="{ color: selected.lifecycle_fg }">
                                                <strong x-text="selected.lifecycle_label"></strong>.
                                                <span x-text="selected.days_left + ' day(s) left before auto-expiration and slot forfeiture.'"></span>
                                            </span>
                                        </div>
                                        <button @click="appFormOpen = true" class="mt-3 inline-flex items-center gap-1.75 rounded-lg border border-slate-200 bg-white px-3.25 py-2 text-xs font-semibold text-[#0d4c8f] hover:border-blue-300 hover:bg-[#eff6ff] dark:bg-slate-900">
                                            <iconify-icon icon="solar:clipboard-text-linear" width="14"></iconify-icon>View Application Form
                                        </button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-x-5.5 gap-y-3 border-b border-slate-100 p-5 dark:border-slate-800 sm:grid-cols-2">
                                    <template x-for="f in selected.fields" :key="f.label">
                                        <div>
                                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400" x-text="f.label"></div>
                                            <div class="mt-0.5 text-[12.5px] font-medium text-slate-700 dark:text-slate-300" x-text="f.value"></div>
                                        </div>
                                    </template>
                                </div>

                                <template x-if="selected.onsite_schedule">
                                    <div class="flex items-start gap-2.5 border-b border-slate-100 bg-[#f5f3ff] p-4 dark:border-slate-800">
                                        <iconify-icon icon="solar:calendar-mark-bold" width="16" class="mt-0.5 flex-none text-[#6d28d9]"></iconify-icon>
                                        <div class="text-[11.5px] leading-relaxed text-[#4c1d95]">
                                            <strong>Onsite verification:</strong> <span x-text="selected.onsite_schedule"></span>
                                            <span x-show="selected.registrar_remarks"> — <span x-text="selected.registrar_remarks"></span></span>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="selected.rejection_reason">
                                    <div class="flex items-start gap-2.5 border-b border-slate-100 bg-[#fef2f2] p-4 dark:border-slate-800">
                                        <iconify-icon icon="solar:close-circle-bold" width="16" class="mt-0.5 flex-none text-[#b91c1c]"></iconify-icon>
                                        <div class="text-[11.5px] leading-relaxed text-[#7f1d1d]"><strong>Rejected:</strong> <span x-text="selected.rejection_reason"></span></div>
                                    </div>
                                </template>

                                {{-- ---------- Document verification ---------- --}}
                                <div class="p-5">
                                    <div class="mb-3 flex items-center justify-between">
                                        <div class="flex items-center gap-2.25">
                                            <iconify-icon icon="solar:document-text-linear" width="17" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                            <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Document Verification</h3>
                                        </div>
                                        <span class="text-[11px] text-slate-400" x-text="selected.docs_label + ' cleared'"></span>
                                    </div>

                                    <template x-if="selected.can.verify_all && !verifyAllConfirm">
                                        <div class="mb-2.25 flex items-center justify-between gap-2.5 rounded-lg border border-slate-100 bg-[#f8fafc] px-2.75 py-2 dark:border-slate-800 dark:bg-slate-800/40">
                                            <span class="text-[11px] text-slate-500">Clean application? Verify every uploaded scan in one action.</span>
                                            <button @click="verifyAllConfirm = true" class="flex flex-none items-center gap-1.25 rounded-[7px] border border-[#bbf7d0] bg-white px-2.75 py-1.5 text-[11px] font-bold text-[#16a34a] dark:bg-slate-900">
                                                <iconify-icon icon="solar:check-read-linear" width="12"></iconify-icon>Verify All Digital Documents
                                            </button>
                                        </div>
                                    </template>
                                    <template x-if="verifyAllConfirm">
                                        <div class="mb-2.25 flex items-center justify-between gap-2.5 rounded-lg border border-[#fde68a] bg-[#fffbeb] px-3 py-2.5 dark:border-slate-800">
                                            <span class="text-[11px] leading-relaxed text-[#78350f]">Verify every uploaded scan? Make sure each one has been opened and is readable. "To Follow" requests are left for you to decide separately.</span>
                                            <div class="flex flex-none gap-1.5">
                                                <button @click="verifyAllConfirm = false" class="rounded-[7px] border border-[#fde68a] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#a16207]">Cancel</button>
                                                <button @click="runVerifyAll()" :disabled="busy || !selected.can.verify_all" :class="busy || !selected.can.verify_all ? 'cursor-not-allowed opacity-50' : ''" class="rounded-[7px] border-none bg-[#16a34a] px-2.75 py-1.5 text-[11px] font-bold text-white">Verify All</button>
                                            </div>
                                        </div>
                                    </template>

                                    <div class="flex flex-col gap-2">
                                        <template x-for="doc in selected.documents" :key="doc.key">
                                            <div class="flex flex-col gap-2 rounded-lg border border-slate-100 p-2.5 dark:border-slate-800">
                                                <div class="flex flex-wrap items-center gap-3">
                                                    <div class="flex h-10.5 w-8.5 flex-none items-center justify-center rounded-[5px] bg-slate-200 dark:bg-slate-700">
                                                        <iconify-icon icon="solar:file-text-bold" width="16" class="text-slate-500"></iconify-icon>
                                                    </div>
                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex flex-wrap items-center gap-1.75">
                                                            <span class="text-[12.5px] font-medium text-slate-700 dark:text-slate-300" x-text="doc.name"></span>
                                                            <span class="text-[9px] font-bold uppercase tracking-wide" :style="{ color: doc.requirement_color }" x-text="doc.requirement_label"></span>
                                                        </div>
                                                        <div class="mt-0.25 text-[11px] text-slate-400">
                                                            <span x-show="doc.has_file">Digital upload — <span x-text="doc.file"></span><span x-show="doc.size_label"> (<span x-text="doc.size_label"></span>)</span></span>
                                                            <span x-show="!doc.has_file" x-text="doc.status === 'to_follow_pending' || doc.status === 'to_follow_approved' ? 'No file — deferred by the applicant' : 'No file uploaded'"></span>
                                                        </div>
                                                        <div class="mt-0.25 text-[11px]" :style="{ color: doc.original_verified ? '#15803d' : '#94a3b8' }" x-text="doc.original_label"></div>
                                                    </div>
                                                    <span class="flex-none rounded-full px-2.25 py-0.5 text-[10px] font-bold" :style="{ background: doc.status_bg, color: doc.status_fg }" x-text="doc.status_label"></span>
                                                    {{-- Context-specific actions only: nothing offers a
                                                         verification that the stage does not allow. --}}
                                                    <div class="flex flex-none gap-1.25">
                                                        <button x-show="doc.has_file" @click="openPreview(doc)" title="Preview scan" class="flex h-7 w-7 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-[#0d4c8f] dark:bg-slate-900">
                                                            <iconify-icon icon="solar:eye-linear" width="14"></iconify-icon>
                                                        </button>
                                                        <button x-show="doc.can_verify" @click="verifyDoc(doc, 'digital')" title="Verify the uploaded scan" class="flex h-7 w-7 items-center justify-center rounded-[7px] border border-[#bbf7d0] bg-[#f0fdf4] text-[#16a34a]">
                                                            <iconify-icon icon="solar:check-read-linear" width="14"></iconify-icon>
                                                        </button>
                                                        <button x-show="doc.can_verify_original" @click="verifyDoc(doc, 'original')" title="Verify from the original copy presented onsite"
                                                            :class="doc.original_verified ? 'border-[#bbf7d0] bg-[#f0fdf4] text-[#16a34a]' : 'border-slate-200 bg-white text-slate-500 dark:bg-slate-900'"
                                                            class="flex h-7 w-7 items-center justify-center rounded-[7px] border">
                                                            <iconify-icon icon="solar:shield-check-linear" width="14"></iconify-icon>
                                                        </button>
                                                        <button x-show="doc.can_flag" @click="openFlag(doc)" title="Flag for resubmission" class="flex h-7 w-7 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:bg-slate-900">
                                                            <iconify-icon icon="solar:danger-triangle-bold" width="14"></iconify-icon>
                                                        </button>
                                                        <button x-show="doc.key === 'esc' || doc.key === 'voucher'" @click="openVoucherDetails()" title="ESC/Voucher details" class="flex h-7 w-7 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:bg-slate-900">
                                                            <iconify-icon icon="solar:document-text-linear" width="14"></iconify-icon>
                                                        </button>
                                                    </div>
                                                </div>

                                                {{-- Flagged: what the applicant was told --}}
                                                <template x-if="doc.status === 'for_resubmission'">
                                                    <div class="flex flex-col gap-1 rounded-md border border-dashed border-red-300 bg-red-50 p-2.5">
                                                        <div class="flex items-center gap-1.5 text-[11.5px] font-bold text-[#b91c1c]"><iconify-icon icon="solar:danger-triangle-bold" width="13"></iconify-icon>For Resubmission</div>
                                                        <span class="text-[11px] text-[#7f1d1d]"><span x-text="doc.flag_reason"></span><span x-show="doc.remarks"> — <span x-text="doc.remarks"></span></span></span>
                                                        <span class="text-[10.5px] text-[#a16207]">The applicant has been emailed and can upload a replacement from their online application.</span>
                                                    </div>
                                                </template>

                                                {{-- To Follow — pending the Registrar's decision --}}
                                                <template x-if="doc.can_decide_to_follow">
                                                    <div class="flex flex-col gap-1.5 rounded-md border border-dashed border-orange-300 bg-orange-50 p-2.5">
                                                        <div class="flex items-center gap-1.5 text-[11.5px] font-bold text-[#c2410c]"><iconify-icon icon="solar:clock-circle-linear" width="13"></iconify-icon>To Follow — Pending Approval</div>
                                                        <span class="text-[11px] text-[#78350f]">Reason: <span x-text="doc.to_follow_reason"></span></span>
                                                        <div class="flex gap-1.75 pt-0.5">
                                                            <button @click="openTfDecline(doc)" class="rounded-[7px] border border-[#fca5a5] bg-white px-2.75 py-1.5 text-[11px] font-semibold text-[#dc2626]">Decline</button>
                                                            <button @click="openTfApprove(doc)" class="rounded-[7px] border-none bg-[#d97706] px-2.75 py-1.5 text-[11px] font-bold text-white">Approve To Follow</button>
                                                        </div>
                                                    </div>
                                                </template>

                                                {{-- To Follow — approved, and what is still owed --}}
                                                <template x-if="doc.status === 'to_follow_approved'">
                                                    <div class="flex flex-col gap-1 rounded-md border border-dashed p-2.5" :class="doc.overdue ? 'border-red-300 bg-red-50' : 'border-amber-300 bg-amber-50'">
                                                        <div class="flex items-center gap-1.5 text-[11.5px] font-bold" :class="doc.overdue ? 'text-[#b91c1c]' : 'text-[#a16207]'">
                                                            <iconify-icon icon="solar:check-circle-linear" width="13"></iconify-icon>To Follow — Approved
                                                        </div>
                                                        <span class="text-[11px] text-[#78350f]">MMSC deadline: <strong x-text="doc.to_follow_deadline"></strong><span x-show="doc.overdue" class="ml-1 font-bold text-[#b91c1c]">— past due</span></span>
                                                        <span x-show="doc.remarks" class="text-[11px] text-[#78350f]">Remarks: <span x-text="doc.remarks"></span></span>

                                                        <template x-if="doc.requires_affidavit">
                                                            <div class="mt-1 flex flex-col gap-1.5 border-t border-dashed border-amber-300 pt-2">
                                                                <div class="flex items-center justify-between gap-2">
                                                                    <span class="text-[11px] font-semibold text-slate-900 dark:text-slate-100">Affidavit of Undertaking</span>
                                                                    <span class="rounded-full px-2 py-0.5 text-[9px] font-bold"
                                                                        :class="doc.affidavit_status === 'verified' ? 'bg-[#dcfce7] text-[#15803d]' : (doc.affidavit_status === 'for_resubmission' ? 'bg-[#ffedd5] text-[#c2410c]' : (doc.affidavit_status === 'submitted' ? 'bg-[#dbeafe] text-[#1d4ed8]' : 'bg-[#fef3c7] text-[#a16207]'))"
                                                                        x-text="doc.affidavit_label"></span>
                                                                </div>
                                                                <div x-show="doc.awaiting_affidavit" class="text-[10.5px] text-[#78350f]">Waiting for the applicant to upload the signed copy.</div>
                                                                <div x-show="doc.can_review_affidavit" class="flex flex-wrap gap-1.5">
                                                                    <button x-show="doc.has_affidavit_file" @click="openPreview(doc, true)" class="rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.25 text-[10.5px] font-bold text-[#0d4c8f]">View</button>
                                                                    <button @click="verifyAffidavit(doc)" class="rounded-[7px] border border-[#bbf7d0] bg-white px-2.5 py-1.25 text-[10.5px] font-bold text-[#16a34a]">Verify Affidavit</button>
                                                                    <button @click="openAffidavitReplace(doc)" class="rounded-[7px] border border-[#fca5a5] bg-white px-2.5 py-1.25 text-[10.5px] font-bold text-[#dc2626]">Request Replacement</button>
                                                                </div>
                                                                <div x-show="doc.affidavit_status === 'verified' && doc.has_affidavit_file">
                                                                    <button @click="openPreview(doc, true)" class="rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.25 text-[10.5px] font-bold text-[#0d4c8f]">View filed affidavit</button>
                                                                </div>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>

                                                <template x-if="doc.status === 'to_follow_declined'">
                                                    <div class="flex flex-col gap-1 rounded-md border border-dashed border-red-300 bg-red-50 p-2.5">
                                                        <div class="flex items-center gap-1.5 text-[11.5px] font-bold text-[#b91c1c]"><iconify-icon icon="solar:close-circle-linear" width="13"></iconify-icon>To Follow — Declined</div>
                                                        <span class="text-[11px] text-[#7f1d1d]" x-text="doc.to_follow_declined_reason"></span>
                                                        <span class="text-[10.5px] text-[#a16207]">The applicant must upload this document before review can continue.</span>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- ---------- Timeline ---------- --}}
                                <div class="border-t border-slate-100 p-5 dark:border-slate-800">
                                    <div class="mb-3.5 flex items-center gap-2.25">
                                        <iconify-icon icon="solar:route-linear" width="17" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                        <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Application Timeline</h3>
                                    </div>
                                    <div class="relative py-0.5 pb-1">
                                        <div class="absolute left-[10%] right-[10%] top-2 h-0.5 bg-slate-200 dark:bg-slate-700"></div>
                                        <div class="relative grid grid-cols-5">
                                            <template x-for="tl in timeline(selected)" :key="tl.label">
                                                <div class="flex flex-col items-center gap-1.5">
                                                    <div class="flex h-4 w-4 flex-none items-center justify-center rounded-full border-2" :style="{ background: tl.dotBg, borderColor: tl.dotBorder }">
                                                        <iconify-icon x-show="tl.done" icon="solar:check-bold" width="9" class="text-white"></iconify-icon>
                                                    </div>
                                                    <span class="text-center text-[9px] font-semibold leading-tight" :style="{ color: tl.textColor }" x-text="tl.label"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                {{-- ---------- Outstanding documents (temporary enrollment) ---------- --}}
                                <template x-if="selected.outstanding.length">
                                    <div class="border-t border-slate-100 p-5 dark:border-slate-800">
                                        <div class="mb-2.75 flex items-center gap-2.25">
                                            <iconify-icon icon="solar:hourglass-line-bold" width="17" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                            <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Outstanding Documents</h3>
                                        </div>
                                        <div class="flex flex-col gap-1.75">
                                            <template x-for="o in selected.outstanding" :key="o.name">
                                                <div class="flex items-center justify-between gap-2.5 rounded-lg border px-2.75 py-2" :class="o.overdue ? 'border-[#fecaca] bg-[#fef2f2]' : 'border-slate-100 bg-[#f8fafc] dark:border-slate-800'">
                                                    <span class="text-[12px] font-medium text-slate-700 dark:text-slate-300" x-text="o.name"></span>
                                                    <span class="flex-none text-[11px] font-semibold" :class="o.overdue ? 'text-[#b91c1c]' : 'text-slate-500'">Due <span x-text="o.deadline"></span></span>
                                                </div>
                                            </template>
                                        </div>
                                        <p class="m-0 mt-2.5 text-[11px] leading-relaxed text-slate-400">Tracked until submitted and verified. Reminders continue automatically, and SF10 release stays on hold.</p>
                                    </div>
                                </template>

                                {{-- ---------- Portal access ---------- --}}
                                <div class="border-t border-slate-100 p-5 dark:border-slate-800">
                                    <div class="mb-2.75 flex items-center gap-2.25">
                                        <iconify-icon icon="solar:key-square-2-linear" width="17" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                        <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Portal Access</h3>
                                    </div>
                                    <div class="mb-2 flex items-center gap-2.75 rounded-lg border p-2.5" :class="selected.portal.parent_issued ? 'border-[#bbf7d0] bg-[#f0fdf4]' : 'border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800/40'">
                                        <iconify-icon icon="solar:users-group-rounded-bold" width="16" class="flex-none" :class="selected.portal.parent_issued ? 'text-[#15803d]' : 'text-[#0d4c8f]'"></iconify-icon>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-300">Parent Portal</div>
                                            <div class="mt-0.25 text-[11px] text-slate-400" x-text="selected.guardian_line"></div>
                                        </div>
                                        <span class="flex-none rounded-full px-2.25 py-0.5 text-[10px] font-bold"
                                            :class="selected.portal.parent_issued ? (selected.portal.access_enabled ? 'bg-[#dcfce7] text-[#15803d]' : 'bg-[#fef3c7] text-[#a16207]') : (selected.portal.types.includes('parent') ? 'bg-[#eff6ff] text-[#0d4c8f]' : 'bg-slate-100 text-slate-500')"
                                            x-text="selected.portal.parent_issued ? (selected.portal.access_enabled ? 'ISSUED' : 'RESERVED') : (selected.portal.types.includes('parent') ? 'ON ENROLLMENT' : 'OPTIONAL')"></span>
                                    </div>
                                    <div class="flex items-center gap-2.75 rounded-lg border p-2.5" :class="selected.portal.student_issued ? 'border-[#bbf7d0] bg-[#f0fdf4]' : 'border-slate-100 bg-transparent dark:border-slate-800'">
                                        <iconify-icon icon="solar:user-id-bold" width="16" class="flex-none" :class="selected.portal.student_issued ? 'text-[#15803d]' : 'text-slate-400'"></iconify-icon>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-300">Student Portal</div>
                                            <div class="mt-0.25 text-[11px] text-slate-400" x-text="selected.portal.student_issued ? 'Account created for this learner' : (selected.portal.types.includes('student') ? 'Created automatically when enrollment is confirmed' : 'Not issued — the family opted for the Parent Portal only')"></div>
                                        </div>
                                        <span class="flex-none rounded-full px-2.25 py-0.5 text-[10px] font-bold"
                                            :class="selected.portal.student_issued ? (selected.portal.access_enabled ? 'bg-[#dcfce7] text-[#15803d]' : 'bg-[#fef3c7] text-[#a16207]') : (selected.portal.types.includes('student') ? 'bg-[#eff6ff] text-[#0d4c8f]' : 'bg-slate-100 text-slate-500')"
                                            x-text="selected.portal.student_issued ? (selected.portal.access_enabled ? 'ISSUED' : 'RESERVED') : (selected.portal.types.includes('student') ? 'ON ENROLLMENT' : 'OPTIONAL')"></span>
                                    </div>
                                    {{-- Accounts exist but cannot sign in yet, and no credentials
                                         were emailed. Saying "issued" here would send the Registrar
                                         to reassure a family that in fact cannot log in. --}}
                                    <div x-show="!selected.portal.access_enabled" x-cloak class="mt-2 flex items-start gap-2 rounded-lg border border-[#fde68a] bg-[#fffbeb] px-2.75 py-2 text-[11px] leading-relaxed text-[#78350f]">
                                        <iconify-icon icon="solar:info-circle-bold" width="12" class="mt-0.5 flex-none"></iconify-icon>
                                        <span>Portal sign-in is not open yet. Accounts are created and reserved at enrollment, but stay <strong>Pending Activation</strong> and no credentials are emailed until the Student and Parent portals go live.</span>
                                    </div>
                                    <div x-show="selected.portal.student_opt_in === false" x-cloak class="mt-2 text-[11px] leading-relaxed text-slate-400">
                                        The family chose <strong class="text-slate-500">Parent Portal only</strong> on their tracking portal.
                                    </div>
                                </div>

                                {{-- ---------- Stage action ---------- --}}
                                <div class="flex flex-col gap-2.5 border-t border-slate-100 bg-[#f8fafc] p-5 dark:border-slate-800 dark:bg-slate-800/40">
                                    <template x-if="selected.blockers.length">
                                        <div class="flex flex-col gap-1 rounded-lg border border-[#fde68a] bg-[#fffbeb] px-3 py-2.5">
                                            <template x-for="b in selected.blockers" :key="b">
                                                <div class="flex items-start gap-1.75 text-[11px] leading-relaxed text-[#78350f]">
                                                    <iconify-icon icon="solar:info-circle-bold" width="12" class="mt-0.5 flex-none"></iconify-icon><span x-text="b"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <div class="text-[11px] leading-relaxed text-slate-500" x-text="selected.primary_action.hint"></div>

                                    <div class="flex flex-wrap gap-2.25">
                                        {{-- One button, always named for the stage it completes —
                                             never a generic "Confirm Enrollment". --}}
                                        <button @click="runPrimaryAction()" :disabled="!selected.primary_action.enabled || busy"
                                            :class="selected.primary_action.enabled && !busy ? 'bg-[#0d4c8f] text-white cursor-pointer' : 'bg-slate-200 text-slate-400 cursor-not-allowed dark:bg-slate-800'"
                                            class="flex min-w-55 flex-1 items-center justify-center gap-1.75 rounded-lg border-none py-2.75 text-[13px] font-semibold">
                                            <iconify-icon icon="solar:check-circle-bold" width="16"></iconify-icon><span x-text="selected.primary_action.label"></span>
                                        </button>
                                        <button x-show="selected.can.reject" @click="openReject()" class="rounded-lg border border-[#fca5a5] bg-white px-4 py-2.75 text-[13px] font-semibold text-[#dc2626] dark:bg-slate-900">Reject</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Walk-In Applicant modal — same fields, options and validation as the
                     online Online Admission form (App\Http\Controllers\Admission\AdmissionApplicationController,
                     called statically from Registrar\WalkInApplicationController), filled
                     in by the Registrar at the counter instead of the family online. --}}
                <div x-show="walkInOpen" x-cloak @click="closeWalkIn()" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="box-border flex max-h-full w-160 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex-none border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="text-[15px] font-bold text-slate-900 dark:text-slate-100">New Walk-In Applicant</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Manual encoding for on-site applicants — bypasses Google Sign-In</div>
                            <div class="mt-3 flex items-center gap-2">
                                <div class="flex items-center gap-1.5">
                                    <span :class="wiStep === 0 ? 'bg-[#0d4c8f] text-white' : 'bg-[#dcfce7] text-[#15803d]'" class="flex h-5 w-5 flex-none items-center justify-center rounded-full text-[10.5px] font-bold">1</span>
                                    <span class="text-[11.5px] font-semibold text-slate-700 dark:text-slate-300">Program</span>
                                </div>
                                <div class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></div>
                                <div class="flex items-center gap-1.5">
                                    <span :class="wiStep === 1 ? 'bg-[#0d4c8f] text-white' : (wiStep > 1 ? 'bg-[#dcfce7] text-[#15803d]' : 'bg-slate-100 text-slate-400')" class="flex h-5 w-5 flex-none items-center justify-center rounded-full text-[10.5px] font-bold">2</span>
                                    <span class="text-[11.5px] font-semibold text-slate-700 dark:text-slate-300">Personal &amp; Family</span>
                                </div>
                                <div class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></div>
                                <div class="flex items-center gap-1.5">
                                    <span :class="wiStep === 2 ? 'bg-[#0d4c8f] text-white' : 'bg-slate-100 text-slate-400'" class="flex h-5 w-5 flex-none items-center justify-center rounded-full text-[10.5px] font-bold">3</span>
                                    <span class="text-[11.5px] font-semibold text-slate-700 dark:text-slate-300">Documents</span>
                                </div>
                            </div>
                        </div>
                        <div @input="clearWiValidation()" @change="clearWiValidation()" data-admission-validation class="flex flex-1 flex-col gap-3.5 overflow-y-auto px-5.5 py-5">
                            {{-- Step 1: Program & Education — same fields as apply-now.blade.php's Program step --}}
                            <template x-if="wiStep === 0">
                                <div class="flex flex-col gap-3.5">
                                    <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Program Level <span class="text-red-600">*</span></span>
                                            <select x-model="wiForm.grade_level" @change="if (wiForm.last_grade_completed && !wiLastGradeOptions.includes(wiForm.last_grade_completed)) wiForm.last_grade_completed = ''" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option value="">— Select —</option>
                                                <option value="elem">Elementary (Grade 1)</option>
                                                <option value="jhs">Junior High School (Grade 7)</option>
                                                <option value="shs">Senior High School (Grade 11)</option>
                                            </select>
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Applicant Type <span class="text-red-600">*</span></span>
                                            <select x-model="wiForm.applicant_type" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option value="">— Select —</option>
                                                <option value="new">New Student</option>
                                                <option value="transferee">Transferee</option>
                                            </select>
                                        </label>
                                    </div>

                                    <div x-show="wiIsSHS" x-cloak class="grid min-w-0 grid-cols-1 gap-3 rounded-[10px] border border-slate-100 bg-slate-50 p-3.5 sm:grid-cols-2 dark:border-slate-800 dark:bg-slate-800/40">
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">SHS Track <span class="text-red-600">*</span></span>
                                            <select x-model="wiForm.shs_track" @change="wiForm.shs_strand = ''" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option value="">— Select —</option>
                                                <option value="academic">Academic Strand</option>
                                                <option value="techvoc">TechPro (TVL)</option>
                                            </select>
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Strand <span class="text-red-600">*</span></span>
                                            <select x-model="wiForm.shs_strand" :disabled="!wiForm.shs_track" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option value="">— Select —</option>
                                                <template x-for="so in wiStrandOptions" :key="so.value"><option :value="so.value" x-text="so.label"></option></template>
                                            </select>
                                        </label>
                                    </div>

                                    <div x-show="wiForm.applicant_type" x-cloak class="border-t border-slate-100 pt-3 dark:border-slate-800">
                                        <div class="mb-3 text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Educational Background</div>
                                        <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                                            <label x-show="wiIsTransferee" class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Last Grade/Level Completed <span class="text-red-600">*</span></span>
                                                <select x-model="wiForm.last_grade_completed" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    <option value="">— Select —</option>
                                                    <template x-for="grade in wiLastGradeOptions" :key="grade"><option :value="grade" x-text="grade"></option></template>
                                                </select>
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Last School Year <span class="text-red-600">*</span></span>
                                                <select x-model="wiForm.school_year_completed" @change="if (wiForm.school_year_completed !== 'Other') wiForm.school_year_completed_other = ''" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    <option value="">— Select —</option>
                                                    <template x-for="sy in wiOptions.schoolYears" :key="sy"><option :value="sy" x-text="sy"></option></template>
                                                </select>
                                            </label>
                                            <label x-show="wiForm.school_year_completed === 'Other'" x-cloak class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400" x-text="wiIsTransferee ? 'Specify Last School Year Attended *' : 'Specify School Year Completed *'"></span>
                                                <input type="text" maxlength="30" placeholder="SY 0000-0000" pattern="SY [0-9]{4}[-–—][0-9]{4}" title="Use the format SY 0000-0000, for example SY 2025-2026." x-model="wiForm.school_year_completed_other" :required="wiForm.school_year_completed === 'Other'" :aria-invalid="wiFieldInvalid('school_year_completed_other')" aria-describedby="walk-in-school-year-other-error" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <span id="walk-in-school-year-other-error" data-form-error x-show="wiFieldInvalid('school_year_completed_other')" class="mt-1 min-h-5 text-[13px] leading-5 text-red-600 dark:text-red-400" x-text="wiSchoolYearOtherError"></span>
                                            </label>
                                            <label class="col-span-2 flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400" x-text="wiIsTransferee ? 'School Last Attended *' : 'School Graduated From *'"></span>
                                                <input type="text" placeholder="Full official school name" x-model="wiForm.prev_school_name" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">School Type <span class="text-red-600">*</span></span>
                                                <select x-model="wiForm.prev_school_type" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    <option value="">— Select —</option>
                                                    <option>Public</option><option>Private</option><option>International</option><option>Homeschool</option><option>ALS</option>
                                                </select>
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">LRN <span class="text-red-600">*</span></span>
                                                <input type="text" placeholder="12-digit LRN" x-model="wiForm.lrn" @input="wiLrnInput($event)" required inputmode="numeric" pattern="[0-9]{12}" minlength="12" autocomplete="off" :aria-invalid="wiFieldInvalid('lrn')" :aria-describedby="wiLrnError ? 'walk-in-lrn-error' : null" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <span x-show="wiFieldInvalid('lrn')" x-cloak id="walk-in-lrn-error" data-form-error class="mt-1 min-h-5 text-[13px] leading-5 text-red-600 dark:text-red-400" x-text="wiLrnError"></span>
                                            </label>
                                            <label x-show="wiIsTransferee" class="col-span-2 flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Reason for Transfer</span>
                                                <select x-model="wiForm.transfer_reason" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    <option value="">— Select —</option>
                                                    <option>Relocation</option><option>School Preference</option><option>Academic Program</option><option>Financial</option><option>Others</option>
                                                </select>
                                            </label>
                                        </div>
                                    </div>

                                    <div x-show="wiShowVoucherSection" x-cloak class="flex flex-col gap-2.5 border-t border-slate-100 pt-3 dark:border-slate-800">
                                        <div class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Subsidy &amp; Voucher Application</div>
                                        <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">ESC / QVA Voucher Recipient?</span>
                                                <select x-model="wiForm.voucher_status" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    <option value="no">No</option>
                                                    <option value="yes">Yes</option>
                                                </select>
                                            </label>
                                            <label x-show="wiForm.voucher_status === 'yes'" x-cloak class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Voucher Type</span>
                                                <select x-model="wiForm.voucher_type" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    <option value="">— Select —</option>
                                                    <template x-for="type in wiOptions.voucherTypes" :key="type"><option :value="type" x-text="type"></option></template>
                                                </select>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- Step 2: Personal & Family Info — same fields as apply-now.blade.php's Personal step --}}
                            <template x-if="wiStep === 1">
                                <div class="flex flex-col gap-3.5">
                                    <div class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Student Identity</div>
                                    <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_0.7fr]">
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">First name <span class="text-red-600">*</span></span>
                                            <input x-model="wiForm.first_name" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Middle name <span x-show="!wiForm.no_middle_name" class="text-red-600">*</span></span>
                                            <input x-model="wiForm.middle_name" :disabled="wiForm.no_middle_name" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Last name <span class="text-red-600">*</span></span>
                                            <input x-model="wiForm.last_name" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Suffix</span>
                                            <select x-model="wiForm.suffix" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option value="">None</option><option>Jr.</option><option>Sr.</option><option>II</option><option>III</option><option>IV</option><option>V</option>
                                            </select>
                                        </label>
                                    </div>
                                    <label class="flex items-center gap-2">
                                        <input type="checkbox" x-model="wiForm.no_middle_name" class="h-3.75 w-3.75">
                                        <span class="text-[11.5px] text-slate-500">No middle name</span>
                                    </label>
                                    <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-3">
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Date of birth <span class="text-red-600">*</span></span>
                                            <input type="date" x-model="wiForm.date_of_birth" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Gender at birth <span class="text-red-600">*</span></span>
                                            <select x-model="wiForm.gender" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option value="">— Select —</option><option>Male</option><option>Female</option>
                                            </select>
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Place of birth <span class="text-red-600">*</span></span>
                                            <input placeholder="Province / City" x-model="wiForm.place_of_birth" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                    </div>
                                    <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-3">
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Nationality <span class="text-red-600">*</span></span>
                                            <select x-model="wiNationalityChoice" @change="wiNationalityChanged()" :aria-invalid="wiFieldInvalid('nationality')" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <template x-for="nationality in wiOptions.nationalities || []" :key="nationality"><option :value="nationality" x-text="nationality"></option></template>
                                                <option>Other</option>
                                            </select>
                                            <input x-show="wiNationalityChoice === 'Other'" x-cloak x-model="wiForm.nationality" maxlength="60" placeholder="Please specify" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            <span x-show="wiFieldInvalid('nationality')" x-cloak class="min-h-5 text-[13px] leading-5 text-red-600 dark:text-red-400" x-text="wiErrors.nationality?.[0] || 'Select a nationality.'"></span>
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Religion</span>
                                            <select x-model="wiReligionChoice" @change="wiReligionChanged()" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option value="">— Select —</option>
                                                <template x-for="religion in wiOptions.religions || []" :key="religion"><option :value="religion" x-text="religion"></option></template>
                                                <option value="other">Other</option>
                                            </select>
                                            <input x-show="wiReligionChoice === 'other'" x-cloak x-model="wiCustomReligion" @input="wiForm.religion = wiCustomReligion.trim()" maxlength="60" placeholder="Please specify your religion" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Mother Tongue</span>
                                            <select x-model="wiMotherTongueChoice" @change="wiMotherTongueChanged()" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option value="">— Select —</option>
                                                <template x-for="tongue in wiOptions.motherTongues || []" :key="tongue"><option :value="tongue" x-text="tongue"></option></template>
                                                <option>Other</option>
                                            </select>
                                            <input x-show="wiMotherTongueChoice === 'Other'" x-cloak x-model="wiCustomMotherTongue" @input="wiForm.mother_tongue = wiCustomMotherTongue.trim()" maxlength="60" placeholder="Please specify your mother tongue" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                        {{-- SF1 asks every learner for this; optional, and free
                                             text because the recognised groups are regional and
                                             not ours to shorten into a dropdown. --}}
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">IP / Ethnic Group</span>
                                            <input x-model="wiForm.ip_ethnic_group" placeholder="If applicable" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                    </div>

                                    <div class="border-t border-slate-100 pt-3 dark:border-slate-800">
                                        <div class="mb-3 text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Address</div>
                                        <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                                            <label class="col-span-2 flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">House No. / Street / Subdivision <span class="text-red-600">*</span></span>
                                                <input x-model="wiForm.address_street" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Barangay <span class="text-red-600">*</span></span>
                                                <input x-model="wiForm.address_barangay" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">City / Municipality <span class="text-red-600">*</span></span>
                                                <input x-model="wiForm.address_city" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Province <span class="text-red-600">*</span></span>
                                                <input x-model="wiForm.address_province" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">ZIP Code</span>
                                                <input x-model="wiForm.address_zip" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            </label>
                                        </div>
                                    </div>

                                    <div class="border-t border-slate-100 pt-3 dark:border-slate-800">
                                        <div class="mb-3 flex items-center justify-between">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Siblings currently at MMSC?</span>
                                            <div class="flex gap-3">
                                                <label class="flex cursor-pointer items-center gap-1.5 text-[11.5px] text-slate-600"><input type="radio" name="wiHasSibling" @change="wiForm.has_sibling = false" :checked="!wiForm.has_sibling">No</label>
                                                <label class="flex cursor-pointer items-center gap-1.5 text-[11.5px] text-slate-600"><input type="radio" name="wiHasSibling" @change="wiForm.has_sibling = true" :checked="wiForm.has_sibling">Yes</label>
                                            </div>
                                        </div>
                                        <div x-show="wiForm.has_sibling" x-cloak class="flex flex-col gap-2">
                                            <template x-for="(sib, i) in wiForm.siblings" :key="i">
                                                <div class="flex items-center gap-2">
                                                    <input placeholder="Sibling name" x-model="sib.name" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    <input placeholder="Grade/Section" x-model="sib.grade" class="box-border h-9 w-40 flex-none rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    <button type="button" x-show="wiForm.siblings.length > 1" @click="removeWiSibling(i)" class="flex h-9 w-9 flex-none items-center justify-center rounded-lg border border-slate-200 text-slate-400">×</button>
                                                </div>
                                            </template>
                                            <button type="button" @click="addWiSibling()" class="self-start text-[11.5px] font-semibold text-mmsc-blue">+ Add another sibling</button>
                                        </div>
                                    </div>

                                    <div class="border-t border-slate-100 pt-3 dark:border-slate-800">
                                        <div class="mb-3 text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Parents</div>
                                        <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-3">
                                            <input placeholder="Father's name" x-model="wiForm.father_name" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            <input placeholder="Occupation" x-model="wiForm.father_occupation" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            <input placeholder="Mobile no." x-model="wiForm.father_mobile" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            <input placeholder="Mother's name" x-model="wiForm.mother_name" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            <input placeholder="Occupation" x-model="wiForm.mother_occupation" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            <input placeholder="Mobile no." x-model="wiForm.mother_mobile" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </div>
                                    </div>

                                    <div class="border-t border-slate-100 pt-3 dark:border-slate-800">
                                        <div class="mb-3 text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Primary Guardian</div>
                                        <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Full name <span class="text-red-600">*</span></span>
                                                <input x-model="wiForm.guardian_name" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Relationship <span class="text-red-600">*</span></span>
                                                <select x-model="wiForm.guardian_relation" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    <option value="">— Select —</option>
                                                    <option>Mother</option><option>Father</option><option>Grandparent</option><option>Sibling</option><option>Legal Guardian</option><option>Other</option>
                                                </select>
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Email <span class="text-red-600">*</span></span>
                                                <input type="email" x-model="wiForm.guardian_email" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Mobile no. <span class="text-red-600">*</span></span>
                                                <input placeholder="09XX XXX XXXX" x-model="wiForm.guardian_mobile" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- Step 3: Documents & Submit — presented in person, no scan --}}
                            <template x-if="wiStep === 2">
                                <div class="flex flex-col gap-3.5">
                                    <div class="flex gap-2.5 rounded-[10px] border border-[#0d4a8c] bg-[#f7f9fb] px-4 py-3.5 text-[12.5px] leading-relaxed text-[#0d4a8c] dark:bg-slate-800/40">
                                        <span><strong>On-site verification:</strong> the family is at the counter with the originals — tick each document as presented in person. No scan is needed; this stands in for onsite verification.</span>
                                    </div>
                                    <template x-for="doc in wiDocs" :key="doc.key">
                                        <label class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border-[1.5px] border-dashed p-3.5" :class="doc.review_status === 'verified_original' ? 'border-[#c6e6d1] bg-[#fbfefc]' : 'border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800/40'">
                                            <div class="flex min-w-0 items-center gap-2.5">
                                                <input type="checkbox" :checked="doc.review_status === 'verified_original'" @change="wiToggleDoc(doc)" class="h-4 w-4 flex-none">
                                                <div class="min-w-0">
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <span class="text-[12.5px] font-bold text-slate-700 dark:text-slate-300" x-text="doc.name"></span>
                                                        <span class="flex-none rounded px-1.5 py-0.5 text-[9px] font-extrabold tracking-[.06em]" :class="doc.required ? 'bg-[#fdecec] text-[#c23434]' : 'bg-slate-100 text-slate-400'" x-text="doc.required ? 'REQUIRED' : 'OPTIONAL'"></span>
                                                    </div>
                                                    <div class="text-[11.5px] text-slate-400" x-text="doc.note"></div>
                                                </div>
                                            </div>
                                            <span class="flex-none text-[11px] font-semibold" :class="doc.review_status === 'verified_original' ? 'text-[#15803d]' : 'text-slate-400'" x-text="doc.review_status === 'verified_original' ? 'Presented' : 'Not yet'"></span>
                                        </label>
                                    </template>
                                    <label class="mt-1 flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 p-3.5 dark:border-slate-700">
                                        <input type="checkbox" x-model="wiConsent" class="mt-0.5 h-3.75 w-3.75 flex-none">
                                        <span class="text-[12px] leading-relaxed text-slate-500">The applicant/guardian has reviewed these details and consents to MMSC's Data Privacy Terms and Conditions.</span>
                                    </label>
                                </div>
                            </template>
                        </div>
                        <div class="flex flex-none justify-between gap-2.25 bg-[#f8fafc] px-5.5 py-3.5 dark:bg-slate-800/40">
                            <button @click="closeWalkIn()" :disabled="wiBusy" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <div class="flex gap-2.25">
                                <button x-show="wiStep > 0" @click="wiStep--" :disabled="wiBusy" class="flex h-9.5 items-center gap-1.75 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900"><iconify-icon icon="solar:arrow-left-linear" width="15"></iconify-icon>Back</button>
                                <button x-show="wiStep < 2" @click="wiGoTo(wiStep + 1)" :disabled="wiBusy || (wiValidationAttempted && !wiCanAdvance)" :class="!wiBusy && (!wiValidationAttempted || wiCanAdvance) ? 'bg-[#0d4c8f]' : 'bg-slate-300 cursor-not-allowed'" class="flex h-9.5 items-center gap-1.75 rounded-lg border-none px-4.5 text-[12.5px] font-bold text-white">Next<iconify-icon icon="solar:arrow-right-linear" width="15"></iconify-icon></button>
                                <button x-show="wiStep === 2" @click="wiSubmit()" :disabled="wiBusy || (wiValidationAttempted && !wiCanAdvance)" :class="!wiBusy && (!wiValidationAttempted || wiCanAdvance) ? 'bg-[#0d4c8f]' : 'bg-slate-300 cursor-not-allowed'" class="flex h-9.5 items-center gap-1.75 rounded-lg border-none px-4.5 text-[12.5px] font-bold text-white"><iconify-icon icon="solar:check-circle-bold" width="15"></iconify-icon>Complete Walk-In Application</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Document preview. The scan is streamed through the app, never
                     from public storage — these are PSA birth certificates. --}}
                <div x-show="previewDoc" x-cloak @click="closePreview()" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <template x-if="previewDoc">
                        <div @click.stop class="flex max-h-full w-180 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                            <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-slate-900 dark:text-slate-100" x-text="previewDoc.affidavit ? previewDoc.doc.affidavit_file : previewDoc.doc.file"></span>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold" :style="{ background: previewDoc.doc.status_bg, color: previewDoc.doc.status_fg }" x-text="previewDoc.affidavit ? previewDoc.doc.affidavit_label : previewDoc.doc.status_label"></span>
                                    </div>
                                    <div class="mt-0.75 text-[11.5px] text-slate-400">
                                        <span x-text="previewDoc.doc.name"></span><span x-show="previewDoc.doc.size_label && !previewDoc.affidavit"> · <span x-text="previewDoc.doc.size_label"></span></span><span x-show="previewDoc.doc.uploaded_at"> · uploaded <span x-text="previewDoc.doc.uploaded_at"></span></span>
                                    </div>
                                </div>
                                <div class="flex flex-none gap-1.5">
                                    <a :href="docUrl(previewDoc.doc, previewDoc.affidavit)" download class="flex h-7.5 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">
                                        <iconify-icon icon="solar:download-minimalistic-linear" width="14"></iconify-icon>Download
                                    </a>
                                    <button @click="closePreview()" class="flex h-7.5 w-7.5 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-800">
                                        <iconify-icon icon="solar:close-circle-linear" width="16"></iconify-icon>
                                    </button>
                                </div>
                            </div>
                            <div class="min-h-0 flex-1 bg-slate-100 dark:bg-slate-800">
                                <iframe :src="docUrl(previewDoc.doc, previewDoc.affidavit)" class="h-[70vh] w-full border-none bg-white" title="Document preview"></iframe>
                            </div>
                            <div class="flex flex-wrap justify-end gap-2.25 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                                <template x-if="!previewDoc.affidavit">
                                    <div class="flex flex-wrap gap-2.25">
                                        <button x-show="previewDoc.doc.can_flag" @click="openFlag(previewDoc.doc); closePreview()" class="rounded-lg border border-[#fca5a5] bg-white px-3.75 py-2.25 text-[12.5px] font-semibold text-[#dc2626] dark:bg-slate-900">Flag this document</button>
                                        <button x-show="previewDoc.doc.can_verify" @click="verifyDoc(previewDoc.doc, 'digital'); closePreview()" class="rounded-lg border-none bg-[#16a34a] px-3.75 py-2.25 text-[12.5px] font-semibold text-white">Mark verified</button>
                                    </div>
                                </template>
                                <template x-if="previewDoc.affidavit && previewDoc.doc.can_review_affidavit">
                                    <div class="flex flex-wrap gap-2.25">
                                        <button @click="openAffidavitReplace(previewDoc.doc); closePreview()" class="rounded-lg border border-[#fca5a5] bg-white px-3.75 py-2.25 text-[12.5px] font-semibold text-[#dc2626] dark:bg-slate-900">Request replacement</button>
                                        <button @click="verifyAffidavit(previewDoc.doc); closePreview()" class="rounded-lg border-none bg-[#16a34a] px-3.75 py-2.25 text-[12.5px] font-semibold text-white">Verify affidavit</button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Flag a document for resubmission --}}
                <div x-show="flagModal" x-cloak @click="flagModal = null" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fef2f2]">
                                <iconify-icon icon="solar:danger-triangle-bold" width="18" class="text-[#dc2626]"></iconify-icon>
                            </div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Flag for resubmission</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="flagModal ? flagModal.name : ''"></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2.25 px-5 py-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Pick a reason <span class="text-red-600">*</span></div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="p in flagPresets" :key="p">
                                    <button @click="flagReason = p" :class="flagReason === p ? 'border-[#dc2626] bg-[#fef2f2] text-[#b91c1c]' : 'border-slate-200 bg-white text-slate-600 dark:bg-slate-800'" class="rounded-full border px-2.75 py-1.5 text-[11px] font-semibold" x-text="p"></button>
                                </template>
                            </div>
                            <div class="mt-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Message to the applicant (optional)</div>
                            <textarea x-model="flagMessage" placeholder="e.g. the bottom third of the scan is unreadable — please re-scan the whole page" class="min-h-24 w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.5 text-[12.5px] leading-relaxed text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            <div class="text-[11px] leading-relaxed text-slate-400">This is emailed to the applicant and written to the audit log with your name and timestamp. The application moves to <strong>For Resubmission</strong> and returns to your queue once they upload a replacement.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="flagModal = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="submitFlag()" :disabled="!flagReason || busy" :class="flagReason && !busy ? 'bg-[#dc2626]' : 'bg-slate-300 cursor-not-allowed'" class="rounded-lg border-none px-4 py-2.5 text-[12.5px] font-semibold text-white">Send Flag</button>
                        </div>
                    </div>
                </div>

                {{-- Approve a "To Follow" request --}}
                <div x-show="tfApproveModal" x-cloak @click="tfApproveModal = null" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Approve "To Follow"</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="tfApproveModal ? tfApproveModal.name : ''"></div>
                        </div>
                        <div class="flex flex-col gap-3.5 px-5 py-4">
                            <div x-show="tfApproveModal && tfApproveModal.to_follow_reason" class="rounded-lg border border-slate-100 bg-[#f8fafc] px-3 py-2.5 text-[11.5px] leading-relaxed text-slate-500 dark:border-slate-800 dark:bg-slate-800/40">
                                Applicant's reason: <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="tfApproveModal && tfApproveModal.to_follow_reason"></span>
                            </div>
                            <div class="flex max-w-60 flex-col gap-1">
                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Submission deadline</span>
                                <div class="text-[13px] font-bold text-slate-700 dark:text-slate-300" x-text="toFollowDeadlineLabel"></div>
                                <span class="text-[10.5px] leading-relaxed text-slate-400">MMSC's fixed official deadline for the school year — the same for every applicant.</span>
                            </div>
                            <label class="flex items-start gap-2">
                                <input type="checkbox" x-model="tfRequiresAffidavit" class="mt-0.5 h-3.75 w-3.75 accent-[#d97706]">
                                <span>
                                    <span class="block text-[11.5px] font-semibold text-slate-900 dark:text-slate-100">Requires Affidavit of Undertaking</span>
                                    <span class="block text-[10.5px] leading-relaxed text-slate-400">Only tick this where MMSC policy asks for a signed undertaking. Temporary enrollment is then withheld until the affidavit is verified.</span>
                                </span>
                            </label>
                            <label class="flex flex-col gap-1">
                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Registrar remarks (optional)</span>
                                <textarea x-model="tfRemarks" placeholder="Approved. The applicant may proceed subject to submission by the deadline." class="min-h-16 resize-y rounded-[7px] border border-slate-200 px-2.25 py-1.75 text-[11.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            </label>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="tfApproveModal = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="submitTfApprove()" :disabled="busy" :class="!busy ? 'bg-[#d97706]' : 'bg-slate-300 cursor-not-allowed'" class="rounded-lg border-none px-4 py-2.5 text-[12.5px] font-bold text-white">Approve To Follow</button>
                        </div>
                    </div>
                </div>

                {{-- Decline a "To Follow" request --}}
                <div x-show="tfDeclineModal" x-cloak @click="tfDeclineModal = null" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Decline "To Follow"</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="tfDeclineModal ? tfDeclineModal.name : ''"></div>
                        </div>
                        <div class="flex flex-col gap-2.25 px-5 py-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Reason <span class="text-red-600">*</span></div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="p in declinePresets" :key="p">
                                    <button @click="tfDeclineReason = p" :class="tfDeclineReason === p ? 'border-[#dc2626] bg-[#fef2f2] text-[#b91c1c]' : 'border-slate-200 bg-white text-slate-600 dark:bg-slate-800'" class="rounded-full border px-2.75 py-1.5 text-[11px] font-semibold" x-text="p"></button>
                                </template>
                            </div>
                            <textarea x-model="tfDeclineReason" placeholder="Explain why the deferral cannot be approved" class="min-h-20 w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.5 text-[12.5px] leading-relaxed text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            <div class="text-[11px] leading-relaxed text-slate-400">The applicant is emailed and must upload the document instead. The application stays out of temporary enrollment.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="tfDeclineModal = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="submitTfDecline()" :disabled="!tfDeclineReason.trim() || busy" :class="tfDeclineReason.trim() && !busy ? 'bg-[#dc2626]' : 'bg-slate-300 cursor-not-allowed'" class="rounded-lg border-none px-4 py-2.5 text-[12.5px] font-semibold text-white">Decline request</button>
                        </div>
                    </div>
                </div>

                {{-- Request a replacement affidavit --}}
                <div x-show="affidavitModal" x-cloak @click="affidavitModal = null" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Request a replacement affidavit</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="affidavitModal ? affidavitModal.name : ''"></div>
                        </div>
                        <div class="flex flex-col gap-2.25 px-5 py-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Reason <span class="text-red-600">*</span></div>
                            <textarea x-model="affidavitReason" placeholder="e.g. the affidavit is unsigned, or the notary details are incomplete" class="min-h-20 w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.5 text-[12.5px] leading-relaxed text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            <div class="text-[11px] leading-relaxed text-slate-400">The applicant is emailed and uploads a corrected, signed copy through their online application.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="affidavitModal = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="submitAffidavitReplace()" :disabled="!affidavitReason.trim() || busy" :class="affidavitReason.trim() && !busy ? 'bg-[#dc2626]' : 'bg-slate-300 cursor-not-allowed'" class="rounded-lg border-none px-4 py-2.5 text-[12.5px] font-semibold text-white">Request replacement</button>
                        </div>
                    </div>
                </div>

                {{-- ESC / Voucher declaration details --}}
                <div x-show="voucherModal" x-cloak @click="voucherModal = false" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">ESC / Voucher Details</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="selected ? selected.voucher_label : ''"></div>
                        </div>
                        <template x-if="!voucherRevokeStep">
                            <div>
                                <div class="flex flex-col gap-2.5 px-5 py-4 text-[12.5px] text-slate-600 dark:text-slate-400">
                                    <div>Declared route: <strong x-text="selected ? selected.voucher_label : ''"></strong></div>
                                    <div>Document status: <strong x-text="selected ? (selected.documents.find(d => d.key === 'esc' || d.key === 'voucher')?.status_label ?? '—') : ''"></strong></div>
                                </div>
                                <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                                    <button @click="voucherModal = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Close</button>
                                    <button @click="voucherRevokeStep = true" class="rounded-lg border-none bg-[#dc2626] px-4 py-2.5 text-[12.5px] font-bold text-white">Revoke declaration</button>
                                </div>
                            </div>
                        </template>
                        <template x-if="voucherRevokeStep">
                            <div>
                                <div class="flex flex-col gap-2.25 px-5 py-4">
                                    <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Reason <span class="text-red-600">*</span></div>
                                    <textarea x-model="voucherRevokeReason" placeholder="e.g. applicant could not produce PEAC ESC certification on request" class="min-h-20 w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.5 text-[12.5px] leading-relaxed text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                                    <div class="text-[11px] leading-relaxed text-slate-400">This removes the ESC/voucher requirement from the checklist and is written to the audit log. It cannot be done once the application has reached Accounting.</div>
                                </div>
                                <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                                    <button @click="voucherRevokeStep = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Back</button>
                                    <button @click="submitVoucherRevoke()" :disabled="!voucherRevokeReason.trim() || busy" :class="voucherRevokeReason.trim() && !busy ? 'bg-[#dc2626]' : 'bg-slate-300 cursor-not-allowed'" class="rounded-lg border-none px-4 py-2.5 text-[12.5px] font-bold text-white">Confirm revoke</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Approve digital screening and automatically assign onsite verification --}}
                <div x-show="onsiteModal" x-cloak @click="onsiteModal = false" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-120 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Approve &amp; Schedule Onsite Verification</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Digital screening passed. This is not an enrollment confirmation.</div>
                        </div>

                        {{-- Applicant summary --}}
                        <div class="grid grid-cols-2 gap-x-4 gap-y-1.5 border-b border-slate-100 px-5 py-3.5 text-[11.5px] dark:border-slate-800">
                            <div><span class="text-slate-400">Applicant:</span> <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="selected ? selected.name : ''"></span></div>
                            <div><span class="text-slate-400">Application ID:</span> <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="selected ? selected.reference_code : ''"></span></div>
                            <div><span class="text-slate-400">Grade level:</span> <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="selected ? selected.level : ''"></span></div>
                            <div><span class="text-slate-400">Applicant type:</span> <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="selected ? selected.type : ''"></span></div>
                        </div>

                        <div class="flex flex-col gap-3 px-5 py-4">
                            <div class="rounded-lg border border-[#cfe0f3] bg-[#eaf3fb] px-3.5 py-3 text-[11.5px] leading-relaxed text-[#1d4b7a]">
                                <div class="font-bold text-mmsc-blue">Automatic Scheduling</div>
                                <div class="mt-1">The system assigns the earliest working day within the configured scheduling period that meets the lead time and has capacity. Date-specific overrides are applied where configured.</div>
                            </div>
                            <div x-show="onsiteAt" class="grid gap-1 text-[11.5px] text-slate-600 dark:text-slate-300">
                                <div><strong>Assigned date:</strong> <span x-text="selected?.onsite_recommendation?.earliest_date_label || onsiteAt"></span></div>
                                <div>Operating hours: <strong x-text="selected?.onsite_recommendation?.operating_hours_label || '7:00 AM–5:00 PM'"></strong></div>
                            </div>
                            <div x-show="!onsiteAt && !onsiteCapacityLoading" class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2.5 text-[11.5px] leading-relaxed text-amber-900"
                                x-text="selected?.onsite_recommendation?.unavailable_reason || 'No eligible day in the scheduling period currently has capacity. Check the scheduling period and its date-specific overrides in Registrar Settings.'"></div>

                            <div x-show="onsiteCapacityLoading" class="text-[11px] text-slate-400">Checking capacity…</div>
                            <div x-show="!onsiteCapacityLoading && onsiteCapacity" class="rounded-lg border px-3 py-2.5 text-[11.5px]"
                                :class="!onsiteCapacity?.is_eligible ? 'border-red-200 bg-red-50 text-red-700' :
                                        (onsiteCapacity?.remaining / onsiteCapacity?.max) < 0.1 ? 'border-red-200 bg-red-50 text-red-700' :
                                        (onsiteCapacity?.remaining / onsiteCapacity?.max) < 0.4 ? 'border-amber-200 bg-amber-50 text-amber-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'">
                                <template x-if="onsiteCapacity?.is_eligible">
                                    <span x-text="onsiteCapacity.scheduled + ' / ' + onsiteCapacity.max + ' scheduled — ' + onsiteCapacity.remaining + ' slots remaining'"></span>
                                </template>
                                <template x-if="!onsiteCapacity?.is_eligible">
                                    <span x-text="onsiteCapacity?.reason_if_blocked || 'Not available'"></span>
                                </template>
                            </div>

                            <label class="flex flex-col gap-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Instructions to the applicant (optional)</span>
                                    <button type="button" @click="resetOnsiteInstructions()" class="text-[10.5px] font-semibold text-mmsc-blue">Reset to Default</button>
                                </div>
                                <textarea x-model="onsiteInstructions" :placeholder="onsiteDefaultInstructions" class="min-h-20 resize-y rounded-[7px] border border-slate-200 px-2.25 py-1.75 text-[11.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            </label>

                            <div class="flex items-center justify-between text-[11px] leading-relaxed text-slate-400">
                                <span>The confirmed date and instructions are emailed to the applicant.</span>
                                <button type="button" @click="openCalendar()" class="flex-none font-semibold text-mmsc-blue">Manage school calendar</button>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="onsiteModal = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="submitOnsite()" :disabled="onsiteConfirmBlocked" :class="!onsiteConfirmBlocked ? 'bg-[#0d4c8f]' : 'bg-slate-300 cursor-not-allowed'" class="rounded-lg border-none px-4 py-2.5 text-[12.5px] font-bold text-white">Confirm &amp; Send Alert</button>
                        </div>
                    </div>
                </div>

                {{-- Manage the school calendar (holidays / Registrar closures) that
                     onsite scheduling checks day availability against. --}}
                <div x-show="calendarModal" x-cloak @click="calendarModal = false" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-120 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">School calendar — blackout dates</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Holidays and closures onsite scheduling will never offer.</div>
                        </div>
                        <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-3.5 dark:border-slate-800 sm:flex-row sm:items-end">
                            <label class="flex flex-1 flex-col gap-1">
                                <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Date</span>
                                <input type="date" x-model="calDate" class="h-9 rounded-[7px] border border-slate-200 px-2.25 text-[11.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800">
                            </label>
                            <label class="flex flex-1 flex-col gap-1">
                                <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Type</span>
                                <select x-model="calType" class="h-9 rounded-[7px] border border-slate-200 px-2.25 text-[11.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800">
                                    <option value="holiday">Holiday</option>
                                    <option value="registrar_closure">Registrar Closure</option>
                                </select>
                            </label>
                            <label class="flex flex-[1.4] flex-col gap-1">
                                <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Label</span>
                                <input type="text" x-model="calLabel" placeholder="e.g. Ninoy Aquino Day" class="h-9 rounded-[7px] border border-slate-200 px-2.25 text-[11.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800">
                            </label>
                            <button @click="addCalendarDate()" :disabled="!calDate || !calLabel.trim() || calendarLoading" :class="calDate && calLabel.trim() && !calendarLoading ? 'bg-[#0d4c8f]' : 'bg-slate-300 cursor-not-allowed'" class="h-9 flex-none rounded-lg border-none px-3.5 text-[11.5px] font-bold text-white">Add</button>
                        </div>
                        <div class="max-h-70 overflow-y-auto px-5 py-3">
                            <div x-show="calendarLoading && !calendarDates.length" class="py-4 text-center text-[11.5px] text-slate-400">Loading…</div>
                            <div x-show="!calendarLoading && !calendarDates.length" class="py-4 text-center text-[11.5px] text-slate-400">No blackout dates configured.</div>
                            <template x-for="d in calendarDates" :key="d.id">
                                <div class="flex items-center justify-between gap-2 border-b border-slate-100 py-2 text-[11.5px] last:border-b-0 dark:border-slate-800">
                                    <div class="min-w-0">
                                        <div class="font-semibold text-slate-700 dark:text-slate-300" x-text="d.date_label"></div>
                                        <div class="text-slate-400"><span x-text="d.type_label"></span> — <span x-text="d.label"></span></div>
                                    </div>
                                    <button @click="removeCalendarDate(d.id)" class="flex-none rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.25 text-[11px] font-semibold text-[#dc2626] dark:bg-slate-900">Remove</button>
                                </div>
                            </template>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="calendarModal = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Close</button>
                        </div>
                    </div>
                </div>

                {{-- Confirm enrollment --}}
                <div x-show="enrollModal" x-cloak @click="enrollModal = false" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Confirm enrollment</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="selected ? selected.name : ''"></div>
                        </div>
                        <div class="px-5 py-4 text-[12.5px] leading-relaxed text-slate-600 dark:text-slate-400">
                            <template x-if="selected && selected.outstanding.length">
                                <div>
                                    An approved "To Follow" document is still outstanding, so this records the learner as
                                    <strong class="text-[#a16207]">Temporarily Enrolled</strong>. They join the class roster, but the
                                    outstanding document stays tracked and SF10 release remains on hold.
                                </div>
                            </template>
                            <template x-if="selected && !selected.outstanding.length">
                                <div>
                                    This records the learner as <strong class="text-[#15803d]">Officially Enrolled</strong>, makes them
                                    available to Sectioning as an unassigned student, and creates their portal account. Credentials are
                                    emailed to the address on the application.
                                </div>
                            </template>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="enrollModal = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="confirmEnrollment()" :disabled="busy" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-bold text-white">Confirm Enrollment</button>
                        </div>
                    </div>
                </div>

                {{-- Reject an application --}}
                <div x-show="rejectModal" x-cloak @click="rejectModal = false" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fef2f2]">
                                <iconify-icon icon="solar:close-circle-bold" width="18" class="text-[#dc2626]"></iconify-icon>
                            </div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Reject this application</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="selected ? selected.name : ''"></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2.25 px-5 py-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Reason <span class="text-red-600">*</span></div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="p in rejectPresets" :key="p">
                                    <button @click="rejectReason = p" :class="rejectReason === p ? 'border-[#dc2626] bg-[#fef2f2] text-[#b91c1c]' : 'border-slate-200 bg-white text-slate-600 dark:bg-slate-800'" class="rounded-full border px-2.75 py-1.5 text-[11px] font-semibold" x-text="p"></button>
                                </template>
                            </div>
                            <textarea x-model="rejectReason" placeholder="Pick a reason above, or write your own" class="min-h-24 w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.5 text-[12.5px] leading-relaxed text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            <div class="text-[11px] leading-relaxed text-slate-400">The reason is emailed to the applicant and written to the system log with your name and timestamp.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="rejectModal = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="submitReject()" :disabled="!rejectReason.trim() || busy" :class="rejectReason.trim() && !busy ? 'bg-[#dc2626]' : 'bg-slate-300 cursor-not-allowed'" class="rounded-lg border-none px-4 py-2.5 text-[12.5px] font-semibold text-white">Reject application</button>
                        </div>
                    </div>
                </div>

                {{-- Keyboard cheat sheet --}}
                <div x-show="cheatsOpen" x-cloak @click="cheatsOpen = false" class="fixed inset-0 z-[230] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-105 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Keyboard shortcuts</div>
                            <button @click="cheatsOpen = false" class="flex h-7 w-7 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon></button>
                        </div>
                        <div class="flex flex-col gap-0.5 px-5 py-3.5 pb-4.5">
                            @foreach ($cheatRows as $c)
                                <div class="flex items-center justify-between gap-3.5 border-b border-slate-50 py-2 dark:border-slate-800">
                                    <span class="text-[12.5px] text-slate-600 dark:text-slate-400">{{ $c['what'] }}</span>
                                    <span class="flex-none rounded-md border border-slate-200 bg-slate-100 px-2.25 py-0.75 text-[11px] font-bold text-slate-700 dark:bg-slate-800 dark:text-slate-300">{{ $c['key'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Application form modal. Loads the applicant's own E-Application
                     sheet — same template and same field mapping they print — so
                     what the Registrar reads here is exactly what arrives at the
                     counter. Printing goes through the frame so the sheet keeps its
                     A4-landscape layout instead of inheriting the portal's. --}}
                <div x-show="appFormOpen" x-cloak @click="appFormOpen = false" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-8">
                    <template x-if="selected">
                        <div @click.stop class="flex max-h-full w-260 max-w-full flex-col overflow-hidden rounded-2xl bg-[#f8fafc] shadow-2xl dark:bg-slate-900">
                            <div class="flex flex-none items-start justify-between gap-3.5 border-b border-slate-200 bg-white px-6 py-4.5 dark:border-slate-800 dark:bg-slate-950">
                                <div class="min-w-0">
                                    <div class="text-[15px] font-bold text-slate-900 dark:text-slate-100">Online Application Form</div>
                                    <div class="mt-0.75 text-[11.5px] text-slate-400">
                                        <span x-text="selected.reference_code"></span> · submitted <span x-text="selected.submitted"></span> · <span x-text="selected.level"></span>
                                    </div>
                                </div>
                                <div class="flex flex-none flex-wrap gap-2">
                                    <button @click="printApplicationForm()" class="flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-900">
                                        <iconify-icon icon="solar:download-linear" width="14"></iconify-icon>Print/Download PDF
                                    </button>
                                   
                                    <button @click="appFormOpen = false" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-900">
                                        <iconify-icon icon="solar:close-circle-linear" width="16"></iconify-icon>
                                    </button>
                                </div>
                            </div>
                            <div class="min-h-0 flex-1 bg-slate-200 dark:bg-slate-800">
                                <iframe x-ref="appFormFrame" :src="appFormOpen ? formUrl('embed') : ''" class="h-[72vh] w-full border-none bg-white" title="Application form"></iframe>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- ================= SECTIONING ================= --}}
                <x-panel-loader
                    when="activeTab === 'sectioning' && loadingTab('sectioning')"
                    failed="activeTab === 'sectioning' && failedTab('sectioning')"
                    retry="retryTab('sectioning')"
                    label="Loading the sectioning board…"
                    note="Sections, the unassigned pool and the transfer queue."
                    :rows="7"
                />

                <div x-show="activeTab === 'sectioning' && !loadingTab('sectioning')">
                    <div class="mb-3.5 flex items-center gap-2">
                        <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Sectioning status</span>
                        <span class="flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold" :style="{ background: secLocked ? '#dcfce7' : '#fef9c3', color: secLocked ? '#15803d' : '#a16207' }">
                            <span class="h-1.75 w-1.75 flex-none rounded-full" :style="{ background: secLocked ? '#16a34a' : '#d97706' }"></span><span x-text="secStatusLabel.toUpperCase()"></span>
                        </span>
                        <span x-show="!secLocked" class="text-[11px] text-slate-400">Visible to the Registrar only — not to teachers, students or parents.</span>
                    </div>

                    <div class="mb-4.5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                        <div class="rounded-[10px] border border-slate-200 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Sections</div>
                            <div class="mt-1 text-[22px] font-bold text-slate-900 dark:text-slate-100" x-text="secStats.sections"></div>
                        </div>
                        <div class="rounded-[10px] border border-slate-200 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-400" x-text="secStats.assignedLabel"></div>
                            <div class="mt-1 text-[22px] font-bold text-[#16a34a]" x-text="secStats.assigned"></div>
                        </div>
                        <div class="rounded-[10px] border border-slate-200 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-400" x-text="secStats.awaitingLabel"></div>
                            <div class="mt-1 text-[22px] font-bold text-[#c2410c]" x-text="secStats.awaiting"></div>
                        </div>
                        <div class="rounded-[10px] border border-slate-200 bg-white p-3.5 dark:border-slate-800 dark:bg-slate-900">
                            <div class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-400" x-text="secStats.stat4Label"></div>
                            <div class="mt-1 text-[22px] font-bold text-[#0d4c8f]" x-text="secStats.stat4Value"></div>
                        </div>
                    </div>

                    <div x-show="secLocked" x-cloak class="mb-4.5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#86efac] bg-[#f0fdf4] p-4">
                        <div class="flex items-center gap-3">
                            <iconify-icon icon="solar:lock-keyhole-bold" width="20" class="text-[#16a34a]"></iconify-icon>
                            <div>
                                <div class="text-[13px] font-bold text-slate-900 dark:text-slate-100">Sectioning finalized — assignments are official</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-600">Published to the Teacher, Student and Parent portals. Further moves need sectioning reopened, or a Section Transfer request.</div>
                            </div>
                        </div>
                        <button @click="openReopen()" class="flex-none rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[11.5px] font-semibold text-slate-500 dark:bg-slate-900">Reopen Sectioning</button>
                    </div>

                    <div x-show="secLocked" x-cloak class="mb-4 flex gap-2.5">
                        <button @click="secTab = 'sections'" :class="secTab === 'sections' ? 'bg-slate-900 text-white' : 'bg-white text-slate-500 border border-slate-200'" class="flex items-center gap-1.5 rounded-lg px-3.5 py-2.25 text-xs font-semibold dark:bg-slate-800">
                            <iconify-icon icon="solar:clipboard-list-linear" width="15"></iconify-icon>Published Rosters
                        </button>
                        <button @click="secTab = 'requests'" :class="secTab === 'requests' ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-[#0d4c8f] border-[#bfdbfe]'" class="flex items-center gap-1.5 rounded-lg border px-3.5 py-2.25 text-xs font-semibold">
                            📩 Transfer Requests (<span x-text="trCount"></span>)
                        </button>
                    </div>

                    <template x-if="secTab === 'sections' || !secLocked">
                        <div class="mb-4.5 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap gap-1.75">
                                <template x-for="lvl in secLevels" :key="lvl">
                                    <button @click="secLevelFilter = lvl" :class="secLevelFilter === lvl ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3.5 py-1.75 text-[11.5px] font-medium" x-text="lvl"></button>
                                </template>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button @click="onAutoSection()" :disabled="secLocked" :class="secLocked ? 'opacity-50' : 'opacity-100'" class="flex items-center gap-1.5 rounded-lg border border-[#86efac] bg-white px-3.5 py-2.25 text-xs font-semibold text-[#16a34a] dark:bg-slate-900">
                                    <iconify-icon icon="solar:magic-stick-3-linear" width="15"></iconify-icon>Auto-Section (balanced)
                                </button>
                                <button @click="openNewSection()" class="flex items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white">
                                    <iconify-icon icon="solar:add-circle-bold" width="15"></iconify-icon>New Section
                                </button>
                                {{-- Enabled only when the server says there is nothing left
                                     to resolve, so what the button offers and what the
                                     server accepts are the same thing. --}}
                                <button
                                    @click="onFinalizeSectioning()"
                                    :disabled="secLocked"
                                    :title="secCanFinalize ? 'Publish sections to the Teacher, Student and Parent portals' : 'Blocked — resolve the capacity warnings first'"
                                    :class="secLocked ? 'opacity-50 border-[#0d4c8f] text-[#0d4c8f]' : (secCanFinalize ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white' : 'border-[#fecaca] text-[#b91c1c]')"
                                    class="flex items-center gap-1.5 rounded-lg border bg-white px-3.5 py-2.25 text-xs font-semibold"
                                >
                                    <iconify-icon :icon="secCanFinalize || secLocked ? 'solar:shield-check-bold' : 'solar:danger-triangle-bold'" width="15"></iconify-icon>Finalize Sectioning
                                    <template x-if="!secLocked && secBlockers && secBlockers.blocked">
                                        <span class="rounded-full bg-[#fee2e2] px-1.5 py-0.25 text-[10px] font-bold text-[#b91c1c]" x-text="secBlockers.undersized.length + secBlockers.unassigned_count"></span>
                                    </template>
                                </button>
                            </div>
                        </div>
                    </template>

                    {{-- Section Transfers tab --}}
                    {{-- Raised by families once sectioning is finalized. Approving
                         moves the learner straight into the target section — the
                         roster stays finalized throughout, the same way the
                         Registrar's own drag-and-drop assignment works, just
                         initiated by a family's request instead. Nothing here
                         returns a learner to the unassigned pool; that only
                         happens if the Registrar reopens sectioning entirely. --}}
                    <template x-if="secLocked && secTab === 'requests'">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-165 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-200 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Learner</th>
                                        <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Current Section</th>
                                        <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Requested Section</th>
                                        <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Reason</th>
                                        <th class="px-4.5 py-3 text-right text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in transferQueue" :key="r.id">
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-4.5 py-3.5">
                                                <div class="font-semibold text-slate-900 dark:text-slate-100" x-text="r.learner"></div>
                                                <div class="mt-0.5 text-[10.5px] text-slate-400">Filed by <span x-text="r.requester"></span> · <span x-text="r.filed_on"></span></div>
                                            </td>
                                            <td class="px-4.5 py-3.5 text-slate-600 dark:text-slate-400" x-text="r.from"></td>
                                            <td class="px-4.5 py-3.5">
                                                <span class="font-semibold text-[#0d4c8f]" x-text="r.to"></span>
                                                <span class="ml-1.5 rounded-full px-1.5 py-px text-[10px] font-bold" :class="r.to_full ? 'bg-[#fee2e2] text-[#b91c1c]' : 'bg-slate-100 text-slate-600'" x-text="r.to_capacity_label"></span>
                                            </td>
                                            <td class="max-w-65 px-4.5 py-3.5 text-slate-600 dark:text-slate-400" x-text="r.reason"></td>
                                            <td class="px-4.5 py-3.5">
                                                <div class="flex justify-end">
                                                    <button @click="openTransferReview(r.id)" class="rounded-[7px] border-none bg-[#0d4c8f] px-3 py-1.75 text-[11.5px] font-semibold text-white">Review</button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="!transferQueue.length">
                                        <td colspan="5" class="py-10 text-center text-[12.5px] text-slate-400">No pending transfer requests. Families can raise one from their portal now that sectioning is finalized.</td>
                                    </tr>
                                </tbody>
                            </table>
                            </div>
                        </div>
                    </template>

                    <template x-if="secTab === 'sections' || !secLocked">
                        <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-[320px_1fr]">
                            {{-- Unassigned Students --}}
                            <div class="rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                                <div class="border-b border-slate-100 p-4.5 dark:border-slate-800">
                                    <div class="flex items-center gap-2.25">
                                        <iconify-icon icon="solar:users-group-two-rounded-linear" width="17" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                        <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Unassigned Students</h3>
                                    </div>
                                    <p class="m-0 mt-1 text-[11px] text-slate-400"><span x-text="unassignedData.length"></span> paid students awaiting a section</p>
                                    <p class="m-0 mt-1.25 text-[10.5px] font-medium text-[#0d4c8f]">Tick to select, or drag onto a section card.</p>
                                    <div class="relative mt-2.5">
                                        <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                        <input x-model="unassignedSearch" placeholder="Search by name or LRN/SNo" class="box-border w-full rounded-lg border border-slate-200 py-2 pl-7.5 pr-3 text-[11.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    </div>
                                    {{-- A late enrollee arrives through admission like anyone
                                         else — they appear here automatically once the
                                         Registrar confirms their enrollment. --}}
                                    <div x-show="secLocked" x-cloak class="mt-2.5 rounded-lg border border-dashed border-amber-400 bg-amber-50 px-2.5 py-2 text-[11px] leading-relaxed text-amber-700">
                                        Sectioning is published. A late enrollee joins this pool once their enrollment is confirmed — unlock sectioning to place them.
                                    </div>
                                    <div class="mt-2.5 flex items-center justify-between">
                                        <span class="text-[11px] font-semibold text-[#0d4c8f]" x-text="secPicked.length === 0 ? 'Select students to assign' : secPicked.length + ' selected'"></span>
                                        <div class="flex gap-1.5">
                                            <button @click="secPicked = filteredUnassigned.map(u => u.id)" class="rounded-md border border-slate-200 bg-white px-2.25 py-1 text-[10.5px] font-medium text-slate-500 dark:bg-slate-800">Select all</button>
                                            <button @click="secPicked = []" class="rounded-md border border-slate-200 bg-white px-2.25 py-1 text-[10.5px] font-medium text-slate-500 dark:bg-slate-800">Clear</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="nsb flex max-h-130 flex-col gap-1.75 overflow-y-auto p-3">
                                    <template x-for="u in filteredUnassigned" :key="u.id">
                                        <button
                                            @click="secPicked = secPicked.includes(u.id) ? secPicked.filter(x => x !== u.id) : [...secPicked, u.id]"
                                            draggable="true" @dragstart="onUnassignedDragStart(u.id)" @dragend="onUnassignedDragEnd()"
                                            :class="secPicked.includes(u.id) ? 'bg-[#eff6ff] border-[#0d4c8f]' : 'bg-white border-slate-200 dark:bg-slate-900'"
                                            class="flex w-full cursor-grab items-center gap-2.5 rounded-lg border px-2.75 py-2.5 text-left dark:border-slate-700"
                                        >
                                            <span :class="secPicked.includes(u.id) ? 'bg-[#0d4c8f] border-[#0d4c8f] text-white' : 'bg-white border-slate-300 text-transparent'" class="flex h-4.25 w-4.25 flex-none items-center justify-center rounded-[5px] border-[1.5px]">
                                                <iconify-icon icon="solar:check-read-linear" width="11"></iconify-icon>
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-[12.5px] font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300" x-text="u.name"></span>
                                                <span class="mt-0.25 block text-[10.5px] text-slate-400" x-text="u.level + ' · ' + u.strand"></span>
                                            </span>
                                            <span class="flex-none rounded-full px-1.75 py-0.5 text-[10px] font-bold" :class="u.sex === 'M' ? 'bg-[#eff6ff] text-[#2563eb]' : 'bg-[#fdf2f8] text-[#db2777]'" x-text="u.sex"></span>
                                        </button>
                                    </template>
                                    <div x-show="!filteredUnassigned.length && unassignedSearch.trim()" class="rounded-lg border border-dashed border-slate-200 p-6 text-center text-[11.5px] text-slate-400">No students match your search.</div>
                                    <div x-show="!filteredUnassigned.length && !unassignedSearch.trim()" class="rounded-lg border border-dashed border-slate-200 p-6 text-center text-[11.5px] text-slate-400">Everyone in this filter has a section.</div>
                                </div>
                            </div>

                            {{-- Section Transfer Requests live under their own
                                 "Transfer Requests" tab above (secTab ===
                                 'requests'), not duplicated here. This grid has
                                 exactly two columns — Unassigned Students and the
                                 section cards — matching grid-cols-[320px_1fr];
                                 a third block here previously overflowed into an
                                 implicit row, which squeezed the section cards
                                 into the narrow 320px column and truncated their
                                 names. --}}

                            {{-- Section cards --}}
                            <div class="grid grid-cols-1 items-start gap-4 sm:grid-cols-2">
                                <template x-for="sec in sectionCards" :key="sec.id">
                                    <div @dragover="onSectionDragOver(sec, $event)" @dragleave="onSectionDragLeave(sec)" @drop="onSectionDrop(sec, $event)"
                                        :class="sec.isDragTarget ? 'border-[#0d4c8f] shadow-[0_0_0_3px_rgba(13,76,143,.35)]' : 'border-slate-200 shadow-[0_1px_2px_rgba(0,0,0,.04)]'"
                                        class="rounded-xl border bg-white p-4.5 transition-shadow dark:border-slate-800 dark:bg-slate-900">
                                        <div class="flex items-start justify-between gap-2.5">
                                            <div class="min-w-0">
                                                <div class="truncate text-[13.5px] font-semibold text-slate-900 dark:text-slate-100" x-text="sec.name"></div>
                                                <div class="mt-1 flex items-center gap-1.5">
                                                    <iconify-icon icon="solar:user-id-linear" width="13" class="text-slate-400"></iconify-icon>
                                                    <span class="text-[11px]" :style="{ color: sec.adviserColor }" x-text="sec.adviser"></span>
                                                </div>
                                                <span x-show="sec.healthLabel" class="mt-1.5 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9.5px] font-bold" :style="{ background: sec.healthBg, color: sec.healthFg }">
                                                    <span class="h-1.25 w-1.25 flex-none rounded-full" :style="{ background: sec.healthDot }"></span><span x-text="sec.healthLabel"></span>
                                                </span>
                                            </div>
                                            <span class="flex-none rounded-full px-2 py-0.5 text-[9.5px] font-bold tracking-wide" :style="{ background: sec.capBg, color: sec.capFg }" x-text="sec.capBadge"></span>
                                        </div>
                                        <div class="mt-3.5 flex items-center justify-between">
                                            <div>
                                                <div class="text-[10.5px] text-slate-400">Capacity</div>
                                                <div class="mt-0.5 text-[11.5px] font-bold text-slate-900 dark:text-slate-100"><span x-text="sec.count"></span> / <span x-text="sec.cap"></span></div>
                                            </div>
                                            <div class="text-right">
                                                <div class="text-[9.5px] uppercase tracking-wide text-slate-400">Gender</div>
                                                <div x-show="sec.hasRoster" class="mt-0.5 flex justify-end gap-1.25">
                                                    <span class="rounded-full bg-[#eff6ff] px-1.75 py-0.5 text-[9.5px] font-bold text-[#2563eb]"><span x-text="sec.male"></span>M</span>
                                                    <span class="rounded-full bg-[#fdf2f8] px-1.75 py-0.5 text-[9.5px] font-bold text-[#db2777]"><span x-text="sec.female"></span>F</span>
                                                </div>
                                                <div x-show="!sec.hasRoster" class="mt-0.5 text-[11px] font-bold text-slate-400">—</div>
                                            </div>
                                        </div>
                                        <div class="mt-2.5 mb-2.5 h-1.75 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                            <div class="h-1.75 rounded-full" :style="{ width: sec.pct + '%', background: sec.barColor }"></div>
                                        </div>
                                        <div class="flex gap-1.75">
                                            <button @click="onAssignPicked(sec)" :disabled="!sec.canDrop" :class="sec.canDrop ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white cursor-pointer' : 'border-slate-200 bg-white text-slate-300 cursor-not-allowed'" class="flex flex-1 items-center justify-center gap-1.5 rounded-lg border py-2 text-[11.5px] font-semibold dark:bg-slate-800">
                                                <iconify-icon icon="solar:arrow-right-linear" width="14"></iconify-icon><span x-text="sec.dropLabel"></span>
                                            </button>
                                            <button @click="openRoster(sec.id)" title="View class master list" class="flex flex-none items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">
                                                <iconify-icon icon="solar:clipboard-list-linear" width="14"></iconify-icon>Roster
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    <div class="mt-5 flex items-start gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] p-4.5">
                        <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dbeafe]">
                            <iconify-icon icon="solar:link-circle-linear" width="18" class="text-[#0d4c8f]"></iconify-icon>
                        </div>
                        <div>
                            <div class="mb-1 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Downstream effects of sectioning</div>
                            <p class="m-0 max-w-190 text-xs leading-relaxed text-slate-600">Placing a student writes through immediately: the <strong class="text-slate-700">Class Adviser</strong> sees them in the advisory roster for attendance and year-end clearance, <strong class="text-slate-700">Subject Teachers</strong> get them on every subject roster tied to the section, and the <strong class="text-slate-700">Student &amp; Parent Portal</strong> updates to show the official grade, section, and adviser name.</p>
                        </div>
                    </div>
                </div>

                {{-- Cannot Finalize Sectioning modal --}}
                <div x-show="secFinalizeIssues" x-cloak @click="closeFinalizeModal()" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/45 p-3 sm:p-5">
                    <div @click.stop class="w-130 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-center gap-2.5 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <iconify-icon icon="solar:danger-triangle-bold" width="19" class="flex-none text-[#dc2626]"></iconify-icon>
                            <div class="text-[14.5px] font-bold text-slate-900 dark:text-slate-100">Cannot Finalize Sectioning</div>
                        </div>
                        <template x-if="secFinalizeIssues">
                        <div class="flex flex-col gap-3.5 px-5.5 py-4.5">
                            {{-- Unassigned learners come first: publishing a roster that
                                 leaves a child off it is the worse failure. --}}
                            <div x-show="secFinalizeIssues.unassigned_count" class="flex items-center justify-between gap-2.5 rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3 py-2.5">
                                <div>
                                    <div class="text-xs font-bold text-[#991b1b]"><span x-text="secFinalizeIssues.unassigned_count"></span> learner(s) not yet in a section</div>
                                    <div class="mt-0.5 text-[11px] text-[#b91c1c]">Every enrolled learner must be placed before sectioning can be finalized.</div>
                                </div>
                            </div>

                            <div x-show="secFinalizeIssues.undersized.length" class="text-xs text-slate-600">
                                <span x-text="secFinalizeIssues.undersized.length"></span> section(s) do not meet the school's capacity criteria
                                (minimum <span x-text="secMinStudents"></span> learners).
                            </div>
                            <div class="flex flex-col gap-2">
                                <template x-for="iss in secFinalizeIssues.undersized" :key="iss.id">
                                    <div class="flex items-center justify-between gap-2.5 rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3 py-2.5">
                                        <div>
                                            <div class="text-xs font-bold text-[#991b1b]" x-text="iss.name"></div>
                                            <div class="mt-0.5 text-[11px] text-[#b91c1c]" x-text="secFinalizeIssueDetail(iss)"></div>
                                        </div>
                                        <button @click="openMerge(iss.id)" class="flex-none whitespace-nowrap rounded-[7px] border border-slate-200 bg-white px-2.75 py-1.75 text-[11px] font-semibold text-slate-600">Dissolve &amp; Merge</button>
                                    </div>
                                </template>
                            </div>
                            <div x-show="secFinalizeIssues.unassigned_count && !secFinalizeIssues.undersized.length" class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3 text-[11.5px] leading-relaxed text-amber-800">
                                Assign the learner from the unassigned pool to a compatible section, then try finalizing again. Auto-Balance only redistributes learners who are already assigned.
                            </div>
                            <div x-show="secFinalizeIssues.undersized.length" class="flex items-center justify-between gap-2.5 rounded-lg border border-slate-200 px-3.5 py-3">
                                <div class="text-[11.5px] leading-relaxed text-slate-600">Run Auto-Balance to redistribute assigned students evenly across sections in the same grade and strand. It does not place learners who are still unassigned.</div>
                                <button @click="onAutoBalance()" class="flex flex-none items-center gap-1.5 whitespace-nowrap rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white">
                                    <iconify-icon icon="solar:magic-stick-3-linear" width="14"></iconify-icon>Run Auto-Balance
                                </button>
                            </div>
                        </div>
                        </template>
                        <div class="flex justify-end border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <button @click="closeFinalizeModal()" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.25 text-xs font-semibold text-slate-500 dark:bg-slate-900">Cancel &amp; Fix Manually</button>
                        </div>
                    </div>
                </div>

                {{-- Section Transfer review modal. Approving moves the learner
                     straight into the target section — the roster stays
                     finalized the whole time; nothing here unassigns anyone or
                     waits on sectioning being reopened. --}}
                <div x-show="trOpenId" x-cloak @click="closeTransferReview()" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/45 p-3 sm:p-5">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <template x-if="trCurrent">
                        <div>
                            <div class="flex items-center gap-2.5 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                                <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#eff6ff]">
                                    <iconify-icon icon="solar:transfer-horizontal-bold" width="17" class="text-[#2563eb]"></iconify-icon>
                                </div>
                                <div>
                                    <div class="text-[14.5px] font-bold text-slate-900 dark:text-slate-100">Section Transfer Request</div>
                                    <div class="text-[11.5px] text-slate-400" x-text="trCurrent.learner"></div>
                                </div>
                            </div>
                            <div class="flex flex-col gap-3.5 px-5.5 py-4.5">
                                <div class="flex items-center justify-center gap-2.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-3 py-3 dark:border-slate-700 dark:bg-slate-800">
                                    <span class="text-[12.5px] font-semibold text-slate-600 dark:text-slate-300" x-text="trCurrent.from"></span>
                                    <iconify-icon icon="solar:arrow-right-linear" width="16" class="text-slate-400"></iconify-icon>
                                    <span class="text-[12.5px] font-bold text-[#0d4c8f]" x-text="trCurrent.to"></span>
                                    <span class="rounded-full px-1.75 py-0.5 text-[10px] font-bold" :class="trCurrent.to_full ? 'bg-[#fee2e2] text-[#b91c1c]' : 'bg-slate-100 text-slate-600'" x-text="trCurrent.to_capacity_label"></span>
                                </div>
                                <div x-show="trCurrent.to_full" x-cloak class="rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3 py-2.5 text-[11.5px] font-medium text-[#b91c1c]">
                                    <span x-text="trCurrent.to"></span> is at capacity — approving will be refused server-side. Reject with a reason, or raise the section's capacity first.
                                </div>
                                <div>
                                    <div class="mb-1 text-[11px] font-semibold text-slate-500">Reason given by the family</div>
                                    <div class="rounded-lg bg-[#f8fafc] px-3 py-2.5 text-[12.5px] text-slate-700 dark:bg-slate-800 dark:text-slate-300" x-text="trCurrent.reason"></div>
                                </div>
                                <div class="text-[11px] text-slate-400">Filed by <span x-text="trCurrent.requester"></span> (<span x-text="trCurrent.requester_role"></span>) · <span x-text="trCurrent.filed_on"></span></div>
                                <div>
                                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">Note to the family <span class="font-normal text-slate-400">(required if rejecting)</span></label>
                                    <textarea x-model="trNote" rows="2" placeholder="Explain the decision" class="w-full resize-y rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 py-2 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"></textarea>
                                </div>
                            </div>
                            <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5.5 py-3.5 dark:bg-slate-800/40">
                                <button @click="closeTransferReview()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                                <button @click="decideTransfer('reject')" :disabled="trBusy" class="rounded-lg border border-[#fecaca] bg-white px-3.75 py-2.5 text-[12.5px] font-bold text-[#b91c1c] dark:bg-slate-900">Reject</button>
                                <button @click="decideTransfer('approve')" :disabled="trBusy || trCurrent.to_full" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-bold text-white disabled:opacity-50">Approve &amp; Move</button>
                            </div>
                        </div>
                        </template>
                    </div>
                </div>

                {{-- ================= CREATE SECTION =================
                     Fields in the order the spec sets them: Grade Level, Strand,
                     Section Name, Class Adviser, Capacity Limit — then a live
                     preview of what will be created.

                     The school year is not an input. It comes from the active
                     year and is shown in the header, so a section cannot be
                     filed under a year somebody mistyped.

                     Every rule below is re-checked by SectioningController::store();
                     this form is the courtesy, the endpoint is the boundary. --}}
                <div x-show="secNewOpen" x-cloak @click="secNewOpen = false" class="fixed inset-0 z-[200] flex justify-end bg-slate-900/50">
                    <div @click.stop class="flex h-full w-110 max-w-full flex-col bg-white shadow-[-16px_0_48px_-12px_rgba(15,23,42,.35)] dark:bg-slate-900">
                        <div class="flex flex-none items-start justify-between gap-3.5 bg-gradient-to-br from-[#0a3a6e] to-[#0a2540] px-6 py-5">
                            <div>
                                <div class="text-[15px] font-bold text-white">Create Section</div>
                                <div class="mt-0.75 flex items-center gap-2 text-[11.5px] text-[#8fb3d9]">
                                    <span class="rounded-full bg-white/15 px-2 py-0.5 font-semibold text-white">S.Y. <span x-text="secForm.academic_year"></span></span>
                                    <span>Set by the school year in use</span>
                                </div>
                            </div>
                            <button @click="secNewOpen = false" title="Close" class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-white/25 bg-white/10 text-white hover:border-yellow-300 hover:bg-yellow-300/20 hover:text-yellow-300">
                                <iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon>
                            </button>
                        </div>

                        <div class="nsb flex flex-1 flex-col gap-4 overflow-y-auto px-6 py-5.5">

                            {{-- 1 — GRADE LEVEL --}}
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Grade level <span class="text-red-600">*</span></div>
                                <select x-model="secNew.grade_level" :class="secErrors.grade_level ? 'border-red-400' : 'border-slate-200 dark:border-slate-700'" class="w-full rounded-lg border px-3 py-2.5 text-[12.5px] text-slate-700 outline-none dark:bg-slate-800 dark:text-slate-300">
                                    <option value="">— Select a grade level —</option>
                                    <template x-for="g in secForm.grade_levels" :key="g">
                                        <option :value="g" x-text="g + secBandSuffix(g)"></option>
                                    </template>
                                </select>
                                <div x-show="secErrors.grade_level" x-cloak class="mt-1.25 text-[10.5px] font-semibold text-red-600" x-text="secErrors.grade_level"></div>
                            </div>

                            {{-- 2 — STRAND. Senior High only: Elementary and JHS do not
                                 stream, and asking them for a strand would produce sections
                                 no learner in that grade could ever join. --}}
                            <template x-if="secNeedsStrand">
                                <div>
                                    <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Strand <span class="text-red-600">*</span></div>
                                    <select x-model="secNew.strand" :class="secErrors.strand ? 'border-red-400' : 'border-slate-200 dark:border-slate-700'" class="w-full rounded-lg border px-3 py-2.5 text-[12.5px] text-slate-700 outline-none dark:bg-slate-800 dark:text-slate-300">
                                        <option value="">— Select a strand —</option>
                                        <template x-for="s in secForm.strands" :key="s.code">
                                            <option :value="s.code" x-text="s.label"></option>
                                        </template>
                                    </select>
                                    <div x-show="secErrors.strand" x-cloak class="mt-1.25 text-[10.5px] font-semibold text-red-600" x-text="secErrors.strand"></div>
                                    <div x-show="!secErrors.strand" class="mt-1.25 text-[10.5px] text-slate-400">Stored and displayed as the acronym. Only the DepEd register spells it out in full.</div>
                                </div>
                            </template>
                            <template x-if="secNew.grade_level && !secNeedsStrand">
                                <div class="flex items-start gap-2.25 rounded-[10px] bg-[#f8fafc] px-3.5 py-2.5 dark:bg-slate-800/60">
                                    <iconify-icon icon="solar:info-circle-linear" width="14" class="mt-0.5 flex-none text-slate-400"></iconify-icon>
                                    <div class="text-[10.5px] leading-relaxed text-slate-500"><span x-text="secNew.grade_level"></span> does not stream by strand, so none is asked for. Strands apply to Senior High only.</div>
                                </div>
                            </template>

                            {{-- 3 — SECTION NAME --}}
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Section name <span class="text-red-600">*</span></div>
                                <input x-model="secNew.name" :placeholder="secNeedsStrand ? 'e.g. STEM A' : 'e.g. St. Matthew'" :class="secErrors.name ? 'border-red-400' : 'border-slate-200 dark:border-slate-700'" class="w-full rounded-lg border px-3 py-2.5 text-[12.5px] text-slate-700 outline-none dark:bg-slate-800 dark:text-slate-300">
                                <div x-show="secErrors.name" x-cloak class="mt-1.25 text-[10.5px] font-semibold text-red-600" x-text="secErrors.name"></div>
                                <div x-show="!secErrors.name" class="mt-1.25 text-[10.5px] text-slate-400">Must be unique for this school year, grade level<span x-show="secNeedsStrand"> and strand</span>.</div>
                            </div>

                            {{-- 4 — CLASS ADVISER. Optional by design: a school builds its
                                 sections before it has settled who teaches them. --}}
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Class adviser</div>
                                {{-- Teachers recorded as taking this grade come first and say
                                     so. Nobody is filtered out: schools reassign teachers
                                     mid-year and run cohorts where one adviser holds two
                                     levels, so the list makes the appropriate choice obvious
                                     rather than making the unusual one impossible. --}}
                                <div class="relative" @click.outside="secAdviserOpen = false" @keydown.escape.window="secAdviserOpen = false">
                                    <button type="button" @click="toggleSecAdviserDropdown()" :aria-expanded="secAdviserOpen" aria-haspopup="listbox" aria-label="Choose class adviser" class="flex h-10 w-full items-center justify-between rounded-lg border border-slate-200 bg-white px-2.5 text-left text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        <span x-text="secAdviserSelectedLabel"></span>
                                        <iconify-icon icon="solar:alt-arrow-down-linear" width="15" class="text-slate-400"></iconify-icon>
                                    </button>
                                    <div x-show="secAdviserOpen" x-cloak x-transition class="absolute left-0 right-0 top-full z-20 mt-1 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-800">
                                        <div class="border-b border-slate-100 p-2 dark:border-slate-700">
                                            <input x-ref="secAdviserSearch" x-model="secAdviserQuery" @keydown.escape.stop="secAdviserOpen = false" role="searchbox" aria-label="Search class advisers" placeholder="Search a teacher by name..." class="h-9 w-full rounded-md border border-slate-200 px-2.5 text-[12px] text-slate-700 outline-none focus:border-blue-400 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                        </div>
                                        <div role="listbox" aria-label="Class advisers" class="nsb max-h-48 overflow-y-auto p-1">
                                            <button type="button" role="option" :aria-selected="!secNew.adviser_id" @click="selectSecAdviser('')" class="w-full rounded-md px-2.5 py-2 text-left text-[12.5px] text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700">Unassigned</button>
                                            <template x-for="a in secAdviserMatches" :key="a.id">
                                                <button type="button" role="option" :aria-selected="String(secNew.adviser_id) === String(a.id)" @click="selectSecAdviser(String(a.id))" class="w-full rounded-md px-2.5 py-2 text-left text-[12.5px] text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700">
                                                    <span x-text="a.label
                                                        + (a.teaches_label ? '  ·  teaches ' + a.teaches_label : '  ·  grades not recorded')
                                                        + ((secNew.grade_level && !a.suits) ? '  —  outside this grade' : '')"></span>
                                                </button>
                                            </template>
                                            <div x-show="!secAdviserMatches.length && secAdviserQuery.trim()" x-cloak class="px-2.5 py-2 text-[11px] text-slate-400">No teacher matches “<span x-text="secAdviserQuery"></span>”.</div>
                                        </div>
                                    </div>
                                </div>
                                <div x-show="secNew.grade_level && secAdviserOffGradeCount" x-cloak class="mt-1.25 text-[10.5px] text-slate-400">
                                    <span x-text="secAdviserOffGradeCount"></span> teacher(s) below the line are not recorded for <span x-text="secNew.grade_level"></span>. They can still be assigned.
                                </div>
                                <div class="mt-1.25 text-[10.5px] text-slate-400">Optional. Can be assigned later. Teaching grades are set on the account in the Admin portal.</div>
                            </div>

                            {{-- 5 — CAPACITY LIMIT --}}
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Capacity limit <span class="text-red-600">*</span></div>
                                <input x-model="secNew.capacity" type="number" inputmode="numeric" :min="secForm.capacity_min" :max="secForm.capacity_max" :class="secErrors.capacity ? 'border-red-400' : 'border-slate-200 dark:border-slate-700'" class="w-full rounded-lg border px-3 py-2.5 text-[12.5px] text-slate-700 outline-none dark:bg-slate-800 dark:text-slate-300">
                                <div x-show="secErrors.capacity" x-cloak class="mt-1.25 text-[10.5px] font-semibold text-red-600" x-text="secErrors.capacity"></div>
                                <div x-show="!secErrors.capacity" class="mt-1.25 text-[10.5px] text-slate-400">MMSC class size: <span x-text="secForm.capacity_min"></span>–<span x-text="secForm.capacity_max"></span> learners. Assignment is refused once the roster reaches the limit, and sectioning cannot be finalized until the section holds at least <span x-text="secForm.min_students"></span>.</div>
                            </div>

                            {{-- 6 — LIVE PREVIEW --}}
                            <div class="rounded-[10px] border border-[#dbeafe] bg-[#eff6ff] px-4 py-3.5">
                                <div class="text-[10px] font-bold uppercase tracking-wide text-[#0d4c8f]">Preview</div>
                                <div class="mt-1 text-[15px] font-bold text-slate-900" x-text="secPreviewName"></div>
                                <div class="mt-0.5 text-[11px] text-[#1e3a5f]" x-text="secPreviewMeta"></div>
                            </div>

                            <div x-show="secErrors.form" x-cloak class="rounded-[10px] bg-[#fef2f2] px-4 py-3 text-[11.5px] leading-relaxed text-[#b91c1c]" x-text="secErrors.form"></div>
                        </div>

                        <div class="flex flex-none justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-6 py-4 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="secNewOpen = false" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button
                                @click="submitNewSection()"
                                :disabled="!secNewValid || secBusy"
                                :class="secNewValid && !secBusy ? 'bg-[#0d4c8f]' : 'bg-slate-300 cursor-not-allowed'"
                                class="rounded-lg border-none px-4.5 py-2.5 text-[12.5px] font-bold text-white">Create Section</button>
                        </div>
                    </div>
                </div>

                {{-- Class master list picker --}}
                <div x-show="rosterPickerOpen" x-cloak @click="rosterPickerOpen = false" class="fixed inset-0 z-[216] flex items-center justify-center bg-slate-900/50 p-3 sm:p-6">
                    <div @click.stop x-data="{ q: '' }" class="flex max-h-[80vh] w-105 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-[0_24px_60px_-12px_rgba(0,0,0,.35)] dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="text-sm font-bold text-slate-900 dark:text-slate-100">View class master list</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">Choose which section to open</div>
                                </div>
                                <button @click="rosterPickerOpen = false" title="Close" class="flex h-7 w-7 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-800">
                                    <iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon>
                                </button>
                            </div>
                            <div class="relative mt-3">
                                <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                <input x-model="q" placeholder="Search section, grade, or adviser" class="box-border w-full rounded-lg border border-slate-200 bg-[#f8fafc] py-2.25 pl-8 pr-3 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </div>
                        </div>
                        <div class="nsb overflow-y-auto p-2">
                            <template x-for="sec in sectionsData.filter(s => !q.trim() || (s.name + ' ' + s.adviser).toLowerCase().includes(q.trim().toLowerCase()))" :key="sec.id">
                                <button @click="openRoster(sec.id)" class="flex w-full items-center justify-between gap-2.5 rounded-lg border-none bg-white px-3 py-2.5 text-left hover:bg-[#f8fafc] dark:bg-slate-900">
                                    <div>
                                        <div class="flex items-center gap-1.75">
                                            <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="sec.name"></span>
                                            <span class="rounded-full px-1.5 py-0.25 text-[9px] font-bold uppercase" :class="sec.finalized ? 'bg-[#dcfce7] text-[#15803d]' : 'bg-[#fef3c7] text-[#a16207]'" x-text="sec.status_label"></span>
                                        </div>
                                        <div class="mt-0.25 text-[11px] text-slate-400">Adviser: <span x-text="sec.adviser"></span></div>
                                    </div>
                                    <span class="flex-none text-[11px] font-semibold text-slate-500"><span x-text="sec.count"></span> learners</span>
                                </button>
                            </template>
                            <div x-show="!sectionsData.length" class="px-3 py-8 text-center text-[11.5px] text-slate-400">No sections yet for this school year.</div>
                        </div>
                    </div>
                </div>
                {{-- Class master list drawer — the one implementation, opened from
                    both Sectioning and Student Records. --}}
                <div x-show="rosterOpen" x-cloak @click="closeRoster()" class="fixed inset-0 z-[215] flex justify-end bg-slate-900/55">
                    <div @click.stop class="flex h-full w-260 max-w-full flex-col bg-[#f8fafc] shadow-[-16px_0_48px_-12px_rgba(15,23,42,.35)] dark:bg-slate-900">
                        <template x-if="rosterData">
                            <div class="flex h-full min-h-0 flex-col">
                                {{-- Header Section --}}
                                <div class="flex-none bg-gradient-to-br from-[#0a3a6e] to-[#0a2540] px-6.5 py-5">
                                    <div class="flex items-start justify-between gap-3.5">
                                        <div class="min-w-0">
                                            <div class="text-[11px] font-bold uppercase tracking-[.1em] text-[#8fb3d9]">Class Master List</div>
                                            <div class="mt-1.5 flex flex-wrap items-center gap-2.5">
                                                <span class="text-[19px] font-bold text-white" x-text="rosterData.name"></span>
                                                <span
                                                    class="rounded-full px-2.5 py-0.75 text-[10px] font-bold uppercase tracking-wide"
                                                    :class="rosterData.finalized ? 'bg-[#dcfce7] text-[#15803d]' : 'bg-[#fef3c7] text-[#a16207]'"
                                                    x-text="rosterData.status_label"
                                                ></span>
                                            </div>
                                            <div class="mt-2 flex flex-wrap items-center gap-3">
                                                <span class="text-[12.5px] text-[#c7d4e3]">Adviser: <span x-text="rosterData.adviser"></span></span>
                                                <span class="h-1 w-1 rounded-full bg-white/30"></span>
                                                <span class="text-[12.5px] text-[#c7d4e3]" x-text="rosterData.program"></span>
                                                <span class="rounded-full bg-[#dcfce7] px-2.25 py-0.5 text-[10px] font-bold text-[#15803d]">
                                                    <span x-text="rosterData.counts.enrolled"></span> / <span x-text="rosterData.capacity"></span>
                                                </span>
                                            </div>
                                        </div>
                                        <button @click="closeRoster()" title="Close roster" class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-white/25 bg-white/10 text-white hover:border-yellow-300 hover:bg-yellow-300/20 hover:text-yellow-300">
                                            <iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon>
                                        </button>
                                    </div>
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        <button @click="rosterExport('master-list')" class="flex items-center gap-1.75 rounded-lg border-none bg-[#f29c35] px-3.5 py-2 text-xs font-semibold text-[#eaeaea]">
                                            <iconify-icon icon="solar:file-download-bold" width="14"></iconify-icon>Class Master List (Excel)
                                        </button>
                                        <button @click="rosterExport('sf1')" class="flex items-center gap-1.75 rounded-lg border border-white/28 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white">
                                            <iconify-icon icon="solar:file-download-linear" width="14"></iconify-icon>Download DepEd SF1 (Excel)
                                        </button>
                                        <button
                                            @click="openEditSection(rosterData)"
                                            :disabled="rosterData.finalized"
                                            :title="rosterData.finalized ? 'Finalized — reopen sectioning to edit' : 'Edit section name, capacity and adviser'"
                                            class="flex items-center gap-1.75 rounded-lg border border-white/28 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white disabled:opacity-45"
                                        >
                                            <iconify-icon icon="solar:pen-2-linear" width="14"></iconify-icon>Edit Section
                                        </button>
                                        <button
                                            x-show="rosterData.finalized"
                                            @click="openReopen()"
                                            class="flex items-center gap-1.75 rounded-lg border border-yellow-300/50 bg-yellow-300/15 px-3.5 py-2 text-xs font-semibold text-yellow-200"
                                        >
                                            <iconify-icon icon="solar:lock-unlocked-linear" width="14"></iconify-icon>Reopen Sectioning
                                        </button>
                                    </div>
                                    <div x-show="rosterData.finalized" class="mt-2.5 text-[11px] text-[#8fb3d9]">
                                        Finalized <span x-text="rosterData.finalized_at"></span>
                                        <template x-if="rosterData.finalized_by"><span> by <span x-text="rosterData.finalized_by"></span></span></template>
                                        &middot; visible to the Teacher, Student and Parent portals.
                                    </div>
                                </div>

                                {{-- Draft Notice --}}
                                <div x-show="!rosterData.finalized" class="flex flex-none items-start gap-2.5 border-b border-[#fde68a] bg-[#fffbeb] px-6.5 py-3">
                                    <iconify-icon icon="solar:info-circle-bold" width="16" class="mt-0.25 flex-none text-[#d97706]"></iconify-icon>
                                    <div class="text-[11.5px] leading-relaxed text-[#92400e]">
                                        <strong>Draft sectioning</strong> — this roster is not yet finalized. Student placements may still change,
                                        and the section is not yet visible to teachers or the Student / Parent portals.
                                    </div>
                                </div>

                                {{-- Stats Grid --}}
                                <div class="grid flex-none grid-cols-2 gap-3.5 border-b border-slate-200 bg-white px-6.5 py-4 dark:border-slate-800 dark:bg-slate-950 sm:grid-cols-4">
                                    <div>
                                        <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Enrolled</div>
                                        <div class="mt-0.75 text-xl font-bold leading-none text-[#0f172a] dark:text-slate-100" x-text="rosterData.counts.enrolled"></div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Male</div>
                                        <div class="mt-0.75 text-xl font-bold leading-none text-[#2563eb]" x-text="rosterData.counts.male"></div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Female</div>
                                        <div class="mt-0.75 text-xl font-bold leading-none text-[#db2777]" x-text="rosterData.counts.female"></div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Capacity left</div>
                                        <div class="mt-0.75 text-xl font-bold leading-none text-[#16a34a]" x-text="rosterData.counts.capacity_left"></div>
                                    </div>
                                </div>

                                {{-- Search & DepEd Info --}}
                                <div class="flex flex-none flex-wrap items-center gap-2.5 border-b border-slate-200 bg-white px-6.5 py-3 dark:border-slate-800 dark:bg-slate-950">
                                    <div class="relative h-9 min-w-45 flex-1">
                                        <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                        <input x-model="rosterQuery" placeholder="Search name, student no. or LRN in this section" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] pl-8 pr-3 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    </div>
                                    <div class="w-full text-[11px] leading-relaxed text-slate-400">DepEd order lists males alphabetically first, then females — the sequence required on SF1 and official class rosters, and the one this list and the export both use.</div>
                                </div>

                                {{-- Fixed Table Sections that will balh blah her is houn --}}
                                <div class="nsb min-h-0 flex-1 overflow-auto">
                                    <table class="w-full min-w-165 border-collapse bg-white text-[12.5px] dark:bg-slate-900">
                                        <thead class="sticky top-0 z-[2] border-b border-slate-200 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                            <tr>
                                                <th class="w-11 px-6.5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">#</th>
                                                <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                                <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Sex</th>
                                                <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Enrollment status</th>
                                                <th class="px-6.5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Placement</th>
                                            </tr>
                                        </thead>

                                        <template x-for="group in [
                                            { key: 'male', label: 'Male', icon: 'solar:men-bold', fg: '#2563eb', bg: '#eff6ff', rows: rosterRowsFiltered.male },
                                            { key: 'female', label: 'Female', icon: 'solar:women-bold', fg: '#db2777', bg: '#fdf2f8', rows: rosterRowsFiltered.female }
                                        ]" :key="group.key">
                                            <tbody class="border-b border-slate-200 dark:border-slate-800">
                                                {{-- Group Header Row --}}
                                                <tr :style="{ background: group.bg }">
                                                    <td colspan="5" class="px-6.5 py-2">
                                                        <div class="flex items-center gap-2.25">
                                                            <iconify-icon :icon="group.icon" width="14" :style="{ color: group.fg }"></iconify-icon>
                                                            <span class="text-[10.5px] font-bold uppercase tracking-wide" :style="{ color: group.fg }" x-text="group.label"></span>
                                                            <span class="text-[11px] text-slate-400" x-text="group.rows.length"></span>
                                                        </div>
                                                    </td>
                                                </tr>

                                                {{-- Student Item Rows --}}
                                                <template x-for="r in group.rows" :key="r.id">
                                                    <tr class="border-b border-slate-100 last:border-none dark:border-slate-800">
                                                        <td class="px-6.5 py-3 font-semibold text-slate-300" x-text="r.no"></td>
                                                        <td class="px-3 py-3">
                                                            <div @click="openRecord(r.id)" class="w-fit cursor-pointer font-medium uppercase tracking-wide text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300" x-text="r.name"></div>
                                                            <div class="text-[11px] text-slate-400">
                                                                <span x-text="r.student_no"></span>
                                                                <template x-if="r.lrn">
                                                                    <span> &middot; LRN <span x-text="r.lrn"></span></span>
                                                                </template>
                                                            </div>
                                                        </td>
                                                        <td class="px-3 py-3">
                                                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold" :style="{ background: group.bg, color: group.fg }" x-text="r.sex"></span>
                                                        </td>
                                                        <td class="px-3 py-3">
                                                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.75 text-[10px] font-semibold" :style="{ background: r.enrollment_bg, color: r.enrollment_fg }">
                                                                <span class="h-1.75 w-1.75 flex-none rounded-full" :style="{ background: r.enrollment_fg }"></span>
                                                                <span x-text="r.enrollment_status"></span>
                                                            </span>
                                                            <div class="mt-0.5 text-[10.5px]" :style="{ color: r.student_status_fg }" x-text="r.student_status"></div>
                                                        </td>
                                                        <td class="px-6.5 py-3">
                                                            <div class="flex justify-end gap-1.5">
                                                                <button
                                                                    x-show="rosterData.finalized"
                                                                    title="Finalized — moving a learner needs sectioning reopened, or a Section Transfer request"
                                                                    class="flex h-7 items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-slate-200 px-2.5 text-[11px] font-semibold text-slate-300 dark:border-slate-700"
                                                                    disabled
                                                                >
                                                                    <iconify-icon icon="solar:lock-keyhole-minimalistic-linear" width="13"></iconify-icon>Locked
                                                                </button>
                                                                <button
                                                                    x-show="!rosterData.finalized"
                                                                    @click="unassignStudent(r.id).then(() => openRoster(rosterData.id))"
                                                                    title="Return this learner to the unassigned pool"
                                                                    class="flex h-7 items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-slate-200 px-2.5 text-[11px] font-semibold text-[#0d4c8f] dark:border-slate-700"
                                                                >
                                                                    <iconify-icon icon="solar:undo-left-round-linear" width="13"></iconify-icon>Unassign
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </template>

                                                {{-- Empty Group Row --}}
                                                <tr x-show="!group.rows.length">
                                                    <td colspan="5" class="px-6.5 py-4 text-center text-[11.5px] text-slate-400">No learners in this group.</td>
                                                </tr>
                                            </tbody>
                                        </template>
                                    </table>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Edit Section --}}
                <div x-show="secEditOf" x-cloak @click="closeEditSection()" class="fixed inset-0 z-[230] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dbeafe]"><iconify-icon icon="solar:pen-2-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Edit Section</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="secEditOf ? secEditOf.name : ''"></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Section Name</label>
                                <input x-model="secEditName" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Capacity</label>
                                <input x-model="secEditCap" type="number" :min="secEditCapMin" :max="secEditCapMax" class="h-9 w-full rounded-lg border bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-800 outline-none dark:bg-slate-800 dark:text-slate-100" :class="(secEditCapTooLow || secEditCapOutOfBounds) ? 'border-[#fca5a5]' : 'border-slate-200 dark:border-slate-700'">
                                <div x-show="secEditCapTooLow" class="mt-1 text-[11px] font-medium text-[#dc2626]">
                                    Capacity cannot be lower than the number of students currently assigned to this section.
                                </div>
                                <div x-show="!secEditCapTooLow && secEditCapOutOfBounds" class="mt-1 text-[11px] font-medium text-[#dc2626]"
                                     x-text="Number(secEditCap) > secEditCapMax
                                        ? 'MMSC class size is ' + secEditCapMin + '–' + secEditCapMax + ' learners — the capacity limit cannot exceed ' + secEditCapMax + '.'
                                        : 'The capacity limit must be at least ' + secEditCapMin + ' — a section sized below that could never be finalized.'"></div>
                                <div x-show="!secEditCapTooLow && !secEditCapOutOfBounds" class="mt-1 text-[10.5px] text-slate-400">
                                    <span x-text="secEditAssigned"></span> assigned. MMSC class size is <span x-text="secEditCapMin"></span>–<span x-text="secEditCapMax"></span>, and sectioning cannot be finalized until this section holds at least <span x-text="secEditCapMin"></span>.
                                </div>
                            </div>
                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Class Adviser</label>
                                <select x-model="secEditAdviser" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    <option value="">Unassigned</option>
                                    <template x-for="a in adviserOptions" :key="a.id"><option :value="String(a.id)" x-text="a.label"></option></template>
                                </select>
                                <div class="mt-1 text-[10.5px] text-slate-400">Changing the adviser is written to the audit trail with the previous and new name.</div>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-[11px] leading-relaxed text-slate-500 dark:border-slate-700 dark:bg-slate-800">
                                Grade level is not editable here — it decides which learners this section can hold, so changing it would
                                silently invalidate placements already made. Dissolve and rebuild the section instead.
                            </div>

                            {{-- Delete. Kept behind its own confirmation, and the confirmation
                                 says what happens to the learners rather than asking "are you
                                 sure?" about a consequence the Registrar has to guess at. --}}
                            <div x-show="secEditConfirmDelete" x-cloak class="rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3 py-3 dark:border-[#7f1d1d] dark:bg-[#450a0a]/40">
                                <div class="flex items-start gap-2">
                                    <iconify-icon icon="solar:trash-bin-trash-bold" width="16" class="mt-0.5 flex-none text-[#b91c1c]"></iconify-icon>
                                    <div class="text-[11.5px] leading-relaxed text-[#7f1d1d] dark:text-[#fca5a5]">
                                        Delete <strong x-text="secEditOf ? secEditOf.name : ''"></strong>?
                                        <template x-if="secEditAssigned === 1">
                                            <span>Its learner is <strong>not</strong> deleted — they return to the unassigned pool to be placed again.</span>
                                        </template>
                                        <template x-if="secEditAssigned > 1">
                                            <span>Its <strong x-text="secEditAssigned"></strong> learners are <strong>not</strong> deleted — they return to the unassigned pool to be placed again.</span>
                                        </template>
                                        <template x-if="secEditAssigned === 0">
                                            <span>The section is empty, so nobody is affected.</span>
                                        </template>
                                        This is written to the audit trail and cannot be undone.
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <template x-if="!secEditConfirmDelete">
                                <button @click="secEditConfirmDelete = true" class="rounded-lg border border-[#fecaca] bg-white px-3.25 py-2.5 text-[12.5px] font-semibold text-[#b91c1c] dark:bg-slate-900">Delete Section</button>
                            </template>
                            <template x-if="secEditConfirmDelete">
                                <button @click="secEditConfirmDelete = false" class="rounded-lg border border-slate-200 bg-white px-3.25 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Keep Section</button>
                            </template>
                            <div class="flex gap-2.25">
                                <button @click="closeEditSection()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                                <template x-if="!secEditConfirmDelete">
                                    <button @click="doEditSection()" :disabled="secEditCapTooLow || secEditCapOutOfBounds || !secEditName.trim() || secBusy" :class="(secEditCapTooLow || secEditCapOutOfBounds || !secEditName.trim()) ? 'opacity-50' : 'opacity-100'" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Save Changes</button>
                                </template>
                                <template x-if="secEditConfirmDelete">
                                    <button @click="deleteSection()" :disabled="secEditDeleting || secBusy" :class="(secEditDeleting || secBusy) ? 'opacity-50' : 'opacity-100'" class="rounded-lg border-none bg-[#b91c1c] px-4 py-2.5 text-[12.5px] font-semibold text-white" x-text="secEditDeleting ? 'Deleting…' : 'Delete Section'"></button>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Dissolve & Merge --}}
                <div x-show="secMergeOf" x-cloak @click="closeMerge()" class="fixed inset-0 z-[235] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fef3c7]"><iconify-icon icon="solar:posts-carousel-horizontal-bold" width="18" class="text-[#a16207]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Dissolve &amp; Merge</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="secMergeOf ? secMergeOf.name : ''"></div>
                            </div>
                        </div>
                        <template x-if="secMergeOf">
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <p class="m-0 text-[12.5px] leading-relaxed text-slate-600 dark:text-slate-400">
                                <strong x-text="secMergeOf.counts.enrolled"></strong> learner(s) will move into the section you choose, and
                                <strong x-text="secMergeOf.name"></strong> will be dissolved. Nobody is returned to the unassigned pool.
                            </p>
                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Merge into</label>
                                <select x-model="secMergeInto" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    <option value="">Choose a section…</option>
                                    <template x-for="t in secMergeTargets" :key="t.id">
                                        <option :value="String(t.id)" :disabled="!t.fits" x-text="t.name + ' — ' + t.room + ' place(s) free' + (t.fits ? '' : ' (not enough room)')"></option>
                                    </template>
                                </select>
                                <div x-show="!secMergeTargets.length" class="mt-1.5 text-[11.5px] text-[#b91c1c]">
                                    No other draft section of the same grade and strand exists to merge into. Dissolve it instead, and the learners return to the unassigned pool.
                                </div>
                            </div>
                        </div>
                        </template>
                        <div class="flex justify-between gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="onDissolveOnly(secMergeOf.id); closeMerge()" class="rounded-lg border border-[#fecaca] bg-white px-3.5 py-2.5 text-[12.5px] font-semibold text-[#b91c1c] dark:bg-slate-900">Dissolve only</button>
                            <div class="flex gap-2.25">
                                <button @click="closeMerge()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                                <button @click="doMerge()" :disabled="!secMergeInto || secBusy" :class="secMergeInto ? 'opacity-100' : 'opacity-50'" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Merge &amp; Dissolve</button>
                            </div>
                        </div>
                    </div>
                </div> 

                {{-- Reopen finalized sectioning --}}
                <div x-show="secReopenOpen" x-cloak @click="secReopenOpen = false" class="fixed inset-0 z-[236] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800"> 
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fef2f2]"><iconify-icon icon="solar:lock-unlocked-bold" width="18" class="text-[#b91c1c]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Reopen Sectioning?</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">This is not an undo — the roster has already gone out.</div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <p class="m-0 text-[12.5px] leading-relaxed text-slate-600 dark:text-slate-400">
                                These sections have been finalized and published to the Teacher, Student and Parent portals.
                                Reopening withdraws them from those portals and allows official student placements to change again.
                            </p>
                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Reason <span class="text-[#dc2626]">*</span></label>
                                <textarea x-model="secReopenReason" rows="2" placeholder="e.g. Grade 9 — St. Clare was published with two learners in the wrong section" class="box-border w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            </div>
                            <div class="text-[11px] leading-relaxed text-slate-400">Recorded in the audit trail with your name, the time and this reason.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="secReopenOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="doReopen()" :disabled="!secReopenReason.trim() || secBusy" :class="secReopenReason.trim() ? 'opacity-100' : 'opacity-50'" class="rounded-lg border-none bg-[#b91c1c] px-4 py-2.5 text-[12.5px] font-bold text-white">Reopen Sectioning</button>
                        </div>
                    </div>
                </div>

                {{-- Confirm finalize --}}
                <div x-show="secConfirmFinalize" x-cloak @click="secConfirmFinalize = false" class="fixed inset-0 z-[236] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dcfce7]"><iconify-icon icon="solar:shield-check-bold" width="18" class="text-[#16a34a]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Finalize Sectioning</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">All capacity warnings are resolved.</div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <div class="flex items-center justify-center gap-3 rounded-lg border border-slate-200 bg-[#f8fafc] px-3 py-3.5 dark:border-slate-700 dark:bg-slate-800">
                                <span class="rounded-full bg-[#fef3c7] px-2.5 py-1 text-[10.5px] font-bold text-[#a16207]">DRAFT</span>
                                <iconify-icon icon="solar:arrow-right-linear" width="16" class="text-slate-400"></iconify-icon>
                                <span class="rounded-full bg-[#dcfce7] px-2.5 py-1 text-[10.5px] font-bold text-[#15803d]">FINALIZED</span>
                            </div>
                            <p class="m-0 text-[12.5px] leading-relaxed text-slate-600 dark:text-slate-400">
                                Section assignments become official and are published to the <strong>Teacher</strong>, <strong>Student</strong>
                                and <strong>Parent</strong> portals. Changing a placement afterwards means reopening sectioning, on the record.
                            </p>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="secConfirmFinalize = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="doFinalizeSectioning()" :disabled="secBusy" class="rounded-lg border-none bg-[#16a34a] px-4 py-2.5 text-[12.5px] font-bold text-white">Finalize Sectioning</button>
                        </div>
                    </div>
                </div>

                {{-- Student record drawer — opened from Student Records and the class master list --}}
                <div x-show="recOpen" x-cloak @click="closeRecord()" class="fixed inset-0 z-[220] flex justify-end bg-slate-900/55">
                    <div @click.stop class="flex h-full w-280 max-w-full flex-col bg-[#f8fafc] shadow-[-16px_0_48px_-12px_rgba(15,23,42,.35)] dark:bg-slate-900">
                        <template x-if="recData">
                        <div class="flex h-full min-h-0 flex-col">
                        <div class="flex-none bg-gradient-to-br from-[#0a3a6e] to-[#0a2540] px-7 py-4">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex min-w-0 items-start gap-3.5">
                                    <div class="flex h-16 w-14 flex-none items-center justify-center rounded-[10px] border border-white/22 bg-white/12 text-lg font-bold uppercase tracking-wide text-white">
                                        <span x-text="recInitials"></span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-2xl font-bold capitalize leading-snug tracking-[0.025em] text-white"
                                             x-text="String(recData.header.name || '').toLocaleLowerCase()"></div>
                                        <div class="mt-1.5 flex flex-wrap items-center gap-x-6 gap-y-1.5">
                                            <div class="inline-flex items-center gap-2">
                                                <span class="text-[10px] font-semibold uppercase tracking-wide text-[#8fb3d9]">Student No.</span>
                                                <span class="text-[12px] font-semibold tabular-nums text-white" x-text="recData.header.student_no"></span>
                                                <button type="button" @click="copyRecordValue(recData.header.student_no)" title="Copy Student No."
                                                        class="rounded p-1 text-[#8fb3d9] hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                                    <iconify-icon icon="solar:copy-linear" width="13"></iconify-icon>
                                                </button>
                                            </div>
                                            <div x-show="recData.header.lrn" class="inline-flex items-center gap-2">
                                                <span class="text-[10px] font-semibold uppercase tracking-wide text-[#8fb3d9]">LRN</span>
                                                <span class="text-[12px] font-semibold tabular-nums text-white" x-text="recData.header.lrn"></span>
                                                <button type="button" @click="copyRecordValue(recData.header.lrn)" title="Copy LRN"
                                                        class="rounded p-1 text-[#8fb3d9] hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                                    <iconify-icon icon="solar:copy-linear" width="13"></iconify-icon>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="mt-1 text-[12.5px] text-[#c7d4e3]">
                                            <span x-text="recData.header.sex || 'Sex not recorded'"></span>
                                            <template x-if="recData.header.birth_date">
                                                <span> &middot; <span x-text="recData.header.birth_date"></span> &middot; Age <span x-text="recData.header.age"></span></span>
                                            </template>
                                            <template x-if="recData.header.program">
                                                <span> &middot; <span x-text="recData.header.program"></span></span>
                                            </template>
                                            <template x-if="recData.header.source_label">
                                                <span> &middot; Source: <span x-text="recData.header.source_label"></span></span>
                                            </template>
                                        </div>
                                        <div class="mt-2">
                                            <div class="flex flex-wrap gap-1.75">
                                                <span class="rounded-full px-2.5 py-0.75 text-[10.5px] font-bold" :style="{ background: recData.header.student_status_bg, color: recData.header.student_status_fg }" x-text="recData.header.student_status"></span>
                                                <span class="rounded-full px-2.5 py-0.75 text-[10.5px] font-bold" :style="{ background: recData.header.enrollment_bg, color: recData.header.enrollment_fg }" x-text="recData.header.enrollment_status"></span>
                                                <template x-if="recData.header.enrollment_type">
                                                    <span class="rounded-full px-2.5 py-0.75 text-[10.5px] font-bold" :style="{ background: recData.header.enrollment_type_bg, color: recData.header.enrollment_type_fg }" x-text="recData.header.enrollment_type"></span>
                                                </template>
                                                <template x-if="recData.header.eosy_status">
                                                    <span class="rounded-full px-2.5 py-0.75 text-[10.5px] font-bold" :style="{ background: recData.header.eosy_bg, color: recData.header.eosy_fg }" x-text="recData.header.eosy_status"></span>
                                                </template>
                                                <template x-if="recData.header.post_school_status">
                                                    <span class="rounded-full bg-[#f1f5f9] px-2.5 py-0.75 text-[10.5px] font-bold text-[#475569]" x-text="recData.header.post_school_status"></span>
                                                </template>
                                                <span class="inline-flex items-center gap-1.25 rounded-full px-2.5 py-0.75 text-[10.5px] font-bold"
                                                      :class="recData.header.sf10_key === 'not_on_file' ? 'bg-[#fee2e2] text-[#b91c1c]' : 'bg-white/12 text-white'"
                                                      :style="recData.header.sf10_key === 'not_on_file' ? '' : { color: recData.header.sf10_fg }">
                                                    <iconify-icon x-show="recData.header.sf10_key === 'not_on_file'" icon="solar:danger-triangle-bold" width="12"></iconify-icon>
                                                    <span x-text="recData.header.sf10"></span>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex flex-none items-start gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <template x-if="recData.header.section_id">
                                            <button @click="openRoster(recData.header.section_id)"
                                                    class="flex h-9 items-center gap-1.75 whitespace-nowrap rounded-lg border border-white/28 bg-white/10 px-3.75 text-[12.5px] font-semibold text-white hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                                <iconify-icon icon="solar:clipboard-list-linear" width="15"></iconify-icon>Master List
                                            </button>
                                        </template>
                                        <button @click="openEditInfo()"
                                                class="flex h-9 items-center gap-1.75 whitespace-nowrap rounded-lg border border-white bg-white px-3.75 text-[12.5px] font-semibold text-[#0a3a6e] hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                            <iconify-icon icon="solar:pen-2-bold" width="15"></iconify-icon>Edit Info
                                        </button>
                                        <div x-show="recData.withdrawal.can_file" class="relative">
                                            <button type="button" @click="recMoreOpen = !recMoreOpen" aria-label="More actions"
                                                    class="flex h-9 w-9 items-center justify-center rounded-lg border border-white/28 bg-white/10 text-white hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                                <iconify-icon icon="solar:menu-dots-bold" width="17"></iconify-icon>
                                            </button>
                                            <div x-show="recMoreOpen" x-cloak @click.outside="recMoreOpen = false"
                                                 class="absolute right-0 top-full z-10 mt-1 min-w-48 rounded-lg border border-slate-200 bg-white p-1 shadow-lg dark:border-slate-800 dark:bg-slate-900">
                                                <button @click="recMoreOpen = false; openWithdrawal()"
                                                        class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-[12px] font-semibold text-red-600 hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-400 dark:text-red-400 dark:hover:bg-slate-800">
                                                    <iconify-icon icon="solar:forbidden-circle-linear" width="15"></iconify-icon>Initiate Withdrawal
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <button @click="closeRecord()" title="Close record"
                                            class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border border-white/25 bg-white/12 text-white hover:bg-white/20 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                                        <iconify-icon icon="solar:close-circle-linear" width="16"></iconify-icon>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="grid flex-none grid-cols-2 divide-x divide-slate-100 border-b border-slate-200 bg-white sm:grid-cols-4 dark:divide-slate-800 dark:border-slate-800 dark:bg-slate-900">
                            <div class="border-b border-slate-100 px-4 py-2.5 sm:border-b-0 dark:border-slate-800">
                                <div class="text-[9px] font-semibold uppercase tracking-widest text-slate-400">Grade &amp; Section</div>
                                <div class="mt-1 flex items-center gap-1.5 truncate text-[12px] font-semibold text-slate-800 dark:text-slate-200">
                                    <span class="h-1.5 w-1.5 flex-none rounded-full" :class="recData.header.section_id ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                                    <span class="truncate" x-text="recData.header.section || recData.header.grade_level"></span>
                                </div>
                            </div>
                            <div class="border-b border-slate-100 px-4 py-2.5 sm:border-b-0 dark:border-slate-800">
                                <div class="text-[9px] font-semibold uppercase tracking-widest text-slate-400">Adviser</div>
                                <div class="mt-1 flex items-center gap-1.5 truncate text-[12px] font-semibold text-slate-800 dark:text-slate-200">
                                    <span class="h-1.5 w-1.5 flex-none rounded-full" :class="recData.header.adviser ? 'bg-emerald-500' : 'bg-slate-300'"></span>
                                    <span class="truncate" :class="recData.header.adviser ? '' : 'text-slate-500 dark:text-slate-400'" x-text="recData.header.adviser || 'No adviser'"></span>
                                </div>
                            </div>
                            <div class="border-b border-slate-100 px-4 py-2.5 sm:border-b-0 dark:border-slate-800">
                                <div class="text-[9px] font-semibold uppercase tracking-widest text-slate-400">Clearance</div>
                                <div class="mt-1 flex items-center gap-1.5 truncate text-[12px] font-semibold text-slate-800 dark:text-slate-200">
                                    <span class="h-1.5 w-1.5 flex-none rounded-full"
                                          :class="recData.clearance.filter(item => item.status === 'cleared').length === recData.clearance.length ? 'bg-emerald-500' : (recData.clearance.some(item => item.status === 'uncleared') ? 'bg-red-500' : 'bg-amber-500')"></span>
                                    <span x-text="recData.clearance.filter(item => item.status === 'cleared').length + ' / ' + recData.clearance.length + ' offices cleared'"></span>
                                </div>
                            </div>
                            <div class="px-4 py-2.5">
                                <div class="text-[9px] font-semibold uppercase tracking-widest text-slate-400">SF10</div>
                                <div class="mt-1 flex items-center gap-1.5 truncate text-[12px] font-semibold text-slate-800 dark:text-slate-200">
                                    <span class="h-1.5 w-1.5 flex-none rounded-full"
                                          :class="recData.sf10.status === 'on_file' ? 'bg-emerald-500' : (recData.sf10.status === 'requested' ? 'bg-amber-500' : 'bg-red-500')"></span>
                                    <span class="truncate" x-text="recData.sf10.label"></span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-none gap-1.5 border-b border-slate-200 bg-white px-7 dark:border-slate-800 dark:bg-slate-950">
                            @foreach (['Basic Information', 'Documents & Compliance', 'Academic History', 'Clearance & Audit'] as $ti => $tl)
                                <button @click="recTab = {{ $ti + 1 }}" :class="recTab === {{ $ti + 1 }} ? 'text-[#0d4c8f] border-[#0d4c8f]' : 'text-slate-400 border-transparent'"
                                        class="mx-2 inline-flex items-center gap-1.5 border-b-[3px] rounded-b-sm bg-transparent px-1 py-3 text-[11.5px] font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0d4c8f]">
                                    {{ $tl }}
                                    @if ($ti === 1)
                                        <span x-show="recDocsAlert" class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                    @elseif ($ti === 3)
                                        <span x-show="recClearanceAlert" class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                    @endif
                                </button>
                            @endforeach
                        </div>

                        <div class="nsb min-h-0 flex-1 overflow-y-auto px-7 pb-10 pt-6">

                            {{-- The learner's status already changed when this was filed —
                                 this banner is what is still owed, not what the status is
                                 waiting on. --}}
                            <template x-if="recData.withdrawal.pending">
                                <div class="mb-5 rounded-xl border border-[#fecaca] bg-[#fef2f2] p-5">
                                    <div class="flex flex-wrap items-start justify-between gap-4">
                                        <div class="flex items-start gap-3">
                                            <iconify-icon icon="solar:forbidden-circle-bold" width="20" class="mt-0.5 flex-none text-[#dc2626]"></iconify-icon>
                                            <div>
                                                <div class="text-sm font-bold tracking-wide text-[#dc2626]">
                                                    <span x-text="recData.withdrawal.pending.outcome_label"></span> — clearance pending
                                                </div>
                                                <div class="mt-0.75 max-w-160 text-[11.5px] leading-relaxed text-slate-600">
                                                    The learner record is never deleted and stays open for future document requests. Their status
                                                    is already <strong x-text="recData.withdrawal.pending.outcome_label"></strong> — what remains is
                                                    the sign-off below, and specifically whether SF10 / transfer credentials may be released.
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex flex-none gap-2">
                                            <button @click="wdCancelOpen = true" title="Reverse this withdrawal and restore the learner's previous status" class="h-8 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-slate-500">Cancel withdrawal</button>
                                            <button
                                                @click="completeWithdrawal()"
                                                :disabled="recData.withdrawal.pending.outstanding.length || recordsBusy"
                                                :title="recData.withdrawal.pending.outstanding.length ? ('Awaiting: ' + recData.withdrawal.pending.outstanding.join(', ')) : 'Close out this clearance case'"
                                                :class="recData.withdrawal.pending.outstanding.length ? 'border-slate-200 bg-[#f8fafc] text-slate-300 cursor-not-allowed' : 'border-[#b91c1c] bg-[#b91c1c] text-white'"
                                                class="h-8 rounded-lg border px-3 text-[11.5px] font-semibold"
                                            >Complete clearance</button>
                                        </div>
                                    </div>

                                    <div class="mt-4 grid grid-cols-2 gap-3.5 border-t border-slate-300/40 pt-4 sm:grid-cols-4">
                                        <div>
                                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Effective date</div>
                                            <div class="mt-0.75 text-[12.5px] font-medium text-slate-700" x-text="recData.withdrawal.pending.effective_date"></div>
                                        </div>
                                        <div>
                                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Reason</div>
                                            <div class="mt-0.75 text-[12.5px] font-medium text-slate-700" x-text="recData.withdrawal.pending.reason"></div>
                                        </div>
                                        <div>
                                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Destination school</div>
                                            <div class="mt-0.75 text-[12.5px] font-medium text-slate-700" x-text="recData.withdrawal.pending.destination_school || '—'"></div>
                                        </div>
                                        <div>
                                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Tuition charge</div>
                                            <div class="mt-0.75 text-[12.5px] font-medium text-slate-700" x-text="recData.withdrawal.pending.charge_label"></div>
                                            <div class="text-[10px] text-slate-400" x-text="recData.withdrawal.pending.charge_band"></div>
                                        </div>
                                    </div>

                                    <div class="mt-4 border-t border-slate-300/40 pt-4">
                                        <div class="mb-2.5 flex items-center justify-between">
                                            <div class="text-[11.5px] font-semibold text-slate-700">Withdrawal clearance</div>
                                            <span class="text-[11px] font-semibold text-slate-400"><span x-text="recData.withdrawal.offices_cleared"></span>/<span x-text="recData.withdrawal.offices.length"></span> cleared</span>
                                        </div>
                                        <div class="flex flex-wrap gap-2">
                                            <template x-for="o in recData.withdrawal.offices" :key="o.key">
                                                <span class="flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10.5px] font-semibold" :class="o.cleared ? 'bg-[#dcfce7] text-[#15803d]' : 'bg-[#fef3c7] text-[#a16207]'">
                                                    <iconify-icon :icon="o.cleared ? 'solar:check-circle-bold' : 'solar:clock-circle-bold'" width="12"></iconify-icon>
                                                    <span x-text="o.label"></span>
                                                </span>
                                            </template>
                                        </div>
                                        <template x-if="recData.header.hold.sf10_release.on_hold">
                                            <div class="mt-2.5 flex items-start gap-1.75 rounded-lg border border-[#fecaca] bg-white px-3 py-2">
                                                <iconify-icon icon="solar:danger-triangle-bold" width="13" class="mt-0.25 flex-none text-[#b91c1c]"></iconify-icon>
                                                <div class="text-[11px] leading-relaxed text-[#b91c1c]">
                                                    <strong>SF10 release is on hold</strong> — outstanding with <span x-text="recData.header.hold.sf10_release.reasons.join(', ')"></span>.
                                                    The internal academic record itself is unaffected and the Registrar can still open it.
                                                </div>
                                            </div>
                                        </template>
                                        <div class="mt-2.5 text-[10.5px] text-slate-400">
                                            Filed by <span x-text="recData.withdrawal.pending.submitted_by || 'the Registrar'"></span>
                                            &middot; <span x-text="recData.withdrawal.pending.submitted_at"></span>
                                            <template x-if="recData.withdrawal.pending.letter">
                                                <span> &middot; letter of intent on file (<span x-text="recData.withdrawal.pending.letter"></span>)</span>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- ---------- Basic Information ---------- --}}
                            <template x-if="recTab === 1">
                                <div class="space-y-4.5">
                                    <div class="grid grid-cols-1 gap-4.5 lg:grid-cols-2 lg:auto-rows-fr">
                                    <template x-for="group in [
                                        { key: 'personal', title: 'Personal Details', icon: 'solar:user-bold', data: recData.basic.personal, fields: ['Date of Birth', 'Sex', 'Place of Birth', 'Nationality', 'Religion', 'Mother Tongue'] },
                                        { key: 'address', title: 'Home Address', icon: 'solar:home-2-bold', data: recData.basic.address, fields: ['House / Street', 'Barangay', 'City / Municipality', 'Province', ...(Object.prototype.hasOwnProperty.call(recData.basic.address, 'ZIP') ? ['ZIP'] : [])] },
                                        { key: 'family', title: 'Family / Guardian Information', icon: 'solar:users-group-rounded-bold', data: recData.basic.family, fields: ['Father', 'Mother', 'Guardian', 'Guardian Email', 'Telephone'] },
                                        { key: 'program', title: 'Program & Enrollment Details', icon: 'solar:diploma-verified-bold', data: recData.basic.program, fields: ['Grade Level', 'Section', 'Enrollment Status', 'Current Student Status'] }
                                    ]" :key="group.key">
                                        <div class="min-w-0 rounded-xl border border-slate-200 bg-white p-4.5 dark:border-slate-800 dark:bg-slate-900">
                                            <div class="mb-3 flex items-center gap-2 border-b border-slate-100 pb-2.5 dark:border-slate-800">
                                                <iconify-icon :icon="group.icon" width="16" class="text-[#0d4c8f] dark:text-slate-300"></iconify-icon>
                                                <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100" x-text="group.title"></div>
                                            </div>
                                            <div class="grid grid-cols-1 gap-x-4 gap-y-3"
                                                 :class="group.key === 'personal' ? 'sm:grid-cols-2 xl:grid-cols-3' : 'sm:grid-cols-2'">
                                                <template x-for="label in group.fields" :key="label">
                                                    <div class="min-w-0">
                                                        <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400" x-text="label"></div>
                                                        <div class="mt-0.75 break-words text-[13px] font-medium text-slate-800 dark:text-slate-200"
                                                             :class="group.data[label] ? '' : 'text-slate-400 dark:text-slate-500'"
                                                             x-text="!group.data[label] ? 'Not recorded' : (['Father', 'Mother', 'Guardian'].includes(label) ? titleCase(nameClean(group.data[label])) : (['ZIP', 'Telephone', 'Guardian Email'].includes(label) ? group.data[label] : titleCase(group.data[label])))"></div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                    </div>

                                    {{-- Each axis is set on its own, because each answers a
                                         different question about the learner. --}}
                                    <div class="rounded-xl border border-slate-200 border-l-4 border-l-[#0d4c8f] bg-white p-5.5 dark:border-slate-800 dark:border-l-[#0d4c8f] dark:bg-slate-900">
                                        <div class="mb-1 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Registrar Actions</div>
                                        <div class="mb-4 text-[11.5px] text-slate-500 dark:text-slate-400">Enrollment Status follows the admission and document workflow. The three below are the Registrar's to set.</div>
                                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                            <div>
                                                <label class="mb-1.25 block whitespace-nowrap text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Current Student Status</label>
                                                <select @change="setStudentStatus($event.target.value)" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                                    <template x-for="(label, key) in recordsStudentStatuses" :key="key">
                                                        <option :value="key" :selected="key === recData.header.student_status_key" x-text="label"></option>
                                                    </template>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="mb-1.25 block whitespace-nowrap text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">EOSY Status</label>
                                                <select @change="setEosyStatus($event.target.value)" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                                    <option value="" :selected="!recData.header.eosy_key">Not yet recorded</option>
                                                    <template x-for="(label, key) in recordsEosyStatuses" :key="key">
                                                        <option :value="key" :selected="key === recData.header.eosy_key" x-text="label"></option>
                                                    </template>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="mb-1.25 block whitespace-nowrap text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">Post-School Status</label>
                                                {{-- Disabled client-side rather than left to the server's
                                                     refusal — the endpoint still re-checks
                                                     (StudentRecordController::updatePostSchoolStatus), this
                                                     just stops the Registrar hitting that error at all. --}}
                                                <select @change="setPostSchoolStatus($event.target.value)" :disabled="recData.header.eosy_key !== 'completer'"
                                                        class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12px] text-slate-800 outline-none disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                                    <option value="" :selected="!recData.header.post_school_status">None</option>
                                                    <option value="alumni" :selected="recData.header.post_school_status === 'Alumni'">Alumni</option>
                                                </select>
                                                <div class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">Available once EOSY is Completer / Graduated.</div>
                                            </div>
                                            <div>
                                                <label class="mb-1.25 block whitespace-nowrap text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">SF10 (Permanent Record)</label>
                                                <select @change="setSf10Status($event.target.value)" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                                    <template x-for="(label, key) in recordsSf10Statuses" :key="key">
                                                        <option :value="key" :selected="key === recData.header.sf10_key" x-text="label"></option>
                                                    </template>
                                                </select>
                                                <div class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">Whether MMSC holds the record. Independent of clearance — release status is on the Clearance &amp; Audit tab.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- ---------- Documents & Compliance ---------- --}}
                            <template x-if="recTab === 2">
                                <div class="flex flex-col gap-4.5">
                                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                        <div class="border-b border-slate-100 px-5.5 py-4 dark:border-slate-800">
                                            <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Document Checklist</div>
                                            <div class="mt-0.5 text-[11.5px] text-slate-400">Scan and hard copy are tracked separately — a verified scan is not a document in the drawer.</div>
                                        </div>
                                        <div class="nsb overflow-x-auto">
                                            <table class="w-full min-w-165 border-collapse text-left text-[12.5px]">
                                                <thead>
                                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                                        <th class="px-5.5 py-2.5 text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Requirement</th>
                                                        <th class="px-3 py-2.5 text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Scan</th>
                                                        <th class="px-3 py-2.5 text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Hard copy</th>
                                                        <th class="px-3 py-2.5 text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Received</th>
                                                        <th class="px-5.5 py-2.5 text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Verification</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <template x-for="d in recData.documents" :key="d.key">
                                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                                            <td class="px-5.5 py-3">
                                                                <div class="font-medium text-slate-700 dark:text-slate-300" x-text="d.name"></div>
                                                                <div x-show="!d.required" class="text-[10.5px] text-slate-400">Optional</div>
                                                            </td>
                                                            <td class="px-3 py-3"><span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" :style="{ background: d.scan.bg, color: d.scan.fg }" x-text="d.scan.label"></span></td>
                                                            <td class="px-3 py-3"><span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" :style="{ background: d.hard_copy.bg, color: d.hard_copy.fg }" x-text="d.hard_copy.label"></span></td>
                                                            <td class="px-3 py-3 text-slate-500" x-text="d.received_at || '—'"></td>
                                                            <td class="px-5.5 py-3">
                                                                <div class="flex items-center gap-2.5">
                                                                    <div>
                                                                        <div class="text-slate-600 dark:text-slate-400" x-text="d.status"></div>
                                                                        <div x-show="d.remarks" class="mt-0.5 text-[10.5px] text-slate-400" x-text="d.remarks"></div>
                                                                    </div>
                                                                    {{-- Sighting a batch-imported requirement — the
                                                                         admission-sourced checklist is verified from
                                                                         Admission Review instead, where its scan lives. --}}
                                                                    <button x-show="recData.header.source === 'import'"
                                                                        @click="toggleDirectDocument(d.key)"
                                                                        :class="d.hard_copy.label === 'Received' ? 'border-slate-200 bg-white text-slate-500 dark:bg-slate-800' : 'border-none bg-[#0d4c8f] text-white'"
                                                                        class="flex-none rounded-md border px-2.25 py-1 text-[10.5px] font-semibold"
                                                                        x-text="d.hard_copy.label === 'Received' ? 'Undo' : 'Mark Verified'"
                                                                    ></button>
                                                                </div>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                    <tr x-show="!recData.documents.length">
                                                        <td colspan="5" class="px-5.5 py-8 text-center text-[12.5px] text-slate-400">No document checklist on file for this learner.</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    {{-- Affidavit of Undertaking, wherever one was demanded --}}
                                    <template x-for="d in recData.documents.filter(x => x.affidavit)" :key="'aff-' + d.key">
                                        <div class="rounded-xl border p-5.5" :class="d.affidavit.verified ? 'border-[#bbf7d0] bg-[#f0fdf4]' : 'border-[#fde68a] bg-[#fffbeb]'">
                                            <div class="flex flex-wrap items-start justify-between gap-3">
                                                <div class="flex items-start gap-3">
                                                    <iconify-icon icon="solar:document-text-bold" width="19" class="mt-0.25 flex-none" :style="{ color: d.affidavit.verified ? '#16a34a' : '#d97706' }"></iconify-icon>
                                                    <div>
                                                        <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Affidavit of Undertaking</div>
                                                        <div class="mt-0.5 text-[11.5px] text-slate-600">Missing document: <strong x-text="d.name"></strong></div>
                                                        <div class="mt-0.5 text-[11.5px] text-slate-600" x-show="d.affidavit.deadline">Submission deadline: <strong x-text="d.affidavit.deadline"></strong></div>
                                                        <div class="mt-0.5 text-[11.5px] text-slate-500" x-show="d.affidavit.source">Applicant's reason: <span x-text="d.affidavit.source"></span></div>
                                                    </div>
                                                </div>
                                                <span class="flex-none rounded-full px-2.5 py-0.75 text-[10px] font-bold" :class="d.affidavit.verified ? 'bg-[#dcfce7] text-[#15803d]' : 'bg-[#fef3c7] text-[#a16207]'" x-text="d.affidavit.status"></span>
                                            </div>
                                        </div>
                                    </template>

                                    {{-- SF10 — never an AdmissionDocument row. It moves
                                         school-to-school under DepEd Order 54 s. 2016, so
                                         this reads sf10_status and the outbound
                                         record-transfer request raised for it, not an
                                         upload. --}}
                                    <div class="rounded-xl border p-5.5"
                                         :class="recData.sf10.status === 'on_file' ? 'border-[#bbf7d0] bg-[#f0fdf4]' : (recData.sf10.status === 'requested' ? 'border-[#fde68a] bg-[#fffbeb]' : 'border-[#fecaca] bg-[#fef2f2]')">
                                        <div class="flex flex-wrap items-start justify-between gap-3">
                                            <div class="flex items-start gap-3">
                                                <iconify-icon icon="solar:document-text-bold" width="19" class="mt-0.25 flex-none" :style="{ color: recData.sf10.fg }"></iconify-icon>
                                                <div>
                                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">SF10 / Permanent Record</div>
                                                    <div class="mt-0.5 text-[11.5px] text-slate-600">Status: <strong x-text="recData.sf10.label"></strong></div>
                                                    <template x-if="recData.sf10.request">
                                                        <div class="mt-1.5 flex items-center gap-1.5 text-[11px] text-slate-500">
                                                            <span>Outbound Request <span class="font-semibold" x-text="recData.sf10.request.reference"></span></span>
                                                            <span class="rounded-full px-1.75 py-0.25 text-[10px] font-bold" :style="{ background: recData.sf10.request.status_bg, color: recData.sf10.request.status_fg }" x-text="recData.sf10.request.status_label"></span>
                                                            <span x-show="recData.sf10.request.school_name">· <span x-text="recData.sf10.request.school_name"></span></span>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                            <span class="flex-none rounded-full px-2.5 py-0.75 text-[10px] font-bold" :style="{ background: recData.sf10.status === 'on_file' ? '#dcfce7' : (recData.sf10.status === 'requested' ? '#fef3c7' : '#fee2e2'), color: recData.sf10.fg }" x-text="recData.sf10.label"></span>
                                        </div>
                                        <div class="mt-3.5 flex flex-wrap gap-2">
                                            <button x-show="recData.sf10.can_request" @click="createSf10Request(recData.header.id)" class="flex items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3 py-1.75 text-[11.5px] font-semibold text-white">
                                                <iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>Create SF10 Request
                                            </button>
                                            <button x-show="recData.sf10.request" @click="viewSf10Request()" class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">
                                                <iconify-icon icon="solar:arrow-right-up-linear" width="14"></iconify-icon>View in Document Requests
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Confirm Official Enrollment — only for a batch-imported
                                         learner still Temporarily Enrolled. An admission-sourced
                                         one keeps using the Enrollment Status screen for this same
                                         act; this is the one place an imported learner's own
                                         checklist can actually unlock it, since they never appear
                                         as a row there. --}}
                                    <template x-if="recData.conversion">
                                        <div class="rounded-xl border p-5.5" :class="recData.conversion.can_make_official ? 'border-[#bbf7d0] bg-[#f0fdf4]' : 'border-slate-200 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800/40'">
                                            <div class="flex flex-wrap items-start justify-between gap-3">
                                                <div class="flex items-start gap-3">
                                                    <iconify-icon icon="solar:verified-check-bold" width="19" class="mt-0.25 flex-none" :style="{ color: recData.conversion.can_make_official ? '#16a34a' : '#94a3b8' }"></iconify-icon>
                                                    <div>
                                                        <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Officially Enrolled</div>
                                                        <template x-if="recData.conversion.can_make_official">
                                                            <div class="mt-0.5 text-[11.5px] text-slate-600">Every checklist requirement above is verified.</div>
                                                        </template>
                                                        <template x-if="!recData.conversion.can_make_official">
                                                            <div class="mt-0.5 text-[11.5px] text-slate-600">Still required: <span x-text="recData.conversion.unverified.join(', ')"></span></div>
                                                        </template>
                                                    </div>
                                                </div>
                                                <button
                                                    @click="openEnrOfficial({ student_id: recData.header.id, name: recData.header.name, can_make_official: recData.conversion.can_make_official })"
                                                    :disabled="!recData.conversion.can_make_official"
                                                    :class="recData.conversion.can_make_official ? 'border-none bg-[#16a34a] text-white cursor-pointer' : 'border-slate-200 bg-white text-slate-300 cursor-not-allowed dark:bg-slate-900'"
                                                    class="flex-none rounded-lg border px-3.5 py-2 text-[11.5px] font-bold"
                                                >Confirm Official Enrollment</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            {{-- ---------- Academic History (read-only) ---------- --}}
                            <template x-if="recTab === 3">
                                <div class="flex flex-col gap-4.5">
                                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-100 px-5.5 py-4 dark:border-slate-800">
                                            <div>
                                                <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Year-by-Year Academic History</div>
                                                <div class="mt-0.5 text-[11.5px] text-slate-400">Read-only. Results come from the learner's academic records, not from this screen.</div>
                                            </div>
                                            <span class="flex items-center gap-1.5 rounded-full bg-[#f1f5f9] px-2.5 py-1 text-[10px] font-bold text-[#475569] dark:bg-slate-800">
                                                <iconify-icon icon="solar:lock-keyhole-minimalistic-linear" width="12"></iconify-icon>READ ONLY
                                            </span>
                                        </div>
                                        <div class="nsb overflow-x-auto">
                                            <table class="w-full min-w-165 border-collapse text-left text-[12.5px]">
                                                <thead>
                                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                                        <th class="px-5.5 py-2.5 text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">School Year</th>
                                                        <th class="px-3 py-2.5 text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Grade Level</th>
                                                        <th class="px-3 py-2.5 text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Section</th>
                                                        <th class="px-3 py-2.5 text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">School</th>
                                                        <th class="px-3 py-2.5 text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Average</th>
                                                        <th class="px-5.5 py-2.5 text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">EOSY Result</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <template x-for="h in recData.academic_history" :key="h.school_year">
                                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                                            <td class="px-5.5 py-3 font-medium text-slate-700 dark:text-slate-300" x-text="h.school_year"></td>
                                                            <td class="px-3 py-3 text-slate-600 dark:text-slate-400" x-text="h.grade_level"></td>
                                                            <td class="px-3 py-3 text-slate-500" x-text="h.section || '—'"></td>
                                                            <td class="px-3 py-3 text-slate-600 dark:text-slate-400" x-text="h.school"></td>
                                                            <td class="px-3 py-3 font-semibold tabular-nums text-slate-700 dark:text-slate-300" x-text="h.average || '—'"></td>
                                                            <td class="px-5.5 py-3">
                                                                <template x-if="h.result">
                                                                    <span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" :style="{ background: h.result_bg, color: h.result_fg }" x-text="h.result"></span>
                                                                </template>
                                                                <span x-show="!h.result" class="text-slate-300">—</span>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                    <tr x-show="!recData.academic_history.length">
                                                        <td colspan="6" class="px-5.5 py-8 text-center">
                                                            <div class="text-[12.5px] text-slate-500">No academic history on file yet.</div>
                                                            <div class="mt-1 text-[11.5px] text-slate-400">Prior years come from the SF10 captured at admission; MMSC years will come from the grading module.</div>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- ---------- Clearance & Audit ---------- --}}
                            <template x-if="recTab === 4">
                                <div class="flex flex-col gap-4.5">
                                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                        <div class="mb-1 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Current End-of-Year Clearance</div>
                                        <div class="mb-4 text-[11.5px] text-slate-400">
                                            Live state across the six preceding offices and the School Head's final sign-off. A hold here does not change the learner's Student Status.
                                        </div>
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            <template x-for="c in recData.clearance" :key="c.key">
                                                <div class="flex items-start gap-3 rounded-[10px] border p-3.5" :style="{ borderColor: c.bg, background: c.bg + '55' }">
                                                    <iconify-icon
                                                        :icon="c.status === 'cleared' ? 'solar:check-circle-bold' : (c.status === 'uncleared' ? 'solar:close-circle-bold' : 'solar:clock-circle-bold')"
                                                        width="17" class="mt-0.5 flex-none" :style="{ color: c.fg }"
                                                    ></iconify-icon>
                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex items-center gap-2">
                                                            <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="c.label"></span>
                                                            <span class="rounded-full px-1.75 py-0.5 text-[9px] font-bold uppercase tracking-wide" :style="{ background: c.bg, color: c.fg }" x-text="c.status_label"></span>
                                                        </div>
                                                        <div x-show="c.reason" class="mt-0.75 text-[11px] font-medium" :style="{ color: c.fg }" x-text="c.reason"></div>
                                                        <div x-show="c.updated_at" class="mt-0.5 text-[10.5px] text-slate-400">
                                                            <span x-text="c.updated_by || 'System'"></span> &middot; <span x-text="c.updated_at"></span>
                                                        </div>
                                                        <div x-show="!c.updated_at" class="mt-0.5 text-[10.5px] text-slate-400">No sign-off on file yet.</div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- SF10 release is its own state, computed live from Accounting
                                         and Library — never a consequence of the general clearance
                                         grid above, and never a reason the internal record is hidden. --}}
                                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                        <div class="mb-1 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Release Status</div>
                                        <div class="mb-4 text-[11.5px] text-slate-400">
                                            Whether SF10 / transfer credentials may be handed to another school or the family right now. The Registrar
                                            can always open the internal academic record — this only gates release.
                                        </div>
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                            <template x-for="ind in [
                                                { label: 'Clearance', sub: recData.header.hold.clearance.complete ? 'Six preceding offices plus the School Head' : 'Not every office has cleared yet', v: recData.header.hold.clearance },
                                                { label: 'Financial Clearance', sub: 'Accounting', v: recData.header.hold.financial_clearance },
                                                { label: 'SF10 Release', sub: recData.header.hold.sf10_release.on_hold ? ('Held by ' + recData.header.hold.sf10_release.reasons.join(', ')) : 'Accounting and Library cleared', v: recData.header.hold.sf10_release }
                                            ]" :key="ind.label">
                                                <div class="rounded-[10px] border p-3.5" :style="{ borderColor: ind.v.bg, background: ind.v.bg + '55' }">
                                                    <div class="flex items-center gap-1.5">
                                                        <span class="h-2 w-2 flex-none rounded-full" :style="{ background: ind.v.fg }"></span>
                                                        <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="ind.label"></span>
                                                    </div>
                                                    <div class="mt-1.5 text-[13px] font-bold" :style="{ color: ind.v.fg }" x-text="ind.v.label"></div>
                                                    <div class="mt-0.5 text-[10.5px] text-slate-400" x-text="ind.sub"></div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                        <div class="mb-4 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Record Audit Trail</div>
                                        <div class="ml-3.25 flex flex-col border-l-2 border-slate-100 pl-5.5 dark:border-slate-800">
                                            <template x-for="(a, i) in recData.audit" :key="i">
                                                <div class="relative pb-4.5 pt-1">
                                                    <span class="absolute -left-8.75 top-0.5 flex h-6.5 w-6.5 items-center justify-center rounded-lg border-2 border-[#f8fafc]" :style="{ background: a.severity === 'warning' ? '#fef3c7' : '#dbeafe' }">
                                                        <iconify-icon :icon="a.severity === 'warning' ? 'solar:danger-triangle-bold' : 'solar:check-circle-bold'" width="13" :style="{ color: a.severity === 'warning' ? '#a16207' : '#1d4ed8' }"></iconify-icon>
                                                    </span>
                                                    <div class="text-[12.5px] font-medium leading-snug text-slate-700 dark:text-slate-300" x-text="a.action"></div>
                                                    <div class="mt-0.5 text-[11px] text-slate-400"><span x-text="a.actor"></span> &middot; <span x-text="a.at"></span></div>
                                                </div>
                                            </template>
                                            <div x-show="!recData.audit.length" class="py-3 text-[12.5px] text-slate-400">Nothing recorded against this learner yet.</div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                        </div>
                        </template>
                    </div>
                </div>


                {{-- Edit learner information --}}
                <div x-show="editOpen" x-cloak @click="closeEditInfo()" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-9">
                    <div @click.stop class="flex max-h-full w-155 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <template x-if="recData">
                        <div class="flex min-h-0 flex-col">
                            <div class="flex flex-none items-start justify-between gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                                <div class="min-w-0">
                                    <div class="text-[15px] font-bold text-slate-900 dark:text-slate-100">Edit learner information</div>
                                    <div class="mt-0.5 truncate text-[11.5px] text-slate-400">
                                        <span x-text="recData.header.name"></span> &middot; <span x-text="recData.header.student_no"></span>
                                        <template x-if="recData.header.lrn"><span> &middot; LRN <span x-text="recData.header.lrn"></span></span></template>
                                    </div>
                                </div>
                                <button @click="closeEditInfo()" title="Close" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-400 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon></button>
                            </div>

                            <div class="nsb min-h-0 flex-1 overflow-y-auto px-5.5 py-4.5">
                                <div class="mb-4.5 flex items-start gap-2.75 rounded-xl border border-[#fde68a] bg-[#fffbeb] px-4 py-3.5">
                                    <iconify-icon icon="solar:danger-circle-bold" width="17" class="mt-0.25 flex-none text-[#d97706]"></iconify-icon>
                                    <div class="text-[12px] leading-relaxed text-[#92400e]">
                                        Name, sex, and date of birth must match the PSA Birth Certificate on file. Corrections are
                                        written to the audit log with your name and a reason.
                                    </div>
                                </div>

                                <div class="mb-2.5 text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Learner identity</div>
                                {{-- Stored as parts rather than one line: SF1 needs "Last, First,
                                     Middle" and parsing a typed full name back apart gets Filipino
                                     compound names wrong far too often to risk on a PSA-exact field. --}}
                                <div class="mb-3.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">First name (as printed on PSA) <span class="text-[#dc2626]">*</span></label>
                                        <input x-model="editForm.first_name" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    </div>
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Middle name</label>
                                        <input x-model="editForm.middle_name" placeholder="Leave blank if none" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    </div>
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Last name <span class="text-[#dc2626]">*</span></label>
                                        <input x-model="editForm.last_name" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    </div>
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Suffix</label>
                                        <input x-model="editForm.suffix" placeholder="Jr., III" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    </div>
                                </div>

                                <div class="mb-3.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">MMSC Student No.</label>
                                        <input :value="recData.header.student_no" disabled title="The student number is how the rest of the system refers to this learner — it is never reissued" class="h-10 w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 px-3 text-[13px] text-slate-400 outline-none dark:border-slate-700 dark:bg-slate-800">
                                    </div>
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">LRN (DepEd)</label>
                                        <input x-model="editForm.lrn" inputmode="numeric" placeholder="12 digits" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    </div>
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Sex</label>
                                        <select x-model="editForm.gender" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                            <option value="">Not recorded</option>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Date of birth</label>
                                        <input type="date" x-model="editForm.date_of_birth" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    </div>
                                </div>

                                <div class="mb-2.5 mt-5 text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Guardian &amp; contact</div>
                                <div class="mb-3.5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Primary guardian</label>
                                        <input x-model="editForm.guardian_name" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    </div>
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Relationship</label>
                                        <input x-model="editForm.guardian_relation" placeholder="Father, Mother, Guardian" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    </div>
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Mobile number</label>
                                        <input x-model="editForm.guardian_mobile" inputmode="numeric" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    </div>
                                    <div>
                                        <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Guardian email</label>
                                        <input x-model="editForm.guardian_email" type="email" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    </div>
                                </div>

                                <div>
                                    <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Home address</label>
                                    <input x-model="editForm.address_street" placeholder="House no. / Street / Sitio / Purok" class="mb-3 h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                                        <input x-model="editForm.address_barangay" placeholder="Barangay" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                        <input x-model="editForm.address_city" placeholder="City / Municipality" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                        <input x-model="editForm.address_province" placeholder="Province" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                        <input x-model="editForm.address_zip" placeholder="ZIP" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    </div>
                                </div>

                                <div class="mb-2.5 mt-5 text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Reason for this correction</div>
                                <div class="mb-2.5 flex flex-wrap gap-2">
                                    <template x-for="chip in editReasonChips" :key="chip">
                                        <button
                                            type="button"
                                            @click="editReasonChip = (editReasonChip === chip ? '' : chip)"
                                            :class="editReasonChip === chip ? 'border-[#0d4c8f] bg-[#eff6ff] text-[#0d4c8f]' : 'border-slate-200 bg-white text-slate-500 dark:bg-slate-900'"
                                            class="rounded-full border px-3.5 py-2 text-[12px] font-semibold"
                                            x-text="chip"
                                        ></button>
                                    </template>
                                </div>
                                <textarea x-model="editReasonDetail" rows="3" placeholder="Add the supporting detail — e.g. PSA shows 'Precious Ann', portal had 'Precious Anne'." class="box-border w-full resize-y rounded-lg border border-slate-200 bg-[#f8fafc] px-3 py-2.5 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            </div>

                            <div class="flex flex-none flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                <div class="text-[11px] text-slate-400">
                                    <template x-if="!editDirty"><span>No changes yet.</span></template>
                                    <template x-if="editDirty && !editReason"><span class="text-[#b91c1c]">Choose or type a reason to save.</span></template>
                                    <template x-if="editDirty && editReason"><span>Will be saved as <strong class="text-slate-600" x-text="editReason"></strong>.</span></template>
                                </div>
                                <div class="flex gap-2.25">
                                    <button @click="closeEditInfo()" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                                    <button @click="saveEditInfo()" :disabled="!editCanSave" :class="editCanSave ? 'bg-[#0d4c8f] opacity-100' : 'bg-slate-300 cursor-not-allowed'" class="flex items-center gap-1.75 rounded-lg border-none px-4 py-2.5 text-[12.5px] font-semibold text-white">
                                        <iconify-icon icon="solar:diskette-bold" width="14"></iconify-icon>Save changes
                                    </button>
                                </div>
                            </div>
                        </div>
                        </template>
                    </div>
                </div>

                {{-- Initiate Student Withdrawal --}}
                <div x-show="wdOpen" x-cloak @click="closeWithdrawal()" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-9">
                    <div @click.stop class="flex max-h-full w-155 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <template x-if="recData">
                        <div class="flex min-h-0 flex-col">
                            <div class="flex flex-none items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                                <div class="flex h-9.5 w-9.5 flex-none items-center justify-center rounded-[9px] bg-[#fef2f2]"><iconify-icon icon="solar:forbidden-circle-bold" width="19" class="text-[#b91c1c]"></iconify-icon></div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-[14.5px] font-bold text-slate-900 dark:text-slate-100">Initiate Student Withdrawal</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400"><span x-text="recData.header.name"></span> — the record is retained and set to a withdrawal lifecycle status, never deleted.</div>
                                </div>
                                <button @click="closeWithdrawal()" title="Close" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-400 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon></button>
                            </div>

                            <div class="nsb min-h-0 flex-1 overflow-y-auto px-5.5 py-4.5">
                                <div class="mb-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                    <div>
                                        <label class="mb-1.5 block text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Effective date <span class="text-[#dc2626]">*</span></label>
                                        <input type="date" x-model="wdDate" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                    </div>
                                    <div>
                                        <label class="mb-1.5 block text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Reason for withdrawal <span class="text-[#dc2626]">*</span></label>
                                        <select x-model="wdReason" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                            <template x-for="r in recData.withdrawal.reasons" :key="r"><option :value="r" x-text="r"></option></template>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="mb-1.5 block text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Destination school (optional)</label>
                                    <input x-model="wdDestination" placeholder="e.g. ABC Academy, Dasmariñas City" class="h-10 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-3 text-[13px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                </div>

                                <div class="mb-4">
                                    <label class="mb-1.5 block text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Parent letter of intent</label>
                                    <div class="relative flex items-center justify-between gap-3 rounded-lg border-[1.5px] border-dashed border-slate-300 bg-[#f8fafc] px-3.5 py-3 dark:border-slate-600 dark:bg-slate-800">
                                        <div class="flex min-w-0 items-center gap-2.25">
                                            <iconify-icon :icon="wdLetter ? 'solar:file-check-bold' : 'solar:paperclip-linear'" width="15" :style="{ color: wdLetter ? '#16a34a' : '#94a3b8' }"></iconify-icon>
                                            <span class="truncate text-[12.5px] text-slate-600 dark:text-slate-400" x-text="wdLetter ? wdLetter.name : 'No file attached'"></span>
                                        </div>
                                        <label class="relative flex-none cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-1.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-900">
                                            Attach scan
                                            <input type="file" @change="onWdLetter($event)" class="absolute inset-0 cursor-pointer opacity-0">
                                        </label>
                                    </div>
                                    <div class="mt-1.25 text-[10.5px] text-slate-400">Optional at filing — the Registrar often takes the request at the counter and files the letter after.</div>
                                </div>

                                {{-- The charge the Manual of Regulations allows. Recomputed by the
                                     server on submit, so the quote and what is recorded agree. --}}
                                <div class="mb-4 rounded-xl border border-[#fde68a] bg-[#fffbeb] px-4 py-3.5">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="flex items-start gap-2.5">
                                            <iconify-icon icon="solar:calculator-minimalistic-bold" width="17" class="mt-0.25 flex-none text-[#d97706]"></iconify-icon>
                                            <div>
                                                <div class="text-[13px] font-bold text-[#92400e]">Auto-computed tuition charge</div>
                                                <div class="mt-0.5 text-[11.5px] text-[#92400e]">
                                                    <span x-text="recData.withdrawal.quote.band"></span> — <span x-text="recData.withdrawal.quote.percent"></span>% of
                                                    <span x-text="recData.withdrawal.quote.chargeable_label"></span> assessed fees.
                                                </div>
                                                <div class="mt-1 text-[10.5px] leading-relaxed text-slate-500">
                                                    <span x-text="recData.withdrawal.quote.basis"></span>. Finance may override for approved discounts or compassionate adjustments.
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex-none text-[17px] font-bold text-[#92400e]" x-text="recData.withdrawal.quote.amount_label"></div>
                                    </div>
                                    <div x-show="wdDate !== recData.withdrawal.today" class="mt-2.5 border-t border-amber-300/50 pt-2.5 text-[10.5px] text-[#92400e]">
                                        This figure is for today's date. The server recomputes it from the effective date you set, and records what it computed.
                                    </div>
                                </div>

                                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3.5 dark:border-slate-700 dark:bg-slate-900">
                                    <div class="mb-2 text-[10.5px] font-bold uppercase tracking-wide text-slate-500">On submit, the system will</div>
                                    <ul class="m-0 flex list-none flex-col gap-1.5 p-0 text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-400">
                                        <li>&bull; Set the learner's status to <strong x-text="wdIsTransfer ? 'Transferred Out' : 'Withdrawn'"></strong> immediately — this is not a separate "pending" status.</li>
                                        <li>&bull; Open clearance tasks for <span x-text="recData.withdrawal.offices.map(o => o.label).join(', ')"></span>, shown on the record as a hold, not as their status.</li>
                                        <li>&bull; Place SF10 / transfer-credential <strong>release</strong> on hold only if Accounting or Library find an outstanding balance — the internal academic record itself stays accessible to the Registrar either way.</li>
                                    </ul>
                                    <div class="mt-2.5 border-t border-slate-100 pt-2.5 text-[10.5px] leading-relaxed text-slate-400 dark:border-slate-800">
                                        The learner leaves the active class roster once clearance is complete — historical records are always preserved, and the record is never deleted.
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-none justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                <button @click="closeWithdrawal()" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                                <button @click="submitWithdrawal()" :disabled="!wdDate || !wdReason || recordsBusy" :class="(wdDate && wdReason) ? 'bg-[#b91c1c]' : 'bg-slate-300 cursor-not-allowed'" class="flex items-center gap-1.75 rounded-lg border-none px-4 py-2.5 text-[12.5px] font-semibold text-white">
                                    <iconify-icon icon="solar:forbidden-circle-bold" width="14"></iconify-icon>Submit Withdrawal
                                </button>
                            </div>
                        </div>
                        </template>
                    </div>
                </div>

                {{-- Cancel a filed withdrawal --}}
                <div x-show="wdCancelOpen" x-cloak @click="wdCancelOpen = false" class="fixed inset-0 z-[245] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Cancel this withdrawal?</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">The learner stays on the roster and their status is untouched.</div>
                        </div>
                        <div class="px-5 py-4">
                            <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Reason <span class="text-[#dc2626]">*</span></label>
                            <textarea x-model="wdCancelReason" rows="2" placeholder="e.g. Family decided to stay after speaking with Guidance" class="box-border w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            <div class="mt-2 text-[11px] leading-relaxed text-slate-400">The family was told the withdrawal was filed, so the reversal is recorded too.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="wdCancelOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Keep it</button>
                            <button @click="doCancelWithdrawal()" :disabled="!wdCancelReason.trim() || recordsBusy" :class="wdCancelReason.trim() ? 'opacity-100' : 'opacity-50'" class="rounded-lg border-none bg-[#b91c1c] px-4 py-2.5 text-[12.5px] font-bold text-white">Cancel withdrawal</button>
                        </div>
                    </div>
                </div>

                {{-- ================= CLEARANCE =================
                     Monitoring and consolidation. Each department signs its own
                     row from its own portal and this screen reflects it — the
                     marks are spans, not buttons, and there is no endpoint here
                     that could move another office's clearance. --}}
                <x-panel-loader
                    when="activeTab === 'clearance' && loadingTab('clearance')"
                    failed="activeTab === 'clearance' && failedTab('clearance')"
                    retry="retryTab('clearance')"
                    label="Loading the clearance matrix…"
                    note="Reading all six offices for every learner on the roster."
                    :rows="8"
                />

                <div x-show="activeTab === 'clearance' && !loadingTab('clearance')">
                    {{-- The six preceding offices --}}
                    <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <template x-for="d in clearanceTally.filter(t => !t.final)" :key="d.key">
                            <div class="rounded-[10px] border border-slate-200 bg-white px-4.5 py-4 dark:border-slate-800 dark:bg-slate-900">
                                <div class="mb-3 flex items-center gap-2.25">
                                    <iconify-icon :icon="d.icon" width="16" class="flex-none text-[#0d4c8f]"></iconify-icon>
                                    <span :title="d.label" class="min-w-0 flex-1 truncate text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="d.label"></span>
                                    <span class="text-[11.5px] font-bold text-slate-900 dark:text-slate-100" x-text="d.ratio"></span>
                                </div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div class="h-1.5 rounded-full" :style="'width:' + d.percent + '%;background:' + d.color"></div>
                                </div>
                                <div class="mt-2.25 text-[10.5px]" :style="'color:' + (d.held ? '#b91c1c' : '#94a3b8')" x-text="d.note"></div>
                            </div>
                        </template>
                    </div>

                    {{-- The School Head is not a seventh peer — it is the final
                         signature the six are a precondition for, so its card is
                         set apart rather than sitting in the grid above. --}}
                    <template x-for="d in clearanceTally.filter(t => t.final)" :key="d.key">
                        <div class="mb-5.5 flex flex-wrap items-center gap-4 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4.5 py-4">
                            <iconify-icon :icon="d.icon" width="19" class="flex-none text-[#0d4c8f]"></iconify-icon>
                            <div class="min-w-55 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[13px] font-bold text-[#0d4c8f]" x-text="d.label"></span>
                                    <span class="rounded-full bg-[#0d4c8f] px-2 py-0.5 text-[9.5px] font-bold uppercase tracking-wide text-white">Final Sign-Off</span>
                                </div>
                                <div class="mt-0.5 text-[11.5px] leading-relaxed text-[#1e3a5f]">A learner becomes eligible for the School Head signature only once all <span x-text="clearancePrecedingCount"></span> preceding offices have cleared. The Registrar monitors readiness; the School Head signs.</div>
                            </div>
                            <div class="flex-none text-right">
                                <div class="text-[15px] font-bold text-slate-900 dark:text-slate-100" x-text="d.ratio"></div>
                                <div class="text-[10.5px] text-[#a16207]" x-text="d.note"></div>
                            </div>
                        </div>
                    </template>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-wrap items-center justify-between gap-3.5 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="min-w-55 flex-1">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Clearance matrix</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">&#9679; cleared &middot; &#9675; awaiting sign-off &middot; &#9888; on hold — hover a mark for detail, or open a learner for the full record. Each office signs its own row.</div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="relative h-9 w-55 flex-none">
                                    <input x-model="clearanceQuery" placeholder="Search learner or section..." class="h-full w-full rounded-lg border border-slate-200 py-0 pl-2.75 pr-8 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <iconify-icon icon="solar:magnifer-linear" width="15" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                </div>
                                <select x-model="clearanceSection" class="h-9 flex-none rounded-lg border border-slate-200 px-2.5 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <option value="All sections">All sections</option>
                                    <template x-for="s in clearanceFilters.sections" :key="s">
                                        <option :value="s" x-text="s"></option>
                                    </template>
                                </select>
                                <select x-model="clearanceGrade" class="h-9 flex-none rounded-lg border border-slate-200 px-2.5 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <option value="All grades">All grades</option>
                                    <template x-for="g in clearanceFilters.grade_levels" :key="g">
                                        <option :value="g" x-text="g"></option>
                                    </template>
                                </select>
                                {{-- Senior High only. Hidden entirely otherwise, rather than
                                     offered as an empty dropdown against an Elementary roster. --}}
                                <select x-show="clearanceShowStrand" x-cloak x-model="clearanceStrand" class="h-9 flex-none rounded-lg border border-slate-200 px-2.5 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <option value="All strands">All strands</option>
                                    <template x-for="s in clearanceFilters.strands" :key="s">
                                        <option :value="s" x-text="s"></option>
                                    </template>
                                </select>
                                @foreach ($clearanceStateFilters as $f)
                                    <button @click="clearanceStateFilter = '{{ $f }}'" :class="clearanceStateFilter === '{{ $f }}' ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3 py-1.75 text-[11.5px] font-semibold">{{ $f }}</button>
                                @endforeach
                            </div>
                        </div>
                        <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-235 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                        <template x-for="c in clearancePreceding" :key="c.key">
                                            <th :title="c.label" class="h-11.5 w-19 px-1 py-2.5 text-center text-[9.5px] font-semibold uppercase tracking-wide text-slate-400" x-text="c.short"></th>
                                        </template>
                                        <th :title="clearanceFinal.label + ' — Final Sign-Off'" class="h-11.5 w-19 border-l border-slate-200 px-1 py-2.5 text-center text-[9.5px] font-semibold uppercase tracking-wide text-[#0d4c8f] dark:border-slate-700" x-text="clearanceFinal.short"></th>
                                        <th class="px-5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Overall</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in clearanceVisible" :key="r.id">
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5 py-3">
                                                <div @click="openClearance(r)" class="w-fit cursor-pointer font-medium uppercase tracking-wide text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300" x-text="r.name"></div>
                                                <div class="text-[11px] text-slate-400" x-text="r.level_label"></div>
                                                {{-- Who is holding, and why — read straight off the row
                                                     rather than found by opening each learner. --}}
                                                <template x-if="r.holds.length">
                                                    <div class="mt-1 flex flex-col gap-0.5">
                                                        <span class="text-[10px] font-bold uppercase tracking-wide text-[#b91c1c]">Held by</span>
                                                        <template x-for="h in r.holds" :key="h.label">
                                                            <span class="text-[10.5px] leading-snug text-[#b91c1c]"><span class="font-semibold" x-text="h.label"></span> — <span x-text="h.reason"></span></span>
                                                        </template>
                                                    </div>
                                                </template>
                                            </td>
                                            <template x-for="o in r.offices.filter(x => !x.final)" :key="o.key">
                                                <td class="px-1 py-3 text-center">
                                                    <span :title="o.title" class="inline-block h-6.5 w-6.5 text-sm leading-6.5" :style="'color:' + o.mark_color" x-text="o.mark"></span>
                                                </td>
                                            </template>
                                            <template x-for="o in r.offices.filter(x => x.final)" :key="o.key">
                                                <td class="border-l border-slate-100 px-1 py-3 text-center dark:border-slate-800">
                                                    <span :title="o.title + (r.ready_for_head ? '' : ' — awaiting the preceding offices')" class="inline-block h-6.5 w-6.5 text-sm leading-6.5" :style="'color:' + o.mark_color" x-text="o.mark"></span>
                                                </td>
                                            </template>
                                            <td class="px-5 py-3 text-right">
                                                <div class="inline-flex items-center gap-2.5">
                                                    <span class="block h-1.5 w-14 flex-none overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                                        <span class="block h-1.5 rounded-full" :style="'width:' + r.percent + '%;background:' + r.bar_color"></span>
                                                    </span>
                                                    <span class="whitespace-nowrap text-[11px] tabular-nums text-slate-500" x-text="r.progress_label"></span>
                                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold" :style="'background:' + r.state_bg + ';color:' + r.state_fg" x-text="r.state"></span>
                                                </div>
                                                <template x-if="r.ready_for_head && r.state !== 'CLEARED'">
                                                    <div class="mt-1 text-[10px] font-semibold text-[#0d4c8f]">Ready for School Head sign-off</div>
                                                </template>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-5 py-3 dark:border-slate-800">
                            <span class="text-[11px] text-slate-400" x-text="clearanceCountLabel"></span>
                            <span class="text-[11px] text-slate-400">
                                <span x-text="clearanceStats.cleared"></span> cleared &middot;
                                <span x-text="clearanceStats.pending"></span> pending &middot;
                                <span x-text="clearanceStats.on_hold"></span> on hold &middot;
                                <span x-text="clearanceStats.ready_for_head"></span> ready for the School Head
                            </span>
                        </div>
                        <div x-show="!clearanceVisible.length" x-cloak class="px-5 py-9 text-center text-[12.5px] text-slate-400">
                            <template x-if="!clearanceData.rows.length">
                                <div>No learners are enrolled for this school year yet. The matrix fills as the Registrar enrolls and sections them.</div>
                            </template>
                            <template x-if="clearanceData.rows.length">
                                <div>No learners match these filters.</div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- ---------- Clearance detail drawer ----------
                     Read-only: the specific status, reason, remarks, sign-off
                     date and responsible user for every office. --}}
                <div x-show="clearanceOpenId" x-cloak class="fixed inset-0 z-70 flex items-center justify-center bg-slate-900/45 p-4" @click.self="closeClearance()">
                    <div class="max-h-[88vh] w-full max-w-150 overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <template x-if="clearanceDrawer">
                            <div class="flex max-h-[88vh] flex-col">
                                <div class="flex items-start gap-3.5 border-b border-slate-100 px-6 py-5 dark:border-slate-800">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[15px] font-bold text-slate-900 dark:text-slate-100" x-text="clearanceDrawer.name"></div>
                                        <div class="mt-0.5 text-[12px] text-slate-400">
                                            <span x-text="clearanceDrawer.student_no"></span> &middot;
                                            <span x-text="clearanceDrawer.level_label"></span> &middot;
                                            <span x-text="clearanceDrawer.cycle.cycle_label"></span>
                                        </div>
                                    </div>
                                    <span class="flex-none rounded-full px-2.5 py-1 text-[10.5px] font-bold" :style="'background:' + clearanceDrawer.state_bg + ';color:' + clearanceDrawer.state_fg" x-text="clearanceDrawer.progress_label + ' — ' + clearanceDrawer.state"></span>
                                    <button @click="closeClearance()" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-transparent text-slate-400">
                                        <iconify-icon icon="solar:close-circle-linear" width="19"></iconify-icon>
                                    </button>
                                </div>

                                <div class="nsb flex-1 overflow-y-auto px-6 py-5">
                                    <div class="mb-3 flex items-center gap-2">
                                        <span class="text-[10px] font-bold uppercase tracking-[.07em] text-slate-400">The <span x-text="clearancePrecedingCount"></span> preceding offices</span>
                                        <span class="h-px flex-1 bg-slate-100 dark:bg-slate-800"></span>
                                        <span class="text-[11px] font-bold" :style="'color:' + (clearanceDrawer.ready_for_head ? '#15803d' : '#c2410c')" x-text="clearanceDrawer.preceding_label"></span>
                                    </div>

                                    <div class="flex flex-col gap-2">
                                        <template x-for="o in clearanceDrawer.offices.filter(x => !x.final)" :key="o.key">
                                            <div class="rounded-[10px] border border-slate-200 px-3.5 py-3 dark:border-slate-800">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="o.label"></span>
                                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold"
                                                          :style="'background:' + (o.cleared ? '#dcfce7' : (o.held ? '#fee2e2' : '#f1f5f9')) + ';color:' + (o.cleared ? '#15803d' : (o.held ? '#b91c1c' : '#64748b'))"
                                                          x-text="o.cleared ? 'Cleared' : (o.held ? 'On hold' : 'Awaiting sign-off')"></span>
                                                    <span class="flex-1"></span>
                                                    <span class="text-[10.5px] text-slate-400" x-show="o.signed_at" x-text="o.signed_at"></span>
                                                </div>
                                                <div class="mt-1 text-[11.5px] leading-relaxed" :style="'color:' + (o.held ? '#b91c1c' : '#64748b')"
                                                     x-text="o.reason || o.remarks || (o.cleared ? 'No remarks recorded.' : 'This office has not answered yet.')"></div>
                                                {{-- "Signed by" only against an actual sign-off. A row
                                                     that is held or reverted still carries whoever last
                                                     wrote to it, and calling that a signature would put a
                                                     name against a clearance nobody gave. --}}
                                                <div class="mt-1 text-[10.5px] text-slate-400" x-show="o.signed_by">
                                                    Signed by <span class="font-semibold" x-text="o.signed_by"></span>
                                                </div>
                                                <div class="mt-1 text-[10.5px] text-slate-400" x-show="o.updated_by">
                                                    Last updated by <span class="font-semibold" x-text="o.updated_by"></span><span x-show="o.updated_at"> &middot; <span x-text="o.updated_at"></span></span>
                                                </div>
                                            </div>
                                        </template>
                                    </div>

                                    <div class="mb-3 mt-5 flex items-center gap-2">
                                        <span class="text-[10px] font-bold uppercase tracking-[.07em] text-[#0d4c8f]">Final sign-off</span>
                                        <span class="h-px flex-1 bg-[#dbeafe]"></span>
                                    </div>

                                    <template x-for="o in clearanceDrawer.offices.filter(x => x.final)" :key="o.key">
                                        <div class="rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-3.5 py-3">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-[12.5px] font-bold text-[#0d4c8f]" x-text="o.label"></span>
                                                <span class="rounded-full bg-[#0d4c8f] px-2 py-0.5 text-[9.5px] font-bold uppercase tracking-wide text-white">Final Sign-Off</span>
                                                <span class="flex-1"></span>
                                                <span class="text-[10.5px] text-slate-500" x-show="o.signed_at" x-text="o.signed_at"></span>
                                            </div>
                                            <div class="mt-1 text-[11.5px] leading-relaxed text-[#1e3a5f]"
                                                 x-text="o.cleared
                                                    ? (o.remarks || 'Clearance complete.')
                                                    : (clearanceDrawer.ready_for_head
                                                        ? 'All ' + clearancePrecedingCount + ' preceding offices have cleared — awaiting the School Head signature.'
                                                        : 'Not yet eligible: ' + clearanceDrawer.offices.filter(x => !x.final && !x.cleared).map(x => x.label).join(', ') + ' still to clear.')"></div>
                                            <div class="mt-1 text-[10.5px] text-slate-500" x-show="o.signed_by">
                                                Signed by <span class="font-semibold" x-text="o.signed_by"></span>
                                            </div>
                                            <div class="mt-1 text-[10.5px] text-slate-500" x-show="o.updated_by">
                                                Last updated by <span class="font-semibold" x-text="o.updated_by"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="flex items-start gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-6 py-3.5 dark:border-slate-800 dark:bg-slate-950">
                                    <iconify-icon icon="solar:info-circle-linear" width="14" class="mt-0.5 flex-none text-slate-400"></iconify-icon>
                                    <div class="text-[10.5px] leading-relaxed text-slate-500">Each office signs its own clearance from its own portal — this view is the Registrar's consolidation of what they have recorded, and updates as they do. Senior High learners clear once per term — three times a school year; everyone else clears once, for the whole year.</div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- ================= DOCUMENT REQUESTS ================= --}}
                <x-panel-loader
                    when="activeTab === 'requests' && loadingTab('requests')"
                    failed="activeTab === 'requests' && failedTab('requests')"
                    retry="retryTab('requests')"
                    label="Loading document requests…"
                    note="Learner requests, plus the outbound and inbound record transfers."
                    :rows="7"
                />

                <div x-show="activeTab === 'requests' && !loadingTab('requests')" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex gap-1.5 border-b border-slate-200 px-5.5 dark:border-slate-800">
                        @foreach ($reqTabs as $ti => $tl)
                            <button @click="reqTab = {{ $ti }}" :class="reqTab === {{ $ti }} ? 'text-[#0d4c8f] border-[#0d4c8f]' : 'text-slate-400 border-transparent'" class="mx-2 border-b-[2.5px] bg-transparent px-1 py-3.5 text-xs font-semibold">{{ $tl }}</button>
                        @endforeach
                    </div>

                    {{-- Tab 0: Learner Requests — filed by families from their own portals --}}
                    <template x-if="reqTab === 0">
                        <div>
                            <div class="relative flex flex-wrap items-center justify-between gap-3.5 border-b border-slate-100 px-5.5 py-4 dark:border-slate-800">
                                <div class="min-w-65 flex-1 text-[11.5px] leading-relaxed text-slate-500">Requests submitted through the parent/student portal. Each document is gated by its own offices — not all seven — and releases as soon as those are signed, or on a recorded override.</div>
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <template x-for="f in lrqFilters" :key="f.key">
                                        <button @click="reqQFilter = f.key" :style="{ borderColor: reqQFilter === f.key ? '#0d4c8f' : (f.key === 'OnHold' ? '#fecaca' : '#e2e8f0'), background: reqQFilter === f.key ? '#0d4c8f' : '#fff', color: reqQFilter === f.key ? '#fff' : (f.key === 'OnHold' ? '#dc2626' : '#64748b') }" class="flex h-8 items-center gap-1.5 whitespace-nowrap rounded-lg border px-3 text-[11.5px] font-semibold"><span x-text="f.label"></span><span class="opacity-65" x-text="f.count"></span></button>
                                    </template>
                                    <button @click="toggleDocMatrix()" @mouseenter="docMatrixHover = true" @mouseleave="docMatrixHover = false" title="Document Access Matrix" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-[#0d4c8f] dark:bg-slate-800">
                                        <iconify-icon icon="solar:question-circle-bold" width="17"></iconify-icon>
                                    </button>
                                </div>
                                <x-registrar-doc-matrix />
                            </div>
                            <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-190 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-5.5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Student</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Requested Doc</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Date Req.</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Clearance Status</th>
                                        <th class="px-5.5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in lrqRows" :key="r.id">
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5.5 py-3">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300" x-text="r.learner"></span>
                                                    <span x-show="r.school_to_school" class="rounded-full bg-[#fee2e2] px-2 py-0.5 text-[9px] font-bold uppercase tracking-[.04em] text-[#b91c1c]">School-to-school</span>
                                                </div>
                                                <div class="text-[11px] text-slate-400" x-text="r.reference + ' · ' + r.sub"></div>
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="text-slate-600 dark:text-slate-400" x-text="r.doc"></div>
                                                <div class="text-[11px] text-slate-400" x-text="r.copies + (r.copies === 1 ? ' copy · ' : ' copies · ') + r.purpose"></div>
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-3 text-slate-500" x-text="r.date_req"></td>
                                            <td class="px-3 py-3">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <span class="h-1.75 w-1.75 flex-none rounded-full" :style="{ background: lrqStatus(r).dot }"></span>
                                                    <span class="font-semibold" :style="{ color: lrqStatus(r).fg }" x-text="lrqStatus(r).label"></span>
                                                </div>
                                                <div class="mt-0.5 max-w-70 text-[11px] text-slate-400" x-text="lrqStatus(r).sub"></div>
                                            </td>
                                            <td class="px-5.5 py-3 text-right">
                                                <div class="flex flex-col items-end gap-1.5">
                                                    {{-- SF10 never releases over the counter — it becomes an Inbound transfer. --}}
                                                    <template x-if="!r.closed && r.school_to_school">
                                                        <button @click="startLrqTransfer(r.id)" :disabled="docBusy || r.record_request_id" class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-[#bfdbfe] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] disabled:opacity-50 dark:bg-slate-800">
                                                            <iconify-icon icon="solar:transfer-horizontal-bold" width="12"></iconify-icon>
                                                            <span x-text="r.record_request_id ? 'Transfer opened' : 'Start school-to-school transfer'"></span>
                                                        </button>
                                                    </template>
                                                    <template x-if="!r.closed && !r.school_to_school && (r.blocked || r.waiting)">
                                                        <div class="flex flex-col items-end gap-1.5">
                                                            <button @click="openLrqHolds(r.id)" class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-[#fecaca] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#dc2626] dark:bg-slate-800"><iconify-icon icon="solar:danger-triangle-bold" width="12"></iconify-icon>View Holds</button>
                                                            <button @click="openLrqOverride(r.id)" class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-[#bfdbfe] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] dark:bg-slate-800"><iconify-icon icon="solar:shield-check-bold" width="12"></iconify-icon>Override &amp; Issue</button>
                                                            <button @click="openLrqNotify(r.id)" class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:chat-round-dots-bold" width="12"></iconify-icon>Notify Family</button>
                                                        </div>
                                                    </template>
                                                    <template x-if="!r.closed && r.releasable && r.status !== 'ready'">
                                                        <button @click="openLrqRelease(r.id)" class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-[#bbf7d0] bg-white px-2.5 py-1.5 text-[11px] font-bold text-[#16a34a] dark:bg-slate-800"><iconify-icon icon="solar:inbox-out-bold" width="12"></iconify-icon>Release Document</button>
                                                    </template>
                                                    <template x-if="r.status === 'ready'">
                                                        <button @click="markLrqClaimed(r.id)" :disabled="docBusy" class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] disabled:opacity-50 dark:bg-slate-800"><iconify-icon icon="solar:check-circle-bold" width="12"></iconify-icon>Mark claimed</button>
                                                    </template>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="!lrqRows.length">
                                        <tr><td colspan="5" class="px-5.5 py-10 text-center text-[12.5px] text-slate-400">No requests in this view.</td></tr>
                                    </template>
                                </tbody>
                            </table>
                            </div>
                        </div>
                    </template>

                    {{-- Tab 1: Outbound — MMSC requesting FROM another school --}}
                    <template x-if="reqTab === 1">
                        <div>
                            <div class="relative flex flex-wrap items-center justify-between gap-3.5 border-b border-slate-100 px-5.5 py-4 dark:border-slate-800">
                                <div class="min-w-55 flex-1 text-[11.5px] leading-relaxed text-slate-500">Records <strong>we</strong> are chasing from a previous school. This is what keeps a transferee on Temporarily Enrolled, so every follow-up is logged with its date and outcome.</div>
                                <div class="flex flex-none items-center gap-2.5">
                                    <span x-show="outboundOverdue" x-cloak class="rounded-full bg-[#fee2e2] px-2.5 py-1 text-[10.5px] font-bold text-[#b91c1c]" x-text="outboundOverdue + ' overdue'"></span>
                                    <button @click="toggleDocMatrix()" @mouseenter="docMatrixHover = true" @mouseleave="docMatrixHover = false" title="Document Access Matrix" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-[#0d4c8f] dark:bg-slate-800">
                                        <iconify-icon icon="solar:question-circle-bold" width="17"></iconify-icon>
                                    </button>
                                    <button @click="openNewOutbound()" class="flex flex-none items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white"><iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>New request</button>
                                </div>
                                <x-registrar-doc-matrix />
                            </div>
                            <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-190 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-5.5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Requested from</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Document</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Next follow-up</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Follow-ups</th>
                                        <th class="px-5.5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="o in outboundRows" :key="o.id">
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5.5 py-3">
                                                <div class="font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300" x-text="o.learner"></div>
                                                <div class="text-[11px] text-slate-400" x-text="o.reference + ' · ' + o.level"></div>
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="text-slate-600 dark:text-slate-400" x-text="o.school"></div>
                                                <div class="text-[11px] text-slate-400" x-text="o.contact"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="o.doc_line"></td>
                                            <td class="px-3 py-3">
                                                <div class="font-semibold" :style="{ color: o.overdue ? '#dc2626' : '#64748b' }" x-text="o.record_received_on ? 'Received ' + o.record_received_on : (o.next_followup || '—')"></div>
                                                <div class="text-[11px] text-slate-400" x-text="o.sent_on ? ('sent ' + o.sent_on + ' · ' + (o.days_elapsed ?? 0) + ' days ago') : 'not sent yet'"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="o.followups + '×'"></td>
                                            <td class="px-5.5 py-3 text-right">
                                                <div class="inline-flex flex-wrap items-center justify-end gap-2">
                                                    <span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" :style="{ background: o.chipBg, color: o.chipFg }" x-text="o.status_label"></span>
                                                    <template x-if="o.status === 'draft'">
                                                        <button @click="sendOutbound(o.id)" :disabled="docBusy" class="flex items-center gap-1.25 rounded-[7px] border border-[#bfdbfe] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] disabled:opacity-50 dark:bg-slate-800"><iconify-icon icon="solar:plain-bold" width="12"></iconify-icon>Send</button>
                                                    </template>
                                                    <template x-if="o.status !== 'draft' && !o.record_received_on">
                                                        <div class="inline-flex items-center gap-2">
                                                            <button @click="openFollowup(o.id)" class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:letter-bold" width="12"></iconify-icon>Follow up</button>
                                                            <button @click="openConfirmReceive(o.id)" class="flex items-center gap-1.25 rounded-[7px] border border-[#bbf7d0] bg-white px-2.5 py-1.5 text-[11px] font-bold text-[#16a34a] dark:bg-slate-800"><iconify-icon icon="solar:inbox-in-linear" width="12"></iconify-icon>Mark received</button>
                                                        </div>
                                                    </template>
                                                    <template x-if="o.record_received_on && o.status === 'received'">
                                                        <button @click="verifyOutbound(o.id)" :disabled="docBusy" class="flex items-center gap-1.25 rounded-[7px] border border-[#bbf7d0] bg-white px-2.5 py-1.5 text-[11px] font-bold text-[#16a34a] disabled:opacity-50 dark:bg-slate-800"><iconify-icon icon="solar:check-circle-bold" width="12"></iconify-icon>Verify record</button>
                                                    </template>
                                                    <template x-if="o.status === 'verified'">
                                                        <button @click="closeTransfer(o.id)" :disabled="docBusy" class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 disabled:opacity-50 dark:bg-slate-800">Close</button>
                                                    </template>
                                                    <a x-show="o.has_attachment" :href="'{{ url('registrar/record-transfers') }}/' + o.id + '/attachment'" target="_blank" class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] dark:bg-slate-800"><iconify-icon icon="solar:file-check-linear" width="12"></iconify-icon><span x-text="o.attachment_name || 'Attachment'"></span></a>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <template x-if="!outboundRows.length">
                                        <tr><td colspan="6" class="px-5.5 py-10 text-center text-[12.5px] text-slate-400">Nothing being chased right now.</td></tr>
                                    </template>
                                </tbody>
                            </table>
                            </div>
                        </div>
                    </template>

                    {{-- Tab 2: Inbound — another school requesting FROM MMSC --}}
                    <template x-if="reqTab === 2">
                        <div class="px-5.5 py-5">
                            <div class="relative mb-3.5 flex flex-wrap items-center justify-between gap-3.5">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <template x-for="f in inboundFilters" :key="f.key">
                                        <button @click="inboundFilter = f.key" :style="{ borderColor: inboundFilter === f.key ? '#0d4c8f' : (f.key === 'Blocked' ? '#fecaca' : '#e2e8f0'), background: inboundFilter === f.key ? '#0d4c8f' : '#fff', color: inboundFilter === f.key ? '#fff' : (f.key === 'Blocked' ? '#dc2626' : '#64748b') }" class="flex h-8 items-center gap-1.5 whitespace-nowrap rounded-lg border px-3 text-[11.5px] font-semibold"><span x-text="f.label"></span><span class="opacity-65" x-text="f.count"></span></button>
                                    </template>
                                    <button @click="toggleDocMatrix()" @mouseenter="docMatrixHover = true" @mouseleave="docMatrixHover = false" title="Document Access Matrix" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-[#0d4c8f] dark:bg-slate-800">
                                        <iconify-icon icon="solar:question-circle-bold" width="17"></iconify-icon>
                                    </button>
                                </div>
                                <button @click="openLogInbound()" class="flex flex-none items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white"><iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>Log Inbound Request</button>
                                <x-registrar-doc-matrix :school-to-school="true" />
                            </div>
                            <div class="flex flex-col gap-2.75">
                                <template x-for="i in inboundRows" :key="i.id">
                                    <div class="flex flex-wrap items-start gap-4 rounded-[10px] border p-4" :style="{ borderColor: i.blocked ? '#fecaca' : '#e2e8f0' }">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2.25">
                                                <span class="text-[13px] font-semibold uppercase tracking-wide text-slate-700 dark:text-slate-300" x-text="i.learner"></span>
                                                <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold" :style="{ background: i.chipBg, color: i.chipFg }" x-text="i.status_label"></span>
                                            </div>
                                            <div class="mt-0.75 text-[11.5px] text-slate-400"><span x-text="i.reference"></span> &middot; <span x-text="i.doc_line"></span> &middot; requested by <span x-text="i.school"></span> &middot; received <span x-text="i.received_on || '—'"></span></div>
                                            {{-- The hold is MMSC's own policy, and says so. DepEd's
                                                 transfer procedure imposes no such condition. --}}
                                            <div x-show="i.blocked" x-cloak class="mt-1 text-[11.5px] font-medium text-[#b91c1c]" x-text="i.hold_note"></div>
                                            <div x-show="!i.blocked && i.released_to" x-cloak class="mt-1 text-[11.5px] font-medium text-[#16a34a]" x-text="'Released to ' + i.released_to + ' via ' + (i.method || '—')"></div>
                                            <div x-show="!i.blocked && !i.released_to" x-cloak class="mt-1 text-[11.5px] font-medium text-slate-500">No outstanding hold — clear to release.</div>
                                        </div>
                                        <div class="flex flex-none flex-col items-end gap-2">
                                            <button @click="onInboundAction(i)" :disabled="docBusy || i.closed" class="whitespace-nowrap rounded-lg border px-3.5 py-2.25 text-xs font-semibold disabled:opacity-60" :style="{ borderColor: i.closed ? '#e2e8f0' : (i.blocked ? '#fecaca' : '#0d4c8f'), background: i.closed ? '#f8fafc' : (i.blocked ? '#fff' : '#0d4c8f'), color: i.closed ? '#94a3b8' : (i.blocked ? '#b91c1c' : '#fff') }" x-text="inboundActionLabel(i)"></button>
                                            <a x-show="i.has_attachment" :href="'{{ url('registrar/record-transfers') }}/' + i.id + '/attachment'" target="_blank" class="text-[11px] font-semibold text-[#0d4c8f] underline underline-offset-2">View request letter</a>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="inboundEmpty">
                                    <div class="py-6 text-center text-[12.5px] text-slate-400">No requests in this view.</div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Holds detail — which offices, and what each is owed --}}
                <div x-show="lrqHoldsOpen" x-cloak @click="lrqHoldsOpen = null" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="flex max-h-full w-120 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3.5 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100" x-text="lrqHoldsReq.learner"></div>
                                <div class="mt-0.75 text-[11.5px] text-slate-400">Requested: <span x-text="lrqHoldsReq.doc"></span></div>
                            </div>
                            <button @click="lrqHoldsOpen = null" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon></button>
                        </div>
                        <div class="nsb flex-1 overflow-y-auto px-5.5 py-4.5">
                            <div class="mb-3 flex items-start gap-2.5 rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-3">
                                <iconify-icon icon="solar:danger-triangle-bold" width="16" class="mt-0.25 flex-none text-[#dc2626]"></iconify-icon>
                                <div class="text-[11.5px] leading-relaxed text-[#7f1d1d]">Issuance is blocked until these are resolved, or a Registrar records an override.</div>
                            </div>
                            {{-- Every office this document depends on, including the
                                 ones already signed — the Registrar needs the whole
                                 picture, not just the failures. --}}
                            <div class="flex flex-col gap-2.25">
                                <template x-for="o in (lrqHoldsReq.offices || []).filter(x => x.required)" :key="o.key">
                                    <div class="flex items-start gap-2.5 rounded-[9px] border border-slate-200 px-3.25 py-2.75 dark:border-slate-700">
                                        <iconify-icon :icon="o.state === 'cleared' ? 'solar:check-circle-bold' : (o.state === 'on_hold' ? 'solar:danger-triangle-bold' : 'solar:clock-circle-bold')" width="16" class="mt-0.25 flex-none" :style="{ color: o.state === 'cleared' ? '#16a34a' : (o.state === 'on_hold' ? '#dc2626' : '#a16207') }"></iconify-icon>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="o.label"></span>
                                                <span class="rounded-full px-1.75 py-0.25 text-[9px] font-bold uppercase tracking-[.03em]" :style="{ background: o.state === 'cleared' ? '#dcfce7' : (o.state === 'on_hold' ? '#fee2e2' : '#fef3c7'), color: o.state === 'cleared' ? '#15803d' : (o.state === 'on_hold' ? '#b91c1c' : '#a16207') }" x-text="o.state_label"></span>
                                            </div>
                                            <div class="mt-0.5 text-[11.5px] leading-snug text-slate-500" x-text="o.reason || (o.state === 'cleared' ? 'Signed off.' : 'No response recorded yet.')"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <span class="text-[11px] text-slate-400">Overriding logs who authorised the exception.</span>
                            <button @click="openLrqOverrideFromHolds()" class="flex items-center gap-1.75 whitespace-nowrap rounded-lg border border-[#0d4c8f] bg-[#0d4c8f] px-3.5 py-2.25 text-[12.5px] font-semibold text-white"><iconify-icon icon="solar:shield-check-bold" width="15"></iconify-icon>Override &amp; Issue</button>
                        </div>
                    </div>
                </div>

                {{-- Override & Issue — an exception, and recorded as one --}}
                <div x-show="lrqOverrideOpen" x-cloak @click="lrqOverrideOpen = null" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Override &amp; issue</div>
                            <div class="mt-0.75 text-[11.5px] text-slate-400"><span x-text="lrqOverrideReq.doc"></span> — <span x-text="lrqOverrideReq.learner"></span></div>
                        </div>
                        <div class="flex flex-col gap-2.75 px-5.5 py-4.5">
                            <div class="text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-400">This bypasses the outstanding clearance on this document. The exception, your name and the holds being bypassed are all written to the audit log.</div>
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Reason for override</span>
                                <textarea x-model="lrqOverrideReason" rows="3" placeholder="e.g. School Head authorised release — scholarship deadline is tomorrow" class="resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            </label>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <button @click="lrqOverrideOpen = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="confirmLrqOverride()" :disabled="!lrqOverrideValid || docBusy" class="flex items-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] px-3.75 py-2.5 text-[12.5px] font-semibold text-white disabled:opacity-50"><iconify-icon icon="solar:shield-check-bold" width="15"></iconify-icon>Confirm override</button>
                        </div>
                    </div>
                </div>

                {{-- Notify the family --}}
                <div x-show="lrqNotifyOpen" x-cloak @click="lrqNotifyOpen = null" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Notify parent / guardian</div>
                            <div class="mt-0.75 text-[11.5px] text-slate-400"><span x-text="lrqNotifyReq.doc"></span> — <span x-text="lrqNotifyReq.learner"></span></div>
                        </div>
                        <div class="flex flex-col gap-2.75 px-5.5 py-4.5">
                            <div class="rounded-[10px] border border-slate-200 bg-[#f8fafc] px-3.5 py-3 dark:border-slate-700 dark:bg-slate-800">
                                <div class="flex items-center justify-between">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">To</span>
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300" x-text="lrqNotifyReq.guardian_email || 'Guardian on file'"></span>
                                </div>
                                <div class="mt-2 border-t border-dashed border-slate-200 pt-2 dark:border-slate-700">
                                    <textarea x-model="lrqNotifyMessage" rows="4" class="w-full resize-y border-none bg-transparent p-0 text-[12.5px] leading-relaxed text-slate-700 outline-none dark:text-slate-300"></textarea>
                                </div>
                            </div>
                            <div class="text-[11px] leading-relaxed text-slate-400">The email also names the offices currently holding this document, so the family knows what to settle.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <button @click="lrqNotifyOpen = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="confirmLrqNotify()" :disabled="docBusy" class="flex items-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] px-3.75 py-2.5 text-[12.5px] font-semibold text-white disabled:opacity-50"><iconify-icon icon="solar:letter-bold" width="15"></iconify-icon>Send message</button>
                        </div>
                    </div>
                </div>

                {{-- Release --}}
                <div x-show="lrqReleaseOpen" x-cloak @click="lrqReleaseOpen = null" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Release document</div>
                            <div class="mt-0.75 text-[11.5px] text-slate-400"><span x-text="lrqReleaseReq.doc"></span> — <span x-text="lrqReleaseReq.learner"></span></div>
                        </div>
                        <div class="flex flex-col gap-2.75 px-5.5 py-4.5">
                            <div class="text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-400">Marks the document ready and records who it is for. The family is emailed that it is waiting at the counter.</div>
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Released to</span>
                                <select x-model="lrqReleaseTo" class="h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <template x-for="t in lrqReleaseTargets" :key="t"><option :value="t" x-text="t"></option></template>
                                </select>
                            </label>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <button @click="lrqReleaseOpen = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="confirmLrqRelease()" :disabled="docBusy" class="flex items-center gap-1.75 rounded-lg border-none bg-[#16a34a] px-3.75 py-2.5 text-[12.5px] font-semibold text-white disabled:opacity-50"><iconify-icon icon="solar:inbox-out-bold" width="15"></iconify-icon>Release document</button>
                        </div>
                    </div>
                </div>

                {{-- New outbound request --}}
                {{-- z-[240], not the usual z-[200] tier: this modal is also
                     opened from the "Create SF10 Request" button inside the
                     Student Records drawer (z-[220]), and needs to render
                     above it rather than silently behind it. --}}
                <div x-show="newOutboundOpen" x-cloak @click="closeNewOutbound()" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="flex max-h-full w-130 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3.5 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100">New records request</div>
                                <div class="mt-0.75 text-[11.5px] text-slate-400">We are asking a previous school for a joining learner's records</div>
                            </div>
                            <button @click="closeNewOutbound()" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon></button>
                        </div>
                        <div class="nsb flex flex-1 flex-col gap-3.5 overflow-y-auto px-5.5 py-5">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label class="flex min-w-0 flex-col gap-1.25">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Learner</span>
                                    <select x-model="noLearner" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        <template x-for="l in transferLearners" :key="l.id"><option :value="l.id" x-text="l.label"></option></template>
                                    </select>
                                </label>
                                <label class="flex min-w-0 flex-col gap-1.25">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Reason for request</span>
                                    <select x-model="noReason" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        <template x-for="r in outboundReasons" :key="r"><option :value="r" x-text="r"></option></template>
                                    </select>
                                </label>
                            </div>
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Previous school</span>
                                <input x-model="noSchool" placeholder="e.g. St. Jerome Academy" class="h-9.5 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </label>
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">School address</span>
                                <input x-model="noAddress" placeholder="Optional" class="h-9.5 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </label>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <label class="flex min-w-0 flex-col gap-1.25">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Contact person</span>
                                    <input x-model="noContact" placeholder="Their registrar" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </label>
                                <label class="flex min-w-0 flex-col gap-1.25">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Official email</span>
                                    <input type="email" x-model="noEmail" placeholder="registrar@school.edu.ph" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </label>
                                <label class="flex min-w-0 flex-col gap-1.25">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Telephone</span>
                                    <input x-model="noPhone" placeholder="Optional" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </label>
                            </div>
                            <div class="flex flex-col gap-1.75">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Documents requested</span>
                                <div class="grid grid-cols-1 gap-1.75 sm:grid-cols-2">
                                    <template x-for="(label, key) in transferDocOptions" :key="key">
                                        <button @click="toggleNoDoc(key)" class="flex items-center gap-2 rounded-lg border px-2.75 py-2.25 text-left" :style="{ borderColor: noDocs[key] ? '#0d4c8f' : '#e2e8f0', background: noDocs[key] ? '#eff6ff' : '#fff' }">
                                            <iconify-icon :icon="noDocs[key] ? 'solar:check-square-bold' : 'solar:stop-linear'" width="15" class="flex-none" :style="{ color: noDocs[key] ? '#0d4c8f' : '#cbd5e1' }"></iconify-icon>
                                            <span class="text-xs font-medium text-slate-700 dark:text-slate-300" x-text="label"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Transmittal</span>
                                <select x-model="noMethod" class="h-9.5 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <template x-for="(label, key) in transferMethods" :key="key"><option :value="key" x-text="label"></option></template>
                                </select>
                            </label>
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Notes (optional)</span>
                                <textarea x-model="noNote" rows="2" placeholder="e.g. Parent already informed; follow up after Aug 5" class="resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            </label>
                            {{-- The follow-up clock starts from despatch, so a letter
                                 still in drafts must not have the system chasing a
                                 school nobody has written to. --}}
                            <button @click="noSendNow = !noSendNow" class="flex items-center gap-2.25 py-0.5 text-left">
                                <iconify-icon :icon="noSendNow ? 'solar:check-square-bold' : 'solar:stop-linear'" width="16" class="flex-none" :style="{ color: noSendNow ? '#0d4c8f' : '#cbd5e1' }"></iconify-icon>
                                <span class="text-xs text-slate-600 dark:text-slate-400">Send now and start the follow-up clock</span>
                            </button>
                            <div class="flex items-start gap-2.5 rounded-[10px] border border-[#dbeafe] bg-[#eff6ff] px-3.5 py-3">
                                <iconify-icon icon="solar:info-circle-bold" width="16" class="mt-0.25 flex-none text-[#0d4c8f]"></iconify-icon>
                                <div class="text-[11.5px] leading-relaxed text-slate-600">MMSC tracks this request and its follow-ups. You still send it through the transmittal method above. The learner stays <strong class="text-slate-700">Temporarily Enrolled</strong> until the records arrive.</div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <button @click="closeNewOutbound()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="createNewOutbound()" :disabled="!noValid || docBusy" class="flex items-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] px-3.75 py-2.5 text-[12.5px] font-semibold text-white disabled:opacity-50"><iconify-icon icon="solar:file-text-bold" width="15"></iconify-icon><span x-text="noSubmitLabel"></span></button>
                        </div>
                    </div>
                </div>

                {{-- Follow-up log --}}
                <div x-show="followupOf" x-cloak @click="closeFollowup()" class="fixed inset-0 z-[200] flex justify-end bg-slate-900/55">
                    <div @click.stop class="flex h-full w-130 max-w-full flex-col bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3.5 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <iconify-icon icon="solar:letter-bold" width="16" class="text-[#0d4c8f]"></iconify-icon>
                                    <span class="text-[11px] font-bold uppercase tracking-[.06em] text-slate-400">Records request</span>
                                </div>
                                <div class="mt-1 text-[14.5px] font-bold text-slate-900 dark:text-slate-100" x-text="followupRow.learner"></div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400"><span x-text="followupRow.doc_line"></span> · requested from <span x-text="followupRow.school"></span></div>
                            </div>
                            <button @click="closeFollowup()" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon></button>
                        </div>
                        <div class="nsb flex flex-1 flex-col gap-5 overflow-y-auto px-5.5 py-5">
                            <div>
                                <div class="mb-2.25 flex items-center justify-between">
                                    <div class="text-[10.5px] font-bold uppercase tracking-[.05em] text-slate-400">Communication timeline</div>
                                    <span class="text-[11px] text-slate-400" x-text="(followupRow.days_elapsed ?? 0) + ' days elapsed'"></span>
                                </div>
                                <div class="flex flex-col">
                                    <template x-for="(ev, idx) in (followupRow.timeline || [])" :key="idx">
                                        <div class="flex gap-2.75">
                                            <div class="flex flex-none flex-col items-center">
                                                <span class="mt-1 h-2.25 w-2.25 flex-none rounded-full bg-[#0d4c8f]"></span>
                                                <span x-show="idx < (followupRow.timeline || []).length - 1" class="w-0.5 flex-1 bg-slate-200"></span>
                                            </div>
                                            <div class="min-w-0 pb-4">
                                                <div class="text-xs font-semibold text-slate-700 dark:text-slate-300" x-text="ev.label"></div>
                                                <div class="mt-0.5 text-[11px] text-slate-400">
                                                    <span x-text="ev.date"></span>
                                                    <span x-show="ev.channel" x-text="' · ' + ev.channel"></span>
                                                    <span x-show="ev.outcome" x-text="' · ' + ev.outcome"></span>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <div class="rounded-[10px] border border-slate-200 px-3.5 py-3.5 dark:border-slate-700">
                                <div class="mb-2.25 text-[10.5px] font-bold uppercase tracking-[.05em] text-slate-400">Log a follow-up</div>
                                <div class="flex flex-col gap-2.5">
                                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-semibold text-slate-500">Channel</span>
                                            <select x-model="fuChannel" class="h-9 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option>Email</option><option>Phone</option><option>In person</option><option>Courier</option><option>DepEd LIS</option>
                                            </select>
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-semibold text-slate-500">Outcome</span>
                                            <input x-model="fuOutcome" placeholder="e.g. Promised by Friday" class="h-9 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                    </div>
                                    <textarea x-model="fuNote" rows="2" placeholder="What happened, so the next person picking this up knows where it stands" class="resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                                    <button @click="logFollowup()" :disabled="!fuValid || docBusy" class="self-end rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white disabled:opacity-50">Log follow-up</button>
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-end border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <button @click="closeFollowup()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Close</button>
                        </div>
                    </div>
                </div>

                {{-- Mark received --}}
                <div x-show="confirmReceiveOf" x-cloak @click="closeConfirmReceive()" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Mark record received</div>
                            <div class="mt-0.75 text-[11.5px] text-slate-400"><span x-text="confirmReceiveRow.doc_line"></span> — <span x-text="confirmReceiveRow.learner"></span></div>
                        </div>
                        <div class="flex flex-col gap-2.75 px-5.5 py-4.5">
                            <div class="text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-400">Receiving and verifying are separate: this records that the record arrived. You confirm it is complete and for the right learner afterwards.</div>
                            <label @dragover.prevent="recvDragOver = true" @dragleave="recvDragOver = false" @drop="onRecvDrop($event)" class="flex cursor-pointer flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Scan (optional)</span>
                                <div class="flex items-center gap-2.5 rounded-[9px] border-[1.5px] border-dashed px-3.5 py-3.5" :style="{ borderColor: recvDragOver ? '#0d4c8f' : '#e2e8f0', background: recvDragOver ? '#eff6ff' : '#f8fafc' }">
                                    <iconify-icon :icon="recvFile ? 'solar:file-check-bold' : 'solar:upload-minimalistic-bold'" width="18" class="flex-none" :style="{ color: recvFile ? '#16a34a' : '#94a3b8' }"></iconify-icon>
                                    <div class="min-w-0 flex-1 truncate text-xs text-slate-600 dark:text-slate-400" x-text="recvFile ? recvFile.name : 'Drop a PDF or image here, or click to choose'"></div>
                                    <button x-show="recvFile" @click="clearRecvFile($event)" class="flex h-6 w-6 flex-none items-center justify-center rounded-md border-none bg-[#fee2e2] text-[#dc2626]"><iconify-icon icon="solar:close-circle-linear" width="13"></iconify-icon></button>
                                </div>
                                <input type="file" @change="onRecvFile($event)" class="hidden">
                            </label>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <button @click="closeConfirmReceive()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="doConfirmReceive()" :disabled="docBusy" class="flex items-center gap-1.75 rounded-lg border-none bg-[#16a34a] px-3.75 py-2.5 text-[12.5px] font-semibold text-white disabled:opacity-50"><iconify-icon icon="solar:inbox-in-linear" width="15"></iconify-icon>Mark received</button>
                        </div>
                    </div>
                </div>

                {{-- Log inbound request --}}
                <div x-show="logInboundOpen" x-cloak @click="closeLogInbound()" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="flex max-h-full w-130 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3.5 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Log Inbound Request</div>
                                <div class="mt-0.75 text-[11.5px] text-slate-400">A request letter or email received from another school</div>
                            </div>
                            <button @click="closeLogInbound()" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon></button>
                        </div>
                        <div class="nsb flex flex-1 flex-col gap-3.5 overflow-y-auto px-5.5 py-5">
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Learner</span>
                                <select x-model="liLearner" class="h-9.5 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <template x-for="l in transferLearners" :key="l.id"><option :value="l.id" x-text="l.label"></option></template>
                                </select>
                            </label>
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Requesting school</span>
                                <input x-model="liSchool" placeholder="e.g. Dasmariñas East Integrated HS" class="h-9.5 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </label>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <label class="flex min-w-0 flex-col gap-1.25">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Contact person</span>
                                    <input x-model="liContact" placeholder="Optional" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </label>
                                <label class="flex min-w-0 flex-col gap-1.25">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Official email</span>
                                    <input type="email" x-model="liEmail" placeholder="Optional" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </label>
                                <label class="flex min-w-0 flex-col gap-1.25">
                                    <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Telephone</span>
                                    <input x-model="liPhone" placeholder="Optional" class="h-9.5 w-full min-w-0 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </label>
                            </div>
                            <div class="flex flex-col gap-1.75">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Document(s) requested</span>
                                <template x-for="(label, key) in transferDocOptions" :key="key">
                                    <button @click="toggleLiDoc(key)" class="flex items-center gap-2.25 py-0.5 text-left">
                                        <iconify-icon :icon="liDocs[key] ? 'solar:check-square-bold' : 'solar:stop-linear'" width="16" class="flex-none" :style="{ color: liDocs[key] ? '#0d4c8f' : '#cbd5e1' }"></iconify-icon>
                                        <span class="text-[12.5px] text-slate-700 dark:text-slate-300" x-text="label"></span>
                                    </button>
                                </template>
                            </div>
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Date received</span>
                                <input type="date" x-model="liDate" class="h-9.5 max-w-55 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </label>
                            {{-- Required, not optional: releasing a permanent record on a
                                 phone call leaves nothing on file to show why it went out. --}}
                            <label class="flex cursor-pointer flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Official request letter <span class="text-[#dc2626]">*</span></span>
                                <div class="flex items-center gap-2.5 rounded-[9px] border-[1.5px] border-dashed border-slate-200 bg-[#f8fafc] px-3.5 py-3.5 dark:border-slate-700 dark:bg-slate-800">
                                    <iconify-icon :icon="liFile ? 'solar:file-check-bold' : 'solar:upload-minimalistic-bold'" width="18" class="flex-none" :style="{ color: liFile ? '#16a34a' : '#94a3b8' }"></iconify-icon>
                                    <div class="min-w-0 flex-1 truncate text-xs text-slate-600 dark:text-slate-400" x-text="liFile ? liFile.name : 'Attach the letter or email (PDF or image)'"></div>
                                    <button x-show="liFile" @click="clearLiFile($event)" class="flex h-6 w-6 flex-none items-center justify-center rounded-md border-none bg-[#fee2e2] text-[#dc2626]"><iconify-icon icon="solar:close-circle-linear" width="13"></iconify-icon></button>
                                </div>
                                <input type="file" @change="onLiFile($event)" class="hidden">
                            </label>
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Notes (optional)</span>
                                <textarea x-model="liNote" rows="2" class="resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            </label>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <button @click="closeLogInbound()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="createLogInbound()" :disabled="!liValid || docBusy" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-bold text-white disabled:opacity-50">Log Request</button>
                        </div>
                    </div>
                </div>

                {{-- Log release --}}
                <div x-show="sf10ReleaseOpen" x-cloak @click="closeSf10Release()" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="flex max-h-full w-115 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3.5 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Log release — <span x-text="sf10ReleaseRow.learner"></span></div>
                                <div class="mt-0.75 text-[11.5px] text-slate-400">Requested by <span x-text="sf10ReleaseRow.school"></span> · <span x-text="sf10ReleaseRow.doc_line"></span></div>
                            </div>
                            <button @click="closeSf10Release()" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon></button>
                        </div>
                        <div class="nsb flex flex-1 flex-col gap-3.5 overflow-y-auto px-5.5 py-5">
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Dispatch method <span class="text-[#dc2626]">*</span></span>
                                <select x-model="srMethod" class="h-9.5 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <template x-for="(label, key) in transferMethods" :key="key"><option :value="key" x-text="label"></option></template>
                                </select>
                            </label>
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Released to / tracking <span class="text-[#dc2626]">*</span></span>
                                <input x-model="srReleasedTo" placeholder="e.g. Mrs. Elena Uy (Mother), or LBC #123456" class="h-9.5 rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </label>
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-[.06em] text-slate-400">Note (optional)</span>
                                <textarea x-model="srNote" rows="2" class="resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            </label>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <button @click="closeSf10Release()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="confirmSf10Release()" :disabled="!srValid || docBusy" class="rounded-lg border-none bg-[#16a34a] px-4 py-2.5 text-[12.5px] font-bold text-white disabled:opacity-50">Confirm &amp; mark released</button>
                        </div>
                    </div>
                </div>

                {{-- Why this transfer is held --}}
                <div x-show="clearHoldOpen" x-cloak @click="clearHoldOpen = null" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Release on hold — <span x-text="clearHoldInfo.learner"></span></div>
                            <div class="mt-0.75 text-[11.5px] text-slate-400">MMSC institutional policy, not a DepEd condition</div>
                        </div>
                        <div class="flex flex-col gap-2.75 px-5.5 py-4.5">
                            <div class="text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-400" x-text="clearHoldInfo.note"></div>
                            <template x-for="o in clearHoldInfo.offices" :key="o">
                                <div class="flex items-center gap-2.5 rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.25 py-2.5">
                                    <iconify-icon icon="solar:danger-triangle-bold" width="15" class="flex-none text-[#dc2626]"></iconify-icon>
                                    <span class="text-[12px] font-semibold text-[#991b1b]" x-text="o"></span>
                                </div>
                            </template>
                            <div class="text-[11px] leading-relaxed text-slate-400">Art. XIII of the Manual of Regulations for Private Schools permits a private school to withhold transfer credentials for an unsettled financial or property obligation. The hold lifts automatically once the office clears the learner.</div>
                        </div>
                        <div class="flex justify-end border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <button @click="clearHoldOpen = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Close</button>
                        </div>
                    </div>
                </div>

                {{-- Change requirement modal --}}
                <div x-show="reqModalOpen" x-cloak @click="reqModalOpen = false" class="fixed inset-0 z-[260] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-105 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#eff6ff]"><iconify-icon icon="solar:document-text-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Change Requirement</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Barangay Clearance</div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3.5 px-5 py-4">
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Status</div>
                                <div class="flex gap-2">
                                    <button @click="reqModalReq = true" :class="reqModalReq ? 'border-[#b91c1c] bg-[#fee2e2] text-[#b91c1c]' : 'border-slate-200 bg-white text-slate-500'" class="flex-1 rounded-lg border-[1.5px] py-2.25 text-xs font-semibold">Required</button>
                                    <button @click="reqModalReq = false" :class="!reqModalReq ? 'border-slate-600 bg-slate-100 text-slate-700' : 'border-slate-200 bg-white text-slate-500'" class="flex-1 rounded-lg border-[1.5px] py-2.25 text-xs font-semibold">Optional</button>
                                </div>
                            </div>
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Applies to</div>
                                <select class="h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    @foreach (['All learners', 'New', 'Transferee', 'Balik-Aral', 'Senior High', 'Voucher recipients'] as $w)
                                        <option value="{{ $w }}">{{ $w }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="text-[11px] leading-relaxed text-slate-400">Marking a document optional removes it from the Admission Review completeness ratio.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="reqModalOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="reqModalOpen = false" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Save changes</button>
                        </div>
                    </div>
                </div>

                {{-- ================= YEAR-END & ROLLOVER ================= --}}
                {{-- ================= YEAR-END & ROLLOVER =================
                     Four steps, in the order the year actually resolves.

                     There is NO "Close-Out" gate and no subject clearance
                     anywhere on this screen. The mockup this replaces gated the
                     whole year-end on subject clearance reaching 100% — MMSC has
                     no Subject Teacher role, so that measured something the
                     system cannot produce, and an unreturned library book could
                     stall an entire grade's academic close-out.

                     The three cards below are the three separate questions, and
                     they never gate each other: a learner can be Promoted with a
                     balance outstanding, and the screen says so.              --}}
                <x-panel-loader
                    when="activeTab === 'eosy' && yeBusy && !yeLoaded"
                    label="Building the year-end board…"
                    note="Academic results, clearance, and a preview of the rollover."
                    :rows="6"
                />

                <div x-show="activeTab === 'eosy' && !(yeBusy && !yeLoaded)" x-cloak x-effect="activeTab === 'eosy' && loadYearEnd()">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-3.5 flex items-center justify-between gap-2.5">
                                <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-[#eff6ff]">
                                    <iconify-icon icon="solar:medal-ribbons-star-bold" width="21" style="color:#1d4ed8"></iconify-icon>
                                </div>
                                <div class="text-right">
                                    <div class="text-[22px] font-bold leading-none text-slate-900 dark:text-slate-100"><span x-text="ye.results.percent"></span>%</div>
                                    <div class="mt-0.5 text-[11px] text-slate-400"><span x-text="ye.results.recorded"></span> / <span x-text="ye.results.total"></span></div>
                                </div>
                            </div>
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Academic results</div>
                            <div class="mt-1 text-xs leading-relaxed text-slate-500">Did the learner pass academically?</div>
                            <div class="my-3 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-1.5 rounded-full bg-[#1d4ed8]" :style="'width:' + ye.results.percent + '%'"></div>
                            </div>
                            <div class="text-[10.5px] leading-relaxed text-slate-400">Owner: Class Adviser → Registrar<br>Outcome: Promoted / Conditional / Retained</div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-3.5 flex items-center justify-between gap-2.5">
                                <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-[#f0fdf4]">
                                    <iconify-icon icon="solar:clipboard-check-bold" width="21" style="color:#16a34a"></iconify-icon>
                                </div>
                                <div class="text-right">
                                    <div class="text-[22px] font-bold leading-none text-slate-900 dark:text-slate-100"><span x-text="ye.clearance.percent"></span>%</div>
                                    <div class="mt-0.5 text-[11px] text-slate-400"><span x-text="ye.clearance.complete"></span> / <span x-text="ye.clearance.total"></span></div>
                                </div>
                            </div>
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Clearance</div>
                            <div class="mt-1 text-xs leading-relaxed text-slate-500">Does the learner still owe the school anything?</div>
                            <div class="my-3 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-1.5 rounded-full bg-[#16a34a]" :style="'width:' + ye.clearance.percent + '%'"></div>
                            </div>
                            <div class="text-[10.5px] leading-relaxed text-slate-400">Owner: the six offices → School Head<br>Does not affect promotion</div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-3.5 flex items-center justify-between gap-2.5">
                                <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg bg-[#fffbeb]">
                                    <iconify-icon icon="solar:restart-square-bold" width="21" style="color:#d97706"></iconify-icon>
                                </div>
                                <div class="text-right">
                                    <div class="text-[22px] font-bold leading-none text-slate-900 dark:text-slate-100" x-text="ye.stats.enrolled"></div>
                                    <div class="mt-0.5 text-[11px] text-slate-400">of <span x-text="ye.stats.candidates"></span> candidates</div>
                                </div>
                            </div>
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Next-year enrollment</div>
                            <div class="mt-1 text-xs leading-relaxed text-slate-500">Is the family returning, and are they clear?</div>
                            <div class="my-3 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div class="h-1.5 rounded-full bg-[#d97706]" :style="'width:' + (ye.stats.candidates ? Math.round(ye.stats.enrolled / ye.stats.candidates * 100) : 0) + '%'"></div>
                            </div>
                            <div class="text-[10.5px] leading-relaxed text-slate-400">Owner: Family → Registrar<br>Outcome: Enrolled for <span x-text="ye.to_academic_year"></span></div>
                        </div>
                    </div>

                    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <div class="nsb flex items-center gap-2 overflow-x-auto border-b border-slate-200 bg-[#fafbfc] px-5.5 py-4 dark:border-slate-800 dark:bg-slate-800/40">
                            <template x-for="(label, i) in yeTabs" :key="label">
                                <button @click="yeTab = i + 1"
                                        class="flex flex-none items-center gap-2.25 rounded-lg border-none bg-transparent px-2.5 py-1.5">
                                    <span :class="yeTab === i + 1 ? 'bg-[#0d4c8f] border-[#0d4c8f] text-white' : (yeTab > i + 1 ? 'bg-[#dcfce7] border-[#bbf7d0] text-[#15803d]' : 'bg-white border-slate-200 text-slate-400')"
                                          class="flex h-6.5 w-6.5 flex-none items-center justify-center rounded-full border-2 text-[11px] font-bold" x-text="i + 1"></span>
                                    <span :class="yeTab === i + 1 ? 'text-[#0d4c8f]' : 'text-slate-500'" class="whitespace-nowrap text-xs font-semibold" x-text="label"></span>
                                </button>
                            </template>
                        </div>

                        {{-- ---------- 1. PROMOTION ---------- --}}
                        <template x-if="yeTab === 1">
                            <div class="flex flex-col gap-4 p-5.5">
                                <div class="flex flex-wrap items-start gap-3 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4 py-3.5">
                                    <iconify-icon icon="solar:info-circle-bold" width="17" class="mt-0.25 flex-none text-[#1d4ed8]"></iconify-icon>
                                    <p class="m-0 min-w-50 flex-1 text-[12px] leading-relaxed text-[#1e40af]">
                                        Promotion is decided from the academic results the Class Adviser submitted and nothing else — an outstanding balance or an unreturned book never changes whether a learner passed. <strong>SF5 is generated from those approved records</strong>, never retyped.
                                    </p>
                                </div>

                                <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
                                    <div class="nsb overflow-x-auto">
                                    <table class="w-full min-w-165 border-collapse text-[12.5px]">
                                        <thead>
                                            <tr class="border-b border-slate-200 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                                <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Section</th>
                                                <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Adviser</th>
                                                <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Results recorded</th>
                                                <th class="px-4.5 py-3 text-right text-[10.5px] font-bold uppercase tracking-wide text-slate-400">SF5</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <template x-for="s in ye.sections" :key="s.id">
                                                <tr class="border-b border-slate-100 dark:border-slate-800">
                                                    <td class="px-4.5 py-3.5 font-semibold text-slate-900 dark:text-slate-100" x-text="s.name"></td>
                                                    <td class="px-4.5 py-3.5 text-slate-500" x-text="s.adviser"></td>
                                                    <td class="px-4.5 py-3.5">
                                                        <div class="flex items-center gap-2.5">
                                                            <div class="h-1.5 w-24 flex-none overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                                                <div class="h-full rounded-full" :class="s.complete ? 'bg-[#16a34a]' : 'bg-[#f59e0b]'" :style="'width:' + s.percent + '%'"></div>
                                                            </div>
                                                            <span class="tabular-nums text-[11.5px] text-slate-500"><span x-text="s.recorded"></span> / <span x-text="s.learners"></span></span>
                                                        </div>
                                                    </td>
                                                    <td class="px-4.5 py-3.5 text-right">
                                                        <a :href="s.can_export_sf5 ? ('{{ url('registrar/year-end/sections') }}/' + s.id + '/sf5') : '#'"
                                                           @click="if (!s.can_export_sf5) { $event.preventDefault(); flash('No results recorded for this section yet — SF5 would be a form of empty rows.'); }"
                                                           :class="s.can_export_sf5 ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white' : 'border-slate-200 bg-white text-slate-300 cursor-not-allowed'"
                                                           class="inline-flex items-center gap-1.5 rounded-[7px] border px-3 py-1.75 text-[11.5px] font-semibold no-underline">
                                                            <iconify-icon icon="solar:file-download-bold" width="14"></iconify-icon>Generate SF5
                                                        </a>
                                                    </td>
                                                </tr>
                                            </template>
                                            <tr x-show="!ye.sections.length">
                                                <td colspan="4" class="py-10 text-center text-[12.5px] text-slate-400">No finalized sections with learners this school year.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    </div>
                                </div>

                                {{-- Awaiting a result. The adviser's job, named so
                                     the Registrar knows who to chase. --}}
                                <template x-if="ye.results.pending">
                                    <div x-init="if (!Object.keys(yeAwaitOpen).length && yeAwaitingGroups.length) yeAwaitOpen[yeAwaitingGroups[0].section] = { open: true, all: false }"
                                         class="rounded-xl border border-amber-200 bg-white px-4 py-4 dark:border-slate-700 dark:bg-slate-900">
                                        <div class="-mx-4 -mt-4 flex flex-col gap-2 rounded-t-xl border-b border-amber-100 bg-amber-50 px-4 py-3 dark:border-slate-800 dark:bg-amber-950/30 sm:flex-row sm:items-center sm:justify-between">
                                            <div class="flex min-w-0 items-center gap-2 text-[12.5px] font-bold text-amber-900 dark:text-amber-200">
                                                <iconify-icon icon="solar:danger-triangle-bold" width="16" class="shrink-0 text-amber-600 dark:text-amber-400"></iconify-icon>
                                                <span x-text="ye.results.pending + ' learner(s) still have no end-of-year result'"></span>
                                            </div>
                                            <div class="shrink-0 text-[11px] font-semibold text-amber-800 dark:text-amber-300"
                                                 x-text="yeAwaitingGroups.length + ' section' + (yeAwaitingGroups.length === 1 ? '' : 's') + ' affected'"></div>
                                        </div>
                                        <label class="relative mt-3 block">
                                            <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                            <input x-model="yeAwaitQuery" type="search" placeholder="Search learners by name"
                                                   class="w-full rounded-lg border border-slate-200 bg-white py-2 pl-8 pr-3 text-[11.5px] text-slate-700 placeholder:text-slate-400 focus:border-amber-400 focus:ring-2 focus:ring-amber-200 focus:outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                        </label>
                                        <div class="mt-3 overflow-hidden rounded-lg border border-slate-100 bg-white dark:border-slate-800 dark:bg-slate-900">
                                            <template x-for="group in yeAwaitingGroups" :key="group.section">
                                                <div class="min-w-0 border-t border-slate-100 bg-white first:border-t-0 dark:border-slate-800 dark:bg-slate-900">
                                                    <button type="button"
                                                            @click="yeAwaitOpen[group.section] = { open: !(yeAwaitOpen[group.section]?.open || false), all: yeAwaitOpen[group.section]?.all || false }"
                                                            :aria-expanded="yeAwaitQuery.trim() || (yeAwaitOpen[group.section] && yeAwaitOpen[group.section].open) ? 'true' : 'false'"
                                                            class="flex w-full min-w-0 flex-col gap-2 p-2 text-left hover:bg-amber-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 focus-visible:ring-inset sm:flex-row sm:items-center sm:justify-between dark:bg-slate-900 dark:hover:bg-slate-800">
                                                        <div class="min-w-0 flex-1">
                                                            <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
                                                                <iconify-icon icon="solar:alt-arrow-down-bold" width="12"
                                                                              :class="yeAwaitQuery.trim() || (yeAwaitOpen[group.section] && yeAwaitOpen[group.section].open) ? 'rotate-180' : ''"
                                                                              class="shrink-0 text-slate-400 transition-transform"></iconify-icon>
                                                                <span class="min-w-0 truncate text-[11.5px] font-bold text-slate-900 dark:text-slate-100" x-text="group.section"></span>
                                                                <span class="text-[10.5px]"
                                                                      :class="group.adviser === 'No adviser' ? 'text-slate-400 italic' : 'text-slate-600 dark:text-slate-300'"
                                                                      x-text="group.adviser"></span>
                                                            </div>
                                                            <div class="mt-1.5 flex items-center gap-2 pl-5">
                                                                <div class="h-1 w-20 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700">
                                                                    <div class="h-full min-w-[2px] rounded-full"
                                                                         :class="group.recorded === group.total ? 'bg-emerald-500' : 'bg-amber-500'"
                                                                         :style="'width:' + group.percent + '%'"></div>
                                                                </div>
                                                                <span class="text-[10px] text-slate-500 dark:text-slate-400"><span x-text="group.recorded"></span> / <span x-text="group.total"></span> recorded</span>
                                                            </div>
                                                        </div>
                                                        <span class="shrink-0 self-start rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800 sm:self-center dark:bg-amber-900/40 dark:text-amber-200">
                                                            <span x-text="yeAwaitQuery.trim() ? group.learners.length + ' match' + (group.learners.length === 1 ? '' : 'es') : group.missing + ' of ' + group.total + ' missing'"></span>
                                                        </span>
                                                    </button>
                                                    <div x-show="yeAwaitQuery.trim() || (yeAwaitOpen[group.section] && yeAwaitOpen[group.section].open)"
                                                         class="grid grid-cols-1 border-t border-slate-100 sm:grid-cols-2 xl:grid-cols-3 dark:border-slate-800">
                                                        <template x-for="a in group.learners.slice(0, yeAwaitOpen[group.section]?.all ? group.learners.length : 12)"
                                                                  :key="a.student_id">
                                                            <button type="button" @click="openRecord(a.student_id)" :title="a.displayName"
                                                                    class="flex min-w-0 items-center gap-2 truncate p-2 text-left text-[11.5px] font-medium text-slate-700 hover:bg-amber-50 hover:text-[#0d4c8f] dark:text-slate-200 dark:hover:bg-slate-800">
                                                                <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-amber-400"></span>
                                                                <span class="truncate" x-text="a.displayName"></span>
                                                            </button>
                                                        </template>
                                                        <button type="button"
                                                                x-show="group.learners.length > 12"
                                                                @click="yeAwaitOpen[group.section] = { open: yeAwaitOpen[group.section]?.open || false, all: !(yeAwaitOpen[group.section]?.all || false) }"
                                                                class="p-2 text-left text-[11px] font-semibold text-amber-800 hover:bg-amber-50 dark:text-amber-300 dark:hover:bg-slate-800"
                                                                x-text="yeAwaitOpen[group.section]?.all ? 'Show less' : 'Show all ' + group.learners.length">
                                                        </button>
                                                    </div>
                                                </div>
                                            </template>
                                            <div x-show="yeAwaitQuery.trim() && !yeAwaitingGroups.length"
                                                 class="p-4 text-center text-[11.5px] text-slate-500 dark:text-slate-400">No learners match your search.</div>
                                        </div>
                                        <div class="mt-2.5 flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                            <iconify-icon icon="solar:info-circle-linear" width="14" class="shrink-0"></iconify-icon>
                                            <span>The Class Adviser encodes and submits these; the rollover holds them back until they exist.</span>
                                        </div>
dsdasda                                    </div>
                                </template>

                                {{-- Remedial: an exception branch, never a step
                                     everybody passes through. Three learners in
                                     remediation must not hold up four hundred. --}}
                                <template x-if="ye.remedial.length">
                                    <div class="rounded-xl border border-[#fecaca] bg-[#fef2f2] px-5 py-4">
                                        <div class="flex items-center gap-2.5">
                                            <iconify-icon icon="solar:refresh-circle-bold" width="17" class="text-[#dc2626]"></iconify-icon>
                                            <div class="text-[12.5px] font-bold text-[#991b1b]">Remedial queue — <span x-text="ye.remedial.length"></span> Conditionally Promoted</div>
                                        </div>
                                        <p class="m-0 mt-1.5 max-w-170 text-[11.5px] leading-relaxed text-[#991b1b]">
                                            Their next grade is unknown until remediation resolves, so the rollover creates no candidacy for them — deliberately, rather than guessing at a child's placement. Record the remedial outcome on each learner's record, then rerun the rollover.
                                        </p>
                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                            <template x-for="r in ye.remedial" :key="r.student_id">
                                                <button @click="openRecord(r.student_id)" class="cursor-pointer rounded-full border border-[#fecaca] bg-white px-2.25 py-0.75 text-[10.5px] text-[#b91c1c]">
                                                    <span x-text="r.name"></span> · <span x-text="r.grade"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- ---------- 2. CLEARANCE ---------- --}}
                        <template x-if="yeTab === 2">
                            <div class="flex flex-col gap-4 p-5.5">
                                <div class="flex flex-wrap items-start gap-3 rounded-[10px] border border-[#bfdbfe] bg-[#eff6ff] px-4 py-3.5">
                                    <iconify-icon icon="solar:info-circle-bold" width="17" class="mt-0.25 flex-none text-[#1d4ed8]"></iconify-icon>
                                    <p class="m-0 min-w-50 flex-1 text-[12px] leading-relaxed text-[#1e40af]">
                                        Read-only. Each office signs its own row on its own screen and the <strong>Clearance Sign-Off</strong> tab consolidates them — year-end only needs to know how many learners are clear and who is holding the rest. <strong>Clearance never blocks a promotion</strong>; it blocks the next-year enrollment on the Confirmation step.
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 gap-4 lg:grid-cols-[300px_1fr]">
                                    <div class="rounded-xl border border-slate-200 p-5 dark:border-slate-800">
                                        <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Fully cleared</div>
                                        <div class="mt-1 text-[26px] font-bold text-[#15803d]"><span x-text="ye.clearance.complete"></span> <span class="text-[15px] font-semibold text-slate-400">/ <span x-text="ye.clearance.total"></span></span></div>
                                        <div class="mt-3.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Learners held, by office</div>
                                        <div class="mt-2 flex flex-col gap-1.5">
                                            <template x-for="o in ye.clearance.by_office" :key="o.office">
                                                <div class="flex items-center justify-between gap-2 text-[12px]">
                                                    <span class="text-slate-600 dark:text-slate-300" x-text="o.office"></span>
                                                    <span class="rounded-full bg-[#fee2e2] px-2 py-0.5 text-[10.5px] font-bold text-[#b91c1c]" x-text="o.learners"></span>
                                                </div>
                                            </template>
                                            <div x-show="!ye.clearance.by_office.length" class="text-[11.5px] text-slate-400">No office is holding anybody.</div>
                                        </div>
                                        <button @click="activeTab = 'clearance'" class="mt-4 flex h-8.5 w-full items-center justify-center gap-1.75 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-[#0d4c8f] dark:bg-slate-800">
                                            Open Clearance Sign-Off <iconify-icon icon="solar:arrow-right-linear" width="13"></iconify-icon>
                                        </button>
                                    </div>

                                    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
                                        <div class="border-b border-slate-100 px-4.5 py-3.5 dark:border-slate-800">
                                            <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Exceptions</div>
                                            <div class="mt-0.5 text-[11px] text-slate-400">Learners an office is holding, and which office</div>
                                        </div>
                                        <template x-for="e in ye.clearance.exceptions" :key="e.student_id">
                                            <div class="flex flex-wrap items-center gap-3 border-b border-slate-100 px-4.5 py-3 last:border-b-0 dark:border-slate-800">
                                                <button @click="openRecord(e.student_id)" class="min-w-40 flex-1 cursor-pointer border-none bg-transparent p-0 text-left">
                                                    <div class="text-[12.5px] font-medium text-slate-700 hover:text-[#0d4c8f] dark:text-slate-200" x-text="e.name"></div>
                                                    <div class="mt-0.25 text-[11px] text-slate-400" x-text="e.section"></div>
                                                </button>
                                                <div class="flex flex-none flex-wrap gap-1.25">
                                                    <template x-for="o in e.offices" :key="o">
                                                        <span class="rounded-full bg-[#fef2f2] px-2 py-0.5 text-[10px] font-bold text-[#b91c1c]" x-text="o"></span>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                        <div x-show="!ye.clearance.exceptions.length" class="py-10 text-center text-[12.5px] text-slate-400">Nobody is being held.</div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        {{-- ---------- 3. ROLLOVER ---------- --}}
                        <template x-if="yeTab === 3">
                            <div class="flex flex-col gap-4 p-5.5">
                                <div class="flex flex-wrap items-center justify-between gap-3.5 rounded-xl border border-slate-200 bg-[#fafbfc] px-5 py-4 dark:border-slate-800 dark:bg-slate-800/40">
                                    <div class="min-w-60">
                                        <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">
                                            <span x-text="ye.academic_year"></span> → <span x-text="ye.to_academic_year"></span>
                                        </div>
                                        <div class="mt-0.5 text-[11.5px] text-slate-500">
                                            Creates a <strong>candidacy</strong> per learner — not an enrollment. Nothing is written to next year's register, and no section is assigned.
                                        </div>
                                    </div>
                                    <button @click="runRollover()" :disabled="yeBusy || !ye.preview.created_count"
                                            :class="ye.preview.created_count && !yeBusy ? 'bg-[#0d4c8f] text-white cursor-pointer' : 'bg-slate-100 text-slate-300 cursor-not-allowed dark:bg-slate-800'"
                                            class="flex h-9.5 flex-none items-center gap-2 rounded-lg border-none px-4 text-[12.5px] font-bold">
                                        <iconify-icon icon="solar:restart-square-bold" width="15"></iconify-icon>
                                        Run rollover (<span x-text="ye.preview.created_count"></span>)
                                    </button>
                                </div>

                                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                                    <div class="overflow-hidden rounded-xl border border-[#bbf7d0]">
                                        <div class="border-b border-[#bbf7d0] bg-[#f0fdf4] px-4.5 py-3">
                                            <div class="text-[12.5px] font-bold text-[#15803d]"><span x-text="ye.preview.created_count"></span> would be created</div>
                                            <div class="mt-0.5 text-[11px] text-[#166534]">This is a preview — it writes nothing.</div>
                                        </div>
                                        <div class="nsb max-h-90 overflow-y-auto">
                                            <template x-for="c in ye.preview.created" :key="c.student_id">
                                                <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-4.5 py-2.5 last:border-b-0 dark:border-slate-800">
                                                    <span class="min-w-40 flex-1 text-[12px] text-slate-700 dark:text-slate-200" x-text="c.name"></span>
                                                    <span class="text-[11px] text-slate-400"><span x-text="c.from"></span> → <strong class="text-[#0d4c8f]" x-text="c.to"></strong></span>
                                                    <span x-show="c.needs_strand_choice" class="rounded-full bg-[#fef3c7] px-2 py-0.5 text-[9.5px] font-bold text-[#a16207]">NEEDS STRAND</span>
                                                </div>
                                            </template>
                                            <div x-show="!ye.preview.created.length" class="py-8 text-center text-[11.5px] text-slate-400">Nothing to roll over yet.</div>
                                        </div>
                                    </div>

                                    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
                                        <div class="border-b border-slate-100 bg-[#f8fafc] px-4.5 py-3 dark:border-slate-800 dark:bg-slate-800">
                                            <div class="text-[12.5px] font-bold text-slate-700 dark:text-slate-200"><span x-text="ye.preview.skipped_count"></span> held back</div>
                                            <div class="mt-0.5 text-[11px] text-slate-400">Each one names why</div>
                                        </div>
                                        <div class="nsb max-h-90 overflow-y-auto">
                                            <template x-for="s in ye.preview.skipped" :key="s.student_id">
                                                <div class="border-b border-slate-100 px-4.5 py-2.5 last:border-b-0 dark:border-slate-800">
                                                    <div class="text-[12px] text-slate-700 dark:text-slate-200" x-text="s.name"></div>
                                                    <div class="mt-0.25 text-[11px] text-slate-400" x-text="s.reason"></div>
                                                </div>
                                            </template>
                                            <div x-show="!ye.preview.skipped.length" class="py-8 text-center text-[11.5px] text-slate-400">Nobody held back.</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="rounded-[10px] border border-[#fde68a] bg-[#fffbeb] px-4 py-3 text-[11.5px] leading-relaxed text-[#92400e]">
                                    <strong>Grade 10 does not roll into "Grade 11 — same section".</strong> Senior High streams by track and strand and only the family chooses, so those candidacies are created without one and cannot be finalized until the family picks in their portal.
                                </div>
                            </div>
                        </template>

                        {{-- ---------- 4. CONFIRMATION ---------- --}}
                        <template x-if="yeTab === 4">
                            <div class="flex flex-col gap-4 p-5.5">
                                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                    <div class="rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-800">
                                        <div class="text-[19px] font-bold text-[#a16207]" x-text="ye.stats.awaiting_family"></div>
                                        <div class="mt-0.25 text-[11px] font-medium text-slate-500">Awaiting family</div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-800">
                                        <div class="text-[19px] font-bold text-[#1d4ed8]" x-text="ye.stats.confirmed"></div>
                                        <div class="mt-0.25 text-[11px] font-medium text-slate-500">Intent confirmed</div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-800">
                                        <div class="text-[19px] font-bold text-[#15803d]" x-text="ye.stats.ready_to_enrol"></div>
                                        <div class="mt-0.25 text-[11px] font-medium text-slate-500">Ready to enrol</div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 px-4 py-3 dark:border-slate-800">
                                        <div class="text-[19px] font-bold text-slate-500" x-text="ye.stats.declined"></div>
                                        <div class="mt-0.25 text-[11px] font-medium text-slate-500">Not returning</div>
                                    </div>
                                </div>

                                <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
                                    <div class="nsb overflow-x-auto">
                                    <table class="w-full min-w-190 border-collapse text-[12.5px]">
                                        <thead>
                                            <tr class="border-b border-slate-200 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                                <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Learner</th>
                                                <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Next year</th>
                                                <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Family</th>
                                                <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Outstanding</th>
                                                <th class="px-4.5 py-3 text-right text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <template x-for="c in ye.candidates" :key="c.id">
                                                <tr class="border-b border-slate-100 dark:border-slate-800">
                                                    <td class="px-4.5 py-3.5">
                                                        <div class="font-semibold text-slate-900 dark:text-slate-100" x-text="c.name"></div>
                                                        <div class="mt-0.25 text-[11px] text-slate-400"><span x-text="c.student_no"></span> · <span x-text="c.outcome"></span></div>
                                                    </td>
                                                    <td class="px-4.5 py-3.5">
                                                        <span class="text-slate-600 dark:text-slate-300" x-text="c.destination"></span>
                                                        <span x-show="c.needs_strand_choice && !c.strand" class="ml-1.5 rounded-full bg-[#fef3c7] px-1.75 py-0.25 text-[9.5px] font-bold text-[#a16207]">NO STRAND</span>
                                                    </td>
                                                    <td class="px-4.5 py-3.5">
                                                        <span class="rounded-full px-2.25 py-0.75 text-[10px] font-bold" :style="{ background: c.status_bg, color: c.status_fg }" x-text="c.status_label"></span>
                                                    </td>
                                                    <td class="max-w-55 px-4.5 py-3.5">
                                                        <div x-show="c.clearance_holds.length" class="flex flex-wrap gap-1">
                                                            <template x-for="o in c.clearance_holds" :key="o">
                                                                <span class="rounded-full bg-[#fef2f2] px-1.75 py-0.25 text-[9.5px] font-bold text-[#b91c1c]" x-text="o"></span>
                                                            </template>
                                                        </div>
                                                        <span x-show="!c.clearance_holds.length" class="text-[11.5px] text-[#15803d]">Clear</span>
                                                    </td>
                                                    <td class="px-4.5 py-3.5">
                                                        <div class="flex justify-end gap-1.75">
                                                            <button x-show="c.status === 'candidate' || c.status === 'intent_confirmed'"
                                                                    @click="openFinalize(c)"
                                                                    :disabled="!c.ready"
                                                                    :title="c.ready ? 'Enrol for ' + ye.to_academic_year : c.blockers.join('; ')"
                                                                    :class="c.ready ? 'border-none bg-[#16a34a] text-white cursor-pointer' : 'border border-slate-200 bg-white text-slate-300 cursor-not-allowed dark:bg-slate-800'"
                                                                    class="rounded-[7px] px-3 py-1.75 text-[11.5px] font-semibold">Enrol</button>
                                                            <span x-show="c.status === 'enrolled'" class="rounded-[7px] bg-[#dcfce7] px-3 py-1.75 text-[11.5px] font-semibold text-[#15803d]">Enrolled</span>
                                                        </div>
                                                    </td>
                                                </tr>
                                            </template>
                                            <tr x-show="!ye.candidates.length">
                                                <td colspan="5" class="py-10 text-center text-[12.5px] text-slate-400">No candidacies yet — run the rollover on the previous step.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Finalize next-year enrollment. Clearance is re-read live by
                     the endpoint, so this dialog's own view of it is a courtesy
                     — a hold raised since the page loaded still stops it. --}}
                <div x-show="yeFinalizeOf" x-cloak @click="yeFinalizeOf = null" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/45 p-3 sm:p-5">
                    <div @click.stop class="w-125 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <template x-if="yeFinalizeOf">
                        <div>
                            <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                                <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dcfce7]">
                                    <iconify-icon icon="solar:verified-check-bold" width="18" class="text-[#16a34a]"></iconify-icon>
                                </div>
                                <div>
                                    <div class="text-[14.5px] font-bold text-slate-900 dark:text-slate-100">Enrol for <span x-text="ye.to_academic_year"></span></div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="yeFinalizeOf.name + ' · ' + yeFinalizeOf.destination"></div>
                                </div>
                            </div>
                            <div class="flex flex-col gap-3.5 px-5.5 py-4.5">
                                <div x-show="yeFinalizeOf.clearance_holds.length" x-cloak class="rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3.5 py-3">
                                    <div class="text-[12px] font-bold text-[#991b1b]">Still held by: <span x-text="yeFinalizeOf.clearance_holds.join(', ')"></span></div>
                                    <label class="mt-2.5 flex items-start gap-2 text-[11.5px] text-[#991b1b]">
                                        <input type="checkbox" x-model="yeOverride" class="mt-0.5">
                                        <span>Enrol anyway — this is an authorised exception and is recorded as one.</span>
                                    </label>
                                    <textarea x-show="yeOverride" x-model="yeOverrideReason" rows="2" placeholder="Reason (at least 10 characters)"
                                              class="mt-2 w-full resize-y rounded-lg border border-[#fecaca] bg-white px-2.75 py-2 text-[12px] text-slate-800 outline-none"></textarea>
                                </div>

                                <label class="flex flex-col gap-1.25">
                                    <span class="text-[11px] font-semibold text-slate-500">Next year's section <span class="font-normal text-slate-400">(optional — can be assigned later in Sectioning)</span></span>
                                    <input x-model="yeSectionId" type="number" placeholder="Section ID, or leave blank"
                                           class="h-9 rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                    <span class="text-[10.5px] text-slate-400">Next year has usually not been sectioned yet, so this is normally left blank.</span>
                                </label>

                                <div x-show="yeError" x-cloak class="rounded-lg bg-[#fef2f2] px-3 py-2.5 text-[11.5px] font-medium text-[#b91c1c]" x-text="yeError"></div>
                            </div>
                            <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5.5 py-3.5 dark:bg-slate-800/40">
                                <button @click="yeFinalizeOf = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                                <button @click="doFinalize()" :disabled="yeBusy" class="rounded-lg border-none bg-[#16a34a] px-4 py-2.5 text-[12.5px] font-bold text-white">Enrol</button>
                            </div>
                        </div>
                        </template>
                    </div>
                </div>

                {{-- ================= SETTINGS =================
                     Five sections. SETTINGS DEFINES RULES AND PERFORMS NO
                     OPERATION — nothing on this screen enrols a learner,
                     assesses a peso, or clears an office. It records when the
                     year runs, when each window is open, what documents are
                     asked for, and which notices go out; the Registrar,
                     Adviser, Accounting and family modules read those answers
                     and do their own work.

                     Deliberately absent, and not coming back: fee/discount/
                     surcharge rules (Accounting owns money), a financial
                     tolerance for re-enrollment (MMSC has approved no such
                     policy), and a global "block enrollment on missing SF10"
                     switch (that is a per-learner record question). --}}
                <x-panel-loader
                    when="activeTab === 'settings' && loadingTab('settings')"
                    failed="activeTab === 'settings' && failedTab('settings')"
                    retry="retryTab('settings')"
                    label="Loading school settings…"
                    note="School year, enrollment windows, requirements and notifications."
                    :rows="6"
                />

                <div x-show="activeTab === 'settings' && !loadingTab('settings')" class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900 lg:min-h-130 lg:flex-row" style="max-height:calc(100vh - 160px)">
                    <div class="nsb flex flex-none gap-0.5 overflow-x-auto border-b border-slate-100 bg-[#fafbfc] p-2.5 dark:border-slate-800 dark:bg-slate-950 lg:w-61 lg:flex-col lg:overflow-y-auto lg:overflow-x-visible lg:border-b-0 lg:border-r lg:p-3.5">
                        @foreach ($setTabs as $ti => $tl)
                            <button @click="setTab = {{ $ti + 1 }}" :class="setTab === {{ $ti + 1 }} ? 'bg-[#eff6ff] text-[#0d4c8f]' : 'bg-transparent text-slate-500'" class="w-full flex-none whitespace-nowrap rounded-lg px-3 py-2.5 text-left text-[12.5px] font-semibold lg:whitespace-normal">{{ $tl }}</button>
                        @endforeach

                        <div class="mt-auto hidden rounded-[10px] border border-slate-200 bg-white p-3 lg:block dark:border-slate-800 dark:bg-slate-900">
                            <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">What Settings does</div>
                            <p class="m-0 mt-1.5 text-[10.5px] leading-relaxed text-slate-500">Defines the school's rules. The Registrar, Adviser, Accounting and family screens read them — money, clearance and enrollment decisions stay with the offices that own them.</p>
                        </div>
                    </div>

                    <div class="nsb min-w-0 flex-1 overflow-y-auto">

                        {{-- ---------- 1. SCHOOL YEAR & TERMS ---------- --}}
                        <template x-if="setTab === 1">
                            <div class="p-5.5">
                                <div x-show="!setData.has_active" x-cloak class="mb-5 flex items-start gap-3 rounded-xl border border-[#fed7aa] bg-[#fff7ed] p-4">
                                    <iconify-icon icon="solar:info-circle-bold" width="18" class="mt-0.5 flex-none text-[#c2410c]"></iconify-icon>
                                    <div>
                                        <div class="text-[12.5px] font-semibold text-[#9a3412]">No active school year is set</div>
                                        <p class="m-0 mt-0.5 text-[11.5px] leading-relaxed text-[#c2410c]">The system is running on the configured default (<strong x-text="setData.config_year"></strong>). Activate a year below to make Settings the source instead.</p>
                                    </div>
                                </div>

                                {{-- The years, with the active one first --}}
                                <div class="mb-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <template x-for="y in setData.years" :key="y.id">
                                        <div class="rounded-[10px] border p-4.5" :class="y.id === setData.active_year_id ? 'border-[#bbf7d0] bg-[#f0fdf4]' : 'border-slate-200 dark:border-slate-800'">
                                            <div class="flex items-start justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="text-base font-bold text-slate-900 dark:text-slate-100" x-text="y.label"></span>
                                                        <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold" :style="{ background: y.status_bg, color: y.status_fg }" x-text="y.status_label.toUpperCase()"></span>
                                                    </div>
                                                    <div class="mt-1.5 text-[11.5px] text-slate-500">
                                                        <span x-text="y.range_label"></span>
                                                        <span x-show="y.weeks" x-text="' · ' + y.weeks + ' school weeks'"></span>
                                                    </div>
                                                    <div x-show="!y.has_term_calendar" x-cloak class="mt-1 text-[11px] text-[#a16207]">Term dates not set — Senior High screens will say the term is unconfirmed.</div>
                                                </div>
                                            </div>
                                            <div class="mt-3 flex flex-wrap gap-1.5">
                                                <button @click="setSelectYear(y.id)" :class="setYear && setYear.id === y.id ? 'border-[#0d4c8f] text-[#0d4c8f]' : 'border-slate-200 text-slate-500'" class="rounded-[7px] border bg-white px-3 py-1.5 text-[11.5px] font-semibold dark:bg-slate-800">Edit calendar</button>
                                                <button x-show="y.id !== setData.active_year_id && y.status !== 'closed'" @click="setActivateOf = y" class="rounded-[7px] border-none bg-[#0d4c8f] px-3 py-1.5 text-[11.5px] font-semibold text-white">Make active</button>
                                                <button x-show="y.id !== setData.active_year_id && y.status === 'planning'" @click="setYearStatus(y, 'closed')" class="rounded-[7px] border border-slate-200 bg-white px-3 py-1.5 text-[11.5px] font-semibold text-slate-500 dark:bg-slate-800">Close</button>
                                                <button x-show="y.status === 'closed'" @click="setYearStatus(y, 'planning')" class="rounded-[7px] border border-slate-200 bg-white px-3 py-1.5 text-[11.5px] font-semibold text-slate-500 dark:bg-slate-800">Reopen as planning</button>
                                            </div>
                                        </div>
                                    </template>

                                    {{-- Add the next year --}}
                                    <div class="rounded-[10px] border border-dashed border-slate-300 p-4.5 dark:border-slate-700">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Add a school year</div>
                                        <p class="m-0 mb-2.5 mt-1 text-[11px] leading-relaxed text-slate-400">Created in Planning. It changes nothing until you make it active.</p>
                                        <div class="flex gap-2">
                                            <input x-model="setNewYear" :placeholder="setYear ? setYear.next_academic_year : '2027-2028'" class="min-w-0 flex-1 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            <button @click="setAddYear()" :disabled="setBusy || !setNewYear.trim()" :class="setBusy || !setNewYear.trim() ? 'opacity-50' : ''" class="flex-none rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Add</button>
                                        </div>
                                        <div x-show="setErr('academic_year')" x-cloak class="mt-1.5 text-[11px] text-[#dc2626]" x-text="setErr('academic_year')"></div>
                                    </div>
                                </div>

                                {{-- Calendar for the selected year --}}
                                <template x-if="setYear">
                                    <div class="rounded-xl border border-slate-200 p-4.5 dark:border-slate-800">
                                        <div class="mb-1 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Calendar — <span x-text="setYear.label"></span></div>
                                        <p class="m-0 mb-4 text-[11.5px] leading-relaxed text-slate-500">
                                            Term dates apply to Senior High only (<span x-text="setData.term_based_grades.join(' and ')"></span>), which finalizes three times a school year. Everything below finalizes once, at the end of the year — so <strong>Term 3 ends when the school year does</strong> and is not asked for twice.
                                        </p>

                                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                            <label class="min-w-0">
                                                <span class="mb-1 block text-[11px] font-semibold text-slate-500">School year starts</span>
                                                <input type="date" x-model="setCal.starts_on" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <span x-show="setErr('starts_on')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="setErr('starts_on')"></span>
                                            </label>
                                            <label class="min-w-0">
                                                <span class="mb-1 block text-[11px] font-semibold text-slate-500">School year ends <span class="font-normal text-slate-400">· also ends Term 3</span></span>
                                                <input type="date" x-model="setCal.ends_on" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <span x-show="setErr('ends_on')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="setErr('ends_on')"></span>
                                            </label>
                                            <label class="min-w-0">
                                                <span class="mb-1 block text-[11px] font-semibold text-slate-500">Term 1 ends</span>
                                                <input type="date" x-model="setCal.term_1_ends_on" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <span x-show="setErr('term_1_ends_on')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="setErr('term_1_ends_on')"></span>
                                            </label>
                                            <label class="min-w-0">
                                                <span class="mb-1 block text-[11px] font-semibold text-slate-500">Term 2 ends</span>
                                                <input type="date" x-model="setCal.term_2_ends_on" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <span x-show="setErr('term_2_ends_on')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="setErr('term_2_ends_on')"></span>
                                            </label>
                                            <label class="min-w-0">
                                                <span class="mb-1 block text-[11px] font-semibold text-slate-500">End-of-year opens</span>
                                                <input type="date" x-model="setCal.eosy_starts_on" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <span x-show="setErr('eosy_starts_on')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="setErr('eosy_starts_on')"></span>
                                            </label>
                                            <label class="min-w-0">
                                                <span class="mb-1 block text-[11px] font-semibold text-slate-500">End-of-year closes</span>
                                                <input type="date" x-model="setCal.eosy_ends_on" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <span x-show="setErr('eosy_ends_on')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="setErr('eosy_ends_on')"></span>
                                            </label>
                                        </div>

                                        <div class="mt-3.5 flex items-center gap-2.5">
                                            <button @click="setSaveCalendar()" :disabled="setBusy" :class="setBusy ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Save calendar</button>
                                            <span class="text-[11px] text-slate-400">End-of-year dates say when the work happens. They lock nothing — Year-End &amp; Rollover has its own workflow.</span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- ---------- 2. ONSITE SCHEDULING ---------- --}}
                        <template x-if="setTab === 2">
                            <div class="p-5.5">
                                <div class="mb-4">
                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Onsite Scheduling</div>
                                    <p class="m-0 mt-1 text-[11.5px] leading-relaxed text-slate-500">The start and end dates define the available scheduling period. Applicants are assigned to working days in that range after the lead-time cutoff. Optional date-specific overrides can change capacity, close a date, or allow a non-working day. Existing appointments remain historical when future settings change.</p>
                                </div>
                                <template x-if="setData.onsite">
                                    <div>
                                        <div class="grid grid-cols-1 gap-3.5 rounded-xl border border-slate-200 p-4.5 sm:grid-cols-3 dark:border-slate-800">
                                            <label><span class="mb-1 block text-[11px] font-semibold text-slate-500">Scheduling period starts</span><input type="date" x-model="onsiteForm.period_start" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></label>
                                            <label><span class="mb-1 block text-[11px] font-semibold text-slate-500">Scheduling period ends</span><input type="date" x-model="onsiteForm.period_end" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></label>
                                            <label><span class="mb-1 block text-[11px] font-semibold text-slate-500">Default daily capacity</span><input type="number" min="1" x-model.number="onsiteForm.daily_capacity" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></label>
                                            <label><span class="mb-1 block text-[11px] font-semibold text-slate-500">Minimum lead time (days)</span><input type="number" min="0" max="90" x-model.number="onsiteForm.lead_days" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></label>
                                            <label><span class="mb-1 block text-[11px] font-semibold text-slate-500">Applicant date choices</span><input type="number" min="1" max="10" x-model.number="onsiteForm.date_choices" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></label>
                                            <div class="sm:col-span-3">
                                                <span class="mb-2 block text-[11px] font-semibold text-slate-500">Working days</span>
                                                <div class="flex flex-wrap gap-x-4 gap-y-2">
                                                    <template x-for="day in onsiteWorkingDayOptions" :key="day.value"><label class="flex items-center gap-1.5 text-[11.5px] text-slate-600 dark:text-slate-300"><input type="checkbox" :value="day.value" x-model.number="onsiteForm.working_days"><span x-text="day.label"></span></label></template>
                                                </div>
                                            </div>
                                            <label class="sm:col-span-3"><span class="mb-1 block text-[11px] font-semibold text-slate-500">Reason for changing schedule or rules <span class="font-normal text-slate-400">(required)</span></span><textarea x-model="onsiteForm.reason" rows="2" placeholder="At least 10 characters" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea></label>
                                            <div class="sm:col-span-3"><button @click="setSaveOnsite()" :disabled="setBusy || onsiteForm.reason.trim().length < 10" class="rounded-lg bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white disabled:opacity-50">Save schedule</button></div>
                                        </div>

                                        <div class="mt-5 flex items-center justify-between gap-3">
                                            <div><div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Date-specific Overrides</div><div class="text-[11px] text-slate-400">Optional single-date changes within the scheduling period. Regular working days remain available at default capacity. <span x-text="setData.onsite.academic_year"></span></div></div>
                                            <button @click="setOpenOnsiteDate()" class="rounded-lg bg-[#0d4c8f] px-3 py-2 text-[11.5px] font-semibold text-white">Add override</button>
                                        </div>
                                        <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                                            <table class="w-full min-w-[650px] text-left text-[11.5px]">
                                                <thead class="bg-slate-50 text-[10px] uppercase tracking-wide text-slate-400 dark:bg-slate-950"><tr><th class="px-3 py-2.5">Date</th><th class="px-3 py-2.5">Capacity</th><th class="px-3 py-2.5">Booked</th><th class="px-3 py-2.5">Remaining</th><th class="px-3 py-2.5">Status</th><th class="px-3 py-2.5"></th></tr></thead>
                                                <tbody>
                                                    <template x-for="row in setData.onsite.rows" :key="row.id"><tr class="border-t border-slate-100 dark:border-slate-800"><td class="px-3 py-2.5 font-semibold text-slate-700 dark:text-slate-200" x-text="row.date_label"></td><td class="px-3 py-2.5"><span x-text="row.max_capacity"></span><span x-show="row.capacity_override" class="ml-1 text-[10px] text-slate-400">override</span></td><td class="px-3 py-2.5" x-text="row.booked"></td><td class="px-3 py-2.5" x-text="row.remaining"></td><td class="px-3 py-2.5"><span class="rounded-full bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-600" x-text="row.status_label"></span><span x-show="row.working_day_override" class="ml-1 text-[10px] text-amber-600">day override</span></td><td class="px-3 py-2.5 text-right"><button @click="setOpenOnsiteDate(row)" class="mr-2 font-semibold text-[#0d4c8f]">Edit</button><button @click="setDeleteOnsiteDate(row)" class="font-semibold text-red-600">Remove</button></td></tr></template>
                                                    <tr x-show="!setData.onsite.rows.length"><td colspan="6" class="px-3 py-8 text-center text-slate-400">No date-specific overrides. Working days in the scheduling period remain available at the default capacity.</td></tr>
                                                </tbody>
                                            </table>
                                        </div>

                                        <div x-show="onsiteDateDeleteOpen" x-cloak @keydown.escape.window="onsiteDateDeleteOpen = false; onsiteDateDeleteTarget = null" @click="onsiteDateDeleteOpen = false; onsiteDateDeleteTarget = null" class="fixed inset-0 z-[230] flex items-center justify-center bg-slate-900/60 p-4">
                                            <div @click.stop class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                                                <div class="flex items-start gap-3.5 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-full bg-red-50 text-red-600 dark:bg-red-950/40">
                                                        <iconify-icon icon="solar:trash-bin-trash-bold" width="19"></iconify-icon>
                                                    </div>
                                                    <div class="min-w-0">
                                                        <h3 class="m-0 text-[15px] font-bold text-slate-900 dark:text-slate-100">Remove date override?</h3>
                                                        <p class="m-0 mt-1 text-[12px] leading-relaxed text-slate-500">This removes the one-day override for <strong class="text-slate-700 dark:text-slate-300" x-text="onsiteDateDeleteTarget?.date_label"></strong>. The date will follow the scheduling period's normal working-day and capacity rules.</p>
                                                    </div>
                                                </div>
                                                <div class="px-5 py-4">
                                                    <div class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3 text-[11.5px] leading-relaxed text-amber-900">
                                                        Dates with existing appointments cannot be removed. If someone is already booked, close the date instead so their appointment remains valid.
                                                    </div>
                                                </div>
                                                <div class="flex justify-end gap-2 border-t border-slate-100 bg-slate-50 px-5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                                    <button type="button" @click="onsiteDateDeleteOpen = false; onsiteDateDeleteTarget = null" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Cancel</button>
                                                    <button type="button" @click="setConfirmDeleteOnsiteDate()" :disabled="setBusy" class="rounded-lg bg-red-600 px-3.5 py-2 text-[12px] font-semibold text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-50" x-text="setBusy ? 'Removing…' : 'Remove date'"></button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- ---------- 3. ENROLLMENT PERIODS ---------- --}}
                        <template x-if="setTab === 3">
                            <div class="p-5.5">
                                <template x-if="!setYear">
                                    <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700">
                                        <div class="text-[13px] font-semibold text-slate-700 dark:text-slate-200">No school year yet</div>
                                        <p class="m-0 mt-1 text-[11.5px] text-slate-400">Add one under School Year &amp; Terms first — a window belongs to a year.</p>
                                    </div>
                                </template>

                                <template x-if="setYear">
                                    <div>
                                        <div class="mb-1 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Enrollment windows — <span x-text="setYear.label"></span></div>
                                        <p class="m-0 mb-4 text-[11.5px] leading-relaxed text-slate-500">
                                            The Parent and Student portals ask one question of these: <em>is this window open right now?</em> The state is worked out from the dates every time it is read, so nothing here goes stale overnight.
                                            <strong class="text-slate-600 dark:text-slate-300">A window with no dates is open</strong> — closing one is a deliberate act, and refusing a family because nobody filled a form in would be the system inventing a policy.
                                        </p>

                                        <div class="mb-4 flex items-start gap-2.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-3.5 py-2.5 dark:border-slate-700 dark:bg-slate-800">
                                            <iconify-icon icon="solar:wallet-money-linear" width="15" class="mt-0.5 flex-none text-slate-400"></iconify-icon>
                                            <p class="m-0 text-[11px] leading-relaxed text-slate-500">No discount or surcharge is configured here. Accounting owns assessments and reads these dates like any other module — a fee set on this screen would be a figure the office that collects it never agreed.</p>
                                        </div>

                                        <div class="flex flex-col gap-2.5">
                                            <template x-for="p in setYear.periods" :key="p.key">
                                                <div class="flex flex-wrap items-center gap-3.5 rounded-[10px] border border-slate-200 p-3.5 dark:border-slate-800">
                                                    <div class="min-w-0 flex-1" style="min-width:200px">
                                                        <div class="flex flex-wrap items-center gap-2.25">
                                                            <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="p.label"></span>
                                                            <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold" :style="{ background: p.state_bg, color: p.state_fg }" x-text="p.state_label"></span>
                                                        </div>
                                                        <div class="mt-0.75 text-[11.5px] font-medium text-[#0d4c8f]" x-text="p.window_label"></div>
                                                        <div class="mt-0.5 text-[11px] leading-relaxed text-slate-400" x-text="p.custom_note || p.note"></div>
                                                    </div>
                                                    <button @click="setOpenPeriod(p)" class="flex-none rounded-[7px] border border-slate-200 bg-white px-3 py-1.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800" x-text="p.opens_on ? 'Edit dates' : 'Set dates'"></button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- ---------- 4. REQUIREMENTS ---------- --}}
                        <template x-if="setTab === 4">
                            <div class="p-5.5">
                                <div class="mb-1 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Document requirements</div>
                                <p class="m-0 mb-4 text-[11.5px] leading-relaxed text-slate-500">
                                    One list, read by Admission, Batch Import, Student Records and Document Requests — so a learner arriving on an SF1 register and one arriving through the online form are asked for the same paperwork.
                                    This says <strong class="text-slate-600 dark:text-slate-300">what is asked for</strong>; what happens when something is missing stays with the module that owns the consequence.
                                </p>

                                <div class="mb-4 flex items-start gap-2.5 rounded-lg border border-[#dbeafe] bg-[#eff6ff] px-3.5 py-2.5">
                                    <iconify-icon icon="solar:info-circle-linear" width="15" class="mt-0.5 flex-none text-[#0d4c8f]"></iconify-icon>
                                    <p class="m-0 text-[11px] leading-relaxed text-slate-600">With no rules set, the system uses its own derived checklist — PSA, photo and report card for everyone, plus good moral, ESC or voucher paperwork only where the applicant's own answers call for it. A rule here <strong>adds</strong> a document the school also wants, or marks a derived one optional.</p>
                                </div>

                                <div class="mb-3.5 flex items-center justify-between gap-3.5">
                                    <div class="text-[12px] font-semibold text-slate-600 dark:text-slate-300">Rules <span class="font-normal text-slate-400" x-text="'(' + setData.requirements.rows.length + ')'"></span></div>
                                    <button @click="setReqOpen = true" class="flex items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.25 py-2 text-xs font-semibold text-white"><iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>Add rule</button>
                                </div>

                                <template x-if="!setData.requirements.rows.length">
                                    <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center dark:border-slate-700">
                                        <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200">No rules set</div>
                                        <p class="m-0 mt-1 text-[11.5px] text-slate-400">The derived checklist applies to every applicant.</p>
                                    </div>
                                </template>

                                <template x-if="setData.requirements.rows.length">
                                    <div class="nsb overflow-x-auto">
                                        <table class="w-full min-w-115 border-collapse text-[12.5px]">
                                            <thead>
                                                <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                                    <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Document</th>
                                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Applies to</th>
                                                    <th class="px-4 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Rule</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <template x-for="r in setData.requirements.rows" :key="r.id">
                                                    <tr class="border-b border-slate-100 dark:border-slate-800">
                                                        <td class="px-4 py-3 font-medium text-slate-700 dark:text-slate-300" x-text="r.document"></td>
                                                        <td class="px-3 py-3 text-slate-500" x-text="r.scope"></td>
                                                        <td class="px-4 py-3 text-right">
                                                            <div class="inline-flex items-center gap-2">
                                                                <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold" :style="r.is_required ? 'background:#fee2e2;color:#b91c1c' : 'background:#f1f5f9;color:#64748b'" x-text="r.is_required ? 'REQUIRED' : 'OPTIONAL'"></span>
                                                                <button @click="setDeleteRequirement(r)" class="rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:bg-slate-800">Remove</button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </template>
                                            </tbody>
                                        </table>
                                    </div>
                                </template>

                                {{-- Why SF10 is not in the list — said on the screen, not only in the code --}}
                                <template x-for="n in setData.requirements.never_configurable" :key="n.label">
                                    <div class="mt-4 flex items-start gap-2.5 rounded-lg border border-slate-200 bg-[#f8fafc] px-3.5 py-3 dark:border-slate-700 dark:bg-slate-800">
                                        <iconify-icon icon="solar:lock-keyhole-minimalistic-linear" width="15" class="mt-0.5 flex-none text-slate-400"></iconify-icon>
                                        <div>
                                            <div class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300"><span x-text="n.label"></span> is not configurable here</div>
                                            <p class="m-0 mt-0.5 text-[11px] leading-relaxed text-slate-500" x-text="n.reason"></p>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- ---------- 5. NOTIFICATIONS ---------- --}}
                        <template x-if="setTab === 5">
                            <div class="p-5.5">
                                <div class="mb-1 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Notifications</div>
                                <p class="m-0 mb-4 text-[11.5px] leading-relaxed text-slate-500">Which notices the school sends. Switching one off stops that email going out — the decision behind it is still recorded, and the Registrar's own manual send buttons keep working.</p>

                                <div class="flex flex-col gap-2.5">
                                    <template x-for="n in setData.notifications" :key="n.key">
                                        <div class="flex items-center gap-3.5 rounded-[10px] border border-slate-200 p-3.5 dark:border-slate-800">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="n.label"></span>
                                                    <span class="rounded-full bg-slate-100 px-1.75 py-0.5 text-[9px] font-bold uppercase tracking-wide text-slate-500 dark:bg-slate-700 dark:text-slate-300" x-text="n.group"></span>
                                                </div>
                                                <div class="mt-0.5 text-[11px] leading-relaxed text-slate-400" x-text="n.note"></div>
                                            </div>
                                            <span class="flex-none text-[11px] font-bold" :style="{ color: n.enabled ? '#16a34a' : '#94a3b8' }" x-text="n.enabled ? 'On' : 'Off'"></span>
                                            <button @click="setToggleNotification(n)" :disabled="setBusy" class="relative h-5.5 w-9.5 flex-none rounded-full border-none p-0" :style="{ background: n.enabled ? '#0d4c8f' : '#e2e8f0' }" :aria-pressed="n.enabled" :aria-label="n.label">
                                                <span class="absolute top-0.75 block h-4 w-4 rounded-full bg-white transition-all" :style="{ left: n.enabled ? '19px' : '3px' }"></span>
                                            </button>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- ---------- 6. MY PROFILE ---------- --}}
                        <template x-if="setTab === 6">
                            <div class="p-5.5">
                                <div class="mb-6 flex items-center gap-4 border-b border-slate-100 pb-5 dark:border-slate-800">
                                    <div class="flex h-16 w-16 flex-none items-center justify-center rounded-full bg-[#0d4c8f] text-[22px] font-bold text-white" x-text="setData.profile.initials"></div>
                                    <div class="min-w-0">
                                        <div class="truncate text-base font-bold text-slate-900 dark:text-slate-100" x-text="setData.profile.name"></div>
                                        <div class="mt-0.5 truncate text-xs text-slate-400"><span x-text="setData.profile.email"></span> · <span x-text="setData.profile.role"></span></div>
                                    </div>
                                </div>

                                <div class="mb-5.5 flex flex-col gap-2.5">
                                    <div class="flex flex-wrap items-center gap-3.5 rounded-[10px] border border-slate-200 px-4 py-3 dark:border-slate-800">
                                        <div class="w-35 flex-none text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Full name</div>
                                        <div class="min-w-0 flex-1 text-[12.5px] text-slate-700 dark:text-slate-300" x-text="setData.profile.name"></div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3.5 rounded-[10px] border border-slate-200 px-4 py-3 dark:border-slate-800">
                                        <div class="w-35 flex-none text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Email</div>
                                        <div class="min-w-0 flex-1 break-all text-[12.5px] text-slate-700 dark:text-slate-300" x-text="setData.profile.email"></div>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3.5 rounded-[10px] border border-slate-200 px-4 py-3 dark:border-slate-800">
                                        <div class="w-35 flex-none text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">Role</div>
                                        <div class="min-w-0 flex-1 text-[12.5px] text-slate-700 dark:text-slate-300">
                                            <span x-text="setData.profile.role"></span>
                                            <span x-show="setData.profile.staff_title" x-cloak class="text-slate-400" x-text="' · ' + setData.profile.staff_title"></span>
                                        </div>
                                    </div>
                                </div>

                                <p class="mb-4 text-[11px] leading-relaxed text-slate-400">Your name, email and role are managed by the Administrator — ask them to change those. Every action you take in the portal is already written to the audit log automatically; there is nothing to switch on here.</p>

                                {{-- The shared account section, same as every other
                                     portal. It replaced a password form that lived only
                                     here and stated its own rules in a literal — "at
                                     least 8 characters, one capital and one number" —
                                     which would have gone on saying that after a school
                                     raised its minimum on the Security Policy screen. --}}
                                <x-account-security heading="" />

                                <div class="mt-2.5 flex items-center gap-3.5 rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-4 py-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[12.5px] font-semibold text-[#991b1b]">Sign out</div>
                                        <div class="mt-0.5 text-[11px] text-[#b91c1c]">Ends your session on this device</div>
                                    </div>
                                    <button type="submit" form="logout-form" class="flex-none rounded-[7px] border border-[#fecaca] bg-white px-3 py-1.75 text-[11.5px] font-semibold text-[#b91c1c]">Sign out</button>
                                </div>
                            </div>
                        </template>

                    </div>
                </div>

                {{-- Settings: activate a school year. Confirmed because it moves
                     the whole application — every roster, matrix and export
                     re-files itself under the new year. --}}
                <div x-show="setActivateOf" x-cloak @click="setActivateOf = null" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fef3c7]"><iconify-icon icon="solar:danger-triangle-bold" width="18" style="color:#a16207"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Make this the active school year?</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="setActivateOf ? setActivateOf.label : ''"></div>
                            </div>
                        </div>
                        <div class="px-5 py-4">
                            <p class="m-0 text-[12px] leading-relaxed text-slate-600 dark:text-slate-300">
                                Every screen in the system files under the active year — rosters, sectioning, clearance, exports and the family portals. Changing it moves all of them at once, and closes whichever year is active now.
                            </p>
                            <p class="m-0 mt-2 text-[11.5px] leading-relaxed text-slate-400">This is written to the audit log. The page reloads afterwards so every screen re-derives against the new year.</p>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                            <button @click="setActivateOf = null" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-500 dark:bg-slate-800">Cancel</button>
                            <button @click="setActivate()" :disabled="setBusy" :class="setBusy ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Make active</button>
                        </div>
                    </div>
                </div>

                {{-- Settings: one-day onsite schedule override --}}
                <div x-show="onsiteDateOpen" x-cloak @click="onsiteDateOpen = false" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800"><div class="text-sm font-semibold text-slate-900 dark:text-slate-100" x-text="onsiteDateEditing ? 'Edit date override' : 'Add date override'"></div><div class="mt-0.5 text-[11.5px] text-slate-400">Optional change to one date inside the scheduling period. Changes are audited and do not move existing appointments.</div></div>
                        <div class="grid grid-cols-1 gap-3 px-5 py-4 sm:grid-cols-2">
                            <label><span class="mb-1 block text-[11px] font-semibold text-slate-500">Date</span><input type="date" x-model="onsiteDateForm.date" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></label>
                            <label class="flex items-center gap-2 text-[11px] font-semibold text-slate-500"><input type="checkbox" x-model="onsiteDateForm.use_default_capacity" @change="if (onsiteDateForm.use_default_capacity) onsiteDateForm.max_capacity = ''">Use default daily capacity</label>
                            <label><span class="mb-1 block text-[11px] font-semibold text-slate-500">Capacity override</span><input type="number" min="1" x-model="onsiteDateForm.max_capacity" :disabled="onsiteDateForm.use_default_capacity" placeholder="Enter capacity" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] disabled:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></label>
                            <label><span class="mb-1 block text-[11px] font-semibold text-slate-500">Availability</span><select x-model="onsiteDateForm.status" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"><option value="available">Available</option><option value="unavailable">Unavailable</option></select></label>
                            <label class="flex items-center gap-2 text-[11px] font-semibold text-slate-500"><input type="checkbox" x-model="onsiteDateForm.working_day_override">Override working-day rule</label>
                            <label><span class="mb-1 block text-[11px] font-semibold text-slate-500">Internal note</span><input x-model="onsiteDateForm.note" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></label>
                            <label class="sm:col-span-2"><span class="mb-1 block text-[11px] font-semibold text-slate-500">Reason <span class="font-normal text-slate-400">(at least 10 characters)</span></span><textarea x-model="onsiteDateForm.reason" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea></label>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800"><button @click="onsiteDateOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-500 dark:bg-slate-800">Cancel</button><button @click="setSaveOnsiteDate()" :disabled="setBusy || !onsiteDateForm.date || onsiteDateForm.reason.trim().length < 10" class="rounded-lg bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white disabled:opacity-50">Save date</button></div>
                    </div>
                </div>

                {{-- Settings: enrollment window dates --}}
                <div x-show="setPeriodOf" x-cloak @click="setPeriodOf = null" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dbeafe]"><iconify-icon icon="solar:calendar-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100" x-text="setPeriodOf ? setPeriodOf.label : ''"></div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="setYear ? setYear.label : ''"></div>
                            </div>
                        </div>
                        <template x-if="setPeriodOf">
                            <div class="px-5 py-4">
                                <p class="m-0 mb-3.5 text-[11.5px] leading-relaxed text-slate-500" x-text="setPeriodOf.note"></p>
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <label class="min-w-0">
                                        <span class="mb-1 block text-[11px] font-semibold text-slate-500">Opens</span>
                                        <input type="date" x-model="setPeriodForm.opens_on" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    </label>
                                    <label class="min-w-0">
                                        <span class="mb-1 block text-[11px] font-semibold text-slate-500">Closes</span>
                                        <input type="date" x-model="setPeriodForm.closes_on" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        <span x-show="setErr('closes_on')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="setErr('closes_on')"></span>
                                    </label>
                                </div>
                                <label class="mt-3 block">
                                    <span class="mb-1 block text-[11px] font-semibold text-slate-500">Note to the office <span class="font-normal text-slate-400">· optional</span></span>
                                    <textarea x-model="setPeriodForm.note" rows="2" class="w-full rounded-lg border border-slate-200 px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                                </label>
                                <p class="m-0 mt-2.5 text-[11px] leading-relaxed text-slate-400">Clearing both dates removes the window — and an unset window is treated as open, not closed.</p>
                            </div>
                        </template>
                        <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                            <button @click="setPeriodOf = null" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-500 dark:bg-slate-800">Cancel</button>
                            <button @click="setSavePeriod()" :disabled="setBusy" :class="setBusy ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Save window</button>
                        </div>
                    </div>
                </div>

                {{-- Settings: add a document requirement rule --}}
                <div x-show="setReqOpen" x-cloak @click="setReqOpen = false" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dbeafe]"><iconify-icon icon="solar:document-text-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Add a requirement rule</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Leave a scope blank to apply it to everyone.</div>
                            </div>
                        </div>
                        <div class="px-5 py-4">
                            <label class="mb-3 block">
                                <span class="mb-1 block text-[11px] font-semibold text-slate-500">Document</span>
                                <select x-model="setReqForm.doc_key" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <option value="">Choose a document…</option>
                                    <template x-for="d in setData.requirements.catalog" :key="d.key"><option :value="d.key" x-text="d.label"></option></template>
                                </select>
                                <span x-show="setErr('doc_key')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="setErr('doc_key')"></span>
                            </label>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label class="min-w-0">
                                    <span class="mb-1 block text-[11px] font-semibold text-slate-500">Grade level</span>
                                    <select x-model="setReqForm.grade_level" class="w-full min-w-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        <option value="">All grades</option>
                                        <template x-for="g in setData.requirements.grade_levels" :key="g"><option :value="g" x-text="g"></option></template>
                                    </select>
                                </label>
                                <label class="min-w-0">
                                    <span class="mb-1 block text-[11px] font-semibold text-slate-500">Applicant type</span>
                                    <select x-model="setReqForm.applicant_type" class="w-full min-w-0 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[12px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        <option value="">All applicants</option>
                                        <template x-for="t in setData.requirements.applicant_types" :key="t.key"><option :value="t.key" x-text="t.label"></option></template>
                                    </select>
                                </label>
                            </div>
                            <div class="mt-3 flex gap-2">
                                <button @click="setReqForm.is_required = true" :class="setReqForm.is_required ? 'border-[#0d4c8f] bg-[#eff6ff] text-[#0d4c8f]' : 'border-slate-200 text-slate-500'" class="flex-1 rounded-lg border bg-white px-3 py-2 text-[12px] font-semibold dark:bg-slate-800">Required</button>
                                <button @click="setReqForm.is_required = false" :class="!setReqForm.is_required ? 'border-[#0d4c8f] bg-[#eff6ff] text-[#0d4c8f]' : 'border-slate-200 text-slate-500'" class="flex-1 rounded-lg border bg-white px-3 py-2 text-[12px] font-semibold dark:bg-slate-800">Optional</button>
                            </div>
                            <p class="m-0 mt-2.5 text-[11px] leading-relaxed text-slate-400">A more specific rule wins over a broader one, so a Grade 11 transferee rule overrides whatever applies to everybody.</p>
                        </div>
                        <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                            <button @click="setReqOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[12px] font-semibold text-slate-500 dark:bg-slate-800">Cancel</button>
                            <button @click="setSaveRequirement()" :disabled="setBusy || !setReqForm.doc_key" :class="setBusy || !setReqForm.doc_key ? 'opacity-50' : ''" class="rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2 text-[12px] font-semibold text-white">Save rule</button>
                        </div>
                    </div>
                </div>


                {{-- ================= STUDENT RECORDS ================= --}}
                <x-panel-loader
                    when="activeTab === 'records' && loadingRoster()"
                    failed="activeTab === 'records' && (failedTab('records') || failedTab('dashboard'))"
                    retry="retryTab('records')"
                    label="Loading student records…"
                    note="The master list for this school year."
                    :rows="8"
                />

                <div x-show="activeTab === 'records' && !loadingRoster()" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4 dark:border-slate-800">
                        <div class="flex flex-1 items-center gap-2.25 rounded-lg border border-slate-200 px-2.75 py-1.75" style="min-width:220px">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="recordsQuery" placeholder="Search by Student No., LRN, name, or section" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-300">
                        </div>
                        <select x-model="recordsGrade" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.75 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <template x-for="g in recordsGrades" :key="g"><option :value="g" x-text="g"></option></template>
                        </select>
                        <select x-model="recordsSection" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.75 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <template x-for="s in recordsSections" :key="s"><option :value="s" x-text="s"></option></template>
                        </select>
                        {{-- Enrollment Status and Student Status filter separately: they are
                             different questions, and one dropdown could only ask one of them. --}}
                        <select x-model="recordsEnrollment" title="Enrollment status" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.75 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <option value="All">All enrollment statuses</option>
                            <template x-for="(label, key) in recordsEnrollmentStatuses" :key="key"><option :value="label" x-text="label"></option></template>
                        </select>
                        <select x-model="recordsStudentStatus" title="Current student status" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.75 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <option value="All">All student statuses</option>
                            <template x-for="(label, key) in recordsStudentStatuses" :key="key"><option :value="label" x-text="label"></option></template>
                        </select>
                        <button @click="impStart()" title="Batch-import learners from a DepEd SF1 or SF1-SHS register" class="flex h-8 flex-none items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3 text-[11.5px] font-semibold text-white">
                            <iconify-icon icon="solar:import-linear" width="14"></iconify-icon>Import Batch
                        </button>
                        <button @click="reactivationDetail=null; reactivationResults=[]; reactivationOpen=true" title="Find and reactivate an eligible former learner" class="flex h-8 flex-none items-center gap-1.5 rounded-lg border border-violet-200 bg-violet-50 px-3 text-[11.5px] font-semibold text-violet-700">
                            <iconify-icon icon="solar:refresh-circle-bold" width="14"></iconify-icon>Find former learner
                        </button>
                        <button @click="rosterPickerOpen = true" title="Choose a class to view" class="flex h-8 flex-none items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-900">
                            <iconify-icon icon="solar:clipboard-list-linear" width="14"></iconify-icon>View Master List
                        </button>
                    </div>
                    <div class="nsb overflow-x-auto">
                    <table class="w-full min-w-190 border-collapse text-left text-[12.5px]">
                        <thead>
                            <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                <th class="px-5 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Student No.</th>
                                <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Student</th>
                                <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Level / Section</th>
                                <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Enrollment</th>
                                <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Student Status</th>
                                <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">SF10</th>
                                <th class="px-5 py-2.5 text-right text-[11px] font-semibold uppercase tracking-wide text-slate-400">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="s in recordsPaged" :key="s.id">
                                <tr class="border-b border-slate-100 dark:border-slate-800">
                                    <td class="px-5 py-3">
                                        <div class="font-semibold tabular-nums text-slate-700 dark:text-slate-300" x-text="s.student_no"></div>
                                        <div class="text-[11px] tabular-nums text-slate-400" x-text="s.lrn ? ('LRN ' + s.lrn) : 'No LRN on file'"></div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div @click="openRecord(s.id)" class="w-fit cursor-pointer font-medium uppercase tracking-wide text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300" x-text="s.name"></div>
                                        <div class="mt-0.75 flex flex-wrap items-center gap-1.25">
                                            {{-- Enrollment Type is a classification, so it reads blue/purple
                                                 rather than as another green/amber/red judgement. --}}
                                            <template x-if="s.enrollment_type">
                                                <span class="rounded-full px-1.75 py-0.25 text-[9.5px] font-bold" :style="{ background: s.enrollment_type_bg, color: s.enrollment_type_fg }" x-text="s.enrollment_type"></span>
                                            </template>
                                            {{-- EOSY only appears once it has actually been recorded. --}}
                                            <template x-if="s.eosy_status">
                                                <span class="rounded-full px-1.75 py-0.25 text-[9.5px] font-bold" :style="{ background: s.eosy_bg, color: s.eosy_fg }" x-text="s.eosy_status"></span>
                                            </template>
                                            <template x-if="s.post_school_status">
                                                <span class="rounded-full bg-[#f1f5f9] px-1.75 py-0.25 text-[9.5px] font-bold text-[#475569]" x-text="s.post_school_status"></span>
                                            </template>
                                            {{-- This family is waiting on the Registrar. The badge
                                                 sits on the master list as well as in the drawer
                                                 because a request nobody notices is a request
                                                 nobody answers. --}}
                                            <template x-if="s.correction_pending">
                                                <span class="inline-flex items-center gap-1 rounded-full bg-[#faf5ff] px-1.75 py-0.25 text-[9.5px] font-bold text-[#a855f7]" title="A record correction request is awaiting review">
                                                    <iconify-icon icon="solar:pen-new-square-bold" width="10"></iconify-icon>Correction requested
                                                </span>
                                            </template>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <template x-if="s.section_id">
                                            <div @click="openRoster(s.section_id)" class="flex w-fit cursor-pointer items-center gap-1.25 text-slate-500 hover:text-[#0d4c8f]">
                                                <span x-text="s.section"></span>
                                                <iconify-icon icon="solar:clipboard-list-linear" width="12" class="text-slate-400"></iconify-icon>
                                            </div>
                                        </template>
                                        <template x-if="!s.section_id">
                                            <div class="text-slate-500"><span x-text="s.grade_level"></span> <span class="text-slate-300 italic">· not yet sectioned</span></div>
                                        </template>
                                        {{-- A draft placement is labelled as one: it may still change,
                                             and no teacher or family has been told about it yet. --}}
                                        <template x-if="s.section_draft">
                                            <div class="mt-0.5 text-[10px] font-bold uppercase tracking-wide text-[#a16207]">Draft sectioning</div>
                                        </template>
                                    </td>
                                    <td class="px-3 py-3">
                                        <span class="whitespace-nowrap rounded-full px-2.25 py-0.5 text-[10px] font-semibold" :style="{ background: s.enrollment_bg, color: s.enrollment_fg }" x-text="s.enrollment_status"></span>
                                    </td>
                                    <td class="px-3 py-3">
                                        <span class="whitespace-nowrap rounded-full px-2.25 py-0.5 text-[10px] font-semibold" :style="{ background: s.student_status_bg, color: s.student_status_fg }" x-text="s.student_status"></span>
                                        {{-- A clearance hold sits beside the status, never replaces it. --}}
                                        <template x-if="s.clearance_hold">
                                            <div class="mt-0.5 text-[10px] font-semibold text-[#b91c1c]">On clearance hold</div>
                                        </template>
                                    </td>
                                    <td class="px-3 py-3">
                                        <span class="inline-flex items-center gap-1.25 whitespace-nowrap text-[11.5px] font-medium" :style="{ color: s.sf10_fg }">
                                            <iconify-icon :icon="s.sf10_icon" width="13"></iconify-icon><span x-text="s.sf10"></span>
                                        </span>
                                        {{-- The record can exist and still be un-releasable — a separate
                                             fact, so it needs its own note rather than changing the label above. --}}
                                        <template x-if="s.sf10_release_hold">
                                            <div class="mt-0.5 text-[10px] font-semibold text-[#b91c1c]">Release Hold</div>
                                        </template>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <button @click="openRecord(s.id)" class="rounded-md border border-slate-200 bg-white px-2.75 py-1.5 text-[11.5px] font-medium text-[#0d4c8f] dark:bg-slate-800">Open record</button>
                                    </td>
                                </tr>
                            </template>
                            <template x-if="!recordsFiltered.length">
                                <tr>
                                    <td colspan="7" class="px-5 py-9 text-center">
                                        <div class="text-[12.5px] font-medium text-slate-500" x-text="recordsRows.length ? 'No learners match this view.' : 'No student records yet for this school year.'"></div>
                                        <div class="mt-1 text-[11.5px] text-slate-400" x-show="!recordsRows.length">A learner appears here once their admission reaches Temporarily or Officially Enrolled.</div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2.5 p-3.5">
                        <div class="flex items-center gap-2.25">
                            <span class="text-[11.5px] text-slate-400">Show</span>
                            <select @change="setRecordsPerPage($event.target.value)" class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[11.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                <option value="10">10</option><option value="25" selected>25</option><option value="50">50</option><option value="100">100</option>
                            </select>
                            <span class="text-[11.5px] text-slate-400">
                                per page &middot; showing <span x-text="recordsShowingFrom"></span>&ndash;<span x-text="recordsShowingTo"></span>
                                of <span x-text="recordsFiltered.length"></span>
                                <span x-show="recordsFiltered.length !== recordsRows.length" x-cloak>filtered from <span x-text="recordsRows.length"></span></span>
                                records
                            </span>
                        </div>
                        <div class="flex gap-1.25">
                            <button @click="recordsGoPage(recordsPageSafe - 1)" :disabled="recordsPageSafe <= 1"
                                    :class="recordsPageSafe <= 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-500'"
                                    class="rounded-md border border-slate-200 bg-white px-2.75 py-1.5 text-[11.5px] font-medium dark:bg-slate-900">Prev</button>

                            <template x-for="p in recordsPageWindow" :key="p">
                                <button @click="recordsGoPage(p)"
                                        :class="p === recordsPageSafe
                                            ? 'border-[#0d4c8f] bg-[#0d4c8f] font-semibold text-white'
                                            : 'border-slate-200 bg-white font-medium text-slate-500 dark:bg-slate-900'"
                                        class="rounded-md border px-2.75 py-1.5 text-[11.5px]" x-text="p"></button>
                            </template>

                            <button @click="recordsGoPage(recordsPageSafe + 1)" :disabled="recordsPageSafe >= recordsPageCount"
                                    :class="recordsPageSafe >= recordsPageCount ? 'text-slate-300 cursor-not-allowed' : 'text-slate-500'"
                                    class="rounded-md border border-slate-200 bg-white px-2.75 py-1.5 text-[11.5px] font-medium dark:bg-slate-900">Next</button>
                        </div>
                    </div>
                </div>

                {{-- ================= LEARNER BATCH IMPORT =================
                     Wired to Registrar\LearnerImportController. Four steps, and
                     nothing is written until the fourth: upload stores the file
                     and reports what it found, and a Registrar who closes this
                     modal at the preview has changed nothing.

                     What the wizard deliberately does NOT offer: a way to mark a
                     document received, a fee, a grade or a clearance. The import
                     establishes the learner and their enrollment; every module
                     then initialises its own records. --}}
                <div x-show="impOpen" x-cloak @click="impClose()" class="fixed inset-0 z-[300] flex items-center justify-center bg-slate-900/60 p-3 sm:p-9">
                    <div @click.stop class="flex max-h-full w-235 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9.5 w-9.5 flex-none items-center justify-center rounded-[9px] bg-[#eff6ff]"><iconify-icon icon="solar:import-bold" width="19" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[14.5px] font-bold text-slate-900 dark:text-slate-100">Import Learner Batch</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">DepEd SF1 School Register &middot; SF1-SHS for Grades 11–12</div>
                            </div>
                            <template x-if="impBatchRef">
                                <span class="flex-none rounded-full bg-slate-100 px-2.5 py-1 text-[10.5px] font-bold text-slate-500 dark:bg-slate-800" x-text="impBatchRef"></span>
                            </template>
                            <button @click="impClose()" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-400 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon></button>
                        </div>

                        <div class="flex flex-none flex-wrap items-center gap-2 border-b border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            @foreach ($impSteps as $si => $sl)
                                <div class="flex flex-none items-center gap-2">
                                    <div :class="impStep === {{ $si + 1 }} ? 'bg-[#0d4c8f] text-white' : (impStep > {{ $si + 1 }} ? 'bg-[#dcfce7] text-[#15803d]' : 'bg-slate-100 text-slate-400')" class="flex h-5.5 w-5.5 flex-none items-center justify-center rounded-full text-[10.5px] font-bold">{{ $si + 1 }}</div>
                                    <span :class="impStep === {{ $si + 1 }} ? 'text-slate-900 dark:text-slate-100' : 'text-slate-400'" class="whitespace-nowrap text-[11.5px] font-semibold">{{ $sl }}</span>
                                    @if (!$loop->last)
                                        <span class="h-px w-6.5 bg-slate-200 dark:bg-slate-700"></span>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="nsb flex-1 overflow-y-auto px-5.5 py-5">

                            {{-- ---------- STEP 1 — mode, context and template ---------- --}}
                            <template x-if="impStep === 1">
                                <div class="flex flex-col gap-4">
                                    <div>
                                        <div class="mb-2.25 text-[11px] font-bold uppercase tracking-wide text-slate-500">What are you importing?</div>
                                        <div class="grid grid-cols-1 gap-2.75 sm:grid-cols-2">
                                            <template x-for="m in impOptions.modes" :key="m.key">
                                                <button @click="impMode = m.key" :class="impMode === m.key ? 'border-[#0d4c8f] bg-[#f8fbff]' : 'border-slate-200 bg-white dark:bg-slate-900'" class="flex flex-col gap-1 rounded-[11px] border-[1.5px] p-4 text-left dark:border-slate-700">
                                                    <span class="text-[12.5px] font-bold text-slate-900 dark:text-slate-100" x-text="m.title"></span>
                                                    <span class="text-[11px] leading-relaxed text-slate-500" x-text="m.sub"></span>
                                                    <span class="mt-1 text-[10.5px] leading-relaxed font-semibold" :style="'color:' + m.fg" x-text="m.note"></span>
                                                </button>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">School Year</span>
                                            <input x-model="impCtx.academic_year" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Grade Level</span>
                                            <select x-model="impCtx.grade_level" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option value="">From the sheet</option>
                                                <template x-for="g in impGradeOptions" :key="g">
                                                    <option :value="g" x-text="g"></option>
                                                </template>
                                            </select>
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Section</span>
                                            <select x-model="impCtx.section" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option value="">Unassigned</option>
                                                <template x-for="s in impSectionOptions" :key="s.id">
                                                    <option :value="s.name" x-text="s.label"></option>
                                                </template>
                                            </select>
                                        </label>
                                    </div>

                                    {{-- Senior High only. SF1-SHS is prepared per term and Senior
                                         High runs three of them a school year, so which term this is
                                         forms part of what the batch *is*, not a detail beside it. --}}
                                    <template x-if="impIsShs">
                                        <div class="flex flex-col gap-3 rounded-xl border border-[#bfdbfe] bg-[#f8fbff] p-3.5">
                                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[180px_1fr]">
                                                <label class="flex min-w-0 flex-col gap-1.25">
                                                    <span class="text-[10.5px] font-bold uppercase tracking-wide text-[#0d4c8f]">Term <span class="text-red-600">*</span></span>
                                                    <select x-model="impCtx.term" class="box-border h-9 w-full rounded-lg border border-[#bfdbfe] bg-white px-2 text-[12.5px] text-slate-700 outline-none">
                                                        <option value="">— Select —</option>
                                                        <template x-for="t in impOptions.terms" :key="t.key">
                                                            <option :value="t.key" x-text="t.label"></option>
                                                        </template>
                                                    </select>
                                                </label>

                                                {{-- One field, two halves, because that is how the
                                                     register's own "Track and Strand" cell reads and how
                                                     MMSC writes it. --}}
                                                <label class="flex min-w-0 flex-col gap-1.25">
                                                    <span class="text-[10.5px] font-bold uppercase tracking-wide text-[#0d4c8f]">Track and Strand <span class="text-red-600">*</span></span>
                                                    <input
                                                        x-model="impCtx.track_strand"
                                                        :placeholder="impOptions.track_strand_example"
                                                        :class="impCtx.track_strand && !impTrackStrandValid ? 'border-[#fca5a5]' : 'border-[#bfdbfe]'"
                                                        class="box-border h-9 w-full rounded-lg border bg-white px-2.75 text-[12.5px] text-slate-700 outline-none uppercase"
                                                    >
                                                </label>
                                            </div>

                                            <div class="text-[10.5px] leading-relaxed" :class="impCtx.track_strand && !impTrackStrandValid ? 'text-[#b91c1c]' : 'text-[#1e3a5f]'">
                                                <template x-if="!impCtx.track_strand || impTrackStrandValid">
                                                    <span>Write the track and the strand as one line, separated by a hyphen — for example <strong x-text="impOptions.track_strand_example"></strong>.</span>
                                                </template>
                                                <template x-if="impCtx.track_strand && !impTrackStrandValid">
                                                    <span>Both halves are needed. Use <strong>Track - Strand</strong>, for example <strong x-text="impOptions.track_strand_example"></strong>.</span>
                                                </template>
                                            </div>

                                            <div class="flex items-start gap-2 border-t border-[#bfdbfe] pt-2.5 text-[10.5px] leading-relaxed text-[#1e3a5f]">
                                                <iconify-icon icon="solar:info-circle-linear" width="13" class="mt-0.5 flex-none"></iconify-icon>
                                                <span>Senior High goes through enrollment and clearance once per term — three times a school year. Elementary and Junior High run one cycle for the whole year.</span>
                                            </div>
                                        </div>
                                    </template>

                                    {{-- Enrollment status is chosen, never assumed: an SF1 register
                                         of an already-enrolled class is not the same job as a feeder
                                         school's incoming list. --}}
                                    <template x-if="impMode === 'new_intake'">
                                        <div>
                                            <div class="mb-2 text-[11px] font-bold uppercase tracking-wide text-slate-500">Enrollment status for this batch</div>
                                            <div class="flex flex-wrap gap-2">
                                                <template x-for="s in impOptions.enrollment_statuses" :key="s.key">
                                                    <button @click="impEnrollmentStatus = s.key" :class="impEnrollmentStatus === s.key ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white' : 'border-slate-200 bg-white text-slate-600 dark:bg-slate-900 dark:text-slate-300'" class="rounded-full border px-3.25 py-1.75 text-[11.5px] font-semibold dark:border-slate-700" x-text="s.label"></button>
                                                </template>
                                            </div>
                                            <div class="mt-1.5 text-[10.5px] leading-relaxed text-slate-400">The import creates the record; you decide what the learners' enrollment actually is. Nothing here settles a payment or verifies a document.</div>
                                        </div>
                                    </template>

                                    <div class="rounded-xl border border-slate-200 p-4 dark:border-slate-700">
                                        <div class="mb-1 text-[12.5px] font-bold text-slate-900 dark:text-slate-100">Download a template</div>
                                        <div class="mb-3 text-[11px] leading-relaxed text-slate-500">
                                            These are DepEd's own registers with the school header filled in — encode into the form the school already uses.
                                            <span x-show="impHasRecommendation && impIsShs">SF1-SHS matches the grade level selected.</span>
                                            <span x-show="impHasRecommendation && !impIsShs">The Elementary – JHS register matches the grade level selected.</span>
                                        </div>
                                        <div class="flex flex-wrap gap-2">
                                            <template x-for="t in impOptions.templates" :key="t.key">
                                                <a :href="impTemplateUrl(t.key)"
                                                   :class="impHasRecommendation && impRecommended === t.key ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white' : 'border-slate-200 bg-white text-slate-600 dark:bg-slate-900 dark:text-slate-300'"
                                                   class="flex items-center gap-1.75 rounded-lg border px-3.25 py-2 text-[11.5px] font-semibold no-underline dark:border-slate-700">
                                                    <iconify-icon icon="solar:file-download-bold" width="14"></iconify-icon>
                                                    <span x-text="t.label"></span>
                                                    {{-- Only once a grade level has been chosen. Before
                                                         that the badge would be sitting on whichever
                                                         template happens to be the default, recommending
                                                         nothing. --}}
                                                    <span x-show="impHasRecommendation && impRecommended === t.key" class="rounded-full bg-white/25 px-1.5 py-0.5 text-[9.5px] font-bold">Recommended</span>
                                                </a>
                                            </template>
                                            <a :href="impCsvUrl(impRecommended)" class="flex items-center gap-1.75 rounded-lg border border-slate-200 bg-white px-3.25 py-2 text-[11.5px] font-semibold text-slate-500 no-underline dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                                <iconify-icon icon="solar:document-text-linear" width="14"></iconify-icon>Plain CSV instead
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            {{-- ---------- STEP 2 — upload ---------- --}}
                            <template x-if="impStep === 2">
                                <div class="flex flex-col gap-4">
                                    <label class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-[1.5px] border-dashed border-slate-300 bg-[#f8fafc] px-5 py-11 text-center dark:border-slate-700 dark:bg-slate-800/40">
                                        <input type="file" class="hidden" accept=".xlsx,.xls,.csv" @change="impPick($event)">
                                        <iconify-icon icon="solar:cloud-upload-bold" width="30" class="text-slate-300"></iconify-icon>
                                        <div class="text-[13px] font-semibold text-slate-700 dark:text-slate-300" x-text="impFile || 'Choose a filled-in register'"></div>
                                        <div class="text-[11.5px] text-slate-400">Accepts .xlsx, .xls and .csv — up to <span x-text="impOptions.max_rows.toLocaleString()"></span> rows per batch</div>
                                    </label>

                                    <div class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 px-4 py-3.5 dark:border-slate-700">
                                        <div class="min-w-50 flex-1">
                                            <div class="text-[12px] font-semibold text-slate-700 dark:text-slate-300">If an LRN is already on file</div>
                                            <div class="mt-0.5 text-[10.5px] leading-relaxed text-slate-400">Duplicate LRNs are rejected to protect the global learner register. Correct the source row and upload it again; valid rows in this file can still be imported.</div>
                                        </div>
                                    </div>

                                    <div x-show="impError" x-cloak class="rounded-xl bg-[#fef2f2] px-4 py-3 text-[11.5px] leading-relaxed text-[#b91c1c]" x-text="impError"></div>

                                    <div class="flex items-start gap-2.25 rounded-xl border border-[#fde68a] bg-[#fffbeb] px-4 py-3">
                                        <iconify-icon icon="solar:shield-check-bold" width="15" class="mt-0.5 flex-none text-[#a16207]"></iconify-icon>
                                        <div class="text-[10.5px] leading-relaxed text-[#a16207]">Uploading only reads and checks the file. Nothing is written to the registry until you confirm on the preview screen.</div>
                                    </div>
                                </div>
                            </template>

                            {{-- ---------- STEP 3 — preview and validate ---------- --}}
                            <template x-if="impStep === 3 && impResult">
                                <div class="flex flex-col gap-4">
                                    <div class="grid grid-cols-2 gap-2.75 xl:grid-cols-4">
                                        <template x-for="m in impResult.summary" :key="m.key">
                                            <div class="rounded-[10px] border px-4 py-3.5" :style="'background:' + m.bg + ';border-color:' + m.border">
                                                <div class="text-[10px] font-bold uppercase tracking-wide" :style="'color:' + m.fg" x-text="m.label"></div>
                                                <div class="mt-1 text-[21px] font-bold" :style="'color:' + m.fg" x-text="m.value"></div>
                                                <div class="text-[10.5px] text-slate-400" x-text="m.sub"></div>
                                            </div>
                                        </template>
                                    </div>

                                    <div x-show="impResult.truncated" x-cloak class="rounded-xl bg-[#fff7ed] px-4 py-3 text-[11.5px] leading-relaxed text-[#9a3412]" x-text="impResult.truncated_message"></div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <template x-for="f in ['All', 'Valid', 'Duplicate', 'Invalid']" :key="f">
                                            <button @click="impRowFilter = f" :class="impRowFilter === f ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3 py-1.75 text-[11.5px] font-semibold dark:border-slate-700" x-text="f"></button>
                                        </template>
                                        <span class="flex-1"></span>
                                        <a x-show="impResult.has_invalid || impResult.has_duplicates" :href="impErrorsUrl" class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.75 text-[11.5px] font-semibold text-slate-600 no-underline dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                            <iconify-icon icon="solar:file-download-linear" width="14"></iconify-icon>Download error report
                                        </a>
                                    </div>

                                    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-700">
                                        <div class="nsb max-h-90 overflow-auto">
                                            <table class="w-full min-w-190 border-collapse text-[12px]">
                                                <thead class="sticky top-0 z-10">
                                                    <tr class="bg-[#f8fafc] dark:bg-slate-800">
                                                        <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">Row</th>
                                                        <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">LRN</th>
                                                        <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">Learner</th>
                                                        <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">Grade / Section</th>
                                                        <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">Status</th>
                                                        <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">Detail</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <template x-for="r in impVisibleRows" :key="r.number">
                                                        <tr class="border-t border-slate-100 dark:border-slate-800">
                                                            <td class="px-3 py-2.5 tabular-nums text-slate-400" x-text="String(r.number).padStart(3, '0')"></td>
                                                            <td class="px-3 py-2.5 font-mono text-[11px] text-slate-600 dark:text-slate-300" x-text="r.lrn || '—'"></td>
                                                            <td class="px-3 py-2.5 font-medium text-slate-700 dark:text-slate-300" x-text="r.name"></td>
                                                            <td class="px-3 py-2.5 text-slate-500" x-text="r.level_label"></td>
                                                            <td class="px-3 py-2.5">
                                                                <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold" :style="'background:' + r.status_bg + ';color:' + r.status_fg">
                                                                    <iconify-icon :icon="r.status_icon" width="11"></iconify-icon><span x-text="r.status_label"></span>
                                                                </span>
                                                            </td>
                                                            <td class="max-w-70 px-3 py-2.5 text-[11px] leading-relaxed text-slate-500">
                                                                <span x-text="r.status_note"></span>
                                                                {{-- Existing vs imported, side by side, so
                                                                     "Update existing record" is an informed
                                                                     choice rather than a blanket one. --}}
                                                                <template x-if="r.existing">
                                                                    <div class="mt-1 rounded-lg bg-[#fff7ed] px-2 py-1.5 text-[10.5px] text-[#9a3412]">
                                                                        <div class="font-semibold" x-text="'On file: ' + r.existing.name + ' · ' + r.existing.student_no"></div>
                                                                        <template x-for="d in impDiff(r)" :key="d.field">
                                                                            <div class="mt-0.5">
                                                                                <span class="font-semibold" x-text="d.label"></span>
                                                                                <span x-text="' — existing: ' + (d.existing || '(blank)') + ' · imported: ' + (d.imported || '(blank)')"></span>
                                                                            </div>
                                                                        </template>
                                                                        <div class="mt-0.5 font-semibold">Rejected — remove this row and use the existing learner record.</div>
                                                                    </div>
                                                                </template>
                                                            </td>
                                                        </tr>
                                                    </template>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>

                                    <div class="flex items-start gap-2.25 rounded-xl border border-[#fde68a] bg-[#fffbeb] px-4 py-3">
                                        <iconify-icon icon="solar:info-circle-bold" width="15" class="mt-0.5 flex-none text-[#a16207]"></iconify-icon>
                                        <div class="text-[10.5px] leading-relaxed text-[#a16207]">Nothing is written to the registry until you confirm. Invalid rows are skipped, never silently repaired — download the error report, correct the source sheet and re-upload those rows as a second batch.</div>
                                    </div>

                                    <div x-show="impError" x-cloak class="rounded-xl bg-[#fef2f2] px-4 py-3 text-[11.5px] leading-relaxed text-[#b91c1c]" x-text="impError"></div>
                                </div>
                            </template>

                            {{-- ---------- STEP 4 — committed ---------- --}}
                            <template x-if="impStep === 4 && impResult">
                                <div class="flex flex-col gap-4">
                                    <div class="rounded-xl border border-[#bbf7d0] bg-[#f0fdf4] px-5 py-6 text-center">
                                        <iconify-icon icon="solar:check-circle-bold" width="34" class="text-[#16a34a]"></iconify-icon>
                                        <div class="mt-1.5 text-base font-bold text-slate-900" x-text="impCommitted"></div>
                                        <div class="mx-auto mt-1.25 max-w-125 text-xs leading-relaxed text-slate-500" x-text="impMode === 'legacy'
                                            ? 'Historical records were matched on LRN and preserved — no document checklist, assessment or clearance workflow was started for them.'
                                            : 'They are in the master registry with their enrollment, section and a blank document checklist. Nothing has been marked submitted, assessed or cleared.'"></div>
                                    </div>

                                    <div class="rounded-xl border border-slate-200 px-4 py-3.5 dark:border-slate-700">
                                        <div class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Audit record</div>
                                        <div class="mt-1.5 grid grid-cols-2 gap-x-4 gap-y-1 text-[11.5px] sm:grid-cols-3">
                                            <template x-for="a in impAudit" :key="a.label">
                                                <div class="min-w-0">
                                                    <span class="text-slate-400" x-text="a.label + ': '"></span>
                                                    <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="a.value"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <div>
                                        <div class="mb-2 text-[11px] font-bold uppercase tracking-wide text-slate-500">What each module received</div>
                                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                            <template x-for="m in impModuleEffects" :key="m.title">
                                                <div class="rounded-[10px] border border-slate-200 px-3.5 py-3 dark:border-slate-700">
                                                    <div class="flex items-center gap-2">
                                                        <iconify-icon :icon="m.icon" width="15" class="flex-none text-[#0d4c8f]"></iconify-icon>
                                                        <span class="text-[12px] font-bold text-slate-800 dark:text-slate-200" x-text="m.title"></span>
                                                        <span class="ml-auto flex-none rounded-full px-2 py-0.5 text-[9.5px] font-bold" :style="'background:' + m.bg + ';color:' + m.fg" x-text="m.tag"></span>
                                                    </div>
                                                    <div class="mt-1 text-[10.5px] leading-relaxed text-slate-500" x-text="m.line"></div>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <div class="flex justify-center gap-2">
                                        <a x-show="impResult.has_invalid" :href="impErrorsUrl" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-600 no-underline dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Download error report</a>
                                        <button @click="impClose()" class="h-8.5 rounded-lg border-none bg-[#0d4c8f] px-4 text-xs font-semibold text-white">Back to registry</button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <template x-if="impStep < 4">
                            <div class="flex flex-none items-center gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                <span class="flex-1 text-[11px] text-slate-400">Step <span x-text="impStep"></span> of 4 &middot; <span x-text="impStep < 3 ? 'nothing written yet' : 'nothing written until you confirm'"></span></span>
                                <template x-if="impStep > 1">
                                    <button @click="impBack()" :disabled="impBusy" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 disabled:opacity-50 dark:bg-slate-900">Back</button>
                                </template>
                                <button @click="impNext()" :disabled="impBusy || !impCanAdvance" class="flex items-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">
                                    <iconify-icon :icon="impBusy ? 'solar:refresh-linear' : 'solar:arrow-right-linear'" width="14"></iconify-icon>
                                    <span x-text="impBusy ? 'Working…' : (impStep === 3 ? 'Confirm Import' : (impStep === 2 ? 'Upload & Validate' : 'Continue'))"></span>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- ================= ENROLLMENT STATUS ================= --}}
                <x-panel-loader
                    when="activeTab === 'enrollment' && loadingTab('enrollment')"
                    failed="activeTab === 'enrollment' && failedTab('enrollment')"
                    retry="retryTab('enrollment')"
                    label="Loading enrollment status…"
                    note="Every learner still owing MMSC a document."
                    :rows="6"
                />

                <div x-show="activeTab === 'enrollment' && !loadingTab('enrollment')">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="flex items-start justify-between rounded-xl border border-[#bbf7d0] bg-[#f0fdf4] p-5">
                            <div>
                                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-lg bg-[#dcfce7]">
                                    <iconify-icon icon="solar:verified-check-bold" width="21" class="text-[#16a34a]"></iconify-icon>
                                </div>
                                <p class="m-0 text-[13.5px] font-semibold text-slate-700">Officially Enrolled</p>
                                <p class="m-0 mt-0.75 max-w-80 text-[11.5px] leading-relaxed text-slate-500">All hard copies verified, payment cleared. Full portal access; SF10 release cleared.</p>
                            </div>
                            <h3 class="m-0 text-[30px] font-bold text-[#16a34a]" x-text="enrCounts.official"></h3>
                        </div>
                        <div class="flex items-start justify-between rounded-xl border border-[#fde68a] bg-[#fffbeb] p-5">
                            <div>
                                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-lg bg-[#fef3c7]">
                                    <iconify-icon icon="solar:lock-keyhole-minimalistic-bold" width="21" class="text-[#d97706]"></iconify-icon>
                                </div>
                                <p class="m-0 text-[13.5px] font-semibold text-slate-700">Temporarily Enrolled</p>
                                <p class="m-0 mt-0.75 max-w-80 text-[11.5px] leading-relaxed text-slate-500">On roster with provisional grades. SF10 release on hold pending credentials.</p>
                            </div>
                            <h3 class="m-0 text-[30px] font-bold text-[#d97706]" x-text="enrCounts.temporary"></h3>
                        </div>
                    </div>

                    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between border-b border-slate-100 p-4 dark:border-slate-800">
                            <div class="flex items-center gap-2.5">
                                <iconify-icon icon="solar:clipboard-remove-linear" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                <div>
                                    <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Pending Document Fulfillment</h3>
                                    <p class="m-0 mt-0.5 text-[11.5px] text-slate-400">Conversion unlocks only when the missing record is received.</p>
                                </div>
                            </div>
                            <button @click="openReminders()" :disabled="!enrReminderTargets.length" :class="enrPicked.length ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="flex h-8 items-center gap-1.5 rounded-lg border px-3 text-[11.5px] font-semibold disabled:opacity-45">
                                <iconify-icon icon="solar:letter-bold" width="14"></iconify-icon>
                                <span x-text="enrPicked.length ? 'Send reminder to ' + enrPicked.length + ' selected' : 'Send Reminder to All'"></span>
                            </button>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 p-3 dark:border-slate-800">
                            <div class="relative h-9 min-w-55 flex-1">
                                <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                <input x-model="enrQuery" placeholder="Search name, student no., LRN, grade, section or document" class="box-border h-full w-full rounded-lg border border-slate-200 py-0 pl-7.5 pr-3 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </div>
                            <select x-model="enrGrade" class="h-9 min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 text-[11.5px] font-medium text-slate-600 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <template x-for="g in enrGrades" :key="g"><option :value="g" x-text="g"></option></template>
                            </select>
                            <select x-model="enrSort" class="h-9 min-w-0 rounded-lg border border-slate-200 bg-white px-2.5 text-[11.5px] font-medium text-slate-600 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <option value="deadline">Sort: Submission deadline</option>
                                <option value="name">Sort: Student name</option>
                                <option value="grade">Sort: Grade level</option>
                                <option value="status">Sort: Document status</option>
                            </select>
                        </div>
                        <div class="nsb flex items-center gap-1.5 overflow-x-auto border-b border-slate-100 px-3 py-2.5 dark:border-slate-800">
                            <template x-for="f in enrFilters" :key="f.label">
                                <button
                                    @click="enrFilter = f.state; enrPicked = []"
                                    :style="{ borderColor: enrFilter === f.state ? '#0d4c8f' : '#e2e8f0', background: enrFilter === f.state ? '#0d4c8f' : 'transparent', color: enrFilter === f.state ? '#fff' : '#64748b' }"
                                    class="flex h-7.5 flex-none items-center gap-1.5 whitespace-nowrap rounded-lg border px-2.75 text-[11px] font-semibold"
                                ><span x-text="f.label"></span><span class="opacity-65" x-text="f.count"></span></button>
                            </template>
                        </div>
                        <div class="nsb overflow-x-auto">
                        <table class="w-full min-w-245 border-collapse text-left text-[12.5px]">
                            <thead>
                                <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                    <th class="w-8.5 py-2.5 pl-5">
                                        <button @click="toggleAllEnr()" :class="enrAllPicked ? 'bg-[#0d4c8f] border-[#0d4c8f] text-white' : 'bg-white border-slate-300 text-transparent'" class="flex h-4.25 w-4.25 items-center justify-center rounded-[5px] border-[1.5px]">
                                            <iconify-icon icon="solar:check-read-linear" width="11"></iconify-icon>
                                        </button>
                                    </th>
                                    <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Student</th>
                                    <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Grade &amp; section</th>
                                    <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Missing document</th>
                                    <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Submission deadline</th>
                                    <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                                    <th class="px-5 py-2.5 text-right text-[11px] font-semibold uppercase tracking-wide text-slate-400">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="r in enrFilteredRows" :key="r.id">
                                    <tr
                                        :class="enrPicked.includes(r.document_id) ? 'bg-[#f8fbff]' : 'bg-white dark:bg-slate-900'"
                                        class="border-b border-slate-100 dark:border-slate-800"
                                    >
                                        <td class="py-3 pl-5">
                                            <button
                                                @click="r.state !== 'verified' && toggleEnrPick(r.document_id)"
                                                :disabled="r.state === 'verified'"
                                                :class="enrPicked.includes(r.document_id) ? 'bg-[#0d4c8f] border-[#0d4c8f] text-white' : 'bg-white border-slate-300 text-transparent'"
                                                class="flex h-4.25 w-4.25 items-center justify-center rounded-[5px] border-[1.5px] disabled:opacity-35"
                                            >
                                                <iconify-icon icon="solar:check-read-linear" width="11"></iconify-icon>
                                            </button>
                                        </td>
                                        <td class="px-3 py-3">
                                            <div class="font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300" x-text="r.name"></div>
                                            <div class="text-[11px] text-slate-400">
                                                <span x-text="r.student_no"></span>
                                                <template x-if="r.lrn"><span><span class="text-slate-300">&middot;</span> LRN <span x-text="r.lrn"></span></span></template>
                                            </div>
                                        </td>
                                        <td class="px-3 py-3">
                                            <div class="text-slate-600 dark:text-slate-400" x-text="r.grade_level"></div>
                                            <div class="text-[11px]" :class="r.section ? 'text-slate-400' : 'text-slate-300 italic'" x-text="r.section || 'Not yet sectioned'"></div>
                                        </td>
                                        <td class="px-3 py-3">
                                            <span class="rounded-full bg-[#fee2e2] px-2.25 py-0.5 text-[10px] font-semibold text-[#b91c1c]" x-text="r.document"></span>
                                            <template x-if="r.affidavit">
                                                <div class="mt-1 text-[10.5px]" :class="r.affidavit_pending ? 'text-[#c2410c]' : 'text-[#15803d]'" x-text="r.affidavit"></div>
                                            </template>
                                        </td>
                                        <td class="px-3 py-3">
                                            <div class="font-medium" :style="{ color: r.state_fg }" x-text="r.deadline || 'No deadline set'"></div>
                                            <div class="text-[11px] text-slate-400" x-text="r.received_at ? ('Received ' + r.received_at) : (r.deadline_note || '')"></div>
                                            <button
                                                x-show="r.state !== 'verified'"
                                                @click="openEnrDeadline(r)"
                                                class="mt-0.5 text-[10.5px] font-semibold text-[#0d4c8f] underline decoration-dotted"
                                            >Change deadline</button>
                                        </td>
                                        <td class="px-3 py-3">
                                            <span class="whitespace-nowrap rounded-full px-2.25 py-0.5 text-[10px] font-bold" :style="{ background: r.state_bg, color: r.state_fg }" x-text="r.state_label"></span>
                                            <template x-if="r.last_reminder">
                                                <div class="mt-1 text-[10.5px] text-slate-400">Last reminder: <span x-text="r.last_reminder"></span> — <span x-text="r.last_reminder_status"></span></div>
                                            </template>
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            <div class="inline-flex gap-1.5">
                                                <button
                                                    x-show="r.can_receive"
                                                    @click="openEnrReceive(r)"
                                                    class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.75 py-1.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800"
                                                ><iconify-icon icon="solar:upload-minimalistic-linear" width="13"></iconify-icon>Receive Doc</button>
                                                <button
                                                    @click="openEnrOfficial(r)"
                                                    :disabled="!r.can_make_official"
                                                    :title="r.can_make_official ? 'Convert to Officially Enrolled' : 'Locked — ' + r.outstanding_count + ' requirement(s) still outstanding'"
                                                    :class="r.can_make_official ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white cursor-pointer' : 'border-slate-200 bg-[#f8fafc] text-slate-300 cursor-not-allowed dark:bg-slate-800'"
                                                    class="rounded-[7px] border px-3 py-1.75 text-[11.5px] font-semibold"
                                                ><span x-text="r.can_make_official ? 'Make Official' : 'Locked'"></span></button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                                <template x-if="!enrFilteredRows.length">
                                    <tr>
                                        <td colspan="7" class="px-5 py-9 text-center">
                                            <div class="text-[12.5px] font-medium text-slate-500" x-text="enrRows.length ? 'No learners match this view.' : 'No outstanding documents — every temporarily enrolled learner is up to date.'"></div>
                                            <div class="mt-1 text-[11.5px] text-slate-400" x-show="!enrRows.length">Learners appear here when an approved "To Follow" document is still owed after enrollment.</div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        </div>
                        <div class="border-t border-slate-100 px-4 py-2.5 text-[10.5px] text-slate-400 dark:border-slate-800" x-show="enrAutoDays.length">
                            Automatic reminders are sent on days <span class="font-semibold text-slate-500" x-text="enrAutoDays.map(d => d > 0 ? (d + ' before') : (d === 0 ? 'deadline day' : (Math.abs(d) + ' after'))).join(', ')"></span> — configurable in <span class="font-mono">config/mmsc.php</span>.
                        </div>
                    </div>

                    <div class="mt-5 flex items-start gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] p-5">
                        <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dbeafe]">
                            <iconify-icon icon="solar:scale-linear" width="18" class="text-[#0d4c8f]"></iconify-icon>
                        </div>
                        <div>
                            <div class="mb-1 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Basis: MMSC policy, under DepEd's current Basic Education Enrollment Policy</div>
                            <p class="m-0 max-w-195 text-xs leading-relaxed text-slate-600">A learner attending classes with incomplete records is recorded as <strong class="text-slate-700">Temporarily Enrolled</strong> — included in the class roster with grades recorded provisionally, but release of the permanent record (SF10) stays on hold until credentials are submitted. Every conversion writes to the audit log with actor, timestamp, and reason.</p>
                            <p class="m-0 mt-1.5 max-w-195 text-[11px] leading-relaxed text-slate-400">No order number is quoted here on purpose: DepEd's enrollment policy is reissued periodically, and a number printed in the interface goes stale without anyone noticing. Confirm the citation against the current issuance before putting it on anything the school sends out.</p>
                        </div>
                    </div>
                </div>

                {{-- Enrollment: Receive missing document modal --}}
                <div x-show="enrReceiveOf" x-cloak @click="closeEnrReceive()" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dbeafe]"><iconify-icon icon="solar:upload-minimalistic-linear" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Receive Missing Document</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="enrReceiveOf ? enrReceiveOf.name : ''"></div>
                            </div>
                        </div>
                        <template x-if="enrReceiveOf">
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <div class="rounded-lg border border-slate-200 bg-[#f8fafc] px-3 py-2.5 dark:border-slate-700 dark:bg-slate-800">
                                <div class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Missing</div>
                                <div class="mt-0.5 text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="enrReceiveOf.document"></div>
                                <div class="mt-0.5 text-[11px] text-slate-400">Submission deadline: <span x-text="enrReceiveOf.deadline || 'not set'"></span></div>
                            </div>
                            <div @dragover.prevent="enrRecvDragOver = true" @dragleave.prevent="enrRecvDragOver = false" @drop="onEnrRecvDrop($event)" :class="enrRecvFile ? 'border-[#bbf7d0] bg-[#f0fdf4]' : (enrRecvDragOver ? 'border-[#0d4c8f] bg-[#eff6ff]' : 'border-slate-300 bg-[#f8fafc]')" class="relative rounded-lg border-[1.5px] border-dashed p-3.5 text-center dark:border-slate-600 dark:bg-slate-800">
                                <input type="file" @change="onEnrRecvFile($event)" class="absolute inset-0 cursor-pointer opacity-0">
                                <iconify-icon :icon="enrRecvFile ? 'solar:file-check-bold' : 'solar:cloud-upload-bold'" width="20" :style="{ color: enrRecvFile ? '#16a34a' : '#94a3b8' }"></iconify-icon>
                                <div class="mt-1 text-[11.5px] text-slate-600 dark:text-slate-400" x-text="enrRecvFile ? enrRecvFile.name : 'Drag & drop or click to upload the scanned document'"></div>
                                <div class="mt-0.5 text-[10.5px] font-semibold text-slate-400">Optional — leave empty if you are filing the physical copy only</div>
                                <button x-show="enrRecvFile" @click="clearEnrRecvFile($event)" class="relative z-10 mt-1 text-[10.5px] font-semibold text-[#dc2626]">Remove</button>
                            </div>
                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Remarks (optional)</label>
                                <textarea x-model="enrRecvRemarks" rows="2" placeholder="e.g. Original sighted at the counter, photocopy filed" class="box-border w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            </div>
                            <button type="button" @click="enrVerified = !enrVerified" class="flex items-center gap-2.25 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-left dark:bg-slate-800">
                                <span :class="enrVerified ? 'bg-[#0d4c8f] border-[#0d4c8f]' : 'bg-white border-slate-200'" class="flex h-4.25 w-4.25 flex-none items-center justify-center rounded-[5px] border-[1.5px]">
                                    <iconify-icon x-show="enrVerified" icon="solar:check-read-linear" width="11" class="text-white"></iconify-icon>
                                </span>
                                <span class="text-xs font-medium text-slate-700 dark:text-slate-300">Verified: document matches the missing requirement on file</span>
                            </button>
                            <div class="text-[11px] leading-relaxed text-slate-400">
                                Receiving this document updates the learner's documentary status.
                                <template x-if="enrReceiveOf.outstanding_count > 1">
                                    <span><strong class="text-slate-700 dark:text-slate-300"><span x-text="enrReceiveOf.outstanding_count - 1"></span> other requirement(s)</strong> will still be outstanding afterwards.</span>
                                </template>
                                <template x-if="enrReceiveOf.outstanding_count === 1">
                                    <span>This is the last outstanding requirement — <strong class="text-slate-700 dark:text-slate-300">Make Official</strong> unlocks once it is recorded.</span>
                                </template>
                            </div>
                        </div>
                        </template>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="closeEnrReceive()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="doEnrReceive()" :disabled="!enrVerified || enrBusy" :class="enrVerified ? 'opacity-100' : 'opacity-50'" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Confirm &amp; Mark Received</button>
                        </div>
                    </div>
                </div>

                {{-- Enrollment: change submission deadline --}}
                <div x-show="enrDeadlineOf" x-cloak @click="closeEnrDeadline()" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fef3c7]"><iconify-icon icon="solar:calendar-bold" width="18" class="text-[#a16207]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Change Submission Deadline</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="enrDeadlineOf ? (enrDeadlineOf.name + ' — ' + enrDeadlineOf.document) : ''"></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <div class="text-[11.5px] text-slate-500">Current deadline: <strong class="text-slate-700 dark:text-slate-300" x-text="enrDeadlineOf ? (enrDeadlineOf.deadline || 'none') : ''"></strong></div>
                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">New submission deadline</label>
                                <input type="date" x-model="enrDeadlineDate" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Reason <span class="text-[#dc2626]">*</span></label>
                                <textarea x-model="enrDeadlineReason" rows="2" placeholder="e.g. Previous school confirmed the SF10 will be released after Aug 30" class="box-border w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"></textarea>
                            </div>
                            <div class="text-[11px] leading-relaxed text-slate-400">A deadline is never changed silently — the old date, the new one and this reason are written to the audit log, and the reminder schedule restarts from the new date.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="closeEnrDeadline()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="doEnrDeadline()" :disabled="!enrDeadlineDate || !enrDeadlineReason.trim() || enrBusy" :class="(enrDeadlineDate && enrDeadlineReason.trim()) ? 'opacity-100' : 'opacity-50'" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Update Deadline</button>
                        </div>
                    </div>
                </div>

                {{-- Enrollment: confirm official enrollment --}}
                <div x-show="enrOfficialOf" x-cloak @click="closeEnrOfficial()" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dcfce7]"><iconify-icon icon="solar:verified-check-bold" width="18" class="text-[#16a34a]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Confirm Official Enrollment</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="enrOfficialOf ? enrOfficialOf.name : ''"></div>
                            </div>
                        </div>
                        <template x-if="enrOfficialOf">
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <p class="m-0 text-[12.5px] leading-relaxed text-slate-600 dark:text-slate-400">All outstanding documentary requirements for this learner have been received and verified.</p>
                            <div class="flex items-center justify-center gap-3 rounded-lg border border-slate-200 bg-[#f8fafc] px-3 py-3.5 dark:border-slate-700 dark:bg-slate-800">
                                <span class="rounded-full bg-[#fef3c7] px-2.5 py-1 text-[10.5px] font-bold text-[#a16207]">TEMPORARILY ENROLLED</span>
                                <iconify-icon icon="solar:arrow-right-linear" width="16" class="text-slate-400"></iconify-icon>
                                <span class="rounded-full bg-[#dcfce7] px-2.5 py-1 text-[10.5px] font-bold text-[#15803d]">OFFICIALLY ENROLLED</span>
                            </div>
                            <div class="text-[11px] leading-relaxed text-slate-400">The historical "To Follow" record is kept for audit. This conversion is written to the audit log with your name and the time.</div>
                        </div>
                        </template>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="closeEnrOfficial()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="doEnrOfficial()" :disabled="enrBusy" class="rounded-lg border-none bg-[#16a34a] px-4 py-2.5 text-[12.5px] font-bold text-white">Confirm Official Enrollment</button>
                        </div>
                    </div>
                </div>

                {{-- ================= ANNOUNCEMENTS ================= --}}
                <x-panel-loader
                    when="activeTab === 'announcements' && loadingTab('announcements')"
                    failed="activeTab === 'announcements' && failedTab('announcements')"
                    retry="retryTab('announcements')"
                    label="Loading announcements and the school calendar…"
                    note="Notices, publish state, and the year's calendar entries."
                    :rows="6"
                />

                <div x-show="activeTab === 'announcements' && !loadingTab('announcements') && !failedTab('announcements')" class="grid grid-cols-1 items-start gap-4.5 xl:grid-cols-[420px_1fr]">
                    {{-- Compose --}}
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="min-w-0">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100" x-text="annEditingId ? 'Edit announcement' : 'Compose an announcement'"></div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Published notices reach whichever surfaces you tick below</div>
                            </div>
                            <button x-show="annEditingId" x-cloak @click="resetAnnForm()" class="flex-none rounded-lg border border-slate-200 bg-white px-2.5 py-1.25 text-[11px] font-semibold text-slate-500 dark:bg-slate-900">Cancel edit</button>
                        </div>
                        <div class="flex flex-col gap-3.5 px-5 py-4.5">
                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Headline</label>
                                <input x-model="annForm.headline" placeholder="e.g. Enrollment for S.Y. 2027–2028 opens April 1" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Message</label>
                                <div class="flex gap-1 rounded-t-lg border border-b-0 border-slate-200 bg-slate-100 p-1.5 dark:border-slate-700 dark:bg-slate-800">
                                    <button type="button" title="Bold" @click="insertAnnMarkup('**', '**')" class="flex h-6.5 w-6.5 items-center justify-center rounded-md text-xs font-bold text-slate-700 hover:bg-white dark:text-slate-300">B</button>
                                    <button type="button" title="Italic" @click="insertAnnMarkup('*', '*')" class="flex h-6.5 w-6.5 items-center justify-center rounded-md text-xs italic text-slate-700 hover:bg-white dark:text-slate-300">I</button>
                                    <button type="button" title="Bullet list" @click="insertAnnMarkup('\n- ', '')" class="flex h-6.5 w-6.5 items-center justify-center rounded-md text-sm text-slate-700 hover:bg-white dark:text-slate-300">&bull;</button>
                                </div>
                                <textarea x-ref="annMessage" x-model="annForm.message" rows="4" placeholder="Write in plain language a parent can act on — what, when, where, and what to bring." class="w-full resize-y rounded-b-lg border border-slate-200 bg-[#f8fafc] px-2.75 py-2.25 text-[12.5px] leading-relaxed text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
                                <div class="mt-1 text-[10.5px] text-slate-400">Supports **bold**, *italic*, and - bullet markdown — rendered on the website and portal.</div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-semibold text-slate-500">Category</label>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="c in annCatOptions" :key="c.key">
                                        <button @click="annForm.category = c.key" :class="annForm.category === c.key ? 'bg-[#eff6ff] text-[#0d4c8f] border-[#bfdbfe]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="flex items-center gap-1.5 rounded-full border px-3 py-1.75 text-[11px] font-semibold">
                                            <span class="h-1.75 w-1.75 rounded-full" :style="'background:' + c.color"></span><span x-text="c.label"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-semibold text-slate-500">Where it appears</label>
                                <div class="flex flex-col gap-2">
                                    <template x-for="ch in annAudienceOptions" :key="ch.key">
                                        <button
                                            @click="toggleAnnVisibility(ch.key)"
                                            :class="annForm.visibility.includes(ch.key) ? 'bg-[#eff6ff] border-[#bfdbfe]' : 'bg-white border-slate-200 dark:bg-slate-900'"
                                            class="flex w-full items-center gap-2.75 rounded-[10px] border px-3 py-2.5 text-left dark:border-slate-700"
                                        >
                                            <iconify-icon icon="solar:global-linear" width="16" :style="annForm.visibility.includes(ch.key) ? 'color:#0d4c8f' : 'color:#94a3b8'" class="flex-none"></iconify-icon>
                                            <span class="min-w-0 flex-1 text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="ch.label"></span>
                                            <iconify-icon :icon="annForm.visibility.includes(ch.key) ? 'solar:check-circle-bold' : 'solar:circle-linear'" width="16" :style="annForm.visibility.includes(ch.key) ? 'color:#0d4c8f' : 'color:#cbd5e1'" class="flex-none"></iconify-icon>
                                        </button>
                                    </template>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Publish on</label>
                                    <input type="date" x-model="annForm.publish_on" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                </div>
                                <div>
                                    <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Show until <span class="font-normal text-slate-400">(optional)</span></label>
                                    <input type="date" x-model="annForm.show_until" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                </div>
                            </div>
                            <div class="flex items-center gap-3 rounded-[10px] border border-slate-100 p-2.75 dark:border-slate-800">
                                <div class="min-w-0 flex-1">
                                    <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-300">Pin to the top</div>
                                    <div class="mt-0.5 text-[11px] text-slate-400">Keeps it above other notices on both portals</div>
                                </div>
                                <button @click="annForm.pinned = !annForm.pinned" :class="annForm.pinned ? 'bg-[#16a34a] justify-end' : 'bg-slate-300 justify-start'" class="flex h-6 w-10.5 flex-none rounded-full p-0.75">
                                    <span class="block h-4.5 w-4.5 rounded-full bg-white"></span>
                                </button>
                            </div>
                        </div>
                        <template x-if="annFlash">
                            <div class="mx-5 mb-1 flex items-center gap-2.5 rounded-[10px] border border-[#bbf7d0] bg-[#f0fdf4] px-3.25 py-2.75">
                                <iconify-icon icon="solar:check-circle-bold" width="16" class="flex-none text-[#16a34a]"></iconify-icon>
                                <span class="text-[11.5px] font-semibold text-[#15803d]" x-text="annFlash"></span>
                            </div>
                        </template>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                            <button @click="saveAnnouncement(false)" :disabled="annBusy" class="h-9 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Save draft</button>
                            <button
                                @click="saveAnnouncement(true)"
                                :disabled="annBusy || !(annForm.headline.trim() && annForm.message.trim() && annForm.visibility.length)"
                                :class="(annForm.headline.trim() && annForm.message.trim() && annForm.visibility.length && !annBusy) ? 'bg-[#0d4c8f] border-[#0d4c8f] text-white cursor-pointer' : 'bg-slate-100 border-slate-200 text-slate-300 cursor-not-allowed dark:bg-slate-800'"
                                class="flex h-9 items-center gap-1.75 whitespace-nowrap rounded-lg border px-3.5 text-[12.5px] font-semibold"
                            ><iconify-icon icon="solar:paper-plane-bold" width="15"></iconify-icon><span x-text="annEditingId ? 'Save & Publish' : 'Publish'"></span></button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-4.5">
                        {{-- Posted & scheduled notices --}}
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                <div class="min-w-50">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Posted &amp; scheduled notices</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">
                                        <span x-text="annCounts.Published"></span> live &middot;
                                        <span x-text="annCounts.Scheduled"></span> scheduled &middot;
                                        <span x-text="annCounts.Draft"></span> draft
                                    </div>
                                </div>
                                <div class="flex gap-1.5">
                                    <template x-for="f in ['All', 'Published', 'Scheduled', 'Draft']" :key="f">
                                        <button @click="annFilter = f" :class="annFilter === f ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="h-8 rounded-lg border px-3 text-[11.5px] font-semibold" x-text="f"></button>
                                    </template>
                                </div>
                            </div>
                            <div class="flex flex-col gap-2.75 px-5 py-4">
                                <template x-for="a in annFiltered" :key="a.id">
                                    <div class="rounded-[11px] border p-4" :class="dark ? 'border-slate-700 bg-slate-900' : (a.status === 'published' ? 'border-slate-200 bg-white' : 'border-slate-200 bg-[#fcfdfe]')">
                                        <div class="flex items-start gap-3">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span x-show="a.pinned" x-cloak title="Pinned to the top of both portals" class="flex h-5 w-5 flex-none items-center justify-center rounded-full border border-[#fed7aa] bg-[#fff7ed] text-[#c2620c]">
                                                        <iconify-icon icon="solar:pin-bold" width="12"></iconify-icon>
                                                    </span>
                                                    <span class="text-[13px] font-semibold" :style="'color:' + (dark ? '#f1f5f9' : '#0f172a')" x-text="a.headline"></span>
                                                    <span class="rounded-md border px-2.5 py-0.75 text-[10px] font-bold uppercase tracking-wide" :style="dark ? 'border-color:#55afe1;color:#55afe1' : ('border-color:' + a.category_color + ';color:' + a.category_color)" x-text="a.category_label"></span>
                                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold tracking-wide" :style="'background:' + a.status_color.bg + ';color:' + a.status_color.fg" x-text="a.status_label.toUpperCase()"></span>
                                                </div>
                                                <div class="mt-1.5 text-[11.5px] leading-relaxed text-slate-500" x-text="a.excerpt || a.message"></div>
                                                <div class="mt-2 flex flex-wrap items-center gap-2.5">
                                                    <span class="text-[11px] text-slate-400" x-text="a.posted_label"></span>
                                                    <span class="h-1 w-1 rounded-full bg-slate-200"></span>
                                                    <span class="text-[11px] text-slate-400" x-text="annChannelLabels(a)"></span>
                                                    <template x-if="a.author"><span class="text-[11px] text-slate-400" x-text="'· ' + a.author"></span></template>
                                                </div>
                                            </div>
                                            <div class="flex flex-none flex-col items-end gap-1.5">
                                                <div class="flex gap-1.5">
                                                    <button x-show="a.status === 'published'" @click="setAnnPublished(a, false)" class="h-7.5 whitespace-nowrap rounded-lg border px-2.75 text-[11px] font-semibold" style="border-color:#fecaca;color:#dc2626">Unpublish</button>
                                                    <button x-show="a.status !== 'published'" @click="setAnnPublished(a, true)" class="h-7.5 whitespace-nowrap rounded-lg border px-2.75 text-[11px] font-semibold" :style="dark ? 'border-color:#55afe1;color:#55afe1' : 'border-color:#bfdbfe;color:#0d4c8f'">Publish now</button>
                                                    <button @click="editAnnouncement(a)" class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-800">
                                                        <iconify-icon icon="solar:pen-linear" width="14"></iconify-icon>
                                                    </button>
                                                    <button @click="deleteAnnouncement(a)" class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-[#dc2626] dark:bg-slate-800">
                                                        <iconify-icon icon="solar:trash-bin-trash-linear" width="14"></iconify-icon>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!annFiltered.length">
                                    <div class="rounded-[11px] border border-dashed border-slate-200 px-4 py-8 text-center dark:border-slate-700">
                                        <iconify-icon icon="solar:notification-unread-lines-linear" width="24" class="text-slate-300"></iconify-icon>
                                        <p class="m-0 mt-2 text-[12px] text-slate-400">Nothing in this filter yet.</p>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- School calendar --}}
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                <div class="min-w-55">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">School calendar — S.Y. {{ config('mmsc.academic_year') }}</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400"><span x-text="calRows.length"></span> entries &middot; the same entries every dashboard's calendar strip reads from</div>
                                </div>
                                <div class="flex gap-2">
                                    <button @click="openCalEntry()" class="flex h-8.5 items-center gap-1.5 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3.25 text-xs font-semibold text-[#0d4c8f] dark:bg-slate-900">
                                        <iconify-icon icon="solar:calendar-add-bold" width="14"></iconify-icon>Add entry
                                    </button>
                                    <button @click="genBand = ''; genCalOpen = true" class="flex h-8.5 items-center gap-1.5 whitespace-nowrap rounded-lg border-none bg-[#0d4c8f] px-3.25 text-xs font-semibold text-white">
                                        <iconify-icon icon="solar:download-minimalistic-bold" width="14"></iconify-icon>Download official calendar
                                    </button>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-2.75 px-5 py-4 sm:grid-cols-2">
                                <template x-for="m in calGroupedByMonth" :key="m.label">
                                    <div class="rounded-[10px] border border-slate-100 p-3.5 dark:border-slate-800">
                                        <div class="mb-2.5 flex items-center justify-between gap-2.5">
                                            <span class="text-[11px] font-bold uppercase tracking-wide text-[#0d4c8f]" x-text="m.label"></span>
                                            <span class="text-[10.5px] text-slate-400" x-text="m.count"></span>
                                        </div>
                                        <div class="flex flex-col gap-1.75">
                                            <template x-for="e in m.items" :key="e.id">
                                                <div class="group flex items-center gap-2.25">
                                                    <span class="h-1.75 w-1.75 flex-none rounded-full" :style="'background:#' + e.fill"></span>
                                                    <span class="min-w-0 flex-1 truncate text-[11.5px] text-slate-700 dark:text-slate-300" x-text="e.label"></span>
                                                    <span class="flex-none tabular-nums text-[10.5px] text-slate-400" x-text="e.range_label"></span>
                                                    <button @click="removeCalEntry(e.id)" class="flex-none text-slate-300 opacity-0 group-hover:opacity-100 hover:text-[#dc2626]">
                                                        <iconify-icon icon="solar:close-circle-linear" width="13"></iconify-icon>
                                                    </button>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!calGroupedByMonth.length">
                                    <p class="m-0 text-[12px] text-slate-400 sm:col-span-2">Nothing on the calendar for this school year yet.</p>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>


                <p class="mt-8 text-center text-[11.5px] text-slate-400">&copy; 2026 My Messiah School of Cavite. All rights reserved.</p>

                {{-- Add calendar entry modal --}}
                <div x-show="calEntryOpen" x-cloak @click="closeCalEntry()" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#eff6ff]"><iconify-icon icon="solar:calendar-add-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Add calendar entry</div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <div>
                                <label class="mb-1.25 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Title</label>
                                <input x-model="calForm.label" placeholder="e.g. Enrollment Week" class="w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <span x-show="calErr('label')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="calErr('label')"></span>
                            </div>
                            <div class="grid grid-cols-1 gap-2.75 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.25 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Date</label>
                                    <input type="date" x-model="calForm.date" class="w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <span x-show="calErr('date')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="calErr('date')"></span>
                                </div>
                                <div>
                                    <label class="mb-1.25 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Through <span class="font-normal normal-case text-slate-400">(optional)</span></label>
                                    <input type="date" x-model="calForm.ends_on" class="w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <span x-show="calErr('ends_on')" x-cloak class="mt-1 block text-[11px] text-[#dc2626]" x-text="calErr('ends_on')"></span>
                                </div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Type</label>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="t in calTypeOptions" :key="t.key">
                                        <button type="button" @click="calForm.type = t.key" :class="calForm.type === t.key ? 'bg-[#eff6ff] text-[#0d4c8f] border-[#bfdbfe]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-[11px] font-semibold">
                                            <span class="h-1.75 w-1.75 rounded-full" :style="'background:#' + t.fill"></span><span x-text="t.label"></span>
                                        </button>
                                    </template>
                                </div>
                                <p class="m-0 mt-1.5 text-[10.5px] text-slate-400" x-text="calTypeBlocksOnsite ? 'The Registrar window is closed on this kind of day, so no onsite admission appointment will be offered for it.' : 'The office stays open on this kind of day; onsite admission appointments are unaffected.'"></p>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Grade level</label>
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button" @click="calForm.grade_band = ''" :class="!calForm.grade_band ? 'bg-[#eff6ff] text-[#0d4c8f] border-[#bfdbfe]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3 py-1.5 text-[11px] font-semibold">All grade levels</button>
                                    <template x-for="b in calBandOptions" :key="b.key">
                                        <button type="button" @click="calForm.grade_band = b.key" :class="calForm.grade_band === b.key ? 'bg-[#eff6ff] text-[#0d4c8f] border-[#bfdbfe]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3 py-1.5 text-[11px] font-semibold" x-text="b.label"></button>
                                    </template>
                                </div>
                                <p class="m-0 mt-1.5 text-[10.5px] text-slate-400">Scoping this to one band is what keeps, for example, an Elementary teacher's dashboard from showing a Senior High exam date.</p>
                            </div>
                            <label class="flex items-start gap-2.5">
                                <input type="checkbox" x-model="calForm.is_public" :disabled="calForm.type === 'registrar_closure'" class="mt-0.5 h-4 w-4 flex-none">
                                <span class="text-[11.5px] leading-relaxed text-slate-600 dark:text-slate-300">
                                    Show on the public website's calendar
                                    <span x-show="calForm.type === 'registrar_closure'" x-cloak class="block text-[10.5px] text-slate-400">A Registrar closure is an internal scheduling fact and is never shown publicly.</span>
                                </span>
                            </label>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="closeCalEntry()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="addCalEntry()" :disabled="!calEntryValid || calBusy" :class="(calEntryValid && !calBusy) ? 'opacity-100' : 'opacity-50'" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Add entry</button>
                        </div>
                    </div>
                </div>

                {{-- Download official calendar modal.
                     Deliberately NOT a "choose what goes in" selective sync —
                     visibility is a property of each row (an announcement's own
                     visibility set, a calendar entry's own Public flag), checked
                     live by whoever reads it, the same way visibility works
                     everywhere else in this system. A year's official calendar
                     is comprehensive by nature; there is nothing to select here,
                     only a band and the school year to confirm. --}}
                <div x-show="genCalOpen" x-cloak @click="genCalOpen = false" class="fixed inset-0 z-[246] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-105 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#eff6ff]"><iconify-icon icon="solar:download-minimalistic-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Download official calendar</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">S.Y. {{ config('mmsc.academic_year') }} &middot; the full year, matching the school's own template</div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <div>
                                <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Grade level</label>
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button" @click="genBand = ''" :class="!genBand ? 'bg-[#eff6ff] text-[#0d4c8f] border-[#bfdbfe]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3 py-1.5 text-[11px] font-semibold">All grade levels</button>
                                    <template x-for="b in calBandOptions" :key="b.key">
                                        <button type="button" @click="genBand = b.key" :class="genBand === b.key ? 'bg-[#eff6ff] text-[#0d4c8f] border-[#bfdbfe]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3 py-1.5 text-[11px] font-semibold" x-text="b.label"></button>
                                    </template>
                                </div>
                            </div>
                            <p class="m-0 rounded-[10px] bg-[#f8fafc] px-3.5 py-3 text-[11.5px] leading-relaxed text-slate-500 dark:bg-slate-800">
                                A comprehensive .docx for the whole school year — month grids, shaded day-cells, and the colour
                                key, filled from the same entries listed above. Registrar closures are never included; they are
                                an internal scheduling fact, not something a family reads a calendar for.
                            </p>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="genCalOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <a :href="genDownloadUrl" @click="genCalOpen = false" class="flex items-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white no-underline">
                                <iconify-icon icon="solar:download-minimalistic-bold" width="15"></iconify-icon>Download
                            </a>
                        </div>
                    </div>
                </div>

            </main>
        </div>

        {{-- DATA CORRECTION REVIEW MODAL --}}
        <template x-if="corrCurrent">
            <div class="fixed inset-0 z-80 flex items-center justify-center p-4">
                <div @click="closeCorrection()" class="absolute inset-0 bg-slate-900/45"></div>
                <div class="nsb relative max-h-[90vh] w-full max-w-150 overflow-y-auto rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <iconify-icon icon="solar:pen-new-square-bold" width="19" class="flex-none text-[#a855f7]"></iconify-icon>
                        <div class="min-w-0 flex-1">
                            <div class="text-[14px] font-semibold text-slate-900 dark:text-slate-100" x-text="corrCurrent.learner"></div>
                            <div class="text-[11px] text-slate-400"><span x-text="corrCurrent.student_no"></span> &middot; <span x-text="corrCurrent.grade"></span> &middot; filed by <span x-text="corrCurrent.requester"></span></div>
                        </div>
                        <button @click="closeCorrection()" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-transparent text-slate-400">
                            <iconify-icon icon="solar:close-circle-linear" width="18"></iconify-icon>
                        </button>
                    </div>

                    <div class="flex flex-col gap-4 p-5">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-[9px] border border-slate-200 px-3.5 py-3 dark:border-slate-700">
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Current value</div>
                                <div class="mt-1 text-[14px] font-semibold text-slate-800 dark:text-slate-100" x-text="corrCurrent.current_value || '—'"></div>
                            </div>
                            <div class="rounded-[9px] border border-slate-200 px-3.5 py-3 dark:border-slate-700">
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Requested value</div>
                                <div class="mt-1 text-[14px] font-semibold text-slate-800 dark:text-slate-100" x-text="corrCurrent.requested_value || '—'"></div>
                            </div>
                        </div>

                        <div class="rounded-[9px] bg-[#faf5ff] px-3.5 py-3 text-[11.5px] leading-relaxed text-[#6b21a8]">
                            <span class="font-semibold">Field:</span> <span x-text="corrCurrent.field"></span>
                            <span class="mx-2">&middot;</span>
                            <span class="font-semibold">Filed:</span> <span x-text="corrCurrent.filed_on"></span>
                        </div>

                        <div class="rounded-[9px] bg-[#f8fafc] px-3.5 py-2.75 text-[11.5px] leading-relaxed text-slate-600 dark:bg-slate-800 dark:text-slate-300" x-text="corrCurrent.reason || 'No reason was provided with the request.'"></div>

                        <div x-show="corrCurrent.document_url" class="rounded-[9px] border border-slate-200 bg-white p-3 dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-2 flex items-center justify-between gap-3">
                                <div class="text-[11.5px] font-semibold text-slate-600 dark:text-slate-300" x-text="corrCurrent.document_name || 'Supporting document'"></div>
                                <a :href="corrCurrent.document_url" target="_blank" class="inline-flex items-center gap-1.75 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] dark:bg-slate-900">Open</a>
                            </div>
                            <iframe :src="corrCurrent.document_url" class="h-60 w-full rounded-lg border border-slate-200 bg-slate-50 dark:border-slate-700"></iframe>
                        </div>

                        <div class="space-y-3">
                            <div x-show="corrCurrent.field_key === 'full_name'" class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">First name</label>
                                    <input x-model="corrParts.first_name" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                </div>
                                <div>
                                    <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Middle name</label>
                                    <input x-model="corrParts.middle_name" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                </div>
                                <div>
                                    <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Last name</label>
                                    <input x-model="corrParts.last_name" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                </div>
                                <div>
                                    <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Suffix</label>
                                    <input x-model="corrParts.suffix" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                </div>
                            </div>

                            <div x-show="corrCurrent.field_key !== 'full_name'">
                                <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Applied value</label>
                                <input x-model="corrApplied" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            </div>

                            <div>
                                <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Decision note</label>
                                <textarea x-model="corrNote" rows="3" placeholder="Optional note for approval. Required if rejecting the request." class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button @click="closeCorrection()" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Close</button>
                        <button @click="decideCorrection('reject')" :disabled="corrBusy" class="h-9.5 rounded-lg border-none bg-[#b45309] px-4 text-[12.5px] font-semibold text-white disabled:opacity-50">Reject</button>
                        <button @click="decideCorrection('approve')" :disabled="corrBusy" class="h-9.5 rounded-lg border-none bg-[#0d4c8f] px-4 text-[12.5px] font-semibold text-white disabled:opacity-50">Approve</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- PROMOTION & SF9 REVIEW MODAL --}}
        <template x-if="cardCurrent">
            <div class="fixed inset-0 z-80 flex items-center justify-center p-4">
                <div @click="cardOpenId = null" class="absolute inset-0 bg-slate-900/45"></div>
                <div class="nsb relative max-h-[90vh] w-full max-w-140 overflow-y-auto rounded-xl bg-white shadow-2xl dark:bg-slate-900">
                    <div class="flex items-center gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                        <iconify-icon icon="solar:diploma-verified-bold" width="19" class="flex-none text-[#0d4c8f]"></iconify-icon>
                        <div class="min-w-0 flex-1">
                            <div class="text-[14px] font-semibold text-slate-900 dark:text-slate-100" x-text="cardCurrent.name"></div>
                            <div class="text-[11px] text-slate-400"><span x-text="cardCurrent.section"></span> &middot; submitted by <span x-text="cardCurrent.adviser"></span><span x-show="cardCurrent.submitted_at" x-text="' on ' + cardCurrent.submitted_at"></span></div>
                        </div>
                        <button @click="cardOpenId = null" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border-none bg-transparent text-slate-400">
                            <iconify-icon icon="solar:close-circle-linear" width="18"></iconify-icon>
                        </button>
                    </div>

                    <div class="flex flex-col gap-4 p-5">
                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-[9px] border border-slate-200 px-3.5 py-3 dark:border-slate-700">
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">General average</div>
                                <div class="mt-1 text-[20px] font-bold tabular-nums text-slate-900 dark:text-slate-100" x-text="cardCurrent.general_average === null ? '—' : Number(cardCurrent.general_average).toFixed(2)"></div>
                            </div>
                            <div class="rounded-[9px] border border-slate-200 px-3.5 py-3 dark:border-slate-700">
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Action taken</div>
                                <span class="mt-1.5 inline-block rounded-full px-2.5 py-1 text-[11px] font-bold" :style="'background:' + cardCurrent.result_bg + ';color:' + cardCurrent.result_fg" x-text="cardCurrent.result_label"></span>
                            </div>
                        </div>

                        <div x-show="cardCurrent.back_subjects" class="rounded-[9px] bg-[#fffbeb] px-3.5 py-2.75 text-[11.5px] text-[#92400e]">
                            Deficiencies: <span class="font-semibold" x-text="cardCurrent.back_subjects"></span>
                        </div>
                        <div x-show="cardCurrent.remarks" class="rounded-[9px] bg-[#f8fafc] px-3.5 py-2.75 text-[11.5px] text-slate-600 dark:bg-slate-800" x-text="cardCurrent.remarks"></div>

                        <div x-show="cardCurrent.has_attachment">
                            <a :href="'{{ url('registrar/report-cards') }}/' + cardCurrent.id + '/attachment'" target="_blank" class="inline-flex items-center gap-1.75 rounded-lg border border-slate-200 bg-white px-3 py-2 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">
                                <iconify-icon icon="solar:paperclip-linear" width="14"></iconify-icon><span x-text="cardCurrent.attachment_name || 'Open attachment'"></span>
                            </a>
                        </div>

                        {{-- Honors: the adviser recommends, this confirms. The
                             eligibility line is recomputed from the school's
                             criteria, never taken from the submission. --}}
                        <div x-show="cardCurrent.can_approve">
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Academic honor</label>
                            <select x-model="cardHonors" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-2.5 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                                <option value="">None</option>
                                <template x-for="h in reportCards.honors" :key="h.key">
                                    <option :value="h.key" x-text="h.label + ' (' + h.min.toFixed(2) + '+)'"></option>
                                </template>
                            </select>
                            <p x-show="cardCurrent.honors_note" class="mt-1 text-[10.5px]"
                               :class="cardCurrent.honors_eligibility === 'qualified' ? 'text-[#15803d]' : (cardCurrent.honors_eligibility === 'for_review' ? 'text-[#a16207]' : 'text-slate-400')"
                               x-text="cardCurrent.honors_note"></p>
                        </div>

                        <div x-show="cardMode === 'review' && cardCurrent.can_approve">
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Note (optional)</label>
                            <input x-model="cardNote" placeholder="Anything to record with this decision" class="h-10 w-full min-w-0 rounded-lg border border-slate-200 px-3 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                        </div>

                        <div x-show="cardMode === 'return'">
                            <label class="mb-1.25 block text-[11.5px] font-semibold text-slate-600 dark:text-slate-300">Why is this going back?</label>
                            <textarea x-model="cardReason" rows="3" placeholder="The adviser sees this — say what needs changing" class="w-full min-w-0 rounded-lg border border-slate-200 px-3 py-2 text-[13px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200"></textarea>
                        </div>

                        <p class="rounded-[9px] bg-[#eff6ff] px-3.5 py-2.75 text-[10.5px] leading-relaxed text-[#1e40af]"
                           x-text="cardCurrent.can_approve
                               ? 'Accepting writes this result to the learner\'s permanent record and sets their end-of-year status. The family sees nothing until you publish it separately.'
                               : 'This result is already on the permanent record. Publishing releases the report card to the Student and Parent portals.'"></p>

                        <div x-show="cardError" class="rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.5 py-2.5 text-[11.5px] text-[#b91c1c]" x-text="cardError"></div>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 border-t border-slate-100 px-5 py-4 dark:border-slate-800">
                        <button x-show="cardMode === 'return'" @click="cardMode = 'review'" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Back</button>
                        <button x-show="cardMode === 'review' && cardCurrent.can_approve" @click="cardMode = 'return'" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Return to adviser</button>
                        <button x-show="cardMode === 'return'" @click="returnCard()" :disabled="cardBusy" class="h-9.5 rounded-lg border-none bg-[#b45309] px-4 text-[12.5px] font-semibold text-white">Send back</button>
                        <button x-show="cardMode === 'review' && cardCurrent.can_approve" @click="approveCard()" :disabled="cardBusy" class="h-9.5 rounded-lg border-none bg-[#0d4c8f] px-4 text-[12.5px] font-semibold text-white">Accept result</button>
                        <button x-show="cardMode === 'review' && cardCurrent.can_publish" @click="publishCard()" :disabled="cardBusy" class="h-9.5 rounded-lg border-none bg-[#15803d] px-4 text-[12.5px] font-semibold text-white">Publish to family</button>
                    </div>
                </div>
            </div>
        </template>

        {{-- TOAST --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 z-[500] flex w-max max-w-[calc(100vw-32px)] -translate-x-1/2 items-center gap-2.25 rounded-[10px] bg-slate-900 px-5 py-3 text-[12.5px] font-semibold text-white shadow-[0_12px_32px_rgba(15,23,42,.3)]">
            <iconify-icon :icon="toastKind === 'error' ? 'solar:danger-triangle-bold' : 'solar:check-circle-bold'" width="16" :class="toastKind === 'error' ? 'text-amber-400' : 'text-emerald-400'"></iconify-icon><span x-text="toast"></span>
        </div>
    </div>
</x-layout>
