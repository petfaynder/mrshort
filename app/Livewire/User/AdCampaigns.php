<?php

namespace App\Livewire\User;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\AdCampaign;

class AdCampaigns extends Component
{
    use WithPagination;

    protected $layout = 'components.user-dashboard-layout';

    public $search = '';
    public $status = '';
    public $type = '';

    public function toggleActive(int $campaignId): void
    {
        $campaign = AdCampaign::where('user_id', auth()->id())->findOrFail($campaignId);

        if ($campaign->is_active) {
            $campaign->update(['is_active' => false]);
            session()->flash('success', 'Campaign paused.');
            return;
        }

        if (($campaign->payment_status ?? 'unpaid') !== 'paid') {
            session()->flash('error', 'Unpaid campaigns cannot be activated.');
            return;
        }

        if (($campaign->approval_status ?? 'pending') !== 'approved') {
            session()->flash('error', 'Campaign must be approved by an administrator before activation.');
            return;
        }

        if ($campaign->isDepleted()) {
            session()->flash('error', 'This campaign has already completed its purchased clicks or end date.');
            return;
        }

        $campaign->update(['is_active' => true]);
        session()->flash('success', 'Campaign resumed and active.');
    }

    public function deleteCampaign($campaignId)
    {
        $campaign = AdCampaign::where('user_id', auth()->id())->findOrFail($campaignId);

        $refundedMessage = '';
        if (
            ($campaign->payment_status ?? '') === 'paid'
            && ($campaign->payment_provider ?? '') === 'balance'
            && ($campaign->approval_status ?? 'pending') === 'pending'
            && (int) $campaign->total_clicks === 0
        ) {
            $paidAmount = (float) (data_get($campaign->targeting_rules, 'paid_amount') ?? $campaign->budget ?? 0);
            if ($paidAmount > 0 && auth()->user()) {
                auth()->user()->refundEarnings($paidAmount);
                $refundedMessage = ' Unused balance ($' . number_format($paidAmount, 2) . ') has been refunded to your account.';
            }
        }

        $campaign->delete();

        return redirect()->route('user.ads.index')->with('success', 'Ad campaign successfully deleted.' . $refundedMessage);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingType(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = AdCampaign::where('user_id', auth()->id());

        if ($this->search) {
            $query->where('name', 'like', '%' . $this->search . '%');
        }

        if ($this->status !== '') {
            if ($this->status === 'active') {
                $query->where('is_active', true)->where('approval_status', 'approved');
            } elseif ($this->status === 'paused') {
                $query->where('is_active', false)->where('approval_status', 'approved');
            } elseif ($this->status === 'pending') {
                $query->where('approval_status', 'pending');
            } elseif ($this->status === 'rejected') {
                $query->where('approval_status', 'rejected');
            } elseif ($this->status === 'unpaid') {
                $query->where('payment_status', '!=', 'paid');
            }
        }

        if ($this->type !== '') {
            if ($this->type === 'telegram') {
                $query->where('is_telegram_promotion', true);
            } elseif ($this->type === 'popup') {
                $query->where('is_telegram_promotion', false);
            }
        }

        return view('livewire.user.ad-campaigns', [
            'adCampaigns' => $query->latest()->paginate(10),
        ]);
    }
}
