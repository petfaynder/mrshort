<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    @php
        $schemas = [
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $siteName . ' vs ' . $comp['name'], 'item' => url()->current()],
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => [
                    [
                        '@type' => 'Question',
                        'name' => "Why switch from {$comp['name']} to {$siteName}?",
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $comp['key_advantage']],
                    ],
                    [
                        '@type' => 'Question',
                        'name' => "What is the minimum withdrawal on {$siteName}?",
                        'acceptedAnswer' => ['@type' => 'Answer', 'text' => "You can request a payout once your balance reaches \$" . number_format($minWithdraw, 2) . " via PayPal, Crypto (USDT), Bank Transfer, or Papara."],
                    ],
                ],
            ],
        ];
    @endphp
    <x-seo-head
        :title="$siteName . ' vs ' . $comp['name'] . ' (2026) — Best ' . $comp['name'] . ' Alternative'"
        :description="'Compare ' . $siteName . ' vs ' . $comp['name'] . ' on live CPM rates, minimum payout, VIP bonuses, Telegram +10% boosts, and creator tools.'"
        :schemas="$schemas"
    />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    <main class="pt-32 pb-24 px-4 sm:px-8">
        <div class="max-w-5xl mx-auto">
            <div class="mb-12">
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-mono tracking-widest uppercase bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 mb-6">
                    2026 ALTERNATIVE COMPARISON
                </span>
                <h1 class="text-4xl sm:text-6xl font-bold tracking-tight mb-5 leading-tight">
                    {{ $siteName }} vs <span class="text-gray-500">{{ $comp['name'] }}</span>
                </h1>
                <p class="text-xl text-gray-300 max-w-3xl mb-6">{{ $comp['tagline'] }}</p>
                <p class="text-gray-400 leading-relaxed max-w-3xl">{{ $comp['key_advantage'] }}</p>
            </div>

            {{-- Comparison Table --}}
            <div class="overflow-x-auto rounded-3xl border border-white/10 bg-white/[0.02] mb-14">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-white/10 bg-white/[0.03]">
                            <th class="py-5 px-6 text-xs font-mono uppercase tracking-wider text-gray-400">Feature</th>
                            <th class="py-5 px-6 text-sm font-bold text-electric-blue">{{ $siteName }}</th>
                            <th class="py-5 px-6 text-sm font-semibold text-gray-400">{{ $comp['name'] }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10 text-sm">
                        <tr>
                            <td class="py-4 px-6 font-medium text-gray-300">Minimum Payout</td>
                            <td class="py-4 px-6 font-mono text-emerald-400 font-semibold">${{ number_format($minWithdraw, 2) }} (On-demand)</td>
                            <td class="py-4 px-6 text-gray-400">{{ $comp['competitor_min_payout'] }}</td>
                        </tr>
                        <tr>
                            <td class="py-4 px-6 font-medium text-gray-300">Referral Tracking</td>
                            <td class="py-4 px-6 text-white">{{ $refRate }}% lifetime + per-click ledger</td>
                            <td class="py-4 px-6 text-gray-400">{{ $comp['competitor_ref'] }}</td>
                        </tr>
                        <tr>
                            <td class="py-4 px-6 font-medium text-gray-300">Creator Bonuses</td>
                            <td class="py-4 px-6 text-emerald-400">VIP CPM Boost + Telegram +10% + Daily Spin + Streaks</td>
                            <td class="py-4 px-6 text-gray-400">{{ $comp['competitor_bonuses'] }}</td>
                        </tr>
                        <tr>
                            <td class="py-4 px-6 font-medium text-gray-300">Publisher Tools</td>
                            <td class="py-4 px-6 text-white">Mass Shortener, Full Page Script, WordPress Plugin, API, Dead Link Checker</td>
                            <td class="py-4 px-6 text-gray-400">{{ $comp['competitor_tools'] }}</td>
                        </tr>
                        <tr>
                            <td class="py-4 px-6 font-medium text-gray-300">Payout Methods</td>
                            <td class="py-4 px-6 text-white">PayPal, Crypto (USDT), Bank Transfer, Papara</td>
                            <td class="py-4 px-6 text-gray-400">{{ $comp['competitor_payouts'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Live Top CPM Snapshot --}}
            <div class="mb-14">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <h2 class="text-2xl font-bold text-white">Live {{ $siteName }} Top Country CPM Rates</h2>
                    <a href="{{ route('seo.cpm-calculator') }}" class="text-sm text-electric-blue hover:underline">Open Interactive CPM Calculator →</a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @foreach($rates as $r)
                        <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/10">
                            <p class="text-xs font-mono text-gray-500">{{ $r['iso_code'] }}</p>
                            <p class="text-sm font-medium text-white truncate">{{ $r['name'] }}</p>
                            <p class="text-xl font-bold font-mono text-emerald-400 mt-1">${{ number_format($r['rate'], 2) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- CTA --}}
            <div class="p-8 sm:p-10 rounded-3xl bg-gradient-to-r from-indigo-600/20 via-sky-600/15 to-fuchsia-600/20 border border-white/15 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 mb-14">
                <div>
                    <h2 class="text-2xl font-bold text-white mb-2">Ready to upgrade from {{ $comp['name'] }}?</h2>
                    <p class="text-gray-300">Migrate your links in minutes with Mass Shortener or Full Page Script.</p>
                </div>
                <a href="{{ route('register') }}" class="px-7 py-4 rounded-xl bg-white text-black font-bold hover:bg-gray-200 transition whitespace-nowrap">
                    Create Free Account →
                </a>
            </div>

            {{-- Other Comparisons --}}
            <div class="border-t border-white/10 pt-8">
                <p class="text-xs font-mono uppercase tracking-wider text-gray-500 mb-4">More Comparisons</p>
                <div class="flex flex-wrap gap-3">
                    @foreach($allCompetitors as $slug => $item)
                        @if($slug !== $comp['slug'])
                            <a href="{{ route('seo.comparison', $slug) }}" class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-sm text-gray-300 transition">
                                {{ $siteName }} vs {{ $item['name'] }}
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
