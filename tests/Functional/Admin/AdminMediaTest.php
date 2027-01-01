<?php

declare(strict_types=1);

namespace App\Tests\Functional\Admin;

use App\Core\Security\AccountRole;
use App\Media\Controller\Admin\MediaController;
use App\Media\Service\MediaStorage;
use App\Tests\Functional\AdminFunctionalTestCase;
use RuntimeException;

/**
 * Vérifie la route d'envoi média (droits, CSRF, erreurs 422) et MediaStorage::importFile (DB + disque).
 */
final class AdminMediaTest extends AdminFunctionalTestCase
{
    /** @var list<int> */
    private array $mediaIdsToClean = [];
    /** @var list<string> */
    private array $tmpFiles = [];

    protected function setUp(): void
    {
        $this->setUpAdmin();
    }

    protected function tearDown(): void
    {
        $storage = $this->container->get(MediaStorage::class);
        foreach ($this->mediaIdsToClean as $id) {
            $storage->delete($id);
        }
        foreach ($this->tmpFiles as $tmp) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
        $this->mediaIdsToClean = [];
        $this->tmpFiles = [];
        $this->tearDownAdmin();
    }

    public function testUploadProtectionsAndInvalidFile(): void
    {
        $this->assertUnauthenticatedRedirects('POST', '/admin/medias');
        $this->assertCsrfRejected('/admin/medias', ['alt' => 'Test']);
        $this->assertRouteRole('admin_media_upload', AccountRole::Editor);

        $controller = $this->container->get(MediaController::class);
        $missingFile = $controller->upload($this->makeRequest('POST', '/admin/medias', [], ['alt' => 'Texte alt']));
        self::assertSame(422, $missingFile->statusCode());
        $data = json_decode($missingFile->content(), true);
        self::assertIsArray($data);
        self::assertFalse($data['ok'] ?? true);
        self::assertNotSame('', (string) ($data['error'] ?? ''));
    }

    public function testMediaStorageImportsValidPngAndRejectsMissingFile(): void
    {
        $storage = $this->container->get(MediaStorage::class);

        $pngPath = sys_get_temp_dir() . '/pv_media_test_' . bin2hex(random_bytes(6)) . '.png';
        $this->tmpFiles[] = $pngPath;
        $img = imagecreatetruecolor(80, 60);
        self::assertNotFalse($img);
        imagepng($img, $pngPath);

        $media = $storage->importFile($pngPath, 'fr', 'Image test médiathèque');
        $this->mediaIdsToClean[] = $media->id;

        self::assertSame('image/webp', $media->mime);
        self::assertSame(80, $media->width);
        self::assertSame(60, $media->height);
        self::assertSame('Image test médiathèque', $storage->findAlt($media->id, 'fr'));
        $storage->saveAlt($media->id, 'en', 'Test media image');
        self::assertSame('Test media image', $storage->findAlt($media->id, 'en'));
        $storage->saveAlt($media->id, 'en', '');
        self::assertNull($storage->findAlt($media->id, 'en'));
        self::assertStringContainsString('/media/' . $media->path, $storage->srcset($media->path, $media->width));

        $storage->delete($media->id);
        $this->mediaIdsToClean = [];
        self::assertNull($storage->find($media->id));

        $this->expectException(RuntimeException::class);
        $storage->importFile($pngPath . '.missing', 'fr', 'Inexistant');
    }
}
