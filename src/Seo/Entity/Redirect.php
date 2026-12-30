<?php

declare(strict_types=1);

namespace App\Seo\Entity;

/**
 * Représente une redirection HTTP permanente ou temporaire enregistrée en base.
 */
final readonly class Redirect
{
    public function __construct(
        public int $id,
        public string $fromPath,
        public string $toPath,
        public int $statusCode,
        public string $createdAt,
        public string $updatedAt,
    ) {
    }
}
