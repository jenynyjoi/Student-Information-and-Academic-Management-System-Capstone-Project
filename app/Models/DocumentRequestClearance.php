<?php

namespace App\Models;

use App\Support\DocumentTimeline;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentRequestClearance extends Model
{
    public const PENDING = 'pending';

    public const CLEARED = 'cleared';

    public const UNCLEARED = 'uncleared';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'bypassed' => 'array',
            'acted_at' => 'datetime',
            'due_at' => 'datetime',
            'last_reminded_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function documentRequest(): BelongsTo
    {
        return $this->belongsTo(DocumentRequest::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }

    /** @return array<string, mixed> */
    public function timeline(): array
    {
        return DocumentTimeline::forOffice($this);
    }
}
