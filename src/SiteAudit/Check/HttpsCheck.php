<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Vérifie l'usage de HTTPS et la redirection automatique depuis HTTP.
 */
final class HttpsCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'https';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Security;
    }

    public function maxPoints(): int
    {
        return 6;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $isHttps = str_starts_with(strtolower($page->url), 'https://');
        if (!$isHttps) {
            return new CheckResult(0, 'absente');
        }

        if ($page->httpRedirectsToHttps) {
            return new CheckResult(6, 'active');
        }

        return new CheckResult(4, 'redirection_manquante');
    }
}
