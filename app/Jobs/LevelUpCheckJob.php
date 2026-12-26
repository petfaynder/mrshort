<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\GamificationReward;
use App\Models\LevelConfiguration;
use App\Models\User;
use App\Models\UserReward;
use App\Services\GamificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class LevelUpCheckJob implements ShouldQueue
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
        Log::info('LevelUpCheckJob started.');

        // Preload all level configurations & active level rewards once (0 N+1 queries)
        $levels = LevelConfiguration::orderBy('level')->get()->keyBy('level');
        if ($levels->isEmpty()) {
            Log::info('LevelUpCheckJob skipped: no level configurations.');
            return;
        }

        $rewardsByLevelId = GamificationReward::whereNotNull('level_id')
            ->where('is_active', true)
            ->get()
            ->groupBy('level_id');

        $hasUserRewardsTable = Schema::hasTable('user_rewards');
        $hasAchievementIdCol = $hasUserRewardsTable && Schema::hasColumn('user_rewards', 'achievement_id');
        $gamificationService = new GamificationService();

        User::with('userLevel')
            ->whereHas('userLevel')
            ->chunkById(200, function ($users) use ($levels, $rewardsByLevelId, $hasUserRewardsTable, $hasAchievementIdCol, $gamificationService) {
                foreach ($users as $user) {
                    $userLevel = $user->userLevel;
                    if (!$userLevel) {
                        continue;
                    }

                    $leveledUp = false;
                    $targetLevel = (int) $userLevel->level;
                    $xp = (int) $userLevel->experience_points;
                    $earnedConfigs = [];

                    while (true) {
                        $nextConfig = $levels->get($targetLevel + 1);
                        if (!$nextConfig || $xp < (int) $nextConfig->required_experience) {
                            break;
                        }
                        $targetLevel = (int) $nextConfig->level;
                        $earnedConfigs[] = $nextConfig;
                        $leveledUp = true;
                    }

                    if ($leveledUp) {
                        $userLevel->update(['level' => $targetLevel]);

                        foreach ($earnedConfigs as $config) {
                            $levelRewards = $rewardsByLevelId->get($config->id, collect());
                            foreach ($levelRewards as $reward) {
                                if ($hasUserRewardsTable) {
                                    $payload = [
                                        'user_id' => $user->id,
                                        'reward_id' => $reward->id,
                                    ];
                                    if ($hasAchievementIdCol) {
                                        $payload['achievement_id'] = null;
                                    }
                                    UserReward::firstOrCreate($payload);
                                }
                                $gamificationService->distributeReward($user, $reward);
                            }
                        }

                        Log::info('User ' . $user->id . ' leveled up to level ' . $targetLevel);
                    }
                }
            });

        Log::info('LevelUpCheckJob completed.');
    }
}