@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>

    @hasSection('seo_head')
        @yield('seo_head')
    @else
        {{-- SEO Meta Tags from Site Settings --}}
        <title>@yield('title', $siteName . ' - Blog')</title>
        <meta name="description" content="@yield('meta_description', setting('seo_description', 'Turn your links into revenue.'))"/>
        <meta name="keywords" content="{{ setting('seo_keywords', 'link shortener, url shortener, earn money, monetize links') }}"/>

        {{-- Favicons --}}
        <link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@300..700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>

    {{-- Custom Front Head Code from Settings --}}
    {!! setting('front_head_code', '') !!}

    @stack('head')
</head>
<body class="bg-[#050505] text-white font-display overflow-x-hidden">
    @include('partials.header')

    <main class="pt-20">
        @yield('content')
    </main>

    @include('partials.footer')

    {{-- Unified Cookie Consent Banner (guarded by @once) --}}
    @include('partials.cookie-consent')

    {{-- Custom Footer Code from Settings --}}
    {!! setting('footer_code', '') !!}

    @stack('scripts')
</body>
</html>
