<?php

namespace App\Models;

use App\Support\SchoolGovernance;
use Illuminate\Database\Eloquent\Model;

/**
 * Who the school is — the identity the DepEd exporters print in their headers.
 *
 * One row. A school has one identity, and a table that could hold two would
 * eventually be asked which one is real.
 *
 * These values used to live in `.env`, which meant a school could not correct
 * its own division code without a deploy. `config('mmsc.school.*')` is still
 * the fallback, so nothing changes until somebody fills this in.
 */
class SchoolProfile extends Model
{
    protected $guarded = [];

    /** Config key each column falls back to when the school has left it blank. */
    public const CONFIG_FALLBACKS = [
        'name' => 'mmsc.school.name',
        'deped_school_id' => 'mmsc.school.deped_id',
        'region' => 'mmsc.school.region',
        'division' => 'mmsc.school.division',
        'district' => 'mmsc.school.district',
        'curriculum' => 'mmsc.school.curriculum',
        'address' => 'mmsc.school.address',
        'registrar_name' => 'mmsc.school.registrar_name',
        'principal_name' => 'mmsc.school.principal_name',
        'contact_number' => 'mmsc.school.registrar_phone',
        'email' => 'mmsc.school.registrar_email',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => SchoolGovernance::forget());
        static::deleted(fn () => SchoolGovernance::forget());
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
