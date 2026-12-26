<?php

namespace App\Livewire\User;

use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class Withdrawals extends Component
{
    use WithPagination;

    public $available_balance;
    public $total_withdrawn;
    public $withdrawal_amount;
    public $payment_method;
    public $paypal_email;
    public $iban;
    public $account_holder_name;
    public $bank_name;
    public $swift_bic;
    public $crypto_wallet;  // Crypto wallet address
    public $papara_number; // Papara account number

    // Statistics
    public $stats_total_withdrawn;
    public $stats_pending_requests;
    public $stats_pending_amount;
    public $stats_completed_requests;
    public $stats_cancelled_requests;
    public $stats_average_amount;

    public $search = '';
    public $status = '';
    public $method = '';
    public $date_range = '';

    public function mount()
    {
        $user = Auth::user();
        $this->available_balance = $user->earnings;
        $this->total_withdrawn = WithdrawalRequest::where('user_id', $user->id)->where('status', 'completed')->sum('amount');

        // Pre-fill payment details from user settings if available
        if ($user->payment_method) {
            $methodMap = [
                'paypal' => 'PayPal',
                'bank_transfer' => 'Bank Transfer',
                'crypto' => 'Crypto',
                'papara' => 'Papara',
            ];

            $this->payment_method = $methodMap[$user->payment_method] ?? $user->payment_method;

            if ($this->payment_method === 'PayPal') {
                $this->paypal_email = $user->payment_account;
            } elseif ($this->payment_method === 'Bank Transfer') {
                $decoded = is_string($user->payment_account) ? json_decode($user->payment_account, true) : null;
                if (is_array($decoded)) {
                    $this->iban = $decoded['iban'] ?? '';
                    $this->account_holder_name = $decoded['account_holder_name'] ?? '';
                    $this->bank_name = $decoded['bank_name'] ?? '';
                } else {
                    $this->iban = (string) ($user->payment_account ?? '');
                }
            } elseif ($this->payment_method === 'Crypto') {
                $this->crypto_wallet = $user->payment_account;
            } elseif ($this->payment_method === 'Papara') {
                $this->papara_number = $user->payment_account;
            }
        }

        $this->calculateStatistics();
    }

    public function calculateStatistics()
    {
        $user = Auth::user();
        $query = WithdrawalRequest::where('user_id', $user->id)->where('created_at', '>=', now()->subDays(30));

        $this->stats_total_withdrawn = (clone $query)->where('status', 'completed')->sum('amount');
        $this->stats_pending_requests = (clone $query)->where('status', 'pending')->count();
        $this->stats_pending_amount = (clone $query)->where('status', 'pending')->sum('amount');
        $this->stats_completed_requests = (clone $query)->where('status', 'completed')->count();
        $this->stats_cancelled_requests = (clone $query)->where('status', 'cancelled')->count();
        $this->stats_average_amount = (clone $query)->whereIn('status', ['completed', 'pending'])->avg('amount') ?? 0;
    }

    public function submit()
    {
        // Check if withdrawals are enabled
        if (!setting('withdrawals_enabled', true)) {
            session()->flash('error', 'Withdrawals are currently disabled.');
            return;
        }
        
        $user = Auth::user();
        
        // Get minimum withdrawal amount from settings
        $minWithdrawal = setting('min_withdrawal_amount', 5);

        $this->validate([
            'withdrawal_amount'  => 'required|numeric|min:' . $minWithdrawal . '|max:' . $this->available_balance,
            'payment_method'     => 'required|in:PayPal,Bank Transfer,Crypto,Papara',
            'paypal_email'       => 'required_if:payment_method,PayPal|nullable|email',
            'iban'               => 'required_if:payment_method,Bank Transfer|nullable|string',
            'account_holder_name'=> 'required_if:payment_method,Bank Transfer|nullable|string',
            'bank_name'          => 'required_if:payment_method,Bank Transfer|nullable|string',
            'crypto_wallet'      => 'required_if:payment_method,Crypto|nullable|string',
            'papara_number'      => 'required_if:payment_method,Papara|nullable|string',
        ]);

        // Build payment details based on method
        $paymentDetails = null;
        if ($this->payment_method === 'PayPal') {
            $paymentDetails = ['email' => $this->paypal_email];
        } elseif ($this->payment_method === 'Bank Transfer') {
            $paymentDetails = [
                'iban'           => $this->iban,
                'account_holder' => $this->account_holder_name,
                'bank_name'      => $this->bank_name,
                'swift_bic'      => $this->swift_bic,
            ];
        } elseif ($this->payment_method === 'Crypto') {
            $paymentDetails = ['wallet_address' => $this->crypto_wallet];
        } elseif ($this->payment_method === 'Papara') {
            $paymentDetails = ['papara_number' => $this->papara_number];
        }

        // Wrap the entire operation in a transaction for true atomicity
        $withdrawalRecord = null;
        $success = \Illuminate\Support\Facades\DB::transaction(function () use ($user, $paymentDetails, &$withdrawalRecord) {
            // 1. Atomically check & deduct balance (link_earnings + referral_earnings)
            if (!$user->deductEarnings((float) $this->withdrawal_amount)) {
                return false; // Insufficient balance — transaction rolls back
            }

            // 2. Only create the record if balance was successfully deducted
            $withdrawalRecord = WithdrawalRequest::create([
                'user_id'         => $user->id,
                'amount'          => $this->withdrawal_amount,
                'payment_method'  => $this->payment_method,
                'payment_details' => $paymentDetails ? json_encode($paymentDetails) : null,
                'status'          => 'pending',
            ]);

            return true;
        });

        if (!$success || !$withdrawalRecord) {
            $this->addError('withdrawal_amount', 'Insufficient balance. Please refresh and try again.');
            return;
        }

        try {
            $withdrawalRecord->calculateAndSaveFraudScore();
        } catch (\Throwable $e) {
            \Log::warning('Fraud score calculation skipped: ' . $e->getMessage());
        }

        \App\Services\AuditService::logWithdrawalRequest($user->id, (float) $this->withdrawal_amount, $this->payment_method);
        cache()->forget('admin_nav_pending_withdrawals');
        cache()->forget('admin_nav_flagged_withdrawals_color');
        cache()->forget('admin_withdrawal_stats_overview');
        cache()->forget('admin_exec_stats_v2');

        \App\Services\EmailService::sendAdminNotification('new_withdrawal', [
            'user_name' => $user->name,
            'user_email' => $user->email,
            'amount' => number_format((float) $this->withdrawal_amount, 2),
            'method' => $this->payment_method,
            'requested_at' => now()->format('M d, Y H:i'),
        ]);

        session()->flash('success', 'Withdrawal request submitted successfully.');

        return redirect()->route('user.withdrawals');
    }

    public function cancelWithdrawal($id)
    {
        $cancelled = false;
        \Illuminate\Support\Facades\DB::transaction(function () use ($id, &$cancelled) {
            $withdrawal = WithdrawalRequest::where('id', $id)
                ->where('user_id', Auth::id())
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if ($withdrawal) {
                $withdrawal->status = 'cancelled';
                $withdrawal->save();

                Auth::user()->refundEarnings((float) $withdrawal->amount);
                $cancelled = true;
            }
        });

        if ($cancelled) {
            $this->available_balance = Auth::user()->fresh()->earnings;
            $this->calculateStatistics();
            cache()->forget('admin_nav_pending_withdrawals');
            cache()->forget('admin_withdrawal_stats_overview');
            cache()->forget('admin_exec_stats_v2');
            session()->flash('success', 'Withdrawal request cancelled and refunded to your balance.');
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'status', 'method', 'date_range']);
        $this->resetPage();
    }

    public function render()
    {
        $withdrawals = WithdrawalRequest::where('user_id', Auth::id())
            ->when($this->search, function ($query) {
                $query->where('id', 'like', '%' . $this->search . '%');
            })
            ->when($this->status, function ($query) {
                $query->where('status', $this->status);
            })
            ->when($this->method, function ($query) {
                $query->where('payment_method', $this->method);
            })
            ->when($this->date_range, function ($query) {
                $query->whereDate('created_at', $this->date_range);
            })
            ->latest()
            ->paginate(10);

        return view('livewire.user.withdrawals', [
            'withdrawals' => $withdrawals,
        ]);
    }
}
