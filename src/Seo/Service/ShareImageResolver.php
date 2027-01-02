<?php

declare(strict_types=1);

namespace App\Seo\Service;

use App\Content\Contract\RawContentReaderInterface;
use App\Localization\Contract\LocaleProviderInterface;
use App\Media\Contract\MediaStorageInterface;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;

/**
 * Détermine l'image de partage Open Graph (og:image) d'une page, avec repli sur sa photo d'ouverture puis l'image par défaut.
 *
 * @phpstan-type ShareImage array{src: string, width: int, height: int, alt: string}
 */
final class ShareImageResolver
{
    public const string DEFAULT_IMAGE_PATH = '/assets/images/partage/og-defaut.png';
    public const int DEFAULT_WIDTH = 1200;
    public const int DEFAULT_HEIGHT = 630;
    public const string DEFAULT_ALT = 'Prime Vision Solutions';

    /** @var array<string, string> */
    private const array PAGE_HERO_IMAGES = [
        '/' => 'accueil.ouverture.lame_1_image',
        '/services' => 'services.ouverture.image',
        '/creation-site-web' => 'service-web.ouverture.photo',
        '/creation-boutique-en-ligne' => 'service-shop.ouverture.photo',
        '/application-sur-mesure' => 'service-app.ouverture.photo',
        '/developpement-application-mobile-ios-android' => 'service-mobile.ouverture.photo',
        '/design-ui-ux' => 'service-ux.ouverture.photo',
        '/chatbot-ia-et-automatisation' => 'service-ai.ouverture.photo',
        '/analyse-ingenierie-donnees-data-science' => 'service-data.ouverture.photo',
        '/maintenance-site-web' => 'service-maint.ouverture.photo',
        '/about' => 'agence.ouverture.photo',
        '/contact' => 'contact.ouverture.photo',
        '/carrieres' => 'carrieres.ouverture.photo',
    ];

    public function __construct(
        private readonly RawContentReaderInterface $content,
        private readonly SettingsInterface $settings,
        private readonly MediaStorageInterface $media,
        private readonly LocaleProviderInterface $locales,
        private readonly string $publicRoot,
        private readonly string $env = 'production',
        private readonly string $release = '',
    ) {
    }

    /**
     * @param array<string, mixed>|null $provided
     * @return ShareImage
     */
    public function resolve(string $path, ?array $provided = null): array
    {
        if ($provided !== null) {
            $normalized = $this->normalizeProvided($provided);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        $heroKey = self::PAGE_HERO_IMAGES[$this->normalizePath($path)] ?? null;
        if ($heroKey !== null) {
            $heroImage = $this->fromContentKey($heroKey);
            if ($heroImage !== null) {
                return $heroImage;
            }
        }

        $configured = $this->fromConfiguredSetting();
        if ($configured !== null) {
            return $configured;
        }

        return $this->defaultImage();
    }

    /**
     * @return ShareImage
     */
    public function defaultImage(): array
    {
        return [
            'src' => $this->versionedAssetPath('images/partage/og-defaut.png'),
            'width' => self::DEFAULT_WIDTH,
            'height' => self::DEFAULT_HEIGHT,
            'alt' => self::DEFAULT_ALT,
        ];
    }

    /**
     * @param array<string, mixed> $provided
     * @return ShareImage|null
     */
    private function normalizeProvided(array $provided): ?array
    {
        $src = trim((string) ($provided['src'] ?? ''));
        if ($src === '') {
            return null;
        }

        $width = (int) ($provided['width'] ?? 0);
        $height = (int) ($provided['height'] ?? 0);
        if ($width <= 0 || $height <= 0) {
            [$width, $height] = $this->dimensionsFromPath($src, $width, $height);
        }
        $alt = trim((string) ($provided['alt'] ?? ''));

        return [
            'src' => $src,
            'width' => $width,
            'height' => $height,
            'alt' => $alt !== '' ? $alt : self::DEFAULT_ALT,
        ];
    }

    /**
     * @return ShareImage|null
     */
    private function fromContentKey(string $contentKey): ?array
    {
        $raw = $this->content->rawValue($contentKey);
        if (!is_array($raw) || !is_string($raw['file'] ?? null) || $raw['file'] === '') {
            return null;
        }

        $file = ltrim($raw['file'], '/');
        $isMedia = (bool) ($raw['is_media'] ?? false);
        $src = $isMedia ? '/media/' . $file : $this->versionedAssetPath('images/' . $file);
        $width = (int) ($raw['width'] ?? 0);
        $height = (int) ($raw['height'] ?? 0);
        if ($width <= 0 || $height <= 0) {
            [$width, $height] = $this->dimensionsFromPath($isMedia ? '/media/' . $file : '/assets/images/' . $file, $width, $height);
        }
        $alt = trim((string) ($raw['alt'] ?? ''));

        return [
            'src' => $src,
            'width' => $width,
            'height' => $height,
            'alt' => $alt !== '' ? $alt : self::DEFAULT_ALT,
        ];
    }

    /**
     * @return ShareImage|null
     */
    private function fromConfiguredSetting(): ?array
    {
        $rawId = trim((string) $this->settings->get(SettingKey::SeoShareImage));
        if ($rawId === '' || !ctype_digit($rawId)) {
            return null;
        }

        $media = $this->media->find((int) $rawId);
        if ($media === null) {
            return null;
        }

        $alt = trim((string) ($this->media->findAlt($media->id, $this->locales->current()) ?? ''));
        if ($alt === '' && $this->locales->current() !== 'fr') {
            $alt = trim((string) ($this->media->findAlt($media->id, 'fr') ?? ''));
        }

        return [
            'src' => '/media/' . ltrim($media->path, '/'),
            'width' => $media->width,
            'height' => $media->height,
            'alt' => $alt !== '' ? $alt : self::DEFAULT_ALT,
        ];
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function dimensionsFromPath(string $src, int $width, int $height): array
    {
        if (preg_match('#^https?://#i', $src) === 1) {
            return [$width, $height];
        }
        $clean = (string) preg_replace('#^/assets/v[a-zA-Z0-9._-]+/#', '/assets/', $src);
        $absPath = rtrim($this->publicRoot, '/\\') . '/' . ltrim($clean, '/');
        if (!is_file($absPath)) {
            return [$width, $height];
        }
        $info = getimagesize($absPath);

        return is_array($info) ? [(int) $info[0], (int) $info[1]] : [$width, $height];
    }

    private function versionedAssetPath(string $relativeAsset): string
    {
        $clean = ltrim($relativeAsset, '/');
        if ($this->env === 'production' && $this->release !== '') {
            $safeRelease = preg_replace('/[^a-zA-Z0-9._-]/', '', $this->release) ?? '';
            if ($safeRelease !== '') {
                return '/assets/v' . $safeRelease . '/' . $clean;
            }
        }

        return '/assets/' . $clean;
    }

    private function normalizePath(string $path): string
    {
        $clean = rtrim($path, '/');

        return $clean !== '' ? $clean : '/';
    }
}
