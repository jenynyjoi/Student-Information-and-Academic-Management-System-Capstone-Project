<?php

namespace App\Support;

use App\Models\DataCorrectionRequest;
use App\Models\SectionTransferRequest;
use App\Models\Student;
use App\Models\StudentClearance;
use Illuminate\Support\Collection;

/**
 * The learner record as their own family sees it.
 *
 * One presenter for both the Student and Parent portals on purpose: they are
 * looking at the same child's record, and the moment each screen assembles its
 * own version they start disagreeing about what the school holds. What differs
 * between them is *who is asking* — carried as `viewer` — and what that viewer
 * is allowed to do, not what the record says.
 *
 * Deliberately read-only. Nothing here writes, and the only mutable things it
 * describes are requests: a correction ticket and a section transfer, both of
 * which are decisions the Registrar makes rather than changes a family applies.
 */
final class FamilyPortalPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function payload(Student $student, string $viewer): array
    {
        $student->loadMissing([
            'section', 'clearances', 'academicRecords', 'correctionRequests',
            'transferRequests', 'documentRequests.events',
        ]);

        return [
            'viewer' => $viewer,
            'identity' => self::identity($student),
            'badges' => self::badges($student),
            'profile_cards' => self::profileCards($student),
            'stats' => self::stats($student),
            'todo' => self::todo($student),
            'clearance' => self::clearance($student),
            'correction' => self::correction($student),
            'transfer' => self::transfer($student),
            'documents' => DocumentRequestPresenter::family($student),
            'portal_choice' => self::portalChoice($student),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function identity(Student $student): array
    {
        // Draft placements never reach a family — officialSection() is null
        // until the Registrar finalizes, which is the whole point of finalizing.
        $section = $student->officialSection();

        return [
            'id' => $student->id,
            'name' => $student->fullName(),
            'display_name' => trim($student->first_name.' '.$student->last_name),
            'first_name' => $student->first_name,
            'initials' => self::initials($student),
            'student_no' => $student->student_no,
            'lrn' => $student->lrn ?: 'Not yet issued',
            'grade_level' => $student->grade_level,
            'strand' => $student->strand,
            'section' => $section?->name,
            'section_label' => $section ? $section->displayName() : 'Not yet published',
            'adviser' => $section?->adviser?->name ?: 'To be announced',
            'academic_year' => $student->academic_year,
            'band_label' => match ($student->gradeBand()) {
                'shs' => 'Senior High School',
                'jhs' => 'Junior High School',
                default => 'Elementary',
            },
            'date_of_birth' => $student->date_of_birth?->format('d F Y') ?: '—',
            'sex' => $student->gender ?: '—',
            'address' => self::address($student),
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private static function badges(Student $student): array
    {
        $enrollment = $student->statusColor();
        $status = $student->studentStatusColor();

        return array_values(array_filter([
            ['label' => $student->statusLabel(), 'bg' => $enrollment['bg'], 'fg' => $enrollment['fg']],
            ['label' => $student->studentStatusLabel(), 'bg' => $status['bg'], 'fg' => $status['fg']],
            $student->eosy_status
                ? ['label' => $student->eosyLabel(), 'bg' => '#eff6ff', 'fg' => '#2563eb']
                : null,
        ]));
    }

    /**
     * The three read-only cards on My Information.
     *
     * `locked` marks the fields the family cannot edit even in principle — the
     * ones DepEd matches a learner on. Marking them in the data rather than the
     * template means the correction modal and the card can never disagree about
     * which fields need a ticket.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function profileCards(Student $student): array
    {
        return [
            [
                'title' => 'Personal information',
                'icon' => 'solar:user-id-bold',
                'rows' => [
                    ['label' => 'Full name', 'value' => $student->fullName(), 'locked' => true, 'field' => 'full_name'],
                    ['label' => 'LRN', 'value' => $student->lrn ?: 'Not yet issued', 'locked' => true, 'field' => 'lrn'],
                    ['label' => 'Student number', 'value' => $student->student_no, 'locked' => true, 'field' => null],
                    ['label' => 'Date of birth', 'value' => $student->date_of_birth?->format('d F Y') ?: '—', 'locked' => true, 'field' => 'date_of_birth'],
                    ['label' => 'Sex', 'value' => $student->gender ?: '—', 'locked' => true, 'field' => null],
                    ['label' => 'Place of birth', 'value' => $student->place_of_birth ?: '—', 'locked' => false, 'field' => null],
                    ['label' => 'Address', 'value' => self::address($student), 'locked' => false, 'field' => null],
                ],
            ],
            [
                'title' => 'Parent / guardian',
                'icon' => 'solar:users-group-rounded-bold',
                'rows' => [
                    ['label' => 'Father', 'value' => $student->father_name ?: '—', 'locked' => true, 'field' => 'father_name'],
                    ['label' => 'Mother', 'value' => $student->mother_name ?: '—', 'locked' => true, 'field' => 'mother_name'],
                    ['label' => 'Primary guardian', 'value' => self::guardianLine($student), 'locked' => true, 'field' => 'guardian_name'],
                    ['label' => 'Guardian contact', 'value' => $student->guardian_mobile ?: '—', 'locked' => false, 'field' => null],
                    ['label' => 'Email on file', 'value' => $student->guardian_email ?: '—', 'locked' => false, 'field' => null],
                ],
            ],
            [
                'title' => 'Academic information',
                'icon' => 'solar:notebook-bold',
                'rows' => [
                    ['label' => 'Current school year', 'value' => 'S.Y. '.$student->academic_year, 'locked' => false, 'field' => null],
                    ['label' => 'Grade level', 'value' => $student->grade_level, 'locked' => false, 'field' => null],
                    ['label' => 'Section', 'value' => $student->officialSection()?->name ?: 'Not yet published', 'locked' => false, 'field' => null],
                    ['label' => 'Class adviser', 'value' => $student->officialSection()?->adviser?->name ?: 'To be announced', 'locked' => false, 'field' => null],
                    ['label' => 'Enrollment type', 'value' => $student->enrollmentTypeLabel(), 'locked' => false, 'field' => null],
                    ['label' => 'Records remark', 'value' => self::recordsRemark($student), 'locked' => false, 'field' => null],
                ],
            ],
        ];
    }

    /**
     * The dashboard's four tiles.
     *
     * Every figure is counted off the record at request time, the same rule the
     * Registrar's own screens follow — a cached tally here would be a second
     * copy of a fact the family is about to act on.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function stats(Student $student): array
    {
        $cleared = self::clearedCount($student);
        $total = count(StudentClearance::departments());
        $openCorrections = $student->correctionRequests->where('status', DataCorrectionRequest::PENDING)->count();

        return [
            [
                'label' => 'Enrollment status', 'value' => $student->statusLabel(),
                'sub' => 'S.Y. '.$student->academic_year, 'size' => 'text-[19px]',
                'icon' => 'solar:verified-check-bold',
                'tileBg' => $student->enrollment_status === Student::OFFICIALLY_ENROLLED ? '#f0fdf4' : '#fffbeb',
                'tileFg' => $student->enrollment_status === Student::OFFICIALLY_ENROLLED ? '#22c55e' : '#f59e0b',
                'screen' => 'profile',
            ],
            [
                'label' => 'Clearance', 'value' => $cleared.' / '.$total,
                'sub' => $cleared === $total ? 'All offices cleared' : ($total - $cleared).' office(s) outstanding',
                'size' => 'text-[26px]', 'icon' => 'solar:clipboard-check-bold',
                'tileBg' => $cleared === $total ? '#f0fdf4' : '#fef2f2',
                'tileFg' => $cleared === $total ? '#22c55e' : '#ef4444',
                'screen' => 'clearance',
            ],
            [
                'label' => 'My section', 'value' => $student->officialSection()?->name ?: 'Pending',
                'sub' => $student->officialSection() ? $student->grade_level : 'Not yet published',
                'size' => 'text-[19px]', 'icon' => 'solar:users-group-two-rounded-bold',
                'tileBg' => '#eff6ff', 'tileFg' => '#3b82f6', 'screen' => 'profile',
            ],
            [
                'label' => 'Correction requests', 'value' => (string) $openCorrections,
                'sub' => $openCorrections ? 'Awaiting the Registrar' : 'Nothing pending',
                'size' => 'text-[28px]', 'icon' => 'solar:pen-new-square-bold',
                'tileBg' => '#faf5ff', 'tileFg' => '#a855f7', 'screen' => 'profile',
            ],
        ];
    }

    /**
     * "What needs doing" — only real items, never a placeholder.
     *
     * An empty list is a legitimate and common answer, and the screen says so
     * rather than inventing four chores to fill the card.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function todo(Student $student): array
    {
        $items = [];

        foreach (self::uncleared($student) as $row) {
            $items[] = [
                'text' => StudentClearance::departments()[$row->department].' clearance is on hold',
                'meta' => $row->reason ?: 'Contact the office concerned to settle this.',
                'icon' => 'solar:danger-triangle-bold', 'bg' => '#fef2f2', 'border' => '#fecaca', 'fg' => '#dc2626',
                'action' => 'Clearance', 'screen' => 'clearance',
            ];
        }

        if ($student->enrollment_status === Student::TEMPORARILY_ENROLLED) {
            $items[] = [
                'text' => 'A required document is still outstanding',
                'meta' => 'Enrollment becomes official once the Registrar receives and verifies it.',
                'icon' => 'solar:document-add-bold', 'bg' => '#fffbeb', 'border' => '#fde68a', 'fg' => '#d97706',
                'action' => 'My record', 'screen' => 'profile',
            ];
        }

        foreach ($student->correctionRequests->where('status', DataCorrectionRequest::PENDING) as $req) {
            $items[] = [
                'text' => 'Correction request for '.$req->fieldLabel().' is under review',
                'meta' => 'Filed '.$req->created_at->format('d M Y').' · the Registrar will email you the outcome.',
                'icon' => 'solar:pen-new-square-bold', 'bg' => '#eff6ff', 'border' => '#bfdbfe', 'fg' => '#2563eb',
                'action' => 'My record', 'screen' => 'profile',
            ];
        }

        return $items;
    }

    /**
     * The seven offices, read live off `student_clearances`.
     *
     * A missing row is Pending, never Cleared — silence is not consent on a
     * sign-off, which is the same rule the Registrar's screens apply.
     *
     * @return array<string, mixed>
     */
    private static function clearance(Student $student): array
    {
        $rows = $student->clearances->where('academic_year', $student->academic_year);

        $departments = collect(StudentClearance::departments())
            ->map(function (string $label, string $key) use ($rows) {
                $row = $rows->firstWhere('department', $key);
                $status = $row?->status ?? StudentClearance::PENDING;

                return [
                    'key' => $key,
                    'label' => $label,
                    'status' => $status,
                    'status_label' => match ($status) {
                        StudentClearance::CLEARED => 'Cleared',
                        StudentClearance::UNCLEARED => 'On hold',
                        default => 'Awaiting sign-off',
                    },
                    'reason' => $row?->reason,
                    'updated' => $row?->updated_at?->format('d M Y'),
                    'bar' => match ($status) {
                        StudentClearance::CLEARED => '#22c55e',
                        StudentClearance::UNCLEARED => '#ef4444',
                        default => '#e2e8f0',
                    },
                    'chipBg' => match ($status) {
                        StudentClearance::CLEARED => '#dcfce7',
                        StudentClearance::UNCLEARED => '#fee2e2',
                        default => '#f1f5f9',
                    },
                    'chipFg' => match ($status) {
                        StudentClearance::CLEARED => '#16a34a',
                        StudentClearance::UNCLEARED => '#dc2626',
                        default => '#64748b',
                    },
                ];
            })
            ->values()
            ->all();

        return [
            'departments' => $departments,
            'cleared' => self::clearedCount($student),
            'total' => count(StudentClearance::departments()),
            'complete' => $student->clearanceComplete(),
            'sf10_release_on_hold' => $student->sf10ReleaseOnHold(),
        ];
    }

    /**
     * Everything the "Request a correction" modal needs, plus the family's own
     * history of asking.
     *
     * @return array<string, mixed>
     */
    private static function correction(Student $student): array
    {
        return [
            'fields' => DataCorrectionRequest::optionsFor($student),
            'max_upload_kb' => DataCorrectionRequest::MAX_UPLOAD_KB,
            'accepted' => DataCorrectionRequest::ALLOWED_MIMES,
            'requests' => $student->correctionRequests
                ->sortByDesc('created_at')
                ->map(fn (DataCorrectionRequest $r) => [
                    'id' => $r->id,
                    'field' => $r->fieldLabel(),
                    'current_value' => $r->current_value,
                    'requested_value' => $r->requested_value,
                    'reason' => $r->reason,
                    'status' => $r->status,
                    'status_label' => $r->statusLabel(),
                    'decision_note' => $r->decision_note,
                    'filed_on' => $r->created_at->format('d M Y'),
                    'decided_on' => $r->decided_at?->format('d M Y'),
                    'document_name' => $r->document_name,
                    'chipBg' => match ($r->status) {
                        DataCorrectionRequest::APPROVED => '#dcfce7',
                        DataCorrectionRequest::REJECTED => '#fee2e2',
                        default => '#fef3c7',
                    },
                    'chipFg' => match ($r->status) {
                        DataCorrectionRequest::APPROVED => '#16a34a',
                        DataCorrectionRequest::REJECTED => '#dc2626',
                        default => '#a16207',
                    },
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function transfer(Student $student): array
    {
        $eligibility = SectionTransferRequest::eligibility($student);
        $open = SectionTransferRequest::openFor($student);

        return [
            'allowed' => $eligibility['allowed'],
            'blocked_reason' => $eligibility['reason'],
            'min_reason_length' => SectionTransferRequest::MIN_REASON_LENGTH,
            'current_label' => $student->officialSection()?->displayName() ?: 'Not yet published',
            'targets' => SectionTransferRequest::targetsFor($student),
            'open' => $open ? [
                'id' => $open->id,
                'to' => $open->to_section_label,
                'reason' => $open->reason,
                'filed_on' => $open->created_at->format('d M Y'),
            ] : null,
            'history' => $student->transferRequests
                ->whereIn('status', [SectionTransferRequest::APPROVED, SectionTransferRequest::REJECTED])
                ->sortByDesc('created_at')
                ->map(fn (SectionTransferRequest $r) => [
                    'to' => $r->to_section_label,
                    'status_label' => $r->statusLabel(),
                    'decision_note' => $r->decision_note,
                    'decided_on' => $r->decided_at?->format('d M Y'),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Whether this family may switch their Parent Portal account off, and where
     * they currently stand.
     *
     * @return array<string, mixed>
     */
    private static function portalChoice(Student $student): array
    {
        return [
            'parent_required' => $student->parentPortalRequired(),
            'parent_enabled' => $student->parentPortalEnabled(),
            'band' => $student->gradeBand(),
            'note' => $student->parentPortalRequired()
                ? 'A Parent / Guardian Portal account is required through Elementary — the school corresponds with the guardian at this level.'
                : 'From Junior High onwards the Parent / Guardian Portal is optional. Turning it off does not affect the learner\'s own account.',
        ];
    }

    /* ------------------------------------------------------------------
     | Small shared helpers
     |----------------------------------------------------------------- */

    private static function clearedCount(Student $student): int
    {
        $rows = $student->clearances->where('academic_year', $student->academic_year);

        return collect(StudentClearance::departments())
            ->keys()
            ->filter(fn (string $dept) => $rows->firstWhere('department', $dept)?->status === StudentClearance::CLEARED)
            ->count();
    }

    /**
     * @return Collection<int, StudentClearance>
     */
    private static function uncleared(Student $student)
    {
        return $student->clearances
            ->where('academic_year', $student->academic_year)
            ->where('status', StudentClearance::UNCLEARED)
            ->values();
    }

    private static function initials(Student $student): string
    {
        return mb_strtoupper(mb_substr($student->first_name ?: '?', 0, 1).mb_substr($student->last_name ?: '', 0, 1));
    }

    private static function address(Student $student): string
    {
        return collect([
            $student->address_street,
            $student->address_barangay ? 'Brgy. '.$student->address_barangay : null,
            $student->address_city,
            $student->address_province,
            $student->address_zip,
        ])->filter()->implode(', ') ?: '—';
    }

    private static function guardianLine(Student $student): string
    {
        if (blank($student->guardian_name)) {
            return '—';
        }

        return $student->guardian_relation
            ? $student->guardian_name.' ('.$student->guardian_relation.')'
            : $student->guardian_name;
    }

    private static function recordsRemark(Student $student): string
    {
        if ($student->enrollment_status === Student::TEMPORARILY_ENROLLED) {
            return 'Temporarily enrolled — a required document is still outstanding';
        }

        return $student->sf10Label();
    }
}
