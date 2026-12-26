<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeasonReward extends Model
{
    use HasFactory;

    protected $fillable = [
        'season_id',
        'level',
        'is_premium',
        'reward_type',
        'reward_value',
        'reward_name',
        'reward_icon',
    ];

    protected $casts = [
        'level' => 'integer',
        'is_premium' => 'boolean',
    ];

    public function season(): BelongsTo
    {
        return $this->belongsTo(Season::class);
    }

    /**
     * Get reward type label
     */
    public function getTypeLabelAttribute(): string
    {
        return match($this->reward_type) {
            'points' => 'Points',
            'mystery_box' => 'Mystery Box',
            'badge' => 'Badge',
            'avatar_frame' => 'Avatar Frame',
            'profile_theme' => 'Profile Theme',
            'xp_boost' => 'XP Boost',
            'streak_freeze' => 'Streak Freeze',
            default => ucfirst(str_replace('_', ' ', (string) $this->reward_type)),
        };
    }

    /**
     * Get reward display text
     */
    public function getDisplayTextAttribute(): string
    {
        return match($this->reward_type) {
            'points' => number_format((int) $this->reward_value) . ' Points',
            'mystery_box' => $this->reward_name ?: (ucfirst((string) $this->reward_value) . ' Mystery Box'),
            'badge' => '"' . $this->reward_name . '" Badge',
            'avatar_frame' => str_contains(mb_strtolower((string) $this->reward_name), 'frame')
                ? (string) $this->reward_name
                : $this->reward_name . ' Frame',
            'profile_theme' => str_contains(mb_strtolower((string) $this->reward_name), 'theme')
                ? (string) $this->reward_name
                : $this->reward_name . ' Theme',
            'xp_boost' => '+' . $this->reward_value . '% XP Boost',
            'streak_freeze' => $this->reward_value . 'x Streak Freeze',
            default => (string) $this->reward_name,
        };
    }
}
