<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamInvite;
use App\Models\TeamMessage;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TeamManager extends Component
{
    public ?Team $myTeam = null;
    public ?TeamMember $myMembership = null;
    public $teamMembers = [];
    public $teams = [];
    public $pendingInvites = [];

    public bool $showCreateModal = false;
    public bool $showJoinModal = false;

    public string $newTeamName = '';
    public string $newTeamDescription = '';
    public bool $newTeamIsPublic = true;

    public string $searchQuery = '';
    public string $inviteIdentifier = '';

    // Chat properties
    public $chatMessages = [];
    public string $newMessage = '';
    public bool $showChat = false;

    protected $rules = [
        'newTeamName' => 'required|min:3|max:50|unique:teams,name',
        'newTeamDescription' => 'max:500',
    ];

    public function mount()
    {
        $this->loadData();
    }

    public function updatedSearchQuery()
    {
        $this->searchTeams();
    }

    public function loadData()
    {
        $userId = Auth::id();

        $this->myMembership = TeamMember::where('user_id', $userId)->with('team')->first();
        $this->myTeam = $this->myMembership?->team;

        if ($this->myTeam) {
            $this->teamMembers = $this->myTeam->members()
                ->with('user:id,name,email,avatar')
                ->orderByRaw("CASE role WHEN 'leader' THEN 1 WHEN 'officer' THEN 2 ELSE 3 END")
                ->orderByDesc('contribution_points')
                ->get();
        } else {
            $this->teamMembers = collect();
        }

        $this->pendingInvites = TeamInvite::getPendingForUser($userId)->toArray();

        if (!$this->myTeam) {
            if (strlen(trim($this->searchQuery)) >= 2) {
                $this->searchTeams();
            } else {
                $this->teams = Team::where('is_public', true)
                    ->where('is_active', true)
                    ->where('member_count', '<', 20)
                    ->orderBy('weekly_points', 'desc')
                    ->limit(20)
                    ->get()
                    ->toArray();
            }
        }
    }

    public function createTeam()
    {
        $this->validate();

        $user = Auth::user();
        $creationCost = 1000;

        if (TeamMember::where('user_id', $user->id)->exists()) {
            $this->addError('newTeamName', 'You are already a member of a team.');
            return;
        }

        if ($user->gamification_points < $creationCost) {
            $this->addError('newTeamName', 'At least ' . $creationCost . ' points are required to create a team.');
            return;
        }

        $created = DB::transaction(function () use ($user, $creationCost) {
            $locked = User::where('id', $user->id)->lockForUpdate()->first();
            if (!$locked || $locked->gamification_points < $creationCost) {
                return false;
            }
            if (TeamMember::where('user_id', $user->id)->exists()) {
                return false;
            }

            $locked->decrement('gamification_points', $creationCost);

            $team = Team::create([
                'name' => $this->newTeamName,
                'description' => $this->newTeamDescription,
                'leader_id' => $user->id,
                'is_public' => $this->newTeamIsPublic,
                'is_active' => true,
                'member_count' => 1,
            ]);

            TeamMember::create([
                'team_id' => $team->id,
                'user_id' => $user->id,
                'role' => 'leader',
            ]);

            $team->updateMemberCount();
            return true;
        });

        if (!$created) {
            $this->addError('newTeamName', 'Unable to create team. Please verify your points balance.');
            return;
        }

        Auth::user()?->refresh();
        $this->showCreateModal = false;
        $this->reset(['newTeamName', 'newTeamDescription', 'newTeamIsPublic']);
        $this->loadData();

        $msg = 'Team created successfully!';
        session()->flash('success', $msg);
        $this->dispatch('team-created');
        $this->dispatch('notify', message: $msg, type: 'success');
    }

    public function joinTeam(int $teamId)
    {
        if (TeamMember::where('user_id', Auth::id())->exists()) {
            return;
        }

        $team = Team::where('id', $teamId)
            ->where('is_public', true)
            ->where('is_active', true)
            ->first();

        if (!$team || $team->member_count >= 20) {
            $this->dispatch('notify', message: 'This team is full or unavailable.', type: 'error');
            return;
        }

        TeamMember::firstOrCreate(
            ['user_id' => Auth::id()],
            ['team_id' => $teamId, 'role' => 'member']
        );

        $team->updateMemberCount();

        $this->loadData();
        $msg = 'Joined team "' . $team->name . '"!';
        session()->flash('success', $msg);
        $this->dispatch('team-joined');
        $this->dispatch('notify', message: $msg, type: 'success');
    }

    public function inviteUser()
    {
        if (!$this->myTeam || !$this->myTeam->canManage(Auth::id())) {
            $this->dispatch('notify', message: 'You do not have permission to invite members.', type: 'error');
            return;
        }

        if ($this->myTeam->member_count >= 20) {
            $msg = 'Your team has reached the maximum capacity of 20 members.';
            $this->addError('inviteIdentifier', $msg);
            $this->dispatch('notify', message: $msg, type: 'warning');
            return;
        }

        $identifier = trim($this->inviteIdentifier);
        if ($identifier === '') {
            $this->addError('inviteIdentifier', 'Please enter a username or email address.');
            return;
        }

        $hasUsername = Schema::hasColumn('users', 'username');
        $targetUser = User::where('email', $identifier)
            ->orWhere('name', $identifier)
            ->when($hasUsername, fn ($q) => $q->orWhere('username', $identifier))
            ->first();

        if (!$targetUser) {
            $msg = 'No user found matching "' . $identifier . '".';
            $this->addError('inviteIdentifier', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
            return;
        }

        if (TeamMember::where('user_id', $targetUser->id)->exists()) {
            $msg = $targetUser->name . ' is already a member of a team.';
            $this->addError('inviteIdentifier', $msg);
            $this->dispatch('notify', message: $msg, type: 'warning');
            return;
        }

        $hasStatus = Schema::hasColumn('team_invites', 'status');
        $existingInvite = TeamInvite::where('team_id', $this->myTeam->id)
            ->where('user_id', $targetUser->id)
            ->when($hasStatus, fn ($q) => $q->where('status', 'pending'))
            ->exists();

        if ($existingInvite) {
            $msg = 'A pending invitation has already been sent to ' . $targetUser->name . '.';
            $this->addError('inviteIdentifier', $msg);
            $this->dispatch('notify', message: $msg, type: 'warning');
            return;
        }

        $inviteData = [
            'team_id' => $this->myTeam->id,
            'user_id' => $targetUser->id,
        ];
        if (Schema::hasColumn('team_invites', 'invited_by')) {
            $inviteData['invited_by'] = Auth::id();
        }
        if ($hasStatus) {
            $inviteData['status'] = 'pending';
        }
        if (Schema::hasColumn('team_invites', 'expires_at')) {
            $inviteData['expires_at'] = now()->addDays(7);
        }

        TeamInvite::create($inviteData);

        $this->inviteIdentifier = '';
        $this->resetErrorBag('inviteIdentifier');

        $msg = 'Invitation sent to ' . $targetUser->name . '!';
        session()->flash('success', $msg);
        $this->dispatch('notify', message: $msg, type: 'success');
    }

    public function kickMember(int $memberId)
    {
        if (!$this->myTeam || !$this->myMembership || !$this->myTeam->canManage(Auth::id())) {
            return;
        }

        $target = TeamMember::where('id', $memberId)
            ->where('team_id', $this->myTeam->id)
            ->with('user')
            ->first();

        if (!$target || $target->user_id === Auth::id() || $target->role === 'leader') {
            return;
        }

        // Officers can only kick regular members; only leader can kick officers
        if ($this->myMembership->role === 'officer' && $target->role !== 'member') {
            $this->dispatch('notify', message: 'Only the Team Leader can remove an Officer.', type: 'warning');
            return;
        }

        $targetName = $target->user?->name ?? 'Member';
        $target->delete();
        $this->myTeam->updateMemberCount();
        $this->loadData();

        $msg = $targetName . ' was removed from the team.';
        session()->flash('success', $msg);
        $this->dispatch('notify', message: $msg, type: 'success');
    }

    public function promoteMember(int $memberId)
    {
        if (!$this->myTeam || !$this->myTeam->isLeader(Auth::id())) {
            return;
        }

        $target = TeamMember::where('id', $memberId)
            ->where('team_id', $this->myTeam->id)
            ->with('user')
            ->first();

        if ($target && $target->promote()) {
            $this->loadData();
            $this->dispatch('notify', message: ($target->user?->name ?? 'Member') . ' promoted to Officer!', type: 'success');
        }
    }

    public function demoteMember(int $memberId)
    {
        if (!$this->myTeam || !$this->myTeam->isLeader(Auth::id())) {
            return;
        }

        $target = TeamMember::where('id', $memberId)
            ->where('team_id', $this->myTeam->id)
            ->with('user')
            ->first();

        if ($target && $target->demote()) {
            $this->loadData();
            $this->dispatch('notify', message: ($target->user?->name ?? 'Officer') . ' demoted to Member.', type: 'success');
        }
    }

    public function disbandTeam()
    {
        if (!$this->myTeam || !$this->myTeam->isLeader(Auth::id())) {
            $this->dispatch('notify', message: 'Only the Team Leader can disband the team.', type: 'error');
            return;
        }

        $teamId = $this->myTeam->id;
        $teamName = $this->myTeam->name;

        DB::transaction(function () use ($teamId) {
            TeamMember::where('team_id', $teamId)->delete();
            TeamInvite::where('team_id', $teamId)->delete();
            TeamMessage::where('team_id', $teamId)->delete();
            Team::where('id', $teamId)->delete();
        });

        $this->myTeam = null;
        $this->myMembership = null;
        $this->showChat = false;
        $this->loadData();

        $msg = 'Team "' . $teamName . '" has been disbanded.';
        session()->flash('success', $msg);
        $this->dispatch('notify', message: $msg, type: 'success');
    }

    public function leaveTeam()
    {
        if (!$this->myMembership || !$this->myTeam) {
            return;
        }

        if ($this->myMembership->role === 'leader') {
            $this->dispatch('cannot-leave-as-leader');
            $this->dispatch('notify', message: 'Leaders cannot leave directly. Please disband the team instead.', type: 'warning');
            return;
        }

        $team = $this->myTeam;
        $this->myMembership->delete();
        $team->updateMemberCount();

        $this->loadData();
        $msg = 'You have left the team.';
        session()->flash('success', $msg);
        $this->dispatch('team-left');
        $this->dispatch('notify', message: $msg, type: 'success');
    }

    public function acceptInvite(int $inviteId)
    {
        if (TeamMember::where('user_id', Auth::id())->exists()) {
            $this->dispatch('notify', message: 'You are already in a team.', type: 'warning');
            return;
        }

        $invite = TeamInvite::with('team')->find($inviteId);

        if ($invite && $invite->user_id === Auth::id()) {
            if (!$invite->team || !$invite->team->is_active || $invite->team->member_count >= 20) {
                $this->dispatch('notify', message: 'This team is full or no longer active.', type: 'error');
                $invite->reject();
                $this->loadData();
                return;
            }
            $invite->accept();
            $this->loadData();
            $this->dispatch('notify', message: 'Joined team "' . $invite->team->name . '"!', type: 'success');
        }
    }

    public function rejectInvite(int $inviteId)
    {
        $invite = TeamInvite::find($inviteId);

        if ($invite && $invite->user_id === Auth::id()) {
            $invite->reject();
            $this->loadData();
            $this->dispatch('notify', message: 'Invitation declined.', type: 'info');
        }
    }

    public function searchTeams()
    {
        $trimmed = trim($this->searchQuery);
        if (strlen($trimmed) < 2) {
            $this->teams = Team::where('is_public', true)
                ->where('is_active', true)
                ->where('member_count', '<', 20)
                ->orderBy('weekly_points', 'desc')
                ->limit(20)
                ->get()
                ->toArray();
            return;
        }

        $escaped = addcslashes($trimmed, '%_');

        $this->teams = Team::where('is_public', true)
            ->where('is_active', true)
            ->where('member_count', '<', 20)
            ->where('name', 'like', '%' . $escaped . '%')
            ->orderBy('weekly_points', 'desc')
            ->limit(20)
            ->get()
            ->toArray();
    }

    public function toggleChat()
    {
        $this->showChat = !$this->showChat;
        if ($this->showChat && $this->myTeam) {
            $this->loadMessages();
        }
    }

    public function loadMessages()
    {
        if (!$this->myTeam) {
            return;
        }

        $this->chatMessages = $this->myTeam->messages()
            ->with('user:id,name,avatar')
            ->latest()
            ->limit(50)
            ->get()
            ->reverse()
            ->values()
            ->toArray();
    }

    public function sendMessage()
    {
        if (!$this->myTeam || empty(trim($this->newMessage))) {
            return;
        }

        if (strlen($this->newMessage) > 200) {
            $this->addError('newMessage', 'Message can be at most 200 characters.');
            return;
        }

        TeamMessage::create([
            'team_id' => $this->myTeam->id,
            'user_id' => Auth::id(),
            'message' => trim($this->newMessage),
        ]);

        $this->newMessage = '';
        $this->loadMessages();

        $this->dispatch('message-sent');
    }

    public function render()
    {
        return view('livewire.user.team-manager')
            ->layout('components.user-dashboard-layout');
    }
}

