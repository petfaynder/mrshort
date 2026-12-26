<?php

namespace App\Livewire\User;

use App\Models\AdCampaign;
use App\Models\Country;
use App\Models\CpmRate;
use App\Services\LinkValidationService;
use App\Services\TelegramBonusService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class EditAdCampaign extends Component
{
    protected $layout = 'components.user-dashboard-layout';

    public AdCampaign $adCampaign;
    public $originalPopupUrl;

    public $name = '';
    public $popup_url = '';
    public $desired_clicks = 1000;

    #[Locked]
    public $calculated_cost = 0;

    public $selectedCountries = [];
    public $selectedAgeRanges = [];
    public $selectedDevices = [];
    public $selectedOs = [];

    public $start_date;
    public $end_date;
    public $daily_click_limit;
    public $budget = 0;
    public $run_until_budget_depleted = false;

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

    protected $rules = [
        'name' => 'required|string|max:255',
        'popup_url' => 'required|url|max:2048',
        'desired_clicks' => 'required|integer|min:1000',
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
    ];

    public function mount(AdCampaign $adCampaign): void
    {
        $this->adCampaign = $adCampaign;

        if ($this->adCampaign->user_id !== Auth::id()) {
            abort(403);
        }

        $this->name = $this->adCampaign->name;
        $this->campaign_type = $this->adCampaign->campaign_type->value;
        $this->is_active = $this->adCampaign->is_active;

        $targetingRules = is_array($this->adCampaign->targeting_rules) ? $this->adCampaign->targeting_rules : [];
        $this->selectedCountries = $targetingRules['countries'] ?? [];
        $this->selectedAgeRanges = $targetingRules['age_ranges'] ?? ['18-24', '25-34', '35-44', '45-54', '55+'];
        $this->selectedDevices = $targetingRules['devices'] ?? [];
        $this->selectedOs = $targetingRules['os'] ?? [];

        $this->start_date = $this->adCampaign->start_date?->format('Y-m-d');
        $this->end_date = $this->adCampaign->end_date?->format('Y-m-d');
        $this->daily_click_limit = $this->adCampaign->daily_click_limit;
        $this->budget = (float) ($targetingRules['paid_amount'] ?? $this->adCampaign->budget ?? 0);
        $this->run_until_budget_depleted = (bool) $this->adCampaign->run_until_budget_depleted;
        $this->daily_budget = $this->adCampaign->daily_budget;

        $this->popup_url = $targetingRules['popup_url'] ?? $targetingRules['url'] ?? '';
        $this->originalPopupUrl = $this->popup_url;

        $this->desired_clicks = (int) ($targetingRules['desired_clicks'] ?? $this->adCampaign->estimated_traffic ?? 1000);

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

    public function openConfirmationModal(): void
    {
        $this->validate();
        $this->showConfirmModal = true;
    }

    protected function computeAverageAdvertiserCpm(array $isoCodes): float
    {
        $base = (float) (CpmRate::whereNull('country_id')->whereNull('cpm_tier_id')->first()?->advertiser_rate ?? 1.00);
        if (empty($isoCodes)) {
            return $base;
        }

        $total = 0.0;
        $count = 0;
        foreach ($isoCodes as $isoCode) {
            $country = Country::with('cpmTier')->where('iso_code', $isoCode)->first();
            if ($country) {
                $cpmRate = CpmRate::where('country_id', $country->id)->first();
                if ($cpmRate && $cpmRate->advertiser_rate !== null && (float) $cpmRate->advertiser_rate > 0) {
                    $total += (float) $cpmRate->advertiser_rate;
                } elseif ($country->cpmTier) {
                    $tierCpmRate = CpmRate::where('cpm_tier_id', $country->cpmTier->id)->first();
                    $total += (float) ($tierCpmRate->advertiser_rate ?? $country->cpmTier->advertiser_cpm_rate ?? 1.00);
                } else {
                    $total += $base;
                }
            } else {
                $total += $base;
            }
            $count++;
        }

        return $count > 0 ? ($total / $count) : $base;
    }

    public function calculateCostAndTraffic(): void
    {
        $existingRules = is_array($this->adCampaign->targeting_rules) ? $this->adCampaign->targeting_rules : [];
        $lockedClicks = (int) ($existingRules['desired_clicks'] ?? $this->desired_clicks ?: 1000);

        $avgCpm = $this->computeAverageAdvertiserCpm((array) $this->selectedCountries);
        $cost = ($lockedClicks / 1000) * $avgCpm;

        if ($this->adCampaign->is_telegram_promotion) {
            $cost *= app(TelegramBonusService::class)->getAdvertiserTelegramMultiplier();
        }

        $this->calculated_cost = round(max(1.00, $cost), 2);
        $this->available_traffic = !empty($this->selectedCountries) ? count($this->selectedCountries) * 100000 : 500000;
        $this->estimated_traffic = min($lockedClicks * 2, $this->available_traffic);
    }

    public function updateCampaign()
    {
        $existingRules = is_array($this->adCampaign->targeting_rules) ? $this->adCampaign->targeting_rules : [];
        $lockedDesiredClicks = (int) ($existingRules['desired_clicks'] ?? $this->adCampaign->estimated_traffic ?? 1000);
        $this->desired_clicks = $lockedDesiredClicks;

        $rawUrl = trim((string) $this->popup_url);
        if ($rawUrl !== '' && !preg_match('~^https?://~i', $rawUrl)) {
            $this->popup_url = 'https://' . $rawUrl;
        }

        $this->validate();

        $validator = app(LinkValidationService::class);
        $domainErrors = $validator->validate((string) $this->popup_url);
        if (!empty($domainErrors)) {
            $this->addError('popup_url', $domainErrors[0]);
            $this->showConfirmModal = false;
            return;
        }

        if (setting('url_safety_enabled', false)) {
            $safetyErrors = $validator->checkUrlSafety((string) $this->popup_url);
            if (!empty($safetyErrors)) {
                $this->addError('popup_url', implode(' ', $safetyErrors));
                $this->showConfirmModal = false;
                return;
            }
        }

        $telegramService = app(TelegramBonusService::class);
        if (!$this->adCampaign->is_telegram_promotion && $telegramService->isTelegramPromotionUrl((string) $this->popup_url)) {
            $this->addError('popup_url', 'Telegram promotion URLs require a Telegram Promotion campaign (+25% tier). Please create a new Telegram campaign.');
            $this->showConfirmModal = false;
            return;
        }

        // Prevent Tier-3 -> Tier-1 country swap arbitrage on paid campaigns
        if (($this->adCampaign->payment_status ?? 'unpaid') === 'paid') {
            $originalCountries = (array) ($existingRules['countries'] ?? []);
            $originalAvgCpm = $this->computeAverageAdvertiserCpm($originalCountries);
            $newAvgCpm = $this->computeAverageAdvertiserCpm((array) $this->selectedCountries);

            if ($newAvgCpm > $originalAvgCpm + 0.01) {
                $this->addError('selectedCountries', 'Selected countries have a higher CPM rate ($' . number_format($newAvgCpm, 2) . ') than your purchased tier ($' . number_format($originalAvgCpm, 2) . '). Keep countries within your paid tier or create a new campaign.');
                $this->showConfirmModal = false;
                return;
            }
        }

        $this->calculateCostAndTraffic();

        $wasRejected = $this->adCampaign->approval_status === 'rejected';
        $needsAdminApproval = ($this->popup_url !== $this->originalPopupUrl) || $wasRejected;

        $updatedTargetingRules = array_merge($existingRules, [
            'countries' => array_values($this->selectedCountries),
            'age_ranges' => array_values($this->selectedAgeRanges ?: ['18-24', '25-34', '35-44', '45-54', '55+']),
            'devices' => array_values($this->selectedDevices),
            'os' => array_values($this->selectedOs),
            'popup_url' => $this->popup_url,
            'is_popup_campaign' => true,
            'popup_title' => $this->name,
            'desired_clicks' => $lockedDesiredClicks,
        ]);

        // If still unpaid, keep paid_amount updated to current cost
        if (($this->adCampaign->payment_status ?? 'unpaid') !== 'paid') {
            $updatedTargetingRules['paid_amount'] = $this->calculated_cost;
        }

        $updateData = [
            'name' => $this->name,
            'is_active' => $needsAdminApproval ? false : $this->adCampaign->is_active,
            'targeting_rules' => $updatedTargetingRules,
            'daily_budget' => $this->daily_budget,
            'budget' => ($this->adCampaign->payment_status === 'paid') ? $this->adCampaign->budget : $this->calculated_cost,
            'run_until_budget_depleted' => (bool) $this->run_until_budget_depleted,
            'start_date' => $this->start_date,
            'end_date' => $this->run_until_budget_depleted ? null : $this->end_date,
            'daily_click_limit' => $this->daily_click_limit ?: null,
            'estimated_traffic' => $this->estimated_traffic,
            'available_traffic' => $this->available_traffic,
        ];

        if ($needsAdminApproval) {
            $updateData['approval_status'] = 'pending';
            $updateData['rejection_reason'] = null;
            $updateData['approved_at'] = null;
        }

        $this->adCampaign->update($updateData);
        cache()->forget('admin_nav_pending_user_ads');

        if ($wasRejected) {
            session()->flash('success', 'Your campaign has been re-submitted for approval.');
        } elseif ($needsAdminApproval) {
            session()->flash('success', 'Your ad campaign has been updated and queued for admin URL review.');
        } else {
            session()->flash('success', 'Ad campaign updated.');
        }

        return redirect()->route('user.ads.index');
    }

    public function render()
    {
        return view('livewire.user.edit-ad-campaign', [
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
        ]);
    }
}
