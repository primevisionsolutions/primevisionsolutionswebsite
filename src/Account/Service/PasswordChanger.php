<?php

declare(strict_types=1);

namespace App\Account\Service;

use App\Account\Dto\PasswordChange;
use App\Account\Entity\Account;
use App\Account\Repository\AccountRepository;
use App\Account\Security\CurrentAccount;
use App\Account\Security\LoginLimiter;
use App\Account\Security\PasswordHasher;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Core\Session\Session;

/**
 * Change le mot de passe du compte connecté en fermant toutes ses autres sessions actives.
 */
final class PasswordChanger
{
    public const string RESULT_OK = 'ok';
    public const string RESULT_INVALID_CURRENT = 'invalid_current';
    public const string RESULT_SAME_PASSWORD = 'same_password';
    public const string RESULT_RATE_LIMITED = 'rate_limited';

    public function __construct(
        private readonly AccountRepository $accountRepository,
        private readonly PasswordHasher $passwordHasher,
        private readonly LoginLimiter $loginLimiter,
        private readonly CurrentAccount $currentAccount,
        private readonly Session $session,
        private readonly ActivityLoggerInterface $activityLogger,
    ) {
    }

    public function change(Account $account, PasswordChange $dto, string $ip): string
    {
        $normalizedEmail = mb_strtolower(trim($account->email), 'UTF-8');
        if (!$this->loginLimiter->consume($ip, $normalizedEmail)) {
            $this->activityLogger->log('account.password.rate_limited', (string) $account->id);

            return self::RESULT_RATE_LIMITED;
        }

        if (!$this->passwordHasher->verify($dto->currentPassword, $account->passwordHash)) {
            $this->activityLogger->log('account.password.failed', (string) $account->id);

            return self::RESULT_INVALID_CURRENT;
        }

        if ($dto->newPassword === $dto->currentPassword) {
            return self::RESULT_SAME_PASSWORD;
        }

        $this->loginLimiter->clear($ip, $normalizedEmail);
        $this->accountRepository->updatePassword($account->id, $this->passwordHasher->hash($dto->newPassword));
        $this->session->regenerate();
        $this->session->remove('_csrf_tokens');

        $refreshed = $this->accountRepository->findById($account->id);
        if ($refreshed !== null) {
            $this->currentAccount->set($refreshed);
        }

        $this->activityLogger->log('account.password.changed', (string) $account->id);

        return self::RESULT_OK;
    }
}
