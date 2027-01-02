<?php

declare(strict_types=1);

namespace App\Portfolio\Form;

use App\Core\Http\Request;
use App\Portfolio\Dto\ProjectInput;
use App\Portfolio\Entity\Project;
use App\Portfolio\Enum\ProjectKind;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Http\RequestInput;
use App\Shared\Text\ParisDate;
use App\Shared\Text\Slugger;

/**
 * Lit le formulaire d'une réalisation et délègue la validation à ProjectValidator.
 */
final class ProjectForm
{
    /** @var list<string> */
    public const array LOCALES = ['fr', 'en', 'it'];

    /** @var list<string> */
    public const array SERVICES = ['web', 'shop', 'app', 'mobile', 'ux', 'ai', 'data', 'maint'];

    public const int MAX_SLUG = 160;

    public function __construct(
        private readonly RequestInput $requestInput,
        private readonly ProjectListReader $lists,
        private readonly ProjectValidator $validator,
        private readonly Slugger $slugger,
        private readonly ParisDate $parisDate,
    ) {
    }

    public function resolveLocale(string $raw): string
    {
        $locale = strtolower(trim($raw));

        return in_array($locale, self::LOCALES, true) ? $locale : 'fr';
    }

    public function fromRequest(Request $request, ?Project $existing = null): ProjectInput
    {
        $locale = $existing === null ? 'fr' : $this->resolveLocale($this->requestInput->postString($request, 'locale'));
        $versionRaw = trim($this->requestInput->postString($request, 'version'));
        $version = ctype_digit($versionRaw) ? max(1, (int) $versionRaw) : ($existing !== null ? $existing->version : 1);
        $common = ($locale !== 'fr' && $existing !== null)
            ? $this->commonFromExisting($existing)
            : $this->commonFromFrench($request, $existing);
        $text = $this->readTextFields($request);

        return new ProjectInput(
            locale: $locale, action: $common['action'], version: $version,
            name: $text['name'], title: $text['title'], sector: $text['sector'],
            duration: $text['duration'], summary: $text['summary'], cardText: $text['cardText'], seoTitle: $text['seoTitle'],
            contextHtml: $text['contextHtml'], approachHtml: $text['approachHtml'],
            approachPoints: $text['approachPoints'], solution: $text['solution'],
            contents: $text['contents'], disclaimer: $text['disclaimer'],
            coverAlt: $text['coverAlt'], galleryAlts: $text['galleryAlts'],
            slug: $common['slug'], kind: $common['kind'], kindInput: $common['kindInput'],
            serviceCode: $common['serviceCode'], year: $common['year'], yearInput: $common['yearInput'],
            position: $common['position'], positionInput: $common['positionInput'],
            status: $common['status'], publishedAtInput: $common['publishedAtInput'],
            publishedAtUtc: $common['publishedAtUtc'], coverMediaId: $common['coverMediaId'],
            galleryIds: $common['galleryIds'], demoKey: $common['demoKey'],
            technologies: $common['technologies'], relatedArticleIds: $common['relatedArticleIds'],
            relatedProjectIds: $common['relatedProjectIds'], isIndexable: $common['isIndexable'],
        );
    }

    /**
     * @param list<int> $missingGalleryIds
     * @return list<string>
     */
    public function validate(
        ProjectInput $input,
        bool $slugExists,
        bool $coverExists,
        array $missingGalleryIds = [],
    ): array {
        return $this->validator->validate($input, $slugExists, $coverExists, $missingGalleryIds);
    }

    /**
     * @return array<string, mixed>
     */
    private function readTextFields(Request $request): array
    {
        return [
            'name' => trim($this->requestInput->postString($request, 'name')),
            'title' => trim($this->requestInput->postString($request, 'title')),
            'sector' => trim($this->requestInput->postString($request, 'sector')),
            'duration' => trim($this->requestInput->postString($request, 'duration')),
            'summary' => trim($this->requestInput->postString($request, 'summary')),
            'cardText' => trim($this->requestInput->postString($request, 'card_text')),
            'seoTitle' => trim($this->requestInput->postString($request, 'seo_title')),
            'contextHtml' => $this->requestInput->postOptionalString($request, 'context_html'),
            'approachHtml' => $this->requestInput->postOptionalString($request, 'approach_html'),
            'approachPoints' => $this->lists->readStringList($request, 'approach_points'),
            'solution' => $this->lists->readSolutionList($request),
            'contents' => $this->lists->readStringList($request, 'contents'),
            'disclaimer' => trim($this->requestInput->postString($request, 'disclaimer')),
            'coverAlt' => trim($this->requestInput->postString($request, 'cover_alt')),
            'galleryAlts' => $this->lists->readGalleryAlts($request),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function commonFromExisting(Project $existing): array
    {
        return [
            'action' => 'save', 'slug' => $existing->slug, 'kind' => $existing->kind,
            'kindInput' => $existing->kind->value, 'serviceCode' => $existing->serviceCode,
            'year' => $existing->year, 'yearInput' => $existing->year !== null ? (string) $existing->year : '',
            'position' => $existing->position, 'positionInput' => (string) $existing->position,
            'status' => $existing->status,
            'publishedAtInput' => $this->parisDate->toInputValue($existing->publishedAt),
            'publishedAtUtc' => $existing->publishedAt, 'coverMediaId' => $existing->coverMediaId,
            'galleryIds' => $existing->galleryIds, 'demoKey' => $existing->demoKey ?? '',
            'technologies' => $existing->technologies, 'relatedArticleIds' => $existing->relatedArticleIds,
            'relatedProjectIds' => $existing->relatedProjectIds, 'isIndexable' => $existing->isIndexable,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function commonFromFrench(Request $request, ?Project $existing): array
    {
        $actionRaw = $this->requestInput->postString($request, 'action');
        $action = in_array($actionRaw, ['save', 'publish', 'unpublish', 'delete'], true) ? $actionRaw : 'save';
        $status = match ($action) {
            'publish' => PublicationStatus::Published,
            'unpublish' => PublicationStatus::Draft,
            default => $existing !== null ? $existing->status : PublicationStatus::Draft,
        };
        $title = trim($this->requestInput->postString($request, 'name')) ?: trim($this->requestInput->postString($request, 'title'));
        $rawSlug = trim((string) preg_replace('#^/?realisations/#i', '', trim($this->requestInput->postString($request, 'slug'))));
        $slug = $rawSlug !== '' ? $this->slugger->slugify($rawSlug) : $this->truncateSlug($this->slugger->slugify($title));
        $publishedAtInput = trim($this->requestInput->postString($request, 'published_at'));
        $publishedAtUtc = $this->resolvePublishedAtUtc($status, $publishedAtInput, $existing);
        $kindInput = trim($this->requestInput->postString($request, 'kind'));
        $yearInput = trim($this->requestInput->postString($request, 'year'));
        $positionInput = trim($this->requestInput->postString($request, 'position'));
        $coverRaw = trim($this->requestInput->postString($request, 'cover_media_id'));

        return [
            'action' => $action, 'slug' => $slug,
            'kind' => ProjectKind::tryFrom($kindInput) ?? ProjectKind::Prototype, 'kindInput' => $kindInput,
            'serviceCode' => trim($this->requestInput->postString($request, 'service_code')),
            'year' => ctype_digit($yearInput) ? (int) $yearInput : null, 'yearInput' => $yearInput,
            'position' => ctype_digit($positionInput) ? (int) $positionInput : 0, 'positionInput' => $positionInput,
            'status' => $status,
            'publishedAtInput' => $publishedAtInput !== '' ? $publishedAtInput : $this->parisDate->toInputValue($publishedAtUtc),
            'publishedAtUtc' => $publishedAtUtc,
            'coverMediaId' => ctype_digit($coverRaw) && (int) $coverRaw > 0 ? (int) $coverRaw : null,
            'galleryIds' => $this->lists->readIds($request, 'gallery_media_ids', null, null),
            'demoKey' => trim($this->requestInput->postString($request, 'demo_key')),
            'technologies' => $this->lists->readCommaList($this->requestInput->postString($request, 'technologies_text')),
            'relatedArticleIds' => $this->lists->readIds($request, 'related_article_ids'),
            'relatedProjectIds' => $this->lists->readIds($request, 'related_project_ids', $existing?->id),
            'isIndexable' => $this->requestInput->postString($request, 'is_indexable') === '1',
        ];
    }

    private function resolvePublishedAtUtc(PublicationStatus $status, string $input, ?Project $existing): ?string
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
