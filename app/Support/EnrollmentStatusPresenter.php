<?php

namespace App\Support;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\DocumentReminder;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * The Registrar's Enrollment Status screen.
 *
 * Two questions, both answered from the `students` table rather than from the
 * admission pipeline: how many learners are Officially versus Temporarily
 * Enrolled, and which of them MMSC is still chasing a document from.
 *
 * The counters are counted, never stored. A learner's status is the fact; a
 * cached tally is a second copy of it that can be wrong, and on this screen
 * being wrong means telling the school it has 418 official enrollees when the
 * roster says otherwise.
 */
final class EnrollmentStatusPresenter
{
    /**
     * {@see payload()}'s shape with no roster behind it — the seed for an
     * Enrollment Status tab nobody has opened yet; see
     * {@see SectioningPresenter::blank()} for why the tab is fetched on first
     * use rather than on every Registrar page load.
     *
     * @return array<string, mixed>
     */
    public static function blank(): array
    {
        return [
            'counts' => ['official' => 0, 'temporary' => 0],
            'rows' => [],
            'filters' => [],
            'grades' => [],
            'due_soon_days' => (int) config('mmsc.admission.document_due_soon_days', 7),
            'auto_reminder_days' => array_values((array) config('mmsc.admission.document_reminder_days', [])),
        ];
    }

    /** @return array<string, mixed> */
    public static function payload(string $academicYear): array
    {
        /*
         * `directDocuments` is eager-loaded even though only import-sourced
         * learners have any: `Student::canBeMadeOfficial()` reads it per
         * learner, and against a remote database a lazy read there costs one
         * ~280ms round trip each — twenty-four of them on this roster, six
         * seconds of the screen's load. Loading an empty relation for the
         * learners who have none costs a single query.
         */
        $students = Student::query()
            ->with(['section', 'application.documents', 'directDocuments'])
            ->where('academic_year', $academicYear)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $rows = self::fulfillmentRows($students);

        return [
            'counts' => [
                'official' => $students->where('enrollment_status', Student::OFFICIALLY_ENROLLED)->count(),
                'temporary' => $students->where('enrollment_status', Student::TEMPORARILY_ENROLLED)->count(),
            ],
            'rows' => $rows,
            'filters' => self::filters($rows),
            'grades' => self::grades($students),
            'due_soon_days' => (int) config('mmsc.admission.document_due_soon_days', 7),
            'auto_reminder_days' => array_values((array) config('mmsc.admission.document_reminder_days', [])),
        ];
    }

    /**
     * One row per outstanding requirement, not per learner: a learner owing two
     * documents has two deadlines and two different states, and collapsing them
     * would hide whichever is the more urgent.
     *
     * @param  Collection<int, Student>  $students
     * @return array<int, array<string, mixed>>
     */
    private static function fulfillmentRows(Collection $students): array
    {
        return $students
            ->filter(fn (Student $student) => $student->isTemporary())
            ->flatMap(function (Student $student) {
                $documents = $student->fulfillmentDocuments();

                // Every fulfillment row shares the learner's conversion gate:
                // one verified document does not unlock a learner who still
                // owes another.
                $unlocked = $student->canBeMadeOfficial();
                $outstanding = $student->outstandingDocuments()->count();

                return $documents->map(fn (AdmissionDocument $doc) => self::row($student, $doc, $unlocked, $outstanding));
            })
            // Most urgent first: settled rows sink, then nearest deadline. One
            // composite key, not an array of closures — `sortBy([fn, fn])` calls
            // each closure as a *comparator* ($a, $b), so key-extracting
            // closures there silently leave the collection in insertion order.
            ->sortBy(fn (array $row) => sprintf(
                '%d-%011d',
                $row['state'] === AdmissionDocument::FULFILLMENT_VERIFIED ? 1 : 0,
                ($row['days_left'] ?? 99999) + 100000,
            ))
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private static function row(Student $student, AdmissionDocument $doc, bool $unlocked, int $outstanding): array
    {
        $application = $student->application;
        $state = $doc->fulfillmentState();
        $color = $doc->fulfillmentColor();
        $reminder = self::lastReminder($doc);

        return [
            'id' => $student->id.'-'.$doc->id,
            'student_id' => $student->id,
            'document_id' => $doc->id,
            'doc_key' => $doc->doc_key,

            'name' => $student->fullName(),
            'student_no' => $student->student_no,
            'lrn' => $student->lrn,
            'grade_level' => $student->grade_level,
            'section' => $student->section?->displayName(),
            'guardian' => StudentText::uppercase($student->guardian_name),
            'guardian_email' => $student->guardian_email,
            'reference_code' => $application?->reference_code,

            'document' => self::documentName($application, $doc->doc_key),
            'state' => $state,
            'state_label' => AdmissionDocument::FULFILLMENT_LABELS[$state],
            'state_bg' => $color['bg'],
            'state_fg' => $color['fg'],

            'deadline' => $doc->to_follow_deadline?->format('M j, Y'),
            'deadline_iso' => $doc->to_follow_deadline?->format('Y-m-d'),
            'deadline_set_at' => $doc->to_follow_deadline_set_at?->format('M j, Y'),
            'days_left' => $doc->daysToDeadline(),
            'deadline_note' => self::deadlineNote($doc),

            'received_at' => $doc->received_at?->format('M j, Y'),
            'received_without_copy' => (bool) $doc->received_without_copy,
            'has_file' => filled($doc->path),
            'remarks' => $doc->remarks,

            // An affidavit MMSC demanded and has not verified is the other way
            // a learner stays temporary, so it is named on the row rather than
            // silently disabling the button.
            'affidavit' => $doc->requires_affidavit ? $doc->affidavitLabel() : null,
            'affidavit_pending' => (bool) $doc->requires_affidavit
                && $doc->affidavit_status !== AdmissionDocument::AFFIDAVIT_VERIFIED,

            'outstanding_count' => $outstanding,
            'can_make_official' => $unlocked,
            'can_receive' => ! $doc->isVerified(),

            'last_reminder' => $reminder?->sent_at?->format('M j, Y'),
            'last_reminder_status' => $reminder?->deliveryLabel(),
        ];
    }

    private static function lastReminder(AdmissionDocument $doc): ?DocumentReminder
    {
        return DocumentReminder::where('admission_document_id', $doc->id)
            ->orderByDesc('sent_at')
            ->orderByDesc('id')
            ->first();
    }

    private static function deadlineNote(AdmissionDocument $doc): ?string
    {
        $days = $doc->daysToDeadline();

        if ($days === null || $doc->isVerified()) {
            return null;
        }

        if ($days < 0) {
            return abs($days).' '.(abs($days) === 1 ? 'day' : 'days').' overdue';
        }

        return $days === 0 ? 'Due today' : $days.' '.($days === 1 ? 'day' : 'days').' left';
    }

    /**
     * Filter chips carrying live counts, so an empty state reads as empty
     * rather than as a filter that happens to match nothing.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private static function filters(array $rows): array
    {
        $collection = collect($rows);

        $filters = [['label' => 'All', 'state' => null, 'count' => $collection->count()]];

        foreach (AdmissionDocument::FULFILLMENT_LABELS as $state => $label) {
            $filters[] = [
                'label' => $label,
                'state' => $state,
                'count' => $collection->where('state', $state)->count(),
            ];
        }

        return $filters;
    }

    /**
     * @param  Collection<int, Student>  $students
     * @return array<int, string>
     */
    private static function grades(Collection $students): array
    {
        return collect(['All grade levels'])
            ->merge(
                $students->pluck('grade_level')
                    ->unique()
                    ->sortBy(fn (string $level) => (int) filter_var($level, FILTER_SANITIZE_NUMBER_INT))
            )
            ->values()
            ->all();
    }

    /**
     * The checklist name for a document key. The SF9's label varies with the
     * grade being entered, so it can only be resolved through the application.
     */
    public static function documentName(?AdmissionApplication $application, string $key): string
    {
        if ($application !== null) {
            $name = collect($application->documentChecklist())->firstWhere('key', $key)['name'] ?? null;

            if ($name !== null) {
                return $name;
            }
        }

        return AdmissionApplication::DOCUMENT_DEFS[$key]['name'] ?? $key;
    }
}
