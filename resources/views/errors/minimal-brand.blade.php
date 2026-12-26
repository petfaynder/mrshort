<!DOCTYPE html>
<html class="dark" lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') — @yield('title') | {{ config('app.name', 'MrShort') }}</title>
    <meta name="robots" content="noindex, nofollow">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#050814] text-gray-100 min-h-screen flex items-center justify-center px-4 antialiased" style="font-family: 'Inter', sans-serif;">
    <div class="max-w-lg w-full text-center bg-gray-900/80 border border-gray-800 rounded-3xl p-10 shadow-2xl relative overflow-hidden">
        <div class="absolute -top-24 -right-24 w-48 h-48 bg-blue-600/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-48 h-48 bg-fuchsia-600/20 rounded-full blur-3xl pointer-events-none"></div>
        <p class="text-6xl font-extrabold bg-clip-text text-transparent bg-gradient-to-r from-sky-400 to-fuchsia-500 tracking-tight" style="font-family: 'Space Grotesk', sans-serif;">@yield('code')</p>
        <h1 class="text-2xl font-bold text-white mt-4" style="font-family: 'Space Grotesk', sans-serif;">@yield('title')</h1>
        <p class="text-sm text-gray-400 mt-3 leading-relaxed">@yield('message')</p>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
            <a href="{{ url('/') }}" class="px-6 py-2.5 rounded-full bg-gradient-to-r from-sky-500 to-indigo-600 text-white text-sm font-semibold hover:opacity-95 transition-opacity">Back to Homepage</a>
            @auth
                <a href="{{ route('dashboard') }}" class="px-6 py-2.5 rounded-full border border-gray-700 text-gray-300 hover:text-white hover:border-gray-500 text-sm font-semibold transition-colors">Go to Dashboard</a>
            @endauth
        </div>
    </div>
</body>
</html>
