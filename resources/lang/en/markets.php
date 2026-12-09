<?php

declare(strict_types=1);

return [
    'market_settings' => [
        'title' => 'Markets',
        'nav' => 'Markets',
        'source' => 'Prices come from :provider and are refreshed every :minutes minutes.',
        'source_demo' => 'Prices come from :provider (made-up prices, labelled "Demo prices" on the site) and are refreshed every :minutes minutes.',
        'show_market_prices_site' => 'Show market prices on this site',
        'off_no_ticker_no_markets_section' => 'Off: no ticker, no markets section and no /markets page.',
        'ticker_bar_every_page' => 'Ticker bar on every page',
        'markets_page_markets' => 'Markets page (/markets)',
        'home_page_markets_section_links' => 'The home page markets section links to it.',
        'markets' => 'Markets',
        'market_prices' => 'Market prices',
    ],
    'market_instrument' => [
        'model' => 'instrument',
        'plural' => 'instruments',
        'nav' => 'Markets',
    ],
    'list_market_instruments' => [
        'subheading_on' => 'Prices from :provider, shown on the site.',
        'subheading_off' => 'Prices from :provider, not shown on the site (turn them on in Settings › Markets).',
        'updated' => '{1} 1 price updated|[2,*] :count prices updated',
        'added' => '{1} 1 instrument added|[2,*] :count instruments added',
        'all_there' => 'Every default instrument is already here',
        'refresh_prices_now' => 'Refresh prices now',
        'no_prices_updated' => 'No prices updated',
        'check_provider_settings_log_old_prices' => 'Check the provider settings and the log; the old prices are kept.',
        'add_default_instruments' => 'Add default instruments',
        'adds_main_indices_stocks_currencies_commodities' => 'Adds the main indices, stocks, currencies, commodities and crypto this site does not have yet, then fetches their prices.',
        'settings' => 'Settings',
        'add_instrument' => 'Add instrument',
    ],
    'market_instrument_form' => [
        'aapl_eur_usd_btc_usd' => 'AAPL, EUR/USD, BTC/USD',
        'price_provider_s_symbol_twelve_data' => 'The price provider\'s symbol (Twelve Data format).',
        'name_site' => 'Name on the site',
        'apple' => 'Apple',
        'digits_after_decimal_point_4_currency' => 'Digits after the decimal point (4 for currency pairs).',
        'show_ticker_bar' => 'Show in the ticker bar',
        'active' => 'Active',
        'off_hidden_site_not_refreshed' => 'Off: hidden from the site and not refreshed.',
    ],
    'market_instruments_table' => [
        'no_price_yet' => 'No price yet',
        'change' => 'Change',
        'quoted' => 'Quoted',
        'active' => 'Active',
        'ticker' => 'Ticker',
        'no_instruments_yet' => 'No instruments yet',
        'click_add_default_instruments_indices_stocks' => 'Click "Add default instruments" for indices, stocks, currencies, commodities and crypto, or add your own.',
    ],
    'errors' => [
        'exists' => 'This site already shows :symbol.',
    ],
];
