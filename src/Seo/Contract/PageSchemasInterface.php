<?php

declare(strict_types=1);

namespace App\Seo\Contract;

/**
 * Données structurées communes aux pages. Les chemins sont internes ; les adresses absolues sont ajoutées ici.
 */
interface PageSchemasInterface
{
    /**
     * Rassemble les blocs d'une page ; un bloc null est ignoré.
     *
     * @param array<string, mixed>|null ...$schemas
     * @return array<string, mixed>
     */
    public function graph(?array ...$schemas): array;

    /**
     * @param list<array{name: string, path: string}> $items
     * @return array<string, mixed>
     */
    public function breadcrumbs(string $path, array $items): array;

    /**
     * Rend null si aucune question n'a de réponse.
     *
     * @param list<array<string, mixed>> $items
     * @return array<string, mixed>|null
     */
    public function faq(string $path, array $items, string $answerKey = 'reponse'): ?array;

    /**
     * @return array<string, mixed>
     */
    public function organization(): array;

    /**
     * @return array<string, mixed>
     */
    public function webSite(): array;

    /**
     * @return array<string, mixed>
     */
    public function contactPage(string $path, string $name, string $description): array;

    /**
     * @return array<string, mixed>
     */
    public function webApplication(string $path, string $name, string $description, string $category, bool $isFree = false): array;

    /**
     * @param list<array{name: string, path: string}> $items
     * @return array<string, mixed>
     */
    public function itemList(string $path, array $items): array;

    /**
     * @param list<array{name: string, path: string}> $items
     * @return array<string, mixed>
     */
    public function collectionPage(string $path, string $name, string $description, array $items): array;
}
