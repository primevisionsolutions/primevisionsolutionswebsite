<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Catalog\Contract\PriceProviderInterface;
use App\Content\Contract\ContentReaderInterface;

/**
 * Construit les paliers d'un service dans un ordre fixe, en retrouvant chaque ligne modifiable par son code.
 *
 * Supprimer, déplacer ou mal remplir une ligne dans le dashboard ne change donc ni le nombre de paliers,
 * ni leur lien avec le prix du catalogue.
 */
final class EstimateTierFactory
{
    /** @var array<string, array<string, ?string>> Code du palier => code de la formule du catalogue, ou null. */
    private const array TIERS = [
        'web' => ['essentiel' => 'essentiel', 'professionnel' => 'professionnel', 'croissance' => null, 'sur-mesure' => 'sur-mesure'],
        'shop' => ['demarrage' => 'demarrage', 'complete' => 'complete', 'multi-gammes' => null, 'avancee' => 'avancee'],
        'app' => ['prototype' => 'prototype', 'application' => 'application', 'portail-avance' => null, 'plateforme' => 'plateforme'],
        'mobile' => ['premier-lancement' => 'premiere-version', 'application-complete' => 'application-complete', 'metier' => null, 'avancee' => 'application-avancee'],
        'data' => ['tableau-de-bord' => 'audit-data-bi', 'collecte-automatique' => 'ingenierie-etl', 'plateforme' => null, 'prevision' => 'data-science-ia'],
        'ai' => ['assistant' => 'chatbot', 'automatisation' => 'automatisation', 'assistant-connecte' => 'assistant-connecte', 'sur-mesure' => null],
        'ux' => ['audit' => 'audit', 'maquettes' => 'maquettes', 'systeme-de-design' => 'design-system'],
    ];

    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly PriceProviderInterface $prices,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $defaultRows Lignes par défaut déclarées dans config/content/simulateur.php.
     * @return list<array{name: string, detail: string, minHt: int, maxHt: int, included: int, minWeeks: int, maxWeeks: int}>
     */
    public function build(string $serviceCode, array $defaultRows, string $locale): array
    {
        $rows = array_column($this->content->items("simulateur.services.{$serviceCode}_paliers", $locale), null, 'code');
        $defaults = array_column($defaultRows, null, 'code');

        $tiers = [];
        foreach (self::TIERS[$serviceCode] ?? [] as $tierCode => $planCode) {
            $default = $defaults[$tierCode] ?? [];
            $row = $rows[$tierCode] ?? $default;
            $minHt = $planCode !== null
                ? $this->prices->planPrice($serviceCode, $planCode)
                : $this->number($row, $default, 'min_fixe', 0);
            $tiers[] = [
                'name' => $this->label($row, $default, 'nom'),
                'detail' => $this->label($row, $default, 'detail'),
                'minHt' => $minHt,
                'maxHt' => $minHt + $this->number($row, $default, 'ecart', 0),
                'included' => $this->number($row, $default, 'inclus', 1),
                'minWeeks' => $this->number($row, $default, 'delai_min', 1),
                'maxWeeks' => $this->number($row, $default, 'delai_max', 1),
            ];
        }

        return $tiers;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $default
     */
    private function number(array $row, array $default, string $field, int $fallback): int
    {
        return EstimateNumber::parse($row[$field] ?? null, EstimateNumber::parse($default[$field] ?? null, $fallback));
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $default
     */
    private function label(array $row, array $default, string $field): string
    {
        $value = trim((string) ($row[$field] ?? ''));

        return $value !== '' ? $value : (string) ($default[$field] ?? '');
    }
}
