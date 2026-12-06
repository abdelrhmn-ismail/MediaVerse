<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use Throwable;

/**
 * Country / region / city from an IP, using the DB-IP City Lite database
 * (downloaded by analytics:update-geoip). Returns null when the database is missing.
 *
 * IP geolocation by DB-IP (https://db-ip.com), licensed under CC BY 4.0.
 */
class GeoIpService
{
    protected ?Reader $reader = null;

    /**
     * @return array{country_code: ?string, country_name: ?string, region: ?string, city: ?string, timezone: ?string}|null
     */
    public function lookup(?string $ip): ?array
    {
        if (blank($ip) || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        $reader = $this->reader();

        if ($reader === null) {
            return null;
        }

        try {
            $record = $reader->city($ip);
        } catch (AddressNotFoundException) {
            return null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }

        return [
            'country_code' => $record->country->isoCode,
            'country_name' => $record->country->name,
            'region' => $record->mostSpecificSubdivision->name,
            'city' => $record->city->name,
            'timezone' => $record->location->timeZone,
        ];
    }

    public function databaseExists(): bool
    {
        return is_file((string) config('analytics.geoip.database'));
    }

    protected function reader(): ?Reader
    {
        if ($this->reader === null && $this->databaseExists()) {
            $this->reader = new Reader((string) config('analytics.geoip.database'));
        }

        return $this->reader;
    }
}
