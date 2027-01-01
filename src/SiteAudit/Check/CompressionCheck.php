<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Vérifie si la réponse HTTP est compressée (ou suffisamment légère sous 32 Ko).
 */
final class CompressionCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'compression';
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
        $encoding = strtolower(trim($page->headers['content-encoding'] ?? ''));
        if ($encoding !== '' || $page->size < 32768) {
            return new CheckResult(4, 'active');
        }

        return new CheckResult(0, 'absente');
    }
}
