<?php

use App\Jobs\AutoCheckoutAttendance;
use App\Jobs\MarkAbsentAttendance;
use App\Jobs\PurgeExpiredAttachments;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new PurgeExpiredAttachments)->dailyAt('02:00');
Schedule::job(new AutoCheckoutAttendance)->everyMinute();
Schedule::job(new MarkAbsentAttendance)->dailyAt('23:55');
