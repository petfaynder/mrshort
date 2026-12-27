<div>
    <div class="mx-auto w-full px-4 py-6 sm:px-6 md:px-8">
        <div class="flex flex-col gap-6">
            <div class="flex flex-col flex-wrap justify-between gap-3 sm:flex-row sm:items-center">
                <div class="flex flex-col gap-1">
                    <h1 class="text-2xl sm:text-3xl font-black leading-tight tracking-[-0.033em] text-gray-900 dark:text-white">Hidden Links</h1>
                    <p class="text-sm sm:text-base font-normal leading-normal text-gray-500 dark:text-gray-400">Manage, inspect analytics, restore, or permanently delete links hidden from your main list.</p>
                </div>
            </div>

            <div class="flex flex-col gap-4">
                {{-- Filters --}}
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative flex-1">
                        <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">search</span>
                        <input wire:model.live.debounce.300ms="search" class="form-input w-full rounded-lg border border-gray-300 bg-white py-2.5 pl-10 pr-4 text-sm text-gray-900 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-background-dark dark:text-white" placeholder="Search hidden links..." type="text"/>
                    </div>
                    <select wire:model.live="sortStr" class="form-select w-full sm:w-auto rounded-lg border border-gray-300 bg-white py-2.5 pl-3 pr-9 text-sm text-gray-900 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-background-dark dark:text-white">
                        <option value="newest">Sort by: Newest</option>
                        <option value="oldest">Sort by: Oldest</option>
                    </select>
                </div>

                @if(count($selectedLinks) > 0)
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 dark:border-gray-800 dark:bg-gray-900">
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ count($selectedLinks) }} link(s) selected</span>
                    <div class="flex items-center gap-2">
                        <button
                            wire:click="unhideSelected"
                            wire:loading.attr="disabled"
                            class="flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold text-primary hover:bg-primary/10 disabled:opacity-75"
                        >
                            <span wire:loading.remove wire:target="unhideSelected" class="material-symbols-outlined text-sm">visibility</span>
                            <span wire:loading wire:target="unhideSelected" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                            Make Visible
                        </button>
                        <button
                            x-data
                            @click="$dispatch('open-confirm-modal', {
                                id: 'delete-selected-hidden-links',
                                onConfirm: () => $wire.deleteSelected()
                            })"
                            wire:loading.attr="disabled"
                            class="flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 dark:text-red-500 dark:hover:bg-red-500/10 disabled:opacity-75"
                        >
                            <span wire:loading.remove wire:target="deleteSelected" class="material-symbols-outlined text-sm">delete</span>
                            <span wire:loading wire:target="deleteSelected" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                            Delete Selected
                        </button>
                        <x-confirm-modal
                            id="delete-selected-hidden-links"
                            title="Delete Selected Hidden Links"
                            message="Are you sure you want to permanently delete the selected hidden links?"
                            confirmText="Delete All"
                            cancelText="Cancel"
                            confirmColor="red"
                            icon="delete"
                        />
                    </div>
                </div>
                @endif

                <div class="w-full rounded-xl border border-gray-200 dark:border-gray-800 overflow-hidden">
                    {{-- Desktop Table --}}
                    <div class="hidden md:block overflow-x-auto">
                        <table class="w-full min-w-[700px] text-left text-sm">
                            <thead class="bg-gray-50 text-xs uppercase text-gray-700 dark:bg-gray-900 dark:text-gray-400">
                                <tr>
                                    <th class="p-4" scope="col">
                                        <input wire:model.live="selectAll" class="form-checkbox h-4 w-4 rounded border-gray-300 bg-gray-100 text-primary dark:border-gray-600 dark:bg-gray-700" id="checkbox-all" type="checkbox"/>
                                    </th>
                                    <th class="px-4 py-3 font-medium" scope="col">Short Link</th>
                                    <th class="px-4 py-3 font-medium" scope="col">Original URL</th>
                                    <th class="px-4 py-3 font-medium text-center" scope="col">Clicks</th>
                                    <th class="px-4 py-3 font-medium" scope="col">Hidden Date</th>
                                    <th class="px-4 py-3 font-medium text-right" scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-800 dark:bg-gray-900/50">
                                @forelse ($hiddenLinks as $link)
                                    @php
                                        $shortUrl = $link->shortLink();
                                        $statsUrl = \Illuminate\Support\Facades\Route::has('links.stats')
                                            ? route('links.stats', $link->code)
                                            : url('/stats/' . $link->code);
                                    @endphp
                                    <tr wire:key="hidden-desktop-{{ $link->id }}" class="hover:bg-gray-50/50 dark:hover:bg-gray-900" x-data="{ copied: false }">
                                        <td class="w-4 p-4">
                                            <input wire:model.live="selectedLinks" value="{{ $link->id }}" class="form-checkbox h-4 w-4 rounded border-gray-300 bg-gray-100 text-primary dark:border-gray-600 dark:bg-gray-700" id="checkbox-{{ $link->id }}" type="checkbox"/>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4">
                                            <div class="flex items-center gap-1.5">
                                                <a class="text-primary font-semibold hover:underline" href="{{ $shortUrl }}" target="_blank" rel="noopener noreferrer">{{ $shortUrl }}</a>
                                                <button type="button"
                                                        @click="window.copyTextToClipboard(@js($shortUrl), 'Copied to clipboard!'); copied = true; setTimeout(() => copied = false, 2000)"
                                                        class="inline-flex items-center gap-0.5 rounded px-1.5 py-0.5 text-xs font-medium transition-colors"
                                                        :class="copied ? 'text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50' : 'text-gray-400 hover:text-primary'"
                                                        title="Copy short link">
                                                    <span class="material-symbols-outlined text-base" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                                                    <span x-show="copied" x-cloak class="text-[11px] font-semibold">Copied!</span>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="max-w-xs truncate px-4 py-4 font-medium text-gray-900 dark:text-white" title="{{ $link->original_url }}">
                                            <a class="hover:underline" href="{{ $link->original_url }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit($link->original_url, 45) }}</a>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-center text-gray-700 dark:text-gray-300 font-semibold">
                                            {{ number_format($link->clicks) }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-gray-500 dark:text-gray-400">
                                            {{ $link->updated_at->format('M d, Y') }}
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-right">
                                            <div class="inline-flex items-center justify-end gap-1">
                                                <a href="{{ $statsUrl }}" class="inline-flex items-center gap-1 rounded-md px-2.5 py-1.5 text-xs font-semibold text-primary hover:bg-blue-50 dark:hover:bg-blue-950/40" title="Analytics">
                                                    <span class="material-symbols-outlined text-sm">bar_chart</span>
                                                    Stats
                                                </a>
                                                <button wire:click="unhideLink({{ $link->id }})" wire:loading.attr="disabled" class="inline-flex items-center gap-1 rounded-md px-2.5 py-1.5 text-xs font-semibold text-green-600 hover:bg-green-50 dark:text-green-500 dark:hover:bg-green-500/10 disabled:opacity-50">
                                                    <span wire:loading.remove wire:target="unhideLink({{ $link->id }})" class="material-symbols-outlined text-sm">visibility</span>
                                                    <span wire:loading wire:target="unhideLink({{ $link->id }})" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                                                    Make Visible
                                                </button>
                                                <button
                                                    x-data
                                                    @click="$dispatch('open-confirm-modal', {
                                                        id: 'delete-hidden-link-{{ $link->id }}',
                                                        onConfirm: () => $wire.deleteLink({{ $link->id }})
                                                    })"
                                                    wire:loading.attr="disabled"
                                                    class="inline-flex items-center gap-1 rounded-md px-2.5 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 dark:text-red-500 dark:hover:bg-red-500/10 disabled:opacity-50"
                                                >
                                                    <span wire:loading.remove wire:target="deleteLink({{ $link->id }})" class="material-symbols-outlined text-sm">delete</span>
                                                    <span wire:loading wire:target="deleteLink({{ $link->id }})" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                                                    Delete
                                                </button>
                                                <x-confirm-modal
                                                    id="delete-hidden-link-{{ $link->id }}"
                                                    title="Delete Hidden Link"
                                                    message="Are you sure you want to permanently delete this hidden link?"
                                                    confirmText="Delete"
                                                    cancelText="Cancel"
                                                    confirmColor="red"
                                                    icon="delete"
                                                />
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-12 text-center">
                                            <div class="flex flex-col items-center justify-center gap-2">
                                                <span class="material-symbols-outlined text-4xl text-gray-400">visibility_off</span>
                                                <p class="text-base font-medium text-gray-900 dark:text-white">No hidden links found</p>
                                                <p class="text-sm text-gray-500 dark:text-gray-400">You don't have any hidden links at the moment.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Card Layout --}}
                    <div class="md:hidden divide-y divide-gray-200 dark:divide-gray-800 bg-white dark:bg-gray-900/50">
                        @forelse ($hiddenLinks as $link)
                            @php
                                $shortUrl = $link->shortLink();
                                $statsUrl = \Illuminate\Support\Facades\Route::has('links.stats')
                                    ? route('links.stats', $link->code)
                                    : url('/stats/' . $link->code);
                            @endphp
                            <div wire:key="hidden-mobile-{{ $link->id }}" class="p-4" x-data="{ copied: false }">
                                <div class="flex items-start gap-3">
                                    <input wire:model.live="selectedLinks" value="{{ $link->id }}" class="form-checkbox mt-1 h-4 w-4 flex-shrink-0 rounded border-gray-300" type="checkbox"/>
                                    <div class="min-w-0 flex-1">
                                        <a class="text-sm font-semibold text-primary hover:underline truncate block" href="{{ $shortUrl }}" target="_blank" rel="noopener noreferrer">{{ $shortUrl }}</a>
                                        <p class="text-xs text-gray-600 dark:text-gray-300 truncate" title="{{ $link->original_url }}">{{ \Illuminate\Support\Str::limit($link->original_url, 42) }}</p>
                                        <p class="text-xs text-gray-400 mt-1">{{ number_format($link->clicks) }} clicks • Hidden {{ $link->updated_at->format('M d, Y') }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center justify-end gap-1 mt-3 pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <button type="button"
                                            @click="window.copyTextToClipboard(@js($shortUrl), 'Copied to clipboard!'); copied = true; setTimeout(() => copied = false, 2000)"
                                            class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800"
                                            :class="copied ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500'"
                                            title="Copy">
                                        <span class="material-symbols-outlined text-sm" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                                    </button>
                                    <a href="{{ $statsUrl }}" class="p-1.5 rounded-lg hover:bg-blue-50 dark:hover:bg-blue-950/30 text-primary" title="Stats">
                                        <span class="material-symbols-outlined text-sm">bar_chart</span>
                                    </a>
                                    <button wire:click="unhideLink({{ $link->id }})" class="flex items-center gap-1 rounded-md px-2.5 py-1 text-xs font-semibold text-green-600 hover:bg-green-50 dark:text-green-500 dark:hover:bg-green-900/30">
                                        <span class="material-symbols-outlined text-sm">visibility</span>
                                        Restore
                                    </button>
                                    <button
                                        x-data
                                        @click="$dispatch('open-confirm-modal', {
                                            id: 'delete-hidden-mob-{{ $link->id }}',
                                            onConfirm: () => $wire.deleteLink({{ $link->id }})
                                        })"
                                        class="p-1.5 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/30 text-red-500"
                                        title="Delete"
                                    >
                                        <span class="material-symbols-outlined text-sm">delete</span>
                                    </button>
                                    <x-confirm-modal
                                        id="delete-hidden-mob-{{ $link->id }}"
                                        title="Delete Hidden Link"
                                        message="Are you sure you want to permanently delete this hidden link?"
                                        confirmText="Delete"
                                        cancelText="Cancel"
                                        confirmColor="red"
                                        icon="delete"
                                    />
                                </div>
                            </div>
                        @empty
                            <div class="p-8 text-center">
                                <span class="material-symbols-outlined text-4xl text-gray-400">visibility_off</span>
                                <p class="text-sm font-medium text-gray-900 dark:text-white mt-2">No hidden links found</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="mt-4">
                    {{ $hiddenLinks->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
