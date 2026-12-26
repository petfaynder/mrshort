<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailySpinPrize extends Model
{
    protected $fillable = [
        'name',
        'type',
        'value',
        'probability',
        'color',
        'icon',
        'is_jackpot',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'probability' => 'decimal:2',
        'is_jackpot' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function userSpins(): HasMany
    {
        return $this->hasMany(UserSpin::class, 'prize_id');
    }

    /**
     * Get active prizes ordered by sort_order
     */
    public static function getActivePrizes()
    {
        return static::where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Spin the wheel and get a random prize based on positive probabilities
     */
    public static function spin()
    {
        $prizes = static::where('is_active', true)
            ->where('probability', '>', 0)
            ->orderBy('sort_order')
            ->get();

        if ($prizes->isEmpty()) {
            return null;
        }

        $totalProbability = (float) $prizes->sum('probability');
        if ($totalProbability <= 0) {
            return null;
        }

        $maxRoll = max(1, (int) round($totalProbability * 100));
        $random = mt_rand(1, $maxRoll) / 100;

        $cumulative = 0.0;
        foreach ($prizes as $prize) {
            $cumulative += (float) $prize->probability;
            if ($random <= $cumulative) {
                return $prize;
            }
        }

        return $prizes->last();
    }
}
