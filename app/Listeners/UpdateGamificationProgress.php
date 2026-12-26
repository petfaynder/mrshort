<?php

namespace App\Listeners;

use App\Events\AdCampaignCreatedEvent;
use App\Events\EarningAchievedEvent;
use App\Events\LinkClickedEvent;
use App\Events\LinkCreatedEvent;
use App\Events\LinkSharedEvent;
use App\Events\ProfileUpdatedEvent;
use App\Events\ReferralRegisteredEvent;
use App\Events\SupportTicketCreatedEvent;
use App\Models\GamificationGoal;
use App\Models\LevelConfiguration;
use App\Models\UserAchievement;
use App\Models\UserLevel;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class UpdateGamificationProgress implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(object $event): void
    {
        $user = $event->user ?? ($event->referrer ?? null);

        if (!$user) {
            Log::warning('UpdateGamificationProgress: User not found in event.', ['event' => get_class($event)]);
            return;
        }

        $userAchievements = $user->achievements()->get()->keyBy('goal_id');
        $activeGoals = GamificationGoal::where('is_active', true)->get();

        foreach ($activeGoals as $goal) {
            $currentAchievement = $userAchievements->get($goal->id);
            $currentValue = $currentAchievement ? $currentAchievement->current_value : 0;
            $isCompleted = $currentAchievement ? ($currentAchievement->completed_at !== null) : false;

            if ($isCompleted) {
                continue;
            }

            $newValue = $currentValue;

            switch ($goal->type) {
                case 'shorten_links':
                    if ($event instanceof LinkCreatedEvent && $event->user->id === $user->id) {
                        $newValue++;
                    }
                    break;
                case 'clicks':
                    if ($event instanceof LinkClickedEvent && $event->user->id === $user->id) {
                        $newValue++;
                    }
                    break;
                case 'shares':
                    if ($event instanceof LinkSharedEvent && $event->user->id === $user->id) {
                        $newValue++;
                    }
                    break;
                case 'referrals':
                    if ($event instanceof ReferralRegisteredEvent && isset($event->referrer) && $event->referrer->id === $user->id) {
                        $newValue++;
                    }
                    break;
                case 'earn_money':
                    if ($event instanceof EarningAchievedEvent && $event->user->id === $user->id) {
                        $newValue += $event->amount;
                    }
                    break;
                case 'profile_completion':
                    if ($event instanceof ProfileUpdatedEvent && $event->user->id === $user->id) {
                        $profileCompleted = !empty($user->name) && !empty($user->email);
                        if ($profileCompleted) {
                            $newValue = $goal->target_value;
                        }
                    }
                    break;
                case 'support_ticket':
                    if ($event instanceof SupportTicketCreatedEvent && $event->user->id === $user->id) {
                        $newValue++;
                    }
                    break;
                case 'create_ad_campaign':
                    if ($event instanceof AdCampaignCreatedEvent && $event->user->id === $user->id) {
                        $newValue++;
                    }
                    break;
            }

            if ($newValue !== $currentValue) {
                if ($currentAchievement) {
                    $currentAchievement->current_value = $newValue;
                    if ($newValue >= $goal->target_value) {
                        $currentAchievement->completed_at = now();
                        $currentAchievement->save();
                        $this->awardReward($user, $goal);
                    } else {
                        $currentAchievement->save();
                    }
                } else {
                    UserAchievement::create([
                        'user_id' => $user->id,
                        'goal_id' => $goal->id,
                        'current_value' => $newValue,
                        'completed_at' => ($newValue >= $goal->target_value) ? now() : null,
                    ]);
                    if ($newValue >= $goal->target_value) {
                        $this->awardReward($user, $goal);
                    }
                }
            }
        }
    }

    private function awardReward($user, $goal): void
    {
        if ($goal->reward) {
            $user->inventory()->firstOrCreate(
                ['reward_id' => $goal->reward->id],
                ['is_active' => $goal->reward->type === 'badge', 'expires_at' => null]
            );
        }

        if ((int) ($goal->points ?? 0) > 0) {
            $user->increment('gamification_points', (int) $goal->points);
        }

        if ((int) ($goal->coins ?? 0) > 0) {
            if (Schema::hasColumn('users', 'virtual_currency')) {
                $user->increment('virtual_currency', (int) $goal->coins);
            } else {
                $user->increment('gamification_points', (int) $goal->coins);
            }
        }

        $user->refresh();
        $this->checkLevelUp($user);

        Log::info('User ' . $user->id . ' completed goal: ' . $goal->title . ' and received rewards.');
    }

    private function checkLevelUp($user): void
    {
        $userLevel = UserLevel::firstOrCreate(
            ['user_id' => $user->id],
            ['level' => 1, 'experience_points' => 0]
        );
        $user->setRelation('userLevel', $userLevel);

        while (true) {
            $nextLevelConfig = LevelConfiguration::where('level', $userLevel->level + 1)->first();

            if (!$nextLevelConfig || $userLevel->experience_points < $nextLevelConfig->required_experience) {
                break;
            }

            $userLevel->update(['level' => $nextLevelConfig->level]);
            $userLevel->refresh();
            $user->setRelation('userLevel', $userLevel);

            Log::info('User ' . $user->id . ' leveled up to level ' . $nextLevelConfig->level);
        }
    }
}