<?php

declare(strict_types=1);

namespace Modules\Articles\Models;

use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Modules\Core\Themes\ThemeManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Authors\Models\Author;
use Modules\Seo\Concerns\HasSeo;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property ArticleStatus $status
 * @property Carbon|null $published_at
 * @property-read Category $category
 * @property-read Author|null $author
 */
class Article extends Model
{
    use HasSeo;
    use SoftDeletes;

    protected $fillable = [
        'title', 'subtitle', 'slug', 'excerpt', 'body',
        'featured_image', 'featured_image_alt', 'featured_image_caption', 'featured_image_credit',
        'category_id', 'author_id', 'status', 'published_at',
        'is_featured', 'is_breaking', 'is_sponsored', 'allow_comments',
        'word_count', 'reading_time', 'created_by', 'updated_by',
    ];

    /** Same as the column defaults, so a new model knows them before it is reloaded. */
    protected $attributes = [
        'allow_comments' => true,
    ];

    protected $casts = [
        'status' => ArticleStatus::class,
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'is_breaking' => 'boolean',
        'is_sponsored' => 'boolean',
        'allow_comments' => 'boolean',
        'word_count' => 'integer',
        'reading_time' => 'integer',
        'views_count' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * Published and live (published_at reached).
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('status', ArticleStatus::Published)->where('published_at', '<=', now());
    }

    /**
     * URL path on the site: "{category path}/{slug}", e.g. "crypto/bitcoin/btc-tops-100k".
     */
    public function path(): string
    {
        return $this->category->path().'/'.$this->slug;
    }

    public function isLive(): bool
    {
        return $this->status === ArticleStatus::Published && $this->published_at?->isPast();
    }

    /** Relative URL on the site: "/crypto/bitcoin/btc-tops-100k". */
    public function url(): string
    {
        return '/'.$this->path();
    }

    public function imageUrl(): ?string
    {
        return ThemeManager::mediaUrl($this->featured_image);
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
