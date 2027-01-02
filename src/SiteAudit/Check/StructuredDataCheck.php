<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Contrôle la présence de données structurées JSON-LD et des balises Open Graph complètes.
 */
final class StructuredDataCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'structured_data';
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
        $doc = $page->document;
        if ($doc === null) {
            return new CheckResult(0, 'absentes');
        }

        $hasJsonLd = $doc->jsonLd !== [];
        $og = $doc->openGraph;
        $hasFullOg = ($og['og:title'] ?? '') !== ''
            && ($og['og:description'] ?? '') !== ''
            && ($og['og:image'] ?? '') !== '';
        $hasPartialOg = $og !== [];

        if ($hasJsonLd && $hasFullOg) {
            return new CheckResult(4, 'presentes');
        }
        if ($hasJsonLd || $hasPartialOg) {
            return new CheckResult(2, 'incompletes');
        }

        return new CheckResult(0, 'absentes');
    }
}
