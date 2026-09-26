<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_years', function (Blueprint $table) {
            $table->date('onsite_starts_on')->nullable();
            $table->date('onsite_ends_on')->nullable();
            $table->unsignedInteger('onsite_daily_capacity')->nullable();
        });

        Schema::create('onsite_availabilities', function (Blueprint $table) {
            $table->id();
            $table->string('academic_year', 20);
            $table->date('date');
            $table->unsignedInteger('max_capacity')->nullable();
            $table->string('status', 20)->default('available');
            $table->string('note', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['academic_year', 'date']);
            $table->index(['academic_year', 'status', 'date']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE onsite_availabilities ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('onsite_availabilities');
        Schema::table('school_years', function (Blueprint $table) {
            $table->dropColumn(['onsite_starts_on', 'onsite_ends_on', 'onsite_daily_capacity']);
        });
    }
};
