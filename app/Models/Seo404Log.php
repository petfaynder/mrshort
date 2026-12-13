<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Seo404Log extends Model
{
    protected $table = 'seo_404_logs';

    protected $fillable = [
        'path',
        'referrer',
        'user_agent',
        'hits',
        'last_seen_at',
        'is_resolved',
    ];

    protected $casts = [
        'hits' => 'integer',
        'last_seen_at' => 'datetime',
        'is_resolved' => 'boolean',
    ];
}
