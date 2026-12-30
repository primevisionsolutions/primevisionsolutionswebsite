<?php

declare(strict_types=1);

namespace App\Account\Contract;

/**
 * Expose l'identifiant du compte administrateur actuellement connecté.
 */
interface CurrentAccountInterface
{
    public function id(): ?int;
}
