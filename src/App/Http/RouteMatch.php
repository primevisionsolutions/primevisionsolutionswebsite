<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Résultat du routage : soit une redirection permanente, soit une « page » (nom logique) et ses paramètres.
 */
final class RouteMatch
{
    /**
     * @param array<string, string> $params
     */
    private function __construct(
        public readonly string $page,
        public readonly array $params = [],
        public readonly ?string $redirect = null,
    ) {
    }

    /** @param array<string, string> $params */
    public static function page(string $page, array $params = []): self
    {
        return new self($page, $params);
    }

    public static function redirect(string $path): self
    {
        return new self('', [], $path);
    }

    public static function notFound(): self
    {
        return new self('404');
    }

    public function isRedirect(): bool
    {
        return $this->redirect !== null;
    }
}
