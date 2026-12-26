<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\MysteryBox;
use App\Models\User;
use App\Models\UserMysteryBox;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MysteryBoxes extends Component
{
    public $unopenedBoxes = [];
    public $shopBoxes = [];
    public $openingBox = null;
    public $showResultModal = false;
    public $wonReward = null;

    public array $boxPrices = [
        'bronze' => 500,
        'silver' => 1500,
        'gold' => 3500,
        'diamond' => 7500,
    ];

    public function mount()
    {
        $this->loadBoxes();
    }

    public function loadBoxes()
    {
        $this->unopenedBoxes = UserMysteryBox::getUnopenedForUser(Auth::id());

        $tierOrder = ['bronze' => 1, 'silver' => 2, 'gold' => 3, 'diamond' => 4];
        $this->shopBoxes = MysteryBox::where('is_active', true)
            ->get()
            ->sortBy(fn ($b) => $tierOrder[$b->tier] ?? 99)
            ->values();
    }

    public function getBoxPrice(string $tier): int
    {
        return $this->boxPrices[strtolower($tier)] ?? 1500;
    }

    public function buyBox(int $boxId)
    {
        $box = MysteryBox::where('id', $boxId)->where('is_active', true)->first();

        if (!$box) {
            $msg = 'Selected mystery box is unavailable.';
            session()->flash('error', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
            return;
        }

        $price = $this->getBoxPrice((string) $box->tier);
        $userId = Auth::id();

        $purchased = DB::transaction(function () use ($userId, $box, $price) {
            $lockedUser = User::where('id', $userId)->lockForUpdate()->first();
            if (!$lockedUser || $lockedUser->gamification_points < $price) {
                return false;
            }

            $lockedUser->decrement('gamification_points', $price);

            UserMysteryBox::create([
                'user_id' => $lockedUser->id,
                'mystery_box_id' => $box->id,
                'source' => 'shop',
                'is_opened' => false,
            ]);

            return true;
        });

        if (!$purchased) {
            $msg = 'Insufficient points! You need ' . number_format($price) . ' points to purchase a ' . $box->tier_label . ' Box.';
            session()->flash('error', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
            return;
        }

        Auth::user()?->refresh();
        $this->loadBoxes();

        $msg = 'Purchased ' . $box->tier_label . ' Mystery Box for ' . number_format($price) . ' points!';
        session()->flash('success', $msg);
        $this->dispatch('notify', message: $msg, type: 'success');
    }

    public function openBox($boxId)
    {
        $this->confirmOpen($boxId);
    }

    public function confirmOpen($boxId)
    {
        $box = UserMysteryBox::where('id', $boxId)
            ->where('user_id', Auth::id())
            ->where('is_opened', false)
            ->first();

        if (!$box) {
            $msg = 'This mystery box has already been opened or was not found.';
            session()->flash('warning', $msg);
            $this->dispatch('notify', message: $msg, type: 'warning');
            $this->loadBoxes();
            return;
        }

        $result = $box->open();

        if ($result['success']) {
            $this->wonReward = $result['reward'];
            $this->showResultModal = true;
            Auth::user()?->refresh();
            $this->dispatch('notify', message: 'Mystery Box opened!', type: 'success');
        } else {
            $msg = $result['message'] ?? 'Unable to open mystery box.';
            session()->flash('warning', $msg);
            $this->dispatch('notify', message: $msg, type: 'warning');
        }

        $this->openingBox = null;
        $this->loadBoxes();
    }

    public function closeResultModal()
    {
        $this->showResultModal = false;
        $this->wonReward = null;
    }

    public function render()
    {
        return view('livewire.user.mystery-boxes');
    }
}
