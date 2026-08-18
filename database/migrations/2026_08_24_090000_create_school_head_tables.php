<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The School Head module — grade-level responsibility, and the exception channel
 * departments raise to school-level authority.
 *
 * Two tables and one column, and each exists because the alternative was worse:
 *
 * `school_head_assignments` — a school may run separate principals for
 * Elementary, Junior High and Senior High, and the module spec is explicit that
 * one School Head must not be assumed to manage every grade. Rows are additive:
 * a School Head with *no* rows sees everything, which is MMSC today (one
 * Principal) and keeps a fresh install from rendering an empty portal that reads
 * as a fault.
 *
 * `clearance_escalations` — the request a department raises when something is
 * above its own authority: a library fine waiver, a promissory arrangement, a
 * sanction lift. Deliberately a *request*, never an instruction. Approving one
 * authorises the department to complete its own clearance; it never writes
 * another office's row, never touches a charge, and never signs a learner off.
 * That is the same separation `canteen_adjustment_requests` keeps between the
 * Canteen and Accounting, one level up.
 *
 * `student_report_cards.term` — MMSC does not encode grades by quarter. The
 * adviser encodes final grades, and the academic record is finalized at the end
 * of the applicable cycle: the school year for most of the school, the
 * *semester* for Senior High. A Grade 11 learner genuinely has two final records
 * in one school year, and the old unique key on (student, year) could only hold
 * one of them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_head_assignments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // A scope key from mmsc.school_head.scopes (elementary/jhs/shs).
            // Stored as the scope rather than expanded into grade rows so that
            // adding Grade 13 to a band is a config change, not a data
            // migration.
            $table->string('scope');

            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'scope']);
        });

        Schema::create('clearance_escalations', function (Blueprint $table) {
            $table->id();

            // ESC-26-0001. Allocated inside a locking transaction like every
            // other reference series in this system — a decision log with a
            // duplicate or a gap is an audit problem.
            $table->string('reference')->unique();

            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');

            // The office asking, and what it is asking for. `kind` is a key from
            // mmsc.school_head.escalation_kinds, and each kind names the only
            // department allowed to raise it.
            $table->string('department');
            $table->string('kind');
            $table->string('title');

            // Whole pesos, nullable — a conduct exception carries no figure, and
            // zero would read as "nothing owed" rather than "not about money".
            $table->integer('amount')->nullable();

            $table->text('reason');

            // What the department is asking against, when there is something
            // concrete: a library accountability, an accounting charge, a
            // canteen account. Same origin/origin_id discriminator shape the
            // shared charge ledger uses.
            $table->string('origin')->nullable();
            $table->unsignedBigInteger('origin_id')->nullable();

            // Supporting document on the **private** disk. The spec requires the
            // School Head be able to read the evidence before approving, and
            // these name a child and their family's circumstances.
            $table->string('attachment_path')->nullable();
            $table->string('attachment_original_name')->nullable();

            $table->string('status')->default('pending'); // pending | approved | declined

            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('requested_at')->nullable();

            // The audit trail the override rule demands: who decided, when, and
            // why — plus what the obligation actually stood at when they did, so
            // a later reader is not left reconstructing it from a balance that
            // has moved since.
            $table->text('decision_reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->json('decision_snapshot')->nullable();

            // Set when the raising department has actually used the approval —
            // waived the charge, closed the accountability. An approved request
            // nobody acted on is a real state, and the queue says so.
            $table->timestamp('acted_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'academic_year']);
            $table->index(['student_id', 'status']);
            $table->index(['department', 'status']);
        });

        Schema::table('student_report_cards', function (Blueprint $table) {
            // full_year | sem1 | sem2 — see App\Support\AcademicTerm. Existing
            // rows are school-year records, which is what the default says.
            $table->string('term')->default('full_year')->after('academic_year');
        });

        Schema::table('student_report_cards', function (Blueprint $table) {
            $table->dropUnique(['student_id', 'academic_year']);
        });

        Schema::table('student_report_cards', function (Blueprint $table) {
            // One card per learner per *cycle*. A Senior High learner has two in
            // a school year and everybody else has one.
            $table->unique(['student_id', 'academic_year', 'term']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "school_head_assignments" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "clearance_escalations" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::table('student_report_cards', function (Blueprint $table) {
            $table->dropUnique(['student_id', 'academic_year', 'term']);
        });

        Schema::table('student_report_cards', function (Blueprint $table) {
            $table->dropColumn('term');
            $table->unique(['student_id', 'academic_year']);
        });

        Schema::dropIfExists('clearance_escalations');
        Schema::dropIfExists('school_head_assignments');
    }
};
