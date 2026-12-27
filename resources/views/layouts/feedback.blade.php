@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ (auth()->user()?->theme_preference ?? 'dark') === 'dark' ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('theme');
                var serverTheme = @json(auth()->user()?->theme_preference);
                var effectiveTheme = savedTheme
                    || serverTheme
                    || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

                if (effectiveTheme === 'dark') {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }

                if (!savedTheme && serverTheme) {
                    localStorage.setItem('theme', serverTheme);
                }
            } catch (e) {}
        })();
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $siteName }} - Feedback &amp; Roadmap</title>
    <link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <style>
        [x-cloak] { display: none !important; }
        .btn-spin:hover .material-symbols-outlined,
        .btn-spin:hover .btn-icon {
            animation: spin-once 0.5s ease-in-out;
        }
        @keyframes spin-once {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .vote-btn:hover { transform: scale(1.05); }
        .vote-btn:active { transform: scale(0.95); }
        .vote-btn { transition: all 0.2s ease; }
    </style>
</head>
<body class="font-display bg-background-light dark:bg-background-dark text-text-light dark:text-text-dark min-h-screen flex flex-col">
    <!-- Navigation -->
    <nav class="sticky top-0 z-30 bg-card-light/95 dark:bg-card-dark/95 backdrop-blur-md border-b border-border-light dark:border-border-dark shrink-0">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16 gap-3">
                <div class="flex items-center gap-4">
                    <a href="{{ route('feedback.index') }}" class="flex items-center gap-2.5 group">
                        <x-application-logo class="w-7 h-7" />
                        <span class="font-bold text-lg text-heading-light dark:text-heading-dark">{{ $siteName }} <span class="text-primary font-normal">Feedback</span></span>
                    </a>
                </div>

                <div class="flex items-center gap-3 sm:gap-4">
                    <a href="{{ url('/') }}" class="text-sm font-medium text-text-light hover:text-heading-light dark:text-text-dark dark:hover:text-heading-dark flex items-center gap-1 transition-colors">
                        <span>← Back to {{ $siteName }}</span>
                    </a>
                    <a href="{{ route('feedback.roadmap') }}" class="hidden sm:flex items-center gap-1 text-sm text-text-light hover:text-heading-light dark:text-text-dark dark:hover:text-heading-dark transition-colors">
                        <span class="material-symbols-outlined text-base">map</span>
                        <span>Roadmap</span>
                    </a>

                    @auth
                        <a href="{{ route('dashboard') }}" class="btn-spin text-sm text-text-light hover:text-heading-light dark:text-text-dark dark:hover:text-heading-dark flex items-center gap-1">
                            <span class="material-symbols-outlined text-base">dashboard</span>
                            <span class="hidden sm:inline">Dashboard</span>
                        </a>
                        <div class="flex items-center gap-2 ml-1">
                            <img alt="User avatar" class="w-8 h-8 rounded-full" src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name) }}&size=32&background=0D8ABC&color=fff"/>
                            <span class="hidden md:inline text-sm font-medium text-heading-light dark:text-heading-dark">{{ auth()->user()->name }}</span>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-semibold text-primary hover:underline">Log in</a>
                        <a href="{{ route('register') }}" class="hidden sm:inline-flex items-center px-3.5 py-1.5 rounded-lg bg-primary text-white text-sm font-semibold hover:opacity-90 transition-opacity">Sign Up</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- Page Content -->
    <main class="flex-1">
        {{ $slot }}
    </main>

    <!-- Footer -->
    <footer class="bg-card-light dark:bg-card-dark border-t border-border-light dark:border-border-dark py-5 shrink-0 mt-auto">
        <div class="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-sm text-text-light dark:text-text-dark">
            <span>&copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.</span>
            <div class="flex items-center gap-4 text-xs">
                <a href="{{ url('/') }}" class="hover:underline">Home</a>
                <a href="{{ route('feedback.roadmap') }}" class="hover:underline">Roadmap</a>
                <a href="{{ url('/contact') }}" class="hover:underline">Contact</a>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
