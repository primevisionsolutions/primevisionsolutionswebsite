<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Évalue la stabilité visuelle en vérifiant la présence des dimensions width et height sur les images.
 */
final class LayoutStabilityCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'layout_stability';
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
        $images = $page->document !== null ? $page->document->images : [];
        $total = count($images);
        if ($total === 0) {
            return new CheckResult(4, 'stable');
        }

        $sized = 0;
        foreach ($images as $image) {
            if ($image['hasWidth'] && $image['hasHeight']) {
                $sized++;
            }
        }

        $ratio = $sized / $total;
        if ($ratio >= 0.8) {
            return new CheckResult(4, 'stable');
        }
        if ($ratio >= 0.4) {
            return new CheckResult(2, 'contenu_bouge');
        }

        return new CheckResult(0, 'contenu_bouge');
    }
}
