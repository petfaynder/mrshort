<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="robots" content="noindex, nofollow"/>
    <title>Protected Link — {{ setting('site_name', config('app.name', 'MRShort')) }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}"/>
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}"/>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#070B14] text-slate-100 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-slate-900/90 border border-slate-800 rounded-2xl p-8 shadow-2xl">
        <div class="text-center mb-6">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2 text-xl font-bold text-white mb-5">
                <span class="text-cyan-400">{{ setting('site_name', config('app.name', 'MRShort')) }}</span>
            </a>
            <div class="w-16 h-16 rounded-2xl bg-cyan-500/10 border border-cyan-500/30 flex items-center justify-center mx-auto mb-4 text-cyan-400">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-white">Password Protected Link</h1>
            <p class="text-sm text-slate-400 mt-2">Enter the password set by the publisher to continue to <code class="text-cyan-400 font-mono">/{{ $link->code }}</code>.</p>
        </div>

        @if($errors->has('password') || session('error'))
            <div class="mb-4 p-3 rounded-xl bg-red-500/10 border border-red-500/30 text-sm text-red-300 text-center">
                {{ $errors->first('password') ?: session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('link.unlock', ['code' => $link->code]) }}" class="space-y-4">
            @csrf
            <div>
                <label for="link-password" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Link Password</label>
                <input id="link-password" name="password" type="password" required autofocus
                       placeholder="Enter password..."
                       class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-cyan-500"/>
            </div>
            <button type="submit"
                    class="w-full py-3.5 px-6 rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-white font-bold transition-all shadow-lg shadow-cyan-500/20">
                Unlock &amp; Continue →
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-800 text-center">
            <a href="{{ url('/') }}" class="text-xs text-slate-400 hover:text-cyan-400 transition-colors">← Return to {{ setting('site_name', config('app.name', 'MRShort')) }}</a>
        </div>
    </div>
</body>
</html>
