<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * A family asking the Registrar to correct a locked field on the learner record.
 *
 * The fields here are the ones DepEd matches a learner on — name, birth date,
 * LRN — plus the parent/guardian names that appear on every form beside them. A
 * student or parent can never write them directly; they raise one of these, with
 * a document that proves the correction, and the Registrar decides.
 *
 * The ticket is the audit trail, so it is append-only in practice: `decide()`
 * refuses to touch one that has already been decided, and nothing deletes them.
 */
class DataCorrectionRequest extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const STATUS_LABELS = [
        self::PENDING => 'Pending Review',
        self::APPROVED => 'Approved',
        self::REJECTED => 'Rejected',
    ];

    /**
     * The correctable fields, mapped to the `students` column each one writes.
     *
     * Deliberately short. Everything a family can edit for themselves — contact
     * numbers, address, occupation — is not here, because that needs no ticket.
     * What is left is exactly the set that requires evidence.
     *
     * `full_name` is the one entry that does not map to a single column: names
     * are stored as parts, so approving it goes through {@see Student} rather
     * than a blind assignment. See `StudentRecordController::applyCorrection()`.
     */
    public const FIELDS = [
        'full_name' => ['label' => 'Full Name / Spelling', 'column' => null, 'input' => 'text'],
        'lrn' => ['label' => 'Learner Reference Number (LRN)', 'column' => 'lrn', 'input' => 'text'],
        'date_of_birth' => ['label' => 'Date of Birth', 'column' => 'date_of_birth', 'input' => 'date'],
        'father_name' => ['label' => "Father's Name", 'column' => 'father_name', 'input' => 'text'],
        'mother_name' => ['label' => "Mother's Name", 'column' => 'mother_name', 'input' => 'text'],
        'guardian_name' => ['label' => 'Guardian Name', 'column' => 'guardian_name', 'input' => 'text'],
    ];

    /** Formats the mandatory supporting document is accepted in. */
    public const ALLOWED_MIMES = ['pdf', 'png', 'jpg', 'jpeg'];

    public const MAX_UPLOAD_KB = 5120;

    protected $fillable = [
        'student_id',
        'requested_by',
        'requester_role',
        'requester_name',
        'field_key',
        'current_value',
        'requested_value',
        'reason',
        'document_path',
        'document_name',
        'document_mime',
        'document_size',
        'status',
        'decided_by',
        'decided_at',
        'decision_note',
        'applied_value',
    ];

    protected function casts(): array
    {
        return [
            'decided_at' => 'datetime',
            'document_size' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function fieldLabel(): string
    {
        return self::FIELDS[$this->field_key]['label'] ?? $this->field_key;
    }

    /**
     * The field list a portal offers, already carrying what the record says now.
     *
     * Built here rather than in each portal so the Student and Parent screens
     * can never drift on which fields are correctable or what the current value
     * is — and so `open` marks the ones already spoken for.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function optionsFor(Student $student): array
    {
        $open = self::openFieldKeys($student);

        return collect(self::FIELDS)
            ->map(fn (array $meta, string $key) => [
                'key' => $key,
                'label' => $meta['label'],
                'input' => $meta['input'],
                'current' => self::currentValue($student, $key),
                // One open ticket per field. The portal greys these out; the
                // controller refuses them regardless of what the form posts.
                'open' => in_array($key, $open, true),
            ])
            ->values()
            ->all();
    }

    /**
     * The learner record's current answer for a correctable field.
     *
     * `full_name` is assembled from the name parts rather than stored whole —
     * the same reason the Registrar's Edit Info form keeps them apart.
     */
    public static function currentValue(Student $student, string $key): ?string
    {
        if ($key === 'full_name') {
            return $student->fullName();
        }

        $column = self::FIELDS[$key]['column'] ?? null;

        if ($column === null) {
            return null;
        }

        $value = $student->{$column};

        return $value instanceof \DateTimeInterface
            ? $value->format('Y-m-d')
            : ($value === null ? null : (string) $value);
    }

    /**
     * Fields on this learner that already have a ticket awaiting a decision.
     *
     * @return array<int, string>
     */
    public static function openFieldKeys(Student $student): array
    {
        return self::query()
            ->where('student_id', $student->id)
            ->where('status', self::PENDING)
            ->pluck('field_key')
            ->all();
    }

    /**
     * @return Collection<int, self>
     */
    public static function queue(): Collection
    {
        return self::query()
            ->with(['student', 'requester', 'decider'])
            ->where('status', self::PENDING)
            ->orderBy('created_at')
            ->get();
    }
}
