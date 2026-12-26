<?php

namespace App\Livewire\User;

use Livewire\Component;
use Carbon\Carbon;
use App\Models\LinkClick;
use Illuminate\Support\Facades\Auth;

class StatsDateFilter extends Component
{
    public $selectedMonth;
    public $months = [];

    public function mount()
    {
        $this->selectedMonth = Carbon::now()->format('Y-m');
        $this->months = $this->getAvailableMonths();
    }

    public function updatedSelectedMonth()
    {
        $this->dispatch('dateRangeUpdated', month: $this->selectedMonth);
    }

    private function getAvailableMonths(): array
    {
        $currentVal = Carbon::now()->format('Y-m');
        $monthsMap = [
            $currentVal => Carbon::now()->format('F Y'),
        ];

        $user = Auth::user();
        if ($user) {
            $linkIds = $user->links()->pluck('id');
            if ($linkIds->isNotEmpty()) {
                $dates = LinkClick::whereIn('link_id', $linkIds)
                    ->selectRaw('MIN(created_at) as min_date, MAX(created_at) as max_date')
                    ->first();

                if ($dates && $dates->min_date) {
                    $cursor = Carbon::parse($dates->min_date)->startOfMonth();
                    $end = Carbon::now()->startOfMonth();
                    while ($cursor->lte($end)) {
                        $val = $cursor->format('Y-m');
                        $monthsMap[$val] = $cursor->format('F Y');
                        $cursor->addMonth();
                    }
                }
            }
        }

        krsort($monthsMap);

        $result = [];
        foreach ($monthsMap as $value => $label) {
            $result[] = ['value' => $value, 'label' => $label];
        }

        return $result;
    }

    public function render()
    {
        return view('livewire.user.stats-date-filter');
    }
}
