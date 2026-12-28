<?php

use App\Console\Commands\CleanRecordings;
use App\Console\Commands\RemindOfEvents;
use App\Console\Commands\RemindOfWork;
use App\Models\Application;
use App\Models\Display;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(CleanRecordings::class)->dailyAt('04:00')->timezone((string) config('app.local_timezone'));
Schedule::command('model:prune', ['--model' => [Display::class, Application::class]])->dailyAt('04:30')->timezone((string) config('app.local_timezone'));
Schedule::command(RemindOfWork::class)->dailyAt('09:00')->timezone((string) config('app.local_timezone'));
Schedule::command(RemindOfEvents::class)->dailyAt('18:00')->timezone((string) config('app.local_timezone'));
