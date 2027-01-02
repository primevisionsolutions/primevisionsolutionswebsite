<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Vérifie la déclaration d'une balise viewport adaptée au mobile.
 */
final class ViewportCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'viewport';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Phone;
    }

    public function maxPoints(): int
    {
        return 5;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        if ($page->document !== null && $page->document->hasViewport) {
            return new CheckResult(5, 'adapte');
        }

        return new CheckResult(0, 'non_adapte');
    }
}
