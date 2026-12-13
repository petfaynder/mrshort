<?php

namespace App\Livewire\User;

use Livewire\Component;
use App\Models\AdCampaign;
use App\Models\Country;
use App\Models\CampaignTemplate; // Added for potential future use
use App\Models\CampaignTemplateStep; // Added for potential future use
use App\Models\CampaignTemplateAd; // Added for potential future use
use App\Models\CpmRate;
use App\Models\CpmTier; // Add this import
use Illuminate\Support\Facades\Auth;
use App\Enums\CampaignType;
use App\Enums\StepType;
use App\Enums\AdType;
use Carbon\Carbon; // Add this import
use App\Services\CryptomusService; // Add Service
use App\Services\GumroadService; // Add Gumroad Service
use App\Services\LinkValidationService; // For URL safety check
use Illuminate\Support\Facades\Log; // Add Log

class CreateAdCampaign extends Component
{
    protected $layout = 'components.user-dashboard-layout';

    public $name = '';
    public $popup_url = '';
    public $desired_clicks = 1000;
    public $calculated_cost = 0;
    public $selectedCountries = [];
    public $selectedAgeRanges = []; // Yeni: Hedef yaş grupları

    // Zamanlama ve Limitler
    public $start_date;
    public $end_date;
    public $daily_click_limit;
    public $budget = 0; // Yeni: Toplam bütçe
    public $run_until_budget_depleted = false; // Yeni: Bakiye bitene kadar devam et

    public $payment_method = 'balance'; // Default to balance

    // Yeni: Hedefleme seçenekleri
    public $selectedDevices = [];
    public $selectedOs = [];

    // Trafik Bilgileri (Salt okunur)
    public $estimated_traffic = 0;
    public $available_traffic = 0;
    public $showConfirmModal = false;

    // Sabit değerler
    public $campaign_type = 'user';
    public $is_active = false; // Admin onayı bekleniyor
    public $daily_budget = 1; // Minimum başlangıç bütçesi
    public $bidding_strategy = 'cpm'; // Pop-up'lar için CPM daha uygun olabilir

    // Telegram Promotion Detection
    public $isTelegramPromotion = false;
    public $manualTelegramPromotion = false; // User manually declares Telegram promotion

    protected $rules = [
        'name' => 'required|string|max:255',
        'popup_url' => 'required|url|max:2048',
        'desired_clicks' => 'required|integer|min:1000',
        'selectedCountries' => 'required|array|min:1', // Ülke seçimi zorunlu
        'selectedAgeRanges' => 'required|array|min:1', // Yaş grubu seçimi zorunlu
        'selectedDevices' => 'required|array|min:1', // Cihaz seçimi zorunlu
        'selectedOs' => 'required|array|min:1', // İşletim sistemi seçimi zorunlu
        'daily_budget' => 'nullable|numeric|min:0', // Günlük bütçe 0 olabilir (limitsiz)
        'budget' => 'nullable|numeric|min:0', // Toplam bütçe 0 olabilir (limitsiz)
        'run_until_budget_depleted' => 'boolean',
        'start_date' => 'nullable|date',
        'end_date' => 'nullable|date|after_or_equal:start_date|required_if:run_until_budget_depleted,false',
        'daily_click_limit' => 'nullable|integer|min:0', // Günlük tıklama limiti 0 olabilir (limitsiz)
        'payment_method' => 'required|in:balance,crypto,card',
    ];

    public function mount()
    {
        $this->start_date = Carbon::now()->format('Y-m-d');
        $this->calculateCostAndTraffic();

        // Initialize payment method based on balance availability
        if ($this->isBalancePaymentAvailable()) {
            $this->payment_method = 'balance';
        } else {
            $this->payment_method = 'crypto'; // Default to crypto if balance insufficient
        }
    }

    public function isBalancePaymentAvailable()
    {
        $user = Auth::user();
        // Check if user has enough balance (min $10 and covers cost)
        // Note: calculated_cost might be 0 initially or change, so this check is dynamic in frontend
        // Here we just check the minimum requirement to be safe or just return true and let validation handle specific cost
        return $user->earnings >= 10;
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

    public function updatedPopupUrl()
    {
        // Check if popup_url is a Telegram promotion URL (auto-detect)
        $telegramService = app(\App\Services\TelegramBonusService::class);
        $autoDetected = $telegramService->isTelegramPromotionUrl($this->popup_url);
        
        // Combine auto-detection with manual selection
        $this->isTelegramPromotion = $autoDetected || $this->manualTelegramPromotion;
        $this->calculateCostAndTraffic();
    }

    public function updatedManualTelegramPromotion()
    {
        // When user manually toggles, recalculate
        $telegramService = app(\App\Services\TelegramBonusService::class);
        $autoDetected = $telegramService->isTelegramPromotionUrl($this->popup_url);
        
        $this->isTelegramPromotion = $autoDetected || $this->manualTelegramPromotion;
        $this->calculateCostAndTraffic();
    }

    public function openConfirmationModal()
    {
        $this->validate();
        $this->showConfirmModal = true;
    }

    public function calculateCostAndTraffic()
    {
        $baseAdvertiserCpmRate = CpmRate::whereNull('country_id')->whereNull('cpm_tier_id')->first()?->advertiser_rate ?? 1.00; // Genel varsayılan Reklamveren CPM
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
                        $totalAdvertiserCpmRate += $tierCpmRate->advertiser_rate ?? $country->cpmTier->default_advertiser_cpm_rate;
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

        // Maliyet hesaplama
        $estimatedImpressions = $this->desired_clicks; // Basitlik adına tıklama = gösterim varsayımı
        $baseCost = ($estimatedImpressions / 1000) * $averageAdvertiserCpmRate;
        
        // Apply Telegram promotion premium (+25%)
        if ($this->isTelegramPromotion) {
            $telegramService = app(\App\Services\TelegramBonusService::class);
            $this->calculated_cost = $baseCost * $telegramService->getAdvertiserTelegramMultiplier();
        } else {
            $this->calculated_cost = $baseCost;
        }
        
        $this->daily_budget = max(1, ceil($this->calculated_cost / 30)); // Aylık maliyetin 1/30'u günlük bütçe, min 1$

        // Tahmini ve Mevcut Trafik hesaplaması (Basit bir örnek)
        // Gerçekte bu, daha karmaşık algoritmalar ve veritabanı sorguları gerektirecektir.
        $this->available_traffic = 0;
        if (!empty($this->selectedCountries)) {
            // Her ülke için varsayılan bir trafik değeri atayalım
            $trafficPerCountry = 100000; // Örnek
            $this->available_traffic = count($this->selectedCountries) * $trafficPerCountry;
        } else {
            $this->available_traffic = 500000; // Tüm ülkeler için varsayılan
        }
        // Yaş grupları da trafiği etkileyebilir, şimdilik basit tutalım
        $this->estimated_traffic = min($this->desired_clicks * 2, $this->available_traffic); // İstenen tıklamanın 2 katı veya mevcut trafikten az
    }

    public function createCampaign(CryptomusService $cryptomusService)
    {
        $this->validate();

        // Safety check: validate popup_url against malware/phishing databases
        if (setting('url_safety_enabled', false)) {
            $safetyErrors = app(LinkValidationService::class)->checkUrlSafety($this->popup_url);
            if (!empty($safetyErrors)) {
                $this->addError('popup_url', implode(' ', $safetyErrors));
                return;
            }
        }

        $user = Auth::user();

        // Check Balance if payment method is balance
        if ($this->payment_method === 'balance') {
            if ($user->earnings < 10) {
                $this->addError('payment_method', 'Minimum balance of $10.00 is required.');
                return;
            }
            if ($user->earnings < $this->calculated_cost) {
                $this->addError('payment_method', 'Insufficient balance to cover the estimated cost.');
                return;
            }
        }

        $targetingRules = [
            'countries' => $this->selectedCountries,
            'age_ranges' => $this->selectedAgeRanges,
            'devices' => $this->selectedDevices,
            'os' => $this->selectedOs,
        ];

        $campaign = AdCampaign::create([
            'user_id' => $user->id,
            'name' => $this->name,
            'campaign_type' => $this->campaign_type,
            'is_active' => false, // Initially false
            'targeting_rules' => $targetingRules,
            'daily_budget' => $this->daily_budget,
            'budget' => $this->budget,
            'run_until_budget_depleted' => $this->run_until_budget_depleted,
            'bidding_strategy' => $this->bidding_strategy,
            'total_impressions' => 0,
            'total_clicks' => 0,
            'start_date' => $this->start_date,
            'end_date' => $this->run_until_budget_depleted ? null : $this->end_date, // Bakiye bitene kadar devam ediyorsa bitiş tarihi null
            'daily_click_limit' => $this->daily_click_limit,
            'estimated_traffic' => $this->estimated_traffic,
            'available_traffic' => $this->available_traffic,
            'payment_status' => 'unpaid', // Set initial status
            'payment_provider' => $this->payment_method,
            'is_telegram_promotion' => $this->isTelegramPromotion,
        ]);

        // Handle Payment
        if ($this->payment_method === 'balance') {
            if (!$user->deductEarnings((float) $this->calculated_cost)) {
                $campaign->delete();
                $this->addError('payment_method', 'Insufficient balance for this campaign.');
                return;
            }
            $campaign->update(['payment_status' => 'paid']);
        } elseif ($this->payment_method === 'crypto') {
            try {
                $paymentUrl = $cryptomusService->createPayment($this->calculated_cost, $campaign->id);
                return redirect($paymentUrl);
            } catch (\Exception $e) {
                $this->addError('payment_method', 'Failed to initiate crypto payment: ' . $e->getMessage());
                // Optionally delete campaign or mark as failed
                $campaign->update(['payment_status' => 'failed']);
                return;
            }
        } elseif ($this->payment_method === 'card') {
            try {
                $gumroadService = app(GumroadService::class);
                $paymentUrl = $gumroadService->createPaymentUrl($this->calculated_cost, $campaign->id);
                return redirect($paymentUrl);
            } catch (\Exception $e) {
                $this->addError('payment_method', 'Failed to initiate card payment: ' . $e->getMessage());
                $campaign->update(['payment_status' => 'failed']);
                return;
            }
        }

        // Pop-up reklam içeriğini doğrudan AdCampaign modelinde saklayalım.
        // Bunun için ad_campaigns tablosuna 'popup_ad_data' (json) ve 'is_popup_campaign' (boolean)
        // gibi sütunlar eklenmesi gerekecektir.
        // Şimdilik bu kısmı yorum satırı yapıp, daha sonra migrasyon ile sütunları ekleyeceğiz.
        // $campaign->update([
        //     'is_popup_campaign' => true,
        //     'popup_ad_data' => [
        //         'title' => $this->name,
        //         'content' => 'Bu bir kullanıcı pop-up reklamıdır.',
        //         'url' => $this->popup_url,
        //     ],
        // ]);
        // Geçici olarak, pop-up URL'sini AdCampaign'in targeting_rules'ına ekleyebiliriz
        // veya AdCampaign modeline yeni bir sütun ekleyebiliriz.
        // Kullanıcının isteği doğrultusunda, AdCampaign'in kendisi bir pop-up kampanyası olarak işaretlenecek
        // ve pop-up verileri doğrudan AdCampaign'de saklanacaktır.
        // Bu, daha sonra CampaignTemplateResource'da bu pop-up'ları seçmek için kullanılacaktır.

        // Şimdilik, AdCampaign'in targeting_rules'ına pop-up URL'sini ekleyelim.
        // Ancak bu ideal bir çözüm değil, yeni bir migrasyon ile özel sütunlar eklemek daha doğru olacaktır.
        $campaign->update([
            'targeting_rules' => array_merge($targetingRules, [
                'popup_url' => $this->popup_url,
                'is_popup_campaign' => true, // Bu kampanyanın bir pop-up kampanyası olduğunu işaretle
                'popup_title' => $this->name,
                'popup_content' => 'This is a user pop-up ad.',
                'desired_clicks' => $this->desired_clicks, // Store desired clicks for edit page
            ]),
        ]);

        session()->flash('success', '🎉 Your ad campaign has been created and payment has been taken from your balance. Awaiting admin approval!');

        return redirect()->route('user.ads.index');
    }

    public function render()
    {
        return view('livewire.user.create-ad-campaign', [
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
