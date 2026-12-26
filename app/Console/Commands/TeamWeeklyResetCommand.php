<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Team;
use Illuminate\Support\Facades\DB;

class TeamWeeklyResetCommand extends Command
{
    protected $signature = 'team:weekly-reset';
    protected $description = 'Reset weekly team points and distribute rewards';

    public function handle()
    {
        $this->info('Starting weekly team reset...');

        $resetCount = DB::transaction(function () {
            $topTeams = Team::with('members.user')
                ->where('is_active', true)
                ->where('weekly_points', '>', 0)
                ->orderByDesc('weekly_points')
                ->limit(3)
                ->get();

            $rewards = [
                0 => 1000, // 1st place
                1 => 500,  // 2nd place
                2 => 250,  // 3rd place
            ];

            foreach ($topTeams as $index => $team) {
                $rewardPoints = $rewards[$index] ?? 0;

                if ($rewardPoints > 0) {
                    $rank = $index + 1;
                    $this->info("Rewarding team '{$team->name}' (Rank #{$rank}): {$rewardPoints} points to each member");

                    foreach ($team->members as $member) {
                        $member->user?->increment('gamification_points', $rewardPoints);
                    }
                }
            }

            return Team::where('weekly_points', '>', 0)->update(['weekly_points' => 0]);
        });

        $this->info("Reset weekly points for {$resetCount} teams.");
        $this->info('Weekly team reset completed.');

        return Command::SUCCESS;
    }
}
