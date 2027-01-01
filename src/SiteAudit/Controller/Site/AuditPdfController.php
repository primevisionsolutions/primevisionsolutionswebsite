<?php

declare(strict_types=1);

namespace App\SiteAudit\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Log\Logger;
use App\Core\Security\RateLimiter;
use App\Core\Session\Session;
use App\Localization\Contract\LocaleProviderInterface;
use App\Shared\Security\ClientKey;
use App\SiteAudit\Service\AuditPdf;
use App\SiteAudit\Service\ReportSigner;
use Throwable;

/**
 * Génère et envoie le rapport PDF téléchargeable à partir d'un rapport d'audit signé (POST /audit-pdf).
 */
final class AuditPdfController
{
    public function __construct(
        private readonly ReportSigner $signer,
        private readonly AuditPdf $pdf,
        private readonly RateLimiter $rateLimiter,
        private readonly ClientKey $clientKey,
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
        private readonly Session $session,
        private readonly Logger $logger,
    ) {
    }

    public function download(Request $request): Response
    {
        $locale = $this->locales->current();
        $sessionKey = $this->clientKey->fromSession($this->session->id(), 'audit_pdf');
        $ipKey = $this->clientKey->fromIp($request->ip(), 'audit_pdf');

        if (
            !$this->rateLimiter->consume('audit_pdf_session', $sessionKey)
            || !$this->rateLimiter->consume('audit_pdf_ip', $ipKey)
        ) {
            return $this->error($this->content->text('formulaires.erreurs.trop_envois', $locale), 429);
        }

        $reportJson = is_string($request->post('report_json')) ? (string) $request->post('report_json') : '';
        $reportSig = is_string($request->post('report_signature')) ? (string) $request->post('report_signature') : '';

        $report = $this->signer->verify($reportJson, $reportSig);
        if ($report === null) {
            return $this->error($this->content->text('audit.erreurs.rapport_expire', $locale), 422);
        }

        try {
            $file = $this->pdf->generate($report, $locale);
        } catch (Throwable $exception) {
            $this->logger->error('Échec de génération du PDF d’audit.', ['class' => $exception::class]);

            return $this->error($this->content->text('formulaires.erreurs.echec_envoi', $locale), 500);
        }

        return new Response(
            content: $file['bytes'],
            statusCode: 200,
            headers: [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $file['filename'] . '"',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    private function error(string $message, int $statusCode): Response
    {
        return (new JsonResponse(['ok' => false, 'message' => $message], $statusCode))
            ->withHeader('Cache-Control', 'private, no-store');
    }
}
