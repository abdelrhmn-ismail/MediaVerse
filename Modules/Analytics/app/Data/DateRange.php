<?php

declare(strict_types=1);

namespace Modules\Analytics\Data;

use Carbon\CarbonImmutable;

/**
 * The period a report covers, chosen in the shared filter of the analytics pages:
 * a preset (today, 7 / 28 / 90 days, 12 months) or custom dates, and whether to
 * compare with the previous period of the same length.
 */
final readonly class DateRange
{
    public const PRESETS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        '7d' => 'Last 7 days',
        '28d' => 'Last 28 days',
        '90d' => 'Last 90 days',
        '365d' => 'Last 12 months',
        'custom' => 'Custom dates',
    ];

    public const DEFAULT = '28d';

    /** Longest custom range, in days. */
    public const MAX_DAYS = 400;

    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
        public bool $compare = true,
        public string $preset = self::DEFAULT,
    ) {
    }

    /**
     * From the analytics page filters: ['period' => '28d', 'from' => 'Y-m-d', 'to' => 'Y-m-d', 'compare' => bool].
     * Unknown values fall back to the default; custom dates are kept within MAX_DAYS and not after today.
     *
     * @param  array<string, mixed>|null  $filters
     */
    public static function fromFilters(?array $filters): self
    {
        $preset = (string) ($filters['period'] ?? self::DEFAULT);
        $compare = (bool) ($filters['compare'] ?? true);

        if ($preset === 'custom') {
            $today = CarbonImmutable::today();
            $to = self::date($filters['to'] ?? null) ?? $today;
            $from = self::date($filters['from'] ?? null) ?? $to->subDays(27);
            $to = $to->gt($today) ? $today : $to;
            $from = $from->gt($to) ? $to : $from;
            $from = $from->lt($to->subDays(self::MAX_DAYS - 1)) ? $to->subDays(self::MAX_DAYS - 1) : $from;

            return new self($from, $to, $compare, 'custom');
        }

        return self::preset($preset, $compare);
    }

    public static function preset(?string $preset, bool $compare = true): self
    {
        $today = CarbonImmutable::today();

        if ($preset === 'yesterday') {
            return new self($today->subDay(), $today->subDay(), $compare, 'yesterday');
        }

        $days = match ($preset) {
            'today' => 1,
            '7d' => 7,
            '30d' => 30, // older saved filters
            '90d' => 90,
            '365d' => 365,
            default => 28,
        };

        return new self($today->subDays($days - 1), $today, $compare, $preset !== null && (isset(self::PRESETS[$preset]) || $preset === '30d') ? $preset : self::DEFAULT);
    }

    /** The period of the same length just before this one. */
    public function previous(): self
    {
        $days = $this->days();

        return new self($this->from->subDays($days), $this->from->subDay(), false, 'custom');
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    public function includesToday(): bool
    {
        return $this->to->gte(CarbonImmutable::today());
    }

    /** Part of cache keys. */
    public function key(): string
    {
        return $this->from->toDateString().'_'.$this->to->toDateString().($this->compare ? '_c' : '');
    }

    /** "Nov 10 – Dec 7, 2026" */
    public function label(): string
    {
        if ($this->from->isSameDay($this->to)) {
            return $this->from->translatedFormat('M j, Y');
        }

        return $this->from->translatedFormat($this->from->isSameYear($this->to) ? 'M j' : 'M j, Y').' – '.$this->to->translatedFormat('M j, Y');
    }

    /** @return list<CarbonImmutable> every day of the range */
    public function dates(): array
    {
        $dates = [];

        for ($day = $this->from; $day->lte($this->to); $day = $day->addDay()) {
            $dates[] = $day;
        }

        return $dates;
    }

    protected static function date(mixed $value): ?CarbonImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            return null;
        }

        try {
            return CarbonImmutable::parse(substr($value, 0, 10))->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
