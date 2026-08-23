<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Real two-factor authentication, replacing the flag that only reported.
 *
 * `users.mfa_enabled` was a boolean somebody set. Nothing challenged for a
 * second factor anywhere in the application, so an account marked `true` was
 * exactly as reachable with a password alone as one marked `false` — and both
 * the Administrator's Security screen and the Super Administrator's policy
 * screen counted it as though it meant something.
 *
 * It is **dropped rather than kept alongside** the new columns. A stored
 * "has 2FA" boolean next to a `two_factor_confirmed_at` timestamp is two
 * answers to one question with no rule for which wins, and this codebase
 * derives that class of fact everywhere else (a balance from its payments, a
 * clearance state from its obligations, overdue from a due date). Whether an
 * account holds a second factor is now `two_factor_confirmed_at !== null` and
 * nothing else.
 *
 * The secret and the recovery codes are stored **encrypted** (the cast on the
 * model), because a database dump that carries them in the clear hands over the
 * second factor along with the first — which would leave the control looking
 * enforced while being worth nothing.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Encrypted at rest by the model cast; the column has to be text
            // rather than string because ciphertext is far longer than the
            // 32-character base32 secret inside it.
            $table->text('two_factor_secret')->nullable()->after('status');

            // Set only once a code from the app has actually been checked, so a
            // half-finished enrollment never counts as a second factor.
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_secret');

            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_confirmed_at');
        });

        if (Schema::hasColumn('users', 'mfa_enabled')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('mfa_enabled');
            });
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE users ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['two_factor_secret', 'two_factor_confirmed_at', 'two_factor_recovery_codes']);
            $table->boolean('mfa_enabled')->default(false);
        });
    }
};
