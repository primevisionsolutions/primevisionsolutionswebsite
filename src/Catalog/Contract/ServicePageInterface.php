<?php

declare(strict_types=1);

namespace App\Catalog\Contract;

/**
 * Relie un code ou une adresse de service à son gabarit et fournit ses formules traduites.
 */
interface ServicePageInterface
{
    /**
     * @return array{code: string, slug: string, contentPage: string, template: string, stylesheet: string, leadTitleWithDot: bool, links: array{single: array<string, array{0: string, 1: string, 2: string, 3: string}>, groups: array<string, array{0: string, 1: string, 2: array<int, array{0: string, 1: string}>}>}}|null
     */
    public function findBySlug(string $slug): ?array;

    /**
     * @return array{code: string, slug: string, contentPage: string, template: string, stylesheet: string, leadTitleWithDot: bool, links: array{single: array<string, array{0: string, 1: string, 2: string, 3: string}>, groups: array<string, array{0: string, 1: string, 2: array<int, array{0: string, 1: string}>}>}}|null
     */
    public function findByCode(string $code): ?array;

    /**
     * Retourne les formules du service avec repli champ par champ sur le français.
     *
     * @return list<array{code: string, price: int, formattedPrice: string, isMonthly: bool, isHighlighted: bool, name: string, tagline: string, delay: string, features: list<string>}>
     */
    public function plansForService(string $serviceCode, ?string $locale = null): array;
}
