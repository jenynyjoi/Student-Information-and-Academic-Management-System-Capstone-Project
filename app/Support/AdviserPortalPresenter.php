<?php

namespace App\Support;

use App\Models\AdmissionDocument;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentClearance;
use App\Models\StudentReportCard;
use App\Models\StudentSubjectGrade;
use App\Models\StudentWithdrawal;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Everything a Class Adviser sees, for every section they advise.
 *
 * FINAL GRADES, ONCE PER CYCLE — NEVER QUARTERS. The adviser encodes the
 * learner's final grades and the record is finalized at the end of the
 * applicable cycle: the school year for Elementary and Junior High, the
 * *term* for Senior High. A Grade 11 adviser therefore has three encoding
 * cycles in one school year, and every counter here treats a learner as encoded
 * only when all of theirs are in. See {@see AcademicTerm}.
 *
 * Two rules run through the whole of this class, and both are about staying
 * inside the adviser's authority rather than the Registrar's:
 *
 * DRAFT SECTIONS ARE INVISIBLE. Every roster read goes through
 * {@see Section::scopeFinalized()}. A placement the Registrar is still moving
 * around must not reach a teacher's class list, because a teacher who sees a
 * name acts on it — marks it, seats it, tells a parent. The adviser is told
 * a draft section *exists* (so an empty portal is not mistaken for a bug) but
 * never who is in it.
 *
 * TEMPORARY ENROLLMENT IS A DOCUMENT PROBLEM, NOT AN ACADEMIC ONE. It is
 * surfaced with the learner's *actual* outstanding requirement, read from
 * {@see Student::outstandingDocuments()} — never described as "missing SF10",
 * which is one possible cause among several and usually not the right one. It
 * never gates encoding.
 *
 * The counters here are counted at request time, never stored — the same rule
 * the Registrar's screens follow.
 */
final class AdviserPortalPresenter
{
    /** @return array<string, mixed> */
    public static function payload(User $adviser, string $academicYear): array
    {
        $sections = self::sectionsFor($adviser, $academicYear);
        $students = self::studentsFor($sections);

        // Grouped, not keyed: Senior High has one card per term, so a
        // learner legitimately has three rows for one school year and keying by
        // student id would silently drop one of them.
        $cards = StudentReportCard::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->where('academic_year', $academicYear)
            ->get()
            ->groupBy('student_id');

        /*
         * Every subject grade for the whole roster in one query, grouped by
         * learner. A GradeSheet built per learner per cycle would be a query
         * each — forty learners times three Senior High terms is a hundred and
         * twenty round-trips to Supabase for one page load.
         */
        $grades = StudentSubjectGrade::query()
            ->whereIn('student_id', $students->pluck('id'))
            ->where('academic_year', $academicYear)
            ->get()
            ->groupBy('student_id');

        return [
            'academic_year' => $academicYear,
            'adviser' => [
                'name' => $adviser->name,
                'email' => $adviser->email,
                'title' => $adviser->staff_title ?: 'Class Adviser',
                'sections' => $sections->map(fn (Section $s) => $s->displayName())->values()->all(),
            ],

            'sections' => $sections->map(fn (Section $s) => self::section($s))->values()->all(),
            'roster' => $students->map(fn (Student $s) => self::learner(
                $s,
                collect($cards->get($s->id) ?? []),
                collect($grades->get($s->id) ?? []),
                $academicYear,
            ))->values()->all(),

            'stats' => self::stats($sections, $students, $cards, $grades, $academicYear),
            'clearance' => self::clearanceTasks($students),
            'transferees' => self::transferees($students),
            'compliance' => self::compliance($students),
            'draft_notice' => self::draftNotice($adviser, $academicYear),

            // Option lists the encoding form binds to, so the view never
            // hardcodes a policy value the config owns.
            'options' => [
                'honors' => StudentReportCard::honorsBands(),

                /*
                 * The academic cycles the school runs. Deliberately not
                 * quarters: the adviser encodes final grades once per cycle,
                 * and the encoding screen says which cycle it is working on so
                 * a Senior High adviser is never in doubt about which term
                 * a figure belongs to.
                 */
                'terms' => collect(config('mmsc.academic_terms.terms', []))
                    ->map(fn (array $t) => ['key' => $t['key'], 'label' => $t['label'], 'short' => $t['short']])
                    ->values()->all(),
                'current_term' => AcademicTerm::currentTerm(),
                'term_note' => AcademicTerm::currentTerm() === null
                    ? 'The school has not set its term dates, so Senior High defaults to the Term 1. '
                        .'Ask the Registrar to configure them.'
                    : null,
                'checklist' => array_values((array) config('mmsc.adviser.clearance_checklist', [])),

                /*
                 * The marks a final rating is judged against. Sent so the
                 * encoding grid can colour a failing subject and refuse an
                 * out-of-range figure before the request — the endpoint checks
                 * all three again, as always.
                 */
                'grading' => [
                    'passing_grade' => Curriculum::passingGrade(),
                    'min_grade' => Curriculum::minGrade(),
                    'max_grade' => Curriculum::maxGrade(),
                    'decimals' => Curriculum::decimals(),
                ],
                'roster_filters' => ['Active', 'Officially Enrolled', 'Temporarily Enrolled', 'Departing', 'All'],
                'presented_kinds' => collect(AdmissionDocument::PRESENTED_LABELS)
                    ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                    ->values()->all(),
            ],
        ];
    }

    /**
     * The adviser's sections — finalized only.
     *
     * @return Collection<int, Section>
     */
    public static function sectionsFor(User $adviser, string $academicYear): Collection
    {
        return Section::query()
            ->finalized()
            ->with(['adviser'])
            ->where('adviser_id', $adviser->id)
            ->where('academic_year', $academicYear)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();
    }

    /**
     * Whether a learner is one this adviser may act on.
     *
     * The single authorisation point for every adviser endpoint — the same
     * shape as the Parent Portal's `childFor()`. Reads through the finalized
     * sections, so a learner sitting in a draft section is not reachable even
     * though the adviser will eventually hold them.
     */
    public static function owns(User $adviser, Student $student, string $academicYear): bool
    {
        if ($student->section_id === null) {
            return false;
        }

        return self::sectionsFor($adviser, $academicYear)
            ->contains(fn (Section $s) => $s->id === $student->section_id);
    }

    /**
     * @param  Collection<int, Section>  $sections
     * @return Collection<int, Student>
     */
    private static function studentsFor(Collection $sections): Collection
    {
        if ($sections->isEmpty()) {
            return collect();
        }

        return Student::query()
            ->with([
                'section',
                'clearances',
                'reportCards',
                'application.documents.adviserPresentedBy',
                'withdrawals',
            ])
            ->whereIn('section_id', $sections->pluck('id'))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    /* ------------------------------------------------------------------
     | Rows
     |----------------------------------------------------------------- */

    /** @return array<string, mixed> */
    private static function section(Section $section): array
    {
        $students = $section->students;

        return [
            'id' => $section->id,
            'name' => $section->displayName(),
            'short_name' => $section->name,
            'level' => $section->grade_level,
            'strand' => $section->strand,
            'capacity' => $section->capacity,
            'count' => $students->count(),
            'completer_grade' => StudentReportCard::isCompleterGrade($section->grade_level),

            // Whether this class finalizes per term. Carried per section
            // because an adviser holding a Grade 11 and a Grade 9 class encodes
            // one of them twice a year and the other once.
            'term_based' => AcademicTerm::isTermBased($section->grade_level),
            'terms' => collect(AcademicTerm::termsFor($section->grade_level))
                ->map(fn (string $t) => [
                    'key' => $t,
                    'label' => AcademicTerm::label($t),
                    'short' => AcademicTerm::shortLabel($t),
                    'current' => $t === AcademicTerm::currentFor($section->grade_level),
                ])
                ->all(),

            // Which results this section's learners may be given. Carried per
            // section rather than globally: an adviser holding a Grade 10 and a
            // Grade 8 class needs a different list for each.
            'result_options' => collect(StudentReportCard::resultOptionsFor($section->grade_level))
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()->all(),
        ];
    }

    /**
     * @param  Collection<int, StudentReportCard>  $cards  every cycle's card for this learner
     * @return array<string, mixed>
     */
    private static function learner(Student $student, Collection $cards, Collection $grades, string $academicYear): array
    {
        $outstanding = $student->outstandingDocuments();
        $withdrawal = $student->pendingWithdrawal();
        $adviserRow = $student->clearanceFor('adviser');

        return [
            'id' => $student->id,
            'section_id' => $student->section_id,
            'name' => $student->fullName(),
            'initials' => self::initials($student),
            'student_no' => $student->student_no,
            'lrn' => $student->lrn,
            'sex' => $student->gender === 'Female' ? 'Female' : 'Male',
            'birth_date' => $student->date_of_birth?->format('M d, Y'),
            'grade_level' => $student->grade_level,
            'strand' => $student->strand,
            'section' => $student->section?->displayName(),

            'guardian' => $student->guardian_name,
            'guardian_relation' => $student->guardian_relation,
            'contact' => $student->guardian_mobile,
            'guardian_email' => $student->guardian_email,
            'address' => self::address($student),

            'enrollment_status' => $student->statusLabel(),
            'enrollment_bg' => $student->statusColor()['bg'],
            'enrollment_fg' => $student->statusColor()['fg'],
            'student_status' => $student->studentStatusLabel(),
            'student_status_bg' => $student->studentStatusColor()['bg'],
            'student_status_fg' => $student->studentStatusColor()['fg'],
            'enrollment_type' => $student->enrollmentTypeLabel(),

            'temporary' => $student->isTemporary(),
            'departed' => $student->hasLeft(),

            // The real reason this learner is Temporarily Enrolled, named. Never
            // "awaiting SF10": that is one possible cause among several, and on
            // most temporary enrollments it is not the one.
            'outstanding' => $outstanding->map(fn (AdmissionDocument $d) => [
                'key' => $d->doc_key,
                'label' => EnrollmentStatusPresenter::documentName($student->application, $d->doc_key),
                'state' => $d->fulfillmentState(),
                'state_label' => AdmissionDocument::FULFILLMENT_LABELS[$d->fulfillmentState()] ?? null,
            ])->values()->all(),
            'outstanding_summary' => self::outstandingSummary($student, $outstanding),

            // Read-only everywhere in this portal. SF10 moves school-to-school
            // under DepEd Order 54 s. 2016 and is the Registrar's workflow —
            // the adviser is shown the state and given no action against it.
            'sf10_status' => $student->sf10Label(),
            'sf10_fg' => $student->sf10Color()['fg'],
            'sf10_icon' => $student->sf10Color()['icon'],

            'withdrawal' => $withdrawal === null ? null : [
                'id' => $withdrawal->id,
                'reason' => $withdrawal->reason,
                'effective_date' => $withdrawal->effective_date?->format('M d, Y'),
                'status_label' => $withdrawal->statusLabel(),
            ],

            'adviser_clearance' => [
                'status' => $adviserRow?->status ?? StudentClearance::PENDING,
                'label' => $adviserRow?->statusLabel() ?? 'Pending',
                'bg' => ($adviserRow?->statusColor() ?? StudentClearance::STATUS_COLORS[StudentClearance::PENDING])['bg'],
                'fg' => ($adviserRow?->statusColor() ?? StudentClearance::STATUS_COLORS[StudentClearance::PENDING])['fg'],
                'checklist' => $adviserRow?->checklist ?? [],
                'reason' => $adviserRow?->reason,
                'cleared' => $adviserRow?->status === StudentClearance::CLEARED,
            ],

            /*
             * The cycle this learner's final grades belong to. Elementary and
             * Junior High have one; Senior High has two, and the adviser
             * encodes each separately. Never a quarter — MMSC does not run
             * quarterly encoding, and a screen offering one would be describing
             * a process the school does not have.
             */
            'cycle' => AcademicTerm::cycleFor($student),

            /*
             * The subject grades behind the average, per cycle. This is the
             * layer the promotion screen now rests on: the adviser no longer
             * types a general average anywhere, so the encoding grid and the
             * readiness counters both read from here.
             */
            'grade_sheets' => collect(AcademicTerm::termsFor($student->grade_level))
                ->mapWithKeys(fn (string $term) => [
                    $term => GradeSheet::fromRows($student, $academicYear, $term, $grades)->payload(),
                ])
                ->all(),

            'grades' => GradeSheet::fromRows(
                $student, $academicYear, AcademicTerm::currentFor($student->grade_level), $grades
            )->payload(),

            // Keyed by cycle so the encoding form can switch between an SHS
            // learner's three terms without a second request.
            'report_cards' => collect(AcademicTerm::termsFor($student->grade_level))
                ->mapWithKeys(fn (string $term) => [
                    $term => self::card(
                        $cards->firstWhere('term', $term),
                        $term,
                        GradeSheet::fromRows($student, $academicYear, $term, $grades),
                    ),
                ])
                ->all(),

            // The cycle currently in progress, which is what the roster row and
            // the dashboard counters read.
            'report_card' => self::card(
                $cards->firstWhere('term', AcademicTerm::currentFor($student->grade_level)),
                AcademicTerm::currentFor($student->grade_level),
                GradeSheet::fromRows(
                    $student, $academicYear, AcademicTerm::currentFor($student->grade_level), $grades
                ),
            ),
        ];
    }

    /** @return array<string, mixed> */
    private static function card(?StudentReportCard $card, string $term = AcademicTerm::FULL_YEAR, ?GradeSheet $sheet = null): array
    {
        if ($card === null) {
            return [
                'exists' => false,
                'term' => $term,
                'term_label' => AcademicTerm::label($term),
                'term_short' => AcademicTerm::shortLabel($term),
                'status' => StudentReportCard::DRAFT,
                'status_label' => 'Not logged',
                'status_bg' => '#f1f5f9',
                'status_fg' => '#475569',
                'editable' => true,

                // Derived from the subject grades, never typed — null until
                // every learning area for the cycle carries a rating.
                'general_average' => $sheet?->generalAverage(),
                'eosy_result' => null,
                'result_label' => null,
                'back_subjects' => $sheet?->backSubjectsLine(),
                'suggested_result' => $sheet?->suggestedResult(),
                'suggested_label' => $sheet?->suggestedLabel(),
                'suggestion_note' => $sheet?->suggestionNote(),
                'honors' => null,
                'honors_label' => null,
                'honors_eligibility' => null,
                'honors_note' => null,
                'remarks' => null,
                'sf9_name' => null,
                'returned_reason' => null,
                'issues' => array_merge(
                    $sheet?->submissionIssues() ?? [],
                    ['An action taken is required.'],
                ),
            ];
        }

        return [
            'exists' => true,
            'id' => $card->id,
            'term' => $card->term,
            'term_label' => $card->termLabel(),
            'term_short' => $card->termShortLabel(),
            'cycle_label' => $card->cycleLabel(),
            'status' => $card->status,
            'status_label' => $card->statusLabel(),
            'status_bg' => $card->statusColor()['bg'],
            'status_fg' => $card->statusColor()['fg'],
            'editable' => $card->isEditable(),
            'general_average' => $card->general_average === null ? null : (float) $card->general_average,
            'eosy_result' => $card->eosy_result,
            'result_label' => $card->resultLabel(),
            'result_bg' => $card->resultColor()['bg'],
            'result_fg' => $card->resultColor()['fg'],
            'back_subjects' => $card->back_subjects,

            // What the encoded grades point at, and the sentence explaining it.
            // The adviser confirms or departs from it; they do not compute it.
            'suggested_result' => $sheet?->suggestedResult(),
            'suggested_label' => $sheet?->suggestedLabel(),
            'suggestion_note' => $sheet?->suggestionNote(),
            'departs' => $sheet?->departsFromSuggestion($card->eosy_result) ?? false,

            'honors' => $card->honors,
            'honors_label' => $card->honorsLabel(),
            'honors_eligibility' => $card->honors_eligibility,
            'honors_eligibility_label' => $card->eligibilityLabel(),
            'honors_note' => $card->honors_note,
            'remarks' => $card->remarks,
            'sf9_name' => $card->sf9_original_name,
            'returned_reason' => $card->returned_reason,
            'submitted_at' => $card->submitted_at?->format('M d, Y'),
            'reviewed_at' => $card->reviewed_at?->format('M d, Y'),
            'published_at' => $card->published_at?->format('M d, Y'),
            'issues' => $card->submissionIssues($sheet),
        ];
    }

    /* ------------------------------------------------------------------
     | Dashboard
     |----------------------------------------------------------------- */

    /**
     * @param  Collection<int, Section>  $sections
     * @param  Collection<int, Student>  $students
     * @param  Collection<int, Collection<int, StudentReportCard>>  $cards  grouped by student id
     * @return array<string, mixed>
     */
    private static function stats(
        Collection $sections,
        Collection $students,
        Collection $cards,
        Collection $grades,
        string $academicYear,
    ): array {
        $active = $students->reject(fn (Student $s) => $s->hasLeft());
        $temporary = $active->filter(fn (Student $s) => $s->isTemporary());

        $openTasks = $students->filter(
            fn (Student $s) => $s->pendingWithdrawal() !== null
                && $s->clearanceFor('adviser')?->status !== StudentClearance::CLEARED
        );

        // "Encoded" means it has left the adviser's hands, not that it has been
        // approved — the adviser's own progress is what this measures. A Senior
        // High learner counts only once *both* terms are in: half a year's
        // final grades is not an encoded learner.
        $encoded = $active->filter(
            fn (Student $s) => collect(AcademicTerm::termsFor($s->grade_level))->every(
                fn (string $term) => (self::cardFor($cards, $s, $term)?->status ?? StudentReportCard::DRAFT)
                    !== StudentReportCard::DRAFT
            )
        );

        /*
         * PROMOTION READINESS. A learner is ready only when every learning area
         * in the cycle currently being worked carries a final rating — that is
         * what makes the general average computable, and without it the
         * promotion screen has nothing to review. Counted at request time like
         * every other figure in this class.
         *
         * `not_configured` is separated from `incomplete` deliberately: one is a
         * class with grades still to come in, the other is the school never
         * having said what the grade level teaches. Telling an adviser to chase
         * grades for subjects nobody has set up would send them after the wrong
         * person entirely.
         */
        $sheets = $active->map(fn (Student $s) => GradeSheet::fromRows(
            $s,
            $academicYear,
            AcademicTerm::currentFor($s->grade_level),
            collect($grades->get($s->id) ?? []),
        ));

        $gradesReady = $sheets->filter(fn (GradeSheet $g) => $g->readiness() === GradeSheet::READY);
        $gradesPending = $sheets->filter(fn (GradeSheet $g) => $g->readiness() === GradeSheet::INCOMPLETE);
        $unconfigured = $sheets->filter(fn (GradeSheet $g) => $g->readiness() === GradeSheet::NOT_CONFIGURED);

        return [
            'sections' => $sections->count(),
            'learners' => $active->count(),
            'temporary' => $temporary->count(),
            'open_tasks' => $openTasks->count(),
            'encoded' => $encoded->count(),

            'grades_ready' => $gradesReady->count(),
            'grades_pending' => $gradesPending->count(),
            'grades_unconfigured' => $unconfigured->count(),
            'grades_percent' => $active->isEmpty()
                ? 0
                : (int) round($gradesReady->count() / $active->count() * 100),
            'encoding_total' => $active->count(),
            'encoding_percent' => $active->isEmpty()
                ? 0
                : (int) round($encoded->count() / $active->count() * 100),

            // The four alert lines on the dashboard. Only non-zero ones are
            // rendered — an alert list padded with zeroes trains people to skim
            // past it.
            'alerts' => array_values(array_filter([
                self::alert($openTasks->count(), 'clearance task', 'clearance tasks', 'pending your sign-off', 'clearance'),
                self::alert(
                    $active->filter(fn (Student $s) => self::needsSighting($s))->count(),
                    'transferee verification', 'transferee verifications', 'pending', 'transferee'
                ),
                self::alert(
                    $gradesPending->count(),
                    'learner', 'learners', 'with final grades still to come in', 'grades'
                ),
                self::alert(
                    $active->count() - $encoded->count(),
                    'academic record', 'academic records', 'awaiting completion', 'eosy'
                ),
                self::alert($temporary->count(), 'learner', 'learners', 'with outstanding enrollment requirements', 'roster'),
            ])),

            'result_breakdown' => self::resultBreakdown($active, $cards),
        ];
    }

    /** @return array<string, mixed>|null */
    private static function alert(int $count, string $singular, string $plural, string $tail, string $screen): ?array
    {
        if ($count < 1) {
            return null;
        }

        return [
            'count' => $count,
            'label' => $count.' '.($count === 1 ? $singular : $plural).' '.$tail,
            'screen' => $screen,
        ];
    }

    /**
     * The result mix across the adviser's classes, read from the cycle each
     * learner is currently in — for Senior High that is the live term, not
     * a merged figure across both.
     *
     * @param  Collection<int, Student>  $active
     * @param  Collection<int, Collection<int, StudentReportCard>>  $cards
     * @return array<int, array<string, mixed>>
     */
    private static function resultBreakdown(Collection $active, Collection $cards): array
    {
        $current = fn (Student $s) => self::cardFor($cards, $s, AcademicTerm::currentFor($s->grade_level));

        $rows = collect(Student::EOSY_LABELS)
            ->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'color' => Student::EOSY_COLORS[$key]['fg'],
                'count' => $active->filter(fn (Student $s) => $current($s)?->eosy_result === $key)->count(),
            ])
            ->values()
            ->all();

        $rows[] = [
            'key' => 'unlogged',
            'label' => 'Not yet logged',
            'color' => '#94a3b8',
            'count' => $active->filter(fn (Student $s) => $current($s)?->eosy_result === null)->count(),
        ];

        return $rows;
    }

    /**
     * One learner's card for one cycle, out of the grouped collection.
     *
     * @param  Collection<int, Collection<int, StudentReportCard>>  $cards
     */
    private static function cardFor(Collection $cards, Student $student, string $term): ?StudentReportCard
    {
        return collect($cards->get($student->id) ?? [])->firstWhere('term', $term);
    }

    /* ------------------------------------------------------------------
     | Queues
     |----------------------------------------------------------------- */

    /**
     * Learners with an exit case open, plus the year-end sweep.
     *
     * Both write the same `student_clearances` row — the adviser signs a
     * learner off once, and that one sign-off is what the withdrawal completion
     * and the document-request gating both read.
     *
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>
     */
    private static function clearanceTasks(Collection $students): array
    {
        $exit = $students
            ->filter(fn (Student $s) => $s->pendingWithdrawal() !== null)
            ->map(fn (Student $s) => self::task($s, 'exit'))
            ->values()
            ->all();

        $yearEnd = $students
            ->reject(fn (Student $s) => $s->hasLeft() || $s->pendingWithdrawal() !== null)
            ->map(fn (Student $s) => self::task($s, 'year_end'))
            ->values()
            ->all();

        return [
            'exit' => $exit,
            'year_end' => $yearEnd,
            'checklist' => array_values((array) config('mmsc.adviser.clearance_checklist', [])),

            // Named so the adviser understands their tick is one of several and
            // does not read a completed sign-off as the learner being cleared.
            'offices' => collect(StudentClearance::departments())
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private static function task(Student $student, string $kind): array
    {
        $withdrawal = $student->pendingWithdrawal();
        $row = $student->clearanceFor('adviser');
        $ticked = $row?->checklist ?? [];

        $required = collect(config('mmsc.adviser.clearance_checklist', []))->pluck('key')->all();

        return [
            'student_id' => $student->id,
            'kind' => $kind,
            'name' => $student->fullName(),
            'initials' => self::initials($student),
            'student_no' => $student->student_no,
            'lrn' => $student->lrn,
            'section' => $student->section?->displayName(),
            'reason' => $withdrawal?->reason,
            'effective_date' => $withdrawal?->effective_date?->format('M d, Y'),

            'checklist' => $ticked,
            'complete' => collect($required)->every(fn (string $key) => ! empty($ticked[$key])),
            'cleared' => $row?->status === StudentClearance::CLEARED,
            'status_label' => $row?->statusLabel() ?? 'Pending',

            // Every office's position, so the adviser can see their sign-off is
            // one of seven rather than the whole clearance.
            'offices' => self::officeStates($student),
            'outstanding_offices' => $withdrawal instanceof StudentWithdrawal
                ? $withdrawal->outstandingOffices()
                : [],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private static function officeStates(Student $student): array
    {
        return collect(StudentClearance::departments())
            ->map(function (string $label, string $key) use ($student) {
                $row = $student->clearanceFor($key);

                return [
                    'key' => $key,
                    'label' => $label,
                    'status' => $row?->status ?? StudentClearance::PENDING,
                    'status_label' => $row?->statusLabel() ?? 'Pending',
                ];
            })
            ->values()
            ->all();
    }

    /**
     * New and transferee learners whose prior report card the adviser may be
     * asked to sight at orientation.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function transferees(Collection $students): array
    {
        return $students
            ->reject(fn (Student $s) => $s->hasLeft())
            ->filter(fn (Student $s) => in_array(
                $s->enrollment_type,
                [Student::TYPE_TRANSFEREE, Student::TYPE_NEW, Student::TYPE_BALIK_ARAL],
                true
            ) || $s->isTemporary())
            ->map(function (Student $student) {
                $doc = self::reportCardDocument($student);

                return [
                    'student_id' => $student->id,
                    'document_id' => $doc?->id,
                    'name' => $student->fullName(),
                    'initials' => self::initials($student),
                    'lrn' => $student->lrn,
                    'student_no' => $student->student_no,
                    'section' => $student->section?->displayName(),
                    'previous_school' => $student->application?->previous_school,
                    'enrollment_type' => $student->enrollmentTypeLabel(),
                    'enrollment_status' => $student->statusLabel(),
                    'enrollment_bg' => $student->statusColor()['bg'],
                    'enrollment_fg' => $student->statusColor()['fg'],

                    // The Registrar's official position on the document, shown
                    // read-only beside the adviser's own sighting so the two are
                    // never confused for each other.
                    'registrar_state' => $doc?->fulfillmentState(),
                    'registrar_label' => $doc === null
                        ? 'Not required'
                        : (AdmissionDocument::FULFILLMENT_LABELS[$doc->fulfillmentState()] ?? null),
                    'verified' => (bool) $doc?->isVerified(),

                    'sighting' => $doc?->adviserSighting(),
                    'can_record' => $doc !== null && ! $doc->isVerified(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * The learner's report-card requirement from admission — the document an
     * adviser might physically be handed at orientation.
     */
    private static function reportCardDocument(Student $student): ?AdmissionDocument
    {
        return $student->application?->documents->firstWhere('doc_key', 'sf9');
    }

    private static function needsSighting(Student $student): bool
    {
        $doc = self::reportCardDocument($student);

        return $doc !== null && ! $doc->isVerified() && $doc->adviser_presented_at === null;
    }

    /* ------------------------------------------------------------------
     | The compliance reminder
     |----------------------------------------------------------------- */

    /**
     * A configurable internal deadline for outstanding learner requirements.
     *
     * Null when the school has not set one, and the card is hidden entirely
     * rather than counting down to a date nobody chose. Note what the overdue
     * copy says: the Registrar needs to follow up. It never announces a "DepEd
     * violation" — whether one has occurred is not something this system is in
     * any position to determine, and saying so would be both wrong and alarming.
     *
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>|null
     */
    private static function compliance(Collection $students): ?array
    {
        $configured = config('mmsc.adviser.compliance_deadline');

        if (blank($configured)) {
            return null;
        }

        try {
            $deadline = Carbon::parse($configured)->endOfDay();
        } catch (\Throwable) {
            return null;
        }

        $affected = $students
            ->reject(fn (Student $s) => $s->hasLeft())
            ->filter(fn (Student $s) => $s->outstandingDocuments()->isNotEmpty())
            ->count();

        $days = (int) now()->startOfDay()->diffInDays($deadline->copy()->startOfDay(), false);

        return [
            'label' => config('mmsc.adviser.compliance_label', 'Outstanding learner requirements'),
            'deadline' => $deadline->format('M d, Y'),
            'days_left' => $days,
            'overdue' => $days < 0,
            'affected' => $affected,
            'message' => $days < 0
                ? 'OVERDUE — outstanding learner requirements require Registrar attention.'
                : $days.' '.($days === 1 ? 'day' : 'days').' remaining.',
        ];
    }

    /**
     * A one-line note that the Registrar is still sectioning.
     *
     * Without it an adviser whose class is not yet finalized sees an empty
     * portal and no reason for it, which reads as a fault rather than a stage.
     *
     * @return array<string, mixed>|null
     */
    private static function draftNotice(User $adviser, string $academicYear): ?array
    {
        $drafts = Section::query()
            ->where('adviser_id', $adviser->id)
            ->where('academic_year', $academicYear)
            ->where('is_finalized', false)
            ->count();

        if ($drafts < 1) {
            return null;
        }

        return [
            'count' => $drafts,
            'message' => $drafts === 1
                ? 'One of your sections is still being finalized by the Registrar. Its learners will appear here once sectioning is published.'
                : $drafts.' of your sections are still being finalized by the Registrar. Their learners will appear here once sectioning is published.',
        ];
    }

    /* ------------------------------------------------------------------
     | Small helpers
     |----------------------------------------------------------------- */

    /**
     * Names the requirement rather than describing it generically. Resolved
     * through {@see EnrollmentStatusPresenter::documentName()} because the SF9's
     * label varies with the grade being entered, and because the Registrar's
     * screen and this one must call the same document the same thing.
     *
     * @param  Collection<int, AdmissionDocument>  $outstanding
     */
    private static function outstandingSummary(Student $student, Collection $outstanding): ?string
    {
        if ($outstanding->isEmpty()) {
            return null;
        }

        return $outstanding
            ->map(fn (AdmissionDocument $d) => EnrollmentStatusPresenter::documentName($student->application, $d->doc_key))
            ->implode(', ');
    }

    private static function initials(Student $student): string
    {
        $first = mb_substr((string) $student->first_name, 0, 1);
        $last = mb_substr((string) $student->last_name, 0, 1);

        return mb_strtoupper($first.$last) ?: '??';
    }

    private static function address(Student $student): ?string
    {
        $parts = array_filter([
            $student->address_street,
            $student->address_barangay,
            $student->address_city,
            $student->address_province,
        ]);

        return $parts === [] ? null : implode(', ', $parts);
    }
}
