<?php

declare(strict_types=1);

namespace App\Core\Routing;

use App\Core\Security\AccountRole;

/**
 * Définit une route HTTP enregistrée auprès du routeur.
 */
final readonly class Route
{
    /**
     * @param list<string> $methods
     * @param array{0: class-string, 1: string} $handler
     */
    public function __construct(
        public string $name,
        public array $methods,
        public string $path,
        public array $handler,
        public ?AccountRole $role = null,
        public int $priority = 0,
    ) {
    }
}
