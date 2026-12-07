<?php

declare(strict_types=1);

namespace Modules\Analytics\Support;

/**
 * The engaged time buckets and scroll levels kept in the daily roll-ups, and the numbers
 * worked out from them (the median is estimated from the buckets, so it adds up over days).
 */
final class EngagementBuckets
{
    /** column => [from second, to second, label]. The last bucket is taken as 3–10 minutes for the median. */
    public const TIME = [
        'time_0_10' => [0, 10, '0–10 s'],
        'time_10_30' => [10, 30, '10–30 s'],
        'time_30_60' => [30, 60, '30 s–1 min'],
        'time_60_180' => [60, 180, '1–3 min'],
        'time_180_plus' => [180, 600, '3+ min'],
    ];

    /** scroll level (percent) => column */
    public const SCROLL = [25 => 'scroll_25', 50 => 'scroll_50', 75 => 'scroll_75', 100 => 'scroll_100'];

    /**
     * Median seconds, estimated from the bucket counts (straight line inside the middle bucket).
     *
     * @param  array<string, int|float|string|null>|object  $row  holds the time_* columns
     */
    public static function median(array|object $row): int
    {
        $row = self::toArray($row);
        $total = 0;

        foreach (array_keys(self::TIME) as $column) {
            $total += (int) ($row[$column] ?? 0);
        }

        if ($total === 0) {
            return 0;
        }

        $half = $total / 2;
        $seen = 0;

        foreach (self::TIME as $column => [$from, $to]) {
            $count = (int) ($row[$column] ?? 0);

            if ($count > 0 && $seen + $count >= $half) {
                return (int) round($from + ($half - $seen) / $count * ($to - $from));
            }

            $seen += $count;
        }

        return 0;
    }

    /**
     * Share (percent) of the page views that reached a scroll level.
     *
     * @param  array<string, int|float|string|null>|object  $row
     */
    public static function scrollRate(array|object $row, int $level): float
    {
        $row = self::toArray($row);
        $views = (int) ($row['page_views'] ?? 0);

        return $views > 0 ? round((int) ($row[self::SCROLL[$level]] ?? 0) / $views * 100, 1) : 0.0;
    }

    /**
     * Bucket label => count.
     *
     * @param  array<string, int|float|string|null>|object  $row
     * @return array<string, int>
     */
    public static function distribution(array|object $row): array
    {
        $row = self::toArray($row);
        $distribution = [];

        foreach (self::TIME as $column => [, , $label]) {
            $distribution[$label] = (int) ($row[$column] ?? 0);
        }

        return $distribution;
    }

    /**
     * @param  array<string, mixed>|object  $row  an array, a model or a plain object
     * @return array<string, mixed>
     */
    public static function toArray(array|object $row): array
    {
        if (is_array($row)) {
            return $row;
        }

        return method_exists($row, 'toArray') ? $row->toArray() : get_object_vars($row);
    }
}
