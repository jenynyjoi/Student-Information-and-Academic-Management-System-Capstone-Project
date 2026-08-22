<?php

namespace App\Support;

use App\Models\SystemBackup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Whether the parts the system depends on are actually working.
 *
 * **Every line is checked, not asserted.** The Admin mockup this replaces had a
 * hardcoded panel reading "uptime 99.94%", "4.2 GB of 10 GB", "last backup
 * verified" — figures nobody measured, on a screen whose entire job is to tell
 * an administrator whether something is wrong. A health page that cannot go red
 * is worse than no health page, because it is trusted.
 *
 * So each check does the smallest real thing that proves the dependency: opens
 * a connection, writes and reads a file, reads the mail configuration. What
 * cannot honestly be checked is reported as unknown rather than green.
 *
 * Deliberately not an enterprise monitoring console — five checks, each one
 * answerable in a sentence.
 */
final class SystemHealth
{
    public const OK = 'ok';

    public const WARN = 'warn';

    public const FAIL = 'fail';

    public const UNKNOWN = 'unknown';

    /** @var array<string, array<string, string>> */
    public const STATE = [
        self::OK => ['label' => 'HEALTHY', 'bg' => '#dcfce7', 'fg' => '#15803d', 'dot' => '#22c55e'],
        self::WARN => ['label' => 'ATTENTION', 'bg' => '#fef3c7', 'fg' => '#a16207', 'dot' => '#f29c35'],
        self::FAIL => ['label' => 'FAILING', 'bg' => '#fee2e2', 'fg' => '#b91c1c', 'dot' => '#ef4444'],
        self::UNKNOWN => ['label' => 'UNKNOWN', 'bg' => '#f1f5f9', 'fg' => '#64748b', 'dot' => '#94a3b8'],
    ];

    /** @return array<string, mixed> */
    public static function snapshot(): array
    {
        $checks = [
            self::database(),
            self::storage(),
            self::mail(),
            self::queue(),
            self::backup(),
        ];

        $worst = self::OK;

        foreach ([self::FAIL, self::WARN, self::UNKNOWN] as $level) {
            if (collect($checks)->contains('state', $level)) {
                $worst = $level;
                break;
            }
        }

        return [
            'overall' => $worst,
            'overall_label' => self::STATE[$worst]['label'],
            'checked_at' => now()->format('M j, Y · g:i A'),
            'checks' => $checks,
        ];
    }

    /* ------------------------------------------------------------------ */

    /** Opens a real connection and times it. */
    private static function database(): array
    {
        try {
            $started = microtime(true);
            DB::connection()->getPdo();
            DB::select('select 1');
            $ms = (int) round((microtime(true) - $started) * 1000);

            // The database is remote and a round trip is ~270ms from here, so
            // "slow" has to mean slow *for this deployment*, not slow in the
            // abstract. Anything past two seconds is worth a look.
            $state = $ms > 2000 ? self::WARN : self::OK;

            return self::check(
                'Database', $state,
                DB::connection()->getDriverName().' · responded in '.$ms.'ms',
                'solar:database-bold',
            );
        } catch (\Throwable $e) {
            return self::check('Database', self::FAIL, 'Cannot connect: '.self::brief($e), 'solar:database-bold');
        }
    }

    /** Actually writes and reads back, because a readable disk can still be full. */
    private static function storage(): array
    {
        try {
            $probe = 'health/'.uniqid('probe_').'.txt';
            Storage::disk('local')->put($probe, 'ok');
            $readBack = Storage::disk('local')->get($probe) === 'ok';
            Storage::disk('local')->delete($probe);

            if (! $readBack) {
                return self::check('Document storage', self::FAIL, 'Wrote a test file but could not read it back', 'solar:folder-bold');
            }

            $path = storage_path('app');
            $free = @disk_free_space($path);
            $total = @disk_total_space($path);

            if (! $free || ! $total) {
                return self::check('Document storage', self::OK, 'Read and write confirmed · free space unavailable on this host', 'solar:folder-bold');
            }

            $usedPercent = (int) round((1 - $free / $total) * 100);

            return self::check(
                'Document storage',
                $usedPercent >= 90 ? self::WARN : self::OK,
                self::bytes($total - $free).' of '.self::bytes($total).' used ('.$usedPercent.'%)',
                'solar:folder-bold',
            );
        } catch (\Throwable $e) {
            return self::check('Document storage', self::FAIL, 'Not writable: '.self::brief($e), 'solar:folder-bold');
        }
    }

    /**
     * Reads the mail configuration.
     *
     * It does not send a test message: an administrator opening a dashboard
     * should not cause email to leave the school. The `log` driver is reported
     * as ATTENTION rather than healthy, because a school running on it thinks
     * it is sending mail and is not.
     */
    private static function mail(): array
    {
        $mailer = (string) config('mail.default');

        if ($mailer === 'log' || $mailer === 'array') {
            return self::check(
                'Email delivery', self::WARN,
                'Using the "'.$mailer.'" driver — messages are recorded, not delivered',
                'solar:letter-bold',
            );
        }

        $host = (string) config('mail.mailers.smtp.host', '');
        $username = (string) config('mail.mailers.smtp.username', '');

        if ($mailer === 'smtp' && (blank($host) || blank($username))) {
            return self::check('Email delivery', self::FAIL, 'SMTP is selected but the host or username is not configured', 'solar:letter-bold');
        }

        return self::check('Email delivery', self::OK, 'Configured via '.$mailer.($host ? ' · '.$host : ''), 'solar:letter-bold');
    }

    /** Whether background work has anywhere to go. */
    private static function queue(): array
    {
        $driver = (string) config('queue.default');

        if ($driver === 'sync') {
            return self::check(
                'Background jobs', self::WARN,
                'Running synchronously — long jobs will hold up the request that started them',
                'solar:refresh-square-bold',
            );
        }

        return self::check('Background jobs', self::OK, 'Queued via '.$driver, 'solar:refresh-square-bold');
    }

    /**
     * When a backup last ran, read from whatever the backup process leaves
     * behind.
     *
     * **Reported as UNKNOWN when nothing has been configured, never as
     * healthy.** A green "backed up" on a school that has no backup is the most
     * dangerous line this page could print.
     */
    private static function backup(): array
    {
        // Safe before the Super Admin migration has run.
        if (! Schema::hasTable('system_backups')) {
            return self::check(
                'Backup', self::UNKNOWN,
                'No backup has been recorded. Nothing here can confirm the database is being backed up.',
                'solar:cloud-upload-bold',
            );
        }

        $last = SystemBackup::query()
            ->whereIn('status', [SystemBackup::COMPLETED, SystemBackup::VERIFIED])
            ->latest('finished_at')
            ->first();

        if ($last === null) {
            $failed = SystemBackup::query()->where('status', SystemBackup::FAILED)->latest()->first();

            return self::check(
                'Backup',
                $failed ? self::FAIL : self::UNKNOWN,
                $failed
                    ? 'The last attempt failed: '.Str::limit((string) $failed->error, 120)
                    : 'No backup has ever completed. Nothing here can confirm the database is being backed up.',
                'solar:cloud-upload-bold',
            );
        }

        $hours = $last->finished_at ? $last->finished_at->diffInHours(now()) : 999;

        // A row saying a backup happened is not the same as the file still
        // being there — the second is what a restore actually needs.
        if (! $last->fileExists()) {
            return self::check(
                'Backup', self::FAIL,
                $last->reference.' is recorded but its file is missing from storage.',
                'solar:cloud-upload-bold',
            );
        }

        return self::check(
            'Backup',
            $hours > 48 ? self::WARN : self::OK,
            $last->reference.' · '.$last->sizeLabel().' · '.$last->finished_at->diffForHumans()
                .($last->status === SystemBackup::VERIFIED ? ' · verified' : ' · not yet verified'),
            'solar:cloud-upload-bold',
        );
    }

    /* ------------------------------------------------------------------ */

    /** @return array<string, mixed> */
    private static function check(string $label, string $state, string $detail, string $icon): array
    {
        return [
            'label' => $label,
            'state' => $state,
            'detail' => $detail,
            'icon' => $icon,
            'chip' => self::STATE[$state]['label'],
            'chip_bg' => self::STATE[$state]['bg'],
            'chip_fg' => self::STATE[$state]['fg'],
            'dot' => self::STATE[$state]['dot'],
        ];
    }

    private static function bytes(float $bytes): string
    {
        foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $unit) {
            if ($bytes < 1024 || $unit === 'TB') {
                return round($bytes, $unit === 'B' || $unit === 'KB' ? 0 : 1).' '.$unit;
            }

            $bytes /= 1024;
        }

        return (string) $bytes;
    }

    private static function brief(\Throwable $e): string
    {
        return Str::limit(str_replace(["\n", "\r"], ' ', $e->getMessage()), 120);
    }
}
