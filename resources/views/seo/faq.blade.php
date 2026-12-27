@php
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $categories = collect($faqs)->pluck('category')->filter()->unique()->values()->all();
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <x-seo-head
        :title="__('seo.faq.title') . ' - ' . $siteName"
        :description="__('seo.faq.subtitle')"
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

    <main class="pt-32 pb-24 px-4 sm:px-8 relative" x-data="{ activeCategory: 'all', openIndex: 0 }">
        <div class="max-w-5xl mx-auto">
            <nav class="mb-6" aria-label="Breadcrumb">
                <ol class="flex items-center gap-2 text-sm text-gray-400">
                    <li><a href="{{ $localeService->localizedUrl('home') }}" class="hover:text-electric-blue transition-colors">{{ __('seo.nav.home') }}</a></li>
                    <li><span class="text-gray-600">/</span></li>
                    <li class="text-white">{{ __('seo.nav.faq') }}</li>
                </ol>
            </nav>

            <div class="mb-12">
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-mono tracking-widest uppercase bg-electric-blue/10 text-cyan-300 border border-cyan-500/30 mb-6">
                    {{ __('seo.faq.badge') }}
                </span>
                <h1 class="text-4xl sm:text-6xl font-bold tracking-tight text-white mb-5 leading-tight">
                    {{ __('seo.faq.title') }}
                </h1>
                <p class="text-gray-300 text-lg max-w-3xl">
                    {{ __('seo.faq.subtitle') }}
                </p>
            </div>

            {{-- Category Filter Pills --}}
            @if(!empty($categories))
            <div class="flex flex-wrap gap-2.5 mb-10">
                <button type="button"
                        @click="activeCategory = 'all'"
                        :class="activeCategory === 'all' ? 'bg-electric-blue text-black font-bold border-electric-blue' : 'bg-white/5 text-gray-300 border-white/10 hover:bg-white/10'"
                        class="px-4 py-2 rounded-full text-xs font-mono uppercase tracking-wider border transition-colors cursor-pointer">
                    {{ __('seo.faq.all_label') }} ({{ count($faqs) }})
                </button>
                @foreach($categories as $cat)
                <button type="button"
                        @click="activeCategory = @js($cat)"
                        :class="activeCategory === @js($cat) ? 'bg-electric-blue text-black font-bold border-electric-blue' : 'bg-white/5 text-gray-300 border-white/10 hover:bg-white/10'"
                        class="px-4 py-2 rounded-full text-xs font-mono uppercase tracking-wider border transition-colors cursor-pointer">
                    {{ $cat }}
                </button>
                @endforeach
            </div>
            @endif

            {{-- FAQ Accordion List --}}
            <div class="space-y-4 mb-16">
                @foreach($faqs as $idx => $item)
                @php
                    $catLabel = (string) ($item['category'] ?? 'General');
                    $question = (string) ($item['q'] ?? $item['question'] ?? '');
                    $answer = (string) ($item['a'] ?? $item['answer'] ?? '');
                @endphp
                <div x-show="activeCategory === 'all' || activeCategory === @js($catLabel)"
                     class="rounded-2xl bg-white/[0.03] border border-white/10 overflow-hidden hover:border-white/20 transition-colors">
                    <button type="button"
                            @click="openIndex = openIndex === {{ $idx }} ? -1 : {{ $idx }}"
                            class="w-full px-6 py-5 text-start flex items-center justify-between gap-4 cursor-pointer">
                        <div>
                            <span class="inline-block text-[11px] font-mono uppercase tracking-wider text-cyan-400 mb-1">{{ $catLabel }}</span>
                            <h2 class="text-lg font-semibold text-white">{{ $question }}</h2>
                        </div>
                        <span class="material-symbols-outlined text-gray-400 shrink-0 transition-transform duration-200"
                              :class="openIndex === {{ $idx }} ? 'rotate-180 text-electric-blue' : ''">expand_more</span>
                    </button>
                    <div x-cloak
                         x-show="openIndex === {{ $idx }}"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-1"
                         class="px-6 pb-6 pt-1 text-gray-300 text-sm sm:text-base leading-relaxed border-t border-white/5">
                        {{ $answer }}
                    </div>
                </div>
                @endforeach
            </div>

            {{-- Cross Links --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-14">
                <a href="{{ $localeService->localizedUrl('payout.rates') }}" class="p-5 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-electric-blue/40 transition">
                    <h3 class="font-bold text-white mb-1">{{ __('seo.nav.payout_rates') }} →</h3>
                    <p class="text-xs text-gray-400">{{ __('seo.faq.cross_rates_desc') }}</p>
                </a>
                <a href="{{ $localeService->localizedUrl('seo.payment-proof') }}" class="p-5 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-electric-blue/40 transition">
                    <h3 class="font-bold text-white mb-1">{{ __('seo.nav.payment_proof') }} →</h3>
                    <p class="text-xs text-gray-400">{{ __('seo.faq.cross_proof_desc') }}</p>
                </a>
                <a href="{{ $localeService->localizedUrl('seo.advertising-rates') }}" class="p-5 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-electric-blue/40 transition">
                    <h3 class="font-bold text-white mb-1">{{ __('seo.nav.advertising_rates') }} →</h3>
                    <p class="text-xs text-gray-400">{{ __('seo.faq.cross_ads_desc') }}</p>
                </a>
                <a href="{{ $localeService->localizedUrl('api.documentation') }}" class="p-5 rounded-2xl bg-white/[0.03] border border-white/10 hover:border-electric-blue/40 transition">
                    <h3 class="font-bold text-white mb-1">{{ __('seo.nav.api_documentation') }} →</h3>
                    <p class="text-xs text-gray-400">{{ __('seo.faq.cross_api_desc') }}</p>
                </a>
            </div>

            {{-- CTA --}}
            <div class="p-8 sm:p-10 rounded-3xl bg-gradient-to-r from-indigo-600/20 via-sky-600/15 to-fuchsia-600/20 border border-white/15 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6">
                <div>
                    <h2 class="text-2xl font-bold text-white mb-2">{{ __('seo.faq.still_questions_title') }}</h2>
                    <p class="text-gray-300 text-sm sm:text-base">{{ __('seo.faq.still_questions_desc', ['amount' => number_format($minWithdraw, 2)]) }}</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ $localeService->localizedUrl('contact') }}" class="px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/20 text-white font-semibold transition">
                        {{ __('seo.footer.contact') }}
                    </a>
                    <a href="{{ route('register') }}" class="px-6 py-3.5 rounded-xl bg-white text-black font-bold hover:bg-gray-200 transition">
                        {{ __('seo.nav.sign_up_free') }} →
                    </a>
                </div>
            </div>
        </div>
    </main>

    @include('partials.footer')
    {!! setting('footer_code', '') !!}
</body>
</html>
