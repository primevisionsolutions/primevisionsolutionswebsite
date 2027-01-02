<?php

declare(strict_types=1);

namespace App\Content;

use App\Account\Contract\CurrentAccountInterface;
use App\Activity\Contract\ActivityLoggerInterface;
use App\Blog\Contract\PublishedArticleUrlCheckerInterface;
use App\Catalog\Contract\PriceProviderInterface;
use App\Chatbot\Contract\KnowledgeSourceInterface;
use App\Content\Command\SyncSeoContentCommand;
use App\Content\Contract\ContentReaderInterface;
use App\Content\Contract\ContentSchemaProviderInterface;
use App\Content\Contract\RawContentReaderInterface;
use App\Content\Contract\TokenReplacerInterface;
use App\Content\Contract\TokenValidatorInterface;
use App\Content\Controller\Admin\ContentController;
use App\Content\Repository\ContentValueRepository;
use App\Content\Schema\LocalePackLoader;
use App\Content\Schema\SchemaLoader;
use App\Content\Service\ContentKnowledgeSource;
use App\Content\Service\ContentReader;
use App\Content\Service\ContentValueValidator;
use App\Content\Service\ContentWriter;
use App\Content\Service\TokenReplacer;
use App\Content\View\ContentHelper;
use App\Core\Config\Config;
use App\Core\Console\CommandInterface;
use App\Core\Container;
use App\Core\Database\Database;
use App\Core\Log\Logger;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Core\Security\HtmlSanitizer;
use App\Core\View\ViewHelperInterface;
use App\Localization\Contract\LocaleProviderInterface;
use App\Media\Contract\MediaStorageInterface;
use App\Portfolio\Contract\ProjectSeoTitleSyncInterface;
use App\Settings\Contract\SettingsInterface;
use App\Shared\Text\AdminTranslations;
use App\Shared\Text\FrenchTypography;

/**
 * Enregistre le chargeur de schémas, le lecteur/éditeur de contenus et ses fonctions de vue.
 */
final class ContentModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->factory(ContentKnowledgeSource::class, static function (Container $c): ContentKnowledgeSource {
            /** @var array<string, array<int|string, string|list<string>>> $sources */
            $sources = require dirname(__DIR__, 2) . '/config/chatbot_sources.php';

            return new ContentKnowledgeSource($c->get(SchemaLoader::class), $c->get(ContentValueRepository::class), $c->get(TokenReplacer::class), $sources, $c->get(LocalePackLoader::class));
        });
        $container->tag(KnowledgeSourceInterface::class, ContentKnowledgeSource::class);
        $container->factory(SchemaLoader::class, static function (Container $c): SchemaLoader {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $configDir = (string) ($config->array('paths')['config'] ?? 'config');

            return new SchemaLoader(dirname(__DIR__, 2) . '/' . trim($configDir, '/\\') . '/content');
        });
        $container->factory(LocalePackLoader::class, static function (Container $c): LocalePackLoader {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $configDir = (string) ($config->array('paths')['config'] ?? 'config');

            return new LocalePackLoader(dirname(__DIR__, 2) . '/' . trim($configDir, '/\\') . '/content');
        });
        $container->factory(TokenReplacer::class, static function (Container $c): TokenReplacer {
            /** @var Config $config */
            $config = $c->get(Config::class);

            return new TokenReplacer($c->get(PriceProviderInterface::class), $c->get(SettingsInterface::class), $c->get(Logger::class), $config->string('env', 'production'), $c->get(LocaleProviderInterface::class));
        });
        $this->registerReader($container);
        $this->registerHelper($container);
        $this->registerWriter($container);
        $container->bind(ContentReaderInterface::class, ContentReader::class);
        $container->bind(RawContentReaderInterface::class, ContentReader::class);
        $container->bind(ContentSchemaProviderInterface::class, SchemaLoader::class);
        $container->bind(TokenReplacerInterface::class, TokenReplacer::class);
        $container->bind(TokenValidatorInterface::class, TokenReplacer::class);
        $container->tag(ViewHelperInterface::class, ContentHelper::class);
        $container->factory(SyncSeoContentCommand::class, static function (Container $c): SyncSeoContentCommand {
            /** @var array{content: list<array{key: string, locale: string, old: string, new: string}>, project_seo_titles: array<string, array<string, string>>} $migrations */
            $migrations = require dirname(__DIR__, 2) . '/config/seo_content_migrations.php';

            return new SyncSeoContentCommand(
                $c->get(ContentValueRepository::class),
                $c->get(ProjectSeoTitleSyncInterface::class),
                $migrations['content'],
                $migrations['project_seo_titles'],
            );
        });
        $container->tag(CommandInterface::class, SyncSeoContentCommand::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_content_index', ['GET'], '/admin/textes', [ContentController::class, 'index'], AccountRole::Editor);
        $routes->add('admin_content_edit', ['GET'], '/admin/textes/{page:[a-z0-9-]+}', [ContentController::class, 'edit'], AccountRole::Editor);
        $routes->add('admin_content_update', ['POST'], '/admin/textes/{page:[a-z0-9-]+}', [ContentController::class, 'update'], AccountRole::Editor);
    }

    private function registerReader(Container $container): void
    {
        $container->factory(ContentReader::class, static function (Container $c): ContentReader {
            /** @var Config $config */
            $config = $c->get(Config::class);

            return new ContentReader(
                schemas: $c->get(SchemaLoader::class), repository: $c->get(ContentValueRepository::class),
                locales: $c->get(LocaleProviderInterface::class), tokens: $c->get(TokenReplacer::class),
                sanitizer: $c->get(HtmlSanitizer::class), logger: $c->get(Logger::class),
                env: $config->string('env', 'production'),
                articleUrls: $c->get(PublishedArticleUrlCheckerInterface::class),
                localePacks: $c->get(LocalePackLoader::class),
            );
        });
    }

    private function registerHelper(Container $container): void
    {
        $container->factory(ContentHelper::class, static function (Container $c): ContentHelper {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $publicDir = (string) ($config->array('paths')['public'] ?? 'public');

            return new ContentHelper(
                reader: $c->get(ContentReader::class), settings: $c->get(SettingsInterface::class),
                media: $c->get(MediaStorageInterface::class), typography: $c->get(FrenchTypography::class),
                assetsImagesRoot: dirname(__DIR__, 2) . '/' . trim($publicDir, '/\\') . '/assets/images',
                env: $config->string('env', 'production'), release: $config->string('release', ''),
                locales: $c->get(LocaleProviderInterface::class),
            );
        });
    }

    private function registerWriter(Container $container): void
    {
        $container->factory(ContentValueValidator::class, static function (Container $c): ContentValueValidator {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $publicDir = trim((string) ($config->array('paths')['public'] ?? 'public'), '/\\');
            $root = dirname(__DIR__, 2) . '/' . $publicDir;

            return new ContentValueValidator(
                tokens: $c->get(TokenValidatorInterface::class),
                sanitizer: $c->get(HtmlSanitizer::class),
                translations: $c->get(AdminTranslations::class),
                assetsImagesRoot: $root . '/assets/images',
                mediaRoot: $root . '/media',
            );
        });
        $container->factory(ContentWriter::class, static fn (Container $c): ContentWriter => new ContentWriter(
            database: $c->get(Database::class), schemas: $c->get(SchemaLoader::class),
            repository: $c->get(ContentValueRepository::class), locales: $c->get(LocaleProviderInterface::class),
            validator: $c->get(ContentValueValidator::class),
            activity: $c->get(ActivityLoggerInterface::class), currentAccount: $c->get(CurrentAccountInterface::class),
            localePacks: $c->get(LocalePackLoader::class),
        ));
    }
}
