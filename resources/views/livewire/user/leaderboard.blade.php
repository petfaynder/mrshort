<div class="p-6 md:p-8">
    @php
        $formatMetric = function ($u) use ($filter) {
            return match ($filter) {
                'monthly' => '$' . number_format((float) ($u->monthly_earnings ?? 0), 2),
                'weekly' => number_format((int) ($u->current_streak ?? 0)),
                default => number_format((int) ($u->gamification_points ?? 0)),
            };
        };
        $metricShortUnit = match ($filter) {
            'monthly' => 'earned',
            'weekly' => 'days',
            default => 'pts',
        };
        $metricFullLabel = match ($filter) {
            'monthly' => 'Monthly Earnings',
            'weekly' => 'Day Streak',
            default => 'Points',
        };
        $avatarUrl = fn ($u) => $u->avatar ?: ('https://ui-avatars.com/api/?name=' . urlencode($u->name ?? 'User'));
    @endphp

    <div class="max-w-4xl mx-auto">
        <div class="flex justify-center mb-8">
            <div class="bg-card-light dark:bg-card-dark border border-border-light dark:border-border-dark p-1.5 rounded-lg shadow-sm flex items-center gap-2">
                <button wire:click="$set('filter', 'all_time')" class="px-4 py-2 text-sm font-semibold rounded-md {{ $filter === 'all_time' ? 'bg-primary text-white' : 'text-text-light dark:text-text-dark hover:bg-gray-100 dark:hover:bg-gray-700' }} transition-colors flex items-center gap-2">
                    <span wire:loading wire:target="$set('filter', 'all_time')" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                    All Time
                </button>
                <button wire:click="$set('filter', 'monthly')" class="px-4 py-2 text-sm font-semibold rounded-md {{ $filter === 'monthly' ? 'bg-primary text-white' : 'text-text-light dark:text-text-dark hover:bg-gray-100 dark:hover:bg-gray-700' }} transition-colors flex items-center gap-2">
                    <span wire:loading wire:target="$set('filter', 'monthly')" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                    Monthly
                </button>
                <button wire:click="$set('filter', 'weekly')" class="px-4 py-2 text-sm font-semibold rounded-md {{ $filter === 'weekly' ? 'bg-primary text-white' : 'text-text-light dark:text-text-dark hover:bg-gray-100 dark:hover:bg-gray-700' }} transition-colors flex items-center gap-2">
                    <span wire:loading wire:target="$set('filter', 'weekly')" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                    Weekly
                </button>
            </div>
        </div>

        @if($topThree && $topThree->count() > 0)
            <div class="grid grid-cols-3 gap-2 sm:gap-4 md:gap-8 items-end mb-8 sm:mb-12">
                {{-- 2nd Place --}}
                @if(isset($topThree[1]))
                    <div class="bg-card-light dark:bg-card-dark p-2 sm:p-4 rounded-xl border border-border-light dark:border-border-dark shadow-md text-center flex flex-col items-center transform hover:scale-105 transition-transform duration-300">
                        <span class="text-xl sm:text-4xl font-extrabold text-slate-300 dark:text-slate-600 mb-1 sm:mb-2">2.</span>
                        <img alt="Avatar for {{ $topThree[1]->name }}" class="w-10 h-10 sm:w-20 sm:h-20 rounded-full object-cover border-4 border-slate-300 dark:border-slate-600 mb-1 sm:mb-3" src="{{ $avatarUrl($topThree[1]) }}"/>
                        <h3 class="font-bold text-xs sm:text-lg text-heading-light dark:text-heading-dark truncate w-full px-1">{{ Str::limit($topThree[1]->name, 12) }}</h3>
                        <p class="text-xs text-primary font-semibold">{{ $formatMetric($topThree[1]) }}@if($filter !== 'monthly')<span class="hidden sm:inline"> {{ $metricShortUnit }}</span>@endif</p>
                    </div>
                @endif

                {{-- 1st Place --}}
                @if(isset($topThree[0]))
                    <div class="bg-card-light dark:bg-card-dark p-2 sm:p-4 rounded-xl border-2 border-amber-400 dark:border-amber-400 shadow-lg text-center flex flex-col items-center order-first md:order-none transform scale-105 sm:scale-110 hover:scale-110 transition-transform duration-300 relative">
                        <div class="absolute -top-3 sm:-top-4 text-xl sm:text-3xl">👑</div>
                        <span class="text-2xl sm:text-5xl font-extrabold text-amber-400 mb-1 sm:mb-2">1.</span>
                        <img alt="Avatar for {{ $topThree[0]->name }}" class="w-12 h-12 sm:w-24 sm:h-24 rounded-full object-cover border-4 border-amber-400 mb-1 sm:mb-3" src="{{ $avatarUrl($topThree[0]) }}"/>
                        <h3 class="font-bold text-xs sm:text-xl text-heading-light dark:text-heading-dark truncate w-full px-1">{{ Str::limit($topThree[0]->name, 12) }}</h3>
                        <p class="text-xs text-primary font-semibold">{{ $formatMetric($topThree[0]) }}@if($filter !== 'monthly')<span class="hidden sm:inline"> {{ $metricShortUnit }}</span>@endif</p>
                    </div>
                @endif

                {{-- 3rd Place --}}
                @if(isset($topThree[2]))
                    <div class="bg-card-light dark:bg-card-dark p-2 sm:p-4 rounded-xl border border-border-light dark:border-border-dark shadow-md text-center flex flex-col items-center transform hover:scale-105 transition-transform duration-300">
                        <span class="text-xl sm:text-4xl font-extrabold text-orange-400/70 dark:text-orange-700/80 mb-1 sm:mb-2">3.</span>
                        <img alt="Avatar for {{ $topThree[2]->name }}" class="w-10 h-10 sm:w-20 sm:h-20 rounded-full object-cover border-4 border-orange-400/50 dark:border-orange-700/60 mb-1 sm:mb-3" src="{{ $avatarUrl($topThree[2]) }}"/>
                        <h3 class="font-bold text-xs sm:text-lg text-heading-light dark:text-heading-dark truncate w-full px-1">{{ Str::limit($topThree[2]->name, 12) }}</h3>
                        <p class="text-xs text-primary font-semibold">{{ $formatMetric($topThree[2]) }}@if($filter !== 'monthly')<span class="hidden sm:inline"> {{ $metricShortUnit }}</span>@endif</p>
                    </div>
                @endif
            </div>

            @if($leaderboard->count() > 0)
                <div class="bg-card-light dark:bg-card-dark rounded-xl border border-border-light dark:border-border-dark shadow-sm">
                    <div class="space-y-2 p-4">
                        @foreach($leaderboard as $index => $user)
                            @php
                                $rank = $topThree->count() + ($leaderboard->firstItem() ?? 1) + $index;
                                $userLevel = $user->userLevel?->level ?? $user->level ?? 1;
                            @endphp
                            @if(Auth::id() == $user->id)
                                {{-- Current User's Rank --}}
                                <div class="flex items-center p-3 rounded-lg bg-primary/10 border border-primary/20">
                                    <span class="w-8 text-center font-bold text-primary">{{ $rank }}</span>
                                    <img alt="Your avatar" class="w-10 h-10 rounded-full object-cover mx-4 border-2 border-primary" src="{{ $avatarUrl($user) }}"/>
                                    <div class="flex-1">
                                        <p class="font-semibold text-primary">{{ $user->name }} (You)</p>
                                        <p class="text-xs text-primary/80">Level: {{ $userLevel }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-bold text-primary">{{ $formatMetric($user) }}</p>
                                        <p class="text-xs text-primary/80">{{ $metricFullLabel }}</p>
                                    </div>
                                </div>
                            @else
                                {{-- Other Users --}}
                                <div class="flex items-center p-3 rounded-lg hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                                    <span class="w-8 text-center font-bold text-text-light dark:text-text-dark">{{ $rank }}</span>
                                    <img alt="Avatar for {{ $user->name }}" class="w-10 h-10 rounded-full object-cover mx-4" src="{{ $avatarUrl($user) }}"/>
                                    <div class="flex-1">
                                        <p class="font-semibold text-heading-light dark:text-heading-dark">{{ $user->name }}</p>
                                        <p class="text-xs text-text-light dark:text-text-dark">Level: {{ $userLevel }}</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-bold text-primary">{{ $formatMetric($user) }}</p>
                                        <p class="text-xs text-text-light dark:text-text-dark">{{ $metricFullLabel }}</p>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                    <div class="p-4 border-t border-border-light dark:border-border-dark">
                        {{ $leaderboard->links() }}
                    </div>
                </div>
            @endif
        @else
            <div class="text-center py-12">
                <p class="text-text-light dark:text-text-dark">No data to display on the leaderboard.</p>
            </div>
        @endif
    </div>
</div>
