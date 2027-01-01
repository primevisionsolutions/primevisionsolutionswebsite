<?php

declare(strict_types=1);

namespace App\SiteAudit\Service;

use App\Core\Cache\FileCache;
use App\SiteAudit\Dto\AuditReport;

/**
 * Met en cache les rapports d'audit récents pendant 5 minutes par adresse normalisée et langue.
 */
final class ReportCache
{
    private const int TTL_SECONDS = 300;

    public function __construct(
        private readonly FileCache $cache,
    ) {
    }

    public function get(string $normalizedUrl, string $locale): ?AuditReport
    {
        $cached = $this->cache->get($this->key($normalizedUrl, $locale));
        if (!is_array($cached)) {
            return null;
        }

        return AuditReport::fromArray($cached);
    }

    public function put(string $normalizedUrl, string $locale, AuditReport $report): void
    {
        $this->cache->set($this->key($normalizedUrl, $locale), $report->toArray(), self::TTL_SECONDS);
    }

    private function key(string $normalizedUrl, string $locale): string
    {
        return 'site_audit_' . hash('sha256', strtolower(trim($normalizedUrl)) . '|' . strtolower(trim($locale)));
    }
}
