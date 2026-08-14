<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Blackout dates for onsite verification scheduling — school holidays and
 * ad hoc Registrar closures. Registrar-maintained, so it lives in the
 * database rather than config: adding a closure must not require a deploy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_calendar_dates', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('type'); // holiday | registrar_closure
            $table->string('label');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE "school_calendar_dates" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('school_calendar_dates');
    }
};
