<?php

declare(strict_types=1);

namespace App\Portfolio\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Core\Http\HttpException;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\AccountRole;
use App\Core\View\ViewFactory;
use App\Media\Contract\MediaStorageInterface;
use App\Portfolio\Entity\Project;
use App\Portfolio\Enum\ProjectKind;
use App\Portfolio\Form\ProjectForm;
use App\Portfolio\Repository\ProjectRepository;
use App\Portfolio\Service\ProjectConflictException;
use App\Portfolio\Service\ProjectManager;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use InvalidArgumentException;

/**
 * Gère la liste, la création, l'édition, la publication et la suppression des réalisations.
 */
final class ProjectController
{
    private const int PER_PAGE = 50;

    public function __construct(
        private readonly ProjectRepository $repository,
        private readonly ProjectForm $form,
        private readonly ProjectManager $manager,
        private readonly ProjectViewBuilder $viewBuilder,
        private readonly MediaStorageInterface $media,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly RequestInput $requestInput,
        private readonly AdminTranslations $translations,
        private readonly ViewFactory $views,
    ) {
    }

    public function index(Request $request): Response
    {
        $status = $this->normalizeStatusFilter(trim($this->requestInput->queryString($request, 'status')));
        $search = trim($this->requestInput->queryString($request, 'q'));
        $total = $this->repository->countFiltered($status, $search);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($totalPages, max(1, $this->requestInput->queryInt($request, 'page', 1)));

        $html = $this->views->create($request)->render('admin/publish/list', [
            'title' => $this->translations->get('admin.projects.title'),
            'introKey' => 'admin.projects.intro',
            'activeRoute' => 'admin_projects_index',
            'newUrl' => '/admin/realisations/nouveau',
            'newLabelKey' => 'admin.projects.new_button',
            'emptyLabelKey' => 'admin.projects.empty',
            'hasFilters' => ($status !== '' || $search !== ''),
            'statusFilter' => $status,
            'categoryLabelKey' => 'admin.projects.col.service',
            'col3LabelKey' => 'admin.projects.col.kind',
            'search' => $search,
            'rows' => $this->mapListRows($this->repository->paginate($status, $search, $page, self::PER_PAGE)),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'baseUrl' => '/admin/realisations',
            'toast' => $this->requestInput->queryString($request, 'saved') === 'deleted'
                ? $this->translations->get('admin.projects.toast.deleted')
                : '',
        ]);

        return Response::html($html);
    }

    public function createForm(Request $request): Response
    {
        $data = $this->viewBuilder->buildNew($this->viewBuilder->emptyInput(), []);

        return Response::html($this->views->create($request)->render('admin/publish/editor', $data));
    }

    public function store(Request $request): Response
    {
        $input = $this->form->fromRequest($request);
        $coverExists = $input->coverMediaId === null || $this->media->find($input->coverMediaId) !== null;
        $missingGalleryIds = $this->findMissingGalleryIds($input->galleryIds);
        $errors = $this->form->validate($input, $this->repository->slugExists($input->slug), $coverExists, $missingGalleryIds);
        if ($errors !== []) {
            return $this->renderEditorError($request, $this->viewBuilder->buildNew($input, $errors));
        }

        try {
            $result = $this->manager->create($input);
        } catch (InvalidArgumentException $exception) {
            return $this->renderEditorError($request, $this->viewBuilder->buildNew($input, [$exception->getMessage()]));
        }

        return new RedirectResponse('/admin/realisations/' . $result['id'] . '?saved=' . $result['toast']);
    }

    /**
     * @param array<string, string> $params
     */
    public function editForm(Request $request, array $params): Response
    {
        $project = $this->findProjectOrFail((string) ($params['id'] ?? ''));
        $locale = $this->form->resolveLocale($this->requestInput->queryString($request, 'lang'));
        $confirmDelete = $this->requestInput->queryString($request, 'supprimer') === '1';
        $toast = $this->resolveToast($this->requestInput->queryString($request, 'saved'));
        $input = $this->viewBuilder->inputFromProject($project, $locale);

        $html = $this->views->create($request)->render(
            'admin/publish/editor',
            $this->viewBuilder->buildEdit($project, $input, $confirmDelete, [], $toast),
        );

        return Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $project = $this->findProjectOrFail((string) ($params['id'] ?? ''));
        $input = $this->form->fromRequest($request, $project);
        if ($input->action === 'delete') {
            return $this->handleDelete($project);
        }

        $slugExists = $input->locale === 'fr' && $this->repository->slugExists($input->slug, $project->id);
        $coverExists = $input->coverMediaId === null || $this->media->find($input->coverMediaId) !== null;
        $missingGalleryIds = $input->locale === 'fr' ? $this->findMissingGalleryIds($input->galleryIds) : [];
        $errors = $this->form->validate($input, $slugExists, $coverExists, $missingGalleryIds);
        if ($errors !== []) {
            return $this->renderEditorError($request, $this->viewBuilder->buildEdit($project, $input, false, $errors, '', true));
        }

        try {
            $toastKey = $this->manager->update($project, $input);
        } catch (ProjectConflictException) {
            return $this->renderEditorError(
                $request,
                $this->viewBuilder->buildEdit($project, $input, false, [$this->translations->get('admin.publish.error.conflict')], '', true),
                409,
            );
        } catch (InvalidArgumentException $exception) {
            return $this->renderEditorError($request, $this->viewBuilder->buildEdit($project, $input, false, [$exception->getMessage()], '', true));
        }

        return new RedirectResponse('/admin/realisations/' . $project->id . '?lang=' . $input->locale . '&saved=' . $toastKey);
    }

    /**
     * @param list<int> $galleryIds
     * @return list<int>
     */
    private function findMissingGalleryIds(array $galleryIds): array
    {
        $missing = [];
        foreach ($galleryIds as $mediaId) {
            if ($this->media->find($mediaId) === null) {
                $missing[] = $mediaId;
            }
        }

        return $missing;
    }

    private function handleDelete(Project $project): Response
    {
        if ($this->currentAccount->account()?->role !== AccountRole::Admin) {
            throw new HttpException(403, 'Accès refusé.');
        }
        $this->manager->delete($project);

        return new RedirectResponse('/admin/realisations?saved=deleted');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderEditorError(Request $request, array $data, int $status = 422): Response
    {
        return Response::html($this->views->create($request)->render('admin/publish/editor', $data), $status);
    }

    private function findProjectOrFail(string $id): Project
    {
        if (!ctype_digit($id) || (int) $id <= 0 || ($project = $this->repository->findById((int) $id)) === null) {
            throw new HttpException(404, 'Réalisation introuvable.');
        }

        return $project;
    }

    private function normalizeStatusFilter(string $raw): string
    {
        return in_array($raw, ['published', 'scheduled', 'draft'], true) ? $raw : '';
    }

    private function resolveToast(string $code): string
    {
        return match ($code) {
            'online' => $this->translations->get('admin.publish.toast.online'),
            'scheduled' => $this->translations->get('admin.publish.toast.scheduled'),
            'offline' => $this->translations->get('admin.publish.toast.offline'),
            'saved' => $this->translations->get('admin.publish.toast.saved'),
            default => '',
        };
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return list<array<string, mixed>>
     */
    private function mapListRows(array $items): array
    {
        $rows = [];
        foreach ($items as $item) {
            $status = PublicationStatus::tryFrom((string) $item['status']) ?? PublicationStatus::Draft;
            $kind = ProjectKind::tryFrom((string) ($item['kind'] ?? '')) ?? ProjectKind::Prototype;
            $serviceCode = (string) ($item['service_code'] ?? '');
            $publishedAt = $item['published_at'] !== null ? (string) $item['published_at'] : null;
            $title = (string) ($item['display_title'] ?? $item['slug']);
            $serviceLabel = $serviceCode === 'web'
                ? $this->translations->get('admin.projects.service.web')
                : $this->translations->get('admin.leads.service.' . $serviceCode, [], $serviceCode);
            $rows[] = [
                'id' => (int) $item['id'], 'title' => $title,
                'slugPath' => '/realisations/' . (string) $item['slug'],
                'subtitle' => $serviceLabel,
                'dateLabel' => $this->translations->get($kind->labelKey()),
                'statusLabelKey' => $status->labelKey($publishedAt),
                'statusTone' => $status->badgeTone($publishedAt),
                'editUrl' => '/admin/realisations/' . (int) $item['id'],
                'editAriaLabel' => $this->translations->get('admin.publish.edit') . ' ' . $title,
            ];
        }

        return $rows;
    }
}
