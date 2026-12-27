<?php

namespace App\Services\Seo;

use App\Http\Controllers\SeoController;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogVisualAsset;
use App\Models\FeedbackPost;
use App\Models\Link;
use App\Models\Page;
use App\Models\Seo404Log;
use App\Models\SeoAuditRun;
use App\Models\SeoRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class SeoAuditService
{
    public function __construct(
        protected SeoContentQualityService $quality,
        protected SeoTopicClusterService $clusters
    ) {}

    public function runAudit(string $triggerSource = 'cli', bool $autoRepair = true): SeoAuditRun
    {
        $startedAt = microtime(true);
        $issues = [];
        $autoFixedCount = 0;
        $pagesScanned = 0;

        // 1. Inspect public SEO routes & Blade templates for JSON-LD @context leakage
        $expectedRouteNames = [
            'home',
            'payout.rates',
            'seo.cpm-calculator',
            'seo.sitemap',
            'seo.robots',
            'seo.llms',
        ];
        foreach ($expectedRouteNames as $routeName) {
            $pagesScanned++;
            if (!Route::has($routeName)) {
                $issues[] = [
                    'target' => $routeName,
                    'dimension' => 'CRAWL',
                    'code' => 'MISSING_CORE_ROUTE',
                    'severity' => 'CRITICAL',
                    'message' => "Temel SEO rotası tanımlı değil: {$routeName}",
                    'fixed' => false,
                ];
            }
        }

        $viewsPath = resource_path('views');
        if (File::isDirectory($viewsPath)) {
            foreach (File::allFiles($viewsPath) as $file) {
                if (!str_ends_with($file->getFilename(), '.blade.php')) {
                    continue;
                }
                $pagesScanned++;
                $contents = File::get($file->getRealPath());
                if (preg_match('/["\']@context["\']|@context\s*=>/', $contents)) {
                    $relPath = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $file->getRealPath());
                    $issues[] = [
                        'target' => $relPath,
                        'dimension' => 'SCHEMA',
                        'code' => 'BLADE_AT_CONTEXT_LEAK_RISK',
                        'severity' => 'CRITICAL',
                        'message' => 'Blade şablonunda ham @context ifadesi tespit edildi (Laravel @context direktifi JSON-LD çıktısını bozabilir).',
                        'fixed' => false,
                    ];
                }
            }
        }

        // 2. Inspect published blog posts
        $hasClusterCol = Schema::hasTable('blog_posts') && Schema::hasColumn('blog_posts', 'cluster_key');
        $hasFaqCol = Schema::hasTable('blog_posts') && Schema::hasColumn('blog_posts', 'faq_json');
        $hasFocusCol = Schema::hasTable('blog_posts') && Schema::hasColumn('blog_posts', 'focus_keyword');

        $hasLocaleCol = Schema::hasTable('blog_posts') && Schema::hasColumn('blog_posts', 'locale');

        if (Schema::hasTable('blog_posts')) {
            $posts = BlogPost::published()->orderByDesc('published_at')->limit(200)->get();
            foreach ($posts as $post) {
                $pagesScanned++;
                $postLocale = ($hasLocaleCol && !empty($post->locale)) ? strtolower(trim((string) $post->locale)) : 'en';
                $url = ($postLocale !== '' && $postLocale !== 'en' ? "/{$postLocale}" : '') . '/blog/' . $post->slug;
                $metaDesc = (string) ($post->meta_tags['description'] ?? $post->excerpt ?? '');
                $metaCheck = $this->quality->validateMeta((string) $post->title, $metaDesc);

                if (!$metaCheck['ok']) {
                    $issues[] = [
                        'target' => $url,
                        'dimension' => 'META',
                        'code' => 'BLOG_META_SUBOPTIMAL',
                        'severity' => 'INFO',
                        'message' => implode(' ', $metaCheck['reasons']),
                        'fixed' => false,
                    ];
                }

                $contentHtml = (string) $post->content;
                $wordCount = $this->quality->countWords($contentHtml);

                if ($wordCount < 400) {
                    $issues[] = [
                        'target' => $url,
                        'dimension' => 'CONTENT',
                        'code' => 'BLOG_THIN_CONTENT',
                        'severity' => 'WARNING',
                        'message' => "Zayıf blog içeriği ({$wordCount} kelime < 400).",
                        'fixed' => false,
                    ];
                }

                if (preg_match('/<h1\b/i', $contentHtml)) {
                    $fixed = false;
                    if ($autoRepair) {
                        $nextHtml = preg_replace(['/<h1(\b[^>]*)>/i', '/<\/h1>/i'], ['<h2$1>', '</h2>'], $contentHtml);
                        if (is_string($nextHtml) && $nextHtml !== $contentHtml) {
                            $post->update(['content' => $nextHtml]);
                            $contentHtml = $nextHtml;
                            $fixed = true;
                            $autoFixedCount++;
                        }
                    }
                    $issues[] = [
                        'target' => $url,
                        'dimension' => 'CONTENT',
                        'code' => 'DUPLICATE_H1_IN_BODY',
                        'severity' => 'WARNING',
                        'message' => 'Makale gövdesinde ek <h1> etiketi tespit edildi.',
                        'fixed' => $fixed,
                    ];
                }

                $brokenLinks = $this->quality->findBrokenInternalLinks($contentHtml);
                if (!empty($brokenLinks)) {
                    $fixed = false;
                    if ($autoRepair) {
                        $sanitized = $this->quality->sanitizeInternalLinks($contentHtml);
                        if ($sanitized['html'] !== $contentHtml) {
                            $post->update(['content' => $sanitized['html']]);
                            $contentHtml = $sanitized['html'];
                            $fixed = true;
                            $autoFixedCount++;
                        }
                    }
                    $issues[] = [
                        'target' => $url,
                        'dimension' => 'CRAWL',
                        'code' => 'BROKEN_INTERNAL_LINK',
                        'severity' => 'WARNING',
                        'message' => 'Kırık iç bağlantılar: ' . implode(', ', array_slice($brokenLinks, 0, 5)),
                        'fixed' => $fixed,
                    ];
                }

                $feat = (string) $post->featured_image;
                if ($feat === '') {
                    $fixed = false;
                    if ($autoRepair && file_exists(public_path('images/blog-assets/mrshort-dashboard.png'))) {
                        $post->update(['featured_image' => '/images/blog-assets/mrshort-dashboard.png']);
                        $fixed = true;
                        $autoFixedCount++;
                    }
                    $issues[] = [
                        'target' => $url,
                        'dimension' => 'MEDIA',
                        'code' => 'MISSING_FEATURED_IMAGE',
                        'severity' => 'WARNING',
                        'message' => 'Yazıda öne çıkan görsel tanımlı değil.',
                        'fixed' => $fixed,
                    ];
                } elseif (str_ends_with(strtolower($feat), '.svg')) {
                    $fixed = false;
                    $pngRel = ltrim((string) preg_replace('/\.svg$/i', '.png', $feat), '/');
                    if ($autoRepair && $pngRel !== '' && file_exists(public_path($pngRel))) {
                        $post->update(['featured_image' => '/' . $pngRel]);
                        $fixed = true;
                        $autoFixedCount++;
                    }
                    $issues[] = [
                        'target' => $url,
                        'dimension' => 'MEDIA',
                        'code' => 'SVG_FEATURED_IMAGE',
                        'severity' => 'WARNING',
                        'message' => "Sosyal medya/OG için uygun olmayan SVG kapak görseli: {$feat}",
                        'fixed' => $fixed,
                    ];
                }

                if ($hasClusterCol && empty($post->cluster_key)) {
                    $fixed = false;
                    if ($autoRepair) {
                        $assignedCluster = $this->clusters->classifyCluster(
                            ($hasFocusCol ? (string) $post->focus_keyword : '') . ' ' . $post->title
                        );
                        $post->update(['cluster_key' => $assignedCluster]);
                        $this->clusters->weaveClusterInternalLinks($post);
                        $fixed = true;
                        $autoFixedCount++;
                    }
                    $issues[] = [
                        'target' => $url,
                        'dimension' => 'CONTENT',
                        'code' => 'MISSING_CLUSTER_ASSIGNMENT',
                        'severity' => 'INFO',
                        'message' => 'Yazı henüz bir konu kümesine (cluster_key) bağlanmamış.',
                        'fixed' => $fixed,
                    ];
                }

                if ($hasFaqCol && empty($post->faq_json)) {
                    $fixed = false;
                    if ($autoRepair) {
                        $extractedFaqs = $this->quality->extractFaqsFromHtml($contentHtml);
                        if (!empty($extractedFaqs)) {
                            $post->update(['faq_json' => $extractedFaqs]);
                            $fixed = true;
                            $autoFixedCount++;
                        }
                    }
                    $issues[] = [
                        'target' => $url,
                        'dimension' => 'SCHEMA',
                        'code' => 'MISSING_BLOG_FAQ_SCHEMA',
                        'severity' => 'INFO',
                        'message' => 'FAQPage JSON-LD zengin sonucu için faq_json verisi eksik.',
                        'fixed' => $fixed,
                    ];
                }

                if ($autoRepair && Schema::hasColumn('blog_posts', 'topic_key') && empty($post->topic_key)) {
                    $post->update([
                        'topic_key' => Str::limit(Str::slug((string) ($post->slug ?: $post->title)), 180, ''),
                    ]);
                }
            }
        }

        // 3. Check visual assets for legacy .svg paths
        if (Schema::hasTable('blog_visual_assets')) {
            $svgAssets = BlogVisualAsset::where('image_path', 'like', '%.svg')->get();
            foreach ($svgAssets as $asset) {
                $pngRel = ltrim((string) preg_replace('/\.svg$/i', '.png', (string) $asset->image_path), '/');
                $fixed = false;
                if ($autoRepair && $pngRel !== '' && file_exists(public_path($pngRel))) {
                    $asset->update(['image_path' => '/' . $pngRel]);
                    $fixed = true;
                    $autoFixedCount++;
                }
                $issues[] = [
                    'target' => '/admin/blog-visual-assets',
                    'dimension' => 'MEDIA',
                    'code' => 'SVG_VISUAL_ASSET',
                    'severity' => 'WARNING',
                    'message' => "Görsel varlığı SVG kullanıyor: {$asset->key}",
                    'fixed' => $fixed,
                ];
            }
        }

        // 4. Inspect unresolved 404 logs & auto-create safe 301 redirects for unambiguous paths
        if (Schema::hasTable('seo_404_logs')) {
            $open404s = Seo404Log::where('is_resolved', false)
                ->orderByDesc('hits')
                ->limit(40)
                ->get();

            foreach ($open404s as $nf) {
                $fromPath = '/' . ltrim((string) $nf->path, '/');
                $nowResolves = $this->doesPathNowResolve($fromPath);
                $suggestedTarget = $nowResolves ? null : $this->resolveSafeRedirectTarget($fromPath);
                $fixed = false;

                if ($autoRepair && $nowResolves) {
                    $nf->update(['is_resolved' => true]);
                    Cache::forget('admin_nav_unresolved_404');
                    $fixed = true;
                    $autoFixedCount++;
                } elseif ($autoRepair
                    && $suggestedTarget !== null
                    && Schema::hasTable('seo_redirects')
                    && $this->isSafeAutoRedirectSource($fromPath)) {
                    SeoRedirect::updateOrCreate(
                        ['from_path' => $fromPath],
                        [
                            'to_url' => $suggestedTarget,
                            'status_code' => 301,
                            'is_active' => true,
                            'notes' => 'SeoAuditService tarafından güvenli otomatik 301 yönlendirme',
                        ]
                    );
                    Cache::forget('seo_active_redirects_map');
                    $nf->update(['is_resolved' => true]);
                    Cache::forget('admin_nav_unresolved_404');
                    $fixed = true;
                    $autoFixedCount++;
                }

                $issues[] = [
                    'target' => $nf->path,
                    'dimension' => 'CRAWL',
                    'code' => 'UNRESOLVED_404',
                    'severity' => $nf->hits >= 5 ? 'CRITICAL' : 'WARNING',
                    'message' => $nowResolves
                        ? "{$nf->hits} kez 404 almıştı ancak yol artık 200/301 çözümleniyor (otomatik kapatıldı)."
                        : ($suggestedTarget
                            ? "{$nf->hits} kez 404 aldı -> önerilen 301 hedefi: {$suggestedTarget}"
                            : "{$nf->hits} kez 404 hatası aldı."),
                    'fixed' => $fixed,
                ];
            }
        }

        // 5. Check redirect chains
        if (Schema::hasTable('seo_redirects')) {
            $redirects = SeoRedirect::where('is_active', true)->get(['from_path', 'to_url']);
            $fromSet = $redirects->pluck('from_path')->flip();
            foreach ($redirects as $redir) {
                $toPath = '/' . ltrim((string) parse_url((string) $redir->to_url, PHP_URL_PATH), '/');
                if ($fromSet->has($toPath) && $toPath !== $redir->from_path) {
                    $issues[] = [
                        'target' => $redir->from_path,
                        'dimension' => 'CRAWL',
                        'code' => 'REDIRECT_CHAIN',
                        'severity' => 'WARNING',
                        'message' => "Yönlendirme zinciri tespit edildi: {$redir->from_path} -> {$redir->to_url}",
                        'fixed' => false,
                    ];
                }
            }
        }

        if ($autoFixedCount > 0) {
            SeoSitemapService::forgetCaches();
        }

        // 6. Compute weighted 0-100 health score across 6 dimensions
        $openIssues = array_values(array_filter($issues, fn (array $i) => empty($i['fixed'])));
        $scores = [
            'meta' => $this->dimensionScore($openIssues, 'META', 20, $pagesScanned),
            'content' => $this->dimensionScore($openIssues, 'CONTENT', 20, $pagesScanned),
            'media' => $this->dimensionScore($openIssues, 'MEDIA', 15, $pagesScanned),
            'schema' => $this->dimensionScore($openIssues, 'SCHEMA', 15, $pagesScanned),
            'crawl' => $this->dimensionScore($openIssues, 'CRAWL', 15, $pagesScanned),
            'compliance' => $this->dimensionScore($openIssues, 'COMPLIANCE', 15, $pagesScanned),
        ];

        $overallScore = array_sum($scores);
        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        if (!Schema::hasTable('seo_audit_runs')) {
            return new SeoAuditRun([
                'trigger_source' => $triggerSource,
                'pages_scanned' => $pagesScanned,
                'overall_score' => $overallScore,
                'scores' => $scores,
                'open_issues_count' => count($openIssues),
                'auto_fixed_count' => $autoFixedCount,
                'issues' => array_slice($issues, 0, 120),
                'duration_ms' => $durationMs,
            ]);
        }

        return SeoAuditRun::create([
            'trigger_source' => $triggerSource,
            'pages_scanned' => $pagesScanned,
            'overall_score' => $overallScore,
            'scores' => $scores,
            'open_issues_count' => count($openIssues),
            'auto_fixed_count' => $autoFixedCount,
            'issues' => array_slice($issues, 0, 120),
            'duration_ms' => $durationMs,
        ]);
    }

    /**
     * Non-mutating check whether a previously logged 404 path now resolves via an active SeoRedirect
     * or an explicit live route + underlying model (never calling app()->handle() so Livewire requests stay intact).
     */
    public function doesPathNowResolve(string $path): bool
    {
        $normalized = '/' . trim((string) parse_url($path, PHP_URL_PATH), '/');

        if (Schema::hasTable('seo_redirects') && SeoRedirect::where('from_path', $normalized)->where('is_active', true)->exists()) {
            return true;
        }

        try {
            $matched = Route::getRoutes()->match(Request::create($normalized, 'GET'));
            $routeName = (string) ($matched->getName() ?? '');

            if ($routeName === 'shortlink.redirect') {
                $code = trim($normalized, '/');

                return $code !== '' && Schema::hasTable('links') && Link::where('code', $code)->exists();
            }

            $baseRoute = str_starts_with($routeName, 'localized.') ? substr($routeName, 10) : $routeName;

            if ($baseRoute === 'seo.comparison') {
                $comp = strtolower((string) $matched->parameter('competitor', ''));
                $validCompetitors = array_merge(SeoController::COMPETITOR_SLUGS, ['shrinkme', 'ouo', 'exe', 'cuty', 'adfly']);

                return in_array($comp, $validCompetitors, true);
            }

            if ($baseRoute === 'seo.monetize') {
                $channel = strtolower((string) $matched->parameter('channel', ''));

                return in_array($channel, SeoController::MONETIZE_SLUGS, true);
            }

            if ($baseRoute === 'blog.category') {
                $slug = (string) $matched->parameter('slug', '');

                return $slug !== '' && Schema::hasTable('blog_categories') && BlogCategory::where('slug', $slug)->where('is_active', true)->exists();
            }

            if ($baseRoute === 'blog.show') {
                $slug = (string) $matched->parameter('slug', '');

                return $slug !== '' && Schema::hasTable('blog_posts') && BlogPost::published()->where('slug', $slug)->exists();
            }

            if ($baseRoute === 'page.show') {
                $slug = (string) $matched->parameter('slug', '');

                return $slug !== '' && Schema::hasTable('pages') && Page::where('slug', $slug)->exists();
            }

            if ($baseRoute === 'feedback.show') {
                $slug = (string) $matched->parameter('slug', '');

                return $slug !== '' && Schema::hasTable('feedback_posts') && FeedbackPost::where('slug', $slug)->exists();
            }

            if ($baseRoute === 'seo.indexnow.root') {
                $keyParam = (string) $matched->parameter('indexnowKey', '');
                $activeKey = app(IndexNowService::class)->getKey();

                return $activeKey !== '' && hash_equals($activeKey, $keyParam);
            }

            return true;
        } catch (HttpExceptionInterface) {
            return false;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Suggest a safe 301 destination only for unambiguous non-shortlink legacy paths
     * (never shadowing unreserved single-segment shortlinks or active registered routes).
     */
    public function resolveSafeRedirectTarget(string $path): ?string
    {
        $normalized = '/' . trim((string) parse_url($path, PHP_URL_PATH), '/');
        $lower = strtolower($normalized);

        if (!$this->isSafeAutoRedirectSource($normalized)) {
            return null;
        }

        // Only legacy .html / .php static paths that cannot be single-segment shortlinks
        $safeLegacyMap = [
            '/index.html' => '/',
            '/index.php' => '/',
            '/payout-rates.html' => '/payout-rates',
            '/cpm-calculator.html' => '/cpm-calculator',
            '/faq.html' => '/faq',
            '/payment-proof.html' => '/payment-proof',
            '/advertising-rates.html' => '/advertising-rates',
        ];

        if (isset($safeLegacyMap[$lower])) {
            return $safeLegacyMap[$lower];
        }

        // Legacy .html blog suffix matching a published post
        if (str_starts_with($lower, '/blog/') && str_ends_with($lower, '.html') && Schema::hasTable('blog_posts')) {
            $slug = substr($lower, 6, -5);
            if ($slug !== '' && BlogPost::published()->where('slug', $slug)->exists()) {
                return '/blog/' . $slug;
            }
        }

        return null;
    }

    /**
     * Guard against auto-redirecting active registered routes or any shortlink-eligible/existing code.
     */
    public function isSafeAutoRedirectSource(string $path): bool
    {
        $normalized = '/' . trim((string) parse_url($path, PHP_URL_PATH), '/');
        $trimmed = trim($normalized, '/');

        if ($trimmed === '') {
            return false;
        }

        // Never shadow single-segment shortlink-eligible paths or existing shortlink codes
        if (!str_contains($trimmed, '/')) {
            if (preg_match('/^[A-Za-z0-9_-]{3,32}$/', $trimmed)) {
                if (!Link::isReservedCode($trimmed)) {
                    return false;
                }
                if (Schema::hasTable('links') && Link::where('code', $trimmed)->exists()) {
                    return false;
                }
            }
        }

        // Never shadow any live registered GET route (excluding the /{code} catch-all itself)
        try {
            $matched = Route::getRoutes()->match(Request::create($normalized, 'GET'));
            if ($matched->getName() !== 'shortlink.redirect') {
                return false;
            }
        } catch (HttpExceptionInterface) {
            // 404/405 means no explicit route owns this path
        } catch (\Throwable) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<int, array<string, mixed>>  $openIssues
     */
    protected function dimensionScore(array $openIssues, string $dimension, int $maxPts, int $pagesScanned): int
    {
        $dimIssues = array_filter($openIssues, fn (array $i) => ($i['dimension'] ?? '') === $dimension);
        if (empty($dimIssues)) {
            return $maxPts;
        }

        $crit = count(array_filter($dimIssues, fn (array $i) => ($i['severity'] ?? '') === 'CRITICAL'));
        $warn = count(array_filter($dimIssues, fn (array $i) => ($i['severity'] ?? '') === 'WARNING'));
        $info = count(array_filter($dimIssues, fn (array $i) => ($i['severity'] ?? '') === 'INFO'));

        $normFactor = max(1.0, $pagesScanned / 25.0);
        $penalty = ($crit * 4.0 + $warn * 1.5 + $info * 0.4) / $normFactor;

        return max(0, (int) round($maxPts - min($maxPts, $penalty)));
    }
}
