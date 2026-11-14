<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Comptes de l'administration (table admin_users).
 */
interface AdminDirectory
{
    /** La base est configurée et la table des comptes est prête. */
    public function isReady(): bool;

    /** Nombre de comptes actifs. */
    public function activeCount(): int;

    /** @return array<string, mixed>|null compte (avec password_hash, is_active, role…) */
    public function find(int $id): ?array;

    /** Empreinte du mot de passe : change dès que le mot de passe est modifié (invalide les autres sessions). */
    public function passwordFingerprint(string $passwordHash): string;
}
