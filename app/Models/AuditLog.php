<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'actor_id',
        'actor_name',
        'actor_role',
        'action',
        'subject',
        'kind',
        'severity',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(string $action, string $subject, string $kind, string $severity = 'info'): self
    {
        $actor = auth()->user();

        return self::create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'System',
            'actor_role' => $actor?->role,
            'action' => $action,
            'subject' => $subject,
            'kind' => $kind,
            'severity' => $severity,
        ]);
    }
}
