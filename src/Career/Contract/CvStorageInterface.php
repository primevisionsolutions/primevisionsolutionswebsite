<?php

declare(strict_types=1);

namespace App\Career\Contract;

/**
 * Gère la résolution sécurisée et la suppression des fichiers CV stockés hors du dossier public.
 */
interface CvStorageInterface
{
    public function resolvePath(string $storedName): ?string;

    /**
     * Supprime le fichier CV. Retourne faux si le fichier existe encore et n'a pas pu être supprimé.
     */
    public function delete(string $storedName): bool;
}
