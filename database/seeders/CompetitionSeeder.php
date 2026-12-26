<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Competition;
use App\Models\GamificationSetting;
use Carbon\Carbon;

class CompetitionSeeder extends Seeder
{
    public function run(): void
    {
        // Add gamification settings
        GamificationSetting::updateOrCreate(
            ['setting_key' => 'competitions_enabled'],
            ['setting_value' => '1', 'description' => 'Are weekly competitions enabled?']
        );

        // Migrate any legacy Turkish competition titles in-place before seeding
        Competition::where('title', 'Haftalık Tıklama Yarışması')->update(['title' => 'Weekly Clicks Competition']);
        Competition::where('title', 'Link Ustası')->update(['title' => 'Link Master Competition']);

        // Weekly Clicks Competition
        Competition::updateOrCreate(
            ['title' => 'Weekly Clicks Competition'],
            [
                'description' => 'Get the most clicks this week to win!',
                'type' => 'clicks',
                'start_date' => Carbon::now()->startOfWeek(),
                'end_date' => Carbon::now()->endOfWeek(),
                'prize_structure' => [
                    ['rank' => 1, 'rank_to' => null, 'points' => 10000],
                    ['rank' => 2, 'rank_to' => null, 'points' => 5000],
                    ['rank' => 3, 'rank_to' => null, 'points' => 2500],
                    ['rank' => 4, 'rank_to' => 10, 'points' => 1000],
                    ['rank' => 11, 'rank_to' => 50, 'points' => 500],
                    ['rank' => 51, 'rank_to' => 100, 'points' => 250],
                ],
                'is_active' => true,
            ]
        );

        // Weekly Links Competition
        Competition::updateOrCreate(
            ['title' => 'Link Master Competition'],
            [
                'description' => 'Shorten the most links this week to win!',
                'type' => 'links',
                'start_date' => Carbon::now()->startOfWeek(),
                'end_date' => Carbon::now()->endOfWeek(),
                'prize_structure' => [
                    ['rank' => 1, 'rank_to' => null, 'points' => 5000],
                    ['rank' => 2, 'rank_to' => null, 'points' => 2500],
                    ['rank' => 3, 'rank_to' => null, 'points' => 1000],
                    ['rank' => 4, 'rank_to' => 10, 'points' => 500],
                ],
                'is_active' => true,
            ]
        );
    }
}
