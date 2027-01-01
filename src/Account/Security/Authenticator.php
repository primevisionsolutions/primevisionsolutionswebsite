<?php

declare(strict_types=1);

namespace App\Account\Security;

use App\Account\Entity\Account;
use App\Account\Repository\AccountRepository;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Core\Session\Session;
use App\Shared\Security\SecretCipher;

/**
 * Orchestre la connexion en deux étapes (mot de passe puis TOTP), la déconnexion et la journalisation.
 */
final class Authenticator
{
    public const string SESSION_PENDING_ID = '_auth_pending_totp_id';
    public const string SESSION_PENDING_AT = '_auth_pending_totp_at';
    public const int PENDING_TTL_SECONDS = 300;

    public const string RESULT_AUTHENTICATED = 'authenticated';
    public const string RESULT_TOTP_REQUIRED = 'totp_required';
    public const string RESULT_INVALID = 'invalid';
    public const string RESULT_RATE_LIMITED = 'rate_limited';
    public const string RESULT_EXPIRED = 'expired';
    public const string RESULT_MISSING = 'missing';

    public function __construct(
        private readonly AccountRepository $accountRepository,
        private readonly PasswordHasher $passwordHasher,
        private readonly LoginLimiter $loginLimiter,
        private readonly TotpGenerator $totpGenerator,
        private readonly TotpReplayGuard $replayGuard,
        private readonly SecretCipher $secretCipher,
        private readonly Session $session,
        private readonly CurrentAccount $currentAccount,
        private readonly ActivityLoggerInterface $activityLogger,
    ) {
    }

    public function attemptPassword(string $email, string $password, string $ip): string
    {
        $normalizedEmail = mb_strtolower(trim($email), 'UTF-8');
        if (!$this->loginLimiter->consume($ip, $normalizedEmail)) {
            $this->activityLogger->log('account.login.rate_limited', 'inconnu', ['step' => 'password']);

            return self::RESULT_RATE_LIMITED;
        }

        $account = $normalizedEmail !== '' ? $this->accountRepository->findByEmail($normalizedEmail) : null;
        // Vérification systématique (hash factice si compte inconnu) contre la mesure du temps de réponse.
        $hashToVerify = $account !== null ? $account->passwordHash : $this->passwordHasher->dummyHash();
        $passwordValid = $this->passwordHasher->verify($password, $hashToVerify);
        if ($account === null || !$passwordValid || !$account->isActive) {
            $subject = $account !== null ? (string) $account->id : 'inconnu';
            $this->activityLogger->log('account.login.failed', $subject, ['step' => 'password']);

            return self::RESULT_INVALID;
        }

        if ($this->passwordHasher->needsRehash($account->passwordHash)) {
            $this->accountRepository->updatePassword($account->id, $this->passwordHasher->hash($password));
            $refreshed = $this->accountRepository->findById($account->id);
            if ($refreshed !== null) {
                $account = $refreshed;
            }
        }

        if ($account->hasTotp()) {
            $this->startPendingTotp($account, $ip, $normalizedEmail);

            return self::RESULT_TOTP_REQUIRED;
        }

        $this->completeLogin($account, $ip, $normalizedEmail, false);

        return self::RESULT_AUTHENTICATED;
    }

    public function pendingStatus(): string
    {
        $accountId = (int) $this->session->get(self::SESSION_PENDING_ID, 0);
        $startedAt = (int) $this->session->get(self::SESSION_PENDING_AT, 0);
        if ($accountId <= 0 || $startedAt <= 0) {
            return self::RESULT_MISSING;
        }

        if ((time() - $startedAt) > self::PENDING_TTL_SECONDS) {
            $this->cancelPendingTotp();

            return self::RESULT_EXPIRED;
        }

        $account = $this->accountRepository->findById($accountId);
        if ($account === null || !$account->isActive || !$account->hasTotp()) {
            $this->cancelPendingTotp();

            return self::RESULT_MISSING;
        }

        return 'ok';
    }

    public function pendingAccount(): ?Account
    {
        if ($this->pendingStatus() !== 'ok') {
            return null;
        }

        $accountId = (int) $this->session->get(self::SESSION_PENDING_ID, 0);

        return $accountId > 0 ? $this->accountRepository->findById($accountId) : null;
    }

    public function verifyTotp(string $code, string $ip): string
    {
        $status = $this->pendingStatus();
        if ($status !== 'ok') {
            return $status;
        }

        $account = $this->accountRepository->findById((int) $this->session->get(self::SESSION_PENDING_ID, 0));
        if ($account === null || !$account->isActive || !$account->hasTotp()) {
            $this->cancelPendingTotp();

            return self::RESULT_MISSING;
        }

        $normalizedEmail = mb_strtolower(trim($account->email), 'UTF-8');
        if (!$this->loginLimiter->consume($ip, $normalizedEmail)) {
            $this->activityLogger->log('account.login.rate_limited', (string) $account->id, ['step' => 'totp']);

            return self::RESULT_RATE_LIMITED;
        }

        $secret = $this->secretCipher->decrypt((string) $account->totpSecret);
        $step = $this->totpGenerator->verify($secret, $code);
        if ($step === null || !$this->replayGuard->consumeStep($account->id, $step)) {
            $this->activityLogger->log('account.login.failed', (string) $account->id, ['step' => 'totp']);

            return self::RESULT_INVALID;
        }

        $this->completeLogin($account, $ip, $normalizedEmail, true);

        return self::RESULT_AUTHENTICATED;
    }

    public function cancelPendingTotp(): void
    {
        $this->session->remove(self::SESSION_PENDING_ID);
        $this->session->remove(self::SESSION_PENDING_AT);
    }

    public function logout(): void
    {
        $accountId = $this->currentAccount->id();
        if ($accountId !== null) {
            $this->activityLogger->log('account.logout', (string) $accountId);
        }

        $this->cancelPendingTotp();
        $this->currentAccount->clear();
        $this->session->destroy();
    }

    private function startPendingTotp(Account $account, string $ip, string $normalizedEmail): void
    {
        $this->loginLimiter->release($ip, $normalizedEmail);
        $this->currentAccount->clear();
        $this->session->regenerate();
        $this->session->set(self::SESSION_PENDING_ID, $account->id);
        $this->session->set(self::SESSION_PENDING_AT, time());
        $this->session->remove('_csrf_tokens');
        $this->activityLogger->log('account.login.password_ok', (string) $account->id, ['totp_required' => true]);
    }

    private function completeLogin(Account $account, string $ip, string $normalizedEmail, bool $usedTotp): void
    {
        $this->loginLimiter->clear($ip, $normalizedEmail);
        $this->cancelPendingTotp();
        $this->session->regenerate();
        $this->session->remove('_csrf_tokens');
        $this->accountRepository->updateLastLogin($account->id);
        $this->currentAccount->set($account);
        $this->activityLogger->log('account.login', (string) $account->id, ['totp' => $usedTotp]);
    }
}
