<?php

declare(strict_types=1);

return [
    'activity_action' => [
        'label' => [
            'created' => 'إنشاء',
            'updated' => 'تعديل',
            'published' => 'نشر',
            'deleted' => 'حذف',
            'restored' => 'استرجاع',
        ],
    ],
    'admin_role' => [
        'label' => [
            'super_admin' => 'مدير عام',
            'editor' => 'محرر',
            'writer' => 'كاتب',
        ],
    ],
    'event_type' => [
        'label' => [
            'search' => 'عمليات البحث',
            'newsletter_signup' => 'الاشتراك في النشرة',
            'comment' => 'التعليقات',
            'outbound_click' => 'النقرات على روابط خارجية',
            'share_click' => 'نقرات المشاركة',
        ],
    ],
    'analytics_source_type' => [
        'label' => [
            'direct' => 'مباشر',
            'search' => 'محركات البحث',
            'social' => 'الشبكات الاجتماعية',
            'referral' => 'مواقع أخرى',
            'email' => 'البريد / النشرة',
            'campaign' => 'الحملات والإعلانات',
            'ai' => 'مساعدات الذكاء الاصطناعي',
            'news' => 'Google News / Discover',
        ],
    ],
    'article_status' => [
        'label' => [
            'draft' => 'مسودة',
            'pending' => 'بانتظار المراجعة',
            'scheduled' => 'مجدول',
            'published' => 'منشور',
            'archived' => 'مؤرشف',
        ],
    ],
    'comment_status' => [
        'label' => [
            'pending' => 'بانتظار الموافقة',
            'approved' => 'مقبول',
            'spam' => 'سبام',
        ],
    ],
    'site_niche' => [
        'label' => [
            'business' => 'المال والأعمال',
            'gaming' => 'الألعاب',
            'news' => 'أخبار عامة',
        ],
    ],
    'site_status' => [
        'label' => [
            'active' => 'يعمل',
            'draft' => 'مسودة',
            'maintenance' => 'صيانة',
        ],
    ],
    'integration_group' => [
        'label' => [
            'ai' => 'مزودو الذكاء الاصطناعي',
            'storage' => 'التخزين',
            'email' => 'البريد الإلكتروني',
            'content-sources' => 'مصادر المحتوى',
            'market-data' => 'بيانات الأسواق',
            'seo' => 'SEO',
            'channels' => 'القنوات',
        ],
        'description' => [
            'ai' => 'الذكاء الاصطناعي الذي يكتب لغرفة الأخبار. تتم تجربة المزودين المجانيين بالترتيب؛ وعندما ينفد رصيد أحدهم يتولى التالي.',
            'storage' => 'مكان حفظ الصور والملفات المرفوعة.',
            'email' => 'طريقة إرسال المنصة للبريد (النشرة، التقارير الأسبوعية، استعادة كلمة المرور).',
            'content-sources' => 'صور مجانية والمصادر التي تقرؤها غرفة الأخبار لتجد أخبار اليوم.',
            'market-data' => 'الأسعار لشريط الأسواق وصفحاتها.',
            'seo' => 'أدوات Google التي تستخدمها المواقع في البحث (Search Console).',
            'channels' => 'بوت تيليجرام للمالك (التنبيهات وأزرار المراجعة والتقرير اليومي؛ وينشر أيضًا في قنوات تيليجرام الخاصة بالمواقع) ومفاتيح إشعارات الويب للأخبار العاجلة.',
        ],
    ],
    'integration_status' => [
        'label' => [
            'connected' => 'متصل',
            'not_tested' => 'لم يُختبر',
            'failing' => 'به مشكلة',
            'not_set' => 'غير مُعد',
            'off' => 'متوقف',
        ],
    ],
    'market_group' => [
        'label' => [
            'indices' => 'المؤشرات',
            'stocks' => 'الأسهم',
            'currencies' => 'العملات',
            'commodities' => 'السلع',
            'crypto' => 'العملات الرقمية',
        ],
    ],
    'media_type' => [
        'label' => [
            'image' => 'صور',
            'video' => 'فيديو',
            'other' => 'ملفات أخرى',
        ],
    ],
    'subscriber_status' => [
        'label' => [
            'subscribed' => 'مشترك',
            'unsubscribed' => 'ألغى الاشتراك',
        ],
    ],
    'article_type' => [
        'label' => [
            'news' => 'خبر',
            'analysis' => 'تحليل',
            'explainer' => 'شرح',
            'guide' => 'دليل',
        ],
        'purpose' => [
            'news' => 'ما حدث اليوم مع السياق',
            'analysis' => 'لماذا يهم، والأرقام، وما القادم',
            'explainer' => 'شرح موضوع من البداية',
            'guide' => 'دليل عملي أو مرجع دائم',
        ],
    ],
    'event_kind' => [
        'label' => [
            'economic' => 'تقرير اقتصادي',
            'central_bank' => 'بنك مركزي',
            'earnings' => 'نتائج أعمال',
            'release' => 'إطلاق أو إصدار',
            'other' => 'أخرى',
        ],
    ],
    'headline_test_status' => [
        'label' => [
            'running' => 'قيد التشغيل',
            'done' => 'انتهى',
            'stopped' => 'متوقف',
        ],
    ],
    'rule_trigger' => [
        'label' => [
            'views_hour' => 'مقال يتخطى N مشاهدة في ساعة',
            'views_day' => 'مقال يتخطى N مشاهدة في 24 ساعة',
            'comments' => 'مقال يحصل على N تعليق في 24 ساعة',
            'clicks_drop' => 'نقرات جوجل لمقال تنخفض N%',
            'published_in' => 'مقال يُنشر في تصنيف',
            'quiet_category' => 'تصنيف بلا مقال جديد لمدة N يوم',
        ],
    ],
    'rule_action' => [
        'label' => [
            'repost' => 'أعد نشره على قنوات الموقع',
            'telegram' => 'أرسل لي رسالة على تيليجرام',
            'feature' => 'اجعله مميزًا',
            'breaking' => 'اجعله خبرًا عاجلًا',
            'refresh' => 'اكتب تحديثًا له (ذكاء اصطناعي)',
            'plan_story' => 'خطط خبرًا جديدًا للتصنيف (غرفة الأخبار)',
        ],
    ],
    'alert_kind' => [
        'label' => [
            'visits_up' => 'زيارات أعلى',
            'visits_down' => 'زيارات أقل',
            'new_source' => 'مصدر جديد',
            'taking_off' => 'ينتشر بسرعة',
            'impressions_down' => 'انخفاض ظهور Google',
            'fact_check_spike' => 'إيقافات فحص الحقائق',
        ],
    ],

    'seo_fix_status' => [
        'label' => [
            'pending' => 'في الانتظار',
            'applied' => 'طُبّق',
            'dismissed' => 'تم التجاهل',
            'failed' => 'فشل',
        ],
    ],

    'refresh_status' => [
        'label' => [
            'pending' => 'في الانتظار',
            'applied' => 'طُبّق',
            'dismissed' => 'تم تجاهله',
            'skipped' => 'بقي كما هو',
            'failed' => 'فشل',
        ],
    ],
    'review_mode' => [
        'label' => [
            'review' => 'المراجعة أولًا (ينشره محرر)',
            'confidence' => 'النشر تلقائيًا عند الثقة (والباقي ينتظر المراجعة)',
            'auto' => 'النشر تلقائيًا',
        ],
    ],
    'newsroom_source_type' => [
        'label' => [
            'trends' => 'Google Trends',
            'rss' => 'خلاصة RSS',
            'gdelt' => 'GDELT',
        ],
    ],
    'story_status' => [
        'label' => [
            'new' => 'جديد',
            'planned' => 'في الخطة',
            'writing' => 'قيد الكتابة',
            'held' => 'موقوف للمراجعة',
            'done' => 'تم',
            'skipped' => 'متجاهل',
            'failed' => 'فشل',
        ],
    ],
    'menu_item_type' => [
        'label' => [
            'category' => 'تصنيف',
            'page' => 'صفحة',
            'url' => 'رابط مخصص',
        ],
    ],
    'menu_location' => [
        'label' => [
            'header' => 'قائمة الهيدر',
            'footer' => 'قائمة الفوتر',
        ],
    ],
    'page_status' => [
        'label' => [
            'draft' => 'مسودة',
            'published' => 'منشورة',
        ],
    ],
    'page_template' => [
        'label' => [
            'default' => 'افتراضي',
            'full_width' => 'عرض كامل',
            'contact' => 'تواصل',
        ],
        'description' => [
            'default' => 'عمود نص ضيق وسهل القراءة.',
            'full_width' => 'النص يأخذ عرض الصفحة بالكامل.',
            'contact' => 'النص مع بريد وهاتف وعنوان التواصل وروابط التواصل الاجتماعي من إعدادات الموقع.',
        ],
    ],
    'redirect_type' => [
        'label' => [
            '301' => '301 دائم',
            '302' => '302 مؤقت',
            '410' => '410 محذوف',
        ],
        'description' => [
            '301' => 'الصفحة انتقلت نهائيًا. محركات البحث تنقل ترتيبها إلى الرابط الجديد.',
            '302' => 'الصفحة في مكان آخر لفترة. محركات البحث تحتفظ بالرابط القديم.',
            '410' => 'الصفحة حُذفت عمدًا. محركات البحث تُسقطها أسرع من 404.',
        ],
    ],
    'schema_type' => [
        'label' => [
            'NewsArticle' => 'خبر',
            'AnalysisNewsArticle' => 'تحليل',
            'OpinionNewsArticle' => 'رأي',
            'ReportageNewsArticle' => 'تقرير ميداني',
            'BackgroundNewsArticle' => 'خلفية / شرح',
            'ReviewNewsArticle' => 'مراجعة',
            'Article' => 'مقال',
            'BlogPosting' => 'تدوينة',
            'HowTo' => 'دليل عملي',
            'FAQPage' => 'أسئلة شائعة',
        ],
    ],
    'distribution_channel' => [
        'label' => [
            'telegram' => 'تيليجرام',
            'bluesky' => 'بلوسكاي',
            'facebook' => 'فيسبوك',
            'push' => 'إشعارات الويب',
        ],
    ],
    'distribution_post_status' => [
        'label' => [
            'pending' => 'في الانتظار',
            'sending' => 'جارٍ الإرسال',
            'sent' => 'تم النشر',
            'failed' => 'فشل',
        ],
    ],
];
