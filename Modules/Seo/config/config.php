<?php

declare(strict_types=1);

return [
    'name' => 'Seo',

    // Google Search Console: the service account key (JSON), entered in Integrations › SEO. Never in .env.
    'search_console' => [
        'credentials' => null,
    ],

    // Core Web Vitals (SEO tools › Core Web Vitals): a Google API key for the Chrome UX Report and
    // PageSpeed Insights APIs, entered in Integrations › SEO. Never in .env.
    'pagespeed' => [
        'api_key' => null,
    ],

    // 404 monitor: missing URLs of each site (not_found_logs).
    'not_found' => [
        // Rows not hit for this many days are deleted by seo:prune.
        'retention_days' => 90,

        // Paths that are only ever probed by bots or are missing assets: never logged.
        'ignore_extensions' => [
            'php', 'asp', 'aspx', 'jsp', 'cgi', 'pl', 'env', 'ini', 'sql', 'bak', 'old', 'swp', 'log', 'yml', 'yaml',
            'zip', 'gz', 'tar', 'rar', '7z', 'git', 'svn',
            'js', 'mjs', 'css', 'map', 'json', 'ico', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'avif',
            'woff', 'woff2', 'ttf', 'eot', 'otf', 'mp4', 'webm', 'mp3',
        ],
        // First path segment. Segments starting with "." (/.env, /.git) or "wp-" are always ignored.
        'ignore_segments' => [
            'wordpress', 'wp', 'xmlrpc', 'cgi-bin', 'phpmyadmin', 'pma', 'admin', 'administrator', 'vendor',
            'storage', 'build', '_ignition', 'telescope', 'actuator', 'owa', 'autodiscover', 'ecp', 'remote',
        ],
    ],

    // robots.txt: the crawlers "Block AI crawlers" sends away (AI training and AI answer bots).
    'ai_crawlers' => [
        'GPTBot',
        'ChatGPT-User',
        'OAI-SearchBot',
        'CCBot',
        'Google-Extended',
        'anthropic-ai',
        'ClaudeBot',
        'Claude-Web',
        'PerplexityBot',
        'Bytespider',
        'Amazonbot',
        'Applebot-Extended',
        'meta-externalagent',
        'FacebookBot',
        'cohere-ai',
        'Diffbot',
        'omgili',
        'Timpibot',
    ],

    // IndexNow: tells Bing, Yandex, Seznam, Naver, ... about new and changed URLs.
    'indexnow' => [
        'endpoint' => 'https://api.indexnow.org/indexnow',
        // IndexNow accepts up to 10,000 URLs in one request.
        'max_urls' => 10000,
        // Submissions shown on the Indexing page and kept for the overview.
        'keep_days' => 90,
    ],
];
