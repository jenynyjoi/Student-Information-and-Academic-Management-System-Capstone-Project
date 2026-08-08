<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermission extends Model
{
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
