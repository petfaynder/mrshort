<?php

namespace Tests\Feature;

use App\Livewire\Admin\ReportsManager as AdminReportsManager;
use App\Livewire\AdminDashboardStats;
use App\Livewire\User\CreateAdCampaign;
use App\Livewire\User\EditAdCampaign;
use App\Livewire\User\Inventory;
use App\Livewire\User\ReportsManager as UserReportsManager;
use App\Livewire\User\Settings;
use App\Livewire\User\Withdrawals;
use App\Models\AdCampaign;
use App\Models\CampaignTemplate;
use App\Models\Country;
use App\Models\GamificationReward;
use App\Models\Link;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\UserInventory;
use App\Models\UserVipHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionReadinessEndToEndTest extends TestCase
{
    use RefreshDatabase;

    public function test_ensure_defaults_and_full_advertising_monetization_lifecycle(): void
    {
        $this->artisan('app:ensure-defaults')->assertExitCode(0);

        $this->assertGreaterThan(0, CampaignTemplate::where('is_active', true)->count());
        $template = CampaignTemplate::where('is_active', true)->first();

        // Ensure a known country exists for targeting
        $us = Country::firstOrCreate(['iso_code' => 'US'], ['name' => 'United States']);

        // Configure popup weight to 0% admin so user campaign is always selected when eligible
        SiteSetting::updateOrCreate(['key' => 'popup_admin_weight'], ['group' => 'advertising', 'value' => '0', 'type' => 'number']);
        SiteSetting::updateOrCreate(['key' => 'popup_user_campaigns_enabled'], ['group' => 'advertising', 'value' => '1', 'type' => 'boolean']);
        SiteSetting::updateOrCreate(['key' => 'default_cpm_rate'], ['group' => 'earnings', 'value' => '4.00', 'type' => 'number']);
        SiteSetting::clearCache();

        // 1. Advertiser creates campaign paid from earnings balance
        $advertiser = User::factory()->create([
            'link_earnings' => 25.00,
            'referral_earnings' => 0.00,
        ]);

        Livewire::actingAs($advertiser)
            ->test(CreateAdCampaign::class)
            ->set('name', 'Tech SaaS Launch')
            ->set('popup_url', 'https://advertiser-target.example.com/offer')
            ->set('desired_clicks', 1000)
            ->set('selectedCountries', ['US'])
            ->set('selectedAgeRanges', ['18-24'])
            ->set('selectedDevices', ['desktop'])
            ->set('selectedOs', ['windows'])
            ->set('run_until_budget_depleted', true)
            ->set('payment_method', 'balance')
            ->call('createCampaign');

        $campaign = AdCampaign::where('user_id', $advertiser->id)->firstOrFail();
        $this->assertSame('paid', $campaign->payment_status);
        $this->assertSame('pending', $campaign->approval_status);
        $this->assertFalse($campaign->is_active);
        $this->assertSame('https://advertiser-target.example.com/offer', $campaign->popup_url);
        $this->assertLessThan(25.00, $advertiser->fresh()->earnings);

        // Verify EditAdCampaign locks desired_clicks against free click inflation
        Livewire::actingAs($advertiser)
            ->test(EditAdCampaign::class, ['adCampaign' => $campaign])
            ->set('desired_clicks', 999999)
            ->call('updateCampaign');

        $this->assertSame(1000, $campaign->fresh()->desired_clicks);

        // 2. Admin approves & activates campaign (set desired_clicks to 1 to test auto-depletion)
        $rules = $campaign->fresh()->targeting_rules;
        $rules['desired_clicks'] = 1;
        $campaign->update([
            'approval_status' => 'approved',
            'approved_at' => now(),
            'is_active' => true,
            'targeting_rules' => $rules,
        ]);

        // 3. Publisher creates a shortlink & visitor traverses ad flow
        $publisher = User::factory()->create([
            'link_earnings' => 0,
            'referral_earnings' => 0,
            'monthly_earnings' => 0,
        ]);

        $link = Link::create([
            'user_id' => $publisher->id,
            'original_url' => 'https://destination.example.org/file',
            'code' => 'pub123',
            'campaign_template_id' => $template->id,
        ]);

        // Visitor hits /{code} with Windows Desktop UA & CF-IPCountry: US
        $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36';
        $redirectRes = $this->withHeaders([
            'User-Agent' => $ua,
            'CF-IPCountry' => 'US',
        ])->get('/pub123');

        $redirectRes->assertRedirect();

        // Step 1 renders advertiser's pop-under URL (proving popup_url key & case-insensitive device/OS targeting work!)
        $stepRes = $this->withHeaders([
            'User-Agent' => $ua,
            'CF-IPCountry' => 'US',
        ])->get("/link/pub123/step/1?campaignTemplateId={$template->id}");

        $stepRes->assertOk();
        $stepRes->assertSee('https://advertiser-target.example.com/offer', false);
        $this->assertSame(1, (int) $campaign->fresh()->total_impressions);

        // Visitor triggers pop-under click tracking -> increments total_clicks and auto-deactivates at desired_clicks=1
        $trackRes = $this->postJson("/ads/track-click/popup/{$campaign->id}?source=user&userPopupCampaignId={$campaign->id}");
        $trackRes->assertOk()->assertJson(['success' => true]);

        $campaign->refresh();
        $this->assertSame(1, (int) $campaign->total_clicks);
        $this->assertFalse($campaign->is_active);

        // Visitor completes final redirect -> records LinkClick, increments links.clicks, credits publisher & VIP history
        $completeRes = $this->get('/link/pub123/complete');
        $completeRes->assertRedirect('https://destination.example.org/file');

        $this->assertSame(1, (int) $link->fresh()->clicks);
        $this->assertGreaterThan(0.0, $publisher->fresh()->earnings);
        $this->assertGreaterThan(0.0, (float) $publisher->fresh()->monthly_earnings);
        $this->assertGreaterThan(0.0, (float) UserVipHistory::getCurrentMonth($publisher->id)->earnings);
    }

    public function test_user_panel_security_settings_tools_and_api_endpoints(): void
    {
        $this->artisan('app:ensure-defaults')->assertExitCode(0);

        $userA = User::factory()->create([
            'password' => Hash::make('OldPassword123!'),
            'gamification_points' => 500,
            'link_earnings' => 10.00,
            'referral_code' => 'USERACOD',
        ]);
        $userB = User::factory()->create([
            'referral_code' => 'USERBCOD',
        ]);

        // 1. IDOR protection on User\ReportsManager
        Livewire::actingAs($userB)
            ->test(UserReportsManager::class, ['user' => $userA->id])
            ->assertForbidden();

        // 2. IDOR protection & Points-to-Money conversion on User\Inventory
        $reward = GamificationReward::create([
            'name' => 'Test Booster',
            'description' => 'XP Boost',
            'type' => 'xp_booster',
            'value' => 50,
            'is_active' => true,
        ]);
        $itemA = UserInventory::create([
            'user_id' => $userA->id,
            'reward_id' => $reward->id,
            'quantity' => 1,
            'is_active' => false,
        ]);

        Livewire::actingAs($userB)
            ->test(Inventory::class)
            ->call('useReward', $itemA->id);

        $this->assertFalse((bool) $itemA->fresh()->is_active);

        Livewire::actingAs($userA)
            ->test(Inventory::class)
            ->set('pointsToConvert', 200)
            ->call('confirmConversion');

        $this->assertSame(300, (int) $userA->fresh()->gamification_points);
        $this->assertEqualsWithDelta(12.00, $userA->fresh()->earnings, 0.001);

        // 3. Settings password update & Crypto payment pre-fill into Withdrawals
        Livewire::actingAs($userA)
            ->test(Settings::class)
            ->set('currentPassword', 'OldPassword123!')
            ->set('newPassword', 'NewSecurePass456!')
            ->set('newPassword_confirmation', 'NewSecurePass456!')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('NewSecurePass456!', $userA->fresh()->password));

        Livewire::actingAs($userA)
            ->test(Settings::class)
            ->set('paymentMethod', 'crypto')
            ->set('cryptoWallet', 'T9yD14Nj9j7xAB4dbGeiX9h8unkKHxuWwb')
            ->call('updatePaymentSettings')
            ->assertHasNoErrors();

        Livewire::actingAs($userA->fresh())
            ->test(Withdrawals::class)
            ->assertSet('payment_method', 'Crypto')
            ->assertSet('crypto_wallet', 'T9yD14Nj9j7xAB4dbGeiX9h8unkKHxuWwb');

        // 4. Developer Tools & Quick Redirect & Stats view
        $this->actingAs($userA)->get('/user/tools')->assertOk();
        $this->actingAs($userA)->get('/user/tools/full-page-script')->assertOk();
        $this->actingAs($userA)->get('/user/tools/bookmarklet-script')->assertOk();

        $quickRes = $this->get('/quick?token=USERACOD&url=' . urlencode('https://github.com/laravel/framework'));
        $quickRes->assertRedirect();

        $createdLink = Link::where('user_id', $userA->id)->firstOrFail();
        $this->actingAs($userA)->get('/stats/' . $createdLink->code)->assertOk();
        $this->actingAs($userB)->get('/stats/' . $createdLink->code)->assertForbidden();

        // 5. Authenticated Sanctum REST API (POST /api/shorten with custom alias, GET /api/links, GET /api/stats/{code})
        $token = $userA->createToken('Test Suite')->plainTextToken;

        $shortenRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/shorten', [
                'url' => 'https://example.com/custom-api-target',
                'alias' => 'myapi99',
            ]);
        $shortenRes->assertOk()->assertJsonPath('code', 'myapi99');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/links')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/stats/myapi99')
            ->assertOk()
            ->assertJsonPath('code', 'myapi99');

        // 6. Public CMS, Payout Rates, and Feedback pages
        $this->get('/payout-rates')->assertOk();
        $this->get('/page/about')->assertOk();
        $this->get('/feedback')->assertOk();
        $this->get('/feedback/roadmap')->assertOk();
    }

    public function test_filament_admin_authorization_and_critical_pages(): void
    {
        $this->artisan('app:ensure-defaults')->assertExitCode(0);

        $regularUser = User::factory()->create(['is_admin' => false, 'status' => 'active']);
        $deactivatedAdmin = User::factory()->create([
            'is_admin' => true,
            'status' => 'deactivated',
            'deactivated_at' => now(),
        ]);
        $activeAdmin = User::factory()->create(['is_admin' => true, 'status' => 'active']);

        // Regular users and deactivated admins cannot access /admin or admin Livewire components
        $this->actingAs($regularUser)->get('/admin')->assertForbidden();
        $this->actingAs($deactivatedAdmin)->get('/admin')->assertForbidden();

        Livewire::actingAs($regularUser)->test(AdminReportsManager::class)->assertForbidden();
        Livewire::actingAs($regularUser)->test(AdminDashboardStats::class)->assertForbidden();

        // Active admin can access critical Filament resources and create forms without 500 crashes
        $adminRoutes = [
            '/admin',
            '/admin/users',
            '/admin/links',
            '/admin/links/create',
            '/admin/link-clicks',
            '/admin/reports',
            '/admin/withdrawal-requests',
            '/admin/campaign-templates',
            '/admin/campaign-templates/create',
            '/admin/user-ad-campaigns',
            '/admin/tickets',
            '/admin/tickets/create',
            '/admin/dmca-complaints',
            '/admin/feedback-posts',
            '/admin/pages',
            '/admin/pages/create',
            '/admin/blog-posts',
            '/admin/blog-categories',
            '/admin/domains',
            '/admin/audit-logs',
            '/admin/site-settings',
            '/admin/manage-country-cpm-rates',
            '/admin/seo-autopilot',
            '/admin/announcements',
            '/admin/announcements/create',
            '/admin/blog-visual-assets',
            '/admin/countries',
            '/admin/cpm-tiers',
            '/admin/seo404-logs',
            '/admin/seo-redirects',
            '/admin/seo-redirects/create',
            '/admin/link-suggestions',
            '/admin/users/create',
            '/admin/user-ad-campaigns/create',
            '/admin/withdrawal-requests/create',
            '/admin/feedback-posts/create',
            '/admin/links/hidden',
            '/admin/links/inactive',
            '/admin/gamification/competitions',
            '/admin/gamification/competitions/create',
            '/admin/gamification/teams',
            '/admin/gamification/teams/create',
            '/admin/gamification/gamification-settings',
            '/admin/gamification/gamification-goals',
            '/admin/gamification/gamification-rewards',
            '/admin/gamification/level-configurations',
            '/admin/gamification/daily-spin-prizes',
            '/admin/gamification/mystery-boxes',
            '/admin/gamification/daily-challenge-pools',
            '/admin/gamification/seasons',
            '/admin/gamification/streak-milestones',
            '/admin/gamification/vip-levels',
            '/admin/gamification/user-achievements',
            '/admin/gamification/user-inventories',
            '/admin/gamification/user-rewards',
        ];

        foreach ($adminRoutes as $uri) {
            $this->actingAs($activeAdmin)->get($uri)->assertOk();
        }
    }
}
