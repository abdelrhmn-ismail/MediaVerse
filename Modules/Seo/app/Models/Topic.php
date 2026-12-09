<?php

declare(strict_types=1);

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A topic hub page of a site (/topic/{slug}).
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property list<string>|null $terms
 * @property string|null $intro
 * @property string|null $market_symbol
 * @property bool $is_active
 */
class Topic extends Model
{
    protected $table = 'topics';

    protected $guarded = ['id'];

    protected $casts = [
        'terms' => 'array',
        'is_active' => 'boolean',
    ];

    public function url(): string
    {
        return '/topic/'.$this->slug;
    }

    /** @return list<string> the words that match articles: the terms, or the name when there are none */
    public function matchTerms(): array
    {
        $terms = array_values(array_filter(array_map(static fn ($t): string => trim((string) $t), (array) $this->terms)));

        return $terms !== [] ? $terms : [$this->name];
    }
}
