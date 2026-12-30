<?php

declare(strict_types=1);

namespace App\Content;

use App\Catalog\Contract\PriceProviderInterface;
use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\TokenValidatorInterface;
use App\Content\Repository\ContentValueRepository;
use App\Content\Schema\SchemaLoader;
use App\Content\Service\ContentReader;
use App\Content\Service\TokenReplacer;
use App\Content\View\ContentHelper;
use App\Core\Config\Config;
use App\Core\Container;
use App\Core\Log\Logger;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\HtmlSanitizer;
use App\Core\View\ViewHelperInterface;
use App\Localization\Contract\LocaleProviderInterface;
use App\Media\Contract\MediaStorageInterface;
use App\Settings\Contract\SettingsInterface;
use App\Shared\Text\FrenchTypography;

/**
 * Enregistre le chargeur de schémas, le lecteur de contenus et ses fonctions de vue.
 */
final class ContentModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->factory(SchemaLoader::class, static function (Container $c): SchemaLoader {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $configDir = (string) ($config->array('paths')['config'] ?? 'config');

            return new SchemaLoader(dirname(__DIR__, 2) . '/' . trim($configDir, '/\\') . '/content');
        });

        $container->factory(TokenReplacer::class, static function (Container $c): TokenReplacer {
            /** @var Config $config */
            $config = $c->get(Config::class);
            /** @var PriceProviderInterface $prices */
            $prices = $c->get(PriceProviderInterface::class);
            /** @var SettingsInterface $settings */
            $settings = $c->get(SettingsInterface::class);
            /** @var Logger $logger */
            $logger = $c->get(Logger::class);

            return new TokenReplacer($prices, $settings, $logger, $config->string('env', 'production'));
        });

        $this->registerReaderAndHelper($container);
        $container->bind(ContentReaderInterface::class, ContentReader::class);
        $container->bind(TokenValidatorInterface::class, TokenReplacer::class);
        $container->tag(ViewHelperInterface::class, ContentHelper::class);
    }

    public function routes(RouteCollector $routes): void
    {
    }

    private function registerReaderAndHelper(Container $container): void
    {
        $container->factory(ContentReader::class, static function (Container $c): ContentReader {
            /** @var Config $config */
            $config = $c->get(Config::class);
            /** @var SchemaLoader $schemas */
            $schemas = $c->get(SchemaLoader::class);
            /** @var ContentValueRepository $repository */
            $repository = $c->get(ContentValueRepository::class);
            /** @var LocaleProviderInterface $locales */
            $locales = $c->get(LocaleProviderInterface::class);
            /** @var TokenReplacer $tokens */
            $tokens = $c->get(TokenReplacer::class);
            /** @var HtmlSanitizer $sanitizer */
            $sanitizer = $c->get(HtmlSanitizer::class);
            /** @var Logger $logger */
            $logger = $c->get(Logger::class);

            return new ContentReader(
                schemas: $schemas,
                repository: $repository,
                locales: $locales,
                tokens: $tokens,
                sanitizer: $sanitizer,
                logger: $logger,
                env: $config->string('env', 'production'),
            );
        });

        $container->factory(ContentHelper::class, static function (Container $c): ContentHelper {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $publicDir = (string) ($config->array('paths')['public'] ?? 'public');
            $imagesRoot = dirname(__DIR__, 2) . '/' . trim($publicDir, '/\\') . '/assets/images';
            /** @var ContentReader $reader */
            $reader = $c->get(ContentReader::class);
            /** @var SettingsInterface $settings */
            $settings = $c->get(SettingsInterface::class);
            /** @var MediaStorageInterface $media */
            $media = $c->get(MediaStorageInterface::class);
            /** @var FrenchTypography $typography */
            $typography = $c->get(FrenchTypography::class);

            return new ContentHelper(
                reader: $reader,
                settings: $settings,
                media: $media,
                typography: $typography,
                assetsImagesRoot: $imagesRoot,
                env: $config->string('env', 'production'),
                release: $config->string('release', ''),
            );
        });
    }
}
