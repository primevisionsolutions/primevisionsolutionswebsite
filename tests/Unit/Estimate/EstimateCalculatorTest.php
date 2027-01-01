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

    public function testPhpAndJsMatchOnAllExamplesTiersIncludedOptionsPriorityAndMinimumSpread(): void
    {
        $content = $this->createSchemaContentReader();
        $prices = $this->createPriceProvider();
        $settings = new EstimateSettings($content, $prices, new EstimateTierFactory($content, $prices));
        $calculator = new EstimateCalculator($settings, $content);

        $cases = $this->buildCases($settings);
        self::assertNotEmpty($cases);

        $jsConfig = [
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

        $jsResults = $this->runJsCalculator($jsConfig, $cases);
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

    private function createSchemaContentReader(): ContentReaderInterface
    {
        /** @var array<string, mixed> $schema */
        $schema = require dirname(__DIR__, 3) . '/config/content/simulateur.php';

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
