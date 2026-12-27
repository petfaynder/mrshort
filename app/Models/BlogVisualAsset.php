<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogVisualAsset extends Model
{
    protected $fillable = [
        'key',
        'title',
        'category',
        'image_path',
        'alt_text',
        'caption',
        'tags',
        'is_active',
        'usage_count',
    ];

    protected $casts = [
        'tags' => 'array',
        'is_active' => 'boolean',
        'usage_count' => 'integer',
    ];

    /**
     * Preferred resolved relative/absolute path preferring .png over legacy .svg when available on disk.
     */
    public function getResolvedPathAttribute(): string
    {
        $raw = trim((string) $this->image_path);
        if ($raw === '') {
            return '/images/blog-assets/mrshort-dashboard.png';
        }

        if (str_ends_with(strtolower($raw), '.svg')) {
            $pngCandidate = preg_replace('/\.svg$/i', '.png', $raw);
            $relativePng = ltrim((string) parse_url((string) $pngCandidate, PHP_URL_PATH), '/');
            if ($relativePng !== '' && file_exists(public_path($relativePng))) {
                return str_starts_with($raw, 'http') ? (string) $pngCandidate : '/' . $relativePng;
            }
        }

        return $raw;
    }

    /**
     * Resolved full public URL preferring real .png screenshots over legacy .svg assets.
     */
    public function getResolvedUrlAttribute(): string
    {
        $resolved = $this->resolved_path;

        if (str_starts_with($resolved, 'http://') || str_starts_with($resolved, 'https://')) {
            return $resolved;
        }

        $path = ltrim($resolved, '/');

        if (str_starts_with($path, 'images/') || str_starts_with($path, 'storage/')) {
            return asset($path);
        }

        return asset('storage/' . $path);
    }

    public function getPublicUrlAttribute(): string
    {
        return $this->resolved_url;
    }
}
