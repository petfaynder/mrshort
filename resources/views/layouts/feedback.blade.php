@php
    $siteName = setting('site_name') ?: (config('app.name') && config('app.name') !== 'Laravel' ? config('app.name') : 'MRShort');
    $localeService = app(\App\Services\Seo\SeoLocaleService::class);
    $schemaBuilder = app(\App\Services\Seo\SeoSchemaBuilder::class);
    $currentLocale = $localeService->currentLocale();
    $isRtl = $localeService->isRtl($currentLocale);
    $allLocales = $localeService->allLocaleMeta();
    $currentLocaleMeta = $allLocales[$currentLocale] ?? ['code' => 'EN', 'native' => 'English'];

    $routeName = (string) (request()->route()?->getName() ?? 'feedback.index');
    $baseRoute = str_starts_with($routeName, 'localized.') ? substr($routeName, 10) : $routeName;

    $homeUrl = $localeService->localizedUrl('home');
    $feedbackIndexUrl = $localeService->localizedUrl('feedback.index');
    $roadmapUrl = $localeService->localizedUrl('feedback.roadmap');

    $fbLabel = \Illuminate\Support\Facades\Lang::has('seo.nav.feedback') ? __('seo.nav.feedback') : 'Feedback';
    $homeLabel = \Illuminate\Support\Facades\Lang::has('seo.nav.home') ? __('seo.nav.home') : 'Home';
    $roadmapLabel = \Illuminate\Support\Facades\Lang::has('seo.feedback_ui.roadmap_nav') ? __('seo.feedback_ui.roadmap_nav') : 'Roadmap';

    $pageTitle = $fbLabel . ' & ' . $roadmapLabel . ' - ' . $siteName;
    $pageDesc = \Illuminate\Support\Facades\Lang::has('seo.feedback_ui.meta_desc')
        ? __('seo.feedback_ui.meta_desc', ['site' => $siteName])
        : "Submit feature requests, vote on publisher ideas, and track the {$siteName} product roadmap.";
    $canonicalUrl = $feedbackIndexUrl;
    $crumbs = [
        ['name' => $homeLabel, 'url' => $homeUrl],
        ['name' => $fbLabel, 'url' => $feedbackIndexUrl],
    ];

    if ($baseRoute === 'feedback.roadmap') {
        $pageTitle = $roadmapLabel . ' - ' . $siteName;
        $pageDesc = \Illuminate\Support\Facades\Lang::has('seo.feedback_ui.roadmap_meta_desc')
            ? __('seo.feedback_ui.roadmap_meta_desc', ['site' => $siteName])
            : "Explore planned, in-progress, and recently shipped features on the {$siteName} product roadmap.";
        $canonicalUrl = $roadmapUrl;
        $crumbs[] = ['name' => $roadmapLabel, 'url' => $roadmapUrl];
    } elseif ($baseRoute === 'feedback.show') {
        $feedbackSlug = (string) request()->route('slug', '');
        $feedbackModel = ($feedbackSlug !== '' && \Illuminate\Support\Facades\Schema::hasTable('feedback_posts'))
            ? \App\Models\FeedbackPost::where('slug', $feedbackSlug)->first(['title', 'description', 'slug'])
            : null;
        if ($feedbackModel) {
            $canonicalUrl = $localeService->localizedUrl('feedback.show', ['slug' => $feedbackModel->slug]);
            $pageTitle = $feedbackModel->title . ' - ' . $fbLabel . ' - ' . $siteName;
            $pageDesc = \Illuminate\Support\Str::limit(strip_tags((string) $feedbackModel->description), 155);
            $crumbs[] = ['name' => $feedbackModel->title, 'url' => $canonicalUrl];
        }
    }

    $feedbackSchemas = [$schemaBuilder->breadcrumb($crumbs)];
@endphp
<!DOCTYPE html>
<html lang="{{ $currentLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="{{ (auth()->user()?->theme_preference ?? 'dark') === 'dark' ? 'dark' : '' }}">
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

    <x-seo-head
        :title="$pageTitle"
        :description="$pageDesc"
        :canonical="$canonicalUrl"
        :schemas="$feedbackSchemas"
    />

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

    {!! setting('front_head_code', '') !!}
</head>
<body class="font-display bg-background-light dark:bg-background-dark text-text-light dark:text-text-dark min-h-screen flex flex-col">
    <!-- Navigation -->
    <nav class="sticky top-0 z-30 bg-card-light/95 dark:bg-card-dark/95 backdrop-blur-md border-b border-border-light dark:border-border-dark shrink-0">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16 gap-3">
                <div class="flex items-center gap-4">
                    <a href="{{ $feedbackIndexUrl }}" class="flex items-center gap-2.5 group">
                        <x-application-logo class="w-7 h-7" />
                        <span class="font-bold text-lg text-heading-light dark:text-heading-dark">{{ $siteName }} <span class="text-primary font-normal">{{ $fbLabel }}</span></span>
                    </a>
                </div>

                <div class="flex items-center gap-3 sm:gap-4">
                    <a href="{{ $homeUrl }}" class="text-sm font-medium text-text-light hover:text-heading-light dark:text-text-dark dark:hover:text-heading-dark flex items-center gap-1 transition-colors">
                        <span>{{ $isRtl ? '→' : '←' }} {{ $siteName }}</span>
                    </a>
                    <a href="{{ $roadmapUrl }}" class="hidden sm:flex items-center gap-1 text-sm text-text-light hover:text-heading-light dark:text-text-dark dark:hover:text-heading-dark transition-colors">
                        <span class="material-symbols-outlined text-base">map</span>
                        <span>{{ $roadmapLabel }}</span>
                    </a>

                    <div x-data="{ fbLangOpen: false }" class="relative" @click.outside="fbLangOpen = false">
                        <button type="button" @click="fbLangOpen = !fbLangOpen" aria-label="{{ __('seo.nav.language') }}" class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-border-light dark:border-border-dark text-xs font-semibold text-heading-light dark:text-heading-dark hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors cursor-pointer">
                            <span class="material-symbols-outlined text-sm text-primary">language</span>
                            <span>{{ $currentLocaleMeta['code'] }}</span>
                        </button>
                        <div x-show="fbLangOpen" x-transition x-cloak class="absolute end-0 mt-2 w-44 rounded-xl bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark shadow-xl py-1.5 z-50">
                            @foreach($allLocales as $locCode => $locMeta)
                                <a href="{{ $localeService->localizedCurrentUrl($locCode) }}"
                                   hreflang="{{ $locMeta['hreflang'] }}"
                                   class="flex items-center justify-between px-3.5 py-1.5 text-xs transition-colors {{ $locCode === $currentLocale ? 'text-primary font-bold bg-primary/10' : 'text-text-light dark:text-text-dark hover:bg-gray-100 dark:hover:bg-gray-800' }}">
                                    <span>{{ $locMeta['native'] }}</span>
                                    <span class="font-mono opacity-75">{{ $locMeta['code'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    @auth
                        <a href="{{ route('dashboard') }}" class="btn-spin text-sm text-text-light hover:text-heading-light dark:text-text-dark dark:hover:text-heading-dark flex items-center gap-1">
                            <span class="material-symbols-outlined text-base">dashboard</span>
                            <span class="hidden sm:inline">{{ __('seo.nav.dashboard') }}</span>
                        </a>
                        <div class="flex items-center gap-2 ms-1">
                            <img alt="User avatar" class="w-8 h-8 rounded-full" src="https://ui-avatars.com/api/?name={{ urlencode(auth()->user()->name) }}&size=32&background=0D8ABC&color=fff"/>
                            <span class="hidden md:inline text-sm font-medium text-heading-light dark:text-heading-dark">{{ auth()->user()->name }}</span>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-semibold text-primary hover:underline">{{ __('seo.nav.login') }}</a>
                        <a href="{{ route('register') }}" class="hidden sm:inline-flex items-center px-3.5 py-1.5 rounded-lg bg-primary text-white text-sm font-semibold hover:opacity-90 transition-opacity">{{ __('seo.nav.sign_up') }}</a>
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
            <span>&copy; {{ date('Y') }} {{ $siteName }}. {{ __('seo.footer.all_rights_reserved') }}</span>
            <div class="flex items-center gap-4 text-xs">
                <a href="{{ $homeUrl }}" class="hover:underline">{{ $homeLabel }}</a>
                <a href="{{ $roadmapUrl }}" class="hover:underline">{{ $roadmapLabel }}</a>
                <a href="{{ $localeService->localizedUrl('contact') }}" class="hover:underline">{{ __('seo.footer.contact') }}</a>
            </div>
        </div>
    </footer>

    @include('partials.cookie-consent')
    @livewireScripts
    {!! setting('footer_code', '') !!}
</body>
</html>
