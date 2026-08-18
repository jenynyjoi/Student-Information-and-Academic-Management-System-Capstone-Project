<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * One batch import — the audit record the Registrar can point at months later.
 *
 * Stores counters and the uploaded file, never the parsed rows. Preview, error
 * export and commit each re-parse and re-validate from the file, so nothing is
 * committed on the strength of a validation that may have gone stale: an LRN
 * that became a duplicate between the preview and the confirmation is caught at
 * the point it matters.
 */
class LearnerImport extends Model
{
    /* ---- What is being imported ---- */

    public const NEW_INTAKE = 'new_intake';

    public const LEGACY = 'legacy';

    /** @var array<string, string> */
    public const MODE_LABELS = [
        self::NEW_INTAKE => 'New intake',
        self::LEGACY => 'Legacy migration',
    ];

    /* ---- Which DepEd register the file follows ---- */

    public const TEMPLATE_K10 = 'k10';

    public const TEMPLATE_SHS = 'shs';

    /** @var array<string, string> */
    public const TEMPLATE_LABELS = [
        self::TEMPLATE_K10 => 'SF1 School Register (Kinder – Grade 10)',
        self::TEMPLATE_SHS => 'SF1-SHS School Register (Grades 11 – 12)',
    ];

    /* ---- What to do about an LRN already on file ---- */

    public const SKIP = 'skip';

    public const UPDATE = 'update';

    /* ---- Batch lifecycle ---- */

    public const VALIDATED = 'validated';

    public const COMMITTED = 'committed';

    public const DISCARDED = 'discarded';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['committed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isCommitted(): bool
    {
        return $this->status === self::COMMITTED;
    }

    public function isLegacy(): bool
    {
        return $this->mode === self::LEGACY;
    }

    public function modeLabel(): string
    {
        return self::MODE_LABELS[$this->mode] ?? $this->mode;
    }

    public function templateLabel(): string
    {
        return self::TEMPLATE_LABELS[$this->template] ?? $this->template;
    }

    /**
     * Allocate IMP-2026-0041.
     *
     * Locked like every other reference series here: this is the record a
     * Registrar cites when asked where forty learners came from, and a gap or a
     * duplicate in it is an audit problem.
     */
    public static function generateReference(): string
    {
        return DB::transaction(function () {
            $prefix = 'IMP-'.now()->format('Y').'-';

            $last = static::query()
                ->where('reference', 'like', $prefix.'%')
                ->lockForUpdate()
                ->orderByDesc('reference')
                ->value('reference');

            $next = $last === null ? 1 : ((int) substr($last, strlen($prefix))) + 1;

            return $prefix.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
