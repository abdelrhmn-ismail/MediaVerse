<?php

return [
    'name' => 'Articles',

    /*
    | Categories created automatically for a new site, by niche (Modules\Core\Enums\SiteNiche).
    | main category => [sub-categories]
    */
    'default_categories' => [
        'business' => [
            'Markets' => ['Stocks', 'Indices', 'Forex', 'Commodities', 'ETFs'],
            'Gold & Metals' => ['Gold', 'Silver', 'Oil & Energy'],
            'Crypto' => ['Bitcoin', 'Ethereum', 'Altcoins', 'Regulation', 'DeFi'],
            'Economy' => ['Central Banks', 'Inflation', 'Jobs & GDP', 'Trade'],
            'Companies' => ['Earnings', 'Tech', 'Banking', 'Startups', 'M&A'],
            'Personal Finance' => ['Investing', 'Saving', 'Real Estate', 'Retirement'],
            'Analysis' => ['Technical Analysis', 'Opinion', 'Forecasts'],
        ],
        'gaming' => [
            'News' => ['PC', 'PlayStation', 'Xbox', 'Nintendo', 'Mobile'],
            'Reviews' => ['Game Reviews', 'Hardware Reviews'],
            'Guides' => ['Walkthroughs', 'Tips & Tricks'],
            'Esports' => ['Tournaments', 'Teams'],
            'Industry' => ['Studios', 'Business'],
        ],
        'news' => [
            'World' => ['Middle East', 'Europe', 'Americas', 'Asia', 'Africa'],
            'Politics' => [],
            'Business' => [],
            'Technology' => ['AI', 'Gadgets', 'Science'],
            'Sports' => ['Football', 'Tennis', 'Formula 1'],
            'Health' => [],
            'Entertainment' => ['Movies', 'Music', 'Celebrities'],
        ],
    ],
];
