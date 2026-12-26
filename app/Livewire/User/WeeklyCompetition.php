<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\Competition;
use App\Services\CompetitionService;
use Illuminate\Support\Facades\Auth;

class WeeklyCompetition extends Component
{
    public $activeCompetitions = [];
    public ?int $selectedCompetitionId = null;
    public $competition = null;
    public $leaderboardData = null;
    public $userEntry = null;
    public $userRank = null;

    public function mount()
    {
        $this->loadCompetition();
    }

    public function selectCompetition(int $competitionId)
    {
        $this->selectedCompetitionId = $competitionId;
        $this->loadCompetition();
    }

    public function loadCompetition()
    {
        $active = Competition::getActive();
        $this->activeCompetitions = $active;

        if ($this->selectedCompetitionId) {
            $this->competition = $active->firstWhere('id', $this->selectedCompetitionId);
        }

        if (!$this->competition) {
            $this->competition = $active->firstWhere('type', 'clicks') ?? $active->first();
        }

        $this->selectedCompetitionId = $this->competition?->id;

        if ($this->competition) {
            $competitionService = new CompetitionService();
            $data = $competitionService->getLeaderboardWithUserPosition(
                $this->competition,
                Auth::id(),
                10
            );

            $this->leaderboardData = $data['top_entries'];
            $this->userEntry = $data['user_entry'];
            $this->userRank = $data['user_rank'];
        } else {
            $this->leaderboardData = [];
            $this->userEntry = null;
            $this->userRank = null;
        }
    }

    public function render()
    {
        return view('livewire.user.weekly-competition');
    }
}
