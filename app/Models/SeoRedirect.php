<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SeoRedirect extends Model
{
    protected $fillable = [
        'from_path',
        'to_url',
        'status_code',
        'hits',
        'last_hit_at',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'status_code' => 'integer',
        'hits' => 'integer',
        'last_hit_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $redirect) {
            $redirect->from_path = '/' . ltrim(trim($redirect->from_path), '/');
        });

        static::saved(fn () => Cache::forget('seo_active_redirects_map'));
        static::deleted(fn () => Cache::forget('seo_active_redirects_map'));
    }
}
