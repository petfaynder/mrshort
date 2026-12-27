@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $schemaBuilder = app(\App\Services\Seo\SeoSchemaBuilder::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $canonicalUrl = $localeService->localizedUrl('cookie.policy');
    $schemas = [
        $schemaBuilder->breadcrumb([
            ['name' => 'Home', 'url' => $localeService->localizedUrl('home')],
            ['name' => __('seo.footer.cookie_policy'), 'url' => $canonicalUrl],
        ]),
    ];
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <x-seo-head
        :title="'Cookie Policy - ' . $siteName"
        :description="$siteName . ' Cookie Policy — Learn how we use essential, preference, analytics, and advertising cookies.'"
        :canonical="$canonicalUrl"
        :schemas="$schemas"
    />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    <main class="pt-32 pb-24 px-4 sm:px-8">
        <div class="max-w-4xl mx-auto">
            <div class="mb-12">
                <h1 class="text-5xl md:text-7xl font-bold tracking-tighter text-white mb-6 leading-none">
                    COOKIE<br/>
                    <span class="text-cyan-400">POLICY.</span>
                </h1>
                <p class="text-gray-400 text-lg">Last updated: 2026</p>
            </div>

            <div class="prose prose-invert prose-lg max-w-none">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-8 md:p-12 space-y-8">

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">cookie</span>
                            What Are Cookies?
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            Cookies are small text files stored by your browser when you visit a website. They keep your login session secure, remember your consent choices, protect publishers against automated click fraud, and help deliver relevant advertisements.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">list</span>
                            Types of Cookies We Use
                        </h2>
                        <div class="space-y-6">
                            <div class="bg-gray-900/50 rounded-2xl p-6 border border-gray-800">
                                <h3 class="text-xl font-bold text-electric-blue mb-3">Essential Cookies</h3>
                                <p class="text-gray-300 leading-relaxed">
                                    Required for core functionality including CSRF protection, session authentication, referral attribution (<code class="text-cyan-300">mrshort_ref</code>), and storing your cookie banner choice (<code class="text-cyan-300">mrshort_cookie_consent</code>).
                                </p>
                            </div>

                            <div class="bg-gray-900/50 rounded-2xl p-6 border border-gray-800">
                                <h3 class="text-xl font-bold text-bright-magenta mb-3">Analytics Cookies</h3>
                                <p class="text-gray-300 leading-relaxed">
                                    Help us understand aggregate traffic patterns, page load performance, and feature usage so we can improve {{ $siteName }}.
                                </p>
                            </div>

                            <div class="bg-gray-900/50 rounded-2xl p-6 border border-gray-800">
                                <h3 class="text-xl font-bold text-electric-blue mb-3">Advertising &amp; Frequency-Cap Cookies</h3>
                                <p class="text-gray-300 leading-relaxed">
                                    Used on monetized short-link interstitial pages to cap how often a visitor sees an ad, verify unique human visits, and accurately credit publisher earnings.
                                </p>
                            </div>

                            <div class="bg-gray-900/50 rounded-2xl p-6 border border-gray-800">
                                <h3 class="text-xl font-bold text-bright-magenta mb-3">Preference Cookies</h3>
                                <p class="text-gray-300 leading-relaxed">
                                    Remember your interface preferences such as dark/light dashboard theme and display settings across visits.
                                </p>
                            </div>
                        </div>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">settings</span>
                            Managing Your Cookie Preferences
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            When you first visit {{ $siteName }}, our consent banner lets you choose between <strong class="text-white">Accept All</strong> and <strong class="text-white">Essential Only</strong>. You can also clear or block cookies anytime in your browser settings. Note that blocking essential cookies may prevent logging into your publisher dashboard.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">mail</span>
                            Contact Us
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            Questions about our use of cookies? Visit our <a href="{{ $localeService->localizedUrl('contact') }}" class="text-cyan-400 hover:underline">Contact Page</a> or email <a href="mailto:support@mrshort.io" class="text-cyan-400 hover:underline">support@mrshort.io</a>.
                        </p>
                    </section>

                </div>
            </div>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
