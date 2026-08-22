<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A learner's *candidacy* for next school year — the artifact the whole EOSY
 * rollover turns on, and the thing this system had no way to express.
 *
 * **A CANDIDATE IS NOT AN ENROLLMENT.** Approving a promotion says what the
 * learner achieved; it does not say they are coming back, what they will study,
 * what it will cost, or which section they will sit in. Rolling a `students`
 * row straight into next year would assert all four on the strength of a grade,
 * and a school would discover in June that its register lists children who
 * never returned. So the year-end pass creates a candidate, and a separate,
 * later act — the Registrar finalizing after the family has confirmed — is what
 * creates next year's enrollment.
 *
 * THE ACADEMIC SIDE AND THE ADMINISTRATIVE SIDE ARE SEPARATE, AND THIS TABLE IS
 * WHERE THEY MEET WITHOUT MERGING. Promotion is decided from academic results
 * alone: nothing in this table's creation reads a clearance row, a balance or a
 * library book, because a learner who owes ₱2,400 is still Promoted. Clearance
 * is read *later*, as a condition on finalizing the next-year enrollment, and
 * it is read live from `student_clearances` rather than copied in here — a
 * snapshot would go stale the moment the Cashier receipted a payment.
 *
 * GRADE 10 IS THE CASE THAT JUSTIFIES THE TABLE'S SHAPE. A Grade 10 completer
 * does not roll into "Grade 11 — same section": they enter Senior High, which
 * streams by track and strand, and nobody knows which until the family says. So
 * the candidate is created with `needs_strand_choice` set and `strand` null,
 * and it cannot be finalized until that gap is filled. Every other progression
 * carries its strand forward unchanged.
 *
 * WHAT DOES NOT GET A CANDIDATE: a Grade 12 completer (they graduate and leave
 * — `post_school_status` records that, not a candidacy), and a Conditionally
 * Promoted learner (their next grade is genuinely unknown until remediation
 * resolves, and inventing one would be guessing at a child's placement).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollment_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();

            // Both years are snapshotted. "Next year" is not derivable from the
            // config a year later, and the pair is what makes a candidate
            // findable from either end.
            $table->string('from_academic_year');
            $table->string('to_academic_year');

            $table->string('from_grade_level');

            // Null only where the progression is genuinely unresolved. For a
            // retained learner this is the SAME grade — they return, to repeat.
            $table->string('to_grade_level')->nullable();

            /*
             | The EOSY outcome this candidacy was derived from, snapshotted.
             | Read back months later, `students.eosy_status` may already belong
             | to a newer school year; what mattered was the result on the day
             | the rollover ran.
             */
            $table->string('outcome');

            /*
             | Senior High streams by track and strand and the family chooses.
             | With this set the candidate is incomplete until they do, and
             | finalizing is refused — see EnrollmentCandidate::isReady().
             */
            $table->boolean('needs_strand_choice')->default(false);
            $table->string('track')->nullable();
            $table->string('strand')->nullable();

            /*
             | candidate        — created by rollover; the family has not answered
             | intent_confirmed — the family said they are returning
             | declined         — the family said they are not
             | enrolled         — the Registrar finalized next year's enrollment
             | cancelled        — withdrawn by the Registrar, with a reason
             */
            $table->string('status')->default('candidate');

            $table->timestamp('intent_confirmed_at')->nullable();
            $table->foreignId('intent_confirmed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('decline_reason')->nullable();

            // Next year's placement, set at finalization rather than at
            // rollover: a section for a year that has not been sectioned yet
            // would be a placement nobody made.
            $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();

            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('cancel_reason')->nullable();
            $table->text('notes')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // One live candidacy per learner per target year. Enforced in PHP
            // rather than as a unique index, because a cancelled candidacy
            // stays on the table and a hard constraint would refuse the
            // replacement.
            $table->index(['student_id', 'to_academic_year']);
            $table->index(['to_academic_year', 'status']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "enrollment_candidates" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_candidates');
    }
};
