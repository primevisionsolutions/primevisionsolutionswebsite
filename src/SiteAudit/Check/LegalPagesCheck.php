<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Vérifie la présence de liens vers les mentions légales et la politique de confidentialité.
 */
final class LegalPagesCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'legal_pages';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Security;
    }

    public function maxPoints(): int
    {
        return 5;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $hasLegal = false;
        $hasPrivacy = false;

        foreach ($page->document !== null ? $page->document->links : [] as $link) {
            $hrefNorm = $this->normalize($link['href']);
            $haystack = $this->normalize($link['href'] . ' ' . $link['text']);
            if (
                preg_match('#/mentions[-_]legales\b#u', $hrefNorm) === 1
                || preg_match('/mentions?\s*legales?|informations?\s+legales?|legal[\-_ ]?notice|imprint/u', $haystack) === 1
            ) {
                $hasLegal = true;
            }
            if (preg_match('/confidentialit|vie[\-_ ]?privee|privacy|rgpd|gdpr|donnees[\-_ ]?personnelles/u', $haystack) === 1) {
                $hasPrivacy = true;
            }
        }

        if ($hasLegal && $hasPrivacy) {
            return new CheckResult(5, 'presentes');
        }
        if ($hasLegal || $hasPrivacy) {
            return new CheckResult(3, 'une_page_manque');
        }

        return new CheckResult(0, 'absentes');
    }

    private function normalize(string $text): string
    {
        $lower = mb_strtolower($text, 'UTF-8');

        return strtr($lower, [
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ç' => 'c',
        ]);
    }
}
