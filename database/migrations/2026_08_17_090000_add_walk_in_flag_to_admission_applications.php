<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Walk-in intake: an application the Registrar fills in at the counter for a
 * family with no Google account tied to it. Purely additive — `google_id`/
 * `google_email` stay NOT NULL and get a synthetic, unique value instead, so
 * nothing that assumes they're set anywhere else in the system breaks.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->boolean('is_walk_in')->default(false)->after('google_avatar');
            $table->foreignId('walked_in_by')->nullable()->after('is_walk_in')->constrained('users')->nullOnDelete();
            $table->timestamp('walked_in_at')->nullable()->after('walked_in_by');
        });
    }

    public function down(): void
    {
        Schema::table('admission_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('walked_in_by');
            $table->dropColumn(['is_walk_in', 'walked_in_at']);
        });
    }
};
