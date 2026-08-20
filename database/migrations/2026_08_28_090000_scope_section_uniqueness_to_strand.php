<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A section name is unique per (school year, grade level, **strand**).
 *
 * The index was `(academic_year, grade_level, name)`, which made "Grade 11 — A"
 * exist at most once across the whole year group — so a school running a STEM A
 * and a HUMSS A, which is how Senior High sections are actually named, had to
 * invent a name to get round the database.
 *
 * On Postgres the index is declared `NULLS NOT DISTINCT` so that two Grade 8
 * sections called "St. Matthew" — both with no strand — still collide. Without
 * it SQL treats each NULL as its own value and the constraint would quietly
 * stop guarding every non-Senior-High section. SQLite has no such option, so
 * there the application check in `SectioningController::store()` is the only
 * guard; it is the check that runs first in either case, and the only one that
 * compares strand codes and names case-insensitively.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropUnique(['academic_year', 'grade_level', 'name']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement(
                'CREATE UNIQUE INDEX sections_year_grade_strand_name_unique
                 ON "sections" (academic_year, grade_level, strand, name) NULLS NOT DISTINCT'
            );

            return;
        }

        Schema::table('sections', function (Blueprint $table) {
            $table->unique(
                ['academic_year', 'grade_level', 'strand', 'name'],
                'sections_year_grade_strand_name_unique',
            );
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS sections_year_grade_strand_name_unique');
        } else {
            Schema::table('sections', function (Blueprint $table) {
                $table->dropUnique('sections_year_grade_strand_name_unique');
            });
        }

        Schema::table('sections', function (Blueprint $table) {
            $table->unique(['academic_year', 'grade_level', 'name']);
        });
    }
};
