{{--
 | A school report, shared by the School Head and Registrar.
 |
 | Deliberately standalone — no shared layout component, no Vite, no Tailwind. The site
 | stylesheet's reset and dark-mode variables fight a millimetre-sized print
 | layout, exactly as they do on the admission E-Application sheet, so this
 | carries its own CSS and nothing else. Everything is inline and self-contained
 | because headless Chromium loads it from a temp file with no access to the
 | app's asset host.
 |
 | A4 portrait, except wide reports which print landscape — the enrollment
 | summary, section occupancy, exception/approval and academic-completion
 | tables carry enough columns to need the wider page.
 |
 | `$standalone` is set only by the print route and adds the on-page Print
 | button. It deliberately does NOT call window.print() on load: a native print
 | dialog renders its own preview, so firing it automatically stacks two
 | previews on top of each other.
--}}
@php
    $wide = (bool) ($r['wide'] ?? false);
    $standalone = $standalone ?? false;
    $summaryReport = ($r['key'] ?? null) === \App\Support\EnrollmentReporter::SUMMARY;
    $occupancyReport = ($r['key'] ?? null) === \App\Support\EnrollmentReporter::OCCUPANCY;
    $clearanceReport = ($r['key'] ?? null) === \App\Support\SchoolHeadReporter::CLEARANCE;
    $academicReport = ($r['key'] ?? null) === \App\Support\SchoolHeadReporter::ACADEMIC;
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    @if (! empty($r['counted_at'] ?? $r['prepared_at']))
        <meta name="mmsc-report-footer" content="{{ $r['counted_at'] ?? $r['prepared_at'] }}">
    @endif
    <title>{{ $r['title'] }} — {{ $r['school'] }}</title>
    <style>
        @page { size: A4 {{ $wide ? 'landscape' : 'portrait' }}; margin: 0; }

        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }

        body {
            font-family: "Segoe UI", "Helvetica Neue", Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.45;
            color: #1e293b;
            background: #fff;
        }

        .sheet { width: 100%; padding: 12mm; }

        /* ---- masthead ---- */
        .head {
            border-bottom: 2px solid #0d4c8f;
            padding-bottom: 8px;
            margin-bottom: 8px;
        }
        .school {
            font-size: 13pt;
            font-weight: 700;
            color: #0d4c8f;
            letter-spacing: .2px;
        }
        .office { font-size: 8.5pt; color: #64748b; margin-top: 1px; }
        .title {
            font-size: 15pt;
            font-weight: 700;
            margin-top: 10px;
            color: #0f172a;
        }
        .note { font-size: 8.5pt; color: #64748b; margin-top: 2px; }

        .meta {
            margin-top: 10px;
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        .meta td { padding: 1.5px 0; vertical-align: top; }
        .meta .k { color: #64748b; width: 26mm; }
        .meta .v { color: #0f172a; font-weight: 600; }

        /* ---- summary strip ---- */
        .summary {
            display: flex;
            gap: 6px;
            margin: 0 0 7px;
            flex-wrap: wrap;
        }
        .stat {
            flex: 1 1 0;
            min-width: 32mm;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #0d4c8f;
            border-radius: 3px;
            padding: 4px 7px;
        }
        .stat .l { font-size: 7.5pt; color: #64748b; text-transform: uppercase; letter-spacing: .4px; }
        .stat .v { font-size: 13pt; font-weight: 700; color: #0f172a; margin-top: 1px; }
        .section-block { break-inside: avoid; page-break-inside: avoid; }

        /* ---- tables ---- */
        h2.section {
            font-size: 10pt;
            font-weight: 700;
            color: #0d4c8f;
            margin: 9px 0 4px;
            padding-bottom: 3px;
            border-bottom: 1px solid #e2e8f0;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }
        table.data thead th {
            background: #eff6ff;
            color: #0d4c8f;
            font-weight: 700;
            text-align: left;
            padding: 5px 6px;
            border: 1px solid #cbd5e1;
            font-size: 8pt;
            text-transform: uppercase;
            letter-spacing: .3px;
        }
        table.data tbody td {
            padding: 4px 6px;
            border: 1px solid #e2e8f0;
            vertical-align: top;
        }
        table.data tbody tr:nth-child(even) td { background: #f8fafc; }

        /* Repeat the header on every printed page — a six-page roster whose
           columns are only labelled on page one is unreadable on paper. */
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }

        .foot {
            margin-top: 18px;
            padding-top: 8px;
            border-top: 1px solid #e2e8f0;
            font-size: 7.5pt;
            color: #94a3b8;
        }
        .sign {
            margin-top: 22px;
            width: 70mm;
            border-top: 1px solid #475569;
            padding-top: 3px;
            font-size: 8.5pt;
            color: #0f172a;
            font-weight: 600;
        }
        .sign span { display: block; font-weight: 400; color: #64748b; font-size: 7.5pt; }

        .empty {
            border: 1px dashed #cbd5e1;
            background: #f8fafc;
            border-radius: 4px;
            padding: 18px;
            text-align: center;
            color: #475569;
            font-size: 9.5pt;
        }
        .right { text-align: right !important; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .muted-zero { color: #94a3b8; font-weight: 400; }
        .table-scroll { max-height: 48vh; overflow: auto; }
        .table-scroll thead { position: sticky; top: 0; z-index: 1; }
        .summary-panels { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; break-inside: avoid; page-break-inside: avoid; margin: 0 0 7px; }
        .summary-panels h2.section { margin-top: 4px; }
        .summary-panels .data { font-size: 7.5pt; }
        .summary-panels .data td { padding: 2px 5px; }
        .summary-panels .panel-total td { font-weight: 700; border-top: 1px solid #94a3b8; }
        .band-row td { background: #eaf2fb !important; color: #0d4c8f; font-weight: 700; }
        .subtotal-row td { background: #f1f5f9 !important; font-weight: 700; border-top: 1.5px solid #94a3b8 !important; }
        .strand-row td:first-child { padding-left: 18px !important; color: #475569; }
        .grand-row td { background: #dbeafe !important; font-weight: 700; border-top: 2px solid #0d4c8f !important; }
        .subtotal-row, .grand-row { break-before: avoid; page-break-before: avoid; }
        .charts { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin: 0 0 6px; break-inside: avoid; page-break-inside: avoid; }
        .chart { border: 1px solid #e2e8f0; border-radius: 4px; padding: 4px 5px; min-width: 0; }
        .chart-title { font-size: 7pt; font-weight: 700; color: #334155; margin-bottom: 2px; }
        .reconcile { margin-top: 4px; padding: 4px 6px; border-radius: 3px; font-weight: 700; color: #166534; background: #f0fdf4; }
        .reconcile.bad { color: #b91c1c; background: #fef2f2; }
        .sex-note { margin: 0 0 4px; color: #64748b; font-size: 7.5pt; }
        .occupancy-bar { display: inline-block; width: 20mm; height: 3mm; margin-right: 4px; border: 1px solid #cbd5e1; vertical-align: middle; }
        .occupancy-bar i { display: block; height: 100%; background: #0d4c8f; }
        .state-badge { display: inline-block; border-radius: 999px; padding: 1px 6px; font-size: 7pt; font-weight: 700; }
        .state-badge.draft { color: #92400e; background: #fef3c7; }
        .state-badge.finalized { color: #166534; background: #dcfce7; }
        .left-note { margin: 0 0 7px; color: #475569; font-size: 8pt; }

        /* ---- the print button, screen only ---- */
        .toolbar {
            position: sticky; top: 0;
            display: flex; justify-content: flex-end; gap: 8px;
            padding: 10px 0 14px;
            background: #fff;
        }
        .toolbar button {
            font: inherit;
            font-weight: 600;
            font-size: 9pt;
            color: #fff;
            background: #0d4c8f;
            border: none;
            border-radius: 5px;
            padding: 7px 14px;
            cursor: pointer;
        }
        @media print {
            .toolbar { display: none; }
            .sheet { padding: 12mm; }
            .table-scroll { max-height: none; overflow: visible; }
            .table-scroll thead { position: static; }
            tr, .summary-panels, .charts { break-inside: avoid; page-break-inside: avoid; }

            .enrollment-summary { font-size: 8pt; line-height: 1.2; }
            .enrollment-summary .head { padding-bottom: 4px; margin-bottom: 4px; }
            .enrollment-summary .school { font-size: 11pt; }
            .enrollment-summary .office { font-size: 7pt; }
            .enrollment-summary .title { font-size: 12pt; margin-top: 4px; }
            .enrollment-summary .note { font-size: 7pt; }
            .enrollment-summary .meta { margin-top: 5px; font-size: 7pt; }
            .enrollment-summary .meta td { padding: 0; }
            .enrollment-summary .summary { gap: 4px; margin-bottom: 4px; }
            .enrollment-summary .stat { padding: 2px 5px; }
            .enrollment-summary .stat .l { font-size: 6.5pt; }
            .enrollment-summary .stat .v { font-size: 11pt; margin-top: 0; }
            .enrollment-summary .charts { gap: 4px; margin-bottom: 3px; }
            .enrollment-summary .chart { padding: 2px 3px; }
            .enrollment-summary .chart-title { font-size: 6.5pt; margin-bottom: 0; }
            .enrollment-summary h2.section { font-size: 8pt; margin: 4px 0 2px; padding-bottom: 1px; }
            .enrollment-summary .summary-panels { gap: 5px; margin-bottom: 4px; }
            .enrollment-summary .summary-panels h2.section { margin-top: 2px; }
            .enrollment-summary .summary-panels .data { font-size: 6.5pt; }
            .enrollment-summary .summary-panels .data th { padding: 1px 3px; font-size: 6pt; }
            .enrollment-summary .summary-panels .data td { padding: 1px 3px; }
            .enrollment-summary .table-scroll .data { font-size: 6.5pt; line-height: .9; }
            .enrollment-summary .table-scroll .data th { padding: 1px 3px; font-size: 5.5pt; }
            .enrollment-summary .table-scroll .data td { padding: 0 3px; }
            .enrollment-summary .sex-note { font-size: 6.5pt; margin: 1px 0 2px; }
            .enrollment-summary .foot { margin-top: 5px; padding-top: 3px; font-size: 6.5pt; }
            .enrollment-summary .sign { margin-top: 8px; padding-top: 2px; font-size: 7pt; }
            .enrollment-summary .sign span { font-size: 6pt; }
        }
    </style>
</head>
<body class="{{ $summaryReport ? 'enrollment-summary' : '' }}">
<div class="sheet">

    @if ($standalone)
        <div class="toolbar">
            <button type="button" onclick="window.print()">Print / Save as PDF</button>
        </div>
    @endif

    <div class="head">
        <div class="school">{{ $r['school'] }}</div>
        <div class="office">{{ $r['office_label'] ?? 'Office of the School Head' }}</div>

        <div class="title">{{ $r['title'] }}</div>
        <div class="note">{{ $r['note'] }}</div>

        <table class="meta">
            <tr>
                <td class="k">School Year</td>
                <td class="v">{{ $r['academic_year'] }}</td>
                <td class="k">Prepared by</td>
                <td class="v">{{ $r['prepared_by'] }}</td>
            </tr>
            <tr>
                <td class="k">Responsibility</td>
                <td class="v">{{ $r['scope_label'] }}</td>
                <td class="k">Counted live</td>
                <td class="v">{{ $r['counted_at'] ?? $r['prepared_at'] }}</td>
            </tr>
            <tr>
                <td class="k">Filters</td>
                <td class="v" colspan="3">{{ $r['filters'] }}</td>
            </tr>
        </table>
    </div>

    @if ($r['empty'])
        {{-- Never a table of headers over nothing. A hollow export reads as a
             broken feature; this says what is missing and who produces it. --}}
        <div class="empty">{{ $r['empty_message'] }}</div>
    @else
        <div class="summary">
            @foreach ($r['summary'] as $s)
                <div class="stat">
                    <div class="l">{{ $s['label'] }}</div>
                    <div class="v">{{ $s['value'] }}</div>
                </div>
            @endforeach
        </div>

        @if (! $summaryReport && ! empty($r['population_label']))
            <div class="left-note">{{ $r['population_label'] }}</div>
        @endif
        @if (! $summaryReport && ! empty($r['term_warning']))
            <div class="reconcile bad">{{ $r['term_warning'] }}</div>
        @endif
        @if (! $summaryReport && ! empty($r['reconciliation']))
            <div class="reconcile {{ ($r['reconciliation']['ok'] ?? true) ? '' : 'bad' }}">
                @if (! ($r['reconciliation']['ok'] ?? true))
                    Reconciliation warning: {{ implode(' ', $r['reconciliation']['errors'] ?? []) }}
                @else
                    {{ $r['reconciliation']['message'] ?? 'Reconciled' }} ✓
                @endif
            </div>
        @endif

        @if (($r['key'] ?? null) === \App\Support\EnrollmentReporter::SUMMARY)
            @php
                $chartEnrollment = $r['charts']['enrollment'] ?? [];
                $chartSex = $r['charts']['sex'] ?? [];
                $chartGrades = $r['charts']['grades'] ?? [];
                $enrollmentTotal = max(1, array_sum(array_column($chartEnrollment, 'count')));
                $sexMax = max(1, ...array_column($chartSex, 'count'));
                $gradeMax = max(1, ...array_column($chartGrades, 'count'));
            @endphp
            @if (! ($r['reconciliation']['ok'] ?? true))
                <div class="reconcile bad">Reconciliation warning: {{ implode(' ', $r['reconciliation']['errors'] ?? []) }}</div>
            @endif
            <div class="charts">
                <div class="chart">
                    <div class="chart-title">Officially vs temporarily enrolled</div>
                    <svg viewBox="0 0 260 40" width="100%" role="img" aria-label="Enrollment status counts">
                        @php $x = 0; @endphp
                        @foreach ($chartEnrollment as $item)
                            @php $width = 244 * $item['count'] / $enrollmentTotal; @endphp
                            <rect x="{{ $x }}" y="3" width="{{ $width }}" height="12" fill="{{ $loop->first ? '#0d4c8f' : '#f59e0b' }}"></rect>
                            @php $x += $width; @endphp
                        @endforeach
                        <text x="0" y="29" font-size="9" fill="#334155">Officially enrolled: {{ $chartEnrollment[0]['count'] ?? 0 }}</text>
                        <text x="136" y="29" font-size="9" fill="#334155">Temporarily enrolled: {{ $chartEnrollment[1]['count'] ?? 0 }}</text>
                    </svg>
                </div>
                <div class="chart">
                    <div class="chart-title">Enrollment by sex</div>
                    <svg viewBox="0 0 280 60" width="100%" role="img" aria-label="Enrollment by sex">
                        @foreach ($chartSex as $index => $item)
                            @php $width = 120 * $item['count'] / $sexMax; @endphp
                            <text x="0" y="{{ 14 + ($index * 19) }}" font-size="9" fill="#334155">{{ $item['label'] }}</text>
                            <rect x="112" y="{{ 5 + ($index * 19) }}" width="140" height="11" fill="#e2e8f0"></rect>
                            <rect x="112" y="{{ 5 + ($index * 19) }}" width="{{ $width }}" height="11" fill="{{ $index === 0 ? '#2563eb' : '#14b8a6' }}"></rect>
                            <text x="274" y="{{ 14 + ($index * 19) }}" font-size="9" text-anchor="end" fill="#334155">{{ $item['count'] }}</text>
                        @endforeach
                    </svg>
                </div>
                <div class="chart">
                    <div class="chart-title">Enrollment by grade</div>
                    @php $gradeChartRows = (int) ceil(count($chartGrades) / 3); @endphp
                    <svg viewBox="0 0 260 {{ max(28, $gradeChartRows * 14) }}" width="100%" role="img" aria-label="Enrollment by grade">
                        @foreach ($chartGrades as $index => $item)
                            @php
                                $column = $index % 3;
                                $chartRow = intdiv($index, 3);
                                $x = $column * 86;
                                $width = 36 * $item['count'] / $gradeMax;
                            @endphp
                            <text x="{{ $x }}" y="{{ 10 + ($chartRow * 14) }}" font-size="6" fill="#334155">{{ $item['label'] }}</text>
                            <rect x="{{ $x + 29 }}" y="{{ 3 + ($chartRow * 14) }}" width="{{ $width }}" height="6" fill="#0d4c8f"></rect>
                            <text x="{{ $x + 84 }}" y="{{ 10 + ($chartRow * 14) }}" font-size="6" text-anchor="end" fill="#334155">{{ $item['count'] }}</text>
                        @endforeach
                    </svg>
                </div>
            </div>

            @if (($r['sex_recorded'] ?? false))
                <div class="sex-note">Sex recorded for all learners.</div>
            @elseif (! empty($r['totals']['unrecorded']))
                <div class="sex-note">{{ $r['totals']['unrecorded'] }} learner(s) have no sex recorded.</div>
            @endif

            <div class="summary-panels section-block">
                @foreach (($r['summary_panels'] ?? []) as $panel)
                    <div>
                        <h2 class="section">{{ $panel['title'] }}</h2>
                        <table class="data">
                            <thead><tr><th>Category</th><th class="right">Count</th><th class="right">{{ $panel['share_label'] }}</th></tr></thead>
                            <tbody>
                                @foreach ($panel['rows'] as $panelRow)
                                    <tr class="{{ !empty($panelRow['total']) ? 'panel-total' : '' }}">
                                        <td>{{ $panelRow['label'] }}</td>
                                        <td class="right {{ $panelRow['count'] === 0 ? 'muted-zero' : '' }}">{{ $panelRow['count'] === 0 ? '—' : number_format($panelRow['count']) }}</td>
                                        <td class="right {{ $panelRow['count'] === 0 ? 'muted-zero' : '' }}">{{ $panelRow['percent'] === null || $panelRow['count'] === 0 ? '—' : number_format($panelRow['percent'], 1).'%' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if ($panel['key'] === 'enrollment_type' && ! empty($r['not_classified_note']))
                            <div class="sex-note">{{ $r['not_classified_note'] }}</div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="table-scroll">
            <table class="data">
                <thead><tr>@foreach ($r['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach ($r['summary_rows'] as $row)
                        @if ($row['kind'] === 'band_header')
                            <tr class="band-row"><td colspan="{{ count($r['columns']) }}">{{ $row['label'] }}</td></tr>
                        @else
                            @php
                                $cells = [
                                    $row['kind'] === 'strand' ? $row['grade_level'].' — '.$row['label'] : $row['label'],
                                    $row['official'], $row['temporary'], $row['enrolled'],
                                    $row['male'], $row['female'],
                                ];
                                if (! ($r['sex_recorded'] ?? true)) $cells[] = $row['unrecorded'];
                                $cells[] = $row['percent'] === null ? '—' : number_format($row['percent'], 1).'%';
                                $rowClass = match ($row['kind']) {
                                    'band_total' => 'subtotal-row',
                                    'grand_total' => 'grand-row',
                                    'strand' => 'strand-row',
                                    default => '',
                                };
                            @endphp
                            <tr class="{{ $rowClass }}">
                                @foreach ($cells as $index => $cell)
                                    <td class="{{ $index > 0 ? 'right' : '' }}{{ $index > 0 && $cell === 0 ? ' muted-zero' : '' }}">{{ $index > 0 && $cell === 0 ? '—' : $cell }}</td>
                                @endforeach
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
            </div>
        @else
        @if ($occupancyReport)
            @if (! empty($r['readiness']))
                <div class="reconcile {{ $r['readiness']['ready'] ? '' : 'bad' }}">
                    {{ $r['readiness']['ready'] ? 'Ready to finalize' : 'Blocked from finalizing' }}
                    @if (! $r['readiness']['ready'])
                        @php $blockers = $r['readiness']['blockers']; @endphp
                        — {{ implode('; ', collect($blockers['undersized'] ?? [])->map(fn ($item) => $item['name'].': needs '.$item['needed'].' more')->all()) }}
                        @if (($blockers['unassigned_count'] ?? 0) > 0) — {{ $blockers['unassigned_count'] }} learner(s) unassigned @endif
                        @if (($blockers['no_sections'] ?? false)) — No sections exist @endif
                    @endif
                </div>
            @endif
            <h2 class="section">Section occupancy</h2>
            <table class="data">
                <thead><tr>
                    <th>Grade</th><th>Strand</th><th>Section</th><th>Adviser</th>
                    <th class="right">Capacity</th><th class="right">Assigned</th><th class="right">Open seats</th>
                    <th>Occupancy</th><th class="right">Male</th><th class="right">Female</th><th>State</th><th>Readiness</th>
                </tr></thead>
                <tbody>
                    @foreach (($r['section_rows'] ?? []) as $section)
                        <tr>
                            <td>{{ $section['grade'] }}</td><td>{{ $section['strand'] ?: '—' }}</td><td>{{ $section['section'] }}</td><td>{{ $section['adviser'] }}</td>
                            @foreach (['capacity', 'assigned', 'open_seats'] as $field)
                                <td class="right {{ $section[$field] === 0 ? 'muted-zero' : '' }}">{{ $section[$field] === 0 ? '—' : number_format($section[$field]) }}</td>
                            @endforeach
                            <td>
                                <span class="occupancy-bar" role="img" aria-label="{{ number_format($section['occupancy'], 1) }} percent occupied"><i style="width:{{ min(100, max(0, $section['occupancy'])) }}%"></i></span>
                                {{ number_format($section['occupancy'], 1) }}%
                            </td>
                            <td class="right {{ $section['male'] === 0 ? 'muted-zero' : '' }}">{{ $section['male'] === 0 ? '—' : number_format($section['male']) }}</td>
                            <td class="right {{ $section['female'] === 0 ? 'muted-zero' : '' }}">{{ $section['female'] === 0 ? '—' : number_format($section['female']) }}</td>
                            <td><span class="state-badge {{ $section['state'] === 'Draft' ? 'draft' : 'finalized' }}">{{ $section['state'] }}</span></td><td>{{ implode(' · ', $section['flags']) }}</td>
                        </tr>
                        @php
                            $nextSection = $r['section_rows'][$loop->index + 1] ?? null;
                            $endOfStrand = ! $nextSection || $nextSection['grade'] !== $section['grade'] || $nextSection['strand'] !== $section['strand'];
                            $endOfGrade = ! $nextSection || $nextSection['grade'] !== $section['grade'];
                            $subtotal = collect($r['rollups'] ?? [])->first(fn ($item) => $item['grade'] === $section['grade'] && $item['strand'] === $section['strand']);
                            $gradeTotal = collect($r['grade_rollups'] ?? [])->firstWhere('grade', $section['grade']);
                        @endphp
                        @if ($endOfStrand && $subtotal)
                            <tr class="subtotal-row">
                                <td colspan="4">{{ $subtotal['section'] }}</td>
                                @foreach (['capacity', 'assigned', 'open_seats', 'male', 'female'] as $field)
                                    <td class="right {{ $subtotal[$field] === 0 ? 'muted-zero' : '' }}">{{ $subtotal[$field] === 0 ? '—' : number_format($subtotal[$field]) }}</td>
                                    @if ($field === 'open_seats') <td>—</td> @endif
                                @endforeach
                                <td colspan="2"></td>
                            </tr>
                        @endif
                        @if ($endOfGrade && $gradeTotal)
                            <tr class="grand-row">
                                <td colspan="4">{{ $gradeTotal['section'] }}</td>
                                @foreach (['capacity', 'assigned', 'open_seats', 'male', 'female'] as $field)
                                    <td class="right {{ $gradeTotal[$field] === 0 ? 'muted-zero' : '' }}">{{ $gradeTotal[$field] === 0 ? '—' : number_format($gradeTotal[$field]) }}</td>
                                    @if ($field === 'open_seats') <td>—</td> @endif
                                @endforeach
                                <td colspan="2"></td>
                            </tr>
                        @endif
                    @endforeach
                    <tr class="grand-row">
                        <td colspan="4">Total</td>
                        @foreach (['capacity', 'assigned', 'open_seats'] as $field)
                            <td class="right {{ ($r['totals'][$field] ?? 0) === 0 ? 'muted-zero' : '' }}">{{ ($r['totals'][$field] ?? 0) === 0 ? '—' : number_format($r['totals'][$field]) }}</td>
                        @endforeach
                        <td>—</td>
                        @foreach (['male', 'female'] as $field)
                            <td class="right {{ ($r['totals'][$field] ?? 0) === 0 ? 'muted-zero' : '' }}">{{ ($r['totals'][$field] ?? 0) === 0 ? '—' : number_format($r['totals'][$field]) }}</td>
                        @endforeach
                        <td colspan="2"></td>
                    </tr>
                </tbody>
            </table>
            <h2 class="section">Placement reconciliation</h2>
            <div class="left-note">
                Unassigned: {{ $r['totals']['unassigned'] }} · In draft sections: {{ $r['totals']['in_draft'] }} ·
                In finalized sections: {{ $r['totals']['in_finalized'] }} · Total enrolled: {{ $r['totals']['enrolled'] }}
            </div>
            @if (! empty($r['unassigned_learners']))
                <h2 class="section">Unassigned learners and placement reason</h2>
                <table class="data">
                    <thead><tr><th>Learner</th><th>Student No.</th><th>Grade</th><th>Strand</th><th>Why no placement is available</th></tr></thead>
                    <tbody>@foreach ($r['unassigned_learners'] as $learner)
                        <tr><td>{{ $learner['name'] }}</td><td>{{ $learner['student_no'] }}</td><td>{{ $learner['grade'] }}</td><td>{{ $learner['strand'] ?: '—' }}</td><td>{{ $learner['reason'] }}</td></tr>
                    @endforeach</tbody>
                </table>
            @endif
        @elseif ($clearanceReport)
            <h2 class="section">By office — preceding sign-offs</h2>
            <table class="data">
                <thead><tr><th>Office</th><th class="right">Cleared</th><th class="right">On hold</th><th class="right">Pending</th><th class="right">Total learners</th></tr></thead>
                <tbody>
                    @foreach (($r['by_office']['preceding'] ?? []) as $office)
                        <tr><td>{{ $office['label'] }}</td>
                            @foreach (['cleared', 'on_hold', 'pending'] as $field)<td class="right {{ $office[$field] === 0 ? 'muted-zero' : '' }}">{{ $office[$field] === 0 ? '—' : number_format($office[$field]) }}</td>@endforeach
                            <td class="right">{{ number_format($r['totals']['learners']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <h2 class="section">Final signatory — School Head</h2>
            @php $headOffice = $r['by_office']['final']; @endphp
            <table class="data">
                <thead><tr><th>Final signatory</th><th class="right">Cleared</th><th class="right">On hold</th><th class="right">Pending</th><th class="right">Total learners</th></tr></thead>
                <tbody><tr><td>{{ $headOffice['label'] }}</td>
                    @foreach (['cleared', 'on_hold', 'pending'] as $field)<td class="right {{ $headOffice[$field] === 0 ? 'muted-zero' : '' }}">{{ $headOffice[$field] === 0 ? '—' : number_format($headOffice[$field]) }}</td>@endforeach
                    <td class="right">{{ number_format($r['totals']['learners']) }}</td>
                </tr></tbody>
            </table>
            <h2 class="section">Learner clearance by section</h2>
            <table class="data">
                <thead><tr><th>Learner</th><th>Student No.</th><th>Grade / Section</th><th>Cycle</th><th>Clearance state</th><th>Outstanding at</th></tr></thead>
                <tbody>
                    @foreach (($r['section_groups'] ?? []) as $group)
                        @foreach ($group['learners'] as $learner)
                            <tr><td>{{ $learner['name'] }}</td><td>{{ $learner['student_no'] }}</td><td>{{ $learner['level'] }}</td><td>{{ $learner['cycle'] }}</td><td>{{ $learner['status'] }}</td><td>{{ $learner['outstanding'] }}</td></tr>
                        @endforeach
                        <tr class="subtotal-row"><td colspan="2">{{ $group['grade'] }} · {{ $group['section'] }} subtotal</td><td colspan="2">{{ $group['count'] }} learners</td><td colspan="2">
                            On hold {{ $group['on_hold'] }} · Ready {{ $group['ready'] }} · Awaiting {{ $group['awaiting'] }} · Cleared {{ $group['cleared'] }}
                        </td></tr>
                    @endforeach
                </tbody>
            </table>
        @elseif ($academicReport)
            <h2 class="section">Completion by section</h2>
            <table class="data">
                <thead><tr>@foreach (($r['rollup_columns'] ?? []) as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
                <tbody>@foreach (($r['section_rollup'] ?? []) as $rollup)
                    @php
                        $values = [
                            $rollup['grade'].' — '.$rollup['section'], $rollup['adviser'], $rollup['learners'],
                            $rollup['records_started'], $rollup['for_review'], $rollup['accepted'], $rollup['published'],
                            $rollup['adviser_signoff'], $rollup['promoted'], $rollup['conditionally_promoted'], $rollup['retained'], $rollup['completer'],
                        ];
                    @endphp
                    <tr>@foreach ($values as $index => $value)<td class="{{ in_array($index, [2,3,4,5,6,8,9,10,11], true) ? 'right' : '' }}{{ in_array($index, [2,3,4,5,6,8,9,10,11], true) && (int) $value === 0 ? ' muted-zero' : '' }}">{{ in_array($index, [2,3,4,5,6,8,9,10,11], true) && (int) $value === 0 ? '—' : $value }}</td>@endforeach</tr>
                @endforeach</tbody>
            </table>
            <h2 class="section">Learners not yet complete</h2>
            <table class="data">
                <thead><tr>@foreach ($r['columns'] as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
                <tbody>@foreach ($r['rows'] as $row)
                    <tr>@foreach ($row as $index => $cell)<td class="{{ in_array($index, [5], true) ? 'right' : '' }}">{{ $cell ?: '—' }}</td>@endforeach</tr>
                @endforeach</tbody>
            </table>
        @else
        <table class="data">
            <thead>
                <tr>
                    @foreach ($r['columns'] as $c)
                        <th>{{ $c }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($r['rows'] as $row)
                    <tr>
                        @foreach ($row as $index => $cell)
                            @php
                                $numericColumn = preg_match('/(?:count|capacity|assigned|seats|age|applications|online|walk-in|male|female|total)/i', $r['columns'][$index] ?? '') === 1;
                            @endphp
                            <td class="{{ $numericColumn ? 'right' : '' }}{{ $numericColumn && is_numeric($cell) && (float) $cell === 0.0 ? ' muted-zero' : '' }}">{{ $cell === null || $cell === '' || ($numericColumn && is_numeric($cell) && (float) $cell === 0.0) ? '—' : $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        @endif
        @endif

        @if (! empty($r['breakdown']) && ! empty($r['breakdown']['rows']))
            <h2 class="section">{{ $r['breakdown']['title'] }}</h2>
            <table class="data">
                <thead>
                    <tr>
                        @foreach ($r['breakdown']['columns'] as $c)
                            <th>{{ $c }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($r['breakdown']['rows'] as $row)
                        <tr>
                            @foreach ($row as $index => $cell)
                                <td class="{{ $index > 0 ? 'right' : '' }}{{ $index > 0 && is_numeric($cell) && (float) $cell === 0.0 ? ' muted-zero' : '' }}">{{ $cell === null || $cell === '' || ($index > 0 && is_numeric($cell) && (float) $cell === 0.0) ? '—' : $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @foreach (($r['panels'] ?? []) as $panel)
            @if ($summaryReport && in_array($panel['title'], ['Left this year', 'Enrollment type'], true))
                @continue
            @endif
            <h2 class="section">{{ $panel['title'] }}</h2>
            <table class="data">
                <thead>
                    <tr>
                        @foreach ($panel['columns'] as $c)
                            <th>{{ $c }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($panel['rows'] as $row)
                        <tr>
                            @foreach ($row as $index => $cell)
                                <td class="{{ $index > 0 ? 'right' : '' }}{{ $index > 0 && is_numeric($cell) && (float) $cell === 0.0 ? ' muted-zero' : '' }}">{{ $cell === null || $cell === '' || ($index > 0 && is_numeric($cell) && (float) $cell === 0.0) ? '—' : $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endforeach

        @if (! empty($r['note_line']))
            <div class="note">{{ $r['note_line'] }}</div>
        @endif

        <div style="display:flex;gap:24mm;flex-wrap:wrap">
            <div class="sign">
                {{ $r['prepared_by'] ?? '' }}
                <span>Prepared by</span>
            </div>
            <div class="sign">
                {{ $r['principal_name'] ?? '' }}
                <span>Noted by · School Head</span>
            </div>
        </div>
    @endif

    <div class="foot">
        Generated by SISAM — {{ $r['school'] }} student information and academic management system.
        This report reflects records counted live at {{ $r['counted_at'] ?? $r['prepared_at'] }}; figures may change when records are updated.
        @if (($r['reconciliation']['ok'] ?? true))
            <div class="reconcile">{{ $r['reconciliation']['message'] ?? '' }} ✓</div>
        @endif
    </div>
</div>
</body>
</html>
