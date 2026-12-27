<?php

namespace Tests\Feature;

use App\Enums\StepType;
use App\Filament\Resources\BlogPostResource;
use App\Filament\Resources\BlogPostResource\Pages\EditBlogPost;
use App\Http\Middleware\SetPublicLocale;
use App\Livewire\Feedback\FeedbackCreate;
use App\Livewire\User\CreateAdCampaign;
use App\Models\AdCampaign;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\CampaignTemplate;
use App\Models\CampaignTemplateStep;
use App\Models\Country;
use App\Models\CpmRate;
use App\Models\FeedbackPost;
use App\Models\Link;
use App\Models\LinkClick;
use App\Models\Seo404Log;
use App\Models\SeoAuditRun;
use App\Models\SeoRedirect;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Services\CryptomusService;
use App\Services\GumroadService;
use App\Services\Seo\IndexNowService;
use App\Services\Seo\SeoBlogAutopilotService;
use App\Services\Seo\SeoContentQualityService;
use App\Services\Seo\SeoLocaleService;
use App\Services\Seo\SeoSitemapService;
use App\Services\Seo\SeoTopicClusterService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AuditFixesAndMultilingualCompletenessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SeoSitemapService::forgetCaches();
    }

    public function test_quick_redirect_handles_errors_and_success_without_500_and_enforces_reserved_codes(): void
    {
        // Missing URL flashes error cleanly onto bound session without HTTP 500
        $resMissing = $this->get('/quick?token=invalid-token');
        $resMissing->assertStatus(302);
        $resMissing->assertSessionHas('error');

        // Invalid URL scheme flashes error cleanly
        $resScheme = $this->get('/quick?token=invalid-token&url=' . urlencode('javascript:alert(1)'));
        $resScheme->assertStatus(302);
        $resScheme->assertSessionHas('error');

        // Valid publisher referral_code + valid URL creates shortlink and redirects to shortlink URL
        $publisher = User::factory()->create(['referral_code' => 'pub999qk', 'status' => 'active']);
        $resOk = $this->get('/quick?token=pub999qk&url=' . urlencode('https://example.com/resource.zip'));
        $resOk->assertStatus(302);

        $created = Link::where('user_id', $publisher->id)->latest('id')->first();
        $this->assertNotNull($created);
        $this->assertFalse(Link::isReservedCode($created->code));

        // Reserved codes are strictly identified across system, locale, and SEO routes
        foreach (['admin', 'dashboard', 'tr', 'ar', 'payout-rates', 'payment-proof', 'dmca', 'quick'] as $reserved) {
            $this->assertTrue(Link::isReservedCode($reserved), "Expected '{$reserved}' to be reserved.");
        }
    }

    public function test_payment_proof_displays_completed_withdrawals_and_invalidates_cache_on_completion(): void
    {
        $publisher = User::factory()->create([
            'name' => 'tolgaaksoy',
            'email' => 'tolga@example.com',
        ]);

        // Warm empty cache first
        $emptyRes = $this->get('/payment-proof');
        $emptyRes->assertOk();
        $emptyRes->assertSee('No public payout rows recorded yet in this environment');

        // Create pending withdrawal, then transition to 'completed' (MRShort's production terminal status)
        $withdrawal = WithdrawalRequest::create([
            'user_id' => $publisher->id,
            'amount' => 42.75,
            'currency' => 'USD',
            'payment_method' => 'usdt_trc20',
            'payment_details' => ['wallet' => 'TXYZ12345'],
            'status' => 'pending',
        ]);

        $withdrawal->update(['status' => 'completed']);

        // Cache must automatically refresh and render the masked publisher payout row
        $paidRes = $this->get('/payment-proof');
        $paidRes->assertOk();
        $paidRes->assertSee('$42.75');
        $paidRes->assertSee('Crypto (USDT)');
        $paidRes->assertSee('to***oy');
    }

    public function test_blog_post_resource_preserves_builtin_featured_image_and_rich_html_and_scopes_slug_per_locale(): void
    {
        $richHtml = '<section class="not-prose my-6"><strong>TL;DR</strong></section>'
            . '<h2>Comparison</h2><table><thead><tr><th>A</th><th>B</th></tr></thead><tbody><tr><td>1</td><td>2</td></tr></tbody></table>'
            . '<figure><img src="/images/blog-assets/mrshort-dashboard.png" alt="Dashboard"><figcaption>Live View</figcaption></figure>'
            . '<!--cluster-pillar-->';

        $this->assertTrue(BlogPostResource::hasRichHtmlContent($richHtml));

        // Editing an autopilot post without uploading a replacement keeps featured_image & rich HTML intact
        $normalized = BlogPostResource::normalizeFormPayload([
            'title' => 'Autopilot Guide',
            'slug' => 'autopilot-guide',
            'locale' => 'en',
            'featured_image' => '/images/blog-assets/mrshort-dashboard.png',
            'uploaded_featured_image' => null,
            'content' => $richHtml,
        ]);

        $this->assertSame('/images/blog-assets/mrshort-dashboard.png', $normalized['featured_image']);
        $this->assertStringContainsString('<table>', $normalized['content']);
        $this->assertStringContainsString('<!--cluster-pillar-->', $normalized['content']);
        $this->assertArrayNotHasKey('uploaded_featured_image', $normalized);

        // Composite unique index allows same slug across different locales while blocking duplicate in same locale
        $author = User::factory()->create(['is_admin' => true]);
        $cat = BlogCategory::create(['name' => 'Guides', 'slug' => 'guides', 'is_active' => true]);

        BlogPost::create([
            'category_id' => $cat->id,
            'author_id' => $author->id,
            'locale' => 'en',
            'title' => 'Telegram Monetization Guide',
            'slug' => 'telegram-monetization-guide',
            'content' => '<p>English content</p>',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $trPost = BlogPost::create([
            'category_id' => $cat->id,
            'author_id' => $author->id,
            'locale' => 'tr',
            'title' => 'Telegram Monetizasyon Rehberi',
            'slug' => 'telegram-monetization-guide',
            'content' => '<p>Türkçe içerik</p>',
            'is_published' => true,
            'published_at' => now(),
        ]);
        $this->assertSame('tr', $trPost->locale);

        $this->expectException(QueryException::class);
        BlogPost::create([
            'category_id' => $cat->id,
            'author_id' => $author->id,
            'locale' => 'tr',
            'title' => 'Duplicate Turkish Slug',
            'slug' => 'telegram-monetization-guide',
            'content' => '<p>Duplicate</p>',
            'is_published' => true,
            'published_at' => now(),
        ]);
    }

    public function test_non_step_one_campaign_template_renders_first_step_without_redirect_loop(): void
    {
        SiteSetting::set('captcha_enabled', '1', 'captcha');
        SiteSetting::set('captcha_provider', 'turnstile', 'captcha');
        SiteSetting::set('captcha_site_key', '1x00000000000000000000AA', 'captcha');
        SiteSetting::set('captcha_secret_key', '1x0000000000000000000000000000000AA', 'captcha');
        SiteSetting::set('captcha_on_shortlink', '1', 'captcha');
        SiteSetting::set('blog_enabled', '1', 'blog');
        SiteSetting::set('blog_on_shortlink_page', '1', 'blog');

        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true], 200),
        ]);

        $author = User::factory()->create(['is_admin' => true]);
        $cat = BlogCategory::create(['name' => 'News', 'slug' => 'news', 'is_active' => true]);
        BlogPost::create([
            'category_id' => $cat->id,
            'author_id' => $author->id,
            'locale' => 'en',
            'title' => 'Featured Shortlink Teaser Article',
            'slug' => 'featured-shortlink-teaser-article',
            'excerpt' => 'Helpful guide shown on shortlink transition pages.',
            'content' => '<p>Body</p>',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $template = CampaignTemplate::create([
            'name' => 'Starts At Step Two',
            'slug' => 'starts-at-step-two',
            'category' => 'quick_start',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        CampaignTemplateStep::create([
            'campaign_template_id' => $template->id,
            'step_number' => 2,
            'step_type' => StepType::Interstitial,
            'wait_time' => 5,
            'show_popup' => false,
        ]);
        CampaignTemplateStep::create([
            'campaign_template_id' => $template->id,
            'step_number' => 3,
            'step_type' => StepType::BannerPage,
            'wait_time' => 5,
            'show_popup' => false,
        ]);
        Cache::forget('active_campaign_templates_pool');

        $publisher = User::factory()->create(['status' => 'active']);
        $link = Link::create([
            'user_id' => $publisher->id,
            'original_url' => 'https://example.org/final-target',
            'code' => 'Stp2Ok',
            'is_blocked' => false,
        ]);

        // Initial visit redirects to step 2 (the actual first step)
        $firstHit = $this->get('/Stp2Ok');
        $firstHit->assertRedirect(route('link.ad_step', [
            'link' => 'Stp2Ok',
            'stepNumber' => 2,
            'campaignTemplateId' => $template->id,
        ]));

        // Jumping directly to Step 3 before Turnstile verification redirects back to dynamic firstStepNum (2, not 1!)
        $this->get(route('link.ad_step', [
            'link' => 'Stp2Ok',
            'stepNumber' => 3,
            'campaignTemplateId' => $template->id,
        ]))->assertRedirect(route('link.ad_step', [
            'link' => 'Stp2Ok',
            'stepNumber' => 2,
            'campaignTemplateId' => $template->id,
        ]));

        // Step 2 renders 200 OK with Turnstile widget AND blog teaser card (no infinite redirect loop!)
        $step2Get = $this->get('/link/Stp2Ok/step/2?campaignTemplateId=' . $template->id);
        $step2Get->assertOk();
        $step2Get->assertSee('cf-turnstile', false);
        $step2Get->assertSee('Featured Shortlink Teaser Article');

        // Verifying Turnstile via POST /go/{code}/captcha unlocks Step 3 cleanly
        $this->postJson('/go/Stp2Ok/captcha', [
            'cf-turnstile-response' => 'valid-turnstile-token',
        ])->assertOk()->assertJson(['success' => true]);

        $step3Get = $this->get('/link/Stp2Ok/step/3?campaignTemplateId=' . $template->id);
        $step3Get->assertOk()->assertSee('Security Check Passed');
    }

    public function test_advertiser_gateways_read_settings_and_fallback_cleanly_when_unconfigured(): void
    {
        config([
            'services.cryptomus.merchant_id' => '',
            'services.cryptomus.payment_key' => '',
            'services.gumroad.product_id' => '',
            'services.gumroad.access_token' => '',
        ]);
        SiteSetting::set('cryptomus_merchant_id', '', 'withdrawals');
        SiteSetting::set('cryptomus_api_key', '', 'withdrawals');
        SiteSetting::set('gumroad_product_id', '', 'withdrawals');
        SiteSetting::set('gumroad_access_token', '', 'withdrawals');

        $this->assertFalse(app(CryptomusService::class)->isConfigured());
        $this->assertFalse(app(GumroadService::class)->isConfigured());

        $advertiser = User::factory()->create(['earnings' => 0.00]);
        $this->actingAs($advertiser);

        // With $0 balance and unconfigured crypto/card, smart default selects bank_transfer
        Livewire::test(CreateAdCampaign::class)
            ->assertSet('payment_method', 'bank_transfer')
            ->assertDontSee('Crypto (Cryptomus)');

        // Configuring Cryptomus via SiteSettings immediately enables it
        SiteSetting::set('cryptomus_merchant_id', 'merch-uuid-123', 'withdrawals');
        SiteSetting::set('cryptomus_api_key', 'secret-cryptomus-key', 'withdrawals');
        $this->assertTrue(app(CryptomusService::class)->isConfigured());
    }

    public function test_multilingual_autopilot_is_not_locked_out_by_english_posts_and_reading_time_handles_utf8(): void
    {
        $author = User::factory()->create(['is_admin' => true]);
        $cat = BlogCategory::create(['name' => 'Monetization Guides', 'slug' => 'monetization-guides', 'is_active' => true]);
        SiteSetting::set('seo_ai_provider', 'litellm_openai', 'seo');
        SiteSetting::set('seo_ai_base_url', 'https://mock-llm.test/v1', 'seo');
        SiteSetting::set('seo_ai_api_key', 'test-key-123', 'seo');
        SiteSetting::set('seo_ai_models', 'claude-sonnet-5', 'seo');

        $autopilot = app(SeoBlogAutopilotService::class);
        $clusterService = app(SeoTopicClusterService::class);

        // Seed English posts for ALL curated blueprints so English core pool is 100% exhausted
        $blueprints = $autopilot->topicPool();
        foreach ($blueprints as $idx => $bp) {
            BlogPost::create([
                'category_id' => $cat->id,
                'author_id' => $author->id,
                'locale' => 'en',
                'topic_key' => $bp['topic_key'],
                'cluster_key' => $bp['cluster_key'],
                'is_pillar' => (bool) ($bp['is_pillar'] ?? false),
                'focus_keyword' => $bp['keyword'],
                'title' => $bp['topic'],
                'slug' => 'en-blueprint-' . $idx,
                'content' => '<p>English blueprint article</p>',
                'is_published' => true,
                'published_at' => now(),
            ]);
        }

        // Verify selectNextTopic via reflection picks the very first curated pillar blueprint for Turkish & Arabic!
        $refMethod = new \ReflectionMethod(SeoBlogAutopilotService::class, 'selectNextTopic');
        $refMethod->setAccessible(true);
        $trPlan = $refMethod->invoke($autopilot, null, null, 'tr');
        $this->assertIsArray($trPlan);
        $this->assertSame('how-to-earn-money-with-short-links', $trPlan['topic_key']);
        $this->assertTrue((bool) $trPlan['is_pillar']);

        $arPlan = $refMethod->invoke($autopilot, null, null, 'ar');
        $this->assertIsArray($arPlan);
        $this->assertSame('how-to-earn-money-with-short-links', $arPlan['topic_key']);

        // Topic cluster internal links emit locale-prefixed URLs for Turkish posts
        $trPillar = BlogPost::create([
            'category_id' => $cat->id,
            'author_id' => $author->id,
            'locale' => 'tr',
            'topic_key' => 'ways-to-get-more-paid-views',
            'cluster_key' => 'telegram-monetization',
            'is_pillar' => true,
            'title' => 'Telegram Para Kazanma Ana Rehber',
            'slug' => 'telegram-para-kazanma-ana-rehber',
            'content' => '<h2>Giriş</h2><p>İçerik</p>',
            'is_published' => true,
            'published_at' => now(),
        ]);
        $trSpoke = BlogPost::create([
            'category_id' => $cat->id,
            'author_id' => $author->id,
            'locale' => 'tr',
            'topic_key' => 'telegram-auto-shortener-bot-guide',
            'cluster_key' => 'telegram-monetization',
            'is_pillar' => false,
            'title' => 'Telegram Bot API Kurulumu',
            'slug' => 'telegram-bot-api-kurulumu',
            'content' => '<h2>Kurulum</h2><p>Adımlar</p><h2>SSS</h2><p>Detaylar</p>',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $woven = $clusterService->weaveClusterInternalLinks($trSpoke);
        $this->assertStringContainsString('/tr/blog/' . $trPillar->slug, $woven);
        $this->assertStringContainsString('/tr/monetize/telegram', $woven);

        // UTF-8 reading_time works accurately for Arabic & Hindi scripts (non-Latin words)
        $arabicWords = implode(' ', array_fill(0, 450, 'الربح'));
        $arPost = new BlogPost(['content' => '<p>' . $arabicWords . '</p>']);
        $this->assertSame(3, $arPost->reading_time);
    }

    public function test_wordpress_click_api_credits_earnings_and_root_indexnow_key_and_custom_codes_work(): void
    {
        SiteSetting::set('wordpress_api_token', 'wp-secret-token-777', 'wordpress');
        SiteSetting::set('paid_views_per_day', '1', 'earnings');
        SiteSetting::set('front_head_code', '<!--CUSTOM_FRONT_HEAD_MARKER-->', 'integration');
        SiteSetting::set('footer_code', '<!--CUSTOM_FOOTER_MARKER-->', 'integration');

        $us = Country::create(['name' => 'United States', 'iso_code' => 'US']);
        CpmRate::create(['country_id' => $us->id, 'publisher_rate' => 10.00, 'advertiser_rate' => 14.00]);

        $publisher = User::factory()->create(['earnings' => 0, 'link_earnings' => 0, 'status' => 'active']);
        $link = Link::create([
            'user_id' => $publisher->id,
            'original_url' => 'https://example.com/wp-target',
            'code' => 'WpClk1',
            'clicks' => 0,
        ]);

        // Reject invalid token
        $this->postJson('/api/wp/click', [
            'link_code' => 'WpClk1',
            'visitor_ip' => '198.51.100.44',
            'country' => 'US',
        ], ['X-WP-Token' => 'wrong-token'])->assertStatus(401);

        // First valid click creates LinkClick and credits publisher ($10.00 / 1000 = $0.01)
        $ok = $this->postJson('/api/wp/click', [
            'link_code' => 'WpClk1',
            'visitor_ip' => '198.51.100.44',
            'country' => 'US',
            'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)',
        ], ['X-WP-Token' => 'wp-secret-token-777']);

        $ok->assertOk()->assertJsonPath('counted', true);
        $publisher->refresh();
        $this->assertEqualsWithDelta(0.01, (float) $publisher->link_earnings, 0.0001);
        $this->assertSame(1, LinkClick::where('link_id', $link->id)->count());

        // Second click from same IP on same day respects paid_views_per_day = 1
        $repeat = $this->postJson('/api/wp/click', [
            'link_code' => 'WpClk1',
            'visitor_ip' => '198.51.100.44',
            'country' => 'US',
        ], ['X-WP-Token' => 'wp-secret-token-777']);
        $repeat->assertOk()->assertJsonPath('counted', false);

        // Root /{indexnowKey}.txt serves exact key
        $key = app(IndexNowService::class)->getKey();
        $this->get('/' . $key . '.txt')->assertOk()->assertSee($key, false);
        $this->get('/wrong-indexnow-key-12345678.txt')->assertNotFound();

        // Custom front_head_code & footer_code render across public SEO & static views
        $faqRes = $this->get('/faq');
        $faqRes->assertOk();
        $faqRes->assertSee('<!--CUSTOM_FRONT_HEAD_MARKER-->', false);
        $faqRes->assertSee('<!--CUSTOM_FOOTER_MARKER-->', false);
    }

    public function test_faq_backfill_handles_all_three_html_formats_and_seo_audit_reaches_100(): void
    {
        $quality = app(SeoContentQualityService::class);

        $formatA = '<h2>Intro</h2><p>Text</p><h2>FAQ — Common Publisher Questions</h2><h3>How fast are payouts?</h3><p>Within 24 hours via USDT or PayPal.</p><h3>Is there a fee?</h3><p>Zero platform withdrawal fee.</p>';
        $formatB = '<h2>Guide</h2><p>Text</p><h2>WordPress link monetization common questions</h2><h3>Does Full Page Script hurt SEO?</h3><p>No, internal links remain untouched.</p>';
        $formatC = '<h2>Details</h2><p>Text</p><h2>Frequently Asked Questions</h2><p><strong>What is the minimum payout?</strong><br>You can withdraw starting from $5.00 anytime.</p><p><strong>Can VIP and Telegram bonuses stack?</strong></p><p>Yes, up to +30% combined boost.</p>';

        $this->assertCount(2, $quality->extractFaqsFromHtml($formatA));
        $this->assertCount(1, $quality->extractFaqsFromHtml($formatB));
        $this->assertCount(2, $quality->extractFaqsFromHtml($formatC));

        // Seed clean defaults, insert a stale 404 for a path that now resolves (/alternatives/shrinkme), and run seo:audit
        $this->artisan('app:ensure-defaults')->assertExitCode(0);

        Seo404Log::create([
            'path' => '/alternatives/shrinkme',
            'hits' => 9,
            'is_resolved' => false,
            'first_seen_at' => now()->subHour(),
            'last_seen_at' => now(),
        ]);

        $this->artisan('seo:audit')->assertExitCode(0);

        $this->assertTrue((bool) Seo404Log::where('path', '/alternatives/shrinkme')->value('is_resolved'));

        $latestRun = SeoAuditRun::latest('id')->first();
        $this->assertNotNull($latestRun);
        $this->assertSame(100, $latestRun->overall_score);
        $this->assertSame(0, $latestRun->open_issues_count);
    }

    public function test_localized_feedback_pages_livewire_referer_locale_and_multilingual_public_pages(): void
    {
        $author = User::factory()->create();
        $feedback = FeedbackPost::create([
            'user_id' => $author->id,
            'title' => 'Add Lightning Network Payouts',
            'slug' => 'add-lightning-network-payouts',
            'description' => 'Allow instant BTC Lightning withdrawals for micro-publishers.',
            'status' => 'planned',
            'vote_count' => 12,
        ]);

        // Localized /ar/feedback renders <x-seo-head>, canonical, hreflang, and RTL dir="rtl"
        $arFeedback = $this->get('/ar/feedback');
        $arFeedback->assertOk();
        $arFeedback->assertSee('lang="ar"', false);
        $arFeedback->assertSee('dir="rtl"', false);
        $arFeedback->assertSee('rel="canonical"', false);

        // Localized /es/feedback/{slug} resolves 200 OK
        $esDetail = $this->get('/es/feedback/' . $feedback->slug);
        $esDetail->assertOk();
        $esDetail->assertSee('lang="es"', false);
        $esDetail->assertSee('Add Lightning Network Payouts');

        // Stateless Livewire /livewire/update Referer locale detection resolves 'tr' for /tr/... and stays 'en' for /dashboard
        $middleware = app(SetPublicLocale::class);
        $lwTrRequest = Request::create('/livewire/update', 'POST', [], [], [], [
            'HTTP_REFERER' => 'https://mrshort.io/tr/feedback',
        ]);
        $middleware->handle($lwTrRequest, fn () => response('ok'));
        $this->assertSame('tr', app()->getLocale());

        $lwDashRequest = Request::create('/livewire/update', 'POST', [], [], [], [
            'HTTP_REFERER' => 'https://mrshort.io/dashboard',
        ]);
        $middleware->handle($lwDashRequest, fn () => response('ok'));
        $this->assertSame('en', app()->getLocale());

        // Localized public pages render native translations with zero x-collapse or English supplemental FAQ leakage
        $trFaq = $this->get('/tr/faq');
        $trFaq->assertOk();
        $trFaq->assertDontSee('x-collapse', false);
        $trFaq->assertDontSee('Still have questions?');
        $trFaq->assertDontSee('seo.faq.cross_ads_desc');
        $trFaq->assertSee('Başka sorularınız mı var?');

        $arComp = $this->get('/ar/alternatives/exe-io');
        $arComp->assertOk();
        $arComp->assertSee('dir="rtl"', false);
        $arComp->assertSee('الحد الأدنى للسحب');

        $esMonetize = $this->get('/es/monetize/telegram');
        $esMonetize->assertOk();
        $esMonetize->assertSee('BONO TELEGRAM +10%');

        $deContact = $this->get('/de/contact');
        $deContact->assertOk();
        $deContact->assertSee('SUPPORT');
        $deContact->assertSee('KONTAKTIEREN.');

        $frPrivacy = $this->get('/fr/privacy-policy');
        $frPrivacy->assertOk();
        $frPrivacy->assertSee('POLITIQUE DE');
    }

    public function test_filament_edit_blog_post_livewire_preserves_rich_html_builtin_image_and_visual_to_html_switch(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'email_verified_at' => now()]);
        $cat = BlogCategory::create(['name' => 'Guides', 'slug' => 'guides', 'is_active' => true]);

        $richHtml = '<section class="not-prose my-6"><strong>TL;DR</strong></section>'
            . '<h2>Comparison</h2><table><thead><tr><th>A</th><th>B</th></tr></thead><tbody><tr><td>1</td><td>2</td></tr></tbody></table>'
            . '<figure><img src="/images/blog-assets/mrshort-dashboard.png" alt="Dashboard"><figcaption>Live View</figcaption></figure>'
            . '<!--cluster-pillar-->';

        $richPost = BlogPost::create([
            'category_id' => $cat->id,
            'author_id' => $admin->id,
            'locale' => 'en',
            'title' => 'Rich Autopilot Post',
            'slug' => 'rich-autopilot-post',
            'content' => $richHtml,
            'featured_image' => '/images/blog-assets/mrshort-dashboard.png',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->actingAs($admin);

        // 1. Livewire EditBlogPost mounts rich autopilot post in 'html' mode, preserves /images/blog-assets/*.png & rich HTML on save
        Livewire::test(EditBlogPost::class, ['record' => $richPost->getRouteKey()])
            ->assertFormSet([
                'editor_mode' => 'html',
                'featured_image' => '/images/blog-assets/mrshort-dashboard.png',
            ])
            ->set('data.title', 'Rich Autopilot Post Updated')
            ->call('save')
            ->assertHasNoFormErrors();

        $richPost->refresh();
        $this->assertSame('Rich Autopilot Post Updated', $richPost->title);
        $this->assertSame('/images/blog-assets/mrshort-dashboard.png', $richPost->featured_image);
        $this->assertStringContainsString('<table>', $richPost->content);
        $this->assertStringContainsString('<figure>', $richPost->content);
        $this->assertStringContainsString('<!--cluster-pillar-->', $richPost->content);

        // 2. Simple visual post: editing content_visual and switching editor_mode -> 'html' syncs updated visual content instead of reverting to old DB HTML
        $simplePost = BlogPost::create([
            'category_id' => $cat->id,
            'author_id' => $admin->id,
            'locale' => 'en',
            'title' => 'Simple Post',
            'slug' => 'simple-post',
            'content' => '<p>Old simple paragraph</p>',
            'featured_image' => '/images/blog-assets/mrshort-homepage.png',
            'is_published' => true,
            'published_at' => now(),
        ]);

        Livewire::test(EditBlogPost::class, ['record' => $simplePost->getRouteKey()])
            ->assertFormSet(['editor_mode' => 'visual'])
            ->set('data.content_visual', '<p>Freshly updated visual paragraph</p>')
            ->set('data.editor_mode', 'html')
            ->call('save')
            ->assertHasNoFormErrors();

        $simplePost->refresh();
        $this->assertStringContainsString('Freshly updated visual paragraph', $simplePost->content);
    }

    public function test_gumroad_requires_access_token_and_ad_campaign_falls_back_when_cost_exceeds_balance(): void
    {
        config([
            'services.cryptomus.merchant_id' => '',
            'services.cryptomus.payment_key' => '',
            'services.gumroad.product_id' => '',
            'services.gumroad.access_token' => '',
        ]);
        SiteSetting::set('cryptomus_merchant_id', '', 'withdraw');
        SiteSetting::set('cryptomus_api_key', '', 'withdraw');
        SiteSetting::set('gumroad_product_id', 'mrshort-ads', 'withdraw');
        SiteSetting::set('gumroad_access_token', '', 'withdraw');

        // Partial Gumroad config (product_id without access_token) must report unconfigured so production webhooks never fail
        $this->assertFalse(app(GumroadService::class)->isConfigured());

        SiteSetting::set('gumroad_access_token', 'gumroad-secret-token', 'withdraw');
        $this->assertTrue(app(GumroadService::class)->isConfigured());

        // Reset external gateways to unconfigured and test user with $15 balance whose cost rises to $42
        SiteSetting::set('gumroad_product_id', '', 'withdraw');
        SiteSetting::set('gumroad_access_token', '', 'withdraw');

        $us = Country::create(['name' => 'United States', 'iso_code' => 'US']);
        CpmRate::create(['country_id' => $us->id, 'publisher_rate' => 10.00, 'advertiser_rate' => 14.00]);

        $advertiser = User::factory()->create(['earnings' => 15.00, 'link_earnings' => 15.00]);
        $this->actingAs($advertiser);

        Livewire::test(CreateAdCampaign::class)
            ->assertSet('payment_method', 'balance')
            ->set('selectedCountries', ['US'])
            ->set('desired_clicks', 3000)
            // Cost is now $42.00 (> $15.00 balance), so payment_method automatically falls back from disabled 'balance' to 'bank_transfer'
            ->assertSet('payment_method', 'bank_transfer')
            // Forcing 'balance' when insufficient must block openConfirmationModal instead of opening an unpayable modal
            ->set('name', 'High Tier Campaign')
            ->set('popup_url', 'https://example.com/offer')
            ->set('payment_method', 'balance')
            ->call('openConfirmationModal')
            ->assertHasErrors(['payment_method'])
            ->assertSet('showConfirmModal', false);
    }

    public function test_livewire_no_referer_snapshot_locale_feedback_localization_and_cookie_banner(): void
    {
        $middleware = app(SetPublicLocale::class);
        $localeService = app(SeoLocaleService::class);

        // 1. Browser stripping Referer still resolves 'ar' statelessly from Livewire v3 snapshot.memo.path
        $snapshot = json_encode([
            'data' => [],
            'memo' => ['id' => 'lw1', 'name' => 'feedback.feedback-board', 'path' => 'ar/feedback', 'locale' => 'ar'],
            'checksum' => 'stub',
        ]);
        $noRefererReq = Request::create('/livewire/update', 'POST', [
            'components' => [['snapshot' => $snapshot]],
        ]);
        $middleware->handle($noRefererReq, fn () => response('ok'));
        $this->assertSame('ar', app()->getLocale());

        // 2. SeoLocaleService::localizedCurrentUrl during /livewire/update never emits /livewire/update
        app()->instance('request', $noRefererReq);
        $this->assertStringEndsWith('/tr/feedback', $localeService->localizedCurrentUrl('tr'));
        $this->assertStringNotContainsString('/livewire/update', $localeService->localizedCurrentUrl('es'));

        // 3. FeedbackCreate::save() preserves active locale prefix when redirecting to created suggestion
        $user = User::factory()->create();
        $this->actingAs($user);
        app()->setLocale('tr');

        Livewire::test(FeedbackCreate::class)
            ->set('title', 'Papara Otomatik Çekim Özelliği')
            ->set('description', 'Papara çekimleri için otomatik bakiye eşiği belirlenebilsin.')
            ->call('save')
            ->assertRedirect('/tr/feedback/papara-otomatik-cekim-ozelligi');

        // 4. /ar/feedback and /tr/feedback/roadmap render native localized UI & localized cookie banner without English leaks
        SiteSetting::set('display_cookie_notification', '1', 'general');

        $arBoard = $this->get('/ar/feedback');
        $arBoard->assertOk();
        $arBoard->assertSee('المقترحات والملاحظات');
        $arBoard->assertSee('اقترح ميزة جديدة');
        $arBoard->assertSee('سياسة ملفات الارتباط');
        $arBoard->assertSee('/ar/cookie-policy', false);
        $arBoard->assertDontSee('Suggest a Feature');

        $trRoadmap = $this->get('/tr/feedback/roadmap');
        $trRoadmap->assertOk();
        $trRoadmap->assertSee('Ürün Yol Haritası');
        $trRoadmap->assertSee('Planlandı');
        $trRoadmap->assertDontSee('Product Roadmap');
    }

    public function test_arabic_autopilot_uses_semantic_slug_localized_cluster_labels_and_parent_post_sitemap_hreflang(): void
    {
        $author = User::factory()->create(['is_admin' => true]);
        SiteSetting::set('seo_ai_provider', 'litellm_openai', 'seo');
        SiteSetting::set('seo_ai_base_url', 'https://mock-llm.test/v1', 'seo');
        SiteSetting::set('seo_ai_api_key', 'test-key-123', 'seo');
        SiteSetting::set('seo_ai_models', 'claude-sonnet-5', 'seo');

        $arSegA = implode(' ', array_map(fn ($i) => "الخطوة العملية رقم {$i}: يمكن للناشرين تحقيق عوائد يومية مرتفعة عبر اختصار الروابط ومشاركتها في قنوات تيليجرام مع تتبع فوري.", range(1, 22)));
        $arSegB = implode(' ', array_map(fn ($i) => "استراتيجية النمو رقم {$i}: تساعد مستويات العضوية ومكافآت الزيارات المحققة على رفع متوسط الدخل الشهري وسحب الأرباح بسرعة.", range(1, 22)));
        $arabicHtml = '<div class="p-5 rounded-xl bg-white/5 border border-white/10 mb-6"><strong>ملخص:</strong> دليل الربح من الروابط المختصرة.</div>'
            . '<h2>كيف تعمل معدلات الدفع لكل ألف ظهور في الدول العربية والعالمية</h2><p>' . $arSegA . '</p>'
            . '<h2>مضاعفة الأرباح عبر مكافآت تيليجرام ومستويات العضوية</h2><p>' . $arSegB . '</p>'
            . '<table><thead><tr><th>الميزة</th><th>القيمة</th></tr></thead><tbody><tr><td>الحد الأدنى</td><td>$5.00</td></tr></tbody></table>'
            . '<ul><li>راجع <a href="/ar/payout-rates">أسعار الدفع</a></li><li>احسب أرباحك عبر <a href="/ar/cpm-calculator">حاسبة الأرباح</a></li></ul>'
            . '<h2>الأسئلة الشائعة حول السحب الفوري</h2><h3>ما هو الحد الأدنى للسحب في المنصة؟</h3><p>يمكنك سحب أرباحك فور الوصول إلى خمسة دولارات بدون أي عمولة.</p>';

        $overlongArabicTitle = 'كيفية الربح من اختصار الروابط في عام 2026 عبر قنوات تيليجرام والمدونات خطوة بخطوة للمبتدئين';
        $overlongArabicDesc = 'تعرف بالتفصيل على كيفية الربح من اختصار الروابط في عام 2026 باستخدام أعلى معدلات الدفع لكل ألف ظهور ومكافأة تيليجرام الإضافية والسحب الفوري عبر العملات الرقمية بدون عمولة.';

        $submittedUrls = [];
        Http::fake([
            'https://mock-llm.test/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'content' => json_encode([
                            'title' => $overlongArabicTitle,
                            'slug' => 'الربح-من-اختصار-الروابط',
                            'excerpt' => 'دليل شامل للربح من اختصار الروابط مع سحب فوري.',
                            'meta_description' => $overlongArabicDesc,
                            'keywords' => 'الربح من اختصار الروابط, mrshort',
                            'category' => 'Monetization Guides',
                            'content_html' => $arabicHtml,
                        ], JSON_UNESCAPED_UNICODE),
                    ],
                ]],
            ], 200),
            'https://api.indexnow.org/*' => function ($request) use (&$submittedUrls) {
                $submittedUrls = (array) data_get($request->data(), 'urlList', []);
                return Http::response(['ok' => true], 200);
            },
        ]);

        $autopilot = app(SeoBlogAutopilotService::class);
        $log = $autopilot->runAutonomousPublish(null, null, true, 'ar');
        $this->assertSame('OK', $log->status, $log->summary ?? '');

        $arPost = BlogPost::findOrFail($log->blog_post_id);
        $this->assertSame('ar', $arPost->locale);
        // Non-Latin AI slug resolves to a clean ASCII slug (and empty transliteration falls back to topic_key instead of guide-timestamp)
        $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $arPost->slug);
        $this->assertStringNotContainsString('guide-20', $arPost->slug);
        $refSlug = new \ReflectionMethod(SeoBlogAutopilotService::class, 'uniqueSlug');
        $refSlug->setAccessible(true);
        $this->assertSame('how-to-earn-money-with-short-links', $refSlug->invoke($autopilot, '???', 'ar', 'how-to-earn-money-with-short-links'));
        // Over-length AI title & meta description were trimmed cleanly on word boundaries into audit-compliant range
        $this->assertLessThanOrEqual(68, mb_strlen($arPost->title, 'UTF-8'));
        $this->assertLessThanOrEqual(165, mb_strlen((string) ($arPost->meta_tags['description'] ?? ''), 'UTF-8'));
        // Cluster callout links use Arabic labels instead of hardcoded English labels
        $this->assertStringContainsString('أفضل بدائل مواقع اختصار الروابط الربحية', $arPost->content);
        $this->assertNotEmpty($arPost->faq_json);

        // Link an English parent post via parent_post_id (without translation_group_id) and verify blogs.xml hreflang parity
        $cat = BlogCategory::firstOrFail();
        $enParent = BlogPost::create([
            'category_id' => $cat->id,
            'author_id' => $author->id,
            'locale' => 'en',
            'title' => 'Parent English Guide for Hreflang Sitemap Check',
            'slug' => 'parent-english-guide-hreflang-check',
            'excerpt' => 'Complete English parent guide verifying XML and HTML hreflang parity across linked translations on MRShort with live CPM payout strategies.',
            'meta_tags' => ['description' => 'Complete English parent guide verifying XML and HTML hreflang parity across linked translations on MRShort with live CPM payout strategies.'],
            'content' => '<p>' . str_repeat('Detailed English publisher monetization guide content with actionable steps. ', 60) . '</p>',
            'featured_image' => '/images/blog-assets/mrshort-dashboard.png',
            'cluster_key' => 'cpm-payout-optimization',
            'topic_key' => 'parent-en-hreflang-check',
            'faq_json' => [['question' => 'Is hreflang synced?', 'answer' => 'Yes across both HTML head and XML sitemaps.']],
            'is_published' => true,
            'published_at' => now(),
        ]);
        $trChild = BlogPost::create([
            'category_id' => $cat->id,
            'author_id' => $author->id,
            'locale' => 'tr',
            'parent_post_id' => $enParent->id,
            'title' => 'Türkçe Çeviri Rehberi Sitemap Hreflang Kontrolü',
            'slug' => 'turkce-ceviri-rehberi-hreflang-kontrolu',
            'excerpt' => 'XML site haritası ve HTML hreflang uyumluluğunu doğrulayan kapsamlı Türkçe yayıncı rehberi.',
            'meta_tags' => ['description' => 'XML site haritası ve HTML hreflang uyumluluğunu doğrulayan kapsamlı Türkçe yayıncı rehberi ve ödeme stratejileri.'],
            'content' => '<p>' . str_repeat('Detaylı Türkçe link kısaltma ve yayıncı gelir optimizasyonu rehberi içeriği. ', 60) . '</p>',
            'featured_image' => '/images/blog-assets/mrshort-dashboard.png',
            'cluster_key' => 'cpm-payout-optimization',
            'topic_key' => 'child-tr-hreflang-check',
            'faq_json' => [['question' => 'Hreflang uyumlu mu?', 'answer' => 'Evet hem HTML hem XML site haritasında tam uyumludur.']],
            'is_published' => true,
            'published_at' => now(),
        ]);

        SeoSitemapService::forgetCaches();
        $blogsXml = $this->get('/sitemaps/blogs.xml')->assertOk()->getContent();
        $this->assertStringContainsString('hreflang="tr" href="' . url('/tr/blog/' . $trChild->slug) . '"', $blogsXml);
        $this->assertStringContainsString('hreflang="en" href="' . url('/blog/' . $enParent->slug) . '"', $blogsXml);

        // Run seo:audit with English, Turkish, and Arabic posts published -> must score 100/100 with 0 open issues!
        $this->artisan('seo:audit')->assertExitCode(0);
        $latestAudit = SeoAuditRun::latest('id')->firstOrFail();
        $this->assertSame(100, $latestAudit->overall_score, json_encode($latestAudit->issues));
        $this->assertSame(0, $latestAudit->open_issues_count, json_encode($latestAudit->issues));
    }
}
