<?php

namespace App\Livewire\User;

use Livewire\Component;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Auth;
use App\Models\LinkClick;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PerformanceOverview extends Component
{
    public $topCountries = [];
    public $goalProgress = 0;
    public $currentEarnings = 0;
    public $totalReferralEarnings = 0;
    public $monthlyGoal = 0;
    public string $selectedMonth = '';

    // Modal State
    public $showGoalModal = false;
    public $newGoal = 100;

    protected $rules = [
        'newGoal' => 'required|numeric|min:1',
    ];

    public function mount()
    {
        $this->selectedMonth = Carbon::now()->format('Y-m');
        $this->loadStats();
    }

    #[On('dateRangeUpdated')]
    public function updateForMonth($month = null): void
    {
        if (is_array($month)) {
            $month = $month['month'] ?? null;
        }

        $this->selectedMonth = (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month))
            ? $month
            : Carbon::now()->format('Y-m');

        $this->loadStats();
    }

    public function loadStats()
    {
        $user = Auth::user();
        $linkIds = $user->links()->pluck('id');

        $validMonth = (is_string($this->selectedMonth) && preg_match('/^\d{4}-\d{2}$/', $this->selectedMonth))
            ? $this->selectedMonth
            : Carbon::now()->format('Y-m');

        $startDate = Carbon::createFromFormat('Y-m', $validMonth)->startOfMonth();
        $endDate = Carbon::createFromFormat('Y-m', $validMonth)->endOfMonth();

        // Top Countries Logic
        $totalViews = LinkClick::whereIn('link_id', $linkIds)
            ->where('is_skipped', false)
            ->whereBetween('link_clicks.created_at', [$startDate, $endDate])
            ->count();

        $this->topCountries = LinkClick::whereIn('link_id', $linkIds)
            ->where('is_skipped', false)
            ->whereBetween('link_clicks.created_at', [$startDate, $endDate])
            ->join('countries', 'link_clicks.country_id', '=', 'countries.id')
            ->select('countries.name', 'countries.iso_code', DB::raw('count(*) as total_clicks'))
            ->groupBy('countries.name', 'countries.iso_code')
            ->orderByDesc('total_clicks')
            ->take(5)
            ->get()
            ->map(function ($item) use ($totalViews) {
                return [
                    'name' => $item->name,
                    'iso_code' => $item->iso_code,
                    'clicks' => $item->total_clicks,
                    'percentage' => $totalViews > 0 ? ($item->total_clicks / $totalViews) * 100 : 0,
                ];
            })
            ->toArray();

        // Goal Logic
        $this->monthlyGoal = $user->monthly_goal ?? 100;

        // Publisher earnings for the selected month (from link_clicks + VIP/Telegram bonuses)
        $publisherEarnings = (float) (LinkClick::whereIn('link_id', $linkIds)
            ->where('is_skipped', false)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('COALESCE(SUM((cpm_rate / 1000) + COALESCE(bonus_amount, 0)), 0) as total')
            ->value('total') ?? 0);

        $this->currentEarnings = $publisherEarnings;
        $this->totalReferralEarnings = $user->referral_earnings ?? 0;
        $this->goalProgress = $this->monthlyGoal > 0
            ? min(($this->currentEarnings / $this->monthlyGoal) * 100, 100)
            : 0;
    }

    public function openGoalModal()
    {
        $this->newGoal = $this->monthlyGoal;
        $this->showGoalModal = true;
    }

    public function closeGoalModal()
    {
        $this->showGoalModal = false;
    }

    public function saveGoal()
    {
        $this->validate();

        $user = Auth::user();
        $user->monthly_goal = $this->newGoal;
        $user->save();

        $this->showGoalModal = false;
        $this->loadStats();

        $message = 'Monthly goal updated successfully!';
        session()->flash('message', $message);
        $this->dispatch('notify', message: $message, type: 'success');
    }

    public function render()
    {
        return view('livewire.user.performance-overview');
    }
}
