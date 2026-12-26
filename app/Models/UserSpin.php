<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSpin extends Model
{
    protected $fillable = [
        'user_id',
        'prize_id',
        'prize_value',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function prize(): BelongsTo
    {
        return $this->belongsTo(DailySpinPrize::class, 'prize_id');
    }

    /**
     * Get cooldown window in hours and allowed spins for user (including VIP extra spins)
     */
    public static function getSpinAllowance(int $userId): array
    {
        $cooldownSetting = \App\Models\GamificationSetting::where('setting_key', 'spin_cooldown_hours')->first();
        $hours = $cooldownSetting ? max(1, (int) $cooldownSetting->setting_value) : 24;

        $user = User::with('vipLevel')->find($userId);
        $allowedSpins = 1 + max(0, (int) ($user?->vipLevel?->spin_extra ?? 0));

        $recentSpins = static::where('user_id', $userId)
            ->where('created_at', '>=', now()->subHours($hours))
            ->orderBy('created_at', 'asc')
            ->get();

        return [
            'hours' => $hours,
            'allowed' => $allowedSpins,
            'recent' => $recentSpins,
            'remaining' => max(0, $allowedSpins - $recentSpins->count()),
        ];
    }

    /**
     * Check if user can spin within the rolling cooldown window
     */
    public static function canUserSpin(int $userId): bool
    {
        $allowance = static::getSpinAllowance($userId);
        return $allowance['remaining'] > 0;
    }

    /**
     * Get remaining spins available right now
     */
    public static function remainingSpins(int $userId): int
    {
        return static::getSpinAllowance($userId)['remaining'];
    }

    /**
     * Get time in seconds until next spin slot opens
     */
    public static function timeUntilNextSpin(int $userId): ?int
    {
        $allowance = static::getSpinAllowance($userId);

        if ($allowance['remaining'] > 0) {
            return 0;
        }

        $recentSpins = $allowance['recent']->values();
        if ($recentSpins->isEmpty()) {
            return 0;
        }

        // Next slot opens when the oldest spin inside the allowed-spins window expires
        $index = max(0, $recentSpins->count() - $allowance['allowed']);
        $oldestBlockingSpin = $recentSpins->get($index) ?? $recentSpins->first();

        $nextSpinTime = $oldestBlockingSpin->created_at->copy()->addHours($allowance['hours']);

        if ($nextSpinTime->isPast()) {
            return 0;
        }

        return (int) now()->diffInSeconds($nextSpinTime);
    }
}
