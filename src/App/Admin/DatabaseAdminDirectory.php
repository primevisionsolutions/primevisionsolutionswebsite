<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Comptes stockés dans MySQL (table admin_users), via la bibliothèque src/Admin/users.php.
 */
final class DatabaseAdminDirectory implements AdminDirectory
{
    public function isReady(): bool
    {
        return cms_db_enabled() && admin_users_ready();
    }

    public function activeCount(): int
    {
        return admin_users_count();
    }

    public function find(int $id): ?array
    {
        return admin_user_find($id);
    }

    public function passwordFingerprint(string $passwordHash): string
    {
        return admin_pw_fingerprint($passwordHash);
    }
}
