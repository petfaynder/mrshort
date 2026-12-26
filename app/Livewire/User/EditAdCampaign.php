<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\AdCampaign;
use Illuminate\Support\Facades\Auth;
use App\Enums\CampaignType;
use App\Models\CpmRate;
use App\Models\CpmTier;
use App\Models\Country;
use Carbon\Carbon;

class EditAdCampaign extends Component
{
    protected $layout = 'components.user-dashboard-layout';

    public AdCampaign $adCampaign;
    public $originalPopupUrl; // To track changes for admin approval

    public $name = '';
    public $popup_url = '';
    public $desired_clicks = 1000;
    public $calculated_cost = 0;
    public $selectedCountries = [];
    public $selectedAgeRanges = [];
    public $selectedDevices = [];
    public $selectedOs = [];

    // Zamanlama ve Limitler
    public $start_date;
    public $end_date;
    public $daily_click_limit;
    public $budget = 0;
    public $run_until_budget_depleted = false;

    // Trafik Bilgileri (Salt okunur)
    public $estimated_traffic = 0;
    public $available_traffic = 0;
    public $showConfirmModal = false;

    // Sabit değerler
    public $campaign_type = 'user';
    public $is_active = false;
    public $daily_budget = 1;
    public $bidding_strategy = 'cpm';

    protected $rules = [
        'name' => 'required|string|max:255',
        'popup_url' => 'required|url|max:2048',
        'desired_clicks' => 'required|integer|min:1000',
        'selectedCountries' => 'required|array|min:1',
        'selectedAgeRanges' => 'required|array|min:1',
        'selectedDevices' => 'required|array|min:1',
        'selectedOs' => 'required|array|min:1',
        'daily_budget' => 'nullable|numeric|min:0',
        'budget' => 'nullable|numeric|min:0',
        'run_until_budget_depleted' => 'boolean',
        'start_date' => 'nullable|date',
        'end_date' => 'nullable|date|after_or_equal:start_date|required_if:run_until_budget_depleted,false',
        'daily_click_limit' => 'nullable|integer|min:0',
    ];

    public function mount(AdCampaign $adCampaign)
    {
        $this->adCampaign = $adCampaign;

        if ($this->adCampaign->user_id !== Auth::id()) {
            abort(403);
        }

        $this->name = $this->adCampaign->name;
        $this->campaign_type = $this->adCampaign->campaign_type->value; // Enum'dan string değer al
        $this->is_active = $this->adCampaign->is_active;

        // Targeting rules
        $targetingRules = $this->adCampaign->targeting_rules;
        $this->selectedCountries = $targetingRules['countries'] ?? [];
        $this->selectedAgeRanges = $targetingRules['age_ranges'] ?? [];
        $this->selectedDevices = $targetingRules['devices'] ?? [];
        $this->selectedOs = $targetingRules['os'] ?? [];

        // Scheduling and Limits
        $this->start_date = $this->adCampaign->start_date?->format('Y-m-d');
        $this->end_date = $this->adCampaign->end_date?->format('Y-m-d');
        $this->daily_click_limit = $this->adCampaign->daily_click_limit;
        $this->budget = $this->adCampaign->budget;
        $this->run_until_budget_depleted = $this->adCampaign->run_until_budget_depleted;
        $this->daily_budget = $this->adCampaign->daily_budget;

        // Get popup_url from AdCampaign's targeting_rules
        $this->popup_url = $targetingRules['popup_url'] ?? '';
        $this->originalPopupUrl = $this->popup_url; // Store original URL

        // Load desired_clicks from targeting_rules (or fall back to estimated_traffic)
        $this->desired_clicks = $targetingRules['desired_clicks'] ?? $this->adCampaign->estimated_traffic ?? 1000;

        $this->calculateCostAndTraffic();
    }

    public function updatedDesiredClicks()
    {
        $this->calculateCostAndTraffic();
    }

    public function updatedSelectedCountries()
    {
        $this->calculateCostAndTraffic();
    }

    public function updatedSelectedAgeRanges()
    {
        $this->calculateCostAndTraffic();
    }

    public function updatedSelectedDevices()
    {
        $this->calculateCostAndTraffic();
    }

    public function updatedSelectedOs()
    {
        $this->calculateCostAndTraffic();
    }

    public function openConfirmationModal()
    {
        $this->validate();
        $this->showConfirmModal = true;
    }

    public function calculateCostAndTraffic()
    {
        $baseAdvertiserCpmRate = CpmRate::whereNull('country_id')->whereNull('cpm_tier_id')->first()?->advertiser_rate ?? 1.00;
        $averageAdvertiserCpmRate = $baseAdvertiserCpmRate;

        if (!empty($this->selectedCountries)) {
            $totalAdvertiserCpmRate = 0;
            $countryCount = 0;
            foreach ($this->selectedCountries as $isoCode) {
                $country = Country::where('iso_code', $isoCode)->first();
                if ($country) {
                    $cpmRate = CpmRate::where('country_id', $country->id)->first();
                    if ($cpmRate && $cpmRate->advertiser_rate !== null) {
                        $totalAdvertiserCpmRate += $cpmRate->advertiser_rate;
                    } elseif ($country->cpmTier) {
                        $tierCpmRate = CpmRate::where('cpm_tier_id', $country->cpmTier->id)->first();
                        $totalAdvertiserCpmRate += $tierCpmRate->advertiser_rate ?? $country->cpmTier->advertiser_cpm_rate ?? 1.00;
                    } else {
                        $totalAdvertiserCpmRate += $baseAdvertiserCpmRate;
                    }
                } else {
                    $totalAdvertiserCpmRate += $baseAdvertiserCpmRate;
                }
                $countryCount++;
            }
            $averageAdvertiserCpmRate = $countryCount > 0 ? $totalAdvertiserCpmRate / $countryCount : $baseAdvertiserCpmRate;
        }

        $estimatedImpressions = $this->desired_clicks;
        $this->calculated_cost = ($estimatedImpressions / 1000) * $averageAdvertiserCpmRate;
        // Daily budget calculation might need adjustment based on total budget and duration
        // For now, keep it simple or remove if not directly used for display
        // $this->daily_budget = max(1, ceil($this->calculated_cost / 30));

        $this->available_traffic = 0;
        if (!empty($this->selectedCountries)) {
            $trafficPerCountry = 100000;
            $this->available_traffic = count($this->selectedCountries) * $trafficPerCountry;
        } else {
            $this->available_traffic = 500000;
        }
        $this->estimated_traffic = min($this->desired_clicks * 2, $this->available_traffic);
    }

    public function updateCampaign()
    {
        // Lock desired_clicks to the originally purchased package to prevent free click inflation
        $existingRules = is_array($this->adCampaign->targeting_rules) ? $this->adCampaign->targeting_rules : [];
        $lockedDesiredClicks = (int) ($existingRules['desired_clicks'] ?? $this->adCampaign->estimated_traffic ?? 1000);
        $this->desired_clicks = $lockedDesiredClicks;

        $this->validate();

        if (setting('url_safety_enabled', false)) {
            $safetyErrors = app(\App\Services\LinkValidationService::class)->checkUrlSafety($this->popup_url);
            if (!empty($safetyErrors)) {
                $this->addError('popup_url', implode(' ', $safetyErrors));
                $this->showConfirmModal = false;
                return;
            }
        }

        // Prevent converting a non-Telegram campaign into a Telegram promotion without paying the +25% Telegram premium
        $telegramService = app(\App\Services\TelegramBonusService::class);
        if (!$this->adCampaign->is_telegram_promotion && $telegramService->isTelegramPromotionUrl($this->popup_url)) {
            $this->addError('popup_url', 'Telegram promotion URLs require a Telegram Promotion campaign (+25% tier). Please create a new Telegram campaign.');
            $this->showConfirmModal = false;
            return;
        }

        $needsAdminApproval = false;
        $wasRejected = $this->adCampaign->approval_status === 'rejected';

        // Re-submit for approval if URL changed OR if campaign was rejected
        if ($this->popup_url !== $this->originalPopupUrl || $wasRejected) {
            $needsAdminApproval = true;
        }

        $updatedTargetingRules = array_merge($existingRules, [
            'countries' => array_values($this->selectedCountries),
            'age_ranges' => array_values($this->selectedAgeRanges),
            'devices' => array_values($this->selectedDevices),
            'os' => array_values($this->selectedOs),
            'popup_url' => $this->popup_url,
            'is_popup_campaign' => true,
            'popup_title' => $this->name,
            'popup_content' => 'This is a user pop-up ad.',
            'desired_clicks' => $lockedDesiredClicks,
        ]);

        $updateData = [
            'name' => $this->name,
            'campaign_type' => $this->campaign_type,
            'is_active' => $needsAdminApproval ? false : $this->adCampaign->is_active,
            'targeting_rules' => $updatedTargetingRules,
            'daily_budget' => $this->daily_budget,
            'run_until_budget_depleted' => $this->run_until_budget_depleted,
            'bidding_strategy' => $this->bidding_strategy,
            'start_date' => $this->start_date,
            'end_date' => $this->run_until_budget_depleted ? null : $this->end_date,
            'daily_click_limit' => $this->daily_click_limit ?: null,
            'estimated_traffic' => $this->estimated_traffic,
            'available_traffic' => $this->available_traffic,
        ];

        // Reset approval status if campaign needs re-approval
        if ($needsAdminApproval) {
            $updateData['approval_status'] = 'pending';
            $updateData['rejection_reason'] = null;
            $updateData['approved_at'] = null;
        }

        $this->adCampaign->update($updateData);

        if ($wasRejected) {
            session()->flash('success', 'Your campaign has been re-submitted for approval.');
        } elseif ($needsAdminApproval) {
            session()->flash('success', 'Your ad campaign has been updated. Awaiting admin approval due to URL change!');
        } else {
            session()->flash('success', 'Ad campaign successfully updated.');
        }

        return redirect()->route('user.ads.index');
    }

    public function render()
    {
        return view('livewire.user.edit-ad-campaign', [
            'countries' => Country::whereNotNull('name')->orderBy('name')->get(),
            'ageRanges' => ['18-24', '25-34', '35-44', '45-54', '55+'],
            'deviceOptions' => [
                'desktop' => '💻 Desktop',
                'mobile' => '📱 Mobile',
                'tablet' => '📟 Tablet',
            ],
            'osOptions' => [
                'ios' => '🍎 iOS',
                'android' => '🤖 Android',
                'windows' => '🪟 Windows',
                'macos' => '💻 macOS',
                'linux' => '🐧 Linux',
                'other' => 'Other',
            ],
        ]);
    }
}
