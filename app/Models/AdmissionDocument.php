<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionDocument extends Model
{
    /* ---------------------------------------------------------------------
     | Document states
     |
     | One column carries the whole per-document lifecycle so a card can never
     | show two contradictory badges. "Verified" is split by what was actually
     | sighted: the uploaded scan (digital) or the hard copy presented at the
     | counter (original) — the Registrar needs both on record, because only
     | the second one satisfies onsite verification.
     |-------------------------------------------------------------------- */

    public const PENDING = 'pending';

    public const VERIFIED_DIGITAL = 'verified_digital';

    public const VERIFIED_ORIGINAL = 'verified_original';

    public const FOR_RESUBMISSION = 'for_resubmission';

    public const TO_FOLLOW_PENDING = 'to_follow_pending';

    public const TO_FOLLOW_APPROVED = 'to_follow_approved';

    public const TO_FOLLOW_DECLINED = 'to_follow_declined';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::PENDING => 'Pending Review',
        self::VERIFIED_DIGITAL => 'Verified — Digital Copy',
        self::VERIFIED_ORIGINAL => 'Verified — Original',
        self::FOR_RESUBMISSION => 'For Resubmission',
        self::TO_FOLLOW_PENDING => 'To Follow — Pending Approval',
        self::TO_FOLLOW_APPROVED => 'To Follow — Approved',
        self::TO_FOLLOW_DECLINED => 'To Follow — Declined',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const STATUS_COLORS = [
        self::PENDING => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::VERIFIED_DIGITAL => ['bg' => '#dbeafe', 'fg' => '#1d4ed8'],
        self::VERIFIED_ORIGINAL => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::FOR_RESUBMISSION => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
        self::TO_FOLLOW_PENDING => ['bg' => '#ffedd5', 'fg' => '#c2410c'],
        self::TO_FOLLOW_APPROVED => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::TO_FOLLOW_DECLINED => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
    ];

    /*
     * How this requirement was raised — the applicant uploaded it during
     * Online Admission, or the Registrar's batch import created it Pending
     * for a learner who never applied. Stored rather than inferred from
     * whether `admission_application_id` is set, so a future manual-entry
     * path doesn't have to be told apart from import by process of elimination.
     */
    public const SOURCE_ADMISSION = 'admission';

    public const SOURCE_IMPORT = 'import';

    public const SOURCE_MANUAL = 'manual';

    /** @var array<string, string> */
    public const SOURCE_LABELS = [
        self::SOURCE_ADMISSION => 'Admission',
        self::SOURCE_IMPORT => 'Batch Import',
        self::SOURCE_MANUAL => 'Manual',
    ];

    /* Affidavit of Undertaking, only when the Registrar demanded one. */

    public const AFFIDAVIT_PENDING = 'pending_submission';

    public const AFFIDAVIT_SUBMITTED = 'submitted';

    public const AFFIDAVIT_FOR_RESUBMISSION = 'for_resubmission';

    public const AFFIDAVIT_VERIFIED = 'verified';

    /** @var array<string, string> */
    public const AFFIDAVIT_LABELS = [
        self::AFFIDAVIT_PENDING => 'Affidavit — Pending Submission',
        self::AFFIDAVIT_SUBMITTED => 'Affidavit — For Review',
        self::AFFIDAVIT_FOR_RESUBMISSION => 'Affidavit — Replacement Requested',
        self::AFFIDAVIT_VERIFIED => 'Affidavit — Verified',
    ];

    /* ---------------------------------------------------------------------
     | Fulfillment states
     |
     | Not a second status column — these are *derived* from the one above plus
     | the submission deadline, and only mean anything for a document that was
     | deferred. They are what the Enrollment Status screen shows the Registrar
     | while a learner sits at Temporarily Enrolled.
     |-------------------------------------------------------------------- */

    public const FULFILLMENT_PENDING = 'pending';

    public const FULFILLMENT_DUE_SOON = 'due_soon';

    public const FULFILLMENT_OVERDUE = 'overdue';

    public const FULFILLMENT_RECEIVED = 'received';

    public const FULFILLMENT_VERIFIED = 'verified';

    /** @var array<string, string> */
    public const FULFILLMENT_LABELS = [
        self::FULFILLMENT_PENDING => 'Pending',
        self::FULFILLMENT_DUE_SOON => 'Due Soon',
        self::FULFILLMENT_OVERDUE => 'Overdue',
        self::FULFILLMENT_RECEIVED => 'Received — For Verification',
        self::FULFILLMENT_VERIFIED => 'Verified / Received',
    ];

    /** @var array<string, array{bg: string, fg: string}> */
    public const FULFILLMENT_COLORS = [
        self::FULFILLMENT_PENDING => ['bg' => '#f1f5f9', 'fg' => '#475569'],
        self::FULFILLMENT_DUE_SOON => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::FULFILLMENT_OVERDUE => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
        self::FULFILLMENT_RECEIVED => ['bg' => '#dbeafe', 'fg' => '#1d4ed8'],
        self::FULFILLMENT_VERIFIED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'to_follow' => 'boolean',
            'size' => 'integer',
            'requires_affidavit' => 'boolean',
            'received_without_copy' => 'boolean',
            'to_follow_expected_at' => 'date',
            'to_follow_deadline' => 'date',
            'to_follow_deadline_set_at' => 'datetime',
            'verified_at' => 'datetime',
            'received_at' => 'datetime',
            'last_reminder_sent_at' => 'datetime',
            'adviser_presented_at' => 'datetime',
        ];
    }

    /* ------------------------------------------------------------------
     | What the Class Adviser saw, which is not the same as verification
     |----------------------------------------------------------------- */

    public const PRESENTED_ORIGINAL = 'original';

    public const PRESENTED_PHOTOCOPY = 'photocopy';

    public const PRESENTED_PROMISSORY = 'promissory';

    /** @var array<string, string> */
    public const PRESENTED_LABELS = [
        self::PRESENTED_ORIGINAL => 'Presented — Original',
        self::PRESENTED_PHOTOCOPY => 'Presented — Photocopy',
        self::PRESENTED_PROMISSORY => 'Promissory Note Signed',
    ];

    /** @var array<string, array{bg: string, fg: string, icon: string}> */
    public const PRESENTED_COLORS = [
        self::PRESENTED_ORIGINAL => ['bg' => '#dcfce7', 'fg' => '#15803d', 'icon' => 'solar:check-circle-bold'],
        self::PRESENTED_PHOTOCOPY => ['bg' => '#fef3c7', 'fg' => '#a16207', 'icon' => 'solar:check-circle-linear'],
        self::PRESENTED_PROMISSORY => ['bg' => '#dbeafe', 'fg' => '#1d4ed8', 'icon' => 'solar:document-text-linear'],
    ];

    public function adviserPresentedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adviser_presented_by');
    }

    /**
     * What the Class Adviser recorded seeing, if anything.
     *
     * Deliberately separate from {@see isVerified()} and never folded into it.
     * An adviser sighting a hard copy at orientation is a real, useful fact —
     * it is the prompt that tells the Registrar there is something to verify —
     * but it is not the Registrar's verification, and treating it as one would
     * let a classroom act satisfy {@see Student::canBeMadeOfficial()} and carry
     * a learner to Officially Enrolled without the office responsible for their
     * record ever handling it.
     *
     * @return array<string, mixed>|null
     */
    public function adviserSighting(): ?array
    {
        if ($this->adviser_presented_at === null) {
            return null;
        }

        $kind = $this->adviser_presented_kind ?? self::PRESENTED_ORIGINAL;

        return [
            'kind' => $kind,
            'label' => self::PRESENTED_LABELS[$kind] ?? self::PRESENTED_LABELS[self::PRESENTED_ORIGINAL],
            'colors' => self::PRESENTED_COLORS[$kind] ?? self::PRESENTED_COLORS[self::PRESENTED_ORIGINAL],
            'at' => $this->adviser_presented_at->format('M d, Y'),
            'by' => $this->adviserPresentedBy?->name,
            'note' => $this->adviser_presented_note,
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    /**
     * The learner this requirement belongs to directly.
     *
     * Set instead of `admission_application_id` when the checklist was raised
     * by a batch import: a document requirement belongs to a *learner*, and
     * admission has simply been the only route by which one was ever raised.
     * Fabricating an admission application per imported row would have put a
     * whole feeder-school intake into the Registrar's Admission Review queue,
     * which is a workflow they never entered.
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Pending Review';
    }

    public function sourceLabel(): string
    {
        return self::SOURCE_LABELS[$this->source] ?? $this->source;
    }

    /** @return array{bg: string, fg: string} */
    public function statusColor(): array
    {
        return self::STATUS_COLORS[$this->status] ?? self::STATUS_COLORS[self::PENDING];
    }

    public function affidavitLabel(): ?string
    {
        return $this->affidavit_status ? (self::AFFIDAVIT_LABELS[$this->affidavit_status] ?? null) : null;
    }

    public function isVerified(): bool
    {
        return in_array($this->status, [self::VERIFIED_DIGITAL, self::VERIFIED_ORIGINAL], true);
    }

    /**
     * Whether this document no longer blocks the Registrar. A verified copy
     * clears it outright; an approved deferral clears it only once any demanded
     * affidavit has actually been verified — that is the whole point of asking
     * for one, and skipping the check would let an applicant reach Temporarily
     * Enrolled on an unsigned undertaking.
     */
    public function isCleared(): bool
    {
        if ($this->isVerified()) {
            return true;
        }

        if ($this->status !== self::TO_FOLLOW_APPROVED) {
            return false;
        }

        return ! $this->requires_affidavit || $this->affidavit_status === self::AFFIDAVIT_VERIFIED;
    }

    /** Deferral requested by the applicant, in any Registrar-visible state. */
    public function isDeferred(): bool
    {
        return in_array($this->status, [self::TO_FOLLOW_PENDING, self::TO_FOLLOW_APPROVED], true);
    }

    public function isOverdue(): bool
    {
        return $this->status === self::TO_FOLLOW_APPROVED
            && $this->to_follow_deadline !== null
            && $this->to_follow_deadline->isPast();
    }

    /* ------------------------------------------------------------------
     | Fulfillment — the Enrollment Status view of a deferred document
     |----------------------------------------------------------------- */

    /**
     * Whether this document is something MMSC is still chasing after the
     * learner was let onto the roster.
     *
     * The marker is the Registrar's own submission deadline, not the
     * `to_follow` flag: the applicant uploading their deferred document
     * through the tracking portal clears that flag and drops the row back to
     * `pending`, but MMSC is still owed a verification and the deadline it was
     * promised by. Losing the row at that point is exactly how a learner would
     * get stranded at Temporarily Enrolled with nothing on screen to release
     * them.
     */
    public function isFulfillmentItem(): bool
    {
        return $this->to_follow_deadline !== null;
    }

    /**
     * Pending / Due Soon / Overdue / Received / Verified — derived, never
     * stored, so it cannot drift out of step with the document's real status.
     */
    public function fulfillmentState(): string
    {
        if ($this->isVerified()) {
            return self::FULFILLMENT_VERIFIED;
        }

        // A file on a deferred document means the family sent it in and it is
        // waiting for the Registrar's eyes — distinct from never having arrived.
        if ($this->status === self::PENDING && filled($this->path)) {
            return self::FULFILLMENT_RECEIVED;
        }

        $days = $this->daysToDeadline();

        if ($days === null) {
            return self::FULFILLMENT_PENDING;
        }

        if ($days < 0) {
            return self::FULFILLMENT_OVERDUE;
        }

        return $days <= (int) config('mmsc.admission.document_due_soon_days', 7)
            ? self::FULFILLMENT_DUE_SOON
            : self::FULFILLMENT_PENDING;
    }

    public function fulfillmentLabel(): string
    {
        return self::FULFILLMENT_LABELS[$this->fulfillmentState()];
    }

    /** @return array{bg: string, fg: string} */
    public function fulfillmentColor(): array
    {
        return self::FULFILLMENT_COLORS[$this->fulfillmentState()];
    }

    /** Days until the submission deadline; negative once it has passed. */
    public function daysToDeadline(): ?int
    {
        if ($this->to_follow_deadline === null) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->to_follow_deadline->startOfDay(), false);
    }

    /**
     * Still owed to MMSC. A received-but-unverified copy counts as owed — only
     * the Registrar sighting it settles the requirement, which is what keeps
     * "Make Official" locked on an upload alone.
     */
    public function isOutstanding(): bool
    {
        return $this->isFulfillmentItem() && ! $this->isVerified();
    }
}
