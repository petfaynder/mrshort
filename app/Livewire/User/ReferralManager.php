<?php

namespace App\Livewire\User;

use App\Models\ReferralTransaction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithPagination;

class ReferralManager extends Component
{
    use WithPagination;

    protected $layout = 'components.user-dashboard-layout';

    public $referralLink = '';
    public $totalReferralEarnings = 0.0;
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';
    public $search = '';
    public $statusFilter = '';
    public bool $referralsEnabled = true;

    public function mount()
    {
        $this->referralsEnabled = (bool) setting('enable_referrals', true);

        $user = Auth::user();
        if (empty($user->referral_code)) {
            do {
                $code = Str::random(8);
            } while (User::where('referral_code', $code)->exists());
            $user->update(['referral_code' => $code]);
        }

        $this->referralLink = route('register', ['referral_code' => $user->referral_code]);
        $this->totalReferralEarnings = (float) ($user->referral_earnings ?? 0);
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedStatusFilter()
    {
        $this->resetPage();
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
            $this->sortDirection = 'desc';
        }
        $this->resetPage();
    }

    public function render()
    {
        $user = Auth::user();
        $this->totalReferralEarnings = (float) ($user->referral_earnings ?? 0);

        $allowedSort = in_array($this->sortBy, ['created_at', 'name', 'earnings'], true) ? $this->sortBy : 'created_at';
        $allowedDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';

        $query = User::where('referred_by_user_id', $user->id)
            ->withExists('links')
            ->addSelect([
                'referral_commission_sum' => ReferralTransaction::selectRaw('COALESCE(SUM(amount), 0)')
                    ->whereColumn('referred_user_id', 'users.id')
                    ->where('referrer_id', $user->id),
            ]);

        if (!empty($this->search)) {
            $query->where('name', 'like', '%' . $this->search . '%');
        }

        if ($this->statusFilter === 'active') {
            $query->whereHas('links');
        } elseif ($this->statusFilter === 'inactive') {
            $query->whereDoesntHave('links');
        }

        if ($allowedSort === 'earnings') {
            $query->orderBy('referral_commission_sum', $allowedDir);
        } else {
            $query->orderBy($allowedSort, $allowedDir);
        }

        return view('livewire.user.referral-manager', [
            'referredUsers' => $query->paginate(10),
        ]);
    }
}
