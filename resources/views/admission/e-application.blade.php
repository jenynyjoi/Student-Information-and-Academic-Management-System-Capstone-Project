{{--
    MMSC's official Application Form, filled from the applicant's submission.

    Deliberately standalone — no <x-layout>, no Vite/Tailwind. The sheet is
    sized in mm against A4 landscape so what the browser prints matches the
    paper form; pulling in the site's stylesheet would drag along dark mode and
    a screen-oriented reset that fight the print layout.

    Boxes MMSC fills in by hand (mode of payment, ESC ID, signature) are drawn
    empty on purpose, as are any fields the applicant left blank.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Application Form — {{ $fields['application_no'] ?: 'MMSC' }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 8mm;
        }

        :root {
            --blue: #1857A8;
            --ink: #16305E;
            --line: #16305E;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: Arial, Helvetica, sans-serif;
            color: var(--ink);
            background: #d8dde3;
            padding: 10mm 0;
        }

        /* Keep the blue banners solid rather than letting the browser drop
           background colours, which print dialogs do by default. */
        .sheet {
            width: 281mm;
            min-height: 194mm;
            margin: 0 auto;
            padding: 4mm;
            background: #fff;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ---------- letterhead ---------- */

        .head { display: flex; align-items: flex-start; gap: 4mm; }

        .stub {
            flex: 0 0 46mm;
            border: 1.5pt solid var(--line);
        }

        /* Direct children only — a descendant selector here would also hit the
           nested label/value divs and rule a line through every cell. */
        .stub > div { padding: 1.6mm 2mm; min-height: 12mm; }
        .stub > div + div { border-top: 1.5pt solid var(--line); }

        .stub .banner {
            background: var(--blue);
            color: #fff;
            min-height: 0;
            padding: 1.8mm 2mm;
            text-align: center;
        }

        .masthead { flex: 1; text-align: center; padding-top: 1mm; }
        .masthead-top { display: flex; align-items: center; justify-content: center; gap: 4mm; }
        .masthead-top img { width: 26mm; height: 26mm; object-fit: contain; }

        .school-name {
            font-family: Georgia, 'Times New Roman', serif;
            font-size: 17pt;
            font-weight: 700;
            letter-spacing: .2pt;
            line-height: 1.1;
            /* Must stay on one line as on the printed letterhead. */
            white-space: nowrap;
        }

        .tagline {
            font-family: 'Segoe Script', 'Brush Script MT', cursive;
            font-size: 11.5pt;
            margin-top: .5mm;
        }

        .branches {
            display: flex;
            justify-content: center;
            gap: 12mm;
            margin-top: 1.6mm;
            font-size: 7.5pt;
            font-weight: 700;
            text-align: left;
        }

        .branches p { line-height: 1.5; }

        .form-title {
            font-size: 17pt;
            font-weight: 700;
            letter-spacing: 3.5pt;
            margin-top: 1.5mm;
        }

        .school-year { font-size: 10pt; font-weight: 700; margin-top: .5mm; }
        .school-year u { text-decoration: none; border-bottom: 1pt solid var(--ink); padding: 0 2mm; }

        .payment { flex: 0 0 44mm; border: 1.5pt solid var(--line); align-self: center; }
        .payment > div { padding: 1.6mm 2mm; min-height: 13mm; }
        .payment > div + div { border-top: 1.5pt solid var(--line); }

        /* ---------- the form grid ---------- */

        .form { border: 1.5pt solid var(--line); margin-top: 3mm; }
        .row { display: flex; border-bottom: 1.5pt solid var(--line); }
        .row:last-child { border-bottom: 0; }
        .cell { padding: 1.6mm 2mm; min-height: 12mm; border-right: 1.5pt solid var(--line); }
        .cell:last-child { border-right: 0; }

        .lbl { font-size: 7pt; font-weight: 700; letter-spacing: .2pt; }

        /* The applicant's own answers — the only non-uppercase text on the sheet. */
        .val {
            font-size: 9.5pt;
            font-weight: 700;
            color: #000;
            margin-top: 1.2mm;
            min-height: 4mm;
            word-break: break-word;
            text-transform: uppercase;
        }

        /* Second line inside a value box — the SHS track & strand. */
        .val-sub { font-size: 8pt; font-weight: 700; margin-top: .6mm; text-transform: uppercase; }

        .tag {
            display: inline-block;
            background: var(--blue);
            color: #fff;
            font-size: 7pt;
            font-weight: 700;
            padding: 1.2mm 3mm;
            margin: -1.6mm 0 1.2mm -2mm;
        }

        /* NAME row: labels sit inline against ruled lines. */
        .name-row { display: flex; align-items: flex-end; gap: 3mm; margin-top: 1.5mm; }
        .name-part { display: flex; align-items: flex-end; gap: 2mm; }
        .name-part .lbl { padding-bottom: .8mm; }
        .rule {
            border-bottom: 1pt solid var(--ink);
            min-width: 30mm;
            padding: 0 2mm .8mm;
            font-size: 9.5pt;
            font-weight: 700;
            color: #000;
            min-height: 5mm;
            text-transform: uppercase;
        }

        .siblings { display: flex; flex-wrap: wrap; gap: 1.5mm 8mm; margin-top: 2mm; }
        .sibling { display: flex; align-items: flex-end; gap: 2mm; width: 42%; }
        .sibling span { font-size: 8pt; font-weight: 700; }

        /* ---------- screen-only toolbar ---------- */

        .bar {
            width: 281mm;
            margin: 0 auto 4mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 4mm;
            font-size: 10pt;
        }

        .bar button, .bar a {
            font: inherit;
            font-weight: 700;
            padding: 2.5mm 6mm;
            border-radius: 2mm;
            border: 1.5pt solid var(--blue);
            background: var(--blue);
            color: #fff;
            cursor: pointer;
            text-decoration: none;
        }

        .bar a { background: #fff; color: var(--blue); }

        @media print {
            body { background: #fff; padding: 0; }
            .bar { display: none; }
            .sheet { width: auto; min-height: 0; padding: 0; }
        }
    </style>
</head>
<body>

{{-- The applicant's own toolbar. Suppressed when the Registrar loads this
     sheet inside the Admission Review modal: that modal carries its own
     Print / Download controls, and "Back to application" would drop the
     Registrar into the applicant-side flow inside the frame. --}}
@unless ($embedded ?? false)
    <div class="bar">
        <span>Choose <strong>“Save as PDF”</strong> as the destination to keep a copy.</span>
        <span>
            <a href="{{ route('apply.now') }}">← Back to application</a>
            <button type="button" onclick="window.print()">Print / Save as PDF</button>
        </span>
    </div>
@endunless

<div class="sheet">

    <div class="head">
        <div class="stub">
            <div class="banner lbl">REGISTRAR'S COPY</div>
            <div>
                <div class="lbl">APPLICATION NO.</div>
                <div class="val">{{ $fields['application_no'] }}</div>
            </div>
            <div>
                <div class="lbl">GR/YR LEVEL APPLIED</div>
                <div class="val">
                    {{ $fields['grade_level'] }}
                    @if ($fields['grade_level_detail'])
                        <div class="val-sub">{{ $fields['grade_level_detail'] }}</div>
                    @endif
                </div>
            </div>
            <div>
                <div class="lbl">LRN</div>
                <div class="val">{{ $fields['lrn'] }}</div>
            </div>
        </div>

        <div class="masthead">
            <div class="masthead-top">
                {{-- $logo is a base64 data URI when rendering to PDF, since
                     Chromium loads the sheet from a temp file. --}}
                <img src="{{ $logo ?? asset('images/messiah-logo.png') }}" alt="">
                <div>
                    <div class="school-name">MY MESSIAH SCHOOL OF CAVITE, INC.</div>
                    <div class="tagline">" A Christ-Centered School "</div>
                    <div class="branches">
                        <p>
                            MAIN: Poblacion 1, GMA, Cavite<br>
                            ANNEX: Severino Delas Alas, GMA, Cavite
                        </p>
                        <p>
                            Tel. No.: 046-542-1169<br>
                            CP No.: 0923-0859-513
                        </p>
                    </div>
                </div>
            </div>
            <div class="form-title">APPLICATION FORM</div>
            <div class="school-year">
                SCHOOL YEAR 20 <u>{{ $fields['school_year'][0] }}</u> - 20 <u>{{ $fields['school_year'][1] }}</u>
            </div>
        </div>

        <div class="payment">
            <div>
                <div class="lbl">MODE OF PAYMENT</div>
                <div class="val">{{ $fields['mode_of_payment'] }}</div>
            </div>
            <div>
                <div class="lbl">ESC ID NO.</div>
                <div class="val">{{ $fields['esc_id_no'] }}</div>
            </div>
        </div>
    </div>

    <div class="form">

        <div class="row">
            <div class="cell" style="flex:1">
                <div class="lbl">NAME</div>
                <div class="name-row">
                    <div class="name-part" style="flex:1.4">
                        <span class="lbl">LAST</span>
                        <span class="rule" style="flex:1">{{ $fields['last_name'] }}</span>
                    </div>
                    <div class="name-part" style="flex:1.4">
                        <span class="lbl">FIRST</span>
                        <span class="rule" style="flex:1">{{ $fields['first_name'] }}</span>
                    </div>
                    <div class="name-part" style="flex:1.4">
                        <span class="lbl">MIDDLE</span>
                        <span class="rule" style="flex:1">{{ $fields['middle_name'] }}</span>
                    </div>
                    <div class="name-part" style="flex:.6">
                        <span class="lbl">SUFFIX</span>
                        <span class="rule" style="flex:1;min-width:14mm">{{ $fields['suffix'] }}</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="cell" style="flex:0 0 77%">
                <div class="lbl">ADDRESS</div>
                <div class="val">{{ $fields['address'] }}</div>
            </div>
            <div class="cell" style="flex:1">
                <div class="lbl">TEL. NO.</div>
                <div class="val">{{ $fields['telephone_no'] }}</div>
            </div>
        </div>

        <div class="row">
            <div class="cell" style="flex:0 0 15%">
                <div class="lbl">GENDER</div>
                <div class="val">{{ $fields['gender'] }}</div>
            </div>
            <div class="cell" style="flex:0 0 18%">
                <div class="lbl">BIRTHDAY</div>
                <div class="val">{{ $fields['birthday'] }}</div>
            </div>
            <div class="cell" style="flex:0 0 22%">
                <div class="lbl">BIRTHPLACE</div>
                <div class="val">{{ $fields['birthplace'] }}</div>
            </div>
            <div class="cell" style="flex:0 0 22%">
                <div class="lbl">NATIONALITY</div>
                <div class="val">{{ $fields['nationality'] }}</div>
            </div>
            <div class="cell" style="flex:1">
                <div class="lbl">RELIGION</div>
                <div class="val">{{ $fields['religion'] }}</div>
            </div>
        </div>

        <div class="row">
            <div class="cell" style="flex:0 0 53%">
                <span class="tag">FOR TRANSFEREE</span>
                <div class="lbl">SCHOOL LAST ATTENDED</div>
                <div class="val">{{ $fields['school_last_attended'] }}</div>
            </div>
            <div class="cell" style="flex:0 0 24%">
                <div class="lbl">LAST GRADE LEVEL COMPLETED</div>
                <div class="val">{{ $fields['last_grade_completed'] }}</div>
            </div>
            <div class="cell" style="flex:1">
                <div class="lbl">LAST SCHOOL YEAR ATTENTED</div>
                <div class="val">{{ $fields['last_school_year_attended'] }}</div>
            </div>
        </div>

        <div class="row">
            <div class="cell" style="flex:0 0 77%">
                <span class="tag">NEW STUDENT</span>
                <div class="lbl">SCHOOL GRADUATED</div>
                <div class="val">{{ $fields['school_graduated'] }}</div>
            </div>
            <div class="cell" style="flex:1">
                <div class="lbl">LAST SCHOOL YEAR COMPLETED</div>
                <div class="val">{{ $fields['last_school_year_completed'] }}</div>
            </div>
        </div>

        <div class="row">
            <div class="cell" style="flex:0 0 67.5%">
                <div class="lbl">FATHER'S NAME</div>
                <div class="val">{{ $fields['father_name'] }}</div>
            </div>
            <div class="cell" style="flex:1">
                <div class="lbl">OCCUPATION</div>
                <div class="val">{{ $fields['father_occupation'] }}</div>
            </div>
        </div>

        <div class="row">
            <div class="cell" style="flex:0 0 67.5%">
                <div class="lbl">MOTHER'S NAME</div>
                <div class="val">{{ $fields['mother_name'] }}</div>
            </div>
            <div class="cell" style="flex:1">
                <div class="lbl">OCCUPATION</div>
                <div class="val">{{ $fields['mother_occupation'] }}</div>
            </div>
        </div>

        <div class="row">
            <div class="cell" style="flex:0 0 34%">
                <div class="lbl">GUARDIAN'S NAME</div>
                <div class="val">{{ $fields['guardian_name'] }}</div>
            </div>
            <div class="cell" style="flex:0 0 33.5%">
                <div class="lbl">RELATIONSHIP TO STUDENT</div>
                <div class="val">{{ $fields['guardian_relation'] }}</div>
            </div>
            <div class="cell" style="flex:1">
                <div class="lbl">CONTACT NUMBER</div>
                <div class="val">{{ $fields['guardian_mobile'] }}</div>
            </div>
        </div>

        <div class="row">
            <div class="cell" style="flex:0 0 62.5%;min-height:26mm">
                <div class="lbl">SIBLING/S AT MMSC (NAME &amp; LEVEL)</div>
                <div class="siblings">
                    @foreach ($fields['siblings'] as $i => $sibling)
                        <div class="sibling">
                            <span>{{ $i + 1 }}.</span>
                            <span class="rule" style="flex:1">{{ $sibling }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="cell" style="flex:1;min-height:26mm">
                <div class="lbl">PARENT/GUARDIAN SIGNATURE</div>
            </div>
        </div>

    </div>
</div>

</body>
</html>
