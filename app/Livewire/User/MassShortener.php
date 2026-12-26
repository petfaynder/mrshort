<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\Link;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Services\LinkValidationService;

class MassShortener extends Component
{
    protected $layout = 'components.user-dashboard-layout';

    public $urls = '';
    public $shortenedLinks = [];

    protected $rules = [
        'urls' => 'required|string',
    ];

    public function render()
    {
        return view('livewire.user.mass-shortener');
    }

    public function shortenUrls()
    {
        $this->validate();

        $urlsArray = array_filter(array_map('trim', explode("\n", $this->urls)));
        $this->shortenedLinks = [];

        $validator = app(LinkValidationService::class);
        $massLimit = max(1, (int) setting('mass_shrinker_limit', 20));
        $codeLength = max(4, min(12, (int) setting('link_code_length', 6)));

        $urlsArray = array_slice($urlsArray, 0, $massLimit);

        foreach ($urlsArray as $originalUrl) {
            if ($originalUrl && !preg_match('#^https?://#i', $originalUrl)) {
                $originalUrl = 'https://' . $originalUrl;
            }

            if (filter_var($originalUrl, FILTER_VALIDATE_URL)) {
                $errors = $validator->validate($originalUrl);
                if (!empty($errors)) {
                    $this->shortenedLinks[] = [
                        'original' => $originalUrl,
                        'shortened' => $errors[0],
                        'success' => false,
                    ];
                    continue;
                }

                if (setting('url_safety_enabled', false)) {
                    $safetyErrors = $validator->checkUrlSafety($originalUrl);
                    if (!empty($safetyErrors)) {
                        $this->shortenedLinks[] = [
                            'original' => $originalUrl,
                            'shortened' => $safetyErrors[0],
                            'success' => false,
                        ];
                        continue;
                    }
                }

                $attempts = 0;
                do {
                    $code = Str::random($codeLength);
                    $attempts++;
                } while (Link::where('code', $code)->exists() && $attempts < 15);

                // Note: Link::boot() automatically updates gamification progress
                $link = Auth::user()->links()->create([
                    'original_url' => $originalUrl,
                    'code' => $code,
                ]);

                $this->shortenedLinks[] = [
                    'original' => $originalUrl,
                    'shortened' => $link->shortLink(),
                    'success' => true,
                ];
            } else {
                $this->shortenedLinks[] = [
                    'original' => $originalUrl,
                    'shortened' => 'Invalid URL format',
                    'success' => false,
                ];
            }
        }

        session()->flash('message', 'Bulk URL processing completed.');
    }
}
