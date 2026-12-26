<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\Link;
use App\Services\DailyActivityService;
use Illuminate\Support\Facades\Auth;

class ShareLink extends Component
{
    public ?Link $link = null;
    public bool $showModal = false;
    public ?string $shareResult = null;
    public string $buttonLabel = 'Share';

    public function mount(?Link $link = null, string $buttonLabel = 'Share')
    {
        if ($link && $link->exists) {
            $this->link = $link;
        } elseif (Auth::check()) {
            $this->link = Auth::user()->links()->latest()->first();
        }
        $this->buttonLabel = $buttonLabel;
    }

    public function openModal()
    {
        if ((!$this->link || !$this->link->exists) && Auth::check()) {
            $this->link = Auth::user()->links()->latest()->first();
        }
        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->shareResult = null;
    }

    public function getTargetShortUrl(): string
    {
        if ($this->link && $this->link->exists) {
            return $this->link->shortLink();
        }

        $user = Auth::user();
        if ($user) {
            $refCode = $user->referral_code ?? $user->id;
            return url('/register?ref=' . urlencode((string) $refCode));
        }

        return url('/');
    }

    public function recordShare(string $platform)
    {
        try {
            $activityService = new DailyActivityService();
            $result = $activityService->recordShare(Auth::user(), $platform, 'link_share');

            if ($result['success']) {
                $this->shareResult = '+' . $result['points_earned'] . ' points earned!';
                $this->dispatch('notify', message: $this->shareResult, type: 'success');
            } else {
                $this->shareResult = $result['message'] ?? 'Share recorded!';
                $this->dispatch('notify', message: $this->shareResult, type: 'warning');
            }
        } catch (\Exception $e) {
            $this->shareResult = 'Share recorded!';
            $this->dispatch('notify', message: $this->shareResult, type: 'info');
        }
    }

    public function getShareUrl(string $platform): string
    {
        $shortUrl = $this->getTargetShortUrl();
        $text = 'Check this out!';

        return match ($platform) {
            'twitter' => 'https://twitter.com/intent/tweet?url=' . urlencode($shortUrl) . '&text=' . urlencode($text),
            'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . urlencode($shortUrl),
            'whatsapp' => 'https://wa.me/?text=' . urlencode($text . ' ' . $shortUrl),
            'telegram' => 'https://t.me/share/url?url=' . urlencode($shortUrl) . '&text=' . urlencode($text),
            'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . urlencode($shortUrl),
            default => $shortUrl,
        };
    }

    public function render()
    {
        return view('livewire.user.share-link');
    }
}
