<?php

declare(strict_types=1);

namespace App\Portfolio\Form;

use App\Portfolio\Dto\ProjectInput;
use App\Portfolio\Enum\ProjectKind;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Text\AdminTranslations;

/**
 * Valide les longueurs, formats, galerie et contraintes métier d'une réalisation.
 */
final class ProjectValidator
{
    public const int MAX_NAME = 160;
    public const int MAX_TITLE = 255;
    public const int MAX_SECTOR = 160;
    public const int MAX_DURATION = 80;
    public const int MAX_SUMMARY = 200;
    public const int MAX_CARD_TEXT = 160;
    public const int MAX_SEO_TITLE = 255;
    public const int MAX_SLUG = 160;
    public const int MAX_ALT = 255;
    public const int MAX_DISCLAIMER = 500;
    public const int MAX_DEMO_KEY = 60;
    public const int MAX_POSITION = 9999;
    public const int MAX_GALLERY = 12;
    public const int MAX_TECH_COUNT = 20;
    public const int MAX_TECH_LEN = 60;
    public const int MAX_LIST_COUNT = 20;
    public const int MAX_LIST_LEN = 255;
    public const int MAX_SOLUTION_COUNT = 10;
    public const int MAX_SOLUTION_TITLE = 160;
    public const int MAX_SOLUTION_TEXT = 1000;

    public function __construct(
        private readonly AdminTranslations $translations,
    ) {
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
        $errors = array_merge(
            $this->validateTextFields($input),
            $this->validateLists($input),
            $this->validateGallery($input, $missingGalleryIds),
        );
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
            [$input->duration, self::MAX_DURATION, 'admin.projects.error.duration_too_long'],
            [$input->summary, self::MAX_SUMMARY, 'admin.projects.error.summary_too_long'],
            [$input->cardText, self::MAX_CARD_TEXT, 'admin.projects.error.card_text_too_long'],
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
    private function validateLists(ProjectInput $input): array
    {
        $errors = [];
        if (count($input->technologies) > self::MAX_TECH_COUNT) {
            $errors[] = $this->translations->get('admin.projects.error.technologies_count');
        }
        foreach ($input->technologies as $tech) {
            if (mb_strlen($tech) > self::MAX_TECH_LEN) {
                $errors[] = $this->translations->get('admin.projects.error.technologies_length');
                break;
            }
        }
        if (count($input->approachPoints) > self::MAX_LIST_COUNT) {
            $errors[] = $this->translations->get('admin.projects.error.approach_points_count');
        }
        foreach ($input->approachPoints as $point) {
            if (mb_strlen($point) > self::MAX_LIST_LEN) {
                $errors[] = $this->translations->get('admin.projects.error.approach_points_length');
                break;
            }
        }
        if (count($input->contents) > self::MAX_LIST_COUNT) {
            $errors[] = $this->translations->get('admin.projects.error.contents_count');
        }
        foreach ($input->contents as $item) {
            if (mb_strlen($item) > self::MAX_LIST_LEN) {
                $errors[] = $this->translations->get('admin.projects.error.contents_length');
                break;
            }
        }

        return array_merge($errors, $this->validateSolution($input));
    }

    /**
     * @return list<string>
     */
    private function validateSolution(ProjectInput $input): array
    {
        $errors = [];
        if (count($input->solution) > self::MAX_SOLUTION_COUNT) {
            $errors[] = $this->translations->get('admin.projects.error.solution_count');
        }
        foreach ($input->solution as $block) {
            if (mb_strlen($block['title']) > self::MAX_SOLUTION_TITLE) {
                $errors[] = $this->translations->get('admin.projects.error.solution_title_length');
                break;
            }
            if (mb_strlen($block['text']) > self::MAX_SOLUTION_TEXT) {
                $errors[] = $this->translations->get('admin.projects.error.solution_text_length');
                break;
            }
        }

        return $errors;
    }

    /**
     * @param list<int> $missingGalleryIds
     * @return list<string>
     */
    private function validateGallery(ProjectInput $input, array $missingGalleryIds): array
    {
        $errors = [];
        if ($input->locale === 'fr') {
            if (count($input->galleryIds) > self::MAX_GALLERY) {
                $errors[] = $this->translations->get('admin.projects.error.gallery_count');
            }
            if ($missingGalleryIds !== []) {
                $errors[] = $this->translations->get('admin.projects.error.gallery_missing');
            }
            foreach ($input->galleryIds as $mediaId) {
                $alt = $input->galleryAlts[$mediaId] ?? '';
                if ($alt === '') {
                    $errors[] = $this->translations->get('admin.projects.error.gallery_alt_required');
                    break;
                }
            }
        }
        foreach ($input->galleryAlts as $alt) {
            if (mb_strlen($alt) > self::MAX_ALT) {
                $errors[] = $this->translations->get('admin.projects.error.gallery_alt_too_long');
                break;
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
        if (ProjectKind::tryFrom($input->kindInput) === null) {
            $errors[] = $this->translations->get('admin.projects.error.kind_invalid');
        }
        if (!in_array($input->serviceCode, ProjectForm::SERVICES, true)) {
            $errors[] = $this->translations->get('admin.projects.error.service_invalid');
        }
        if ($input->yearInput !== '' && (!ctype_digit($input->yearInput) || (int) $input->yearInput < 2000 || (int) $input->yearInput > 2100)) {
            $errors[] = $this->translations->get('admin.projects.error.year_invalid');
        }
        if ($input->positionInput !== '' && (!ctype_digit($input->positionInput) || (int) $input->positionInput > self::MAX_POSITION)) {
            $errors[] = $this->translations->get('admin.projects.error.position_invalid');
        }
        if ($input->demoKey !== '' && (strlen($input->demoKey) > self::MAX_DEMO_KEY || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $input->demoKey) !== 1)) {
            $errors[] = $this->translations->get('admin.projects.error.demo_key_invalid');
        }
        if ($input->publishedAtInput !== '' && $input->publishedAtUtc === null) {
            $errors[] = $this->translations->get('admin.projects.error.date_invalid');
        }
        if ($input->status === PublicationStatus::Published && $input->kind === ProjectKind::Prototype && $input->disclaimer === '') {
            $errors[] = $this->translations->get('admin.projects.error.disclaimer_required');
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
}
