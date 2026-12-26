<div class="bg-card-light dark:bg-card-dark p-4 sm:p-6 rounded-xl mb-6 shadow-md border border-border-light dark:border-border-dark"
     x-data="{
        showAdvanced: false,
        qrModalOpen: false,
        qrCopied: false,
        downloadingQr: false,
        async downloadQr(qrUrl, code) {
            this.downloadingQr = true;
            try {
                const res = await fetch(qrUrl);
                const blob = await res.blob();
                const blobUrl = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = blobUrl;
                a.download = 'qr-' + (code || 'link') + '.png';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(blobUrl);
                window.showToast('QR code downloaded!', 'success');
            } catch (e) {
                window.open(qrUrl, '_blank');
            } finally {
                this.downloadingQr = false;
            }
        }
     }"
     @keydown.escape.window="qrModalOpen = false">
    <div class="flex flex-col sm:flex-row gap-3">
        <input wire:model="original_url" wire:keydown.enter="shortenLink"
               class="flex-1 bg-background-light dark:bg-background-dark border border-border-light dark:border-border-dark rounded-lg px-4 py-3 focus:ring-2 focus:ring-primary focus:border-transparent text-heading-light dark:text-heading-dark placeholder:text-text-light dark:placeholder:text-text-dark text-base"
               placeholder="Paste your long URL here (e.g. example.com/article)…" type="text"/>
        <div class="flex items-center gap-2">
            <button type="button"
                    @click="showAdvanced = !showAdvanced"
                    class="flex items-center justify-center gap-1.5 px-3.5 py-3 rounded-lg border border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark text-text-light dark:text-text-dark hover:text-heading-light dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors text-sm font-medium whitespace-nowrap"
                    title="Advanced Link Options">
                <span class="material-symbols-outlined text-lg">tune</span>
                <span class="hidden md:inline">Options</span>
            </button>
            <button wire:click="shortenLink" wire:loading.attr="disabled"
                    class="flex-1 sm:flex-initial flex items-center justify-center gap-2 bg-primary text-white font-semibold px-5 py-3 rounded-lg hover:bg-blue-600 transition-colors disabled:opacity-75 disabled:cursor-not-allowed whitespace-nowrap">
                <span wire:loading.remove wire:target="shortenLink" class="material-symbols-outlined text-xl">content_cut</span>
                <span wire:loading wire:target="shortenLink" class="material-symbols-outlined animate-spin text-xl">progress_activity</span>
                <span>Shrink Now</span>
            </button>
        </div>
    </div>
    @error('original_url') <span class="text-red-500 text-sm mt-2 block">{{ $message }}</span> @enderror

    {{-- Collapsible Advanced Options --}}
    <div x-cloak x-show="showAdvanced || @js($errors->hasAny(['custom_alias', 'password', 'expires_at', 'domain_id', 'campaign_template_id']))"
         x-transition
         class="mt-4 pt-4 border-t border-border-light dark:border-border-dark grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <div>
            <label class="block text-xs font-semibold text-text-light dark:text-text-dark mb-1">Custom Alias</label>
            <input wire:model="custom_alias" type="text" placeholder="my-custom-slug"
                   class="w-full rounded-lg border border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark text-heading-light dark:text-heading-dark px-3 py-2 text-sm focus:ring-2 focus:ring-primary"/>
            @error('custom_alias') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-text-light dark:text-text-dark mb-1">Password Protection</label>
            <input wire:model="password" type="password" placeholder="Optional password" autocomplete="new-password"
                   class="w-full rounded-lg border border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark text-heading-light dark:text-heading-dark px-3 py-2 text-sm focus:ring-2 focus:ring-primary"/>
            @error('password') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-text-light dark:text-text-dark mb-1">Expiration Date</label>
            <input wire:model="expires_at" type="datetime-local"
                   class="w-full rounded-lg border border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark text-heading-light dark:text-heading-dark px-3 py-2 text-sm focus:ring-2 focus:ring-primary"/>
            @error('expires_at') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-text-light dark:text-text-dark mb-1">Short Domain</label>
            <select wire:model="domain_id"
                    class="w-full rounded-lg border border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark text-heading-light dark:text-heading-dark px-3 py-2 text-sm focus:ring-2 focus:ring-primary">
                <option value="">Default Domain</option>
                @foreach($domains as $domain)
                    <option value="{{ $domain->id }}">{{ $domain->domain ?? $domain->name }}</option>
                @endforeach
            </select>
            @error('domain_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold text-text-light dark:text-text-dark mb-1">Ad Level / Template</label>
            <select wire:model="campaign_template_id"
                    class="w-full rounded-lg border border-border-light dark:border-border-dark bg-background-light dark:bg-background-dark text-heading-light dark:text-heading-dark px-3 py-2 text-sm focus:ring-2 focus:ring-primary">
                <option value="">Default Monetization</option>
                @foreach($campaignTemplates as $tpl)
                    <option value="{{ $tpl->id }}">{{ $tpl->name ?? ('Template #' . $tpl->id) }}</option>
                @endforeach
            </select>
            @error('campaign_template_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
        </div>
    </div>

    {{-- Shortened Link Result Display --}}
    @if ($shortenedLink)
        @php
            $qrImg = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&margin=10&data=' . urlencode($shortenedLink);
        @endphp
        <div x-data="{ copied: false }" class="mt-4 p-4 bg-emerald-50 dark:bg-emerald-900/25 border border-emerald-300 dark:border-emerald-700/60 rounded-xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3 overflow-hidden min-w-0">
                <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400 flex-shrink-0">check_circle</span>
                <a href="{{ $shortenedLink }}" target="_blank" rel="noopener noreferrer"
                   class="text-emerald-700 dark:text-emerald-300 font-semibold text-base sm:text-lg truncate hover:underline min-w-0">{{ $shortenedLink }}</a>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <button type="button"
                        @click="qrModalOpen = true"
                        class="flex items-center gap-1.5 px-3 py-2 bg-white dark:bg-gray-800 border border-emerald-300 dark:border-emerald-700 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 rounded-lg transition-colors text-emerald-800 dark:text-emerald-300 text-sm font-medium"
                        title="Show QR Code">
                    <span class="material-symbols-outlined text-base">qr_code_2</span>
                    <span>QR Code</span>
                </button>
                <button type="button"
                        @click="window.copyTextToClipboard(@js($shortenedLink), 'Copied to clipboard!'); copied = true; setTimeout(() => copied = false, 2000)"
                        class="flex items-center gap-1.5 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 rounded-lg transition-colors text-white text-sm font-semibold"
                        title="Copy to Clipboard">
                    <span class="material-symbols-outlined text-base" x-text="copied ? 'check' : 'content_copy'">content_copy</span>
                    <span x-text="copied ? 'Copied!' : 'Copy'">Copy</span>
                </button>
            </div>
        </div>

        {{-- QR Code Modal --}}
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
                        <img src="{{ $qrImg }}" alt="QR Code" width="220" height="220" class="w-[220px] h-[220px] object-contain">
                    </div>
                    <p class="text-xs font-mono text-primary break-all bg-blue-50 dark:bg-blue-950/40 px-3 py-1.5 rounded-lg w-full">{{ $shortenedLink }}</p>
                    <div class="flex w-full gap-2.5">
                        <button type="button"
                                @click="window.copyTextToClipboard(@js($shortenedLink), 'Copied to clipboard!'); qrCopied = true; setTimeout(() => qrCopied = false, 2000)"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border border-gray-300 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-800 text-xs font-semibold transition-colors">
                            <span class="material-symbols-outlined text-sm" x-text="qrCopied ? 'check' : 'content_copy'"></span>
                            <span x-text="qrCopied ? 'Copied!' : 'Copy URL'"></span>
                        </button>
                        <button type="button"
                                @click="downloadQr(@js($qrImg), @js($shortenedCode))"
                                :disabled="downloadingQr"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-primary hover:bg-blue-600 text-white text-xs font-semibold transition-colors disabled:opacity-60">
                            <span class="material-symbols-outlined text-sm">download</span>
                            <span x-text="downloadingQr ? 'Saving...' : 'Download PNG'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
