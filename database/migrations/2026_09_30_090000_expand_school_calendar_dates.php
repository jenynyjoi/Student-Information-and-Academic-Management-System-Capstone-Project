<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turn the onsite-scheduling blackout list into the school's real calendar.
 *
 * **THE TABLE ALREADY EXISTED AND IS ALREADY LOAD-BEARING**, which is exactly
 * why it is expanded rather than joined by a second one. `OnsiteScheduler`
 * reads it to skip days when scheduling an admission visit, and the
 * Announcements tab separately drew a decorative `$calEvents` array that was
 * never persisted — a second calendar that could never agree with the first.
 * Adding a third would repeat that bug rather than fix it.
 *
 * Three changes, each forced by something the old shape cannot express:
 *
 * - **`date` loses its unique index.** A school genuinely has two things on one
 *   day — a holiday for the whole school and an examination for Senior High.
 *   The constraint made the second one unsavable.
 * - **`ends_on`** so a range is one row. An enrollment period is a single fact
 *   with two ends, not six rows nobody can edit together, and the exporter has
 *   to shade every day in it rather than only the first.
 * - **`grade_band`** scopes an entry, `null` meaning every band. Same
 *   most-specific-wins shape `DocumentRequirement` already uses, and the same
 *   nullable-means-universal default — a national holiday should not need three
 *   rows because nobody thought to mark it as applying to all.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_calendar_dates', function (Blueprint $table) {
            // Multi-day entries: null means the entry is that one day.
            $table->date('ends_on')->nullable()->after('date');

            // null = every band. 'elementary' | 'jhs' | 'shs'.
            $table->string('grade_band')->nullable()->after('type');

            /*
             * Whether this belongs on the public website's calendar. Off by
             * default because the type that seeded this table —
             * registrar_closure — is an operational fact about one office, not
             * something a prospective family needs to read.
             */
            $table->boolean('is_public')->default(false)->after('grade_band');

            $table->text('note')->nullable()->after('label');
            $table->string('academic_year')->nullable()->after('note');
        });

        /*
         * SQLite cannot drop an index by column the way Postgres can, and the
         * unique was declared inline on the column. Named explicitly here so
         * both drivers land on the same shape.
         */
        Schema::table('school_calendar_dates', function (Blueprint $table) {
            $table->dropUnique('school_calendar_dates_date_unique');
        });

        Schema::table('school_calendar_dates', function (Blueprint $table) {
            $table->index(['academic_year', 'date']);
        });

        // Everything already in the table predates the school year column.
        DB::table('school_calendar_dates')
            ->whereNull('academic_year')
            ->update(['academic_year' => config('mmsc.academic_year')]);
    }

    public function down(): void
    {
        Schema::table('school_calendar_dates', function (Blueprint $table) {
            $table->dropIndex(['academic_year', 'date']);
            $table->dropColumn(['ends_on', 'grade_band', 'is_public', 'note', 'academic_year']);
            $table->unique('date');
        });
    }
};
