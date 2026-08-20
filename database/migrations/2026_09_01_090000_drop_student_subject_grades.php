<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Drop the per-learning-area grade layer.
 *
 * MMSC does not have a Subject Teacher role, and the school's actual workflow
 * is that each subject teacher computes their own final rating off-system and
 * reports a *term result* to the Class Adviser. Asking the adviser to re-key
 * every learning area was therefore reconstructing, by hand, a breakdown the
 * school had already reduced to one figure — so the adviser now records (or
 * imports) the general average for the term directly.
 *
 * WHAT THIS GIVES UP, STATED PLAINLY, because it was a deliberate trade rather
 * than an oversight:
 *
 *   - The general average is no longer *derived*. It is typed or imported, so
 *     nothing checks its arithmetic. `student_report_cards.general_average` is
 *     the figure of record.
 *   - `back_subjects` becomes free text the adviser types ("Mathematics,
 *     Science") rather than a list read off failing marks. It is still required
 *     for a Conditionally Promoted or Retained learner — the school still has
 *     to say which areas need intervention — but the system can no longer
 *     verify the claim.
 *   - A per-subject SF9 cannot be generated from this data. The adviser uploads
 *     the SF9 as a file instead, which `student_report_cards.sf9_path` already
 *     carries.
 *
 * The term structure is untouched: `student_report_cards` is still one row per
 * learner per cycle, so Senior High keeps its three terms and everything below
 * keeps its single full-year record.
 *
 * Averages already computed from subject grades are preserved — they live on
 * `student_report_cards.general_average`, which this migration does not touch.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('student_subject_grades');
    }

    /**
     * Recreated empty. The ratings themselves are not restorable — the general
     * averages they produced survive on the report cards, but the per-subject
     * breakdown behind them does not, and inventing rows that sum to the stored
     * average would be fabricating marks nobody awarded.
     */
    public function down(): void
    {
        Schema::create('student_subject_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');
            $table->string('term');

            $table->string('subject_code');
            $table->string('subject_name');
            $table->decimal('final_grade', 5, 2)->nullable();

            $table->foreignId('encoded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'academic_year', 'term', 'subject_code'], 'student_subject_grade_unique');
            $table->index(['student_id', 'academic_year', 'term']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "student_subject_grades" ENABLE ROW LEVEL SECURITY');
        }
    }
};
