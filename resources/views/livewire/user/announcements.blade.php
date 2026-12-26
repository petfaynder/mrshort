<div>
    @if ($announcements->count() > 0)
        <div class="bg-amber-50 dark:bg-amber-900/20 border-l-4 border-amber-500 text-amber-900 dark:text-amber-200 p-4 rounded-r-xl mb-6" role="alert">
            <h4 class="font-bold mb-2 flex items-center gap-1.5 text-sm uppercase tracking-wider">
                <span class="material-symbols-outlined text-base">campaign</span>
                <span>Announcements</span>
            </h4>
            @foreach ($announcements as $announcement)
                <div class="mb-3 last:mb-0">
                    <p class="font-semibold text-sm">{{ $announcement->title }}</p>
                    <p class="text-xs opacity-90 mt-0.5">{{ $announcement->content }}</p>
                </div>
            @endforeach
        </div>
    @endif
</div>
