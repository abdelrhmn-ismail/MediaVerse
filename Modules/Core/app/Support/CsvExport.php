<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams rows as a CSV download (UTF-8 with BOM so Excel reads it correctly).
 *
 *   return CsvExport::stream('articles.csv', $rows, ['ID', 'Title']);
 */
final class CsvExport
{
    /**
     * @param  iterable<array<int|string, mixed>>  $rows  each row in the same order as $headers
     * @param  list<string>  $headers
     */
    public static function stream(string $filename, iterable $rows, array $headers): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows, $headers): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers, escape: '');

            foreach ($rows as $row) {
                fputcsv($out, array_map(self::cell(...), array_values($row)), escape: '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected static function cell(mixed $value): string
    {
        $value = match (true) {
            $value instanceof \BackedEnum => (string) $value->value,
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s'),
            is_bool($value) => $value ? 'yes' : 'no',
            is_array($value) => implode(', ', $value),
            default => (string) $value,
        };

        // Stop spreadsheet formula injection.
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
