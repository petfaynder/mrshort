<x-filament-widgets::widget>
    <x-filament::section heading="Sistem & Otonom Altyapı Sağlığı" icon="heroicon-o-cpu-chip">
        <div class="space-y-3 text-sm">
            <div class="flex items-center justify-between py-1.5 border-b border-gray-200/60 dark:border-white/5">
                <span class="text-gray-500 dark:text-gray-400">Cron / Scheduler</span>
                <span class="inline-flex items-center gap-1.5 font-medium {{ $schedulerHealthy ? 'text-emerald-500' : 'text-amber-500' }}">
                    <span class="h-2 w-2 rounded-full {{ $schedulerHealthy ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500' }}"></span>
                    {{ $schedulerHealthy ? 'Aktif (' . $schedulerLabel . ')' : $schedulerLabel }}
                </span>
            </div>

            <div class="flex items-center justify-between py-1.5 border-b border-gray-200/60 dark:border-white/5">
                <span class="text-gray-500 dark:text-gray-400">Kuyruk (Queue)</span>
                <span class="font-mono text-xs">
                    <span class="text-sky-500">{{ $pendingJobs }} bekleyen</span>
                    <span class="mx-1 text-gray-500">/</span>
                    <span class="{{ $failedJobs > 0 ? 'text-rose-500 font-semibold' : 'text-emerald-500' }}">{{ $failedJobs }} hatalı</span>
                </span>
            </div>

            <div class="flex items-center justify-between py-1.5 border-b border-gray-200/60 dark:border-white/5">
                <span class="text-gray-500 dark:text-gray-400">Runtime</span>
                <span class="font-mono text-xs text-gray-700 dark:text-gray-300">
                    PHP {{ $phpVersion }} • Laravel {{ $laravelVersion }}
                </span>
            </div>

            <div class="flex items-center justify-between py-1.5 border-b border-gray-200/60 dark:border-white/5">
                <span class="text-gray-500 dark:text-gray-400">Sürücüler</span>
                <span class="font-mono text-xs text-gray-700 dark:text-gray-300">
                    cache:{{ $cacheDriver }} • queue:{{ $queueDriver }}
                </span>
            </div>

            <div class="flex items-center justify-between py-1.5">
                <span class="text-gray-500 dark:text-gray-400">SEO Otonom Blog</span>
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold px-2 py-0.5 rounded-full {{ $seoAutopilotEnabled ? 'bg-emerald-500/15 text-emerald-400' : 'bg-gray-500/15 text-gray-400' }}">
                    {{ $seoAutopilotEnabled ? 'OTOMATİK AKTİF' : 'BEKLEMEDE' }}
                </span>
            </div>

            @if($lastBlogTitle)
                <div class="pt-2 mt-1 border-t border-gray-200/60 dark:border-white/5">
                    <p class="text-xs text-gray-400">Son Yayınlanan Blog ({{ $lastBlogAt }})</p>
                    <p class="text-xs font-medium text-gray-700 dark:text-gray-200 truncate mt-0.5">{{ $lastBlogTitle }}</p>
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
