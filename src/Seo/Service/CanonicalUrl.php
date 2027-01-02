<?php

declare(strict_types=1);

namespace App\Seo\Service;

use App\Core\Config\Config;
use App\Localization\Contract\LocaleProviderInterface;

/**
 * Construit les adresses absolues et canoniques du site, avec ?lang= pour une langue autre que celle par défaut.
 */
final class CanonicalUrl
{
    public function __construct(
        private readonly Config $config,
        private readonly LocaleProviderInterface $locales,
    ) {
    }

    /**
     * Rend absolue une adresse interne ; une adresse déjà absolue ne change pas.
     */
    public function absolute(string $path): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        return rtrim($this->config->string('url', 'http://localhost'), '/') . '/' . ltrim($path, '/');
    }

    /**
     * Donne l'adresse canonique d'une page du site dans la langue demandée, ou la langue affichée.
     */
    public function forPath(string $path, ?string $locale = null): string
    {
        $code = $locale ?? $this->locales->current();
        $url = $this->absolute($path);
        if ($url === $path || $code === $this->locales->default()->code) {
            return $url;
        }

        return $url . (str_contains($url, '?') ? '&' : '?') . 'lang=' . rawurlencode($code);
    }
}
