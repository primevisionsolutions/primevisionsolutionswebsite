<?php

declare(strict_types=1);

namespace App\Content\Contract;

/**
 * Contrat de lecture des textes, blocs HTML nettoyés, listes et réglages de contenu.
 */
interface ContentReaderInterface
{
    public function text(string $key, ?string $locale = null): string;

    public function html(string $key, ?string $locale = null): string;

    /**
     * @return list<array<string, mixed>>
     */
    public function items(string $key, ?string $locale = null): array;

    public function flag(string $key): bool;

    /**
     * @return array<string, mixed>
     */
    public function section(string $page, string $section, ?string $locale = null): array;
}
