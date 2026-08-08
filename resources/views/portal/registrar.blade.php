@php
$navGroups = [
    ['title' => 'Main Operations', 'items' => [
        ['tab' => 'dashboard', 'icon' => 'solar:chart-square-bold', 'label' => 'Dashboard', 'count' => 4],
        ['tab' => 'review', 'icon' => 'solar:document-add-bold', 'label' => 'Admission Review', 'count' => 12],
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
        ['tab' => 'audit', 'icon' => 'solar:lock-keyhole-minimalistic-bold', 'label' => 'Audit Log', 'count' => null],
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

// DASHBOARD
$stats = [
    ['icon' => 'solar:users-group-rounded-bold', 'tileBg' => '#eef2ff', 'tileFg' => '#6366f1', 'value' => '441', 'label' => 'Total Enrolled', 'sub' => 'Active students, all levels', 'delta' => '+42 vs. last school year', 'deltaColor' => '#22c55e', 'deltaIcon' => 'solar:arrow-up-linear'],
    ['icon' => 'solar:document-add-linear', 'tileBg' => '#eff6ff', 'tileFg' => '#3b82f6', 'value' => '12', 'label' => 'Pending Review', 'sub' => 'Awaiting registrar action', 'delta' => '3 waiting over 7 days', 'deltaColor' => '#ef4444', 'deltaIcon' => 'solar:danger-triangle-bold'],
    ['icon' => 'solar:refresh-linear', 'tileBg' => '#fefce8', 'tileFg' => '#eab308', 'value' => '4', 'label' => 'For Resubmission', 'sub' => 'Flagged scans', 'delta' => 'Parents notified by email', 'deltaColor' => '#94a3b8', 'deltaIcon' => 'solar:letter-bold'],
    ['icon' => 'solar:documents-linear', 'tileBg' => '#f0fdf4', 'tileFg' => '#22c55e', 'value' => '7', 'label' => 'Hard Copy Pending', 'sub' => 'Approved, awaiting on-site', 'delta' => '+3 scheduled this week', 'deltaColor' => '#22c55e', 'deltaIcon' => 'solar:arrow-up-linear'],
    ['icon' => 'solar:lock-keyhole-minimalistic-linear', 'tileBg' => '#faf5ff', 'tileFg' => '#a855f7', 'value' => '23', 'label' => 'Temporarily Enrolled', 'sub' => 'SF10 release on hold', 'delta' => '5 deadlines this month', 'deltaColor' => '#ef4444', 'deltaIcon' => 'solar:calendar-bold'],
];

$dashQueue = [
    ['name' => 'Andrei Luis M. Bautista', 'code' => 'APP-26-0417', 'level' => 'Grade 11 — STEM', 'type' => 'New', 'age' => '4 days', 'ageColor' => '#64748b', 'status' => 'Pending Review', 'chipBg' => '#e0f2fe', 'chipFg' => '#0284c7'],
    ['name' => 'Kyla Marie D. Santos', 'code' => 'APP-26-0412', 'level' => 'Grade 8', 'type' => 'Transferee', 'age' => '6 days', 'ageColor' => '#64748b', 'status' => 'For Resubmission', 'chipBg' => '#ffedd5', 'chipFg' => '#c2410c'],
    ['name' => 'Jomar C. Villanueva', 'code' => 'APP-26-0421', 'level' => 'Grade 1', 'type' => 'New', 'age' => '2 days', 'ageColor' => '#64748b', 'status' => 'Enrolled', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d'],
    ['name' => 'Precious Anne R. Lim', 'code' => 'APP-26-0409', 'level' => 'Grade 11 — ABM', 'type' => 'New', 'age' => '8 days', 'ageColor' => '#dc2626', 'status' => 'Awaiting Payment', 'chipBg' => '#fef9c3', 'chipFg' => '#a16207'],
    ['name' => 'Nathaniel P. Ocampo', 'code' => 'APP-26-0398', 'level' => 'Grade 9', 'type' => 'Balik-Aral', 'age' => '11 days', 'ageColor' => '#dc2626', 'status' => 'Pending Review', 'chipBg' => '#e0f2fe', 'chipFg' => '#0284c7'],
];

$alerts = [
    ['icon' => 'solar:clock-circle-linear', 'text' => 'Applications pending over 7 days', 'count' => '3', 'bg' => '#fef2f2', 'border' => '#fecaca', 'fg' => '#dc2626'],
    ['icon' => 'solar:danger-triangle-bold', 'text' => 'Flagged scans with no resubmission', 'count' => '4', 'bg' => '#fffbeb', 'border' => '#fde68a', 'fg' => '#d97706'],
    ['icon' => 'solar:calendar-bold', 'text' => 'Affidavit deadlines this month', 'count' => '5', 'bg' => '#fffbeb', 'border' => '#fde68a', 'fg' => '#d97706'],
    ['icon' => 'solar:letter-bold', 'text' => 'Record requests from other schools', 'count' => '2', 'bg' => '#eff6ff', 'border' => '#bfdbfe', 'fg' => '#2563eb'],
    ['icon' => 'solar:user-check-bold', 'text' => 'Balik-Aral lookups awaiting verification', 'count' => '1', 'bg' => '#faf5ff', 'border' => '#e9d5ff', 'fg' => '#9333ea'],
];

$quickActions = [
    ['icon' => 'solar:printer-bold', 'label' => 'Print SF1 (School Register)', 'fg' => '#16a34a', 'border' => '#86efac'],
    ['icon' => 'solar:user-check-bold', 'label' => 'Balik-Aral Lookup', 'fg' => '#9333ea', 'border' => '#d8b4fe'],
    ['icon' => 'solar:documents-bold', 'label' => 'SF10 Request Tracker', 'fg' => '#ea580c', 'border' => '#fdba74'],
];

$bars = [
    ['label' => 'Officially Enrolled', 'value' => '418', 'pct' => '94.8', 'color' => '#22c55e'],
    ['label' => 'Temporarily Enrolled', 'value' => '23', 'pct' => '5.2', 'color' => '#f29c35'],
    ['label' => 'Pending Review (applicants)', 'value' => '12', 'pct' => '2.7', 'color' => '#3b82f6'],
    ['label' => 'For Resubmission', 'value' => '4', 'pct' => '0.9', 'color' => '#a855f7'],
];

$statusSlices = [
    ['color' => '#22c55e', 'label' => 'Officially Enrolled', 'value' => '418', 'pct' => '88.4%'],
    ['color' => '#f29c35', 'label' => 'Temporarily Enrolled', 'value' => '23', 'pct' => '4.9%'],
    ['color' => '#3b82f6', 'label' => 'Pending Review', 'value' => '12', 'pct' => '2.5%'],
    ['color' => '#a855f7', 'label' => 'For Resubmission', 'value' => '4', 'pct' => '0.8%'],
    ['color' => '#94a3b8', 'label' => 'Hard Copy Pending', 'value' => '7', 'pct' => '1.5%'],
    ['color' => '#6366f1', 'label' => 'Balik-Aral', 'value' => '4', 'pct' => '0.8%'],
    ['color' => '#dc2626', 'label' => 'Withdrawn', 'value' => '5', 'pct' => '1.1%'],
];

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

// ADMISSION REVIEW
$reviewFilters = [
    ['label' => 'All', 'count' => 4, 'bg' => '#0d4c8f', 'fg' => '#fff', 'border' => '#0d4c8f'],
    ['label' => 'Pending Review', 'count' => 3, 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
    ['label' => 'For Resubmission', 'count' => 1, 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
    ['label' => 'Approved – Awaiting On-Site', 'count' => 0, 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
    ['label' => 'Awaiting Payment', 'count' => 1, 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
    ['label' => 'Expired / Forfeited', 'count' => 0, 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
];
$gradeOptions = ['All grade levels', 'Grade 1', 'Grade 8', 'Grade 9', 'Grade 11', 'Grade 12'];

$applicants = [
    [
        'name' => 'Andrei Luis M. Bautista', 'code' => 'APP-26-0417', 'level' => 'Grade 11 — STEM', 'type' => 'New',
        'submitted' => 'Jul 24, 2026', 'age' => '4 days', 'ageColor' => '#94a3b8', 'docs' => '4/5', 'docColor' => '#a16207',
        'status' => 'Pending Review', 'chipBg' => '#e0f2fe', 'chipFg' => '#0284c7', 'voucher' => 'VP-PUBLIC · 100%', 'idle' => true,
        'lifecycleLabel' => 'Day 3 reminder sent', 'lifecycleBg' => '#f1f5f9', 'lifecycleFg' => '#64748b', 'daysLeft' => 26,
        'guardianEmail' => 'Marites M. Bautista’s email on file',
        'fields' => [
            ['label' => 'LRN', 'value' => 'Requesting new LRN'],
            ['label' => 'Date of birth', 'value' => 'Mar 14, 2010'],
            ['label' => 'Sex', 'value' => 'Male'],
            ['label' => 'Previous school', 'value' => 'Molino National HS'],
            ['label' => 'Guardian', 'value' => 'Marites M. Bautista'],
            ['label' => 'Contact', 'value' => '0917 442 8830'],
        ],
        'documents' => [
            ['name' => 'PSA Birth Certificate', 'note' => 'Clear scan — name matches form', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'Form 138 / SF9', 'note' => 'Grade 10 report card, complete', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => '2x2 Photo', 'note' => 'White background, recent', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'SHS Voucher Certificate', 'note' => 'QVR certificate via PEAC OVAP', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'Good Moral Certificate', 'note' => 'Marked “To Follow” by applicant', 'finalLabel' => 'Pending', 'finalBg' => '#fef3c7', 'finalFg' => '#a16207'],
        ],
    ],
    [
        'name' => 'Kyla Marie D. Santos', 'code' => 'APP-26-0412', 'level' => 'Grade 8', 'type' => 'Transferee',
        'submitted' => 'Jul 22, 2026', 'age' => '6 days', 'ageColor' => '#94a3b8', 'docs' => '3/5', 'docColor' => '#a16207',
        'status' => 'For Resubmission', 'chipBg' => '#ffedd5', 'chipFg' => '#c2410c', 'voucher' => 'ESC-JHS', 'idle' => true,
        'lifecycleLabel' => 'Day 3 reminder sent', 'lifecycleBg' => '#f1f5f9', 'lifecycleFg' => '#64748b', 'daysLeft' => 24,
        'guardianEmail' => 'Danilo D. Santos’s email on file',
        'fields' => [
            ['label' => 'LRN', 'value' => '136271090845'],
            ['label' => 'Date of birth', 'value' => 'Aug 02, 2013'],
            ['label' => 'Sex', 'value' => 'Female'],
            ['label' => 'Previous school', 'value' => 'St. Jerome Academy'],
            ['label' => 'Guardian', 'value' => 'Danilo D. Santos'],
            ['label' => 'Contact', 'value' => '0928 771 0093'],
        ],
        'documents' => [
            ['name' => 'PSA Birth Certificate', 'note' => 'Approved', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'Form 138 / SF9', 'note' => 'Blurry — bottom third unreadable', 'finalLabel' => 'Flagged', 'finalBg' => '#fef2f2', 'finalFg' => '#b91c1c'],
            ['name' => '2x2 Photo', 'note' => 'Approved', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'Form 137 / SF10', 'note' => 'Not yet released by previous school', 'finalLabel' => 'Pending', 'finalBg' => '#fef3c7', 'finalFg' => '#a16207'],
            ['name' => 'Good Moral Certificate', 'note' => 'Approved', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
        ],
    ],
    [
        'name' => 'Jomar C. Villanueva', 'code' => 'APP-26-0421', 'level' => 'Grade 1', 'type' => 'New',
        'submitted' => 'Jul 26, 2026', 'age' => '2 days', 'ageColor' => '#94a3b8', 'docs' => '3/3', 'docColor' => '#16a34a',
        'status' => 'Enrolled', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'voucher' => 'NON-VOUCHER', 'idle' => false,
        'guardianEmail' => 'Elena C. Villanueva’s email on file',
        'fields' => [
            ['label' => 'LRN', 'value' => 'Requesting new LRN'],
            ['label' => 'Date of birth', 'value' => 'Jun 19, 2020'],
            ['label' => 'Sex', 'value' => 'Male'],
            ['label' => 'Previous school', 'value' => 'MMSC Kinder'],
            ['label' => 'Guardian', 'value' => 'Elena C. Villanueva'],
            ['label' => 'Contact', 'value' => '0995 330 1174'],
        ],
        'documents' => [
            ['name' => 'PSA Birth Certificate', 'note' => 'Clear scan', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => '2x2 Photo', 'note' => 'Approved', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'Kinder Certificate', 'note' => 'Issued by MMSC', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
        ],
    ],
    [
        'name' => 'Precious Anne R. Lim', 'code' => 'APP-26-0409', 'level' => 'Grade 11 — ABM', 'type' => 'New',
        'submitted' => 'Jul 20, 2026', 'age' => '8 days', 'ageColor' => '#dc2626', 'docs' => '5/5', 'docColor' => '#16a34a',
        'status' => 'Awaiting Payment', 'chipBg' => '#fef9c3', 'chipFg' => '#a16207', 'voucher' => 'VP-ESC · 80%', 'idle' => true,
        'lifecycleLabel' => 'Day 7 reminder sent', 'lifecycleBg' => '#fef3c7', 'lifecycleFg' => '#a16207', 'daysLeft' => 22,
        'guardianEmail' => 'Roberto R. Lim’s email on file',
        'fields' => [
            ['label' => 'LRN', 'value' => '107338291044'],
            ['label' => 'Date of birth', 'value' => 'Nov 28, 2009'],
            ['label' => 'Sex', 'value' => 'Female'],
            ['label' => 'Previous school', 'value' => 'MMSC Junior High'],
            ['label' => 'Guardian', 'value' => 'Roberto R. Lim'],
            ['label' => 'Contact', 'value' => '0917 220 5561'],
        ],
        'documents' => [
            ['name' => 'PSA Birth Certificate', 'note' => 'Verified against hard copy', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'Form 138 / SF9', 'note' => 'Verified', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => '2x2 Photo', 'note' => 'Verified', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'ESC Certificate', 'note' => 'Continuing grantee', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'Good Moral Certificate', 'note' => 'Verified', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
        ],
    ],
    [
        'name' => 'Nathaniel P. Ocampo', 'code' => 'APP-26-0398', 'level' => 'Grade 9', 'type' => 'Balik-Aral',
        'submitted' => 'Jul 17, 2026', 'age' => '11 days', 'ageColor' => '#dc2626', 'docs' => '2/3', 'docColor' => '#a16207',
        'status' => 'Pending Review', 'chipBg' => '#e0f2fe', 'chipFg' => '#0284c7', 'voucher' => 'ESC-JHS', 'idle' => true,
        'lifecycleLabel' => 'Day 7 reminder sent', 'lifecycleBg' => '#fef3c7', 'lifecycleFg' => '#a16207', 'daysLeft' => 19,
        'guardianEmail' => 'Cristina P. Ocampo’s email on file',
        'fields' => [
            ['label' => 'LRN', 'value' => '119402877163'],
            ['label' => 'Date of birth', 'value' => 'Jan 09, 2012'],
            ['label' => 'Sex', 'value' => 'Male'],
            ['label' => 'Last attended', 'value' => 'MMSC — SY 2024–2025'],
            ['label' => 'Guardian', 'value' => 'Cristina P. Ocampo'],
            ['label' => 'Contact', 'value' => '0906 118 7742'],
        ],
        'documents' => [
            ['name' => 'Last SF10 on file', 'note' => 'Retrieved from archive', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'Explanation of gap', 'note' => 'One-year work leave, notarized', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => '2x2 Photo', 'note' => 'Awaiting upload', 'finalLabel' => 'Pending', 'finalBg' => '#fef3c7', 'finalFg' => '#a16207'],
        ],
    ],
    [
        'name' => 'Sofia Isabel T. Reyes', 'code' => 'APP-26-0423', 'level' => 'Grade 12 — HUMSS', 'type' => 'Transferee',
        'submitted' => 'Jul 27, 2026', 'age' => '1 day', 'ageColor' => '#94a3b8', 'docs' => '4/6', 'docColor' => '#a16207',
        'status' => 'Pending Review', 'chipBg' => '#e0f2fe', 'chipFg' => '#0284c7', 'voucher' => 'VP-QVR · 80%', 'idle' => true,
        'lifecycleLabel' => 'No reminder yet', 'lifecycleBg' => '#f1f5f9', 'lifecycleFg' => '#64748b', 'daysLeft' => 29,
        'guardianEmail' => 'Angelo T. Reyes’s email on file',
        'fields' => [
            ['label' => 'LRN', 'value' => '128776301992'],
            ['label' => 'Date of birth', 'value' => 'Feb 21, 2009'],
            ['label' => 'Sex', 'value' => 'Female'],
            ['label' => 'Previous school', 'value' => 'Imus Institute'],
            ['label' => 'Guardian', 'value' => 'Angelo T. Reyes'],
            ['label' => 'Contact', 'value' => '0919 664 2287'],
        ],
        'documents' => [
            ['name' => 'PSA Birth Certificate', 'note' => 'Clear scan', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'Form 138 / SF9', 'note' => 'Grade 11 complete', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => '2x2 Photo', 'note' => 'Approved', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'Form 137 / SF10', 'note' => 'Affidavit of Undertaking signed', 'finalLabel' => 'Pending', 'finalBg' => '#fef3c7', 'finalFg' => '#a16207'],
            ['name' => 'Voucher Certificate', 'note' => 'PEAC OVAP result attached', 'finalLabel' => 'Verified', 'finalBg' => '#dcfce7', 'finalFg' => '#15803d'],
            ['name' => 'Good Moral Certificate', 'note' => 'To follow', 'finalLabel' => 'Pending', 'finalBg' => '#fef3c7', 'finalFg' => '#a16207'],
        ],
    ],
];

$cheatRows = [
    ['what' => 'Next / previous application', 'key' => 'J  /  K'],
    ['what' => 'Open document 1–6 in the viewer', 'key' => '1 – 6'],
    ['what' => 'Verify the open document', 'key' => 'V'],
    ['what' => 'Flag the application', 'key' => 'F'],
    ['what' => 'Verify all + approve, load next', 'key' => 'A'],
    ['what' => 'Close viewer or modal', 'key' => 'Esc'],
    ['what' => 'Show this cheat sheet', 'key' => '?'],
];

$flagReasons = [
    ['label' => 'Blurry Scan'],
    ['label' => 'Cropped Margins'],
    ['label' => 'Incorrect File'],
    ['label' => 'Expired / Outdated'],
];

$actionPresetsFlag = [
    ['label' => 'Blurry / unreadable scan'],
    ['label' => 'Cropped margins'],
    ['label' => 'Incorrect file uploaded'],
    ['label' => 'Details do not match'],
    ['label' => 'Missing required document'],
];
$actionPresetsReject = [
    ['label' => 'No slots available'],
    ['label' => 'Requirements not met'],
    ['label' => 'No response to follow-ups'],
    ['label' => 'Duplicate application'],
    ['label' => 'Withdrawn by parent'],
];

// Application form modal — representative record (Andrei Luis M. Bautista, APP-26-0417)
$appSubmitted = 'Jul 24, 2026';
$appFilledBy = 'Parent / Guardian';
$appSections = [
    ['step' => '1', 'title' => 'Program Selection', 'fields' => [
        ['label' => 'Program applied for', 'value' => 'Grade 11 — STEM'],
        ['label' => 'Applicant type', 'value' => 'New'],
        ['label' => 'Voucher / Subsidy', 'value' => 'VP-PUBLIC · 100%'],
        ['label' => 'School year', 'value' => 'S.Y. 2026–2027'],
        ['label' => 'Application code', 'value' => 'APP-26-0417'],
        ['label' => 'Preferred schedule', 'value' => 'Regular (AM/PM)'],
    ]],
    ['step' => '2', 'title' => 'Student Information', 'fields' => [
        ['label' => 'Last name', 'value' => 'Bautista'],
        ['label' => 'First name', 'value' => 'Andrei Luis'],
        ['label' => 'Middle name', 'value' => 'M'],
        ['label' => 'Suffix', 'value' => '—'],
        ['label' => 'LRN', 'value' => 'Requesting new LRN'],
        ['label' => 'Date of birth', 'value' => 'Mar 14, 2010'],
        ['label' => 'Sex', 'value' => 'Male'],
        ['label' => 'Place of birth', 'value' => 'Dasmariñas City, Cavite'],
        ['label' => 'Nationality', 'value' => 'Filipino'],
        ['label' => 'Religion', 'value' => 'Roman Catholic'],
        ['label' => 'Mother tongue', 'value' => 'Tagalog'],
        ['label' => '4Ps beneficiary', 'value' => 'No'],
    ]],
    ['step' => '2', 'title' => 'Family & Guardian', 'fields' => [
        ['label' => 'Father’s name', 'value' => 'Ernesto R. Bautista'],
        ['label' => 'Father’s occupation', 'value' => 'Jeepney Operator'],
        ['label' => 'Father’s contact', 'value' => '0917 331 5520'],
        ['label' => 'Mother’s maiden name', 'value' => 'Marites Mendoza'],
        ['label' => 'Mother’s occupation', 'value' => 'Sari-sari Store Owner'],
        ['label' => 'Mother’s contact', 'value' => '0917 442 8830'],
        ['label' => 'Guardian', 'value' => 'Marites M. Bautista'],
        ['label' => 'Relationship', 'value' => 'Mother'],
        ['label' => 'Guardian contact', 'value' => '0917 442 8830'],
    ]],
    ['step' => '2', 'title' => 'Home Address', 'fields' => [
        ['label' => 'House no. / Street', 'value' => 'Blk 7 Lot 12, Sampaguita St.'],
        ['label' => 'Barangay', 'value' => 'Brgy. San Gabriel'],
        ['label' => 'City / Municipality', 'value' => 'General Mariano Alvarez'],
        ['label' => 'Province', 'value' => 'Cavite'],
        ['label' => 'Zip code', 'value' => '4117'],
        ['label' => 'Contact number', 'value' => '0917 442 8830'],
    ]],
    ['step' => '3', 'title' => 'Previous School', 'fields' => [
        ['label' => 'Last school attended', 'value' => 'Molino National HS'],
        ['label' => 'School type', 'value' => 'Public'],
        ['label' => 'Last level completed', 'value' => 'Grade 10'],
    ]],
];
$appDocuments = [
    ['name' => 'PSA Birth Certificate', 'note' => 'Verified', 'noteColor' => '#94a3b8'],
    ['name' => 'Form 138 / SF9', 'note' => 'Verified', 'noteColor' => '#94a3b8'],
    ['name' => '2x2 Photo', 'note' => 'Verified', 'noteColor' => '#94a3b8'],
    ['name' => 'SHS Voucher Certificate', 'note' => 'Verified', 'noteColor' => '#94a3b8'],
    ['name' => 'Good Moral Certificate', 'note' => 'Pending', 'noteColor' => '#a16207'],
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
    ['id' => 's1', 'name' => 'Grade 11 — STEM A', 'level' => 'Grade 11', 'strand' => 'STEM', 'adviser' => 'Mr. Joel Ramirez', 'count' => 3, 'cap' => 40, 'pct' => '8%', 'color' => '#22c55e', 'capBadge' => 'OPEN', 'capBg' => '#dcfce7', 'capFg' => '#15803d', 'adviserColor' => '#64748b'],
    ['id' => 's2', 'name' => 'Grade 11 — STEM B', 'level' => 'Grade 11', 'strand' => 'STEM', 'adviser' => 'Ms. Karen Villanueva', 'count' => 2, 'cap' => 40, 'pct' => '5%', 'color' => '#22c55e', 'capBadge' => 'OPEN', 'capBg' => '#dcfce7', 'capFg' => '#15803d', 'adviserColor' => '#64748b'],
    ['id' => 's3', 'name' => 'Grade 11 — ABM Aquinas', 'level' => 'Grade 11', 'strand' => 'ABM', 'adviser' => 'Mrs. Liza Fernandez', 'count' => 3, 'cap' => 35, 'pct' => '9%', 'color' => '#22c55e', 'capBadge' => 'OPEN', 'capBg' => '#dcfce7', 'capFg' => '#15803d', 'adviserColor' => '#64748b'],
    ['id' => 's4', 'name' => 'Grade 12 — HUMSS Loyola', 'level' => 'Grade 12', 'strand' => 'HUMSS', 'adviser' => 'Mr. Paolo Diaz', 'count' => 2, 'cap' => 35, 'pct' => '6%', 'color' => '#22c55e', 'capBadge' => 'OPEN', 'capBg' => '#dcfce7', 'capFg' => '#15803d', 'adviserColor' => '#64748b'],
    ['id' => 's5', 'name' => 'Grade 12 — GAS Xavier', 'level' => 'Grade 12', 'strand' => 'GAS', 'adviser' => 'Unassigned', 'count' => 0, 'cap' => 35, 'pct' => '0%', 'color' => '#22c55e', 'capBadge' => 'OPEN', 'capBg' => '#dcfce7', 'capFg' => '#15803d', 'adviserColor' => '#dc2626'],
    ['id' => 's6', 'name' => 'Grade 8 — St. Agnes', 'level' => 'Grade 8', 'strand' => 'JHS Core', 'adviser' => 'Ms. Grace Tolentino', 'count' => 2, 'cap' => 45, 'pct' => '4%', 'color' => '#22c55e', 'capBadge' => 'OPEN', 'capBg' => '#dcfce7', 'capFg' => '#15803d', 'adviserColor' => '#64748b'],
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
$lrqFilters = [
    ['label' => 'All Requests', 'count' => 7, 'bg' => '#0d4c8f', 'fg' => '#fff', 'border' => '#0d4c8f'],
    ['label' => 'Ready to Process', 'count' => 6, 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
    ['label' => 'On Hold / Flagged', 'count' => 1, 'bg' => '#fff', 'fg' => '#dc2626', 'border' => '#fecaca'],
];
$lrqRows = [
    ['learner' => 'Kyla Marie D. Santos', 'sub' => 'Transferring out', 'doc' => 'Certificate of Good Moral Character', 'dateReq' => 'Jul 28, 2026', 'statusLabel' => 'All Cleared', 'statusSub' => 'All required clearances signed off', 'dot' => '#16a34a', 'statusFg' => '#15803d', 'action' => 'process'],
    ['learner' => 'Precious Anne R. Lim', 'sub' => 'Scholarship application', 'doc' => 'Certificate of Enrollment', 'dateReq' => 'Jul 29, 2026', 'statusLabel' => 'All Cleared', 'statusSub' => 'No clearance required for this document', 'dot' => '#16a34a', 'statusFg' => '#15803d', 'action' => 'process'],
    ['learner' => 'Lorenzo B. Macaraeg', 'sub' => 'End of quarter', 'doc' => 'Official Report Card (SF9)', 'dateReq' => 'Jul 27, 2026', 'statusLabel' => 'All Cleared', 'statusSub' => 'No clearance required for this document', 'dot' => '#16a34a', 'statusFg' => '#15803d', 'action' => 'process'],
    ['learner' => 'Hannah Mae B. Solis', 'sub' => 'College application', 'doc' => 'Certificate of Good Moral Character', 'dateReq' => 'Jul 26, 2026', 'statusLabel' => 'All Cleared', 'statusSub' => 'All required clearances signed off', 'dot' => '#16a34a', 'statusFg' => '#15803d', 'action' => 'process'],
    ['learner' => 'Rafael M. Aguilar', 'sub' => 'Transferring out', 'doc' => 'SF10 Transfer Slip', 'dateReq' => 'Jul 25, 2026', 'statusLabel' => '1 Pending Hold', 'statusSub' => 'Missing Cashier / Finance clearance', 'dot' => '#dc2626', 'statusFg' => '#b91c1c', 'action' => 'holds'],
    ['learner' => 'Miguel Antonio F. Cruz', 'sub' => 'Scholarship application', 'doc' => 'Certificate of Enrollment', 'dateReq' => 'Jul 24, 2026', 'statusLabel' => 'All Cleared', 'statusSub' => 'No clearance required for this document', 'dot' => '#16a34a', 'statusFg' => '#15803d', 'action' => 'process'],
    ['learner' => 'Ezekiel J. Domingo', 'sub' => 'College application', 'doc' => 'Certificate of Good Moral Character', 'dateReq' => 'Jul 23, 2026', 'statusLabel' => 'All Cleared', 'statusSub' => 'All required clearances signed off', 'dot' => '#16a34a', 'statusFg' => '#15803d', 'action' => 'process'],
];
$outbound = [
    ['learner' => 'Kyla Marie D. Santos', 'level' => 'Grade 8', 'school' => 'St. Jerome Academy', 'contact' => 'registrar@stjerome.edu.ph', 'doc' => 'Form 137 / SF10', 'nextFollow' => 'Aug 05', 'nextFollowFg' => '#64748b', 'requested' => 'Jul 15, 2026', 'days' => '13 days ago', 'follows' => '2 sent', 'state' => 'Overdue', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207', 'received' => false, 'attachedLabel' => ''],
    ['learner' => 'Ezekiel J. Domingo', 'level' => 'Grade 10', 'school' => 'Cavite National High', 'contact' => '(046) 471-2288', 'doc' => 'Form 137 / SF10', 'nextFollow' => 'Aug 03', 'nextFollowFg' => '#64748b', 'requested' => 'Jul 20, 2026', 'days' => '8 days ago', 'follows' => '1 sent', 'state' => 'Awaiting', 'chipBg' => '#dbeafe', 'chipFg' => '#1d4ed8', 'received' => false, 'attachedLabel' => ''],
    ['learner' => 'Sofia Isabel T. Reyes', 'level' => 'Grade 12', 'school' => 'Imus Institute', 'contact' => 'records@imusinstitute.edu.ph', 'doc' => 'Good Moral Certificate', 'nextFollow' => 'Overdue by 1 day', 'nextFollowFg' => '#dc2626', 'requested' => 'Jul 22, 2026', 'days' => '6 days ago', 'follows' => '0 sent', 'state' => 'Awaiting', 'chipBg' => '#dbeafe', 'chipFg' => '#1d4ed8', 'received' => false, 'attachedLabel' => ''],
    ['learner' => 'Rafael M. Aguilar', 'level' => 'Grade 7', 'school' => 'Molino National HS', 'contact' => 'molinonhs@deped.gov.ph', 'doc' => 'Form 137 / SF10', 'nextFollow' => 'Aug 07', 'nextFollowFg' => '#64748b', 'requested' => 'Jul 10, 2026', 'days' => '18 days ago', 'follows' => '3 sent', 'state' => 'Escalated', 'chipBg' => '#fee2e2', 'chipFg' => '#b91c1c', 'received' => false, 'attachedLabel' => ''],
    ['learner' => 'Jasmine Kaye O. Bermudez', 'level' => 'Grade 11', 'school' => 'MMSC Junior High', 'contact' => 'internal', 'doc' => 'Form 137 / SF10', 'nextFollow' => 'Received', 'nextFollowFg' => '#16a34a', 'requested' => 'Jul 18, 2026', 'days' => '10 days ago', 'follows' => '1 sent', 'state' => 'Received', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'received' => true, 'attachedLabel' => 'View attached document'],
];
$inboundFilters = [
    ['label' => 'Active Requests', 'count' => 4, 'bg' => '#0d4c8f', 'fg' => '#fff', 'border' => '#0d4c8f'],
    ['label' => 'Released / History', 'count' => 0, 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
];
$inbound = [
    ['learner' => 'Marc Gabriel L. Uy', 'doc' => 'Form 137 / SF10', 'school' => 'Dasmariñas East Integrated HS', 'received' => 'Jul 24, 2026', 'state' => 'CLEAR TO RELEASE', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'why' => 'No outstanding hold — clear to release', 'whyFg' => '#64748b', 'btnLabel' => 'Log Release', 'btnBg' => '#0d4c8f', 'btnFg' => '#fff', 'btnBorder' => '#0d4c8f', 'released' => null],
    ['learner' => 'Trisha Anne V. Robles', 'doc' => 'Form 137 + Good Moral', 'school' => 'St. Augustine School', 'received' => 'Jul 25, 2026', 'state' => 'CLEAR TO RELEASE', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'why' => 'No outstanding hold — clear to release', 'whyFg' => '#64748b', 'btnLabel' => 'Log Release', 'btnBg' => '#0d4c8f', 'btnFg' => '#fff', 'btnBorder' => '#0d4c8f', 'released' => null],
    ['learner' => 'Kyla Marie D. Santos', 'doc' => 'Form 137 / SF10', 'school' => 'Bacoor National HS', 'received' => 'Jul 26, 2026', 'state' => 'BLOCKED', 'chipBg' => '#fee2e2', 'chipFg' => '#b91c1c', 'why' => 'Hold by Cashier / Finance — PHP 2,400 balance', 'whyFg' => '#b91c1c', 'btnLabel' => 'Blocked by clearance', 'btnBg' => '#fff', 'btnFg' => '#b91c1c', 'btnBorder' => '#fecaca', 'released' => null],
    ['learner' => 'Kim Alexandra P. Yu', 'doc' => 'Certification of Enrollment', 'school' => 'Cavite State University', 'received' => 'Jul 27, 2026', 'state' => 'CLEAR TO RELEASE', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'why' => 'No outstanding hold — clear to release', 'whyFg' => '#64748b', 'btnLabel' => 'Log Release', 'btnBg' => '#0d4c8f', 'btnFg' => '#fff', 'btnBorder' => '#0d4c8f', 'released' => null],
];

// AUDIT LOG
$auditFilters = [
    ['label' => 'All', 'bg' => '#0d4c8f', 'fg' => '#fff', 'border' => '#0d4c8f'],
    ['label' => 'Registrar', 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
    ['label' => 'Cashier', 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
    ['label' => 'Superadmin', 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
    ['label' => 'Automated', 'bg' => '#fff', 'fg' => '#64748b', 'border' => '#e2e8f0'],
];
$auditCategoryOptions = ['All Actions', 'Clearances', 'Enrollments', 'Grade Overrides', 'Documents', 'Admissions', 'Payments', 'System'];
$auditRows = [
    ['icon' => 'solar:buildings-2-bold', 'tint' => '#dbeafe', 'fg' => '#1d4ed8', 'act' => 'Section assigned', 'obj' => 'Andrei Luis M. Bautista → Grade 11 — STEM A', 'who' => 'Ma. Rosario Cruz', 'role' => 'Registrar', 't' => 'Jul 28, 2026 · 10:42 AM', 'hasDiff' => false],
    ['icon' => 'solar:document-text-bold', 'tint' => '#fef3c7', 'fg' => '#a16207', 'act' => 'Document flagged', 'obj' => 'Kyla Marie D. Santos · Form 138 / SF9 — Blurry Scan', 'who' => 'Ma. Rosario Cruz', 'role' => 'Registrar', 't' => 'Jul 28, 2026 · 10:15 AM', 'hasDiff' => false],
    ['icon' => 'solar:wallet-bold', 'tint' => '#dcfce7', 'fg' => '#15803d', 'act' => 'Payment cleared', 'obj' => 'Jomar C. Villanueva · PHP 12,500 down payment', 'who' => 'Arnel P. Batac', 'role' => 'Cashier', 't' => 'Jul 28, 2026 · 09:58 AM', 'hasDiff' => false],
    ['icon' => 'solar:check-circle-bold', 'tint' => '#dcfce7', 'fg' => '#15803d', 'act' => 'Admission approved', 'obj' => 'Precious Anne R. Lim · APP-26-0409', 'who' => 'Ma. Rosario Cruz', 'role' => 'Registrar', 't' => 'Jul 28, 2026 · 09:31 AM', 'hasDiff' => false],
    ['icon' => 'solar:document-text-bold', 'tint' => '#dcfce7', 'fg' => '#15803d', 'act' => 'Hard copy received', 'obj' => 'Jasmine Kaye O. Bermudez · Form 137 / SF10', 'who' => 'Jennifer M. Lopez', 'role' => 'Asst. Registrar', 't' => 'Jul 28, 2026 · 08:47 AM', 'hasDiff' => false],
    ['icon' => 'solar:lock-keyhole-minimalistic-bold', 'tint' => '#fef3c7', 'fg' => '#a16207', 'act' => 'Clearance hold placed', 'obj' => 'Kyla Marie D. Santos · 1 unreturned book', 'who' => 'Marilou Salas', 'role' => 'Librarian', 't' => 'Jul 27, 2026 · 04:20 PM', 'hasDiff' => false],
    ['icon' => 'solar:pen-2-bold', 'tint' => '#fee2e2', 'fg' => '#b91c1c', 'act' => 'Status override', 'obj' => 'Nathaniel P. Ocampo → Balik-Aral · reason: verified one-year work leave', 'who' => 'Ma. Rosario Cruz', 'role' => 'Registrar', 't' => 'Jul 27, 2026 · 02:05 PM', 'hasDiff' => true, 'diffBefore' => 'Withdrawn (gap year)', 'diffAfter' => 'Balik-Aral'],
    ['icon' => 'solar:pen-2-bold', 'tint' => '#fee2e2', 'fg' => '#b91c1c', 'act' => 'Grade overridden', 'obj' => 'Lorenzo B. Macaraeg · General Mathematics', 'who' => 'Ma. Rosario Cruz', 'role' => 'Registrar', 't' => 'Jul 25, 2026 · 03:10 PM', 'hasDiff' => true, 'diffBefore' => '72', 'diffAfter' => '75'],
    ['icon' => 'solar:settings-bold', 'tint' => '#dbeafe', 'fg' => '#1d4ed8', 'act' => 'Nightly backup completed', 'obj' => '418 learner records archived successfully', 'who' => 'System', 'role' => 'Automated', 't' => 'Jul 27, 2026 · 11:12 AM', 'hasDiff' => false],
    ['icon' => 'solar:settings-bold', 'tint' => '#dbeafe', 'fg' => '#1d4ed8', 'act' => 'Account created', 'obj' => 'Assistant Registrar — Jennifer M. Lopez', 'who' => 'IT Office', 'role' => 'Superadmin', 't' => 'Jul 26, 2026 · 03:44 PM', 'hasDiff' => false],
    ['icon' => 'solar:close-circle-bold', 'tint' => '#fee2e2', 'fg' => '#b91c1c', 'act' => 'Application rejected', 'obj' => 'Withheld applicant · APP-26-0388 — reason: duplicate application', 'who' => 'Ma. Rosario Cruz', 'role' => 'Registrar', 't' => 'Jul 26, 2026 · 09:03 AM', 'hasDiff' => false],
];

// SETTINGS
$setTabs = ['School Year & Periods', 'Requirements', 'Notifications', 'My Profile', 'Roles & Access'];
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
$roles = [
    ['role' => 'Registrar', 'people' => 'Ma. Rosario Cruz', 'chipBg' => '#dbeafe', 'chipFg' => '#1d4ed8', 'scope' => 'Full portal — approves admission, sectioning, promotion, rollover'],
    ['role' => 'Assistant Registrar', 'people' => 'Jennifer M. Lopez', 'chipBg' => '#eff6ff', 'chipFg' => '#2563eb', 'scope' => 'Admission review and records; cannot execute rollover'],
    ['role' => 'Cashier', 'people' => 'Arnel P. Batac', 'chipBg' => '#dcfce7', 'chipFg' => '#15803d', 'scope' => 'Payment clearing only — read-only elsewhere'],
    ['role' => 'Superadmin', 'people' => 'IT Office', 'chipBg' => '#fef3c7', 'chipFg' => '#a16207', 'scope' => 'Reverses rollover within 72 hours, manages accounts'],
];
$permRows = [
    ['icon' => 'solar:document-add-bold', 'label' => 'Admission Review — approve / flag / reject', 'label2' => 'Full access', 'fg' => '#16a34a'],
    ['icon' => 'solar:document-add-bold', 'label' => 'Enrollment Status — receive docs, make official', 'label2' => 'Full access', 'fg' => '#16a34a'],
    ['icon' => 'solar:widget-4-bold', 'label' => 'Sectioning — assign, create sections', 'label2' => 'Full access', 'fg' => '#16a34a'],
    ['icon' => 'solar:restart-square-bold', 'label' => 'Year-End & Rollover — approve, execute', 'label2' => 'Full access', 'fg' => '#16a34a'],
    ['icon' => 'solar:wallet-bold', 'label' => 'Payment clearing', 'label2' => 'View only', 'fg' => '#94a3b8'],
    ['icon' => 'solar:folder-with-files-bold', 'label' => 'Student Records — edit, merge, track SF10', 'label2' => 'Full access', 'fg' => '#16a34a'],
    ['icon' => 'solar:settings-bold', 'label' => 'Settings & account management', 'label2' => 'View only', 'fg' => '#94a3b8'],
    ['icon' => 'solar:lock-keyhole-minimalistic-bold', 'label' => 'Audit Log', 'label2' => 'View only', 'fg' => '#94a3b8'],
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
        ['title' => 'Hard copy verification — walk-in day', 'color' => '#3b82f6', 'day' => 'Jul 28'],
        ['title' => 'PEAC voucher list submission', 'color' => '#ef4444', 'day' => 'Jul 30'],
        ['title' => 'General Assembly & Orientation', 'color' => '#22c55e', 'day' => 'Jul 31'],
    ]],
    ['label' => 'August 2026', 'count' => '4 entries', 'items' => [
        ['title' => 'Affidavit deadline — R. Aguilar (PSA)', 'color' => '#ef4444', 'day' => 'Aug 8'],
        ['title' => 'Affidavit deadline — K. Santos (SF10)', 'color' => '#ef4444', 'day' => 'Aug 15'],
        ['title' => 'First day of classes', 'color' => '#22c55e', 'day' => 'Aug 17'],
        ['title' => 'Ninoy Aquino Day — no classes', 'color' => '#a855f7', 'day' => 'Aug 21'],
    ]],
];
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

            // admission review
            selectedApplicant: 0,
            reviewQuery: '',
            reviewGrade: 'All grade levels',
            reviewFilter: 'All',
            walkInOpen: false,
            wiStep: 1,
            previewOpen: false,
            flagPanelOpen: false,
            actionOpen: false,
            actionTitle: '',
            actionCta: '',
            actionColor: '#dc2626',
            actionMode: 'flag',
            cheatsOpen: false,
            appFormOpen: false,

            // sectioning
            secLevelFilter: 'All',
            secPicked: [],
            secNewOpen: false,
            rosterPickerOpen: false,
            rosterOpen: false,
            rosterQuery: '',
            rosterSort: 'DepEd order (M → F)',
            onAutoSection() { this.secPicked = []; },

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
            docMatrixOpen: false,
            reminderConfirmOpen: false,
            receiveOpen: false,
            reqModalOpen: false,
            reqModalReq: true,

            // audit
            auditCategory: 'All Categories',
            auditDateRange: 'All time',
            expandedDiff: null,

            // settings
            setTab: 1,
            manageOpen: false,
            manageRole: null,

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
            get tempAllPicked() { return this.tempPicked.length === {{ count($temporary) }}; },
            toggleAllTemp() { this.tempPicked = this.tempAllPicked ? [] : {{ json_encode(collect($temporary)->pluck('name')->values()) }}; },
            toggleTempPick(name) { this.tempPicked = this.tempPicked.includes(name) ? this.tempPicked.filter(x => x !== name) : [...this.tempPicked, name]; },

            // announcements
            annTitle: '',
            annBody: '',
            annCat: 'Enrollment',
            annChannelsPicked: ['web', 'parent'],
            annPin: false,
            annFlash: '',
            annFilter: 'All',
            annPublished: {},
            toggleAnnChannel(key) { this.annChannelsPicked = this.annChannelsPicked.includes(key) ? this.annChannelsPicked.filter(x => x !== key) : [...this.annChannelsPicked, key]; },
            publishAnn() {
                if (!this.annTitle.trim() || !this.annBody.trim() || !this.annChannelsPicked.length) return;
                this.annFlash = 'Published to ' + this.annChannelsPicked.length + ' destination(s)';
                this.annTitle = ''; this.annBody = ''; this.annPin = false;
                setTimeout(() => { this.annFlash = ''; }, 3000);
            },
            saveAnnDraft() {
                if (!this.annTitle.trim() || !this.annBody.trim()) return;
                this.annFlash = 'Saved as a draft';
                this.annTitle = ''; this.annBody = '';
                setTimeout(() => { this.annFlash = ''; }, 3000);
            },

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

            openApplicant(i) { this.selectedApplicant = i; },
            closeDetail() { this.selectedApplicant = null; },
            openWalkIn() { this.walkInOpen = true; this.wiStep = 1; },
            closeWalkIn() { this.walkInOpen = false; },
            openPreview() { this.previewOpen = true; this.flagPanelOpen = false; },
            closePreview() { this.previewOpen = false; this.flagPanelOpen = false; },
            openAction(title, cta, color, mode) { this.actionTitle = title; this.actionCta = cta; this.actionColor = color; this.actionMode = mode || 'flag'; this.actionOpen = true; },
            openProfile() { this.recOpen = true; this.recTab = 1; this.wdState = 'none'; },
            closeRecord() { this.recOpen = false; },
            openRoster() { this.rosterOpen = true; this.rosterPickerOpen = false; },
            openManage(role) { this.manageRole = role; this.manageOpen = true; },
            exportAuditLog() {
                if (typeof XLSX === 'undefined') return;
                const rows = {{ Illuminate\Support\Js::from(collect($auditRows)->map(fn($r) => ['Action' => $r['act'], 'Details' => $r['obj'], 'Actor' => $r['who'], 'Role' => $r['role'], 'Timestamp' => $r['t']])) }};
                const ws = XLSX.utils.json_to_sheet(rows);
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Audit Log');
                XLSX.writeFile(wb, 'mmsc-audit-log.xlsx');
            }
        }"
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
                        audit: 'Audit Log', settings: 'Settings'
                    }[activeTab]"></h1>
                    <p class="mt-0.5 text-xs text-blue-200" x-text="{
                        dashboard: 'Admissions and records overview', review: 'Verify scans, then approve, flag, or reject',
                        enrollment: 'Officially vs. Temporarily Enrolled', sectioning: 'Create sections, set capacity, assign advisers and students',
                        records: 'Master registry — Student No. is the school key, LRN is the DepEd key', clearance: 'Six departments · consolidated by the registrar',
                        requests: 'Records we are chasing, and records other schools want from us', eosy: 'Close S.Y. 2026–2027 and open S.Y. 2027–2028',
                        announcements: 'Write notices, curate the calendar, publish to the online portals', audit: 'Every action, actor, and timestamp — append-only',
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

            <main class="nsb flex-1 overflow-y-auto p-6">

                {{-- ================= DASHBOARD ================= --}}
                <div x-show="activeTab === 'dashboard'">
                    <div class="grid grid-cols-5 gap-4">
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

                    <div class="mt-5 grid grid-cols-[2fr_1fr] items-start gap-5">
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
                            <table class="w-full border-collapse text-left text-[12.5px]">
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
                                                <div class="text-[11px] text-slate-400">{{ $q['code'] }}</div>
                                            </td>
                                            <td class="py-2.75 pr-2 text-slate-500">{{ $q['level'] }}</td>
                                            <td class="py-2.75 pr-2 text-slate-500">{{ $q['type'] }}</td>
                                            <td class="py-2.75 pr-2 font-semibold" style="color:{{ $q['ageColor'] }}">{{ $q['age'] }}</td>
                                            <td class="py-2.75">
                                                <div class="flex items-center justify-end gap-2">
                                                    <span class="whitespace-nowrap rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $q['chipBg'] }};color:{{ $q['chipFg'] }}">{{ $q['status'] }}</span>
                                                    <button @click="activeTab = 'review'" class="inline-flex flex-none items-center gap-1 whitespace-nowrap rounded-md px-2 py-1 text-[11px] font-semibold text-slate-400 hover:bg-[#eff6ff] hover:text-[#0d4c8f]">
                                                        Review <iconify-icon icon="solar:arrow-right-linear" width="11"></iconify-icon>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-4 flex items-center gap-2.5">
                                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 dark:bg-slate-800">
                                    <iconify-icon icon="solar:danger-triangle-bold" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                </div>
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Needs Attention</h3>
                            </div>
                            <div class="flex flex-col gap-2.5">
                                @foreach ($alerts as $a)
                                    <div class="flex items-center justify-between rounded-lg border px-3 py-2.5" style="border-color:{{ $a['border'] }};background:{{ $a['bg'] }}">
                                        <div class="flex min-w-0 items-center gap-2.25">
                                            <iconify-icon icon="{{ $a['icon'] }}" width="15" class="flex-none" style="color:{{ $a['fg'] }}"></iconify-icon>
                                            <span class="text-[11.5px] leading-snug text-slate-700">{{ $a['text'] }}</span>
                                        </div>
                                        <span class="ml-2 flex-none text-xs font-bold" style="color:{{ $a['fg'] }}">{{ $a['count'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-[1fr_2fr] items-start gap-5">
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
                                <span class="text-[11px] text-slate-400">441 active records</span>
                            </div>
                            <div class="flex flex-col gap-3.5">
                                @foreach ($bars as $b)
                                    <div>
                                        <div class="mb-1.5 flex justify-between">
                                            <span class="text-xs text-slate-500">{{ $b['label'] }}</span>
                                            <span class="text-xs font-bold text-slate-900 dark:text-slate-100">{{ $b['value'] }}</span>
                                        </div>
                                        <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                            <div class="h-2 rounded-full" style="width:{{ $b['pct'] }}%;background:{{ $b['color'] }}"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-4 flex items-start gap-2.5 border-t border-slate-100 pt-3.5 dark:border-slate-800">
                                <iconify-icon icon="solar:info-circle-bold" width="16" class="mt-0.5 flex-none text-[#0d4c8f]"></iconify-icon>
                                <p class="m-0 text-[11.5px] leading-relaxed text-slate-500">23 students are <strong class="text-slate-700 dark:text-slate-300">Temporarily Enrolled</strong> — on the class roster with provisional grades, SF10 release on hold until credentials arrive (DepEd Order 03, s. 2018).</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-2 items-start gap-5">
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
                            <div class="flex items-center gap-6.5">
                                <div class="relative h-37.5 w-37.5 flex-none rounded-full" style="background: conic-gradient(#22c55e 0 88.4%, #f29c35 88.4% 93.3%, #3b82f6 93.3% 95.8%, #a855f7 95.8% 96.6%, #94a3b8 96.6% 98.1%, #6366f1 98.1% 98.9%, #dc2626 98.9% 100%)">
                                    <div class="absolute inset-6.5 flex flex-col items-center justify-center rounded-full bg-white dark:bg-slate-900">
                                        <span class="text-2xl font-bold leading-none text-slate-900 dark:text-slate-100">441</span>
                                        <span class="mt-0.5 text-[10px] text-slate-400">total students</span>
                                    </div>
                                </div>
                                <div class="flex min-w-0 flex-1 flex-col gap-2.75">
                                    @foreach ($statusSlices as $x)
                                        <div class="flex items-center gap-2.25">
                                            <span class="h-2.25 w-2.25 flex-none rounded-[3px]" style="background:{{ $x['color'] }}"></span>
                                            <span class="min-w-0 flex-1 text-xs text-slate-600 dark:text-slate-400">{{ $x['label'] }}</span>
                                            <span class="flex-none text-xs font-bold text-slate-900 dark:text-slate-100">{{ $x['value'] }}</span>
                                            <span class="w-9.5 flex-none text-right text-[10.5px] text-slate-400">{{ $x['pct'] }}</span>
                                        </div>
                                    @endforeach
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

                    <div
                        x-data="{ calLabel: 'July 2026', selDay: 28 }"
                        class="mt-5 rounded-xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900"
                    >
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
                                <button class="flex h-7.5 w-7.5 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:border-slate-700 dark:bg-slate-900">
                                    <iconify-icon icon="solar:alt-arrow-left-bold" width="14"></iconify-icon>
                                </button>
                                <span class="min-w-32 text-center text-[12.5px] font-semibold text-slate-700 dark:text-slate-300" x-text="calLabel"></span>
                                <button class="flex h-7.5 w-7.5 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:border-slate-700 dark:bg-slate-900">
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
                            @for ($d = 1; $d <= 31; $d++)
                                <button
                                    @click="selDay = {{ $d }}"
                                    :class="selDay === {{ $d }} ? 'border-[#0d4c8f] bg-[#eff6ff]' : 'border-slate-200 bg-white dark:bg-slate-900'"
                                    class="flex h-13.5 flex-col items-start justify-between rounded-lg border p-1.5 dark:border-slate-800"
                                >
                                    <span class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ $d }}</span>
                                    <span class="flex gap-0.75">
                                        @if ($d === 28)
                                            <span class="h-1.25 w-1.25 rounded-full bg-[#3b82f6]"></span>
                                        @endif
                                        @if ($d === 30)
                                            <span class="h-1.25 w-1.25 rounded-full bg-[#ef4444]"></span>
                                        @endif
                                        @if ($d === 31)
                                            <span class="h-1.25 w-1.25 rounded-full bg-[#22c55e]"></span>
                                        @endif
                                    </span>
                                </button>
                            @endfor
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
                            <button class="flex h-7.5 items-center gap-1.5 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-[#0d4c8f] dark:border-slate-700 dark:bg-slate-900">
                                <iconify-icon icon="solar:settings-linear" width="14"></iconify-icon>Manage announcements &amp; calendar
                            </button>
                        </div>
                        <div class="mt-3.5 rounded-[10px] border border-slate-200 bg-[#f8fafc] p-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                            <div class="mb-2.5 flex items-baseline justify-between gap-2.5">
                                <span class="text-[12.5px] font-semibold text-slate-900 dark:text-slate-100" x-text="'July ' + selDay + ', 2026'"></span>
                                <span class="text-[11px] text-slate-400">1 event</span>
                            </div>
                            <div class="flex flex-col gap-1.75">
                                @foreach ($dayEvents as $e)
                                    <div class="flex items-center gap-2.25 rounded-lg border border-slate-200 bg-white px-2.75 py-2.25 dark:border-slate-700 dark:bg-slate-900">
                                        <span class="h-1.75 w-1.75 flex-none rounded-full" style="background:{{ $e['color'] }}"></span>
                                        <span class="min-w-0 flex-1 text-[12.5px] font-medium text-slate-700 dark:text-slate-300">{{ $e['title'] }}</span>
                                        <span class="flex-none text-[10.5px] text-slate-400">{{ $e['type'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ================= ADMISSION REVIEW ================= --}}
                <div x-show="activeTab === 'review'" class="grid gap-5" :class="selectedApplicant === null ? 'grid-cols-1' : 'grid-cols-[2fr_1fr]'" style="align-items:start">

                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                        <div class="flex flex-wrap items-center justify-between gap-2.5 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="flex items-center gap-2.5">
                                <iconify-icon icon="solar:document-add-linear" width="18" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                <h3 class="m-0 text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">Application Queue</h3>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="text-[11px] text-slate-400">Click a row, or use J / K</span>
                                <button @click="openWalkIn()" class="flex h-7.5 items-center gap-1.5 rounded-[7px] border border-[#0c4683] px-3 text-xs font-semibold text-[#0c4683] bg-transparent">
                                    <iconify-icon icon="solar:user-plus-bold" width="14"></iconify-icon>New Walk-In Applicant
                                </button>
                                <button @click="cheatsOpen = true" title="Keyboard shortcuts" class="flex h-6 w-6 items-center justify-center rounded-md border border-slate-200 bg-white text-xs font-bold text-slate-500 dark:border-slate-700 dark:bg-slate-900">?</button>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-5 py-3 dark:border-slate-800">
                            <div class="flex flex-1 items-center gap-1.75 rounded-lg border border-slate-200 px-2.75 py-1.75 dark:border-slate-700" style="min-width:180px">
                                <iconify-icon icon="solar:magnifer-linear" width="14" class="flex-none text-slate-400"></iconify-icon>
                                <input x-model="reviewQuery" placeholder="Search name or application code" class="w-full border-none bg-transparent text-xs text-slate-700 outline-none dark:text-slate-300">
                            </div>
                            <select x-model="reviewGrade" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.75 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                @foreach ($gradeOptions as $g)
                                    <option value="{{ $g }}">{{ $g }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="flex flex-wrap gap-1.75 border-b border-slate-100 px-5 pb-3 dark:border-slate-800">
                            @foreach ($reviewFilters as $f)
                                <button @click="reviewFilter = '{{ $f['label'] }}'" :class="reviewFilter === '{{ $f['label'] }}' ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3 py-1.5 text-[11.5px] font-medium">{{ $f['label'] }} &middot; {{ $f['count'] }}</button>
                            @endforeach
                        </div>
                        <table class="w-full border-collapse text-left text-[12.5px]">
                            <thead>
                                <tr class="border-b border-slate-100 dark:border-slate-800">
                                    <th class="px-5 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Applicant</th>
                                    <th class="px-2 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Type</th>
                                    <th class="px-2 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Submitted</th>
                                    <th class="px-2 py-2.5 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Docs</th>
                                    <th class="px-5 py-2.5 text-right text-[11px] font-semibold uppercase tracking-wide text-slate-400">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($applicants as $i => $a)
                                    <tr @click="openApplicant({{ $i }})" :class="selectedApplicant === {{ $i }} ? 'bg-[#eff6ff]' : 'bg-white dark:bg-slate-900'" class="cursor-pointer border-b border-slate-100 dark:border-slate-800">
                                        <td class="px-5 py-2.75">
                                            <div class="font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300">{{ $a['name'] }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $a['code'] }} &middot; {{ $a['level'] }}</div>
                                        </td>
                                        <td class="px-2 py-2.75 text-slate-500">{{ $a['type'] }}</td>
                                        <td class="px-2 py-2.75">
                                            <div class="text-slate-600 dark:text-slate-400">{{ $a['submitted'] }}</div>
                                            <div class="text-[11px]" style="color:{{ $a['ageColor'] }}">{{ $a['age'] }} ago</div>
                                            @if ($a['idle'])
                                                <div class="mt-0.75 inline-flex items-center gap-0.75 rounded-full px-1.5 py-0.5 text-[9.5px] font-bold" style="background:{{ $a['lifecycleBg'] }};color:{{ $a['lifecycleFg'] }}">
                                                    <iconify-icon icon="solar:clock-circle-linear" width="10"></iconify-icon>{{ $a['lifecycleLabel'] }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-2 py-2.75 font-semibold" style="color:{{ $a['docColor'] }}">{{ $a['docs'] }}</td>
                                        <td class="px-5 py-2.75 text-right">
                                            <span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $a['chipBg'] }};color:{{ $a['chipFg'] }}">{{ $a['status'] }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <template x-if="selectedApplicant !== null">
                        <div class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            @foreach ($applicants as $i => $a)
                                <template x-if="selectedApplicant === {{ $i }}">
                                    <div>
                                        <div class="relative flex items-start gap-3.5 border-b border-slate-100 p-5 dark:border-slate-800">
                                            <div class="absolute right-3.5 top-3.5">
                                                <button @click="closeDetail()" title="Close" class="flex h-6.5 w-6.5 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-400 dark:border-slate-700 dark:bg-slate-900">
                                                    <iconify-icon icon="solar:close-circle-linear" width="14"></iconify-icon>
                                                </button>
                                            </div>
                                            <div class="flex h-16.5 w-13.5 flex-none flex-col items-center justify-center gap-0.5 rounded-lg border border-slate-200 bg-slate-100 dark:border-slate-700 dark:bg-slate-800">
                                                <iconify-icon icon="solar:user-linear" width="20" class="text-slate-400"></iconify-icon>
                                                <span class="text-[9px] text-slate-400">2x2</span>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="text-base font-bold uppercase leading-snug tracking-wide text-slate-900 dark:text-slate-100">{{ $a['name'] }}</div>
                                                <div class="mt-0.5 text-xs text-slate-400">{{ $a['code'] }} &middot; {{ $a['level'] }} &middot; {{ $a['type'] }}</div>
                                                <div class="mt-2.25 flex flex-wrap gap-1.5">
                                                    <span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $a['chipBg'] }};color:{{ $a['chipFg'] }}">{{ $a['status'] }}</span>
                                                    <span class="rounded-full bg-[#fef9c3] px-2.25 py-0.5 text-[10px] font-semibold text-[#a16207]">{{ $a['voucher'] }}</span>
                                                </div>
                                                @if ($a['idle'])
                                                    <div class="mt-2.5 flex items-center gap-2 rounded-lg p-2.25" style="background:{{ $a['lifecycleBg'] }}">
                                                        <iconify-icon icon="solar:bell-bing-linear" width="14" class="flex-none" style="color:{{ $a['lifecycleFg'] }}"></iconify-icon>
                                                        <span class="text-[11.5px] leading-relaxed" style="color:{{ $a['lifecycleFg'] }}"><strong>{{ $a['lifecycleLabel'] }}.</strong> {{ $a['daysLeft'] }} days left before auto-expiration and slot forfeiture.</span>
                                                    </div>
                                                @endif
                                                <button @click="appFormOpen = true" class="mt-3 inline-flex items-center gap-1.75 rounded-lg border border-slate-200 bg-white px-3.25 py-2 text-xs font-semibold text-[#0d4c8f] hover:border-blue-300 hover:bg-[#eff6ff] dark:bg-slate-900">
                                                    <iconify-icon icon="solar:clipboard-text-linear" width="14"></iconify-icon>View Application Form
                                                </button>
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-2 gap-x-5.5 gap-y-3 border-b border-slate-100 p-5 dark:border-slate-800">
                                            @foreach ($a['fields'] ?: $applicants[0]['fields'] as $f)
                                                <div>
                                                    <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $f['label'] }}</div>
                                                    <div class="mt-0.5 text-[12.5px] font-medium text-slate-700 dark:text-slate-300">{{ $f['value'] }}</div>
                                                </div>
                                            @endforeach
                                        </div>

                                        <div class="p-5">
                                            <div class="mb-3 flex items-center justify-between">
                                                <div class="flex items-center gap-2.25">
                                                    <iconify-icon icon="solar:document-text-linear" width="17" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                                    <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Document Verification</h3>
                                                </div>
                                                <span class="text-[11px] text-slate-400">Smartphone photos accepted</span>
                                            </div>
                                            <div class="mb-2.25 flex items-center justify-between gap-2.5 rounded-lg border border-slate-100 bg-[#f8fafc] px-2.75 py-2 dark:border-slate-800 dark:bg-slate-800/40">
                                                <span class="text-[11px] text-slate-500">Clean application? Verify everything in one action.</span>
                                                <button class="flex flex-none items-center gap-1.25 rounded-[7px] border border-[#bbf7d0] bg-white px-2.75 py-1.5 text-[11px] font-bold text-[#16a34a] dark:bg-slate-900">
                                                    <iconify-icon icon="solar:check-read-linear" width="12"></iconify-icon>Verify all documents
                                                </button>
                                            </div>
                                            <div class="flex flex-col gap-2">
                                                @foreach ($a['documents'] ?: $applicants[0]['documents'] as $d)
                                                    <div class="flex flex-col gap-2 rounded-lg border border-slate-100 p-2.5 dark:border-slate-800">
                                                        <div class="flex items-center gap-3">
                                                            <div class="flex h-10.5 w-8.5 flex-none items-center justify-center rounded-[5px] bg-slate-200 dark:bg-slate-700">
                                                                <iconify-icon icon="solar:file-text-bold" width="16" class="text-slate-500"></iconify-icon>
                                                            </div>
                                                            <div class="min-w-0 flex-1">
                                                                <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-300">{{ $d['name'] }}</div>
                                                                <div class="mt-0.25 text-[11px] text-slate-400">Digital upload — {{ $d['note'] }}</div>
                                                            </div>
                                                            <span class="flex-none rounded-full px-2.25 py-0.5 text-[10px] font-bold" style="background:{{ $d['finalBg'] }};color:{{ $d['finalFg'] }}">{{ $d['finalLabel'] }}</span>
                                                            <div class="flex flex-none gap-1.25">
                                                                <button @click="openPreview()" title="Preview scan" class="flex h-7 w-7 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-[#0d4c8f] dark:bg-slate-900">
                                                                    <iconify-icon icon="solar:eye-linear" width="14"></iconify-icon>
                                                                </button>
                                                                <button title="Mark verified" class="flex h-7 w-7 items-center justify-center rounded-[7px] border border-[#bbf7d0] bg-[#f0fdf4] text-[#16a34a]">
                                                                    <iconify-icon icon="solar:check-read-linear" width="14"></iconify-icon>
                                                                </button>
                                                                <button title="Verify using original copy" class="flex h-7 w-7 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:bg-slate-900">
                                                                    <iconify-icon icon="solar:shield-check-linear" width="14"></iconify-icon>
                                                                </button>
                                                                <button @click="openAction('Flag Document', 'Send Flag', '#dc2626', 'flag')" title="Flag for resubmission" class="flex h-7 w-7 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-500 dark:bg-slate-900">
                                                                    <iconify-icon icon="solar:danger-triangle-bold" width="14"></iconify-icon>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>

                                        <div class="border-t border-slate-100 p-5 dark:border-slate-800">
                                            <div class="mb-2.75 flex items-center gap-2.25">
                                                <iconify-icon icon="solar:key-square-2-linear" width="17" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                                <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Portal Access</h3>
                                            </div>
                                            <div class="mb-2 flex items-center gap-2.75 rounded-lg border border-slate-100 bg-[#f8fafc] p-2.5 dark:border-slate-800 dark:bg-slate-800/40">
                                                <iconify-icon icon="solar:users-group-rounded-bold" width="16" class="flex-none text-[#0d4c8f]"></iconify-icon>
                                                <div class="min-w-0 flex-1">
                                                    <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-300">Parent Portal</div>
                                                    <div class="mt-0.25 text-[11px] text-slate-400">{{ $a['guardianEmail'] }} — continues from the admission account</div>
                                                </div>
                                                <span class="flex-none rounded-full bg-[#dcfce7] px-2.25 py-0.5 text-[10px] font-bold text-[#15803d]">ALWAYS ON</span>
                                            </div>
                                            <div class="flex items-center gap-2.75 rounded-lg border border-slate-100 p-2.5 dark:border-slate-800">
                                                <iconify-icon icon="solar:user-id-bold" width="16" class="flex-none text-slate-400"></iconify-icon>
                                                <div class="min-w-0 flex-1">
                                                    <div class="text-[12.5px] font-medium text-slate-700 dark:text-slate-300">Student Portal</div>
                                                    <div class="mt-0.25 text-[11px] text-slate-400">Issued after enrollment is confirmed</div>
                                                </div>
                                                <button title="Registrar override" class="flex h-5.5 w-10.5 flex-none justify-start rounded-full bg-slate-200 p-0.75 dark:bg-slate-700">
                                                    <span class="block h-4 w-4 rounded-full bg-white"></span>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="flex gap-2.25 border-t border-slate-100 bg-[#f8fafc] p-5 dark:border-slate-800 dark:bg-slate-800/40">
                                            <button class="flex flex-1 items-center justify-center gap-1.75 rounded-lg border-none bg-[#0d4c8f] py-2.75 text-[13px] font-semibold text-white">
                                                <iconify-icon icon="solar:check-circle-bold" width="16"></iconify-icon>Confirm Enrollment
                                            </button>
                                            <button @click="openAction('Flag for resubmission', 'Send back to parent', '#d97706', 'flag')" class="rounded-lg border border-[#facc15] bg-white px-4 py-2.75 text-[13px] font-semibold text-[#a16207] dark:bg-slate-900">Flag</button>
                                            <button @click="openAction('Reject this application', 'Reject application', '#dc2626', 'reject')" class="rounded-lg border border-[#fca5a5] bg-white px-4 py-2.75 text-[13px] font-semibold text-[#dc2626] dark:bg-slate-900">Reject</button>
                                        </div>
                                    </div>
                                </template>
                            @endforeach
                        </div>
                    </template>
                </div>

                {{-- Walk-In Applicant modal --}}
                <div x-show="walkInOpen" x-cloak @click="closeWalkIn()" class="fixed inset-0 z-[240] flex items-center justify-center bg-slate-900/60 p-10">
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
                                    <div class="grid min-w-0 grid-cols-[1fr_1fr_1fr_0.7fr] gap-3">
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
                                    <div class="grid min-w-0 grid-cols-3 gap-3">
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
                                        <div class="grid min-w-0 grid-cols-2 gap-3">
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
                                        <div class="grid min-w-0 grid-cols-2 gap-3">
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

                {{-- Document preview lightbox --}}
                <div x-show="previewOpen" x-cloak @click="closePreview()" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-10">
                    <div @click.stop x-data="{ zoom: 100, rotation: 0 }" class="flex max-h-full w-160 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-slate-800">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">Good_Moral_Certificate.jpg</span>
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-400">JPG</span>
                                    <span class="rounded-full bg-[#fef2f2] px-2 py-0.5 text-[10px] font-semibold text-[#b91c1c]">Flagged</span>
                                </div>
                                <div class="mt-0.75 text-[11.5px] text-slate-400">2.4 MB · Uploaded Jul 24, 2026</div>
                            </div>
                            <button @click="closePreview()" class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-800">
                                <iconify-icon icon="solar:close-circle-linear" width="16"></iconify-icon>
                            </button>
                        </div>
                        <div class="flex items-center gap-1.75 border-b border-slate-100 bg-[#f8fafc] px-5 py-2.25 dark:border-slate-800 dark:bg-slate-800/40">
                            <button @click="zoom = Math.max(50, zoom - 10)" class="flex h-7.5 w-7.5 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-600 dark:bg-slate-900"><iconify-icon icon="solar:magnifer-zoom-out-linear" width="15"></iconify-icon></button>
                            <span class="min-w-11 text-center text-[11.5px] font-semibold text-slate-600 dark:text-slate-300" x-text="zoom + '%'"></span>
                            <button @click="zoom = Math.min(200, zoom + 10)" class="flex h-7.5 w-7.5 items-center justify-center rounded-[7px] border border-slate-200 bg-white text-slate-600 dark:bg-slate-900"><iconify-icon icon="solar:magnifer-zoom-in-linear" width="15"></iconify-icon></button>
                            <span class="mx-1 h-5 w-px bg-slate-200 dark:bg-slate-700"></span>
                            <button @click="rotation = (rotation + 90) % 360" class="flex h-7.5 items-center gap-1.5 rounded-[7px] border border-slate-200 bg-white px-2.75 text-[11.5px] font-medium text-slate-600 dark:bg-slate-900"><iconify-icon icon="solar:refresh-square-linear" width="15"></iconify-icon>Rotate 90°</button>
                            <button @click="zoom = 100; rotation = 0" class="flex h-7.5 items-center rounded-[7px] border border-slate-200 bg-white px-2.75 text-[11.5px] font-medium text-slate-600 dark:bg-slate-900">Reset</button>
                            <span class="flex-1"></span>
                            <button class="flex h-7.5 items-center gap-1.5 rounded-[7px] border border-slate-200 bg-white px-2.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-900"><iconify-icon icon="solar:download-minimalistic-linear" width="15"></iconify-icon>Download</button>
                        </div>
                        <div class="nsb flex min-h-0 flex-1 items-center justify-center overflow-auto bg-slate-100 p-8 dark:bg-slate-800">
                            <div :style="'transform: scale(' + (zoom/100) + ') rotate(' + rotation + 'deg)'" class="flex h-110 w-85 flex-none flex-col items-center justify-center gap-2.5 rounded-md border border-slate-200 bg-white shadow-[0_8px_24px_-8px_rgba(15,23,42,.25)] transition-transform">
                                <iconify-icon icon="solar:document-text-linear" width="46" class="text-slate-300"></iconify-icon>
                                <span class="text-[11.5px] text-slate-400">Uploaded scan preview</span>
                            </div>
                        </div>
                        <template x-if="!flagPanelOpen">
                            <div class="flex justify-end gap-2.25 border-t border-slate-100 px-5 py-3.5 dark:border-slate-800">
                                <button @click="flagPanelOpen = true" class="rounded-lg border border-[#fca5a5] bg-white px-3.75 py-2.25 text-[12.5px] font-semibold text-[#dc2626] dark:bg-slate-900">Flag this document</button>
                                <button class="rounded-lg border-none bg-[#16a34a] px-3.75 py-2.25 text-[12.5px] font-semibold text-white">Mark verified</button>
                            </div>
                        </template>
                        <template x-if="flagPanelOpen">
                            <div class="flex flex-col gap-2.5 border-t border-[#fde68a] bg-[#fffbeb] px-5 py-4">
                                <div class="flex items-center gap-2">
                                    <iconify-icon icon="solar:danger-triangle-bold" width="16" class="text-[#d97706]"></iconify-icon>
                                    <span class="text-[12.5px] font-semibold text-slate-900">Why is this document being flagged?</span>
                                </div>
                                <div class="flex flex-wrap gap-1.75">
                                    @foreach ($flagReasons as $r)
                                        <button class="rounded-full border border-slate-200 bg-white px-3.25 py-1.75 text-[11.5px] font-medium text-slate-600">{{ $r['label'] }}</button>
                                    @endforeach
                                </div>
                                <textarea placeholder="Optional note to the parent — e.g. bottom third of the scan is unreadable" class="min-h-16 w-full resize-y rounded-lg border border-[#fde68a] bg-white px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none"></textarea>
                                <div class="flex justify-end gap-2.5 pt-0.5">
                                    <button @click="flagPanelOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2.25 text-[12.5px] font-semibold text-slate-500">Cancel</button>
                                    <button @click="flagPanelOpen = false" class="rounded-lg border-none bg-[#dc2626] px-3.75 py-2.25 text-[12.5px] font-semibold text-white">Send Flag</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Flag / Reject action modal --}}
                <div x-show="actionOpen" x-cloak @click="actionOpen = false" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-10">
                    <div @click.stop class="w-110 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg" :style="'background:' + actionColor + '1a'">
                                <iconify-icon icon="solar:danger-triangle-bold" width="18" :style="'color:' + actionColor"></iconify-icon>
                            </div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100" x-text="actionTitle"></div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Pick a reason — the notice writes itself below</div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-2.25 px-5 py-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Pick a reason</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-if="actionMode !== 'reject'">
                                    <template x-for="p in {{ Illuminate\Support\Js::from(collect($actionPresetsFlag)->pluck('label')) }}" :key="p">
                                        <button class="rounded-full border border-slate-200 bg-white px-2.75 py-1.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800" x-text="p"></button>
                                    </template>
                                </template>
                                <template x-if="actionMode === 'reject'">
                                    <template x-for="p in {{ Illuminate\Support\Js::from(collect($actionPresetsReject)->pluck('label')) }}" :key="p">
                                        <button class="rounded-full border border-slate-200 bg-white px-2.75 py-1.5 text-[11px] font-semibold text-slate-600 dark:bg-slate-800" x-text="p"></button>
                                    </template>
                                </template>
                            </div>
                            <div class="mt-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Message to parent (editable)</div>
                            <textarea placeholder="Pick a reason above, or write your own message" class="min-h-26 w-full resize-y rounded-lg border border-slate-200 px-2.75 py-2.5 text-[12.5px] leading-relaxed text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800"></textarea>
                            <div class="text-[11px] leading-relaxed text-slate-400">This message is emailed to the parent and written to the audit log with your name and timestamp.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="actionOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="actionOpen = false" :style="'background:' + actionColor" class="rounded-lg border-none px-4 py-2.5 text-[12.5px] font-semibold text-white" x-text="actionCta"></button>
                        </div>
                    </div>
                </div>

                {{-- Keyboard cheat sheet --}}
                <div x-show="cheatsOpen" x-cloak @click="cheatsOpen = false" class="fixed inset-0 z-[230] flex items-center justify-center bg-slate-900/60 p-10">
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

                {{-- Application form modal --}}
                <div x-show="appFormOpen" x-cloak @click="appFormOpen = false" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-10">
                    <div @click.stop class="flex max-h-full w-205 max-w-full flex-col overflow-hidden rounded-2xl bg-[#f8fafc] shadow-2xl dark:bg-slate-900">
                        <div class="flex flex-none items-start justify-between gap-3.5 border-b border-slate-200 bg-white px-6 py-4.5 dark:border-slate-800 dark:bg-slate-950">
                            <div class="min-w-0">
                                <div class="text-[15px] font-bold text-slate-900 dark:text-slate-100">Online Application Form</div>
                                <div class="mt-0.75 text-[11.5px] text-slate-400">APP-26-0417 · submitted {{ $appSubmitted }} · filled out by {{ $appFilledBy }}</div>
                            </div>
                            <div class="flex flex-none gap-2">
                                <button class="flex h-8 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-900"><iconify-icon icon="solar:printer-linear" width="14"></iconify-icon>Print</button>
                                <button @click="appFormOpen = false" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-900"><iconify-icon icon="solar:close-circle-linear" width="16"></iconify-icon></button>
                            </div>
                        </div>
                        <div class="nsb flex flex-1 flex-col gap-4 overflow-y-auto px-6 pb-7 pt-5">
                            @foreach ($appSections as $sec)
                                <div class="rounded-xl border border-slate-200 bg-white px-5.5 py-5 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="mb-3.75 flex items-center gap-2.25">
                                        <span class="flex h-5.5 w-5.5 flex-none items-center justify-center rounded-md bg-[#eff6ff] text-[11px] font-bold text-[#0d4c8f]">{{ $sec['step'] }}</span>
                                        <div class="text-[12.5px] font-semibold text-slate-900 dark:text-slate-100">{{ $sec['title'] }}</div>
                                    </div>
                                    <div class="grid grid-cols-3 gap-x-5.5 gap-y-3.5">
                                        @foreach ($sec['fields'] as $f)
                                            <div>
                                                <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $f['label'] }}</div>
                                                <div class="mt-0.75 text-[12.5px] font-medium text-slate-700 dark:text-slate-300">{{ $f['value'] }}</div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                            <div class="rounded-xl border border-slate-200 bg-white px-5.5 py-5 dark:border-slate-800 dark:bg-slate-900">
                                <div class="mb-3.75 flex items-center gap-2.25">
                                    <span class="flex h-5.5 w-5.5 flex-none items-center justify-center rounded-md bg-[#eff6ff] text-[11px] font-bold text-[#0d4c8f]">4</span>
                                    <div class="text-[12.5px] font-semibold text-slate-900 dark:text-slate-100">Uploaded Documents</div>
                                </div>
                                <div class="flex flex-col gap-1.75">
                                    @foreach ($appDocuments as $d)
                                        <div class="flex items-center gap-2.5 rounded-lg border border-slate-100 bg-[#f8fafc] px-2.75 py-2.25 dark:border-slate-800 dark:bg-slate-800/40">
                                            <iconify-icon icon="solar:file-text-linear" width="14" class="flex-none text-slate-500"></iconify-icon>
                                            <span class="min-w-0 flex-1 text-xs text-slate-700 dark:text-slate-300">{{ $d['name'] }}</span>
                                            <span class="flex-none text-[11px] font-semibold" style="color:{{ $d['noteColor'] }}">{{ $d['note'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <div class="rounded-xl border border-[#bfdbfe] bg-[#eff6ff] px-5 py-4 flex items-start gap-3">
                                <iconify-icon icon="solar:check-circle-bold" width="17" class="mt-0.5 flex-none text-[#0d4c8f]"></iconify-icon>
                                <div class="text-[11.5px] leading-relaxed text-slate-600">Certified by the parent/guardian at submission: all information given is true and correct, and hard copies will be presented during on-site verification.</div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ================= SECTIONING ================= --}}
                <div x-show="activeTab === 'sectioning'">
                    <div class="mb-4.5 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap gap-1.75">
                            @foreach ($secLevels as $f)
                                <button @click="secLevelFilter = '{{ $f['label'] }}'" :class="secLevelFilter === '{{ $f['label'] }}' ? 'bg-[#0d4c8f] text-white border-[#0d4c8f]' : 'bg-white text-slate-500 border-slate-200 dark:bg-slate-900'" class="rounded-full border px-3.5 py-1.75 text-[11.5px] font-medium">{{ $f['label'] }}</button>
                            @endforeach
                        </div>
                        <div class="flex gap-2">
                            <button @click="onAutoSection()" class="flex items-center gap-1.5 rounded-lg border border-[#86efac] bg-white px-3.5 py-2.25 text-xs font-semibold text-[#16a34a] dark:bg-slate-900">
                                <iconify-icon icon="solar:magic-stick-3-linear" width="15"></iconify-icon>Auto-Section (balanced)
                            </button>
                            <button @click="secNewOpen = true" class="flex items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white">
                                <iconify-icon icon="solar:add-circle-bold" width="15"></iconify-icon>New Section
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-[320px_1fr] items-start gap-5">
                        {{-- Unassigned Students --}}
                        <div class="rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                            <div class="border-b border-slate-100 p-4.5 dark:border-slate-800">
                                <div class="flex items-center gap-2.25">
                                    <iconify-icon icon="solar:users-group-two-rounded-linear" width="17" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                    <h3 class="m-0 text-[13px] font-semibold text-slate-900 dark:text-slate-100">Unassigned Students</h3>
                                </div>
                                <p class="m-0 mt-1 text-[11px] text-slate-400">{{ count($unassignedStudents) }} paid students awaiting a section</p>
                                <p class="m-0 mt-1.25 text-[10.5px] font-medium text-[#0d4c8f]">Tick to select, or use Select all to assign in bulk.</p>
                                <div class="mt-2.5 flex items-center justify-between">
                                    <span class="text-[11px] font-semibold text-[#0d4c8f]" x-text="secPicked.length === 0 ? 'Select students to assign' : secPicked.length + ' selected'"></span>
                                    <div class="flex gap-1.5">
                                        <button @click="secPicked = {{ json_encode(collect($unassignedStudents)->pluck('id')->values()) }}" class="rounded-md border border-slate-200 bg-white px-2.25 py-1 text-[10.5px] font-medium text-slate-500 dark:bg-slate-800">Select all</button>
                                        <button @click="secPicked = []" class="rounded-md border border-slate-200 bg-white px-2.25 py-1 text-[10.5px] font-medium text-slate-500 dark:bg-slate-800">Clear</button>
                                    </div>
                                </div>
                            </div>
                            <div class="nsb flex max-h-130 flex-col gap-1.75 overflow-y-auto p-3">
                                @foreach ($unassignedStudents as $u)
                                    <button
                                        @click="secPicked = secPicked.includes('{{ $u['id'] }}') ? secPicked.filter(x => x !== '{{ $u['id'] }}') : [...secPicked, '{{ $u['id'] }}']"
                                        :class="secPicked.includes('{{ $u['id'] }}') ? 'bg-[#eff6ff] border-[#0d4c8f]' : 'bg-white border-slate-200 dark:bg-slate-900'"
                                        class="flex w-full items-center gap-2.5 rounded-lg border px-2.75 py-2.5 text-left dark:border-slate-700"
                                    >
                                        <span :class="secPicked.includes('{{ $u['id'] }}') ? 'bg-[#0d4c8f] border-[#0d4c8f] text-white' : 'bg-white border-slate-300 text-transparent'" class="flex h-4.25 w-4.25 flex-none items-center justify-center rounded-[5px] border-[1.5px]">
                                            <iconify-icon icon="solar:check-read-linear" width="11"></iconify-icon>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-[12.5px] font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300">{{ $u['name'] }}</span>
                                            <span class="mt-0.25 block text-[10.5px] text-slate-400">{{ $u['level'] }} &middot; {{ $u['strand'] }}</span>
                                        </span>
                                        <span class="flex-none rounded-full px-1.75 py-0.5 text-[10px] font-bold {{ $u['sex'] === 'M' ? 'bg-[#eff6ff] text-[#2563eb]' : 'bg-[#fdf2f8] text-[#db2777]' }}">{{ $u['sex'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Section cards --}}
                        <div class="grid grid-cols-2 items-start gap-4">
                            @foreach ($sections as $sec)
                                <template x-if="secLevelFilter === 'All' || secLevelFilter === '{{ $sec['level'] }}' || (secLevelFilter === 'Grade 11–12' && {{ in_array($sec['level'], ['Grade 11', 'Grade 12']) ? 'true' : 'false' }})">
                                    <div class="rounded-xl border border-slate-200 bg-white p-4.5 shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                                        <div class="flex items-start justify-between gap-2.5">
                                            <div class="min-w-0">
                                                <div class="truncate text-[13.5px] font-semibold text-slate-900 dark:text-slate-100">{{ $sec['name'] }}</div>
                                                <div class="mt-1 flex items-center gap-1.5">
                                                    <iconify-icon icon="solar:user-id-linear" width="13" class="text-slate-400"></iconify-icon>
                                                    <span class="text-[11px]" style="color:{{ $sec['adviserColor'] }}">{{ $sec['adviser'] }}</span>
                                                </div>
                                            </div>
                                            <span class="flex-none rounded-full px-2 py-0.5 text-[9.5px] font-bold tracking-wide" style="background:{{ $sec['capBg'] }};color:{{ $sec['capFg'] }}">{{ $sec['capBadge'] }}</span>
                                        </div>
                                        <div class="mt-3.5">
                                            <div class="mb-1.25 flex justify-between">
                                                <span class="text-[10.5px] text-slate-400">Capacity</span>
                                                <span class="text-[11.5px] font-bold text-slate-900 dark:text-slate-100">{{ $sec['count'] }} / {{ $sec['cap'] }}</span>
                                            </div>
                                            <div class="h-1.75 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                                <div class="h-1.75 rounded-full" style="width:{{ $sec['pct'] }};background:{{ $sec['color'] }}"></div>
                                            </div>
                                        </div>
                                        <div class="mt-3 flex gap-1.75">
                                            <button class="flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-slate-200 bg-white py-2 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">
                                                <iconify-icon icon="solar:arrow-right-linear" width="14"></iconify-icon>
                                                <span x-text="secPicked.length ? 'Assign ' + secPicked.length + ' selected' : 'No matching selection'"></span>
                                            </button>
                                            <button @click="openRoster()" title="View class roster" class="flex flex-none items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">
                                                <iconify-icon icon="solar:clipboard-list-linear" width="14"></iconify-icon>Roster
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            @endforeach
                        </div>
                    </div>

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
                <div x-show="rosterPickerOpen" x-cloak @click="rosterPickerOpen = false" class="fixed inset-0 z-[216] flex items-center justify-center bg-slate-900/50 p-6">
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
                        <div class="grid flex-none grid-cols-4 gap-3.5 border-b border-slate-200 bg-white px-6.5 py-4 dark:border-slate-800 dark:bg-slate-950">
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
                        <div class="nsb flex-1 overflow-y-auto">
                            <table class="w-full border-collapse bg-white text-[12.5px] dark:bg-slate-900">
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
                                        <div class="mt-4 grid grid-cols-4 gap-3.5 border-t border-slate-300/40 pt-4">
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
                                        <div class="grid grid-cols-2 gap-2.5">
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
                                        <div class="grid grid-cols-2 gap-4">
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
                                        <div class="grid grid-cols-3 gap-x-6 gap-y-4">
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
                                        <div class="grid grid-cols-3 gap-x-6 gap-y-4">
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
                                        <div class="grid grid-cols-3 gap-x-6 gap-y-4">
                                            @foreach ($recAddress as $f)
                                                <div>
                                                    <div class="text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ $f['label'] }}</div>
                                                    <div class="mt-0.75 text-[13px] font-medium text-slate-700 dark:text-slate-300">{{ $f['value'] }}</div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-4.5">
                                        @foreach ($recParents as $p)
                                            <div class="rounded-xl border border-slate-200 bg-white p-5.5 dark:border-slate-800 dark:bg-slate-900">
                                                <div class="mb-4 flex items-center gap-2.25">
                                                    <iconify-icon icon="{{ $p['icon'] }}" width="16" class="text-[#0d4c8f]"></iconify-icon>
                                                    <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">{{ $p['title'] }}</div>
                                                    <span class="rounded-full px-2 py-0.5 text-[9.5px] font-bold" style="background:{{ $p['tagBg'] }};color:{{ $p['tagFg'] }}">{{ $p['tag'] }}</span>
                                                </div>
                                                <div class="grid grid-cols-2 gap-x-5 gap-y-3.5">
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
                                        <div class="grid grid-cols-3 gap-x-6 gap-y-4">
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
                                        <table class="w-full border-collapse text-[12.5px]">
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
                            </template>

                            <template x-if="recTab === 3">
                                <div class="flex flex-col gap-4.5">
                                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                                        <div class="border-b border-slate-100 px-5.5 py-4 text-[13px] font-semibold text-slate-900 dark:border-slate-800 dark:text-slate-100">Year-by-Year Academic History</div>
                                        <table class="w-full border-collapse text-[12.5px]">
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
                                        <div class="grid grid-cols-2 gap-3">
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
                    <div class="mb-5.5 grid grid-cols-3 gap-4">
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
                                <div class="mt-0.5 text-[11.5px] text-slate-400">&#9679; cleared &middot; &#9675; awaiting sign-off &middot; &#9888; on hold — click to toggle</div>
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
                                                    <button class="h-6.5 w-6.5 rounded-[7px] border-none bg-transparent p-0 text-sm" style="color:{{ $mark === '●' ? '#16a34a' : ($mark === '⚠' ? '#dc2626' : '#cbd5e1') }}">{{ $mark }}</button>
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
                                    @foreach ($lrqFilters as $f)
                                        <button class="flex h-8 items-center gap-1.5 whitespace-nowrap rounded-lg border px-3 text-[11.5px] font-semibold" style="border-color:{{ $f['border'] }};background:{{ $f['bg'] }};color:{{ $f['fg'] }}">{{ $f['label'] }}<span class="opacity-65">{{ $f['count'] }}</span></button>
                                    @endforeach
                                    <button @click="docMatrixOpen = !docMatrixOpen" title="Document Access Matrix" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-[#0d4c8f] dark:bg-slate-800">
                                        <iconify-icon icon="solar:question-circle-bold" width="17"></iconify-icon>
                                    </button>
                                </div>
                                <x-registrar-doc-matrix />
                            </div>
                            <table class="w-full border-collapse text-[12.5px]">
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
                                    @foreach ($lrqRows as $r)
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5.5 py-3">
                                                <div class="font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300">{{ $r['learner'] }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $r['sub'] }}</div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-600 dark:text-slate-400">{{ $r['doc'] }}</td>
                                            <td class="whitespace-nowrap px-3 py-3 text-slate-500">{{ $r['dateReq'] }}</td>
                                            <td class="px-3 py-3">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <span class="h-1.75 w-1.75 flex-none rounded-full" style="background:{{ $r['dot'] }}"></span>
                                                    <span class="font-semibold" style="color:{{ $r['statusFg'] }}">{{ $r['statusLabel'] }}</span>
                                                </div>
                                                <div class="mt-0.5 text-[11px] text-slate-400">{{ $r['statusSub'] }}</div>
                                            </td>
                                            <td class="px-5.5 py-3 text-right">
                                                <div class="flex flex-col items-end gap-1.5">
                                                    @if ($r['action'] === 'holds')
                                                        <button @click="openAction('View Holds', 'Acknowledge', '#dc2626')" class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-[#fecaca] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#dc2626] dark:bg-slate-800"><iconify-icon icon="solar:danger-triangle-bold" width="12"></iconify-icon>View Holds</button>
                                                        <button class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-[#bfdbfe] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] dark:bg-slate-800"><iconify-icon icon="solar:shield-check-bold" width="12"></iconify-icon>Override &amp; Issue</button>
                                                        <button class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:chat-round-dots-bold" width="12"></iconify-icon>Notify Parent</button>
                                                    @else
                                                        <button class="flex items-center gap-1.25 whitespace-nowrap rounded-[7px] border border-[#bbf7d0] bg-white px-2.5 py-1.5 text-[11px] font-bold text-[#16a34a] dark:bg-slate-800"><iconify-icon icon="solar:inbox-out-bold" width="12"></iconify-icon>Release Document</button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </template>

                    {{-- Tab 1: Outbound --}}
                    <template x-if="reqTab === 1">
                        <div>
                            <div class="relative flex flex-wrap items-center justify-between gap-3.5 border-b border-slate-100 px-5.5 py-4 dark:border-slate-800">
                                <div class="min-w-55 flex-1 text-[11.5px] leading-relaxed text-slate-500">Chasing these records is what keeps learners Temporarily Enrolled. Every follow-up is logged with date and outcome.</div>
                                <div class="flex flex-none items-center gap-2.5">
                                    <button @click="docMatrixOpen = !docMatrixOpen" title="Document Access Matrix" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-[#0d4c8f] dark:bg-slate-800">
                                        <iconify-icon icon="solar:question-circle-bold" width="17"></iconify-icon>
                                    </button>
                                    <button class="flex flex-none items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white"><iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>New request</button>
                                </div>
                                <x-registrar-doc-matrix />
                            </div>
                            <table class="w-full border-collapse text-[12.5px]">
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
                                    @foreach ($outbound as $o)
                                        <tr class="border-b border-slate-100 dark:border-slate-800">
                                            <td class="px-5.5 py-3">
                                                <div class="font-medium uppercase tracking-wide text-slate-700 dark:text-slate-300">{{ $o['learner'] }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $o['level'] }}</div>
                                            </td>
                                            <td class="px-3 py-3">
                                                <div class="text-slate-600 dark:text-slate-400">{{ $o['school'] }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $o['contact'] }}</div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500">{{ $o['doc'] }}</td>
                                            <td class="px-3 py-3">
                                                <div class="font-semibold" style="color:{{ $o['nextFollowFg'] }}">{{ $o['nextFollow'] }}</div>
                                                <div class="text-[11px] text-slate-400">sent {{ $o['requested'] }} &middot; {{ $o['days'] }}</div>
                                            </td>
                                            <td class="px-3 py-3 text-slate-500">{{ $o['follows'] }}</td>
                                            <td class="px-5.5 py-3 text-right">
                                                <div class="inline-flex items-center gap-2">
                                                    <span class="rounded-full px-2.25 py-0.5 text-[10px] font-semibold" style="background:{{ $o['chipBg'] }};color:{{ $o['chipFg'] }}">{{ $o['state'] }}</span>
                                                    @if (! $o['received'])
                                                        <button @click="reminderConfirmOpen = true" class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:letter-bold" width="12"></iconify-icon>Follow up</button>
                                                        <button @click="receiveOpen = true" class="flex items-center gap-1.25 rounded-[7px] border border-[#bbf7d0] bg-white px-2.5 py-1.5 text-[11px] font-bold text-[#16a34a] dark:bg-slate-800"><iconify-icon icon="solar:inbox-in-linear" width="12"></iconify-icon>Mark received</button>
                                                    @elseif ($o['attachedLabel'])
                                                        <button class="flex items-center gap-1.25 rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#0d4c8f] dark:bg-slate-800"><iconify-icon icon="solar:file-check-linear" width="12"></iconify-icon>{{ $o['attachedLabel'] }}</button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </template>

                    {{-- Tab 2: Inbound --}}
                    <template x-if="reqTab === 2">
                        <div class="px-5.5 py-5">
                            <div class="relative mb-3.5 flex flex-wrap items-center justify-between gap-3.5">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    @foreach ($inboundFilters as $f)
                                        <button class="flex h-8 items-center gap-1.5 whitespace-nowrap rounded-lg border px-3 text-[11.5px] font-semibold" style="border-color:{{ $f['border'] }};background:{{ $f['bg'] }};color:{{ $f['fg'] }}">{{ $f['label'] }}<span class="opacity-65">{{ $f['count'] }}</span></button>
                                    @endforeach
                                    <button @click="docMatrixOpen = !docMatrixOpen" title="Document Access Matrix" class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 bg-white text-[#0d4c8f] dark:bg-slate-800">
                                        <iconify-icon icon="solar:question-circle-bold" width="17"></iconify-icon>
                                    </button>
                                </div>
                                <button class="flex flex-none items-center gap-1.5 rounded-lg border-none bg-[#0d4c8f] px-3.5 py-2.25 text-xs font-semibold text-white"><iconify-icon icon="solar:add-circle-bold" width="14"></iconify-icon>Log Inbound Request</button>
                                <x-registrar-doc-matrix :school-to-school="true" />
                            </div>
                            <div class="flex flex-col gap-2.75">
                                @foreach ($inbound as $i)
                                    <div class="flex flex-wrap items-start gap-4 rounded-[10px] border border-slate-200 p-4 dark:border-slate-800">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2.25">
                                                <span class="text-[13px] font-semibold uppercase tracking-wide text-slate-700 dark:text-slate-300">{{ $i['learner'] }}</span>
                                                <span class="rounded-full px-2.25 py-0.5 text-[9.5px] font-bold" style="background:{{ $i['chipBg'] }};color:{{ $i['chipFg'] }}">{{ $i['state'] }}</span>
                                            </div>
                                            <div class="mt-0.75 text-[11.5px] text-slate-400">{{ $i['doc'] }} &middot; requested by {{ $i['school'] }} &middot; received {{ $i['received'] }}</div>
                                            @if ($i['why'])
                                                <div class="mt-1 text-[11.5px] font-medium" style="color:{{ $i['whyFg'] }}">{{ $i['why'] }}</div>
                                            @endif
                                            @if ($i['released'])
                                                <div class="mt-1 text-[11.5px] font-medium text-[#16a34a]">{{ $i['released'] }}</div>
                                            @endif
                                        </div>
                                        <button @click="{{ $i['btnLabel'] === 'View Holds' ? "openAction('View Holds', 'Acknowledge', '#dc2626')" : ($i['btnLabel'] === 'Release SF10' ? 'receiveOpen = true' : '') }}" class="flex-none whitespace-nowrap rounded-lg border px-3.5 py-2.25 text-xs font-semibold" style="border-color:{{ $i['btnBorder'] }};background:{{ $i['btnBg'] }};color:{{ $i['btnFg'] }}">{{ $i['btnLabel'] }}</button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Send reminder modal --}}
                <div x-show="reminderConfirmOpen" x-cloak @click="reminderConfirmOpen = false" class="fixed inset-0 z-[210] flex items-center justify-center bg-slate-900/60 p-10">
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

                {{-- Receive document modal --}}
                <div x-show="receiveOpen" x-cloak @click="receiveOpen = false" class="fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/60 p-10">
                    <div @click.stop x-data="{ verified: false }" class="w-115 max-w-full overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#dbeafe]"><iconify-icon icon="solar:inbox-in-linear" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div>
                                <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">Verify &amp; Mark Official</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Kyla Marie D. Santos &middot; Form 137 / SF10</div>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3.25 px-5 py-4">
                            <div>
                                <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Student / Parent Portal Submission</div>
                                <div class="flex items-center gap-2.5 rounded-lg border border-slate-200 bg-[#f8fafc] p-3 dark:border-slate-700 dark:bg-slate-800">
                                    <iconify-icon icon="solar:file-text-bold" width="18" class="flex-none text-slate-500"></iconify-icon>
                                    <div class="min-w-0 flex-1 truncate text-[11.5px] font-medium text-slate-700 dark:text-slate-300">SF10_Santos_StJerome.pdf</div>
                                    <button class="flex flex-none items-center gap-1 rounded-[7px] border border-slate-200 bg-white px-2.5 py-1.25 text-[11px] font-semibold text-[#0d4c8f]"><iconify-icon icon="solar:eye-linear" width="13"></iconify-icon>Preview</button>
                                </div>
                                <div class="mt-2 text-[10.5px] text-slate-400">— OR upload official scan directly if received via mail/courier</div>
                                <div class="mt-1.5 rounded-lg border-[1.5px] border-dashed border-slate-300 bg-[#f8fafc] p-3.5 text-center dark:border-slate-600 dark:bg-slate-800">
                                    <div class="text-[11.5px] text-slate-500">Drop the scan here or <span class="font-semibold text-[#0d4c8f]">browse</span></div>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2.75">
                                <div>
                                    <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Date received</div>
                                    <input value="Jul 30, 2026" class="w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </div>
                                <div>
                                    <div class="mb-1.5 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Received from / via</div>
                                    <input value="Courier" class="w-full rounded-lg border border-slate-200 px-2.75 py-2.25 text-[12.5px] text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                </div>
                            </div>
                            <button @click="verified = !verified" class="flex items-center gap-2.25 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-left dark:bg-slate-800">
                                <span :class="verified ? 'bg-[#0d4c8f] border-[#0d4c8f]' : 'bg-white border-slate-200'" class="flex h-4.25 w-4.25 flex-none items-center justify-center rounded-[5px] border-[1.5px]">
                                    <iconify-icon x-show="verified" icon="solar:check-read-linear" width="11" class="text-white"></iconify-icon>
                                </span>
                                <span class="text-xs font-medium text-slate-700 dark:text-slate-300">Verified: Physical document contains official school dry seal</span>
                            </button>
                            <div class="text-[11px] leading-relaxed text-slate-400">Logging receipt marks this document as complete and converts the student to <strong class="text-slate-700">Officially Enrolled</strong>.</div>
                        </div>
                        <div class="flex justify-end gap-2.25 bg-[#f8fafc] px-5 py-3.5 dark:bg-slate-800/40">
                            <button @click="receiveOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Cancel</button>
                            <button @click="receiveOpen = false" class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Confirm &amp; Mark Official</button>
                        </div>
                    </div>
                </div>

                {{-- Change requirement modal --}}
                <div x-show="reqModalOpen" x-cloak @click="reqModalOpen = false" class="fixed inset-0 z-[260] flex items-center justify-center bg-slate-900/60 p-10">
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
                    <div class="grid grid-cols-3 gap-4">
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
                        <div class="flex items-start border-b border-slate-200 bg-[#fafbfc] px-5.5 py-4.5 dark:border-slate-800 dark:bg-slate-800/40">
                            @foreach ($eosyTabs as $ti => $tl)
                                <div class="flex flex-1 items-start gap-2.5">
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
                                        <span class="mt-3.25 h-0.5 min-w-3.5 flex-1 bg-slate-200 dark:bg-slate-700"></span>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <template x-if="eosyTab === 1">
                            <div>
                                <table class="w-full border-collapse text-[12.5px]">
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
                                <div class="border-t border-slate-100 bg-[#fafbfc] px-5.5 py-5 dark:border-slate-800 dark:bg-slate-800/40">
                                    <div class="mb-3.5 flex items-center gap-2.25">
                                        <iconify-icon icon="solar:danger-triangle-bold" width="16" class="text-slate-700 dark:text-slate-300"></iconify-icon>
                                        <div class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Blockers — students holding up their section</div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2.75">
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

                                <table class="w-full border-collapse text-[12.5px]">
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
                        </template>

                        <template x-if="eosyTab === 4">
                            <div class="p-5.5">
                                <div class="mb-4.5 text-xs leading-relaxed text-slate-500">DepEd Order 8, s. 2015 — failed 1–2 learning areas goes to remedial; failed 3 or more, or failed remedial, is retained. Re-enrollment stays locked until the remedial result is entered.</div>
                                <table class="w-full border-collapse text-[12.5px]">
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
                                <table class="w-full border-collapse text-[12.5px]">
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
                        </template>
                    </div>
                </div>

                {{-- Review promotion entries modal --}}
                <div x-show="reviewOpen" x-cloak @click="reviewOpen = false" class="fixed inset-0 z-[215] flex items-center justify-center bg-slate-900/60 p-10">
                    <div @click.stop class="flex max-h-full w-130 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                        <div class="flex items-start gap-3 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                            <div class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-[#eff6ff]"><iconify-icon icon="solar:document-text-bold" width="18" class="text-[#0d4c8f]"></iconify-icon></div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-slate-900 dark:text-slate-100">Promotion entries</div>
                                <div class="mt-0.5 text-[11.5px] text-slate-400">Grade 11 — Aquinas &middot; Mrs. Liza Fernandez</div>
                            </div>
                            <button @click="reviewOpen = false" class="flex h-7.5 w-7.5 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon></button>
                        </div>
                        <div class="nsb flex-1 overflow-y-auto">
                            <table class="w-full border-collapse text-[12.5px]">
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
                <div x-show="remOpen" x-cloak @click="remOpen = false" class="fixed inset-0 z-[215] flex items-center justify-center bg-slate-900/60 p-10">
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
                            <div class="grid grid-cols-2 gap-2.75">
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
                <div x-show="remRejectOpen" x-cloak @click="remRejectOpen = false" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/60 p-10">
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
                <div x-show="rolloverConfirmOpen" x-cloak @click="rolloverConfirmOpen = false" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/60 p-10">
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
                <div x-show="cancelBatchOpen" x-cloak @click="cancelBatchOpen = false" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/60 p-10">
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
                <div x-show="dryRunOpen" x-cloak @click="dryRunOpen = false" class="fixed inset-0 z-[215] flex items-center justify-center bg-slate-900/60 p-10">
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

                {{-- ================= AUDIT LOG ================= --}}
                <div x-show="activeTab === 'audit'" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex flex-wrap items-center justify-between gap-3.5 border-b border-slate-100 px-5.5 py-4 dark:border-slate-800">
                        <div class="flex flex-wrap gap-1.75">
                            @foreach ($auditFilters as $f)
                                <button class="rounded-full border px-3.25 py-1.75 text-[11.5px] font-semibold" style="border-color:{{ $f['border'] }};background:{{ $f['bg'] }};color:{{ $f['fg'] }}">{{ $f['label'] }}</button>
                            @endforeach
                        </div>
                        <button @click="exportAuditLog()" class="flex flex-none items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2.25 text-xs font-semibold text-[#0d4c8f] dark:bg-slate-900">
                            <iconify-icon icon="solar:download-minimalistic-linear" width="14"></iconify-icon>Export log
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-5.5 py-3 dark:border-slate-800">
                        <select x-model="auditCategory" class="h-8.5 rounded-lg border border-slate-200 px-2.5 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            @foreach ($auditCategoryOptions as $opt)
                                <option value="{{ $opt }}">{{ $opt }}</option>
                            @endforeach
                        </select>
                        <select x-model="auditDateRange" class="h-8.5 rounded-lg border border-slate-200 px-2.5 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            <option>All time</option><option>Today</option><option>Last 7 Days</option><option>Custom Range</option>
                        </select>
                        <template x-if="auditDateRange === 'Custom Range'">
                            <div class="flex items-center gap-1.5">
                                <input type="date" class="h-8.5 rounded-lg border border-slate-200 px-2.25 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                <span class="text-[11.5px] text-slate-400">to</span>
                                <input type="date" class="h-8.5 rounded-lg border border-slate-200 px-2.25 text-xs text-slate-700 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            </div>
                        </template>
                    </div>
                    <div class="nsb overflow-x-auto">
                        <table class="w-full min-w-200 border-collapse text-[12.5px]">
                            <thead>
                                <tr class="border-b border-slate-100 bg-[#f8fafc] dark:border-slate-800 dark:bg-slate-800">
                                    <th class="px-5.5 py-2 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Action</th>
                                    <th class="px-3 py-2 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Details</th>
                                    <th class="px-3 py-2 text-left text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Actor</th>
                                    <th class="px-5.5 py-2 text-right text-[10.5px] font-semibold uppercase tracking-wide text-slate-400">Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($auditRows as $ai => $a)
                                    <tr class="border-b border-slate-100 dark:border-slate-800">
                                        <td class="px-5.5 py-2">
                                            <div class="flex items-center gap-2.25">
                                                <span class="flex h-6 w-6 flex-none items-center justify-center rounded-[7px]" style="background:{{ $a['tint'] }}"><iconify-icon icon="{{ $a['icon'] }}" width="12" style="color:{{ $a['fg'] }}"></iconify-icon></span>
                                                <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $a['act'] }}</span>
                                            </div>
                                        </td>
                                        <td class="px-3 py-2 text-slate-600 dark:text-slate-400">
                                            {{ $a['obj'] }}
                                            @if ($a['hasDiff'])
                                                <button @click="expandedDiff = expandedDiff === {{ $ai }} ? null : {{ $ai }}" class="ml-2 inline-flex items-center gap-0.75 rounded-full border border-slate-200 bg-[#f8fafc] px-2 py-0.5 text-[10.5px] font-semibold text-[#0d4c8f] dark:border-slate-700 dark:bg-slate-800">
                                                    View Diff<iconify-icon :icon="expandedDiff === {{ $ai }} ? 'solar:alt-arrow-up-linear' : 'solar:alt-arrow-down-linear'" width="10"></iconify-icon>
                                                </button>
                                                <div x-show="expandedDiff === {{ $ai }}" x-cloak class="mt-1.5 flex items-center gap-2 text-[11.5px]">
                                                    <span class="rounded-md bg-[#fee2e2] px-2 py-0.5 font-semibold text-[#b91c1c] line-through">{{ $a['diffBefore'] }}</span>
                                                    <iconify-icon icon="solar:arrow-right-linear" width="12" class="text-slate-400"></iconify-icon>
                                                    <span class="rounded-md bg-[#dcfce7] px-2 py-0.5 font-semibold text-[#15803d]">{{ $a['diffAfter'] }}</span>
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-3 py-2">
                                            <div class="font-medium text-slate-700 dark:text-slate-300">{{ $a['who'] }}</div>
                                            <span class="text-[10.5px] text-slate-400">{{ $a['role'] }}</span>
                                        </td>
                                        <td class="whitespace-nowrap px-5.5 py-2 text-right text-slate-400">{{ $a['t'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-3.5 border-t border-slate-100 px-5.5 py-3 dark:border-slate-800">
                        <div class="flex items-center gap-2.5">
                            <iconify-icon icon="solar:lock-keyhole-minimalistic-bold" width="14" class="flex-none text-slate-400"></iconify-icon>
                            <span class="text-[11px] leading-relaxed text-slate-400">The audit log is append-only. Entries cannot be edited or deleted by any role, including Superadmin.</span>
                        </div>
                        <span class="flex-none text-[11.5px] text-slate-400">Showing {{ count($auditRows) }} of {{ count($auditRows) }} logs</span>
                    </div>
                </div>

                {{-- ================= SETTINGS ================= --}}
                <div x-show="activeTab === 'settings'" class="flex min-h-130 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(0,0,0,.04)] dark:border-slate-800 dark:bg-slate-900" style="max-height:calc(100vh - 160px)">
                    <div class="nsb flex w-61 flex-none flex-col gap-0.5 overflow-y-auto border-r border-slate-100 bg-[#fafbfc] p-3.5 dark:border-slate-800 dark:bg-slate-950">
                        @foreach ($setTabs as $ti => $tl)
                            <button @click="setTab = {{ $ti + 1 }}" :class="setTab === {{ $ti + 1 }} ? 'bg-[#eff6ff] text-[#0d4c8f]' : 'bg-transparent text-slate-500'" class="w-full rounded-lg px-3 py-2.5 text-left text-[12.5px] font-semibold">{{ $tl }}</button>
                        @endforeach
                    </div>
                    <div class="nsb min-w-0 flex-1 overflow-y-auto">

                        <template x-if="setTab === 1">
                            <div class="p-5.5">
                                <div class="mb-5.5 grid grid-cols-2 gap-4">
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
                                <table class="w-full border-collapse text-[12.5px]">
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

                        <template x-if="setTab === 5">
                            <div class="flex flex-col gap-2.5 p-5.5">
                                <div class="mb-1 text-xs leading-relaxed text-slate-500">Every account belongs to exactly one role. Roles determine which modules are visible and what actions can be taken.</div>
                                @foreach ($roles as $r)
                                    <div class="flex items-center gap-3.5 rounded-[10px] border border-slate-200 p-4 dark:border-slate-800">
                                        <span class="flex-none rounded-full px-2.75 py-1 text-[10.5px] font-bold" style="background:{{ $r['chipBg'] }};color:{{ $r['chipFg'] }}">{{ $r['role'] }}</span>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[12.5px] font-semibold text-slate-700 dark:text-slate-300">{{ $r['people'] }}</div>
                                            <div class="mt-0.5 text-[11px] leading-snug text-slate-400">{{ $r['scope'] }}</div>
                                        </div>
                                        <button @click='openManage({!! json_encode(["role" => $r["role"], "people" => $r["people"], "scope" => $r["scope"], "chipBg" => $r["chipBg"], "chipFg" => $r["chipFg"]]) !!})' class="flex-none rounded-[7px] border border-slate-200 bg-white px-3 py-1.75 text-[11.5px] font-semibold text-[#0d4c8f] dark:bg-slate-800">Manage</button>
                                    </div>
                                @endforeach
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
                            <iconify-icon icon="solar:clipboard-list-linear" width="14"></iconify-icon>View Class Roster
                        </button>
                    </div>
                    <table class="w-full border-collapse text-left text-[12.5px]">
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
                    <div class="flex items-center justify-between p-3.5">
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
                <div x-show="wdModalOpen" x-cloak @click="wdModalOpen = false" class="fixed inset-0 z-[280] flex items-center justify-center bg-slate-900/60 p-9">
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
                            <div class="grid grid-cols-2 gap-3.5">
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
                <div x-show="impOpen" x-cloak @click="impOpen = false" class="fixed inset-0 z-[300] flex items-center justify-center bg-slate-900/60 p-9">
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
                                        <div class="grid grid-cols-2 gap-2.75">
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
                                        <div class="grid grid-cols-3 gap-x-4 gap-y-2.75 p-4">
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
                                            <div class="grid grid-cols-3 gap-x-4 gap-y-2.75 border-t border-slate-200 p-4 dark:border-slate-700">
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
                                    <div class="grid grid-cols-4 gap-3">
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
                                    <div class="grid w-full max-w-160 grid-cols-2 gap-3.25 text-left">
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
                    <div class="grid grid-cols-2 gap-4">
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
                        <table class="w-full border-collapse text-left text-[12.5px]">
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
                                        x-show="!officializedTemp.includes('{{ $t['name'] }}')"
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
                                                    @click="receivedTemp.push('{{ $t['name'] }}')"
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

                {{-- ================= ANNOUNCEMENTS ================= --}}
                <div x-show="activeTab === 'announcements'" class="grid grid-cols-[420px_1fr] items-start gap-4.5">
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
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Publish on</label>
                                    <input type="date" value="2026-07-29" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
                                </div>
                                <div>
                                    <label class="mb-1.25 block text-[11px] font-semibold text-slate-500">Show until</label>
                                    <input type="date" value="2026-08-31" class="h-9 w-full rounded-lg border border-slate-200 bg-[#f8fafc] px-2.5 text-[12.5px] text-slate-800 outline-none dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100">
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
                                    <input type="file" multiple class="hidden">
                                </label>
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
                                    <button class="flex h-8.5 items-center gap-1.5 whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3.25 text-xs font-semibold text-[#0d4c8f] dark:bg-slate-900">
                                        <iconify-icon icon="solar:calendar-add-bold" width="14"></iconify-icon>Add entries
                                    </button>
                                    <button class="flex h-8.5 items-center gap-1.5 whitespace-nowrap rounded-lg border-none bg-[#0d4c8f] px-3.25 text-xs font-semibold text-white">
                                        <iconify-icon icon="solar:printer-bold" width="14"></iconify-icon>Generate calendar
                                    </button>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2.75 px-5 py-4">
                                @foreach ($calMonths as $m)
                                    <div class="rounded-[10px] border border-slate-100 p-3.5 dark:border-slate-800">
                                        <div class="mb-2.5 flex items-center justify-between gap-2.5">
                                            <span class="text-[11px] font-bold uppercase tracking-wide text-[#0d4c8f]">{{ $m['label'] }}</span>
                                            <span class="text-[10.5px] text-slate-400">{{ $m['count'] }}</span>
                                        </div>
                                        <div class="flex flex-col gap-1.75">
                                            @foreach ($m['items'] as $e)
                                                <div class="flex items-center gap-2.25">
                                                    <span class="h-1.75 w-1.75 flex-none rounded-full" style="background:{{ $e['color'] }}"></span>
                                                    <span class="min-w-0 flex-1 truncate text-[11.5px] text-slate-700 dark:text-slate-300">{{ $e['title'] }}</span>
                                                    <span class="flex-none tabular-nums text-[10.5px] text-slate-400">{{ $e['day'] }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <p class="mt-8 text-center text-[11.5px] text-slate-400">&copy; 2026 My Messiah School of Cavite. All rights reserved.</p>

                {{-- Manage role modal --}}
                <div x-show="manageOpen" x-cloak @click="manageOpen = false" class="fixed inset-0 z-[220] flex items-center justify-center bg-slate-900/55 p-7.5">
                    <template x-if="manageOpen">
                        <div @click.stop class="flex max-h-[86vh] w-130 max-w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-slate-900">
                            <div class="flex items-center justify-between gap-3.5 border-b border-slate-100 px-5.5 py-4.5 dark:border-slate-800">
                                <div class="flex min-w-0 items-center gap-2.75">
                                    <span class="flex-none rounded-full px-2.75 py-0.75 text-[10.5px] font-bold" :style="'background:' + manageRole.chipBg + ';color:' + manageRole.chipFg"><span x-text="manageRole.role"></span></span>
                                    <span class="truncate text-[13.5px] font-semibold text-slate-900 dark:text-slate-100" x-text="manageRole.people"></span>
                                </div>
                                <button @click="manageOpen = false" class="flex h-7 w-7 flex-none items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 dark:bg-slate-800"><iconify-icon icon="solar:close-circle-linear" width="15"></iconify-icon></button>
                            </div>
                            <div class="border-b border-slate-50 px-5.5 py-4 text-[11.5px] leading-relaxed text-slate-500 dark:border-slate-800" x-text="manageRole.scope"></div>
                            <div class="nsb flex-1 overflow-y-auto px-5.5 pb-4.5 pt-1.5">
                                <div class="px-0 pb-2 pt-3 text-[10px] font-bold uppercase tracking-wide text-slate-400">Module permissions</div>
                                @foreach ($permRows as $p)
                                    <div class="flex items-center gap-2.75 border-b border-slate-50 py-2.5 dark:border-slate-800">
                                        <iconify-icon icon="{{ $p['icon'] }}" width="16" class="flex-none" style="color:{{ $p['fg'] }}"></iconify-icon>
                                        <span class="min-w-0 flex-1 text-[12.5px] text-slate-700 dark:text-slate-300">{{ $p['label'] }}</span>
                                        <span class="flex-none text-[11px] font-semibold" style="color:{{ $p['fg'] }}">{{ $p['label2'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                            <div class="flex justify-end gap-2.25 border-t border-slate-100 bg-[#f8fafc] px-5.5 py-3.5 dark:border-slate-800 dark:bg-slate-800/40">
                                <button @click="manageOpen = false" class="rounded-lg border border-slate-200 bg-white px-3.75 py-2.5 text-[12.5px] font-semibold text-slate-500 dark:bg-slate-900">Close</button>
                                <button class="rounded-lg border-none bg-[#0d4c8f] px-4 py-2.5 text-[12.5px] font-semibold text-white">Edit permissions</button>
                            </div>
                        </div>
                    </template>
                </div>

            </main>
        </div>
    </div>
</x-layout>
