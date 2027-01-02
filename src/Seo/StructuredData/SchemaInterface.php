<?php

declare(strict_types=1);

namespace App\Seo\StructuredData;

/**
 * Contrat d'un type schema.org converti en tableau pour le JSON-LD.
 */
interface SchemaInterface
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
