<?php

namespace App\Filament\Widgets;

use App\Models\BlogPost;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Schema;

class SystemHealthWidget extends Widget
{
    protected static string $view = 'filament.widgets.system-health-widget';

    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = [
        'md' => 2,
        'xl' => 1,
    ];

    protected function resolvePendingJobsCount(): int
    {
        $queueDriver = (string) config('queue.default');

        if ($queueDriver === 'redis') {
            try {
                $redisConn = (string) config('queue.connections.redis.connection', 'default');
                $defaultQueue = (string) config('queue.connections.redis.queue', 'default');
                $queues = array_values(array_unique(array_filter(['high', $defaultQueue, 'default', 'low'])));

                $total = 0;
                $conn = Redis::connection($redisConn);
                foreach ($queues as $queueName) {
                    $total += (int) $conn->llen("queues:{$queueName}");
                }

                return $total;
            } catch (\Throwable) {
                // Fall back to database table check below if Redis connection cannot be queried
            }
        }

        return Schema::hasTable('jobs') ? (int) DB::table('jobs')->count() : 0;
    }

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

        $pendingJobs = $this->resolvePendingJobsCount();
        $failedJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $lastBlog = Schema::hasTable('blog_posts')
            ? BlogPost::published()->latest('published_at')->first(['title', 'published_at'])
            : null;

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
