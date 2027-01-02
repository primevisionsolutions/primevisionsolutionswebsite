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
            'site_nav' => fn (): Navigation => $this->navigation,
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
            'site_setting_bool' => fn (string $key): bool => (bool) $this->settings->get(SettingKey::from($key)),
            'typo' => fn (string $text): string => $this->escape($this->typography->applyForLocale($text, $this->locales->current())),
            'site_html' => fn (string $html): string => $this->renderRichHtml($html),
        ];
    }

    /**
     * @return list<string>
     */
    private function splitWords(string $text): array
    {
        $normalized = trim($this->typography->applyForLocale($text, $this->locales->current()));
        if ($normalized === '') {
            return [];
        }

        $parts = preg_split('/ +/u', $normalized);

        return is_array($parts) ? array_values(array_filter($parts, static fn (string $w): bool => $w !== '')) : [];
    }

    /**
     * Réservé au HTML riche venu de la base : applique la typographie française puis nettoie les balises.
     */
    private function renderRichHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        return $this->sanitizer->sanitize($this->typography->applyForLocale($html, $this->locales->current()));
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
