<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The source column was introduced alongside the Balik-Aral workflow.
        // Repair installations where that earlier migration was recorded as
        // complete but the column is absent from the live schema.
        if (! Schema::hasColumn('admission_applications', 'source')) {
            Schema::table('admission_applications', function (Blueprint $table) {
                $table->string('source')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        // This is a repair migration. Keep the column because application code
        // and the original Balik-Aral migration depend on it.
    }
};
