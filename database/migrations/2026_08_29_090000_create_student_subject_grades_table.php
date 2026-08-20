<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One learning area's FINAL rating for one learner in one academic cycle.
 *
 * This is the missing layer under `student_report_cards`. Until now the adviser
 * typed a general average straight onto the card, which meant the school's
 * promotion decisions rested on a number with nothing behind it — no way to see
 * which subject a learner failed, no way to check the arithmetic, and no record
 * of what a subject teacher actually submitted. The card's general average is
 * now *derived* from these rows and can no longer be typed at all.
 *
 * WHAT THIS IS NOT. It is not a gradebook. There are no quizzes, activities,
 * component weights or attendance here, and no column will ever compute a
 * subject grade from parts — a subject teacher arrives at the final rating in
 * their own class record and the school records the result. MMSC's system is an
 * academic record and a promotion decision, not a classroom grading platform,
 * and that boundary is what keeps this one table instead of six.
 *
 * `subject_name` is snapshotted alongside `subject_code` on purpose. The subject
 * catalog lives in `mmsc.curriculum` and a school renames a learning area
 * between years; a grade that read its name live would silently restate what it
 * was awarded for. Same discipline as `document_reminders` denormalising the
 * learner and deadline at send time.
 *
 * NO PASS/FAIL COLUMN. Whether a rating passes is `final_grade >=
 * mmsc.curriculum.passing_grade`, derived on every read. A stored flag would be
 * a second answer to a question the number already answers, and would go stale
 * the day the school moves its passing mark.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_subject_grades', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');

            // The cycle, from App\Support\AcademicTerm: `full_year` for
            // Elementary and Junior High, `term1`/`term2`/`term3` for Senior
            // High. Never a quarter and never a semester — MMSC runs neither.
            $table->string('term');

            $table->string('subject_code');
            $table->string('subject_name');

            // Nullable: a subject with no rating yet is a real and common state
            // mid-encoding, and it is exactly what makes a learner Not Ready for
            // promotion. Absence has to be distinguishable from a zero.
            $table->decimal('final_grade', 5, 2)->nullable();

            // Free text from the subject teacher — "Passed", "For remedial",
            // "Did not take the final". Never read by any rule; the number is.
            $table->string('remarks')->nullable();

            // How the rating arrived, so a batch that went wrong can be told
            // apart from a figure somebody typed at the counter.
            $table->string('source')->default('manual'); // manual | import

            $table->foreignId('encoded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('encoded_at')->nullable();

            $table->timestamps();

            // One rating per learning area per cycle. A second would make "the
            // final grade" ambiguous at the moment it has to be definite —
            // the same reason a learner has one report card per cycle.
            $table->unique(['student_id', 'academic_year', 'term', 'subject_code'], 'student_subject_grade_unique');
            $table->index(['academic_year', 'term']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "student_subject_grades" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_subject_grades');
    }
};
