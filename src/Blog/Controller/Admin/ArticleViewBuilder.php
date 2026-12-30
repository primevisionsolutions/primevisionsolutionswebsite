<?php

declare(strict_types=1);

namespace App\Blog\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Blog\Block\ArticleBlockCodec;
use App\Blog\Dto\ArticleInput;
use App\Blog\Entity\Article;
use App\Blog\Enum\ArticleTopic;
use App\Blog\Form\ArticleForm;
use App\Blog\Repository\ArticleRepository;
use App\Blog\Repository\ArticleTranslationRepository;
use App\Core\Security\AccountRole;
use App\Media\Contract\MediaStorageInterface;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;

/**
 * Construit le modèle de vue partagé de l'éditeur d'articles.
 */
final class ArticleViewBuilder
{
    public function __construct(
        private readonly ArticleRepository $repository,
        private readonly ArticleTranslationRepository $articleTranslations,
        private readonly ArticleBlockCodec $codec,
        private readonly MediaStorageInterface $media,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly ParisDate $parisDate,
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    public function buildNew(ArticleInput $input, array $errors, string $toast = ''): array
    {
        $zones = $this->resolveEditorZones($input->bodyJson, '[]');

        return $this->assemble(
            isNew: true,
            article: null,
            input: $input,
            zones: $zones,
            translatedLocales: [],
            confirmDelete: false,
            errors: $errors,
            toast: $toast,
        );
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    public function buildEdit(
        Article $article,
        ArticleInput $input,
        bool $confirmDelete,
        array $errors,
        string $toast = '',
    ): array {
        $translation = $this->articleTranslations->findTranslation($article->id, $input->locale);
        $zones = $this->resolveEditorZones($input->bodyJson, $translation?->bodyJson ?? '[]');

        return $this->assemble(
            isNew: false,
            article: $article,
            input: $input,
            zones: $zones,
            translatedLocales: $this->articleTranslations->findTranslatedLocales($article->id),
            confirmDelete: $confirmDelete,
            errors: $errors,
            toast: $toast,
        );
    }

    public function inputFromArticle(Article $article, string $locale): ArticleInput
    {
        $translation = $this->articleTranslations->findTranslation($article->id, $locale);
        $coverAlt = $article->coverMediaId !== null
            ? ($this->media->findAlt($article->coverMediaId, $locale) ?? '')
            : '';

        return new ArticleInput(
            locale: $locale,
            action: 'save',
            version: $article->version,
            title: $translation?->title ?? '',
            summary: $translation?->summary ?? '',
            seoTitle: $translation?->seoTitle ?? '',
            bodyJson: null,
            coverAlt: $coverAlt,
            slug: $article->slug,
            topic: $article->topic,
            status: $article->status,
            publishedAtInput: $this->parisDate->toInputValue($article->publishedAt),
            publishedAtUtc: $article->publishedAt,
            coverMediaId: $article->coverMediaId,
            serviceCode: $article->serviceCode,
            authorId: $article->authorId,
            relatedArticleIds: $article->relatedArticleIds,
            isIndexable: $article->isIndexable,
        );
    }

    public function emptyInput(string $locale = 'fr'): ArticleInput
    {
        return new ArticleInput(
            locale: $locale,
            action: 'save',
            version: 1,
            title: '',
            summary: '',
            seoTitle: '',
            bodyJson: null,
            coverAlt: '',
            slug: '',
            topic: ArticleTopic::Web,
            status: PublicationStatus::Draft,
            publishedAtInput: '',
            publishedAtUtc: null,
            coverMediaId: null,
            serviceCode: null,
            authorId: null,
            relatedArticleIds: [],
            isIndexable: true,
        );
    }

    /**
     * @param list<array<string, mixed>> $zones
     * @param list<string> $translatedLocales
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    private function assemble(
        bool $isNew,
        ?Article $article,
        ArticleInput $input,
        array $zones,
        array $translatedLocales,
        bool $confirmDelete,
        array $errors,
        string $toast,
    ): array {
        $coverMedia = $input->coverMediaId !== null ? $this->media->find($input->coverMediaId) : null;
        $status = $article?->status ?? $input->status;
        $publishedAt = $article?->publishedAt ?? $input->publishedAtUtc;

        return array_merge(
            $this->baseViewData($isNew, $article, $input, $zones, $translatedLocales, $confirmDelete, $errors, $toast),
            [
                'coverUrl' => $coverMedia !== null ? '/media/' . ltrim($coverMedia->path, '/') : '',
                'statusLabelKey' => $status->labelKey($publishedAt),
                'statusTone' => $status->badgeTone($publishedAt),
                'isPublished' => $status === PublicationStatus::Published,
                'canDelete' => !$isNew && $this->currentAccount->account()?->role === AccountRole::Admin,
                'actionUrl' => $isNew ? '/admin/articles/nouveau' : '/admin/articles/' . $article?->id,
                'csrfName' => $isNew ? 'admin_articles_create' : 'admin_articles_update',
            ],
        );
    }

    /**
     * @param list<array<string, mixed>> $zones
     * @param list<string> $translatedLocales
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    private function baseViewData(
        bool $isNew,
        ?Article $article,
        ArticleInput $input,
        array $zones,
        array $translatedLocales,
        bool $confirmDelete,
        array $errors,
        string $toast,
    ): array {
        return [
            'title' => $this->translations->get($isNew ? 'admin.articles.new_title' : 'admin.articles.edit_title'),
            'activeRoute' => 'admin_articles_index',
            'isNew' => $isNew,
            'article' => $article,
            'input' => $input,
            'locale' => $input->locale,
            'locales' => ArticleForm::LOCALES,
            'translatedLocales' => $translatedLocales,
            'zones' => $zones,
            'topics' => ArticleTopic::cases(),
            'services' => ArticleForm::SERVICES,
            'articleChoices' => $this->repository->listChoices($article?->id),
            'confirmDelete' => $confirmDelete,
            'backUrl' => '/admin/articles',
            'errors' => $errors,
            'toast' => $toast,
            'formId' => 'article-editor-form',
            'deleteFormId' => 'article-delete-form',
            'deleteCsrfName' => 'admin_articles_delete',
            'googlePrefix' => '/blog/',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function resolveEditorZones(?string $submittedJson, string $storedJson): array
    {
        if ($submittedJson !== null && trim($submittedJson) !== '') {
            $decoded = json_decode($submittedJson, true);
            if (is_array($decoded) && array_is_list($decoded)) {
                return $decoded;
            }
        }

        return $this->codec->toEditorZones($this->codec->decodeStored($storedJson));
    }
}
