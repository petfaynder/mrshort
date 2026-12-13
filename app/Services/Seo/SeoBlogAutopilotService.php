<?php

namespace App\Services\Seo;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogVisualAsset;
use App\Models\CpmRate;
use App\Models\SeoAutopilotLog;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SeoBlogAutopilotService
{
    public function __construct(
        protected IndexNowService $indexNow
    ) {}

    /**
     * Curated high-intent topic blueprints tailored specifically to MrShort's business model.
     */
    public function topicPool(): array
    {
        $year = now()->year;

        return [
            [
                'topic' => "How to Monetize a Telegram Channel with Link Shorteners in {$year}",
                'keyword' => 'monetize telegram channel links',
                'category' => 'Monetization Guides',
                'visual_categories' => ['dashboard', 'gamification'],
                'force_visual' => true,
            ],
            [
                'topic' => "Highest Paying Link Shortener CPM Rates by Country ({$year} Breakdown)",
                'keyword' => 'highest paying url shortener cpm rates',
                'category' => 'CPM & Payouts',
                'visual_categories' => ['payouts', 'dashboard'],
                'force_visual' => true,
            ],
            [
                'topic' => "How to Earn Passive Income from YouTube Description Links Without AdSense",
                'keyword' => 'youtube description link monetization',
                'category' => 'Monetization Guides',
                'visual_categories' => ['tools', 'dashboard'],
                'force_visual' => true,
            ],
            [
                'topic' => "WordPress Link Monetization Guide: Using Full Page Script Without Hurting SEO",
                'keyword' => 'wordpress link shortener monetization seo',
                'category' => 'Publisher Tools',
                'visual_categories' => ['tools', 'homepage'],
                'force_visual' => true,
            ],
            [
                'topic' => "How to Double Your Effective CPM Using VIP Tiers and Daily Streaks",
                'keyword' => 'increase url shortener cpm earnings',
                'category' => 'Growth Strategies',
                'visual_categories' => ['gamification', 'dashboard'],
                'force_visual' => true,
            ],
            [
                'topic' => "Best Ouo.io Alternatives in {$year} for Higher Tier-1 Payouts",
                'keyword' => 'best ouo.io alternatives',
                'category' => 'Comparisons',
                'visual_categories' => ['homepage', 'payouts'],
                'force_visual' => true,
            ],
            [
                'topic' => "Dead Links Are Killing Your Shortener Revenue: How Automated Scanning Fixes It",
                'keyword' => 'dead link checker for url shorteners',
                'category' => 'Publisher Tools',
                'visual_categories' => ['tools', 'dashboard'],
                'force_visual' => true,
            ],
            [
                'topic' => "Crypto (USDT) vs PayPal Payouts for Link Publishers: Fees, Speed & Tips",
                'keyword' => 'url shortener crypto usdt payout',
                'category' => 'CPM & Payouts',
                'visual_categories' => ['payouts'],
                'force_visual' => false,
            ],
            [
                'topic' => "Building a Lifetime Referral Income Stream with Link Shortener Affiliate Programs",
                'keyword' => 'url shortener referral program income',
                'category' => 'Growth Strategies',
                'visual_categories' => ['dashboard', 'gamification'],
                'force_visual' => true,
            ],
            [
                'topic' => "How to Automate Link Shortening via REST API for Bots and Content Pipelines",
                'keyword' => 'url shortener rest api automation',
                'category' => 'Publisher Tools',
                'visual_categories' => ['tools'],
                'force_visual' => false,
            ],
            [
                'topic' => "Understanding Bot Traffic & Fraud Scores: How to Keep Your Publisher Account Safe",
                'keyword' => 'link shortener valid views fraud score',
                'category' => 'Publisher Tips',
                'visual_categories' => ['dashboard'],
                'force_visual' => false,
            ],
            [
                'topic' => "ShrinkMe.io vs MrShort ({$year}): Real CPM, Tools & Visitor Experience Compared",
                'keyword' => 'shrinkme alternative higher cpm',
                'category' => 'Comparisons',
                'visual_categories' => ['homepage', 'dashboard'],
                'force_visual' => true,
            ],
            [
                'topic' => "How Gaming & Mod Creators Monetize Download Links Without Losing Audience Trust",
                'keyword' => 'monetize gaming mod download links',
                'category' => 'Monetization Guides',
                'visual_categories' => ['homepage', 'tools'],
                'force_visual' => true,
            ],
            [
                'topic' => "Tier-1 vs Tier-3 Traffic: How to Optimize Your Links for Global Audiences",
                'keyword' => 'tier 1 traffic cpm link shortener',
                'category' => 'CPM & Payouts',
                'visual_categories' => ['payouts', 'dashboard'],
                'force_visual' => true,
            ],
        ];
    }

    /**
     * Ensure default built-in site & dashboard visual assets exist in DB.
     */
    public function ensureDefaultVisualAssets(): void
    {
        if (!Schema::hasTable('blog_visual_assets')) {
            return;
        }

        $defaults = [
            [
                'key' => 'mrshort-homepage',
                'title' => 'MrShort Homepage & Quick URL Shortener',
                'category' => 'homepage',
                'image_path' => '/images/blog-assets/mrshort-homepage.svg',
                'alt_text' => 'MrShort homepage URL shortener interface showing high CPM rates and instant link shortening',
                'caption' => 'MrShort homepage: shorten any URL in seconds with Tier-1 CPM rates and instant payout options.',
                'tags' => ['homepage', 'shortener', 'overview', 'alternatives', 'comparison'],
            ],
            [
                'key' => 'mrshort-dashboard',
                'title' => 'MrShort Publisher Dashboard & Earnings Chart',
                'category' => 'dashboard',
                'image_path' => '/images/blog-assets/mrshort-dashboard.svg',
                'alt_text' => 'MrShort user dashboard displaying real-time daily earnings, valid views, eCPM, and referral income chart',
                'caption' => 'Inside the MrShort Publisher Dashboard: track base earnings, VIP/Telegram bonuses, and per-click referral commissions in real time.',
                'tags' => ['dashboard', 'earnings', 'analytics', 'views', 'referral', 'chart'],
            ],
            [
                'key' => 'mrshort-payout-rates',
                'title' => 'MrShort Live Country CPM Payout Rates',
                'category' => 'payouts',
                'image_path' => '/images/blog-assets/mrshort-payout-rates.svg',
                'alt_text' => 'MrShort country-by-country CPM payout table comparing base rates and stacked VIP plus Telegram bonuses',
                'caption' => 'Live country CPM tiers on MrShort: combine base country payouts with VIP and +10% Telegram traffic multipliers.',
                'tags' => ['cpm', 'payouts', 'rates', 'countries', 'tier-1', 'crypto'],
            ],
            [
                'key' => 'mrshort-tools',
                'title' => 'MrShort Publisher Automation Tools Suite',
                'category' => 'tools',
                'image_path' => '/images/blog-assets/mrshort-tools.svg',
                'alt_text' => 'MrShort publisher tools including Mass Shortener, Full Page Script, WordPress plugin, Dead Link Checker, and REST API',
                'caption' => 'MrShort Publisher Tools: scale faster with Mass Shortener, Full Page Script, WordPress integration, REST API, and Async Dead Link Checker.',
                'tags' => ['tools', 'wordpress', 'api', 'script', 'dead-link', 'youtube', 'mass'],
            ],
            [
                'key' => 'mrshort-gamification',
                'title' => 'MrShort VIP Tiers, Telegram +10% Bonus & Gamification',
                'category' => 'gamification',
                'image_path' => '/images/blog-assets/mrshort-gamification.svg',
                'alt_text' => 'MrShort VIP CPM boosts, verified +10% Telegram traffic bonus, daily spin, and streak rewards dashboard',
                'caption' => 'Stack extra revenue beyond base CPM using Monthly VIP Tiers, verified +10% Telegram traffic boosts, and daily streak rewards.',
                'tags' => ['telegram', 'vip', 'gamification', 'bonus', 'streak', 'spin', 'referral'],
            ],
        ];

        foreach ($defaults as $item) {
            BlogVisualAsset::firstOrCreate(
                ['key' => $item['key']],
                array_merge($item, ['is_active' => true])
            );
        }
    }

    /**
     * Execute one full autonomous (FULL_AUTO) blog generation & publishing run.
     */
    public function runAutonomousPublish(?string $customTopic = null, ?string $customKeyword = null, ?bool $forceVisuals = null): SeoAutopilotLog
    {
        $startedAt = microtime(true);
        $this->ensureDefaultVisualAssets();

        $siteName = setting('site_name', 'MrShort');
        $baseUrl = rtrim(config('app.url', url('/')), '/');
        $language = (string) setting('seo_autopilot_language', 'en');

        // 1. Pick non-duplicate topic
        $plan = $this->selectNextTopic($customTopic, $customKeyword);

        // 2. Gather live platform data for factual grounding
        $liveContext = $this->buildLivePlatformContext($siteName, $baseUrl);

        // 3. Choose whether to embed site/dashboard visuals in this post
        $visualRatio = (int) setting('seo_autopilot_visual_ratio', 75);
        $shouldEmbedVisuals = $forceVisuals ?? ($plan['force_visual'] || random_int(1, 100) <= max(0, min(100, $visualRatio)));
        $selectedVisuals = $shouldEmbedVisuals
            ? $this->pickVisualAssets($plan['visual_categories'] ?? ['dashboard', 'homepage'], $plan['topic'], 2)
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

        // 6. Sanitize HTML, weave site/dashboard visuals, and run quality gate
        $html = $this->sanitizeArticleHtml((string) $parsed['content_html']);
        $embeddedCount = 0;

        if ($selectedVisuals->isNotEmpty()) {
            [$html, $embeddedCount] = $this->injectVisualFigures($html, $selectedVisuals);
        }

        $plainText = trim(preg_replace('/\s+/', ' ', strip_tags($html)));
        $wordCount = str_word_count($plainText);

        if ($wordCount < 450 || $this->hasRepetitionLoop($plainText)) {
            return $this->recordLog([
                'task' => 'autonomous_blog',
                'status' => 'WARN',
                'title' => (string) $parsed['title'],
                'model_used' => $aiResult['model'],
                'word_count' => $wordCount,
                'summary' => "Kalite kapısı reddetti (kelime: {$wordCount}, tekrar döngüsü veya yetersiz derinlik). Yayınlanmadı.",
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ]);
        }

        // 7. Create or resolve category & author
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
        $slug = $this->uniqueSlug((string) ($parsed['slug'] ?? $parsed['title']));
        $featuredImage = $selectedVisuals->first()?->image_path ?? '/images/blog-assets/mrshort-dashboard.svg';

        // 8. Publish immediately (FULL_AUTO)
        $post = BlogPost::create([
            'category_id' => $category->id,
            'author_id' => $authorId,
            'title' => Str::limit(trim((string) $parsed['title']), 250, ''),
            'slug' => $slug,
            'excerpt' => Str::limit(trim((string) ($parsed['excerpt'] ?? Str::limit($plainText, 160))), 480, ''),
            'content' => $html,
            'featured_image' => $featuredImage,
            'meta_tags' => [
                'description' => Str::limit(trim((string) ($parsed['meta_description'] ?? $parsed['excerpt'] ?? '')), 160, ''),
                'keywords' => trim((string) ($parsed['keywords'] ?? $plan['keyword'] ?? '')),
            ],
            'is_published' => true,
            'is_featured' => false,
            'published_at' => now(),
        ]);

        // Increment usage counter on embedded visual assets
        foreach ($selectedVisuals->take($embeddedCount ?: 1) as $asset) {
            $asset->increment('usage_count');
        }

        // 9. Refresh sitemap / llms.txt caches & ping IndexNow automatically
        Cache::forget('seo_sitemap_xml_v1');
        Cache::forget('seo_llms_txt_v1');

        $postUrl = "{$baseUrl}/blog/{$post->slug}";
        $indexNowRes = $this->indexNow->submit([$postUrl, "{$baseUrl}/blog"]);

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
            'summary' => "Tam otomatik yayınlandı ({$wordCount} kelime, {$embeddedCount} site/panel görseli).",
            'details' => [
                'url' => $postUrl,
                'keyword' => $plan['keyword'] ?? null,
                'indexnow' => $indexNowRes,
                'visuals' => $selectedVisuals->pluck('key')->toArray(),
            ],
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ]);
    }

    protected function selectNextTopic(?string $customTopic, ?string $customKeyword): array
    {
        if ($customTopic) {
            return [
                'topic' => trim($customTopic),
                'keyword' => trim($customKeyword ?: $customTopic),
                'category' => 'Monetization Guides',
                'visual_categories' => ['dashboard', 'homepage', 'tools'],
                'force_visual' => true,
            ];
        }

        $existingSlugs = BlogPost::pluck('slug')->map(fn ($s) => strtolower((string) $s))->toArray();
        $existingTitles = BlogPost::pluck('title')->map(fn ($t) => strtolower((string) $t))->toArray();

        foreach ($this->topicPool() as $item) {
            $candidateSlug = Str::slug($item['topic']);
            $keywordPart = Str::slug($item['keyword']);
            $alreadyExists = false;

            foreach ($existingSlugs as $es) {
                if ($es === $candidateSlug || str_contains($es, $keywordPart)) {
                    $alreadyExists = true;
                    break;
                }
            }
            if (!$alreadyExists) {
                foreach ($existingTitles as $et) {
                    if (similar_text($et, strtolower($item['topic'])) / max(1, strlen($item['topic'])) > 0.72) {
                        $alreadyExists = true;
                        break;
                    }
                }
            }

            if (!$alreadyExists) {
                return $item;
            }
        }

        // Dynamic evergreen fallback topic with current month/year if pool is exhausted
        $monthYear = now()->format('F Y');
        return [
            'topic' => "Link Monetization Playbook ({$monthYear}): Maximizing CPM & Referral Revenue",
            'keyword' => 'link monetization strategies ' . now()->year,
            'category' => 'Growth Strategies',
            'visual_categories' => ['dashboard', 'payouts'],
            'force_visual' => true,
        ];
    }

    protected function buildLivePlatformContext(string $siteName, string $baseUrl): string
    {
        $minWithdraw = setting('min_withdrawal_amount', '5.00');
        $refRate = setting('referral_commission_rate', '15');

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
Minimum Payout: \${$minWithdraw} USD (PayPal, Crypto USDT/Cryptomus, Bank Transfer, Papara)
Referral Commission: {$refRate}% lifetime (tracked per-click in referral ledger)
Live Top Country CPM Rates: {$ratesLine}
Key Features: Monthly VIP CPM Boosts, Verified +10% Telegram Traffic Bonus, Daily Spin, Mystery Boxes, Streaks, Weekly Competitions, Mass Shortener, Full Page Script, WordPress Plugin, Async Dead Link Checker, Sanctum REST API.
Internal Links You May Naturally Include (use relative URLs):
- /payout-rates (Live Country CPM Rates)
- /cpm-calculator (Interactive CPM Earnings Calculator)
- /monetize/telegram (Monetize Telegram Channels)
- /monetize/youtube (Monetize YouTube Links)
- /monetize/wordpress (WordPress Link Monetization)
- /alternatives/ouo-io (MrShort vs Ouo.io)
- /alternatives/shrinkme-io (MrShort vs ShrinkMe.io)
- /register (Free Publisher Sign-Up)
TXT;
    }

    protected function buildArticlePrompt(array $plan, string $liveContext, string $language, string $siteName, string $baseUrl): string
    {
        $langInstruction = $language === 'tr'
            ? 'Write the entire article in natural, fluent, expert Turkish (Türkçe).'
            : 'Write the entire article in crisp, authoritative, natural English.';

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
   - Naturally weave 2–3 internal links from the provided list (<a href="/cpm-calculator">...</a>).
   - End with a short FAQ section (3 real publisher questions) and a subtle CTA linking to /register.
3. Tone: Direct, practical, zero fluff, zero robotic clichés ("In today's digital landscape", "delve into", "unlock the power of").

Return ONLY a valid JSON object (no markdown fences) with this exact schema:
{
  "title": "SEO title (45-65 chars, natural & compelling)",
  "slug": "url-friendly-slug",
  "excerpt": "Compelling 130-155 char summary",
  "meta_description": "CTR-optimized meta description (125-158 chars)",
  "keywords": "comma, separated, 5, relevant, keywords",
  "category": "{$plan['category']}",
  "content_html": "<div class=\"...\">...</div><h2>...</h2>..."
}
PROMPT;
    }

    protected function callAiWithFallback(string $prompt): array
    {
        $provider = (string) setting('seo_ai_provider', config('seo.ai.provider', 'litellm_openai'));

        if ($provider === 'gemini') {
            return $this->callGemini($prompt);
        }

        // OpenAI-compatible / LiteLLM proxy with fallback model chain
        $baseUrl = rtrim((string) setting('seo_ai_base_url', config('seo.ai.base_url', 'https://api.openai.com/v1')), '/');
        $apiKey = (string) setting('seo_ai_api_key', config('seo.ai.api_key', ''));
        $modelsRaw = (string) setting('seo_ai_models', config('seo.ai.models', 'claude-sonnet-5,document-generator,gemini-3.5-flash-lite,groq-qwen3.8-27b'));
        $models = array_values(array_filter(array_map('trim', explode(',', $modelsRaw))));

        if (empty($apiKey)) {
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
                        'max_tokens' => 3800,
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

    protected function callGemini(string $prompt): array
    {
        $apiKey = (string) setting('seo_ai_api_key', config('seo.ai.api_key', ''));
        $modelsRaw = (string) setting('seo_ai_models', config('seo.ai.models', 'gemini-2.5-flash'));
        $models = array_values(array_filter(array_map('trim', explode(',', $modelsRaw))));

        if (empty($apiKey)) {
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
                        'maxOutputTokens' => 4096,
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

    protected function pickVisualAssets(array $preferredCategories, string $topic, int $limit = 2)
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
            ->sortByDesc(function (BlogVisualAsset $asset) use ($preferredCategories, $topicLower) {
                $score = 0;
                if (in_array($asset->category, $preferredCategories, true)) {
                    $score += 10;
                }
                foreach ((array) $asset->tags as $tag) {
                    if (str_contains($topicLower, strtolower((string) $tag))) {
                        $score += 5;
                    }
                }
                // Favor less-used visuals slightly for freshness
                $score -= min(4, $asset->usage_count * 0.25);
                return $score;
            })
            ->take($limit)
            ->values();
    }

    /**
     * Inject responsive <figure> site/dashboard screenshots after the 1st and 3rd <h2> sections.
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
            $src = e($asset->public_url);
            $alt = e($asset->alt_text);
            $caption = e($asset->caption ?: $asset->title);

            return "\n<figure class=\"my-8 rounded-2xl overflow-hidden border border-white/10 bg-[#090d16] shadow-xl\">\n"
                . "  <img src=\"{$src}\" alt=\"{$alt}\" loading=\"lazy\" class=\"w-full h-auto block\" />\n"
                . "  <figcaption class=\"px-5 py-3 text-xs text-gray-400 border-t border-white/10 bg-white/[0.02]\">{$caption}</figcaption>\n"
                . "</figure>\n";
        };

        // Split around closing </p> or </ul> after H2 headings
        $parts = preg_split('/(<h2\b[^>]*>.*?<\/h2>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);

        if (count($parts) >= 3) {
            // Insert 1st visual after the first H2's body (before 2nd H2, which is index 3)
            if (isset($assets[0]) && isset($parts[2])) {
                $parts[2] .= $buildFigure($assets[0]);
                $embedded++;
            }
            // Insert 2nd visual after the 3rd H2's body (index 6) if present
            if (isset($assets[1]) && isset($parts[6])) {
                $parts[6] .= $buildFigure($assets[1]);
                $embedded++;
            }
            return [implode('', $parts), $embedded];
        }

        // Fallback: append first visual cleanly
        $html .= $buildFigure($assets[0]);
        return [$html, 1];
    }

    protected function sanitizeArticleHtml(string $html): string
    {
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $html);
        $html = preg_replace('/<iframe\b[^>]*>.*?<\/iframe>/is', '', $html);
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $html);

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

    protected function hasRepetitionLoop(string $text): bool
    {
        $sentences = array_filter(array_map('trim', preg_split('/[.!?]+/', strtolower($text))));
        if (count($sentences) < 10) {
            return false;
        }
        $counts = array_count_values($sentences);
        foreach ($counts as $sentence => $cnt) {
            if (strlen($sentence) > 35 && $cnt >= 4) {
                return true;
            }
        }
        return false;
    }

    protected function uniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: 'guide-' . now()->format('Ymd-His');
        $slug = $base;
        $i = 2;
        while (BlogPost::where('slug', $slug)->exists()) {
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
