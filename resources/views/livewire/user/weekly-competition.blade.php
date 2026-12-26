<div class="weekly-competition-widget">
    @if($competition)
        <div class="bg-white dark:bg-slate-800 rounded-xl p-5 border border-slate-200 dark:border-amber-500/20 shadow-sm">
            <!-- Switcher Tabs for Multiple Active Competitions -->
            @if(count($activeCompetitions) > 1)
                <div class="flex flex-wrap gap-2 mb-4 pb-3 border-b border-slate-200 dark:border-slate-700">
                    @foreach($activeCompetitions as $comp)
                        <button
                            type="button"
                            wire:click="selectCompetition({{ $comp->id }})"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $competition->id === $comp->id ? 'bg-amber-500 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-gray-300 hover:bg-slate-200 dark:hover:bg-slate-600' }}"
                        >
                            {{ $comp->type_label }}
                        </button>
                    @endforeach
                </div>
            @endif

            <!-- Header -->
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-3">
                    <span class="text-3xl">🏆</span>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ $competition->title }}</h3>
                        <p class="text-xs text-slate-500 dark:text-gray-400">{{ $competition->type_label }}</p>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-xs text-slate-500 dark:text-gray-400">Ends</div>
                    <div class="text-sm font-semibold text-amber-600 dark:text-amber-400">
                        {{ $competition->end_date->format('d.m H:i') }}
                    </div>
                </div>
            </div>

            <!-- Countdown -->
            <div class="mb-4 text-center" wire:key="comp-countdown-{{ $competition->id }}">
                <div
                    class="inline-flex items-center gap-2 bg-slate-100 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 rounded-lg px-4 py-2"
                    x-data="{
                        endTime: new Date('{{ $competition->end_date->toIso8601String() }}').getTime(),
                        remaining: '',
                        init() {
                            this.updateCountdown();
                            setInterval(() => this.updateCountdown(), 1000);
                        },
                        updateCountdown() {
                            const now = new Date().getTime();
                            const distance = this.endTime - now;
                            if (distance < 0) {
                                this.remaining = 'Ended!';
                                return;
                            }
                            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                            this.remaining = days + 'd ' + hours + 'h ' + minutes + 'm ' + seconds + 's';
                        }
                    }"
                >
                    <span class="text-slate-500 dark:text-gray-400">⏱️</span>
                    <span class="text-amber-600 dark:text-amber-400 font-mono font-semibold" x-text="remaining"></span>
                </div>
            </div>

            <!-- Your Position -->
            @if($userEntry)
                <div class="mb-4 bg-amber-50 dark:bg-amber-600/20 rounded-lg p-3 border border-amber-300 dark:border-amber-500/30">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="text-2xl font-bold text-amber-600 dark:text-amber-400">#{{ $userRank ?? '-' }}</span>
                            <span class="text-slate-700 dark:text-gray-300 font-medium">Your Rank</span>
                        </div>
                        <div class="text-right">
                            <div class="text-xl font-bold text-slate-900 dark:text-white">{{ number_format($userEntry->score) }}</div>
                            <div class="text-xs text-slate-500 dark:text-gray-400">{{ $competition->unit_label }}</div>
                        </div>
                    </div>
                </div>
            @else
                <div class="mb-4 bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700/60 rounded-lg p-3 text-center">
                    <p class="text-slate-600 dark:text-gray-400 text-sm">Shorten links, get clicks, or refer friends to enter this competition!</p>
                </div>
            @endif

            <!-- Leaderboard -->
            <div class="space-y-2">
                <h4 class="text-sm font-semibold text-slate-600 dark:text-gray-400 mb-2">Top 10</h4>
                @forelse($leaderboardData ?? [] as $index => $entry)
                    <div class="flex items-center justify-between p-2.5 rounded-lg border {{ $entry->user_id === auth()->id() ? 'bg-amber-50 dark:bg-amber-600/20 border-amber-300 dark:border-amber-500/30' : 'bg-slate-50 dark:bg-slate-900/40 border-slate-200/70 dark:border-transparent' }}">
                        <div class="flex items-center gap-3">
                            <span class="w-8 text-center font-bold {{ $index < 3 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-gray-500' }}">
                                @if($index === 0) 🥇
                                @elseif($index === 1) 🥈
                                @elseif($index === 2) 🥉
                                @else {{ $index + 1 }}
                                @endif
                            </span>
                            <div class="flex items-center gap-2">
                                @if($entry->user?->avatar)
                                    <img src="{{ $entry->user->avatar }}" class="w-6 h-6 rounded-full object-cover" alt="">
                                @else
                                    <div class="w-6 h-6 rounded-full bg-slate-200 dark:bg-gray-700 text-slate-700 dark:text-gray-200 flex items-center justify-center text-xs font-bold">
                                        {{ substr($entry->user->name ?? 'U', 0, 1) }}
                                    </div>
                                @endif
                                <span class="text-sm {{ $entry->user_id === auth()->id() ? 'text-amber-700 dark:text-amber-400 font-semibold' : 'text-slate-800 dark:text-gray-300' }}">
                                    {{ Str::limit($entry->user->name ?? 'User', 15) }}
                                </span>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="font-semibold text-slate-900 dark:text-white">{{ number_format($entry->score) }}</span>
                            <span class="text-xs text-slate-500 dark:text-gray-400 ml-1">{{ $competition->unit_label }}</span>
                        </div>
                    </div>
                @empty
                    <div class="text-center text-slate-500 dark:text-gray-500 py-4 text-sm">
                        No participants yet
                    </div>
                @endforelse
            </div>

            <!-- Prize Info (valid HTML: div outside button) -->
            <div class="mt-4 pt-4 border-t border-slate-200 dark:border-gray-700" x-data="{ open: false }">
                <button
                    type="button"
                    class="w-full text-center text-sm font-medium text-slate-600 dark:text-gray-400 hover:text-amber-600 dark:hover:text-amber-400 transition"
                    @click="open = !open"
                >
                    <span x-show="!open">🎁 View Prizes</span>
                    <span x-show="open">🎁 Hide Prizes</span>
                </button>
                <div x-show="open" class="mt-3 space-y-1.5 text-left bg-slate-50 dark:bg-slate-900/50 p-3 rounded-lg border border-slate-200 dark:border-slate-700">
                    @foreach($competition->prize_structure ?? [] as $prize)
                        <div class="flex justify-between text-xs text-slate-700 dark:text-gray-300">
                            <span>
                                @if(isset($prize['rank_to']) && $prize['rank_to'])
                                    Rank #{{ $prize['rank'] }}–#{{ $prize['rank_to'] }}
                                @else
                                    Rank #{{ $prize['rank'] }}
                                @endif
                            </span>
                            <span class="text-amber-600 dark:text-amber-400 font-semibold">{{ number_format($prize['points']) }} points</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @else
        <div class="bg-white dark:bg-slate-800 rounded-xl p-5 border border-slate-200 dark:border-gray-700 shadow-sm">
            <div class="text-center text-slate-500 dark:text-gray-400">
                <span class="text-4xl mb-2 block">🏆</span>
                <p class="font-medium text-slate-700 dark:text-gray-300">No active competition at the moment</p>
                <p class="text-xs mt-1">New competitions will start soon!</p>
            </div>
        </div>
    @endif
</div>
