<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use DeviceDetector\Cache\StaticCache;
use DeviceDetector\ClientHints;
use DeviceDetector\DeviceDetector;
use DeviceDetector\Parser\Device\AbstractDeviceParser;

/**
 * Device, OS, browser and bot detection with matomo/device-detector.
 */
class DeviceDetectionService
{
    /**
     * @param  array<string, string>  $clientHints  Sec-CH-UA-* headers
     * @return array{is_bot: bool, bot_name: ?string, bot_category: ?string, device_type: ?string, device_brand: ?string,
     *     device_model: ?string, os_name: ?string, os_version: ?string, browser_name: ?string, browser_version: ?string, browser_engine: ?string}
     */
    public function detect(string $userAgent, array $clientHints = []): array
    {
        AbstractDeviceParser::setVersionTruncation(AbstractDeviceParser::VERSION_TRUNCATION_MINOR);

        $detector = new DeviceDetector($userAgent, ClientHints::factory($clientHints));
        $detector->setCache(new StaticCache());
        $detector->parse();

        if ($userAgent === '' || $detector->isBot()) {
            $bot = $detector->getBot();

            return [
                'is_bot' => true,
                'bot_name' => is_array($bot) ? ($bot['name'] ?? null) : null,
                'bot_category' => is_array($bot) ? ($bot['category'] ?? null) : null,
            ] + array_fill_keys(['device_type', 'device_brand', 'device_model', 'os_name', 'os_version', 'browser_name', 'browser_version', 'browser_engine'], null);
        }

        return [
            'is_bot' => false,
            'bot_name' => null,
            'bot_category' => null,
            'device_type' => $this->nullIfEmpty($detector->getDeviceName()) ?? 'unknown',
            'device_brand' => $this->nullIfEmpty($detector->getBrandName()),
            'device_model' => $this->nullIfEmpty($detector->getModel()),
            'os_name' => $this->nullIfEmpty((string) $detector->getOs('name')),
            'os_version' => $this->nullIfEmpty((string) $detector->getOs('version')),
            'browser_name' => $this->nullIfEmpty((string) $detector->getClient('name')),
            'browser_version' => $this->nullIfEmpty((string) $detector->getClient('version')),
            'browser_engine' => $this->nullIfEmpty((string) $detector->getClient('engine')),
        ];
    }

    protected function nullIfEmpty(string $value): ?string
    {
        return in_array($value, ['', 'UNK'], true) ? null : $value;
    }
}
