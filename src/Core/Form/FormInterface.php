<?php

declare(strict_types=1);

namespace App\Core\Form;

use App\Core\Http\Request;

/**
 * Contrat d'une classe de formulaire qui lit et valide une requête vers un DTO.
 */
interface FormInterface
{
    public function handle(Request $request): FormResult;
}
