<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Competition;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CompetitionEndCommand extends Command
{
    protected $signature = 'competition:end';
    protected $description = 'End expired competitions, distribute rewards, and renew weekly competitions';

    public function handle()
    {
        $endedIds = Competition::where('is_active', true)
            ->where('end_date', '<', Carbon::now())
            ->pluck('id');

        $this->info("Found {$endedIds->count()} ended competitions to process.");

        foreach ($endedIds as $compId) {
            DB::transaction(function () use ($compId) {
                $competition = Competition::where('id', $compId)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (!$competition || !$competition->hasEnded()) {
                    return;
                }

                $this->info("Processing: {$competition->title}");

                $rewardsGiven = $competition->distributeRewards();
                $this->info("  - Distributed {$rewardsGiven} rewards");

                $competition->update(['is_active' => false]);
                $this->info("  - Competition marked as inactive");

                // Auto-create next week's recurring competition if this was a weekly competition
                $durationDays = ($competition->start_date && $competition->end_date)
                    ? $competition->start_date->diffInDays($competition->end_date)
                    : 7;

                if ($durationDays <= 10) {
                    $nextStart = Carbon::now()->startOfWeek();
                    $nextEnd = Carbon::now()->endOfWeek();

                    if ($nextEnd->lte(Carbon::now())) {
                        $nextStart = Carbon::now()->addWeek()->startOfWeek();
                        $nextEnd = Carbon::now()->addWeek()->endOfWeek();
                    }

                    $activeReplacementExists = Competition::where('type', $competition->type)
                        ->where('is_active', true)
                        ->where('end_date', '>', Carbon::now())
                        ->exists();

                    if (!$activeReplacementExists) {
                        $nextComp = Competition::create([
                            'title' => $competition->title,
                            'description' => $competition->description,
                            'type' => $competition->type,
                            'start_date' => $nextStart,
                            'end_date' => $nextEnd,
                            'prize_structure' => $competition->prize_structure,
                            'badge_reward_id' => $competition->badge_reward_id,
                            'is_active' => true,
                        ]);
                        $this->info("  - Created next recurring weekly competition #{$nextComp->id} ({$nextComp->title})");
                    }
                }
            });
        }

        $this->info('Competition end processing completed.');

        return Command::SUCCESS;
    }
}
