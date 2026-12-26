<?php

namespace App\Observers;

use App\Models\User;
use App\Models\UserMysteryBox;
use App\Services\CompetitionService;
use App\Services\DailyActivityService;
use App\Services\GamificationService;
use Illuminate\Support\Facades\Log;

class UserObserver
{
    /**
     * Handle the User "created" event.
     * When a new user is created with a referrer, reward the referrer.
     */
    public function created(User $user): void
    {
        if ($user->referred_by_user_id) {
            $this->rewardReferrer($user);
        }
    }

    /**
     * Reward the referrer when a new user signs up
     */
    protected function rewardReferrer(User $newUser): void
    {
        try {
            if ((int) $newUser->referred_by_user_id === (int) $newUser->id) {
                return;
            }

            $referrer = User::find($newUser->referred_by_user_id);

            if (!$referrer) {
                return;
            }

            // Block self-referral / same-IP bot farming
            if ($referrer->register_ip && $newUser->register_ip && $referrer->register_ip === $newUser->register_ip) {
                Log::warning("Referral reward blocked due to matching registration IP for referrer {$referrer->id} and new user {$newUser->id}");
                return;
            }

            // Give referrer non-abusable signup points (50 pts = $0.005 at 0.0001 rate)
            $referralPoints = 50;
            $referrer->increment('gamification_points', $referralPoints);
            $referrer->refresh();

            // Update competition score for referrals
            $competitionService = new CompetitionService();
            $competitionService->updateScore($referrer, 'referrals', 1);

            // Update daily challenge & activity
            $activityService = new DailyActivityService();
            $activityService->recordActivity($referrer, 'referral', 1);

            // Update referral achievements / gamification goals
            $gamificationService = new GamificationService();
            $gamificationService->updateGoalProgress($referrer, 'referrals', 1);

            // Give mystery box for every 5 valid referrals (deduplicated per milestone count)
            $referralCount = User::where('referred_by_user_id', $referrer->id)
                ->where(function ($query) use ($referrer) {
                    if ($referrer->register_ip) {
                        $query->whereNull('register_ip')
                            ->orWhere('register_ip', '!=', $referrer->register_ip);
                    }
                })
                ->count();

            if ($referralCount > 0 && $referralCount % 5 === 0) {
                $milestoneSource = 'referral_milestone_' . $referralCount;
                $alreadyAwarded = UserMysteryBox::where('user_id', $referrer->id)
                    ->where('source', $milestoneSource)
                    ->exists();

                if (!$alreadyAwarded) {
                    UserMysteryBox::giveBox($referrer->id, 'silver', $milestoneSource);
                }
            }

            Log::info("Referrer {$referrer->id} rewarded for referring user {$newUser->id}");
        } catch (\Exception $e) {
            Log::error('Referral reward failed: ' . $e->getMessage());
        }
    }
}
