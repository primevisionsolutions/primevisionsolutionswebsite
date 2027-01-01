<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Mesure le poids brut de la page HTML téléchargée.
 */
final class PageWeightCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'page_weight';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Speed;
    }

    public function maxPoints(): int
    {
        return 4;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $kb = (int) round(max(0, $page->size) / 1024);
        $points = match (true) {
            $kb <= 130 => 4,
            $kb <= 320 => 2,
            default => 0,
        };

        return new CheckResult($points, 'ko', ['n' => (string) $kb]);
    }
}
