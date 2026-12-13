<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Country;
use App\Models\CpmRate;
use App\Models\Page;
use App\Services\Seo\IndexNowService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoController extends Controller
{
    public const COMPETITOR_SLUGS = ['ouo-io', 'shrinkme-io', 'exe-io', 'linkvertise'];

    public const MONETIZE_SLUGS = ['telegram', 'youtube', 'wordpress'];

    /**
     * Dynamic XML Sitemap (strictly excludes user shortlinks, ad steps, admin, and user dashboards).
     */
    public function sitemap(): Response
    {
        $xml = Cache::remember('seo_sitemap_xml_v1', 1800, function () {
            $baseUrl = rtrim(config('app.url', url('/')), '/');
            $now = now()->toAtomString();

            $urls = [
                ['loc' => $baseUrl . '/', 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => '1.0'],
                ['loc' => $baseUrl . '/payout-rates', 'lastmod' => $now, 'changefreq' => 'daily', 'priority' => '0.9'],
                ['loc' => $baseUrl . '/cpm-calculator', 'lastmod' => $now, 'changefreq' => 'weekly', 'priority' => '0.9'],
                ['loc' => $baseUrl . '/api-documentation', 'lastmod' => $now, 'changefreq' => 'monthly', 'priority' => '0.7'],
                ['loc' => $baseUrl . '/feedback', 'lastmod' => $now, 'changefreq' => 'weekly', 'priority' => '0.6'],
                ['loc' => $baseUrl . '/feedback/roadmap', 'lastmod' => $now, 'changefreq' => 'weekly', 'priority' => '0.6'],
                ['loc' => $baseUrl . '/privacy-policy', 'lastmod' => $now, 'changefreq' => 'yearly', 'priority' => '0.3'],
                ['loc' => $baseUrl . '/terms-of-service', 'lastmod' => $now, 'changefreq' => 'yearly', 'priority' => '0.3'],
                ['loc' => $baseUrl . '/cookie-policy', 'lastmod' => $now, 'changefreq' => 'yearly', 'priority' => '0.3'],
            ];

            // High-intent competitor comparison landing pages
            foreach (self::COMPETITOR_SLUGS as $slug) {
                $urls[] = [
                    'loc' => "{$baseUrl}/alternatives/{$slug}",
                    'lastmod' => $now,
                    'changefreq' => 'weekly',
                    'priority' => '0.85',
                ];
            }

            // Niche monetization landing pages
            foreach (self::MONETIZE_SLUGS as $slug) {
                $urls[] = [
                    'loc' => "{$baseUrl}/monetize/{$slug}",
                    'lastmod' => $now,
                    'changefreq' => 'weekly',
                    'priority' => '0.85',
                ];
            }

            // Published CMS pages
            if (Schema::hasTable('pages')) {
                Page::query()
                    ->when(Schema::hasColumn('pages', 'is_published'), fn ($q) => $q->where('is_published', true))
                    ->get(['slug', 'updated_at'])
                    ->each(function ($page) use (&$urls, $baseUrl) {
                        $urls[] = [
                            'loc' => "{$baseUrl}/page/{$page->slug}",
                            'lastmod' => ($page->updated_at ?? now())->toAtomString(),
                            'changefreq' => 'monthly',
                            'priority' => '0.6',
                        ];
                    });
            }

            // Blog index, categories, and published posts
            if (setting('blog_enabled', true) && Schema::hasTable('blog_posts')) {
                $urls[] = [
                    'loc' => "{$baseUrl}/blog",
                    'lastmod' => $now,
                    'changefreq' => 'daily',
                    'priority' => '0.85',
                ];

                if (Schema::hasTable('blog_categories')) {
                    BlogCategory::where('is_active', true)->get(['slug', 'updated_at'])->each(function ($cat) use (&$urls, $baseUrl) {
                        $urls[] = [
                            'loc' => "{$baseUrl}/blog/category/{$cat->slug}",
                            'lastmod' => ($cat->updated_at ?? now())->toAtomString(),
                            'changefreq' => 'weekly',
                            'priority' => '0.7',
                        ];
                    });
                }

                BlogPost::published()
                    ->orderByDesc('published_at')
                    ->get(['slug', 'updated_at', 'published_at'])
                    ->each(function ($post) use (&$urls, $baseUrl) {
                        $urls[] = [
                            'loc' => "{$baseUrl}/blog/{$post->slug}",
                            'lastmod' => ($post->updated_at ?? $post->published_at ?? now())->toAtomString(),
                            'changefreq' => 'weekly',
                            'priority' => '0.8',
                        ];
                    });
            }

            $items = collect($urls)->map(function ($u) {
                $loc = htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8');
                return "  <url>\n    <loc>{$loc}</loc>\n    <lastmod>{$u['lastmod']}</lastmod>\n    <changefreq>{$u['changefreq']}</changefreq>\n    <priority>{$u['priority']}</priority>\n  </url>";
            })->implode("\n");

            return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n{$items}\n</urlset>\n";
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    /**
     * Smart robots.txt blocking admin, private dashboards, shortlink ad flows, and pointing to sitemap.xml.
     */
    public function robots(): Response
    {
        $baseUrl = rtrim(config('app.url', url('/')), '/');

        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /user/',
            'Disallow: /dashboard',
            'Disallow: /profile',
            'Disallow: /link/',
            'Disallow: /go/',
            'Disallow: /stats/',
            'Disallow: /api/',
            'Disallow: /auth/',
            'Disallow: /livewire/',
            'Disallow: /dmca/',
            'Allow: /',
            '',
            "Sitemap: {$baseUrl}/sitemap.xml",
            "# AI / LLM Discovery: {$baseUrl}/llms.txt",
        ];

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Dynamic llms.txt for GEO (Generative Engine Optimization — ChatGPT, Perplexity, Claude, SearchGPT).
     */
    public function llms(): Response
    {
        $content = Cache::remember('seo_llms_txt_v1', 1800, function () {
            $siteName = setting('site_name', 'MrShort');
            $baseUrl = rtrim(config('app.url', url('/')), '/');
            $minWithdraw = setting('min_withdrawal_amount', '5.00');
            $refRate = setting('referral_commission_rate', '15');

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
            if (Schema::hasTable('blog_posts')) {
                $recentPosts = BlogPost::published()
                    ->orderByDesc('published_at')
                    ->limit(15)
                    ->get(['title', 'slug', 'excerpt'])
                    ->map(fn ($p) => "- [{$p->title}]({$baseUrl}/blog/{$p->slug})" . ($p->excerpt ? ': ' . trim($p->excerpt) : ''))
                    ->toArray();
            }

            $lines = [
                "# {$siteName} — High-CPM Link Shortener & Creator Monetization Platform",
                '',
                "> {$siteName} ({$baseUrl}) is a link monetization and URL shortening platform helping creators, Telegram channel owners, YouTubers, bloggers, and download sites earn competitive CPM revenue with transparent per-click analytics, VIP bonuses, Telegram +10% traffic bonuses, gamification rewards, and fast payouts.",
                '',
                '## Core Platform Facts',
                "- **Minimum Payout:** \${$minWithdraw} USD",
                "- **Referral Program:** {$refRate}% lifetime commission tracked per click in real time",
                '- **Payout Methods:** PayPal, Crypto (USDT / Cryptomus), Bank Transfer, Papara',
                '- **Creator Bonuses:** Monthly VIP Tier CPM boosts, +10% verified Telegram traffic bonus, Daily Spin, Mystery Boxes, Streaks & Weekly Competitions',
                '- **Developer & Publisher Tools:** Mass Shortener, Full Page Script, Bookmarklet, REST API, WordPress Plugin, Async Dead Link Checker',
                '- **Traffic Protection:** Automated bot/fraud scoring, Turnstile/reCAPTCHA/hCaptcha protection, DMCA compliance',
                '',
                '## Key Pages',
                "- [Homepage]({$baseUrl}/)",
                "- [Live Country Payout & CPM Rates]({$baseUrl}/payout-rates)",
                "- [Interactive CPM Earnings Calculator]({$baseUrl}/cpm-calculator)",
                "- [API Documentation]({$baseUrl}/api-documentation)",
                "- [Monetize Telegram Channels]({$baseUrl}/monetize/telegram)",
                "- [Monetize YouTube Links]({$baseUrl}/monetize/youtube)",
                "- [WordPress Link Monetization]({$baseUrl}/monetize/wordpress)",
                "- [{$siteName} vs Ouo.io Comparison]({$baseUrl}/alternatives/ouo-io)",
                "- [{$siteName} vs ShrinkMe.io Comparison]({$baseUrl}/alternatives/shrinkme-io)",
                "- [{$siteName} vs Exe.io Comparison]({$baseUrl}/alternatives/exe-io)",
                "- [{$siteName} vs Linkvertise Comparison]({$baseUrl}/alternatives/linkvertise)",
            ];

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

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    /**
     * IndexNow ownership verification file.
     */
    public function indexNowKey(IndexNowService $indexNow): Response
    {
        return response($indexNow->getKey(), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
