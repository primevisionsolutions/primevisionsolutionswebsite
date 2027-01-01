<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Évalue la lisibilité de l'offre par les moteurs IA (JSON-LD, structure H1/H2 et description).
 */
final class AiReadabilityCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'ai_readability';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Contact;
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

        $points = $doc->jsonLd !== [] ? 2 : 0;
        $descLength = mb_strlen($doc->description, 'UTF-8');

        if ($doc->h2Count >= 2 && $descLength >= 80) {
            $points += 2;
        } elseif ($doc->h1Count >= 1) {
            $points += 1;
        }

        $valueKey = match (true) {
            $points === 4 => 'complete',
            $points >= 1 => 'partielle',
            default => 'absente',
        };

        return new CheckResult($points, $valueKey);
    }
}
