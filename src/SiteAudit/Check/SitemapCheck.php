<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Vérifie la détection d'un plan du site XML ou d'une directive Sitemap dans robots.txt.
 */
final class SitemapCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'sitemap';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Google;
    }

    public function maxPoints(): int
    {
        return 3;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        if ($page->hasSitemap) {
            return new CheckResult(3, 'trouve');
        }

        return new CheckResult(0, 'introuvable');
    }
}
