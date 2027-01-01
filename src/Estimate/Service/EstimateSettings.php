<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Catalog\Contract\PriceProviderInterface;
use App\Content\Contract\ContentReaderInterface;

/**
 * Assemble la configuration chiffrée et textuelle du simulateur à partir des contenus et du catalogue.
 */
final class EstimateSettings
{
    /** @var list<string> */
    public const array SERVICE_CODES = ['web', 'shop', 'app', 'mobile', 'data', 'ai', 'ux'];

    public const string DEFAULT_SERVICE = 'web';

    /** @var array<string, array{defaultTier: int, hasElements: bool, feminine: bool}> */
    private const array SERVICE_META = [
        'web' => ['defaultTier' => 1, 'hasElements' => true, 'feminine' => true],
        'shop' => ['defaultTier' => 0, 'hasElements' => true, 'feminine' => true],
        'app' => ['defaultTier' => 0, 'hasElements' => true, 'feminine' => false],
        'mobile' => ['defaultTier' => 1, 'hasElements' => true, 'feminine' => false],
        'data' => ['defaultTier' => 1, 'hasElements' => true, 'feminine' => true],
        'ai' => ['defaultTier' => 0, 'hasElements' => false, 'feminine' => false],
        'ux' => ['defaultTier' => 1, 'hasElements' => true, 'feminine' => false],
    ];

    /** @var array<string, array<int, string>> */
    private const array CATALOG_TIERS = [
        'web' => [0 => 'essentiel', 1 => 'professionnel', 3 => 'sur-mesure'],
        'shop' => [0 => 'demarrage', 1 => 'complete', 3 => 'avancee'],
        'app' => [0 => 'prototype', 1 => 'application', 3 => 'plateforme'],
        'mobile' => [0 => 'premiere-version', 1 => 'application-complete', 3 => 'application-avancee'],
        'data' => [0 => 'audit-data-bi', 1 => 'ingenierie-etl', 3 => 'data-science-ia'],
        'ai' => [0 => 'chatbot', 1 => 'automatisation', 2 => 'assistant-connecte'],
        'ux' => [0 => 'audit', 1 => 'maquettes', 2 => 'design-system'],
    ];

    /** @var array<string, array{services: list<string>, included: list<string>}> */
    public const array OPTIONS_META = [
        'payment' => ['services' => ['web', 'shop', 'app', 'mobile', 'ai'], 'included' => ['shop']],
        'multilang' => ['services' => ['web', 'shop', 'app', 'mobile', 'ai', 'ux'], 'included' => []],
        'seo' => ['services' => ['web', 'shop'], 'included' => []],
        'copywriting' => ['services' => ['web', 'shop', 'ux'], 'included' => []],
        'ai_assistant' => ['services' => ['web', 'shop', 'app', 'mobile', 'data', 'ai'], 'included' => ['ai']],
        'integrations' => ['services' => ['web', 'shop', 'app', 'mobile', 'data', 'ai'], 'included' => []],
        'native_apps' => ['services' => ['mobile'], 'included' => []],
        'offline' => ['services' => ['mobile'], 'included' => []],
        'push' => ['services' => ['mobile'], 'included' => []],
        'history' => ['services' => ['data'], 'included' => []],
        'forecast' => ['services' => ['data'], 'included' => []],
        'alerts' => ['services' => ['data'], 'included' => []],
    ];

    /** @var list<string> */
    public const array PLAN_CODES = ['none', 'essentiel', 'equilibre', 'premium'];

    /** @var list<array{service: string, tier: int, elements: int, options: list<string>}> */
    public const array EXAMPLES_SPEC = [
        ['service' => 'web', 'tier' => 1, 'elements' => 6, 'options' => ['seo', 'copywriting']],
        ['service' => 'shop', 'tier' => 0, 'elements' => 4, 'options' => ['ai_assistant']],
        ['service' => 'app', 'tier' => 0, 'elements' => 5, 'options' => ['integrations']],
        ['service' => 'ai', 'tier' => 0, 'elements' => 1, 'options' => ['integrations']],
    ];

    /** @var array<string, mixed>|null */
    private ?array $defaults = null;

    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly PriceProviderInterface $prices,
    ) {
    }

    /** @return array<string, array<string, mixed>> */
    public function services(string $locale = 'fr'): array
    {
        $result = [];
        foreach (self::SERVICE_CODES as $code) {
            $result[$code] = $this->buildService($code, $locale);
        }

        return $result;
    }

    /** @return array<string, mixed> */
    public function service(string $code, string $locale = 'fr'): array
    {
        $safe = in_array($code, self::SERVICE_CODES, true) ? $code : self::DEFAULT_SERVICE;

        return $this->buildService($safe, $locale);
    }

    /** @return list<array{code: string, name: string, minHt: int, maxHt: int, weeks: int, services: list<string>, included: list<string>}> */
    public function options(string $locale = 'fr'): array
    {
        $byCode = $this->indexByCode($this->content->items('simulateur.options.liste', $locale));
        $fallbackByCode = $this->indexByCode($this->defaultItems('options', 'liste'));
        $options = [];
        foreach (self::OPTIONS_META as $code => $meta) {
            $fb = $fallbackByCode[$code] ?? [];
            $row = $byCode[$code] ?? $fb;
            $name = trim((string) ($row['nom'] ?? ''));
            $options[] = [
                'code' => $code,
                'name' => $name !== '' ? $name : (string) ($fb['nom'] ?? $code),
                'minHt' => $this->parseInt($row['min'] ?? null, $this->parseInt($fb['min'] ?? null, 0)),
                'maxHt' => $this->parseInt($row['max'] ?? null, $this->parseInt($fb['max'] ?? null, 0)),
                'weeks' => $this->parseInt($row['semaines'] ?? null, $this->parseInt($fb['semaines'] ?? null, 0)),
                'services' => $meta['services'],
                'included' => $meta['included'],
            ];
        }

        return $options;
    }

    /** @return list<array{code: string, name: string, priceHt: int, description: string}> */
    public function plans(string $locale = 'fr'): array
    {
        $plans = [['code' => 'none', 'name' => $this->content->text('simulateur.devis.sans_forfait', $locale), 'priceHt' => 0, 'description' => $this->content->text('simulateur.devis.suivi_sans_desc', $locale)]];
        foreach (['essentiel', 'equilibre', 'premium'] as $code) {
            $plans[] = [
                'code' => $code,
                'name' => $this->content->text("simulateur.devis.suivi_{$code}_nom", $locale),
                'priceHt' => $this->prices->planPrice('maint', $code),
                'description' => $this->content->text("simulateur.devis.suivi_{$code}_desc", $locale),
            ];
        }

        return $plans;
    }

    /** @return array<string, mixed> */
    private function buildService(string $code, string $locale): array
    {
        $meta = self::SERVICE_META[$code];
        $has = $meta['hasElements'];

        return [
            'code' => $code,
            'name' => $this->content->text("simulateur.services.{$code}_nom", $locale),
            'hasElements' => $has,
            'feminine' => $meta['feminine'],
            'unitSing' => $has ? $this->content->text("simulateur.services.{$code}_unite_sing", $locale) : '',
            'unitPlur' => $has ? $this->content->text("simulateur.services.{$code}_unite_plur", $locale) : '',
            'minElements' => $has ? $this->readInt("services.{$code}_min", 1, $locale) : 1,
            'maxElements' => $has ? $this->readInt("services.{$code}_max", 1, $locale) : 1,
            'defaultElements' => $has ? $this->readInt("services.{$code}_defaut", 1, $locale) : 1,
            'unitPriceHt' => $has ? $this->readInt("services.{$code}_prix_unite", 0, $locale) : 0,
            'defaultTier' => $meta['defaultTier'],
            'includedItems' => $this->extractColumn("simulateur.services.{$code}_compris", 'texte', $locale),
            'elementNames' => $has ? $this->extractColumn("simulateur.services.{$code}_elements", 'nom', $locale) : [],
            'tiers' => $this->buildTiers($code, $locale),
        ];
    }

    /** @return list<array{name: string, detail: string, minHt: int, maxHt: int, included: int, minWeeks: int, maxWeeks: int}> */
    private function buildTiers(string $code, string $locale): array
    {
        $fallback = $this->defaultItems('services', "{$code}_paliers");
        $raw = $this->content->items("simulateur.services.{$code}_paliers", $locale);
        $catalogMap = self::CATALOG_TIERS[$code] ?? [];
        $tiers = [];
        foreach (array_values($raw !== [] ? $raw : $fallback) as $index => $row) {
            $fb = $fallback[$index] ?? [];
            $spread = $this->parseInt($row['ecart'] ?? null, $this->parseInt($fb['ecart'] ?? null, 0));
            $planCode = $catalogMap[$index] ?? null;
            $minHt = $planCode !== null
                ? $this->prices->planPrice($code, $planCode)
                : $this->parseInt($row['min_fixe'] ?? null, $this->parseInt($fb['min_fixe'] ?? null, 0));
            $tiers[] = [
                'name' => trim((string) ($row['nom'] ?? '')) !== '' ? (string) $row['nom'] : (string) ($fb['nom'] ?? ''),
                'detail' => trim((string) ($row['detail'] ?? '')) !== '' ? (string) $row['detail'] : (string) ($fb['detail'] ?? ''),
                'minHt' => $minHt,
                'maxHt' => $minHt + $spread,
                'included' => $this->parseInt($row['inclus'] ?? null, $this->parseInt($fb['inclus'] ?? null, 1)),
                'minWeeks' => $this->parseInt($row['delai_min'] ?? null, $this->parseInt($fb['delai_min'] ?? null, 1)),
                'maxWeeks' => $this->parseInt($row['delai_max'] ?? null, $this->parseInt($fb['delai_max'] ?? null, 1)),
            ];
        }

        return $tiers;
    }

    /** @param list<array<string, mixed>> $items @return array<string, array<string, mixed>> */
    private function indexByCode(array $items): array
    {
        $map = [];
        foreach ($items as $item) {
            $code = (string) ($item['code'] ?? '');
            if ($code !== '') {
                $map[$code] = $item;
            }
        }

        return $map;
    }

    /** @return list<string> */
    private function extractColumn(string $key, string $column, string $locale): array
    {
        $values = [];
        foreach ($this->content->items($key, $locale) as $item) {
            $text = trim((string) ($item[$column] ?? ''));
            if ($text !== '') {
                $values[] = $text;
            }
        }

        return $values;
    }

    private function readInt(string $path, int $fallback, string $locale): int
    {
        [$section, $field] = explode('.', $path, 2);
        $default = $this->parseInt($this->defaultField($section, $field), $fallback);

        return $this->parseInt($this->content->text("simulateur.{$section}.{$field}", $locale), $default);
    }

    private function parseInt(mixed $value, int $fallback): int
    {
        $trimmed = is_scalar($value) ? trim((string) $value) : '';

        return ($trimmed !== '' && preg_match('/^\d+$/', $trimmed) === 1) ? (int) $trimmed : $fallback;
    }

    private function defaultField(string $section, string $field): mixed
    {
        if ($this->defaults === null) {
            $loaded = require dirname(__DIR__, 3) . '/config/content/simulateur.php';
            $this->defaults = is_array($loaded) ? $loaded : [];
        }

        return $this->defaults['sections'][$section]['fields'][$field]['default'] ?? null;
    }

    /** @return list<array<string, mixed>> */
    private function defaultItems(string $section, string $field): array
    {
        $value = $this->defaultField($section, $field);

        return is_array($value) ? array_values($value) : [];
    }
}
