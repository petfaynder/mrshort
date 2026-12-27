@php
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $isIndexPage = $isIndex ?? false;
    $resolvedCanonical = $canonicalUrl ?? $localeService->localizedCurrentUrl($currentLocale);
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <x-seo-head
        :title="($isIndexPage ? __('seo.monetize.hub_title') : $data['title']) . ' - ' . $siteName"
        :description="$isIndexPage ? __('seo.monetize.hub_subtitle') : $data['subtitle']"
        :canonical="$resolvedCanonical"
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
                    <li><a href="{{ $localeService->localizedUrl('seo.monetize.index') }}" class="hover:text-electric-blue transition-colors">{{ __('seo.nav.monetize') }}</a></li>
                    @if(!$isIndexPage)
                    <li><span class="text-gray-600">/</span></li>
                    <li class="text-white">{{ ucwords(str_replace('-', ' ', $data['slug'])) }}</li>
                    @endif
                </ol>
            </nav>

            <div class="mb-14">
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-xs font-mono tracking-widest uppercase bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 mb-6">
                    {{ $isIndexPage ? __('seo.monetize.badge') : $data['badge'] }}
                </span>
                <h1 class="text-4xl sm:text-6xl font-bold tracking-tight mb-6 leading-tight">
                    {{ $isIndexPage ? __('seo.monetize.hub_title') : $data['title'] }}
                </h1>
                <p class="text-xl text-gray-300 max-w-3xl mb-8">{{ $isIndexPage ? __('seo.monetize.hub_subtitle') : $data['subtitle'] }}</p>
                <div class="flex flex-wrap gap-4">
                    <a href="{{ route('register') }}" class="px-7 py-4 rounded-xl bg-gradient-to-r from-electric-blue to-indigo-600 font-bold text-white hover:opacity-95 transition">
                        {{ __('seo.monetize.start_cta') }} →
                    </a>
                    <a href="{{ $localeService->localizedUrl('seo.cpm-calculator') }}" class="px-7 py-4 rounded-xl bg-white/5 border border-white/15 font-semibold text-white hover:bg-white/10 transition">
                        {{ __('seo.nav.cpm_calculator') }}
                    </a>
                </div>
            </div>

            @if($isIndexPage)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-16">
                    @foreach($allChannels as $slug => $ch)
                        <a href="{{ $localeService->localizedUrl('seo.monetize', ['channel' => $slug]) }}" class="p-7 rounded-3xl bg-white/[0.03] border border-white/10 hover:border-emerald-500/40 transition flex flex-col justify-between">
                            <div>
                                <span class="text-xs font-mono text-emerald-400 uppercase tracking-wider">{{ $ch['badge'] }}</span>
                                <h2 class="text-xl font-bold text-white mt-2 mb-3">{{ $ch['title'] }}</h2>
                                <p class="text-gray-400 text-sm leading-relaxed">{{ $ch['subtitle'] }}</p>
                            </div>
                            <span class="mt-5 text-sm font-semibold text-cyan-300">{{ __('seo.monetize.explore_cta') }} →</span>
                        </a>
                    @endforeach
                </div>
            @endif

            {{-- Highlights --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-16">
                @foreach($data['highlights'] as $h)
                    <div class="p-7 rounded-3xl bg-white/[0.03] border border-white/10">
                        <h2 class="text-xl font-bold text-white mb-3">{{ $h['title'] }}</h2>
                        <p class="text-gray-400 text-sm leading-relaxed">{{ $h['desc'] }}</p>
                    </div>
                @endforeach
            </div>

            {{-- Step-by-Step --}}
            <div class="p-8 sm:p-10 rounded-3xl bg-white/[0.02] border border-white/10 mb-16">
                <h2 class="text-2xl font-bold text-white mb-6">{{ __('pages.monetize_ui.steps_heading') }}</h2>
                <ol class="space-y-4">
                    @foreach($data['steps'] as $i => $step)
                        <li class="flex items-start gap-4">
                            <span class="flex-shrink-0 w-8 h-8 rounded-full bg-electric-blue/15 text-electric-blue font-mono font-bold text-sm flex items-center justify-center border border-electric-blue/30">
                                {{ $i + 1 }}
                            </span>
                            <p class="text-gray-300 pt-1">{{ $step }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- FAQs --}}
            <div class="mb-14">
                <h2 class="text-2xl font-bold text-white mb-6">{{ __('seo.nav.faq') }}</h2>
                <div class="space-y-4">
                    @foreach($data['faqs'] as $faq)
                        <div class="p-6 rounded-2xl bg-white/[0.03] border border-white/10">
                            <h3 class="text-lg font-semibold text-white mb-2">{{ $faq['q'] }}</h3>
                            <p class="text-gray-300 text-sm leading-relaxed">{{ $faq['a'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Other Channels --}}
            <div class="border-t border-white/10 pt-8 flex flex-wrap gap-3">
                @foreach($allChannels as $slug => $ch)
                    @if($isIndexPage || $slug !== $data['slug'])
                        <a href="{{ $localeService->localizedUrl('seo.monetize', ['channel' => $slug]) }}" class="px-4 py-2 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-sm text-gray-300 transition">
                            {{ $ch['title'] }} →
                        </a>
                    @endif
                @endforeach
            </div>
        </div>
    </main>

    @include('partials.footer')
    {!! setting('footer_code', '') !!}
</body>
</html>
