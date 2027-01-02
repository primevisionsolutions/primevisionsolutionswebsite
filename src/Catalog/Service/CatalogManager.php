<?php

declare(strict_types=1);

namespace App\Catalog\Service;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Catalog\Dto\PlanInput;
use App\Catalog\Entity\Service;
use App\Catalog\Entity\ServicePlan;
use App\Catalog\Repository\ServiceRepository;
use App\Core\Database\Database;
use App\Shared\Text\AdminTranslations;

/**
 * Orchestre la sauvegarde des tarifs, le calcul des prix de départ et les alertes du simulateur.
 */
final class CatalogManager
{
    /**
     * Plafonds des fourchettes du simulateur (extraits de reference/maquettes/21-simulateur/comportement.js).
     *
     * @var array<string, array<string, int>>
     */
    private const array SIMULATOR_MAX = [
        'web' => ['essentiel' => 960, 'professionnel' => 1850, 'sur-mesure' => 3710],
        'shop' => ['demarrage' => 2320, 'complete' => 4760, 'avancee' => 8630],
        'app' => ['prototype' => 3600, 'application' => 9640, 'plateforme' => 18630],
        'mobile' => ['premiere-version' => 4760, 'application-complete' => 9640, 'application-avancee' => 18480],
        'ai' => ['chatbot' => 1230, 'automatisation' => 1880, 'assistant-connecte' => 3090],
        'data' => ['audit-data-bi' => 2360, 'ingenierie-etl' => 5490, 'data-science-ia' => 11040],
        'ux' => ['audit' => 840, 'maquettes' => 2360, 'design-system' => 4840],
    ];

    public function __construct(
        private readonly ServiceRepository $repository,
        private readonly Database $database,
        private readonly ActivityLoggerInterface $activityLogger,
        private readonly AdminTranslations $translations,
    ) {
    }

    /**
     * @param list<ServicePlan> $existingPlans
     * @param list<PlanInput> $inputs
     * @return array{changed: bool, warnings: list<string>}
     */
    public function savePlans(Service $service, array $existingPlans, string $locale, array $inputs): array
    {
        $byId = [];
        foreach ($existingPlans as $plan) {
            $byId[$plan->id] = $plan;
        }
        $planChanges = [];
        $trChanges = [];
        foreach ($inputs as $input) {
            $plan = $byId[$input->planId] ?? null;
            if ($plan !== null && $locale === 'fr' && $this->hasPlanChanged($plan, $input)) {
                $planChanges[] = $input;
            }
            if ($plan !== null && $this->hasTranslationChanged($plan->id, $locale, $input)) {
                $trChanges[] = $input;
            }
        }
        if ($planChanges === [] && $trChanges === []) {
            return ['changed' => false, 'warnings' => $this->simulatorWarnings($service->code, $existingPlans)];
        }
        $this->persistChanges($locale, $planChanges, $trChanges);
        $this->activityLogger->log('catalog.updated', $service->code, ['locale' => $locale]);

        return ['changed' => true, 'warnings' => $this->simulatorWarnings($service->code, $this->repository->findPlansByServiceId($service->id))];
    }

    /**
     * @param list<PlanInput> $planChanges
     * @param list<PlanInput> $trChanges
     */
    private function persistChanges(string $locale, array $planChanges, array $trChanges): void
    {
        $this->database->transaction(function () use ($locale, $planChanges, $trChanges): void {
            foreach ($planChanges as $input) {
                $this->repository->updatePlan($input->planId, (int) $input->price, (bool) $input->isHighlighted);
            }
            foreach ($trChanges as $input) {
                $isEmpty = $input->name === '' && $input->tagline === '' && $input->delay === '' && $input->features === [];
                if ($locale !== 'fr' && $isEmpty) {
                    $this->repository->deletePlanTranslation($input->planId, $locale);
                    continue;
                }
                $this->repository->upsertPlanTranslation($input->planId, $locale, $input->name, $input->tagline, $input->delay, $input->features);
            }
        });
    }

    /**
     * @param list<ServicePlan> $plans
     * @return list<string>
     */
    public function simulatorWarnings(string $serviceCode, array $plans): array
    {
        $limits = self::SIMULATOR_MAX[$serviceCode] ?? [];
        if ($limits === []) {
            return [];
        }
        $warnings = [];
        foreach ($plans as $plan) {
            $max = $limits[$plan->code] ?? null;
            if ($max !== null && $plan->price > $max) {
                $tr = $this->repository->findPlanTranslation($plan->id, 'fr');
                $warnings[] = $this->translations->get('admin.catalog.warning.simulator_range', [
                    'plan' => $tr !== null ? $tr->name : $plan->code,
                    'price' => $this->formatEuro($plan->price),
                    'max' => $this->formatEuro($max),
                ]);
            }
        }

        return $warnings;
    }

    public function formatEuro(int $price): string
    {
        return number_format($price, 0, ',', "\u{00A0}") . "\u{00A0}€";
    }

    private function hasPlanChanged(ServicePlan $plan, PlanInput $input): bool
    {
        return $input->price !== null && (
            $plan->price !== $input->price || $plan->isHighlighted !== (bool) $input->isHighlighted
        );
    }

    private function hasTranslationChanged(int $planId, string $locale, PlanInput $input): bool
    {
        $existing = $this->repository->findPlanTranslation($planId, $locale);
        if ($existing === null) {
            return $input->name !== '' || $input->tagline !== '' || $input->delay !== '' || $input->features !== [];
        }
        $existingFeatures = array_map(
            static fn (string $f): string => trim(str_replace(["\r\n", "\r"], "\n", $f)),
            $existing->features,
        );

        return trim($existing->name) !== $input->name
            || trim($existing->tagline) !== $input->tagline
            || trim($existing->delay) !== $input->delay
            || $existingFeatures !== $input->features;
    }
}
