<?php

namespace App\Models;

use App\Support\AdmissionEnroller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The master student record.
 *
 * Created (or updated) by {@see AdmissionEnroller} the moment an
 * admission application reaches Temporarily or Officially Enrolled — this is
 * the row Sectioning, Student Records, and every future academic module
 * attach to. It outlives the admission record it came from: nothing here
 * should assume `admission_application_id` is always present.
 */
class Student extends Model
{
    /* ---------------------------------------------------------------------
     | Four separate questions, four separate columns.
     |
     | Enrollment Status — is this school year's enrollment complete?
     | Student Status   — where does the learner stand right now?
     | Enrollment Type  — how did they arrive? (a classification, not a status)
     | EOSY Status      — how did the year end for them?
     |
     | Collapsing any pair loses a fact the Registrar needs: a learner can be
     | Temporarily Enrolled *and* Active, or Officially Enrolled *and*
     | Transferred Out, and "Promoted" answers none of those questions.
     |-------------------------------------------------------------------- */

    public const TEMPORARILY_ENROLLED = 'temporarily_enrolled';

    public const OFFICIALLY_ENROLLED = 'officially_enrolled';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::TEMPORARILY_ENROLLED => 'Temporarily Enrolled',
        self::OFFICIALLY_ENROLLED => 'Officially Enrolled',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::TEMPORARILY_ENROLLED => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::OFFICIALLY_ENROLLED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
    ];

    /* ---- Current Student Status ---- */

    public const ACTIVE = 'active';

    public const SUSPENDED = 'suspended';

    public const TRANSFERRED_OUT = 'transferred_out';

    public const WITHDRAWN = 'withdrawn';

    public const DROPPED = 'dropped';

    /** @var array<string, string> */
    public const STUDENT_STATUS_LABELS = [
        self::ACTIVE => 'Active',
        self::SUSPENDED => 'Suspended',
        self::TRANSFERRED_OUT => 'Transferred Out',
        self::WITHDRAWN => 'Withdrawn',
        self::DROPPED => 'Dropped / NLPA',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STUDENT_STATUS_COLORS = [
        self::ACTIVE => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::SUSPENDED => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::TRANSFERRED_OUT => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
        self::WITHDRAWN => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
        self::DROPPED => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ];

    /* ---- Learner / Enrollment Type ---- */

    public const TYPE_CONTINUING = 'continuing';

    public const TYPE_NEW = 'new';

    public const TYPE_TRANSFEREE = 'transferee';

    public const TYPE_BALIK_ARAL = 'balik_aral';

    /** @var array<string, string> */
    public const ENROLLMENT_TYPE_LABELS = [
        self::TYPE_CONTINUING => 'Continuing',
        self::TYPE_NEW => 'New',
        self::TYPE_TRANSFEREE => 'Transferee',
        self::TYPE_BALIK_ARAL => 'Balik-Aral',
    ];

    /**
     * Informational classifications, not judgements — blue/purple, so they read
     * differently from the green/amber/red status chips beside them.
     *
     * @var array<string, array{bg: string, fg: string}>
     */
    public const ENROLLMENT_TYPE_COLORS = [
        self::TYPE_CONTINUING => ['bg' => '#eff6ff', 'fg' => '#1d4ed8'],
        self::TYPE_NEW => ['bg' => '#eff6ff', 'fg' => '#1d4ed8'],
        self::TYPE_TRANSFEREE => ['bg' => '#faf5ff', 'fg' => '#7e22ce'],
        self::TYPE_BALIK_ARAL => ['bg' => '#faf5ff', 'fg' => '#7e22ce'],
    ];

    /* ---- End-of-school-year result ---- */

    public const EOSY_PROMOTED = 'promoted';

    public const EOSY_CONDITIONALLY_PROMOTED = 'conditionally_promoted';

    public const EOSY_RETAINED = 'retained';

    public const EOSY_COMPLETER = 'completer';

    /** @var array<string, string> */
    public const EOSY_LABELS = [
        self::EOSY_PROMOTED => 'Promoted',
        // Never shortened to "Conditional" — the learner was promoted, subject
        // to a condition, and the short form reads as the opposite.
        self::EOSY_CONDITIONALLY_PROMOTED => 'Conditionally Promoted',
        self::EOSY_RETAINED => 'Retained',
        self::EOSY_COMPLETER => 'Completer / Graduated',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const EOSY_COLORS = [
        self::EOSY_PROMOTED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::EOSY_CONDITIONALLY_PROMOTED => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::EOSY_RETAINED => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
        self::EOSY_COMPLETER => ['bg' => '#dcfce7', 'fg' => '#15803d'],
    ];

    /* ---- Lifecycle after school ---- */

    public const POST_ALUMNI = 'alumni';

    /** @var array<string, string> */
    public const POST_SCHOOL_LABELS = [
        self::POST_ALUMNI => 'Alumni',
    ];

    /* ---- School Form 10, the permanent academic record ---- */

    public const SF10_ON_FILE = 'on_file';

    public const SF10_REQUESTED = 'requested';

    public const SF10_NOT_ON_FILE = 'not_on_file';

    /** @var array<string, string> */
    public const SF10_LABELS = [
        self::SF10_ON_FILE => 'SF10 Available',
        self::SF10_REQUESTED => 'SF10 Requested',
        self::SF10_NOT_ON_FILE => 'SF10 Not On File',
    ];

    /** @var array<string, array{fg: string, icon: string}> */
    public const SF10_COLORS = [
        self::SF10_ON_FILE => ['fg' => '#16a34a', 'icon' => 'solar:check-circle-bold'],
        self::SF10_REQUESTED => ['fg' => '#a16207', 'icon' => 'solar:clock-circle-linear'],
        self::SF10_NOT_ON_FILE => ['fg' => '#dc2626', 'icon' => 'solar:close-circle-linear'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'officially_enrolled_at' => 'datetime',
            'eosy_recorded_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function parentUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_user_id');
    }

    public function clearances(): HasMany
    {
        return $this->hasMany(StudentClearance::class);
    }

    public function academicRecords(): HasMany
    {
        return $this->hasMany(StudentAcademicRecord::class);
    }

    public function withdrawals(): HasMany
    {
        return $this->hasMany(StudentWithdrawal::class);
    }

    public function correctionRequests(): HasMany
    {
        return $this->hasMany(DataCorrectionRequest::class);
    }

    public function transferRequests(): HasMany
    {
        return $this->hasMany(SectionTransferRequest::class);
    }

    public function documentRequests(): HasMany
    {
        return $this->hasMany(DocumentRequest::class);
    }

    /**
     * School-to-school transfers naming this learner, in either direction —
     * records MMSC is chasing for them, and records other schools want from us.
     */
    public function recordRequests(): HasMany
    {
        return $this->hasMany(SchoolRecordRequest::class);
    }

    /**
     * Whether this learner's family is waiting on the Registrar for anything
     * raised from their own portal.
     *
     * Drives the badge on the Registrar's master list and record drawer: a
     * request is only useful if the person who can act on it can see it without
     * opening the queue first.
     */
    public function hasOpenCorrectionRequest(): bool
    {
        return $this->correctionRequests()
            ->where('status', DataCorrectionRequest::PENDING)
            ->exists();
    }

    /**
     * Whether the family keeps a Parent Portal login.
     *
     * Mandatory through Elementary and optional from Junior High up — at that
     * point the learner has an account of their own, so a guardian who does not
     * want a second one is not being cut off from the school. Null means the
     * question has not been put to them yet, and the band default stands.
     */
    public function parentPortalRequired(): bool
    {
        $bands = (array) config('mmsc.admission.parent_portal_required_bands', ['elem']);

        return in_array($this->gradeBand(), $bands, true);
    }

    public function parentPortalEnabled(): bool
    {
        return $this->parentPortalRequired()
            ? true
            : ($this->parent_portal_opt_in ?? true);
    }

    /**
     * Which band this learner's grade sits in, from the grade label itself.
     *
     * The admission application carried a band; the student record carries a
     * concrete grade ("Grade 8"), and by the time a learner is enrolled that is
     * the authoritative one — they may have been corrected at the counter.
     */
    public function gradeBand(): string
    {
        if (filled($this->strand)) {
            return 'shs';
        }

        preg_match('/\d+/', (string) $this->grade_level, $m);

        $n = isset($m[0]) ? (int) $m[0] : 0;

        return match (true) {
            $n >= 11 => 'shs',
            $n >= 7 => 'jhs',
            default => 'elem',
        };
    }

    /**
     * The withdrawal case still open, if any.
     *
     * Filing one already set this learner's Student Status — Withdrawn or
     * Transferred Out — so this is not what decides that. It is what the
     * record drawer reads to show the clearance still owed underneath it: a
     * banner and a hold indicator, never a second status.
     */
    public function pendingWithdrawal(): ?StudentWithdrawal
    {
        return $this->withdrawals->firstWhere('status', StudentWithdrawal::PENDING);
    }

    /** Already gone: no second withdrawal to file. */
    public function hasLeft(): bool
    {
        return in_array($this->student_status, [self::WITHDRAWN, self::TRANSFERRED_OUT], true);
    }

    public function fullName(): string
    {
        return collect([$this->last_name.',', $this->first_name, $this->middle_name, $this->suffix])
            ->filter()
            ->implode(' ');
    }

    /* ------------------------------------------------------------------
     | The four status axes
     |----------------------------------------------------------------- */

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->enrollment_status] ?? $this->enrollment_status;
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->enrollment_status] ?? ['bg' => '#f1f5f9', 'fg' => '#475569'];
    }

    public function studentStatusLabel(): string
    {
        return self::STUDENT_STATUS_LABELS[$this->student_status] ?? 'Active';
    }

    /** @return array{bg: string, fg: string} */
    public function studentStatusColor(): array
    {
        return self::STUDENT_STATUS_COLORS[$this->student_status] ?? self::STUDENT_STATUS_COLORS[self::ACTIVE];
    }

    public function enrollmentTypeLabel(): ?string
    {
        return $this->enrollment_type ? (self::ENROLLMENT_TYPE_LABELS[$this->enrollment_type] ?? null) : null;
    }

    /** @return array{bg: string, fg: string} */
    public function enrollmentTypeColor(): array
    {
        return self::ENROLLMENT_TYPE_COLORS[$this->enrollment_type] ?? ['bg' => '#eff6ff', 'fg' => '#1d4ed8'];
    }

    /** Null until the school year actually reaches EOSY for this learner. */
    public function eosyLabel(): ?string
    {
        return $this->eosy_status ? (self::EOSY_LABELS[$this->eosy_status] ?? null) : null;
    }

    /** @return array{bg: string, fg: string} */
    public function eosyColor(): array
    {
        return self::EOSY_COLORS[$this->eosy_status] ?? ['bg' => '#f1f5f9', 'fg' => '#475569'];
    }

    public function postSchoolLabel(): ?string
    {
        return $this->post_school_status
            ? (self::POST_SCHOOL_LABELS[$this->post_school_status] ?? null)
            : null;
    }

    /* ------------------------------------------------------------------
     | SF10 and clearance — related, but never causally
     |
     | Two different questions live here, and only one of them is about
     | clearance at all:
     |
     |   - Does MMSC hold the record? `sf10_status`, set from the SF10
     |     workflow alone. The Registrar can always open and read the
     |     internal academic record — this is never affected by an unpaid
     |     bill or an unreturned book.
     |
     |   - May MMSC *release* it — hand a copy to another school or the
     |     family — right now? {@see sf10ReleaseOnHold()}. A private school
     |     may place release on hold for an unpaid financial or property
     |     obligation (Art. XIII, Manual of Regulations for Private Schools),
     |     which is a real and legitimate hold, distinct from whether the
     |     record exists.
     |----------------------------------------------------------------- */

    public function sf10Available(): bool
    {
        return $this->sf10_status === self::SF10_ON_FILE;
    }

    public function sf10Label(): string
    {
        return self::SF10_LABELS[$this->sf10_status] ?? self::SF10_LABELS[self::SF10_NOT_ON_FILE];
    }

    /** @return array{fg: string, icon: string} */
    public function sf10Color(): array
    {
        return self::SF10_COLORS[$this->sf10_status] ?? self::SF10_COLORS[self::SF10_NOT_ON_FILE];
    }

    /**
     * Whether *any* end-of-year office still has an identified, outstanding
     * issue with this learner. A badge, never a status — a learner on
     * clearance hold is still whatever their Student Status already says.
     */
    public function isOnClearanceHold(): bool
    {
        return $this->clearanceRows()->contains(fn (StudentClearance $c) => $c->status === StudentClearance::UNCLEARED);
    }

    /**
     * Whether every end-of-year office has signed off. False covers both "an
     * office found something outstanding" and "an office hasn't looked yet" —
     * from the record's point of view both mean the seven-office round is not
     * finished, which is what a plain "Clearance: Pending" indicator reports.
     */
    public function clearanceComplete(): bool
    {
        $rows = $this->clearanceRows();

        return collect(StudentClearance::departments())
            ->keys()
            ->every(fn (string $dept) => $rows->firstWhere('department', $dept)?->status === StudentClearance::CLEARED);
    }

    /** Accounting's clearance status specifically — the "Financial Clearance" line. */
    public function financialClearanceStatus(): string
    {
        return $this->clearanceRows()->firstWhere('department', 'accounting')?->status ?? StudentClearance::PENDING;
    }

    /**
     * Whether MMSC may withhold *releasing* the SF10 / transfer credentials —
     * never whether the record exists. Computed live off the configured
     * release-hold departments (financial and property, by default Accounting
     * and Library) rather than stored, so it can never drift out of step with
     * the clearance rows it is about: the moment those offices clear, release
     * opens again with nothing else to update.
     */
    public function sf10ReleaseOnHold(): bool
    {
        return $this->sf10ReleaseHoldDepartments()->isNotEmpty();
    }

    /**
     * Which configured departments are actually blocking release right now —
     * the reason line under "SF10 Release: On Hold".
     *
     * @return Collection<int, StudentClearance>
     */
    public function sf10ReleaseHoldDepartments(): Collection
    {
        $configured = (array) config('mmsc.sf10.release_hold_departments', []);

        return $this->clearanceRows()
            ->whereIn('department', $configured)
            ->where('status', StudentClearance::UNCLEARED)
            ->values();
    }

    /** This year's clearance rows, loaded or not. */
    private function clearanceRows(): Collection
    {
        return $this->clearances->where('academic_year', $this->academic_year);
    }

    /* ------------------------------------------------------------------
     | Section
     |----------------------------------------------------------------- */

    public function isUnassigned(): bool
    {
        return $this->section_id === null;
    }

    /**
     * The section as far as anyone outside the Registrar's office is concerned.
     *
     * Null while sectioning is still a draft: a placement that may still change
     * must not reach a teacher's class list or a parent's portal, because the
     * family will act on it. {@see Section::$is_finalized}.
     */
    public function officialSection(): ?Section
    {
        return $this->section?->is_finalized ? $this->section : null;
    }

    public function isTemporary(): bool
    {
        return $this->enrollment_status === self::TEMPORARILY_ENROLLED;
    }

    /**
     * The deferred documents MMSC is still chasing for this learner.
     *
     * Read through the application's own checklist, so a document the family
     * no longer owes (their answers changed and it left the checklist) cannot
     * hold their enrollment open with no card anywhere able to release it.
     *
     * @return Collection<int, AdmissionDocument>
     */
    public function fulfillmentDocuments(): Collection
    {
        $application = $this->application;

        if ($application === null) {
            return collect();
        }

        return $application->relevantDocuments()
            ->filter(fn (AdmissionDocument $doc) => $doc->isFulfillmentItem())
            ->sortBy('doc_key')
            ->values();
    }

    /** @return Collection<int, AdmissionDocument> */
    public function outstandingDocuments(): Collection
    {
        return $this->fulfillmentDocuments()
            ->filter(fn (AdmissionDocument $doc) => $doc->isOutstanding())
            ->values();
    }

    /**
     * Whether the Registrar's "Make Official" conversion is unlocked.
     *
     * Every deferred document must have been received *and* verified, and any
     * Affidavit of Undertaking MMSC demanded must itself be verified. An upload
     * on its own never satisfies this — the conversion stays an explicit act.
     */
    public function canBeMadeOfficial(): bool
    {
        if (! $this->isTemporary()) {
            return false;
        }

        if ($this->outstandingDocuments()->isNotEmpty()) {
            return false;
        }

        return $this->application === null || $this->application->digitalScreeningComplete();
    }

    /**
     * Allocate the next student number for the year, e.g. 2026-00443.
     *
     * Locked and sequential for the same reason admission reference codes and
     * O.R. numbers are: two enrollments landing at once must never collide.
     */
    public static function generateStudentNumber(string $academicYear): string
    {
        $startYear = explode('-', $academicYear)[0] ?? now()->year;

        return DB::transaction(function () use ($startYear) {
            $last = static::query()
                ->where('student_no', 'like', "{$startYear}-%")
                ->lockForUpdate()
                ->orderByDesc('student_no')
                ->value('student_no');

            $next = $last ? ((int) substr($last, strrpos($last, '-') + 1)) + 1 : 1;

            return sprintf('%s-%05d', $startYear, $next);
        });
    }
}
