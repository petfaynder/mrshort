@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $currentLocale = $localeService->currentLocale();
    $allLocales = $localeService->allLocaleMeta();
    $currentLocaleMeta = $allLocales[$currentLocale] ?? ['code' => 'EN', 'native' => 'English'];
@endphp
<header x-data="{ mobileMenuOpen: false, langOpen: false, resourcesOpen: false }" class="fixed top-0 left-0 right-0 z-50 bg-hero-bg/85 backdrop-blur-md border-b border-gray-800 transition-all duration-300" id="main-header">
    <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20">
            <div class="flex items-center">
                <a class="flex-shrink-0 flex items-center gap-2.5 group" href="{{ $localeService->localizedUrl('home') }}">
                    <x-application-logo class="w-8 h-8 transition-transform duration-300 group-hover:scale-105" />
                    <span class="text-2xl sm:text-3xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-electric-blue to-bright-magenta tracking-tight" style="font-family: 'Space Grotesk', sans-serif;">{{ $siteName }}</span>
                </a>
            </div>

            <!-- Desktop Menu -->
            <div class="hidden lg:flex items-center space-x-1 xl:space-x-2">
                <a class="text-gray-300 hover:text-white px-2.5 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap" href="{{ $localeService->localizedUrl('payout.rates') }}">{{ __('seo.nav.payout_rates') }}</a>
                <a class="text-gray-300 hover:text-white px-2.5 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap" href="{{ $localeService->localizedPath('/cpm-calculator') }}">{{ __('seo.nav.cpm_calculator') }}</a>
                <a class="text-gray-300 hover:text-white px-2.5 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap" href="{{ $localeService->localizedPath('/payment-proof') }}">{{ __('seo.nav.payment_proof') }}</a>
                <a class="text-gray-300 hover:text-white px-2.5 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap" href="{{ $localeService->localizedPath('/advertising-rates') }}">{{ __('seo.nav.advertising_rates') }}</a>
                <a class="text-gray-300 hover:text-white px-2.5 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap" href="{{ $localeService->localizedPath('/faq') }}">{{ __('seo.nav.faq') }}</a>
                @if(setting('blog_enabled', true))
                <a class="text-gray-300 hover:text-white px-2.5 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap" href="{{ $localeService->localizedUrl('blog.index') }}">{{ __('seo.nav.blog') }}</a>
                @endif

                <!-- Resources Dropdown -->
                <div class="relative" @click.outside="resourcesOpen = false">
                    <button type="button" @click="resourcesOpen = !resourcesOpen" :aria-expanded="resourcesOpen ? 'true' : 'false'" class="inline-flex items-center gap-1 text-gray-300 hover:text-white px-2.5 py-2 rounded-md text-sm font-medium transition-colors cursor-pointer whitespace-nowrap">
                        <span>{{ __('seo.nav.resources') }}</span>
                        <span class="material-symbols-outlined text-base transition-transform duration-200" :class="resourcesOpen ? 'rotate-180' : ''">expand_more</span>
                    </button>
                    <div x-show="resourcesOpen" x-transition x-cloak class="absolute right-0 mt-2 w-56 rounded-2xl bg-gray-900/95 backdrop-blur-xl border border-gray-800 shadow-2xl py-2 z-50">
                        <a href="{{ $localeService->localizedPath('/alternatives') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-300 hover:text-white hover:bg-white/5 transition-colors">
                            <span class="material-symbols-outlined text-base text-electric-blue">compare_arrows</span>
                            <span>{{ __('seo.nav.alternatives') }}</span>
                        </a>
                        <a href="{{ $localeService->localizedPath('/monetize') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-300 hover:text-white hover:bg-white/5 transition-colors">
                            <span class="material-symbols-outlined text-base text-bright-magenta">monetization_on</span>
                            <span>{{ __('seo.nav.monetize') }}</span>
                        </a>
                        <a href="{{ $localeService->localizedUrl('api.documentation') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-300 hover:text-white hover:bg-white/5 transition-colors">
                            <span class="material-symbols-outlined text-base text-electric-blue">api</span>
                            <span>{{ __('seo.nav.api_documentation') }}</span>
                        </a>
                        <a href="{{ $localeService->localizedPath('/feedback') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-gray-300 hover:text-white hover:bg-white/5 transition-colors">
                            <span class="material-symbols-outlined text-base text-bright-magenta">lightbulb</span>
                            <span>{{ __('seo.nav.feedback') }}</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <!-- Language Switcher Dropdown -->
                <div class="relative hidden sm:block" @click.outside="langOpen = false">
                    <button type="button" @click="langOpen = !langOpen" :aria-expanded="langOpen ? 'true' : 'false'" aria-label="{{ __('seo.nav.language') }}" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/5 hover:bg-white/10 border border-gray-800 text-xs font-semibold text-gray-200 transition-colors cursor-pointer">
                        <span class="material-symbols-outlined text-base text-electric-blue">language</span>
                        <span>{{ $currentLocaleMeta['code'] }}</span>
                        <span class="material-symbols-outlined text-sm text-gray-400">expand_more</span>
                    </button>
                    <div x-show="langOpen" x-transition x-cloak class="absolute right-0 mt-2 w-48 rounded-2xl bg-gray-900/95 backdrop-blur-xl border border-gray-800 shadow-2xl py-2 z-50">
                        @foreach($allLocales as $locCode => $locMeta)
                        <a href="{{ (isset($alternates) && is_array($alternates) && !empty($alternates[$locCode])) ? $alternates[$locCode] : $localeService->localizedCurrentUrl($locCode) }}"
                           hreflang="{{ $locMeta['hreflang'] }}"
                           class="flex items-center justify-between px-4 py-2 text-sm transition-colors {{ $locCode === $currentLocale ? 'text-electric-blue bg-electric-blue/10 font-semibold' : 'text-gray-300 hover:text-white hover:bg-white/5' }}">
                            <span>{{ $locMeta['native'] }}</span>
                            <span class="text-xs font-mono text-gray-400">{{ $locMeta['code'] }}</span>
                        </a>
                        @endforeach
                    </div>
                </div>

                @auth
                    <a class="hidden md:block text-gray-300 hover:text-white px-3 py-2 rounded-md text-sm font-medium transition-colors" href="{{ route('dashboard') }}">{{ __('seo.nav.dashboard') }}</a>
                @else
                    <a class="hidden md:block text-gray-300 hover:text-white px-3 py-2 rounded-md text-sm font-medium transition-colors" href="{{ route('login') }}">{{ __('seo.nav.login') }}</a>
                    <a class="hidden md:inline-block bg-gradient-to-r from-electric-blue to-bright-magenta text-white font-bold py-2.5 px-5 rounded-full hover:scale-105 hover:shadow-lg hover:shadow-electric-blue/30 transition-all duration-300 text-sm whitespace-nowrap" href="{{ route('register') }}">{{ __('seo.nav.sign_up') }}</a>
                @endauth

                <!-- Mobile menu button -->
                <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" :aria-expanded="mobileMenuOpen ? 'true' : 'false'" aria-controls="mobile-navigation-menu" class="lg:hidden inline-flex items-center justify-center p-2 rounded-lg text-gray-400 hover:text-white hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-electric-blue transition-colors">
                    <span class="sr-only">{{ __('seo.nav.open_menu') }}</span>
                    <span x-show="!mobileMenuOpen" class="material-symbols-outlined text-2xl">menu</span>
                    <span x-show="mobileMenuOpen" x-cloak class="material-symbols-outlined text-2xl">close</span>
                </button>
            </div>
        </div>
    </nav>

    <!-- Mobile Menu -->
    <div id="mobile-navigation-menu"
         x-show="mobileMenuOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         x-cloak
         class="lg:hidden bg-gray-900/95 backdrop-blur-lg border-b border-gray-800 max-h-[85vh] overflow-y-auto">
        <div class="px-4 py-6 space-y-2.5">
            <a @click="mobileMenuOpen = false" href="{{ $localeService->localizedUrl('payout.rates') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-gray-800/50 transition-all duration-200">
                <span class="material-symbols-outlined text-electric-blue">payments</span>
                <span class="font-medium text-base">{{ __('seo.nav.payout_rates') }}</span>
            </a>
            <a @click="mobileMenuOpen = false" href="{{ $localeService->localizedPath('/cpm-calculator') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-gray-800/50 transition-all duration-200">
                <span class="material-symbols-outlined text-bright-magenta">calculate</span>
                <span class="font-medium text-base">{{ __('seo.nav.cpm_calculator') }}</span>
            </a>
            <a @click="mobileMenuOpen = false" href="{{ $localeService->localizedPath('/payment-proof') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-gray-800/50 transition-all duration-200">
                <span class="material-symbols-outlined text-electric-blue">verified</span>
                <span class="font-medium text-base">{{ __('seo.nav.payment_proof') }}</span>
            </a>
            <a @click="mobileMenuOpen = false" href="{{ $localeService->localizedPath('/advertising-rates') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-gray-800/50 transition-all duration-200">
                <span class="material-symbols-outlined text-bright-magenta">campaign</span>
                <span class="font-medium text-base">{{ __('seo.nav.advertising_rates') }}</span>
            </a>
            <a @click="mobileMenuOpen = false" href="{{ $localeService->localizedPath('/alternatives') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-gray-800/50 transition-all duration-200">
                <span class="material-symbols-outlined text-electric-blue">compare_arrows</span>
                <span class="font-medium text-base">{{ __('seo.nav.alternatives') }}</span>
            </a>
            <a @click="mobileMenuOpen = false" href="{{ $localeService->localizedPath('/monetize') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-gray-800/50 transition-all duration-200">
                <span class="material-symbols-outlined text-bright-magenta">monetization_on</span>
                <span class="font-medium text-base">{{ __('seo.nav.monetize') }}</span>
            </a>
            <a @click="mobileMenuOpen = false" href="{{ $localeService->localizedPath('/faq') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-gray-800/50 transition-all duration-200">
                <span class="material-symbols-outlined text-electric-blue">help</span>
                <span class="font-medium text-base">{{ __('seo.nav.faq') }}</span>
            </a>
            <a @click="mobileMenuOpen = false" href="{{ $localeService->localizedUrl('api.documentation') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-gray-800/50 transition-all duration-200">
                <span class="material-symbols-outlined text-bright-magenta">api</span>
                <span class="font-medium text-base">{{ __('seo.nav.api_documentation') }}</span>
            </a>
            @if(setting('blog_enabled', true))
            <a @click="mobileMenuOpen = false" href="{{ $localeService->localizedUrl('blog.index') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-gray-800/50 transition-all duration-200">
                <span class="material-symbols-outlined text-electric-blue">article</span>
                <span class="font-medium text-base">{{ __('seo.nav.blog') }}</span>
            </a>
            @endif
            <a @click="mobileMenuOpen = false" href="{{ $localeService->localizedPath('/feedback') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-gray-800/50 transition-all duration-200">
                <span class="material-symbols-outlined text-bright-magenta">lightbulb</span>
                <span class="font-medium text-base">{{ __('seo.nav.feedback') }}</span>
            </a>

            <!-- Mobile Language Picker -->
            <div class="border-t border-gray-800 pt-4 mt-2">
                <p class="px-2 text-xs font-semibold uppercase tracking-wider text-gray-400 mb-2">{{ __('seo.nav.language') }}</p>
                <div class="grid grid-cols-4 gap-2">
                    @foreach($allLocales as $locCode => $locMeta)
                    <a href="{{ (isset($alternates) && is_array($alternates) && !empty($alternates[$locCode])) ? $alternates[$locCode] : $localeService->localizedCurrentUrl($locCode) }}"
                       hreflang="{{ $locMeta['hreflang'] }}"
                       class="text-center px-2 py-2 rounded-lg text-xs font-semibold border transition-colors {{ $locCode === $currentLocale ? 'bg-electric-blue/15 border-electric-blue text-electric-blue' : 'bg-white/5 border-gray-800 text-gray-300 hover:text-white' }}">
                        {{ $locMeta['code'] }}
                    </a>
                    @endforeach
                </div>
            </div>

            <div class="border-t border-gray-800 pt-4 mt-4">
                @auth
                    <a @click="mobileMenuOpen = false" href="{{ route('dashboard') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-gray-800/50 transition-all duration-200">
                        <span class="material-symbols-outlined text-electric-blue">dashboard</span>
                        <span class="font-medium text-base">{{ __('seo.nav.dashboard') }}</span>
                    </a>
                @else
                    <a @click="mobileMenuOpen = false" href="{{ route('login') }}" class="flex items-center gap-3 px-4 py-3 rounded-xl text-gray-300 hover:text-white hover:bg-gray-800/50 transition-all duration-200">
                        <span class="material-symbols-outlined text-gray-400">login</span>
                        <span class="font-medium text-base">{{ __('seo.nav.login') }}</span>
                    </a>
                    <a @click="mobileMenuOpen = false" href="{{ route('register') }}" class="mt-3 flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-gradient-to-r from-electric-blue to-bright-magenta text-white font-bold hover:shadow-lg hover:shadow-electric-blue/30 transition-all duration-200 text-base">
                        <span class="material-symbols-outlined">person_add</span>
                        <span>{{ __('seo.nav.sign_up_free') }}</span>
                    </a>
                @endauth
            </div>
        </div>
    </div>
</header>

<style>
    [x-cloak] { display: none !important; }
</style>
<script>
    // Auto-load Alpine.js on standalone public pages that do not mount Livewire or Alpine
    document.addEventListener('DOMContentLoaded', function () {
        if (!window.Alpine && !window.Livewire && !document.querySelector('script[data-alpine-fallback]') && !document.querySelector('script[src*="alpinejs"]')) {
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js';
            s.defer = true;
            s.setAttribute('data-alpine-fallback', '1');
            document.head.appendChild(s);
        }
    });
</script>
