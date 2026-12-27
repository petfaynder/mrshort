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
        :title="setting('seo_meta_title', $siteName . ' - Monetize Your Links | Highest CPM Rates')"
        :description="setting('seo_description', 'Turn your links into revenue. Get the highest CPM rates in the industry, instant payouts, and powerful analytics.')"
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
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative border-t border-white/5" id="stats-section">
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px] opacity-50"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-8 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12 lg:gap-16 text-center md:text-left">
                <div class="gsap-reveal">
                    <p class="text-sm font-mono text-gray-400 mb-4 tracking-[0.2em] uppercase">Total Links Shortened</p>
                    <p class="text-5xl sm:text-6xl lg:text-7xl font-bold text-white tracking-tighter tabular-nums" id="links-counter">28,453,987</p>
                </div>
                <div class="gsap-reveal" style="transition-delay: 100ms;">
                    <p class="text-sm font-mono text-gray-400 mb-4 tracking-[0.2em] uppercase">Paid to Creators</p>
                    <p class="text-5xl sm:text-6xl lg:text-7xl font-bold text-transparent bg-clip-text bg-gradient-to-r from-electric-blue to-bright-magenta tracking-tighter tabular-nums" id="earnings-counter">$1,242,270</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Everything You Need (Bento Grid) -->
    <div class="bg-[#050505] relative py-24 sm:py-32 px-4 sm:px-8 overflow-hidden">
        <div class="max-w-7xl mx-auto relative z-10">
            <div class="mb-24 text-left gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    EVERYTHING<br/>
                    <span class="text-gray-600">YOU NEED.</span>
                </h2>
                <p class="text-xl text-gray-400 max-w-2xl font-light">
                    A suite of powerful tools designed to maximize your revenue and simplify your workflow.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Item 1 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal flex flex-col justify-between h-full">
                    <div>
                        <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">monetization_on</span>
                        <h3 class="text-3xl font-bold text-white mb-4">Maximum Monetization</h3>
                        <p class="text-gray-400 text-lg leading-relaxed">We offer the highest CPM rates in the industry, optimized for every country and device type, plus stackable VIP and Telegram +10% bonuses.</p>
                    </div>
                </div>

                <!-- Item 2 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group relative overflow-hidden gsap-reveal flex flex-col justify-between h-full" style="transition-delay: 100ms;">
                    <div class="absolute top-0 right-0 w-64 h-64 bg-bright-magenta/20 blur-[100px]"></div>
                    <div>
                        <span class="material-symbols-outlined text-5xl text-bright-magenta mb-6 group-hover:scale-110 transition-transform relative z-10">analytics</span>
                        <h3 class="text-3xl font-bold text-white mb-4 relative z-10">Real-Time Analytics</h3>
                        <p class="text-gray-400 relative z-10 text-lg leading-relaxed">Detailed insights into your traffic sources, countries, device types, and per-click earnings in real time.</p>
                    </div>
                </div>

                <!-- Item 3 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 200ms;">
                    <span class="material-symbols-outlined text-5xl text-gray-300 mb-6 group-hover:text-white transition-colors">bolt</span>
                    <h3 class="text-2xl font-bold text-white mb-3">Fast On-Demand Payouts</h3>
                    <p class="text-gray-400 leading-relaxed">Request fast withdrawals anytime starting from ${{ number_format($minWithdraw, 2) }} via PayPal, Crypto (USDT/BTC), Bank Transfer, and Papara.</p>
                </div>

                <!-- Item 4 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 300ms;">
                    <span class="material-symbols-outlined text-5xl text-gray-300 mb-6 group-hover:text-white transition-colors">api</span>
                    <h3 class="text-2xl font-bold text-white mb-3">Developer &amp; Bot API</h3>
                    <p class="text-gray-400 leading-relaxed">Robust REST API, Full Page Script, WordPress integration, and Quick API support for Telegram bots.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- How It Works (Steps) -->
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative border-t border-white/5">
        <div class="max-w-7xl mx-auto">
            <div class="mb-20 text-left gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    SIMPLE<br/>
                    <span class="text-gray-600">STEPS.</span>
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
                        <h3 class="text-2xl font-bold text-white mb-3">Create an Account</h3>
                        <p class="text-gray-400 leading-relaxed px-4">Sign up for a free account in seconds. All you need is an email to get started.</p>
                    </div>

                    <div class="flex flex-col items-center text-center group gsap-reveal" style="transition-delay: 200ms;">
                        <div class="relative mb-8">
                            <div class="absolute inset-0 bg-white blur-xl opacity-10 group-hover:opacity-30 transition-opacity duration-300 rounded-full"></div>
                            <div class="flex items-center justify-center w-24 h-24 rounded-full bg-gray-900 border-2 border-white/50 relative z-10 shadow-[0_0_15px_rgba(255,255,255,0.1)] group-hover:scale-110 transition-transform duration-300">
                                <span class="material-symbols-outlined text-5xl text-white">link</span>
                            </div>
                            <div class="absolute -top-2 -right-2 w-8 h-8 bg-white text-black rounded-full flex items-center justify-center font-bold border-2 border-gray-900 z-20">2</div>
                        </div>
                        <h3 class="text-2xl font-bold text-white mb-3">Shorten Your Link</h3>
                        <p class="text-gray-400 leading-relaxed px-4">Paste your long URL into our tool to create a shortened, monetized link instantly.</p>
                    </div>

                    <div class="flex flex-col items-center text-center group gsap-reveal" style="transition-delay: 400ms;">
                        <div class="relative mb-8">
                            <div class="absolute inset-0 bg-bright-magenta blur-xl opacity-20 group-hover:opacity-40 transition-opacity duration-300 rounded-full"></div>
                            <div class="flex items-center justify-center w-24 h-24 rounded-full bg-gray-900 border-2 border-bright-magenta relative z-10 shadow-[0_0_15px_rgba(255,0,255,0.3)] group-hover:scale-110 transition-transform duration-300">
                                <span class="material-symbols-outlined text-5xl text-bright-magenta">paid</span>
                            </div>
                            <div class="absolute -top-2 -right-2 w-8 h-8 bg-bright-magenta rounded-full flex items-center justify-center text-white font-bold border-2 border-gray-900 z-20">3</div>
                        </div>
                        <h3 class="text-2xl font-bold text-white mb-3">Earn Money</h3>
                        <p class="text-gray-400 leading-relaxed px-4">Share your new link and get paid for every valid click based on live country CPM rates.</p>
                    </div>
                </div>
            </div>

            <div class="mt-20 text-center gsap-reveal">
                <a class="inline-flex items-center gap-2 bg-gradient-to-r from-electric-blue to-bright-magenta text-white font-bold py-4 px-10 rounded-full hover:scale-105 hover:shadow-[0_0_20px_rgba(0,191,255,0.5)] transition-all duration-300 text-lg group" href="{{ route('register') }}">
                    <span>Start Monetizing Now</span>
                    <span class="material-symbols-outlined transition-transform group-hover:translate-x-1">arrow_forward</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Ad Formats -->
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative border-t border-white/5">
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px] opacity-50"></div>
        <div class="max-w-7xl mx-auto relative z-10">
            <div class="mb-16 text-left gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    AD<br/>
                    <span class="text-gray-600">FORMATS.</span>
                </h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">aspect_ratio</span>
                    <h3 class="text-2xl font-bold text-white mb-4">Interstitial</h3>
                    <p class="text-gray-400 leading-relaxed">Clean, content-aware interstitial steps between page transitions. High CPM and high visitor completion.</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 100ms;">
                    <span class="material-symbols-outlined text-5xl text-bright-magenta mb-6 group-hover:scale-110 transition-transform">ad_units</span>
                    <h3 class="text-2xl font-bold text-white mb-4">Banner Ads</h3>
                    <p class="text-gray-400 leading-relaxed">Responsive display banners across desktop and mobile viewports. Non-intrusive and user-friendly.</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 200ms;">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">open_in_new</span>
                    <h3 class="text-2xl font-bold text-white mb-4">Pop-under</h3>
                    <p class="text-gray-400 leading-relaxed">High-yield advertiser campaigns optimized automatically per visitor geography.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Testimonials Section (Zero external broken image dependencies) -->
    <div class="bg-[#050505] relative py-24 sm:py-32 px-4 sm:px-8 border-t border-white/5">
        <div class="max-w-7xl mx-auto relative z-10">
            <div class="mb-16 text-left gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    USER<br/>
                    <span class="text-gray-600">STORIES.</span>
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Card 1 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal flex flex-col">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 opacity-80 group-hover:scale-110 transition-transform">format_quote</span>
                    <p class="text-gray-300 flex-grow italic leading-relaxed text-lg mb-6">"This is hands-down the best link monetization service I've ever used. The CPM rates are fantastic, and the dashboard is incredibly intuitive. I saw my earnings double in the first month!"</p>
                    <div class="flex items-center pt-6 border-t border-white/5">
                        <div aria-hidden="true" class="w-12 h-12 rounded-full mr-4 shrink-0 bg-gradient-to-br from-cyan-500 to-blue-600 p-[2px] shadow-lg shadow-cyan-500/20">
                            <div class="w-full h-full rounded-full bg-gray-950 flex items-center justify-center text-sm font-bold tracking-wider text-cyan-300">SJ</div>
                        </div>
                        <div>
                            <p class="font-bold text-white">Sarah J.</p>
                            <p class="text-sm text-gray-400">Content Creator</p>
                        </div>
                    </div>
                </div>

                <!-- Card 2 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal flex flex-col" style="transition-delay: 100ms;">
                    <span class="material-symbols-outlined text-5xl text-bright-magenta mb-6 opacity-80 group-hover:scale-110 transition-transform">format_quote</span>
                    <p class="text-gray-300 flex-grow italic leading-relaxed text-lg mb-6">"The API integration was a breeze. We've automated our entire link shortening process and it's been a game-changer for our community channels. Reliable, fast, and profitable."</p>
                    <div class="flex items-center pt-6 border-t border-white/5">
                        <div aria-hidden="true" class="w-12 h-12 rounded-full mr-4 shrink-0 bg-gradient-to-br from-fuchsia-500 to-purple-600 p-[2px] shadow-lg shadow-fuchsia-500/20">
                            <div class="w-full h-full rounded-full bg-gray-950 flex items-center justify-center text-sm font-bold tracking-wider text-fuchsia-300">MR</div>
                        </div>
                        <div>
                            <p class="font-bold text-white">Mike R.</p>
                            <p class="text-sm text-gray-400">App Developer</p>
                        </div>
                    </div>
                </div>

                <!-- Card 3 -->
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal flex flex-col" style="transition-delay: 200ms;">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 opacity-80 group-hover:scale-110 transition-transform">format_quote</span>
                    <p class="text-gray-300 flex-grow italic leading-relaxed text-lg mb-6">"I love the global reach and competitive rates for my audience. On-demand USDT and PayPal payouts arrive fast, and the support team is genuinely helpful."</p>
                    <div class="flex items-center pt-6 border-t border-white/5">
                        <div aria-hidden="true" class="w-12 h-12 rounded-full mr-4 shrink-0 bg-gradient-to-br from-emerald-400 to-cyan-500 p-[2px] shadow-lg shadow-emerald-500/20">
                            <div class="w-full h-full rounded-full bg-gray-950 flex items-center justify-center text-sm font-bold tracking-wider text-emerald-300">AK</div>
                        </div>
                        <div>
                            <p class="font-bold text-white">Aisha K.</p>
                            <p class="text-sm text-gray-400">Tech Blogger</p>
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
                <span class="text-sm font-mono text-green-400 uppercase tracking-widest">Live Activity</span>
            </div>
        </div>

        <div class="relative w-full overflow-hidden">
            <div class="flex w-max animate-scroll-left hover:pause">
                @for ($track = 0; $track < 2; $track++)
                    <div class="flex items-center gap-8 pr-8 shrink-0" @if($track === 1) aria-hidden="true" @endif>
                        @for ($i = 0; $i < 2; $i++)
                            <div class="flex items-center gap-4 bg-gray-900/60 border border-gray-800 rounded-full px-6 py-3 whitespace-nowrap">
                                <span class="material-symbols-outlined text-electric-blue">link</span>
                                <p class="text-sm text-gray-300"><span class="font-bold text-white">Publisher in Germany</span> shortened a new link</p>
                            </div>
                            <div class="flex items-center gap-4 bg-gray-900/60 border border-gray-800 rounded-full px-6 py-3 whitespace-nowrap">
                                <span class="material-symbols-outlined text-bright-magenta">bolt</span>
                                <p class="text-sm text-gray-300"><span class="font-bold text-white">Creator in United States</span> unlocked <span class="font-semibold text-bright-magenta">+10% Telegram Bonus</span></p>
                            </div>
                            <div class="flex items-center gap-4 bg-gray-900/60 border border-gray-800 rounded-full px-6 py-3 whitespace-nowrap">
                                <span class="material-symbols-outlined text-electric-blue">link</span>
                                <p class="text-sm text-gray-300"><span class="font-bold text-white">Publisher in United Kingdom</span> batch-shortened 12 links</p>
                            </div>
                            <div class="flex items-center gap-4 bg-gray-900/60 border border-gray-800 rounded-full px-6 py-3 whitespace-nowrap">
                                <span class="material-symbols-outlined text-green-400">account_balance_wallet</span>
                                <p class="text-sm text-gray-300">USDT payout of <span class="font-bold text-green-400">$52.10</span> completed</p>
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
            <div class="mb-16 text-left gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    GLOBAL<br/>
                    <span class="text-gray-600">RATES.</span>
                </h2>
                <p class="text-gray-400 text-lg max-w-2xl">
                    Live top country base rates per 1,000 valid views — boostable by up to +30% with VIP tiers and verified Telegram traffic.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 gsap-reveal">
                @foreach($topCountryRates as $idx => $country)
                    <div class="flex items-center justify-between p-6 rounded-2xl bg-white/5 hover:bg-white/10 border border-white/10 hover:border-electric-blue/30 transition-all duration-300 group">
                        <div class="flex items-center gap-4">
                            <span class="fi fi-{{ strtolower($country['iso_code']) }} fis rounded-lg shadow-lg transition-all duration-300" style="width: 40px; height: 30px;"></span>
                            <div>
                                <h4 class="text-white font-bold text-lg">{{ $country['name'] }}</h4>
                                <p class="text-gray-400 text-xs font-mono uppercase tracking-wider">{{ strtoupper($country['iso_code']) }} • Live Base CPM</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-2xl font-bold {{ $idx === 3 ? 'text-bright-magenta' : 'text-electric-blue' }} tabular-nums">${{ number_format((float) $country['rate'], 2) }}</p>
                            <p class="text-xs text-gray-400 tracking-wider">PER 1,000 VIEWS</p>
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
            <div class="mb-16 text-left gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    ESTIMATE<br/>
                    <span class="text-gray-600">EARNINGS.</span>
                </h2>
            </div>

            <div class="bg-gradient-to-br from-gray-800/80 to-gray-900/80 backdrop-blur-md border border-gray-700/50 rounded-3xl p-8 md:p-12 shadow-2xl gsap-reveal">
                <div class="grid md:grid-cols-2 gap-12 items-center">
                    <div>
                        <label class="block text-lg text-gray-300 mb-6 font-medium" for="clicks-slider">Monthly Valid Clicks</label>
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
                        <p class="text-gray-400 mb-2 uppercase tracking-widest text-xs">Estimated Monthly Earnings ($5.00 Blended CPM)</p>
                        <p class="text-5xl md:text-6xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-electric-blue to-bright-magenta tracking-tight tabular-nums" id="calculator-earnings">$50.00</p>
                    </div>
                </div>
                <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-4 border-t border-gray-700/50 pt-8">
                    <a class="inline-block bg-white text-gray-900 font-bold py-4 px-10 rounded-full hover:bg-gray-200 hover:scale-105 transition-all duration-300 text-lg shadow-lg" href="{{ route('register') }}">Start Earning Now</a>
                    <a class="inline-flex items-center gap-2 text-cyan-300 hover:text-white font-semibold py-3 px-6 rounded-full border border-cyan-500/30 hover:bg-white/5 transition-colors text-base" href="{{ $localeService->localizedUrl('seo.cpm-calculator') }}">
                        <span class="material-symbols-outlined text-lg">calculate</span>
                        <span>Calculate by Country &amp; VIP Tier</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Powerful Features -->
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative border-t border-white/5">
        <div class="max-w-7xl mx-auto relative z-10">
            <div class="mb-16 text-left gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    POWERFUL<br/>
                    <span class="text-gray-600">FEATURES.</span>
                </h2>
            </div>
            <div class="grid md:grid-cols-3 gap-6">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">monetization_on</span>
                    <h3 class="text-2xl font-bold text-white mb-4">Monetization</h3>
                    <p class="text-gray-400 leading-relaxed">Turn your links into a passive revenue stream. Effortlessly monetize every click with smart ad optimization.</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 100ms;">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">monitoring</span>
                    <h3 class="text-2xl font-bold text-white mb-4">Real-Time Analytics</h3>
                    <p class="text-gray-400 leading-relaxed">Track every click and analyze your performance with a responsive visual dashboard.</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 200ms;">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">security</span>
                    <h3 class="text-2xl font-bold text-white mb-4">Ironclad Security</h3>
                    <p class="text-gray-400 leading-relaxed">Your links and visitors are protected with automated safety scanning and anti-fraud filtering.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Partnership Opportunities -->
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative border-t border-white/5">
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px] opacity-50"></div>
        <div class="max-w-5xl mx-auto relative z-10">
            <div class="mb-16 text-left gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    PARTNER<br/>
                    <span class="text-gray-600">WITH US.</span>
                </h2>
            </div>
            <div class="grid md:grid-cols-2 gap-6">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 flex flex-col items-start group gsap-reveal">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">campaign</span>
                    <h3 class="text-2xl font-bold mb-3 text-white">Affiliate Program</h3>
                    <p class="text-gray-400 mb-6 flex-grow leading-relaxed">Invite fellow creators and earn {{ (int) setting('referral_commission_rate', 15) }}% lifetime commission on their publisher earnings with transparent per-click tracking.</p>
                    <a class="font-bold text-electric-blue hover:text-white transition-colors duration-300 flex items-center group mt-auto" href="{{ route('register') }}">
                        Become an Affiliate <span class="material-symbols-outlined ml-2 transition-transform group-hover:translate-x-1">arrow_forward</span>
                    </a>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 flex flex-col items-start group gsap-reveal" style="transition-delay: 100ms;">
                    <span class="material-symbols-outlined text-5xl text-bright-magenta mb-6 group-hover:scale-110 transition-transform">business_center</span>
                    <h3 class="text-2xl font-bold mb-3 text-white">API Integration</h3>
                    <p class="text-gray-400 mb-6 flex-grow leading-relaxed">Integrate our link monetization engine into your site, app, or Telegram bot with our REST API and AdLinkFly-compatible Quick API.</p>
                    <a class="font-bold text-bright-magenta hover:text-white transition-colors duration-300 flex items-center group mt-auto" href="{{ $localeService->localizedUrl('api.documentation') }}">
                        Explore API Docs <span class="material-symbols-outlined ml-2 transition-transform group-hover:translate-x-1">arrow_forward</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- FAQ Section (No x-collapse height clipping) -->
    <div class="bg-[#050505] py-24 sm:py-32 px-4 sm:px-8 relative overflow-hidden border-t border-white/5">
        <div class="max-w-4xl mx-auto relative z-10">
            <div class="mb-16 text-left gsap-reveal">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    COMMON<br/>
                    <span class="text-gray-600">QUESTIONS.</span>
                </h2>
            </div>
            <div class="space-y-4 gsap-reveal" x-data="{ activeFaq: 1 }">
                <!-- FAQ 1 -->
                <div class="bg-gray-900/50 border border-gray-800 rounded-2xl overflow-hidden transition-all duration-300 hover:border-gray-700">
                    <button type="button" @click="activeFaq = activeFaq === 1 ? 0 : 1" :aria-expanded="activeFaq === 1 ? 'true' : 'false'" class="w-full text-left p-6 flex justify-between items-center gap-4 hover:bg-gray-800/40 transition-colors duration-200 cursor-pointer">
                        <h3 class="text-lg sm:text-xl font-semibold text-white">What is a monetized link shortener?</h3>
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
                        <p>A monetized link shortener converts your long URLs into compact short links. When visitors open your short link, they pass through a fast, mobile-friendly ad step before reaching the destination URL, and you earn advertising revenue for every valid view.</p>
                    </div>
                </div>

                <!-- FAQ 2 -->
                <div class="bg-gray-900/50 border border-gray-800 rounded-2xl overflow-hidden transition-all duration-300 hover:border-gray-700">
                    <button type="button" @click="activeFaq = activeFaq === 2 ? 0 : 2" :aria-expanded="activeFaq === 2 ? 'true' : 'false'" class="w-full text-left p-6 flex justify-between items-center gap-4 hover:bg-gray-800/40 transition-colors duration-200 cursor-pointer">
                        <h3 class="text-lg sm:text-xl font-semibold text-white">How much can I earn?</h3>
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
                        <p>Your earnings depend on your visitors' country CPM (Cost Per 1,000 Views) plus your active bonuses. You can stack up to +20% VIP tier boosts and an extra +10% verified Telegram traffic bonus. Check our <a href="{{ $localeService->localizedUrl('payout.rates') }}" class="text-cyan-400 hover:underline">{{ __('seo.nav.payout_rates') }}</a> or <a href="{{ $localeService->localizedUrl('seo.cpm-calculator') }}" class="text-cyan-400 hover:underline">{{ __('seo.nav.cpm_calculator') }}</a> for live figures.</p>
                    </div>
                </div>

                <!-- FAQ 3 -->
                <div class="bg-gray-900/50 border border-gray-800 rounded-2xl overflow-hidden transition-all duration-300 hover:border-gray-700">
                    <button type="button" @click="activeFaq = activeFaq === 3 ? 0 : 3" :aria-expanded="activeFaq === 3 ? 'true' : 'false'" class="w-full text-left p-6 flex justify-between items-center gap-4 hover:bg-gray-800/40 transition-colors duration-200 cursor-pointer">
                        <h3 class="text-lg sm:text-xl font-semibold text-white">What are the payment methods and minimum payout?</h3>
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
                        <p>We support fast, on-demand payouts via PayPal, Crypto (USDT/BTC), Bank Transfer, and Papara. You can request a withdrawal anytime once your balance reaches ${{ number_format($minWithdraw, 2) }} — with daily processing and 0% platform withdrawal fees.</p>
                    </div>
                </div>

                <!-- FAQ 4 -->
                <div class="bg-gray-900/50 border border-gray-800 rounded-2xl overflow-hidden transition-all duration-300 hover:border-gray-700">
                    <button type="button" @click="activeFaq = activeFaq === 4 ? 0 : 4" :aria-expanded="activeFaq === 4 ? 'true' : 'false'" class="w-full text-left p-6 flex justify-between items-center gap-4 hover:bg-gray-800/40 transition-colors duration-200 cursor-pointer">
                        <h3 class="text-lg sm:text-xl font-semibold text-white">Are there any restrictions on links?</h3>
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
                        <p>Yes. Shortening links to malware, phishing, adult/explicit material, copyright infringement, bot/traffic-exchange clicks, or illegal content is strictly prohibited under our <a href="{{ $localeService->localizedUrl('terms.of.service') }}" class="text-cyan-400 hover:underline">{{ __('seo.footer.terms_of_service') }}</a>.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Security Section -->
    <div class="bg-[#050505] py-24 px-4 sm:px-8 border-t border-white/5 relative">
        <div class="absolute inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px] opacity-50"></div>
        <div class="max-w-5xl mx-auto text-left gsap-reveal relative z-10">
            <div class="mb-16">
                 <h2 class="text-6xl md:text-8xl font-bold tracking-tighter text-white mb-6 leading-none">
                    SECURE<br/>
                    <span class="text-gray-600">PLATFORM.</span>
                </h2>
            </div>

            <div class="grid md:grid-cols-3 gap-6 text-left">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">lock</span>
                    <h3 class="text-2xl font-bold text-white mb-4">Encryption</h3>
                    <p class="text-gray-400 leading-relaxed">All data is secured with industry-standard TLS encryption protocols.</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 100ms;">
                    <span class="material-symbols-outlined text-5xl text-bright-magenta mb-6 group-hover:scale-110 transition-transform">shield</span>
                    <h3 class="text-2xl font-bold text-white mb-4">Fraud Protection</h3>
                    <p class="text-gray-400 leading-relaxed">Automated anti-bot verification protects publisher rates and advertiser quality.</p>
                </div>
                <div class="bg-white/5 border border-white/10 rounded-3xl p-10 hover:border-white/20 transition-all duration-300 group gsap-reveal" style="transition-delay: 200ms;">
                    <span class="material-symbols-outlined text-5xl text-electric-blue mb-6 group-hover:scale-110 transition-transform">privacy_tip</span>
                    <h3 class="text-2xl font-bold text-white mb-4">Privacy First</h3>
                    <p class="text-gray-400 leading-relaxed">GDPR &amp; CCPA aligned data handling. Your privacy is our top priority.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Supported Payment Methods -->
    <div class="bg-[#050505] py-12 border-t border-white/5 overflow-hidden">
        <div class="max-w-7xl mx-auto px-8">
            <p class="text-center text-sm font-mono text-gray-400 mb-8 uppercase tracking-widest">Fast On-Demand Withdrawals From ${{ number_format($minWithdraw, 2) }} Via</p>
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

                if (linksCounter && earningsCounter) {
                    ScrollTrigger.create({
                        trigger: '#stats-section',
                        start: 'top 85%',
                        once: true,
                        onEnter: () => {
                            gsap.to(counters, {
                                duration: 2.0,
                                links: 28453987,
                                onUpdate: () => {
                                    linksCounter.textContent = Math.round(counters.links).toLocaleString('en-US');
                                },
                                ease: 'power2.out'
                            });
                            gsap.to(counters, {
                                duration: 2.0,
                                earnings: 1242270,
                                onUpdate: () => {
                                    earningsCounter.textContent = '$' + Math.round(counters.earnings).toLocaleString('en-US');
                                },
                                ease: 'power2.out'
                            });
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
