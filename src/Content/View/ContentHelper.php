<?php

declare(strict_types=1);

namespace App\Content\View;

use App\Content\Service\ContentReader;
use App\Core\View\ViewHelperInterface;
use App\Localization\Contract\LocaleProviderInterface;
use App\Media\Contract\MediaStorageInterface;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Shared\Text\FrenchTypography;
use Closure;

/**
 * Expose les fonctions de vue txt, txt_html, txt_items, txt_json, site_image et setting.
 */
final class ContentHelper implements ViewHelperInterface
{
    public function __construct(
        private readonly ContentReader $reader,
        private readonly SettingsInterface $settings,
        private readonly MediaStorageInterface $media,
        private readonly FrenchTypography $typography,
        private readonly string $assetsImagesRoot,
        private readonly string $env = 'production',
        private readonly string $release = '',
        private readonly ?LocaleProviderInterface $locales = null,
    ) {
    }

    /**
     * @return array<string, Closure>
     */
    public function functions(): array
    {
        return [
            'txt' => fn (string $key, ?string $locale = null): string => $this->escape(
                $this->typography->applyForLocale($this->reader->text($key, $locale), $locale ?? $this->locales?->current() ?? 'fr'),
            ),
            'txt_html' => fn (string $key, ?string $locale = null): string => $this->reader->html($key, $locale),
            'txt_items' => fn (string $key, ?string $locale = null): array => $this->reader->items($key, $locale),
            'txt_json' => fn (string $page, string $section, ?string $locale = null): string => $this->encodeJson(
                $this->reader->section($page, $section, $locale),
            ),
            'site_image' => fn (string $key, array $options = []): string => $this->renderImage($key, $options),
            'setting' => fn (string $key): string => $this->renderSetting($key),
        ];
    }

    /**
     * @param array<string, mixed> $options
     */
    private function renderImage(string $key, array $options): string
    {
        $raw = $this->reader->rawValue($key);
        if (!is_array($raw) || !is_string($raw['file'] ?? null) || $raw['file'] === '') {
            return '';
        }

        $file = ltrim($raw['file'], '/');
        $alt = $this->escape((string) ($raw['alt'] ?? ''));
        $isMedia = (bool) ($raw['is_media'] ?? false);
        $src = $isMedia ? '/media/' . $file : $this->assetImageUrl($file);
        [$width, $height] = $this->resolveDimensions($raw, $file, $isMedia);
        $attrs = [sprintf('src="%s"', $this->escape($src)), sprintf('alt="%s"', $alt)];

        $srcset = '';
        if ($width > 0) {
            $attrs[] = sprintf('width="%d"', $width);
            $srcset = $isMedia ? $this->media->srcset($file, $width) : $this->assetSrcset($file, $width);
            if ($srcset !== '') {
                $attrs[] = sprintf('srcset="%s"', $this->escape($srcset));
            }
        }
        if ($height > 0) {
            $attrs[] = sprintf('height="%d"', $height);
        }
        if (is_string($options['sizes'] ?? null) && $options['sizes'] !== '') {
            $attrs[] = sprintf('sizes="%s"', $this->escape($options['sizes']));
        } elseif ($srcset !== '') {
            $attrs[] = 'sizes="100vw"';
        }
        if (!empty($options['eager'])) {
            $attrs[] = (!isset($options['priority']) || !empty($options['priority']))
                ? 'loading="eager" fetchpriority="high"'
                : 'loading="eager"';
        } else {
            $attrs[] = 'loading="lazy"';
        }

        return '<img ' . implode(' ', $attrs) . '>';
    }

    /**
     * @param array<string, mixed> $raw
     * @return array{0: int, 1: int}
     */
    private function resolveDimensions(array $raw, string $file, bool $isMedia): array
    {
        $width = isset($raw['width']) ? (int) $raw['width'] : 0;
        $height = isset($raw['height']) ? (int) $raw['height'] : 0;
        if ($isMedia || ($width > 0 && $height > 0)) {
            return [$width, $height];
        }

        $absPath = rtrim($this->assetsImagesRoot, '/\\') . '/' . $file;
        if (!is_file($absPath)) {
            return [$width, $height];
        }

        $info = getimagesize($absPath);
        if (!is_array($info)) {
            return [$width, $height];
        }

        return [(int) $info[0], (int) $info[1]];
    }

    private function assetSrcset(string $file, int $originalWidth): string
    {
        $extension = pathinfo($file, PATHINFO_EXTENSION);
        if ($extension === '') {
            return '';
        }

        $stem = substr($file, 0, -(strlen($extension) + 1));
        $entries = [];
        foreach (MediaStorageInterface::VARIANT_WIDTHS as $variantWidth) {
            if ($variantWidth >= $originalWidth) {
                continue;
            }
            $variantRel = sprintf('%s-%d.%s', $stem, $variantWidth, $extension);
            $variantAbs = rtrim($this->assetsImagesRoot, '/\\') . '/' . $variantRel;
            if (is_file($variantAbs)) {
                $entries[] = sprintf('%s %dw', $this->assetImageUrl($variantRel), $variantWidth);
            }
        }

        if ($entries === []) {
            return '';
        }
        $entries[] = sprintf('%s %dw', $this->assetImageUrl($file), $originalWidth);

        return implode(', ', $entries);
    }

    private function assetImageUrl(string $file): string
    {
        if ($this->env === 'production' && $this->release !== '') {
            $safeRelease = preg_replace('/[^a-zA-Z0-9._-]/', '', $this->release) ?? '';
            if ($safeRelease !== '') {
                return '/assets/v' . $safeRelease . '/images/' . $file;
            }
        }

        return '/assets/images/' . $file;
    }

    private function renderSetting(string $key): string
    {
        $settingKey = SettingKey::from($key);
        $value = $this->settings->get($settingKey);

        return $this->escape(is_bool($value) ? ($value ? '1' : '0') : $value);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function encodeJson(array $data): string
    {
        return (string) json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
        );
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
