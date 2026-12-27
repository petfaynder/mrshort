@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $schemaBuilder = app(\App\Services\Seo\SeoSchemaBuilder::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $canonicalUrl = $localeService->localizedUrl('privacy.policy');
    $schemas = [
        $schemaBuilder->breadcrumb([
            ['name' => 'Home', 'url' => $localeService->localizedUrl('home')],
            ['name' => __('seo.footer.privacy_policy'), 'url' => $canonicalUrl],
        ]),
    ];
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <x-seo-head
        :title="'Privacy Policy - ' . $siteName"
        :description="$siteName . ' Privacy Policy — Learn how we collect, use, and protect your personal information.'"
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
                    PRIVACY<br/>
                    <span class="text-cyan-400">POLICY.</span>
                </h1>
                <p class="text-gray-400 text-lg">Last updated: 2026</p>
            </div>

            <div class="prose prose-invert prose-lg max-w-none">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-8 md:p-12 space-y-8">

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">info</span>
                            Introduction
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            Welcome to {{ $siteName }} ("we," "our," or "us"). We are committed to protecting your privacy and ensuring the security of your personal information. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you use our link monetization platform.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">database</span>
                            Information We Collect
                        </h2>
                        <div class="space-y-4 text-gray-300 leading-relaxed">
                            <p><strong class="text-white">Personal Information:</strong> When you create an account, we collect your name, email address, and payout details (such as PayPal email, cryptocurrency wallet address, bank IBAN, or Papara account) strictly for processing withdrawals.</p>
                            <p><strong class="text-white">Usage Data:</strong> We automatically collect technical data about how visitors interact with our service, including IP addresses, browser type, device category, pages visited, and timestamps for fraud prevention.</p>
                            <p><strong class="text-white">Link Analytics:</strong> We collect aggregate statistics about clicks on shortened links, including country-level geographic location, referrer URLs, and device types to provide publisher analytics and calculate earnings.</p>
                        </div>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">settings</span>
                            How We Use Your Information
                        </h2>
                        <ul class="space-y-3 text-gray-300 leading-relaxed list-disc list-inside">
                            <li>To provide, operate, and maintain our link shortening and monetization services</li>
                            <li>To process publisher payouts and withdrawals</li>
                            <li>To calculate and display accurate earnings based on valid link clicks</li>
                            <li>To provide analytics and insights about your link performance</li>
                            <li>To communicate with you about your account and security alerts</li>
                            <li>To detect, prevent, and block bot traffic, phishing, and abuse</li>
                            <li>To improve our platform and develop new creator features</li>
                        </ul>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">share</span>
                            Information Sharing
                        </h2>
                        <p class="text-gray-300 leading-relaxed mb-4">
                            We do not sell your personal information. We may share your information only in the following circumstances:
                        </p>
                        <ul class="space-y-3 text-gray-300 leading-relaxed list-disc list-inside">
                            <li><strong class="text-white">Payment Processors:</strong> Trusted payout providers strictly to fulfill your requested withdrawals</li>
                            <li><strong class="text-white">Legal Requirements:</strong> When required by applicable law, court order, or valid DMCA/abuse investigation</li>
                            <li><strong class="text-white">Business Transfers:</strong> In the event of a merger or acquisition, subject to equivalent privacy safeguards</li>
                        </ul>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">security</span>
                            Data Security
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            We implement industry-standard security measures including TLS encryption, strong password hashing, and automated abuse monitoring to protect your data. However, no method of transmission over the Internet is 100% infallible.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-bright-magenta">cookie</span>
                            Cookies and Tracking
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            We use cookies and local storage to maintain your session, remember your cookie consent preferences, prevent automated click fraud, and analyze service performance. See our <a href="{{ $localeService->localizedUrl('cookie.policy') }}" class="text-cyan-400 hover:underline">Cookie Policy</a> for full details.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-bright-magenta">person</span>
                            Your Rights
                        </h2>
                        <p class="text-gray-300 leading-relaxed mb-4">You have the right to:</p>
                        <ul class="space-y-3 text-gray-300 leading-relaxed list-disc list-inside">
                            <li>Access and receive a copy of your personal data</li>
                            <li>Request correction of inaccurate account data</li>
                            <li>Request deletion of your account and associated personal data</li>
                            <li>Opt out of non-essential cookies and marketing communications</li>
                        </ul>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-bright-magenta">update</span>
                            Changes to This Policy
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            We may update this Privacy Policy periodically. Material changes will be posted on this page with an updated revision year.
                        </p>
                    </section>

                    <section>
                        <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                            <span class="material-symbols-outlined text-electric-blue">mail</span>
                            Contact Us
                        </h2>
                        <p class="text-gray-300 leading-relaxed">
                            If you have any questions about this Privacy Policy, please reach out via our <a href="{{ $localeService->localizedUrl('contact') }}" class="text-cyan-400 hover:underline">Contact Page</a> or email <a href="mailto:support@mrshort.io" class="text-cyan-400 hover:underline">support@mrshort.io</a>.
                        </p>
                    </section>

                </div>
            </div>
        </div>
    </main>

    @include('partials.footer')
</body>
</html>
