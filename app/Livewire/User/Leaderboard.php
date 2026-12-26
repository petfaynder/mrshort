<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\User;
use Livewire\WithPagination;
use Carbon\Carbon;

class Leaderboard extends Component
{
    use WithPagination;

    protected $layout = 'components.user-dashboard-layout';

    public $topThree;
    public $filter = 'all_time'; // 'all_time', 'monthly', 'weekly'

    protected $queryString = ['filter'];

    public function mount()
    {
        $this->loadLeaderboard();
    }

    public function updatedFilter()
    {
        $this->resetPage();
        $this->loadLeaderboard();
    }

    public function loadLeaderboard()
    {
        $query = User::query()->with('userLevel');

        switch ($this->filter) {
            case 'monthly':
                $query->orderByDesc('monthly_earnings')->orderByDesc('gamification_points');
                break;
            case 'weekly':
                $query->orderByDesc('current_streak')->orderByDesc('gamification_points');
                break;
            case 'all_time':
            default:
                $query->orderByDesc('gamification_points');
                break;
        }

        $this->topThree = (clone $query)->limit(3)->get();
        $topThreeIds = $this->topThree->pluck('id')->toArray();

        return $query->whereNotIn('id', $topThreeIds)->paginate(50);
    }

    public function render()
    {
        return view('livewire.user.leaderboard', [
            'leaderboard' => $this->loadLeaderboard()
        ]);
    }
}