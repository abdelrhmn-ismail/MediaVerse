<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Contracts;

use Illuminate\Database\Eloquent\Model;
use Modules\Seo\Models\SeoMeta;

interface SeoMetaRepositoryInterface
{
    public function findFor(Model $seoable): ?SeoMeta;

    public function saveFor(Model $seoable, array $attributes): SeoMeta;
}
