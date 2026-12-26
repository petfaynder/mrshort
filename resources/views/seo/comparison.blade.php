<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    @php
        $isIndexPage = $isIndex ?? false;
        $canonicalUrl = $canonicalUrl ?? url()->current();
        $comparisonFaqs = [
            [
                'q' => $isIndexPage
                    ? "Why are publishers switching to {$siteName} in 2026?"
                    : "Why switch from {$comp['name']} to {$siteName}?",
                'a' => $comp['key_advantage'],
            ],
            [
                'q' => "What is the minimum withdrawal on {$siteName}?",
                'a' => "You can request a fast, on-demand payout once your balance reaches \$" . number_format($minWithdraw, 2) . " via PayPal, Crypto (USDT/BTC), Bank Transfer, or Papara.",
            ],
            [
                'q' => "How quickly can I migrate my existing links to {$siteName}?",
                'a' => "You can migrate in minutes using our Full Page Script, WordPress plugin, Mass Shortener, or AdLinkFly-compatible Quick API without manually editing old posts.",
            ],
        ];

        $schemas = [
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $isIndexPage ? $siteName . ' Alternatives & Comparisons' : $siteName . ' vs ' . $comp['name'], 'item' => $canonicalUrl],
                ],
            ],
            [
                '@type' => 'FAQPage',
                'mainEntity' => collect($comparisonFaqs)->map(fn ($faq) => [
                    '@type' => 'Question',
                    'name' => $faq['q'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']],
                ])->all(),
            ],
        ];
    @endphp
    <x-seo-head
        :title="$isIndexPage ? ('Best Link Shortener Alternatives (2026) — ' . $siteName . ' Comparison') : ($siteName . ' vs ' . $comp['name'] . ' (2026) — Best ' . $comp['name'] . ' Alternative')"
        :description="$isIndexPage ? ('Compare ' . $siteName . ' against Ouo.io, ShrinkMe.io, Exe.io, Linkvertise, and Adf.ly on live CPM rates, on-demand payouts, and creator bonuses.') : ('Compare ' . $siteName . ' vs ' . $comp['name'] . ' on live CPM rates, minimum payout, VIP bonuses, Telegram +10% boosts, and creator tools.')"
        :canonical="$canonicalUrl"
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
                @if($isIndexPage)
                    <h1 class="text-4xl sm:text-6xl font-bold tracking-tight mb-5 leading-tight">
                        {{ $siteName }} vs <span class="text-cyan-400">Legacy Shorteners</span>
                    </h1>
                @else
                    <h1 class="text-4xl sm:text-6xl font-bold tracking-tight mb-5 leading-tight">
                        {{ $siteName }} vs <span class="text-gray-400">{{ $comp['name'] }}</span>
                    </h1>
                @endif
                <p class="text-xl text-gray-300 max-w-3xl mb-6">{{ $comp['tagline'] }}</p>
                <p class="text-gray-400 leading-relaxed max-w-3xl">{{ $comp['key_advantage'] }}</p>
            </div>

            @if($isIndexPage)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 mb-14">
                    @foreach($allCompetitors as $slug => $item)
                        <a href="{{ route('seo.comparison', $slug) }}" class="p-6 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-cyan-500/40 transition flex flex-col justify-between">
                            <div>
                                <p class="text-xs font-mono uppercase tracking-wider text-cyan-400 mb-2">Side-by-Side Review</p>
                                <h2 class="text-xl font-bold text-white mb-2">{{ $siteName }} vs {{ $item['name'] }}</h2>
                                <p class="text-sm text-gray-400 leading-relaxed">{{ $item['tagline'] }}</p>
                            </div>
                            <span class="mt-4 text-sm font-semibold text-cyan-300">Compare Features &amp; CPM →</span>
                        </a>
                    @endforeach
                </div>
            @endif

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
                            <td class="py-4 px-6 text-white">PayPal, Crypto (USDT/BTC), Bank Transfer, Papara</td>
                            <td class="py-4 px-6 text-gray-400">{{ $comp['competitor_payouts'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Live Top CPM Snapshot --}}
            <div class="mb-14">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <h2 class="text-2xl font-bold text-white">Live {{ $siteName }} Top Country CPM Rates</h2>
                    <a href="{{ url('/cpm-calculator') }}" class="text-sm text-cyan-400 hover:underline">Open Interactive CPM Calculator →</a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @foreach($rates as $r)
                        <div class="p-4 rounded-2xl bg-white/[0.03] border border-white/10">
                            <p class="text-xs font-mono text-gray-400">{{ $r['iso_code'] }}</p>
                            <p class="text-sm font-medium text-white truncate">{{ $r['name'] }}</p>
                            <p class="text-xl font-bold font-mono text-emerald-400 mt-1 tabular-nums">${{ number_format($r['rate'], 2) }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Visible FAQ Section Matching FAQPage JSON-LD --}}
            <div class="mb-14">
                <h2 class="text-2xl font-bold text-white mb-6">Frequently Asked Questions</h2>
                <div class="space-y-4">
                    @foreach($comparisonFaqs as $faq)
                        <div class="p-6 rounded-2xl bg-white/[0.03] border border-white/10">
                            <h3 class="text-lg font-semibold text-white mb-2">{{ $faq['q'] }}</h3>
                            <p class="text-gray-300 text-sm leading-relaxed">{{ $faq['a'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- CTA --}}
            <div class="p-8 sm:p-10 rounded-3xl bg-gradient-to-r from-indigo-600/20 via-sky-600/15 to-fuchsia-600/20 border border-white/15 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6 mb-14">
                <div>
                    <h2 class="text-2xl font-bold text-white mb-2">Ready to upgrade from {{ $comp['name'] }}?</h2>
                    <p class="text-gray-300">Migrate your links in minutes with Mass Shortener, Quick API, or Full Page Script.</p>
                </div>
                <a href="{{ route('register') }}" class="px-7 py-4 rounded-xl bg-white text-black font-bold hover:bg-gray-200 transition whitespace-nowrap">
                    Create Free Account →
                </a>
            </div>

            {{-- Other Comparisons --}}
            <div class="border-t border-white/10 pt-8">
                <p class="text-xs font-mono uppercase tracking-wider text-gray-400 mb-4">More Comparisons</p>
                <div class="flex flex-wrap gap-3">
                    @foreach($allCompetitors as $slug => $item)
                        @if($isIndexPage || $slug !== $comp['slug'])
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
