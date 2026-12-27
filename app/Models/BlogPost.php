<?php

namespace App\Models;

use App\Services\Seo\SeoLocaleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    protected $fillable = [
        'category_id',
        'author_id',
        'title',
        'slug',
        'locale',
        'translation_group_id',
        'excerpt',
        'content',
        'featured_image',
        'meta_tags',
        'focus_keyword',
        'topic_key',
        'cluster_key',
        'is_pillar',
        'parent_post_id',
        'faq_json',
        'is_published',
        'is_featured',
        'published_at',
        'views',
    ];

    protected $casts = [
        'meta_tags' => 'array',
        'faq_json' => 'array',
        'is_pillar' => 'boolean',
        'parent_post_id' => 'integer',
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'published_at' => 'datetime',
        'views' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($post) {
            if (empty($post->slug)) {
                $post->slug = Str::slug($post->title);
            }
            if (empty($post->locale)) {
                $post->locale = 'en';
            }
        });
    }

    /**
     * Get the category for the post.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

    /**
     * Get the author of the post.
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Original parent post for localized translations (or pillar reference).
     */
    public function parentPost(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_post_id');
    }

    /**
     * Localized translation siblings sharing translation_group_id or parent_post_id.
     */
    public function translations(): HasMany
    {
        if (!empty($this->translation_group_id)) {
            return $this->hasMany(self::class, 'translation_group_id', 'translation_group_id')
                ->where('id', '!=', $this->id);
        }

        return $this->hasMany(self::class, 'parent_post_id', 'id');
    }

    /**
     * Other posts within the same topical cluster.
     */
    public function clusterSiblings(): HasMany
    {
        return $this->hasMany(self::class, 'cluster_key', 'cluster_key')
            ->where('id', '!=', $this->id);
    }

    /**
     * Scope for published posts.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Scope for featured posts.
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * Scope by content locale (defaults to 'en').
     */
    public function scopeForLocale(Builder $query, ?string $locale = null): Builder
    {
        $target = $locale ?: 'en';

        return $query->where('locale', $target);
    }

    /**
     * Get reading time estimate.
     */
    public function getReadingTimeAttribute(): int
    {
        $wordCount = str_word_count(strip_tags((string) $this->content));

        return max(1, (int) ceil($wordCount / 200));
    }

    /**
     * Increment view count.
     */
    public function recordView(): void
    {
        $this->increment('views');
    }

    /**
     * Get URL for the blog post, respecting locale when non-default.
     */
    public function getUrlAttribute(): string
    {
        $loc = $this->locale ?: 'en';
        if ($loc !== 'en' && app()->bound(SeoLocaleService::class)) {
            return app(SeoLocaleService::class)->localizedUrl('blog.show', ['slug' => $this->slug], $loc);
        }

        return route('blog.show', $this->slug);
    }

    /**
     * Resolve featured image URL cleanly, upgrading built-in .svg blog assets to .png when present.
     */
    public function getFeaturedImageUrlAttribute(): ?string
    {
        if (empty($this->featured_image)) {
            return null;
        }

        $path = trim((string) $this->featured_image);

        if (str_ends_with(strtolower($path), '.svg')) {
            $pngCandidate = preg_replace('/\.svg$/i', '.png', $path);
            $relativePng = ltrim((string) parse_url((string) $pngCandidate, PHP_URL_PATH), '/');
            if ($relativePng !== '' && file_exists(public_path($relativePng))) {
                return str_starts_with($path, 'http') ? $pngCandidate : '/' . $relativePng;
            }
        }

        if (str_starts_with($path, 'http://')
            || str_starts_with($path, 'https://')
            || str_starts_with($path, '/')) {
            return $path;
        }

        if (str_starts_with($path, 'images/')) {
            return '/' . $path;
        }

        return Storage::url($path);
    }
}
