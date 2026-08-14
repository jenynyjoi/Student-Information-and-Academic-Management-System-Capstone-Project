{{--
    Printable class roster.

    Standalone on purpose, like the E-Application sheet: no <x-layout>, no Vite,
    no Tailwind. The site stylesheet's reset and dark mode fight a print layout,
    and this file is loaded by headless Chromium from a temp directory where an
    asset() URL points outside its file:// context.

    Learners are listed males-then-females alphabetically — the DepEd sequence,
    and the same order the on-screen roster and the SF1 export use, so a
    learner's number means the same thing on all three.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Class Roster — {{ $roster['name'] }}</title>
<style>
    @page { size: A4 portrait; margin: 12mm 10mm; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: "Segoe UI", Arial, Helvetica, sans-serif; color: #0f172a; font-size: 10pt; }
    .head { border-bottom: 2px solid #0a3a6e; padding-bottom: 6mm; margin-bottom: 5mm; }
    .school { font-size: 13pt; font-weight: 700; color: #0a3a6e; letter-spacing: .02em; }
    .sub { font-size: 9pt; color: #475569; margin-top: 1mm; }
    .title { font-size: 15pt; font-weight: 700; margin-top: 4mm; }
    .meta { display: flex; flex-wrap: wrap; gap: 6mm; margin-top: 2.5mm; font-size: 9pt; color: #334155; }
    .meta b { color: #0f172a; }
    .badge { display: inline-block; padding: 1mm 2.5mm; border-radius: 3mm; font-size: 8pt; font-weight: 700; }
    .draft { background: #fef3c7; color: #a16207; }
    .final { background: #dcfce7; color: #15803d; }
    .notice { margin: 4mm 0; padding: 3mm 4mm; border-left: 3px solid #d97706; background: #fffbeb; font-size: 8.5pt; color: #92400e; }
    table { width: 100%; border-collapse: collapse; margin-top: 3mm; }
    th, td { border: 0.4pt solid #94a3b8; padding: 1.6mm 2mm; text-align: left; font-size: 8.5pt; }
    th { background: #f1f5f9; font-size: 7.5pt; text-transform: uppercase; letter-spacing: .04em; color: #475569; }
    .group td { background: #eff6ff; font-weight: 700; font-size: 8pt; text-transform: uppercase; letter-spacing: .05em; color: #1d4ed8; }
    .group.f td { background: #fdf2f8; color: #be185d; }
    .n { width: 8mm; text-align: center; color: #64748b; }
    .name { text-transform: uppercase; font-weight: 600; }
    .sign { margin-top: 12mm; display: flex; gap: 20mm; }
    .sign div { flex: 1; font-size: 8.5pt; color: #475569; }
    .line { border-top: 0.6pt solid #0f172a; margin-bottom: 1.5mm; padding-top: 8mm; }
</style>
</head>
<body>
    <div class="head">
        <div class="school">{{ $school }}</div>
        <div class="sub">Office of the Registrar &middot; School Year {{ $academicYear }}</div>
        <div class="title">
            Class Roster — {{ $roster['name'] }}
            <span class="badge {{ $roster['finalized'] ? 'final' : 'draft' }}">{{ strtoupper($roster['status_label']) }}</span>
        </div>
        <div class="meta">
            <span>Adviser: <b>{{ $roster['adviser'] }}</b></span>
            <span>Program: <b>{{ $roster['program'] }}</b></span>
            <span>Enrolled: <b>{{ $roster['counts']['enrolled'] }} / {{ $roster['capacity'] }}</b></span>
            <span>Male: <b>{{ $roster['counts']['male'] }}</b></span>
            <span>Female: <b>{{ $roster['counts']['female'] }}</b></span>
        </div>
    </div>

    @unless ($roster['finalized'])
        <div class="notice">
            <b>Draft sectioning.</b> This roster is not yet finalized. Student placements may still change, and this
            section is not yet visible to teachers or the Student / Parent portals. Do not circulate as an official class list.
        </div>
    @endunless

    <table>
        <thead>
            <tr>
                <th class="n">#</th>
                <th>Learner</th>
                <th>Student No.</th>
                <th>LRN</th>
                <th>Sex</th>
                <th>Enrollment status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ([['Male', $roster['male'], ''], ['Female', $roster['female'], 'f']] as [$label, $rows, $class])
                <tr class="group {{ $class }}">
                    <td colspan="6">{{ $label }} — {{ count($rows) }}</td>
                </tr>
                @forelse ($rows as $r)
                    <tr>
                        <td class="n">{{ $r['no'] }}</td>
                        <td class="name">{{ $r['name'] }}</td>
                        <td>{{ $r['student_no'] }}</td>
                        <td>{{ $r['lrn'] ?: '—' }}</td>
                        <td>{{ $r['sex'] }}</td>
                        <td>{{ $r['enrollment_status'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="color:#94a3b8">No learners.</td></tr>
                @endforelse
            @endforeach
        </tbody>
    </table>

    <div class="sign">
        <div><div class="line"></div>Class Adviser &middot; {{ $roster['adviser'] }}</div>
        <div><div class="line"></div>Registrar</div>
        <div><div class="line"></div>School Head</div>
    </div>
</body>
</html>
