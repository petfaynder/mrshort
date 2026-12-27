<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoAuditRun extends Model
{
    protected $fillable = [
        'trigger_source',
        'pages_scanned',
        'overall_score',
        'scores',
        'open_issues_count',
        'auto_fixed_count',
        'issues',
        'duration_ms',
    ];

    protected $casts = [
        'pages_scanned' => 'integer',
        'overall_score' => 'integer',
        'scores' => 'array',
        'open_issues_count' => 'integer',
        'auto_fixed_count' => 'integer',
        'issues' => 'array',
        'duration_ms' => 'integer',
    ];
}
