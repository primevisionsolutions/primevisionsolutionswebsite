<?php

declare(strict_types=1);

namespace App\Portfolio\Contract;

/**
 * Permet la synchronisation rejouable des titres SEO des réalisations.
 */
interface ProjectSeoTitleSyncInterface
{
    /**
     * @return list<array{project_id: int, slug: string, locale: string, seo_title: string|null}>
     */
    public function listSeoTitles(): array;

    public function updateSeoTitle(int $projectId, string $locale, string $seoTitle): void;
}
