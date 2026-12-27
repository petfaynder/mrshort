@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $schemaBuilder = app(\App\Services\Seo\SeoSchemaBuilder::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $canonicalUrl = $localeService->localizedUrl('payout.rates');
    $payoutSchemas = [
        $schemaBuilder->breadcrumb([
            ['name' => 'Home', 'url' => $localeService->localizedUrl('home')],
            ['name' => __('seo.nav.payout_rates'), 'url' => $canonicalUrl],
        ]),
    ];
    $liveRates = cache()->remember('public_payout_rates_v2', 300, function () {
        if (!\Illuminate\Support\Facades\Schema::hasTable('cpm_rates') || !\Illuminate\Support\Facades\Schema::hasTable('countries')) {
            return collect();
        }
        return \App\Models\CpmRate::query()
            ->join('countries', 'cpm_rates.country_id', '=', 'countries.id')
            ->where('cpm_rates.publisher_rate', '>', 0)
            ->select('countries.name', 'countries.iso_code', 'cpm_rates.publisher_rate')
            ->orderByDesc('cpm_rates.publisher_rate')
            ->orderBy('countries.name')
            ->get();
    });
    $defaultRate = (float) setting('default_cpm_rate', 1.50);
    $referralPct = (int) setting('referral_commission_rate', 15);
    $minWithdraw = (float) setting('min_withdrawal_amount', 5.00);
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <x-seo-head
        :title="__('seo.nav.payout_rates') . ' & Country CPM Table - ' . $siteName"
        :description="'Check live Desktop and Mobile CPM payout rates per country on ' . $siteName . '. Earn high revenue per 1,000 valid clicks with instant PayPal, Crypto, Papara, and Bank payouts.'"
        :canonical="$canonicalUrl"
        :schemas="$payoutSchemas"
    />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    <main class="pt-32 pb-24 px-4 sm:px-8" x-data="{ q: '' }">
        <div class="max-w-6xl mx-auto">
            <div class="mb-16">
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-mono tracking-widest uppercase bg-cyan-500/10 text-cyan-300 border border-cyan-500/30 mb-6">
                    {{ __('seo.payout_rates.badge') }}
                </span>
                <h1 class="text-5xl md:text-7xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('seo.payout_rates.title') }}
                </h1>
                <p class="text-gray-300 text-lg max-w-2xl">{{ __('seo.payout_rates.subtitle') }}</p>
                <p class="mt-2 text-sm text-gray-400">{{ __('seo.payout_rates.min_withdrawal_note', ['amount' => number_format($minWithdraw, 2)]) }}</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-16">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-8 hover:border-white/20 transition-all duration-300 group">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">account_balance_wallet</span>
                    <h3 class="text-2xl font-bold mb-3 text-white">Fast Withdrawals</h3>
                    <p class="text-gray-400 leading-relaxed">Reach ${{ number_format($minWithdraw, 2) }} and withdraw via PayPal, Crypto (USDT/BTC), Papara, or Bank Transfer with 0% platform fee.</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-8 hover:border-white/20 transition-all duration-300 group">
                    <span class="material-symbols-outlined text-5xl text-bright-magenta mb-6 group-hover:scale-110 transition-transform">devices</span>
                    <h3 class="text-2xl font-bold mb-3 text-white">Desktop &amp; Mobile Parity</h3>
                    <p class="text-gray-400 leading-relaxed">Equal high CPM across Desktop, Tablet, and Mobile browsers — ideal for Telegram, TikTok, and WhatsApp traffic.</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-8 hover:border-white/20 transition-all duration-300 group">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">group_add</span>
                    <h3 class="text-2xl font-bold mb-3 text-white">{{ $referralPct }}% Referral Bonus</h3>
                    <p class="text-gray-400 leading-relaxed">Invite fellow creators and earn {{ $referralPct }}% lifetime commission on their publisher revenue.</p>
                </div>
            </div>

            <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="relative max-w-md w-full">
                    <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-gray-500">search</span>
                    <input x-model="q" type="text" placeholder="{{ __('seo.payout_rates.search_placeholder') }}"
                           class="w-full bg-white/5 border border-white/10 rounded-2xl pl-12 pr-4 py-3 text-sm text-white placeholder-gray-400 focus:outline-none focus:border-electric-blue"/>
                </div>
                <div class="flex flex-wrap items-center gap-4">
                    <span class="text-xs text-gray-400">{{ $liveRates->count() > 0 ? __('seo.payout_rates.countries_listed', ['count' => $liveRates->count()]) : 'Standard global tier rates' }}</span>
                    <a href="{{ $localeService->localizedUrl('seo.cpm-calculator') }}" class="text-xs font-semibold text-cyan-400 hover:text-cyan-300 underline">{{ __('seo.nav.cpm_calculator') }} →</a>
                </div>
            </div>

            <div class="bg-white/5 border border-white/10 rounded-3xl overflow-hidden">
                <div class="hidden md:grid grid-cols-4 gap-4 px-8 py-5 border-b border-white/10 bg-white/5">
                    <div class="font-bold text-white">{{ __('seo.payout_rates.country') }}</div>
                    <div class="text-center font-bold text-white">{{ __('seo.payout_rates.desktop_cpm') }}</div>
                    <div class="text-center font-bold text-white">{{ __('seo.payout_rates.mobile_cpm') }}</div>
                    <div class="text-center font-bold text-white">{{ __('seo.payout_rates.max_bonus_cpm') }}</div>
                </div>

                <div class="divide-y divide-white/5">
                    @php
                        $countrySearchAliases = [
                            'TR' => 'turkey turkiye türkiye',
                            'GB' => 'uk united kingdom great britain england',
                            'US' => 'usa united states america',
                            'AE' => 'uae united arab emirates dubai',
                            'NL' => 'netherlands holland',
                            'KR' => 'south korea',
                        ];
                    @endphp
                    @forelse($liveRates as $row)
                        @php
                            $baseRate = (float) $row->publisher_rate;
                            $boostedRate = $baseRate * 1.30;
                            $isoUpper = strtoupper((string) $row->iso_code);
                            $searchBlob = strtolower(
                                $row->name . ' ' . \Illuminate\Support\Str::ascii((string) $row->name) . ' ' . $isoUpper . ' ' . ($countrySearchAliases[$isoUpper] ?? '')
                            );
                        @endphp
                        <div x-show="!q || @js($searchBlob).includes(q.toLowerCase())"
                             class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center px-8 py-4 hover:bg-white/5 transition-colors">
                            <div class="flex items-center gap-4">
                                <span class="fi fi-{{ strtolower($row->iso_code) }} fis rounded shadow-lg" style="width: 32px; height: 24px;"></span>
                                <span class="font-bold text-white text-base">{{ $row->name }}</span>
                            </div>
                            <div class="flex items-center justify-between md:justify-center gap-3 py-1">
                                <span class="md:hidden text-gray-400 text-sm">{{ __('seo.payout_rates.desktop_cpm') }}</span>
                                <div class="text-lg font-bold text-electric-blue tabular-nums">${{ number_format($baseRate, 2) }}</div>
                            </div>
                            <div class="flex items-center justify-between md:justify-center gap-3 py-1">
                                <span class="md:hidden text-gray-400 text-sm">{{ __('seo.payout_rates.mobile_cpm') }}</span>
                                <div class="text-lg font-bold text-cyan-300 tabular-nums">${{ number_format($baseRate, 2) }}</div>
                            </div>
                            <div class="flex items-center justify-between md:justify-center gap-3 py-1">
                                <span class="md:hidden text-gray-400 text-sm">{{ __('seo.payout_rates.max_bonus_cpm') }}</span>
                                <div class="flex items-center gap-2 text-lg font-bold text-emerald-400 tabular-nums">
                                    <span class="material-symbols-outlined text-base">trending_up</span>
                                    <span>${{ number_format($boostedRate, 2) }}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        @foreach([
                            ['iso' => 'us', 'name' => 'United States', 'rate' => 8.50],
                            ['iso' => 'gb', 'name' => 'United Kingdom', 'rate' => 7.20],
                            ['iso' => 'ca', 'name' => 'Canada', 'rate' => 6.80],
                            ['iso' => 'au', 'name' => 'Australia', 'rate' => 6.50],
                            ['iso' => 'de', 'name' => 'Germany', 'rate' => 6.20],
                        ] as $fallback)
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center px-8 py-5 hover:bg-white/5 transition-colors">
                                <div class="flex items-center gap-4">
                                    <span class="fi fi-{{ $fallback['iso'] }} fis rounded shadow-lg" style="width: 32px; height: 24px;"></span>
                                    <span class="font-bold text-white text-lg">{{ $fallback['name'] }}</span>
                                </div>
                                <div class="flex items-center justify-between md:justify-center font-bold text-xl text-electric-blue tabular-nums">
                                    <span class="md:hidden text-gray-400 text-sm font-normal">{{ __('seo.payout_rates.desktop_cpm') }}</span>
                                    <span>${{ number_format($fallback['rate'], 2) }}</span>
                                </div>
                                <div class="flex items-center justify-between md:justify-center font-bold text-xl text-cyan-300 tabular-nums">
                                    <span class="md:hidden text-gray-400 text-sm font-normal">{{ __('seo.payout_rates.mobile_cpm') }}</span>
                                    <span>${{ number_format($fallback['rate'], 2) }}</span>
                                </div>
                                <div class="flex items-center justify-between md:justify-center font-bold text-xl text-emerald-400 tabular-nums">
                                    <span class="md:hidden text-gray-400 text-sm font-normal">{{ __('seo.payout_rates.max_bonus_cpm') }}</span>
                                    <span>${{ number_format($fallback['rate'] * 1.30, 2) }}</span>
                                </div>
                            </div>
                        @endforeach
                    @endforelse

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-center px-8 py-5 bg-white/[0.02]">
                        <div class="flex items-center gap-4">
                            <div class="w-8 h-8 flex items-center justify-center bg-gray-800 rounded shadow">
                                <span class="material-symbols-outlined text-gray-300 text-base">language</span>
                            </div>
                            <span class="font-bold text-white text-base">{{ __('seo.payout_rates.all_other_countries') }}</span>
                        </div>
                        <div class="flex items-center justify-between md:justify-center gap-2 text-lg font-bold text-electric-blue tabular-nums">
                            <span class="md:hidden text-gray-400 text-sm font-normal">{{ __('seo.payout_rates.desktop_cpm') }}</span>
                            <span>${{ number_format($defaultRate, 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between md:justify-center gap-2 text-lg font-bold text-cyan-300 tabular-nums">
                            <span class="md:hidden text-gray-400 text-sm font-normal">{{ __('seo.payout_rates.mobile_cpm') }}</span>
                            <span>${{ number_format($defaultRate, 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between md:justify-center gap-2 text-lg font-bold text-emerald-400 tabular-nums">
                            <span class="md:hidden text-gray-400 text-sm font-normal">{{ __('seo.payout_rates.max_bonus_cpm') }}</span>
                            <span class="material-symbols-outlined text-base hidden md:inline">trending_up</span>
                            <span>${{ number_format($defaultRate * 1.30, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Cross-Links --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mt-12">
                <a href="{{ $localeService->localizedUrl('seo.cpm-calculator') }}" class="p-5 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-electric-blue/40 transition">
                    <h3 class="font-bold text-white mb-1">{{ __('seo.nav.cpm_calculator') }} →</h3>
                    <p class="text-xs text-gray-400">Calculate monthly earnings &amp; bonuses</p>
                </a>
                <a href="{{ $localeService->localizedUrl('seo.payment-proof') }}" class="p-5 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-electric-blue/40 transition">
                    <h3 class="font-bold text-white mb-1">{{ __('seo.nav.payment_proof') }} →</h3>
                    <p class="text-xs text-gray-400">Inspect verified completed payouts</p>
                </a>
                <a href="{{ $localeService->localizedUrl('seo.faq') }}" class="p-5 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-electric-blue/40 transition">
                    <h3 class="font-bold text-white mb-1">{{ __('seo.nav.faq') }} →</h3>
                    <p class="text-xs text-gray-400">View counting &amp; withdrawal rules</p>
                </a>
                <a href="{{ $localeService->localizedUrl('seo.advertising-rates') }}" class="p-5 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-electric-blue/40 transition">
                    <h3 class="font-bold text-white mb-1">{{ __('seo.nav.advertising_rates') }} →</h3>
                    <p class="text-xs text-gray-400">Buy geo-targeted Pop-Under &amp; Banner ads</p>
                </a>
            </div>

            <div class="mt-16 text-center">
                <a href="{{ route('register') }}" class="inline-flex items-center gap-2 bg-gradient-to-r from-electric-blue to-bright-magenta text-white font-bold py-4 px-10 rounded-full hover:scale-105 hover:shadow-[0_0_20px_rgba(0,191,255,0.5)] transition-all duration-300 text-lg group">
                    <span>{{ __('seo.payout_rates.cta_start') }}</span>
                    <span class="material-symbols-outlined transition-transform group-hover:translate-x-1">arrow_forward</span>
                </a>
            </div>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
