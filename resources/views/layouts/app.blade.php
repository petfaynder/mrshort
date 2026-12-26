@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- SEO Meta Tags from Site Settings --}}
        <title>{{ $title ?? setting('seo_meta_title', $siteName . ' - Dashboard') }}</title>
        <meta name="description" content="{{ setting('seo_description', 'Shorten your links and earn money.') }}">
        <meta name="keywords" content="{{ setting('seo_keywords', 'link shortener, url shortener') }}">

        {{-- Favicons --}}
        <link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        <!-- Fonts -->
        <link href="https://fonts.googleapis.com" rel="preconnect"/>
        <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"/>
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>

        <style>
            body {
                font-family: 'Inter', sans-serif;
            }
        </style>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles

        {{-- Custom Head Code from Settings --}}
        {!! setting('member_head_code', '') !!}
    </head>
    <body class="bg-background-light dark:bg-background-dark font-display text-gray-800 dark:text-gray-200">
        <div class="relative flex h-auto min-h-screen w-full flex-col">
            <header class="sticky top-0 z-10 flex items-center justify-between whitespace-nowrap border-b border-gray-200 bg-background-light/80 px-4 py-3 backdrop-blur-sm dark:border-gray-800 dark:bg-background-dark/80 sm:px-6 md:px-8">
                <a href="{{ url('/') }}" class="flex items-center gap-3">
                    <x-application-logo class="h-7 w-7 text-primary" />
                    <h2 class="text-lg font-bold leading-tight tracking-[-0.015em] text-gray-900 dark:text-white">{{ $siteName }}</h2>
                </a>
                <div class="flex flex-1 items-center justify-end gap-4 sm:gap-6">
                    <nav class="hidden items-center gap-6 md:flex">
                        @auth
                            <a class="text-sm font-medium text-gray-600 hover:text-primary dark:text-gray-300 dark:hover:text-primary" href="{{ route('dashboard') }}">Dashboard</a>
                        @endauth
                        <a class="text-sm font-medium text-gray-600 hover:text-primary dark:text-gray-300 dark:hover:text-primary" href="{{ route('payout.rates') }}">Payout Rates</a>
                        <a class="text-sm font-medium text-gray-600 hover:text-primary dark:text-gray-300 dark:hover:text-primary" href="{{ url('/feedback') }}">Feedback</a>
                    </nav>
                    @if(auth()->check() && (auth()->user()->is_admin ?? false))
                        <a href="{{ url('/admin') }}" class="flex min-w-[84px] cursor-pointer items-center justify-center overflow-hidden rounded-lg h-10 px-4 bg-primary text-white text-sm font-bold leading-normal tracking-[0.015em] hover:bg-primary/90 transition-colors">
                            <span class="truncate">Admin Panel</span>
                        </a>
                    @endif
                    @auth
                        <div class="bg-center bg-no-repeat aspect-square bg-cover rounded-full size-10" style='background-image: url("https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name ?? 'User') }}&size=128&background=0f66bd&color=fff");'></div>
                    @endauth
                </div>
            </header>
            <main class="flex h-full grow flex-col">
                {{ $slot }}
            </main>
        </div>

        @livewireScripts
    </body>
</html>
