<?php

declare(strict_types=1);

namespace App\SiteAudit\Contract;

/**
 * Domaines d'évaluation de l'outil d'audit gratuit.
 */
enum AuditPillar: string
{
    case Speed = 'speed';
    case Google = 'google';
    case Security = 'security';
    case Phone = 'phone';
    case Contact = 'contact';
}
