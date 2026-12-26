<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Services\GamificationService; // Add this line

class LinkClick extends Model
{

    protected $fillable = [
        'link_id',
        'user_id',
        'ip_address',
        'country_id',
        'cpm_rate',
        'bonus_amount',
        'country',
        'city',
        'device_type',
        'os',
        'browser',
        'referrer',
        'is_bot',
        'recent_click_count',
        'withdrawal_id',
        'is_skipped',
    ];

    protected $casts = [
        'is_bot' => 'boolean',
        'is_skipped' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $linkClick) {
            if (empty($linkClick->user_id) && $linkClick->link_id) {
                $linkClick->user_id = $linkClick->relationLoaded('link')
                    ? $linkClick->link?->user_id
                    : Link::where('id', $linkClick->link_id)->value('user_id');
            }
        });

        static::created(function (self $linkClick) {
            // Only legitimate paid human views progress gamification, competitions, and mystery boxes
            if ($linkClick->is_skipped || $linkClick->is_bot || (float) $linkClick->cpm_rate <= 0) {
                return;
            }

            $userId = $linkClick->user_id ?: $linkClick->link?->user_id;
            $user = $linkClick->link?->user ?: ($userId ? User::find($userId) : null);

            if ($user && $userId) {
                try {
                    $gamificationService = app(GamificationService::class);
                    $gamificationService->updateGoalProgress($user, 'clicks', 1);

                    // Centralized DailyActivityService handles DailyChallenges (auto-creating today's row), Season XP, Streak, and Team points
                    $activityService = new \App\Services\DailyActivityService();
                    $activityService->recordActivity($user, 'get_clicks', 1);

                    if ($linkClick->country) {
                        $countriesKey = 'daily_countries_' . $userId . '_' . now()->toDateString();
                        $countries = cache()->get($countriesKey, []);
                        if (!in_array($linkClick->country, $countries, true)) {
                            $countries[] = $linkClick->country;
                            cache()->put($countriesKey, $countries, now()->endOfDay());
                            $activityService->recordActivity($user, 'different_countries', 1, ['country' => $linkClick->country]);
                        }
                    }

                    // Update active competition scores
                    $competitionService = new \App\Services\CompetitionService();
                    $competitionService->updateScore($user, 'clicks', 1);

                    // Silver Mystery Box every 1,000 paid valid clicks (O(1) indexed query on user_id)
                    $userPaidClicks = static::where('user_id', $userId)
                        ->where('is_skipped', false)
                        ->where('is_bot', false)
                        ->where('cpm_rate', '>', 0)
                        ->count();

                    if ($userPaidClicks > 0 && $userPaidClicks % 1000 === 0) {
                        $source = 'click_milestone_' . $userPaidClicks;
                        if (!\App\Models\UserMysteryBox::where('user_id', $userId)->where('source', $source)->exists()) {
                            \App\Models\UserMysteryBox::giveBox($userId, 'silver', $source);
                        }
                    }
                } catch (\Throwable $e) {
                    \Log::error('LinkClick gamification update failed: ' . $e->getMessage());
                }
            }
        });
    }

    /**
     * Get the link that owns the click.
     */
    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class);
    }

    /**
     * Get the withdrawal request that owns the click.
     */
    public function withdrawalRequest(): BelongsTo
    {
        return $this->belongsTo(WithdrawalRequest::class, 'withdrawal_id');
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function countryRelation(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }
}
