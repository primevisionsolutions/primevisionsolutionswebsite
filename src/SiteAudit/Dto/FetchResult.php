<?php

declare(strict_types=1);

namespace App\SiteAudit\Dto;

/**
 * Résultat d'une requête HTTP sécurisée avec en-têtes normalisés et durée mesurée.
 */
final readonly class FetchResult
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public string $finalUrl,
        public int $statusCode,
        public array $headers,
        public string $body,
        public int $size,
        public float $responseTime,
        public int $redirects,
    ) {
    }

    public function header(string $name): string
    {
        return $this->headers[strtolower($name)] ?? '';
    }
}
