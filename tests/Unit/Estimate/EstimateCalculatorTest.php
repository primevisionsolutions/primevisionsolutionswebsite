<?php

declare(strict_types=1);

namespace App\Tests\Unit\Estimate;

use App\Catalog\Contract\PriceProviderInterface;
use App\Content\Contract\ContentReaderInterface;
use App\Estimate\Dto\EstimateInput;
use App\Estimate\Service\EstimateCalculator;
use App\Estimate\Service\EstimateSettings;
use App\Estimate\Service\EstimateTierFactory;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie le calcul entier du simulateur de budget et la parité exacte avec estimate-calculator.js.
 */
final class EstimateCalculatorTest extends TestCase
{
    /** @var array<string, array<string, int>> */
    private const array CATALOG_PRICES = [
        'web' => ['essentiel' => 790, 'professionnel' => 1490, 'sur-mesure' => 2900],
        'shop' => ['demarrage' => 1900, 'complete' => 3900, 'avancee' => 6900],
        'app' => ['prototype' => 2900, 'application' => 7900, 'plateforme' => 14900],
        'mobile' => ['premiere-version' => 3900, 'application-complete' => 7900, 'application-avancee' => 14900],
        'data' => ['audit-data-bi' => 1900, 'ingenierie-etl' => 4500, 'data-science-ia' => 8900],
        'ai' => ['chatbot' => 990, 'assistant-connecte' => 2490, 'automatisation' => 1500],
        'ux' => ['audit' => 690, 'maquettes' => 1900, 'design-system' => 3900],
        'maint' => ['essentiel' => 49, 'equilibre' => 99, 'premium' => 199],
    ];

    public function testRound10AndFormatEuro(): void
    {
        self::assertSame(0, EstimateCalculator::round10(0));
        self::assertSame(0, EstimateCalculator::round10(4));
        self::assertSame(10, EstimateCalculator::round10(5));
        self::assertSame(1500, EstimateCalculator::round10(1495));
        self::assertSame("1\u{00A0}490\u{00A0}€", EstimateCalculator::formatEuro(1490));
    }

    public function testHardcodedMaquetteAmountsMatchPhpAndJs(): void
    {
        $content = $this->createSchemaContentReader();
        $prices = $this->createPriceProvider();
        $settings = new EstimateSettings($content, $prices, new EstimateTierFactory($content, $prices));
        $calculator = new EstimateCalculator($settings, $content);

        // Valeurs issues de reference/maquettes/21-simulateur/comportement.js.
        $cases = [
            ['service' => 'web', 'tier' => 1, 'elements' => 6, 'options' => ['seo', 'copywriting'], 'plan' => 'none', 'priority' => false, 'exp' => [2290, 3020, 4, 6]],
            ['service' => 'shop', 'tier' => 0, 'elements' => 4, 'options' => ['ai_assistant'], 'plan' => 'none', 'priority' => false, 'exp' => [2690, 3310, 3, 5]],
            ['service' => 'app', 'tier' => 0, 'elements' => 5, 'options' => ['integrations'], 'plan' => 'none', 'priority' => false, 'exp' => [3490, 4490, 3, 6]],
            ['service' => 'ai', 'tier' => 0, 'elements' => 1, 'options' => ['integrations'], 'plan' => 'none', 'priority' => false, 'exp' => [1580, 2120, 1, 3]],
            ['service' => 'web', 'tier' => 0, 'elements' => 6, 'options' => [], 'plan' => 'none', 'priority' => false, 'exp' => [1490, 1840, 1, 3]],
            ['service' => 'web', 'tier' => 0, 'elements' => 1, 'options' => [], 'plan' => 'none', 'priority' => true, 'exp' => [910, 1100, 1, 2]],
            ['service' => 'mobile', 'tier' => 3, 'elements' => 20, 'options' => [], 'plan' => 'none', 'priority' => false, 'exp' => [14900, 18480, 14, 20]],
            ['service' => 'mobile', 'tier' => 3, 'elements' => 20, 'options' => [], 'plan' => 'none', 'priority' => true, 'exp' => [17140, 21250, 10, 15]],
        ];

        $jsInputs = array_map(static fn (array $c): array => [
            'service' => $c['service'],
            'tier' => $c['tier'],
            'elements' => $c['elements'],
            'options' => $c['options'],
            'plan' => $c['plan'],
            'priority' => $c['priority'],
        ], $cases);
        $jsResults = $this->runJsCalculator($this->buildJsConfig($settings, $content), $jsInputs);

        foreach ($cases as $i => $case) {
            [$expMin, $expMax, $expW, $expWMax] = $case['exp'];
            $result = $calculator->calculate(new EstimateInput($case['service'], $case['tier'], $case['elements'], $case['options'], $case['plan'], $case['priority']));
            $js = $jsResults[$i];
            $label = sprintf('maquette #%d (%s t=%d el=%d prio=%d)', $i, $case['service'], $case['tier'], $case['elements'], (int) $case['priority']);

            self::assertSame($expMin, $result->minHt, $label . ' PHP minHt');
            self::assertSame($expMax, $result->maxHt, $label . ' PHP maxHt');
            self::assertSame($expW, $result->minWeeks, $label . ' PHP minWeeks');
            self::assertSame($expWMax, $result->maxWeeks, $label . ' PHP maxWeeks');
            self::assertSame($expMin, $js['minHt'], $label . ' JS minHt');
            self::assertSame($expMax, $js['maxHt'], $label . ' JS maxHt');
            self::assertSame($expW, $js['minWeeks'], $label . ' JS minWeeks');
            self::assertSame($expWMax, $js['maxWeeks'], $label . ' JS maxWeeks');
        }
    }

    public function testMinimumSpread150AppliesWhenTierSpreadIsBelow150(): void
    {
        $content = $this->createSchemaContentReader(['ux' => ['audit' => ['ecart' => '50']]]);
        $prices = $this->createPriceProvider();
        $settings = new EstimateSettings($content, $prices, new EstimateTierFactory($content, $prices));
        $calculator = new EstimateCalculator($settings, $content);

        // UX Audit = 690 € + écart forcé à 50 € => max brut 740 € relevé au plancher 690 + 150 = 840 €.
        $case = ['service' => 'ux', 'tier' => 0, 'elements' => 1, 'options' => [], 'plan' => 'none', 'priority' => false];
        $result = $calculator->calculate(new EstimateInput('ux', 0, 1, [], 'none', false));
        $js = $this->runJsCalculator($this->buildJsConfig($settings, $content), [$case])[0];

        self::assertSame(690, $result->minHt);
        self::assertSame(840, $result->maxHt);
        self::assertSame(690, $js['minHt']);
        self::assertSame(840, $js['maxHt']);
    }

    public function testPhpAndJsMatchOnAllExamplesTiersIncludedOptionsPriorityAndMinimumSpread(): void
    {
        $content = $this->createSchemaContentReader();
        $prices = $this->createPriceProvider();
        $settings = new EstimateSettings($content, $prices, new EstimateTierFactory($content, $prices));
        $calculator = new EstimateCalculator($settings, $content);

        $cases = $this->buildCases($settings);
        self::assertNotEmpty($cases);

        $jsResults = $this->runJsCalculator($this->buildJsConfig($settings, $content), $cases);
        self::assertCount(count($cases), $jsResults);

        foreach ($cases as $index => $case) {
            $result = $calculator->calculate(new EstimateInput(
                service: $case['service'],
                tier: $case['tier'],
                elements: $case['elements'],
                options: $case['options'],
                plan: $case['plan'],
                priority: $case['priority'],
            ));
            $js = $jsResults[$index];

            $label = sprintf('cas #%d (%s t=%d el=%d p=%s prio=%d)', $index, $case['service'], $case['tier'], $case['elements'], $case['plan'], (int) $case['priority']);
            self::assertGreaterThanOrEqual($result->minHt + 150, $result->maxHt, $label . ' : écart minimum +150');
            self::assertSame($result->minHt, $js['minHt'], $label . ' : minHt');
            self::assertSame($result->maxHt, $js['maxHt'], $label . ' : maxHt');
            self::assertSame($result->minWeeks, $js['minWeeks'], $label . ' : minWeeks');
            self::assertSame($result->maxWeeks, $js['maxWeeks'], $label . ' : maxWeeks');
            self::assertSame($result->baseMaxWeeks, $js['baseMaxWeeks'], $label . ' : baseMaxWeeks');
            self::assertSame($result->extraElements, $js['extraElements'], $label . ' : extraElements');
            self::assertCount(count($result->lines), $js['lines'], $label . ' : nombre de lignes');
        }
    }

    public function testIncludedOptionsAndMaintenancePlanDoNotInflateRange(): void
    {
        $content = $this->createSchemaContentReader();
        $prices = $this->createPriceProvider();
        $settings = new EstimateSettings($content, $prices, new EstimateTierFactory($content, $prices));
        $calculator = new EstimateCalculator($settings, $content);

        // payment est incluse dans shop : l'ajouter ne change pas la fourchette.
        $without = $calculator->calculate(new EstimateInput('shop', 0, 1, [], 'none', false));
        $withIncluded = $calculator->calculate(new EstimateInput('shop', 0, 1, ['payment'], 'none', false));
        self::assertSame($without->minHt, $withIncluded->minHt);
        self::assertSame($without->maxHt, $withIncluded->maxHt);
        self::assertSame([], $withIncluded->input->options);

        // Le forfait de maintenance n'est jamais ajouté à la fourchette du projet.
        $withPlan = $calculator->calculate(new EstimateInput('shop', 0, 1, [], 'premium', false));
        self::assertSame($without->minHt, $withPlan->minHt);
        self::assertSame($without->maxHt, $withPlan->maxHt);
        self::assertSame(199, $withPlan->planMonthlyHt);
    }

    /**
     * @return list<array{service: string, tier: int, elements: int, options: list<string>, plan: string, priority: bool}>
     */
    private function buildCases(EstimateSettings $settings): array
    {
        $cases = [];

        // Les 4 exemples XT.
        foreach (EstimateSettings::EXAMPLES_SPEC as $ex) {
            $cases[] = [
                'service' => $ex['service'],
                'tier' => $ex['tier'],
                'elements' => $ex['elements'],
                'options' => $ex['options'],
                'plan' => 'none',
                'priority' => false,
            ];
            $cases[] = [
                'service' => $ex['service'],
                'tier' => $ex['tier'],
                'elements' => $ex['elements'],
                'options' => $ex['options'],
                'plan' => 'equilibre',
                'priority' => true,
            ];
        }

        // Chaque service et chaque palier (avec bornes d'éléments et options).
        foreach (EstimateSettings::SERVICE_CODES as $code) {
            $service = $settings->service($code, 'fr');
            foreach (array_keys($service['tiers']) as $tierIndex) {
                $cases[] = [
                    'service' => $code,
                    'tier' => $tierIndex,
                    'elements' => (int) $service['minElements'],
                    'options' => [],
                    'plan' => 'none',
                    'priority' => false,
                ];
                $cases[] = [
                    'service' => $code,
                    'tier' => $tierIndex,
                    'elements' => (int) $service['maxElements'],
                    'options' => ['payment', 'ai_assistant', 'integrations', 'multilang'],
                    'plan' => 'essentiel',
                    'priority' => true,
                ];
            }
        }

        // Cas d'écart minimum +150 (UX Audit = 690 € + petit écart éventuel, sans options).
        $cases[] = ['service' => 'ux', 'tier' => 0, 'elements' => 1, 'options' => [], 'plan' => 'none', 'priority' => false];

        return $cases;
    }

    /**
     * @param array<string, mixed> $config
     * @param list<array{service: string, tier: int, elements: int, options: list<string>, plan: string, priority: bool}> $cases
     * @return list<array<string, mixed>>
     */
    private function runJsCalculator(array $config, array $cases): array
    {
        $jsFile = str_replace('\\', '/', dirname(__DIR__, 3) . '/public/assets/js/modules/estimate-calculator.js');
        $script = sprintf(
            "import { calculateEstimate } from 'file:///%s';\n"
            . "const config = JSON.parse(process.argv[2]);\n"
            . "const cases = JSON.parse(process.argv[3]);\n"
            . "const out = cases.map((c) => {\n"
            . "  const r = calculateEstimate(config, { ...c, options: new Set(c.options) });\n"
            . "  return { minHt: r.minHt, maxHt: r.maxHt, minWeeks: r.minWeeks, maxWeeks: r.maxWeeks, baseMaxWeeks: r.baseMaxWeeks, extraElements: r.extraElements, lines: r.lines };\n"
            . "});\n"
            . "console.log(JSON.stringify(out));\n",
            ltrim($jsFile, '/'),
        );

        $tmpFile = tempnam(sys_get_temp_dir(), 'pv_est_');
        self::assertNotFalse($tmpFile);
        $mjsFile = $tmpFile . '.mjs';
        file_put_contents($mjsFile, $script);
        @unlink($tmpFile);

        try {
            $cmd = [
                'node',
                $mjsFile,
                json_encode($config, JSON_THROW_ON_ERROR),
                json_encode($cases, JSON_THROW_ON_ERROR),
            ];
            $pipes = [];
            $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            self::assertIsResource($proc);
            fclose($pipes[0]);
            $stdout = (string) stream_get_contents($pipes[1]);
            $stderr = (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $exit = proc_close($proc);
            self::assertSame(0, $exit, 'Échec Node : ' . $stderr);

            /** @var list<array<string, mixed>> $decoded */
            $decoded = json_decode($stdout, true, 512, JSON_THROW_ON_ERROR);

            return $decoded;
        } finally {
            @unlink($mjsFile);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildJsConfig(EstimateSettings $settings, ContentReaderInterface $content): array
    {
        return [
            'services' => array_values($settings->services('fr')),
            'options' => $settings->options('fr'),
            'plans' => $settings->plans('fr'),
            'labels' => [
                'delaySame' => $content->text('simulateur.devis.environ_semaines', 'fr'),
                'delayOne' => $content->text('simulateur.devis.environ_semaine', 'fr'),
                'delayRange' => $content->text('simulateur.devis.plage_semaines', 'fr'),
                'priorityLabel' => $content->text('simulateur.devis.prioritaire_ligne', 'fr'),
                'planPrefix' => $content->text('simulateur.devis.suivi_ligne', 'fr'),
            ],
        ];
    }

    /**
     * @param array<string, array<string, array<string, string>>> $tierOverrides
     */
    private function createSchemaContentReader(array $tierOverrides = []): ContentReaderInterface
    {
        /** @var array<string, mixed> $schema */
        $schema = require dirname(__DIR__, 3) . '/config/content/simulateur.php';
        foreach ($tierOverrides as $serviceCode => $byTierCode) {
            $rows = $schema['sections']['services']['fields'][$serviceCode . '_paliers']['default'] ?? [];
            foreach ($rows as $i => $row) {
                $code = (string) ($row['code'] ?? '');
                if (isset($byTierCode[$code])) {
                    $rows[$i] = array_merge($row, $byTierCode[$code]);
                }
            }
            $schema['sections']['services']['fields'][$serviceCode . '_paliers']['default'] = $rows;
        }

        return new class ($schema) implements ContentReaderInterface {
            /** @param array<string, mixed> $schema */
            public function __construct(private readonly array $schema)
            {
            }

            public function text(string $key, ?string $locale = null): string
            {
                $value = $this->lookup($key);

                return is_string($value) ? $value : '';
            }

            public function html(string $key, ?string $locale = null): string
            {
                return $this->text($key, $locale);
            }

            public function items(string $key, ?string $locale = null): array
            {
                $value = $this->lookup($key);

                return is_array($value) ? array_values($value) : [];
            }

            public function flag(string $key): bool
            {
                return (bool) $this->lookup($key);
            }

            public function section(string $page, string $section, ?string $locale = null): array
            {
                $fields = $this->schema['sections'][$section]['fields'] ?? [];
                $out = [];
                foreach ($fields as $name => $def) {
                    $out[$name] = $def['default'] ?? null;
                }

                return $out;
            }

            private function lookup(string $key): mixed
            {
                $parts = explode('.', $key, 3);
                if (count($parts) !== 3) {
                    return null;
                }

                return $this->schema['sections'][$parts[1]]['fields'][$parts[2]]['default'] ?? null;
            }
        };
    }

    private function createPriceProvider(): PriceProviderInterface
    {
        return new class (self::CATALOG_PRICES) implements PriceProviderInterface {
            /** @param array<string, array<string, int>> $prices */
            public function __construct(private readonly array $prices)
            {
            }

            public function planPrice(string $serviceCode, string $planCode): int
            {
                return $this->prices[$serviceCode][$planCode] ?? 0;
            }

            public function startingPrice(string $serviceCode): int
            {
                $plans = $this->prices[$serviceCode] ?? [];

                return $plans === [] ? 0 : min($plans);
            }
        };
    }
}
