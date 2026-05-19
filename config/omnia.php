<?php

return [
    'ai'=> [
        'provider'=> env('OMNIA_AI_PROVIDER', 'gemini'),
        
        'gemini'=> [
            'api_key'=> env('GEMINI_API_KEY'),
            'model'=> env('GEMINI_MODEL', 'gemini-2.5-flash'),
            'fallback_model'=> env('GEMINI_FALLBACK_MODEL', 'gemini-2.0-flash'),
            'base_url'=> env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
            'max_output_tokens'=> env('GEMINI_MAX_OUTPUT_TOKENS', 700),
        ],
    ],
    'smart_home' => [
        'samsung_tv' => [
            'enabled' => env('SAMSUNG_TV_ENABLED', false),
            'name' => env('SAMSUNG_TV_NAME', 'OmnIa Remote'),
            'host' => env('SAMSUNG_TV_HOST'),
            'mac' => env('SAMSUNG_TV_MAC'),
            'port' => (int) env('SAMSUNG_TV_PORT', 8001),
            'token' => env('SAMSUNG_TV_TOKEN'),
            'timeout' => (int) env('SAMSUNG_TV_TIMEOUT', 5),

            'apps' => [
                'netflix' => env('SAMSUNG_TV_APP_NETFLIX', '11101200001'),
                'prime' => env('SAMSUNG_TV_APP_PRIME', '3201512006785'),
                'youtube' => env('SAMSUNG_TV_APP_YOUTUBE', '111299001912'),
            ],
        ],
    ],
];