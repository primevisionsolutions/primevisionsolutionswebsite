<?php

declare(strict_types=1);

namespace App\Account\Service;

use App\Account\Entity\Account;
use App\Account\Repository\AccountRepository;
use App\Account\Security\CurrentAccount;
use App\Account\Security\LoginLimiter;
use App\Account\Security\PasswordHasher;
use App\Account\Security\TotpGenerator;
use App\Account\Security\TotpReplayGuard;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Core\Security\AccountRole;
use App\Core\Session\Session;
use App\Shared\Security\SecretCipher;
use RuntimeException;

/**
 * Orchestre l'activation, la désactivation et la réinitialisation de la double authentification TOTP.
 */
final class TwoFactorManager
{
    private const string SESSION_SETUP_SECRET = '_totp_setup_secret';
    private const string SESSION_SETUP_ACCOUNT = '_totp_setup_account_id';

    public const string RESULT_OK = 'ok';
    public const string RESULT_INVALID = 'invalid';
    public const string RESULT_RATE_LIMITED = 'rate_limited';
    public const string RESULT_KEY_INVALID = 'key_invalid';
    public const string RESULT_ALREADY_ENABLED = 'already_enabled';
    public const string RESULT_FORBIDDEN = 'forbidden';
    public const string RESULT_NOT_FOUND = 'not_found';

    public function __construct(
        private readonly AccountRepository $accountRepository,
        private readonly SecretCipher $secretCipher,
        private readonly TotpGenerator $totpGenerator,
        private readonly TotpReplayGuard $replayGuard,
        private readonly PasswordHasher $passwordHasher,
        private readonly LoginLimiter $loginLimiter,
        private readonly CurrentAccount $currentAccount,
        private readonly Session $session,
        private readonly ActivityLoggerInterface $activityLogger,
    ) {
    }

    public function isEncryptionKeyValid(): bool
    {
        try {
            $this->secretCipher->encrypt('check');

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    /**
     * @return array{rawSecret: string, formattedSecret: string, provisioningUri: string, qrDataUri: string}|null
     */
    public function prepareSetup(Account $account): ?array
    {
        if (!$this->isEncryptionKeyValid()) {
            return null;
        }

        $storedSecret = $this->session->get(self::SESSION_SETUP_SECRET);
        $storedAccount = (int) $this->session->get(self::SESSION_SETUP_ACCOUNT, 0);
        if (!is_string($storedSecret) || $storedSecret === '' || $storedAccount !== $account->id) {
            $storedSecret = $this->totpGenerator->generateSecret();
            $this->session->set(self::SESSION_SETUP_SECRET, $storedSecret);
            $this->session->set(self::SESSION_SETUP_ACCOUNT, $account->id);
        }

        $uri = $this->totpGenerator->provisioningUri($storedSecret, $account->email);

        return [
            'rawSecret' => $storedSecret,
            'formattedSecret' => $this->totpGenerator->formatSecret($storedSecret),
            'provisioningUri' => $uri,
            'qrDataUri' => $this->totpGenerator->qrCodeDataUri($uri, 200),
        ];
    }

    public function clearPendingSetup(): void
    {
        $this->session->remove(self::SESSION_SETUP_SECRET);
        $this->session->remove(self::SESSION_SETUP_ACCOUNT);
    }

    public function enable(Account $account, string $code, string $ip): string
    {
        $fresh = $this->accountRepository->findById($account->id);
        if ($fresh !== null && $fresh->hasTotp()) {
            return $this->rejectAlreadyEnabled($account->id);
        }
        $pendingSecret = $this->session->get(self::SESSION_SETUP_SECRET);
        $pendingAccount = (int) $this->session->get(self::SESSION_SETUP_ACCOUNT, 0);
        if (!is_string($pendingSecret) || $pendingSecret === '' || $pendingAccount !== $account->id) {
            return self::RESULT_INVALID;
        }
        $normalizedEmail = mb_strtolower(trim($account->email), 'UTF-8');
        if (!$this->loginLimiter->consume($ip, $normalizedEmail)) {
            $this->activityLogger->log('account.totp.rate_limited', (string) $account->id, ['action' => 'enable']);

            return self::RESULT_RATE_LIMITED;
        }
        $step = $this->totpGenerator->verify($pendingSecret, $code);
        if ($step === null) {
            $this->activityLogger->log('account.totp.enable_failed', (string) $account->id);

            return self::RESULT_INVALID;
        }
        try {
            $encrypted = $this->secretCipher->encrypt($pendingSecret);
        } catch (RuntimeException) {
            return self::RESULT_KEY_INVALID;
        }
        if (!$this->accountRepository->enableTotpIfNull($account->id, $encrypted, $step)) {
            return $this->rejectAlreadyEnabled($account->id);
        }
        $this->clearPendingSetup();
        $this->loginLimiter->clear($ip, $normalizedEmail);
        $this->refreshCurrentAccount($account->id);
        $this->activityLogger->log('account.totp.enabled', (string) $account->id);

        return self::RESULT_OK;
    }

    private function rejectAlreadyEnabled(int $accountId): string
    {
        $this->clearPendingSetup();
        $this->refreshCurrentAccount($accountId);

        return self::RESULT_ALREADY_ENABLED;
    }

    public function disable(Account $account, string $currentPassword, string $code, string $ip): string
    {
        if (!$account->hasTotp()) {
            return self::RESULT_INVALID;
        }

        $normalizedEmail = mb_strtolower(trim($account->email), 'UTF-8');
        if (!$this->loginLimiter->consume($ip, $normalizedEmail)) {
            $this->activityLogger->log('account.totp.rate_limited', (string) $account->id, ['action' => 'disable']);

            return self::RESULT_RATE_LIMITED;
        }

        if (!$this->passwordHasher->verify($currentPassword, $account->passwordHash)) {
            $this->activityLogger->log('account.totp.disable_failed', (string) $account->id);

            return self::RESULT_INVALID;
        }

        try {
            $plainSecret = $this->secretCipher->decrypt((string) $account->totpSecret);
        } catch (RuntimeException) {
            return self::RESULT_KEY_INVALID;
        }

        $step = $this->totpGenerator->verify($plainSecret, $code);
        if ($step === null || !$this->replayGuard->consumeStep($account->id, $step)) {
            $this->activityLogger->log('account.totp.disable_failed', (string) $account->id);

            return self::RESULT_INVALID;
        }

        $this->accountRepository->updateTotp($account->id, null, null);
        $this->loginLimiter->clear($ip, $normalizedEmail);
        $this->refreshCurrentAccount($account->id);
        $this->activityLogger->log('account.totp.disabled', (string) $account->id);

        return self::RESULT_OK;
    }

    /**
     * @return array{status: string, targetName?: string}
     */
    public function resetForColleague(Account $admin, int $targetId, string $adminPassword, string $ip): array
    {
        if ($admin->role !== AccountRole::Admin || $targetId === $admin->id) {
            return ['status' => self::RESULT_FORBIDDEN];
        }

        $target = $this->accountRepository->findById($targetId);
        if ($target === null || !$target->hasTotp()) {
            return ['status' => self::RESULT_NOT_FOUND];
        }

        $normalizedEmail = mb_strtolower(trim($admin->email), 'UTF-8');
        if (!$this->loginLimiter->consume($ip, $normalizedEmail)) {
            $this->activityLogger->log('account.totp.rate_limited', (string) $target->id, ['action' => 'reset']);

            return ['status' => self::RESULT_RATE_LIMITED];
        }

        if (!$this->passwordHasher->verify($adminPassword, $admin->passwordHash)) {
            $this->activityLogger->log('account.totp.reset_failed', (string) $target->id, ['by' => $admin->id]);

            return ['status' => self::RESULT_INVALID];
        }

        $this->accountRepository->updateTotp($target->id, null, null);
        $this->loginLimiter->clear($ip, $normalizedEmail);
        $this->activityLogger->log('account.totp.reset', (string) $target->id, ['by' => $admin->id]);

        return ['status' => self::RESULT_OK, 'targetName' => $target->displayName];
    }

    /** @return list<Account> */
    public function listColleagues(Account $admin): array
    {
        return array_values(array_filter(
            $this->accountRepository->findAll(),
            static fn (Account $a): bool => $a->id !== $admin->id,
        ));
    }

    private function refreshCurrentAccount(int $accountId): void
    {
        $refreshed = $this->accountRepository->findById($accountId);
        if ($refreshed !== null) {
            $this->currentAccount->set($refreshed);
        }
    }
}
