<?php

declare(strict_types=1);

namespace App\Audit;

use Closure;

/**
 * Outil d'audit gratuit : normalisation et contrôle de l'adresse (anti-SSRF), analyse, signature des rapports
 * et génération du PDF. Le moteur d'analyse est celui de src/Cms/site-audit.php et src/Cms/pdf-audit.php.
 */
final class SiteAuditor
{
    /**
     * @param Closure(string): array{services: array<string, mixed>, tarifs: array<string, mixed>, slugs: array<string, string>} $catalogFor
     *        catalogue localisé dans la langue demandée
     */
    public function __construct(
        private readonly string $engineFile,
        private readonly string $pdfFile,
        private readonly Closure $catalogFor,
    ) {}

    /** @return array{ok: bool, error?: string}&array<string, mixed> */
    public function normalizeUrl(string $url, string $lang): array
    {
        $this->load();

        return \App\Audit\AuditEngine::normalizeUrl($url, $lang);
    }

    public function allowScan(string $clientIp): bool
    {
        $this->load();

        return \App\Audit\AuditEngine::rateAllow($clientIp, 15, 300);
    }

    /** @return array{ok: bool, report?: array<string, mixed>, sig?: string, cached?: bool, error?: string}&array<string, mixed> */
    public function analyze(string $url, string $lang): array
    {
        $this->load();
        $catalog = ($this->catalogFor)($lang);

        return pvs_audit_analyze($url, $catalog['services'], $catalog['tarifs'], $catalog['slugs'], 300, $lang);
    }

    /** @param array<mixed> $report */
    public function verify(array $report, string $signature): bool
    {
        $this->load();

        return \App\Audit\AuditEngine::verify($report, $signature);
    }

    /**
     * @param array<mixed> $report
     * @param array{name: string, company: string, email: string} $client
     */
    public function pdf(array $report, array $client): string
    {
        $this->load();
        require_once $this->pdfFile;

        return \App\Audit\AuditPdf::build($report, $client);
    }

    private function load(): void
    {
        require_once $this->engineFile;
    }
}
