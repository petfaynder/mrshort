<?php

namespace App\Livewire\User;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class Settings extends Component
{
    protected $layout = 'components.user-dashboard-layout'; // Layout'u belirt

    public $name;
    public $email;
    public $currentPassword;
    public $newPassword;
    public $newPassword_confirmation;
    public $paymentMethod;
    public $paymentAccount; // Stores JSON or string depending on method

    // Dynamic Payment Fields
    public $paypalEmail;
    public $iban;
    public $accountHolderName;
    public $bankName;
    public $cryptoWallet;
    public $paparaNumber;
    
    public $themePreference;
    public $allowAnalytics;
    public $allowPersonalizedAds;

    // Telegram Traffic Bonus
    public $telegramBonusEnabled;
    public $telegramBonusStatus;
    public $telegramCooldownEndsAt;
    public $telegramMatchRate;
    public $showTelegramBonusModal = false;

    public function mount()
    {
        $user = Auth::user();
        $this->name = $user->name;
        $this->email = $user->email;
        $this->paymentMethod = $user->payment_method;
        
        // Parse payment account details
        if ($this->paymentMethod === 'paypal') {
            $this->paypalEmail = $user->payment_account;
        } elseif ($this->paymentMethod === 'bank_transfer') {
            $details = is_string($user->payment_account) ? json_decode($user->payment_account, true) : null;
            if (is_array($details)) {
                $this->iban = $details['iban'] ?? '';
                $this->accountHolderName = $details['account_holder_name'] ?? '';
                $this->bankName = $details['bank_name'] ?? '';
            } else {
                $this->iban = (string) ($user->payment_account ?? '');
            }
        } elseif ($this->paymentMethod === 'crypto') {
            $this->cryptoWallet = $user->payment_account;
        } elseif ($this->paymentMethod === 'papara') {
            $this->paparaNumber = $user->payment_account;
        }

        $this->themePreference = $user->theme_preference ?? 'dark';
        $this->allowAnalytics = (bool) $user->allow_analytics;
        $this->allowPersonalizedAds = (bool) $user->allow_personalized_ads;

        // Telegram Bonus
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
            return \Illuminate\Support\Facades\DB::table('sessions')
                ->where('user_id', Auth::id())
                ->orderBy('last_activity', 'desc')
                ->get()
                ->map(function ($session) {
                    $agent = $this->createAgent($session);
                    return (object) [
                        'agent_platform' => $agent->platform(),
                        'agent_browser' => $agent->browser(),
                        'is_desktop' => $agent->isDesktop(),
                        'is_tablet' => $agent->isTablet(),
                        'ip_address' => $session->ip_address,
                        'is_current_device' => $session->id === request()->session()->getId(),
                        'last_active' => \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
                    ];
                });
        }
        return [];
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ]);

        $user->forceFill([
            'name' => $this->name,
        ])->save();

        // If email changed, reset verification status and trigger re-verification
        if ($user->email !== $this->email) {
            $user->forceFill([
                'email'             => $this->email,
                'email_verified_at' => null,
            ])->save();

            // Send new verification email if MustVerifyEmail is implemented
            if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail) {
                $user->sendEmailVerificationNotification();
            }

            session()->flash('success', 'Profile updated. A verification email has been sent to your new address.');
        } else {
            session()->flash('success', 'Profile information successfully updated.');
        }
    }

    public function updatePassword()
    {
        $this->validate([
            'currentPassword' => ['required', 'string', 'current_password'],
            'newPassword' => ['required', 'string', 'min:8', 'confirmed', 'different:currentPassword'],
        ]);

        Auth::user()->update([
            'password' => bcrypt($this->newPassword),
        ]);

        $this->reset(['currentPassword', 'newPassword', 'newPassword_confirmation']);
        session()->flash('success', 'Password successfully updated.');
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
        } elseif ($this->paymentMethod === 'crypto') {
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
                'iban' => trim((string) $this->iban),
                'account_holder_name' => trim((string) $this->accountHolderName),
                'bank_name' => trim((string) $this->bankName),
            ]);
        } elseif ($this->paymentMethod === 'crypto') {
            $paymentAccountValue = trim((string) $this->cryptoWallet);
        } elseif ($this->paymentMethod === 'papara') {
            $paymentAccountValue = trim((string) $this->paparaNumber);
        }

        Auth::user()->update([
            'payment_method' => $this->paymentMethod,
            'payment_account' => $paymentAccountValue,
        ]);

        session()->flash('success', 'Payment settings updated successfully.');
        $this->dispatch('settings-updated', message: 'Payment settings updated successfully.');
    }

    public function updateThemePreference($theme)
    {
        if (in_array($theme, ['light', 'dark'])) {
            $this->themePreference = $theme;
            Auth::user()->update(['theme_preference' => $theme]);
            $this->dispatch('theme-changed', theme: $theme);
        }
    }

    public function updatePrivacySettings()
    {
        Auth::user()->update([
            'allow_analytics' => $this->allowAnalytics,
            'allow_personalized_ads' => $this->allowPersonalizedAds,
        ]);

        session()->flash('success', 'Privacy settings updated successfully.');
        $this->dispatch('settings-updated', message: 'Privacy settings updated successfully.');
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
            session()->flash('success', '🎉 Telegram Traffic Bonus enabled! You will earn +10% CPM for verified Telegram traffic.');
        } else {
            session()->flash('error', 'Unable to enable Telegram bonus at this time.');
        }
    }

    public function disableTelegramBonus()
    {
        $user = Auth::user();
        $user->disableTelegramBonus();
        $this->loadTelegramBonusStatus();
        session()->flash('info', 'Telegram Traffic Bonus has been disabled.');
    }

    public function render()
    {
        return view('livewire.user.settings');
    }
}