<?php

declare(strict_types=1);

return [
    'media' => [
        'model' => 'ملف وسائط',
        'plural' => 'مكتبة الوسائط',
        'nav' => 'مكتبة الوسائط',
    ],
    'library_picker' => [
        'choose_library' => 'اختيار من المكتبة',
        'choose_media_library' => 'اختيار من مكتبة الوسائط',
        'newest_images_listed_type_search_title' => 'تظهر أحدث الصور؛ اكتب للبحث بالعنوان أو النص البديل أو اسم الملف.',
        'use_image' => 'استخدام هذه الصورة',
        'image' => 'الصورة',
        'no_library_image_matches' => 'لا توجد صورة مطابقة في المكتبة.',
    ],
    'media_delete_action' => [
        'file_not_deleted' => 'لم يتم حذف الملف',
    ],
    'edit_media' => [
        'open_file' => 'فتح الملف',
    ],
    'list_media' => [
        'upload' => 'رفع',
        'upload_media_library' => 'رفع إلى مكتبة الوسائط',
        'images_jpeg_png_webp_gif_avif' => 'صور (JPEG، PNG، WebP، GIF، AVIF) وفيديو (MP4، WebM). تُحفظ الصور بصيغة WebP.',
    ],
    'media_form' => [
        'finding_file_library' => 'للعثور على الملف في المكتبة.',
        'alt_text' => 'النص البديل',
        'describe_image_screen_readers_image_search' => 'صِف الصورة لقارئات الشاشة وبحث الصور. يُملأ عند اختيار الصورة لمقال.',
        'photo_reuters' => 'Photo: Reuters',
        'url' => 'الرابط',
        'type' => 'النوع',
        'uploaded' => 'تاريخ الرفع',
        'texts' => 'النصوص',
        'where_used' => 'أماكن الاستخدام',
        'file' => 'الملف',
    ],
    'media_table' => [
        'no_media_yet' => 'لا توجد وسائط بعد',
        'images_uploaded_anywhere_dashboard_appear_here' => 'الصور المرفوعة في أي مكان في لوحة التحكم تظهر هنا. استخدم "رفع" لإضافة ملفات مباشرة إلى المكتبة.',
        'open_file' => 'فتح الملف',
    ],
    'delete' => [
        'unused' => 'الملف غير مستخدم في أي مكان. سيُحذف من الموقع نهائيًا.',
        'used' => 'هذا الملف مستخدم في :usages، لذا لا يمكن حذفه. استبدله هناك أولًا.',
        'still_used' => 'هذا الملف ما زال مستخدمًا في :usages. استبدله هناك أولًا.',
        'and_more' => 'و:count غيرها',
    ],
    'uploaded' => '{1} تم رفع ملف واحد|[2,10] تم رفع :count ملفات|[11,*] تم رفع :count ملف',
    'usage' => [
        'types' => [
            'article' => 'مقال',
            'page' => 'صفحة',
            'category' => 'تصنيف',
            'tag' => 'وسم',
            'author' => 'كاتب',
            'setting' => 'إعداد الموقع',
        ],
        'fields' => [
            'featured_image' => 'الصورة الرئيسية',
            'body' => 'نص المقال',
            'page_body' => 'نص الصفحة',
            'image' => 'الصورة',
            'avatar' => 'الصورة الشخصية',
            'og_image' => 'صورة المشاركة',
            'twitter_image' => 'صورة X (تويتر)',
        ],
    ],
];
