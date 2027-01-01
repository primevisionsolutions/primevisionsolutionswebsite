<?php

declare(strict_types=1);

namespace App\Page\Service;

use App\Account\Contract\CurrentAccountInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Core\Http\HttpException;
use App\Page\Dto\CustomPageView;
use App\Page\Repository\CustomPageRepository;
use App\Page\Repository\CustomPageTranslationRepository;

/**
 * Construit la vue d'une page ajoutée : en ligne pour tous, en aperçu privé pour un compte connecté.
 */
final class CustomPageViewFactory
{
    private const string FALLBACK_LOCALE = 'fr';

    public function __construct(
        private readonly CustomPageRepository $pages,
        private readonly CustomPageTranslationRepository $translations,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly TokenReplacerInterface $tokens,
    ) {
    }

    public function create(string $slug, string $locale): CustomPageView
    {
        $page = $this->pages->findBySlug($slug);
        $isOnline = $page !== null && $page->status->isOnline($page->publishedAt);
        if ($page === null || (!$isOnline && $this->currentAccount->account() === null)) {
            throw new HttpException(404, 'Page introuvable.');
        }

        $french = $this->translations->findTranslation($page->id, self::FALLBACK_LOCALE);
        $translated = $locale === self::FALLBACK_LOCALE ? null : $this->translations->findTranslation($page->id, $locale);
        $seoTitle = $this->pick($translated?->seoTitle, $french?->seoTitle);

        return new CustomPageView(
            url: '/' . $page->slug,
            title: $this->pick($translated?->title, $french?->title),
            summary: $this->pick($translated?->summary, $french?->summary),
            bodyHtml: $this->pick($translated?->bodyHtml, $french?->bodyHtml),
            seoTitle: $seoTitle !== '' ? $seoTitle : null,
            isIndexable: $page->isIndexable,
            isPreview: !$isOnline,
        );
    }

    private function pick(?string $translated, ?string $french): string
    {
        $value = trim((string) $translated) !== '' ? (string) $translated : (string) $french;

        return $this->tokens->replace($value);
    }
}
