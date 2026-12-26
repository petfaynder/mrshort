<div>
    @if ($announcements->count() > 0)
        <div x-data="{
                allIds: @js($announcements->pluck('id')->map(fn ($id) => (int) $id)->values()),
                dismissed: [],
                init() {
                    try {
                        const saved = JSON.parse(localStorage.getItem('mrshort_dismissed_announcements') || '[]');
                        this.dismissed = Array.isArray(saved) ? saved.map(Number) : [];
                    } catch (e) {
                        this.dismissed = [];
                    }
                },
                isDismissed(id) {
                    return this.dismissed.includes(Number(id));
                },
                dismiss(id) {
                    id = Number(id);
                    if (!this.dismissed.includes(id)) {
                        this.dismissed.push(id);
                        try {
                            localStorage.setItem('mrshort_dismissed_announcements', JSON.stringify(this.dismissed));
                        } catch (e) {}
                    }
                },
                get hasVisible() {
                    return this.allIds.some(id => !this.dismissed.includes(Number(id)));
                }
             }"
             x-cloak
             x-show="hasVisible"
             class="bg-amber-50 dark:bg-amber-900/20 border-l-4 border-amber-500 text-amber-900 dark:text-amber-200 p-4 rounded-r-xl mb-6"
             role="alert">
            <h4 class="font-bold mb-2 flex items-center gap-1.5 text-sm uppercase tracking-wider">
                <span class="material-symbols-outlined text-base">campaign</span>
                <span>Announcements</span>
            </h4>
            <div class="space-y-3">
                @foreach ($announcements as $announcement)
                    <div x-show="!isDismissed({{ (int) $announcement->id }})"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="font-semibold text-sm">{{ $announcement->title }}</p>
                            <p class="text-xs opacity-90 mt-0.5 leading-relaxed">{{ $announcement->content }}</p>
                        </div>
                        <button type="button"
                                @click="dismiss({{ (int) $announcement->id }})"
                                class="shrink-0 p-1 rounded-lg text-amber-700 dark:text-amber-300 hover:bg-amber-200/60 dark:hover:bg-amber-800/40 transition-colors leading-none text-lg font-bold"
                                title="Dismiss announcement"
                                aria-label="Dismiss announcement">
                            &times;
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
