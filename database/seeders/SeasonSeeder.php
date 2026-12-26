<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Season;
use App\Models\SeasonReward;
use Carbon\Carbon;

class SeasonSeeder extends Seeder
{
    public function run(): void
    {
        if (Season::count() > 0) {
            return;
        }

        // Create default active season
        $season = Season::create([
            'name' => 'Season 1: Winter Champions',
            'theme' => 'Winter Theme',
            'description' => 'Season 1 is live! Earn XP by shortening links and getting clicks to unlock exclusive rewards.',
            'start_at' => Carbon::now(),
            'end_at' => Carbon::now()->addMonths(3),
            'premium_price_points' => 5000,
            'premium_price_money' => 50.00,
            'is_active' => true,
        ]);

        // Free Pass rewards
        $freeRewards = [
            ['level' => 1, 'type' => 'points', 'value' => '50', 'name' => '50 Points', 'icon' => '💰'],
            ['level' => 3, 'type' => 'points', 'value' => '100', 'name' => '100 Points', 'icon' => '💰'],
            ['level' => 5, 'type' => 'points', 'value' => '200', 'name' => '200 Points', 'icon' => '💰'],
            ['level' => 7, 'type' => 'mystery_box', 'value' => 'bronze', 'name' => 'Bronze Box', 'icon' => '📦'],
            ['level' => 10, 'type' => 'points', 'value' => '400', 'name' => '400 Points', 'icon' => '💰'],
            ['level' => 10, 'type' => 'badge', 'value' => 'season_traveler', 'name' => 'Season Traveler', 'icon' => '🏅'],
            ['level' => 15, 'type' => 'mystery_box', 'value' => 'silver', 'name' => 'Silver Box', 'icon' => '📦'],
            ['level' => 20, 'type' => 'points', 'value' => '750', 'name' => '750 Points', 'icon' => '💰'],
            ['level' => 20, 'type' => 'mystery_box', 'value' => 'gold', 'name' => 'Gold Box', 'icon' => '📦'],
            ['level' => 25, 'type' => 'points', 'value' => '1000', 'name' => '1,000 Points', 'icon' => '💰'],
            ['level' => 30, 'type' => 'points', 'value' => '2000', 'name' => '2,000 Points', 'icon' => '💰'],
            ['level' => 30, 'type' => 'badge', 'value' => 'season_master', 'name' => 'Season Master', 'icon' => '🏆'],
        ];

        // Premium Pass rewards
        $premiumRewards = [
            ['level' => 1, 'type' => 'points', 'value' => '50', 'name' => '+50 Points', 'icon' => '⭐'],
            ['level' => 5, 'type' => 'points', 'value' => '200', 'name' => '+200 Points', 'icon' => '⭐'],
            ['level' => 5, 'type' => 'avatar_frame', 'value' => 'winter_frame', 'name' => 'Winter Frame', 'icon' => '🖼️'],
            ['level' => 10, 'type' => 'points', 'value' => '400', 'name' => '+400 Points', 'icon' => '⭐'],
            ['level' => 10, 'type' => 'badge', 'value' => 'premium_pioneer', 'name' => 'Premium Pioneer', 'icon' => '🎖️'],
            ['level' => 15, 'type' => 'mystery_box', 'value' => 'gold', 'name' => 'Gold Box', 'icon' => '📦'],
            ['level' => 20, 'type' => 'points', 'value' => '1000', 'name' => '+1,000 Points', 'icon' => '⭐'],
            ['level' => 20, 'type' => 'profile_theme', 'value' => 'winter_theme', 'name' => 'Winter Theme', 'icon' => '🎨'],
            ['level' => 25, 'type' => 'mystery_box', 'value' => 'diamond', 'name' => 'Diamond Box', 'icon' => '💎'],
            ['level' => 30, 'type' => 'points', 'value' => '3000', 'name' => '+3,000 Points', 'icon' => '⭐'],
            ['level' => 30, 'type' => 'badge', 'value' => 'legendary_champion', 'name' => 'Legendary Champion', 'icon' => '👑'],
        ];

        foreach ($freeRewards as $reward) {
            SeasonReward::create([
                'season_id' => $season->id,
                'level' => $reward['level'],
                'is_premium' => false,
                'reward_type' => $reward['type'],
                'reward_value' => $reward['value'],
                'reward_name' => $reward['name'],
                'reward_icon' => $reward['icon'],
            ]);
        }

        foreach ($premiumRewards as $reward) {
            SeasonReward::create([
                'season_id' => $season->id,
                'level' => $reward['level'],
                'is_premium' => true,
                'reward_type' => $reward['type'],
                'reward_value' => $reward['value'],
                'reward_name' => $reward['name'],
                'reward_icon' => $reward['icon'],
            ]);
        }
    }
}
