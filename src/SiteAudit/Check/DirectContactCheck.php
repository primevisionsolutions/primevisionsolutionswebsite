<?php

declare(strict_types=1);

namespace App\SiteAudit\Check;

use App\SiteAudit\Contract\AuditCheckInterface;
use App\SiteAudit\Contract\AuditPillar;
use App\SiteAudit\Contract\CheckResult;
use App\SiteAudit\Contract\PageSnapshot;

/**
 * Vérifie la présence d'au moins un lien direct tel: ou mailto:.
 */
final class DirectContactCheck implements AuditCheckInterface
{
    public function code(): string
    {
        return 'direct_contact';
    }

    public function pillar(): AuditPillar
    {
        return AuditPillar::Contact;
    }

    public function maxPoints(): int
    {
        return 3;
    }

    public function evaluate(PageSnapshot $page): CheckResult
    {
        foreach ($page->document !== null ? $page->document->links : [] as $link) {
            $href = strtolower($link['href']);
            if (str_starts_with($href, 'tel:') || str_starts_with($href, 'mailto:')) {
                return new CheckResult(3, 'cliquable');
            }
        }

        return new CheckResult(0, 'aucun_lien_cliquable');
    }
}
