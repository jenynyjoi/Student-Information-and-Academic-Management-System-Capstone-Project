<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();

            // Identity — applicants authenticate with Google and are NOT `users` rows.
            // A portal account is only issued after the Registrar approves + enrolls them.
            $table->string('google_id')->index();
            $table->string('google_email');
            $table->string('google_name')->nullable();
            $table->string('google_avatar')->nullable();

            $table->string('reference_code')->nullable()->unique();
            $table->string('status')->default('draft');
            $table->unsignedTinyInteger('current_step')->default(0);
            $table->string('academic_year')->default('2026-2027');
            $table->string('filler_type')->nullable(); // parent | student

            // Step 1 — program selection
            $table->string('grade_level')->nullable();   // elem | jhs | shs
            $table->string('shs_track')->nullable();     // academic | techvoc
            $table->string('shs_strand')->nullable();
            $table->string('applicant_type')->nullable(); // new | transferee

            // Step 1 — educational background
            $table->string('prev_school_name')->nullable();
            $table->string('prev_school_type')->nullable();
            $table->string('last_grade_completed')->nullable();
            $table->string('school_year_completed')->nullable();
            $table->string('lrn')->nullable();
            $table->string('transfer_reason')->nullable();

            // Step 1 — subsidy / voucher
            $table->string('voucher_status')->default('no'); // no | yes
            $table->string('voucher_type')->nullable();

            // Step 2 — student personal information
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->boolean('no_middle_name')->default(false);
            $table->string('last_name')->nullable();
            $table->string('suffix')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender')->nullable();
            $table->string('place_of_birth')->nullable();
            $table->string('nationality')->nullable();
            $table->string('religion')->nullable();
            $table->string('mother_tongue')->nullable();

            // Step 2 — current home address
            $table->string('address_street')->nullable();
            $table->string('address_barangay')->nullable();
            $table->string('address_city')->nullable();
            $table->string('address_province')->nullable();
            $table->string('address_zip')->nullable();
            $table->string('telephone_no')->nullable();

            // Step 2 — siblings currently enrolled at MMSC (optional, small list)
            $table->boolean('has_sibling')->default(false);
            $table->json('siblings')->nullable();

            // Step 2 — parents
            $table->string('father_name')->nullable();
            $table->string('father_occupation')->nullable();
            $table->string('father_mobile')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('mother_occupation')->nullable();
            $table->string('mother_mobile')->nullable();

            // Step 2 — primary guardian (main portal/billing contact)
            $table->string('guardian_name')->nullable();
            $table->string('guardian_relation')->nullable();
            $table->string('guardian_email')->nullable();
            $table->string('guardian_mobile')->nullable();

            // Step 4 — consent + submission
            $table->timestamp('consent_at')->nullable();
            $table->timestamp('submitted_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'submitted_at']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "admission_applications" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_applications');
    }
};
