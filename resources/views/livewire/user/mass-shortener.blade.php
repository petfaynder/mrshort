<div class="bg-white dark:bg-white/10 p-6 rounded-lg border border-gray-200 dark:border-gray-800">
    <h2 class="text-lg font-semibold text-heading-light dark:text-heading-dark mb-4">Bulk Link Shortener</h2>

    <form wire:submit.prevent="shortenUrls">
        <textarea wire:model="urls" rows="6" class="w-full bg-gray-50 dark:bg-[#313346] border border-gray-300 dark:border-gray-600 text-gray-900 dark:text-white rounded-md focus:ring-primary focus:border-primary placeholder-gray-400 font-mono text-sm p-3" placeholder="URL List (One URL per line, up to {{ $massLimit }} URLs per batch)"></textarea>
        @error('urls') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror

        <button type="submit" wire:loading.attr="disabled" class="mt-4 w-full bg-primary text-white font-semibold py-2.5 px-6 rounded-md hover:bg-blue-600 transition-colors duration-300 flex justify-center items-center gap-2 disabled:opacity-75">
            <span wire:loading.remove wire:target="shortenUrls">Shorten Links</span>
            <span wire:loading wire:target="shortenUrls" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
            <span wire:loading wire:target="shortenUrls">Shortening...</span>
        </button>
    </form>

    @if ($wasTruncated)
        <div class="mt-4 p-3 rounded-lg bg-amber-50 dark:bg-amber-900/25 border border-amber-300 dark:border-amber-700/60 text-amber-800 dark:text-amber-300 text-xs flex items-start gap-2">
            <span class="material-symbols-outlined text-base shrink-0">warning</span>
            <span>Batch limit reached: Only the first <strong>{{ $massLimit }}</strong> URLs were processed ({{ $truncatedCount }} extra URL{{ $truncatedCount === 1 ? '' : 's' }} skipped).</span>
        </div>
    @endif

    @if (!empty($shortenedLinks))
        @php
            $allSuccessfulUrls = collect($shortenedLinks)
                ->filter(fn ($item) => !empty($item['success']))
                ->pluck('shortened')
                ->implode("\n");
        @endphp
        <div class="mt-6 border-t border-gray-200 dark:border-gray-700 pt-4">
            <div class="flex items-center justify-between gap-2 mb-3">
                <h3 class="text-md font-semibold text-heading-light dark:text-heading-dark">Results ({{ count($shortenedLinks) }})</h3>
                @if ($allSuccessfulUrls !== '')
                    <button type="button"
                            x-data="{ copiedAll: false }"
                            @click="window.copyTextToClipboard(@js($allSuccessfulUrls), 'All shortened links copied to clipboard!'); copiedAll = true; setTimeout(() => copiedAll = false, 2000)"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-primary text-white text-xs font-semibold hover:bg-blue-600 transition-colors">
                        <span class="material-symbols-outlined text-sm" x-text="copiedAll ? 'check' : 'copy_all'">copy_all</span>
                        <span x-text="copiedAll ? 'Copied All!' : 'Copy All'">Copy All</span>
                    </button>
                @endif
            </div>
            <div class="bg-gray-100 dark:bg-[#313346] rounded-md overflow-hidden">
                <ul class="divide-y divide-gray-200 dark:divide-gray-600">
                    @foreach ($shortenedLinks as $link)
                        <li class="p-3 text-sm flex flex-col sm:flex-row sm:items-center justify-between gap-2" x-data="{ copied: false }">
                            <span class="text-text-light dark:text-slate-400 truncate max-w-xs" title="{{ $link['original'] }}">{{ \Illuminate\Support\Str::limit($link['original'], 40) }}</span>
                            @if(!empty($link['success']))
                                <div class="flex items-center gap-2">
                                    <a href="{{ $link['shortened'] }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 dark:text-blue-400 font-medium hover:underline">{{ $link['shortened'] }}</a>
                                    <button type="button"
                                            @click="window.copyTextToClipboard(@js($link['shortened']), 'Copied to clipboard!'); copied = true; setTimeout(() => copied = false, 2000)"
                                            class="inline-flex items-center gap-0.5 rounded px-1.5 py-0.5 text-xs font-medium transition-colors"
                                            :class="copied ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white'"
                                            title="Copy">
                                        <span class="material-symbols-outlined text-sm" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                                        <span x-show="copied" x-cloak class="text-[11px] font-semibold">Copied!</span>
                                    </button>
                                </div>
                            @else
                                <span class="text-xs font-medium text-red-500">{{ $link['shortened'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif
</div>
