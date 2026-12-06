<?php

declare(strict_types=1);

namespace Modules\Analytics\Support;

use Illuminate\Support\Number;

/** Display helpers for the analytics screens. */
final class Format
{
    public static function count(int|float $value): string
    {
        return $value >= 10000 ? (string) Number::abbreviate($value, maxPrecision: 1) : Number::format($value);
    }

    /** 125 → "2m 05s" */
    public static function duration(int $seconds): string
    {
        if ($seconds < 60) {
            return "{$seconds}s";
        }

        return sprintf('%dm %02ds', intdiv($seconds, 60), $seconds % 60);
    }

    /**
     * Change from the previous period, e.g. "+12.5%". Null when there is nothing to compare with.
     */
    public static function change(int|float $current, int|float $previous): ?float
    {
        if ($previous == 0) {
            return null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }
}
