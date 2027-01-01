<?php

declare(strict_types=1);

namespace App\Portfolio\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;
use App\Localization\Contract\LocaleProviderInterface;
use App\Portfolio\Dto\ProjectView;
use App\Portfolio\Service\ProjectViewFactory;

/**
 * Affiche la page publique d'une réalisation et ses données structurées.
 */
final class ProjectController
{
    public function __construct(
        private readonly ProjectViewFactory $factory,
        private readonly ContentReaderInterface $content,
        private readonly LocaleProviderInterface $locales,
        private readonly ViewFactory $views,
        private readonly Config $config,
    ) {
    }

    /**
     * @param array<string, string> $params
     */
    public function show(Request $request, array $params): Response
    {
        $slug = (string) ($params['slug'] ?? '');
        $locale = $this->locales->current();
        $project = $this->factory->create($slug, $locale);
        $title = ($project->seoTitle !== null && trim($project->seoTitle) !== '')
            ? $project->seoTitle
            : $project->title . ' – Prime Vision Solutions';

        $html = $this->views->create($request)->render('site/pages/project/show', [
            'currentPath' => $project->url,
            'title' => $title,
            'description' => $project->summary,
            'isIndexable' => $project->isIndexable,
            'hasTurnstile' => true,
            'pageStyles' => ['styles/pages/project.css', 'styles/pages/project-demos.css'],
            'structuredData' => $this->buildStructuredData($project, $locale),
            'project' => $project,
        ]);

        return Response::html($html);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildStructuredData(ProjectView $project, string $locale): array
    {
        $baseUrl = rtrim($this->config->string('url', 'http://localhost'), '/');
        $pageUrl = $baseUrl . $project->url;

        $creativeWork = [
            '@type' => 'CreativeWork',
            '@id' => $pageUrl . '#work',
            'url' => $pageUrl,
            'name' => $project->title,
            'headline' => $project->title,
            'description' => $project->summary,
            'inLanguage' => $locale,
        ];
        if ($project->year !== null) {
            $creativeWork['dateCreated'] = (string) $project->year;
        }
        if ($project->sector !== '') {
            $creativeWork['genre'] = $project->sector;
        }
        if ($project->technologies !== []) {
            $creativeWork['keywords'] = implode(', ', $project->technologies);
        }
        if ($project->galleryImages !== []) {
            $creativeWork['image'] = $baseUrl . $project->galleryImages[0]['src'];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'BreadcrumbList',
                    '@id' => $pageUrl . '#breadcrumb',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => $this->content->text('realisations.ouverture.fil_accueil', $locale), 'item' => $baseUrl . '/'],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $this->content->text('realisations.ouverture.fil_courant', $locale), 'item' => $baseUrl . '/realisations'],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $project->name, 'item' => $pageUrl],
                    ],
                ],
                $creativeWork,
            ],
        ];
    }
}
