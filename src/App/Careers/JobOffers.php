<?php

declare(strict_types=1);

namespace App\Careers;

/**
 * Offres d'emploi publiées sur /carrieres (bibliothèque historique src/Cms/careers.php, chargée à la demande).
 */
final class JobOffers
{
    public function __construct(private readonly string $libraryFile) {}

    /** Identifiant d'URL nettoyé, ou chaîne vide s'il est invalide. */
    public function cleanSlug(string $slug): string
    {
        $this->load();

        return \App\Careers\CareerStore::cleanSlug($slug);
    }

    /**
     * Offre traduite dans la langue demandée.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $slug, bool $onlyPublished, string $lang): ?array
    {
        $this->load();

        return \App\Careers\CareerStore::offerFind($slug, $onlyPublished, $lang);
    }

    /**
     * Offre de référence en français (intitulé officiel conservé dans la base RH, statut réel).
     *
     * @return array<string, mixed>|null
     */
    public function findReference(string $slug): ?array
    {
        $this->load();

        return \App\Careers\CareerStore::offerRawFind($slug);
    }

    /**
     * Offres publiées, traduites dans la langue demandée.
     *
     * @return array<array-key, array<string, mixed>>
     */
    public function published(string $lang): array
    {
        $this->load();

        return \App\Careers\CareerStore::offersPublished($lang);
    }

    private function load(): void
    {
        require_once $this->libraryFile;
    }
}
