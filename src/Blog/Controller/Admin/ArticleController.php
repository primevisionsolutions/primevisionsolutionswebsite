<?php

declare(strict_types=1);

namespace App\Blog\Controller\Admin;

use App\Account\Contract\CurrentAccountInterface;
use App\Blog\Entity\Article;
use App\Blog\Enum\ArticleTopic;
use App\Blog\Form\ArticleForm;
use App\Blog\Repository\ArticleRepository;
use App\Blog\Service\ArticleConflictException;
use App\Blog\Service\ArticleManager;
use App\Core\Http\HttpException;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\AccountRole;
use App\Core\View\ViewFactory;
use App\Media\Contract\MediaStorageInterface;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;
use App\Team\Contract\TeamMemberProviderInterface;
use InvalidArgumentException;

/**
 * Gère la liste, la création, l'édition, la publication et la suppression des articles.
 */
final class ArticleController
{
    private const int PER_PAGE = 50;

    public function __construct(
        private readonly ArticleRepository $repository,
        private readonly ArticleForm $form,
        private readonly ArticleManager $manager,
        private readonly ArticleViewBuilder $viewBuilder,
        private readonly MediaStorageInterface $media,
        private readonly TeamMemberProviderInterface $teamMembers,
        private readonly CurrentAccountInterface $currentAccount,
        private readonly RequestInput $requestInput,
        private readonly ParisDate $parisDate,
        private readonly AdminTranslations $translations,
        private readonly ViewFactory $views,
    ) {
    }

    public function index(Request $request): Response
    {
        $status = $this->normalizeStatusFilter(trim($this->requestInput->queryString($request, 'status')));
        $search = trim($this->requestInput->queryString($request, 'q'));
        $total = $this->repository->countFiltered($status, '', $search);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($totalPages, max(1, $this->requestInput->queryInt($request, 'page', 1)));

        $html = $this->views->create($request)->render('admin/publish/list', [
            'title' => $this->translations->get('admin.articles.title'),
            'introKey' => 'admin.articles.intro',
            'activeRoute' => 'admin_articles_index',
            'newUrl' => '/admin/articles/nouveau',
            'newLabelKey' => 'admin.articles.new_button',
            'emptyLabelKey' => 'admin.articles.empty',
            'hasFilters' => ($status !== '' || $search !== ''),
            'statusFilter' => $status,
            'categoryLabelKey' => 'admin.articles.col.topic',
            'col3LabelKey' => 'admin.publish.col.date',
            'search' => $search,
            'rows' => $this->mapListRows($this->repository->paginate($status, '', $search, $page, self::PER_PAGE)),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'baseUrl' => '/admin/articles',
            'toast' => $this->requestInput->queryString($request, 'saved') === 'deleted'
                ? $this->translations->get('admin.articles.toast.deleted')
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
        $authorExists = $input->authorId === null || $this->teamMembers->exists($input->authorId);
        $errors = $this->form->validate($input, $this->repository->slugExists($input->slug), $coverExists, $authorExists);
        if ($errors !== []) {
            return $this->renderEditorError($request, $this->viewBuilder->buildNew($input, $errors));
        }

        try {
            $result = $this->manager->create($input);
        } catch (InvalidArgumentException $exception) {
            return $this->renderEditorError($request, $this->viewBuilder->buildNew($input, [$exception->getMessage()]));
        }

        return new RedirectResponse('/admin/articles/' . $result['id'] . '?saved=' . $result['toast']);
    }

    /**
     * @param array<string, string> $params
     */
    public function editForm(Request $request, array $params): Response
    {
        $article = $this->findArticleOrFail((string) ($params['id'] ?? ''));
        $locale = $this->form->resolveLocale($this->requestInput->queryString($request, 'lang'));
        $confirmDelete = $this->requestInput->queryString($request, 'supprimer') === '1';
        $toast = $this->resolveToast($this->requestInput->queryString($request, 'saved'));
        $input = $this->viewBuilder->inputFromArticle($article, $locale);

        $html = $this->views->create($request)->render(
            'admin/publish/editor',
            $this->viewBuilder->buildEdit($article, $input, $confirmDelete, [], $toast),
        );

        return Response::html($html);
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $article = $this->findArticleOrFail((string) ($params['id'] ?? ''));
        if ($this->requestInput->postString($request, 'action') === 'delete') {
            return $this->handleDelete($article);
        }

        $input = $this->form->fromRequest($request, $article);
        $slugTaken = $input->locale === 'fr' && $this->repository->slugExists($input->slug, $article->id);
        $coverExists = $input->coverMediaId === null || $this->media->find($input->coverMediaId) !== null;
        $authorExists = $input->authorId === null || $this->teamMembers->exists($input->authorId);
        $errors = $this->form->validate($input, $slugTaken, $coverExists, $authorExists);
        if ($errors !== []) {
            return $this->renderEditorError($request, $this->viewBuilder->buildEdit($article, $input, false, $errors));
        }

        try {
            $toast = $this->manager->update($article, $input);
        } catch (ArticleConflictException) {
            $message = $this->translations->get('admin.publish.error.conflict');

            return $this->renderEditorError($request, $this->viewBuilder->buildEdit($article, $input, false, [$message]), 409);
        } catch (InvalidArgumentException $exception) {
            return $this->renderEditorError($request, $this->viewBuilder->buildEdit($article, $input, false, [$exception->getMessage()]));
        }

        return new RedirectResponse('/admin/articles/' . $article->id . '?lang=' . $input->locale . '&saved=' . $toast);
    }

    private function handleDelete(Article $article): Response
    {
        if ($this->currentAccount->account()?->role !== AccountRole::Admin) {
            throw new HttpException(403, 'Suppression réservée aux administrateurs.');
        }

        $this->manager->delete($article);

        return new RedirectResponse('/admin/articles?saved=deleted');
    }

    /**
     * @param array<string, mixed> $data
     */
    private function renderEditorError(Request $request, array $data, int $status = 422): Response
    {
        return Response::html($this->views->create($request)->render('admin/publish/editor', $data), $status);
    }

    private function findArticleOrFail(string $id): Article
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'Article introuvable.');
        }
        $article = $this->repository->findById((int) $id);
        if ($article === null) {
            throw new HttpException(404, 'Article introuvable.');
        }

        return $article;
    }

    private function normalizeStatusFilter(string $status): string
    {
        return in_array($status, ['draft', 'scheduled', 'published'], true) ? $status : '';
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
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function mapListRows(array $rows): array
    {
        $noDate = $this->translations->get('admin.publish.no_date');
        $editWord = $this->translations->get('admin.publish.edit');
        $mapped = [];

        foreach ($rows as $row) {
            $status = PublicationStatus::tryFrom((string) $row['status']) ?? PublicationStatus::Draft;
            $topic = ArticleTopic::tryFrom((string) $row['topic']) ?? ArticleTopic::Web;
            $publishedAt = $row['published_at'] !== null ? (string) $row['published_at'] : null;
            $title = (string) $row['title'];

            $mapped[] = [
                'id' => (int) $row['id'],
                'title' => $title,
                'slugPath' => '/blog/' . (string) $row['slug'],
                'subtitle' => $this->translations->get($topic->labelKey()),
                'statusLabelKey' => $status->labelKey($publishedAt),
                'statusTone' => $status->badgeTone($publishedAt),
                'dateLabel' => $this->parisDate->toDateOnly($publishedAt, $noDate),
                'editUrl' => '/admin/articles/' . (int) $row['id'],
                'editAriaLabel' => $editWord . ' ' . $title,
            ];
        }

        return $mapped;
    }
}
