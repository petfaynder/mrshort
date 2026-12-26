@php
    $authUser = auth()->user();
    if ($authUser && empty($authUser->referral_code)) {
        do {
            $generatedCode = \Illuminate\Support\Str::random(8);
        } while (\App\Models\User::where('referral_code', $generatedCode)->exists());
        $authUser->update(['referral_code' => $generatedCode]);
    }
    $referralUrl = route('register', ['referral_code' => $authUser->referral_code]);
    $brandName = setting('site_name', config('app.name', 'MRShort')) ?: 'MRShort';
    if ($brandName === 'Linkly') {
        $brandName = 'MRShort';
    }
    $commissionPct = (float) setting('referral_commission_rate', 15);
    $banner728Img = url('/images/banners/728x90.png');
    $banner300Img = url('/images/banners/300x250.png');
    $banner728Html = '<a href="' . e($referralUrl) . '" target="_blank" rel="noopener"><img src="' . e($banner728Img) . '" width="728" height="90" alt="' . e($brandName) . ' - Shorten Links & Earn Money" /></a>';
    $banner728Bbcode = '[url=' . $referralUrl . '][img]' . $banner728Img . '[/img][/url]';
    $banner300Html = '<a href="' . e($referralUrl) . '" target="_blank" rel="noopener"><img src="' . e($banner300Img) . '" width="300" height="250" alt="' . e($brandName) . ' - Shorten Links & Earn Money" /></a>';
    $banner300Bbcode = '[url=' . $referralUrl . '][img]' . $banner300Img . '[/img][/url]';
@endphp
<x-user-dashboard-layout>
    <div class="p-4 sm:p-6 md:p-8 bg-card-light dark:bg-card-dark rounded-xl border border-border-light dark:border-border-dark">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap gap-2 text-sm">
                <a class="text-text-light dark:text-text-dark font-medium hover:text-primary" href="{{ route('dashboard') }}">Dashboard</a>
                <span class="text-text-light dark:text-text-dark font-medium">/</span>
                <span class="text-heading-light dark:text-heading-dark font-semibold">Referrals</span>
            </div>

            <div class="flex flex-wrap justify-between gap-3">
                <div>
                    <h1 class="text-2xl sm:text-4xl font-black leading-tight tracking-[-0.033em] text-heading-light dark:text-heading-dark">Referral Program</h1>
                    <p class="text-sm text-text-light dark:text-text-dark mt-1">Invite publishers to {{ $brandName }} and earn {{ $commissionPct }}% lifetime commission on their earnings!</p>
                </div>
            </div>

            {{-- Dynamic Referral Stats from Backend --}}
            <livewire:user.referral-stats />

            {{-- Referral Link & Social Share --}}
            <div class="flex flex-col gap-4 pt-4">
                <h3 class="text-lg font-bold leading-tight tracking-[-0.015em] text-heading-light dark:text-heading-dark">Your Unique Referral Link</h3>
                <div class="flex flex-col sm:flex-row items-center gap-2 p-4 rounded-xl border border-border-light dark:border-border-dark bg-background-light/50 dark:bg-background-dark/50"
                     x-data="{
                        referralLink: @js($referralUrl),
                        copied: false,
                        copyLink() {
                            window.copyTextToClipboard(this.referralLink, 'Referral link copied to clipboard!');
                            this.copied = true;
                            setTimeout(() => this.copied = false, 2000);
                        }
                     }">
                    <input class="w-full flex-1 bg-background-light dark:bg-background-dark border border-border-light dark:border-border-dark text-heading-light dark:text-heading-dark rounded-lg px-3 h-11 text-sm font-mono focus:outline-none focus:ring-2 focus:ring-primary" readonly type="text" x-model="referralLink"/>
                    <button type="button"
                            @click="copyLink()"
                            class="flex items-center justify-center gap-2 h-11 px-5 rounded-lg bg-primary text-white text-sm font-bold w-full sm:w-auto hover:bg-blue-600 transition-colors">
                        <span class="material-symbols-outlined text-base" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                        <span x-text="copied ? 'Copied!' : 'Copy Link'">Copy Link</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3"
                     x-data="{
                        referralLink: @js($referralUrl),
                        shareText: @js('Join ' . $brandName . ' and start earning money from your shortened links! Sign up here:')
                     }">
                    <p class="text-sm font-medium text-text-light dark:text-text-dark">Share directly via:</p>
                    <div class="flex flex-wrap gap-2">
                        {{-- Telegram --}}
                        <a :href="'https://t.me/share/url?url=' + encodeURIComponent(referralLink) + '&text=' + encodeURIComponent(shareText)"
                           target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#229ED9]/15 text-[#229ED9] hover:bg-[#229ED9] hover:text-white text-xs font-bold transition-colors"
                           title="Share on Telegram">
                            <span class="material-symbols-outlined !text-base">send</span>
                            <span>Telegram</span>
                        </a>
                        {{-- WhatsApp --}}
                        <a :href="'https://api.whatsapp.com/send?text=' + encodeURIComponent(shareText + ' ' + referralLink)"
                           target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#25D366]/15 text-[#1da851] dark:text-[#25D366] hover:bg-[#25D366] hover:text-white text-xs font-bold transition-colors"
                           title="Share on WhatsApp">
                            <span class="material-symbols-outlined !text-base">chat</span>
                            <span>WhatsApp</span>
                        </a>
                        {{-- X / Twitter --}}
                        <a :href="'https://twitter.com/intent/tweet?text=' + encodeURIComponent(shareText + ' ' + referralLink)"
                           target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-gray-200 dark:bg-gray-800 text-gray-800 dark:text-white hover:bg-black hover:text-white text-xs font-bold transition-colors"
                           title="Share on X">
                            <span>𝕏</span>
                            <span>Post</span>
                        </a>
                        {{-- Facebook --}}
                        <a :href="'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(referralLink)"
                           target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-blue-600/15 text-blue-600 dark:text-blue-400 hover:bg-blue-600 hover:text-white text-xs font-bold transition-colors"
                           title="Share on Facebook">
                            <span class="material-symbols-outlined !text-base">share</span>
                            <span>Facebook</span>
                        </a>
                        {{-- Email --}}
                        <a :href="'mailto:?subject=' + encodeURIComponent('Join ' + @js($brandName) + ' - Earn Money Shortening Links') + '&body=' + encodeURIComponent(shareText + '\n\n' + referralLink)"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-400 hover:bg-amber-500 hover:text-white text-xs font-bold transition-colors"
                           title="Share via Email">
                            <span class="material-symbols-outlined !text-base">mail</span>
                            <span>Email</span>
                        </a>
                    </div>
                </div>
            </div>

            {{-- Affiliate Banners (HTML & Forum BBCode) --}}
            <div class="flex flex-col gap-4 pt-4">
                <div>
                    <h3 class="text-lg font-bold leading-tight tracking-[-0.015em] text-heading-light dark:text-heading-dark">Affiliate Banners (HTML & BBCode)</h3>
                    <p class="text-xs text-text-light dark:text-text-dark mt-0.5">Embed high-converting banners on your website, blog sidebar, or forum signature.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    {{-- 728x90 Leaderboard Banner --}}
                    <div class="p-5 rounded-xl border border-border-light dark:border-border-dark bg-background-light/50 dark:bg-background-dark/50 space-y-3"
                         x-data="{ copiedHtml: false, copiedBb: false }">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-heading-light dark:text-heading-dark">Leaderboard Banner (728×90)</span>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-primary/10 text-primary">Desktop Header / Forum</span>
                        </div>
                        <div class="rounded-lg bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 px-4 py-3 text-white flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold uppercase tracking-wider">{{ $brandName }} Publisher Network</p>
                                <p class="text-[11px] text-blue-100 truncate">Highest CPM Payouts • Instant Withdrawals • {{ $commissionPct }}% Referral Bonus</p>
                            </div>
                            <span class="shrink-0 bg-white text-blue-700 text-xs font-extrabold px-3 py-1 rounded-md">Start Earning</span>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center gap-2">
                                <input type="text" readonly value="{{ $banner728Html }}" class="flex-1 rounded-lg border border-border-light dark:border-border-dark bg-white dark:bg-gray-900 px-3 py-1.5 text-xs font-mono text-gray-700 dark:text-gray-300"/>
                                <button type="button"
                                        @click="window.copyTextToClipboard(@js($banner728Html), '728x90 HTML snippet copied!'); copiedHtml = true; setTimeout(() => copiedHtml = false, 2000)"
                                        class="px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-semibold hover:bg-blue-600 shrink-0">
                                    <span x-text="copiedHtml ? 'Copied!' : 'Copy HTML'">Copy HTML</span>
                                </button>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="text" readonly value="{{ $banner728Bbcode }}" class="flex-1 rounded-lg border border-border-light dark:border-border-dark bg-white dark:bg-gray-900 px-3 py-1.5 text-xs font-mono text-gray-700 dark:text-gray-300"/>
                                <button type="button"
                                        @click="window.copyTextToClipboard(@js($banner728Bbcode), '728x90 BBCode snippet copied!'); copiedBb = true; setTimeout(() => copiedBb = false, 2000)"
                                        class="px-3 py-1.5 rounded-lg border border-border-light dark:border-border-dark bg-white dark:bg-gray-800 text-heading-light dark:text-heading-dark hover:bg-gray-100 dark:hover:bg-gray-700 text-xs font-semibold shrink-0">
                                    <span x-text="copiedBb ? 'Copied!' : 'Copy BBCode'">Copy BBCode</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- 300x250 Medium Rectangle Banner --}}
                    <div class="p-5 rounded-xl border border-border-light dark:border-border-dark bg-background-light/50 dark:bg-background-dark/50 space-y-3"
                         x-data="{ copiedHtml: false, copiedBb: false }">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-heading-light dark:text-heading-dark">Sidebar Rectangle (300×250)</span>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">Blog / Widget</span>
                        </div>
                        <div class="rounded-lg bg-gradient-to-br from-slate-900 to-blue-900 px-4 py-3 text-white flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold uppercase tracking-wider">Monetize Every Click with {{ $brandName }}</p>
                                <p class="text-[11px] text-slate-300 truncate">Daily Payouts • PayPal, Crypto & Bank Transfer</p>
                            </div>
                            <span class="shrink-0 bg-emerald-500 text-white text-xs font-extrabold px-3 py-1 rounded-md">Join Free</span>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center gap-2">
                                <input type="text" readonly value="{{ $banner300Html }}" class="flex-1 rounded-lg border border-border-light dark:border-border-dark bg-white dark:bg-gray-900 px-3 py-1.5 text-xs font-mono text-gray-700 dark:text-gray-300"/>
                                <button type="button"
                                        @click="window.copyTextToClipboard(@js($banner300Html), '300x250 HTML snippet copied!'); copiedHtml = true; setTimeout(() => copiedHtml = false, 2000)"
                                        class="px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-semibold hover:bg-blue-600 shrink-0">
                                    <span x-text="copiedHtml ? 'Copied!' : 'Copy HTML'">Copy HTML</span>
                                </button>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="text" readonly value="{{ $banner300Bbcode }}" class="flex-1 rounded-lg border border-border-light dark:border-border-dark bg-white dark:bg-gray-900 px-3 py-1.5 text-xs font-mono text-gray-700 dark:text-gray-300"/>
                                <button type="button"
                                        @click="window.copyTextToClipboard(@js($banner300Bbcode), '300x250 BBCode snippet copied!'); copiedBb = true; setTimeout(() => copiedBb = false, 2000)"
                                        class="px-3 py-1.5 rounded-lg border border-border-light dark:border-border-dark bg-white dark:bg-gray-800 text-heading-light dark:text-heading-dark hover:bg-gray-100 dark:hover:bg-gray-700 text-xs font-semibold shrink-0">
                                    <span x-text="copiedBb ? 'Copied!' : 'Copy BBCode'">Copy BBCode</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Performance Tips --}}
            <div class="flex flex-col gap-4 pt-2">
                <h3 class="text-lg font-bold leading-tight tracking-[-0.015em] text-heading-light dark:text-heading-dark">Performance Tips & Best Practices</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="flex items-start gap-4 p-4 rounded-lg border border-border-light dark:border-border-dark">
                        <div class="flex-shrink-0 size-8 flex items-center justify-center rounded-full bg-primary/10 text-primary">
                            <span class="material-symbols-outlined text-lg">share</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-base text-heading-light dark:text-heading-dark">Share Strategically</h4>
                            <p class="text-sm text-text-light dark:text-text-dark mt-1">Post your referral link in Telegram channels, social media bios, and publisher forums to reach active creators.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4 p-4 rounded-lg border border-border-light dark:border-border-dark">
                        <div class="flex-shrink-0 size-8 flex items-center justify-center rounded-full bg-primary/10 text-primary">
                            <span class="material-symbols-outlined text-lg">lightbulb</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-base text-heading-light dark:text-heading-dark">Highlight Payout Proofs</h4>
                            <p class="text-sm text-text-light dark:text-text-dark mt-1">Sharing your withdrawal screenshots alongside your referral link dramatically increases sign-up conversion rates.</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Referred Users Table --}}
            <div class="flex flex-col gap-4 pt-4">
                <h3 class="text-lg font-bold leading-tight tracking-[-0.015em] text-heading-light dark:text-heading-dark">My Referrals</h3>
                <livewire:user.referral-manager />
            </div>
        </div>
    </div>
</x-user-dashboard-layout>
