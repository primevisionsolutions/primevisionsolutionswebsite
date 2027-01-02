<?php

declare(strict_types=1);

namespace App\Page\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Core\Security\AccountRole;
use App\Core\Security\HtmlSanitizer;
use App\Page\Dto\CustomPageInput;
use App\Page\Entity\CustomPage;
use App\Page\Form\CustomPageForm;
use App\Page\Repository\CustomPageTranslationRepository;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;

/**
 * Construit le modèle de vue partagé de l'éditeur de pages ajoutées.
 */
final class CustomPageViewBuilder
{
    public function __construct(
        private readonly CustomPageTranslationRepository $pageTranslations,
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
    public function buildNew(CustomPageInput $input, array $errors, string $toast = ''): array
    {
        return $this->assemble(true, null, $input, [], false, $errors, $toast);
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    public function buildEdit(CustomPage $page, CustomPageInput $input, bool $confirmDelete, array $errors, string $toast = ''): array
    {
        return $this->assemble(false, $page, $input, $this->pageTranslations->findTranslatedLocales($page->id), $confirmDelete, $errors, $toast);
    }

    public function inputFromPage(CustomPage $page, string $locale): CustomPageInput
    {
        $tr = $this->pageTranslations->findTranslation($page->id, $locale);

        return new CustomPageInput(
            locale: $locale, action: 'save', version: $page->version,
            title: $tr !== null ? $tr->title : '', summary: $tr !== null ? $tr->summary : '',
            seoTitle: $tr !== null ? ($tr->seoTitle ?? '') : '', bodyHtml: $tr !== null ? $tr->bodyHtml : '',
            slug: $page->slug, status: $page->status,
            publishedAtInput: $this->parisDate->toInputValue($page->publishedAt),
            publishedAtUtc: $page->publishedAt, isIndexable: $page->isIndexable,
        );
    }

    public function emptyInput(): CustomPageInput
    {
        return new CustomPageInput(
            locale: 'fr', action: 'save', version: 1, title: '', summary: '',
            seoTitle: '', bodyHtml: '', slug: '', status: PublicationStatus::Draft,
            publishedAtInput: '', publishedAtUtc: null, isIndexable: true,
        );
    }

    /**
     * @param list<string> $translatedLocales
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    private function assemble(
        bool $isNew,
        ?CustomPage $page,
        CustomPageInput $input,
        array $translatedLocales,
        bool $confirmDelete,
        array $errors,
        string $toast,
    ): array {
        $status = $page !== null ? $page->status : $input->status;
        $publishedAt = $page !== null ? $page->publishedAt : $input->publishedAtUtc;

        return [
            'title' => $this->resolveHeading($isNew, $page, $input),
            'activeRoute' => 'admin_pages_index', 'backLabelKey' => 'admin.pages.back',
            'backUrl' => '/admin/pages', 'isNew' => $isNew, 'input' => $input,
            'locale' => $input->locale, 'locales' => CustomPageForm::LOCALES,
            'translatedLocales' => $translatedLocales, 'confirmDelete' => $confirmDelete,
            'errors' => $errors, 'toast' => $toast, 'formId' => 'page-editor-form',
            'deleteCsrfName' => 'admin_pages_delete', 'googlePrefix' => '/',
            'statusLabelKey' => $status->labelKey($publishedAt), 'statusTone' => $status->badgeTone($publishedAt),
            'isPublished' => $status === PublicationStatus::Published,
            'publishButtonKey' => $status === PublicationStatus::Published ? 'admin.publish.update' : 'admin.publish.publish',
            'canDelete' => !$isNew && $this->currentAccount->account()?->role === AccountRole::Admin,
            'actionUrl' => $isNew ? '/admin/pages/nouveau' : '/admin/pages/' . $page?->id,
            'csrfName' => $isNew ? 'admin_pages_create' : 'admin_pages_update',
            'googleAdvice' => $this->googleAdvice($input),
            'fieldsPartial' => 'admin/publish/_page_fields',
            'fieldsData' => ['input' => $input, 'locale' => $input->locale, 'bodyHtml' => $this->resolveBodyHtml($page, $input)],
        ];
    }

    private function resolveHeading(bool $isNew, ?CustomPage $page, CustomPageInput $input): string
    {
        if ($isNew) {
            return $this->translations->get('admin.pages.new_title');
        }
        if ($input->title !== '') {
            return $input->title;
        }
        if ($input->locale !== 'fr' && $page !== null) {
            $frTr = $this->pageTranslations->findTranslation($page->id, 'fr');
            $frTitle = $frTr !== null ? $frTr->title : '';
            if ($frTitle !== '') {
                return $frTitle;
            }
        }

        return $page !== null ? $page->slug : $this->translations->get('admin.pages.new_title');
    }

    private function resolveBodyHtml(?CustomPage $page, CustomPageInput $input): string
    {
        if ($input->bodyHtml !== null) {
            return $this->sanitizer->sanitize($input->bodyHtml);
        }
        if ($page === null) {
            return '';
        }

        $tr = $this->pageTranslations->findTranslation($page->id, $input->locale);

        return $tr !== null ? $tr->bodyHtml : '';
    }

    private function googleAdvice(CustomPageInput $input): string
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
