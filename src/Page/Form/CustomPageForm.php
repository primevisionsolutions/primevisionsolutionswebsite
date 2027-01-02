<?php

declare(strict_types=1);

namespace App\Page\Form;

use App\Core\Http\Request;
use App\Page\Dto\CustomPageInput;
use App\Page\Entity\CustomPage;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Http\RequestInput;
use App\Shared\Text\ParisDate;
use App\Shared\Text\Slugger;

/**
 * Lit le formulaire d'une page ajoutée et délègue la validation à CustomPageValidator.
 */
final class CustomPageForm
{
    /** @var list<string> */
    public const array LOCALES = ['fr', 'en', 'it'];

    public const int MAX_SLUG = 160;

    public function __construct(
        private readonly RequestInput $requestInput,
        private readonly CustomPageValidator $validator,
        private readonly Slugger $slugger,
        private readonly ParisDate $parisDate,
    ) {
    }

    public function resolveLocale(string $raw): string
    {
        $locale = strtolower(trim($raw));

        return in_array($locale, self::LOCALES, true) ? $locale : 'fr';
    }

    public function fromRequest(Request $request, ?CustomPage $existing = null): CustomPageInput
    {
        $locale = $existing === null ? 'fr' : $this->resolveLocale($this->requestInput->postString($request, 'locale'));
        $versionRaw = trim($this->requestInput->postString($request, 'version'));
        $version = ctype_digit($versionRaw) ? max(1, (int) $versionRaw) : ($existing !== null ? $existing->version : 1);
        $title = trim($this->requestInput->postString($request, 'title'));
        $summary = trim($this->requestInput->postString($request, 'summary'));
        $seoTitle = trim($this->requestInput->postString($request, 'seo_title'));
        $bodyHtml = $this->requestInput->postOptionalString($request, 'body_html');

        if ($locale !== 'fr' && $existing !== null) {
            return new CustomPageInput(
                locale: $locale, action: 'save', version: $version, title: $title,
                summary: $summary, seoTitle: $seoTitle, bodyHtml: $bodyHtml,
                slug: $existing->slug, status: $existing->status,
                publishedAtInput: $this->parisDate->toInputValue($existing->publishedAt),
                publishedAtUtc: $existing->publishedAt, isIndexable: $existing->isIndexable,
            );
        }

        $actionRaw = $this->requestInput->postString($request, 'action');
        $action = in_array($actionRaw, ['save', 'publish', 'unpublish', 'delete'], true) ? $actionRaw : 'save';
        $status = match ($action) {
            'publish' => PublicationStatus::Published, 'unpublish' => PublicationStatus::Draft,
            default => $existing !== null ? $existing->status : PublicationStatus::Draft,
        };
        $rawSlug = ltrim(trim($this->requestInput->postString($request, 'slug')), '/');
        $slug = $rawSlug !== '' ? $this->slugger->slugify($rawSlug) : $this->truncateSlug($this->slugger->slugify($title));
        $publishedAtInput = trim($this->requestInput->postString($request, 'published_at'));
        $publishedAtUtc = $this->resolvePublishedAtUtc($status, $publishedAtInput, $existing);

        return new CustomPageInput(
            locale: 'fr', action: $action, version: $version, title: $title,
            summary: $summary, seoTitle: $seoTitle, bodyHtml: $bodyHtml,
            slug: $slug, status: $status,
            publishedAtInput: $publishedAtInput !== '' ? $publishedAtInput : $this->parisDate->toInputValue($publishedAtUtc),
            publishedAtUtc: $publishedAtUtc,
            isIndexable: $this->requestInput->postString($request, 'is_indexable') === '1',
        );
    }

    /**
     * @return list<string>
     */
    public function validate(CustomPageInput $input, bool $slugExists): array
    {
        return $this->validator->validate($input, $slugExists);
    }

    private function resolvePublishedAtUtc(PublicationStatus $status, string $input, ?CustomPage $existing): ?string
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

    private function truncateSlug(string $slug): string
    {
        if (strlen($slug) <= self::MAX_SLUG) {
            return $slug;
        }
        $cut = substr($slug, 0, self::MAX_SLUG);
        $dashPos = strrpos($cut, '-');

        return $dashPos !== false && $dashPos > 0 ? substr($cut, 0, $dashPos) : rtrim($cut, '-');
    }
}
