<?php

declare(strict_types=1);

return [
    'market_settings' => [
        'title' => 'الأسواق',
        'nav' => 'الأسواق',
        'source' => 'الأسعار من :provider وتتحدّث كل :minutes دقيقة.',
        'source_demo' => 'الأسعار من :provider (أسعار تجريبية، مكتوب عليها "Demo prices" في الموقع) وتتحدّث كل :minutes دقيقة.',
        'show_market_prices_site' => 'عرض أسعار الأسواق في هذا الموقع',
        'off_no_ticker_no_markets_section' => 'متوقف: لا شريط أسعار ولا قسم أسواق ولا صفحة ‎/markets.',
        'ticker_bar_every_page' => 'شريط الأسعار في كل صفحة',
        'markets_page_markets' => 'صفحة الأسواق (‎/markets)',
        'home_page_markets_section_links' => 'قسم الأسواق في الصفحة الرئيسية يربط إليها.',
        'markets' => 'الأسواق',
        'market_prices' => 'أسعار الأسواق',
    ],
    'market_instrument' => [
        'model' => 'أداة مالية',
        'plural' => 'الأدوات المالية',
        'nav' => 'الأسواق',
    ],
    'list_market_instruments' => [
        'subheading_on' => 'الأسعار من :provider، وتظهر في الموقع.',
        'subheading_off' => 'الأسعار من :provider، ولا تظهر في الموقع (شغّلها من الإعدادات › الأسواق).',
        'updated' => '{1} تم تحديث سعر واحد|[2,*] تم تحديث :count سعرًا',
        'added' => '{1} أُضيفت أداة واحدة|[2,*] أُضيفت :count أداة',
        'all_there' => 'كل الأدوات الافتراضية موجودة بالفعل',
        'refresh_prices_now' => 'تحديث الأسعار الآن',
        'no_prices_updated' => 'لم يُحدَّث أي سعر',
        'check_provider_settings_log_old_prices' => 'راجع إعدادات المزوّد والسجل؛ الأسعار القديمة باقية.',
        'add_default_instruments' => 'إضافة الأدوات الافتراضية',
        'adds_main_indices_stocks_currencies_commodities' => 'يضيف المؤشرات والأسهم والعملات والسلع والعملات الرقمية الأساسية غير الموجودة في هذا الموقع، ثم يجلب أسعارها.',
        'settings' => 'الإعدادات',
        'add_instrument' => 'إضافة أداة',
    ],
    'market_instrument_form' => [
        'aapl_eur_usd_btc_usd' => 'AAPL, EUR/USD, BTC/USD',
        'price_provider_s_symbol_twelve_data' => 'رمز مزوّد الأسعار (بصيغة Twelve Data).',
        'name_site' => 'الاسم في الموقع',
        'apple' => 'Apple',
        'digits_after_decimal_point_4_currency' => 'عدد الأرقام بعد العلامة العشرية (4 لأزواج العملات).',
        'show_ticker_bar' => 'عرض في شريط الأسعار',
        'active' => 'نشط',
        'off_hidden_site_not_refreshed' => 'متوقف: مخفي من الموقع ولا يتحدّث.',
    ],
    'market_instruments_table' => [
        'no_price_yet' => 'لا يوجد سعر بعد',
        'change' => 'التغيّر',
        'quoted' => 'وقت السعر',
        'active' => 'نشط',
        'ticker' => 'شريط الأسعار',
        'no_instruments_yet' => 'لا توجد أدوات بعد',
        'click_add_default_instruments_indices_stocks' => 'اضغط "إضافة الأدوات الافتراضية" للمؤشرات والأسهم والعملات والسلع والعملات الرقمية، أو أضف أدواتك.',
    ],
    'errors' => [
        'exists' => 'هذا الموقع يعرض :symbol بالفعل.',
    ],
];
