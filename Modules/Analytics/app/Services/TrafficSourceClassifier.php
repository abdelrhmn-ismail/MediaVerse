<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use Illuminate\Support\Str;
use Modules\Analytics\Data\PageViewData;
use Modules\Analytics\Enums\SourceType;
use Spyc;

/**
 * Works out where a visit came from: UTM tags, ad click ids, search engines,
 * social networks (matomo/searchengine-and-social-list), email or other websites.
 */
class TrafficSourceClassifier
{
    protected const EMAIL_MEDIUMS = ['email', 'e-mail', 'newsletter', 'mail'];

    protected const SOCIAL_MEDIUMS = ['social', 'social-network', 'social-media', 'sm', 'social_media'];

    /** @var array<string, array{name: string, params: list<string>}>|null host pattern => engine */
    protected static ?array $searchEngines = null;

    /** @var array<string, string>|null host pattern => network */
    protected static ?array $socialNetworks = null;

    /**
     * @return array{source_type: SourceType, referrer_host: ?string, referrer_url: ?string, search_engine: ?string,
     *     search_keyword: ?string, social_network: ?string, utm_source: ?string, utm_medium: ?string,
     *     utm_campaign: ?string, utm_term: ?string, utm_content: ?string, click_id_network: ?string, is_internal: bool}
     */
    public function classify(PageViewData $data): array
    {
        $query = $data->query();
        $referrerHost = $this->host($data->referrer);
        $isInternal = $referrerHost !== null && $this->isOwnHost($referrerHost, $data->siteHosts);

        $result = [
            'source_type' => SourceType::Direct,
            'referrer_host' => $isInternal ? null : $referrerHost,
            'referrer_url' => $isInternal || $data->referrer === null ? null : Str::limit($data->referrer, 2000, ''),
            'search_engine' => null,
            'search_keyword' => null,
            'social_network' => null,
            'utm_source' => $this->clean($query['utm_source'] ?? null),
            'utm_medium' => $this->clean($query['utm_medium'] ?? null),
            'utm_campaign' => $this->clean($query['utm_campaign'] ?? null),
            'utm_term' => $this->clean($query['utm_term'] ?? null),
            'utm_content' => $this->clean($query['utm_content'] ?? null),
            'click_id_network' => $this->clickIdNetwork($query),
            'is_internal' => $isInternal,
        ];

        if (! $isInternal && $referrerHost !== null) {
            $engine = $this->matchSearchEngine($referrerHost);
            $keyword = $engine ? $this->keyword($data->referrer, $engine['params']) : null;
            $network = $this->matchSocialNetwork($referrerHost);

            // Some networks (Facebook, ...) are in both lists: social unless it was really a search.
            if ($engine && ($network === null || $keyword !== null)) {
                $result['source_type'] = SourceType::Search;
                $result['search_engine'] = $engine['name'];
                $result['search_keyword'] = $keyword;
            } elseif ($network !== null) {
                $result['source_type'] = SourceType::Social;
                $result['social_network'] = $network;
            } elseif ($this->isEmailHost($referrerHost)) {
                $result['source_type'] = SourceType::Email;
            } else {
                $result['source_type'] = SourceType::Referral;
            }
        }

        // Tagged links win over the referrer.
        $medium = Str::lower((string) $result['utm_medium']);

        if ($result['utm_source'] !== null || $result['utm_medium'] !== null || $result['utm_campaign'] !== null) {
            $result['source_type'] = match (true) {
                in_array($medium, self::EMAIL_MEDIUMS, true) => SourceType::Email,
                in_array($medium, self::SOCIAL_MEDIUMS, true) => SourceType::Social,
                default => SourceType::Campaign,
            };
        } elseif ($result['click_id_network'] !== null) {
            $result['source_type'] = SourceType::Campaign;
        }

        return $result;
    }

    /**
     * @return array{name: string, params: list<string>}|null
     */
    public function matchSearchEngine(string $host): ?array
    {
        foreach (self::searchEngines() as $pattern => $engine) {
            if ($this->hostMatches($host, $pattern)) {
                return $engine;
            }
        }

        return null;
    }

    public function matchSocialNetwork(string $host): ?string
    {
        foreach (self::socialNetworks() as $pattern => $network) {
            if ($this->hostMatches($host, $pattern)) {
                return $network;
            }
        }

        // Short links and apps not in the list.
        return match (true) {
            in_array($host, ['t.co', 'x.com'], true) => 'X',
            in_array($host, ['lnkd.in'], true) => 'LinkedIn',
            in_array($host, ['l.facebook.com', 'lm.facebook.com', 'm.facebook.com'], true) => 'Facebook',
            in_array($host, ['l.instagram.com'], true) => 'Instagram',
            str_ends_with($host, 'threads.net') => 'Threads',
            default => null,
        };
    }

    protected function hostMatches(string $host, string $pattern): bool
    {
        // "google.{}" in the Matomo list means any top-level domain.
        $regex = '/(^|\.)'.str_replace(['\{\}', '\*'], ['[a-z.]{2,10}', '[a-z0-9-]+'], preg_quote($pattern, '/')).'$/i';

        return (bool) preg_match($regex, $host);
    }

    /**
     * @param  list<string>  $params
     */
    protected function keyword(?string $referrer, array $params): ?string
    {
        if ($referrer === null) {
            return null;
        }

        parse_str((string) parse_url($referrer, PHP_URL_QUERY), $query);

        foreach ($params as $param) {
            if (str_starts_with($param, '/')) {
                if (@preg_match($param, $referrer, $m) && isset($m[1])) {
                    return $this->clean(urldecode($m[1]));
                }

                continue;
            }

            if (filled($query[$param] ?? null) && is_string($query[$param])) {
                return $this->clean($query[$param]);
            }
        }

        return null; // Most engines hide the keyword today (HTTPS).
    }

    /**
     * @param  array<string, string>  $query
     */
    protected function clickIdNetwork(array $query): ?string
    {
        foreach (config('analytics.click_ids', []) as $param => $network) {
            if (filled($query[$param] ?? null)) {
                return $network;
            }
        }

        return null;
    }

    protected function isEmailHost(string $host): bool
    {
        foreach (config('analytics.email_hosts', []) as $emailHost) {
            if ($host === $emailHost || str_contains($host, $emailHost)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $siteHosts
     */
    protected function isOwnHost(string $host, array $siteHosts): bool
    {
        return in_array($host, $siteHosts, true);
    }

    protected function host(?string $url): ?string
    {
        $host = $url ? parse_url($url, PHP_URL_HOST) : null;

        return is_string($host) && $host !== '' ? Str::lower(preg_replace('/^www\./', '', $host)) : null;
    }

    protected function clean(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : Str::limit($value, 250, '');
    }

    /**
     * @return array<string, array{name: string, params: list<string>}>
     */
    protected static function searchEngines(): array
    {
        if (self::$searchEngines !== null) {
            return self::$searchEngines;
        }

        $engines = [];

        foreach (Spyc::YAMLLoad(base_path('vendor/matomo/searchengine-and-social-list/SearchEngines.yml')) as $name => $definitions) {
            foreach ((array) $definitions as $definition) {
                foreach ((array) ($definition['urls'] ?? []) as $url) {
                    $engines[Str::lower(preg_replace('/^www\./', '', (string) $url))] ??= [
                        'name' => (string) $name,
                        'params' => array_values(array_map('strval', (array) ($definition['params'] ?? []))),
                    ];
                }
            }
        }

        return self::$searchEngines = $engines;
    }

    /**
     * @return array<string, string>
     */
    protected static function socialNetworks(): array
    {
        if (self::$socialNetworks !== null) {
            return self::$socialNetworks;
        }

        $networks = [];

        foreach (Spyc::YAMLLoad(base_path('vendor/matomo/searchengine-and-social-list/Socials.yml')) as $name => $hosts) {
            foreach ((array) $hosts as $host) {
                $networks[Str::lower(preg_replace('/^www\./', '', (string) $host))] ??= (string) $name;
            }
        }

        return self::$socialNetworks = $networks;
    }
}
