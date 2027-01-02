<?php

declare(strict_types=1);

namespace App\Team\Form;

use App\Core\Http\Request;
use App\Shared\Http\RequestInput;
use App\Shared\Text\Slugger;
use App\Team\Dto\TeamMemberInput;
use App\Team\Entity\TeamMember;

/**
 * Lit le formulaire d'un membre de l'équipe et délègue la validation à TeamMemberValidator.
 */
final class TeamMemberForm
{
    /** @var list<string> */
    public const array LOCALES = ['fr', 'en', 'it'];

    public const int MAX_SLUG = 160;

    public function __construct(
        private readonly RequestInput $requestInput,
        private readonly TeamMemberValidator $validator,
        private readonly Slugger $slugger,
    ) {
    }

    public function resolveLocale(string $raw): string
    {
        $locale = strtolower(trim($raw));

        return in_array($locale, self::LOCALES, true) ? $locale : 'fr';
    }

    public function fromRequest(Request $request, ?TeamMember $existing = null): TeamMemberInput
    {
        $locale = $existing === null ? 'fr' : $this->resolveLocale($this->requestInput->postString($request, 'locale'));
        $versionRaw = trim($this->requestInput->postString($request, 'version'));
        $version = ctype_digit($versionRaw) ? max(1, (int) $versionRaw) : ($existing !== null ? $existing->version : 1);
        $roleTitle = trim($this->requestInput->postString($request, 'role_title'));
        $bio = trim($this->requestInput->postString($request, 'bio'));
        $photoAlt = trim($this->requestInput->postString($request, 'cover_alt'));

        if ($locale !== 'fr' && $existing !== null) {
            return new TeamMemberInput(
                locale: $locale, action: 'save', version: $version,
                fullName: $existing->fullName, slug: $existing->slug,
                photoMediaId: $existing->photoMediaId, photoAlt: $photoAlt,
                sortOrder: $existing->sortOrder, sortOrderInput: (string) $existing->sortOrder,
                isVisible: $existing->isVisible, roleTitle: $roleTitle, bio: $bio,
            );
        }

        $actionRaw = $this->requestInput->postString($request, 'action');
        $action = in_array($actionRaw, ['save', 'publish', 'hide', 'delete'], true) ? $actionRaw : 'save';
        $isVisible = match ($action) {
            'publish' => true, 'hide' => false,
            default => $existing !== null ? $existing->isVisible : false,
        };
        $fullName = trim($this->requestInput->postString($request, 'full_name'));
        $rawSlug = trim((string) preg_replace('#^/?equipe/#i', '', trim($this->requestInput->postString($request, 'slug'))));
        $slug = $rawSlug !== '' ? $this->slugger->slugify($rawSlug) : $this->truncateSlug($this->slugger->slugify($fullName));
        $orderInput = trim($this->requestInput->postString($request, 'sort_order'));
        $photoRaw = trim($this->requestInput->postString($request, 'cover_media_id'));

        return new TeamMemberInput(
            locale: 'fr', action: $action, version: $version,
            fullName: $fullName, slug: $slug,
            photoMediaId: ctype_digit($photoRaw) && (int) $photoRaw > 0 ? (int) $photoRaw : null,
            photoAlt: $photoAlt, sortOrder: ctype_digit($orderInput) ? (int) $orderInput : 0,
            sortOrderInput: $orderInput, isVisible: $isVisible,
            roleTitle: $roleTitle, bio: $bio,
        );
    }

    /**
     * @return list<string>
     */
    public function validate(TeamMemberInput $input, bool $slugExists, bool $photoExists): array
    {
        return $this->validator->validate($input, $slugExists, $photoExists);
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
