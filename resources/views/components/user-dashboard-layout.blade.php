@php
    $isImpersonating = session()->has('impersonating_from_admin_id');
    $siteBrandName = setting('site_name', config('app.name', 'MRShort')) ?: 'MRShort';
    if ($siteBrandName === 'Linkly') {
        $siteBrandName = 'MRShort';
    }
    $currentPageTitle = match (true) {
        request()->routeIs('user.links.*') => 'Manage Links',
        request()->routeIs('user.hidden-links.*') => 'Hidden Links',
        request()->routeIs('user.withdrawals') => 'Withdrawals & Payouts',
        request()->routeIs('user.tools.full-page-script') => 'Full Page Script Generator',
        request()->routeIs('user.tools.bookmarklet-script') => 'Quick Link & Bookmarklet',
        request()->routeIs('user.tools*') => 'Developer Tools & Integrations',
        request()->routeIs('user.ads.*') => 'Ad Campaigns',
        request()->routeIs('user.referrals') => 'Referral Program',
        request()->routeIs('user.reports') => 'Traffic & Earnings Reports',
        request()->routeIs('user.settings') => 'Account Settings',
        request()->routeIs('profile.edit') => 'Profile Settings',
        request()->routeIs('user.contact') => 'Support Center',
        request()->routeIs('feedback.*') => 'Feature Requests',
        request()->routeIs('user.daily-spin') => 'Daily Spin Wheel',
        request()->routeIs('user.mystery-boxes') => 'Mystery Boxes',
        request()->routeIs('user.competition') => 'Weekly Competitions',
        request()->routeIs('user.battle-pass') => 'Season Battle Pass',
        request()->routeIs('user.teams') => 'Publisher Teams',
        request()->routeIs('user.vip') => 'VIP Tier Status',
        request()->routeIs('user.achievements') => 'Achievements',
        request()->routeIs('user.leaderboard') => 'Leaderboard',
        request()->routeIs('user.inventory') => 'Rewards Inventory',
        request()->routeIs('links.stats') || request()->routeIs('stats') => 'Link Analytics',
        default => 'Dashboard Overview',
    };

    $initialToasts = [];
    foreach (['success' => 'success', 'error' => 'error', 'info' => 'info', 'status' => 'info'] as $flashKey => $toastType) {
        if (session()->has($flashKey)) {
            $rawMsg = (string) session($flashKey);
            $friendlyMsg = match ($rawMsg) {
                'profile-updated' => 'Profile information updated successfully.',
                'password-updated' => 'Password updated successfully.',
                'verification-link-sent' => 'A new verification link has been sent to your email address.',
                default => $rawMsg,
            };
            if (trim($friendlyMsg) !== '') {
                $initialToasts[] = [
                    'type' => $rawMsg === 'profile-updated' || $rawMsg === 'password-updated' ? 'success' : $toastType,
                    'message' => $friendlyMsg,
                ];
            }
        }
    }
@endphp
<!DOCTYPE html>
<html class="{{ (auth()->user()->theme_preference ?? 'dark') === 'dark' ? 'dark' : '' }}" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('theme');
                var serverTheme = @json(auth()->check() ? auth()->user()->theme_preference : null);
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

        window.__toastQueue = window.__toastQueue || [];
        window.showToast = function (message, type) {
            if (!message) return;
            var detail = { message: String(message), type: type || 'success' };
            if (window.__toastManagerReady) {
                window.dispatchEvent(new CustomEvent('notify', { detail: detail }));
            } else {
                window.__toastQueue.push(detail);
            }
        };

        window.copyTextToClipboard = async function (text, toastMessage) {
            var msg = toastMessage === undefined ? 'Copied to clipboard!' : toastMessage;
            var copied = false;
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(text);
                    copied = true;
                } catch (err) {
                    copied = false;
                }
            }
            if (!copied) {
                try {
                    var ta = document.createElement('textarea');
                    ta.value = text;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.left = '-9999px';
                    ta.style.top = '0';
                    document.body.appendChild(ta);
                    ta.focus();
                    ta.select();
                    copied = document.execCommand('copy');
                    document.body.removeChild(ta);
                } catch (err) {
                    copied = false;
                }
            }
            if (copied && msg) {
                window.showToast(msg, 'success');
            } else if (!copied) {
                window.showToast('Unable to copy automatically. Please copy manually.', 'error');
            }
            return copied;
        };
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- SEO Meta Tags from Site Settings --}}
    <title>{{ $currentPageTitle }} - {{ $siteBrandName }}</title>
    <meta name="description" content="{{ setting('seo_description', '') }}">

    {{-- Favicons --}}
    <link rel="icon" type="image/svg+xml" href="{{ setting('favicon_url') ?: asset('favicon.svg') }}">
    <link rel="alternate icon" href="{{ setting('favicon_url') ?: asset('favicon.ico') }}" type="image/x-icon">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet"/>

    {{-- Interactive Tutorial Flag (Gated strictly on main dashboard route before Vite bundle executes) --}}
    @if(auth()->check() && request()->routeIs('dashboard') && auth()->user()->shouldShowTutorial())
    <script>
        window.showTutorial = true;
        window.tutorialCompleteUrl = '{{ route("tutorial.complete") }}';
        window.csrfToken = '{{ csrf_token() }}';
    </script>
    @endif

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    @livewireStyles
    <style>
        [x-cloak] { display: none !important; }

        /* ─── SIDEBAR ─── */
        #dashboard-aside {
            position: sticky;
            top: {{ $isImpersonating ? '44px' : '0' }};
            height: {{ $isImpersonating ? 'calc(100vh - 44px)' : '100vh' }};
            flex-shrink: 0;
            overflow-y: auto;
            transition: transform 0.3s cubic-bezier(.4,0,.2,1);
        }

        /* Mobile: fixed overlay, hidden by default */
        @media (max-width: 1023px) {
            #dashboard-aside {
                position: fixed;
                top: {{ $isImpersonating ? '44px' : '0' }};
                bottom: 0;
                left: 0;
                height: {{ $isImpersonating ? 'calc(100dvh - 44px)' : '100dvh' }};
                z-index: 50;
                transform: translateX(-100%);
            }
            #dashboard-aside.sidebar-open {
                transform: translateX(0);
                box-shadow: 8px 0 40px rgba(0,0,0,.35);
            }
        }

        /* Backdrop */
        #sidebar-backdrop {
            display: none;
        }
        @media (max-width: 1023px) {
            #sidebar-backdrop.sidebar-open {
                display: block;
                position: fixed;
                inset: 0;
                background: rgba(0,0,0,.6);
                backdrop-filter: blur(4px);
                z-index: 40;
            }
        }

        /* Body scroll lock */
        body.sidebar-open { overflow: hidden; }
    </style>
    {{-- Custom Member Head Code from Settings --}}
    {!! setting('member_head_code', '') !!}
</head>
<body class="font-display bg-background-light dark:bg-background-dark text-text-light dark:text-text-dark">

{{-- Impersonation Banner (Admin logged in as another user) --}}
@if($isImpersonating)
<div class="bg-amber-500 text-white fixed top-0 left-0 right-0 z-50 shadow-lg h-[44px] flex items-center justify-between gap-2 px-3 sm:px-4 whitespace-nowrap" style="z-index:9999">
    <div class="flex items-center gap-1.5 sm:gap-2 min-w-0 text-xs sm:text-sm">
        <span class="material-symbols-outlined text-base shrink-0">visibility</span>
        <span class="font-medium truncate max-w-[55vw] sm:max-w-none">Logged in as: <strong>{{ Auth::user()->name }} ({{ Auth::user()->email }})</strong></span>
    </div>
    <form method="POST" action="{{ route('admin.stop-impersonation') }}" class="inline shrink-0">
        @csrf
        <button type="submit" class="bg-white text-amber-600 px-2.5 sm:px-3 py-0.5 rounded-md font-semibold hover:bg-amber-100 transition-colors text-xs sm:text-sm cursor-pointer">
            ← <span class="sm:hidden">Return</span><span class="hidden sm:inline">Return to Admin Panel</span>
        </button>
    </form>
</div>
<style>
    body { padding-top: 44px; }
</style>
@endif

{{-- Admin Message Modal --}}
<livewire:user.admin-message-modal />

{{-- Deactivated Account Modal (Non-closeable) --}}
<livewire:user.deactivated-account-modal />

{{-- Telegram Traffic Bonus Modal (Post-tutorial) --}}
<livewire:user.telegram-bonus-modal />

{{-- ═══════════════════════════════════
     ROOT LAYOUT WRAPPER
═══════════════════════════════════ --}}
<div class="flex min-h-screen"
     x-data="{ sidebarOpen: false }"
     x-init="$watch('sidebarOpen', v => document.body.classList.toggle('sidebar-open', v))"
     @keydown.escape.window="sidebarOpen = false">

    {{-- ── Backdrop (mobile only, CSS controlled) ── --}}
    <div id="sidebar-backdrop"
         :class="{ 'sidebar-open': sidebarOpen }"
         @click="sidebarOpen = false"></div>

    {{-- ═══════ SIDEBAR ═══════ --}}
    <aside
        id="dashboard-aside"
        :class="{ 'sidebar-open': sidebarOpen }"
        class="w-64 bg-card-light dark:bg-card-dark flex flex-col p-4
               border-r border-border-light dark:border-border-dark"
    >
        {{-- Logo + Close button --}}
        <div class="flex items-center justify-between px-2 py-2 mb-6">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 min-w-0" @click="sidebarOpen = false">
                @if(filled(setting('logo_url')))
                    <x-application-logo class="w-8 h-8 flex-shrink-0" />
                @else
                    <span class="material-symbols-outlined text-primary text-3xl flex-shrink-0">link</span>
                @endif
                <h1 class="text-lg font-bold text-heading-light dark:text-heading-dark truncate">{{ $siteBrandName }}</h1>
            </a>
            {{-- Close button - mobile only --}}
            <button
                @click="sidebarOpen = false"
                class="lg:hidden flex-shrink-0 p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark"
                aria-label="Close menu"
            >
                <span class="material-symbols-outlined text-xl">close</span>
            </button>
        </div>

        {{-- Navigation --}}
        <nav class="flex-grow">
            <ul class="space-y-0.5">
                <li>
                    <a class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('dashboard') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}"
                       href="{{ route('dashboard') }}" @click="sidebarOpen = false">
                        <span class="material-symbols-outlined">dashboard</span>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a data-tutorial="nav-links"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('user.links.*') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}"
                       href="{{ route('user.links.index') }}" @click="sidebarOpen = false">
                        <span class="material-symbols-outlined">link</span>
                        <span>Links</span>
                    </a>
                    <ul class="pl-4 mt-0.5 space-y-0.5">
                        <li>
                            <a class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('user.hidden-links.*') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}"
                               href="{{ route('user.hidden-links.index') }}" @click="sidebarOpen = false">
                                <span class="material-symbols-outlined text-base">visibility_off</span>
                                <span>Hidden Links</span>
                            </a>
                        </li>
                    </ul>
                </li>
                <li>
                    <a data-tutorial="nav-withdrawals"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('user.withdrawals') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}"
                       href="{{ route('user.withdrawals') }}" @click="sidebarOpen = false">
                        <span class="material-symbols-outlined">payments</span>
                        <span>Withdrawals</span>
                    </a>
                </li>
                <li>
                    <a data-tutorial="nav-tools"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('user.tools*') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}"
                       href="{{ route('user.tools') }}" @click="sidebarOpen = false">
                        <span class="material-symbols-outlined">construction</span>
                        <span>Tools</span>
                    </a>
                </li>
                <li>
                    <a data-tutorial="nav-campaigns"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('user.ads.*') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}"
                       href="{{ route('user.ads.index') }}" @click="sidebarOpen = false">
                        <span class="material-symbols-outlined">campaign</span>
                        <span>Campaigns</span>
                    </a>
                </li>
                <li>
                    <a data-tutorial="nav-referrals"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('user.referrals') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}"
                       href="{{ route('user.referrals') }}" @click="sidebarOpen = false">
                        <span class="material-symbols-outlined">group</span>
                        <span>Referrals</span>
                    </a>
                </li>
                <li>
                    <a data-tutorial="nav-reports"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('user.reports') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}"
                       href="{{ route('user.reports') }}" @click="sidebarOpen = false">
                        <span class="material-symbols-outlined">analytics</span>
                        <span>Reports</span>
                    </a>
                </li>

                {{-- Gamification Dropdown --}}
                <li data-tutorial="nav-gamification"
                    x-data="{ open: {{ request()->routeIs('user.daily-spin') || request()->routeIs('user.mystery-boxes') || request()->routeIs('user.competition') || request()->routeIs('user.battle-pass') || request()->routeIs('user.teams') || request()->routeIs('user.vip') || request()->routeIs('user.achievements') || request()->routeIs('user.leaderboard') || request()->routeIs('user.inventory') ? 'true' : 'false' }} }">
                    <button @click="open = !open"
                            class="flex items-center justify-between w-full px-3 py-2.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark {{ request()->routeIs('user.daily-spin') || request()->routeIs('user.mystery-boxes') || request()->routeIs('user.competition') || request()->routeIs('user.battle-pass') || request()->routeIs('user.teams') || request()->routeIs('user.vip') || request()->routeIs('user.achievements') || request()->routeIs('user.leaderboard') || request()->routeIs('user.inventory') ? 'bg-blue-50 dark:bg-blue-900/30' : '' }}">
                        <span class="flex items-center gap-3">
                            <span class="material-symbols-outlined">emoji_events</span>
                            <span>Gamification</span>
                        </span>
                        <span class="material-symbols-outlined text-base transition-transform duration-200" :class="{ 'rotate-180': open }">expand_more</span>
                    </button>
                    <ul x-cloak x-show="open" x-collapse class="mt-0.5 ml-4 space-y-0.5 border-l-2 border-gray-200 dark:border-gray-700 pl-2">
                        <li><a class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('user.daily-spin') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}" href="{{ route('user.daily-spin') }}" @click="sidebarOpen = false"><span class="material-symbols-outlined text-base">casino</span>Daily Spin</a></li>
                        <li><a class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('user.mystery-boxes') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}" href="{{ route('user.mystery-boxes') }}" @click="sidebarOpen = false"><span class="material-symbols-outlined text-base">redeem</span>Mystery Boxes</a></li>
                        <li><a class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('user.competition') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}" href="{{ route('user.competition') }}" @click="sidebarOpen = false"><span class="material-symbols-outlined text-base">trophy</span>Competition</a></li>
                        <li><a class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('user.battle-pass') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}" href="{{ route('user.battle-pass') }}" @click="sidebarOpen = false"><span class="material-symbols-outlined text-base">military_tech</span>Battle Pass</a></li>
                        <li><a class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('user.teams') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}" href="{{ route('user.teams') }}" @click="sidebarOpen = false"><span class="material-symbols-outlined text-base">groups</span>Teams</a></li>
                        <li><a class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('user.vip') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}" href="{{ route('user.vip') }}" @click="sidebarOpen = false"><span class="material-symbols-outlined text-base">star</span>VIP Status</a></li>
                        <li><a class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('user.achievements') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}" href="{{ route('user.achievements') }}" @click="sidebarOpen = false"><span class="material-symbols-outlined text-base">emoji_events</span>Achievements</a></li>
                        <li><a class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('user.leaderboard') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}" href="{{ route('user.leaderboard') }}" @click="sidebarOpen = false"><span class="material-symbols-outlined text-base">leaderboard</span>Leaderboard</a></li>
                        <li><a class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('user.inventory') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}" href="{{ route('user.inventory') }}" @click="sidebarOpen = false"><span class="material-symbols-outlined text-base">inventory_2</span>Inventory</a></li>
                    </ul>
                </li>

                {{-- Help & Support Dropdown --}}
                <li x-data="{ open: {{ request()->routeIs('user.contact') || request()->routeIs('feedback.*') ? 'true' : 'false' }} }">
                    <button @click="open = !open"
                            data-tutorial-dropdown="help"
                            class="flex items-center justify-between w-full px-3 py-2.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark {{ request()->routeIs('user.contact') || request()->routeIs('feedback.*') ? 'bg-blue-50 dark:bg-blue-900/30' : '' }}">
                        <span class="flex items-center gap-3">
                            <span class="material-symbols-outlined">help</span>
                            <span>Help & Support</span>
                        </span>
                        <span class="material-symbols-outlined text-base transition-transform duration-200" :class="{ 'rotate-180': open }">expand_more</span>
                    </button>
                    <ul x-cloak x-show="open" x-collapse class="mt-0.5 ml-4 space-y-0.5 border-l-2 border-gray-200 dark:border-gray-700 pl-2">
                        <li>
                            <a class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark"
                               href="{{ route('api.documentation') }}" target="_blank" @click="sidebarOpen = false">
                                <span class="material-symbols-outlined text-base">menu_book</span>
                                <span>API & Docs</span>
                                <span class="material-symbols-outlined text-xs ml-auto opacity-40">open_in_new</span>
                            </a>
                        </li>
                        <li>
                            <a class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('feedback.*') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}"
                               href="{{ route('feedback.index') }}" @click="sidebarOpen = false">
                                <span class="material-symbols-outlined text-base">lightbulb</span>
                                <span>Feature Requests</span>
                            </a>
                        </li>
                        <li>
                            <a data-tutorial="nav-contact"
                               class="flex items-center gap-2 px-3 py-2 rounded-lg text-sm {{ request()->routeIs('user.contact') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}"
                               href="{{ route('user.contact') }}" @click="sidebarOpen = false">
                                <span class="material-symbols-outlined text-base">mail</span>
                                <span>Contact Us</span>
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </nav>

        {{-- Bottom: Settings + Logout --}}
        <div class="border-t border-border-light dark:border-border-dark pt-3 mt-2 space-y-0.5">
            <a data-tutorial="nav-settings"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ request()->routeIs('user.settings') || request()->routeIs('profile.edit') ? 'bg-blue-100 dark:bg-blue-900/50 text-primary font-semibold' : 'hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark' }}"
               href="{{ route('user.settings') }}" @click="sidebarOpen = false">
                <span class="material-symbols-outlined">settings</span>
                <span>Settings</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex items-center gap-3 px-3 py-2.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark w-full">
                    <span class="material-symbols-outlined">logout</span>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- ═══════ MAIN AREA ═══════ --}}
    <div class="flex-1 flex flex-col min-w-0 overflow-hidden">

        {{-- ── Top Header Bar ── --}}
        @if (isset($header))
            {{ $header }}
        @else
        <header data-tutorial="header"
                class="sticky {{ $isImpersonating ? 'top-[44px]' : 'top-0' }} z-30 bg-card-light dark:bg-card-dark border-b border-border-light dark:border-border-dark px-4 lg:px-6 py-3 flex items-center justify-between gap-3 shrink-0 shadow-sm">

            {{-- Left: Hamburger + Page Title --}}
            <div class="flex items-center gap-3 min-w-0">
                <button
                    @click="sidebarOpen = !sidebarOpen"
                    class="lg:hidden flex-shrink-0 p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-text-light dark:text-text-dark transition-colors"
                    aria-label="Toggle navigation menu"
                >
                    <span class="material-symbols-outlined">menu</span>
                </button>

                <div class="min-w-0">
                    <h2 class="text-base lg:text-2xl font-bold text-heading-light dark:text-heading-dark leading-tight truncate">{{ $currentPageTitle }}</h2>
                </div>
            </div>

            {{-- Right: Points/Level Pills + Theme Toggle + Notifications + User + Admin link --}}
            <div class="flex items-center gap-2 lg:gap-3 flex-shrink-0">
                @php
                    $headerPoints = (int) (Auth::user()->gamification_points ?? 0);
                    $headerLevel = (int) (Auth::user()->level ?? max(1, (int) floor($headerPoints / 1000) + 1));
                @endphp

                {{-- Points & Level Pills -> /user/inventory --}}
                <a href="{{ route('user.inventory') }}"
                   title="View Rewards Inventory"
                   class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-amber-50 dark:bg-amber-900/25 border border-amber-200 dark:border-amber-700/50 text-amber-700 dark:text-amber-300 text-xs font-bold hover:bg-amber-100 dark:hover:bg-amber-900/40 transition-colors">
                    <span class="material-symbols-outlined !text-sm text-amber-500">stars</span>
                    <span>{{ number_format($headerPoints) }} pts</span>
                </a>
                <a href="{{ route('user.inventory') }}"
                   title="Publisher Level — View Inventory"
                   class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-200 dark:border-indigo-700/50 text-indigo-700 dark:text-indigo-300 text-xs font-bold hover:bg-indigo-100 dark:hover:bg-indigo-900/50 transition-colors">
                    <span class="material-symbols-outlined !text-sm text-indigo-500">military_tech</span>
                    <span>Lv. {{ $headerLevel }}</span>
                </a>

                {{-- Topbar Dark/Light Theme Toggle --}}
                <button type="button"
                        x-data="{ dark: document.documentElement.classList.contains('dark') }"
                        @theme-changed.window="dark = ($event.detail && $event.detail.theme) ? ($event.detail.theme === 'dark') : document.documentElement.classList.contains('dark')"
                        @click="
                            dark = !dark;
                            document.documentElement.classList.toggle('dark', dark);
                            localStorage.setItem('theme', dark ? 'dark' : 'light');
                            window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: dark ? 'dark' : 'light' } }));
                        "
                        class="p-2 rounded-lg text-gray-500 hover:text-gray-900 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-white dark:hover:bg-gray-800 transition-colors"
                        :title="dark ? 'Switch to Light Mode' : 'Switch to Dark Mode'"
                        aria-label="Toggle dark/light mode">
                    <span x-show="dark" x-cloak class="material-symbols-outlined text-xl text-amber-400 block">light_mode</span>
                    <span x-show="!dark" x-cloak class="material-symbols-outlined text-xl text-slate-600 block">dark_mode</span>
                </button>

                <livewire:user.notifications />

                {{-- Interactive User Profile Dropdown --}}
                <div class="relative" x-data="{ userMenuOpen: false }" @click.outside="userMenuOpen = false" @keydown.escape.window="userMenuOpen = false">
                    <button type="button"
                            @click="userMenuOpen = !userMenuOpen"
                            :aria-expanded="userMenuOpen"
                            aria-haspopup="true"
                            class="flex items-center gap-2 rounded-xl p-1 sm:pr-2 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors text-left focus:outline-none focus:ring-2 focus:ring-primary/40 cursor-pointer">
                        <img alt="User avatar"
                             class="w-8 h-8 lg:w-10 lg:h-10 rounded-full flex-shrink-0 ring-2 ring-primary/20 object-cover"
                             src="{{ Auth::user()->avatar ?: 'https://ui-avatars.com/api/?name=' . urlencode(Auth::user()->name) . '&size=40&background=0D8ABC&color=fff' }}"/>
                        <div class="hidden sm:block leading-tight">
                            <p class="font-semibold text-heading-light dark:text-heading-dark text-sm">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-emerald-600 dark:text-emerald-400 font-medium">Balance: ${{ number_format(Auth::user()->earnings, 5) }}</p>
                        </div>
                        <span class="material-symbols-outlined hidden sm:inline-block text-base text-gray-400 transition-transform duration-200" :class="{ 'rotate-180': userMenuOpen }">expand_more</span>
                    </button>

                    <div x-cloak
                         x-show="userMenuOpen"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                         class="absolute right-0 mt-2 w-60 rounded-xl bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark shadow-xl py-1.5 z-50">
                        <div class="px-4 py-2.5 border-b border-border-light dark:border-border-dark sm:hidden">
                            <p class="font-semibold text-heading-light dark:text-heading-dark text-sm truncate">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-emerald-600 dark:text-emerald-400 font-medium mt-0.5">Balance: ${{ number_format(Auth::user()->earnings, 5) }}</p>
                        </div>
                        <div class="py-1">
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-text-light dark:text-text-dark hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-heading-light dark:hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-lg text-primary">dashboard</span>
                                <span>Dashboard</span>
                            </a>
                            <a href="{{ route('user.settings') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-text-light dark:text-text-dark hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-heading-light dark:hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-lg text-gray-500 dark:text-gray-400">settings</span>
                                <span>Account Settings</span>
                            </a>
                            <a href="{{ route('user.withdrawals') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm text-text-light dark:text-text-dark hover:bg-gray-100 dark:hover:bg-gray-800 hover:text-heading-light dark:hover:text-white transition-colors">
                                <span class="material-symbols-outlined text-lg text-emerald-500">payments</span>
                                <span>Withdrawals</span>
                            </a>
                            @if(auth()->user() && (auth()->user()->is_admin || auth()->user()->hasRole('admin')))
                                <a href="{{ url('/admin') }}" class="flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-primary hover:bg-blue-50 dark:hover:bg-blue-900/30 transition-colors">
                                    <span class="material-symbols-outlined text-lg">admin_panel_settings</span>
                                    <span>Admin Panel</span>
                                </a>
                            @endif
                        </div>
                        <div class="border-t border-border-light dark:border-border-dark my-1"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2.5 px-4 py-2 text-sm font-medium text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 transition-colors text-left cursor-pointer">
                                <span class="material-symbols-outlined text-lg">logout</span>
                                <span>Sign Out</span>
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Admin Panel Button --}}
                @if(auth()->user() && (auth()->user()->is_admin || auth()->user()->hasRole('admin')))
                    <a href="{{ route('filament.admin.pages.dashboard') }}"
                       class="hidden sm:inline-flex items-center px-3 py-1.5 bg-primary text-white rounded-lg hover:bg-blue-700 text-xs font-bold transition-colors gap-1">
                        <span class="material-symbols-outlined text-sm">admin_panel_settings</span>
                        <span class="hidden md:inline">Admin</span>
                    </a>
                @endif
            </div>
        </header>
        @endif

        {{-- ── Page Content ── --}}
        <main class="flex-1 overflow-auto p-4 md:p-6 lg:p-8">
            {{ $slot }}
        </main>
    </div>
</div>

{{-- Global Toast Notification Manager --}}
<div x-data="{
        toasts: [],
        nextId: 1,
        init() {
            window.__toastManagerReady = true;
            const initial = @js($initialToasts);
            if (Array.isArray(initial)) {
                initial.forEach(t => this.add(t.message, t.type));
            }
            if (Array.isArray(window.__toastQueue) && window.__toastQueue.length) {
                window.__toastQueue.splice(0).forEach(t => this.add(t.message, t.type));
            }
            window.addEventListener('notify', (e) => {
                const raw = e.detail;
                const payload = Array.isArray(raw) ? (raw[0] || {}) : (raw || {});
                const msg = typeof payload === 'string'
                    ? payload
                    : (payload.message || raw?.message || raw?.[0]?.message || '');
                const type = (typeof payload === 'object' && payload.type)
                    ? payload.type
                    : (raw?.type || raw?.[0]?.type || 'success');
                if (msg) {
                    this.add(msg, type);
                }
            });
        },
        add(message, type = 'success') {
            const id = this.nextId++;
            this.toasts.push({ id, message, type: type || 'success' });
            setTimeout(() => this.remove(id), 4200);
        },
        remove(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
     }"
     class="fixed bottom-5 right-5 z-[9998] flex flex-col gap-2.5 max-w-sm w-full px-4 sm:px-0 pointer-events-none"
     aria-live="polite">
    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="opacity-0 translate-y-3 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             :class="{
                'bg-emerald-600 text-white border-emerald-500': toast.type === 'success',
                'bg-red-600 text-white border-red-500': toast.type === 'error',
                'bg-amber-500 text-white border-amber-400': toast.type === 'warning',
                'bg-blue-600 text-white border-blue-500': toast.type !== 'success' && toast.type !== 'error' && toast.type !== 'warning'
             }"
             class="pointer-events-auto flex items-center justify-between gap-3 px-4 py-3 rounded-xl shadow-xl border text-sm font-medium">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="material-symbols-outlined text-lg shrink-0"
                      x-text="toast.type === 'success' ? 'check_circle' : (toast.type === 'error' ? 'error' : (toast.type === 'warning' ? 'warning' : 'info'))"></span>
                <span class="break-words leading-snug" x-text="toast.message"></span>
            </div>
            <button type="button" @click="remove(toast.id)" class="shrink-0 opacity-80 hover:opacity-100 transition-opacity" aria-label="Dismiss notification">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>
    </template>
</div>

@livewireScripts
@stack('scripts')

{{-- Cookie Consent Banner --}}
@include('partials.cookie-consent')

{{-- Custom Footer Code from Settings --}}
{!! setting('footer_code', '') !!}
</body>
</html>
