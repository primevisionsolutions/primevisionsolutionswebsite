<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Contrôle l'absence de noindex et la présence des attributs canonical et lang.
 */
final class CanonicalLangCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'canonical_lang';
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
        $xRobots = strtolower($page->headers['x-robots-tag'] ?? '');
        if (($doc !== null && $doc->hasNoindex) || str_contains($xRobots, 'noindex')) {
            return new CheckResult(0, 'noindex');
        }

        $hasCanonical = $doc !== null && $doc->canonical !== '';
        $hasLang = $doc !== null && $doc->lang !== '';

        if ($hasCanonical && $hasLang) {
            return new CheckResult(4, 'declarees');
        }
        if ($hasCanonical || $hasLang) {
            return new CheckResult(2, 'incompletes');
        }

        return new CheckResult(0, 'absentes');
    }
}
