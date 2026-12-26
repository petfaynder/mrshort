<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\VipLevel;
use App\Models\UserVipHistory;
use Carbon\Carbon;

class VipMonthlyResetCommand extends Command
{
    protected $signature = 'vip:monthly-reset';
    protected $description = 'Reset VIP levels monthly based on earnings';

    public function handle()
    {
        $this->info('Starting monthly VIP reset...');

        $previousMonth = Carbon::now()->subMonth()->format('Y-m');
        $bronzeLevel = VipLevel::where('name', 'Bronze')->first() ?? VipLevel::where('order', 1)->first();
        $silverLevel = VipLevel::where('name', 'Silver')->first();
        $processedCount = 0;

        User::with('vipLevel')
            ->where(function ($query) {
                $query->where('monthly_earnings', '>', 0)
                    ->orWhereNotNull('vip_level_id');
            })
            ->chunkById(200, function ($users) use ($previousMonth, $bronzeLevel, $silverLevel, &$processedCount) {
                foreach ($users as $user) {
                    $monthlyEarnings = (float) ($user->monthly_earnings ?? 0);
                    $earnedLevel = VipLevel::getByEarnings($monthlyEarnings);

                    $effectiveLastMonthLevel = $earnedLevel;
                    if ($user->vipLevel && (!$earnedLevel || $user->vipLevel->order > $earnedLevel->order)) {
                        $effectiveLastMonthLevel = $user->vipLevel;
                    }

                    if ($monthlyEarnings > 0 || $effectiveLastMonthLevel) {
                        UserVipHistory::updateOrCreate(
                            ['user_id' => $user->id, 'month' => $previousMonth],
                            [
                                'earnings' => $monthlyEarnings,
                                'vip_level_id' => $effectiveLastMonthLevel?->id,
                            ]
                        );
                    }

                    // Determine carryover starting VIP level based on last month's earned level:
                    // Diamond -> Silver, Platinum -> Bronze, else Bronze (order 1)
                    $newLevel = $bronzeLevel;
                    if ($earnedLevel) {
                        if ($earnedLevel->name === 'Diamond' && $silverLevel) {
                            $newLevel = $silverLevel;
                        } elseif ($earnedLevel->name === 'Platinum' && $bronzeLevel) {
                            $newLevel = $bronzeLevel;
                        }
                    }

                    $user->monthly_earnings = 0;
                    $user->vip_level_id = $newLevel?->id;
                    $user->save();
                    $processedCount++;
                }
            });

        $this->info("Processed {$processedCount} users.");
        $this->info('Monthly VIP reset completed.');

        return Command::SUCCESS;
    }
}
