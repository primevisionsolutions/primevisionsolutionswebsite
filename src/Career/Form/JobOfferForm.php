<?php

declare(strict_types=1);

namespace App\Career\Form;

use App\Career\Dto\JobOfferInput;
use App\Career\Entity\JobOffer;
use App\Career\Enum\JobOfferStatus;
use App\Core\Http\Request;
use App\Shared\Http\RequestInput;
use App\Shared\Text\ParisDate;
use App\Shared\Text\Slugger;

/**
 * Lit le formulaire d'une offre d'emploi et délègue la validation à JobOfferValidator.
 */
final class JobOfferForm
{
    /** @var list<string> */
    public const array LOCALES = ['fr', 'en', 'it'];

    public const int MAX_SLUG = 160;

    public function __construct(
        private readonly RequestInput $requestInput,
        private readonly JobOfferValidator $validator,
        private readonly Slugger $slugger,
        private readonly ParisDate $parisDate,
    ) {
    }

    public function resolveLocale(string $raw): string
    {
        $locale = strtolower(trim($raw));

        return in_array($locale, self::LOCALES, true) ? $locale : 'fr';
    }

    public function fromRequest(Request $request, ?JobOffer $existing = null): JobOfferInput
    {
        $locale = $existing === null ? 'fr' : $this->resolveLocale($this->requestInput->postString($request, 'locale'));
        $versionRaw = trim($this->requestInput->postString($request, 'version'));
        $version = ctype_digit($versionRaw) ? max(1, (int) $versionRaw) : ($existing !== null ? $existing->version : 1);
        $common = ($locale !== 'fr' && $existing !== null)
            ? $this->commonFromExisting($existing)
            : $this->commonFromFrench($request, $existing);
        $text = $this->readTextFields($request);

        return new JobOfferInput(
            locale: $locale, action: $common['action'], version: $version,
            title: $text['title'], department: $text['department'], contractType: $text['contractType'],
            location: $text['location'], remotePolicy: $text['remotePolicy'], workHours: $text['workHours'],
            salary: $text['salary'], experience: $text['experience'], summary: $text['summary'],
            seoTitle: $text['seoTitle'], descriptionHtml: $text['descriptionHtml'],
            missions: $text['missions'], profile: $text['profile'], benefits: $text['benefits'],
            slug: $common['slug'], reference: $common['reference'], skills: $common['skills'],
            isFeatured: $common['isFeatured'], status: $common['status'],
            publishedAtInput: $common['publishedAtInput'], publishedAtUtc: $common['publishedAtUtc'],
            isIndexable: $common['isIndexable'],
        );
    }

    /**
     * @return list<string>
     */
    public function validate(JobOfferInput $input, bool $slugExists): array
    {
        return $this->validator->validate($input, $slugExists);
    }

    /**
     * @return array<string, mixed>
     */
    private function readTextFields(Request $request): array
    {
        return [
            'title' => trim($this->requestInput->postString($request, 'title')),
            'department' => trim($this->requestInput->postString($request, 'department')),
            'contractType' => trim($this->requestInput->postString($request, 'contract_type')),
            'location' => trim($this->requestInput->postString($request, 'location')),
            'remotePolicy' => trim($this->requestInput->postString($request, 'remote_policy')),
            'workHours' => trim($this->requestInput->postString($request, 'work_hours')),
            'salary' => trim($this->requestInput->postString($request, 'salary')),
            'experience' => trim($this->requestInput->postString($request, 'experience')),
            'summary' => trim($this->requestInput->postString($request, 'summary')),
            'seoTitle' => trim($this->requestInput->postString($request, 'seo_title')),
            'descriptionHtml' => $this->requestInput->postOptionalString($request, 'description_html'),
            'missions' => $this->readStringList($request, 'missions'),
            'profile' => $this->readStringList($request, 'profile'),
            'benefits' => $this->readStringList($request, 'benefits'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function commonFromExisting(JobOffer $existing): array
    {
        return [
            'action' => 'save', 'slug' => $existing->slug, 'reference' => $existing->reference,
            'skills' => $existing->skills, 'isFeatured' => $existing->isFeatured,
            'status' => $existing->status,
            'publishedAtInput' => $this->parisDate->toInputValue($existing->publishedAt),
            'publishedAtUtc' => $existing->publishedAt, 'isIndexable' => $existing->isIndexable,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function commonFromFrench(Request $request, ?JobOffer $existing): array
    {
        $actionRaw = $this->requestInput->postString($request, 'action');
        $action = in_array($actionRaw, ['save', 'publish', 'unpublish', 'close', 'delete'], true) ? $actionRaw : 'save';
        $status = match ($action) {
            'publish' => JobOfferStatus::Published,
            'unpublish' => JobOfferStatus::Draft,
            'close' => JobOfferStatus::Closed,
            default => $existing !== null ? $existing->status : JobOfferStatus::Draft,
        };
        $title = trim($this->requestInput->postString($request, 'title'));
        $rawSlug = trim((string) preg_replace('#^/?carrieres/#i', '', trim($this->requestInput->postString($request, 'slug'))));
        $slug = $rawSlug !== '' ? $this->slugger->slugify($rawSlug) : $this->truncateSlug($this->slugger->slugify($title));
        $publishedAtInput = trim($this->requestInput->postString($request, 'published_at'));
        $publishedAtUtc = $this->resolvePublishedAtUtc($status, $publishedAtInput, $existing);

        return [
            'action' => $action, 'slug' => $slug,
            'reference' => trim($this->requestInput->postString($request, 'reference')),
            'skills' => trim($this->requestInput->postString($request, 'skills')),
            'isFeatured' => $this->requestInput->postString($request, 'is_featured') === '1',
            'status' => $status,
            'publishedAtInput' => $publishedAtInput !== '' ? $publishedAtInput : $this->parisDate->toInputValue($publishedAtUtc),
            'publishedAtUtc' => $publishedAtUtc,
            'isIndexable' => $this->requestInput->postString($request, 'is_indexable') === '1',
        ];
    }

    private function resolvePublishedAtUtc(JobOfferStatus $status, string $input, ?JobOffer $existing): ?string
    {
        if ($input !== '') {
            return $this->parisDate->parisInputToUtc($input);
        }
        if ($status === JobOfferStatus::Draft) {
            return null;
        }
        if ($status === JobOfferStatus::Closed) {
            return $existing?->publishedAt;
        }
        if ($existing !== null && $existing->status === JobOfferStatus::Published && $existing->publishedAt !== null) {
            return $existing->publishedAt;
        }

        return $this->parisDate->nowUtc();
    }

    /**
     * @return list<string>
     */
    private function readStringList(Request $request, string $key): array
    {
        $raw = $request->post($key, []);
        if (!is_array($raw)) {
            return [];
        }
        $items = [];
        foreach ($raw as $value) {
            if (!is_string($value)) {
                continue;
            }
            $trimmed = trim($value);
            if ($trimmed !== '') {
                $items[] = $trimmed;
            }
        }

        return $items;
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
