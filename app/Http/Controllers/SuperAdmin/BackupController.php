<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SystemBackup;
use App\Support\AdminSystemNotifier;
use App\Support\BackupService;
use App\Support\SuperAdminPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Database backups and restores.
 *
 * **This is the one area with no home anywhere else in the system.** The Admin
 * portal's health check can say whether a backup exists; it cannot take one,
 * and it certainly cannot put one back.
 *
 * **A restore is the most consequential act in this application.** It can undo
 * work across every department at once — a term of grades, a day of receipts, a
 * roster somebody spent a week on — which is more than any single account
 * change or clearance override can do. So it is gated the way every other
 * consequential act here is gated, and one notch harder: a written reason of
 * real length, the snapshot named in the confirmation, and a **warning**-level
 * audit entry.
 *
 * Warning rather than a new tier, deliberately: `info` / `warning` / `critical`
 * is the scale a void, a Force Clear, a reopened section and a reverted
 * clearance already use, and inventing a fourth level for one screen would make
 * every existing entry harder to read.
 */
class BackupController extends Controller
{
    /** Take a backup now. */
    public function store(Request $request): JsonResponse
    {
        $capability = BackupService::capability();

        if (! $capability['supported']) {
            throw ValidationException::withMessages(['backup' => $capability['reason']]);
        }

        $backup = BackupService::run($request->user(), 'manual');

        AuditLog::record(
            $backup->status === SystemBackup::FAILED
                ? 'Backup FAILED — '.$backup->reference.': '.$backup->error
                : 'Backup taken — '.$backup->reference.' ('.$backup->sizeLabel().')',
            'Super Admin — Database Backups',
            'system',
            $backup->status === SystemBackup::FAILED ? 'warning' : 'info',
        );

        if ($backup->status === SystemBackup::FAILED) {
            AdminSystemNotifier::send(
                'Database backup failed',
                'A database backup attempt did not complete.',
                [
                    'Backup reference' => $backup->reference,
                    'Reason' => (string) $backup->error,
                ],
            );
        }

        return $this->fresh(
            $backup->status === SystemBackup::FAILED
                ? 'The backup did not complete: '.$backup->error
                : 'Backup '.$backup->reference.' taken — '.$backup->sizeLabel().'.',
        );
    }

    /**
     * Mark a snapshot as verified.
     *
     * Its own act because **a file that exists is not a file anybody has
     * confirmed restores**, and a backup nobody has ever tested is the classic
     * way a school finds out it has none. The system checks the file is still
     * there; a person confirms it is worth something.
     */
    public function verify(Request $request, SystemBackup $backup): JsonResponse
    {
        if (! $backup->fileExists()) {
            throw ValidationException::withMessages([
                'backup' => 'That snapshot\'s file is no longer on disk, so there is nothing to verify.',
            ]);
        }

        $backup->forceFill([
            'status' => SystemBackup::VERIFIED,
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ])->save();

        AuditLog::record(
            'Backup verified — '.$backup->reference,
            'Super Admin — Database Backups',
            'system',
            'info',
        );

        return $this->fresh('Backup '.$backup->reference.' marked as verified.');
    }

    /**
     * Restore the database from a snapshot.
     *
     * The reason is required and is checked before anything runs, so a restore
     * can never happen without one on the record.
     */
    public function restore(Request $request, SystemBackup $backup): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:20', 'max:1000'],
            'acknowledged' => ['accepted'],
        ], [
            'reason.required' => 'Say why the database is being restored — this goes on the record against your name.',
            'reason.min' => 'Give a real reason. A restore can undo work across every department at once.',
            'acknowledged.accepted' => 'Confirm you understand that changes made since this snapshot will be lost.',
        ]);

        if (! $backup->isRestorable()) {
            throw ValidationException::withMessages([
                'reason' => 'That snapshot cannot be restored from — its file is no longer on disk.',
            ]);
        }

        // Recorded BEFORE the attempt. A restore that succeeds takes the
        // database back to a point before this row existed, so writing it
        // afterwards would erase the record of the act itself.
        AuditLog::record(
            'DATABASE RESTORE from '.$backup->reference.' ('.$backup->taken_at.') — '.$validated['reason'],
            'Super Admin — Database Backups',
            'system',
            'warning',
        );

        $result = BackupService::restore($backup);

        if (! $result['ok']) {
            AuditLog::record(
                'Database restore FAILED from '.$backup->reference.' — '.$result['error'],
                'Super Admin — Database Backups',
                'system',
                'warning',
            );

            AdminSystemNotifier::send(
                'Database restore failed',
                'A database restore attempt did not complete.',
                [
                    'Backup reference' => $backup->reference,
                    'Reason' => (string) $result['error'],
                ],
            );

            throw ValidationException::withMessages(['reason' => 'The restore did not complete: '.$result['error']]);
        }

        AdminSystemNotifier::send(
            'Database restore completed',
            'The database was restored from a backup.',
            [
                'Backup reference' => $backup->reference,
                'Initiated by' => $request->user()->name,
            ],
        );

        return $this->fresh(
            'Database restored from '.$backup->reference.'. Sign out and back in — every screen is now reading the restored data.',
        );
    }

    private function fresh(string $message): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'message' => $message,
            'backups' => SuperAdminPresenter::backups(),
        ]);
    }
}
