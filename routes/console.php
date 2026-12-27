<?php

use App\Jobs\DailyGoalResetJob;
use App\Jobs\LeaderboardCacheJob;
use App\Jobs\LevelUpCheckJob;
use App\Jobs\WeeklyGoalResetJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduler heartbeat for Admin Command Center health monitoring
Schedule::call(function () {
    Cache::put('scheduler:last_heartbeat', now()->toIso8601String(), now()->addMinutes(10));
})->everyMinute()->name('scheduler-heartbeat');

// User & Link lifecycle maintenance (honor admin-configured retention settings)
Schedule::command('users:auto-ban-deactivated')->daily()->withoutOverlapping();
Schedule::command('links:delete-inactive')->dailyAt('03:15')->withoutOverlapping();
Schedule::command('users:delete-unverified')->dailyAt('03:45')->withoutOverlapping();

// Gamification & Leaderboard jobs (migrated from legacy Console\Kernel)
Schedule::job(new DailyGoalResetJob())->daily()->withoutOverlapping();
Schedule::job(new WeeklyGoalResetJob())->weekly()->withoutOverlapping();
Schedule::job(new LevelUpCheckJob())->everyFiveMinutes()->withoutOverlapping();
Schedule::job(new LeaderboardCacheJob())->hourly()->withoutOverlapping();

// Gamification commands
Schedule::command('competition:end')->hourly()->withoutOverlapping();
Schedule::command('vip:monthly-reset')->monthlyOn(1, '00:00')->withoutOverlapping();
Schedule::command('team:weekly-reset')->weeklyOn(1, '00:00')->withoutOverlapping();

// CPM Campaign Management
Schedule::command('cpm:check-expired-campaigns')->hourly()->withoutOverlapping();

// Daily Deep Technical SEO Audit
Schedule::command('seo:audit --source=daily_cron')->dailyAt('04:15')->withoutOverlapping();

// Autonomous SEO Blog Autopilot (FULL_AUTO — respects admin-configured cadence)
Schedule::call(function () {
    if (!setting('seo_autopilot_enabled', config('seo.autopilot.enabled', false))) {
        return;
    }

    $cadence = (string) setting('seo_autopilot_cadence', config('seo.autopilot.cadence', 'every_2_days'));
    $lastRun = \App\Models\SeoAutopilotLog::where('task', 'autonomous_blog')
        ->where('status', 'OK')
        ->latest('created_at')
        ->first();

    $minHours = match ($cadence) {
        'daily' => 23,
        'every_2_days' => 47,
        'twice_weekly' => 80,
        'weekly' => 165,
        default => 47,
    };

    if ($lastRun && $lastRun->created_at->gt(now()->subHours($minHours))) {
        return;
    }

    \App\Jobs\GenerateAutonomousBlogPostJob::dispatch();
})->dailyAt('09:30')->name('seo-autonomous-blog')->withoutOverlapping();
