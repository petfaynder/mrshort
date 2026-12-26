<?php

namespace App\Console\Commands;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class AutoBanDeactivatedUsers extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'users:auto-ban-deactivated';

    /**
     * The console command description.
     */
    protected $description = 'Permanently ban users who have been deactivated for more than 30 days';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $thirtyDaysAgo = Carbon::now()->subDays(30);
        $count = 0;

        User::where('status', 'deactivated')
            ->whereNotNull('deactivated_at')
            ->where('deactivated_at', '<', $thirtyDaysAgo)
            ->chunkById(200, function ($users) use (&$count) {
                foreach ($users as $user) {
                    $reason = trim((string) $user->deactivation_reason);
                    $suffix = '[Auto-banned after 30 days of deactivation]';
                    if (!str_contains($reason, $suffix)) {
                        $reason = trim($reason . ' ' . $suffix);
                    }

                    $user->update([
                        'status' => 'banned',
                        'deactivation_reason' => $reason,
                    ]);
                    $count++;

                    $this->info("Banned user: {$user->email}");
                }
            });

        $this->info("Total users banned: {$count}");

        return Command::SUCCESS;
    }
}
