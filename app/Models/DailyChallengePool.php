<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyChallengePool extends Model
{
    protected $table = 'daily_challenge_pool';

    protected $fillable = [
        'title',
        'description',
        'type',
        'target_value',
        'difficulty',
        'points_reward',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get random challenges for today, deduplicated by action prefix
     */
    public static function getRandomChallenges(int $count = 3)
    {
        $allActive = static::where('is_active', true)
            ->inRandomOrder()
            ->get();

        if ($allActive->count() <= $count) {
            return $allActive;
        }

        $selected = collect();
        $usedPrefixes = [];

        foreach ($allActive as $challenge) {
            $prefix = preg_replace('/_(easy|medium|hard|expert)$/i', '', (string) $challenge->type);
            if (!in_array($prefix, $usedPrefixes, true)) {
                $selected->push($challenge);
                $usedPrefixes[] = $prefix;

                if ($selected->count() >= $count) {
                    break;
                }
            }
        }

        if ($selected->count() < $count) {
            $selectedIds = $selected->pluck('id')->all();
            foreach ($allActive as $challenge) {
                if (!in_array($challenge->id, $selectedIds, true)) {
                    $selected->push($challenge);
                    if ($selected->count() >= $count) {
                        break;
                    }
                }
            }
        }

        return $selected;
    }

    /**
     * Get type label
     */
    public function getTypeLabelAttribute(): string
    {
        $prefix = preg_replace('/_(easy|medium|hard|expert)$/i', '', (string) $this->type);
        return match ($prefix) {
            'shorten_links' => 'Shorten Links',
            'get_clicks' => 'Get Clicks',
            'different_countries' => 'Different Countries',
            'share_links' => 'Share Links',
            'referral', 'referrals' => 'Refer Users',
            default => ucfirst(str_replace('_', ' ', (string) $this->type)),
        };
    }

    /**
     * Get difficulty color
     */
    public function getDifficultyColorAttribute(): string
    {
        return match ($this->difficulty) {
            'easy' => 'green',
            'medium' => 'yellow',
            'hard' => 'red',
            default => 'gray',
        };
    }
}
