<?php

declare(strict_types=1);

namespace Modules\Analytics\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/**
 * Downloads the free DB-IP "IP to City Lite" database (CC BY 4.0). Runs monthly.
 */
class UpdateGeoIpCommand extends Command
{
    protected $signature = 'analytics:update-geoip';

    protected $description = 'Download the latest DB-IP City Lite database used for visitor locations';

    public function handle(): int
    {
        $target = (string) config('analytics.geoip.database');
        File::ensureDirectoryExists(dirname($target));

        // The file for the current month may not be published yet on the 1st: fall back to last month.
        foreach ([now(), now()->subMonthNoOverflow()] as $month) {
            $url = strtr((string) config('analytics.geoip.download_url'), ['{year}' => $month->format('Y'), '{month}' => $month->format('m')]);
            $this->components->task("Downloading {$url}", function () use ($url, $target, &$ok) {
                $response = Http::timeout(300)->withOptions(['sink' => $target.'.gz'])->get($url);

                return $ok = $response->successful();
            });

            if ($ok ?? false) {
                break;
            }
        }

        if (! ($ok ?? false)) {
            File::delete($target.'.gz');
            $this->components->error('Could not download the GeoIP database.');

            return self::FAILURE;
        }

        $gz = gzopen($target.'.gz', 'rb');
        $out = fopen($target.'.tmp', 'wb');
        while (! gzeof($gz)) {
            fwrite($out, gzread($gz, 1024 * 1024));
        }
        gzclose($gz);
        fclose($out);

        File::move($target.'.tmp', $target);
        File::delete($target.'.gz');

        $this->components->info('GeoIP database updated: '.$target.' ('.round(filesize($target) / 1048576, 1).' MB)');

        return self::SUCCESS;
    }
}
