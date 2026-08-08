<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class AdmissionApplication extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    /**
     * Entry grade levels. New students may only apply to an entry grade —
     * anyone entering Grades 2–6, 8–10, or 12 applies as a Transferee.
     *
     * @var array<string, string>
     */
    public const GRADE_LEVELS = [
        'elem' => 'Elementary (Grade 1)',
        'jhs' => 'Junior High School (Grade 7)',
        'shs' => 'Senior High School (Grade 11)',
    ];

    /** @var array<string, string> */
    public const SHS_TRACKS = [
        'academic' => 'Academic Strand',
        'techvoc' => 'TechPro (TVL)',
    ];

    /** @var array<string, array<int, array<string, string>>> */
    public const SHS_STRANDS = [
        'academic' => [
            ['value' => 'stem', 'label' => 'STEM — Science, Technology, Engineering & Math'],
            ['value' => 'abm', 'label' => 'ABM — Accountancy, Business & Management'],
            ['value' => 'humss', 'label' => 'HUMSS — Humanities & Social Sciences'],
        ],
        'techvoc' => [
            ['value' => 'ict', 'label' => 'ICT — Information & Communications Technology'],
            ['value' => 'tourism', 'label' => 'Tourism'],
            ['value' => 'cookery', 'label' => 'Cookery'],
            ['value' => 'industrial-arts', 'label' => 'Industrial Arts'],
            ['value' => 'bread-pastry', 'label' => 'Bread & Pastry Production'],
        ],
    ];

    /** @var array<string, string> */
    public const APPLICANT_TYPES = [
        'new' => 'New Student',
        'transferee' => 'Transferee',
    ];

    /**
     * Every document the admission process knows about. `required` defaults to
     * true; `allow_to_follow` marks documents that may be deferred to after
     * enrollment (a school-to-school request) instead of uploaded now.
     *
     * @var array<string, array<string, mixed>>
     */
    public const DOCUMENT_DEFS = [
        'psa' => ['name' => 'NSO/PSA Birth Certificate', 'note' => 'Required for all applicants'],
        'photo' => ['name' => '2x2 ID Photo', 'note' => 'Recent photo, white background, formal attire'],
        'moral' => ['name' => 'Certificate of Good Moral Character', 'note' => 'Required from Grade 7 onward'],
        'voucher' => ['name' => 'ESC / Voucher Certificate', 'note' => 'If applicable for subsidy verification', 'required' => false],
        'form137' => ['name' => 'Form 137 / SF10', 'note' => 'Or a school-to-school request submitted after enrollment. If unavailable, applicant may be flagged as "to follow" or enrolled temporarily', 'allow_to_follow' => true],
    ];

    /** @var array<string, array<int, string>> */
    public const GRADE_DOCUMENTS = [
        'elem' => ['psa', 'photo'],
        'jhs' => ['psa', 'moral', 'photo'],
        'shs' => ['psa', 'moral', 'photo', 'voucher'],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'no_middle_name' => 'boolean',
            'has_sibling' => 'boolean',
            'siblings' => 'array',
            'date_of_birth' => 'date',
            'consent_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(AdmissionDocument::class);
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    public function getFullNameAttribute(): string
    {
        return collect([$this->first_name, $this->middle_name, $this->last_name, $this->suffix])
            ->filter()
            ->implode(' ');
    }

    /**
     * The document checklist for this application, derived from grade level and
     * applicant type. Transferees additionally owe Form 137/SF10 and a good
     * moral certificate regardless of grade level.
     *
     * @return array<int, array<string, mixed>>
     */
    public function documentChecklist(): array
    {
        $keys = self::GRADE_DOCUMENTS[$this->grade_level] ?? ['psa', 'photo'];

        if ($this->applicant_type === 'transferee') {
            if (! in_array('moral', $keys, true)) {
                $keys[] = 'moral';
            }
            $keys[] = 'form137';
        }

        return array_map(fn (string $key) => [
            'key' => $key,
            'name' => self::DOCUMENT_DEFS[$key]['name'],
            'note' => self::DOCUMENT_DEFS[$key]['note'],
            'required' => self::DOCUMENT_DEFS[$key]['required'] ?? true,
            'allow_to_follow' => self::DOCUMENT_DEFS[$key]['allow_to_follow'] ?? false,
        ], $keys);
    }

    /**
     * Document keys that must be satisfied (uploaded, or marked "to follow"
     * where that is permitted) before the application can be submitted.
     *
     * @return array<int, string>
     */
    public function missingRequiredDocuments(): array
    {
        $existing = $this->documents->keyBy('doc_key');

        return collect($this->documentChecklist())
            ->filter(function (array $doc) use ($existing) {
                if (! $doc['required']) {
                    return false;
                }

                $row = $existing->get($doc['key']);

                if (! $row) {
                    return true;
                }

                // "To follow" only clears the requirement where it is allowed.
                if ($row->to_follow) {
                    return ! $doc['allow_to_follow'];
                }

                return $row->path === null;
            })
            ->pluck('key')
            ->values()
            ->all();
    }

    /**
     * Allocate the next reference code for the academic year, e.g. MMSC-2026-00842.
     * Locks the table's matching rows so two concurrent submissions can't collide.
     */
    public static function generateReferenceCode(string $academicYear): string
    {
        $year = explode('-', $academicYear)[0];
        $prefix = "MMSC-{$year}-";

        return DB::transaction(function () use ($prefix) {
            $last = static::query()
                ->where('reference_code', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('reference_code')
                ->value('reference_code');

            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            return $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
        });
    }
}
