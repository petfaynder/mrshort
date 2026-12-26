<x-user-dashboard-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-6 shadow-sm">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-xs text-text-light dark:text-text-dark mb-1">
                    <a href="{{ route('user.links.index') }}" class="text-primary hover:underline flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Links
                    </a>
                    <span>•</span>
                    <span>Created {{ $link->created_at?->format('M d, Y H:i') }}</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-heading-light dark:text-heading-dark truncate">{{ $link->title ?: $link->shortLink() }}</h1>
                <p class="text-xs text-text-light dark:text-text-dark truncate mt-1">Destination: <a href="{{ $link->original_url }}" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline">{{ $link->original_url }}</a></p>
            </div>
            <div class="flex items-center gap-2 shrink-0" x-data="{ copied: false }">
                <button type="button"
                    @click="navigator.clipboard.writeText(@js($link->shortLink())); copied = true; setTimeout(() => copied = false, 2000)"
                    class="px-4 py-2 rounded-lg bg-primary text-white text-sm font-semibold hover:bg-blue-600 transition-colors flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                    <span x-text="copied ? 'Copied!' : 'Copy Short Link'">Copy Short Link</span>
                </button>
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-5">
                <p class="text-xs uppercase tracking-wider text-text-light dark:text-text-dark font-semibold">Total Clicks</p>
                <p class="text-2xl font-bold text-heading-light dark:text-heading-dark mt-1">{{ number_format($totalClicks) }}</p>
            </div>
            <div class="bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-5">
                <p class="text-xs uppercase tracking-wider text-text-light dark:text-text-dark font-semibold">Paid Views</p>
                <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-1">{{ number_format($paidClicks) }}</p>
            </div>
            <div class="bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-5">
                <p class="text-xs uppercase tracking-wider text-text-light dark:text-text-dark font-semibold">Unique Visitors</p>
                <p class="text-2xl font-bold text-blue-600 dark:text-blue-400 mt-1">{{ number_format($uniqueIps) }}</p>
            </div>
            <div class="bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-5">
                <p class="text-xs uppercase tracking-wider text-text-light dark:text-text-dark font-semibold">Total Earnings</p>
                <p class="text-2xl font-bold text-amber-600 dark:text-amber-400 mt-1">${{ number_format($totalEarnings, 5) }}</p>
            </div>
        </div>

        {{-- 14-Day Traffic Chart --}}
        <div class="bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-6">
            <h2 class="text-base font-bold text-heading-light dark:text-heading-dark mb-4">Last 14 Days Click Trend</h2>
            <div id="single-link-chart" class="w-full h-64"></div>
        </div>

        {{-- Breakdown Tables --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-6">
                <h3 class="text-sm font-bold text-heading-light dark:text-heading-dark mb-4">Top Countries</h3>
                <div class="space-y-3">
                    @forelse($topCountries as $row)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-heading-light dark:text-heading-dark font-medium">{{ $row->label }}</span>
                            <span class="text-text-light dark:text-text-dark font-semibold">{{ number_format($row->total) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-text-light dark:text-text-dark">No country data yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-6">
                <h3 class="text-sm font-bold text-heading-light dark:text-heading-dark mb-4">Top Referrers</h3>
                <div class="space-y-3">
                    @forelse($topReferrers as $row)
                        <div class="flex items-center justify-between text-sm gap-2">
                            <span class="text-heading-light dark:text-heading-dark font-medium truncate">{{ $row->label }}</span>
                            <span class="text-text-light dark:text-text-dark font-semibold shrink-0">{{ number_format($row->total) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-text-light dark:text-text-dark">No referrer data yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-6">
                <h3 class="text-sm font-bold text-heading-light dark:text-heading-dark mb-4">Devices</h3>
                <div class="space-y-3">
                    @forelse($topDevices as $row)
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-heading-light dark:text-heading-dark font-medium">{{ $row->label }}</span>
                            <span class="text-text-light dark:text-text-dark font-semibold">{{ number_format($row->total) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-text-light dark:text-text-dark">No device data yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const el = document.getElementById('single-link-chart');
            if (!el || typeof ApexCharts === 'undefined') return;
            const isDark = document.documentElement.classList.contains('dark');
            const chart = new ApexCharts(el, {
                chart: { type: 'area', height: 250, toolbar: { show: false }, background: 'transparent' },
                series: [{ name: 'Clicks', data: @json($dailyValues) }],
                xaxis: { categories: @json($dailyLabels), labels: { style: { colors: isDark ? '#9CA3AF' : '#6B7280' } } },
                yaxis: { labels: { style: { colors: isDark ? '#9CA3AF' : '#6B7280' } } },
                colors: ['#3B82F6'],
                stroke: { curve: 'smooth', width: 2.5 },
                dataLabels: { enabled: false },
                grid: { borderColor: isDark ? '#374151' : '#E5E7EB' },
                theme: { mode: isDark ? 'dark' : 'light' }
            });
            chart.render();
        });
    </script>
    @endpush
</x-user-dashboard-layout>
