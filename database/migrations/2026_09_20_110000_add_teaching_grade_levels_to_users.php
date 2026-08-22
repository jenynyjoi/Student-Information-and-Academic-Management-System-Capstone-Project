<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which grade levels a teacher is qualified to take.
 *
 * **This helps the Registrar pick the right adviser; it does not decide for
 * them.** Sectioning already knows a section's grade — what it could not know
 * was whether the teacher being attached to it actually teaches that grade, so
 * the adviser list was twelve names in alphabetical order with nothing to
 * separate a Grade 1 teacher from a Senior High one.
 *
 * A teacher outside the section's grade is still offered, sorted below and
 * clearly marked. Refusing them would be wrong: schools reassign teachers
 * mid-year, cover absences, and run small cohorts where one adviser holds two
 * levels. The screen's job is to make the appropriate choice obvious, not to
 * make the unusual one impossible — the same reasoning behind Sectioning
 * offering a full section to a transfer request and letting the Registrar
 * decide with a reason on the record.
 *
 * Multiple levels because that is the truth: a Senior High teacher commonly
 * holds Grade 11 and 12, and an elementary teacher may cover a band.
 *
 * Nullable, and an empty value means "not recorded" rather than "teaches
 * nothing" — every existing teacher has none, and none of them should vanish
 * from the adviser picker because of a column that was added after they were.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('teaching_grade_levels')->nullable()->after('department');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('teaching_grade_levels');
        });
    }
};
