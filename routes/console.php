<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// ── Scheduled Tasks ───────────────────────────────────────────

// Assign daily challenge every midnight
Schedule::command('eyesh:assign-daily-challenge')->dailyAt('00:00');

// Update weekly leaderboard every hour
Schedule::command('eyesh:update-leaderboard --period=weekly')->hourly();

// Update monthly leaderboard daily
Schedule::command('eyesh:update-leaderboard --period=monthly')->dailyAt('01:00');

// Update all-time leaderboard daily
Schedule::command('eyesh:update-leaderboard --period=alltime')->dailyAt('02:00');

// Expire subscriptions daily at 03:00
Schedule::command('eyesh:expire-subscriptions')->dailyAt('03:00');

// Prune old OCR temp files
Schedule::call(function () {
    $dir = storage_path('app/ocr_temp');
    if (is_dir($dir)) {
        foreach (glob($dir . '/*') as $file) {
            if (filemtime($file) < time() - 3600) @unlink($file);
        }
    }
})->hourly();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
