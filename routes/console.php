<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('progress-notes:send-follow-up-reminders', function (\App\Services\ProgressNoteReminderService $reminders) {
    $count = $reminders->sendDueFollowUpReminders();
    $this->info("{$count} pengingat tindak lanjut dikirim.");
})->purpose('Send scheduled reminders for progress note follow-ups');

Schedule::command('progress-notes:send-follow-up-reminders')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
