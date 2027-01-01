<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared;

use App\Shared\Export\CsvExporter;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie l'encodage UTF-8 BOM, le séparateur « ; » et la neutralisation des formules CSV.
 */
final class CsvExporterTest extends TestCase
{
    public function testNeutralizesFormulaCellsAndQuotesSpecialCharacters(): void
    {
        $exporter = new CsvExporter();
        $response = $exporter->toResponse(
            'demandes export?.csv',
            ['Nom', 'Note'],
            [
                ['=cmd|\' /C calc\'!A0', 'ligne 1; "citation"'],
                ['+1+1', '@SUM(A1:A2)'],
                ['-2+3', " \t=HYPERLINK(\"https://evil\")"],
                ['Alice', "Ligne A\nLigne B"],
            ],
        );

        self::assertSame(200, $response->statusCode());
        self::assertSame('text/csv; charset=utf-8', $response->headers()['Content-Type'] ?? null);
        self::assertSame('nosniff', $response->headers()['X-Content-Type-Options'] ?? null);
        self::assertStringStartsWith("\xEF\xBB\xBF", $response->content());

        $body = substr($response->content(), 3);
        self::assertStringContainsString("'=cmd|", $body);
        self::assertStringContainsString("'+1+1", $body);
        self::assertStringContainsString("'@SUM(A1:A2)", $body);
        self::assertStringContainsString("'-2+3", $body);
        self::assertStringContainsString("' \t=HYPERLINK", $body);
        self::assertStringContainsString('"ligne 1; ""citation"""', $body);
        self::assertStringContainsString("\"Ligne A\nLigne B\"", $body);
        self::assertStringContainsString('attachment; filename="demandes_export_.csv"', $response->headers()['Content-Disposition'] ?? '');
    }
}
