<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\LinkClick;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\GamificationService;
use App\Services\DailyActivityService;

class Link extends Model
{
    protected $fillable = [
        'user_id',
        'domain_id',
        'original_url',
        'code',
        'password',
        'title',
        'expires_at',
        'is_hidden',
        'is_blocked',
        'campaign_template_id',
        'use_wordpress',
        'detected_category',
        'category_detected_at',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'category_detected_at' => 'datetime',
        'expires_at' => 'datetime',
        'is_hidden' => 'boolean',
        'is_blocked' => 'boolean',
        'use_wordpress' => 'boolean',
    ];

    public static function reservedCodes(): array
    {
        return [
            'admin', 'api', 'auth', 'livewire', 'storage', 'sanctum', 'filament',
            'user', 'dashboard', 'profile', 'page', 'blog', 'feedback', 'contact',
            'login', 'register', 'logout', 'forgot-password', 'reset-password',
            'verify-email', 'confirm-password', 'password', 'email', 'verify', 'confirm',
            'link', 'links', 'go', 'guest', 'dmca', 'payment', 'tutorial', 'stats',
            'quick', 'ads', 'alternatives', 'monetize', 'cpm-calculator', 'payout-rates',
            'faq', 'payment-proof', 'advertising-rates', 'sitemaps',
            'privacy-policy', 'terms-of-service', 'cookie-policy', 'api-documentation',
            'sitemap.xml', 'image-sitemap.xml', 'robots.txt', 'llms.txt', 'llms-full.txt', 'indexnow-key.txt', 'up',
            'en', 'tr', 'es', 'pt', 'de', 'fr', 'ar', 'hi',
        ];
    }

    public static function isReservedCode(string $code): bool
    {
        $normalized = strtolower(trim($code));
        if (in_array($normalized, self::reservedCodes(), true)) {
            return true;
        }

        try {
            $custom = (string) setting('reserved_aliases', '');
            if ($custom !== '') {
                $extra = array_filter(array_map(fn ($s) => strtolower(trim($s)), preg_split('/[\s,]+/', $custom) ?: []));
                if (in_array($normalized, $extra, true)) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            // Safe before migrations
        }

        return false;
    }

    public static function generateUniqueCode(?int $length = null): string
    {
        $codeLength = max(4, min(12, (int) ($length ?? setting('link_code_length', 6))));
        $attempts = 0;

        do {
            if ($attempts >= 20) {
                $codeLength = min(16, $codeLength + 1);
                $attempts = 0;
            }
            $candidate = \Illuminate\Support\Str::random($codeLength);
            $attempts++;
        } while (self::isReservedCode($candidate) || static::where('code', $candidate)->exists());

        return $candidate;
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $link) {
            if (empty($link->code)) {
                $link->code = self::generateUniqueCode();
            }
        });

        static::saved(function (self $link) {
            \Illuminate\Support\Facades\Cache::forget("link:code:{$link->code}");
            if ($link->wasChanged('code') && $link->getOriginal('code')) {
                \Illuminate\Support\Facades\Cache::forget('link:code:' . $link->getOriginal('code'));
            }
        });

        static::deleted(function (self $link) {
            \Illuminate\Support\Facades\Cache::forget("link:code:{$link->code}");
        });

        static::created(function ($link) {
            if ($link->user_id && $link->user) {
                try {
                    $gamificationService = app(GamificationService::class);
                    $gamificationService->updateGoalProgress($link->user, 'shorten_links', 1);

                    $activityService = new DailyActivityService();
                    $activityService->recordActivity($link->user, 'shorten_links', 1);

                    $competitionService = new \App\Services\CompetitionService();
                    $competitionService->updateScore($link->user, 'links', 1);

                    $linkCount = Link::where('user_id', $link->user_id)->count();
                    if ($linkCount > 0 && $linkCount % 50 === 0) {
                        $source = 'link_milestone_' . $linkCount;
                        if (!UserMysteryBox::where('user_id', $link->user_id)->where('source', $source)->exists()) {
                            UserMysteryBox::giveBox($link->user_id, 'bronze', $source);
                        }
                    }
                } catch (\Throwable $e) {
                    \Log::error('Link gamification update failed: ' . $e->getMessage());
                }
            }
        });
    }

    /**
     * Get the clicks for the link.
     */
    public function clicks(): HasMany
    {
        return $this->hasMany(LinkClick::class);
    }

    /**
     * Get the user that owns the link.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the campaign template associated with the link.
     */
    public function campaignTemplate(): BelongsTo
    {
        return $this->belongsTo(CampaignTemplate::class);
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    public function shortLink(): string
    {
        $domain = ($this->domain_id ? $this->domain : null) ?: activeDomain();

        if ($domain) {
            $url = $domain->getShortUrl($this->code);
            if (setting('enable_https_short_links', true)) {
                $url = preg_replace('/^http:\/\//i', 'https://', $url);
            }
            return $url;
        }

        $baseUrl = url('/');

        if (setting('enable_https_short_links', true)) {
            $baseUrl = str_replace('http://', 'https://', $baseUrl);
        }

        return rtrim($baseUrl, '/') . '/' . $this->code;
    }
}
