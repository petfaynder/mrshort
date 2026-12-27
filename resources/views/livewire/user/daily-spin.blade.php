<div class="daily-spin-container space-y-4">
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

    @if(!$spinEnabled)
        <div class="bg-yellow-500/10 border border-yellow-500/30 rounded-xl p-6 text-center">
            <svg class="w-12 h-12 text-yellow-500 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <p class="text-yellow-600 dark:text-yellow-500">Daily Spin Wheel is currently disabled.</p>
        </div>
    @else
        <!-- Spin Wheel Card -->
        <div class="bg-gradient-to-br from-purple-900 via-indigo-900 to-blue-900 rounded-2xl p-6 border border-purple-500/30 shadow-2xl">
            <div class="text-center mb-6">
                <h2 class="text-2xl font-bold text-white mb-2 flex items-center justify-center gap-2">
                    <span class="text-3xl">🎰</span> Daily Spin Wheel
                </h2>
                <p class="text-gray-300">Spin the wheel daily and win instant rewards!</p>
                @if($allowedSpins > 1)
                    <div class="mt-2 inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-500/20 border border-amber-400/30 text-amber-300 text-xs font-semibold">
                        <span>👑 VIP Perk:</span>
                        <span>{{ $remainingSpins }} / {{ $allowedSpins }} Spins Available</span>
                    </div>
                @endif
            </div>

            @php
                $prizeCount = count($prizes);
                $segmentAngle = $prizeCount > 0 ? (360 / $prizeCount) : 360;
            @endphp

            @if($prizeCount === 0)
                <div class="text-center py-8 text-gray-300">
                    No active prizes configured on the wheel yet.
                </div>
            @else
                <!-- Wheel Container -->
                <div class="relative flex justify-center items-center mb-6">
                    <!-- Pointer -->
                    <div class="absolute -top-2 z-20">
                        <div class="w-0 h-0 border-l-[20px] border-r-[20px] border-t-[35px] border-l-transparent border-r-transparent border-t-yellow-400 drop-shadow-lg filter drop-shadow-[0_0_10px_rgba(250,204,21,0.5)]"></div>
                    </div>

                    <!-- Wheel -->
                    <div class="relative" wire:ignore>
                        <svg
                            id="spin-wheel"
                            viewBox="0 0 300 300"
                            class="w-72 h-72 transition-transform duration-[5000ms] ease-out filter drop-shadow-2xl"
                            style="transform: rotate(0deg);"
                        >
                            <!-- Outer Ring -->
                            <circle cx="150" cy="150" r="148" fill="none" stroke="#fbbf24" stroke-width="4"/>

                            @foreach($prizes as $index => $prize)
                                @php
                                    $startAngle = $index * $segmentAngle - 90;
                                    $endAngle = ($index + 1) * $segmentAngle - 90;
                                    $startRad = deg2rad($startAngle);
                                    $endRad = deg2rad($endAngle);

                                    $x1 = 150 + 140 * cos($startRad);
                                    $y1 = 150 + 140 * sin($startRad);
                                    $x2 = 150 + 140 * cos($endRad);
                                    $y2 = 150 + 140 * sin($endRad);

                                    $largeArc = $segmentAngle > 180 ? 1 : 0;

                                    $textAngle = $startAngle + $segmentAngle / 2;
                                    $textRad = deg2rad($textAngle);
                                    $textX = 150 + 85 * cos($textRad);
                                    $textY = 150 + 85 * sin($textRad);
                                @endphp

                                @if($prizeCount === 1)
                                    <circle cx="150" cy="150" r="140" fill="{{ $prize['color'] }}" stroke="#1f2937" stroke-width="1"/>
                                @else
                                    <path
                                        d="M 150 150 L {{ $x1 }} {{ $y1 }} A 140 140 0 {{ $largeArc }} 1 {{ $x2 }} {{ $y2 }} Z"
                                        fill="{{ $prize['color'] }}"
                                        stroke="#1f2937"
                                        stroke-width="1"
                                    />
                                @endif

                                <text
                                    x="{{ $textX }}"
                                    y="{{ $textY }}"
                                    fill="white"
                                    font-size="11"
                                    font-weight="bold"
                                    text-anchor="middle"
                                    dominant-baseline="middle"
                                    transform="rotate({{ $textAngle + 90 }}, {{ $textX }}, {{ $textY }})"
                                >
                                    {{ $prize['is_jackpot'] ? '🎉 ' : '' }}{{ Str::limit($prize['name'], 12) }}
                                </text>
                            @endforeach

                            <!-- Center Circle -->
                            <circle cx="150" cy="150" r="30" fill="url(#centerGradient)" stroke="white" stroke-width="3"/>
                            <text x="150" y="155" fill="#1f2937" font-size="24" text-anchor="middle">🎯</text>

                            <defs>
                                <linearGradient id="centerGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color:#fcd34d;stop-opacity:1" />
                                    <stop offset="100%" style="stop-color:#f59e0b;stop-opacity:1" />
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>
                </div>

                <!-- Spin Button -->
                <div class="text-center">
                    @if($canSpin)
                        <button
                            wire:click="spin"
                            wire:loading.attr="disabled"
                            wire:loading.class="opacity-50 cursor-not-allowed"
                            class="px-8 py-4 bg-gradient-to-r from-yellow-400 to-orange-500 text-gray-900 font-bold text-lg rounded-full shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed"
                            {{ $isSpinning ? 'disabled' : '' }}
                        >
                            <span wire:loading.remove wire:target="spin">
                                🎰 Spin the Wheel! @if($remainingSpins > 1) ({{ $remainingSpins }} left) @endif
                            </span>
                            <span wire:loading wire:target="spin" class="flex items-center gap-2">
                                <svg class="animate-spin h-5 w-5" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"/>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
                                </svg>
                                Spinning...
                            </span>
                        </button>
                    @else
                        <div class="bg-gray-800/70 rounded-xl p-4 inline-block">
                            <p class="text-gray-300 mb-2">Next spin available in:</p>
                            <div
                                class="text-2xl font-bold text-yellow-400"
                                x-data="{ seconds: {{ max(0, (int) $timeUntilNextSpin) }}, timer: null }"
                                x-init="
                                    if (this.seconds > 0) {
                                        this.timer = setInterval(() => {
                                            this.seconds--;
                                            if (this.seconds <= 0) {
                                                this.seconds = 0;
                                                clearInterval(this.timer);
                                                this.timer = null;
                                                $wire.$refresh();
                                            }
                                        }, 1000);
                                    }
                                "
                            >
                                <span x-text="Math.floor(seconds / 3600).toString().padStart(2, '0')"></span>:
                                <span x-text="Math.floor((seconds % 3600) / 60).toString().padStart(2, '0')"></span>:
                                <span x-text="(seconds % 60).toString().padStart(2, '0')"></span>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <!-- Quick Share & Earn Card -->
        <div class="bg-white dark:bg-slate-800 rounded-xl p-4 border border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-900 dark:text-white">Want more bonus points today?</h3>
                <p class="text-xs text-slate-500 dark:text-gray-400">Share a link on social media to earn extra points & complete daily share challenges.</p>
            </div>
            <livewire:user.share-link buttonLabel="Quick Share & Earn" />
        </div>

        <!-- Prize Legend -->
        @if($prizeCount > 0)
            <div class="bg-white dark:bg-slate-800/60 rounded-xl p-4 border border-slate-200 dark:border-slate-700/60">
                <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-3">Prizes</h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                    @foreach($prizes as $prize)
                        <div class="flex items-center gap-2 bg-slate-50 dark:bg-gray-800/60 rounded-lg p-2 border border-slate-200/70 dark:border-transparent">
                            <div class="w-4 h-4 rounded-full flex-shrink-0" style="background: {{ $prize['color'] }}"></div>
                            <span class="text-sm text-slate-700 dark:text-gray-300">
                                {{ $prize['is_jackpot'] ? '🎉 ' : '' }}{{ $prize['name'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Spin History -->
        @if(count($spinHistory) > 0)
            <div class="bg-white dark:bg-slate-800/60 rounded-xl p-4 border border-slate-200 dark:border-slate-700/60">
                <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-3">📜 Spin History</h3>
                <div class="space-y-2 max-h-48 overflow-y-auto">
                    @foreach($spinHistory as $spin)
                        <div class="flex items-center justify-between bg-slate-50 dark:bg-gray-800/60 rounded-lg p-3 border border-slate-200/70 dark:border-transparent">
                            <div class="flex items-center gap-3">
                                <div class="w-3 h-3 rounded-full" style="background: {{ $spin->prize?->color ?? '#6b7280' }}"></div>
                                <span class="text-slate-900 dark:text-white font-medium">{{ $spin->prize?->name ?? 'Reward' }}</span>
                            </div>
                            <div class="text-right">
                                <div class="text-amber-600 dark:text-yellow-400 font-semibold">
                                    @if(($spin->prize?->type ?? 'points') === 'points')
                                        +{{ $spin->prize_value }} Points
                                    @else
                                        {{ $spin->prize?->name ?? 'Special Reward' }}
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 dark:text-gray-500">{{ $spin->created_at?->format('d.m.Y H:i') }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

    <!-- Result Modal -->
    @if($showResultModal && $wonPrize)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm"
            x-data
            x-init="
                if (typeof confetti !== 'undefined') {
                    confetti({
                        particleCount: {{ !empty($wonPrize['is_jackpot']) ? 200 : 100 }},
                        spread: 70,
                        origin: { y: 0.6 }
                    });
                }
            "
        >
            <div class="bg-gradient-to-br from-gray-900 to-gray-800 rounded-2xl p-8 max-w-md w-full mx-4 border border-purple-500/30 shadow-2xl animate-bounce-in">
                <div class="text-center">
                    <div class="text-6xl mb-4 animate-pulse">
                        {{ !empty($wonPrize['is_jackpot']) ? '🎉' : '🎊' }}
                    </div>
                    <h2 class="text-2xl font-bold text-white mb-2">
                        {{ !empty($wonPrize['is_jackpot']) ? 'JACKPOT!' : 'Congratulations!' }}
                    </h2>
                    <div class="bg-gradient-to-r from-yellow-400/20 to-orange-500/20 rounded-xl p-6 mb-6 border border-yellow-500/30">
                        <div class="text-4xl font-bold text-yellow-400 mb-2">
                            @if(($wonPrize['type'] ?? '') === 'points')
                                +{{ $wonPrize['value'] }} Points
                            @elseif(($wonPrize['type'] ?? '') === 'streak_freeze')
                                🛡️ Streak Freeze
                            @elseif(($wonPrize['type'] ?? '') === 'xp_multiplier')
                                ⚡ {{ $wonPrize['name'] }}
                            @else
                                {{ $wonPrize['name'] }}
                            @endif
                        </div>
                        <p class="text-gray-400">You Won!</p>
                    </div>
                    <button
                        wire:click="closeResultModal"
                        class="px-6 py-3 bg-gradient-to-r from-purple-500 to-indigo-500 text-white font-semibold rounded-full hover:opacity-90 transition-opacity"
                    >
                        Awesome! 🎉
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- Scripts and Styles -->
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    <script>
        document.addEventListener('livewire:initialized', () => {
            let currentRotation = 0;

            Livewire.on('spin-wheel', (event) => {
                const wheel = document.getElementById('spin-wheel');
                const prizes = @json($prizes);

                if (!wheel || !Array.isArray(prizes) || prizes.length === 0) {
                    @this.finishSpin();
                    return;
                }

                const rawIndex = typeof event?.prizeIndex === 'number'
                    ? event.prizeIndex
                    : (Array.isArray(event) && typeof event[0]?.prizeIndex === 'number' ? event[0].prizeIndex : 0);
                const prizeIndex = Math.max(0, Math.min(prizes.length - 1, rawIndex));

                const segmentAngle = 360 / prizes.length;
                const prizeAngle = prizeIndex * segmentAngle + (segmentAngle / 2);
                const targetMod = (360 - prizeAngle) % 360;
                const currentMod = ((currentRotation % 360) + 360) % 360;
                const deltaToTarget = (targetMod - currentMod + 360) % 360;

                currentRotation += (5 * 360) + deltaToTarget;
                wheel.style.transform = `rotate(${currentRotation}deg)`;

                setTimeout(() => {
                    @this.finishSpin();
                }, 5000);
            });
        });
    </script>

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
