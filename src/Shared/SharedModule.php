<?php

declare(strict_types=1);

namespace App\Shared;

use App\Core\Config\Config;
use App\Core\Console\CommandInterface;
use App\Core\Container;
use App\Core\Http\SafeHttpClient;
use App\Core\Log\Logger;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\View\ViewFactory;
use App\Shared\Command\ExportProductionCommand;
use App\Shared\Command\ImportLegacyCommand;
use App\Shared\Export\ProductionContentInspector;
use App\Shared\Export\ProductionSqlDumpBuilder;
use App\Shared\Legacy\LegacyCvCopier;
use App\Shared\Legacy\LegacyRecordMapper;
use App\Shared\Pdf\PdfRenderer;
use App\Shared\Repository\LegacySourceRepository;
use App\Shared\Repository\LegacyTargetRepository;
use App\Shared\Security\ClientKey;
use App\Shared\Security\HumanVerifierInterface;
use App\Shared\Security\TurnstileVerifier;
use App\Shared\Text\AdminTranslations;

/**
 * Enregistre les services transverses partagés par l'ensemble des modules.
 */
final class SharedModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->factory(HumanVerifierInterface::class, static function (Container $c): HumanVerifierInterface {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $turnstile = $config->array('turnstile');
            /** @var SafeHttpClient $httpClient */
            $httpClient = $c->get(SafeHttpClient::class);
            /** @var Logger $logger */
            $logger = $c->get(Logger::class);

            return new TurnstileVerifier(
                secretKey: (string) ($turnstile['secret'] ?? ''),
                env: $config->string('env', 'production'),
                httpClient: $httpClient,
                logger: $logger,
            );
        });

        $container->factory(ClientKey::class, static function (Container $c): ClientKey {
            /** @var Config $config */
            $config = $c->get(Config::class);

            return new ClientKey(
                secret: $config->string('secret', ''),
                env: $config->string('env', 'production'),
            );
        });

        $container->factory(AdminTranslations::class, static function (Container $c): AdminTranslations {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $dir = ltrim((string) ($paths['translations'] ?? 'translations'), '/\\');

            return new AdminTranslations(dirname(__DIR__, 2) . '/' . $dir . '/admin.fr.php');
        });

        $container->factory(PdfRenderer::class, static function (Container $c): PdfRenderer {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $root = dirname(__DIR__, 2);
            $templatesDir = $root . '/' . ltrim((string) ($paths['templates'] ?? 'templates'), '/\\');
            $cacheDir = $root . '/' . ltrim((string) ($paths['cache'] ?? 'var/cache'), '/\\') . '/dompdf';

            return new PdfRenderer(
                $c->get(ViewFactory::class),
                $templatesDir,
                $cacheDir,
            );
        });

        $container->factory(ProductionContentInspector::class, static function (Container $c): ProductionContentInspector {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $publicDir = ltrim((string) ($paths['public'] ?? 'public'), '/\\');

            return new ProductionContentInspector(dirname(__DIR__, 2) . '/' . $publicDir . '/media');
        });

        $container->factory(ExportProductionCommand::class, static function (Container $c): ExportProductionCommand {
            return new ExportProductionCommand(
                dumpBuilder: $c->get(ProductionSqlDumpBuilder::class),
                inspector: $c->get(ProductionContentInspector::class),
                projectRoot: dirname(__DIR__, 2),
            );
        });

        $container->factory(LegacyCvCopier::class, static function (Container $c): LegacyCvCopier {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $cvDir = ltrim((string) ($paths['cv_storage'] ?? 'var/storage/cv'), '/\\');

            return new LegacyCvCopier(dirname(__DIR__, 2) . '/' . $cvDir);
        });

        $container->factory(ImportLegacyCommand::class, static function (Container $c): ImportLegacyCommand {
            /** @var Config $config */
            $config = $c->get(Config::class);

            return new ImportLegacyCommand(
                sourceRepository: $c->get(LegacySourceRepository::class),
                targetRepository: $c->get(LegacyTargetRepository::class),
                mapper: $c->get(LegacyRecordMapper::class),
                cvCopier: $c->get(LegacyCvCopier::class),
                logger: $c->get(Logger::class),
                mainDbConfig: $config->array('db'),
                env: $config->string('env', 'production'),
                projectRoot: dirname(__DIR__, 2),
            );
        });

        $container->tag(CommandInterface::class, ExportProductionCommand::class, ImportLegacyCommand::class);
    }

    public function routes(RouteCollector $routes): void
    {
    }
}
