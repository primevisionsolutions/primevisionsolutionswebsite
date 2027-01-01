<?php

declare(strict_types=1);

namespace App\SiteAudit\Dto;

use DOMDocument;
use DOMXPath;

/**
 * Représente le document HTML analysé une seule fois et partagé entre les 24 critères.
 */
final readonly class PageDocument
{
    /**
     * @param list<array<string, mixed>> $jsonLd
     * @param array<string, string> $openGraph
     * @param list<array{src: string, alt: ?string, hasWidth: bool, hasHeight: bool, hasModernSource?: bool}> $images
     * @param list<array{href: string, text: string}> $links
     * @param list<string> $scriptSrcs
     * @param list<string> $iframeSrcs
     * @param list<string> $classTokens
     * @param list<string> $actionButtons
     */
    public function __construct(
        public ?DOMDocument $dom,
        public ?DOMXPath $xpath,
        public string $title,
        public string $description,
        public int $h1Count,
        public int $h2Count,
        public string $lang,
        public string $canonical,
        public bool $hasNoindex,
        public bool $hasViewport,
        public bool $hasFavicon,
        public int $blockingHeadScripts,
        public array $jsonLd,
        public array $openGraph,
        public array $images,
        public array $links,
        public int $formCount,
        public int $landmarkCount,
        public bool $hasMainLandmark,
        public array $scriptSrcs,
        public array $iframeSrcs,
        public array $classTokens,
        public string $robotsTxt = '',
        public array $actionButtons = [],
    ) {
    }
}
