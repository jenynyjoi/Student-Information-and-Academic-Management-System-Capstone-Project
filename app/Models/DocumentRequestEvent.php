<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One line of a document request's activity log.
 *
 * Append-only in practice: nothing edits or deletes these. The actor's name is
 * denormalised alongside the id so a staff member leaving the school cannot
 * blank out who did what, and the description is stored as written rather than
 * rebuilt from the request's current state — the log records what was true on
 * the day, not what is true now.
 */
class DocumentRequestEvent extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['visible_to_family' => 'boolean'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class, 'document_request_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
