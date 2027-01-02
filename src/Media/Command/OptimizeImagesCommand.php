<?php

declare(strict_types=1);

namespace App\Media\Command;

use App\Core\Console\CommandInterface;
use App\Core\Console\ConsoleOutput;
use App\Media\Contract\MediaStorageInterface;
use App\Media\Repository\MediaRepository;
use FilesystemIterator;
use GdImage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Recompresse les WebP de public/assets/images, crée les variantes 800 px et signale les médias orphelins.
 */
final class OptimizeImagesCommand implements CommandInterface
{
    private const int QUALITY_DEFAULT = 76;
    private const int QUALITY_FALLBACK = 74;
    private const int MAX_BYTES = 256000;
    private const int MOBILE_WIDTH = 800;
    private const float MIN_SAVING_RATIO = 0.90;

    public function __construct(
        private readonly MediaRepository $media,
        private readonly string $assetsImagesRoot,
        private readonly string $mediaRoot,
    ) {
    }

    public function name(): string
    {
        return 'app:images:optimize';
    }

    public function description(): string
    {
        return 'Optimise les WebP de public/assets/images, génère les variantes 800 px et liste les fichiers non référencés de public/media.';
    }

    /**
     * @param list<string> $arguments
     */
    public function run(array $arguments, ConsoleOutput $output): int
    {
        if (!function_exists('imagecreatefromwebp') || !function_exists('imagewebp')) {
            $output->error('Extension GD sans support WebP.');

            return 1;
        }

        $stats = $this->optimizeAssets($output);
        $output->info(sprintf(
            'WebP assets : %d analysés, %d recompressés (-%d Ko), %d variantes 800 px créées, %d encore > 250 Ko.',
            $stats['scanned'],
            $stats['replaced'],
            (int) round($stats['saved'] / 1024),
            $stats['variants'],
            $stats['oversized'],
        ));
        $this->reportOrphanMedia($output);

        return 0;
    }

    /**
     * @return array{scanned: int, replaced: int, saved: int, variants: int, oversized: int}
     */
    private function optimizeAssets(ConsoleOutput $output): array
    {
        $stats = ['scanned' => 0, 'replaced' => 0, 'saved' => 0, 'variants' => 0, 'oversized' => 0];
        if (!is_dir($this->assetsImagesRoot)) {
            return $stats;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->assetsImagesRoot, FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            if (!$file instanceof SplFileInfo || !$file->isFile() || strtolower($file->getExtension()) !== 'webp') {
                continue;
            }
            if (preg_match('/-\d+\.webp$/i', $file->getFilename()) === 1) {
                continue;
            }
            $this->processWebp($file->getPathname(), $stats, $output);
        }

        return $stats;
    }

    /**
     * @param array{scanned: int, replaced: int, saved: int, variants: int, oversized: int} $stats
     */
    private function processWebp(string $path, array &$stats, ConsoleOutput $output): void
    {
        $stats['scanned']++;
        $image = @imagecreatefromwebp($path);
        if (!$image instanceof GdImage) {
            $output->error(sprintf('Impossible de lire : %s', $this->relativeAsset($path)));

            return;
        }
        $this->prepareTrueColor($image);

        $originalSize = (int) filesize($path);
        $bestData = $this->encodeWebp($image, self::QUALITY_DEFAULT);
        if ($bestData !== null && strlen($bestData) > self::MAX_BYTES) {
            $smaller = $this->encodeWebp($image, self::QUALITY_FALLBACK);
            if ($smaller !== null && strlen($smaller) < strlen($bestData)) {
                $bestData = $smaller;
            }
        }

        if ($bestData !== null && strlen($bestData) <= (int) floor($originalSize * self::MIN_SAVING_RATIO)) {
            file_put_contents($path, $bestData);
            $saved = $originalSize - strlen($bestData);
            $stats['replaced']++;
            $stats['saved'] += $saved;
            $output->info(sprintf(
                'Optimisé : %s (%d Ko → %d Ko, -%d%%)',
                $this->relativeAsset($path),
                (int) round($originalSize / 1024),
                (int) round(strlen($bestData) / 1024),
                (int) round(($saved / max(1, $originalSize)) * 100),
            ));
        }

        clearstatcache(true, $path);
        if ((int) filesize($path) > self::MAX_BYTES) {
            $stats['oversized']++;
            $output->info(sprintf('Toujours > 250 Ko : %s (%d Ko)', $this->relativeAsset($path), (int) round((int) filesize($path) / 1024)));
        }

        if (imagesx($image) > self::MOBILE_WIDTH && $this->ensureMobileVariant($image, $path)) {
            $stats['variants']++;
        }
    }

    private function ensureMobileVariant(GdImage $source, string $path): bool
    {
        $variantPath = preg_replace('/\.webp$/i', '-' . self::MOBILE_WIDTH . '.webp', $path);
        if (!is_string($variantPath) || $variantPath === $path) {
            return false;
        }

        $srcW = imagesx($source);
        $srcH = imagesy($source);
        $dstH = max(1, (int) round($srcH * (self::MOBILE_WIDTH / $srcW)));
        $resized = imagecreatetruecolor(self::MOBILE_WIDTH, $dstH);
        if (!$resized instanceof GdImage) {
            return false;
        }
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        if ($transparent !== false) {
            imagefilledrectangle($resized, 0, 0, self::MOBILE_WIDTH, $dstH, $transparent);
        }
        imagecopyresampled($resized, $source, 0, 0, 0, 0, self::MOBILE_WIDTH, $dstH, $srcW, $srcH);
        $data = $this->encodeWebp($resized, self::QUALITY_DEFAULT);
        if ($data === null) {
            return false;
        }

        file_put_contents($variantPath, $data);

        return true;
    }

    private function prepareTrueColor(GdImage $image): void
    {
        if (!imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, true);
        imagesavealpha($image, true);
    }

    private function encodeWebp(GdImage $image, int $quality): ?string
    {
        ob_start();
        $ok = imagewebp($image, null, $quality);
        $buffer = ob_get_clean();

        return $ok && is_string($buffer) && $buffer !== '' ? $buffer : null;
    }

    private function reportOrphanMedia(ConsoleOutput $output): void
    {
        if (!is_dir($this->mediaRoot)) {
            return;
        }
        $referenced = $this->collectReferencedMediaPaths();
        $orphans = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->mediaRoot, FilesystemIterator::SKIP_DOTS),
        );
        $prefixLen = strlen(rtrim(str_replace('\\', '/', $this->mediaRoot), '/')) + 1;
        foreach ($iterator as $file) {
            if (!$file instanceof SplFileInfo || !$file->isFile()) {
                continue;
            }
            $rel = substr(str_replace('\\', '/', $file->getPathname()), $prefixLen);
            if (!isset($referenced[$rel])) {
                $orphans[] = $rel;
            }
        }
        sort($orphans);
        $output->info(sprintf('Fichiers public/media non référencés en base (%d) :', count($orphans)));
        foreach ($orphans as $orphan) {
            $output->info('  - ' . $orphan);
        }
    }

    /**
     * @return array<string, true>
     */
    private function collectReferencedMediaPaths(): array
    {
        $paths = [];
        foreach ($this->media->findAll() as $item) {
            $rel = ltrim(str_replace('\\', '/', $item->path), '/');
            $paths[$rel] = true;
            $ext = pathinfo($rel, PATHINFO_EXTENSION);
            if ($ext === '') {
                continue;
            }
            $stem = substr($rel, 0, -(strlen($ext) + 1));
            foreach (MediaStorageInterface::VARIANT_WIDTHS as $width) {
                $paths[sprintf('%s-%d.%s', $stem, $width, $ext)] = true;
            }
        }

        return $paths;
    }

    private function relativeAsset(string $absolutePath): string
    {
        $root = rtrim(str_replace('\\', '/', $this->assetsImagesRoot), '/') . '/';

        return str_replace($root, '', str_replace('\\', '/', $absolutePath));
    }
}
