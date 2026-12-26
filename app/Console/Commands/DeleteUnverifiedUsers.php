<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class DeleteUnverifiedUsers extends Command
{
    protected $signature = 'users:delete-unverified';
    protected $description = 'Delete users who have not verified their email for X months (configured in site settings)';

    public function handle()
    {
        $months = (int) setting('delete_unverified_users_months', 0);

        if ($months <= 0) {
            $this->info('Unverified user deletion is disabled (set to 0 months).');
            return 0;
        }

        $cutoffDate = now()->subMonths($months);

        $query = User::whereNull('email_verified_at')
            ->whereNull('google_id')
            ->where('created_at', '<', $cutoffDate)
            ->where('is_admin', false)
            ->where(function ($q) {
                $q->whereNull('link_earnings')
                    ->orWhere('link_earnings', '<=', 0);
            });

        if (Schema::hasColumn('users', 'referral_earnings')) {
            $query->where(function ($q) {
                $q->whereNull('referral_earnings')
                    ->orWhere('referral_earnings', '<=', 0);
            });
        }

        $deletedCount = 0;

        $query->chunkById(200, function ($users) use (&$deletedCount) {
            foreach ($users as $user) {
                $user->delete();
                $deletedCount++;
            }
        });

        if ($deletedCount > 0) {
            $this->info("Deleted {$deletedCount} unverified users (not verified for {$months} months).");
        } else {
            $this->info('No unverified users found to delete.');
        }

        return 0;
    }
}
