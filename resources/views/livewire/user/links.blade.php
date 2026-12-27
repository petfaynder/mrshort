<div x-data="{
        qrModalOpen: false,
        qrLinkUrl: '',
        qrLinkCode: '',
        qrCopied: false,
        downloadingQr: false,
        openQr(url, code) {
            this.qrLinkUrl = url;
            this.qrLinkCode = code || 'link';
            this.qrCopied = false;
            this.qrModalOpen = true;
        },
        get qrImgSrc() {
            return this.qrLinkUrl
                ? 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=10&data=' + encodeURIComponent(this.qrLinkUrl)
                : '';
        },
        async downloadQr() {
            if (!this.qrImgSrc) return;
            this.downloadingQr = true;
            try {
                const res = await fetch(this.qrImgSrc);
                const blob = await res.blob();
                const blobUrl = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = blobUrl;
                a.download = 'qr-' + this.qrLinkCode + '.png';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(blobUrl);
                window.showToast('QR code downloaded!', 'success');
            } catch (e) {
                window.open(this.qrImgSrc, '_blank');
            } finally {
                this.downloadingQr = false;
            }
        }
     }"
     @keydown.escape.window="qrModalOpen = false">
    <div class="mx-auto w-full px-4 py-6 sm:px-6 md:px-8">
        <div class="flex flex-col gap-8">
            <div class="flex flex-col flex-wrap justify-between gap-4 sm:flex-row sm:items-center">
                <div class="flex flex-col gap-1">
                    <p class="text-2xl sm:text-3xl font-black leading-tight tracking-[-0.033em] text-gray-900 dark:text-white">Welcome back, {{ Auth::user()->name }}</p>
                    <p class="text-sm sm:text-base font-normal leading-normal text-gray-500 dark:text-gray-400">Create, protect, analyze, and organize all your monetized short links.</p>
                </div>
                <div class="flex flex-wrap gap-4">
                    <div class="flex min-w-[158px] flex-1 flex-col gap-1 rounded-xl border border-gray-200 bg-white px-5 py-4 dark:border-gray-800 dark:bg-gray-900/50">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Current Balance</p>
                        <p class="tracking-light text-2xl font-bold leading-tight text-emerald-600 dark:text-emerald-400">${{ number_format(Auth::user()->earnings, 4) }}</p>
                    </div>
                </div>
            </div>

            {{-- Shorten a New Link Card --}}
            <div x-data="{ showCreateOptions: false }" class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900/50 sm:p-6">
                <div class="flex items-center justify-between pb-3">
                    <h2 class="text-lg font-bold leading-tight tracking-[-0.015em] text-gray-900 dark:text-white">Shorten a New Link</h2>
                    <button type="button"
                            @click="showCreateOptions = !showCreateOptions"
                            class="text-xs font-semibold text-primary hover:underline flex items-center gap-1">
                        <span class="material-symbols-outlined text-base">tune</span>
                        <span x-text="showCreateOptions ? 'Hide Advanced Options' : 'Advanced Options'">Advanced Options</span>
                    </button>
                </div>
                <form wire:submit.prevent="shortenLink" class="space-y-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <label class="flex flex-col flex-1">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-300 mb-1">Destination URL</span>
                            <input type="text" wire:model="original_url" id="original_url" class="form-input flex w-full min-w-0 flex-1 rounded-lg border border-gray-300 bg-gray-50 text-gray-900 placeholder:text-gray-400 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-background-dark dark:text-white dark:placeholder:text-gray-500 h-12 px-4 text-sm font-normal @error('original_url') border-red-500 @enderror" placeholder="https://enter-a-long-url-to-shorten.com/..." />
                        </label>
                        <button type="submit" wire:loading.attr="disabled" class="flex h-12 min-w-[110px] cursor-pointer items-center justify-center rounded-lg bg-primary px-6 text-sm font-bold text-white transition-colors hover:bg-primary/90 disabled:opacity-75 disabled:cursor-not-allowed gap-2">
                            <span wire:loading.remove wire:target="shortenLink" class="truncate">Shorten</span>
                            <span wire:loading wire:target="shortenLink" class="material-symbols-outlined text-base animate-spin">progress_activity</span>
                        </button>
                    </div>
                    @error('original_url')
                        <div class="text-red-500 text-xs">{{ $message }}</div>
                    @enderror

                    <div x-cloak x-show="showCreateOptions || @js($errors->hasAny(['createAlias', 'createPassword', 'createExpiresAt', 'createDomainId', 'createCampaignTemplateId']))"
                         x-transition
                         class="pt-3 border-t border-gray-100 dark:border-gray-800 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Custom Alias</label>
                            <input wire:model="createAlias" type="text" placeholder="custom-slug"
                                   class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-background-dark text-gray-900 dark:text-white px-3 py-2 text-sm focus:border-primary focus:ring-primary"/>
                            @error('createAlias') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Password Protection</label>
                            <input wire:model="createPassword" type="password" placeholder="Optional password" autocomplete="new-password"
                                   class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-background-dark text-gray-900 dark:text-white px-3 py-2 text-sm focus:border-primary focus:ring-primary"/>
                            @error('createPassword') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Expiration Date</label>
                            <input wire:model="createExpiresAt" type="datetime-local"
                                   class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-background-dark text-gray-900 dark:text-white px-3 py-2 text-sm focus:border-primary focus:ring-primary"/>
                            @error('createExpiresAt') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Short Domain</label>
                            <select wire:model="createDomainId"
                                    class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-background-dark text-gray-900 dark:text-white px-3 py-2 text-sm focus:border-primary focus:ring-primary">
                                <option value="">Default Domain</option>
                                @foreach($domains as $domain)
                                    <option value="{{ $domain->id }}">{{ $domain->domain ?? $domain->name }}</option>
                                @endforeach
                            </select>
                            @error('createDomainId') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Ad Level / Template</label>
                            <select wire:model="createCampaignTemplateId"
                                    class="w-full rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-background-dark text-gray-900 dark:text-white px-3 py-2 text-sm focus:border-primary focus:ring-primary">
                                <option value="">Default Monetization</option>
                                @foreach($campaignTemplates as $tpl)
                                    <option value="{{ $tpl->id }}">{{ $tpl->name ?? ('Template #' . $tpl->id) }}</option>
                                @endforeach
                            </select>
                            @error('createCampaignTemplateId') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </form>
            </div>

            {{-- Links Table & Filters --}}
            <div class="flex flex-col gap-4">
                <div class="flex flex-col items-start justify-between gap-4">
                    <h2 class="text-xl font-bold leading-tight tracking-[-0.015em] text-gray-900 dark:text-white">Your Links</h2>
                    <div class="flex w-full flex-col gap-3 lg:flex-row lg:items-center">
                        <div class="relative w-full flex-1">
                            <span class="material-symbols-outlined pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">search</span>
                            <input wire:model.live.debounce.300ms="search" class="form-input w-full rounded-lg border border-gray-300 bg-white py-2 pl-10 pr-4 text-sm text-gray-900 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-background-dark dark:text-white" placeholder="Search links by URL, title, or alias..." type="text"/>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 sm:flex-nowrap">
                            <input wire:model.live="filterDate" class="form-input w-full rounded-lg border border-gray-300 bg-white py-2 px-3 text-sm text-gray-600 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-background-dark dark:text-gray-300 sm:w-auto" type="date"/>
                            <select wire:model.live="sortStr" class="form-select w-full rounded-lg border border-gray-300 bg-white py-2 pl-3 pr-9 text-sm text-gray-900 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-background-dark dark:text-white sm:w-auto">
                                <option value="newest">Sort by: Newest</option>
                                <option value="oldest">Sort by: Oldest</option>
                                <option value="clicks_high">Sort by: Clicks (High to Low)</option>
                                <option value="clicks_low">Sort by: Clicks (Low to High)</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Bulk Action Toolbar --}}
                @if(count($selectedLinks) > 0)
                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 bg-gray-50 px-4 py-2.5 dark:border-gray-800 dark:bg-gray-900">
                    <span class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ count($selectedLinks) }} link(s) selected</span>
                    <div class="flex items-center gap-2">
                        <button
                            wire:click="hideSelected"
                            wire:loading.attr="disabled"
                            class="flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-100 dark:text-amber-400 dark:hover:bg-amber-500/10 disabled:opacity-75"
                        >
                            <span wire:loading.remove wire:target="hideSelected" class="material-symbols-outlined text-sm">visibility_off</span>
                            <span wire:loading wire:target="hideSelected" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                            Hide Selected
                        </button>
                        <button
                            x-data
                            @click="$dispatch('open-confirm-modal', {
                                id: 'delete-selected-links',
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
                            id="delete-selected-links"
                            title="Delete Selected Links"
                            message="Are you sure you want to delete selected links? This action cannot be undone."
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
                        <table class="w-full min-w-[960px] text-left text-sm">
                            <thead class="bg-gray-50 text-xs uppercase text-gray-700 dark:bg-gray-900 dark:text-gray-400">
                                <tr>
                                    <th class="p-4" scope="col">
                                        <div class="flex items-center">
                                            <input wire:model.live="selectAll" class="form-checkbox h-4 w-4 rounded border-gray-300 bg-gray-100 text-primary focus:ring-2 focus:ring-primary dark:border-gray-600 dark:bg-gray-700" id="checkbox-all" type="checkbox"/>
                                            <label class="sr-only" for="checkbox-all">select all links</label>
                                        </div>
                                    </th>
                                    <th class="px-4 py-3 font-medium" scope="col">Short Link</th>
                                    <th class="px-4 py-3 font-medium" scope="col">Original URL</th>
                                    <th class="px-4 py-3 font-medium text-center" scope="col">Clicks</th>
                                    <th class="px-4 py-3 font-medium text-center" scope="col">7d</th>
                                    <th class="px-4 py-3 font-medium" scope="col">Created</th>
                                    <th class="px-4 py-3 font-medium text-right" scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white dark:divide-gray-800 dark:bg-gray-900/50">
                                @forelse ($links as $link)
                                    @php
                                        $shortLinkUrl = $link->shortLink();
                                        $statsUrl = \Illuminate\Support\Facades\Route::has('links.stats')
                                            ? route('links.stats', $link->code)
                                            : url('/stats/' . $link->code);
                                    @endphp
                                    <tr wire:key="link-desktop-{{ $link->id }}" class="hover:bg-gray-50/50 dark:hover:bg-gray-900">
                                        <td class="w-4 p-4">
                                            <input wire:model.live="selectedLinks" value="{{ $link->id }}" class="form-checkbox h-4 w-4 rounded border-gray-300 bg-gray-100 text-primary focus:ring-2 focus:ring-primary dark:border-gray-600 dark:bg-gray-700" id="checkbox-{{ $link->id }}" type="checkbox"/>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4">
                                            <div class="flex items-center gap-1.5" x-data="{ copied: false }">
                                                <a class="text-primary font-semibold hover:underline" href="{{ $shortLinkUrl }}" target="_blank" rel="noopener noreferrer">{{ $shortLinkUrl }}</a>
                                                @if(!empty($link->password))
                                                    <span class="material-symbols-outlined !text-sm text-amber-500" title="Password Protected">lock</span>
                                                @endif
                                                @if($link->expires_at)
                                                    <span class="material-symbols-outlined !text-sm {{ $link->expires_at->isPast() ? 'text-red-500' : 'text-blue-400' }}" title="Expires {{ $link->expires_at->format('M d, Y H:i') }}">schedule</span>
                                                @endif
                                                <button type="button"
                                                        @click="window.copyTextToClipboard(@js($shortLinkUrl), 'Copied to clipboard!'); copied = true; setTimeout(() => copied = false, 2000)"
                                                        class="inline-flex items-center gap-0.5 rounded px-1.5 py-0.5 text-xs font-medium transition-colors"
                                                        :class="copied ? 'text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/50' : 'text-gray-500 hover:text-primary dark:text-gray-400 dark:hover:text-primary'"
                                                        title="Copy short link">
                                                    <span class="material-symbols-outlined text-base" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                                                    <span x-show="copied" x-cloak class="text-[11px] font-semibold">Copied!</span>
                                                </button>
                                                <button type="button"
                                                        @click="openQr(@js($shortLinkUrl), @js($link->code))"
                                                        class="text-gray-500 hover:text-primary dark:text-gray-400 dark:hover:text-primary p-0.5"
                                                        title="QR Code">
                                                    <span class="material-symbols-outlined text-base">qr_code_2</span>
                                                </button>
                                            </div>
                                            @if($link->title)
                                                <p class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-[240px]">{{ $link->title }}</p>
                                            @endif
                                        </td>
                                        <td class="max-w-xs truncate px-4 py-4 font-medium text-gray-900 dark:text-white" title="{{ $link->original_url }}">
                                            <a class="hover:underline" href="{{ $link->original_url }}" target="_blank" rel="noopener noreferrer">{{ \Illuminate\Support\Str::limit($link->original_url, 40) }}</a>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-center font-semibold text-gray-900 dark:text-white">{{ number_format($link->clicks) }}</td>
                                        <td class="px-4 py-4">
                                            <div class="flex h-8 w-20 items-end gap-0.5 mx-auto" x-data="{
                                                stats: {{ json_encode($performanceData[$link->id] ?? array_fill(0, 7, 0)) }},
                                                get maxClicks() { return Math.max(...this.stats, 1); },
                                                height(clicks) { return Math.max(8, (clicks / this.maxClicks) * 100) + '%'; }
                                            }">
                                                <template x-for="(clickCount, index) in stats" :key="index">
                                                    <div class="w-full rounded-t-sm" :class="clickCount > 0 ? 'bg-primary' : 'bg-gray-200 dark:bg-gray-700'" :style="{ height: height(clickCount) }" :title="clickCount + ' clicks'"></div>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-gray-500 dark:text-gray-400">{{ $link->created_at->format('M d, Y') }}</td>
                                        <td class="whitespace-nowrap px-4 py-4">
                                            <div class="flex items-center justify-end gap-1">
                                                <a href="{{ $statsUrl }}"
                                                   class="flex items-center gap-1 rounded-md px-2 py-1.5 text-xs font-semibold text-primary hover:bg-blue-50 dark:hover:bg-blue-950/40"
                                                   title="Open Full Analytics">
                                                    <span class="material-symbols-outlined text-sm">monitoring</span> Full Analytics
                                                </a>
                                                <button wire:click="toggleStats({{ $link->id }})" class="flex items-center gap-1 rounded-md px-2 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800" title="Quick 7-Day Preview">
                                                    <span class="material-symbols-outlined text-sm">bar_chart</span> 7d
                                                </button>
                                                <button wire:click="editLink({{ $link->id }})" class="flex items-center gap-1 rounded-md px-2 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800">
                                                    <span class="material-symbols-outlined text-sm">settings</span> Edit
                                                </button>
                                                <button wire:click="hideLink({{ $link->id }})" wire:loading.attr="disabled" class="flex items-center gap-1 rounded-md px-2 py-1.5 text-xs font-semibold text-orange-600 hover:bg-orange-50 dark:text-orange-500 dark:hover:bg-orange-500/10 disabled:opacity-75">
                                                    <span wire:loading.remove wire:target="hideLink({{ $link->id }})" class="material-symbols-outlined text-sm">visibility_off</span>
                                                    <span wire:loading wire:target="hideLink({{ $link->id }})" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                                                    Hide
                                                </button>
                                                <button
                                                    x-data
                                                    @click="$dispatch('open-confirm-modal', {
                                                        id: 'delete-link-{{ $link->id }}',
                                                        onConfirm: () => $wire.deleteLink({{ $link->id }})
                                                    })"
                                                    wire:loading.attr="disabled"
                                                    class="flex items-center gap-1 rounded-md px-2 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 dark:text-red-500 dark:hover:bg-red-500/10 disabled:opacity-75"
                                                >
                                                    <span wire:loading.remove wire:target="deleteLink({{ $link->id }})" class="material-symbols-outlined text-sm">delete</span>
                                                    <span wire:loading wire:target="deleteLink({{ $link->id }})" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                                                    Delete
                                                </button>
                                                <x-confirm-modal
                                                    id="delete-link-{{ $link->id }}"
                                                    title="Delete Link"
                                                    message="Are you sure you want to delete this link?"
                                                    confirmText="Delete"
                                                    cancelText="Cancel"
                                                    confirmColor="red"
                                                    icon="delete"
                                                />
                                            </div>
                                        </td>
                                    </tr>
                                    @if ($showingStats === $link->id)
                                        <tr wire:key="link-desktop-stats-{{ $link->id }}">
                                            <td colspan="7" class="px-6 py-4 bg-gray-50/70 dark:bg-gray-900/80">
                                                <div class="flex items-center justify-between mb-2">
                                                    <h5 class="text-sm font-bold text-gray-800 dark:text-gray-200">Last 7 Days Daily Clicks</h5>
                                                    <a href="{{ $statsUrl }}" class="text-xs font-semibold text-primary hover:underline flex items-center gap-1">
                                                        <span>View Full Analytics</span>
                                                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                                                    </a>
                                                </div>
                                                @if (collect($statsData)->isNotEmpty())
                                                    <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
                                                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-800">
                                                            <thead>
                                                                <tr>
                                                                    <th class="px-4 py-2 bg-gray-100 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:bg-gray-800 dark:text-gray-400">Date</th>
                                                                    <th class="px-4 py-2 bg-gray-100 text-left text-xs font-medium text-gray-500 uppercase tracking-wider dark:bg-gray-800 dark:text-gray-400">Clicks</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody class="bg-white divide-y divide-gray-200 dark:divide-gray-800 dark:bg-gray-900/50">
                                                                @foreach ($statsData as $stat)
                                                                    <tr>
                                                                        <td class="px-4 py-2.5 whitespace-nowrap text-sm text-gray-900 dark:text-white">{{ $stat->click_date }}</td>
                                                                        <td class="px-4 py-2.5 whitespace-nowrap text-sm font-semibold text-gray-900 dark:text-white">{{ number_format($stat->total_clicks) }}</td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                @else
                                                    <p class="text-gray-500 dark:text-gray-400 text-sm">No clicks recorded for this link in the last 7 days.</p>
                                                @endif
                                            </td>
                                        </tr>
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-10 text-center text-gray-600 dark:text-gray-400">
                                            You don't have any shortened links yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile Card Layout --}}
                    <div class="md:hidden divide-y divide-gray-200 dark:divide-gray-800 bg-white dark:bg-gray-900/50">
                        @forelse ($links as $link)
                            @php
                                $shortLinkUrl = $link->shortLink();
                                $statsUrl = \Illuminate\Support\Facades\Route::has('links.stats')
                                    ? route('links.stats', $link->code)
                                    : url('/stats/' . $link->code);
                            @endphp
                            <div wire:key="link-mobile-{{ $link->id }}" class="p-4" x-data="{ copied: false }">
                                <div class="flex items-start justify-between gap-2 mb-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <input wire:model.live="selectedLinks" value="{{ $link->id }}" class="form-checkbox h-4 w-4 flex-shrink-0 rounded border-gray-300" type="checkbox"/>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1">
                                                <a class="text-primary font-semibold text-sm hover:underline truncate block" href="{{ $shortLinkUrl }}" target="_blank" rel="noopener noreferrer">{{ $shortLinkUrl }}</a>
                                                @if(!empty($link->password))
                                                    <span class="material-symbols-outlined !text-xs text-amber-500" title="Password Protected">lock</span>
                                                @endif
                                            </div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate" title="{{ $link->original_url }}">{{ \Illuminate\Support\Str::limit($link->original_url, 45) }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <button type="button"
                                                @click="openQr(@js($shortLinkUrl), @js($link->code))"
                                                class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500"
                                                title="QR Code">
                                            <span class="material-symbols-outlined text-base">qr_code_2</span>
                                        </button>
                                        <button type="button"
                                                @click="window.copyTextToClipboard(@js($shortLinkUrl), 'Copied to clipboard!'); copied = true; setTimeout(() => copied = false, 2000)"
                                                class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800"
                                                :class="copied ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500'">
                                            <span class="material-symbols-outlined text-base" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                                        </button>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400">
                                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-sm">touch_app</span>{{ number_format($link->clicks) }}</span>
                                        <span>{{ $link->created_at->format('M d') }}</span>
                                    </div>
                                    <div class="flex items-center gap-1">
                                        <a href="{{ $statsUrl }}" class="p-1.5 rounded-lg hover:bg-blue-50 dark:hover:bg-blue-950/30 text-primary" title="Full Analytics">
                                            <span class="material-symbols-outlined text-sm">monitoring</span>
                                        </a>
                                        <button wire:click="toggleStats({{ $link->id }})" class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-600 dark:text-gray-300" title="7d Stats">
                                            <span class="material-symbols-outlined text-sm">bar_chart</span>
                                        </button>
                                        <button wire:click="editLink({{ $link->id }})" class="p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-600 dark:text-gray-300" title="Edit">
                                            <span class="material-symbols-outlined text-sm">settings</span>
                                        </button>
                                        <button wire:click="hideLink({{ $link->id }})" class="p-1.5 rounded-lg hover:bg-orange-50 dark:hover:bg-orange-900/30 text-orange-500" title="Hide">
                                            <span class="material-symbols-outlined text-sm">visibility_off</span>
                                        </button>
                                        <button
                                            x-data
                                            @click="$dispatch('open-confirm-modal', {
                                                id: 'delete-link-mob-{{ $link->id }}',
                                                onConfirm: () => $wire.deleteLink({{ $link->id }})
                                            })"
                                            class="p-1.5 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/30 text-red-500" title="Delete"
                                        >
                                            <span class="material-symbols-outlined text-sm">delete</span>
                                        </button>
                                        <x-confirm-modal
                                            id="delete-link-mob-{{ $link->id }}"
                                            title="Delete Link"
                                            message="Are you sure you want to delete this link?"
                                            confirmText="Delete"
                                            cancelText="Cancel"
                                            confirmColor="red"
                                            icon="delete"
                                        />
                                    </div>
                                </div>
                                @if ($showingStats === $link->id)
                                    <div class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                                        <div class="flex items-center justify-between mb-2">
                                            <p class="text-xs font-semibold text-gray-600 dark:text-gray-300">Last 7 Days</p>
                                            <a href="{{ $statsUrl }}" class="text-xs font-semibold text-primary hover:underline">Full Analytics →</a>
                                        </div>
                                        @if (collect($statsData)->isNotEmpty())
                                            <div class="space-y-1">
                                                @foreach ($statsData as $stat)
                                                    <div class="flex justify-between text-xs text-gray-500 dark:text-gray-400">
                                                        <span>{{ $stat->click_date }}</span>
                                                        <span class="font-semibold">{{ number_format($stat->total_clicks) }} clicks</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="text-xs text-gray-500 dark:text-gray-400">No clicks recorded in the last 7 days.</p>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="p-8 text-center text-gray-600 dark:text-gray-400 text-sm">
                                You don't have any shortened links yet.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Pagination --}}
                <div class="mt-4">
                    {{ $links->links() }}
                </div>
            </div>
        </div>
    </div>

    {{-- Link Details & Settings Modal --}}
    @if ($editingLink)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm">
            <div class="w-full max-w-2xl rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900 shadow-2xl overflow-hidden">
                <div class="flex items-center justify-between border-b border-gray-200 p-4 dark:border-gray-800">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">Link Details & Settings</h3>
                    <button wire:click="cancelEdit" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>
                <form wire:submit.prevent="updateLink">
                    <div class="max-h-[72vh] space-y-5 overflow-y-auto p-6">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300" for="edit-original-url">Original Destination URL</label>
                            <input wire:model="newOriginalUrl" class="form-input w-full rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-gray-800 dark:text-white @error('newOriginalUrl') border-red-500 @enderror" id="edit-original-url" type="text"/>
                            @error('newOriginalUrl') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300" for="edit-domain">Short Domain</label>
                                <select wire:model="newDomainId" id="edit-domain"
                                        class="form-select w-full rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    <option value="">Default Domain</option>
                                    @foreach($domains as $domain)
                                        <option value="{{ $domain->id }}">{{ $domain->domain ?? $domain->name }}</option>
                                    @endforeach
                                </select>
                                @error('newDomainId') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300" for="edit-short-link">Custom Alias / Slug</label>
                                <input wire:model="newShortLink" class="form-input w-full rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-gray-800 dark:text-white @error('newShortLink') border-red-500 @enderror" id="edit-short-link" type="text"/>
                                @error('newShortLink') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300" for="edit-link-title">Title <span class="text-gray-400">(Optional)</span></label>
                                <input wire:model="newTitle" class="form-input w-full rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-gray-800 dark:text-white @error('newTitle') border-red-500 @enderror" id="edit-link-title" placeholder="e.g. Summer Launch Campaign" type="text"/>
                                @error('newTitle') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300" for="edit-ad-template">Ad Level / Campaign Template</label>
                                <select wire:model="newCampaignTemplateId" id="edit-ad-template"
                                        class="form-select w-full rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                                    <option value="">Default Monetization</option>
                                    @foreach($campaignTemplates as $tpl)
                                        <option value="{{ $tpl->id }}">{{ $tpl->name ?? ('Template #' . $tpl->id) }}</option>
                                    @endforeach
                                </select>
                                @error('newCampaignTemplateId') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300" for="edit-expires-at">Expiration Date <span class="text-gray-400">(Optional, must be in future)</span></label>
                            <input wire:model="newExpiresAt" class="form-input w-full rounded-lg border border-gray-300 bg-gray-50 text-sm text-gray-900 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-gray-800 dark:text-white @error('newExpiresAt') border-red-500 @enderror" id="edit-expires-at" type="datetime-local"/>
                            @error('newExpiresAt') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        {{-- Password Protection Toggle --}}
                        <div class="rounded-xl border border-gray-200 dark:border-gray-800 p-4 space-y-3 bg-gray-50/50 dark:bg-gray-800/40">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model.live="hasPasswordProtection" class="form-checkbox h-4 w-4 rounded border-gray-300 text-primary focus:ring-primary">
                                <div>
                                    <span class="text-sm font-semibold text-gray-900 dark:text-white">Require Password to Access Link</span>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Uncheck to remove password protection from this link.</p>
                                </div>
                            </label>

                            @if ($hasPasswordProtection)
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300" for="edit-password">
                                        {{ !empty($editingLink->password) ? 'New Password (leave blank to keep current password)' : 'Set Link Password' }}
                                    </label>
                                    <input wire:model="newPassword" id="edit-password" type="password" autocomplete="new-password"
                                           placeholder="{{ !empty($editingLink->password) ? '•••••••• (unchanged)' : 'Enter password (min 3 chars)' }}"
                                           class="form-input w-full rounded-lg border border-gray-300 bg-white text-sm text-gray-900 focus:border-primary focus:ring-primary dark:border-gray-700 dark:bg-gray-900 dark:text-white"/>
                                    @error('newPassword') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-3 border-t border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-gray-900/80">
                        <button type="button" wire:click="cancelEdit" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-primary px-5 py-2 text-sm font-semibold text-white hover:bg-primary/90 disabled:opacity-75 disabled:cursor-not-allowed flex items-center gap-2">
                            <span wire:loading.remove wire:target="updateLink">Save Changes</span>
                            <span wire:loading wire:target="updateLink" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                            <span wire:loading wire:target="updateLink">Saving...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Shared QR Code Modal --}}
    <div x-cloak
         x-show="qrModalOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div @click.away="qrModalOpen = false"
             class="w-full max-w-sm rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 shadow-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between">
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">qr_code_2</span>
                    <span>Short Link QR Code</span>
                </h3>
                <button type="button" @click="qrModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <div class="p-6 flex flex-col items-center text-center space-y-4">
                <div class="p-3 bg-white rounded-xl border border-gray-200 shadow-inner">
                    <img :src="qrImgSrc" alt="QR Code" width="220" height="220" class="w-[220px] h-[220px] object-contain">
                </div>
                <p class="text-xs font-mono text-primary break-all bg-blue-50 dark:bg-blue-950/40 px-3 py-1.5 rounded-lg w-full" x-text="qrLinkUrl"></p>
                <div class="flex w-full gap-2.5">
                    <button type="button"
                            @click="window.copyTextToClipboard(qrLinkUrl, 'Copied to clipboard!'); qrCopied = true; setTimeout(() => qrCopied = false, 2000)"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 text-xs font-semibold transition-colors">
                        <span class="material-symbols-outlined text-sm" x-text="qrCopied ? 'check' : 'content_copy'"></span>
                        <span x-text="qrCopied ? 'Copied!' : 'Copy URL'"></span>
                    </button>
                    <button type="button"
                            @click="downloadQr()"
                            :disabled="downloadingQr"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-primary hover:bg-blue-600 text-white text-xs font-semibold transition-colors disabled:opacity-60">
                        <span class="material-symbols-outlined text-sm">download</span>
                        <span x-text="downloadingQr ? 'Saving...' : 'Download PNG'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
