<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\TeamInvite;
use Illuminate\Support\Facades\Auth;

class TeamManager extends Component
{
    public ?Team $myTeam = null;
    public ?TeamMember $myMembership = null;
    public $teams = [];
    public $pendingInvites = [];
    
    public bool $showCreateModal = false;
    public bool $showJoinModal = false;
    
    public string $newTeamName = '';
    public string $newTeamDescription = '';
    public bool $newTeamIsPublic = true;
    
    public string $searchQuery = '';

    protected $rules = [
        'newTeamName' => 'required|min:3|max:50|unique:teams,name',
        'newTeamDescription' => 'max:500',
    ];

    public function mount()
    {
        $this->loadData();
    }

    public function loadData()
    {
        $userId = Auth::id();
        
        // Check if user is in a team
        $this->myMembership = TeamMember::where('user_id', $userId)->with('team')->first();
        $this->myTeam = $this->myMembership?->team;
        
        // Get pending invites
        $this->pendingInvites = TeamInvite::getPendingForUser($userId)->toArray();
        
        // Get public teams for browsing
        if (!$this->myTeam) {
            $this->teams = Team::where('is_public', true)
                ->where('is_active', true)
                ->where('member_count', '<', 20)
                ->orderBy('weekly_points', 'desc')
                ->limit(20)
                ->get()
                ->toArray();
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

        $created = \Illuminate\Support\Facades\DB::transaction(function () use ($user, $creationCost) {
            $locked = \App\Models\User::where('id', $user->id)->lockForUpdate()->first();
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

        $this->showCreateModal = false;
        $this->reset(['newTeamName', 'newTeamDescription', 'newTeamIsPublic']);
        $this->loadData();

        session()->flash('success', 'Team created successfully!');
        $this->dispatch('team-created');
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
            return;
        }

        TeamMember::firstOrCreate(
            ['user_id' => Auth::id()],
            ['team_id' => $teamId, 'role' => 'member']
        );

        $team->updateMemberCount();

        $this->loadData();
        session()->flash('success', 'Joined team "' . $team->name . '"!');
        $this->dispatch('team-joined');
    }

    public function leaveTeam()
    {
        if (!$this->myMembership || !$this->myTeam) {
            return;
        }
        
        // Leader cannot leave, must transfer leadership first
        if ($this->myMembership->role === 'leader') {
            $this->dispatch('cannot-leave-as-leader');
            return;
        }
        
        $team = $this->myTeam;
        $this->myMembership->delete();
        $team->updateMemberCount();
        
        $this->loadData();
        $this->dispatch('team-left');
    }

    public function acceptInvite(int $inviteId)
    {
        $invite = TeamInvite::find($inviteId);
        
        if ($invite && $invite->user_id === Auth::id()) {
            $invite->accept();
            $this->loadData();
        }
    }

    public function rejectInvite(int $inviteId)
    {
        $invite = TeamInvite::find($inviteId);
        
        if ($invite && $invite->user_id === Auth::id()) {
            $invite->reject();
            $this->loadData();
        }
    }

    public function searchTeams()
    {
        if (strlen($this->searchQuery) < 2) {
            $this->loadData();
            return;
        }

        // Escape LIKE wildcards (% and _) to prevent unintended pattern matching
        $escaped = addcslashes($this->searchQuery, '%_');

        $this->teams = Team::where('is_public', true)
            ->where('is_active', true)
            ->where('name', 'like', '%' . $escaped . '%')
            ->orderBy('weekly_points', 'desc')
            ->limit(20)
            ->get()
            ->toArray();
    }

    // Chat properties
    public $chatMessages = [];
    public string $newMessage = '';
    public bool $showChat = false;

    public function toggleChat()
    {
        $this->showChat = !$this->showChat;
        if ($this->showChat && $this->myTeam) {
            $this->loadMessages();
        }
    }

    public function loadMessages()
    {
        if (!$this->myTeam) return;
        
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
        if (!$this->myTeam || empty(trim($this->newMessage))) return;
        
        if (strlen($this->newMessage) > 200) {
            $this->addError('newMessage', 'Message can be at most 200 characters');
            return;
        }

        \App\Models\TeamMessage::create([
            'team_id' => $this->myTeam->id,
            'user_id' => Auth::id(),
            'message' => trim($this->newMessage),
        ]);

        $this->newMessage = '';
        $this->loadMessages();
        
        // Dispatch event for scroll to bottom
        $this->dispatch('message-sent');
    }

    public function render()
    {
        return view('livewire.user.team-manager')
            ->layout('components.user-dashboard-layout');
    }
}

