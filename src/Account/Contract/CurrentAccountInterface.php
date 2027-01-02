<?php

declare(strict_types=1);

namespace App\Account\Contract;

use App\Account\Entity\Account;

/**
 * Expose l'identifiant et l'entité du compte administrateur actuellement connecté.
 */
interface CurrentAccountInterface
{
    public function id(): ?int;

    public function account(): ?Account;
}
