<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta name="robots" content="noindex, nofollow"/>
    <title>Blocked Link — {{ setting('site_name', config('app.name', 'MRShort')) }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}"/>
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}"/>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-gray-950 via-slate-900 to-gray-950 flex items-center justify-center p-4">
    <div class="text-center max-w-md bg-slate-900/80 border border-slate-800 rounded-2xl p-8">
        <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-red-500/10 border border-red-500/30 mb-6">
            <svg class="w-10 h-10 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
            </svg>
        </div>

        <h1 class="text-2xl font-bold text-white mb-3">Link Blocked</h1>
        <p class="text-slate-400 text-sm mb-6">
            This short link has been disabled due to a Terms of Service or DMCA policy violation.
            If you believe this is an error, please contact our compliance team.
        </p>

        <div class="bg-slate-950/80 border border-slate-800 rounded-xl px-4 py-2.5 mb-6 inline-block">
            <span class="text-slate-500 text-xs">Link Code:</span>
            <code class="text-red-400 font-mono text-sm ml-2">{{ $code ?? 'N/A' }}</code>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ url('/') }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl transition-colors">
                Home
            </a>
            <a href="mailto:{{ setting('contact_email', 'support@mrshort.io') }}?subject={{ rawurlencode('Blocked Link Inquiry - ' . ($code ?? '')) }}" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-slate-800 hover:bg-slate-700 text-slate-200 font-semibold rounded-xl transition-colors">
                Contact Support
            </a>
        </div>

        <p class="text-slate-600 text-xs mt-8">
            © {{ date('Y') }} {{ setting('site_name', config('app.name', 'MRShort')) }}
        </p>
    </div>
</body>
</html>
