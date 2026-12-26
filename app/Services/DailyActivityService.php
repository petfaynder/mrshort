<?php

namespace App\Services;

use App\Models\TeamMember;
use App\Models\User;
use App\Models\UserDailyChallenge;
use Illuminate\Support\Facades\Log;

/**
 * DailyActivityService
 *
 * Central gamification integration service for user activities:
 * - shorten_links
 * - get_clicks
 * - different_countries
 * - share_links
 * - referral
 * - daily_login
 */
class DailyActivityService
{
    protected StreakService $streakService;

    public function __construct()
    {
        $this->streakService = new StreakService();
    }

    /**
     * Record a user activity and update streak, daily challenges, Battle Pass XP, and team points.
     */
    public function recordActivity(User $user, string $activityType, int $amount = 1, array $metadata = []): array
    {
        $results = [
            'activity' => $activityType,
            'amount' => $amount,
            'streak_updated' => false,
            'challenge_updated' => false,
            'xp_earned' => 0,
            'points_earned' => 0,
            'team_points_earned' => 0,
            'milestones' => [],
        ];

        try {
            // 1. Update streak
            $streakResult = $this->streakService->updateStreak($user);
            $results['streak_updated'] = $streakResult['changed'];
            $results['milestones'] = array_merge($results['milestones'], $streakResult['milestones'] ?? []);

            // 2. Update Daily Challenge
            $challengeResult = $this->updateDailyChallenge($user, $activityType, $amount, $metadata);
            $results['challenge_updated'] = $challengeResult['updated'];
            $results['points_earned'] += $challengeResult['points_earned'];

            // 3. Calculate XP with active xp_booster multiplier and add to Season Progress (Battle Pass)
            $baseXp = $this->calculateXP($activityType, $amount);
            if ($baseXp > 0) {
                $boostPercent = method_exists($user, 'getActiveBoosterPercent')
                    ? (float) $user->getActiveBoosterPercent('xp_booster')
                    : 0.0;
                $xpEarned = (int) round($baseXp * (1 + ($boostPercent / 100)));
                $results['xp_earned'] = $xpEarned;

                if ($xpEarned > 0) {
                    $this->addSeasonXP($user, $xpEarned);
                }
            }

            // 4. Award Publisher Team contribution points
            $teamPoints = $this->calculateTeamPoints($activityType, $amount);
            if ($teamPoints > 0) {
                $membership = TeamMember::where('user_id', $user->id)->with('team')->first();
                if ($membership && $membership->team && $membership->team->is_active) {
                    $membership->addPoints($teamPoints);
                    $results['team_points_earned'] = $teamPoints;
                }
            }
        } catch (\Exception $e) {
            Log::error('DailyActivityService error: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'activity' => $activityType,
                'amount' => $amount,
            ]);
        }

        return $results;
    }

    /**
     * Update Daily Challenge progress
     */
    protected function updateDailyChallenge(User $user, string $type, int $amount, array $metadata = []): array
    {
        $result = ['updated' => false, 'points_earned' => 0, 'completed' => []];

        $todayChallenge = UserDailyChallenge::getOrCreateToday($user->id);

        if (!$todayChallenge) {
            return $result;
        }

        switch ($type) {
            case 'different_countries':
                $country = $metadata['country'] ?? null;
                if ($country) {
                    $countriesKey = 'daily_countries_' . $user->id . '_' . now()->toDateString();
                    $countries = cache()->get($countriesKey, []);

                    if (!in_array($country, $countries, true)) {
                        $countries[] = $country;
                        cache()->put($countriesKey, $countries, now()->endOfDay());
                        $beforePoints = $user->gamification_points;
                        $todayChallenge->updateProgress('different_countries', 1);
                        $user->refresh();
                        $result['points_earned'] = max(0, $user->gamification_points - $beforePoints);
                        $result['updated'] = true;
                    }
                }
                break;

            default:
                $beforePoints = $user->gamification_points;
                $todayChallenge->updateProgress($type, $amount);
                $user->refresh();
                $result['points_earned'] = max(0, $user->gamification_points - $beforePoints);
                $result['updated'] = true;
                break;
        }

        return $result;
    }

    /**
     * Calculate base XP for an activity
     */
    protected function calculateXP(string $activityType, int $amount): int
    {
        $xpRates = [
            'shorten_links' => 5,
            'get_clicks' => 1,
            'daily_login' => 25,
            'referral' => 100,
            'share_links' => 10,
        ];

        $rate = $xpRates[$activityType] ?? 0;
        return $rate * max(0, $amount);
    }

    /**
     * Calculate team contribution points for an activity
     */
    protected function calculateTeamPoints(string $activityType, int $amount): int
    {
        $teamRates = [
            'shorten_links' => 5,
            'get_clicks' => 1,
            'daily_login' => 10,
            'share_links' => 5,
            'referral' => 20,
        ];

        $rate = $teamRates[$activityType] ?? 0;
        return $rate * max(0, $amount);
    }

    /**
     * Add Season (Battle Pass) XP
     */
    protected function addSeasonXP(User $user, int $xp): void
    {
        $season = \App\Models\Season::getActive();
        if ($season) {
            $progress = \App\Models\UserSeasonProgress::getOrCreate($user->id, $season->id);
            $progress->addXp($xp);
        }
    }

    /**
     * Record a social share action
     */
    public function recordShare(User $user, string $platform, string $shareType): array
    {
        if ($shareType === 'link_share') {
            $limitKey = 'share_limit_' . $user->id . '_link_share_' . $platform . '_' . now()->toDateString();
            $limitExpiry = now()->endOfDay();
            $limit = 1;
        } else {
            $limitKey = 'share_limit_' . $user->id . '_' . $shareType . '_' . now()->format('Y-W');
            $limitExpiry = now()->endOfWeek();
            $limits = [
                'weekly_stats' => 1,
                'milestone' => 1,
                'competition' => 1,
            ];
            $limit = $limits[$shareType] ?? 1;
        }

        $currentShares = (int) cache()->get($limitKey, 0);

        if ($currentShares >= $limit) {
            return [
                'success' => false,
                'message' => $shareType === 'link_share'
                    ? 'You have already earned points for sharing on this platform today.'
                    : 'Share reward limit reached for this period.',
            ];
        }

        \App\Models\UserShare::create([
            'user_id' => $user->id,
            'share_type' => $shareType,
            'platform' => $platform,
        ]);

        cache()->put($limitKey, $currentShares + 1, $limitExpiry);

        // Update daily challenge, streak, Battle Pass XP & team points
        $this->recordActivity($user, 'share_links', 1, ['platform' => $platform]);

        // Update gamification goals for shares
        (new GamificationService())->updateGoalProgress($user, 'shares', 1);

        // Award share points
        $points = [
            'link_share' => 25,
            'weekly_stats' => 50,
            'milestone' => 100,
            'competition' => 75,
        ];

        $pointReward = $points[$shareType] ?? 25;
        $user->increment('gamification_points', $pointReward);
        $user->refresh();

        return [
            'success' => true,
            'points_earned' => $pointReward,
        ];
    }
}
