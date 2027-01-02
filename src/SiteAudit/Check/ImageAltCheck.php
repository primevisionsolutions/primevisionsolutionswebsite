<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Mesure la proportion d'images possédant un attribut alt.
 */
final class ImageAltCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'image_alt';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Phone;
    }

    public function maxPoints(): int
    {
        return 5;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $images = $page->document !== null ? $page->document->images : [];
        $total = count($images);
        if ($total === 0) {
            return new CheckResult(5, 'aucune_image');
        }

        $withAlt = 0;
        foreach ($images as $image) {
            if ($image['alt'] !== null) {
                $withAlt++;
            }
        }

        $ratio = $withAlt / $total;
        $points = match (true) {
            $ratio >= 0.9 => 5,
            $ratio >= 0.6 => 3,
            $ratio >= 0.3 => 2,
            $withAlt > 0 => 1,
            default => 0,
        };

        return new CheckResult($points, 'sur_total', [
            'n' => (string) $withAlt,
            'total' => (string) $total,
        ]);
    }
}
