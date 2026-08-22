<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
    /**
     * The four levels, and deliberately only four.
     *
     * A matrix nobody can read is a matrix nobody checks, so the grid stays
     * small enough to take in at a glance rather than growing a flag per
     * button. `own` is the one that does real work — it is how an adviser holds
     * their own section and their own clearance without holding anybody else's.
     *
     * @var array<string, string>
     */
    public const LEVELS = [
        'full' => 'Full',
        'own' => 'Own only',
        'view' => 'View',
        'none' => 'None',
    ];

    protected $fillable = [
        'role',
        'capability_key',
        'level',
    ];

    public function capability()
    {
        return $this->belongsTo(Capability::class, 'capability_key', 'key');
    }
}
