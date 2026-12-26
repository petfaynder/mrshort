<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\VipLevel;
use App\Models\UserVipHistory;
use Illuminate\Support\Facades\Auth;

class VipProgress extends Component
{
    public ?VipLevel $currentLevel = null;
    public ?VipLevel $nextLevel = null;
    public array $allLevels = [];
    public float $currentEarnings = 0;
    public float $progressPercent = 0;

    public function mount()
    {
        $this->loadVipData();
    }

    public function loadVipData()
    {
        $user = Auth::user();
        $user->loadMissing('vipLevel');
        $this->allLevels = VipLevel::getAllActive()->toArray();

        $history = UserVipHistory::getCurrentMonth($user->id);
        $this->currentEarnings = max((float) $history->earnings, (float) ($user->monthly_earnings ?? 0));

        $earnedLevel = VipLevel::getByEarnings($this->currentEarnings);
        $userVipLevel = $user->vipLevel;

        // Keep higher order between carryover user VIP level and current month earned level
        if ($userVipLevel && (!$earnedLevel || $userVipLevel->order > $earnedLevel->order)) {
            $this->currentLevel = $userVipLevel;
        } else {
            $this->currentLevel = $earnedLevel;
        }

        if ($this->currentLevel) {
            $this->nextLevel = VipLevel::where('is_active', true)
                ->where('order', '>', $this->currentLevel->order)
                ->orderBy('order')
                ->first();

            if ($this->nextLevel) {
                $rangeStart = (float) $this->currentLevel->min_earnings;
                $rangeEnd = (float) $this->nextLevel->min_earnings;
                $progress = max(0, $this->currentEarnings - $rangeStart);
                $range = $rangeEnd - $rangeStart;
                $this->progressPercent = $range > 0 ? max(0, min(100, ($progress / $range) * 100)) : 0;
            } else {
                $this->progressPercent = 100;
            }
        }
    }

    public function render()
    {
        return view('livewire.user.vip-progress')
            ->layout('components.user-dashboard-layout');
    }
}
