<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    @php
        $schemas = [
            [
                '@type' => 'WebApplication',
                'name' => $siteName . ' CPM Earnings Calculator',
                'url' => route('seo.cpm-calculator'),
                'applicationCategory' => 'FinanceApplication',
                'operatingSystem' => 'Web',
                'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'USD'],
            ],
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'CPM Calculator', 'item' => route('seo.cpm-calculator')],
                ],
            ],
        ];
    @endphp
    <x-seo-head
        :title="'Link Shortener CPM Earnings Calculator - ' . $siteName"
        description="Estimate your daily, monthly, and yearly link monetization income using live country CPM rates, VIP boosts, and Telegram +10% bonuses."
        :schemas="$schemas"
    />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    <main class="pt-32 pb-24 px-4 sm:px-8 relative">
        <div class="max-w-6xl mx-auto"
             x-data="{
                rates: @js($rates),
                selectedIso: @js($rates[0]['iso_code'] ?? 'US'),
                dailyViews: 2500,
                vipBonus: 10,
                telegramBonus: true,
                referrals: 5,
                get selectedCountry() {
                    return this.rates.find(r => r.iso_code === this.selectedIso) || this.rates[0] || { name: 'United States', iso_code: 'US', rate: 5.0 };
                },
                get selectedRate() {
                    return Number(this.selectedCountry.rate) || 0;
                },
                get effectiveCpm() {
                    let cpm = this.selectedRate;
                    cpm = cpm * (1 + (Number(this.vipBonus) / 100));
                    if (this.telegramBonus) cpm = cpm * 1.10;
                    return cpm;
                },
                get dailyEarnings() {
                    return (Number(this.dailyViews) / 1000) * this.effectiveCpm;
                },
                get monthlyEarnings() {
                    return this.dailyEarnings * 30;
                },
                get yearlyEarnings() {
                    return this.dailyEarnings * 365;
                },
                get monthlyReferralBonus() {
                    return Number(this.referrals) * (this.monthlyEarnings * 0.25) * ({{ $refRate }} / 100);
                },
                fmtUsd(val) {
                    return '$' + Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                },
                fmtInt(val) {
                    return Number(val || 0).toLocaleString('en-US');
                }
             }">
            <div class="mb-14">
                <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full text-xs font-mono tracking-widest uppercase bg-electric-blue/10 text-cyan-300 border border-cyan-500/30 mb-6">
                    LIVE DATABASE CPM RATES
                </span>
                <h1 class="text-4xl sm:text-6xl font-bold tracking-tight text-white mb-5 leading-tight">
                    CPM Earnings <span class="text-transparent bg-clip-text bg-gradient-to-r from-electric-blue to-bright-magenta">Calculator</span>
                </h1>
                <p class="text-gray-300 text-lg max-w-2xl">
                    Simulate how much your traffic can earn on {{ $siteName }}. Powered by live publisher CPM rates with optional VIP tier and +10% Telegram traffic multipliers.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 mb-16">
                {{-- Controls --}}
                <div class="lg:col-span-7 bg-white/[0.03] border border-white/10 rounded-3xl p-8 space-y-7">
                    <div>
                        <label for="country-select" class="block text-sm font-medium text-gray-300 mb-2">Primary Visitor Country</label>
                        <select id="country-select" x-model="selectedIso" class="w-full rounded-xl bg-gray-900 border border-white/15 text-white px-4 py-3.5 focus:border-electric-blue focus:ring-0">
                            <template x-for="r in rates" :key="r.iso_code">
                                <option class="bg-gray-900 text-white" :value="r.iso_code" x-text="r.name + ' (' + r.iso_code + ') — $' + Number(r.rate).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' CPM'"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label for="daily-clicks-range" class="text-sm font-medium text-gray-300">Daily Valid Clicks</label>
                            <span class="font-mono text-lg font-bold text-electric-blue tabular-nums" x-text="fmtInt(dailyViews) + ' / day'">2,500 / day</span>
                        </div>
                        <input id="daily-clicks-range" type="range" min="100" max="50000" step="100" x-model="dailyViews" class="w-full accent-sky-400 cursor-pointer">
                        <div class="flex justify-between text-xs text-gray-400 font-mono mt-1 tabular-nums">
                            <span>100</span>
                            <span>10,000</span>
                            <span>25,000</span>
                            <span>50,000</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <label for="vip-boost-select" class="block text-sm font-medium text-gray-300 mb-2">VIP CPM Boost</label>
                            <select id="vip-boost-select" x-model="vipBonus" class="w-full rounded-xl bg-gray-900 border border-white/15 text-white px-4 py-3">
                                <option value="0" class="bg-gray-900 text-white">Standard (0%)</option>
                                <option value="5" class="bg-gray-900 text-white">Bronze / Silver (+5%)</option>
                                <option value="10" class="bg-gray-900 text-white">Gold VIP (+10%)</option>
                                <option value="15" class="bg-gray-900 text-white">Platinum VIP (+15%)</option>
                                <option value="20" class="bg-gray-900 text-white">Diamond VIP (+20%)</option>
                            </select>
                        </div>

                        <div>
                            <label for="referrals-input" class="block text-sm font-medium text-gray-300 mb-2">Active Referred Publishers</label>
                            <input id="referrals-input" type="number" min="0" max="500" x-model="referrals" class="w-full rounded-xl bg-gray-900 border border-white/15 text-white px-4 py-3 font-mono tabular-nums">
                        </div>
                    </div>

                    <label class="flex items-center justify-between p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 cursor-pointer">
                        <div>
                            <p class="font-semibold text-white">Enable Telegram Traffic Bonus (+10%)</p>
                            <p class="text-xs text-gray-300">Stacks automatically on verified Telegram channels &amp; groups</p>
                        </div>
                        <input type="checkbox" x-model="telegramBonus" class="h-5 w-5 rounded border-white/20 text-emerald-500 bg-black">
                    </label>
                </div>

                {{-- Live Output --}}
                <div class="lg:col-span-5 bg-gradient-to-b from-indigo-950/60 to-[#0b101b] border border-indigo-500/30 rounded-3xl p-8 flex flex-col justify-between">
                    <div>
                        <p class="text-xs font-mono uppercase tracking-widest text-indigo-300 mb-2">ESTIMATED MONTHLY INCOME</p>
                        <p class="text-4xl sm:text-5xl font-bold font-mono text-white tracking-tight mb-6 tabular-nums" x-text="fmtUsd(monthlyEarnings)"></p>

                        <div class="space-y-4 border-t border-white/10 pt-6 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-300">Effective CPM (with bonuses)</span>
                                <span class="font-mono font-semibold text-emerald-400 tabular-nums" x-text="fmtUsd(effectiveCpm)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-300">Estimated Daily Revenue</span>
                                <span class="font-mono font-semibold text-white tabular-nums" x-text="fmtUsd(dailyEarnings)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-300">Estimated Yearly Revenue</span>
                                <span class="font-mono font-semibold text-white tabular-nums" x-text="fmtUsd(yearlyEarnings)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-300">Est. Referral Commission ({{ $refRate }}%)</span>
                                <span class="font-mono font-semibold text-sky-400 tabular-nums" x-text="'+' + fmtUsd(monthlyReferralBonus) + ' / mo'"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-300">Minimum Withdrawal</span>
                                <span class="font-mono text-gray-200 tabular-nums">${{ number_format($minWithdraw, 2) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 space-y-3">
                        <a href="{{ route('register') }}" class="block w-full text-center py-4 px-6 rounded-xl bg-gradient-to-r from-electric-blue to-indigo-600 hover:opacity-95 font-bold text-white transition">
                            Start Earning Free →
                        </a>
                        <a href="{{ route('payout.rates') }}" class="block w-full text-center py-3 px-6 rounded-xl bg-white/5 hover:bg-white/10 border border-white/10 text-sm text-gray-300 transition">
                            View All Country Payout Rates
                        </a>
                    </div>
                </div>
            </div>

            {{-- Cross Links --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <a href="{{ route('seo.monetize', 'telegram') }}" class="p-6 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-electric-blue/40 transition">
                    <h2 class="text-lg font-bold text-white mb-2">Monetize Telegram →</h2>
                    <p class="text-sm text-gray-400">Stack an automatic +10% CPM bonus on verified Telegram traffic.</p>
                </a>
                <a href="{{ route('seo.monetize', 'youtube') }}" class="p-6 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-electric-blue/40 transition">
                    <h2 class="text-lg font-bold text-white mb-2">Monetize YouTube →</h2>
                    <p class="text-sm text-gray-400">Turn tutorial &amp; download links into recurring passive revenue.</p>
                </a>
                <a href="{{ route('seo.comparison', 'ouo-io') }}" class="p-6 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-electric-blue/40 transition">
                    <h2 class="text-lg font-bold text-white mb-2">{{ $siteName }} vs Ouo.io →</h2>
                    <p class="text-sm text-gray-400">See how our CPM rates, payouts, and bonuses compare.</p>
                </a>
            </div>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
