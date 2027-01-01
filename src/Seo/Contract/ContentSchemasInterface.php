<?php

declare(strict_types=1);

namespace App\Seo\Contract;

/**
 * Données structurées des contenus publiés : services, formules, articles, réalisations et offres d'emploi.
 */
interface ContentSchemasInterface
{
    /**
     * @param list<array{name: string, tagline: string, price: int}> $plans
     * @return array<string, mixed>
     */
    public function service(string $path, string $name, string $description, array $plans): array;

    /**
     * @param list<array{code: string, name: string, phrase: string, offers: list<array{name: string, tagline: string, price: int, isMonthly: bool}>}> $services
     * @return array<string, mixed>
     */
    public function offerCatalog(string $path, string $name, array $services): array;

    /**
     * @param list<array{path: string, title: string, publishedAt: string, imagePath: ?string}> $posts
     * @return array<string, mixed>
     */
    public function blog(string $path, string $name, string $description, array $posts): array;

    /**
     * @return array<string, mixed>
     */
    public function blogPosting(
        string $path,
        string $title,
        string $summary,
        string $publishedAt,
        string $modifiedAt,
        ?string $authorName,
        ?string $imagePath,
    ): array;

    /**
     * @param list<string> $technologies
     * @return array<string, mixed>
     */
    public function creativeWork(
        string $path,
        string $title,
        string $summary,
        ?int $year,
        string $sector,
        array $technologies,
        ?string $imagePath,
    ): array;

    /**
     * @return array<string, mixed>
     */
    public function jobPosting(
        string $path,
        string $title,
        string $descriptionHtml,
        string $publishedAt,
        string $reference,
        string $contractType,
    ): array;
}
