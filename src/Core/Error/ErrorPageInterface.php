<?php

declare(strict_types=1);

namespace App\Core\Error;

use App\Core\Http\Request;

/**
 * Compose la page HTML d'une erreur : le noyau la demande sans connaître les contenus du site.
 */
interface ErrorPageInterface
{
    public function render(Request $request, int $status): string;
}
