<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeoAutopilotLog extends Model
{
    protected $fillable = [
        'task',
        'status',
        'title',
        'slug',
        'blog_post_id',
        'model_used',
        'word_count',
        'visuals_embedded',
        'indexnow_sent',
        'summary',
        'details',
        'duration_ms',
    ];

    protected $casts = [
        'word_count' => 'integer',
        'visuals_embedded' => 'integer',
        'indexnow_sent' => 'boolean',
        'details' => 'array',
        'duration_ms' => 'integer',
    ];

    public function blogPost(): BelongsTo
    {
        return $this->belongsTo(BlogPost::class, 'blog_post_id');
    }
}
