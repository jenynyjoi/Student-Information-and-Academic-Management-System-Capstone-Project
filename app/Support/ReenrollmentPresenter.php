<?php

namespace App\Support;

use App\Models\EnrollmentCandidate;
use App\Models\Student;
use App\Models\StudentClearance;

/**
 * What a family sees about coming back next year.
 *
 * **ELIGIBILITY AND CLEARANCE ARE SHOWN TOGETHER AND GATE DIFFERENT THINGS.**
 * A learner promoted with ₱2,400 outstanding is academically eligible and
 * administratively blocked, and the screen says both. What it must never do is
 * collapse them: an unpaid balance is not a reason to tell a family their child
 * was not promoted, and a promotion is not a reason to let an enrollment
 * through unpaid. So intent can be confirmed while a balance stands — the
 * family is telling the school they are returning, not settling an account —
 * and it is the Registrar's *finalization* that reads clearance.
 *
 * **THE FAMILY GETS A RESULT, NOT THE DEPARTMENT'S RECORDS.** Each office's
 * line here is a status plus, at most, a sanitised one-liner about the family's
 * own obligation. Guidance in particular carries **no reason at all** to this
 * screen: a family does not need a case reference to understand that Guidance
 * has not signed yet, and the whole point of the confidentiality boundary is
 * that counseling context does not travel. This is deliberately narrower than
 * {@see FamilyPortalPresenter::clearance()}, which passes each office's own
 * administrative reason through — that is the right call on a clearance screen
 * the family opened on purpose, and the wrong one on a re-enrollment wizard.
 */
final class ReenrollmentPresenter
{
    /**
     * Which offices may describe their hold to the family, and in whose words.
     *
     * An office not listed here shows its status and nothing more. Money the
     * family owes is theirs to know about; anything else is the office's.
     */
    private const FAMILY_SAFE_DETAIL = [
        'accounting' => 'Outstanding school account balance',
        'library' => 'Library accountability pending',
        'canteen' => 'Canteen account balance due',
    ];

    /**
     * @return array<string, mixed>|null null when the year-end pass has not
     *                                   reached this learner yet — there is nothing to show, and an
     *                                   invented "coming soon" would be worse than silence.
     */
    public static function for(Student $student): ?array
    {
        $candidate = EnrollmentCandidate::query()
            ->where('student_id', $student->id)
            ->whereNotIn('status', [EnrollmentCandidate::CANCELLED])
            ->latest('id')
            ->first();

        if ($candidate === null) {
            return null;
        }

        $clearance = self::clearance($student);
        $color = $candidate->statusColor();

        return [
            'id' => $candidate->id,
            'status' => $candidate->status,
            'status_label' => $candidate->statusLabel(),
            'status_bg' => $color['bg'],
            'status_fg' => $color['fg'],

            'from_academic_year' => $candidate->from_academic_year,
            'to_academic_year' => $candidate->to_academic_year,
            'from_grade_level' => $candidate->from_grade_level,
            'to_grade_level' => $candidate->to_grade_level,
            'destination' => $candidate->destinationLabel(),

            // The academic fact, stated plainly and never qualified by money.
            'outcome' => Student::EOSY_LABELS[$candidate->outcome] ?? $candidate->outcome,

            /*
             * Senior High streams by track and strand and the family chooses.
             * Offered only where the rollover flagged it — everybody else
             * carries their strand forward and is never asked.
             */
            'needs_strand_choice' => $candidate->needs_strand_choice,
            'strand' => $candidate->strand,
            'track' => $candidate->track,
            'strand_options' => $candidate->needs_strand_choice ? self::strandOptions() : [],

            'can_confirm' => $candidate->status === EnrollmentCandidate::CANDIDATE,
            'confirmed_at' => $candidate->intent_confirmed_at?->format('M j, Y'),
            'decline_reason' => $candidate->decline_reason,

            'clearance' => $clearance,

            /*
             * What the family is waiting on, in one line. Intent first, because
             * that is the only step that is theirs; clearance after, because
             * that is a matter for the offices and the school will chase it.
             */
            'next_step' => self::nextStep($candidate, $clearance),
        ];
    }

    /**
     * The seven offices as a family should read them.
     *
     * @return array<string, mixed>
     */
    private static function clearance(Student $student): array
    {
        $rows = $student->clearances->where('academic_year', $student->academic_year);

        $offices = collect(StudentClearance::departments())
            ->map(function (string $label, string $key) use ($rows) {
                $row = $rows->firstWhere('department', $key);
                $status = $row?->status ?? StudentClearance::PENDING;
                $held = $status === StudentClearance::UNCLEARED;

                return [
                    'key' => $key,
                    'label' => $label,
                    'status' => $status,
                    'cleared' => $status === StudentClearance::CLEARED,
                    'status_label' => match ($status) {
                        StudentClearance::CLEARED => 'Cleared',
                        StudentClearance::UNCLEARED => 'Action needed',
                        default => 'Awaiting sign-off',
                    },

                    // Sanitised, and only for the offices whose hold is about
                    // the family's own money. Guidance never reaches here.
                    'detail' => $held ? (self::FAMILY_SAFE_DETAIL[$key] ?? null) : null,

                    'bg' => match ($status) {
                        StudentClearance::CLEARED => '#dcfce7',
                        StudentClearance::UNCLEARED => '#fee2e2',
                        default => '#f1f5f9',
                    },
                    'fg' => match ($status) {
                        StudentClearance::CLEARED => '#15803d',
                        StudentClearance::UNCLEARED => '#b91c1c',
                        default => '#64748b',
                    },
                ];
            })
            ->values()
            ->all();

        $held = array_values(array_filter($offices, fn (array $o) => $o['status'] === StudentClearance::UNCLEARED));

        return [
            'offices' => $offices,
            'cleared_count' => count(array_filter($offices, fn (array $o) => $o['cleared'])),
            'total' => count($offices),
            'complete' => $held === [] && count(array_filter($offices, fn (array $o) => $o['cleared'])) === count($offices),
            'held' => $held,
            'has_holds' => $held !== [],
        ];
    }

    /**
     * @param  array<string, mixed>  $clearance
     * @return array<string, string>
     */
    private static function nextStep(EnrollmentCandidate $candidate, array $clearance): array
    {
        if ($candidate->status === EnrollmentCandidate::ENROLLED) {
            return ['key' => 'done', 'label' => 'Enrolled for '.$candidate->to_academic_year];
        }

        if ($candidate->status === EnrollmentCandidate::DECLINED) {
            return ['key' => 'declined', 'label' => 'You told us this learner is not returning'];
        }

        if ($candidate->status === EnrollmentCandidate::CANDIDATE) {
            return ['key' => 'confirm', 'label' => 'Confirm whether your child is returning next school year'];
        }

        if ($candidate->needs_strand_choice && blank($candidate->strand)) {
            return ['key' => 'strand', 'label' => 'Choose a Senior High track and strand'];
        }

        if ($clearance['has_holds']) {
            return ['key' => 'clearance', 'label' => 'Settle the outstanding items below, then the school will complete your enrollment'];
        }

        return ['key' => 'registrar', 'label' => 'Nothing further from you — the Registrar will complete the enrollment'];
    }

    /**
     * MMSC's Senior High strands, from the same source the admission form and
     * sectioning read, so a family is never offered a strand no section exists
     * for.
     *
     * @return array<int, array<string, string>>
     */
    public static function strandOptions(): array
    {
        return collect(Strand::codes())
            ->map(fn (string $code) => ['value' => $code, 'label' => $code.' — '.Strand::fullName($code)])
            ->values()
            ->all();
    }
}
