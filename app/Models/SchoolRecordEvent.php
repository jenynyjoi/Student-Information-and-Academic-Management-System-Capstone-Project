<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry in a record transfer's communication timeline.
 *
 * Chasing a record from another school is mostly a sequence of phone calls and
 * emails, and the only way that work is visible later — to the Registrar who
 * inherits the case, or to a parent asking why their child is still
 * Temporarily Enrolled — is if each contact was written down with its date,
 * channel and outcome. That is what these rows are.
 */
class SchoolRecordEvent extends Model
{
    protected $guarded = [];

    public function request(): BelongsTo
    {
        return $this->belongsTo(SchoolRecordRequest::class, 'school_record_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
