<?php

namespace App\Support;

use App\Models\DocumentRequest;
use App\Models\GuidanceCase;
use App\Models\GuidanceRequirement;
use App\Models\GuidanceSession;
use App\Models\Student;
use App\Models\StudentClearance;
use Illuminate\Support\Collection;

/**
 * Everything the Guidance Office sees.
 *
 * **This is the only place in the application that reads
 * `guidance_sessions.confidential_notes`.** Every other presenter — the
 * Registrar's, the family's, the document queue's — builds its Guidance line
 * from {@see GuidanceClearance::state()}, which sources its wording from
 * administrative fields written for that purpose.
 *
 * If a future screen needs session data outside this office, reach for
 * {@see GuidanceSession::administrativeSummary()} rather than the model, and
 * keep the notes here.
 */
final class GuidancePortalPresenter
{
    /** @return array<string, mixed> */
    public static function payload(string $academicYear): array
    {
        $students = Student::query()
            ->with([
                'section',
                'clearances.updatedBy',
                'guidanceCases.counselor',
                'guidanceRequirements',
                'guidanceSessions.counselor',
                'withdrawals',
            ])
            ->where('academic_year', $academicYear)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $rows = $students->map(fn (Student $s) => self::learner($s));

        return [
            'academic_year' => $academicYear,
            'learners' => $rows->values()->all(),
            'cases' => self::cases($students),
            'sessions' => self::sessions($students),
            'exit_queue' => self::exitQueue($students),
            'good_moral' => self::goodMoralQueue($students),
            'stats' => self::stats($students, $rows),
            'options' => [
                'case_categories' => array_values((array) config('mmsc.guidance.case_categories', [])),
                'session_types' => array_values((array) config('mmsc.guidance.session_types', [])),
                'override_reasons' => array_values((array) config('mmsc.guidance.override_reasons', [])),
                'requirement_kinds' => collect(GuidanceRequirement::KIND_LABELS)
                    ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                    ->values()->all(),
                'case_statuses' => collect(GuidanceCase::STATUS_LABELS)
                    ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                    ->values()->all(),
                'impacts' => collect(GuidanceCase::IMPACT_LABELS)
                    ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                    ->values()->all(),
            ],

            // The three policy switches, surfaced so the UI can explain itself
            // rather than silently behaving differently between schools.
            'policy' => [
                'require_no_open_case' => (bool) config('mmsc.guidance.require_no_open_case', true),
                'require_exit_interview' => (bool) config('mmsc.guidance.require_exit_interview', true),
                'require_override_reason' => (bool) config('mmsc.guidance.require_override_reason', true),
            ],

            // Named so the counselor can see their sign-off is one of several.
            'offices' => collect(StudentClearance::departments())
                ->map(fn (string $label, string $key) => ['key' => $key, 'label' => $label])
                ->values()->all(),
        ];
    }

    /* ------------------------------------------------------------------
     | Learners
     |----------------------------------------------------------------- */

    /** @return array<string, mixed> */
    private static function learner(Student $student): array
    {
        $clearance = GuidanceClearance::state($student);

        $service = $student->guidanceRequirements
            ->where('kind', GuidanceRequirement::COMMUNITY_SERVICE)
            ->filter(fn (GuidanceRequirement $r) => $r->hasHours());

        $lastSession = $student->guidanceSessions->sortByDesc('session_date')->first();

        return [
            'id' => $student->id,
            'name' => $student->fullName(),
            'initials' => self::initials($student),
            'student_no' => $student->student_no,
            'lrn' => $student->lrn,
            'level' => $student->section?->displayName() ?? $student->grade_level,
            'grade_level' => $student->grade_level,
            'strand' => $student->strand,
            'enrollment_status' => $student->statusLabel(),
            'student_status' => $student->studentStatusLabel(),
            'departed' => $student->hasLeft(),

            'clearance' => $clearance,

            // Counted rather than stored, and counted only over cases that
            // actually bear on clearance — a routine counseling file is not a
            // number the counselor should be chasing down.
            'open_cases' => $student->guidanceCases->filter(fn (GuidanceCase $c) => $c->isOutstanding())->count(),
            'blocking_cases' => $student->guidanceCases->filter(fn (GuidanceCase $c) => $c->blocksClearance())->count(),

            'service' => $service->isEmpty() ? null : [
                'assigned' => (int) $service->sum('assigned_hours'),
                'rendered' => (int) $service->sum('rendered_hours'),
                'owed' => (int) $service->sum(fn (GuidanceRequirement $r) => $r->hoursOwed()),
            ],

            'requirements' => $student->guidanceRequirements
                ->map(fn (GuidanceRequirement $r) => self::requirement($r))
                ->values()->all(),

            'last_session' => $lastSession?->session_date?->format('M d, Y'),
            'session_count' => $student->guidanceSessions->count(),
        ];
    }

    /** @return array<string, mixed> */
    private static function requirement(GuidanceRequirement $r): array
    {
        return [
            'id' => $r->id,
            'kind' => $r->kind,
            'kind_label' => $r->kindLabel(),
            'title' => $r->title,
            'status' => $r->status,
            'status_label' => $r->statusLabel(),
            'status_bg' => $r->statusColor()['bg'],
            'status_fg' => $r->statusColor()['fg'],
            'assigned_hours' => $r->assigned_hours,
            'rendered_hours' => $r->rendered_hours,
            'hours_owed' => $r->hoursOwed(),
            'has_hours' => $r->hasHours(),
            'due_at' => $r->due_at?->format('M d, Y'),
            'completed_at' => $r->completed_at?->format('M d, Y'),
            'remarks' => $r->remarks,
            'outstanding' => $r->isOutstanding() || ($r->hasHours() && $r->hoursOwed() > 0),
        ];
    }

    /* ------------------------------------------------------------------
     | Casework
     |----------------------------------------------------------------- */

    /**
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function cases(Collection $students): array
    {
        return $students
            ->flatMap(fn (Student $s) => $s->guidanceCases->map(fn (GuidanceCase $c) => [
                'id' => $c->id,
                'case_no' => $c->case_no,
                'student_id' => $s->id,
                'student' => $s->fullName(),
                'level' => $s->section?->displayName() ?? $s->grade_level,
                'category' => $c->category,
                'incident' => $c->incident,
                'referred_by' => $c->referred_by,
                'counselor' => $c->counselor?->name,
                'filed' => $c->opened_at?->format('M d, Y'),
                'status' => $c->status,
                'status_label' => $c->statusLabel(),
                'status_bg' => $c->statusColor()['bg'],
                'status_fg' => $c->statusColor()['fg'],
                'impact' => $c->clearance_impact,
                'impact_label' => $c->impactLabel(),
                'impact_bg' => $c->impactColor()['bg'],
                'impact_fg' => $c->impactColor()['fg'],
                'hold_reason' => $c->hold_reason,
                'blocks' => $c->blocksClearance(),
                'outstanding' => $c->isOutstanding(),
            ]))
            ->sortByDesc('case_no')
            ->values()
            ->all();
    }

    /**
     * The counseling log — **the one payload carrying `confidential_notes`.**
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function sessions(Collection $students): array
    {
        return $students
            ->flatMap(fn (Student $s) => $s->guidanceSessions->map(fn (GuidanceSession $x) => [
                'id' => $x->id,
                'student_id' => $s->id,
                'student' => $s->fullName(),
                'level' => $s->section?->displayName() ?? $s->grade_level,
                'type' => $x->session_type,
                'date' => $x->session_date?->format('M d, Y'),
                'date_raw' => $x->session_date?->toDateString(),
                'counselor' => $x->counselor?->name,
                'classification' => $x->service_classification,
                'follow_up_required' => (bool) $x->follow_up_required,
                'next_action_at' => $x->next_action_at?->format('M d, Y'),
                'case_no' => $x->case?->case_no,

                // Guidance-only. Never copy this key into another payload.
                'confidential_notes' => $x->confidential_notes,
            ]))
            ->sortByDesc('date_raw')
            ->values()
            ->all();
    }

    /* ------------------------------------------------------------------
     | Queues
     |----------------------------------------------------------------- */

    /**
     * Learners on their way out who owe Guidance an exit interview.
     *
     * A filed withdrawal puts a *task* here. It says nothing about the
     * learner's conduct, and the copy on this screen is careful not to imply
     * otherwise.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function exitQueue(Collection $students): array
    {
        if (! config('mmsc.guidance.require_exit_interview', true)) {
            return [];
        }

        return $students
            ->filter(fn (Student $s) => $s->pendingWithdrawal() !== null)
            ->map(function (Student $s) {
                $withdrawal = $s->pendingWithdrawal();
                $interview = $s->guidanceRequirements
                    ->firstWhere('kind', GuidanceRequirement::EXIT_INTERVIEW);

                return [
                    'student_id' => $s->id,
                    'name' => $s->fullName(),
                    'initials' => self::initials($s),
                    'student_no' => $s->student_no,
                    'level' => $s->section?->displayName() ?? $s->grade_level,
                    'reason' => $withdrawal?->reason,
                    'effective_date' => $withdrawal?->effective_date?->format('M d, Y'),
                    'requirement_id' => $interview?->id,
                    'interview_status' => $interview?->status,
                    'interview_label' => $interview?->statusLabel() ?? 'Not yet raised',
                    'interview_done' => $interview !== null
                        && in_array($interview->status, [GuidanceRequirement::COMPLETED, GuidanceRequirement::WAIVED], true),
                    'clearance' => GuidanceClearance::state($s),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Certificate of Good Moral Character requests waiting on this office.
     *
     * Deliberately **not** a parallel endorsement workflow. `good_moral` is
     * already clearance-gated on Guidance in `mmsc.documents.catalog`, so being
     * endorsed *is* the Guidance clearance row being Cleared. Building a second
     * status alongside it would create two answers to one question and no rule
     * for which wins.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function goodMoralQueue(Collection $students): array
    {
        $byStudent = $students->keyBy('id');

        return DocumentRequest::query()
            ->with('student')
            ->where('document_key', 'good_moral')
            ->whereIn('status', [DocumentRequest::SUBMITTED, DocumentRequest::ON_HOLD, DocumentRequest::PROCESSING])
            ->orderBy('created_at')
            ->get()
            ->map(function (DocumentRequest $request) use ($byStudent) {
                $student = $byStudent->get($request->student_id) ?? $request->student;

                if ($student === null) {
                    return null;
                }

                return [
                    'id' => $request->id,
                    'reference' => $request->reference,
                    'student_id' => $student->id,
                    'name' => $student->fullName(),
                    'level' => $student->section?->displayName() ?? $student->grade_level,
                    'purpose' => $request->purpose,
                    'filed' => $request->created_at?->format('M d, Y'),
                    'status_label' => $request->statusLabel(),
                    'clearance' => GuidanceClearance::state($student),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /* ------------------------------------------------------------------
     | Dashboard
     |----------------------------------------------------------------- */

    /**
     * @param  Collection<int, Student>  $students
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private static function stats(Collection $students, Collection $rows): array
    {
        $active = $rows->reject(fn (array $r) => $r['departed']);

        $openCases = $students->sum(
            fn (Student $s) => $s->guidanceCases->filter(fn (GuidanceCase $c) => $c->isOutstanding())->count()
        );

        $exitDue = self::exitQueue($students);

        return [
            'open_cases' => $openCases,
            'sessions' => $students->sum(fn (Student $s) => $s->guidanceSessions->count()),
            'pending_clearance' => $active->filter(
                fn (array $r) => $r['clearance']['state'] !== GuidanceClearance::STATE_CLEARED
            )->count(),
            'cleared' => $active->filter(
                fn (array $r) => $r['clearance']['state'] === GuidanceClearance::STATE_CLEARED
            )->count(),
            'exit_interviews_due' => collect($exitDue)->reject(fn (array $r) => $r['interview_done'])->count(),
            'active_interventions' => $students->sum(
                fn (Student $s) => $s->guidanceRequirements
                    ->filter(fn (GuidanceRequirement $r) => $r->kind !== GuidanceRequirement::EXIT_INTERVIEW && $r->isOutstanding())
                    ->count()
            ),
            'on_hold' => $active->filter(
                fn (array $r) => $r['clearance']['state'] === GuidanceClearance::STATE_GUIDANCE_HOLD
            )->count(),
            'requirement_due' => $active->filter(
                fn (array $r) => $r['clearance']['state'] === GuidanceClearance::STATE_REQUIREMENT_DUE
            )->count(),
            'total' => $active->count(),
        ];
    }

    private static function initials(Student $student): string
    {
        return mb_strtoupper(
            mb_substr((string) $student->first_name, 0, 1).mb_substr((string) $student->last_name, 0, 1)
        ) ?: '??';
    }
}
