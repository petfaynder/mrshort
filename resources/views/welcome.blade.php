@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $minWithdraw = (float) setting('min_withdrawal_amount', 5.00);
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $schemaBuilder = app(\App\Services\Seo\SeoSchemaBuilder::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $canonicalUrl = $localeService->localizedUrl('home');
    $homeSchemas = [
        $schemaBuilder->softwareApplication([
            'name' => $siteName,
            'url' => $canonicalUrl,
        ]),
    ];
    $topCountryRates = cache()->remember('welcome_top_cpm_rates_v1', 3600, function () {
        if (\Illuminate\Support\Facades\Schema::hasTable('cpm_rates') && \Illuminate\Support\Facades\Schema::hasTable('countries')) {
            $rows = \App\Models\CpmRate::query()
                ->join('countries', 'cpm_rates.country_id', '=', 'countries.id')
                ->where('cpm_rates.publisher_rate', '>', 0)
                ->orderByDesc('cpm_rates.publisher_rate')
                ->orderBy('countries.name')
                ->limit(4)
                ->get(['countries.name', 'countries.iso_code', 'cpm_rates.publisher_rate'])
                ->map(fn ($r) => [
                    'name' => $r->name,
                    'iso_code' => strtolower($r->iso_code),
                    'rate' => round((float) $r->publisher_rate, 2),
                ])
                ->values()
                ->all();

            if (!empty($rows)) {
                return $rows;
            }
        }

        return [
            ['name' => 'United States', 'iso_code' => 'us', 'rate' => 8.50],
            ['name' => 'United Kingdom', 'iso_code' => 'gb', 'rate' => 7.20],
            ['name' => 'Canada', 'iso_code' => 'ca', 'rate' => 6.80],
            ['name' => 'Australia', 'iso_code' => 'au', 'rate' => 6.50],
        ];
    });
    $homeMetaTitle = $currentLocale === 'en'
        ? setting('seo_meta_title', __('seo.meta.home_title', ['site' => $siteName]))
        : __('seo.meta.home_title', ['site' => $siteName]);
    $homeMetaDesc = $currentLocale === 'en'
        ? setting('seo_description', __('seo.meta.home_desc'))
        : __('seo.meta.home_desc');
    $showHomepageStats = (bool) setting('display_homepage_stats', true);
    $homepageStats = cache()->remember('welcome_platform_stats_v1', 300, function () {
        $links = (int) setting('fake_links_base', 0) + (\Illuminate\Support\Facades\Schema::hasTable('links') ? \App\Models\Link::count() : 0);
        $paid = \Illuminate\Support\Facades\Schema::hasTable('withdrawal_requests')
            ? (float) \App\Models\WithdrawalRequest::whereIn('status', ['completed', 'paid'])->sum('amount')
            : 0.0;
        $countries = \Illuminate\Support\Facades\Schema::hasTable('countries') ? max(200, \App\Models\Country::count()) : 200;

        return [
            'links' => $links,
            'paid' => $paid,
            'countries' => $countries,
        ];
    });
    $refRate = (int) setting('referral_commission_rate', 15);
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>

    {{-- Preconnect to critical third-party origins --}}
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    {{-- Full Technical SEO, Canonical, Favicons, OpenGraph, Twitter & JSON-LD Schema --}}
    <x-seo-head
        :title="$homeMetaTitle"
        :description="$homeMetaDesc"
        :keywords="setting('seo_keywords', 'link shortener, url shortener, earn money, monetize links')"
        :canonical="$canonicalUrl"
        :schemas="$homeSchemas"
    />

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Async load fonts to prevent render blocking --}}
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet"></noscript>

    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"></noscript>

    {{-- Defer GSAP to prevent render blocking --}}
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.11.5/gsap.min.js"></script>
    <script defer src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.11.5/ScrollTrigger.min.js"></script>

    {{-- Custom Front Head Code from Settings --}}
    {!! setting('front_head_code', '') !!}

    {{-- CRITICAL CSS for LCP - Renders before main CSS loads --}}
    <style>
    html, body { margin: 0; padding: 0; background: #050505; color: #fff; }
    .hero-section {
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        background: #050505;
        position: relative;
        overflow: hidden;
        padding: 5rem 1rem;
    }
    .lcp-hero-title {
        font-family: system-ui, -apple-system, BlinkMacSystemFont, sans-serif;
        font-weight: 700;
        letter-spacing: -0.05em;
        line-height: 0.9;
        color: white;
        font-size: clamp(3rem, 12vw, 9rem);
        margin-bottom: 1.5rem;
        text-align: center;
        z-index: 1;
    }
    .lcp-hero-title .gray { color: #6b7280; transition: color 0.5s; }
    .lcp-hero-title .gray:hover { color: white; cursor: default; }
    .lcp-hero-title .gradient {
        background: linear-gradient(to right, #00BFFF, #FF00FF);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    @media (min-width: 768px) { .lcp-hero-title { margin-bottom: 2rem; } }
    .hero-grid, .hero-spotlight { position: absolute; inset: 0; pointer-events: none; }
    .hero-grid {
        background-image: linear-gradient(rgba(255,255,255,0.04) 1px, transparent 1px),
                          linear-gradient(90deg, rgba(255,255,255,0.04) 1px, transparent 1px);
        background-size: 24px 24px;
    }
    .hero-spotlight {
        width: 800px; height: 800px;
        background: radial-gradient(circle, rgba(0,191,255,0.1), transparent 60%);
        filter: blur(150px);
        top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        border-radius: 50%;
    }
    </style>
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    {{-- Top-Right Flash Toast Notifications --}}
    @if(session('error') || session('success') || session('status'))
        @php
            $isFlashError = (bool) session('error');
            $flashText = session('error') ?? session('success') ?? session('status');
        @endphp
        <div x-data="{ showToast: true }"
             x-init="setTimeout(() => showToast = false, 6500)"
             x-show="showToast"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-x-6"
             x-transition:enter-end="opacity-100 translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-x-0"
             x-transition:leave-end="opacity-0 translate-x-6"
             role="alert"
             class="fixed top-24 right-4 z-50 max-w-md w-[calc(100%-2rem)] sm:w-auto rounded-2xl border p-4 shadow-2xl backdrop-blur-md flex items-start gap-3 {{ $isFlashError ? 'bg-red-950/90 border-red-500/40 text-red-200' : 'bg-emerald-950/90 border-emerald-500/40 text-emerald-200' }}">
            <span class="material-symbols-outlined shrink-0 {{ $isFlashError ? 'text-red-400' : 'text-emerald-400' }}">
                {{ $isFlashError ? 'error' : 'check_circle' }}
            </span>
            <p class="text-sm font-medium leading-snug pr-2">{{ $flashText }}</p>
            <button type="button" @click="showToast = false" aria-label="Dismiss notification" class="ml-auto text-white/60 hover:text-white transition-colors">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>
    @endif

    <!-- Hero Section (Minimalist & Typography) -->
    <div class="hero-section relative w-full" style="padding-top: calc(5rem + 80px);">
        <div class="relative z-10 w-full max-w-5xl px-4 flex flex-col items-center text-center">

            <!-- High-Contrast Badge -->
            <div class="inline-flex items-center px-5 py-2 rounded-full border border-cyan-500/40 bg-cyan-500/10 backdrop-blur-sm mb-8 hero-animate-in">
                <span class="text-sm font-mono text-cyan-300 font-semibold tracking-wider uppercase">{{ __('seo.hero.badge') }}</span>
            </div>

            <!-- Massive Typography - CRITICAL: Inline CSS for fast LCP -->
            <h1 class="lcp-hero-title">
                {{ __('seo.hero.title_line_1') }}<br/>
                <span class="gray">{{ __('seo.hero.title_line_2') }}</span><br/>
                <span class="gradient">{{ __('seo.hero.title_line_3') }}</span>
            </h1>

            <p class="text-lg sm:text-xl md:text-2xl text-gray-300 mb-8 md:mb-12 max-w-2xl font-light hero-animate-in-delay-2 px-4">
                {{ __('seo.hero.subtitle') }}
            </p>

            <!-- Minimalist Form (Functional) -->
            <div x-data="{
                url: '',
                shortened: '',
                loading: false,
                error: '',
                copied: false,
                resetCaptcha() {
                    if (window.turnstile) {
                        try { window.turnstile.reset(); } catch (e) {}
                    }
                },
                submit() {
                    if (!this.url) return;
                    this.loading = true;
                    this.error = '';
                    this.shortened = '';
                    this.copied = false;
                    const formEl = this.$el.querySelector('form');
                    const payload = { url: this.url };
                    if (formEl) {
                        const fd = new FormData(formEl);
                        for (const [k, v] of fd.entries()) {
                            if (k.includes('captcha') || k.includes('turnstile')) {
                                payload[k] = v;
                            }
                        }
                    }
                    fetch('{{ route('guest.shorten') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    })
                    .then(res => res.json())
                    .then(data => {
                        this.loading = false;
                        this.resetCaptcha();
                        if (data.success) {
                            this.shortened = data.short_link;
                        } else {
                            this.error = data.message || (data.errors ? Object.values(data.errors).flat()[0] : '') || 'Something went wrong';
                        }
                    })
                    .catch(err => {
                        this.loading = false;
                        this.resetCaptcha();
                        this.error = 'Network error. Please try again.';
                        console.error(err);
                    });
                },
                copyToClipboard() {
                    const markCopied = () => {
                        this.copied = true;
                        setTimeout(() => { this.copied = false; }, 2000);
                    };
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(this.shortened)
                            .then(markCopied)
                            .catch(() => this.fallbackCopy(markCopied));
                    } else {
                        this.fallbackCopy(markCopied);
                    }
                },
                fallbackCopy(done) {
                    try {
                        const ta = document.createElement('textarea');
                        ta.value = this.shortened;
                        ta.style.position = 'fixed';
                        ta.style.opacity = '0';
                        document.body.appendChild(ta);
                        ta.select();
                        document.execCommand('copy');
                        document.body.removeChild(ta);
                        done();
                    } catch (e) {}
                }
            }" class="w-full max-w-2xl mx-auto hero-animate-in-delay-3 relative z-30">

                <form @submit.prevent="submit" class="w-full">
                    {{-- Mobile: stacked form; Desktop: pill form --}}
                    <div class="flex flex-col sm:flex-row gap-3 sm:gap-0 sm:bg-white/5 sm:border sm:border-white/10 sm:p-2 sm:rounded-full sm:backdrop-blur-md sm:shadow-2xl sm:hover:border-white/20 sm:transition-colors sm:duration-300">
                        <input x-model="url" type="url" name="url" placeholder="{{ __('seo.hero.placeholder_url') }}" required
                            class="flex-grow bg-white/5 sm:bg-transparent border border-white/10 sm:border-none text-white placeholder-gray-400 text-base sm:text-lg px-5 sm:px-8 py-3 sm:py-4 rounded-full sm:rounded-none focus:outline-none focus:ring-0 focus:border-white/30 sm:focus:border-none" />
                        <button type="submit" :disabled="loading"
                            class="sm:relative sm:right-0 sm:top-auto sm:transform-none bg-white text-black hover:bg-gray-200 font-bold text-base sm:text-lg py-3 px-6 sm:px-8 rounded-full transition-colors duration-300 disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2 sm:min-w-[130px] cursor-pointer">
                            <span x-show="!loading">{{ __('seo.hero.shorten_now') }}</span>
                            <span x-cloak x-show="loading" class="inline-block animate-spin rounded-full h-5 w-5 border-2 border-gray-600 border-t-black"></span>
                        </button>
                    </div>

                    @if(app(\App\Services\CaptchaService::class)->shouldShow('home_shortener'))
                        <div class="mt-3 flex justify-center">
                            <x-captcha form="home_shortener" />
                        </div>
                    @endif
                </form>

                <!-- Result Display -->
                <div x-cloak x-show="shortened" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 transform -translate-y-2" x-transition:enter-end="opacity-100 transform translate-y-0"
                     class="mt-4 p-4 bg-green-500/10 border border-green-500/20 rounded-2xl flex items-center justify-between backdrop-blur-md">
                    <div class="flex items-center gap-3 overflow-hidden">
                        <span class="material-symbols-outlined text-green-400">check_circle</span>
                        <a :href="shortened" target="_blank" rel="noopener" class="text-green-400 font-mono font-bold text-lg truncate hover:underline" x-text="shortened"></a>
                    </div>
                    <button type="button" @click="copyToClipboard()" class="p-2 hover:bg-green-500/20 rounded-lg transition-colors text-green-400 flex items-center gap-2 cursor-pointer" title="Copy to Clipboard">
                        <span x-show="!copied" class="material-symbols-outlined">content_copy</span>
                        <span x-cloak x-show="copied" class="material-symbols-outlined">check</span>
                        <span x-cloak x-show="copied" class="text-sm font-medium">Copied!</span>
                    </button>
                </div>

                <!-- Error Display -->
                <div x-cloak x-show="error" x-transition class="mt-4 p-4 bg-red-500/10 border border-red-500/20 rounded-2xl text-red-400 text-sm flex items-center gap-3 backdrop-blur-md">
                    <span class="material-symbols-outlined">error</span>
                    <span x-text="error"></span>
                </div>
            </div>

        </div>
    </div>

    <!-- Stats Section (Minimalist Ghost Numbers) -->
    @if($showHomepageStats)
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative border-t border-white/5" id="stats-section">
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px] opacity-50"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-8 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 lg:gap-16 text-center md:text-start">
                <div class="gsap-reveal">
                    @if(($homepageStats['links'] ?? 0) >= 1000)
                        <p class="text-sm font-mono text-gray-400 mb-4 tracking-[0.2em] uppercase">{{ __('pages.welcome.stat_links_label') }}</p>
                        <p class="text-5xl sm:text-6xl lg:text-7xl font-bold text-white tracking-tighter tabular-nums" id="links-counter" data-target="{{ (int) $homepageStats['links'] }}">{{ number_format((int) $homepageStats['links']) }}</p>
                    @else
                        <p class="text-sm font-mono text-gray-400 mb-4 tracking-[0.2em] uppercase">{{ __('pages.welcome.stat_countries_label') }}</p>
                        <p class="text-5xl sm:text-6xl lg:text-7xl font-bold text-white tracking-tighter tabular-nums">{{ (int) ($homepageStats['countries'] ?? 200) }}+</p>
                    @endif
                </div>
                <div class="gsap-reveal" style="transition-delay: 100ms;">
                    @if(($homepageStats['paid'] ?? 0) >= 500)
                        <p class="text-sm font-mono text-gray-400 mb-4 tracking-[0.2em] uppercase">{{ __('pages.welcome.stat_paid_label') }}</p>
                        <p class="text-5xl sm:text-6xl lg:text-7xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-electric-blue to-bright-magenta tracking-tighter tabular-nums" id="earnings-counter" data-target="{{ (int) round($homepageStats['paid']) }}">${{ number_format((float) $homepageStats['paid'], 0) }}</p>
                    @else
                        <p class="text-sm font-mono text-gray-400 mb-4 tracking-[0.2em] uppercase">{{ __('pages.welcome.stat_min_payout_label') }}</p>
                        <p class="text-5xl sm:text-6xl lg:text-7xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-electric-blue to-bright-magenta tracking-tighter tabular-nums">${{ number_format($minWithdraw, 2) }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Everything You Need (Bento Grid) -->
    <div class="bg-[#050505] relative py-24 sm:py-32 px-4 sm:px-8 overflow-hidden">
        <div class="max-w-7xl mx-auto relative z-10">
            <div class="mb-24 text-start gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.welcome.bento_h1') }}<br/>
                    <span class="text-gray-600">{{ __('pages.welcome.bento_h2') }}</span>
                </h2>
                <p class="text-xl text-gray-400 max-w-2xl font-light">
                    {{ __('pages.welcome.bento_sub') }}
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Item 1 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal flex flex-col justify-between h-full">
                    <div>
                        <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">monetization_on</span>
                        <h3 class="text-3xl font-bold text-white mb-4">{{ __('pages.welcome.bento_1_title') }}</h3>
                        <p class="text-gray-400 text-lg leading-relaxed">{{ __('pages.welcome.bento_1_desc') }}</p>
                    </div>
                </div>

                <!-- Item 2 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group relative overflow-hidden gsap-reveal flex flex-col justify-between h-full" style="transition-delay: 100ms;">
                    <div class="absolute top-0 right-0 w-64 h-64 bg-bright-magenta/20 blur-[100px]"></div>
                    <div>
                        <span class="material-symbols-outlined text-5xl text-bright-magenta mb-6 group-hover:scale-110 transition-transform relative z-10">analytics</span>
                        <h3 class="text-3xl font-bold text-white mb-4 relative z-10">{{ __('pages.welcome.bento_2_title') }}</h3>
                        <p class="text-gray-400 relative z-10 text-lg leading-relaxed">{{ __('pages.welcome.bento_2_desc') }}</p>
                    </div>
                </div>

                <!-- Item 3 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 200ms;">
                    <span class="material-symbols-outlined text-5xl text-gray-300 mb-6 group-hover:text-white transition-colors">bolt</span>
                    <h3 class="text-2xl font-bold text-white mb-3">{{ __('pages.welcome.bento_3_title') }}</h3>
                    <p class="text-gray-400 leading-relaxed">{{ __('pages.welcome.bento_3_desc', ['amount' => number_format($minWithdraw, 2)]) }}</p>
                </div>

                <!-- Item 4 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 300ms;">
                    <span class="material-symbols-outlined text-5xl text-gray-300 mb-6 group-hover:text-white transition-colors">api</span>
                    <h3 class="text-2xl font-bold text-white mb-3">{{ __('pages.welcome.bento_4_title') }}</h3>
                    <p class="text-gray-400 leading-relaxed">{{ __('pages.welcome.bento_4_desc') }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- How It Works (Steps) -->
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative border-t border-white/5">
        <div class="max-w-7xl mx-auto">
            <div class="mb-20 text-start gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.welcome.steps_h1') }}<br/>
                    <span class="text-gray-600">{{ __('pages.welcome.steps_h2') }}</span>
                </h2>
            </div>

            <div class="relative">
                <div class="hidden md:block absolute top-12 left-[16%] right-[16%] h-0.5 bg-gray-800 z-0"></div>
                <div class="hidden md:block absolute top-12 left-[16%] right-[16%] h-0.5 bg-gradient-to-r from-electric-blue to-bright-magenta z-0 opacity-50"></div>

                <div class="relative grid grid-cols-1 md:grid-cols-3 gap-12">
                    <div class="flex flex-col items-center text-center group gsap-reveal">
                        <div class="relative mb-8">
                            <div class="absolute inset-0 bg-electric-blue blur-xl opacity-20 group-hover:opacity-40 transition-opacity duration-300 rounded-full"></div>
                            <div class="flex items-center justify-center w-24 h-24 rounded-full bg-gray-900 border-2 border-electric-blue relative z-10 shadow-[0_0_15px_rgba(0,191,255,0.3)] group-hover:scale-110 transition-transform duration-300">
                                <span class="material-symbols-outlined text-5xl text-electric-blue">create</span>
                            </div>
                            <div class="absolute -top-2 -right-2 w-8 h-8 bg-electric-blue rounded-full flex items-center justify-center text-black font-bold border-2 border-gray-900 z-20">1</div>
                        </div>
                        <h3 class="text-2xl font-bold text-white mb-3">{{ __('pages.welcome.step_1_title') }}</h3>
                        <p class="text-gray-400 leading-relaxed px-4">{{ __('pages.welcome.step_1_desc') }}</p>
                    </div>

                    <div class="flex flex-col items-center text-center group gsap-reveal" style="transition-delay: 200ms;">
                        <div class="relative mb-8">
                            <div class="absolute inset-0 bg-white blur-xl opacity-10 group-hover:opacity-30 transition-opacity duration-300 rounded-full"></div>
                            <div class="flex items-center justify-center w-24 h-24 rounded-full bg-gray-900 border-2 border-white/50 relative z-10 shadow-[0_0_15px_rgba(255,255,255,0.1)] group-hover:scale-110 transition-transform duration-300">
                                <span class="material-symbols-outlined text-5xl text-white">link</span>
                            </div>
                            <div class="absolute -top-2 -right-2 w-8 h-8 bg-white text-black rounded-full flex items-center justify-center font-bold border-2 border-gray-900 z-20">2</div>
                        </div>
                        <h3 class="text-2xl font-bold text-white mb-3">{{ __('pages.welcome.step_2_title') }}</h3>
                        <p class="text-gray-400 leading-relaxed px-4">{{ __('pages.welcome.step_2_desc') }}</p>
                    </div>

                    <div class="flex flex-col items-center text-center group gsap-reveal" style="transition-delay: 400ms;">
                        <div class="relative mb-8">
                            <div class="absolute inset-0 bg-bright-magenta blur-xl opacity-20 group-hover:opacity-40 transition-opacity duration-300 rounded-full"></div>
                            <div class="flex items-center justify-center w-24 h-24 rounded-full bg-gray-900 border-2 border-bright-magenta relative z-10 shadow-[0_0_15px_rgba(255,0,255,0.3)] group-hover:scale-110 transition-transform duration-300">
                                <span class="material-symbols-outlined text-5xl text-bright-magenta">paid</span>
                            </div>
                            <div class="absolute -top-2 -right-2 w-8 h-8 bg-bright-magenta rounded-full flex items-center justify-center text-white font-bold border-2 border-gray-900 z-20">3</div>
                        </div>
                        <h3 class="text-2xl font-bold text-white mb-3">{{ __('pages.welcome.step_3_title') }}</h3>
                        <p class="text-gray-400 leading-relaxed px-4">{{ __('pages.welcome.step_3_desc') }}</p>
                    </div>
                </div>
            </div>

            <div class="mt-20 text-center gsap-reveal">
                <a class="inline-flex items-center gap-2 bg-gradient-to-r from-electric-blue to-bright-magenta text-white font-bold py-4 px-10 rounded-full hover:scale-105 hover:shadow-[0_0_20px_rgba(0,191,255,0.5)] transition-all duration-300 text-lg group" href="{{ route('register') }}">
                    <span>{{ __('pages.welcome.steps_cta') }}</span>
                    <span class="material-symbols-outlined transition-transform group-hover:translate-x-1">arrow_forward</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Ad Formats -->
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative border-t border-white/5">
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px] opacity-50"></div>
        <div class="max-w-7xl mx-auto relative z-10">
            <div class="mb-16 text-start gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.welcome.formats_h1') }}<br/>
                    <span class="text-gray-600">{{ __('pages.welcome.formats_h2') }}</span>
                </h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">aspect_ratio</span>
                    <h3 class="text-2xl font-bold text-white mb-4">{{ __('pages.welcome.format_1_title') }}</h3>
                    <p class="text-gray-400 leading-relaxed">{{ __('pages.welcome.format_1_desc') }}</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 100ms;">
                    <span class="material-symbols-outlined text-5xl text-bright-magenta mb-6 group-hover:scale-110 transition-transform">ad_units</span>
                    <h3 class="text-2xl font-bold text-white mb-4">{{ __('pages.welcome.format_2_title') }}</h3>
                    <p class="text-gray-400 leading-relaxed">{{ __('pages.welcome.format_2_desc') }}</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 200ms;">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">open_in_new</span>
                    <h3 class="text-2xl font-bold text-white mb-4">{{ __('pages.welcome.format_3_title') }}</h3>
                    <p class="text-gray-400 leading-relaxed">{{ __('pages.welcome.format_3_desc') }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Testimonials Section (Zero external broken image dependencies) -->
    <div class="bg-[#050505] relative py-24 sm:py-32 px-4 sm:px-8 border-t border-white/5">
        <div class="max-w-7xl mx-auto relative z-10">
            <div class="mb-16 text-start gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.welcome.stories_h1') }}<br/>
                    <span class="text-gray-600">{{ __('pages.welcome.stories_h2') }}</span>
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Card 1 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal flex flex-col">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 opacity-80 group-hover:scale-110 transition-transform">format_quote</span>
                    <p class="text-gray-300 flex-grow italic leading-relaxed text-lg mb-6">"{{ __('pages.welcome.story_1_quote') }}"</p>
                    <div class="flex items-center gap-4 pt-6 border-t border-white/5">
                        <div aria-hidden="true" class="w-12 h-12 rounded-full shrink-0 bg-gradient-to-br from-cyan-500 to-blue-600 p-[2px] shadow-lg shadow-cyan-500/20">
                            <div class="w-full h-full rounded-full bg-gray-950 flex items-center justify-center text-sm font-bold tracking-wider text-cyan-300">SJ</div>
                        </div>
                        <div>
                            <p class="font-bold text-white">Sarah J.</p>
                            <p class="text-sm text-gray-400">{{ __('pages.welcome.story_1_role') }}</p>
                        </div>
                    </div>
                </div>

                <!-- Card 2 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal flex flex-col" style="transition-delay: 100ms;">
                    <span class="material-symbols-outlined text-5xl text-bright-magenta mb-6 opacity-80 group-hover:scale-110 transition-transform">format_quote</span>
                    <p class="text-gray-300 flex-grow italic leading-relaxed text-lg mb-6">"{{ __('pages.welcome.story_2_quote') }}"</p>
                    <div class="flex items-center gap-4 pt-6 border-t border-white/5">
                        <div aria-hidden="true" class="w-12 h-12 rounded-full shrink-0 bg-gradient-to-br from-fuchsia-500 to-purple-600 p-[2px] shadow-lg shadow-fuchsia-500/20">
                            <div class="w-full h-full rounded-full bg-gray-950 flex items-center justify-center text-sm font-bold tracking-wider text-fuchsia-300">MR</div>
                        </div>
                        <div>
                            <p class="font-bold text-white">Mike R.</p>
                            <p class="text-sm text-gray-400">{{ __('pages.welcome.story_2_role') }}</p>
                        </div>
                    </div>
                </div>

                <!-- Card 3 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal flex flex-col" style="transition-delay: 200ms;">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 opacity-80 group-hover:scale-110 transition-transform">format_quote</span>
                    <p class="text-gray-300 flex-grow italic leading-relaxed text-lg mb-6">"{{ __('pages.welcome.story_3_quote') }}"</p>
                    <div class="flex items-center gap-4 pt-6 border-t border-white/5">
                        <div aria-hidden="true" class="w-12 h-12 rounded-full shrink-0 bg-gradient-to-br from-emerald-400 to-cyan-500 p-[2px] shadow-lg shadow-emerald-500/20">
                            <div class="w-full h-full rounded-full bg-gray-950 flex items-center justify-center text-sm font-bold tracking-wider text-emerald-300">AK</div>
                        </div>
                        <div>
                            <p class="font-bold text-white">Aisha K.</p>
                            <p class="text-sm text-gray-400">{{ __('pages.welcome.story_3_role') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom Slant Divider -->
        <div class="absolute bottom-0 left-0 w-full overflow-hidden leading-none z-20">
            <svg class="relative block w-[calc(100%+1.3px)] h-[50px]" data-name="Layer 1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none">
                <path d="M1200 120L0 16.48 0 0 1200 0 1200 120z" class="fill-background-dark"></path>
            </svg>
        </div>
    </div>

    <!-- Live Activity Feed (Seamless 2-Track -50% Marquee) -->
    <div class="bg-background-dark py-12 relative overflow-hidden border-b border-gray-800">
        <div class="max-w-7xl mx-auto px-4">
             <div class="flex items-center gap-3 mb-8 justify-center">
                <span class="relative flex h-3 w-3">
                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                  <span class="relative inline-flex rounded-full h-3 w-3 bg-green-500"></span>
                </span>
                <span class="text-sm font-mono text-green-400 uppercase tracking-widest">{{ __('pages.welcome.live_activity') }}</span>
            </div>
        </div>

        <div class="relative w-full overflow-hidden" dir="ltr">
            <div class="flex w-max animate-scroll-left hover:pause">
                @for ($track = 0; $track < 2; $track++)
                    <div class="flex items-center gap-8 pr-8 shrink-0" @if($track === 1) aria-hidden="true" @endif>
                        @for ($i = 0; $i < 2; $i++)
                            <div class="flex items-center gap-4 bg-gray-900/60 border border-gray-800 rounded-full px-6 py-3 whitespace-nowrap">
                                <span class="material-symbols-outlined text-electric-blue">link</span>
                                <p class="text-sm text-gray-300"><span class="font-bold text-white">DE</span> • /x9Kp2Q</p>
                            </div>
                            <div class="flex items-center gap-4 bg-gray-900/60 border border-gray-800 rounded-full px-6 py-3 whitespace-nowrap">
                                <span class="material-symbols-outlined text-bright-magenta">bolt</span>
                                <p class="text-sm text-gray-300"><span class="font-bold text-white">US</span> • <span class="font-semibold text-bright-magenta">Telegram +10%</span></p>
                            </div>
                            <div class="flex items-center gap-4 bg-gray-900/60 border border-gray-800 rounded-full px-6 py-3 whitespace-nowrap">
                                <span class="material-symbols-outlined text-electric-blue">link</span>
                                <p class="text-sm text-gray-300"><span class="font-bold text-white">GB</span> • API +12</p>
                            </div>
                            <div class="flex items-center gap-4 bg-gray-900/60 border border-gray-800 rounded-full px-6 py-3 whitespace-nowrap">
                                <span class="material-symbols-outlined text-green-400">account_balance_wallet</span>
                                <p class="text-sm text-gray-300">USDT • <span class="font-bold text-green-400">$52.10</span></p>
                            </div>
                        @endfor
                    </div>
                @endfor
            </div>
        </div>
    </div>

    <!-- Global CPM Rates (Synced Live from CpmRate Database) -->
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative border-t border-white/5">
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px] opacity-50"></div>
        <div class="max-w-7xl mx-auto relative z-10">
            <div class="mb-16 text-start gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.welcome.rates_h1') }}<br/>
                    <span class="text-gray-600">{{ __('pages.welcome.rates_h2') }}</span>
                </h2>
                <p class="text-gray-400 text-lg max-w-2xl">
                    {{ __('pages.welcome.rates_sub') }}
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 gsap-reveal">
                @foreach($topCountryRates as $idx => $country)
                    <div class="flex items-center justify-between p-6 rounded-2xl bg-white/5 hover:bg-white/10 border border-white/10 hover:border-electric-blue/30 transition-all duration-300 group">
                        <div class="flex items-center gap-4">
                            <span class="fi fi-{{ strtolower($country['iso_code']) }} fis rounded-lg shadow-lg transition-all duration-300" style="width: 40px; height: 30px;"></span>
                            <div>
                                <h4 class="text-white font-bold text-lg">{{ $country['name'] }}</h4>
                                <p class="text-gray-400 text-xs font-mono uppercase tracking-wider">{{ strtoupper($country['iso_code']) }} • {{ __('pages.welcome.live_base_cpm') }}</p>
                            </div>
                        </div>
                        <div class="text-end">
                            <p class="text-2xl font-bold {{ $idx === 3 ? 'text-bright-magenta' : 'text-electric-blue' }} tabular-nums">${{ number_format((float) $country['rate'], 2) }}</p>
                            <p class="text-xs text-gray-400 tracking-wider">{{ __('pages.welcome.per_1k_views') }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-12 flex flex-wrap items-center justify-center gap-4 gsap-reveal">
                <a class="inline-block border border-white/20 hover:bg-white/10 text-white font-bold py-4 px-10 rounded-full transition-all duration-300 tracking-wider text-sm" href="{{ $localeService->localizedUrl('payout.rates') }}">
                    {{ __('seo.nav.payout_rates') }}
                </a>
                <a class="inline-block bg-white/5 hover:bg-white/10 border border-cyan-500/30 text-cyan-300 font-bold py-4 px-8 rounded-full transition-all duration-300 tracking-wider text-sm" href="{{ $localeService->localizedUrl('seo.cpm-calculator') }}">
                    {{ __('seo.nav.cpm_calculator') }} →
                </a>
            </div>
        </div>
    </div>

    <!-- Earning Potential Calculator -->
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative overflow-hidden border-t border-white/5">
        <div class="max-w-5xl mx-auto relative z-10">
            <div class="mb-16 text-start gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.welcome.est_h1') }}<br/>
                    <span class="text-gray-600">{{ __('pages.welcome.est_h2') }}</span>
                </h2>
            </div>

            <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 backdrop-blur-md border border-gray-700/50 rounded-3xl p-8 md:p-12 shadow-2xl gsap-reveal">
                <div class="grid md:grid-cols-2 gap-12 items-center">
                    <div>
                        <label class="block text-lg text-gray-300 mb-6 font-medium" for="clicks-slider">{{ __('pages.welcome.est_clicks_label') }}</label>
                        <div class="relative">
                            <input class="w-full h-3 bg-gray-700 rounded-lg appearance-none cursor-pointer accent-electric-blue" id="clicks-slider" max="50000" min="1000" step="1000" type="range" value="10000"/>
                        </div>
                        <div class="flex justify-between text-sm text-gray-400 mt-4 font-mono tabular-nums">
                            <span>1,000</span>
                            <span class="font-bold text-electric-blue text-xl" id="clicks-display">10,000</span>
                            <span>50,000+</span>
                        </div>
                    </div>
                    <div class="text-center bg-gray-900/60 rounded-2xl p-8 border border-gray-700/40">
                        <p class="text-gray-400 mb-2 uppercase tracking-widest text-xs">{{ __('pages.welcome.est_monthly_label') }}</p>
                        <p class="text-5xl md:text-6xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-electric-blue to-bright-magenta tracking-tight tabular-nums" id="calculator-earnings">$50.00</p>
                    </div>
                </div>
                <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-4 border-t border-gray-700/50 pt-8">
                    <a class="inline-block bg-white text-gray-900 font-bold py-4 px-10 rounded-full hover:bg-gray-200 hover:scale-105 transition-all duration-300 text-lg shadow-lg" href="{{ route('register') }}">{{ __('pages.welcome.est_start_cta') }}</a>
                    <a class="inline-flex items-center gap-2 text-cyan-300 hover:text-white font-semibold py-3 px-6 rounded-full border border-cyan-500/30 hover:bg-white/5 transition-colors text-base" href="{{ $localeService->localizedUrl('seo.cpm-calculator') }}">
                        <span class="material-symbols-outlined text-lg">calculate</span>
                        <span>{{ __('pages.welcome.est_calc_cta') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Powerful Features -->
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative border-t border-white/5">
        <div class="max-w-7xl mx-auto relative z-10">
            <div class="mb-16 text-start gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.welcome.features_h1') }}<br/>
                    <span class="text-gray-600">{{ __('pages.welcome.features_h2') }}</span>
                </h2>
            </div>
            <div class="grid md:grid-cols-3 gap-6">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">monetization_on</span>
                    <h3 class="text-2xl font-bold text-white mb-4">{{ __('pages.welcome.feat_1_title') }}</h3>
                    <p class="text-gray-400 leading-relaxed">{{ __('pages.welcome.feat_1_desc') }}</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 100ms;">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">monitoring</span>
                    <h3 class="text-2xl font-bold text-white mb-4">{{ __('pages.welcome.feat_2_title') }}</h3>
                    <p class="text-gray-400 leading-relaxed">{{ __('pages.welcome.feat_2_desc') }}</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 200ms;">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">security</span>
                    <h3 class="text-2xl font-bold text-white mb-4">{{ __('pages.welcome.feat_3_title') }}</h3>
                    <p class="text-gray-400 leading-relaxed">{{ __('pages.welcome.feat_3_desc') }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Partnership Opportunities -->
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative border-t border-white/5">
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px] opacity-50"></div>
        <div class="max-w-5xl mx-auto relative z-10">
            <div class="mb-16 text-start gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.welcome.partner_h1') }}<br/>
                    <span class="text-gray-600">{{ __('pages.welcome.partner_h2') }}</span>
                </h2>
            </div>
            <div class="grid md:grid-cols-2 gap-6">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 flex flex-col items-start group gsap-reveal">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">campaign</span>
                    <h3 class="text-2xl font-bold mb-3 text-white">{{ __('pages.welcome.partner_1_title') }}</h3>
                    <p class="text-gray-400 mb-6 flex-grow leading-relaxed">{{ __('pages.welcome.partner_1_desc', ['rate' => $refRate]) }}</p>
                    <a class="font-bold text-electric-blue hover:text-white transition-colors duration-300 flex items-center gap-2 group mt-auto" href="{{ route('register') }}">
                        {{ __('pages.welcome.partner_1_cta') }} <span class="material-symbols-outlined transition-transform group-hover:translate-x-1">arrow_forward</span>
                    </a>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 flex flex-col items-start group gsap-reveal" style="transition-delay: 100ms;">
                    <span class="material-symbols-outlined text-5xl text-bright-magenta mb-6 group-hover:scale-110 transition-transform">business_center</span>
                    <h3 class="text-2xl font-bold mb-3 text-white">{{ __('pages.welcome.partner_2_title') }}</h3>
                    <p class="text-gray-400 mb-6 flex-grow leading-relaxed">{{ __('pages.welcome.partner_2_desc') }}</p>
                    <a class="font-bold text-bright-magenta hover:text-white transition-colors duration-300 flex items-center gap-2 group mt-auto" href="{{ $localeService->localizedUrl('api.documentation') }}">
                        {{ __('pages.welcome.partner_2_cta') }} <span class="material-symbols-outlined transition-transform group-hover:translate-x-1">arrow_forward</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- FAQ Section (No x-collapse height clipping) -->
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative overflow-hidden border-t border-white/5">
        <div class="max-w-4xl mx-auto relative z-10">
            <div class="mb-16 text-start gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.welcome.faq_h1') }}<br/>
                    <span class="text-gray-600">{{ __('pages.welcome.faq_h2') }}</span>
                </h2>
            </div>
            <div class="space-y-4 gsap-reveal" x-data="{ activeFaq: 1 }">
                <!-- FAQ 1 -->
                <div class="bg-gray-900/50 border border-gray-800 rounded-2xl overflow-hidden transition-all duration-300 hover:border-gray-700">
                    <button type="button" @click="activeFaq = activeFaq === 1 ? 0 : 1" :aria-expanded="activeFaq === 1 ? 'true' : 'false'" class="w-full text-start p-6 flex justify-between items-center gap-4 hover:bg-gray-800/40 transition-colors duration-200 cursor-pointer">
                        <h3 class="text-lg sm:text-xl font-semibold text-white">{{ __('pages.welcome.faq_1_q') }}</h3>
                        <span :class="{ 'rotate-45': activeFaq === 1 }" class="material-symbols-outlined text-electric-blue transform transition-transform duration-200 shrink-0">add</span>
                    </button>
                    <div x-cloak
                         x-show="activeFaq === 1"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-1"
                         class="px-6 pb-6 pt-1 text-gray-300 leading-relaxed">
                        <p>{{ __('pages.welcome.faq_1_a') }}</p>
                    </div>
                </div>

                <!-- FAQ 2 -->
                <div class="bg-gray-900/50 border border-gray-800 rounded-2xl overflow-hidden transition-all duration-300 hover:border-gray-700">
                    <button type="button" @click="activeFaq = activeFaq === 2 ? 0 : 2" :aria-expanded="activeFaq === 2 ? 'true' : 'false'" class="w-full text-start p-6 flex justify-between items-center gap-4 hover:bg-gray-800/40 transition-colors duration-200 cursor-pointer">
                        <h3 class="text-lg sm:text-xl font-semibold text-white">{{ __('pages.welcome.faq_2_q') }}</h3>
                        <span :class="{ 'rotate-45': activeFaq === 2 }" class="material-symbols-outlined text-bright-magenta transform transition-transform duration-200 shrink-0">add</span>
                    </button>
                    <div x-cloak
                         x-show="activeFaq === 2"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-1"
                         class="px-6 pb-6 pt-1 text-gray-300 leading-relaxed">
                        <p>{{ __('pages.welcome.faq_2_a') }} <a href="{{ $localeService->localizedUrl('payout.rates') }}" class="text-cyan-400 hover:underline">{{ __('seo.nav.payout_rates') }}</a> • <a href="{{ $localeService->localizedUrl('seo.cpm-calculator') }}" class="text-cyan-400 hover:underline">{{ __('seo.nav.cpm_calculator') }}</a></p>
                    </div>
                </div>

                <!-- FAQ 3 -->
                <div class="bg-gray-900/50 border border-gray-800 rounded-2xl overflow-hidden transition-all duration-300 hover:border-gray-700">
                    <button type="button" @click="activeFaq = activeFaq === 3 ? 0 : 3" :aria-expanded="activeFaq === 3 ? 'true' : 'false'" class="w-full text-start p-6 flex justify-between items-center gap-4 hover:bg-gray-800/40 transition-colors duration-200 cursor-pointer">
                        <h3 class="text-lg sm:text-xl font-semibold text-white">{{ __('pages.welcome.faq_3_q') }}</h3>
                        <span :class="{ 'rotate-45': activeFaq === 3 }" class="material-symbols-outlined text-electric-blue transform transition-transform duration-200 shrink-0">add</span>
                    </button>
                    <div x-cloak
                         x-show="activeFaq === 3"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-1"
                         class="px-6 pb-6 pt-1 text-gray-300 leading-relaxed">
                        <p>{{ __('pages.welcome.faq_3_a', ['amount' => number_format($minWithdraw, 2)]) }}</p>
                    </div>
                </div>

                <!-- FAQ 4 -->
                <div class="bg-gray-900/50 border border-gray-800 rounded-2xl overflow-hidden transition-all duration-300 hover:border-gray-700">
                    <button type="button" @click="activeFaq = activeFaq === 4 ? 0 : 4" :aria-expanded="activeFaq === 4 ? 'true' : 'false'" class="w-full text-start p-6 flex justify-between items-center gap-4 hover:bg-gray-800/40 transition-colors duration-200 cursor-pointer">
                        <h3 class="text-lg sm:text-xl font-semibold text-white">{{ __('pages.welcome.faq_4_q') }}</h3>
                        <span :class="{ 'rotate-45': activeFaq === 4 }" class="material-symbols-outlined text-bright-magenta transform transition-transform duration-200 shrink-0">add</span>
                    </button>
                    <div x-cloak
                         x-show="activeFaq === 4"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 -translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-1"
                         class="px-6 pb-6 pt-1 text-gray-300 leading-relaxed">
                        <p>{{ __('pages.welcome.faq_4_a') }} <a href="{{ $localeService->localizedUrl('terms.of.service') }}" class="text-cyan-400 hover:underline">{{ __('seo.footer.terms_of_service') }}</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Security Section -->
    <div class="bg-[#050505] py-24 px-4 sm:px-8 border-t border-white/5 relative">
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px] opacity-50"></div>
        <div class="max-w-5xl mx-auto text-start gsap-reveal relative z-10">
            <div class="mb-16">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.welcome.sec_h1') }}<br/>
                    <span class="text-gray-600">{{ __('pages.welcome.sec_h2') }}</span>
                </h2>
            </div>

            <div class="grid md:grid-cols-3 gap-6 text-start">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">lock</span>
                    <h3 class="text-2xl font-bold text-white mb-4">{{ __('pages.welcome.sec_1_title') }}</h3>
                    <p class="text-gray-400 leading-relaxed">{{ __('pages.welcome.sec_1_desc') }}</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 100ms;">
                    <span class="material-symbols-outlined text-5xl text-bright-magenta mb-6 group-hover:scale-110 transition-transform">shield</span>
                    <h3 class="text-2xl font-bold text-white mb-4">{{ __('pages.welcome.sec_2_title') }}</h3>
                    <p class="text-gray-400 leading-relaxed">{{ __('pages.welcome.sec_2_desc') }}</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 200ms;">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">privacy_tip</span>
                    <h3 class="text-2xl font-bold text-white mb-4">{{ __('pages.welcome.sec_3_title') }}</h3>
                    <p class="text-gray-400 leading-relaxed">{{ __('pages.welcome.sec_3_desc') }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Supported Payment Methods -->
    <div class="bg-[#050505] py-12 border-t border-white/5 overflow-hidden">
        <div class="max-w-7xl mx-auto px-8">
            <p class="text-center text-sm font-mono text-gray-400 mb-8 uppercase tracking-widest">{{ __('pages.welcome.payout_strip', ['amount' => number_format($minWithdraw, 2)]) }}</p>
            <div class="flex flex-wrap justify-center gap-8 md:gap-14 opacity-80 transition-all duration-500">
                <div class="flex items-center gap-2 text-xl md:text-2xl font-bold text-white hover:text-electric-blue transition-colors cursor-default"><span class="material-symbols-outlined text-electric-blue">payments</span> PayPal</div>
                <div class="flex items-center gap-2 text-xl md:text-2xl font-bold text-white hover:text-electric-blue transition-colors cursor-default"><span class="material-symbols-outlined text-bright-magenta">currency_bitcoin</span> Crypto (USDT / BTC)</div>
                <div class="flex items-center gap-2 text-xl md:text-2xl font-bold text-white hover:text-electric-blue transition-colors cursor-default"><span class="material-symbols-outlined text-electric-blue">account_balance</span> Bank Transfer</div>
                <div class="flex items-center gap-2 text-xl md:text-2xl font-bold text-white hover:text-electric-blue transition-colors cursor-default"><span class="material-symbols-outlined text-bright-magenta">account_balance_wallet</span> Papara</div>
            </div>
        </div>
    </div>

    @include('partials.footer')

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
    <script>
        (function () {
            // Slider Logic (independent of GSAP so it always works immediately)
            function bindCalculatorSlider() {
                const slider = document.getElementById('clicks-slider');
                const clicksDisplay = document.getElementById('clicks-display');
                const earningsDisplay = document.getElementById('calculator-earnings');

                if (slider && clicksDisplay && earningsDisplay) {
                    const updateSlider = (val) => {
                        const clicks = parseInt(val, 10) || 10000;
                        const earnings = (clicks / 1000) * 5;
                        clicksDisplay.innerText = clicks.toLocaleString('en-US');
                        earningsDisplay.innerText = '$' + earnings.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    };
                    slider.addEventListener('input', (e) => updateSlider(e.target.value));
                    updateSlider(slider.value);
                }
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', bindCalculatorSlider);
            } else {
                bindCalculatorSlider();
            }

            let gsapAttempts = 0;
            function initAnimations() {
                if (typeof gsap === 'undefined' || typeof ScrollTrigger === 'undefined') {
                    gsapAttempts++;
                    if (gsapAttempts < 40) {
                        setTimeout(initAnimations, 50);
                    } else {
                        document.querySelectorAll('.gsap-reveal').forEach((el) => {
                            el.style.opacity = '1';
                            el.style.transform = 'none';
                        });
                    }
                    return;
                }

                gsap.registerPlugin(ScrollTrigger);

                gsap.utils.toArray('.gsap-reveal').forEach((section) => {
                    gsap.from(section, {
                        scrollTrigger: {
                            trigger: section,
                            start: 'top 88%',
                            toggleActions: 'play none none none',
                            once: true
                        },
                        y: 40,
                        opacity: 0,
                        duration: 0.85,
                        ease: 'power3.out',
                        clearProps: 'opacity,transform'
                    });
                });

                const counters = { links: 0, earnings: 0 };
                const linksCounter = document.getElementById('links-counter');
                const earningsCounter = document.getElementById('earnings-counter');
                const statsSection = document.getElementById('stats-section');

                if (statsSection && (linksCounter || earningsCounter)) {
                    ScrollTrigger.create({
                        trigger: '#stats-section',
                        start: 'top 85%',
                        once: true,
                        onEnter: () => {
                            if (linksCounter && linksCounter.dataset.target) {
                                const targetLinks = parseInt(linksCounter.dataset.target, 10) || 0;
                                gsap.to(counters, {
                                    duration: 2.0,
                                    links: targetLinks,
                                    onUpdate: () => {
                                        linksCounter.textContent = Math.round(counters.links).toLocaleString('en-US');
                                    },
                                    ease: 'power2.out'
                                });
                            }
                            if (earningsCounter && earningsCounter.dataset.target) {
                                const targetEarnings = parseInt(earningsCounter.dataset.target, 10) || 0;
                                gsap.to(counters, {
                                    duration: 2.0,
                                    earnings: targetEarnings,
                                    onUpdate: () => {
                                        earningsCounter.textContent = '$' + Math.round(counters.earnings).toLocaleString('en-US');
                                    },
                                    ease: 'power2.out'
                                });
                            }
                        }
                    });
                }
            }

            window.addEventListener('load', function () {
                const heroSection = document.querySelector('.hero-section');
                if (heroSection) {
                    const grid = document.createElement('div');
                    grid.className = 'hero-grid';
                    heroSection.insertBefore(grid, heroSection.firstChild);

                    const spotlight = document.createElement('div');
                    spotlight.className = 'hero-spotlight';
                    heroSection.insertBefore(spotlight, heroSection.firstChild);
                }

                if ('requestIdleCallback' in window) {
                    requestIdleCallback(initAnimations, { timeout: 2000 });
                } else {
                    setTimeout(initAnimations, 100);
                }
            });
        })();
    </script>
    <style>
        @keyframes scroll-left {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }
        .animate-scroll-left {
            animation: scroll-left 32s linear infinite;
        }
        .pause:hover {
            animation-play-state: paused;
        }
        ::-webkit-scrollbar { width: 10px; }
        ::-webkit-scrollbar-track { background: #111827; }
        ::-webkit-scrollbar-thumb { background: #374151; border-radius: 5px; }
        ::-webkit-scrollbar-thumb:hover { background: #4B5563; }
        .text-gradient {
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-image: linear-gradient(to right, #00BFFF, #FF00FF);
        }
    </style>

    {{-- Custom Footer Code from Settings --}}
    {!! setting('footer_code', '') !!}
</body>
</html>
