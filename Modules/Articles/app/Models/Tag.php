<?php

declare(strict_types=1);

namespace Modules\Articles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Seo\Concerns\HasSeo;

class Tag extends Model
{
    use HasSeo;

    protected $fillable = ['name', 'slug', 'description'];

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class);
    }

    public function url(): string
    {
        return '/tag/'.$this->slug;
    }
}
