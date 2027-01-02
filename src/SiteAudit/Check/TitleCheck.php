<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Contrôle la présence et la longueur optimale de la balise title.
 */
final class TitleCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'title';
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
        $length = mb_strlen($page->document !== null ? $page->document->title : '', 'UTF-8');
        if ($length === 0) {
            return new CheckResult(0, 'absent');
        }

        $points = ($length >= 30 && $length <= 66) ? 5 : 3;

        return new CheckResult($points, 'caracteres', ['n' => (string) $length]);
    }
}
