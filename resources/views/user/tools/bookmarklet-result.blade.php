@php
    $brandName = setting('site_name', config('app.name', 'MRShort')) ?: 'MRShort';
    if ($brandName === 'Linkly') {
        $brandName = 'MRShort';
    }
    $shortUrl = $shortUrl ?? $link->shortLink();
    $originalUrl = $originalUrl ?? $link->original_url;
    $qrImageUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=10&data=' . urlencode($shortUrl);
    $encodedShort = urlencode($shortUrl);
    $telegramShare = "https://t.me/share/url?url={$encodedShort}";
    $twitterShare = "https://twitter.com/intent/tweet?url={$encodedShort}";
    $whatsappShare = "https://api.whatsapp.com/send?text={$encodedShort}";
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Short Link Ready - {{ $brandName }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ setting('favicon_url') ?: asset('favicon.ico') }}" type="image/x-icon">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>
    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('theme');
                if (savedTheme === 'light') {
                    document.documentElement.classList.remove('dark');
                } else {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 dark:bg-slate-950 text-slate-900 dark:text-white font-display flex items-center justify-center p-4">
    <div class="w-full max-w-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden">
        {{-- Header --}}
        <div class="bg-gradient-to-r from-blue-600 to-indigo-600 px-6 py-5 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-white/20 flex items-center justify-center">
                    <span class="material-symbols-outlined text-2xl">link</span>
                </div>
                <div>
                    <h1 class="text-lg font-bold leading-tight">Your Short Link is Ready!</h1>
                    <p class="text-xs text-blue-100">{{ $brandName }} Quick Bookmarklet</p>
                </div>
            </div>
            <a href="{{ route('dashboard') }}" class="text-xs font-semibold bg-white/15 hover:bg-white/25 px-3 py-1.5 rounded-lg transition-colors">
                Dashboard →
            </a>
        </div>

        {{-- Main Content --}}
        <div class="p-6 space-y-6">
            {{-- Short Link Copy Box --}}
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">Monetized Short URL</label>
                <div class="flex items-center gap-2">
                    <input id="short-url-input" type="text" readonly value="{{ $shortUrl }}"
                           class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-primary font-semibold text-sm sm:text-base px-4 py-3 focus:outline-none focus:ring-2 focus:ring-primary"/>
                    <button id="copy-btn" type="button" onclick="copyShortUrl()"
                            class="px-4 py-3 rounded-xl bg-primary hover:bg-blue-600 text-white font-bold text-sm transition-colors flex items-center gap-1.5 shrink-0">
                        <span id="copy-icon" class="material-symbols-outlined text-lg">content_copy</span>
                        <span id="copy-text">Copy</span>
                    </button>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-2 truncate" title="{{ $originalUrl }}">
                    Destination: <span class="text-slate-700 dark:text-slate-300">{{ $originalUrl }}</span>
                </p>
            </div>

            {{-- Share & QR Grid --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-800 rounded-xl p-4">
                <div class="flex flex-col items-center text-center">
                    <div class="p-2.5 bg-white rounded-xl border border-slate-200 shadow-xs">
                        <img id="qr-img" src="{{ $qrImageUrl }}" alt="QR Code" width="160" height="160" class="w-40 h-40 object-contain">
                    </div>
                    <button type="button" onclick="downloadQrCode()"
                            class="mt-2.5 inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
                        <span class="material-symbols-outlined text-sm">download</span>
                        <span id="qr-dl-text">Download QR PNG</span>
                    </button>
                </div>

                <div class="space-y-2.5">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">1-Click Share</p>
                    <a href="{{ $telegramShare }}" target="_blank" rel="noopener noreferrer"
                       class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#229ED9] hover:opacity-95 text-white text-xs font-bold transition-opacity">
                        <span class="material-symbols-outlined text-base">send</span>
                        <span>Share on Telegram</span>
                    </a>
                    <a href="{{ $twitterShare }}" target="_blank" rel="noopener noreferrer"
                       class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 dark:bg-black hover:opacity-90 text-white text-xs font-bold border border-slate-700 transition-opacity">
                        <span>𝕏</span>
                        <span>Share on X</span>
                    </a>
                    <a href="{{ $whatsappShare }}" target="_blank" rel="noopener noreferrer"
                       class="w-full flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#25D366] hover:opacity-95 text-white text-xs font-bold transition-opacity">
                        <span class="material-symbols-outlined text-base">chat</span>
                        <span>Share on WhatsApp</span>
                    </a>
                </div>
            </div>

            {{-- Footer Actions --}}
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                <a href="{{ $originalUrl }}" target="_blank" rel="noopener noreferrer"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold transition-colors">
                    <span class="material-symbols-outlined text-base">open_in_new</span>
                    <span>Open Destination</span>
                </a>
                <a href="{{ route('user.links.index') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-800 dark:text-white text-xs font-semibold transition-colors">
                    <span class="material-symbols-outlined text-base">list</span>
                    <span>Manage All Links</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Toast Notification --}}
    <div id="bm-toast" class="fixed bottom-5 right-5 z-50 hidden items-center gap-2 px-4 py-3 rounded-xl bg-emerald-600 text-white text-sm font-semibold shadow-xl">
        <span class="material-symbols-outlined text-lg">check_circle</span>
        <span id="bm-toast-msg">Copied to clipboard!</span>
    </div>

    <script>
        const shortUrl = @json($shortUrl);
        const qrUrl = @json($qrImageUrl);
        const linkCode = @json($link->code);

        function showBmToast(msg) {
            const el = document.getElementById('bm-toast');
            const msgEl = document.getElementById('bm-toast-msg');
            if (!el || !msgEl) return;
            msgEl.textContent = msg;
            el.classList.remove('hidden');
            el.classList.add('flex');
            clearTimeout(window.__bmToastTimer);
            window.__bmToastTimer = setTimeout(() => {
                el.classList.add('hidden');
                el.classList.remove('flex');
            }, 3000);
        }

        async function copyShortUrl() {
            let ok = false;
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(shortUrl);
                    ok = true;
                } catch (e) {}
            }
            if (!ok) {
                const input = document.getElementById('short-url-input');
                if (input) {
                    input.focus();
                    input.select();
                    ok = document.execCommand('copy');
                }
            }
            if (ok) {
                document.getElementById('copy-icon').textContent = 'check';
                document.getElementById('copy-text').textContent = 'Copied!';
                showBmToast('Short link copied to clipboard!');
                setTimeout(() => {
                    document.getElementById('copy-icon').textContent = 'content_copy';
                    document.getElementById('copy-text').textContent = 'Copy';
                }, 2200);
            }
        }

        async function downloadQrCode() {
            const label = document.getElementById('qr-dl-text');
            if (label) label.textContent = 'Downloading...';
            try {
                const res = await fetch(qrUrl);
                const blob = await res.blob();
                const blobUrl = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = blobUrl;
                a.download = 'qr-' + linkCode + '.png';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(blobUrl);
                showBmToast('QR code PNG downloaded!');
            } catch (e) {
                window.open(qrUrl, '_blank');
            } finally {
                if (label) label.textContent = 'Download QR PNG';
            }
        }
    </script>
</body>
</html>
