<?php

declare(strict_types=1);

namespace App\Content\Controller\Admin;

use App\Content\Form\ContentSectionForm;
use App\Content\Form\FieldFormMapper;
use App\Content\Repository\ContentValueRepository;
use App\Content\Schema\LocalePackLoader;
use App\Content\Schema\PageDefinition;
use App\Content\Schema\SchemaLoader;
use App\Content\Service\ContentWriter;
use App\Core\Http\HttpException;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\View\ViewFactory;
use App\Localization\Contract\LocaleProviderInterface;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use InvalidArgumentException;

/**
 * Affiche la liste « Textes et prix » et génère les formulaires d'édition depuis les schémas PHP.
 */
final class ContentController
{
    public function __construct(
        private readonly SchemaLoader $schemas,
        private readonly ContentValueRepository $repository,
        private readonly ContentWriter $writer,
        private readonly ContentSectionForm $sectionForm,
        private readonly FieldFormMapper $mapper,
        private readonly LocaleProviderInterface $locales,
        private readonly RequestInput $requestInput,
        private readonly AdminTranslations $translations,
        private readonly ViewFactory $views,
        private readonly ?LocalePackLoader $localePacks = null,
    ) {
    }

    public function index(Request $request): Response
    {
        $search = trim($this->requestInput->queryString($request, 'q'));
        $needle = mb_strtolower($search);
        $localeLabels = implode(', ', array_map(static fn ($l): string => strtoupper($l->code), $this->locales->all()));

        $rows = [];
        foreach ($this->orderedPages() as $page) {
            if ($needle !== '' && !str_contains(mb_strtolower($page->label), $needle) && !str_contains(mb_strtolower($page->url), $needle)) {
                continue;
            }
            $fieldCount = 0;
            foreach ($page->sections as $section) {
                $fieldCount += count($section->fields);
            }
            $rows[] = [
                'code' => $page->page,
                'label' => $page->label,
                'url' => $page->url,
                'summary' => $this->translations->get('admin.content.summary', ['sections' => count($page->sections), 'fields' => $fieldCount]),
                'locales' => $localeLabels,
                'editUrl' => '/admin/textes/' . $page->page,
            ];
        }

        return Response::html($this->views->create($request)->render('admin/content/index', [
            'activeRoute' => 'admin_content_index',
            'search' => $search,
            'rows' => $rows,
        ]));
    }

    /**
     * @param array<string, string> $params
     */
    public function edit(Request $request, array $params): Response
    {
        $page = $this->findPageOrFail((string) ($params['page'] ?? ''));
        $locale = $this->resolveQueryLocale($this->requestInput->queryString($request, 'lang'));
        $toast = $this->resolveToast($this->requestInput->queryString($request, 'saved'));

        return Response::html($this->renderEdit($request, $page, $locale, [], '', [], $toast));
    }

    /**
     * @param array<string, string> $params
     */
    public function update(Request $request, array $params): Response
    {
        $page = $this->findPageOrFail((string) ($params['page'] ?? ''));
        $rawLocale = strtolower(trim($this->requestInput->postString($request, 'locale')));
        if ($rawLocale === '' || !$this->locales->exists($rawLocale)) {
            throw new HttpException(400, 'Langue inconnue.');
        }

        $sectionCode = trim($this->requestInput->postString($request, 'section'));
        $section = $page->sections[$sectionCode] ?? null;
        if ($section === null) {
            throw new HttpException(400, 'Section inconnue.');
        }

        $input = $this->sectionForm->fromRequest($request, $page->page, $section, $rawLocale);
        if ($input->resetFieldCode !== null) {
            $field = $section->fields[$input->resetFieldCode] ?? null;
            if ($field === null) {
                throw new HttpException(400, 'Champ inconnu.');
            }
            $this->writer->resetField($field->key, $rawLocale);

            return new RedirectResponse('/admin/textes/' . $page->page . '?lang=' . $rawLocale . '&saved=reset');
        }

        $errors = $this->sectionForm->validate($section, $input->values);
        if ($errors !== []) {
            return Response::html($this->renderEdit($request, $page, $rawLocale, $errors, $sectionCode, $input->values), 422);
        }

        try {
            $this->writer->saveSection($page->page, $sectionCode, $rawLocale, $input->values);
        } catch (InvalidArgumentException $e) {
            return Response::html($this->renderEdit($request, $page, $rawLocale, [$e->getMessage()], $sectionCode, $input->values), 422);
        }

        return new RedirectResponse('/admin/textes/' . $page->page . '?lang=' . $rawLocale . '&saved=saved');
    }

    /**
     * @param list<string> $errors
     * @param array<string, mixed> $submittedValues
     */
    private function renderEdit(
        Request $request,
        PageDefinition $page,
        string $locale,
        array $errors,
        string $errorSection,
        array $submittedValues,
        string $toast = '',
    ): string {
        $defaultLocale = strtolower($this->locales->default()->code);

        return $this->views->create($request)->render('admin/content/edit', [
            'activeRoute' => 'admin_content_index',
            'page' => $page,
            'locale' => $locale,
            'defaultLocale' => $defaultLocale,
            'isDefaultLocale' => $locale === $defaultLocale,
            'locales' => $this->locales->all(),
            'stored' => $this->repository->findByPage($page->page),
            'localePack' => $this->localePacks !== null ? $this->localePacks->loadPage($locale, $page->page) : [],
            'mapper' => $this->mapper,
            'errors' => $errors,
            'errorSection' => $errorSection,
            'submittedValues' => $submittedValues,
            'toast' => $toast,
        ]);
    }

    /**
     * @return list<PageDefinition>
     */
    private function orderedPages(): array
    {
        $withUrl = [];
        $system = [];
        foreach ($this->schemas->loadAll() as $page) {
            if ($page->url !== '') {
                $withUrl[] = $page;
            } else {
                $system[] = $page;
            }
        }

        return array_merge($withUrl, $system);
    }

    private function findPageOrFail(string $code): PageDefinition
    {
        if (!$this->schemas->hasPage($code)) {
            throw new HttpException(404, 'Page de textes introuvable.');
        }

        return $this->schemas->loadPage($code);
    }

    private function resolveQueryLocale(string $raw): string
    {
        $code = strtolower(trim($raw));
        if ($code !== '' && $this->locales->exists($code)) {
            return $code;
        }

        return strtolower($this->locales->default()->code);
    }

    private function resolveToast(string $code): string
    {
        return match ($code) {
            'saved' => $this->translations->get('admin.publish.toast.saved'),
            'reset' => $this->translations->get('admin.content.toast.reset'),
            default => '',
        };
    }
}
