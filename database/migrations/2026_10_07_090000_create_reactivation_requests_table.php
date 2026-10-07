<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reactivation_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('reference_code')->unique();
            $table->string('requested_by');
            $table->string('contact_email');
            $table->string('contact_mobile', 30);
            $table->string('status')->default('pending');
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_reason')->nullable();
            $table->string('proposed_grade')->nullable();
            $table->string('confirmed_grade')->nullable();
            $table->string('strand')->nullable();
            $table->string('voucher_type')->nullable();
            $table->foreignId('admission_application_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
            $table->index(['student_id', 'status']);
        });

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->string('source')->nullable()->index();
            $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
            $table->string('balik_aral_grade')->nullable();
        });
        DB::statement("CREATE UNIQUE INDEX reactivation_requests_one_pending_student_unique ON reactivation_requests (student_id) WHERE status = 'pending'");

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "reactivation_requests" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS reactivation_requests_one_pending_student_unique');
        Schema::dropIfExists('reactivation_requests');
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('student_id');
            $table->dropColumn('balik_aral_grade');
            $table->dropIndex(['source']);
            $table->dropColumn('source');
        });
    }
};
