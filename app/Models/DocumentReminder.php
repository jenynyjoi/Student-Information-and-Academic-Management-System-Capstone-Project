<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A record that MMSC told a family about an outstanding enrollment document.
 *
 * Every field the message was built from is copied here rather than joined to,
 * because a reminder is evidence of what was said on a date: the deadline may
 * be moved afterwards and the document may be received and cleared, but neither
 * may rewrite the notice that already went out.
 */
class DocumentReminder extends Model
{
    public const MANUAL = 'manual';

    public const AUTOMATIC = 'automatic';

    public const SENT = 'sent';

    public const FAILED = 'failed';

    public const PENDING = 'pending';

    /** @var array<string, string> */
    public const DELIVERY_LABELS = [
        self::SENT => 'Sent',
        self::FAILED => 'Failed',
        self::PENDING => 'Pending',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'deadline_at' => 'date',
            'sent_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(AdmissionDocument::class, 'admission_document_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    public function deliveryLabel(): string
    {
        return self::DELIVERY_LABELS[$this->delivery_status] ?? 'Pending';
    }
}
