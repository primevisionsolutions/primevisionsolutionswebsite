<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Contrôle la présence des repères sémantiques main, header, nav et footer.
 */
final class LandmarksCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'landmarks';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Phone;
    }

    public function maxPoints(): int
    {
        return 4;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $doc = $page->document;
        if ($doc === null) {
            return new CheckResult(0, 'absente');
        }

        if ($doc->hasMainLandmark && $doc->landmarkCount >= 3) {
            return new CheckResult(4, 'claire');
        }
        if ($doc->landmarkCount >= 2) {
            return new CheckResult(2, 'incomplete');
        }

        return new CheckResult(0, 'absente');
    }
}
