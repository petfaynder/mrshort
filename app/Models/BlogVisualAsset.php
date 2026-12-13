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

    public function getPublicUrlAttribute(): string
    {
        $path = ltrim($this->image_path, '/');

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        if (str_starts_with($path, 'images/') || str_starts_with($path, 'storage/')) {
            return asset($path);
        }

        return asset('storage/' . $path);
    }
}
