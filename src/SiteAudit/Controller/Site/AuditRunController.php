<?php

declare(strict_types=1);

namespace App\SiteAudit\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\JsonResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Log\Logger;
use App\Core\Security\RateLimiter;
use App\Localization\Contract\LocaleProviderInterface;
use App\Shared\Security\ClientKey;
use App\Shared\Text\ParisDate;
use App\SiteAudit\Http\AuditFetchException;
use App\SiteAudit\Service\ReportSigner;
use App\SiteAudit\Service\SiteAuditor;
use Throwable;

/**
 * Traite une demande d'analyse en direct (POST /audit-run) et renvoie le rapport signé.
 */
final class AuditRunController
{
    public function __construct(
        private readonly SiteAuditor $auditor,
        private readonly ReportSigner $signer,
        private readonly RateLimiter $rateLimiter,
        private readonly ClientKey $clientKey,
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
        private readonly ParisDate $dates,
        private readonly Logger $logger,
    ) {
    }

    public function run(Request $request): Response
    {
        $locale = $this->locales->current();
        $ipKey = $this->clientKey->fromIp($request->ip(), 'audit_run');

        if (!$this->rateLimiter->consume('audit_run_ip', $ipKey)) {
            return $this->error($this->content->text('audit.erreurs.trop_analyses', $locale), 429);
        }

        $rawUrl = $this->extractUrl($request);
        if (trim($rawUrl) === '') {
            return $this->error($this->content->text('audit.erreurs.url_invalide', $locale), 422);
        }

        try {
            $report = $this->auditor->audit($rawUrl, $locale);
            $signed = $this->signer->sign($report);
        } catch (AuditFetchException $exception) {
            $message = $this->content->text('audit.erreurs.' . $exception->errorKey, $locale);

            return $this->error($message !== '' ? $message : $this->content->text('audit.erreurs.injoignable', $locale), 422);
        } catch (Throwable $exception) {
            $this->logger->error('Erreur interne lors d’un audit.', ['class' => $exception::class]);

            return $this->error($this->content->text('formulaires.erreurs.echec_envoi', $locale), 500);
        }

        $payload = [
            'ok' => true,
            'report' => $report->toArray(),
            'dateLabel' => $this->dates->toLocalizedDate($report->auditedAt, $locale),
            'report_json' => $signed['json'],
            'report_signature' => $signed['signature'],
        ];

        return (new JsonResponse($payload, 200))->withHeader('Cache-Control', 'private, no-store');
    }

    private function extractUrl(Request $request): string
    {
        $postUrl = $request->post('url');
        if (is_scalar($postUrl)) {
            return (string) $postUrl;
        }

        $json = $request->json();
        if (is_array($json) && is_scalar($json['url'] ?? null)) {
            return (string) $json['url'];
        }

        return '';
    }

    private function error(string $message, int $statusCode): Response
    {
        return (new JsonResponse(['ok' => false, 'message' => $message], $statusCode))
            ->withHeader('Cache-Control', 'private, no-store');
    }
}
