<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LevelConfiguration;
use App\Models\GamificationReward;
use App\Models\GamificationGoal;
use App\Models\User;

class GamificationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedLevelConfigurations();
        $this->seedRewards();
        $this->seedGoals();
        $this->assignInitialLevelToUsers();
    }

    private function seedLevelConfigurations()
    {
        LevelConfiguration::updateOrCreate(['level' => 1], ['name' => 'Beginner', 'required_experience' => 0, 'rewards_description' => 'Starter publisher level.']);
        LevelConfiguration::updateOrCreate(['level' => 2], ['name' => 'Bronze', 'required_experience' => 100, 'rewards_description' => 'Bronze level rewards.']);
        LevelConfiguration::updateOrCreate(['level' => 3], ['name' => 'Silver', 'required_experience' => 300, 'rewards_description' => 'Silver level rewards.']);
        LevelConfiguration::updateOrCreate(['level' => 4], ['name' => 'Gold', 'required_experience' => 700, 'rewards_description' => 'Gold level rewards.']);
        LevelConfiguration::updateOrCreate(['level' => 5], ['name' => 'Platinum', 'required_experience' => 1500, 'rewards_description' => 'Platinum level rewards.']);
        LevelConfiguration::updateOrCreate(['level' => 6], ['name' => 'Diamond', 'required_experience' => 3000, 'rewards_description' => 'Diamond level rewards.']);
        LevelConfiguration::updateOrCreate(['level' => 7], ['name' => 'Legendary', 'required_experience' => 6000, 'rewards_description' => 'Legendary level rewards.']);
    }

    private function seedRewards()
    {
        // Badges (Achievements)
        GamificationReward::updateOrCreate(['name' => 'First Shortener Badge'], [
            'description' => 'Awarded for shortening your very first link.',
            'type' => 'badge',
            'value' => 0,
            'image_path' => 'rewards/first_shortener_badge.png',
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => 'Social Butterfly Badge'], [
            'description' => 'Awarded for sharing links on social media.',
            'type' => 'badge',
            'value' => 0,
            'image_path' => 'rewards/social_butterfly_badge.png',
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => 'Master Shortener Badge'], [
            'description' => 'Awarded for shortening 100+ links.',
            'type' => 'badge',
            'value' => 0,
            'image_path' => 'rewards/master_shortener_badge.png',
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => 'Popular Creator Badge'], [
            'description' => 'Awarded for reaching 1,000+ clicks.',
            'type' => 'badge',
            'value' => 0,
            'image_path' => 'rewards/popular_creator_badge.png',
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => 'Referral Master Badge'], [
            'description' => 'Awarded for referring 10 new publishers.',
            'type' => 'badge',
            'value' => 0,
            'image_path' => 'rewards/referral_master_badge.png',
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => 'Economy Expert Badge'], [
            'description' => 'Awarded for earning $100 in total revenue.',
            'type' => 'badge',
            'value' => 0,
            'image_path' => 'rewards/economy_expert_badge.png',
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => 'Entrepreneur Badge'], [
            'description' => 'Awarded for launching your first ad campaign.',
            'type' => 'badge',
            'value' => 0,
            'image_path' => 'rewards/entrepreneur_badge.png',
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => 'Helpful Member Badge'], [
            'description' => 'Awarded for submitting your first support ticket.',
            'type' => 'badge',
            'value' => 0,
            'image_path' => 'rewards/helper_badge.png',
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => 'Loyal User Badge'], [
            'description' => 'Awarded for logging in 5 days in a row.',
            'type' => 'badge',
            'value' => 0,
            'image_path' => 'rewards/loyal_user_badge.png',
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => 'Profile Expert Badge'], [
            'description' => 'Awarded for completing 100% of your profile.',
            'type' => 'badge',
            'value' => 0,
            'image_path' => 'rewards/profile_expert_badge.png',
            'is_active' => true,
            'reward_config' => null,
        ]);

        // Points and Coin Bonuses
        GamificationReward::updateOrCreate(['name' => '50 Points Bonus'], [
            'description' => 'Earn 50 bonus points upon completing a goal.',
            'type' => 'points',
            'value' => 50,
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => '100 Coins Bonus'], [
            'description' => 'Earn 100 bonus coins upon completing a goal.',
            'type' => 'virtual_currency',
            'value' => 100,
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => '250 Points Bonus'], [
            'description' => 'Earn 250 bonus points upon completing a major goal.',
            'type' => 'points',
            'value' => 250,
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => '500 Coins Bonus'], [
            'description' => 'Earn 500 bonus coins upon completing a major goal.',
            'type' => 'virtual_currency',
            'value' => 500,
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => '1,000 Points Bonus'], [
            'description' => 'Earn 1,000 bonus points upon completing an elite goal.',
            'type' => 'points',
            'value' => 1000,
            'is_active' => true,
            'reward_config' => null,
        ]);
        GamificationReward::updateOrCreate(['name' => '2,000 Coins Bonus'], [
            'description' => 'Earn 2,000 bonus coins upon completing an elite goal.',
            'type' => 'virtual_currency',
            'value' => 2000,
            'is_active' => true,
            'reward_config' => null,
        ]);

        // Inventory Items & Boosters
        GamificationReward::updateOrCreate(['name' => 'Gold Avatar Pack'], [
            'description' => 'Exclusive gold avatar pack to customize your profile.',
            'type' => 'avatar_item',
            'value' => 0,
            'image_path' => 'rewards/gold_avatar_pack.png',
            'is_active' => true,
            'reward_config' => [
                'avatars' => ['avatar1.png', 'avatar2.png'],
                'icon' => 'face', 'bg_color' => 'bg-yellow-100 dark:bg-yellow-900/50', 'icon_color' => 'text-yellow-500',
            ],
        ]);
        GamificationReward::updateOrCreate(['name' => 'Premium Theme: Night Mode'], [
            'description' => 'Exclusive night mode theme for your publisher dashboard.',
            'type' => 'profile_theme',
            'value' => 0,
            'image_path' => 'rewards/dark_theme.png',
            'is_active' => true,
            'reward_config' => [
                'theme_name' => 'dark_mode',
                'icon' => 'palette', 'bg_color' => 'bg-purple-100 dark:bg-purple-900/50', 'icon_color' => 'text-purple-500',
            ],
        ]);
        GamificationReward::updateOrCreate(['name' => 'Ad Priority (1 Week)'], [
            'description' => 'Your links receive +10% priority impressions for 1 week.',
            'type' => 'ad_priority',
            'value' => 7,
            'is_active' => true,
            'reward_config' => [
                'duration_days' => 7, 'priority_increase' => 10,
                'icon' => 'bolt', 'bg_color' => 'bg-blue-100 dark:bg-blue-900/50', 'icon_color' => 'text-blue-500',
            ],
        ]);
        GamificationReward::updateOrCreate(['name' => 'Premium Access (3 Days)'], [
            'description' => 'Unlock full premium perks for 3 days.',
            'type' => 'premium_access',
            'value' => 3,
            'is_active' => true,
            'reward_config' => [
                'duration_days' => 3,
                'icon' => 'verified_user', 'bg_color' => 'bg-green-100 dark:bg-green-900/50', 'icon_color' => 'text-green-500',
            ],
        ]);
        GamificationReward::updateOrCreate(['name' => '25% Ad Campaign Discount Coupon'], [
            'description' => 'Receive 25% off your next advertising campaign.',
            'type' => 'discount_coupon',
            'value' => 25,
            'is_active' => true,
            'reward_config' => [
                'discount_percentage' => 25, 'applies_to' => 'ad_campaign',
                'icon' => 'sell', 'bg_color' => 'bg-pink-100 dark:bg-pink-900/50', 'icon_color' => 'text-pink-500',
            ],
        ]);
        GamificationReward::updateOrCreate(['name' => 'XP Booster (24 Hours)'], [
            'description' => 'Increases all earned experience points by 50% for 24 hours.',
            'type' => 'xp_booster',
            'value' => 50,
            'is_active' => true,
            'reward_config' => [
                'duration_hours' => 24, 'boost_percentage' => 50,
                'icon' => 'local_fire_department', 'bg_color' => 'bg-red-100 dark:bg-red-900/50', 'icon_color' => 'text-red-500',
            ],
        ]);
        GamificationReward::updateOrCreate(['name' => 'Exclusive Profile Background: Galaxy'], [
            'description' => 'Galaxy-themed background for your publisher profile.',
            'type' => 'profile_theme',
            'value' => 0,
            'image_path' => 'rewards/galaxy_theme.png',
            'is_active' => true,
            'reward_config' => ['theme_name' => 'galaxy_theme'],
        ]);
        GamificationReward::updateOrCreate(['name' => '500 Points Store Credit'], [
            'description' => '500 bonus points redeemable in the rewards store.',
            'type' => 'points',
            'value' => 500,
            'is_active' => true,
            'reward_config' => ['store_credit' => true],
        ]);
        GamificationReward::updateOrCreate(['name' => '1,000 Coins Store Credit'], [
            'description' => '1,000 bonus coins redeemable in the rewards store.',
            'type' => 'virtual_currency',
            'value' => 1000,
            'is_active' => true,
            'reward_config' => ['store_credit' => true],
        ]);
    }

    private function seedGoals()
    {
        $reward_50_points = GamificationReward::where('name', '50 Points Bonus')->first()->id;
        $reward_100_coins = GamificationReward::where('name', '100 Coins Bonus')->first()->id;
        $reward_250_points = GamificationReward::where('name', '250 Points Bonus')->first()->id;
        $reward_500_coins = GamificationReward::where('name', '500 Coins Bonus')->first()->id;
        $reward_1000_points = GamificationReward::where('name', '1,000 Points Bonus')->first()->id;
        $reward_2000_coins = GamificationReward::where('name', '2,000 Coins Bonus')->first()->id;
        $reward_first_shortener = GamificationReward::where('name', 'First Shortener Badge')->first()->id;
        $reward_master_shortener = GamificationReward::where('name', 'Master Shortener Badge')->first()->id;
        $reward_popular_creator = GamificationReward::where('name', 'Popular Creator Badge')->first()->id;
        $reward_social_butterfly = GamificationReward::where('name', 'Social Butterfly Badge')->first()->id;
        $reward_referral_master = GamificationReward::where('name', 'Referral Master Badge')->first()->id;
        $reward_economy_expert = GamificationReward::where('name', 'Economy Expert Badge')->first()->id;
        $reward_entrepreneur = GamificationReward::where('name', 'Entrepreneur Badge')->first()->id;
        $reward_helper = GamificationReward::where('name', 'Helpful Member Badge')->first()->id;
        $reward_loyal_user = GamificationReward::where('name', 'Loyal User Badge')->first()->id;
        $reward_profile_expert = GamificationReward::where('name', 'Profile Expert Badge')->first()->id;
        $reward_premium_access_3_days = GamificationReward::where('name', 'Premium Access (3 Days)')->first()->id;
        $reward_ad_priority_1_week = GamificationReward::where('name', 'Ad Priority (1 Week)')->first()->id;
        $reward_discount_25_percent = GamificationReward::where('name', '25% Ad Campaign Discount Coupon')->first()->id;
        $reward_xp_booster_24_hours = GamificationReward::where('name', 'XP Booster (24 Hours)')->first()->id;
        $reward_gold_avatar_pack = GamificationReward::where('name', 'Gold Avatar Pack')->first()->id;
        $reward_dark_theme = GamificationReward::where('name', 'Premium Theme: Night Mode')->first()->id;
        $reward_galaxy_theme = GamificationReward::where('name', 'Exclusive Profile Background: Galaxy')->first()->id;
        $reward_500_points_credit = GamificationReward::where('name', '500 Points Store Credit')->first()->id;
        $reward_1000_coins_credit = GamificationReward::where('name', '1,000 Coins Store Credit')->first()->id;

        // Link Shortening Goals
        GamificationGoal::updateOrCreate(['title' => 'Shorten Your First Link'], [
            'description' => 'Shorten your very first link on the platform.',
            'type' => 'shorten_links', 'target_value' => 1, 'difficulty_level' => 'easy', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_first_shortener, 'points' => 10, 'coins' => 5, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Shorten 5 Links'], [
            'description' => 'Shorten 5 links to build momentum.',
            'type' => 'shorten_links', 'target_value' => 5, 'difficulty_level' => 'easy', 'category' => 'daily', 'is_active' => true,
            'reward_id' => $reward_50_points, 'points' => 15, 'coins' => 8, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Shorten 10 Links'], [
            'description' => 'Shorten 10 links today to claim extra bonus coins.',
            'type' => 'shorten_links', 'target_value' => 10, 'difficulty_level' => 'easy', 'category' => 'daily', 'is_active' => true,
            'reward_id' => $reward_100_coins, 'points' => 20, 'coins' => 10, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Shorten 25 Links'], [
            'description' => 'Shorten 25 links this week to show your consistency.',
            'type' => 'shorten_links', 'target_value' => 25, 'difficulty_level' => 'medium', 'category' => 'weekly', 'is_active' => true,
            'points' => 30, 'coins' => 15, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Shorten 50 Links'], [
            'description' => 'Shorten 50 links this week to earn a major bonus.',
            'type' => 'shorten_links', 'target_value' => 50, 'difficulty_level' => 'medium', 'category' => 'weekly', 'is_active' => true,
            'reward_id' => $reward_250_points, 'points' => 40, 'coins' => 20, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Shorten 100 Links'], [
            'description' => 'Shorten 100 total links to unlock the Master Shortener Badge.',
            'type' => 'shorten_links', 'target_value' => 100, 'difficulty_level' => 'medium', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_master_shortener, 'points' => 50, 'coins' => 25, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Shorten 250 Links'], [
            'description' => 'Shorten 250 total links to gain extra experience.',
            'type' => 'shorten_links', 'target_value' => 250, 'difficulty_level' => 'hard', 'category' => 'one_time', 'is_active' => true,
            'points' => 75, 'coins' => 35, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Shorten 500 Links'], [
            'description' => 'Shorten 500 total links to hit a major career milestone.',
            'type' => 'shorten_links', 'target_value' => 500, 'difficulty_level' => 'hard', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_500_coins, 'points' => 100, 'coins' => 50, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Shorten 1,000 Links'], [
            'description' => 'Shorten 1,000 total links and become an elite publisher.',
            'type' => 'shorten_links', 'target_value' => 1000, 'difficulty_level' => 'expert', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_1000_points, 'points' => 200, 'coins' => 100, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Shorten 5,000 Links'], [
            'description' => 'Shorten 5,000 total links to prove your mastery.',
            'type' => 'shorten_links', 'target_value' => 5000, 'difficulty_level' => 'expert', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_2000_coins, 'points' => 500, 'coins' => 250, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Shorten 10,000 Links'], [
            'description' => 'Shorten 10,000 total links to build a link empire.',
            'type' => 'shorten_links', 'target_value' => 10000, 'difficulty_level' => 'legendary', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_premium_access_3_days, 'points' => 1000, 'coins' => 500, 'goal_type_config' => null,
        ]);

        // Click Goals
        GamificationGoal::updateOrCreate(['title' => 'Get Your First 10 Clicks'], [
            'description' => 'Receive 10 total clicks across your shortened links.',
            'type' => 'clicks', 'target_value' => 10, 'difficulty_level' => 'easy', 'category' => 'one_time', 'is_active' => true,
            'points' => 15, 'coins' => 8, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Get 50 Clicks'], [
            'description' => 'Receive 50 clicks across your shortened links this week.',
            'type' => 'clicks', 'target_value' => 50, 'difficulty_level' => 'easy', 'category' => 'weekly', 'is_active' => true,
            'points' => 30, 'coins' => 15, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Get 100 Clicks'], [
            'description' => 'Receive 100 clicks across your shortened links today.',
            'type' => 'clicks', 'target_value' => 100, 'difficulty_level' => 'medium', 'category' => 'daily', 'is_active' => true,
            'points' => 50, 'coins' => 25, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Get 500 Clicks'], [
            'description' => 'Receive 500 clicks across your shortened links this week.',
            'type' => 'clicks', 'target_value' => 500, 'difficulty_level' => 'medium', 'category' => 'weekly', 'is_active' => true,
            'points' => 75, 'coins' => 40, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Get 1,000 Clicks'], [
            'description' => 'Receive 1,000 total clicks to unlock the Popular Creator Badge.',
            'type' => 'clicks', 'target_value' => 1000, 'difficulty_level' => 'hard', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_popular_creator, 'points' => 100, 'coins' => 50, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Get 5,000 Clicks'], [
            'description' => 'Reach an audience of 5,000 clicks on your shortened links.',
            'type' => 'clicks', 'target_value' => 5000, 'difficulty_level' => 'expert', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_ad_priority_1_week, 'points' => 250, 'coins' => 125, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Get 10,000 Clicks'], [
            'description' => 'Receive 10,000 total clicks and unlock a 24h XP Booster.',
            'type' => 'clicks', 'target_value' => 10000, 'difficulty_level' => 'expert', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_xp_booster_24_hours, 'points' => 500, 'coins' => 250, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Get 50,000 Clicks'], [
            'description' => 'Receive 50,000 total clicks for a legendary milestone.',
            'type' => 'clicks', 'target_value' => 50000, 'difficulty_level' => 'legendary', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_500_coins, 'points' => 1000, 'coins' => 500, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Get 100,000 Clicks'], [
            'description' => 'Receive 100,000 total clicks and claim 1,000 store coins.',
            'type' => 'clicks', 'target_value' => 100000, 'difficulty_level' => 'legendary', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_1000_coins_credit, 'points' => 2000, 'coins' => 1000, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Get 1,000,000 Clicks'], [
            'description' => 'Receive 1 million total clicks and make platform history.',
            'type' => 'clicks', 'target_value' => 1000000, 'difficulty_level' => 'legendary', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_gold_avatar_pack, 'points' => 5000, 'coins' => 2500, 'goal_type_config' => null,
        ]);

        // Social Sharing Goals
        GamificationGoal::updateOrCreate(['title' => 'Share Your First Link'], [
            'description' => 'Share your first shortened link on social media.',
            'type' => 'shares', 'target_value' => 1, 'difficulty_level' => 'easy', 'category' => 'one_time', 'is_active' => true,
            'points' => 10, 'coins' => 5, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Share 5 Links on Social Media'], [
            'description' => 'Share 5 links across social media platforms.',
            'type' => 'shares', 'target_value' => 5, 'difficulty_level' => 'easy', 'category' => 'daily', 'is_active' => true,
            'reward_id' => $reward_social_butterfly, 'points' => 25, 'coins' => 10, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Share 10 Links on Social Media'], [
            'description' => 'Share 10 links this week to expand your audience.',
            'type' => 'shares', 'target_value' => 10, 'difficulty_level' => 'medium', 'category' => 'weekly', 'is_active' => true,
            'points' => 40, 'coins' => 20, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Share 50 Links on Social Media'], [
            'description' => 'Share 50 total links on social media.',
            'type' => 'shares', 'target_value' => 50, 'difficulty_level' => 'medium', 'category' => 'one_time', 'is_active' => true,
            'points' => 75, 'coins' => 30, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Share 100 Links on Social Media'], [
            'description' => 'Share 100 total links on social media to unlock Night Mode.',
            'type' => 'shares', 'target_value' => 100, 'difficulty_level' => 'hard', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_dark_theme, 'points' => 150, 'coins' => 75, 'goal_type_config' => null,
        ]);

        // Referral Goals
        GamificationGoal::updateOrCreate(['title' => 'Refer Your First User'], [
            'description' => 'Invite your first friend to join the platform.',
            'type' => 'referrals', 'target_value' => 1, 'difficulty_level' => 'easy', 'category' => 'one_time', 'is_active' => true,
            'points' => 20, 'coins' => 10, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Refer 3 New Users'], [
            'description' => 'Invite 3 new publishers using your referral link.',
            'type' => 'referrals', 'target_value' => 3, 'difficulty_level' => 'medium', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_100_coins, 'points' => 75, 'coins' => 150, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Refer 5 New Users'], [
            'description' => 'Grow your network by referring 5 new publishers.',
            'type' => 'referrals', 'target_value' => 5, 'difficulty_level' => 'medium', 'category' => 'one_time', 'is_active' => true,
            'points' => 100, 'coins' => 200, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Refer 10 New Users'], [
            'description' => 'Refer 10 new publishers to earn the Referral Master Badge.',
            'type' => 'referrals', 'target_value' => 10, 'difficulty_level' => 'hard', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_referral_master, 'points' => 150, 'coins' => 300, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Refer 100 New Users'], [
            'description' => 'Build a massive publisher network of 100 referred users.',
            'type' => 'referrals', 'target_value' => 100, 'difficulty_level' => 'hard', 'category' => 'one_time', 'is_active' => true,
            'points' => 120, 'coins' => 60, 'goal_type_config' => ['sub_goal_type' => 'referred_clicks'],
        ]);

        // Earnings Goals
        GamificationGoal::updateOrCreate(['title' => 'Earn Your First $1'], [
            'description' => 'Reach $1.00 in total earnings on the platform.',
            'type' => 'earn_money', 'target_value' => 1, 'difficulty_level' => 'easy', 'category' => 'one_time', 'is_active' => true,
            'points' => 20, 'coins' => 10, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Earn $5'], [
            'description' => 'Reach $5.00 in total earnings on the platform.',
            'type' => 'earn_money', 'target_value' => 5, 'difficulty_level' => 'medium', 'category' => 'one_time', 'is_active' => true,
            'points' => 40, 'coins' => 20, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Earn $10'], [
            'description' => 'Reach $10.00 in total earnings on the platform.',
            'type' => 'earn_money', 'target_value' => 10, 'difficulty_level' => 'medium', 'category' => 'one_time', 'is_active' => true,
            'points' => 50, 'coins' => 25, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Earn $50'], [
            'description' => 'Reach $50.00 in total earnings on the platform.',
            'type' => 'earn_money', 'target_value' => 50, 'difficulty_level' => 'hard', 'category' => 'one_time', 'is_active' => true,
            'points' => 100, 'coins' => 50, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Earn $100'], [
            'description' => 'Reach $100.00 in total earnings to unlock the Economy Expert Badge.',
            'type' => 'earn_money', 'target_value' => 100, 'difficulty_level' => 'hard', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_economy_expert, 'points' => 200, 'coins' => 100, 'goal_type_config' => null,
        ]);

        // Engagement & Platform Goals
        GamificationGoal::updateOrCreate(['title' => 'Complete Your Profile'], [
            'description' => 'Fill out all required information in your publisher profile.',
            'type' => 'profile_completion', 'target_value' => 1, 'difficulty_level' => 'easy', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_profile_expert, 'points' => 10, 'coins' => 5, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Submit Your First Support Ticket'], [
            'description' => 'Explore our support center by opening a ticket if you need help.',
            'type' => 'support_ticket', 'target_value' => 1, 'difficulty_level' => 'easy', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_helper, 'points' => 5, 'coins' => 2, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Log In 5 Days This Week'], [
            'description' => 'Log in to your publisher dashboard on 5 days during the week.',
            'type' => 'daily_login', 'target_value' => 5, 'difficulty_level' => 'medium', 'category' => 'weekly', 'is_active' => true,
            'reward_id' => $reward_loyal_user, 'points' => 25, 'coins' => 10, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Create Your First Ad Campaign'], [
            'description' => 'Launch your first advertising campaign on the platform.',
            'type' => 'create_ad_campaign', 'target_value' => 1, 'difficulty_level' => 'medium', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_entrepreneur, 'points' => 50, 'coins' => 25, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Use 3 Publisher Tools'], [
            'description' => 'Try 3 different publisher tools such as Mass Shrinker or Full-Page Script.',
            'type' => 'use_tools', 'target_value' => 3, 'difficulty_level' => 'medium', 'category' => 'one_time', 'is_active' => true,
            'points' => 30, 'coins' => 15, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Reach Top 10 on the Leaderboard'], [
            'description' => 'Place among the top 10 publishers on the leaderboard.',
            'type' => 'leaderboard_top_10', 'target_value' => 1, 'difficulty_level' => 'hard', 'category' => 'weekly', 'is_active' => true,
            'reward_id' => $reward_500_coins, 'points' => 100, 'coins' => 50, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Log In 30 Days'], [
            'description' => 'Log in to the platform on 30 days to earn a 24h XP Booster.',
            'type' => 'daily_login', 'target_value' => 30, 'difficulty_level' => 'hard', 'category' => 'monthly', 'is_active' => true,
            'reward_id' => $reward_xp_booster_24_hours, 'points' => 150, 'coins' => 75, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Get Clicks from 5 Countries'], [
            'description' => 'Attract visitors from 5 different countries across your links.',
            'type' => 'clicks_from_countries', 'target_value' => 5, 'difficulty_level' => 'expert', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_galaxy_theme, 'points' => 200, 'coins' => 100, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Shorten Links in 10 Categories'], [
            'description' => 'Diversify your links across 10 different content categories.',
            'type' => 'shorten_links_categories', 'target_value' => 10, 'difficulty_level' => 'expert', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_500_points_credit, 'points' => 250, 'coins' => 125, 'goal_type_config' => null,
        ]);
        GamificationGoal::updateOrCreate(['title' => 'Try Premium Battle Pass'], [
            'description' => 'Upgrade to the Premium Battle Pass to unlock exclusive rewards.',
            'type' => 'try_premium', 'target_value' => 1, 'difficulty_level' => 'easy', 'category' => 'one_time', 'is_active' => true,
            'reward_id' => $reward_discount_25_percent, 'points' => 50, 'coins' => 25, 'goal_type_config' => null,
        ]);
    }

    private function assignInitialLevelToUsers()
    {
        $user = User::first();
        if ($user && !$user->userLevel) {
            $user->userLevel()->firstOrCreate(['user_id' => $user->id], ['level' => 1, 'experience_points' => 0]);
        }
    }
}
