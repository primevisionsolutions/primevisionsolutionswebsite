<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Vérifie la présence d'appels à l'action de contact et d'un formulaire sur la page.
 */
final class ContactCtaCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'contact_cta';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Contact;
    }

    public function maxPoints(): int
    {
        return 5;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        $doc = $page->document;
        if ($doc === null) {
            return new CheckResult(0, 'absente');
        }

        $ctaCount = 0;
        foreach ($doc->links as $link) {
            $haystack = mb_strtolower($link['href'] . ' ' . $link['text'], 'UTF-8');
            if (preg_match('/contact|devis|rendez-vous|rdv|reserver|réserver|appeler|ecrire|écrire|demo|démo|quote|book/u', $haystack) === 1) {
                $ctaCount++;
            }
        }

        $hasForm = $doc->formCount > 0;
        if ($ctaCount >= 2 && $hasForm) {
            return new CheckResult(5, 'visible');
        }
        if ($ctaCount > 0 || $hasForm) {
            return new CheckResult(3, 'plus_visible');
        }

        return new CheckResult(0, 'absente');
    }
}
