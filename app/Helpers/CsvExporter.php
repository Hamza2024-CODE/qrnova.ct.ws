<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Response;

/**
 * Safe CSV exporter preventing spreadsheet formula injection with UTF-8 BOM.
 */
final class CsvExporter
{
    /**
     * @param array<int, string> $headers
     * @param array<int, array<int, scalar|null>> $rows
     */
    public static function build(array $headers, array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return '';
        }

        // UTF-8 BOM for Arabic/French Excel compatibility
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, array_map(static fn (string $h): string => Security::sanitizeCsvCell($h), $headers));

        foreach ($rows as $row) {
            $safe = array_map(static function ($cell): string {
                return Security::sanitizeCsvCell((string) ($cell ?? ''));
            }, $row);
            fputcsv($stream, $safe);
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);
        return $csv;
    }

    /**
     * @param array<int, string> $headers
     * @param array<int, array<int, scalar|null>> $rows
     */
    public static function download(string $filename, array $headers, array $rows): Response
    {
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) ?? 'export.csv';
        return new Response(self::build($headers, $rows), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $safeName . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
