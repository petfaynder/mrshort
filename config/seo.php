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

    'locales' => [
        'default' => 'en',
        'active' => ['en', 'tr', 'es', 'pt', 'de', 'fr', 'ar', 'hi'],
        'rtl' => ['ar'],
        'meta' => [
            'en' => ['name' => 'English', 'native' => 'English', 'code' => 'EN', 'hreflang' => 'en', 'og_locale' => 'en_US'],
            'tr' => ['name' => 'Turkish', 'native' => 'Türkçe', 'code' => 'TR', 'hreflang' => 'tr', 'og_locale' => 'tr_TR'],
            'es' => ['name' => 'Spanish', 'native' => 'Español', 'code' => 'ES', 'hreflang' => 'es', 'og_locale' => 'es_ES'],
            'pt' => ['name' => 'Portuguese', 'native' => 'Português', 'code' => 'PT', 'hreflang' => 'pt', 'og_locale' => 'pt_BR'],
            'de' => ['name' => 'German', 'native' => 'Deutsch', 'code' => 'DE', 'hreflang' => 'de', 'og_locale' => 'de_DE'],
            'fr' => ['name' => 'French', 'native' => 'Français', 'code' => 'FR', 'hreflang' => 'fr', 'og_locale' => 'fr_FR'],
            'ar' => ['name' => 'Arabic', 'native' => 'العربية', 'code' => 'AR', 'hreflang' => 'ar', 'og_locale' => 'ar_AR'],
            'hi' => ['name' => 'Hindi', 'native' => 'हिन्दी', 'code' => 'HI', 'hreflang' => 'hi', 'og_locale' => 'hi_IN'],
        ],
    ],

    'competitor_slugs' => [
        'ouo-io',
        'shrinkme-io',
        'exe-io',
        'cuty-io',
        'shrinkearn',
        'linkvertise',
        'adf-ly',
    ],

    'monetize_slugs' => [
        'telegram',
        'youtube',
        'wordpress',
        'discord',
        'whatsapp',
        'tiktok',
        'file-sharing',
    ],
];
