<?php

declare(strict_types=1);

namespace Modules\Seo\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphOne;
use Modules\Seo\Models\SeoMeta;

/**
 * For content models that have SEO data (articles, categories, tags, authors).
 * The SEO row is deleted with the model.
 */
trait HasSeo
{
    public static function bootHasSeo(): void
    {
        static::deleted(function ($model): void {
            if (! method_exists($model, 'isForceDeleting') || $model->isForceDeleting()) {
                $model->seo()->delete();
            }
        });
    }

    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }
}
