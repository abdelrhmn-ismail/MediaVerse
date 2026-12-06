<?php

declare(strict_types=1);

namespace Modules\Seo\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * schema.org types offered for articles.
 */
enum SchemaType: string implements HasLabel
{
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

    public function getLabel(): string
    {
        return match ($this) {
            self::NewsArticle => 'News article',
            self::AnalysisNewsArticle => 'Analysis',
            self::OpinionNewsArticle => 'Opinion',
            self::ReportageNewsArticle => 'Reportage',
            self::BackgroundNewsArticle => 'Background / explainer',
            self::ReviewNewsArticle => 'Review',
            self::Article => 'Article',
            self::BlogPosting => 'Blog post',
            self::HowTo => 'How-to guide',
            self::FAQPage => 'FAQ',
        };
    }
}
