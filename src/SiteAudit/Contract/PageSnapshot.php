<?php

declare(strict_types=1);

namespace App\SiteAudit\Contract;

use App\SiteAudit\Dto\PageDocument;

/**
 * Instantané HTTP d'une page récupérée pour l'évaluation des critères d'audit.
 */
final readonly class PageSnapshot
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public string $url,
        public int $statusCode,
        public array $headers,
        public string $html,
        public int $size,
        public float $responseTime,
        public int $redirects,
        public ?PageDocument $document = null,
        public bool $hasSitemap = false,
        public bool $httpRedirectsToHttps = false,
    ) {
    }
}
