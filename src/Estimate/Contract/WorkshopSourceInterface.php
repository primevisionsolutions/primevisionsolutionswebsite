<?php

declare(strict_types=1);

namespace App\Estimate\Contract;

use App\Core\Http\Request;
use App\Estimate\Dto\WorkshopLeadInput;
use App\Lead\Contract\LeadSource;

/**
 * Outil interactif dont les choix accompagnent une demande envoyée à /atelier-lead.
 */
interface WorkshopSourceInterface
{
    public function source(): LeadSource;

    /**
     * Page à rouvrir après un envoi sans JavaScript.
     */
    public function returnUrl(): string;

    /**
     * Relit les choix envoyés. Retourne null s'ils sont inconnus.
     */
    public function read(Request $request): ?WorkshopLeadInput;
}
