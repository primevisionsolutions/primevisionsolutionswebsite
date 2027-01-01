<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Vérifie la déclaration d'une icône de site (favicon).
 */
final class FaviconCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'favicon';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Phone;
    }

    public function maxPoints(): int
    {
        return 2;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        if ($page->document !== null && $page->document->hasFavicon) {
            return new CheckResult(2, 'presente');
        }

        return new CheckResult(0, 'non_declaree');
    }
}
