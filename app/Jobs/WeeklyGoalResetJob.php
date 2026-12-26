<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\UserAchievement;
use App\Models\GamificationGoal;
use Illuminate\Support\Facades\Log;

class WeeklyGoalResetJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('WeeklyGoalResetJob started.');

        $weeklyGoalIds = GamificationGoal::where('category', 'weekly')->pluck('id');

        if ($weeklyGoalIds->isNotEmpty()) {
            UserAchievement::whereIn('goal_id', $weeklyGoalIds)
                ->update([
                    'current_value' => 0,
                    'completed_at' => null,
                ]);
        }

        Log::info('WeeklyGoalResetJob completed.');
    }
}