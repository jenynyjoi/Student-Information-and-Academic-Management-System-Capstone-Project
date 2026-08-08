<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->nullable()->after('email')->index();
            $table->string('department')->nullable()->after('role');
            $table->string('status')->default('active')->after('department');
            $table->boolean('mfa_enabled')->default(false)->after('status');
            $table->timestamp('last_login_at')->nullable()->after('mfa_enabled');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'department', 'status', 'mfa_enabled', 'last_login_at']);
        });
    }
};
