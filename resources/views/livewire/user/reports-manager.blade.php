<div>
    <main class="flex-1 mt-2">
        {{-- Header & Date Range Controls --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:flex-wrap sm:items-end sm:justify-between">
            <div class="flex flex-col gap-1">
                <h1 class="text-slate-900 dark:text-white text-2xl sm:text-3xl font-black leading-tight tracking-[-0.033em]">Detailed Reports</h1>
                <p class="text-slate-500 dark:text-slate-400 text-sm sm:text-base font-normal leading-normal">Analyze combined traffic, geography, devices, and earnings across all your links.</p>
            </div>
            <div class="flex flex-col sm:flex-row sm:flex-wrap items-stretch sm:items-center gap-3">
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-medium text-slate-500 dark:text-slate-400" for="start-date">Start Date</label>
                    <input wire:model.live="startDate" class="form-input w-full rounded-lg text-slate-900 dark:text-white focus:outline-0 focus:ring-2 focus:ring-primary/50 border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 h-10 placeholder:text-slate-400 px-4 text-sm font-normal" id="start-date" type="date"/>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-medium text-slate-500 dark:text-slate-400" for="end-date">End Date</label>
                    <input wire:model.live="endDate" class="form-input w-full rounded-lg text-slate-900 dark:text-white focus:outline-0 focus:ring-2 focus:ring-primary/50 border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 h-10 placeholder:text-slate-400 px-4 text-sm font-normal" id="end-date" type="date"/>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-medium text-slate-500 dark:text-slate-400" for="quick-select">Quick Select</label>
                    <select wire:model.live="selectedPreset" class="form-select w-full rounded-lg text-slate-900 dark:text-white focus:outline-0 focus:ring-2 focus:ring-primary/50 border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 h-10 px-3 text-sm font-normal" id="quick-select">
                        <option value="last_7_days">Last 7 Days</option>
                        <option value="last_30_days">Last 30 Days</option>
                        <option value="last_90_days">Last 3 Months</option>
                        <option value="last_365_days">Last 1 Year</option>
                        <option value="all_time">All Time</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- KPI SUMMARY CARDS                                               --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-6">
            <div class="bg-white dark:bg-slate-900/80 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-blue-50 dark:bg-blue-900/30 text-primary flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">ads_click</span>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Clicks</p>
                    <p class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">{{ number_format($totalClicks) }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900/80 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">payments</span>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Total Earnings</p>
                    <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">${{ $totalEarnings >= 0.01 ? number_format($totalEarnings, 2) : number_format($totalEarnings, 5) }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900/80 rounded-xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-2xl">monitoring</span>
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Avg CPM</p>
                    <p class="text-2xl font-bold text-slate-900 dark:text-white mt-0.5">${{ number_format($avgCpm, 2) }}</p>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- GEOGRAPHIC DENSITY MAP                                          --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="mt-6 bg-white dark:bg-slate-900/80 rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
            <div class="p-4 flex flex-wrap justify-between items-center gap-4 border-b border-slate-200 dark:border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-cyan-500/20 to-blue-600/20 flex items-center justify-center">
                        <span class="material-symbols-outlined text-primary !text-lg">public</span>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Geographic Density Map</h3>
                </div>
                <div class="flex items-center gap-3 text-sm text-slate-500 dark:text-slate-400">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-medium uppercase tracking-wider">Low</span>
                        <div class="h-2.5 w-32 sm:w-36 rounded-full overflow-hidden" style="background: linear-gradient(to right, #0d253f, #0f3d5c, #0e5f7a, #008b9e, #00b8c4, #00f2ff);"></div>
                        <span class="text-xs font-medium uppercase tracking-wider">High</span>
                    </div>
                    <div class="w-px h-5 bg-slate-200 dark:bg-slate-700"></div>
                    <button wire:click="exportCsv('countries')" wire:loading.attr="disabled" class="flex items-center gap-1.5 font-medium text-slate-600 dark:text-slate-300 hover:text-primary dark:hover:text-white transition-colors disabled:opacity-50 disabled:cursor-not-allowed" title="Export Countries CSV">
                        <span wire:loading.remove wire:target="exportCsv('countries')" class="material-symbols-outlined !text-base">download</span>
                        <span wire:loading wire:target="exportCsv('countries')" class="material-symbols-outlined !text-base animate-spin">progress_activity</span>
                    </button>
                </div>
            </div>
            <div wire:ignore class="relative" style="background: radial-gradient(ellipse at 50% 50%, #0d1f2d 0%, #080f16 100%);">
                <div id="user-reports-worldmap" style="width: 100%; height: 300px;" class="sm:!h-[400px] lg:!h-[520px]"></div>
                @if(empty($clicksByCountryChartData['labels']) || count($clicksByCountryChartData['labels']) === 0)
                <div id="map-no-data-overlay" class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none z-10" style="background: rgba(8,15,22,0.6); backdrop-filter: blur(2px);">
                    <span class="material-symbols-outlined !text-5xl text-slate-500 mb-3">explore_off</span>
                    <p class="text-slate-300 text-sm font-medium">No geographic data available yet</p>
                    <p class="text-slate-400 text-xs mt-1">Clicks from different countries will appear here</p>
                </div>
                @endif
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- DEVICE / OS / BROWSER BREAKDOWN                                 --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mt-6">
            <div class="bg-white dark:bg-slate-900/80 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs">
                <div class="p-4 flex justify-between items-center border-b border-slate-200 dark:border-slate-800">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Device Types</h3>
                    <button wire:click="exportCsv('device_types')" wire:loading.attr="disabled" class="flex items-center gap-2 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-primary dark:hover:text-white disabled:opacity-50" title="Export CSV">
                        <span wire:loading.remove wire:target="exportCsv('device_types')" class="material-symbols-outlined !text-base">download</span>
                        <span wire:loading wire:target="exportCsv('device_types')" class="material-symbols-outlined !text-base animate-spin">progress_activity</span>
                    </button>
                </div>
                <ul class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse($clicksByDeviceType as $device)
                        <li class="p-4 flex justify-between items-center">
                            <div class="flex items-center gap-3">
                                <span class="material-symbols-outlined text-primary">
                                    @if(($device['device_type'] ?? '') === 'Mobile') smartphone
                                    @elseif(($device['device_type'] ?? '') === 'Desktop') desktop_windows
                                    @elseif(($device['device_type'] ?? '') === 'Tablet') tablet_mac
                                    @else devices @endif
                                </span>
                                <span class="text-sm font-medium text-slate-900 dark:text-white">{{ $device['device_type'] ?: 'Other' }}</span>
                            </div>
                            <span class="text-sm font-semibold text-slate-600 dark:text-slate-300">{{ number_format($device['total']) }}</span>
                        </li>
                    @empty
                        <li class="p-6 text-center text-sm text-slate-500 dark:text-slate-400">No device data for this period.</li>
                    @endforelse
                </ul>
            </div>

            <div class="bg-white dark:bg-slate-900/80 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs">
                <div class="p-4 flex justify-between items-center border-b border-slate-200 dark:border-slate-800">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Operating Systems</h3>
                    <button wire:click="exportCsv('operating_systems')" wire:loading.attr="disabled" class="flex items-center gap-2 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-primary dark:hover:text-white disabled:opacity-50" title="Export CSV">
                        <span wire:loading.remove wire:target="exportCsv('operating_systems')" class="material-symbols-outlined !text-base">download</span>
                        <span wire:loading wire:target="exportCsv('operating_systems')" class="material-symbols-outlined !text-base animate-spin">progress_activity</span>
                    </button>
                </div>
                <ul class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse($clicksByOs as $os)
                        <li class="p-4 flex justify-between items-center">
                            <span class="text-sm font-medium text-slate-900 dark:text-white">{{ $os['os'] ?: 'Unknown' }}</span>
                            <span class="text-sm font-semibold text-slate-600 dark:text-slate-300">{{ number_format($os['total']) }}</span>
                        </li>
                    @empty
                        <li class="p-6 text-center text-sm text-slate-500 dark:text-slate-400">No operating system data for this period.</li>
                    @endforelse
                </ul>
            </div>

            <div class="bg-white dark:bg-slate-900/80 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs">
                <div class="p-4 flex justify-between items-center border-b border-slate-200 dark:border-slate-800">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Browsers</h3>
                    <button wire:click="exportCsv('browsers')" wire:loading.attr="disabled" class="flex items-center gap-2 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-primary dark:hover:text-white disabled:opacity-50" title="Export CSV">
                        <span wire:loading.remove wire:target="exportCsv('browsers')" class="material-symbols-outlined !text-base">download</span>
                        <span wire:loading wire:target="exportCsv('browsers')" class="material-symbols-outlined !text-base animate-spin">progress_activity</span>
                    </button>
                </div>
                <ul class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse($clicksByBrowser as $browser)
                        <li class="p-4 flex justify-between items-center">
                            <span class="text-sm font-medium text-slate-900 dark:text-white">{{ $browser['browser'] ?: 'Unknown' }}</span>
                            <span class="text-sm font-semibold text-slate-600 dark:text-slate-300">{{ number_format($browser['total']) }}</span>
                        </li>
                    @empty
                        <li class="p-6 text-center text-sm text-slate-500 dark:text-slate-400">No browser data for this period.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- REFERRERS / TOP COUNTRIES                                       --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-slate-900/80 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs">
                <div class="p-4 flex justify-between items-center border-b border-slate-200 dark:border-slate-800">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Referring Domains</h3>
                    <button wire:click="exportCsv('referrers')" wire:loading.attr="disabled" class="flex items-center gap-2 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-primary dark:hover:text-white disabled:opacity-50" title="Export CSV">
                        <span wire:loading.remove wire:target="exportCsv('referrers')" class="material-symbols-outlined !text-base">download</span>
                        <span wire:loading wire:target="exportCsv('referrers')" class="material-symbols-outlined !text-base animate-spin">progress_activity</span>
                    </button>
                </div>
                <ul class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse(array_slice($clicksByReferrer, 0, 8) as $referrer)
                        <li class="p-4 flex justify-between items-center gap-3">
                            <span class="text-sm font-medium text-slate-900 dark:text-white truncate">{{ $referrer['referrer'] ?: 'Direct / Unknown' }}</span>
                            <span class="text-sm font-semibold text-slate-600 dark:text-slate-300 shrink-0">{{ number_format($referrer['total']) }}</span>
                        </li>
                    @empty
                        <li class="p-6 text-center text-sm text-slate-500 dark:text-slate-400">No referrer data for this period.</li>
                    @endforelse
                </ul>
            </div>

            <div class="bg-white dark:bg-slate-900/80 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs">
                <div class="p-4 flex justify-between items-center border-b border-slate-200 dark:border-slate-800">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Top Clicked Countries</h3>
                    <button wire:click="exportCsv('countries_table')" wire:loading.attr="disabled" class="flex items-center gap-2 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-primary dark:hover:text-white disabled:opacity-50" title="Export CSV">
                        <span wire:loading.remove wire:target="exportCsv('countries_table')" class="material-symbols-outlined !text-base">download</span>
                        <span wire:loading wire:target="exportCsv('countries_table')" class="material-symbols-outlined !text-base animate-spin">progress_activity</span>
                    </button>
                </div>
                <ul class="divide-y divide-slate-200 dark:divide-slate-800">
                    @forelse(array_slice($clicksByCountryList, 0, 8) as $country)
                        <li class="p-4 flex justify-between items-center gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                @if(!empty($country['iso_code']) && strlen($country['iso_code']) === 2)
                                    <span class="fi fi-{{ strtolower($country['iso_code']) }} rounded-sm shrink-0"></span>
                                @else
                                    <span class="material-symbols-outlined text-base text-slate-400 shrink-0">public</span>
                                @endif
                                <span class="text-sm font-medium text-slate-900 dark:text-white truncate">{{ $country['name'] ?? 'Unknown' }}</span>
                                @if(!empty($country['iso_code']))
                                    <span class="text-xs text-slate-400 dark:text-slate-500 shrink-0">({{ $country['iso_code'] }})</span>
                                @endif
                            </div>
                            <span class="text-sm font-semibold text-slate-600 dark:text-slate-300 shrink-0">{{ number_format($country['total']) }}</span>
                        </li>
                    @empty
                        <li class="p-6 text-center text-sm text-slate-500 dark:text-slate-400">No country data for this period.</li>
                    @endforelse
                </ul>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- HUMAN / BOT CLICKS                                              --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white dark:bg-slate-900/80 rounded-xl border border-slate-200 dark:border-slate-800 md:col-span-2 p-6 flex flex-col justify-between shadow-xs">
                <div class="flex justify-between items-start">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Human Clicks</h3>
                    <button wire:click="exportCsv('bot_status')" wire:loading.attr="disabled" class="flex items-center gap-2 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-primary dark:hover:text-white disabled:opacity-50" title="Export CSV">
                        <span wire:loading.remove wire:target="exportCsv('bot_status')" class="material-symbols-outlined !text-base">download</span>
                        <span wire:loading wire:target="exportCsv('bot_status')" class="material-symbols-outlined !text-base animate-spin">progress_activity</span>
                    </button>
                </div>
                <div class="mt-4 flex-1 flex flex-col items-center justify-center text-center py-2">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined !text-5xl text-primary">verified_user</span>
                        <div>
                            @php
                                $humanClicks = collect($clicksByBotStatus)->where('is_bot', false)->first()['total'] ?? 0;
                            @endphp
                            <p class="text-4xl sm:text-5xl font-bold text-slate-900 dark:text-white">{{ number_format($humanClicks) }}</p>
                            <p class="text-sm text-slate-500 dark:text-slate-400">verified real user clicks</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-slate-900/80 rounded-xl border border-slate-200 dark:border-slate-800 p-6 flex flex-col justify-between shadow-xs">
                <div>
                    <div class="flex justify-between items-start">
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">Bot Clicks</h3>
                        <button wire:click="exportCsv('bot_status')" class="flex items-center gap-2 text-sm font-medium text-slate-500 dark:text-slate-400 hover:text-primary dark:hover:text-white" title="Export CSV">
                            <span class="material-symbols-outlined !text-base">download</span>
                        </button>
                    </div>
                    @php
                        $botClicks = collect($clicksByBotStatus)->where('is_bot', true)->first()['total'] ?? 0;
                        $totalBotAndHuman = $humanClicks + $botClicks;
                        $botPercentage = $totalBotAndHuman > 0 ? ($botClicks / $totalBotAndHuman) * 100 : 0;
                    @endphp
                    <p class="text-4xl sm:text-5xl font-bold text-red-500 mt-2">{{ number_format($botClicks) }}</p>
                    <p class="text-sm text-slate-500 dark:text-slate-400">filtered automated clicks</p>
                </div>
                <div class="mt-4 flex items-center gap-4">
                    <span class="material-symbols-outlined text-red-500 !text-4xl">smart_toy</span>
                    <div class="w-full">
                        <p class="text-sm text-slate-600 dark:text-slate-300">{{ number_format($botPercentage, 1) }}% of total traffic</p>
                        <div class="mt-1 h-2 w-full rounded-full bg-slate-200 dark:bg-slate-700">
                            <div class="h-2 rounded-full bg-red-500" style="width: {{ $botPercentage }}%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════════ --}}
        {{-- CLICKS BY LINKS TABLE                                           --}}
        {{-- ═══════════════════════════════════════════════════════════════ --}}
        <div class="mt-6 bg-white dark:bg-slate-900/80 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs overflow-hidden">
            <div class="p-4 flex justify-between items-center border-b border-slate-200 dark:border-slate-800">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white">Performance by Link</h3>
                <button wire:click="exportCsv('links')" wire:loading.attr="disabled" class="flex items-center gap-2 text-sm font-semibold text-primary hover:underline disabled:opacity-50 disabled:cursor-not-allowed">
                    <span wire:loading.remove wire:target="exportCsv('links')" class="material-symbols-outlined !text-base">download</span>
                    <span wire:loading wire:target="exportCsv('links')" class="material-symbols-outlined !text-base animate-spin">progress_activity</span>
                    <span>CSV Export</span>
                </button>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800">
                    <thead class="bg-slate-50 dark:bg-slate-900/60">
                        <tr>
                            <th wire:click="sortBy('short_link')" class="cursor-pointer px-6 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider hover:text-primary" scope="col">
                                <div class="flex items-center gap-1">
                                    <span>Short Link</span>
                                    @if($sortBy === 'short_link')
                                        <span class="material-symbols-outlined !text-sm">{{ $sortDirection === 'asc' ? 'arrow_upward' : 'arrow_downward' }}</span>
                                    @endif
                                </div>
                            </th>
                            <th wire:click="sortBy('unique_clicks')" class="cursor-pointer px-6 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider hover:text-primary" scope="col">
                                <div class="flex items-center gap-1">
                                    <span>Unique Clicks</span>
                                    @if($sortBy === 'unique_clicks')
                                        <span class="material-symbols-outlined !text-sm">{{ $sortDirection === 'asc' ? 'arrow_upward' : 'arrow_downward' }}</span>
                                    @endif
                                </div>
                            </th>
                            <th wire:click="sortBy('total_clicks')" class="cursor-pointer px-6 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider hover:text-primary" scope="col">
                                <div class="flex items-center gap-1">
                                    <span>Total Clicks</span>
                                    @if($sortBy === 'total_clicks')
                                        <span class="material-symbols-outlined !text-sm">{{ $sortDirection === 'asc' ? 'arrow_upward' : 'arrow_downward' }}</span>
                                    @endif
                                </div>
                            </th>
                            <th wire:click="sortBy('earnings')" class="cursor-pointer px-6 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider hover:text-primary" scope="col">
                                <div class="flex items-center gap-1">
                                    <span>Earnings</span>
                                    @if($sortBy === 'earnings')
                                        <span class="material-symbols-outlined !text-sm">{{ $sortDirection === 'asc' ? 'arrow_upward' : 'arrow_downward' }}</span>
                                    @endif
                                </div>
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-wider" scope="col">Traffic Share</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @php
                            $maxClicks = max(1, (int) (collect($clicksByLink)->max('total_clicks') ?? 1));
                        @endphp
                        @forelse($clicksByLink as $link)
                            @php
                                $rowUnique = (int) data_get($uniqueClicksByLink, $link['link_id'], $link['unique_clicks'] ?? 0);
                                $rowEarnings = (float) ($link['earnings'] ?? 0);
                            @endphp
                            <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <div class="flex flex-col">
                                        <a href="{{ $link['short_link'] }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-primary hover:underline">{{ $link['short_link'] }}</a>
                                        <span class="text-xs text-slate-400 dark:text-slate-500 truncate max-w-xs" title="{{ $link['original_url'] }}">{{ \Illuminate\Support\Str::limit($link['original_url'], 48) }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-slate-700 dark:text-slate-300">
                                    {{ number_format($rowUnique) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-slate-900 dark:text-white">
                                    {{ number_format($link['total_clicks']) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-emerald-600 dark:text-emerald-400">
                                    ${{ $rowEarnings >= 0.01 ? number_format($rowEarnings, 2) : number_format($rowEarnings, 5) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-slate-500 dark:text-slate-400 min-w-[140px]">
                                    <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-2">
                                        <div class="bg-primary h-2 rounded-full" style="width: {{ ($link['total_clicks'] / $maxClicks) * 100 }}%"></div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                    No link click activity recorded for the selected date range.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <div wire:ignore>
    <script>
    (function() {
        var clicksData = @json($clicksByCountryChartData);
        var mapRoot = null;
        var mapChart = null;
        var mapPolygonSeries = null;
        var maxRetries = 40;
        var retryCount = 0;

        function ensureAmChartsLoaded(callback) {
            if (
                typeof am5 !== 'undefined' &&
                typeof am5map !== 'undefined' &&
                typeof am5geodata_worldLow !== 'undefined' &&
                typeof am5themes_Animated !== 'undefined'
            ) {
                callback();
                return;
            }

            window.__amCharts5Callbacks = window.__amCharts5Callbacks || [];
            window.__amCharts5Callbacks.push(callback);

            if (window.__amCharts5Loading) {
                return;
            }
            window.__amCharts5Loading = true;

            var scripts = [
                { src: 'https://cdn.amcharts.com/lib/5/index.js', ready: function () { return typeof am5 !== 'undefined'; } },
                { src: 'https://cdn.amcharts.com/lib/5/map.js', ready: function () { return typeof am5map !== 'undefined'; } },
                { src: 'https://cdn.amcharts.com/lib/5/geodata/worldLow.js', ready: function () { return typeof am5geodata_worldLow !== 'undefined'; } },
                { src: 'https://cdn.amcharts.com/lib/5/themes/Animated.js', ready: function () { return typeof am5themes_Animated !== 'undefined'; } }
            ];

            function loadNext(index) {
                if (index >= scripts.length) {
                    window.__amCharts5Loading = false;
                    var cbs = window.__amCharts5Callbacks.splice(0);
                    for (var i = 0; i < cbs.length; i++) {
                        try { cbs[i](); } catch (err) { console.error(err); }
                    }
                    return;
                }
                if (scripts[index].ready()) {
                    loadNext(index + 1);
                    return;
                }
                var existing = document.querySelector('script[src="' + scripts[index].src + '"]');
                if (existing) {
                    existing.addEventListener('load', function () { loadNext(index + 1); }, { once: true });
                    existing.addEventListener('error', function () { window.__amCharts5Loading = false; }, { once: true });
                    return;
                }
                var tag = document.createElement('script');
                tag.src = scripts[index].src;
                tag.async = false;
                tag.onload = function () { loadNext(index + 1); };
                tag.onerror = function () {
                    window.__amCharts5Loading = false;
                    console.error('Failed to load amCharts script:', scripts[index].src);
                };
                document.head.appendChild(tag);
            }

            loadNext(0);
        }

        function initWorldMap() {
            var el = document.getElementById('user-reports-worldmap');
            if (!el) {
                if (retryCount < maxRetries) {
                    retryCount++;
                    setTimeout(initWorldMap, 100);
                }
                return;
            }
            if (typeof am5 === 'undefined' || typeof am5map === 'undefined' ||
                typeof am5geodata_worldLow === 'undefined' || typeof am5themes_Animated === 'undefined') {
                ensureAmChartsLoaded(initWorldMap);
                if (retryCount < maxRetries) {
                    retryCount++;
                    setTimeout(initWorldMap, 150);
                }
                return;
            }
            if (mapRoot) return;
            if (el._amcharts) return;
            el._amcharts = true;

            try {
                mapRoot = am5.Root.new(el);
                mapRoot._logo.dispose();
                mapRoot.setThemes([am5themes_Animated.new(mapRoot)]);

                mapChart = mapRoot.container.children.push(
                    am5map.MapChart.new(mapRoot, {
                        panX: "rotateX",
                        panY: "translateY",
                        projection: am5map.geoNaturalEarth1(),
                        homeGeoPoint: { latitude: 20, longitude: 10 },
                        homeZoomLevel: 1,
                        wheelY: "zoom",
                        pinchZoom: true
                    })
                );

                mapChart.chartContainer.set("background", am5.Rectangle.new(mapRoot, {
                    fill: am5.color(0x000000),
                    fillOpacity: 0
                }));

                mapPolygonSeries = mapChart.series.push(
                    am5map.MapPolygonSeries.new(mapRoot, {
                        geoJSON: am5geodata_worldLow,
                        exclude: ["AQ"],
                        valueField: "value",
                        calculateAggregates: true
                    })
                );

                mapPolygonSeries.mapPolygons.template.setAll({
                    tooltipText: "{name}",
                    interactive: true,
                    fill: am5.color(0x1a2a3a),
                    stroke: am5.color(0x0d1f2d),
                    strokeWidth: 0.5,
                    strokeOpacity: 0.6
                });

                var tooltip = am5.Tooltip.new(mapRoot, {
                    getFillFromSprite: false,
                    labelText: "[bold]{name}[/]\n{value} clicks",
                    autoTextColor: false
                });
                tooltip.get("background").setAll({
                    fill: am5.color(0x111827),
                    fillOpacity: 0.95,
                    stroke: am5.color(0x00f2ff),
                    strokeWidth: 1,
                    cornerRadius: 8,
                    shadowColor: am5.color(0x00f2ff),
                    shadowBlur: 12,
                    shadowOffsetX: 0,
                    shadowOffsetY: 0,
                    shadowOpacity: 0.3
                });
                tooltip.label.setAll({
                    fill: am5.color(0xffffff),
                    fontSize: 13
                });

                mapPolygonSeries.mapPolygons.template.set("tooltip", tooltip);

                mapPolygonSeries.mapPolygons.template.states.create("hover", {
                    fill: am5.color(0x00f2ff),
                    fillOpacity: 0.85,
                    stroke: am5.color(0x00f2ff),
                    strokeWidth: 1.5
                });

                mapPolygonSeries.set("heatRules", [{
                    target: mapPolygonSeries.mapPolygons.template,
                    dataField: "value",
                    min: am5.color(0x0d253f),
                    max: am5.color(0x00f2ff),
                    key: "fill"
                }]);

                var zoomControl = mapChart.set("zoomControl", am5map.ZoomControl.new(mapRoot, {}));
                zoomControl.homeButton.set("visible", true);

                zoomControl.plusButton.setAll({
                    fill: am5.color(0x1f2937),
                    stroke: am5.color(0x374151),
                    cornerRadius: 6,
                    width: 32,
                    height: 32
                });
                zoomControl.plusButton.get("background").setAll({
                    fill: am5.color(0x1f2937),
                    stroke: am5.color(0x374151),
                    cornerRadius: 6
                });
                zoomControl.minusButton.get("background").setAll({
                    fill: am5.color(0x1f2937),
                    stroke: am5.color(0x374151),
                    cornerRadius: 6
                });
                zoomControl.homeButton.get("background").setAll({
                    fill: am5.color(0x1f2937),
                    stroke: am5.color(0x374151),
                    cornerRadius: 6
                });

                updateMapData(clicksData);
                mapChart.appear(1000, 100);

            } catch(e) {
                console.error('Map init error:', e);
                el._amcharts = false;
                if (retryCount < maxRetries) {
                    retryCount++;
                    setTimeout(initWorldMap, 300);
                }
            }
        }

        function updateMapData(data) {
            if (!mapPolygonSeries) return;
            var heatData = [];
            if (data && data.labels && data.data) {
                for (var i = 0; i < data.labels.length; i++) {
                    var val = Number(data.data[i]);
                    if (val > 0) {
                        heatData.push({ id: data.labels[i], value: val });
                    }
                }
            }
            mapPolygonSeries.data.setAll(heatData);

            var overlay = document.getElementById('map-no-data-overlay');
            if (overlay) {
                overlay.style.display = heatData.length > 0 ? 'none' : 'flex';
            }
        }

        ensureAmChartsLoaded(initWorldMap);

        document.addEventListener('livewire:navigated', function() {
            mapRoot = null;
            mapChart = null;
            mapPolygonSeries = null;
            retryCount = 0;
            var el = document.getElementById('user-reports-worldmap');
            if (el) el._amcharts = false;
            ensureAmChartsLoaded(initWorldMap);
        });

        var heatmapListenerBound = false;
        function bindHeatmapEvents() {
            if (heatmapListenerBound || typeof Livewire === 'undefined') return;
            heatmapListenerBound = true;
            Livewire.on('heatmap-data-updated', function(event) {
                var payload = Array.isArray(event) ? event[0] : event;
                if (payload && payload.labels !== undefined) {
                    updateMapData(payload);
                } else if (payload && payload.data !== undefined) {
                    updateMapData(payload.data);
                }
            });
        }

        bindHeatmapEvents();
        document.addEventListener('livewire:init', bindHeatmapEvents);
        document.addEventListener('livewire:initialized', bindHeatmapEvents);
    })();
    </script>
    </div>
</div>
