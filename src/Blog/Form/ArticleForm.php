<?php

declare(strict_types=1);

namespace App\Blog\Form;

use App\Blog\Dto\ArticleInput;
use App\Blog\Entity\Article;
use App\Blog\Enum\ArticleTopic;
use App\Core\Http\Request;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;
use App\Shared\Text\Slugger;

/**
 * Lit et valide le formulaire d'article en préservant la saisie en cas d'erreur.
 */
final class ArticleForm
{
    /** @var list<string> */
    public const array LOCALES = ['fr', 'en', 'it'];

    /** @var list<string> */
    public const array SERVICES = ['web', 'shop', 'app', 'mobile', 'ux', 'ai', 'data', 'maint'];

    public const int MAX_TITLE = 255;
    public const int MAX_SEO_TITLE = 255;
    public const int MAX_SUMMARY = 200;
    public const int MAX_SLUG = 160;
    public const int MAX_ALT = 255;

    public function __construct(
        private readonly RequestInput $requestInput,
        private readonly Slugger $slugger,
        private readonly ParisDate $parisDate,
        private readonly AdminTranslations $translations,
    ) {
    }

    public function resolveLocale(string $raw): string
    {
        $locale = strtolower(trim($raw));

        return in_array($locale, self::LOCALES, true) ? $locale : 'fr';
    }

    public function fromRequest(Request $request, ?Article $existing = null): ArticleInput
    {
        $locale = $existing === null ? 'fr' : $this->resolveLocale($this->requestInput->postString($request, 'locale'));
        $action = $this->resolveAction($this->requestInput->postString($request, 'action'));
        $versionRaw = trim($this->requestInput->postString($request, 'version'));
        $version = ctype_digit($versionRaw) ? max(1, (int) $versionRaw) : ($existing !== null ? $existing->version : 1);
        $title = trim($this->requestInput->postString($request, 'title'));
        $summary = trim($this->requestInput->postString($request, 'summary'));
        $seoTitle = trim($this->requestInput->postString($request, 'seo_title'));
        $bodyJson = $this->requestInput->postOptionalString($request, 'body_json');
        $coverAlt = trim($this->requestInput->postString($request, 'cover_alt'));

        if ($locale !== 'fr' && $existing !== null) {
            return new ArticleInput(
                locale: $locale, action: 'save', version: $version, title: $title, summary: $summary,
                seoTitle: $seoTitle, bodyJson: $bodyJson, coverAlt: $coverAlt, slug: $existing->slug,
                topic: $existing->topic, status: $existing->status,
                publishedAtInput: $this->parisDate->toInputValue($existing->publishedAt),
                publishedAtUtc: $existing->publishedAt, coverMediaId: $existing->coverMediaId,
                serviceCode: $existing->serviceCode, authorId: $existing->authorId,
                relatedArticleIds: $existing->relatedArticleIds, isIndexable: $existing->isIndexable,
            );
        }

        return $this->fromFrenchRequest($request, $existing, $action, $version, $title, $summary, $seoTitle, $bodyJson, $coverAlt);
    }

    /**
     * @return list<string>
     */
    public function validate(ArticleInput $input, bool $slugExists, bool $coverExists, bool $authorExists = true): array
    {
        $errors = $this->validateTextLengths($input);

        if ($input->locale === 'fr') {
            $errors = array_merge($errors, $this->validateFrenchFields($input, $slugExists, $coverExists, $authorExists));
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function validateTextLengths(ArticleInput $input): array
    {
        $errors = [];
        if ($input->title === '') {
            $errors[] = $this->translations->get('admin.articles.error.title_required');
        } elseif (mb_strlen($input->title) > self::MAX_TITLE) {
            $errors[] = $this->translations->get('admin.articles.error.title_too_long');
        }
        if (mb_strlen($input->seoTitle) > self::MAX_SEO_TITLE) {
            $errors[] = $this->translations->get('admin.articles.error.seo_title_too_long');
        }
        if (mb_strlen($input->summary) > self::MAX_SUMMARY) {
            $errors[] = $this->translations->get('admin.articles.error.summary_too_long');
        }
        if (mb_strlen($input->coverAlt) > self::MAX_ALT) {
            $errors[] = $this->translations->get('admin.articles.error.cover_alt_too_long');
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function validateFrenchFields(ArticleInput $input, bool $slugExists, bool $coverExists, bool $authorExists): array
    {
        $errors = [];
        if ($input->slug === '' || strlen($input->slug) > self::MAX_SLUG || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $input->slug) !== 1) {
            $errors[] = $this->translations->get('admin.articles.error.slug_invalid');
        } elseif ($slugExists) {
            $errors[] = $this->translations->get('admin.articles.error.slug_taken');
        }
        if ($input->publishedAtInput !== '' && $input->publishedAtUtc === null) {
            $errors[] = $this->translations->get('admin.articles.error.date_invalid');
        }
        if ($input->serviceCode !== null && !in_array($input->serviceCode, self::SERVICES, true)) {
            $errors[] = $this->translations->get('admin.articles.error.service_invalid');
        }
        if ($input->authorId !== null && !$authorExists) {
            $errors[] = $this->translations->get('admin.articles.error.author_invalid');
        }
        if ($input->coverMediaId !== null) {
            if (!$coverExists) {
                $errors[] = $this->translations->get('admin.articles.error.cover_missing');
            } elseif ($input->coverAlt === '') {
                $errors[] = $this->translations->get('admin.articles.error.cover_alt_required');
            }
        }

        return $errors;
    }

    private function fromFrenchRequest(
        Request $request,
        ?Article $existing,
        string $action,
        int $version,
        string $title,
        string $summary,
        string $seoTitle,
        ?string $bodyJson,
        string $coverAlt,
    ): ArticleInput {
        $rawSlug = $this->stripBlogPrefix($this->requestInput->postString($request, 'slug'));
        $slug = $rawSlug !== '' ? $this->slugger->slugify($rawSlug) : $this->truncateSlug($this->slugger->slugify($title));
        $status = $this->resolveStatus($action, $existing);
        $publishedAtInput = trim($this->requestInput->postString($request, 'published_at'));
        $publishedAtUtc = $this->resolvePublishedAtUtc($status, $publishedAtInput, $existing);
        $coverRaw = trim($this->requestInput->postString($request, 'cover_media_id'));
        $serviceRaw = trim($this->requestInput->postString($request, 'service_code'));
        $authorRaw = trim($this->requestInput->postString($request, 'author_id'));

        return new ArticleInput(
            locale: 'fr', action: $action, version: $version, title: $title, summary: $summary,
            seoTitle: $seoTitle, bodyJson: $bodyJson, coverAlt: $coverAlt, slug: $slug,
            topic: ArticleTopic::tryFrom(trim($this->requestInput->postString($request, 'topic'))) ?? ArticleTopic::Web,
            status: $status,
            publishedAtInput: $publishedAtInput !== '' ? $publishedAtInput : $this->parisDate->toInputValue($publishedAtUtc),
            publishedAtUtc: $publishedAtUtc,
            coverMediaId: ctype_digit($coverRaw) && (int) $coverRaw > 0 ? (int) $coverRaw : null,
            serviceCode: $serviceRaw !== '' ? $serviceRaw : null,
            authorId: ctype_digit($authorRaw) && (int) $authorRaw > 0 ? (int) $authorRaw : null,
            relatedArticleIds: $this->readRelatedIds($request, $existing?->id),
            isIndexable: $this->requestInput->postString($request, 'is_indexable') === '1',
        );
    }

    private function stripBlogPrefix(string $raw): string
    {
        return trim((string) preg_replace('#^/?blog/#i', '', trim($raw)));
    }

    private function truncateSlug(string $slug): string
    {
        if (strlen($slug) <= self::MAX_SLUG) {
            return $slug;
        }
        $cut = substr($slug, 0, self::MAX_SLUG);
        $dashPos = strrpos($cut, '-');

        return $dashPos !== false && $dashPos > 0 ? substr($cut, 0, $dashPos) : rtrim($cut, '-');
    }

    private function resolveAction(string $raw): string
    {
        return in_array($raw, ['save', 'publish', 'unpublish', 'delete'], true) ? $raw : 'save';
    }

    private function resolveStatus(string $action, ?Article $existing): PublicationStatus
    {
        return match ($action) {
            'publish' => PublicationStatus::Published,
            'unpublish' => PublicationStatus::Draft,
            default => $existing !== null ? $existing->status : PublicationStatus::Draft,
        };
    }

    private function resolvePublishedAtUtc(PublicationStatus $status, string $input, ?Article $existing): ?string
    {
        if ($input !== '') {
            return $this->parisDate->parisInputToUtc($input);
        }
        if ($status !== PublicationStatus::Published) {
            return null;
        }
        if ($existing !== null && $existing->status === PublicationStatus::Published && $existing->publishedAt !== null) {
            return $existing->publishedAt;
        }

        return $this->parisDate->nowUtc();
    }

    /**
     * @return list<int>
     */
    private function readRelatedIds(Request $request, ?int $selfId): array
    {
        $raw = $request->post('related_article_ids', []);
        if (!is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $value) {
            if ((is_int($value) || (is_string($value) && ctype_digit($value))) && (int) $value > 0) {
                $id = (int) $value;
                if ($selfId === null || $id !== $selfId) {
                    $ids[] = $id;
                }
            }
        }

        return array_values(array_unique(array_slice($ids, 0, 3)));
    }
}
