<?php

declare(strict_types=1);

namespace App\Portfolio\Controller\Site;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Config\Config;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;
use App\Portfolio\Dto\ProjectCard;
use App\Portfolio\Service\ProjectDirectory;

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
        private readonly Config $config,
    ) {
    }

    public function index(Request $request): Response
    {
        $cards = $this->directory->cards();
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
        $baseUrl = rtrim($this->config->string('url', 'http://localhost'), '/');
        $pageUrl = $baseUrl . self::PATH;
        $graph = [
            [
                '@type' => 'BreadcrumbList',
                '@id' => $pageUrl . '#breadcrumb',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => $this->content->text('realisations.ouverture.fil_accueil'), 'item' => $baseUrl . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $this->content->text('realisations.ouverture.fil_courant'), 'item' => $pageUrl],
                ],
            ],
            [
                '@type' => 'CollectionPage',
                '@id' => $pageUrl . '#collection',
                'url' => $pageUrl,
                'name' => $this->content->text('realisations.ouverture.titre'),
                'description' => $this->content->text('realisations.referencement.description'),
                'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $this->listItems($cards, $baseUrl)],
            ],
        ];
        if (($entities = $this->faqEntities($faqItems)) !== []) {
            $graph[] = ['@type' => 'FAQPage', '@id' => $pageUrl . '#faq', 'mainEntity' => $entities];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    /**
     * @param list<ProjectCard> $cards
     * @return list<array<string, mixed>>
     */
    private function listItems(array $cards, string $baseUrl): array
    {
        $items = [];
        foreach ($cards as $index => $card) {
            $items[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $card->name, 'url' => $baseUrl . $card->url];
        }

        return $items;
    }

    /**
     * @param list<array<string, mixed>> $faqItems
     * @return list<array<string, mixed>>
     */
    private function faqEntities(array $faqItems): array
    {
        $entities = [];
        foreach ($faqItems as $item) {
            $question = trim((string) ($item['question'] ?? ''));
            $answer = trim((string) ($item['reponse'] ?? ''));
            if ($question !== '' && $answer !== '') {
                $entities[] = ['@type' => 'Question', 'name' => $question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer]];
            }
        }

        return $entities;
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
