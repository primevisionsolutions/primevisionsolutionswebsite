<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Contrôle la présence des cinq en-têtes HTTP de sécurité principaux.
 */
final class SecurityHeadersCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'security_headers';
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
        $headers = $page->headers;
        $csp = strtolower($headers['content-security-policy'] ?? '');
        $count = 0;

        if (trim($headers['strict-transport-security'] ?? '') !== '') {
            $count++;
        }
        if (trim($csp) !== '') {
            $count++;
        }
        if (trim($headers['x-content-type-options'] ?? '') !== '') {
            $count++;
        }
        if (trim($headers['x-frame-options'] ?? '') !== '' || str_contains($csp, 'frame-ancestors')) {
            $count++;
        }
        if (trim($headers['referrer-policy'] ?? '') !== '') {
            $count++;
        }

        $points = $count === 5 ? 6 : $count;

        return new CheckResult($points, 'sur_cinq', ['n' => (string) $count]);
    }
}
