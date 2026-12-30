<?php

declare(strict_types=1);

namespace App\Portfolio\Form;

use App\Portfolio\Dto\ProjectInput;
use App\Shared\Text\AdminTranslations;

/**
 * Valide les longueurs, formats et contraintes métier d'un formulaire de réalisation.
 */
final class ProjectValidator
{
    public const int MAX_NAME = 160;
    public const int MAX_TITLE = 255;
    public const int MAX_SECTOR = 160;
    public const int MAX_SUMMARY = 200;
    public const int MAX_SEO_TITLE = 255;
    public const int MAX_SLUG = 160;
    public const int MAX_ALT = 255;
    public const int MAX_DISCLAIMER = 500;
    public const int MAX_LIVE_URL = 255;

    public function __construct(
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @return list<string>
     */
    public function validate(ProjectInput $input, bool $slugExists, bool $coverExists): array
    {
        $errors = $this->validateTextFields($input);
        if ($input->locale === 'fr') {
            $errors = array_merge($errors, $this->validateFrenchFields($input, $slugExists, $coverExists));
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function validateTextFields(ProjectInput $input): array
    {
        $errors = [];
        if ($input->name === '' && $input->title === '') {
            $errors[] = $this->translations->get('admin.projects.error.title_required');
        }
        $limits = [
            [$input->name, self::MAX_NAME, 'admin.projects.error.name_too_long'],
            [$input->title, self::MAX_TITLE, 'admin.projects.error.title_too_long'],
            [$input->sector, self::MAX_SECTOR, 'admin.projects.error.sector_too_long'],
            [$input->summary, self::MAX_SUMMARY, 'admin.projects.error.summary_too_long'],
            [$input->seoTitle, self::MAX_SEO_TITLE, 'admin.projects.error.seo_title_too_long'],
            [$input->disclaimer, self::MAX_DISCLAIMER, 'admin.projects.error.disclaimer_too_long'],
            [$input->coverAlt, self::MAX_ALT, 'admin.projects.error.cover_alt_too_long'],
        ];
        foreach ($limits as [$value, $max, $errorKey]) {
            if (mb_strlen($value) > $max) {
                $errors[] = $this->translations->get($errorKey);
            }
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function validateFrenchFields(ProjectInput $input, bool $slugExists, bool $coverExists): array
    {
        $errors = [];
        if ($input->slug === '' || strlen($input->slug) > self::MAX_SLUG || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $input->slug) !== 1) {
            $errors[] = $this->translations->get('admin.projects.error.slug_invalid');
        } elseif ($slugExists) {
            $errors[] = $this->translations->get('admin.projects.error.slug_taken');
        }
        if (!in_array($input->serviceCode, ProjectForm::SERVICES, true)) {
            $errors[] = $this->translations->get('admin.projects.error.service_invalid');
        }
        if ($input->yearInput !== '' && (!ctype_digit($input->yearInput) || (int) $input->yearInput < 2000 || (int) $input->yearInput > 2100)) {
            $errors[] = $this->translations->get('admin.projects.error.year_invalid');
        }
        if ($input->positionInput !== '' && !ctype_digit($input->positionInput)) {
            $errors[] = $this->translations->get('admin.projects.error.position_invalid');
        }
        if ($input->publishedAtInput !== '' && $input->publishedAtUtc === null) {
            $errors[] = $this->translations->get('admin.projects.error.date_invalid');
        }
        if ($input->liveUrl !== '' && !$this->isValidLiveUrl($input->liveUrl)) {
            $errors[] = $this->translations->get('admin.projects.error.live_url_invalid');
        }
        if ($input->coverMediaId !== null) {
            if (!$coverExists) {
                $errors[] = $this->translations->get('admin.projects.error.cover_missing');
            } elseif ($input->coverAlt === '') {
                $errors[] = $this->translations->get('admin.projects.error.cover_alt_required');
            }
        }

        return $errors;
    }

    private function isValidLiveUrl(string $url): bool
    {
        if (mb_strlen($url) > self::MAX_LIVE_URL || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return $scheme === 'https' || $scheme === 'http';
    }
}
