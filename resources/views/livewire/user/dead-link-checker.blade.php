<div class="bg-white dark:bg-white/10 p-6 rounded-lg border border-gray-200 dark:border-gray-800"
     @if($isScanning) wire:poll.2500ms="pollJobResult" @endif>
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-4 gap-4">
        <h2 class="text-lg font-semibold text-heading-light dark:text-heading-dark">Dead Link Checker</h2>
        <div class="flex items-center gap-3 flex-shrink-0">
            <button wire:click="scanAllLinks" wire:loading.attr="disabled" :disabled="@js($isScanning)" class="bg-blue-100 dark:bg-blue-600/20 text-blue-600 dark:text-blue-400 font-semibold py-2 px-4 text-sm rounded-md hover:bg-blue-200 dark:hover:bg-blue-600/30 transition-colors duration-300 disabled:opacity-50 flex items-center gap-2">
                <span wire:loading.remove wire:target="scanAllLinks">Scan All Links</span>
                <span wire:loading wire:target="scanAllLinks" class="material-symbols-outlined text-sm animate-spin">refresh</span>
                <span wire:loading wire:target="scanAllLinks">Scanning...</span>
            </button>

            <button wire:click="startScan" wire:loading.attr="disabled" :disabled="@js($isScanning)" class="bg-primary text-white font-semibold py-2 px-4 text-sm rounded-md hover:bg-blue-600 transition-colors duration-300 flex items-center gap-2 disabled:opacity-50">
                <span wire:loading.remove wire:target="startScan">Start Scan</span>
                <span wire:loading wire:target="startScan" class="material-symbols-outlined text-sm animate-spin">refresh</span>
                <span wire:loading wire:target="startScan">Scanning...</span>
            </button>
        </div>
    </div>
    <p class="text-sm text-text-light dark:text-slate-400 mb-4">We check your latest 20 links initially. Click "Start Scan" to re-check them, or use "Scan All Links" to check up to 100 recent links. Scanning runs in the background and updates automatically when complete.</p>

    @if(session('error'))
        <div class="mb-4 p-3 text-sm text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 rounded-md">
            {{ session('error') }}
        </div>
    @endif

    @if($isScanning)
        <div class="mb-4">
            <div class="flex justify-between text-xs text-text-light dark:text-slate-400 mb-1">
                <span class="flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm animate-spin text-primary">progress_activity</span>
                    Scanning destination URLs in background...
                </span>
                <span>{{ $progress }}%</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700 overflow-hidden">
                @if($progress > 0)
                    <div class="bg-primary h-2.5 rounded-full transition-all duration-500" style="width: {{ $progress }}%"></div>
                @else
                    <div class="bg-primary h-2.5 rounded-full w-1/3 animate-pulse"></div>
                @endif
            </div>
        </div>
    @endif

    <div class="mt-6 border-t border-gray-200 dark:border-gray-700 pt-4">
        <h3 class="text-md font-semibold text-heading-light dark:text-heading-dark mb-3">Reporting</h3>
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 p-4 rounded-md bg-gray-100 dark:bg-[#313346]">
            <div class="flex items-center gap-3">
                <p class="text-sm text-text-light dark:text-slate-300">Download a CSV report of your scanned links and HTTP status codes.</p>
            </div>
            <div class="flex items-center gap-4">
                <button wire:click="exportCsv" wire:loading.attr="disabled" class="text-sm flex items-center gap-2 bg-gray-200 dark:bg-gray-600/50 hover:bg-gray-300 dark:hover:bg-gray-600/80 text-heading-light dark:text-white font-semibold py-2 px-3 rounded-md transition-colors duration-300 disabled:opacity-50">
                    <span wire:loading.remove wire:target="exportCsv" class="material-symbols-outlined text-base">download</span>
                    <span wire:loading wire:target="exportCsv" class="material-symbols-outlined text-base animate-spin">progress_activity</span>
                    Export CSV
                </button>
            </div>
        </div>
    </div>

    <div class="overflow-x-auto mt-6">
        <table class="w-full text-sm text-left">
            <thead class="text-xs text-text-light dark:text-slate-400 uppercase bg-gray-50 dark:bg-transparent">
                <tr>
                    <th class="py-3 pr-4" scope="col">Short Link</th>
                    <th class="py-3 px-4" scope="col">Original URL</th>
                    <th class="py-3 px-4" scope="col">Status</th>
                    <th class="py-3 pl-4 text-right" scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($links as $link)
                    @php
                        $rowResult = $results[$link->id] ?? null;
                        $isDead = $rowResult && ($rowResult['status'] ?? '') === 'dead';
                    @endphp
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <td class="py-3 pr-4 font-medium text-blue-600 dark:text-blue-400 whitespace-nowrap">
                            <a href="{{ $link->shortLink() }}" target="_blank" rel="noopener noreferrer" class="hover:underline">
                                {{ $link->shortLink() }}
                            </a>
                        </td>
                        <td class="py-3 px-4 text-gray-700 dark:text-slate-300 truncate max-w-xs" title="{{ $link->original_url }}">
                            {{ \Illuminate\Support\Str::limit($link->original_url, 48) }}
                        </td>
                        <td class="py-3 px-4 whitespace-nowrap">
                            @if($rowResult)
                                @if($rowResult['status'] === 'alive')
                                    <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-medium">
                                        <span class="material-symbols-outlined !text-sm">check_circle</span>
                                        Alive ({{ $rowResult['code'] }})
                                    </span>
                                @elseif($rowResult['status'] === 'dead')
                                    <span class="inline-flex items-center gap-1 text-red-600 dark:text-red-400 font-semibold">
                                        <span class="material-symbols-outlined !text-sm">cancel</span>
                                        Dead ({{ $rowResult['code'] }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 text-amber-600 dark:text-amber-400 font-medium">
                                        <span class="material-symbols-outlined !text-sm">warning</span>
                                        Warning ({{ $rowResult['code'] }})
                                    </span>
                                @endif
                            @else
                                <span class="text-text-light dark:text-slate-400">
                                    @if($isScanning)
                                        <span class="inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs animate-spin">progress_activity</span> Queued...</span>
                                    @else
                                        —
                                    @endif
                                </span>
                            @endif
                        </td>
                        <td class="py-3 pl-4 text-right whitespace-nowrap">
                            @if($isDead)
                                <button type="button"
                                        wire:click="deleteLink({{ $link->id }})"
                                        wire:confirm="Delete this dead link permanently?"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/50 text-xs font-semibold transition-colors">
                                    <span class="material-symbols-outlined !text-sm">delete</span>
                                    <span>Delete</span>
                                </button>
                            @else
                                <button type="button"
                                        wire:click="deleteLink({{ $link->id }})"
                                        wire:confirm="Delete this link permanently?"
                                        class="text-gray-400 hover:text-red-500 p-1 rounded transition-colors"
                                        title="Delete Link">
                                    <span class="material-symbols-outlined !text-base">delete</span>
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <td colspan="4" class="py-6 text-center text-text-light dark:text-slate-400">No links found yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
