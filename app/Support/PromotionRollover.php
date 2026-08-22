<?php

namespace App\Support;

use App\Models\EnrollmentCandidate;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * What happens to each learner when the school year ends.
 *
 * **PROMOTION IS DECIDED FROM ACADEMIC RESULTS ALONE.** Nothing in this class
 * reads a clearance row, a balance or a library book, and nothing here may
 * start to. A learner who owes ₱2,400 is still Promoted; whether they may
 * *enrol* next year is a separate question answered later, by the Registrar,
 * against live clearance. Wiring an unpaid account into a promotion outcome
 * would turn a financial matter into an academic judgement about a child, which
 * is the single worst thing this pipeline could do.
 *
 * WHAT EACH OUTCOME PRODUCES:
 *
 *   Promoted              a candidacy at the next grade
 *   Retained              a candidacy at the SAME grade — they return, to repeat
 *   Completer (exit)      Grade 12: no candidacy. They graduate and leave; the
 *                         lifecycle fact is `post_school_status`, not a candidacy
 *   Completer (mid)       Grade 6 → 7, Grade 10 → 11. Grade 10 additionally
 *                         needs a track and strand the family has not chosen yet
 *   Conditionally
 *   Promoted              NO candidacy. Their next grade is genuinely unknown
 *                         until remediation resolves, and inventing one would be
 *                         guessing at a child's placement. Reported as an
 *                         exception for the Registrar to resolve, which is
 *                         exactly what a remedial branch is for
 *
 * GRADE 10 IS THE CASE THE WHOLE DESIGN BENDS AROUND. "Grade 10 — St. Dominic"
 * must not roll into "Grade 11 — St. Dominic": Senior High streams by track and
 * strand, the family chooses, and until they do there is no section to name. So
 * the candidacy is created with `needs_strand_choice` and no strand, and
 * {@see EnrollmentCandidate::isReady()} refuses to let it be finalized.
 *
 * THE ROLLOVER IS IDEMPOTENT. Running it twice does not create two candidacies
 * for one learner — it skips anybody who already has a live one. A year-end
 * pass that a Registrar reruns after fixing three results must not duplicate
 * the thirty-seven that were already right.
 */
final class PromotionRollover
{
    /* ---- Why a learner produced no candidacy ---- */

    public const SKIP_GRADUATED = 'graduated';

    public const SKIP_AWAITING_REMEDIAL = 'awaiting_remedial';

    public const SKIP_NO_RESULT = 'no_result';

    public const SKIP_LEFT = 'left';

    public const SKIP_EXISTS = 'already_has_candidate';

    /**
     * The next school year label, e.g. "2026-2027" → "2027-2028".
     *
     * Derived rather than configured: a second config key for next year is one
     * more thing to forget to roll forward, and it can only ever be this.
     */
    public static function nextAcademicYear(string $year): string
    {
        $parts = explode('-', $year);

        if (count($parts) !== 2 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1])) {
            return $year;
        }

        return ((int) $parts[0] + 1).'-'.((int) $parts[1] + 1);
    }

    /**
     * What this learner's EOSY result means for next year, before anything is
     * written.
     *
     * Returns a `skip` reason or the shape of the candidacy to create, so the
     * preview and the commit read the same rule rather than two.
     *
     * @return array<string, mixed>
     */
    public static function evaluate(Student $student): array
    {
        if ($student->hasLeft()) {
            return ['skip' => self::SKIP_LEFT, 'reason' => 'No longer on the active roster ('.$student->studentStatusLabel().')'];
        }

        $outcome = $student->eosy_status;

        if (blank($outcome)) {
            return ['skip' => self::SKIP_NO_RESULT, 'reason' => 'No end-of-year result recorded yet'];
        }

        if ($outcome === Student::EOSY_CONDITIONALLY_PROMOTED) {
            return [
                'skip' => self::SKIP_AWAITING_REMEDIAL,
                'reason' => 'Conditionally Promoted — next grade unknown until remediation resolves',
            ];
        }

        $grade = self::gradeNumber($student->grade_level);

        if ($grade === null) {
            return ['skip' => self::SKIP_NO_RESULT, 'reason' => 'Grade level "'.$student->grade_level.'" is not one this school runs'];
        }

        // Grade 12 is the exit. A completer there graduates; there is no next
        // grade and no candidacy, and the lifecycle fact is recorded as
        // post-school status rather than as a candidacy nobody will act on.
        if ($grade >= 12 && $outcome === Student::EOSY_COMPLETER) {
            return ['skip' => self::SKIP_GRADUATED, 'reason' => 'Completed Grade 12 — graduating'];
        }

        // Retained learners return to the same grade. They are still candidates
        // — a repeat year is an enrollment like any other.
        $nextGrade = $outcome === Student::EOSY_RETAINED
            ? $student->grade_level
            : 'Grade '.($grade + 1);

        // Entering Senior High. The family chooses the track and strand, so the
        // candidacy is created incomplete and says so.
        $entersSenior = AcademicTerm::isTermBased($nextGrade)
            && ! AcademicTerm::isTermBased($student->grade_level);

        return [
            'skip' => null,
            'to_grade_level' => $nextGrade,
            'outcome' => $outcome,
            'needs_strand_choice' => $entersSenior,
            // Everything already in Senior High carries its strand forward
            // unchanged; a learner below it has none to carry.
            'strand' => $entersSenior ? null : $student->strand,
            'track' => $entersSenior ? null : $student->track,
        ];
    }

    /**
     * Run the year-end pass over a roster.
     *
     * `$commit = false` previews: it writes nothing and reports exactly what a
     * commit would do, so the Registrar decides against the same rule the
     * commit applies rather than a summary of it.
     *
     * @param  Collection<int, Student>  $students
     * @return array<string, mixed>
     */
    public static function run($students, string $fromYear, ?User $actor = null, bool $commit = false): array
    {
        $toYear = self::nextAcademicYear($fromYear);

        $created = [];
        $skipped = [];

        /*
         * Loaded once and keyed, never queried per learner. This runs on every
         * Registrar page load as the year-end preview, and a query per learner
         * is a network round trip per learner against Supabase — with a real
         * roster that took the page past PHP's 60-second limit before this was
         * fixed. The same reason RegistrarPortalController computes the onsite
         * recommendation once rather than per queue row.
         */
        $existingByStudent = EnrollmentCandidate::query()
            ->where('to_academic_year', $toYear)
            ->where('status', '!=', EnrollmentCandidate::CANCELLED)
            ->get()
            ->keyBy('student_id');

        foreach ($students as $student) {
            $existing = $existingByStudent->get($student->id);

            if ($existing !== null) {
                $skipped[] = self::skipRow($student, self::SKIP_EXISTS, 'Already has a candidacy for '.$toYear);

                continue;
            }

            $verdict = self::evaluate($student);

            if ($verdict['skip'] !== null) {
                $skipped[] = self::skipRow($student, $verdict['skip'], $verdict['reason']);

                continue;
            }

            $candidate = null;

            if ($commit) {
                $candidate = EnrollmentCandidate::create([
                    'student_id' => $student->id,
                    'from_academic_year' => $fromYear,
                    'to_academic_year' => $toYear,
                    'from_grade_level' => $student->grade_level,
                    'to_grade_level' => $verdict['to_grade_level'],
                    'outcome' => $verdict['outcome'],
                    'needs_strand_choice' => $verdict['needs_strand_choice'],
                    'track' => $verdict['track'],
                    'strand' => $verdict['strand'],
                    'status' => EnrollmentCandidate::CANDIDATE,
                    'created_by' => $actor?->id,
                ]);
            }

            $created[] = [
                // Carried so a run can be recorded and, if it turns out to be
                // corrupted, reversed as data — see App\Models\RolloverRun.
                'candidate_id' => $candidate?->id,
                'student_id' => $student->id,
                'name' => $student->fullName(),
                'from' => $student->grade_level,
                'to' => $verdict['to_grade_level'],
                'outcome' => Student::EOSY_LABELS[$verdict['outcome']] ?? $verdict['outcome'],
                'needs_strand_choice' => $verdict['needs_strand_choice'],
            ];
        }

        return [
            'from_academic_year' => $fromYear,
            'to_academic_year' => $toYear,
            'committed' => $commit,
            'created' => $created,
            'created_count' => count($created),
            'skipped' => $skipped,
            'skipped_count' => count($skipped),
        ];
    }

    /** @return array<string, mixed> */
    private static function skipRow(Student $student, string $skip, string $reason): array
    {
        return [
            'student_id' => $student->id,
            'name' => $student->fullName(),
            'grade' => $student->grade_level,
            'skip' => $skip,
            'reason' => $reason,
        ];
    }

    /** MMSC runs Grade 1 to Grade 12; anything else is not a grade here. */
    public static function gradeNumber(?string $gradeLevel): ?int
    {
        if (blank($gradeLevel)) {
            return null;
        }

        $n = (int) filter_var($gradeLevel, FILTER_SANITIZE_NUMBER_INT);

        return ($n >= 1 && $n <= 12) ? $n : null;
    }
}
