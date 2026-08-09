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
     * Subsidy routes offered on the program step, mapped to the document key
     * each one owes. Matched by exact value, never by substring — "Non-ESC"
     * contains "ESC" and would otherwise be misfiled as an ESC grant.
     *
     * @var array<string, string>
     */
    public const VOUCHER_TYPES = [
        'PEAC ESC Grantee' => 'esc',
        'Public JHS Graduate' => 'voucher',
        'Private JHS Non-ESC Graduate (QVA Applicant)' => 'voucher',
    ];

    /**
     * Every document the admission process knows about. `required` defaults to
     * true; `allow_to_follow` marks documents the applicant may defer past
     * submission (typically because the previous school has not released them
     * yet) instead of uploading now.
     *
     * The SF9's name and note are filled in per applicant by
     * {@see self::reportCardLabel()} — which record is owed depends on the
     * grade being entered.
     *
     * @var array<string, array<string, mixed>>
     */
    public const DOCUMENT_DEFS = [
        'psa' => [
            'name' => 'PSA Birth Certificate',
            'note' => 'Establishes identity, birthdate, and LRN verification in DepEd LIS. Required at online submission',
        ],
        'photo' => [
            'name' => '2x2 Recent ID Picture',
            'note' => 'White background, formal attire — used for your student profile and temporary ID',
        ],
        'sf9' => [
            'name' => 'SF9 / Report Card',
            'note' => 'Your academic record for the last grade completed',
            'allow_to_follow' => true,
        ],
        'moral' => [
            'name' => 'Certificate of Good Moral Character',
            'note' => 'Conduct verification prior to sectioning',
            'allow_to_follow' => true,
        ],
        'completion' => [
            'name' => 'Certificate of Completion / Diploma',
            'note' => 'Proof of completing the previous education cycle',
        ],
        'esc' => [
            'name' => 'ESC Documentation',
            'note' => 'Your ESC grantee paperwork — the Registrar verifies this against PEAC records',
            'required' => false,
        ],
        'voucher' => [
            'name' => 'SHS Voucher / QVA Certificate',
            'note' => "The Registrar verifies your voucher / QVA details. Subsidy amounts follow DepEd's current E-GASTPE guidelines",
            'required' => false,
        ],
    ];

    /**
     * Which SF9 the applicant owes, keyed "{grade_level}:{applicant_type}".
     * New students enter at Grade 1/7/11; a transferee at the same level is
     * entering somewhere inside that band, so the latest available card — or a
     * certification of the last grade completed — is what applies instead.
     *
     * @var array<string, array<int, string>>
     */
    private const REPORT_CARD_LABELS = [
        'elem:new' => ['Kindergarten Completion Record', 'Your Kindergarten progress report or completion record'],
        'jhs:new' => ['Grade 6 SF9 / Report Card', 'Your Grade 6 report card'],
        'shs:new' => ['Grade 10 SF9 / Report Card', 'Your Grade 10 report card'],
        'shs:transferee' => ['Grade 11 SF9 / Report Card', 'Your Grade 11 report card'],
    ];

    /**
     * Deferring one of these leaves the applicant provisionally enrolled: they
     * may pay and be sectioned, but the Class Adviser has to sight the original
     * on Orientation Day before enrollment counts as official.
     *
     * @var array<int, string>
     */
    public const PROVISIONAL_DOCUMENTS = ['sf9'];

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
     * The document checklist for this application.
     *
     * Only three documents are asked of everyone: proof of identity, a photo,
     * and the academic record for the last grade completed. Everything else is
     * conditional and stays hidden unless it actually applies to this
     * applicant, so nobody is prompted for paperwork DepEd doesn't ask for.
     *
     * @return array<int, array<string, mixed>>
     */
    public function documentChecklist(): array
    {
        // Online admission only ever serves learners new to MMSC, so the birth
        // certificate is always owed here — a continuing student's copy is
        // already on file and DepEd treats it as a once-per-K-12 submission.
        $keys = ['psa', 'photo', 'sf9'];

        if ($this->requiresDocument('good_moral_for')) {
            $keys[] = 'moral';
        }

        if ($this->requiresDocument('completion_for')) {
            $keys[] = 'completion';
        }

        if ($this->isEscGrantee()) {
            $keys[] = 'esc';
        }

        if ($this->isShsVoucherApplicant()) {
            $keys[] = 'voucher';
        }

        [$reportCardName, $reportCardNote] = $this->reportCardLabel();

        return array_map(fn (string $key) => [
            'key' => $key,
            'name' => $key === 'sf9' ? $reportCardName : self::DOCUMENT_DEFS[$key]['name'],
            'note' => $key === 'sf9' ? $reportCardNote : self::DOCUMENT_DEFS[$key]['note'],
            'required' => self::DOCUMENT_DEFS[$key]['required'] ?? true,
            'allow_to_follow' => self::DOCUMENT_DEFS[$key]['allow_to_follow'] ?? false,
        ], $keys);
    }

    /**
     * Resolve the SF9 label for the grade being entered. Transferees fall
     * through to the generic wording, since the band they are entering
     * (Grades 2–6, 8–10) doesn't pin down a single prior grade.
     *
     * @return array<int, string>
     */
    private function reportCardLabel(): array
    {
        $key = "{$this->grade_level}:{$this->applicant_type}";

        if (isset(self::REPORT_CARD_LABELS[$key])) {
            return self::REPORT_CARD_LABELS[$key];
        }

        if ($this->applicant_type === 'transferee') {
            return [
                'SF9 / Report Card',
                'Your latest report card, or a certification of the last grade completed',
            ];
        }

        return [self::DOCUMENT_DEFS['sf9']['name'], self::DOCUMENT_DEFS['sf9']['note']];
    }

    /**
     * Whether a school-policy document applies, per `config/mmsc.php`. A
     * configured token matches the applicant type, the grade level, or the
     * "{grade_level}:{applicant_type}" pair.
     */
    private function requiresDocument(string $policy): bool
    {
        $tokens = config("mmsc.admission.documents.{$policy}", []);

        return array_intersect($tokens, [
            $this->applicant_type,
            $this->grade_level,
            "{$this->grade_level}:{$this->applicant_type}",
        ]) !== [];
    }

    /** The subsidy document owed for the declared voucher route, if any. */
    private function voucherDocument(): ?string
    {
        if ($this->voucher_status !== 'yes') {
            return null;
        }

        return self::VOUCHER_TYPES[$this->voucher_type] ?? null;
    }

    /** ESC paperwork is asked for only from a self-declared ESC grantee. */
    private function isEscGrantee(): bool
    {
        return $this->voucherDocument() === 'esc';
    }

    /**
     * The SHS voucher belongs to incoming Grade 11 learners who declared a
     * voucher route other than ESC (public JHS graduate, or QVA applicant).
     */
    private function isShsVoucherApplicant(): bool
    {
        return $this->grade_level === 'shs'
            && $this->applicant_type === 'new'
            && $this->voucherDocument() === 'voucher';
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
     * True when the applicant deferred a document that gates official
     * enrollment — they enroll as TEMPORARILY ENROLLED until it is sighted.
     */
    public function isProvisional(): bool
    {
        return $this->documents
            ->whereIn('doc_key', self::PROVISIONAL_DOCUMENTS)
            ->where('to_follow', true)
            ->isNotEmpty();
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
