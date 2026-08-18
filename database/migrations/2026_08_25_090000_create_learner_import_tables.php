<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Learner Batch Import — the registry, plus the SF1 fields the system did not
 * yet capture.
 *
 * `learner_imports` is the batch audit record. It deliberately stores counters
 * and the uploaded file, **never the parsed rows**: preview, error export and
 * commit all re-parse and re-validate from the file itself, so a duplicate
 * created between preview and commit is caught rather than waved through on the
 * strength of a stale snapshot. The same "re-derive server-side" discipline the
 * clearance and sectioning screens follow.
 *
 * `admission_documents` gains `student_id` and loses the requirement that every
 * checklist hangs off an admission application. A document requirement belongs
 * to a *learner*; admission has simply been the only route by which one was ever
 * raised. An imported learner has no application and still owes the school a PSA
 * certificate, and the alternative — fabricating an admission application per
 * imported row — would put a whole feeder-school intake into the Registrar's
 * Admission Review queue, which is a workflow they never entered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // SF1 asks for IP (Ethnic Group) on every learner; the system had
            // mother tongue and religion but not this one.
            $table->string('ip_ethnic_group')->nullable()->after('mother_tongue');

            // SF1-SHS header context. `strand` already existed; the track above
            // it and the TVL course beneath it did not, and the SHS register
            // asks for all three.
            $table->string('track')->nullable()->after('strand');
            $table->string('shs_course')->nullable()->after('track');

            // Which semester this Senior High enrollment row covers. Null for
            // Kinder–Grade 10, which do not have one — see App\Support\AcademicTerm.
            $table->string('semester')->nullable()->after('shs_course');
        });

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->string('ip_ethnic_group')->nullable()->after('mother_tongue');
        });

        Schema::table('admission_documents', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->after('admission_application_id')
                ->constrained()->cascadeOnDelete();

            $table->index(['student_id', 'doc_key']);
        });

        // An imported learner's checklist has no application behind it, so the
        // column that has always required one becomes optional. The foreign key
        // stays: a checklist may hang off either an application or a learner,
        // and must still point at a real one when it names an application.
        Schema::table('admission_documents', function (Blueprint $table) {
            $table->foreignId('admission_application_id')->nullable()->change();
        });

        Schema::create('learner_imports', function (Blueprint $table) {
            $table->id();

            // IMP-2026-0041, allocated inside a locking transaction like every
            // other reference series here.
            $table->string('reference')->unique();

            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // new_intake | legacy — two genuinely different jobs. Legacy must
            // never restart admission, assessment or clearance workflows.
            $table->string('mode');

            // k10 | shs — which DepEd register the file follows.
            $table->string('template');

            $table->string('file_name');
            $table->string('file_path');            // private disk

            // Context the Registrar chose, which overrides anything the sheet's
            // own header says: the person running the import knows which year
            // and section they meant.
            $table->string('academic_year');
            $table->string('grade_level')->nullable();
            $table->string('section')->nullable();
            $table->string('semester')->nullable();
            $table->string('track')->nullable();
            $table->string('strand')->nullable();

            // skip | update — updating an existing learner is an authorised act
            // and is recorded as one.
            $table->string('duplicate_policy')->default('skip');

            // The enrollment status the Registrar chose for this batch. Never
            // assumed: an SF1 import of an already-enrolled class is not the
            // same as a feeder school's incoming list.
            $table->string('enrollment_status')->nullable();

            $table->unsignedInteger('rows_uploaded')->default(0);
            $table->unsignedInteger('rows_ready')->default(0);
            $table->unsignedInteger('rows_duplicate')->default(0);
            $table->unsignedInteger('rows_invalid')->default(0);
            $table->unsignedInteger('rows_imported')->default(0);
            $table->unsignedInteger('rows_updated')->default(0);
            $table->unsignedInteger('rows_skipped')->default(0);

            $table->string('status')->default('validated'); // validated | committed | discarded
            $table->timestamp('committed_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'academic_year']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "learner_imports" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('learner_imports');

        Schema::table('admission_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('student_id');
        });

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->dropColumn('ip_ethnic_group');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['ip_ethnic_group', 'track', 'shs_course', 'semester']);
        });
    }
};
