<?php

declare(strict_types=1);

namespace Modules\Seo\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/**
 * schema.org types offered for articles.
 */
enum SchemaType: string implements HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'schema_type';

    case NewsArticle = 'NewsArticle';
    case AnalysisNewsArticle = 'AnalysisNewsArticle';
    case OpinionNewsArticle = 'OpinionNewsArticle';
    case ReportageNewsArticle = 'ReportageNewsArticle';
    case BackgroundNewsArticle = 'BackgroundNewsArticle';
    case ReviewNewsArticle = 'ReviewNewsArticle';
    case Article = 'Article';
    case BlogPosting = 'BlogPosting';
    case HowTo = 'HowTo';
    case FAQPage = 'FAQPage';

}
