<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How much of one receipt went against one liability.
 *
 * This row is the whole reason the ledger is auditable rather than a running
 * total: assessment line → allocation → receipt → remaining balance is a chain
 * somebody can follow backwards. Without it "₱2,000 received" sits against a
 * learner with nothing to say whether it settled tuition or the miscellaneous
 * fee, and the school finds out which at clearance time.
 */
class StudentPaymentAllocation extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(StudentPayment::class, 'student_payment_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(StudentAssessmentItem::class, 'student_assessment_item_id');
    }
}
