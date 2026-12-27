<?php

namespace App\Http\Controllers;

use App\Services\Seo\IndexNowService;
use App\Services\Seo\SeoSitemapService;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public const COMPETITOR_SLUGS = [
        'ouo-io',
        'shrinkme-io',
        'exe-io',
        'cuty-io',
        'shrinkearn',
        'linkvertise',
        'adf-ly',
    ];

    public const MONETIZE_SLUGS = [
        'telegram',
        'youtube',
        'wordpress',
        'discord',
        'whatsapp',
        'tiktok',
        'file-sharing',
    ];

    public function __construct(
        protected SeoSitemapService $sitemapService
    ) {}

    /**
     * Modular XML Sitemap Index (/sitemap.xml).
     */
    public function sitemap(): Response
    {
        return response($this->sitemapService->buildIndexXml(), 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    /**
     * Modular Sitemap Segment (/sitemaps/{segment}.xml).
     */
    public function sitemapSegment(string $segment): Response
    {
        $xml = $this->sitemapService->buildSegmentXml($segment);
        if ($xml === null) {
            abort(404);
        }

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    /**
     * Dedicated Google Image Sitemap (/image-sitemap.xml).
     */
    public function imageSitemap(): Response
    {
        return response($this->sitemapService->buildImageSitemapXml(), 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Smart robots.txt with AI Search / SEO bot allowances, scraper blocks, and private route disallows.
     */
    public function robots(): Response
    {
        $baseUrl = rtrim((string) config('app.url', url('/')), '/');

        $privateDisallow = [
            'Disallow: /admin',
            'Disallow: /admin/',
            'Disallow: /user/',
            'Disallow: /dashboard',
            'Disallow: /profile',
            'Disallow: /link/',
            'Disallow: /go/',
            'Disallow: /stats/',
            'Disallow: /api/',
            'Disallow: /auth/',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /livewire/',
            'Disallow: /dmca',
            'Disallow: /dmca/',
        ];

        $aiAndSeoBots = [
            'OAI-SearchBot',
            'ChatGPT-User',
            'GPTBot',
            'ClaudeBot',
            'anthropic-ai',
            'PerplexityBot',
            'Google-Extended',
            'Applebot-Extended',
            'Meta-ExternalAgent',
            'SemrushBot',
            'AhrefsBot',
            'DataForSeoBot',
        ];

        $junkScrapers = [
            'Bytespider',
            'PetalBot',
            'DotBot',
            'MJ12bot',
            'BLEXBot',
        ];

        $lines = [];

        // Allow AI search & reputable SEO crawlers
        foreach ($aiAndSeoBots as $bot) {
            $lines[] = "User-agent: {$bot}";
        }
        $lines[] = 'Allow: /';
        foreach ($privateDisallow as $rule) {
            $lines[] = $rule;
        }
        $lines[] = '';

        // Block aggressive spam/junk scrapers
        foreach ($junkScrapers as $bot) {
            $lines[] = "User-agent: {$bot}";
        }
        $lines[] = 'Disallow: /';
        $lines[] = '';

        // Default wildcard crawler rules
        $lines[] = 'User-agent: *';
        $lines[] = 'Allow: /';
        foreach ($privateDisallow as $rule) {
            $lines[] = $rule;
        }
        $lines[] = '';
        $lines[] = "Sitemap: {$baseUrl}/sitemap.xml";
        $lines[] = "Sitemap: {$baseUrl}/image-sitemap.xml";
        $lines[] = "# AI / LLM Discovery: {$baseUrl}/llms.txt";
        $lines[] = "# Full LLM Knowledge Base: {$baseUrl}/llms-full.txt";

        return response(implode("\n", $lines) . "\n", 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Dynamic llms.txt for GEO (ChatGPT, Perplexity, Claude, SearchGPT).
     */
    public function llms(): Response
    {
        return response($this->sitemapService->buildLlmsTxt(), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    /**
     * Detailed llms-full.txt knowledge base for AI engines.
     */
    public function llmsFull(): Response
    {
        return response($this->sitemapService->buildLlmsFullTxt(), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=1800',
        ]);
    }

    /**
     * IndexNow ownership verification file (/indexnow-key.txt).
     */
    public function indexNowKey(IndexNowService $indexNow): Response
    {
        return response($indexNow->getKey(), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Root IndexNow ownership verification file (/{indexnowKey}.txt).
     */
    public function indexNowRootKey(string $indexnowKey, IndexNowService $indexNow): Response
    {
        $activeKey = $indexNow->getKey();
        if ($activeKey === '' || !hash_equals($activeKey, $indexnowKey)) {
            abort(404);
        }

        return response($activeKey, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
