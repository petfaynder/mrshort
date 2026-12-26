<?php

namespace App\Services;

use App\Models\User;
use App\Models\GamificationGoal;
use App\Models\UserAchievement;
use App\Models\GamificationReward;
use App\Models\UserInventory;
use App\Models\UserReward;
use App\Models\UserLevel;
use App\Models\LevelConfiguration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GamificationService
{
    protected static array $schemaCache = [];

    protected function hasColumn(string $table, string $column): bool
    {
        $key = "{$table}.{$column}";
        if (!array_key_exists($key, self::$schemaCache)) {
            self::$schemaCache[$key] = Schema::hasTable($table) && Schema::hasColumn($table, $column);
        }
        return self::$schemaCache[$key];
    }

    protected function hasTable(string $table): bool
    {
        $key = "table.{$table}";
        if (!array_key_exists($key, self::$schemaCache)) {
            self::$schemaCache[$key] = Schema::hasTable($table);
        }
        return self::$schemaCache[$key];
    }

    public function updateGoalProgress(User $user, string $goalType, int $progressIncrement = 1)
    {
        if ($progressIncrement <= 0) {
            return;
        }

        // Support canonical goal types and common activity aliases
        $matchingTypes = match ($goalType) {
            'get_clicks' => ['get_clicks', 'clicks'],
            'share_links' => ['share_links', 'shares'],
            'referral' => ['referral', 'referrals'],
            'earnings' => ['earnings', 'earn_money'],
            default => [$goalType],
        };

        $goals = GamificationGoal::whereIn('type', $matchingTypes)
            ->where(function ($query) use ($user) {
                if ($this->hasColumn('gamification_goals', 'user_id')) {
                    $query->whereNull('user_id')
                        ->orWhere('user_id', $user->id);
                }
            })
            ->where('is_active', true)
            ->get();

        foreach ($goals as $goal) {
            DB::transaction(function () use ($user, $goal, $progressIncrement) {
                $userAchievement = UserAchievement::where('user_id', $user->id)
                    ->where('goal_id', $goal->id)
                    ->lockForUpdate()
                    ->first();

                if (!$userAchievement) {
                    $userAchievement = UserAchievement::create([
                        'user_id' => $user->id,
                        'goal_id' => $goal->id,
                        'current_value' => 0,
                    ]);
                }

                $wasCompleted = !is_null($userAchievement->completed_at);
                $userAchievement->increment('current_value', $progressIncrement);
                $userAchievement->refresh();

                if (!$wasCompleted && $userAchievement->current_value >= $goal->target_value && is_null($userAchievement->completed_at)) {
                    $userAchievement->update(['completed_at' => now()]);
                    $this->awardRewardsForGoal($user, $goal, $userAchievement);
                }
            });
        }

        $user->refresh();

        // Update XP and check level up once per activity
        $this->updateExperiencePoints($user, $progressIncrement);
    }

    protected function awardRewardsForGoal(User $user, GamificationGoal $goal, UserAchievement $userAchievement): void
    {
        // Credit direct goal points
        if ((int) ($goal->points ?? 0) > 0) {
            $user->increment('gamification_points', (int) $goal->points);
        }

        // Credit direct goal coins (to virtual_currency if column exists, otherwise gamification_points)
        if ((int) ($goal->coins ?? 0) > 0) {
            if ($this->hasColumn('users', 'virtual_currency')) {
                $user->increment('virtual_currency', (int) $goal->coins);
            } else {
                $user->increment('gamification_points', (int) $goal->coins);
            }
        }

        // Gather rewards from $goal->reward_id AND GamificationReward foreign keys
        $rewards = collect();

        if (!empty($goal->reward_id)) {
            $directReward = GamificationReward::where('id', $goal->reward_id)
                ->where('is_active', true)
                ->first();
            if ($directReward) {
                $rewards->push($directReward);
            }
        }

        $hasGamificationGoalId = $this->hasColumn('gamification_rewards', 'gamification_goal_id');
        $hasGoalId = $this->hasColumn('gamification_rewards', 'goal_id');

        if ($hasGamificationGoalId || $hasGoalId) {
            $linkedRewards = GamificationReward::where('is_active', true)
                ->where(function ($query) use ($goal, $hasGamificationGoalId, $hasGoalId) {
                    if ($hasGamificationGoalId && $hasGoalId) {
                        $query->where('gamification_goal_id', $goal->id)
                            ->orWhere('goal_id', $goal->id);
                    } elseif ($hasGamificationGoalId) {
                        $query->where('gamification_goal_id', $goal->id);
                    } else {
                        $query->where('goal_id', $goal->id);
                    }
                })
                ->get();

            foreach ($linkedRewards as $linkedReward) {
                $rewards->push($linkedReward);
            }
        }

        foreach ($rewards->unique('id') as $reward) {
            if ($this->hasTable('user_rewards')) {
                $rewardLog = [
                    'user_id' => $user->id,
                    'reward_id' => $reward->id,
                ];
                if ($this->hasColumn('user_rewards', 'achievement_id')) {
                    $rewardLog['achievement_id'] = $userAchievement->id;
                }
                UserReward::firstOrCreate($rewardLog);
            }

            $this->distributeReward($user, $reward);
        }
    }

    public function distributeReward(User $user, GamificationReward $reward): void
    {
        switch ($reward->type) {
            case 'points':
                if ((int) $reward->value > 0) {
                    $user->increment('gamification_points', (int) $reward->value);
                }
                break;

            case 'virtual_currency':
                if ((int) $reward->value > 0) {
                    if ($this->hasColumn('users', 'virtual_currency')) {
                        $user->increment('virtual_currency', (int) $reward->value);
                    } else {
                        $user->increment('gamification_points', (int) $reward->value);
                    }
                }
                break;

            case 'badge':
            case 'avatar_item':
            case 'avatar_frame':
            case 'special_content':
            case 'profile_theme':
                $existing = UserInventory::where('user_id', $user->id)
                    ->where('reward_id', $reward->id)
                    ->whereNull('expires_at')
                    ->first();

                if ($existing) {
                    if ($this->hasColumn('user_inventory', 'quantity')) {
                        $existing->increment('quantity');
                    }
                } else {
                    $payload = [
                        'user_id' => $user->id,
                        'reward_id' => $reward->id,
                        'is_active' => $reward->type === 'badge',
                        'expires_at' => null,
                    ];
                    if ($this->hasColumn('user_inventory', 'quantity')) {
                        $payload['quantity'] = 1;
                    }
                    UserInventory::create($payload);
                }
                break;

            case 'xp_booster':
            case 'cpm_booster':
            case 'ad_priority':
            case 'discount_coupon':
            case 'premium_access':
                $payload = [
                    'user_id' => $user->id,
                    'reward_id' => $reward->id,
                    'is_active' => false,
                    'expires_at' => null,
                ];
                if ($this->hasColumn('user_inventory', 'quantity')) {
                    $payload['quantity'] = 1;
                }
                UserInventory::create($payload);
                break;
        }
    }

    public function updateExperiencePoints(User $user, int $points): void
    {
        if ($points <= 0) {
            return;
        }

        $boostPercent = method_exists($user, 'getActiveBoosterPercent')
            ? (float) $user->getActiveBoosterPercent('xp_booster')
            : 0.0;

        $effectivePoints = (int) max(1, round($points * (1 + ($boostPercent / 100))));

        $userLevel = UserLevel::firstOrCreate(
            ['user_id' => $user->id],
            ['level' => 1, 'experience_points' => 0]
        );

        $userLevel->increment('experience_points', $effectivePoints);
        $userLevel->refresh();

        $this->checkLevelUp($user, $userLevel);
    }

    public function checkLevelUp(User $user, ?UserLevel $userLevel = null): void
    {
        $userLevel = $userLevel ?? UserLevel::firstOrCreate(
            ['user_id' => $user->id],
            ['level' => 1, 'experience_points' => 0]
        );

        while (true) {
            $nextLevelConfig = LevelConfiguration::where('level', $userLevel->level + 1)->first();

            if (!$nextLevelConfig || $userLevel->experience_points < $nextLevelConfig->required_experience) {
                break;
            }

            $userLevel->increment('level');
            $userLevel->refresh();

            $levelRewards = GamificationReward::where('level_id', $nextLevelConfig->id)
                ->where('is_active', true)
                ->get();

            foreach ($levelRewards as $reward) {
                if ($this->hasTable('user_rewards')) {
                    $rewardLog = [
                        'user_id' => $user->id,
                        'reward_id' => $reward->id,
                    ];
                    if ($this->hasColumn('user_rewards', 'achievement_id')) {
                        $rewardLog['achievement_id'] = null;
                    }
                    UserReward::firstOrCreate($rewardLog);
                }

                $this->distributeReward($user, $reward);
            }
        }
    }
}