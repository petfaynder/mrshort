<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\User;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class LeaderboardCacheJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('LeaderboardCacheJob started.');

        $ttlSeconds = SiteSetting::getCacheTtl('leaderboard');
        $safeColumns = ['id', 'name', 'avatar', 'gamification_points', 'monthly_earnings', 'current_streak'];

        $allTimeLeaderboard = User::select($safeColumns)
            ->orderByDesc('gamification_points')
            ->limit(100)
            ->get();
        Cache::put('leaderboard_all_time', $allTimeLeaderboard, now()->addSeconds($ttlSeconds));

        $monthlyLeaderboard = User::select($safeColumns)
            ->orderByDesc('monthly_earnings')
            ->orderByDesc('gamification_points')
            ->limit(100)
            ->get();
        Cache::put('leaderboard_monthly', $monthlyLeaderboard, now()->addSeconds($ttlSeconds));

        $weeklyLeaderboard = User::select($safeColumns)
            ->orderByDesc('current_streak')
            ->orderByDesc('gamification_points')
            ->limit(100)
            ->get();
        Cache::put('leaderboard_weekly', $weeklyLeaderboard, now()->addSeconds($ttlSeconds));

        Log::info('LeaderboardCacheJob completed. TTL: ' . $ttlSeconds . ' seconds.');
    }
}
