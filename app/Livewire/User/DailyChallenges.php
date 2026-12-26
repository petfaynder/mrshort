<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\UserDailyChallenge;
use App\Models\DailyChallengePool;
use Illuminate\Support\Facades\Auth;

class DailyChallenges extends Component
{
    public $todaysChallenges;
    public $challengeDetails = [];
    public $bonusPoints = 150;
    public $showCompletionModal = false;
    public $completedChallenge = null;

    public function mount()
    {
        $this->loadChallenges();

        $bonusSetting = \App\Models\GamificationSetting::where('setting_key', 'daily_challenge_bonus')->first();
        $this->bonusPoints = $bonusSetting ? (int) $bonusSetting->setting_value : 150;
    }

    public function loadChallenges()
    {
        $this->todaysChallenges = UserDailyChallenge::getOrCreateToday(Auth::id());

        $this->challengeDetails = DailyChallengePool::whereIn('id', $this->todaysChallenges->challenge_ids ?? [])
            ->get()
            ->keyBy('id')
            ->toArray();
    }

    public function claimBonus()
    {
        $this->loadChallenges();

        if (!$this->todaysChallenges->isAllCompleted()) {
            $msg = 'Complete all daily challenges first!';
            session()->flash('warning', $msg);
            $this->dispatch('notify', message: $msg, type: 'warning');
            return;
        }

        if ($this->todaysChallenges->bonus_claimed) {
            $msg = 'Daily bonus has already been claimed!';
            session()->flash('warning', $msg);
            $this->dispatch('notify', message: $msg, type: 'warning');
            return;
        }

        $claimed = $this->todaysChallenges->claimBonus();

        if ($claimed) {
            $msg = '3/3 Bonus Claimed! +' . $this->bonusPoints . ' Points earned!';
            session()->flash('success', $msg);
            $this->dispatch('notify', message: $msg, type: 'success');
            $this->loadChallenges();
        } else {
            $msg = 'Unable to claim bonus right now.';
            session()->flash('warning', $msg);
            $this->dispatch('notify', message: $msg, type: 'warning');
        }
    }

    public function closeCompletionModal()
    {
        $this->showCompletionModal = false;
        $this->completedChallenge = null;
    }

    public function render()
    {
        return view('livewire.user.daily-challenges');
    }
}
