<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvImportService
{
    /**
     * Parse a CSV file into normalized associative rows keyed by snake_case headers.
     *
     * @return list<array{line: int, data: array<string, string>}>
     */
    public function parse(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        if (! $path) {
            return [];
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        $rows = [];
        $headers = null;
        $lineNumber = 0;

        try {
            while (($raw = fgetcsv($handle)) !== false) {
                $lineNumber++;
                if ($raw === [null] || $raw === []) {
                    continue;
                }

                if ($headers === null) {
                    $headers = array_map(function (?string $col): string {
                        $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $col) ?? '';
                        $clean = strtolower(trim($clean));
                        $clean = preg_replace('/[^a-z0-9]+/', '_', $clean) ?? '';

                        return trim($clean, '_');
                    }, $raw);

                    continue;
                }

                $assoc = [];
                $hasContent = false;
                foreach ($headers as $index => $key) {
                    if ($key === '') {
                        continue;
                    }
                    $value = trim((string) ($raw[$index] ?? ''));
                    if ($value !== '') {
                        $hasContent = true;
                    }
                    $assoc[$key] = $value;
                }

                if ($hasContent) {
                    $rows[] = ['line' => $lineNumber, 'data' => $assoc];
                }
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }

    public function parseBoolean(?string $value, bool $default = false): bool
    {
        if ($value === null || trim($value) === '') {
            return $default;
        }

        return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'y', 'active'], true);
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $sampleRows
     */
    public function downloadSample(string $filename, array $headers, array $sampleRows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $sampleRows): void {
            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }
            fputcsv($out, $headers);
            foreach ($sampleRows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
