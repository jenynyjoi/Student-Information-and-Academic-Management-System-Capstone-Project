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
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $r['title'] }} — {{ $r['school'] }}</title>
    <style>
        @page { size: A4 {{ $wide ? 'landscape' : 'portrait' }}; margin: 14mm 12mm; }

        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }

        body {
            font-family: "Segoe UI", "Helvetica Neue", Arial, sans-serif;
            font-size: 9.5pt;
            line-height: 1.45;
            color: #1e293b;
            background: #fff;
        }

        .sheet { width: 100%; }

        /* ---- masthead ---- */
        .head {
            border-bottom: 2px solid #0d4c8f;
            padding-bottom: 8px;
            margin-bottom: 14px;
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
            margin: 0 0 14px;
            flex-wrap: wrap;
        }
        .stat {
            flex: 1 1 0;
            min-width: 32mm;
            border: 1px solid #e2e8f0;
            border-left: 3px solid #0d4c8f;
            border-radius: 3px;
            padding: 6px 8px;
        }
        .stat .l { font-size: 7.5pt; color: #64748b; text-transform: uppercase; letter-spacing: .4px; }
        .stat .v { font-size: 13pt; font-weight: 700; color: #0f172a; margin-top: 1px; }

        /* ---- tables ---- */
        h2.section {
            font-size: 10pt;
            font-weight: 700;
            color: #0d4c8f;
            margin: 16px 0 6px;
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
        .band-row td { background: #eaf2fb !important; color: #0d4c8f; font-weight: 700; }
        .subtotal-row td { background: #f1f5f9 !important; font-weight: 700; border-top: 1.5px solid #94a3b8 !important; }
        .strand-row td:first-child { padding-left: 18px !important; color: #475569; }
        .grand-row td { background: #dbeafe !important; font-weight: 700; border-top: 2px solid #0d4c8f !important; }
        .charts { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin: 0 0 12px; }
        .chart { border: 1px solid #e2e8f0; border-radius: 4px; padding: 6px; min-width: 0; }
        .chart-title { font-size: 7.5pt; font-weight: 700; color: #334155; margin-bottom: 4px; }
        .reconcile { margin-top: 10px; padding: 6px 8px; border-radius: 3px; font-weight: 700; color: #166534; background: #f0fdf4; }
        .reconcile.bad { color: #b91c1c; background: #fef2f2; }
        .sex-note { margin: 0 0 4px; color: #64748b; font-size: 7.5pt; }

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
        @media print { .toolbar { display: none; } }
    </style>
</head>
<body>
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

        @if (($r['key'] ?? null) === \App\Support\EnrollmentReporter::SUMMARY)
            @php
                $chartEnrollment = $r['charts']['enrollment'] ?? [];
                $chartSex = $r['charts']['sex'] ?? [];
                $chartGrades = $r['charts']['grades'] ?? [];
                $enrollmentTotal = max(1, array_sum(array_column($chartEnrollment, 'count')));
                $sexMax = max(1, ...array_column($chartSex, 'count'));
                $gradeMax = max(1, ...array_column($chartGrades, 'count'));
            @endphp
            <div class="charts">
                <div class="chart">
                    <div class="chart-title">Officially vs temporarily enrolled</div>
                    <svg viewBox="0 0 240 34" width="100%" role="img" aria-label="Enrollment status counts">
                        @php $x = 0; @endphp
                        @foreach ($chartEnrollment as $item)
                            @php $width = 220 * $item['count'] / $enrollmentTotal; @endphp
                            <rect x="{{ $x }}" y="3" width="{{ $width }}" height="16" fill="{{ $loop->first ? '#0d4c8f' : '#f59e0b' }}"></rect>
                            @php $x += $width; @endphp
                        @endforeach
                        <text x="0" y="31" font-size="9" fill="#334155">{{ $chartEnrollment[0]['label'] ?? 'Officially enrolled' }}: {{ $chartEnrollment[0]['count'] ?? 0 }}</text>
                        <text x="125" y="31" font-size="9" fill="#334155">{{ $chartEnrollment[1]['label'] ?? 'Temporarily enrolled' }}: {{ $chartEnrollment[1]['count'] ?? 0 }}</text>
                    </svg>
                </div>
                <div class="chart">
                    <div class="chart-title">Enrollment by sex</div>
                    <svg viewBox="0 0 240 44" width="100%" role="img" aria-label="Enrollment by sex">
                        @foreach ($chartSex as $index => $item)
                            @php $width = 155 * $item['count'] / $sexMax; @endphp
                            <text x="0" y="{{ 14 + ($index * 19) }}" font-size="9" fill="#334155">{{ $item['label'] }}</text>
                            <rect x="76" y="{{ 5 + ($index * 19) }}" width="{{ $width }}" height="11" fill="{{ $index === 0 ? '#2563eb' : '#14b8a6' }}"></rect>
                            <text x="{{ 82 + $width }}" y="{{ 14 + ($index * 19) }}" font-size="9" fill="#334155">{{ $item['count'] }}</text>
                        @endforeach
                    </svg>
                </div>
                <div class="chart">
                    <div class="chart-title">Enrollment by grade</div>
                    <svg viewBox="0 0 240 {{ max(40, count($chartGrades) * 15) }}" width="100%" role="img" aria-label="Enrollment by grade">
                        @foreach ($chartGrades as $index => $item)
                            @php $width = 140 * $item['count'] / $gradeMax; @endphp
                            <text x="0" y="{{ 12 + ($index * 15) }}" font-size="8" fill="#334155">{{ $item['label'] }}</text>
                            <rect x="53" y="{{ 3 + ($index * 15) }}" width="{{ $width }}" height="10" fill="#0d4c8f"></rect>
                            <text x="{{ 58 + $width }}" y="{{ 12 + ($index * 15) }}" font-size="8" fill="#334155">{{ $item['count'] }}</text>
                        @endforeach
                    </svg>
                </div>
            </div>

            @if (! ($r['reconciliation']['ok'] ?? true))
                <div class="reconcile bad">Reconciliation warning: {{ implode(' ', $r['reconciliation']['errors'] ?? []) }}</div>
            @else
                <div class="reconcile">{{ $r['reconciliation']['message'] ?? '' }} ✓</div>
            @endif

            @if (($r['sex_recorded'] ?? false))
                <div class="sex-note">Sex recorded for all learners.</div>
            @endif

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
                                $cells[] = number_format($row['percent'], 1).'%';
                                $rowClass = match ($row['kind']) {
                                    'band_total' => 'subtotal-row',
                                    'grand_total' => 'grand-row',
                                    'strand' => 'strand-row',
                                    default => '',
                                };
                            @endphp
                            <tr class="{{ $rowClass }}">
                                @foreach ($cells as $index => $cell)
                                    <td class="{{ $index > 0 ? 'right' : '' }}">{{ $index > 0 && $cell === 0 ? '—' : $cell }}</td>
                                @endforeach
                            </tr>
                        @endif
                    @endforeach
                </tbody>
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
                            <td class="{{ $numericColumn ? 'right' : '' }}">{{ $cell === null || $cell === '' || ($numericColumn && is_numeric($cell) && (float) $cell === 0.0) ? '—' : $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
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
                                <td class="{{ $index > 0 ? 'right' : '' }}">{{ $cell === null || $cell === '' || ($index > 0 && is_numeric($cell) && (float) $cell === 0.0) ? '—' : $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @foreach (($r['panels'] ?? []) as $panel)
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
                                <td class="{{ $index > 0 ? 'right' : '' }}">{{ $cell === null || $cell === '' || ($index > 0 && is_numeric($cell) && (float) $cell === 0.0) ? '—' : $cell }}</td>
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
                {{ filled($r['registrar_name'] ?? null) ? $r['registrar_name'] : 'REGISTRAR NAME' }}
                <span>Registrar</span>
            </div>
            <div class="sign">
                {{ filled($r['principal_name'] ?? null) ? $r['principal_name'] : 'PRINCIPAL NAME' }}
                <span>School Head</span>
            </div>
        </div>
    @endif

    <div class="foot">
        Generated by SISAM — {{ $r['school'] }} student information and academic management system.
        This report reflects records counted live at {{ $r['counted_at'] ?? $r['prepared_at'] }}; figures may change when records are updated.
        @if (($r['key'] ?? null) === \App\Support\EnrollmentReporter::SUMMARY)
            <div class="{{ ($r['reconciliation']['ok'] ?? true) ? '' : 'reconcile bad' }}">
                {{ ($r['reconciliation']['ok'] ?? true)
                    ? ($r['reconciliation']['message'] ?? '').' ✓'
                    : 'Reconciliation warning: '.implode(' ', $r['reconciliation']['errors'] ?? []) }}
            </div>
        @endif
    </div>
</div>
</body>
</html>
