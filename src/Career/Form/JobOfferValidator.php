<?php

declare(strict_types=1);

namespace App\Career\Form;

use App\Career\Dto\JobOfferInput;
use App\Career\Enum\JobOfferStatus;
use App\Shared\Text\AdminTranslations;

/**
 * Valide les longueurs, formats et listes d'une offre d'emploi selon les colonnes SQL.
 */
final class JobOfferValidator
{
    public const int MAX_TITLE = 255;
    public const int MAX_SEO_TITLE = 255;
    public const int MAX_SUMMARY = 200;
    public const int MAX_DEPARTMENT = 90;
    public const int MAX_CONTRACT = 60;
    public const int MAX_LOCATION = 120;
    public const int MAX_REMOTE = 100;
    public const int MAX_HOURS = 60;
    public const int MAX_SALARY = 140;
    public const int MAX_EXPERIENCE = 90;
    public const int MAX_REFERENCE = 40;
    public const int MAX_SKILLS = 450;
    public const int MAX_SLUG = 160;
    public const int MAX_LIST_COUNT = 20;
    public const int MAX_LIST_LEN = 255;

    public function __construct(
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @return list<string>
     */
    public function validate(JobOfferInput $input, bool $slugExists): array
    {
        $errors = array_merge($this->validateTextFields($input), $this->validateLists($input));
        if ($input->locale === 'fr') {
            $errors = array_merge($errors, $this->validateFrenchFields($input, $slugExists));
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function validateTextFields(JobOfferInput $input): array
    {
        $errors = [];
        if ($input->title === '') {
            $errors[] = $this->translations->get('admin.jobs.error.title_required');
        }
        $limits = [
            [$input->title, self::MAX_TITLE, 'admin.jobs.error.title_too_long'],
            [$input->seoTitle, self::MAX_SEO_TITLE, 'admin.jobs.error.seo_title_too_long'],
            [$input->summary, self::MAX_SUMMARY, 'admin.jobs.error.summary_too_long'],
            [$input->department, self::MAX_DEPARTMENT, 'admin.jobs.error.department_too_long'],
            [$input->contractType, self::MAX_CONTRACT, 'admin.jobs.error.contract_too_long'],
            [$input->location, self::MAX_LOCATION, 'admin.jobs.error.location_too_long'],
            [$input->remotePolicy, self::MAX_REMOTE, 'admin.jobs.error.remote_too_long'],
            [$input->workHours, self::MAX_HOURS, 'admin.jobs.error.hours_too_long'],
            [$input->salary, self::MAX_SALARY, 'admin.jobs.error.salary_too_long'],
            [$input->experience, self::MAX_EXPERIENCE, 'admin.jobs.error.experience_too_long'],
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
    private function validateLists(JobOfferInput $input): array
    {
        $errors = [];
        $lists = [
            [$input->missions, 'admin.jobs.error.missions_count', 'admin.jobs.error.missions_length'],
            [$input->profile, 'admin.jobs.error.profile_count', 'admin.jobs.error.profile_length'],
            [$input->benefits, 'admin.jobs.error.benefits_count', 'admin.jobs.error.benefits_length'],
        ];
        foreach ($lists as [$items, $countKey, $lenKey]) {
            if (count($items) > self::MAX_LIST_COUNT) {
                $errors[] = $this->translations->get($countKey);
            }
            foreach ($items as $item) {
                if (mb_strlen($item) > self::MAX_LIST_LEN) {
                    $errors[] = $this->translations->get($lenKey);
                    break;
                }
            }
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private function validateFrenchFields(JobOfferInput $input, bool $slugExists): array
    {
        $errors = [];
        if ($input->slug === '' || strlen($input->slug) > self::MAX_SLUG || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $input->slug) !== 1) {
            $errors[] = $this->translations->get('admin.jobs.error.slug_invalid');
        } elseif ($slugExists) {
            $errors[] = $this->translations->get('admin.jobs.error.slug_taken');
        }
        if (mb_strlen($input->reference) > self::MAX_REFERENCE) {
            $errors[] = $this->translations->get('admin.jobs.error.reference_too_long');
        }
        if (mb_strlen($input->skills) > self::MAX_SKILLS) {
            $errors[] = $this->translations->get('admin.jobs.error.skills_too_long');
        }
        if ($input->publishedAtInput !== '' && $input->publishedAtUtc === null) {
            $errors[] = $this->translations->get('admin.jobs.error.date_invalid');
        }
        if (!in_array($input->status, JobOfferStatus::cases(), true)) {
            $errors[] = $this->translations->get('admin.jobs.error.status_invalid');
        }

        return $errors;
    }
}
