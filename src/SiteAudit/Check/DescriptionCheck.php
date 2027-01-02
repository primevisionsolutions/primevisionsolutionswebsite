<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Contrôle la présence et la longueur optimale de la méta-description.
 */
final class DescriptionCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'description';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Google;
    }

    public function maxPoints(): int
    {
        return 4;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $length = mb_strlen($page->document !== null ? $page->document->description : '', 'UTF-8');
        if ($length === 0) {
            return new CheckResult(0, 'absente');
        }

        $points = ($length >= 110 && $length <= 168) ? 4 : 2;

        return new CheckResult($points, 'caracteres', ['n' => (string) $length]);
    }
}
