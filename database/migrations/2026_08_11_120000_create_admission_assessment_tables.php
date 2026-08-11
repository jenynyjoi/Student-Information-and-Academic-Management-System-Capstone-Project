<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Cashier's side of admission: what a family owes, and what they paid.
 *
 * Both are snapshots on purpose. Tuition and subsidy rates live in
 * config/mmsc.php and change every school year, so the figures actually
 * quoted to a parent are copied onto the assessment when it is drawn up —
 * re-deriving them later from config would silently restate a signed fee
 * agreement the next time the school raises its rates.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_application_id')->constrained()->cascadeOnDelete();

            // The specific grade being entered — derived from the applicant's
            // band and prior schooling, and correctable by the Cashier, since
            // the application form only captures the band.
            $table->string('grade_label');

            $table->unsignedInteger('tuition');
            $table->unsignedInteger('other_fees');

            // null | esc | shs_voucher
            $table->string('subsidy_type')->nullable();
            $table->unsignedInteger('subsidy_amount')->default(0);
            $table->string('shs_voucher_category')->nullable();

            $table->unsignedInteger('net_tuition');
            $table->unsignedInteger('net_total');

            $table->string('payment_plan');
            $table->unsignedInteger('downpayment_required');
            $table->unsignedInteger('installment_count')->default(0);
            $table->unsignedInteger('installment_amount')->default(0);

            $table->text('remarks')->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable();

            // Set when the Cashier declares the enrollment payment satisfied.
            $table->timestamp('cleared_at')->nullable();
            $table->foreignId('cleared_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            // One live assessment per application.
            $table->unique('admission_application_id');
        });

        Schema::create('admission_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('admission_assessment_id')->nullable()->constrained()->nullOnDelete();

            $table->string('or_number')->unique();
            $table->unsignedInteger('amount');
            $table->string('method');            // Cash | Cheque | Bank Transfer | GCash
            $table->string('reference')->nullable(); // cheque no., transfer ref
            $table->string('particular')->default('Admission down payment');
            $table->timestamp('paid_at');

            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('remarks')->nullable();

            $table->timestamps();

            $table->index(['admission_application_id', 'paid_at']);
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "admission_assessments" ENABLE ROW LEVEL SECURITY');
            DB::statement('ALTER TABLE "admission_payments" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admission_payments');
        Schema::dropIfExists('admission_assessments');
    }
};
