<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogVisualAsset;
use App\Models\Link;
use App\Models\Seo404Log;
use App\Models\SeoRedirect;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Seo\SeoBlogAutopilotService;
use App\Services\Seo\SeoSitemapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ModernizationAndSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_atomic_earnings_deduction_and_refund_spans_link_and_referral_columns(): void
    {
        $user = User::factory()->create([
            'link_earnings' => 6.0,
            'referral_earnings' => 4.0,
        ]);

        $this->assertEqualsWithDelta(10.0, $user->earnings, 0.0001);

        // Deducting more than available fails atomically
        $this->assertFalse($user->deductEarnings(12.0));
        $user->refresh();
        $this->assertEqualsWithDelta(10.0, $user->earnings, 0.0001);

        // Deducting 8.5 takes 6.0 from link_earnings and 2.5 from referral_earnings
        $this->assertTrue($user->deductEarnings(8.5));
        $user->refresh();
        $this->assertEqualsWithDelta(0.0, (float) $user->link_earnings, 0.0001);
        $this->assertEqualsWithDelta(1.5, (float) $user->referral_earnings, 0.0001);
        $this->assertEqualsWithDelta(1.5, $user->earnings, 0.0001);

        // Refund restores balance cleanly
        $user->refundEarnings(8.5);
        $this->assertEqualsWithDelta(10.0, $user->earnings, 0.0001);
    }

    public function test_technical_seo_endpoints_and_high_intent_landing_pages_work(): void
    {
        SeoSitemapService::forgetCaches();

        $category = BlogCategory::create([
            'name' => 'Monetization Guides',
            'slug' => 'monetization-guides',
            'is_active' => true,
        ]);

        $post = BlogPost::create([
            'category_id' => $category->id,
            'title' => 'How to Monetize Short Links in 2026',
            'slug' => 'how-to-monetize-short-links-2026',
            'locale' => 'en',
            'excerpt' => 'Complete guide to monetizing links.',
            'content' => '<h2>Introduction</h2><p>Monetize links effectively with MRShort.</p>',
            'featured_image' => '/images/blog-assets/mrshort-dashboard.png',
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        // Modular <sitemapindex> at /sitemap.xml
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
            ->assertSee('<sitemapindex', false)
            ->assertSee('/sitemaps/static.xml', false)
            ->assertSee('/sitemaps/alternatives.xml', false)
            ->assertSee('/sitemaps/monetize.xml', false)
            ->assertSee('/sitemaps/blogs.xml', false)
            ->assertSee('/image-sitemap.xml', false);

        // Segment sitemaps with individual URLs & xhtml:link hreflang
        $this->get('/sitemaps/static.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
            ->assertSee('/payout-rates', false)
            ->assertSee('/cpm-calculator', false)
            ->assertSee('/faq', false)
            ->assertSee('/payment-proof', false)
            ->assertSee('/advertising-rates', false)
            ->assertSee('xhtml:link', false)
            ->assertSee('hreflang="x-default"', false);

        $this->get('/sitemaps/alternatives.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
            ->assertSee('/alternatives/ouo-io', false)
            ->assertSee('/alternatives/cuty-io', false)
            ->assertSee('/alternatives/shrinkearn', false)
            ->assertSee('/alternatives/adf-ly', false)
            ->assertSee('xhtml:link', false)
            ->assertSee('hreflang="tr"', false);

        $this->get('/sitemaps/monetize.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
            ->assertSee('/monetize/telegram', false)
            ->assertSee('/monetize/discord', false)
            ->assertSee('/monetize/whatsapp', false)
            ->assertSee('/monetize/tiktok', false)
            ->assertSee('/monetize/file-sharing', false)
            ->assertSee('xhtml:link', false)
            ->assertSee('hreflang="ar"', false);

        $this->get('/sitemaps/blogs.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
            ->assertSee('/blog', false)
            ->assertSee('/blog/' . $post->slug, false)
            ->assertSee('xhtml:link', false)
            ->assertSee('hreflang="en"', false);

        // Image sitemap with PNG images
        $this->get('/image-sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
            ->assertSee('<image:image>', false)
            ->assertSee('/images/og/mrshort-og-default.png', false)
            ->assertSee('/images/blog-assets/mrshort-dashboard.png', false)
            ->assertDontSee('.svg', false);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Disallow: /admin')
            ->assertSee('Disallow: /link/')
            ->assertSee('Sitemap:')
            ->assertSee('/image-sitemap.xml');

        $this->get('/llms.txt')
            ->assertOk()
            ->assertSee('Core Platform Facts')
            ->assertSee('/cpm-calculator')
            ->assertSee('/payment-proof')
            ->assertSee('/faq');

        $this->get('/llms-full.txt')
            ->assertOk()
            ->assertSee('Comprehensive Platform')
            ->assertSee('/advertising-rates');

        $this->get('/indexnow-key.txt')
            ->assertOk();

        $this->get('/cpm-calculator')->assertOk()->assertSee('CPM Earnings');
        $this->get('/alternatives/ouo-io')->assertOk()->assertSee('Ouo.io');
        $this->get('/monetize/telegram')->assertOk()->assertSee('Telegram');
        $this->get('/faq')->assertOk()->assertSee('Frequently Asked');
        $this->get('/payment-proof')->assertOk()->assertSee('Payment Proof');
        $this->get('/advertising-rates')->assertOk()->assertSee('Advertising');
    }

    public function test_seo_redirect_middleware_and_noindex_header(): void
    {
        SeoRedirect::create([
            'from_path' => '/old-rates-page',
            'to_url' => '/payout-rates',
            'status_code' => 301,
            'is_active' => true,
        ]);

        $this->get('/old-rates-page')
            ->assertStatus(301)
            ->assertRedirect('/payout-rates');

        $this->assertDatabaseHas('seo_redirects', [
            'from_path' => '/old-rates-page',
            'hits' => 1,
        ]);

        // Missing blog post logs a 404 entry
        $this->get('/blog/this-article-does-not-exist-999')->assertStatus(404);
        $this->assertDatabaseHas('seo_404_logs', [
            'path' => '/blog/this-article-does-not-exist-999',
            'is_resolved' => false,
        ]);

        // Shortlink stats route includes X-Robots-Tag: noindex, nofollow
        $user = User::factory()->create();
        $link = Link::create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/resource',
            'code' => 'tst123',
        ]);

        $this->get('/stats/' . $link->code)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_autonomous_blog_autopilot_publishes_directly_with_embedded_site_visuals(): void
    {
        User::factory()->create(['is_admin' => true]);
        SiteSetting::set('seo_ai_provider', 'litellm_openai', 'seo');
        SiteSetting::set('seo_ai_base_url', 'https://mock-llm.test/v1', 'seo');
        SiteSetting::set('seo_ai_api_key', 'test-key-123', 'seo');
        SiteSetting::set('seo_ai_models', 'claude-sonnet-5', 'seo');

        $sections = [];
        for ($i = 1; $i <= 32; $i++) {
            $sections[] = "Strategy step #{$i}: Creators sharing verified Telegram links track Tier-1 country clicks, VIP CPM multipliers, and daily referral ledger payouts directly inside MrShort analytics.";
        }
        $p1 = implode(' ', array_slice($sections, 0, 11));
        $p2 = implode(' ', array_slice($sections, 11, 11));
        $p3 = implode(' ', array_slice($sections, 22, 10));

        $mockArticleJson = json_encode([
            'title' => 'How to Monetize Telegram Channels with High CPM Short Links',
            'slug' => 'monetize-telegram-channels-high-cpm-short-links',
            'excerpt' => 'A practical 2026 playbook for Telegram channel owners to stack base CPM rates with VIP and +10% Telegram bonuses.',
            'meta_description' => 'Learn how to monetize Telegram channels using MrShort live CPM rates, +10% verified Telegram traffic bonus, and fast crypto payouts.',
            'keywords' => 'telegram monetization, url shortener cpm, mrshort, telegram bonus, link earnings',
            'category' => 'Monetization Guides',
            'content_html' => '<div class="p-5 rounded-xl bg-white/5 border border-white/10 mb-6"><strong>TL;DR:</strong> Stack +10% Telegram bonuses with Tier-1 CPM rates.</div>'
                . '<h2>Why Telegram Traffic Converts So Well</h2><p>' . $p1 . '</p>'
                . '<h2>Inside the Publisher Dashboard</h2><p>' . $p2 . '</p>'
                . '<h2>Maximizing Your eCPM with Bonuses</h2><p>' . $p3 . '</p>'
                . '<h2>Frequently Asked Questions</h2><p>Check our <a href="/cpm-calculator">CPM Calculator</a> to estimate earnings.</p>',
        ]);

        Http::fake([
            'https://mock-llm.test/v1/chat/completions' => Http::response([
                'choices' => [
                    ['message' => ['content' => $mockArticleJson]],
                ],
            ], 200),
            'https://api.indexnow.org/indexnow' => Http::response(['ok' => true], 200),
        ]);

        $service = app(SeoBlogAutopilotService::class);
        $log = $service->runAutonomousPublish(
            'How to Monetize Telegram Channels',
            'monetize telegram channels',
            true
        );

        $this->assertSame('OK', $log->status, $log->summary ?? '');
        $this->assertGreaterThanOrEqual(1, $log->visuals_embedded);
        $this->assertGreaterThan(450, $log->word_count);

        $post = BlogPost::find($log->blog_post_id);
        $this->assertNotNull($post);
        $this->assertTrue($post->is_published);
        $this->assertNotNull($post->published_at);
        $this->assertSame('en', $post->locale);
        $this->assertNotEmpty($post->topic_key);
        $this->assertNotEmpty($post->focus_keyword);
        $this->assertNotEmpty($post->cluster_key);
        $this->assertStringEndsWith('.png', (string) $post->featured_image);
        $this->assertStringContainsString('<figure', $post->content);
        $this->assertStringContainsString('/images/blog-assets/', $post->content);
        $this->assertStringContainsString('.png', $post->content);
        $this->assertStringNotContainsString('.svg', $post->content);
        $this->assertGreaterThanOrEqual(6, BlogVisualAsset::count());
    }

    public function test_modernized_filament_admin_panel_and_clusters_render_cleanly(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Komuta Merkezi');

        $this->actingAs($admin)
            ->get('/admin/seo-autopilot')
            ->assertOk()
            ->assertSee('Tam Otomatik')
            ->assertSee('Konu Kümeleri')
            ->assertSee('Teknik SEO Denetimi Başlat');

        $this->actingAs($admin)
            ->get('/admin/seo-redirects')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/blog-posts')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/blog-visual-assets')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/seo404-logs')
            ->assertOk();
    }
}
