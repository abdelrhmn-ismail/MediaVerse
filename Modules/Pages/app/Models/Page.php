<?php

declare(strict_types=1);

namespace Modules\Pages\Models;

use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Pages\Enums\PageStatus;
use Modules\Pages\Enums\PageTemplate;
use Modules\Seo\Concerns\HasSeo;

/**
 * A static page of the site (About, Contact, Privacy, ...), shown at "/{slug}".
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|array|null $body
 * @property PageStatus $status
 * @property PageTemplate $template
 * @property Carbon|null $published_at
 */
class Page extends Model
{
    use HasSeo;

    protected $fillable = ['title', 'slug', 'body', 'status', 'template', 'published_at'];

    protected $casts = [
        'status' => PageStatus::class,
        'template' => PageTemplate::class,
        'published_at' => 'datetime',
    ];

    /** Published and live (published_at reached). */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', PageStatus::Published)->where('published_at', '<=', now());
    }

    public function isLive(): bool
    {
        return $this->status === PageStatus::Published && $this->published_at?->isPast();
    }

    /** URL path on the site: the slug ("about"). */
    public function path(): string
    {
        return $this->slug;
    }

    /** Relative URL on the site: "/about". */
    public function url(): string
    {
        return '/'.$this->path();
    }

    /** The body as HTML, ready to print (written by admins in the rich editor). */
    public function bodyHtml(): string
    {
        $body = $this->body;

        if (blank($body)) {
            return '';
        }

        return RichContentRenderer::make(is_string($body) && str_starts_with(ltrim($body), '{') ? json_decode($body, true) : $body)->toHtml();
    }
}
