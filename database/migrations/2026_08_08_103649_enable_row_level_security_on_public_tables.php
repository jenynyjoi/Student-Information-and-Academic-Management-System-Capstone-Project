<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables Supabase's linter flags as publicly exposed via PostgREST with
     * no RLS. The app's own connection authenticates as the table owner
     * (`postgres`), which bypasses RLS regardless — this only blocks access
     * through Supabase's auto-generated Data API, which this app doesn't use.
     *
     * @var list<string>
     */
    private array $tables = [
        'access_requests',
        'audit_logs',
        'cache',
        'cache_locks',
        'capabilities',
        'failed_jobs',
        'job_batches',
        'jobs',
        'migrations',
        'password_reset_tokens',
        'role_permissions',
        'sessions',
        'users',
    ];

    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                DB::statement("ALTER TABLE \"{$table}\" ENABLE ROW LEVEL SECURITY");
            }
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                DB::statement("ALTER TABLE \"{$table}\" DISABLE ROW LEVEL SECURITY");
            }
        }
    }
};
