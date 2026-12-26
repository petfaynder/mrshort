<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MysteryBox extends Model
{
    protected $fillable = [
        'name',
        'tier',
        'description',
        'icon',
        'color',
        'contents',
        'is_active',
    ];

    protected $casts = [
        'contents' => 'array',
        'is_active' => 'boolean',
    ];

    public function userBoxes(): HasMany
    {
        return $this->hasMany(UserMysteryBox::class);
    }

    /**
     * Get tier color
     */
    public function getTierColorAttribute(): string
    {
        return match ($this->tier) {
            'bronze' => '#cd7f32',
            'silver' => '#c0c0c0',
            'gold' => '#ffd700',
            'diamond' => '#b9f2ff',
            default => $this->color,
        };
    }

    /**
     * Get tier label
     */
    public function getTierLabelAttribute(): string
    {
        return match ($this->tier) {
            'bronze' => 'Bronze',
            'silver' => 'Silver',
            'gold' => 'Gold',
            'diamond' => 'Diamond',
            default => ucfirst((string) $this->tier),
        };
    }

    /**
     * Open box and get random reward
     */
    public function openBox(): array
    {
        $contents = is_array($this->contents) ? array_values($this->contents) : [];
        if (empty($contents)) {
            return ['type' => 'points', 'value' => 100];
        }

        $totalProbability = (int) array_sum(array_map(fn ($item) => max(0, (int) ($item['probability'] ?? 0)), $contents));
        if ($totalProbability <= 0) {
            $fallback = $contents[0];
            if (($fallback['type'] ?? '') === 'points' && isset($fallback['min'], $fallback['max'])) {
                $fallback['value'] = mt_rand((int) $fallback['min'], max((int) $fallback['min'], (int) $fallback['max']));
            }
            return $fallback;
        }

        $random = mt_rand(1, $totalProbability);

        $cumulative = 0;
        foreach ($contents as $content) {
            $prob = max(0, (int) ($content['probability'] ?? 0));
            if ($prob <= 0) {
                continue;
            }
            $cumulative += $prob;
            if ($random <= $cumulative) {
                $reward = $content;

                if (($content['type'] ?? '') === 'points' && isset($content['min'], $content['max'])) {
                    $reward['value'] = mt_rand((int) $content['min'], max((int) $content['min'], (int) $content['max']));
                }

                return $reward;
            }
        }

        return $contents[0] ?? ['type' => 'points', 'value' => 100];
    }

    /**
     * Get box by tier
     */
    public static function getByTier(string $tier): ?self
    {
        return static::where('tier', $tier)
            ->where('is_active', true)
            ->first();
    }
}
