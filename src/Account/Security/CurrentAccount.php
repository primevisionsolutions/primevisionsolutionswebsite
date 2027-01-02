<?php

declare(strict_types=1);

namespace App\Account\Security;

use App\Account\Contract\CurrentAccountInterface;
use App\Account\Entity\Account;
use App\Account\Repository\AccountRepository;
use App\Core\Session\Session;

/**
 * Résout le compte administrateur connecté en vérifiant l'inactivité (2 h) et l'état actif.
 */
final class CurrentAccount implements CurrentAccountInterface
{
    public const string SESSION_ACCOUNT_ID = '_auth_account_id';
    public const string SESSION_LAST_ACTIVITY = '_auth_last_activity';
    public const string SESSION_PASSWORD_FINGERPRINT = '_auth_password_fingerprint';
    public const int IDLE_TIMEOUT_SECONDS = 7200;

    private bool $resolved = false;

    private ?Account $cached = null;

    public function __construct(
        private readonly Session $session,
        private readonly AccountRepository $accountRepository,
        private readonly string $sapi = PHP_SAPI,
    ) {
    }

    public function id(): ?int
    {
        return $this->account()?->id;
    }

    public function account(): ?Account
    {
        if ($this->sapi === 'cli') {
            return null;
        }

        if ($this->resolved) {
            return $this->cached;
        }

        $this->resolved = true;
        $rawId = $this->session->get(self::SESSION_ACCOUNT_ID);
        $accountId = is_int($rawId) ? $rawId : (is_string($rawId) && ctype_digit($rawId) ? (int) $rawId : 0);
        if ($accountId <= 0) {
            return null;
        }

        $lastActivity = (int) $this->session->get(self::SESSION_LAST_ACTIVITY, 0);
        $now = time();
        if ($lastActivity <= 0 || ($now - $lastActivity) > self::IDLE_TIMEOUT_SECONDS) {
            $this->clear();

            return null;
        }

        $account = $this->accountRepository->findById($accountId);
        if ($account === null || !$account->isActive) {
            $this->clear();

            return null;
        }

        $storedFingerprint = $this->session->get(self::SESSION_PASSWORD_FINGERPRINT);
        $expectedFingerprint = hash('sha256', $account->passwordHash);
        if (!is_string($storedFingerprint) || !hash_equals($expectedFingerprint, $storedFingerprint)) {
            $this->clear();

            return null;
        }

        $this->session->set(self::SESSION_LAST_ACTIVITY, $now);
        $this->cached = $account;

        return $account;
    }

    public function set(Account $account): void
    {
        $this->session->set(self::SESSION_ACCOUNT_ID, $account->id);
        $this->session->set(self::SESSION_LAST_ACTIVITY, time());
        $this->session->set(self::SESSION_PASSWORD_FINGERPRINT, hash('sha256', $account->passwordHash));
        $this->cached = $account;
        $this->resolved = true;
    }

    public function clear(): void
    {
        $this->session->remove(self::SESSION_ACCOUNT_ID);
        $this->session->remove(self::SESSION_LAST_ACTIVITY);
        $this->session->remove(self::SESSION_PASSWORD_FINGERPRINT);
        $this->cached = null;
        $this->resolved = true;
    }
}
