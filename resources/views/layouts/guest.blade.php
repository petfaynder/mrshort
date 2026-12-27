@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? $siteName }}</title>
        <meta name="robots" content="noindex, nofollow">
        <meta name="description" content="{{ setting('seo_description', 'Shorten your links and earn money.') }}">
        <meta name="keywords" content="{{ setting('seo_keywords', 'link shortener, url shortener') }}">

        {{-- Favicons --}}
        <link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        {{-- Custom Front Head Code from Settings --}}
        {!! setting('front_head_code', '') !!}
    </head>
    <body class="bg-[#050505] text-white antialiased min-h-screen flex flex-col justify-center items-center px-4 py-12 relative overflow-x-hidden" style="font-family: 'Inter', system-ui, sans-serif;">
        {{-- Ambient Grid & Glow --}}
        <div class="fixed inset-0 bg-[linear-gradient(to_right,#80808012_1px,transparent_1px),linear-gradient(to_bottom,#80808012_1px,transparent_1px)] bg-[size:24px_24px] pointer-events-none"></div>
        <div class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[560px] h-[560px] bg-[radial-gradient(circle,rgba(0,191,255,0.09),transparent_65%)] blur-[110px] pointer-events-none"></div>

        <div class="relative z-10 w-full max-w-md">
            {{-- Clickable Brand Logo --}}
            <div class="flex justify-center mb-8">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 group">
                    <x-application-logo class="w-9 h-9 transition-transform duration-300 group-hover:scale-105" />
                    <span class="text-3xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-[#00BFFF] to-[#FF00FF] tracking-tight" style="font-family: 'Space Grotesk', sans-serif;">
                        {{ $siteName }}
                    </span>
                </a>
            </div>

            {{-- Dark Glass Auth Card --}}
            <div class="bg-slate-900/90 backdrop-blur-xl border border-white/10 rounded-2xl p-6 sm:p-8 shadow-2xl">
                {{ $slot }}
            </div>

            <p class="mt-6 text-center text-xs text-slate-500">
                &copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.
            </p>
        </div>

        <script>
            window.addEventListener('pageshow', function () {
                document.querySelectorAll('form button[type="submit"]').forEach(function (btn) {
                    btn.disabled = false;
                    if (btn.dataset.originalHtml) {
                        btn.innerHTML = btn.dataset.originalHtml;
                    }
                });
            });
        </script>
        {!! setting('footer_code', '') !!}
    </body>
</html>
