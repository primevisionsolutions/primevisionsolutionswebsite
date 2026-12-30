<?php

declare(strict_types=1);

namespace App\Account\Repository;

use App\Account\Entity\Account;
use App\Core\Database\Database;
use App\Core\Security\AccountRole;

/**
 * Lit et écrit les comptes d'administration dans la table account via des requêtes préparées.
 */
final class AccountRepository
{
    public function __construct(
        private readonly Database $database,
    ) {
    }

    public function findById(int $id): ?Account
    {
        $row = $this->database->fetchOne('SELECT * FROM account WHERE id = :id LIMIT 1', ['id' => $id]);

        return $row !== null ? $this->hydrate($row) : null;
    }

    public function findByEmail(string $email): ?Account
    {
        $normalized = mb_strtolower(trim($email), 'UTF-8');
        $row = $this->database->fetchOne(
            'SELECT * FROM account WHERE LOWER(email) = :email LIMIT 1',
            ['email' => $normalized],
        );

        return $row !== null ? $this->hydrate($row) : null;
    }

    /**
     * @return list<Account>
     */
    public function findAll(?string $search = null, ?bool $active = null): array
    {
        $conditions = [];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $term = '%' . mb_strtolower(trim($search), 'UTF-8') . '%';
            $conditions[] = '(LOWER(display_name) LIKE :term_name OR LOWER(email) LIKE :term_email)';
            $params['term_name'] = $term;
            $params['term_email'] = $term;
        }

        if ($active !== null) {
            $conditions[] = 'is_active = :is_active';
            $params['is_active'] = $active ? 1 : 0;
        }

        $sql = 'SELECT * FROM account';
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY display_name ASC, id ASC';

        $rows = $this->database->fetchAll($sql, $params);

        return array_map(fn (array $row): Account => $this->hydrate($row), $rows);
    }

    public function countActiveAdmins(?int $excludingId = null): int
    {
        if ($excludingId !== null) {
            $row = $this->database->fetchOne(
                'SELECT COUNT(*) AS total FROM account WHERE role = :role AND is_active = 1 AND id <> :id',
                ['role' => AccountRole::Admin->value, 'id' => $excludingId],
            );
        } else {
            $row = $this->database->fetchOne(
                'SELECT COUNT(*) AS total FROM account WHERE role = :role AND is_active = 1',
                ['role' => AccountRole::Admin->value],
            );
        }

        return (int) ($row['total'] ?? 0);
    }

    public function insert(
        string $email,
        string $displayName,
        string $passwordHash,
        AccountRole $role,
        bool $isActive = true,
    ): int {
        $this->database->execute(
            'INSERT INTO account (email, display_name, password, role, is_active, created_at, updated_at)
             VALUES (:email, :display_name, :password, :role, :is_active, UTC_TIMESTAMP(), UTC_TIMESTAMP())',
            [
                'email' => mb_strtolower(trim($email), 'UTF-8'),
                'display_name' => trim($displayName),
                'password' => $passwordHash,
                'role' => $role->value,
                'is_active' => $isActive ? 1 : 0,
            ],
        );

        return $this->database->lastInsertId();
    }

    public function update(
        int $id,
        string $email,
        string $displayName,
        AccountRole $role,
        bool $isActive,
    ): void {
        $this->database->execute(
            'UPDATE account
             SET email = :email, display_name = :display_name, role = :role, is_active = :is_active, updated_at = UTC_TIMESTAMP()
             WHERE id = :id',
            [
                'id' => $id,
                'email' => mb_strtolower(trim($email), 'UTF-8'),
                'display_name' => trim($displayName),
                'role' => $role->value,
                'is_active' => $isActive ? 1 : 0,
            ],
        );
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $this->database->execute(
            'UPDATE account SET password = :password, updated_at = UTC_TIMESTAMP() WHERE id = :id',
            [
                'id' => $id,
                'password' => $passwordHash,
            ],
        );
    }

    public function updateTotp(int $id, ?string $encryptedSecret, ?int $lastStep = null): void
    {
        $this->database->execute(
            'UPDATE account SET totp_secret = :secret, totp_last_step = :last_step, updated_at = UTC_TIMESTAMP() WHERE id = :id',
            [
                'id' => $id,
                'secret' => $encryptedSecret,
                'last_step' => $lastStep,
            ],
        );
    }

    /**
     * Active le secret TOTP seulement si aucune clé n'est encore enregistrée en base.
     */
    public function enableTotpIfNull(int $id, string $encryptedSecret, int $lastStep): bool
    {
        $affected = $this->database->execute(
            'UPDATE account SET totp_secret = :secret, totp_last_step = :last_step, updated_at = UTC_TIMESTAMP()
             WHERE id = :id AND (totp_secret IS NULL OR totp_secret = \'\')',
            [
                'id' => $id,
                'secret' => $encryptedSecret,
                'last_step' => $lastStep,
            ],
        );

        return $affected === 1;
    }

    /**
     * Enregistre de façon atomique la période TOTP consommée et retourne vrai seulement si elle est strictement plus récente.
     */
    public function updateTotpLastStep(int $id, int $step): bool
    {
        $affected = $this->database->execute(
            'UPDATE account
             SET totp_last_step = :step_value, updated_at = UTC_TIMESTAMP()
             WHERE id = :id AND (totp_last_step IS NULL OR totp_last_step < :step_check)',
            [
                'id' => $id,
                'step_value' => $step,
                'step_check' => $step,
            ],
        );

        return $affected === 1;
    }

    public function updateLastLogin(int $id): void
    {
        $this->database->execute(
            'UPDATE account SET last_login_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP() WHERE id = :id',
            [
                'id' => $id,
            ],
        );
    }

    public function delete(int $id): void
    {
        $this->database->execute('DELETE FROM account WHERE id = :id', ['id' => $id]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Account
    {
        $role = AccountRole::tryFrom((string) ($row['role'] ?? '')) ?? AccountRole::Editor;
        $secret = $row['totp_secret'] ?? null;
        $lastStep = $row['totp_last_step'] ?? null;
        $lastLogin = $row['last_login_at'] ?? null;

        return new Account(
            id: (int) ($row['id'] ?? 0),
            email: (string) ($row['email'] ?? ''),
            displayName: (string) ($row['display_name'] ?? ''),
            passwordHash: (string) ($row['password'] ?? ''),
            role: $role,
            totpSecret: is_string($secret) && $secret !== '' ? $secret : null,
            totpLastStep: $lastStep !== null ? (int) $lastStep : null,
            isActive: ((int) ($row['is_active'] ?? 0)) === 1,
            lastLoginAt: is_string($lastLogin) && $lastLogin !== '' ? $lastLogin : null,
            createdAt: (string) ($row['created_at'] ?? ''),
            updatedAt: (string) ($row['updated_at'] ?? ''),
        );
    }
}
