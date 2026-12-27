@once
@if(setting('display_cookie_notification', true))
@php
    $cookieLocaleService = app(\App\Services\Seo\SeoLocaleService::class);
    $cookiePolicyUrl = $cookieLocaleService->localizedUrl('cookie.policy');
@endphp
<div id="mrshort-cookie-banner" class="hidden fixed bottom-0 inset-x-0 z-50 p-4 sm:p-5 pointer-events-none" role="region" aria-label="{{ __('seo.footer.cookie_policy') }}">
    <div class="max-w-5xl mx-auto bg-gray-900/95 backdrop-blur-md border border-white/10 rounded-2xl p-4 sm:p-5 shadow-2xl pointer-events-auto flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
        <div class="flex items-start gap-3 text-sm text-gray-300 leading-relaxed">
            <span class="material-symbols-outlined text-cyan-400 shrink-0 mt-0.5">cookie</span>
            <p>
                {{ __('seo.cookie_banner.message') }}
                <a href="{{ $cookiePolicyUrl }}" class="text-cyan-400 hover:text-cyan-300 underline font-medium">{{ __('seo.cookie_banner.policy_link') }}</a>
                {{ __('seo.cookie_banner.message_suffix') }}
            </p>
        </div>
        <div class="flex items-center gap-2.5 w-full md:w-auto shrink-0 justify-end">
            <button type="button" data-cookie-choice="essential" class="px-4 py-2 rounded-xl border border-white/15 bg-white/5 hover:bg-white/10 text-gray-200 text-xs sm:text-sm font-medium transition-colors cursor-pointer">
                {{ __('seo.cookie_banner.essential_only') }}
            </button>
            <button type="button" data-cookie-choice="all" class="px-5 py-2 rounded-xl bg-gradient-to-r from-[#00BFFF] to-[#FF00FF] hover:opacity-90 text-white text-xs sm:text-sm font-bold transition-opacity cursor-pointer">
                {{ __('seo.cookie_banner.accept_all') }}
            </button>
        </div>
    </div>
</div>
<script>
    (function () {
        var STORAGE_KEY = 'mrshort_cookie_consent';
        var banner = document.getElementById('mrshort-cookie-banner');
        if (!banner) return;

        function hasConsent() {
            var localChoice = null;
            try {
                if (window.localStorage) {
                    localChoice = localStorage.getItem('mrshort_cookie_consent');
                }
            } catch (e) {}
            var hasCookie = document.cookie.indexOf('cookie_consent=') !== -1 || document.cookie.indexOf(STORAGE_KEY + '=') !== -1;
            return Boolean(localChoice) || hasCookie;
        }

        function saveConsent(choice) {
            try {
                if (window.localStorage) {
                    localStorage.setItem('mrshort_cookie_consent', choice);
                }
            } catch (e) {}
            document.cookie = 'cookie_consent=' + choice + '; path=/; max-age=31536000; SameSite=Lax';
            document.cookie = STORAGE_KEY + '=' + encodeURIComponent(choice) + '; path=/; max-age=31536000; SameSite=Lax';
            banner.classList.add('hidden');
        }

        if (!hasConsent()) {
            setTimeout(function () {
                if (!hasConsent()) {
                    banner.classList.remove('hidden');
                }
            }, 800);
        }

        var buttons = banner.querySelectorAll('[data-cookie-choice]');
        for (var i = 0; i < buttons.length; i++) {
            buttons[i].addEventListener('click', function () {
                saveConsent(this.getAttribute('data-cookie-choice') || 'all');
            });
        }
    })();
</script>
@endif
@endonce
