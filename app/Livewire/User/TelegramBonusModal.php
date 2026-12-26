<?php

namespace App\Livewire\User;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class TelegramBonusModal extends Component
{
    public bool $showModal = false;
    public bool $agreedToTerms = false;
    public ?string $errorMessage = null;

    protected $listeners = ['showTelegramBonusModal' => 'openModal'];

    public function mount()
    {
        $user = Auth::user();

        if ($user && $user->needsTelegramBonusDecision()) {
            $this->showModal = true;
        }
    }

    public function openModal()
    {
        $this->errorMessage = null;
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->errorMessage = null;
    }

    public function enableTelegramBonus()
    {
        $this->errorMessage = null;

        if (!$this->agreedToTerms) {
            $this->errorMessage = 'Please agree to the terms to enable Telegram Traffic Bonus.';
            $this->dispatch('notify', message: $this->errorMessage, type: 'error');
            return;
        }

        $user = Auth::user();

        if ($user && $user->canEnableTelegramBonus()) {
            $user->enableTelegramBonus();
            $this->showModal = false;
            $message = 'Telegram Traffic Bonus enabled! You will earn +10% CPM for verified Telegram traffic.';
            session()->flash('success', $message);
            $this->dispatch('notify', message: $message, type: 'success');
            $this->dispatch('telegram-bonus-enabled');
        } else {
            $cooldownEnds = $user?->getTelegramCooldownEndsAt();
            $this->errorMessage = $cooldownEnds
                ? 'You are in a cooldown period. You can enable again on ' . $cooldownEnds->format('M d, Y') . '.'
                : 'Unable to enable Telegram bonus at this time.';
            $this->dispatch('notify', message: $this->errorMessage, type: 'error');
        }
    }

    public function skipTelegramBonus()
    {
        $user = Auth::user();
        if ($user) {
            $user->skipTelegramBonusDecision();
        }
        $this->errorMessage = null;
        $this->showModal = false;

        $message = 'You can enable Telegram Traffic Bonus anytime from Settings.';
        session()->flash('info', $message);
        $this->dispatch('notify', message: $message, type: 'info');
    }

    public function render()
    {
        return view('livewire.user.telegram-bonus-modal');
    }
}
