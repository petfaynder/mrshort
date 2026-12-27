<div class="battle-pass-container">
    @if($season)
        @if(session()->has('success'))
            <div class="mb-4 p-4 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif
        @if(session()->has('error'))
            <div class="mb-4 p-4 rounded-xl bg-red-500/15 border border-red-500/30 text-red-700 dark:text-red-300 text-sm font-medium">
                {{ session('error') }}
            </div>
        @endif
        <div class="bg-gradient-to-br from-purple-50 via-indigo-50/80 to-white dark:from-purple-900/90 dark:via-indigo-900/90 dark:to-indigo-900/90 rounded-2xl p-6 border border-purple-200 dark:border-purple-500/20 shadow-sm">
            <!-- Header -->
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
                <div class="flex items-center gap-4">
                    @if($season->image_path)
                        <img src="{{ Storage::url($season->image_path) }}" alt="{{ $season->name }}" class="w-16 h-16 rounded-xl object-cover">
                    @else
                        <div class="w-16 h-16 rounded-xl bg-gradient-to-br from-purple-600 to-indigo-600 flex items-center justify-center">
                            <span class="text-3xl">🏆</span>
                        </div>
                    @endif
                    <div>
                        <h2 class="text-2xl font-bold text-heading-light dark:text-white">{{ $season->name }}</h2>
                        @if($season->theme)
                            <p class="text-purple-700 dark:text-purple-300 text-sm font-medium">{{ $season->theme }}</p>
                        @endif
                    </div>
                </div>
                <div class="text-left md:text-right">
                    <div class="text-sm text-text-light dark:text-gray-400">Time Remaining</div>
                    <div class="text-xl font-bold text-purple-700 dark:text-purple-400">{{ $season->days_remaining }} days</div>
                    <div class="h-1.5 w-24 bg-purple-200 dark:bg-gray-700 rounded-full mt-1 md:ml-auto">
                        <div class="h-full bg-purple-500 rounded-full" style="width: {{ $season->progress_percent }}%"></div>
                    </div>
                </div>
            </div>

            @if($progress)
                <!-- User Progress -->
                <div class="bg-card-light dark:bg-gray-800/60 border border-border-light dark:border-transparent rounded-xl p-4 mb-6 shadow-xs">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-3 gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-14 h-14 rounded-full bg-gradient-to-br {{ $progress->has_premium ? 'from-amber-500 to-orange-600' : 'from-gray-600 to-gray-700' }} flex items-center justify-center">
                                <span class="text-2xl font-bold text-white">{{ $progress->current_level }}</span>
                            </div>
                            <div>
                                <div class="text-heading-light dark:text-white font-semibold">Level {{ $progress->current_level }}</div>
                                <div class="text-sm text-text-light dark:text-gray-400">{{ number_format($progress->xp) }} XP</div>
                            </div>
                        </div>
                        @if(!$progress->has_premium)
                            <button 
                                wire:click="openUpgradeModal"
                                wire:loading.attr="disabled"
                                class="px-4 py-2 bg-gradient-to-r from-amber-500 to-orange-600 text-white font-semibold rounded-lg hover:from-amber-600 hover:to-orange-700 transition flex items-center gap-2 disabled:opacity-50"
                            >
                                <span wire:loading.remove wire:target="openUpgradeModal" class="material-symbols-outlined text-sm">star</span>
                                <span wire:loading wire:target="openUpgradeModal" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                                Get Premium
                            </button>
                        @else
                            <div class="flex items-center gap-2 text-amber-600 dark:text-amber-400">
                                <span class="material-symbols-outlined">verified</span>
                                <span class="font-semibold">Premium Active</span>
                            </div>
                        @endif
                    </div>
                    
                    <!-- XP Progress Bar -->
                    <div>
                        <div class="h-3 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                            <div 
                                class="h-full bg-gradient-to-r from-purple-500 to-pink-500 transition-all duration-500"
                                style="width: {{ $progress->level_progress }}%"
                            ></div>
                        </div>
                        <div class="flex justify-between text-xs text-text-light dark:text-gray-400 mt-1">
                            <span>Level {{ $progress->current_level }}</span>
                            <span>{{ $progress->xp_to_next_level }} XP remaining</span>
                            <span>Level {{ $progress->current_level + 1 }}</span>
                        </div>
                    </div>
                </div>

                <!-- Rewards Track (renders ALL rewards per level) -->
                <div class="overflow-x-auto pb-4 -mx-2 px-2">
                    <div class="flex gap-4 items-end" style="min-width: max-content;">
                        @for($level = 1; $level <= min($season->max_level ?? 30, 30); $level++)
                            @php
                                $levelRewards = $season->rewards->where('level', $level);
                                $freeRewards = $levelRewards->where('is_premium', false)->values();
                                $premiumRewards = $levelRewards->where('is_premium', true)->values();
                                $isUnlocked = $progress->current_level >= $level;
                            @endphp

                            <div class="flex flex-col items-center justify-end" style="min-width: 76px;">
                                <!-- Premium Rewards -->
                                <div class="flex flex-col items-center gap-2 mb-2 min-h-[56px] justify-end">
                                    @forelse($premiumRewards as $premiumReward)
                                        @php
                                            $isClaimed = $progress->hasClaimedReward($premiumReward->id);
                                            $canClaimPremium = $isUnlocked && $progress->has_premium && !$isClaimed;
                                        @endphp
                                        <div class="relative">
                                            <div
                                                class="w-14 h-14 rounded-xl flex items-center justify-center transition-all relative
                                                    {{ $isUnlocked && $progress->has_premium
                                                        ? ($isClaimed
                                                            ? 'bg-amber-100 dark:bg-amber-600/30 border-2 border-amber-400 dark:border-amber-500/50'
                                                            : 'bg-gradient-to-br from-amber-500 to-orange-600 hover:scale-110 cursor-pointer')
                                                        : 'bg-gray-100 dark:bg-gray-700/50 border border-gray-300 dark:border-gray-600' }}"
                                                @if($canClaimPremium)
                                                    wire:click="claimReward({{ $premiumReward->id }})"
                                                    wire:loading.attr="disabled"
                                                @endif
                                                title="{{ $premiumReward->display_text }}"
                                            >
                                                <span class="text-xl">{{ $premiumReward->reward_icon ?? '🎁' }}</span>
                                                @if(!$progress->has_premium)
                                                    <div class="absolute inset-0 flex items-center justify-center bg-white/60 dark:bg-black/50 rounded-xl">
                                                        <span class="material-symbols-outlined text-gray-600 dark:text-gray-400 text-sm">lock</span>
                                                    </div>
                                                @endif
                                                @if($isClaimed)
                                                    <div class="absolute -top-1 -right-1 w-4 h-4 bg-green-500 rounded-full flex items-center justify-center">
                                                        <span class="material-symbols-outlined text-white" style="font-size: 10px;">check</span>
                                                    </div>
                                                @endif
                                            </div>
                                            <div class="absolute -top-1 -left-1 w-4 h-4 bg-amber-500 rounded flex items-center justify-center">
                                                <span style="font-size: 8px;">⭐</span>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="w-14 h-14"></div>
                                    @endforelse
                                </div>

                                <!-- Level Number -->
                                <div class="w-7 h-7 rounded-full {{ $isUnlocked ? 'bg-purple-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-white' }} flex items-center justify-center text-xs font-bold mb-2">
                                    {{ $level }}
                                </div>

                                <!-- Free Rewards -->
                                <div class="flex flex-col items-center gap-2 min-h-[56px] justify-start">
                                    @forelse($freeRewards as $freeReward)
                                        @php
                                            $isClaimed = $progress->hasClaimedReward($freeReward->id);
                                            $canClaimFree = $isUnlocked && !$isClaimed;
                                        @endphp
                                        <div class="relative">
                                            <div
                                                class="w-14 h-14 rounded-xl flex items-center justify-center transition-all relative
                                                    {{ $isUnlocked
                                                        ? ($isClaimed
                                                            ? 'bg-purple-100 dark:bg-purple-600/30 border-2 border-purple-400 dark:border-purple-500/50'
                                                            : 'bg-gradient-to-br from-purple-500 to-indigo-600 hover:scale-110 cursor-pointer')
                                                        : 'bg-gray-100 dark:bg-gray-700/50 border border-gray-300 dark:border-gray-600' }}"
                                                @if($canClaimFree)
                                                    wire:click="claimReward({{ $freeReward->id }})"
                                                    wire:loading.attr="disabled"
                                                @endif
                                                title="{{ $freeReward->display_text }}"
                                            >
                                                <span class="text-xl">{{ $freeReward->reward_icon ?? '🎁' }}</span>
                                                @if(!$isUnlocked)
                                                    <div class="absolute inset-0 flex items-center justify-center bg-white/50 dark:bg-black/30 rounded-xl">
                                                        <span class="material-symbols-outlined text-gray-600 dark:text-gray-400 text-sm">lock</span>
                                                    </div>
                                                @endif
                                                @if($isClaimed)
                                                    <div class="absolute -top-1 -right-1 w-4 h-4 bg-green-500 rounded-full flex items-center justify-center">
                                                        <span class="material-symbols-outlined text-white" style="font-size: 10px;">check</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <div class="w-14 h-14"></div>
                                    @endforelse
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>

                <!-- Legend -->
                <div class="flex flex-wrap gap-4 mt-4 pt-4 border-t border-border-light dark:border-gray-700">
                    <div class="flex items-center gap-2 text-sm text-text-light dark:text-gray-400">
                        <div class="w-4 h-4 bg-amber-500 rounded"></div>
                        <span>Premium Reward</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-text-light dark:text-gray-400">
                        <div class="w-4 h-4 bg-purple-600 rounded"></div>
                        <span>Free Reward</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-text-light dark:text-gray-400">
                        <div class="w-4 h-4 bg-gray-200 dark:bg-gray-700 rounded border border-gray-300 dark:border-gray-600"></div>
                        <span>Locked</span>
                    </div>
                    <div class="flex items-center gap-2 text-sm text-text-light dark:text-gray-400">
                        <div class="w-4 h-4 bg-green-500 rounded-full flex items-center justify-center">
                            <span class="material-symbols-outlined text-white" style="font-size: 10px;">check</span>
                        </div>
                        <span>Claimed</span>
                    </div>
                </div>
            @else
                <div class="text-center py-8">
                    <p class="text-text-light dark:text-gray-400">Please log in to track the season</p>
                </div>
            @endif
        </div>

        <!-- Premium Upgrade Modal -->
        @if($showUpgradeModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm" wire:click.self="closeUpgradeModal">
                <div class="bg-card-light dark:bg-gray-800 rounded-2xl p-6 max-w-md w-full mx-4 border border-purple-200 dark:border-purple-500/30 shadow-2xl">
                    <div class="text-center mb-6">
                        <div class="w-20 h-20 mx-auto bg-gradient-to-br from-amber-500 to-orange-600 rounded-full flex items-center justify-center mb-4">
                            <span class="text-4xl">⭐</span>
                        </div>
                        <h3 class="text-2xl font-bold text-heading-light dark:text-white">Premium Battle Pass</h3>
                        <p class="text-text-light dark:text-gray-400 mt-2">Unlock all premium rewards!</p>
                    </div>
                    
                    <ul class="space-y-3 mb-6">
                        <li class="flex items-center gap-3 text-heading-light dark:text-gray-300">
                            <span class="material-symbols-outlined text-amber-500 dark:text-amber-400">check_circle</span>
                            2x rewards at every level
                        </li>
                        <li class="flex items-center gap-3 text-heading-light dark:text-gray-300">
                            <span class="material-symbols-outlined text-amber-500 dark:text-amber-400">check_circle</span>
                            Exclusive badges and avatars
                        </li>
                        <li class="flex items-center gap-3 text-heading-light dark:text-gray-300">
                            <span class="material-symbols-outlined text-amber-500 dark:text-amber-400">check_circle</span>
                            Premium profile themes
                        </li>
                        <li class="flex items-center gap-3 text-heading-light dark:text-gray-300">
                            <span class="material-symbols-outlined text-amber-500 dark:text-amber-400">check_circle</span>
                            Guaranteed Diamond Box at season end
                        </li>
                    </ul>
                    
                    <div class="bg-amber-50 dark:bg-gray-700/50 border border-amber-200/70 dark:border-transparent rounded-xl p-4 mb-4">
                        <div class="text-center">
                            <div class="text-3xl font-bold text-amber-600 dark:text-amber-400">{{ number_format($season->premium_price_points) }} Points</div>
                            <div class="text-xs text-text-light dark:text-gray-400 mt-1">Your Balance: {{ number_format(auth()->user()->gamification_points ?? 0) }} Points</div>
                        </div>
                    </div>

                    @if(session()->has('error'))
                        <div class="mb-4 p-3 rounded-lg bg-red-500/20 border border-red-500/40 text-red-700 dark:text-red-300 text-xs text-center">
                            {{ session('error') }}
                        </div>
                    @endif
                    
                    <div class="flex gap-3">
                        <button 
                            wire:click="closeUpgradeModal"
                            class="flex-1 px-4 py-3 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 font-semibold rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition"
                        >
                            Cancel
                        </button>
                        <button 
                            wire:click="upgradeToPremium"
                            wire:loading.attr="disabled"
                            class="flex-1 px-4 py-3 bg-gradient-to-r from-amber-500 to-orange-600 text-white font-semibold rounded-lg hover:from-amber-600 hover:to-orange-700 transition disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="upgradeToPremium">Purchase</span>
                            <span wire:loading wire:target="upgradeToPremium">Processing...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @else
        <div class="bg-card-light dark:bg-gray-800/60 rounded-2xl p-8 border border-border-light dark:border-gray-700 shadow-sm text-center">
            <span class="text-5xl mb-4 block">🏆</span>
            <h3 class="text-xl font-bold text-heading-light dark:text-white mb-2">No active season at the moment</h3>
            <p class="text-text-light dark:text-gray-400">A new season will start soon!</p>
        </div>
    @endif
</div>
