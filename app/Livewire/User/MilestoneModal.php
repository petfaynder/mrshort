<?php

namespace App\Livewire\User;

use Livewire\Component;
use Livewire\Attributes\On;

class MilestoneModal extends Component
{
    public $show = false;
    public $milestoneName = '';
    public $milestoneDescription = '';
    public $milestoneIcon = '🏆';
    public $pointsEarned = 0;
    public $badgeEarned = null;

    #[On('milestone-achieved')]
    public function showMilestone($data)
    {
        $this->milestoneName = $data['name'] ?? 'Congratulations!';
        $this->milestoneDescription = $data['description'] ?? 'You have unlocked a new achievement!';
        $this->milestoneIcon = $data['icon'] ?? '🏆';
        $this->pointsEarned = $data['points'] ?? 0;
        $this->badgeEarned = $data['badge'] ?? null;
        $this->show = true;

        $this->dispatch('trigger-confetti');
    }

    public function close()
    {
        $this->show = false;
        $this->reset(['milestoneName', 'milestoneDescription', 'milestoneIcon', 'pointsEarned', 'badgeEarned']);
    }

    public function shareOnTwitter()
    {
        $brand = setting('site_name', config('app.name', 'MRShort')) ?: 'MRShort';
        $text = "🎉 I just unlocked the {$this->milestoneName} achievement on {$brand}!";
        $url = urlencode(config('app.url'));
        $this->dispatch('open-share-window', url: "https://twitter.com/intent/tweet?text=" . urlencode($text) . "&url={$url}");
    }

    public function shareOnFacebook()
    {
        $url = urlencode(config('app.url'));
        $this->dispatch('open-share-window', url: "https://www.facebook.com/sharer/sharer.php?u={$url}");
    }

    public function render()
    {
        return view('livewire.user.milestone-modal');
    }
}
