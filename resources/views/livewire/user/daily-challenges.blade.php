<div class="daily-challenges-widget">
    <div class="bg-white dark:bg-slate-800 rounded-xl p-5 border border-slate-200 dark:border-blue-500/20 shadow-sm">
        @if(session()->has('success'))
            <div class="mb-3 p-2.5 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-xs font-medium">
                {{ session('success') }}
            </div>
        @endif
        @if(session()->has('warning'))
            <div class="mb-3 p-2.5 rounded-lg bg-amber-500/15 border border-amber-500/30 text-amber-700 dark:text-amber-300 text-xs font-medium">
                {{ session('warning') }}
            </div>
        @endif

        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <span class="text-2xl">🎯</span> Daily Challenges
            </h3>
            <span class="text-sm font-medium text-slate-500 dark:text-gray-400">
                {{ count($todaysChallenges->completed_ids ?? []) }}/{{ count($todaysChallenges->challenge_ids ?? []) }}
            </span>
        </div>

        <!-- Challenges List -->
        <div class="space-y-3">
            @foreach($todaysChallenges->challenge_ids ?? [] as $challengeId)
                @php
                    $challenge = $challengeDetails[$challengeId] ?? null;
                    if (!$challenge) continue;

                    $progress = (int) ($todaysChallenges->progress[$challengeId] ?? 0);
                    $targetValue = max(1, (int) ($challenge['target_value'] ?? 1));
                    $isCompleted = in_array($challengeId, $todaysChallenges->completed_ids ?? []);
                    $percentage = min(100, ($progress / $targetValue) * 100);
                    $isShareChallenge = str_starts_with((string) ($challenge['type'] ?? ''), 'share_links');
                @endphp

                <div class="bg-slate-50 dark:bg-slate-900/60 rounded-lg p-3 border {{ $isCompleted ? 'border-emerald-500/40' : 'border-slate-200 dark:border-slate-700/60' }}">
                    <div class="flex justify-between items-start gap-2 mb-2">
                        <div class="flex items-center gap-2">
                            @if($isCompleted)
                                <span class="text-emerald-600 dark:text-green-400 font-bold">✓</span>
                            @else
                                <span class="text-slate-400 dark:text-gray-500">○</span>
                            @endif
                            <span class="font-medium {{ $isCompleted ? 'text-emerald-700 dark:text-green-400' : 'text-slate-900 dark:text-white' }}">
                                {{ $challenge['title'] }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($isShareChallenge && !$isCompleted)
                                <livewire:user.share-link buttonLabel="Share" :key="'dc-share-'.$challengeId" />
                            @endif
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{
                                $challenge['difficulty'] === 'easy' ? 'bg-emerald-100 text-emerald-700 dark:bg-green-500/20 dark:text-green-400' :
                                ($challenge['difficulty'] === 'medium' ? 'bg-amber-100 text-amber-700 dark:bg-yellow-500/20 dark:text-yellow-400' : 'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-400')
                            }}">
                                {{ $challenge['difficulty'] === 'easy' ? 'Easy' : ($challenge['difficulty'] === 'medium' ? 'Medium' : 'Hard') }}
                            </span>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="mb-1">
                        <div class="flex justify-between text-xs text-slate-600 dark:text-gray-400 mb-1">
                            <span>{{ $progress }}/{{ $targetValue }}</span>
                            <span class="text-amber-600 dark:text-yellow-400 font-semibold">+{{ $challenge['points_reward'] }} points</span>
                        </div>
                        <div class="w-full bg-slate-200 dark:bg-gray-700 rounded-full h-2">
                            <div
                                class="h-2 rounded-full transition-all duration-500 {{ $isCompleted ? 'bg-emerald-500' : 'bg-gradient-to-r from-blue-500 to-purple-500' }}"
                                style="width: {{ $percentage }}%"
                            ></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Bonus Section -->
        <div class="mt-4 pt-4 border-t border-slate-200 dark:border-gray-700">
            @if($todaysChallenges->isAllCompleted())
                @if($todaysChallenges->bonus_claimed)
                    <div class="flex items-center justify-center gap-2 text-emerald-600 dark:text-green-400 font-medium">
                        <span>🎉</span>
                        <span>3/3 Bonus claimed! (+{{ $bonusPoints }} points)</span>
                    </div>
                @else
                    <button
                        wire:click="claimBonus"
                        wire:loading.attr="disabled"
                        class="w-full py-3 bg-gradient-to-r from-yellow-400 to-orange-500 text-gray-900 font-bold rounded-lg hover:opacity-90 transition flex items-center justify-center gap-2 disabled:opacity-50"
                    >
                        <span class="animate-bounce">🎁</span>
                        3/3 Claim Bonus (+{{ $bonusPoints }} Points)
                    </button>
                @endif
            @else
                <div class="text-center text-slate-600 dark:text-gray-400 text-sm">
                    Complete all challenges and earn <span class="text-amber-600 dark:text-yellow-400 font-semibold">+{{ $bonusPoints }} bonus points</span>!
                </div>
            @endif
        </div>
    </div>
</div>
