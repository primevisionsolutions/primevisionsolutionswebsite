<?php

declare(strict_types=1);

namespace App\Catalog\Service;

use App\Catalog\Repository\ServiceRepository;
use App\Core\Console\ConsoleOutput;
use App\Localization\Contract\EnglishDataImporterInterface;
use RuntimeException;

/**
 * Ajoute les traductions anglaises manquantes des formules tarifaires depuis data/traductions-en/catalog.json.
 */
final class CatalogEnglishImporter implements EnglishDataImporterInterface
{
    private const string DATA_FILE = '/data/traductions-en/catalog.json';

    public function __construct(
        private readonly ServiceRepository $services,
    ) {
    }

    public function importEnglish(ConsoleOutput $output): void
    {
        $path = dirname(__DIR__, 3) . self::DATA_FILE;
        $raw = is_file($path) ? file_get_contents($path) : false;
        if (!is_string($raw)) {
            throw new RuntimeException('Fichier data/traductions-en/catalog.json introuvable.');
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $entries = is_array($data) && is_array($data['services'] ?? null) ? $data['services'] : [];

        foreach ($entries as $serviceCode => $plans) {
            if (!is_string($serviceCode) || !is_array($plans)) {
                continue;
            }
            $service = $this->services->findByCode($serviceCode);
            if ($service === null) {
                continue;
            }
            $this->importServicePlans($service->id, $serviceCode, $plans, $output);
        }
    }

    /**
     * @param array<mixed, mixed> $plans
     */
    private function importServicePlans(int $serviceId, string $serviceCode, array $plans, ConsoleOutput $output): void
    {
        $plansByCode = [];
        foreach ($this->services->findPlansByServiceId($serviceId) as $plan) {
            $plansByCode[$plan->code] = $plan->id;
        }
        foreach ($plans as $planCode => $tr) {
            if (!is_string($planCode) || !is_array($tr) || !isset($plansByCode[$planCode])) {
                continue;
            }
            $rawFeatures = is_array($tr['features'] ?? null) ? $tr['features'] : [];
            $features = array_values(array_map('strval', $rawFeatures));
            $added = $this->services->insertPlanTranslationIfMissing(
                planId: $plansByCode[$planCode],
                locale: 'en',
                name: (string) ($tr['name'] ?? ''),
                tagline: (string) ($tr['tagline'] ?? ''),
                delay: (string) ($tr['delay'] ?? ''),
                features: $features,
            );
            $output->info(sprintf('Formule %s.%s (en) : %s', $serviceCode, $planCode, $added ? 'ajoutée' : 'déjà présente'));
        }
    }
}
