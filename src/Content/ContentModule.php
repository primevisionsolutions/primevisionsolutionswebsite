<?php

declare(strict_types=1);

namespace App\Content;

use App\Content\Contract\ContentReaderInterface;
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
            $paths = $config->array('paths');
            $configDir = (string) ($paths['config'] ?? 'config');

            return new SchemaLoader(dirname(__DIR__, 2) . '/' . trim($configDir, '/\\') . '/content');
        });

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

        $container->bind(ContentReaderInterface::class, ContentReader::class);
        $container->tag(ViewHelperInterface::class, ContentHelper::class);
    }

    public function routes(RouteCollector $routes): void
    {
    }
}
