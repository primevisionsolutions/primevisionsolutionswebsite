<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Évalue le temps de réponse initial du serveur (TTFB).
 */
final class ResponseTimeCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'response_time';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Speed;
    }

    public function maxPoints(): int
    {
        return 6;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $seconds = max(0.0, $page->responseTime);
        $points = match (true) {
            $seconds <= 0.42 => 6,
            $seconds <= 0.85 => 4,
            $seconds <= 1.2 => 3,
            $seconds <= 1.6 => 2,
            default => 1,
        };
        $formatted = number_format($seconds, 1, ',', '');

        return new CheckResult($points, 'secondes', ['n' => $formatted]);
    }
}
