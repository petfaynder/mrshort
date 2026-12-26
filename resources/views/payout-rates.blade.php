<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    @php
        $payoutSchemas = [[
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Payout Rates', 'item' => route('payout.rates')],
            ],
        ]];
        $liveRates = cache()->remember('public_payout_rates_v1', 300, function () {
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
    <x-seo-head
        :title="'Payout Rates & Country CPM Table - ' . setting('site_name', 'MrShort')"
        description="Check live country-by-country CPM payout rates on MrShort. Earn high revenue per 1,000 valid clicks with instant PayPal, Crypto, Papara, and Bank payouts."
        :schemas="$payoutSchemas"
    />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    <main class="pt-32 pb-24 px-4 sm:px-8" x-data="{ q: '' }">
        <div class="max-w-6xl mx-auto">
            <div class="mb-16">
                <h1 class="text-5xl md:text-7xl font-bold tracking-tighter text-white mb-6 leading-none">
                    PAYOUT<br/>
                    <span class="text-gray-700">RATES.</span>
                </h1>
                <p class="text-gray-400 text-lg max-w-2xl">We pay for all legitimate visitors you bring to your links across desktop, tablet, and mobile devices.</p>
                <p class="mt-2 text-sm text-gray-500">Minimum withdrawal: ${{ number_format($minWithdraw, 2) }} • Live rates from our publisher network</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-16">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-8 hover:border-white/20 transition-all duration-300 group">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">account_balance_wallet</span>
                    <h3 class="text-2xl font-bold mb-3 text-white">Fast Withdrawals</h3>
                    <p class="text-gray-400 leading-relaxed">Reach ${{ number_format($minWithdraw, 2) }} and withdraw via PayPal, Crypto (USDT/BTC), Papara, or Bank Transfer with 0% platform fee.</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-8 hover:border-white/20 transition-all duration-300 group">
                    <span class="material-symbols-outlined text-5xl text-bright-magenta mb-6 group-hover:scale-110 transition-transform">public</span>
                    <h3 class="text-2xl font-bold mb-3 text-white">Worldwide Coverage</h3>
                    <p class="text-gray-400 leading-relaxed">Every legitimate visitor from every country counts — plus earn up to +20% VIP & +10% Telegram CPM bonuses.</p>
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
                    <input x-model="q" type="text" placeholder="Search country (e.g. United States, Germany, Turkey)..."
                           class="w-full bg-white/5 border border-white/10 rounded-2xl pl-12 pr-4 py-3 text-sm text-white placeholder-gray-500 focus:outline-none focus:border-electric-blue"/>
                </div>
                <span class="text-xs text-gray-500">{{ $liveRates->count() > 0 ? $liveRates->count() . ' countries listed' : 'Standard global tier rates' }}</span>
            </div>

            <div class="bg-white/5 border border-white/10 rounded-3xl overflow-hidden">
                <div class="hidden md:grid grid-cols-3 gap-4 px-8 py-5 border-b border-white/10 bg-white/5">
                    <div class="font-bold text-white">Country</div>
                    <div class="text-center font-bold text-white">Desktop / 1,000 Views</div>
                    <div class="text-center font-bold text-white">Mobile / 1,000 Views</div>
                </div>

                <div class="divide-y divide-white/5">
                    @forelse($liveRates as $row)
                        <div x-show="!q || @js(strtolower($row->name . ' ' . $row->iso_code)).includes(q.toLowerCase())"
                             class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center px-8 py-4 hover:bg-white/5 transition-colors">
                            <div class="flex items-center gap-4">
                                <span class="fi fi-{{ strtolower($row->iso_code) }} fis rounded shadow-lg" style="width: 32px; height: 24px;"></span>
                                <span class="font-bold text-white text-base">{{ $row->name }}</span>
                            </div>
                            <div class="flex items-center justify-between md:justify-center gap-3 py-1">
                                <span class="md:hidden text-gray-500 text-sm">Desktop</span>
                                <div class="flex items-center gap-2 text-lg font-bold text-electric-blue">
                                    <span class="material-symbols-outlined text-base">desktop_windows</span>
                                    <span>${{ number_format((float) $row->publisher_rate, 2) }}</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between md:justify-center gap-3 py-1">
                                <span class="md:hidden text-gray-500 text-sm">Mobile</span>
                                <div class="flex items-center gap-2 text-lg font-bold text-bright-magenta">
                                    <span class="material-symbols-outlined text-base">phone_iphone</span>
                                    <span>${{ number_format((float) $row->publisher_rate, 2) }}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        @foreach([
                            ['iso' => 'us', 'name' => 'United States', 'rate' => 22.00],
                            ['iso' => 'gb', 'name' => 'United Kingdom', 'rate' => 20.50],
                            ['iso' => 'ca', 'name' => 'Canada', 'rate' => 18.00],
                            ['iso' => 'au', 'name' => 'Australia', 'rate' => 15.75],
                            ['iso' => 'de', 'name' => 'Germany', 'rate' => 12.50],
                        ] as $fallback)
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center px-8 py-5 hover:bg-white/5 transition-colors">
                                <div class="flex items-center gap-4">
                                    <span class="fi fi-{{ $fallback['iso'] }} fis rounded shadow-lg" style="width: 32px; height: 24px;"></span>
                                    <span class="font-bold text-white text-lg">{{ $fallback['name'] }}</span>
                                </div>
                                <div class="text-center font-bold text-xl text-electric-blue">${{ number_format($fallback['rate'], 2) }}</div>
                                <div class="text-center font-bold text-xl text-bright-magenta">${{ number_format($fallback['rate'], 2) }}</div>
                            </div>
                        @endforeach
                    @endforelse

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center px-8 py-5 bg-white/[0.02]">
                        <div class="flex items-center gap-4">
                            <div class="w-8 h-8 flex items-center justify-center bg-gray-800 rounded shadow">
                                <span class="material-symbols-outlined text-gray-400 text-base">language</span>
                            </div>
                            <span class="font-bold text-white text-base">Worldwide Fallback Minimum</span>
                        </div>
                        <div class="flex items-center justify-between md:justify-center gap-2 text-lg font-bold text-electric-blue">
                            <span class="md:hidden text-gray-500 text-sm">Desktop</span>
                            <span>${{ number_format(max(0.50, $defaultRate), 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between md:justify-center gap-2 text-lg font-bold text-bright-magenta">
                            <span class="md:hidden text-gray-500 text-sm">Mobile</span>
                            <span>${{ number_format(max(0.50, $defaultRate), 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-16 text-center">
                <a href="{{ route('register') }}" class="inline-flex items-center gap-2 bg-gradient-to-r from-electric-blue to-bright-magenta text-white font-bold py-4 px-10 rounded-full hover:scale-105 hover:shadow-[0_0_20px_rgba(0,191,255,0.5)] transition-all duration-300 text-lg group">
                    <span>Start Earning Now</span>
                    <span class="material-symbols-outlined transition-transform group-hover:translate-x-1">arrow_forward</span>
                </a>
            </div>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
