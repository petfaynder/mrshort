<?php

namespace App\Livewire\User;

use App\Models\AdCampaign;
use App\Models\Country;
use App\Models\CpmRate;
use App\Services\CryptomusService;
use App\Services\GamificationService;
use App\Services\GumroadService;
use App\Services\LinkValidationService;
use App\Services\TelegramBonusService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CreateAdCampaign extends Component
{
    protected $layout = 'components.user-dashboard-layout';

    public $name = '';
    public $popup_url = '';
    public $desired_clicks = 1000;

    #[Locked]
    public $calculated_cost = 0;

    #[Locked]
    public $discount_percent = 0;

    public $selectedCountries = [];
    public $selectedAgeRanges = ['18-24', '25-34', '35-44', '45-54', '55+'];

    public $start_date;
    public $end_date;
    public $daily_click_limit;
    public $budget = 0;
    public $run_until_budget_depleted = true;

    public $payment_method = 'balance';
    public $bank_transfer_reference = '';

    public $selectedDevices = ['desktop', 'mobile', 'tablet'];
    public $selectedOs = ['windows', 'macos', 'ios', 'android', 'linux'];

    #[Locked]
    public $estimated_traffic = 0;

    #[Locked]
    public $available_traffic = 0;

    public $showConfirmModal = false;

    #[Locked]
    public $campaign_type = 'user';

    #[Locked]
    public $is_active = false;

    public $daily_budget = 1;
    public $bidding_strategy = 'cpm';

    #[Locked]
    public $isTelegramPromotion = false;

    public $manualTelegramPromotion = false;

    protected $rules = [
        'name' => 'required|string|max:255',
        'popup_url' => 'required|url|max:2048',
        'desired_clicks' => 'required|integer|min:1000|max:10000000',
        'selectedCountries' => 'required|array|min:1',
        'selectedAgeRanges' => 'nullable|array',
        'selectedDevices' => 'required|array|min:1',
        'selectedOs' => 'required|array|min:1',
        'daily_budget' => 'nullable|numeric|min:0',
        'budget' => 'nullable|numeric|min:0',
        'run_until_budget_depleted' => 'boolean',
        'start_date' => 'nullable|date',
        'end_date' => 'nullable|date|after_or_equal:start_date|required_if:run_until_budget_depleted,false',
        'daily_click_limit' => 'nullable|integer|min:0',
        'payment_method' => 'required|in:balance,crypto,card,bank_transfer',
        'bank_transfer_reference' => 'nullable|string|max:120|required_if:payment_method,bank_transfer',
    ];

    public function mount()
    {
        $this->start_date = Carbon::now()->format('Y-m-d');
        $this->calculateCostAndTraffic();
        $this->payment_method = $this->resolveDefaultPaymentMethod();
    }

    public function resolveDefaultPaymentMethod(): string
    {
        if ($this->isBalancePaymentAvailable()) {
            return 'balance';
        }
        if ($this->isCryptoConfigured()) {
            return 'crypto';
        }
        if ($this->isCardConfigured()) {
            return 'card';
        }

        return 'bank_transfer';
    }

    public function isBalancePaymentAvailable(): bool
    {
        $user = Auth::user();
        return $user && $user->earnings >= 10 && $user->earnings >= (float) $this->calculated_cost;
    }

    public function isCryptoConfigured(): bool
    {
        return app(CryptomusService::class)->isConfigured();
    }

    public function isCardConfigured(): bool
    {
        return app(GumroadService::class)->isConfigured();
    }

    public function updatedDesiredClicks(): void
    {
        $this->calculateCostAndTraffic();
    }

    public function updatedSelectedCountries(): void
    {
        $this->calculateCostAndTraffic();
    }

    public function updatedSelectedAgeRanges(): void
    {
        $this->calculateCostAndTraffic();
    }

    public function updatedSelectedDevices(): void
    {
        $this->calculateCostAndTraffic();
    }

    public function updatedSelectedOs(): void
    {
        $this->calculateCostAndTraffic();
    }

    public function updatedPopupUrl(): void
    {
        $telegramService = app(TelegramBonusService::class);
        $autoDetected = $telegramService->isTelegramPromotionUrl((string) $this->popup_url);
        $this->isTelegramPromotion = $autoDetected || (bool) $this->manualTelegramPromotion;
        $this->calculateCostAndTraffic();
    }

    public function updatedManualTelegramPromotion(): void
    {
        $telegramService = app(TelegramBonusService::class);
        $autoDetected = $telegramService->isTelegramPromotionUrl((string) $this->popup_url);
        $this->isTelegramPromotion = $autoDetected || (bool) $this->manualTelegramPromotion;
        $this->calculateCostAndTraffic();
    }

    public function openConfirmationModal(): void
    {
        $this->validate();
        $this->calculateCostAndTraffic(false);

        if ($this->payment_method === 'balance' && !$this->isBalancePaymentAvailable()) {
            $this->addError('payment_method', 'Insufficient balance to cover the campaign cost ($' . number_format((float) $this->calculated_cost, 2) . ').');
            return;
        }
        if ($this->payment_method === 'crypto' && !$this->isCryptoConfigured()) {
            $this->addError('payment_method', 'Crypto checkout is currently unavailable. Please choose Balance or Bank Transfer.');
            return;
        }
        if ($this->payment_method === 'card' && !$this->isCardConfigured()) {
            $this->addError('payment_method', 'Card checkout is currently unavailable. Please choose Balance or Bank Transfer.');
            return;
        }

        $this->showConfirmModal = true;
    }

    public function calculateCostAndTraffic(bool $autoSwitchPayment = true): void
    {
        $baseAdvertiserCpmRate = (float) (CpmRate::whereNull('country_id')->whereNull('cpm_tier_id')->first()?->advertiser_rate ?? 1.00);
        $averageAdvertiserCpmRate = $baseAdvertiserCpmRate;

        if (!empty($this->selectedCountries)) {
            $totalAdvertiserCpmRate = 0.0;
            $countryCount = 0;
            foreach ($this->selectedCountries as $isoCode) {
                $country = Country::with('cpmTier')->where('iso_code', $isoCode)->first();
                if ($country) {
                    $cpmRate = CpmRate::where('country_id', $country->id)->first();
                    if ($cpmRate && $cpmRate->advertiser_rate !== null && (float) $cpmRate->advertiser_rate > 0) {
                        $totalAdvertiserCpmRate += (float) $cpmRate->advertiser_rate;
                    } elseif ($country->cpmTier) {
                        $tierCpmRate = CpmRate::where('cpm_tier_id', $country->cpmTier->id)->first();
                        $totalAdvertiserCpmRate += (float) ($tierCpmRate->advertiser_rate ?? $country->cpmTier->advertiser_cpm_rate ?? 1.00);
                    } else {
                        $totalAdvertiserCpmRate += $baseAdvertiserCpmRate;
                    }
                } else {
                    $totalAdvertiserCpmRate += $baseAdvertiserCpmRate;
                }
                $countryCount++;
            }
            $averageAdvertiserCpmRate = $countryCount > 0 ? ($totalAdvertiserCpmRate / $countryCount) : $baseAdvertiserCpmRate;
        }

        $clicks = max(1000, (int) $this->desired_clicks);
        $baseCost = ($clicks / 1000) * $averageAdvertiserCpmRate;

        if ($this->isTelegramPromotion) {
            $telegramService = app(TelegramBonusService::class);
            $cost = $baseCost * $telegramService->getAdvertiserTelegramMultiplier();
        } else {
            $cost = $baseCost;
        }

        // Apply active inventory discount coupon (capped at 50%)
        $user = Auth::user();
        $discount = $user ? min(50.0, max(0.0, $user->getActiveBoosterPercent('discount_coupon'))) : 0.0;
        $this->discount_percent = $discount;
        if ($discount > 0) {
            $cost = $cost * (1 - ($discount / 100));
        }

        $this->calculated_cost = round(max(1.00, $cost), 2);
        $this->budget = $this->calculated_cost;
        $this->daily_budget = max(1, (int) ceil($this->calculated_cost / 30));

        $this->available_traffic = !empty($this->selectedCountries)
            ? count($this->selectedCountries) * 100000
            : 500000;
        $this->estimated_traffic = min($clicks * 2, $this->available_traffic);

        if ($autoSwitchPayment && $this->payment_method === 'balance' && !$this->isBalancePaymentAvailable()) {
            $this->payment_method = $this->resolveDefaultPaymentMethod();
        }
    }

    public function createCampaign(CryptomusService $cryptomusService)
    {
        $rawUrl = trim((string) $this->popup_url);
        if ($rawUrl !== '' && !preg_match('~^https?://~i', $rawUrl)) {
            $this->popup_url = 'https://' . $rawUrl;
        }

        $this->validate();

        // CRITICAL SECURITY: Always recompute Telegram flag & pricing server-side from validated inputs
        $telegramService = app(TelegramBonusService::class);
        $this->isTelegramPromotion = $telegramService->isTelegramPromotionUrl((string) $this->popup_url)
            || (bool) $this->manualTelegramPromotion;
        $this->calculateCostAndTraffic(false);

        $validator = app(LinkValidationService::class);
        $domainErrors = $validator->validate((string) $this->popup_url);
        if (!empty($domainErrors)) {
            $this->addError('popup_url', $domainErrors[0]);
            return;
        }

        if (setting('url_safety_enabled', false)) {
            $safetyErrors = $validator->checkUrlSafety((string) $this->popup_url);
            if (!empty($safetyErrors)) {
                $this->addError('popup_url', implode(' ', $safetyErrors));
                return;
            }
        }

        $user = Auth::user();
        $finalCost = round((float) $this->calculated_cost, 2);

        if ($this->payment_method === 'balance') {
            if ($user->earnings < 10) {
                $this->addError('payment_method', 'Minimum balance of $10.00 is required to pay with publisher earnings.');
                return;
            }
            if ($user->earnings + 0.0001 < $finalCost) {
                $this->addError('payment_method', 'Insufficient balance to cover the campaign cost ($' . number_format($finalCost, 2) . ').');
                return;
            }
        } elseif ($this->payment_method === 'crypto' && !$this->isCryptoConfigured()) {
            $this->addError('payment_method', 'Crypto checkout is currently unavailable. Please choose Balance or Bank Transfer.');
            return;
        } elseif ($this->payment_method === 'card' && !$this->isCardConfigured()) {
            $this->addError('payment_method', 'Card checkout is currently unavailable. Please choose Balance or Bank Transfer.');
            return;
        }

        $targetingRules = [
            'countries' => array_values($this->selectedCountries),
            'age_ranges' => array_values($this->selectedAgeRanges ?: ['18-24', '25-34', '35-44', '45-54', '55+']),
            'devices' => array_values($this->selectedDevices),
            'os' => array_values($this->selectedOs),
            'popup_url' => $this->popup_url,
            'is_popup_campaign' => true,
            'popup_title' => $this->name,
            'desired_clicks' => (int) $this->desired_clicks,
            'paid_amount' => $finalCost,
            'discount_percent' => $this->discount_percent,
            'bank_transfer_reference' => $this->payment_method === 'bank_transfer' ? trim((string) $this->bank_transfer_reference) : null,
        ];

        $campaign = AdCampaign::create([
            'user_id' => $user->id,
            'name' => $this->name,
            'campaign_type' => 'user',
            'is_active' => false,
            'approval_status' => 'pending',
            'targeting_rules' => $targetingRules,
            'daily_budget' => $this->daily_budget,
            'budget' => $finalCost,
            'run_until_budget_depleted' => (bool) $this->run_until_budget_depleted,
            'bidding_strategy' => 'cpm',
            'total_impressions' => 0,
            'total_clicks' => 0,
            'start_date' => $this->start_date ?: now()->toDateString(),
            'end_date' => $this->run_until_budget_depleted ? null : $this->end_date,
            'daily_click_limit' => $this->daily_click_limit ?: null,
            'estimated_traffic' => $this->estimated_traffic,
            'available_traffic' => $this->available_traffic,
            'payment_status' => $this->payment_method === 'bank_transfer' ? 'pending' : 'unpaid',
            'payment_provider' => $this->payment_method,
            'external_payment_id' => $this->payment_method === 'bank_transfer' ? trim((string) $this->bank_transfer_reference) : null,
            'is_telegram_promotion' => $this->isTelegramPromotion,
        ]);

        cache()->forget('admin_nav_pending_user_ads');

        try {
            app(GamificationService::class)->updateGoalProgress($user, 'create_ad_campaign', 1);
        } catch (\Throwable $e) {
            // Non-blocking
        }

        if ($this->payment_method === 'balance') {
            if (!$user->deductEarnings($finalCost)) {
                $campaign->delete();
                $this->addError('payment_method', 'Insufficient balance for this campaign.');
                return;
            }
            $campaign->update(['payment_status' => 'paid']);
        }

        // Consume active discount_coupon item(s) once applied to a created campaign
        if ($this->discount_percent > 0) {
            $activeCoupons = $user->inventory()
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->whereHas('reward', fn ($q) => $q->where('type', 'discount_coupon'))
                ->get();

            foreach ($activeCoupons as $couponItem) {
                if ((int) $couponItem->quantity > 1) {
                    $couponItem->update([
                        'quantity' => (int) $couponItem->quantity - 1,
                        'is_active' => false,
                    ]);
                } else {
                    $couponItem->update([
                        'quantity' => 0,
                        'is_active' => false,
                        'expires_at' => now(),
                    ]);
                }
            }
        }

        if ($this->payment_method === 'balance') {
            session()->flash('success', 'Your ad campaign has been paid from your balance ($' . number_format($finalCost, 2) . ') and submitted for admin review.');
            return redirect()->route('user.ads.index');
        }

        if ($this->payment_method === 'bank_transfer') {
            session()->flash('success', 'Your campaign has been submitted with your wire transfer reference. An administrator will verify your transfer and activate the campaign.');
            return redirect()->route('user.ads.index');
        }

        if ($this->payment_method === 'crypto') {
            try {
                $paymentUrl = $cryptomusService->createPayment($finalCost, $campaign->id);
                return redirect()->away($paymentUrl);
            } catch (\Throwable $e) {
                $campaign->update(['payment_status' => 'unpaid']);
                session()->flash('error', 'Campaign saved as Unpaid — crypto gateway could not initialize (' . $e->getMessage() . '). You can pay anytime from Ad Campaigns.');
                return redirect()->route('user.ads.index');
            }
        }

        if ($this->payment_method === 'card') {
            try {
                $gumroadService = app(GumroadService::class);
                $paymentUrl = $gumroadService->createPaymentUrl($finalCost, $campaign->id);
                return redirect()->away($paymentUrl);
            } catch (\Throwable $e) {
                $campaign->update(['payment_status' => 'unpaid']);
                session()->flash('error', 'Campaign saved as Unpaid — card checkout could not initialize (' . $e->getMessage() . '). You can pay anytime from Ad Campaigns.');
                return redirect()->route('user.ads.index');
            }
        }

        return redirect()->route('user.ads.index');
    }

    public function render()
    {
        return view('livewire.user.create-ad-campaign', [
            'countries' => Country::whereNotNull('name')->orderBy('name')->get(),
            'ageRanges' => ['18-24', '25-34', '35-44', '45-54', '55+'],
            'deviceOptions' => [
                'desktop' => 'Desktop',
                'mobile' => 'Mobile',
                'tablet' => 'Tablet',
            ],
            'osOptions' => [
                'windows' => 'Windows',
                'macos' => 'macOS',
                'ios' => 'iOS',
                'android' => 'Android',
                'linux' => 'Linux',
                'other' => 'Other',
            ],
            'bankInstructions' => setting('bank_transfer_instructions', 'Please include your Campaign Name & Email in the wire transfer description and paste your transaction reference below.'),
            'isCryptoConfigured' => $this->isCryptoConfigured(),
            'isCardConfigured' => $this->isCardConfigured(),
        ]);
    }
}
