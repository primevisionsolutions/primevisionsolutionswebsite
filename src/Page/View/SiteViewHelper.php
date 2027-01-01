<?php

declare(strict_types=1);

namespace App\Page\View;

use App\Core\Config\Config;
use App\Core\Security\HtmlSanitizer;
use App\Core\Session\Session;
use App\Core\View\ViewHelperInterface;
use App\Localization\Contract\LocaleProviderInterface;
use App\Page\Service\Navigation;
use App\Settings\Contract\SettingsInterface;
use App\Settings\Enum\SettingKey;
use App\Shared\Text\FrenchTypography;
use Closure;

/**
 * Expose les fonctions de vue communes aux gabarits du site public.
 */
final class SiteViewHelper implements ViewHelperInterface
{
    public function __construct(
        private readonly LocaleProviderInterface $locales,
        private readonly Navigation $navigation,
        private readonly SettingsInterface $settings,
        private readonly Config $config,
        private readonly Session $session,
        private readonly FrenchTypography $typography,
        private readonly HtmlSanitizer $sanitizer,
    ) {
    }

    /**
     * @return array<string, Closure>
     */
    public function functions(): array
    {
        return [
            'site_locale' => fn (): string => $this->locales->current(),
            'site_locales' => fn (): array => $this->locales->active(),
            'site_indexable_locales' => fn (): array => $this->locales->indexable(),
            'site_nav' => fn (): Navigation => $this->navigation,
            'site_canonical' => fn (string $path = '/'): string => $this->escape($this->canonicalUrl($path)),
            'site_lang_url' => fn (string $path, string $code, bool $absolute = false): string => $this->escape(
                $this->langUrl($path, $code, $absolute),
            ),
            'site_switch_lang_url' => fn (string $path, string $code): string => $this->escape(
                '/' . ltrim($path, '/') . '?lang=' . rawurlencode($code),
            ),
            'site_tel_href' => fn (): string => $this->escape(
                Navigation::phoneHref((string) $this->settings->get(SettingKey::ContactPhone)),
            ),
            'site_turnstile_key' => fn (): string => $this->escape(
                (string) ($this->config->array('turnstile')['site_key'] ?? ''),
            ),
            'site_flash' => fn (string $key): mixed => $this->session->consumeFlash($key),
            'site_words' => fn (string $text): array => $this->splitWords($text),
            'site_json_ld' => fn (array $data): string => $this->encodeJsonLd($data),
            'site_setting_bool' => fn (string $key): bool => (bool) $this->settings->get(SettingKey::from($key)),
            'typo' => fn (string $text): string => $this->escape($this->typography->apply($text)),
            'site_html' => fn (string $html): string => $this->renderRichHtml($html),
        ];
    }

    private function canonicalUrl(string $path): string
    {
        $base = rtrim($this->config->string('url', 'http://localhost'), '/');
        $cleanPath = '/' . ltrim($path, '/');
        $current = $this->locales->current();
        $default = $this->locales->default()->code;
        if ($current !== $default) {
            return $base . $cleanPath . '?lang=' . rawurlencode($current);
        }

        return $base . $cleanPath;
    }

    private function langUrl(string $path, string $code, bool $absolute = false): string
    {
        $cleanPath = '/' . ltrim($path, '/');
        $default = $this->locales->default()->code;
        $relative = $code === $default ? $cleanPath : $cleanPath . '?lang=' . rawurlencode($code);
        if (!$absolute) {
            return $relative;
        }

        return rtrim($this->config->string('url', 'http://localhost'), '/') . $relative;
    }

    /**
     * @return list<string>
     */
    private function splitWords(string $text): array
    {
        $normalized = trim($this->typography->apply($text));
        if ($normalized === '') {
            return [];
        }

        $parts = preg_split('/ +/u', $normalized);

        return is_array($parts) ? array_values(array_filter($parts, static fn (string $w): bool => $w !== '')) : [];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function encodeJsonLd(array $data): string
    {
        return (string) json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR,
        );
    }

    /**
     * Réservé au HTML riche venu de la base : applique la typographie française puis nettoie les balises.
     */
    private function renderRichHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        return $this->sanitizer->sanitize($this->typography->apply($html));
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
