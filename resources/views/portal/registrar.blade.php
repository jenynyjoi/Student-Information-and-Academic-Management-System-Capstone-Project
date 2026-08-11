@php
// Applications still on the Registrar's desk — drives the sidebar badge and
// the dashboard's "needs attention" framing.
$openApplications = collect($applicationsRaw)
    ->whereIn('review_status', ['pending_review', 'for_resubmission'])
    ->count();

$navGroups = [
    ['title' => 'Main Operations', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:chart-square-bold', 'label' => 'Dashboard', 'count' => count($alertsRaw) ?: null],
        ['tab' => 'review', 'icon' => 'solar:document-add-bold', 'label' => 'Admission Review', 'count' => $openApplications ?: null],
        ['tab' => 'enrollment', 'icon' => 'solar:transfer-horizontal-bold', 'label' => 'Enrollment Status', 'count' => 23],
        ['tab' => 'sectioning', 'icon' => 'solar:widget-4-bold', 'label' => 'Sectioning', 'count' => 8],
        ['tab' => 'records', 'icon' => 'solar:folder-with-files-bold', 'label' => 'Student Records', 'count' => 441],
    ]],
    ['title' => 'Records & Periodic', 'items' => [
        ['tab' => 'requests', 'icon' => 'solar:printer-bold', 'label' => 'Document Requests', 'count' => 5],
        ['tab' => 'clearance', 'icon' => 'solar:clipboard-check-bold', 'label' => 'Clearance Sign-Off', 'count' => null],
        ['tab' => 'eosy', 'icon' => 'solar:restart-square-bold', 'label' => 'Year-End & Rollover', 'count' => 4],
    ]],
    ['title' => 'System', 'items' => [
        ['tab' => 'announcements', 'icon' => 'solar:notification-unread-lines-bold', 'label' => 'Announcements', 'count' => 2],
        ['tab' => 'settings', 'icon' => 'solar:settings-bold', 'label' => 'Settings', 'count' => null],
    ]],
];

$syOptions = [
    ['label' => 'S.Y. 2026–2027', 'tag' => 'ACTIVE', 'active' => true],
    ['label' => 'S.Y. 2025–2026', 'tag' => 'ARCHIVE', 'active' => false],
    ['label' => 'S.Y. 2024–2025', 'tag' => 'ARCHIVE', 'active' => false],
    ['label' => 'S.Y. 2023–2024', 'tag' => 'ARCHIVE', 'active' => false],
];

$notifItems = [
    ['icon' => 'solar:danger-triangle-bold', 'tint' => '#fef3c7', 'fg' => '#a16207', 'title' => 'Withdrawal clearance overdue', 'detail' => 'Ezekiel J. Domingo — Guidance sign-off pending 4 days.', 'time' => '2 hours ago', 'unread' => true],
    ['icon' => 'solar:document-add-bold', 'tint' => '#eff6ff', 'fg' => '#0d4c8f', 'title' => 'New document request logged', 'detail' => 'Good Moral Certificate requested by St. Dominic School.', 'time' => '3 hours ago', 'unread' => true],
    ['icon' => 'solar:medal-ribbons-star-bold', 'tint' => '#f0fdf4', 'fg' => '#15803d', 'title' => 'Section awaiting your approval', 'detail' => 'Grade 10 — St. Dominic reached 100% clearance.', 'time' => 'Yesterday', 'unread' => false],
    ['icon' => 'solar:widget-4-bold', 'tint' => '#fff7ed', 'fg' => '#c2410c', 'title' => '4 sections still unassigned', 'detail' => 'Sectioning has learners waiting in the unassigned pool.', 'time' => 'Yesterday', 'unread' => false],
    ['icon' => 'solar:import-bold', 'tint' => '#f1f5f9', 'fg' => '#475569', 'title' => 'Batch import completed', 'detail' => '8 learners imported via SF1_Grade7_Batch_2026.xlsx.', 'time' => '2 days ago', 'unread' => false],
];

$userMenu = [
    ['icon' => 'solar:user-circle-linear', 'label' => 'My Account', 'fg' => '#334155'],
    ['icon' => 'solar:bell-linear', 'label' => 'Notification Settings', 'fg' => '#334155'],
    ['icon' => 'solar:logout-2-linear', 'label' => 'Logout', 'fg' => '#dc2626'],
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

$genderByLevel = [
    ['level' => 'Grades 1–6', 'malePct' => '49%', 'femalePct' => '51%', 'counts' => '92 / 96'],
    ['level' => 'Grades 7–10', 'malePct' => '51%', 'femalePct' => '49%', 'counts' => '78 / 75'],
    ['level' => 'Grades 11–12', 'malePct' => '44%', 'femalePct' => '56%', 'counts' => '44 / 56'],
];

$weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
$calLegend = [
    ['color' => '#3b82f6', 'label' => 'Enrollment'],
    ['color' => '#ef4444', 'label' => 'Deadline'],
    ['color' => '#22c55e', 'label' => 'School Event'],
    ['color' => '#a855f7', 'label' => 'Holiday'],
];
$dayEvents = [
    ['color' => '#3b82f6', 'title' => 'Hard copy verification — walk-in day', 'type' => 'Enrollment'],
];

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
$secLevels = [
    ['label' => 'All', 'bg' => '#0d4c8f', 'fg' => '#fff', 'border' => '#0d4c8f'],
    ['label' => 'Grade 8', 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
    ['label' => 'Grade 11–12', 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
];

$adviserPool = [
    ['name' => 'Mr. Joel Ramirez', 'label' => 'Mr. Joel Ramirez — 1 advisory section'],
    ['name' => 'Ms. Karen Villanueva', 'label' => 'Ms. Karen Villanueva — 1 advisory section'],
    ['name' => 'Mrs. Liza Fernandez', 'label' => 'Mrs. Liza Fernandez — 1 advisory section'],
    ['name' => 'Mr. Paolo Diaz', 'label' => 'Mr. Paolo Diaz — 1 advisory section'],
    ['name' => 'Ms. Grace Tolentino', 'label' => 'Ms. Grace Tolentino — 1 advisory section'],
    ['name' => 'Mrs. Aida Bautista', 'label' => 'Mrs. Aida Bautista — available'],
    ['name' => 'Mr. Dennis Alcantara', 'label' => 'Mr. Dennis Alcantara — available'],
    ['name' => 'Ms. Rhea Mangubat', 'label' => 'Ms. Rhea Mangubat — available'],
];

$sections = [
    ['id' => 's1', 'name' => 'Grade 11 — STEM A', 'level' => 'Grade 11', 'strand' => 'STEM', 'adviser' => 'Mr. Joel Ramirez', 'cap' => 40, 'roster' => ['M', 'M', 'F'], 'count' => 3, 'pct' => '8%', 'color' => '#22c55e', 'capBadge' => 'OPEN', 'capBg' => '#dcfce7', 'capFg' => '#15803d', 'adviserColor' => '#64748b'],
    ['id' => 's2', 'name' => 'Grade 11 — STEM B', 'level' => 'Grade 11', 'strand' => 'STEM', 'adviser' => 'Ms. Karen Villanueva', 'cap' => 40, 'roster' => ['M', 'F'], 'count' => 2, 'pct' => '5%', 'color' => '#22c55e', 'capBadge' => 'OPEN', 'capBg' => '#dcfce7', 'capFg' => '#15803d', 'adviserColor' => '#64748b'],
    ['id' => 's3', 'name' => 'Grade 11 — ABM Aquinas', 'level' => 'Grade 11', 'strand' => 'ABM', 'adviser' => 'Mrs. Liza Fernandez', 'cap' => 35, 'roster' => ['F', 'M', 'F'], 'count' => 3, 'pct' => '9%', 'color' => '#22c55e', 'capBadge' => 'OPEN', 'capBg' => '#dcfce7', 'capFg' => '#15803d', 'adviserColor' => '#64748b'],
    ['id' => 's4', 'name' => 'Grade 12 — HUMSS Loyola', 'level' => 'Grade 12', 'strand' => 'HUMSS', 'adviser' => 'Mr. Paolo Diaz', 'cap' => 35, 'roster' => ['M', 'F'], 'count' => 2, 'pct' => '6%', 'color' => '#22c55e', 'capBadge' => 'OPEN', 'capBg' => '#dcfce7', 'capFg' => '#15803d', 'adviserColor' => '#64748b'],
    ['id' => 's5', 'name' => 'Grade 12 — GAS Xavier', 'level' => 'Grade 12', 'strand' => 'GAS', 'adviser' => 'Unassigned', 'cap' => 35, 'roster' => [], 'count' => 0, 'pct' => '0%', 'color' => '#22c55e', 'capBadge' => 'OPEN', 'capBg' => '#dcfce7', 'capFg' => '#15803d', 'adviserColor' => '#dc2626'],
    ['id' => 's6', 'name' => 'Grade 8 — St. Agnes', 'level' => 'Grade 8', 'strand' => 'JHS Core', 'adviser' => 'Ms. Grace Tolentino', 'cap' => 45, 'roster' => ['F', 'M'], 'count' => 2, 'pct' => '4%', 'color' => '#22c55e', 'capBadge' => 'OPEN', 'capBg' => '#dcfce7', 'capFg' => '#15803d', 'adviserColor' => '#64748b'],
];

$unassignedStudents = [
    ['id' => 'u1', 'name' => 'Jomar C. Villanueva', 'level' => 'Grade 11', 'strand' => 'STEM', 'sex' => 'M'],
    ['id' => 'u2', 'name' => 'Nathaniel P. Ocampo', 'level' => 'Grade 11', 'strand' => 'STEM', 'sex' => 'M'],
    ['id' => 'u3', 'name' => 'Jasmine Kaye O. Bermudez', 'level' => 'Grade 11', 'strand' => 'ABM', 'sex' => 'F'],
    ['id' => 'u4', 'name' => 'Ezekiel J. Domingo', 'level' => 'Grade 12', 'strand' => 'HUMSS', 'sex' => 'M'],
    ['id' => 'u5', 'name' => 'Danica Rose L. Mendoza', 'level' => 'Grade 12', 'strand' => 'GAS', 'sex' => 'F'],
    ['id' => 'u6', 'name' => 'Miguel Antonio F. Cruz', 'level' => 'Grade 12', 'strand' => 'GAS', 'sex' => 'M'],
    ['id' => 'u7', 'name' => 'Aliyah Rose G. Sampaga', 'level' => 'Grade 8', 'strand' => 'JHS Core', 'sex' => 'F'],
    ['id' => 'u8', 'name' => 'Lorenzo B. Macaraeg', 'level' => 'Grade 11', 'strand' => 'STEM', 'sex' => 'M'],
];

$transferRequests = [
    ['id' => 't1', 'name' => 'Andrei Luis M. Bautista', 'from' => 's1', 'to' => 's2', 'reason' => 'Requesting to be placed with a sibling in the same section', 'submitted' => 'Submitted Jul 28, 2026'],
    ['id' => 't2', 'name' => 'Precious Anne R. Lim', 'from' => 's3', 'to' => 's1', 'reason' => 'Parent requests a shift from ABM to STEM track', 'submitted' => 'Submitted Jul 29, 2026'],
];

// class roster for currently viewed section (Grade 8 — St. Agnes, from real ROSTER.s6)
$rosterMale = [
    ['no' => 1, 'name' => 'Aguilar, Rafael M.', 'sno' => '2026-00444', 'lrn' => '113375028840', 'status' => 'Temporarily Enrolled', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207', 'dot' => '#f59e0b'],
];
$rosterFemale = [
    ['no' => 2, 'name' => 'Santos, Kyla Marie D.', 'sno' => '2026-00412', 'lrn' => '136271090845', 'status' => 'Temporarily Enrolled', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207', 'dot' => '#f59e0b'],
];

$rosterSorts = [
    ['label' => 'DepEd order (M → F)', 'bg' => '#0d4c8f', 'fg' => '#fff', 'border' => '#0d4c8f'],
    ['label' => 'Name', 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
];

// student profile (rec) — representative record: Kyla Marie D. Santos, LRN 136271090845
$recPersonal = [
    ['label' => 'Full Name', 'value' => 'Santos, Kyla Marie D.'],
    ['label' => 'Date of Birth', 'value' => 'Aug 02, 2013'],
    ['label' => 'Sex', 'value' => 'Female'],
    ['label' => 'Nationality', 'value' => 'Filipino'],
    ['label' => 'Religion', 'value' => 'Roman Catholic'],
    ['label' => 'Mother Tongue', 'value' => 'Tagalog'],
];
$recProgram = [
    ['label' => 'Student No.', 'value' => '2026-00412'],
    ['label' => 'LRN', 'value' => '136271090845'],
    ['label' => 'Grade Level', 'value' => 'Grade 8'],
    ['label' => 'Section', 'value' => 'St. Agnes'],
    ['label' => 'Track/Strand', 'value' => 'JHS Core'],
    ['label' => 'Enrollment Type', 'value' => 'Transferee'],
];
$recAddress = [
    ['label' => 'House / Street', 'value' => 'Blk 7 Lot 12, Sampaguita St., Brgy. San Gabriel'],
    ['label' => 'City / Municipality', 'value' => 'General Mariano Alvarez, Cavite'],
    ['label' => 'Province', 'value' => 'Cavite'],
];
$recParents = [
    ['icon' => 'solar:men-bold', 'title' => 'Father', 'tag' => 'Primary Contact', 'tagBg' => '#dcfce7', 'tagFg' => '#15803d', 'fields' => [
        ['label' => 'Full Name', 'value' => 'Danilo D. Santos'],
        ['label' => 'Occupation', 'value' => 'Overseas Seafarer'],
        ['label' => 'Mobile No.', 'value' => '0928 771 0093'],
    ]],
    ['icon' => 'solar:women-bold', 'title' => 'Mother', 'tag' => 'On file', 'tagBg' => '#f1f5f9', 'tagFg' => '#475569', 'fields' => [
        ['label' => 'Full Maiden Name', 'value' => 'Elena Dizon'],
        ['label' => 'Occupation', 'value' => 'Public School Teacher'],
        ['label' => 'Mobile No.', 'value' => '0917 664 2201'],
    ]],
];
$recBackground = [
    ['label' => 'Last School Attended', 'value' => 'St. Jerome Academy'],
    ['label' => 'School Year', 'value' => '2025–2026'],
    ['label' => 'Grade Completed', 'value' => 'Grade 7'],
];
$recChecklist = [
    ['name' => 'PSA Birth Certificate', 'scan' => 'Verified', 'scanBg' => '#dcfce7', 'scanFg' => '#15803d', 'hard' => 'Received', 'hardBg' => '#dcfce7', 'hardFg' => '#15803d', 'date' => 'Jul 12, 2026'],
    ['name' => 'Form 138 / Report Card', 'scan' => 'Verified', 'scanBg' => '#dcfce7', 'scanFg' => '#15803d', 'hard' => 'Pending', 'hardBg' => '#fef3c7', 'hardFg' => '#a16207', 'date' => '—'],
    ['name' => 'Good Moral Certificate', 'scan' => 'Pending', 'scanBg' => '#fef3c7', 'scanFg' => '#a16207', 'hard' => 'Pending', 'hardBg' => '#fef3c7', 'hardFg' => '#a16207', 'date' => '—'],
    ['name' => 'Form 137 / SF10', 'scan' => 'Missing', 'scanBg' => '#fee2e2', 'scanFg' => '#b91c1c', 'hard' => 'Missing', 'hardBg' => '#fee2e2', 'hardFg' => '#b91c1c', 'date' => '—'],
    ['name' => 'ESC / Voucher Certificate', 'scan' => 'Verified', 'scanBg' => '#dcfce7', 'scanFg' => '#15803d', 'hard' => 'Received', 'hardBg' => '#dcfce7', 'hardFg' => '#15803d', 'date' => 'Jul 12, 2026'],
    ['name' => '2x2 ID Photo', 'scan' => 'Verified', 'scanBg' => '#dcfce7', 'scanFg' => '#15803d', 'hard' => 'Received', 'hardBg' => '#dcfce7', 'hardFg' => '#15803d', 'date' => 'Jul 12, 2026'],
];
$recHistory = [
    ['sy' => 'S.Y. 2023–2024', 'level' => 'Grade 5', 'school' => 'St. Jerome Academy', 'avg' => '85.8', 'result' => 'Promoted', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d'],
    ['sy' => 'S.Y. 2024–2025', 'level' => 'Grade 6', 'school' => 'St. Jerome Academy', 'avg' => '87.1', 'result' => 'Promoted', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d'],
    ['sy' => 'S.Y. 2025–2026', 'level' => 'Grade 7', 'school' => 'St. Jerome Academy', 'avg' => '89.4', 'result' => 'Promoted', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d'],
];
$recSfLog = [
    ['color' => '#3b82f6', 'text' => 'SF10 requested from St. Jerome Academy', 'meta' => 'Sent Jul 15, 2026 by Ma. Rosario Cruz'],
    ['color' => '#f29c35', 'text' => 'Affidavit of Undertaking signed by guardian', 'meta' => 'Jul 16, 2026 · deadline Aug 15, 2026'],
    ['color' => '#94a3b8', 'text' => 'Follow-up email sent to releasing registrar', 'meta' => 'Jul 24, 2026'],
];
$recClearance = [
    ['dept' => 'Cashier', 'status' => 'UNCLEARED', 'note' => 'PHP 2,400 balance — 2nd quarter tuition', 'signoff' => 'Flagged by Cashier Office · Jul 22, 2026', 'icon' => 'solar:danger-triangle-bold', 'fg' => '#dc2626', 'border' => '#fecaca', 'bg' => '#fef2f2', 'tagBg' => '#fee2e2'],
    ['dept' => 'Library', 'status' => 'UNCLEARED', 'note' => '1 unreturned book — "Noli Me Tangere"', 'signoff' => 'Flagged by Librarian M. Salas · Jul 21, 2026', 'icon' => 'solar:danger-triangle-bold', 'fg' => '#dc2626', 'border' => '#fecaca', 'bg' => '#fef2f2', 'tagBg' => '#fee2e2'],
    ['dept' => 'Property', 'status' => 'CLEARED', 'note' => 'No assets issued', 'signoff' => 'Cleared by Property Custodian · Jul 14, 2026', 'icon' => 'solar:check-circle-bold', 'fg' => '#16a34a', 'border' => '#bbf7d0', 'bg' => '#f0fdf4', 'tagBg' => '#dcfce7'],
    ['dept' => 'Guidance', 'status' => 'PENDING', 'note' => 'Awaiting records review', 'signoff' => 'Awaiting Guidance Office sign-off', 'icon' => 'solar:hourglass-line-bold', 'fg' => '#d97706', 'border' => '#fde68a', 'bg' => '#fffbeb', 'tagBg' => '#fef3c7'],
];
$recAudit = [
    ['icon' => 'solar:tag-linear', 'tint' => '#dbeafe', 'fg' => '#1d4ed8', 'text' => 'Enrollment status set to Temporarily Enrolled', 'meta' => 'Ma. Rosario Cruz · Jul 20, 2026, 10:14 AM'],
    ['icon' => 'solar:buildings-2-linear', 'tint' => '#ede9fe', 'fg' => '#6d28d9', 'text' => 'Section assigned — Grade 8 — St. Agnes', 'meta' => 'Ma. Rosario Cruz · Jul 18, 2026, 2:36 PM'],
    ['icon' => 'solar:document-text-linear', 'tint' => '#dcfce7', 'fg' => '#15803d', 'text' => 'Document checklist updated (PSA verified)', 'meta' => 'Ma. Rosario Cruz · Jul 12, 2026, 9:02 AM'],
    ['icon' => 'solar:pen-2-bold', 'tint' => '#fef3c7', 'fg' => '#a16207', 'text' => 'Contact number corrected on guardian record', 'meta' => 'Ma. Rosario Cruz · Jul 10, 2026, 4:18 PM'],
    ['icon' => 'solar:add-circle-bold', 'tint' => '#f1f5f9', 'fg' => '#64748b', 'text' => 'Record created from online application', 'meta' => 'System · Jul 08, 2026, 7:41 AM'],
];
$wdBannerFields = [
    ['label' => 'Reason', 'value' => 'Transfer to another school'],
    ['label' => 'Requested by', 'value' => 'Danilo D. Santos (Father)'],
    ['label' => 'Effective Date', 'value' => 'Aug 15, 2026'],
    ['label' => 'Filed', 'value' => 'Jul 30, 2026'],
];
$wdClearanceList = [
    ['label' => 'Library Clearance', 'sub' => 'Borrowed books and periodicals returned', 'statusLabel' => 'PENDING', 'tagBg' => '#fef3c7', 'tagFg' => '#a16207', 'boxBg' => '#fff', 'boxBorder' => '#e2e8f0', 'checkFg' => 'transparent'],
    ['label' => 'Class Adviser / Property', 'sub' => 'LMS access, lab kit, uniform, locker', 'statusLabel' => 'PENDING', 'tagBg' => '#fef3c7', 'tagFg' => '#a16207', 'boxBg' => '#fff', 'boxBorder' => '#e2e8f0', 'checkFg' => 'transparent'],
    ['label' => 'Guidance Exit Clearance', 'sub' => 'Exit interview conducted and logged', 'statusLabel' => 'PENDING', 'tagBg' => '#fef3c7', 'tagFg' => '#a16207', 'boxBg' => '#fff', 'boxBorder' => '#e2e8f0', 'checkFg' => 'transparent'],
    ['label' => 'Finance / Cashier Clearance', 'sub' => 'Tuition balance settled or waived', 'statusLabel' => 'PENDING', 'tagBg' => '#fef3c7', 'tagFg' => '#a16207', 'boxBg' => '#fff', 'boxBorder' => '#e2e8f0', 'checkFg' => 'transparent'],
];
$wdUnlocked = [
    ['doc' => 'Form 138 / SF9', 'note' => 'Released once clearance is complete', 'tag' => 'READY', 'icon' => 'solar:document-text-bold', 'fg' => '#16a34a', 'border' => '#bbf7d0', 'bg' => '#f0fdf4'],
    ['doc' => 'Good Moral Certificate', 'note' => 'Released once clearance is complete', 'tag' => 'READY', 'icon' => 'solar:document-text-bold', 'fg' => '#16a34a', 'border' => '#bbf7d0', 'bg' => '#f0fdf4'],
    ['doc' => 'SF10 / Form 137', 'note' => 'School-to-school only, on receiving school request', 'tag' => 'HOLD', 'icon' => 'solar:lock-keyhole-minimalistic-bold', 'fg' => '#dc2626', 'border' => '#fecaca', 'bg' => '#fef2f2'],
];
$wdModuleEffects = [
    ['module' => 'Class Roster', 'result' => 'Removed from active roster'],
    ['module' => 'Grades / Records', 'result' => 'Locked, read-only'],
    ['module' => 'Billing', 'result' => 'Final statement generated'],
    ['module' => 'Document Requests', 'result' => 'Remains available'],
];

// CLEARANCE (6 departments, real DEPTS/CLEARANCE data)
$deptTally = [
    ['icon' => 'solar:wallet-bold', 'label' => 'Cashier / Finance', 'officer' => 'Arnel P. Batac', 'ratio' => '6 / 8', 'pct' => '75%', 'color' => '#f29c35'],
    ['icon' => 'solar:book-bold', 'label' => 'Library', 'officer' => 'Marilou Salas', 'ratio' => '6 / 8', 'pct' => '75%', 'color' => '#f29c35'],
    ['icon' => 'solar:box-bold', 'label' => 'Property & Facilities', 'officer' => 'Ronnie Duran', 'ratio' => '6 / 8', 'pct' => '75%', 'color' => '#f29c35'],
    ['icon' => 'solar:folder-bold', 'label' => 'Registrar / Records', 'officer' => 'Ma. Rosario Cruz', 'ratio' => '6 / 8', 'pct' => '75%', 'color' => '#f29c35'],
    ['icon' => 'solar:user-heart-bold', 'label' => 'Guidance & Prefect', 'officer' => 'Ms. Cherry Ilagan', 'ratio' => '7 / 8', 'pct' => '88%', 'color' => '#65a30d'],
    ['icon' => 'solar:user-id-bold', 'label' => 'Class Adviser', 'officer' => 'per section', 'ratio' => '7 / 8', 'pct' => '88%', 'color' => '#65a30d'],
];
$deptCols = [
    ['label' => 'Cash.', 'officer' => 'Cashier / Finance'],
    ['label' => 'Lib.', 'officer' => 'Library'],
    ['label' => 'Prop.', 'officer' => 'Property & Facilities'],
    ['label' => 'Reg.', 'officer' => 'Registrar / Records'],
    ['label' => 'Guid.', 'officer' => 'Guidance & Prefect'],
    ['label' => 'Adv.', 'officer' => 'Class Adviser'],
];
$sectionOptions = ['All sections', 'Grade 11 — Aquinas', 'Grade 8 — St. Agnes', 'Grade 10 — St. Dominic', 'Grade 11 — STEM A', 'Grade 11 — STEM B', 'Grade 7 — St. Francis', 'Grade 6 — Sto. Niño', 'Grade 4 — San Lorenzo'];
$clearanceStateFilters = [
    ['label' => 'All', 'bg' => '#0d4c8f', 'fg' => '#fff', 'border' => '#0d4c8f'],
    ['label' => 'Cleared', 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
    ['label' => 'Pending', 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
    ['label' => 'On Hold', 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
];
$clearanceRows = [
    ['name' => 'Precious Anne R. Lim', 'section' => 'Grade 11 — Aquinas', 'marks' => ['●','●','●','●','●','●'], 'pct' => '100%', 'progress' => '6/6', 'barColor' => '#22c55e', 'state' => 'CLEARED', 'stateBg' => '#dcfce7', 'stateFg' => '#15803d'],
    ['name' => 'Kyla Marie D. Santos', 'section' => 'Grade 8 — St. Agnes', 'marks' => ['⚠','⚠','●','○','●','●'], 'pct' => '50%', 'progress' => '3/6', 'barColor' => '#dc2626', 'state' => 'ON HOLD', 'stateBg' => '#fee2e2', 'stateFg' => '#b91c1c'],
    ['name' => 'Ezekiel J. Domingo', 'section' => 'Grade 10 — St. Dominic', 'marks' => ['●','●','●','○','●','●'], 'pct' => '83%', 'progress' => '5/6', 'barColor' => '#f29c35', 'state' => 'PENDING', 'stateBg' => '#fef3c7', 'stateFg' => '#a16207'],
    ['name' => 'Lorenzo B. Macaraeg', 'section' => 'Grade 11 — STEM A', 'marks' => ['●','●','⚠','●','●','○'], 'pct' => '67%', 'progress' => '4/6', 'barColor' => '#dc2626', 'state' => 'ON HOLD', 'stateBg' => '#fee2e2', 'stateFg' => '#b91c1c'],
    ['name' => 'Hannah Mae B. Solis', 'section' => 'Grade 11 — STEM B', 'marks' => ['●','○','⚠','●','●','●'], 'pct' => '67%', 'progress' => '4/6', 'barColor' => '#dc2626', 'state' => 'ON HOLD', 'stateBg' => '#fee2e2', 'stateFg' => '#b91c1c'],
    ['name' => 'Rafael M. Aguilar', 'section' => 'Grade 7 — St. Francis', 'marks' => ['⚠','●','●','●','○','●'], 'pct' => '67%', 'progress' => '4/6', 'barColor' => '#dc2626', 'state' => 'ON HOLD', 'stateBg' => '#fee2e2', 'stateFg' => '#b91c1c'],
    ['name' => 'Miguel Antonio F. Cruz', 'section' => 'Grade 6 — Sto. Niño', 'marks' => ['●','●','●','●','●','●'], 'pct' => '100%', 'progress' => '6/6', 'barColor' => '#22c55e', 'state' => 'CLEARED', 'stateBg' => '#dcfce7', 'stateFg' => '#15803d'],
    ['name' => 'Danica Rose L. Mendoza', 'section' => 'Grade 4 — San Lorenzo', 'marks' => ['●','●','●','●','●','●'], 'pct' => '100%', 'progress' => '6/6', 'barColor' => '#22c55e', 'state' => 'CLEARED', 'stateBg' => '#dcfce7', 'stateFg' => '#15803d'],
];

// DOCUMENT REQUESTS
$reqTabs = ['Learner requests', 'Outbound — we are requesting', 'Inbound — requested from us'];
$lrqLearnerOptions = collect($clearanceRows)->pluck('name')->values()->all();
$lrqBase = [
    ['id' => 'lrq-1', 'learner' => 'Kyla Marie D. Santos', 'sub' => 'Transferring out', 'doc' => 'Certificate of Good Moral Character', 'dateReq' => 'Jul 28, 2026', 'holds' => []],
    ['id' => 'lrq-2', 'learner' => 'Precious Anne R. Lim', 'sub' => 'Scholarship application', 'doc' => 'Certificate of Enrollment', 'dateReq' => 'Jul 29, 2026', 'holds' => []],
    ['id' => 'lrq-3', 'learner' => 'Lorenzo B. Macaraeg', 'sub' => 'End of quarter', 'doc' => 'Official Report Card (SF9)', 'dateReq' => 'Jul 27, 2026', 'holds' => []],
    ['id' => 'lrq-4', 'learner' => 'Hannah Mae B. Solis', 'sub' => 'College application', 'doc' => 'Certificate of Good Moral Character', 'dateReq' => 'Jul 26, 2026', 'holds' => []],
    ['id' => 'lrq-5', 'learner' => 'Rafael M. Aguilar', 'sub' => 'Transferring out', 'doc' => 'SF10 Transfer Slip', 'dateReq' => 'Jul 25, 2026', 'holds' => [['label' => 'Cashier / Finance clearance', 'category' => 'Clearance']]],
    ['id' => 'lrq-6', 'learner' => 'Miguel Antonio F. Cruz', 'sub' => 'Scholarship application', 'doc' => 'Certificate of Enrollment', 'dateReq' => 'Jul 24, 2026', 'holds' => []],
    ['id' => 'lrq-7', 'learner' => 'Ezekiel J. Domingo', 'sub' => 'College application', 'doc' => 'Certificate of Good Moral Character', 'dateReq' => 'Jul 23, 2026', 'holds' => []],
];
$schoolDirectory = [
    ['name' => 'St. Jerome Academy', 'email' => 'registrar@stjerome.edu.ph', 'address' => '123 Aguinaldo Hwy, Dasmariñas, Cavite'],
    ['name' => 'Cavite National High', 'email' => 'cavitenhs.records@deped.gov.ph', 'address' => 'Cavite City, Cavite'],
    ['name' => 'Imus Institute', 'email' => 'records@imusinstitute.edu.ph', 'address' => 'Imus, Cavite'],
    ['name' => 'Molino National HS', 'email' => 'molinonhs@deped.gov.ph', 'address' => 'Molino, Bacoor, Cavite'],
];
$outboundDocOptions = ['Form 137 / SF10', 'Good Moral Certificate', 'ESC / Voucher documents', 'PSA Birth Certificate'];
$outboundBase = [
    ['id' => 'ob-1', 'learner' => 'Kyla Marie D. Santos', 'level' => 'Grade 8', 'school' => 'St. Jerome Academy', 'contact' => 'registrar@stjerome.edu.ph', 'doc' => 'Form 137 / SF10', 'nextFollow' => 'Aug 05', 'nextFollowFg' => '#64748b', 'requested' => 'Jul 15, 2026', 'days' => '13 days ago', 'follows' => 2, 'state' => 'Overdue', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207', 'received' => false],
    ['id' => 'ob-2', 'learner' => 'Ezekiel J. Domingo', 'level' => 'Grade 10', 'school' => 'Cavite National High', 'contact' => '(046) 471-2288', 'doc' => 'Form 137 / SF10', 'nextFollow' => 'Aug 03', 'nextFollowFg' => '#64748b', 'requested' => 'Jul 20, 2026', 'days' => '8 days ago', 'follows' => 1, 'state' => 'Awaiting', 'chipBg' => '#dbeafe', 'chipFg' => '#1d4ed8', 'received' => false],
    ['id' => 'ob-3', 'learner' => 'Sofia Isabel T. Reyes', 'level' => 'Grade 12', 'school' => 'Imus Institute', 'contact' => 'records@imusinstitute.edu.ph', 'doc' => 'Good Moral Certificate', 'nextFollow' => 'Overdue by 1 day', 'nextFollowFg' => '#dc2626', 'requested' => 'Jul 22, 2026', 'days' => '6 days ago', 'follows' => 0, 'state' => 'Awaiting', 'chipBg' => '#dbeafe', 'chipFg' => '#1d4ed8', 'received' => false],
    ['id' => 'ob-4', 'learner' => 'Rafael M. Aguilar', 'level' => 'Grade 7', 'school' => 'Molino National HS', 'contact' => 'molinonhs@deped.gov.ph', 'doc' => 'Form 137 / SF10', 'nextFollow' => 'Aug 07', 'nextFollowFg' => '#64748b', 'requested' => 'Jul 10, 2026', 'days' => '18 days ago', 'follows' => 3, 'state' => 'Escalated', 'chipBg' => '#fee2e2', 'chipFg' => '#b91c1c', 'received' => false],
    ['id' => 'ob-5', 'learner' => 'Jasmine Kaye O. Bermudez', 'level' => 'Grade 11', 'school' => 'MMSC Junior High', 'contact' => 'internal', 'doc' => 'Form 137 / SF10', 'nextFollow' => 'Received', 'nextFollowFg' => '#16a34a', 'requested' => 'Jul 18, 2026', 'days' => '10 days ago', 'follows' => 1, 'state' => 'Received', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'received' => true, 'receivedFile' => 'SF10_Bermudez_MMSCJHS.pdf'],
];
$inboundBase = [
    ['learner' => 'Marc Gabriel L. Uy', 'doc' => 'Form 137 / SF10', 'school' => 'Dasmariñas East Integrated HS', 'received' => 'Jul 24, 2026', 'blocked' => false],
    ['learner' => 'Trisha Anne V. Robles', 'doc' => 'Form 137 + Good Moral', 'school' => 'St. Augustine School', 'received' => 'Jul 25, 2026', 'blocked' => false],
    ['learner' => 'Kyla Marie D. Santos', 'doc' => 'Form 137 / SF10', 'school' => 'Bacoor National HS', 'received' => 'Jul 26, 2026', 'blocked' => true, 'holdItems' => [['label' => 'Unpaid 2nd Quarter Tuition', 'amount' => '₱1,800'], ['label' => 'Miscellaneous Fee Balance', 'amount' => '₱600'], ['label' => '1 unreturned library book — Noli Me Tangere', 'amount' => '']]],
    ['learner' => 'Kim Alexandra P. Yu', 'doc' => 'Certification of Enrollment', 'school' => 'Cavite State University', 'received' => 'Jul 27, 2026', 'blocked' => false],
];

// SETTINGS
$setTabs = ['School Year & Periods', 'Requirements', 'Notifications', 'My Profile'];
$periods = [
    ['name' => 'Reservation Period', 'window' => 'Jan 15 – Mar 31, 2027', 'state' => 'CLOSED', 'bg' => '#f1f5f9', 'fg' => '#64748b', 'note' => 'Runs during Q3/Q4 while classes continue. Gated on payment only.'],
    ['name' => 'Early Registration', 'window' => 'Apr 01 – Apr 30, 2027', 'state' => 'SCHEDULED', 'bg' => '#dbeafe', 'fg' => '#1d4ed8', 'note' => 'Discounted assessment for continuing learners.'],
    ['name' => 'Regular Enrollment', 'window' => 'May 04 – Jun 12, 2027', 'state' => 'OPEN', 'bg' => '#dcfce7', 'fg' => '#15803d', 'note' => 'Main window for new, transferee, and returning applicants.'],
    ['name' => 'Late Enrollment', 'window' => 'Jun 15 – Jun 30, 2027', 'state' => 'SCHEDULED', 'bg' => '#dbeafe', 'fg' => '#1d4ed8', 'note' => 'Surcharge applies; requires registrar approval per learner.'],
];
$requirements = [
    ['doc' => 'PSA Birth Certificate', 'who' => 'All applicants', 'tag' => 'REQUIRED', 'tagBg' => '#fee2e2', 'tagFg' => '#b91c1c'],
    ['doc' => 'Form 138 / SF9 (Report Card)', 'who' => 'Grade 1 and above', 'tag' => 'REQUIRED', 'tagBg' => '#fee2e2', 'tagFg' => '#b91c1c'],
    ['doc' => 'Form 137 / SF10', 'who' => 'Transferees only', 'tag' => 'REQUIRED', 'tagBg' => '#fee2e2', 'tagFg' => '#b91c1c'],
    ['doc' => 'Good Moral Certificate', 'who' => 'Grade 7 and above', 'tag' => 'REQUIRED', 'tagBg' => '#fee2e2', 'tagFg' => '#b91c1c'],
    ['doc' => '2x2 ID Photo', 'who' => 'All applicants', 'tag' => 'REQUIRED', 'tagBg' => '#fee2e2', 'tagFg' => '#b91c1c'],
    ['doc' => 'ESC / Voucher Certificate', 'who' => 'Voucher applicants', 'tag' => 'OPTIONAL', 'tagBg' => '#f1f5f9', 'tagFg' => '#64748b'],
    ['doc' => 'Medical / Immunization Record', 'who' => 'Kinder to Grade 3', 'tag' => 'OPTIONAL', 'tagBg' => '#f1f5f9', 'tagFg' => '#64748b'],
];
$notifSettings = [
    ['label' => 'Email parent on document flag', 'note' => 'Sends the generated resubmission notice.', 'state' => 'On', 'stateFg' => '#16a34a', 'trackBg' => '#0d4c8f', 'knobLeft' => '19px'],
    ['label' => 'Affidavit deadline reminders', 'note' => 'Auto-sends 7 days and 1 day before the deadline.', 'state' => 'On', 'stateFg' => '#16a34a', 'trackBg' => '#0d4c8f', 'knobLeft' => '19px'],
    ['label' => 'Daily digest to the registrar', 'note' => 'Queue counts and aged applications, 7:00 AM.', 'state' => 'Off', 'stateFg' => '#94a3b8', 'trackBg' => '#e2e8f0', 'knobLeft' => '3px'],
    ['label' => 'Notify adviser on section assignment', 'note' => 'Fires when a learner is placed in their advisory.', 'state' => 'On', 'stateFg' => '#16a34a', 'trackBg' => '#0d4c8f', 'knobLeft' => '19px'],
    ['label' => 'Confirmation reminders for next SY', 'note' => 'Weekly during the enrollment window.', 'state' => 'Off', 'stateFg' => '#94a3b8', 'trackBg' => '#e2e8f0', 'knobLeft' => '3px'],
];
$account = ['name' => 'Ma. Rosario Cruz', 'email' => 'rosario.cruz@mmsc.edu.ph', 'role' => 'Registrar'];
$accountFields = [
    ['label' => 'Full name', 'value' => 'Ma. Rosario Cruz'],
    ['label' => 'Email', 'value' => 'rosario.cruz@mmsc.edu.ph'],
    ['label' => 'Mobile number', 'value' => '0917 234 5566'],
    ['label' => 'Role', 'value' => 'Registrar — full portal access'],
];
// YEAR-END & ROLLOVER
$gates = [
    ['gate' => 'Promotion', 'icon' => 'solar:medal-ribbons-star-bold', 'tint' => '#eff6ff', 'fg' => '#1d4ed8', 'pct' => '75%', 'ratio' => '349 / 468', 'q' => 'Did the student pass academically?', 'owner' => 'Class Adviser → Registrar', 'out' => 'Promoted / Conditional / Retained'],
    ['gate' => 'Clearance', 'icon' => 'solar:clipboard-check-bold', 'tint' => '#f0fdf4', 'fg' => '#16a34a', 'pct' => '88%', 'ratio' => '412 / 468', 'q' => 'Does the student still owe the school anything?', 'owner' => '8 departments → Registrar', 'out' => 'Cleared / On Hold'],
    ['gate' => 'Enrollment', 'icon' => 'solar:wallet-bold', 'tint' => '#fffbeb', 'fg' => '#d97706', 'pct' => '49%', 'ratio' => '231 / 468', 'q' => 'Is the family returning, and have they paid?', 'owner' => 'Parent → Cashier', 'out' => 'Confirmed / Unconfirmed'],
];
$eosyTabs = ['Close-Out', 'Promotion', 'Rollover', 'Remedial', 'Confirmation'];
$eosySections = [
    ['name' => 'Grade 6 — Sto. Niño', 'adviser' => 'Ms. Karen Villanueva', 'size' => '38 learners', 'subj' => '100%', 'subjPct' => '100%', 'subjColor' => '#22c55e', 'dept' => '100%', 'deptPct' => '100%', 'deptColor' => '#22c55e', 'promo' => 'Submitted', 'promoBg' => '#dcfce7', 'promoFg' => '#15803d', 'state' => 'APPROVED', 'stateBg' => '#dcfce7', 'stateFg' => '#15803d', 'btnLabel' => 'Approved', 'btnBg' => '#f8fafc', 'btnFg' => '#94a3b8', 'btnBorder' => '#e2e8f0'],
    ['name' => 'Grade 10 — St. Dominic', 'adviser' => 'Mr. Paolo Diaz', 'size' => '41 learners', 'subj' => '100%', 'subjPct' => '100%', 'subjColor' => '#22c55e', 'dept' => '92%', 'deptPct' => '92%', 'deptColor' => '#f29c35', 'promo' => 'Submitted', 'promoBg' => '#dcfce7', 'promoFg' => '#15803d', 'state' => 'READY', 'stateBg' => '#dbeafe', 'stateFg' => '#1d4ed8', 'btnLabel' => 'Approve section', 'btnBg' => '#0d4c8f', 'btnFg' => '#fff', 'btnBorder' => '#0d4c8f'],
    ['name' => 'Grade 11 — Aquinas', 'adviser' => 'Mrs. Liza Fernandez', 'size' => '35 learners', 'subj' => '100%', 'subjPct' => '100%', 'subjColor' => '#22c55e', 'dept' => '100%', 'deptPct' => '100%', 'deptColor' => '#22c55e', 'promo' => 'Submitted', 'promoBg' => '#dcfce7', 'promoFg' => '#15803d', 'state' => 'READY', 'stateBg' => '#dbeafe', 'stateFg' => '#1d4ed8', 'btnLabel' => 'Approve section', 'btnBg' => '#0d4c8f', 'btnFg' => '#fff', 'btnBorder' => '#0d4c8f'],
    ['name' => 'Grade 11 — STEM A', 'adviser' => 'Mr. Joel Ramirez', 'size' => '40 learners', 'subj' => '88%', 'subjPct' => '88%', 'subjColor' => '#f29c35', 'dept' => '75%', 'deptPct' => '75%', 'deptColor' => '#ef4444', 'promo' => 'Not submitted', 'promoBg' => '#f1f5f9', 'promoFg' => '#94a3b8', 'state' => 'BLOCKED', 'stateBg' => '#fee2e2', 'stateFg' => '#b91c1c', 'btnLabel' => 'Awaiting sign-off', 'btnBg' => '#f8fafc', 'btnFg' => '#cbd5e1', 'btnBorder' => '#e2e8f0'],
    ['name' => 'Grade 12 — Loyola', 'adviser' => 'Mr. Paolo Diaz', 'size' => '34 learners', 'subj' => '100%', 'subjPct' => '100%', 'subjColor' => '#22c55e', 'dept' => '97%', 'deptPct' => '97%', 'deptColor' => '#f29c35', 'promo' => 'Submitted', 'promoBg' => '#dcfce7', 'promoFg' => '#15803d', 'state' => 'APPROVED', 'stateBg' => '#dcfce7', 'stateFg' => '#15803d', 'btnLabel' => 'Approved', 'btnBg' => '#f8fafc', 'btnFg' => '#94a3b8', 'btnBorder' => '#e2e8f0'],
    ['name' => 'Grade 8 — St. Agnes', 'adviser' => 'Ms. Grace Tolentino', 'size' => '44 learners', 'subj' => '71%', 'subjPct' => '71%', 'subjColor' => '#ef4444', 'dept' => '61%', 'deptPct' => '61%', 'deptColor' => '#ef4444', 'promo' => 'Not submitted', 'promoBg' => '#f1f5f9', 'promoFg' => '#94a3b8', 'state' => 'BLOCKED', 'stateBg' => '#fee2e2', 'stateFg' => '#b91c1c', 'btnLabel' => 'Awaiting sign-off', 'btnBg' => '#f8fafc', 'btnFg' => '#cbd5e1', 'btnBorder' => '#e2e8f0'],
];
$blockers = [
    ['name' => 'Kyla Marie D. Santos', 'section' => 'Grade 8 — St. Agnes', 'office' => 'Library', 'detail' => '1 unreturned book — "Noli Me Tangere"', 'icon' => 'solar:close-circle-bold', 'fg' => '#dc2626', 'bg' => '#fef2f2', 'border' => '#fecaca', 'remindLabel' => 'Send reminder', 'remindIcon' => 'solar:letter-bold', 'remindFg' => '#475569'],
    ['name' => 'Rafael M. Aguilar', 'section' => 'Grade 7 — St. Francis', 'office' => 'Cashier', 'detail' => 'PHP 2,400 balance — 2nd quarter tuition', 'icon' => 'solar:close-circle-bold', 'fg' => '#dc2626', 'bg' => '#fef2f2', 'border' => '#fecaca', 'remindLabel' => 'Send reminder', 'remindIcon' => 'solar:letter-bold', 'remindFg' => '#475569'],
    ['name' => 'Ezekiel J. Domingo', 'section' => 'Grade 10 — St. Dominic', 'office' => 'Guidance', 'detail' => 'Awaiting records review sign-off', 'icon' => 'solar:clock-circle-bold', 'fg' => '#d97706', 'bg' => '#fffbeb', 'border' => '#fde68a', 'remindLabel' => 'Send reminder', 'remindIcon' => 'solar:letter-bold', 'remindFg' => '#475569'],
    ['name' => 'Lorenzo B. Macaraeg', 'section' => 'Grade 11 — STEM A', 'office' => 'Filipino (Subject)', 'detail' => 'Subject clearance not submitted', 'icon' => 'solar:clock-circle-bold', 'fg' => '#d97706', 'bg' => '#fffbeb', 'border' => '#fde68a', 'remindLabel' => 'Send reminder', 'remindIcon' => 'solar:letter-bold', 'remindFg' => '#475569'],
    ['name' => 'Hannah Mae B. Solis', 'section' => 'Grade 11 — STEM A', 'office' => 'Property', 'detail' => 'Science lab apron not returned', 'icon' => 'solar:clock-circle-bold', 'fg' => '#d97706', 'bg' => '#fffbeb', 'border' => '#fde68a', 'remindLabel' => 'Send reminder', 'remindIcon' => 'solar:letter-bold', 'remindFg' => '#475569'],
];
$approvalQueue = [
    ['name' => 'Grade 10 — St. Dominic', 'adviser' => 'Mr. Paolo Diaz', 'submitted' => 'Adviser submitted Jun 01, 2027', 'note' => 'All subject teachers signed off', 'noteFg' => '#15803d', 'btnBg' => '#0d4c8f', 'btnFg' => '#fff', 'btnBorder' => '#0d4c8f'],
    ['name' => 'Grade 11 — Aquinas', 'adviser' => 'Mrs. Liza Fernandez', 'submitted' => 'Adviser submitted Jun 01, 2027', 'note' => 'All subject teachers signed off', 'noteFg' => '#15803d', 'btnBg' => '#0d4c8f', 'btnFg' => '#fff', 'btnBorder' => '#0d4c8f'],
];
$strategyOptions = [
    ['label' => 'Keep existing sections (Recommended)', 'sub' => 'Same classmates move up together — only the grade level, school year, and adviser change.', 'selected' => true],
    ['label' => 'Recreate sections and re-section students', 'sub' => 'Students land in unassigned rosters; you assign each one to a new section manually.', 'selected' => false],
    ['label' => 'Auto-balance students into new sections', 'sub' => 'System redistributes students evenly across sections sized for next year’s enrollment.', 'selected' => false],
];
$sectionMapping = [
    ['from' => 'Grade 6 — Sto. Niño', 'to' => 'Grade 7 — Sto. Niño', 'n' => 38],
    ['from' => 'Grade 10 — St. Dominic', 'to' => 'Grade 11 — St. Dominic', 'n' => 41],
    ['from' => 'Grade 11 — Aquinas', 'to' => 'Grade 12 — Aquinas', 'n' => 35],
    ['from' => 'Grade 11 — STEM A', 'to' => 'Grade 12 — STEM A', 'n' => 40],
    ['from' => 'Grade 8 — St. Agnes', 'to' => 'Grade 9 — St. Agnes', 'n' => 44],
];
$rolloverRows = [
    ['group' => true, 'label' => 'Promoted Learners', 'count' => 390],
    ['from' => 'Kinder – Grade 5', 'to' => 'Moves to Next Grade Level', 'status' => 'Pending Re-enrollment', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'n' => 168],
    ['from' => 'Grade 6 (Elementary)', 'to' => 'Moves to Grade 7 (JHS)', 'status' => 'Elementary Completer', 'chipBg' => '#dbeafe', 'chipFg' => '#1d4ed8', 'n' => 38],
    ['from' => 'Grades 7–9 (JHS)', 'to' => 'Moves to Next Grade Level', 'status' => 'Pending Re-enrollment', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'n' => 112],
    ['from' => 'Grade 10 (JHS)', 'to' => 'Moves to Grade 11 (SHS)', 'status' => 'Select Strand Required', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207', 'n' => 39],
    ['from' => 'Grade 11 (SHS)', 'to' => 'Moves to Grade 12 (SHS)', 'status' => 'Pending Re-enrollment', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'n' => 33],
    ['group' => true, 'label' => 'Completers & Graduates', 'count' => 34],
    ['from' => 'Grade 12 (SHS)', 'to' => 'Profile Archived', 'status' => 'SHS Graduate / Alumni', 'chipBg' => '#ede9fe', 'chipFg' => '#6d28d9', 'n' => 34],
    ['group' => true, 'label' => 'Holds & Repeaters', 'count' => 21],
    ['from' => 'Retained', 'to' => 'Repeats Current Grade Level', 'status' => 'Repeating Student', 'chipBg' => '#fee2e2', 'chipFg' => '#b91c1c', 'n' => 6],
    ['from' => 'Conditional', 'to' => 'Hold — Awaits Summer Remedial', 'status' => 'Remedial Pending', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207', 'n' => 9],
    ['from' => 'Transferred Out', 'to' => 'Profile Archived', 'status' => 'Transferred Out', 'chipBg' => '#f1f5f9', 'chipFg' => '#64748b', 'n' => 4],
    ['from' => 'Leave of Absence', 'to' => 'Kept Inactive', 'status' => 'On Leave', 'chipBg' => '#f1f5f9', 'chipFg' => '#64748b', 'n' => 2],
];
$remedialRows = [
    ['name' => 'Lorenzo B. Macaraeg', 'section' => 'Grade 11 — STEM A', 'subjects' => 'General Mathematics', 'due' => 'Jun 05, 2027', 'label' => 'Awaiting Result', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207'],
    ['name' => 'Cyrus D. Panganiban', 'section' => 'Grade 11 — STEM B', 'subjects' => 'Earth Science, Statistics', 'due' => 'Jun 05, 2027', 'label' => 'Awaiting Result', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207'],
    ['name' => 'Ezekiel J. Domingo', 'section' => 'Grade 10 — St. Dominic', 'subjects' => 'Filipino', 'due' => 'Jun 12, 2027', 'label' => 'Passed', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d'],
    ['name' => 'Julius R. Navarro', 'section' => 'Grade 11 — Aquinas', 'subjects' => 'Business Math, Applied Econ', 'due' => 'Jun 12, 2027', 'label' => 'Failed', 'chipBg' => '#fee2e2', 'chipFg' => '#b91c1c'],
    ['name' => 'Aliyah Rose G. Sampaga', 'section' => 'Grade 8 — St. Agnes', 'subjects' => 'Science', 'due' => 'Jun 19, 2027', 'label' => 'Awaiting Result', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207'],
];
$tracker = [
    ['level' => 'Kinder – Grade 6', 'enrolled' => 88, 'confirmed' => 96, 'reserved' => 121, 'unconf' => 47, 'enrolledPct' => '52%', 'confirmedPct' => '5%', 'unconfPct' => '28%'],
    ['level' => 'Grade 7 – Grade 10', 'enrolled' => 69, 'confirmed' => 74, 'reserved' => 98, 'unconf' => 43, 'enrolledPct' => '49%', 'confirmedPct' => '4%', 'unconfPct' => '30%'],
    ['level' => 'Grade 11', 'enrolled' => 27, 'confirmed' => 33, 'reserved' => 41, 'unconf' => 12, 'enrolledPct' => '51%', 'confirmedPct' => '11%', 'unconfPct' => '23%'],
    ['level' => 'Grade 12', 'enrolled' => 24, 'confirmed' => 28, 'reserved' => 36, 'unconf' => 10, 'enrolledPct' => '52%', 'confirmedPct' => '9%', 'unconfPct' => '22%'],
];
$followup = [
    ['name' => 'Marc Gabriel L. Uy', 'level' => 'Grade 12 — STEM', 'attempts' => '3 attempts · SMS, call, email', 'last' => 'Jun 02, 2027', 'outcome' => 'No contact', 'chipBg' => '#fee2e2', 'chipFg' => '#b91c1c'],
    ['name' => 'Trisha Anne V. Robles', 'level' => 'Grade 12 — STEM', 'attempts' => '1 attempt · call', 'last' => 'Jun 04, 2027', 'outcome' => 'Transferred Out', 'chipBg' => '#f1f5f9', 'chipFg' => '#64748b'],
    ['name' => 'Kim Alexandra P. Yu', 'level' => 'Grade 12 — ABM', 'attempts' => '2 attempts · SMS, call', 'last' => 'Jun 05, 2027', 'outcome' => 'Reactivating (late)', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d'],
    ['name' => 'Bea Nicolette F. Cortez', 'level' => 'Grade 12 — HUMSS', 'attempts' => '1 attempt · email', 'last' => 'Jun 06, 2027', 'outcome' => 'Awaiting reply', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207'],
];
$reviewRows = [
    ['name' => 'Precious Anne R. Lim', 'gpa' => '94.1', 'outcome' => 'Promoted', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d'],
    ['name' => 'Lorenzo B. Macaraeg', 'gpa' => '85.0', 'outcome' => 'Promoted', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d'],
];
$reminderRecipients = [
    ['name' => 'Kyla Marie D. Santos', 'section' => 'Grade 8 — St. Agnes', 'guardian' => 'Danilo D. Santos', 'contactLine' => '0928 771 0093', 'missing' => 'Form 137 / SF10', 'noteSuffix' => ''],
    ['name' => 'Ezekiel J. Domingo', 'section' => 'Grade 10 — St. Dominic', 'guardian' => 'Rowena J. Domingo', 'contactLine' => '0917 402 5581', 'missing' => 'Form 137 / SF10', 'noteSuffix' => ''],
    ['name' => 'Sofia Isabel T. Reyes', 'section' => 'Grade 12 — Loyola', 'guardian' => 'Angelo T. Reyes', 'contactLine' => '0919 664 2287', 'missing' => 'Good Moral Cert.', 'noteSuffix' => ''],
    ['name' => 'Rafael M. Aguilar', 'section' => 'Grade 7 — St. Francis', 'guardian' => 'Marissa M. Aguilar', 'contactLine' => '0908 213 4470', 'missing' => 'PSA Birth Cert.', 'noteSuffix' => ''],
];

// STUDENT RECORDS
$students = [
    ['sno' => '2022-00418', 'lrn' => '107338291044', 'name' => 'Precious Anne R. Lim', 'type' => 'Continuing', 'section' => 'Grade 11 — Aquinas', 'status' => 'Officially Enrolled', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'sf10' => 'Available', 'sfColor' => '#16a34a', 'sfIcon' => 'solar:check-circle-linear'],
    ['sno' => '2026-00412', 'lrn' => '136271090845', 'name' => 'Kyla Marie D. Santos', 'type' => 'Transferee', 'section' => 'Grade 8 — St. Agnes', 'status' => 'Temporarily Enrolled', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207', 'sf10' => 'Locked', 'sfColor' => '#dc2626', 'sfIcon' => 'solar:lock-keyhole-minimalistic-linear'],
    ['sno' => '2019-00233', 'lrn' => '119402877163', 'name' => 'Nathaniel P. Ocampo', 'type' => 'Returning after gap', 'section' => 'Grade 9 — St. Clare', 'status' => 'Balik-Aral', 'chipBg' => '#ede9fe', 'chipFg' => '#6d28d9', 'sf10' => 'Available', 'sfColor' => '#16a34a', 'sfIcon' => 'solar:check-circle-linear'],
    ['sno' => '2026-00423', 'lrn' => '128776301992', 'name' => 'Sofia Isabel T. Reyes', 'type' => 'Transferee', 'section' => 'Grade 12 — Loyola', 'status' => 'Transferred In', 'chipBg' => '#dbeafe', 'chipFg' => '#1d4ed8', 'sf10' => 'Requested', 'sfColor' => '#a16207', 'sfIcon' => 'solar:clock-circle-linear'],
    ['sno' => '2021-00107', 'lrn' => '141002773518', 'name' => 'Miguel Antonio F. Cruz', 'type' => 'Continuing', 'section' => 'Grade 6 — Sto. Niño', 'status' => 'Officially Enrolled', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'sf10' => 'Available', 'sfColor' => '#16a34a', 'sfIcon' => 'solar:check-circle-linear'],
    ['sno' => '2023-00061', 'lrn' => '152883910077', 'name' => 'Danica Rose L. Mendoza', 'type' => 'Continuing', 'section' => 'Grade 4 — San Lorenzo', 'status' => 'Officially Enrolled', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'sf10' => 'Available', 'sfColor' => '#16a34a', 'sfIcon' => 'solar:check-circle-linear'],
    ['sno' => '2026-00431', 'lrn' => '163774028851', 'name' => 'Ezekiel J. Domingo', 'type' => 'Transferee', 'section' => 'Grade 10 — St. Dominic', 'status' => 'Temporarily Enrolled', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207', 'sf10' => 'Locked', 'sfColor' => '#dc2626', 'sfIcon' => 'solar:lock-keyhole-minimalistic-linear'],
];
$recordsSectionOptions = ['All sections', 'Grade 11 — Aquinas', 'Grade 8 — St. Agnes', 'Grade 9 — St. Clare', 'Grade 12 — Loyola', 'Grade 6 — Sto. Niño', 'Grade 4 — San Lorenzo', 'Grade 10 — St. Dominic'];

$wdReasons = ['Transfer to another school', 'Family relocation', 'Financial difficulty', 'Medical reason', 'Other'];

$impSteps = ['Template', 'Upload', 'Preview & validate', 'Commit'];
$impScenarios = [
    ['key' => 'new', 'title' => 'New intake / feeder school', 'sub' => 'Fresh applicants or a partner school’s graduating class entering Grade 7.', 'note' => 'Lands as Temporarily Enrolled — documents pending, payment unsettled.', 'noteFg' => '#a16207'],
    ['key' => 'legacy', 'title' => 'Legacy migration', 'sub' => 'Currently enrolled learners moved over from old software or spreadsheets.', 'note' => 'Reads the clearance columns — verified and paid learners carry over as-is.', 'noteFg' => '#15803d'],
];
$impColumnsNew = [
    ['name' => 'LRN', 'rule' => '12 numeric digits, unique'],
    ['name' => 'Last Name', 'rule' => 'Required'],
    ['name' => 'First Name', 'rule' => 'Required'],
    ['name' => 'Middle Name', 'rule' => 'Optional'],
    ['name' => 'Suffix', 'rule' => 'Optional — Jr., III'],
    ['name' => 'Gender', 'rule' => 'M or F'],
    ['name' => 'Birth Date', 'rule' => 'YYYY-MM-DD'],
    ['name' => 'Grade Level', 'rule' => 'Required — Grade 7 to Grade 12'],
    ['name' => 'Track / Strand', 'rule' => 'Required for Senior High'],
    ['name' => 'Guardian Name', 'rule' => 'Required'],
    ['name' => 'Guardian Contact No', 'rule' => 'Required — 11 digits'],
    ['name' => 'Guardian Email', 'rule' => 'Valid email format'],
];
$impColumnsLegacy = [
    ['name' => 'Docs Complete?', 'rule' => 'YES / NO — YES auto-marks the checklist Verified'],
    ['name' => 'Payment Status', 'rule' => 'FULLY PAID / PARTIAL / UNPAID'],
    ['name' => 'Previous Balance', 'rule' => 'Number — carry-over debt, 0 if none'],
];
$impBatchRows = [
    ['n' => '1', 'lrn' => '141002337761', 'name' => 'Aguinaldo, Mateo R.', 'level' => 'Grade 7', 'tag' => 'Valid', 'tagBg' => '#dcfce7', 'tagFg' => '#15803d', 'tagIcon' => 'solar:check-circle-bold', 'reason' => 'Ready to import', 'docState' => 'Checklist pending paper', 'payState' => 'SOA generated · awaiting payment'],
    ['n' => '2', 'lrn' => '141002337762', 'name' => 'Bernardo, Chloe M.', 'level' => 'Grade 7', 'tag' => 'Valid', 'tagBg' => '#dcfce7', 'tagFg' => '#15803d', 'tagIcon' => 'solar:check-circle-bold', 'reason' => 'Ready to import', 'docState' => 'Checklist pending paper', 'payState' => 'SOA generated · awaiting payment'],
    ['n' => '3', 'lrn' => '123456', 'name' => 'Santos, Kyla Marie D.', 'level' => 'Grade 8', 'tag' => 'Invalid', 'tagBg' => '#fee2e2', 'tagFg' => '#b91c1c', 'tagIcon' => 'solar:close-circle-bold', 'reason' => 'LRN must be exactly 12 digits', 'docState' => '—', 'payState' => '—'],
    ['n' => '4', 'lrn' => '141002337763', 'name' => 'Castillo, Jerome P.', 'level' => 'Grade 7', 'tag' => 'Valid', 'tagBg' => '#dcfce7', 'tagFg' => '#15803d', 'tagIcon' => 'solar:check-circle-bold', 'reason' => 'Ready to import', 'docState' => 'Checklist pending paper', 'payState' => 'SOA generated · awaiting payment'],
    ['n' => '5', 'lrn' => '107338291044', 'name' => 'Lim, Precious Anne R.', 'level' => 'Grade 11', 'tag' => 'Duplicate LRN', 'tagBg' => '#ffedd5', 'tagFg' => '#c2410c', 'tagIcon' => 'solar:copy-bold', 'reason' => 'LRN already exists in the registry', 'docState' => '—', 'payState' => '—'],
    ['n' => '6', 'lrn' => '141002337764', 'name' => 'Dela Cruz, Ysabel T.', 'level' => 'Grade 7', 'tag' => 'Valid', 'tagBg' => '#dcfce7', 'tagFg' => '#15803d', 'tagIcon' => 'solar:check-circle-bold', 'reason' => 'Ready to import', 'docState' => 'Checklist pending paper', 'payState' => 'SOA generated · awaiting payment'],
    ['n' => '7', 'lrn' => '141002337765', 'name' => '(blank)', 'level' => 'Grade 8', 'tag' => 'Invalid', 'tagBg' => '#fee2e2', 'tagFg' => '#b91c1c', 'tagIcon' => 'solar:close-circle-bold', 'reason' => 'First name and last name are blank', 'docState' => '—', 'payState' => '—'],
    ['n' => '8', 'lrn' => '141002337766', 'name' => 'Espino, Rafael L.', 'level' => 'Grade 9', 'tag' => 'Valid', 'tagBg' => '#dcfce7', 'tagFg' => '#15803d', 'tagIcon' => 'solar:check-circle-bold', 'reason' => 'Ready to import', 'docState' => 'Checklist pending paper', 'payState' => 'SOA generated · awaiting payment'],
    ['n' => '9', 'lrn' => '141002337767', 'name' => 'Fajardo, Nicole A.', 'level' => '—', 'tag' => 'Invalid', 'tagBg' => '#fee2e2', 'tagFg' => '#b91c1c', 'tagIcon' => 'solar:close-circle-bold', 'reason' => 'Grade level is required', 'docState' => '—', 'payState' => '—'],
    ['n' => '10', 'lrn' => '141002337768', 'name' => 'Gutierrez, Paolo S.', 'level' => 'Grade 10', 'tag' => 'Valid', 'tagBg' => '#dcfce7', 'tagFg' => '#15803d', 'tagIcon' => 'solar:check-circle-bold', 'reason' => 'Ready to import', 'docState' => 'Checklist pending paper', 'payState' => 'SOA generated · awaiting payment'],
    ['n' => '11', 'lrn' => '141002337769', 'name' => 'Hernandez, Bea C.', 'level' => 'Grade 7', 'tag' => 'Warning', 'tagBg' => '#fef3c7', 'tagFg' => '#a16207', 'tagIcon' => 'solar:danger-triangle-bold', 'reason' => 'Guardian email is malformed — record imports without it', 'docState' => 'Checklist pending paper', 'payState' => 'SOA generated · awaiting payment'],
    ['n' => '12', 'lrn' => '141002337770', 'name' => 'Ilagan, Marco V.', 'level' => 'Grade 7', 'tag' => 'Valid', 'tagBg' => '#dcfce7', 'tagFg' => '#15803d', 'tagIcon' => 'solar:check-circle-bold', 'reason' => 'Ready to import', 'docState' => 'Checklist pending paper', 'payState' => 'SOA generated · awaiting payment'],
];
$impSummary = [
    ['label' => 'Ready to Import', 'value' => '8', 'sub' => 'valid rows, incl. 1 warning', 'bg' => '#f0fdf4', 'border' => '#bbf7d0', 'fg' => '#15803d'],
    ['label' => 'Duplicate LRN', 'value' => '1', 'sub' => 'already in the registry', 'bg' => '#fff7ed', 'border' => '#fed7aa', 'fg' => '#c2410c'],
    ['label' => 'Invalid — Needs Fix', 'value' => '3', 'sub' => 'blocked until corrected', 'bg' => '#fef2f2', 'border' => '#fecaca', 'fg' => '#b91c1c'],
    ['label' => 'Total Rows', 'value' => '12', 'sub' => 'in this batch', 'bg' => '#f8fafc', 'border' => '#e2e8f0', 'fg' => '#334155'],
];
$impModulesNew = [
    ['title' => 'Documents module', 'icon' => 'solar:folder-with-files-bold', 'tag' => 'PENDING SUBMISSION', 'tagBg' => '#fef3c7', 'tagFg' => '#a16207', 'lines' => [
        'Blank checklist created per grade level — PSA, SF9, Good Moral, 2x2.',
        'No scans required; the Registrar clicks Verify from Original at the window.',
        'SF10 stays a school-to-school transmittal and is never collected from the learner.',
    ]],
    ['title' => 'Cashier / Finance module', 'icon' => 'solar:wallet-money-bold', 'tag' => 'AWAITING PAYMENT', 'tagBg' => '#fef3c7', 'tagFg' => '#a16207', 'lines' => [
        'Statement of Account generated from grade level and strand.',
        'Learner appears instantly in the Cashier search directory.',
        'Status flips to Paid once the Cashier logs the O.R. number or voucher.',
    ]],
];
$wdChargeAmount = 'PHP 12,480';
$wdChargeBand = 'Within 2nd week of classes';
$wdChargePct = '20% of annual tuition';
$wdChargeBasis = 'Art. XIII Sec. 66, Manual of Regulations for Private Schools · classes opened Aug 03, 2026';

// ENROLLMENT STATUS
$temporary = [
    ['name' => 'Kyla Marie D. Santos', 'section' => 'Grade 8 — St. Agnes', 'fromSchool' => 'St. Jerome Academy', 'missing' => 'Form 137 / SF10', 'due' => 'Aug 15, 2026', 'dueColor' => '#dc2626', 'done' => false],
    ['name' => 'Ezekiel J. Domingo', 'section' => 'Grade 10 — St. Dominic', 'fromSchool' => 'Cavite National High', 'missing' => 'Form 137 / SF10', 'due' => 'Sep 01, 2026', 'dueColor' => '#a16207', 'done' => false],
    ['name' => 'Sofia Isabel T. Reyes', 'section' => 'Grade 12 — Loyola', 'fromSchool' => 'Imus Institute', 'missing' => 'Good Moral Cert.', 'due' => 'Aug 30, 2026', 'dueColor' => '#a16207', 'done' => false],
    ['name' => 'Rafael M. Aguilar', 'section' => 'Grade 7 — St. Francis', 'fromSchool' => 'Molino National HS', 'missing' => 'PSA Birth Cert.', 'due' => 'Aug 08, 2026', 'dueColor' => '#dc2626', 'done' => false],
    ['name' => 'Jasmine Kaye O. Bermudez', 'section' => 'Grade 11 — Aquinas', 'fromSchool' => 'MMSC Junior High', 'missing' => 'Form 137 / SF10', 'due' => 'Received Jul 26', 'dueColor' => '#16a34a', 'done' => true],
];

// ANNOUNCEMENTS
$annCats = [
    ['label' => 'Enrollment', 'dot' => '#0d4c8f'],
    ['label' => 'Deadline', 'dot' => '#dc2626'],
    ['label' => 'School Event', 'dot' => '#16a34a'],
    ['label' => 'Holiday', 'dot' => '#a855f7'],
    ['label' => 'General', 'dot' => '#64748b'],
];
$annChannels = [
    ['key' => 'web', 'label' => 'School website', 'sub' => 'Public announcements section', 'icon' => 'solar:global-linear'],
    ['key' => 'parent', 'label' => 'Parent and student portal', 'sub' => 'Signed-in guardians and learners', 'icon' => 'solar:users-group-rounded-linear'],
    ['key' => 'staff', 'label' => 'Staff bulletin', 'sub' => 'Teachers and office personnel', 'icon' => 'solar:case-round-linear'],
];
$annFilters = ['All', 'Published', 'Scheduled', 'Draft'];
$annRows = [
    ['title' => 'Enrollment for S.Y. 2027–2028 opens April 1', 'body' => 'Reservation slips may be filed at the Registrar’s Office starting January 15. Continuing learners keep their slots until March 31.', 'cat' => 'Enrollment', 'catBg' => '#dbeafe', 'catFg' => '#1d4ed8', 'stateKey' => 'Published', 'state' => 'PUBLISHED', 'stateBg' => '#dcfce7', 'stateFg' => '#15803d', 'when' => 'Posted Jul 20, 2026', 'channels' => 'Website · Parent portal', 'pinned' => true, 'live' => true, 'actLabel' => 'Unpublish', 'actFg' => '#dc2626', 'actBorder' => '#fecaca'],
    ['title' => 'Deadline: PEAC voucher list submission', 'body' => 'Grade 10 completers intending to apply for the SHS voucher must submit their forms on or before July 30, 2026.', 'cat' => 'Deadline', 'catBg' => '#fee2e2', 'catFg' => '#b91c1c', 'stateKey' => 'Published', 'state' => 'PUBLISHED', 'stateBg' => '#dcfce7', 'stateFg' => '#15803d', 'when' => 'Posted Jul 18, 2026', 'channels' => 'Website · Parent portal', 'pinned' => false, 'live' => true, 'actLabel' => 'Unpublish', 'actFg' => '#dc2626', 'actBorder' => '#fecaca'],
    ['title' => 'Family Day and Recognition Rites', 'body' => 'Recognition rites for all levels will be held at the school grounds. One guardian per learner may attend.', 'cat' => 'School Event', 'catBg' => '#dcfce7', 'catFg' => '#15803d', 'stateKey' => 'Scheduled', 'state' => 'SCHEDULED', 'stateBg' => '#fef3c7', 'stateFg' => '#a16207', 'when' => 'Goes live Aug 05, 2026', 'channels' => 'Website', 'pinned' => false, 'live' => false, 'actLabel' => 'Publish now', 'actFg' => '#0d4c8f', 'actBorder' => '#bfdbfe'],
    ['title' => 'Reminder on incomplete records', 'body' => 'Temporarily enrolled learners must submit the pending permanent record before the end of the first quarter.', 'cat' => 'General', 'catBg' => '#f1f5f9', 'catFg' => '#475569', 'stateKey' => 'Draft', 'state' => 'DRAFT', 'stateBg' => '#f1f5f9', 'stateFg' => '#475569', 'when' => 'Not yet posted', 'channels' => 'Parent portal', 'pinned' => false, 'live' => false, 'actLabel' => 'Publish now', 'actFg' => '#0d4c8f', 'actBorder' => '#bfdbfe'],
];
$calMonths = [
    ['label' => 'July 2026', 'count' => '3 entries', 'items' => [
        ['title' => 'Hard copy verification — walk-in day', 'color' => '#3b82f6', 'day' => 'Jul 28', 'type' => 'Enrollment'],
        ['title' => 'PEAC voucher list submission', 'color' => '#ef4444', 'day' => 'Jul 30', 'type' => 'Deadline'],
        ['title' => 'General Assembly & Orientation', 'color' => '#22c55e', 'day' => 'Jul 31', 'type' => 'School Event'],
    ]],
    ['label' => 'August 2026', 'count' => '4 entries', 'items' => [
        ['title' => 'Affidavit deadline — R. Aguilar (PSA)', 'color' => '#ef4444', 'day' => 'Aug 8', 'type' => 'Deadline'],
        ['title' => 'Affidavit deadline — K. Santos (SF10)', 'color' => '#ef4444', 'day' => 'Aug 15', 'type' => 'Deadline'],
        ['title' => 'First day of classes', 'color' => '#22c55e', 'day' => 'Aug 17', 'type' => 'School Event'],
        ['title' => 'Ninoy Aquino Day — no classes', 'color' => '#a855f7', 'day' => 'Aug 21', 'type' => 'Holiday'],
    ]],
];
$calEvents = collect($calMonths)->flatMap(fn ($m, $mi) => collect($m['items'])->map(fn ($e, $ei) => [
    'id' => 'ce-' . $mi . '-' . $ei, 'month' => $m['label'], 'title' => $e['title'], 'type' => $e['type'], 'color' => $e['color'], 'day' => $e['day'],
]))->values();
@endphp

<x-layout title="Registrar Portal — myMMSC" body-class="font-poppins">
    <x-slot:head>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
        <script src="https://code.iconify.design/iconify-icon/2.1.0/iconify-icon.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    </x-slot:head>

    <div
        x-data="{
            collapsed: false, mobileSidebarOpen: false, sidebarHover: false, sidebarHoverTimer: null,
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
            userMenuOpen: false,
            searchQuery: '',

            // dashboard registrar calendar
            dashCalMonth: 6, dashCalYear: 2026, dashSelDay: 28,
            get dashCalLabel() { return new Date(this.dashCalYear, this.dashCalMonth, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' }); },
            dashCalPrev() { this.dashCalMonth--; if (this.dashCalMonth < 0) { this.dashCalMonth = 11; this.dashCalYear--; } this.dashSelDay = 1; },
            dashCalNext() { this.dashCalMonth++; if (this.dashCalMonth > 11) { this.dashCalMonth = 0; this.dashCalYear++; } this.dashSelDay = 1; },
            get dashCalEventsForMonth() { return (this.calEvents || []).filter(e => e.month === this.dashCalLabel); },
            get dashCalDaysInMonth() { return new Date(this.dashCalYear, this.dashCalMonth + 1, 0).getDate(); },
            get dashCalFirstWeekday() { return new Date(this.dashCalYear, this.dashCalMonth, 1).getDay(); },
            dashDayEvents(d) { return this.dashCalEventsForMonth.filter(e => parseInt((e.day.match(/\d+/) || [])[0]) === d); },
            get dashSelDayEvents() { return this.dashDayEvents(this.dashSelDay); },
            get dashSelDayLabel() { return this.dashCalLabel.split(' ')[0] + ' ' + this.dashSelDay + ', ' + this.dashCalYear; },

            // ============ ADMISSION REVIEW ============
            // Backed by the real admission pipeline. Every mutation posts to a
            // registrar endpoint and swaps in the row the server sends back, so
            // the panel can never drift from what was actually recorded.
            apps: {{ Illuminate\Support\Js::from($applicants) }},
            queueFilters: {{ Illuminate\Support\Js::from($reviewFilters) }},
            reviewQuery: '',
            reviewGrade: 'All grade levels',
            reviewFilterIdx: 0,
            selectedId: null,
            busy: false,
            expandDetail: false,
            cheatsOpen: false,
            appFormOpen: false,

            get selected() { return this.apps.find(a => a.id === this.selectedId) || null; },
            get activeFilter() { return this.queueFilters[this.reviewFilterIdx] || this.queueFilters[0]; },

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
            walkInOpen: false,
            wiStep: 1,
            openWalkIn() { this.walkInOpen = true; this.wiStep = 1; },
            closeWalkIn() { this.walkInOpen = false; },

            // ---- modals ----
            previewDoc: null,
            openPreview(doc, affidavit = false) { this.previewDoc = { doc, affidavit }; },
            closePreview() { this.previewDoc = null; },
            flagModal: null, flagReason: '', flagMessage: '',
            tfApproveModal: null, tfDeadline: '', tfRequiresAffidavit: false, tfRemarks: '',
            tfDeclineModal: null, tfDeclineReason: '',
            affidavitModal: null, affidavitReason: '',
            onsiteModal: false, onsiteAt: '', onsiteRemarks: '',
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

            // ---- to follow ----
            openTfApprove(doc) {
                this.tfApproveModal = doc;
                this.tfDeadline = doc.to_follow_deadline_input || '';
                // Only pre-ticked where MMSC configured it — an affidavit is
                // never demanded for every deferral by default.
                this.tfRequiresAffidavit = !!doc.affidavit_default;
                this.tfRemarks = '';
            },
            async submitTfApprove() {
                if (!this.tfDeadline) return;
                const done = await this.act('to-follow/approve', {
                    doc_key: this.tfApproveModal.key,
                    deadline: this.tfDeadline,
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
                this.onsiteAt = this.selected?.onsite_schedule_input || '';
                this.onsiteRemarks = '';
            },
            async submitOnsite() {
                if (!this.onsiteAt) return;
                const done = await this.act('approve-onsite', { scheduled_at: this.onsiteAt, remarks: this.onsiteRemarks });
                if (done) this.onsiteModal = false;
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
            rosterSort: 'DepEd order (M → F)',
            onAutoSection() { this.secPicked = []; },

            secLocked: false,
            secTab: 'sections',
            secTabSetting: 'sections',
            unassignedSearch: '',
            dragStudentId: null,
            dragOverSectionId: null,
            secFinalizeIssues: null,
            sectionsData: {{ Illuminate\Support\Js::from($sections) }},
            unassignedData: {{ Illuminate\Support\Js::from($unassignedStudents) }},
            transferRequests: {{ Illuminate\Support\Js::from($transferRequests) }},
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
                    stat4Value: this.secLocked ? this.transferRequests.length : totalCap,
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
                const toMove = this.unassignedData.filter(u => ids.includes(u.id) && this.studentMatchesSection(u, sec));
                const room = sec.cap - sec.roster.length;
                const moving = toMove.slice(0, room);
                moving.forEach(u => sec.roster.push(u.sex));
                this.unassignedData = this.unassignedData.filter(u => !moving.some(m => m.id === u.id));
                this.secPicked = this.secPicked.filter(id => !moving.some(m => m.id === id));
                if (moving.length) this.flash(moving.length + ' student(s) assigned to ' + sec.name);
            },
            onAssignPicked(sec) {
                if (this.secLocked) return;
                const eligible = this.secPicked.filter(id => { const u = this.unassignedData.find(x => x.id === id); return u && this.studentMatchesSection(u, sec); });
                if (!eligible.length) return;
                this.assignStudentsToSection(eligible, sec.id);
            },
            onAddLateEnrollee() {
                if (!this.secLocked) return;
                const name = window.prompt('Late enrollee\'s full name (payment must already be verified):');
                if (!name || !name.trim()) return;
                const list = this.sectionsData.map((s, i) => (i + 1) + '. ' + s.name + ' (' + s.roster.length + '/' + s.cap + ')').join('\n');
                const pick = window.prompt('Assign to which section? Enter the number:\n' + list);
                const idx = parseInt(pick) - 1;
                const sec = this.sectionsData[idx];
                if (!sec) return;
                if (sec.roster.length >= sec.cap) { window.alert(sec.name + ' is at full capacity (' + sec.cap + '). Raise its capacity limit, or create a supplemental section.'); return; }
                sec.roster.push('M');
                this.flash(name.trim() + ' assigned to ' + sec.name + ' as a late enrollee');
            },
            onFinalizeSectioning() {
                if (this.secLocked) return;
                const issues = this.sectionsData.map(sec => {
                    const min = Math.ceil(sec.cap * 0.5);
                    const count = sec.roster.length;
                    return { id: sec.id, name: sec.name, cap: sec.cap, min, count };
                }).filter(x => x.count < x.min || x.count > x.cap)
                    .map(x => ({ ...x, type: x.count < x.min ? 'UNDER_MIN' : 'OVER_MAX' }));
                if (issues.length) { this.secFinalizeIssues = issues; return; }
                if (window.confirm('Finalize sectioning? Teachers, students and parents will be notified, and further moves will require a Section Transfer request.')) {
                    this.secLocked = true; this.secTab = 'sections';
                }
            },
            closeFinalizeModal() { this.secFinalizeIssues = null; },
            secFinalizeIssueDetail(iss) {
                return iss.type === 'UNDER_MIN'
                    ? (iss.count + ' / ' + iss.cap + ' students (need ' + (iss.min - iss.count) + ' more, min ' + iss.min + ')')
                    : (iss.count + ' / ' + iss.cap + ' students (' + (iss.count - iss.cap) + ' over maximum)');
            },
            onDissolveMerge(id) {
                this.secFinalizeIssues = (this.secFinalizeIssues || []).filter(x => x.id !== id);
                this.flash('Section dissolved — its students moved to Unassigned');
            },
            onAutoBalance() {
                const groups = {};
                this.sectionsData.forEach(sec => { const k = sec.level + '|' + sec.strand; (groups[k] = groups[k] || []).push(sec); });
                Object.values(groups).forEach(group => {
                    if (group.length < 2) return;
                    const all = group.flatMap(s => s.roster);
                    const per = Math.floor(all.length / group.length);
                    let extra = all.length - per * group.length;
                    let cursor = 0;
                    group.forEach(sec => {
                        const take = per + (extra > 0 ? 1 : 0);
                        if (extra > 0) extra--;
                        sec.roster = all.slice(cursor, cursor + take);
                        cursor += take;
                    });
                });
                this.secFinalizeIssues = null;
                this.flash('Auto-Balance applied across matching sections');
            },
            onUnlockSectioning() { this.secLocked = false; },
            transferSectionName(id) { const s = this.sectionsData.find(x => x.id === id); return s ? s.name : id; },
            approveTransfer(id) {
                const req = this.transferRequests.find(r => r.id === id);
                this.transferRequests = this.transferRequests.filter(r => r.id !== id);
                if (req) this.flash(req.name + ' moved to ' + this.transferSectionName(req.to));
            },
            rejectTransfer(id) {
                const req = this.transferRequests.find(r => r.id === id);
                this.transferRequests = this.transferRequests.filter(r => r.id !== id);
                if (req) this.flash('Transfer request declined for ' + req.name);
            },

            // student profile drawer (shared across tabs)
            recOpen: false,
            recTab: 1,
            wdState: 'none', // none | active | final

            // clearance
            clearanceQuery: '',
            clearanceSection: 'All sections',
            clearanceStateFilter: 'All',

            // document requests
            reqTab: 0,
            reqQFilter: 'All',
            docMatrixPinned: false,
            docMatrixHover: false,
            get docMatrixOpen() { return this.docMatrixPinned || this.docMatrixHover; },
            toggleDocMatrix() { this.docMatrixPinned = !this.docMatrixPinned; },
            reminderConfirmOpen: false,
            reqModalOpen: false,
            reqModalReq: true,
            toast: '',
            toastTimer: null,
            flash(msg) { this.toast = msg; clearTimeout(this.toastTimer); this.toastTimer = setTimeout(() => { this.toast = ''; }, 2600); },

            lrqBase: {{ Illuminate\Support\Js::from($lrqBase) }},
            lrqOverrides: {},
            lrqProcessed: {},
            lrqReleases: {},
            lrqHoldsOpen: null,
            lrqOverrideOpen: null,
            lrqOverrideReason: '',
            lrqNotifyOpen: null,
            lrqNotifyMessage: '',
            lrqReleaseOpen: null,
            lrqReleaseTo: 'Student',
            lrqLearnerOptions: {{ Illuminate\Support\Js::from($lrqLearnerOptions) }},
            get lrqCounts() {
                const rows = this.lrqBase.map(r => ({ ...r, cleared: r.holds.length === 0 || !!this.lrqOverrides[r.id], processed: !!this.lrqProcessed[r.id] }));
                return {
                    All: rows.filter(x => !x.processed).length,
                    Ready: rows.filter(x => !x.processed && x.cleared).length,
                    OnHold: rows.filter(x => !x.processed && !x.cleared).length,
                    Issued: rows.filter(x => x.processed).length,
                };
            },
            get lrqFilters() {
                const c = this.lrqCounts;
                return [
                    { key: 'All', label: 'All Requests', count: c.All },
                    { key: 'Ready', label: 'Ready to Process', count: c.Ready },
                    { key: 'OnHold', label: 'On Hold / Flagged', count: c.OnHold },
                    { key: 'Issued', label: 'Issued', count: c.Issued },
                ];
            },
            get lrqRows() {
                const filt = this.reqQFilter;
                return this.lrqBase.map(r => {
                    const overridden = !!this.lrqOverrides[r.id];
                    const processed = !!this.lrqProcessed[r.id];
                    const cleared = r.holds.length === 0 || overridden;
                    return { ...r, overridden, processed, cleared };
                }).filter(x => {
                    if (filt === 'Issued') return x.processed;
                    if (x.processed) return false;
                    return filt === 'All' || (filt === 'Ready' ? x.cleared : !x.cleared);
                });
            },
            lrqStatus(r) {
                if (r.processed) {
                    const rel = this.lrqReleases[r.id] || {};
                    return { dot: '#94a3b8', fg: '#64748b', label: 'Issued', sub: 'Released to ' + (rel.to || 'student').toLowerCase() + ' · ' + (rel.at || '') };
                }
                if (r.cleared) {
                    return { dot: '#16a34a', fg: '#15803d', label: 'All Cleared', sub: r.overridden ? 'Cleared by override' : (r.holds.length === 0 ? 'No clearance required for this document' : 'All required clearances signed off') };
                }
                return { dot: '#dc2626', fg: '#b91c1c', label: r.holds.length + (r.holds.length === 1 ? ' Pending Hold' : ' Pending Holds'), sub: 'Missing ' + r.holds[0].label + (r.holds.length > 1 ? ' +' + (r.holds.length - 1) + ' more' : '') };
            },
            lrqFind(id) { return this.lrqBase.find(r => r.id === id); },
            openLrqHolds(id) { this.lrqHoldsOpen = id; },
            openLrqOverrideFromHolds() { this.lrqOverrideOpen = this.lrqHoldsOpen; this.lrqHoldsOpen = null; this.lrqOverrideReason = ''; },
            openLrqOverride(id) { this.lrqOverrideOpen = id; this.lrqOverrideReason = ''; },
            openLrqNotify(id) {
                this.lrqNotifyOpen = id;
                const r = this.lrqFind(id);
                this.lrqNotifyMessage = r ? ('Hi, this is the Registrar\'s Office. Your requested ' + r.doc + ' for ' + r.learner + ' is being processed. We will notify you once it is ready for release.') : '';
            },
            openLrqRelease(id) { this.lrqReleaseOpen = id; this.lrqReleaseTo = 'Student'; },
            confirmLrqOverride() {
                const id = this.lrqOverrideOpen; const reason = (this.lrqOverrideReason || '').trim();
                if (!id || !reason) return;
                this.lrqOverrides[id] = { by: 'R. Cruz (Registrar)', reason, at: 'Jul 30, 2026' };
                this.lrqOverrideOpen = null; this.lrqOverrideReason = '';
                this.flash('Override logged — authorized by R. Cruz (Registrar)');
            },
            confirmLrqNotify() {
                const r = this.lrqFind(this.lrqNotifyOpen);
                this.lrqNotifyOpen = null;
                if (r) this.flash('SMS sent to parent/guardian of ' + r.learner);
            },
            confirmLrqRelease() {
                const id = this.lrqReleaseOpen; const r = this.lrqFind(id);
                if (!id) return;
                this.lrqProcessed[id] = true;
                this.lrqReleases[id] = { to: this.lrqReleaseTo, by: 'R. Cruz (Registrar)', at: 'Jul 30, 2026' };
                this.lrqReleaseOpen = null;
                this.flash('✅ ' + (r ? r.doc : 'Document') + ' released successfully');
            },

            outboundBase: {{ Illuminate\Support\Js::from($outboundBase) }},
            outboundExtra: [],
            receivedOutbound: {},
            receivedFiles: {},
            schoolDirectory: {{ Illuminate\Support\Js::from($schoolDirectory) }},
            outboundDocOptions: {{ Illuminate\Support\Js::from($outboundDocOptions) }},
            get allOutbound() { return this.outboundBase.concat(this.outboundExtra); },
            get outboundRows() {
                return this.allOutbound.map(o => {
                    const received = !!o.received || !!this.receivedOutbound[o.id];
                    const file = this.receivedFiles[o.id] || (o.receivedFile ? { name: o.receivedFile } : null);
                    return {
                        ...o, received,
                        chipBg: received ? '#dcfce7' : o.chipBg, chipFg: received ? '#15803d' : o.chipFg,
                        state: received ? 'Received' : o.state,
                        nextFollow: received ? 'closed' : o.nextFollow,
                        attachedLabel: file ? file.name : 'View attached document',
                    };
                });
            },

            newOutboundOpen: false,
            noLearner: '', noSchool: '', noContact: '', noReason: 'Transfer in', noVia: 'Email', noNote: '',
            noDocs: {}, noOpts: { letter: true, cert: false, gmail: true }, noAutofilled: false,
            openNewOutbound() {
                this.newOutboundOpen = true;
                this.noLearner = this.lrqLearnerOptions[0] || '';
                this.noSchool = ''; this.noContact = ''; this.noReason = 'Transfer in'; this.noVia = 'Email'; this.noNote = '';
                this.noDocs = { 'Form 137 / SF10': true }; this.noOpts = { letter: true, cert: false, gmail: true }; this.noAutofilled = false;
            },
            get noRecipientLabel() {
                return this.noVia === 'Email' ? 'Recipient email' : this.noVia === 'Courier / LBC' ? 'School address' : this.noVia === 'Hand-carry' ? 'Receiving office' : 'Receiving school';
            },
            get noRecipientPlaceholder() {
                return this.noVia === 'Email' ? 'registrar@school.edu.ph' : this.noVia === 'Courier / LBC' ? 'Street, barangay, city, province' : this.noVia === 'Hand-carry' ? 'e.g. Office of the Registrar' : 'e.g. St. Jerome Academy';
            },
            onNoSchoolInput() {
                const hit = this.schoolDirectory.find(x => x.name.toLowerCase() === this.noSchool.toLowerCase());
                if (hit) { this.noContact = this.noVia === 'Courier / LBC' ? hit.address : (this.noVia === 'Email' ? hit.email : hit.name); this.noAutofilled = true; }
                else this.noAutofilled = false;
            },
            toggleNoDoc(label) { this.noDocs[label] = !this.noDocs[label]; },
            toggleNoOpt(key) { this.noOpts[key] = !this.noOpts[key]; },
            get noSubmitLabel() {
                if (this.noVia === 'Email') return 'Generate letter & draft email';
                if (this.noVia === 'DepEd LIS (manual tracking)') return 'Generate letter & record LIS transaction';
                return 'Generate letter';
            },
            get noValid() { return !!((this.noSchool || '').trim() && (this.noContact || '').trim() && Object.values(this.noDocs).some(Boolean)); },
            createNewOutbound() {
                if (!this.noValid) return;
                const docs = Object.keys(this.noDocs).filter(k => this.noDocs[k]);
                const id = 'ob-new-' + Date.now();
                const entry = { id, learner: this.noLearner, level: 'Enrolled', school: this.noSchool.trim(), contact: this.noContact.trim(), doc: docs.join(' + '), requested: 'Jul 30, 2026', days: '0 days ago', follows: 0, state: 'Draft', chipBg: '#dbeafe', chipFg: '#1d4ed8', nextFollow: 'Aug 06, 2026', nextFollowFg: '#64748b' };
                this.outboundExtra.push(entry);
                this.newOutboundOpen = false;
                this.flash('Request created for ' + entry.learner + ' — letter drafted');
                if (this.noOpts.gmail) this.openEmailDrawer(id);
            },

            emailDrawerOf: null,
            emailBody: '',
            copyJustDone: false,
            followupNote: '',
            followupLog: {},
            defaultRequestLetter(id) {
                const o = this.allOutbound.find(x => x.id === id);
                if (!o) return '';
                return 'Dear Registrar of ' + o.school + ',\n\nWe would like to formally request the ' + o.doc + ' of ' + o.learner + ' (' + o.level + '), currently enrolled at My Messiah School of Cavite.\n\nPlease let us know if you require any additional information to process this request.\n\nThank you,\nOffice of the Registrar\nMy Messiah School of Cavite';
            },
            openEmailDrawer(id) { this.emailDrawerOf = id; this.emailBody = this.defaultRequestLetter(id); this.copyJustDone = false; },
            closeEmailDrawer() { this.emailDrawerOf = null; this.emailBody = ''; this.copyJustDone = false; },
            get emailData() {
                const o = this.allOutbound.find(x => x.id === this.emailDrawerOf);
                if (!o) return {};
                return { learner: o.learner, school: o.school, contact: o.contact, doc: o.doc, days: o.days, subject: 'Records Request — ' + o.doc + ' for ' + o.learner };
            },
            get gmailHref() {
                const o = this.allOutbound.find(x => x.id === this.emailDrawerOf);
                if (!o) return '#';
                const subject = encodeURIComponent('Records Request — ' + o.doc + ' for ' + o.learner);
                const body = encodeURIComponent(this.emailBody || this.defaultRequestLetter(o.id));
                const to = /@/.test(o.contact) ? encodeURIComponent(o.contact) : '';
                return 'https://mail.google.com/mail/?view=cm&fs=1&to=' + to + '&su=' + subject + '&body=' + body;
            },
            copyEmail() {
                const text = this.emailBody || this.defaultRequestLetter(this.emailDrawerOf);
                if (navigator.clipboard) navigator.clipboard.writeText(text).catch(() => {});
                this.copyJustDone = true;
                clearTimeout(this._copyT);
                this._copyT = setTimeout(() => { this.copyJustDone = false; }, 1800);
            },
            get emailTimeline() {
                const o = this.allOutbound.find(x => x.id === this.emailDrawerOf);
                if (!o) return [];
                const base = [{ label: 'Request sent to ' + o.school, date: o.requested, dot: '#0d4c8f' }];
                for (let i = 0; i < (o.follows || 0); i++) base.push({ label: 'Follow-up sent', date: o.requested, dot: '#94a3b8' });
                (this.followupLog[o.learner] || []).forEach(l => base.push({ label: l.note, date: l.date, dot: '#0d4c8f' }));
                if (o.received || this.receivedOutbound[o.id]) base.push({ label: 'Documents received', date: 'Today', dot: '#16a34a' });
                return base;
            },
            logFollowup() {
                const note = (this.followupNote || '').trim();
                const o = this.allOutbound.find(x => x.id === this.emailDrawerOf);
                if (!note || !o) return;
                if (!this.followupLog[o.learner]) this.followupLog[o.learner] = [];
                this.followupLog[o.learner].push({ note, date: 'Today' });
                this.followupNote = '';
            },

            confirmReceiveOf: null,
            recvFile: null,
            recvDragOver: false,
            openConfirmReceive(id) { this.confirmReceiveOf = id; this.recvFile = null; this.recvDragOver = false; },
            closeConfirmReceive() { this.confirmReceiveOf = null; this.recvFile = null; this.recvDragOver = false; },
            onRecvDrop(e) { e.preventDefault(); this.recvDragOver = false; const f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]; if (f) this.recvFile = { name: f.name }; },
            onRecvFile(e) { const f = e.target.files && e.target.files[0]; if (f) this.recvFile = { name: f.name }; },
            clearRecvFile(e) { e.preventDefault(); e.stopPropagation(); this.recvFile = null; },
            get confirmReceiveRow() { return this.allOutbound.find(x => x.id === this.confirmReceiveOf) || {}; },
            doConfirmReceive() {
                const id = this.confirmReceiveOf;
                if (!id) return;
                const o = this.allOutbound.find(x => x.id === id);
                this.receivedOutbound[id] = true;
                this.receivedFiles[id] = this.recvFile || { name: 'Received document.pdf' };
                this.confirmReceiveOf = null; this.recvFile = null;
                if (o) this.flash('Marked ' + o.doc + ' as received for ' + o.learner);
            },

            inboundBase: {{ Illuminate\Support\Js::from($inboundBase) }},
            inboundExtra: [],
            inboundReleased: {},
            inboundFilter: 'active',
            get allInbound() { return this.inboundBase.concat(this.inboundExtra); },
            get inboundRows() {
                const filter = this.inboundFilter;
                return this.allInbound.map(i => {
                    const key = i.learner + '|' + i.doc;
                    const rel = this.inboundReleased[key];
                    return {
                        ...i, key, released: !!rel, releaseInfo: rel || null,
                        state: rel ? 'RELEASED' : (i.blocked ? 'BLOCKED' : 'CLEAR TO RELEASE'),
                        chipBg: rel ? '#e0e7ff' : (i.blocked ? '#fee2e2' : '#dcfce7'),
                        chipFg: rel ? '#4338ca' : (i.blocked ? '#b91c1c' : '#15803d'),
                        why: rel ? ('Dispatched ' + rel.date + ' via ' + rel.method) : (i.blocked ? ('Hold — ' + (i.holdItems && i.holdItems[0] ? i.holdItems[0].label : 'clearance not settled')) : 'No outstanding hold — clear to release'),
                        whyFg: rel ? '#4338ca' : (i.blocked ? '#b91c1c' : '#64748b'),
                        releasedNote: rel ? ('Released to ' + rel.releasedTo + (rel.proof ? ' · proof attached' : '')) : '',
                        btnLabel: rel ? 'Released' : (i.blocked ? 'Blocked by clearance' : 'Log Release'),
                        btnBg: rel ? '#f8fafc' : (i.blocked ? '#fff' : '#0d4c8f'),
                        btnFg: rel ? '#94a3b8' : (i.blocked ? '#b91c1c' : '#fff'),
                        btnBorder: rel ? '#e2e8f0' : (i.blocked ? '#fecaca' : '#0d4c8f'),
                    };
                }).filter(i => filter === 'released' ? i.released : !i.released);
            },
            get inboundFilters() {
                const rel = this.inboundReleased;
                const flags = this.allInbound.map(i => !!rel[i.learner + '|' + i.doc]);
                const releasedN = flags.filter(Boolean).length;
                return [
                    { key: 'active', label: 'Active Requests', count: flags.length - releasedN },
                    { key: 'released', label: 'Released / History', count: releasedN },
                ];
            },
            get inboundEmpty() { return this.inboundRows.length === 0; },
            onInboundAction(row) {
                if (row.released) return;
                if (row.blocked) this.clearHoldOpen = row.learner;
                else this.openSf10Release(row.key);
            },

            clearHoldOpen: null,
            get clearHoldInfo() {
                const rec = this.allInbound.find(i => i.learner === this.clearHoldOpen);
                return { learner: this.clearHoldOpen, items: (rec && rec.holdItems) || [] };
            },

            logInboundOpen: false,
            liLearner: '', liSchool: '', liDocs: {}, liDate: '', liFile: null,
            liDocOptions: ['SF10 / Form 137', 'Good Moral Certificate', 'Diploma Copy'],
            openLogInbound() {
                this.logInboundOpen = true; this.liLearner = ''; this.liSchool = '';
                this.liDocs = { 'SF10 / Form 137': true }; this.liDate = new Date().toISOString().slice(0, 10); this.liFile = null;
            },
            toggleLiDoc(label) { this.liDocs[label] = !this.liDocs[label]; },
            onLiDrop(e) { e.preventDefault(); const f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]; if (f) this.liFile = { name: f.name }; },
            onLiFile(e) { const f = e.target.files && e.target.files[0]; if (f) this.liFile = { name: f.name }; },
            get liValid() { return !!((this.liLearner || '').trim() && (this.liSchool || '').trim() && Object.values(this.liDocs).some(Boolean)); },
            createLogInbound() {
                if (!this.liValid) return;
                const docs = Object.keys(this.liDocs).filter(k => this.liDocs[k]);
                this.inboundExtra.push({ learner: this.liLearner.trim(), school: this.liSchool.trim(), doc: docs.join(' + '), received: this.liDate || new Date().toISOString().slice(0, 10), blocked: false });
                this.logInboundOpen = false;
                this.flash('Inbound request logged for ' + this.liLearner.trim());
            },

            sf10ReleaseOpen: null,
            srMethod: '', srReleasedTo: '', srDate: '', srFile: null,
            openSf10Release(key) { this.sf10ReleaseOpen = key; this.srMethod = ''; this.srReleasedTo = ''; this.srDate = new Date().toISOString().slice(0, 10); this.srFile = null; },
            closeSf10Release() { this.sf10ReleaseOpen = null; },
            onSrDrop(e) { e.preventDefault(); const f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]; if (f) this.srFile = { name: f.name }; },
            onSrFile(e) { const f = e.target.files && e.target.files[0]; if (f) this.srFile = { name: f.name }; },
            get srValid() { return !!((this.srMethod || '').trim() && (this.srReleasedTo || '').trim()); },
            confirmSf10Release() {
                const key = this.sf10ReleaseOpen;
                if (!key || !this.srValid) return;
                this.inboundReleased[key] = { method: this.srMethod.trim(), releasedTo: this.srReleasedTo.trim(), date: this.srDate, proof: this.srFile };
                this.sf10ReleaseOpen = null;
                this.flash('SF10 release logged for ' + key.split('|')[0]);
            },

            // settings
            setTab: 1,

            // student records
            recordsQuery: '',
            recordsGrade: 'All grade levels',
            recordsSection: 'All sections',
            recordsStatus: 'All statuses',
            impOpen: false,
            impStep: 1,
            impScenario: 'new',
            impFile: '',
            wdModalOpen: false,
            wdModalName: '',

            // enrollment status
            tempPicked: [],
            receivedTemp: [],
            officializedTemp: [],
            tempQuery: '',
            get tempAllPicked() { return this.tempPicked.length === {{ count($temporary) }}; },
            toggleAllTemp() { this.tempPicked = this.tempAllPicked ? [] : {{ json_encode(collect($temporary)->pluck('name')->values()) }}; },
            toggleTempPick(name) { this.tempPicked = this.tempPicked.includes(name) ? this.tempPicked.filter(x => x !== name) : [...this.tempPicked, name]; },

            enrReceiveOf: null,
            enrRecvFile: null,
            enrRecvDragOver: false,
            enrVerified: false,
            openEnrReceive(name) { this.enrReceiveOf = name; this.enrRecvFile = null; this.enrRecvDragOver = false; this.enrVerified = false; },
            closeEnrReceive() { this.enrReceiveOf = null; this.enrRecvFile = null; this.enrRecvDragOver = false; this.enrVerified = false; },
            onEnrRecvDrop(e) { e.preventDefault(); this.enrRecvDragOver = false; const f = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]; if (f) this.enrRecvFile = { name: f.name }; },
            onEnrRecvFile(e) { const f = e.target.files && e.target.files[0]; if (f) this.enrRecvFile = { name: f.name }; },
            clearEnrRecvFile(e) { e.preventDefault(); e.stopPropagation(); this.enrRecvFile = null; },
            doEnrReceive() {
                if (!this.enrReceiveOf || !this.enrVerified) return;
                this.receivedTemp.push(this.enrReceiveOf);
                this.flash(this.enrReceiveOf + '’s missing record received and verified');
                this.closeEnrReceive();
            },

            // announcements
            annTitle: '',
            annBody: '',
            annCat: 'Enrollment',
            annChannelsPicked: ['web', 'parent'],
            annPin: false,
            annFlash: '',
            annFilter: 'All',
            annPublished: {},
            annDate: '2026-07-29',
            annUntil: '2026-08-31',
            annFiles: [],
            toggleAnnChannel(key) { this.annChannelsPicked = this.annChannelsPicked.includes(key) ? this.annChannelsPicked.filter(x => x !== key) : [...this.annChannelsPicked, key]; },
            onAnnFiles(e) { Array.from(e.target.files || []).forEach(f => this.annFiles.push({ name: f.name })); e.target.value = ''; },
            removeAnnFile(i) { this.annFiles.splice(i, 1); },
            publishAnn() {
                if (!this.annTitle.trim() || !this.annBody.trim() || !this.annChannelsPicked.length) return;
                this.annFlash = 'Published to ' + this.annChannelsPicked.length + ' destination(s)';
                this.annTitle = ''; this.annBody = ''; this.annPin = false; this.annFiles = [];
                setTimeout(() => { this.annFlash = ''; }, 3000);
            },
            saveAnnDraft() {
                if (!this.annTitle.trim() || !this.annBody.trim()) return;
                this.annFlash = 'Saved as a draft';
                this.annTitle = ''; this.annBody = '';
                setTimeout(() => { this.annFlash = ''; }, 3000);
            },

            calEvents: {{ Illuminate\Support\Js::from($calEvents) }},
            get allCalMonths() {
                const groups = {};
                this.calEvents.forEach(e => { (groups[e.month] = groups[e.month] || []).push(e); });
                return Object.keys(groups).map(label => ({ label, count: groups[label].length + (groups[label].length === 1 ? ' entry' : ' entries'), items: groups[label] }));
            },
            calEntryOpen: false,
            calEntryTitle: '', calEntryType: 'Enrollment', calEntryMonth: 'July 2026', calEntryDay: '',
            openCalEntry() {
                this.calEntryOpen = true; this.calEntryTitle = ''; this.calEntryType = 'Enrollment';
                this.calEntryMonth = (this.calEvents[this.calEvents.length - 1] || {}).month || 'July 2026'; this.calEntryDay = '';
            },
            closeCalEntry() { this.calEntryOpen = false; },
            get calEntryValid() { return !!(this.calEntryTitle.trim() && this.calEntryDay.trim() && this.calEntryMonth.trim()); },
            addCalEntry() {
                if (!this.calEntryValid) return;
                const colorMap = { Enrollment: '#3b82f6', Deadline: '#ef4444', 'School Event': '#22c55e', Holiday: '#a855f7' };
                this.calEvents.push({ id: 'ce-new-' + Date.now(), month: this.calEntryMonth.trim(), title: this.calEntryTitle.trim(), type: this.calEntryType, color: colorMap[this.calEntryType], day: this.calEntryDay.trim() });
                this.calEntryOpen = false;
                this.flash('Added to the ' + this.calEntryMonth.trim() + ' calendar');
            },

            genCalOpen: false,
            genOff: {},
            get genTypeChips() {
                const colorMap = { Enrollment: '#3b82f6', Deadline: '#ef4444', 'School Event': '#22c55e', Holiday: '#a855f7' };
                return ['Enrollment', 'Deadline', 'School Event', 'Holiday'].map(label => {
                    const all = this.calEvents.filter(e => e.type === label);
                    const shown = all.filter(e => !this.genOff[e.id]).length;
                    const off = shown === 0;
                    return {
                        label, count: shown + '/' + all.length, dot: colorMap[label], off,
                        toggle: () => { all.forEach(e => { this.genOff[e.id] = !off; }); },
                    };
                });
            },
            get genPickList() { return this.calEvents.map(e => ({ ...e, on: !this.genOff[e.id] })); },
            toggleGenPick(id) { this.genOff[id] = !this.genOff[id]; },
            genSelectAll() { this.genOff = {}; },
            genSelectNone() { this.calEvents.forEach(e => { this.genOff[e.id] = true; }); },
            get genCountLabel() {
                const n = this.calEvents.filter(e => !this.genOff[e.id]).length;
                return n + (n === 1 ? ' entry' : ' entries') + ' included';
            },
            get genMonths() {
                const groups = {};
                this.calEvents.filter(e => !this.genOff[e.id]).forEach(e => { (groups[e.month] = groups[e.month] || []).push(e); });
                return Object.keys(groups).map(label => ({ label, items: groups[label] }));
            },
            publishCalendar() { this.genCalOpen = false; this.flash('Calendar published to the school website and parent portal'); },

            // year-end & rollover
            eosyTab: 1,
            reviewOpen: false,
            remOpen: false,
            remRejectOpen: false,
            rolloverConfirmOpen: false,
            rolloverDone: false,
            get rolloverBatchActive() { return this.rolloverDone; },
            cancelBatchOpen: false,
            dryRunOpen: false,
            promoStrategy: 0,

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
                    if (this.appFormOpen || this.onsiteModal || this.rejectModal || this.enrollModal || this.cheatsOpen || this.walkInOpen) {
                        this.appFormOpen = this.onsiteModal = this.rejectModal = this.enrollModal = this.cheatsOpen = this.walkInOpen = false;
                        return;
                    }
                    if (this.expandDetail) { this.expandDetail = false; return; }
                    this.closeDetail();
                }
            },

            openProfile() { this.recOpen = true; this.recTab = 1; this.wdState = 'none'; },
            closeRecord() { this.recOpen = false; },
            openRoster() { this.rosterOpen = true; this.rosterPickerOpen = false; },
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
                                    :class="[navExpanded ? 'justify-start' : 'justify-center', activeTab === '{{ $n['tab'] }}' ? 'bg-[#eff6ff] text-[#0d4c8f] dark:bg-slate-800' : 'bg-transparent text-slate-500 dark:text-slate-400']"
                                    class="group relative flex h-10 w-full items-center gap-3 rounded-lg border-none px-3 text-left text-[13.5px] font-medium"
                                >
                                    <iconify-icon icon="{{ $n['icon'] }}" width="18" class="flex-none" :style="activeTab === '{{ $n['tab'] }}' ? 'color:#0d4c8f' : 'color:#94a3b8'"></iconify-icon>
                                    <span x-show="navExpanded" x-cloak class="flex-1">{{ $n['label'] }}</span>
                                    @if ($n['count'])
                                        <span x-show="navExpanded" x-cloak class="flex-none rounded-full bg-[#fef2f2] px-1.5 py-0.5 text-[10.5px] font-bold text-[#b91c1c]">{{ $n['count'] }}</span>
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
                    <h1 class="whitespace-nowrap text-base font-bold text-white truncate" x-text="{
                        dashboard: 'Registrar Dashboard', review: 'Admission Review', enrollment: 'Enrollment Status',
                        sectioning: 'Sectioning', records: 'Student Records', clearance: 'Clearance Sign-Off',
                        requests: 'Document Requests', eosy: 'Year-End & Rollover', announcements: 'Announcements & School Calendar',
                        settings: 'Settings'
                    }[activeTab]"></h1>
                    <p class="mt-0.5 text-xs text-blue-200" x-text="{
                        dashboard: 'Admissions and records overview', review: 'Verify scans, then approve, flag, or reject',
                        enrollment: 'Officially vs. Temporarily Enrolled', sectioning: 'Create sections, set capacity, assign advisers and students',
                        records: 'Master registry — Student No. is the school key, LRN is the DepEd key', clearance: 'Six departments · consolidated by the registrar',
                        requests: 'Records we are chasing, and records other schools want from us', eosy: 'Close S.Y. 2026–2027 and open S.Y. 2027–2028',
                        announcements: 'Write notices, curate the calendar, publish to the online portals',
                        settings: 'School year, enrollment periods, requirements, notifications, and your profile'
                    }[activeTab]"></p>
                </div>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-3">
                    <div class="relative hidden h-9.5 w-67.5 max-w-full flex-none sm:block">
                        <iconify-icon icon="solar:magnifer-linear" width="15" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-blue-200"></iconify-icon>
                        <input x-model="searchQuery" placeholder="Search name, Student no, LRN.." class="h-full w-full rounded-lg border border-white/22 bg-white/10 pl-8.5 pr-3 text-[12.5px] text-white placeholder:text-blue-200 outline-none">
                    </div>
                    <div class="relative flex-none">
                        <button @click="syMenuOpen = !syMenuOpen" class="inline-flex h-9 w-52.5 items-center gap-2 rounded-lg border border-white/25 bg-white/12 px-3">
                            <iconify-icon icon="solar:calendar-bold" width="15" class="flex-none text-white"></iconify-icon>
                            <span class="whitespace-nowrap text-xs font-semibold text-white">S.Y. 2026–2027</span>
                            <span class="rounded-full bg-[#dcfce7] px-1.5 py-px text-[9.5px] font-bold tracking-wide text-[#15803d]">ACTIVE</span>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="12" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="syMenuOpen" x-cloak @click.outside="syMenuOpen = false" x-transition class="absolute right-0 top-11.5 z-60 w-53.5 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="px-2.5 pb-1.5 pt-1.5 text-[10px] font-bold uppercase tracking-wide text-slate-400">School year</div>
                            @foreach ($syOptions as $y)
                                <button class="flex w-full items-center justify-between gap-2 rounded-[7px] px-2.5 py-2 text-left text-[12.5px] font-medium {{ $y['active'] ? 'bg-[#eff6ff] text-[#0d4c8f]' : 'bg-transparent text-slate-600' }}">
                                    <span>{{ $y['label'] }}</span>
                                    <span class="text-[9.5px] font-bold tracking-wide {{ $y['active'] ? 'text-[#16a34a]' : 'text-slate-400' }}">{{ $y['tag'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div class="flex items-center gap-0.5">
                        <button @click="dark = !dark" class="flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200">
                            <iconify-icon :icon="dark ? 'solar:sun-2-bold' : 'solar:moon-stars-bold'" width="18"></iconify-icon>
                        </button>
                        <div class="relative">
                            <button @click="notifMenuOpen = !notifMenuOpen" class="relative flex h-9 w-9 items-center justify-center rounded-lg border-none bg-transparent text-blue-200">
                                <iconify-icon icon="solar:bell-linear" width="18"></iconify-icon>
                                <span class="absolute right-1.5 top-1.5 h-1.75 w-1.75 rounded-full border-[1.5px] border-white bg-red-500"></span>
                            </button>
                            <div x-show="notifMenuOpen" x-cloak @click.outside="notifMenuOpen = false" x-transition class="absolute right-0 top-11.5 z-60 w-85 max-w-[calc(100vw-32px)] overflow-hidden rounded-[10px] border border-slate-200 bg-white shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                                <div class="flex items-center justify-between border-b border-slate-100 px-3.5 py-3 dark:border-slate-700">
                                    <div class="text-[12.5px] font-bold text-slate-900 dark:text-slate-100">Notifications</div>
                                    <button class="border-none bg-transparent p-0 text-[11px] font-semibold text-[#0d4c8f]">Mark all read</button>
                                </div>
                                <div class="nsb max-h-90 overflow-y-auto">
                                    @foreach ($notifItems as $nf)
                                        <button class="flex w-full gap-2.5 border-b border-slate-100 px-3.5 py-3 text-left {{ $nf['unread'] ? 'bg-[#f8fafc]' : 'bg-white' }} dark:border-slate-700 dark:bg-slate-800">
                                            <span class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg" style="background:{{ $nf['tint'] }}">
                                                <iconify-icon icon="{{ $nf['icon'] }}" width="15" style="color:{{ $nf['fg'] }}"></iconify-icon>
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="flex items-center gap-1.5">
                                                    <span class="text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $nf['title'] }}</span>
                                                    @if ($nf['unread'])
                                                        <span class="h-1.5 w-1.5 flex-none rounded-full bg-[#0d4c8f]"></span>
                                                    @endif
                                                </span>
                                                <span class="mt-0.5 block text-[11.5px] leading-snug text-slate-500">{{ $nf['detail'] }}</span>
                                                <span class="mt-1 block text-[10.5px] text-slate-400">{{ $nf['time'] }}</span>
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                    <span class="h-6 w-px flex-none bg-white/22"></span>
                    <div class="relative">
                        <button @click="userMenuOpen = !userMenuOpen" class="flex items-center gap-2 rounded-full border border-white/22 bg-white/10 py-1 pl-1 pr-2">
                            <div class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-full bg-gradient-to-br from-[#0d4c8f] to-[#1a73e8] text-[11.5px] font-bold text-white">{{ auth()->user()->initials }}</div>
                            <iconify-icon icon="solar:alt-arrow-down-linear" width="13" class="flex-none text-blue-200"></iconify-icon>
                        </button>
                        <div x-show="userMenuOpen" x-cloak @click.outside="userMenuOpen = false" x-transition class="absolute right-0 top-11.5 z-60 w-53.5 rounded-[10px] border border-slate-200 bg-white p-1.5 shadow-[0_10px_30px_-6px_rgba(15,23,42,.18)] dark:border-slate-700 dark:bg-slate-800">
                            <div class="mb-1.5 border-b border-slate-100 px-2.5 pb-2.5 pt-2.5 dark:border-slate-700">
                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-200">{{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-slate-400">{{ auth()->user()->email }}</div>
                            </div>
                            @foreach ($userMenu as $m)
                                <button
                                    type="{{ $m['label'] === 'Logout' ? 'submit' : 'button' }}"
                                    @if ($m['label'] === 'Logout') form="logout-form" @endif
                                    class="flex w-full items-center gap-2.25 rounded-[7px] px-2.5 py-2 text-left text-[12.5px] font-medium" style="color:{{ $m['fg'] }}"
                                >
                                    <iconify-icon icon="{{ $m['icon'] }}" width="15" class="flex-none" style="color:{{ $m['fg'] }}"></iconify-icon>{{ $m['label'] }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </header>

            <main class="nsb flex-1 overflow-y-auto p-3 sm:p-4 lg:p-6">

                {{-- ================= DASHBOARD ================= --}}
                <div x-show="activeTab === 'dashboard'">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        @foreach ($stats as $s)
                            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-800 dark:bg-slate-900">
                                <div class="mb-3 flex items-center justify-between gap-2.5">
                                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg" style="background:{{ $s['tileBg'] }}">
                                        <iconify-icon icon="{{ $s['icon'] }}" width="21" style="color:{{ $s['tileFg'] }}"></iconify-icon>
                                    </div>
                                    <h3 class="m-0 text-[30px] font-bold leading-none tracking-tight text-slate-900 dark:text-slate-100">{{ $s['value'] }}</h3>
                                </div>
                                <p class="m-0 text-[13.5px] font-medium text-slate-700 dark:text-slate-300">{{ $s['label'] }}</p>
                                <p class="m-0 mt-0.5 text-[11.5px] text-slate-400">{{ $s['sub'] }}</p>
                                <p class="mt-2.5 flex items-center gap-1 text-[11px]" style="color:{{ $s['deltaColor'] }}">
                                    <iconify-icon icon="{{ $s['deltaIcon'] }}" width="12"></iconify-icon>{{ $s['delta'] }}
                                </p>
                            </div>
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
                                    @forelse ($dashQueue as $q)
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
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-8 text-center text-[12px] text-slate-400">Nothing is waiting for review — the queue is clear.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                            </div>
                        </div>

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
                    </div>

                    <div class="mt-5 grid grid-cols-1 items-start gap-5 lg:grid-cols-[1fr_2fr]">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-4 flex items-center gap-2.5">
                                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800">
                                    <iconify-icon icon="solar:bolt-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                </div>
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Quick Actions</h3>
                            </div>
                            <div class="flex flex-col gap-2.5">
                                @foreach ($quickActions as $i => $q)
                                    <button @click="{{ $i === 2 ? "activeTab = 'requests'" : '' }}" class="flex w-full items-center justify-center gap-2 rounded-lg border bg-white px-2.5 py-2.5 text-[13px] font-medium dark:bg-slate-900" style="border-color:{{ $q['border'] }};color:{{ $q['fg'] }}">
                                        <iconify-icon icon="{{ $q['icon'] }}" width="16"></iconify-icon>{{ $q['label'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-4 flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <iconify-icon icon="solar:chart-square-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Enrollment Status Breakdown</h3>
                                </div>
                                <span class="text-[11px] text-slate-400">{{ $statusOverview['total'] }} {{ Str::plural('application', $statusOverview['total']) }}</span>
                            </div>
                            <div class="flex flex-col gap-3.5">
                                @forelse ($bars as $b)
                                    <div>
                                        <div class="mb-1.5 flex justify-between">
                                            <span class="text-xs text-slate-500">{{ $b['label'] }}</span>
                                            <span class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ $b['value'] }}</span>
                                        </div>
                                        <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                            <div class="h-2 rounded-full" style="width:{{ $b['pct'] }}%;background:{{ $b['color'] }}"></div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="py-6 text-center text-[11.5px] text-slate-400">No submitted applications yet this school year.</div>
                                @endforelse
                            </div>
                            @php $temporarySlice = collect($statusSlices)->firstWhere('label', 'Temporarily Enrolled'); @endphp
                            @if ($temporarySlice)
                                <div class="mt-4 flex items-start gap-2.5 border-t border-slate-100 pt-3.5 dark:border-slate-800">
                                    <iconify-icon icon="solar:info-circle-bold" width="16" class="mt-0.5 flex-none text-[#0d4c8f]"></iconify-icon>
                                    <p class="m-0 text-[11.5px] leading-relaxed text-slate-500">{{ $temporarySlice['value'] }} learner{{ $temporarySlice['value'] === 1 ? ' is' : 's are' }} <strong class="text-slate-700 dark:text-slate-300">Temporarily Enrolled</strong> — on the class roster with provisional grades, SF10 release on hold until the outstanding credential arrives (DepEd Order 03, s. 2018).</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 items-start gap-5 lg:grid-cols-2">
                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-4.5 flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800">
                                        <iconify-icon icon="solar:pie-chart-2-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    </div>
                                    <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Student Status Overview</h3>
                                </div>
                                <span class="text-[11px] text-slate-400">All levels</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-6.5">
                                {{-- Cumulative conic stops are computed server-side; the
                                     chart needs ranges, not raw counts. --}}
                                <div class="relative h-37.5 w-37.5 flex-none rounded-full" style="background: conic-gradient({{ $statusOverview['gradient'] }})">
                                    <div class="absolute inset-6.5 flex flex-col items-center justify-center rounded-full bg-white dark:bg-slate-900">
                                        <span class="text-2xl font-bold leading-none text-slate-900 dark:text-slate-100">{{ $statusOverview['total'] }}</span>
                                        <span class="mt-0.5 text-[10px] text-slate-400">{{ Str::plural('application', $statusOverview['total']) }}</span>
                                    </div>
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col gap-2.75">
                                    @forelse ($statusSlices as $x)
                                        <div class="flex items-center gap-2.25">
                                            <span class="h-2.25 w-2.25 flex-none rounded-[3px]" style="background:{{ $x['color'] }}"></span>
                                            <span class="min-w-0 flex-1 text-xs text-slate-600 dark:text-slate-400">{{ $x['label'] }}</span>
                                            <span class="flex-none text-xs font-bold text-slate-900 dark:text-slate-100">{{ $x['value'] }}</span>
                                            <span class="w-9.5 flex-none text-right text-[10.5px] text-slate-400">{{ $x['pct'] }}</span>
                                        </div>
                                    @empty
                                        <div class="text-[11.5px] text-slate-400">No submitted applications yet — this fills in as applicants come through Online Admission.</div>
                                    @endforelse
                                </div>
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
                                <span class="text-[11px] text-slate-400">441 enrolled</span>
                            </div>
                            <div class="mb-5 flex items-center gap-5.5">
                                <div class="relative h-28 w-28 flex-none">
                                    <svg width="112" height="112" viewBox="0 0 112 112" style="transform:rotate(-90deg)">
                                        <circle cx="56" cy="56" r="46" fill="none" stroke="#f1f5f9" stroke-width="14"></circle>
                                        <circle cx="56" cy="56" r="46" fill="none" stroke="#ec4899" stroke-width="14" stroke-dasharray="289.03" stroke-dashoffset="0" stroke-linecap="round"></circle>
                                        <circle cx="56" cy="56" r="46" fill="none" stroke="#2563eb" stroke-width="14" stroke-dasharray="289.03" stroke-dashoffset="148.85" stroke-linecap="round"></circle>
                                    </svg>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                                        <span class="text-xl font-bold leading-none text-slate-900 dark:text-slate-100">441</span>
                                        <span class="mt-0.5 text-[9px] text-slate-400">enrolled</span>
                                    </div>
                                </div>
                                <div class="flex flex-1 flex-col gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-[9px] bg-[#eff6ff]">
                                            <iconify-icon icon="solar:men-bold" width="18" class="text-[#2563eb]"></iconify-icon>
                                        </div>
                                        <div class="flex-1">
                                            <div class="flex items-baseline justify-between">
                                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Male</span>
                                                <span class="text-[15px] font-bold text-[#2563eb]">214</span>
                                            </div>
                                            <span class="text-[10.5px] text-slate-400">48.5% of enrollees</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-[9px] bg-[#fdf2f8]">
                                            <iconify-icon icon="solar:women-bold" width="18" class="text-[#db2777]"></iconify-icon>
                                        </div>
                                        <div class="flex-1">
                                            <div class="flex items-baseline justify-between">
                                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Female</span>
                                                <span class="text-[15px] font-bold text-[#db2777]">227</span>
                                            </div>
                                            <span class="text-[10.5px] text-slate-400">51.5% of enrollees</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-col gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                                <div class="text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">By level</div>
                                @foreach ($genderByLevel as $g)
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-19 flex-none text-[11.5px] text-slate-500">{{ $g['level'] }}</span>
                                        <span class="flex h-2 flex-1 gap-0.5 overflow-hidden rounded-[5px] bg-slate-100 dark:bg-slate-800">
                                            <span class="rounded-[4px] bg-[#2563eb]" style="width:{{ $g['malePct'] }}"></span>
                                            <span class="rounded-[4px] bg-[#db2777]" style="width:{{ $g['femalePct'] }}"></span>
                                        </span>
                                        <span class="w-15.5 flex-none text-right text-[10.5px] text-slate-400">{{ $g['counts'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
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
                            </div>
                        </div>
                        <div class="mb-1.25 grid grid-cols-7 gap-1.25">
                            @foreach ($weekdays as $w)
                                <div class="p-1 text-center text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $w }}</div>
                            @endforeach
                        </div>
                        <div class="grid grid-cols-7 gap-1.25">
                            <template x-for="n in dashCalFirstWeekday" :key="'pad-' + n">
                                <div></div>
                            </template>
                            <template x-for="d in dashCalDaysInMonth" :key="d">
                                <button
                                    @click="dashSelDay = d"
                                    :class="dashSelDay === d ? 'border-[#0d4c8f] bg-[#eff6ff]' : 'border-slate-200 bg-white dark:bg-slate-900'"
                                    class="flex h-9 sm:h-13.5 flex-col items-start justify-between rounded-lg border p-1 sm:p-1.5 dark:border-slate-800"
                                >
                                    <span class="text-xs font-medium text-slate-700 dark:text-slate-300" x-text="d"></span>
                                    <span class="flex gap-0.75">
                                        <template x-for="ev in dashDayEvents(d)" :key="ev.id">
                                            <span class="h-1.25 w-1.25 rounded-full" :style="{ background: ev.color }"></span>
                                        </template>
                                    </span>
                                </button>
                            </template>
                        </div>
                        <div class="mt-3.5 flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 pt-3 dark:border-slate-800">
                            <div class="flex flex-wrap gap-4">
                                @foreach ($calLegend as $l)
                                    <div class="flex items-center gap-1.5">
                                        <span class="h-1.75 w-1.75 rounded-full" style="background:{{ $l['color'] }}"></span>
                                        <span class="text-[11px] text-slate-500">{{ $l['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <button @click="activeTab = 'announcements'" class="flex h-7.5 items-center gap-1.5 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-[#0d4c8f] dark:border-slate-700 dark:bg-slate-900">
                                <iconify-icon icon="solar:settings-linear" width="14"></iconify-icon>Manage announcements &amp; calendar
                            </button>
                        </div>
                        <div class="mt-3.5 rounded-[10px] border border-slate-200 bg-[#f8fafc] p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <div class="mb-2.5 flex items-baseline justify-between gap-2.5">
                                <span class="text-[12.5px] font-semibold text-slate-900 dark:text-slate-100" x-text="dashSelDayLabel"></span>
                                <span class="text-[11px] text-slate-400" x-text="dashSelDayEvents.length + (dashSelDayEvents.length === 1 ? ' event' : ' events')"></span>
                            </div>
                            <div class="flex flex-col gap-1.75">
                                <template x-for="e in dashSelDayEvents" :key="e.id">
                                    <div class="flex items-center gap-2.25 rounded-lg border border-slate-200 bg-white px-2.75 py-2.25 dark:border-slate-700 dark:bg-slate-900">
                                        <span class="h-1.75 w-1.75 flex-none rounded-full" :style="{ background: e.color }"></span>
                                        <span class="min-w-0 flex-1 text-[12.5px] font-medium text-slate-700 dark:text-slate-300" x-text="e.title"></span>
                                        <span class="flex-none text-[10.5px] text-slate-400" x-text="e.type"></span>
                                    </div>
                                </template>
                                <div x-show="!dashSelDayEvents.length" class="py-3 text-center text-[11.5px] text-slate-400">Nothing scheduled on this day.</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ================= ADMISSION REVIEW ================= --}}
                <div x-show="activeTab === 'review'" class="grid gap-5" :class="selected === null ? 'grid-cols-1' : 'grid-cols-1 lg:grid-cols-[1fr_1fr]'" style="align-items:start">

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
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
                        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-5 py-3 dark:border-slate-800">
                            <div class="flex flex-1 items-center gap-1.75 rounded-lg border border-slate-200 px-2.75 py-1.75 dark:border-slate-700" style="min-width:180px">
                                <iconify-icon icon="solar:magnifer-linear" width="14" class="flex-none text-slate-400"></iconify-icon>
                                <input x-model="reviewQuery" placeholder="Search name or reference code" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-300">
                            </div>
                            <select x-model="reviewGrade" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.75 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                @foreach ($gradeOptions as $g)
                                    <option value="{{ $g }}">{{ $g }}</option>
                                @endforeach
                            </select>
                        </div>
                        {{-- Every workflow state gets a chip. "Pending Review —
                             Resubmission" filters on the secondary flag rather than
                             on a status of its own. --}}
                        <div class="flex flex-wrap gap-1.75 border-b border-slate-100 px-5 pb-3 dark:border-slate-800">
                            <template x-for="(f, fi) in queueFilters" :key="f.label">
                                <button @click="reviewFilterIdx = fi"
                                    :class="reviewFilterIdx === fi ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'"
                                    class="rounded-full border px-3 py-1.5 text-[11.5px] font-medium">
                                    <span x-text="f.label"></span> &middot; <span x-text="f.count"></span>
                                </button>
                            </template>
                        </div>
                        <div class="nsb overflow-x-auto">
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
                        <div :class="expandDetail ? 'fixed inset-3 sm:inset-6 z-[250] shadow-2xl' : ''" class="nsb flex flex-col overflow-hidden overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div>
                                <div class="relative flex items-start gap-3.5 border-b border-slate-100 p-5 dark:border-slate-800">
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
                                                <button @click="runVerifyAll()" class="rounded-[7px] border-none bg-[#16a34a] px-2.75 py-1.5 text-[11px] font-bold text-white">Verify All</button>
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
                                                        <span class="text-[11px] text-[#78350f]">Applicant expects to submit by: <span class="font-semibold" x-text="doc.to_follow_expected"></span></span>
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

                {{-- Walk-In Applicant modal --}}
                <div x-show="walkInOpen" x-cloak @click="closeWalkIn()" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop x-data="{ fn:'',mn:'',ln:'',dob:'',grade:'',type:'New' }" class="box-border max-h-full w-140 max-w-full overflow-y-auto overflow-x-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="text-[15px] font-bold text-slate-900 dark:text-slate-100">New Walk-In Applicant</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Manual encoding for on-site applicants — bypasses Google Sign-In</div>
                            <div class="mt-3 flex items-center gap-2">
                                <div class="flex items-center gap-1.5">
                                    <span :class="wiStep === 1 ? 'bg-[#0d4c8f] text-white' : 'bg-[#dcfce7] text-[#15803d]'" class="flex h-5 w-5 flex-none items-center justify-center rounded-full text-[10.5px] font-bold">1</span>
                                    <span class="text-[11.5px] font-semibold text-slate-700 dark:text-slate-300">Student &amp; guardian</span>
                                </div>
                                <div class="h-px flex-1 bg-slate-200 dark:bg-slate-700"></div>
                                <div class="flex items-center gap-1.5">
                                    <span :class="wiStep === 2 ? 'bg-[#0d4c8f] text-white' : 'bg-slate-100 text-slate-400'" class="flex h-5 w-5 flex-none items-center justify-center rounded-full text-[10.5px] font-bold">2</span>
                                    <span class="text-[11.5px] font-semibold text-slate-700 dark:text-slate-300">Documents &amp; status</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3.5 px-5.5 py-5">
                            <template x-if="wiStep === 1">
                                <div class="flex flex-col gap-3.5">
                                    <div class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Student personal information</div>
                                    <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_0.7fr]">
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">First name <span class="text-red-600">*</span></span>
                                            <input x-model="fn" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Middle name</span>
                                            <input x-model="mn" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Last name <span class="text-red-600">*</span></span>
                                            <input x-model="ln" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Suffix</span>
                                            <select class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option value="">None</option><option>Jr.</option><option>Sr.</option><option>II</option><option>III</option>
                                            </select>
                                        </label>
                                    </div>
                                    <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-3">
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Date of birth</span>
                                            <input type="date" x-model="dob" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Gender at birth</span>
                                            <select class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                <option value="">— Select —</option><option>Male</option><option>Female</option>
                                            </select>
                                        </label>
                                        <label class="flex min-w-0 flex-col gap-1.25">
                                            <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Place of birth</span>
                                            <input placeholder="Province / City" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        </label>
                                    </div>
                                    <div class="border-t border-slate-100 pt-3 dark:border-slate-800">
                                        <div class="mb-3 text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Admission details</div>
                                        <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">LRN</span>
                                                <input placeholder="12-digit LRN (if any)" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Grade level <span class="text-red-600">*</span></span>
                                                <select x-model="grade" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    <option value="">— Select —</option>
                                                    @foreach (['Kinder','Grade 1','Grade 2','Grade 3','Grade 4','Grade 5','Grade 6','Grade 7','Grade 8','Grade 9','Grade 10','Grade 11','Grade 12'] as $gr)
                                                        <option value="{{ $gr }}">{{ $gr }}</option>
                                                    @endforeach
                                                </select>
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Applicant type</span>
                                                <select x-model="type" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                                    <option>New</option><option>Transferee</option><option>Balik-Aral</option>
                                                </select>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="flex flex-col gap-2.5 border-t border-slate-100 pt-3 dark:border-slate-800">
                                        <div class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Primary guardian</div>
                                        <div class="grid min-w-0 grid-cols-1 gap-3 sm:grid-cols-2">
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Full name</span>
                                                <input class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            </label>
                                            <label class="flex min-w-0 flex-col gap-1.25">
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Primary contact no.</span>
                                                <input placeholder="09XX XXX XXXX" class="box-border h-9 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </template>
                            <template x-if="wiStep === 2">
                                <div class="flex flex-col gap-3.5">
                                    <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">On-site document check</span>
                                    @foreach (['PSA Birth Certificate','Form 138 / SF9','Good Moral Certificate','2x2 ID Photo'] as $doc)
                                        <label class="flex cursor-pointer items-center gap-2.25">
                                            <input type="checkbox" class="h-4 w-4">
                                            <span class="text-[12.5px] text-slate-700 dark:text-slate-300">{{ $doc }}</span>
                                        </label>
                                    @endforeach
                                    <div class="flex gap-2">
                                        <button class="flex-1 rounded-lg border border-slate-200 bg-white py-2.25 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-800">Awaiting Payment</button>
                                        <button class="flex-1 rounded-lg border border-[#dbeafe] bg-[#eff6ff] py-2.25 text-[12.5px] font-semibold text-[#0d4c8f]">Enrolled</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5.5 py-3.5 dark:bg-slate-800/40">
                            <template x-if="wiStep === 1">
                                <div class="flex gap-2.25">
                                    <button @click="closeWalkIn()" class="h-9.5 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                                    <button @click="wiStep = 2" class="flex h-9.5 items-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] px-4.5 text-[12.5px] font-bold text-white">Next: Documents<iconify-icon icon="solar:arrow-right-linear" width="15"></iconify-icon></button>
                                </div>
                            </template>
                            <template x-if="wiStep === 2">
                                <div class="flex gap-2.25">
                                    <button @click="wiStep = 1" class="flex h-9.5 items-center gap-1.75 rounded-lg border border-slate-200 bg-white px-4 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900"><iconify-icon icon="solar:arrow-left-linear" width="15"></iconify-icon>Back</button>
                                    <button @click="closeWalkIn()" class="flex h-9.5 items-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] px-4.5 text-[12.5px] font-bold text-white"><iconify-icon icon="solar:check-circle-bold" width="15"></iconify-icon>Create Application</button>
                                </div>
                            </template>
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
                            <div x-show="tfApproveModal && tfApproveModal.to_follow_expected" class="rounded-lg border border-slate-100 bg-[#f8fafc] px-3 py-2.5 text-[11.5px] leading-relaxed text-slate-500 dark:border-slate-800 dark:bg-slate-800/40">
                                Applicant's reason: <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="tfApproveModal && tfApproveModal.to_follow_reason"></span><br>
                                They expect to submit by <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="tfApproveModal && tfApproveModal.to_follow_expected"></span>.
                            </div>
                            <label class="flex max-w-60 flex-col gap-1">
                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Submission deadline <span class="text-red-600">*</span></span>
                                <input type="date" x-model="tfDeadline" class="h-9 rounded-[7px] border border-[#fde68a] px-2.25 text-[11.5px] text-slate-700 outline-none">
                                <span class="text-[10.5px] leading-relaxed text-slate-400">MMSC's official deadline. This replaces the applicant's estimate above.</span>
                            </label>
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
                            <button @click="submitTfApprove()" :disabled="!tfDeadline || busy" :class="tfDeadline && !busy ? 'bg-[#d97706]' : 'bg-slate-300 cursor-not-allowed'" class="rounded-lg border-none px-4 py-2.5 text-[12.5px] font-bold text-white">Approve To Follow</button>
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

                {{-- Approve digital screening and schedule onsite verification --}}
                <div x-show="onsiteModal" x-cloak @click="onsiteModal = false" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Approve &amp; schedule onsite verification</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Digital screening passed. This is not yet an enrollment confirmation.</div>
                        </div>
                        <div class="flex flex-col gap-3 px-5 py-4">
                            <label class="flex max-w-60 flex-col gap-1">
                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Schedule <span class="text-red-600">*</span></span>
                                <input type="datetime-local" x-model="onsiteAt" class="h-9 rounded-[7px] border border-slate-200 px-2.25 text-[11.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800">
                            </label>
                            <label class="flex flex-col gap-1">
                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Instructions to the applicant (optional)</span>
                                <textarea x-model="onsiteRemarks" placeholder="e.g. proceed to Window 2 and bring the original PSA copy" class="min-h-16 resize-y rounded-[7px] border border-slate-200 px-2.25 py-1.75 text-[11.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            </label>
                            <div class="text-[11px] leading-relaxed text-slate-400">The schedule and what to bring are emailed to the applicant.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="onsiteModal = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="submitOnsite()" :disabled="!onsiteAt || busy" :class="onsiteAt && !busy ? 'bg-[#0d4c8f]' : 'bg-slate-300 cursor-not-allowed'" class="rounded-lg border-none px-4 py-2.5 text-[12.5px] font-bold text-white">Approve &amp; send schedule</button>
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
                                        <iconify-icon icon="solar:printer-linear" width="14"></iconify-icon>Print
                                    </button>
                                    <a :href="formUrl('download')" class="flex h-8 items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3 text-[11.5px] font-semibold text-white">
                                        <iconify-icon icon="solar:download-minimalistic-linear" width="14"></iconify-icon>Download PDF
                                    </a>
                                    <a :href="formUrl('tab')" target="_blank" rel="noopener" class="flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-slate-500 dark:bg-slate-900">
                                        <iconify-icon icon="solar:square-top-down-linear" width="14"></iconify-icon>Open in new tab
                                    </a>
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
                <div x-show="activeTab === 'sectioning'">
                    <div class="mb-3.5 flex items-center gap-2">
                        <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Sectioning status</span>
                        <span class="flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold" :style="{ background: secLocked ? '#dcfce7' : '#fef9c3', color: secLocked ? '#15803d' : '#a16207' }">
                            <span class="h-1.75 w-1.75 flex-none rounded-full" :style="{ background: secLocked ? '#16a34a' : '#d97706' }"></span><span x-text="secLocked ? 'PUBLISHED' : 'DRAFT'"></span>
                        </span>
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
                                <div class="text-[13px] font-bold text-slate-900 dark:text-slate-100">Sections Locked — initial assignment finalized</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-600">✓ Teachers notified &nbsp; ✓ Parents notified &nbsp; ✓ Student Portal updated. Further moves go through Section Transfers.</div>
                            </div>
                        </div>
                        <button @click="onUnlockSectioning()" class="flex-none rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-[11.5px] font-semibold text-slate-500 dark:bg-slate-900">Unlock</button>
                    </div>

                    <div x-show="secLocked" x-cloak class="mb-4 flex gap-2.5">
                        <button @click="secTab = 'sections'" :class="secTab === 'sections' ? 'bg-slate-900 text-white' : 'bg-white text-slate-500 border border-slate-200'" class="flex items-center gap-1.5 rounded-lg px-3.5 py-2.25 text-xs font-semibold dark:bg-slate-800">
                            <iconify-icon icon="solar:clipboard-list-linear" width="15"></iconify-icon>Published Rosters
                        </button>
                        <button @click="secTab = 'requests'" :class="secTab === 'requests' ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-[#0d4c8f] border-[#bfdbfe]'" class="flex items-center gap-1.5 rounded-lg border px-3.5 py-2.25 text-xs font-semibold">
                            📩 Transfer Requests (<span x-text="transferRequests.length"></span>)
                        </button>
                    </div>

                    <template x-if="secTab === 'sections' || !secLocked">
                        <div class="mb-4.5 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap gap-1.75">
                                @foreach ($secLevels as $f)
                                    <button @click="secLevelFilter = '{{ $f['label'] }}'" :class="secLevelFilter === '{{ $f['label'] }}' ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3.5 py-1.75 text-[11.5px] font-medium">{{ $f['label'] }}</button>
                                @endforeach
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button @click="onAutoSection()" :disabled="secLocked" :class="secLocked ? 'opacity-50' : 'opacity-100'" class="flex items-center gap-1.5 rounded-lg border border-[#86efac] bg-white px-3.5 py-2.25 text-xs font-semibold text-[#16a34a] dark:bg-slate-900">
                                    <iconify-icon icon="solar:magic-stick-3-linear" width="15"></iconify-icon>Auto-Section (balanced)
                                </button>
                                <button @click="secNewOpen = true" class="flex items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white">
                                    <iconify-icon icon="solar:add-circle-bold" width="15"></iconify-icon>New Section
                                </button>
                                <button @click="onFinalizeSectioning()" :disabled="secLocked" :class="secLocked ? 'opacity-50' : 'opacity-100'" class="flex items-center gap-1.5 rounded-lg border border-[#0d4c8f] bg-white px-3.5 py-2.25 text-xs font-semibold text-[#0d4c8f]">
                                    <iconify-icon icon="solar:shield-check-bold" width="15"></iconify-icon>Finalize Sectioning
                                </button>
                            </div>
                        </div>
                    </template>

                    {{-- Section Transfers tab --}}
                    <template x-if="secLocked && secTab === 'requests'">
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-165 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-200 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Learner</th>
                                        <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Current Section</th>
                                        <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Requested Section</th>
                                        <th class="px-4.5 py-3 text-left text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Parent Reason</th>
                                        <th class="px-4.5 py-3 text-right text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <template x-for="r in transferRequests" :key="r.id">
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-4.5 py-3.5">
                                                <div class="font-semibold text-slate-900 dark:text-slate-100" x-text="r.name"></div>
                                                <div class="mt-0.5 text-[10.5px] text-slate-400" x-text="r.submitted"></div>
                                            </td>
                                            <td class="px-4.5 py-3.5 text-slate-600 dark:text-slate-400" x-text="transferSectionName(r.from)"></td>
                                            <td class="px-4.5 py-3.5 font-semibold text-[#0d4c8f]" x-text="transferSectionName(r.to)"></td>
                                            <td class="max-w-65 px-4.5 py-3.5 text-slate-600 dark:text-slate-400" x-text="r.reason"></td>
                                            <td class="px-4.5 py-3.5">
                                                <div class="flex justify-end gap-1.75">
                                                    <button @click="rejectTransfer(r.id)" class="rounded-[7px] border border-[#fecaca] bg-white px-3 py-1.75 text-[11.5px] font-semibold text-[#b91c1c] dark:bg-slate-800">Reject</button>
                                                    <button @click="approveTransfer(r.id)" class="rounded-[7px] border-none bg-[#0d4c8f] px-3 py-1.75 text-[11.5px] font-semibold text-white">Approve</button>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr x-show="!transferRequests.length">
                                        <td colspan="5" class="py-10 text-center text-[12.5px] text-slate-400">No pending transfer requests.</td>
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
                                    <button x-show="secLocked" x-cloak @click="onAddLateEnrollee()" class="mt-2.5 flex w-full items-center justify-center gap-1.5 rounded-lg border border-dashed border-amber-400 bg-amber-50 px-2.5 py-2 text-[11.5px] font-semibold text-amber-700">
                                        <iconify-icon icon="solar:user-plus-bold" width="14"></iconify-icon>Add Late Enrollee
                                    </button>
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
                                            <button @click="openRoster()" title="View class roster" class="flex flex-none items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">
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
                        <div class="flex flex-col gap-3.5 px-5.5 py-4.5">
                            <div class="text-xs text-slate-600"><span x-text="(secFinalizeIssues || []).length"></span> section(s) do not meet the school's capacity criteria (min 50% of each section's capacity).</div>
                            <div class="flex flex-col gap-2">
                                <template x-for="iss in (secFinalizeIssues || [])" :key="iss.id">
                                    <div class="flex items-center justify-between gap-2.5 rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3 py-2.5">
                                        <div>
                                            <div class="text-xs font-bold text-[#991b1b]" x-text="iss.name"></div>
                                            <div class="mt-0.5 text-[11px] text-[#b91c1c]" x-text="secFinalizeIssueDetail(iss)"></div>
                                        </div>
                                        <button @click="onDissolveMerge(iss.id)" class="flex-none whitespace-nowrap rounded-[7px] border border-slate-200 bg-white px-2.75 py-1.75 text-[11px] font-semibold text-slate-600">Dissolve &amp; Merge</button>
                                    </div>
                                </template>
                            </div>
                            <div class="flex items-center justify-between gap-2.5 rounded-lg border border-slate-200 px-3.5 py-3">
                                <div class="text-[11.5px] leading-relaxed text-slate-600">Run Auto-Balance to redistribute students evenly across sections in the same grade and strand.</div>
                                <button @click="onAutoBalance()" class="flex flex-none items-center gap-1.5 whitespace-nowrap rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white">
                                    <iconify-icon icon="solar:magic-stick-3-linear" width="14"></iconify-icon>Run Auto-Balance
                                </button>
                            </div>
                        </div>
                        <div class="flex justify-end border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <button @click="closeFinalizeModal()" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.25 text-xs font-semibold text-slate-500 dark:bg-slate-900">Cancel &amp; Fix Manually</button>
                        </div>
                    </div>
                </div>

                {{-- New Section drawer --}}
                <div x-show="secNewOpen" x-cloak @click="secNewOpen = false" class="fixed inset-0 z-[200] flex justify-end bg-slate-900/50">
                    <div @click.stop x-data="{ name:'', strand:'STEM', adviser:'', cap:'40' }" class="flex h-full w-105 max-w-full flex-col bg-white shadow-[-16px_0_48px_-12px_rgba(15,23,42,.35)] dark:bg-slate-900">
                        <div class="flex flex-none items-start justify-between gap-3.5 bg-gradient-to-br from-[#0a3a6e] to-[#0a2540] px-6 py-5">
                            <div>
                                <div class="text-[15px] font-bold text-white">New Section</div>
                                <div class="mt-0.75 text-[11.5px] text-[#8fb3d9]">S.Y. 2026–2027 · advisers can be reassigned later</div>
                            </div>
                            <button @click="secNewOpen = false" title="Close" class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-white/25 bg-white/10 text-white hover:border-yellow-300 hover:bg-yellow-300/20 hover:text-yellow-300">
                                <iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon>
                            </button>
                        </div>
                        <div class="nsb flex flex-1 flex-col gap-4 overflow-y-auto px-6 py-5.5">
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Section name</div>
                                <input x-model="name" placeholder="e.g. Grade 11 — STEM C" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </div>
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Strand / Track</div>
                                <select x-model="strand" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <option>STEM</option><option>ABM</option><option>HUMSS</option><option>GAS</option><option>TVL</option><option>JHS Core</option>
                                </select>
                            </div>
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Class adviser</div>
                                <select x-model="adviser" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <option value="">Unassigned — assign later</option>
                                    @foreach ($adviserPool as $a)
                                        <option value="{{ $a['name'] }}">{{ $a['label'] }}</option>
                                    @endforeach
                                </select>
                                <div class="mt-1.25 text-[10.5px] text-slate-400">Leave blank to create the section as Unassigned.</div>
                            </div>
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Capacity limit</div>
                                <input x-model="cap" class="w-full rounded-lg border border-slate-200 px-3 py-2.5 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <div class="mt-1.25 text-[10.5px] text-slate-400">Assignment is blocked once the roster hits this number.</div>
                            </div>
                            <div class="flex items-start gap-2.75 rounded-[10px] border border-[#dbeafe] bg-[#eff6ff] px-4 py-3.5">
                                <iconify-icon icon="solar:info-circle-bold" width="16" class="mt-0.5 flex-none text-[#0d4c8f]"></iconify-icon>
                                <div class="text-[11.5px] leading-relaxed text-slate-600">New sections start empty. Use Auto-Section or the Class Roster drawer to assign learners afterwards.</div>
                            </div>
                        </div>
                        <div class="flex flex-none justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-6 py-4 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="secNewOpen = false" class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="secNewOpen = false" class="rounded-lg border-none bg-[#0d4c8f] px-4.5 py-2.5 text-[12.5px] font-bold text-white">Create Section</button>
                        </div>
                    </div>
                </div>

                {{-- Class roster picker --}}
                <div x-show="rosterPickerOpen" x-cloak @click="rosterPickerOpen = false" class="fixed inset-0 z-[216] flex items-center justify-center bg-slate-900/50 p-3 sm:p-6">
                    <div @click.stop x-data="{ q: '' }" class="flex max-h-[80vh] w-105 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-[0_24px_60px_-12px_rgba(0,0,0,.35)] dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <div class="text-sm font-bold text-slate-900 dark:text-slate-100">View class roster</div>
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
                            @foreach ($sections as $sec)
                                <button @click="openRoster()" class="flex w-full items-center justify-between gap-2.5 rounded-lg border-none bg-white px-3 py-2.5 text-left hover:bg-[#f8fafc] dark:bg-slate-900">
                                    <div>
                                        <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">{{ $sec['name'] }}</div>
                                        <div class="mt-0.25 text-[11px] text-slate-400">Adviser: {{ $sec['adviser'] }}</div>
                                    </div>
                                    <span class="flex-none text-[11px] font-semibold text-slate-500">{{ $sec['count'] }} learners</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Class roster drawer --}}
                <div x-show="rosterOpen" x-cloak @click="rosterOpen = false" class="fixed inset-0 z-[215] flex justify-end bg-slate-900/55">
                    <div @click.stop class="flex h-full w-260 max-w-full flex-col bg-[#f8fafc] shadow-[-16px_0_48px_-12px_rgba(15,23,42,.35)] dark:bg-slate-900">
                        <div class="flex-none bg-gradient-to-br from-[#0a3a6e] to-[#0a2540] px-6.5 py-5">
                            <div class="flex items-start justify-between gap-3.5">
                                <div class="min-w-0">
                                    <div class="text-[11px] font-bold uppercase tracking-[.1em] text-[#8fb3d9]">Class Roster</div>
                                    <div class="mt-1.5 text-[19px] font-bold text-white">Grade 8 — St. Agnes</div>
                                    <div class="mt-2 flex flex-wrap items-center gap-3">
                                        <span class="text-[12.5px] text-[#c7d4e3]">Adviser: Ms. Grace Tolentino</span>
                                        <span class="h-1 w-1 rounded-full bg-white/30"></span>
                                        <span class="text-[12.5px] text-[#c7d4e3]">JHS Core</span>
                                        <span class="rounded-full bg-[#dcfce7] px-2.25 py-0.5 text-[10px] font-bold text-[#15803d]">2 / 45</span>
                                    </div>
                                </div>
                                <button @click="rosterOpen = false" title="Close roster" class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-white/25 bg-white/10 text-white hover:border-yellow-300 hover:bg-yellow-300/20 hover:text-yellow-300">
                                    <iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon>
                                </button>
                            </div>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <button class="flex items-center gap-1.75 rounded-lg border-none bg-[#f29c35] px-3.5 py-2 text-xs font-semibold text-[#eaeaea]"><iconify-icon icon="solar:document-text-bold" width="14"></iconify-icon>Export Class Roster (PDF)</button>
                                <button class="flex items-center gap-1.75 rounded-lg border border-white/28 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white"><iconify-icon icon="solar:clipboard-list-linear" width="14"></iconify-icon>Export DepEd SF1 (PDF)</button>
                                <button class="flex items-center gap-1.75 rounded-lg border border-white/28 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white"><iconify-icon icon="solar:checklist-minimalistic-linear" width="14"></iconify-icon>Export Attendance Sheet</button>
                                <button class="flex items-center gap-1.75 rounded-lg border border-white/28 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white"><iconify-icon icon="solar:pen-2-linear" width="14"></iconify-icon>Edit Section</button>
                            </div>
                        </div>
                        <div class="grid flex-none grid-cols-2 gap-3.5 border-b border-slate-200 bg-white px-6.5 py-4 dark:border-slate-800 dark:bg-slate-950 sm:grid-cols-4">
                            @foreach ([['label' => 'Enrolled', 'value' => 2, 'color' => '#0f172a'], ['label' => 'Male', 'value' => 1, 'color' => '#2563eb'], ['label' => 'Female', 'value' => 1, 'color' => '#db2777'], ['label' => 'Capacity left', 'value' => 43, 'color' => '#16a34a']] as $st)
                                <div>
                                    <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $st['label'] }}</div>
                                    <div class="mt-0.75 text-xl font-bold leading-none" style="color:{{ $st['color'] }}">{{ $st['value'] }}</div>
                                </div>
                            @endforeach
                        </div>
                        <div class="flex flex-none flex-wrap items-center gap-2.5 border-b border-slate-200 bg-white px-6.5 py-3 dark:border-slate-800 dark:bg-slate-950">
                            <div class="relative h-9 min-w-45 flex-1">
                                <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                <input x-model="rosterQuery" placeholder="Search student in this section" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] pl-8 pr-3 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </div>
                            <div class="flex gap-1.5">
                                @foreach ($rosterSorts as $f)
                                    <button @click="rosterSort = '{{ $f['label'] }}'" :class="rosterSort === '{{ $f['label'] }}' ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3 py-1.75 text-[11px] font-medium">{{ $f['label'] }}</button>
                                @endforeach
                            </div>
                            <div class="w-full text-[11px] leading-relaxed text-slate-400">DepEd order lists males alphabetically first, then females — the sequence required on SF1 and official class rosters.</div>
                        </div>
                        <div class="nsb flex-1 overflow-auto">
                            <table class="w-full min-w-165 border-collapse bg-white text-[12.5px] dark:bg-slate-900">
                                <thead>
                                    <tr class="sticky top-0 z-[2] border-b border-slate-200 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="w-11 px-6.5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">#</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Sex</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Enrollment status</th>
                                        <th class="px-6.5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Placement</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="border-b border-slate-200 bg-[#eff6ff] dark:border-slate-800">
                                        <td colspan="5" class="px-6.5 py-2">
                                            <div class="flex items-center gap-2.25">
                                                <iconify-icon icon="solar:men-bold" width="14" class="text-[#2563eb]"></iconify-icon>
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-[#2563eb]">Male</span>
                                                <span class="text-[11px] text-slate-400">{{ count($rosterMale) }}</span>
                                            </div>
                                        </td>
                                    </tr>
                                    @foreach ($rosterMale as $r)
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-6.5 py-3 font-semibold text-slate-300">{{ $r['no'] }}</td>
                                            <td class="px-3 py-3">
                                                <div @click="openProfile()" class="w-fit cursor-pointer font-medium uppercase tracking-wide text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300">{{ $r['name'] }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $r['sno'] }} &middot; LRN {{ $r['lrn'] }}</div>
                                            </td>
                                            <td class="px-3 py-3"><span class="rounded-full bg-[#eff6ff] px-2 py-0.5 text-[10px] font-bold text-[#2563eb]">M</span></td>
                                            <td class="px-3 py-3">
                                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.75 text-[10px] font-semibold" style="background:{{ $r['chipBg'] }};color:{{ $r['chipFg'] }}">
                                                    <span class="h-1.75 w-1.75 flex-none rounded-full" style="background:{{ $r['dot'] }}"></span>{{ $r['status'] }}
                                                </span>
                                            </td>
                                            <td class="px-6.5 py-3">
                                                <div class="flex justify-end gap-1.5">
                                                    <button class="flex h-7 items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-slate-200 px-2.5 text-[11px] font-semibold text-[#0d4c8f] dark:border-slate-700"><iconify-icon icon="solar:transfer-horizontal-linear" width="13"></iconify-icon>Move</button>
                                                    <button class="flex h-7 w-7 items-center justify-center rounded-[7px] border border-slate-200 text-slate-500 dark:border-slate-700"><iconify-icon icon="solar:undo-left-round-linear" width="13"></iconify-icon></button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    <tr class="border-b border-slate-200 bg-[#fdf2f8] dark:border-slate-800">
                                        <td colspan="5" class="px-6.5 py-2">
                                            <div class="flex items-center gap-2.25">
                                                <iconify-icon icon="solar:women-bold" width="14" class="text-[#db2777]"></iconify-icon>
                                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-[#db2777]">Female</span>
                                                <span class="text-[11px] text-slate-400">{{ count($rosterFemale) }}</span>
                                            </div>
                                        </td>
                                    </tr>
                                    @foreach ($rosterFemale as $r)
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-6.5 py-3 font-semibold text-slate-300">{{ $r['no'] }}</td>
                                            <td class="px-3 py-3">
                                                <div @click="openProfile()" class="w-fit cursor-pointer font-medium uppercase tracking-wide text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300">{{ $r['name'] }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $r['sno'] }} &middot; LRN {{ $r['lrn'] }}</div>
                                            </td>
                                            <td class="px-3 py-3"><span class="rounded-full bg-[#fdf2f8] px-2 py-0.5 text-[10px] font-bold text-[#db2777]">F</span></td>
                                            <td class="px-3 py-3">
                                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.75 text-[10px] font-semibold" style="background:{{ $r['chipBg'] }};color:{{ $r['chipFg'] }}">
                                                    <span class="h-1.75 w-1.75 flex-none rounded-full" style="background:{{ $r['dot'] }}"></span>{{ $r['status'] }}
                                                </span>
                                            </td>
                                            <td class="px-6.5 py-3">
                                                <div class="flex justify-end gap-1.5">
                                                    <button class="flex h-7 items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-slate-200 px-2.5 text-[11px] font-semibold text-[#0d4c8f] dark:border-slate-700"><iconify-icon icon="solar:transfer-horizontal-linear" width="13"></iconify-icon>Move</button>
                                                    <button class="flex h-7 w-7 items-center justify-center rounded-[7px] border border-slate-200 text-slate-500 dark:border-slate-700"><iconify-icon icon="solar:undo-left-round-linear" width="13"></iconify-icon></button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Student profile drawer (shared) --}}
                <div x-show="recOpen" x-cloak @click="closeRecord()" class="fixed inset-0 z-[220] flex justify-end bg-slate-900/55">
                    <div @click.stop class="flex h-full w-280 max-w-full flex-col bg-[#f8fafc] shadow-[-16px_0_48px_-12px_rgba(15,23,42,.35)] dark:bg-slate-900">
                        <div class="flex-none bg-gradient-to-br from-[#0a3a6e] to-[#0a2540] px-7 py-5.5">
                            <div class="flex items-start justify-between gap-5">
                                <div class="flex min-w-0 flex-1 items-start gap-4.5">
                                    <div class="flex h-23 w-19 flex-none flex-col items-center justify-center gap-1 rounded-[10px] border border-white/22 bg-white/12">
                                        <iconify-icon icon="solar:user-bold" width="26" class="text-white/55"></iconify-icon>
                                        <span class="text-[9.5px] text-white/50">2x2</span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-[22px] font-bold uppercase leading-snug tracking-wide text-white">Santos, Kyla Marie D.</div>
                                        <div class="mt-1 text-[12.5px] text-[#8fb3d9]">Student No. 2026-00412 &middot; LRN 136271090845</div>
                                        <div class="mt-0.5 text-xs text-[#8fb3d9]">Female &middot; Born Aug 02, 2013 (12 yrs)</div>
                                        <div class="mt-2.5 flex flex-wrap items-center gap-3.5">
                                            <span class="text-[13px] font-semibold text-slate-200">Grade 8 — St. Agnes</span>
                                            <span class="h-1 w-1 rounded-full bg-white/30"></span>
                                            <span class="text-[12.5px] text-[#c7d4e3]">Adviser: Ms. Grace Tolentino</span>
                                            <span class="h-1 w-1 rounded-full bg-white/30"></span>
                                            <span class="text-[12.5px] text-[#c7d4e3]">JHS Core</span>
                                        </div>
                                        <div class="mt-3 flex flex-wrap gap-1.75">
                                            <span class="rounded-full bg-[#fef2f2] px-2.5 py-0.75 text-[10.5px] font-bold text-[#b91c1c]">On Clearance Hold</span>
                                            <span class="rounded-full bg-[#fee2e2] px-2.5 py-0.75 text-[10.5px] font-bold text-[#b91c1c]">SF10 &middot; Locked</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex flex-none items-center gap-2.25">
                                    <button class="flex h-9 items-center gap-1.75 whitespace-nowrap rounded-lg border border-white/28 bg-white/10 px-3.75 text-[12.5px] font-semibold text-white"><iconify-icon icon="solar:printer-linear" width="15"></iconify-icon>Print Profile</button>
                                    <button class="flex h-9 items-center gap-1.75 whitespace-nowrap rounded-lg border border-white/28 bg-white/10 px-3.75 text-[12.5px] font-semibold text-white"><iconify-icon icon="solar:pen-2-bold" width="15"></iconify-icon>Edit Info</button>
                                    <template x-if="wdState === 'none'">
                                        <button @click="wdModalOpen = true" title="Initiate student withdrawal" class="flex h-9 items-center gap-1.75 whitespace-nowrap rounded-lg border border-red-300/55 bg-red-600/18 px-3.75 text-[12.5px] font-semibold text-red-200 hover:bg-red-600/32 hover:text-white">
                                            <iconify-icon icon="solar:forbidden-circle-linear" width="15"></iconify-icon>Initiate Withdrawal
                                        </button>
                                    </template>
                                    <button @click="closeRecord()" title="Close record" class="flex h-8 w-8 flex-none items-center justify-center rounded-lg border border-white/25 bg-white/12 text-white hover:border-yellow-300 hover:bg-yellow-300/20 hover:text-yellow-300">
                                        <iconify-icon icon="solar:close-circle-linear" width="16"></iconify-icon>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-none gap-1.5 border-b border-slate-200 bg-white px-7 dark:border-slate-800 dark:bg-slate-950">
                            @foreach (['Basic Information', 'Documents & Compliance', 'Academic History', 'Clearance & Audit'] as $ti => $tl)
                                <button @click="recTab = {{ $ti + 1 }}" :class="recTab === {{ $ti + 1 }} ? 'text-[#0d4c8f] border-[#0d4c8f]' : 'text-slate-400 border-transparent'" class="mx-2 border-b-[2.5px] bg-transparent px-1 py-3 text-[11.5px] font-semibold">{{ $tl }}</button>
                            @endforeach
                        </div>

                        <div class="nsb flex-1 overflow-y-auto px-7 pb-10 pt-6">

                            <template x-if="wdState !== 'none'">
                                <div class="mb-5 flex flex-col gap-4">
                                    <div class="rounded-xl border border-[#fecaca] bg-[#fef2f2] p-5">
                                        <div class="flex flex-wrap items-start justify-between gap-4">
                                            <div class="flex items-start gap-3">
                                                <iconify-icon icon="solar:forbidden-circle-bold" width="20" class="mt-0.5 flex-none text-[#dc2626]"></iconify-icon>
                                                <div>
                                                    <div class="text-sm font-bold tracking-wide text-[#dc2626]" x-text="wdState === 'final' ? 'Withdrawal Finalized' : 'Withdrawal In Progress'"></div>
                                                    <div class="mt-0.75 max-w-140 text-[11.5px] leading-relaxed text-slate-500">The learner record is never deleted. It stays in the master registry as a permanent record with a lifecycle status, and remains open for future document requests.</div>
                                                </div>
                                            </div>
                                            <button @click="wdState = 'none'" class="h-8 flex-none rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-slate-500">Cancel withdrawal</button>
                                        </div>
                                        <div class="mt-4 grid grid-cols-2 gap-3.5 border-t border-slate-300/40 pt-4 sm:grid-cols-4">
                                            @foreach ($wdBannerFields as $f)
                                                <div>
                                                    <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $f['label'] }}</div>
                                                    <div class="mt-0.75 text-[12.5px] font-medium text-slate-700">{{ $f['value'] }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                        <div class="mb-3.5 flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-2.25">
                                                <iconify-icon icon="solar:checklist-minimalistic-linear" width="17" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                                <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Multi-Office Clearance Router</div>
                                            </div>
                                            <span class="text-[11.5px] font-semibold text-slate-400">0/4 cleared</span>
                                        </div>
                                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                            @foreach ($wdClearanceList as $c)
                                                <button @click="wdState = 'final'" class="flex items-center gap-2.75 rounded-[10px] border border-slate-200 bg-white px-3.5 py-3 text-left hover:border-[#0d4c8f] dark:bg-slate-900">
                                                    <div class="flex h-4.5 w-4.5 flex-none items-center justify-center rounded-[5px]" style="background:{{ $c['boxBg'] }};border:1.5px solid {{ $c['boxBorder'] }}">
                                                        <iconify-icon icon="solar:check-read-linear" width="12" style="color:{{ $c['checkFg'] }}"></iconify-icon>
                                                    </div>
                                                    <div class="min-w-0 flex-1">
                                                        <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">{{ $c['label'] }}</div>
                                                        <div class="mt-0.5 text-[11px] text-slate-400">{{ $c['sub'] }}</div>
                                                    </div>
                                                    <span class="flex-none rounded-full px-2.25 py-0.5 text-[9.5px] font-bold" style="background:{{ $c['tagBg'] }};color:{{ $c['tagFg'] }}">{{ $c['statusLabel'] }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>

                                    <template x-if="wdState === 'final'">
                                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                            <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                                <div class="mb-3.25 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Document Release After Clearance</div>
                                                <div class="flex flex-col gap-2.25">
                                                    @foreach ($wdUnlocked as $d)
                                                        <div class="flex items-start gap-2.5 rounded-[9px] border p-2.75" style="border-color:{{ $d['border'] }};background:{{ $d['bg'] }}">
                                                            <iconify-icon icon="{{ $d['icon'] }}" width="15" class="mt-0.5 flex-none" style="color:{{ $d['fg'] }}"></iconify-icon>
                                                            <div class="min-w-0 flex-1">
                                                                <div class="text-xs font-semibold text-slate-700">{{ $d['doc'] }}</div>
                                                                <div class="mt-0.5 text-[10.5px] leading-snug text-slate-500">{{ $d['note'] }}</div>
                                                            </div>
                                                            <span class="flex-none text-[9.5px] font-bold" style="color:{{ $d['fg'] }}">{{ $d['tag'] }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                            <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                                <div class="mb-3.25 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Module State After Withdrawal</div>
                                                <div class="flex flex-col">
                                                    @foreach ($wdModuleEffects as $m)
                                                        <div class="flex items-center justify-between gap-3.5 border-b border-slate-100 py-2.25 dark:border-slate-800">
                                                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $m['module'] }}</span>
                                                            <span class="text-right text-[11.5px] text-slate-500">{{ $m['result'] }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <template x-if="recTab === 1">
                                <div class="flex flex-col gap-4.5">
                                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                        <div class="mb-4 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Personal Details</div>
                                        <div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                                            @foreach ($recPersonal as $f)
                                                <div>
                                                    <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $f['label'] }}</div>
                                                    <div class="mt-0.75 text-[13px] font-medium text-slate-700 dark:text-slate-300">{{ $f['value'] }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                        <div class="mb-4 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Program &amp; Enrollment Details</div>
                                        <div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                                            @foreach ($recProgram as $f)
                                                <div>
                                                    <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $f['label'] }}</div>
                                                    <div class="mt-0.75 text-[13px] font-medium text-slate-700 dark:text-slate-300">{{ $f['value'] }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                        <div class="mb-4 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Home Address</div>
                                        <div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                                            @foreach ($recAddress as $f)
                                                <div>
                                                    <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $f['label'] }}</div>
                                                    <div class="mt-0.75 text-[13px] font-medium text-slate-700 dark:text-slate-300">{{ $f['value'] }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 gap-4.5 lg:grid-cols-2">
                                        @foreach ($recParents as $p)
                                            <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                                <div class="mb-4 flex items-center gap-2.25">
                                                    <iconify-icon icon="{{ $p['icon'] }}" width="16" class="text-[#0d4c8f]"></iconify-icon>
                                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">{{ $p['title'] }}</div>
                                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold" style="background:{{ $p['tagBg'] }};color:{{ $p['tagFg'] }}">{{ $p['tag'] }}</span>
                                                </div>
                                                <div class="grid grid-cols-1 gap-x-5 gap-y-3.5 sm:grid-cols-2">
                                                    @foreach ($p['fields'] as $f)
                                                        <div>
                                                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $f['label'] }}</div>
                                                            <div class="mt-0.75 text-[12.5px] font-medium text-slate-700 dark:text-slate-300">{{ $f['value'] }}</div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                        <div class="mb-4 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Previous Academic Background</div>
                                        <div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
                                            @foreach ($recBackground as $f)
                                                <div>
                                                    <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $f['label'] }}</div>
                                                    <div class="mt-0.75 text-[13px] font-medium text-slate-700 dark:text-slate-300">{{ $f['value'] }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template x-if="recTab === 2">
                                <div class="flex flex-col gap-4.5">
                                    <div class="flex items-center gap-3.5 rounded-xl border border-[#fde68a] bg-[#fffbeb] p-5">
                                        <div class="flex h-9.5 w-9.5 flex-none items-center justify-center rounded-[9px] bg-[#fef3c7]">
                                            <iconify-icon icon="solar:lock-keyhole-minimalistic-bold" width="19" class="text-[#d97706]"></iconify-icon>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[13px] font-semibold text-slate-900">Affidavit of Undertaking active</div>
                                            <div class="mt-0.75 text-xs text-slate-500">Missing <strong class="text-[#b91c1c]">SF10 / Form 137</strong> &middot; deadline Sep 30, 2026 &middot; requested from St. Joseph Academy</div>
                                        </div>
                                        <button class="flex-none rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white">Upload &amp; Make Official</button>
                                    </div>
                                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                        <div class="border-b border-slate-100 px-5.5 py-4 text-[13px] font-semibold text-slate-900 dark:border-slate-800 dark:text-slate-100">Document Checklist</div>
                                        <div class="nsb overflow-x-auto">
                                        <table class="w-full min-w-125 border-collapse text-[12.5px]">
                                            <thead>
                                                <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                                    <th class="px-5.5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Requirement</th>
                                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Scan</th>
                                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Hard copy</th>
                                                    <th class="px-5.5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Received</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($recChecklist as $d)
                                                    <tr class="border-b border-slate-100 dark:border-slate-800">
                                                        <td class="px-5.5 py-3 font-medium text-slate-700 dark:text-slate-300">{{ $d['name'] }}</td>
                                                        <td class="px-3 py-3"><span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $d['scanBg'] }};color:{{ $d['scanFg'] }}">{{ $d['scan'] }}</span></td>
                                                        <td class="px-3 py-3"><span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $d['hardBg'] }};color:{{ $d['hardFg'] }}">{{ $d['hard'] }}</span></td>
                                                        <td class="px-5.5 py-3 text-right text-slate-400">{{ $d['date'] }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template x-if="recTab === 3">
                                <div class="flex flex-col gap-4.5">
                                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                        <div class="border-b border-slate-100 px-5.5 py-4 text-[13px] font-semibold text-slate-900 dark:border-slate-800 dark:text-slate-100">Year-by-Year Academic History</div>
                                        <div class="nsb overflow-x-auto">
                                        <table class="w-full min-w-140 border-collapse text-[12.5px]">
                                            <thead>
                                                <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                                    <th class="px-5.5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">School year</th>
                                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Level / Section</th>
                                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">School</th>
                                                    <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Average</th>
                                                    <th class="px-5.5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Result</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($recHistory as $h)
                                                    <tr class="border-b border-slate-100 dark:border-slate-800">
                                                        <td class="px-5.5 py-3 font-medium text-slate-700 dark:text-slate-300">{{ $h['sy'] }}</td>
                                                        <td class="px-3 py-3 text-slate-500">{{ $h['level'] }}</td>
                                                        <td class="px-3 py-3 text-slate-500">{{ $h['school'] }}</td>
                                                        <td class="px-3 py-3 font-semibold text-slate-900 dark:text-slate-100">{{ $h['avg'] }}</td>
                                                        <td class="px-5.5 py-3 text-right"><span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $h['chipBg'] }};color:{{ $h['chipFg'] }}">{{ $h['result'] }}</span></td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                        </div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                        <div class="mb-4 text-[13px] font-semibold text-slate-900 dark:text-slate-100">SF10 / Form 137 Log</div>
                                        <div class="flex flex-col gap-3">
                                            @foreach ($recSfLog as $l)
                                                <div class="flex items-start gap-3">
                                                    <span class="mt-1.25 h-2.25 w-2.25 flex-none rounded-full" style="background:{{ $l['color'] }}"></span>
                                                    <div class="min-w-0 flex-1">
                                                        <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-300">{{ $l['text'] }}</div>
                                                        <div class="mt-0.5 text-[11px] text-slate-400">{{ $l['meta'] }}</div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template x-if="recTab === 4">
                                <div class="flex flex-col gap-4.5">
                                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                        <div class="mb-4 text-[13px] font-semibold text-slate-900 dark:text-slate-100">End-of-Year Clearance</div>
                                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            @foreach ($recClearance as $c)
                                                <div class="flex items-start gap-3 rounded-[10px] border p-3.5" style="border-color:{{ $c['border'] }};background:{{ $c['bg'] }}">
                                                    <iconify-icon icon="{{ $c['icon'] }}" width="17" class="mt-0.5 flex-none" style="color:{{ $c['fg'] }}"></iconify-icon>
                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex items-center gap-2">
                                                            <span class="text-[12.5px] font-semibold text-slate-700">{{ $c['dept'] }}</span>
                                                            <span class="rounded-full px-1.75 py-0.5 text-[9px] font-bold tracking-wide" style="background:{{ $c['tagBg'] }};color:{{ $c['fg'] }}">{{ $c['status'] }}</span>
                                                        </div>
                                                        <div class="mt-0.75 text-[11px] font-medium" style="color:{{ $c['noteFg'] ?? '#64748b' }}">{{ $c['note'] }}</div>
                                                        <div class="mt-0.5 text-[10.5px] text-slate-400">{{ $c['signoff'] }}</div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                        <div class="mb-4 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Record Audit Trail</div>
                                        <div class="ml-3.25 flex flex-col border-l-2 border-slate-100 pl-5.5 dark:border-slate-800">
                                            @foreach ($recAudit as $a)
                                                <div class="relative pb-4.5 pt-1">
                                                    <span class="absolute -left-8.75 top-0.5 flex h-6.5 w-6.5 items-center justify-center rounded-lg border-2 border-[#f8fafc]" style="background:{{ $a['tint'] }}">
                                                        <iconify-icon icon="{{ $a['icon'] }}" width="13" style="color:{{ $a['fg'] }}"></iconify-icon>
                                                    </span>
                                                    <div class="text-[12.5px] font-medium leading-snug text-slate-700 dark:text-slate-300">{{ $a['text'] }}</div>
                                                    <div class="mt-0.5 text-[11px] text-slate-400">{{ $a['meta'] }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- ================= CLEARANCE ================= --}}
                <div x-show="activeTab === 'clearance'">
                    <div class="mb-5.5 grid grid-cols-1 gap-4 sm:grid-cols-3">
                        @foreach ($deptTally as $d)
                            <div class="rounded-[10px] border border-slate-200 bg-white px-4.5 py-4 dark:border-slate-800 dark:bg-slate-900">
                                <div class="mb-3 flex items-center gap-2.25">
                                    <iconify-icon icon="{{ $d['icon'] }}" width="16" class="flex-none text-[#0d4c8f]"></iconify-icon>
                                    <span title="{{ $d['label'] }}" class="min-w-0 flex-1 truncate text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">{{ $d['label'] }}</span>
                                    <span class="text-[11.5px] font-bold text-slate-900 dark:text-slate-100">{{ $d['ratio'] }}</span>
                                </div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div class="h-1.5 rounded-full" style="width:{{ $d['pct'] }};background:{{ $d['color'] }}"></div>
                                </div>
                                <div class="mt-2.25 text-[10.5px] text-slate-400">{{ $d['officer'] }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-wrap items-center justify-between gap-3.5 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="min-w-55 flex-1">
                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Clearance matrix</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">&#9679; cleared &middot; &#9675; awaiting sign-off &middot; &#9888; on hold — hover a mark for detail, click to toggle</div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="relative h-9 w-55 flex-none">
                                    <input x-model="clearanceQuery" placeholder="Search learner or section..." class="h-full w-full rounded-lg border border-slate-200 py-0 pl-2.75 pr-8 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    <iconify-icon icon="solar:magnifer-linear" width="15" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                </div>
                                <select x-model="clearanceSection" class="h-9 flex-none rounded-lg border border-slate-200 px-2.5 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    @foreach ($sectionOptions as $opt)
                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                    @endforeach
                                </select>
                                @foreach ($clearanceStateFilters as $f)
                                    <button @click="clearanceStateFilter = '{{ $f['label'] }}'" :class="clearanceStateFilter === '{{ $f['label'] }}' ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3 py-1.75 text-[11.5px] font-semibold">{{ $f['label'] }}</button>
                                @endforeach
                            </div>
                        </div>
                        <div class="nsb overflow-x-auto">
                            <table class="w-full min-w-215 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                        @foreach ($deptCols as $c)
                                            <th title="{{ $c['officer'] }}" class="h-11.5 w-21.5 px-1 py-2.5 text-center text-[9.5px] font-semibold uppercase tracking-wide text-slate-400">{{ $c['label'] }}</th>
                                        @endforeach
                                        <th class="px-5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Overall</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($clearanceRows as $r)
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5 py-3">
                                                <div @click="openProfile()" class="w-fit cursor-pointer font-medium uppercase tracking-wide text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300">{{ $r['name'] }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $r['section'] }}</div>
                                            </td>
                                            @foreach ($r['marks'] as $mi => $mark)
                                                <td class="px-1 py-3 text-center">
                                                    <button title="{{ $deptCols[$mi]['label'] }} ({{ $deptCols[$mi]['officer'] }}) — {{ $mark === '●' ? 'cleared' : ($mark === '⚠' ? 'on hold' : 'awaiting sign-off') }}" class="h-6.5 w-6.5 rounded-[7px] border-none bg-transparent p-0 text-sm" style="color:{{ $mark === '●' ? '#16a34a' : ($mark === '⚠' ? '#dc2626' : '#cbd5e1') }}">{{ $mark }}</button>
                                                </td>
                                            @endforeach
                                            <td class="px-5 py-3 text-right">
                                                <div class="inline-flex items-center gap-2.5">
                                                    <span class="block h-1.5 w-14 flex-none overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                                        <span class="block h-1.5 rounded-full" style="width:{{ $r['pct'] }};background:{{ $r['barColor'] }}"></span>
                                                    </span>
                                                    <span class="text-[11px] tabular-nums text-slate-500">{{ $r['progress'] }}</span>
                                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold" style="background:{{ $r['stateBg'] }};color:{{ $r['stateFg'] }}">{{ $r['state'] }}</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- ================= DOCUMENT REQUESTS ================= --}}
                <div x-show="activeTab === 'requests'" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex gap-1.5 border-b border-slate-200 px-5.5 dark:border-slate-800">
                        @foreach ($reqTabs as $ti => $tl)
                            <button @click="reqTab = {{ $ti }}" :class="reqTab === {{ $ti }} ? 'text-[#0d4c8f] border-[#0d4c8f]' : 'text-slate-400 border-transparent'" class="mx-2 border-b-[2.5px] bg-transparent px-1 py-3.5 text-xs font-semibold">{{ $tl }}</button>
                        @endforeach
                    </div>

                    {{-- Tab 0: Learner Requests --}}
                    <template x-if="reqTab === 0">
                        <div>
                            <div class="relative flex flex-wrap items-center justify-between gap-3.5 border-b border-slate-100 px-5.5 py-4 dark:border-slate-800">
                                <div class="min-w-65 flex-1 text-[11.5px] leading-relaxed text-slate-500">Requests submitted through the parent/student portal. Documents release automatically once clearance is settled — or a Registrar can override.</div>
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
                            <table class="w-full min-w-170 border-collapse text-[12.5px]">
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
                                                <div class="font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300" x-text="r.learner"></div>
                                                <div class="text-[11px] text-slate-400" x-text="r.sub"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-600 dark:text-slate-400" x-text="r.doc"></td>
                                            <td class="whitespace-nowrap px-3 py-3 text-slate-500" x-text="r.dateReq"></td>
                                            <td class="px-3 py-3">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <span class="h-1.75 w-1.75 flex-none rounded-full" :style="{ background: lrqStatus(r).dot }"></span>
                                                    <span class="font-semibold" :style="{ color: lrqStatus(r).fg }" x-text="lrqStatus(r).label"></span>
                                                </div>
                                                <div class="mt-0.5 text-[11px] text-slate-400" x-text="lrqStatus(r).sub"></div>
                                            </td>
                                            <td class="px-5.5 py-3 text-right">
                                                <div class="flex flex-col items-end gap-1.5">
                                                    <template x-if="!r.processed && !r.cleared">
                                                        <div class="flex flex-col items-end gap-1.5">
                                                            <button @click="openLrqHolds(r.id)" class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-[#fecaca] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#dc2626] dark:bg-slate-800"><iconify-icon icon="solar:danger-triangle-bold" width="12"></iconify-icon>View Holds</button>
                                                            <button @click="openLrqOverride(r.id)" class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-[#bfdbfe] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] dark:bg-slate-800"><iconify-icon icon="solar:shield-check-bold" width="12"></iconify-icon>Override &amp; Issue</button>
                                                            <button @click="openLrqNotify(r.id)" class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:chat-round-dots-bold" width="12"></iconify-icon>Notify Parent</button>
                                                        </div>
                                                    </template>
                                                    <template x-if="!r.processed && r.cleared">
                                                        <button @click="openLrqRelease(r.id)" class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-[#bbf7d0] bg-white px-2.5 py-1.5 text-[11px] font-bold text-[#16a34a] dark:bg-slate-800"><iconify-icon icon="solar:inbox-out-bold" width="12"></iconify-icon>Release Document</button>
                                                    </template>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            </div>
                        </div>
                    </template>

                    {{-- Tab 1: Outbound --}}
                    <template x-if="reqTab === 1">
                        <div>
                            <div class="relative flex flex-wrap items-center justify-between gap-3.5 border-b border-slate-100 px-5.5 py-4 dark:border-slate-800">
                                <div class="min-w-55 flex-1 text-[11.5px] leading-relaxed text-slate-500">Chasing these records is what keeps learners Temporarily Enrolled. Every follow-up is logged with date and outcome.</div>
                                <div class="flex flex-none items-center gap-2.5">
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
                                                <div class="text-[11px] text-slate-400" x-text="o.level"></div>
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="text-slate-600 dark:text-slate-400" x-text="o.school"></div>
                                                <div class="text-[11px] text-slate-400" x-text="o.contact"></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="o.doc"></td>
                                            <td class="px-3 py-3">
                                                <div class="font-semibold" :style="{ color: o.nextFollowFg }" x-text="o.nextFollow"></div>
                                                <div class="text-[11px] text-slate-400">sent <span x-text="o.requested"></span> &middot; <span x-text="o.days"></span></div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500" x-text="o.follows + '×'"></td>
                                            <td class="px-5.5 py-3 text-right">
                                                <div class="inline-flex items-center gap-2">
                                                    <span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" :style="{ background: o.chipBg, color: o.chipFg }" x-text="o.state"></span>
                                                    <template x-if="!o.received">
                                                        <div class="inline-flex items-center gap-2">
                                                            <button @click="openEmailDrawer(o.id)" class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:letter-bold" width="12"></iconify-icon>Follow up</button>
                                                            <button @click="openConfirmReceive(o.id)" class="flex items-center gap-1.25 rounded-[7px] border border-[#bbf7d0] bg-white px-2.5 py-1.5 text-[11px] font-bold text-[#16a34a] dark:bg-slate-800"><iconify-icon icon="solar:inbox-in-linear" width="12"></iconify-icon>Mark received</button>
                                                        </div>
                                                    </template>
                                                    <template x-if="o.received">
                                                        <button @click="openEmailDrawer(o.id)" class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] dark:bg-slate-800"><iconify-icon icon="solar:file-check-linear" width="12"></iconify-icon><span x-text="o.attachedLabel"></span></button>
                                                    </template>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            </div>
                        </div>
                    </template>

                    {{-- Tab 2: Inbound --}}
                    <template x-if="reqTab === 2">
                        <div class="px-5.5 py-5">
                            <div class="relative mb-3.5 flex flex-wrap items-center justify-between gap-3.5">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <template x-for="f in inboundFilters" :key="f.key">
                                        <button @click="inboundFilter = f.key" :style="{ borderColor: inboundFilter === f.key ? '#0d4c8f' : '#e2e8f0', background: inboundFilter === f.key ? '#0d4c8f' : '#fff', color: inboundFilter === f.key ? '#fff' : '#64748b' }" class="flex h-8 items-center gap-1.5 whitespace-nowrap rounded-lg border px-3 text-[11.5px] font-semibold"><span x-text="f.label"></span><span class="opacity-65" x-text="f.count"></span></button>
                                    </template>
                                    <button @click="toggleDocMatrix()" @mouseenter="docMatrixHover = true" @mouseleave="docMatrixHover = false" title="Document Access Matrix" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-[#0d4c8f] dark:bg-slate-800">
                                        <iconify-icon icon="solar:question-circle-bold" width="17"></iconify-icon>
                                    </button>
                                </div>
                                <button @click="openLogInbound()" class="flex flex-none items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white"><iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>Log Inbound Request</button>
                                <x-registrar-doc-matrix :school-to-school="true" />
                            </div>
                            <div class="flex flex-col gap-2.75">
                                <template x-for="i in inboundRows" :key="i.key">
                                    <div class="flex flex-wrap items-start gap-4 rounded-[10px] border border-slate-200 p-4 dark:border-slate-800">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2.25">
                                                <span class="text-[13px] font-semibold uppercase tracking-wide text-slate-700 dark:text-slate-300" x-text="i.learner"></span>
                                                <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold" :style="{ background: i.chipBg, color: i.chipFg }" x-text="i.state"></span>
                                            </div>
                                            <div class="mt-0.75 text-[11.5px] text-slate-400"><span x-text="i.doc"></span> &middot; requested by <span x-text="i.school"></span> &middot; received <span x-text="i.received"></span></div>
                                            <div class="mt-1 text-[11.5px] font-medium" :style="{ color: i.whyFg }" x-text="i.why"></div>
                                            <template x-if="i.releasedNote">
                                                <div class="mt-1 text-[11.5px] font-medium text-[#16a34a]" x-text="i.releasedNote"></div>
                                            </template>
                                        </div>
                                        <button @click="onInboundAction(i)" :disabled="i.released" class="flex-none whitespace-nowrap rounded-lg border px-3.5 py-2.25 text-xs font-semibold" :style="{ borderColor: i.btnBorder, background: i.btnBg, color: i.btnFg }" x-text="i.btnLabel"></button>
                                    </div>
                                </template>
                                <template x-if="inboundEmpty">
                                    <div class="py-6 text-center text-[12.5px] text-slate-400">No requests in this view.</div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Send reminder modal --}}
                <div x-show="reminderConfirmOpen" x-cloak @click="reminderConfirmOpen = false" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="flex max-h-full w-130 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dbeafe]"><iconify-icon icon="solar:letter-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Send document reminder</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">{{ count($reminderRecipients) }} parent(s) will be notified via portal and email</div>
                            </div>
                        </div>
                        <div class="nsb flex flex-1 flex-col gap-2.5 overflow-y-auto px-5.5 py-4">
                            @foreach ($reminderRecipients as $r)
                                <div class="rounded-[9px] border border-slate-200 p-2.75 dark:border-slate-800">
                                    <div class="text-[12.5px] font-semibold uppercase tracking-wide text-slate-700 dark:text-slate-300">{{ $r['name'] }}</div>
                                    <div class="mt-0.5 text-[11px] text-slate-400">{{ $r['section'] }}</div>
                                    <div class="mt-1.25 text-[11px] text-slate-500">{{ $r['guardian'] }} &middot; {{ $r['contactLine'] }}</div>
                                    <div class="mt-1.5 text-[11.5px] leading-relaxed text-slate-600">"Your document, <strong class="text-slate-700">{{ $r['missing'] }}</strong>, is still needed to complete official enrollment for {{ $r['name'] }}."</div>
                                </div>
                            @endforeach
                            <div class="mt-1">
                                <label class="text-[11px] font-bold uppercase tracking-wide text-slate-400">Add general note (appended to every message)</label>
                                <textarea placeholder="e.g. Please submit to Room 102 by Friday" class="mt-1.5 box-border min-h-13 w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="reminderConfirmOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="reminderConfirmOpen = false" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-bold text-white">Send Reminders</button>
                        </div>
                    </div>
                </div>

                {{-- Learner request: View Holds modal --}}
                <div x-show="lrqHoldsOpen" x-cloak @click="lrqHoldsOpen = null" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <template x-if="lrqHoldsOpen">
                            <div>
                                <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                                    <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fee2e2]"><iconify-icon icon="solar:danger-triangle-bold" width="18" class="text-[#dc2626]"></iconify-icon></div>
                                    <div>
                                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Holds on this request</div>
                                        <div class="mt-0.5 text-[11.5px] text-slate-400"><span x-text="lrqFind(lrqHoldsOpen)?.learner"></span> &middot; <span x-text="lrqFind(lrqHoldsOpen)?.doc"></span></div>
                                    </div>
                                </div>
                                <div class="flex flex-col gap-2.5 px-5 py-4">
                                    <template x-for="h in (lrqFind(lrqHoldsOpen)?.holds || [])" :key="h.label">
                                        <div class="flex items-center gap-2.5 rounded-lg border border-slate-200 p-2.75 dark:border-slate-700">
                                            <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold" :class="h.category === 'Records' ? 'bg-[#fef3c7] text-[#a16207]' : 'bg-[#fee2e2] text-[#b91c1c]'" x-text="h.category"></span>
                                            <span class="text-[12.5px] text-slate-700 dark:text-slate-300" x-text="h.label"></span>
                                        </div>
                                    </template>
                                    <div class="text-[11px] leading-relaxed text-slate-400">Release is blocked until every hold above clears — or a Registrar overrides with a reason on file.</div>
                                </div>
                                <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                                    <button @click="lrqHoldsOpen = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Close</button>
                                    <button @click="openLrqOverrideFromHolds()" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Override &amp; Issue</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Learner request: Override & Issue modal --}}
                <div x-show="lrqOverrideOpen" x-cloak @click="lrqOverrideOpen = null" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#eff6ff]"><iconify-icon icon="solar:shield-check-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Override &amp; Issue</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400"><span x-text="lrqFind(lrqOverrideOpen)?.learner"></span> &middot; <span x-text="lrqFind(lrqOverrideOpen)?.doc"></span></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2.5 px-5 py-4">
                            <div class="rounded-lg border border-[#fecaca] bg-[#fef2f2] px-2.75 py-2 text-[11px] leading-relaxed text-[#b91c1c]">This bypasses outstanding clearance holds. The override is permanently logged to the Audit Log with your name.</div>
                            <div>
                                <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Reason for override (required)</label>
                                <textarea x-model="lrqOverrideReason" placeholder="e.g. Cashier confirmed balance settled in cash, awaiting system update" class="mt-1.5 box-border min-h-20 w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="lrqOverrideOpen = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="confirmLrqOverride()" :disabled="!lrqOverrideReason.trim()" :class="lrqOverrideReason.trim() ? 'opacity-100' : 'opacity-50'" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Confirm Override</button>
                        </div>
                    </div>
                </div>

                {{-- Learner request: Notify Parent modal --}}
                <div x-show="lrqNotifyOpen" x-cloak @click="lrqNotifyOpen = null" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#f1f5f9]"><iconify-icon icon="solar:chat-round-dots-bold" width="18" class="text-slate-500"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Notify Parent</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Parent/Guardian of <span x-text="lrqFind(lrqNotifyOpen)?.learner"></span></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2.5 px-5 py-4">
                            <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">SMS message</label>
                            <textarea x-model="lrqNotifyMessage" class="box-border min-h-24 w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="lrqNotifyOpen = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="confirmLrqNotify()" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Send SMS</button>
                        </div>
                    </div>
                </div>

                {{-- Learner request: Release Document modal --}}
                <div x-show="lrqReleaseOpen" x-cloak @click="lrqReleaseOpen = null" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-105 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dcfce7]"><iconify-icon icon="solar:inbox-out-bold" width="18" class="text-[#16a34a]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Release Document</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400"><span x-text="lrqFind(lrqReleaseOpen)?.learner"></span> &middot; <span x-text="lrqFind(lrqReleaseOpen)?.doc"></span></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2.5 px-5 py-4">
                            <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Release to</label>
                            <select x-model="lrqReleaseTo" class="h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <option>Student</option>
                                <option>Parent/Guardian</option>
                                <option>Authorized Representative</option>
                            </select>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="lrqReleaseOpen = null" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="confirmLrqRelease()" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Confirm Release</button>
                        </div>
                    </div>
                </div>

                {{-- New outbound request modal --}}
                <div x-show="newOutboundOpen" x-cloak @click="newOutboundOpen = false" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="nsb flex max-h-full w-130 max-w-full flex-col overflow-y-auto rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#eff6ff]"><iconify-icon icon="solar:add-circle-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">New outbound request</div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5.5 py-4">
                            <div>
                                <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Learner</label>
                                <select x-model="noLearner" class="mt-1.5 h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    @foreach ($lrqLearnerOptions as $n)
                                        <option value="{{ $n }}">{{ $n }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="grid grid-cols-1 gap-2.75 sm:grid-cols-2">
                                <div>
                                    <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Reason</label>
                                    <select x-model="noReason" class="mt-1.5 h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        <option>Transfer in</option>
                                        <option>Transfer out</option>
                                        <option>Scholarship</option>
                                        <option>Evaluation</option>
                                        <option>Other</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Via</label>
                                    <select x-model="noVia" @change="onNoSchoolInput()" class="mt-1.5 h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        <option>Email</option>
                                        <option>Courier / LBC</option>
                                        <option>Hand-carry</option>
                                        <option>DepEd LIS (manual tracking)</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">School</label>
                                <input x-model="noSchool" @input="onNoSchoolInput()" list="school-directory-options" placeholder="Type or pick a school" class="mt-1.5 w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <datalist id="school-directory-options">
                                    @foreach ($schoolDirectory as $sd)
                                        <option value="{{ $sd['name'] }}"></option>
                                    @endforeach
                                </datalist>
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400" x-text="noRecipientLabel"></label>
                                <input x-model="noContact" :placeholder="noRecipientPlaceholder" class="mt-1.5 w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <div x-show="noAutofilled" class="mt-1 text-[10.5px] text-[#16a34a]">Auto-filled from the school directory</div>
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Documents requested</label>
                                <div class="mt-1.5 flex flex-col gap-1.5">
                                    @foreach ($outboundDocOptions as $doc)
                                        <button type="button" @click="toggleNoDoc('{{ $doc }}')" :class="noDocs['{{ $doc }}'] ? 'bg-[#eff6ff] border-[#bfdbfe]' : 'bg-white border-slate-200'" class="flex items-center gap-2.25 rounded-lg border px-3 py-2 text-left dark:bg-slate-800">
                                            <iconify-icon :icon="noDocs['{{ $doc }}'] ? 'solar:check-square-bold' : 'solar:stop-linear'" width="15" :style="{ color: noDocs['{{ $doc }}'] ? '#0d4c8f' : '#cbd5e1' }"></iconify-icon>
                                            <span class="text-xs text-slate-700 dark:text-slate-300">{{ $doc }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="flex flex-col gap-1.5">
                                <button type="button" @click="toggleNoOpt('letter')" class="flex items-center gap-2.25 text-left">
                                    <iconify-icon :icon="noOpts.letter ? 'solar:check-square-bold' : 'solar:stop-linear'" width="15" :style="{ color: noOpts.letter ? '#0d4c8f' : '#cbd5e1' }"></iconify-icon>
                                    <span class="text-xs text-slate-700 dark:text-slate-300">Generate official request letter</span>
                                </button>
                                <button type="button" @click="toggleNoOpt('cert')" class="flex items-center gap-2.25 text-left">
                                    <iconify-icon :icon="noOpts.cert ? 'solar:check-square-bold' : 'solar:stop-linear'" width="15" :style="{ color: noOpts.cert ? '#0d4c8f' : '#cbd5e1' }"></iconify-icon>
                                    <span class="text-xs text-slate-700 dark:text-slate-300">Generate enrollment certification</span>
                                </button>
                                <button type="button" @click="toggleNoOpt('gmail')" class="flex items-center gap-2.25 text-left">
                                    <iconify-icon :icon="noOpts.gmail ? 'solar:check-square-bold' : 'solar:stop-linear'" width="15" :style="{ color: noOpts.gmail ? '#0d4c8f' : '#cbd5e1' }"></iconify-icon>
                                    <span class="text-xs text-slate-700 dark:text-slate-300">Open the email draft after creation</span>
                                </button>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="newOutboundOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="createNewOutbound()" :disabled="!noValid" :class="noValid ? 'opacity-100' : 'opacity-50'" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white" x-text="noSubmitLabel"></button>
                        </div>
                    </div>
                </div>

                {{-- Outbound follow-up / email drawer --}}
                <div x-show="emailDrawerOf" x-cloak @click="closeEmailDrawer()" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="nsb flex max-h-full w-130 max-w-full flex-col overflow-y-auto rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dbeafe]"><iconify-icon icon="solar:letter-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100" x-text="emailData.subject"></div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="emailData.school + ' · ' + emailData.contact"></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3 px-5.5 py-4">
                            <div>
                                <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Request letter</label>
                                <textarea x-model="emailBody" class="mt-1.5 box-border min-h-40 w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-xs leading-relaxed text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            </div>
                            <div class="flex items-center gap-2.25">
                                <a :href="gmailHref" target="_blank" class="flex items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white"><iconify-icon icon="solar:letter-bold" width="14"></iconify-icon>Open in Gmail</a>
                                <button @click="copyEmail()" class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2.25 text-xs font-semibold text-slate-600 dark:bg-slate-800">
                                    <iconify-icon :icon="copyJustDone ? 'solar:check-circle-bold' : 'solar:copy-linear'" width="14"></iconify-icon><span x-text="copyJustDone ? 'Copied' : 'Copy email'"></span>
                                </button>
                            </div>
                            <div class="border-t border-slate-100 pt-3 dark:border-slate-800">
                                <div class="mb-2 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Follow-up timeline</div>
                                <div class="flex flex-col gap-2">
                                    <template x-for="(ev, i) in emailTimeline" :key="i">
                                        <div class="flex items-start gap-2.25">
                                            <span class="mt-1 h-1.75 w-1.75 flex-none rounded-full" :style="{ background: ev.dot }"></span>
                                            <div class="text-[11.5px] text-slate-600 dark:text-slate-400"><span x-text="ev.label"></span> &middot; <span class="text-slate-400" x-text="ev.date"></span></div>
                                        </div>
                                    </template>
                                </div>
                                <div class="mt-2.5 flex items-center gap-2">
                                    <input x-model="followupNote" @keydown.enter="logFollowup()" placeholder="Log a manual follow-up…" class="flex-1 rounded-lg border border-slate-200 px-2.75 py-1.75 text-[11.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800">
                                    <button @click="logFollowup()" class="flex-none rounded-lg border border-slate-200 bg-white px-2.75 py-1.75 text-[11px] font-semibold text-slate-600 dark:bg-slate-800">Log</button>
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="closeEmailDrawer()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Close</button>
                        </div>
                    </div>
                </div>

                {{-- Outbound: Mark received modal --}}
                <div x-show="confirmReceiveOf" x-cloak @click="closeConfirmReceive()" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dbeafe]"><iconify-icon icon="solar:inbox-in-linear" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Mark Received</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400"><span x-text="confirmReceiveRow.learner"></span> &middot; <span x-text="confirmReceiveRow.doc"></span></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <div @dragover="onRecvDrop ? $event.preventDefault() : null" @dragover.prevent="recvDragOver = true" @dragleave.prevent="recvDragOver = false" @drop="onRecvDrop($event)" :class="recvFile ? 'border-[#bbf7d0] bg-[#f0fdf4]' : (recvDragOver ? 'border-[#0d4c8f] bg-[#eff6ff]' : 'border-slate-300 bg-[#f8fafc]')" class="relative rounded-lg border-[1.5px] border-dashed p-3.5 text-center dark:border-slate-600 dark:bg-slate-800">
                                <input type="file" @change="onRecvFile($event)" class="absolute inset-0 cursor-pointer opacity-0">
                                <iconify-icon :icon="recvFile ? 'solar:file-check-bold' : 'solar:cloud-upload-bold'" width="20" :style="{ color: recvFile ? '#16a34a' : '#94a3b8' }"></iconify-icon>
                                <div class="mt-1 text-[11.5px] text-slate-600 dark:text-slate-400" x-text="recvFile ? recvFile.name : 'Drag & drop or click to upload'"></div>
                                <button x-show="recvFile" @click="clearRecvFile($event)" class="relative z-10 mt-1 text-[10.5px] font-semibold text-[#dc2626]">Remove</button>
                            </div>
                            <div class="text-[11px] leading-relaxed text-slate-400">Logging receipt marks this document as complete and converts the student to <strong class="text-slate-700">Officially Enrolled</strong>.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="closeConfirmReceive()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="doConfirmReceive()" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white" x-text="recvFile ? 'Confirm & Save' : 'Confirm'"></button>
                        </div>
                    </div>
                </div>

                {{-- Inbound: Log Inbound Request modal --}}
                <div x-show="logInboundOpen" x-cloak @click="logInboundOpen = false" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#eff6ff]"><iconify-icon icon="solar:add-circle-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Log Inbound Request</div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5.5 py-4">
                            <div>
                                <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Learner</label>
                                <input x-model="liLearner" list="li-learner-options" placeholder="Type or pick a learner" class="mt-1.5 w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <datalist id="li-learner-options">
                                    @foreach ($lrqLearnerOptions as $n)
                                        <option value="{{ $n }}"></option>
                                    @endforeach
                                </datalist>
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Requested by (school)</label>
                                <input x-model="liSchool" placeholder="e.g. St. Jerome Academy" class="mt-1.5 w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Date received</label>
                                <input type="date" x-model="liDate" class="mt-1.5 w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Documents requested</label>
                                <div class="mt-1.5 flex flex-col gap-1.5">
                                    @foreach (['SF10 / Form 137', 'Good Moral Certificate', 'Diploma Copy'] as $doc)
                                        <button type="button" @click="toggleLiDoc('{{ $doc }}')" :class="liDocs['{{ $doc }}'] ? 'bg-[#eff6ff] border-[#bfdbfe]' : 'bg-white border-slate-200'" class="flex items-center gap-2.25 rounded-lg border px-3 py-2 text-left dark:bg-slate-800">
                                            <iconify-icon :icon="liDocs['{{ $doc }}'] ? 'solar:check-square-bold' : 'solar:stop-linear'" width="15" :style="{ color: liDocs['{{ $doc }}'] ? '#0d4c8f' : '#cbd5e1' }"></iconify-icon>
                                            <span class="text-xs text-slate-700 dark:text-slate-300">{{ $doc }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div @dragover.prevent @drop="onLiDrop($event)" class="relative rounded-lg border-[1.5px] border-dashed p-3.5 text-center dark:border-slate-600 dark:bg-slate-800" :class="liFile ? 'border-[#bbf7d0] bg-[#f0fdf4]' : 'border-slate-300 bg-[#f8fafc]'">
                                <input type="file" @change="onLiFile($event)" class="absolute inset-0 cursor-pointer opacity-0">
                                <iconify-icon :icon="liFile ? 'solar:file-check-bold' : 'solar:cloud-upload-bold'" width="20" :style="{ color: liFile ? '#16a34a' : '#94a3b8' }"></iconify-icon>
                                <div class="mt-1 text-[11.5px] text-slate-600 dark:text-slate-400" x-text="liFile ? liFile.name : 'Drag & drop or click to upload a scan'"></div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="logInboundOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="createLogInbound()" :disabled="!liValid" :class="liValid ? 'opacity-100' : 'opacity-50'" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Log request</button>
                        </div>
                    </div>
                </div>

                {{-- Inbound: SF10 Release modal --}}
                <div x-show="sf10ReleaseOpen" x-cloak @click="closeSf10Release()" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dcfce7]"><iconify-icon icon="solar:inbox-out-bold" width="18" class="text-[#16a34a]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Log SF10 Release</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="(sf10ReleaseOpen || '').split('|')[0]"></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5.5 py-4">
                            <div class="grid grid-cols-1 gap-2.75 sm:grid-cols-2">
                                <div>
                                    <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Method</label>
                                    <select x-model="srMethod" class="mt-1.5 h-9.5 w-full rounded-lg border border-slate-200 px-2.75 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        <option value="">Select method</option>
                                        <option>Courier / LBC</option>
                                        <option>Hand-carry</option>
                                        <option>Registered Mail</option>
                                        <option>DepEd LIS</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Date</label>
                                    <input type="date" x-model="srDate" class="mt-1.5 w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </div>
                            </div>
                            <div>
                                <label class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Released to (receiving school office)</label>
                                <input x-model="srReleasedTo" placeholder="e.g. Office of the Registrar" class="mt-1.5 w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </div>
                            <div @dragover.prevent @drop="onSrDrop($event)" class="relative rounded-lg border-[1.5px] border-dashed p-3.5 text-center dark:border-slate-600 dark:bg-slate-800" :class="srFile ? 'border-[#bbf7d0] bg-[#f0fdf4]' : 'border-slate-300 bg-[#f8fafc]'">
                                <input type="file" @change="onSrFile($event)" class="absolute inset-0 cursor-pointer opacity-0">
                                <iconify-icon :icon="srFile ? 'solar:file-check-bold' : 'solar:cloud-upload-bold'" width="20" :style="{ color: srFile ? '#16a34a' : '#94a3b8' }"></iconify-icon>
                                <div class="mt-1 text-[11.5px] text-slate-600 dark:text-slate-400" x-text="srFile ? srFile.name : 'Drag & drop or click to upload proof of release'"></div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="closeSf10Release()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="confirmSf10Release()" :disabled="!srValid" :class="srValid ? 'opacity-100' : 'opacity-50'" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Confirm Release</button>
                        </div>
                    </div>
                </div>

                {{-- Inbound: Blocked by clearance detail modal --}}
                <div x-show="clearHoldOpen" x-cloak @click="clearHoldOpen = null" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-105 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fee2e2]"><iconify-icon icon="solar:danger-triangle-bold" width="18" class="text-[#dc2626]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Blocked by clearance</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="clearHoldInfo.learner"></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2 px-5 py-4">
                            <template x-for="(it, i) in clearHoldInfo.items" :key="i">
                                <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 px-2.75 py-2 dark:border-slate-700">
                                    <span class="text-[12.5px] text-slate-700 dark:text-slate-300" x-text="it.label"></span>
                                    <span x-show="it.amount" class="flex-none text-[12.5px] font-semibold text-[#b91c1c]" x-text="it.amount"></span>
                                </div>
                            </template>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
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
                <div x-show="activeTab === 'eosy'">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        @foreach ($gates as $g)
                            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_2px_10px_-3px_rgba(6,81,237,.08)] dark:border-slate-800 dark:bg-slate-900">
                                <div class="mb-3.5 flex items-center justify-between gap-2.5">
                                    <div class="flex h-10 w-10 flex-none items-center justify-center rounded-lg" style="background:{{ $g['tint'] }}">
                                        <iconify-icon icon="{{ $g['icon'] }}" width="21" style="color:{{ $g['fg'] }}"></iconify-icon>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-[22px] font-bold leading-none text-slate-900 dark:text-slate-100">{{ $g['pct'] }}</div>
                                        <div class="mt-0.5 text-[11px] text-slate-400">{{ $g['ratio'] }}</div>
                                    </div>
                                </div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $g['gate'] }} Gate</div>
                                <div class="mt-1 text-xs leading-relaxed text-slate-500">{{ $g['q'] }}</div>
                                <div class="my-3 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div class="h-1.5 rounded-full" style="width:{{ $g['pct'] }};background:{{ $g['fg'] }}"></div>
                                </div>
                                <div class="text-[10.5px] leading-relaxed text-slate-400">Owner: {{ $g['owner'] }}<br>Outcome: {{ $g['out'] }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <div class="nsb flex items-start gap-3 overflow-x-auto border-b border-slate-200 bg-[#fafbfc] px-5.5 py-4.5 dark:border-slate-800 dark:bg-slate-800/40">
                            @foreach ($eosyTabs as $ti => $tl)
                                <div class="flex flex-none items-start gap-2.5 lg:flex-1">
                                    <button @click="eosyTab = {{ $ti + 1 }}" class="flex min-w-0 flex-none flex-col gap-1.5 border-none bg-transparent p-0 text-left">
                                        <span class="flex items-center gap-2.25">
                                            <span :class="eosyTab === {{ $ti + 1 }} ? 'bg-[#0d4c8f] border-[#0d4c8f] text-white' : (eosyTab > {{ $ti + 1 }} ? 'bg-[#dcfce7] border-[#bbf7d0] text-[#15803d]' : 'bg-white border-slate-200 text-slate-400')" class="flex h-6.5 w-6.5 flex-none items-center justify-center rounded-full border-2 text-[11px] font-bold">
                                                <template x-if="eosyTab > {{ $ti + 1 }}"><iconify-icon icon="solar:check-bold" width="13"></iconify-icon></template>
                                                <template x-if="eosyTab <= {{ $ti + 1 }}"><span>{{ $ti + 1 }}</span></template>
                                            </span>
                                            <span :class="eosyTab === {{ $ti + 1 }} ? 'text-[#0d4c8f]' : 'text-slate-500'" class="whitespace-nowrap text-xs font-semibold">{{ $tl }}</span>
                                        </span>
                                    </button>
                                    @if (!$loop->last)
                                        <span class="mt-3.25 h-0.5 w-8 flex-none bg-slate-200 dark:bg-slate-700 lg:min-w-3.5 lg:flex-1"></span>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <template x-if="eosyTab === 1">
                            <div>
                                <div class="nsb overflow-x-auto">
                                <table class="w-full min-w-190 border-collapse text-[12.5px]">
                                    <thead>
                                        <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                            <th class="px-5.5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Advisory section</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Subject clearance</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Dept. clearance</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Promotion</th>
                                            <th class="px-5.5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Registrar</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($eosySections as $x)
                                            <tr class="border-b border-slate-100 dark:border-slate-800">
                                                <td class="px-5.5 py-3">
                                                    <div class="font-medium text-slate-700 dark:text-slate-300">{{ $x['name'] }}</div>
                                                    <div class="text-[11px] text-slate-400">{{ $x['adviser'] }} &middot; {{ $x['size'] }}</div>
                                                </td>
                                                <td class="px-3 py-3">
                                                    <div class="flex items-center gap-2.25">
                                                        <span class="block h-1.5 w-17.5 flex-none overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"><span class="block h-1.5 rounded-full" style="width:{{ $x['subjPct'] }};background:{{ $x['subjColor'] }}"></span></span>
                                                        <span class="text-[11.5px] font-semibold" style="color:{{ $x['subjColor'] }}">{{ $x['subj'] }}</span>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-3">
                                                    <div class="flex items-center gap-2.25">
                                                        <span class="block h-1.5 w-17.5 flex-none overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800"><span class="block h-1.5 rounded-full" style="width:{{ $x['deptPct'] }};background:{{ $x['deptColor'] }}"></span></span>
                                                        <span class="text-[11.5px] font-semibold" style="color:{{ $x['deptColor'] }}">{{ $x['dept'] }}</span>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-3"><span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $x['promoBg'] }};color:{{ $x['promoFg'] }}">{{ $x['promo'] }}</span></td>
                                                <td class="px-5.5 py-3 text-right">
                                                    <div class="inline-flex items-center gap-2">
                                                        <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold tracking-wide" style="background:{{ $x['stateBg'] }};color:{{ $x['stateFg'] }}">{{ $x['state'] }}</span>
                                                        @if ($x['state'] === 'BLOCKED')
                                                            <button title="Record subject teacher and department sign-off" class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800"><iconify-icon icon="solar:pen-new-square-bold" width="12"></iconify-icon>Record sign-off</button>
                                                        @endif
                                                        <button class="rounded-[7px] border px-2.5 py-1.5 text-[11.5px] font-semibold" style="border-color:{{ $x['btnBorder'] }};background:{{ $x['btnBg'] }};color:{{ $x['btnFg'] }}">{{ $x['btnLabel'] }}</button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                </div>
                                <div class="border-t border-slate-100 bg-[#fafbfc] px-5.5 py-5 dark:border-slate-800 dark:bg-slate-800/40">
                                    <div class="mb-3.5 flex items-center gap-2.25">
                                        <iconify-icon icon="solar:danger-triangle-bold" width="16" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                        <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Blockers — students holding up their section</div>
                                    </div>
                                    <div class="grid grid-cols-1 gap-2.75 sm:grid-cols-2">
                                        @foreach ($blockers as $b)
                                            <div class="flex items-start gap-2.75 rounded-[10px] border p-3.25" style="border-color:{{ $b['border'] }};background:{{ $b['bg'] }}">
                                                <iconify-icon icon="{{ $b['icon'] }}" width="16" class="mt-0.5 flex-none" style="color:{{ $b['fg'] }}"></iconify-icon>
                                                <div class="min-w-0 flex-1">
                                                    <div @click="openProfile()" class="w-fit cursor-pointer text-[12.5px] font-semibold uppercase tracking-wide text-slate-700 hover:text-[#0d4c8f]">{{ $b['name'] }}</div>
                                                    <div class="mt-0.5 text-[11px] text-slate-400">{{ $b['section'] }}</div>
                                                    <div class="mt-1 text-[11.5px] font-medium" style="color:{{ $b['fg'] }}">{{ $b['office'] }} — {{ $b['detail'] }}</div>
                                                    <div class="mt-2.5 flex gap-1.75">
                                                        <button class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold" style="color:{{ $b['remindFg'] }}"><iconify-icon icon="{{ $b['remindIcon'] }}" width="12"></iconify-icon>{{ $b['remindLabel'] }}</button>
                                                        <button class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f]"><iconify-icon icon="solar:eye-bold" width="12"></iconify-icon>View record</button>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </template>

                        <template x-if="eosyTab === 2">
                            <div class="p-5.5">
                                <div class="mb-4.5 text-xs leading-relaxed text-slate-500">Promotion is transcribed from the official class record — the system never computes it. A registrar override requires a written reason and is written to the audit log.</div>
                                <div class="flex flex-col gap-3">
                                    @foreach ($approvalQueue as $q)
                                        <div class="flex items-center gap-4 rounded-[10px] border border-slate-200 p-4 dark:border-slate-800">
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">{{ $q['name'] }}</div>
                                                <div class="mt-0.75 text-[11.5px] text-slate-400">{{ $q['adviser'] }} &middot; {{ $q['submitted'] }}</div>
                                                <div class="mt-1.25 text-[11.5px] font-medium" style="color:{{ $q['noteFg'] }}">{{ $q['note'] }}</div>
                                            </div>
                                            <div class="flex flex-none gap-2">
                                                <button @click="reviewOpen = true" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.25 text-xs font-semibold text-slate-500 dark:bg-slate-800">Review entries</button>
                                                <button class="rounded-lg border px-3.75 py-2.25 text-xs font-semibold" style="border-color:{{ $q['btnBorder'] }};background:{{ $q['btnBg'] }};color:{{ $q['btnFg'] }}">Approve section</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </template>

                        <template x-if="eosyTab === 3">
                            <div class="p-5.5">
                                <div class="mb-5 rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Promotion strategy</div>
                                    <div class="mb-3.5 mt-0.75 text-[11.5px] text-slate-400">Applies to every block section being promoted this rollover.</div>
                                    <div class="flex flex-col gap-2.5">
                                        @foreach ($strategyOptions as $oi => $o)
                                            <button @click="promoStrategy = {{ $oi }}" :class="promoStrategy === {{ $oi }} ? 'border-[#0d4c8f] bg-[#eff6ff]' : 'border-slate-200 bg-white dark:bg-slate-900'" class="flex items-start gap-3 rounded-[10px] border p-3.5 text-left">
                                                <span :class="promoStrategy === {{ $oi }} ? 'border-[#0d4c8f]' : 'border-slate-300'" class="mt-0.5 flex h-4.25 w-4.25 flex-none items-center justify-center rounded-full border-2">
                                                    <span x-show="promoStrategy === {{ $oi }}" class="block h-2.25 w-2.25 rounded-full bg-[#0d4c8f]"></span>
                                                </span>
                                                <div class="min-w-0 flex-1">
                                                    <div class="text-[12.5px] font-semibold text-slate-900 dark:text-slate-100">{{ $o['label'] }}</div>
                                                    <div class="mt-0.75 text-[11.5px] leading-relaxed text-slate-500">{{ $o['sub'] }}</div>
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>
                                    <template x-if="promoStrategy === 0">
                                        <div class="mt-4 border-t border-slate-100 pt-4 dark:border-slate-800">
                                            <div class="mb-2.5 text-[11.5px] font-semibold uppercase tracking-wide text-slate-500">Section mapping</div>
                                            <div class="flex flex-col gap-2">
                                                @foreach ($sectionMapping as $m)
                                                    <div class="flex items-center gap-2.5 text-xs text-slate-700 dark:text-slate-300">
                                                        <span class="min-w-0 flex-1">{{ $m['from'] }}</span>
                                                        <iconify-icon icon="solar:arrow-right-linear" width="14" class="flex-none text-slate-400"></iconify-icon>
                                                        <span class="min-w-0 flex-1 font-semibold">{{ $m['to'] }}</span>
                                                        <span class="flex-none text-[11px] text-slate-400">{{ $m['n'] }} learners</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <div class="mb-5 flex items-center gap-4.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] p-5.5">
                                    <div class="flex h-11 w-11 flex-none items-center justify-center rounded-[10px] bg-[#dbeafe]"><iconify-icon icon="solar:restart-square-bold" width="22" class="text-[#0d4c8f]"></iconify-icon></div>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-[13.5px] font-semibold text-slate-900">Execute Year-End Rollover — S.Y. 2026–2027 → 2027–2028</div>
                                        <div class="mt-1 text-[11.5px] leading-relaxed text-slate-500">Creates <strong class="text-slate-700">candidate records only</strong> — nobody counts as enrolled until they confirm and pay. <span title="Reversible by Superadmin within 72 hours, and only while zero candidate records have received payment." class="cursor-help border-b border-dotted border-slate-400">Reversal window: 72 hours, pre-payment only &#9432;</span></div>
                                    </div>
                                    <div class="flex flex-none gap-2.25">
                                        <button @click="dryRunOpen = true" class="flex items-center gap-1.75 rounded-lg border border-slate-200 bg-white px-4 py-2.75 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-900"><iconify-icon icon="solar:eye-bold" width="15"></iconify-icon>Dry-run preview</button>
                                        <button class="flex items-center gap-1.75 rounded-lg border border-slate-200 bg-white px-3.5 py-2.75 text-[12.5px] font-semibold text-slate-600 dark:bg-slate-900"><iconify-icon icon="solar:download-minimalistic-linear" width="15"></iconify-icon>CSV</button>
                                        <button @click="rolloverConfirmOpen = true; rolloverDone = false" class="flex items-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] px-4.5 py-2.75 text-[12.5px] font-bold text-white"><iconify-icon icon="solar:restart-bold" width="15"></iconify-icon>Execute Rollover</button>
                                    </div>
                                </div>

                                <template x-if="rolloverBatchActive">
                                    <div class="mb-5 flex items-center gap-4 rounded-xl border border-[#bbf7d0] bg-[#f0fdf4] p-4.5">
                                        <iconify-icon icon="solar:check-circle-bold" width="22" class="flex-none text-[#16a34a]"></iconify-icon>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[13px] font-semibold text-slate-900">Rollover batch active</div>
                                            <div class="mt-0.75 text-[11.5px] leading-relaxed text-slate-500">445 candidate records created for S.Y. 2027–2028. Cancellable within 72 hours while no candidate has paid.</div>
                                        </div>
                                        <button @click="cancelBatchOpen = true" class="flex flex-none items-center gap-1.75 rounded-lg border border-red-600 bg-white px-3.75 py-2.5 text-xs font-bold text-red-600"><iconify-icon icon="solar:close-square-bold" width="15"></iconify-icon>Cancel candidate batch</button>
                                    </div>
                                </template>

                                <div class="nsb overflow-x-auto">
                                <table class="w-full min-w-140 border-collapse text-[12.5px]">
                                    <thead>
                                        <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                            <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Grade level</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Action for S.Y. 2027–2028</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                                            <th class="px-4 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learners</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($rolloverRows as $r)
                                            <tr class="border-b border-slate-100 dark:border-slate-800">
                                                @if (!empty($r['group']))
                                                    <td colspan="4" class="bg-[#f8fafc] px-4 py-2.5 text-[10.5px] font-bold uppercase tracking-wide text-slate-500 dark:bg-slate-800">{{ $r['label'] }} ({{ $r['count'] }})</td>
                                                @else
                                                    <td class="px-4 py-2.75 font-medium text-slate-700 dark:text-slate-300">{{ $r['from'] }}</td>
                                                    <td class="px-3 py-2.75 text-slate-500">{{ $r['to'] }}</td>
                                                    <td class="px-3 py-2.75"><span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $r['chipBg'] }};color:{{ $r['chipFg'] }}">{{ $r['status'] }}</span></td>
                                                    <td class="px-4 py-2.75 text-right font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ $r['n'] }}</td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                </div>
                            </div>
                        </template>

                        <template x-if="eosyTab === 4">
                            <div class="p-5.5">
                                <div class="mb-4.5 text-xs leading-relaxed text-slate-500">DepEd Order 8, s. 2015 — failed 1–2 learning areas goes to remedial; failed 3 or more, or failed remedial, is retained. Re-enrollment stays locked until the remedial result is entered.</div>
                                <div class="nsb overflow-x-auto">
                                <table class="w-full min-w-140 border-collapse text-[12.5px]">
                                    <thead>
                                        <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                            <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Deficient subjects</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Evaluation deadline</th>
                                            <th class="px-4 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Result</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($remedialRows as $r)
                                            <tr class="border-b border-slate-100 dark:border-slate-800">
                                                <td class="px-4 py-3">
                                                    <div class="font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300">{{ $r['name'] }}</div>
                                                    <div class="text-[11px] text-slate-400">{{ $r['section'] }}</div>
                                                </td>
                                                <td class="px-3 py-3 text-slate-500">{{ $r['subjects'] }}</td>
                                                <td class="px-3 py-3 text-slate-500">{{ $r['due'] }}</td>
                                                <td class="px-4 py-3 text-right">
                                                    <div class="inline-flex items-center gap-2">
                                                        <span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $r['chipBg'] }};color:{{ $r['chipFg'] }}">{{ $r['label'] }}</span>
                                                        @if ($r['label'] === 'Awaiting Result')
                                                            <button @click="remOpen = true" class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] dark:bg-slate-800"><iconify-icon icon="solar:pen-2-bold" width="12"></iconify-icon>Enter result</button>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                </div>
                            </div>
                        </template>

                        <template x-if="eosyTab === 5">
                            <div class="p-5.5">
                                <div class="mb-4 flex items-center gap-2.25">
                                    <iconify-icon icon="solar:chart-square-bold" width="17" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">S.Y. 2027–2028 confirmation by grade level</div>
                                </div>
                                <div class="mb-6.5 flex flex-col gap-4">
                                    @foreach ($tracker as $t)
                                        <div>
                                            <div class="mb-1.75 flex items-center justify-between">
                                                <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">{{ $t['level'] }}</span>
                                                <span class="text-[11px] text-slate-400">{{ $t['enrolled'] }} enrolled &middot; {{ $t['confirmed'] }} confirmed &middot; {{ $t['reserved'] }} reserved &middot; {{ $t['unconf'] }} unconfirmed</span>
                                            </div>
                                            <div class="flex h-2.25 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                                <div style="width:{{ $t['enrolledPct'] }};background:#22c55e"></div>
                                                <div style="width:{{ $t['confirmedPct'] }};background:#3b82f6"></div>
                                                <div style="width:{{ $t['unconfPct'] }};background:#e2e8f0"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="mb-3.5 flex items-center gap-2.25 border-t border-slate-100 pt-5 dark:border-slate-800">
                                    <iconify-icon icon="solar:letter-bold" width="17" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Follow-up queue — unconfirmed after deadline</div>
                                </div>
                                <div class="mb-3.5 flex items-center justify-between gap-3.5">
                                    <div class="flex-1 text-[11.5px] leading-relaxed text-slate-400">Never auto-archive an unconfirmed learner. A family that missed the deadline is not a family that left.</div>
                                    <button class="flex flex-none items-center gap-1.75 rounded-lg border border-[#dbeafe] bg-[#eff6ff] px-3.5 py-2.25 text-xs font-semibold text-[#0d4c8f]"><iconify-icon icon="solar:chat-round-dots-bold" width="15"></iconify-icon>Remind Selected</button>
                                </div>
                                <div class="nsb overflow-x-auto">
                                <table class="w-full min-w-140 border-collapse text-[12.5px]">
                                    <thead>
                                        <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                            <th class="w-8.5 py-2.5 pl-4"></th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Contact attempts</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Last attempt</th>
                                            <th class="px-4 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Outcome</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($followup as $f)
                                            <tr class="border-b border-slate-100 dark:border-slate-800">
                                                <td class="py-3 pl-4"><button class="flex h-4.25 w-4.25 items-center justify-center rounded-[5px] border-[1.5px] border-slate-300 bg-white p-0"></button></td>
                                                <td class="px-3 py-3">
                                                    <div @click="openProfile()" class="w-fit cursor-pointer font-medium uppercase tracking-wide text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300">{{ $f['name'] }}</div>
                                                    <div class="text-[11px] text-slate-400">{{ $f['level'] }}</div>
                                                </td>
                                                <td class="px-3 py-3 text-slate-500">{{ $f['attempts'] }}</td>
                                                <td class="px-3 py-3 text-slate-500">{{ $f['last'] }}</td>
                                                <td class="px-4 py-3 text-right"><span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $f['chipBg'] }};color:{{ $f['chipFg'] }}">{{ $f['outcome'] }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Review promotion entries modal --}}
                <div x-show="reviewOpen" x-cloak @click="reviewOpen = false" class="fixed inset-0 z-[215] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="flex max-h-full w-130 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#eff6ff]"><iconify-icon icon="solar:document-text-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Promotion entries</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Grade 11 — Aquinas &middot; Mrs. Liza Fernandez</div>
                            </div>
                            <button @click="reviewOpen = false" class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon></button>
                        </div>
                        <div class="nsb flex-1 overflow-auto">
                            <table class="w-full min-w-105 border-collapse text-[12.5px]">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                        <th class="px-5.5 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Learner</th>
                                        <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Gen. Ave.</th>
                                        <th class="px-5.5 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Outcome</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($reviewRows as $e)
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td @click="openProfile()" class="cursor-pointer px-5.5 py-2.75 font-medium uppercase tracking-wide text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300">{{ $e['name'] }}</td>
                                            <td class="px-3 py-2.75 tabular-nums text-slate-500">{{ $e['gpa'] }}</td>
                                            <td class="px-5.5 py-2.75 text-right"><span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $e['chipBg'] }};color:{{ $e['chipFg'] }}">{{ $e['outcome'] }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 text-[11px] leading-relaxed text-slate-400 dark:border-slate-800 dark:bg-slate-800/40">Transcribed from the class adviser's official record — grades are read-only here. Correct discrepancies with the adviser before approving the section.</div>
                        <div class="flex justify-end border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="reviewOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Close</button>
                        </div>
                    </div>
                </div>

                {{-- Remedial result modal --}}
                <div x-show="remOpen" x-cloak @click="remOpen = false" class="fixed inset-0 z-[215] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop x-data="{ pick: null }" class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#fef3c7]"><iconify-icon icon="solar:notebook-bold" width="18" class="text-[#d97706]"></iconify-icon></div>
                            <div class="flex-1">
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Verify &amp; Record Remedial Result</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Dela Peña, Ryan G. &middot; Mathematics, Science</div>
                            </div>
                            <button @click="remOpen = false" title="Close" class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon></button>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5.5 py-4.5">
                            <div class="flex flex-col gap-2 rounded-[10px] border border-slate-200 bg-[#f8fafc] p-3.25 dark:border-slate-700">
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Teacher submission &middot; Mr. Antonio Reyes &middot; submitted Jul 29, 2026</div>
                                <div class="flex flex-wrap gap-5">
                                    <div><div class="text-[9.5px] font-semibold uppercase tracking-wide text-slate-400">Original grade</div><div class="mt-0.5 text-base font-bold text-slate-700">74%</div></div>
                                    <div><div class="text-[9.5px] font-semibold uppercase tracking-wide text-slate-400">Remedial mark</div><div class="mt-0.5 text-base font-bold text-slate-700">82%</div></div>
                                    <div><div class="text-[9.5px] font-semibold uppercase tracking-wide text-slate-400">Recomputed final grade</div><div class="mt-0.5 text-base font-bold text-[#0d4c8f]">78%</div></div>
                                </div>
                            </div>
                            <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">Evaluation outcome — pre-selected from recomputed grade</div>
                            <div class="grid grid-cols-1 gap-2.75 sm:grid-cols-2">
                                <button @click="pick = 'passed'" :class="pick === 'passed' ? 'border-[#16a34a] bg-[#f0fdf4]' : 'border-slate-200 bg-white'" class="rounded-[10px] border-[1.5px] p-4 text-left">
                                    <iconify-icon icon="solar:check-circle-bold" width="20" class="text-[#16a34a]"></iconify-icon>
                                    <div class="mt-2 text-[12.5px] font-bold text-slate-900">Passed</div>
                                    <div class="mt-0.5 text-[11px] text-slate-500">→ Promoted to Grade N+1</div>
                                </button>
                                <button @click="pick = 'failed'" :class="pick === 'failed' ? 'border-[#dc2626] bg-[#fef2f2]' : 'border-slate-200 bg-white'" class="rounded-[10px] border-[1.5px] p-4 text-left">
                                    <iconify-icon icon="solar:close-circle-bold" width="20" class="text-[#dc2626]"></iconify-icon>
                                    <div class="mt-2 text-[12.5px] font-bold text-slate-900">Failed</div>
                                    <div class="mt-0.5 text-[11px] text-slate-500">→ Retained, repeats grade</div>
                                </button>
                            </div>
                            <textarea placeholder="Signed certificate reference / remarks (optional)" class="min-h-14 w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            <div class="text-[11px] leading-relaxed text-slate-400">Recording the result unlocks re-enrollment and writes a candidate record for the correct grade level. Basis: DepEd Order 8, s. 2015.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="remOpen = false; remRejectOpen = true" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Reject / Return to Teacher</button>
                            <button @click="remOpen = false" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-bold text-white">Record Result</button>
                        </div>
                    </div>
                </div>

                {{-- Reject remedial reason modal --}}
                <div x-show="remRejectOpen" x-cloak @click="remRejectOpen = false" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-105 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Return to teacher</div>
                            <div class="mt-0.75 text-[11.5px] text-slate-400">Dela Peña, Ryan G. &middot; Mathematics, Science</div>
                        </div>
                        <div class="flex flex-col gap-2.75 px-5.5 py-4.5">
                            <div class="text-[11.5px] leading-relaxed text-slate-600">Let Mr. Antonio Reyes know what to correct before resubmitting.</div>
                            <label class="flex flex-col gap-1.25">
                                <span class="text-[10.5px] font-bold uppercase tracking-wide text-slate-400">Reason for return</span>
                                <textarea rows="3" placeholder="e.g. Remedial mark missing signed certificate" class="w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            </label>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5.5 py-3.5 dark:border-slate-800">
                            <button @click="remRejectOpen = false" class="h-9 rounded-lg border border-slate-200 bg-white px-3.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="remRejectOpen = false" class="h-9 rounded-lg border-none bg-slate-900 px-3.5 text-[12.5px] font-semibold text-white">Return to teacher</button>
                        </div>
                    </div>
                </div>

                {{-- Execute rollover confirm modal --}}
                <div x-show="rolloverConfirmOpen" x-cloak @click="rolloverConfirmOpen = false" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-130 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <template x-if="rolloverDone">
                            <div>
                                <div class="flex items-center gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                                    <span class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-full bg-[#dcfce7]"><iconify-icon icon="solar:check-circle-bold" width="19" class="text-[#16a34a]"></iconify-icon></span>
                                    <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Rollover executed</div>
                                </div>
                                <div class="p-5.5 text-[12.5px] leading-relaxed text-slate-600">
                                    Candidate records for S.Y. 2027–2028 have been created for 445 learners. None of them count as enrolled until each one confirms and pays. As Registrar, you can cancel this batch yourself any time within 72 hours, as long as no candidate has made a payment. After that, only Superadmin can force a rollback.
                                </div>
                                <div class="flex justify-end border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                    <button @click="rolloverConfirmOpen = false" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-bold text-white">Done</button>
                                </div>
                            </div>
                        </template>
                        <template x-if="!rolloverDone">
                            <div>
                                <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                                    <span class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-[10px] bg-[#fef3c7]"><iconify-icon icon="solar:danger-triangle-bold" width="19" class="text-[#a16207]"></iconify-icon></span>
                                    <div class="flex-1">
                                        <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Execute Year-End Rollover?</div>
                                        <div class="mt-0.5 text-[11.5px] text-slate-400">S.Y. 2026–2027 → 2027–2028 &middot; 445 learners</div>
                                    </div>
                                </div>
                                <div class="flex flex-col gap-2.75 px-5.5 py-5">
                                    <div class="text-[12.5px] leading-relaxed text-slate-600">This will, immediately and for all 445 learners:</div>
                                    <div class="flex flex-col gap-2.25">
                                        <div class="flex items-start gap-2.5"><iconify-icon icon="solar:folder-check-bold" width="16" class="mt-0.5 flex-none text-[#0d4c8f]"></iconify-icon><div class="text-xs leading-relaxed text-slate-700">Create <strong>candidate enrollment records</strong> for S.Y. 2027–2028 in the next grade level</div></div>
                                        <div class="flex items-start gap-2.5"><iconify-icon icon="solar:lock-keyhole-bold" width="16" class="mt-0.5 flex-none text-[#0d4c8f]"></iconify-icon><div class="text-xs leading-relaxed text-slate-700">Lock S.Y. 2026–2027 grades and clearance records from further edits</div></div>
                                        <div class="flex items-start gap-2.5"><iconify-icon icon="solar:archive-down-bold" width="16" class="mt-0.5 flex-none text-[#0d4c8f]"></iconify-icon><div class="text-xs leading-relaxed text-slate-700">Archive S.Y. 2026–2027 as the closed school year</div></div>
                                        <div class="flex items-start gap-2.5"><iconify-icon icon="solar:danger-triangle-bold" width="16" class="mt-0.5 flex-none text-[#dc2626]"></iconify-icon><div class="text-xs leading-relaxed text-slate-700"><strong>Nobody is enrolled yet</strong> — each learner still confirms and pays before their candidate record becomes official</div></div>
                                    </div>
                                    <div class="mt-1 rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3.25 py-2.75 text-[11.5px] leading-relaxed text-[#b91c1c]">Only reversible by the Superadmin, within 72 hours, and only before any candidate record receives a payment. After that, corrections are individual and logged.</div>
                                </div>
                                <div class="flex justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                    <button @click="rolloverConfirmOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                                    <button @click="rolloverDone = true" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-bold text-white">Yes, execute rollover</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Cancel candidate batch modal --}}
                <div x-show="cancelBatchOpen" x-cloak @click="cancelBatchOpen = false" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-120 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <span class="flex h-8.5 w-8.5 flex-none items-center justify-center rounded-[10px] bg-[#fee2e2]"><iconify-icon icon="solar:close-square-bold" width="19" class="text-[#dc2626]"></iconify-icon></span>
                            <div class="flex-1">
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Cancel this candidate batch?</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">S.Y. 2027–2028 &middot; 445 candidate records</div>
                            </div>
                        </div>
                        <div class="px-5.5 py-5 text-[12.5px] leading-relaxed text-slate-600">This deletes all 445 candidate records created by the rollover and reopens S.Y. 2026–2027 for grade and clearance edits. Allowed because you're within the 72-hour window and no candidate has made a payment yet. This cannot be undone from here.</div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="cancelBatchOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Keep batch</button>
                            <button @click="cancelBatchOpen = false" class="rounded-lg border-none bg-[#dc2626] px-4 py-2.5 text-[12.5px] font-bold text-white">Cancel batch</button>
                        </div>
                    </div>
                </div>

                {{-- Dry-run preview modal --}}
                <div x-show="dryRunOpen" x-cloak @click="dryRunOpen = false" class="fixed inset-0 z-[215] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="flex max-h-full w-155 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dbeafe]"><iconify-icon icon="solar:eye-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Rollover dry-run preview</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">445 learners processed &middot; no records written</div>
                            </div>
                            <button @click="dryRunOpen = false" class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon></button>
                        </div>
                        <div class="nsb flex-1 overflow-y-auto p-5.5">
                            <div class="flex flex-col gap-2">
                                @foreach ($rolloverRows as $r)
                                    @if (!empty($r['group']))
                                        <div class="px-0.5 pb-1 pt-2.5 text-[10.5px] font-bold uppercase tracking-wide text-slate-500">{{ $r['label'] }} ({{ $r['count'] }})</div>
                                    @else
                                        <div class="flex items-center gap-3 rounded-[9px] border border-slate-100 bg-[#f8fafc] px-3.25 py-2.75 dark:border-slate-800 dark:bg-slate-800/40">
                                            <span class="w-35 flex-none text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $r['from'] }}</span>
                                            <span class="flex-none rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $r['chipBg'] }};color:{{ $r['chipFg'] }}">{{ $r['status'] }}</span>
                                            <span class="min-w-0 flex-1 text-xs text-slate-500">{{ $r['to'] }}</span>
                                            <span class="flex-none text-sm font-bold tabular-nums text-slate-900 dark:text-slate-100">{{ $r['n'] }}</span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                        <div class="flex justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="dryRunOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Close</button>
                            <button class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-bold text-white">Commit Rollover</button>
                        </div>
                    </div>
                </div>

                {{-- ================= SETTINGS ================= --}}
                <div x-show="activeTab === 'settings'" class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900 lg:min-h-130 lg:flex-row" style="max-height:calc(100vh - 160px)">
                    <div class="nsb flex flex-none gap-0.5 overflow-x-auto border-b border-slate-100 bg-[#fafbfc] p-2.5 dark:border-slate-800 dark:bg-slate-950 lg:w-61 lg:flex-col lg:overflow-y-auto lg:overflow-x-visible lg:border-b-0 lg:border-r lg:p-3.5">
                        @foreach ($setTabs as $ti => $tl)
                            <button @click="setTab = {{ $ti + 1 }}" :class="setTab === {{ $ti + 1 }} ? 'bg-[#eff6ff] text-[#0d4c8f]' : 'bg-transparent text-slate-500'" class="w-full flex-none whitespace-nowrap rounded-lg px-3 py-2.5 text-left text-[12.5px] font-semibold lg:whitespace-normal">{{ $tl }}</button>
                        @endforeach
                    </div>
                    <div class="nsb min-w-0 flex-1 overflow-y-auto">

                        <template x-if="setTab === 1">
                            <div class="p-5.5">
                                <div class="mb-5.5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div class="rounded-[10px] border border-[#dbeafe] bg-[#eff6ff] p-4.5">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Active school year</div>
                                        <div class="mt-1.75 flex items-center gap-2.25"><span class="text-lg font-bold text-slate-900">S.Y. 2026–2027</span><span class="rounded-full bg-[#dcfce7] px-2.25 py-0.5 text-[9.5px] font-bold text-[#15803d]">ACTIVE</span></div>
                                        <div class="mt-1.5 text-[11.5px] text-slate-500">Jun 09, 2026 – Mar 27, 2027 &middot; 41 school weeks</div>
                                    </div>
                                    <div class="rounded-[10px] border border-slate-200 p-4.5 dark:border-slate-800">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Incoming school year</div>
                                        <div class="mt-1.75 flex items-center gap-2.25"><span class="text-lg font-bold text-slate-900 dark:text-slate-100">S.Y. 2027–2028</span><span class="rounded-full bg-[#dbeafe] px-2.25 py-0.5 text-[9.5px] font-bold text-[#1d4ed8]">PLANNING</span></div>
                                        <div class="mt-1.5 text-[11.5px] text-slate-500">Dates configurable — the DepEd calendar shifts yearly.</div>
                                    </div>
                                </div>
                                <div class="mb-3.5 flex items-center justify-between gap-3.5">
                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Enrollment periods — S.Y. 2027–2028</div>
                                    <button class="flex items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.25 py-2 text-xs font-semibold text-white"><iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>Add period</button>
                                </div>
                                <div class="flex flex-col gap-2.5">
                                    @foreach ($periods as $p)
                                        <div class="flex items-center gap-3.5 rounded-[10px] border border-slate-200 p-3.5 dark:border-slate-800">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2.25">
                                                    <span class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">{{ $p['name'] }}</span>
                                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold" style="background:{{ $p['bg'] }};color:{{ $p['fg'] }}">{{ $p['state'] }}</span>
                                                </div>
                                                <div class="mt-0.75 text-[11.5px] font-medium text-[#0d4c8f]">{{ $p['window'] }}</div>
                                                <div class="mt-0.5 text-[11px] text-slate-400">{{ $p['note'] }}</div>
                                            </div>
                                            <button class="flex-none rounded-[7px] border border-slate-200 bg-white px-3 py-1.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">Edit dates</button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </template>

                        <template x-if="setTab === 2">
                            <div class="p-5.5">
                                <div class="mb-4 text-xs leading-relaxed text-slate-500">Required documents drive the Admission Review checklist and the derived application status. Marking one optional removes it from the completeness ratio.</div>
                                <div class="nsb overflow-x-auto">
                                <table class="w-full min-w-115 border-collapse text-[12.5px]">
                                    <thead>
                                        <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                            <th class="px-4 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Document</th>
                                            <th class="px-3 py-2.5 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Applies to</th>
                                            <th class="px-4 py-2.5 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($requirements as $r)
                                            <tr class="border-b border-slate-100 dark:border-slate-800">
                                                <td class="px-4 py-3 font-medium text-slate-700 dark:text-slate-300">{{ $r['doc'] }}</td>
                                                <td class="px-3 py-3 text-slate-500">{{ $r['who'] }}</td>
                                                <td class="px-4 py-3 text-right">
                                                    <div class="inline-flex items-center gap-2">
                                                        <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold" style="background:{{ $r['tagBg'] }};color:{{ $r['tagFg'] }}">{{ $r['tag'] }}</span>
                                                        <button @click="reqModalOpen = true" class="rounded-md border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:bg-slate-800">Change</button>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                </div>
                            </div>
                        </template>

                        <template x-if="setTab === 3">
                            <div class="flex flex-col gap-2.5 p-5.5">
                                @foreach ($notifSettings as $n)
                                    <div class="flex items-center gap-3.5 rounded-[10px] border border-slate-200 p-3.5 dark:border-slate-800">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">{{ $n['label'] }}</div>
                                            <div class="mt-0.5 text-[11px] text-slate-400">{{ $n['note'] }}</div>
                                        </div>
                                        <span class="flex-none text-[11px] font-bold" style="color:{{ $n['stateFg'] }}">{{ $n['state'] }}</span>
                                        <button class="relative h-5.5 w-9.5 flex-none rounded-full border-none p-0" style="background:{{ $n['trackBg'] }}">
                                            <span class="absolute top-0.75 block h-4 w-4 rounded-full bg-white transition-all" style="left:{{ $n['knobLeft'] }}"></span>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </template>

                        <template x-if="setTab === 4">
                            <div class="p-5.5">
                                <div class="mb-6 flex items-center gap-4 border-b border-slate-100 pb-5 dark:border-slate-800">
                                    <div class="flex h-16 w-16 flex-none items-center justify-center rounded-full bg-[#0d4c8f] text-[22px] font-bold text-white">RC</div>
                                    <div>
                                        <div class="text-base font-bold text-slate-900 dark:text-slate-100">{{ $account['name'] }}</div>
                                        <div class="mt-0.5 text-xs text-slate-400">{{ $account['email'] }} &middot; {{ $account['role'] }}</div>
                                    </div>
                                </div>
                                <div class="mb-5.5 flex flex-col gap-2.5">
                                    @foreach ($accountFields as $f)
                                        <div class="flex items-center gap-3.5 rounded-[10px] border border-slate-200 px-4 py-3 dark:border-slate-800">
                                            <div class="w-35 flex-none text-[11.5px] font-semibold uppercase tracking-wide text-slate-400">{{ $f['label'] }}</div>
                                            <div class="min-w-0 flex-1 text-[12.5px] text-slate-700 dark:text-slate-300">{{ $f['value'] }}</div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="pb-2.5 text-[10px] font-bold uppercase tracking-wide text-slate-400">Security</div>
                                <div class="flex flex-col gap-2.5">
                                    <div class="flex items-center gap-3.5 rounded-[10px] border border-slate-200 px-4 py-3 dark:border-slate-800">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">Password</div>
                                            <div class="mt-0.5 text-[11px] text-slate-400">Last changed 42 days ago</div>
                                        </div>
                                        <button class="flex-none rounded-[7px] border border-slate-200 bg-white px-3 py-1.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">Change password</button>
                                    </div>
                                    <div class="flex items-center gap-3.5 rounded-[10px] border border-slate-200 px-4 py-3 dark:border-slate-800">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">Two-factor authentication</div>
                                            <div class="mt-0.5 text-[11px] text-slate-400">Adds a verification step at sign-in</div>
                                        </div>
                                        <span class="flex-none text-[11px] font-bold text-slate-400">Off</span>
                                        <button class="flex-none rounded-[7px] border border-none bg-[#0d4c8f] px-3 py-1.75 text-[11.5px] font-semibold text-white">Enable</button>
                                    </div>
                                    <div class="flex items-center gap-3.5 rounded-[10px] border border-[#fecaca] bg-[#fef2f2] px-4 py-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-[#991b1b]">Sign out</div>
                                            <div class="mt-0.5 text-[11px] text-[#b91c1c]">Ends your session on this device</div>
                                        </div>
                                        <button class="flex-none rounded-[7px] border border-[#fecaca] bg-white px-3 py-1.75 text-[11.5px] font-semibold text-[#b91c1c]">Sign out</button>
                                    </div>
                                </div>
                            </div>
                        </template>

                    </div>
                </div>

                {{-- ================= STUDENT RECORDS ================= --}}
                <div x-show="activeTab === 'records'" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4 dark:border-slate-800">
                        <div class="flex flex-1 items-center gap-2.25 rounded-lg border border-slate-200 px-2.75 py-1.75" style="min-width:220px">
                            <iconify-icon icon="solar:magnifer-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                            <input x-model="recordsQuery" placeholder="Search by Student No., LRN, name, or section" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-300">
                        </div>
                        <select x-model="recordsGrade" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.75 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <option>All grade levels</option>
                            <option>Grade 11–12 (SHS)</option>
                            <option>Grade 7–10 (JHS)</option>
                        </select>
                        <select x-model="recordsSection" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.75 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            @foreach ($recordsSectionOptions as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <select x-model="recordsStatus" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.75 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                            <option>All statuses</option>
                            <option>Officially Enrolled</option>
                            <option>Temporarily Enrolled</option>
                            <option>Withdrawal Pending Clearance</option>
                            <option>Withdrawn</option>
                            <option>Transferred Out</option>
                        </select>
                        <button @click="impOpen = true; impStep = 1" title="Batch-import learners from a DepEd SF1 spreadsheet" class="flex h-8 flex-none items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3 text-[11.5px] font-semibold text-white">
                            <iconify-icon icon="solar:import-linear" width="14"></iconify-icon>Import Batch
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
                                <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                                <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">SF10</th>
                                <th class="px-5 py-2.5 text-right text-[11px] font-semibold uppercase tracking-wide text-slate-400">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($students as $s)
                                <tr class="border-b border-slate-100 dark:border-slate-800">
                                    <td class="px-5 py-3">
                                        <div class="font-semibold tabular-nums text-slate-700 dark:text-slate-300">{{ $s['sno'] }}</div>
                                        <div class="text-[11px] tabular-nums text-slate-400">LRN {{ $s['lrn'] }}</div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div @click="openProfile()" class="w-fit cursor-pointer font-medium uppercase tracking-wide text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300">{{ $s['name'] }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $s['type'] }}</div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div @click="openRoster()" class="flex w-fit cursor-pointer items-center gap-1.25 text-slate-500 hover:text-[#0d4c8f]">
                                            {{ $s['section'] }}<iconify-icon icon="solar:clipboard-list-linear" width="12" class="text-slate-400"></iconify-icon>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3">
                                        <span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $s['chipBg'] }};color:{{ $s['chipFg'] }}">{{ $s['status'] }}</span>
                                    </td>
                                    <td class="px-3 py-3">
                                        <span class="inline-flex items-center gap-1.25 text-[11.5px] font-medium" style="color:{{ $s['sfColor'] }}">
                                            <iconify-icon icon="{{ $s['sfIcon'] }}" width="13"></iconify-icon>{{ $s['sf10'] }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <button @click="openProfile()" class="rounded-md border border-slate-200 bg-white px-2.75 py-1.5 text-[11.5px] font-medium text-[#0d4c8f] dark:bg-slate-800">Open record</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2.5 p-3.5">
                        <div class="flex items-center gap-2.25">
                            <span class="text-[11.5px] text-slate-400">Show</span>
                            <select class="rounded-md border border-slate-200 bg-white px-2 py-1 text-[11.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                <option>10</option><option selected>25</option><option>50</option><option>100</option>
                            </select>
                            <span class="text-[11.5px] text-slate-400">per page &middot; showing 7 of 441 active records</span>
                        </div>
                        <div class="flex gap-1.25">
                            <button class="rounded-md border border-slate-200 bg-white px-2.75 py-1.5 text-[11.5px] font-medium text-slate-300 dark:bg-slate-900">Prev</button>
                            <button class="rounded-md border border-[#0d4c8f] bg-[#0d4c8f] px-2.75 py-1.5 text-[11.5px] font-semibold text-white">1</button>
                            <button class="rounded-md border border-slate-200 bg-white px-2.75 py-1.5 text-[11.5px] font-medium text-slate-500 dark:bg-slate-900">2</button>
                            <button class="rounded-md border border-slate-200 bg-white px-2.75 py-1.5 text-[11.5px] font-medium text-slate-500 dark:bg-slate-900">Next</button>
                        </div>
                    </div>
                </div>

                {{-- Initiate Withdrawal modal --}}
                <div x-show="wdModalOpen" x-cloak @click="wdModalOpen = false" class="fixed inset-0 z-[280] flex items-center justify-center bg-slate-900/60 p-3 sm:p-9">
                    <div @click.stop x-data="{ date: '2026-08-15', reason: 'Transfer to another school', dest: '' }" class="flex max-h-full w-155 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9.5 w-9.5 flex-none items-center justify-center rounded-[9px] bg-[#fef2f2]"><iconify-icon icon="solar:forbidden-circle-bold" width="19" class="text-[#b91c1c]"></iconify-icon></div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[14.5px] font-bold text-slate-900 dark:text-slate-100">Initiate Student Withdrawal</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Kyla Marie D. Santos — the record is retained and set to a withdrawal lifecycle status, never deleted.</div>
                            </div>
                            <button @click="wdModalOpen = false" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-400 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon></button>
                        </div>
                        <div class="nsb flex flex-1 flex-col gap-3.75 overflow-y-auto px-5.5 py-4.5">
                            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                                <div>
                                    <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Effective date</div>
                                    <input type="date" x-model="date" class="w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </div>
                                <div>
                                    <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Reason for withdrawal</div>
                                    <select x-model="reason" class="w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        @foreach ($wdReasons as $r)
                                            <option value="{{ $r }}">{{ $r }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Destination school (optional)</div>
                                <input x-model="dest" placeholder="e.g. ABC Academy, Dasmariñas City" class="w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </div>
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Parent letter of intent</div>
                                <div class="flex items-center gap-2.5 rounded-[9px] border border-dashed border-slate-300 bg-[#f8fafc] px-3.25 py-2.75 dark:border-slate-600 dark:bg-slate-800">
                                    <iconify-icon icon="solar:paperclip-linear" width="15" class="flex-none text-slate-400"></iconify-icon>
                                    <span class="min-w-0 flex-1 text-xs text-slate-500">No file attached</span>
                                    <button class="flex-none rounded-[7px] border border-slate-200 bg-white px-2.75 py-1.5 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-900">Attach scan</button>
                                </div>
                            </div>
                            <div class="rounded-[10px] border border-[#fde68a] bg-[#fffbeb] p-3.5">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2">
                                        <iconify-icon icon="solar:calculator-minimalistic-linear" width="15" class="text-[#a16207]"></iconify-icon>
                                        <span class="text-[12.5px] font-bold text-[#a16207]">Auto-computed tuition charge</span>
                                    </div>
                                    <span class="tabular-nums text-[15px] font-bold text-[#a16207]">{{ $wdChargeAmount }}</span>
                                </div>
                                <div class="mt-1.75 text-[11.5px] leading-relaxed text-[#78716c]">{{ $wdChargeBand }} — {{ $wdChargePct }}.</div>
                                <div class="mt-1 text-[10.5px] leading-snug text-[#a8a29e]">{{ $wdChargeBasis }}. Finance may override for approved discounts or compassionate adjustments.</div>
                            </div>
                            <div class="rounded-[10px] border border-slate-200 bg-[#f8fafc] p-3.5 dark:border-slate-800">
                                <div class="mb-2.25 text-[11px] font-bold uppercase tracking-wide text-slate-500">On submit, the system will</div>
                                <div class="flex flex-col gap-1.5">
                                    <div class="text-[11.5px] leading-relaxed text-slate-600">&bull; Set status to <strong class="text-[#c2410c]">Withdrawal Pending Clearance</strong> and route clearance tasks to Library, Class Adviser / Property, Guidance, and Finance.</div>
                                    <div class="text-[11.5px] leading-relaxed text-slate-600">&bull; Remove the learner from the active class roster, gradebooks, and attendance while preserving all historical records.</div>
                                    <div class="text-[11.5px] leading-relaxed text-slate-600">&bull; Keep SF10 / Form 137 locked, released only on official request from the receiving school.</div>
                                </div>
                            </div>
                        </div>
                        <div class="flex flex-none justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="wdModalOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="wdModalOpen = false; wdState = 'active'" class="flex items-center gap-1.75 rounded-lg border-none bg-[#b91c1c] px-4 py-2.5 text-[12.5px] font-semibold text-white"><iconify-icon icon="solar:forbidden-circle-bold" width="14"></iconify-icon>Submit Withdrawal</button>
                        </div>
                    </div>
                </div>

                {{-- Excel Batch Import Wizard --}}
                <div x-show="impOpen" x-cloak @click="impOpen = false" class="fixed inset-0 z-[300] flex items-center justify-center bg-slate-900/60 p-3 sm:p-9">
                    <div @click.stop class="flex max-h-full w-220 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9.5 w-9.5 flex-none items-center justify-center rounded-[9px] bg-[#eff6ff]"><iconify-icon icon="solar:import-bold" width="19" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[14.5px] font-bold text-slate-900 dark:text-slate-100">Import Learner Batch</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Bulk-ingest a DepEd School Form 1 export or feeder-school masterlist</div>
                            </div>
                            <button @click="impOpen = false" class="flex h-7 w-7 flex-none items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-400 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon></button>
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
                            <template x-if="impStep === 1">
                                <div class="flex flex-col gap-4">
                                    <div>
                                        <div class="mb-2.25 text-[11px] font-bold uppercase tracking-wide text-slate-500">What are you importing?</div>
                                        <div class="grid grid-cols-1 gap-2.75 sm:grid-cols-2">
                                            @foreach ($impScenarios as $sc)
                                                <button @click="impScenario = '{{ $sc['key'] }}'" :class="impScenario === '{{ $sc['key'] }}' ? 'border-[#0d4c8f] bg-[#f8fbff]' : 'border-slate-200 bg-white dark:bg-slate-900'" class="flex items-start gap-2.75 rounded-[11px] border-[1.5px] p-4 text-left dark:border-slate-700">
                                                    <div :class="impScenario === '{{ $sc['key'] }}' ? 'border-[#0d4c8f]' : 'border-slate-300'" class="mt-0.5 flex h-4 w-4 flex-none items-center justify-center rounded-full border-[1.5px] bg-white">
                                                        <span :class="impScenario === '{{ $sc['key'] }}' ? 'bg-[#0d4c8f]' : 'bg-transparent'" class="h-2 w-2 rounded-full"></span>
                                                    </div>
                                                    <div class="min-w-0">
                                                        <div class="text-[12.5px] font-bold text-slate-900 dark:text-slate-100">{{ $sc['title'] }}</div>
                                                        <div class="mt-0.75 text-[11px] leading-relaxed text-slate-500">{{ $sc['sub'] }}</div>
                                                        <div class="mt-1.5 text-[10.5px] font-semibold" style="color:{{ $sc['noteFg'] }}">{{ $sc['note'] }}</div>
                                                    </div>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="flex items-start gap-3.25 rounded-[11px] border border-[#dbeafe] bg-[#eff6ff] p-4">
                                        <iconify-icon icon="solar:download-minimalistic-bold" width="19" class="mt-0.5 flex-none text-[#0d4c8f]"></iconify-icon>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Start from the official template</div>
                                            <div class="mt-1 text-[11.5px] leading-relaxed text-slate-600">Arbitrary spreadsheets are rejected. Download the pre-formatted workbook, paste your LIS export into it, then upload — the column order below is what the validator expects.</div>
                                        </div>
                                        <button @click="impStep = 2" class="flex h-8.5 flex-none items-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] px-3.5 text-xs font-semibold text-white"><iconify-icon icon="solar:file-download-bold" width="15"></iconify-icon>Download .xlsx template</button>
                                    </div>
                                    <div class="overflow-hidden rounded-[11px] border border-slate-200 dark:border-slate-700">
                                        <div class="border-b border-slate-200 bg-[#f8fafc] px-4 py-2.75 text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:border-slate-700 dark:bg-slate-800">Template columns</div>
                                        <div class="grid grid-cols-1 gap-x-4 gap-y-2.75 p-4 sm:grid-cols-3">
                                            @foreach ($impColumnsNew as $c)
                                                <div class="flex items-start gap-2.25">
                                                    <span class="mt-1.5 h-1.5 w-1.5 flex-none rounded-full bg-[#0d4c8f]"></span>
                                                    <div class="min-w-0">
                                                        <div class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $c['name'] }}</div>
                                                        <div class="mt-0.25 text-[10.5px] text-slate-400">{{ $c['rule'] }}</div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        <template x-if="impScenario === 'legacy'">
                                            <div class="grid grid-cols-1 gap-x-4 gap-y-2.75 border-t border-slate-200 p-4 dark:border-slate-700 sm:grid-cols-3">
                                                @foreach ($impColumnsLegacy as $c)
                                                    <div class="flex items-start gap-2.25">
                                                        <span class="mt-1.5 h-1.5 w-1.5 flex-none rounded-full bg-[#0d4c8f]"></span>
                                                        <div class="min-w-0">
                                                            <div class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ $c['name'] }}</div>
                                                            <div class="mt-0.25 text-[10.5px] text-slate-400">{{ $c['rule'] }}</div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </template>
                                        <template x-if="impScenario === 'legacy'">
                                            <div class="flex items-start gap-2.25 border-t border-[#fde68a] bg-[#fffbeb] px-4 py-3.25">
                                                <iconify-icon icon="solar:info-circle-linear" width="14" class="mt-0.5 flex-none text-[#a16207]"></iconify-icon>
                                                <div class="text-[10.5px] leading-relaxed text-[#a16207]">The three clearance columns are read only for legacy migration — they let already-verified, already-paid learners land in the system without the Registrar re-checking hundreds of records by hand.</div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                            <template x-if="impStep === 2">
                                <div class="flex flex-col gap-3.5">
                                    <button @click="impFile = 'SF1_Grade7_Batch_2026.xlsx'" class="flex w-full flex-col items-center gap-2.75 rounded-xl border-2 border-dashed border-slate-300 bg-[#f8fafc] py-9.5 dark:border-slate-600 dark:bg-slate-800">
                                        <iconify-icon icon="solar:cloud-upload-bold" width="34" class="text-slate-400"></iconify-icon>
                                        <div class="text-[13.5px] font-semibold text-slate-700 dark:text-slate-300">Drop your spreadsheet here, or click to browse</div>
                                        <div class="text-[11.5px] text-slate-400">Accepts .xlsx, .xls, and .csv — up to 5,000 rows per batch</div>
                                    </button>
                                    <template x-if="impFile">
                                        <div class="flex items-center gap-3 rounded-[11px] border border-[#bbf7d0] bg-[#f0fdf4] p-3.5">
                                            <iconify-icon icon="solar:file-check-bold" width="19" class="flex-none text-[#15803d]"></iconify-icon>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="impFile"></div>
                                                <div class="mt-0.5 text-[11px] text-slate-500">184 KB &middot; 12 rows detected &middot; sheet "SF1-Register"</div>
                                            </div>
                                            <button @click="impFile = ''" class="flex-none rounded-[7px] border border-slate-200 bg-white px-3 py-1.5 text-[11.5px] font-semibold text-slate-500 dark:bg-slate-900">Remove</button>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <template x-if="impStep === 3">
                                <div class="flex flex-col gap-3.5">
                                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                        @foreach ($impSummary as $m)
                                            <div class="rounded-[11px] border p-3.5" style="border-color:{{ $m['border'] }};background:{{ $m['bg'] }}">
                                                <div class="text-[10px] font-bold uppercase tracking-wide" style="color:{{ $m['fg'] }}">{{ $m['label'] }}</div>
                                                <div class="mt-1 text-[22px] font-bold leading-none" style="color:{{ $m['fg'] }}">{{ $m['value'] }}</div>
                                                <div class="mt-1 text-[10.5px] text-slate-500">{{ $m['sub'] }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3.5 rounded-[10px] border border-slate-200 bg-[#f8fafc] p-3 dark:border-slate-700 dark:bg-slate-800">
                                        <div class="flex-none text-[11.5px] font-semibold text-slate-700 dark:text-slate-300">Duplicate LRN rows</div>
                                        <div class="flex gap-1.5">
                                            <button class="rounded-md border border-[#0d4c8f] bg-[#0d4c8f] px-3 py-1.75 text-[11.5px] font-semibold text-white">Skip duplicates (Default)</button>
                                            <button class="rounded-md border border-slate-200 bg-white px-3 py-1.75 text-[11.5px] font-semibold text-slate-500 dark:bg-slate-900">Update existing student records</button>
                                        </div>
                                    </div>
                                    <div class="overflow-x-auto rounded-[11px] border border-slate-200 dark:border-slate-700">
                                        <table class="w-full min-w-190 border-collapse text-xs">
                                            <thead>
                                                <tr class="bg-[#f8fafc] dark:bg-slate-800">
                                                    <th class="px-3.5 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">Row</th>
                                                    <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">LRN</th>
                                                    <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">Learner name</th>
                                                    <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">Grade level</th>
                                                    <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">Validation</th>
                                                    <th class="px-3 py-2.5 text-left text-[10px] font-bold uppercase tracking-wide text-slate-400">On import</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($impBatchRows as $r)
                                                    <tr class="border-t border-slate-100 dark:border-slate-800">
                                                        <td class="px-3.5 py-2.5 tabular-nums text-slate-400">{{ $r['n'] }}</td>
                                                        <td class="px-3 py-2.5 tabular-nums font-medium text-slate-700 dark:text-slate-300">{{ $r['lrn'] }}</td>
                                                        <td class="px-3 py-2.5 font-medium text-slate-700 dark:text-slate-300">{{ $r['name'] }}</td>
                                                        <td class="px-3 py-2.5 text-slate-500">{{ $r['level'] }}</td>
                                                        <td class="px-3 py-2.5">
                                                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-bold" style="background:{{ $r['tagBg'] }};color:{{ $r['tagFg'] }}">
                                                                <iconify-icon icon="{{ $r['tagIcon'] }}" width="12"></iconify-icon>{{ $r['tag'] }}
                                                            </span>
                                                            <div class="mt-0.75 text-[10.5px] text-slate-400">{{ $r['reason'] }}</div>
                                                        </td>
                                                        <td class="px-3 py-2.5">
                                                            <div class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">{{ $r['docState'] }}</div>
                                                            <div class="mt-0.75 text-[11px] font-semibold text-slate-600 dark:text-slate-400">{{ $r['payState'] }}</div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="flex items-start gap-2.5 rounded-[10px] border border-[#fde68a] bg-[#fffbeb] p-3">
                                        <iconify-icon icon="solar:info-circle-linear" width="14" class="mt-0.5 flex-none text-[#a16207]"></iconify-icon>
                                        <div class="text-[10.5px] leading-relaxed text-[#a16207]">Nothing is written to the registry until you commit. Rejected rows are skipped, not silently repaired — export the error log, correct the source sheet, and re-upload those rows as a second batch.</div>
                                    </div>
                                </div>
                            </template>
                            <template x-if="impStep === 4">
                                <div class="flex flex-col items-center gap-3.5 px-5 py-6.5 text-center">
                                    <div class="flex h-14 w-14 items-center justify-center rounded-full bg-[#f0fdf4]"><iconify-icon icon="solar:check-circle-bold" width="30" class="text-[#15803d]"></iconify-icon></div>
                                    <div>
                                        <div class="text-base font-bold text-slate-900 dark:text-slate-100">8 learners imported successfully</div>
                                        <div class="mx-auto mt-1.25 max-w-115 text-xs leading-relaxed text-slate-500" x-text="impScenario === 'legacy' ? 'Their document checklists and cashier ledgers were initialised straight from the spreadsheet, so already-verified and already-paid learners carry over untouched. Rejected and duplicate rows were skipped.' : 'They now appear in the master registry as Temporarily Enrolled, with a blank document checklist and a generated Statement of Account awaiting payment. Rejected and duplicate rows were skipped — correct them in the source sheet and re-upload as a second batch.'"></div>
                                    </div>
                                    <div class="w-full max-w-130 rounded-[10px] border border-slate-200 bg-[#f8fafc] p-3.5 text-left dark:border-slate-700 dark:bg-slate-800">
                                        <div class="mb-2 text-[10px] font-bold uppercase tracking-wide text-slate-400">Audit trail entry</div>
                                        <div class="text-[11.5px] leading-relaxed text-slate-600">8 students imported via Excel batch upload by Ma. Rosario Cruz (Registrar) on Aug 01, 2026 — source file <span x-text="impFile || 'SF1_Grade7_Batch_2026.xlsx'"></span>.</div>
                                    </div>
                                    <div class="grid w-full max-w-160 grid-cols-1 gap-3.25 text-left sm:grid-cols-2">
                                        @foreach ($impModulesNew as $m)
                                            <div class="rounded-[11px] border border-slate-200 bg-[#f8fafc] p-4 dark:border-slate-700 dark:bg-slate-800">
                                                <div class="mb-2.5 flex items-center gap-2">
                                                    <iconify-icon icon="{{ $m['icon'] }}" width="16" class="flex-none text-[#0d4c8f]"></iconify-icon>
                                                    <div class="text-[12.5px] font-bold text-[#0d4c8f]">{{ $m['title'] }}</div>
                                                </div>
                                                <div class="flex flex-col gap-1.75">
                                                    @foreach ($m['lines'] as $l)
                                                        <div class="text-[11px] leading-relaxed text-slate-600">&bull; {{ $l }}</div>
                                                    @endforeach
                                                </div>
                                                <div class="mt-2.75 flex items-center justify-between gap-2.5 border-t border-slate-300/40 pt-2.5">
                                                    <span class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Initial status</span>
                                                    <span class="rounded-full px-2.25 py-0.5 text-[10.5px] font-bold" style="background:{{ $m['tagBg'] }};color:{{ $m['tagFg'] }}">{{ $m['tag'] }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="flex flex-wrap justify-center gap-2.25">
                                        <button class="flex h-8.5 items-center gap-1.75 rounded-lg border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-500 dark:bg-slate-900"><iconify-icon icon="solar:file-text-linear" width="14"></iconify-icon>Download error log (4 skipped rows)</button>
                                        <button @click="impOpen = false" class="h-8.5 rounded-lg border-none bg-[#0d4c8f] px-4 text-xs font-semibold text-white">Back to registry</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                        <template x-if="impStep < 4">
                            <div class="flex flex-none items-center gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                <span class="flex-1 text-[11px] text-slate-400">Step <span x-text="impStep"></span> of 4</span>
                                <template x-if="impStep > 1">
                                    <button @click="impStep = impStep - 1" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Back</button>
                                </template>
                                <button @click="impStep = impStep + 1" class="flex items-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">
                                    <iconify-icon icon="solar:arrow-right-linear" width="14"></iconify-icon><span x-text="impStep === 3 ? 'Commit Import' : 'Continue'"></span>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- ================= ENROLLMENT STATUS ================= --}}
                <div x-show="activeTab === 'enrollment'">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="flex items-start justify-between rounded-xl border border-[#bbf7d0] bg-[#f0fdf4] p-5">
                            <div>
                                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-lg bg-[#dcfce7]">
                                    <iconify-icon icon="solar:verified-check-bold" width="21" class="text-[#16a34a]"></iconify-icon>
                                </div>
                                <p class="m-0 text-[13.5px] font-semibold text-slate-700">Officially Enrolled</p>
                                <p class="m-0 mt-0.75 max-w-80 text-[11.5px] leading-relaxed text-slate-500">All hard copies verified, payment cleared. Full portal access; SF10 release cleared.</p>
                            </div>
                            <h3 class="m-0 text-[30px] font-bold text-[#16a34a]">418</h3>
                        </div>
                        <div class="flex items-start justify-between rounded-xl border border-[#fde68a] bg-[#fffbeb] p-5">
                            <div>
                                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-lg bg-[#fef3c7]">
                                    <iconify-icon icon="solar:lock-keyhole-minimalistic-bold" width="21" class="text-[#d97706]"></iconify-icon>
                                </div>
                                <p class="m-0 text-[13.5px] font-semibold text-slate-700">Temporarily Enrolled</p>
                                <p class="m-0 mt-0.75 max-w-80 text-[11.5px] leading-relaxed text-slate-500">On roster with provisional grades. SF10 release on hold pending credentials.</p>
                            </div>
                            <h3 class="m-0 text-[30px] font-bold text-[#d97706]">23</h3>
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
                            <button @click="reminderConfirmOpen = true" :class="tempPicked.length ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="flex h-8 items-center gap-1.5 rounded-lg border px-3 text-[11.5px] font-semibold">
                                <iconify-icon icon="solar:letter-bold" width="14"></iconify-icon>
                                <span x-text="tempPicked.length ? 'Send reminder to ' + tempPicked.length + ' selected' : 'Send reminder to all'"></span>
                            </button>
                        </div>
                        <div class="border-b border-slate-100 p-3 dark:border-slate-800">
                            <div class="relative h-9 max-w-80">
                                <iconify-icon icon="solar:magnifer-linear" width="14" class="pointer-events-none absolute left-2.75 top-1/2 -translate-y-1/2 text-slate-400"></iconify-icon>
                                <input x-model="tempQuery" placeholder="Search by student name" class="box-border h-full w-full rounded-lg border border-slate-200 py-0 pl-7.5 pr-3 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </div>
                        </div>
                        <div class="nsb overflow-x-auto">
                        <table class="w-full min-w-165 border-collapse text-left text-[12.5px]">
                            <thead>
                                <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                    <th class="w-8.5 py-2.5 pl-5">
                                        <button @click="toggleAllTemp()" :class="tempAllPicked ? 'bg-[#0d4c8f] border-[#0d4c8f] text-white' : 'bg-white border-slate-300 text-transparent'" class="flex h-4.25 w-4.25 items-center justify-center rounded-[5px] border-[1.5px]">
                                            <iconify-icon icon="solar:check-read-linear" width="11"></iconify-icon>
                                        </button>
                                    </th>
                                    <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Student</th>
                                    <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Missing</th>
                                    <th class="px-3 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Undertaking deadline</th>
                                    <th class="px-5 py-2.5 text-right text-[11px] font-semibold uppercase tracking-wide text-slate-400">Convert</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($temporary as $t)
                                    <tr
                                        x-show="!officializedTemp.includes('{{ $t['name'] }}') && (!tempQuery.trim() || '{{ Str::lower($t['name']) }}'.includes(tempQuery.trim().toLowerCase()))"
                                        :class="tempPicked.includes('{{ $t['name'] }}') ? 'bg-[#f8fbff]' : 'bg-white dark:bg-slate-900'"
                                        class="border-b border-slate-100 dark:border-slate-800"
                                    >
                                        <td class="py-3 pl-5">
                                            <button @click="toggleTempPick('{{ $t['name'] }}')" :class="tempPicked.includes('{{ $t['name'] }}') ? 'bg-[#0d4c8f] border-[#0d4c8f] text-white' : 'bg-white border-slate-300 text-transparent'" class="flex h-4.25 w-4.25 items-center justify-center rounded-[5px] border-[1.5px]">
                                                <iconify-icon icon="solar:check-read-linear" width="11"></iconify-icon>
                                            </button>
                                        </td>
                                        <td class="px-3 py-3">
                                            <div @click="openProfile()" class="w-fit cursor-pointer font-medium uppercase tracking-wide text-slate-700 hover:text-[#0d4c8f] dark:text-slate-300">{{ $t['name'] }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $t['section'] }} <span class="text-slate-300">&middot;</span> From: {{ $t['fromSchool'] }}</div>
                                        </td>
                                        <td class="px-3 py-3">
                                            <span class="rounded-full bg-[#fee2e2] px-2.25 py-0.5 text-[10px] font-semibold text-[#b91c1c]">{{ $t['missing'] }}</span>
                                        </td>
                                        <td class="px-3 py-3 font-medium" :style="receivedTemp.includes('{{ $t['name'] }}') ? 'color:#16a34a' : 'color:{{ $t['dueColor'] }}'">
                                            <span x-text="receivedTemp.includes('{{ $t['name'] }}') ? 'Received Jul 30, 2026' : '{{ $t['due'] }}'"></span>
                                        </td>
                                        <td class="px-5 py-3 text-right">
                                            <div class="inline-flex gap-1.5">
                                                <button
                                                    x-show="{{ $t['done'] ? 'false' : 'true' }} && !receivedTemp.includes('{{ $t['name'] }}')"
                                                    @click="openEnrReceive('{{ $t['name'] }}')"
                                                    class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.75 py-1.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800"
                                                ><iconify-icon icon="solar:upload-minimalistic-linear" width="13"></iconify-icon>Receive Doc</button>
                                                <button
                                                    @click="({{ $t['done'] ? 'true' : 'false' }} || receivedTemp.includes('{{ $t['name'] }}')) && officializedTemp.push('{{ $t['name'] }}')"
                                                    :class="({{ $t['done'] ? 'true' : 'false' }} || receivedTemp.includes('{{ $t['name'] }}')) ? 'border-[#0d4c8f] bg-[#0d4c8f] text-white cursor-pointer' : 'border-slate-200 bg-[#f8fafc] text-slate-300 cursor-not-allowed dark:bg-slate-800'"
                                                    class="rounded-[7px] border px-3 py-1.75 text-[11.5px] font-semibold"
                                                ><span x-text="({{ $t['done'] ? 'true' : 'false' }} || receivedTemp.includes('{{ $t['name'] }}')) ? 'Make Official' : 'Locked'"></span></button>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    </div>

                    <div class="mt-5 flex items-start gap-3.5 rounded-xl border border-[#dbeafe] bg-[#eff6ff] p-5">
                        <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dbeafe]">
                            <iconify-icon icon="solar:scale-linear" width="18" class="text-[#0d4c8f]"></iconify-icon>
                        </div>
                        <div>
                            <div class="mb-1 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Basis: DepEd Order No. 03, s. 2018</div>
                            <p class="m-0 max-w-195 text-xs leading-relaxed text-slate-600">A learner attending classes with incomplete records is recorded as <strong class="text-slate-700">Temporarily Enrolled</strong> — included in the class roster with grades recorded provisionally, but release of the permanent record (SF10) stays on hold until credentials are submitted. Every conversion writes to the audit log with actor, timestamp, and reason.</p>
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
                                <div class="mt-0.5 text-[11.5px] text-slate-400" x-text="enrReceiveOf"></div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <div @dragover.prevent="enrRecvDragOver = true" @dragleave.prevent="enrRecvDragOver = false" @drop="onEnrRecvDrop($event)" :class="enrRecvFile ? 'border-[#bbf7d0] bg-[#f0fdf4]' : (enrRecvDragOver ? 'border-[#0d4c8f] bg-[#eff6ff]' : 'border-slate-300 bg-[#f8fafc]')" class="relative rounded-lg border-[1.5px] border-dashed p-3.5 text-center dark:border-slate-600 dark:bg-slate-800">
                                <input type="file" @change="onEnrRecvFile($event)" class="absolute inset-0 cursor-pointer opacity-0">
                                <iconify-icon :icon="enrRecvFile ? 'solar:file-check-bold' : 'solar:cloud-upload-bold'" width="20" :style="{ color: enrRecvFile ? '#16a34a' : '#94a3b8' }"></iconify-icon>
                                <div class="mt-1 text-[11.5px] text-slate-600 dark:text-slate-400" x-text="enrRecvFile ? enrRecvFile.name : 'Drag & drop or click to upload the scanned document'"></div>
                                <button x-show="enrRecvFile" @click="clearEnrRecvFile($event)" class="relative z-10 mt-1 text-[10.5px] font-semibold text-[#dc2626]">Remove</button>
                            </div>
                            <button type="button" @click="enrVerified = !enrVerified" class="flex items-center gap-2.25 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-left dark:bg-slate-800">
                                <span :class="enrVerified ? 'bg-[#0d4c8f] border-[#0d4c8f]' : 'bg-white border-slate-200'" class="flex h-4.25 w-4.25 flex-none items-center justify-center rounded-[5px] border-[1.5px]">
                                    <iconify-icon x-show="enrVerified" icon="solar:check-read-linear" width="11" class="text-white"></iconify-icon>
                                </span>
                                <span class="text-xs font-medium text-slate-700 dark:text-slate-300">Verified: document matches the missing requirement on file</span>
                            </button>
                            <div class="text-[11px] leading-relaxed text-slate-400">Receiving this document unlocks the <strong class="text-slate-700">Make Official</strong> conversion for this learner.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="closeEnrReceive()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="doEnrReceive()" :disabled="!enrVerified" :class="enrVerified ? 'opacity-100' : 'opacity-50'" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Confirm &amp; Mark Received</button>
                        </div>
                    </div>
                </div>

                {{-- ================= ANNOUNCEMENTS ================= --}}
                <div x-show="activeTab === 'announcements'" class="grid grid-cols-1 items-start gap-4.5 xl:grid-cols-[420px_1fr]">
                    {{-- Compose --}}
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Compose an announcement</div>
                            <div class="mt-0.5 text-[11.5px] text-slate-400">Published notices appear on the school website and the parent portal</div>
                        </div>
                        <div class="flex flex-col gap-3.5 px-5 py-4.5">
                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Headline</label>
                                <input x-model="annTitle" placeholder="e.g. Enrollment for S.Y. 2027–2028 opens April 1" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.75 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                            </div>
                            <div>
                                <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Message</label>
                                <div class="flex gap-1 rounded-t-lg border border-b-0 border-slate-200 bg-slate-100 p-1.5 dark:border-slate-700 dark:bg-slate-800">
                                    <button type="button" title="Bold" class="flex h-6.5 w-6.5 items-center justify-center rounded-md text-xs font-bold text-slate-700 dark:text-slate-300">B</button>
                                    <button type="button" title="Italic" class="flex h-6.5 w-6.5 items-center justify-center rounded-md text-xs italic text-slate-700 dark:text-slate-300">I</button>
                                    <button type="button" title="Bullet list" class="flex h-6.5 w-6.5 items-center justify-center rounded-md text-sm text-slate-700 dark:text-slate-300">&bull;</button>
                                </div>
                                <textarea x-model="annBody" rows="4" placeholder="Write in plain language a parent can act on — what, when, where, and what to bring." class="w-full resize-y rounded-b-lg border border-slate-200 bg-[#f8fafc] px-2.75 py-2.25 text-[12.5px] leading-relaxed text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"></textarea>
                                <div class="mt-1 text-[10.5px] text-slate-400">Supports **bold**, *italic*, and - bullet markdown — rendered on the website and portal.</div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-semibold text-slate-500">Category</label>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($annCats as $c)
                                        <button @click="annCat = '{{ $c['label'] }}'" :class="annCat === '{{ $c['label'] }}' ? 'bg-[#eff6ff] text-[#0d4c8f] border-[#bfdbfe]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="flex items-center gap-1.5 rounded-full border px-3 py-1.75 text-[11px] font-semibold">
                                            <span class="h-1.75 w-1.75 rounded-full" style="background:{{ $c['dot'] }}"></span>{{ $c['label'] }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-semibold text-slate-500">Where it appears</label>
                                <div class="flex flex-col gap-2">
                                    @foreach ($annChannels as $ch)
                                        <button
                                            @click="toggleAnnChannel('{{ $ch['key'] }}')"
                                            :class="annChannelsPicked.includes('{{ $ch['key'] }}') ? 'bg-[#eff6ff] border-[#bfdbfe]' : 'bg-white border-slate-200 dark:bg-slate-900'"
                                            class="flex w-full items-center gap-2.75 rounded-[10px] border px-3 py-2.5 text-left dark:border-slate-700"
                                        >
                                            <iconify-icon icon="{{ $ch['icon'] }}" width="16" :style="annChannelsPicked.includes('{{ $ch['key'] }}') ? 'color:#0d4c8f' : 'color:#94a3b8'" class="flex-none"></iconify-icon>
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">{{ $ch['label'] }}</span>
                                                <span class="mt-0.25 block text-[11px] text-slate-400">{{ $ch['sub'] }}</span>
                                            </span>
                                            <iconify-icon :icon="annChannelsPicked.includes('{{ $ch['key'] }}') ? 'solar:check-circle-bold' : 'solar:circle-linear'" width="16" :style="annChannelsPicked.includes('{{ $ch['key'] }}') ? 'color:#0d4c8f' : 'color:#cbd5e1'" class="flex-none"></iconify-icon>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Publish on</label>
                                    <input type="date" x-model="annDate" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                </div>
                                <div>
                                    <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Show until</label>
                                    <input type="date" x-model="annUntil" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                </div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[11px] font-semibold text-slate-500">Attachments</label>
                                <label class="flex cursor-pointer items-center gap-2.75 rounded-[10px] border-[1.5px] border-dashed border-slate-300 bg-[#f8fafc] px-3.5 py-3.25 dark:border-slate-600 dark:bg-slate-800">
                                    <iconify-icon icon="solar:cloud-upload-linear" width="19" class="flex-none text-[#0d4c8f]"></iconify-icon>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">Upload a file</span>
                                        <span class="mt-0.5 block text-[11px] text-slate-400">Drag and drop, or click to browse &middot; PDF, JPG, PNG, DOCX up to 10 MB</span>
                                    </span>
                                    <input type="file" multiple @change="onAnnFiles($event)" class="hidden">
                                </label>
                                <div class="mt-1.75 flex flex-wrap gap-1.5">
                                    <template x-for="(f, fi) in annFiles" :key="fi">
                                        <span class="flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-medium text-slate-600 dark:border-slate-700 dark:bg-slate-800">
                                            <iconify-icon icon="solar:file-linear" width="12" class="text-slate-400"></iconify-icon><span x-text="f.name"></span>
                                            <button type="button" @click="removeAnnFile(fi)" class="text-slate-400 hover:text-[#dc2626]"><iconify-icon icon="solar:close-circle-linear" width="12"></iconify-icon></button>
                                        </span>
                                    </template>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 rounded-[10px] border border-slate-100 p-2.75 dark:border-slate-800">
                                <div class="min-w-0 flex-1">
                                    <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-300">Pin to the top</div>
                                    <div class="mt-0.5 text-[11px] text-slate-400">Keeps it above other notices on both portals</div>
                                </div>
                                <button @click="annPin = !annPin" :class="annPin ? 'bg-[#16a34a] justify-end' : 'bg-slate-300 justify-start'" class="flex h-6 w-10.5 flex-none rounded-full p-0.75">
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
                            <button @click="saveAnnDraft()" class="h-9 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Save draft</button>
                            <button
                                @click="publishAnn()"
                                :class="(annTitle.trim() && annBody.trim() && annChannelsPicked.length) ? 'bg-[#0d4c8f] border-[#0d4c8f] text-white cursor-pointer' : 'bg-slate-100 border-slate-200 text-slate-300 cursor-not-allowed dark:bg-slate-800'"
                                class="flex h-9 items-center gap-1.75 whitespace-nowrap rounded-lg border px-3.5 text-[12.5px] font-semibold"
                            ><iconify-icon icon="solar:paper-plane-bold" width="15"></iconify-icon>Publish</button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-4.5">
                        {{-- Posted & scheduled notices --}}
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                <div class="min-w-50">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Posted &amp; scheduled notices</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">2 live &middot; 1 scheduled &middot; 1 draft</div>
                                </div>
                                <div class="flex gap-1.5">
                                    @foreach ($annFilters as $f)
                                        <button @click="annFilter = '{{ $f }}'" :class="annFilter === '{{ $f }}' ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="h-8 rounded-lg border px-3 text-[11.5px] font-semibold">{{ $f }}</button>
                                    @endforeach
                                </div>
                            </div>
                            <div class="flex flex-col gap-2.75 px-5 py-4">
                                @foreach ($annRows as $a)
                                    <template x-if="annFilter === 'All' || annFilter === '{{ $a['stateKey'] }}'">
                                        <div class="rounded-[11px] border p-4" :class="'{{ $a['live'] ? 'bg-white' : 'bg-[#fcfdfe]' }}'" style="border-color:{{ $a['live'] ? '#e2e8f0' : '#f1f5f9' }}">
                                            <div class="flex items-start gap-3">
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        @if ($a['pinned'])
                                                            <span title="Pinned to the top of both portals" class="flex h-5 w-5 flex-none items-center justify-center rounded-full border border-[#fed7aa] bg-[#fff7ed] text-[#c2620c]">
                                                                <iconify-icon icon="solar:pin-bold" width="12"></iconify-icon>
                                                            </span>
                                                        @endif
                                                        <span class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">{{ $a['title'] }}</span>
                                                        <span class="rounded-md border px-2.5 py-0.75 text-[10px] font-bold uppercase tracking-wide" style="border-color:{{ $a['catFg'] }};color:{{ $a['catFg'] }}">{{ $a['cat'] }}</span>
                                                        <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold tracking-wide" style="background:{{ $a['stateBg'] }};color:{{ $a['stateFg'] }}">{{ $a['state'] }}</span>
                                                    </div>
                                                    <div class="mt-1.5 text-[11.5px] leading-relaxed text-slate-500">{{ $a['body'] }}</div>
                                                    <div class="mt-2 flex flex-wrap items-center gap-2.5">
                                                        <span class="text-[11px] text-slate-400">{{ $a['when'] }}</span>
                                                        <span class="h-1 w-1 rounded-full bg-slate-200"></span>
                                                        <span class="text-[11px] text-slate-400">{{ $a['channels'] }}</span>
                                                    </div>
                                                </div>
                                                <div class="flex flex-none gap-1.5">
                                                    <button class="h-7.5 whitespace-nowrap rounded-lg border px-2.75 text-[11px] font-semibold" style="border-color:{{ $a['actBorder'] }};color:{{ $a['actFg'] }}">{{ $a['actLabel'] }}</button>
                                                    <button class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-800">
                                                        <iconify-icon icon="solar:pen-linear" width="14"></iconify-icon>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                @endforeach
                            </div>
                        </div>

                        {{-- School calendar --}}
                        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                                <div class="min-w-55">
                                    <div class="text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">School calendar — S.Y. 2026–2027</div>
                                    <div class="mt-0.5 text-[11.5px] text-slate-400">7 entries &middot; same entries the dashboard calendar uses</div>
                                </div>
                                <div class="flex gap-2">
                                    <button @click="openCalEntry()" class="flex h-8.5 items-center gap-1.5 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3.25 text-xs font-semibold text-[#0d4c8f] dark:bg-slate-900">
                                        <iconify-icon icon="solar:calendar-add-bold" width="14"></iconify-icon>Add entries
                                    </button>
                                    <button @click="genCalOpen = true" class="flex h-8.5 items-center gap-1.5 whitespace-nowrap rounded-lg border-none bg-[#0d4c8f] px-3.25 text-xs font-semibold text-white">
                                        <iconify-icon icon="solar:printer-bold" width="14"></iconify-icon>Generate calendar
                                    </button>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 gap-2.75 px-5 py-4 sm:grid-cols-2">
                                <template x-for="m in allCalMonths" :key="m.label">
                                    <div class="rounded-[10px] border border-slate-100 p-3.5 dark:border-slate-800">
                                        <div class="mb-2.5 flex items-center justify-between gap-2.5">
                                            <span class="text-[11px] font-bold uppercase tracking-wide text-[#0d4c8f]" x-text="m.label"></span>
                                            <span class="text-[10.5px] text-slate-400" x-text="m.count"></span>
                                        </div>
                                        <div class="flex flex-col gap-1.75">
                                            <template x-for="e in m.items" :key="e.id">
                                                <div class="flex items-center gap-2.25">
                                                    <span class="h-1.75 w-1.75 flex-none rounded-full" :style="{ background: e.color }"></span>
                                                    <span class="min-w-0 flex-1 truncate text-[11.5px] text-slate-700 dark:text-slate-300" x-text="e.title"></span>
                                                    <span class="flex-none tabular-nums text-[10.5px] text-slate-400" x-text="e.day"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                <p class="mt-8 text-center text-[11.5px] text-slate-400">&copy; 2026 My Messiah School of Cavite. All rights reserved.</p>

                {{-- Add calendar entry modal --}}
                <div x-show="calEntryOpen" x-cloak @click="closeCalEntry()" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/60 p-3 sm:p-10">
                    <div @click.stop class="w-105 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#eff6ff]"><iconify-icon icon="solar:calendar-add-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Add calendar entry</div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <div>
                                <label class="mb-1.25 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Title</label>
                                <input x-model="calEntryTitle" placeholder="e.g. Enrollment closes for late applicants" class="w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </div>
                            <div class="grid grid-cols-1 gap-2.75 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1.25 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Month</label>
                                    <input x-model="calEntryMonth" placeholder="e.g. September 2026" class="w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </div>
                                <div>
                                    <label class="mb-1.25 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Day</label>
                                    <input x-model="calEntryDay" placeholder="e.g. Sep 5" class="w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wide text-slate-400">Type</label>
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach (['Enrollment', 'Deadline', 'School Event', 'Holiday'] as $t)
                                        <button type="button" @click="calEntryType = '{{ $t }}'" :class="calEntryType === '{{ $t }}' ? 'bg-[#eff6ff] text-[#0d4c8f] border-[#bfdbfe]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3 py-1.5 text-[11px] font-semibold">{{ $t }}</button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="closeCalEntry()" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="addCalEntry()" :disabled="!calEntryValid" :class="calEntryValid ? 'opacity-100' : 'opacity-50'" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Add entry</button>
                        </div>
                    </div>
                </div>

                {{-- Generate calendar modal --}}
                <div x-show="genCalOpen" x-cloak @click="genCalOpen = false" class="fixed inset-0 z-[246] flex items-center justify-center bg-slate-900/60 p-3 sm:p-8">
                    <div @click.stop class="flex max-h-full w-260 max-w-full flex-col overflow-hidden rounded-[14px] bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3.5 border-b border-slate-100 px-6 py-4.5 dark:border-slate-800">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Generated school calendar</div>
                                <div class="mt-0.75 text-[11.5px] text-slate-400">S.Y. 2026–2027 &middot; <span x-text="genCountLabel"></span> &middot; this is what parents will see</div>
                            </div>
                            <button @click="genCalOpen = false" class="flex h-7 w-7 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon></button>
                        </div>
                        <div class="grid flex-1 grid-cols-1 overflow-auto lg:grid-cols-[340px_1fr] lg:overflow-hidden">
                            <div class="nsb overflow-y-auto border-b border-slate-100 p-5 dark:border-slate-800 lg:border-b-0 lg:border-r">
                                <div class="mb-2.75 flex flex-wrap items-center justify-between gap-3">
                                    <div class="text-[12px] font-bold uppercase tracking-wide text-slate-400">Choose what goes in</div>
                                    <div class="flex gap-1.75">
                                        <button @click="genSelectAll()" class="rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.25 text-[11px] font-semibold text-[#0d4c8f]">Select all</button>
                                        <button @click="genSelectNone()" class="rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.25 text-[11px] font-semibold text-slate-500">Clear</button>
                                    </div>
                                </div>
                                <div class="mb-3 flex flex-wrap gap-1.75">
                                    <template x-for="t in genTypeChips" :key="t.label">
                                        <button @click="t.toggle()" :class="t.off ? 'bg-white text-slate-400 border-slate-200' : 'bg-[#eff6ff] text-[#0d4c8f] border-[#bfdbfe]'" class="flex items-center gap-1.75 rounded-full border px-2.75 py-1.5 text-[11.5px] font-semibold">
                                            <span class="h-1.75 w-1.75 rounded-full" :style="{ background: t.dot }"></span><span x-text="t.label"></span><span class="opacity-65" x-text="t.count"></span>
                                        </button>
                                    </template>
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <template x-for="p in genPickList" :key="p.id">
                                        <button @click="toggleGenPick(p.id)" :class="p.on ? 'bg-[#f8fafc] border-[#dbeafe]' : 'bg-white border-slate-100'" class="flex items-center gap-2.25 rounded-lg border px-2.5 py-2 text-left">
                                            <span :class="p.on ? 'bg-[#0d4c8f] border-[#0d4c8f]' : 'bg-white border-slate-300'" class="flex h-4 w-4 flex-none items-center justify-center rounded-[5px] border-[1.5px]">
                                                <iconify-icon x-show="p.on" icon="solar:check-read-linear" width="10" class="text-white"></iconify-icon>
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="block truncate text-[11.5px] font-medium" :class="p.on ? 'text-slate-700' : 'text-slate-400'" x-text="p.title"></span>
                                                <span class="mt-0.25 block text-[10px] text-slate-400" x-text="p.month + ' ' + p.day + ' · ' + p.type"></span>
                                            </span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                            <div class="nsb overflow-y-auto bg-[#f8fafc] p-5.5">
                                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                                    <div class="bg-gradient-to-br from-[#0a3a6e] to-[#0a2540] px-6 py-5 text-center">
                                        <div class="text-[11px] font-bold uppercase tracking-[.14em] text-[#fde047]">My Messiah School of Cavite</div>
                                        <div class="mt-1.5 text-[19px] font-bold text-white">School Calendar 2026–2027</div>
                                        <div class="mt-1 text-[11.5px] text-[#8fb3d9]">Dasmariñas, Cavite &middot; DepEd School ID 408921</div>
                                    </div>
                                    <div class="flex flex-col gap-4.5 px-6 py-5.5">
                                        <template x-for="m in genMonths" :key="m.label">
                                            <div>
                                                <div class="mb-2.5 border-b-[1.5px] border-[#dbeafe] pb-1.75 text-[12px] font-bold uppercase tracking-wide text-[#0d4c8f]" x-text="m.label"></div>
                                                <div class="flex flex-col gap-2">
                                                    <template x-for="e in m.items" :key="e.id">
                                                        <div class="flex items-baseline gap-3">
                                                            <span class="w-13 flex-none text-[12px] font-bold tabular-nums text-slate-900 dark:text-slate-100" x-text="e.day"></span>
                                                            <span class="min-w-0 flex-1 text-[12.5px] text-slate-700 dark:text-slate-300" x-text="e.title"></span>
                                                            <span class="flex-none rounded-full px-2 py-0.5 text-[9.5px] font-bold tracking-wide" :style="{ background: e.color + '1a', color: e.color }" x-text="e.type"></span>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                        <div class="border-t border-slate-100 pt-3.5 text-[10.5px] leading-relaxed text-slate-400">Dates may change with prior notice from the Registrar's Office. Issued Jul 30, 2026.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-3 border-t border-slate-100 px-6 py-3.5 dark:border-slate-800">
                            <span class="text-[11px] text-slate-400">Published calendars sync to the Student &amp; Parent Portal automatically.</span>
                            <div class="flex gap-2.25">
                                <button class="flex h-9 items-center gap-1.75 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">
                                    <iconify-icon icon="solar:download-minimalistic-linear" width="15"></iconify-icon>Export PDF
                                </button>
                                <button @click="publishCalendar()" class="flex h-9 items-center gap-1.75 whitespace-nowrap rounded-lg border border-[#0d4c8f] bg-[#0d4c8f] px-3.5 text-[12.5px] font-semibold text-white">
                                    <iconify-icon icon="solar:paper-plane-bold" width="15"></iconify-icon>Publish to portals
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>

        {{-- TOAST --}}
        <div x-show="toast" x-cloak x-transition class="fixed bottom-6 left-1/2 z-90 flex w-max max-w-[calc(100vw-32px)] -translate-x-1/2 items-center gap-2.25 rounded-[10px] bg-slate-900 px-5 py-3 text-[12.5px] font-semibold text-white shadow-[0_12px_32px_rgba(15,23,42,.3)]">
            <iconify-icon icon="solar:check-circle-bold" width="16" class="text-emerald-400"></iconify-icon><span x-text="toast"></span>
        </div>
    </div>
</x-layout>
