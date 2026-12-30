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
use App\Core\View\View;
use App\Shared\Enum\PublicationStatus;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\ParisDate;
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
        private readonly CurrentAccountInterface $currentAccount,
        private readonly RequestInput $requestInput,
        private readonly ParisDate $parisDate,
        private readonly AdminTranslations $translations,
        private readonly View $view,
    ) {
    }

    public function index(Request $request): Response
    {
        $status = $this->normalizeStatusFilter(trim($this->requestInput->queryString($request, 'status')));
        $topic = ArticleTopic::tryFrom(trim($this->requestInput->queryString($request, 'topic')))?->value ?? '';
        $search = trim($this->requestInput->queryString($request, 'q'));
        $total = $this->repository->countFiltered($status, $topic, $search);
        $totalPages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($totalPages, max(1, $this->requestInput->queryInt($request, 'page', 1)));

        $rows = $this->mapListRows($this->repository->paginate($status, $topic, $search, $page, self::PER_PAGE));
        $toastKey = $this->requestInput->queryString($request, 'saved');

        return Response::html($this->view->render('admin/publish/list.html.php', [
            'title' => $this->translations->get('admin.articles.title'),
            'activeRoute' => 'admin_articles_index',
            'newUrl' => '/admin/articles/nouveau',
            'newLabelKey' => 'admin.articles.new_button',
            'emptyLabelKey' => 'admin.articles.empty',
            'searchPlaceholderKey' => 'admin.articles.search_placeholder',
            'statusFilter' => $status,
            'categoryFilter' => $topic,
            'categoryLabelKey' => 'admin.articles.field.topic',
            'categoryOptions' => $this->topicOptions(),
            'categoryName' => 'topic',
            'search' => $search,
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'baseUrl' => '/admin/articles',
            'toast' => $toastKey === 'deleted' ? $this->translations->get('admin.articles.toast.deleted') : '',
        ]));
    }

    public function createForm(): Response
    {
        $data = $this->viewBuilder->buildNew($this->viewBuilder->emptyInput('fr'), []);

        return Response::html($this->view->render('admin/publish/editor.html.php', $data));
    }

    public function store(Request $request): Response
    {
        $input = $this->form->fromRequest($request);
        $errors = $this->form->validate($input, $this->repository->slugExists($input->slug));
        if ($errors !== []) {
            return $this->renderEditorError($this->viewBuilder->buildNew($input, $errors));
        }

        try {
            $id = $this->manager->create($input);
        } catch (InvalidArgumentException $exception) {
            return $this->renderEditorError($this->viewBuilder->buildNew($input, [$exception->getMessage()]));
        }

        return new RedirectResponse('/admin/articles/' . $id . '?saved=created');
    }

    public function editForm(Request $request, string $id): Response
    {
        $article = $this->findArticleOrFail($id);
        $locale = $this->form->resolveLocale($this->requestInput->queryString($request, 'lang'));
        $confirmDelete = $this->requestInput->queryString($request, 'supprimer') === '1';
        $toast = $this->resolveToast($this->requestInput->queryString($request, 'saved'));
        $input = $this->viewBuilder->inputFromArticle($article, $locale);

        return Response::html($this->view->render(
            'admin/publish/editor.html.php',
            $this->viewBuilder->buildEdit($article, $input, $confirmDelete, [], $toast),
        ));
    }

    public function update(Request $request, string $id): Response
    {
        $article = $this->findArticleOrFail($id);
        $action = $this->requestInput->postString($request, 'action');
        if ($action === 'delete') {
            return $this->handleDelete($article);
        }

        $input = $this->form->fromRequest($request, $article);
        $slugTaken = $input->locale === 'fr' && $this->repository->slugExists($input->slug, $article->id);
        $errors = $this->form->validate($input, $slugTaken);
        if ($errors !== []) {
            return $this->renderEditorError($this->viewBuilder->buildEdit($article, $input, false, $errors));
        }

        try {
            $this->manager->update($article, $input);
        } catch (ArticleConflictException) {
            $message = $this->translations->get('admin.publish.error.conflict');

            return $this->renderEditorError($this->viewBuilder->buildEdit($article, $input, false, [$message]), 409);
        } catch (InvalidArgumentException $exception) {
            return $this->renderEditorError($this->viewBuilder->buildEdit($article, $input, false, [$exception->getMessage()]));
        }

        $saved = match ($input->action) {
            'publish' => 'published',
            'unpublish' => 'unpublished',
            default => 'saved',
        };

        return new RedirectResponse('/admin/articles/' . $article->id . '?lang=' . $input->locale . '&saved=' . $saved);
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
    private function renderEditorError(array $data, int $status = 422): Response
    {
        return Response::html($this->view->render('admin/publish/editor.html.php', $data), $status);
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
            'created' => $this->translations->get('admin.articles.toast.created'),
            'published' => $this->translations->get('admin.articles.toast.published'),
            'unpublished' => $this->translations->get('admin.articles.toast.unpublished'),
            'saved' => $this->translations->get('admin.articles.toast.saved'),
            default => '',
        };
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function mapListRows(array $rows): array
    {
        $today = $this->translations->get('admin.accounts.today');
        $yesterday = $this->translations->get('admin.date.yesterday');
        $mapped = [];

        foreach ($rows as $row) {
            $status = PublicationStatus::tryFrom((string) $row['status']) ?? PublicationStatus::Draft;
            $topic = ArticleTopic::tryFrom((string) $row['topic']) ?? ArticleTopic::Web;
            $publishedAt = $row['published_at'] !== null ? (string) $row['published_at'] : null;
            $dateRef = $publishedAt ?? (string) $row['updated_at'];

            $mapped[] = [
                'id' => (int) $row['id'],
                'title' => (string) $row['title'],
                'subtitle' => $this->translations->get($topic->labelKey()),
                'statusLabelKey' => $status->labelKey($publishedAt),
                'statusTone' => $status->badgeTone($publishedAt),
                'dateLabel' => $this->parisDate->toShort($dateRef, $today, $yesterday),
                'editUrl' => '/admin/articles/' . (int) $row['id'],
            ];
        }

        return $mapped;
    }

    /**
     * @return list<array{value: string, labelKey: string}>
     */
    private function topicOptions(): array
    {
        return array_map(
            static fn (ArticleTopic $topic): array => ['value' => $topic->value, 'labelKey' => $topic->labelKey()],
            ArticleTopic::cases(),
        );
    }
}
