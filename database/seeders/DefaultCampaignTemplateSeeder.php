<?php

namespace Database\Seeders;

use App\Enums\AdType;
use App\Enums\StepType;
use App\Models\CampaignTemplate;
use Illuminate\Database\Seeder;

class DefaultCampaignTemplateSeeder extends Seeder
{
    public function run(): void
    {
        if (CampaignTemplate::count() > 0) {
            return;
        }

        $allHours = collect(range(0, 23))->map(fn ($h) => sprintf('%02d', $h))->toArray();
        $schedule = collect(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])
            ->map(fn ($day) => ['day_of_week' => $day, 'hours' => $allHours])
            ->toArray();

        $template = CampaignTemplate::create([
            'name' => 'Varsayılan Global Reklam Akışı',
            'slug' => 'default-global-monetization',
            'description' => 'Tüm ülkeler ve cihazlar için 2 adımlı standart reklam ve güvenlik geçiş şablonu.',
            'category' => 'traffic_drive',
            'is_active' => true,
            'sort_order' => 1,
            'targeting_countries' => ['ALL'],
            'targeting_devices' => ['Desktop', 'Mobile', 'Tablet'],
            'targeting_os' => ['Windows', 'macOS', 'iOS', 'Android', 'Linux', 'Other'],
            'campaign_schedule' => $schedule,
            'default_budget' => 100.00,
            'estimated_ctr' => 2.5,
            'estimated_cpc' => 0.50,
            'estimated_reach' => 500000,
            'estimated_conversions' => 5000,
        ]);

        // Step 1: Wait + Captcha + Linked User Pop-under + Banner Slots
        $step1 = $template->campaignTemplateSteps()->create([
            'step_number' => 1,
            'step_type' => StepType::BannerPage,
            'wait_time' => 8,
            'show_popup' => true,
            'show_linked_popup' => true,
        ]);

        $step1->campaignTemplateAds()->create([
            'ad_type' => AdType::Banner,
            'ad_data' => [
                'size' => '728x90',
                'url' => route('register'),
            ],
        ]);

        $step1->campaignTemplateAds()->create([
            'ad_type' => AdType::Banner,
            'ad_data' => [
                'size' => '300x250',
                'url' => route('payout.rates'),
            ],
        ]);

        // Step 2: Final countdown + Linked User Pop-under + Banner Slot
        $step2 = $template->campaignTemplateSteps()->create([
            'step_number' => 2,
            'step_type' => StepType::Interstitial,
            'wait_time' => 6,
            'show_popup' => true,
            'show_linked_popup' => true,
        ]);

        $step2->campaignTemplateAds()->create([
            'ad_type' => AdType::Banner,
            'ad_data' => [
                'size' => '300x250',
                'url' => route('register'),
            ],
        ]);
    }
}
