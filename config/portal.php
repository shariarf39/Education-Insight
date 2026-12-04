<?php

return [
    // Admin panel URL path. Change it in .env (ADMIN_PATH) so the panel is not at /admin.
    'admin_path' => env('ADMIN_PATH', 'ei-panel'),

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'weather_api_key' => env('WEATHER_API_KEY'),
];
