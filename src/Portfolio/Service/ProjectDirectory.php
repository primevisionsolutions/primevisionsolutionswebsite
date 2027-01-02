<?php

declare(strict_types=1);

namespace App\Portfolio\Service;

use App\Media\Contract\MediaStorageInterface;
use App\Portfolio\Dto\ProjectCard;
use App\Portfolio\Entity\Project;
use App\Portfolio\Entity\ProjectTranslation;
use App\Portfolio\Repository\PublishedProjectRepository;

/**
 * Prépare les cartes des réalisations en ligne pour la page Réalisations.
 */
final class ProjectDirectory
{
    /** Filtre de la page associé à chaque service ; les autres services restent sous « Tous ». */
    private const array FILTER_GROUPS = [
        'web' => 'sites',
        'shop' => 'sites',
        'app' => 'applications',
        'mobile' => 'applications',
        'ai' => 'assistants',
        'ux' => 'design',
    ];

    public function __construct(
        private readonly PublishedProjectRepository $projects,
        private readonly MediaStorageInterface $media,
    ) {
    }

    /**
     * @return list<ProjectCard>
     */
    public function cards(string $locale = 'fr'): array
    {
        $projects = $this->projects->findAll();
        $translations = $this->projects->findTranslations(
            array_map(static fn (Project $project): int => $project->id, $projects),
            $locale,
        );
        $cards = [];
        foreach ($projects as $project) {
            $translation = $translations[$project->id] ?? null;
            if ($translation !== null) {
                $cards[] = $this->buildCard($project, $translation, $locale);
            }
        }

        return $cards;
    }

    /**
     * @param list<ProjectCard> $cards
     * @return list<string>
     */
    public function technologies(array $cards): array
    {
        $names = [];
        foreach ($cards as $card) {
            foreach ($card->technologies as $technology) {
                $names[$technology] = true;
            }
        }
        $list = array_map(strval(...), array_keys($names));
        usort($list, strcasecmp(...));

        return $list;
    }

    private function buildCard(Project $project, ProjectTranslation $translation, string $locale): ProjectCard
    {
        return new ProjectCard(
            name: $translation->name !== '' ? $translation->name : $translation->title,
            url: '/realisations/' . $project->slug,
            serviceCode: $project->serviceCode,
            filterGroup: self::FILTER_GROUPS[$project->serviceCode] ?? '',
            phrase: $translation->cardText !== '' ? $translation->cardText : $translation->summary,
            sector: $translation->sector,
            duration: $translation->duration,
            technologies: $project->technologies,
            demoKey: $project->demoKey ?? '',
            image: $this->firstImage($project, $locale),
        );
    }

    /**
     * @return array{src: string, srcset: string, width: int, height: int, alt: string}|null
     */
    private function firstImage(Project $project, string $locale): ?array
    {
        $mediaId = $project->coverMediaId ?? $project->galleryIds[0] ?? null;
        $media = $mediaId !== null ? $this->media->find($mediaId) : null;
        if ($media === null) {
            return null;
        }

        $alt = $this->media->findAlt($media->id, $locale);
        if ($alt === null || trim($alt) === '') {
            $alt = $this->media->findAlt($media->id, 'fr') ?? '';
        }

        return [
            'src' => '/media/' . ltrim($media->path, '/'),
            'srcset' => $this->media->srcset($media->path, $media->width),
            'width' => $media->width,
            'height' => $media->height,
            'alt' => trim($alt),
        ];
    }
}
