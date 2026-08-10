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

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'to_follow' => 'boolean',
            'size' => 'integer',
            'requires_affidavit' => 'boolean',
            'to_follow_expected_at' => 'date',
            'to_follow_deadline' => 'date',
            'verified_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? 'Pending Review';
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
}
