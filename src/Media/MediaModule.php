<?php

declare(strict_types=1);

namespace App\Media;

use App\Core\Config\Config;
use App\Core\Console\CommandInterface;
use App\Core\Container;
use App\Core\ModuleInterface;
use App\Core\Routing\RouteCollector;
use App\Core\Security\AccountRole;
use App\Localization\Contract\EnglishDataImporterInterface;
use App\Media\Command\OptimizeImagesCommand;
use App\Media\Contract\MediaStorageInterface;
use App\Media\Controller\Admin\MediaController;
use App\Media\Repository\MediaRepository;
use App\Media\Service\ImageInspector;
use App\Media\Service\ImageProcessor;
use App\Media\Service\MediaEnglishImporter;
use App\Media\Service\MediaStorage;

/**
 * Enregistre le stockage et le traitement des images dans public/media/.
 */
final class MediaModule implements ModuleInterface
{
    public function register(Container $container): void
    {
        $container->factory(MediaStorage::class, static function (Container $c): MediaStorage {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $paths = $config->array('paths');
            $publicDir = (string) ($paths['public'] ?? 'public');
            $mediaRoot = dirname(__DIR__, 2) . '/' . trim($publicDir, '/\\') . '/media';

            /** @var ImageInspector $inspector */
            $inspector = $c->get(ImageInspector::class);
            /** @var ImageProcessor $processor */
            $processor = $c->get(ImageProcessor::class);
            /** @var MediaRepository $repository */
            $repository = $c->get(MediaRepository::class);

            return new MediaStorage($mediaRoot, $inspector, $processor, $repository);
        });

        $container->bind(MediaStorageInterface::class, MediaStorage::class);
        $container->tag(EnglishDataImporterInterface::class, MediaEnglishImporter::class);
        $container->factory(OptimizeImagesCommand::class, static function (Container $c): OptimizeImagesCommand {
            /** @var Config $config */
            $config = $c->get(Config::class);
            $publicDir = trim((string) ($config->array('paths')['public'] ?? 'public'), '/\\');
            $publicRoot = dirname(__DIR__, 2) . '/' . $publicDir;

            return new OptimizeImagesCommand(
                $c->get(MediaRepository::class),
                $publicRoot . '/assets/images',
                $publicRoot . '/media',
            );
        });
        $container->tag(CommandInterface::class, OptimizeImagesCommand::class);
    }

    public function routes(RouteCollector $routes): void
    {
        $routes->add('admin_media_upload', ['POST'], '/admin/medias', [MediaController::class, 'upload'], AccountRole::Editor);
    }
}
