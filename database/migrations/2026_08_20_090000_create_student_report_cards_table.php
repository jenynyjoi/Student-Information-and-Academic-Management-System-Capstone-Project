<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Class Adviser's end-of-school-year submission for one learner.
 *
 * This is the working document behind two DepEd outputs: the promotion line on
 * SF5 and the learner's SF9 progress report. It is deliberately *not* the
 * permanent record — `student_academic_records` is, and a row is written there
 * only when an authorised approver accepts this one. An adviser typing into a
 * draft must never be able to move a learner's academic history.
 *
 * Four states, and the last two are separate on purpose:
 *
 *   draft       the adviser is still working on it; nobody else sees it
 *   for_review  submitted, awaiting an authorised approver
 *   finalized   the academic result is accepted — this is when the permanent
 *               record is written and `students.eosy_status` is set
 *   published   the family may now see it
 *
 * Finalising and publishing answer different questions. The first is "is this
 * result correct?", the second is "may the family read it yet?" — a school
 * routinely settles the first days before it is ready to do the second (cards
 * are handed out on a recognition day, results are confirmed well before). One
 * combined action would make releasing to parents an unavoidable side effect of
 * agreeing a grade, which is exactly the thing the spec asks to keep explicit.
 *
 * Summary level only. General average, promotion result and honors. The marks
 * underneath live in `student_subject_grades` (added later), and the general
 * average and back-subjects columns here are *derived* from them rather than
 * typed — see AppSupportGradeSheet. There is still no gradebook: the work
 * behind a subject's final rating stays in that teacher's own class record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_report_cards', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');

            // Where the learner sat and who encoded it, snapshotted: an adviser
            // may change mid-year, and the card should still say who submitted
            // it rather than whoever holds the section now.
            $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('adviser_id')->nullable()->constrained('users')->nullOnDelete();

            $table->decimal('general_average', 5, 2)->nullable();

            // Uses Student::EOSY_* so history reads the same vocabulary as the
            // current year. Which values are *offered* depends on the grade —
            // see mmsc.adviser.completer_grades.
            $table->string('eosy_result')->nullable();

            // Required when the result is Conditionally Promoted or Retained:
            // "Conditionally Promoted" with no named deficiency tells the next
            // adviser nothing about what the learner has to make up.
            $table->string('back_subjects')->nullable();

            // The adviser's *recommendation*. Eligibility is recomputed from
            // mmsc.adviser.honors at submit rather than trusted from the form,
            // and an approver still confirms it.
            $table->string('honors')->nullable();
            $table->string('honors_eligibility')->nullable(); // qualified | not_qualified | for_review
            $table->string('honors_note')->nullable();

            $table->text('remarks')->nullable();

            // The signed SF9 scan, on the private disk. Optional — the
            // structured fields above are the record; this is a convenience for
            // families and is never what the system reads a result from.
            $table->string('sf9_path')->nullable();
            $table->string('sf9_original_name')->nullable();

            $table->string('status')->default('draft'); // draft | for_review | finalized | published

            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();

            // The academic decision.
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();

            // The release decision — deliberately not the same act.
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();

            // Sent back to the adviser. A reason is required: "returned" with no
            // explanation leaves the adviser to guess and resubmit the same thing.
            $table->text('returned_reason')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // One card per learner per year. A second would make "the result"
            // ambiguous at exactly the moment it has to be definite.
            $table->unique(['student_id', 'academic_year']);
            $table->index(['academic_year', 'status']);
            $table->index(['adviser_id', 'academic_year']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "student_report_cards" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_report_cards');
    }
};
