<div class="streak-display">
    <!-- Compact Streak Widget for Dashboard -->
    <div class="bg-white dark:bg-slate-800 bg-gradient-to-r from-orange-500/10 via-red-500/10 to-yellow-500/10 dark:from-orange-600/20 dark:via-red-600/20 dark:to-yellow-600/20 rounded-xl p-4 border border-orange-500/30 shadow-sm">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <!-- Fire Icon with Animation -->
                <div class="relative">
                    <span class="text-4xl {{ $streakStatus['current_streak'] > 0 ? 'animate-pulse' : 'grayscale opacity-50' }}">🔥</span>
                    @if($streakStatus['current_streak'] >= 7)
                        <span class="absolute -top-1 -right-1 text-lg">⭐</span>
                    @endif
                </div>

                <div>
                    <div class="flex items-baseline gap-2">
                        <span class="text-3xl font-bold text-slate-900 dark:text-white">{{ $streakStatus['current_streak'] }}</span>
                        <span class="text-slate-600 dark:text-gray-400">days</span>
                    </div>
                    <p class="text-sm text-slate-600 dark:text-gray-400">
                        @if($streakStatus['is_active_today'])
                            <span class="text-emerald-600 dark:text-green-400 font-medium">✓ Active today</span>
                        @else
                            <span class="text-amber-600 dark:text-yellow-400 font-medium">⚠ Keep your streak!</span>
                        @endif
                    </p>
                </div>
            </div>

            <div class="text-right">
                <div class="text-sm text-slate-600 dark:text-gray-400 mb-1">
                    Longest: <span class="text-orange-600 dark:text-orange-400 font-semibold">{{ $streakStatus['longest_streak'] }} days</span>
                </div>
                @if($streakStatus['freeze_available'] > 0)
                    <div class="flex items-center justify-end gap-1 text-xs text-blue-600 dark:text-blue-400 font-medium">
                        <span>🛡️</span>
                        <span>{{ $streakStatus['freeze_available'] }} freeze</span>
                    </div>
                @endif
            </div>
        </div>

        <!-- Next Milestone Progress -->
        @php
            $nextMilestone = collect($streakStatus['milestones'])->first(fn($m) => !$m['claimed'] && !$m['reachable']);
            $currentStreak = $streakStatus['current_streak'];
        @endphp
        @if($nextMilestone)
            @php
                $daysRequired = max(1, (int) $nextMilestone['milestone']->days_required);
            @endphp
            <div class="mt-4">
                <div class="flex justify-between text-xs text-slate-600 dark:text-gray-400 mb-1">
                    <span>Next milestone</span>
                    <span>{{ $daysRequired }} days</span>
                </div>
                <div class="w-full bg-slate-200 dark:bg-gray-700 rounded-full h-2">
                    <div
                        class="bg-gradient-to-r from-orange-500 to-yellow-500 h-2 rounded-full transition-all duration-500"
                        style="width: {{ min(100, ($currentStreak / $daysRequired) * 100) }}%"
                    ></div>
                </div>
                <div class="flex justify-between text-xs mt-1">
                    <span class="text-orange-600 dark:text-orange-400 font-medium">{{ $nextMilestone['milestone']->points_reward }} points</span>
                    @if($nextMilestone['milestone']->badgeReward)
                        <span class="text-purple-600 dark:text-purple-400 font-medium">+ Badge</span>
                    @endif
                </div>
            </div>
        @endif
    </div>

    <!-- Milestones Grid (Collapsible) -->
    <div x-data="{ open: false }" class="mt-4">
        <button
            type="button"
            @click="open = !open"
            class="w-full flex items-center justify-between px-4 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-lg text-slate-700 dark:text-gray-300 hover:bg-slate-50 dark:hover:bg-slate-700/80 transition shadow-sm"
        >
            <span class="font-medium">Streak Milestones</span>
            <svg :class="{ 'rotate-180': open }" class="w-5 h-5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>

        <div x-show="open" x-collapse class="mt-3 grid grid-cols-2 md:grid-cols-4 gap-3">
            @foreach($streakStatus['milestones'] as $item)
                @php
                    $milestone = $item['milestone'];
                    $claimed = $item['claimed'];
                    $reachable = $item['reachable'];
                @endphp
                <div class="
                    p-3 rounded-lg border transition-all
                    {{ $claimed ? 'bg-emerald-50 dark:bg-green-900/30 border-emerald-400 dark:border-green-500/50' : ($reachable ? 'bg-amber-50 dark:bg-yellow-900/30 border-amber-400 dark:border-yellow-500/50 animate-pulse' : 'bg-white dark:bg-slate-800/50 border-slate-200 dark:border-gray-700') }}
                ">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-lg font-bold {{ $claimed ? 'text-emerald-700 dark:text-green-400' : ($reachable ? 'text-amber-700 dark:text-yellow-400' : 'text-slate-500 dark:text-gray-500') }}">
                            {{ $milestone->days_required }} days
                        </span>
                        @if($claimed)
                            <span class="text-emerald-600 dark:text-green-400">✓</span>
                        @elseif($reachable)
                            <span class="text-amber-600 dark:text-yellow-400">🎁</span>
                        @else
                            <span class="text-slate-400 dark:text-gray-600">🔒</span>
                        @endif
                    </div>
                    <div class="text-xs space-y-1">
                        <div class="{{ $claimed || $reachable ? 'text-slate-700 dark:text-gray-300 font-medium' : 'text-slate-500 dark:text-gray-500' }}">
                            +{{ $milestone->points_reward }} points
                        </div>
                        @if($milestone->badgeReward)
                            <div class="text-purple-600 dark:text-purple-400">🏅 {{ $milestone->badgeReward->name }}</div>
                        @endif
                        @if($milestone->bonus_type === 'streak_freeze')
                            <div class="text-blue-600 dark:text-blue-400">🛡️ +{{ $milestone->bonus_value }} freeze</div>
                        @elseif($milestone->bonus_type === 'xp_boost')
                            <div class="text-amber-600 dark:text-yellow-400">⚡ +{{ $milestone->bonus_value }}% XP</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
