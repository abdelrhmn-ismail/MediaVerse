<?php

declare(strict_types=1);

return [
    'page' => [
        'model' => 'page',
        'plural' => 'pages',
        'nav' => 'Pages',
    ],
    'navigation' => [
        'title' => 'Navigation',
        'nav' => 'Navigation',
        'save_menus' => 'Save menus',
        'menus_not_saved' => 'Menus not saved',
        'menus_saved' => 'Menus saved',
        'sub_links' => 'Sub-links',
        'links' => 'Links to',
        'category' => 'Category',
        'page' => 'Page',
        'url' => 'URL',
        'https_path' => 'https://… or /path',
        'open_new_tab' => 'Open in a new tab',
        'shown' => 'Shown',
        'links_site_header_footer_menu_no' => 'The links in the site header and footer. A menu with no links shows the main categories.',
        'header_help' => 'The main menu under the site name. A link can have sub-links, shown as a dropdown.',
        'footer_help' => 'Links in the site footer, e.g. About, Contact, Privacy policy.',
        'add_link' => 'Add link',
        'add_sub_link' => 'Add sub-link',
        'label_help_url' => 'Shown in the menu.',
        'label_help' => 'Empty = the category name or page title.',
        'new_link' => 'New link',
    ],
    'edit_page' => [
        'view_site' => 'View on site',
    ],
    'list_pages' => [
        'add_page' => 'Add page',
    ],
    'page_form' => [
        'page_url_e_g_about_cannot' => 'The page URL, e.g. "about". It cannot be the slug of a category or a site path such as "search" or "newsletter".',
        'text' => 'Text',
        'draft_pages_not_site' => 'Draft pages are not on the site.',
        'publish_date' => 'Publish date',
        'empty_now_when_published' => 'Empty = now, when published.',
        'seo' => 'SEO',
        'content' => 'Content',
        'publish' => 'Publish',
    ],
    'pages_table' => [
        'published' => 'Published',
        'updated' => 'Updated',
        'no_pages_yet' => 'No pages yet',
        'add_pages_every_site_needs_about' => 'Add the pages every site needs: About, Contact, Privacy policy, Terms of use.',
        'view_site' => 'View on site',
    ],
    'errors' => [
        'enter_title_slug' => 'Enter a title or a slug.',
        'footer_links_cannot_have_sub_links' => 'Footer links cannot have sub-links.',
        'pick_category' => 'Pick a category.',
        'pick_page' => 'Pick a page.',
        'enter_full_url_https_path_site' => 'Enter a full URL (https://...) or a path on this site (/...).',
        'custom_link_needs_label' => 'A custom link needs a label.',
        'pick_what_link_points' => 'Pick what the link points to.',
        'reserved' => '":slug" is used by the site itself. Pick another slug.',
        'category_slug' => 'A category already uses ":slug". Pick another slug.',
    ],
];
