<?php

declare(strict_types=1);

namespace App\Shared\Security;

use App\Core\Http\Request;

/**
 * Contrat de vérification anti-robot sur une requête entrante.
 */
interface HumanVerifierInterface
{
    public function verify(Request $request): bool;
}
