<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Label batches: "ends soon" reminders and expiry (needs `php artisan schedule:work` or a cron entry).
Illuminate\Support\Facades\Schedule::command('listings:lifetime')->hourly()->withoutOverlapping();
Illuminate\Support\Facades\Schedule::command('leads:follow-up')->hourly()->withoutOverlapping();
// Telegram web apps: rebuild the cached catalogs once a day (changes rebuild them as they happen too).
Illuminate\Support\Facades\Schedule::command('telegram:catalog-cache')->dailyAt('04:30')->withoutOverlapping();
// Shared hosting has no always-running worker: cron runs the queue every minute until it is empty (≤ 50 s).
Illuminate\Support\Facades\Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();
Illuminate\Support\Facades\Schedule::command('storefront:warm-home')->everyMinute()->withoutOverlapping();
// Monitoring (2026-12-18): a heartbeat proves cron runs every minute; sent-message log kept 30 days.
Illuminate\Support\Facades\Schedule::call(fn () => App\Support\Monitor::heartbeat())->everyMinute()->name('monitor:heartbeat');
Illuminate\Support\Facades\Schedule::command('model:prune', ['--model' => [App\Models\TelegramMessage::class, App\Models\PageView::class, App\Models\SiteSearch::class]])->dailyAt('03:30');
// Visits of the ready-made home page (counted in a file, before Laravel starts) go into the statistics.
Illuminate\Support\Facades\Schedule::call(fn () => App\Support\Visits::import())->everyMinute()->name('visits:import')->withoutOverlapping();
