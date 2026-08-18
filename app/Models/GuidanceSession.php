<?php

namespace App\Models;

use App\Support\GuidanceClearance;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One counseling or intervention session.
 *
 * **This model carries the only confidential column in the system.**
 * `confidential_notes` is read by `GuidancePortalPresenter` and by nothing
 * else. It must never reach the Registrar, Class Adviser, Accounting, Library,
 * Canteen, School Head, Student or Parent payloads.
 *
 * That is not squeamishness. A learner who believes a counseling room is not
 * private stops using it, and the office loses the only thing that makes it
 * work. When another office legitimately needs to know why a learner is held,
 * it is given {@see GuidanceCase::administrativeReason()} — a separate field
 * written deliberately to be shared.
 *
 * A session never blocks a clearance by existing. Only a requirement or a case
 * marked as bearing on clearance does that; see {@see GuidanceClearance}.
 */
class GuidanceSession extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'next_action_at' => 'date',
            'follow_up_required' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function case(): BelongsTo
    {
        return $this->belongsTo(GuidanceCase::class, 'guidance_case_id');
    }

    public function counselor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counselor_id');
    }

    public static function types(): array
    {
        return (array) config('mmsc.guidance.session_types', []);
    }

    public function isExitInterview(): bool
    {
        return $this->session_type === 'Exit interview';
    }

    /**
     * Everything about this session that is safe outside the Guidance Office.
     *
     * Offered as an explicit method so that any future caller reaching for
     * session data has an obviously-correct thing to reach for, rather than
     * serialising the model and hoping nobody notices the notes came with it.
     *
     * @return array<string, mixed>
     */
    public function administrativeSummary(): array
    {
        return [
            'id' => $this->id,
            'type' => $this->session_type,
            'date' => $this->session_date?->format('M d, Y'),
            'classification' => $this->service_classification,
            'follow_up_required' => (bool) $this->follow_up_required,
        ];
    }
}
