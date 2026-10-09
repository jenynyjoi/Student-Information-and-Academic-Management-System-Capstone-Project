<?php

namespace App\Models;

use App\Support\AdmissionAssessor;
use App\Support\Lrn;
use App\Support\OnsiteScheduler;
use App\Support\SchoolCalendar;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdmissionApplication extends Model
{
    public const PLACEHOLDER_EMAIL_DOMAIN = 'mmsc.local';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    /**
     * The Registrar pipeline, in lifecycle order. Distinct from `status`, which
     * only records whether the applicant has submitted the form.
     *
     * "Pending Review — Resubmission" is deliberately NOT a state here: it is
     * REVIEW_PENDING plus the `resubmission` flag, so a replacement upload
     * re-opens review without inventing a parallel workflow branch.
     */
    public const REVIEW_PENDING = 'pending_review';

    public const REVIEW_FOR_RESUBMISSION = 'for_resubmission';

    public const REVIEW_AWAITING_ONSITE = 'approved_awaiting_onsite';

    public const REVIEW_AWAITING_PAYMENT = 'awaiting_payment';

    /**
     * Payment received and receipted by the Cashier. A separate state from
     * Awaiting Payment because it is the Accounting office, not the Registrar,
     * that says money arrived — and the Registrar's final step is gated on it.
     */
    public const REVIEW_PAYMENT_CLEARED = 'payment_cleared';

    public const REVIEW_TEMPORARILY_ENROLLED = 'temporarily_enrolled';

    public const REVIEW_OFFICIALLY_ENROLLED = 'officially_enrolled';

    public const REVIEW_REJECTED = 'rejected';

    public const REVIEW_EXPIRED = 'expired';

    /** @var array<string, string> */
    public const REVIEW_STATUSES = [
        self::REVIEW_PENDING => 'Pending Review',
        self::REVIEW_FOR_RESUBMISSION => 'For Resubmission',
        self::REVIEW_AWAITING_ONSITE => 'Approved – Awaiting Onsite',
        self::REVIEW_AWAITING_PAYMENT => 'Awaiting Payment',
        self::REVIEW_PAYMENT_CLEARED => 'Payment Cleared',
        self::REVIEW_TEMPORARILY_ENROLLED => 'Temporarily Enrolled',
        self::REVIEW_OFFICIALLY_ENROLLED => 'Officially Enrolled',
        self::REVIEW_REJECTED => 'Rejected',
        self::REVIEW_EXPIRED => 'Expired / Forfeited',
    ];

    /**
     * Chip colours per review status, shared by the queue table and the detail
     * panel so a status never reads as two different things on one screen.
     *
     * @var array<string, array{bg: string, fg: string}>
     */
    public const REVIEW_STATUS_COLORS = [
        self::REVIEW_PENDING => ['bg' => '#e0f2fe', 'fg' => '#0284c7'],
        self::REVIEW_FOR_RESUBMISSION => ['bg' => '#ffedd5', 'fg' => '#c2410c'],
        self::REVIEW_AWAITING_ONSITE => ['bg' => '#ede9fe', 'fg' => '#6d28d9'],
        self::REVIEW_AWAITING_PAYMENT => ['bg' => '#fef9c3', 'fg' => '#a16207'],
        self::REVIEW_PAYMENT_CLEARED => ['bg' => '#ccfbf1', 'fg' => '#0f766e'],
        self::REVIEW_TEMPORARILY_ENROLLED => ['bg' => '#fef3c7', 'fg' => '#a16207'],
        self::REVIEW_OFFICIALLY_ENROLLED => ['bg' => '#dcfce7', 'fg' => '#15803d'],
        self::REVIEW_REJECTED => ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
        self::REVIEW_EXPIRED => ['bg' => '#f1f5f9', 'fg' => '#475569'],
    ];

    /**
     * States an application may still expire out of. Once it has been verified
     * on-site, rejected, or enrolled, the validity clock stops mattering.
     *
     * @var array<int, string>
     */
    public const EXPIRABLE_REVIEW_STATUSES = [
        self::REVIEW_PENDING,
        self::REVIEW_FOR_RESUBMISSION,
        self::REVIEW_AWAITING_ONSITE,
    ];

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

    /** @var array<string, string> */
    public const SCHOOL_TYPES = [
        'Public' => 'Public',
        'Private' => 'Private',
        'International' => 'International',
        'Homeschool' => 'Homeschool',
        'ALS' => 'ALS',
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
        ],
        'voucher' => [
            'name' => 'SHS Voucher / QVA Certificate',
            'note' => "The Registrar verifies your voucher / QVA details. Subsidy amounts follow DepEd's current E-GASTPE guidelines",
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

    public function setLrnAttribute(mixed $value): void
    {
        $this->attributes['lrn'] = Lrn::normalize($value);
    }

    public function getSchoolYearCompletedAttribute(?string $value): ?string
    {
        return self::normalizeSchoolYearLabel($value);
    }

    public function setSchoolYearCompletedAttribute(?string $value): void
    {
        $this->attributes['school_year_completed'] = self::normalizeSchoolYearLabel($value);
    }

    public function getSchoolYearCompletedOtherAttribute(?string $value): ?string
    {
        return self::normalizeSchoolYearLabel($value);
    }

    public function setSchoolYearCompletedOtherAttribute(?string $value): void
    {
        $this->attributes['school_year_completed_other'] = self::normalizeSchoolYearLabel($value);
    }

    protected function casts(): array
    {
        return [
            'no_middle_name' => 'boolean',
            'has_sibling' => 'boolean',
            'siblings' => 'array',
            'date_of_birth' => 'date',
            'consent_at' => 'datetime',
            'submitted_at' => 'datetime',
            'resubmission' => 'boolean',
            // Nullable on purpose — null means "not asked yet", which is not
            // the same as a family declining. The cast keeps null as null.
            'student_portal_opt_in' => 'boolean',
            'onsite_scheduled_at' => 'datetime',
            'onsite_verified_at' => 'datetime',
            'enrolled_at' => 'datetime',
            'rejected_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_walk_in' => 'boolean',
            'walked_in_at' => 'datetime',
        ];
    }

    /**
     * The dropdown/option lists the Program and Personal steps are built
     * from — one source shared by the online form ({@see
     * \App\Http\Controllers\Admission\AdmissionPageController}) and the
     * Registrar's walk-in intake form, so they can never drift apart.
     *
     * @return array<string, mixed>
     */
    public static function formOptions(): array
    {
        preg_match('/^(\d{4})-\d{4}$/', SchoolCalendar::activeAcademicYear(), $matches);
        $activeStartYear = (int) ($matches[1] ?? 0);

        return [
            'gradeLevels' => self::GRADE_LEVELS,
            'shsTracks' => self::SHS_TRACKS,
            'shsStrands' => self::SHS_STRANDS,
            'applicantTypes' => self::APPLICANT_TYPES,
            'voucherTypes' => array_keys(self::VOUCHER_TYPES),
            'lastGradesByLevel' => [
                'elem' => collect(range(1, 6))->map(fn (int $grade) => 'Grade '.$grade)->all(),
                'jhs' => collect(range(7, 10))->map(fn (int $grade) => 'Grade '.$grade)->all(),
                'shs' => collect(range(11, 12))->map(fn (int $grade) => 'Grade '.$grade)->all(),
            ],
            'nationalities' => ['Filipino', 'American', 'Australian', 'Canadian', 'Chinese', 'Indian', 'Japanese', 'Korean', 'Singaporean'],
            'religions' => ['Roman Catholic', 'Christian / Born Again', 'Iglesia ni Cristo', 'Islam'],
            'motherTongues' => ['Tagalog', 'English', 'Cebuano / Bisaya', 'Ilocano', 'Hiligaynon', 'Bicolano', 'Waray', 'Kapampangan', 'Pangasinan'],
            'schoolYears' => collect(range(1, 5))
                ->map(fn (int $yearsAgo) => sprintf(
                    'SY %d-%d',
                    $activeStartYear - $yearsAgo,
                    $activeStartYear - $yearsAgo + 1,
                ))
                ->push('Other')
                ->all(),
        ];
    }

    public static function normalizeSchoolYearLabel(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return preg_replace('/\s*[-–—]\s*/u', '-', trim($value)) ?? trim($value);
    }

    public static function isSchoolYearLabel(mixed $value): bool
    {
        if (! is_string($value) || ! preg_match('/^SY (\d{4})-(\d{4})$/', $value, $matches)) {
            return false;
        }

        return (int) $matches[2] === (int) $matches[1] + 1;
    }

    /**
     * Public-school Grade 10 completers entering Grade 11 qualify for the
     * public JHS graduate voucher route without submitting a voucher document.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function automaticVoucherType(array $attributes): ?string
    {
        return ($attributes['grade_level'] ?? null) === 'shs'
            && ($attributes['applicant_type'] ?? null) === 'new'
            && ($attributes['prev_school_type'] ?? null) === 'Public'
            ? 'Public JHS Graduate'
            : null;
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

        if ($this->source === 'balik_aral' && $this->voucherDocument() !== null && ! in_array($this->voucherDocument(), $keys, true)) {
            $keys[] = $this->voucherDocument();
        } elseif ($this->isShsVoucherApplicant() && ! $this->hasAutomaticPublicJhsVoucher()) {
            $keys[] = 'voucher';
        }

        /*
         * What Settings says, layered over what the form derived.
         *
         * The derivation above is still the default and still owns
         * applicability — it knows this applicant declared a voucher, or is a
         * transferee, in a way a static rule cannot. Settings can then add a
         * document the school also wants at this grade, or mark a derived one
         * optional. With no rows configured this loop does nothing, which is
         * what keeps a school that has never opened Settings behaving exactly
         * as it did.
         */
        // The same entry grade the Cashier's assessment derives — the form only
        // captures a band, and two derivations of "which grade is this" would
        // eventually disagree about which requirements a learner owes.
        $configured = DocumentRequirement::forContext(
            AdmissionAssessor::entryGrade($this),
            $this->applicant_type,
        );
        $optional = [];

        foreach ($configured as $key => $required) {
            if (! in_array($key, DocumentRequirement::CONFIGURABLE, true)) {
                continue;
            }

            // Subsidy paperwork is tied to the applicant's declaration, not
            // to a school-wide requirement row. A voucher rule in Settings
            // must never make a NON-VOUCHER applicant owe a voucher document.
            if (in_array($key, ['esc', 'voucher'], true) && ! in_array($key, $keys, true)) {
                continue;
            }

            if ($key === 'voucher' && $this->hasAutomaticPublicJhsVoucher()) {
                continue;
            }

            if ($required && ! in_array($key, $keys, true)) {
                $keys[] = $key;
            }

            if (! $required) {
                $optional[$key] = true;
            }
        }

        [$reportCardName, $reportCardNote] = $this->reportCardLabel();

        // Every key above is already conditional on genuinely applying to this
        // applicant (requiresDocument(), isEscGrantee(), isShsVoucherApplicant())
        // — nothing is ever added to the checklist unless it's owed, so once a
        // key is on the list at all it is required, full stop. This is what
        // makes a declared ESC/voucher subsidy an actual gate rather than an
        // unverifiable claim that rides through to enrollment.
        return array_map(fn (string $key) => [
            'key' => $key,
            'name' => $key === 'sf9' ? $reportCardName : self::DOCUMENT_DEFS[$key]['name'],
            'note' => $key === 'sf9' ? $reportCardNote : self::DOCUMENT_DEFS[$key]['note'],
            'required' => ! isset($optional[$key]),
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

    private function hasAutomaticPublicJhsVoucher(): bool
    {
        return $this->voucher_status === 'yes'
            && $this->voucher_type === self::automaticVoucherType($this->attributes);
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

                // A walk-in document has no scan at all — the Registrar sighted
                // the original in person instead, the same "hard copy sighted"
                // meaning `verified_original` carries everywhere else.
                if ($row->status === AdmissionDocument::VERIFIED_ORIGINAL) {
                    return false;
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
     * The onsite scheduler holds this table's day occupancy for the life of a
     * request, so any write has to say so. The booking path itself does not
     * rely on the cache — it re-counts under a row lock — but a screen redrawn
     * after a mutation in the same request must not quote a stale figure.
     */
    protected static function booted(): void
    {
        static::saved(fn () => OnsiteScheduler::forgetOccupancy());
        static::deleted(fn () => OnsiteScheduler::forgetOccupancy());
    }

    public function assessment(): HasOne
    {
        return $this->hasOne(AdmissionAssessment::class, 'admission_application_id');
    }

    /**
     * The learner record this application became, once the Registrar enrolled
     * them — null for everything still in the pipeline.
     *
     * Exists so a queue screen can eager-load it. Without the relation the only
     * way to ask was a keyed query per application, which is one round trip
     * each on the review queue.
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'admission_application_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(AdmissionPayment::class, 'admission_application_id')->orderBy('paid_at');
    }

    /* ---------------------------------------------------------------------
     | Registrar review
     |-------------------------------------------------------------------- */

    public function reviewStatusLabel(): string
    {
        $label = self::REVIEW_STATUSES[$this->review_status] ?? 'Draft';

        // The resubmission flag is a secondary badge on Pending Review, not a
        // state of its own — see REVIEW_PENDING.
        return $this->review_status === self::REVIEW_PENDING && $this->resubmission
            ? $label.' — Resubmission'
            : $label;
    }

    /** @return array{bg: string, fg: string} */
    public function reviewStatusColor(): array
    {
        return self::REVIEW_STATUS_COLORS[$this->review_status] ?? ['bg' => '#f1f5f9', 'fg' => '#475569'];
    }

    public function isTerminal(): bool
    {
        return in_array($this->review_status, [self::REVIEW_REJECTED, self::REVIEW_EXPIRED], true);
    }

    /**
     * The documents actually under review, in checklist order. Reads from the
     * checklist rather than the rows so a document the applicant never touched
     * still appears (as Pending) instead of quietly vanishing from the queue.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function reviewChecklist(): Collection
    {
        $rows = $this->documents->keyBy('doc_key');

        return collect($this->documentChecklist())
            ->map(fn (array $doc) => ['definition' => $doc, 'row' => $rows->get($doc['key'])]);
    }

    /**
     * Every required document has been dealt with — verified, or deferred with
     * an approved To Follow whose affidavit (if one was demanded) is verified.
     * This is the gate on "Approve & Schedule Onsite".
     */
    public function digitalScreeningComplete(): bool
    {
        return $this->reviewChecklist()->every(function (array $entry) {
            if (! $entry['definition']['required']) {
                return true;
            }

            return $entry['row'] !== null && $entry['row']->isCleared();
        });
    }

    /**
     * Document rows that still belong to this applicant's checklist.
     *
     * The checklist is derived from their own answers, so editing the form can
     * strand a row for a document MMSC no longer asks them for. Such a row must
     * not gate anything: the Registrar's screen iterates the checklist, so an
     * orphan is invisible there — a stale `to_follow_pending` on one would
     * block "Approve & Schedule Onsite" with no card anywhere offering the
     * decision that unblocks it.
     */
    public function relevantDocuments(): Collection
    {
        $keys = collect($this->documentChecklist())->pluck('key')->all();

        return $this->documents->filter(fn (AdmissionDocument $doc) => in_array($doc->doc_key, $keys, true));
    }

    /** A To Follow request still sitting on the Registrar's desk. */
    public function hasPendingToFollow(): bool
    {
        return $this->relevantDocuments()
            ->contains(fn (AdmissionDocument $doc) => $doc->status === AdmissionDocument::TO_FOLLOW_PENDING);
    }

    /** Approved deferrals still owed to MMSC — what keeps enrollment temporary. */
    public function outstandingToFollow(): Collection
    {
        return $this->relevantDocuments()
            ->filter(fn (AdmissionDocument $doc) => $doc->status === AdmissionDocument::TO_FOLLOW_APPROVED);
    }

    /** Documents the applicant has been asked to replace. */
    public function flaggedDocuments(): Collection
    {
        return $this->relevantDocuments()
            ->filter(fn (AdmissionDocument $doc) => $doc->status === AdmissionDocument::FOR_RESUBMISSION);
    }

    /**
     * Whether enrollment can only be temporary: something eligible was deferred
     * and MMSC is still waiting for it. Distinct from {@see isProvisional()},
     * which answers the applicant-facing question at submission time.
     */
    public function enrollsTemporarily(): bool
    {
        return $this->outstandingToFollow()->isNotEmpty();
    }

    /**
     * The contact address used for family-facing notices and Parent Portal
     * credentials. A walk-in never has a Google address to fall back to.
     */
    public function contactEmail(): ?string
    {
        if ($this->is_walk_in) {
            return filled($this->guardian_email) ? $this->guardian_email : null;
        }

        return $this->guardian_email ?: $this->google_email;
    }

    public static function isPlaceholderEmail(?string $email): bool
    {
        return filled($email)
            && str_ends_with(strtolower(trim($email)), '@'.self::PLACEHOLDER_EMAIL_DOMAIN);
    }

    /** Guard every walk-in boundary that can notify or create a parent login. */
    public function assertWalkInContactEmail(): void
    {
        if (! $this->is_walk_in) {
            return;
        }

        if (blank($this->guardian_email)) {
            throw ValidationException::withMessages([
                'guardian_email' => 'Enter the guardian\'s email address before continuing.',
            ]);
        }

        if (self::isPlaceholderEmail($this->guardian_email)) {
            throw ValidationException::withMessages([
                'guardian_email' => 'Use a real guardian email address, not an internal placeholder address.',
            ]);
        }
    }

    /**
     * The validity deadline for a freshly submitted application, or null when
     * MMSC has switched expiration off.
     */
    public static function validityDeadline(DateTimeInterface $from): ?Carbon
    {
        $days = config('mmsc.admission.validity_days');

        return $days ? Carbon::parse($from)->addDays((int) $days) : null;
    }

    /** Portal account types owed to this applicant's grade band. */
    public function portalAccountTypes(): array
    {
        return config("mmsc.admission.portal_accounts.{$this->grade_level}", ['parent']);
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
