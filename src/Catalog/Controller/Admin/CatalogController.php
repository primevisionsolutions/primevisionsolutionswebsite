<?php

declare(strict_types=1);

namespace App\Catalog\Controller\Admin;

use App\Catalog\Entity\Service;
use App\Catalog\Entity\ServicePlan;
use App\Catalog\Form\PlanForm;
use App\Catalog\Repository\ServiceRepository;
use App\Catalog\Service\CatalogManager;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use App\Core\View\ViewFactory;
use App\Localization\Contract\LocaleProviderInterface;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;

/**
 * Gère l'écran « Services et tarifs » du tableau de bord (liste des services et édition des formules).
 */
final class CatalogController
{
    public function __construct(
        private readonly ServiceRepository $repository,
        private readonly CatalogManager $manager,
        private readonly PlanForm $form,
        private readonly LocaleProviderInterface $locales,
        private readonly ViewFactory $views,
        private readonly Session $session,
        private readonly RequestInput $input,
        private readonly AdminTranslations $translations,
    ) {
    }

    public function index(Request $request): Response
    {
        $search = trim($this->input->queryString($request, 'q'));
        $needle = mb_strtolower($search, 'UTF-8');
        $rows = [];

        foreach ($this->repository->findAll() as $service) {
            $label = $this->serviceLabel($service->code);
            $priceText = $this->startingPriceLabel($service->code);
            $pageUrl = '/' . $service->slug;
            $haystack = mb_strtolower($label . ' ' . $priceText . ' ' . $pageUrl, 'UTF-8');
            if ($needle !== '' && !str_contains($haystack, $needle)) {
                continue;
            }
            $rows[] = [
                'code' => $service->code,
                'label' => $label,
                'priceText' => $priceText,
                'url' => $pageUrl,
                'editUrl' => '/admin/services/' . $service->code,
            ];
        }

        $html = $this->views->create($request)->render('admin/catalog/index', [
            'rows' => $rows,
            'search' => $search,
            'activeRoute' => 'admin_catalog_index',
            'toast' => $this->consumeToast(),
        ]);

        return Response::html($html);
    }

    /** @param array<string, string> $params */
    public function edit(Request $request, array $params): Response
    {
        $service = $this->repository->findByCode((string) ($params['code'] ?? ''));
        if ($service === null) {
            return Response::html('Service introuvable.', 404);
        }

        $locale = $this->resolveLocale($this->input->queryString($request, 'lang'));
        if ($locale === null) {
            return Response::html('Langue invalide.', 400);
        }

        $plans = $this->repository->findPlansByServiceId($service->id);

        return $this->renderEditor(
            $request,
            $service,
            $plans,
            $locale,
            $this->buildPlanRows($plans, $locale, null),
            [],
            $this->manager->simulatorWarnings($service->code, $plans),
            $this->consumeToast(),
        );
    }

    /** @param array<string, string> $params */
    public function update(Request $request, array $params): Response
    {
        $service = $this->repository->findByCode((string) ($params['code'] ?? ''));
        if ($service === null) {
            return Response::html('Service introuvable.', 404);
        }

        $locale = $this->resolveLocale($this->input->postString($request, 'locale'));
        if ($locale === null) {
            return Response::html('Langue invalide.', 400);
        }

        $plans = $this->repository->findPlansByServiceId($service->id);
        $parsed = $this->form->parseAndValidate($request, $plans, $locale);
        if ($parsed['errors'] !== []) {
            return $this->renderEditor(
                $request,
                $service,
                $plans,
                $locale,
                $this->buildPlanRows($plans, $locale, $parsed['raw']),
                $parsed['errors'],
                $this->manager->simulatorWarnings($service->code, $plans),
                '',
                422,
            );
        }

        $this->manager->savePlans($service, $plans, $locale, $parsed['inputs']);
        $this->session->flash('admin_toast', 'admin.publish.toast.saved');
        $suffix = $locale !== 'fr' ? '?lang=' . rawurlencode($locale) : '';

        return new RedirectResponse('/admin/services/' . $service->code . $suffix);
    }

    /**
     * @param list<ServicePlan> $plans
     * @param list<array<string, mixed>> $planRows
     * @param list<string> $errors
     * @param list<string> $warnings
     */
    private function renderEditor(
        Request $request,
        Service $service,
        array $plans,
        string $locale,
        array $planRows,
        array $errors,
        array $warnings,
        string $toast,
        int $status = 200,
    ): Response {
        $html = $this->views->create($request)->render('admin/catalog/edit', [
            'service' => $service,
            'serviceLabel' => $this->serviceLabel($service->code),
            'startingPriceLabel' => $this->startingPriceLabel($service->code),
            'locale' => $locale,
            'locales' => $this->locales->all(),
            'plans' => $planRows,
            'errors' => $errors,
            'warnings' => $warnings,
            'activeRoute' => 'admin_catalog_index',
            'toast' => $toast,
            'isMonthlyService' => $plans !== [] && $plans[0]->isMonthly,
        ]);

        return Response::html($html, $status);
    }

    /**
     * @param list<ServicePlan> $plans
     * @param array<string, array<string, mixed>>|null $override
     * @return list<array<string, mixed>>
     */
    private function buildPlanRows(array $plans, string $locale, ?array $override): array
    {
        $rows = [];
        foreach ($plans as $plan) {
            $tr = $this->repository->findPlanTranslation($plan->id, $locale);
            $frTr = $locale !== 'fr' ? $this->repository->findPlanTranslation($plan->id, 'fr') : $tr;
            $raw = $override[$plan->code] ?? null;
            $rows[] = [
                'code' => $plan->code,
                'isMonthly' => $plan->isMonthly,
                'price' => is_array($raw) ? (string) ($raw['price'] ?? $plan->price) : (string) $plan->price,
                'isHighlighted' => is_array($raw) ? (bool) ($raw['is_highlighted'] ?? $plan->isHighlighted) : $plan->isHighlighted,
                'name' => is_array($raw) ? (string) ($raw['name'] ?? '') : ($tr !== null ? $tr->name : ''),
                'tagline' => is_array($raw) ? (string) ($raw['tagline'] ?? '') : ($tr !== null ? $tr->tagline : ''),
                'delay' => is_array($raw) ? (string) ($raw['delay'] ?? '') : ($tr !== null ? $tr->delay : ''),
                'features' => is_array($raw) ? (string) ($raw['features'] ?? '') : implode("\n", $tr !== null ? $tr->features : []),
                'frName' => $frTr !== null ? $frTr->name : $plan->code,
                'frTagline' => $frTr !== null ? $frTr->tagline : '',
                'frDelay' => $frTr !== null ? $frTr->delay : '',
                'frFeatures' => implode("\n", $frTr !== null ? $frTr->features : []),
            ];
        }

        return $rows;
    }

    private function resolveLocale(string $requested): ?string
    {
        $code = strtolower(trim($requested));
        if ($code === '') {
            return 'fr';
        }
        foreach ($this->locales->all() as $locale) {
            if ($locale->code === $code) {
                return $code;
            }
        }

        return null;
    }

    private function serviceLabel(string $code): string
    {
        $key = 'admin.catalog.service.' . $code;

        return $this->translations->has($key) ? $this->translations->get($key) : $code;
    }

    private function startingPriceLabel(string $serviceCode): string
    {
        $minPrice = $this->repository->findStartingPrice($serviceCode);
        if ($minPrice === null) {
            return '—';
        }
        $formatted = $this->manager->formatEuro($minPrice);
        if ($serviceCode === 'maint') {
            return $this->translations->get('admin.catalog.price_monthly', ['price' => $formatted]);
        }

        return $formatted;
    }

    private function consumeToast(): string
    {
        $key = $this->session->consumeFlash('admin_toast');

        return is_string($key) && $key !== '' ? $this->translations->get($key) : '';
    }
}
