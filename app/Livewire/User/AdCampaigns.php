<?php

namespace App\Livewire\User;

use App\Models\AdCampaign;
use App\Services\CryptomusService;
use App\Services\GumroadService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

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
            $this->dispatch('notify', message: 'Campaign paused.', type: 'info');
            session()->flash('success', 'Campaign paused.');
            return;
        }

        if (($campaign->payment_status ?? 'unpaid') !== 'paid') {
            $this->dispatch('notify', message: 'Unpaid campaigns cannot be activated.', type: 'error');
            session()->flash('error', 'Unpaid campaigns cannot be activated.');
            return;
        }

        if (($campaign->approval_status ?? 'pending') !== 'approved') {
            $this->dispatch('notify', message: 'Campaign must be approved by an administrator before activation.', type: 'warning');
            session()->flash('error', 'Campaign must be approved by an administrator before activation.');
            return;
        }

        if ($campaign->isDepleted()) {
            $this->dispatch('notify', message: 'This campaign has already completed its purchased clicks or end date.', type: 'warning');
            session()->flash('error', 'This campaign has already completed its purchased clicks or end date.');
            return;
        }

        $campaign->update(['is_active' => true]);
        $this->dispatch('notify', message: 'Campaign resumed and active.', type: 'success');
        session()->flash('success', 'Campaign resumed and active.');
    }

    public function payWithBalance(int $campaignId): void
    {
        $user = auth()->user();
        $campaign = AdCampaign::where('user_id', $user->id)->findOrFail($campaignId);

        if ($campaign->payment_status === 'paid') {
            $this->dispatch('notify', message: 'This campaign is already paid.', type: 'info');
            return;
        }

        $cost = round((float) (data_get($campaign->targeting_rules, 'paid_amount') ?? $campaign->budget ?? 0), 2);
        if ($cost <= 0) {
            $this->dispatch('notify', message: 'Invalid campaign cost.', type: 'error');
            return;
        }

        if ($user->earnings < 10 || $user->earnings + 0.0001 < $cost) {
            $this->dispatch('notify', message: 'Insufficient balance (Min $10.00 & $' . number_format($cost, 2) . ' required).', type: 'error');
            session()->flash('error', 'Insufficient balance to pay for this campaign.');
            return;
        }

        if (!$user->deductEarnings($cost)) {
            $this->dispatch('notify', message: 'Insufficient balance.', type: 'error');
            return;
        }

        $campaign->update([
            'payment_status' => 'paid',
            'payment_provider' => 'balance',
            'is_active' => $campaign->approval_status === 'approved',
        ]);
        cache()->forget('admin_nav_pending_user_ads');

        $this->dispatch('notify', message: 'Payment completed from balance ($' . number_format($cost, 2) . ')!', type: 'success');
        session()->flash('success', 'Campaign paid from your balance ($' . number_format($cost, 2) . ').');
    }

    public function retryCryptoPayment(int $campaignId, CryptomusService $cryptomusService)
    {
        $campaign = AdCampaign::where('user_id', auth()->id())->findOrFail($campaignId);
        if ($campaign->payment_status === 'paid') {
            return;
        }

        if (!$cryptomusService->isConfigured()) {
            $this->dispatch('notify', message: 'Crypto checkout is currently not configured. Please use Balance or Bank Transfer.', type: 'warning');
            session()->flash('error', 'Crypto checkout is currently not configured.');
            return;
        }

        $cost = round((float) (data_get($campaign->targeting_rules, 'paid_amount') ?? $campaign->budget ?? 1), 2);

        try {
            $url = $cryptomusService->createPayment($cost, $campaign->id);
            return redirect()->away($url);
        } catch (\Throwable $e) {
            $this->dispatch('notify', message: 'Crypto gateway unavailable: ' . $e->getMessage(), type: 'error');
            session()->flash('error', 'Crypto payment could not start: ' . $e->getMessage());
        }
    }

    public function retryCardPayment(int $campaignId, GumroadService $gumroadService)
    {
        $campaign = AdCampaign::where('user_id', auth()->id())->findOrFail($campaignId);
        if ($campaign->payment_status === 'paid') {
            return;
        }

        if (!$gumroadService->isConfigured()) {
            $this->dispatch('notify', message: 'Card checkout is currently not configured. Please use Balance or Bank Transfer.', type: 'warning');
            session()->flash('error', 'Card checkout is currently not configured.');
            return;
        }

        $cost = round((float) (data_get($campaign->targeting_rules, 'paid_amount') ?? $campaign->budget ?? 1), 2);

        try {
            $url = $gumroadService->createPaymentUrl($cost, $campaign->id);
            return redirect()->away($url);
        } catch (\Throwable $e) {
            $this->dispatch('notify', message: 'Card checkout unavailable: ' . $e->getMessage(), type: 'error');
            session()->flash('error', 'Card checkout could not start: ' . $e->getMessage());
        }
    }

    public function deleteCampaign(int $campaignId)
    {
        $refundedAmount = 0.0;

        DB::transaction(function () use ($campaignId, &$refundedAmount) {
            $campaign = AdCampaign::where('user_id', auth()->id())->lockForUpdate()->findOrFail($campaignId);
            $refundedAmount = $campaign->refundUnusedBalance('deleted_by_user');
            $campaign->delete();
        });

        cache()->forget('admin_nav_pending_user_ads');

        $refundedMessage = $refundedAmount > 0
            ? ' Unused balance ($' . number_format($refundedAmount, 2) . ') has been refunded to your account.'
            : '';

        return redirect()->route('user.ads.index')->with('success', 'Ad campaign deleted.' . $refundedMessage);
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
                $query->where('is_active', true)
                    ->where('approval_status', 'approved')
                    ->where('payment_status', 'paid');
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
            'isCryptoConfigured' => app(CryptomusService::class)->isConfigured(),
            'isCardConfigured' => app(GumroadService::class)->isConfigured(),
        ]);
    }
}
