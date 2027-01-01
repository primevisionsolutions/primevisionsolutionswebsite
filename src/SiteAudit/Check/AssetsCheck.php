<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Repère les images à moderniser et les scripts bloquants dans l'en-tête.
 */
final class AssetsCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'assets';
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
        $doc = $page->document;
        if ($doc === null) {
            return new CheckResult(3, 'legers');
        }

        $totalImages = count($doc->images);
        $heavyImages = $this->countHeavyImages($doc->images);
        $blocking = $doc->blockingHeadScripts;

        if ($heavyImages === 0 && $blocking === 0) {
            return new CheckResult(3, 'legers');
        }

        $points = ($blocking <= 3 && ($totalImages === 0 || $heavyImages <= $totalImages / 2)) ? 2 : 0;

        if ($heavyImages > 0) {
            return new CheckResult(
                $points,
                $heavyImages === 1 ? 'image_alleger' : 'images_alleger',
                ['n' => (string) $heavyImages],
            );
        }

        return new CheckResult(
            $points,
            $blocking === 1 ? 'script_bloquant' : 'scripts_bloquants',
            ['n' => (string) $blocking],
        );
    }

    /**
     * @param list<array{src: string, alt: ?string, hasWidth: bool, hasHeight: bool, hasModernSource?: bool}> $images
     */
    private function countHeavyImages(array $images): int
    {
        $count = 0;
        foreach ($images as $image) {
            if (!empty($image['hasModernSource'])) {
                continue;
            }
            $src = strtolower(trim($image['src']));
            if ($src === '' || str_starts_with($src, 'data:image/svg')) {
                continue;
            }
            $path = (string) parse_url($src, PHP_URL_PATH);
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if ($ext !== '' && !in_array($ext, ['webp', 'avif', 'svg'], true)) {
                $count++;
            }
        }

        return $count;
    }
}
