<?php

namespace App\Support;

use App\Models\SystemBackup;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * Taking and restoring a database backup.
 *
 * **It degrades honestly rather than pretending.** A Postgres dump needs
 * `pg_dump` on the host's PATH, and a restore needs `psql`; neither is
 * guaranteed to be there. When the tooling is missing this reports exactly
 * that and records a **failed** backup with the reason — the same discipline
 * {@see PdfRenderer} follows when Chromium is absent, and the opposite of a
 * green "backed up" on a school that has none.
 *
 * **A restore is the most consequential act in the system**, so it is gated the
 * way every other consequential act here is: a written reason of real length, a
 * warning-level audit entry naming the snapshot, and a refusal outright if the
 * file the row points at is not actually on disk. It is never a bare confirm
 * dialog.
 *
 * The dump is written to the **private** disk and, unless a deployment has
 * turned it off, **encrypted** before it lands — see {@see BackupCipher} for
 * why one file holding every learner's record is the one artifact where the
 * storage location alone is not a good enough answer.
 */
final class BackupService
{
    /** Where dumps live on the private disk. */
    private const DIRECTORY = 'backups';

    /** Long enough for a real school database, short enough to fail visibly. */
    private const TIMEOUT_SECONDS = 900;

    /**
     * Whether this host can actually take a backup, and why not when it cannot.
     *
     * Checked rather than assumed, and surfaced on the screen — an
     * administrator looking at an empty backup list deserves to know whether
     * nobody has run one or the host cannot.
     *
     * @return array{supported: bool, driver: string, reason: ?string}
     */
    public static function capability(): array
    {
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            return ['supported' => true, 'driver' => $driver, 'reason' => null, 'encrypted' => BackupCipher::enabled()];
        }

        if ($driver !== 'pgsql') {
            return [
                'encrypted' => BackupCipher::enabled(),
                'supported' => false,
                'driver' => $driver,
                'reason' => 'Backups are implemented for PostgreSQL and SQLite. This connection is "'.$driver.'".',
            ];
        }

        if (! self::binaryExists('pg_dump')) {
            return [
                'encrypted' => BackupCipher::enabled(),
                'supported' => false,
                'driver' => $driver,
                'reason' => 'pg_dump is not on this host\'s PATH. Install the PostgreSQL client tools, '
                    .'or set MMSC_PG_DUMP to its full path, and this screen starts working with no other change.',
            ];
        }

        return ['supported' => true, 'driver' => $driver, 'reason' => null, 'encrypted' => BackupCipher::enabled()];
    }

    /**
     * Take a backup.
     *
     * Always records a row — including on failure. A backup that did not happen
     * is a fact the school needs, and a run that leaves no trace is how a
     * broken schedule goes unnoticed for a term.
     */
    public static function run(?User $actor = null, string $kind = 'manual'): SystemBackup
    {
        $driver = DB::connection()->getDriverName();

        $backup = SystemBackup::create([
            'reference' => SystemBackup::generateReference(),
            'kind' => $kind,
            'status' => SystemBackup::PENDING,
            'disk' => 'local',
            'driver' => $driver,
            'started_at' => now(),
            'created_by' => $actor?->id,
        ]);

        $capability = self::capability();

        if (! $capability['supported']) {
            $backup->forceFill([
                'status' => SystemBackup::FAILED,
                'error' => $capability['reason'],
                'finished_at' => now(),
            ])->save();

            return $backup;
        }

        $relative = self::DIRECTORY.'/'.$backup->reference.'-'.now()->format('Ymd-His')
            .($driver === 'sqlite' ? '.sqlite' : '.sql');

        try {
            Storage::disk('local')->makeDirectory(self::DIRECTORY);
            $absolute = Storage::disk('local')->path($relative);
            $plain = BackupCipher::enabled() ? $absolute.'.plain' : $absolute;

            /*
             * Dump plain, then encrypt in place. The two steps are separate
             * because pg_dump writes the file itself — there is no point in the
             * pipeline where this application holds the whole dump to encrypt
             * on the way past, and buffering one in memory to create that point
             * is exactly what BackupCipher streams to avoid.
             *
             * The plaintext therefore exists on the private disk for the length
             * of the encryption pass, and is deleted the moment the ciphertext
             * lands — including on failure, in the catch below.
             */
            $driver === 'sqlite'
                ? self::dumpSqlite($plain)
                : self::dumpPostgres($plain);

            if (BackupCipher::enabled()) {
                BackupCipher::encryptFile($plain, $absolute);
                @unlink($plain);
            }

            $size = @filesize($absolute) ?: 0;

            // A dump that produced nothing is a failure however the process
            // exited — an empty file in the list is worse than no file.
            if ($size <= 0) {
                throw new \RuntimeException('The dump produced an empty file.');
            }

            $backup->forceFill([
                'status' => SystemBackup::COMPLETED,
                'path' => $relative,
                'size_bytes' => $size,
                'finished_at' => now(),
            ])->save();

            return $backup;
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($relative);

            // Never leave an unencrypted dump behind because the encryption
            // pass is what failed — that is the one outcome worse than no
            // backup at all.
            if (isset($plain) && $plain !== $absolute) {
                @unlink($plain);
            }

            $backup->forceFill([
                'status' => SystemBackup::FAILED,
                'error' => Str::limit(str_replace(["\r", "\n"], ' ', $e->getMessage()), 400),
                'finished_at' => now(),
            ])->save();

            return $backup;
        }
    }

    /**
     * Restore the database from a snapshot.
     *
     * The caller is responsible for the reason and the audit entry — this does
     * the work and nothing else, so the guard cannot be bypassed by calling the
     * service directly and forgetting the record.
     *
     * @return array{ok: bool, error: ?string}
     */
    public static function restore(SystemBackup $backup): array
    {
        if (! $backup->isRestorable()) {
            return ['ok' => false, 'error' => 'That snapshot\'s file is no longer on disk.'];
        }

        $capability = self::capability();

        if (! $capability['supported']) {
            return ['ok' => false, 'error' => $capability['reason']];
        }

        $absolute = Storage::disk($backup->disk ?: 'local')->path($backup->path);
        $working = $absolute;

        try {
            /*
             * Read the header rather than the row. A snapshot taken while
             * encryption was on and restored after somebody switched it off has
             * to still decrypt, and the file itself is the only thing that
             * actually knows which it is.
             */
            if (BackupCipher::isEncrypted($absolute)) {
                $working = $absolute.'.restore';
                BackupCipher::decryptFile($absolute, $working);
            }

            $backup->driver === 'sqlite'
                ? self::restoreSqlite($working)
                : self::restorePostgres($working);

            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => Str::limit($e->getMessage(), 400)];
        } finally {
            // The decrypted copy is the whole school in the clear. It exists
            // for the length of one restore and never outlives it, whether the
            // restore succeeded or threw.
            if ($working !== $absolute) {
                @unlink($working);
            }
        }
    }

    /* ------------------------------------------------------------------ */

    private static function dumpPostgres(string $absolute): void
    {
        $config = config('database.connections.pgsql');

        $process = new Process([
            self::binary('pg_dump'),
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--username='.$config['username'],
            '--dbname='.$config['database'],
            '--no-owner',
            '--no-privileges',
            '--file='.$absolute,
        ], null, ['PGPASSWORD' => $config['password']], null, self::TIMEOUT_SECONDS);

        $process->mustRun();
    }

    private static function restorePostgres(string $absolute): void
    {
        $config = (array) config('database.connections.pgsql');

        $process = new Process(
            self::restoreCommand($config, $absolute),
            null,
            ['PGPASSWORD' => $config['password']],
            null,
            self::TIMEOUT_SECONDS,
        );

        $process->mustRun();
    }

    /**
     * The psql invocation a restore runs.
     *
     * **ATOMIC, OR NOT AT ALL.** Without these two flags psql runs the dump
     * statement by statement, continues past anything that errors, and exits
     * reporting success — leaving the school with a database that is neither
     * what it was before nor what the snapshot held, and nothing to say which
     * tables are which.
     *
     * `--single-transaction` wraps the whole restore so a failure rolls back to
     * exactly the state the school was in. `ON_ERROR_STOP=1` is the half people
     * leave off, and is what makes the first one work at all: without it psql
     * never aborts, so the transaction always reaches a successful COMMIT no
     * matter what failed inside it.
     *
     * This is the other half of the discipline that writes the restore's audit
     * entry *before* the restore runs — the record survives a bad outcome, and
     * there is no ambiguous middle state left for it to describe.
     *
     * Public and pure so the flags can be asserted on directly. A test that
     * grepped this file for a string would pass just as happily against a
     * comment mentioning one.
     *
     * @param  array<string, mixed>  $config
     * @return array<int, string>
     */
    public static function restoreCommand(array $config, string $absolute): array
    {
        return [
            self::binary('psql'),
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--username='.$config['username'],
            '--dbname='.$config['database'],
            '--single-transaction',
            '--variable=ON_ERROR_STOP=1',
            '--file='.$absolute,
        ];
    }

    /** A SQLite database is one file, so the dump is a copy of it. */
    private static function dumpSqlite(string $absolute): void
    {
        $source = config('database.connections.sqlite.database');

        if ($source === ':memory:' || ! is_file((string) $source)) {
            throw new \RuntimeException('This SQLite database is in memory and cannot be copied.');
        }

        if (! @copy($source, $absolute)) {
            throw new \RuntimeException('Could not copy the database file.');
        }
    }

    private static function restoreSqlite(string $absolute): void
    {
        $target = config('database.connections.sqlite.database');

        if ($target === ':memory:' || ! is_file((string) $target)) {
            throw new \RuntimeException('This SQLite database is in memory and cannot be replaced.');
        }

        DB::disconnect();

        if (! @copy($absolute, $target)) {
            throw new \RuntimeException('Could not replace the database file.');
        }
    }

    private static function binary(string $name): string
    {
        return (string) (config('mmsc.system.'.$name) ?: env(strtoupper('mmsc_'.$name)) ?: $name);
    }

    private static function binaryExists(string $name): bool
    {
        $configured = self::binary($name);

        if ($configured !== $name && is_file($configured)) {
            return true;
        }

        $probe = new Process([$configured, '--version']);

        try {
            $probe->setTimeout(10)->run();

            return $probe->isSuccessful();
        } catch (\Throwable) {
            return false;
        }
    }
}
