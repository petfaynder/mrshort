<?php

namespace App\Livewire\User;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use App\Models\ReferralTransaction;
use App\Models\User;

class ReferralManager extends Component
{
    protected $layout = 'components.user-dashboard-layout';

    public $referralLink;
    public $referredUsers;
    public $totalReferralEarnings;
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';
    public $search = '';
    public $statusFilter = '';
    public bool $referralsEnabled = true;
    public array $earningsPerReferral = [];

    public function mount()
    {
        $this->referralsEnabled = (bool) setting('enable_referrals', true);

        $user = Auth::user();
        if (empty($user->referral_code)) {
            $code = \Illuminate\Support\Str::random(8);
            while (User::where('referral_code', $code)->exists()) {
                $code = \Illuminate\Support\Str::random(8);
            }
            $user->update(['referral_code' => $code]);
        }

        $this->referralLink = route('register', ['referral_code' => $user->referral_code]);
        $this->loadReferrals();
    }

    public function updatedSearch()
    {
        $this->loadReferrals();
    }

    public function updatedStatusFilter()
    {
        $this->loadReferrals();
    }

    public function sortByColumn($column)
    {
        $allowed = ['created_at', 'name', 'earnings'];
        if (!in_array($column, $allowed, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
        $this->loadReferrals();
    }

    public function render()
    {
        return view('livewire.user.referral-manager');
    }

    private function loadReferrals()
    {
        $user = Auth::user();
        $allowedSort = in_array($this->sortBy, ['created_at', 'name', 'earnings'], true) ? $this->sortBy : 'created_at';
        $allowedDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';

        $query = User::where('referred_by_user_id', $user->id);

        if (!empty($this->search)) {
            $query->where('name', 'like', '%' . $this->search . '%');
        }

        if ($this->statusFilter === 'active') {
            $query->whereHas('links');
        } elseif ($this->statusFilter === 'inactive') {
            $query->whereDoesntHave('links');
        }

        if ($allowedSort !== 'earnings') {
            $query->orderBy($allowedSort, $allowedDir);
        }

        $users = $query->get();

        // Single grouped query for lifetime commission earned from each referred user
        $this->earningsPerReferral = ReferralTransaction::where('referrer_id', $user->id)
            ->selectRaw('referred_user_id, COALESCE(SUM(amount), 0) as total_commission')
            ->groupBy('referred_user_id')
            ->pluck('total_commission', 'referred_user_id')
            ->map(fn ($v) => (float) $v)
            ->toArray();

        if ($allowedSort === 'earnings') {
            $users = $allowedDir === 'asc'
                ? $users->sortBy(fn (User $u) => $this->getReferralEarningForUser($u))->values()
                : $users->sortByDesc(fn (User $u) => $this->getReferralEarningForUser($u))->values();
        }

        $this->referredUsers = $users;
        $this->totalReferralEarnings = (float) ($user->referral_earnings ?? 0);
    }

    public function getReferralEarningForUser(User $referredUser): float
    {
        if (array_key_exists($referredUser->id, $this->earningsPerReferral)) {
            return (float) $this->earningsPerReferral[$referredUser->id];
        }

        return (float) ReferralTransaction::where('referrer_id', Auth::id())
            ->where('referred_user_id', $referredUser->id)
            ->sum('amount');
    }
}
