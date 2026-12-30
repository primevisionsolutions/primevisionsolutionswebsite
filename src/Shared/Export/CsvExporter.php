<?php

declare(strict_types=1);

namespace App\Shared\Export;

use App\Core\Http\Response;

/**
 * Génère un fichier CSV UTF-8 avec BOM, séparateur « ; » et protection contre les formules.
 */
final class CsvExporter
{
    /**
     * @param list<string> $headers
     * @param iterable<list<scalar|null>> $rows
     */
    public function toResponse(string $filename, array $headers, iterable $rows): Response
    {
        $handle = fopen('php://temp', 'w+b');
        if ($handle === false) {
            return Response::text('Impossible de générer l’export CSV.', 500);
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, array_map(fn (string $cell): string => $this->sanitizeCell($cell), $headers), ';', '"', '\\');

        foreach ($rows as $row) {
            $safeRow = array_map(
                fn (mixed $cell): string => $this->sanitizeCell((string) ($cell ?? '')),
                $row,
            );
            fputcsv($handle, $safeRow, ';', '"', '\\');
        }

        rewind($handle);
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) ?: 'export.csv';

        return new Response($content, 200, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => sprintf('attachment; filename="%s"', $safeName),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function sanitizeCell(string $value): string
    {
        if (preg_match('/\A[=+\-@\t\r]/', $value) === 1
            || preg_match('/\A[\s\x00-\x1F]*[=+\-@|]/', $value) === 1) {
            return "'" . $value;
        }

        return $value;
    }
}
