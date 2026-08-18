<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Guidance Office: casework, counseling records, and the obligations that
 * decide its clearance.
 *
 * ONE RULE SHAPES ALL THREE TABLES — administrative facts and confidential
 * counseling content are kept in separate columns, so sharing one never risks
 * leaking the other.
 *
 * The Registrar needs to know *that* a learner is held and *why* in terms it
 * can act on ("Exit interview pending"). It has no business knowing what a
 * child said in a counseling room. Those are different columns here:
 * `guidance_cases.incident` and `hold_reason` are written to be read by other
 * offices; `guidance_sessions.confidential_notes` is read by exactly one
 * presenter and never leaves this module.
 *
 * The second rule is `clearance_impact`, which defaults to `none`. A learner
 * seeing a counselor is not a learner with a problem, and a routine counseling
 * record must never quietly become a reason they cannot get a certificate.
 * Blocking is opt-in, decided by a person, and recorded as such.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guidance_cases', function (Blueprint $table) {
            $table->id();

            // GC-26-0118 — allocated inside a locking transaction, same reason
            // reference codes and O.R. numbers are: a case log with a duplicate
            // or a gap is an audit problem.
            $table->string('case_no')->unique();

            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('category');

            // The shareable one-liner. Deliberately named for what it is: the
            // administrative summary another office may see. The counseling
            // narrative belongs in guidance_sessions.confidential_notes and
            // must never be written here.
            $table->string('incident');

            $table->string('referred_by')->nullable();
            $table->foreignId('counselor_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('status')->default('open'); // open | under_intervention | resolved | closed

            /*
             * Whether this case has any bearing on clearance at all.
             *
             *   none             a record, not an obstacle — the default
             *   review_required  Guidance must look before signing
             *   hold             something unresolved genuinely blocks
             *
             * Defaulting to `none` is the point: the system cannot turn a
             * counseling record into a hold on its own.
             */
            $table->string('clearance_impact')->default('none');

            // Administrative, cross-department-safe wording for a hold.
            $table->string('hold_reason')->nullable();

            $table->timestamp('opened_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['status', 'clearance_impact']);
        });

        Schema::create('guidance_sessions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guidance_case_id')->nullable()->constrained()->nullOnDelete();

            $table->string('session_type');
            $table->date('session_date');
            $table->foreignId('counselor_id')->nullable()->constrained('users')->nullOnDelete();

            // The administrative classification — what kind of service was
            // rendered. Safe to count and report on without disclosing content.
            $table->string('service_classification')->nullable();

            $table->boolean('follow_up_required')->default(false);
            $table->date('next_action_at')->nullable();

            /*
             * THE RESTRICTED COLUMN.
             *
             * Selected by GuidancePortalPresenter and nowhere else. It must
             * never reach the Registrar, Adviser, Accounting, Library, Canteen,
             * School Head, Student or Parent payloads. When another office
             * needs a reason, it gets `guidance_cases.hold_reason` — written
             * separately and deliberately for that purpose.
             */
            $table->text('confidential_notes')->nullable();

            $table->timestamps();

            $table->index(['student_id', 'session_date']);
        });

        Schema::create('guidance_requirements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('guidance_case_id')->nullable()->constrained()->nullOnDelete();

            // exit_interview | intervention | community_service
            //
            // The exit interview lives here rather than in a table of its own
            // so that "does this learner owe Guidance anything?" stays a single
            // query. Its statuses below already carry the vocabulary the exit
            // interview needs, with "Not Required" simply being no row.
            $table->string('kind');
            $table->string('title');

            $table->string('status')->default('pending'); // pending | scheduled | completed | waived

            // Only community service carries hours. Nullable rather than
            // defaulted to zero, so "no hours involved" and "zero hours
            // rendered so far" stay distinguishable.
            $table->unsignedInteger('assigned_hours')->nullable();
            $table->unsignedInteger('rendered_hours')->nullable();

            $table->date('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();

            // Administrative, cross-department-safe.
            $table->string('remarks')->nullable();

            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index(['kind', 'status']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "guidance_cases" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "guidance_sessions" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "guidance_requirements" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('guidance_requirements');
        Schema::dropIfExists('guidance_sessions');
        Schema::dropIfExists('guidance_cases');
    }
};
