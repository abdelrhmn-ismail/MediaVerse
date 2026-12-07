<?php

declare(strict_types=1);

namespace Modules\Core\Media;

use Filament\Forms\Components\RichEditor\RichContentRenderer;

/**
 * Turns the text written in the admin rich editor (HTML or the editor's JSON) into HTML for the
 * public site. Images inside the text get their URL from SiteMedia (local disk or Cloudflare R2),
 * built from the stored path without asking the disk, so pages stay fast on R2.
 */
class RichContent
{
    public static function toHtml(mixed $body): string
    {
        if (blank($body)) {
            return '';
        }

        if (is_string($body) && str_starts_with(ltrim($body), '{')) {
            $body = json_decode($body, true) ?? $body;
        }

        return RichContentRenderer::make($body)
            ->fileAttachmentProvider(new SiteMediaAttachments())
            ->toHtml();
    }
}
