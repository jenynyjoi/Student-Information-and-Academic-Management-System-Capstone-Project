<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The master student record — what the rest of the SIS (sectioning, records,
 * grading, clearance) hangs off, independent of how the learner arrived.
 *
 * Today the only path in is admission enrollment, so every row traces back to
 * an `admission_applications` row via `admission_application_id`. That column
 * stays nullable on purpose: a future manual-enrollment or data-migration path
 * would create a student with no admission history behind it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->string('academic_year');
            $table->string('grade_level');   // e.g. "Grade 11" — matches AdmissionAssessor's grade labels
            $table->string('strand')->nullable();
            $table->string('name');          // the section's own name, e.g. "STEM A", "St. Agnes"
            $table->foreignId('adviser_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('capacity')->default(40);

            // Sectioning is published/locked as one batch per school year, not
            // per section — but the flag lives per row so a section created
            // after publishing (a late addition) can start unpublished.
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            $table->unique(['academic_year', 'grade_level', 'name']);
        });

        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_application_id')->nullable()
                ->constrained()->nullOnDelete();
            $table->string('student_no')->unique();
            $table->string('lrn')->nullable();

            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('suffix')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender')->nullable();

            $table->string('academic_year');
            $table->string('grade_level');
            $table->string('strand')->nullable();
            $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();

            // temporarily_enrolled | officially_enrolled | withdrawn | transferred_out
            $table->string('enrollment_status');

            $table->string('guardian_name')->nullable();
            $table->string('guardian_relation')->nullable();
            $table->string('guardian_mobile')->nullable();
            $table->string('guardian_email')->nullable();

            $table->string('address_street')->nullable();
            $table->string('address_barangay')->nullable();
            $table->string('address_city')->nullable();
            $table->string('address_province')->nullable();
            $table->string('address_zip')->nullable();

            // The learner's own portal login, and the guardian's — both
            // nullable: Elementary has no student login, and either may still
            // be Pending Activation (see mmsc.admission.portal_access_enabled).
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('parent_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['academic_year', 'grade_level', 'section_id']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "sections" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "students" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
        Schema::dropIfExists('sections');
    }
};
