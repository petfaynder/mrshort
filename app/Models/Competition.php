<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Competition extends Model
{
    protected $fillable = [
        'title',
        'description',
        'type',
        'start_date',
        'end_date',
        'prize_structure',
        'badge_reward_id',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'prize_structure' => 'array',
        'is_active' => 'boolean',
    ];

    public function entries(): HasMany
    {
        return $this->hasMany(CompetitionEntry::class);
    }

    public function badgeReward(): BelongsTo
    {
        return $this->belongsTo(GamificationReward::class, 'badge_reward_id');
    }

    /**
     * Get active competitions
     */
    public static function getActive()
    {
        return static::where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->get();
    }

    /**
     * Get current week's competition
     */
    public static function getCurrentWeekly(?string $type = null)
    {
        $query = static::where('is_active', true)
            ->where('start_date', '<=', now())
            ->where('end_date', '>=', now());

        if ($type) {
            $query->where('type', $type);
        }

        return $query->first();
    }

    /**
     * Check if competition is currently running
     */
    public function isRunning(): bool
    {
        $now = Carbon::now();
        return $this->is_active && 
               $now->gte($this->start_date) && 
               $now->lte($this->end_date);
    }

    /**
     * Check if competition has ended
     */
    public function hasEnded(): bool
    {
        return Carbon::now()->gt($this->end_date);
    }

    /**
     * Get leaderboard
     */
    public function getLeaderboard(int $limit = 100)
    {
        return $this->entries()
            ->with('user:id,name,avatar')
            ->orderByDesc('score')
            ->limit($limit)
            ->get();
    }

    /**
     * Calculate and update ranks
     */
    public function calculateRanks(): void
    {
        $entries = $this->entries()
            ->orderByDesc('score')
            ->get();

        $rank = 1;
        foreach ($entries as $entry) {
            $entry->rank = $rank;
            $entry->save();
            $rank++;
        }
    }

    /**
     * Distribute rewards after competition ends (idempotent & atomic)
     */
    public function distributeRewards(): int
    {
        if (!$this->hasEnded()) {
            return 0;
        }

        $this->calculateRanks();
        $rewardsGiven = 0;
        $prizeStructure = is_array($this->prize_structure) ? $this->prize_structure : [];

        if (empty($prizeStructure)) {
            return 0;
        }

        $badgeExists = $this->badge_reward_id
            && GamificationReward::where('id', $this->badge_reward_id)->exists();

        $entryIds = $this->entries()
            ->where('reward_claimed', false)
            ->whereNotNull('rank')
            ->pluck('id');

        foreach ($entryIds as $entryId) {
            $claimed = \Illuminate\Support\Facades\DB::transaction(function () use ($entryId, $prizeStructure, $badgeExists) {
                $entry = CompetitionEntry::where('id', $entryId)
                    ->where('reward_claimed', false)
                    ->lockForUpdate()
                    ->first();

                if (!$entry || !$entry->rank) {
                    return false;
                }

                foreach ($prizeStructure as $prize) {
                    $rankFrom = (int) ($prize['rank'] ?? 0);
                    $rankTo = isset($prize['rank_to']) && $prize['rank_to'] ? (int) $prize['rank_to'] : null;

                    if ($entry->rank == $rankFrom || ($rankTo !== null && $entry->rank >= $rankFrom && $entry->rank <= $rankTo)) {
                        $points = (int) ($prize['points'] ?? 0);
                        if ($points > 0) {
                            User::where('id', $entry->user_id)->increment('gamification_points', $points);
                        }

                        if ($entry->rank == 1 && $badgeExists) {
                            UserInventory::firstOrCreate(
                                [
                                    'user_id' => $entry->user_id,
                                    'reward_id' => $this->badge_reward_id,
                                ],
                                ['is_active' => true]
                            );
                        }

                        $entry->reward_claimed = true;
                        $entry->save();
                        return true;
                    }
                }

                return false;
            });

            if ($claimed) {
                $rewardsGiven++;
            }
        }

        return $rewardsGiven;
    }

    /**
     * Get type label
     */
    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'clicks' => 'Most Clicks',
            'links' => 'Most Links Shortened',
            'referrals' => 'Most Referrals',
            'earnings' => 'Highest Earnings',
            default => ucfirst((string) $this->type),
        };
    }

    /**
     * Get unit label for scores
     */
    public function getUnitLabelAttribute(): string
    {
        return match ($this->type) {
            'clicks' => 'clicks',
            'links' => 'links',
            'referrals' => 'referrals',
            'earnings' => 'USD',
            default => 'points',
        };
    }
}
