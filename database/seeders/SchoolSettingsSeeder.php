<?php

namespace Database\Seeders;

use App\Models\SchoolYear;
use App\Support\AcademicTerm;
use App\Support\SchoolCalendar;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Puts the school year the system is already running on into Settings, so the
 * screen opens on the school's real state rather than on an empty table.
 *
 * **It seeds one row and nothing else.** No enrollment windows, no document
 * requirement overrides, no notification switches — every one of those already
 * has a working default (windows open, the derived checklist, notices on), and
 * a seeded value would be a decision nobody at MMSC made appearing as though
 * they had. The same reason `mmsc.accounting.ledger.common_items` ships empty:
 * a figure named in a seeder turns up on a real learner's screen.
 *
 * Term boundaries are copied across only if the school actually configured
 * them in `.env`. Left unset, {@see AcademicTerm} keeps saying the
 * term is unconfirmed rather than asserting one it invented.
 *
 * Idempotent: rerunning it never creates a second row for the same year, and
 * never overwrites dates somebody has since edited on the screen.
 */
class SchoolSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $academicYear = (string) config('mmsc.academic_year', '2026-2027');

        if (SchoolYear::query()->where('academic_year', $academicYear)->exists()) {
            return;
        }

        // Only becomes the active year if nothing else already is — a seeder
        // must not demote a year the Registrar deliberately activated.
        $status = SchoolYear::query()->where('status', SchoolYear::ACTIVE)->exists()
            ? SchoolYear::PLANNING
            : SchoolYear::ACTIVE;

        SchoolYear::create([
            'academic_year' => $academicYear,
            'status' => $status,
            'term_1_ends_on' => self::date(config('mmsc.academic_terms.term_1_ends_at')),
            'term_2_ends_on' => self::date(config('mmsc.academic_terms.term_2_ends_at')),
        ]);

        SchoolCalendar::forget();
    }

    private static function date(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
