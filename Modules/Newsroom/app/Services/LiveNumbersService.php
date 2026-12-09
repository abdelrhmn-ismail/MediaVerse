<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Modules\Markets\Models\MarketInstrument;
use Modules\Markets\Repositories\Contracts\MarketInstrumentRepositoryInterface;
use Modules\Markets\Services\MarketService;

/**
 * Prices in an article compared with the site's live Markets data (finance sites with Markets on).
 * For each instrument the text names, the first price-like number right after the name (same
 * order of size as the live price) is compared with the live price: more than TOLERANCE apart is a
 * problem for the writer's revision. Also builds the small "Prices at publication" table for
 * articles that name instruments.
 */
class LiveNumbersService
{
    /** How far a price in the text may be from the live one (prices move between source and publication). */
    public const TOLERANCE = 0.05;

    /** Characters after the name where its price is looked for. */
    public const WINDOW = 80;

    /** Most rows in the publication table. */
    public const TABLE_ROWS = 4;

    public function __construct(
        protected MarketService $markets,
        protected MarketInstrumentRepositoryInterface $instruments,
    ) {
    }

    /**
     * @return list<string> problems, in English (they go to the writer's revision)
     */
    public function check(string $html): array
    {
        $text = QualityGateService::text($html);
        $problems = [];

        foreach ($this->named($text) as [$instrument, $offset]) {
            $after = mb_substr($text, $offset, self::WINDOW);

            if (preg_match_all('/\$?\s?(\d{1,3}(?:,\d{3})+(?:\.\d+)?|\d+(?:\.\d+)?)(?!\s*%)/u', $after, $matches) === 0) {
                continue;
            }

            $live = (float) $instrument->price;

            foreach ($matches[1] as $number) {
                $value = (float) str_replace(',', '', $number);

                // Only numbers of the same size as the price (not "3 days", "Q4", "2026").
                if ($value < $live * 0.5 || $value > $live * 2) {
                    continue;
                }

                $gap = abs($value - $live) / $live;

                if ($gap > self::TOLERANCE) {
                    $problems[] = "The text gives {$instrument->name} at {$number}, but the live price is ".number_format($live, $instrument->decimals).' ('.round($gap * 100, 1).'% apart): use the live price or say when the quoted price was.';
                }

                break;
            }
        }

        return array_values(array_unique($problems));
    }

    /**
     * A small table of the live prices of the instruments the article names, or '' (Markets off,
     * demo prices, or none named).
     */
    public function table(string $html): string
    {
        if (! $this->markets->isEnabled() || $this->markets->isDemo()) {
            return '';
        }

        $named = array_slice(array_map(static fn (array $row): MarketInstrument => $row[0], $this->named(QualityGateService::text($html))), 0, self::TABLE_ROWS);

        if ($named === []) {
            return '';
        }

        $rows = '';
        $at = null;

        foreach ($named as $instrument) {
            $item = $this->markets->item($instrument);
            $at ??= $item['quotedAt'];
            $rows .= "\n<tr><td>".e($item['name']).'</td><td>'.e((string) $item['price']).'</td><td>'.e((string) ($item['changePercent'] ?? '–')).'</td></tr>';
        }

        return "\n<h2>Prices at publication</h2>\n<table>\n<thead><tr><th>Market</th><th>Price</th><th>Change today</th></tr></thead>\n<tbody>{$rows}\n</tbody>\n</table>"
            .($at !== null ? "\n<p><em>Source: ".e($this->markets->providerName()).', '.e($at->format('F j, Y, H:i')).' UTC.</em></p>' : '');
    }

    /**
     * Priced instruments the text names (whole word, name or symbol without "/USD"), with the
     * position right after the first mention.
     *
     * @return list<array{0: MarketInstrument, 1: int}>
     */
    protected function named(string $text): array
    {
        if (! $this->markets->isEnabled()) {
            return [];
        }

        $found = [];

        foreach ($this->instruments->activeInOrder() as $instrument) {
            if (! $instrument->hasQuote() || (float) $instrument->price <= 0) {
                continue;
            }

            foreach (array_unique([$instrument->name, preg_replace('/\/USD$/', '', $instrument->symbol)]) as $name) {
                if (mb_strlen((string) $name) < 3) {
                    continue;
                }

                if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote((string) $name, '/').'(?![\p{L}\p{N}])/u', $text, $m, PREG_OFFSET_CAPTURE) === 1) {
                    $found[] = [$instrument, mb_strlen(substr($text, 0, $m[0][1] + strlen($m[0][0])))];

                    break;
                }
            }
        }

        return $found;
    }
}
