<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A learner leaving MMSC, as a record in its own right.
 *
 * Filing a withdrawal sets the learner's actual Student Status right away —
 * Withdrawn or Transferred Out — because "Withdrawal Pending Clearance" is not
 * one of MMSC's defined statuses, and inventing a sixth one just to describe a
 * clearance state would conflate two things this schema otherwise keeps apart.
 * What clearance being unfinished means instead is a separate, visible hold:
 * the seven-office sign-off, and specifically whether SF10 / transfer
 * credentials may be *released* — never whether the status itself is final.
 *
 * This row is the workflow's own record of that hold, independent of the
 * status it already applied: the charge quoted, who signed for what, and the
 * status the learner held *before* filing, so cancelling restores it exactly
 * rather than guessing "Active" for someone who was actually Suspended.
 *
 * The learner record itself is never deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();

            $table->date('effective_date');
            $table->string('reason');
            $table->string('destination_school')->nullable();

            // The parent's letter of intent. Optional at filing — the Registrar
            // often takes the request at the counter and files the letter after.
            $table->string('letter_path')->nullable();
            $table->string('letter_original_name')->nullable();

            /*
             * The charge as computed at filing, plus the band and the rule it
             * came from. Snapshotted for the same reason an assessment is: the
             * figure was quoted to a family on a date, and a later change to
             * the fee table must not silently restate what they were told.
             */
            $table->unsignedInteger('charge_amount')->default(0);
            $table->decimal('charge_percent', 5, 2)->default(0);
            $table->string('charge_band')->nullable();
            $table->string('charge_basis')->nullable();

            // pending_clearance | completed | cancelled — the clearance case's
            // own workflow state. Distinct from the learner's Student Status,
            // which changes at filing, not here.
            $table->string('status')->default('pending_clearance');

            // withdrawn | transferred_out — applied to the learner immediately
            // on filing, from the reason given.
            $table->string('outcome_status')->default('withdrawn');

            // The learner's Student Status the moment before this withdrawal
            // was filed, so cancelling puts them back exactly where they were
            // — Suspended stays Suspended, not blindly reset to Active.
            $table->string('previous_student_status')->default('active');

            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->text('cancel_reason')->nullable();

            $table->timestamps();

            $table->index(['student_id', 'status']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "student_withdrawals" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_withdrawals');
    }
};
