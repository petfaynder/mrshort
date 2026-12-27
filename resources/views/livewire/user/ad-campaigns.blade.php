<div class="bg-card-light dark:bg-card-dark p-6 md:p-8 rounded-xl shadow-sm border border-border-light dark:border-border-dark">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6">
        <div>
            <h2 class="text-2xl font-bold text-heading-light dark:text-heading-dark">Ad Campaigns</h2>
            <p class="text-xs text-text-light dark:text-text-dark mt-1">Manage your self-serve pop-under &amp; Telegram promotion campaigns with real-time CTR tracking.</p>
        </div>
        <a href="{{ route('user.ads.create') }}" class="mt-4 sm:mt-0 bg-primary text-white px-5 py-2.5 rounded-lg font-semibold text-sm flex items-center gap-2 hover:bg-blue-600 transition-colors duration-200">
            <span class="material-symbols-outlined text-base">add</span>
            <span>Create New Campaign</span>
        </a>
    </div>

    @if (session()->has('success'))
        <div class="mb-5 p-3.5 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-800 dark:text-emerald-300">
            {{ session('success') }}
        </div>
    @endif
    @if (session()->has('error'))
        <div class="mb-5 p-3.5 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-sm text-red-800 dark:text-red-300">
            {{ session('error') }}
        </div>
    @endif

    <div class="flex flex-col md:flex-row gap-4 mb-6">
        <div class="relative flex-grow">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-text-light dark:text-text-dark text-lg">search</span>
            <input wire:model.live.debounce.300ms="search" class="w-full pl-10 pr-4 py-2.5 bg-background-light dark:bg-background-dark border border-border-light dark:border-border-dark rounded-lg text-sm placeholder:text-text-light placeholder:dark:text-text-dark focus:ring-2 focus:ring-primary focus:border-primary text-heading-light dark:text-heading-dark" placeholder="Search by campaign name..." type="text"/>
        </div>
        <div class="flex gap-2 flex-wrap">
            <select wire:model.live="status" class="bg-background-light dark:bg-background-dark border border-border-light dark:border-border-dark rounded-lg text-sm text-text-light dark:text-text-dark focus:ring-2 focus:ring-primary focus:border-primary py-2.5">
                <option value="">Status: All</option>
                <option value="active">Running</option>
                <option value="paused">Paused / Completed</option>
                <option value="pending">Pending Approval</option>
                <option value="rejected">Rejected</option>
                <option value="unpaid">Unpaid / Pending Payment</option>
            </select>
            <select wire:model.live="type" class="bg-background-light dark:bg-background-dark border border-border-light dark:border-border-dark rounded-lg text-sm text-text-light dark:text-text-dark focus:ring-2 focus:ring-primary focus:border-primary py-2.5">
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
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider">Campaign</th>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider">Payment</th>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider">Approval</th>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider">Delivery</th>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider">Impressions / CTR</th>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider">Clicks / Goal</th>
                <th class="p-4 text-xs font-semibold uppercase text-text-light dark:text-text-dark tracking-wider text-right">Actions</th>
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
                        $isScheduled = $campaign->start_date && $campaign->start_date->copy()->startOfDay()->isFuture();
                        $paidDisplay = (float) (data_get($campaign->targeting_rules, 'paid_amount') ?? $campaign->budget ?? 0);
                        $refundableAmount = $campaign->calculateProratedRefundAmount();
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
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">Paid (${{ number_format($paidDisplay, 2) }})</span>
                            @elseif ($payment === 'pending' && $campaign->payment_provider === 'bank_transfer')
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">Wire Pending (${{ number_format($paidDisplay, 2) }})</span>
                            @elseif ($payment === 'refunded' || !empty(data_get($campaign->targeting_rules, 'refunded_at')))
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300">Refunded</span>
                            @elseif ($payment === 'failed')
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300">Failed (${{ number_format($paidDisplay, 2) }})</span>
                            @else
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">Unpaid (${{ number_format($paidDisplay, 2) }})</span>
                            @endif
                        </td>
                        <td class="p-4 text-sm">
                            @if ($approval === 'approved')
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300">Approved</span>
                            @elseif ($approval === 'rejected')
                                <div>
                                    <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300">Rejected</span>
                                    @if ($campaign->rejection_reason)
                                        <p class="text-xs text-red-500 mt-1 max-w-[200px] truncate" title="{{ $campaign->rejection_reason }}">{{ $campaign->rejection_reason }}</p>
                                    @endif
                                </div>
                            @else
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300">Pending Review</span>
                            @endif
                        </td>
                        <td class="p-4 whitespace-nowrap text-sm">
                            @if ($isDepleted)
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">Completed</span>
                            @elseif ($campaign->is_active && $approval === 'approved' && $payment === 'paid' && $isScheduled)
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-cyan-100 text-cyan-800 dark:bg-cyan-900/40 dark:text-cyan-300">Scheduled ({{ $campaign->start_date->format('M d') }})</span>
                            @elseif ($campaign->is_active && $approval === 'approved' && $payment === 'paid')
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300">Running</span>
                            @else
                                <span class="px-2.5 py-0.5 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">Paused</span>
                            @endif
                        </td>
                        <td class="p-4 whitespace-nowrap text-sm text-text-light dark:text-text-dark">
                            <div class="font-medium">{{ number_format((int) $campaign->total_impressions) }}</div>
                            <div class="text-xs text-slate-500 dark:text-slate-400">CTR: {{ number_format($campaign->ctr, 2) }}%</div>
                        </td>
                        <td class="p-4 whitespace-nowrap text-sm text-text-light dark:text-text-dark">
                            <div class="font-medium">{{ number_format((int) $campaign->total_clicks) }} @if($desired > 0) / {{ number_format($desired) }} @endif</div>
                            @if($desired > 0)
                                <div class="w-24 bg-gray-200 dark:bg-gray-700 rounded-full h-1.5 mt-1">
                                    <div class="bg-primary h-1.5 rounded-full" style="width: {{ $progress }}%"></div>
                                </div>
                            @endif
                        </td>
                        <td class="p-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                            @if(in_array($payment, ['unpaid', 'failed'], true))
                                <button type="button" wire:click="payWithBalance({{ $campaign->id }})" class="text-xs px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-500 text-white font-semibold" title="Pay from your account balance">
                                    Pay Balance
                                </button>
                                @if($isCryptoConfigured ?? false)
                                    <button type="button" wire:click="retryCryptoPayment({{ $campaign->id }})" class="text-xs px-2.5 py-1 rounded border border-orange-500 text-orange-600 dark:text-orange-400 hover:bg-orange-50 dark:hover:bg-orange-900/20">
                                        Crypto
                                    </button>
                                @endif
                                @if($isCardConfigured ?? false)
                                    <button type="button" wire:click="retryCardPayment({{ $campaign->id }})" class="text-xs px-2.5 py-1 rounded border border-indigo-500 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-900/20">
                                        Card
                                    </button>
                                @endif
                            @endif
                            @if($approval === 'approved' && $payment === 'paid' && !$isDepleted)
                                <button type="button" wire:click="toggleActive({{ $campaign->id }})" class="text-xs px-2.5 py-1 rounded border {{ $campaign->is_active ? 'border-amber-500 text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/20' : 'border-emerald-500 text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-900/20' }}">
                                    {{ $campaign->is_active ? 'Pause' : 'Resume' }}
                                </button>
                            @endif
                            <a href="{{ route('user.ads.edit', $campaign) }}" class="text-primary hover:underline">Edit</a>
                            <button type="button"
                                wire:click="deleteCampaign({{ $campaign->id }})"
                                wire:confirm="{{ $refundableAmount > 0 ? 'Delete this campaign? Unused balance ($' . number_format($refundableAmount, 2) . ') will be automatically refunded to your account.' : 'Are you sure you want to permanently delete this campaign?' }}"
                                wire:loading.attr="disabled"
                                class="text-red-600 hover:underline disabled:opacity-50">
                                Delete
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td class="text-center py-12 px-4" colspan="7">
                            <p class="text-text-light dark:text-text-dark">You don't have any campaigns matching your filters.</p>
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
                $paidDisplay = (float) (data_get($campaign->targeting_rules, 'paid_amount') ?? $campaign->budget ?? 0);
                $refundableAmount = $campaign->calculateProratedRefundAmount();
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
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $payment === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ ucfirst($payment) }} (${{ number_format($paidDisplay, 2) }})</span>
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $approval === 'approved' ? 'bg-green-100 text-green-800' : ($approval === 'rejected' ? 'bg-red-100 text-red-800' : 'bg-yellow-100 text-yellow-800') }}">{{ ucfirst($approval) }}</span>
                    </div>
                </div>
                @if($approval === 'rejected' && $campaign->rejection_reason)
                    <p class="text-xs text-red-500 mb-2">Reason: {{ $campaign->rejection_reason }}</p>
                @endif
                <div class="grid grid-cols-3 gap-2 text-xs text-text-light dark:text-text-dark mb-3">
                    <div><span class="font-medium">Impr:</span> {{ number_format((int) $campaign->total_impressions) }}</div>
                    <div><span class="font-medium">Clicks:</span> {{ number_format((int) $campaign->total_clicks) }}{{ $desired > 0 ? '/' . number_format($desired) : '' }}</div>
                    <div><span class="font-medium">CTR:</span> {{ number_format($campaign->ctr, 2) }}%</div>
                </div>
                <div class="flex flex-wrap items-center gap-3 pt-3 border-t border-border-light dark:border-border-dark">
                    @if(in_array($payment, ['unpaid', 'failed'], true))
                        <button type="button" wire:click="payWithBalance({{ $campaign->id }})" class="text-xs font-semibold text-emerald-600 hover:underline">Pay Balance</button>
                        @if($isCryptoConfigured ?? false)
                            <button type="button" wire:click="retryCryptoPayment({{ $campaign->id }})" class="text-xs font-semibold text-orange-600 hover:underline">Pay Crypto</button>
                        @endif
                        @if($isCardConfigured ?? false)
                            <button type="button" wire:click="retryCardPayment({{ $campaign->id }})" class="text-xs font-semibold text-indigo-600 hover:underline">Pay Card</button>
                        @endif
                    @endif
                    @if($approval === 'approved' && $payment === 'paid' && !$isDepleted)
                        <button type="button" wire:click="toggleActive({{ $campaign->id }})" class="text-xs font-semibold {{ $campaign->is_active ? 'text-amber-600' : 'text-emerald-600' }} hover:underline">
                            {{ $campaign->is_active ? 'Pause' : 'Resume' }}
                        </button>
                    @endif
                    <a href="{{ route('user.ads.edit', $campaign) }}" class="text-xs font-semibold text-primary hover:underline">Edit</a>
                    <button type="button"
                        wire:click="deleteCampaign({{ $campaign->id }})"
                        wire:confirm="{{ $refundableAmount > 0 ? 'Delete this campaign? Unused balance ($' . number_format($refundableAmount, 2) . ') will be refunded.' : 'Delete this campaign permanently?' }}"
                        class="text-xs font-semibold text-red-600 dark:text-red-500 hover:underline">
                        Delete
                    </button>
                </div>
            </div>
        @empty
            <div class="border border-border-light dark:border-border-dark rounded-lg p-8 text-center">
                <p class="text-sm text-text-light dark:text-text-dark">You don't have any campaigns matching your filters.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4">
        {{ $adCampaigns->links() }}
    </div>
</div>
