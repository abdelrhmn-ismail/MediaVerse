<?php

declare(strict_types=1);

$list = static fn (?string $value): array => array_values(array_filter(array_map('trim', explode(',', (string) $value))));

return [
    'name' => 'Newsroom',

    /*
    | AI providers, tried in this order. When one is used up (rate limit, daily allowance, error)
    | the next one takes over. All of them speak the same "chat completions" format.
    | Free by default: Groq, OpenRouter (":free" models) and Google Gemini (AI Studio free tier).
    | OpenAI is a paid, optional link: add "openai" to the order and set its key and models.
    */
    'order' => $list(env('NEWSROOM_AI_ORDER', 'groq,openrouter,gemini')),

    'providers' => [
        'groq' => [
            'label' => 'Groq',
            'url' => env('GROQ_URL', 'https://api.groq.com/openai/v1'),
            'key' => env('GROQ_API_KEY'),
            'models' => $list(env('GROQ_MODELS', 'openai/gpt-oss-120b,openai/gpt-oss-20b')),
            // Free plan allowance per model and day (0 = not counted). Check console.groq.com › Limits.
            'daily_requests' => (int) env('GROQ_DAILY_REQUESTS', 1000),
            'daily_tokens' => (int) env('GROQ_DAILY_TOKENS', 200000),
            'free' => true,
        ],
        'openrouter' => [
            'label' => 'OpenRouter',
            'url' => env('OPENROUTER_URL', 'https://openrouter.ai/api/v1'),
            'key' => env('OPENROUTER_API_KEY'),
            // Free models end in ":free" (see openrouter.ai/models?max_price=0). Comma separated.
            'models' => $list(env('OPENROUTER_MODELS', '')),
            // 50 a day on free models; 1,000 after a one-time $10 credit. Counted per account, not per model.
            'daily_requests' => (int) env('OPENROUTER_DAILY_REQUESTS', 50),
            'daily_tokens' => (int) env('OPENROUTER_DAILY_TOKENS', 0),
            'per_account' => true,
            'free' => true,
        ],
        'gemini' => [
            'label' => 'Google Gemini',
            'url' => env('GEMINI_URL', 'https://generativelanguage.googleapis.com/v1beta/openai'),
            'key' => env('GEMINI_API_KEY'),
            'models' => $list(env('GEMINI_MODELS', 'gemini-flash-lite-latest')),
            // Free tier limits are shown per project in Google AI Studio.
            'daily_requests' => (int) env('GEMINI_DAILY_REQUESTS', 400),
            'daily_tokens' => (int) env('GEMINI_DAILY_TOKENS', 0),
            'free' => true,
        ],
        'openai' => [
            'label' => 'OpenAI (ChatGPT)',
            'url' => env('OPENAI_URL', 'https://api.openai.com/v1'),
            'key' => env('OPENAI_API_KEY'),
            'models' => $list(env('OPENAI_MODELS', '')),
            'daily_requests' => (int) env('OPENAI_DAILY_REQUESTS', 0),
            'daily_tokens' => (int) env('OPENAI_DAILY_TOKENS', 0),
            'max_tokens_field' => 'max_completion_tokens',
            'free' => false,
        ],
    ],

    // How long a model rests after a rate limit or an error (a bad key rests a day).
    'cooldown_minutes' => (int) env('NEWSROOM_AI_COOLDOWN_MINUTES', 15),

    // Seconds to wait for one AI answer (long articles take a while on free plans).
    'timeout' => (int) env('NEWSROOM_AI_TIMEOUT', 180),
];
