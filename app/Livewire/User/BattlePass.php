<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\GamificationReward;
use App\Models\Season;
use App\Models\SeasonReward;
use App\Models\User;
use App\Models\UserInventory;
use App\Models\UserMysteryBox;
use App\Models\UserSeasonProgress;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BattlePass extends Component
{
    public ?Season $season = null;
    public ?UserSeasonProgress $progress = null;
    public array $rewards = [];
    public bool $showUpgradeModal = false;

    public function mount()
    {
        $this->loadSeason();
    }

    public function loadSeason()
    {
        $this->season = Season::getActive();

        if ($this->season && Auth::check()) {
            $this->season->load('rewards');
            $this->progress = UserSeasonProgress::getOrCreate(Auth::id(), $this->season->id);
            $this->rewards = $this->season->rewards()->orderBy('level')->get()->groupBy('level')->toArray();
        }
    }

    public function claimReward(int $rewardId)
    {
        if (!$this->progress || !$this->season) {
            return;
        }

        $userId = Auth::id();
        $seasonId = $this->season->id;
        $progressId = $this->progress->id;

        $claimedReward = DB::transaction(function () use ($rewardId, $userId, $seasonId, $progressId) {
            $lockedProgress = UserSeasonProgress::where('id', $progressId)->lockForUpdate()->first();
            $lockedUser = User::where('id', $userId)->lockForUpdate()->first();
            $reward = SeasonReward::where('id', $rewardId)->where('season_id', $seasonId)->first();

            if (!$lockedProgress || !$lockedUser || !$reward) {
                return null;
            }

            if ($lockedProgress->current_level < $reward->level) {
                return null;
            }

            if ($reward->is_premium && !$lockedProgress->has_premium) {
                return null;
            }

            if ($lockedProgress->hasClaimedReward($rewardId)) {
                return null;
            }

            if (!$lockedProgress->claimReward($rewardId)) {
                return null;
            }

            $this->giveReward($reward, $lockedUser);

            return $reward;
        });

        if ($claimedReward) {
            Auth::user()?->refresh();
            $msg = 'Claimed: ' . $claimedReward->display_text;
            session()->flash('success', $msg);
            $this->dispatch('reward-claimed', ['reward_id' => $rewardId]);
            $this->dispatch('notify', message: $msg, type: 'success');
        } else {
            $this->dispatch('notify', message: 'Unable to claim this reward.', type: 'warning');
        }

        $this->loadSeason();
    }

    protected function giveReward(SeasonReward $reward, ?User $user = null): void
    {
        $user = $user ?? Auth::user();

        switch ($reward->reward_type) {
            case 'points':
                $user->increment('gamification_points', max(0, (int) $reward->reward_value));
                break;

            case 'streak_freeze':
                $user->increment('streak_freeze_available', max(1, (int) ($reward->reward_value ?: 1)));
                break;

            case 'mystery_box':
                $tier = strtolower(trim((string) $reward->reward_value)) ?: 'bronze';
                UserMysteryBox::giveBox($user->id, $tier, 'battle_pass');
                break;

            case 'badge':
                $gamReward = GamificationReward::firstOrCreate(
                    ['type' => 'badge', 'name' => $reward->reward_name ?: ('Season Badge #' . $reward->id)],
                    [
                        'description' => 'Exclusive Battle Pass badge reward.',
                        'value' => 0,
                        'is_active' => true,
                        'reward_config' => [
                            'code' => $reward->reward_value,
                            'icon' => 'military_tech',
                            'bg_color' => 'bg-amber-100 dark:bg-amber-900/50',
                            'icon_color' => 'text-amber-500',
                        ],
                    ]
                );
                UserInventory::firstOrCreate(
                    ['user_id' => $user->id, 'reward_id' => $gamReward->id],
                    ['is_active' => true]
                );
                break;

            case 'avatar_frame':
                $gamReward = GamificationReward::firstOrCreate(
                    ['type' => 'avatar_item', 'name' => $reward->reward_name ?: ('Season Frame #' . $reward->id)],
                    [
                        'description' => 'Exclusive Battle Pass avatar frame.',
                        'value' => 0,
                        'is_active' => true,
                        'reward_config' => [
                            'frame' => $reward->reward_value,
                            'icon' => 'account_circle',
                            'bg_color' => 'bg-cyan-100 dark:bg-cyan-900/50',
                            'icon_color' => 'text-cyan-500',
                        ],
                    ]
                );
                UserInventory::firstOrCreate(
                    ['user_id' => $user->id, 'reward_id' => $gamReward->id],
                    ['is_active' => false]
                );
                break;

            case 'profile_theme':
                $gamReward = GamificationReward::firstOrCreate(
                    ['type' => 'profile_theme', 'name' => $reward->reward_name ?: ('Season Theme #' . $reward->id)],
                    [
                        'description' => 'Exclusive Battle Pass profile theme.',
                        'value' => 0,
                        'is_active' => true,
                        'reward_config' => [
                            'theme_name' => $reward->reward_value,
                            'icon' => 'palette',
                            'bg_color' => 'bg-purple-100 dark:bg-purple-900/50',
                            'icon_color' => 'text-purple-500',
                        ],
                    ]
                );
                UserInventory::firstOrCreate(
                    ['user_id' => $user->id, 'reward_id' => $gamReward->id],
                    ['is_active' => false]
                );
                break;

            case 'xp_boost':
                $boostPercent = max(10, (int) ($reward->reward_value ?: 25));
                $gamReward = GamificationReward::firstOrCreate(
                    ['type' => 'xp_booster', 'value' => $boostPercent, 'name' => $reward->reward_name ?: "+{$boostPercent}% Season XP Booster (24h)"],
                    [
                        'description' => "Increases earned XP by {$boostPercent}% for 24 hours.",
                        'is_active' => true,
                        'reward_config' => [
                            'duration_hours' => 24,
                            'boost_percentage' => $boostPercent,
                            'icon' => 'local_fire_department',
                            'bg_color' => 'bg-red-100 dark:bg-red-900/50',
                            'icon_color' => 'text-red-500',
                        ],
                    ]
                );
                UserInventory::create([
                    'user_id' => $user->id,
                    'reward_id' => $gamReward->id,
                    'is_active' => false,
                ]);
                break;
        }
    }

    public function upgradeToPremium()
    {
        if (!$this->progress || !$this->season) {
            return;
        }

        $userId = Auth::id();
        $progressId = $this->progress->id;
        $cost = (int) $this->season->premium_price_points;

        $result = DB::transaction(function () use ($userId, $progressId, $cost) {
            $lockedUser = User::where('id', $userId)->lockForUpdate()->first();
            $lockedProgress = UserSeasonProgress::where('id', $progressId)->lockForUpdate()->first();

            if (!$lockedUser || !$lockedProgress) {
                return ['status' => 'error', 'current' => 0];
            }

            if ($lockedProgress->has_premium) {
                return ['status' => 'already_premium', 'current' => $lockedUser->gamification_points];
            }

            if ($lockedUser->gamification_points < $cost) {
                return ['status' => 'insufficient', 'current' => $lockedUser->gamification_points];
            }

            $lockedUser->decrement('gamification_points', $cost);
            $lockedProgress->upgradeToPremium();

            return ['status' => 'upgraded', 'current' => $lockedUser->gamification_points - $cost];
        });

        if ($result['status'] === 'insufficient') {
            $msg = 'Insufficient points! You need ' . number_format($cost) . ' points (you currently have ' . number_format($result['current']) . ' points).';
            session()->flash('error', $msg);
            $this->dispatch('not-enough-points', ['required' => $cost, 'current' => $result['current']]);
            $this->dispatch('notify', message: $msg, type: 'error');
            return;
        }

        if ($result['status'] === 'already_premium') {
            $this->showUpgradeModal = false;
            $this->dispatch('notify', message: 'Premium Battle Pass is already active!', type: 'warning');
            $this->loadSeason();
            return;
        }

        if ($result['status'] === 'upgraded') {
            $freshUser = Auth::user()?->fresh();
            if ($freshUser) {
                try {
                    app(\App\Services\GamificationService::class)->updateGoalProgress($freshUser, 'try_premium', 1);
                } catch (\Throwable $e) {}
            }
            $this->showUpgradeModal = false;
            $msg = 'Premium Battle Pass unlocked!';
            session()->flash('success', $msg);
            $this->dispatch('premium-upgraded');
            $this->dispatch('notify', message: $msg, type: 'success');
            $this->loadSeason();
        }
    }

    public function openUpgradeModal()
    {
        $this->showUpgradeModal = true;
    }

    public function closeUpgradeModal()
    {
        $this->showUpgradeModal = false;
    }

    public function render()
    {
        return view('livewire.user.battle-pass')
            ->layout('components.user-dashboard-layout');
    }
}
