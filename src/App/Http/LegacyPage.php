<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Page de la version 1 (pages/*.php) pas encore migrée vers un contrôleur.
 *
 * Elle doit être incluse dans la portée globale par le contrôleur frontal, car ces scripts lisent les
 * variables globales préparées par src/bootstrap.php ($services, $tarifs…). Chaque migration de module
 * remplace une page de ce type par un contrôleur (voir config/controllers.php).
 */
final class LegacyPage
{
    /**
     * @param array<string, string> $params
     */
    public function __construct(
        public readonly string $name,
        public readonly string $file,
        public readonly string $uriPath,
        public readonly array $params,
    ) {
    }
}
