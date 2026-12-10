<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Articles\Models\Article;
use Modules\Newsroom\Enums\HeadlineTestStatus;

/**
 * One headline test (HeadlineTestService).
 *
 * @property int $id
 * @property int $article_id
 * @property HeadlineTestStatus $status
 * @property string $title_a
 * @property string $title_b
 * @property string $showing
 * @property \Illuminate\Support\Carbon $switched_at
 * @property \Illuminate\Support\Carbon $ends_at
 * @property list<array{variant: string, from: string, to: string, list_views: int, clicks: int}>|null $periods
 * @property string|null $winner
 * @property string|null $result
 * @property-read Article|null $article
 */
class HeadlineTest extends Model
{
    protected $table = 'newsroom_headline_tests';

    protected $guarded = ['id'];

    protected $casts = [
        'status' => HeadlineTestStatus::class,
        'switched_at' => 'datetime',
        'ends_at' => 'datetime',
        'periods' => 'array',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /** @return array{a: array{list_views: int, clicks: int}, b: array{list_views: int, clicks: int}} */
    public function totals(): array
    {
        $totals = ['a' => ['list_views' => 0, 'clicks' => 0], 'b' => ['list_views' => 0, 'clicks' => 0]];

        foreach ((array) $this->periods as $period) {
            $v = $period['variant'] === 'b' ? 'b' : 'a';
            $totals[$v]['list_views'] += (int) $period['list_views'];
            $totals[$v]['clicks'] += (int) $period['clicks'];
        }

        return $totals;
    }
}
