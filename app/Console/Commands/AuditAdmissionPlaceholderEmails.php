<?php

namespace App\Console\Commands;

use App\Models\AdmissionApplication;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AuditAdmissionPlaceholderEmails extends Command
{
    protected $signature = 'admission:audit-placeholder-emails {--apply : Null placeholder Google emails on walk-in applications}';

    protected $description = 'List legacy internal placeholder emails and optionally clear walk-in application placeholders';

    public function handle(): int
    {
        $domain = AdmissionApplication::PLACEHOLDER_EMAIL_DOMAIN;
        $pattern = '%@'.$domain;
        $applications = AdmissionApplication::query()
            ->where(function ($query) use ($pattern) {
                $query->whereRaw('LOWER(google_email) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(guardian_email) LIKE ?', [$pattern]);
            })
            ->orderBy('id')
            ->get(['id', 'reference_code', 'first_name', 'last_name', 'google_email', 'guardian_email', 'is_walk_in']);

        $parentAccounts = User::query()
            ->where('role', 'parent')
            ->whereRaw('LOWER(email) LIKE ?', [$pattern])
            ->orderBy('id')
            ->get(['id', 'name', 'email']);

        $rows = [];

        foreach ($applications as $application) {
            foreach (['google_email', 'guardian_email'] as $field) {
                $email = $application->{$field};

                if (! AdmissionApplication::isPlaceholderEmail($email)) {
                    continue;
                }

                $rows[] = [
                    'type' => $application->is_walk_in ? 'Walk-in application' : 'Application',
                    'id' => $application->id,
                    'reference' => $application->reference_code ?: '—',
                    'name' => trim($application->first_name.' '.$application->last_name) ?: '—',
                    'email field' => $field,
                    'email' => $email,
                    'action' => $application->is_walk_in && $field === 'google_email'
                        ? ($this->option('apply') ? 'will be cleared' : 'eligible to clear')
                        : 'manual correction required',
                ];
            }
        }

        foreach ($parentAccounts as $account) {
            $rows[] = [
                'type' => 'Parent Portal account',
                'id' => $account->id,
                'reference' => '—',
                'name' => $account->name,
                'email field' => 'email',
                'email' => $account->email,
                'action' => 'manual correction required',
            ];
        }

        if ($rows !== []) {
            $this->table(['Type', 'ID', 'Reference', 'Name', 'Field', 'Email', 'Action'], $rows);
        } else {
            $this->info('No application or Parent Portal placeholder emails found.');
        }

        if (! $this->option('apply')) {
            $this->line('Dry run only. Use --apply to clear placeholder google_email values on walk-in applications.');

            return self::SUCCESS;
        }

        $updated = DB::table('admission_applications')
            ->where('is_walk_in', true)
            ->whereRaw('LOWER(google_email) LIKE ?', [$pattern])
            ->update(['google_email' => null]);

        $this->info("Cleared {$updated} walk-in application placeholder Google email(s). No emails were sent.");

        return self::SUCCESS;
    }
}
