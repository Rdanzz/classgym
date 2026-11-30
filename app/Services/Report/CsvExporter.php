<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Core\Http\Response;
use RuntimeException;

final class CsvExporter
{
    private const FORMULA_PREFIXES = ['=', '+', '-', '@', "\t", "\r"];

    public function export(string $filename, array $sections): Response
    {
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            throw new RuntimeException('Unable to open a temporary stream.');
        }

        fwrite($stream, "\xEF\xBB\xBF");

        foreach ($sections as $index => $section) {
            if ($index > 0) {
                fputcsv($stream, [], ',', '"', '');
            }

            if (($section['title'] ?? null) !== null) {
                fputcsv($stream, [$this->sanitize($section['title'])], ',', '"', '');
            }

            fputcsv($stream, array_map($this->sanitize(...), $section['headers']), ',', '"', '');

            foreach ($section['rows'] as $row) {
                fputcsv($stream, array_map($this->sanitize(...), array_values($row)), ',', '"', '');
            }
        }

        rewind($stream);
        $content = (string) stream_get_contents($stream);
        fclose($stream);

        return new Response($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $this->safeFilename($filename) . '.csv"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function sanitize(mixed $value): string
    {
        $text = (string) $value;

        if (is_int($value) || is_float($value)) {
            return $text;
        }

        return $text !== '' && in_array($text[0], self::FORMULA_PREFIXES, true) ? "'" . $text : $text;
    }

    private function safeFilename(string $filename): string
    {
        return preg_replace('/[^A-Za-z0-9_-]+/', '-', $filename) ?? 'report';
    }
}
