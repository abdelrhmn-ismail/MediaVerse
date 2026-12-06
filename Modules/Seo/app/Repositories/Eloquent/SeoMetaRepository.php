<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Model;
use Modules\Seo\Models\SeoMeta;
use Modules\Seo\Repositories\Contracts\SeoMetaRepositoryInterface;

class SeoMetaRepository implements SeoMetaRepositoryInterface
{
    public function findFor(Model $seoable): ?SeoMeta
    {
        return $seoable->seo()->first();
    }

    public function saveFor(Model $seoable, array $attributes): SeoMeta
    {
        $seo = $seoable->seo()->firstOrNew();
        $seo->fill($attributes)->save();

        $seoable->setRelation('seo', $seo);

        return $seo;
    }
}
