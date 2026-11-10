<?php

use App\Models\ActivityLog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('monitoring:heartbeat', function () {
    Cache::put('scheduler_last_heartbeat', now()->toIso8601String(), now()->addDays(7));
    $this->info('Scheduler heartbeat recorded: ' . now()->toIso8601String());
})->purpose('Touch scheduler heartbeat timestamp for system monitoring diagnostics');

Artisan::command('monitoring:prune-logs {--days=90}', function () {
    $days = (int) $this->option('days');
    $count = ActivityLog::where('created_at', '<', now()->subDays($days))->delete();
    $this->info("Pruned {$count} activity log records older than {$days} days.");
})->purpose('Prune activity log records older than specified retention period');

Schedule::command('monitoring:heartbeat')->everyMinute();
Schedule::command('monitoring:prune-logs --days=90')->daily();
