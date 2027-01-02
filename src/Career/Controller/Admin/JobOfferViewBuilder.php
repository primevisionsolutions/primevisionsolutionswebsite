<?php

declare(strict_types=1);

namespace App\Career\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Career\Dto\JobOfferInput;
use App\Career\Entity\JobOffer;
use App\Career\Enum\JobOfferStatus;
use App\Career\Form\JobOfferForm;
use App\Career\Repository\JobOfferTranslationRepository;
use App\Core\Security\AccountRole;
use App\Core\Security\HtmlSanitizer;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;

/**
 * Construit le modèle de vue partagé de l'éditeur d'offres d'emploi.
 */
final class JobOfferViewBuilder
{
    public function __construct(
        private readonly JobOfferTranslationRepository $offerTranslations,
        private readonly HtmlSanitizer $sanitizer,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly ParisDate $parisDate,
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    public function buildNew(JobOfferInput $input, array $errors, string $toast = ''): array
    {
        return $this->assemble(true, null, $input, [], false, $errors, $toast);
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    public function buildEdit(JobOffer $offer, JobOfferInput $input, bool $confirmDelete, array $errors, string $toast = ''): array
    {
        return $this->assemble(false, $offer, $input, $this->offerTranslations->findTranslatedLocales($offer->id), $confirmDelete, $errors, $toast);
    }

    public function inputFromOffer(JobOffer $offer, string $locale): JobOfferInput
    {
        $tr = $this->offerTranslations->findTranslation($offer->id, $locale);

        return new JobOfferInput(
            locale: $locale, action: 'save', version: $offer->version,
            title: $tr !== null ? $tr->title : '', department: $tr !== null ? $tr->department : '',
            contractType: $tr !== null ? $tr->contractType : '', location: $tr !== null ? $tr->location : '',
            remotePolicy: $tr !== null ? $tr->remotePolicy : '', workHours: $tr !== null ? $tr->workHours : '',
            salary: $tr !== null ? $tr->salary : '', experience: $tr !== null ? $tr->experience : '',
            summary: $tr !== null ? $tr->summary : '', seoTitle: $tr !== null ? ($tr->seoTitle ?? '') : '',
            descriptionHtml: $tr !== null ? $tr->descriptionHtml : '',
            missions: $tr !== null ? $tr->missions : [], profile: $tr !== null ? $tr->profile : [], benefits: $tr !== null ? $tr->benefits : [],
            slug: $offer->slug, reference: $offer->reference,
            skills: $tr !== null && $tr->skills !== '' ? $tr->skills : ($locale === 'fr' ? $offer->skills : ''),
            isFeatured: $offer->isFeatured, status: $offer->status,
            publishedAtInput: $this->parisDate->toInputValue($offer->publishedAt),
            publishedAtUtc: $offer->publishedAt, isIndexable: $offer->isIndexable,
        );
    }

    public function emptyInput(): JobOfferInput
    {
        return new JobOfferInput(
            locale: 'fr', action: 'save', version: 1,
            title: '', department: '', contractType: '', location: '', remotePolicy: '',
            workHours: '', salary: '', experience: '', summary: '', seoTitle: '',
            descriptionHtml: '', missions: [], profile: [], benefits: [],
            slug: '', reference: '', skills: '', isFeatured: false,
            status: JobOfferStatus::Draft, publishedAtInput: '', publishedAtUtc: null, isIndexable: true,
        );
    }

    /**
     * @param list<string> $translatedLocales
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    private function assemble(
        bool $isNew,
        ?JobOffer $offer,
        JobOfferInput $input,
        array $translatedLocales,
        bool $confirmDelete,
        array $errors,
        string $toast,
    ): array {
        $status = $offer !== null ? $offer->status : $input->status;
        $publishedAt = $offer !== null ? $offer->publishedAt : $input->publishedAtUtc;
        $publishKey = match ($status) {
            JobOfferStatus::Published => 'admin.publish.update',
            JobOfferStatus::Closed => 'admin.jobs.reopen',
            JobOfferStatus::Draft => 'admin.publish.publish',
        };

        return [
            'title' => $this->resolveHeading($isNew, $offer, $input),
            'activeRoute' => 'admin_jobs_index', 'backLabelKey' => 'admin.jobs.back',
            'backUrl' => '/admin/offres', 'isNew' => $isNew, 'input' => $input,
            'locale' => $input->locale, 'locales' => JobOfferForm::LOCALES,
            'translatedLocales' => $translatedLocales, 'confirmDelete' => $confirmDelete,
            'errors' => $errors, 'toast' => $toast, 'formId' => 'job-offer-editor-form',
            'deleteCsrfName' => 'admin_jobs_delete', 'googlePrefix' => '/carrieres/',
            'statusLabelKey' => $status->labelKey($publishedAt), 'statusTone' => $status->badgeTone($publishedAt),
            'isPublished' => $status === JobOfferStatus::Published, 'isUnpublishable' => $status !== JobOfferStatus::Draft,
            'canClose' => !$isNew && $status === JobOfferStatus::Published, 'publishButtonKey' => $publishKey,
            'canDelete' => !$isNew && $this->currentAccount->account()?->role === AccountRole::Admin,
            'actionUrl' => $isNew ? '/admin/offres/nouveau' : '/admin/offres/' . $offer?->id,
            'csrfName' => $isNew ? 'admin_jobs_create' : 'admin_jobs_update',
            'googleAdvice' => $this->googleAdvice($input),
            'fieldsPartial' => 'admin/publish/_job_offer_fields',
            'fieldsData' => ['input' => $input, 'locale' => $input->locale, 'descriptionHtml' => $this->resolveDescriptionHtml($offer, $input)],
        ];
    }

    private function resolveHeading(bool $isNew, ?JobOffer $offer, JobOfferInput $input): string
    {
        if ($isNew) {
            return $this->translations->get('admin.jobs.new_title');
        }
        if ($input->title !== '') {
            return $input->title;
        }
        if ($input->locale !== 'fr' && $offer !== null) {
            $frTr = $this->offerTranslations->findTranslation($offer->id, 'fr');
            $frTitle = $frTr !== null ? $frTr->title : '';
            if ($frTitle !== '') {
                return $frTitle;
            }
        }

        return $offer !== null ? $offer->slug : $this->translations->get('admin.jobs.new_title');
    }

    private function resolveDescriptionHtml(?JobOffer $offer, JobOfferInput $input): string
    {
        if ($input->descriptionHtml !== null) {
            return $this->sanitizer->sanitize($input->descriptionHtml);
        }
        if ($offer === null) {
            return '';
        }

        $tr = $this->offerTranslations->findTranslation($offer->id, $input->locale);

        return $tr !== null ? $tr->descriptionHtml : '';
    }

    private function googleAdvice(JobOfferInput $input): string
    {
        if (!$input->isIndexable) {
            return $this->translations->get('admin.publish.google.advice.hidden');
        }
        $titleLen = mb_strlen($input->seoTitle !== '' ? $input->seoTitle : $input->title);
        if ($titleLen > 60) {
            return $this->translations->get('admin.publish.google.advice.title_long', ['count' => $titleLen]);
        }
        $summaryLen = mb_strlen($input->summary);
        if ($summaryLen > 155) {
            return $this->translations->get('admin.publish.google.advice.summary_long', ['count' => $summaryLen]);
        }
        if ($summaryLen < 50) {
            return $this->translations->get('admin.publish.google.advice.summary_short');
        }

        return $this->translations->get('admin.publish.google.advice.ok');
    }
}
