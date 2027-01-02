<?php

declare(strict_types=1);

namespace App\Content\Contract;

/**
 * Permet aux autres modules de vérifier l'existence d'un schéma config/content/<page>.php.
 */
interface ContentSchemaProviderInterface
{
    public function hasPage(string $page): bool;
}
