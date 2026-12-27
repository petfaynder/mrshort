<?php

namespace App\Services\Seo;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\CpmRate;
use App\Models\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoSitemapService
{
    public const SEGMENTS = ['static', 'alternatives', 'monetize', 'blogs'];

    public const CACHE_KEYS = [
        'seo_sitemap_index_v2',
        'seo_sitemap_segment_static_v2',
        'seo_sitemap_segment_alternatives_v2',
        'seo_sitemap_segment_monetize_v2',
        'seo_sitemap_segment_blogs_v2',
        'seo_image_sitemap_xml_v2',
        'seo_llms_txt_v2',
        'seo_llms_full_txt_v2',
        'seo_sitemap_xml_v1',
        'seo_llms_txt_v1',
    ];

    public function __construct(
        protected SeoLocaleService $localeService
    ) {}

    public static function forgetCaches(): void
    {
        foreach (self::CACHE_KEYS as $key) {
            Cache::forget($key);
        }
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('app.url', url('/')), '/');
    }

    public function buildIndexXml(): string
    {
        return Cache::remember('seo_sitemap_index_v2', 1800, function () {
            $baseUrl = $this->baseUrl();
            $fallbackDate = Carbon::parse('2026-01-01T00:00:00Z');

            $latestPageMod = $this->safeLatestDate('pages', 'updated_at');
            $latestCpmMod = $this->safeLatestDate('cpm_rates', 'updated_at');
            $latestBlogMod = $this->safeLatestBlogDate();

            $staticMod = $this->maxDate([$latestPageMod, $latestCpmMod, $latestBlogMod, $fallbackDate]);
            $entityMod = $this->maxDate([$latestCpmMod, $fallbackDate]);
            $blogMod = $this->maxDate([$latestBlogMod, $fallbackDate]);

            $entries = [
                ['loc' => "{$baseUrl}/sitemaps/static.xml", 'lastmod' => $staticMod->toAtomString()],
                ['loc' => "{$baseUrl}/sitemaps/alternatives.xml", 'lastmod' => $entityMod->toAtomString()],
                ['loc' => "{$baseUrl}/sitemaps/monetize.xml", 'lastmod' => $entityMod->toAtomString()],
                ['loc' => "{$baseUrl}/sitemaps/blogs.xml", 'lastmod' => $blogMod->toAtomString()],
                ['loc' => "{$baseUrl}/image-sitemap.xml", 'lastmod' => $this->maxDate([$staticMod, $blogMod])->toAtomString()],
            ];

            $nodes = array_map(function (array $entry): string {
                $loc = $this->escXml($entry['loc']);
                $lastmod = $this->escXml($entry['lastmod']);

                return "  <sitemap>\n    <loc>{$loc}</loc>\n    <lastmod>{$lastmod}</lastmod>\n  </sitemap>";
            }, $entries);

            return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                . "<sitemapindex xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n"
                . implode("\n", $nodes) . "\n"
                . "</sitemapindex>\n";
        });
    }

    public function buildSegmentXml(string $segment): ?string
    {
        $clean = strtolower(preg_replace('/\.xml$/i', '', trim($segment)) ?? '');
        if (!in_array($clean, self::SEGMENTS, true)) {
            return null;
        }

        return Cache::remember("seo_sitemap_segment_{$clean}_v2", 1800, function () use ($clean) {
            $items = match ($clean) {
                'static' => $this->buildStaticItems(),
                'alternatives' => $this->buildAlternativesItems(),
                'monetize' => $this->buildMonetizeItems(),
                'blogs' => $this->buildBlogItems(),
                default => [],
            };

            return $this->renderUrlSet($items);
        });
    }

    public function buildImageSitemapXml(): string
    {
        return Cache::remember('seo_image_sitemap_xml_v2', 1800, function () {
            $baseUrl = $this->baseUrl();
            $siteName = function_exists('setting') ? (setting('site_name') ?: 'MRShort') : 'MRShort';

            $entries = [
                [
                    'loc' => "{$baseUrl}/",
                    'images' => [
                        [
                            'loc' => "{$baseUrl}/images/og/mrshort-og-default.png",
                            'title' => "{$siteName} — High-CPM Link Shortener & Creator Monetization",
                            'caption' => "{$siteName} homepage and instant URL shortener preview.",
                        ],
                        [
                            'loc' => "{$baseUrl}/images/blog-assets/mrshort-homepage.png",
                            'title' => "{$siteName} Platform Overview",
                            'caption' => "Real screenshot of {$siteName} hero and platform metrics.",
                        ],
                        [
                            'loc' => "{$baseUrl}/images/blog-assets/mrshort-dashboard.png",
                            'title' => "{$siteName} Publisher Analytics Dashboard",
                            'caption' => "Authenticated {$siteName} publisher dashboard showing earnings, clicks, and VIP progress.",
                        ],
                    ],
                ],
                [
                    'loc' => "{$baseUrl}/payout-rates",
                    'images' => [
                        [
                            'loc' => "{$baseUrl}/images/blog-assets/mrshort-payout-rates.png",
                            'title' => "{$siteName} Live Country CPM Payout Rates",
                            'caption' => "Desktop and mobile CPM rates across Tier-1, Tier-2, and worldwide traffic.",
                        ],
                    ],
                ],
                [
                    'loc' => "{$baseUrl}/cpm-calculator",
                    'images' => [
                        [
                            'loc' => "{$baseUrl}/images/blog-assets/mrshort-cpm-calculator.png",
                            'title' => "{$siteName} Interactive CPM Earnings Calculator",
                            'caption' => "Simulate daily, monthly, and yearly publisher earnings with VIP and Telegram bonuses.",
                        ],
                    ],
                ],
                [
                    'loc' => "{$baseUrl}/api-documentation",
                    'images' => [
                        [
                            'loc' => "{$baseUrl}/images/blog-assets/mrshort-tools.png",
                            'title' => "{$siteName} Publisher API & Developer Tools",
                            'caption' => "Mass shortener, full-page script, bookmarklet, and REST API tools.",
                        ],
                    ],
                ],
                [
                    'loc' => "{$baseUrl}/blog",
                    'images' => [
                        [
                            'loc' => "{$baseUrl}/images/og/mrshort-og-blog.png",
                            'title' => "{$siteName} Monetization Blog",
                            'caption' => "Creator monetization guides, CPM breakdowns, and growth strategies.",
                        ],
                        [
                            'loc' => "{$baseUrl}/images/blog-assets/mrshort-gamification.png",
                            'title' => "{$siteName} VIP Tiers & Gamification Bonuses",
                            'caption' => "Earn up to +20% VIP CPM boosts, daily streaks, and mystery box rewards.",
                        ],
                    ],
                ],
            ];

            if (Schema::hasTable('blog_posts') && (!function_exists('setting') || setting('blog_enabled', true))) {
                $hasLocale = Schema::hasColumn('blog_posts', 'locale');
                $columns = ['title', 'slug', 'featured_image', 'content', 'updated_at', 'published_at'];
                if ($hasLocale) {
                    $columns[] = 'locale';
                }

                BlogPost::published()
                    ->orderByDesc('published_at')
                    ->limit(250)
                    ->get($columns)
                    ->each(function ($post) use (&$entries, $baseUrl, $hasLocale) {
                        $postLocale = ($hasLocale && !empty($post->locale)) ? (string) $post->locale : 'en';
                        $postPath = $postLocale === 'en' ? "/blog/{$post->slug}" : "/{$postLocale}/blog/{$post->slug}";
                        $images = [];

                        if (!empty($post->featured_image_url)) {
                            $imgUrl = str_starts_with($post->featured_image_url, 'http')
                                ? $post->featured_image_url
                                : $baseUrl . '/' . ltrim($post->featured_image_url, '/');
                            $images[] = [
                                'loc' => $imgUrl,
                                'title' => $post->title,
                                'caption' => $post->title,
                            ];
                        }

                        if (!empty($post->content) && preg_match_all('/<img[^>]+src=["\']([^"\']+)["\'][^>]*>/i', (string) $post->content, $matches)) {
                            foreach (array_slice($matches[1], 0, 3) as $src) {
                                $abs = str_starts_with($src, 'http') ? $src : $baseUrl . '/' . ltrim($src, '/');
                                if (!collect($images)->contains('loc', $abs)) {
                                    $images[] = [
                                        'loc' => $abs,
                                        'title' => $post->title,
                                        'caption' => $post->title,
                                    ];
                                }
                            }
                        }

                        if (!empty($images)) {
                            $entries[] = [
                                'loc' => $baseUrl . $postPath,
                                'images' => $images,
                            ];
                        }
                    });
            }

            $urlsXml = array_map(function (array $entry): string {
                $imgs = array_map(function (array $img): string {
                    return "    <image:image>\n"
                        . '      <image:loc>' . $this->escXml($img['loc']) . "</image:loc>\n"
                        . '      <image:title>' . $this->escXml(\Illuminate\Support\Str::limit($img['title'], 120)) . "</image:title>\n"
                        . '      <image:caption>' . $this->escXml(\Illuminate\Support\Str::limit($img['caption'], 220)) . "</image:caption>\n"
                        . '    </image:image>';
                }, $entry['images']);

                return "  <url>\n"
                    . '    <loc>' . $this->escXml($entry['loc']) . "</loc>\n"
                    . implode("\n", $imgs) . "\n"
                    . '  </url>';
            }, $entries);

            return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
                . "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\"\n"
                . "        xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\">\n"
                . implode("\n", $urlsXml) . "\n"
                . "</urlset>\n";
        });
    }

    public function buildLlmsTxt(): string
    {
        return Cache::remember('seo_llms_txt_v2', 1800, function () {
            $siteName = function_exists('setting') ? (setting('site_name') ?: 'MRShort') : 'MRShort';
            $baseUrl = $this->baseUrl();
            $minWithdraw = function_exists('setting') ? setting('min_withdrawal_amount', '5.00') : '5.00';
            $refRate = function_exists('setting') ? setting('referral_commission_rate', '15') : '15';

            $topRates = [];
            if (Schema::hasTable('cpm_rates') && Schema::hasTable('countries')) {
                $topRates = CpmRate::query()
                    ->join('countries', 'cpm_rates.country_id', '=', 'countries.id')
                    ->where('cpm_rates.publisher_rate', '>', 0)
                    ->orderByDesc('cpm_rates.publisher_rate')
                    ->limit(10)
                    ->get(['countries.name', 'countries.iso_code', 'cpm_rates.publisher_rate'])
                    ->map(fn ($r) => "- **{$r->name} ({$r->iso_code}):** \$" . number_format((float) $r->publisher_rate, 2) . ' per 1,000 valid views')
                    ->toArray();
            }

            $recentPosts = [];
            if (Schema::hasTable('blog_posts') && (!function_exists('setting') || setting('blog_enabled', true))) {
                $hasLocaleCol = Schema::hasColumn('blog_posts', 'locale');
                $postCols = $hasLocaleCol ? ['title', 'slug', 'excerpt', 'locale'] : ['title', 'slug', 'excerpt'];
                $recentPosts = BlogPost::published()
                    ->orderByDesc('published_at')
                    ->limit(15)
                    ->get($postCols)
                    ->map(function ($p) use ($baseUrl, $hasLocaleCol) {
                        $loc = ($hasLocaleCol && !empty($p->locale) && $p->locale !== 'en') ? "/{$p->locale}" : '';

                        return "- [{$p->title}]({$baseUrl}{$loc}/blog/{$p->slug})" . ($p->excerpt ? ': ' . trim((string) $p->excerpt) : '');
                    })
                    ->toArray();
            }

            $lines = [
                "# {$siteName} — High-CPM Link Shortener & Creator Monetization Platform",
                '',
                "> {$siteName} ({$baseUrl}) is an English-primary multilingual link monetization, URL shortening, and self-serve traffic advertising platform supporting 8 languages (" . implode(', ', $this->localeService->activeLocales()) . ').',
                '',
                '## Core Platform Facts',
                "- **Minimum Payout:** \${$minWithdraw} USD (0% platform fee)",
                "- **Referral Program:** {$refRate}% lifetime commission tracked per click in real time",
                '- **Payout Methods:** PayPal, Crypto (USDT TRC20/ERC20), Bank Transfer, Papara',
                '- **Creator Bonuses:** Monthly VIP Tier CPM boosts (+20%), +10% verified Telegram traffic bonus, Daily Spin, Mystery Boxes, Streaks & Weekly Competitions',
                '- **Developer & Publisher Tools:** Mass Shortener, Full Page Script, Bookmarklet, REST API, Quick-Link Endpoint, WordPress Integration, Dead Link Checker',
                '- **Advertiser Self-Serve Network:** Geo, device, OS, and age-targeted Pop-Under, Interstitial & Banner campaigns with anti-bot filtering',
                '- **Full Knowledge Base:** ' . $baseUrl . '/llms-full.txt',
                '',
                '## Key Pages',
                "- [Homepage]({$baseUrl}/)",
                "- [Live Country Payout & CPM Rates]({$baseUrl}/payout-rates)",
                "- [Interactive CPM Earnings Calculator]({$baseUrl}/cpm-calculator)",
                "- [Verified Payment Proof & Payout SLAs]({$baseUrl}/payment-proof)",
                "- [Self-Serve Advertising Rates]({$baseUrl}/advertising-rates)",
                "- [Publisher & Advertiser FAQ]({$baseUrl}/faq)",
                "- [API Documentation]({$baseUrl}/api-documentation)",
                "- [Competitor Alternatives Hub]({$baseUrl}/alternatives)",
                "- [Creator Monetization Channels Hub]({$baseUrl}/monetize)",
            ];

            foreach (config('seo.competitor_slugs', []) as $slug) {
                $label = ucwords(str_replace('-', '.', $slug));
                $lines[] = "- [{$siteName} vs {$label}]({$baseUrl}/alternatives/{$slug})";
            }

            foreach (config('seo.monetize_slugs', []) as $slug) {
                $label = ucwords(str_replace('-', ' ', $slug));
                $lines[] = "- [Monetize {$label}]({$baseUrl}/monetize/{$slug})";
            }

            if (!empty($topRates)) {
                $lines[] = '';
                $lines[] = '## Current Top Publisher CPM Rates (Live from Database)';
                $lines = array_merge($lines, $topRates);
            }

            if (!empty($recentPosts)) {
                $lines[] = '';
                $lines[] = '## Publisher Guides & Blog Articles';
                $lines = array_merge($lines, $recentPosts);
            }

            return implode("\n", $lines) . "\n";
        });
    }

    public function buildLlmsFullTxt(): string
    {
        return Cache::remember('seo_llms_full_txt_v2', 1800, function () {
            $siteName = function_exists('setting') ? (setting('site_name') ?: 'MRShort') : 'MRShort';
            $baseUrl = $this->baseUrl();
            $minWithdraw = function_exists('setting') ? setting('min_withdrawal_amount', '5.00') : '5.00';
            $refRate = function_exists('setting') ? setting('referral_commission_rate', '15') : '15';

            $lines = [
                "# {$siteName} — Comprehensive Platform, CPM & Creator Knowledge Base (llms-full.txt)",
                "Site: {$baseUrl}",
                'Languages: ' . implode(', ', $this->localeService->activeLocales()) . ' (English default at root; localized prefixes /{locale}/...)',
                "Minimum Withdrawal: \${$minWithdraw} USD | Referral Commission: {$refRate}%",
                '',
                '## Public Landing Pages & Tools',
                "- Homepage & Guest Shortener: {$baseUrl}/",
                "- Country Payout Rates (Desktop & Mobile CPM): {$baseUrl}/payout-rates",
                "- Interactive CPM Earnings Calculator: {$baseUrl}/cpm-calculator",
                "- Public Payment Proof & Payout Methods: {$baseUrl}/payment-proof",
                "- Self-Serve Advertising Rates: {$baseUrl}/advertising-rates",
                "- Frequently Asked Questions: {$baseUrl}/faq",
                "- REST API & Quick-Link Documentation: {$baseUrl}/api-documentation",
                '',
                '## Competitor Comparisons (/alternatives/*)',
            ];

            foreach (config('seo.competitor_slugs', []) as $slug) {
                $lines[] = "- {$baseUrl}/alternatives/{$slug}";
            }

            $lines[] = '';
            $lines[] = '## Creator Channel Guides (/monetize/*)';
            foreach (config('seo.monetize_slugs', []) as $slug) {
                $lines[] = "- {$baseUrl}/monetize/{$slug}";
            }

            if (Schema::hasTable('cpm_rates') && Schema::hasTable('countries')) {
                $rates = CpmRate::query()
                    ->join('countries', 'cpm_rates.country_id', '=', 'countries.id')
                    ->where('cpm_rates.publisher_rate', '>', 0)
                    ->orderByDesc('cpm_rates.publisher_rate')
                    ->get(['countries.name', 'countries.iso_code', 'cpm_rates.publisher_rate', 'cpm_rates.advertiser_rate']);

                if ($rates->isNotEmpty()) {
                    $lines[] = '';
                    $lines[] = '## Live Country CPM & Advertiser Rates';
                    foreach ($rates as $r) {
                        $pub = number_format((float) $r->publisher_rate, 2);
                        $adv = number_format((float) ($r->advertiser_rate ?? 0), 2);
                        $lines[] = "- **{$r->name} ({$r->iso_code}):** Publisher \${$pub} / 1,000 views | Advertiser from \${$adv} CPM";
                    }
                }
            }

            if (Schema::hasTable('blog_posts') && (!function_exists('setting') || setting('blog_enabled', true))) {
                $hasFocus = Schema::hasColumn('blog_posts', 'focus_keyword');
                $hasLocale = Schema::hasColumn('blog_posts', 'locale');
                $cols = ['title', 'slug', 'excerpt', 'published_at'];
                if ($hasFocus) {
                    $cols[] = 'focus_keyword';
                }
                if ($hasLocale) {
                    $cols[] = 'locale';
                }

                $posts = BlogPost::published()
                    ->orderByDesc('published_at')
                    ->get($cols);

                if ($posts->isNotEmpty()) {
                    $lines[] = '';
                    $lines[] = '## Published Publisher & SEO Guides';
                    foreach ($posts as $p) {
                        $loc = ($hasLocale && !empty($p->locale) && $p->locale !== 'en') ? "/{$p->locale}" : '';
                        $kw = ($hasFocus && !empty($p->focus_keyword)) ? " [Topic: {$p->focus_keyword}]" : '';
                        $excerpt = preg_replace('/\s+/', ' ', trim((string) ($p->excerpt ?? '')));
                        $lines[] = "- **{$p->title}** ({$baseUrl}{$loc}/blog/{$p->slug}){$kw}" . ($excerpt ? ': ' . \Illuminate\Support\Str::limit($excerpt, 220) : '');
                    }
                }
            }

            return implode("\n", $lines) . "\n";
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function buildStaticItems(): array
    {
        $baseUrl = $this->baseUrl();
        $now = now()->toAtomString();
        $locales = $this->localeService->activeLocales();

        $staticPaths = [
            ['path' => '/', 'changefreq' => 'daily', 'priority' => '1.0'],
            ['path' => '/payout-rates', 'changefreq' => 'daily', 'priority' => '0.9'],
            ['path' => '/cpm-calculator', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['path' => '/faq', 'changefreq' => 'weekly', 'priority' => '0.85'],
            ['path' => '/payment-proof', 'changefreq' => 'daily', 'priority' => '0.85'],
            ['path' => '/advertising-rates', 'changefreq' => 'weekly', 'priority' => '0.85'],
            ['path' => '/api-documentation', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['path' => '/contact', 'changefreq' => 'monthly', 'priority' => '0.6'],
            ['path' => '/feedback', 'changefreq' => 'weekly', 'priority' => '0.6'],
            ['path' => '/feedback/roadmap', 'changefreq' => 'weekly', 'priority' => '0.6'],
            ['path' => '/privacy-policy', 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['path' => '/terms-of-service', 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['path' => '/cookie-policy', 'changefreq' => 'yearly', 'priority' => '0.3'],
        ];

        $items = [];

        foreach ($staticPaths as $spec) {
            $alternates = $this->buildPathAlternates($spec['path'], $locales);
            foreach ($locales as $locale) {
                $items[] = [
                    'loc' => $this->localeService->localizedPath($spec['path'], $locale),
                    'lastmod' => $now,
                    'changefreq' => $spec['changefreq'],
                    'priority' => $locale === 'en' ? $spec['priority'] : $this->secondaryLocalePriority($spec['priority']),
                    'alternates' => $alternates,
                ];
            }
        }

        if (Schema::hasTable('pages')) {
            Page::query()
                ->when(Schema::hasColumn('pages', 'is_published'), fn ($q) => $q->where('is_published', true))
                ->get(['slug', 'updated_at'])
                ->each(function ($page) use (&$items, $baseUrl, $locales) {
                    $lastmod = ($page->updated_at ?? now())->toAtomString();
                    $pagePath = "/page/{$page->slug}";

                    if ($page->slug === 'about') {
                        $alternates = $this->buildPathAlternates($pagePath, $locales);
                        foreach ($locales as $locale) {
                            $items[] = [
                                'loc' => $this->localeService->localizedPath($pagePath, $locale),
                                'lastmod' => $lastmod,
                                'changefreq' => 'monthly',
                                'priority' => $locale === 'en' ? '0.60' : $this->secondaryLocalePriority('0.60'),
                                'alternates' => $alternates,
                            ];
                        }
                    } else {
                        $enUrl = "{$baseUrl}/page/{$page->slug}";
                        $items[] = [
                            'loc' => $enUrl,
                            'lastmod' => $lastmod,
                            'changefreq' => 'monthly',
                            'priority' => '0.60',
                            'alternates' => [
                                'en' => $enUrl,
                                'x-default' => $enUrl,
                            ],
                        ];
                    }
                });
        }

        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function buildAlternativesItems(): array
    {
        $now = now()->toAtomString();
        $locales = $this->localeService->activeLocales();
        $items = [];

        $paths = ['/alternatives'];
        foreach (config('seo.competitor_slugs', []) as $slug) {
            $paths[] = "/alternatives/{$slug}";
        }

        foreach ($paths as $index => $path) {
            $priority = $index === 0 ? '0.85' : '0.85';
            $alternates = $this->buildPathAlternates($path, $locales);

            foreach ($locales as $locale) {
                $items[] = [
                    'loc' => $this->localeService->localizedPath($path, $locale),
                    'lastmod' => $now,
                    'changefreq' => 'weekly',
                    'priority' => $locale === 'en' ? $priority : $this->secondaryLocalePriority($priority),
                    'alternates' => $alternates,
                ];
            }
        }

        return $items;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function buildMonetizeItems(): array
    {
        $now = now()->toAtomString();
        $locales = $this->localeService->activeLocales();
        $items = [];

        $paths = ['/monetize'];
        foreach (config('seo.monetize_slugs', []) as $slug) {
            $paths[] = "/monetize/{$slug}";
        }

        foreach ($paths as $path) {
            $alternates = $this->buildPathAlternates($path, $locales);

            foreach ($locales as $locale) {
                $items[] = [
                    'loc' => $this->localeService->localizedPath($path, $locale),
                    'lastmod' => $now,
                    'changefreq' => 'weekly',
                    'priority' => $locale === 'en' ? '0.85' : $this->secondaryLocalePriority('0.85'),
                    'alternates' => $alternates,
                ];
            }
        }

        return $items;
    }

    /**
     * Emits only locales that actually have >= 1 published blog post (preventing false hreflang on untranslated locales).
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildBlogItems(): array
    {
        if (function_exists('setting') && !setting('blog_enabled', true)) {
            return [];
        }

        if (!Schema::hasTable('blog_posts')) {
            return [];
        }

        $now = now()->toAtomString();
        $hasLocaleCol = Schema::hasColumn('blog_posts', 'locale');
        $hasGroupCol = Schema::hasColumn('blog_posts', 'translation_group_id');
        $hasParentCol = Schema::hasColumn('blog_posts', 'parent_post_id');
        $hasPillarCol = Schema::hasColumn('blog_posts', 'is_pillar');
        $hasCategoryCol = Schema::hasColumn('blog_posts', 'category_id');

        $columns = ['id', 'slug', 'updated_at', 'published_at'];
        if ($hasLocaleCol) {
            $columns[] = 'locale';
        }
        if ($hasGroupCol) {
            $columns[] = 'translation_group_id';
        }
        if ($hasParentCol) {
            $columns[] = 'parent_post_id';
        }
        if ($hasPillarCol) {
            $columns[] = 'is_pillar';
        }
        if ($hasCategoryCol) {
            $columns[] = 'category_id';
        }

        $posts = BlogPost::published()
            ->orderByDesc('published_at')
            ->get($columns);

        $availableLocales = $hasLocaleCol
            ? $posts->pluck('locale')->filter()->unique()->values()->all()
            : ['en'];

        if (empty($availableLocales)) {
            $availableLocales = ['en'];
        }

        $availableLocales = array_values(array_intersect($this->localeService->activeLocales(), $availableLocales));
        if (empty($availableLocales)) {
            $availableLocales = ['en'];
        }

        $items = [];

        // Blog index only for locales with published posts
        $indexAlternates = $this->buildPathAlternates('/blog', $availableLocales);
        foreach ($availableLocales as $loc) {
            $items[] = [
                'loc' => $this->localeService->localizedPath('/blog', $loc),
                'lastmod' => $now,
                'changefreq' => 'daily',
                'priority' => $loc === 'en' ? '0.85' : '0.80',
                'alternates' => $indexAlternates,
            ];
        }

        // Blog categories ONLY for locales that actually have >= 1 published post in that category (excludes noindex empty categories)
        if (Schema::hasTable('blog_categories')) {
            BlogCategory::where('is_active', true)->get(['id', 'slug', 'updated_at'])->each(function ($cat) use (&$items, $posts, $availableLocales, $hasLocaleCol, $hasCategoryCol) {
                if ($hasCategoryCol) {
                    $catPosts = $posts->where('category_id', $cat->id);
                    if ($catPosts->isEmpty()) {
                        return;
                    }
                    $catLocales = $hasLocaleCol
                        ? $catPosts->map(fn ($p) => !empty($p->locale) ? (string) $p->locale : 'en')->unique()->values()->all()
                        : ['en'];
                    $catLocales = array_values(array_intersect($availableLocales, $catLocales));
                } else {
                    $catLocales = $availableLocales;
                }

                if (empty($catLocales)) {
                    return;
                }

                $path = "/blog/category/{$cat->slug}";
                $alternates = $this->buildPathAlternates($path, $catLocales);
                $lastmod = ($cat->updated_at ?? now())->toAtomString();

                foreach ($catLocales as $loc) {
                    $items[] = [
                        'loc' => $this->localeService->localizedPath($path, $loc),
                        'lastmod' => $lastmod,
                        'changefreq' => 'weekly',
                        'priority' => $loc === 'en' ? '0.70' : '0.65',
                        'alternates' => $alternates,
                    ];
                }
            });
        }

        // Group translations by translation_group_id and/or parent_post_id (matching BlogController::buildPostAlternates)
        $groups = [];
        if ($hasGroupCol) {
            foreach ($posts as $post) {
                if (!empty($post->translation_group_id)) {
                    $postLoc = ($hasLocaleCol && !empty($post->locale)) ? (string) $post->locale : 'en';
                    $groups[$post->translation_group_id][$postLoc] ??= $this->localeService->localizedPath("/blog/{$post->slug}", $postLoc);
                }
            }
        }

        $parentGroups = [];
        if ($hasParentCol) {
            foreach ($posts as $post) {
                $rootId = !empty($post->parent_post_id) ? (int) $post->parent_post_id : (int) $post->id;
                $postLoc = ($hasLocaleCol && !empty($post->locale)) ? (string) $post->locale : 'en';
                $parentGroups[$rootId][$postLoc] ??= $this->localeService->localizedPath("/blog/{$post->slug}", $postLoc);
            }
        }

        foreach ($posts as $post) {
            $postLoc = ($hasLocaleCol && !empty($post->locale)) ? (string) $post->locale : 'en';
            $locUrl = $this->localeService->localizedPath("/blog/{$post->slug}", $postLoc);
            $lastmod = ($post->updated_at ?? $post->published_at ?? now())->toAtomString();
            $priority = ($hasPillarCol && !empty($post->is_pillar)) ? '0.90' : '0.80';

            $alternates = [];
            if ($hasGroupCol && !empty($post->translation_group_id) && isset($groups[$post->translation_group_id])) {
                $alternates = array_merge($alternates, $groups[$post->translation_group_id]);
            }
            if ($hasParentCol) {
                $rootId = !empty($post->parent_post_id) ? (int) $post->parent_post_id : (int) $post->id;
                if (isset($parentGroups[$rootId]) && count($parentGroups[$rootId]) > 1) {
                    foreach ($parentGroups[$rootId] as $sibLoc => $sibUrl) {
                        $alternates[$sibLoc] ??= $sibUrl;
                    }
                }
            }
            $alternates[$postLoc] = $locUrl;
            $alternates['x-default'] = $alternates['en'] ?? $locUrl;

            $items[] = [
                'loc' => $locUrl,
                'lastmod' => $lastmod,
                'changefreq' => 'weekly',
                'priority' => $priority,
                'alternates' => $alternates,
            ];
        }

        return $items;
    }

    /**
     * @param  array<int, string>  $locales
     * @return array<string, string>
     */
    protected function buildPathAlternates(string $path, array $locales): array
    {
        $alternates = [];
        foreach ($locales as $locale) {
            $alternates[$locale] = $this->localeService->localizedPath($path, $locale);
        }
        $alternates['x-default'] = $alternates['en'] ?? $this->localeService->localizedPath($path, 'en');

        return $alternates;
    }

    protected function secondaryLocalePriority(string $primary): string
    {
        $val = max(0.2, (float) $primary - 0.05);

        return number_format($val, 2, '.', '');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function renderUrlSet(array $items): string
    {
        $urlBlocks = array_map(function (array $item): string {
            $loc = $this->escXml((string) $item['loc']);
            $lastmod = $this->escXml((string) $item['lastmod']);
            $changefreq = $this->escXml((string) $item['changefreq']);
            $priority = $this->escXml((string) $item['priority']);

            $altLines = '';
            if (!empty($item['alternates']) && is_array($item['alternates'])) {
                $links = [];
                foreach ($item['alternates'] as $hreflang => $href) {
                    $links[] = '    <xhtml:link rel="alternate" hreflang="' . $this->escXml((string) $hreflang) . '" href="' . $this->escXml((string) $href) . '"/>';
                }
                $altLines = "\n" . implode("\n", $links);
            }

            return "  <url>\n"
                . "    <loc>{$loc}</loc>\n"
                . "    <lastmod>{$lastmod}</lastmod>\n"
                . "    <changefreq>{$changefreq}</changefreq>\n"
                . "    <priority>{$priority}</priority>{$altLines}\n"
                . '  </url>';
        }, $items);

        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            . "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\"\n"
            . "        xmlns:xhtml=\"http://www.w3.org/1999/xhtml\">\n"
            . implode("\n", $urlBlocks) . "\n"
            . "</urlset>\n";
    }

    protected function escXml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    protected function safeLatestDate(string $table, string $column): ?Carbon
    {
        try {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
                return null;
            }
            $val = \Illuminate\Support\Facades\DB::table($table)->max($column);

            return $val ? Carbon::parse($val) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    protected function safeLatestBlogDate(): ?Carbon
    {
        try {
            if (!Schema::hasTable('blog_posts')) {
                return null;
            }
            $post = BlogPost::published()->orderByDesc('updated_at')->first(['updated_at', 'published_at']);

            return $post?->updated_at ?? $post?->published_at;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, Carbon|null>  $dates
     */
    protected function maxDate(array $dates): Carbon
    {
        $filtered = array_values(array_filter($dates));
        if (empty($filtered)) {
            return now();
        }

        usort($filtered, fn (Carbon $a, Carbon $b) => $b->getTimestamp() <=> $a->getTimestamp());

        return $filtered[0];
    }
}
