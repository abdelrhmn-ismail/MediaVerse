<?php

declare(strict_types=1);

return [
    'comment' => [
        'model' => 'تعليق',
        'plural' => 'التعليقات',
        'nav' => 'التعليقات',
        'waiting_moderation' => 'بانتظار المراجعة',
    ],
    'list_comments' => [
        'all' => 'الكل',
    ],
    'comment_form' => [
        'name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'comment' => 'التعليق',
    ],
    'comments_table' => [
        'author' => 'الكاتب',
        'comment' => 'التعليق',
        'post' => 'المقال',
        'sent' => 'تاريخ الإرسال',
        'no_comments_here' => 'لا توجد تعليقات هنا',
        'readers_comment_form_under_each_post' => 'يعلّق القرّاء من النموذج أسفل كل مقال. تُشغّل التعليقات أو توقف من الإعدادات ← عام ← التعليقات.',
        'view_site' => 'عرض على الموقع',
        'unapprove' => 'إلغاء الموافقة',
        'mark_spam' => 'تحديد كسبام',
        'reply' => 'رد',
        'reply_published' => 'تم نشر الرد',
        'comment_replies_deleted' => 'سيتم حذف التعليق وردوده.',
        'reply_to' => 'رد على :name',
        'a_comment' => 'تعليق',
        'reply_help' => 'يُنشر فورًا تحت تعليق :name باسمك.',
        'bulk_done' => [
            'spam' => 'تم تحديد :count تعليق كسبام',
            'approved' => 'تمت الموافقة على :count تعليق',
            'deleted' => 'تم حذف :count تعليق',
        ],
    ],
    'errors' => [
        'comments_closed_article' => 'التعليقات مغلقة على هذا المقال.',
        'comment_replied_no_longer_available' => 'التعليق الذي ترد عليه لم يعد متاحًا.',
    ],
];
