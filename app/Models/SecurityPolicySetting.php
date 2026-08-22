<?php

namespace App\Models;

use App\Support\SecurityPolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The school's sign-in rules. One row.
 *
 * Read everywhere through {@see SecurityPolicy}, never queried directly — the
 * login path reads it on every attempt, so it is cached and invalidated here
 * rather than by each caller remembering to.
 *
 * Named `SecurityPolicySetting` rather than `SecurityPolicy` because the
 * support class already holds that name, and the support class is what the rest
 * of the application should be talking to.
 */
class SecurityPolicySetting extends Model
{
    protected $table = 'security_policies';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'require_2fa_for_privileged' => 'boolean',
            'password_requires_upper' => 'boolean',
            'password_requires_number' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => SecurityPolicy::forget());
        static::deleted(fn () => SecurityPolicy::forget());
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
