<?php

declare(strict_types=1);

namespace App\Page\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Content\Contract\ContentSchemaProviderInterface;
use App\Core\Http\HttpException;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\AccountRole;
use App\Core\View\ViewFactory;
use App\Page\Entity\CustomPage;
use App\Page\Enum\MainPage;
use App\Page\Form\CustomPageForm;
use App\Page\Repository\CustomPageRepository;
use App\Page\Service\CustomPageConflictException;
use App\Page\Service\CustomPageManager;
use App\Page\Service\ReservedPageSlugs;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use InvalidArgumentException;

/**
 * Gère la liste combinée (8 pages principales + pages ajoutées) et l'édition des pages ajoutées.
 */
final class CustomPageController
{
    private const int PER_PAGE = 50;

    public function __construct(
        private readonly CustomPageRepository $repository,
        private readonly CustomPageForm $form,
        private readonly CustomPageManager $manager,
        private readonly CustomPageViewBuilder $viewBuilder,
        private readonly ReservedPageSlugs $reservedSlugs,
        private readonly ContentSchemaProviderInterface $contentSchemas,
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
        $filtered = $this->filterRows($this->buildAllRows(), $status, $search);
        $total = count($filtered);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($totalPages, max(1, $this->requestInput->queryInt($request, 'page', 1)));

        $html = $this->views->create($request)->render('admin/publish/list', [
            'title' => $this->translations->get('admin.pages.title'), 'introKey' => 'admin.pages.intro',
            'activeRoute' => 'admin_pages_index', 'newUrl' => '/admin/pages/nouveau',
            'newLabelKey' => 'admin.pages.new_button', 'emptyLabelKey' => 'admin.pages.empty',
            'hasFilters' => ($status !== '' || $search !== ''), 'statusFilter' => $status,
            'categoryLabelKey' => 'admin.pages.col.address', 'col3LabelKey' => 'admin.pages.col.type',
            'search' => $search, 'rows' => array_slice($filtered, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            'total' => $total, 'page' => $page, 'totalPages' => $totalPages, 'baseUrl' => '/admin/pages',
            'toast' => $this->requestInput->queryString($request, 'saved') === 'deleted' ? $this->translations->get('admin.pages.toast.deleted') : '',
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

        return new RedirectResponse('/admin/pages/' . $result['id'] . '?saved=' . $result['toast']);
    }

    /**
     * @param array<string, string> $params
     */
    public function editForm(Request $request, array $params): Response
    {
        $page = $this->findPageOrFail((string) ($params['id'] ?? ''));
        $locale = $this->form->resolveLocale($this->requestInput->queryString($request, 'lang'));
        $confirmDelete = $this->requestInput->queryString($request, 'supprimer') === '1';
        $toast = $this->resolveToast($this->requestInput->queryString($request, 'saved'));
        $input = $this->viewBuilder->inputFromPage($page, $locale);

        return Response::html($this->views->create($request)->render(
            'admin/publish/editor',
            $this->viewBuilder->buildEdit($page, $input, $confirmDelete, [], $toast),
        ));
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $page = $this->findPageOrFail((string) ($params['id'] ?? ''));
        $input = $this->form->fromRequest($request, $page);
        if ($input->action === 'delete') {
            return $this->handleDelete($page);
        }
        $slugExists = $input->locale === 'fr' && $this->repository->slugExists($input->slug, $page->id);
        $errors = $this->form->validate($input, $slugExists);
        if ($errors !== []) {
            return $this->renderEditorError($request, $this->viewBuilder->buildEdit($page, $input, false, $errors));
        }
        try {
            $toastKey = $this->manager->update($page, $input);
        } catch (CustomPageConflictException) {
            return $this->renderEditorError(
                $request,
                $this->viewBuilder->buildEdit($page, $input, false, [$this->translations->get('admin.publish.error.conflict')]),
                409,
            );
        } catch (InvalidArgumentException $exception) {
            return $this->renderEditorError($request, $this->viewBuilder->buildEdit($page, $input, false, [$exception->getMessage()]));
        }

        return new RedirectResponse('/admin/pages/' . $page->id . '?lang=' . $input->locale . '&saved=' . $toastKey);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildAllRows(): array
    {
        $rows = [];
        $hasContentRoute = $this->reservedSlugs->hasRoute('admin_content_edit');
        $mainType = $this->translations->get('admin.pages.type.main');
        foreach (MainPage::cases() as $main) {
            $pageCode = $main->contentPageCode();
            $editUrl = ($hasContentRoute && $this->contentSchemas->hasPage($pageCode)) ? '/admin/textes/' . $pageCode : null;
            $rows[] = [
                'id' => null, 'title' => $main->title(), 'slugPath' => $main->path(),
                'subtitle' => $main->path(), 'dateLabel' => $mainType,
                'statusKey' => 'published', 'statusLabelKey' => 'admin.publish.status.published',
                'statusTone' => 'active', 'editUrl' => $editUrl,
                'editAriaLabel' => $this->translations->get('admin.publish.edit') . ' ' . $main->title(),
            ];
        }
        $customType = $this->translations->get('admin.pages.type.custom');
        foreach ($this->repository->findAllWithFrenchTitle() as $item) {
            $status = PublicationStatus::tryFrom((string) $item['status']) ?? PublicationStatus::Draft;
            $publishedAt = $item['published_at'] !== null ? (string) $item['published_at'] : null;
            $title = (string) ($item['title'] ?? $item['slug']);
            $rows[] = [
                'id' => (int) $item['id'], 'title' => $title,
                'slugPath' => '/' . (string) $item['slug'], 'subtitle' => '/' . (string) $item['slug'],
                'dateLabel' => $customType, 'statusKey' => $status->displayState($publishedAt),
                'statusLabelKey' => $status->labelKey($publishedAt), 'statusTone' => $status->badgeTone($publishedAt),
                'editUrl' => '/admin/pages/' . (int) $item['id'],
                'editAriaLabel' => $this->translations->get('admin.publish.edit') . ' ' . $title,
            ];
        }

        return $rows;
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function filterRows(array $rows, string $status, string $search): array
    {
        $needle = mb_strtolower($search);

        return array_values(array_filter($rows, static function (array $row) use ($status, $needle): bool {
            if ($status !== '' && $row['statusKey'] !== $status) {
                return false;
            }
            if ($needle === '') {
                return true;
            }

            return str_contains(mb_strtolower((string) $row['title']), $needle)
                || str_contains(mb_strtolower((string) $row['slugPath']), $needle);
        }));
    }

    private function handleDelete(CustomPage $page): Response
    {
        if ($this->currentAccount->account()?->role !== AccountRole::Admin) {
            throw new HttpException(403, 'Accès refusé.');
        }
        $this->manager->delete($page);

        return new RedirectResponse('/admin/pages?saved=deleted');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderEditorError(Request $request, array $data, int $status = 422): Response
    {
        return Response::html($this->views->create($request)->render('admin/publish/editor', $data), $status);
    }

    private function findPageOrFail(string $id): CustomPage
    {
        if (!ctype_digit($id) || (int) $id <= 0 || ($page = $this->repository->findById((int) $id)) === null) {
            throw new HttpException(404, 'Page introuvable.');
        }

        return $page;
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
}
