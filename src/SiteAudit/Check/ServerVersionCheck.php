<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Vérifie que les en-têtes Server et X-Powered-By ne révèlent pas de numéro de version.
 */
final class ServerVersionCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'server_version';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Security;
    }

    public function maxPoints(): int
    {
        return 3;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $server = (string) ($page->headers['server'] ?? '');
        $powered = (string) ($page->headers['x-powered-by'] ?? '');

        if (preg_match('/\d+\.\d+/', $server . ' ' . $powered) === 1) {
            return new CheckResult(0, 'version_visible');
        }

        return new CheckResult(3, 'oui');
    }
}
