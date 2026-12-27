@php
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $isIndexPage = $isIndex ?? false;
    $resolvedCanonical = $canonicalUrl ?? $localeService->localizedCurrentUrl($currentLocale);
    $comparisonFaqs = [
        [
            'q' => $isIndexPage
                ? __('pages.comparison_ui.faq_q1_index', ['site' => $siteName])
                : __('pages.comparison_ui.faq_q1_comp', ['comp' => $comp['name'], 'site' => $siteName]),
            'a' => $comp['key_advantage'],
        ],
        [
            'q' => __('pages.comparison_ui.faq_q2', ['site' => $siteName]),
            'a' => __('pages.comparison_ui.faq_a2', ['amount' => number_format($minWithdraw, 2)]),
        ],
        [
            'q' => __('pages.comparison_ui.faq_q3', ['site' => $siteName]),
            'a' => __('pages.comparison_ui.faq_a3'),
        ],
    ];
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <x-seo-head
        :title="$isIndexPage ? (__('seo.alternatives.hub_title') . ' — ' . $siteName) : __('pages.comparison_ui.meta_title', ['site' => $siteName, 'comp' => $comp['name']])"
        :description="$isIndexPage ? __('seo.alternatives.hub_subtitle') : __('pages.comparison_ui.meta_desc', ['site' => $siteName, 'comp' => $comp['name']])"
        :canonical="$resolvedCanonical"
        :alternates="$alternates ?? null"
        :schemas="$schemas ?? []"
    />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    {!! setting('front_head_code', '') !!}
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    <main class="pt-32 pb-24 px-4 sm:px-8">
        <div class="max-w-5xl mx-auto">
            <nav class="mb-6" aria-label="Breadcrumb">
                <ol class="flex items-center gap-2 text-sm text-gray-400">
                    <li><a href="{{ $localeService->localizedUrl('home') }}" class="hover:text-electric-blue transition-colors">{{ __('seo.nav.home') }}</a></li>
                    <li><span class="text-gray-600">/</span></li>
                    <li><a href="{{ $localeService->localizedUrl('seo.alternatives.index') }}" class="hover:text-electric-blue transition-colors">{{ __('seo.nav.alternatives') }}</a></li>
                    @if(!$isIndexPage)
                    <li><span class="text-gray-600">/</span></li>
                    <li class="text-white">{{ $comp['name'] }}</li>
                    @endif
                </ol>
            </nav>

            <div class="mb-12">
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-mono tracking-widest uppercase bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 mb-6">
                    {{ __('seo.alternatives.badge') }}
                </span>
                @if($isIndexPage)
                    <h1 class="text-4xl sm:text-6xl font-bold tracking-tight mb-5 leading-tight">
                        {{ __('seo.alternatives.hub_title') }}
                    </h1>
                    <p class="text-xl text-gray-300 max-w-3xl mb-6">{{ __('seo.alternatives.hub_subtitle') }}</p>
                @else
                    <h1 class="text-4xl sm:text-6xl font-bold tracking-tight mb-5 leading-tight">
                        {{ $siteName }} vs <span class="text-gray-400">{{ $comp['name'] }}</span>
                    </h1>
                    <p class="text-xl text-gray-300 max-w-3xl mb-6">{{ $comp['tagline'] }}</p>
                @endif
                <p class="text-gray-400 leading-relaxed max-w-3xl">{{ $comp['key_advantage'] }}</p>
            </div>

            @if($isIndexPage)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 mb-14">
                    @foreach($allCompetitors as $slug => $item)
                        <a href="{{ $localeService->localizedUrl('seo.comparison', ['competitor' => $slug]) }}" class="p-6 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-cyan-500/40 transition flex flex-col justify-between">
                            <div>
                                <p class="text-xs font-mono uppercase tracking-wider text-cyan-400 mb-2">{{ __('pages.comparison_ui.side_by_side') }}</p>
                                <h2 class="text-xl font-bold text-white mb-2">{{ $siteName }} vs {{ $item['name'] }}</h2>
                                <p class="text-sm text-gray-400 leading-relaxed">{{ $item['tagline'] }}</p>
                            </div>
                            <span class="mt-4 text-sm font-semibold text-cyan-300">{{ __('seo.alternatives.compare_cta') }} →</span>
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Comparison Table --}}
            <div class="overflow-x-auto rounded-3xl border border-white/10 bg-white/[0.02] mb-14">
                <table class="w-full text-start border-collapse">
                    <thead>
                        <tr class="border-b border-white/10 bg-white/[0.03]">
                            <th class="py-5 px-6 text-xs font-mono uppercase tracking-wider text-gray-400">{{ __('pages.comparison_ui.col_feature') }}</th>
                            <th class="py-5 px-6 text-sm font-bold text-electric-blue">{{ $siteName }}</th>
                            <th class="py-5 px-6 text-sm font-semibold text-gray-400">{{ $comp['name'] }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/10 text-sm">
                        <tr>
                            <td class="py-4 px-6 font-medium text-gray-300">{{ __('pages.comparison_ui.row_min_payout') }}</td>
                            <td class="py-4 px-6 font-mono text-emerald-400 font-semibold">{{ __('pages.comparison_ui.val_min_payout', ['amount' => number_format($minWithdraw, 2)]) }}</td>
                            <td class="py-4 px-6 text-gray-400">{{ $comp['competitor_min_payout'] }}</td>
                        </tr>
                        <tr>
                            <td class="py-4 px-6 font-medium text-gray-300">{{ __('pages.comparison_ui.row_referral') }}</td>
                            <td class="py-4 px-6 text-white">{{ __('pages.comparison_ui.val_referral', ['rate' => $refRate]) }}</td>
                            <td class="py-4 px-6 text-gray-400">{{ $comp['competitor_ref'] }}</td>
                        </tr>
                        <tr>
                            <td class="py-4 px-6 font-medium text-gray-300">{{ __('pages.comparison_ui.row_bonuses') }}</td>
                            <td class="py-4 px-6 text-emerald-400">{{ __('pages.comparison_ui.val_bonuses') }}</td>
                            <td class="py-4 px-6 text-gray-400">{{ $comp['competitor_bonuses'] }}</td>
                        </tr>
                        <tr>
                            <td class="py-4 px-6 font-medium text-gray-300">{{ __('pages.comparison_ui.row_tools') }}</td>
                            <td class="py-4 px-6 text-white">{{ __('pages.comparison_ui.val_tools') }}</td>
                            <td class="py-4 px-6 text-gray-400">{{ $comp['competitor_tools'] }}</td>
                        </tr>
                        <tr>
                            <td class="py-4 px-6 font-medium text-gray-300">{{ __('pages.comparison_ui.row_payouts') }}</td>
                            <td class="py-4 px-6 text-white">{{ __('pages.comparison_ui.val_payouts') }}</td>
                            <td class="py-4 px-6 text-gray-400">{{ $comp['competitor_payouts'] }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            {{-- Live Top CPM Snapshot --}}
            <div class="mb-14">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <h2 class="text-2xl font-bold text-white">{{ __('pages.comparison_ui.live_top_cpm', ['site' => $siteName]) }}</h2>
                    <a href="{{ $localeService->localizedUrl('seo.cpm-calculator') }}" class="text-sm text-cyan-400 hover:underline">{{ __('seo.nav.cpm_calculator') }} →</a>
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
                <h2 class="text-2xl font-bold text-white mb-6">{{ __('seo.nav.faq') }}</h2>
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
                    <h2 class="text-2xl font-bold text-white mb-2">{{ __('pages.comparison_ui.cta_title', ['comp' => $comp['name']]) }}</h2>
                    <p class="text-gray-300">{{ __('pages.comparison_ui.cta_sub') }}</p>
                </div>
                <a href="{{ route('register') }}" class="px-7 py-4 rounded-xl bg-white text-black font-bold hover:bg-gray-200 transition whitespace-nowrap">
                    {{ __('seo.alternatives.switch_cta') }} →
                </a>
            </div>

            {{-- Other Comparisons --}}
            <div class="border-t border-white/10 pt-8">
                <p class="text-xs font-mono uppercase tracking-wider text-gray-400 mb-4">{{ __('pages.comparison_ui.more_comparisons') }}</p>
                <div class="flex flex-wrap gap-3">
                    @foreach($allCompetitors as $slug => $item)
                        @if($isIndexPage || $slug !== $comp['slug'])
                            <a href="{{ $localeService->localizedUrl('seo.comparison', ['competitor' => $slug]) }}" class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-sm text-gray-300 transition">
                                {{ $siteName }} vs {{ $item['name'] }}
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    </main>

    @include('partials.footer')
    {!! setting('footer_code', '') !!}
</body>
</html>
