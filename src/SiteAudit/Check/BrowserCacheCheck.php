<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Contrôle la présence d'en-têtes de mise en cache navigateur.
 */
final class BrowserCacheCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'browser_cache';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Speed;
    }

    public function maxPoints(): int
    {
        return 3;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $cacheControl = strtolower($page->headers['cache-control'] ?? '');
        $expires = trim($page->headers['expires'] ?? '');
        $hasNoStore = str_contains($cacheControl, 'no-store');

        if (($cacheControl !== '' || $expires !== '') && !$hasNoStore) {
            return new CheckResult(3, 'active');
        }

        if (trim($page->headers['etag'] ?? '') !== '' || trim($page->headers['last-modified'] ?? '') !== '') {
            return new CheckResult(1, 'partielle');
        }

        return new CheckResult(0, 'absente');
    }
}
