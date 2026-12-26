<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\DailySpinPrize;
use App\Models\GamificationReward;
use App\Models\GamificationSetting;
use App\Models\User;
use App\Models\UserInventory;
use App\Models\UserSpin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DailySpin extends Component
{
    public $prizes = [];
    public $canSpin = false;
    public $remainingSpins = 0;
    public $allowedSpins = 1;
    public $timeUntilNextSpin = 0;
    public $isSpinning = false;
    public $wonPrize = null;
    public $showResultModal = false;
    public $spinEnabled = true;
    public $spinHistory = [];

    public function mount()
    {
        $this->loadData();
    }

    public function loadData()
    {
        $enabledSetting = GamificationSetting::where('setting_key', 'daily_spin_enabled')->first();
        $this->spinEnabled = $enabledSetting ? (bool) $enabledSetting->setting_value : true;

        if (!$this->spinEnabled) {
            return;
        }

        $this->prizes = DailySpinPrize::getActivePrizes()->toArray();

        $allowance = UserSpin::getSpinAllowance(Auth::id());
        $this->allowedSpins = $allowance['allowed'];
        $this->remainingSpins = $allowance['remaining'];
        $this->canSpin = $this->remainingSpins > 0 && count($this->prizes) > 0;
        $this->timeUntilNextSpin = UserSpin::timeUntilNextSpin(Auth::id());

        $this->spinHistory = UserSpin::where('user_id', Auth::id())
            ->with('prize')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();
    }

    public function spin()
    {
        if (!$this->spinEnabled) {
            $msg = 'The lucky wheel is currently disabled.';
            session()->flash('warning', $msg);
            $this->dispatch('notify', message: $msg, type: 'warning');
            return;
        }

        if (empty($this->prizes)) {
            $msg = 'No active prizes are currently available on the wheel.';
            session()->flash('warning', $msg);
            $this->dispatch('notify', message: $msg, type: 'warning');
            return;
        }

        if (!UserSpin::canUserSpin(Auth::id())) {
            $msg = "You can't spin the wheel yet! Please wait for the cooldown to expire.";
            session()->flash('warning', $msg);
            $this->dispatch('notify', message: $msg, type: 'warning');
            $this->loadData();
            return;
        }

        $this->isSpinning = true;

        $prize = DailySpinPrize::spin();

        if (!$prize) {
            $msg = 'Unable to select a prize right now. Please try again later.';
            session()->flash('error', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
            $this->isSpinning = false;
            return;
        }

        $spun = DB::transaction(function () use ($prize) {
            $lockedUser = User::where('id', Auth::id())->lockForUpdate()->first();
            if (!$lockedUser || !UserSpin::canUserSpin($lockedUser->id)) {
                return false;
            }

            UserSpin::create([
                'user_id' => $lockedUser->id,
                'prize_id' => $prize->id,
                'prize_value' => $prize->value,
            ]);

            $this->applyPrize($prize, $lockedUser);
            return true;
        });

        if (!$spun) {
            $this->isSpinning = false;
            $msg = "You have used all available spins. Please wait for the cooldown.";
            session()->flash('warning', $msg);
            $this->dispatch('notify', message: $msg, type: 'warning');
            $this->loadData();
            return;
        }

        $this->wonPrize = $prize->toArray();

        $index = array_search($prize->id, array_column($this->prizes, 'id'));
        $this->dispatch('spin-wheel', prizeIndex: $index !== false ? (int) $index : 0);
    }

    public function finishSpin()
    {
        $this->isSpinning = false;
        $this->showResultModal = true;
        $this->loadData();
        if ($this->wonPrize) {
            $this->dispatch('notify', message: 'You won: ' . ($this->wonPrize['name'] ?? 'Reward') . '!', type: 'success');
        }
    }

    public function closeResultModal()
    {
        $this->showResultModal = false;
        $this->wonPrize = null;
    }

    protected function applyPrize(DailySpinPrize $prize, ?User $user = null): void
    {
        $user = $user ?? Auth::user();

        switch ($prize->type) {
            case 'points':
                $user->increment('gamification_points', max(0, (int) $prize->value));
                break;

            case 'streak_freeze':
                $user->increment('streak_freeze_available', max(1, (int) ($prize->value ?: 1)));
                break;

            case 'reward_id':
                $reward = GamificationReward::find((int) $prize->value);
                if ($reward) {
                    UserInventory::create([
                        'user_id' => $user->id,
                        'reward_id' => $reward->id,
                        'is_active' => false,
                    ]);
                } else {
                    $user->increment('gamification_points', 50);
                }
                break;

            case 'xp_multiplier':
                $rawVal = (int) ($prize->value ?: 50);
                $boostPercent = ($rawVal > 1 && $rawVal <= 5) ? (($rawVal - 1) * 100) : max(10, $rawVal);

                $reward = GamificationReward::firstOrCreate(
                    ['type' => 'xp_booster', 'value' => $boostPercent, 'name' => "+{$boostPercent}% XP Booster (24h)"],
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
                    'reward_id' => $reward->id,
                    'is_active' => true,
                    'expires_at' => now()->addHours(24),
                ]);
                break;
        }
    }

    public function render()
    {
        return view('livewire.user.daily-spin');
    }
}
