<?php

declare(strict_types=1);

/*
| Defaults only. The keys, models, order and limits are entered in the platform admin
| (Integrations › AI providers / Content sources) and put into this config on every request
| by Modules\Integrations. Nothing here is read from .env.
*/
return [
    'name' => 'Newsroom',

    /*
    | AI providers, tried in this order. When one is used up (rate limit, daily allowance, error)
    | the next one takes over. All of them speak the same "chat completions" format.
    | Free: Groq, OpenRouter (":free" models) and Google Gemini (AI Studio free tier).
    | Paid, optional: OpenAI and Anthropic Claude.
    */
    'order' => ['groq', 'openrouter', 'gemini'],

    'providers' => [
        'groq' => [
            'label' => 'Groq',
            'url' => 'https://api.groq.com/openai/v1',
            'key' => null,
            'models' => ['openai/gpt-oss-120b', 'openai/gpt-oss-20b'],
            // Free plan allowance per model and day (0 = not counted). Check console.groq.com › Limits.
            'daily_requests' => 1000,
            'daily_tokens' => 200000,
            // Models that see images (name patterns), for judging article photos.
            'vision' => ['meta-llama/llama-4-*'],
            'free' => true,
        ],
        'openrouter' => [
            'label' => 'OpenRouter',
            'url' => 'https://openrouter.ai/api/v1',
            'key' => null,
            // Free models end in ":free" (see openrouter.ai/models?max_price=0).
            'models' => [],
            // 50 a day on free models; 1,000 after a one-time $10 credit. Counted per account, not per model.
            'daily_requests' => 50,
            'daily_tokens' => 0,
            'per_account' => true,
            'vision' => ['*-vl-*', '*vision*', 'google/gemma-3*', 'meta-llama/llama-4-*', 'mistralai/mistral-small-3*'],
            'free' => true,
        ],
        'gemini' => [
            'label' => 'Google Gemini',
            'url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
            'key' => null,
            'models' => ['gemini-flash-lite-latest'],
            // Free tier limits are shown per project in Google AI Studio.
            'daily_requests' => 400,
            'daily_tokens' => 0,
            'vision' => ['gemini-*'],
            'free' => true,
        ],
        'openai' => [
            'label' => 'OpenAI (ChatGPT)',
            'url' => 'https://api.openai.com/v1',
            'key' => null,
            'models' => [],
            'daily_requests' => 0,
            'daily_tokens' => 0,
            'max_tokens_field' => 'max_completion_tokens',
            'vision' => ['gpt-4o*', 'gpt-4.1*', 'gpt-5*'],
            'free' => false,
        ],
        'claude' => [
            'label' => 'Anthropic Claude',
            // Anthropic's OpenAI-compatible endpoint.
            'url' => 'https://api.anthropic.com/v1',
            'key' => null,
            'models' => [],
            'daily_requests' => 0,
            'daily_tokens' => 0,
            'vision' => ['claude-*'],
            'free' => false,
        ],
    ],

    // How long a model rests after a rate limit or an error (a bad key rests a day).
    'cooldown_minutes' => 15,

    // Seconds to wait for one AI answer (long articles take a while on free plans).
    'timeout' => 180,

    // Telegram bot for the owner (Integrations › Telegram): alerts, review buttons, daily report.
    'telegram' => [
        'token' => null,
        'chat_id' => null,
        'alerts' => ['breaking', 'review', 'daily', 'brief', 'unusual', 'problems'],
    ],

    // Free photos for articles (Integrations › Content sources).
    'unsplash' => [
        'access_key' => null,
        'app_name' => 'mediaverse',
    ],

    // Free event calendars (Integrations › Market data › Event calendars); each site switches them on in Settings › Newsroom.
    'events' => [
        'fred_key' => null,
        'finnhub_key' => null,
    ],

    // The writer's eval set (newsroom:eval): fixed, timeless topics per site niche, written with the
    // current prompts and scored; a prompt change ships only if the average does not drop.
    'eval' => [
        'business' => [
            'How the Federal Reserve sets interest rates',
            'What a stock market index measures',
            'How inflation affects savings',
            'What moves the price of gold',
            'How bond yields and prices are linked',
            'What an exchange-traded fund is',
            'How companies report quarterly earnings',
            'What drives the price of oil',
            'How Bitcoin halving works',
            'What a recession is and how it is called',
            'How currency exchange rates are set',
            'What a stablecoin is',
        ],
        'gaming' => [
            'How game ratings like ESRB and PEGI work',
            'What a battle pass is',
            'How early access games work',
            'What frame rate and resolution mean in games',
            'How game preorders and bonuses work',
            'What cross-play means',
            'How esports tournaments make money',
            'What a remaster is compared with a remake',
            'How cloud gaming works',
            'What a live-service game is',
            'How game patches and updates are delivered',
            'What indie game publishers do',
        ],
        'news' => [
            'How a bill becomes law in the United States',
            'What the United Nations Security Council does',
            'How general elections are counted',
            'What a heatwave is and how it is measured',
            'How hurricanes are named',
            'What a trade tariff is',
            'How a census works',
            'What the G20 is',
            'How public health agencies track outbreaks',
            'What a state of emergency allows',
            'How the Supreme Court chooses its cases',
            'What climate summits try to agree on',
        ],
    ],

    // Free, keyless sources for the day's stories (Integrations › Content sources).
    'discovery' => [
        'google_trends' => true,
        'gdelt' => true,
        'wikipedia' => true,
    ],
];
