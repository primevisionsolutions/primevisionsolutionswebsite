<?php

declare(strict_types=1);

namespace App\Blog\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Blog\Block\ArticleBlockCodec;
use App\Blog\Contract\ArticleChoiceProviderInterface;
use App\Blog\Dto\ArticleInput;
use App\Blog\Entity\Article;
use App\Blog\Enum\ArticleTopic;
use App\Blog\Form\ArticleForm;
use App\Blog\Repository\ArticleTranslationRepository;
use App\Core\Security\AccountRole;
use App\Media\Contract\MediaStorageInterface;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;
use App\Team\Contract\TeamMemberProviderInterface;

/**
 * Construit le modèle de vue partagé de l'éditeur d'articles.
 */
final class ArticleViewBuilder
{
    public function __construct(
        private readonly ArticleChoiceProviderInterface $articleChoices,
        private readonly ArticleTranslationRepository $articleTranslations,
        private readonly ArticleBlockCodec $codec,
        private readonly MediaStorageInterface $media,
        private readonly TeamMemberProviderInterface $teamMembers,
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
        return $this->assemble(true, null, $input, $this->resolveEditorZones($input->bodyJson, '[]'), [], false, $errors, $toast);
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
        $zones = $this->resolveEditorZones($input->bodyJson, $translation !== null ? $translation->bodyJson : '[]');

        return $this->assemble(
            false,
            $article,
            $input,
            $zones,
            $this->articleTranslations->findTranslatedLocales($article->id),
            $confirmDelete,
            $errors,
            $toast,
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
            title: $translation !== null ? $translation->title : '',
            summary: $translation !== null ? $translation->summary : '',
            seoTitle: $translation !== null ? ($translation->seoTitle ?? '') : '',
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

    public function emptyInput(): ArticleInput
    {
        return new ArticleInput(
            locale: 'fr',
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
        $status = $article !== null ? $article->status : $input->status;
        $publishedAt = $article !== null ? $article->publishedAt : $input->publishedAtUtc;
        $frenchTranslation = $input->locale !== 'fr' && $article !== null
            ? $this->articleTranslations->findTranslation($article->id, 'fr')
            : null;
        $frenchTitle = $frenchTranslation !== null ? $frenchTranslation->title : '';
        $heading = $isNew
            ? $this->translations->get('admin.articles.new_title')
            : ($input->title !== ''
                ? $input->title
                : ($frenchTitle !== '' ? $frenchTitle : ($article !== null ? $article->slug : $this->translations->get('admin.articles.new_title'))));

        return array_merge(
            $this->baseViewData($isNew, $article, $input, $zones, $translatedLocales, $confirmDelete, $errors, $toast, $heading),
            [
                'coverUrl' => $coverMedia !== null ? '/media/' . ltrim($coverMedia->path, '/') : '',
                'statusLabelKey' => $status->labelKey($publishedAt),
                'statusTone' => $status->badgeTone($publishedAt),
                'isPublished' => $status === PublicationStatus::Published,
                'publishButtonKey' => $status === PublicationStatus::Published ? 'admin.publish.update' : 'admin.publish.publish',
                'canDelete' => !$isNew && $this->currentAccount->account()?->role === AccountRole::Admin,
                'actionUrl' => $isNew ? '/admin/articles/nouveau' : '/admin/articles/' . $article?->id,
                'csrfName' => $isNew ? 'admin_articles_create' : 'admin_articles_update',
                'googleAdvice' => $this->googleAdvice($input),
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
        string $heading,
    ): array {
        return [
            'title' => $heading,
            'activeRoute' => 'admin_articles_index',
            'backLabelKey' => 'admin.articles.back',
            'isNew' => $isNew,
            'article' => $article,
            'input' => $input,
            'locale' => $input->locale,
            'locales' => ArticleForm::LOCALES,
            'translatedLocales' => $translatedLocales,
            'zones' => $zones,
            'topics' => ArticleTopic::cases(),
            'services' => ArticleForm::SERVICES,
            'articleChoices' => $this->articleChoices->listChoices($article?->id),
            'authorChoices' => $this->teamMembers->listChoices(),
            'confirmDelete' => $confirmDelete,
            'backUrl' => '/admin/articles',
            'errors' => $errors,
            'toast' => $toast,
            'formId' => 'article-editor-form',
            'deleteCsrfName' => 'admin_articles_delete',
            'googlePrefix' => '/blog/',
        ];
    }

    private function googleAdvice(ArticleInput $input): string
    {
        if (!$input->isIndexable) {
            return $this->translations->get('admin.publish.google.advice.hidden');
        }
        $titleLen = mb_strlen($input->seoTitle !== '' ? $input->seoTitle : $input->title);
        if ($titleLen > 60) {
            return $this->translations->get('admin.publish.google.advice.title_long', ['count' => $titleLen]);
        }
        $summaryLen = mb_strlen($input->summary);
        if ($summaryLen > 155) {
            return $this->translations->get('admin.publish.google.advice.summary_long', ['count' => $summaryLen]);
        }
        if ($summaryLen < 50) {
            return $this->translations->get('admin.publish.google.advice.summary_short');
        }

        return $this->translations->get('admin.publish.google.advice.ok');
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
