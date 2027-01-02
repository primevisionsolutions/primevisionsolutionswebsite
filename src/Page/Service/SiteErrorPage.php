<?php

declare(strict_types=1);

namespace App\Page\Service;

use App\Content\Contract\ContentReaderInterface;
use App\Core\Error\ErrorPageInterface;
use App\Core\Http\Request;
use App\Core\Security\SafeUrl;
use App\Core\View\ViewFactory;

/**
 * Habille les erreurs 404 et 500 avec l'en-tête, le pied de page et les textes du site.
 */
final class SiteErrorPage implements ErrorPageInterface
{
    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly ViewFactory $views,
    ) {
    }

    public function render(Request $request, int $status): string
    {
        $section = $status === 404 ? 'introuvable' : 'interne';
        $texts = $this->content->section('erreurs', $section);
        $links = [];
        foreach ($this->content->items('erreurs.liens.liste') as $item) {
            $links[] = $this->readLink($item['lien'] ?? null);
        }

        return $this->views->create($request)->render('site/pages/text/message', [
            'currentPath' => $request->path(),
            'title' => (string) ($texts['titre_google'] ?? ''),
            'heading' => (string) ($texts['titre'] ?? ''),
            'text' => (string) ($texts['texte'] ?? ''),
            'action' => $this->readLink($texts['bouton'] ?? null),
            'links' => array_values(array_filter($links, static fn (array $link): bool => $link['label'] !== '')),
        ]);
    }

    /** @return array{label: string, url: string} */
    private function readLink(mixed $raw): array
    {
        $link = is_array($raw) ? $raw : [];

        return [
            'label' => trim((string) ($link['label'] ?? '')),
            'url' => SafeUrl::sanitize(is_string($link['url'] ?? null) ? $link['url'] : null, allowAnchor: true) ?? '/',
        ];
    }
}
