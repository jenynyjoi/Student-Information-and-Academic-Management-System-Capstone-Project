<?php

namespace App\Console\Commands;

use App\Models\DocumentRequest;
use App\Models\DocumentRequestClearance;
use App\Support\DocumentTimeline;
use App\Support\PortalNotifier;
use Illuminate\Console\Command;

class NotifyOverdueDocumentRequests extends Command
{
    protected $signature = 'documents:notify-overdue';

    protected $description = 'Notify families and responsible offices about overdue document requests';

    public function handle(): int
    {
        $count = 0;
        $rows = DocumentRequestClearance::query()
            ->with(['documentRequest.student.section.adviser'])
            ->whereNull('closed_at')
            ->whereIn('status', [DocumentRequestClearance::PENDING, DocumentRequestClearance::UNCLEARED])
            ->get();

        foreach ($rows as $row) {
            $request = $row->documentRequest;

            if ($request === null
                || ! $request->isOpen()
                || $request->school_to_school
                || $request->ready_at !== null
                || DocumentTimeline::forOffice($row)['state'] !== 'overdue') {
                continue;
            }

            PortalNotifier::documentRequestOverdue($row);
            $count++;
        }

        $this->info("Processed {$count} overdue office sign-off(s).");

        return self::SUCCESS;
    }
}
