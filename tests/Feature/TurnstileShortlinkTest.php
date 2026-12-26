<?php

namespace Tests\Feature;

use App\Enums\StepType;
use App\Models\CampaignTemplate;
use App\Models\CampaignTemplateStep;
use App\Models\Link;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\CaptchaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TurnstileShortlinkTest extends TestCase
{
    use RefreshDatabase;

    protected function enableTurnstile(bool $onShortlink = true): void
    {
        SiteSetting::set('captcha_enabled', '1', 'captcha');
        SiteSetting::set('captcha_provider', 'turnstile', 'captcha');
        SiteSetting::set('captcha_site_key', '0x4AAAAAAATestSiteKey', 'captcha');
        SiteSetting::set('captcha_secret_key', '0x4AAAAAAATestSecretKey', 'captcha');
        SiteSetting::set('captcha_on_shortlink', $onShortlink ? '1' : '0', 'captcha');
    }

    protected function createLinkAndTemplate(): array
    {
        $user = User::factory()->create();
        $link = Link::create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/target-download',
            'code' => 'trn123',
        ]);

        $template = CampaignTemplate::create([
            'name' => 'Default Test Template',
            'slug' => 'default-test-template',
            'is_active' => true,
            'is_default' => true,
        ]);

        CampaignTemplateStep::create([
            'campaign_template_id' => $template->id,
            'step_number' => 1,
            'step_type' => StepType::Interstitial,
            'wait_time' => 5,
        ]);

        CampaignTemplateStep::create([
            'campaign_template_id' => $template->id,
            'step_number' => 2,
            'step_type' => StepType::Interstitial,
            'wait_time' => 3,
        ]);

        return [$user, $link, $template];
    }

    public function test_turnstile_service_renders_widget_and_verifies_with_cloudflare(): void
    {
        $this->enableTurnstile(true);
        $service = app(CaptchaService::class);

        $this->assertSame('turnstile', $service->getProvider());
        $this->assertSame('cf-turnstile-response', $service->getTokenFieldName());
        $this->assertStringContainsString('challenges.cloudflare.com/turnstile/v0/api.js', $service->getScript());
        $this->assertStringContainsString('class="cf-turnstile"', $service->getWidget(['theme' => 'dark', 'action' => 'shortlink']));
        $this->assertStringContainsString('data-theme="dark"', $service->getWidget(['theme' => 'dark']));

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::sequence()
                ->push(['success' => true], 200)
                ->push(['success' => false, 'error-codes' => ['invalid-input-response']], 200),
        ]);

        $this->assertTrue($service->verify('valid-turnstile-token', '203.0.113.42'));
        $this->assertFalse($service->verify('bad-turnstile-token', '203.0.113.42'));
        $this->assertFalse($service->verify('', '203.0.113.42'));

        Http::assertSent(function ($request) {
            return $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
                && $request['secret'] === '0x4AAAAAAATestSecretKey'
                && $request['remoteip'] === '203.0.113.42'
                && !empty($request['idempotency_key']);
        });
    }

    public function test_link_transition_step_shows_turnstile_and_never_renders_fake_recaptcha(): void
    {
        [$user, $link, $template] = $this->createLinkAndTemplate();

        // 1. When Turnstile is enabled, Step 1 renders cf-turnstile and NO fake reCAPTCHA
        $this->enableTurnstile(true);
        $res = $this->get(route('link.ad_step', [
            'link' => $link->code,
            'stepNumber' => 1,
            'campaignTemplateId' => $template->id,
        ]));

        $res->assertOk()
            ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false)
            ->assertSee('class="cf-turnstile"', false)
            ->assertSee('0x4AAAAAAATestSiteKey', false)
            ->assertDontSee("I'm not a robot");

        // 2. Even when captcha is disabled, themed view (download) NEVER renders fake reCAPTCHA mockup
        SiteSetting::set('captcha_enabled', '0', 'captcha');
        $link->update(['detected_category' => 'download']);

        $resDisabled = $this->get(route('link.ad_step', [
            'link' => $link->code,
            'stepNumber' => 1,
            'campaignTemplateId' => $template->id,
        ]));

        $resDisabled->assertOk()
            ->assertDontSee("I'm not a robot")
            ->assertDontSee('reCAPTCHA');
    }

    public function test_server_side_enforcement_blocks_unverified_step2_and_complete_then_allows_after_turnstile(): void
    {
        $this->enableTurnstile(true);
        [$user, $link, $template] = $this->createLinkAndTemplate();

        // Jumping directly to Step 2 without verifying Turnstile redirects back to Step 1
        $this->get(route('link.ad_step', [
            'link' => $link->code,
            'stepNumber' => 2,
            'campaignTemplateId' => $template->id,
        ]))->assertRedirect(route('link.ad_step', [
            'link' => $link->code,
            'stepNumber' => 1,
            'campaignTemplateId' => $template->id,
        ]));

        // Jumping directly to /complete without verifying Turnstile is blocked & records 0 clicks
        $pendingSession = [
            'pending_click_' . $link->code => [
                'link_id' => $link->id,
                'user_id' => $user->id,
                'ip_address' => '203.0.113.10',
                'country_id' => null,
                'country_iso_code' => 'US',
                'city' => null,
                'referrer' => 'Direct Access',
                'device_type' => 'Desktop',
                'os' => 'Windows',
                'browser' => 'Chrome',
                'is_bot' => false,
                'recent_click_count' => 0,
                'cpm_rate' => 5.0,
                'should_pay' => true,
            ],
        ];

        $this->withSession($pendingSession)
            ->get(route('link.complete', ['link' => $link->code]))
            ->assertRedirect(route('shortlink.redirect', $link->code));

        $this->assertDatabaseCount('link_clicks', 0);

        // Now verify Turnstile via POST /go/{code}/captcha
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true], 200),
        ]);

        $this->withSession($pendingSession)
            ->postJson('/go/' . $link->code . '/captcha', [
                'cf-turnstile-response' => 'valid-cf-token',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        // Step 2 is now unlocked
        $this->get(route('link.ad_step', [
            'link' => $link->code,
            'stepNumber' => 2,
            'campaignTemplateId' => $template->id,
        ]))->assertOk()->assertSee('Security Check Passed');

        // /complete now succeeds, redirects to destination, and records the click
        $this->get(route('link.complete', ['link' => $link->code]))
            ->assertRedirect('https://example.com/target-download');

        $this->assertDatabaseCount('link_clicks', 1);
    }
}
