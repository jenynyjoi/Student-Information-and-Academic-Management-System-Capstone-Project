<?php

namespace App\Models;

use App\Support\AcademicTerm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A learner's final-grade result for one academic cycle, from the adviser's
 * draft through to the family being able to read it.
 *
 * **NOT A QUARTERLY RECORD.** MMSC does not encode grades by quarter — the
 * adviser encodes final grades once per cycle. For most of the school that
 * cycle is the school year; for Senior High it is the term, so a Grade 11
 * learner has two of these rows in one school year and each is finalized on its
 * own. Which cycle applies comes from {@see AcademicTerm}, derived
 * from the learner's grade level rather than stored on them.
 *
 * Four states. The first two belong to the adviser, the last two to an
 * authorised approver:
 *
 *   draft       being worked on; invisible to everyone else
 *   for_review  submitted
 *   finalized   the result is accepted — the Registrar's report card review
 *               writes the permanent record at this point, not before
 *   published   released to the Student and Parent portals
 *
 * `finalized` and `published` are not the same act. Accepting a result answers
 * "is this correct?"; publishing answers "may the family read it yet?". Schools
 * routinely settle the first well before the second — results are confirmed
 * days before cards are handed out — so collapsing them would make releasing to
 * parents an unavoidable side effect of agreeing a grade.
 *
 * Honors carried here are the adviser's *recommendation*. Eligibility is
 * recomputed from config by {@see evaluateHonors()} at submit rather than
 * trusted from the form, and an approver still confirms it.
 */
class StudentReportCard extends Model
{
    public const DRAFT = 'draft';

    public const FOR_REVIEW = 'for_review';

    public const FINALIZED = 'finalized';

    public const PUBLISHED = 'published';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::DRAFT => 'Draft',
        self::FOR_REVIEW => 'For Review',
        self::FINALIZED => 'Finalized',
        self::PUBLISHED => 'Published',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::DRAFT => ['bg' => '#f1f5f9', 'fg' => '#475569'],
        self::FOR_REVIEW => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::FINALIZED => ['bg' => '#dbeafe', 'fg' => '#1d4ed8'],
        self::PUBLISHED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
    ];

    /* ---- Honors eligibility, as computed rather than as typed ---- */

    public const HONORS_QUALIFIED = 'qualified';

    public const HONORS_NOT_QUALIFIED = 'not_qualified';

    public const HONORS_FOR_REVIEW = 'for_review';

    /** @var array<string, string> */
    public const HONORS_ELIGIBILITY_LABELS = [
        self::HONORS_QUALIFIED => 'Qualified',
        self::HONORS_NOT_QUALIFIED => 'Not Qualified',
        self::HONORS_FOR_REVIEW => 'For Review',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const HONORS_ELIGIBILITY_COLORS = [
        self::HONORS_QUALIFIED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::HONORS_NOT_QUALIFIED => ['bg' => '#f1f5f9', 'fg' => '#475569'],
        self::HONORS_FOR_REVIEW => ['bg' => '#fef3c7', 'fg' => '#a16207'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'general_average' => 'decimal:2',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function adviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adviser_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    /* ------------------------------------------------------------------
     | State
     |----------------------------------------------------------------- */

    /** Still the adviser's to change. Returning a card puts it back here. */
    public function isEditable(): bool
    {
        return $this->status === self::DRAFT;
    }

    public function isSubmitted(): bool
    {
        return $this->status === self::FOR_REVIEW;
    }

    /** The academic result has been accepted, whether or not the family can see it. */
    public function isAccepted(): bool
    {
        return in_array($this->status, [self::FINALIZED, self::PUBLISHED], true);
    }

    public function isPublished(): bool
    {
        return $this->status === self::PUBLISHED;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::DRAFT];
    }

    public function resultLabel(): ?string
    {
        return $this->eosy_result ? (Student::EOSY_LABELS[$this->eosy_result] ?? null) : null;
    }

    /* ---- The cycle this card is the final record for ---- */

    public function termLabel(): string
    {
        return AcademicTerm::label($this->term);
    }

    public function termShortLabel(): string
    {
        return AcademicTerm::shortLabel($this->term);
    }

    public function isTermBased(): bool
    {
        return $this->term !== AcademicTerm::FULL_YEAR;
    }

    /**
     * How this card names itself — "S.Y. 2026-2027" or "S.Y. 2026-2027 · 1st
     * Term". Used everywhere a card is listed, so a Senior High learner's
     * two records are never ambiguous.
     */
    public function cycleLabel(): string
    {
        return $this->isTermBased()
            ? 'S.Y. '.$this->academic_year.' · '.$this->termLabel()
            : 'S.Y. '.$this->academic_year;
    }

    /** @return array{bg: string, fg: string} */
    public function resultColor(): array
    {
        return Student::EOSY_COLORS[$this->eosy_result] ?? ['bg' => '#f1f5f9', 'fg' => '#475569'];
    }

    public function honorsLabel(): ?string
    {
        return self::honorsLabelFor($this->honors);
    }

    public function eligibilityLabel(): ?string
    {
        return $this->honors_eligibility
            ? (self::HONORS_ELIGIBILITY_LABELS[$this->honors_eligibility] ?? null)
            : null;
    }

    /**
     * Everything still missing before this card can be submitted.
     *
     * Returned as a list rather than a boolean so the adviser is told what to
     * fix instead of finding a button greyed out with no explanation.
     *
     * The general average is the figure of record now — it is typed by the
     * adviser or imported from the school's own computed term results, rather
     * than derived from per-learning-area ratings. Nothing here can check its
     * arithmetic, so what it checks instead is that the figure is present, in
     * range, and not contradicted by the action taken beside it.
     *
     * @return array<int, string>
     */
    public function submissionIssues(): array
    {
        $issues = [];

        if ($this->general_average === null) {
            $issues[] = 'A general average is required for '.$this->termLabel().'.';
        }

        if (blank($this->eosy_result)) {
            $issues[] = 'An action taken is required.';
        }

        /*
         * A deficient result has to name what is deficient. The system can no
         * longer read this off failing marks, so the adviser states it — and
         * is required to, because "Conditionally Promoted" with nothing named
         * tells the next school, and the family, nothing they can act on.
         */
        if (self::resultNeedsBackSubjects($this->eosy_result) && blank($this->back_subjects)) {
            $issues[] = 'Name the learning area(s) needing intervention — a learner recorded as '
                .strtolower(Student::EOSY_LABELS[$this->eosy_result] ?? 'conditionally promoted or retained')
                .' must say which areas are deficient.';
        }

        /*
         * The one arithmetic check still possible: an average at or above the
         * passing mark recorded as Retained, or one below it recorded as
         * Promoted, is a contradiction worth explaining. Compared by pass/fail
         * class rather than exact wording, so Promoted-versus-Completer at an
         * exit grade is not treated as a departure — both are true there.
         */
        if ($this->departsFromAverage() && blank($this->remarks)) {
            $issues[] = 'A general average of '.rtrim(rtrim((string) $this->general_average, '0'), '.')
                .' does not usually give '.strtolower((string) $this->resultLabel())
                .'. Explain the decision in the remarks.';
        }

        return $issues;
    }

    /**
     * Whether the action taken disagrees with what the average alone suggests.
     *
     * Only fires on a genuine pass/fail contradiction. A school legitimately
     * promotes a learner who made up a deficiency in remediation this system
     * never saw, so this asks for a remark rather than refusing — but it does
     * ask, because an unexplained contradiction on a permanent record is worse
     * than a sentence of explanation.
     */
    public function departsFromAverage(): bool
    {
        if ($this->general_average === null || blank($this->eosy_result)) {
            return false;
        }

        $passing = (float) config('mmsc.adviser.passing_average', 75);
        $passed = (float) $this->general_average >= $passing;

        $resultIsPass = in_array($this->eosy_result, [
            Student::EOSY_PROMOTED,
            Student::EOSY_COMPLETER,
        ], true);

        return $passed !== $resultIsPass;
    }

    /**
     * What the average alone points at, as a suggestion the adviser confirms or
     * departs from. Never applied automatically — the adviser records the
     * action taken, and this only says what the figure indicates.
     */
    public function suggestedResult(): ?string
    {
        if ($this->general_average === null) {
            return null;
        }

        $passing = (float) config('mmsc.adviser.passing_average', 75);

        if ((float) $this->general_average >= $passing) {
            return self::isCompleterGrade($this->student?->grade_level)
                ? Student::EOSY_COMPLETER
                : Student::EOSY_PROMOTED;
        }

        return Student::EOSY_CONDITIONALLY_PROMOTED;
    }

    public function suggestedLabel(): ?string
    {
        $suggested = $this->suggestedResult();

        return $suggested === null ? null : (Student::EOSY_LABELS[$suggested] ?? null);
    }

    public function canSubmit(): bool
    {
        return $this->submissionIssues() === [];
    }

    /* ------------------------------------------------------------------
     | Policy, read from config — never hard-coded here
     |----------------------------------------------------------------- */

    /**
     * The honors bands the school currently recognises, highest first.
     *
     * @return array<int, array{key: string, label: string, min: float}>
     */
    public static function honorsBands(): array
    {
        return collect(config('mmsc.adviser.honors', []))
            ->map(fn (array $band) => [
                'key' => $band['key'],
                'label' => $band['label'],
                'min' => (float) $band['min'],
            ])
            ->sortByDesc('min')
            ->values()
            ->all();
    }

    public static function honorsLabelFor(?string $key): ?string
    {
        if (blank($key)) {
            return null;
        }

        return collect(self::honorsBands())->firstWhere('key', $key)['label'] ?? null;
    }

    /**
     * Which end-of-year results may be recorded for a learner at this grade.
     *
     * "Completer / Graduated" only exists where a learner actually finishes a
     * level. Offering it everywhere would let a Grade 3 learner be graduated;
     * withholding it at Grade 12 would leave no way to say what really happened.
     *
     * @return array<string, string>
     */
    public static function resultOptionsFor(?string $gradeLevel): array
    {
        $options = [
            Student::EOSY_PROMOTED => Student::EOSY_LABELS[Student::EOSY_PROMOTED],
            Student::EOSY_CONDITIONALLY_PROMOTED => Student::EOSY_LABELS[Student::EOSY_CONDITIONALLY_PROMOTED],
            Student::EOSY_RETAINED => Student::EOSY_LABELS[Student::EOSY_RETAINED],
        ];

        if (self::isCompleterGrade($gradeLevel)) {
            $options[Student::EOSY_COMPLETER] = Student::EOSY_LABELS[Student::EOSY_COMPLETER];
        }

        return $options;
    }

    public static function isCompleterGrade(?string $gradeLevel): bool
    {
        return in_array($gradeLevel, (array) config('mmsc.adviser.completer_grades', []), true);
    }

    /** A result carrying a deficiency the adviser has to name. */
    public static function resultNeedsBackSubjects(?string $result): bool
    {
        return in_array($result, [
            Student::EOSY_CONDITIONALLY_PROMOTED,
            Student::EOSY_RETAINED,
        ], true);
    }

    /**
     * Whether a recommended honor stands up against the school's criteria.
     *
     * Three outcomes rather than a yes/no, because an average a fraction below
     * a band is not the same as one nowhere near it. A school's honors policy
     * weighs conduct and attendance alongside the average, so a near miss is a
     * decision for a person — the system flags it For Review and says why,
     * rather than refusing on arithmetic it does not have the whole picture for.
     *
     * Recomputed at submit from the config rather than trusted from the form:
     * the adviser proposes, the criteria decide, an approver confirms.
     *
     * @return array{eligibility: string, note: string|null, suggested: string|null}
     */
    public static function evaluateHonors(?string $honors, ?string $result, float|string|null $average): array
    {
        $average = $average === null ? null : (float) $average;
        $suggested = self::suggestHonors($result, $average);

        if (blank($honors)) {
            return [
                'eligibility' => null,
                'note' => null,
                'suggested' => $suggested,
            ];
        }

        $allowed = (array) config('mmsc.adviser.honors_requires_result', ['promoted']);

        if (! in_array($result, $allowed, true)) {
            return [
                'eligibility' => self::HONORS_NOT_QUALIFIED,
                'note' => 'Not Qualified — academic honors are only open to a '
                    .strtolower(Student::EOSY_LABELS[Student::EOSY_PROMOTED]).' learner under the school\'s criteria.',
                'suggested' => $suggested,
            ];
        }

        $band = collect(self::honorsBands())->firstWhere('key', $honors);

        if ($band === null) {
            return [
                'eligibility' => self::HONORS_FOR_REVIEW,
                'note' => 'For Review — this honor is not one of the school\'s configured bands.',
                'suggested' => $suggested,
            ];
        }

        if ($average === null) {
            return [
                'eligibility' => self::HONORS_FOR_REVIEW,
                'note' => 'For Review — no general average recorded to check against '.$band['label'].'.',
                'suggested' => $suggested,
            ];
        }

        if ($average >= $band['min']) {
            return [
                'eligibility' => self::HONORS_QUALIFIED,
                'note' => 'Qualified — '.number_format($average, 2).' meets the '
                    .number_format($band['min'], 2).' criterion for '.$band['label'].'.',
                'suggested' => $suggested,
            ];
        }

        $margin = (float) config('mmsc.adviser.honors_review_margin', 0.5);

        if ($average >= $band['min'] - $margin) {
            return [
                'eligibility' => self::HONORS_FOR_REVIEW,
                'note' => 'For Review — '.number_format($average, 2).' is just short of the '
                    .number_format($band['min'], 2).' criterion for '.$band['label']
                    .'. Referred for a decision rather than refused automatically.',
                'suggested' => $suggested,
            ];
        }

        return [
            'eligibility' => self::HONORS_NOT_QUALIFIED,
            'note' => 'Not Qualified — '.number_format($average, 2).' does not meet the '
                .number_format($band['min'], 2).' criterion for '.$band['label'].'.',
            'suggested' => $suggested,
        ];
    }

    /** The band this average would reach on its own, for the adviser's guidance. */
    public static function suggestHonors(?string $result, ?float $average): ?string
    {
        if ($average === null) {
            return null;
        }

        if (! in_array($result, (array) config('mmsc.adviser.honors_requires_result', ['promoted']), true)) {
            return null;
        }

        foreach (self::honorsBands() as $band) {
            if ($average >= $band['min']) {
                return $band['key'];
            }
        }

        return null;
    }
}
