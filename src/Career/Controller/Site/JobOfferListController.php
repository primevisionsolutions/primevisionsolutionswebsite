<?php

declare(strict_types=1);

namespace App\Career\Controller\Site;

use App\Career\Service\JobOfferDirectory;
use App\Content\Contract\ContentReaderInterface;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;
use App\Seo\Contract\PageSchemasInterface;

/**
 * Affiche la page publique des carrières, les postes ouverts et leurs filtres.
 */
final class JobOfferListController
{
    private const string PATH = '/carrieres';

    public function __construct(
        private readonly JobOfferDirectory $directory,
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
        private readonly PageSchemasInterface $pageSchemas,
    ) {
    }

    public function index(Request $request): Response
    {
        $cards = $this->directory->cards();
        $offersContent = $this->content->section('carrieres', 'offres');
        $benefitsContent = $this->content->section('carrieres', 'avantages');
        $stepsContent = $this->content->section('carrieres', 'etapes');

        $html = $this->views->create($request)->render('site/pages/careers/index', [
            'currentPath' => self::PATH,
            'title' => $this->content->text('carrieres.referencement.titre'),
            'description' => $this->content->text('carrieres.referencement.description'),
            'hasTurnstile' => false,
            'pageStyles' => ['styles/pages/service.css', 'styles/pages/blog.css', 'styles/pages/careers.css'],
            'structuredData' => $this->buildStructuredData(),
            'cards' => $cards,
            'departments' => $this->directory->departments($cards),
            'skills' => $this->directory->skills($cards),
            'ctaLabel' => $cards !== [] ? $this->directory->countLabel(count($cards)) : '',
            'emptyLink' => $this->readLink($offersContent['vide_bouton'] ?? null, '/contact'),
            'agencyLink' => $this->readLink($benefitsContent['lien_agence'] ?? null, '/about'),
            'spontaneousLink' => $this->readLink($stepsContent['libre_bouton'] ?? null, '/contact'),
        ]);

        return Response::html($html);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildStructuredData(): array
    {
        return $this->pageSchemas->graph(
            $this->pageSchemas->breadcrumbs(self::PATH, [
                ['name' => $this->content->text('carrieres.ouverture.fil_accueil'), 'path' => '/'],
                ['name' => $this->content->text('carrieres.ouverture.fil_courant'), 'path' => self::PATH],
            ]),
        );
    }

    /**
     * @return array{label: string, url: string}
     */
    private function readLink(mixed $value, string $fallbackUrl): array
    {
        $link = is_array($value) ? $value : [];

        return [
            'label' => trim((string) ($link['label'] ?? '')),
            'url' => SafeUrl::sanitize(is_string($link['url'] ?? null) ? $link['url'] : null, allowAnchor: true) ?? $fallbackUrl,
        ];
    }
}
