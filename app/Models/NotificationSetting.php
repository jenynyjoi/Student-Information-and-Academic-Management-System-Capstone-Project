<?php

namespace App\Models;

use App\Support\SchoolCalendar;
use Illuminate\Database\Eloquent\Model;

/**
 * Whether a given notice is sent at all.
 *
 * A flat list of switches, deliberately — not a workflow builder. What a school
 * actually needs is to stop a reminder going out while the office sorts
 * something out, not to compose new notification types from a screen.
 *
 * **A missing row means ON.** Every one of these already sends today, so the
 * absence of a row has to mean the behaviour the system already has; if it
 * meant OFF, deploying this table would silently stop the school's mail. That
 * is the opposite of the `student_clearances` rule, and for the opposite
 * reason: silence on a *sign-off* is nobody having looked and must never read
 * as approval, while silence here is simply nobody having changed anything.
 */
class NotificationSetting extends Model
{
    /**
     * The notices the school may switch off, and what each one is.
     *
     * `group` is only for laying the screen out. `note` says exactly what stops
     * being sent — an administrator turning something off should not have to
     * guess which email that was.
     *
     * @var array<string, array<string, string>>
     */
    public const CATALOG = [
        'document_reminder' => [
            'group' => 'Documents',
            'label' => 'Missing document reminders',
            'note' => 'The scheduled reminders to families still owing a deferred document, on the cadence in the admission config. The Registrar\'s manual Send Reminder button keeps working either way — that one is a deliberate act, not an automatic send.',
        ],
        'document_resubmission' => [
            'group' => 'Documents',
            'label' => 'Document flagged for resubmission',
            'note' => 'Tells the family a document was rejected and needs replacing. Switching this off leaves them nothing to act on, so leave it on unless the office is contacting them another way.',
        ],
        'record_request' => [
            'group' => 'Documents',
            'label' => 'Document and SF10 request updates',
            'note' => 'Decisions on a family\'s document request — released, on hold, or ready for pickup.',
        ],
        'clearance_reminder' => [
            'group' => 'Clearance',
            'label' => 'Clearance reminders',
            'note' => 'Nudges an office that has not signed off on a learner who is waiting.',
        ],
        'reenrollment_reminder' => [
            'group' => 'Enrollment',
            'label' => 'Re-enrollment reminders',
            'note' => 'Reminds a family to confirm whether their child is returning, during the re-enrollment window.',
        ],
        'enrollment_confirmation' => [
            'group' => 'Enrollment',
            'label' => 'Enrollment confirmation',
            'note' => 'The confirmation a family receives once a learner is enrolled for the year.',
        ],
        'account_invitation' => [
            'group' => 'Accounts',
            'label' => 'Portal account invitations',
            'note' => 'The email carrying a new student or parent their temporary credentials. Off means an account is created with nobody told how to reach it.',
        ],
        'registrar_clearance_alerts' => [
            'group' => 'Registrar in-app alerts',
            'label' => 'Withdrawal clearance alerts',
            'note' => 'Show live pending withdrawal clearances in the Registrar notification bell.',
        ],
        'registrar_document_request_alerts' => [
            'group' => 'Registrar in-app alerts',
            'label' => 'Document and record request alerts',
            'note' => 'Show recent family document requests and inbound school-record requests in the Registrar notification bell.',
        ],
        'registrar_sectioning_alerts' => [
            'group' => 'Registrar in-app alerts',
            'label' => 'Sectioning alerts',
            'note' => 'Show learners awaiting section placement and recently finalized sections in the Registrar notification bell.',
        ],
        'registrar_import_alerts' => [
            'group' => 'Registrar in-app alerts',
            'label' => 'Batch import alerts',
            'note' => 'Show recently completed learner imports in the Registrar notification bell.',
        ],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => SchoolCalendar::forget());
        static::deleted(fn () => SchoolCalendar::forget());
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function label(): string
    {
        return self::CATALOG[$this->setting_key]['label'] ?? $this->setting_key;
    }

    /**
     * Whether this notice is switched on. The one call site everything else
     * uses — see the class note on why an absent row is ON.
     */
    public static function enabled(string $key): bool
    {
        return SchoolCalendar::notificationSettings()[$key] ?? true;
    }
}
