{{-- Required Styles and Scripts --}}
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet"/>
<style>
    .font-poppins {
        font-family: 'Poppins', sans-serif;
    }
    .material-icons-outlined {
        font-size: 20px;
    }
</style>

{{-- Page Content --}}
<div class="bg-card-light dark:bg-card-dark p-6 md:p-8 rounded-lg shadow-sm font-poppins">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
        <div>
            <h2 class="text-2xl font-semibold text-heading-light dark:text-heading-dark">Ad Campaigns</h2>
            <p class="text-xs text-text-light dark:text-text-dark mt-1">Manage your self-serve pop-under & Telegram promotion campaigns.</p>
        </div>
        <a href="{{ route('user.ads.create') }}" class="mt-4 sm:mt-0 bg-primary text-white px-5 py-2.5 rounded-md font-semibold text-sm flex items-center gap-2 hover:bg-blue-600 transition-colors duration-200">
            <span class="material-icons-outlined" style="font-size: 18px;">add</span>
            {{ __('Create New Campaign') }}
        </a>
    </div>

    <div class="flex flex-col md:flex-row gap-4 mb-6">
        <div class="relative flex-grow">
            <span class="material-icons-outlined absolute left-3 top-1/2 -translate-y-1/2 text-text-light dark:text-text-dark">search</span>
            <input wire:model.live="search" class="w-full pl-10 pr-4 py-2.5 bg-background-light dark:bg-background-dark border border-border-light dark:border-border-dark rounded-md text-sm placeholder:text-text-light placeholder:dark:text-text-dark focus:ring-2 focus:ring-primary focus:border-primary text-heading-light dark:text-heading-dark" placeholder="Search by campaign name..." type="text"/>
        </div>
        <div class="flex gap-2 flex-wrap">
            <select wire:model.live="status" class="bg-background-light dark:bg-background-dark border border-border-light dark:border-border-dark rounded-md text-sm text-text-light dark:text-text-dark focus:ring-2 focus:ring-primary focus:border-primary py-2.5">
                <option value="">Status: All</option>
                <option value="active">Active</option>
                <option value="paused">Paused / Completed</option>
                <option value="pending">Pending Approval</option>
                <option value="rejected">Rejected</option>
                <option value="unpaid">Unpaid</option>
            </select>
            <select wire:model.live="type" class="bg-background-light dark:bg-background-dark border border-border-light dark:border-border-dark rounded-md text-sm text-text-light dark:text-text-dark focus:ring-2 focus:ring-primary focus:border-primary py-2.5">
                <option value="">Type: All</option>
                <option value="popup">Pop-under Campaign</option>
                <option value="telegram">Telegram Promotion</option>
            </select>
        </div>
    </div>

    {{-- Desktop Table --}}
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left">
            <thead class="border-b border-border-light dark:border-border-dark">
            <tr>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider">{{ __('Campaign') }}</th>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider">{{ __('Payment') }}</th>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider">{{ __('Approval') }}</th>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider">{{ __('Delivery') }}</th>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider">{{ __('Impressions') }}</th>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider">{{ __('Clicks / Goal') }}</th>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider text-right">{{ __('Actions') }}</th>
            </tr>
            </thead>
            <tbody class="text-heading-light dark:text-heading-dark">
                @forelse ($adCampaigns as $campaign)
                    @php
                        $approval = $campaign->approval_status ?? 'pending';
                        $payment = $campaign->payment_status ?? 'unpaid';
                        $desired = $campaign->desired_clicks;
                        $progress = $desired > 0 ? min(100, round(($campaign->total_clicks / $desired) * 100)) : 0;
                        $isDepleted = $campaign->isDepleted();
                    @endphp
                    <tr class="border-b border-border-light dark:border-border-dark hover:bg-gray-50 dark:hover:bg-white/5">
                        <td class="p-4 text-sm">
                            <div class="font-semibold flex items-center gap-1.5">
                                <span>{{ $campaign->name }}</span>
                                @if($campaign->is_telegram_promotion)
                                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300">TG</span>
                                @endif
                            </div>
                            @if($campaign->popup_url)
                                <a href="{{ $campaign->popup_url }}" target="_blank" rel="noopener noreferrer" class="text-xs text-primary hover:underline block truncate max-w-xs">{{ $campaign->popup_url }}</a>
                            @endif
                        </td>
                        <td class="p-4 whitespace-nowrap text-sm">
                            @if ($payment === 'paid')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Paid (${{ number_format((float)($campaign->budget ?: data_get($campaign->targeting_rules, 'paid_amount', 0)), 2) }})</span>
                            @elseif ($payment === 'refunded')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300">Refunded</span>
                            @elseif ($payment === 'failed')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300">Failed</span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">Unpaid</span>
                            @endif
                        </td>
                        <td class="p-4 text-sm">
                            @if ($approval === 'approved')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300">{{ __('Approved') }}</span>
                            @elseif ($approval === 'rejected')
                                <div>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300">{{ __('Rejected') }}</span>
                                    @if ($campaign->rejection_reason)
                                        <p class="text-xs text-red-500 mt-1 max-w-[200px] truncate" title="{{ $campaign->rejection_reason }}">{{ $campaign->rejection_reason }}</p>
                                    @endif
                                </div>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300">{{ __('Pending Review') }}</span>
                            @endif
                        </td>
                        <td class="p-4 whitespace-nowrap text-sm">
                            @if ($isDepleted)
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">{{ __('Completed') }}</span>
                            @elseif ($campaign->is_active && $approval === 'approved' && $payment === 'paid')
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300">{{ __('Running') }}</span>
                            @else
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">{{ __('Paused') }}</span>
                            @endif
                        </td>
                        <td class="p-4 whitespace-nowrap text-sm text-text-light dark:text-text-dark">{{ number_format((int) $campaign->total_impressions) }}</td>
                        <td class="p-4 whitespace-nowrap text-sm text-text-light dark:text-text-dark">
                            <div class="font-medium">{{ number_format((int) $campaign->total_clicks) }} @if($desired > 0) / {{ number_format($desired) }} @endif</div>
                            @if($desired > 0)
                                <div class="w-24 bg-gray-200 dark:bg-gray-700 rounded-full h-1.5 mt-1">
                                    <div class="bg-primary h-1.5 rounded-full" style="width: {{ $progress }}%"></div>
                                </div>
                            @endif
                        </td>
                        <td class="p-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                            @if($approval === 'approved' && $payment === 'paid' && !$isDepleted)
                                <button type="button" wire:click="toggleActive({{ $campaign->id }})" class="text-xs px-2.5 py-1 rounded border {{ $campaign->is_active ? 'border-amber-500 text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/20' : 'border-emerald-500 text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-900/20' }}">
                                    {{ $campaign->is_active ? __('Pause') : __('Resume') }}
                                </button>
                            @endif
                            <a href="{{ route('user.ads.edit', $campaign) }}" class="text-primary hover:underline">{{ __('Edit') }}</a>
                            <button type="button" x-data
                                @click="$dispatch('open-confirm-modal', { id: 'delete-campaign-{{ $campaign->id }}', onConfirm: () => $wire.deleteCampaign({{ $campaign->id }}) })"
                                wire:loading.attr="disabled" class="text-red-600 hover:underline disabled:opacity-50">
                                <span wire:loading.remove wire:target="deleteCampaign({{ $campaign->id }})">{{ __('Delete') }}</span>
                                <span wire:loading wire:target="deleteCampaign({{ $campaign->id }})" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                            </button>
                            <x-confirm-modal id="delete-campaign-{{ $campaign->id }}" title="Delete Campaign" message="Are you sure you want to delete this campaign?" confirmText="Delete" cancelText="Cancel" confirmColor="red" icon="delete" />
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="text-center py-12 px-4" colspan="7">
                            <p class="text-text-light dark:text-text-dark">{{ __("You don't have any campaigns matching your filters.") }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Mobile Card Layout --}}
    <div class="md:hidden space-y-3">
        @forelse ($adCampaigns as $campaign)
            @php
                $approval = $campaign->approval_status ?? 'pending';
                $payment = $campaign->payment_status ?? 'unpaid';
                $desired = $campaign->desired_clicks;
                $isDepleted = $campaign->isDepleted();
            @endphp
            <div class="border border-border-light dark:border-border-dark rounded-lg p-4">
                <div class="flex items-start justify-between gap-2 mb-3">
                    <div class="min-w-0">
                        <p class="font-semibold text-sm text-heading-light dark:text-heading-dark truncate">{{ $campaign->name }}</p>
                        @if($campaign->popup_url)
                            <p class="text-xs text-primary truncate mt-0.5">{{ $campaign->popup_url }}</p>
                        @endif
                    </div>
                    <div class="flex flex-col items-end gap-1 shrink-0">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $payment === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ ucfirst($payment) }}</span>
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $approval === 'approved' ? 'bg-green-100 text-green-800' : ($approval === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">{{ ucfirst($approval) }}</span>
                    </div>
                </div>
                @if($approval === 'rejected' && $campaign->rejection_reason)
                    <p class="text-xs text-red-500 mb-2">Reason: {{ $campaign->rejection_reason }}</p>
                @endif
                <div class="grid grid-cols-2 gap-2 text-xs text-text-light dark:text-text-dark mb-3">
                    <div><span class="font-medium">Impressions:</span> {{ number_format((int) $campaign->total_impressions) }}</div>
                    <div><span class="font-medium">Clicks:</span> {{ number_format((int) $campaign->total_clicks) }}{{ $desired > 0 ? ' / ' . number_format($desired) : '' }}</div>
                </div>
                <div class="flex items-center gap-3 pt-3 border-t border-border-light dark:border-border-dark">
                    @if($approval === 'approved' && $payment === 'paid' && !$isDepleted)
                        <button type="button" wire:click="toggleActive({{ $campaign->id }})" class="text-xs font-semibold {{ $campaign->is_active ? 'text-amber-600' : 'text-emerald-600' }} hover:underline">
                            {{ $campaign->is_active ? 'Pause' : 'Resume' }}
                        </button>
                    @endif
                    <a href="{{ route('user.ads.edit', $campaign) }}" class="text-xs font-semibold text-primary hover:underline flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">edit</span> Edit
                    </a>
                    <button type="button" x-data
                        @click="$dispatch('open-confirm-modal', { id: 'delete-campaign-mob-{{ $campaign->id }}', onConfirm: () => $wire.deleteCampaign({{ $campaign->id }}) })"
                        class="text-xs font-semibold text-red-600 dark:text-red-500 hover:underline flex items-center gap-1">
                        <span class="material-symbols-outlined text-sm">delete</span> Delete
                    </button>
                    <x-confirm-modal id="delete-campaign-mob-{{ $campaign->id }}" title="Delete Campaign" message="Are you sure you want to delete this campaign?" confirmText="Delete" cancelText="Cancel" confirmColor="red" icon="delete" />
                </div>
            </div>
        @empty
            <div class="border border-border-light dark:border-border-dark rounded-lg p-8 text-center">
                <p class="text-sm text-text-light dark:text-text-dark">{{ __("You don't have any campaigns matching your filters.") }}</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $adCampaigns->links() }}
    </div>
</div>

{{-- Toast Notifications --}}
@if (session()->has('success'))
    <x-toast-notification type="success">{{ session('success') }}</x-toast-notification>
@endif
@if (session()->has('error'))
    <x-toast-notification type="error">{{ session('error') }}</x-toast-notification>
@endif
