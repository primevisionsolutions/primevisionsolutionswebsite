<?php

declare(strict_types=1);

namespace App\ClientLogo\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\ClientLogo\Entity\ClientLogo;
use App\ClientLogo\Form\ClientLogoForm;
use App\ClientLogo\Repository\ClientLogoRepository;
use App\ClientLogo\Service\ClientLogoConflictException;
use App\ClientLogo\Service\ClientLogoManager;
use App\Core\Http\HttpException;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\AccountRole;
use App\Core\View\ViewFactory;
use App\Media\Contract\MediaStorageInterface;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;

/**
 * Gère la liste, la création, l'édition, la visibilité et la suppression des logos clients.
 */
final class ClientLogoController
{
    private const int PER_PAGE = 50;

    public function __construct(
        private readonly ClientLogoRepository $repository,
        private readonly ClientLogoForm $form,
        private readonly ClientLogoManager $manager,
        private readonly ClientLogoViewBuilder $viewBuilder,
        private readonly MediaStorageInterface $media,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly RequestInput $requestInput,
        private readonly AdminTranslations $translations,
        private readonly ViewFactory $views,
    ) {
    }

    public function index(Request $request): Response
    {
        $status = $this->normalizeStatus(trim($this->requestInput->queryString($request, 'status')));
        $search = trim($this->requestInput->queryString($request, 'q'));
        $total = $this->repository->countFiltered($status, $search);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($totalPages, max(1, $this->requestInput->queryInt($request, 'page', 1)));

        $html = $this->views->create($request)->render('admin/publish/list', [
            'title' => $this->translations->get('admin.logos.title'),
            'introKey' => 'admin.logos.intro',
            'activeRoute' => 'admin_client_logos_index',
            'newUrl' => '/admin/logos/nouveau',
            'newLabelKey' => 'admin.logos.new_button',
            'emptyLabelKey' => 'admin.logos.empty',
            'hasFilters' => ($status !== '' || $search !== ''),
            'statusFilter' => $status,
            'statusFilterMode' => 'visibility',
            'col1LabelKey' => 'admin.logos.col.name',
            'categoryLabelKey' => 'admin.logos.col.link',
            'col3LabelKey' => 'admin.logos.col.order',
            'search' => $search,
            'rows' => $this->mapListRows($this->repository->paginate($status, $search, $page, self::PER_PAGE)),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'baseUrl' => '/admin/logos',
            'toast' => $this->requestInput->queryString($request, 'saved') === 'deleted'
                ? $this->translations->get('admin.logos.toast.deleted')
                : '',
        ]);

        return Response::html($html);
    }

    public function createForm(Request $request): Response
    {
        return Response::html($this->views->create($request)->render(
            'admin/publish/simple_editor',
            $this->viewBuilder->buildNew($this->viewBuilder->emptyInput(), []),
        ));
    }

    public function store(Request $request): Response
    {
        $input = $this->form->fromRequest($request);
        $logoExists = $input->logoMediaId === null || $this->media->find($input->logoMediaId) !== null;
        $errors = $this->form->validate($input, $logoExists);
        if ($errors !== []) {
            return $this->renderEditorError($request, $this->viewBuilder->buildNew($input, $errors));
        }
        $result = $this->manager->create($input);

        return new RedirectResponse('/admin/logos/' . $result['id'] . '?saved=' . $result['toast']);
    }

    /**
     * @param array<string, string> $params
     */
    public function editForm(Request $request, array $params): Response
    {
        $logo = $this->findLogoOrFail((string) ($params['id'] ?? ''));
        $confirmDelete = $this->requestInput->queryString($request, 'supprimer') === '1';
        $toast = $this->resolveToast($this->requestInput->queryString($request, 'saved'));
        $input = $this->viewBuilder->inputFromLogo($logo);

        return Response::html($this->views->create($request)->render(
            'admin/publish/simple_editor',
            $this->viewBuilder->buildEdit($logo, $input, $confirmDelete, [], $toast),
        ));
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $logo = $this->findLogoOrFail((string) ($params['id'] ?? ''));
        $input = $this->form->fromRequest($request, $logo);
        if ($input->action === 'delete') {
            return $this->handleDelete($logo);
        }
        $logoExists = $input->logoMediaId === null || $this->media->find($input->logoMediaId) !== null;
        $errors = $this->form->validate($input, $logoExists);
        if ($errors !== []) {
            return $this->renderEditorError($request, $this->viewBuilder->buildEdit($logo, $input, false, $errors));
        }
        try {
            $toastKey = $this->manager->update($logo, $input);
        } catch (ClientLogoConflictException) {
            return $this->renderEditorError(
                $request,
                $this->viewBuilder->buildEdit($logo, $input, false, [$this->translations->get('admin.publish.error.conflict')]),
                409,
            );
        }

        return new RedirectResponse('/admin/logos/' . $logo->id . '?saved=' . $toastKey);
    }

    private function handleDelete(ClientLogo $logo): Response
    {
        if ($this->currentAccount->account()?->role !== AccountRole::Admin) {
            throw new HttpException(403, 'Accès refusé.');
        }
        $this->manager->delete($logo);

        return new RedirectResponse('/admin/logos?saved=deleted');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderEditorError(Request $request, array $data, int $status = 422): Response
    {
        return Response::html($this->views->create($request)->render('admin/publish/simple_editor', $data), $status);
    }

    private function findLogoOrFail(string $id): ClientLogo
    {
        if (!ctype_digit($id) || (int) $id <= 0 || ($logo = $this->repository->findById((int) $id)) === null) {
            throw new HttpException(404, 'Logo introuvable.');
        }

        return $logo;
    }

    private function normalizeStatus(string $raw): string
    {
        return in_array($raw, ['visible', 'hidden'], true) ? $raw : '';
    }

    private function resolveToast(string $code): string
    {
        return match ($code) {
            'published' => $this->translations->get('admin.logos.toast.published'),
            'hidden' => $this->translations->get('admin.logos.toast.hidden'),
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
            $visible = (int) ($item['is_visible'] ?? 0) === 1;
            $name = (string) $item['name'];
            $rows[] = [
                'id' => (int) $item['id'], 'title' => $name, 'slugPath' => '',
                'subtitle' => (string) ($item['website_url'] ?? ''),
                'dateLabel' => (string) (int) ($item['sort_order'] ?? 0),
                'statusLabelKey' => $visible ? 'admin.logos.status.visible' : 'admin.logos.status.hidden',
                'statusTone' => $visible ? 'active' : 'default',
                'editUrl' => '/admin/logos/' . (int) $item['id'],
                'editAriaLabel' => $this->translations->get('admin.publish.edit') . ' ' . $name,
            ];
        }

        return $rows;
    }
}
