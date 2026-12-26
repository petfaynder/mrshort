<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="robots" content="noindex, nofollow"/>
    <title>Expired Short Link — {{ setting('site_name', config('app.name', 'MRShort')) }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}"/>
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}"/>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#070B14] text-slate-100 flex items-center justify-center p-4">
    <div class="text-center max-w-md bg-slate-900/80 border border-slate-800 rounded-2xl p-8">
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-amber-500/10 border border-amber-500/30 mb-6 text-amber-400">
            <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <h1 class="text-2xl font-bold text-white mb-2">This Short Link Has Expired</h1>
        <p class="text-slate-400 text-sm mb-6">
            The short link <code class="text-amber-400 font-mono">/{{ $code ?? '' }}</code> reached its expiration date set by the creator and is no longer active.
        </p>
        <a href="{{ url('/') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white font-bold transition-all">
            Create a Free Short Link →
        </a>
        <p class="text-slate-600 text-xs mt-8">© {{ date('Y') }} {{ setting('site_name', config('app.name', 'MRShort')) }}</p>
    </div>
</body>
</html>
