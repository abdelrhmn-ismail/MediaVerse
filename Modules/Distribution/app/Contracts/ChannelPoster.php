<?php

declare(strict_types=1);

namespace Modules\Distribution\Contracts;

use Modules\Distribution\Channels\PostResult;
use Modules\Distribution\Channels\SocialPost;

/**
 * Posts an article to one social channel (Telegram channel, Bluesky account, Facebook page).
 * $settings is the site's "distribution" settings group, secrets already decrypted.
 * Both methods throw when the channel refuses; the caller keeps the error.
 */
interface ChannelPoster
{
    /** @param  array<string, mixed>  $settings */
    public function post(SocialPost $post, array $settings): PostResult;

    /**
     * Checks the credentials without posting anything.
     *
     * @param  array<string, mixed>  $settings
     * @return string what was found (English, shown to the admin as is: account or channel name)
     */
    public function verify(array $settings): string;
}
