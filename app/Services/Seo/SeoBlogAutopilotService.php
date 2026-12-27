<?php

namespace App\Services\Seo;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogVisualAsset;
use App\Models\CpmRate;
use App\Models\SeoAutopilotLog;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SeoBlogAutopilotService
{
    public function __construct(
        protected IndexNowService $indexNow,
        protected SeoContentQualityService $quality,
        protected SeoTopicClusterService $clusters
    ) {}

    /**
     * Curated 32+ high-intent topic blueprints tailored to MRShort's business model.
     * Prioritizes foundational ShrinkMe-style Pillar guides first, followed by
     * all 7 competitor migrations, all 7 creator monetization channels, API/tools, and safety guides.
     */
    public function topicPool(): array
    {
        $year = now()->year;

        return [
            // --- Foundational Pillar Guides (Prioritized First) ---
            [
                'topic_key' => 'how-to-earn-money-with-short-links',
                'topic' => "How to Earn Money with Short Links in {$year}: Complete Publisher Guide",
                'keyword' => 'how to earn money with short links',
                'cluster_key' => 'competitor-migrations',
                'is_pillar' => true,
                'category' => 'Monetization Guides',
                'visual_categories' => ['homepage', 'dashboard'],
                'recommended_visual_keys' => ['mrshort-homepage', 'mrshort-dashboard'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'how-payout-rates-work',
                'topic' => "How URL Shortener Payout Rates Work ({$year}): Tier-1 CPM, eCPM & Bonuses",
                'keyword' => 'how url shortener payout rates work',
                'cluster_key' => 'cpm-payout-optimization',
                'is_pillar' => true,
                'category' => 'CPM & Payouts',
                'visual_categories' => ['payouts', 'calculator'],
                'recommended_visual_keys' => ['mrshort-payout-rates', 'mrshort-cpm-calculator'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'ways-to-get-more-paid-views',
                'topic' => "12 Proven Ways to Get More Paid Views on Shortened Links in {$year}",
                'keyword' => 'ways to get more paid views on short links',
                'cluster_key' => 'telegram-monetization',
                'is_pillar' => true,
                'category' => 'Growth Strategies',
                'visual_categories' => ['dashboard', 'gamification'],
                'recommended_visual_keys' => ['mrshort-dashboard', 'mrshort-gamification'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'choosing-a-payout-method',
                'topic' => 'Choosing a Link Shortener Payout Method: Crypto USDT vs PayPal vs Bank & Papara',
                'keyword' => 'choosing a link shortener payout method',
                'cluster_key' => 'creator-platforms',
                'is_pillar' => true,
                'category' => 'CPM & Payouts',
                'visual_categories' => ['payouts', 'dashboard'],
                'recommended_visual_keys' => ['mrshort-payout-rates', 'mrshort-dashboard'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'wordpress-full-page-script-automation',
                'topic' => 'Publisher Automation Blueprint: Full Page Script, WordPress & REST API Setup',
                'keyword' => 'url shortener automation full page script api',
                'cluster_key' => 'publisher-automation-api',
                'is_pillar' => true,
                'category' => 'Publisher Tools',
                'visual_categories' => ['tools', 'dashboard'],
                'recommended_visual_keys' => ['mrshort-tools', 'mrshort-dashboard'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'valid-views-bot-traffic-safety',
                'topic' => 'Valid Views, Anti-Bot Filtering & Traffic Quality: Keeping Publisher Accounts Safe',
                'keyword' => 'link shortener valid views fraud score',
                'cluster_key' => 'traffic-safety-fraud',
                'is_pillar' => true,
                'category' => 'Publisher Tips',
                'visual_categories' => ['dashboard', 'homepage'],
                'recommended_visual_keys' => ['mrshort-dashboard', 'mrshort-homepage'],
                'force_visual' => true,
            ],

            // --- Telegram & Channel Monetization Supporting Guides ---
            [
                'topic_key' => 'monetize-telegram-channel-links',
                'topic' => "How to Monetize a Telegram Channel with Link Shorteners in {$year} (+10% Bonus)",
                'keyword' => 'monetize telegram channel links',
                'cluster_key' => 'telegram-monetization',
                'is_pillar' => false,
                'category' => 'Monetization Guides',
                'visual_categories' => ['gamification', 'dashboard'],
                'recommended_visual_keys' => ['mrshort-gamification', 'mrshort-dashboard'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'telegram-auto-shortener-bot-guide',
                'topic' => 'How to Connect a Telegram Auto-Shortener Bot Using the MRShort Quick API',
                'keyword' => 'telegram link shortener bot api',
                'cluster_key' => 'telegram-monetization',
                'is_pillar' => false,
                'category' => 'Publisher Tools',
                'visual_categories' => ['tools', 'gamification'],
                'recommended_visual_keys' => ['mrshort-tools', 'mrshort-gamification'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'telegram-channel-cpm-case-study',
                'topic' => 'Estimating Telegram Link Earnings: Desktop vs Mobile CPM & Bonus Stacking',
                'keyword' => 'telegram channel cpm earnings estimate',
                'cluster_key' => 'telegram-monetization',
                'is_pillar' => false,
                'category' => 'CPM & Payouts',
                'visual_categories' => ['calculator', 'payouts'],
                'recommended_visual_keys' => ['mrshort-cpm-calculator', 'mrshort-payout-rates'],
                'force_visual' => true,
            ],

            // --- CPM & Payout Optimization Supporting Guides ---
            [
                'topic_key' => 'highest-paying-url-shortener-cpm-rates',
                'topic' => "Highest Paying URL Shortener CPM Rates by Country ({$year} Breakdown)",
                'keyword' => 'highest paying url shortener cpm rates',
                'cluster_key' => 'cpm-payout-optimization',
                'is_pillar' => false,
                'category' => 'CPM & Payouts',
                'visual_categories' => ['payouts', 'calculator'],
                'recommended_visual_keys' => ['mrshort-payout-rates', 'mrshort-cpm-calculator'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'double-effective-cpm-vip-streaks',
                'topic' => 'How to Stack +20% Monthly VIP Tiers, Daily Streaks & Spin Rewards for Higher eCPM',
                'keyword' => 'increase url shortener cpm earnings',
                'cluster_key' => 'cpm-payout-optimization',
                'is_pillar' => false,
                'category' => 'Growth Strategies',
                'visual_categories' => ['gamification', 'dashboard'],
                'recommended_visual_keys' => ['mrshort-gamification', 'mrshort-dashboard'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'tier-1-vs-tier-3-traffic-cpm',
                'topic' => 'Tier-1 vs Tier-3 Traffic: How to Optimize Your Links for Global Audiences',
                'keyword' => 'tier 1 traffic cpm link shortener',
                'cluster_key' => 'cpm-payout-optimization',
                'is_pillar' => false,
                'category' => 'CPM & Payouts',
                'visual_categories' => ['payouts', 'calculator'],
                'recommended_visual_keys' => ['mrshort-payout-rates', 'mrshort-cpm-calculator'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'how-to-verify-link-shortener-payment-proof',
                'topic' => 'How to Verify Link Shortener Payment Proof Before Switching Networks',
                'keyword' => 'verify link shortener payment proof',
                'cluster_key' => 'cpm-payout-optimization',
                'is_pillar' => false,
                'category' => 'CPM & Payouts',
                'visual_categories' => ['payouts', 'dashboard'],
                'recommended_visual_keys' => ['mrshort-payout-rates', 'mrshort-dashboard'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'lifetime-referral-income-stream',
                'topic' => 'Building a Lifetime Referral Income Stream with Per-Click Commission Tracking',
                'keyword' => 'url shortener referral program income',
                'cluster_key' => 'cpm-payout-optimization',
                'is_pillar' => false,
                'category' => 'Growth Strategies',
                'visual_categories' => ['dashboard', 'gamification'],
                'recommended_visual_keys' => ['mrshort-dashboard', 'mrshort-gamification'],
                'force_visual' => true,
            ],

            // --- Competitor Migration Supporting Guides (All 7 Competitors) ---
            [
                'topic_key' => 'best-ouo-io-alternatives',
                'topic' => "Best Ouo.io Alternatives in {$year} for Higher Tier-1 Payouts & Instant Withdrawals",
                'keyword' => 'best ouo.io alternatives',
                'cluster_key' => 'competitor-migrations',
                'is_pillar' => false,
                'category' => 'Comparisons',
                'visual_categories' => ['homepage', 'payouts'],
                'recommended_visual_keys' => ['mrshort-homepage', 'mrshort-payout-rates'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'shrinkme-io-vs-mrshort',
                'topic' => "ShrinkMe.io vs MRShort ({$year}): Real CPM, Tools & Visitor Experience Compared",
                'keyword' => 'shrinkme alternative higher cpm',
                'cluster_key' => 'competitor-migrations',
                'is_pillar' => false,
                'category' => 'Comparisons',
                'visual_categories' => ['homepage', 'dashboard'],
                'recommended_visual_keys' => ['mrshort-homepage', 'mrshort-dashboard'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'exe-io-vs-mrshort-comparison',
                'topic' => "Exe.io Alternatives in {$year}: Comparing Counting Accuracy, Crypto Payouts & Bonuses",
                'keyword' => 'exe.io alternative comparison',
                'cluster_key' => 'competitor-migrations',
                'is_pillar' => false,
                'category' => 'Comparisons',
                'visual_categories' => ['payouts', 'dashboard'],
                'recommended_visual_keys' => ['mrshort-payout-rates', 'mrshort-dashboard'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'cuty-io-vs-mrshort-comparison',
                'topic' => "Cuty.io vs MRShort ({$year}): Mobile CPM, Referral Auditing & Telegram Bonuses",
                'keyword' => 'cuty.io alternative url shortener',
                'cluster_key' => 'competitor-migrations',
                'is_pillar' => false,
                'category' => 'Comparisons',
                'visual_categories' => ['homepage', 'gamification'],
                'recommended_visual_keys' => ['mrshort-homepage', 'mrshort-gamification'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'shrinkearn-vs-mrshort-comparison',
                'topic' => "ShrinkEarn Alternative ({$year}): Lower Minimum Payout & Self-Serve Ad Transparency",
                'keyword' => 'shrinkearn alternative higher cpm',
                'cluster_key' => 'competitor-migrations',
                'is_pillar' => false,
                'category' => 'Comparisons',
                'visual_categories' => ['payouts', 'calculator'],
                'recommended_visual_keys' => ['mrshort-payout-rates', 'mrshort-cpm-calculator'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'linkvertise-alternative-no-installers',
                'topic' => "Best Linkvertise Alternative in {$year} Without Invasive Installer Prompts",
                'keyword' => 'linkvertise alternative no installer',
                'cluster_key' => 'competitor-migrations',
                'is_pillar' => false,
                'category' => 'Comparisons',
                'visual_categories' => ['homepage', 'payouts'],
                'recommended_visual_keys' => ['mrshort-homepage', 'mrshort-payout-rates'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'adfly-migration-guide',
                'topic' => "Migrating Legacy Adf.ly Links to MRShort in 5 Minutes Using Full Page Script",
                'keyword' => 'adf.ly replacement migration guide',
                'cluster_key' => 'competitor-migrations',
                'is_pillar' => false,
                'category' => 'Comparisons',
                'visual_categories' => ['tools', 'homepage'],
                'recommended_visual_keys' => ['mrshort-tools', 'mrshort-homepage'],
                'force_visual' => true,
            ],

            // --- Creator Platform Supporting Guides ---
            [
                'topic_key' => 'youtube-description-link-monetization',
                'topic' => 'How to Earn Passive Income from YouTube Description Links Without AdSense',
                'keyword' => 'youtube description link monetization',
                'cluster_key' => 'creator-platforms',
                'is_pillar' => false,
                'category' => 'Monetization Guides',
                'visual_categories' => ['tools', 'dashboard'],
                'recommended_visual_keys' => ['mrshort-tools', 'mrshort-dashboard'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'monetize-discord-server-downloads',
                'topic' => 'Monetizing Discord Server Resource Channels & Mod Releases Cleanly',
                'keyword' => 'monetize discord server links',
                'cluster_key' => 'creator-platforms',
                'is_pillar' => false,
                'category' => 'Monetization Guides',
                'visual_categories' => ['dashboard', 'gamification'],
                'recommended_visual_keys' => ['mrshort-dashboard', 'mrshort-gamification'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'monetize-whatsapp-channels-short-links',
                'topic' => 'How to Monetize WhatsApp Channels & Broadcast Groups with Mobile-First Short Links',
                'keyword' => 'monetize whatsapp channel links',
                'cluster_key' => 'creator-platforms',
                'is_pillar' => false,
                'category' => 'Monetization Guides',
                'visual_categories' => ['homepage', 'calculator'],
                'recommended_visual_keys' => ['mrshort-homepage', 'mrshort-cpm-calculator'],
                'force_visual' => false,
            ],
            [
                'topic_key' => 'monetize-tiktok-bio-links',
                'topic' => 'Turning TikTok Viral Traffic & Bio Links into Recurring USD Revenue',
                'keyword' => 'monetize tiktok bio links',
                'cluster_key' => 'creator-platforms',
                'is_pillar' => false,
                'category' => 'Monetization Guides',
                'visual_categories' => ['dashboard', 'calculator'],
                'recommended_visual_keys' => ['mrshort-dashboard', 'mrshort-cpm-calculator'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'monetize-gaming-mod-file-sharing',
                'topic' => 'How Gaming, Preset & File-Sharing Creators Monetize Downloads Without Losing Trust',
                'keyword' => 'monetize gaming mod download links',
                'cluster_key' => 'creator-platforms',
                'is_pillar' => false,
                'category' => 'Monetization Guides',
                'visual_categories' => ['homepage', 'tools'],
                'recommended_visual_keys' => ['mrshort-homepage', 'mrshort-tools'],
                'force_visual' => true,
            ],

            // --- Publisher Automation & API Supporting Guides ---
            [
                'topic_key' => 'wordpress-link-monetization-seo-safe',
                'topic' => 'WordPress Outbound Link Monetization: Keeping Internal SEO 100% Untouched',
                'keyword' => 'wordpress link shortener monetization seo',
                'cluster_key' => 'publisher-automation-api',
                'is_pillar' => false,
                'category' => 'Publisher Tools',
                'visual_categories' => ['tools', 'homepage'],
                'recommended_visual_keys' => ['mrshort-tools', 'mrshort-homepage'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'dead-link-checker-shortener-revenue',
                'topic' => 'Dead Links Are Killing Your Shortener Revenue: Automated Scanning & Recovery',
                'keyword' => 'dead link checker for url shorteners',
                'cluster_key' => 'publisher-automation-api',
                'is_pillar' => false,
                'category' => 'Publisher Tools',
                'visual_categories' => ['tools', 'dashboard'],
                'recommended_visual_keys' => ['mrshort-tools', 'mrshort-dashboard'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'rest-api-bulk-shortening-pipelines',
                'topic' => 'Automating Bulk Link Creation via Sanctum REST API & Mass Shortener',
                'keyword' => 'url shortener rest api automation',
                'cluster_key' => 'publisher-automation-api',
                'is_pillar' => false,
                'category' => 'Publisher Tools',
                'visual_categories' => ['tools'],
                'recommended_visual_keys' => ['mrshort-tools'],
                'force_visual' => false,
            ],

            // --- Traffic Safety & Self-Serve Advertiser Supporting Guides ---
            [
                'topic_key' => 'self-serve-pop-under-advertising-guide',
                'topic' => 'Self-Serve Pop-Under & Interstitial Advertising: Geo-Targeting & Budget Control',
                'keyword' => 'self serve pop under advertising traffic',
                'cluster_key' => 'traffic-safety-fraud',
                'is_pillar' => false,
                'category' => 'Growth Strategies',
                'visual_categories' => ['payouts', 'homepage'],
                'recommended_visual_keys' => ['mrshort-payout-rates', 'mrshort-homepage'],
                'force_visual' => true,
            ],
            [
                'topic_key' => 'improving-visitor-completion-rates',
                'topic' => 'How Content-Aware Ad Themes Boost Shortlink Completion Rates on Mobile',
                'keyword' => 'improve short link completion rate',
                'cluster_key' => 'traffic-safety-fraud',
                'is_pillar' => false,
                'category' => 'Publisher Tips',
                'visual_categories' => ['dashboard', 'tools'],
                'recommended_visual_keys' => ['mrshort-dashboard', 'mrshort-tools'],
                'force_visual' => false,
            ],
            [
                'topic_key' => 'weekly-competitions-mystery-box-strategy',
                'topic' => 'Maximizing Weekly Publisher Competitions, Mystery Boxes & Battle Pass Rewards',
                'keyword' => 'url shortener gamification weekly rewards',
                'cluster_key' => 'cpm-payout-optimization',
                'is_pillar' => false,
                'category' => 'Growth Strategies',
                'visual_categories' => ['gamification', 'dashboard'],
                'recommended_visual_keys' => ['mrshort-gamification', 'mrshort-dashboard'],
                'force_visual' => true,
            ],
        ];
    }

    /**
     * Ensure default built-in site & dashboard PNG visual assets exist in DB
     * and upgrade legacy .svg asset paths to real .png screenshots idempotently.
     */
    public function ensureDefaultVisualAssets(): void
    {
        if (!Schema::hasTable('blog_visual_assets')) {
            return;
        }

        $defaults = [
            [
                'key' => 'mrshort-homepage',
                'title' => 'MRShort Homepage & Quick URL Shortener',
                'category' => 'homepage',
                'image_path' => '/images/blog-assets/mrshort-homepage.png',
                'alt_text' => 'MRShort homepage URL shortener interface showing high CPM rates and instant link shortening',
                'caption' => 'MRShort homepage: shorten any URL in seconds with Tier-1 CPM rates and instant payout options.',
                'tags' => ['homepage', 'shortener', 'overview', 'alternatives', 'comparison', 'link'],
            ],
            [
                'key' => 'mrshort-dashboard',
                'title' => 'MRShort Publisher Dashboard & Earnings Chart',
                'category' => 'dashboard',
                'image_path' => '/images/blog-assets/mrshort-dashboard.png',
                'alt_text' => 'MRShort user dashboard displaying real-time daily earnings, valid views, eCPM, and referral income chart',
                'caption' => 'Inside the MRShort Publisher Dashboard: track base earnings, VIP/Telegram bonuses, and per-click referral commissions in real time.',
                'tags' => ['dashboard', 'earnings', 'analytics', 'views', 'referral', 'chart', 'clicks'],
            ],
            [
                'key' => 'mrshort-payout-rates',
                'title' => 'MRShort Live Country CPM Payout Rates',
                'category' => 'payouts',
                'image_path' => '/images/blog-assets/mrshort-payout-rates.png',
                'alt_text' => 'MRShort country-by-country CPM payout table comparing desktop and mobile rates plus VIP and Telegram bonuses',
                'caption' => 'Live country CPM tiers on MRShort: combine desktop/mobile country payouts with VIP and +10% Telegram traffic multipliers.',
                'tags' => ['cpm', 'payouts', 'rates', 'countries', 'tier-1', 'crypto', 'paypal', 'withdrawal'],
            ],
            [
                'key' => 'mrshort-tools',
                'title' => 'MRShort Publisher Automation Tools Suite',
                'category' => 'tools',
                'image_path' => '/images/blog-assets/mrshort-tools.png',
                'alt_text' => 'MRShort publisher tools including Mass Shortener, Full Page Script, WordPress plugin, Dead Link Checker, and REST API',
                'caption' => 'MRShort Publisher Tools: scale faster with Mass Shortener, Full Page Script, WordPress integration, REST API, and Async Dead Link Checker.',
                'tags' => ['tools', 'wordpress', 'api', 'script', 'dead-link', 'youtube', 'mass', 'automation'],
            ],
            [
                'key' => 'mrshort-gamification',
                'title' => 'MRShort VIP Tiers, Telegram +10% Bonus & Gamification',
                'category' => 'gamification',
                'image_path' => '/images/blog-assets/mrshort-gamification.png',
                'alt_text' => 'MRShort VIP CPM boosts, verified +10% Telegram traffic bonus, daily spin, and streak rewards dashboard',
                'caption' => 'Stack extra revenue beyond base CPM using Monthly VIP Tiers, verified +10% Telegram traffic boosts, and daily streak rewards.',
                'tags' => ['telegram', 'vip', 'gamification', 'bonus', 'streak', 'spin', 'referral', 'discord'],
            ],
            [
                'key' => 'mrshort-cpm-calculator',
                'title' => 'MRShort Interactive CPM Earnings Calculator',
                'category' => 'calculator',
                'image_path' => '/images/blog-assets/mrshort-cpm-calculator.png',
                'alt_text' => 'MRShort interactive CPM calculator estimating daily, monthly, and yearly publisher earnings by country and VIP tier',
                'caption' => 'Estimate daily and monthly link monetization revenue across Tier-1 and global traffic with stacked VIP & Telegram multipliers.',
                'tags' => ['calculator', 'cpm', 'estimate', 'earnings', 'tiktok', 'whatsapp', 'payout'],
            ],
        ];

        foreach ($defaults as $item) {
            $asset = BlogVisualAsset::where('key', $item['key'])->first();
            if (!$asset) {
                BlogVisualAsset::create(array_merge($item, ['is_active' => true]));
            } elseif (str_ends_with(strtolower((string) $asset->image_path), '.svg') && file_exists(public_path(ltrim($item['image_path'], '/')))) {
                $asset->update(['image_path' => $item['image_path']]);
            }
        }
    }

    /**
     * Execute one full autonomous (FULL_AUTO) blog generation & publishing run.
     */
    public function runAutonomousPublish(?string $customTopic = null, ?string $customKeyword = null, ?bool $forceVisuals = null, ?string $locale = null): SeoAutopilotLog
    {
        $startedAt = microtime(true);
        $this->ensureDefaultVisualAssets();

        $siteName = $this->resolveSetting('site_name', 'MRShort');
        $baseUrl = rtrim((string) config('app.url', url('/')), '/');
        $language = ($locale !== null && trim($locale) !== '')
            ? trim($locale)
            : $this->resolveSetting('seo_autopilot_language', config('seo.autopilot.language', 'en'));
        if ($language === '') {
            $language = 'en';
        }

        // 1. Pick non-duplicate topic (pool + multi-layer dedup + 3-attempt AI ideation fallback)
        $plan = $this->selectNextTopic($customTopic, $customKeyword, $language);

        if ($plan === null) {
            return $this->recordLog([
                'task' => 'autonomous_blog',
                'status' => 'WARN',
                'title' => $customTopic ?: 'Otomatik Konu Seçimi',
                'model_used' => 'dedup-guard',
                'summary' => 'Tüm havuz konuları tüketildi ve AI konu üretimi 3 denemede de mevcut yazılarla çakıştı. Mükerrer yayın önlendi.',
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
        }

        // 2. Gather live platform data for factual grounding
        $liveContext = $this->buildLivePlatformContext($siteName, $baseUrl, $language);

        // 3. Choose whether to embed real .png site/dashboard visuals
        $visualRatio = (int) $this->resolveSetting('seo_autopilot_visual_ratio', config('seo.autopilot.visual_ratio', 75));
        $shouldEmbedVisuals = $forceVisuals ?? (($plan['force_visual'] ?? false) || random_int(1, 100) <= max(0, min(100, $visualRatio)));
        $selectedVisuals = $shouldEmbedVisuals
            ? $this->pickVisualAssets(
                $plan['visual_categories'] ?? ['dashboard', 'homepage'],
                $plan['topic'],
                2,
                $plan['recommended_visual_keys'] ?? []
            )
            : collect();

        // 4. Generate article via configured AI provider (with fallback model chain)
        $prompt = $this->buildArticlePrompt($plan, $liveContext, $language, $siteName, $baseUrl);
        $aiResult = $this->callAiWithFallback($prompt);

        if (!$aiResult['ok']) {
            return $this->recordLog([
                'task' => 'autonomous_blog',
                'status' => 'FAILED',
                'title' => $plan['topic'],
                'model_used' => $aiResult['model'] ?? 'none',
                'summary' => 'AI içerik üretimi başarısız: ' . ($aiResult['error'] ?? 'Bilinmeyen hata'),
                'details' => $aiResult,
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
        }

        // 5. Parse structured JSON response
        $parsed = $this->extractJson($aiResult['text']);
        if (!$parsed || empty($parsed['title']) || empty($parsed['content_html'])) {
            return $this->recordLog([
                'task' => 'autonomous_blog',
                'status' => 'FAILED',
                'title' => $plan['topic'],
                'model_used' => $aiResult['model'],
                'summary' => 'AI yanıtı geçerli JSON makale formatında çözülemedi (fail-closed).',
                'details' => ['raw_preview' => Str::limit($aiResult['text'], 600)],
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
        }

        // 6. Meta validation & HTML sanitization + internal link sanitization
        $candidateTitle = $this->quality->stripBrandSuffix(trim((string) $parsed['title']), $siteName);
        if (mb_strlen($candidateTitle, 'UTF-8') > 68) {
            $candidateTitle = $this->trimToSeoBoundary($candidateTitle, 65);
        }
        $candidateMetaDesc = trim((string) ($parsed['meta_description'] ?? $parsed['excerpt'] ?? ''));
        if (mb_strlen($candidateMetaDesc, 'UTF-8') > 165) {
            $candidateMetaDesc = $this->trimToSeoBoundary($candidateMetaDesc, 160);
        }
        $metaCheck = $this->quality->validateMeta($candidateTitle, $candidateMetaDesc);

        if (!$metaCheck['ok']) {
            return $this->recordLog([
                'task' => 'autonomous_blog',
                'status' => 'WARN',
                'title' => $candidateTitle,
                'model_used' => $aiResult['model'],
                'summary' => 'Meta kalite kapısı reddetti: ' . implode(' ', $metaCheck['reasons']),
                'details' => ['meta_reasons' => $metaCheck['reasons']],
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
        }

        $html = $this->sanitizeArticleHtml((string) $parsed['content_html']);
        $linkSanitized = $this->quality->sanitizeInternalLinks($html);
        $html = $linkSanitized['html'];

        // 7. Embed real .png screenshots before final quality gate
        $embeddedCount = 0;
        if ($selectedVisuals->isNotEmpty()) {
            [$html, $embeddedCount] = $this->injectVisualFigures($html, $selectedVisuals);
        }

        // 8. Long-form content quality gate (missing <table> is ONLY soft deduction, never hard reject)
        $contentGate = $this->quality->gateLongContent($html, ['min_words' => 450, 'min_h2' => 3]);
        $wordCount = $contentGate['word_count'];

        if (!$contentGate['ok']) {
            return $this->recordLog([
                'task' => 'autonomous_blog',
                'status' => 'WARN',
                'title' => $metaCheck['title'],
                'model_used' => $aiResult['model'],
                'word_count' => $wordCount,
                'summary' => 'İçerik kalite kapısı reddetti: ' . implode(' ', $contentGate['reasons']),
                'details' => [
                    'reasons' => $contentGate['reasons'],
                    'warnings' => $contentGate['warnings'],
                    'score' => $contentGate['score'],
                ],
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
        }

        // 9. Similarity guard against recent posts in the same locale (bigram Jaccard >= 0.38)
        $recentContents = Schema::hasTable('blog_posts')
            ? BlogPost::published()
                ->when(Schema::hasColumn('blog_posts', 'locale'), function ($q) use ($language) {
                    if ($language === 'en') {
                        $q->where(fn ($sub) => $sub->where('locale', 'en')->orWhereNull('locale')->orWhere('locale', ''));
                    } else {
                        $q->where('locale', $language);
                    }
                })
                ->orderByDesc('published_at')
                ->limit(12)
                ->pluck('content')
                ->all()
            : [];

        if (!empty($recentContents) && $this->quality->tooSimilarToRecent($html, $recentContents, 0.38)) {
            return $this->recordLog([
                'task' => 'autonomous_blog',
                'status' => 'WARN',
                'title' => $metaCheck['title'],
                'model_used' => $aiResult['model'],
                'word_count' => $wordCount,
                'summary' => 'Kalite kapısı reddetti: içerik son yayınlanan yazılarla aşırı benzer (>= 0.38 bigram benzerliği).',
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
        }

        // 10. Resolve category, author, cluster parent, FAQs & PNG featured image
        $categoryName = $plan['category'] ?? ($parsed['category'] ?? 'Monetization Guides');
        $category = BlogCategory::firstOrCreate(
            ['slug' => Str::slug($categoryName)],
            [
                'name' => $categoryName,
                'description' => "Guides and insights about {$categoryName} on {$siteName}.",
                'is_active' => true,
            ]
        );

        $authorId = User::where('is_admin', true)->value('id') ?? User::query()->value('id');
        $slug = $this->uniqueSlug(
            (string) ($parsed['slug'] ?? $metaCheck['title']),
            $language,
            (string) ($plan['topic_key'] ?? '')
        );
        $featuredImage = $selectedVisuals->first()?->resolved_path ?? '/images/blog-assets/mrshort-dashboard.png';
        if (str_ends_with(strtolower($featuredImage), '.svg')) {
            $featuredImage = '/images/blog-assets/mrshort-dashboard.png';
        }

        $clusterKey = (string) ($plan['cluster_key'] ?? $this->clusters->classifyCluster(($plan['keyword'] ?? '') . ' ' . $metaCheck['title']));
        $isPillar = (bool) ($plan['is_pillar'] ?? false);
        // parent_post_id is strictly reserved for cross-locale translations, not same-locale cluster linking
        $parentPostId = null;

        $faqJson = $this->normalizeFaqJson($parsed['faqs'] ?? null);
        if (empty($faqJson)) {
            $faqJson = $this->quality->extractFaqsFromHtml($html);
        }
        $plainText = $this->quality->plainText($html);

        $payload = [
            'category_id' => $category->id,
            'author_id' => $authorId,
            'title' => Str::limit($metaCheck['title'], 250, ''),
            'slug' => $slug,
            'excerpt' => Str::limit(trim((string) ($parsed['excerpt'] ?? $metaCheck['description'] ?: Str::limit($plainText, 160))), 480, ''),
            'content' => $html,
            'featured_image' => $featuredImage,
            'meta_tags' => [
                'description' => Str::limit($metaCheck['description'], 165, ''),
                'keywords' => trim((string) ($parsed['keywords'] ?? $plan['keyword'] ?? '')),
            ],
            'is_published' => true,
            'is_featured' => $isPillar,
            'published_at' => now(),
        ];

        if (Schema::hasColumn('blog_posts', 'locale')) {
            $payload['locale'] = $language;
        }
        if (Schema::hasColumn('blog_posts', 'focus_keyword')) {
            $payload['focus_keyword'] = Str::limit((string) ($plan['keyword'] ?? ''), 180, '');
        }
        if (Schema::hasColumn('blog_posts', 'topic_key')) {
            $payload['topic_key'] = Str::limit((string) ($plan['topic_key'] ?? Str::slug($plan['topic'])), 180, '');
        }
        if (Schema::hasColumn('blog_posts', 'cluster_key')) {
            $payload['cluster_key'] = Str::limit($clusterKey, 80, '');
        }
        if (Schema::hasColumn('blog_posts', 'is_pillar')) {
            $payload['is_pillar'] = $isPillar;
        }
        if (Schema::hasColumn('blog_posts', 'parent_post_id')) {
            $payload['parent_post_id'] = $parentPostId;
        }
        if ($customTopic === null && !empty($plan['topic_key']) && Schema::hasColumn('blog_posts', 'translation_group_id')) {
            $payload['translation_group_id'] = Str::limit((string) $plan['topic_key'], 100, '');
        }
        if (Schema::hasColumn('blog_posts', 'faq_json') && !empty($faqJson)) {
            $payload['faq_json'] = $faqJson;
        }

        // 11. Publish immediately (FULL_AUTO) & weave bidirectional cluster links
        $post = BlogPost::create($payload);
        $this->clusters->weaveClusterInternalLinks($post);
        $post->refresh();

        foreach ($selectedVisuals->take($embeddedCount ?: 1) as $asset) {
            $asset->increment('usage_count');
        }

        // 12. Non-blocking internal post-publish verification (no loopback Http::get)
        $verify = $this->verifyPublishedInternally($post);

        // 13. Bust modular sitemap/llms caches & ping IndexNow
        SeoSitemapService::forgetCaches();

        $postPath = ($language !== 'en' ? "/{$language}" : '') . "/blog/{$post->slug}";
        $blogIndexPath = ($language !== 'en' ? "/{$language}" : '') . '/blog';
        $postUrl = "{$baseUrl}{$postPath}";
        $indexNowRes = $this->indexNow->submit([$postUrl, "{$baseUrl}{$blogIndexPath}"]);

        return $this->recordLog([
            'task' => 'autonomous_blog',
            'status' => 'OK',
            'title' => $post->title,
            'slug' => $post->slug,
            'blog_post_id' => $post->id,
            'model_used' => $aiResult['model'],
            'word_count' => $wordCount,
            'visuals_embedded' => $embeddedCount,
            'indexnow_sent' => (bool) ($indexNowRes['ok'] ?? false),
            'summary' => "Tam otomatik yayınlandı ({$wordCount} kelime, {$embeddedCount} PNG görsel, kalite skoru: {$contentGate['score']}/100).",
            'details' => [
                'url' => $postUrl,
                'locale' => $language,
                'topic_key' => $plan['topic_key'] ?? null,
                'keyword' => $plan['keyword'] ?? null,
                'cluster_key' => $clusterKey,
                'is_pillar' => $isPillar,
                'quality_score' => $contentGate['score'],
                'quality_warnings' => $contentGate['warnings'],
                'removed_links' => $linkSanitized['removed'],
                'rewritten_links' => $linkSanitized['rewritten'],
                'internal_verify' => $verify,
                'indexnow' => $indexNowRes,
                'visuals' => $selectedVisuals->pluck('key')->toArray(),
            ],
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ]);
    }

    /**
     * Multi-layer topic selection & deduplication with 3-attempt dynamic AI ideation fallback.
     */
    protected function selectNextTopic(?string $customTopic, ?string $customKeyword, string $language = 'en'): ?array
    {
        if ($customTopic !== null && trim($customTopic) !== '') {
            $cleanTopic = trim($customTopic);
            $cleanKeyword = trim($customKeyword ?: $cleanTopic);

            return [
                'topic_key' => Str::slug($cleanKeyword ?: $cleanTopic) ?: ('topic-' . substr(md5($cleanKeyword ?: $cleanTopic), 0, 10)),
                'topic' => $cleanTopic,
                'keyword' => $cleanKeyword,
                'cluster_key' => $this->clusters->classifyCluster($cleanTopic . ' ' . $cleanKeyword),
                'is_pillar' => false,
                'category' => 'Monetization Guides',
                'visual_categories' => ['dashboard', 'homepage', 'tools'],
                'recommended_visual_keys' => ['mrshort-dashboard', 'mrshort-homepage'],
                'force_visual' => true,
            ];
        }

        $existingPosts = [];
        $existingTopicKeys = [];
        $existingKeywords = [];
        $existingSlugs = [];

        $normLang = strtolower(trim($language ?: 'en'));

        if (Schema::hasTable('blog_posts')) {
            $cols = ['title', 'slug'];
            if (Schema::hasColumn('blog_posts', 'topic_key')) {
                $cols[] = 'topic_key';
            }
            if (Schema::hasColumn('blog_posts', 'focus_keyword')) {
                $cols[] = 'focus_keyword';
            }

            $query = BlogPost::query();
            if (Schema::hasColumn('blog_posts', 'locale')) {
                if ($normLang === 'en') {
                    $query->where(fn ($q) => $q->where('locale', 'en')->orWhereNull('locale')->orWhere('locale', ''));
                } else {
                    $query->where('locale', $normLang);
                }
            }

            $rows = $query->get($cols);
            foreach ($rows as $row) {
                $existingSlugs[] = strtolower((string) $row->slug);
                if (!empty($row->topic_key)) {
                    $existingTopicKeys[] = strtolower((string) $row->topic_key);
                }
                if (!empty($row->focus_keyword)) {
                    $existingKeywords[] = strtolower(trim((string) $row->focus_keyword));
                }
                $existingPosts[] = [
                    'title' => (string) $row->title,
                    'focus_keyword' => (string) ($row->focus_keyword ?? ''),
                ];
            }
        }

        if (Schema::hasTable('seo_autopilot_logs')) {
            $recentLogs = SeoAutopilotLog::where('task', 'autonomous_blog')
                ->whereIn('status', ['OK'])
                ->latest('created_at')
                ->limit(80)
                ->get(['title', 'slug', 'details']);

            foreach ($recentLogs as $log) {
                $logLocale = strtolower(trim((string) (data_get($log->details, 'locale') ?: 'en')));
                if ($logLocale !== $normLang) {
                    continue;
                }
                if (!empty($log->title)) {
                    $existingPosts[] = [
                        'title' => (string) $log->title,
                        'focus_keyword' => (string) data_get($log->details, 'keyword', ''),
                    ];
                }
                $logTopicKey = strtolower((string) data_get($log->details, 'topic_key', ''));
                if ($logTopicKey !== '') {
                    $existingTopicKeys[] = $logTopicKey;
                }
            }
        }

        $existingTopicKeys = array_flip(array_unique($existingTopicKeys));
        $existingKeywords = array_flip(array_unique($existingKeywords));

        foreach ($this->topicPool() as $item) {
            $topicKey = strtolower((string) ($item['topic_key'] ?? Str::slug($item['topic'])));
            $kwLower = strtolower(trim((string) $item['keyword']));
            $candidateSlug = Str::slug($item['topic']);
            $keywordSlug = Str::slug($item['keyword']);

            if (isset($existingTopicKeys[$topicKey]) || isset($existingKeywords[$kwLower])) {
                continue;
            }

            $slugCollision = false;
            foreach ($existingSlugs as $es) {
                if ($es === $candidateSlug || $es === $topicKey || ($keywordSlug !== '' && str_contains($es, $keywordSlug))) {
                    $slugCollision = true;
                    break;
                }
            }
            if ($slugCollision) {
                continue;
            }

            if ($this->clusters->isNearDuplicateTopic($item['topic'], $item['keyword'], $existingPosts)) {
                continue;
            }

            return $item;
        }

        // Pool exhausted -> dynamic AI topic ideation with up to 3 deduplicated attempts
        return $this->ideateFreshTopicWithAi($existingPosts, $language);
    }

    /**
     * Ask AI for a brand-new, non-overlapping MRShort topic when the curated pool is exhausted.
     *
     * @param  array<int, array{title: string, focus_keyword: string}>  $existingRecords
     */
    protected function ideateFreshTopicWithAi(array $existingRecords, string $language = 'en'): ?array
    {
        $recentSummary = collect($existingRecords)
            ->take(25)
            ->map(fn (array $r) => '- ' . $r['title'] . ($r['focus_keyword'] ? " [{$r['focus_keyword']}]" : ''))
            ->implode("\n");

        $clusterKeys = implode(', ', array_keys($this->clusters->clusters()));
        $langMeta = $this->resolveLanguageMeta($language);
        $langNote = $langMeta['label'];

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $prompt = <<<PROMPT
You are the editorial strategist for MRShort (https://mrshort.io), a high-CPM URL shortener, link monetization, and self-serve pop-under ad network.
All curated blueprint topics are already published. Propose 1 completely fresh, non-overlapping {$langNote} SEO blog topic (attempt #{$attempt}).

Already Published Topics (MUST NOT overlap in intent or angle):
{$recentSummary}

Allowed cluster_key values: {$clusterKeys}

Return ONLY strict JSON (no markdown fences):
{
  "topic": "Specific actionable article title (45-68 chars)",
  "keyword": "distinct long-tail focus keyword",
  "cluster_key": "one of the allowed cluster_key values",
  "category": "Monetization Guides|CPM & Payouts|Publisher Tools|Growth Strategies|Comparisons|Publisher Tips"
}
PROMPT;

            $aiRes = $this->callAiWithFallback($prompt, 500);
            if (!$aiRes['ok']) {
                continue;
            }

            $parsed = $this->extractJson($aiRes['text']);
            if (!$parsed || empty($parsed['topic']) || empty($parsed['keyword'])) {
                continue;
            }

            $topic = trim((string) $parsed['topic']);
            $keyword = trim((string) $parsed['keyword']);
            $clusterKey = (string) ($parsed['cluster_key'] ?? '');
            if (!array_key_exists($clusterKey, $this->clusters->clusters())) {
                $clusterKey = $this->clusters->classifyCluster($topic . ' ' . $keyword);
            }

            if ($this->clusters->isNearDuplicateTopic($topic, $keyword, $existingRecords)) {
                continue;
            }

            return [
                'topic_key' => Str::slug($keyword ?: $topic) ?: ('topic-' . substr(md5($keyword ?: $topic), 0, 10)),
                'topic' => $topic,
                'keyword' => $keyword,
                'cluster_key' => $clusterKey,
                'is_pillar' => false,
                'category' => trim((string) ($parsed['category'] ?? 'Growth Strategies')),
                'visual_categories' => ['dashboard', 'payouts'],
                'recommended_visual_keys' => ['mrshort-dashboard', 'mrshort-payout-rates'],
                'force_visual' => true,
            ];
        }

        return null;
    }

    protected function buildLivePlatformContext(string $siteName, string $baseUrl, string $language = 'en'): string
    {
        $minWithdraw = $this->resolveSetting('min_withdrawal_amount', '5.00');
        $refRate = $this->resolveSetting('referral_commission_rate', '15');
        $normLang = strtolower(trim($language ?: 'en'));
        $lp = ($normLang !== '' && $normLang !== 'en') ? "/{$normLang}" : '';

        $topRates = [];
        if (Schema::hasTable('cpm_rates') && Schema::hasTable('countries')) {
            $topRates = CpmRate::query()
                ->join('countries', 'cpm_rates.country_id', '=', 'countries.id')
                ->where('cpm_rates.publisher_rate', '>', 0)
                ->orderByDesc('cpm_rates.publisher_rate')
                ->limit(6)
                ->get(['countries.name', 'countries.iso_code', 'cpm_rates.publisher_rate'])
                ->map(fn ($r) => "{$r->name} ({$r->iso_code}): \$" . number_format((float) $r->publisher_rate, 2) . '/1k')
                ->toArray();
        }

        $ratesLine = !empty($topRates) ? implode(', ', $topRates) : 'US: $8.50/1k, UK: $7.20/1k, DE: $6.20/1k';

        return <<<TXT
Platform Name: {$siteName}
Base URL: {$baseUrl}
Minimum Payout: \${$minWithdraw} USD (PayPal, Crypto USDT/Cryptomus, Bank Transfer, Papara; 0% fee)
Referral Commission: {$refRate}% lifetime (tracked per-click in referral ledger)
Live Top Country CPM Rates: {$ratesLine}
Key Features: Monthly VIP CPM Boosts (up to +20%), Verified +10% Telegram Traffic Bonus, Daily Spin, Mystery Boxes, Streaks, Weekly Competitions, Mass Shortener, Full Page Script, WordPress Plugin, Async Dead Link Checker, Sanctum REST API.
Allowed Internal Links (use ONLY these real relative URLs):
- {$lp}/payout-rates (Live Desktop & Mobile Country CPM Rates)
- {$lp}/cpm-calculator (Interactive CPM Earnings Calculator)
- {$lp}/payment-proof (Verified Payment Proof & Payout Methods)
- {$lp}/faq (Publisher & Advertiser FAQ)
- {$lp}/advertising-rates (Self-Serve Pop-Under Advertising Rates)
- {$lp}/api-documentation (REST API & Quick-Link Docs)
- {$lp}/alternatives (Compare MRShort vs Competitors)
- {$lp}/alternatives/ouo-io (MRShort vs Ouo.io)
- {$lp}/alternatives/shrinkme-io (MRShort vs ShrinkMe.io)
- {$lp}/alternatives/exe-io (MRShort vs Exe.io)
- {$lp}/alternatives/cuty-io (MRShort vs Cuty.io)
- {$lp}/alternatives/shrinkearn (MRShort vs ShrinkEarn)
- {$lp}/alternatives/linkvertise (MRShort vs Linkvertise)
- {$lp}/alternatives/adf-ly (MRShort vs Adf.ly)
- {$lp}/monetize/telegram (Monetize Telegram Channels)
- {$lp}/monetize/youtube (Monetize YouTube Links)
- {$lp}/monetize/wordpress (WordPress Link Monetization)
- {$lp}/monetize/discord (Monetize Discord Communities)
- {$lp}/monetize/whatsapp (Monetize WhatsApp Channels)
- {$lp}/monetize/tiktok (Monetize TikTok Bio Links)
- {$lp}/monetize/file-sharing (Monetize File Sharing Downloads)
- /register (Free Publisher Sign-Up)
TXT;
    }

    protected function buildArticlePrompt(array $plan, string $liveContext, string $language, string $siteName, string $baseUrl): string
    {
        $langMeta = $this->resolveLanguageMeta($language);
        $langInstruction = $langMeta['instruction'];

        return <<<PROMPT
You are a senior SaaS & Creator Economy SEO editor writing for {$siteName} ({$baseUrl}).
{$langInstruction}

Target Topic: {$plan['topic']}
Primary Keyword: {$plan['keyword']}

Verified Platform Facts (use ONLY these real numbers — never invent fake statistics or certifications):
{$liveContext}

Requirements:
1. Length: 950–1,400 words of genuinely helpful, actionable content (2026 Helpful Content & GEO compliant).
2. Structure:
   - Start with a concise TL;DR / Key Takeaways callout box (<div class="p-5 rounded-xl bg-white/5 border border-white/10 mb-6">...</div>).
   - Use 4 to 6 well-structured <h2> sections (never include <h1> in content_html; the template renders H1).
   - Include at least one clean HTML comparison or strategy <table> and actionable bullet lists (<ul><li>).
   - Naturally weave 2–4 internal links strictly from the Allowed Internal Links list above (<a href="/cpm-calculator">...</a>). Never invent URLs.
   - End with a short FAQ section (3 real publisher questions) and a subtle CTA linking to /register.
3. Tone & Formatting:
   - Pure HTML only (no Markdown syntax like ## or ** or ```).
   - Title must be 40-65 characters; meta_description must be 120-160 characters.
   - Direct, practical, zero fluff, zero robotic clichés ("In today's digital landscape", "delve into", "unlock the power of").

Return ONLY a valid JSON object (no markdown fences) with this exact schema:
{
  "title": "SEO title (40-65 chars, natural & compelling)",
  "slug": "ascii-latin-kebab-case-slug",
  "excerpt": "Compelling 130-155 char summary",
  "meta_description": "CTR-optimized meta description (120-160 chars)",
  "keywords": "comma, separated, 5, relevant, keywords",
  "category": "{$plan['category']}",
  "faqs": [
    {"question": "Short realistic question 1?", "answer": "Concise accurate answer 1."},
    {"question": "Short realistic question 2?", "answer": "Concise accurate answer 2."},
    {"question": "Short realistic question 3?", "answer": "Concise accurate answer 3."}
  ],
  "content_html": "<div class=\"...\">...</div><h2>...</h2>..."
}
PROMPT;
    }

    protected function callAiWithFallback(string $prompt, int $maxTokens = 3800): array
    {
        $provider = $this->resolveSetting('seo_ai_provider', config('seo.ai.provider', 'litellm_openai'));

        if ($provider === 'gemini') {
            return $this->callGemini($prompt, $maxTokens);
        }

        $baseUrl = rtrim($this->resolveSetting('seo_ai_base_url', config('seo.ai.base_url', 'https://api.openai.com/v1')), '/');
        $apiKey = $this->resolveSetting('seo_ai_api_key', config('seo.ai.api_key', ''));
        $modelsRaw = $this->resolveSetting('seo_ai_models', config('seo.ai.models', 'claude-sonnet-5,document-generator,gemini-3.5-flash-lite,groq-qwen3.8-27b'));
        $models = array_values(array_filter(array_map('trim', explode(',', $modelsRaw))));

        if ($apiKey === '') {
            return ['ok' => false, 'error' => 'AI API anahtarı ayarlanmamış (SEO & Otonom Blog ayarlarından ekleyin).'];
        }

        $lastError = 'No models configured';

        foreach ($models as $model) {
            try {
                $response = Http::withToken($apiKey)
                    ->timeout(90)
                    ->post("{$baseUrl}/chat/completions", [
                        'model' => $model,
                        'temperature' => 0.55,
                        'max_tokens' => $maxTokens,
                        'messages' => [
                            ['role' => 'system', 'content' => 'You return ONLY strict valid JSON without markdown fences.'],
                            ['role' => 'user', 'content' => $prompt],
                        ],
                    ]);

                if ($response->successful()) {
                    $text = (string) data_get($response->json(), 'choices.0.message.content', '');
                    if (trim($text) !== '') {
                        return ['ok' => true, 'text' => $text, 'model' => $model];
                    }
                }

                $lastError = "Model {$model} HTTP {$response->status()}: " . Str::limit($response->body(), 180);
            } catch (\Throwable $e) {
                $lastError = "Model {$model} exception: " . $e->getMessage();
            }
        }

        return ['ok' => false, 'error' => $lastError, 'model' => $models[0] ?? 'unknown'];
    }

    protected function callGemini(string $prompt, int $maxTokens = 4096): array
    {
        $apiKey = $this->resolveSetting('seo_ai_api_key', config('seo.ai.api_key', ''));
        $modelsRaw = $this->resolveSetting('seo_ai_models', config('seo.ai.models', 'gemini-2.5-flash'));
        $models = array_values(array_filter(array_map('trim', explode(',', $modelsRaw))));

        if ($apiKey === '') {
            return ['ok' => false, 'error' => 'Gemini API anahtarı ayarlanmamış.'];
        }

        $lastError = 'No Gemini models configured';
        foreach ($models as $model) {
            try {
                $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
                $response = Http::timeout(90)->post($url, [
                    'contents' => [
                        ['parts' => [['text' => $prompt]]],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.55,
                        'maxOutputTokens' => $maxTokens,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

                if ($response->successful()) {
                    $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
                    if (trim($text) !== '') {
                        return ['ok' => true, 'text' => $text, 'model' => $model];
                    }
                }

                $lastError = "Gemini {$model} HTTP {$response->status()}: " . Str::limit($response->body(), 180);
            } catch (\Throwable $e) {
                $lastError = "Gemini {$model} exception: " . $e->getMessage();
            }
        }

        return ['ok' => false, 'error' => $lastError, 'model' => $models[0] ?? 'gemini'];
    }

    protected function pickVisualAssets(array $preferredCategories, string $topic, int $limit = 2, array $recommendedKeys = [])
    {
        if (!Schema::hasTable('blog_visual_assets')) {
            return collect();
        }

        $assets = BlogVisualAsset::where('is_active', true)->get();
        if ($assets->isEmpty()) {
            return collect();
        }

        $topicLower = strtolower($topic);

        return $assets
            ->sortByDesc(function (BlogVisualAsset $asset) use ($preferredCategories, $topicLower, $recommendedKeys) {
                $score = 0;
                if (in_array($asset->key, $recommendedKeys, true)) {
                    $score += 18;
                }
                if (in_array($asset->category, $preferredCategories, true)) {
                    $score += 10;
                }
                foreach ((array) $asset->tags as $tag) {
                    if (str_contains($topicLower, strtolower((string) $tag))) {
                        $score += 5;
                    }
                }
                if (str_ends_with(strtolower($asset->resolved_path), '.png')) {
                    $score += 3;
                }
                $score -= min(4, $asset->usage_count * 0.25);

                return $score;
            })
            ->take($limit)
            ->values();
    }

    /**
     * Inject responsive <figure> site/dashboard PNG screenshots after the 1st and 3rd <h2> sections.
     *
     * @return array{0: string, 1: int}
     */
    protected function injectVisualFigures(string $html, $visuals): array
    {
        $embedded = 0;
        $assets = $visuals->values();

        if ($assets->isEmpty()) {
            return [$html, 0];
        }

        $buildFigure = function (BlogVisualAsset $asset): string {
            $src = e($asset->resolved_url);
            $alt = e($asset->alt_text);
            $caption = e($asset->caption ?: $asset->title);

            return "\n<figure class=\"my-8 rounded-2xl overflow-hidden border border-white/10 bg-[#090d16] shadow-xl\">\n"
                . "  <img src=\"{$src}\" alt=\"{$alt}\" loading=\"lazy\" class=\"w-full h-auto block\" />\n"
                . "  <figcaption class=\"px-5 py-3 text-xs text-gray-400 border-t border-white/10 bg-white/[0.02]\">{$caption}</figcaption>\n"
                . "</figure>\n";
        };

        $parts = preg_split('/(<h2\b[^>]*>.*?<\/h2>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);

        if (is_array($parts) && count($parts) >= 3) {
            if (isset($assets[0]) && isset($parts[2])) {
                $parts[2] .= $buildFigure($assets[0]);
                $embedded++;
            }
            if (isset($assets[1]) && isset($parts[6])) {
                $parts[6] .= $buildFigure($assets[1]);
                $embedded++;
            }

            return [implode('', $parts), $embedded];
        }

        $html .= $buildFigure($assets[0]);

        return [$html, 1];
    }

    /**
     * Non-blocking internal verification (safe in unit tests and single-thread artisan serve).
     *
     * @return array{ok: bool, message: string}
     */
    protected function verifyPublishedInternally(BlogPost $post): array
    {
        try {
            $exists = BlogPost::published()
                ->where('slug', $post->slug)
                ->when(Schema::hasColumn('blog_posts', 'locale') && $post->locale, fn ($q) => $q->where('locale', $post->locale))
                ->exists();
            if (!$exists) {
                return ['ok' => false, 'message' => 'Published scope lookup failed'];
            }

            if (view()->exists('blog.show')) {
                $rendered = view('blog.show', [
                    'post' => $post->loadMissing(['category', 'author']),
                    'relatedPosts' => collect(),
                    'commentsEnabled' => false,
                    'disqusShortname' => '',
                ])->render();

                if (str_contains($rendered, '<?php') || str_contains($rendered, '__contextArgs')) {
                    return ['ok' => false, 'message' => 'Blade @context leakage detected in rendered output'];
                }
            }

            return ['ok' => true, 'message' => 'Internal route/view verification passed'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'message' => Str::limit($e->getMessage(), 180)];
        }
    }

    /**
     * Map all 8 active locales to explicit language names and writing instructions.
     *
     * @return array{label: string, instruction: string}
     */
    protected function resolveLanguageMeta(string $locale): array
    {
        $code = strtolower(trim($locale));

        return match ($code) {
            'tr' => [
                'label' => 'Turkish (tr)',
                'instruction' => 'Write the entire article in natural, fluent, expert Turkish (Türkçe).',
            ],
            'es' => [
                'label' => 'Spanish (es)',
                'instruction' => 'Write the entire article in natural, fluent, authoritative Spanish (Español).',
            ],
            'pt' => [
                'label' => 'Portuguese (pt)',
                'instruction' => 'Write the entire article in natural, fluent, authoritative Portuguese (Português).',
            ],
            'de' => [
                'label' => 'German (de)',
                'instruction' => 'Write the entire article in natural, fluent, authoritative German (Deutsch).',
            ],
            'fr' => [
                'label' => 'French (fr)',
                'instruction' => 'Write the entire article in natural, fluent, authoritative French (Français).',
            ],
            'ar' => [
                'label' => 'Arabic (ar)',
                'instruction' => 'Write the entire article in natural, fluent, authoritative Modern Standard Arabic (العربية).',
            ],
            'hi' => [
                'label' => 'Hindi (hi)',
                'instruction' => 'Write the entire article in natural, fluent, authoritative Hindi (हिन्दी).',
            ],
            default => [
                'label' => 'English (en)',
                'instruction' => 'Write the entire article in crisp, authoritative, natural English.',
            ],
        };
    }

    /**
     * Ensure empty or whitespace-only DB SiteSettings fall back cleanly to config('seo.ai.*').
     */
    protected function resolveSetting(string $key, mixed $default = null): string
    {
        $val = function_exists('setting') ? setting($key) : null;
        if (is_string($val)) {
            $trimmed = trim($val);
            if ($trimmed !== '') {
                return $trimmed;
            }
        } elseif ($val !== null && $val !== '') {
            return (string) $val;
        }

        return (string) ($default ?? '');
    }

    /**
     * @return array<int, array{question: string, answer: string}>
     */
    protected function normalizeFaqJson(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }

        $out = [];
        foreach (array_slice($raw, 0, 6) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $q = trim((string) ($item['question'] ?? $item['q'] ?? ''));
            $a = trim((string) ($item['answer'] ?? $item['a'] ?? ''));
            if ($q !== '' && $a !== '') {
                $out[] = ['question' => $q, 'answer' => $a];
            }
        }

        return $out;
    }

    protected function sanitizeArticleHtml(string $html): string
    {
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $html) ?? $html;
        $html = preg_replace('/<iframe\b[^>]*>.*?<\/iframe>/is', '', $html) ?? $html;
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $html) ?? $html;

        return trim($html);
    }

    protected function extractJson(string $text): ?array
    {
        $clean = trim($text);
        if (preg_match('/```(?:json)?\s*(\{[\s\S]*\})\s*```/i', $clean, $m)) {
            $clean = $m[1];
        } elseif (!str_starts_with($clean, '{')) {
            $start = strpos($clean, '{');
            $end = strrpos($clean, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $clean = substr($clean, $start, $end - $start + 1);
            }
        }

        $decoded = json_decode($clean, true);

        return is_array($decoded) ? $decoded : null;
    }

    protected function trimToSeoBoundary(string $text, int $maxChars): string
    {
        $clean = trim((string) preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($clean, 'UTF-8') <= $maxChars) {
            return $clean;
        }

        $slice = mb_substr($clean, 0, $maxChars, 'UTF-8');
        $lastSpace = mb_strrpos($slice, ' ', 0, 'UTF-8');
        if ($lastSpace !== false && $lastSpace >= (int) floor($maxChars * 0.65)) {
            $slice = mb_substr($slice, 0, $lastSpace, 'UTF-8');
        }

        return rtrim($slice, " \t\n\r\0\x0B,;:-–—");
    }

    protected function uniqueSlug(string $source, string $language = 'en', string $fallbackSlug = ''): string
    {
        $base = Str::slug($source);
        if ($base === '' || strlen($base) < 3) {
            $base = Str::slug($fallbackSlug);
        }
        if ($base === '' || strlen($base) < 3) {
            $base = 'guide-' . now()->format('Ymd-His');
        }
        $normLang = strtolower(trim($language ?: 'en'));
        $slug = $base;
        $i = 2;

        $slugExists = function (string $candidate) use ($normLang): bool {
            $q = BlogPost::where('slug', $candidate);
            if (Schema::hasColumn('blog_posts', 'locale')) {
                if ($normLang === 'en') {
                    $q->where(fn ($sub) => $sub->where('locale', 'en')->orWhereNull('locale')->orWhere('locale', ''));
                } else {
                    $q->where('locale', $normLang);
                }
            }

            return $q->exists();
        };

        while ($slugExists($slug)) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }

    protected function recordLog(array $data): SeoAutopilotLog
    {
        if (!Schema::hasTable('seo_autopilot_logs')) {
            Log::info('SeoAutopilotRun', $data);

            return new SeoAutopilotLog($data);
        }

        return SeoAutopilotLog::create($data);
    }
}
