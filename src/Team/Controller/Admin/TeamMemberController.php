<?php

declare(strict_types=1);

namespace App\Team\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Core\Http\HttpException;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\AccountRole;
use App\Core\View\ViewFactory;
use App\Media\Contract\MediaStorageInterface;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use App\Team\Entity\TeamMember;
use App\Team\Form\TeamMemberForm;
use App\Team\Repository\TeamMemberRepository;
use App\Team\Service\TeamMemberConflictException;
use App\Team\Service\TeamMemberManager;
use InvalidArgumentException;

/**
 * Gère la liste, la création, l'édition, la visibilité et la suppression des fiches équipe.
 */
final class TeamMemberController
{
    private const int PER_PAGE = 50;

    public function __construct(
        private readonly TeamMemberRepository $repository,
        private readonly TeamMemberForm $form,
        private readonly TeamMemberManager $manager,
        private readonly TeamMemberViewBuilder $viewBuilder,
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
            'title' => $this->translations->get('admin.team.title'),
            'introKey' => 'admin.team.intro',
            'activeRoute' => 'admin_team_index',
            'newUrl' => '/admin/equipe/nouveau',
            'newLabelKey' => 'admin.team.new_button',
            'emptyLabelKey' => 'admin.team.empty',
            'hasFilters' => ($status !== '' || $search !== ''),
            'statusFilter' => $status,
            'statusFilterMode' => 'visibility',
            'col1LabelKey' => 'admin.team.col.name',
            'categoryLabelKey' => 'admin.team.col.role',
            'col3LabelKey' => 'admin.team.col.articles',
            'search' => $search,
            'rows' => $this->mapListRows($this->repository->paginate($status, $search, $page, self::PER_PAGE)),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'baseUrl' => '/admin/equipe',
            'toast' => $this->requestInput->queryString($request, 'saved') === 'deleted'
                ? $this->translations->get('admin.team.toast.deleted')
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
        $photoExists = $input->photoMediaId === null || $this->media->find($input->photoMediaId) !== null;
        $errors = $this->form->validate($input, $this->repository->slugExists($input->slug), $photoExists);
        if ($errors !== []) {
            return $this->renderEditorError($request, $this->viewBuilder->buildNew($input, $errors));
        }
        try {
            $result = $this->manager->create($input);
        } catch (InvalidArgumentException $exception) {
            return $this->renderEditorError($request, $this->viewBuilder->buildNew($input, [$exception->getMessage()]));
        }

        return new RedirectResponse('/admin/equipe/' . $result['id'] . '?saved=' . $result['toast']);
    }

    /**
     * @param array<string, string> $params
     */
    public function editForm(Request $request, array $params): Response
    {
        $member = $this->findMemberOrFail((string) ($params['id'] ?? ''));
        $locale = $this->form->resolveLocale($this->requestInput->queryString($request, 'lang'));
        $confirmDelete = $this->requestInput->queryString($request, 'supprimer') === '1';
        $toast = $this->resolveToast($this->requestInput->queryString($request, 'saved'));
        $input = $this->viewBuilder->inputFromMember($member, $locale);

        return Response::html($this->views->create($request)->render(
            'admin/publish/simple_editor',
            $this->viewBuilder->buildEdit($member, $input, $confirmDelete, [], $toast),
        ));
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $member = $this->findMemberOrFail((string) ($params['id'] ?? ''));
        $input = $this->form->fromRequest($request, $member);
        if ($input->action === 'delete') {
            return $this->handleDelete($member);
        }
        $slugExists = $input->locale === 'fr' && $this->repository->slugExists($input->slug, $member->id);
        $photoExists = $input->photoMediaId === null || $this->media->find($input->photoMediaId) !== null;
        $errors = $this->form->validate($input, $slugExists, $photoExists);
        if ($errors !== []) {
            return $this->renderEditorError($request, $this->viewBuilder->buildEdit($member, $input, false, $errors));
        }
        try {
            $toastKey = $this->manager->update($member, $input);
        } catch (TeamMemberConflictException) {
            return $this->renderEditorError(
                $request,
                $this->viewBuilder->buildEdit($member, $input, false, [$this->translations->get('admin.publish.error.conflict')]),
                409,
            );
        } catch (InvalidArgumentException $exception) {
            return $this->renderEditorError($request, $this->viewBuilder->buildEdit($member, $input, false, [$exception->getMessage()]));
        }

        return new RedirectResponse('/admin/equipe/' . $member->id . '?lang=' . $input->locale . '&saved=' . $toastKey);
    }

    private function handleDelete(TeamMember $member): Response
    {
        if ($this->currentAccount->account()?->role !== AccountRole::Admin) {
            throw new HttpException(403, 'Accès refusé.');
        }
        $this->manager->delete($member);

        return new RedirectResponse('/admin/equipe?saved=deleted');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderEditorError(Request $request, array $data, int $status = 422): Response
    {
        return Response::html($this->views->create($request)->render('admin/publish/simple_editor', $data), $status);
    }

    private function findMemberOrFail(string $id): TeamMember
    {
        if (!ctype_digit($id) || (int) $id <= 0 || ($member = $this->repository->findById((int) $id)) === null) {
            throw new HttpException(404, 'Fiche introuvable.');
        }

        return $member;
    }

    private function normalizeStatus(string $raw): string
    {
        return in_array($raw, ['visible', 'hidden'], true) ? $raw : '';
    }

    private function resolveToast(string $code): string
    {
        return match ($code) {
            'published' => $this->translations->get('admin.team.toast.published'),
            'hidden' => $this->translations->get('admin.team.toast.hidden'),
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
            $name = (string) $item['full_name'];
            $rows[] = [
                'id' => (int) $item['id'], 'title' => $name,
                'slugPath' => '/equipe/' . (string) $item['slug'],
                'subtitle' => (string) ($item['role_title'] ?? ''),
                'dateLabel' => (string) (int) ($item['article_count'] ?? 0),
                'statusLabelKey' => $visible ? 'admin.team.status.visible' : 'admin.team.status.hidden',
                'statusTone' => $visible ? 'active' : 'default',
                'editUrl' => '/admin/equipe/' . (int) $item['id'],
                'editAriaLabel' => $this->translations->get('admin.publish.edit') . ' ' . $name,
            ];
        }

        return $rows;
    }
}
