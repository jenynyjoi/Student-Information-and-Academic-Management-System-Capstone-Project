<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two small additions that let the Class Adviser do their part without
 * overreaching into the Registrar's.
 *
 * 1. THE ADVISER'S SIGHTING IS NOT A VERIFICATION.
 *
 * A transferee turns up at orientation with their prior Form 138 / SF9 in hand,
 * and the adviser is the one standing there. That is worth recording — but it is
 * a classroom-facing observation, not the Registrar's official verification.
 *
 * These columns sit *alongside* `status` rather than writing to it. Had the
 * adviser been allowed to set `verified_original`, a classroom act would satisfy
 * `Student::canBeMadeOfficial()` and a learner could reach Officially Enrolled
 * without the office responsible for their record ever looking at it. It would
 * also mean inventing an eighth status, which `AdmissionDocument::fulfillmentState()`
 * would then have to fold into its five-way display.
 *
 * So: the adviser records what they saw, the Registrar's Enrollment Status
 * screen surfaces it as a prompt, and the Registrar still decides.
 *
 * 2. A SIGN-OFF SHOULD CARRY ITS OWN EVIDENCE.
 *
 * `student_clearances.checklist` stores the items an office ticked before
 * clearing a learner. Kept on the clearance row rather than in a table of its
 * own because it is not a separate fact — it is *why* that row says Cleared,
 * and it is meaningless detached from it. Generic enough that the other six
 * offices can use it when their portals are wired.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_documents', function (Blueprint $table) {
            $table->timestamp('adviser_presented_at')->nullable();
            $table->foreignId('adviser_presented_by')->nullable()->constrained('users')->nullOnDelete();

            // original | photocopy | promissory — what was actually in the
            // learner's hand. A photocopy is not nothing, but it is not an
            // original either, and the Registrar needs to know which.
            $table->string('adviser_presented_kind')->nullable();
            $table->string('adviser_presented_note')->nullable();
        });

        Schema::table('student_clearances', function (Blueprint $table) {
            $table->json('checklist')->nullable()->after('reason');
        });
    }

    public function down(): void
    {
        Schema::table('student_clearances', function (Blueprint $table) {
            $table->dropColumn('checklist');
        });

        Schema::table('admission_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('adviser_presented_by');
            $table->dropColumn([
                'adviser_presented_at',
                'adviser_presented_kind',
                'adviser_presented_note',
            ]);
        });
    }
};
