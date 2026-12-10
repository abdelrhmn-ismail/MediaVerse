<?php

declare(strict_types=1);

return [
    'activity_action' => [
        'label' => [
            'created' => 'Created',
            'updated' => 'Updated',
            'published' => 'Published',
            'deleted' => 'Deleted',
            'restored' => 'Restored',
        ],
    ],
    'admin_role' => [
        'label' => [
            'super_admin' => 'Super Admin',
            'editor' => 'Editor',
            'writer' => 'Writer',
        ],
    ],
    'event_type' => [
        'label' => [
            'search' => 'Searches',
            'newsletter_signup' => 'Newsletter sign-ups',
            'comment' => 'Comments',
            'outbound_click' => 'Outbound clicks',
            'share_click' => 'Share clicks',
        ],
    ],
    'analytics_source_type' => [
        'label' => [
            'direct' => 'Direct',
            'search' => 'Search engines',
            'social' => 'Social networks',
            'referral' => 'Other websites',
            'email' => 'Email / newsletter',
            'campaign' => 'Campaigns & ads',
            'ai' => 'AI assistants',
            'news' => 'Google News / Discover',
        ],
    ],
    'article_status' => [
        'label' => [
            'draft' => 'Draft',
            'pending' => 'Pending review',
            'scheduled' => 'Scheduled',
            'published' => 'Published',
            'archived' => 'Archived',
        ],
    ],
    'comment_status' => [
        'label' => [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'spam' => 'Spam',
        ],
    ],
    'site_niche' => [
        'label' => [
            'business' => 'Business & Finance',
            'gaming' => 'Gaming',
            'news' => 'General News',
        ],
    ],
    'site_status' => [
        'label' => [
            'active' => 'Active',
            'draft' => 'Draft',
            'maintenance' => 'Maintenance',
        ],
    ],
    'integration_group' => [
        'label' => [
            'ai' => 'AI providers',
            'storage' => 'Storage',
            'email' => 'Email',
            'content-sources' => 'Content sources',
            'market-data' => 'Market data',
            'seo' => 'SEO',
            'channels' => 'Channels',
        ],
        'description' => [
            'ai' => 'The AI that writes for the newsroom. Free providers are tried in order; when one is used up the next takes over.',
            'storage' => 'Where uploaded images and files are kept.',
            'email' => 'How the platform sends email (newsletter, weekly reports, password resets).',
            'content-sources' => 'Free photos and the feeds the newsroom reads to find the day\'s stories.',
            'market-data' => 'Prices for the markets ticker and pages.',
            'seo' => 'Google tools the sites use for search (Search Console).',
            'channels' => 'The owner\'s Telegram bot (alerts, review buttons, daily report; it also posts to the sites\' Telegram channels) and the web push keys for breaking news alerts.',
        ],
    ],
    'integration_status' => [
        'label' => [
            'connected' => 'Connected',
            'not_tested' => 'Not tested',
            'failing' => 'Failing',
            'not_set' => 'Not set',
            'off' => 'Off',
        ],
    ],
    'market_group' => [
        'label' => [
            'indices' => 'Indices',
            'stocks' => 'Stocks',
            'currencies' => 'Currencies',
            'commodities' => 'Commodities',
            'crypto' => 'Crypto',
        ],
    ],
    'media_type' => [
        'label' => [
            'image' => 'Images',
            'video' => 'Videos',
            'other' => 'Other files',
        ],
    ],
    'subscriber_status' => [
        'label' => [
            'subscribed' => 'Subscribed',
            'unsubscribed' => 'Unsubscribed',
        ],
    ],
    'article_type' => [
        'label' => [
            'news' => 'News',
            'analysis' => 'Analysis',
            'explainer' => 'Explainer',
            'guide' => 'Guide',
        ],
        'purpose' => [
            'news' => 'what happened today, with context',
            'analysis' => 'why it matters, the numbers and what comes next',
            'explainer' => 'a topic explained from the start',
            'guide' => 'a how-to or evergreen reference',
        ],
    ],
    'event_kind' => [
        'label' => [
            'economic' => 'Economic report',
            'central_bank' => 'Central bank',
            'earnings' => 'Earnings',
            'release' => 'Launch or release',
            'other' => 'Other',
        ],
    ],
    'headline_test_status' => [
        'label' => [
            'running' => 'Running',
            'done' => 'Done',
            'stopped' => 'Stopped',
        ],
    ],
    'rule_trigger' => [
        'label' => [
            'views_hour' => 'An article passes N views in an hour',
            'views_day' => 'An article passes N views in 24 hours',
            'comments' => 'An article gets N comments in 24 hours',
            'clicks_drop' => 'An article\'s Google clicks fall N%',
            'published_in' => 'An article is published in a category',
            'quiet_category' => 'A category has no new article for N days',
        ],
    ],
    'rule_action' => [
        'label' => [
            'repost' => 'Post it again to the site\'s channels',
            'telegram' => 'Send me a Telegram message',
            'feature' => 'Mark it as featured',
            'breaking' => 'Mark it as breaking',
            'refresh' => 'Write a refresh of it (AI)',
            'plan_story' => 'Plan a new story for the category (AI newsroom)',
        ],
    ],
    'alert_kind' => [
        'label' => [
            'visits_up' => 'Visits up',
            'visits_down' => 'Visits down',
            'new_source' => 'New source',
            'taking_off' => 'Taking off',
            'impressions_down' => 'Google impressions down',
            'fact_check_spike' => 'Fact check holds',
        ],
    ],

    'seo_fix_status' => [
        'label' => [
            'pending' => 'Waiting',
            'applied' => 'Applied',
            'dismissed' => 'Dismissed',
            'failed' => 'Failed',
        ],
    ],

    'refresh_status' => [
        'label' => [
            'pending' => 'Waiting',
            'applied' => 'Applied',
            'dismissed' => 'Dismissed',
            'skipped' => 'Left as it is',
            'failed' => 'Failed',
        ],
    ],
    'review_mode' => [
        'label' => [
            'review' => 'Review first (an editor publishes)',
            'confidence' => 'Publish on its own when confident (the rest waits for review)',
            'auto' => 'Publish automatically',
        ],
    ],
    'newsroom_source_type' => [
        'label' => [
            'trends' => 'Google Trends',
            'rss' => 'RSS feed',
            'gdelt' => 'GDELT',
        ],
    ],
    'story_status' => [
        'label' => [
            'new' => 'New',
            'planned' => 'Planned',
            'writing' => 'Writing',
            'held' => 'Held',
            'done' => 'Done',
            'skipped' => 'Skipped',
            'failed' => 'Failed',
        ],
    ],
    'menu_item_type' => [
        'label' => [
            'category' => 'Category',
            'page' => 'Page',
            'url' => 'Custom link',
        ],
    ],
    'menu_location' => [
        'label' => [
            'header' => 'Header menu',
            'footer' => 'Footer menu',
        ],
    ],
    'page_status' => [
        'label' => [
            'draft' => 'Draft',
            'published' => 'Published',
        ],
    ],
    'page_template' => [
        'label' => [
            'default' => 'Default',
            'full_width' => 'Full width',
            'contact' => 'Contact',
        ],
        'description' => [
            'default' => 'A narrow column of text, easy to read.',
            'full_width' => 'The text uses the full width of the page.',
            'contact' => 'The text plus the contact email, phone, address and social links from the site settings.',
        ],
    ],
    'redirect_type' => [
        'label' => [
            '301' => '301 Permanent',
            '302' => '302 Temporary',
            '410' => '410 Gone',
        ],
        'description' => [
            '301' => 'The page moved for good. Search engines move its ranking to the new URL.',
            '302' => 'The page is elsewhere for a while. Search engines keep the old URL.',
            '410' => 'The page was removed on purpose. Search engines drop it faster than a 404.',
        ],
    ],
    'schema_type' => [
        'label' => [
            'NewsArticle' => 'News article',
            'AnalysisNewsArticle' => 'Analysis',
            'OpinionNewsArticle' => 'Opinion',
            'ReportageNewsArticle' => 'Reportage',
            'BackgroundNewsArticle' => 'Background / explainer',
            'ReviewNewsArticle' => 'Review',
            'Article' => 'Article',
            'BlogPosting' => 'Blog post',
            'HowTo' => 'How-to guide',
            'FAQPage' => 'FAQ',
        ],
    ],
    'distribution_channel' => [
        'label' => [
            'telegram' => 'Telegram',
            'bluesky' => 'Bluesky',
            'facebook' => 'Facebook',
            'push' => 'Web push',
        ],
    ],
    'distribution_post_status' => [
        'label' => [
            'pending' => 'Waiting',
            'sending' => 'Sending',
            'sent' => 'Posted',
            'failed' => 'Failed',
        ],
    ],
];
