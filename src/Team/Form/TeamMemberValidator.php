<?php

declare(strict_types=1);

namespace App\Team\Form;

use App\Shared\Text\AdminTranslations;
use App\Team\Dto\TeamMemberInput;

/**
 * Valide les longueurs, l'unicité de l'adresse et la photo d'un membre de l'équipe.
 */
final class TeamMemberValidator
{
    public const int MAX_NAME = 160;
    public const int MAX_SLUG = 160;
    public const int MAX_ROLE = 160;
    public const int MAX_BIO = 2000;
    public const int MAX_ALT = 255;
    public const int MAX_ORDER = 9999;

    public function __construct(
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @return list<string>
     */
    public function validate(TeamMemberInput $input, bool $slugExists, bool $photoExists): array
    {
        $errors = [];
        if (mb_strlen($input->roleTitle) > self::MAX_ROLE) {
            $errors[] = $this->translations->get('admin.team.error.role_too_long');
        }
        if (mb_strlen($input->bio) > self::MAX_BIO) {
            $errors[] = $this->translations->get('admin.team.error.bio_too_long');
        }
        if (mb_strlen($input->photoAlt) > self::MAX_ALT) {
            $errors[] = $this->translations->get('admin.team.error.photo_alt_too_long');
        }
        if ($input->locale === 'fr') {
            $errors = array_merge($errors, $this->validateFrenchFields($input, $slugExists, $photoExists));
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function validateFrenchFields(TeamMemberInput $input, bool $slugExists, bool $photoExists): array
    {
        $errors = [];
        if ($input->fullName === '') {
            $errors[] = $this->translations->get('admin.team.error.name_required');
        } elseif (mb_strlen($input->fullName) > self::MAX_NAME) {
            $errors[] = $this->translations->get('admin.team.error.name_too_long');
        }
        if ($input->slug === '' || strlen($input->slug) > self::MAX_SLUG || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $input->slug) !== 1) {
            $errors[] = $this->translations->get('admin.team.error.slug_invalid');
        } elseif ($slugExists) {
            $errors[] = $this->translations->get('admin.team.error.slug_taken');
        }
        if ($input->sortOrderInput !== '' && (!ctype_digit($input->sortOrderInput) || (int) $input->sortOrderInput > self::MAX_ORDER)) {
            $errors[] = $this->translations->get('admin.team.error.order_invalid');
        }
        if ($input->photoMediaId !== null) {
            if (!$photoExists) {
                $errors[] = $this->translations->get('admin.team.error.photo_missing');
            } elseif ($input->photoAlt === '') {
                $errors[] = $this->translations->get('admin.team.error.photo_alt_required');
            }
        }

        return $errors;
    }
}
