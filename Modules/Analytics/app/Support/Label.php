<?php

declare(strict_types=1);

namespace Modules\Analytics\Support;

use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * Screen text of an English report label (titles, column names, weekdays, time buckets).
 *
 * Reports keep English labels because the CSV files and the weekly email use them;
 * the admin screens pass them through here. The dictionary is `analytics.labels`,
 * keyed by the label's slug ("Page views" → analytics.labels.page_views).
 * A label with a note in brackets, like "Hour (Africa/Cairo)", translates the part
 * before the brackets and keeps the note. Unknown labels come back unchanged.
 */
final class Label
{
    public static function of(string $english): string
    {
        $key = self::key($english);

        if (Lang::has($key)) {
            return (string) __($key);
        }

        if (preg_match('/^(.+?) \((.+)\)$/', $english, $m) === 1 && Lang::has(self::key($m[1]))) {
            return __(self::key($m[1])).' ('.$m[2].')';
        }

        return $english;
    }

    public static function key(string $english): string
    {
        return 'analytics.labels.'.Str::slug($english, '_');
    }
}
