<?php

namespace App\Support;

use App\Models\Student;
use App\Models\StudentReportCard;
use App\Models\StudentSubjectGrade;
use Illuminate\Support\Collection;

/**
 * One learner's final grades for one academic cycle, and everything the school
 * derives from them.
 *
 * THE GENERAL AVERAGE IS COMPUTED HERE AND TYPED NOWHERE. Before this class
 * existed the adviser typed a general average straight onto the report card,
 * which meant the school's promotion decisions rested on a figure with no
 * subject grades behind it: nothing to check the arithmetic against, no way to
 * see which learning area a learner actually failed, and no trace of what a
 * subject teacher submitted. The card's average is now derived from
 * {@see StudentSubjectGrade} rows and the encoding form no longer accepts one.
 * If an average is wrong, the subject grade behind it is wrong — and that is
 * where it is corrected.
 *
 * A PARTIAL AVERAGE IS NOT AN AVERAGE. It is null until every configured
 * learning area carries a rating. Averaging the six subjects that are in while
 * two are outstanding produces a plausible number that is not the learner's
 * general average, and a plausible wrong number is worse than a blank — it is
 * the one a Registrar would accept without looking.
 *
 * EQUAL WEIGHT, NO UNITS. Every learning area counts once. MMSC does not carry
 * credit units and nothing here should invent a weighting the school has not
 * approved.
 *
 * THE ACTION TAKEN IS SUGGESTED, NEVER DECIDED. {@see suggestedResult()} reads
 * the failures and proposes an outcome; the adviser confirms it and must say
 * why when they depart from it. Promotion weighs remediation, attendance and
 * the school's own judgement, none of which this system holds — the same reason
 * honors eligibility refers a near miss For Review instead of refusing it.
 */
final class GradeSheet
{
    /** @param  Collection<int, StudentSubjectGrade>  $rows */
    private function __construct(
        public readonly Student $student,
        public readonly string $academicYear,
        public readonly string $term,
        private readonly Collection $rows,
    ) {}

    public static function for(Student $student, ?string $academicYear = null, ?string $term = null): self
    {
        $academicYear ??= $student->academic_year ?: (string) config('mmsc.academic_year');
        $term ??= AcademicTerm::currentFor($student->grade_level);

        $rows = StudentSubjectGrade::query()
            ->where('student_id', $student->id)
            ->where('academic_year', $academicYear)
            ->where('term', $term)
            ->get();

        return new self($student, $academicYear, $term, $rows);
    }

    /**
     * Built from rows already in memory.
     *
     * The presenter renders a whole roster and a Senior High learner has three
     * cycles; loading each sheet on its own would be a query per learner per
     * cycle. The caller loads once and slices.
     *
     * @param  Collection<int, StudentSubjectGrade>  $rows
     */
    public static function fromRows(Student $student, string $academicYear, string $term, Collection $rows): self
    {
        return new self($student, $academicYear, $term, $rows->where('term', $term)->values());
    }

    /** The card this sheet belongs under, when one exists. */
    public static function forCard(StudentReportCard $card): self
    {
        return self::for($card->student, $card->academic_year, $card->term);
    }

    /* ------------------------------------------------------------------
     | The subjects
     |----------------------------------------------------------------- */

    /** Whether the school has told the system what this cycle teaches at all. */
    public function isConfigured(): bool
    {
        return $this->catalog() !== [];
    }

    public function unconfiguredNotice(): string
    {
        return Curriculum::unconfiguredNotice($this->student->grade_level, $this->student->strand, $this->term);
    }

    /**
     * The catalog for this cycle merged with whatever has been encoded.
     *
     * Driven by the catalog, not by the stored rows: a learning area nobody has
     * touched has to appear as an empty line, or the adviser cannot see what is
     * still owed. A stored row whose subject has since left the curriculum is
     * appended at the end and marked, rather than dropped — the grade was
     * awarded and deleting it silently is not the system's call.
     *
     * @return array<int, array<string, mixed>>
     */
    public function subjects(): array
    {
        $encoded = $this->rows->keyBy('subject_code');
        $out = [];

        foreach ($this->catalog() as $subject) {
            $row = $encoded->get($subject['code']);

            $out[] = $this->line($subject['code'], $subject['name'], $row, $subject['source'], false);
            $encoded->forget($subject['code']);
        }

        foreach ($encoded as $row) {
            $out[] = $this->line($row->subject_code, $row->subject_name, $row, 'retired', true);
        }

        return $out;
    }

    /** @return array<int, array<string, mixed>> */
    private function line(string $code, string $name, ?StudentSubjectGrade $row, string $source, bool $retired): array
    {
        $grade = $row?->final_grade === null ? null : (float) $row->final_grade;

        return [
            'code' => $code,
            'name' => $name,
            'source' => $source,
            'grade' => $grade,
            'encoded' => $grade !== null,
            'passing' => $grade === null ? null : $grade >= Curriculum::passingGrade(),
            'remarks' => $row?->remarks,
            'entry_source' => $row?->source,
            'encoded_at' => $row?->encoded_at?->format('M d, Y'),

            // A learning area the school has since dropped, whose grade is kept
            // because it was really awarded. Shown apart and never counted.
            'retired' => $retired,
        ];
    }

    /** @return array<int, array{code: string, name: string, source: string}> */
    private function catalog(): array
    {
        return Curriculum::subjects($this->student->grade_level, $this->student->strand, $this->term);
    }

    /* ------------------------------------------------------------------
     | What the grades add up to
     |----------------------------------------------------------------- */

    /** @return array<int, array<string, mixed>> */
    public function counted(): array
    {
        return array_values(array_filter($this->subjects(), fn (array $s) => ! $s['retired']));
    }

    public function total(): int
    {
        return count($this->counted());
    }

    public function encodedCount(): int
    {
        return count(array_filter($this->counted(), fn (array $s) => $s['encoded']));
    }

    /** Every configured learning area carries a rating. */
    public function isComplete(): bool
    {
        return $this->isConfigured() && $this->encodedCount() === $this->total();
    }

    /**
     * The learning areas still owed, by name.
     *
     * @return array<int, string>
     */
    public function missing(): array
    {
        return array_values(array_map(
            fn (array $s) => $s['name'],
            array_filter($this->counted(), fn (array $s) => ! $s['encoded']),
        ));
    }

    /**
     * The general average, or null while anything is outstanding.
     *
     * Equal weight across every learning area, rounded to the school's
     * configured precision. Null is a real answer and every caller has to
     * handle it: it means the cycle is not finished being encoded.
     */
    public function generalAverage(): ?float
    {
        if (! $this->isComplete()) {
            return null;
        }

        $grades = array_map(fn (array $s) => $s['grade'], $this->counted());

        return round(array_sum($grades) / count($grades), Curriculum::decimals());
    }

    /**
     * The learning areas below the passing mark, by name.
     *
     * @return array<int, string>
     */
    public function failedSubjects(): array
    {
        return array_values(array_map(
            fn (array $s) => $s['name'],
            array_filter($this->counted(), fn (array $s) => $s['encoded'] && ! $s['passing']),
        ));
    }

    /**
     * The card's `back_subjects` line, derived rather than typed.
     *
     * Which subjects a learner is deficient in is a fact the grades already
     * state; asking the adviser to retype it invites a list that disagrees with
     * the marks beside it.
     */
    public function backSubjectsLine(): ?string
    {
        $failed = $this->failedSubjects();

        return $failed === [] ? null : implode(', ', $failed);
    }

    /* ------------------------------------------------------------------
     | What the grades suggest, and why
     |----------------------------------------------------------------- */

    /**
     * The outcome the grades point at, or null while the cycle is incomplete.
     *
     * Completer / Graduated is suggested only where the learner is finishing a
     * level and passed everything — at Grade 6, 10 and 12 "Promoted" would be
     * the wrong word for what happened.
     */
    public function suggestedResult(): ?string
    {
        if (! $this->isComplete()) {
            return null;
        }

        $failed = count($this->failedSubjects());

        if ($failed === 0) {
            return StudentReportCard::isCompleterGrade($this->student->grade_level)
                ? Student::EOSY_COMPLETER
                : Student::EOSY_PROMOTED;
        }

        return $failed <= Curriculum::conditionalMaxFailed()
            ? Student::EOSY_CONDITIONALLY_PROMOTED
            : Student::EOSY_RETAINED;
    }

    public function suggestedLabel(): ?string
    {
        $suggested = $this->suggestedResult();

        return $suggested === null ? null : (Student::EOSY_LABELS[$suggested] ?? $suggested);
    }

    /** The sentence explaining that suggestion, for the adviser to weigh. */
    public function suggestionNote(): ?string
    {
        $suggested = $this->suggestedResult();

        if ($suggested === null) {
            return null;
        }

        $failed = $this->failedSubjects();
        $label = Student::EOSY_LABELS[$suggested] ?? $suggested;
        $average = number_format((float) $this->generalAverage(), Curriculum::decimals());
        $mark = number_format(Curriculum::passingGrade(), 0);

        if ($failed === []) {
            return $label.' — general average '.$average.', no learning area below '.$mark.'.';
        }

        return $label.' — general average '.$average.', '.count($failed).' learning area'
            .(count($failed) === 1 ? '' : 's').' below '.$mark.': '.implode(', ', $failed).'.';
    }

    /**
     * Whether the adviser's chosen result contradicts what the grades show.
     *
     * Not a refusal. A school legitimately promotes a learner who made up a
     * deficiency in remediation this system never saw — but it should be said
     * out loud and recorded, so the encoding form asks for a remark rather than
     * letting the record quietly contradict itself.
     *
     * COMPARED BY WHETHER THE LEARNER PASSED, NOT BY THE EXACT WORD, and the
     * difference matters at every exit grade. A Grade 10 learner who passed
     * everything is suggested "Completer / Graduated", but recording them as
     * "Promoted" is not a disagreement about their marks — they did complete
     * Junior High and they are moving up, and both words are true. Demanding a
     * written justification there would train advisers to type something into
     * the remarks box to get past a dialog, which is exactly how the box stops
     * meaning anything by the time a real contradiction turns up.
     *
     * What is a real contradiction is the pass/fail class differing: a clean
     * sheet recorded as Retained, or a learner with failed learning areas
     * recorded as Promoted. That is the one this asks about.
     */
    public function departsFromSuggestion(?string $chosen): bool
    {
        $suggested = $this->suggestedResult();

        if ($suggested === null || blank($chosen)) {
            return false;
        }

        return self::deficiencyClass($chosen) !== self::deficiencyClass($suggested);
    }

    /** Whether a result says the learner passed the cycle's work or did not. */
    private static function deficiencyClass(string $result): string
    {
        return StudentReportCard::resultNeedsBackSubjects($result) ? 'deficient' : 'clean';
    }

    /* ------------------------------------------------------------------
     | Readiness — what the promotion screen asks
     |----------------------------------------------------------------- */

    public const NOT_CONFIGURED = 'not_configured';

    public const INCOMPLETE = 'incomplete';

    public const READY = 'ready';

    public function readiness(): string
    {
        if (! $this->isConfigured()) {
            return self::NOT_CONFIGURED;
        }

        return $this->isComplete() ? self::READY : self::INCOMPLETE;
    }

    /** The one-line answer to "can this learner be promoted yet?". */
    public function readinessLabel(): string
    {
        return match ($this->readiness()) {
            self::NOT_CONFIGURED => 'No learning areas set up',
            self::READY => 'Ready',
            default => $this->encodedCount().' of '.$this->total().' encoded',
        };
    }

    /**
     * Everything blocking submission that comes from the grades.
     *
     * A list rather than a boolean, so the adviser is told which learning areas
     * are outstanding instead of finding a button greyed out.
     *
     * @return array<int, string>
     */
    public function submissionIssues(): array
    {
        if (! $this->isConfigured()) {
            return [$this->unconfiguredNotice()];
        }

        $missing = $this->missing();

        if ($missing === []) {
            return [];
        }

        return [
            count($missing) === 1
                ? 'No final grade recorded for '.$missing[0].'.'
                : 'No final grade recorded for '.count($missing).' learning areas: '.implode(', ', $missing).'.',
        ];
    }

    /* ------------------------------------------------------------------ */

    /**
     * The whole sheet as the portal reads it.
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'term' => $this->term,
            'term_label' => AcademicTerm::label($this->term),
            'configured' => $this->isConfigured(),
            'notice' => $this->isConfigured() ? null : $this->unconfiguredNotice(),

            'subjects' => $this->subjects(),
            'total' => $this->total(),
            'encoded' => $this->encodedCount(),
            'missing' => $this->missing(),
            'complete' => $this->isComplete(),

            'general_average' => $this->generalAverage(),
            'failed' => $this->failedSubjects(),
            'back_subjects' => $this->backSubjectsLine(),

            'suggested_result' => $this->suggestedResult(),
            'suggested_label' => ($r = $this->suggestedResult()) ? (Student::EOSY_LABELS[$r] ?? $r) : null,
            'suggestion_note' => $this->suggestionNote(),

            'readiness' => $this->readiness(),
            'readiness_label' => $this->readinessLabel(),
            'issues' => $this->submissionIssues(),

            'passing_grade' => Curriculum::passingGrade(),
            'min_grade' => Curriculum::minGrade(),
            'max_grade' => Curriculum::maxGrade(),
        ];
    }
}
