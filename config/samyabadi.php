<?php

return [
    'idle_minutes' => (int) env('ADMIN_IDLE_MINUTES', 120),
    'login_max_attempts' => 5,
    'login_decay_seconds' => 900,
    // Secret for the external cron URL (free Render sleeps, so a cron service calls /cron/{token}).
    'cron_token' => env('CRON_TOKEN'),
    'media_origin' => env('MEDIA_ORIGIN', ''),
    // AI News: the key stays on the server (.env), never in the browser, logs or Git.
    'ai' => [
        'provider' => env('AI_PROVIDER', ''),
        'anthropic_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('AI_MODEL', 'claude-sonnet-5-5'),
        'daily_limit' => (int) env('AI_DAILY_LIMIT', 40),
    ],
    'site_name' => 'সাম্যবাদী',
    'slogan' => 'গাহি সাম্যের গান',
];
