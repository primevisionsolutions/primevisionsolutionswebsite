<?php

declare(strict_types=1);

namespace App\SiteAudit\Contract;

/**
 * Contrat d'un critère d'évaluation de l'audit gratuit.
 */
interface AuditCheckInterface
{
    public function code(): string;

    public function pillar(): AuditPillar;

    public function maxPoints(): int;

    public function evaluate(PageSnapshot $page): CheckResult;
}
