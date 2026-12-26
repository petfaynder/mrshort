<?php

namespace App\Livewire\User;

use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Withdrawals extends Component
{
    use WithPagination;

    #[Locked]
    public $available_balance = 0;

    public $total_withdrawn = 0;
    public $withdrawal_amount;
    public $payment_method = '';
    public $paypal_email = '';
    public $iban = '';
    public $account_holder_name = '';
    public $bank_name = '';
    public $swift_bic = '';
    public $crypto_network = 'USDT (TRC20)';
    public $crypto_wallet = '';
    public $papara_number = '';

    // Statistics
    public $stats_total_withdrawn = 0;
    public $stats_pending_requests = 0;
    public $stats_pending_amount = 0;
    public $stats_completed_requests = 0;
    public $stats_cancelled_requests = 0;
    public $stats_average_amount = 0;

    public $search = '';
    public $status = '';
    public $method = '';
    public $date_range = '';

    public const CRYPTO_NETWORKS = [
        'USDT (TRC20)',
        'USDT (BEP20)',
        'Bitcoin (BTC)',
        'Litecoin (LTC)',
    ];

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }
    public function updatedMethod(): void { $this->resetPage(); }
    public function updatedDateRange(): void { $this->resetPage(); }

    public function mount()
    {
        $user = Auth::user();
        $this->available_balance = (float) $user->earnings;
        $this->total_withdrawn = (float) WithdrawalRequest::where('user_id', $user->id)
            ->where('status', 'completed')
            ->sum('amount');

        if ($user->payment_method) {
            $methodMap = [
                'paypal' => 'PayPal',
                'bank_transfer' => 'Bank Transfer',
                'crypto' => 'Crypto',
                'papara' => 'Papara',
            ];

            $this->payment_method = $methodMap[$user->payment_method] ?? $user->payment_method;

            if ($this->payment_method === 'PayPal') {
                $this->paypal_email = (string) ($user->payment_account ?? '');
            } elseif ($this->payment_method === 'Bank Transfer') {
                $decoded = is_string($user->payment_account) ? json_decode($user->payment_account, true) : null;
                if (is_array($decoded)) {
                    $this->iban = (string) ($decoded['iban'] ?? '');
                    $this->account_holder_name = (string) ($decoded['account_holder'] ?? $decoded['account_holder_name'] ?? '');
                    $this->bank_name = (string) ($decoded['bank_name'] ?? '');
                    $this->swift_bic = (string) ($decoded['swift_bic'] ?? '');
                } else {
                    $this->iban = (string) ($user->payment_account ?? '');
                }
            } elseif ($this->payment_method === 'Crypto') {
                $decoded = is_string($user->payment_account) ? json_decode($user->payment_account, true) : null;
                if (is_array($decoded)) {
                    $network = (string) ($decoded['network'] ?? 'USDT (TRC20)');
                    $this->crypto_network = in_array($network, self::CRYPTO_NETWORKS, true) ? $network : 'USDT (TRC20)';
                    $this->crypto_wallet = (string) ($decoded['wallet_address'] ?? '');
                } else {
                    $this->crypto_wallet = (string) ($user->payment_account ?? '');
                }
            } elseif ($this->payment_method === 'Papara') {
                $this->papara_number = (string) ($user->payment_account ?? '');
            }
        }

        $this->calculateStatistics();
    }

    public function getMinWithdrawalForMethod(?string $method = null): float
    {
        $baseMin = max(0.01, (float) setting('min_withdrawal_amount', 5));
        $targetMethod = $method ?? $this->payment_method;

        return match ($targetMethod) {
            'PayPal' => max(0.01, (float) setting('min_withdrawal_paypal', $baseMin)),
            'Bank Transfer' => max(0.01, (float) setting('min_withdrawal_bank_transfer', max($baseMin, (float) setting('bank_transfer_min_withdrawal', 25)))),
            'Crypto' => max(0.01, (float) setting('min_withdrawal_crypto', $baseMin)),
            'Papara' => max(0.01, (float) setting('min_withdrawal_papara', $baseMin)),
            default => $baseMin,
        };
    }

    public function calculateStatistics()
    {
        $user = Auth::user();
        $query = WithdrawalRequest::where('user_id', $user->id)->where('created_at', '>=', now()->subDays(30));

        $this->stats_total_withdrawn = (float) (clone $query)->where('status', 'completed')->sum('amount');
        $this->stats_pending_requests = (int) (clone $query)->whereIn('status', ['pending', 'approved'])->count();
        $this->stats_pending_amount = (float) (clone $query)->whereIn('status', ['pending', 'approved'])->sum('amount');
        $this->stats_completed_requests = (int) (clone $query)->where('status', 'completed')->count();
        $this->stats_cancelled_requests = (int) (clone $query)->whereIn('status', ['cancelled', 'rejected'])->count();
        $this->stats_average_amount = (float) ((clone $query)->whereIn('status', ['completed', 'pending', 'approved'])->avg('amount') ?? 0);
    }

    public function submit()
    {
        if (!setting('withdrawals_enabled', true)) {
            $msg = 'Withdrawals are currently disabled.';
            session()->flash('error', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
            return;
        }

        $user = Auth::user()->fresh();
        $this->available_balance = (float) $user->earnings;

        $minWithdrawal = $this->getMinWithdrawalForMethod($this->payment_method ?: null);

        $this->validate([
            'payment_method'      => ['required', 'in:PayPal,Bank Transfer,Crypto,Papara'],
            'withdrawal_amount'   => ['required', 'numeric', 'min:' . $minWithdrawal, 'max:' . $this->available_balance],
            'paypal_email'        => ['required_if:payment_method,PayPal', 'nullable', 'email', 'max:255'],
            'iban'                => ['required_if:payment_method,Bank Transfer', 'nullable', 'string', 'max:64'],
            'account_holder_name' => ['required_if:payment_method,Bank Transfer', 'nullable', 'string', 'max:255'],
            'bank_name'           => ['required_if:payment_method,Bank Transfer', 'nullable', 'string', 'max:255'],
            'swift_bic'           => ['nullable', 'string', 'max:32'],
            'crypto_network'      => ['required_if:payment_method,Crypto', 'nullable', 'in:' . implode(',', self::CRYPTO_NETWORKS)],
            'crypto_wallet'       => ['required_if:payment_method,Crypto', 'nullable', 'string', 'min:10', 'max:255'],
            'papara_number'       => ['required_if:payment_method,Papara', 'nullable', 'string', 'min:6', 'max:64'],
        ], [
            'withdrawal_amount.min' => 'The minimum payout for ' . ($this->payment_method ?: 'this method') . ' is $' . number_format($minWithdrawal, 2) . '.',
            'withdrawal_amount.max' => 'Requested amount exceeds your available balance ($' . number_format($this->available_balance, 2) . ').',
        ]);

        // Build clean array (WithdrawalRequest casts payment_details => 'array')
        $paymentDetails = null;
        if ($this->payment_method === 'PayPal') {
            $paymentDetails = [
                'email' => trim((string) $this->paypal_email),
            ];
        } elseif ($this->payment_method === 'Bank Transfer') {
            $paymentDetails = [
                'iban'           => trim((string) $this->iban),
                'account_holder' => trim((string) $this->account_holder_name),
                'bank_name'      => trim((string) $this->bank_name),
                'swift_bic'      => trim((string) $this->swift_bic),
            ];
        } elseif ($this->payment_method === 'Crypto') {
            $paymentDetails = [
                'network'        => $this->crypto_network ?: 'USDT (TRC20)',
                'wallet_address' => trim((string) $this->crypto_wallet),
            ];
        } elseif ($this->payment_method === 'Papara') {
            $paymentDetails = [
                'papara_number' => trim((string) $this->papara_number),
            ];
        }

        $withdrawalRecord = null;
        $success = DB::transaction(function () use ($user, $paymentDetails, &$withdrawalRecord) {
            if (!$user->deductEarnings((float) $this->withdrawal_amount)) {
                return false;
            }

            $withdrawalRecord = WithdrawalRequest::create([
                'user_id'         => $user->id,
                'amount'          => (float) $this->withdrawal_amount,
                'payment_method'  => $this->payment_method,
                'payment_details' => $paymentDetails,
                'status'          => 'pending',
            ]);

            $withdrawalRecord->attachUnassignedUserClicks();

            return true;
        });

        if (!$success || !$withdrawalRecord) {
            $this->available_balance = (float) $user->fresh()->earnings;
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
            'user_name'    => $user->name,
            'user_email'   => $user->email,
            'amount'       => number_format((float) $this->withdrawal_amount, 2),
            'method'       => $this->payment_method,
            'requested_at' => now()->format('M d, Y H:i'),
        ]);

        session()->flash('success', 'Withdrawal request submitted successfully.');

        return redirect()->route('user.withdrawals');
    }

    public function cancelWithdrawal($id)
    {
        $withdrawal = WithdrawalRequest::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('status', 'pending')
            ->first();

        if (!$withdrawal) {
            $msg = 'Only pending withdrawal requests can be cancelled.';
            $this->dispatch('notify', message: $msg, type: 'error');
            return;
        }

        $result = $withdrawal->cancelOrRejectWithRefund('cancelled');

        if ($result !== false) {
            $this->available_balance = (float) Auth::user()->fresh()->earnings;
            $this->calculateStatistics();
            cache()->forget('admin_nav_pending_withdrawals');
            cache()->forget('admin_nav_flagged_withdrawals_color');
            cache()->forget('admin_withdrawal_stats_overview');
            cache()->forget('admin_exec_stats_v2');

            $msg = 'Withdrawal request cancelled and refunded to your balance.';
            session()->flash('success', $msg);
            $this->dispatch('notify', message: $msg, type: 'success');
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
            'cryptoNetworks' => self::CRYPTO_NETWORKS,
            'activeMinWithdrawal' => $this->getMinWithdrawalForMethod(),
            'baseMinWithdrawal' => $this->getMinWithdrawalForMethod('PayPal'),
            'bankMinWithdrawal' => $this->getMinWithdrawalForMethod('Bank Transfer'),
        ]);
    }
}
