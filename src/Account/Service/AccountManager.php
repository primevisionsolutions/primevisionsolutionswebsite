<?php

declare(strict_types=1);

namespace App\Account\Service;

use App\Account\Dto\AccountInput;
use App\Account\Entity\Account;
use App\Account\Repository\AccountRepository;
use App\Account\Security\PasswordHasher;
use App\Account\Security\TotpGenerator;
use App\Account\Security\TotpReplayGuard;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Core\Security\AccountRole;

/**
 * Gère les comptes d'administration, les garde-fous de rôle et la logique TOTP (activation, retrait, réinitialisation).
 */
final class AccountManager
{
    public function __construct(
        private readonly AccountRepository $accountRepository,
        private readonly PasswordHasher $passwordHasher,
        private readonly SecretCipher $secretCipher,
        private readonly TotpGenerator $totpGenerator,
        private readonly TotpReplayGuard $replayGuard,
        private readonly ActivityLoggerInterface $activityLogger,
    ) {
    }

    /**
     * @return array{ok: bool, id?: int, error?: string}
     */
    public function create(AccountInput $input): array
    {
        if ($this->accountRepository->findByEmail($input->email) !== null) {
            return ['ok' => false, 'error' => 'account.error.email_taken'];
        }
        if ($input->password === null || $input->password === '') {
            return ['ok' => false, 'error' => 'account.error.password_length'];
        }

        $id = $this->accountRepository->insert(
            email: $input->email,
            displayName: $input->displayName,
            passwordHash: $this->passwordHasher->hash($input->password),
            role: $input->role,
            isActive: $input->isActive,
        );
        $this->activityLogger->log('account.created', (string) $id, ['role' => $input->role->value]);

        return ['ok' => true, 'id' => $id];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function update(Account $target, AccountInput $input, int $actorId): array
    {
        $existing = $this->accountRepository->findByEmail($input->email);
        if ($existing !== null && $existing->id !== $target->id) {
            return ['ok' => false, 'error' => 'account.error.email_taken'];
        }

        if (!$input->isActive && $target->id === $actorId) {
            return ['ok' => false, 'error' => 'account.error.cannot_disable_self'];
        }

        $losesAdmin = $target->role === AccountRole::Admin
            && $target->isActive
            && ($input->role !== AccountRole::Admin || !$input->isActive);
        if ($losesAdmin && $this->accountRepository->countActiveAdmins($target->id) === 0) {
            return ['ok' => false, 'error' => 'account.error.last_admin'];
        }

        $this->accountRepository->update($target->id, $input->email, $input->displayName, $input->role, $input->isActive);
        if ($input->password !== null && $input->password !== '') {
            $this->accountRepository->updatePassword($target->id, $this->passwordHasher->hash($input->password));
        }
        $this->activityLogger->log('account.updated', (string) $target->id, [
            'role' => $input->role->value,
            'active' => $input->isActive,
        ]);

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function setActive(Account $target, bool $active, int $actorId): array
    {
        if (!$active && $target->id === $actorId) {
            return ['ok' => false, 'error' => 'account.error.cannot_disable_self'];
        }
        if (!$active && $target->role === AccountRole::Admin && $target->isActive
            && $this->accountRepository->countActiveAdmins($target->id) === 0) {
            return ['ok' => false, 'error' => 'account.error.last_admin'];
        }

        $this->accountRepository->update($target->id, $target->email, $target->displayName, $target->role, $active);
        $this->activityLogger->log($active ? 'account.enabled' : 'account.disabled', (string) $target->id);

        return ['ok' => true];
    }

    /**
     * @return array{ok: bool, error?: string}
     */
    public function delete(Account $target, int $actorId): array
    {
        if ($target->id === $actorId) {
            return ['ok' => false, 'error' => 'account.error.cannot_delete_self'];
        }
        if ($target->role === AccountRole::Admin && $target->isActive
            && $this->accountRepository->countActiveAdmins($target->id) === 0) {
            return ['ok' => false, 'error' => 'account.error.last_admin'];
        }

        $this->accountRepository->delete($target->id);
        $this->activityLogger->log('account.deleted', (string) $target->id);

        return ['ok' => true];
    }

    public function enableTotp(Account $account, string $plainSecret, string $code): bool
    {
        $step = $this->totpGenerator->verify($plainSecret, $code);
        if ($step === null) {
            return false;
        }

        $encrypted = $this->secretCipher->encrypt($plainSecret);
        $this->accountRepository->updateTotp($account->id, $encrypted, $step);
        $this->activityLogger->log('account.totp.enabled', (string) $account->id);

        return true;
    }

    public function disableTotp(Account $account, string $currentPassword, string $code): bool
    {
        if (!$account->hasTotp() || !$this->passwordHasher->verify($currentPassword, $account->passwordHash)) {
            return false;
        }

        $plainSecret = $this->secretCipher->decrypt((string) $account->totpSecret);
        $step = $this->totpGenerator->verify($plainSecret, $code);
        if ($step === null || $this->replayGuard->isReplayed($account->totpLastStep, $step)) {
            return false;
        }

        $this->accountRepository->updateTotp($account->id, null, null);
        $this->activityLogger->log('account.totp.disabled', (string) $account->id);

        return true;
    }

    public function resetTotp(Account $target, Account $admin, string $adminPassword): bool
    {
        if ($admin->role !== AccountRole::Admin || $target->id === $admin->id) {
            return false;
        }
        if (!$this->passwordHasher->verify($adminPassword, $admin->passwordHash)) {
            return false;
        }

        $this->accountRepository->updateTotp($target->id, null, null);
        $this->activityLogger->log('account.totp.reset', (string) $target->id, ['by' => $admin->id]);

        return true;
    }
}
