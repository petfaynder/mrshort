<div class="team-manager-container space-y-4">
    @if(session()->has('success'))
        <div class="p-4 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif
    @if(session()->has('error'))
        <div class="p-4 rounded-xl bg-red-500/15 border border-red-500/30 text-red-700 dark:text-red-300 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    @if($myTeam)
        <!-- My Team View -->
        <div class="bg-gradient-to-br from-slate-900 via-blue-950 to-cyan-950 rounded-2xl p-6 border border-blue-500/20 shadow-lg space-y-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    @if($myTeam->logo_path)
                        <img src="{{ Storage::url($myTeam->logo_path) }}" alt="{{ $myTeam->name }}" class="w-16 h-16 rounded-xl object-cover">
                    @else
                        <div class="w-16 h-16 rounded-xl bg-gradient-to-br from-blue-600 to-cyan-600 flex items-center justify-center">
                            <span class="text-3xl">👥</span>
                        </div>
                    @endif
                    <div>
                        <h2 class="text-2xl font-bold text-white">{{ $myTeam->name }}</h2>
                        <p class="text-blue-300 text-sm font-medium">{{ $myMembership->role_label }}</p>
                    </div>
                </div>
                <div class="text-left md:text-right">
                    <div class="text-2xl font-bold text-cyan-400">#{{ $myTeam->weekly_rank }}</div>
                    <div class="text-sm text-gray-400">Weekly Ranking</div>
                </div>
            </div>

            <!-- Team Stats -->
            <div class="grid grid-cols-3 gap-4">
                <div class="bg-gray-800/50 rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-white">{{ $myTeam->member_count }}/20</div>
                    <div class="text-sm text-gray-400">Members</div>
                </div>
                <div class="bg-gray-800/50 rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-cyan-400">{{ number_format($myTeam->weekly_points) }}</div>
                    <div class="text-sm text-gray-400">Weekly Points</div>
                </div>
                <div class="bg-gray-800/50 rounded-xl p-4 text-center">
                    <div class="text-2xl font-bold text-blue-400">{{ number_format($myTeam->total_points) }}</div>
                    <div class="text-sm text-gray-400">Total Points</div>
                </div>
            </div>

            <!-- Description -->
            @if($myTeam->description)
                <div class="bg-gray-800/30 rounded-xl p-4">
                    <p class="text-gray-300 text-sm">{{ $myTeam->description }}</p>
                </div>
            @endif

            <!-- Invite Member Form (Leaders & Officers) -->
            @if($myTeam->canManage(auth()->id()))
                <div class="bg-gray-800/50 rounded-xl p-4 border border-gray-700">
                    <h3 class="text-sm font-semibold text-white mb-2 flex items-center gap-2">
                        <span class="material-symbols-outlined text-cyan-400 text-base">person_add</span>
                        Invite Publisher to Team
                    </h3>
                    <form wire:submit="inviteUser" class="flex flex-col sm:flex-row gap-2">
                        <input
                            type="text"
                            wire:model="inviteIdentifier"
                            placeholder="Enter username or email address..."
                            class="flex-1 bg-gray-900/70 border border-gray-600 rounded-lg px-4 py-2 text-white text-sm focus:border-cyan-500 focus:ring-cyan-500"
                        >
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="px-5 py-2 bg-cyan-600 hover:bg-cyan-500 text-white text-sm font-semibold rounded-lg transition disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="inviteUser">Send Invite</span>
                            <span wire:loading wire:target="inviteUser">Sending...</span>
                        </button>
                    </form>
                    @error('inviteIdentifier')
                        <p class="mt-2 text-xs text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <!-- Team Members & Contribution Points Table -->
            <div class="bg-gray-800/50 rounded-xl border border-gray-700 overflow-hidden">
                <div class="px-4 py-3 border-b border-gray-700 flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-white">Team Members & Contribution Points</h3>
                    <span class="text-xs text-gray-400">{{ count($teamMembers) }} / 20</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-900/50 text-xs uppercase text-gray-400">
                            <tr>
                                <th class="px-4 py-2.5">Member</th>
                                <th class="px-4 py-2.5">Role</th>
                                <th class="px-4 py-2.5 text-right">Contribution</th>
                                @if($myTeam->canManage(auth()->id()))
                                    <th class="px-4 py-2.5 text-right">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-700/60">
                            @foreach($teamMembers as $member)
                                <tr class="hover:bg-gray-800/60 transition">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            @if($member->user?->avatar)
                                                <img src="{{ $member->user->avatar }}" alt="" class="w-8 h-8 rounded-full object-cover">
                                            @else
                                                <div class="w-8 h-8 rounded-full bg-blue-600/40 text-blue-200 flex items-center justify-center text-xs font-bold">
                                                    {{ substr($member->user->name ?? 'U', 0, 1) }}
                                                </div>
                                            @endif
                                            <span class="font-medium text-white">
                                                {{ $member->user->name ?? 'Unknown User' }}
                                                @if($member->user_id === auth()->id())
                                                    <span class="text-xs text-cyan-400">(You)</span>
                                                @endif
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                            {{ $member->role === 'leader' ? 'bg-amber-500/20 text-amber-300' : ($member->role === 'officer' ? 'bg-cyan-500/20 text-cyan-300' : 'bg-gray-700 text-gray-300') }}">
                                            {{ $member->role_label }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-cyan-400">
                                        {{ number_format($member->contribution_points) }} pts
                                    </td>
                                    @if($myTeam->canManage(auth()->id()))
                                        <td class="px-4 py-3 text-right">
                                            @if($member->user_id !== auth()->id() && $member->role !== 'leader')
                                                <div class="inline-flex items-center gap-1.5">
                                                    @if($myMembership->role === 'leader')
                                                        @if($member->role === 'member')
                                                            <button
                                                                type="button"
                                                                wire:click="promoteMember({{ $member->id }})"
                                                                class="px-2 py-1 text-xs bg-blue-600/30 hover:bg-blue-600/50 text-blue-300 rounded transition"
                                                                title="Promote to Officer"
                                                            >
                                                                Promote
                                                            </button>
                                                        @elseif($member->role === 'officer')
                                                            <button
                                                                type="button"
                                                                wire:click="demoteMember({{ $member->id }})"
                                                                class="px-2 py-1 text-xs bg-gray-700 hover:bg-gray-600 text-gray-300 rounded transition"
                                                                title="Demote to Member"
                                                            >
                                                                Demote
                                                            </button>
                                                        @endif
                                                    @endif
                                                    @if($myMembership->role === 'leader' || $member->role === 'member')
                                                        <button
                                                            type="button"
                                                            wire:click="kickMember({{ $member->id }})"
                                                            wire:confirm="Remove {{ $member->user->name ?? 'this member' }} from the team?"
                                                            class="px-2 py-1 text-xs bg-red-600/20 hover:bg-red-600/40 text-red-400 rounded transition"
                                                        >
                                                            Kick
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Actions -->
            <div class="flex flex-wrap gap-3">
                <button
                    type="button"
                    wire:click="toggleChat"
                    class="flex-1 px-4 py-3 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition flex items-center justify-center gap-2"
                >
                    <span class="material-symbols-outlined">chat</span>
                    {{ $showChat ? 'Close Chat' : 'Team Chat' }}
                </button>
                @if($myMembership->role !== 'leader')
                    <button
                        type="button"
                        wire:click="leaveTeam"
                        wire:confirm="Are you sure you want to leave the team?"
                        class="px-4 py-3 bg-red-600/20 text-red-400 font-semibold rounded-lg hover:bg-red-600/30 transition"
                    >
                        Leave Team
                    </button>
                @else
                    <button
                        type="button"
                        wire:click="disbandTeam"
                        wire:confirm="Are you sure you want to permanently disband this team? All members will be removed and this cannot be undone."
                        class="px-4 py-3 bg-red-600/20 text-red-400 font-semibold rounded-lg hover:bg-red-600/30 transition"
                    >
                        Disband Team
                    </button>
                @endif
            </div>

            <!-- Chat Panel -->
            @if($showChat)
                <div
                    x-data="{ scrollToBottom() { this.$refs.messages.scrollTop = this.$refs.messages.scrollHeight } }"
                    x-init="scrollToBottom()"
                    @message-sent.window="setTimeout(() => scrollToBottom(), 100)"
                    class="bg-gray-800/50 rounded-xl border border-gray-700 overflow-hidden"
                >
                    <div
                        x-ref="messages"
                        class="h-64 overflow-y-auto p-4 space-y-3"
                    >
                        @forelse($chatMessages as $message)
                            <div class="flex gap-3 {{ $message['user_id'] === auth()->id() ? 'flex-row-reverse' : '' }}">
                                <div class="w-8 h-8 rounded-full bg-blue-600 flex items-center justify-center text-white text-sm font-bold flex-shrink-0">
                                    {{ substr($message['user']['name'] ?? 'U', 0, 1) }}
                                </div>
                                <div class="{{ $message['user_id'] === auth()->id() ? 'bg-blue-600/30' : 'bg-gray-700/50' }} rounded-lg px-3 py-2 max-w-[70%]">
                                    <div class="text-xs text-gray-400 mb-1">
                                        {{ $message['user']['name'] ?? 'User' }}
                                    </div>
                                    <div class="text-white text-sm">{{ $message['message'] }}</div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-gray-500 py-8">
                                No messages yet. Be the first to send one!
                            </div>
                        @endforelse
                    </div>

                    <form wire:submit="sendMessage" class="border-t border-gray-700 p-3 flex gap-2">
                        <input
                            type="text"
                            wire:model="newMessage"
                            placeholder="Type your message..."
                            maxlength="200"
                            class="flex-1 bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 text-white text-sm focus:border-blue-500 focus:ring-blue-500"
                        >
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition disabled:opacity-50"
                        >
                            <span class="material-symbols-outlined" style="font-size: 18px;">send</span>
                        </button>
                    </form>
                    @error('newMessage')
                        <div class="px-3 pb-2 text-red-400 text-xs">{{ $message }}</div>
                    @enderror
                </div>
            @endif
        </div>
    @else
        <!-- No Team View -->
        <div class="space-y-6">
            <!-- Pending Invites -->
            @if(count($pendingInvites) > 0)
                <div class="bg-amber-50 dark:bg-amber-900/30 rounded-xl p-4 border border-amber-300 dark:border-amber-500/20">
                    <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-3">Pending Invites</h3>
                    <div class="space-y-2">
                        @foreach($pendingInvites as $invite)
                            <div class="flex items-center justify-between bg-white dark:bg-gray-800/70 rounded-lg p-3 border border-slate-200 dark:border-transparent">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-amber-500/20 flex items-center justify-center">
                                        <span class="text-xl">👥</span>
                                    </div>
                                    <div>
                                        <div class="text-slate-900 dark:text-white font-medium">{{ $invite['team']['name'] ?? 'Team' }}</div>
                                        <div class="text-xs text-slate-500 dark:text-gray-400">Invited by {{ $invite['invited_by']['name'] ?? 'Team Admin' }}</div>
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <button wire:click="acceptInvite({{ $invite['id'] }})" class="p-2 bg-green-600 text-white rounded-lg hover:bg-green-700" title="Accept">
                                        <span class="material-symbols-outlined text-sm">check</span>
                                    </button>
                                    <button wire:click="rejectInvite({{ $invite['id'] }})" class="p-2 bg-red-600 text-white rounded-lg hover:bg-red-700" title="Decline">
                                        <span class="material-symbols-outlined text-sm">close</span>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Create / Search Banner -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <button
                    type="button"
                    wire:click="$set('showCreateModal', true)"
                    class="bg-gradient-to-br from-blue-600 to-cyan-600 rounded-xl p-6 text-center hover:from-blue-700 hover:to-cyan-700 transition shadow-md"
                >
                    <span class="text-4xl block mb-2">🏰</span>
                    <div class="text-white font-bold text-lg">Create Team</div>
                    <div class="text-blue-100 text-sm">1,000 Points</div>
                </button>
                <div class="bg-white dark:bg-slate-800 rounded-xl p-6 border border-slate-200 dark:border-slate-700 flex flex-col justify-center">
                    <label class="text-sm font-bold text-slate-900 dark:text-white mb-2 flex items-center gap-2">
                        <span>🔍</span> Find a Public Team
                    </label>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="searchQuery"
                        placeholder="Search teams by name..."
                        class="w-full bg-slate-100 dark:bg-gray-700 border border-slate-300 dark:border-gray-600 rounded-lg px-4 py-2 text-slate-900 dark:text-white text-sm focus:border-blue-500 focus:ring-blue-500"
                    >
                </div>
            </div>

            <!-- Open Teams -->
            <div class="bg-white dark:bg-slate-800 rounded-xl p-4 border border-slate-200 dark:border-slate-700 shadow-sm">
                <h3 class="text-lg font-semibold text-slate-900 dark:text-white mb-4">Open Teams</h3>
                <div class="space-y-2">
                    @forelse($teams as $index => $team)
                        <div class="flex items-center justify-between bg-slate-50 dark:bg-gray-700/50 rounded-lg p-3 hover:bg-slate-100 dark:hover:bg-gray-700 transition border border-slate-200/70 dark:border-transparent">
                            <div class="flex items-center gap-3">
                                <span class="w-8 text-center font-bold {{ $index < 3 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-gray-500' }}">
                                    {{ $index + 1 }}
                                </span>
                                <div>
                                    <div class="text-slate-900 dark:text-white font-medium">{{ $team['name'] }}</div>
                                    <div class="text-xs text-slate-500 dark:text-gray-400">{{ $team['member_count'] }}/20 members</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-4">
                                <div class="text-right hidden sm:block">
                                    <div class="text-cyan-600 dark:text-cyan-400 font-semibold">{{ number_format($team['weekly_points']) }}</div>
                                    <div class="text-xs text-slate-500 dark:text-gray-400">weekly pts</div>
                                </div>
                                <button
                                    type="button"
                                    wire:click="joinTeam({{ $team['id'] }})"
                                    wire:loading.attr="disabled"
                                    class="px-3 py-1.5 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 transition disabled:opacity-50"
                                >
                                    Join
                                </button>
                            </div>
                        </div>
                    @empty
                        <p class="text-slate-500 dark:text-gray-400 text-center py-4">No matching open teams found.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Create Team Modal -->
        @if($showCreateModal)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm" wire:click.self="$set('showCreateModal', false)">
                <div class="bg-gray-800 rounded-2xl p-6 max-w-md w-full mx-4 border border-blue-500/30">
                    <h3 class="text-xl font-bold text-white mb-4">Create Team</h3>

                    <form wire:submit="createTeam" class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Team Name</label>
                            <input
                                type="text"
                                wire:model="newTeamName"
                                class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 text-white focus:border-blue-500 focus:ring-blue-500"
                                placeholder="Enter team name..."
                            >
                            @error('newTeamName') <span class="text-red-400 text-sm">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-300 mb-1">Description (Optional)</label>
                            <textarea
                                wire:model="newTeamDescription"
                                rows="3"
                                class="w-full bg-gray-700 border border-gray-600 rounded-lg px-4 py-2 text-white focus:border-blue-500 focus:ring-blue-500"
                                placeholder="Describe your team..."
                            ></textarea>
                        </div>

                        <div class="flex items-center gap-3">
                            <input type="checkbox" wire:model="newTeamIsPublic" id="isPublic" class="rounded bg-gray-700 border-gray-600 text-blue-600 focus:ring-blue-500">
                            <label for="isPublic" class="text-gray-300">Public (anyone can join)</label>
                        </div>

                        <div class="bg-amber-900/30 rounded-lg p-3 text-amber-300 text-sm">
                            ⚠️ Creating a team requires 1,000 points
                        </div>

                        <div class="flex gap-3">
                            <button type="button" wire:click="$set('showCreateModal', false)" class="flex-1 px-4 py-2 bg-gray-700 text-gray-300 rounded-lg hover:bg-gray-600 transition">
                                Cancel
                            </button>
                            <button type="submit" wire:loading.attr="disabled" class="flex-1 px-4 py-2 bg-blue-600 text-white font-semibold rounded-lg hover:bg-blue-700 transition disabled:opacity-50">
                                <span wire:loading.remove wire:target="createTeam">Create (1,000 Points)</span>
                                <span wire:loading wire:target="createTeam">Creating...</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
</div>
