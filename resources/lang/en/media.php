<?php

declare(strict_types=1);

return [
    'media' => [
        'model' => 'media file',
        'plural' => 'media library',
        'nav' => 'Media library',
    ],
    'library_picker' => [
        'choose_library' => 'Choose from library',
        'choose_media_library' => 'Choose from the media library',
        'newest_images_listed_type_search_title' => 'The newest images are listed; type to search by title, alt text or file name.',
        'use_image' => 'Use this image',
        'image' => 'Image',
        'no_library_image_matches' => 'No library image matches.',
    ],
    'media_delete_action' => [
        'file_not_deleted' => 'File not deleted',
    ],
    'edit_media' => [
        'open_file' => 'Open file',
    ],
    'list_media' => [
        'upload' => 'Upload',
        'upload_media_library' => 'Upload to the media library',
        'images_jpeg_png_webp_gif_avif' => 'Images (JPEG, PNG, WebP, GIF, AVIF) and videos (MP4, WebM). Photos are saved as WebP.',
    ],
    'media_form' => [
        'finding_file_library' => 'For finding the file in the library.',
        'alt_text' => 'Alt text',
        'describe_image_screen_readers_image_search' => 'Describe the image for screen readers and image search. Filled in when the image is picked for an article.',
        'photo_reuters' => 'Photo: Reuters',
        'url' => 'URL',
        'type' => 'Type',
        'uploaded' => 'Uploaded',
        'texts' => 'Texts',
        'where_used' => 'Where used',
        'file' => 'File',
    ],
    'media_table' => [
        'no_media_yet' => 'No media yet',
        'images_uploaded_anywhere_dashboard_appear_here' => 'Images uploaded anywhere in this dashboard appear here. Use "Upload" to add files straight to the library.',
        'open_file' => 'Open file',
    ],
    'delete' => [
        'unused' => 'The file is not used anywhere. It will be removed from the site for good.',
        'used' => 'This file is used by :usages, so it cannot be deleted. Replace it there first.',
        'still_used' => 'This file is still used by :usages. Replace it there first.',
        'and_more' => 'and :count more',
    ],
    'uploaded' => '{1} 1 file uploaded|[2,*] :count files uploaded',
    'usage' => [
        'types' => [
            'article' => 'Article',
            'page' => 'Page',
            'category' => 'Category',
            'tag' => 'Tag',
            'author' => 'Author',
            'setting' => 'Site setting',
        ],
        'fields' => [
            'featured_image' => 'featured image',
            'body' => 'article text',
            'page_body' => 'page text',
            'image' => 'image',
            'avatar' => 'photo',
            'og_image' => 'share image',
            'twitter_image' => 'X (Twitter) image',
        ],
    ],
];
