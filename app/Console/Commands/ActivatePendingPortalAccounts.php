<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Student;
use App\Models\User;
use App\Support\AdmissionEnroller;
use App\Support\PortalNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * One-time backfill for `mmsc.admission.portal_access_enabled` flipping on.
 *
 * Every account `AdmissionEnroller` created while the flag was off was left at
 * `Pending Activation` with a password nobody was ever told — it exists only as
 * a hash. Flipping the flag only changes behaviour for enrollments *from that
 * point on*; it does nothing for accounts already sitting in the hold. This
 * command is the other half: it finds them, issues each a fresh credential in
 * the school's published pattern, activates the account, and mails it — the
 * same email a same-day activation would have sent, just arriving late.
 *
 * A parent account is shared across every child linked to it
 * (`students.parent_user_id`), so it is activated and credentialed exactly
 * once per run even when several of their children are being backfilled in the
 * same pass — a second email would carry a second password that silently
 * invalidates the first, which is worse than not resending at all.
 */
class ActivatePendingPortalAccounts extends Command
{
    protected $signature = 'admission:activate-portals {--dry-run : Report who would be activated without changing or sending anything}';

    protected $description = 'Activate portal accounts held at Pending Activation and email fresh credentials';

    /** @var array<int, true> user ids already activated+mailed this run */
    private array $processed = [];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $students = Student::query()
            ->with(['user', 'parentUser'])
            ->where(function ($q) {
                $q->whereHas('user', fn ($u) => $u->where('status', 'Pending Activation'))
                    ->orWhereHas('parentUser', fn ($u) => $u->where('status', 'Pending Activation'));
            })
            ->orderBy('id')
            ->get();

        if ($students->isEmpty()) {
            $this->info('Nothing to activate — no accounts are pending.');

            return self::SUCCESS;
        }

        $activated = 0;
        $mailed = 0;

        foreach ($students as $student) {
            $credentials = [];

            if ($student->user && $student->user->status === 'Pending Activation' && ! isset($this->processed[$student->user->id])) {
                $credentials[] = $this->activate($student->user, 'student', $student->user->email, AdmissionEnroller::studentPassword($student->date_of_birth), $dryRun);
            }

            if ($student->parentUser && $student->parentUser->status === 'Pending Activation' && ! isset($this->processed[$student->parentUser->id])) {
                $credentials[] = $this->activate($student->parentUser, 'parent', $student->parentUser->email, AdmissionEnroller::parentPassword(), $dryRun);
            }

            $credentials = array_values(array_filter($credentials));

            if ($credentials === []) {
                continue;
            }

            $activated += count($credentials);

            foreach ($credentials as $c) {
                $this->line("  activate {$c['portal']} — {$c['username']} ({$student->fullName()})");
            }

            if ($dryRun) {
                continue;
            }

            PortalNotifier::accountsActivated($student, $credentials);
            $mailed++;

            AuditLog::record(
                'Portal account'.(count($credentials) > 1 ? 's' : '').' activated — '.
                    collect($credentials)->pluck('portal')->map('ucfirst')->implode(' & ').
                    ' (backfilled after portal_access_enabled)',
                $student->student_no.' — '.$student->fullName(),
                'records',
                'info'
            );
        }

        $this->info(($dryRun ? '[dry run] ' : '')."Accounts activated: {$activated}   Emails sent: {$mailed}");

        return self::SUCCESS;
    }

    /**
     * @return array{portal: string, username: string, password: string}|null
     */
    private function activate(User $user, string $portal, string $username, string $password, bool $dryRun): ?array
    {
        $this->processed[$user->id] = true;

        if (! $dryRun) {
            DB::transaction(function () use ($user, $password) {
                $user->forceFill([
                    'status' => 'Active',
                    'password' => Hash::make($password),
                    // The account was created before the flag was on, so this
                    // was never set to true at creation — set it now, since a
                    // fresh credential the family never chose is exactly what
                    // it exists to gate.
                    'must_change_password' => true,
                ])->save();
            });
        }

        return ['portal' => $portal, 'username' => $username, 'password' => $password];
    }
}
