<?php

declare(strict_types=1);

namespace App\Tests\Unit\Media;

use App\Media\Service\ImageProcessor;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Vérifie la conversion WebP, la création des variantes et le rejet des entrées invalides par ImageProcessor.
 */
final class ImageProcessorTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pvs_img_test_' . bin2hex(random_bytes(8));
        mkdir($this->tempDir, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tempDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($iterator as $item) {
                if ($item instanceof \SplFileInfo) {
                    $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
                }
            }
            rmdir($this->tempDir);
        }
    }

    public function testProcessesLargePngIntoWebpWithVariants(): void
    {
        $source = $this->tempDir . DIRECTORY_SEPARATOR . 'wide.png';
        $img = imagecreatetruecolor(2200, 1100);
        self::assertInstanceOf(\GdImage::class, $img);
        imagepng($img, $source);

        $outDir = $this->tempDir . DIRECTORY_SEPARATOR . 'out';
        $result = (new ImageProcessor())->processToWebp($source, 'image/png', $outDir, 'hero');

        self::assertSame(1920, $result['width']);
        self::assertSame(960, $result['height']);
        self::assertFileExists($result['mainPath']);
        self::assertGreaterThan(0, $result['size']);
        self::assertNotEmpty($result['variants']);

        foreach ($result['variants'] as $width => $path) {
            self::assertFileExists($path);
            $size = getimagesize($path);
            self::assertIsArray($size);
            self::assertSame($width, $size[0]);
            self::assertSame('image/webp', $size['mime']);
        }
    }

    public function testProcessesSmallJpegAndPalettePng(): void
    {
        $jpeg = $this->tempDir . DIRECTORY_SEPARATOR . 'small.jpg';
        $img = imagecreatetruecolor(200, 100);
        self::assertInstanceOf(\GdImage::class, $img);
        imagejpeg($img, $jpeg, 85);

        $outDir = $this->tempDir . DIRECTORY_SEPARATOR . 'out_small';
        $res = (new ImageProcessor())->processToWebp($jpeg, 'image/jpeg', $outDir, 'thumb');
        self::assertSame(200, $res['width']);
        self::assertSame(100, $res['height']);
        self::assertSame([], $res['variants']);
        self::assertFileExists($res['mainPath']);

        $palette = $this->tempDir . DIRECTORY_SEPARATOR . 'palette.png';
        $pImg = imagecreate(120, 80);
        self::assertInstanceOf(\GdImage::class, $pImg);
        imagecolorallocate($pImg, 255, 0, 0);
        imagepng($pImg, $palette);

        $pRes = (new ImageProcessor())->processToWebp($palette, 'image/png', $outDir, 'pal');
        self::assertSame(120, $pRes['width']);
        self::assertFileExists($pRes['mainPath']);
    }

    public function testRejectsUnsupportedMimeAndFakePng(): void
    {
        $fake = $this->tempDir . DIRECTORY_SEPARATOR . 'fake.png';
        file_put_contents($fake, 'not an image at all');
        $outDir = $this->tempDir . DIRECTORY_SEPARATOR . 'out_err';
        $processor = new ImageProcessor();

        try {
            set_error_handler(static fn (): bool => true);
            try {
                $processor->processToWebp($fake, 'image/png', $outDir, 'bad');
                self::fail('Un faux PNG doit lever une RuntimeException.');
            } catch (RuntimeException $e) {
                self::assertStringContainsString('GD', $e->getMessage());
            } finally {
                restore_error_handler();
            }

            $this->expectException(RuntimeException::class);
            $processor->processToWebp($fake, 'application/pdf', $outDir, 'pdf');
        } finally {
            self::assertSame([], glob($outDir . DIRECTORY_SEPARATOR . '*') ?: []);
        }
    }

    public function testRejectsEmptyFile(): void
    {
        $empty = $this->tempDir . DIRECTORY_SEPARATOR . 'empty.webp';
        file_put_contents($empty, '');
        $outDir = $this->tempDir . DIRECTORY_SEPARATOR . 'out_empty';

        set_error_handler(static fn (): bool => true);
        try {
            $this->expectException(RuntimeException::class);
            (new ImageProcessor())->processToWebp($empty, 'image/webp', $outDir, 'empty');
        } finally {
            restore_error_handler();
        }
    }
}
