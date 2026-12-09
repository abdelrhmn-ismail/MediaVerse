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

    /** 125 → "2 min 05 s" (admin language) */
    public static function duration(int $seconds): string
    {
        if ($seconds < 60) {
            return __('analytics.format.seconds', ['s' => $seconds]);
        }

        return __('analytics.format.duration', ['m' => intdiv($seconds, 60), 's' => sprintf('%02d', $seconds % 60)]);
    }

    /**
     * A report table cell for display, by column type (see SiteReportService).
     */
    public static function cell(mixed $value, string $type): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($type) {
            'count' => self::count((int) $value),
            'percent' => self::number((float) $value, 1).'%',
            'duration' => self::duration((int) $value),
            'decimal' => self::number((float) $value, 2),
            'change' => ((float) $value > 0 ? '+' : '').self::number((float) $value, 1).'%',
            default => (string) $value,
        };
    }

    /** 12.50 → "12.5", 3.00 → "3" */
    public static function number(float $value, int $decimals): string
    {
        $text = number_format($value, $decimals);

        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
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
