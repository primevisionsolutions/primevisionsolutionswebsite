<?php

declare(strict_types=1);

namespace App\Estimate\Service;

use App\Catalog\Contract\PriceProviderInterface;
use App\Content\Contract\ContentReaderInterface;

/**
 * Assemble les idées, les fonctions et les tailles du simulateur mobile.
 *
 * Les listes sont fermées et relues par code : une ligne supprimée ou déplacée dans le dashboard ne fausse aucun prix.
 */
final class MobileEstimateSettings
{
    public const string PAGE = 'simulateur-mobile';

    /** @var list<string> */
    public const array FEATURES = ['comptes', 'notifications', 'hors-connexion', 'scan', 'carte', 'paiement', 'messagerie', 'back-office'];

    /** @var array<string, string> Code de la taille => code de la formule du catalogue. */
    public const array TIERS = [
        'premier-lancement' => 'premiere-version',
        'application-complete' => 'application-complete',
        'plateforme' => 'application-avancee',
    ];

    /** @var list<string> */
    public const array COLORS = ['bleu', 'nuit', 'ambre', 'sapin', 'prune'];

    /** @var array<string, array{features: list<string>, tier: string, color: string, dark: bool}> Réglages de « Une idée au hasard ». */
    public const array IDEAS = [
        'reservation' => ['features' => ['comptes', 'notifications', 'carte', 'paiement'], 'tier' => 'premier-lancement', 'color' => 'bleu', 'dark' => false],
        'terrain' => ['features' => ['comptes', 'hors-connexion', 'scan', 'carte', 'back-office'], 'tier' => 'application-complete', 'color' => 'sapin', 'dark' => false],
        'boutique' => ['features' => ['comptes', 'notifications', 'carte', 'paiement'], 'tier' => 'application-complete', 'color' => 'prune', 'dark' => false],
        'abonnement' => ['features' => ['comptes', 'notifications', 'paiement', 'messagerie'], 'tier' => 'premier-lancement', 'color' => 'nuit', 'dark' => true],
    ];

    /** @var list<string> */
    public const array DEFAULT_FEATURES = ['comptes', 'notifications', 'back-office'];

    public const string DEFAULT_IDEA = 'reservation';
    public const string DEFAULT_TIER = 'premier-lancement';

    /** Coefficients en centièmes : deux applications natives, une base commune, un seul téléphone. */
    public const int FACTOR_NATIVE = 135;
    public const int FACTOR_SHARED = 100;
    public const int FACTOR_SINGLE = 88;

    /** @var array<string, mixed>|null */
    private ?array $defaults = null;

    public function __construct(
        private readonly ContentReaderInterface $content,
        private readonly PriceProviderInterface $prices,
    ) {
    }

    /** @return array<string, array{code: string, name: string, priceHt: int, title: string, text: string, accent: string}> */
    public function features(string $locale): array
    {
        $features = [];
        foreach ($this->rows('fonctions', 'liste', self::FEATURES, $locale) as $code => [$row, $default]) {
            $features[$code] = [
                'code' => $code,
                'name' => $this->label($row, $default, 'nom'),
                'priceHt' => $this->number($row, $default, 'prix'),
                'title' => $this->label($row, $default, 'apercu_titre'),
                'text' => $this->label($row, $default, 'apercu_texte'),
                'accent' => trim((string) ($row['apercu_accent'] ?? '')),
            ];
        }

        return $features;
    }

    /** @return array<string, array{code: string, name: string, detail: string, screens: string, priceHt: int, weeks: int}> */
    public function tiers(string $locale): array
    {
        $tiers = [];
        foreach ($this->rows('budget', 'paliers', array_keys(self::TIERS), $locale) as $code => [$row, $default]) {
            $tiers[$code] = [
                'code' => $code,
                'name' => $this->label($row, $default, 'nom'),
                'detail' => $this->label($row, $default, 'detail'),
                'screens' => $this->label($row, $default, 'ecrans'),
                'priceHt' => $this->prices->planPrice('mobile', self::TIERS[$code]),
                'weeks' => $this->number($row, $default, 'semaines'),
            ];
        }

        return $tiers;
    }

    /** @return array<string, array<string, string>> Textes des écrans, par code d'idée. */
    public function ideas(string $locale): array
    {
        $ideas = [];
        foreach (array_keys(self::IDEAS) as $code) {
            $texts = $this->content->section(self::PAGE, 'idee_' . $code, $locale);
            $ideas[$code] = array_map(static fn (mixed $text): string => is_scalar($text) ? (string) $text : '', $texts);
        }

        return $ideas;
    }

    public function publicationPriceHt(string $locale): int
    {
        return EstimateNumber::parse(
            $this->content->text(self::PAGE . '.budget.publication_prix', $locale),
            EstimateNumber::parse($this->defaultField('budget', 'publication_prix'), 0),
        );
    }

    /**
     * @param list<string> $codes
     * @return array<string, array{0: array<string, mixed>, 1: array<string, mixed>}>
     */
    private function rows(string $section, string $field, array $codes, string $locale): array
    {
        $saved = array_column($this->content->items(self::PAGE . ".{$section}.{$field}", $locale), null, 'code');
        $defaults = array_column((array) $this->defaultField($section, $field), null, 'code');

        $rows = [];
        foreach ($codes as $code) {
            $default = $defaults[$code] ?? [];
            $rows[$code] = [$saved[$code] ?? $default, $default];
        }

        return $rows;
    }

    private function defaultField(string $section, string $field): mixed
    {
        if ($this->defaults === null) {
            $loaded = require dirname(__DIR__, 3) . '/config/content/simulateur-mobile.php';
            $this->defaults = is_array($loaded) ? $loaded : [];
        }

        return $this->defaults['sections'][$section]['fields'][$field]['default'] ?? null;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $default
     */
    private function number(array $row, array $default, string $field): int
    {
        return EstimateNumber::parse($row[$field] ?? null, EstimateNumber::parse($default[$field] ?? null, 0));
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
