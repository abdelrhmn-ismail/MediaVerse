<?php

declare(strict_types=1);

return [
    'comment' => [
        'model' => 'comment',
        'plural' => 'comments',
        'nav' => 'Comments',
        'waiting_moderation' => 'Waiting for moderation',
    ],
    'list_comments' => [
        'all' => 'All',
    ],
    'comment_form' => [
        'name' => 'Name',
        'email' => 'Email',
        'comment' => 'Comment',
    ],
    'comments_table' => [
        'author' => 'Author',
        'comment' => 'Comment',
        'post' => 'Post',
        'sent' => 'Sent',
        'no_comments_here' => 'No comments here',
        'readers_comment_form_under_each_post' => 'Readers comment with the form under each post. Comments are on or off in Settings → General → Comments.',
        'view_site' => 'View on site',
        'unapprove' => 'Unapprove',
        'mark_spam' => 'Mark as spam',
        'reply' => 'Reply',
        'reply_published' => 'Reply published',
        'comment_replies_deleted' => 'The comment and its replies are deleted.',
        'reply_to' => 'Reply to :name',
        'a_comment' => 'a comment',
        'reply_help' => 'Published at once under :name\'s comment, with your name.',
        'bulk_done' => [
            'spam' => ':count comments marked as spam',
            'approved' => ':count comments approved',
            'deleted' => ':count comments deleted',
        ],
    ],
    'errors' => [
        'comments_closed_article' => 'Comments are closed on this article.',
        'comment_replied_no_longer_available' => 'The comment you replied to is no longer available.',
    ],
];
