<?php

namespace App\Providers;

use App\Http\Controllers\Registrar\RegistrarPortalController;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;

/**
 * Counts the queries a request makes, and writes them to
 * `storage/logs/queries.log`. Off unless `DB_PROFILE=true`.
 *
 * Exists because the thing that makes a page slow here is not visible in the
 * code: the database is remote (Supabase, ap-southeast-1) and every query is a
 * fixed ~270ms round trip whatever it returns, on top of ~870ms to open the
 * connection. So an N+1 against a 49-row table does not look like a slow
 * query — it looks like forty perfectly ordinary ones — and profiling by wall
 * clock alone points at the wrong thing.
 *
 * What it is for: turn it on, load the page, and read the count. If a shape
 * repeats down the log, that is an N+1 and the fix is an eager load. If the
 * count is simply high, the fix is to defer whatever the first screen does not
 * render (see the note on
 * {@see RegistrarPortalController}).
 *
 * Leave it off in normal use — it appends to a file on every request.
 */
class QueryProfilerServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (! env('DB_PROFILE', false)) {
            return;
        }

        $count = 0;
        $millis = 0.0;
        $lines = [];

        DB::listen(function (QueryExecuted $query) use (&$count, &$millis, &$lines) {
            $count++;
            $millis += $query->time;
            $lines[] = sprintf('%6.0fms  %s', $query->time, substr(preg_replace('/\s+/', ' ', $query->sql), 0, 160));
        });

        // Written on terminate so the figure covers the whole request, including
        // anything the response itself triggers.
        $this->app->terminating(function () use (&$count, &$millis, &$lines) {
            file_put_contents(
                storage_path('logs/queries.log'),
                sprintf(
                    "=== %s  %s  queries=%d  sql=%.2fs ===\n%s\n\n",
                    now()->toTimeString(),
                    request()->path(),
                    $count,
                    $millis / 1000,
                    implode("\n", $lines),
                ),
                FILE_APPEND,
            );
        });
    }
}
