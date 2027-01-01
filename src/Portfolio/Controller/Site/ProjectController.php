<?php

declare(strict_types=1);

namespace App\Portfolio\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;
use App\Localization\Contract\LocaleProviderInterface;
use App\Portfolio\Dto\ProjectView;
use App\Portfolio\Service\ProjectViewFactory;
use App\Seo\Contract\ContentSchemasInterface;
use App\Seo\Contract\PageSchemasInterface;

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
        private readonly PageSchemasInterface $pageSchemas,
        private readonly ContentSchemasInterface $contentSchemas,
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
            'shareImage' => $project->galleryImages[0] ?? null,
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
        return $this->pageSchemas->graph(
            $this->pageSchemas->breadcrumbs($project->url, [
                ['name' => $this->content->text('realisations.ouverture.fil_accueil', $locale), 'path' => '/'],
                ['name' => $this->content->text('realisations.ouverture.fil_courant', $locale), 'path' => '/realisations'],
                ['name' => $project->name, 'path' => $project->url],
            ]),
            $this->contentSchemas->creativeWork(
                path: $project->url,
                title: $project->title,
                summary: $project->summary,
                year: $project->year,
                sector: $project->sector,
                technologies: $project->technologies,
                imagePath: $project->galleryImages[0]['src'] ?? null,
            ),
        );
    }
}
