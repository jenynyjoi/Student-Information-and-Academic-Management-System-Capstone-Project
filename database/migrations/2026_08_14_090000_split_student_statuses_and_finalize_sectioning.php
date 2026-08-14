<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Four status questions, four columns.
 *
 * `enrollment_status` used to carry Withdrawn and Transferred Out alongside
 * Officially/Temporarily Enrolled, which conflated two different questions:
 * "is this year's enrollment complete?" and "where does this learner stand
 * right now?". A learner can be Temporarily Enrolled *and* Active, or
 * Officially Enrolled *and* Transferred Out — one column could never say both.
 *
 * The same separation applies to the end of the year: Promoted / Retained are
 * an EOSY result, not a current status, and Alumni is a lifecycle stage after
 * school, not an EOSY result.
 *
 * Sectioning gains the DRAFT / FINALIZED distinction the Registrar works to:
 * `is_published` becomes `is_finalized`, because publishing is what finalizing
 * *causes* — downstream portals may only ever see a finalized section.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Where the learner stands right now, this school year.
            // active | suspended | transferred_out | withdrawn | dropped
            $table->string('student_status')->default('active')->after('enrollment_status');

            // How they arrived. Continuing / New / Transferee / Balik-Aral —
            // a classification, never a status.
            $table->string('enrollment_type')->nullable()->after('student_status');

            // Only populated once the school year reaches EOSY.
            // promoted | conditionally_promoted | retained | completer
            $table->string('eosy_status')->nullable()->after('enrollment_type');
            $table->string('eosy_recorded_by')->nullable()->after('eosy_status');
            $table->timestamp('eosy_recorded_at')->nullable()->after('eosy_recorded_by');

            // Lifecycle after school — currently only "alumni". Deliberately not
            // an EOSY value: a completer becomes an alumnus, they are not the
            // same fact recorded twice.
            $table->string('post_school_status')->nullable()->after('eosy_recorded_at');

            // The learner's permanent academic record (School Form 10).
            // Its availability follows this record's own workflow and is never
            // derived from a financial or departmental clearance hold.
            $table->string('sf10_status')->default('not_on_file')->after('post_school_status');
            $table->text('sf10_note')->nullable()->after('sf10_status');

            // Personal details SF1 asks for, carried over from admission so the
            // export and the Basic Information tab read one source.
            $table->string('place_of_birth')->nullable();
            $table->string('nationality')->nullable();
            $table->string('religion')->nullable();
            $table->string('mother_tongue')->nullable();
            $table->string('father_name')->nullable();
            $table->string('father_occupation')->nullable();
            $table->string('father_mobile')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('mother_occupation')->nullable();
            $table->string('mother_mobile')->nullable();
        });

        // Move the two lifecycle values off `enrollment_status`, where they were
        // masquerading as enrollment outcomes.
        DB::table('students')->where('enrollment_status', 'withdrawn')->update([
            'student_status' => 'withdrawn',
            'enrollment_status' => 'officially_enrolled',
        ]);

        DB::table('students')->where('enrollment_status', 'transferred_out')->update([
            'student_status' => 'transferred_out',
            'enrollment_status' => 'officially_enrolled',
        ]);

        $this->backfill();

        Schema::table('sections', function (Blueprint $table) {
            $table->renameColumn('is_published', 'is_finalized');
            $table->renameColumn('published_at', 'finalized_at');
        });

        Schema::table('sections', function (Blueprint $table) {
            $table->foreignId('finalized_by')->nullable()->after('finalized_at')
                ->constrained('users')->nullOnDelete();

            // A section below this cannot be finalized. Null falls back to the
            // school-wide figure in config, so one unusual section (a small SHS
            // strand) can carry its own floor without changing the default.
            $table->unsignedInteger('min_students')->nullable()->after('capacity');
        });

        /*
         * The seven end-of-year department sign-offs, read live by the
         * Registrar's Clearance & Audit tab.
         *
         * A missing row means Pending rather than Cleared — silence is not
         * consent on a clearance, and pre-creating seven rows per learner would
         * only put that same assumption in the database instead.
         */
        Schema::create('student_clearances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('academic_year');
            $table->string('department');              // accounting | registrar | canteen | guidance | library | adviser | school_head
            $table->string('status')->default('pending'); // cleared | uncleared | pending
            $table->string('reason')->nullable();      // e.g. "PHP 2,400 balance — 2nd quarter tuition"
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'academic_year', 'department']);
        });

        /*
         * Year-by-year academic history, read-only from Student Records.
         *
         * Rows for years before MMSC come from what the family declared at
         * admission; rows for years at MMSC will come from the grading module
         * when it exists. Either way the Registrar does not type results into
         * this table from the record screen — that is what "read-only" means.
         */
        Schema::create('student_academic_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('school_year');
            $table->string('grade_level');
            $table->string('section_name')->nullable();
            $table->string('school');
            $table->decimal('average', 5, 2)->nullable();
            $table->string('eosy_result')->nullable();
            $table->string('source')->default('admission'); // admission | mmsc
            $table->timestamps();

            $table->unique(['student_id', 'school_year']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "student_clearances" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "student_academic_records" ENABLE ROW LEVEL SECURITY');
        }
    }

    /**
     * Learners enrolled before these columns existed.
     *
     * Both facts are already on their admission record — how they applied, and
     * whether their academic record was ever verified — so they are copied
     * across rather than left as defaults that would read as "New" and
     * "not on file" for every learner already on the roster.
     */
    private function backfill(): void
    {
        $rows = DB::table('students')
            ->join('admission_applications', 'students.admission_application_id', '=', 'admission_applications.id')
            ->select('students.id', 'admission_applications.id as application_id', 'admission_applications.applicant_type')
            ->get();

        foreach ($rows as $row) {
            $record = DB::table('admission_documents')
                ->where('admission_application_id', $row->application_id)
                ->where('doc_key', 'sf9')
                ->first();

            $sf10 = match (true) {
                $record === null => 'not_on_file',
                in_array($record->status, ['verified_digital', 'verified_original'], true) => 'on_file',
                in_array($record->status, ['to_follow_pending', 'to_follow_approved'], true) => 'requested',
                filled($record->path ?? null) => 'requested',
                default => 'not_on_file',
            };

            DB::table('students')->where('id', $row->id)->update([
                'enrollment_type' => $row->applicant_type === 'transferee' ? 'transferee' : 'new',
                'sf10_status' => $sf10,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_academic_records');
        Schema::dropIfExists('student_clearances');

        Schema::table('sections', function (Blueprint $table) {
            $table->dropConstrainedForeignId('finalized_by');
            $table->dropColumn('min_students');
        });

        Schema::table('sections', function (Blueprint $table) {
            $table->renameColumn('is_finalized', 'is_published');
            $table->renameColumn('finalized_at', 'published_at');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'student_status', 'enrollment_type', 'eosy_status', 'eosy_recorded_by',
                'eosy_recorded_at', 'post_school_status', 'sf10_status', 'sf10_note',
                'place_of_birth', 'nationality', 'religion', 'mother_tongue',
                'father_name', 'father_occupation', 'father_mobile',
                'mother_name', 'mother_occupation', 'mother_mobile',
            ]);
        });
    }
};
