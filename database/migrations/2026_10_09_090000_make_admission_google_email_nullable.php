<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->string('google_email')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('admission_applications')->whereNull('google_email')->exists()) {
            throw new \RuntimeException(
                'Cannot make admission_applications.google_email non-nullable while NULL values exist. Correct those rows before rolling back this migration.'
            );
        }

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->string('google_email')->nullable(false)->change();
        });
    }
};
