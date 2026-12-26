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
    public bool $wasTruncated = false;
    public int $truncatedCount = 0;
    public int $massLimit = 20;

    protected $rules = [
        'urls' => 'required|string',
    ];

    public function mount()
    {
        $this->massLimit = max(1, (int) setting('mass_shrinker_limit', 20));
    }

    public function render()
    {
        $this->massLimit = max(1, (int) setting('mass_shrinker_limit', 20));
        return view('livewire.user.mass-shortener');
    }

    public function shortenUrls()
    {
        $this->validate();

        $allUrls = array_values(array_filter(array_map('trim', explode("\n", $this->urls))));
        $this->shortenedLinks = [];
        $this->wasTruncated = false;
        $this->truncatedCount = 0;

        $validator = app(LinkValidationService::class);
        $this->massLimit = max(1, (int) setting('mass_shrinker_limit', 20));
        $codeLength = max(4, min(12, (int) setting('link_code_length', 6)));

        if (count($allUrls) > $this->massLimit) {
            $this->wasTruncated = true;
            $this->truncatedCount = count($allUrls) - $this->massLimit;
        }

        $urlsArray = array_slice($allUrls, 0, $this->massLimit);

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

        $this->dispatch('notify', message: 'Bulk URL processing completed.', type: 'success');
    }
}
