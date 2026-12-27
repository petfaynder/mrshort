@php
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <x-seo-head
        :title="__('seo.advertising_rates.title') . ' - ' . $siteName"
        :description="__('seo.advertising_rates.subtitle')"
        :canonical="$canonicalUrl"
        :schemas="$schemas"
    />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    {!! setting('front_head_code', '') !!}
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    <main class="pt-32 pb-24 px-4 sm:px-8 relative" x-data="{ q: '' }">
        <div class="max-w-6xl mx-auto">
            <nav class="mb-6" aria-label="Breadcrumb">
                <ol class="flex items-center gap-2 text-sm text-gray-400">
                    <li><a href="{{ $localeService->localizedUrl('home') }}" class="hover:text-electric-blue transition-colors">{{ __('seo.nav.home') }}</a></li>
                    <li><span class="text-gray-600">/</span></li>
                    <li class="text-white">{{ __('seo.nav.advertising_rates') }}</li>
                </ol>
            </nav>

            <div class="mb-14">
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-mono tracking-widest uppercase bg-fuchsia-500/15 text-fuchsia-300 border border-fuchsia-500/30 mb-6">
                    {{ __('seo.advertising_rates.badge') }}
                </span>
                <h1 class="text-4xl sm:text-6xl font-bold tracking-tight text-white mb-5 leading-tight">
                    {{ __('seo.advertising_rates.title') }}
                </h1>
                <p class="text-gray-300 text-lg max-w-3xl mb-8">
                    {{ __('seo.advertising_rates.subtitle') }}
                </p>
                <div class="flex flex-wrap gap-4">
                    <a href="{{ auth()->check() ? route('user.ads.create') : route('register') }}" class="px-7 py-4 rounded-xl bg-gradient-to-r from-electric-blue to-bright-magenta font-bold text-white hover:opacity-95 transition">
                        {{ __('seo.advertising_rates.cta_launch') }} →
                    </a>
                    <a href="{{ $localeService->localizedUrl('contact') }}" class="px-7 py-4 rounded-xl bg-white/5 border border-white/15 font-semibold text-white hover:bg-white/10 transition">
                        {{ __('seo.footer.contact') }}
                    </a>
                </div>
            </div>

            {{-- Ad Formats --}}
            <div class="mb-16">
                <h2 class="text-2xl font-bold text-white mb-6">{{ __('seo.advertising_rates.formats_heading') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    @foreach($adFormats as $fmt)
                    <div class="p-7 rounded-3xl bg-white/[0.03] border border-white/10 hover:border-white/20 transition">
                        <div class="flex items-center justify-between mb-4">
                            <span class="material-symbols-outlined text-4xl text-electric-blue">{{ $fmt['icon'] }}</span>
                            <span class="text-xs font-mono px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">{{ __('pages.advertising_rates_ui.from_cpm', ['cpm' => $fmt['min_cpm']]) }}</span>
                        </div>
                        <h3 class="text-xl font-bold text-white mb-2">{{ $fmt['name'] }}</h3>
                        <p class="text-sm text-gray-400 leading-relaxed">{{ $fmt['desc'] }}</p>
                    </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    @foreach($targetingOptions as $opt)
                    <div class="p-6 rounded-2xl bg-white/[0.02] border border-white/10 flex items-start gap-4">
                        <span class="material-symbols-outlined text-2xl text-bright-magenta mt-0.5">tune</span>
                        <div>
                            <h3 class="font-bold text-white mb-1">{{ $opt['title'] }}</h3>
                            <p class="text-sm text-gray-400 leading-relaxed">{{ $opt['desc'] }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Live Advertiser Country CPM Table --}}
            <div class="mb-16">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                    <h2 class="text-2xl font-bold text-white">{{ __('seo.advertising_rates.rates_heading') }}</h2>
                    <div class="relative max-w-sm w-full">
                        <span class="material-symbols-outlined absolute start-4 top-1/2 -translate-y-1/2 text-gray-500">search</span>
                        <input x-model="q" type="text" placeholder="{{ __('seo.payout_rates.search_placeholder') }}"
                               class="w-full bg-white/5 border border-white/10 rounded-2xl ps-12 pe-4 py-2.5 text-sm text-white placeholder-gray-400 focus:outline-none focus:border-electric-blue"/>
                    </div>
                </div>

                <div class="overflow-x-auto rounded-3xl border border-white/10 bg-white/[0.02]">
                    <table class="w-full text-start border-collapse">
                        <thead>
                            <tr class="border-b border-white/10 bg-white/[0.04] text-xs font-mono uppercase tracking-wider text-gray-400">
                                <th class="py-4 px-6">{{ __('seo.advertising_rates.col_country') }}</th>
                                <th class="py-4 px-6">{{ __('seo.advertising_rates.col_cpm') }}</th>
                                <th class="py-4 px-6">{{ __('seo.advertising_rates.col_formats') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/5 text-sm">
                            @php
                                $advCountryAliases = [
                                    'TR' => 'turkey turkiye türkiye',
                                    'GB' => 'uk united kingdom great britain england',
                                    'US' => 'usa united states america',
                                    'AE' => 'uae united arab emirates dubai',
                                    'NL' => 'netherlands holland',
                                    'KR' => 'south korea',
                                ];
                            @endphp
                            @foreach($rates as $row)
                            @php
                                $isoUpper = strtoupper((string) $row['iso_code']);
                                $advSearchBlob = strtolower(
                                    $row['name'] . ' ' . \Illuminate\Support\Str::ascii((string) $row['name']) . ' ' . $isoUpper . ' ' . ($advCountryAliases[$isoUpper] ?? '')
                                );
                            @endphp
                            <tr x-show="!q || @js($advSearchBlob).includes(q.toLowerCase())"
                                class="hover:bg-white/[0.03] transition-colors">
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <span class="fi fi-{{ strtolower($row['iso_code']) }} fis rounded shadow" style="width: 28px; height: 21px;"></span>
                                        <span class="font-semibold text-white">{{ $row['name'] }}</span>
                                        <span class="text-xs font-mono text-gray-500">{{ $row['iso_code'] }}</span>
                                    </div>
                                </td>
                                <td class="py-4 px-6 font-mono font-bold text-electric-blue tabular-nums">${{ number_format((float) $row['advertiser_rate'], 2) }}</td>
                                <td class="py-4 px-6 text-gray-300">Pop-Under • Interstitial • Banner</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Bottom CTA --}}
            <div class="p-8 sm:p-10 rounded-3xl bg-gradient-to-r from-fuchsia-600/20 via-indigo-600/15 to-cyan-600/20 border border-white/15 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
                <div>
                    <h2 class="text-2xl font-bold text-white mb-2">{{ __('pages.advertising_rates_ui.cta_title') }}</h2>
                    <p class="text-gray-300 text-sm sm:text-base">{{ __('pages.advertising_rates_ui.cta_sub') }}</p>
                </div>
                <a href="{{ auth()->check() ? route('user.ads.create') : route('register') }}" class="px-7 py-4 rounded-xl bg-white text-black font-bold hover:bg-gray-200 transition whitespace-nowrap">
                    {{ __('seo.advertising_rates.cta_launch') }} →
                </a>
            </div>
        </div>
    </main>

    @include('partials.footer')
    {!! setting('footer_code', '') !!}
</body>
</html>
