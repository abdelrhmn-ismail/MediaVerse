<?php

declare(strict_types=1);

namespace Modules\Authors\Models;

use Modules\Core\Themes\ThemeManager;
use Illuminate\Database\Eloquent\Model;
use Modules\Seo\Concerns\HasSeo;

/**
 * A public author profile of the site.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property array|null $social
 * @property bool $is_active
 */
class Author extends Model
{
    use HasSeo;

    protected $fillable = ['name', 'slug', 'job_title', 'email', 'bio', 'avatar', 'social', 'admin_user_id', 'is_active'];

    protected $casts = [
        'social' => 'array',
        'is_active' => 'boolean',
    ];

    public function articles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\Modules\Articles\Models\Article::class);
    }

    public function url(): string
    {
        return '/author/'.$this->slug;
    }

    public function avatarUrl(): ?string
    {
        return ThemeManager::mediaUrl($this->avatar);
    }
}
