<?php

declare(strict_types=1);

namespace App\Http\Session;

/**
 * Accès à la session PHP du visiteur.
 */
interface Session
{
    /** Démarre la session (cookie durci) si nécessaire. */
    public function start(): void;

    /** Une session est-elle déjà ouverte pour cette requête ? */
    public function isActive(): bool;

    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value): void;

    public function remove(string $key): void;

    /** Vide toutes les données de la session (déconnexion, session expirée). */
    public function clear(): void;

    /** Lit une valeur puis la supprime (message « flash » affiché une seule fois). */
    public function pull(string $key, mixed $default = null): mixed;
}
