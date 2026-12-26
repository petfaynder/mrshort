<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserMysteryBox extends Model
{
    protected $fillable = [
        'user_id',
        'mystery_box_id',
        'source',
        'is_opened',
        'won_contents',
        'opened_at',
    ];

    protected $casts = [
        'is_opened' => 'boolean',
        'won_contents' => 'array',
        'opened_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mysteryBox(): BelongsTo
    {
        return $this->belongsTo(MysteryBox::class);
    }

    /**
     * Open the box and apply rewards atomically
     */
    public function open(): array
    {
        return \Illuminate\Support\Facades\DB::transaction(function () {
            $lockedBox = static::where('id', $this->id)
                ->where('is_opened', false)
                ->lockForUpdate()
                ->first();

            if (!$lockedBox) {
                return ['success' => false, 'message' => 'This mystery box has already been opened.'];
            }

            $mysteryBox = $lockedBox->mysteryBox;
            if (!$mysteryBox) {
                return ['success' => false, 'message' => 'Mystery box configuration not found.'];
            }

            $user = User::where('id', $lockedBox->user_id)->lockForUpdate()->first();
            if (!$user) {
                return ['success' => false, 'message' => 'User not found.'];
            }

            $reward = $mysteryBox->openBox();

            switch ($reward['type'] ?? 'points') {
                case 'points':
                    $user->increment('gamification_points', max(0, (int) ($reward['value'] ?? 0)));
                    break;

                case 'reward_id':
                    if (GamificationReward::where('id', $reward['value'] ?? 0)->exists()) {
                        UserInventory::create([
                            'user_id' => $user->id,
                            'reward_id' => $reward['value'],
                            'is_active' => true,
                        ]);
                    } else {
                        $user->increment('gamification_points', 100);
                    }
                    break;

                case 'streak_freeze':
                    $user->increment('streak_freeze_available', max(1, (int) ($reward['value'] ?? 1)));
                    break;
            }

            $lockedBox->update([
                'is_opened' => true,
                'won_contents' => $reward,
                'opened_at' => now(),
            ]);

            $this->refresh();

            return [
                'success' => true,
                'reward' => $reward,
            ];
        });
    }

    /**
     * Give a mystery box to user
     */
    public static function giveBox(int $userId, string $tier, string $source): ?self
    {
        $box = MysteryBox::getByTier($tier);
        
        if (!$box) {
            return null;
        }

        return static::create([
            'user_id' => $userId,
            'mystery_box_id' => $box->id,
            'source' => $source,
        ]);
    }

    /**
     * Get unopened boxes for user
     */
    public static function getUnopenedForUser(int $userId)
    {
        return static::where('user_id', $userId)
            ->where('is_opened', false)
            ->with('mysteryBox')
            ->get();
    }
}
