<?php

declare(strict_types=1);

namespace App\Portfolio\Service;

use App\Blog\Contract\PublishedArticleReaderInterface;
use App\Catalog\Contract\PriceProviderInterface;
use App\Catalog\Contract\ServicePageInterface;
use App\Core\Http\HttpException;
use App\Media\Contract\MediaStorageInterface;
use App\Portfolio\Dto\ProjectView;
use App\Portfolio\Entity\Project;
use App\Portfolio\Entity\ProjectTranslation;
use App\Portfolio\Repository\PublishedProjectRepository;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;

/**
 * Construit le modèle de vue complet d'une réalisation publique à partir du slug demandé.
 */
final class ProjectViewFactory
{
    /** Liste fermée des démonstrations interactives : aucun chemin de fichier n'est dérivé de la base. */
    private const array DEMO_CONFIG = [
        'autocare-connect' => [
            'partial' => 'autocare_connect',
            'captions' => [
                'realisation.galerie.legende_autocare_1',
                'realisation.galerie.legende_autocare_2',
                'realisation.galerie.legende_autocare_3',
            ],
        ],
        'atelier-nova' => [
            'partial' => 'atelier_nova',
            'captions' => [
                'realisation.galerie.legende_nova_1',
                'realisation.galerie.legende_nova_2',
                'realisation.galerie.legende_nova_3',
                'realisation.galerie.legende_nova_4',
            ],
        ],
        'restopilot' => [
            'partial' => 'restopilot',
            'captions' => [
                'realisation.galerie.legende_restopilot_1',
                'realisation.galerie.legende_restopilot_2',
                'realisation.galerie.legende_restopilot_3',
                'realisation.galerie.legende_restopilot_4',
            ],
        ],
        'mediflow' => [
            'partial' => 'mediflow',
            'captions' => [
                'realisation.galerie.legende_mediflow_1',
                'realisation.galerie.legende_mediflow_2',
                'realisation.galerie.legende_mediflow_3',
            ],
        ],
    ];

    public function __construct(
        private readonly PublishedProjectRepository $projects,
        private readonly MediaStorageInterface $media,
        private readonly ServicePageInterface $services,
        private readonly PriceProviderInterface $prices,
        private readonly SettingsInterface $settings,
        private readonly RelatedProjects $relatedProjects,
        private readonly PublishedArticleReaderInterface $articles,
    ) {
    }

    public function create(string $slug, string $locale = 'fr'): ProjectView
    {
        $allProjects = $this->projects->findAll();
        [$current, $rank] = $this->locateBySlug($allProjects, $slug);
        if ($current === null) {
            throw new HttpException(404, 'Réalisation introuvable.');
        }

        $translations = $this->projects->findTranslations(
            array_map(static fn (Project $project): int => $project->id, $allProjects),
            $locale,
        );
        $translation = $translations[$current->id] ?? null;
        if ($translation === null) {
            throw new HttpException(404, 'Réalisation introuvable.');
        }

        $demoKey = $current->demoKey !== null && isset(self::DEMO_CONFIG[$current->demoKey])
            ? $current->demoKey
            : null;
        $demo = $demoKey !== null ? self::DEMO_CONFIG[$demoKey] : null;
        $servicePage = $this->services->findByCode($current->serviceCode);

        return new ProjectView(
            id: $current->id,
            slug: $current->slug,
            url: '/realisations/' . $current->slug,
            tone: $rank % 4,
            kind: $current->kind,
            year: $current->year,
            serviceCode: $current->serviceCode,
            serviceUrl: $servicePage !== null ? '/' . ltrim($servicePage['slug'], '/') : null,
            startingPrice: $this->prices->startingPrice($current->serviceCode),
            isMonthlyService: $current->serviceCode === 'maint',
            name: $translation->name !== '' ? $translation->name : $translation->title,
            title: $translation->title !== '' ? $translation->title : $translation->name,
            sector: $translation->sector,
            duration: $translation->duration,
            summary: $translation->summary,
            contextHtml: $translation->contextHtml,
            approachHtml: $translation->approachHtml,
            approachPoints: $translation->approachPoints,
            solution: $this->filterSolution($translation->solution),
            contents: $translation->contents,
            technologies: $current->technologies,
            disclaimer: $translation->disclaimer,
            seoTitle: $translation->seoTitle,
            isIndexable: $current->isIndexable,
            demoKey: $demoKey,
            demoPartial: $demo['partial'] ?? null,
            demoCaptionKeys: $demo['captions'] ?? [],
            galleryImages: $demo === null ? $this->buildGallery($current, $locale) : [],
            relatedProjects: $this->resolveRelatedProjects($current, $allProjects, $translations),
            relatedArticles: $this->resolveRelatedArticles($current, $locale),
        );
    }

    /**
     * @param list<Project> $allProjects
     * @return array{0: ?Project, 1: int}
     */
    private function locateBySlug(array $allProjects, string $slug): array
    {
        foreach ($allProjects as $rank => $project) {
            if ($project->slug === $slug) {
                return [$project, $rank];
            }
        }

        return [null, 0];
    }

    /**
     * @param list<array{title: string, text: string}> $solution
     * @return list<array{title: string, text: string}>
     */
    private function filterSolution(array $solution): array
    {
        return array_values(array_filter(
            $solution,
            static fn (array $item): bool => trim($item['title']) !== '' || trim($item['text']) !== '',
        ));
    }

    /**
     * @return list<array{src: string, srcset: string, width: int, height: int, alt: string}>
     */
    private function buildGallery(Project $project, string $locale): array
    {
        $mediaIds = [];
        if ($project->coverMediaId !== null) {
            $mediaIds[] = $project->coverMediaId;
        }
        foreach ($project->galleryIds as $galleryId) {
            if (!in_array($galleryId, $mediaIds, true)) {
                $mediaIds[] = $galleryId;
            }
        }

        $images = [];
        foreach ($mediaIds as $mediaId) {
            $media = $this->media->find($mediaId);
            if ($media === null) {
                continue;
            }
            $alt = $this->media->findAlt($media->id, $locale);
            if (($alt === null || trim($alt) === '') && $locale !== 'fr') {
                $alt = $this->media->findAlt($media->id, 'fr');
            }
            $images[] = [
                'src' => '/media/' . ltrim($media->path, '/'),
                'srcset' => $this->media->srcset($media->path, $media->width),
                'width' => $media->width,
                'height' => $media->height,
                'alt' => trim((string) ($alt ?? '')),
            ];
        }

        return $images;
    }

    /**
     * @param list<Project> $allProjects
     * @param array<int, ProjectTranslation> $translations
     * @return list<array{url: string, tone: int, serviceCode: string, name: string, title: string}>
     */
    private function resolveRelatedProjects(Project $current, array $allProjects, array $translations): array
    {
        if (!$this->settings->get(SettingKey::LinksRelatedProjects)) {
            return [];
        }

        return $this->relatedProjects->select($current, $allProjects, $translations);
    }

    /**
     * @return list<\App\Blog\Dto\PublishedArticleLink>
     */
    private function resolveRelatedArticles(Project $current, string $locale): array
    {
        if (!$this->settings->get(SettingKey::LinksRelatedArticles)) {
            return [];
        }

        return $this->articles->findPublishedByIds($current->relatedArticleIds, $locale, 3);
    }
}
