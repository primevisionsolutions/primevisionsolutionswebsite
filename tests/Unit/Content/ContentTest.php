<?php

declare(strict_types=1);

namespace App\Tests\Unit\Content;

use App\Catalog\Contract\PriceProviderInterface;
use App\Content\Enum\FieldType;
use App\Content\Repository\ContentValueRepository;
use App\Content\Schema\FieldDefinition;
use App\Content\Schema\SchemaLoader;
use App\Content\Service\ContentReader;
use App\Content\Service\ContentValueValidator;
use App\Content\Service\TokenReplacer;
use App\Core\Database\Database;
use App\Core\Log\Logger;
use App\Core\Security\HtmlSanitizer;
use App\Localization\Contract\LocaleProviderInterface;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Shared\Text\AdminTranslations;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Vérifie le repli de langue, la gestion des clés inconnues, les repères de prix/contact et le HTML dangereux.
 */
final class ContentTest extends TestCase
{
    private string $tempLogDir = '';

    protected function setUp(): void
    {
        $this->tempLogDir = sys_get_temp_dir() . '/pv_content_test_' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempLogDir)) {
            foreach (glob($this->tempLogDir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->tempLogDir);
        }
    }

    public function testTokenReplacerFormatsPriceAndContactTokens(): void
    {
        $replacer = $this->createReplacer('local');
        self::assertSame(
            "Dès 1\u{00A0}490\u{00A0}€ — 01 23 45 67 89 — contact@example.invalid",
            $replacer->replace('Dès [prix:web.professionnel] — [contact:telephone] — [contact:email]'),
        );
        self::assertSame("790\u{00A0}€", $replacer->replace('[prix:web]'));
    }

    public function testTokenReplacerRejectsUnknownTokensInLocalAndStripsInProduction(): void
    {
        $local = $this->createReplacer('local');
        $this->expectException(InvalidArgumentException::class);
        $local->replace('Test [prix:inconnu.foo]');
    }

    public function testTokenReplacerStripsUnknownTokenInProduction(): void
    {
        $prod = $this->createReplacer('production');
        self::assertSame('Avant  après', $prod->replace('Avant [prix:inconnu.foo] après'));
    }

    public function testLanguageFallbackAndUnknownKey(): void
    {
        $reader = $this->createReaderWithCache(
            cache: [
                'accueil' => [
                    'ouverture' => [
                        'titre_ligne_1' => [
                            'fr' => 'Titre FR',
                            'en' => 'Title EN',
                        ],
                    ],
                ],
            ],
            env: 'production',
        );

        self::assertSame('Title EN', $reader->text('accueil.ouverture.titre_ligne_1', 'en'));
        // Langue italienne absente -> repli vers le français.
        self::assertSame('Titre FR', $reader->text('accueil.ouverture.titre_ligne_1', 'it'));
        // Clé inconnue en production -> chaîne vide sans exception.
        self::assertSame('', $reader->text('accueil.inexistant.champ', 'fr'));
    }

    public function testUnknownKeyThrowsInLocalEnvironment(): void
    {
        $reader = $this->createReaderWithCache([], 'local');
        $this->expectException(InvalidArgumentException::class);
        $reader->text('accueil.inexistant.champ', 'fr');
    }

    public function testContentValueValidatorSanitizesDangerousRichtextAndRejectsBadLinks(): void
    {
        $root = dirname(__DIR__, 3);
        $validator = new ContentValueValidator(
            tokens: $this->createReplacer('local'),
            sanitizer: new HtmlSanitizer(),
            translations: new AdminTranslations($root . '/translations'),
            assetsImagesRoot: $root . '/public/assets/images',
            mediaRoot: $root . '/public/media',
        );

        $richField = new FieldDefinition(
            key: 'test.sec.body',
            type: FieldType::Richtext,
            label: 'Corps',
            default: '',
        );

        $clean = $validator->validateAndSanitize($richField, '<p>Bonjour</p><script>alert(1)</script><img src=x onerror=alert(2)>');
        self::assertIsString($clean);
        self::assertStringContainsString('<p>Bonjour</p>', $clean);
        self::assertStringNotContainsString('<script', $clean);
        self::assertStringNotContainsString('onerror', $clean);

        $linkField = new FieldDefinition(
            key: 'test.sec.link',
            type: FieldType::Link,
            label: 'Lien',
            default: ['label' => '', 'url' => ''],
        );

        $this->expectException(InvalidArgumentException::class);
        $validator->validateAndSanitize($linkField, ['label' => 'Piège', 'url' => 'javascript:alert(1)']);
    }

    /**
     * @param array<string, array<string, array<string, array<string, mixed>>>> $cache
     */
    private function createReaderWithCache(array $cache, string $env): ContentReader
    {
        $root = dirname(__DIR__, 3);
        $dummyDb = new Database('127.0.0.1', 3306, 'unused_test', 'root', '');
        $repo = new ContentValueRepository($dummyDb);
        $locales = new class () implements LocaleProviderInterface {
            private \App\Localization\Entity\Locale $fr;

            public function __construct()
            {
                $this->fr = new \App\Localization\Entity\Locale(
                    1,
                    'fr',
                    'Français',
                    true,
                    true,
                    true,
                    1,
                    '2027-01-01 00:00:00',
                    '2027-01-01 00:00:00',
                );
            }

            public function all(): array
            {
                return [$this->fr];
            }

            public function active(): array
            {
                return [$this->fr];
            }

            public function indexable(): array
            {
                return [$this->fr];
            }

            public function default(): \App\Localization\Entity\Locale
            {
                return $this->fr;
            }

            public function current(): string
            {
                return 'fr';
            }

            public function exists(string $code): bool
            {
                return in_array($code, ['fr', 'en', 'it'], true);
            }
        };

        $reader = new ContentReader(
            schemas: new SchemaLoader($root . '/config/content'),
            repository: $repo,
            locales: $locales,
            tokens: $this->createReplacer($env),
            sanitizer: new HtmlSanitizer(),
            logger: new Logger($this->tempLogDir),
            env: $env,
        );

        // Préremplit pageCache au format retourné par ContentValueRepository::findByPage().
        $formatted = [];
        foreach ($cache as $page => $sections) {
            foreach ($sections as $section => $fields) {
                foreach ($fields as $field => $byLocale) {
                    foreach ($byLocale as $locale => $value) {
                        $formatted[$page]["{$page}.{$section}.{$field}"][$locale] = $value;
                    }
                }
            }
        }
        $prop = new ReflectionProperty($reader, 'pageCache');
        $prop->setValue($reader, $formatted);

        return $reader;
    }

    private function createReplacer(string $env): TokenReplacer
    {
        $prices = new class () implements PriceProviderInterface {
            public function planPrice(string $serviceCode, string $planCode): int
            {
                if ($serviceCode === 'web' && $planCode === 'professionnel') {
                    return 1490;
                }
                throw new \RuntimeException('Inconnu');
            }

            public function startingPrice(string $serviceCode): int
            {
                if ($serviceCode === 'web') {
                    return 790;
                }
                throw new \RuntimeException('Inconnu');
            }
        };

        $settings = new class () implements SettingsInterface {
            public function get(SettingKey $key): string|bool
            {
                return match ($key) {
                    SettingKey::ContactPhone => '01 23 45 67 89',
                    SettingKey::ContactEmail => 'contact@example.invalid',
                    default => '',
                };
            }

            public function set(SettingKey $key, string|bool $value): void
            {
            }
        };

        return new TokenReplacer($prices, $settings, new Logger($this->tempLogDir), $env);
    }
}
