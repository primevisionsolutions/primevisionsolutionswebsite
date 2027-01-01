<?php

declare(strict_types=1);

namespace App\Team\Contract;

/**
 * Expose les membres de l'équipe aux autres modules (sélecteur auteur et contrôle d'accueil).
 */
interface TeamMemberProviderInterface
{
    /**
     * @return list<array{id: int, name: string}>
     */
    public function listChoices(): array;

    public function exists(int $id): bool;

    public function countVisible(): int;

    /**
     * Retourne le nom complet d'un membre visible par son identifiant, ou null s'il est absent ou masqué.
     */
    public function findVisibleNameById(int $id): ?string;
}
