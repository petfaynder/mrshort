@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $resolvedCanonical = $canonicalUrl ?? $localeService->localizedUrl('page.show', ['slug' => $page->slug]);
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-seo-head
        :title="$page->title . ' - ' . $siteName"
        :description="Str::limit(strip_tags($page->content), 155)"
        :canonical="$resolvedCanonical"
        :robotsContent="$robotsContent ?? null"
        :alternates="$alternates ?? null"
        :schemas="$schemas ?? []"
    />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {!! setting('front_head_code', '') !!}
</head>
<body class="bg-[#050814] text-gray-100 min-h-screen flex flex-col antialiased">
    @include('partials.header')

    <main class="flex-1 pt-32 pb-20 px-4 sm:px-6 lg:px-8">
        <article class="max-w-4xl mx-auto bg-gray-900/70 border border-gray-800 rounded-2xl p-8 md:p-12 shadow-2xl">
            <h1 class="text-3xl md:text-4xl font-extrabold text-white tracking-tight mb-8">{{ $page->title }}</h1>
            <div class="prose prose-invert max-w-none text-gray-300 leading-relaxed">
                {!! $page->content !!}
            </div>
        </article>
    </main>

    @include('partials.footer')
    {!! setting('footer_code', '') !!}
</body>
</html>
