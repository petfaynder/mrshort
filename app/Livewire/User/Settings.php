<?php

namespace App\Livewire\User;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Settings extends Component
{
    protected $layout = 'components.user-dashboard-layout';

    public $name;
    public $email;
    public $currentPassword = '';
    public $confirmEmailForPassword = '';
    public $newPassword = '';
    public $newPassword_confirmation = '';
    public $paymentMethod = '';
    public $paymentAccount = '';

    // Dynamic Payment Fields
    public $paypalEmail = '';
    public $iban = '';
    public $accountHolderName = '';
    public $bankName = '';
    public $swiftBic = '';
    public $cryptoNetwork = 'USDT (TRC20)';
    public $cryptoWallet = '';
    public $paparaNumber = '';

    public $themePreference = 'dark';
    public bool $allowAnalytics = false;
    public bool $allowPersonalizedAds = false;

    // Browser Session Logout
    public string $logoutOtherSessionsPassword = '';
    public bool $showLogoutSessionsModal = false;

    // Google OAuth Account Deletion
    public bool $showDeleteGoogleModal = false;
    public string $deleteConfirmEmail = '';

    // Telegram Traffic Bonus
    public $telegramBonusEnabled;
    public $telegramBonusStatus;
    public $telegramCooldownEndsAt;
    public $telegramMatchRate;
    public $showTelegramBonusModal = false;

    public const CRYPTO_NETWORKS = [
        'USDT (TRC20)',
        'USDT (BEP20)',
        'Bitcoin (BTC)',
        'Litecoin (LTC)',
    ];

    public function mount()
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->paymentMethod = (string) ($user->payment_method ?? '');

        if ($this->paymentMethod === 'paypal') {
            $this->paypalEmail = (string) ($user->payment_account ?? '');
        } elseif ($this->paymentMethod === 'bank_transfer') {
            $details = is_string($user->payment_account) ? json_decode($user->payment_account, true) : null;
            if (is_array($details)) {
                $this->iban = (string) ($details['iban'] ?? '');
                $this->accountHolderName = (string) ($details['account_holder'] ?? $details['account_holder_name'] ?? '');
                $this->bankName = (string) ($details['bank_name'] ?? '');
                $this->swiftBic = (string) ($details['swift_bic'] ?? '');
            } else {
                $this->iban = (string) ($user->payment_account ?? '');
            }
        } elseif ($this->paymentMethod === 'crypto') {
            $details = is_string($user->payment_account) ? json_decode($user->payment_account, true) : null;
            if (is_array($details)) {
                $net = (string) ($details['network'] ?? 'USDT (TRC20)');
                $this->cryptoNetwork = in_array($net, self::CRYPTO_NETWORKS, true) ? $net : 'USDT (TRC20)';
                $this->cryptoWallet = (string) ($details['wallet_address'] ?? '');
            } else {
                $this->cryptoWallet = (string) ($user->payment_account ?? '');
            }
        } elseif ($this->paymentMethod === 'papara') {
            $this->paparaNumber = (string) ($user->payment_account ?? '');
        }

        $this->themePreference = $user->theme_preference ?? 'dark';
        $this->allowAnalytics = (bool) $user->allow_analytics;
        $this->allowPersonalizedAds = (bool) $user->allow_personalized_ads;

        $this->loadTelegramBonusStatus();
    }

    public function loadTelegramBonusStatus()
    {
        $user = Auth::user();
        $this->telegramBonusEnabled = $user->telegram_bonus_enabled;
        $this->telegramMatchRate = $user->telegram_referrer_match_rate;
        $this->telegramCooldownEndsAt = $user->getTelegramCooldownEndsAt()?->format('M d, Y');

        if ($user->telegram_bonus_enabled) {
            $this->telegramBonusStatus = 'active';
        } elseif ($this->telegramCooldownEndsAt) {
            $this->telegramBonusStatus = 'cooldown';
        } else {
            $this->telegramBonusStatus = 'inactive';
        }
    }

    public function getSessionsProperty()
    {
        if (config('session.driver') === 'database') {
            return DB::table('sessions')
                ->where('user_id', Auth::id())
                ->orderBy('last_activity', 'desc')
                ->get()
                ->map(function ($session) {
                    $agent = $this->createAgent($session);
                    return (object) [
                        'agent_platform'    => $agent->platform() ?: 'Unknown OS',
                        'agent_browser'     => $agent->browser() ?: 'Browser',
                        'is_desktop'        => $agent->isDesktop(),
                        'is_tablet'         => $agent->isTablet(),
                        'ip_address'        => $session->ip_address,
                        'is_current_device' => $session->id === request()->session()->getId(),
                        'last_active'       => \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
                    ];
                });
        }
        return collect();
    }

    protected function createAgent($session)
    {
        return tap(new \Jenssegers\Agent\Agent, function ($agent) use ($session) {
            $agent->setUserAgent($session->user_agent);
        });
    }

    public function updateProfileInformation()
    {
        $user = Auth::user();

        $this->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ]);

        $emailChanged = $user->email !== $this->email;

        $user->forceFill([
            'name' => $this->name,
        ])->save();

        if ($emailChanged) {
            $user->forceFill([
                'email'             => $this->email,
                'email_verified_at' => null,
            ])->save();

            if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail) {
                $user->sendEmailVerificationNotification();
            }

            $msg = 'Profile updated. A verification email has been sent to your new address.';
            session()->flash('success', $msg);
            $this->dispatch('notify', message: $msg, type: 'success');
        } else {
            $msg = 'Profile information successfully updated.';
            session()->flash('success', $msg);
            $this->dispatch('notify', message: $msg, type: 'success');
        }
    }

    public function updatePassword()
    {
        $user = Auth::user();
        $isGoogleUser = !empty($user->google_id);

        if ($isGoogleUser && trim((string) $this->currentPassword) === '') {
            $this->validate([
                'confirmEmailForPassword' => ['required', 'email', Rule::in([$user->email])],
                'newPassword'             => ['required', 'string', 'min:8', 'confirmed'],
            ], [
                'confirmEmailForPassword.in'       => 'The email entered does not match your account email address.',
                'confirmEmailForPassword.required' => 'Please enter your current password or confirm your account email address.',
            ]);
        } else {
            $this->validate([
                'currentPassword' => ['required', 'string', 'current_password'],
                'newPassword'     => ['required', 'string', 'min:8', 'confirmed', 'different:currentPassword'],
            ]);
        }

        $user->update([
            'password' => Hash::make($this->newPassword),
        ]);

        $this->reset(['currentPassword', 'confirmEmailForPassword', 'newPassword', 'newPassword_confirmation']);
        $msg = 'Password successfully updated.';
        session()->flash('success', $msg);
        $this->dispatch('notify', message: $msg, type: 'success');
    }

    public function updatePaymentSettings()
    {
        $rules = [
            'paymentMethod' => ['required', 'in:paypal,bank_transfer,crypto,papara'],
        ];

        if ($this->paymentMethod === 'paypal') {
            $rules['paypalEmail'] = ['required', 'email', 'max:255'];
        } elseif ($this->paymentMethod === 'bank_transfer') {
            $rules['iban'] = ['required', 'string', 'max:64'];
            $rules['accountHolderName'] = ['required', 'string', 'max:255'];
            $rules['bankName'] = ['required', 'string', 'max:255'];
            $rules['swiftBic'] = ['nullable', 'string', 'max:32'];
        } elseif ($this->paymentMethod === 'crypto') {
            $rules['cryptoNetwork'] = ['required', 'in:' . implode(',', self::CRYPTO_NETWORKS)];
            $rules['cryptoWallet'] = ['required', 'string', 'min:10', 'max:255'];
        } elseif ($this->paymentMethod === 'papara') {
            $rules['paparaNumber'] = ['required', 'string', 'min:6', 'max:64'];
        }

        $this->validate($rules);

        $paymentAccountValue = null;

        if ($this->paymentMethod === 'paypal') {
            $paymentAccountValue = trim((string) $this->paypalEmail);
        } elseif ($this->paymentMethod === 'bank_transfer') {
            $paymentAccountValue = json_encode([
                'iban'                => trim((string) $this->iban),
                'account_holder'      => trim((string) $this->accountHolderName),
                'account_holder_name' => trim((string) $this->accountHolderName),
                'bank_name'           => trim((string) $this->bankName),
                'swift_bic'           => trim((string) $this->swiftBic),
            ]);
        } elseif ($this->paymentMethod === 'crypto') {
            $paymentAccountValue = json_encode([
                'network'        => $this->cryptoNetwork ?: 'USDT (TRC20)',
                'wallet_address' => trim((string) $this->cryptoWallet),
            ]);
        } elseif ($this->paymentMethod === 'papara') {
            $paymentAccountValue = trim((string) $this->paparaNumber);
        }

        $user = Auth::user();
        $user->update([
            'payment_method'  => $this->paymentMethod,
            'payment_account' => $paymentAccountValue,
        ]);

        if (!empty($user->name) && !empty($user->email) && !empty($this->paymentMethod) && !empty($paymentAccountValue)) {
            try {
                app(\App\Services\GamificationService::class)->updateGoalProgress($user->fresh(), 'profile_completion', 1);
            } catch (\Throwable $e) {}
        }

        $msg = 'Payment settings updated successfully.';
        session()->flash('success', $msg);
        $this->dispatch('notify', message: $msg, type: 'success');
        $this->dispatch('settings-updated', message: $msg);
    }

    public function updateThemePreference($theme)
    {
        if (in_array($theme, ['light', 'dark'], true)) {
            $this->themePreference = $theme;
            Auth::user()->update(['theme_preference' => $theme]);
            $this->dispatch('theme-changed', theme: $theme);
            $this->dispatch('notify', message: ucfirst($theme) . ' theme saved.', type: 'success');
        }
    }

    public function updatedAllowAnalytics(): void
    {
        $this->updatePrivacySettings();
    }

    public function updatedAllowPersonalizedAds(): void
    {
        $this->updatePrivacySettings();
    }

    public function updatePrivacySettings()
    {
        Auth::user()->update([
            'allow_analytics'        => (bool) $this->allowAnalytics,
            'allow_personalized_ads' => (bool) $this->allowPersonalizedAds,
        ]);

        $msg = 'Privacy settings updated successfully.';
        $this->dispatch('notify', message: $msg, type: 'success');
        $this->dispatch('settings-updated', message: $msg);
    }

    public function openLogoutSessionsModal(): void
    {
        $this->resetErrorBag('logoutOtherSessionsPassword');
        $this->logoutOtherSessionsPassword = '';
        $this->showLogoutSessionsModal = true;
    }

    public function closeLogoutSessionsModal(): void
    {
        $this->showLogoutSessionsModal = false;
        $this->logoutOtherSessionsPassword = '';
    }

    public function logoutOtherBrowserSessions(): void
    {
        $this->validate([
            'logoutOtherSessionsPassword' => ['required', 'string', 'current_password'],
        ], [
            'logoutOtherSessionsPassword.current_password' => 'The password you entered does not match your current password.',
        ]);

        Auth::logoutOtherDevices($this->logoutOtherSessionsPassword);

        if (config('session.driver') === 'database') {
            DB::table('sessions')
                ->where('user_id', Auth::id())
                ->where('id', '!=', request()->session()->getId())
                ->delete();
        }

        $this->closeLogoutSessionsModal();
        $this->dispatch('notify', message: 'Logged out of all other browser sessions.', type: 'success');
    }

    public function deleteGoogleAccount()
    {
        $user = Auth::user();
        if (!$user || empty($user->google_id)) {
            abort(403);
        }

        $this->validate([
            'deleteConfirmEmail' => ['required', 'email', Rule::in([$user->email])],
        ], [
            'deleteConfirmEmail.in' => 'Please enter your exact account email address to confirm permanent deletion.',
        ]);

        Auth::logout();
        $user->delete();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect('/');
    }

    // Telegram Bonus Methods
    public function openTelegramBonusModal()
    {
        $this->showTelegramBonusModal = true;
    }

    public function closeTelegramBonusModal()
    {
        $this->showTelegramBonusModal = false;
    }

    public function enableTelegramBonus()
    {
        $user = Auth::user();

        if ($user->canEnableTelegramBonus()) {
            $user->enableTelegramBonus();
            $this->loadTelegramBonusStatus();
            $this->showTelegramBonusModal = false;
            $msg = 'Telegram Traffic Bonus enabled! You will earn +10% CPM for verified Telegram traffic.';
            session()->flash('success', $msg);
            $this->dispatch('notify', message: $msg, type: 'success');
        } else {
            $msg = 'Unable to enable Telegram bonus at this time.';
            session()->flash('error', $msg);
            $this->dispatch('notify', message: $msg, type: 'error');
        }
    }

    public function disableTelegramBonus()
    {
        $user = Auth::user();
        $user->disableTelegramBonus();
        $this->loadTelegramBonusStatus();
        $msg = 'Telegram Traffic Bonus has been disabled.';
        session()->flash('info', $msg);
        $this->dispatch('notify', message: $msg, type: 'info');
    }

    public function render()
    {
        return view('livewire.user.settings', [
            'cryptoNetworks' => self::CRYPTO_NETWORKS,
            'isGoogleUser'   => !empty(Auth::user()->google_id),
        ]);
    }
}
