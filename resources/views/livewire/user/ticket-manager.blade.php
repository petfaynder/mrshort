<div x-data="{
        activeAccordion: null,
        showSuccessModal: false,
        isModalOpen: false
    }"
    @ticket-created.window="
        showSuccessModal = true;
        setTimeout(() => showSuccessModal = false, 4000);
    "
    @open-ticket-modal.window="
        isModalOpen = true;
        document.body.style.overflow = 'hidden';
    "
    @keydown.escape.window="
        if (isModalOpen) {
            isModalOpen = false;
            $wire.deselectTicket();
        }
        showSuccessModal = false;
    "
    x-init="
        $watch('isModalOpen', value => {
            if (!value) {
                document.body.style.overflow = 'auto';
            }
        });
    ">

    {{-- Service Status Banner --}}
    <div class="flex items-center gap-3 bg-blue-50 dark:bg-blue-900/40 border border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-300 text-sm rounded-xl p-4 mb-8">
        <span class="material-symbols-outlined flex-shrink-0 text-primary dark:text-blue-400">info</span>
        <div>
            <span class="font-semibold">Service Status:</span> All systems are currently operational. Support team responds within 24 hours.
        </div>
    </div>

    {{-- FAQ Accordion --}}
    <div class="mb-12">
        <h2 class="text-2xl font-bold mb-6 text-slate-900 dark:text-white">Frequently Asked Questions</h2>
        <div class="space-y-4">
            <div class="bg-white dark:bg-card-dark border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs">
                <button type="button" @click="activeAccordion = activeAccordion === 1 ? null : 1" class="flex justify-between items-center w-full p-5 text-left font-semibold text-slate-900 dark:text-white focus:outline-none">
                    <span>How do I create a custom or password-protected short link?</span>
                    <span :class="{'rotate-180': activeAccordion === 1}" class="material-symbols-outlined transform transition-transform text-slate-500">expand_more</span>
                </button>
                <div class="overflow-hidden transition-all max-h-0 duration-300 ease-in-out" x-bind:style="activeAccordion === 1 ? 'max-height: ' + $refs.container1.scrollHeight + 'px' : ''" x-ref="container1">
                    <div class="p-5 border-t border-slate-200 dark:border-slate-700">
                        <p class="text-sm text-slate-600 dark:text-slate-300">Click the "Options" or "Advanced Options" toggle in the Quick Shortener or Manage Links page to set a custom alias, password protection, expiration date, custom domain, or ad monetization template.</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-card-dark border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs">
                <button type="button" @click="activeAccordion = activeAccordion === 2 ? null : 2" class="flex justify-between items-center w-full p-5 text-left font-semibold text-slate-900 dark:text-white focus:outline-none">
                    <span>How can I track detailed analytics for my links?</span>
                    <span :class="{'rotate-180': activeAccordion === 2}" class="material-symbols-outlined transform transition-transform text-slate-500">expand_more</span>
                </button>
                <div class="overflow-hidden transition-all max-h-0 duration-300 ease-in-out" x-bind:style="activeAccordion === 2 ? 'max-height: ' + $refs.container2.scrollHeight + 'px' : ''" x-ref="container2">
                    <div class="p-5 border-t border-slate-200 dark:border-slate-700">
                        <p class="text-sm text-slate-600 dark:text-slate-300">Open "Reports" in the sidebar for combined geographic heatmaps, device/OS/browser breakdowns, and CSV exports, or click "Full Analytics" on any individual link in "Links" to inspect its 14-day click trend and top countries.</p>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-card-dark border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs">
                <button type="button" @click="activeAccordion = activeAccordion === 3 ? null : 3" class="flex justify-between items-center w-full p-5 text-left font-semibold text-slate-900 dark:text-white focus:outline-none">
                    <span>When and how are withdrawals processed?</span>
                    <span :class="{'rotate-180': activeAccordion === 3}" class="material-symbols-outlined transform transition-transform text-slate-500">expand_more</span>
                </button>
                <div class="overflow-hidden transition-all max-h-0 duration-300 ease-in-out" x-bind:style="activeAccordion === 3 ? 'max-height: ' + $refs.container3.scrollHeight + 'px' : ''" x-ref="container3">
                    <div class="p-5 border-t border-slate-200 dark:border-slate-700">
                        <p class="text-sm text-slate-600 dark:text-slate-300">Once your balance reaches the minimum payout threshold, head to "Withdrawals" to request payment via PayPal, Crypto (USDT TRC20/BEP20, BTC, LTC), Bank Transfer, or Papara with 0% platform fees.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Create Support Ticket Form --}}
    <div class="bg-white dark:bg-card-dark border border-slate-200 dark:border-slate-800 rounded-xl p-6 sm:p-8 shadow-xs">
        <h2 class="text-2xl font-bold mb-6 text-slate-900 dark:text-white">Create Support Request</h2>
        <form wire:submit.prevent="createTicket" class="space-y-5">
            <div>
                <label class="block text-sm font-medium mb-1.5 text-slate-700 dark:text-slate-200" for="subject">Subject</label>
                <input wire:model="newTicketSubject" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:border-primary focus:ring focus:ring-primary/30 placeholder:text-slate-400 text-sm" id="subject" name="subject" placeholder="e.g. Question about withdrawal request" type="text"/>
                @error('newTicketSubject') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-medium mb-1.5 text-slate-700 dark:text-slate-200" for="category">Category</label>
                    <select wire:model="newTicketCategory" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:border-primary focus:ring focus:ring-primary/30 text-sm" id="category" name="category">
                        <option value="">Select Category</option>
                        <option value="technical">Technical Issue</option>
                        <option value="payment">Billing & Withdrawals</option>
                        <option value="appeal">Account Appeal</option>
                        <option value="feature_request">Feature Request</option>
                        <option value="general">General Question</option>
                    </select>
                    @error('newTicketCategory') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1.5 text-slate-700 dark:text-slate-200" for="priority">Priority</label>
                    <select wire:model="newTicketPriority" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:border-primary focus:ring focus:ring-primary/30 text-sm" id="priority" name="priority">
                        <option value="">Select Priority</option>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                    @error('newTicketPriority') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1.5 text-slate-700 dark:text-slate-200" for="message">Message</label>
                <textarea wire:model="newTicketMessage" class="block w-full rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:border-primary focus:ring focus:ring-primary/30 placeholder:text-slate-400 text-sm" id="message" name="message" placeholder="Please describe your question or issue in detail..." rows="5"></textarea>
                @error('newTicketMessage') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <div class="pt-2 flex justify-end">
                <button type="submit" wire:loading.attr="disabled" class="inline-flex justify-center rounded-lg bg-primary py-2.5 px-6 text-sm font-bold text-white shadow-xs hover:bg-blue-600 transition-colors disabled:opacity-75 disabled:cursor-not-allowed gap-2 items-center">
                    <span wire:loading.remove wire:target="createTicket">Submit Ticket</span>
                    <span wire:loading wire:target="createTicket" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                    <span wire:loading wire:target="createTicket">Submitting...</span>
                </button>
            </div>
        </form>
    </div>

    {{-- User Support Tickets List --}}
    <div class="mt-12">
        <h2 class="text-2xl font-bold mb-6 text-slate-900 dark:text-white">Your Support Requests</h2>
        <div class="bg-white dark:bg-card-dark border border-slate-200 dark:border-slate-800 rounded-xl shadow-xs overflow-hidden">
            <div class="p-5 border-b border-slate-200 dark:border-slate-700">
                <div class="flex flex-col md:flex-row gap-3">
                    <div class="relative flex-grow">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">search</span>
                        <input wire:model.live.debounce.300ms="search" class="w-full rounded-lg border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 pl-10 text-slate-900 dark:text-white focus:border-primary focus:ring focus:ring-primary/30 placeholder:text-slate-400 text-sm" id="search-request" name="search" placeholder="Search by subject or content..." type="text"/>
                    </div>
                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-3">
                        <select wire:model.live="statusFilter" class="w-full sm:w-auto rounded-lg border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:border-primary focus:ring focus:ring-primary/30 text-sm" id="filter-status" name="status">
                            <option value="all">All Statuses</option>
                            <option value="open">Open</option>
                            <option value="in_progress">In Progress</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                        </select>
                        <select wire:model.live="priorityFilter" class="w-full sm:w-auto rounded-lg border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:border-primary focus:ring focus:ring-primary/30 text-sm" aria-label="Filter by priority">
                            <option value="all">All Priorities</option>
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                        @if($search !== '' || $statusFilter !== 'all' || $priorityFilter !== 'all')
                            <button type="button" wire:click="resetFilters" class="px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 text-xs font-semibold whitespace-nowrap">
                                Reset
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <div class="divide-y divide-slate-200 dark:divide-slate-700">
                @forelse($tickets as $ticket)
                    @php
                        $formattedStatus = ucwords(str_replace('_', ' ', (string) $ticket->status));
                    @endphp
                    <div wire:click="selectTicket({{ $ticket->id }})" class="p-5 sm:p-6 flex items-center justify-between cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors duration-150">
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2.5 mb-2">
                                <span @class([
                                    'w-2.5 h-2.5 rounded-full flex-shrink-0',
                                    'bg-emerald-500' => $ticket->status === 'open',
                                    'bg-amber-400' => $ticket->status === 'in_progress',
                                    'bg-blue-500' => $ticket->status === 'resolved',
                                    'bg-slate-400 dark:bg-slate-500' => $ticket->status === 'closed',
                                    'bg-gray-400' => !in_array($ticket->status, ['open', 'in_progress', 'resolved', 'closed']),
                                ])></span>
                                <h3 class="font-semibold text-slate-900 dark:text-white truncate">#{{ $ticket->id }} — {{ $ticket->subject }}</h3>
                                <span @class([
                                    'px-2.5 py-0.5 rounded-full text-xs font-semibold',
                                    'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300' => $ticket->status === 'open',
                                    'bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300' => $ticket->status === 'in_progress',
                                    'bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300' => $ticket->status === 'resolved',
                                    'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' => $ticket->status === 'closed',
                                ])>{{ $formattedStatus }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-5 gap-y-1 text-xs sm:text-sm text-slate-500 dark:text-slate-400 pl-5">
                                <span>Category: <strong class="font-medium text-slate-700 dark:text-slate-300">{{ ucwords(str_replace('_', ' ', (string) $ticket->category)) }}</strong></span>
                                <span>Priority: <strong class="font-medium text-slate-700 dark:text-slate-300">{{ ucfirst((string) $ticket->priority) }}</strong></span>
                                <span>Updated: {{ $ticket->updated_at->format('M d, Y H:i') }}</span>
                            </div>
                        </div>
                        <span class="material-symbols-outlined text-slate-400 dark:text-slate-500 ml-4 shrink-0">chevron_right</span>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-500 dark:text-slate-400">
                        You have no support requests matching the current filters.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Ticket Detail Modal --}}
    @if($selectedTicket)
    @php
        $modalStatusLabel = ucwords(str_replace('_', ' ', (string) $selectedTicket->status));
        $ticketOwnerAvatar = $selectedTicket->user->avatar
            ?: ('https://ui-avatars.com/api/?name=' . urlencode($selectedTicket->user->name) . '&size=40&background=0D8ABC&color=fff');
    @endphp
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-sm"
         x-cloak
         x-show="isModalOpen"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">
        <div @click.outside="isModalOpen = false; $wire.deselectTicket()"
             class="w-full max-w-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl overflow-hidden">

            {{-- Modal Header --}}
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-800 flex flex-wrap justify-between items-center gap-3 bg-slate-50/70 dark:bg-slate-800/50">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white truncate">Ticket #{{ $selectedTicket->id }}: {{ $selectedTicket->subject }}</h3>
                        <span @class([
                            'px-2.5 py-0.5 rounded-full text-xs font-semibold',
                            'bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300' => $selectedTicket->status === 'open',
                            'bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300' => $selectedTicket->status === 'in_progress',
                            'bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300' => $selectedTicket->status === 'resolved',
                            'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300' => $selectedTicket->status === 'closed',
                        ])>{{ $modalStatusLabel }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if($selectedTicket->status !== 'closed')
                        <button type="button"
                                wire:click="closeTicket"
                                wire:confirm="Close this support ticket?"
                                wire:loading.attr="disabled"
                                class="px-3 py-1.5 rounded-lg border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/50 text-xs font-semibold transition-colors flex items-center gap-1">
                            <span class="material-symbols-outlined !text-sm">check_circle</span>
                            <span>Close Ticket</span>
                        </button>
                    @else
                        <button type="button"
                                wire:click="reopenTicket"
                                wire:loading.attr="disabled"
                                class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors flex items-center gap-1">
                            <span class="material-symbols-outlined !text-sm">refresh</span>
                            <span>Reopen Ticket</span>
                        </button>
                    @endif

                    <button type="button" @click="isModalOpen = false; $wire.deselectTicket()" class="p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white">
                        <span class="material-symbols-outlined">close</span>
                    </button>
                </div>
            </div>

            {{-- Messages Thread --}}
            <div class="p-6 max-h-[58vh] overflow-y-auto space-y-5 text-sm">
                {{-- Initial Message --}}
                <div class="flex items-start gap-3.5">
                    <img alt="User avatar" class="h-9 w-9 rounded-full object-cover flex-shrink-0 ring-2 ring-primary/20" src="{{ $ticketOwnerAvatar }}"/>
                    <div class="flex-1 bg-slate-100 dark:bg-slate-800 p-4 rounded-xl">
                        <div class="flex justify-between items-center mb-1.5 gap-2">
                            <span class="font-semibold text-slate-900 dark:text-white">{{ $selectedTicket->user->name }} (You)</span>
                            <span class="text-xs text-slate-500 dark:text-slate-400">{{ $selectedTicket->created_at->format('d M Y, H:i') }}</span>
                        </div>
                        <p class="text-slate-700 dark:text-slate-200 whitespace-pre-wrap leading-relaxed">{{ $selectedTicket->message }}</p>
                    </div>
                </div>

                {{-- Replies --}}
                @foreach($selectedTicket->replies as $reply)
                    <div class="flex items-start gap-3.5">
                        @if($reply->user && $reply->user->is_admin)
                            <div class="h-9 w-9 rounded-full bg-primary flex items-center justify-center flex-shrink-0">
                                <span class="material-symbols-outlined text-white text-base">support_agent</span>
                            </div>
                            <div class="flex-1 bg-blue-50 dark:bg-blue-950/50 border border-blue-100 dark:border-blue-900/60 p-4 rounded-xl">
                                <div class="flex justify-between items-center mb-1.5 gap-2">
                                    <span class="font-semibold text-blue-900 dark:text-blue-200">{{ $reply->user->name }} (Support Team)</span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ $reply->created_at->format('d M Y, H:i') }}</span>
                                </div>
                                <p class="text-slate-800 dark:text-slate-200 whitespace-pre-wrap leading-relaxed">{{ $reply->message }}</p>
                            </div>
                        @else
                            @php
                                $replyAvatar = ($reply->user && $reply->user->avatar)
                                    ? $reply->user->avatar
                                    : ('https://ui-avatars.com/api/?name=' . urlencode($reply->user->name ?? 'User') . '&size=40&background=0D8ABC&color=fff');
                            @endphp
                            <img alt="User avatar" class="h-9 w-9 rounded-full object-cover flex-shrink-0 ring-2 ring-primary/20" src="{{ $replyAvatar }}"/>
                            <div class="flex-1 bg-slate-100 dark:bg-slate-800 p-4 rounded-xl">
                                <div class="flex justify-between items-center mb-1.5 gap-2">
                                    <span class="font-semibold text-slate-900 dark:text-white">{{ $reply->user->name ?? 'You' }} (You)</span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">{{ $reply->created_at->format('d M Y, H:i') }}</span>
                                </div>
                                <p class="text-slate-700 dark:text-slate-200 whitespace-pre-wrap leading-relaxed">{{ $reply->message }}</p>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Reply Footer / Closed Notice --}}
            @if($selectedTicket->status !== 'closed')
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800/80 border-t border-slate-200 dark:border-slate-800">
                    <form wire:submit.prevent="sendUserReply">
                        <textarea wire:model="userReply" class="block w-full rounded-xl border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white placeholder:text-slate-400 focus:border-primary focus:ring focus:ring-primary/30 text-sm" placeholder="Type your reply..." rows="3"></textarea>
                        @error('userReply') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                        <div class="mt-3 flex justify-end gap-3">
                            <button type="submit" wire:loading.attr="disabled" class="inline-flex justify-center rounded-lg bg-primary py-2 px-6 text-sm font-bold text-white hover:bg-blue-600 transition-colors disabled:opacity-75 gap-2 items-center">
                                <span wire:loading.remove wire:target="sendUserReply">Send Reply</span>
                                <span wire:loading wire:target="sendUserReply" class="material-symbols-outlined text-sm animate-spin">progress_activity</span>
                                <span wire:loading wire:target="sendUserReply">Sending...</span>
                            </button>
                        </div>
                    </form>
                </div>
            @else
                <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800/80 border-t border-slate-200 dark:border-slate-800 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400">This ticket is closed. Need further help with this issue?</p>
                    <button type="button" wire:click="reopenTicket" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors flex items-center gap-1.5">
                        <span class="material-symbols-outlined !text-sm">refresh</span>
                        <span>Reopen Ticket</span>
                    </button>
                </div>
            @endif
        </div>
    </div>
    @endif

    {{-- Success Modal --}}
    <div x-cloak
         x-show="showSuccessModal"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm">
        <div @click.outside="showSuccessModal = false" class="w-full max-w-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl p-8 text-center">
            <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-emerald-500">
                <span class="material-symbols-outlined text-white">check</span>
            </div>
            <h3 class="text-lg font-bold text-slate-900 dark:text-white mt-5">Ticket Submitted!</h3>
            <p class="text-sm text-slate-600 dark:text-slate-400 mt-2">
                Your support request has been created successfully. Our team will reply shortly.
            </p>
            <div class="mt-5">
                <button type="button" @click="showSuccessModal = false" class="inline-flex justify-center rounded-lg bg-primary py-2 px-6 text-sm font-bold text-white hover:bg-blue-600 transition-colors">
                    Close
                </button>
            </div>
        </div>
    </div>

    {{-- Toast Notifications inside single Livewire 3 root --}}
    @if (session()->has('message'))
        <x-toast-notification type="success">{{ session('message') }}</x-toast-notification>
    @endif
    @if (session()->has('error'))
        <x-toast-notification type="error">{{ session('error') }}</x-toast-notification>
    @endif
</div>
