<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Vérifie la hiérarchie des titres h1 et h2 de la page.
 */
final class HeadingsCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'headings';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Google;
    }

    public function maxPoints(): int
    {
        return 5;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $h1 = $page->document !== null ? $page->document->h1Count : 0;
        $h2 = $page->document !== null ? $page->document->h2Count : 0;

        if ($h1 === 0) {
            return new CheckResult(0, 'aucun_h1');
        }
        if ($h1 > 1) {
            return new CheckResult(3, 'plusieurs_h1', ['n' => (string) $h1]);
        }
        if ($h2 >= 2) {
            return new CheckResult(5, 'clair');
        }

        return new CheckResult(3, 'peu_sous_titres');
    }
}
