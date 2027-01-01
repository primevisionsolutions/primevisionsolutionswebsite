<?php

declare(strict_types=1);

namespace App\Portfolio\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Blog\Contract\ArticleChoiceProviderInterface;
use App\Core\Security\AccountRole;
use App\Core\Security\HtmlSanitizer;
use App\Media\Contract\MediaStorageInterface;
use App\Portfolio\Dto\ProjectInput;
use App\Portfolio\Entity\Project;
use App\Portfolio\Enum\ProjectKind;
use App\Portfolio\Form\ProjectForm;
use App\Portfolio\Repository\ProjectRepository;
use App\Portfolio\Repository\ProjectTranslationRepository;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;

/**
 * Construit le modèle de vue partagé de l'éditeur de réalisations.
 */
final class ProjectViewBuilder
{
    public function __construct(
        private readonly ProjectRepository $repository,
        private readonly ProjectTranslationRepository $projectTranslations,
        private readonly ArticleChoiceProviderInterface $articleChoices,
        private readonly HtmlSanitizer $sanitizer,
        private readonly MediaStorageInterface $media,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly ParisDate $parisDate,
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    public function buildNew(ProjectInput $input, array $errors, string $toast = ''): array
    {
        return $this->assemble(true, null, $input, [], false, $errors, $toast, true);
    }

    /**
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    public function buildEdit(Project $project, ProjectInput $input, bool $confirmDelete, array $errors, string $toast = '', bool $useSubmittedAlts = false): array
    {
        return $this->assemble(false, $project, $input, $this->projectTranslations->findTranslatedLocales($project->id), $confirmDelete, $errors, $toast, $useSubmittedAlts);
    }

    public function inputFromProject(Project $project, string $locale): ProjectInput
    {
        $tr = $this->projectTranslations->findTranslation($project->id, $locale);
        $coverAlt = $project->coverMediaId !== null
            ? ($this->media->findAlt($project->coverMediaId, $locale) ?? '')
            : '';
        $galleryAlts = [];
        foreach ($project->galleryIds as $mediaId) {
            $galleryAlts[$mediaId] = $this->media->findAlt($mediaId, $locale) ?? '';
        }

        return new ProjectInput(
            locale: $locale, action: 'save', version: $project->version,
            name: $tr !== null ? $tr->name : '', title: $tr !== null ? $tr->title : '', sector: $tr !== null ? $tr->sector : '',
            duration: $tr !== null ? $tr->duration : '', summary: $tr !== null ? $tr->summary : '', cardText: $tr !== null ? $tr->cardText : '', seoTitle: $tr !== null ? ($tr->seoTitle ?? '') : '',
            contextHtml: $tr !== null ? $tr->contextHtml : '', approachHtml: $tr !== null ? $tr->approachHtml : '',
            approachPoints: $tr !== null ? $tr->approachPoints : [], solution: $tr !== null ? $tr->solution : [],
            contents: $tr !== null ? $tr->contents : [], disclaimer: $tr !== null ? $tr->disclaimer : '',
            coverAlt: $coverAlt, galleryAlts: $galleryAlts,
            slug: $project->slug, kind: $project->kind, kindInput: $project->kind->value,
            serviceCode: $project->serviceCode, year: $project->year,
            yearInput: $project->year !== null ? (string) $project->year : '',
            position: $project->position, positionInput: (string) $project->position,
            status: $project->status,
            publishedAtInput: $this->parisDate->toInputValue($project->publishedAt),
            publishedAtUtc: $project->publishedAt, coverMediaId: $project->coverMediaId,
            galleryIds: $project->galleryIds, demoKey: $project->demoKey ?? '',
            technologies: $project->technologies, relatedArticleIds: $project->relatedArticleIds,
            relatedProjectIds: $project->relatedProjectIds, isIndexable: $project->isIndexable,
        );
    }

    public function emptyInput(): ProjectInput
    {
        return new ProjectInput(
            locale: 'fr', action: 'save', version: 1,
            name: '', title: '', sector: '', duration: '', summary: '', cardText: '', seoTitle: '',
            contextHtml: '', approachHtml: '', approachPoints: [], solution: [],
            contents: [], disclaimer: $this->translations->get('admin.projects.default_disclaimer'),
            coverAlt: '', galleryAlts: [], slug: '',
            kind: ProjectKind::Prototype, kindInput: ProjectKind::Prototype->value,
            serviceCode: 'web', year: null, yearInput: '', position: 0, positionInput: '0',
            status: PublicationStatus::Draft, publishedAtInput: '', publishedAtUtc: null,
            coverMediaId: null, galleryIds: [], demoKey: '', technologies: [],
            relatedArticleIds: [], relatedProjectIds: [], isIndexable: true,
        );
    }

    /**
     * @param list<string> $translatedLocales
     * @param list<string> $errors
     * @return array<string, mixed>
     */
    private function assemble(
        bool $isNew,
        ?Project $project,
        ProjectInput $input,
        array $translatedLocales,
        bool $confirmDelete,
        array $errors,
        string $toast,
        bool $useSubmittedAlts,
    ): array {
        $status = $project !== null ? $project->status : $input->status;
        $publishedAt = $project !== null ? $project->publishedAt : $input->publishedAtUtc;

        return [
            'title' => $this->resolveHeading($isNew, $project, $input),
            'activeRoute' => 'admin_projects_index', 'backLabelKey' => 'admin.projects.back',
            'backUrl' => '/admin/realisations', 'isNew' => $isNew, 'input' => $input,
            'locale' => $input->locale, 'locales' => ProjectForm::LOCALES,
            'translatedLocales' => $translatedLocales, 'confirmDelete' => $confirmDelete,
            'errors' => $errors, 'toast' => $toast, 'formId' => 'project-editor-form',
            'deleteCsrfName' => 'admin_projects_delete', 'googlePrefix' => '/realisations/',
            'statusLabelKey' => $status->labelKey($publishedAt),
            'statusTone' => $status->badgeTone($publishedAt),
            'isPublished' => $status === PublicationStatus::Published,
            'publishButtonKey' => $status === PublicationStatus::Published ? 'admin.publish.update' : 'admin.publish.publish',
            'canDelete' => !$isNew && $this->currentAccount->account()?->role === AccountRole::Admin,
            'actionUrl' => $isNew ? '/admin/realisations/nouveau' : '/admin/realisations/' . $project?->id,
            'csrfName' => $isNew ? 'admin_projects_create' : 'admin_projects_update',
            'googleAdvice' => $this->googleAdvice($input),
            'fieldsPartial' => 'admin/publish/_project_fields',
            'fieldsData' => $this->buildFieldsData($project, $input, $useSubmittedAlts),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildFieldsData(?Project $project, ProjectInput $input, bool $useSubmittedAlts): array
    {
        $coverMedia = $input->coverMediaId !== null ? $this->media->find($input->coverMediaId) : null;

        return [
            'input' => $input,
            'locale' => $input->locale,
            'kinds' => ProjectKind::cases(),
            'services' => ProjectForm::SERVICES,
            'articleChoices' => $this->articleChoices->listChoices(),
            'projectChoices' => $this->repository->listChoices($project?->id),
            'coverUrl' => $coverMedia !== null ? '/media/' . ltrim($coverMedia->path, '/') : '',
            'galleryItems' => $this->buildGalleryItems($input, $useSubmittedAlts),
            'contextHtml' => $this->resolveRichHtml($project, $input, 'context'),
            'approachHtml' => $this->resolveRichHtml($project, $input, 'approach'),
        ];
    }

    /**
     * @return list<array{id: int, url: string, alt: string}>
     */
    private function buildGalleryItems(ProjectInput $input, bool $useSubmittedAlts): array
    {
        $items = [];
        foreach ($input->galleryIds as $mediaId) {
            $media = $this->media->find($mediaId);
            if ($media === null) {
                continue;
            }
            $alt = $useSubmittedAlts
                ? ($input->galleryAlts[$mediaId] ?? '')
                : ($this->media->findAlt($mediaId, $input->locale) ?? '');
            $items[] = ['id' => $mediaId, 'url' => '/media/' . ltrim($media->path, '/'), 'alt' => $alt];
        }

        return $items;
    }

    private function resolveHeading(bool $isNew, ?Project $project, ProjectInput $input): string
    {
        if ($isNew) {
            return $this->translations->get('admin.projects.new_title');
        }
        $localTitle = $input->name !== '' ? $input->name : $input->title;
        if ($localTitle !== '') {
            return $localTitle;
        }
        if ($input->locale !== 'fr' && $project !== null) {
            $fr = $this->projectTranslations->findTranslation($project->id, 'fr');
            $frTitle = $fr !== null ? ($fr->name !== '' ? $fr->name : $fr->title) : '';
            if ($frTitle !== '') {
                return $frTitle;
            }
        }

        return $project !== null ? $project->slug : $this->translations->get('admin.projects.new_title');
    }

    private function resolveRichHtml(?Project $project, ProjectInput $input, string $field): string
    {
        $submitted = $field === 'context' ? $input->contextHtml : $input->approachHtml;
        if ($submitted !== null) {
            return $this->sanitizer->sanitize($submitted);
        }
        if ($project === null) {
            return '';
        }
        $tr = $this->projectTranslations->findTranslation($project->id, $input->locale);

        return $tr !== null ? ($field === 'context' ? $tr->contextHtml : $tr->approachHtml) : '';
    }

    private function googleAdvice(ProjectInput $input): string
    {
        if (!$input->isIndexable) {
            return $this->translations->get('admin.publish.google.advice.hidden');
        }
        $fallbackTitle = $input->title !== '' ? $input->title : $input->name;
        $titleLen = mb_strlen($input->seoTitle !== '' ? $input->seoTitle : $fallbackTitle);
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
