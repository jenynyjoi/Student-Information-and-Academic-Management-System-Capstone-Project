<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * One receipted payment taken at the Cashier's window.
 */
class AdmissionPayment extends Model
{
    /** @var array<int, string> */
    public const METHODS = ['Cash', 'Cheque', 'Bank Transfer', 'GCash'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(AdmissionAssessment::class, 'admission_assessment_id');
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Allocate the next O.R. number for the year, e.g. OR-26-00042.
     *
     * Locked and sequential for the same reason reference codes are: two
     * cashiers receipting at once must never be handed the same number, and a
     * receipt book with a gap or a duplicate is an audit problem.
     */
    public static function generateOrNumber(): string
    {
        $prefix = config('mmsc.fees.or_prefix', 'OR');
        $year = now()->format('y');

        return DB::transaction(function () use ($prefix, $year) {
            $last = static::query()
                ->where('or_number', 'like', "{$prefix}-{$year}-%")
                ->lockForUpdate()
                ->orderByDesc('or_number')
                ->value('or_number');

            $next = $last ? ((int) substr($last, strrpos($last, '-') + 1)) + 1 : 1;

            return sprintf('%s-%s-%05d', $prefix, $year, $next);
        });
    }
}
