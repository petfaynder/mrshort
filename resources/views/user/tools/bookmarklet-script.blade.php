<x-user-dashboard-layout>
    @php
        $quickBase = url('/quick');
        $pubToken = $user->referral_code;
        $quickExample = $quickBase . '?token=' . urlencode($pubToken) . '&url=https://example.com/your-file';
        $bookmarkletJs = "javascript:(function(){var u=encodeURIComponent(window.location.href);window.open('{$quickBase}?token=" . rawurlencode($pubToken) . "&url='+u+'&mode=bookmarklet','_blank');})();";
        $brandName = setting('site_name', config('app.name', 'MRShort')) ?: 'MRShort';
        if ($brandName === 'Linkly') {
            $brandName = 'MRShort';
        }
    @endphp
    <div class="max-w-4xl mx-auto space-y-6">
        <div>
            <a href="{{ route('user.tools') }}" class="text-xs text-primary hover:underline flex items-center gap-1 mb-1">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Back to Tools
            </a>
            <h1 class="text-2xl font-bold text-heading-light dark:text-heading-dark">Quick Link & Browser Bookmarklet</h1>
            <p class="text-sm text-text-light dark:text-text-dark mt-1">Shorten and monetize any webpage instantly without opening the dashboard.</p>
        </div>

        <div class="bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-6 space-y-4" x-data="{ copied: false }">
            <h2 class="text-lg font-semibold text-heading-light dark:text-heading-dark">1. Instant Quick Link Format</h2>
            <p class="text-sm text-text-light dark:text-text-dark">Prepend your publisher quick-link URL to any destination URL — the system automatically creates and caches a monetized short link for your account:</p>
            <div class="flex items-center gap-2">
                <code class="flex-1 bg-gray-900 text-sky-400 p-3 rounded-lg text-xs font-mono break-all">{{ $quickExample }}</code>
                <button type="button"
                    @click="window.copyTextToClipboard(@js($quickExample), 'Quick Link format copied to clipboard!'); copied = true; setTimeout(() => copied = false, 2000)"
                    class="px-3.5 py-2 rounded-lg bg-primary text-white text-xs font-semibold hover:bg-blue-600 shrink-0 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                    <span x-text="copied ? 'Copied!' : 'Copy'">Copy</span>
                </button>
            </div>
        </div>

        <div class="bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark rounded-xl p-6 space-y-4">
            <h2 class="text-lg font-semibold text-heading-light dark:text-heading-dark">2. 1-Click Browser Bookmarklet</h2>
            <p class="text-sm text-text-light dark:text-text-dark">Drag the button below onto your browser's Bookmarks Bar. Whenever you're on a page you want to monetize, click the bookmark to instantly open your ready-to-share short link & QR code!</p>
            <div class="py-2">
                <a href="{{ $bookmarkletJs }}"
                   onclick="event.preventDefault(); window.showToast ? window.showToast('Drag this button onto your browser Bookmarks Bar to install!', 'info') : alert('Drag this button to your browser Bookmarks Bar to install!');"
                   class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-bold text-sm shadow-md hover:opacity-95 cursor-grab">
                    <span class="material-symbols-outlined text-base">bookmark_add</span>
                    <span>Shorten with {{ $brandName }}</span>
                </a>
            </div>
        </div>
    </div>
</x-user-dashboard-layout>
