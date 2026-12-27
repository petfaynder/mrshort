<?php

namespace Tests\Feature;

use App\Jobs\GenerateAutonomousBlogPostJob;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogVisualAsset;
use App\Models\Seo404Log;
use App\Models\SeoAuditRun;
use App\Models\SeoRedirect;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\Seo\SeoBlogAutopilotService;
use App\Services\Seo\SeoContentQualityService;
use App\Services\Seo\SeoSitemapService;
use App\Services\Seo\SeoTopicClusterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class AutonomousBlogQualityAndClustersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SeoSitemapService::forgetCaches();
    }

    protected function configureMockAi(): void
    {
        User::factory()->create(['is_admin' => true]);
        SiteSetting::set('seo_ai_provider', 'litellm_openai', 'seo');
        SiteSetting::set('seo_ai_base_url', 'https://mock-llm.test/v1', 'seo');
        SiteSetting::set('seo_ai_api_key', 'test-key-123', 'seo');
        SiteSetting::set('seo_ai_models', 'claude-sonnet-5', 'seo');
    }

    protected function buildDistinctLongHtml(string $seedWord, string $bodyParagraphsPrefix, bool $withTable = true): string
    {
        $topics = [
            'alpha' => [
                'h1' => 'How Publisher Revenue Scales with Geographic Targeting',
                'h2' => 'Comparing Tier-1 and Emerging Traffic Conversions',
                'h3' => 'Automating Link Creation Inside Publisher Workflows',
                'vocab' => ['geographic', 'conversion', 'targeting', 'publisher', 'earnings', 'bandwidth', 'attribution', 'referral', 'dashboard', 'analytics'],
            ],
            'beta' => [
                'h1' => 'Understanding Interstitial Speed on Mobile Browsers',
                'h2' => 'Reducing Visitor Drop-Off Across Telegram WebView',
                'h3' => 'Balancing Ad Frequency with Returning Audience Trust',
                'vocab' => ['mobile', 'webview', 'latency', 'completion', 'interstitial', 'retention', 'viewport', 'android', 'iphone', 'session'],
            ],
            'gamma' => [
                'h1' => 'Structuring Crypto and Bank Payout Schedules Efficiently',
                'h2' => 'Zero-Fee Settlement Advantages Using USDT TRC20',
                'h3' => 'Tracking Per-Click Commissions Across Team Campaigns',
                'vocab' => ['settlement', 'treasury', 'cryptomus', 'blockchain', 'withdrawal', 'papara', 'ledger', 'invoice', 'commission', 'liquidity'],
            ],
        ];

        $cfg = $topics[$seedWord] ?? $topics['alpha'];
        $makeParagraph = function (int $offset) use ($cfg, $bodyParagraphsPrefix): string {
            $sentences = [];
            for ($i = 0; $i < 16; $i++) {
                $v1 = $cfg['vocab'][($i + $offset) % count($cfg['vocab'])];
                $v2 = $cfg['vocab'][($i + $offset + 3) % count($cfg['vocab'])];
                $sentences[] = "{$bodyParagraphsPrefix} segment " . ($offset + $i + 1) . " highlights {$v1} efficiency alongside {$v2} reporting accuracy across real publisher traffic.";
            }

            return '<p>' . implode(' ', $sentences) . '</p>';
        };

        $table = $withTable
            ? '<table><thead><tr><th>Metric</th><th>Value</th></tr></thead><tbody><tr><td>Minimum Payout</td><td>$5.00</td></tr></tbody></table>'
            : '';

        return '<div class="p-5 rounded-xl bg-white/5 border border-white/10 mb-6"><strong>TL;DR:</strong> Practical strategy for ' . e($bodyParagraphsPrefix) . '.</div>'
            . '<h2>' . $cfg['h1'] . '</h2>' . $makeParagraph(10)
            . '<h2>' . $cfg['h2'] . '</h2>' . $makeParagraph(30) . $table
            . '<ul><li>Check <a href="/payout-rates">live CPM rates</a></li><li>Estimate with <a href="/cpm-calculator">CPM calculator</a></li></ul>'
            . '<h2>' . $cfg['h3'] . '</h2>' . $makeParagraph(50)
            . '<h2>Frequently Asked Questions</h2><p>Visit <a href="/faq">our FAQ</a> or <a href="/register">sign up free</a>.</p>';
    }

    public function test_autopilot_publishes_immediately_without_repeating_topics_and_embeds_existing_png_screenshots(): void
    {
        $this->configureMockAi();

        $responses = [
            json_encode([
                'title' => 'How to Earn Money with Short Links in 2026',
                'slug' => 'how-to-earn-money-with-short-links-2026',
                'excerpt' => 'A complete publisher blueprint for earning consistent USD revenue from shortened links in 2026.',
                'meta_description' => 'Discover how to earn money with short links in 2026 using MRShort Tier-1 CPM rates, VIP boosts, and fast zero-fee payouts.',
                'keywords' => 'how to earn money with short links, mrshort, cpm payouts',
                'category' => 'Monetization Guides',
                'faqs' => [
                    ['question' => 'How much can beginners earn with short links?', 'answer' => 'Beginners earn based on visitor country CPM and valid completions starting from the very first click.'],
                ],
                'content_html' => $this->buildDistinctLongHtml('alpha', 'Alpha publisher strategy'),
            ]),
            json_encode([
                'title' => 'How URL Shortener Payout Rates Work: Tier-1 CPM',
                'slug' => 'how-url-shortener-payout-rates-work-2026',
                'excerpt' => 'Detailed breakdown of Desktop vs Mobile CPM tiers, VIP multipliers, and Telegram traffic bonuses.',
                'meta_description' => 'Learn how URL shortener payout rates work in 2026 across Tier-1 countries, mobile parity, and +30% bonus stacking.',
                'keywords' => 'how url shortener payout rates work, desktop cpm, mobile cpm',
                'category' => 'CPM & Payouts',
                'content_html' => $this->buildDistinctLongHtml('beta', 'Beta mobile completion'),
            ]),
            json_encode([
                'title' => '12 Proven Ways to Get More Paid Views on Links',
                'slug' => '12-proven-ways-to-get-more-paid-views-2026',
                'excerpt' => 'Actionable distribution tactics across Telegram, Discord, YouTube, and SEO hubs to boost paid clicks.',
                'meta_description' => 'Explore 12 proven ways to get more paid views on shortened links across Telegram, YouTube, Discord, and search traffic.',
                'keywords' => 'ways to get more paid views, link traffic, telegram views',
                'category' => 'Growth Strategies',
                'content_html' => $this->buildDistinctLongHtml('gamma', 'Gamma crypto payout'),
            ]),
        ];

        $callIndex = 0;
        Http::fake([
            'https://mock-llm.test/v1/chat/completions' => function () use (&$callIndex, $responses) {
                $body = $responses[$callIndex] ?? $responses[0];
                $callIndex++;

                return Http::response([
                    'choices' => [['message' => ['content' => $body]]],
                ], 200);
            },
            'https://api.indexnow.org/indexnow' => Http::response(['ok' => true], 200),
        ]);

        $service = app(SeoBlogAutopilotService::class);

        $logs = [];
        for ($i = 0; $i < 3; $i++) {
            $logs[] = $service->runAutonomousPublish(null, null, true);
        }

        foreach ($logs as $idx => $log) {
            $this->assertSame('OK', $log->status, "Run #{$idx} failed: " . ($log->summary ?? ''));
        }

        $posts = BlogPost::orderBy('id')->get();
        $this->assertCount(3, $posts);

        // Unique topic_key, focus_keyword, slug; zero human approval; never repeats legacy WordPress loop title
        $this->assertCount(3, $posts->pluck('topic_key')->unique());
        $this->assertCount(3, $posts->pluck('focus_keyword')->unique());
        $this->assertCount(3, $posts->pluck('slug')->unique());

        foreach ($posts as $post) {
            $this->assertTrue($post->is_published);
            $this->assertNotNull($post->published_at);
            $this->assertNotSame('WordPress Link Monetization Without SEO Damage', $post->title);

            // Real .png screenshot embedded & exists on disk
            $this->assertMatchesRegularExpression('/\/images\/blog-assets\/mrshort-[a-z0-9-]+\.png/', $post->content);
            $this->assertStringNotContainsString('.svg', (string) $post->featured_image);

            preg_match_all('/src=["\']([^"\']*\/images\/blog-assets\/[^"\']+)["\']/i', $post->content, $imgMatches);
            $this->assertNotEmpty($imgMatches[1]);
            foreach ($imgMatches[1] as $imgSrc) {
                $relPath = ltrim((string) parse_url($imgSrc, PHP_URL_PATH), '/');
                $this->assertStringEndsWith('.png', $relPath);
                $this->assertFileExists(public_path($relPath));
            }
        }
    }

    public function test_near_duplicate_topic_detection_similarity_guard_link_sanitization_and_soft_table_deduction(): void
    {
        $clusters = app(SeoTopicClusterService::class);
        $quality = app(SeoContentQualityService::class);

        // 1. Token-Jaccard near-duplicate topic detection
        $existing = [
            ['title' => 'WordPress Link Monetization Without SEO Damage', 'focus_keyword' => 'wordpress link monetization'],
        ];
        $this->assertTrue($clusters->isNearDuplicateTopic(
            'WordPress Link Monetization Without Damaging SEO in 2026',
            'wordpress link monetization',
            $existing
        ));
        $this->assertFalse($clusters->isNearDuplicateTopic(
            'Automating Bulk Link Creation via Sanctum REST API',
            'url shortener rest api automation',
            $existing
        ));

        // 2. Bigram similarity guard
        $sampleHtml = '<p>Creators sharing verified Telegram links track Tier-1 country clicks, VIP CPM multipliers, and daily referral ledger payouts directly inside MRShort analytics for predictable revenue growth.</p>';
        $this->assertTrue($quality->tooSimilarToRecent($sampleHtml, [$sampleHtml], 0.38));

        // 3. Internal link sanitization strips invented dead paths and rewrites aliases while keeping valid routes
        $dirtyHtml = '<p>Check <a href="/payout-rates">rates</a>, <a href="/calculator">calc</a>, <a href="/alternatives/exe-io">Exe.io</a>, and <a href="/invented-fake-guide">Dead Link</a>.</p>';
        $sanitized = $quality->sanitizeInternalLinks($dirtyHtml);
        $this->assertStringContainsString('href="/payout-rates"', $sanitized['html']);
        $this->assertStringContainsString('href="/cpm-calculator"', $sanitized['html']);
        $this->assertStringContainsString('href="/alternatives/exe-io"', $sanitized['html']);
        $this->assertStringNotContainsString('/invented-fake-guide', $sanitized['html']);
        $this->assertStringContainsString('Dead Link', $sanitized['html']);
        $this->assertContains('/invented-fake-guide', $sanitized['removed']);

        // 4. Missing <table> is ONLY a soft score deduction (ok === true, score < 100, warning present)
        $noTableHtml = $this->buildDistinctLongHtml('beta', 'Tableless content validation', false);
        $gate = $quality->gateLongContent($noTableHtml);
        $this->assertTrue($gate['ok']);
        $this->assertLessThan(100, $gate['score']);
        $this->assertNotEmpty($gate['warnings']);

        // 5. Dynamic AI topic ideation retries on near-duplicate proposal and succeeds on fresh topic (even without <table>)
        $this->configureMockAi();
        $service = app(SeoBlogAutopilotService::class);
        $cat = BlogCategory::create(['name' => 'Guides', 'slug' => 'guides', 'is_active' => true]);

        foreach ($service->topicPool() as $idx => $poolItem) {
            BlogPost::create([
                'category_id' => $cat->id,
                'title' => $poolItem['topic'],
                'slug' => ($poolItem['topic_key'] ?? 'pool-' . $idx) . '-' . $idx,
                'locale' => 'en',
                'topic_key' => $poolItem['topic_key'],
                'focus_keyword' => $poolItem['keyword'],
                'cluster_key' => $poolItem['cluster_key'],
                'is_pillar' => $poolItem['is_pillar'],
                'content' => '<p>Unique archive item number ' . $idx . ' covering distinct topic ' . Str::random(12) . '.</p>',
                'featured_image' => '/images/blog-assets/mrshort-homepage.png',
                'is_published' => true,
                'published_at' => now()->subDays($idx + 1),
            ]);
        }

        $aiCall = 0;
        Http::fake([
            'https://mock-llm.test/v1/chat/completions' => function () use (&$aiCall, $noTableHtml) {
                $aiCall++;
                if ($aiCall === 1) {
                    // Attempt 1: collides with pool topic 'how-to-earn-money-with-short-links'
                    $payload = json_encode([
                        'topic' => 'How to Earn Money with Short Links: Complete Publisher Playbook',
                        'keyword' => 'how to earn money with short links',
                        'cluster_key' => 'competitor-migrations',
                        'category' => 'Monetization Guides',
                    ]);
                } elseif ($aiCall === 2) {
                    // Attempt 2: genuinely fresh topic
                    $payload = json_encode([
                        'topic' => 'Monetizing Notion Templates & Study Guides via Short Links',
                        'keyword' => 'monetize notion templates short links',
                        'cluster_key' => 'creator-platforms',
                        'category' => 'Monetization Guides',
                    ]);
                } else {
                    // Article generation (without <table> and containing an invented dead link)
                    $payload = json_encode([
                        'title' => 'Monetizing Notion Templates & Study Guides Effectively',
                        'slug' => 'monetizing-notion-templates-study-guides',
                        'excerpt' => 'How Notion template creators and educators earn recurring USD payouts using clean short links.',
                        'meta_description' => 'Learn how Notion template creators and study guide publishers monetize free downloads using MRShort high-CPM links.',
                        'keywords' => 'monetize notion templates, study guide links, mrshort',
                        'category' => 'Monetization Guides',
                        'content_html' => $noTableHtml . '<p>Ignore <a href="/invented-phantom-path">phantom link</a>.</p>',
                    ]);
                }

                return Http::response([
                    'choices' => [['message' => ['content' => $payload]]],
                ], 200);
            },
            'https://api.indexnow.org/indexnow' => Http::response(['ok' => true], 200),
        ]);

        $this->assertTrue(
            $clusters->isNearDuplicateTopic(
                'How to Earn Money with Short Links: Complete Publisher Playbook',
                'how to earn money with short links',
                BlogPost::all(['title', 'focus_keyword'])->map(fn ($p) => ['title' => $p->title, 'focus_keyword' => $p->focus_keyword])->all()
            ),
            'Expected seeded DB posts to trigger near-duplicate detection'
        );

        $log = $service->runAutonomousPublish(null, null, true);
        $this->assertSame('OK', $log->status, ($log->title ?? '') . ' | ' . ($log->summary ?? '') . ' | ' . json_encode($log->details));
        $this->assertSame(3, $aiCall, 'Expected 1 rejected ideation + 1 accepted ideation + 1 article generation');

        $newPost = BlogPost::find($log->blog_post_id);
        $this->assertNotNull($newPost);
        $this->assertTrue($newPost->is_published);
        $this->assertStringNotContainsString('/invented-phantom-path', $newPost->content);
    }

    public function test_cli_commands_upgrade_legacy_svgs_create_audit_runs_and_turkish_filament_ui_renders(): void
    {
        // 1. Seed legacy .svg visual asset & blog post, verify app:ensure-defaults upgrades both to .png
        BlogVisualAsset::create([
            'key' => 'mrshort-dashboard',
            'title' => 'Legacy Dashboard SVG',
            'category' => 'dashboard',
            'image_path' => '/images/blog-assets/mrshort-dashboard.svg',
            'alt_text' => 'Dashboard',
            'is_active' => true,
        ]);

        $cat = BlogCategory::create(['name' => 'News', 'slug' => 'news', 'is_active' => true]);
        $legacyPost = BlogPost::create([
            'category_id' => $cat->id,
            'title' => 'Legacy Post with SVG Cover and Clean Content',
            'slug' => 'legacy-post-svg-cover',
            'locale' => 'en',
            'excerpt' => 'A legacy post that originally referenced an SVG blog asset before PNG upgrade.',
            'content' => '<h2>Dashboard Overview</h2><p>' . str_repeat('Detailed publisher revenue analysis and link tracking metrics. ', 35) . '</p><img src="/images/blog-assets/mrshort-dashboard.svg" alt="Dash"><h2>Next Steps</h2><p>' . str_repeat('Optimize CPM payouts by targeting Tier-1 audiences and enabling bonuses. ', 35) . '</p><h2>Summary</h2><p>Visit <a href="/payout-rates">payout rates</a> and <a href="/cpm-calculator">calculator</a>.</p>',
            'featured_image' => '/images/blog-assets/mrshort-dashboard.svg',
            'meta_tags' => ['description' => 'A legacy post upgraded from SVG screenshots to crisp high-resolution PNG screenshots on MRShort.'],
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        $this->artisan('app:ensure-defaults')->assertExitCode(0);

        $this->assertSame('/images/blog-assets/mrshort-dashboard.png', BlogVisualAsset::where('key', 'mrshort-dashboard')->value('image_path'));
        $legacyPost->refresh();
        $this->assertSame('/images/blog-assets/mrshort-dashboard.png', $legacyPost->featured_image);
        $this->assertStringContainsString('/images/blog-assets/mrshort-dashboard.png', $legacyPost->content);
        $this->assertStringNotContainsString('.svg', $legacyPost->content);

        // 2. php artisan seo:audit exits 0, creates SeoAuditRun, never shadows unreserved single-segment shortlinks (/rates, /home)
        Seo404Log::create(['path' => '/rates', 'hits' => 4, 'is_resolved' => false]);
        Seo404Log::create(['path' => '/home', 'hits' => 3, 'is_resolved' => false]);
        Seo404Log::create(['path' => '/payout-rates.html', 'hits' => 2, 'is_resolved' => false]);
        $this->artisan('seo:audit')->assertExitCode(0);

        $auditRun = SeoAuditRun::latest('id')->first();
        $this->assertNotNull($auditRun);
        $this->assertGreaterThan(0, $auditRun->pages_scanned);
        $this->assertGreaterThanOrEqual(0, $auditRun->overall_score);
        $this->assertIsArray($auditRun->scores);

        $this->assertDatabaseMissing('seo_redirects', ['from_path' => '/rates']);
        $this->assertDatabaseMissing('seo_redirects', ['from_path' => '/home']);
        $this->assertFalse((bool) Seo404Log::where('path', '/rates')->value('is_resolved'));
        $this->assertFalse((bool) Seo404Log::where('path', '/home')->value('is_resolved'));
        $this->assertDatabaseHas('seo_redirects', [
            'from_path' => '/payout-rates.html',
            'to_url' => '/payout-rates',
            'status_code' => 301,
        ]);

        // 3. Turkish Filament UI pages render 200 for an admin user
        $admin = User::factory()->create([
            'is_admin' => true,
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/seo-autopilot')
            ->assertOk()
            ->assertSee('SEO &amp; Otonom Blog', false)
            ->assertSee('Teknik SEO Denetimi Başlat')
            ->assertSee('Konu Kümeleri')
            ->assertSee('Tam Otomatik Yayınlama');

        $this->actingAs($admin)
            ->get('/admin/blog-posts')
            ->assertOk()
            ->assertSee('Blog Yazıları');

        $this->actingAs($admin)
            ->get('/admin/blog-visual-assets')
            ->assertOk()
            ->assertSee('Blog Site Görselleri');

        $this->actingAs($admin)
            ->get('/admin/seo404-logs')
            ->assertOk()
            ->assertSee('404 Kayıtları');
    }

    public function test_stop_word_only_topic_dedup_and_protocol_relative_internal_link_guard(): void
    {
        $clusters = app(SeoTopicClusterService::class);
        $quality = app(SeoContentQualityService::class);

        // 1. Exact-duplicate topic/keyword composed entirely of stop words & <3-char words must still be detected
        $existing = [
            [
                'title' => 'How to Earn Money With Short Links 2026',
                'focus_keyword' => 'earn money short links',
            ],
        ];
        $this->assertTrue(
            $clusters->isNearDuplicateTopic(
                'How to Earn Money With Short Links 2026',
                'earn money short links',
                $existing
            ),
            'isNearDuplicateTopic() must detect exact-duplicate stop-word-only topics/keywords instead of returning false early'
        );

        // 2. Protocol-relative external links like //evil.com/payout-rates must NOT pass as valid internal routes
        $sanitized = $quality->sanitizeInternalLinks('<p>Visit <a href="//evil.com/payout-rates">Phish</a> and <a href="/payout-rates">Valid</a>.</p>');
        $this->assertStringNotContainsString('//evil.com/payout-rates', $sanitized['html']);
        $this->assertStringContainsString('href="/payout-rates"', $sanitized['html']);
    }

    public function test_scheduled_job_honors_autopilot_language_and_cluster_supporting_posts_preserve_hreflang(): void
    {
        $this->configureMockAi();
        SiteSetting::set('seo_autopilot_language', 'es', 'seo');

        $esA = implode(' ', array_map(fn ($i) => "Paso español {$i}: creadores digitales monetizan descargas educativas con métricas claras y pagos verificados.", range(1, 24)));
        $esB = implode(' ', array_map(fn ($i) => "Guía móvil {$i}: canales de Telegram optimizan clics válidos con enlaces limpios cada día.", range(1, 24)));
        $spanishHtml = '<div class="p-5 rounded-xl bg-white/5 border border-white/10 mb-6"><strong>Resumen:</strong> Monetiza enlaces en español.</div>'
            . '<h2>Cómo Funcionan las Tarifas CPM en América Latina y España</h2><p>' . $esA . '</p>'
            . '<h2>Optimización de Tráfico Móvil en Telegram y WhatsApp</h2><p>' . $esB . '</p>'
            . '<h2>Métodos de Retiro Rápido Sin Comisiones</h2><p>Consulta <a href="/payout-rates">tarifas CPM</a> y <a href="/cpm-calculator">calculadora</a>.</p>';

        $pilA = implode(' ', array_map(fn ($i) => "Pillar insight {$i}: North American advertisers bid aggressively across verified desktop and mobile browser traffic.", range(1, 24)));
        $pilB = implode(' ', array_map(fn ($i) => "Multiplier rule {$i}: monthly VIP milestones stack cleanly onto Telegram bonuses without payout delays.", range(1, 24)));
        $pillarHtml = '<div class="p-5 rounded-xl bg-white/5 border border-white/10 mb-6"><strong>Summary:</strong> Desktop and mobile payout mechanics.</div>'
            . '<h2>Understanding Global Country Tiers and Publisher Payouts</h2><p>' . $pilA . '</p>'
            . '<h2>How VIP Multipliers Stack With Telegram Traffic</h2><p>' . $pilB . '</p>'
            . '<h2>Measuring Real Earnings Per Thousand Clicks</h2><p>Explore <a href="/payout-rates">live rates</a> and <a href="/faq">FAQ answers</a>.</p>';

        $supA = implode(' ', array_map(fn ($i) => "Country benchmark {$i}: United States and United Kingdom SaaS buyers raise publisher eCPM returns reliably.", range(1, 24)));
        $supB = implode(' ', array_map(fn ($i) => "Channel mix {$i}: YouTube tutorials paired with Discord resource drops balance global audience reach.", range(1, 24)));
        $supportHtml = '<div class="p-5 rounded-xl bg-white/5 border border-white/10 mb-6"><strong>Takeaway:</strong> Compare top country CPM benchmarks.</div>'
            . '<h2>Why United States and United Kingdom Visitors Pay More</h2><p>' . $supA . '</p>'
            . '<h2>Balancing Emerging Volume With Tier-1 Conversion</h2><p>' . $supB . '</p>'
            . '<h2>Calculating Weekly Payout Targets</h2><p>Review <a href="/payment-proof">payment proof</a> or <a href="/register">create account</a>.</p>';

        Http::fake([
            'https://mock-llm.test/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'title' => 'Cómo Ganar Dinero con Enlaces Cortos en 2026',
                                'slug' => 'como-ganar-dinero-enlaces-cortos-2026',
                                'excerpt' => 'Guía práctica para monetizar enlaces en canales digitales con MRShort y retiros en USDT.',
                                'meta_description' => 'Aprende cómo monetizar enlaces cortos en 2026 con tasas CPM competitivas, bonos de Telegram y retiros rápidos.',
                                'keywords' => 'monetizar enlaces, cpm, mrshort',
                                'category' => 'Monetization Guides',
                                'content_html' => $spanishHtml,
                            ]),
                        ],
                    ]],
                ], 200)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'title' => 'How URL Shortener Payout Rates Work: Pillar Guide',
                                'slug' => 'how-url-shortener-payout-rates-pillar',
                                'excerpt' => 'Complete pillar guide to Desktop and Mobile CPM tiers on MRShort.',
                                'meta_description' => 'Learn how URL shortener payout rates work across Desktop and Mobile traffic with VIP and Telegram bonuses on MRShort in 2026.',
                                'keywords' => 'url shortener payout rates pillar',
                                'category' => 'CPM & Payouts',
                                'content_html' => $pillarHtml,
                            ]),
                        ],
                    ]],
                ], 200)
                ->push([
                    'choices' => [[
                        'message' => [
                            'content' => json_encode([
                                'title' => 'Highest Paying URL Shortener CPM Rates Breakdown',
                                'slug' => 'highest-paying-url-shortener-cpm-breakdown',
                                'excerpt' => 'Country-by-country CPM breakdown comparing Tier-1 and Tier-2 payouts.',
                                'meta_description' => 'Compare the highest paying URL shortener CPM rates by country with desktop and mobile parity and fast zero-fee payouts on MRShort.',
                                'keywords' => 'highest paying cpm breakdown',
                                'category' => 'CPM & Payouts',
                                'content_html' => $supportHtml,
                            ]),
                        ],
                    ]],
                ], 200),
            'https://api.indexnow.org/indexnow' => Http::response(['ok' => true], 200),
        ]);

        // Scheduled job with $locale = null must resolve seo_autopilot_language ('es')
        (new GenerateAutonomousBlogPostJob(null, null, true, null))->handle(app(SeoBlogAutopilotService::class));

        $esPost = BlogPost::where('slug', 'como-ganar-dinero-enlaces-cortos-2026')->first();
        $this->assertNotNull($esPost, (string) (\App\Models\SeoAutopilotLog::latest('id')->value('summary') ?? 'Spanish post was not created'));
        $this->assertSame('es', $esPost->locale);
        $this->assertTrue($esPost->is_published);

        // Now publish two English cluster posts (Pillar + Supporting) and confirm hreflang="en" & "x-default" on supporting post stay self-referencing
        $service = app(SeoBlogAutopilotService::class);

        // Publish Pillar ('how-payout-rates-work' in cpm-payout-optimization) then Supporting ('highest-paying-url-shortener-cpm-rates' in same cluster)
        $pillarLog = $service->runAutonomousPublish(null, null, true, 'en');
        $this->assertSame('OK', $pillarLog->status, $pillarLog->summary ?? '');

        $pillarPost = BlogPost::findOrFail($pillarLog->blog_post_id);
        $pillarPost->update(['cluster_key' => 'cpm-payout-optimization', 'is_pillar' => true]);

        $supportLog = $service->runAutonomousPublish(
            'Highest Paying URL Shortener CPM Rates Breakdown',
            'highest paying cpm breakdown',
            true,
            'en'
        );
        $this->assertSame('OK', $supportLog->status, $supportLog->summary ?? '');

        $supportPost = BlogPost::findOrFail($supportLog->blog_post_id);
        $this->assertSame('cpm-payout-optimization', $supportPost->cluster_key);
        $this->assertNull($supportPost->parent_post_id);
        $this->assertStringContainsString('/blog/' . $pillarPost->slug, $supportPost->content);

        $supportHtml = $this->get('/blog/' . $supportPost->slug)->assertOk()->getContent();
        $expectedSelf = route('blog.show', $supportPost->slug);
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="' . $expectedSelf . '"/>', $supportHtml);
        $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="' . $expectedSelf . '"/>', $supportHtml);
        $this->assertStringNotContainsString('hreflang="en" href="' . route('blog.show', $pillarPost->slug) . '"', $supportHtml);
    }
}
