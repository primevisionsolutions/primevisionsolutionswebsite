<?php

declare(strict_types=1);

namespace App\Leads;

use App\Http\Response;
use App\Support\Lang;

/**
 * Un formulaire de lead : ses règles communes et son traitement spécifique (validation, enregistrement, e-mail).
 *
 * Les étapes communes (méthode, jeton CSRF, champ piège, limitation) sont assurées une seule fois par
 * LeadController ; chaque formulaire ne décrit que ce qui lui est propre.
 */
interface LeadForm
{
    public function policy(): LeadPolicy;

    /**
     * Langue des messages : celle de la page, éventuellement précisée par le corps de la requête.
     *
     * @param array<string, mixed> $input
     */
    public function language(array $input, Lang $pageLang): Lang;

    /**
     * @param array<string, mixed> $input corps JSON validé (jeton et limites déjà contrôlés)
     */
    public function handle(array $input, LeadContext $context): Response;
}
