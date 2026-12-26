<div class="mystery-boxes-page space-y-8">
    @if(session()->has('success'))
        <div class="p-4 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif
    @if(session()->has('warning'))
        <div class="p-4 rounded-xl bg-amber-500/15 border border-amber-500/30 text-amber-700 dark:text-amber-300 text-sm font-medium">
            {{ session('warning') }}
        </div>
    @endif
    @if(session()->has('error'))
        <div class="p-4 rounded-xl bg-red-500/15 border border-red-500/30 text-red-700 dark:text-red-300 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-3">
                <span class="text-3xl">🎁</span> Mystery Boxes
            </h2>
            <p class="text-slate-500 dark:text-gray-400 mt-1">Earn mystery boxes from milestones & Battle Pass, or buy them directly with points!</p>
        </div>
        <div class="px-4 py-2.5 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm">
            <div class="text-xs text-slate-500 dark:text-gray-400">Your Balance</div>
            <div class="text-lg font-bold text-amber-600 dark:text-amber-400">{{ number_format(auth()->user()->gamification_points ?? 0) }} Points</div>
        </div>
    </div>

    {{-- Unopened Mystery Boxes --}}
    <div>
        <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-4">Your Unopened Boxes ({{ count($unopenedBoxes) }})</h3>

        @if(count($unopenedBoxes) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($unopenedBoxes as $box)
                    @php
                        $source = (string) $box->source;
                        $sourceLabel = match (true) {
                            str_starts_with($source, 'link_milestone') || str_starts_with($source, 'links_milestone') => '🔗 Link Milestone',
                            str_starts_with($source, 'click_milestone') || str_starts_with($source, 'clicks_milestone') => '👆 Click Milestone',
                            str_starts_with($source, 'referral_milestone') => '🤝 Referral Milestone',
                            str_starts_with($source, 'battle_pass') => '🎖️ Battle Pass',
                            $source === 'shop' => '🛒 Points Shop',
                            $source === 'weekly_challenge' => '🎯 Weekly Challenge',
                            $source === 'monthly_top10' => '🏆 Monthly Top 10',
                            default => ucfirst(str_replace('_', ' ', $source)),
                        };
                    @endphp
                    <div
                        class="relative bg-white dark:bg-slate-800 rounded-xl p-6 border-2 transition-all duration-300 hover:scale-105 group shadow-sm"
                        style="
                            background: linear-gradient(135deg, {{ $box->mysteryBox->tier_color }}22, {{ $box->mysteryBox->tier_color }}08);
                            border-color: {{ $box->mysteryBox->tier_color }}60;
                        "
                    >
                        <div class="relative text-center">
                            <div class="text-6xl mb-4 animate-bounce">
                                {{ $box->mysteryBox->icon ?? '🎁' }}
                            </div>

                            <div
                                class="inline-block px-3 py-1 rounded-full text-xs font-bold mb-2 bg-slate-900/80"
                                style="color: {{ $box->mysteryBox->tier_color }};"
                            >
                                {{ $box->mysteryBox->tier_label }}
                            </div>

                            <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-1">{{ $box->mysteryBox->name }}</h3>

                            <p class="text-xs text-slate-600 dark:text-gray-400 mb-4 font-medium">
                                {{ $sourceLabel }}
                            </p>

                            <button
                                type="button"
                                wire:click="openBox({{ $box->id }})"
                                wire:loading.attr="disabled"
                                class="w-full py-2.5 rounded-lg font-bold transition-all hover:opacity-90 disabled:opacity-50"
                                style="background: {{ $box->mysteryBox->tier_color }}; color: #1a1a2e;"
                            >
                                <span wire:loading.remove wire:target="openBox({{ $box->id }})">Open Box!</span>
                                <span wire:loading wire:target="openBox({{ $box->id }})">Opening...</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="bg-white dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl p-10 text-center">
                <div class="text-5xl mb-3 opacity-60">📦</div>
                <h3 class="text-lg font-semibold text-slate-700 dark:text-gray-300 mb-1">No unopened mystery boxes</h3>
                <p class="text-sm text-slate-500 dark:text-gray-400">Reach link/click/referral milestones, level up your Battle Pass, or purchase boxes below!</p>
            </div>
        @endif
    </div>

    {{-- Buy Mystery Boxes with Points Shop --}}
    @if(count($shopBoxes) > 0)
        <div>
            <div class="mb-4">
                <h3 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <span>🛒</span> Buy Mystery Boxes with Points
                </h3>
                <p class="text-sm text-slate-500 dark:text-gray-400">Unlock Bronze, Silver, Gold, and Diamond mystery boxes anytime using your gamification points.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach($shopBoxes as $shopBox)
                    @php
                        $price = $this->getBoxPrice($shopBox->tier);
                        $canAfford = (auth()->user()->gamification_points ?? 0) >= $price;
                        $contents = is_array($shopBox->contents) ? $shopBox->contents : [];
                        $pointMins = array_filter(array_column($contents, 'min'));
                        $pointMaxs = array_filter(array_column($contents, 'max'));
                        $minPts = !empty($pointMins) ? min($pointMins) : null;
                        $maxPts = !empty($pointMaxs) ? max($pointMaxs) : null;
                    @endphp
                    <div
                        class="bg-white dark:bg-slate-800 rounded-xl p-5 border-2 flex flex-col justify-between shadow-sm"
                        style="border-color: {{ $shopBox->tier_color }}50;"
                    >
                        <div class="text-center">
                            <div class="text-5xl mb-3">{{ $shopBox->icon ?? '🎁' }}</div>
                            <span
                                class="inline-block px-3 py-0.5 rounded-full text-xs font-bold mb-2 bg-slate-900/80"
                                style="color: {{ $shopBox->tier_color }};"
                            >
                                {{ $shopBox->tier_label }}
                            </span>
                            <h4 class="text-base font-bold text-slate-900 dark:text-white">{{ $shopBox->tier_label }} Box</h4>
                            <p class="text-xs text-slate-500 dark:text-gray-400 mt-1">
                                @if($minPts && $maxPts)
                                    Win {{ number_format($minPts) }}–{{ number_format($maxPts) }} pts or Streak Freezes
                                @else
                                    {{ $shopBox->description }}
                                @endif
                            </p>
                        </div>

                        <div class="mt-5 pt-4 border-t border-slate-200 dark:border-slate-700">
                            <div class="text-center text-lg font-extrabold text-amber-600 dark:text-amber-400 mb-3">
                                {{ number_format($price) }} Points
                            </div>
                            <button
                                type="button"
                                wire:click="buyBox({{ $shopBox->id }})"
                                wire:loading.attr="disabled"
                                class="w-full py-2.5 px-4 rounded-lg text-sm font-bold transition {{ $canAfford ? 'bg-primary text-white hover:opacity-90' : 'bg-slate-200 dark:bg-slate-700 text-slate-500 dark:text-gray-400 hover:opacity-80' }} disabled:opacity-50"
                            >
                                <span wire:loading.remove wire:target="buyBox({{ $shopBox->id }})">
                                    {{ $canAfford ? 'Buy ' . $shopBox->tier_label . ' Box' : 'Need ' . number_format($price) . ' Pts' }}
                                </span>
                                <span wire:loading wire:target="buyBox({{ $shopBox->id }})">Purchasing...</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Result Modal -->
    @if($showResultModal && $wonReward)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 backdrop-blur-sm"
            x-data
            x-init="
                if (typeof confetti !== 'undefined') {
                    confetti({
                        particleCount: 150,
                        spread: 70,
                        origin: { y: 0.6 }
                    });
                }
            "
        >
            <div class="bg-gradient-to-br from-gray-900 to-gray-800 rounded-2xl p-8 max-w-md w-full mx-4 border border-purple-500/30 shadow-2xl text-center animate-bounce-in">
                <div class="text-6xl mb-4">🎉</div>
                <h2 class="text-2xl font-bold text-white mb-4">Box Opened!</h2>

                <div class="bg-gradient-to-r from-yellow-400/20 to-orange-500/20 rounded-xl p-6 mb-6 border border-yellow-500/30">
                    @if(($wonReward['type'] ?? '') === 'points')
                        <div class="text-5xl font-bold text-yellow-400 mb-2">
                            +{{ number_format($wonReward['value']) }}
                        </div>
                        <p class="text-gray-300">Points Won!</p>
                    @elseif(($wonReward['type'] ?? '') === 'streak_freeze')
                        <div class="text-5xl mb-2">🛡️</div>
                        <div class="text-2xl font-bold text-blue-400 mb-2">Streak Freeze</div>
                        <p class="text-gray-300">x{{ $wonReward['value'] ?? 1 }}</p>
                    @else
                        <div class="text-5xl mb-2">🏅</div>
                        <div class="text-xl font-bold text-purple-400">Special Reward!</div>
                    @endif
                </div>

                <button
                    wire:click="closeResultModal"
                    class="px-6 py-3 bg-gradient-to-r from-purple-500 to-indigo-500 text-white font-semibold rounded-full hover:opacity-90 transition-opacity"
                >
                    Awesome! 🎉
                </button>
            </div>
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <style>
        @keyframes bounce-in {
            0% { transform: scale(0.5); opacity: 0; }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); opacity: 1; }
        }
        .animate-bounce-in {
            animation: bounce-in 0.5s ease-out;
        }
    </style>
</div>
