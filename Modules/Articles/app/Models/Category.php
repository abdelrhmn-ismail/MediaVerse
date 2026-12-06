<?php

declare(strict_types=1);

namespace Modules\Articles\Models;

use Modules\Core\Themes\ThemeManager;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Seo\Concerns\HasSeo;

/**
 * A category; with a parent it is a sub-category (max 2 levels).
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property string $slug
 * @property-read Category|null $parent
 */
class Category extends Model
{
    use HasSeo;

    protected $fillable = [
        'parent_id', 'name', 'slug', 'description', 'color', 'image',
        'sort_order', 'is_active', 'show_in_menu', 'is_featured',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'show_in_menu' => 'boolean',
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    /**
     * "Crypto › Bitcoin" for sub-categories, "Crypto" for main ones.
     */
    public function fullName(): string
    {
        return $this->parent ? $this->parent->name.' › '.$this->name : $this->name;
    }

    /**
     * URL path on the site: "crypto" or "crypto/bitcoin".
     */
    public function path(): string
    {
        return $this->parent ? $this->parent->slug.'/'.$this->slug : $this->slug;
    }

    public function url(): string
    {
        return '/'.$this->path();
    }

    public function imageUrl(): ?string
    {
        return ThemeManager::mediaUrl($this->image);
    }
}
