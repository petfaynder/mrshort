<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\GamificationGoal;
use App\Models\UserAchievement;
use App\Models\StreakMilestone;
use App\Models\UserStreakMilestone;
use Illuminate\Support\Facades\Auth;

class Achievements extends Component
{
    public $goals;
    public $userAchievements;
    public $filterCategory = 'all';
    
    // Streak milestones data
    public $streakMilestones = [];
    public $currentStreak = 0;
    
    // Featured goal (Günün Başarımı)
    public $featuredGoal = null;
    public $featuredGoalProgress = 0;
    public $featuredGoalTimeRemaining = null;
    
    // Goal collections (Özel Başarım Koleksiyonları)
    public $goalCollections = [];

    protected $queryString = ['filterCategory'];

    public function mount()
    {
        $this->loadGoals();
        $this->loadStreakMilestones();
        $this->loadFeaturedGoal();
        $this->loadGoalCollections();
    }

    public function updatedFilterCategory()
    {
        $this->loadGoals();
    }

    public function loadGoals()
    {
        $this->userAchievements = Auth::user()->achievements()->get()->keyBy('goal_id');

        $query = GamificationGoal::where('is_active', true)->with('reward');

        if ($this->filterCategory !== 'all') {
            $query->where('category', $this->filterCategory);
        }

        $this->goals = $query->get()->map(function ($goal) {
            $goal->userAchievement = $this->userAchievements->get($goal->id);
            return $goal;
        });
    }

    public function loadStreakMilestones()
    {
        $userId = Auth::id();
        $user = Auth::user();
        $this->currentStreak = $user->current_streak ?? 0;

        $claimedMilestoneIds = UserStreakMilestone::where('user_id', $userId)
            ->pluck('milestone_id')
            ->toArray();

        $this->streakMilestones = StreakMilestone::where('is_active', true)
            ->orderBy('days_required')
            ->get()
            ->map(function ($milestone) use ($claimedMilestoneIds) {
                return [
                    'id' => $milestone->id,
                    'days' => $milestone->days_required,
                    'points' => $milestone->points_reward,
                    'bonus_type' => $milestone->bonus_type,
                    'bonus_value' => $milestone->bonus_value,
                    'claimed' => in_array($milestone->id, $claimedMilestoneIds),
                    'reachable' => $this->currentStreak >= $milestone->days_required,
                    'progress' => min(100, round(($this->currentStreak / max(1, $milestone->days_required)) * 100)),
                ];
            })
            ->toArray();
    }

    public function loadFeaturedGoal()
    {
        $user = Auth::user();
        
        // Only exclude goals that are ACTUALLY completed (completed_at is not null)
        $completedGoalIds = $user->achievements()
            ->whereNotNull('completed_at')
            ->pluck('goal_id')
            ->toArray();
        
        $query = GamificationGoal::where('is_active', true)
            ->whereNotIn('id', $completedGoalIds);
        
        // Try to get weekly goals first
        $this->featuredGoal = $query->clone()
            ->where('category', 'weekly')
            ->inRandomOrder()
            ->first();
        
        // If no weekly, try milestone
        if (!$this->featuredGoal) {
            $this->featuredGoal = $query->clone()
                ->where('category', 'milestone')
                ->inRandomOrder()
                ->first();
        }
        
        // If still none, get any goal
        if (!$this->featuredGoal) {
            $this->featuredGoal = $query->inRandomOrder()->first();
        }
        
        // Calculate progress for featured goal
        if ($this->featuredGoal) {
            $currentProgress = $this->calculateGoalProgress($user, $this->featuredGoal);
            $this->featuredGoalProgress = min(100, round(($currentProgress / max(1, $this->featuredGoal->target_value)) * 100));
            
            // Calculate time remaining (end of week for weekly, end of day for daily)
            if ($this->featuredGoal->category === 'weekly') {
                $this->featuredGoalTimeRemaining = now()->endOfWeek();
            } elseif ($this->featuredGoal->category === 'daily') {
                $this->featuredGoalTimeRemaining = now()->endOfDay();
            } else {
                $this->featuredGoalTimeRemaining = now()->addDays(7); // Default 7 days
            }
        }
    }
    
    private function calculateGoalProgress($user, $goal)
    {
        $storedProgress = (float) ($user->achievements()->where('goal_id', $goal->id)->value('current_value') ?? 0);

        $computed = match($goal->type) {
            'shorten_links' => $user->links()->count(),
            'clicks'        => \App\Models\LinkClick::whereIn(
                                'link_id',
                                $user->links()->pluck('id')
                               )->where('is_skipped', false)->count(),
            'referrals'     => \App\Models\User::where('referred_by_user_id', $user->id)->count(),
            'earnings', 'earn_money' => ($user->link_earnings ?? 0) + ($user->referral_earnings ?? 0),
            default         => 0,
        };

        return max($storedProgress, $computed);
    }
    
    public function loadGoalCollections()
    {
        $user = Auth::user();
        $userAchievements = $user->achievements()
            ->whereNotNull('completed_at')
            ->pluck('goal_id')
            ->toArray();
        
        // Define collections based on categories
        $collectionDefinitions = [
            [
                'name' => 'Entry Level Shortener',
                'description' => 'Discover basic shortening features.',
                'icon' => 'rocket_launch',
                'color' => 'primary',
                'categories' => ['beginner', 'daily'],
                'types' => ['shorten_links'],
            ],
            [
                'name' => 'Click Master',
                'description' => 'Drive traffic to your links.',
                'icon' => 'ads_click',
                'color' => 'green',
                'categories' => ['milestone'],
                'types' => ['clicks'],
            ],
            [
                'name' => 'Social Media Expert',
                'description' => 'Grow with social sharing.',
                'icon' => 'share',
                'color' => 'purple',
                'categories' => ['social'],
                'types' => ['referrals', 'shares'],
            ],
            [
                'name' => 'Earnings Champion',
                'description' => 'Get maximum income.',
                'icon' => 'payments',
                'color' => 'yellow',
                'categories' => ['earnings', 'weekly'],
                'types' => ['earnings'],
            ],
        ];
        
        $this->goalCollections = [];
        
        foreach ($collectionDefinitions as $def) {
            $goals = GamificationGoal::where('is_active', true)
                ->where(function($query) use ($def) {
                    $query->whereIn('category', $def['categories'])
                        ->orWhereIn('type', $def['types']);
                })
                ->take(5)
                ->get();
            
            if ($goals->count() > 0) {
                $completedCount = $goals->filter(fn($g) => in_array($g->id, $userAchievements))->count();
                
                $this->goalCollections[] = [
                    'name' => $def['name'],
                    'description' => $def['description'],
                    'icon' => $def['icon'],
                    'color' => $def['color'],
                    'total' => $goals->count(),
                    'completed' => $completedCount,
                    'progress' => round(($completedCount / $goals->count()) * 100),
                    'goals' => $goals->map(fn($g) => [
                        'id' => $g->id,
                        'title' => $g->title,
                        'completed' => in_array($g->id, $userAchievements),
                    ])->toArray(),
                ];
            }
        }
    }

    public function claimStreakMilestone($milestoneId)
    {
        $userId = Auth::id();
        $milestone = StreakMilestone::find($milestoneId);

        if (!$milestone) {
            return;
        }

        $claimed = \Illuminate\Support\Facades\DB::transaction(function () use ($userId, $milestone) {
            $lockedUser = \App\Models\User::where('id', $userId)->lockForUpdate()->first();
            if (!$lockedUser) {
                return false;
            }

            if (UserStreakMilestone::where('user_id', $userId)->where('milestone_id', $milestone->id)->exists()) {
                return false;
            }

            if (($lockedUser->current_streak ?? 0) < $milestone->days_required) {
                return false;
            }

            UserStreakMilestone::create([
                'user_id' => $userId,
                'milestone_id' => $milestone->id,
            ]);

            if ($milestone->points_reward > 0) {
                $lockedUser->increment('gamification_points', (int) $milestone->points_reward);
            }

            if ($milestone->badge_reward_id && \App\Models\GamificationReward::where('id', $milestone->badge_reward_id)->exists()) {
                \App\Models\UserInventory::firstOrCreate(
                    ['user_id' => $userId, 'reward_id' => $milestone->badge_reward_id],
                    ['is_active' => true]
                );
            }

            if ($milestone->bonus_type === 'streak_freeze') {
                $lockedUser->increment('streak_freeze_available', max(1, (int) ($milestone->bonus_value ?? 1)));
            } elseif ($milestone->bonus_type === 'xp_boost') {
                $boostPercent = max(5, (int) ($milestone->bonus_value ?? 10));
                $xpReward = \App\Models\GamificationReward::firstOrCreate(
                    ['type' => 'xp_booster', 'value' => $boostPercent, 'name' => "Streak +{$boostPercent}% XP Booster (24h)"],
                    [
                        'description' => "Increases earned XP by {$boostPercent}% for 24 hours.",
                        'is_active' => true,
                        'reward_config' => [
                            'duration_hours' => 24,
                            'boost_percentage' => $boostPercent,
                            'icon' => 'local_fire_department',
                            'bg_color' => 'bg-red-100 dark:bg-red-900/50',
                            'icon_color' => 'text-red-500',
                        ],
                    ]
                );
                \App\Models\UserInventory::create([
                    'user_id' => $userId,
                    'reward_id' => $xpReward->id,
                    'is_active' => true,
                    'expires_at' => now()->addHours(24),
                ]);
            }

            return true;
        });

        if ($claimed) {
            Auth::user()?->refresh();
            $this->dispatch('notify', message: 'Streak milestone reward claimed!', type: 'success');
        }

        $this->loadStreakMilestones();
        $this->dispatch('refresh-user-dashboard');
    }

    public function render()
    {
        return view('livewire.user.achievements', [
            'goals' => $this->goals,
        ])->layout('components.user-dashboard-layout');
    }
}

