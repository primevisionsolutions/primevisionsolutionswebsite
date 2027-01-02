<?php

declare(strict_types=1);

namespace App\Career\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Career\Entity\JobOffer;
use App\Career\Enum\JobOfferStatus;
use App\Career\Form\JobOfferForm;
use App\Career\Repository\JobOfferRepository;
use App\Career\Service\JobOfferConflictException;
use App\Career\Service\JobOfferManager;
use App\Core\Http\HttpException;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\AccountRole;
use App\Core\View\ViewFactory;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use InvalidArgumentException;

/**
 * Gère la liste, la création, l'édition, la fermeture et la suppression des offres d'emploi.
 */
final class JobOfferController
{
    private const int PER_PAGE = 50;

    public function __construct(
        private readonly JobOfferRepository $repository,
        private readonly JobOfferForm $form,
        private readonly JobOfferManager $manager,
        private readonly JobOfferViewBuilder $viewBuilder,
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
            'title' => $this->translations->get('admin.jobs.title'),
            'introKey' => 'admin.jobs.intro',
            'activeRoute' => 'admin_jobs_index',
            'newUrl' => '/admin/offres/nouveau',
            'newLabelKey' => 'admin.jobs.new_button',
            'emptyLabelKey' => 'admin.jobs.empty',
            'hasFilters' => ($status !== '' || $search !== ''),
            'statusFilter' => $status,
            'showClosedStatus' => true,
            'col1LabelKey' => 'admin.jobs.col.title',
            'categoryLabelKey' => 'admin.jobs.col.department',
            'col3LabelKey' => 'admin.jobs.col.contract',
            'search' => $search,
            'rows' => $this->mapListRows($this->repository->paginate($status, $search, $page, self::PER_PAGE)),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'baseUrl' => '/admin/offres',
            'toast' => $this->requestInput->queryString($request, 'saved') === 'deleted'
                ? $this->translations->get('admin.jobs.toast.deleted')
                : '',
        ]);

        return Response::html($html);
    }

    public function createForm(Request $request): Response
    {
        return Response::html($this->views->create($request)->render(
            'admin/publish/editor',
            $this->viewBuilder->buildNew($this->viewBuilder->emptyInput(), []),
        ));
    }

    public function store(Request $request): Response
    {
        $input = $this->form->fromRequest($request);
        $errors = $this->form->validate($input, $this->repository->slugExists($input->slug));
        if ($errors !== []) {
            return $this->renderEditorError($request, $this->viewBuilder->buildNew($input, $errors));
        }
        try {
            $result = $this->manager->create($input);
        } catch (InvalidArgumentException $exception) {
            return $this->renderEditorError($request, $this->viewBuilder->buildNew($input, [$exception->getMessage()]));
        }

        return new RedirectResponse('/admin/offres/' . $result['id'] . '?saved=' . $result['toast']);
    }

    /**
     * @param array<string, string> $params
     */
    public function editForm(Request $request, array $params): Response
    {
        $offer = $this->findOfferOrFail((string) ($params['id'] ?? ''));
        $locale = $this->form->resolveLocale($this->requestInput->queryString($request, 'lang'));
        $confirmDelete = $this->requestInput->queryString($request, 'supprimer') === '1';
        $toast = $this->resolveToast($this->requestInput->queryString($request, 'saved'));
        $input = $this->viewBuilder->inputFromOffer($offer, $locale);

        return Response::html($this->views->create($request)->render(
            'admin/publish/editor',
            $this->viewBuilder->buildEdit($offer, $input, $confirmDelete, [], $toast),
        ));
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $offer = $this->findOfferOrFail((string) ($params['id'] ?? ''));
        $input = $this->form->fromRequest($request, $offer);
        if ($input->action === 'delete') {
            return $this->handleDelete($offer);
        }
        $slugExists = $input->locale === 'fr' && $this->repository->slugExists($input->slug, $offer->id);
        $errors = $this->form->validate($input, $slugExists);
        if ($errors !== []) {
            return $this->renderEditorError($request, $this->viewBuilder->buildEdit($offer, $input, false, $errors));
        }
        try {
            $toastKey = $this->manager->update($offer, $input);
        } catch (JobOfferConflictException) {
            return $this->renderEditorError(
                $request,
                $this->viewBuilder->buildEdit($offer, $input, false, [$this->translations->get('admin.publish.error.conflict')]),
                409,
            );
        } catch (InvalidArgumentException $exception) {
            return $this->renderEditorError($request, $this->viewBuilder->buildEdit($offer, $input, false, [$exception->getMessage()]));
        }

        return new RedirectResponse('/admin/offres/' . $offer->id . '?lang=' . $input->locale . '&saved=' . $toastKey);
    }

    private function handleDelete(JobOffer $offer): Response
    {
        if ($this->currentAccount->account()?->role !== AccountRole::Admin) {
            throw new HttpException(403, 'Accès refusé.');
        }
        $this->manager->delete($offer);

        return new RedirectResponse('/admin/offres?saved=deleted');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderEditorError(Request $request, array $data, int $status = 422): Response
    {
        return Response::html($this->views->create($request)->render('admin/publish/editor', $data), $status);
    }

    private function findOfferOrFail(string $id): JobOffer
    {
        if (!ctype_digit($id) || (int) $id <= 0 || ($offer = $this->repository->findById((int) $id)) === null) {
            throw new HttpException(404, 'Offre introuvable.');
        }

        return $offer;
    }

    private function normalizeStatusFilter(string $raw): string
    {
        return in_array($raw, ['published', 'scheduled', 'draft', 'closed'], true) ? $raw : '';
    }

    private function resolveToast(string $code): string
    {
        return match ($code) {
            'online' => $this->translations->get('admin.publish.toast.online'),
            'scheduled' => $this->translations->get('admin.publish.toast.scheduled'),
            'offline' => $this->translations->get('admin.publish.toast.offline'),
            'closed' => $this->translations->get('admin.jobs.toast.closed'),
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
            $status = JobOfferStatus::tryFrom((string) $item['status']) ?? JobOfferStatus::Draft;
            $publishedAt = $item['published_at'] !== null ? (string) $item['published_at'] : null;
            $title = (string) ($item['title'] ?? $item['slug']);
            $contractParts = array_filter([
                trim((string) ($item['contract_type'] ?? '')),
                trim((string) ($item['work_hours'] ?? '')),
            ], static fn (string $v): bool => $v !== '');
            $rows[] = [
                'id' => (int) $item['id'], 'title' => $title,
                'slugPath' => '/carrieres/' . (string) $item['slug'],
                'subtitle' => (string) ($item['department'] ?? ''),
                'dateLabel' => implode(', ', $contractParts),
                'statusLabelKey' => $status->labelKey($publishedAt),
                'statusTone' => $status->badgeTone($publishedAt),
                'editUrl' => '/admin/offres/' . (int) $item['id'],
                'editAriaLabel' => $this->translations->get('admin.publish.edit') . ' ' . $title,
            ];
        }

        return $rows;
    }
}
