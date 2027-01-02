<?php

declare(strict_types=1);

namespace App\Localization\Contract;

use App\Localization\Entity\Locale;

/**
 * Contrat d'accès aux langues actives, indexables, par défaut et courante.
 */
interface LocaleProviderInterface
{
    /**
     * @return list<Locale>
     */
    public function all(): array;

    /**
     * @return list<Locale>
     */
    public function active(): array;

    /**
     * @return list<Locale>
     */
    public function indexable(): array;

    public function default(): Locale;

    public function current(): string;

    public function exists(string $code): bool;
}
