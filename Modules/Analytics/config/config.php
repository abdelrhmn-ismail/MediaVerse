<?php

return [
    'name' => 'Analytics',

    /*
    | How page views are recorded:
    | - "after_response": in the same PHP process, after the page is sent (no queue worker needed)
    | - "queue": as a queued job (production, with a queue worker running)
    */
    'dispatch' => env('ANALYTICS_DISPATCH', 'after_response'),

    // A visit (session) ends after this many minutes without a page view.
    'session_timeout_minutes' => 30,

    // Raw visits and page views older than this are deleted by analytics:prune. Daily stats are kept.
    'retention_days' => (int) env('ANALYTICS_RETENTION_DAYS', 400),

    // First-party cookie holding the anonymous visitor id.
    'visitor_cookie' => 'mv_vid',
    'visitor_cookie_days' => 730,

    // DB-IP "IP to City Lite" database (CC BY 4.0, free, no account). Updated by analytics:update-geoip.
    'geoip' => [
        'database' => storage_path('app/geoip/dbip-city-lite.mmdb'),
        'download_url' => 'https://download.db-ip.com/free/dbip-city-lite-{year}-{month}.mmdb.gz',
    ],

    // Query parameters that mark a paid / tracked click.
    'click_ids' => ['gclid' => 'Google Ads', 'gbraid' => 'Google Ads', 'wbraid' => 'Google Ads', 'fbclid' => 'Facebook', 'msclkid' => 'Microsoft Ads', 'ttclid' => 'TikTok', 'twclid' => 'X', 'li_fat_id' => 'LinkedIn'],

    // Referrer hosts treated as email / webmail.
    'email_hosts' => ['mail.google.com', 'outlook.live.com', 'outlook.office.com', 'mail.yahoo.com', 'mail.proton.me', 'mail.aol.com', 'webmail'],

    // AI assistants: referrer host (or utm_source) => name. A host also matches its sub-domains.
    'ai_assistants' => [
        'chatgpt.com' => 'ChatGPT',
        'chat.openai.com' => 'ChatGPT',
        'openai.com' => 'ChatGPT',
        'perplexity.ai' => 'Perplexity',
        'gemini.google.com' => 'Gemini',
        'bard.google.com' => 'Gemini',
        'copilot.microsoft.com' => 'Microsoft Copilot',
        'copilot.cloud.microsoft' => 'Microsoft Copilot',
        'claude.ai' => 'Claude',
        'chat.deepseek.com' => 'DeepSeek',
        'grok.com' => 'Grok',
        'meta.ai' => 'Meta AI',
        'chat.mistral.ai' => 'Mistral Le Chat',
        'you.com' => 'You.com',
        'phind.com' => 'Phind',
        'poe.com' => 'Poe',
    ],

    // Google News and Google Discover: referrer host => name. Discover visits come from the
    // Google app on Android (android-app://com.google.android.googlequicksearchbox).
    'news_sources' => [
        'news.google.com' => 'Google News',
        'com.google.android.apps.magazines' => 'Google News',
        'com.google.android.googlequicksearchbox' => 'Google Discover',
        'discover.google.com' => 'Google Discover',
    ],

    // Weekly email summary (analytics:weekly-report, Mondays): sent to every Super Admin and Editor.
    'weekly_report' => [
        'enabled' => (bool) env('ANALYTICS_WEEKLY_REPORT', true),
        'day' => 1, // 0 = Sunday ... 6 = Saturday
        'time' => '07:00',
    ],

    // Report results are cached this many seconds (per site; flushed by every roll-up).
    'report_cache_seconds' => 600,

    // Today's numbers are rebuilt from the raw visits at most this often when a report shows today.
    'today_refresh_seconds' => 300,
];
