<?php

declare(strict_types=1);

return [
    'page' => [
        'model' => 'صفحة',
        'plural' => 'الصفحات',
        'nav' => 'الصفحات',
    ],
    'navigation' => [
        'title' => 'القوائم',
        'nav' => 'القوائم',
        'save_menus' => 'حفظ القوائم',
        'menus_not_saved' => 'لم يتم حفظ القوائم',
        'menus_saved' => 'تم حفظ القوائم',
        'sub_links' => 'روابط فرعية',
        'links' => 'يشير إلى',
        'category' => 'التصنيف',
        'page' => 'الصفحة',
        'url' => 'الرابط',
        'https_path' => 'https://… أو /path',
        'open_new_tab' => 'فتح في تبويب جديد',
        'shown' => 'ظاهر',
        'links_site_header_footer_menu_no' => 'روابط الهيدر والفوتر في الموقع. القائمة الفارغة تعرض التصنيفات الرئيسية.',
        'header_help' => 'القائمة الرئيسية تحت اسم الموقع. يمكن أن يكون للرابط روابط فرعية تظهر كقائمة منسدلة.',
        'footer_help' => 'روابط في فوتر الموقع، مثل من نحن، اتصل بنا، سياسة الخصوصية.',
        'add_link' => 'إضافة رابط',
        'add_sub_link' => 'إضافة رابط فرعي',
        'label_help_url' => 'يظهر في القائمة.',
        'label_help' => 'فارغ = اسم التصنيف أو عنوان الصفحة.',
        'new_link' => 'رابط جديد',
    ],
    'edit_page' => [
        'view_site' => 'عرض على الموقع',
    ],
    'list_pages' => [
        'add_page' => 'إضافة صفحة',
    ],
    'page_form' => [
        'page_url_e_g_about_cannot' => 'رابط الصفحة، مثلًا "about". لا يمكن أن يكون رابط تصنيف أو مسارًا في الموقع مثل "search" أو "newsletter".',
        'text' => 'النص',
        'draft_pages_not_site' => 'صفحات المسودة لا تظهر على الموقع.',
        'publish_date' => 'تاريخ النشر',
        'empty_now_when_published' => 'فارغ = الآن، عند النشر.',
        'seo' => 'السيو',
        'content' => 'المحتوى',
        'publish' => 'النشر',
    ],
    'pages_table' => [
        'published' => 'منشور',
        'updated' => 'آخر تعديل',
        'no_pages_yet' => 'لا توجد صفحات بعد',
        'add_pages_every_site_needs_about' => 'أضف الصفحات التي يحتاجها كل موقع: من نحن، اتصل بنا، سياسة الخصوصية، شروط الاستخدام.',
        'view_site' => 'عرض على الموقع',
    ],
    'errors' => [
        'enter_title_slug' => 'أدخل عنوانًا أو رابطًا مختصرًا.',
        'footer_links_cannot_have_sub_links' => 'روابط الفوتر لا يمكن أن تحتوي على روابط فرعية.',
        'pick_category' => 'اختر تصنيفًا.',
        'pick_page' => 'اختر صفحة.',
        'enter_full_url_https_path_site' => 'أدخل رابطًا كاملًا (https://...) أو مسارًا في هذا الموقع (/...).',
        'custom_link_needs_label' => 'الرابط المخصص يحتاج إلى اسم.',
        'pick_what_link_points' => 'اختر إلى أين يشير الرابط.',
        'reserved' => '"‎:slug" يستخدمه الموقع نفسه. اختر رابطًا مختصرًا آخر.',
        'category_slug' => 'هناك تصنيف يستخدم "‎:slug" بالفعل. اختر رابطًا مختصرًا آخر.',
    ],
];
