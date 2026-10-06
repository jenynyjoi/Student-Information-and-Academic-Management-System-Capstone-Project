<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('onsite_availabilities', function (Blueprint $table) {
            $table->time('starts_at')->nullable();
            $table->time('ends_at')->nullable();
        });

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->unsignedInteger('onsite_capacity_snapshot')->nullable();
            $table->time('onsite_start_time_snapshot')->nullable();
            $table->time('onsite_end_time_snapshot')->nullable();
        });

        $defaults = config('mmsc.admission.onsite_scheduling', []);

        DB::table('admission_applications')
            ->whereNotNull('onsite_scheduled_at')
            ->orderBy('id')
            ->chunkById(200, function ($applications) use ($defaults): void {
                foreach ($applications as $application) {
                    $date = substr((string) $application->onsite_scheduled_at, 0, 10);
                    $special = DB::table('onsite_availabilities')
                        ->where('academic_year', $application->academic_year)
                        ->whereDate('date', $date)
                        ->first();
                    $year = DB::table('school_years')
                        ->where('academic_year', $application->academic_year)
                        ->first();
                    $capacity = $special?->max_capacity
                        ?: $year?->onsite_daily_capacity
                        ?: ($defaults['max_per_day'] ?? null);
                    $hours = $defaults['operating_hours'] ?? [];

                    DB::table('admission_applications')
                        ->where('id', $application->id)
                        ->update([
                            'onsite_capacity_snapshot' => $capacity,
                            'onsite_start_time_snapshot' => $special?->starts_at ?: ($hours['start'] ?? '07:00'),
                            'onsite_end_time_snapshot' => $special?->ends_at ?: ($hours['end'] ?? '17:00'),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->dropColumn([
                'onsite_capacity_snapshot',
                'onsite_start_time_snapshot',
                'onsite_end_time_snapshot',
            ]);
        });

        Schema::table('onsite_availabilities', function (Blueprint $table) {
            $table->dropColumn(['starts_at', 'ends_at']);
        });
    }
};
