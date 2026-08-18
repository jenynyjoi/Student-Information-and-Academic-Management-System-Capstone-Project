{{--
 | A School Head report, as one template for all four.
 |
 | Deliberately standalone — no <x-layout>, no Vite, no Tailwind. The site
 | stylesheet's reset and dark-mode variables fight a millimetre-sized print
 | layout, exactly as they do on the admission E-Application sheet, so this
 | carries its own CSS and nothing else. Everything is inline and self-contained
 | because headless Chromium loads it from a temp file with no access to the
 | app's asset host.
 |
 | A4 portrait, except the two wide reports which print landscape — the
 | exception/approval and academic-completion tables carry seven and nine
 | columns and would otherwise wrap into unreadability.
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
        <div class="office">Office of the School Head</div>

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
                <td class="k">Generated</td>
                <td class="v">{{ $r['prepared_at'] }}</td>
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
                        @foreach ($row as $cell)
                            <td>{{ $cell === null || $cell === '' ? '—' : $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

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
                            @foreach ($row as $cell)
                                <td>{{ $cell === null || $cell === '' ? '—' : $cell }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="sign">
            {{ $r['prepared_by'] }}
            <span>School Head</span>
        </div>
    @endif

    <div class="foot">
        Generated by SISAM — {{ $r['school'] }} student information and academic management system.
        This report reflects clearance and academic records as at {{ $r['prepared_at'] }} and is
        superseded by any later sign-off.
    </div>
</div>
</body>
</html>
