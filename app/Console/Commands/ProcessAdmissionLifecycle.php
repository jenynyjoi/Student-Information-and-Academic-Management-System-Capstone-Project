<?php

namespace App\Console\Commands;

use App\Http\Controllers\Registrar\EnrollmentStatusController;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\AuditLog;
use App\Models\DocumentReminder;
use App\Models\Student;
use App\Support\AdmissionNotifier;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Keeps submitted applications moving: reminds applicants on MMSC's configured
 * schedule, then forfeits the slot once the validity period runs out.
 *
 * Both the window and the reminder days are house rules, not DepEd ones — they
 * live in `config('mmsc.admission')` so the school can change them without a
 * code change. Setting `validity_days` to null switches expiration off entirely
 * and this command then only sends reminders.
 */
class ProcessAdmissionLifecycle extends Command
{
    protected $signature = 'admission:lifecycle {--dry-run : Report what would happen without sending or changing anything}';

    protected $description = 'Send admission reminder emails and expire applications past their validity period';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $applications = AdmissionApplication::query()
            ->with('documents')
            ->whereNotNull('submitted_at')
            ->whereIn('review_status', AdmissionApplication::EXPIRABLE_REVIEW_STATUSES)
            ->get();

        $expired = 0;
        $reminded = 0;

        foreach ($applications as $application) {
            if ($this->hasExpired($application)) {
                $expired++;
                $this->line("  expire   {$application->reference_code} — {$application->full_name}");

                if (! $dryRun) {
                    $application->forceFill(['review_status' => AdmissionApplication::REVIEW_EXPIRED])->save();
                    AdmissionNotifier::expired($application);
                    AuditLog::record(
                        'Application expired — validity period elapsed',
                        $application->reference_code.' — '.$application->full_name,
                        'admission',
                        'warning'
                    );
                }

                continue;
            }

            $day = $this->dueReminderDay($application);

            if ($day === null) {
                continue;
            }

            $reminded++;
            $this->line("  remind   {$application->reference_code} — day {$day}");

            if (! $dryRun) {
                $daysLeft = $application->expires_at
                    ? max(0, (int) now()->startOfDay()->diffInDays($application->expires_at->startOfDay(), false))
                    : 0;

                AdmissionNotifier::expiryReminder($application, $daysLeft);
                $application->forceFill(['last_reminder_day' => $day])->save();
            }
        }

        $documents = $this->remindOutstandingDocuments($dryRun);

        $this->info(($dryRun ? '[dry run] ' : '')."Reminders: {$reminded}   Expired: {$expired}   Reviewed: {$applications->count()}");
        $this->info(($dryRun ? '[dry run] ' : '')."Document reminders: {$documents}");

        return self::SUCCESS;
    }

    /**
     * The second, unrelated schedule: outstanding documents owed by learners who
     * are already on the roster.
     *
     * Nothing here is at risk of forfeiture — the child is enrolled — so this
     * runs off the Registrar's submission deadline rather than the application's
     * validity period, on its own configurable cadence.
     */
    private function remindOutstandingDocuments(bool $dryRun): int
    {
        $schedule = collect(config('mmsc.admission.document_reminder_days', []))
            ->map(fn ($day) => (int) $day)
            ->sort()
            ->values();

        if ($schedule->isEmpty()) {
            return 0;
        }

        $students = Student::query()
            ->with(['application.documents'])
            ->where('academic_year', config('mmsc.academic_year', '2026-2027'))
            ->where('enrollment_status', Student::TEMPORARILY_ENROLLED)
            ->get();

        $sent = 0;

        foreach ($students as $student) {
            foreach ($student->outstandingDocuments() as $document) {
                $day = $this->dueDocumentReminder($document, $schedule);

                if ($day === null) {
                    continue;
                }

                $sent++;
                $this->line("  remind   {$student->student_no} — {$document->doc_key} (day {$day})");

                if ($dryRun) {
                    continue;
                }

                $result = AdmissionNotifier::documentReminder(
                    $student->application,
                    $document,
                    null,
                    $student->fullName(),
                );

                EnrollmentStatusController::recordReminder(
                    $student,
                    $document,
                    $result,
                    DocumentReminder::AUTOMATIC,
                    null,
                    null,
                );

                $document->forceFill([
                    'last_reminder_day' => $day,
                    'last_reminder_sent_at' => now(),
                ])->save();
            }
        }

        return $sent;
    }

    /**
     * The nearest scheduled point this document has reached and not been
     * reminded at.
     *
     * Days count *down* to the deadline, so progress means a smaller number and
     * "not yet sent" means the stored day is larger than the candidate. Taking
     * the closest one keeps a scheduler outage from firing the day-14, day-7 and
     * day-3 notices in the same minute.
     *
     * @param  Collection<int, int>  $schedule
     */
    private function dueDocumentReminder(AdmissionDocument $document, $schedule): ?int
    {
        $daysLeft = $document->daysToDeadline();

        if ($daysLeft === null) {
            return null;
        }

        $sent = $document->last_reminder_day;

        return $schedule
            ->filter(fn (int $day) => $day >= $daysLeft && ($sent === null || $day < $sent))
            ->min();
    }

    private function hasExpired(AdmissionApplication $application): bool
    {
        return $application->expires_at !== null && $application->expires_at->isPast();
    }

    /**
     * The furthest-along reminder now due that hasn't been sent yet.
     *
     * Taking the furthest rather than the next one matters when the scheduler
     * has been down: an application 20 days old gets the day-14 notice once,
     * not days 3, 7 and 14 in the same minute.
     */
    private function dueReminderDay(AdmissionApplication $application): ?int
    {
        $age = (int) $application->submitted_at->startOfDay()->diffInDays(now()->startOfDay());
        $sent = (int) ($application->last_reminder_day ?? 0);

        $due = collect(config('mmsc.admission.reminder_days', []))
            ->map(fn ($day) => (int) $day)
            ->filter(fn (int $day) => $day <= $age && $day > $sent)
            ->max();

        return $due ?: null;
    }
}
