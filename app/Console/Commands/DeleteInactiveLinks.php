<?php

namespace App\Console\Commands;

use App\Models\Link;
use Illuminate\Console\Command;

class DeleteInactiveLinks extends Command
{
    protected $signature = 'links:delete-inactive';
    protected $description = 'Delete links that have not received clicks for X months (configured in site settings)';

    public function handle()
    {
        $months = (int) setting('delete_inactive_links_months', 0);

        if ($months <= 0) {
            $this->info('Inactive link deletion is disabled (set to 0 months).');
            return 0;
        }

        $cutoffDate = now()->subMonths($months);

        // Links created before cutoff that have zero clicks since cutoff (ONLY_FULL_GROUP_BY safe)
        $query = Link::where('created_at', '<', $cutoffDate)
            ->whereDoesntHave('clicks', fn ($q) => $q->where('created_at', '>=', $cutoffDate));

        $deletedCount = 0;

        $query->chunkById(200, function ($links) use (&$deletedCount) {
            $ids = $links->pluck('id')->all();
            if (!empty($ids)) {
                $deletedCount += Link::whereIn('id', $ids)->delete();
            }
        });

        if ($deletedCount > 0) {
            $this->info("Deleted {$deletedCount} inactive links (no clicks for {$months} months).");
        } else {
            $this->info('No inactive links found to delete.');
        }

        return 0;
    }
}
