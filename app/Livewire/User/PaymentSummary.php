<?php

namespace App\Livewire\User;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class PaymentSummary extends Component
{
    public function render()
    {
        $user = Auth::user();
        $balance = (float) ($user->earnings ?? 0);
        $threshold = max(0.01, (float) setting('min_withdrawal_amount', 5.00));
        $progress = min(($balance / $threshold) * 100, 100);

        $lastPayment = $user->withdrawalRequests()
            ->where('status', 'completed')
            ->latest('updated_at')
            ->first();

        return view('livewire.user.payment-summary', [
            'balance' => $balance,
            'threshold' => $threshold,
            'progress' => $progress,
            'lastPaymentDate' => $lastPayment ? $lastPayment->updated_at->format('F d, Y') : 'N/A',
            'nextPaymentDate' => 'Upon Request', // Logic depends on payout schedule
        ]);
    }
}
