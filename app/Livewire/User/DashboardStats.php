<?php

namespace App\Livewire\User;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use App\Models\LinkClick;
use App\Models\ReferralTransaction;
use Carbon\Carbon;

class DashboardStats extends Component
{
    public $totalViews = 0;
    public $paidViews = 0;
    public $publisherEarnings = 0;
    public $averageCpm = 0;
    public $referralEarnings = 0;

    protected $listeners = ['dateRangeUpdated' => 'loadStatsForMonth'];

    public function mount()
    {
        $this->loadStatsForMonth(Carbon::now()->format('Y-m'));
    }

    public function loadStatsForMonth($month = null)
    {
        if (is_array($month)) {
            $month = $month['month'] ?? Carbon::now()->format('Y-m');
        }
        $month = (is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month))
            ? $month
            : Carbon::now()->format('Y-m');

        $user = Auth::user()->fresh();
        $linkIds = $user->links()->pluck('id');

        $startDate = Carbon::parse($month)->startOfMonth();
        $endDate   = Carbon::parse($month)->endOfMonth();

        $stats = LinkClick::whereIn('link_id', $linkIds)
            ->where('is_skipped', false)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('
                COUNT(*) as total_views,
                SUM(CASE WHEN cpm_rate > 0 THEN 1 ELSE 0 END) as paid_views,
                SUM(CASE WHEN cpm_rate > 0 THEN cpm_rate ELSE 0 END) as paid_cpm_sum,
                SUM(COALESCE(bonus_amount, 0)) as bonus_sum
            ')
            ->first();

        $totalViews       = (int) ($stats->total_views ?? 0);
        $paidViews        = (int) ($stats->paid_views  ?? 0);
        $paidClicksCpmSum = (float) ($stats->paid_cpm_sum ?? 0);
        $bonusSum         = (float) ($stats->bonus_sum ?? 0);
        $publisherEarnings = ($paidClicksCpmSum / 1000) + $bonusSum;

        $monthlyReferrals = (float) ReferralTransaction::where('referrer_id', $user->id)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->sum('amount');

        $this->totalViews        = $totalViews;
        $this->paidViews         = $paidViews;
        $this->publisherEarnings = $publisherEarnings;
        $this->referralEarnings  = $monthlyReferrals > 0 ? $monthlyReferrals : ($month === Carbon::now()->format('Y-m') ? (float) ($user->referral_earnings ?? 0) : 0.0);
        $this->averageCpm        = $paidViews > 0 ? ($paidClicksCpmSum / $paidViews) : 0;
    }

    public function render()
    {
        return view('livewire.user.dashboard-stats');
    }
}
