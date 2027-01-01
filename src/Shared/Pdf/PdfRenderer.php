<?php

declare(strict_types=1);

namespace App\Shared\Pdf;

use App\Core\Http\Request;
use App\Core\View\ViewFactory;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Rend un gabarit PDF via Dompdf avec polices locales, sans accès réseau ni exécution PHP.
 */
final class PdfRenderer
{
    public function __construct(
        private readonly ViewFactory $views,
        private readonly string $templatesDir,
        private readonly string $fontCacheDir,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(
        string $template,
        array $data,
        string $paper = 'A4',
        string $orientation = 'portrait',
        string $requestPath = '/pdf',
    ): string {
        if (!is_dir($this->fontCacheDir)) {
            mkdir($this->fontCacheDir, 0750, true);
        }

        $pdfTemplatesDir = rtrim($this->templatesDir, '/\\') . '/pdf';
        if (!isset($data['fontDir'])) {
            $data['fontDir'] = $pdfTemplatesDir . '/fonts';
        }

        $html = $this->views->create(new Request('GET', $requestPath))->render($template, $data);

        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setChroot([$pdfTemplatesDir]);
        $options->setFontDir($this->fontCacheDir);
        $options->setFontCache($this->fontCacheDir);
        $options->setDefaultFont('Outfit');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        return $dompdf->output();
    }
}
