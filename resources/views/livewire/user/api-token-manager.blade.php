<div class="bg-white dark:bg-white/10 p-6 rounded-lg">
    <h2 class="text-lg font-semibold text-heading-light dark:text-heading-dark mb-4">API Token Management</h2>

    <form wire:submit.prevent="createToken">
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2" for="token-name">Token Name</label>
        <div class="flex gap-4">
            <div class="flex-grow">
                <input wire:model="newTokenName" class="w-full bg-gray-50 dark:bg-[#313346] border border-gray-300 dark:border-gray-600 text-gray-900 dark:text-white rounded-md focus:ring-primary focus:border-primary placeholder-gray-400" id="token-name" type="text" placeholder="e.g., Telegram Bot / Website Script"/>
                @error('newTokenName') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" class="bg-primary text-white font-semibold py-2 px-6 rounded-md hover:bg-blue-600 transition-colors duration-300 flex-shrink-0 flex items-center gap-2 h-[42px]">
                <span wire:loading.remove wire:target="createToken">Create</span>
                <span wire:loading wire:target="createToken" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
            </button>
        </div>
    </form>

    @if (session()->has('newToken'))
        <div class="mt-6 bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-400/50 text-emerald-900 dark:text-emerald-200 p-4 rounded-lg" role="alert" x-data="{ copied: false }">
            <p class="font-bold text-sm">New Bearer API Token (Copy now — it will not be shown again!):</p>
            <div class="mt-2 flex items-center gap-2">
                <code class="flex-1 font-mono text-xs break-all bg-white dark:bg-gray-900 p-2.5 rounded border border-emerald-300 dark:border-emerald-700">{{ session('newToken') }}</code>
                <button type="button"
                    @click="navigator.clipboard.writeText(@js(session('newToken'))); copied = true; setTimeout(() => copied = false, 2000)"
                    class="px-3 py-2 rounded bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 shrink-0">
                    <span x-text="copied ? 'Copied!' : 'Copy'">Copy</span>
                </button>
            </div>
        </div>
    @endif

    <div class="mt-6 border-t border-gray-200 dark:border-gray-700 pt-4">
        <h3 class="text-md font-semibold text-heading-light dark:text-heading-dark">Active API Tokens</h3>
        <div class="mt-4 space-y-3">
            @forelse ($tokens as $token)
                <div class="p-4 rounded-md bg-gray-100 dark:bg-[#313346]">
                    <div class="flex justify-between items-start gap-3">
                        <div>
                            <p class="font-semibold text-gray-800 dark:text-white">{{ $token->name }}</p>
                            <p class="text-xs text-text-light dark:text-subtext-dark font-mono mt-0.5">
                                Token #{{ $token->id }} • •••••••••••••••••••••••• (stored encrypted; create a new token if lost)
                            </p>
                        </div>
                        <button type="button"
                            x-data
                            @click="$dispatch('open-confirm-modal', {
                                id: 'delete-token-{{ $token->id }}',
                                onConfirm: () => $wire.deleteToken({{ $token->id }})
                            })"
                            class="text-text-light dark:text-subtext-dark hover:text-red-500 transition-colors"
                            title="Revoke Token"
                        >
                            <span class="material-symbols-outlined">delete</span>
                        </button>
                        <x-confirm-modal
                            id="delete-token-{{ $token->id }}"
                            title="Delete API Token"
                            message="Are you sure you want to revoke this token? Any applications using this token will immediately lose access."
                            confirmText="Revoke"
                            cancelText="Cancel"
                            confirmColor="red"
                            icon="delete"
                        />
                    </div>
                    <div class="mt-2 pt-2 border-t border-gray-200 dark:border-gray-600 flex justify-between items-center text-xs text-text-light dark:text-subtext-dark">
                        <span>Created: {{ $token->created_at?->format('M d, Y') }}</span>
                        <span>Last Used: <strong class="text-gray-800 dark:text-white">{{ $token->last_used_at ? $token->last_used_at->diffForHumans() : 'Never' }}</strong></span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-text-light dark:text-subtext-dark mt-2">You haven't created any API tokens yet.</p>
            @endforelse
        </div>
    </div>

    @if (session()->has('message'))
        <x-toast-notification type="success">{{ session('message') }}</x-toast-notification>
    @endif
</div>
