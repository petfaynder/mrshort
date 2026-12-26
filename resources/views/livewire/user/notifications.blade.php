<div class="relative" x-data="{ open: false }" @click.away="open = false" @keydown.escape.window="open = false">
    {{-- Notification Bell Button --}}
    <button type="button"
            @click="open = !open"
            class="relative p-2 rounded-lg text-gray-500 hover:text-gray-900 hover:bg-gray-100 dark:text-gray-400 dark:hover:text-white dark:hover:bg-gray-800 transition-colors"
            aria-label="Notifications">
        <span class="material-symbols-outlined text-xl block">notifications</span>
        @if ($notificationCount > 0)
            <span class="absolute top-1 right-1 inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 text-[10px] font-bold leading-none text-white bg-red-600 rounded-full ring-2 ring-white dark:ring-gray-900">
                {{ $notificationCount > 99 ? '99+' : $notificationCount }}
            </span>
        @endif
    </button>

    {{-- Notification Dropdown --}}
    <div x-cloak
         x-show="open"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95 translate-y-1"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="absolute right-0 mt-2 w-80 sm:w-96 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl shadow-2xl z-50 overflow-hidden">

        {{-- Header --}}
        <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2 bg-gray-50/70 dark:bg-gray-800/50">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Notifications</h3>
                @if ($notificationCount > 0)
                    <span class="px-2 py-0.5 text-[11px] font-semibold rounded-full bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300">
                        {{ $notificationCount }} unread
                    </span>
                @endif
            </div>
            @if ($notificationCount > 0)
                <button type="button"
                        wire:click="markAllAsRead"
                        wire:loading.attr="disabled"
                        class="text-xs font-semibold text-primary hover:underline disabled:opacity-50">
                    Mark all as read
                </button>
            @endif
        </div>

        {{-- Scrollable Notification List --}}
        <div class="max-h-96 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-800">
            @forelse ($notifications as $notification)
                <div class="px-4 py-3 transition-colors {{ $notification['is_unread'] ? 'bg-blue-50/60 dark:bg-blue-950/25' : 'hover:bg-gray-50 dark:hover:bg-gray-800/60' }}">
                    <div class="flex items-start gap-3">
                        <div class="mt-0.5 w-8 h-8 rounded-lg flex items-center justify-center shrink-0 {{ $notification['is_unread'] ? 'bg-primary/15 text-primary' : 'bg-gray-100 dark:bg-gray-800 text-gray-500 dark:text-gray-400' }}">
                            <span class="material-symbols-outlined text-base">{{ $notification['icon'] ?? 'notifications' }}</span>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-sm font-semibold text-gray-900 dark:text-white leading-snug">
                                    {{ $notification['title'] }}
                                </p>
                                @if ($notification['is_unread'])
                                    <span class="mt-1.5 w-2 h-2 rounded-full bg-primary shrink-0" title="Unread"></span>
                                @endif
                            </div>
                            @if (!empty($notification['content']))
                                <p class="text-xs text-gray-600 dark:text-gray-300 mt-0.5 leading-relaxed break-words">
                                    {{ $notification['content'] }}
                                </p>
                            @endif
                            <div class="flex items-center justify-between gap-2 mt-1.5">
                                <span class="text-[11px] text-gray-400 dark:text-gray-500">{{ $notification['time'] }}</span>
                                @if (!empty($notification['url']))
                                    <a href="{{ $notification['url'] }}" class="text-xs font-semibold text-primary hover:underline">View →</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="px-4 py-8 text-center">
                    <span class="material-symbols-outlined text-3xl text-gray-300 dark:text-gray-600 mb-1 block">notifications_off</span>
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400">No notifications yet</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">We'll notify you when there's an update.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
