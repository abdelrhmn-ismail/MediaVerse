<?php

declare(strict_types=1);

namespace Modules\Analytics\Data;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Everything needed to record one page view, captured from the request.
 * Serializable, so it can be passed to a queued job. The IP is used only
 * for the geo lookup and the visitor hash, and is never stored.
 */
final readonly class PageViewData
{
    /**
     * @param  array<string, string>  $headers  client hint headers (Sec-CH-UA-*) for device detection
     * @param  list<string>  $siteHosts  the site's own domains, to recognise internal navigation
     */
    public function __construct(
        public string $uuid,
        public string $url,
        public string $path,
        public ?string $referrer,
        public string $userAgent,
        public ?string $ip,
        public ?string $language,
        public ?string $visitorCookie,
        public array $headers,
        public array $siteHosts,
        public CarbonImmutable $occurredAt,
        public ?string $pageType = null,
        public ?string $viewableType = null,
        public int|string|null $viewableId = null,
        public ?string $title = null,
        public ?string $searchTerm = null,
        public ?int $searchResults = null,
    ) {
    }

    /**
     * @param  list<string>  $siteHosts
     */
    public static function fromRequest(Request $request, string $uuid, ?string $visitorCookie, array $siteHosts, array $context = []): self
    {
        return new self(
            uuid: $uuid,
            url: $request->fullUrl(),
            path: '/'.ltrim($request->path(), '/'),
            referrer: $request->headers->get('referer'),
            userAgent: (string) $request->userAgent(),
            ip: $request->ip(),
            language: self::primaryLanguage($request->headers->get('accept-language')),
            visitorCookie: $visitorCookie,
            headers: collect($request->headers->all())
                ->filter(fn ($value, string $name) => Str::startsWith($name, 'sec-ch-ua'))
                ->map(fn ($value) => is_array($value) ? (string) ($value[0] ?? '') : (string) $value)
                ->all(),
            siteHosts: $siteHosts,
            occurredAt: CarbonImmutable::now(),
            pageType: $context['page_type'] ?? null,
            viewableType: $context['viewable_type'] ?? null,
            viewableId: $context['viewable_id'] ?? null,
            title: $context['title'] ?? null,
            searchTerm: $context['search_term'] ?? null,
            searchResults: $context['search_results'] ?? null,
        );
    }

    /** @return array<string, string> */
    public function query(): array
    {
        parse_str((string) parse_url($this->url, PHP_URL_QUERY), $query);

        return array_map(fn ($value) => is_array($value) ? '' : (string) $value, $query);
    }

    protected static function primaryLanguage(?string $header): ?string
    {
        if (blank($header)) {
            return null;
        }

        return Str::limit(strtolower(trim(explode(';', explode(',', $header)[0])[0])), 10, '');
    }
}
