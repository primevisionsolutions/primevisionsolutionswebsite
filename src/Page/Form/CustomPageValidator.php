<?php

declare(strict_types=1);

namespace App\Page\Form;

use App\Page\Dto\CustomPageInput;
use App\Page\Service\ReservedPageSlugs;
use App\Shared\Text\AdminTranslations;

/**
 * Valide les longueurs, formats et adresses réservées d'une page ajoutée.
 */
final class CustomPageValidator
{
    public const int MAX_TITLE = 255;
    public const int MAX_SEO_TITLE = 255;
    public const int MAX_SUMMARY = 200;
    public const int MAX_SLUG = 160;

    public function __construct(
        private readonly ReservedPageSlugs $reservedSlugs,
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @return list<string>
     */
    public function validate(CustomPageInput $input, bool $slugExists): array
    {
        $errors = [];
        if ($input->title === '') {
            $errors[] = $this->translations->get('admin.pages.error.title_required');
        } elseif (mb_strlen($input->title) > self::MAX_TITLE) {
            $errors[] = $this->translations->get('admin.pages.error.title_too_long');
        }
        if (mb_strlen($input->seoTitle) > self::MAX_SEO_TITLE) {
            $errors[] = $this->translations->get('admin.pages.error.seo_title_too_long');
        }
        if (mb_strlen($input->summary) > self::MAX_SUMMARY) {
            $errors[] = $this->translations->get('admin.pages.error.summary_too_long');
        }

        if ($input->locale === 'fr') {
            $errors = array_merge($errors, $this->validateFrenchFields($input, $slugExists));
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function validateFrenchFields(CustomPageInput $input, bool $slugExists): array
    {
        $errors = [];
        if ($input->slug === '' || strlen($input->slug) > self::MAX_SLUG || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $input->slug) !== 1) {
            $errors[] = $this->translations->get('admin.pages.error.slug_invalid');
        } elseif ($this->reservedSlugs->isReserved($input->slug)) {
            $errors[] = $this->translations->get('admin.pages.error.slug_reserved');
        } elseif ($slugExists) {
            $errors[] = $this->translations->get('admin.pages.error.slug_taken');
        }
        if ($input->publishedAtInput !== '' && $input->publishedAtUtc === null) {
            $errors[] = $this->translations->get('admin.pages.error.date_invalid');
        }

        return $errors;
    }
}
