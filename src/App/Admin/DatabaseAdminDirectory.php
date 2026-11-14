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
        return \App\Cms\CmsStore::databaseEnabled() && \App\Admin\AdminUsers::ready();
    }

    public function activeCount(): int
    {
        return \App\Admin\AdminUsers::count();
    }

    public function find(int $id): ?array
    {
        return \App\Admin\AdminUsers::find($id);
    }

    public function passwordFingerprint(string $passwordHash): string
    {
        return \App\Admin\AdminUsers::pwFingerprint($passwordHash);
    }
}
