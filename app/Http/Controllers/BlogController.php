<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Services\Seo\SeoLocaleService;
use App\Services\Seo\SeoSchemaBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function __construct(
        protected SeoLocaleService $localeService,
        protected SeoSchemaBuilder $schemaBuilder
    ) {}

    /**
     * Display blog listing page with multilingual fallback & SEO metadata.
     */
    public function index(Request $request): View
    {
        if (!setting('blog_enabled', true)) {
            abort(404);
        }

        $currentLocale = $this->localeService->currentLocale();
        $hasLocaleCol = Schema::hasColumn('blog_posts', 'locale');
        $perPage = (int) setting('blog_posts_per_page', 10);

        $availableLocales = $this->getAvailableBlogLocales($hasLocaleCol);

        $isFallback = false;
        $queryLocale = $currentLocale;

        if ($currentLocale !== 'en') {
            $localizedExists = $hasLocaleCol && BlogPost::published()->where('locale', $currentLocale)->exists();
            if (!$localizedExists) {
                $isFallback = true;
                $queryLocale = 'en';
            }
        }

        $baseQuery = BlogPost::published()
            ->when($hasLocaleCol, fn ($q) => $q->where('locale', $queryLocale));

        $totalPublishedCount = (clone $baseQuery)->count();

        $query = (clone $baseQuery)
            ->with(['category', 'author'])
            ->orderByDesc('published_at');

        if ($request->filled('category')) {
            $category = BlogCategory::where('slug', $request->category)->first();
            if ($category) {
                $query->where('category_id', $category->id);
            }
        }

        if ($request->filled('search')) {
            $search = (string) $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        $posts = $query->paginate($perPage)->withQueryString();

        $categories = BlogCategory::where('is_active', true)
            ->withCount(['posts' => fn ($q) => $q->published()->when($hasLocaleCol, fn ($lq) => $lq->where('locale', $queryLocale))])
            ->orderBy('order')
            ->get();

        $featuredPosts = (clone $baseQuery)
            ->featured()
            ->with(['category', 'author'])
            ->take(3)
            ->get();

        $canonicalUrl = $isFallback
            ? route('blog.index')
            : $this->localeService->localizedUrl('blog.index');

        $robotsContent = $isFallback ? 'noindex, follow' : null;
        $alternates = $this->localeService->alternatesForCurrentRoute('blog.index', [], $availableLocales);

        $schemas = [
            $this->schemaBuilder->breadcrumb([
                ['name' => \Illuminate\Support\Facades\Lang::has('seo.nav.home') ? __('seo.nav.home') : 'Home', 'url' => $this->localeService->localizedUrl('home')],
                ['name' => __('seo.nav.blog'), 'url' => $canonicalUrl],
            ]),
        ];

        return view('blog.index', compact(
            'posts',
            'categories',
            'featuredPosts',
            'totalPublishedCount',
            'isFallback',
            'canonicalUrl',
            'robotsContent',
            'alternates',
            'schemas'
        ));
    }

    /**
     * Display a single blog post with §5.3 locale resolution, 301 fallback, ToC, cluster guides & JSON-LD.
     */
    public function show(Request $request): View|RedirectResponse
    {
        if (!setting('blog_enabled', true)) {
            abort(404);
        }

        $slug = (string) $request->route('slug', '');
        $currentLocale = $this->localeService->currentLocale();
        $hasLocaleCol = Schema::hasColumn('blog_posts', 'locale');

        if ($currentLocale !== 'en') {
            $post = $hasLocaleCol
                ? BlogPost::published()->where('locale', $currentLocale)->where('slug', $slug)->with(['category', 'author'])->first()
                : null;

            if (!$post) {
                $otherPost = BlogPost::published()->where('slug', $slug)->first();

                if ($otherPost) {
                    $translatedSibling = $this->findTranslatedSibling($otherPost, $currentLocale, $hasLocaleCol);
                    if ($translatedSibling) {
                        return redirect()->to($this->localeService->localizedUrl('blog.show', ['slug' => $translatedSibling->slug], $currentLocale), 301);
                    }

                    $otherLocale = ($hasLocaleCol && !empty($otherPost->locale)) ? (string) $otherPost->locale : 'en';

                    return redirect()->to($this->localeService->localizedUrl('blog.show', ['slug' => $otherPost->slug], $otherLocale), 301);
                }

                abort(404);
            }
        } else {
            $post = BlogPost::published()
                ->when($hasLocaleCol, fn ($q) => $q->where(function ($sub) {
                    $sub->where('locale', 'en')->orWhereNull('locale')->orWhere('locale', '');
                }))
                ->where('slug', $slug)
                ->with(['category', 'author'])
                ->first();

            if (!$post) {
                $otherPost = $hasLocaleCol
                    ? BlogPost::published()->where('slug', $slug)->first()
                    : null;

                if ($otherPost) {
                    $enSibling = $this->findTranslatedSibling($otherPost, 'en', $hasLocaleCol);
                    if ($enSibling) {
                        return redirect()->to(route('blog.show', $enSibling->slug), 301);
                    }

                    $otherLocale = !empty($otherPost->locale) ? (string) $otherPost->locale : 'en';
                    if ($otherLocale !== 'en') {
                        return redirect()->to($this->localeService->localizedUrl('blog.show', ['slug' => $otherPost->slug], $otherLocale), 301);
                    }
                }

                abort(404);
            }
        }

        // Throttle view count increment once per session
        $viewedSessionKey = "viewed_blog_{$post->id}";
        if (!session()->has($viewedSessionKey)) {
            $post->recordView();
            session()->put($viewedSessionKey, true);
        }

        $postLocale = ($hasLocaleCol && !empty($post->locale)) ? (string) $post->locale : 'en';

        // Extract Table of Contents & inject heading anchors
        [$processedContent, $tocItems] = $this->extractTableOfContents((string) $post->content);

        // Cluster-aware "Related Guides"
        $hasClusterCol = Schema::hasColumn('blog_posts', 'cluster_key');
        $relatedQuery = BlogPost::published()
            ->where('id', '!=', $post->id)
            ->when($hasLocaleCol, fn ($q) => $q->where('locale', $postLocale));

        $clusterMatches = collect();
        if ($hasClusterCol && !empty($post->cluster_key)) {
            $clusterMatches = (clone $relatedQuery)
                ->where('cluster_key', $post->cluster_key)
                ->orderByDesc('published_at')
                ->limit(3)
                ->get();
        }

        if ($clusterMatches->count() < 3) {
            $needed = 3 - $clusterMatches->count();
            $excludeIds = $clusterMatches->pluck('id')->push($post->id)->all();
            $categoryMatches = BlogPost::published()
                ->whereNotIn('id', $excludeIds)
                ->when($hasLocaleCol, fn ($q) => $q->where('locale', $postLocale))
                ->when($post->category_id, fn ($q) => $q->where('category_id', $post->category_id))
                ->orderByDesc('published_at')
                ->limit($needed)
                ->get();

            $relatedPosts = $clusterMatches->concat($categoryMatches);
        } else {
            $relatedPosts = $clusterMatches;
        }

        // Strict hreflang alternates ONLY for published translations
        $alternates = $this->buildPostAlternates($post, $postLocale, $hasLocaleCol);

        $canonicalUrl = $this->localeService->localizedUrl('blog.show', ['slug' => $post->slug], $postLocale);
        $blogIndexUrl = $this->localeService->localizedUrl('blog.index', [], $postLocale);
        $homeUrl = $this->localeService->localizedUrl('home', [], $postLocale);

        $ogImage = $this->resolveBlogOgImage($post);

        $metaKeywords = is_array($post->meta_tags ?? null) ? ($post->meta_tags['keywords'] ?? null) : null;
        $metaDescription = $post->excerpt ?: Str::limit(strip_tags((string) $post->content), 160);

        $schemas = [
            $this->schemaBuilder->article([
                'headline' => $post->title,
                'description' => $metaDescription,
                'image' => $ogImage,
                'datePublished' => optional($post->published_at)->toAtomString(),
                'dateModified' => optional($post->updated_at ?? $post->published_at)->toAtomString(),
                'inLanguage' => $postLocale,
                'author' => $post->author?->name ?? ($this->schemaBuilder->siteName() . ' Editorial'),
                'mainEntityOfPage' => $canonicalUrl,
                'keywords' => $metaKeywords,
            ]),
            $this->schemaBuilder->breadcrumb([
                ['name' => \Illuminate\Support\Facades\Lang::has('seo.nav.home') ? __('seo.nav.home') : 'Home', 'url' => $homeUrl],
                ['name' => __('seo.nav.blog'), 'url' => $blogIndexUrl],
                ['name' => $post->title, 'url' => $canonicalUrl],
            ]),
        ];

        if (Schema::hasColumn('blog_posts', 'faq_json') && !empty($post->faq_json) && is_array($post->faq_json)) {
            $faqNode = $this->schemaBuilder->faqPage($post->faq_json, $canonicalUrl, $postLocale);
            if (!empty($faqNode)) {
                $schemas[] = $faqNode;
            }
        }

        $commentsEnabled = setting('blog_comments_enabled', false);
        $disqusShortname = setting('disqus_shortname', '');

        return view('blog.show', compact(
            'post',
            'processedContent',
            'tocItems',
            'relatedPosts',
            'commentsEnabled',
            'disqusShortname',
            'canonicalUrl',
            'alternates',
            'ogImage',
            'schemas',
            'postLocale'
        ));
    }

    /**
     * Display posts by category with multilingual fallback & SEO metadata.
     */
    public function category(Request $request): View
    {
        if (!setting('blog_enabled', true)) {
            abort(404);
        }

        $slug = (string) $request->route('slug', '');
        $category = BlogCategory::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $currentLocale = $this->localeService->currentLocale();
        $hasLocaleCol = Schema::hasColumn('blog_posts', 'locale');
        $perPage = (int) setting('blog_posts_per_page', 10);
        $categoryLocales = $this->getAvailableCategoryLocales((int) $category->id, $hasLocaleCol);

        $isFallback = false;
        $queryLocale = $currentLocale;

        if ($currentLocale !== 'en') {
            $localizedExists = $hasLocaleCol && BlogPost::published()
                ->where('category_id', $category->id)
                ->where('locale', $currentLocale)
                ->exists();

            if (!$localizedExists) {
                $isFallback = true;
                $queryLocale = 'en';
            }
        }

        $totalPublishedCount = BlogPost::published()
            ->when($hasLocaleCol, fn ($q) => $q->where('locale', $queryLocale))
            ->count();

        $posts = BlogPost::published()
            ->where('category_id', $category->id)
            ->when($hasLocaleCol, fn ($q) => $q->where('locale', $queryLocale))
            ->with(['category', 'author'])
            ->orderByDesc('published_at')
            ->paginate($perPage)
            ->withQueryString();

        $categories = BlogCategory::where('is_active', true)
            ->withCount(['posts' => fn ($q) => $q->published()->when($hasLocaleCol, fn ($lq) => $lq->where('locale', $queryLocale))])
            ->orderBy('order')
            ->get();

        $canonicalUrl = $isFallback
            ? route('blog.category', $category->slug)
            : $this->localeService->localizedUrl('blog.category', ['slug' => $category->slug]);

        $robotsContent = ($isFallback || $posts->total() === 0) ? 'noindex, follow' : null;
        $alternates = $this->localeService->alternatesForCurrentRoute(
            'blog.category',
            ['slug' => $category->slug],
            !empty($categoryLocales) ? $categoryLocales : ['en']
        );

        $schemas = [
            $this->schemaBuilder->breadcrumb([
                ['name' => \Illuminate\Support\Facades\Lang::has('seo.nav.home') ? __('seo.nav.home') : 'Home', 'url' => $this->localeService->localizedUrl('home')],
                ['name' => __('seo.nav.blog'), 'url' => $this->localeService->localizedUrl('blog.index')],
                ['name' => $category->name, 'url' => $canonicalUrl],
            ]),
        ];

        return view('blog.category', compact(
            'posts',
            'category',
            'categories',
            'totalPublishedCount',
            'isFallback',
            'canonicalUrl',
            'robotsContent',
            'alternates',
            'schemas'
        ));
    }

    /**
     * @return array<int, string>
     */
    protected function getAvailableCategoryLocales(int $categoryId, bool $hasLocaleCol): array
    {
        if (!$hasLocaleCol) {
            return BlogPost::published()->where('category_id', $categoryId)->exists() ? ['en'] : [];
        }

        $found = BlogPost::published()
            ->where('category_id', $categoryId)
            ->distinct()
            ->pluck('locale')
            ->map(fn ($l) => ($l === null || $l === '') ? 'en' : (string) $l)
            ->unique()
            ->values()
            ->all();

        return array_values(array_intersect($this->localeService->activeLocales(), $found));
    }

    protected function findTranslatedSibling(BlogPost $sourcePost, string $targetLocale, bool $hasLocaleCol): ?BlogPost
    {
        if (!$hasLocaleCol) {
            return null;
        }

        $hasGroupCol = Schema::hasColumn('blog_posts', 'translation_group_id');
        $hasParentCol = Schema::hasColumn('blog_posts', 'parent_post_id');
        if (!$hasGroupCol && !$hasParentCol) {
            return null;
        }

        return BlogPost::published()
            ->where('id', '!=', $sourcePost->id)
            ->where(function ($q) use ($targetLocale) {
                if ($targetLocale === 'en') {
                    $q->where('locale', 'en')->orWhereNull('locale')->orWhere('locale', '');
                } else {
                    $q->where('locale', $targetLocale);
                }
            })
            ->where(function ($q) use ($sourcePost, $hasGroupCol, $hasParentCol) {
                if ($hasGroupCol && !empty($sourcePost->translation_group_id)) {
                    $q->orWhere('translation_group_id', $sourcePost->translation_group_id);
                }
                if ($hasParentCol) {
                    $rootId = $sourcePost->parent_post_id ?: $sourcePost->id;
                    $q->orWhere('id', $rootId)->orWhere('parent_post_id', $rootId);
                }
            })
            ->first(['id', 'slug', 'locale']);
    }

    /**
     * @return array<int, string>
     */
    protected function getAvailableBlogLocales(bool $hasLocaleCol): array
    {
        if (!$hasLocaleCol) {
            return ['en'];
        }

        $found = BlogPost::published()
            ->whereNotNull('locale')
            ->distinct()
            ->pluck('locale')
            ->filter()
            ->values()
            ->all();

        $active = array_values(array_intersect($this->localeService->activeLocales(), $found));

        return !empty($active) ? $active : ['en'];
    }

    /**
     * @return array<string, string>
     */
    protected function buildPostAlternates(BlogPost $post, string $postLocale, bool $hasLocaleCol): array
    {
        $selfUrl = $this->localeService->localizedUrl('blog.show', ['slug' => $post->slug], $postLocale);
        $alternates = [$postLocale => $selfUrl];

        $hasGroupCol = Schema::hasColumn('blog_posts', 'translation_group_id');
        $hasParentCol = Schema::hasColumn('blog_posts', 'parent_post_id');

        if ($hasLocaleCol && ($hasGroupCol || $hasParentCol)) {
            $translations = BlogPost::published()
                ->where(function ($q) use ($post, $hasGroupCol, $hasParentCol) {
                    if ($hasGroupCol && !empty($post->translation_group_id)) {
                        $q->orWhere('translation_group_id', $post->translation_group_id);
                    }
                    if ($hasParentCol) {
                        $rootId = $post->parent_post_id ?: $post->id;
                        $q->orWhere('id', $rootId)->orWhere('parent_post_id', $rootId);
                    }
                })
                ->get(['id', 'slug', 'locale']);

            foreach ($translations as $row) {
                $loc = !empty($row->locale) ? (string) $row->locale : 'en';
                if ($loc === $postLocale && (int) $row->id !== (int) $post->id) {
                    continue;
                }
                if (in_array($loc, $this->localeService->activeLocales(), true) && !isset($alternates[$loc])) {
                    $alternates[$loc] = $this->localeService->localizedUrl('blog.show', ['slug' => $row->slug], $loc);
                }
            }
        }

        $alternates['x-default'] = $alternates['en'] ?? $selfUrl;

        return $alternates;
    }

    /**
     * Extract <h2> headings into a clean Table of Contents and add deterministic anchor IDs.
     *
     * @return array{0: string, 1: array<int, array{id: string, title: string}>}
     */
    protected function extractTableOfContents(string $html): array
    {
        $toc = [];
        $usedIds = [];

        $processed = preg_replace_callback('/<h2([^>]*)>(.*?)<\/h2>/is', function (array $matches) use (&$toc, &$usedIds) {
            $attrs = $matches[1];
            $inner = $matches[2];
            $plainTitle = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES, 'UTF-8'));

            if ($plainTitle === '') {
                return $matches[0];
            }

            if (preg_match('/\bid=["\']([^"\']+)["\']/i', $attrs, $idMatch)) {
                $id = $idMatch[1];
            } else {
                $baseSlug = Str::slug($plainTitle) ?: 'section';
                $id = $baseSlug;
                $counter = 2;
                while (in_array($id, $usedIds, true)) {
                    $id = $baseSlug . '-' . $counter++;
                }
                $attrs .= ' id="' . e($id) . '"';
            }

            $usedIds[] = $id;
            $toc[] = [
                'id' => $id,
                'title' => $plainTitle,
            ];

            return '<h2' . $attrs . '>' . $inner . '</h2>';
        }, $html);

        return [$processed ?? $html, $toc];
    }

    protected function resolveBlogOgImage(BlogPost $post): string
    {
        $featured = $post->featured_image_url;
        if ($featured) {
            $abs = (str_starts_with($featured, 'http://') || str_starts_with($featured, 'https://'))
                ? $featured
                : url($featured);

            if (!str_ends_with(strtolower($abs), '.svg')) {
                return $abs;
            }
        }

        return asset('images/og/mrshort-og-blog.png');
    }
}
