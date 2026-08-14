<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A filed withdrawal, from request to closed-out clearance.
 *
 * `status` here is this *case's* workflow state — it is not, and must never
 * become, the learner's Student Status. The learner's status changes the
 * moment the withdrawal is filed (Withdrawn or Transferred Out), because
 * "Withdrawal Pending Clearance" is not one of MMSC's defined statuses and
 * inventing a sixth one to describe a clearance state would conflate the two
 * things this schema otherwise keeps apart. What `pending_clearance` actually
 * tracks is the seven-office sign-off still owed — shown as a banner and a
 * release hold on the record, never as a second status.
 */
class StudentWithdrawal extends Model
{
    public const PENDING = 'pending_clearance';

    public const COMPLETED = 'completed';

    public const CANCELLED = 'cancelled';

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        self::PENDING => 'Clearance Pending',
        self::COMPLETED => 'Clearance Completed',
        self::CANCELLED => 'Withdrawal Cancelled',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
            'charge_amount' => 'integer',
            'charge_percent' => 'decimal:2',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** The offices that must sign off before this withdrawal can complete. */
    public static function clearanceOffices(): array
    {
        return (array) config('mmsc.withdrawal.clearance_offices', []);
    }

    /**
     * Offices still to sign off, by key. An office with no row yet counts as
     * outstanding — the same rule the end-of-year clearance follows.
     *
     * @return array<int, string>
     */
    public function outstandingOffices(): array
    {
        $signed = $this->student->clearances
            ->where('academic_year', $this->student->academic_year)
            ->where('status', StudentClearance::CLEARED)
            ->pluck('department')
            ->all();

        return array_values(array_diff(self::clearanceOffices(), $signed));
    }
}
