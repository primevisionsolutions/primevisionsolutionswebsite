<?php

declare(strict_types=1);

namespace App\Tests\Unit\Estimate;

use App\Catalog\Contract\PriceProviderInterface;
use App\Content\Contract\ContentReaderInterface;
use App\Estimate\Dto\MobileEstimateInput;
use App\Estimate\Service\MobileEstimateCalculator;
use App\Estimate\Service\MobileEstimateSettings;
use PHPUnit\Framework\TestCase;

/**
 * Vérifie le calcul entier du simulateur mobile et la parité exacte avec mobile-estimate-calculator.js.
 */
final class MobileEstimateCalculatorTest extends TestCase
{
    /** @var array<string, int> */
    private const array MOBILE_PRICES = [
        'premiere-version' => 3900,
        'application-complete' => 7900,
        'application-avancee' => 14900,
    ];

    public function testHardcodedMaquetteAmountsMatchPhpAndJs(): void
    {
        $settings = new MobileEstimateSettings($this->createSchemaContentReader(), $this->createPriceProvider());
        $calculator = new MobileEstimateCalculator($settings);
        $allFeatures = MobileEstimateSettings::FEATURES;

        // Valeurs issues de reference/maquettes/22-simulateur-mobile/comportement.js.
        $cases = [
            ['tier' => 'premier-lancement', 'ios' => true, 'android' => true, 'native' => false, 'publish' => true, 'features' => MobileEstimateSettings::DEFAULT_FEATURES, 'exp' => [6400, 7350, 7, 9]],
            ['tier' => 'premier-lancement', 'ios' => true, 'android' => false, 'native' => false, 'publish' => false, 'features' => [], 'exp' => [3250, 3700, 4, 6]],
            ['tier' => 'application-complete', 'ios' => true, 'android' => true, 'native' => false, 'publish' => true, 'features' => MobileEstimateSettings::DEFAULT_FEATURES, 'exp' => [10150, 11650, 10, 12]],
            ['tier' => 'plateforme', 'ios' => true, 'android' => true, 'native' => true, 'publish' => true, 'features' => $allFeatures, 'exp' => [28850, 33150, 20, 22]],
            ['tier' => 'plateforme', 'ios' => true, 'android' => true, 'native' => true, 'publish' => false, 'features' => $allFeatures, 'exp' => [28450, 32650, 20, 22]],
            ['tier' => 'application-complete', 'ios' => true, 'android' => false, 'native' => false, 'publish' => false, 'features' => [], 'exp' => [6550, 7500, 7, 9]],
            ['tier' => 'application-complete', 'ios' => true, 'android' => true, 'native' => false, 'publish' => false, 'features' => [], 'exp' => [7450, 8550, 8, 10]],
            ['tier' => 'application-complete', 'ios' => true, 'android' => true, 'native' => true, 'publish' => false, 'features' => [], 'exp' => [10050, 11500, 11, 13]],
            ['tier' => 'application-complete', 'ios' => true, 'android' => true, 'native' => true, 'publish' => true, 'features' => [], 'exp' => [10450, 12000, 11, 13]],
        ];

        $jsConfig = [
            'tiers' => array_values($settings->tiers('fr')),
            'features' => array_values($settings->features('fr')),
            'publishHt' => $settings->publicationPriceHt('fr'),
            'factors' => [
                'native' => MobileEstimateSettings::FACTOR_NATIVE,
                'shared' => MobileEstimateSettings::FACTOR_SHARED,
                'single' => MobileEstimateSettings::FACTOR_SINGLE,
            ],
        ];
        $jsInputs = array_map(static fn (array $c): array => [
            'tier' => $c['tier'],
            'ios' => $c['ios'],
            'android' => $c['android'],
            'native' => $c['native'],
            'publish' => $c['publish'],
            'features' => $c['features'],
        ], $cases);
        $jsResults = $this->runJsCalculator($jsConfig, $jsInputs);

        foreach ($cases as $i => $case) {
            [$expMin, $expMax, $expW, $expWMax] = $case['exp'];
            $result = $calculator->calculate(new MobileEstimateInput(
                idea: 'reservation',
                tier: $case['tier'],
                features: $case['features'],
                ios: $case['ios'],
                android: $case['android'],
                native: $case['native'],
                publish: $case['publish'],
            ));
            $js = $jsResults[$i];

            self::assertSame($expMin, $result->minHt, "Maquette mobile #$i PHP minHt");
            self::assertSame($expMax, $result->maxHt, "Maquette mobile #$i PHP maxHt");
            self::assertSame($expW, $result->minWeeks, "Maquette mobile #$i PHP minWeeks");
            self::assertSame($expWMax, $result->maxWeeks, "Maquette mobile #$i PHP maxWeeks");
            self::assertSame($expMin, $js['minHt'], "Maquette mobile #$i JS minHt");
            self::assertSame($expMax, $js['maxHt'], "Maquette mobile #$i JS maxHt");
            self::assertSame($expW, $js['minWeeks'], "Maquette mobile #$i JS minWeeks");
            self::assertSame($expWMax, $js['maxWeeks'], "Maquette mobile #$i JS maxWeeks");
        }
    }

    public function testPhpAndJsMatchAcrossSystemsTiersPublicationAndFeatures(): void
    {
        $settings = new MobileEstimateSettings($this->createSchemaContentReader(), $this->createPriceProvider());
        $calculator = new MobileEstimateCalculator($settings);

        $allFeatures = MobileEstimateSettings::FEATURES;
        $cases = [
            // Un seul système (iOS ou Android), sans publication, aucune fonction.
            ['tier' => 'premier-lancement', 'ios' => true, 'android' => false, 'native' => false, 'publish' => false, 'features' => []],
            ['tier' => 'premier-lancement', 'ios' => false, 'android' => true, 'native' => false, 'publish' => false, 'features' => []],
            // Deux systèmes partagés, avec publication, fonctions par défaut.
            ['tier' => 'application-complete', 'ios' => true, 'android' => true, 'native' => false, 'publish' => true, 'features' => MobileEstimateSettings::DEFAULT_FEATURES],
            // Natif (deux systèmes), toutes les fonctions, avec et sans publication.
            ['tier' => 'plateforme', 'ios' => true, 'android' => true, 'native' => true, 'publish' => true, 'features' => $allFeatures],
            ['tier' => 'plateforme', 'ios' => true, 'android' => true, 'native' => true, 'publish' => false, 'features' => $allFeatures],
            // Cas normalisé : native=true mais un seul système -> native devient false.
            ['tier' => 'premier-lancement', 'ios' => true, 'android' => false, 'native' => true, 'publish' => true, 'features' => ['comptes']],
            // Cas normalisé : ios=false et android=false -> ios devient true.
            ['tier' => 'premier-lancement', 'ios' => false, 'android' => false, 'native' => false, 'publish' => false, 'features' => []],
        ];

        $jsConfig = [
            'tiers' => array_values($settings->tiers('fr')),
            'features' => array_values($settings->features('fr')),
            'publishHt' => $settings->publicationPriceHt('fr'),
            'factors' => [
                'native' => MobileEstimateSettings::FACTOR_NATIVE,
                'shared' => MobileEstimateSettings::FACTOR_SHARED,
                'single' => MobileEstimateSettings::FACTOR_SINGLE,
            ],
        ];

        $normalizedForJs = array_map(static function (array $c): array {
            $norm = (new MobileEstimateInput('reservation', $c['tier'], $c['features'], $c['ios'], $c['android'], $c['native'], $c['publish']))->normalized();

            return [
                'tier' => $norm->tier,
                'ios' => $norm->ios,
                'android' => $norm->android,
                'native' => $norm->native,
                'publish' => $norm->publish,
                'features' => $norm->features,
            ];
        }, $cases);

        $jsResults = $this->runJsCalculator($jsConfig, $normalizedForJs);

        foreach ($cases as $i => $case) {
            $result = $calculator->calculate(new MobileEstimateInput(
                idea: 'reservation',
                tier: $case['tier'],
                features: $case['features'],
                ios: $case['ios'],
                android: $case['android'],
                native: $case['native'],
                publish: $case['publish'],
            ));
            $js = $jsResults[$i];

            self::assertSame($result->minHt, $js['minHt'], "Cas #$i minHt");
            self::assertSame($result->maxHt, $js['maxHt'], "Cas #$i maxHt");
            self::assertSame($result->minWeeks, $js['minWeeks'], "Cas #$i minWeeks");
            self::assertSame($result->maxWeeks, $js['maxWeeks'], "Cas #$i maxWeeks");
            self::assertGreaterThanOrEqual(3, $result->minWeeks);
        }
    }

    public function testNativeAndBothSystemsPricingOrder(): void
    {
        $settings = new MobileEstimateSettings($this->createSchemaContentReader(), $this->createPriceProvider());
        $calculator = new MobileEstimateCalculator($settings);

        $single = $calculator->calculate(new MobileEstimateInput('reservation', 'application-complete', [], true, false, false, false));
        $shared = $calculator->calculate(new MobileEstimateInput('reservation', 'application-complete', [], true, true, false, false));
        $native = $calculator->calculate(new MobileEstimateInput('reservation', 'application-complete', [], true, true, true, false));
        $withPublish = $calculator->calculate(new MobileEstimateInput('reservation', 'application-complete', [], true, true, true, true));

        self::assertLessThan($shared->minHt, $single->minHt);
        self::assertLessThan($native->minHt, $shared->minHt);
        self::assertLessThan($withPublish->minHt, $native->minHt);
        self::assertGreaterThan($shared->minWeeks, $native->minWeeks);
    }

    /**
     * @param array<string, mixed> $config
     * @param list<array<string, mixed>> $cases
     * @return list<array<string, mixed>>
     */
    private function runJsCalculator(array $config, array $cases): array
    {
        $jsFile = str_replace('\\', '/', dirname(__DIR__, 3) . '/public/assets/js/modules/mobile-estimate-calculator.js');
        $script = sprintf(
            "import { calculateMobileEstimate } from 'file:///%s';\n"
            . "const config = JSON.parse(process.argv[2]);\n"
            . "const cases = JSON.parse(process.argv[3]);\n"
            . "console.log(JSON.stringify(cases.map((c) => calculateMobileEstimate(config, { ...c, features: new Set(c.features) }))));\n",
            ltrim($jsFile, '/'),
        );

        $tmpFile = tempnam(sys_get_temp_dir(), 'pv_mob_');
        self::assertNotFalse($tmpFile);
        $mjsFile = $tmpFile . '.mjs';
        file_put_contents($mjsFile, $script);
        @unlink($tmpFile);

        try {
            $pipes = [];
            $proc = proc_open(['node', $mjsFile, json_encode($config, JSON_THROW_ON_ERROR), json_encode($cases, JSON_THROW_ON_ERROR)], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            self::assertIsResource($proc);
            fclose($pipes[0]);
            $stdout = (string) stream_get_contents($pipes[1]);
            $stderr = (string) stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            self::assertSame(0, proc_close($proc), 'Échec Node : ' . $stderr);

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
        $schema = require dirname(__DIR__, 3) . '/config/content/simulateur-mobile.php';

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
        return new class (self::MOBILE_PRICES) implements PriceProviderInterface {
            /** @param array<string, int> $prices */
            public function __construct(private readonly array $prices)
            {
            }

            public function planPrice(string $serviceCode, string $planCode): int
            {
                return $this->prices[$planCode] ?? 0;
            }

            public function startingPrice(string $serviceCode): int
            {
                return min($this->prices);
            }
        };
    }
}
