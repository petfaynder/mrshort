<?php

return [
    'autopilot' => [
        'enabled' => filter_var(env('SEO_AUTOPILOT_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'cadence' => env('SEO_AUTOPILOT_CADENCE', 'every_2_days'),
        'language' => env('SEO_AUTOPILOT_LANGUAGE', 'en'),
        'visual_ratio' => (int) env('SEO_AUTOPILOT_VISUAL_RATIO', 75),
    ],
    'ai' => [
        'provider' => env('SEO_AI_PROVIDER', 'litellm_openai'),
        'base_url' => env('SEO_AI_BASE_URL', 'https://api.openai.com/v1'),
        'api_key' => env('SEO_AI_API_KEY', env('OPENAI_API_KEY', env('GEMINI_API_KEY', ''))),
        'models' => env('SEO_AI_MODELS', 'claude-sonnet-5,document-generator,gemini-3.5-flash-lite,groq-qwen3.8-27b'),
    ],
    'indexnow_key' => env('INDEXNOW_KEY', ''),
];
