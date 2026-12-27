<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Country;
use App\Models\CpmRate;
use App\Models\Link;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\WithdrawalRequest;
use App\Services\Seo\SeoLocaleService;
use App\Services\Seo\SeoSitemapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MultilingualSeoAndLandingPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SeoSitemapService::forgetCaches();
        Cache::forget('public_footer_stats_v1');
        Cache::forget('public_payout_rates_v2');
        Cache::forget('seo_live_country_cpm_rates');
        Cache::forget('seo_live_advertiser_cpm_rates');
    }

    public function test_all_public_routes_render_valid_json_ld_without_blade_context_bug_and_with_png_og_images(): void
    {
        $category = BlogCategory::create([
            'name' => 'Monetization Guides',
            'slug' => 'monetization-guides',
            'is_active' => true,
        ]);

        $post = BlogPost::create([
            'category_id' => $category->id,
            'title' => 'Complete Telegram Monetization Playbook',
            'slug' => 'complete-telegram-monetization-playbook',
            'locale' => 'en',
            'excerpt' => 'Learn how to monetize Telegram channels with high CPM short links.',
            'content' => '<h2>Why Telegram Traffic Converts</h2><p>Telegram traffic converts strongly on mobile.</p><h2>Stacking VIP Bonuses</h2><p>Use VIP tiers and +10% Telegram bonuses.</p>',
            'featured_image' => '/images/blog-assets/mrshort-dashboard.png',
            'faq_json' => [
                ['question' => 'Does Telegram +10% bonus stack with VIP?', 'answer' => 'Yes, both multipliers stack on valid clicks.'],
            ],
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        $routes = [
            '/',
            '/payout-rates',
            '/cpm-calculator',
            '/faq',
            '/payment-proof',
            '/advertising-rates',
            '/alternatives',
            '/alternatives/exe-io',
            '/alternatives/cuty-io',
            '/alternatives/shrinkearn',
            '/alternatives/adf-ly',
            '/monetize',
            '/monetize/telegram',
            '/monetize/discord',
            '/monetize/whatsapp',
            '/monetize/tiktok',
            '/monetize/file-sharing',
            '/blog',
            '/blog/' . $post->slug,
            '/api-documentation',
            '/contact',
            '/tr/faq',
            '/es/payout-rates',
            '/ar/advertising-rates',
        ];

        foreach ($routes as $uri) {
            $response = $this->get($uri);
            $response->assertOk();

            $html = $response->getContent();

            // Zero Blade @context leakage or Route::view() internal parameter leakage in hreflang/switcher links
            $this->assertStringNotContainsString('<?php', $html, "Raw <?php leaked on {$uri}");
            $this->assertStringNotContainsString('__contextArgs', $html, "Broken @context directive leaked on {$uri}");
            $this->assertStringNotContainsString('status=200', $html, "Route::view internal status=200 query param leaked on {$uri}");
            $this->assertStringNotContainsString('?view=', $html, "Route::view internal view= query param leaked on {$uri}");

            // Every <script type="application/ld+json"> parses cleanly and starts with @context = https://schema.org
            $matched = preg_match_all('/<script\s+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $matches);
            $this->assertGreaterThanOrEqual(1, $matched, "Missing JSON-LD script on {$uri}");

            foreach ($matches[1] as $rawJson) {
                $decoded = json_decode(trim($rawJson), true);
                $this->assertSame(JSON_ERROR_NONE, json_last_error(), "Invalid JSON-LD on {$uri}: " . json_last_error_msg());
                $this->assertIsArray($decoded, "JSON-LD did not decode to array on {$uri}");
                $this->assertSame('https://schema.org', $decoded['@context'] ?? null, "Missing https://schema.org @context on {$uri}");
                $this->assertNotEmpty($decoded['@graph'] ?? [], "Empty @graph on {$uri}");
            }

            // PNG OG & Twitter images exist on disk (never .svg)
            $this->assertSame(1, preg_match('/<meta\s+property=["\']og:image["\']\s+content=["\']([^"\']+)["\']/i', $html, $ogMatch), "Missing og:image on {$uri}");
            $this->assertSame(1, preg_match('/<meta\s+name=["\']twitter:image["\']\s+content=["\']([^"\']+)["\']/i', $html, $twMatch), "Missing twitter:image on {$uri}");

            foreach ([$ogMatch[1], $twMatch[1]] as $imgUrl) {
                $path = (string) parse_url($imgUrl, PHP_URL_PATH);
                $this->assertStringEndsWith('.png', strtolower($path), "OG/Twitter image must be PNG on {$uri}, got {$imgUrl}");
                $this->assertStringStartsWith('/images/', $path, "OG/Twitter image must live under /images/ on {$uri}");
                $this->assertFileExists(public_path(ltrim($path, '/')), "OG image file missing on disk for {$uri}: {$path}");
            }
        }
    }

    public function test_cold_start_footer_avoids_tiny_counters_and_shows_trustworthy_metrics(): void
    {
        // Ensure cold-start DB (0 links, 0 clicks, fake_*_base = 0)
        SiteSetting::set('fake_users_base', '0', 'general');
        SiteSetting::set('fake_links_base', '0', 'general');
        SiteSetting::set('fake_clicks_base', '0', 'general');
        SiteSetting::clearCache();
        Cache::forget('public_footer_stats_v1');

        $response = $this->get('/');
        $response->assertOk();

        $html = $response->getContent();
        $this->assertStringNotContainsString('1 Click', $html);
        $this->assertStringNotContainsString('0 Links', $html);
        $this->assertStringContainsString('99.9%', $html);
        $this->assertStringContainsString('200+', $html);
        $this->assertStringContainsString('24h', $html);
    }

    public function test_english_root_301_redirects_multilingual_hreflang_canonicals_rtl_and_stateless_isolation(): void
    {
        // 1. /en and /en/{any}?query 301-redirect to clean root
        $this->get('/en')
            ->assertStatus(301)
            ->assertRedirect('/');

        $this->get('/en/payout-rates?foo=bar')
            ->assertStatus(301)
            ->assertRedirect('/payout-rates?foo=bar');

        // 2. All non-default active locales render 200 with self-referencing canonicals, hreflang x-default + 8 locales, og:locale
        $localeService = app(SeoLocaleService::class);
        $nonDefaultLocales = ['tr', 'es', 'pt', 'de', 'fr', 'ar', 'hi'];
        $allExpectedHreflangs = ['x-default', 'en', 'tr', 'es', 'pt', 'de', 'fr', 'ar', 'hi'];
        $samplePaths = [
            '/faq',
            '/payment-proof',
            '/advertising-rates',
            '/payout-rates',
            '/cpm-calculator',
            '/alternatives/exe-io',
            '/monetize/telegram',
        ];

        foreach ($nonDefaultLocales as $locale) {
            $expectedOgLocale = $localeService->ogLocale($locale);

            foreach ($samplePaths as $path) {
                $uri = "/{$locale}{$path}";
                $res = $this->get($uri);
                $res->assertOk();

                $html = $res->getContent();
                $expectedCanonical = url($uri);

                $this->assertMatchesRegularExpression(
                    '/<link\s+rel=["\']canonical["\']\s+href=["\']' . preg_quote($expectedCanonical, '/') . '["\']\s*\/?>/i',
                    $html,
                    "Self-referencing canonical mismatch on {$uri}"
                );

                foreach ($allExpectedHreflangs as $hl) {
                    $this->assertMatchesRegularExpression(
                        '/<link\s+rel=["\']alternate["\']\s+hreflang=["\']' . preg_quote($hl, '/') . '["\']\s+href=["\'][^"\']+["\']\s*\/?>/i',
                        $html,
                        "Missing hreflang={$hl} on {$uri}"
                    );
                }

                $this->assertStringContainsString('<meta property="og:locale" content="' . $expectedOgLocale . '"/>', $html);
                $this->assertStringContainsString('<meta property="og:locale:alternate" content="en_US"/>', $html);
            }
        }

        // 3. Arabic RTL html attribute
        $arHtml = $this->get('/ar/faq')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<html[^>]*\blang=["\']ar["\'][^>]*\bdir=["\']rtl["\']/i', $arHtml);

        $enHtml = $this->get('/faq')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<html[^>]*\blang=["\']en["\'][^>]*\bdir=["\']ltr["\']/i', $enHtml);

        // 4. SetPublicLocale statelessness: /tr must NOT write session/cookies or pollute /payout-rates, /dashboard, or /admin
        $trRes = $this->get('/tr/faq')->assertOk();
        $this->assertSame('tr', app()->getLocale());
        $this->assertFalse(session()->has('locale'));
        $trRes->assertCookieMissing('locale');

        $this->get('/payout-rates')->assertOk();
        $this->assertSame('en', app()->getLocale());

        $user = User::factory()->create(['is_admin' => false, 'status' => 'active']);
        $this->actingAs($user, 'web');

        $this->get('/tr/faq')->assertOk();
        $this->assertFalse(session()->has('locale'));

        $dashRes = $this->get('/dashboard');
        $dashRes->assertOk();
        $this->assertSame('en', app()->getLocale());
        $this->assertMatchesRegularExpression('/<html[^>]*\blang=["\']en["\']/i', $dashRes->getContent());
        $dashRes->assertDontSee('Reklamlarım');

        $admin = User::factory()->create(['is_admin' => true, 'status' => 'active']);
        $this->actingAs($admin, 'web');

        $this->get('/tr/faq')->assertOk();
        $this->get('/dashboard')->assertOk();
        $this->assertSame('en', app()->getLocale());

        $this->get('/admin')->assertOk()->assertSee('Komuta Merkezi');
        $this->assertSame('tr', app()->getLocale());
    }

    public function test_competitor_pages_payout_rates_payment_proof_advertising_rates_and_shortlink_non_collision(): void
    {
        // 1. /payout-rates shows both Desktop CPM and Mobile CPM columns
        $payoutHtml = $this->get('/payout-rates')->assertOk()->getContent();
        $this->assertStringContainsString('Desktop CPM', $payoutHtml);
        $this->assertStringContainsString('Mobile CPM', $payoutHtml);

        // 2. /payment-proof with 0 paid withdrawals shows 0 fabricated paid rows
        $emptyProofRes = $this->get('/payment-proof')->assertOk();
        $emptyProofHtml = $emptyProofRes->getContent();
        $this->assertStringNotContainsString('<tbody>', $emptyProofHtml);
        $this->assertStringContainsString('No public payout rows recorded yet in this environment', $emptyProofHtml);

        // With a paid withdrawal, masks username (e.g. alice92 -> al***92) and never exposes raw username
        $paidUser = User::factory()->create(['name' => 'alice92', 'email' => 'alice92@example.com']);
        WithdrawalRequest::create([
            'user_id' => $paidUser->id,
            'amount' => 42.50,
            'payment_method' => 'usdt',
            'payment_details' => ['wallet' => 'T123'],
            'status' => 'paid',
        ]);

        $populatedProofHtml = $this->get('/payment-proof')->assertOk()->getContent();
        $this->assertStringContainsString('al***92', $populatedProofHtml);
        $this->assertStringNotContainsString('alice92', $populatedProofHtml);
        $this->assertStringContainsString('$42.50', $populatedProofHtml);
        $this->assertStringContainsString('Crypto (USDT)', $populatedProofHtml);

        // 3. /advertising-rates renders live advertiser_rate from DB
        $country = Country::create(['name' => 'United States', 'iso_code' => 'US']);
        CpmRate::create([
            'country_id' => $country->id,
            'publisher_rate' => 8.50,
            'advertiser_rate' => 14.75,
        ]);
        Cache::forget('seo_live_advertiser_cpm_rates');

        $this->get('/advertising-rates')
            ->assertOk()
            ->assertSee('$14.75', false);

        // 4. All 7 competitors and all 7 channels return 200 and appear in modular sitemaps
        $competitors = ['ouo-io', 'shrinkme-io', 'exe-io', 'cuty-io', 'shrinkearn', 'linkvertise', 'adf-ly'];
        $altSitemap = $this->get('/sitemaps/alternatives.xml')->assertOk()->getContent();
        foreach ($competitors as $slug) {
            $this->get("/alternatives/{$slug}")->assertOk();
            $this->assertStringContainsString("/alternatives/{$slug}</loc>", $altSitemap);
        }

        $channels = ['telegram', 'youtube', 'wordpress', 'discord', 'whatsapp', 'tiktok', 'file-sharing'];
        $monSitemap = $this->get('/sitemaps/monetize.xml')->assertOk()->getContent();
        foreach ($channels as $slug) {
            $this->get("/monetize/{$slug}")->assertOk();
            $this->assertStringContainsString("/monetize/{$slug}</loc>", $monSitemap);
        }

        // 5. Shortlink /{code} redirect still returns 302 to destination URL, and reserved SEO/locale codes cannot hijack routes
        $owner = User::factory()->create();
        Link::create([
            'user_id' => $owner->id,
            'original_url' => 'https://example.com/short-target-page',
            'code' => 'abc123',
        ]);

        $this->get('/abc123')
            ->assertStatus(302)
            ->assertRedirect('https://example.com/short-target-page');

        $reservedWords = ['faq', 'payment-proof', 'advertising-rates', 'tr', 'ar', 'en', 'sitemaps'];
        foreach ($reservedWords as $reserved) {
            $this->assertTrue(Link::isReservedCode($reserved), "Expected '{$reserved}' to be reserved in Link::isReservedCode()");
        }

        // API custom alias creation rejects reserved SEO & locale words
        $token = $owner->createToken('Alias Guard')->plainTextToken;
        foreach (['faq', 'payment-proof', 'advertising-rates'] as $alias) {
            $this->withHeader('Authorization', 'Bearer ' . $token)
                ->postJson('/api/shorten', [
                    'url' => 'https://example.com/should-fail',
                    'alias' => $alias,
                ])
                ->assertStatus(422);
        }

        // Verify shortlink regex guard itself excludes SEO & locale prefixes
        $shortlinkRoute = Route::getRoutes()->getByName('shortlink.redirect');
        $this->assertNotNull($shortlinkRoute);
        $pattern = '/' . $shortlinkRoute->wheres['code'] . '/';
        foreach (['faq', 'payment-proof', 'advertising-rates', 'tr', 'ar', 'en', 'sitemaps'] as $reserved) {
            $this->assertSame(0, preg_match($pattern, $reserved), "Shortlink catch-all regex must NOT match '{$reserved}'");
        }
        $this->assertSame(1, preg_match($pattern, 'abc123'));
    }

    public function test_multilingual_blog_fallback_301_redirect_and_toc_schema_rendering(): void
    {
        $category = BlogCategory::create([
            'name' => 'CPM & Payouts',
            'slug' => 'cpm-and-payouts',
            'is_active' => true,
        ]);

        $post = BlogPost::create([
            'category_id' => $category->id,
            'title' => 'How Tier-1 CPM Rates Work in 2026',
            'slug' => 'how-tier-1-cpm-rates-work-2026',
            'locale' => 'en',
            'excerpt' => 'Breakdown of Tier-1 CPM payout rates.',
            'content' => '<h2>Understanding Base CPM</h2><p>First section content here.</p><h2>Adding VIP Multipliers</h2><p>Second section content here.</p>',
            'featured_image' => '/images/blog-assets/mrshort-payout-rates.png',
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);

        // 1. /{locale}/blog/{english-only-slug} returns 301 to /blog/{english-only-slug}
        $this->get('/tr/blog/' . $post->slug)
            ->assertStatus(301)
            ->assertRedirect('/blog/' . $post->slug);

        $this->get('/ar/blog/' . $post->slug)
            ->assertStatus(301)
            ->assertRedirect('/blog/' . $post->slug);

        // 2. /{locale}/blog with 0 localized posts returns 200 with English fallback, canonical -> /blog, and noindex, follow
        $fallbackRes = $this->get('/tr/blog');
        $fallbackRes->assertOk();
        $fallbackHtml = $fallbackRes->getContent();
        $this->assertStringContainsString($post->title, $fallbackHtml);
        $this->assertStringContainsString('<link rel="canonical" href="' . route('blog.index') . '"/>', $fallbackHtml);
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow"/>', $fallbackHtml);

        // 3. blog.show renders Table of Contents anchors, reading time, and Article + BreadcrumbList JSON-LD
        $showRes = $this->get('/blog/' . $post->slug);
        $showRes->assertOk();
        $showHtml = $showRes->getContent();

        $this->assertStringContainsString('href="#understanding-base-cpm"', $showHtml);
        $this->assertStringContainsString('id="understanding-base-cpm"', $showHtml);
        $this->assertStringContainsString('href="#adding-vip-multipliers"', $showHtml);
        $this->assertStringContainsString('min read', $showHtml);

        $this->assertSame(1, preg_match('/<script\s+type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $showHtml, $m));
        $decoded = json_decode(trim($m[1]), true);
        $this->assertSame(JSON_ERROR_NONE, json_last_error());
        $types = collect($decoded['@graph'] ?? [])->pluck('@type')->all();
        $this->assertContains('Article', $types);
        $this->assertContains('BreadcrumbList', $types);

        // 4. Same-locale cluster supporting post referencing pillar via parent_post_id keeps own hreflang="en" & "x-default"
        $supportPost = BlogPost::create([
            'category_id' => $category->id,
            'title' => 'Desktop vs Mobile Tier-1 CPM Breakdown',
            'slug' => 'desktop-vs-mobile-tier-1-cpm-breakdown',
            'locale' => 'en',
            'cluster_key' => 'cpm-payout-optimization',
            'is_pillar' => false,
            'parent_post_id' => $post->id,
            'excerpt' => 'Supporting cluster guide linked to pillar.',
            'content' => '<h2>Desktop vs Mobile</h2><p>Equal parity payouts across devices.</p>',
            'featured_image' => '/images/blog-assets/mrshort-payout-rates.png',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $supportHtml = $this->get('/blog/' . $supportPost->slug)->assertOk()->getContent();
        $expectedSupportUrl = route('blog.show', $supportPost->slug);
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="' . $expectedSupportUrl . '"/>', $supportHtml);
        $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="' . $expectedSupportUrl . '"/>', $supportHtml);
        $this->assertStringNotContainsString('hreflang="en" href="' . route('blog.show', $post->slug) . '"', $supportHtml);
    }

    public function test_stateless_locale_isolation_without_manual_reset_and_two_char_shortlink_routing(): void
    {
        $user = User::factory()->create(['is_admin' => false, 'status' => 'active']);
        $admin = User::factory()->create(['is_admin' => true, 'status' => 'active']);

        // 1. Switching /tr/faq -> /dashboard -> /admin -> /dashboard -> /payout-rates in the same app instance
        // MUST NOT leak 'tr' into /dashboard even without manual app()->setLocale('en').
        $this->get('/tr/faq')->assertOk();
        $this->assertSame('tr', app()->getLocale());

        $this->actingAs($user, 'web');
        $dashRes = $this->get('/dashboard')->assertOk();
        $this->assertSame('en', app()->getLocale(), 'SetPublicLocale leaked prior localized request locale into /dashboard');
        $this->assertSame('en', \Carbon\Carbon::getLocale());
        $this->assertMatchesRegularExpression('/<html[^>]*\blang=["\']en["\']/i', $dashRes->getContent());

        $this->actingAs($admin, 'web');
        $this->get('/admin')->assertOk();
        $this->assertSame('tr', app()->getLocale());

        $this->actingAs($user, 'web');
        $dashAfterAdmin = $this->get('/dashboard')->assertOk();
        $this->assertSame('en', app()->getLocale(), 'Admin Turkish locale leaked into subsequent /dashboard request');
        $this->assertMatchesRegularExpression('/<html[^>]*\blang=["\']en["\']/i', $dashAfterAdmin->getContent());

        $this->get('/payout-rates')->assertOk();
        $this->assertSame('en', app()->getLocale());

        // 2. Non-locale 2-char shortlink code (e.g. /xy) and 4-char code (/ab12) must still route to LinkController::redirect
        Link::create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/two-char-target',
            'code' => 'xy',
        ]);
        Link::create([
            'user_id' => $user->id,
            'original_url' => 'https://example.com/four-char-target',
            'code' => 'ab12',
        ]);

        $this->get('/xy')
            ->assertStatus(302)
            ->assertRedirect('https://example.com/two-char-target');

        $this->get('/ab12')
            ->assertStatus(302)
            ->assertRedirect('https://example.com/four-char-target');
    }
}
