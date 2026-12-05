<?php

return [
    // Shown in the footer, on the About page, and to readers whose free use runs out.
    'contact_email' => env('BAS_CONTACT_EMAIL', 'victor@azmanov.net'),

    // Open sign-up, capped: at most this many readers (verified accounts).
    'max_users' => (int) env('BAS_MAX_USERS', 50),

    // Admins can always log in and use the server key without a limit.
    'admin_emails' => array_values(array_filter(array_map(
        fn ($e) => strtolower(trim($e)),
        explode(',', env('BAS_ADMIN_EMAILS', ''))
    ))),

    'anthropic' => [
        // The owner's key. Each reader gets `free_credit_usd` of use on it, then
        // has to add their own key in Settings (stored encrypted per user).
        // Leave empty to require every reader's own key from the start.
        'server_key' => env('ANTHROPIC_API_KEY'),
        'free_credit_usd' => (float) env('BAS_FREE_CREDIT_USD', 1.00),
        // Typical cost of one six-question discussion, for telling readers
        // roughly how far their credit goes. Update from real turns.cost_usd.
        'discussion_cost_estimate' => (float) env('BAS_DISCUSSION_COST_ESTIMATE', 0.50),

        'model' => env('BAS_MODEL', 'claude-opus-5-5'),
        // low | medium | high | xhigh | max. Grading an answer against a whole
        // text is judgement-heavy, so default above the model's own `medium`.
        'effort' => env('BAS_EFFORT', 'high'),
        'max_tokens' => (int) env('BAS_MAX_TOKENS', 16000),

        // USD per million tokens, for metering the free credit. Claude Opus 5.5
        // list prices; update these if BAS_MODEL changes.
        'prices' => [
            'input' => (float) env('BAS_PRICE_INPUT', 4.00),
            'output' => (float) env('BAS_PRICE_OUTPUT', 20.00),
            'cache_write_5m' => (float) env('BAS_PRICE_CACHE_WRITE_5M', 5.00),
            'cache_write_1h' => (float) env('BAS_PRICE_CACHE_WRITE_1H', 8.00),
            'cache_read' => (float) env('BAS_PRICE_CACHE_READ', 0.20),
        ],
    ],

    // Where the page-numbered transcriptions and readings.json live.
    // readings.json (public metadata) lives here; the transcriptions are
    // copyrighted and come from a separate private repository, cloned into
    // texts_path (see readme).
    'readings_path' => resource_path('readings'),
    'texts_path' => env('BAS_TEXTS_PATH', resource_path('readings/texts')),
];
