<?php

declare(strict_types=1);

namespace App\Portfolio\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;
use App\Localization\Contract\LocaleProviderInterface;
use App\Portfolio\Dto\ProjectCard;
use App\Portfolio\Service\ProjectDirectory;
use App\Seo\Contract\PageSchemasInterface;

/**
 * Affiche la page publique des réalisations, ses filtres et ses données structurées.
 */
final class ProjectListController
{
    private const string PATH = '/realisations';

    public function __construct(
        private readonly ProjectDirectory $directory,
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
        private readonly PageSchemasInterface $pageSchemas,
        private readonly LocaleProviderInterface $locales,
    ) {
    }

    public function index(Request $request): Response
    {
        $cards = $this->directory->cards($this->locales->current());
        $faqItems = $this->content->items('realisations.questions.liste');
        $next = $this->content->section('realisations', 'suite');

        $html = $this->views->create($request)->render('site/pages/projects/index', [
            'currentPath' => self::PATH,
            'title' => $this->content->text('realisations.referencement.titre'),
            'description' => $this->content->text('realisations.referencement.description'),
            'hasTurnstile' => true,
            'pageStyles' => ['styles/pages/service.css', 'styles/pages/projects.css', 'styles/pages/project-demos.css'],
            'structuredData' => $this->buildStructuredData($cards, $faqItems),
            'cards' => $cards,
            'technologies' => $this->directory->technologies($cards),
            'faqItems' => $faqItems,
            'configuratorLink' => $this->readLink($next['carte_lien'] ?? null, '/configurateur-style'),
            'nextLinks' => [
                $this->readLink($next['lien_1'] ?? null, '/tarifs'),
                $this->readLink($next['lien_2'] ?? null, '/simulateur'),
                $this->readLink($next['lien_3'] ?? null, '/audit-gratuit'),
            ],
        ]);

        return Response::html($html);
    }

    /**
     * @param list<ProjectCard> $cards
     * @param list<array<string, mixed>> $faqItems
     * @return array<string, mixed>
     */
    private function buildStructuredData(array $cards, array $faqItems): array
    {
        $items = array_map(static fn (ProjectCard $card): array => ['name' => $card->name, 'path' => $card->url], $cards);

        return $this->pageSchemas->graph(
            $this->pageSchemas->breadcrumbs(self::PATH, [
                ['name' => $this->content->text('realisations.ouverture.fil_accueil'), 'path' => '/'],
                ['name' => $this->content->text('realisations.ouverture.fil_courant'), 'path' => self::PATH],
            ]),
            $this->pageSchemas->collectionPage(
                self::PATH,
                $this->content->text('realisations.ouverture.titre'),
                $this->content->text('realisations.referencement.description'),
                $items,
            ),
            $this->pageSchemas->faq(self::PATH, $faqItems),
        );
    }

    /** @return array{label: string, url: string} */
    private function readLink(mixed $raw, string $fallbackUrl): array
    {
        $link = is_array($raw) ? $raw : [];

        return [
            'label' => trim((string) ($link['label'] ?? '')),
            'url' => SafeUrl::sanitize(is_string($link['url'] ?? null) ? $link['url'] : null, allowAnchor: true) ?? $fallbackUrl,
        ];
    }
}
