@php
    $shortUrl = $link->shortLink();
    $qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=10&data=' . urlencode($shortUrl);

    $rawLabels = collect($topCountries)->pluck('label')->filter()->map(fn ($v) => trim((string) $v))->values();
    $twoLetterCodes = $rawLabels->filter(fn ($v) => preg_match('/^[A-Za-z]{2}$/', $v))->map(fn ($v) => strtoupper($v))->unique()->values()->all();
    $fullNames = $rawLabels->filter(fn ($v) => !preg_match('/^[A-Za-z]{2}$/', $v))->unique()->values()->all();

    $dbNamesByIso = [];
    $dbIsoByName = [];
    try {
        if (!empty($twoLetterCodes)) {
            $dbNamesByIso = \App\Models\Country::whereIn('iso_code', $twoLetterCodes)->pluck('name', 'iso_code')->toArray();
        }
        if (!empty($fullNames)) {
            $dbIsoByName = \App\Models\Country::whereIn('name', $fullNames)->pluck('iso_code', 'name')->toArray();
        }
    } catch (\Throwable $e) {}

    $isoFallbackNames = [
        'US' => 'United States', 'GB' => 'United Kingdom', 'TR' => 'Turkey', 'DE' => 'Germany',
        'IN' => 'India', 'BR' => 'Brazil', 'FR' => 'France', 'CA' => 'Canada', 'ID' => 'Indonesia',
        'PH' => 'Philippines', 'VN' => 'Vietnam', 'MX' => 'Mexico', 'ES' => 'Spain', 'IT' => 'Italy',
        'RU' => 'Russia', 'NL' => 'Netherlands', 'PL' => 'Poland', 'AU' => 'Australia', 'PK' => 'Pakistan',
        'BD' => 'Bangladesh', 'EG' => 'Egypt', 'NG' => 'Nigeria', 'AR' => 'Argentina', 'CO' => 'Colombia',
        'SA' => 'Saudi Arabia', 'AE' => 'United Arab Emirates', 'JP' => 'Japan', 'KR' => 'South Korea',
        'MY' => 'Malaysia', 'TH' => 'Thailand', 'UA' => 'Ukraine', 'RO' => 'Romania', 'ZA' => 'South Africa',
        'AZ' => 'Azerbaijan', 'SE' => 'Sweden', 'CH' => 'Switzerland', 'BE' => 'Belgium', 'AT' => 'Austria',
    ];
@endphp
<x-user-dashboard-layout>
    <div class="space-y-6"
         x-data="{
            copied: false,
            qrModalOpen: false,
            qrCopied: false,
            downloadingQr: false,
            shortUrl: @js($shortUrl),
            qrUrl: @js($qrImageUrl),
            copyShortLink(fromQr = false) {
                window.copyTextToClipboard(this.shortUrl, 'Short link copied to clipboard!');
                if (fromQr) {
                    this.qrCopied = true;
                    setTimeout(() => this.qrCopied = false, 2000);
                } else {
                    this.copied = true;
                    setTimeout(() => this.copied = false, 2000);
                }
            },
            async downloadQr() {
                this.downloadingQr = true;
                try {
                    const res = await fetch(this.qrUrl);
                    const blob = await res.blob();
                    const blobUrl = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = blobUrl;
                    a.download = 'qr-{{ $link->code }}.png';
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    URL.revokeObjectURL(blobUrl);
                    window.showToast('QR code downloaded!', 'success');
                } catch (e) {
                    window.open(this.qrUrl, '_blank');
                } finally {
                    this.downloadingQr = false;
                }
            }
         }"
         @keydown.escape.window="qrModalOpen = false">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-6 shadow-sm">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-xs text-text-light dark:text-text-dark mb-1">
                    <a href="{{ route('user.links.index') }}" class="text-primary hover:underline flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Links
                    </a>
                    <span>•</span>
                    <span>Created {{ $link->created_at?->format('M d, Y H:i') }}</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-heading-light dark:text-heading-dark truncate">{{ $link->title ?: $shortUrl }}</h1>
                <p class="text-xs text-text-light dark:text-text-dark truncate mt-1">
                    Short URL: <a href="{{ $shortUrl }}" target="_blank" rel="noopener noreferrer" class="text-primary font-semibold hover:underline">{{ $shortUrl }}</a>
                    <span class="mx-1.5">•</span>
                    Destination: <a href="{{ $link->original_url }}" target="_blank" rel="noopener noreferrer" class="text-primary hover:underline">{{ $link->original_url }}</a>
                </p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                    @click="qrModalOpen = true"
                    class="px-3.5 py-2 rounded-lg border border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark text-heading-light dark:text-heading-dark text-sm font-semibold hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base">qr_code_2</span>
                    <span>QR Code</span>
                </button>
                <button type="button"
                    @click="copyShortLink(false)"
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
                        @php
                            $rawLabel = trim((string) ($row->label ?? ''));
                            $isoCode = null;
                            $countryName = 'Unknown';
                            if (preg_match('/^[A-Za-z]{2}$/', $rawLabel)) {
                                $isoCode = strtoupper($rawLabel);
                                $countryName = $dbNamesByIso[$isoCode]
                                    ?? ((class_exists(\Locale::class) ? \Locale::getDisplayRegion('-' . $isoCode, 'en') : null) ?: null)
                                    ?? ($isoFallbackNames[$isoCode] ?? $isoCode);
                                if (strtoupper($countryName) === $isoCode && isset($isoFallbackNames[$isoCode])) {
                                    $countryName = $isoFallbackNames[$isoCode];
                                }
                            } elseif ($rawLabel !== '' && strtolower($rawLabel) !== 'unknown') {
                                $countryName = $rawLabel;
                                $isoCode = isset($dbIsoByName[$rawLabel]) ? strtoupper($dbIsoByName[$rawLabel]) : null;
                            }
                        @endphp
                        <div class="flex items-center justify-between text-sm gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                @if($isoCode && strlen($isoCode) === 2)
                                    <span class="fi fi-{{ strtolower($isoCode) }} rounded-sm shrink-0"></span>
                                @else
                                    <span class="material-symbols-outlined text-base text-gray-400 shrink-0">public</span>
                                @endif
                                <span class="text-heading-light dark:text-heading-dark font-medium truncate">{{ $countryName }}</span>
                            </div>
                            <span class="text-text-light dark:text-text-dark font-semibold shrink-0">{{ number_format($row->total) }}</span>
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
                            <span class="text-heading-light dark:text-heading-dark font-medium truncate">{{ $row->label ?: 'Direct / Unknown' }}</span>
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
                            <span class="text-heading-light dark:text-heading-dark font-medium">{{ $row->label ?: 'Unknown' }}</span>
                            <span class="text-text-light dark:text-text-dark font-semibold">{{ number_format($row->total) }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-text-light dark:text-text-dark">No device data yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- QR Code Modal --}}
        <div x-cloak
             x-show="qrModalOpen"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
            <div @click.away="qrModalOpen = false"
                 class="w-full max-w-sm rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                    <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-primary">qr_code_2</span>
                        <span>Link QR Code</span>
                    </h3>
                    <button type="button" @click="qrModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>
                <div class="p-6 flex flex-col items-center text-center space-y-4">
                    <div class="p-3 bg-white rounded-xl border border-gray-200 shadow-inner">
                        <img :src="qrUrl" alt="QR Code" width="220" height="220" class="w-[220px] h-[220px] object-contain">
                    </div>
                    <p class="text-xs font-mono text-primary break-all bg-blue-50 dark:bg-blue-950/40 px-3 py-1.5 rounded-lg w-full" x-text="shortUrl"></p>
                    <div class="flex w-full gap-2.5">
                        <button type="button"
                                @click="copyShortLink(true)"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 text-xs font-semibold transition-colors">
                            <span class="material-symbols-outlined text-sm" x-text="qrCopied ? 'check' : 'content_copy'"></span>
                            <span x-text="qrCopied ? 'Copied!' : 'Copy URL'"></span>
                        </button>
                        <button type="button"
                                @click="downloadQr()"
                                :disabled="downloadingQr"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-primary hover:bg-blue-600 text-white text-xs font-semibold transition-colors disabled:opacity-60">
                            <span class="material-symbols-outlined text-sm">download</span>
                            <span x-text="downloadingQr ? 'Saving...' : 'Download PNG'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const el = document.getElementById('single-link-chart');
            if (!el || typeof ApexCharts === 'undefined') return;
            let chart = null;

            function mountSingleChart() {
                if (chart) {
                    chart.destroy();
                }
                const isDark = document.documentElement.classList.contains('dark');
                chart = new ApexCharts(el, {
                    chart: { type: 'area', height: 250, toolbar: { show: false }, background: 'transparent' },
                    series: [{ name: 'Clicks', data: @json($dailyValues).map(v => Number(v || 0)) }],
                    xaxis: { categories: @json($dailyLabels), labels: { style: { colors: isDark ? '#9CA3AF' : '#6B7280' } } },
                    yaxis: { labels: { style: { colors: isDark ? '#9CA3AF' : '#6B7280' }, formatter: v => Math.round(Number(v || 0)) } },
                    colors: ['#3B82F6'],
                    stroke: { curve: 'smooth', width: 2.5 },
                    dataLabels: { enabled: false },
                    grid: { borderColor: isDark ? '#374151' : '#E5E7EB' },
                    theme: { mode: isDark ? 'dark' : 'light' }
                });
                chart.render();
            }

            mountSingleChart();
            window.addEventListener('theme-changed', mountSingleChart);
        });
    </script>
    @endpush
</x-user-dashboard-layout>
