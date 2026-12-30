<?php

declare(strict_types=1);

namespace App\Localization\Controller\Admin;

use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Localization\Entity\Locale;
use App\Localization\Form\LocaleForm;
use App\Localization\Repository\LocaleRepository;
use App\Localization\Service\LocaleManager;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;

/**
 * Gère l'écran « Langues » du tableau de bord (liste, ajout, édition, visibilité et indexation).
 */
final class LocaleController
{
    public function __construct(
        private readonly LocaleRepository $repository,
        private readonly LocaleManager $manager,
        private readonly LocaleForm $form,
        private readonly ViewFactory $views,
        private readonly Session $session,
        private readonly RequestInput $input,
        private readonly AdminTranslations $translations,
    ) {
    }

    public function index(Request $request): Response
    {
        $search = trim($this->input->queryString($request, 'q'));
        $statusFilter = trim($this->input->queryString($request, 'status'));
        $needle = mb_strtolower($search, 'UTF-8');
        $rows = [];

        foreach ($this->repository->findAll() as $locale) {
            if ($statusFilter === 'active' && !$locale->isActive) {
                continue;
            }
            if ($statusFilter === 'hidden' && $locale->isActive) {
                continue;
            }
            $haystack = mb_strtolower($locale->label . ' ' . $locale->code, 'UTF-8');
            if ($needle !== '' && !str_contains($haystack, $needle)) {
                continue;
            }
            $rows[] = $locale;
        }

        $html = $this->views->create($request)->render('admin/locale/index', [
            'rows' => $rows,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'activeRoute' => 'admin_locales_index',
            'toast' => $this->consumeToast(),
        ]);

        return Response::html($html);
    }

    public function createForm(Request $request): Response
    {
        return $this->renderEditor($request, null, [
            'code' => '',
            'label' => '',
            'is_active' => false,
            'is_indexable' => false,
            'position' => '10',
        ], [], '');
    }

    public function create(Request $request): Response
    {
        $parsed = $this->form->parseAndValidate($request);
        if ($parsed['errors'] !== []) {
            return $this->renderEditor($request, null, $parsed['raw'], $parsed['errors'], '', 422);
        }

        $data = $parsed['data'];
        $result = $this->manager->create($data['code'], $data['label'], $data['isActive'], $data['isIndexable'], $data['position']);
        if (!$result['ok']) {
            return $this->renderEditor($request, null, $parsed['raw'], [$this->translations->get((string) $result['error'])], '', 422);
        }

        $this->session->flash('admin_toast', 'admin.locales.toast.created');

        return new RedirectResponse('/admin/langues/' . $data['code']);
    }

    /** @param array<string, string> $params */
    public function edit(Request $request, array $params): Response
    {
        $locale = $this->repository->findByCode((string) ($params['code'] ?? ''));
        if ($locale === null) {
            return Response::html('Langue introuvable.', 404);
        }

        return $this->renderEditor($request, $locale, [
            'code' => $locale->code,
            'label' => $locale->label,
            'is_active' => $locale->isActive,
            'is_indexable' => $locale->isIndexable,
            'position' => (string) $locale->position,
        ], [], $this->consumeToast());
    }

    /** @param array<string, string> $params */
    public function update(Request $request, array $params): Response
    {
        $locale = $this->repository->findByCode((string) ($params['code'] ?? ''));
        if ($locale === null) {
            return Response::html('Langue introuvable.', 404);
        }

        $action = $this->input->postString($request, 'action');
        if ($action === 'show' || $action === 'hide') {
            return $this->handleToggle($locale, $action === 'show');
        }

        $parsed = $this->form->parseAndValidate($request, $locale->code, $locale->isDefault);
        if ($parsed['errors'] !== []) {
            return $this->renderEditor($request, $locale, $parsed['raw'], $parsed['errors'], '', 422);
        }

        $data = $parsed['data'];
        $result = $this->manager->update($locale, $data['label'], $data['isActive'], $data['isIndexable'], $data['position']);
        if (!$result['ok']) {
            return $this->renderEditor($request, $locale, $parsed['raw'], [$this->translations->get((string) $result['error'])], '', 422);
        }

        $this->session->flash('admin_toast', 'admin.publish.toast.saved');

        return new RedirectResponse('/admin/langues/' . $locale->code);
    }

    private function handleToggle(Locale $locale, bool $show): Response
    {
        $result = $this->manager->setActive($locale, $show);
        $toast = !$result['ok'] ? (string) $result['error'] : ($show ? 'admin.locales.toast.shown' : 'admin.locales.toast.hidden');
        $this->session->flash('admin_toast', $toast);

        return new RedirectResponse('/admin/langues/' . $locale->code);
    }

    /**
     * @param array<string, mixed> $values
     * @param list<string> $errors
     */
    private function renderEditor(
        Request $request,
        ?Locale $locale,
        array $values,
        array $errors,
        string $toast,
        int $status = 200,
    ): Response {
        $html = $this->views->create($request)->render('admin/locale/edit', [
            'locale' => $locale,
            'values' => $values,
            'errors' => $errors,
            'activeRoute' => 'admin_locales_index',
            'toast' => $toast,
        ]);

        return Response::html($html, $status);
    }

    private function consumeToast(): string
    {
        $key = $this->session->consumeFlash('admin_toast');

        return is_string($key) && $key !== '' ? $this->translations->get($key) : '';
    }
}
