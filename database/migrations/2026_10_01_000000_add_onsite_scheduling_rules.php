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
            $table->json('onsite_working_days')->nullable();
            $table->unsignedSmallInteger('onsite_min_lead_days')->default(7);
            $table->unsignedSmallInteger('onsite_date_choices')->default(3);
        });

        Schema::table('onsite_availabilities', function (Blueprint $table) {
            $table->boolean('working_day_override')->default(false);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE onsite_availabilities ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::table('onsite_availabilities', function (Blueprint $table) {
            $table->dropColumn('working_day_override');
        });

        Schema::table('school_years', function (Blueprint $table) {
            $table->dropColumn(['onsite_working_days', 'onsite_min_lead_days', 'onsite_date_choices']);
        });
    }
};
