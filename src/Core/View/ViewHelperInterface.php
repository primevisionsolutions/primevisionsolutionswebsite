<?php

declare(strict_types=1);

namespace App\Core\View;

use Closure;

/**
 * Contrat d'enregistrement des fonctions supplémentaires exposées aux gabarits via $v.
 */
interface ViewHelperInterface
{
    /**
     * @return array<string, Closure>
     */
    public function functions(): array;
}
