@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $schemaBuilder = app(\App\Services\Seo\SeoSchemaBuilder::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $canonicalUrl = $localeService->localizedUrl('terms.of.service');
    $schemas = [
        $schemaBuilder->breadcrumb([
            ['name' => 'Home', 'url' => $localeService->localizedUrl('home')],
            ['name' => __('seo.footer.terms_of_service'), 'url' => $canonicalUrl],
        ]),
    ];
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <x-seo-head
        :title="'Terms of Service - ' . $siteName"
        :description="$siteName . ' Terms of Service — Read our publisher terms, acceptable use rules, and payout guidelines.'"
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
                    TERMS OF<br/>
                    <span class="text-cyan-400">SERVICE.</span>
                </h1>
                <p class="text-gray-400 text-lg">Last updated: 2026</p>
            </div>

            <div class="prose prose-invert prose-lg max-w-none">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-8 md:p-12 space-y-8">

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">gavel</span>
                            Agreement to Terms
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            By accessing or using {{ $siteName }} ("Service"), you agree to be bound by these Terms of Service ("Terms"). If you do not agree to these Terms, you may not use the Service.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">description</span>
                            Description of Service
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            {{ $siteName }} is a link shortening and monetization platform that allows publishers to create shortened URLs and earn advertising revenue when legitimate visitors open those links.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">person_add</span>
                            Account Registration
                        </h2>
                        <div class="space-y-4 text-gray-300 leading-relaxed">
                            <p>To use publisher monetization features, you must register for an account. You agree to:</p>
                            <ul class="space-y-2 list-disc list-inside">
                                <li>Provide accurate, current, and complete account and payout information</li>
                                <li>Maintain the security of your password and API tokens</li>
                                <li>Be at least 18 years old or have verifiable parental/guardian consent</li>
                                <li>Operate only one personal publisher account without self-referral abuse</li>
                            </ul>
                        </div>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-bright-magenta">block</span>
                            Prohibited Content
                        </h2>
                        <p class="text-gray-300 leading-relaxed mb-4">You may not use {{ $siteName }} to shorten links that lead to:</p>
                        <ul class="space-y-2 text-gray-300 leading-relaxed list-disc list-inside">
                            <li>Illegal content or unlawful activities in any applicable jurisdiction</li>
                            <li>Adult, pornographic, or non-consensual sexually explicit material</li>
                            <li>Malware, spyware, viruses, or deceptive installers</li>
                            <li>Phishing, credential harvesting, scam, or fraudulent websites</li>
                            <li>Hate speech, harassment, or incitement of violence</li>
                            <li>Copyright-infringing content subject to valid DMCA takedown notices</li>
                        </ul>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-bright-magenta">warning</span>
                            Prohibited Traffic &amp; Activities
                        </h2>
                        <p class="text-gray-300 leading-relaxed mb-4">You agree not to:</p>
                        <ul class="space-y-2 text-gray-300 leading-relaxed list-disc list-inside">
                            <li>Generate artificial, proxy/VPN-farmed, or automated bot clicks</li>
                            <li>Click on your own links repeatedly or incentivize fraudulent clicks</li>
                            <li>Send traffic from paid-to-click (PTC), autosurf, or traffic-exchange sites</li>
                            <li>Embed shortened links inside hidden iframes or automatic redirects</li>
                            <li>Attempt to bypass security checks or fraud detection systems</li>
                        </ul>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">payments</span>
                            Payments and Earnings
                        </h2>
                        <div class="space-y-4 text-gray-300 leading-relaxed">
                            <p><strong class="text-white">Earnings:</strong> Publisher earnings are calculated from valid clicks by real visitors according to our live <a href="{{ $localeService->localizedUrl('payout.rates') }}" class="text-cyan-400 hover:underline">Payout Rates</a>. Invalid or fraudulent traffic is automatically filtered.</p>
                            <p><strong class="text-white">Minimum Withdrawal:</strong> On-demand payouts can be requested once your balance reaches ${{ number_format((float) setting('min_withdrawal_amount', 5), 2) }}.</p>
                            <p><strong class="text-white">Payment Methods:</strong> Supported payout methods include PayPal, Crypto (USDT/BTC), Bank Transfer, and Papara.</p>
                            <p><strong class="text-white">Taxes:</strong> Publishers are solely responsible for reporting and paying any taxes applicable in their jurisdiction.</p>
                        </div>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-bright-magenta">cancel</span>
                            Termination
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            We may suspend or terminate accounts that violate these Terms, distribute malware/phishing, or engage in click fraud. Pending balances generated through fraudulent or prohibited activity are forfeited upon termination.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">shield</span>
                            Disclaimer &amp; Limitation of Liability
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            THE SERVICE IS PROVIDED "AS IS" AND "AS AVAILABLE" WITHOUT WARRANTIES OF ANY KIND. TO THE MAXIMUM EXTENT PERMITTED BY LAW, {{ strtoupper($siteName) }} SHALL NOT BE LIABLE FOR ANY INDIRECT, INCIDENTAL, SPECIAL, OR CONSEQUENTIAL DAMAGES.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">mail</span>
                            Contact &amp; DMCA Notices
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            For copyright or abuse complaints regarding a shortened link, please use our <a href="{{ url('/dmca') }}" class="text-cyan-400 hover:underline">DMCA Report Form</a>. For general questions, visit our <a href="{{ $localeService->localizedUrl('contact') }}" class="text-cyan-400 hover:underline">Contact Page</a> or email <a href="mailto:support@mrshort.io" class="text-cyan-400 hover:underline">support@mrshort.io</a>.
                        </p>
                    </section>

                </div>
            </div>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
