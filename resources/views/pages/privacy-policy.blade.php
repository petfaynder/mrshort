@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $supportEmail = setting('contact_email') ?: setting('support_email') ?: 'support@mrshort.io';
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $schemaBuilder = app(\App\Services\Seo\SeoSchemaBuilder::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $canonicalUrl = $localeService->localizedUrl('privacy.policy');
    $schemas = [
        $schemaBuilder->breadcrumb([
            ['name' => __('seo.nav.home'), 'url' => $localeService->localizedUrl('home')],
            ['name' => __('seo.footer.privacy_policy'), 'url' => $canonicalUrl],
        ]),
    ];
    $privacySections = __('pages.privacy.sections');
    $privacySections = is_array($privacySections) ? $privacySections : [];
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <x-seo-head
        :title="__('pages.privacy.meta_title', ['site' => $siteName])"
        :description="__('pages.privacy.meta_desc', ['site' => $siteName])"
        :canonical="$canonicalUrl"
        :schemas="$schemas"
    />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    {!! setting('front_head_code', '') !!}
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    <main class="pt-32 pb-24 px-4 sm:px-8">
        <div class="max-w-4xl mx-auto">
            <div class="mb-12">
                <h1 class="text-5xl md:text-7xl font-bold tracking-tighter text-white mb-6 leading-none">
                    {{ __('pages.privacy.h1_1') }}<br/>
                    <span class="text-cyan-400">{{ __('pages.privacy.h1_2') }}</span>
                </h1>
                <p class="text-gray-400 text-lg">{{ __('pages.privacy.updated') }}</p>
            </div>

            <div class="prose prose-invert prose-lg max-w-none">
                <div class="bg-white/5 border border-white/10 rounded-3xl p-8 md:p-12 space-y-8">
                    @foreach($privacySections as $sec)
                        <section>
                            <h2 class="text-2xl font-bold text-white mb-4 flex items-center gap-3">
                                <span class="material-symbols-outlined text-electric-blue">{{ $sec['icon'] ?? 'info' }}</span>
                                {{ $sec['title'] ?? '' }}
                            </h2>
                            <p class="text-gray-300 leading-relaxed">
                                {{ str_replace(':site', $siteName, (string) ($sec['body'] ?? '')) }}
                            </p>
                        </section>
                    @endforeach

                    <section class="pt-4 border-t border-white/10 flex flex-wrap gap-4 text-sm">
                        <a href="{{ $localeService->localizedUrl('cookie.policy') }}" class="text-cyan-400 hover:underline">{{ __('seo.footer.cookie_policy') }}</a>
                        <span class="text-gray-600">•</span>
                        <a href="{{ $localeService->localizedUrl('contact') }}" class="text-cyan-400 hover:underline">{{ __('seo.footer.contact') }}</a>
                        <span class="text-gray-600">•</span>
                        <a href="mailto:{{ $supportEmail }}" class="text-cyan-400 hover:underline">{{ $supportEmail }}</a>
                    </section>
                </div>
            </div>
        </div>
    </main>

    @include('partials.footer')
    {!! setting('footer_code', '') !!}
</body>
</html>
