<?php

declare(strict_types=1);

namespace App\Account\Security;

use App\Account\Repository\AccountRepository;

/**
 * Empêche la réutilisation d'un code TOTP déjà accepté sur la même période ou une période antérieure.
 */
final class TotpReplayGuard
{
    public function __construct(
        private readonly AccountRepository $accountRepository,
    ) {
    }

    public function consumeStep(int $accountId, int $step): bool
    {
        return $this->accountRepository->updateTotpLastStep($accountId, $step);
    }
}
