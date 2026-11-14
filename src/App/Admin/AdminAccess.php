<?php

declare(strict_types=1);

namespace App\Admin;

/**
 * Décision du contrôle d'accès : compte connecté, ou page vers laquelle rediriger.
 */
final class AdminAccess
{
    /**
     * @param array<string, mixed>|null $user
     */
    private function __construct(
        public readonly ?array $user,
        public readonly ?string $redirect,
    ) {}

    /** @param array<string, mixed> $user */
    public static function granted(array $user): self
    {
        return new self($user, null);
    }

    public static function redirect(string $path): self
    {
        return new self(null, $path);
    }
}
