<?php

namespace App\Filament\Widgets;

use App\Models\BlogPost;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemHealthWidget extends Widget
{
    protected static string $view = 'filament.widgets.system-health-widget';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = [
        'md' => 2,
        'xl' => 1,
    ];

    protected function getViewData(): array
    {
        $heartbeat = Cache::get('scheduler:last_heartbeat');
        $schedulerHealthy = false;
        $schedulerLabel = 'Sinyal yok';

        if ($heartbeat) {
            try {
                $dt = \Carbon\Carbon::parse($heartbeat);
                $schedulerHealthy = $dt->gt(now()->subMinutes(5));
                $schedulerLabel = $dt->diffForHumans();
            } catch (\Throwable) {
                $schedulerLabel = 'Geçersiz tarih';
            }
        }

        $pendingJobs = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
        $failedJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $lastBlog = BlogPost::published()->latest('published_at')->first(['title', 'published_at']);

        return [
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
            'cacheDriver' => config('cache.default'),
            'queueDriver' => config('queue.default'),
            'schedulerHealthy' => $schedulerHealthy,
            'schedulerLabel' => $schedulerLabel,
            'pendingJobs' => $pendingJobs,
            'failedJobs' => $failedJobs,
            'seoAutopilotEnabled' => (bool) setting('seo_autopilot_enabled', config('seo.autopilot.enabled', false)),
            'lastBlogTitle' => $lastBlog?->title,
            'lastBlogAt' => $lastBlog?->published_at?->diffForHumans(),
        ];
    }
}
