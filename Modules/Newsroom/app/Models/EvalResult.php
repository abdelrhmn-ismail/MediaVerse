<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One topic of one eval run of the writer.
 *
 * @property string $run
 * @property string $prompt_version
 * @property string $topic
 * @property int $score
 * @property array<string, int>|null $parts
 */
class EvalResult extends Model
{
    protected $table = 'newsroom_evals';

    protected $guarded = ['id'];

    protected $casts = [
        'parts' => 'array',
        'problems' => 'array',
    ];
}
