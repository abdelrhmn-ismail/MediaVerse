<?php

declare(strict_types=1);

use Modules\Integrations\Integrations;

return [
    'name' => 'Integrations',

    /*
    | Every outside service, in the order shown in the admin. Each one is a tab on the page of its
    | group (Modules\Integrations\Enums\IntegrationGroup). Keys are entered in the admin, never in .env.
    */
    'list' => [
        Integrations\Ai\AiChainIntegration::class,
        Integrations\Ai\GroqIntegration::class,
        Integrations\Ai\OpenRouterIntegration::class,
        Integrations\Ai\GeminiIntegration::class,
        Integrations\Ai\OpenAiIntegration::class,
        Integrations\Ai\ClaudeIntegration::class,
        Integrations\Storage\R2Integration::class,
        Integrations\Email\MailIntegration::class,
        Integrations\Content\UnsplashIntegration::class,
        Integrations\Content\TrendSourcesIntegration::class,
        Integrations\Markets\TwelveDataIntegration::class,
        Integrations\Markets\EventCalendarsIntegration::class,
        Integrations\Seo\SearchConsoleIntegration::class,
        Integrations\Seo\PageSpeedIntegration::class,
        Integrations\Channels\TelegramIntegration::class,
        Integrations\Channels\WebPushIntegration::class,
    ],
];
