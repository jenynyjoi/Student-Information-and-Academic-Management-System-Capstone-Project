<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Admission reminders and slot forfeiture. Once a day is enough — the schedule
// is measured in days (see config/mmsc.php), and the command is idempotent, so
// a missed run catches up on the next one rather than double-sending.
Schedule::command('admission:lifecycle')->dailyAt('07:00');
Schedule::command('documents:notify-overdue')->dailyAt('07:05');
