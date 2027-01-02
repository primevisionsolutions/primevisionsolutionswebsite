<?php

declare(strict_types=1);

namespace App\Tests\Functional\Media;

use App\Activity\Contract\ActivityLoggerInterface;
use App\Core\Http\Request;
use App\Core\Http\UploadedFile;
use App\Media\Controller\Admin\MediaController;
use App\Media\Repository\MediaRepository;
use App\Media\Service\ImageInspector;
use App\Media\Service\ImageProcessor;
use App\Media\Service\MediaStorage;
use App\Shared\Http\RequestInput;
use App\Shared\Text\AdminTranslations;
use App\Tests\Functional\AdminFunctionalTestCase;
use App\Tests\Support\EmptyDisk;
use App\Tests\Support\Fakes;
use ReflectionMethod;
use Throwable;

/**
 * Dépose de vraies images dans un dossier temporaire et vérifie leur conversion et leurs refus.
 */
final class MediaJourneyTest extends AdminFunctionalTestCase
{
    private string $dir = '';
    private string $memoryLimit = '';

    protected function setUp(): void
    {
        $this->setUpAdmin();
        $this->memoryLimit = (string) ini_get('memory_limit');
        $this->dir = sys_get_temp_dir() . '/pv-media-' . bin2hex(random_bytes(5));
        mkdir($this->dir . '/media', 0777, true);
    }

    protected function tearDown(): void
    {
        ini_set('memory_limit', $this->memoryLimit);
        Fakes::reset();
        foreach ($this->container->get(MediaRepository::class)->findAll() as $media) {
            if (is_file($this->dir . '/media/' . $media->path)) {
                $this->storage()->delete($media->id);
            }
        }
        $this->remove($this->dir);
        $this->tearDownAdmin();
    }

    private function remove(string $path): void
    {
        if (is_dir($path)) {
            foreach (array_diff(scandir($path) ?: [], ['.', '..']) as $entry) {
                $this->remove($path . '/' . $entry);
            }
            rmdir($path);

            return;
        }
        unlink($path);
    }

    private function storage(): MediaStorage
    {
        return new MediaStorage(
            $this->dir . '/media',
            new ImageInspector(),
            new ImageProcessor(),
            $this->container->get(MediaRepository::class),
        );
    }

    private function image(string $name, int $width, int $height, ?int $orientation = null): string
    {
        $path = $this->dir . '/' . $name;
        $image = imagecreatetruecolor($width, $height);
        self::assertNotFalse($image);
        match (pathinfo($name, PATHINFO_EXTENSION)) {
            'png' => imagepng($image, $path),
            'webp' => imagewebp($image, $path),
            default => imagejpeg($image, $path),
        };
        if ($orientation !== null) {
            // Bloc EXIF minimal : une seule entrée, l'orientation de l'appareil.
            $tiff = "II*\0" . pack('Vv', 8, 1) . pack('vvVvv', 0x0112, 3, 1, $orientation, 0) . pack('V', 0);
            $exif = "Exif\0\0" . $tiff;
            $jpeg = (string) file_get_contents($path);
            file_put_contents($path, substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2));
        }

        return $path;
    }

    private function file(string $name, string $content): string
    {
        file_put_contents($this->dir . '/' . $name, $content);

        return $this->dir . '/' . $name;
    }

    private function pngHeader(int $width, int $height): string
    {
        $data = pack('NN', $width, $height) . "\x08\x02\x00\x00\x00";

        return "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . $data . pack('N', crc32('IHDR' . $data));
    }

    private function fails(callable $call): string
    {
        set_error_handler(static fn (): bool => true);
        try {
            $call();
        } catch (Throwable $exception) {
            return $exception->getMessage();
        } finally {
            restore_error_handler();
        }
        self::fail('Un refus était attendu.');
    }

    public function testImportResizeAndDelete(): void
    {
        $storage = $this->storage();
        $media = $storage->importFile($this->image('grande.jpg', 2600, 400), 'fr', ' Une image ');

        self::assertSame('image/webp', $media->mime);
        self::assertSame(1600 < $media->width, true);
        self::assertStringContainsString(',', $storage->srcset($media->path, $media->width));
        self::assertSame('Une image', $storage->findAlt($media->id, 'fr'));
        $storage->saveAlt($media->id, 'en', 'A picture');
        $storage->saveAlt($media->id, 'en', ' ');
        self::assertNull($storage->findAlt($media->id, 'en'));
        self::assertNotNull($storage->find($media->id));

        $repository = $this->container->get(MediaRepository::class);
        self::assertSame($media->id, $repository->findByPath('/' . $media->path)?->id);
        self::assertNull($repository->findByPath('absent.webp'));

        $storage->delete($media->id);
        $storage->delete($media->id);
        self::assertFileDoesNotExist($this->dir . '/media/' . $media->path);

        foreach (['petite.png', 'petite.webp'] as $name) {
            self::assertSame(40, $storage->importFile($this->image($name, 40, 20))->width);
        }
        foreach (range(1, 8) as $orientation) {
            $turned = $storage->importFile($this->image("o$orientation.jpg", 40, 20, $orientation));
            self::assertSame($orientation >= 5 ? 20 : 40, $turned->width);
        }
    }

    public function testRefusedFiles(): void
    {
        $storage = $this->storage();
        $this->fails(fn () => $storage->importFile($this->dir . '/absente.png'));
        $this->fails(fn () => $storage->store(new UploadedFile('a.png', '', 'image/png', 0, UPLOAD_ERR_NO_FILE)));

        $inspector = new ImageInspector();
        $files = [
            $this->dir . '/absente',
            $this->file('vide', ''),
            $this->file('texte', 'bonjour'),
            $this->file('abime.png', "\x89PNG\r\n\x1a\n" . str_repeat('x', 40)),
            $this->file('abime.jpg', "\xFF\xD8\xFF\xE0" . str_repeat("\0", 40)),
            $this->file('large.png', $this->pngHeader(9000, 10)),
            $this->file('enorme.png', $this->pngHeader(7000, 6000)),
        ];
        foreach ($files as $file) {
            self::assertNotSame('', $this->fails(fn () => $inspector->inspect($file)));
        }
    }

    public function testProcessingFailuresLeaveNothingBehind(): void
    {
        $processor = new ImageProcessor();
        $png = $this->image('source.png', 1200, 300);

        $this->fails(fn () => $processor->processToWebp($png, 'image/gif', $this->dir . '/media', 'a'));
        $this->fails(fn () => $processor->processToWebp($png, 'image/png', $png . '/sous-dossier', 'a'));

        // La variante ne peut pas s'écrire : l'image principale déjà produite est retirée.
        mkdir($this->dir . '/media/b-480.webp');
        $this->fails(fn () => $processor->processToWebp($png, 'image/png', $this->dir . '/media', 'b'));
        self::assertFileDoesNotExist($this->dir . '/media/b.webp');

        // Le fichier est converti, mais son enregistrement en base échoue.
        $this->fails(fn () => $this->storage()->importFile($png, str_repeat('x', 300), 'Texte'));

        foreach ([(string) (memory_get_usage(true) + 1024), '900000K', '1G', '-1'] as $limit) {
            ini_set('memory_limit', $limit);
            try {
                $processor->processToWebp($png, 'image/png', $this->dir . '/media', 'c');
            } catch (Throwable $exception) {
                self::assertStringContainsString('Mémoire', $exception->getMessage());
            }
        }
    }

    public function testImpossibleCanvasAndUnwrittenFile(): void
    {
        $processor = new ImageProcessor();
        $canvas = new ReflectionMethod(ImageProcessor::class, 'createTransparentCanvas');
        $this->fails(fn () => $canvas->invoke($processor, 0, 10));
        $this->fails(fn () => $canvas->invoke($processor, 1000000, 1000000));

        // Un disque qui accepte l'écriture sans rien garder : le fichier vide est refusé.
        stream_wrapper_register('vide', EmptyDisk::class);
        try {
            $png = $this->image('source.png', 20, 20);
            self::assertStringContainsString('vide', $this->fails(fn () => $processor->processToWebp($png, 'image/png', 'vide://media', 'a')));
        } finally {
            stream_wrapper_unregister('vide');
        }

        ini_set('memory_limit', '1G');
        $this->fails(fn () => $processor->processToWebp($this->file('texte.png', 'x'), 'image/png', $this->dir . '/media', 'd'));
    }

    public function testUploadFromTheEditor(): void
    {
        Fakes::acceptUploads();
        $controller = new MediaController(
            $this->storage(),
            $this->container->get(ActivityLoggerInterface::class),
            $this->container->get(RequestInput::class),
            $this->container->get(AdminTranslations::class),
        );
        $upload = function (?string $path, array $post) use ($controller): int {
            $files = $path === null ? [] : ['file' => new UploadedFile(basename($path), $path, 'image/png', 1, UPLOAD_ERR_OK)];
            $request = new Request('POST', '/admin/media', [], $post, [], ['host' => 'localhost'], $files, '', '127.0.0.1', false);

            return $controller->upload($request)->statusCode();
        };
        $png = $this->image('envoi.png', 30, 30);

        self::assertSame(422, $upload(null, ['alt' => 'x']));
        self::assertSame(422, $upload($png, ['alt' => ' ']));
        self::assertSame(422, $upload($this->file('faux.png', 'x'), ['alt' => 'x']));
        self::assertSame(201, $upload($png, ['alt' => 'Carré', 'locale' => 'zz']));
    }
}
